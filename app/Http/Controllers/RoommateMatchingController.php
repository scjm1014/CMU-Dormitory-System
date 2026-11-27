<?php

namespace App\Http\Controllers;

use App\Models\Bed;
use App\Models\Dormitory;
use App\Models\DormitoryApplication;
use App\Models\MatchingRun;
use App\Models\Room;
use App\Models\User;
use App\Services\DiversityOverview;
use App\Services\PersonalizedRoommateMatching;
use App\Services\RoommateMatchingRuns;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class RoommateMatchingController extends Controller
{
    public function index(): View
    {
        $halls = Dormitory::where('is_active', true)->orderBy('name')->get();
        $runs = MatchingRun::with('dormitory')->latest('id')->paginate(15);

        return view('matching.index', compact('halls', 'runs'));
    }

    public function store(Request $request, RoommateMatchingRuns $runs): RedirectResponse
    {
        $data = $request->validate(['dormitory_id' => ['required', 'integer', 'exists:dormitories,id']]);
        $hall = Dormitory::where('is_active', true)->findOrFail($data['dormitory_id']);
        $run = $runs->generate($hall, $request->user());

        return to_route('manage.matching.show', $run);
    }

    public function show(Request $request, MatchingRun $run, PersonalizedRoommateMatching $matching, DiversityOverview $diversity): View
    {
        $result = $run->result;
        $users = User::whereKey(array_keys($result['profiles']))->get()->keyBy('id');
        $data = $request->validate(['left' => ['nullable', 'integer'], 'right' => ['nullable', 'integer', 'different:left']]);
        $comparison = null;
        if (isset($data['left'], $data['right'], $result['profiles'][$data['left']], $result['profiles'][$data['right']])) {
            $comparison = $this->pair($data['left'], $data['right'], $result, $users, $matching, $diversity);
        }
        $pairs = collect($result['pairs'])->map(fn (array $pair): array => $this->pair(...[...$pair, $result, $users, $matching, $diversity]));

        return view('matching.show', compact('run', 'result', 'users', 'pairs', 'comparison'));
    }

    public function review(Request $request, MatchingRun $run): RedirectResponse
    {
        $data = $request->validate([
            'left' => ['required', 'integer'],
            'right' => ['required', 'integer', 'different:left'],
            'decision' => ['required', Rule::in(['accepted', 'rejected'])],
            'remarks' => ['nullable', 'string', 'max:1500'],
        ]);
        $left = min($data['left'], $data['right']);
        $right = max($data['left'], $data['right']);

        DB::transaction(function () use ($request, $run, $left, $right, $data): void {
            $run = MatchingRun::query()->lockForUpdate()->findOrFail($run->id);
            $result = $run->result;
            abort_unless(isset($result['ranks'][$left][$right], $result['ranks'][$right][$left]), 422);
            $reviews = $run->reviews ?? [];
            $reviews["$left:$right"] = [
                'decision' => $data['decision'], 'remarks' => $data['remarks'] ?? null,
                'manager_id' => $request->user()->id, 'recorded_at' => now()->toIso8601String(),
            ];
            $run->update(['reviews' => $reviews]);
        }, 3);

        return back()->with('status', 'Review saved. Finalize any placement from the bed assignment screen.');
    }

    public function group(Request $request, Room $room, PersonalizedRoommateMatching $matching, DiversityOverview $diversity): View
    {
        abort_unless($room->is_active && $room->dormitory->is_active, 404);
        $available = Bed::whereBelongsTo($room)->where('is_active', true)->whereDoesntHave('currentAssignment')->count();
        $current = $room->assignments()->active()->with('resident')->get()->pluck('resident')->keyBy('id');
        $students = User::where('is_active', true)->whereIn('role', [User::APPLICANT, User::RESIDENT])
            ->whereDoesntHave('roomAssignments', fn ($query) => $query->active())
            ->where(fn ($query) => $query->where('role', User::RESIDENT)
                ->orWhereHas('dormitoryApplications', fn ($applications) => $applications->where('status', DormitoryApplication::APPROVED)))
            ->orderBy('name')->get()->keyBy('id');
        $data = $request->validate(['students' => ['sometimes', 'array', 'max:'.$available], 'students.*' => ['integer', 'distinct']]);
        $selected = $data['students'] ?? [];
        if (array_diff($selected, $students->keys()->all()) !== []) {
            throw ValidationException::withMessages(['students' => 'One or more selected students are no longer eligible.']);
        }
        $group = $current->union($students->whereIn('id', $selected));
        $applications = DormitoryApplication::whereIn('user_id', $group->keys())
            ->where('status', DormitoryApplication::APPROVED)->with('questionnaire')->latest('id')
            ->get()->unique('user_id')->keyBy('user_id');
        $pairs = [];
        foreach ($group as $leftId => $left) {
            foreach ($group as $rightId => $right) {
                if ($leftId >= $rightId) {
                    continue;
                }
                $leftProfile = isset($applications[$leftId]) ? $matching->profile($applications[$leftId]) : [];
                $rightProfile = isset($applications[$rightId]) ? $matching->profile($applications[$rightId]) : [];
                $pairs[] = [
                    'left' => $left, 'right' => $right,
                    'criteria' => count($leftProfile) === 5 && count($rightProfile) === 5 ? $matching->compare($leftProfile, $rightProfile) : [],
                    'diversity' => $diversity->compare($left->diversity_profile, $right->diversity_profile),
                ];
            }
        }

        return view('matching.group', compact('room', 'available', 'current', 'students', 'selected', 'pairs'));
    }

    private function pair(int $left, int $right, array $result, $users, PersonalizedRoommateMatching $matching, DiversityOverview $diversity): array
    {
        return [
            'left' => $users[$left], 'right' => $users[$right],
            'criteria' => $matching->compare($result['profiles'][$left], $result['profiles'][$right]),
            'left_rank' => $result['ranks'][$left][$right] ?? null,
            'right_rank' => $result['ranks'][$right][$left] ?? null,
            'diversity' => $diversity->compare($users[$left]->diversity_profile, $users[$right]->diversity_profile),
        ];
    }
}
