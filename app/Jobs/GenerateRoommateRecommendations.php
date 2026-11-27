<?php

namespace App\Jobs;

use App\Models\Dormitory;
use App\Models\User;
use App\Services\RoommateMatchingRuns;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Validation\ValidationException;

class GenerateRoommateRecommendations implements ShouldQueue
{
    use Queueable;

    public function __construct(public int $dormitoryId, public int $managerId) {}

    public function handle(RoommateMatchingRuns $runs): void
    {
        $hall = Dormitory::find($this->dormitoryId);
        $manager = User::find($this->managerId);
        if (! $hall || ! $manager?->is_active || ! $manager->isManager()) {
            return;
        }

        try {
            $runs->generate($hall, $manager);
        } catch (ValidationException) {
            // Eligibility or bed availability may change between approval and processing.
        }
    }
}
