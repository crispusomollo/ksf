import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, useForm } from '@inertiajs/react';

const formatKES = (val) =>
    new Intl.NumberFormat('en-KE', { style: 'currency', currency: 'KES' }).format(val || 0);

export default function PrayerMtnIndex({ facilities, bookings, canWrite, reconciliation, auditTrail }) {
    const facilityForm = useForm({
        code: '',
        name: '',
        type: 'cottage',
        capacity: 2,
        rate_per_night: '',
    });

    const bookingForm = useForm({
        facility_id: facilities[0]?.id || '',
        guest_or_group_name: '',
        phone: '',
        source_entity_code: 'CHURCH',
        guests_count: 1,
        check_in_date: new Date().toISOString().split('T')[0],
        check_out_date: new Date(Date.now() + 86400000).toISOString().split('T')[0],
    });

    const paymentForm = useForm({
        booking_id: bookings[0]?.id || '',
        reference_number: `MTN-${Date.now().toString().slice(-6)}`,
        payment_method: 'mpesa',
        amount: '',
        paid_date: new Date().toISOString().split('T')[0],
    });

    return (
        <AuthenticatedLayout
            header={
                <div className="flex flex-wrap items-center justify-between gap-2">
                    <h2 className="text-xl font-semibold text-gray-800">
                        Prayer Mountain Retreat Center (`prayer_mtn_db`)
                    </h2>
                    <div className="flex items-center gap-3 text-xs">
                        <span className="rounded-full bg-blue-50 px-3 py-1 font-medium text-blue-800">
                            Booking Payments: {formatKES(reconciliation.domain_total)}
                        </span>
                        <span className="rounded-full bg-emerald-50 px-3 py-1 font-medium text-emerald-800">
                            Core GL Total: {formatKES(reconciliation.core_gl_total)}
                        </span>
                    </div>
                </div>
            }
        >
            <Head title="Prayer Mountain Retreat" />

            <div className="py-8">
                <div className="mx-auto max-w-7xl space-y-8 sm:px-6 lg:px-8">
                    {/* Configured Facilities Grid */}
                    <div className="grid grid-cols-1 gap-4 md:grid-cols-3">
                        {facilities.map((f) => (
                            <div key={f.id} className="rounded-lg border border-gray-200 bg-white p-5 shadow-sm">
                                <div className="flex items-center justify-between">
                                    <span className="rounded bg-teal-50 px-2 py-0.5 text-xs font-bold text-teal-700">
                                        {f.code}
                                    </span>
                                    <span className="text-xs capitalize text-gray-500">
                                        {f.type.replace('_', ' ')} • Cap: {f.capacity}
                                    </span>
                                </div>
                                <h3 className="mt-2 text-base font-semibold text-gray-900">{f.name}</h3>
                                <p className="mt-2 text-lg font-bold text-gray-800">
                                    {formatKES(f.rate_per_night)} <span className="text-xs font-normal text-gray-500">/ night</span>
                                </p>
                            </div>
                        ))}
                    </div>

                    {canWrite && (
                        <div className="grid grid-cols-1 gap-6 lg:grid-cols-3">
                            {/* Dynamic Configuration: Add New Facility */}
                            <div className="rounded-lg border border-gray-200 bg-white p-6 shadow-sm">
                                <h3 className="text-base font-semibold text-gray-900">Configure New Facility</h3>
                                <form
                                    onSubmit={(e) => {
                                        e.preventDefault();
                                        facilityForm.post(route('prayer-mtn.facilities.store'), {
                                            preserveScroll: true,
                                            onSuccess: () => facilityForm.reset('code', 'name', 'rate_per_night'),
                                        });
                                    }}
                                    className="mt-4 space-y-3"
                                >
                                    <div className="grid grid-cols-2 gap-2">
                                        <input
                                            type="text"
                                            placeholder="Code (e.g. VILLA-2)"
                                            value={facilityForm.data.code}
                                            onChange={(e) => facilityForm.setData('code', e.target.value)}
                                            className="rounded-md border-gray-300 text-sm"
                                        />
                                        <select
                                            value={facilityForm.data.type}
                                            onChange={(e) => facilityForm.setData('type', e.target.value)}
                                            className="rounded-md border-gray-300 text-sm"
                                        >
                                            <option value="cottage">Cottage</option>
                                            <option value="dormitory">Dormitory</option>
                                            <option value="conference_hall">Conference Hall</option>
                                            <option value="campsite">Campsite</option>
                                        </select>
                                    </div>
                                    <input
                                        type="text"
                                        placeholder="Facility Name"
                                        value={facilityForm.data.name}
                                        onChange={(e) => facilityForm.setData('name', e.target.value)}
                                        className="block w-full rounded-md border-gray-300 text-sm"
                                    />
                                    <div className="grid grid-cols-2 gap-2">
                                        <input
                                            type="number"
                                            placeholder="Capacity"
                                            value={facilityForm.data.capacity}
                                            onChange={(e) => facilityForm.setData('capacity', e.target.value)}
                                            className="rounded-md border-gray-300 text-sm"
                                        />
                                        <input
                                            type="number"
                                            step="0.01"
                                            placeholder="Rate / Night (KES)"
                                            value={facilityForm.data.rate_per_night}
                                            onChange={(e) => facilityForm.setData('rate_per_night', e.target.value)}
                                            className="rounded-md border-gray-300 text-sm"
                                        />
                                    </div>
                                    <button
                                        type="submit"
                                        disabled={facilityForm.processing}
                                        className="w-full rounded-md bg-teal-600 px-4 py-2 text-sm font-semibold text-white hover:bg-teal-500"
                                    >
                                        Add Facility
                                    </button>
                                </form>
                            </div>

                            {/* New Retreat Booking */}
                            <div className="rounded-lg border border-gray-200 bg-white p-6 shadow-sm">
                                <h3 className="text-base font-semibold text-gray-900">Create Retreat Booking</h3>
                                <form
                                    onSubmit={(e) => {
                                        e.preventDefault();
                                        bookingForm.post(route('prayer-mtn.bookings.store'), {
                                            preserveScroll: true,
                                            onSuccess: () => bookingForm.reset('guest_or_group_name', 'phone'),
                                        });
                                    }}
                                    className="mt-4 space-y-3"
                                >
                                    <select
                                        value={bookingForm.data.facility_id}
                                        onChange={(e) => bookingForm.setData('facility_id', e.target.value)}
                                        className="block w-full rounded-md border-gray-300 text-sm"
                                    >
                                        {facilities.map((f) => (
                                            <option key={f.id} value={f.id}>{f.name} ({formatKES(f.rate_per_night)}/nt)</option>
                                        ))}
                                    </select>
                                    <input
                                        type="text"
                                        placeholder="Guest or Ministry Group Name"
                                        value={bookingForm.data.guest_or_group_name}
                                        onChange={(e) => bookingForm.setData('guest_or_group_name', e.target.value)}
                                        className="block w-full rounded-md border-gray-300 text-sm"
                                    />
                                    <div className="grid grid-cols-2 gap-2">
                                        <input
                                            type="text"
                                            placeholder="Phone"
                                            value={bookingForm.data.phone}
                                            onChange={(e) => bookingForm.setData('phone', e.target.value)}
                                            className="rounded-md border-gray-300 text-sm"
                                        />
                                        <input
                                            type="number"
                                            placeholder="Guests"
                                            value={bookingForm.data.guests_count}
                                            onChange={(e) => bookingForm.setData('guests_count', e.target.value)}
                                            className="rounded-md border-gray-300 text-sm"
                                        />
                                    </div>
                                    <div className="grid grid-cols-2 gap-2">
                                        <input
                                            type="date"
                                            value={bookingForm.data.check_in_date}
                                            onChange={(e) => bookingForm.setData('check_in_date', e.target.value)}
                                            className="rounded-md border-gray-300 text-sm"
                                        />
                                        <input
                                            type="date"
                                            value={bookingForm.data.check_out_date}
                                            onChange={(e) => bookingForm.setData('check_out_date', e.target.value)}
                                            className="rounded-md border-gray-300 text-sm"
                                        />
                                    </div>
                                    <button
                                        type="submit"
                                        disabled={bookingForm.processing}
                                        className="w-full rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500"
                                    >
                                        Book Retreat
                                    </button>
                                </form>
                            </div>

                            {/* Record Booking Payment */}
                            <div className="rounded-lg border border-gray-200 bg-white p-6 shadow-sm">
                                <h3 className="text-base font-semibold text-gray-900">Record Payment (-> Core GL)</h3>
                                <form
                                    onSubmit={(e) => {
                                        e.preventDefault();
                                        paymentForm.post(route('prayer-mtn.payments.store'), {
                                            preserveScroll: true,
                                            onSuccess: () => {
                                                paymentForm.reset('amount');
                                                paymentForm.setData('reference_number', `MTN-${Date.now().toString().slice(-6)}`);
                                            },
                                        });
                                    }}
                                    className="mt-4 space-y-3"
                                >
                                    <select
                                        value={paymentForm.data.booking_id}
                                        onChange={(e) => paymentForm.setData('booking_id', e.target.value)}
                                        className="block w-full rounded-md border-gray-300 text-sm"
                                    >
                                        <option value="">-- Select Booking --</option>
                                        {bookings.map((b) => (
                                            <option key={b.id} value={b.id}>
                                                {b.booking_reference} - {b.guest_or_group_name} (Bal: {formatKES(b.total_amount - b.amount_paid)})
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
                                            <option value="cash">Cash</option>
                                            <option value="bank_transfer">Bank Transfer</option>
                                            <option value="internal_transfer">Internal Entity Transfer</option>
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
                                    <button
                                        type="submit"
                                        disabled={paymentForm.processing}
                                        className="w-full rounded-md bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-500"
                                    >
                                        Post Payment
                                    </button>
                                </form>
                            </div>
                        </div>
                    )}

                    {/* Bookings Table & Audit Trail */}
                    <div className="grid grid-cols-1 gap-6 lg:grid-cols-3">
                        <div className="overflow-hidden rounded-lg border border-gray-200 bg-white shadow-sm lg:col-span-2">
                            <div className="border-b border-gray-200 px-6 py-4">
                                <h3 className="text-base font-semibold text-gray-900">Retreat Bookings</h3>
                            </div>
                            <table className="min-w-full divide-y divide-gray-200 text-sm">
                                <thead className="bg-gray-50">
                                    <tr>
                                        <th className="px-4 py-3 text-left font-medium text-gray-500">Ref / Dates</th>
                                        <th className="px-4 py-3 text-left font-medium text-gray-500">Guest / Facility</th>
                                        <th className="px-4 py-3 text-left font-medium text-gray-500">Status</th>
                                        <th className="px-4 py-3 text-right font-medium text-gray-500">Paid / Total</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-gray-200">
                                    {bookings.map((b) => (
                                        <tr key={b.id}>
                                            <td className="px-4 py-3">
                                                <div className="font-medium text-gray-900">{b.booking_reference}</div>
                                                <div className="text-xs text-gray-500">
                                                    {b.check_in_date?.slice(0, 10)} → {b.check_out_date?.slice(0, 10)}
                                                </div>
                                            </td>
                                            <td className="px-4 py-3">
                                                <div className="font-medium">{b.guest_or_group_name}</div>
                                                <div className="text-xs text-gray-500">{b.facility?.name} ({b.guests_count} guests)</div>
                                            </td>
                                            <td className="px-4 py-3 capitalize">{b.status}</td>
                                            <td className="px-4 py-3 text-right font-mono text-xs">
                                                <div className="font-semibold text-emerald-700">{formatKES(b.amount_paid)}</div>
                                                <div className="text-gray-400">of {formatKES(b.total_amount)}</div>
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>

                        <div className="rounded-lg border border-amber-200 bg-amber-50/40 p-5 shadow-sm">
                            <h3 className="text-sm font-bold uppercase tracking-wider text-amber-900">
                                Internal Audit Trail (`PRAYER_MTN`)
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

