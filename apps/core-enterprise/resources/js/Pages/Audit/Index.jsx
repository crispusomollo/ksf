import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, router } from '@inertiajs/react';

const formatKES = (val) =>
    new Intl.NumberFormat('en-KE', { style: 'currency', currency: 'KES' }).format(val || 0);

export default function AuditIndex({
    reconciliation,
    financials,
    entities,
    selectedEntityId,
    auditLogs,
}) {
    const { trial_balance, consolidated_pnl, entity_pnl, flagged_fuel_count } = financials;

    return (
        <AuthenticatedLayout
            header={
                <div className="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 className="text-xl font-semibold text-gray-800">
                            Internal Auditor Console & Consolidated Group P&L
                        </h2>
                        <p className="text-xs text-gray-500">
                            Real-time cross-database variance verification across all isolated PostgreSQL domains and Core General Ledger.
                        </p>
                    </div>
                    <div className="flex items-center gap-2 text-xs">
                        <span
                            className={`rounded-full px-3 py-1 font-bold ${
                                trial_balance.is_balanced
                                    ? 'bg-emerald-100 text-emerald-800'
                                    : 'bg-rose-100 text-rose-800'
                            }`}
                        >
                            GL Trial Balance: {trial_balance.is_balanced ? 'BALANCED (DR = CR)' : 'OUT OF BALANCE'}
                        </span>
                        {flagged_fuel_count > 0 && (
                            <span className="rounded-full bg-rose-100 px-3 py-1 font-bold text-rose-800">
                                {flagged_fuel_count} Fleet Fuel Anomalies
                            </span>
                        )}
                    </div>
                </div>
            }
        >
            <Head title="Internal Audit & Consolidated P&L" />

            <div className="py-8">
                <div className="mx-auto max-w-7xl space-y-8 sm:px-6 lg:px-8">
                    {/* Consolidated Group Financial Summary */}
                    <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                        <div className="rounded-lg border bg-white p-5 shadow-sm">
                            <p className="text-xs font-semibold uppercase text-gray-400">GL Total Debits = Credits</p>
                            <p className="mt-2 text-xl font-bold text-gray-900">
                                {formatKES(trial_balance.total_debits)}
                            </p>
                        </div>
                        <div className="rounded-lg border bg-white p-5 shadow-sm">
                            <p className="text-xs font-semibold uppercase text-gray-400">Consolidated Group Revenue</p>
                            <p className="mt-2 text-xl font-bold text-emerald-700">
                                {formatKES(consolidated_pnl.total_revenue)}
                            </p>
                        </div>
                        <div className="rounded-lg border bg-white p-5 shadow-sm">
                            <p className="text-xs font-semibold uppercase text-gray-400">Consolidated Group Expenses</p>
                            <p className="mt-2 text-xl font-bold text-rose-700">
                                {formatKES(consolidated_pnl.total_expenses)}
                            </p>
                        </div>
                        <div className="rounded-lg border bg-white p-5 shadow-sm">
                            <p className="text-xs font-semibold uppercase text-gray-400">Net Group Surplus</p>
                            <p className="mt-2 text-xl font-bold text-indigo-700">
                                {formatKES(consolidated_pnl.net_surplus)}
                            </p>
                        </div>
                    </div>

                    {/* Cross-Database Reconciliation Matrix */}
                    <div className="overflow-hidden rounded-lg border border-gray-200 bg-white shadow-sm">
                        <div className="border-b px-6 py-4">
                            <h3 className="text-base font-semibold text-gray-900">
                                Cross-Database Integrity & Sync Reconciliation
                            </h3>
                            <p className="text-xs text-gray-500">
                                Compares each entity&apos;s isolated PostgreSQL database totals against posted Core General Ledger entries.
                            </p>
                        </div>
                        <div className="overflow-x-auto">
                            <table className="min-w-full divide-y divide-gray-200 text-sm">
                                <thead className="bg-gray-50">
                                    <tr>
                                        <th className="px-6 py-3 text-left font-medium text-gray-500">Entity</th>
                                        <th className="px-6 py-3 text-right font-medium text-gray-500">Isolated Domain DB</th>
                                        <th className="px-6 py-3 text-right font-medium text-gray-500">Core GL Synced</th>
                                        <th className="px-6 py-3 text-right font-medium text-gray-500">Variance</th>
                                        <th className="px-6 py-3 text-center font-medium text-gray-500">Audit Status</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-gray-200">
                                    {reconciliation.map((row) => (
                                        <tr key={row.code}>
                                            <td className="px-6 py-3">
                                                <span className="font-mono text-xs font-bold text-indigo-700">{row.code}</span>{' '}
                                                <span className="text-gray-800">{row.name}</span>
                                            </td>
                                            <td className="px-6 py-3 text-right font-mono">
                                                {row.has_isolated_db ? formatKES(row.domain_db_total) : '—'}
                                            </td>
                                            <td className="px-6 py-3 text-right font-mono">
                                                {row.has_isolated_db ? formatKES(row.core_gl_synced_total) : '—'}
                                            </td>
                                            <td className="px-6 py-3 text-right font-mono font-semibold">
                                                {formatKES(row.variance)}
                                            </td>
                                            <td className="px-6 py-3 text-center">
                                                <span
                                                    className={`rounded-full px-2.5 py-0.5 text-xs font-bold ${
                                                        row.status === 'RECONCILED'
                                                            ? 'bg-emerald-100 text-emerald-800'
                                                            : 'bg-amber-100 text-amber-800'
                                                    }`}
                                                >
                                                    {row.status}
                                                </span>
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    </div>

                    {/* Entity-by-Entity P&L Statement */}
                    <div className="overflow-hidden rounded-lg border border-gray-200 bg-white shadow-sm">
                        <div className="border-b px-6 py-4">
                            <h3 className="text-base font-semibold text-gray-900">
                                Entity-by-Entity Income & Expense Statement
                            </h3>
                        </div>
                        <div className="overflow-x-auto">
                            <table className="min-w-full divide-y divide-gray-200 text-sm">
                                <thead className="bg-gray-50">
                                    <tr>
                                        <th className="px-6 py-3 text-left font-medium text-gray-500">Entity</th>
                                        <th className="px-6 py-3 text-right font-medium text-gray-500">Revenue (4xxx)</th>
                                        <th className="px-6 py-3 text-right font-medium text-gray-500">Expenses (5xxx)</th>
                                        <th className="px-6 py-3 text-right font-medium text-gray-500">Net Surplus / (Deficit)</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-gray-200">
                                    {entity_pnl.map((e) => (
                                        <tr key={e.code}>
                                            <td className="px-6 py-3 font-medium text-gray-900">
                                                {e.code} — {e.name}
                                            </td>
                                            <td className="px-6 py-3 text-right font-mono text-emerald-700">
                                                {formatKES(e.revenue)}
                                            </td>
                                            <td className="px-6 py-3 text-right font-mono text-rose-700">
                                                {formatKES(e.expenses)}
                                            </td>
                                            <td className="px-6 py-3 text-right font-mono font-bold text-gray-900">
                                                {formatKES(e.net_surplus)}
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    </div>

                    {/* Master Immutable Audit Log Explorer */}
                    <div className="overflow-hidden rounded-lg border border-amber-200 bg-white shadow-sm">
                        <div className="flex flex-wrap items-center justify-between gap-3 border-b bg-amber-50/50 px-6 py-4">
                            <h3 className="text-base font-semibold text-amber-950">
                                Master Immutable Audit Trail (All Entities)
                            </h3>
                            <select
                                value={selectedEntityId}
                                onChange={(e) =>
                                    router.get(
                                        route('audit.index'),
                                        e.target.value ? { entity_id: e.target.value } : {},
                                        { preserveScroll: true }
                                    )
                                }
                                className="rounded-md border-gray-300 text-sm"
                            >
                                <option value="">All Entities & System Events</option>
                                {entities.map((ent) => (
                                    <option key={ent.id} value={ent.id}>
                                        {ent.code} - {ent.name}
                                    </option>
                                ))}
                            </select>
                        </div>
                        <div className="overflow-x-auto">
                            <table className="min-w-full divide-y divide-gray-200 text-xs">
                                <thead className="bg-gray-50">
                                    <tr>
                                        <th className="px-4 py-3 text-left font-medium text-gray-500">ID / Timestamp</th>
                                        <th className="px-4 py-3 text-left font-medium text-gray-500">Entity</th>
                                        <th className="px-4 py-3 text-left font-medium text-gray-500">Action</th>
                                        <th className="px-4 py-3 text-left font-medium text-gray-500">Actor / IP</th>
                                        <th className="px-4 py-3 text-left font-medium text-gray-500">Metadata</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-gray-200">
                                    {auditLogs.map((log) => (
                                        <tr key={log.id}>
                                            <td className="whitespace-nowrap px-4 py-3 font-mono text-gray-500">
                                                #{log.id} • {log.created_at?.replace('T', ' ').slice(0, 19)}
                                            </td>
                                            <td className="px-4 py-3 font-bold text-indigo-700">
                                                {log.entity?.code || 'SYSTEM'}
                                            </td>
                                            <td className="px-4 py-3 font-semibold text-gray-900">{log.action}</td>
                                            <td className="px-4 py-3 text-gray-600">
                                                {log.user?.name || 'System'} ({log.ip_address || 'CLI'})
                                            </td>
                                            <td className="px-4 py-3 font-mono text-[11px] text-gray-500">
                                                {JSON.stringify(log.metadata)}
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}

