import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, router, useForm } from '@inertiajs/react';
import { useState } from 'react';

const formatKES = (val) =>
    new Intl.NumberFormat('en-KE', { style: 'currency', currency: 'KES' }).format(val || 0);

export default function FleetProcurement({
    entities,
    vehicles,
    trips,
    fuelLogs,
    suppliers,
    requisitions,
    isGroupAdmin,
    auditTrail,
}) {
    const [tab, setTab] = useState('fleet');

    const vehicleForm = useForm({
        registration_number: '',
        make_model: '',
        primary_entity_id: entities[0]?.id || '',
        current_odometer_km: 0,
        insurance_expiry: '',
        ntsa_inspection_expiry: '',
    });

    const tripForm = useForm({
        vehicle_id: vehicles[0]?.id || '',
        utilizing_entity_id: entities[0]?.id || '',
        driver_name: '',
        destination: '',
        purpose: '',
        odometer_start_km: vehicles[0]?.current_odometer_km || 0,
        trip_date: new Date().toISOString().split('T')[0],
    });

    const fuelForm = useForm({
        vehicle_id: vehicles[0]?.id || '',
        charged_entity_id: entities[0]?.id || '',
        receipt_number: `FUEL-${Date.now().toString().slice(-6)}`,
        station_name: '',
        liters: '',
        total_cost: '',
        odometer_km: vehicles[0]?.current_odometer_km || 0,
        fuel_date: new Date().toISOString().split('T')[0],
    });

    const supplierForm = useForm({ name: '', kra_pin: '', phone: '', category: 'General Supplies' });

    const prForm = useForm({
        entity_id: entities[0]?.id || '',
        supplier_id: suppliers[0]?.id || '',
        item_summary: '',
        estimated_amount: '',
        needed_by_date: new Date(Date.now() + 172800000).toISOString().split('T')[0],
    });

    return (
        <AuthenticatedLayout
            header={
                <div className="flex items-center justify-between">
                    <h2 className="text-xl font-semibold text-gray-800">
                        Shared Vehicle Fleet & Group Procurement
                    </h2>
                    <div className="flex gap-2">
                        <button
                            onClick={() => setTab('fleet')}
                            className={`rounded-md px-4 py-1.5 text-sm font-medium ${tab === 'fleet' ? 'bg-indigo-600 text-white' : 'bg-gray-100 text-gray-700'}`}
                        >
                            Vehicle Fleet & Fuel Audit
                        </button>
                        <button
                            onClick={() => setTab('procurement')}
                            className={`rounded-md px-4 py-1.5 text-sm font-medium ${tab === 'procurement' ? 'bg-indigo-600 text-white' : 'bg-gray-100 text-gray-700'}`}
                        >
                            Procurement & LPOs
                        </button>
                    </div>
                </div>
            }
        >
            <Head title="Fleet & Procurement" />

            <div className="py-8">
                <div className="mx-auto max-w-7xl space-y-8 sm:px-6 lg:px-8">
                    {tab === 'fleet' ? (
                        <>
                            {/* Vehicles Status Grid */}
                            <div className="grid grid-cols-1 gap-4 md:grid-cols-3">
                                {vehicles.map((v) => (
                                    <div key={v.id} className="rounded-lg border bg-white p-5 shadow-sm">
                                        <div className="flex items-center justify-between">
                                            <span className="rounded bg-slate-100 px-2.5 py-0.5 font-mono text-xs font-bold text-slate-800">
                                                {v.registration_number}
                                            </span>
                                            <span className={`rounded-full px-2.5 py-0.5 text-xs font-semibold capitalize ${v.status === 'available' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800'}`}>
                                                {v.status.replace('_', ' ')}
                                            </span>
                                        </div>
                                        <h3 className="mt-2 text-base font-semibold text-gray-900">{v.make_model}</h3>
                                        <p className="text-xs text-gray-500">Home Entity: {v.primary_entity?.name}</p>
                                        <p className="mt-2 font-mono text-sm font-bold text-indigo-700">
                                            Odometer: {v.current_odometer_km.toLocaleString()} km
                                        </p>
                                    </div>
                                ))}
                            </div>

                            {/* Fleet Forms: Register Vehicle, Dispatch Trip, Log Fuel */}
                            <div className="grid grid-cols-1 gap-6 lg:grid-cols-3">
                                {isGroupAdmin && (
                                    <div className="rounded-lg border bg-white p-5 shadow-sm">
                                        <h3 className="text-sm font-semibold text-gray-900">Register Fleet Vehicle</h3>
                                        <form
                                            onSubmit={(e) => {
                                                e.preventDefault();
                                                vehicleForm.post(route('ops.vehicles.store'), {
                                                    preserveScroll: true,
                                                    onSuccess: () => vehicleForm.reset('registration_number', 'make_model'),
                                                });
                                            }}
                                            className="mt-3 space-y-2.5"
                                        >
                                            <input
                                                type="text"
                                                placeholder="Reg No (e.g. KDA 412M)"
                                                value={vehicleForm.data.registration_number}
                                                onChange={(e) => vehicleForm.setData('registration_number', e.target.value)}
                                                className="block w-full rounded-md border-gray-300 text-sm"
                                            />
                                            <input
                                                type="text"
                                                placeholder="Make & Model (Toyota Hiace)"
                                                value={vehicleForm.data.make_model}
                                                onChange={(e) => vehicleForm.setData('make_model', e.target.value)}
                                                className="block w-full rounded-md border-gray-300 text-sm"
                                            />
                                            <select
                                                value={vehicleForm.data.primary_entity_id}
                                                onChange={(e) => vehicleForm.setData('primary_entity_id', e.target.value)}
                                                className="block w-full rounded-md border-gray-300 text-sm"
                                            >
                                                {entities.map((ent) => (
                                                    <option key={ent.id} value={ent.id}>{ent.code} - {ent.name}</option>
                                                ))}
                                            </select>
                                            <input
                                                type="number"
                                                placeholder="Current Odometer (km)"
                                                value={vehicleForm.data.current_odometer_km}
                                                onChange={(e) => vehicleForm.setData('current_odometer_km', e.target.value)}
                                                className="block w-full rounded-md border-gray-300 text-sm"
                                            />
                                            <button className="w-full rounded-md bg-gray-900 px-3 py-2 text-xs font-semibold text-white">
                                                Add Vehicle
                                            </button>
                                        </form>
                                    </div>
                                )}

                                <div className="rounded-lg border bg-white p-5 shadow-sm">
                                    <h3 className="text-sm font-semibold text-gray-900">Dispatch Vehicle Trip</h3>
                                    <form
                                        onSubmit={(e) => {
                                            e.preventDefault();
                                            tripForm.post(route('ops.trips.store'), {
                                                preserveScroll: true,
                                                onSuccess: () => tripForm.reset('driver_name', 'destination', 'purpose'),
                                            });
                                        }}
                                        className="mt-3 space-y-2.5"
                                    >
                                        <select
                                            value={tripForm.data.vehicle_id}
                                            onChange={(e) => tripForm.setData('vehicle_id', e.target.value)}
                                            className="block w-full rounded-md border-gray-300 text-sm"
                                        >
                                            {vehicles.map((v) => (
                                                <option key={v.id} value={v.id}>{v.registration_number} ({v.status})</option>
                                            ))}
                                        </select>
                                        {tripForm.errors.vehicle_id && <p className="text-xs text-red-600">{tripForm.errors.vehicle_id}</p>}
                                        <select
                                            value={tripForm.data.utilizing_entity_id}
                                            onChange={(e) => tripForm.setData('utilizing_entity_id', e.target.value)}
                                            className="block w-full rounded-md border-gray-300 text-sm"
                                        >
                                            {entities.map((ent) => (
                                                <option key={ent.id} value={ent.id}>Utilizing: {ent.code}</option>
                                            ))}
                                        </select>
                                        <input
                                            type="text"
                                            placeholder="Driver Name"
                                            value={tripForm.data.driver_name}
                                            onChange={(e) => tripForm.setData('driver_name', e.target.value)}
                                            className="block w-full rounded-md border-gray-300 text-sm"
                                        />
                                        <input
                                            type="text"
                                            placeholder="Destination & Purpose"
                                            value={tripForm.data.destination}
                                            onChange={(e) => {
                                                tripForm.setData('destination', e.target.value);
                                                tripForm.setData('purpose', e.target.value);
                                            }}
                                            className="block w-full rounded-md border-gray-300 text-sm"
                                        />
                                        <input
                                            type="number"
                                            placeholder="Start Odometer (km)"
                                            value={tripForm.data.odometer_start_km}
                                            onChange={(e) => tripForm.setData('odometer_start_km', e.target.value)}
                                            className="block w-full rounded-md border-gray-300 text-sm"
                                        />
                                        <button className="w-full rounded-md bg-indigo-600 px-3 py-2 text-xs font-semibold text-white">
                                            Dispatch Trip
                                        </button>
                                    </form>
                                </div>

                                <div className="rounded-lg border bg-white p-5 shadow-sm">
                                    <h3 className="text-sm font-semibold text-gray-900">Record Fuel (Auto-Audit km/L)</h3>
                                    <form
                                        onSubmit={(e) => {
                                            e.preventDefault();
                                            fuelForm.post(route('ops.fuel.store'), {
                                                preserveScroll: true,
                                                onSuccess: () => {
                                                    fuelForm.reset('station_name', 'liters', 'total_cost');
                                                    fuelForm.setData('receipt_number', `FUEL-${Date.now().toString().slice(-6)}`);
                                                },
                                            });
                                        }}
                                        className="mt-3 space-y-2.5"
                                    >
                                        <select
                                            value={fuelForm.data.vehicle_id}
                                            onChange={(e) => fuelForm.setData('vehicle_id', e.target.value)}
                                            className="block w-full rounded-md border-gray-300 text-sm"
                                        >
                                            {vehicles.map((v) => (
                                                <option key={v.id} value={v.id}>{v.registration_number} - {v.make_model}</option>
                                            ))}
                                        </select>
                                        <select
                                            value={fuelForm.data.charged_entity_id}
                                            onChange={(e) => fuelForm.setData('charged_entity_id', e.target.value)}
                                            className="block w-full rounded-md border-gray-300 text-sm"
                                        >
                                            {entities.map((ent) => (
                                                <option key={ent.id} value={ent.id}>Charge Expense To: {ent.code}</option>
                                            ))}
                                        </select>
                                        <div className="grid grid-cols-2 gap-2">
                                            <input
                                                type="text"
                                                placeholder="Station (Total/Rubis)"
                                                value={fuelForm.data.station_name}
                                                onChange={(e) => fuelForm.setData('station_name', e.target.value)}
                                                className="rounded-md border-gray-300 text-sm"
                                            />
                                            <input
                                                type="number"
                                                placeholder="Odometer (km)"
                                                value={fuelForm.data.odometer_km}
                                                onChange={(e) => fuelForm.setData('odometer_km', e.target.value)}
                                                className="rounded-md border-gray-300 text-sm"
                                            />
                                        </div>
                                        <div className="grid grid-cols-2 gap-2">
                                            <input
                                                type="number"
                                                step="0.01"
                                                placeholder="Liters"
                                                value={fuelForm.data.liters}
                                                onChange={(e) => fuelForm.setData('liters', e.target.value)}
                                                className="rounded-md border-gray-300 text-sm"
                                            />
                                            <input
                                                type="number"
                                                step="0.01"
                                                placeholder="Total Cost (KES)"
                                                value={fuelForm.data.total_cost}
                                                onChange={(e) => fuelForm.setData('total_cost', e.target.value)}
                                                className="rounded-md border-gray-300 text-sm"
                                            />
                                        </div>
                                        <button className="w-full rounded-md bg-emerald-600 px-3 py-2 text-xs font-semibold text-white">
                                            Post Fuel & Charge GL
                                        </button>
                                    </form>
                                </div>
                            </div>

                            {/* Fuel Audit & Active Trips Table */}
                            <div className="grid grid-cols-1 gap-6 lg:grid-cols-2">
                                <div className="overflow-hidden rounded-lg border bg-white shadow-sm">
                                    <div className="border-b px-5 py-3 font-semibold text-gray-900">Trip Logbook</div>
                                    <table className="min-w-full divide-y divide-gray-200 text-xs">
                                        <thead className="bg-gray-50">
                                            <tr>
                                                <th className="px-4 py-2 text-left">Trip / Vehicle</th>
                                                <th className="px-4 py-2 text-left">Driver / Entity</th>
                                                <th className="px-4 py-2 text-right">Action</th>
                                            </tr>
                                        </thead>
                                        <tbody className="divide-y">
                                            {trips.map((t) => (
                                                <tr key={t.id}>
                                                    <td className="px-4 py-2.5">
                                                        <div className="font-bold">{t.trip_number} ({t.vehicle?.registration_number})</div>
                                                        <div className="text-gray-500">{t.destination} • Start: {t.odometer_start_km} km</div>
                                                    </td>
                                                    <td className="px-4 py-2.5">
                                                        <div>{t.driver_name}</div>
                                                        <span className="rounded bg-gray-100 px-1.5 py-0.5 font-semibold">{t.utilizing_entity?.code}</span>
                                                    </td>
                                                    <td className="px-4 py-2.5 text-right">
                                                        {t.status === 'in_progress' ? (
                                                            <button
                                                                type="button"
                                                                onClick={() => {
                                                                    const endKm = prompt(`Enter return odometer reading (must exceed ${t.odometer_start_km} km):`);
                                                                    if (endKm) {
                                                                        router.patch(route('ops.trips.complete', t.id), { odometer_end_km: endKm }, { preserveScroll: true });
                                                                    }
                                                                }}
                                                                className="rounded bg-indigo-600 px-2.5 py-1 font-semibold text-white"
                                                            >
                                                                Close Trip
                                                            </button>
                                                        ) : (
                                                            <span className="text-emerald-700 font-semibold">Done ({t.odometer_end_km} km)</span>
                                                        )}
                                                    </td>
                                                </tr>
                                            ))}
                                        </tbody>
                                    </table>
                                </div>

                                <div className="overflow-hidden rounded-lg border bg-white shadow-sm">
                                    <div className="border-b px-5 py-3 font-semibold text-gray-900">Fuel Efficiency & Audit Flags</div>
                                    <table className="min-w-full divide-y divide-gray-200 text-xs">
                                        <thead className="bg-gray-50">
                                            <tr>
                                                <th className="px-4 py-2 text-left">Receipt / Vehicle</th>
                                                <th className="px-4 py-2 text-left">Efficiency</th>
                                                <th className="px-4 py-2 text-right">Cost</th>
                                            </tr>
                                        </thead>
                                        <tbody className="divide-y">
                                            {fuelLogs.map((f) => (
                                                <tr key={f.id} className={f.audit_flagged ? 'bg-rose-50' : ''}>
                                                    <td className="px-4 py-2.5">
                                                        <div className="font-bold">{f.vehicle?.registration_number} ({f.charged_entity?.code})</div>
                                                        <div className="text-gray-500">{f.liters}L @ {f.station_name}</div>
                                                    </td>
                                                    <td className="px-4 py-2.5">
                                                        {f.computed_km_per_liter ? `${f.computed_km_per_liter} km/L` : 'Baseline'}
                                                        {f.audit_flagged && (
                                                            <span className="ml-1 rounded bg-rose-600 px-1.5 py-0.5 text-[10px] font-bold text-white">
                                                                AUDIT FLAG
                                                            </span>
                                                        )}
                                                    </td>
                                                    <td className="px-4 py-2.5 text-right font-mono font-semibold">{formatKES(f.total_cost)}</td>
                                                </tr>
                                            ))}
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </>
                    ) : (
                        /* PROCUREMENT TAB */
                        <div className="space-y-6">
                            <div className="grid grid-cols-1 gap-6 lg:grid-cols-2">
                                <div className="rounded-lg border bg-white p-6 shadow-sm">
                                    <h3 className="text-base font-semibold text-gray-900">Onboard Vetted Supplier</h3>
                                    <form
                                        onSubmit={(e) => {
                                            e.preventDefault();
                                            supplierForm.post(route('ops.suppliers.store'), {
                                                preserveScroll: true,
                                                onSuccess: () => supplierForm.reset('name', 'kra_pin', 'phone'),
                                            });
                                        }}
                                        className="mt-4 space-y-3"
                                    >
                                        <input
                                            type="text"
                                            placeholder="Supplier Business Name"
                                            value={supplierForm.data.name}
                                            onChange={(e) => supplierForm.setData('name', e.target.value)}
                                            className="block w-full rounded-md border-gray-300 text-sm"
                                        />
                                        <div className="grid grid-cols-2 gap-2">
                                            <input
                                                type="text"
                                                placeholder="KRA PIN"
                                                value={supplierForm.data.kra_pin}
                                                onChange={(e) => supplierForm.setData('kra_pin', e.target.value)}
                                                className="rounded-md border-gray-300 text-sm"
                                            />
                                            <input
                                                type="text"
                                                placeholder="Category (e.g. Fuel, Catering)"
                                                value={supplierForm.data.category}
                                                onChange={(e) => supplierForm.setData('category', e.target.value)}
                                                className="rounded-md border-gray-300 text-sm"
                                            />
                                        </div>
                                        <button className="w-full rounded-md bg-gray-900 px-4 py-2 text-sm font-semibold text-white">
                                            Register Supplier
                                        </button>
                                    </form>
                                </div>

                                <div className="rounded-lg border bg-white p-6 shadow-sm">
                                    <h3 className="text-base font-semibold text-gray-900">Raise Purchase Requisition</h3>
                                    <form
                                        onSubmit={(e) => {
                                            e.preventDefault();
                                            prForm.post(route('ops.requisitions.store'), {
                                                preserveScroll: true,
                                                onSuccess: () => prForm.reset('item_summary', 'estimated_amount'),
                                            });
                                        }}
                                        className="mt-4 space-y-3"
                                    >
                                        <div className="grid grid-cols-2 gap-2">
                                            <select
                                                value={prForm.data.entity_id}
                                                onChange={(e) => prForm.setData('entity_id', e.target.value)}
                                                className="rounded-md border-gray-300 text-sm"
                                            >
                                                {entities.map((ent) => (
                                                    <option key={ent.id} value={ent.id}>{ent.code} - {ent.name}</option>
                                                ))}
                                            </select>
                                            <select
                                                value={prForm.data.supplier_id}
                                                onChange={(e) => prForm.setData('supplier_id', e.target.value)}
                                                className="rounded-md border-gray-300 text-sm"
                                            >
                                                <option value="">-- Select Supplier --</option>
                                                {suppliers.map((s) => (
                                                    <option key={s.id} value={s.id}>{s.name}</option>
                                                ))}
                                            </select>
                                        </div>
                                        <input
                                            type="text"
                                            placeholder="Item / Service Description"
                                            value={prForm.data.item_summary}
                                            onChange={(e) => prForm.setData('item_summary', e.target.value)}
                                            className="block w-full rounded-md border-gray-300 text-sm"
                                        />
                                        <div className="grid grid-cols-2 gap-2">
                                            <input
                                                type="number"
                                                step="0.01"
                                                placeholder="Amount (KES)"
                                                value={prForm.data.estimated_amount}
                                                onChange={(e) => prForm.setData('estimated_amount', e.target.value)}
                                                className="rounded-md border-gray-300 text-sm"
                                            />
                                            <input
                                                type="date"
                                                value={prForm.data.needed_by_date}
                                                onChange={(e) => prForm.setData('needed_by_date', e.target.value)}
                                                className="rounded-md border-gray-300 text-sm"
                                            />
                                        </div>
                                        <button className="w-full rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white">
                                            Submit Requisition
                                        </button>
                                    </form>
                                </div>
                            </div>

                            <div className="overflow-hidden rounded-lg border bg-white shadow-sm">
                                <div className="border-b px-6 py-4 font-semibold text-gray-900">Purchase Requisitions & 3-Way Match</div>
                                <table className="min-w-full divide-y divide-gray-200 text-sm">
                                    <thead className="bg-gray-50">
                                        <tr>
                                            <th className="px-6 py-3 text-left font-medium text-gray-500">PR # / Entity</th>
                                            <th className="px-6 py-3 text-left font-medium text-gray-500">Supplier & Item</th>
                                            <th className="px-6 py-3 text-right font-medium text-gray-500">Amount</th>
                                            <th className="px-6 py-3 text-right font-medium text-gray-500">Workflow Action</th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y">
                                        {requisitions.map((pr) => (
                                            <tr key={pr.id}>
                                                <td className="px-6 py-3">
                                                    <div className="font-bold">{pr.requisition_number}</div>
                                                    <span className="rounded bg-gray-100 px-2 py-0.5 text-xs font-semibold">{pr.entity?.code}</span>
                                                </td>
                                                <td className="px-6 py-3">
                                                    <div className="font-medium">{pr.supplier?.name}</div>
                                                    <div className="text-xs text-gray-500">{pr.item_summary}</div>
                                                </td>
                                                <td className="px-6 py-3 text-right font-mono font-semibold">{formatKES(pr.estimated_amount)}</td>
                                                <td className="px-6 py-3 text-right">
                                                    {pr.status === 'pending_approval' && isGroupAdmin && (
                                                        <button
                                                            onClick={() => router.post(route('ops.requisitions.approve', pr.id), {}, { preserveScroll: true })}
                                                            className="rounded bg-amber-600 px-3 py-1 text-xs font-semibold text-white"
                                                        >
                                                            Approve LPO
                                                        </button>
                                                    )}
                                                    {pr.status === 'approved_lpo' && (
                                                        <button
                                                            onClick={() => router.post(route('ops.requisitions.receive', pr.id), {}, { preserveScroll: true })}
                                                            className="rounded bg-emerald-600 px-3 py-1 text-xs font-semibold text-white"
                                                        >
                                                            Receive GRN & Post GL
                                                        </button>
                                                    )}
                                                    {pr.status === 'received_posted' && (
                                                        <span className="text-xs font-semibold text-emerald-700">Posted to AP (2100)</span>
                                                    )}
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    )}

                    {/* Immutable Fleet & Procurement Audit Trail */}
                    <div className="rounded-lg border border-amber-200 bg-amber-50/40 p-5 shadow-sm">
                        <h3 className="text-sm font-bold uppercase tracking-wider text-amber-900">
                            Fleet & Procurement Audit Trail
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

