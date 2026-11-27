<?php

namespace Tests\Unit;

use App\Services\PersonalizedRoommateMatching;
use PHPUnit\Framework\TestCase;

class PersonalizedRoommateMatchingTest extends TestCase
{
    public function test_a_cycle_of_strict_preferences_can_have_no_stable_solution(): void
    {
        $result = (new PersonalizedRoommateMatching)->solve([
            1 => [2 => 1, 3 => 2],
            2 => [3 => 1, 1 => 2],
            3 => [1 => 1, 2 => 2],
        ]);

        self::assertSame('no_stable_solution', $result['status']);
        self::assertSame([1, 2, 3], $result['unmatched']);
    }

    public function test_ties_and_an_empty_preference_list_allow_a_weakly_stable_solution(): void
    {
        $result = (new PersonalizedRoommateMatching)->solve([
            1 => [2 => 1, 3 => 1],
            2 => [1 => 1, 3 => 1],
            3 => [1 => 1, 2 => 1],
            4 => [],
        ]);

        self::assertSame('stable', $result['status']);
        self::assertCount(1, $result['pairs']);
        self::assertContains(4, $result['unmatched']);
        self::assertCount(2, $result['unmatched']);
    }

    public function test_personal_priority_ranks_before_lower_priority_matches_and_smoking_refusal_excludes_a_pair(): void
    {
        $matching = new PersonalizedRoommateMatching;
        $baseline = $this->profile();
        $late = $this->profile('after_midnight');
        $messy = $baseline;
        $messy['cleanliness']['choice'] = 'messy';
        $smoker = $baseline;
        $smoker['smoking']['smokes'] = true;

        $result = $matching->recommend([1 => $baseline, 2 => $late, 3 => $messy, 4 => $smoker]);
        self::assertSame([3 => 1, 2 => 2], $result['ranks'][1]);
        self::assertSame([], $result['ranks'][4]);
        self::assertSame(2, $matching->compare($baseline, $late)['sleep']['distance']);
        self::assertTrue($matching->compare($baseline, $smoker)['smoking']['conflict']);
    }

    private function profile(string $sleep = 'before_11'): array
    {
        return [
            'sleep' => ['choice' => $sleep, 'importance' => 1],
            'cleanliness' => ['choice' => 'clean', 'importance' => 2],
            'smoking' => ['smokes' => false, 'accepts_smoking' => false, 'importance' => 3],
            'environment' => ['choice' => 'quiet', 'importance' => 4],
            'study' => ['choice' => 'inside', 'importance' => 5],
        ];
    }
}
