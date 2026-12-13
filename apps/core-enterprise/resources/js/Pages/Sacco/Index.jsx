import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, router, useForm } from '@inertiajs/react';

const formatKES = (val) =>
    new Intl.NumberFormat('en-KE', { style: 'currency', currency: 'KES' }).format(val || 0);

export default function SaccoIndex({
    summary,
    members,
    products,
    loans,
    permissions,
    auditTrail,
}) {
    const memberForm = useForm({
        first_name: '',
        last_name: '',
        national_id: '',
        phone: '',
        source_entity_code: 'CHURCH',
    });

    const contribForm = useForm({
        sacco_member_id: members[0]?.id || '',
        reference_number: `SACCO-${Date.now().toString().slice(-6)}`,
        type: 'deposit',
        payment_method: 'mpesa',
        amount: '',
        transaction_date: new Date().toISOString().split('T')[0],
    });

    const loanForm = useForm({
        sacco_member_id: members[0]?.id || '',
        loan_product_id: products[0]?.id || '',
        principal_amount: '',
        term_months: 12,
    });

    const activeLoans = loans.filter((l) => l.status === 'disbursed');
    const repayForm = useForm({
        loan_id: activeLoans[0]?.id || '',
        reference_number: `REPAY-${Date.now().toString().slice(-6)}`,
        payment_method: 'mpesa',
        amount: '',
        transaction_date: new Date().toISOString().split('T')[0],
    });

    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold text-gray-800">
                    Group SACCO Society (`sacco_db`)
                </h2>
            }
        >
            <Head title="Group SACCO Society" />

            <div className="py-8">
                <div className="mx-auto max-w-7xl space-y-8 sm:px-6 lg:px-8">
                    {/* KPI Summary Cards */}
                    <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                        <div className="rounded-lg border bg-white p-5 shadow-sm">
                            <p className="text-xs font-semibold uppercase text-gray-400">Active Members</p>
                            <p className="mt-2 text-2xl font-bold text-gray-900">{summary.total_members}</p>
                        </div>
                        <div className="rounded-lg border bg-white p-5 shadow-sm">
                            <p className="text-xs font-semibold uppercase text-gray-400">Share Capital Pool</p>
                            <p className="mt-2 text-xl font-bold text-indigo-700">{formatKES(summary.total_shares)}</p>
                        </div>
                        <div className="rounded-lg border bg-white p-5 shadow-sm">
                            <p className="text-xs font-semibold uppercase text-gray-400">Member Deposits</p>
                            <p className="mt-2 text-xl font-bold text-emerald-700">{formatKES(summary.total_deposits)}</p>
                        </div>
                        <div className="rounded-lg border bg-white p-5 shadow-sm">
                            <p className="text-xs font-semibold uppercase text-gray-400">Disbursed Loan Book</p>
                            <p className="mt-2 text-xl font-bold text-amber-700">{formatKES(summary.active_loan_book)}</p>
                        </div>
                    </div>

                    {/* Role-Based Operations */}
                    <div className="grid grid-cols-1 gap-6 lg:grid-cols-4">
                        {permissions?.can_manage_members && (
                            <div className="rounded-lg border bg-white p-5 shadow-sm">
                                <h3 className="text-sm font-semibold text-gray-900">Register SACCO Member</h3>
                                <form
                                    onSubmit={(e) => {
                                        e.preventDefault();
                                        memberForm.post(route('sacco.members.store'), {
                                            preserveScroll: true,
                                            onSuccess: () => memberForm.reset('first_name', 'last_name', 'national_id', 'phone'),
                                        });
                                    }}
                                    className="mt-3 space-y-2.5"
                                >
                                    <input
                                        type="text"
                                        placeholder="First Name"
                                        value={memberForm.data.first_name}
                                        onChange={(e) => memberForm.setData('first_name', e.target.value)}
                                        className="block w-full rounded-md border-gray-300 text-sm"
                                    />
                                    <input
                                        type="text"
                                        placeholder="Last Name"
                                        value={memberForm.data.last_name}
                                        onChange={(e) => memberForm.setData('last_name', e.target.value)}
                                        className="block w-full rounded-md border-gray-300 text-sm"
                                    />
                                    <input
                                        type="text"
                                        placeholder="National ID"
                                        value={memberForm.data.national_id}
                                        onChange={(e) => memberForm.setData('national_id', e.target.value)}
                                        className="block w-full rounded-md border-gray-300 text-sm"
                                    />
                                    <input
                                        type="text"
                                        placeholder="Phone (2547...)"
                                        value={memberForm.data.phone}
                                        onChange={(e) => memberForm.setData('phone', e.target.value)}
                                        className="block w-full rounded-md border-gray-300 text-sm"
                                    />
                                    <button className="w-full rounded-md bg-indigo-600 px-3 py-2 text-xs font-semibold text-white">
                                        Onboard Member
                                    </button>
                                </form>
                            </div>
                        )}

                        {permissions?.can_record_payments && (
                            <div className="rounded-lg border bg-white p-5 shadow-sm">
                                <h3 className="text-sm font-semibold text-gray-900">Record Deposit / Shares</h3>
                                <form
                                    onSubmit={(e) => {
                                        e.preventDefault();
                                        contribForm.post(route('sacco.contributions.store'), {
                                            preserveScroll: true,
                                            onSuccess: () => {
                                                contribForm.reset('amount');
                                                contribForm.setData('reference_number', `SACCO-${Date.now().toString().slice(-6)}`);
                                            },
                                        });
                                    }}
                                    className="mt-3 space-y-2.5"
                                >
                                    <select
                                        value={contribForm.data.sacco_member_id}
                                        onChange={(e) => contribForm.setData('sacco_member_id', e.target.value)}
                                        className="block w-full rounded-md border-gray-300 text-sm"
                                    >
                                        {members.map((m) => (
                                            <option key={m.id} value={m.id}>
                                                {m.member_number} - {m.first_name} {m.last_name}
                                            </option>
                                        ))}
                                    </select>
                                    <select
                                        value={contribForm.data.type}
                                        onChange={(e) => contribForm.setData('type', e.target.value)}
                                        className="block w-full rounded-md border-gray-300 text-sm"
                                    >
                                        <option value="deposit">Monthly Deposit</option>
                                        <option value="share_capital">Share Capital</option>
                                    </select>
                                    <input
                                        type="text"
                                        placeholder="M-Pesa / Ref"
                                        value={contribForm.data.reference_number}
                                        onChange={(e) => contribForm.setData('reference_number', e.target.value)}
                                        className="block w-full rounded-md border-gray-300 text-sm"
                                    />
                                    <input
                                        type="number"
                                        step="0.01"
                                        placeholder="Amount (KES)"
                                        value={contribForm.data.amount}
                                        onChange={(e) => contribForm.setData('amount', e.target.value)}
                                        className="block w-full rounded-md border-gray-300 text-sm"
                                    />
                                    <button className="w-full rounded-md bg-emerald-600 px-3 py-2 text-xs font-semibold text-white">
                                        Post Contribution
                                    </button>
                                </form>
                            </div>
                        )}

                        {permissions?.can_manage_members && (
                            <div className="rounded-lg border bg-white p-5 shadow-sm">
                                <h3 className="text-sm font-semibold text-gray-900">Apply for Member Loan</h3>
                                <form
                                    onSubmit={(e) => {
                                        e.preventDefault();
                                        loanForm.post(route('sacco.loans.store'), {
                                            preserveScroll: true,
                                            onSuccess: () => loanForm.reset('principal_amount'),
                                        });
                                    }}
                                    className="mt-3 space-y-2.5"
                                >
                                    <select
                                        value={loanForm.data.sacco_member_id}
                                        onChange={(e) => loanForm.setData('sacco_member_id', e.target.value)}
                                        className="block w-full rounded-md border-gray-300 text-sm"
                                    >
                                        {members.map((m) => (
                                            <option key={m.id} value={m.id}>
                                                {m.member_number} - {m.first_name} (Dep: {formatKES(m.deposits_balance)})
                                            </option>
                                        ))}
                                    </select>
                                    <select
                                        value={loanForm.data.loan_product_id}
                                        onChange={(e) => loanForm.setData('loan_product_id', e.target.value)}
                                        className="block w-full rounded-md border-gray-300 text-sm"
                                    >
                                        {products.map((p) => (
                                            <option key={p.id} value={p.id}>
                                                {p.name} ({p.annual_interest_rate}% p.a.)
                                            </option>
                                        ))}
                                    </select>
                                    {loanForm.errors.principal_amount && (
                                        <p className="text-xs text-red-600">{loanForm.errors.principal_amount}</p>
                                    )}
                                    <input
                                        type="number"
                                        placeholder="Principal (KES)"
                                        value={loanForm.data.principal_amount}
                                        onChange={(e) => loanForm.setData('principal_amount', e.target.value)}
                                        className="block w-full rounded-md border-gray-300 text-sm"
                                    />
                                    <input
                                        type="number"
                                        placeholder="Term (Months)"
                                        value={loanForm.data.term_months}
                                        onChange={(e) => loanForm.setData('term_months', e.target.value)}
                                        className="block w-full rounded-md border-gray-300 text-sm"
                                    />
                                    <button className="w-full rounded-md bg-amber-600 px-3 py-2 text-xs font-semibold text-white">
                                        Submit Application
                                    </button>
                                </form>
                            </div>
                        )}

                        {permissions?.can_record_payments && (
                            <div className="rounded-lg border bg-white p-5 shadow-sm">
                                <h3 className="text-sm font-semibold text-gray-900">Record Loan Repayment</h3>
                                <form
                                    onSubmit={(e) => {
                                        e.preventDefault();
                                        repayForm.post(route('sacco.repayments.store'), {
                                            preserveScroll: true,
                                            onSuccess: () => {
                                                repayForm.reset('amount');
                                                repayForm.setData('reference_number', `REPAY-${Date.now().toString().slice(-6)}`);
                                            },
                                        });
                                    }}
                                    className="mt-3 space-y-2.5"
                                >
                                    <select
                                        value={repayForm.data.loan_id}
                                        onChange={(e) => repayForm.setData('loan_id', e.target.value)}
                                        className="block w-full rounded-md border-gray-300 text-sm"
                                    >
                                        <option value="">-- Active Disbursed Loan --</option>
                                        {activeLoans.map((l) => (
                                            <option key={l.id} value={l.id}>
                                                {l.loan_number} - {l.member?.first_name} (Bal: {formatKES(l.principal_balance)})
                                            </option>
                                        ))}
                                    </select>
                                    <input
                                        type="text"
                                        placeholder="M-Pesa / Receipt Ref"
                                        value={repayForm.data.reference_number}
                                        onChange={(e) => repayForm.setData('reference_number', e.target.value)}
                                        className="block w-full rounded-md border-gray-300 text-sm"
                                    />
                                    <input
                                        type="number"
                                        step="0.01"
                                        placeholder="Repayment (KES)"
                                        value={repayForm.data.amount}
                                        onChange={(e) => repayForm.setData('amount', e.target.value)}
                                        className="block w-full rounded-md border-gray-300 text-sm"
                                    />
                                    <button className="w-full rounded-md bg-teal-600 px-3 py-2 text-xs font-semibold text-white">
                                        Post Repayment
                                    </button>
                                </form>
                            </div>
                        )}
                    </div>

                    {/* Loan Book & Audit Trail */}
                    <div className="grid grid-cols-1 gap-6 lg:grid-cols-3">
                        <div className="overflow-hidden rounded-lg border bg-white shadow-sm lg:col-span-2">
                            <div className="border-b px-6 py-4">
                                <h3 className="text-base font-semibold text-gray-900">Member Loans & Approvals</h3>
                            </div>
                            <table className="min-w-full divide-y divide-gray-200 text-sm">
                                <thead className="bg-gray-50">
                                    <tr>
                                        <th className="px-4 py-3 text-left font-medium text-gray-500">Loan #</th>
                                        <th className="px-4 py-3 text-left font-medium text-gray-500">Member / Product</th>
                                        <th className="px-4 py-3 text-right font-medium text-gray-500">Principal / Bal</th>
                                        <th className="px-4 py-3 text-right font-medium text-gray-500">Action</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-gray-200">
                                    {loans.map((l) => (
                                        <tr key={l.id}>
                                            <td className="px-4 py-3 font-medium">{l.loan_number}</td>
                                            <td className="px-4 py-3">
                                                <div>{l.member?.first_name} {l.member?.last_name}</div>
                                                <div className="text-xs text-gray-500">{l.product?.name} ({l.term_months}m)</div>
                                            </td>
                                            <td className="px-4 py-3 text-right font-mono text-xs">
                                                <div className="font-semibold">{formatKES(l.principal_balance)}</div>
                                                <div className="text-gray-400">of {formatKES(l.principal_amount)}</div>
                                            </td>
                                            <td className="px-4 py-3 text-right">
                                                {l.status === 'pending_approval' && permissions?.can_approve_loans ? (
                                                    <button
                                                        type="button"
                                                        onClick={() => router.post(route('sacco.loans.disburse', l.id), {}, { preserveScroll: true })}
                                                        className="rounded bg-emerald-600 px-3 py-1 text-xs font-semibold text-white"
                                                    >
                                                        Approve & Disburse
                                                    </button>
                                                ) : (
                                                    <span className="capitalize text-xs font-semibold text-gray-600">
                                                        {l.status.replace('_', ' ')}
                                                    </span>
                                                )}
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>

                        <div className="rounded-lg border border-amber-200 bg-amber-50/40 p-5 shadow-sm">
                            <h3 className="text-sm font-bold uppercase tracking-wider text-amber-900">
                                Internal Audit Trail (`SACCO`)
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
