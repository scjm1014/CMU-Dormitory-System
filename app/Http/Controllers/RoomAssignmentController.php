<?php

namespace App\Http\Controllers;

use App\Models\Bed;
use App\Models\Dormitory;
use App\Models\DormitoryApplication;
use App\Models\Room;
use App\Models\RoomAssignment;
use App\Models\User;
use App\Notifications\DormitoryUpdate;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RoomAssignmentController extends Controller
{
    public function index(Request $request): View
    {
        $data = $request->validate(['dormitory_id' => ['nullable', 'integer', 'exists:dormitories,id']]);
        $dormitoryId = (int) ($data['dormitory_id'] ?? 0);
        $dormitories = Dormitory::where('is_active', true)->orderBy('name')->get(['id', 'name']);
        $rooms = Room::where('is_active', true)
            ->whereHas('dormitory', fn ($query) => $query->where('is_active', true))
            ->when($dormitoryId, fn ($query) => $query->where('dormitory_id', $dormitoryId))
            ->with(['dormitory', 'beds.currentAssignment.resident'])->orderBy('number')->paginate(15)->withQueryString();
        $eligible = User::where('is_active', true)->where(function ($query): void {
            $query->where('role', User::RESIDENT)->orWhere(function ($query): void {
                $query->where('role', User::APPLICANT)->whereHas('dormitoryApplications', fn ($query) => $query->where('status', DormitoryApplication::APPROVED));
            });
        })->whereDoesntHave('roomAssignments', fn ($query) => $query->active())->orderBy('name')->get(['id', 'name']);

        return view('inventory.assignments', compact('rooms', 'eligible', 'dormitories', 'dormitoryId'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'bed_id' => ['required', 'integer', 'exists:beds,id'],
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'remarks' => ['nullable', 'string', 'max:1500'],
        ]);

        $bedReference = Bed::with('room')->findOrFail($data['bed_id']);
        DB::transaction(function () use ($request, $data, $bedReference): void {
            $dormitory = Dormitory::query()->lockForUpdate()->findOrFail($bedReference->room->dormitory_id);
            $room = Room::query()->lockForUpdate()->findOrFail($bedReference->room_id);
            $bed = Bed::query()->lockForUpdate()->findOrFail($bedReference->id);
            $resident = User::query()->lockForUpdate()->findOrFail($data['user_id']);
            $application = $resident->dormitoryApplications()->where('status', DormitoryApplication::APPROVED)->latest('id')->first();

            if (! $resident->is_active || ($resident->role !== User::RESIDENT && ! ($resident->role === User::APPLICANT && $application))) {
                throw ValidationException::withMessages(['user_id' => 'Select an eligible applicant or resident.']);
            }
            if (! $dormitory->is_active || ! $room->is_active || ! $bed->is_active || $bed->currentAssignment()->exists()
                || $room->assignments()->active()->count() >= $room->capacity) {
                throw ValidationException::withMessages(['bed_id' => 'This bed is unavailable or the room is full.']);
            }
            if ($resident->roomAssignments()->active()->exists()) {
                throw ValidationException::withMessages(['user_id' => 'This student already has an active bed assignment.']);
            }

            RoomAssignment::create([
                'bed_id' => $bed->id, 'user_id' => $resident->id, 'dormitory_application_id' => $application?->id,
                'assigned_by' => $request->user()->id, 'remarks' => $data['remarks'] ?? null,
            ]);
            $resident->forceFill(['role' => User::RESIDENT])->save();
            DormitoryUpdate::record($resident, 'Dormitory room assignment finalized', route('assignments.mine', absolute: false));
        }, 3);

        return back()->with('status', 'Bed assignment finalized.');
    }

    public function release(Request $request, RoomAssignment $assignment): RedirectResponse
    {
        $bed = $assignment->bed()->with('room')->sole();
        DB::transaction(function () use ($request, $assignment, $bed): void {
            Dormitory::query()->lockForUpdate()->findOrFail($bed->room->dormitory_id);
            Room::query()->lockForUpdate()->findOrFail($bed->room_id);
            Bed::query()->lockForUpdate()->findOrFail($bed->id);
            $assignment = RoomAssignment::query()->lockForUpdate()->findOrFail($assignment->id);
            if ($assignment->ended_at !== null) {
                throw ValidationException::withMessages(['assignment' => 'This assignment has already ended.']);
            }
            $assignment->update(['ended_at' => now(), 'ended_by' => $request->user()->id]);
        }, 3);

        return back()->with('status', 'Assignment ended. The record remains in assignment history.');
    }

    public function history(): View
    {
        $assignments = RoomAssignment::with(['bed.room.dormitory', 'resident'])->latest('id')->paginate(25);

        return view('inventory.history', compact('assignments'));
    }

    public function mine(Request $request): View
    {
        $assignment = $request->user()->roomAssignments()->active()
            ->with('bed.room.dormitory')->first();
        $roommates = $assignment?->bed->room->assignments()->active()
            ->where('user_id', '<>', $request->user()->id)->with('resident:id,name')->get() ?? collect();

        return view('inventory.mine', compact('assignment', 'roommates'));
    }
}
