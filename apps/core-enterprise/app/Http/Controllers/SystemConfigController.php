<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\ChartOfAccount;
use App\Models\Church\Congregation;
use App\Models\Church\Ministry;
use App\Models\Entity;
use App\Models\EntityUserRole;
use App\Models\PaymentRoutingRule;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SystemConfigController extends Controller
{
    public function index(Request $request): Response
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
            'users' => User::with(['entityRoles.entity:id,code,name'])->orderBy('name')->get(['id', 'name', 'email']),
            'auditTrail' => AuditLog::with('user:id,name')
                ->where('action', 'like', 'config.%')
                ->latest('id')
                ->take(12)
                ->get(),
        ]);
    }

    public function storeEntity(Request $request): RedirectResponse
    {
        abort_unless($request->user()->isGroupAdmin(), 403, 'Only Group Admins can provision new entities.');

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
            'source_module' => $rule->source_module,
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
            abort_unless($user->isGroupAdmin(), 403, 'Only Group Admins can assign group-wide roles.');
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

        return back()->with('success', 'User resource role assigned and audited.');
    }
}
