<?php

namespace Tests\Feature;

use App\Jobs\GenerateRoommateRecommendations;
use App\Models\Bed;
use App\Models\DormitoryApplication;
use App\Models\MatchingRun;
use App\Models\Room;
use App\Models\RoomAssignment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Tests\TestCase;

class RoommateMatchingTest extends TestCase
{
    use RefreshDatabase;

    public function test_approval_queues_recommendations_for_the_selected_hall(): void
    {
        Bus::fake();
        $application = DormitoryApplication::factory()->create();
        $manager = User::factory()->create(['role' => User::MANAGER]);
        $room = Room::factory()->create();

        $this->actingAs($manager)->patch(route('manage.applications.decide', $application), [
            'status' => DormitoryApplication::APPROVED,
            'recommendation_dormitory_id' => $room->dormitory_id,
        ])->assertSessionHasNoErrors();

        Bus::assertDispatched(GenerateRoommateRecommendations::class, fn (GenerateRoommateRecommendations $job): bool => $job->dormitoryId === $room->dormitory_id && $job->managerId === $manager->id);
        $this->assertEquals($room->dormitory_id, $application->refresh()->recommendation_dormitory_id);
    }

    public function test_optional_background_has_no_effect_on_matching_and_can_be_removed(): void
    {
        config(['dormitory.diversity_enabled' => true]);
        $room = Room::factory()->create(['capacity' => 2]);
        Bed::factory()->count(2)->for($room)->create();
        $manager = User::factory()->create(['role' => User::MANAGER]);
        $one = $this->applicant();
        $two = $this->applicant();
        $payload = ['dormitory_id' => $room->dormitory_id];

        $this->actingAs($one)->post(route('manage.matching.store'), $payload)->assertForbidden();
        $this->actingAs($manager)->post(route('manage.matching.store'), $payload)->assertSessionHasNoErrors();
        $first = MatchingRun::sole();

        $this->actingAs($one)->put(route('profile.diversity'), ['consent' => 1, 'province' => 'Example Province A', 'interests' => ['Music']])->assertSessionHasNoErrors();
        $this->actingAs($two)->put(route('profile.diversity'), ['consent' => 1, 'province' => 'Example Province B', 'interests' => ['Sports']])->assertSessionHasNoErrors();

        $this->actingAs($manager)->post(route('manage.matching.store'), $payload)->assertSessionHasNoErrors();
        $second = MatchingRun::latest('id')->firstOrFail();
        $this->assertSame($first->result, $second->result);
        $this->get(route('manage.matching.show', $second))->assertOk()->assertSee('Example Province A')->assertSee('Stable candidate pair');
        $this->patch(route('manage.matching.review', $second), ['left' => $one->id, 'right' => $two->id, 'decision' => 'accepted'])
            ->assertSessionHasNoErrors();
        $this->assertDatabaseEmpty('room_assignments');

        $this->actingAs($one)->put(route('profile.diversity'), ['consent' => 0])->assertSessionHasNoErrors();
        $this->actingAs($manager)->get(route('manage.matching.show', $second))->assertOk()->assertDontSee('Example Province A');
    }

    public function test_group_comparison_checks_current_occupants_and_never_assigns_students(): void
    {
        $room = Room::factory()->create(['capacity' => 3]);
        $beds = Bed::factory()->count(3)->for($room)->create();
        $one = $this->applicant();
        $two = $this->applicant();
        $three = $this->applicant();
        $manager = User::factory()->create(['role' => User::MANAGER]);
        RoomAssignment::factory()->create(['user_id' => $one->id, 'bed_id' => $beds[0]->id]);

        $this->actingAs($manager)->get(route('manage.assignments.compare', [$room, 'students' => [$two->id, $three->id]]))
            ->assertOk()->assertViewHas('pairs', fn (array $pairs): bool => count($pairs) === 3);
        $this->assertDatabaseCount('room_assignments', 1);
    }

    private function applicant(): User
    {
        $application = DormitoryApplication::factory()->create(['status' => DormitoryApplication::APPROVED]);
        foreach ([
            'sleep' => ['choice' => 'before_11'],
            'cleanliness' => ['choice' => 'clean'],
            'smoking' => ['smokes' => false, 'accepts_smoking' => false],
            'environment' => ['choice' => 'quiet'],
            'study' => ['choice' => 'inside'],
        ] as $criterion => $response) {
            $application->questionnaire()->create(['criterion' => $criterion, 'response' => $response, 'importance' => 1]);
        }

        return $application->applicant;
    }
}
