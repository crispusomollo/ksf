import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, router, useForm } from '@inertiajs/react';

const formatKES = (val) =>
    new Intl.NumberFormat('en-KE', { style: 'currency', currency: 'KES' }).format(val || 0);

export default function HrPayroll({
    entities,
    users,
    employees,
    payrollRuns,
    isGroupAdmin,
    auditTrail,
}) {
    const empForm = useForm({
        primary_entity_id: entities[0]?.id || '',
        user_id: '',
        first_name: '',
        last_name: '',
        phone: '',
        job_title: '',
        basic_salary: '',
    });

    const runForm = useForm({
        period_month: new Date().toISOString().slice(0, 7),
        pay_date: new Date().toISOString().split('T')[0],
    });

    const latestRun = payrollRuns[0] || null;

    return (
        <AuthenticatedLayout
            header={
                <div>
                    <h2 className="text-xl font-semibold text-gray-800">
                        Group HR Staff Registry & Kenya Statutory Payroll
                    </h2>
                    <p className="text-xs text-gray-500">
                        Computes NSSF, SHIF (2.75%), Affordable Housing Levy (1.5%), and KRA PAYE, posting salaries per entity to Core GL.
                    </p>
                </div>
            }
        >
            <Head title="HR & Monthly Payroll" />

            <div className="py-8">
                <div className="mx-auto max-w-7xl space-y-8 sm:px-6 lg:px-8">
                    {/* Action Row: Onboard Staff & Generate Consolidated Payroll */}
                    <div className="grid grid-cols-1 gap-6 lg:grid-cols-3">
                        <div className="rounded-lg border bg-white p-6 shadow-sm lg:col-span-2">
                            <h3 className="text-base font-semibold text-gray-900">Onboard Employee to Primary Entity</h3>
                            <form
                                onSubmit={(e) => {
                                    e.preventDefault();
                                    empForm.post(route('hr.employees.store'), {
                                        preserveScroll: true,
                                        onSuccess: () => empForm.reset('first_name', 'last_name', 'phone', 'job_title', 'basic_salary'),
                                    });
                                }}
                                className="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-3"
                            >
                                <select
                                    value={empForm.data.primary_entity_id}
                                    onChange={(e) => empForm.setData('primary_entity_id', e.target.value)}
                                    className="rounded-md border-gray-300 text-sm"
                                >
                                    {entities.map((ent) => (
                                        <option key={ent.id} value={ent.id}>{ent.code} - {ent.name}</option>
                                    ))}
                                </select>
                                <input
                                    type="text"
                                    placeholder="First Name"
                                    value={empForm.data.first_name}
                                    onChange={(e) => empForm.setData('first_name', e.target.value)}
                                    className="rounded-md border-gray-300 text-sm"
                                />
                                <input
                                    type="text"
                                    placeholder="Last Name"
                                    value={empForm.data.last_name}
                                    onChange={(e) => empForm.setData('last_name', e.target.value)}
                                    className="rounded-md border-gray-300 text-sm"
                                />
                                <input
                                    type="text"
                                    placeholder="Job Title (e.g. Pastor, Teacher)"
                                    value={empForm.data.job_title}
                                    onChange={(e) => empForm.setData('job_title', e.target.value)}
                                    className="rounded-md border-gray-300 text-sm"
                                />
                                <input
                                    type="number"
                                    step="0.01"
                                    placeholder="Monthly Basic Salary (KES)"
                                    value={empForm.data.basic_salary}
                                    onChange={(e) => empForm.setData('basic_salary', e.target.value)}
                                    className="rounded-md border-gray-300 text-sm"
                                />
                                <select
                                    value={empForm.data.user_id}
                                    onChange={(e) => empForm.setData('user_id', e.target.value)}
                                    className="rounded-md border-gray-300 text-sm"
                                >
                                    <option value="">-- Link System Login (Optional) --</option>
                                    {users.map((u) => (
                                        <option key={u.id} value={u.id}>{u.name}</option>
                                    ))}
                                </select>
                                <button className="rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white sm:col-span-3">
                                    Add Employee to Payroll Master
                                </button>
                            </form>
                        </div>

                        {isGroupAdmin && (
                            <div className="rounded-lg border bg-white p-6 shadow-sm">
                                <h3 className="text-base font-semibold text-gray-900">Run Monthly Group Payroll</h3>
                                <p className="mt-1 text-xs text-gray-500">
                                    Calculates statutory deductions for all {employees.length} active staff across entities.
                                </p>
                                <form
                                    onSubmit={(e) => {
                                        e.preventDefault();
                                        runForm.post(route('hr.runs.store'), { preserveScroll: true });
                                    }}
                                    className="mt-4 space-y-3"
                                >
                                    <div>
                                        <label className="block text-xs font-medium text-gray-700">Payroll Month</label>
                                        <input
                                            type="month"
                                            value={runForm.data.period_month}
                                            onChange={(e) => runForm.setData('period_month', e.target.value)}
                                            className="mt-1 block w-full rounded-md border-gray-300 text-sm"
                                        />
                                        {runForm.errors.period_month && (
                                            <p className="mt-1 text-xs text-red-600">{runForm.errors.period_month}</p>
                                        )}
                                    </div>
                                    <div>
                                        <label className="block text-xs font-medium text-gray-700">Pay Date</label>
                                        <input
                                            type="date"
                                            value={runForm.data.pay_date}
                                            onChange={(e) => runForm.setData('pay_date', e.target.value)}
                                            className="mt-1 block w-full rounded-md border-gray-300 text-sm"
                                        />
                                    </div>
                                    <button
                                        disabled={runForm.processing}
                                        className="w-full rounded-md bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-500"
                                    >
                                        Generate Draft Payroll
                                    </button>
                                </form>
                            </div>
                        )}
                    </div>

                    {/* Payroll Runs History & Approval */}
                    <div className="overflow-hidden rounded-lg border bg-white shadow-sm">
                        <div className="border-b px-6 py-4 font-semibold text-gray-900">
                            Consolidated Payroll Runs
                        </div>
                        <table className="min-w-full divide-y divide-gray-200 text-sm">
                            <thead className="bg-gray-50">
                                <tr>
                                    <th className="px-6 py-3 text-left font-medium text-gray-500">Run / Period</th>
                                    <th className="px-6 py-3 text-right font-medium text-gray-500">Gross Pay</th>
                                    <th className="px-6 py-3 text-right font-medium text-gray-500">Statutory Deductions</th>
                                    <th className="px-6 py-3 text-right font-medium text-gray-500">Net Pay</th>
                                    <th className="px-6 py-3 text-right font-medium text-gray-500">Approval / GL</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y">
                                {payrollRuns.map((run) => (
                                    <tr key={run.id}>
                                        <td className="px-6 py-3">
                                            <div className="font-bold text-gray-900">{run.run_number}</div>
                                            <div className="text-xs text-gray-500">Pay Date: {run.pay_date?.slice(0, 10)} ({run.payslips?.length} staff)</div>
                                        </td>
                                        <td className="px-6 py-3 text-right font-mono">{formatKES(run.total_gross)}</td>
                                        <td className="px-6 py-3 text-right font-mono text-rose-700">{formatKES(run.total_deductions)}</td>
                                        <td className="px-6 py-3 text-right font-mono font-bold text-emerald-700">{formatKES(run.total_net_pay)}</td>
                                        <td className="px-6 py-3 text-right">
                                            {run.status === 'draft' && isGroupAdmin ? (
                                                <button
                                                    type="button"
                                                    onClick={() => router.post(route('hr.runs.approve', run.id), {}, { preserveScroll: true })}
                                                    className="rounded bg-indigo-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-indigo-500"
                                                >
                                                    Approve & Post to Core GL
                                                </button>
                                            ) : (
                                                <span className="rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-bold text-emerald-800">
                                                    POSTED TO GL
                                                </span>
                                            )}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>

                    {/* Payslip Statutory Breakdown for Latest Run */}
                    {latestRun && latestRun.payslips?.length > 0 && (
                        <div className="overflow-hidden rounded-lg border bg-white shadow-sm">
                            <div className="border-b px-6 py-4 font-semibold text-gray-900">
                                Itemized Statutory Payslips — {latestRun.run_number}
                            </div>
                            <div className="overflow-x-auto">
                                <table className="min-w-full divide-y divide-gray-200 text-xs">
                                    <thead className="bg-gray-50">
                                        <tr>
                                            <th className="px-4 py-3 text-left">Staff / Entity</th>
                                            <th className="px-4 py-3 text-right">Gross</th>
                                            <th className="px-4 py-3 text-right">NSSF</th>
                                            <th className="px-4 py-3 text-right">SHIF (2.75%)</th>
                                            <th className="px-4 py-3 text-right">Housing (1.5%)</th>
                                            <th className="px-4 py-3 text-right">PAYE</th>
                                            <th className="px-4 py-3 text-right font-bold">Net Pay</th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y font-mono">
                                        {latestRun.payslips.map((slip) => (
                                            <tr key={slip.id}>
                                                <td className="px-4 py-3 font-sans">
                                                    <div className="font-semibold">{slip.employee?.first_name} {slip.employee?.last_name}</div>
                                                    <div className="text-gray-500">{slip.entity?.code} • {slip.employee?.job_title}</div>
                                                </td>
                                                <td className="px-4 py-3 text-right">{formatKES(slip.gross_pay)}</td>
                                                <td className="px-4 py-3 text-right text-gray-600">{formatKES(slip.nssf_deduction)}</td>
                                                <td className="px-4 py-3 text-right text-gray-600">{formatKES(slip.shif_deduction)}</td>
                                                <td className="px-4 py-3 text-right text-gray-600">{formatKES(slip.housing_levy)}</td>
                                                <td className="px-4 py-3 text-right text-rose-700">{formatKES(slip.paye_tax)}</td>
                                                <td className="px-4 py-3 text-right font-bold text-emerald-700">{formatKES(slip.net_pay)}</td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    )}

                    {/* HR & Payroll Audit Trail */}
                    <div className="rounded-lg border border-amber-200 bg-amber-50/40 p-5 shadow-sm">
                        <h3 className="text-sm font-bold uppercase tracking-wider text-amber-900">
                            HR & Payroll Audit Trail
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

