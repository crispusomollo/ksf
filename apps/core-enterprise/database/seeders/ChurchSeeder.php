<?php

namespace Database\Seeders;

use App\Models\Church\Congregation;
use App\Models\Church\Member;
use App\Models\Church\Ministry;
use App\Models\Church\Pledge;
use Illuminate\Database\Seeder;

class ChurchSeeder extends Seeder
{
    public function run(): void
    {
        $main = Congregation::updateOrCreate(
            ['code' => 'MAIN-HQ'],
            ['name' => 'Main Sanctuary HQ', 'location' => 'Kisumu Central', 'is_active' => true]
        );

        $bandari = Congregation::updateOrCreate(
            ['code' => 'BANDARI-BR'],
            ['name' => 'Bandari Fellowship Branch', 'location' => 'Bandari, Kisumu', 'is_active' => true]
        );

        $youth = Ministry::firstOrCreate(['congregation_id' => $main->id, 'name' => 'Youth & Young Adults'], ['type' => 'ministry']);
        $women = Ministry::firstOrCreate(['congregation_id' => $main->id, 'name' => 'Women of Faith'], ['type' => 'ministry']);
        $cellA = Ministry::firstOrCreate(['congregation_id' => $bandari->id, 'name' => 'Bandari Lakeside Home Cell'], ['type' => 'home_cell']);

        $member1 = Member::updateOrCreate(
            ['member_number' => 'CH-2026-0001'],
            [
                'congregation_id' => $main->id,
                'ministry_id' => $women->id,
                'first_name' => 'Grace',
                'last_name' => 'Achieng',
                'phone' => '254711223344',
                'gender' => 'female',
                'date_joined' => '2024-01-14',
                'membership_status' => 'active',
            ]
        );

        Member::updateOrCreate(
            ['member_number' => 'CH-2026-0002'],
            [
                'congregation_id' => $bandari->id,
                'ministry_id' => $cellA->id,
                'first_name' => 'Peter',
                'last_name' => 'Odhiambo',
                'phone' => '254722334455',
                'gender' => 'male',
                'date_joined' => '2025-03-02',
                'membership_status' => 'active',
            ]
        );

        Pledge::firstOrCreate(
            ['congregation_id' => $main->id, 'member_id' => $member1->id, 'project_name' => 'Main Sanctuary Roof & Sound Project'],
            ['target_amount' => 100000.00, 'paid_amount' => 0, 'due_date' => '2026-12-31', 'status' => 'open']
        );
    }
}

