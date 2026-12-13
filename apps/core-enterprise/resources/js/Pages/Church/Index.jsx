import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, useForm } from '@inertiajs/react';

const formatKES = (val) =>
    new Intl.NumberFormat('en-KE', { style: 'currency', currency: 'KES' }).format(val || 0);

export default function ChurchIndex({
    congregations,
    members,
    pledges,
    recentGivings,
    canWrite,
    reconciliation,
    auditTrail,
}) {
    const memberForm = useForm({
        congregation_id: congregations[0]?.id || '',
        first_name: '',
        last_name: '',
        phone: '',
        gender: 'female',
    });

    const givingForm = useForm({
        congregation_id: congregations[0]?.id || '',
        member_id: '',
        pledge_id: '',
        reference_number: `CH-${Date.now().toString().slice(-6)}`,
        category: 'tithe',
        payment_method: 'mpesa',
        amount: '',
        given_date: new Date().toISOString().split('T')[0],
    });

    const submitMember = (e) => {
        e.preventDefault();
        memberForm.post(route('church.members.store'), {
            preserveScroll: true,
            onSuccess: () => memberForm.reset('first_name', 'last_name', 'phone'),
        });
    };

    const submitGiving = (e) => {
        e.preventDefault();
        givingForm.post(route('church.givings.store'), {
            preserveScroll: true,
            onSuccess: () => {
                givingForm.reset('amount', 'member_id', 'pledge_id');
                givingForm.setData('reference_number', `CH-${Date.now().toString().slice(-6)}`);
            },
        });
    };

    return (
        <AuthenticatedLayout
            header={
                <div className="flex flex-wrap items-center justify-between gap-2">
                    <h2 className="text-xl font-semibold text-gray-800">
                        Church & Congregation Management (`church_db`)
                    </h2>
                    <div className="flex items-center gap-3 text-xs">
                        <span className="rounded-full bg-blue-50 px-3 py-1 font-medium text-blue-800">
                            Church DB: {formatKES(reconciliation.church_db_total)}
                        </span>
                        <span className="rounded-full bg-emerald-50 px-3 py-1 font-medium text-emerald-800">
                            Core GL: {formatKES(reconciliation.core_gl_total)}
                        </span>
                    </div>
                </div>
            }
        >
            <Head title="Church & Congregations" />

            <div className="py-8">
                <div className="mx-auto max-w-7xl space-y-8 sm:px-6 lg:px-8">
                    {/* Congregations Overview */}
                    <div className="grid grid-cols-1 gap-4 md:grid-cols-3">
                        {congregations.map((c) => (
                            <div key={c.id} className="rounded-lg border border-gray-200 bg-white p-5 shadow-sm">
                                <div className="flex items-center justify-between">
                                    <span className="rounded bg-purple-50 px-2 py-0.5 text-xs font-bold text-purple-700">
                                        {c.code}
                                    </span>
                                    <span className="text-xs text-gray-500">{c.location}</span>
                                </div>
                                <h3 className="mt-2 text-base font-semibold text-gray-900">{c.name}</h3>
                                <div className="mt-3 flex justify-between text-sm text-gray-600">
                                    <span>Members: <strong>{c.members_count}</strong></span>
                                    <span>Ministries: <strong>{c.ministries_count}</strong></span>
                                </div>
                                <p className="mt-2 text-lg font-bold text-gray-800">
                                    {formatKES(c.givings_sum_amount)}
                                </p>
                            </div>
                        ))}
                    </div>

                    {/* Action Forms (Hidden automatically for read-only Auditors) */}
                    {canWrite && (
                        <div className="grid grid-cols-1 gap-6 lg:grid-cols-2">
                            {/* Register Member */}
                            <div className="rounded-lg border border-gray-200 bg-white p-6 shadow-sm">
                                <h3 className="text-base font-semibold text-gray-900">Register Congregation Member</h3>
                                <form onSubmit={submitMember} className="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                                    <div>
                                        <label className="block text-xs font-medium text-gray-700">Congregation</label>
                                        <select
                                            value={memberForm.data.congregation_id}
                                            onChange={(e) => memberForm.setData('congregation_id', e.target.value)}
                                            className="mt-1 block w-full rounded-md border-gray-300 text-sm"
                                        >
                                            {congregations.map((c) => (
                                                <option key={c.id} value={c.id}>{c.name}</option>
                                            ))}
                                        </select>
                                    </div>
                                    <div>
                                        <label className="block text-xs font-medium text-gray-700">Gender</label>
                                        <select
                                            value={memberForm.data.gender}
                                            onChange={(e) => memberForm.setData('gender', e.target.value)}
                                            className="mt-1 block w-full rounded-md border-gray-300 text-sm"
                                        >
                                            <option value="female">Female</option>
                                            <option value="male">Male</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label className="block text-xs font-medium text-gray-700">First Name</label>
                                        <input
                                            type="text"
                                            value={memberForm.data.first_name}
                                            onChange={(e) => memberForm.setData('first_name', e.target.value)}
                                            className="mt-1 block w-full rounded-md border-gray-300 text-sm"
                                        />
                                    </div>
                                    <div>
                                        <label className="block text-xs font-medium text-gray-700">Last Name</label>
                                        <input
                                            type="text"
                                            value={memberForm.data.last_name}
                                            onChange={(e) => memberForm.setData('last_name', e.target.value)}
                                            className="mt-1 block w-full rounded-md border-gray-300 text-sm"
                                        />
                                    </div>
                                    <div className="sm:col-span-2 flex gap-3">
                                        <input
                                            type="text"
                                            placeholder="Phone (2547...)"
                                            value={memberForm.data.phone}
                                            onChange={(e) => memberForm.setData('phone', e.target.value)}
                                            className="block w-full rounded-md border-gray-300 text-sm"
                                        />
                                        <button
                                            type="submit"
                                            disabled={memberForm.processing}
                                            className="whitespace-nowrap rounded-md bg-purple-600 px-4 py-2 text-sm font-semibold text-white hover:bg-purple-500"
                                        >
                                            Add Member
                                        </button>
                                    </div>
                                </form>
                            </div>

                            {/* Record Tithe / Offering / Pledge */}
                            <div className="rounded-lg border border-gray-200 bg-white p-6 shadow-sm">
                                <h3 className="text-base font-semibold text-gray-900">Record Giving (Auto-Syncs to Core GL)</h3>
                                <form onSubmit={submitGiving} className="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                                    <div>
                                        <label className="block text-xs font-medium text-gray-700">Congregation</label>
                                        <select
                                            value={givingForm.data.congregation_id}
                                            onChange={(e) => givingForm.setData('congregation_id', e.target.value)}
                                            className="mt-1 block w-full rounded-md border-gray-300 text-sm"
                                        >
                                            {congregations.map((c) => (
                                                <option key={c.id} value={c.id}>{c.name}</option>
                                            ))}
                                        </select>
                                    </div>
                                    <div>
                                        <label className="block text-xs font-medium text-gray-700">Category</label>
                                        <select
                                            value={givingForm.data.category}
                                            onChange={(e) => givingForm.setData('category', e.target.value)}
                                            className="mt-1 block w-full rounded-md border-gray-300 text-sm"
                                        >
                                            <option value="tithe">Tithe</option>
                                            <option value="offering">Offering</option>
                                            <option value="thanksgiving">Thanksgiving</option>
                                            <option value="project_pledge">Project Pledge</option>
                                            <option value="welfare">Welfare</option>
                                            <option value="missions">Missions</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label className="block text-xs font-medium text-gray-700">Member (Optional)</label>
                                        <select
                                            value={givingForm.data.member_id}
                                            onChange={(e) => givingForm.setData('member_id', e.target.value)}
                                            className="mt-1 block w-full rounded-md border-gray-300 text-sm"
                                        >
                                            <option value="">-- Anonymous / General --</option>
                                            {members.map((m) => (
                                                <option key={m.id} value={m.id}>
                                                    {m.member_number} - {m.first_name} {m.last_name}
                                                </option>
                                            ))}
                                        </select>
                                    </div>
                                    <div>
                                        <label className="block text-xs font-medium text-gray-700">Receipt / M-Pesa Ref</label>
                                        <input
                                            type="text"
                                            value={givingForm.data.reference_number}
                                            onChange={(e) => givingForm.setData('reference_number', e.target.value)}
                                            className="mt-1 block w-full rounded-md border-gray-300 text-sm"
                                        />
                                    </div>
                                    <div>
                                        <label className="block text-xs font-medium text-gray-700">Amount (KES)</label>
                                        <input
                                            type="number"
                                            step="0.01"
                                            value={givingForm.data.amount}
                                            onChange={(e) => givingForm.setData('amount', e.target.value)}
                                            className="mt-1 block w-full rounded-md border-gray-300 text-sm"
                                        />
                                    </div>
                                    <div className="flex items-end">
                                        <button
                                            type="submit"
                                            disabled={givingForm.processing}
                                            className="w-full rounded-md bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-500"
                                        >
                                            Record & Post to GL
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    )}

                    {/* Recent Givings & Internal Auditor Trail */}
                    <div className="grid grid-cols-1 gap-6 lg:grid-cols-3">
                        <div className="overflow-hidden rounded-lg border border-gray-200 bg-white shadow-sm lg:col-span-2">
                            <div className="border-b border-gray-200 px-6 py-4">
                                <h3 className="text-base font-semibold text-gray-900">Recent Congregation Givings</h3>
                            </div>
                            <table className="min-w-full divide-y divide-gray-200 text-sm">
                                <thead className="bg-gray-50">
                                    <tr>
                                        <th className="px-4 py-3 text-left font-medium text-gray-500">Ref / Date</th>
                                        <th className="px-4 py-3 text-left font-medium text-gray-500">Branch / Member</th>
                                        <th className="px-4 py-3 text-left font-medium text-gray-500">Category</th>
                                        <th className="px-4 py-3 text-right font-medium text-gray-500">Amount</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-gray-200">
                                    {recentGivings.map((g) => (
                                        <tr key={g.id}>
                                            <td className="px-4 py-3">
                                                <div className="font-medium text-gray-900">{g.reference_number}</div>
                                                <div className="text-xs text-gray-500">{g.given_date?.slice(0, 10)}</div>
                                            </td>
                                            <td className="px-4 py-3">
                                                <div className="font-medium">{g.congregation?.name}</div>
                                                <div className="text-xs text-gray-500">
                                                    {g.member ? `${g.member.first_name} ${g.member.last_name}` : 'General'}
                                                </div>
                                            </td>
                                            <td className="px-4 py-3 capitalize">{g.category.replace('_', ' ')}</td>
                                            <td className="px-4 py-3 text-right font-mono font-semibold">
                                                {formatKES(g.amount)}
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>

                        {/* Internal Auditor Immutable Log */}
                        <div className="rounded-lg border border-amber-200 bg-amber-50/40 p-5 shadow-sm">
                            <h3 className="text-sm font-bold uppercase tracking-wider text-amber-900">
                                Internal Audit Trail (`CHURCH`)
                            </h3>
                            <div className="mt-3 space-y-3 text-xs">
                                {auditTrail.map((log) => (
                                    <div key={log.id} className="rounded border border-amber-100 bg-white p-3">
                                        <div className="flex justify-between font-semibold text-gray-800">
                                            <span>{log.action}</span>
                                            <span className="text-gray-400">#{log.id}</span>
                                        </div>
                                        <p className="mt-1 text-gray-600">
                                            By: {log.user?.name || 'System'} • IP: {log.ip_address}
                                        </p>
                                        <pre className="mt-1 overflow-x-auto text-[11px] text-gray-500">
                                            {JSON.stringify(log.metadata)}
                                        </pre>
                                    </div>
                                ))}
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}

