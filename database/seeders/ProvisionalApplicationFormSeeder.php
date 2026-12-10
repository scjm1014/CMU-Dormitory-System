<?php

namespace Database\Seeders;

use App\Models\ApplicationForm;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ProvisionalApplicationFormSeeder extends Seeder
{
    public function run(): void
    {
        $sections = [
            ['title' => 'Personal information', 'questions' => [
                ['id' => 'preferred_name', 'label' => 'Preferred name', 'type' => 'text', 'required' => false, 'enabled' => true, 'options' => []],
            ]],
            ['title' => 'Contact information', 'questions' => [
                ['id' => 'phone', 'label' => 'Contact number', 'type' => 'text', 'required' => true, 'enabled' => true, 'options' => []],
            ]],
            ['title' => 'Academic information', 'questions' => [
                ['id' => 'student_number', 'label' => 'Student number', 'type' => 'text', 'required' => true, 'enabled' => true, 'options' => []],
                ['id' => 'program', 'label' => 'Academic program', 'type' => 'text', 'required' => true, 'enabled' => true, 'options' => []],
                ['id' => 'year_level', 'label' => 'Year level', 'type' => 'number', 'required' => false, 'enabled' => true, 'options' => []],
            ]],
            ['title' => 'Emergency contact', 'questions' => [
                ['id' => 'emergency_name', 'label' => 'Emergency contact name', 'type' => 'text', 'required' => true, 'enabled' => true, 'options' => []],
                ['id' => 'emergency_phone', 'label' => 'Emergency contact number', 'type' => 'text', 'required' => true, 'enabled' => true, 'options' => []],
            ]],
            ['title' => 'Dormitory preferences', 'questions' => [
                ['id' => 'hall', 'label' => 'Preferred dormitory', 'type' => 'select', 'required' => false, 'enabled' => true, 'options' => [
                    'Cattleya Residence Hall', 'Gardenia Residence Hall', 'Lawaan Student Village',
                    'Mahogany Residence Hall', 'Rose Residence Hall', 'Sunrise Residence Hall',
                ]],
                ['id' => 'notes', 'label' => 'Additional information the dormitory manager should know', 'type' => 'textarea', 'required' => false, 'enabled' => true, 'options' => []],
            ]],
        ];

        DB::transaction(function () use ($sections): void {
            foreach ([0, 1] as $version) {
                ApplicationForm::firstOrCreate(['version' => $version], [
                    'title' => 'Provisional dormitory application',
                    'sections' => $sections,
                ]);
            }
        });
    }
}
