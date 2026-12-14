<?php

namespace Database\Seeders;

use App\Models\Property\ConstructionBoq;
use App\Models\Property\Property;
use App\Models\Property\PropertyUnit;
use Illuminate\Database\Seeder;

class PropertySeeder extends Seeder
{
    public function run(): void
    {
        $plaza = Property::updateOrCreate(
            ['code' => 'IMANI-PLAZA'],
            ['name' => 'Imani Commercial Plaza', 'location' => 'Kisumu CBD', 'type' => 'commercial']
        );

        PropertyUnit::updateOrCreate(
            ['unit_code' => 'IMANI-G01'],
            [
                'property_id' => $plaza->id,
                'tenant_name' => 'Lakeview Pharmacy Ltd',
                'tenant_phone' => '254720112233',
                'monthly_rent' => 65000.00,
                'status' => 'occupied',
            ]
        );

        PropertyUnit::updateOrCreate(
            ['unit_code' => 'IMANI-F02'],
            [
                'property_id' => $plaza->id,
                'tenant_name' => null,
                'tenant_phone' => null,
                'monthly_rent' => 45000.00,
                'status' => 'vacant',
            ]
        );

        ConstructionBoq::updateOrCreate(
            ['boq_code' => 'BOQ-2026-001'],
            [
                'property_id' => $plaza->id,
                'milestone_name' => 'Solar Rooftop & Backup Inverter Installation',
                'contractor_name' => 'Nyanza Grid Engineering Ltd',
                'budget_amount' => 850000.00,
                'spent_amount' => 0,
                'status' => 'active',
            ]
        );
    }
}

