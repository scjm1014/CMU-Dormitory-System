<?php

namespace App\Services;

class DiversityOverview
{
    public function compare(?array $left, ?array $right): array
    {
        if (! config('dormitory.diversity_enabled') || empty($left) || empty($right)) {
            return [];
        }

        $fields = [];
        foreach (config('dormitory.diversity_fields') as $key => $label) {
            $leftValue = $left[$key] ?? null;
            $rightValue = $right[$key] ?? null;
            if ($leftValue && $rightValue) {
                $fields[] = [
                    'label' => $label, 'left' => $leftValue, 'right' => $rightValue,
                    'different' => mb_strtolower($leftValue) !== mb_strtolower($rightValue),
                ];
            }
        }

        $leftInterests = $this->interests($left);
        $rightInterests = $this->interests($right);
        $compareInterests = $leftInterests !== [] && $rightInterests !== [];

        return [
            'fields' => $fields,
            'shared_interests' => $compareInterests ? array_values(array_intersect_key($leftInterests, $rightInterests)) : [],
            'left_interests' => $compareInterests ? array_values(array_diff_key($leftInterests, $rightInterests)) : [],
            'right_interests' => $compareInterests ? array_values(array_diff_key($rightInterests, $leftInterests)) : [],
        ];
    }

    private function interests(array $profile): array
    {
        $interests = [...($profile['interests'] ?? []), ...($profile['other_interests'] ?? [])];
        $normalized = [];
        foreach ($interests as $interest) {
            $normalized[mb_strtolower($interest)] = $interest;
        }

        return $normalized;
    }
}
