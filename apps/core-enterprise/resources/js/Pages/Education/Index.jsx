import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, router, useForm } from '@inertiajs/react';

const formatKES = (val) =>
    new Intl.NumberFormat('en-KE', { style: 'currency', currency: 'KES' }).format(val || 0);

export default function EducationIndex({
    activeEntity,
    programs,
    students,
    payments,
    reconciliation,
    permissions,
    auditTrail,
}) {
    const isSchool = activeEntity.code === 'SCHOOL';

    const programForm = useForm({
        entity_code: activeEntity.code,
        code: '',
        name: '',
        term_fee_amount: '',
    });

    const studentForm = useForm({
        entity_code: activeEntity.code,
        program_id: programs[0]?.id || '',
        first_name: '',
        last_name: '',
        guardian_name: '',
        guardian_phone: '',
        term_label: isSchool ? 'Term 1 2026' : 'Semester 1 2026',
    });

    const paymentForm = useForm({
        entity_code: activeEntity.code,
        student_id: students[0]?.id || '',
        reference_number: `${isSchool ? 'SCH' : 'INST'}-${Date.now().toString().slice(-6)}`,
        payment_method: 'mpesa',
        amount: '',
        paid_date: new Date().toISOString().split('T')[0],
    });

    const switchCampus = (code) => {
        router.get(route('education.index'), { entity: code });
    };

    return (
        <AuthenticatedLayout
            header={
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div className="flex items-center gap-3">
                        <h2 className="text-xl font-semibold text-gray-800">
                            {activeEntity.name} (`{isSchool ? 'school_db' : 'institute_db'}`)
                        </h2>
                        <div className="flex rounded-md border bg-gray-100 p-0.5 text-xs">
                            <button
                                onClick={() => switchCampus('SCHOOL')}
                                className={`rounded px-3 py-1 font-semibold ${isSchool ? 'bg-indigo-600 text-white' : 'text-gray-700'}`}
                            >
                                Academy / School
                            </button>
                            <button
                                onClick={() => switchCampus('INSTITUTE')}
                                className={`rounded px-3 py-1 font-semibold ${!isSchool ? 'bg-indigo-600 text-white' : 'text-gray-700'}`}
                            >
                                Training Institute
                            </button>
                        </div>
                    </div>
                    <div className="flex items-center gap-2 text-xs">
                        <span className="rounded-full bg-blue-50 px-3 py-1 font-medium text-blue-800">
                            Campus DB: {formatKES(reconciliation.domain_total)}
                        </span>
                        <span className="rounded-full bg-emerald-50 px-3 py-1 font-medium text-emerald-800">
                            Core GL: {formatKES(reconciliation.core_gl_total)}
                        </span>
                    </div>
                </div>
            }
        >
            <Head title={activeEntity.name} />

            <div className="py-8">
                <div className="mx-auto max-w-7xl space-y-8 sm:px-6 lg:px-8">
                    {/* Programs / Grades Grid */}
                    <div className="grid grid-cols-1 gap-4 md:grid-cols-3">
                        {programs.map((p) => (
                            <div key={p.id} className="rounded-lg border bg-white p-5 shadow-sm">
                                <div className="flex items-center justify-between">
                                    <span className="rounded bg-indigo-50 px-2 py-0.5 text-xs font-bold text-indigo-700">
                                        {p.code}
                                    </span>
                                    <span className="text-xs text-gray-500">Students: {p.students_count}</span>
                                </div>
                                <h3 className="mt-2 text-base font-semibold text-gray-900">{p.name}</h3>
                                <p className="mt-2 text-lg font-bold text-gray-800">
                                    {formatKES(p.term_fee_amount)} <span className="text-xs font-normal text-gray-500">/ term</span>
                                </p>
                            </div>
                        ))}
                    </div>

                    {/* Role-Based Forms */}
                    <div className="grid grid-cols-1 gap-6 lg:grid-cols-3">
                        {permissions?.can_configure && (
                            <div className="rounded-lg border bg-white p-5 shadow-sm">
                                <h3 className="text-sm font-semibold text-gray-900">Configure Grade / Course</h3>
                                <form
                                    onSubmit={(e) => {
                                        e.preventDefault();
                                        programForm.post(route('education.programs.store'), {
                                            preserveScroll: true,
                                            onSuccess: () => programForm.reset('code', 'name', 'term_fee_amount'),
                                        });
                                    }}
                                    className="mt-3 space-y-2.5"
                                >
                                    <input
                                        type="text"
                                        placeholder="Code (e.g. GRADE-4)"
                                        value={programForm.data.code}
                                        onChange={(e) => programForm.setData('code', e.target.value)}
                                        className="block w-full rounded-md border-gray-300 text-sm"
                                    />
                                    <input
                                        type="text"
                                        placeholder="Program / Class Name"
                                        value={programForm.data.name}
                                        onChange={(e) => programForm.setData('name', e.target.value)}
                                        className="block w-full rounded-md border-gray-300 text-sm"
                                    />
                                    <input
                                        type="number"
                                        step="0.01"
                                        placeholder="Term / Semester Fee (KES)"
                                        value={programForm.data.term_fee_amount}
                                        onChange={(e) => programForm.setData('term_fee_amount', e.target.value)}
                                        className="block w-full rounded-md border-gray-300 text-sm"
                                    />
                                    <button className="w-full rounded-md bg-gray-900 px-3 py-2 text-xs font-semibold text-white">
                                        Add Program
                                    </button>
                                </form>
                            </div>
                        )}

                        {permissions?.can_admit && (
                            <div className="rounded-lg border bg-white p-5 shadow-sm">
                                <h3 className="text-sm font-semibold text-gray-900">Admit Student & Bill Term</h3>
                                <form
                                    onSubmit={(e) => {
                                        e.preventDefault();
                                        studentForm.post(route('education.students.store'), {
                                            preserveScroll: true,
                                            onSuccess: () => studentForm.reset('first_name', 'last_name', 'guardian_name', 'guardian_phone'),
                                        });
                                    }}
                                    className="mt-3 space-y-2.5"
                                >
                                    <select
                                        value={studentForm.data.program_id}
                                        onChange={(e) => studentForm.setData('program_id', e.target.value)}
                                        className="block w-full rounded-md border-gray-300 text-sm"
                                    >
                                        {programs.map((p) => (
                                            <option key={p.id} value={p.id}>{p.name} ({formatKES(p.term_fee_amount)})</option>
                                        ))}
                                    </select>
                                    <div className="grid grid-cols-2 gap-2">
                                        <input
                                            type="text"
                                            placeholder="First Name"
                                            value={studentForm.data.first_name}
                                            onChange={(e) => studentForm.setData('first_name', e.target.value)}
                                            className="rounded-md border-gray-300 text-sm"
                                        />
                                        <input
                                            type="text"
                                            placeholder="Last Name"
                                            value={studentForm.data.last_name}
                                            onChange={(e) => studentForm.setData('last_name', e.target.value)}
                                            className="rounded-md border-gray-300 text-sm"
                                        />
                                    </div>
                                    <input
                                        type="text"
                                        placeholder="Guardian / Student Phone (2547...)"
                                        value={studentForm.data.guardian_phone}
                                        onChange={(e) => studentForm.setData('guardian_phone', e.target.value)}
                                        className="block w-full rounded-md border-gray-300 text-sm"
                                    />
                                    <button className="w-full rounded-md bg-indigo-600 px-3 py-2 text-xs font-semibold text-white">
                                        Admit & Issue Invoice
                                    </button>
                                </form>
                            </div>
                        )}

                        {permissions?.can_collect_fees && (
                            <div className="rounded-lg border bg-white p-5 shadow-sm">
                                <h3 className="text-sm font-semibold text-gray-900">Record Fee Payment (to Core GL)</h3>
                                <form
                                    onSubmit={(e) => {
                                        e.preventDefault();
                                        paymentForm.post(route('education.payments.store'), {
                                            preserveScroll: true,
                                            onSuccess: () => {
                                                paymentForm.reset('amount');
                                                paymentForm.setData('reference_number', `${isSchool ? 'SCH' : 'INST'}-${Date.now().toString().slice(-6)}`);
                                            },
                                        });
                                    }}
                                    className="mt-3 space-y-2.5"
                                >
                                    <select
                                        value={paymentForm.data.student_id}
                                        onChange={(e) => paymentForm.setData('student_id', e.target.value)}
                                        className="block w-full rounded-md border-gray-300 text-sm"
                                    >
                                        <option value="">-- Select Student --</option>
                                        {students.map((s) => (
                                            <option key={s.id} value={s.id}>
                                                {s.admission_number} - {s.first_name} {s.last_name} (Bal: {formatKES(s.fee_balance)})
                                            </option>
                                        ))}
                                    </select>
                                    <input
                                        type="text"
                                        placeholder="M-Pesa / Bank Slip Ref"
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
                                            <option value="bank_transfer">Bank Slip</option>
                                            <option value="bursary">Church/SACCO Bursary</option>
                                            <option value="cash">Cash</option>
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
                                    <button className="w-full rounded-md bg-emerald-600 px-3 py-2 text-xs font-semibold text-white">
                                        Post Fee Receipt
                                    </button>
                                </form>
                            </div>
                        )}
                    </div>

                    {/* Students Ledger & Audit Trail */}
                    <div className="grid grid-cols-1 gap-6 lg:grid-cols-3">
                        <div className="overflow-hidden rounded-lg border bg-white shadow-sm lg:col-span-2">
                            <div className="border-b px-6 py-4 font-semibold text-gray-900">Student Fee Balances</div>
                            <table className="min-w-full divide-y divide-gray-200 text-sm">
                                <thead className="bg-gray-50">
                                    <tr>
                                        <th className="px-4 py-3 text-left font-medium text-gray-500">Adm #</th>
                                        <th className="px-4 py-3 text-left font-medium text-gray-500">Student / Class</th>
                                        <th className="px-4 py-3 text-right font-medium text-gray-500">Fee Balance</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y">
                                    {students.map((s) => (
                                        <tr key={s.id}>
                                            <td className="px-4 py-3 font-mono font-bold text-xs">{s.admission_number}</td>
                                            <td className="px-4 py-3">
                                                <div className="font-medium">{s.first_name} {s.last_name}</div>
                                                <div className="text-xs text-gray-500">{s.program?.name}</div>
                                            </td>
                                            <td className="px-4 py-3 text-right font-mono font-semibold text-rose-700">
                                                {formatKES(s.fee_balance)}
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>

                        <div className="rounded-lg border border-amber-200 bg-amber-50/40 p-5 shadow-sm">
                            <h3 className="text-sm font-bold uppercase tracking-wider text-amber-900">
                                Internal Audit Trail (`{activeEntity.code}`)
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

