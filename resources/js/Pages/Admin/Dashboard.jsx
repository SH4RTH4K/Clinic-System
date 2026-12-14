import React, { useState } from 'react';
import { Head, Link } from '@inertiajs/react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import PageHeader from '@/Components/PageHeader';
import usePermission from '@/Components/usePermission';

const appointmentStatuses = [
    { key: 'pending', label: 'Pending', color: 'bg-rose-500' },
    { key: 'contacted', label: 'Contacted', color: 'bg-amber-500' },
    { key: 'scheduled', label: 'Scheduled', color: 'bg-emerald-500' },
    { key: 'cancelled', label: 'Cancelled', color: 'bg-slate-400' },
];

const statusBadge = {
    pending: 'bg-rose-100 text-rose-700',
    contacted: 'bg-amber-100 text-amber-700',
    scheduled: 'bg-emerald-100 text-emerald-700',
    cancelled: 'bg-slate-100 text-slate-700',
    draft: 'bg-orange-100 text-orange-700',
    finalized: 'bg-purple-100 text-purple-700',
    waiting: 'bg-sky-100 text-sky-700',
    calling: 'bg-amber-100 text-amber-800',
    in_consultation: 'bg-emerald-100 text-emerald-800',
    paid: 'bg-emerald-100 text-emerald-700',
    partially_paid: 'bg-amber-100 text-amber-800',
    unpaid: 'bg-rose-100 text-rose-700',
    waived: 'bg-slate-100 text-slate-700',
};

function formatDate(value) {
    if (!value) return 'Not set';
    return String(value).split('T')[0];
}

function formatTime(value) {
    if (!value) return '';
    return String(value).slice(0, 5);
}

function formatPatientNo(patient) {
    if (!patient) return 'No patient';
    return patient.patient_identifier || `${patient.patient_no ?? patient.id}${patient.patient_series ?? ''}`;
}

function formatCurrency(amount) {
    return `৳${Number(amount || 0).toLocaleString(undefined, { maximumFractionDigits: 0 })}`;
}

function formatAgeSummary(patient) {
    if (!patient) return null;
    if (patient.age_years > 0) return `${patient.age_years}Y`;
    if (patient.age_months > 0) return `${patient.age_months}M`;
    if (patient.age_days > 0) return `${patient.age_days}D`;
    return null;
}

function StatusPill({ status }) {
    const label = String(status || '').replaceAll('_', ' ');
    return (
        <span className={`rounded-full px-2.5 py-0.5 text-[11px] font-semibold capitalize ${statusBadge[status] ?? 'bg-gray-100 text-gray-700'}`}>
            {label}
        </span>
    );
}

function safeRoute(name, params) {
    if (typeof route === 'function' && route().has(name)) {
        return route(name, params);
    }
    return '#';
}

export default function Dashboard({
    access = {},
    metrics = {},
    appointment_status = {},
    weekly_visits = [],
    weekly_revenue = [],
    top_medicines = [],
    top_medicine_max = 1,
    recent_requests = [],
    recent_visits = [],
    recent_patients = [],
    recent_invoices = [],
    live_queue = [],
    upcoming_follow_ups = [],
    doctors_roster = [],
    patient_demographics = null,
    inventory_metrics = null,
    practice_type = 'homeopathy',
    clinic_name = 'RemediQ Clinic',
    clinic_name_bn = null,
    clinic_status = {},
}) {
    const can = usePermission();

    const safeWeeklyVisits = Array.isArray(weekly_visits) ? weekly_visits : [];
    const safeWeeklyRevenue = Array.isArray(weekly_revenue) ? weekly_revenue : [];
    const safeAppointmentStatus = appointment_status && typeof appointment_status === 'object' ? appointment_status : {};
    const safeRecentRequests = Array.isArray(recent_requests) ? recent_requests : [];
    const safeRecentVisits = Array.isArray(recent_visits) ? recent_visits : [];
    const safeRecentPatients = Array.isArray(recent_patients) ? recent_patients : [];
    const safeRecentInvoices = Array.isArray(recent_invoices) ? recent_invoices : [];
    const safeLiveQueue = Array.isArray(live_queue) ? live_queue : [];
    const safeFollowUps = Array.isArray(upcoming_follow_ups) ? upcoming_follow_ups : [];
    const safeDoctorsRoster = Array.isArray(doctors_roster) ? doctors_roster : [];
    const safeTopMedicines = Array.isArray(top_medicines) ? top_medicines : [];
    const safeMetrics = metrics && typeof metrics === 'object' ? metrics : {};

    const defaultPulseTab = access.visits
        ? (safeMetrics.weekly_visits_total === 0 && access.billing && safeWeeklyRevenue.some((d) => d.revenue > 0) ? 'revenue' : 'visits')
        : 'revenue';
    const [pulseTab, setPulseTab] = useState(defaultPulseTab);

    const maxWeeklyVisits = Math.max(...safeWeeklyVisits.map((day) => Number(day?.total || 0)), 1);
    const maxWeeklyRevenue = Math.max(...safeWeeklyRevenue.map((day) => Number(day?.revenue || 0)), 1);
    const weeklyRevenueTotal = safeWeeklyRevenue.reduce((sum, day) => sum + Number(day?.revenue || 0), 0);
    const appointmentTotal = appointmentStatuses.reduce((total, item) => total + (safeAppointmentStatus[item.key] ?? 0), 0);

    const getPracticeBadge = () => {
        if (practice_type === 'allopathy' || practice_type === 'general_practice') {
            return { label: '🩺 General Practice / Allopathy', color: 'bg-blue-50 text-blue-800 border-blue-200' };
        }
        if (practice_type === 'integrative_dual' || practice_type === 'dual') {
            return { label: '🌐 Integrative Dual Practice (Homeo + Allopathy)', color: 'bg-purple-50 text-purple-800 border-purple-200' };
        }
        return { label: '🌿 Classical Homeopathy Practice', color: 'bg-emerald-50 text-emerald-800 border-emerald-200' };
    };

    const practiceBadge = getPracticeBadge();

    const lowStockItems = Array.isArray(inventory_metrics?.low_stock_items) ? inventory_metrics.low_stock_items : [];
    const expiringItems = Array.isArray(inventory_metrics?.expiring_items) ? inventory_metrics.expiring_items : [];
    const totalAlerts = (inventory_metrics?.low_stock_count || 0) + (inventory_metrics?.expiring_soon_count || 0);

    const demoTotal = patient_demographics
        ? (patient_demographics.male || 0) + (patient_demographics.female || 0) + (patient_demographics.other || 0)
        : 0;

    const showCatalogPanel = access.medicines || access.symptoms || access.repertory || access.pharmaceuticals || access.lab_investigations;
    const showPulseSection = access.visits || access.billing || access.appointments || access.doctors;

    return (
        <AuthenticatedLayout>
            <Head title="Executive Command Dashboard (ক্লিনিক ড্যাশবোর্ড)" />

            <div className="py-6 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
                {/* RemediQ Standard PageHeader with Live Clinic Status */}
                <PageHeader
                    title={`${clinic_name} — Command Center`}
                    subtitle={
                        clinic_name_bn
                            ? `${clinic_name_bn} • Real-time chamber operational flow, patient insights, revenue & clinical readiness`
                            : 'Real-time chamber operational flow, patient insights, revenue, and 1-click clinical launchers'
                    }
                    actions={
                        <div className="flex flex-wrap items-center gap-2">
                            {clinic_status?.today_label && (
                                <span
                                    className={`px-3 py-1 rounded-full text-xs font-semibold border shadow-2xs inline-flex items-center gap-1.5 ${
                                        clinic_status.is_open_today
                                            ? 'bg-teal-50 text-teal-800 border-teal-200'
                                            : 'bg-slate-100 text-slate-700 border-slate-200'
                                    }`}
                                >
                                    <span className={`w-2 h-2 rounded-full ${clinic_status.is_open_today ? 'bg-teal-500' : 'bg-slate-400'}`} />
                                    <span>{clinic_status.today_label}</span>
                                    {clinic_status.today_hours && (
                                        <span className="text-[11px] opacity-80">• {clinic_status.today_hours}</span>
                                    )}
                                </span>
                            )}
                            <span className={`px-3 py-1 rounded-full text-xs font-bold border shadow-2xs ${practiceBadge.color}`}>
                                {practiceBadge.label}
                            </span>
                            {can('clinic_settings.view') && (
                                <Link
                                    href={safeRoute('admin.settings.edit')}
                                    className="px-3 py-1.5 bg-white border border-gray-300 text-gray-700 rounded-lg text-xs font-semibold hover:bg-gray-50 transition shadow-2xs inline-flex items-center gap-1.5"
                                >
                                    <span>⚙️</span> Clinic Settings
                                </Link>
                            )}
                        </div>
                    }
                />

                {/* Clinical 1-Click Fast-Launch Action Strip */}
                <div className="bg-white rounded-xl p-3 border border-gray-200 shadow-2xs">
                    <div className="text-[11px] font-bold text-gray-400 uppercase tracking-wider mb-2 px-1 flex items-center justify-between gap-2">
                        <span className="flex items-center gap-1.5">
                            <span>⚡</span> 1-Click Clinical Action Launchers (দ্রুত অ্যাকশন লঞ্চার)
                        </span>
                        {clinic_status?.default_fee > 0 && (
                            <span className="text-[11px] font-semibold text-gray-500 normal-case">
                                Default Visit Fee: <span className="text-gray-800 font-bold">{formatCurrency(clinic_status.default_fee)}</span>
                            </span>
                        )}
                    </div>
                    <div className="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-2">
                        {can('visits.create') && (
                            <Link
                                href={safeRoute('admin.visits.create')}
                                className="flex items-center gap-2 p-2.5 rounded-lg bg-emerald-50 hover:bg-emerald-100/80 border border-emerald-200 text-emerald-800 text-xs font-bold transition shadow-2xs group"
                            >
                                <span className="w-7 h-7 rounded-md bg-emerald-600 text-white flex items-center justify-center text-sm shadow-2xs group-hover:scale-105 transition">
                                    ➕
                                </span>
                                <div>
                                    <div className="font-bold">New Visit</div>
                                    <div className="text-[10px] text-emerald-600 font-normal">প্রেসক্রিপশন</div>
                                </div>
                            </Link>
                        )}

                        {can('queue.create') && (
                            <Link
                                href={safeRoute('admin.queue.tokens.create')}
                                className="flex items-center gap-2 p-2.5 rounded-lg bg-sky-50 hover:bg-sky-100/80 border border-sky-200 text-sky-800 text-xs font-bold transition shadow-2xs group"
                            >
                                <span className="w-7 h-7 rounded-md bg-sky-600 text-white flex items-center justify-center text-sm shadow-2xs group-hover:scale-105 transition">
                                    🎫
                                </span>
                                <div>
                                    <div className="font-bold">Issue Token</div>
                                    <div className="text-[10px] text-sky-600 font-normal">টোকেন প্রদান</div>
                                </div>
                            </Link>
                        )}

                        {can('patients.create') && (
                            <Link
                                href={safeRoute('admin.patients.create')}
                                className="flex items-center gap-2 p-2.5 rounded-lg bg-blue-50 hover:bg-blue-100/80 border border-blue-200 text-blue-800 text-xs font-bold transition shadow-2xs group"
                            >
                                <span className="w-7 h-7 rounded-md bg-blue-600 text-white flex items-center justify-center text-sm shadow-2xs group-hover:scale-105 transition">
                                    👤
                                </span>
                                <div>
                                    <div className="font-bold">New Patient</div>
                                    <div className="text-[10px] text-blue-600 font-normal">রোগী নিবন্ধন</div>
                                </div>
                            </Link>
                        )}

                        {can('billing.create') && (
                            <Link
                                href={safeRoute('admin.invoices.create')}
                                className="flex items-center gap-2 p-2.5 rounded-lg bg-purple-50 hover:bg-purple-100/80 border border-purple-200 text-purple-800 text-xs font-bold transition shadow-2xs group"
                            >
                                <span className="w-7 h-7 rounded-md bg-purple-600 text-white flex items-center justify-center text-sm shadow-2xs group-hover:scale-105 transition">
                                    🧾
                                </span>
                                <div>
                                    <div className="font-bold">POS Billing</div>
                                    <div className="text-[10px] text-purple-600 font-normal">নগদ বিক্রয়</div>
                                </div>
                            </Link>
                        )}

                        {can('appointments.create') && (
                            <Link
                                href={safeRoute('admin.appointment_requests.create')}
                                className="flex items-center gap-2 p-2.5 rounded-lg bg-rose-50 hover:bg-rose-100/80 border border-rose-200 text-rose-800 text-xs font-bold transition shadow-2xs group"
                            >
                                <span className="w-7 h-7 rounded-md bg-rose-600 text-white flex items-center justify-center text-sm shadow-2xs group-hover:scale-105 transition">
                                    📅
                                </span>
                                <div>
                                    <div className="font-bold">Book Slot</div>
                                    <div className="text-[10px] text-rose-600 font-normal">অ্যাপয়েন্টমেন্ট</div>
                                </div>
                            </Link>
                        )}

                        {can('reports.view') && (
                            <Link
                                href={safeRoute('admin.reports.index')}
                                className="flex items-center gap-2 p-2.5 rounded-lg bg-indigo-50 hover:bg-indigo-100/80 border border-indigo-200 text-indigo-800 text-xs font-bold transition shadow-2xs group"
                            >
                                <span className="w-7 h-7 rounded-md bg-indigo-600 text-white flex items-center justify-center text-sm shadow-2xs group-hover:scale-105 transition">
                                    📊
                                </span>
                                <div>
                                    <div className="font-bold">Reports</div>
                                    <div className="text-[10px] text-indigo-600 font-normal">ক্লিনিক্যাল রিপোর্ট</div>
                                </div>
                            </Link>
                        )}
                    </div>
                </div>

                {/* Executive 6-Tile Operational Ribbon */}
                <section className="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3" aria-label="Executive Operational Ribbon">
                    {access.queue && (
                        <Link
                            href={safeRoute('admin.queue.index')}
                            className="bg-white p-3.5 rounded-xl border border-sky-200 shadow-2xs hover:shadow-xs transition flex flex-col justify-between"
                        >
                            <div className="text-[11px] font-semibold text-sky-700 uppercase tracking-wider flex items-center justify-between">
                                <span>Queue Now 🎫</span>
                                <span className="w-2 h-2 rounded-full bg-sky-500 animate-pulse" />
                            </div>
                            <div className="text-2xl font-bold text-gray-900 mt-1">
                                {safeMetrics.waiting_queue_count ?? 0}
                            </div>
                            <div className="text-[10px] text-sky-700 mt-0.5 leading-tight">
                                {safeMetrics.in_consultation_count ?? 0} in room · {safeMetrics.completed_queue_count ?? 0} done today
                            </div>
                        </Link>
                    )}

                    {access.visits && (
                        <Link
                            href={safeRoute('admin.visits.index')}
                            className="bg-white p-3.5 rounded-xl border border-emerald-200 shadow-2xs hover:shadow-xs transition flex flex-col justify-between"
                        >
                            <div className="text-[11px] font-semibold text-emerald-700 uppercase tracking-wider">
                                Today Visits 🩺
                            </div>
                            <div className="flex items-baseline gap-2 mt-1">
                                <span className="text-2xl font-bold text-emerald-800">{safeMetrics.todays_visits ?? 0}</span>
                                <span className="text-[11px] font-semibold text-emerald-600">
                                    / {Number(safeMetrics.total_visits || 0).toLocaleString()} total
                                </span>
                            </div>
                            <div className="text-[10px] text-emerald-700 mt-0.5 leading-tight">
                                {safeMetrics.weekly_visits_total ?? 0} last 7d · {safeMetrics.draft_visits ?? 0} drafts
                            </div>
                        </Link>
                    )}

                    {access.appointments && (
                        <Link
                            href={safeRoute('admin.appointment_requests.index', { status: 'pending' })}
                            className="bg-white p-3.5 rounded-xl border border-rose-200 shadow-2xs hover:shadow-xs transition flex flex-col justify-between"
                        >
                            <div className="text-[11px] font-semibold text-rose-700 uppercase tracking-wider">
                                Pending Intake 📅
                            </div>
                            <div className="text-2xl font-bold text-rose-800 mt-1">
                                {safeMetrics.pending_requests ?? 0}
                            </div>
                            <div className="text-[10px] text-rose-700 mt-0.5 leading-tight">
                                {safeAppointmentStatus.scheduled ?? 0} scheduled · {appointmentTotal} total
                            </div>
                        </Link>
                    )}

                    {access.billing && (
                        <Link
                            href={safeRoute('admin.invoices.index')}
                            className="bg-white p-3.5 rounded-xl border border-purple-200 shadow-2xs hover:shadow-xs transition flex flex-col justify-between"
                        >
                            <div className="text-[11px] font-semibold text-purple-700 uppercase tracking-wider">
                                Today Revenue 💰
                            </div>
                            <div className="text-xl font-bold text-purple-900 mt-1 truncate">
                                {formatCurrency(safeMetrics.today_revenue)}
                            </div>
                            <div className="text-[10px] text-purple-700 mt-0.5 leading-tight">
                                {formatCurrency(safeMetrics.month_revenue)} month · {safeMetrics.due_invoices_count ?? 0} due ({formatCurrency(safeMetrics.total_due_amount)})
                            </div>
                        </Link>
                    )}

                    {inventory_metrics && (
                        <Link
                            href={safeRoute('admin.inventory.index')}
                            className="bg-white p-3.5 rounded-xl border border-amber-200 shadow-2xs hover:shadow-xs transition flex flex-col justify-between"
                        >
                            <div className="text-[11px] font-semibold text-amber-700 uppercase tracking-wider">
                                Stock Alerts ⚠️
                            </div>
                            <div className="flex items-baseline gap-2 mt-1">
                                <span className="text-2xl font-bold text-amber-900">{totalAlerts}</span>
                                <span className="text-[11px] font-semibold text-amber-700">
                                    ({inventory_metrics.total_batches ?? 0} batches)
                                </span>
                            </div>
                            <div className="text-[10px] text-amber-700 mt-0.5 leading-tight">
                                {inventory_metrics?.low_stock_count || 0} low · {inventory_metrics?.expiring_soon_count || 0} expiring · {inventory_metrics?.expired_count || 0} expired
                            </div>
                        </Link>
                    )}

                    {access.patients && (
                        <Link
                            href={safeRoute('admin.patients.index')}
                            className="bg-white p-3.5 rounded-xl border border-blue-200 shadow-2xs hover:shadow-xs transition flex flex-col justify-between"
                        >
                            <div className="text-[11px] font-semibold text-blue-700 uppercase tracking-wider">
                                Total Patients 👥
                            </div>
                            <div className="text-2xl font-bold text-blue-900 mt-1">
                                {Number(safeMetrics.total_patients || 0).toLocaleString()}
                            </div>
                            <div className="text-[10px] text-blue-700 mt-0.5 leading-tight">
                                +{safeMetrics.new_patients_today ?? 0} today · +{safeMetrics.new_patients_this_month ?? 0} this month
                            </div>
                        </Link>
                    )}
                </section>

                {/* Clinical Knowledge Base & Practice Summary Strip (when catalog/doctors accessible) */}
                {(showCatalogPanel || access.doctors) && (
                    <section className="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3" aria-label="Practice Knowledge Base & Readiness">
                        {access.doctors && (
                            <Link
                                href={safeRoute('admin.doctors.index')}
                                className="bg-white px-4 py-3 rounded-xl border border-gray-200 shadow-2xs hover:border-primary-300 transition flex items-center justify-between"
                            >
                                <div>
                                    <p className="text-[11px] font-semibold text-gray-500">Practicing Doctors</p>
                                    <p className="text-lg font-bold text-gray-900">{safeMetrics.active_doctors ?? 0}</p>
                                </div>
                                <span className="text-xl">👨‍⚕️</span>
                            </Link>
                        )}

                        {access.medicines && (
                            <Link
                                href={safeRoute('admin.medicines.index')}
                                className="bg-white px-4 py-3 rounded-xl border border-gray-200 shadow-2xs hover:border-primary-300 transition flex items-center justify-between"
                            >
                                <div>
                                    <p className="text-[11px] font-semibold text-gray-500">Homeo Remedies</p>
                                    <p className="text-lg font-bold text-gray-900">
                                        {Number(safeMetrics.active_medicines ?? safeMetrics.total_medicines ?? 0).toLocaleString()}
                                    </p>
                                </div>
                                <span className="text-xl">🌿</span>
                            </Link>
                        )}

                        {access.symptoms && (
                            <Link
                                href={safeRoute('admin.symptoms.index')}
                                className="bg-white px-4 py-3 rounded-xl border border-gray-200 shadow-2xs hover:border-primary-300 transition flex items-center justify-between"
                            >
                                <div>
                                    <p className="text-[11px] font-semibold text-gray-500">Repertory Rubrics</p>
                                    <p className="text-lg font-bold text-gray-900">
                                        {Number(safeMetrics.total_symptoms ?? 0).toLocaleString()}
                                    </p>
                                </div>
                                <span className="text-xl">📖</span>
                            </Link>
                        )}

                        {access.repertory && (
                            <Link
                                href={safeRoute('admin.symptom_medicine_map.index')}
                                className="bg-white px-4 py-3 rounded-xl border border-gray-200 shadow-2xs hover:border-primary-300 transition flex items-center justify-between"
                            >
                                <div>
                                    <p className="text-[11px] font-semibold text-gray-500">Mapped Indications</p>
                                    <p className="text-lg font-bold text-gray-900">
                                        {Number(safeMetrics.repertory_links ?? 0).toLocaleString()}
                                    </p>
                                </div>
                                <span className="text-xl">🔗</span>
                            </Link>
                        )}

                        {(access.pharmaceuticals || access.lab_investigations) && (
                            <Link
                                href={safeRoute(access.pharmaceuticals ? 'admin.pharmaceuticals.index' : 'admin.lab_investigations.index')}
                                className="bg-white px-4 py-3 rounded-xl border border-gray-200 shadow-2xs hover:border-primary-300 transition flex items-center justify-between"
                            >
                                <div>
                                    <p className="text-[11px] font-semibold text-gray-500">
                                        {access.pharmaceuticals ? 'Pharma & Lab Tests' : 'Lab Investigations'}
                                    </p>
                                    <p className="text-lg font-bold text-gray-900">
                                        {Number(safeMetrics.total_pharmaceuticals ?? 0).toLocaleString()}
                                        {access.lab_investigations ? ` / ${safeMetrics.total_lab_investigations ?? 0}` : ''}
                                    </p>
                                </div>
                                <span className="text-xl">🧪</span>
                            </Link>
                        )}
                    </section>
                )}

                {/* Middle Row: 7-Day Clinical & Financial Pulse + Chamber Readiness */}
                {showPulseSection && (
                    <div className="grid grid-cols-1 lg:grid-cols-3 gap-6">
                        {(access.visits || access.billing) && (
                            <section className="bg-white p-5 rounded-xl border border-gray-200 shadow-2xs lg:col-span-2 space-y-4">
                                <div className="flex flex-wrap items-center justify-between gap-3 border-b border-gray-100 pb-3">
                                    <div>
                                        <h3 className="text-sm font-bold text-gray-900 flex items-center gap-1.5">
                                            <span>{pulseTab === 'revenue' && access.billing ? '💰' : '📊'}</span>
                                            <span>
                                                {pulseTab === 'revenue' && access.billing
                                                    ? 'Weekly Revenue Collection (সাপ্তাহিক আয়)'
                                                    : 'Weekly Consultation Volume (সাপ্তাহিক ভিজিট)'}
                                            </span>
                                        </h3>
                                        <p className="text-xs text-gray-500 mt-0.5">
                                            {pulseTab === 'revenue' && access.billing
                                                ? `${formatCurrency(weeklyRevenueTotal)} collected in last 7 days · ${formatCurrency(safeMetrics.month_revenue)} this month`
                                                : `${safeMetrics.weekly_visits_total ?? 0} visits in last 7 days · ${safeMetrics.month_visits ?? 0} this month · ${safeMetrics.total_visits ?? 0} all-time`}
                                        </p>
                                    </div>
                                    <div className="flex items-center gap-2">
                                        {access.visits && access.billing && (
                                            <div className="inline-flex rounded-lg bg-gray-100 p-0.5 text-xs">
                                                <button
                                                    type="button"
                                                    onClick={() => setPulseTab('visits')}
                                                    className={`px-2.5 py-1 rounded-md font-semibold transition ${
                                                        pulseTab === 'visits' ? 'bg-white text-gray-900 shadow-2xs' : 'text-gray-600 hover:text-gray-900'
                                                    }`}
                                                >
                                                    Visits
                                                </button>
                                                <button
                                                    type="button"
                                                    onClick={() => setPulseTab('revenue')}
                                                    className={`px-2.5 py-1 rounded-md font-semibold transition ${
                                                        pulseTab === 'revenue' ? 'bg-white text-gray-900 shadow-2xs' : 'text-gray-600 hover:text-gray-900'
                                                    }`}
                                                >
                                                    Revenue
                                                </button>
                                            </div>
                                        )}
                                        <Link
                                            href={safeRoute(pulseTab === 'revenue' && access.billing ? 'admin.billing.cash_register' : 'admin.visits.index')}
                                            className="text-xs font-semibold text-primary-700 hover:text-primary-800"
                                        >
                                            {pulseTab === 'revenue' && access.billing ? 'Cash Register →' : 'View All Visits →'}
                                        </Link>
                                    </div>
                                </div>

                                {pulseTab === 'revenue' && access.billing ? (
                                    <div className="flex h-48 items-end gap-3 pt-2">
                                        {safeWeeklyRevenue.map((day) => (
                                            <div key={day.date} className="flex h-full flex-1 flex-col items-center justify-end gap-1.5">
                                                <div className="flex h-36 w-full items-end rounded-lg bg-purple-50/60 p-1">
                                                    <div
                                                        className="w-full rounded-md bg-purple-600 transition-all hover:bg-purple-700"
                                                        style={{ height: `${Math.max((day.revenue / maxWeeklyRevenue) * 100, day.revenue ? 15 : 6)}%` }}
                                                        title={`${formatCurrency(day.revenue)} paid (${formatCurrency(day.billed)} billed) on ${day.date}`}
                                                    />
                                                </div>
                                                <div className="text-center">
                                                    <p className="text-[11px] font-bold text-gray-900">{formatCurrency(day.revenue)}</p>
                                                    <p className="text-[10px] font-medium text-gray-500">{day.label}</p>
                                                </div>
                                            </div>
                                        ))}
                                    </div>
                                ) : (
                                    <div className="flex h-48 items-end gap-3 pt-2">
                                        {safeWeeklyVisits.map((day) => (
                                            <div key={day.date} className="flex h-full flex-1 flex-col items-center justify-end gap-1.5">
                                                <div className="flex h-36 w-full items-end rounded-lg bg-gray-50 p-1">
                                                    <div
                                                        className="w-full rounded-md bg-primary-600 transition-all hover:bg-primary-700"
                                                        style={{ height: `${Math.max((day.total / maxWeeklyVisits) * 100, day.total ? 15 : 6)}%` }}
                                                        title={`${day.total} visits on ${day.date}`}
                                                    />
                                                </div>
                                                <div className="text-center">
                                                    <p className="text-xs font-bold text-gray-900">{day.total}</p>
                                                    <p className="text-[10px] font-medium text-gray-500">{day.label}</p>
                                                </div>
                                            </div>
                                        ))}
                                    </div>
                                )}
                            </section>
                        )}

                        {/* Right Column: Appointments Triage & Today's Doctor Roster */}
                        <div className="space-y-6">
                            {access.appointments && (
                                <section className="bg-white p-5 rounded-xl border border-gray-200 shadow-2xs space-y-4">
                                    <div className="flex items-center justify-between border-b border-gray-100 pb-3">
                                        <div>
                                            <h3 className="text-sm font-bold text-gray-900 flex items-center gap-1.5">
                                                <span>📅</span> Appointments Triage
                                            </h3>
                                            <p className="text-xs text-gray-500 mt-0.5">{appointmentTotal} total enquiries</p>
                                        </div>
                                        <Link
                                            href={safeRoute('admin.appointment_requests.index')}
                                            className="text-xs font-semibold text-primary-700 hover:text-primary-800"
                                        >
                                            Manage →
                                        </Link>
                                    </div>

                                    <div className="space-y-2.5">
                                        {appointmentStatuses.map((item) => {
                                            const count = safeAppointmentStatus[item.key] ?? 0;
                                            const width = appointmentTotal ? (count / appointmentTotal) * 100 : 0;

                                            return (
                                                <div key={item.key} className="space-y-1">
                                                    <div className="flex items-center justify-between text-xs">
                                                        <span className="font-semibold text-gray-700">{item.label}</span>
                                                        <span className="font-bold text-gray-900">{count}</span>
                                                    </div>
                                                    <div className="h-2 overflow-hidden rounded-full bg-gray-100">
                                                        <div
                                                            className={`h-full rounded-full ${item.color}`}
                                                            style={{ width: `${width}%` }}
                                                        />
                                                    </div>
                                                </div>
                                            );
                                        })}
                                    </div>
                                </section>
                            )}

                            {access.doctors && (
                                <section className="bg-white p-5 rounded-xl border border-gray-200 shadow-2xs space-y-3">
                                    <div className="flex items-center justify-between border-b border-gray-100 pb-2.5">
                                        <div>
                                            <h3 className="text-sm font-bold text-gray-900 flex items-center gap-1.5">
                                                <span>👨‍⚕️</span> Doctors Today
                                            </h3>
                                            <p className="text-[11px] text-gray-500">{clinic_status?.day_name ?? 'Today'} Chamber Roster</p>
                                        </div>
                                        <Link
                                            href={safeRoute('admin.doctor_schedules.index')}
                                            className="text-xs font-semibold text-primary-700 hover:text-primary-800"
                                        >
                                            Schedules →
                                        </Link>
                                    </div>

                                    <div className="space-y-2.5">
                                        {safeDoctorsRoster.length ? (
                                            safeDoctorsRoster.map((doc) => (
                                                <div key={doc.id} className="flex items-center justify-between gap-2 text-xs border-b border-gray-100 pb-2 last:border-b-0 last:pb-0">
                                                    <div className="min-w-0">
                                                        <p className="font-bold text-gray-900 truncate">{doc.name}</p>
                                                        {doc.today_slots.length > 0 ? (
                                                            <p className="text-[11px] text-gray-500 truncate">
                                                                {doc.today_slots.map((s) => `${s.time}${s.chamber_no ? ` (${s.chamber_no})` : ''}`).join(', ')}
                                                            </p>
                                                        ) : (
                                                            <p className="text-[11px] text-gray-400">No fixed slot configured today</p>
                                                        )}
                                                    </div>
                                                    <span
                                                        className={`shrink-0 px-2 py-0.5 rounded-full text-[10px] font-bold ${
                                                            doc.is_on_leave
                                                                ? 'bg-rose-100 text-rose-700'
                                                                : doc.today_slots.length > 0
                                                                ? 'bg-emerald-100 text-emerald-700'
                                                                : 'bg-slate-100 text-slate-600'
                                                        }`}
                                                    >
                                                        {doc.is_on_leave ? 'On Leave' : doc.today_slots.length > 0 ? 'On Duty' : 'Available'}
                                                    </span>
                                                </div>
                                            ))
                                        ) : (
                                            <p className="text-xs text-gray-500 text-center py-2">No active doctors found.</p>
                                        )}
                                    </div>
                                </section>
                            )}
                        </div>
                    </div>
                )}

                {/* Patient Insights, Live Queue & Follow-Up Reminders */}
                {(access.patients || access.queue || access.visits) && (
                    <div className="grid grid-cols-1 xl:grid-cols-3 gap-6">
                        {/* Recently Registered Patients & Demographics */}
                        {access.patients && (
                            <section className="bg-white p-5 rounded-xl border border-gray-200 shadow-2xs space-y-4">
                                <div className="flex items-center justify-between border-b border-gray-100 pb-3">
                                    <div>
                                        <h3 className="text-sm font-bold text-gray-900 flex items-center gap-1.5">
                                            <span>👥</span> Recent Patients (সাম্প্রতিক রোগী)
                                        </h3>
                                        <p className="text-[11px] text-gray-500">
                                            {demoTotal > 0
                                                ? `M: ${patient_demographics.male} · F: ${patient_demographics.female}${patient_demographics.other > 0 ? ` · Other: ${patient_demographics.other}` : ''}`
                                                : 'Registered patient directory'}
                                        </p>
                                    </div>
                                    <Link
                                        href={safeRoute('admin.patients.index')}
                                        className="text-xs font-semibold text-primary-700 hover:text-primary-800"
                                    >
                                        Directory →
                                    </Link>
                                </div>

                                {demoTotal > 0 && (
                                    <div className="space-y-1">
                                        <div className="flex h-2 w-full overflow-hidden rounded-full bg-gray-100">
                                            <div
                                                className="bg-sky-500"
                                                style={{ width: `${(patient_demographics.male / demoTotal) * 100}%` }}
                                                title={`Male: ${patient_demographics.male}`}
                                            />
                                            <div
                                                className="bg-pink-500"
                                                style={{ width: `${(patient_demographics.female / demoTotal) * 100}%` }}
                                                title={`Female: ${patient_demographics.female}`}
                                            />
                                            <div
                                                className="bg-slate-400"
                                                style={{ width: `${(patient_demographics.other / demoTotal) * 100}%` }}
                                                title={`Other: ${patient_demographics.other}`}
                                            />
                                        </div>
                                    </div>
                                )}

                                <div className="space-y-3">
                                    {safeRecentPatients.length ? (
                                        safeRecentPatients.map((patient) => (
                                            <div key={patient.id} className="flex items-center justify-between gap-2 border-b border-gray-100 pb-2.5 last:border-b-0 last:pb-0">
                                                <div className="min-w-0">
                                                    <Link
                                                        href={safeRoute('admin.patients.show', patient.id)}
                                                        className="text-xs font-bold text-gray-900 hover:text-primary-700 truncate block"
                                                    >
                                                        {patient.name}
                                                    </Link>
                                                    <p className="text-[11px] text-gray-500 truncate">
                                                        {patient.patient_identifier}
                                                        {formatAgeSummary(patient) ? ` • ${formatAgeSummary(patient)}` : ''}
                                                        {patient.gender ? ` • ${patient.gender}` : ''}
                                                    </p>
                                                </div>
                                                <div className="text-right shrink-0">
                                                    <p className="text-[11px] font-mono text-gray-600">{patient.phone || '—'}</p>
                                                    <p className="text-[10px] text-gray-400">{formatDate(patient.created_at)}</p>
                                                </div>
                                            </div>
                                        ))
                                    ) : (
                                        <p className="p-4 text-center text-xs text-gray-500">No patients registered yet.</p>
                                    )}
                                </div>
                            </section>
                        )}

                        {/* Live Queue Status */}
                        {access.queue && (
                            <section className="bg-white p-5 rounded-xl border border-gray-200 shadow-2xs space-y-4">
                                <div className="flex items-center justify-between border-b border-gray-100 pb-3">
                                    <div>
                                        <h3 className="text-sm font-bold text-gray-900 flex items-center gap-1.5">
                                            <span>🎫</span> Live Chamber Queue
                                        </h3>
                                        <p className="text-[11px] text-gray-500">
                                            {safeMetrics.total_queue_today ?? 0} tokens issued today
                                        </p>
                                    </div>
                                    <div className="flex items-center gap-2">
                                        <Link
                                            href={safeRoute('admin.queue.display')}
                                            className="text-[11px] font-semibold text-sky-700 hover:text-sky-800 bg-sky-50 px-2 py-0.5 rounded border border-sky-200"
                                        >
                                            TV Display
                                        </Link>
                                        <Link
                                            href={safeRoute('admin.queue.index')}
                                            className="text-xs font-semibold text-primary-700 hover:text-primary-800"
                                        >
                                            Queue →
                                        </Link>
                                    </div>
                                </div>

                                <div className="space-y-3">
                                    {safeLiveQueue.length ? (
                                        safeLiveQueue.map((token) => (
                                            <div key={token.id} className="flex items-center justify-between gap-2 border-b border-gray-100 pb-2.5 last:border-b-0 last:pb-0">
                                                <div className="flex items-center gap-2.5 min-w-0">
                                                    <span className="px-2 py-1 rounded-md bg-slate-900 text-white font-mono text-xs font-bold shrink-0">
                                                        {token.token_code}
                                                    </span>
                                                    <div className="min-w-0">
                                                        <p className="text-xs font-bold text-gray-900 truncate">{token.patient_name}</p>
                                                        <p className="text-[11px] text-gray-500 truncate">
                                                            {token.doctor_name || 'Assigned Doctor'}{token.service_room ? ` • ${token.service_room}` : ''}
                                                        </p>
                                                    </div>
                                                </div>
                                                <StatusPill status={token.status} />
                                            </div>
                                        ))
                                    ) : (
                                        <div className="p-4 text-center space-y-2">
                                            <p className="text-xs text-gray-500">Waiting room is currently clear.</p>
                                            {can('queue.create') && (
                                                <Link
                                                    href={safeRoute('admin.queue.tokens.create')}
                                                    className="inline-flex items-center gap-1 rounded-lg bg-sky-50 px-3 py-1.5 text-xs font-semibold text-sky-700 hover:bg-sky-100 border border-sky-200"
                                                >
                                                    + Issue First Token
                                                </Link>
                                            )}
                                        </div>
                                    )}
                                </div>
                            </section>
                        )}

                        {/* Upcoming Follow-Ups */}
                        {access.visits && (
                            <section className="bg-white p-5 rounded-xl border border-gray-200 shadow-2xs space-y-4">
                                <div className="flex items-center justify-between border-b border-gray-100 pb-3">
                                    <div>
                                        <h3 className="text-sm font-bold text-gray-900 flex items-center gap-1.5">
                                            <span>🔔</span> Scheduled Follow-Ups (ফলো-আপ)
                                        </h3>
                                        <p className="text-[11px] text-gray-500">
                                            {safeMetrics.follow_ups_due_today ?? 0} due today · {safeMetrics.upcoming_follow_ups_count ?? 0} in next 7 days
                                        </p>
                                    </div>
                                    <Link
                                        href={safeRoute('admin.visits.index')}
                                        className="text-xs font-semibold text-primary-700 hover:text-primary-800"
                                    >
                                        Visits →
                                    </Link>
                                </div>

                                <div className="space-y-3">
                                    {safeFollowUps.length ? (
                                        safeFollowUps.map((visit) => (
                                            <div key={visit.id} className="border-b border-gray-100 pb-2.5 last:border-b-0 last:pb-0">
                                                <div className="flex items-start justify-between gap-2">
                                                    <div className="min-w-0">
                                                        {access.patients && visit.patient ? (
                                                            <Link
                                                                href={safeRoute('admin.visits.show', visit.id)}
                                                                className="text-xs font-bold text-gray-900 hover:text-primary-700 truncate block"
                                                            >
                                                                {visit.patient.name}
                                                            </Link>
                                                        ) : (
                                                            <p className="text-xs font-bold text-gray-900">Scheduled Follow-Up #{visit.id}</p>
                                                        )}
                                                        <p className="text-[11px] text-gray-500 truncate">
                                                            {visit.chief_complaint || 'Clinical Review'}
                                                        </p>
                                                    </div>
                                                    <span
                                                        className={`shrink-0 px-2 py-0.5 rounded-full text-[10px] font-bold ${
                                                            visit.is_today
                                                                ? 'bg-amber-100 text-amber-800 border border-amber-300'
                                                                : 'bg-teal-50 text-teal-800 border border-teal-200'
                                                        }`}
                                                    >
                                                        {visit.is_today ? 'Due Today' : formatDate(visit.follow_up_date)}
                                                    </span>
                                                </div>
                                            </div>
                                        ))
                                    ) : (
                                        <p className="p-4 text-center text-xs text-gray-500">No follow-ups scheduled for the next 7 days.</p>
                                    )}
                                </div>
                            </section>
                        )}
                    </div>
                )}

                {/* Financial Activity & Pharmacy Watchlist Row */}
                {(access.billing || inventory_metrics) && (
                    <div className="grid grid-cols-1 lg:grid-cols-2 gap-6">
                        {access.billing && (
                            <section className="bg-white p-5 rounded-xl border border-gray-200 shadow-2xs space-y-4">
                                <div className="flex items-center justify-between border-b border-gray-100 pb-3">
                                    <div>
                                        <h3 className="text-sm font-bold text-gray-900 flex items-center gap-1.5">
                                            <span>🧾</span> Recent Invoices &amp; Dues (সাম্প্রতিক বিল)
                                        </h3>
                                        <p className="text-[11px] text-gray-500">
                                            Today billed: {formatCurrency(safeMetrics.today_billed)} ({safeMetrics.today_invoices_count ?? 0} bills) · Pending dues: {formatCurrency(safeMetrics.total_due_amount)}
                                        </p>
                                    </div>
                                    <Link
                                        href={safeRoute('admin.invoices.index')}
                                        className="text-xs font-semibold text-primary-700 hover:text-primary-800"
                                    >
                                        All Bills →
                                    </Link>
                                </div>

                                <div className="space-y-3">
                                    {safeRecentInvoices.length ? (
                                        safeRecentInvoices.map((inv) => (
                                            <div key={inv.id} className="flex items-center justify-between gap-2 border-b border-gray-100 pb-2.5 last:border-b-0 last:pb-0">
                                                <div className="min-w-0">
                                                    <Link
                                                        href={safeRoute('admin.invoices.show', inv.id)}
                                                        className="text-xs font-bold text-gray-900 hover:text-primary-700"
                                                    >
                                                        {inv.invoice_number}
                                                        {inv.patient_name ? ` — ${inv.patient_name}` : ''}
                                                    </Link>
                                                    <p className="text-[11px] text-gray-500">
                                                        {formatDate(inv.invoice_date)} · Paid {formatCurrency(inv.paid_amount)} of {formatCurrency(inv.total_amount)}
                                                    </p>
                                                </div>
                                                <div className="flex items-center gap-2 shrink-0">
                                                    {inv.due_amount > 0 && (
                                                        <span className="text-[11px] font-bold text-rose-700">
                                                            Due {formatCurrency(inv.due_amount)}
                                                        </span>
                                                    )}
                                                    <StatusPill status={inv.status} />
                                                </div>
                                            </div>
                                        ))
                                    ) : (
                                        <p className="p-4 text-center text-xs text-gray-500">No invoices recorded yet.</p>
                                    )}
                                </div>
                            </section>
                        )}

                        {inventory_metrics && (
                            <section className="bg-white p-5 rounded-xl border border-gray-200 shadow-2xs space-y-4">
                                <div className="flex items-center justify-between border-b border-gray-100 pb-3">
                                    <div>
                                        <h3 className="text-sm font-bold text-gray-900 flex items-center gap-1.5">
                                            <span>📦</span> Pharmacy Stock &amp; Expiry Watchlist
                                        </h3>
                                        <p className="text-[11px] text-gray-500">
                                            Stock value: {formatCurrency(inventory_metrics.total_selling_value)} · {inventory_metrics.out_of_stock_count ?? 0} out of stock
                                        </p>
                                    </div>
                                    <div className="flex items-center gap-2">
                                        {(inventory_metrics.low_stock_count || 0) > 0 && (
                                            <a
                                                href={safeRoute('admin.inventory.purchase_order_draft')}
                                                className="text-[11px] font-semibold text-amber-800 bg-amber-50 hover:bg-amber-100 px-2 py-0.5 rounded border border-amber-200"
                                            >
                                                PO Draft CSV
                                            </a>
                                        )}
                                        <Link
                                            href={safeRoute('admin.inventory.index')}
                                            className="text-xs font-semibold text-primary-700 hover:text-primary-800"
                                        >
                                            Inventory →
                                        </Link>
                                    </div>
                                </div>

                                <div className="space-y-2.5">
                                    {lowStockItems.length > 0 || expiringItems.length > 0 ? (
                                        <>
                                            {lowStockItems.slice(0, 3).map((batch) => (
                                                <div key={`low-${batch.id}`} className="flex items-center justify-between gap-2 border-b border-gray-100 pb-2 last:border-b-0">
                                                    <div className="min-w-0">
                                                        <p className="text-xs font-bold text-gray-900 truncate">{batch.item_name}</p>
                                                        <p className="text-[11px] text-gray-500">Batch: {batch.batch_number}</p>
                                                    </div>
                                                    <span className="shrink-0 rounded-full bg-amber-100 px-2.5 py-0.5 text-[11px] font-bold text-amber-800">
                                                        Low: {batch.current_quantity} {batch.unit}
                                                    </span>
                                                </div>
                                            ))}
                                            {expiringItems.slice(0, 3).map((batch) => (
                                                <div key={`exp-${batch.id}`} className="flex items-center justify-between gap-2 border-b border-gray-100 pb-2 last:border-b-0">
                                                    <div className="min-w-0">
                                                        <p className="text-xs font-bold text-gray-900 truncate">{batch.item_name}</p>
                                                        <p className="text-[11px] text-gray-500">Batch: {batch.batch_number}</p>
                                                    </div>
                                                    <span className="shrink-0 rounded-full bg-rose-100 px-2.5 py-0.5 text-[11px] font-bold text-rose-700">
                                                        Exp: {formatDate(batch.expiry_date)}
                                                    </span>
                                                </div>
                                            ))}
                                        </>
                                    ) : (
                                        <p className="p-4 text-center text-xs text-emerald-700 bg-emerald-50/50 rounded-lg border border-emerald-100">
                                            ✓ All {inventory_metrics.total_batches ?? 0} active batches are healthy and stocked.
                                        </p>
                                    )}
                                </div>
                            </section>
                        )}
                    </div>
                )}

                {/* Bottom Activity Feed: Recent Appointments, Consultations & Top Remedies */}
                {(access.appointments || access.visits || access.top_medicines) && (
                    <div className="grid grid-cols-1 xl:grid-cols-3 gap-6">
                        {access.appointments && (
                            <section className="bg-white p-5 rounded-xl border border-gray-200 shadow-2xs space-y-4">
                                <div className="flex items-center justify-between border-b border-gray-100 pb-3">
                                    <h3 className="text-sm font-bold text-gray-900 flex items-center gap-1.5">
                                        <span>📅</span> Recent Appointments
                                    </h3>
                                    <Link
                                        href={safeRoute('admin.appointment_requests.index')}
                                        className="text-xs font-semibold text-primary-700 hover:text-primary-800"
                                    >
                                        All →
                                    </Link>
                                </div>
                                <div className="space-y-3">
                                    {safeRecentRequests.length ? (
                                        safeRecentRequests.map((request) => (
                                            <div key={request.id} className="border-b border-gray-100 pb-3 last:border-b-0 last:pb-0">
                                                <div className="flex items-start justify-between gap-2">
                                                    <div>
                                                        <p className="text-xs font-bold text-gray-900">{request.name}</p>
                                                        <p className="text-[11px] text-gray-500 font-mono">{request.phone}</p>
                                                    </div>
                                                    <StatusPill status={request.status} />
                                                </div>
                                                <p className="mt-1 text-[11px] text-gray-600">
                                                    {formatDate(request.preferred_date)} {formatTime(request.preferred_time)}
                                                </p>
                                            </div>
                                        ))
                                    ) : (
                                        <p className="p-4 text-center text-xs text-gray-500">No appointment requests yet.</p>
                                    )}
                                </div>
                            </section>
                        )}

                        {access.visits && (
                            <section className="bg-white p-5 rounded-xl border border-gray-200 shadow-2xs space-y-4">
                                <div className="flex items-center justify-between border-b border-gray-100 pb-3">
                                    <h3 className="text-sm font-bold text-gray-900 flex items-center gap-1.5">
                                        <span>🩺</span> Recent Consultations
                                    </h3>
                                    <Link
                                        href={safeRoute('admin.visits.index')}
                                        className="text-xs font-semibold text-primary-700 hover:text-primary-800"
                                    >
                                        All →
                                    </Link>
                                </div>
                                <div className="space-y-3">
                                    {safeRecentVisits.length ? (
                                        safeRecentVisits.map((visit) => (
                                            <div key={visit.id} className="border-b border-gray-100 pb-3 last:border-b-0 last:pb-0">
                                                <div className="flex items-start justify-between gap-2">
                                                    <div>
                                                        {access.patients ? (
                                                            <Link
                                                                href={safeRoute('admin.visits.show', visit.id)}
                                                                className="text-xs font-bold text-gray-900 hover:text-primary-700"
                                                            >
                                                                {visit.patient?.name ?? 'Unknown patient'}
                                                            </Link>
                                                        ) : (
                                                            <p className="text-xs font-bold text-gray-900">Patient details restricted</p>
                                                        )}
                                                        <p className="text-[11px] text-gray-500">
                                                            {access.patients ? formatPatientNo(visit.patient) : 'Visit'} • {formatDate(visit.visit_date)}
                                                        </p>
                                                    </div>
                                                    <StatusPill status={visit.status} />
                                                </div>
                                                {visit.chief_complaint && (
                                                    <p className="mt-1 text-[11px] text-gray-600 line-clamp-1">{visit.chief_complaint}</p>
                                                )}
                                            </div>
                                        ))
                                    ) : (
                                        <p className="p-4 text-center text-xs text-gray-500">No visits recorded yet.</p>
                                    )}
                                </div>
                            </section>
                        )}

                        {access.top_medicines && (
                            <section className="bg-white p-5 rounded-xl border border-gray-200 shadow-2xs space-y-4">
                                <div className="flex items-center justify-between border-b border-gray-100 pb-3">
                                    <div>
                                        <h3 className="text-sm font-bold text-gray-900 flex items-center gap-1.5">
                                            <span>💊</span> Top Prescribed Remedies
                                        </h3>
                                        <p className="text-xs text-gray-500 mt-0.5">Last 30 days trends</p>
                                    </div>
                                    <Link
                                        href={safeRoute('admin.medicines.index')}
                                        className="text-xs font-semibold text-primary-700 hover:text-primary-800"
                                    >
                                        Formulary →
                                    </Link>
                                </div>

                                <div className="space-y-3">
                                    {safeTopMedicines.length ? (
                                        safeTopMedicines.map((item) => (
                                            <div key={item.medicine_id} className="space-y-1">
                                                <div className="flex items-center justify-between text-xs">
                                                    <div>
                                                        <span className="font-bold text-gray-900">{item.name}</span>
                                                        {item.potency && <span className="ml-1 text-[11px] text-primary-700 font-semibold">({item.potency})</span>}
                                                    </div>
                                                    <span className="font-bold text-gray-800">{item.count}</span>
                                                </div>
                                                <div className="h-1.5 overflow-hidden rounded-full bg-gray-100">
                                                    <div
                                                        className="h-full rounded-full bg-primary-600"
                                                        style={{ width: `${(item.count / top_medicine_max) * 100}%` }}
                                                    />
                                                </div>
                                            </div>
                                        ))
                                    ) : (
                                        <p className="p-4 text-center text-xs text-gray-500">No prescription data for the last 30 days.</p>
                                    )}
                                </div>
                            </section>
                        )}
                    </div>
                )}
            </div>
        </AuthenticatedLayout>
    );
}
