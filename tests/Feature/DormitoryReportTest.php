<?php

namespace Tests\Feature;

use App\Models\Bed;
use App\Models\Bill;
use App\Models\RoomAssignment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class DormitoryReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_manager_can_filter_occupancy_and_download_a_pdf(): void
    {
        $assignment = RoomAssignment::factory()->create();
        $hall = $assignment->bed->room->dormitory;
        $otherBed = Bed::factory()->create();
        $parameters = ['type' => 'occupancy', 'dormitory_id' => $hall->id];
        $route = route('manage.reports.index', $parameters);

        $this->actingAs(User::factory()->create())->get($route)->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => User::MANAGER]))
            ->get($route)->assertOk()->assertViewHas('rows', fn (array $rows): bool => count($rows) === 1 && $rows[0][4] === 1)
            ->assertDontSee($otherBed->label);
        $pdf = $this->get(route('manage.reports.index', [...$parameters, 'format' => 'pdf']));
        $pdf->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $pdf->getContent());
        $this->assertDatabaseHas('report_logs', ['type' => 'occupancy', 'format' => 'pdf']);
    }

    public function test_excel_export_contains_matching_database_rows_and_preserves_user_text(): void
    {
        if (! extension_loaded('zip')) {
            $this->markTestSkipped('The Excel export requires the PHP ZIP extension.');
        }
        $student = User::factory()->create(['name' => '=Sample student']);
        $bill = Bill::factory()->create(['user_id' => $student->id, 'amount_centavos' => 125050]);
        $manager = User::factory()->create(['role' => User::MANAGER]);

        $response = $this->actingAs($manager)
            ->get(route('manage.reports.index', ['type' => 'billing', 'format' => 'xlsx']));
        $response->assertOk();
        $file = $response->baseResponse->getFile()->getPathname();
        try {
            $worksheet = IOFactory::load($file)->getActiveSheet();
            $this->assertSame($bill->reference, $worksheet->getCell('A2')->getValue());
            $this->assertSame('=Sample student', $worksheet->getCell('C2')->getValue());
            $this->assertSame('s', $worksheet->getCell('C2')->getDataType());
            $this->assertEquals(1250.5, $worksheet->getCell('D2')->getValue());
        } finally {
            unlink($file);
        }
        $this->assertDatabaseHas('report_logs', ['type' => 'billing', 'format' => 'xlsx']);
    }
}
