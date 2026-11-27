<?php

namespace Tests\Feature;

use App\Models\ResidentConcern;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ResidentConcernTest extends TestCase
{
    use RefreshDatabase;

    public function test_resident_submits_and_tracks_a_maintenance_request_while_manager_records_resolution(): void
    {
        Storage::fake('local');
        $resident = User::factory()->create(['role' => User::RESIDENT]);
        $another = User::factory()->create(['role' => User::RESIDENT]);
        $manager = User::factory()->create(['role' => User::MANAGER]);
        $payload = ['type' => 'maintenance', 'subject' => 'Sample plumbing request', 'category' => 'Plumbing',
            'description' => 'A fictional maintenance issue.', 'photo' => UploadedFile::fake()->image('photo.jpg')];

        $this->actingAs(User::factory()->create())->post(route('concerns.store'), $payload)->assertForbidden();
        $this->actingAs($resident)->get(route('concerns.create', ['type' => 'maintenance']))->assertOk();
        $this->post(route('concerns.store'), $payload)->assertSessionHasNoErrors();
        $concern = ResidentConcern::sole();

        $this->actingAs($another)->get(route('concerns.show', $concern))->assertNotFound();
        $this->get(route('concerns.photo', $concern))->assertNotFound();
        $this->actingAs($resident)->get(route('concerns.photo', $concern))->assertOk();

        $route = route('manage.concerns.update', $concern);
        $change = ['status' => 'resolved', 'priority' => 'high', 'category' => 'Plumbing'];
        $this->patch($route, $change)->assertForbidden();
        $this->actingAs($manager)->patch($route, $change)->assertSessionHasErrors('resolution');
        $this->patch($route, [...$change, 'resolution' => 'Fictional repair completed.'])->assertSessionHasNoErrors();

        $this->assertNotNull($concern->refresh()->resolved_at);
        $this->assertSame(2, $concern->updates()->count());
        $this->assertSame(2, $resident->unreadNotifications()->count());
        $this->actingAs($resident)->get(route('concerns.show', $concern))->assertOk()->assertSee('Fictional repair completed.');
    }

    public function test_complaint_uses_its_own_categories(): void
    {
        $resident = User::factory()->create(['role' => User::RESIDENT]);
        $payload = ['type' => 'complaint', 'subject' => 'Example complaint', 'description' => 'Fictional concern.'];
        $this->actingAs($resident)->post(route('concerns.store'), [...$payload, 'category' => 'Plumbing'])
            ->assertSessionHasErrors('category');
        $this->post(route('concerns.store'), [...$payload, 'category' => 'Noise'])->assertSessionHasNoErrors();

        $this->assertSame('complaint', ResidentConcern::sole()->type);
    }
}
