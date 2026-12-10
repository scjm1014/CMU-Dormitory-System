<?php

namespace App\Http\Controllers;

use App\Models\Bed;
use App\Models\Bill;
use App\Models\Dormitory;
use App\Models\DormitoryApplication;
use App\Models\Payment;
use App\Models\ResidentConcern;
use App\Models\Room;
use App\Models\RoomAssignment;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\File;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DormitoryInventoryController extends Controller
{
    public function dashboard(Request $request): View
    {
        $data = $request->validate(['dormitory_id' => ['nullable', 'integer', 'exists:dormitories,id']]);
        $dormitories = Dormitory::orderBy('name')->get(['id', 'name']);
        $selected = (int) ($data['dormitory_id'] ?? 0);
        $halls = Dormitory::where('is_active', true)->when($selected, fn ($query) => $query->whereKey($selected));
        $rooms = Room::where('is_active', true)->whereIn('dormitory_id', (clone $halls)->select('id'));
        $beds = Bed::where('is_active', true)->whereIn('room_id', (clone $rooms)->select('id'));
        $assignments = RoomAssignment::active()->whereIn('bed_id', (clone $beds)->select('id'));
        $capacity = $beds->count();
        $occupied = $assignments->count();
        $bills = Bill::query()->when($selected, fn ($query) => $query->where('dormitory_id', $selected));
        $payments = Payment::whereIn('bill_id', (clone $bills)->select('id'));
        $concerns = ResidentConcern::where('status', '<>', 'resolved')
            ->when($selected, fn ($query) => $query->whereHas('assignment.bed.room', fn ($room) => $room->where('dormitory_id', $selected)));

        return view('inventory.dashboard', [
            'dormitories' => $dormitories,
            'selected' => $selected,
            'hallCount' => $halls->count(),
            'roomCount' => $rooms->count(),
            'capacity' => $capacity,
            'occupied' => $occupied,
            'available' => $capacity - $occupied,
            'rate' => $capacity ? round(100 * $occupied / $capacity, 1) : 0,
            'applicationCounts' => DormitoryApplication::selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status'),
            'recent' => $assignments->with(['resident', 'bed.room.dormitory'])->latest('id')->limit(6)->get(),
            'paymentCounts' => [
                'For verification' => (clone $payments)->where('status', Payment::REVIEW)->count(),
                'Verified payments' => $payments->where('status', Payment::VERIFIED)->count(),
                'Outstanding bills' => $bills->whereDoesntHave('payments', fn ($query) => $query->where('status', Payment::VERIFIED))->count(),
            ],
            'concernCounts' => [
                'Open maintenance requests' => (clone $concerns)->where('type', 'maintenance')->count(),
                'Open complaints' => $concerns->where('type', 'complaint')->count(),
            ],
        ]);
    }

    public function index(): View
    {
        $dormitories = Dormitory::withCount('rooms')->orderBy('name')->paginate(15);

        return view('inventory.index', compact('dormitories'));
    }

    public function show(Dormitory $dormitory): View
    {
        $rooms = $dormitory->rooms()->with('beds.currentAssignment.resident')->orderBy('number')->paginate(15);

        return view('inventory.show', compact('dormitory', 'rooms'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->dormitoryData($request);
        $data['image_path'] = $request->file('photo')?->store('dormitory-images', 'local');
        unset($data['photo']);
        $dormitory = Dormitory::create($data);

        return to_route('manage.dormitories.show', $dormitory)->with('status', 'Dormitory added.');
    }

    public function update(Request $request, Dormitory $dormitory): RedirectResponse
    {
        $data = $this->dormitoryData($request, $dormitory);
        unset($data['photo']);
        $status = $request->validate(['state' => ['required', Rule::in(['active', 'inactive', 'archived'])]])['state'];
        DB::transaction(function () use ($request, $dormitory, $data, $status): void {
            $dormitory = Dormitory::query()->lockForUpdate()->findOrFail($dormitory->id);
            if ($status !== 'active' && RoomAssignment::active()->whereIn('bed_id', $dormitory->beds()->select('beds.id'))->exists()) {
                throw ValidationException::withMessages(['state' => 'End active assignments before deactivating or archiving this dormitory.']);
            }
            $dormitory->update([
                ...$data,
                'image_path' => $request->file('photo')?->store('dormitory-images', 'local') ?: $dormitory->image_path,
                'is_active' => $status === 'active',
                'archived_at' => $status === 'archived' ? ($dormitory->archived_at ?? now()) : null,
            ]);
        });

        return back()->with('status', 'Dormitory updated.');
    }

    public function image(Dormitory $dormitory): StreamedResponse
    {
        abort_unless($dormitory->image_path && Storage::disk('local')->exists($dormitory->image_path), 404);

        return Storage::disk('local')->response($dormitory->image_path);
    }

    public function storeRoom(Request $request, Dormitory $dormitory): RedirectResponse
    {
        $dormitory->rooms()->create($this->roomData($request, $dormitory));

        return back()->with('status', 'Room added.');
    }

    public function updateRoom(Request $request, Room $room): RedirectResponse
    {
        $data = $this->roomData($request, $room->dormitory, $room);
        $data += $request->validate(['is_active' => ['required', 'boolean']]);

        DB::transaction(function () use ($room, $data): void {
            Dormitory::query()->lockForUpdate()->findOrFail($room->dormitory_id);
            $room = Room::query()->lockForUpdate()->findOrFail($room->id);
            if ($room->beds()->where('is_active', true)->count() > $data['capacity']) {
                throw ValidationException::withMessages(['capacity' => 'Deactivate enough beds before lowering the room capacity.']);
            }
            if (! $data['is_active'] && $room->assignments()->active()->exists()) {
                throw ValidationException::withMessages(['is_active' => 'End active assignments before deactivating this room.']);
            }
            $room->update($data);
        }, 3);

        return back()->with('status', 'Room updated.');
    }

    public function storeBed(Request $request, Room $room): RedirectResponse
    {
        return $this->saveBed($request, $room);
    }

    public function updateBed(Request $request, Bed $bed): RedirectResponse
    {
        return $this->saveBed($request, $bed->room, $bed);
    }

    private function saveBed(Request $request, Room $room, ?Bed $bed = null): RedirectResponse
    {
        $unique = Rule::unique(Bed::class, 'label')->where('room_id', $room->id);
        $data = $request->validate([
            'label' => ['required', 'string', 'max:60', $bed ? $unique->ignore($bed) : $unique],
            'is_active' => ['sometimes', 'required', 'boolean'],
        ]) + ['is_active' => true];

        DB::transaction(function () use ($room, $bed, $data): void {
            Dormitory::query()->lockForUpdate()->findOrFail($room->dormitory_id);
            $room = Room::query()->lockForUpdate()->findOrFail($room->id);
            $bed = $bed ? $room->beds()->lockForUpdate()->findOrFail($bed->id) : $room->beds()->make();
            if ($data['is_active'] && ! ($bed->exists && $bed->is_active)
                && $room->beds()->where('is_active', true)->count() >= $room->capacity) {
                throw ValidationException::withMessages(['label' => 'This room already has the maximum number of active beds.']);
            }
            if (! $data['is_active'] && $bed->exists && $bed->currentAssignment()->exists()) {
                throw ValidationException::withMessages(['is_active' => 'End the active assignment before deactivating this bed.']);
            }
            $bed->fill($data)->save();
        }, 3);

        return back()->with('status', 'Bed saved.');
    }

    private function dormitoryData(Request $request, ?Dormitory $dormitory = null): array
    {
        $unique = Rule::unique(Dormitory::class, 'name');

        return $request->validate([
            'name' => ['required', 'string', 'max:180', $dormitory ? $unique->ignore($dormitory) : $unique],
            'location' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'facilities' => ['nullable', 'string', 'max:2000'],
            'assignment_guidance' => ['nullable', 'string', 'max:3000'],
            'photo' => ['nullable', File::types(['jpg', 'jpeg', 'png', 'webp'])->max('4mb')],
        ]);
    }

    private function roomData(Request $request, Dormitory $dormitory, ?Room $room = null): array
    {
        $unique = Rule::unique(Room::class, 'number')->where('dormitory_id', $dormitory->id);

        return $request->validate([
            'number' => ['required', 'string', 'max:60', $room ? $unique->ignore($room) : $unique],
            'room_type' => ['nullable', 'string', 'max:100'],
            'capacity' => ['required', 'integer', 'between:1,100'],
        ]);
    }
}
