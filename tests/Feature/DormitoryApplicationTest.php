<?php

namespace Tests\Feature;

use App\Models\ApplicationForm;
use App\Models\DormitoryApplication;
use App\Models\User;
use Database\Seeders\ProvisionalApplicationFormSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DormitoryApplicationTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_application_records_its_published_form_and_all_five_questionnaire_criteria(): void
    {
        $this->seed(ProvisionalApplicationFormSeeder::class);
        $student = User::factory()->create();
        $form = ApplicationForm::where('version', 1)->sole();

        $this->actingAs($student)->get(route('applications.create'))->assertOk()->assertSee('Provisional dormitory application');
        $this->post(route('applications.store'), $this->submission($form))->assertSessionHasNoErrors();

        $application = DormitoryApplication::sole();
        $this->assertSame($form->id, $application->application_form_id);
        $this->assertSame(DormitoryApplication::SUBMITTED, $application->status);
        $this->assertCount(5, $application->questionnaire);
        $this->assertSame('TEST-001', $application->answers['student_number']);
        $this->assertStringNotContainsString('TEST-001', DB::table('dormitory_applications')->sole()->answers);
        $this->get(route('applications.show', $application))->assertOk()->assertSee('TEST-001');
        $this->post(route('applications.store'), $this->submission($form))->assertSessionHasErrors('form_id');
        $this->assertDatabaseCount('dormitory_applications', 1);

        $this->actingAs(User::factory()->create())->get(route('applications.show', $application))->assertNotFound();
    }

    public function test_submission_rejects_bad_preferences_and_required_answers(): void
    {
        $this->seed(ProvisionalApplicationFormSeeder::class);
        $form = ApplicationForm::where('version', 1)->sole();
        $payload = $this->submission($form);
        unset($payload['answers']['student_number']);
        $payload['preferences']['sleep']['importance'] = 6;

        $this->actingAs(User::factory()->create())->post(route('applications.store'), $payload)
            ->assertSessionHasErrors(['answers.student_number', 'preferences.sleep.importance']);
        $this->assertDatabaseEmpty('dormitory_applications');
    }

    public function test_only_a_manager_can_record_a_decision_and_final_decisions_are_immutable(): void
    {
        $application = DormitoryApplication::factory()->create();
        $route = route('manage.applications.decide', $application);
        $data = ['status' => DormitoryApplication::APPROVED];

        $this->actingAs($application->applicant)->patch($route, $data)->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => User::MANAGER]))->patch($route, $data)
            ->assertRedirectToRoute('applications.show', $application);
        $this->patch($route, ['status' => 'rejected', 'remarks' => 'A second decision'])->assertSessionHasErrors('status');
        $this->assertSame(DormitoryApplication::APPROVED, $application->refresh()->status);
        $this->assertSame(DormitoryApplication::APPROVED, $application->history()->sole()->status);
    }

    public function test_files_are_validated_and_can_only_be_downloaded_by_the_owner_or_a_manager(): void
    {
        Storage::fake('local');
        $this->seed(ProvisionalApplicationFormSeeder::class);
        $form = ApplicationForm::where('version', 1)->sole();
        $form = ApplicationForm::factory()->create(['version' => 2, 'sections' => [...$form->sections, [
            'title' => 'Requirements',
            'questions' => [['id' => 'proof', 'label' => 'Proof', 'type' => 'file', 'enabled' => true, 'required' => true, 'options' => []]],
        ]]]);
        $owner = User::factory()->create();
        $payload = $this->submission($form);
        $payload['answers']['proof'] = UploadedFile::fake()->create('proof.txt', 10, 'text/plain');

        $this->actingAs($owner)->post(route('applications.store'), $payload)->assertSessionHasErrors('answers.proof');

        $payload['answers']['proof'] = UploadedFile::fake()->create('proof.pdf', 10, 'application/pdf');
        $this->post(route('applications.store'), $payload)->assertSessionHasNoErrors();

        $application = DormitoryApplication::sole();
        Storage::disk('local')->assertExists($application->answers['proof']);
        $route = route('applications.attachment', [$application, 'proof']);
        $this->get($route)->assertOk();
        $this->actingAs(User::factory()->create())->get($route)->assertNotFound();
        $this->actingAs(User::factory()->create(['role' => User::MANAGER]))->get($route)->assertOk();
    }

    private function submission(ApplicationForm $form): array
    {
        return [
            'form_id' => $form->id,
            'answers' => [
                'phone' => '555-0100',
                'student_number' => 'TEST-001',
                'program' => 'Example degree',
                'emergency_name' => 'Test Contact',
                'emergency_phone' => '555-0101',
            ],
            'preferences' => [
                'sleep' => ['choice' => 'before_11', 'importance' => 1],
                'cleanliness' => ['choice' => 'clean', 'importance' => 2],
                'smoking' => ['smokes' => '0', 'accepts_smoking' => '0', 'importance' => 1],
                'environment' => ['choice' => 'quiet', 'importance' => 3],
                'study' => ['choice' => 'inside', 'importance' => 4],
            ],
        ];
    }
}
