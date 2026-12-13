import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, useForm } from '@inertiajs/react';

const formatKES = (value) =>
    new Intl.NumberFormat('en-KE', { style: 'currency', currency: 'KES' }).format(value || 0);

export default function Dashboard({ entities, accounts, recentEntries }) {
    const { data, setData, post, processing, errors, reset } = useForm({
        entity_code: entities[0]?.code || 'SACCO',
        reference_number: `JV-${Date.now().toString().slice(-6)}`,
        description: '',
        entry_date: new Date().toISOString().split('T')[0],
        debit_account_code: '1000',
        credit_account_code: '4000',
        amount: '',
    });

    const totalVolume = entities.reduce((sum, e) => sum + e.total_debits, 0);

    const handleSubmit = (e) => {
        e.preventDefault();
        post(route('journal-entries.store'), {
            preserveScroll: true,
            onSuccess: () => {
                reset('description', 'amount');
                setData('reference_number', `JV-${Date.now().toString().slice(-6)}`);
            },
        });
    };

    return (
        <AuthenticatedLayout
            header={
                <div className="flex items-center justify-between">
                    <h2 className="text-xl font-semibold leading-tight text-gray-800">
                        Group Consolidated General Ledger
                    </h2>
                    <span className="rounded-full bg-emerald-100 px-3 py-1 text-sm font-medium text-emerald-800">
                        Total Posted Volume: {formatKES(totalVolume)}
                    </span>
                </div>
            }
        >
            <Head title="Enterprise Ledger Dashboard" />

            <div className="py-8">
                <div className="mx-auto max-w-7xl space-y-8 sm:px-6 lg:px-8">
                    {/* 7-Entity Summary Grid */}
                    <div>
                        <h3 className="mb-3 text-sm font-semibold uppercase tracking-wider text-gray-500">
                            Entity Activity Overview (7 Domains)
                        </h3>
                        <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                            {entities.map((entity) => (
                                <div
                                    key={entity.id}
                                    className="rounded-lg border border-gray-200 bg-white p-5 shadow-sm"
                                >
                                    <div className="flex items-center justify-between">
                                        <span className="rounded bg-indigo-50 px-2 py-0.5 text-xs font-bold text-indigo-700">
                                            {entity.code}
                                        </span>
                                        <span className="text-xs text-gray-400">
                                            {entity.entry_count} {entity.entry_count === 1 ? 'entry' : 'entries'}
                                        </span>
                                    </div>
                                    <p className="mt-2 truncate text-sm font-medium text-gray-900">
                                        {entity.name}
                                    </p>
                                    <p className="mt-3 text-lg font-bold text-gray-800">
                                        {formatKES(entity.total_debits)}
                                    </p>
                                    <p className="text-xs text-gray-500">Posted Debits = Credits</p>
                                </div>
                            ))}
                        </div>
                    </div>

                    {/* Quick Double-Entry Posting Form */}
                    <div className="rounded-lg border border-gray-200 bg-white p-6 shadow-sm">
                        <h3 className="text-base font-semibold text-gray-900">
                            Post Balanced Journal Entry
                        </h3>
                        <form onSubmit={handleSubmit} className="mt-4 grid grid-cols-1 gap-4 md:grid-cols-6">
                            <div>
                                <label className="block text-xs font-medium text-gray-700">Entity</label>
                                <select
                                    value={data.entity_code}
                                    onChange={(e) => setData('entity_code', e.target.value)}
                                    className="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm"
                                >
                                    {entities.map((ent) => (
                                        <option key={ent.code} value={ent.code}>
                                            {ent.code} - {ent.name}
                                        </option>
                                    ))}
                                </select>
                            </div>

                            <div>
                                <label className="block text-xs font-medium text-gray-700">Reference</label>
                                <input
                                    type="text"
                                    value={data.reference_number}
                                    onChange={(e) => setData('reference_number', e.target.value)}
                                    className="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm"
                                />
                                {errors.reference_number && (
                                    <p className="mt-1 text-xs text-red-600">{errors.reference_number}</p>
                                )}
                            </div>

                            <div>
                                <label className="block text-xs font-medium text-gray-700">Debit Account</label>
                                <select
                                    value={data.debit_account_code}
                                    onChange={(e) => setData('debit_account_code', e.target.value)}
                                    className="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm"
                                >
                                    {accounts.map((acc) => (
                                        <option key={acc.account_code} value={acc.account_code}>
                                            {acc.account_code} - {acc.name}
                                        </option>
                                    ))}
                                </select>
                            </div>

                            <div>
                                <label className="block text-xs font-medium text-gray-700">Credit Account</label>
                                <select
                                    value={data.credit_account_code}
                                    onChange={(e) => setData('credit_account_code', e.target.value)}
                                    className="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm"
                                >
                                    {accounts.map((acc) => (
                                        <option key={acc.account_code} value={acc.account_code}>
                                            {acc.account_code} - {acc.name}
                                        </option>
                                    ))}
                                </select>
                                {errors.credit_account_code && (
                                    <p className="mt-1 text-xs text-red-600">{errors.credit_account_code}</p>
                                )}
                            </div>

                            <div>
                                <label className="block text-xs font-medium text-gray-700">Amount (KES)</label>
                                <input
                                    type="number"
                                    step="0.01"
                                    placeholder="50000.00"
                                    value={data.amount}
                                    onChange={(e) => setData('amount', e.target.value)}
                                    className="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm"
                                />
                                {errors.amount && <p className="mt-1 text-xs text-red-600">{errors.amount}</p>}
                            </div>

                            <div>
                                <label className="block text-xs font-medium text-gray-700">Date</label>
                                <input
                                    type="date"
                                    value={data.entry_date}
                                    onChange={(e) => setData('entry_date', e.target.value)}
                                    className="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm"
                                />
                            </div>

                            <div className="md:col-span-5">
                                <label className="block text-xs font-medium text-gray-700">Description / Narration</label>
                                <input
                                    type="text"
                                    placeholder="e.g., Prayer Mountain Weekend Retreat Accommodation Fees"
                                    value={data.description}
                                    onChange={(e) => setData('description', e.target.value)}
                                    className="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm"
                                />
                                {errors.description && (
                                    <p className="mt-1 text-xs text-red-600">{errors.description}</p>
                                )}
                            </div>

                            <div className="flex items-end">
                                <button
                                    type="submit"
                                    disabled={processing}
                                    className="w-full rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500 disabled:opacity-50"
                                >
                                    {processing ? 'Posting...' : 'Post Entry'}
                                </button>
                            </div>
                        </form>
                    </div>

                    {/* Recent Journal Entries Table */}
                    <div className="overflow-hidden rounded-lg border border-gray-200 bg-white shadow-sm">
                        <div className="border-b border-gray-200 px-6 py-4">
                            <h3 className="text-base font-semibold text-gray-900">
                                Recent General Ledger Entries
                            </h3>
                        </div>
                        <div className="overflow-x-auto">
                            <table className="min-w-full divide-y divide-gray-200 text-sm">
                                <thead className="bg-gray-50">
                                    <tr>
                                        <th className="px-6 py-3 text-left font-medium text-gray-500">Date / Ref</th>
                                        <th className="px-6 py-3 text-left font-medium text-gray-500">Entity</th>
                                        <th className="px-6 py-3 text-left font-medium text-gray-500">Description</th>
                                        <th className="px-6 py-3 text-left font-medium text-gray-500">Journal Lines</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-gray-200 bg-white">
                                    {recentEntries.map((entry) => (
                                        <tr key={entry.id}>
                                            <td className="whitespace-nowrap px-6 py-4">
                                                <div className="font-medium text-gray-900">{entry.reference_number}</div>
                                                <div className="text-xs text-gray-500">{entry.entry_date?.slice(0, 10)}</div>
                                            </td>
                                            <td className="whitespace-nowrap px-6 py-4">
                                                <span className="rounded bg-gray-100 px-2 py-1 text-xs font-semibold text-gray-800">
                                                    {entry.entity?.code}
                                                </span>
                                            </td>
                                            <td className="px-6 py-4 text-gray-700">
                                                <div>{entry.description}</div>
                                                <div className="text-xs text-gray-400">Source: {entry.source_module}</div>
                                            </td>
                                            <td className="px-6 py-4">
                                                <div className="space-y-1 text-xs">
                                                    {entry.lines?.map((line) => (
                                                        <div key={line.id} className="flex justify-between gap-4">
                                                            <span className="text-gray-600">
                                                                {line.account?.account_code} {line.account?.name}
                                                            </span>
                                                            <span className="font-mono font-medium">
                                                                {Number(line.debit) > 0
                                                                    ? `DR ${formatKES(line.debit)}`
                                                                    : `CR ${formatKES(line.credit)}`}
                                                            </span>
                                                        </div>
                                                    ))}
                                                </div>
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
