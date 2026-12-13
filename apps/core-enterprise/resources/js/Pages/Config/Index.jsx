import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, router, useForm } from '@inertiajs/react';
import { useState } from 'react';

const TABS = [
    { id: 'entities', label: 'Entities, Branches & Routing' },
    { id: 'coa', label: 'Chart of Accounts & Periods' },
    { id: 'users', label: 'Users & RBAC' },
    { id: 'queues', label: 'Queues & Mobile Devices' },
    { id: 'monitoring', label: 'System Monitoring & Health' },
    { id: 'backups', label: 'Backup & Recovery' },
    { id: 'appearance', label: 'Reports & UI Theme' },
];

export default function ConfigIndex({
    isGroupAdmin,
    entities,
    accounts,
    routingRules,
    congregations,
    users,
    settings,
    telemetry,
    auditTrail,
    fiscalPeriods,
    queueStats,
    mobileTokens,
}) {
    const [activeTab, setActiveTab] = useState('entities');

    // Forms
    const entityForm = useForm({ code: '', name: '' });
    const branchForm = useForm({ code: '', name: '', location: '' });
    const ministryForm = useForm({ congregation_id: congregations[0]?.id || '', name: '', type: 'ministry' });
    const routingForm = useForm({
        prefix: '',
        entity_id: entities[0]?.id || '',
        credit_account_id: accounts[0]?.id || '',
        source_module: 'core',
        description: '',
    });

    const accountForm = useForm({ account_code: '', name: '', type: 'revenue' });
    const periodForm = useForm({
        period_code: '2026-12',
        name: 'December 2026',
        start_date: '2026-12-01',
        end_date: '2026-12-31',
    });

    const newUserForm = useForm({ name: '', email: '', password: '' });
    const roleForm = useForm({
        user_id: users[0]?.id || '',
        entity_id: entities[0]?.id || '',
        role: 'cashier',
    });

    const backupForm = useForm({ database: 'ALL' });

    const themeForm = useForm({
        group: 'theme',
        key: 'ui_theme',
        value: settings?.theme || { org_name: 'Enterprise Ecosystem', primary_color: 'indigo', sidebar_mode: 'light' },
    });

    const reportForm = useForm({
        group: 'reports',
        key: 'report_config',
        value: settings?.reports || {
            fiscal_year_start: '01-01',
            default_currency: 'KES',
            require_auditor_signoff: true,
            auto_email_daily_digest: false,
        },
    });

    return (

        <AuthenticatedLayout
            header={
                <div>
                    <h2 className="text-xl font-semibold text-gray-800">
                        System Configuration, Governance & Telemetry Hub
                    </h2>
                    <p className="text-xs text-gray-500">
                        Manage entities, users, RBAC permissions, server health, backups, and system preferences.
                    </p>
                </div>
            }
        >
            <Head title="System Setup & Governance" />

            <div className="py-8">
                <div className="mx-auto max-w-7xl space-y-6 sm:px-6 lg:px-8">
                    {/* Navigation Tabs */}
                    <div className="flex flex-wrap gap-2 border-b border-gray-200 pb-3">
                        {TABS.map((tab) => (
                            <button
                                key={tab.id}
                                onClick={() => setActiveTab(tab.id)}
                                className={`rounded-md px-4 py-2 text-sm font-medium transition ${
                                    activeTab === tab.id
                                        ? 'bg-indigo-600 text-white shadow-sm'
                                        : 'bg-white text-gray-600 hover:bg-gray-100'
                                }`}
                            >
                                {tab.label}
                            </button>
                        ))}
                    </div>

                    {/* TAB 1: Entities, Branches & M-Pesa Routing */}
                    {activeTab === 'entities' && (
                        <div className="space-y-6">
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
                                            <button className="w-full rounded-md bg-gray-900 px-4 py-2 text-sm font-semibold text-white">
                                                Create Entity
                                            </button>
                                        </form>
                                    </div>
                                )}

                                <div className="rounded-lg border border-gray-200 bg-white p-6 shadow-sm">
                                    <h3 className="text-base font-semibold text-gray-900">Add Church Branch</h3>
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
                                                placeholder="Code (MAMBOLEO)"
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
                                        <button className="w-full rounded-md bg-purple-600 px-4 py-2 text-sm font-semibold text-white">
                                            Add Congregation
                                        </button>
                                    </form>
                                </div>

                                <div className="rounded-lg border border-gray-200 bg-white p-6 shadow-sm">
                                    <h3 className="text-base font-semibold text-gray-900">Add Ministry / Home Cell</h3>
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
                                                placeholder="Name"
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
                                                <option value="home_cell">Home Cell</option>
                                                <option value="department">Department</option>
                                            </select>
                                        </div>
                                        <button className="w-full rounded-md bg-purple-600 px-4 py-2 text-sm font-semibold text-white">
                                            Add Ministry / Cell
                                        </button>
                                    </form>
                                </div>
                            </div>

                            {isGroupAdmin && (
                                <div className="rounded-lg border border-gray-200 bg-white p-6 shadow-sm">
                                    <h3 className="text-base font-semibold text-gray-900">Dynamic M-Pesa Paybill Prefix Routing</h3>
                                    <form
                                        onSubmit={(e) => {
                                            e.preventDefault();
                                            routingForm.post(route('config.routing.store'), {
                                                preserveScroll: true,
                                                onSuccess: () => routingForm.reset('prefix', 'description'),
                                            });
                                        }}
                                        className="mt-4 grid grid-cols-1 gap-3 md:grid-cols-5"
                                    >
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
                                                <option key={acc.id} value={acc.id}>{acc.account_code} - {acc.name}</option>
                                            ))}
                                        </select>
                                        <input
                                            type="text"
                                            placeholder="Description"
                                            value={routingForm.data.description}
                                            onChange={(e) => routingForm.setData('description', e.target.value)}
                                            className="rounded-md border-gray-300 text-sm"
                                        />
                                        <button className="rounded-md bg-emerald-600 px-4 py-2 text-sm font-semibold text-white">
                                            Add Routing Rule
                                        </button>
                                    </form>
                                    <div className="mt-3 flex flex-wrap gap-2 text-xs">
                                        {routingRules.map((r) => (
                                            <span key={r.id} className="rounded bg-emerald-50 px-2.5 py-1 font-mono text-emerald-800">
                                                {r.prefix}-* → {r.entity?.code} ({r.credit_account?.account_code})
                                            </span>
                                        ))}
                                    </div>
                                </div>
                            )}
                        </div>
                    )}

                    {/* TAB: Chart of Accounts & Fiscal Periods */}
{activeTab === 'coa' && isGroupAdmin && (
    <div className="grid grid-cols-1 gap-6 lg:grid-cols-2">
        <div className="rounded-lg border border-gray-200 bg-white p-6 shadow-sm">
            <h3 className="text-base font-semibold text-gray-900">Group Chart of Accounts</h3>
            <form
                onSubmit={(e) => {
                    e.preventDefault();
                    accountForm.post(route('config.accounts.store'), {
                        preserveScroll: true,
                        onSuccess: () => accountForm.reset('account_code', 'name'),
                    });
                }}
                className="mt-4 grid grid-cols-1 gap-2 sm:grid-cols-4"
            >
                <input
                    type="text"
                    placeholder="Code (5200)"
                    value={accountForm.data.account_code}
                    onChange={(e) => accountForm.setData('account_code', e.target.value)}
                    className="rounded-md border-gray-300 text-sm"
                />
                <input
                    type="text"
                    placeholder="Account Name"
                    value={accountForm.data.name}
                    onChange={(e) => accountForm.setData('name', e.target.value)}
                    className="rounded-md border-gray-300 text-sm sm:col-span-2"
                />
                <select
                    value={accountForm.data.type}
                    onChange={(e) => accountForm.setData('type', e.target.value)}
                    className="rounded-md border-gray-300 text-sm"
                >
                    <option value="asset">Asset</option>
                    <option value="liability">Liability</option>
                    <option value="equity">Equity</option>
                    <option value="revenue">Revenue</option>
                    <option value="expense">Expense</option>
                </select>
                <button className="rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white sm:col-span-4">
                    Add GL Account
                </button>
            </form>
            <div className="mt-4 max-h-72 divide-y overflow-y-auto border-t text-xs">
                {accounts.map((a) => (
                    <div key={a.id} className="flex justify-between py-2">
                        <span><strong className="font-mono">{a.account_code}</strong> — {a.name}</span>
                        <span className="uppercase text-gray-500">{a.type}</span>
                    </div>
                ))}
            </div>
        </div>

        <div className="rounded-lg border border-gray-200 bg-white p-6 shadow-sm">
            <h3 className="text-base font-semibold text-gray-900">Accounting Fiscal Periods (Audit Cutoff)</h3>
            <form
                onSubmit={(e) => {
                    e.preventDefault();
                    periodForm.post(route('config.periods.store'), { preserveScroll: true });
                }}
                className="mt-4 grid grid-cols-2 gap-2"
            >
                <input
                    type="text"
                    placeholder="Code (2026-12)"
                    value={periodForm.data.period_code}
                    onChange={(e) => periodForm.setData('period_code', e.target.value)}
                    className="rounded-md border-gray-300 text-sm"
                />
                <input
                    type="text"
                    placeholder="Label (December 2026)"
                    value={periodForm.data.name}
                    onChange={(e) => periodForm.setData('name', e.target.value)}
                    className="rounded-md border-gray-300 text-sm"
                />
                <input
                    type="date"
                    value={periodForm.data.start_date}
                    onChange={(e) => periodForm.setData('start_date', e.target.value)}
                    className="rounded-md border-gray-300 text-sm"
                />
                <input
                    type="date"
                    value={periodForm.data.end_date}
                    onChange={(e) => periodForm.setData('end_date', e.target.value)}
                    className="rounded-md border-gray-300 text-sm"
                />
                <button className="col-span-2 rounded-md bg-gray-900 px-4 py-2 text-sm font-semibold text-white">
                    Define Fiscal Period
                </button>
            </form>
            <div className="mt-4 divide-y border-t text-xs">
                {fiscalPeriods?.map((p) => (
                    <div key={p.id} className="flex items-center justify-between py-2.5">
                        <div>
                            <div className="font-semibold text-gray-900">{p.name} ({p.period_code})</div>
                            <div className="text-gray-500">{p.start_date?.slice(0, 10)} to {p.end_date?.slice(0, 10)}</div>
                        </div>
                        <button
                            type="button"
                            onClick={() => router.patch(route('config.periods.toggle', p.id), {}, { preserveScroll: true })}
                            className={`rounded px-3 py-1 font-semibold ${
                                p.status === 'open'
                                    ? 'bg-emerald-100 text-emerald-800 hover:bg-rose-100 hover:text-rose-800'
                                    : 'bg-rose-100 text-rose-800 hover:bg-emerald-100 hover:text-emerald-800'
                            }`}
                        >
                            {p.status === 'open' ? 'OPEN (Click to Lock)' : 'CLOSED (Audit Locked)'}
                        </button>
                    </div>
                ))}
            </div>
        </div>
    </div>
)}

{/* TAB: Queue Workers & Mobile Devices */}
{activeTab === 'queues' && isGroupAdmin && (
    <div className="grid grid-cols-1 gap-6 lg:grid-cols-2">
        <div className="rounded-lg border border-gray-200 bg-white p-6 shadow-sm">
            <div className="flex items-center justify-between">
                <h3 className="text-base font-semibold text-gray-900">Redis Event Bus & Failed Jobs</h3>
                <span className="rounded-full bg-indigo-50 px-3 py-1 text-xs font-semibold text-indigo-700">
                    Pending Queue: {queueStats?.pending_redis_jobs ?? 0}
                </span>
            </div>
            <p className="mt-1 text-xs text-gray-500">
                Monitors M-Pesa C2B callbacks and cross-database ledger sync jobs.
            </p>
            {queueStats?.failed_jobs?.length > 0 ? (
                <div className="mt-4 space-y-2">
                    <button
                        type="button"
                        onClick={() => router.post(route('config.queue.retry'), {}, { preserveScroll: true })}
                        className="rounded bg-amber-600 px-3 py-1.5 text-xs font-semibold text-white"
                    >
                        Retry All Failed Jobs ({queueStats.failed_jobs.length})
                    </button>
                    {queueStats.failed_jobs.map((job) => (
                        <div key={job.id} className="rounded border border-rose-200 bg-rose-50 p-2 text-xs">
                            <div className="font-mono font-bold text-rose-800">Job #{job.id} • {job.failed_at}</div>
                            <div className="truncate text-rose-700">{job.exception}</div>
                        </div>
                    ))}
                </div>
            ) : (
                <p className="mt-6 rounded bg-emerald-50 p-3 text-xs font-medium text-emerald-800">
                    Zero failed jobs. All M-Pesa and domain ledger events processed cleanly.
                </p>
            )}
        </div>

        <div className="rounded-lg border border-gray-200 bg-white p-6 shadow-sm">
            <h3 className="text-base font-semibold text-gray-900">Active Mobile App Sessions (Sanctum)</h3>
            <div className="mt-4 divide-y text-xs">
                {mobileTokens?.length === 0 ? (
                    <p className="text-gray-400">No active mobile device tokens issued.</p>
                ) : (
                    mobileTokens?.map((t) => (
                        <div key={t.id} className="flex items-center justify-between py-2.5">
                            <div>
                                <div className="font-semibold text-gray-900">{t.name}</div>
                                <div className="text-gray-500">
                                    User: {t.tokenable?.name} • Last used: {t.last_used_at || 'Never'}
                                </div>
                            </div>
                            <button
                                type="button"
                                onClick={() => router.delete(route('config.tokens.revoke', t.id), { preserveScroll: true })}
                                className="rounded bg-rose-50 px-2.5 py-1 font-semibold text-rose-700 hover:bg-rose-100"
                            >
                                Revoke Device
                            </button>
                        </div>
                    ))
                )}
            </div>
        </div>
    </div>
)}


                    {/* TAB 2: Users & RBAC */}
                    {activeTab === 'users' && (
                        <div className="space-y-6">
                            <div className="grid grid-cols-1 gap-6 lg:grid-cols-2">
                                {isGroupAdmin && (
                                    <div className="rounded-lg border border-gray-200 bg-white p-6 shadow-sm">
                                        <h3 className="text-base font-semibold text-gray-900">Create New Staff / System User</h3>
                                        <form
                                            onSubmit={(e) => {
                                                e.preventDefault();
                                                newUserForm.post(route('config.users.store'), {
                                                    preserveScroll: true,
                                                    onSuccess: () => newUserForm.reset(),
                                                });
                                            }}
                                            className="mt-4 space-y-3"
                                        >
                                            <input
                                                type="text"
                                                placeholder="Full Name"
                                                value={newUserForm.data.name}
                                                onChange={(e) => newUserForm.setData('name', e.target.value)}
                                                className="block w-full rounded-md border-gray-300 text-sm"
                                            />
                                            <input
                                                type="email"
                                                placeholder="Work Email"
                                                value={newUserForm.data.email}
                                                onChange={(e) => newUserForm.setData('email', e.target.value)}
                                                className="block w-full rounded-md border-gray-300 text-sm"
                                            />
                                            <input
                                                type="password"
                                                placeholder="Temporary Password (min 8 chars)"
                                                value={newUserForm.data.password}
                                                onChange={(e) => newUserForm.setData('password', e.target.value)}
                                                className="block w-full rounded-md border-gray-300 text-sm"
                                            />
                                            <button className="w-full rounded-md bg-gray-900 px-4 py-2 text-sm font-semibold text-white">
                                                Create User Account
                                            </button>
                                        </form>
                                    </div>
                                )}

                                <div className="rounded-lg border border-gray-200 bg-white p-6 shadow-sm">
                                    <h3 className="text-base font-semibold text-gray-900">Assign Resource Permission</h3>
                                    <form
                                        onSubmit={(e) => {
                                            e.preventDefault();
                                            roleForm.post(route('config.roles.store'), { preserveScroll: true });
                                        }}
                                        className="mt-4 space-y-3"
                                    >
                                        <select
                                            value={roleForm.data.user_id}
                                            onChange={(e) => roleForm.setData('user_id', e.target.value)}
                                            className="block w-full rounded-md border-gray-300 text-sm"
                                        >
                                            {users.map((u) => (
                                                <option key={u.id} value={u.id}>{u.name} ({u.email})</option>
                                            ))}
                                        </select>
                                        <div className="grid grid-cols-2 gap-2">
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
                                                {isGroupAdmin && <option value="group_admin">Group Admin</option>}
                                                <option value="entity_manager">Entity / Facility Manager</option>
                                                <option value="finance_officer">Finance Officer</option>
                                                <option value="cashier">Cashier (Payments Only)</option>
                                                <option value="clerk">Ops / Booking Clerk</option>
                                                <option value="auditor">Internal Auditor (Read-Only)</option>
                                            </select>
                                        </div>
                                        <button className="w-full rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white">
                                            Grant Access
                                        </button>
                                    </form>
                                </div>
                            </div>

                            {/* User Directory & Role Revocation */}
                            <div className="overflow-hidden rounded-lg border border-gray-200 bg-white shadow-sm">
                                <table className="min-w-full divide-y divide-gray-200 text-sm">
                                    <thead className="bg-gray-50">
                                        <tr>
                                            <th className="px-6 py-3 text-left font-medium text-gray-500">User</th>
                                            <th className="px-6 py-3 text-left font-medium text-gray-500">Status</th>
                                            <th className="px-6 py-3 text-left font-medium text-gray-500">Assigned Roles (Click × to Revoke)</th>
                                            {isGroupAdmin && <th className="px-6 py-3 text-right font-medium text-gray-500">Access Control</th>}
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y divide-gray-200">
                                        {users.map((u) => (
                                            <tr key={u.id}>
                                                <td className="px-6 py-4">
                                                    <div className="font-medium text-gray-900">{u.name}</div>
                                                    <div className="text-xs text-gray-500">{u.email}</div>
                                                </td>
                                                <td className="px-6 py-4">
                                                    <span className={`rounded-full px-2.5 py-0.5 text-xs font-semibold ${u.is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800'}`}>
                                                        {u.is_active ? 'Active' : 'Suspended'}
                                                    </span>
                                                </td>
                                                <td className="px-6 py-4">
                                                    <div className="flex flex-wrap gap-1.5">
                                                        {u.entity_roles?.map((r) => (
                                                            <span key={r.id} className="inline-flex items-center gap-1 rounded bg-indigo-50 px-2 py-0.5 text-xs font-semibold text-indigo-700">
                                                                {r.entity ? r.entity.code : 'GROUP'}: {r.role}
                                                                {isGroupAdmin && (
                                                                    <button
                                                                        type="button"
                                                                        onClick={() => router.delete(route('config.roles.revoke', r.id), { preserveScroll: true })}
                                                                        className="ml-1 text-rose-600 hover:text-rose-800"
                                                                        title="Revoke Role"
                                                                    >
                                                                        ×
                                                                    </button>
                                                                )}
                                                            </span>
                                                        ))}
                                                    </div>
                                                </td>
                                                {isGroupAdmin && (
                                                    <td className="px-6 py-4 text-right">
                                                        <button
                                                            type="button"
                                                            onClick={() =>
                                                                router.patch(
                                                                    route('config.users.update', u.id),
                                                                    { name: u.name, email: u.email, is_active: !u.is_active },
                                                                    { preserveScroll: true }
                                                                )
                                                            }
                                                            className={`rounded px-3 py-1 text-xs font-semibold ${
                                                                u.is_active
                                                                    ? 'bg-rose-50 text-rose-700 hover:bg-rose-100'
                                                                    : 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100'
                                                            }`}
                                                        >
                                                            {u.is_active ? 'Suspend Access' : 'Restore Access'}
                                                        </button>
                                                    </td>
                                                )}
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    )}

                    {/* TAB 3: System Monitoring & Health */}
                    {activeTab === 'monitoring' && telemetry && (
                        <div className="space-y-6">
                            {/* Stack & Server Cards */}
                            <div className="grid grid-cols-1 gap-4 md:grid-cols-4">
                                <div className="rounded-lg border border-gray-200 bg-white p-5 shadow-sm">
                                    <p className="text-xs font-semibold uppercase text-gray-400">Runtime Stack</p>
                                    <p className="mt-2 text-sm font-bold text-gray-900">PHP {telemetry.stack.php_version} / Laravel {telemetry.stack.laravel_version}</p>
                                    <p className="text-xs text-gray-500">{telemetry.stack.postgres_version} • Queue: {telemetry.stack.queue_driver}</p>
                                </div>
                                <div className="rounded-lg border border-gray-200 bg-white p-5 shadow-sm">
                                    <p className="text-xs font-semibold uppercase text-gray-400">Server RAM Usage</p>
                                    <p className="mt-2 text-lg font-bold text-gray-900">{telemetry.server.ram.used_pct}%</p>
                                    <p className="text-xs text-gray-500">{telemetry.server.ram.used_mb} MB / {telemetry.server.ram.total_mb} MB</p>
                                </div>
                                <div className="rounded-lg border border-gray-200 bg-white p-5 shadow-sm">
                                    <p className="text-xs font-semibold uppercase text-gray-400">Server Disk Space</p>
                                    <p className="mt-2 text-lg font-bold text-gray-900">{telemetry.server.disk_used_pct}% Used</p>
                                    <p className="text-xs text-gray-500">{telemetry.server.disk_free_gb} GB free of {telemetry.server.disk_total_gb} GB</p>
                                </div>
                                <div className="rounded-lg border border-gray-200 bg-white p-5 shadow-sm">
                                    <p className="text-xs font-semibold uppercase text-gray-400">Latest Auto/Manual Backup</p>
                                    <p className="mt-2 truncate text-sm font-bold text-emerald-700">
                                        {telemetry.latest_backup ? telemetry.latest_backup.filename : 'No backups yet'}
                                    </p>
                                    <p className="text-xs text-gray-500">
                                        {telemetry.latest_backup ? `${telemetry.latest_backup.created_at} (${telemetry.latest_backup.size_kb} KB)` : 'Run a backup in Backup tab'}
                                    </p>
                                </div>
                            </div>

                            {/* All 8 Isolated Databases Health & Size */}
                            <div className="rounded-lg border border-gray-200 bg-white p-6 shadow-sm">
                                <h3 className="text-base font-semibold text-gray-900">8-Database Cluster Health & Storage</h3>
                                <div className="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
                                    {telemetry.databases.map((db) => (
                                        <div key={db.name} className="rounded-md border border-gray-200 p-4">
                                            <div className="flex items-center justify-between">
                                                <span className="font-mono text-xs font-bold text-gray-800">{db.name}</span>
                                                <span className="rounded-full bg-emerald-100 px-2 py-0.5 text-[10px] font-bold uppercase text-emerald-800">
                                                    {db.status}
                                                </span>
                                            </div>
                                            <p className="mt-2 text-base font-bold text-indigo-700">{db.size}</p>
                                            <p className="text-xs text-gray-500">Active connections: {db.connections}</p>
                                        </div>
                                    ))}
                                </div>
                            </div>

                            {/* Active Logged-In Sessions */}
                            <div className="overflow-hidden rounded-lg border border-gray-200 bg-white shadow-sm">
                                <div className="border-b px-6 py-4">
                                    <h3 className="text-base font-semibold text-gray-900">Active Logged-In Users & Sessions</h3>
                                </div>
                                <table className="min-w-full divide-y divide-gray-200 text-sm">
                                    <thead className="bg-gray-50">
                                        <tr>
                                            <th className="px-6 py-3 text-left font-medium text-gray-500">User</th>
                                            <th className="px-6 py-3 text-left font-medium text-gray-500">IP Address</th>
                                            <th className="px-6 py-3 text-left font-medium text-gray-500">Last Activity</th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y divide-gray-200">
                                        {telemetry.active_sessions.map((s, idx) => (
                                            <tr key={idx}>
                                                <td className="px-6 py-3 font-medium text-gray-900">{s.user} ({s.email})</td>
                                                <td className="px-6 py-3 font-mono text-xs">{s.ip}</td>
                                                <td className="px-6 py-3 text-xs text-gray-500">{s.last_seen}</td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    )}

                    {/* TAB 4: Backup & Recovery */}
                    {activeTab === 'backups' && telemetry && (
                        <div className="space-y-6">
                            <div className="rounded-lg border border-gray-200 bg-white p-6 shadow-sm">
                                <h3 className="text-base font-semibold text-gray-900">On-Demand PostgreSQL Snapshot (`pg_dump`)</h3>
                                <form
                                    onSubmit={(e) => {
                                        e.preventDefault();
                                        backupForm.post(route('config.backups.trigger'), { preserveScroll: true });
                                    }}
                                    className="mt-4 flex flex-wrap gap-3"
                                >
                                    <select
                                        value={backupForm.data.database}
                                        onChange={(e) => backupForm.setData('database', e.target.value)}
                                        className="rounded-md border-gray-300 text-sm"
                                    >
                                        <option value="ALL">All 8 Databases (Full Ecosystem Backup)</option>
                                        {telemetry.databases.map((db) => (
                                            <option key={db.name} value={db.name}>{db.name}</option>
                                        ))}
                                    </select>
                                    <button
                                        disabled={backupForm.processing}
                                        className="rounded-md bg-emerald-600 px-5 py-2 text-sm font-semibold text-white hover:bg-emerald-500"
                                    >
                                        {backupForm.processing ? 'Dumping SQL...' : 'Run Backup Now'}
                                    </button>
                                </form>
                            </div>

                            <div className="overflow-hidden rounded-lg border border-gray-200 bg-white shadow-sm">
                                <div className="border-b px-6 py-4">
                                    <h3 className="text-base font-semibold text-gray-900">Available `.sql` Recovery Snapshots</h3>
                                </div>
                                <table className="min-w-full divide-y divide-gray-200 text-sm">
                                    <thead className="bg-gray-50">
                                        <tr>
                                            <th className="px-6 py-3 text-left font-medium text-gray-500">Snapshot File</th>
                                            <th className="px-6 py-3 text-left font-medium text-gray-500">Created At</th>
                                            <th className="px-6 py-3 text-left font-medium text-gray-500">Size</th>
                                            <th className="px-6 py-3 text-right font-medium text-gray-500">Action</th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y divide-gray-200">
                                        {telemetry.backups.map((b) => (
                                            <tr key={b.filename}>
                                                <td className="px-6 py-3 font-mono text-xs font-medium text-gray-900">{b.filename}</td>
                                                <td className="px-6 py-3 text-xs text-gray-500">{b.created_at}</td>
                                                <td className="px-6 py-3 text-xs">{b.size_kb} KB</td>
                                                <td className="px-6 py-3 text-right">
                                                    <a
                                                        href={route('config.backups.download', b.filename)}
                                                        className="rounded bg-indigo-50 px-3 py-1 text-xs font-semibold text-indigo-700 hover:bg-indigo-100"
                                                    >
                                                        Download .SQL
                                                    </a>
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    )}

                    {/* TAB 5: Reports & UI Theme */}
                    {activeTab === 'appearance' && isGroupAdmin && (
                        <div className="grid grid-cols-1 gap-6 lg:grid-cols-2">
                            <div className="rounded-lg border border-gray-200 bg-white p-6 shadow-sm">
                                <h3 className="text-base font-semibold text-gray-900">UI Branding & Theme Settings</h3>
                                <form
                                    onSubmit={(e) => {
                                        e.preventDefault();
                                        themeForm.post(route('config.settings.save'), { preserveScroll: true });
                                    }}
                                    className="mt-4 space-y-3"
                                >
                                    <div>
                                        <label className="block text-xs font-medium text-gray-700">Organization Display Title</label>
                                        <input
                                            type="text"
                                            value={themeForm.data.value.org_name}
                                            onChange={(e) => themeForm.setData('value', { ...themeForm.data.value, org_name: e.target.value })}
                                            className="mt-1 block w-full rounded-md border-gray-300 text-sm"
                                        />
                                    </div>
                                    <div className="grid grid-cols-2 gap-2">
                                        <div>
                                            <label className="block text-xs font-medium text-gray-700">Accent Palette</label>
                                            <select
                                                value={themeForm.data.value.primary_color}
                                                onChange={(e) => themeForm.setData('value', { ...themeForm.data.value, primary_color: e.target.value })}
                                                className="mt-1 block w-full rounded-md border-gray-300 text-sm"
                                            >
                                                <option value="indigo">Royal Indigo</option>
                                                <option value="emerald">Emerald Green</option>
                                                <option value="purple">Sanctuary Purple</option>
                                                <option value="slate">Executive Slate</option>
                                            </select>
                                        </div>
                                        <div>
                                            <label className="block text-xs font-medium text-gray-700">Surface Mode</label>
                                            <select
                                                value={themeForm.data.value.sidebar_mode}
                                                onChange={(e) => themeForm.setData('value', { ...themeForm.data.value, sidebar_mode: e.target.value })}
                                                className="mt-1 block w-full rounded-md border-gray-300 text-sm"
                                            >
                                                <option value="light">Light Clean</option>
                                                <option value="dark">High-Contrast Dark</option>
                                            </select>
                                        </div>
                                    </div>
                                    <button className="rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white">
                                        Save Theme Settings
                                    </button>
                                </form>
                            </div>

                            <div className="rounded-lg border border-gray-200 bg-white p-6 shadow-sm">
                                <h3 className="text-base font-semibold text-gray-900">Financial & Audit Report Configurations</h3>
                                <form
                                    onSubmit={(e) => {
                                        e.preventDefault();
                                        reportForm.post(route('config.settings.save'), { preserveScroll: true });
                                    }}
                                    className="mt-4 space-y-3"
                                >
                                    <div className="grid grid-cols-2 gap-2">
                                        <div>
                                            <label className="block text-xs font-medium text-gray-700">Fiscal Year Start (MM-DD)</label>
                                            <input
                                                type="text"
                                                value={reportForm.data.value.fiscal_year_start}
                                                onChange={(e) => reportForm.setData('value', { ...reportForm.data.value, fiscal_year_start: e.target.value })}
                                                className="mt-1 block w-full rounded-md border-gray-300 text-sm"
                                            />
                                        </div>
                                        <div>
                                            <label className="block text-xs font-medium text-gray-700">Reporting Currency</label>
                                            <input
                                                type="text"
                                                value={reportForm.data.value.default_currency}
                                                onChange={(e) => reportForm.setData('value', { ...reportForm.data.value, default_currency: e.target.value })}
                                                className="mt-1 block w-full rounded-md border-gray-300 text-sm"
                                            />
                                        </div>
                                    </div>
                                    <label className="flex items-center gap-2 text-sm text-gray-700">
                                        <input
                                            type="checkbox"
                                            checked={reportForm.data.value.require_auditor_signoff}
                                            onChange={(e) => reportForm.setData('value', { ...reportForm.data.value, require_auditor_signoff: e.target.checked })}
                                        />
                                        Require Internal Auditor sign-off on monthly close
                                    </label>
                                    <button className="rounded-md bg-emerald-600 px-4 py-2 text-sm font-semibold text-white">
                                        Save Report Settings
                                    </button>
                                </form>
                            </div>
                        </div>
                    )}

                    {/* Immutable Governance Audit Trail */}
                    <div className="rounded-lg border border-amber-200 bg-amber-50/40 p-5 shadow-sm">
                        <h3 className="text-sm font-bold uppercase tracking-wider text-amber-900">
                            Governance, User & Backup Audit Trail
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
