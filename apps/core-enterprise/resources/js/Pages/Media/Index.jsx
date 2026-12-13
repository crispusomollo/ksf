import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, useForm } from '@inertiajs/react';

const formatKES = (val) =>
    new Intl.NumberFormat('en-KE', { style: 'currency', currency: 'KES' }).format(val || 0);

export default function MediaIndex({ rateCards, campaigns, permissions, reconciliation, auditTrail }) {
    const rateForm = useForm({
        code: '',
        name: '',
        channel: 'tv',
        unit_label: 'per 30s spot',
        unit_rate: '',
    });

    const campaignForm = useForm({
        rate_card_id: rateCards[0]?.id || '',
        client_name: '',
        client_phone: '',
        source_entity_code: '',
        quantity: 1,
        start_date: new Date().toISOString().split('T')[0],
        end_date: new Date(Date.now() + 604800000).toISOString().split('T')[0],
    });

    const paymentForm = useForm({
        campaign_id: campaigns[0]?.id || '',
        reference_number: `MEDIA-${Date.now().toString().slice(-6)}`,
        payment_method: 'mpesa',
        amount: '',
        paid_date: new Date().toISOString().split('T')[0],
    });

    const hasAnyWrite =
        permissions?.can_configure_rates ||
        permissions?.can_manage_campaigns ||
        permissions?.can_record_payments;

    return (
        <AuthenticatedLayout
            header={
                <div className="flex flex-wrap items-center justify-between gap-2">
                    <h2 className="text-xl font-semibold text-gray-800">
                        Broadcast & Digital Media (`media_db`)
                    </h2>
                    <div className="flex items-center gap-3 text-xs">
                        <span className="rounded-full bg-blue-50 px-3 py-1 font-medium text-blue-800">
                            Media DB: {formatKES(reconciliation.domain_total)}
                        </span>
                        <span className="rounded-full bg-emerald-50 px-3 py-1 font-medium text-emerald-800">
                            Core GL: {formatKES(reconciliation.core_gl_total)}
                        </span>
                    </div>
                </div>
            }
        >
            <Head title="Broadcast & Digital Media" />

            <div className="py-8">
                <div className="mx-auto max-w-7xl space-y-8 sm:px-6 lg:px-8">
                    {/* Configured Rate Cards Grid */}
                    <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                        {rateCards.map((r) => (
                            <div key={r.id} className="rounded-lg border border-gray-200 bg-white p-5 shadow-sm">
                                <div className="flex items-center justify-between">
                                    <span className="rounded bg-sky-50 px-2 py-0.5 text-xs font-bold text-sky-700">
                                        {r.code}
                                    </span>
                                    <span className="text-xs uppercase text-gray-500">{r.channel}</span>
                                </div>
                                <h3 className="mt-2 text-sm font-semibold text-gray-900">{r.name}</h3>
                                <p className="mt-3 text-lg font-bold text-gray-800">
                                    {formatKES(r.unit_rate)}{' '}
                                    <span className="text-xs font-normal text-gray-500">{r.unit_label}</span>
                                </p>
                            </div>
                        ))}
                    </div>

                    {/* Role-Based Action Panels */}
                    {hasAnyWrite && (
                        <div className="grid grid-cols-1 gap-6 lg:grid-cols-3">
                            {permissions?.can_configure_rates && (
                                <div className="rounded-lg border border-gray-200 bg-white p-6 shadow-sm">
                                    <h3 className="text-base font-semibold text-gray-900">Configure Rate Card</h3>
                                    <form
                                        onSubmit={(e) => {
                                            e.preventDefault();
                                            rateForm.post(route('media.rates.store'), {
                                                preserveScroll: true,
                                                onSuccess: () => rateForm.reset('code', 'name', 'unit_rate'),
                                            });
                                        }}
                                        className="mt-4 space-y-3"
                                    >
                                        <div className="grid grid-cols-2 gap-2">
                                            <input
                                                type="text"
                                                placeholder="Code (TV-NEWS)"
                                                value={rateForm.data.code}
                                                onChange={(e) => rateForm.setData('code', e.target.value)}
                                                className="rounded-md border-gray-300 text-sm"
                                            />
                                            <select
                                                value={rateForm.data.channel}
                                                onChange={(e) => rateForm.setData('channel', e.target.value)}
                                                className="rounded-md border-gray-300 text-sm"
                                            >
                                                <option value="tv">TV</option>
                                                <option value="radio">Radio</option>
                                                <option value="digital">Digital</option>
                                                <option value="livestream">Livestream</option>
                                                <option value="production">Production</option>
                                            </select>
                                        </div>
                                        <input
                                            type="text"
                                            placeholder="Package Name"
                                            value={rateForm.data.name}
                                            onChange={(e) => rateForm.setData('name', e.target.value)}
                                            className="block w-full rounded-md border-gray-300 text-sm"
                                        />
                                        <div className="grid grid-cols-2 gap-2">
                                            <input
                                                type="text"
                                                placeholder="Unit (per spot)"
                                                value={rateForm.data.unit_label}
                                                onChange={(e) => rateForm.setData('unit_label', e.target.value)}
                                                className="rounded-md border-gray-300 text-sm"
                                            />
                                            <input
                                                type="number"
                                                step="0.01"
                                                placeholder="Rate (KES)"
                                                value={rateForm.data.unit_rate}
                                                onChange={(e) => rateForm.setData('unit_rate', e.target.value)}
                                                className="rounded-md border-gray-300 text-sm"
                                            />
                                        </div>
                                        <button className="w-full rounded-md bg-sky-600 px-4 py-2 text-sm font-semibold text-white hover:bg-sky-500">
                                            Add Rate Card
                                        </button>
                                    </form>
                                </div>
                            )}

                            {permissions?.can_manage_campaigns && (
                                <div className="rounded-lg border border-gray-200 bg-white p-6 shadow-sm">
                                    <h3 className="text-base font-semibold text-gray-900">Schedule Ad Campaign</h3>
                                    <form
                                        onSubmit={(e) => {
                                            e.preventDefault();
                                            campaignForm.post(route('media.campaigns.store'), {
                                                preserveScroll: true,
                                                onSuccess: () => campaignForm.reset('client_name', 'client_phone'),
                                            });
                                        }}
                                        className="mt-4 space-y-3"
                                    >
                                        <select
                                            value={campaignForm.data.rate_card_id}
                                            onChange={(e) => campaignForm.setData('rate_card_id', e.target.value)}
                                            className="block w-full rounded-md border-gray-300 text-sm"
                                        >
                                            {rateCards.map((r) => (
                                                <option key={r.id} value={r.id}>
                                                    {r.name} ({formatKES(r.unit_rate)})
                                                </option>
                                            ))}
                                        </select>
                                        <input
                                            type="text"
                                            placeholder="Client / Sponsor Name"
                                            value={campaignForm.data.client_name}
                                            onChange={(e) => campaignForm.setData('client_name', e.target.value)}
                                            className="block w-full rounded-md border-gray-300 text-sm"
                                        />
                                        <div className="grid grid-cols-2 gap-2">
                                            <input
                                                type="text"
                                                placeholder="Client Phone"
                                                value={campaignForm.data.client_phone}
                                                onChange={(e) => campaignForm.setData('client_phone', e.target.value)}
                                                className="rounded-md border-gray-300 text-sm"
                                            />
                                            <input
                                                type="number"
                                                min="1"
                                                placeholder="Qty (Spots/Days)"
                                                value={campaignForm.data.quantity}
                                                onChange={(e) => campaignForm.setData('quantity', e.target.value)}
                                                className="rounded-md border-gray-300 text-sm"
                                            />
                                        </div>
                                        <div className="grid grid-cols-2 gap-2">
                                            <input
                                                type="date"
                                                value={campaignForm.data.start_date}
                                                onChange={(e) => campaignForm.setData('start_date', e.target.value)}
                                                className="rounded-md border-gray-300 text-sm"
                                            />
                                            <input
                                                type="date"
                                                value={campaignForm.data.end_date}
                                                onChange={(e) => campaignForm.setData('end_date', e.target.value)}
                                                className="rounded-md border-gray-300 text-sm"
                                            />
                                        </div>
                                        <button className="w-full rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500">
                                            Schedule Campaign
                                        </button>
                                    </form>
                                </div>
                            )}

                            {permissions?.can_record_payments && (
                                <div className="rounded-lg border border-gray-200 bg-white p-6 shadow-sm">
                                    <h3 className="text-base font-semibold text-gray-900">Record Ad Payment (to Core GL)</h3>
                                    <form
                                        onSubmit={(e) => {
                                            e.preventDefault();
                                            paymentForm.post(route('media.payments.store'), {
                                                preserveScroll: true,
                                                onSuccess: () => {
                                                    paymentForm.reset('amount');
                                                    paymentForm.setData(
                                                        'reference_number',
                                                        `MEDIA-${Date.now().toString().slice(-6)}`
                                                    );
                                                },
                                            });
                                        }}
                                        className="mt-4 space-y-3"
                                    >
                                        <select
                                            value={paymentForm.data.campaign_id}
                                            onChange={(e) => paymentForm.setData('campaign_id', e.target.value)}
                                            className="block w-full rounded-md border-gray-300 text-sm"
                                        >
                                            <option value="">-- Select Campaign --</option>
                                            {campaigns.map((c) => (
                                                <option key={c.id} value={c.id}>
                                                    {c.campaign_number} - {c.client_name} (Bal:{' '}
                                                    {formatKES(c.total_amount - c.amount_paid)})
                                                </option>
                                            ))}
                                        </select>
                                        <input
                                            type="text"
                                            placeholder="M-Pesa / Receipt Ref"
                                            value={paymentForm.data.reference_number}
                                            onChange={(e) => paymentForm.setData('reference_number', e.target.value)}
                                            className="block w-full rounded-md border-gray-300 text-sm"
                                        />
                                        <div className="grid grid-cols-2 gap-2">
                                            <select
                                                value={paymentForm.data.payment_method}
                                                onChange={(e) => paymentForm.setData('payment_method', e.target.value)}
                                                className="rounded-md border-gray-300 text-sm"
                                            >
                                                <option value="mpesa">M-Pesa</option>
                                                <option value="bank_transfer">Bank Transfer</option>
                                                <option value="cheque">Cheque</option>
                                                <option value="cash">Cash</option>
                                                <option value="internal_transfer">Internal Transfer</option>
                                            </select>
                                            <input
                                                type="number"
                                                step="0.01"
                                                placeholder="Amount (KES)"
                                                value={paymentForm.data.amount}
                                                onChange={(e) => paymentForm.setData('amount', e.target.value)}
                                                className="rounded-md border-gray-300 text-sm"
                                            />
                                        </div>
                                        <button className="w-full rounded-md bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-500">
                                            Post Payment
                                        </button>
                                    </form>
                                </div>
                            )}
                        </div>
                    )}

                    {/* Campaigns Table & Internal Audit Trail */}
                    <div className="grid grid-cols-1 gap-6 lg:grid-cols-3">
                        <div className="overflow-hidden rounded-lg border border-gray-200 bg-white shadow-sm lg:col-span-2">
                            <div className="border-b border-gray-200 px-6 py-4">
                                <h3 className="text-base font-semibold text-gray-900">Scheduled & Airing Campaigns</h3>
                            </div>
                            <table className="min-w-full divide-y divide-gray-200 text-sm">
                                <thead className="bg-gray-50">
                                    <tr>
                                        <th className="px-4 py-3 text-left font-medium text-gray-500">Campaign / Dates</th>
                                        <th className="px-4 py-3 text-left font-medium text-gray-500">Client / Package</th>
                                        <th className="px-4 py-3 text-left font-medium text-gray-500">Status</th>
                                        <th className="px-4 py-3 text-right font-medium text-gray-500">Paid / Total</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-gray-200">
                                    {campaigns.map((c) => (
                                        <tr key={c.id}>
                                            <td className="px-4 py-3">
                                                <div className="font-medium text-gray-900">{c.campaign_number}</div>
                                                <div className="text-xs text-gray-500">
                                                    {c.start_date?.slice(0, 10)} to {c.end_date?.slice(0, 10)}
                                                </div>
                                            </td>
                                            <td className="px-4 py-3">
                                                <div className="font-medium">{c.client_name}</div>
                                                <div className="text-xs text-gray-500">
                                                    {c.rate_card?.name} × {c.quantity}
                                                </div>
                                            </td>
                                            <td className="px-4 py-3 capitalize">{c.status}</td>
                                            <td className="px-4 py-3 text-right font-mono text-xs">
                                                <div className="font-semibold text-emerald-700">{formatKES(c.amount_paid)}</div>
                                                <div className="text-gray-400">of {formatKES(c.total_amount)}</div>
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>

                        <div className="rounded-lg border border-amber-200 bg-amber-50/40 p-5 shadow-sm">
                            <h3 className="text-sm font-bold uppercase tracking-wider text-amber-900">
                                Internal Audit Trail (`MEDIA`)
                            </h3>
                            <div className="mt-3 space-y-3 text-xs">
                                {auditTrail.map((log) => (
                                    <div key={log.id} className="rounded border border-amber-100 bg-white p-3">
                                        <div className="flex justify-between font-semibold text-gray-800">
                                            <span>{log.action}</span>
                                            <span className="text-gray-400">#{log.id}</span>
                                        </div>
                                        <p className="mt-1 text-gray-600">By: {log.user?.name || 'System'}</p>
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

