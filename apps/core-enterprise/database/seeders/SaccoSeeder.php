<?php

namespace Database\Seeders;

use App\Models\Sacco\LoanProduct;
use App\Models\Sacco\SaccoMember;
use Illuminate\Database\Seeder;

class SaccoSeeder extends Seeder
{
    public function run(): void
    {
        LoanProduct::updateOrCreate(
            ['code' => 'DEV-LOAN'],
            ['name' => 'Development Loan (3x Deposits)', 'annual_interest_rate' => 12.00, 'max_months' => 36, 'deposit_multiplier' => 3.00]
        );

        LoanProduct::updateOrCreate(
            ['code' => 'EMERG-LOAN'],
            ['name' => 'Emergency Instant Loan', 'annual_interest_rate' => 14.00, 'max_months' => 12, 'deposit_multiplier' => 2.00]
        );

        SaccoMember::updateOrCreate(
            ['member_number' => 'SACCO-2026-0001'],
            [
                'first_name' => 'Grace',
                'last_name' => 'Achieng',
                'national_id' => '28491022',
                'phone' => '254711223344',
                'source_entity_code' => 'CHURCH',
                'share_capital_balance' => 20000.00,
                'deposits_balance' => 150000.00,
                'status' => 'active',
                'joined_date' => '2024-02-10',
            ]
        );
    }
}

