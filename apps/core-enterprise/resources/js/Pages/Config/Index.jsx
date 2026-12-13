import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, useForm } from '@inertiajs/react';

export default function ConfigIndex({
    isGroupAdmin,
    entities,
    accounts,
    routingRules,
    congregations,
    users,
    auditTrail,
}) {
    const entityForm = useForm({ code: '', name: '' });
    const accountForm = useForm({ account_code: '', name: '', type: 'revenue' });
    const routingForm = useForm({
        prefix: '',
        entity_id: entities[0]?.id || '',
        credit_account_id: accounts[0]?.id || '',
        source_module: 'core',
        description: '',
    });
    const branchForm = useForm({ code: '', name: '', location: '' });
    const ministryForm = useForm({
        congregation_id: congregations[0]?.id || '',
        name: '',
        type: 'ministry',
    });
    const roleForm = useForm({
        user_id: users[0]?.id || '',
        entity_id: entities[0]?.id || '',
        role: 'cashier',
    });

    return (
        <AuthenticatedLayout
            header={
                <div>
                    <h2 className="text-xl font-semibold text-gray-800">
                        System Configuration & Access Control Hub
                    </h2>
                    <p className="text-xs text-gray-500">
                        Dynamically provision entities, branches, ministries, M-Pesa routing rules, and user resource roles without code changes.
                    </p>
                </div>
            }
        >
            <Head title="System Setup & RBAC" />

            <div className="py-8">
                <div className="mx-auto max-w-7xl space-y-8 sm:px-6 lg:px-8">
                    {/* Row 1: User Resource Role Assignment & M-Pesa Dynamic Routing */}
                    <div className="grid grid-cols-1 gap-6 lg:grid-cols-2">
                        {/* Assign User Resource Roles */}
                        <div className="rounded-lg border border-gray-200 bg-white p-6 shadow-sm">
                            <h3 className="text-base font-semibold text-gray-900">
                                Assign User Resource Permissions (RBAC)
                            </h3>
                            <form
                                onSubmit={(e) => {
                                    e.preventDefault();
                                    roleForm.post(route('config.roles.store'), { preserveScroll: true });
                                }}
                                className="mt-4 space-y-3"
                            >
                                <div className="grid grid-cols-1 gap-2 sm:grid-cols-3">
                                    <select
                                        value={roleForm.data.user_id}
                                        onChange={(e) => roleForm.setData('user_id', e.target.value)}
                                        className="rounded-md border-gray-300 text-sm"
                                    >
                                        {users.map((u) => (
                                            <option key={u.id} value={u.id}>{u.name}</option>
                                        ))}
                                    </select>
                                    <select
                                        value={roleForm.data.entity_id}
                                        onChange={(e) => roleForm.setData('entity_id', e.target.value)}
                                        className="rounded-md border-gray-300 text-sm"
                                    >
                                        {isGroupAdmin && <option value="">-- Group-Wide --</option>}
                                        {entities.map((ent) => (
                                            <option key={ent.id} value={ent.id}>{ent.code} - {ent.name}</option>
                                        ))}
                                    </select>
                                    <select
                                        value={roleForm.data.role}
                                        onChange={(e) => roleForm.setData('role', e.target.value)}
                                        className="rounded-md border-gray-300 text-sm"
                                    >
                                        {isGroupAdmin && <option value="group_admin">Group Admin (All)</option>}
                                        <option value="entity_manager">Entity / Facility Manager</option>
                                        <option value="finance_officer">Finance Officer</option>
                                        <option value="cashier">Cashier (Payments Only)</option>
                                        <option value="clerk">Booking / Ops Clerk</option>
                                        <option value="auditor">Internal Auditor (Read-Only)</option>
                                    </select>
                                </div>
                                <button
                                    type="submit"
                                    disabled={roleForm.processing}
                                    className="rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500"
                                >
                                    Assign Role
                                </button>
                            </form>

                            <div className="mt-4 divide-y divide-gray-100 border-t pt-3 text-xs">
                                {users.map((u) => (
                                    <div key={u.id} className="flex flex-wrap items-center justify-between py-2">
                                        <span className="font-medium text-gray-800">{u.name} ({u.email})</span>
                                        <div className="flex flex-wrap gap-1">
                                            {u.entity_roles?.map((r) => (
                                                <span
                                                    key={r.id}
                                                    className="rounded bg-indigo-50 px-2 py-0.5 font-semibold text-indigo-700"
                                                >
                                                    {r.entity ? r.entity.code : 'GROUP'}: {r.role}
                                                </span>
                                            ))}
                                        </div>
                                    </div>
                                ))}
                            </div>
                        </div>

                        {/* Dynamic M-Pesa Paybill Routing Rules */}
                        {isGroupAdmin && (
                            <div className="rounded-lg border border-gray-200 bg-white p-6 shadow-sm">
                                <h3 className="text-base font-semibold text-gray-900">
                                    Dynamic M-Pesa Paybill Prefix Routing
                                </h3>
                                <form
                                    onSubmit={(e) => {
                                        e.preventDefault();
                                        routingForm.post(route('config.routing.store'), {
                                            preserveScroll: true,
                                            onSuccess: () => routingForm.reset('prefix', 'description'),
                                        });
                                    }}
                                    className="mt-4 space-y-3"
                                >
                                    <div className="grid grid-cols-3 gap-2">
                                        <input
                                            type="text"
                                            placeholder="Prefix (e.g. ROOF)"
                                            value={routingForm.data.prefix}
                                            onChange={(e) => routingForm.setData('prefix', e.target.value)}
                                            className="rounded-md border-gray-300 text-sm"
                                        />
                                        <select
                                            value={routingForm.data.entity_id}
                                            onChange={(e) => routingForm.setData('entity_id', e.target.value)}
                                            className="rounded-md border-gray-300 text-sm"
                                        >
                                            {entities.map((ent) => (
                                                <option key={ent.id} value={ent.id}>{ent.code}</option>
                                            ))}
                                        </select>
                                        <select
                                            value={routingForm.data.credit_account_id}
                                            onChange={(e) => routingForm.setData('credit_account_id', e.target.value)}
                                            className="rounded-md border-gray-300 text-sm"
                                        >
                                            {accounts.map((acc) => (
                                                <option key={acc.id} value={acc.id}>
                                                    {acc.account_code} - {acc.name}
                                                </option>
                                            ))}
                                        </select>
                                    </div>
                                    <div className="flex gap-2">
                                        <input
                                            type="text"
                                            placeholder="Description (e.g. Sanctuary Roof Project)"
                                            value={routingForm.data.description}
                                            onChange={(e) => routingForm.setData('description', e.target.value)}
                                            className="block w-full rounded-md border-gray-300 text-sm"
                                        />
                                        <button
                                            type="submit"
                                            disabled={routingForm.processing}
                                            className="whitespace-nowrap rounded-md bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-500"
                                        >
                                            Add Rule
                                        </button>
                                    </div>
                                </form>

                                <div className="mt-4 space-y-1 border-t pt-3 text-xs">
                                    {routingRules.length === 0 ? (
                                        <p className="text-gray-400">Using built-in defaults (SACCO, SCH, CHURCH, MTN, PROP, MEDIA). Add custom prefixes above.</p>
                                    ) : (
                                        routingRules.map((rule) => (
                                            <div key={rule.id} className="flex justify-between py-1">
                                                <span className="font-mono font-bold text-emerald-700">{rule.prefix}-*</span>
                                                <span>
                                                    {rule.entity?.code} → {rule.credit_account?.account_code} ({rule.credit_account?.name})
                                                </span>
                                            </div>
                                        ))
                                    )}
                                </div>
                            </div>
                        )}
                    </div>

                    {/* Row 2: Provision New Entity, Branch/Congregation & Ministry/Fellowship */}
                    <div className="grid grid-cols-1 gap-6 lg:grid-cols-3">
                        {isGroupAdmin && (
                            <div className="rounded-lg border border-gray-200 bg-white p-6 shadow-sm">
                                <h3 className="text-base font-semibold text-gray-900">Provision New Entity</h3>
                                <form
                                    onSubmit={(e) => {
                                        e.preventDefault();
                                        entityForm.post(route('config.entities.store'), {
                                            preserveScroll: true,
                                            onSuccess: () => entityForm.reset(),
                                        });
                                    }}
                                    className="mt-4 space-y-3"
                                >
                                    <input
                                        type="text"
                                        placeholder="Entity Code (e.g. CLINIC)"
                                        value={entityForm.data.code}
                                        onChange={(e) => entityForm.setData('code', e.target.value)}
                                        className="block w-full rounded-md border-gray-300 text-sm"
                                    />
                                    <input
                                        type="text"
                                        placeholder="Entity Full Name"
                                        value={entityForm.data.name}
                                        onChange={(e) => entityForm.setData('name', e.target.value)}
                                        className="block w-full rounded-md border-gray-300 text-sm"
                                    />
                                    <button
                                        type="submit"
                                        disabled={entityForm.processing}
                                        className="w-full rounded-md bg-gray-900 px-4 py-2 text-sm font-semibold text-white hover:bg-gray-800"
                                    >
                                        Create Entity
                                    </button>
                                </form>
                            </div>
                        )}

                        <div className="rounded-lg border border-gray-200 bg-white p-6 shadow-sm">
                            <h3 className="text-base font-semibold text-gray-900">Add Church Branch / Congregation</h3>
                            <form
                                onSubmit={(e) => {
                                    e.preventDefault();
                                    branchForm.post(route('config.congregations.store'), {
                                        preserveScroll: true,
                                        onSuccess: () => branchForm.reset(),
                                    });
                                }}
                                className="mt-4 space-y-3"
                            >
                                <div className="grid grid-cols-2 gap-2">
                                    <input
                                        type="text"
                                        placeholder="Code (e.g. MAMBOLEO)"
                                        value={branchForm.data.code}
                                        onChange={(e) => branchForm.setData('code', e.target.value)}
                                        className="rounded-md border-gray-300 text-sm"
                                    />
                                    <input
                                        type="text"
                                        placeholder="Location"
                                        value={branchForm.data.location}
                                        onChange={(e) => branchForm.setData('location', e.target.value)}
                                        className="rounded-md border-gray-300 text-sm"
                                    />
                                </div>
                                <input
                                    type="text"
                                    placeholder="Congregation Name"
                                    value={branchForm.data.name}
                                    onChange={(e) => branchForm.setData('name', e.target.value)}
                                    className="block w-full rounded-md border-gray-300 text-sm"
                                />
                                <button
                                    type="submit"
                                    disabled={branchForm.processing}
                                    className="w-full rounded-md bg-purple-600 px-4 py-2 text-sm font-semibold text-white hover:bg-purple-500"
                                >
                                    Add Congregation
                                </button>
                            </form>
                        </div>

                        <div className="rounded-lg border border-gray-200 bg-white p-6 shadow-sm">
                            <h3 className="text-base font-semibold text-gray-900">Add Ministry / Home Fellowship</h3>
                            <form
                                onSubmit={(e) => {
                                    e.preventDefault();
                                    ministryForm.post(route('config.ministries.store'), {
                                        preserveScroll: true,
                                        onSuccess: () => ministryForm.reset('name'),
                                    });
                                }}
                                className="mt-4 space-y-3"
                            >
                                <select
                                    value={ministryForm.data.congregation_id}
                                    onChange={(e) => ministryForm.setData('congregation_id', e.target.value)}
                                    className="block w-full rounded-md border-gray-300 text-sm"
                                >
                                    {congregations.map((c) => (
                                        <option key={c.id} value={c.id}>{c.name}</option>
                                    ))}
                                </select>
                                <div className="grid grid-cols-2 gap-2">
                                    <input
                                        type="text"
                                        placeholder="Ministry / Cell Name"
                                        value={ministryForm.data.name}
                                        onChange={(e) => ministryForm.setData('name', e.target.value)}
                                        className="rounded-md border-gray-300 text-sm"
                                    />
                                    <select
                                        value={ministryForm.data.type}
                                        onChange={(e) => ministryForm.setData('type', e.target.value)}
                                        className="rounded-md border-gray-300 text-sm"
                                    >
                                        <option value="ministry">Ministry</option>
                                        <option value="home_cell">Home Fellowship</option>
                                        <option value="department">Department</option>
                                    </select>
                                </div>
                                <button
                                    type="submit"
                                    disabled={ministryForm.processing}
                                    className="w-full rounded-md bg-purple-600 px-4 py-2 text-sm font-semibold text-white hover:bg-purple-500"
                                >
                                    Add Ministry / Cell
                                </button>
                            </form>
                        </div>
                    </div>

                    {/* Configuration Audit Log */}
                    <div className="rounded-lg border border-amber-200 bg-amber-50/40 p-5 shadow-sm">
                        <h3 className="text-sm font-bold uppercase tracking-wider text-amber-900">
                            Configuration & RBAC Audit Trail
                        </h3>
                        <div className="mt-3 grid grid-cols-1 gap-3 md:grid-cols-3 text-xs">
                            {auditTrail.map((log) => (
                                <div key={log.id} className="rounded border border-amber-100 bg-white p-3">
                                    <div className="font-semibold text-gray-800">{log.action}</div>
                                    <div className="text-gray-500">By: {log.user?.name || 'System'}</div>
                                    <pre className="mt-1 overflow-x-auto text-[11px] text-gray-500">
                                        {JSON.stringify(log.metadata)}
                                    </pre>
                                </div>
                            ))}
                        </div>
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}

