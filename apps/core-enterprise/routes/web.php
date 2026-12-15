<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProfileController;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

use App\Http\Controllers\Church\ChurchDashboardController;
use App\Http\Controllers\PrayerMtn\PrayerMtnDashboardController;
use App\Http\Controllers\SystemConfigController;
use App\Http\Controllers\Media\MediaDashboardController;
use App\Http\Controllers\Sacco\SaccoDashboardController;
use App\Http\Controllers\OperationsHubController;
use App\Http\Controllers\Education\EducationDashboardController;
use App\Http\Controllers\Property\PropertyDashboardController;
use App\Http\Controllers\AuditConsoleController;
use App\Http\Controllers\HrPayrollController;
use App\Http\Controllers\Api\V1\MobileOperationsController;

Route::get('/', function () {
    return Inertia::render('Welcome', [
        'canLogin' => Route::has('login'),
        'canRegister' => Route::has('register'),
        'laravelVersion' => Application::VERSION,
        'phpVersion' => PHP_VERSION,
    ]);
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('/dashboard/journal-entries', [DashboardController::class, 'storeEntry'])->name('journal-entries.store');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('/church', [ChurchDashboardController::class, 'index'])->name('church.index');
    Route::post('/church/members', [ChurchDashboardController::class, 'storeMember'])->name('church.members.store');
    Route::post('/church/givings', [ChurchDashboardController::class, 'storeGiving'])->name('church.givings.store');

    Route::get('/prayer-mountain', [PrayerMtnDashboardController::class, 'index'])->name('prayer-mtn.index');
    Route::post('/prayer-mountain/facilities', [PrayerMtnDashboardController::class, 'storeFacility'])->name('prayer-mtn.facilities.store');
    Route::post('/prayer-mountain/bookings', [PrayerMtnDashboardController::class, 'storeBooking'])->name('prayer-mtn.bookings.store');
    Route::post('/prayer-mountain/payments', [PrayerMtnDashboardController::class, 'storePayment'])->name('prayer-mtn.payments.store');

    Route::get('/config', [SystemConfigController::class, 'index'])->name('config.index');
    Route::post('/config/entities', [SystemConfigController::class, 'storeEntity'])->name('config.entities.store');
    Route::post('/config/accounts', [SystemConfigController::class, 'storeAccount'])->name('config.accounts.store');
    Route::post('/config/routing-rules', [SystemConfigController::class, 'storeRoutingRule'])->name('config.routing.store');
    Route::post('/config/congregations', [SystemConfigController::class, 'storeCongregation'])->name('config.congregations.store');
    Route::post('/config/ministries', [SystemConfigController::class, 'storeMinistry'])->name('config.ministries.store');
    Route::post('/config/roles', [SystemConfigController::class, 'assignRole'])->name('config.roles.store');

    Route::post('/config/users', [SystemConfigController::class, 'storeUser'])->name('config.users.store');
    Route::patch('/config/users/{targetUser}', [SystemConfigController::class, 'updateUser'])->name('config.users.update');
    Route::delete('/config/roles/{role}', [SystemConfigController::class, 'revokeRole'])->name('config.roles.revoke');
    Route::post('/config/settings', [SystemConfigController::class, 'saveSettings'])->name('config.settings.save');
    Route::post('/config/backups', [SystemConfigController::class, 'triggerBackup'])->name('config.backups.trigger');
    Route::get('/config/backups/{filename}', [SystemConfigController::class, 'downloadBackup'])->name('config.backups.download');

    Route::post('/config/accounts', [SystemConfigController::class, 'storeAccount'])->name('config.accounts.store');
    Route::post('/config/fiscal-periods', [SystemConfigController::class, 'storeFiscalPeriod'])->name('config.periods.store');
    Route::patch('/config/fiscal-periods/{period}/toggle', [SystemConfigController::class, 'toggleFiscalPeriod'])->name('config.periods.toggle');
    Route::post('/config/queue/retry', [SystemConfigController::class, 'retryFailedJobs'])->name('config.queue.retry');
    Route::delete('/config/tokens/{tokenId}', [SystemConfigController::class, 'revokeMobileToken'])->name('config.tokens.revoke');

    Route::get('/media', [MediaDashboardController::class, 'index'])->name('media.index');
    Route::post('/media/rate-cards', [MediaDashboardController::class, 'storeRateCard'])->name('media.rates.store');
    Route::post('/media/campaigns', [MediaDashboardController::class, 'storeCampaign'])->name('media.campaigns.store');
    Route::post('/media/payments', [MediaDashboardController::class, 'storePayment'])->name('media.payments.store');

    Route::get('/sacco', [SaccoDashboardController::class, 'index'])->name('sacco.index');
    Route::post('/sacco/members', [SaccoDashboardController::class, 'storeMember'])->name('sacco.members.store');
    Route::post('/sacco/contributions', [SaccoDashboardController::class, 'storeContribution'])->name('sacco.contributions.store');
    Route::post('/sacco/loans', [SaccoDashboardController::class, 'storeLoan'])->name('sacco.loans.store');
    Route::post('/sacco/loans/{loan}/disburse', [SaccoDashboardController::class, 'disburseLoan'])->name('sacco.loans.disburse');
    Route::post('/sacco/repayments', [SaccoDashboardController::class, 'storeRepayment'])->name('sacco.repayments.store');

    Route::get('/fleet-procurement', [OperationsHubController::class, 'index'])->name('ops.index');
    Route::post('/fleet-procurement/vehicles', [OperationsHubController::class, 'storeVehicle'])->name('ops.vehicles.store');
    Route::post('/fleet-procurement/trips', [OperationsHubController::class, 'dispatchTrip'])->name('ops.trips.store');
    Route::patch('/fleet-procurement/trips/{trip}/complete', [OperationsHubController::class, 'completeTrip'])->name('ops.trips.complete');
    Route::post('/fleet-procurement/fuel', [OperationsHubController::class, 'storeFuel'])->name('ops.fuel.store');
    Route::post('/fleet-procurement/suppliers', [OperationsHubController::class, 'storeSupplier'])->name('ops.suppliers.store');
    Route::post('/fleet-procurement/requisitions', [OperationsHubController::class, 'storeRequisition'])->name('ops.requisitions.store');
    Route::post('/fleet-procurement/requisitions/{requisition}/approve', [OperationsHubController::class, 'approveRequisition'])->name('ops.requisitions.approve');
    Route::post('/fleet-procurement/requisitions/{requisition}/receive', [OperationsHubController::class, 'receiveGrn'])->name('ops.requisitions.receive');

    Route::get('/education', [EducationDashboardController::class, 'index'])->name('education.index');
    Route::post('/education/programs', [EducationDashboardController::class, 'storeProgram'])->name('education.programs.store');
    Route::post('/education/students', [EducationDashboardController::class, 'storeStudent'])->name('education.students.store');
    Route::post('/education/payments', [EducationDashboardController::class, 'storePayment'])->name('education.payments.store');

    Route::get('/property', [PropertyDashboardController::class, 'index'])->name('property.index');
    Route::post('/property/assets', [PropertyDashboardController::class, 'storeProperty'])->name('property.assets.store');
    Route::post('/property/units', [PropertyDashboardController::class, 'storeUnit'])->name('property.units.store');
    Route::post('/property/rent', [PropertyDashboardController::class, 'storeRent'])->name('property.rent.store');
    Route::post('/property/boqs/{boq}/payout', [PropertyDashboardController::class, 'payoutBoq'])->name('property.boqs.payout');

    Route::get('/audit', [AuditConsoleController::class, 'index'])->name('audit.index');

    Route::get('/hr-payroll', [HrPayrollController::class, 'index'])->name('hr.index');
    Route::post('/hr-payroll/employees', [HrPayrollController::class, 'storeEmployee'])->name('hr.employees.store');
    Route::post('/hr-payroll/runs', [HrPayrollController::class, 'generateRun'])->name('hr.runs.store');
    Route::post('/hr-payroll/runs/{payrollRun}/approve', [HrPayrollController::class, 'approveRun'])->name('hr.runs.approve');

    Route::get('/mobile/approvals', [MobileOperationsController::class, 'pendingApprovals']);
    Route::post('/mobile/approvals/loans/{loan}', [MobileOperationsController::class, 'approveLoan']);
    Route::post('/mobile/approvals/lpos/{requisition}', [MobileOperationsController::class, 'approveLpo']);
    Route::post('/mobile/approvals/payroll/{payrollRun}', [MobileOperationsController::class, 'approvePayroll']);

    Route::get('/mobile/field/lookups', [MobileOperationsController::class, 'fieldLookups']);
    Route::post('/mobile/field/church-giving', [MobileOperationsController::class, 'recordChurchGiving']);

});

require __DIR__.'/auth.php';
