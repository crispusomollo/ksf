<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\ChartOfAccount;
use App\Models\Church\Congregation;
use App\Models\Church\Ministry;
use App\Models\Entity;
use App\Models\EntityUserRole;
use App\Models\PaymentRoutingRule;
use App\Models\SystemSetting;
use App\Models\User;
use App\Services\AuditService;
use App\Services\SystemHealthAndBackupService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class SystemConfigController extends Controller
{
    public function index(Request $request, SystemHealthAndBackupService $healthService): Response
    {
        $user = $request->user();
        abort_unless($user->isGroupAdmin() || $user->entityRoles()->where('role', 'entity_manager')->exists(), 403);

        $accessibleIds = $user->accessibleEntityIds();

        return Inertia::render('Config/Index', [
            'isGroupAdmin' => $user->isGroupAdmin(),
            'entities' => Entity::whereIn('id', $accessibleIds)->orderBy('id')->get(),
            'accounts' => ChartOfAccount::orderBy('account_code')->get(),
            'routingRules' => PaymentRoutingRule::with(['entity:id,code,name', 'creditAccount:id,account_code,name'])
                ->orderBy('prefix')
                ->get(),
            'congregations' => Congregation::with('ministries')->orderBy('id')->get(),
            'users' => User::with(['entityRoles.entity:id,code,name'])
                ->orderBy('name')
                ->get(['id', 'name', 'email', 'is_active']),
            'settings' => [
                'theme' => SystemSetting::getValue('ui_theme', [
                    'org_name' => 'Enterprise Ecosystem',
                    'primary_color' => 'indigo',
                    'sidebar_mode' => 'light',
                ]),
                'reports' => SystemSetting::getValue('report_config', [
                    'fiscal_year_start' => '01-01',
                    'default_currency' => 'KES',
                    'require_auditor_signoff' => true,
                    'auto_email_daily_digest' => false,
                ]),
            ],
            'telemetry' => $user->isGroupAdmin() ? $healthService->getTelemetry() : null,
            'auditTrail' => AuditLog::with('user:id,name')
                ->where('action', 'like', 'config.%')
                ->latest('id')
                ->take(15)
                ->get(),
            'fiscalPeriods' => \App\Models\FiscalPeriod::with('closedByUser:id,name')
                ->orderByDesc('period_code')
                ->get(),
                'queueStats' => [
                'pending_redis_jobs' => \Illuminate\Support\Facades\Redis::llen('queues:default'),
                'failed_jobs' => \Illuminate\Support\Facades\DB::table('failed_jobs')
                    ->latest('failed_at')
                    ->take(10)
                    ->get(['id', 'uuid', 'queue', 'exception', 'failed_at']),
                ],
            'mobileTokens' => \Laravel\Sanctum\PersonalAccessToken::with('tokenable:id,name,email')
                ->latest('last_used_at')
                ->take(15)
                ->get(['id', 'tokenable_id', 'tokenable_type', 'name', 'last_used_at', 'created_at']),

        ]);
    }

    // --- User Management (Create, Update, Toggle Access, Revoke Role) ---

    public function storeUser(Request $request): RedirectResponse
    {
        abort_unless($request->user()->isGroupAdmin(), 403, 'Only Group Admins can create user accounts.');

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
        ]);

        $newUser = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'is_active' => true,
        ]);

        AuditService::log('config.user_created', null, User::class, $newUser->id, [
            'email' => $newUser->email,
        ]);

        return back()->with('success', "User {$newUser->name} created.");
    }

    public function updateUser(Request $request, User $targetUser): RedirectResponse
    {
        abort_unless($request->user()->isGroupAdmin(), 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'unique:users,email,' . $targetUser->id],
            'is_active' => ['required', 'boolean'],
            'password' => ['nullable', 'string', 'min:8'],
        ]);

        $targetUser->name = $validated['name'];
        $targetUser->email = $validated['email'];
        $targetUser->is_active = $validated['is_active'];
        if (! empty($validated['password'])) {
            $targetUser->password = Hash::make($validated['password']);
        }
        $targetUser->save();

        // If deactivated, immediately revoke active Sanctum mobile tokens
        if (! $targetUser->is_active) {
            $targetUser->tokens()->delete();
        }

        AuditService::log('config.user_updated', null, User::class, $targetUser->id, [
            'email' => $targetUser->email,
            'is_active' => $targetUser->is_active,
        ]);

        return back()->with('success', "User {$targetUser->name} updated.");
    }

    public function revokeRole(Request $request, EntityUserRole $role): RedirectResponse
    {
        abort_unless($request->user()->isGroupAdmin(), 403);

        $meta = ['user_id' => $role->user_id, 'entity_id' => $role->entity_id, 'role' => $role->role];
        $role->delete();

        AuditService::log('config.role_revoked', $meta['entity_id'], EntityUserRole::class, $role->id, $meta);

        return back()->with('success', 'Role assignment revoked and audited.');
    }

    // --- Existing Entity, Account, Routing, Congregation & Role Methods ---

    public function storeEntity(Request $request): RedirectResponse
    {
        abort_unless($request->user()->isGroupAdmin(), 403);

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:20', 'unique:entities,code'],
            'name' => ['required', 'string', 'max:120'],
        ]);

        $entity = Entity::create([
            'code' => strtoupper(trim($validated['code'])),
            'name' => $validated['name'],
            'is_active' => true,
        ]);

        AuditService::log('config.entity_created', $entity->id, Entity::class, $entity->id, [
            'code' => $entity->code,
            'name' => $entity->name,
        ]);

        return back()->with('success', "Entity {$entity->name} provisioned.");
    }

        public function storeAccount(Request $request): RedirectResponse
    {
        abort_unless($request->user()->isGroupAdmin(), 403);

        $validated = $request->validate([
            'account_code' => ['required', 'string', 'max:20', 'unique:chart_of_accounts,account_code'],
            'name' => ['required', 'string', 'max:120'],
            'type' => ['required', 'in:asset,liability,equity,revenue,expense'],
        ]);

        $account = ChartOfAccount::create([
            ...$validated,
            'is_active' => true,
        ]);

        AuditService::log('config.account_created', null, ChartOfAccount::class, $account->id, $validated);

        return back()->with('success', "Account {$account->account_code} added to Chart of Accounts.");
    }

    public function storeRoutingRule(Request $request): RedirectResponse
    {
        abort_unless($request->user()->isGroupAdmin(), 403);

        $validated = $request->validate([
            'prefix' => ['required', 'string', 'max:20', 'unique:payment_routing_rules,prefix'],
            'entity_id' => ['required', 'integer', 'exists:entities,id'],
            'credit_account_id' => ['required', 'integer', 'exists:chart_of_accounts,id'],
            'source_module' => ['required', 'string', 'max:30'],
            'description' => ['nullable', 'string', 'max:120'],
        ]);

        $rule = PaymentRoutingRule::create([
            ...$validated,
            'prefix' => strtoupper(trim($validated['prefix'])),
            'is_active' => true,
        ]);

        AuditService::log('config.mpesa_rule_created', $rule->entity_id, PaymentRoutingRule::class, $rule->id, [
            'prefix' => $rule->prefix,
        ]);

        return back()->with('success', "M-Pesa routing prefix {$rule->prefix} activated.");
    }

    public function storeCongregation(Request $request): RedirectResponse
    {
        $churchEntity = Entity::where('code', 'CHURCH')->firstOrFail();
        abort_unless($request->user()->canConfigureEntity($churchEntity->id), 403);

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:20', 'unique:church_pgsql.congregations,code'],
            'name' => ['required', 'string', 'max:120'],
            'location' => ['nullable', 'string', 'max:120'],
        ]);

        $branch = Congregation::create([
            ...$validated,
            'code' => strtoupper(trim($validated['code'])),
            'is_active' => true,
        ]);

        AuditService::log('config.congregation_created', $churchEntity->id, Congregation::class, $branch->id, [
            'code' => $branch->code,
            'name' => $branch->name,
        ]);

        return back()->with('success', "Congregation branch {$branch->name} added.");
    }

    public function storeMinistry(Request $request): RedirectResponse
    {
        $churchEntity = Entity::where('code', 'CHURCH')->firstOrFail();
        abort_unless($request->user()->canConfigureEntity($churchEntity->id), 403);

        $validated = $request->validate([
            'congregation_id' => ['required', 'integer'],
            'name' => ['required', 'string', 'max:100'],
            'type' => ['required', 'in:ministry,home_cell,department'],
        ]);

        $ministry = Ministry::create($validated);

        AuditService::log('config.ministry_created', $churchEntity->id, Ministry::class, $ministry->id, $validated);

        return back()->with('success', "{$ministry->name} added.");
    }

    public function assignRole(Request $request): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'entity_id' => ['nullable', 'integer', 'exists:entities,id'],
            'role' => ['required', 'in:group_admin,entity_manager,finance_officer,cashier,clerk,auditor'],
        ]);

        if ($validated['role'] === 'group_admin' || empty($validated['entity_id'])) {
            abort_unless($user->isGroupAdmin(), 403);
        } else {
            abort_unless($user->canConfigureEntity((int) $validated['entity_id']), 403);
        }

        $assignment = EntityUserRole::firstOrCreate([
            'user_id' => $validated['user_id'],
            'entity_id' => $validated['entity_id'] ?: null,
            'role' => $validated['role'],
        ]);

        AuditService::log('config.role_assigned', $assignment->entity_id, EntityUserRole::class, $assignment->id, [
            'target_user_id' => $assignment->user_id,
            'role' => $assignment->role,
        ]);

        return back()->with('success', 'User resource role assigned.');
    }

    // --- UI/Theme, Report Config & Backups ---

    public function saveSettings(Request $request): RedirectResponse
    {
        abort_unless($request->user()->isGroupAdmin(), 403);

        $validated = $request->validate([
            'group' => ['required', 'in:theme,reports'],
            'key' => ['required', 'in:ui_theme,report_config'],
            'value' => ['required', 'array'],
        ]);

        SystemSetting::setValue($validated['group'], $validated['key'], $validated['value']);

        AuditService::log('config.settings_updated', null, SystemSetting::class, null, [
            'key' => $validated['key'],
            'value' => $validated['value'],
        ]);

        return back()->with('success', 'System settings updated.');
    }

    public function triggerBackup(Request $request, SystemHealthAndBackupService $healthService): RedirectResponse
    {
        abort_unless($request->user()->isGroupAdmin(), 403);

        $validated = $request->validate([
            'database' => ['required', 'string'],
        ]);

        $filename = $healthService->runBackup($validated['database']);

        AuditService::log('config.backup_created', null, null, null, [
            'target' => $validated['database'],
            'filename' => $filename,
        ]);

        return back()->with('success', "Backup completed: {$filename}");
    }

    public function downloadBackup(Request $request, string $filename): BinaryFileResponse
    {
        abort_unless($request->user()->isGroupAdmin(), 403);

        $safeName = basename($filename);
        $path = storage_path("app/backups/{$safeName}");
        abort_unless(file_exists($path), 404);

        AuditService::log('config.backup_downloaded', null, null, null, ['filename' => $safeName]);

        return response()->download($path);
    }

    public function storeFiscalPeriod(Request $request): RedirectResponse
    {
        abort_unless($request->user()->isGroupAdmin(), 403);

        $validated = $request->validate([
            'period_code' => ['required', 'string', 'max:10', 'unique:fiscal_periods,period_code'],
            'name' => ['required', 'string', 'max:50'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
        ]);

        $period = \App\Models\FiscalPeriod::create([...$validated, 'status' => 'open']);

        AuditService::log('config.fiscal_period_created', null, \App\Models\FiscalPeriod::class, $period->id, $validated);

        return back()->with('success', "Fiscal period {$period->name} created.");
    }

    public function toggleFiscalPeriod(Request $request, \App\Models\FiscalPeriod $period): RedirectResponse
    {
        abort_unless($request->user()->isGroupAdmin(), 403);

        $closing = $period->status === 'open';
        $period->update([
            'status' => $closing ? 'closed' : 'open',
            'closed_by' => $closing ? $request->user()->id : null,
            'closed_at' => $closing ? now() : null,
        ]);

        AuditService::log(
            $closing ? 'config.fiscal_period_closed' : 'config.fiscal_period_reopened',
            null,
            \App\Models\FiscalPeriod::class,
            $period->id,
            ['period_code' => $period->period_code, 'status' => $period->status]
        );

        return back()->with('success', "Period {$period->name} is now {$period->status}.");
    }

    public function retryFailedJobs(Request $request): RedirectResponse
    {
        abort_unless($request->user()->isGroupAdmin(), 403);

        \Illuminate\Support\Facades\Artisan::call('queue:retry', ['id' => ['all']]);
        AuditService::log('config.queue_retried', null);

        return back()->with('success', 'All failed queue jobs re-dispatched to Redis.');
    }

    public function revokeMobileToken(Request $request, int $tokenId): RedirectResponse
    {
        abort_unless($request->user()->isGroupAdmin(), 403);

        $token = \Laravel\Sanctum\PersonalAccessToken::findOrFail($tokenId);
        $device = $token->name;
        $token->delete();

        AuditService::log('config.mobile_token_revoked', null, null, $tokenId, ['device' => $device]);

        return back()->with('success', "Mobile session ({$device}) revoked.");
    }

}
