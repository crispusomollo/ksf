<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\ChartOfAccount;
use App\Models\Church\Congregation;
use App\Models\Employee;
use App\Models\Entity;
use App\Models\FiscalPeriod;
use App\Models\User;
use App\Services\AuditReconciliationService;
use App\Services\Church\ChurchGivingService;
use App\Services\KenyaPayrollService;
use App\Services\LedgerPostingService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Tests\TestCase;

class EnterpriseAuditIntegrityTest extends TestCase
{
    use DatabaseTransactions;

    protected array $connectionsToTransact = ['pgsql', 'church_pgsql'];

    protected function setUp(): void
    {
        parent::setUp();

        // Execute queued cross-database ledger sync jobs immediately during tests
        Config::set('queue.default', 'sync');

        // Ensure core baseline entities and accounts exist for isolated test runs
        Entity::firstOrCreate(['code' => 'CHURCH'], ['name' => 'Main Sanctuary & Ministries', 'is_active' => true]);
        Entity::firstOrCreate(['code' => 'SACCO'], ['name' => 'Group SACCO Society', 'is_active' => true]);

        ChartOfAccount::firstOrCreate(['account_code' => '1000'], ['name' => 'Cash & M-Pesa Clearing', 'type' => 'asset', 'is_active' => true]);
        ChartOfAccount::firstOrCreate(['account_code' => '1010'], ['name' => 'Group Operating Bank', 'type' => 'asset', 'is_active' => true]);
        ChartOfAccount::firstOrCreate(['account_code' => '2200'], ['name' => 'Statutory Payroll Deductions Payable', 'type' => 'liability', 'is_active' => true]);
        ChartOfAccount::firstOrCreate(['account_code' => '4100'], ['name' => 'Tithes, Offerings & Retreat Revenue', 'type' => 'revenue', 'is_active' => true]);
        ChartOfAccount::firstOrCreate(['account_code' => '5000'], ['name' => 'Staff Payroll & Allowances', 'type' => 'expense', 'is_active' => true]);
    }

    public function test_ledger_rejects_unbalanced_double_entry_journals(): void
    {
        $ledger = app(LedgerPostingService::class);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Unbalanced journal entry');

        $ledger->postEntry(
            entityCode: 'CHURCH',
            referenceNumber: 'TEST-UNBAL-' . uniqid(),
            description: 'Unbalanced entry test',
            entryDate: now()->toDateString(),
            lines: [
                ['account_code' => '1000', 'debit' => 5000.00],
                ['account_code' => '4100', 'credit' => 4999.99],
            ]
        );
    }

    public function test_closed_fiscal_period_blocks_journal_postings(): void
    {
        $admin = User::factory()->create();
        $this->actingAs($admin);

        FiscalPeriod::updateOrCreate(
            ['period_code' => '2025-01'],
            [
                'name' => 'January 2025 (Audited)',
                'start_date' => '2025-01-01',
                'end_date' => '2025-01-31',
                'status' => 'closed',
                'closed_by' => $admin->id,
                'closed_at' => now(),
            ]
        );

        $ledger = app(LedgerPostingService::class);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('CLOSED by Audit');

        $ledger->postEntry(
            entityCode: 'CHURCH',
            referenceNumber: 'TEST-LOCKED-' . uniqid(),
            description: 'Attempted backdated entry into closed period',
            entryDate: '2025-01-15',
            lines: [
                ['account_code' => '1000', 'debit' => 1000.00],
                ['account_code' => '4100', 'credit' => 1000.00],
            ]
        );
    }

    public function test_church_giving_reconciles_zero_variance_with_core_gl_and_logs_audit(): void
    {
        $admin = User::factory()->create();
        $this->actingAs($admin);

        $congregation = Congregation::firstOrCreate(
            ['code' => 'TEST-HQ'],
            ['name' => 'Test Sanctuary HQ', 'location' => 'Kisumu', 'is_active' => true]
        );

        $ref = 'TEST-CH-' . strtoupper(uniqid());
        $givingService = app(ChurchGivingService::class);

        $giving = $givingService->recordGiving([
            'congregation_id' => $congregation->id,
            'reference_number' => $ref,
            'category' => 'tithe',
            'payment_method' => 'mpesa',
            'amount' => 12500.00,
            'given_date' => now()->toDateString(),
        ]);

        // 1. Verify immutable audit log was created
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'church.giving_recorded',
            'auditable_id' => $giving->id,
        ]);

        // 2. Verify Core General Ledger received the exact balanced entry
        $this->assertDatabaseHas('journal_entries', [
            'reference_number' => $ref,
            'source_module' => 'church',
            'status' => 'posted',
        ]);

        // 3. Verify Cross-Database Reconciliation reports ZERO variance for CHURCH
        $reconciliation = collect(app(AuditReconciliationService::class)->getCrossDatabaseReconciliation())
            ->firstWhere('code', 'CHURCH');

        $this->assertNotNull($reconciliation);
        $this->assertEquals(0.0, $reconciliation['variance']);
        $this->assertEquals('RECONCILED', $reconciliation['status']);
    }

    public function test_kenya_statutory_payroll_computes_deductions_and_posts_balanced_gl(): void
    {
        $admin = User::factory()->create();
        $this->actingAs($admin);

        $church = Entity::where('code', 'CHURCH')->firstOrFail();

        $employee = Employee::create([
            'primary_entity_id' => $church->id,
            'staff_number' => 'EMP-TEST-' . rand(1000, 9999),
            'first_name' => 'Daniel',
            'last_name' => 'Otieno',
            'job_title' => 'Senior Administrator',
            'basic_salary' => 80000.00,
            'status' => 'active',
        ]);

        $payrollService = app(KenyaPayrollService::class);
        $ledgerService = app(LedgerPostingService::class);

        // Verify statutory breakdown for KES 80,000 gross:
        // NSSF (6% capped at 72k) = 4,320.00
        // SHIF (2.75% of 80k) = 2,200.00
        // Housing Levy (1.5% of 80k) = 1,200.00
        $calc = $payrollService->calculateStatutoryBreakdown(80000.00);
        $this->assertEquals(4320.00, $calc['nssf_deduction']);
        $this->assertEquals(2200.00, $calc['shif_deduction']);
        $this->assertEquals(1200.00, $calc['housing_levy']);
        $this->assertGreaterThan(0, $calc['paye_tax']);
        $this->assertEquals(80000.00, round($calc['net_pay'] + $calc['total_deductions'], 2));

        // Generate and approve a test payroll run for a future period
        $period = '2099-01';
        $run = $payrollService->generateMonthlyRun($period, '2099-01-28');
        $postedRun = $payrollService->approveAndPostToLedger($run, $ledgerService);

        $this->assertEquals('approved_posted', $postedRun->status);

        // Verify Trial Balance remains strictly balanced (Debits == Credits)
        $financials = app(AuditReconciliationService::class)->getTrialBalanceAndPnl();
        $this->assertTrue($financials['trial_balance']['is_balanced']);
    }
}
