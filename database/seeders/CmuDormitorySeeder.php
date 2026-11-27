<?php

namespace Database\Seeders;

use App\Models\Dormitory;
use Illuminate\Database\Seeder;

class CmuDormitorySeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            'Cattleya Residence Hall', 'Gardenia Residence Hall', 'Lawaan Student Village',
            'Mahogany Residence Hall', 'Rose Residence Hall', 'Sunrise Residence Hall',
        ] as $name) {
            Dormitory::firstOrCreate(['name' => $name]);
        }
    }
}
