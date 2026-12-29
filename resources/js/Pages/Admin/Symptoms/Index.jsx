import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import CatalogImportModal from '@/Components/CatalogImportModal';
import PageHeader from '@/Components/PageHeader';
import DataTable from '@/Components/DataTable';
import Pagination from '@/Components/Pagination';
import StatusBadge from '@/Components/StatusBadge';
import ConfirmDialog from '@/Components/ConfirmDialog';
import { REPERTORY_CHAPTER_CONFIG } from '@/Components/RepertoryChapters';
import usePermission from '@/Components/usePermission';
import { Head, Link, router } from '@inertiajs/react';
import { useState, useEffect, useRef } from 'react';

export default function Index({ symptoms, filters = {}, metrics = {} }) {
    const can = usePermission();
    const safeFilters = (filters && typeof filters === 'object' && !Array.isArray(filters)) ? filters : {};
    const safeSymptoms = symptoms && typeof symptoms === 'object' ? symptoms : { data: [], links: [] };
    const safeData = Array.isArray(safeSymptoms.data) ? safeSymptoms.data : [];

    const canCreate = can('symptoms.create');
    const canUpdate = can('symptoms.update');
    const canDelete = can('symptoms.delete');

    const [search, setSearch] = useState(safeFilters.search || '');
    const [category, setCategory] = useState(safeFilters.category || 'all');
    const [status, setStatus] = useState(safeFilters.status || 'all');
    const [mapped, setMapped] = useState(safeFilters.mapped || 'all');
    const [deleteTarget, setDeleteTarget] = useState(null);
    const [showImportModal, setShowImportModal] = useState(false);

    const isFirstRender = useRef(true);

    useEffect(() => {
        if (isFirstRender.current) {
            isFirstRender.current = false;
            return;
        }

        const timer = setTimeout(() => {
            router.get(
                route('admin.symptoms.index'),
                {
                    search: search || undefined,
                    category: category !== 'all' ? category : undefined,
                    status: status !== 'all' ? status : undefined,
                    mapped: mapped !== 'all' ? mapped : undefined,
                },
                {
                    preserveState: true,
                    preserveScroll: true,
                    replace: true,
                }
            );
        }, 300);

        return () => clearTimeout(timer);
    }, [search, category, status, mapped]);

    const handleClearFilters = () => {
        setSearch('');
        setCategory('all');
        setStatus('all');
        setMapped('all');
        router.get(route('admin.symptoms.index'), {}, { preserveState: true, replace: true });
    };

    const confirmDelete = () => {
        if (!canDelete || !deleteTarget) return;
        router.delete(route('admin.symptoms.destroy', deleteTarget.id), {
            onSuccess: () => setDeleteTarget(null),
        });
    };

    const columns = [
        {
            header: 'Code',
            accessor: 'code',
            className: 'w-24',
            cell: (s) => (
                <span className="inline-flex items-center px-2 py-0.5 rounded text-xs font-mono font-bold bg-gray-100 text-gray-800 border border-gray-200">
                    {s.code || '—'}
                </span>
            ),
        },
        {
            header: 'Rubric / Symptom & Hierarchy',
            accessor: 'name_en',
            cell: (s) => (
                <div>
                    {s.rubric_path && (
                        <div className="text-[10px] font-mono text-gray-500 uppercase tracking-wide mb-0.5">
                            {s.rubric_path}
                        </div>
                    )}
                    <div className="font-bold text-gray-900">
                        {s.name_en}
                    </div>
                    {s.name_bn && (
                        <div className="text-xs text-teal-700 font-medium font-bengali">
                            {s.name_bn}
                        </div>
                    )}
                    {s.modalities && (
                        <div className="text-[11px] text-gray-500 italic mt-0.5 line-clamp-1">
                            ⚡ {s.modalities}
                        </div>
                    )}
                </div>
            ),
        },
        {
            header: 'Chapter & Source',
            accessor: 'category',
            cell: (s) => {
                const cat = REPERTORY_CHAPTER_CONFIG[s.category] || REPERTORY_CHAPTER_CONFIG.other;
                return (
                    <div className="space-y-1">
                        <span className={`inline-flex items-center gap-1 px-2 py-0.5 rounded text-[11px] font-semibold border ${cat.color}`}>
                            <span>{cat.icon}</span>
                            <span>{cat.label}</span>
                        </span>
                        {s.repertory_source && (
                            <div className="text-[10px] text-gray-500">{s.repertory_source}</div>
                        )}
                    </div>
                );
            },
        },
        {
            header: 'Mapped Remedies',
            accessor: 'medicines_count',
            cell: (s) => {
                const count = s.medicines_count || 0;
                return (
                    <div>
                        {count > 0 ? (
                            <Link
                                href={route('admin.symptom_medicine_map.index', { symptom_id: s.id })}
                                className="inline-flex items-center gap-1 px-2 py-0.5 rounded text-xs font-bold bg-emerald-50 text-emerald-700 hover:bg-emerald-100 border border-emerald-200 transition"
                                title="View mapped remedies in knowledge graph"
                            >
                                <span>💊 {count} Meds</span>
                                <span className="text-[10px]">↗</span>
                            </Link>
                        ) : (
                            <Link
                                href={route('admin.symptom_medicine_map.create', { symptom_id: s.id })}
                                className="inline-flex items-center gap-1 px-2 py-0.5 rounded text-xs font-medium text-amber-700 bg-amber-50 hover:bg-amber-100 border border-amber-200 transition"
                                title="Map homeopathic remedies to this rubric"
                            >
                                <span>+ Map</span>
                            </Link>
                        )}
                    </div>
                );
            },
        },
        {
            header: 'Status',
            accessor: 'is_active',
            cell: (s) => <StatusBadge status={s.is_active ? 'active' : 'inactive'} />,
        },
        {
            header: 'Actions',
            className: 'text-right',
            cell: (s) => (
                <div className="flex justify-end gap-2 text-xs">
                    {canUpdate ? (
                        <Link
                            href={route('admin.symptoms.edit', s.id)}
                            className="px-2.5 py-1 text-teal-700 bg-teal-50 hover:bg-teal-100 rounded font-medium transition"
                        >
                            Edit
                        </Link>
                    ) : (
                        <button type="button" disabled className="px-2.5 py-1 text-gray-400 bg-gray-50 rounded font-medium cursor-not-allowed opacity-50">
                            Edit
                        </button>
                    )}
                    <button
                        type="button"
                        onClick={() => setDeleteTarget(s)}
                        disabled={!canDelete}
                        className="px-2.5 py-1 text-red-700 bg-red-50 hover:bg-red-100 rounded font-medium transition disabled:cursor-not-allowed disabled:opacity-50"
                    >
                        Delete
                    </button>
                </div>
            ),
        },
    ];

    const hasActiveFilters = Boolean(search || category !== 'all' || status !== 'all' || mapped !== 'all');

    return (
        <AuthenticatedLayout>
            <Head title="Symptoms & Repertory Rubrics" />
            <div className="max-w-7xl mx-auto space-y-6">
                <PageHeader
                    title="Homeopathic Symptoms &amp; Repertory Rubrics (লক্ষণ ও রেপার্টরি রুব্রিক্স)"
                    subtitle="Kent &amp; Synthesis repertory chapter hierarchy, bilingual rubrics, modalities, and cross-references for auto-repertorization"
                    actions={
                        <div className="flex flex-wrap items-center gap-2 w-full sm:w-auto">
                            <a
                                href={route('admin.symptoms.export', {
                                    search: search || undefined,
                                    category: category !== 'all' ? category : undefined,
                                    status: status !== 'all' ? status : undefined,
                                    mapped: mapped !== 'all' ? mapped : undefined,
                                })}
                                target="_blank"
                                rel="noopener noreferrer"
                                className="flex-1 sm:flex-initial inline-flex items-center justify-center gap-1.5 min-h-[38px] px-3 py-1.5 text-xs font-bold rounded-lg bg-emerald-600 text-white hover:bg-emerald-700 transition shadow-xs"
                            >
                                <span>📥</span> Export CSV
                            </a>
                            {canCreate && (
                                <button
                                    type="button"
                                    onClick={() => setShowImportModal(true)}
                                    className="flex-1 sm:flex-initial inline-flex items-center justify-center gap-1.5 min-h-[38px] px-3 py-1.5 text-xs font-bold rounded-lg border border-primary-300 bg-primary-50 text-primary-700 hover:bg-primary-100 transition shadow-xs"
                                >
                                    <span>⬆️</span> Import
                                </button>
                            )}
                            {canCreate && (
                                <Link
                                    href={route('admin.symptoms.create')}
                                    className="flex-1 sm:flex-initial inline-flex items-center justify-center gap-1.5 min-h-[38px] px-4 py-1.5 text-xs sm:text-sm font-semibold rounded-lg bg-teal-600 text-white hover:bg-teal-700 transition shadow-xs"
                                >
                                    <span>+ Add Rubric</span>
                                </Link>
                            )}
                        </div>
                    }
                />

                {/* Header KPI Ribbon */}
                <div className="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
                    <div className="bg-white p-4 rounded-xl shadow-2xs border border-gray-100">
                        <div className="text-xs font-semibold text-gray-500 uppercase tracking-wider">Total Rubrics</div>
                        <div className="mt-1 flex items-baseline justify-between">
                            <span className="text-2xl font-bold text-gray-900">{metrics.total || 0}</span>
                            <span className="text-xs font-medium text-teal-600 bg-teal-50 px-2 py-0.5 rounded-full">Repertory</span>
                        </div>
                    </div>

                    <div className="bg-white p-4 rounded-xl shadow-2xs border border-gray-100">
                        <div className="text-xs font-semibold text-gray-500 uppercase tracking-wider">Active in Case Taking</div>
                        <div className="mt-1 flex items-baseline justify-between">
                            <span className="text-2xl font-bold text-emerald-600">{metrics.active || 0}</span>
                            <span className="text-xs font-medium text-emerald-600 bg-emerald-50 px-2 py-0.5 rounded-full">Ready</span>
                        </div>
                    </div>

                    <div className="bg-white p-4 rounded-xl shadow-2xs border border-gray-100">
                        <div className="text-xs font-semibold text-gray-500 uppercase tracking-wider">Mapped to Remedies</div>
                        <div className="mt-1 flex items-baseline justify-between">
                            <span className="text-2xl font-bold text-blue-600">{metrics.mapped || 0}</span>
                            <span className="text-xs font-medium text-blue-600 bg-blue-50 px-2 py-0.5 rounded-full">Scored</span>
                        </div>
                    </div>

                    <div className="bg-white p-4 rounded-xl shadow-2xs border border-gray-100">
                        <div className="text-xs font-semibold text-gray-500 uppercase tracking-wider">Repertory Chapters</div>
                        <div className="mt-1 flex items-baseline justify-between">
                            <span className="text-2xl font-bold text-purple-600">{metrics.chapters_count || 11}</span>
                            <span className="text-xs font-medium text-purple-600 bg-purple-50 px-2 py-0.5 rounded-full">Anatomical</span>
                        </div>
                    </div>
                </div>

                {/* Filter and Search Bar */}
                <div className="bg-white p-4 rounded-xl shadow-2xs border border-gray-100 space-y-3">
                    <div className="flex flex-col md:flex-row gap-3">
                        <div className="flex-1 relative">
                            <span className="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none text-gray-400">
                                🔍
                            </span>
                            <input
                                id="symptoms-search"
                                type="text"
                                aria-label="Search rubrics in English, Bengali, hierarchy path, or modalities"
                                placeholder="Search rubrics in English, Bengali, hierarchy path, or modalities..."
                                value={search}
                                onChange={(e) => setSearch(e.target.value)}
                                className="w-full text-xs rounded-lg pl-9 pr-8 border-gray-300 bg-white text-gray-900 focus:border-teal-500 focus:ring-teal-500"
                            />
                            {search && (
                                <button
                                    type="button"
                                    onClick={() => setSearch('')}
                                    className="absolute inset-y-0 right-0 flex items-center pr-2.5 text-gray-400 hover:text-gray-600"
                                >
                                    ✕
                                </button>
                            )}
                        </div>

                        <div className="w-full md:w-44">
                            <select
                                id="symptoms-status"
                                aria-label="Filter symptoms by status"
                                value={status}
                                onChange={(e) => setStatus(e.target.value)}
                                className="w-full text-xs rounded-lg border-gray-300 bg-white text-gray-900 focus:border-teal-500 focus:ring-teal-500"
                            >
                                <option value="all">All Statuses</option>
                                <option value="active">Active Only</option>
                                <option value="inactive">Inactive Only</option>
                            </select>
                        </div>

                        <div className="w-full md:w-48">
                            <select
                                id="symptoms-mapped"
                                aria-label="Filter symptoms by remedy mapping status"
                                value={mapped}
                                onChange={(e) => setMapped(e.target.value)}
                                className="w-full text-xs rounded-lg border-gray-300 bg-white text-gray-900 focus:border-teal-500 focus:ring-teal-500"
                            >
                                <option value="all">All Mappings</option>
                                <option value="mapped">Mapped to Remedies (💊)</option>
                                <option value="unmapped">Unmapped Rubrics (⚠️)</option>
                            </select>
                        </div>

                        {hasActiveFilters && (
                            <button
                                type="button"
                                onClick={handleClearFilters}
                                className="px-3 py-1.5 text-xs font-semibold text-gray-600 hover:text-red-600 bg-gray-100 rounded-lg transition shrink-0"
                            >
                                Reset
                            </button>
                        )}
                    </div>

                    {/* Horizontal Scrollable Repertory Chapter Strip */}
                    <div className="flex items-center gap-1.5 pt-2 border-t border-gray-100 overflow-x-auto pb-1 custom-scrollbar">
                        <button
                            type="button"
                            onClick={() => setCategory('all')}
                            className={`px-2.5 py-1 text-xs font-semibold rounded-lg whitespace-nowrap transition ${
                                category === 'all'
                                    ? 'bg-teal-600 text-white shadow-2xs'
                                    : 'bg-gray-100 text-gray-600 hover:bg-gray-200'
                            }`}
                        >
                            All ({metrics.total || 0})
                        </button>
                        {Object.entries(REPERTORY_CHAPTER_CONFIG).map(([catKey, cat]) => {
                            const count = metrics.chapter_breakdown?.[catKey] || 0;
                            const isActive = category === catKey;
                            return (
                                <button
                                    key={catKey}
                                    type="button"
                                    onClick={() => setCategory(catKey)}
                                    className={`px-2.5 py-1 text-xs font-semibold rounded-lg whitespace-nowrap transition flex items-center gap-1 ${
                                        isActive
                                            ? 'bg-teal-600 text-white shadow-2xs'
                                            : 'bg-gray-100 text-gray-600 hover:bg-gray-200'
                                    }`}
                                >
                                    <span>{cat.icon}</span>
                                    <span>{cat.label}</span>
                                    <span className="text-[10px] opacity-75">({count})</span>
                                </button>
                            );
                        })}
                    </div>
                </div>

                {/* DESKTOP VIEW */}
                <div className="hidden md:block bg-white rounded-xl shadow-2xs border border-gray-100 overflow-hidden">
                    <DataTable
                        columns={columns}
                        data={safeData}
                        showRowNumbers
                        rowNumberStart={safeSymptoms?.from || 1}
                        emptyMessage="No homeopathic symptoms or rubrics found matching your criteria."
                    />
                </div>

                {/* MOBILE VIEW */}
                <div className="block md:hidden space-y-3">
                    {safeData.length === 0 ? (
                        <div className="bg-white p-6 rounded-xl border border-gray-100 text-center text-xs text-gray-500">
                            No symptoms or rubrics found matching your criteria.
                        </div>
                    ) : (
                        safeData.map((rubric, idx) => {
                            const serialNo = (safeSymptoms?.from || 1) + idx;
                            const cat = REPERTORY_CHAPTER_CONFIG[rubric.category] || REPERTORY_CHAPTER_CONFIG.other;
                            const count = rubric.medicines_count || 0;

                            return (
                                <div
                                    key={rubric.id}
                                    className={`bg-white rounded-xl p-4 shadow-2xs border border-gray-100 border-l-4 ${cat.border} space-y-2.5`}
                                >
                                    <div className="flex items-start justify-between gap-2">
                                        <div className="flex-1">
                                            {rubric.rubric_path && (
                                                <div className="text-[10px] font-mono text-gray-500 uppercase mb-0.5">
                                                    {rubric.rubric_path}
                                                </div>
                                            )}
                                            <div className="flex items-center gap-1.5 flex-wrap">
                                                <span className="font-mono text-[11px] font-bold text-gray-600 bg-gray-100 px-1.5 py-0.5 rounded border border-gray-200">
                                                    #{serialNo}
                                                </span>
                                                {rubric.code && (
                                                    <span className="px-1.5 py-0.5 rounded text-[11px] font-mono font-bold bg-gray-100 text-gray-800 border border-gray-200">
                                                        {rubric.code}
                                                    </span>
                                                )}
                                                <h3 className="font-bold text-sm text-gray-900">
                                                    {rubric.name_en}
                                                </h3>
                                            </div>
                                            {rubric.name_bn && (
                                                <p className="text-xs text-teal-700 font-medium font-bengali mt-0.5">
                                                    {rubric.name_bn}
                                                </p>
                                            )}
                                        </div>
                                        <StatusBadge status={rubric.is_active ? 'active' : 'inactive'} />
                                    </div>

                                    <div className="flex items-center justify-between gap-2 pt-1 border-t border-gray-100">
                                        <span className={`inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-semibold border ${cat.color}`}>
                                            <span>{cat.icon}</span>
                                            <span>{cat.label}</span>
                                        </span>

                                        {count > 0 ? (
                                            <Link
                                                href={route('admin.symptom_medicine_map.index', { symptom_id: rubric.id })}
                                                className="inline-flex items-center gap-1 px-2 py-0.5 rounded text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200"
                                            >
                                                <span>💊 {count} Meds</span>
                                                <span className="text-[10px]">↗</span>
                                            </Link>
                                        ) : (
                                            <Link
                                                href={route('admin.symptom_medicine_map.create', { symptom_id: rubric.id })}
                                                className="inline-flex items-center gap-1 px-2 py-0.5 rounded text-xs font-medium text-amber-700 bg-amber-50 border border-amber-200"
                                            >
                                                <span>+ Map Remedies</span>
                                            </Link>
                                        )}
                                    </div>

                                    {rubric.modalities && (
                                        <p className="text-[11px] text-gray-500 italic bg-gray-50 p-2 rounded-lg border border-gray-100">
                                            ⚡ {rubric.modalities}
                                        </p>
                                    )}

                                    <div className="flex items-center justify-end gap-2 pt-2 border-t border-gray-100">
                                        {canUpdate && (
                                            <Link
                                                href={route('admin.symptoms.edit', rubric.id)}
                                                className="min-h-[44px] px-4 py-2 bg-teal-50 hover:bg-teal-100 text-teal-700 text-xs font-semibold rounded-lg flex items-center justify-center transition"
                                            >
                                                Edit Rubric
                                            </Link>
                                        )}
                                        {canDelete && (
                                            <button
                                                type="button"
                                                onClick={() => setDeleteTarget(rubric)}
                                                className="min-h-[44px] px-4 py-2 bg-red-50 hover:bg-red-100 text-red-700 text-xs font-semibold rounded-lg flex items-center justify-center transition"
                                            >
                                                Delete
                                            </button>
                                        )}
                                    </div>
                                </div>
                            );
                        })
                    )}
                </div>

                {(safeSymptoms?.total > 0 || (safeSymptoms?.links && safeSymptoms.links.length > 3)) && (
                    <div className="px-4 pb-4 bg-white rounded-xl border border-gray-100">
                        <Pagination
                            links={safeSymptoms.links}
                            from={safeSymptoms.from}
                            to={safeSymptoms.to}
                            total={safeSymptoms.total}
                            itemLabel="rubrics"
                        />
                    </div>
                )}

                {deleteTarget && (
                    <ConfirmDialog
                        open={Boolean(deleteTarget)}
                        title="Delete Symptom Rubric"
                        message={`Are you sure you want to delete "${deleteTarget.name_en}"? If linked to active visits or mappings, it will be deactivated safely.`}
                        confirmLabel="Delete Rubric"
                        onConfirm={confirmDelete}
                        onCancel={() => setDeleteTarget(null)}
                    />
                )}

                <CatalogImportModal
                    show={showImportModal}
                    onClose={() => setShowImportModal(false)}
                    title="Import Repertory Symptoms & Rubrics"
                    subtitle="Bulk import bilingual Kent / Synthesis rubrics with chapter classification & duplicate control"
                    templateRoute={route('admin.symptoms.import_template')}
                    templateHelpText="Download the sample CSV template supporting Code, Name (EN), Name (BN), Chapter, Rubric Path, Repertory Source, Modalities, and Cross References."
                    importRoute={route('admin.symptoms.import')}
                    matchKeyLabel="Code or Name (EN)"
                />
            </div>
        </AuthenticatedLayout>
    );
}
