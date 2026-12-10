<?php

namespace Tests\Feature;

use App\Models\ApplicationForm;
use App\Models\DormitoryApplication;
use App\Models\User;
use Database\Seeders\ProvisionalApplicationFormSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApplicationFormBuilderTest extends TestCase
{
    use RefreshDatabase;

    public function test_manager_can_build_preview_and_publish_a_new_snapshot(): void
    {
        $this->seed(ProvisionalApplicationFormSeeder::class);
        $manager = User::factory()->create(['role' => User::MANAGER]);
        $original = ApplicationForm::where('version', 1)->sole();
        $historicApplication = DormitoryApplication::factory()->for($original, 'form')->create([
            'answers' => ['student_number' => 'HISTORIC-001'],
        ]);
        $definition = [[
            'title' => 'Academic',
            'questions' => [
                ['id' => 'program', 'label' => 'Degree program', 'type' => 'select', 'enabled' => true, 'required' => true, 'options' => ['Program A', 'Program B']],
                ['id' => 'attachment', 'label' => 'Supporting document', 'type' => 'file', 'enabled' => false, 'required' => false, 'options' => []],
            ],
        ]];
        $this->actingAs($manager)->get(route('manage.form.edit'))->assertOk();
        $this->put(route('manage.form.save'), [
            'revision' => 0, 'title' => 'Updated provisional form', 'definition' => json_encode($definition),
        ])->assertSessionHasNoErrors();

        $this->get(route('manage.form.preview'))->assertOk()
            ->assertSee('Degree program')->assertDontSee('Supporting document');

        $this->post(route('manage.form.publish'), ['revision' => 1])->assertSessionHasNoErrors();

        $this->assertSame($definition, ApplicationForm::where('version', 2)->sole()->sections);
        $this->assertSame('Provisional dormitory application', ApplicationForm::where('version', 1)->sole()->title);
        $this->get(route('applications.show', $historicApplication))->assertOk()
            ->assertSee('Student number')->assertSee('HISTORIC-001')->assertDontSee('Degree program');
        $this->post(route('manage.form.publish'), ['revision' => 1])->assertSessionHasErrors('revision');
        $this->assertDatabaseCount('application_forms', 3);
    }

    public function test_students_cannot_edit_or_publish_forms(): void
    {
        $this->actingAs(User::factory()->create())->get(route('manage.form.edit'))->assertForbidden();
        $this->put(route('manage.form.save'))->assertForbidden();
        $this->post(route('manage.form.publish'))->assertForbidden();
    }
}
