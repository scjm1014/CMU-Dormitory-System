<?php

namespace Tests\Feature;

use App\Models\Bed;
use App\Models\DormitoryApplication;
use App\Models\Room;
use App\Models\RoomAssignment;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoomAssignmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_a_manager_can_assign_an_approved_student_and_change_occupancy(): void
    {
        $application = DormitoryApplication::factory()->create(['status' => DormitoryApplication::APPROVED]);
        $bed = Bed::factory()->create();
        $manager = User::factory()->create(['role' => User::MANAGER]);
        $target = ['user_id' => $application->user_id, 'bed_id' => $bed->id];
        $this->actingAs($application->applicant)->post(route('manage.assignments.store'), $target)->assertForbidden();

        $this->actingAs($manager)->get(route('manage.assignments.index'))->assertOk()->assertSee($application->applicant->name);
        $this->post(route('manage.assignments.store'), $target)->assertSessionHasNoErrors();

        $assignment = RoomAssignment::active()->sole();
        $resident = $application->applicant->refresh();
        $this->assertSame(User::RESIDENT, $resident->role);
        $this->get(route('manage.dashboard'))->assertOk()->assertViewHas('occupied', 1);
        $this->actingAs($resident)->get(route('assignments.mine'))->assertOk()->assertSee($bed->label);

        $this->actingAs($manager)->patch(route('manage.assignments.release', $assignment))->assertSessionHasNoErrors();
        $this->get(route('manage.dashboard'))->assertOk()->assertViewHas('occupied', 0);
        $this->assertNotNull($assignment->refresh()->ended_at);
        $this->assertSame($manager->id, $assignment->ended_by);
        $this->get(route('manage.assignments.history'))->assertOk()->assertSee($resident->name);
    }

    public function test_occupied_beds_and_students_with_active_assignments_cannot_be_reassigned(): void
    {
        $first = RoomAssignment::factory()->create();
        $second = User::factory()->create(['role' => User::RESIDENT]);
        $otherBed = Bed::factory()->create();
        $this->actingAs(User::factory()->create(['role' => User::MANAGER]));

        $this->post(route('manage.assignments.store'), ['user_id' => $second->id, 'bed_id' => $first->bed_id])
            ->assertSessionHasErrors('bed_id');
        $this->post(route('manage.assignments.store'), ['user_id' => $first->user_id, 'bed_id' => $otherBed->id])
            ->assertSessionHasErrors('user_id');
        $this->assertDatabaseCount('room_assignments', 1);
    }

    public function test_a_manager_cannot_create_more_active_beds_than_the_room_capacity(): void
    {
        $room = Room::factory()->create(['capacity' => 1]);
        Bed::factory()->for($room)->create();
        $manager = User::factory()->create(['role' => User::MANAGER]);

        $this->actingAs($manager)->get(route('manage.dormitories.show', $room->dormitory))->assertOk();
        $this->post(route('manage.beds.store', $room), ['label' => 'Too many'])->assertSessionHasErrors('label');
        $this->assertDatabaseCount('beds', 1);
    }

    public function test_database_rejects_a_second_active_assignment_for_the_same_bed(): void
    {
        $assignment = RoomAssignment::factory()->create();
        $this->expectException(UniqueConstraintViolationException::class);

        RoomAssignment::factory()->create(['bed_id' => $assignment->bed_id]);
    }
}
