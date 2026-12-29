import React, { useState } from 'react';
import { Head, Link, usePage } from '@inertiajs/react';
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

function formatCompactCurrency(amount) {
    const num = Number(amount || 0);
    if (num >= 100000) return `৳${(num / 1000).toFixed(0)}k`;
    if (num >= 1000) return `৳${(num / 1000).toFixed(1).replace(/\.0$/, '')}k`;
    return `৳${num.toLocaleString(undefined, { maximumFractionDigits: 0 })}`;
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
        <span className={`rounded-full px-2.5 py-0.5 text-[11px] font-semibold capitalize whitespace-nowrap ${statusBadge[status] ?? 'bg-gray-100 text-gray-700'}`}>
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

function getLauncherGridClass(count) {
    if (count <= 1) return 'grid-cols-1 sm:max-w-xs';
    if (count === 2) return 'grid-cols-2 md:grid-cols-2';
    if (count === 3) return 'grid-cols-2 sm:grid-cols-3';
    if (count === 4) return 'grid-cols-2 md:grid-cols-2 lg:grid-cols-4';
    if (count === 5) return 'grid-cols-2 md:grid-cols-3 lg:grid-cols-5';
    if (count === 6) return 'grid-cols-2 md:grid-cols-3 xl:grid-cols-6';
    if (count <= 8) return 'grid-cols-2 md:grid-cols-2 lg:grid-cols-4';
    return 'grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5';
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
    const locale = usePage()?.props?.locale || 'en';
    const displayClinicName = locale === 'bn' && clinic_name_bn ? clinic_name_bn : clinic_name;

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

    const isAllopathyOnly = practice_type === 'allopathy' || practice_type === 'general_practice';
    const isDualPractice = practice_type === 'integrative_dual' || practice_type === 'dual';
    const isHomeopathyOnly = !isAllopathyOnly && !isDualPractice;

    const lowStockItems = Array.isArray(inventory_metrics?.low_stock_items) ? inventory_metrics.low_stock_items : [];
    const expiringItems = Array.isArray(inventory_metrics?.expiring_items) ? inventory_metrics.expiring_items : [];
    const totalAlerts = (inventory_metrics?.low_stock_count || 0) + (inventory_metrics?.expiring_soon_count || 0) + (inventory_metrics?.expired_count || 0);

    const demoTotal = patient_demographics
        ? (patient_demographics.male || 0) + (patient_demographics.female || 0) + (patient_demographics.other || 0)
        : 0;

    const canCreateVisit = Boolean(access.visits_create ?? (can('visits.create') && can('clinical_records.view')));
    const canUpdateVisit = Boolean(access.visits_update ?? (can('visits.update') && can('clinical_records.view')));
    const canManageQueue = Boolean(access.queue_manage ?? can('queue.manage'));
    const canOpenWorkbench = Boolean(access.queue && (canCreateVisit || canManageQueue));
    const canCreatePatient = Boolean(access.patients_create ?? can('patients.create'));
    const canCreateBilling = Boolean(access.billing_create ?? can('billing.create'));
    const canCreateAppointment = Boolean(access.appointments_create ?? can('appointments.create'));
    const canAccessReports = Boolean(access.reports_access ?? (can('reports.view') && can('clinical_records.view') && can('patients.view') && can('visits.view')));
    const canAccessSettings = Boolean(access.clinic_settings);
    const canAccessCalendar = Boolean(access.calendar ?? can('calendar.view'));
    const canAccessInventory = Boolean(access.inventory ?? can('inventory.view'));
    const canCreateInventory = Boolean(access.inventory_create ?? can('inventory.create'));
    const canAccessCommunications = Boolean(access.communications ?? can('communications.view'));

    const showHomeoCatalog = !isAllopathyOnly && (access.medicines || access.symptoms || access.repertory);
    const showPharmaCatalog = (isAllopathyOnly || isDualPractice || (!access.medicines && !access.symptoms)) && (access.pharmaceuticals || access.lab_investigations);
    const showCatalogPanel = showHomeoCatalog || showPharmaCatalog || access.doctors;

    const attentionItems = [];
    if (access.visits && (safeMetrics.draft_visits || 0) > 0) {
        attentionItems.push({
            key: 'draft_visits',
            tone: 'bg-orange-50 text-orange-800 border-orange-200 hover:bg-orange-100',
            text: `📝 ${safeMetrics.draft_visits} unfinalized draft visit(s)`,
            href: safeRoute('admin.visits.index', { status: 'draft' }),
        });
    }
    if (access.visits && (safeMetrics.follow_ups_due_today || 0) > 0) {
        attentionItems.push({
            key: 'follow_ups_today',
            tone: 'bg-amber-50 text-amber-800 border-amber-200 hover:bg-amber-100',
            text: `🔔 ${safeMetrics.follow_ups_due_today} follow-up(s) due today`,
            href: '#follow-ups-section',
            anchor: true,
        });
    }
    if (access.billing && access.visits && (safeMetrics.unbilled_visits_today || 0) > 0) {
        attentionItems.push({
            key: 'unbilled_visits',
            tone: 'bg-purple-50 text-purple-800 border-purple-200 hover:bg-purple-100',
            text: `🧾 ${safeMetrics.unbilled_visits_today} finalized visit(s) unbilled today`,
            href: safeRoute('admin.visits.index'),
        });
    }
    if (access.billing && (safeMetrics.due_invoices_count || 0) > 0) {
        attentionItems.push({
            key: 'due_invoices',
            tone: 'bg-rose-50 text-rose-800 border-rose-200 hover:bg-rose-100',
            text: `💳 ${safeMetrics.due_invoices_count} due invoice(s) (${formatCurrency(safeMetrics.total_due_amount)})`,
            href: safeRoute('admin.invoices.index', { status: 'due' }),
        });
    }
    if (inventory_metrics && totalAlerts > 0) {
        attentionItems.push({
            key: 'stock_alerts',
            tone: 'bg-amber-50 text-amber-900 border-amber-300 hover:bg-amber-100',
            text: `📦 Stock alerts: ${inventory_metrics.low_stock_count || 0} low · ${inventory_metrics.expiring_soon_count || 0} expiring · ${inventory_metrics.expired_count || 0} expired`,
            href: safeRoute('admin.inventory.index', inventory_metrics.low_stock_count > 0 ? { stock_level: 'low_stock' } : { expiry_status: '30_days' }),
        });
    }
    if (canAccessCommunications && (safeMetrics.failed_notifications_count || 0) > 0) {
        attentionItems.push({
            key: 'failed_notifications',
            tone: 'bg-rose-50 text-rose-800 border-rose-200 hover:bg-rose-100',
            text: `📨 ${safeMetrics.failed_notifications_count} failed SMS notification(s) today`,
            href: safeRoute('admin.communications.index', { status: 'failed' }),
        });
    }

    const launchers = [
        canCreateVisit && {
            key: 'new_visit',
            href: safeRoute('admin.visits.create'),
            cardClass: 'bg-emerald-50 hover:bg-emerald-100/80 border-emerald-200 text-emerald-800',
            iconClass: 'bg-emerald-600 text-white',
            subClass: 'text-emerald-600',
            icon: '➕',
            title: 'New Visit',
            subtitle: 'প্রেসক্রিপশন',
        },
        canManageQueue && {
            key: 'issue_token',
            href: safeRoute('admin.queue.tokens.create'),
            cardClass: 'bg-sky-50 hover:bg-sky-100/80 border-sky-200 text-sky-800',
            iconClass: 'bg-sky-600 text-white',
            subClass: 'text-sky-600',
            icon: '🎫',
            title: 'Issue Token',
            subtitle: 'টোকেন প্রদান',
        },
        access.queue && canCreateVisit && {
            key: 'workbench',
            href: safeRoute('admin.queue.workbench'),
            cardClass: 'bg-teal-50 hover:bg-teal-100/80 border-teal-200 text-teal-800',
            iconClass: 'bg-teal-600 text-white',
            subClass: 'text-teal-600',
            icon: '🩺',
            title: 'Workbench',
            subtitle: 'চেম্বার কিউ',
        },
        canCreatePatient && {
            key: 'new_patient',
            href: safeRoute('admin.patients.create'),
            cardClass: 'bg-blue-50 hover:bg-blue-100/80 border-blue-200 text-blue-800',
            iconClass: 'bg-blue-600 text-white',
            subClass: 'text-blue-600',
            icon: '👤',
            title: 'New Patient',
            subtitle: 'রোগী নিবন্ধন',
        },
        canCreateBilling && {
            key: 'pos_billing',
            href: safeRoute('admin.invoices.create'),
            cardClass: 'bg-purple-50 hover:bg-purple-100/80 border-purple-200 text-purple-800',
            iconClass: 'bg-purple-600 text-white',
            subClass: 'text-purple-600',
            icon: '🧾',
            title: 'POS Billing',
            subtitle: 'নগদ বিক্রয়',
        },
        access.billing && {
            key: 'cash_register',
            href: safeRoute('admin.billing.cash_register'),
            cardClass: 'bg-violet-50 hover:bg-violet-100/80 border-violet-200 text-violet-800',
            iconClass: 'bg-violet-600 text-white',
            subClass: 'text-violet-600',
            icon: '💵',
            title: 'Cash Register',
            subtitle: 'দৈনিক ক্যাশ',
        },
        canCreateAppointment && {
            key: 'book_slot',
            href: safeRoute('admin.appointment_requests.create'),
            cardClass: 'bg-rose-50 hover:bg-rose-100/80 border-rose-200 text-rose-800',
            iconClass: 'bg-rose-600 text-white',
            subClass: 'text-rose-600',
            icon: '📅',
            title: 'Book Slot',
            subtitle: 'অ্যাপয়েন্টমেন্ট',
        },
        canAccessCalendar && {
            key: 'calendar',
            href: safeRoute('admin.calendar.index'),
            cardClass: 'bg-cyan-50 hover:bg-cyan-100/80 border-cyan-200 text-cyan-800',
            iconClass: 'bg-cyan-600 text-white',
            subClass: 'text-cyan-600',
            icon: '📆',
            title: 'Calendar',
            subtitle: 'ডাক্তার শিডিউল',
        },
        canCreateInventory && {
            key: 'receive_stock',
            href: safeRoute('admin.inventory.create'),
            cardClass: 'bg-amber-50 hover:bg-amber-100/80 border-amber-200 text-amber-800',
            iconClass: 'bg-amber-600 text-white',
            subClass: 'text-amber-700',
            icon: '📥',
            title: 'Receive Stock',
            subtitle: 'স্টক এন্ট্রি',
        },
        canAccessInventory && !canCreateInventory && {
            key: 'inventory',
            href: safeRoute('admin.inventory.index'),
            cardClass: 'bg-amber-50 hover:bg-amber-100/80 border-amber-200 text-amber-800',
            iconClass: 'bg-amber-600 text-white',
            subClass: 'text-amber-700',
            icon: '📦',
            title: 'Inventory',
            subtitle: 'ফার্মেসি স্টক',
        },
        canAccessCommunications && !canCreateVisit && {
            key: 'communications',
            href: safeRoute('admin.communications.index'),
            cardClass: 'bg-teal-50 hover:bg-teal-100/80 border-teal-200 text-teal-800',
            iconClass: 'bg-teal-600 text-white',
            subClass: 'text-teal-600',
            icon: '💬',
            title: 'SMS Logs',
            subtitle: 'বার্তা কেন্দ্র',
        },
        canAccessReports && {
            key: 'reports',
            href: safeRoute('admin.reports.index'),
            cardClass: 'bg-indigo-50 hover:bg-indigo-100/80 border-indigo-200 text-indigo-800',
            iconClass: 'bg-indigo-600 text-white',
            subClass: 'text-indigo-600',
            icon: '📊',
            title: 'Reports',
            subtitle: 'ক্লিনিক্যাল রিপোর্ট',
        },
    ].filter(Boolean);

    const kpiCount = [
        access.queue,
        access.visits,
        access.appointments,
        access.billing,
        Boolean(inventory_metrics),
        access.patients,
    ].filter(Boolean).length;

    const activeOpsCount = [access.queue, access.visits, access.doctors].filter(Boolean).length;
    const activityCardsCount = [access.patients, access.appointments, access.visits, access.top_medicines].filter(Boolean).length;
    const activityGridClass =
        activityCardsCount >= 4
            ? 'grid-cols-1 md:grid-cols-2 2xl:grid-cols-4'
            : activityCardsCount === 3
            ? 'grid-cols-1 md:grid-cols-2 xl:grid-cols-3'
            : activityCardsCount === 2
            ? 'grid-cols-1 lg:grid-cols-2'
            : 'grid-cols-1';

    return (
        <AuthenticatedLayout>
            <Head title="Executive Command Dashboard (ক্লিনিক ড্যাশবোর্ড)" />

            <div className="max-w-7xl mx-auto space-y-6">
                {/* 1. RemediQ Standard PageHeader with Live Clinic Status */}
                <PageHeader
                    title={`${displayClinicName} — Command Center`}
                    subtitle={
                        clinic_name_bn && locale !== 'bn'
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
                            {canAccessSettings ? (
                                <Link
                                    href={safeRoute('admin.settings.edit')}
                                    className={`px-3 py-1 rounded-full text-xs font-bold border shadow-2xs hover:opacity-90 transition inline-flex items-center gap-1 ${practiceBadge.color}`}
                                    title="Switch Clinic Practice Mode (Homeopathy / Allopathy / Dual)"
                                >
                                    <span>{practiceBadge.label}</span>
                                    <span className="text-[10px] opacity-75">✎</span>
                                </Link>
                            ) : (
                                <span className={`px-3 py-1 rounded-full text-xs font-bold border shadow-2xs ${practiceBadge.color}`}>
                                    {practiceBadge.label}
                                </span>
                            )}
                            {canAccessSettings && (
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

                {/* 2. Clinical 1-Click Fast-Launch Action Strip (Balanced Row Grid) */}
                {launchers.length > 0 && (
                    <div className="bg-white rounded-xl p-3 border border-gray-200 shadow-2xs">
                        <div className="text-[11px] font-bold text-gray-400 uppercase tracking-wider mb-2 px-1 flex flex-wrap items-center justify-between gap-2">
                            <span className="flex items-center gap-1.5">
                                <span>⚡</span> 1-Click Clinical Action Launchers (দ্রুত অ্যাকশন লঞ্চার)
                            </span>
                            {clinic_status?.default_fee > 0 && (
                                <span className="text-[11px] font-semibold text-gray-500 normal-case">
                                    Default Visit Fee: <span className="text-gray-800 font-bold">{formatCurrency(clinic_status.default_fee)}</span>
                                </span>
                            )}
                        </div>
                        <div className={`grid ${getLauncherGridClass(launchers.length)} gap-2`}>
                            {launchers.map((item) => (
                                <Link
                                    key={item.key}
                                    href={item.href}
                                    className={`flex items-center gap-2.5 p-2.5 rounded-lg border text-xs font-bold transition shadow-2xs group ${item.cardClass}`}
                                >
                                    <span className={`w-7 h-7 rounded-md flex items-center justify-center text-sm shadow-2xs group-hover:scale-105 transition shrink-0 ${item.iconClass}`}>
                                        {item.icon}
                                    </span>
                                    <div className="min-w-0">
                                        <div className="font-bold truncate">{item.title}</div>
                                        <div className={`text-[10px] font-normal truncate ${item.subClass}`}>{item.subtitle}</div>
                                    </div>
                                </Link>
                            ))}
                        </div>
                    </div>
                )}

                {/* 3. Operational Attention / Bottleneck Strip */}
                {attentionItems.length > 0 && (
                    <div className="bg-white rounded-xl px-3.5 py-2.5 border border-amber-200/80 shadow-2xs flex flex-wrap items-center gap-2">
                        <span className="text-[11px] font-bold uppercase tracking-wider text-amber-800 mr-1">
                            Action Needed:
                        </span>
                        {attentionItems.map((alert) =>
                            alert.anchor ? (
                                <a
                                    key={alert.key}
                                    href={alert.href}
                                    className={`inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold border transition ${alert.tone}`}
                                >
                                    {alert.text}
                                </a>
                            ) : (
                                <Link
                                    key={alert.key}
                                    href={alert.href}
                                    className={`inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold border transition ${alert.tone}`}
                                >
                                    {alert.text} →
                                </Link>
                            )
                        )}
                    </div>
                )}

                {/* 4. Executive Operational KPI Ribbon (Sidebar-aware breakpoints) */}
                {kpiCount > 0 && (
                    <section
                        className={`grid grid-cols-2 md:grid-cols-2 lg:grid-cols-3 ${kpiCount >= 6 ? 'xl:grid-cols-6' : kpiCount >= 4 ? 'xl:grid-cols-4' : `xl:grid-cols-${kpiCount}`} gap-3`}
                        aria-label="Executive Operational Ribbon"
                    >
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
                                href={safeRoute('admin.invoices.index', (safeMetrics.due_invoices_count || 0) > 0 ? { status: 'due' } : undefined)}
                                className="bg-white p-3.5 rounded-xl border border-purple-200 shadow-2xs hover:shadow-xs transition flex flex-col justify-between"
                            >
                                <div className="text-[11px] font-semibold text-purple-700 uppercase tracking-wider">
                                    Today Revenue 💰
                                </div>
                                <div className="text-xl font-bold text-purple-900 mt-1 truncate">
                                    {formatCurrency(safeMetrics.today_revenue)}
                                </div>
                                <div className="text-[10px] text-purple-700 mt-0.5 leading-tight">
                                    {safeMetrics.today_cash_collected > 0 && Number(safeMetrics.today_cash_collected) !== Number(safeMetrics.today_revenue)
                                        ? `${formatCurrency(safeMetrics.today_cash_collected)} drawer · `
                                        : `${formatCurrency(safeMetrics.month_revenue)} month · `}
                                    {safeMetrics.due_invoices_count ?? 0} due ({formatCurrency(safeMetrics.total_due_amount)})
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
                )}

                {/* 5. Active Chamber Operations Row (Live Queue, Scheduled Follow-Ups & Today's Doctors First!) */}
                {activeOpsCount > 0 && (
                    <div className={`grid grid-cols-1 ${activeOpsCount >= 3 ? 'lg:grid-cols-2 xl:grid-cols-3' : activeOpsCount === 2 ? 'lg:grid-cols-2' : ''} gap-6`}>
                        {access.queue && (
                            <section className="bg-white p-5 rounded-xl border border-gray-200 shadow-2xs flex flex-col justify-between space-y-4">
                                <div className="flex flex-wrap items-center justify-between gap-2 border-b border-gray-100 pb-3">
                                    <div>
                                        <h3 className="text-sm font-bold text-gray-900 flex items-center gap-1.5">
                                            <span>🎫</span> Live Chamber Queue
                                        </h3>
                                        <p className="text-[11px] text-gray-500">
                                            {safeMetrics.total_queue_today ?? 0} tokens issued today
                                        </p>
                                    </div>
                                    <div className="flex flex-wrap items-center gap-1.5">
                                        {canOpenWorkbench && (
                                            <Link
                                                href={safeRoute('admin.queue.workbench')}
                                                className="whitespace-nowrap text-[11px] font-semibold text-teal-700 hover:text-teal-800 bg-teal-50 px-2 py-0.5 rounded border border-teal-200"
                                            >
                                                Workbench
                                            </Link>
                                        )}
                                        <Link
                                            href={safeRoute('admin.queue.display')}
                                            className="whitespace-nowrap text-[11px] font-semibold text-sky-700 hover:text-sky-800 bg-sky-50 px-2 py-0.5 rounded border border-sky-200"
                                        >
                                            TV Display
                                        </Link>
                                        <Link
                                            href={safeRoute('admin.queue.index')}
                                            className="whitespace-nowrap text-xs font-semibold text-primary-700 hover:text-primary-800"
                                        >
                                            Queue →
                                        </Link>
                                    </div>
                                </div>

                                <div className="flex-1 flex flex-col justify-center space-y-3">
                                    {safeLiveQueue.length ? (
                                        safeLiveQueue.map((token) => (
                                            <div key={token.id} className="flex items-center justify-between gap-2 border-b border-gray-100 pb-2.5 last:border-b-0 last:pb-0">
                                                <div className="flex items-center gap-2.5 min-w-0">
                                                    <span className="px-2 py-1 rounded-md bg-slate-900 text-white font-mono text-xs font-bold shrink-0">
                                                        {token.token_code}
                                                    </span>
                                                    <div className="min-w-0">
                                                        {access.patients && token.patient_id ? (
                                                            <Link
                                                                href={safeRoute('admin.patients.show', token.patient_id)}
                                                                className="text-xs font-bold text-gray-900 hover:text-primary-700 truncate block"
                                                            >
                                                                {token.patient_name}
                                                            </Link>
                                                        ) : (
                                                            <p className="text-xs font-bold text-gray-900 truncate">{token.patient_name}</p>
                                                        )}
                                                        <p className="text-[11px] text-gray-500 truncate">
                                                            {token.doctor_name || 'Assigned Doctor'}{token.service_room ? ` • ${token.service_room}` : ''}
                                                        </p>
                                                    </div>
                                                </div>
                                                <div className="flex items-center gap-1.5 shrink-0">
                                                    {canCreateVisit && token.patient_id && (token.status === 'calling' || token.status === 'in_consultation') && (
                                                        <Link
                                                            href={safeRoute('admin.visits.create', {
                                                                patient_id: token.patient_id,
                                                                token_id: token.id,
                                                                ...(token.doctor_id ? { doctor_id: token.doctor_id } : {}),
                                                            })}
                                                            className="rounded bg-emerald-600 px-2 py-0.5 text-[10px] font-bold text-white hover:bg-emerald-700 transition whitespace-nowrap"
                                                        >
                                                            + Visit
                                                        </Link>
                                                    )}
                                                    <StatusPill status={token.status} />
                                                </div>
                                            </div>
                                        ))
                                    ) : (
                                        <div className="py-5 text-center space-y-2.5 bg-slate-50/70 rounded-lg border border-dashed border-slate-200">
                                            <p className="text-xs text-gray-500">Waiting room is currently clear.</p>
                                            {canManageQueue && (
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

                        {access.visits && (
                            <section id="follow-ups-section" className="bg-white p-5 rounded-xl border border-gray-200 shadow-2xs flex flex-col justify-between space-y-4">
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
                                        className="text-xs font-semibold text-primary-700 hover:text-primary-800 whitespace-nowrap"
                                    >
                                        Visits →
                                    </Link>
                                </div>

                                <div className="flex-1 flex flex-col justify-center space-y-3">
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
                                                            {visit.doctor_name ? ` · ${visit.doctor_name}` : ''}
                                                        </p>
                                                        {access.patients && visit.patient?.phone && (
                                                            <a
                                                                href={`tel:${visit.patient.phone}`}
                                                                className="inline-block mt-0.5 text-[11px] font-mono text-primary-700 hover:underline"
                                                            >
                                                                📞 {visit.patient.phone}
                                                            </a>
                                                        )}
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
                                        <p className="py-6 text-center text-xs text-gray-500 bg-slate-50/70 rounded-lg border border-dashed border-slate-200">
                                            No follow-ups scheduled for the next 7 days.
                                        </p>
                                    )}
                                </div>
                            </section>
                        )}

                        {access.doctors && (
                            <section className="bg-white p-5 rounded-xl border border-gray-200 shadow-2xs flex flex-col justify-between space-y-4 lg:col-span-2 xl:col-span-1">
                                <div className="flex items-center justify-between border-b border-gray-100 pb-3">
                                    <div>
                                        <h3 className="text-sm font-bold text-gray-900 flex items-center gap-1.5">
                                            <span>👨‍⚕️</span> Doctors Today
                                        </h3>
                                        <p className="text-[11px] text-gray-500">{clinic_status?.day_name ?? 'Today'} Chamber Roster</p>
                                    </div>
                                    <Link
                                        href={safeRoute(canAccessCalendar ? 'admin.doctor_schedules.index' : 'admin.doctors.index')}
                                        className="text-xs font-semibold text-primary-700 hover:text-primary-800 whitespace-nowrap"
                                    >
                                        {canAccessCalendar ? 'Schedules →' : 'Doctors →'}
                                    </Link>
                                </div>

                                <div className="flex-1 flex flex-col justify-center space-y-2.5">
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
                                                <div className="flex items-center gap-1.5 shrink-0">
                                                    {access.queue && (doc.waiting_count ?? 0) > 0 && (
                                                        <span className="px-2 py-0.5 rounded-full text-[10px] font-bold bg-sky-50 text-sky-700 border border-sky-200">
                                                            {doc.waiting_count} Q
                                                        </span>
                                                    )}
                                                    <span
                                                        className={`px-2 py-0.5 rounded-full text-[10px] font-bold whitespace-nowrap ${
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
                                            </div>
                                        ))
                                    ) : (
                                        <p className="py-6 text-center text-xs text-gray-500 bg-slate-50/70 rounded-lg border border-dashed border-slate-200">
                                            No active doctors found.
                                        </p>
                                    )}
                                </div>
                            </section>
                        )}
                    </div>
                )}

                {/* 6. Balanced Pulse & Triage Row (1 chart card paired with 1 triage card — zero empty chart voids) */}
                {(access.visits || access.billing || access.appointments) && (
                    <div className="grid grid-cols-1 lg:grid-cols-3 gap-6">
                        {(access.visits || access.billing) && (
                            <section className={`bg-white p-5 rounded-xl border border-gray-200 shadow-2xs space-y-4 ${access.appointments ? 'lg:col-span-2' : 'lg:col-span-3'}`}>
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
                                            className="text-xs font-semibold text-primary-700 hover:text-primary-800 whitespace-nowrap"
                                        >
                                            {pulseTab === 'revenue' && access.billing ? 'Cash Register →' : 'View All Visits →'}
                                        </Link>
                                    </div>
                                </div>

                                {pulseTab === 'revenue' && access.billing ? (
                                    <div className="flex h-44 items-end gap-1.5 sm:gap-3 pt-2">
                                        {safeWeeklyRevenue.map((day) => (
                                            <div key={day.date} className="flex h-full flex-1 min-w-0 flex-col items-center justify-end gap-1.5">
                                                <div className="flex h-32 w-full items-end rounded-lg bg-purple-50/60 p-1">
                                                    <div
                                                        className="w-full rounded-md bg-purple-600 transition-all hover:bg-purple-700"
                                                        style={{ height: `${Math.max((day.revenue / maxWeeklyRevenue) * 100, day.revenue ? 15 : 6)}%` }}
                                                        title={`${formatCurrency(day.revenue)} paid (${formatCurrency(day.billed)} billed) on ${day.date}`}
                                                    />
                                                </div>
                                                <div className="text-center w-full truncate">
                                                    <p className="text-[10px] sm:text-[11px] font-bold text-gray-900 truncate sm:hidden">{formatCompactCurrency(day.revenue)}</p>
                                                    <p className="hidden sm:block text-[11px] font-bold text-gray-900 truncate">{formatCurrency(day.revenue)}</p>
                                                    <p className="text-[10px] font-medium text-gray-500">{day.label}</p>
                                                </div>
                                            </div>
                                        ))}
                                    </div>
                                ) : (
                                    <div className="flex h-44 items-end gap-1.5 sm:gap-3 pt-2">
                                        {safeWeeklyVisits.map((day) => (
                                            <div key={day.date} className="flex h-full flex-1 min-w-0 flex-col items-center justify-end gap-1.5">
                                                <div className="flex h-32 w-full items-end rounded-lg bg-gray-50 p-1">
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

                        {access.appointments && (
                            <section className={`bg-white p-5 rounded-xl border border-gray-200 shadow-2xs space-y-4 ${(access.visits || access.billing) ? '' : 'lg:col-span-3'}`}>
                                <div className="flex items-center justify-between border-b border-gray-100 pb-3">
                                    <div>
                                        <h3 className="text-sm font-bold text-gray-900 flex items-center gap-1.5">
                                            <span>📅</span> Appointments Triage
                                        </h3>
                                        <p className="text-xs text-gray-500 mt-0.5">{appointmentTotal} total enquiries</p>
                                    </div>
                                    <Link
                                        href={safeRoute('admin.appointment_requests.index')}
                                        className="text-xs font-semibold text-primary-700 hover:text-primary-800 whitespace-nowrap"
                                    >
                                        Manage →
                                    </Link>
                                </div>

                                <div className="space-y-3">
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
                    </div>
                )}

                {/* 7. Financial Activity & Pharmacy Watchlist Row */}
                {(access.billing || inventory_metrics) && (
                    <div className={`grid grid-cols-1 ${(access.billing && inventory_metrics) ? 'lg:grid-cols-2' : ''} gap-6`}>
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
                                        className="text-xs font-semibold text-primary-700 hover:text-primary-800 whitespace-nowrap"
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
                                <div className="flex flex-wrap items-center justify-between gap-2 border-b border-gray-100 pb-3">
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
                                                className="text-[11px] font-semibold text-amber-800 bg-amber-50 hover:bg-amber-100 px-2 py-0.5 rounded border border-amber-200 whitespace-nowrap"
                                            >
                                                PO Draft CSV
                                            </a>
                                        )}
                                        <Link
                                            href={safeRoute('admin.inventory.index')}
                                            className="text-xs font-semibold text-primary-700 hover:text-primary-800 whitespace-nowrap"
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

                {/* 8. Clinical Activity, Recent Patients & Top Remedies (Balanced 2x2 / 3x1 / 4x1 Grid) */}
                {activityCardsCount > 0 && (
                    <div className={`grid ${activityGridClass} gap-6`}>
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
                                        className="text-xs font-semibold text-primary-700 hover:text-primary-800 whitespace-nowrap"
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

                        {access.appointments && (
                            <section className="bg-white p-5 rounded-xl border border-gray-200 shadow-2xs space-y-4">
                                <div className="flex items-center justify-between border-b border-gray-100 pb-3">
                                    <h3 className="text-sm font-bold text-gray-900 flex items-center gap-1.5">
                                        <span>📅</span> Recent Appointments
                                    </h3>
                                    <Link
                                        href={safeRoute('admin.appointment_requests.index')}
                                        className="text-xs font-semibold text-primary-700 hover:text-primary-800 whitespace-nowrap"
                                    >
                                        All →
                                    </Link>
                                </div>
                                <div className="space-y-3">
                                    {safeRecentRequests.length ? (
                                        safeRecentRequests.map((request) => {
                                            const displayDate = request.scheduled_date || request.preferred_date;
                                            const displayTime = request.scheduled_time || request.preferred_time;
                                            return (
                                                <div key={request.id} className="border-b border-gray-100 pb-3 last:border-b-0 last:pb-0">
                                                    <div className="flex items-start justify-between gap-2">
                                                        <div className="min-w-0">
                                                            {access.appointments_update ? (
                                                                <Link
                                                                    href={safeRoute('admin.appointment_requests.edit', request.id)}
                                                                    className="text-xs font-bold text-gray-900 hover:text-primary-700 truncate block"
                                                                >
                                                                    {request.name}
                                                                </Link>
                                                            ) : (
                                                                <p className="text-xs font-bold text-gray-900 truncate">{request.name}</p>
                                                            )}
                                                            <a
                                                                href={`tel:${request.phone}`}
                                                                className="text-[11px] text-primary-700 hover:underline font-mono"
                                                            >
                                                                {request.phone}
                                                            </a>
                                                        </div>
                                                        <StatusPill status={request.status} />
                                                    </div>
                                                    <p className="mt-1 text-[11px] text-gray-600">
                                                        {request.scheduled_date ? 'Scheduled: ' : 'Preferred: '}
                                                        {formatDate(displayDate)} {formatTime(displayTime)}
                                                    </p>
                                                </div>
                                            );
                                        })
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
                                        className="text-xs font-semibold text-primary-700 hover:text-primary-800 whitespace-nowrap"
                                    >
                                        All →
                                    </Link>
                                </div>
                                <div className="space-y-3">
                                    {safeRecentVisits.length ? (
                                        safeRecentVisits.map((visit) => {
                                            const visitHref =
                                                visit.status === 'draft' && canUpdateVisit
                                                    ? safeRoute('admin.visits.edit', visit.id)
                                                    : safeRoute('admin.visits.show', visit.id);
                                            return (
                                                <div key={visit.id} className="border-b border-gray-100 pb-3 last:border-b-0 last:pb-0">
                                                    <div className="flex items-start justify-between gap-2">
                                                        <div className="min-w-0">
                                                            {access.patients ? (
                                                                <Link
                                                                    href={visitHref}
                                                                    className="text-xs font-bold text-gray-900 hover:text-primary-700 truncate block"
                                                                >
                                                                    {visit.patient?.name ?? 'Unknown patient'}
                                                                </Link>
                                                            ) : (
                                                                <p className="text-xs font-bold text-gray-900">Patient details restricted</p>
                                                            )}
                                                            <p className="text-[11px] text-gray-500 truncate">
                                                                {access.patients ? formatPatientNo(visit.patient) : 'Visit'} • {formatDate(visit.visit_date)}
                                                                {visit.doctor_name ? ` • ${visit.doctor_name}` : ''}
                                                            </p>
                                                        </div>
                                                        <div className="flex items-center gap-1.5 shrink-0">
                                                            {access.billing && visit.status === 'finalized' && visit.is_billed === false && (
                                                                <Link
                                                                    href={safeRoute('admin.invoices.create', { visit_id: visit.id })}
                                                                    className="rounded bg-purple-50 border border-purple-200 px-1.5 py-0.5 text-[10px] font-bold text-purple-700 hover:bg-purple-100 whitespace-nowrap"
                                                                >
                                                                    + Bill
                                                                </Link>
                                                            )}
                                                            <StatusPill status={visit.status} />
                                                        </div>
                                                    </div>
                                                    {(visit.final_diagnosis || visit.chief_complaint) && (
                                                        <p className="mt-1 text-[11px] text-gray-600 line-clamp-1">
                                                            {visit.final_diagnosis || visit.chief_complaint}
                                                        </p>
                                                    )}
                                                </div>
                                            );
                                        })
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
                                            <span>💊</span>{' '}
                                            {isAllopathyOnly
                                                ? 'Top Prescribed Drugs'
                                                : isDualPractice
                                                ? 'Top Prescribed Medications'
                                                : 'Top Prescribed Remedies'}
                                        </h3>
                                        <p className="text-xs text-gray-500 mt-0.5">Last 30 days trends</p>
                                    </div>
                                    <Link
                                        href={safeRoute(
                                            isAllopathyOnly || (!access.medicines && access.pharmaceuticals)
                                                ? 'admin.pharmaceuticals.index'
                                                : 'admin.medicines.index'
                                        )}
                                        className="text-xs font-semibold text-primary-700 hover:text-primary-800 whitespace-nowrap"
                                    >
                                        Formulary →
                                    </Link>
                                </div>

                                <div className="space-y-3">
                                    {safeTopMedicines.length ? (
                                        safeTopMedicines.map((item) => (
                                            <div key={item.item_key ?? `${item.item_type ?? 'med'}-${item.medicine_id ?? item.pharmaceutical_id ?? item.name}`} className="space-y-1">
                                                <div className="flex items-center justify-between text-xs gap-2">
                                                    <div className="min-w-0 truncate">
                                                        <span className="font-bold text-gray-900">{item.name}</span>
                                                        {item.potency && <span className="ml-1 text-[11px] text-primary-700 font-semibold">({item.potency})</span>}
                                                        {isDualPractice && item.item_type && (
                                                            <span className={`ml-1.5 rounded px-1.5 py-0.5 text-[9px] font-bold uppercase ${
                                                                item.item_type === 'pharmaceutical'
                                                                    ? 'bg-blue-50 text-blue-700'
                                                                    : 'bg-emerald-50 text-emerald-700'
                                                            }`}>
                                                                {item.item_type === 'pharmaceutical' ? 'Rx' : 'Homeo'}
                                                            </span>
                                                        )}
                                                    </div>
                                                    <span className="font-bold text-gray-800 shrink-0">{item.count}</span>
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

                {/* 9. Clinical Knowledge Base & Practice Readiness Strip (Positioned cleanly as reference footer) */}
                {showCatalogPanel && (
                    <section className="grid grid-cols-2 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-3" aria-label="Practice Knowledge Base & Readiness">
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

                        {!isAllopathyOnly && access.medicines && (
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

                        {!isAllopathyOnly && access.symptoms && (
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

                        {!isAllopathyOnly && access.repertory && (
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

                        {access.pharmaceuticals && (isAllopathyOnly || isDualPractice || (!access.medicines && !access.symptoms)) && (
                            <Link
                                href={safeRoute('admin.pharmaceuticals.index')}
                                className="bg-white px-4 py-3 rounded-xl border border-gray-200 shadow-2xs hover:border-primary-300 transition flex items-center justify-between"
                            >
                                <div>
                                    <p className="text-[11px] font-semibold text-gray-500">Pharmaceuticals</p>
                                    <p className="text-lg font-bold text-gray-900">
                                        {Number(safeMetrics.total_pharmaceuticals ?? 0).toLocaleString()}
                                    </p>
                                </div>
                                <span className="text-xl">💊</span>
                            </Link>
                        )}

                        {access.lab_investigations && (isAllopathyOnly || isDualPractice || (!access.medicines && !access.symptoms)) && (
                            <Link
                                href={safeRoute('admin.lab_investigations.index')}
                                className="bg-white px-4 py-3 rounded-xl border border-gray-200 shadow-2xs hover:border-primary-300 transition flex items-center justify-between"
                            >
                                <div>
                                    <p className="text-[11px] font-semibold text-gray-500">Lab Investigations</p>
                                    <p className="text-lg font-bold text-gray-900">
                                        {Number(safeMetrics.total_lab_investigations ?? 0).toLocaleString()}
                                    </p>
                                </div>
                                <span className="text-xl">🧪</span>
                            </Link>
                        )}
                    </section>
                )}
            </div>
        </AuthenticatedLayout>
    );
}
