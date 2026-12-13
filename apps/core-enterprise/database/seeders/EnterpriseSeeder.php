<?php

namespace Database\Seeders;

use App\Models\ChartOfAccount;
use App\Models\Entity;
use App\Services\LedgerPostingService;
use Illuminate\Database\Seeder;

class EnterpriseSeeder extends Seeder
{
    public function run(LedgerPostingService $ledger): void
    {
        $entities = [
            ['code' => 'SACCO', 'name' => 'Group SACCO Society'],
            ['code' => 'SCHOOL', 'name' => 'Academy & Junior School'],
            ['code' => 'INSTITUTE', 'name' => 'Technical Training Institute'],
            ['code' => 'CHURCH', 'name' => 'Main Sanctuary & Ministries'],
            ['code' => 'PRAYER_MTN', 'name' => 'Prayer Mountain Retreat Center'],
            ['code' => 'PROPERTY', 'name' => 'Property & Real Estate Holdings'],
            ['code' => 'MEDIA', 'name' => 'Broadcast & Digital Media'],
        ];

        foreach ($entities as $entity) {
            Entity::updateOrCreate(['code' => $entity['code']], $entity);
        }

        $accounts = [
            ['account_code' => '1000', 'name' => 'Cash & M-Pesa Paybill Clearing', 'type' => 'asset'],
            ['account_code' => '1010', 'name' => 'KCB Group Operating Bank Account', 'type' => 'asset'],
            ['account_code' => '1200', 'name' => 'SACCO Member Loans Receivable', 'type' => 'asset'],
            ['account_code' => '2000', 'name' => 'SACCO Member Savings & Deposits', 'type' => 'liability'],
            ['account_code' => '2100', 'name' => 'Accounts Payable & Suppliers', 'type' => 'liability'],
            ['account_code' => '3000', 'name' => 'Group Retained Capital', 'type' => 'equity'],
            ['account_code' => '4000', 'name' => 'Tuition & Training Fee Revenue', 'type' => 'revenue'],
            ['account_code' => '4100', 'name' => 'Tithes, Offerings & Retreat Bookings', 'type' => 'revenue'],
            ['account_code' => '4200', 'name' => 'Rental & Media Advertising Revenue', 'type' => 'revenue'],
            ['account_code' => '5000', 'name' => 'Staff Payroll & Allowances', 'type' => 'expense'],
            ['account_code' => '5100', 'name' => 'Utilities & Facility Operations', 'type' => 'expense'],
        ];

        foreach ($accounts as $account) {
            ChartOfAccount::updateOrCreate(['account_code' => $account['account_code']], $account);
        }

        // Seed sample transactions if ledger is empty
        if (\App\Models\JournalEntry::count() === 0) {
            $ledger->postEntry(
                entityCode: 'SCHOOL',
                referenceNumber: 'MPESA-SH90128X',
                description: 'Term 1 Tuition Fee Collection Batch',
                entryDate: now()->toDateString(),
                lines: [
                    ['account_code' => '1000', 'debit' => 250000.00],
                    ['account_code' => '4000', 'credit' => 250000.00],
                ],
                sourceModule: 'school'
            );

            $ledger->postEntry(
                entityCode: 'SACCO',
                referenceNumber: 'MPESA-SC44109P',
                description: 'Member Monthly Share & Deposit Contributions',
                entryDate: now()->toDateString(),
                lines: [
                    ['account_code' => '1000', 'debit' => 480000.00],
                    ['account_code' => '2000', 'credit' => 480000.00],
                ],
                sourceModule: 'sacco'
            );
        }
    }
}

