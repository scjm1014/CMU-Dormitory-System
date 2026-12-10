<?php

namespace App\Services;

use App\Models\Dormitory;
use App\Models\DormitoryApplication;
use App\Models\MatchingRun;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class RoommateMatchingRuns
{
    public function __construct(private PersonalizedRoommateMatching $matching) {}

    public function generate(Dormitory $hall, User $manager): MatchingRun
    {
        $openBed = fn ($query) => $query->where('beds.is_active', true)->whereDoesntHave('currentAssignment');
        $hasSpaceForAPair = $hall->is_active && $hall->rooms()->where('is_active', true)
            ->whereHas('beds', $openBed, '>=', 2)->exists();
        if (! $hasSpaceForAPair) {
            throw ValidationException::withMessages(['dormitory_id' => 'Select a dormitory with two available beds in the same room.']);
        }
        $available = $hall->beds()->where('rooms.is_active', true)->where($openBed)->count();

        $applications = DormitoryApplication::where('status', DormitoryApplication::APPROVED)
            ->where(fn ($query) => $query->whereNull('recommendation_dormitory_id')->orWhere('recommendation_dormitory_id', $hall->id))
            ->whereHas('applicant', fn ($query) => $query->where('is_active', true)->whereIn('role', [User::APPLICANT, User::RESIDENT])
                ->whereDoesntHave('roomAssignments', fn ($assignments) => $assignments->active()))
            ->with('questionnaire')->orderByDesc('id')->limit(151)->get()->unique('user_id');
        if ($applications->count() > 150) {
            throw ValidationException::withMessages(['dormitory_id' => 'This run exceeds the local solver limit of 150 eligible applicants.']);
        }

        $profiles = $applications->mapWithKeys(fn (DormitoryApplication $application): array => [
            $application->user_id => $this->matching->profile($application),
        ])->filter(fn (array $profile): bool => count($profile) === 5)->all();
        if (count($profiles) < 2) {
            throw ValidationException::withMessages(['dormitory_id' => 'At least two eligible applicants need completed questionnaires.']);
        }

        return MatchingRun::create([
            'dormitory_id' => $hall->id, 'created_by' => $manager->id,
            'result' => [...$this->matching->recommend($profiles), 'profiles' => $profiles, 'available_beds' => $available],
        ]);
    }
}
