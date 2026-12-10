<?php

namespace App\Services;

use App\Models\DormitoryApplication;
use App\Models\QuestionnaireResponse;

class PersonalizedRoommateMatching
{
    private const NODE_LIMIT = 50000;

    public function profile(DormitoryApplication $application): array
    {
        return $application->questionnaire->mapWithKeys(fn (QuestionnaireResponse $response): array => [
            $response->criterion => [...$response->response, 'importance' => (int) $response->importance],
        ])->all();
    }

    public function compare(array $person, array $candidate): array
    {
        $comparison = [];
        foreach (QuestionnaireResponse::CRITERIA as $criterion => [$label, $options]) {
            $left = $person[$criterion];
            $right = $candidate[$criterion];
            if ($criterion === 'smoking') {
                $leftObjects = (bool) $right['smokes'] && ! $left['accepts_smoking'];
                $rightObjects = (bool) $left['smokes'] && ! $right['accepts_smoking'];
                $differentHabits = (bool) $left['smokes'] !== (bool) $right['smokes'];
                $distance = (int) ($differentHabits || $leftObjects);
                $reverseDistance = (int) ($differentHabits || $rightObjects);
                $leftAnswer = $this->smokingAnswer($left);
                $rightAnswer = $this->smokingAnswer($right);
            } else {
                $keys = array_keys($options);
                $distance = $reverseDistance = abs(array_search($left['choice'], $keys, true) - array_search($right['choice'], $keys, true));
                $leftAnswer = $options[$left['choice']];
                $rightAnswer = $options[$right['choice']];
            }

            $neutral = $criterion === 'cleanliness' && in_array('indifferent', [$left['choice'], $right['choice']], true);
            $comparison[$criterion] = [
                'label' => $label,
                'left' => $leftAnswer,
                'right' => $rightAnswer,
                'left_importance' => $left['importance'],
                'right_importance' => $right['importance'],
                'distance' => $distance,
                'reverse_distance' => $reverseDistance,
                'conflict' => $criterion === 'smoking' ? $leftObjects || $rightObjects
                    : (! $neutral && $distance > 0 && min($left['importance'], $right['importance']) === 1),
            ];
        }

        return $comparison;
    }

    public function recommend(array $profiles): array
    {
        ksort($profiles, SORT_NUMERIC);
        $scores = array_fill_keys(array_keys($profiles), []);
        foreach ($profiles as $personId => $person) {
            foreach ($profiles as $candidateId => $candidate) {
                if ($candidateId <= $personId) {
                    continue;
                }
                $comparison = $this->compare($person, $candidate);
                if ($comparison['smoking']['conflict']) {
                    continue;
                }

                $forward = $this->prioritySignature($comparison, 'left_importance', 'distance');
                $reverse = $this->prioritySignature($comparison, 'right_importance', 'reverse_distance');
                if ($forward !== null && $reverse !== null) {
                    $scores[$personId][$candidateId] = $forward;
                    $scores[$candidateId][$personId] = $reverse;
                }
            }
        }

        $ranks = [];
        foreach ($scores as $personId => $candidates) {
            uasort($candidates, fn (int $left, int $right): int => $right <=> $left);
            $last = null;
            $rank = 0;
            $ranks[$personId] = [];
            foreach ($candidates as $candidateId => $score) {
                if ($score !== $last) {
                    $rank++;
                    $last = $score;
                }
                $ranks[$personId][$candidateId] = $rank;
            }
        }

        return [...$this->solve($ranks), 'ranks' => $ranks];
    }

    public function solve(array $ranks): array
    {
        $remaining = array_fill_keys(array_keys($ranks), true);
        $choices = [];
        $nodes = 0;
        $deadline = hrtime(true) + 2_000_000_000;
        $result = $this->search($ranks, $remaining, [], $nodes, $deadline);
        if ($result === null) {
            return [
                'status' => $nodes >= self::NODE_LIMIT || hrtime(true) >= $deadline ? 'search_limit' : 'no_stable_solution',
                'pairs' => [],
                'unmatched' => array_keys($ranks),
            ];
        }

        $single = [];
        foreach ($result as $person => $partner) {
            if ($partner === null) {
                $single[] = $person;
            } elseif ($person < $partner) {
                $choices[] = [$person, $partner];
            }
        }

        return ['status' => 'stable', 'pairs' => $choices, 'unmatched' => $single];
    }

    private function search(array $ranks, array $remaining, array $assigned, int &$nodes, int $deadline): ?array
    {
        if ($nodes++ >= self::NODE_LIMIT || hrtime(true) >= $deadline) {
            return null;
        }
        if ($remaining === []) {
            return $assigned;
        }

        $person = null;
        $available = [];
        foreach ($remaining as $candidate => $_) {
            $possible = array_intersect_key($ranks[$candidate], $remaining);
            if ($person === null || count($possible) < count($available)) {
                $person = $candidate;
                $available = $possible;
            }
        }

        unset($remaining[$person]);
        foreach ([...array_keys($available), null] as $partner) {
            $next = $assigned;
            $left = $remaining;
            $next[$person] = $partner;
            if ($partner !== null) {
                $next[$partner] = $person;
                unset($left[$partner]);
            }

            if ($this->hasBlockingPair($ranks, $next, $person)
                || ($partner !== null && $this->hasBlockingPair($ranks, $next, $partner))) {
                continue;
            }
            $result = $this->search($ranks, $left, $next, $nodes, $deadline);
            if ($result !== null || $nodes >= self::NODE_LIMIT || hrtime(true) >= $deadline) {
                return $result;
            }
        }

        return null;
    }

    private function hasBlockingPair(array $ranks, array $assigned, int $person): bool
    {
        $current = $assigned[$person];
        foreach ($ranks[$person] as $other => $rank) {
            if (! array_key_exists($other, $assigned) || $other === $current || ! isset($ranks[$other][$person])) {
                continue;
            }
            $theirPartner = $assigned[$other];
            if (($current === null || $rank < $ranks[$person][$current])
                && ($theirPartner === null || $ranks[$other][$person] < $ranks[$other][$theirPartner])) {
                return true;
            }
        }

        return false;
    }

    private function prioritySignature(array $comparison, string $importance, string $distance): ?int
    {
        $groups = [];
        $matches = 0;
        foreach ($comparison as $criterion) {
            $level = $criterion[$importance];
            $groups[$level][] = $criterion[$distance] === 0;
            $matches += (int) ($criterion[$distance] === 0);
        }
        if ($matches === 0) {
            return null;
        }
        ksort($groups, SORT_NUMERIC);

        $signature = 0;
        foreach ($groups as $criteria) {
            $exact = count(array_filter($criteria));
            $signature += $exact;
            if ($exact < count($criteria)) {
                break;
            }
        }

        return $signature;
    }

    private function smokingAnswer(array $profile): string
    {
        return ($profile['smokes'] ? 'Smokes' : 'Does not smoke')
            .($profile['accepts_smoking'] ? ' · accepts a smoking roommate' : ' · does not accept a smoking roommate');
    }
}
