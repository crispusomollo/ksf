<?php

namespace Database\Seeders;

use App\Models\PrayerMtn\Facility;
use Illuminate\Database\Seeder;

class PrayerMtnSeeder extends Seeder
{
    public function run(): void
    {
        $facilities = [
            ['code' => 'COTTAGE-1', 'name' => 'Executive Pastor Cottage 1', 'type' => 'cottage', 'capacity' => 2, 'rate_per_night' => 4500.00],
            ['code' => 'DORM-A', 'name' => 'Upper Sanctuary Hostel Wing A', 'type' => 'dormitory', 'capacity' => 40, 'rate_per_night' => 15000.00],
            ['code' => 'MAIN-HALL', 'name' => 'Summit Conference & Prayer Hall', 'type' => 'conference_hall', 'capacity' => 200, 'rate_per_night' => 25000.00],
        ];

        foreach ($facilities as $facility) {
            Facility::updateOrCreate(['code' => $facility['code']], $facility);
        }
    }
}

