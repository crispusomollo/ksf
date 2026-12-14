import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, router, useForm } from '@inertiajs/react';

const formatKES = (val) =>
    new Intl.NumberFormat('en-KE', { style: 'currency', currency: 'KES' }).format(val || 0);

export default function PropertyIndex({
    properties,
    units,
    boqs,
    rentCollectedTotal,
    permissions,
    auditTrail,
}) {
    const propForm = useForm({ code: '', name: '', location: '', type: 'commercial' });
    const unitForm = useForm({
        property_id: properties[0]?.id || '',
        unit_code: '',
        tenant_name: '',
        tenant_phone: '',
        monthly_rent: '',
    });
    const rentForm = useForm({
        property_unit_id: units[0]?.id || '',
        reference_number: `PROP-${Date.now().toString().slice(-6)}`,
        billing_month: new Date().toISOString().slice(0, 7),
        payment_method: 'mpesa',
        amount: '',
        paid_date: new Date().toISOString().split('T')[0],
    });

    return (
        <AuthenticatedLayout
            header={
                <div className="flex items-center justify-between">
                    <h2 className="text-xl font-semibold text-gray-800">
                        Property, Leases & Construction BOQs (`property_db`)
                    </h2>
                    <span className="rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-800">
                        Total Rent Collected: {formatKES(rentCollectedTotal)}
                    </span>
                </div>
            }
        >
            <Head title="Property & Real Estate" />

            <div className="py-8">
                <div className="mx-auto max-w-7xl space-y-8 sm:px-6 lg:px-8">
                    {/* Units & Occupancy Grid */}
                    <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                        {units.map((u) => (
                            <div key={u.id} className="rounded-lg border bg-white p-4 shadow-sm">
                                <div className="flex items-center justify-between">
                                    <span className="font-mono text-xs font-bold text-indigo-700">{u.unit_code}</span>
                                    <span className={`rounded-full px-2 py-0.5 text-[11px] font-semibold capitalize ${u.status === 'occupied' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800'}`}>
                                        {u.status}
                                    </span>
                                </div>
                                <p className="mt-1 text-xs text-gray-500">{u.property?.name}</p>
                                <p className="mt-2 text-sm font-semibold text-gray-900">{u.tenant_name || 'Vacant Unit'}</p>
                                <p className="mt-2 font-mono text-sm font-bold text-gray-800">
                                    {formatKES(u.monthly_rent)} <span className="text-xs font-normal text-gray-500">/ mo</span>
                                </p>
                            </div>
                        ))}
                    </div>

                    {/* Role-Based Forms */}
                    <div className="grid grid-cols-1 gap-6 lg:grid-cols-3">
                        {permissions?.can_configure && (
                            <div className="rounded-lg border bg-white p-5 shadow-sm">
                                <h3 className="text-sm font-semibold text-gray-900">Register Property / Site</h3>
                                <form
                                    onSubmit={(e) => {
                                        e.preventDefault();
                                        propForm.post(route('property.assets.store'), {
                                            preserveScroll: true,
                                            onSuccess: () => propForm.reset('code', 'name', 'location'),
                                        });
                                    }}
                                    className="mt-3 space-y-2.5"
                                >
                                    <input
                                        type="text"
                                        placeholder="Code (e.g. MILIMANI)"
                                        value={propForm.data.code}
                                        onChange={(e) => propForm.setData('code', e.target.value)}
                                        className="block w-full rounded-md border-gray-300 text-sm"
                                    />
                                    <input
                                        type="text"
                                        placeholder="Property Name"
                                        value={propForm.data.name}
                                        onChange={(e) => propForm.setData('name', e.target.value)}
                                        className="block w-full rounded-md border-gray-300 text-sm"
                                    />
                                    <div className="grid grid-cols-2 gap-2">
                                        <input
                                            type="text"
                                            placeholder="Location"
                                            value={propForm.data.location}
                                            onChange={(e) => propForm.setData('location', e.target.value)}
                                            className="rounded-md border-gray-300 text-sm"
                                        />
                                        <select
                                            value={propForm.data.type}
                                            onChange={(e) => propForm.setData('type', e.target.value)}
                                            className="rounded-md border-gray-300 text-sm"
                                        >
                                            <option value="commercial">Commercial</option>
                                            <option value="residential">Residential</option>
                                            <option value="mixed_use">Mixed Use</option>
                                            <option value="development_site">Development Site</option>
                                        </select>
                                    </div>
                                    <button className="w-full rounded-md bg-gray-900 px-3 py-2 text-xs font-semibold text-white">
                                        Add Property
                                    </button>
                                </form>
                            </div>
                        )}

                        {permissions?.can_manage_leases && (
                            <div className="rounded-lg border bg-white p-5 shadow-sm">
                                <h3 className="text-sm font-semibold text-gray-900">Add Unit / Assign Tenant</h3>
                                <form
                                    onSubmit={(e) => {
                                        e.preventDefault();
                                        unitForm.post(route('property.units.store'), {
                                            preserveScroll: true,
                                            onSuccess: () => unitForm.reset('unit_code', 'tenant_name', 'tenant_phone', 'monthly_rent'),
                                        });
                                    }}
                                    className="mt-3 space-y-2.5"
                                >
                                    <select
                                        value={unitForm.data.property_id}
                                        onChange={(e) => unitForm.setData('property_id', e.target.value)}
                                        className="block w-full rounded-md border-gray-300 text-sm"
                                    >
                                        {properties.map((p) => (
                                            <option key={p.id} value={p.id}>{p.name}</option>
                                        ))}
                                    </select>
                                    <div className="grid grid-cols-2 gap-2">
                                        <input
                                            type="text"
                                            placeholder="Unit Code (G02)"
                                            value={unitForm.data.unit_code}
                                            onChange={(e) => unitForm.setData('unit_code', e.target.value)}
                                            className="rounded-md border-gray-300 text-sm"
                                        />
                                        <input
                                            type="number"
                                            step="0.01"
                                            placeholder="Monthly Rent"
                                            value={unitForm.data.monthly_rent}
                                            onChange={(e) => unitForm.setData('monthly_rent', e.target.value)}
                                            className="rounded-md border-gray-300 text-sm"
                                        />
                                    </div>
                                    <input
                                        type="text"
                                        placeholder="Tenant Name (leave blank if vacant)"
                                        value={unitForm.data.tenant_name}
                                        onChange={(e) => unitForm.setData('tenant_name', e.target.value)}
                                        className="block w-full rounded-md border-gray-300 text-sm"
                                    />
                                    <button className="w-full rounded-md bg-indigo-600 px-3 py-2 text-xs font-semibold text-white">
                                        Save Unit
                                    </button>
                                </form>
                            </div>
                        )}

                        {permissions?.can_record_payments && (
                            <div className="rounded-lg border bg-white p-5 shadow-sm">
                                <h3 className="text-sm font-semibold text-gray-900">Record Rent Payment (to Core GL)</h3>
                                <form
                                    onSubmit={(e) => {
                                        e.preventDefault();
                                        rentForm.post(route('property.rent.store'), {
                                            preserveScroll: true,
                                            onSuccess: () => {
                                                rentForm.reset('amount');
                                                rentForm.setData('reference_number', `PROP-${Date.now().toString().slice(-6)}`);
                                            },
                                        });
                                    }}
                                    className="mt-3 space-y-2.5"
                                >
                                    <select
                                        value={rentForm.data.property_unit_id}
                                        onChange={(e) => rentForm.setData('property_unit_id', e.target.value)}
                                        className="block w-full rounded-md border-gray-300 text-sm"
                                    >
                                        {units.map((u) => (
                                            <option key={u.id} value={u.id}>
                                                {u.unit_code} - {u.tenant_name || 'Vacant'} ({formatKES(u.monthly_rent)})
                                            </option>
                                        ))}
                                    </select>
                                    <div className="grid grid-cols-2 gap-2">
                                        <input
                                            type="month"
                                            value={rentForm.data.billing_month}
                                            onChange={(e) => rentForm.setData('billing_month', e.target.value)}
                                            className="rounded-md border-gray-300 text-sm"
                                        />
                                        <input
                                            type="text"
                                            placeholder="M-Pesa / Ref"
                                            value={rentForm.data.reference_number}
                                            onChange={(e) => rentForm.setData('reference_number', e.target.value)}
                                            className="rounded-md border-gray-300 text-sm"
                                        />
                                    </div>
                                    <input
                                        type="number"
                                        step="0.01"
                                        placeholder="Amount (KES)"
                                        value={rentForm.data.amount}
                                        onChange={(e) => rentForm.setData('amount', e.target.value)}
                                        className="block w-full rounded-md border-gray-300 text-sm"
                                    />
                                    <button className="w-full rounded-md bg-emerald-600 px-3 py-2 text-xs font-semibold text-white">
                                        Post Rent Receipt
                                    </button>
                                </form>
                            </div>
                        )}
                    </div>

                    {/* Construction BOQs & Audit Trail */}
                    <div className="grid grid-cols-1 gap-6 lg:grid-cols-3">
                        <div className="overflow-hidden rounded-lg border bg-white shadow-sm lg:col-span-2">
                            <div className="border-b px-6 py-4 font-semibold text-gray-900">
                                Construction Project BOQs (Budget Guarded)
                            </div>
                            <table className="min-w-full divide-y divide-gray-200 text-sm">
                                <thead className="bg-gray-50">
                                    <tr>
                                        <th className="px-4 py-3 text-left font-medium text-gray-500">BOQ / Milestone</th>
                                        <th className="px-4 py-3 text-right font-medium text-gray-500">Spent / Budget</th>
                                        <th className="px-4 py-3 text-right font-medium text-gray-500">Action</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y">
                                    {boqs.map((b) => (
                                        <tr key={b.id}>
                                            <td className="px-4 py-3">
                                                <div className="font-bold">{b.boq_code} — {b.milestone_name}</div>
                                                <div className="text-xs text-gray-500">Contractor: {b.contractor_name}</div>
                                            </td>
                                            <td className="px-4 py-3 text-right font-mono text-xs">
                                                <div className="font-semibold">{formatKES(b.spent_amount)}</div>
                                                <div className="text-gray-400">of {formatKES(b.budget_amount)}</div>
                                            </td>
                                            <td className="px-4 py-3 text-right">
                                                {b.status === 'active' && permissions?.can_configure && (
                                                    <button
                                                        type="button"
                                                        onClick={() => {
                                                            const amt = prompt(`Enter contractor payout amount (Remaining: ${b.budget_amount - b.spent_amount}):`);
                                                            if (amt) {
                                                                router.post(
                                                                    route('property.boqs.payout', b.id),
                                                                    { reference_number: `BOQ-PAY-${Date.now().toString().slice(-5)}`, amount: amt },
                                                                    { preserveScroll: true }
                                                                );
                                                            }
                                                        }}
                                                        className="rounded bg-amber-600 px-3 py-1 text-xs font-semibold text-white"
                                                    >
                                                        Certify Payout
                                                    </button>
                                                )}
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>

                        <div className="rounded-lg border border-amber-200 bg-amber-50/40 p-5 shadow-sm">
                            <h3 className="text-sm font-bold uppercase tracking-wider text-amber-900">
                                Internal Audit Trail (`PROPERTY`)
                            </h3>
                            <div className="mt-3 space-y-3 text-xs">
                                {auditTrail.map((log) => (
                                    <div key={log.id} className="rounded border border-amber-100 bg-white p-3">
                                        <div className="font-semibold text-gray-800">{log.action}</div>
                                        <p className="text-gray-600">By: {log.user?.name || 'System'}</p>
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

