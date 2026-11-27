<?php

namespace App\Http\Controllers;

use App\Models\ResidentConcern;
use App\Notifications\DormitoryUpdate;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\File;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class ResidentConcernController extends Controller
{
    public function index(Request $request): View
    {
        $data = $request->validate([
            'type' => ['nullable', Rule::in(array_keys(ResidentConcern::TYPES))],
            'status' => ['nullable', Rule::in(array_keys(ResidentConcern::STATUSES))],
        ]);
        $manager = $request->user()->isManager();
        $concerns = ResidentConcern::with(['resident', 'assignment.bed.room.dormitory'])
            ->when(! $manager, fn ($query) => $query->where('user_id', $request->user()->id))
            ->when($data['type'] ?? null, fn ($query, $type) => $query->where('type', $type))
            ->when($data['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->latest('id')->paginate(20)->withQueryString();

        return view('concerns.index', compact('concerns', 'manager'));
    }

    public function create(Request $request): View
    {
        $type = $request->validate(['type' => ['required', Rule::in(array_keys(ResidentConcern::TYPES))]])['type'];

        return view('concerns.create', compact('type'));
    }

    public function store(Request $request): RedirectResponse
    {
        $types = array_keys(ResidentConcern::TYPES);
        $type = $request->validate(['type' => ['required', Rule::in($types)]])['type'];
        $data = $request->validate([
            'subject' => ['required', 'string', 'max:150'],
            'category' => ['required', Rule::in(ResidentConcern::CATEGORIES[$type])],
            'description' => ['required', 'string', 'max:4000'],
            'photo' => ['nullable', File::types(['jpeg', 'jpg', 'png'])->max('4mb')],
        ]);
        $path = $request->file('photo')?->store('concern-photos', 'local');
        if ($path === false) {
            throw ValidationException::withMessages(['photo' => 'Unable to save the attachment.']);
        }
        try {
            $concern = DB::transaction(function () use ($request, $type, $data, $path): ResidentConcern {
                $user = $request->user();
                $concern = ResidentConcern::create([
                    ...collect($data)->except('photo')->all(),
                    'user_id' => $user->id, 'type' => $type, 'photo_path' => $path,
                    'room_assignment_id' => $user->roomAssignments()->active()->value('id'),
                ]);
                $concern->updates()->create(['actor_id' => $user->id, 'status' => 'submitted']);
                DormitoryUpdate::record($user, ResidentConcern::TYPES[$type].' submitted', route('concerns.show', $concern, false));

                return $concern;
            });
        } catch (Throwable $error) {
            if ($path) {
                Storage::disk('local')->delete($path);
            }

            throw $error;
        }

        return to_route('concerns.show', $concern)->with('status', 'Your concern has been submitted.');
    }

    public function show(Request $request, ResidentConcern $concern): View
    {
        $this->authorizeRead($request, $concern);
        $concern->load(['resident', 'updates', 'assignment.bed.room.dormitory']);

        return view('concerns.show', compact('concern'));
    }

    public function photo(Request $request, ResidentConcern $concern): StreamedResponse
    {
        $this->authorizeRead($request, $concern);
        abort_unless($concern->photo_path && Storage::disk('local')->exists($concern->photo_path), 404);

        return Storage::disk('local')->download($concern->photo_path);
    }

    public function update(Request $request, ResidentConcern $concern): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(ResidentConcern::STATUSES))],
            'category' => ['required', Rule::in(ResidentConcern::CATEGORIES[$concern->type])],
            'priority' => ['required', Rule::in(ResidentConcern::PRIORITIES)],
            'remarks' => ['nullable', 'string', 'max:3000'],
            'resolution' => ['nullable', 'string', 'max:3000', 'required_if:status,resolved'],
        ]);

        DB::transaction(function () use ($data, $concern, $request): void {
            $concern = ResidentConcern::query()->lockForUpdate()->findOrFail($concern->id);
            if ($concern->status === 'resolved' || ($concern->status === 'in_progress' && $data['status'] === 'submitted')) {
                throw ValidationException::withMessages(['status' => 'This change is not valid for the current status.']);
            }

            $concern->update([
                'status' => $data['status'], 'priority' => $data['priority'], 'category' => $data['category'],
                'resolved_at' => $data['status'] === 'resolved' ? now() : null,
            ]);
            $concern->updates()->create([
                'actor_id' => $request->user()->id, 'status' => $data['status'], 'remarks' => $data['remarks'] ?? null,
                'resolution' => $data['status'] === 'resolved' ? $data['resolution'] : null,
            ]);
            DormitoryUpdate::record($concern->resident, ResidentConcern::TYPES[$concern->type].' updated', route('concerns.show', $concern, false));
        }, 3);

        return back()->with('status', 'Concern updated.');
    }

    private function authorizeRead(Request $request, ResidentConcern $concern): void
    {
        abort_unless($request->user()->isManager() || $request->user()->id === $concern->user_id, 404);
    }
}
