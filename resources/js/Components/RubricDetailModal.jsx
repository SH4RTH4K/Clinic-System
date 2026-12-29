import HomeopathicRemedySelector from '@/Components/HomeopathicRemedySelector';
import {
    REPERTORY_CHAPTER_CONFIG,
    REPERTORY_CHAPTER_OPTIONS,
    REPERTORY_SOURCES,
} from '@/Components/RepertoryChapters';
import usePermission from '@/Components/usePermission';
import axios from 'axios';
import { useEffect, useState } from 'react';

const GRADE_META = {
    4: { label: 'Grade 4 · Keynote / Bold', badge: 'bg-purple-700 text-white font-extrabold' },
    3: { label: 'Grade 3 · Strong / Italics', badge: 'bg-indigo-600 text-white font-bold' },
    2: { label: 'Grade 2 · Moderate', badge: 'bg-teal-100 text-teal-900 font-semibold border border-teal-300' },
    1: { label: 'Grade 1 · Ordinary', badge: 'bg-amber-50 text-amber-800 font-medium border border-amber-200' },
};

const EMPTY_FORM = {
    name_en: '',
    code: '',
    rubric_path: '',
    name_bn: '',
    category: 'mind',
    repertory_source: 'Kent Repertory',
    modalities: '',
    cross_references: '',
    is_active: true,
};

export default function RubricDetailModal({
    isOpen,
    mode = 'inspect',
    symptom = null,
    medicines = [],
    isSelected = false,
    maxSelectedReached = false,
    onToggleSelect,
    onReviewSuggestion,
    onSymptomSaved,
    onClose,
}) {
    const can = usePermission();
    const canCreateSymptom = can('symptoms.create');
    const canUpdateSymptom = can('symptoms.update');
    const canViewMaps = can('symptom_medicine_map.view');
    const canCreateMap = can('symptom_medicine_map.create');

    const [activeTab, setActiveTab] = useState(mode === 'create' ? 'form' : 'details');
    const [loading, setLoading] = useState(false);
    const [loadError, setLoadError] = useState('');
    const [detailSymptom, setDetailSymptom] = useState(symptom);
    const [mappedRemedies, setMappedRemedies] = useState([]);
    const [pendingMappings, setPendingMappings] = useState([]);

    const [form, setForm] = useState(EMPTY_FORM);
    const [formSaving, setFormSaving] = useState(false);
    const [formErrors, setFormErrors] = useState({});
    const [formBanner, setFormBanner] = useState('');

    const [mapForm, setMapForm] = useState({
        medicine_id: '',
        priority: '3',
        source_title: 'Kent Repertory',
        note: '',
    });
    const [mapSaving, setMapSaving] = useState(false);
    const [mapErrors, setMapErrors] = useState({});
    const [mapBanner, setMapBanner] = useState('');

    useEffect(() => {
        if (!isOpen) {
            return;
        }

        setLoadError('');
        setFormErrors({});
        setFormBanner('');
        setMapErrors({});
        setMapBanner('');

        if (mode === 'create') {
            setActiveTab('form');
            setDetailSymptom(null);
            setMappedRemedies([]);
            setPendingMappings([]);
            setForm(EMPTY_FORM);
            return;
        }

        setActiveTab('details');
        setDetailSymptom(symptom);
        setForm({
            name_en: symptom?.name_en || '',
            code: symptom?.code || '',
            rubric_path: symptom?.rubric_path || '',
            name_bn: symptom?.name_bn || '',
            category: symptom?.category || 'mind',
            repertory_source: symptom?.repertory_source || 'Kent Repertory',
            modalities: symptom?.modalities || '',
            cross_references: symptom?.cross_references || '',
            is_active: symptom?.is_active !== false,
        });
        setMapForm({
            medicine_id: '',
            priority: '3',
            source_title: symptom?.repertory_source || 'Kent Repertory',
            note: '',
        });

        if (!symptom?.id) {
            return;
        }

        let cancelled = false;
        setLoading(true);
        axios
            .get(route('admin.visits.symptom_details', symptom.id))
            .then((res) => {
                if (cancelled) return;
                const payload = res.data || {};
                if (payload.symptom) {
                    setDetailSymptom(payload.symptom);
                    setForm({
                        name_en: payload.symptom.name_en || '',
                        code: payload.symptom.code || '',
                        rubric_path: payload.symptom.rubric_path || '',
                        name_bn: payload.symptom.name_bn || '',
                        category: payload.symptom.category || 'mind',
                        repertory_source: payload.symptom.repertory_source || 'Kent Repertory',
                        modalities: payload.symptom.modalities || '',
                        cross_references: payload.symptom.cross_references || '',
                        is_active: payload.symptom.is_active !== false,
                    });
                }
                setMappedRemedies(Array.isArray(payload.mapped_remedies) ? payload.mapped_remedies : []);
                setPendingMappings(Array.isArray(payload.pending_mappings) ? payload.pending_mappings : []);
            })
            .catch(() => {
                if (!cancelled) {
                    setLoadError('Could not load mapped remedies for this rubric. Please try again.');
                }
            })
            .finally(() => {
                if (!cancelled) {
                    setLoading(false);
                }
            });

        return () => {
            cancelled = true;
        };
    }, [isOpen, mode, symptom]);

    useEffect(() => {
        if (!isOpen) return;

        const previousOverflow = document.body.style.overflow;
        document.body.style.overflow = 'hidden';

        const handleEscape = (event) => {
            if (event.key === 'Escape') {
                onClose();
            }
        };
        window.addEventListener('keydown', handleEscape);

        return () => {
            document.body.style.overflow = previousOverflow;
            window.removeEventListener('keydown', handleEscape);
        };
    }, [isOpen, onClose]);

    if (!isOpen) {
        return null;
    }

    const activeSymptom = detailSymptom || symptom;
    const chapterMeta = REPERTORY_CHAPTER_CONFIG[activeSymptom?.category] || REPERTORY_CHAPTER_CONFIG.other;

    const handleSaveRubric = (event) => {
        event.preventDefault();
        setFormSaving(true);
        setFormErrors({});
        setFormBanner('');

        const isCreating = mode === 'create' || !activeSymptom?.id;
        const request = isCreating
            ? axios.post(route('admin.visits.symptoms.store'), form)
            : axios.put(route('admin.visits.symptoms.update', activeSymptom.id), form);

        request
            .then((res) => {
                const saved = res.data?.symptom;
                if (saved) {
                    setDetailSymptom(saved);
                    onSymptomSaved?.(saved, isCreating);
                    setFormBanner(res.data?.message || 'Rubric saved.');
                    setActiveTab('details');
                }
            })
            .catch((err) => {
                if (err.response?.status === 422 && err.response?.data?.errors) {
                    setFormErrors(err.response.data.errors);
                } else {
                    setFormBanner(err.response?.data?.message || 'Unable to save rubric right now.');
                }
            })
            .finally(() => {
                setFormSaving(false);
            });
    };

    const handleCreateMapping = (event) => {
        event.preventDefault();
        if (!activeSymptom?.id) return;

        setMapSaving(true);
        setMapErrors({});
        setMapBanner('');

        axios
            .post(route('admin.visits.symptom_maps.store'), {
                symptom_id: activeSymptom.id,
                medicine_id: mapForm.medicine_id,
                priority: Number(mapForm.priority),
                source_title: mapForm.source_title || null,
                note: mapForm.note || null,
            })
            .then((res) => {
                const created = res.data?.mapping;
                if (created) {
                    setPendingMappings((prev) => [created, ...prev]);
                }
                setMapForm((prev) => ({ ...prev, medicine_id: '', note: '' }));
                setMapBanner(res.data?.message || 'Mapping added as draft.');
                setActiveTab('details');
            })
            .catch((err) => {
                if (err.response?.status === 422 && err.response?.data?.errors) {
                    setMapErrors(err.response.data.errors);
                } else {
                    setMapBanner(err.response?.data?.message || 'Unable to save mapping right now.');
                }
            })
            .finally(() => {
                setMapSaving(false);
            });
    };

    const showFormTab = mode === 'create' ? canCreateSymptom : canUpdateSymptom;
    const showMapTab = mode !== 'create' && Boolean(activeSymptom?.id) && canCreateMap;

    return (
        <div
            className="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-slate-950/55 p-0 sm:p-4 backdrop-blur-[1px]"
            role="presentation"
            onMouseDown={(event) => event.target === event.currentTarget && onClose()}
        >
            <section
                role="dialog"
                aria-modal="true"
                aria-labelledby="rubric-detail-modal-title"
                className="flex flex-col w-full max-w-3xl max-h-[94vh] sm:max-h-[90vh] rounded-t-2xl sm:rounded-2xl bg-white shadow-2xl overflow-hidden border border-slate-200"
            >
                {/* Pinned Header */}
                <div className="shrink-0 border-b border-slate-200 bg-white px-4 py-3.5 sm:px-6 sm:py-4 space-y-2.5">
                    <div className="flex items-start justify-between gap-3">
                        <div className="min-w-0">
                            <div className="flex flex-wrap items-center gap-1.5">
                                {mode === 'create' ? (
                                    <span className="text-[11px] font-bold px-2 py-0.5 rounded-full bg-teal-50 text-teal-800 border border-teal-200">
                                        + New Repertory Rubric
                                    </span>
                                ) : (
                                    <>
                                        {activeSymptom?.code && (
                                            <span className="font-mono text-xs font-bold px-2 py-0.5 rounded bg-slate-100 text-slate-800 border border-slate-200">
                                                {activeSymptom.code}
                                            </span>
                                        )}
                                        <span className={`inline-flex items-center gap-1 text-[11px] font-semibold px-2 py-0.5 rounded-full border ${chapterMeta.color}`}>
                                            <span>{chapterMeta.icon}</span>
                                            <span>{chapterMeta.label}</span>
                                        </span>
                                        {activeSymptom?.repertory_source && (
                                            <span className="text-[11px] font-medium px-2 py-0.5 rounded-full bg-slate-50 text-slate-700 border border-slate-200">
                                                {activeSymptom.repertory_source}
                                            </span>
                                        )}
                                    </>
                                )}
                            </div>
                            <h2 id="rubric-detail-modal-title" className="mt-1.5 text-base sm:text-lg font-bold text-slate-900 leading-snug">
                                {mode === 'create'
                                    ? 'Add New Repertory Rubric (নতুন রেপার্টরি লক্ষণ যোগ)'
                                    : (activeSymptom?.name_en || 'Repertory Rubric Details')}
                            </h2>
                        </div>
                        <button
                            type="button"
                            onClick={onClose}
                            className="shrink-0 min-w-[44px] min-h-[44px] flex items-center justify-center rounded-lg text-slate-500 hover:text-slate-800 hover:bg-slate-100 text-xl leading-none transition cursor-pointer"
                            aria-label="Close rubric details"
                        >
                            ×
                        </button>
                    </div>

                    {/* Modal Sub-Navigation Tabs */}
                    {mode !== 'create' && (showFormTab || showMapTab) && (
                        <div className="flex flex-wrap items-center gap-1.5 pt-1">
                            <button
                                type="button"
                                onClick={() => setActiveTab('details')}
                                className={`min-h-[40px] sm:min-h-[34px] px-3 py-1.5 rounded-lg text-xs font-bold border transition cursor-pointer ${
                                    activeTab === 'details'
                                        ? 'bg-primary-700 text-white border-primary-700 shadow-2xs'
                                        : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-50'
                                }`}
                            >
                                Details &amp; Remedies ({mappedRemedies.length})
                            </button>
                            {showFormTab && (
                                <button
                                    type="button"
                                    onClick={() => setActiveTab('form')}
                                    className={`min-h-[40px] sm:min-h-[34px] px-3 py-1.5 rounded-lg text-xs font-bold border transition cursor-pointer ${
                                        activeTab === 'form'
                                            ? 'bg-teal-700 text-white border-teal-700 shadow-2xs'
                                            : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-50'
                                    }`}
                                >
                                    Edit Rubric Metadata
                                </button>
                            )}
                            {showMapTab && (
                                <button
                                    type="button"
                                    onClick={() => setActiveTab('map')}
                                    className={`min-h-[40px] sm:min-h-[34px] px-3 py-1.5 rounded-lg text-xs font-bold border transition cursor-pointer ${
                                        activeTab === 'map'
                                            ? 'bg-emerald-700 text-white border-emerald-700 shadow-2xs'
                                            : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-50'
                                    }`}
                                >
                                    + Propose Remedy Map
                                </button>
                            )}
                        </div>
                    )}
                </div>

                {/* Scrollable Body */}
                <div className="flex-1 overflow-y-auto px-4 py-4 sm:px-6 sm:py-5 space-y-4">
                    {(formBanner || mapBanner) && activeTab === 'details' && (
                        <div className="rounded-xl border border-emerald-300 bg-emerald-50 px-3.5 py-2.5 text-xs font-semibold text-emerald-900">
                            ✓ {formBanner || mapBanner}
                        </div>
                    )}

                    {activeTab === 'details' && activeSymptom && (
                        <>
                            {/* Untruncated RADAR Rubric Metadata Card */}
                            <div className="rounded-xl border border-slate-200 bg-slate-50/70 p-4 space-y-3 text-xs sm:text-sm">
                                {activeSymptom.rubric_path && (
                                    <div>
                                        <span className="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-0.5">
                                            RADAR / Kent Hierarchy Path
                                        </span>
                                        <p className="font-mono text-xs text-slate-800 bg-white px-2.5 py-1.5 rounded-lg border border-slate-200 break-words">
                                            {activeSymptom.rubric_path}
                                        </p>
                                    </div>
                                )}

                                {activeSymptom.name_bn && (
                                    <div>
                                        <span className="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-0.5">
                                            Bengali Clinical Meaning (বাংলা লক্ষণ)
                                        </span>
                                        <p className="text-slate-900 font-medium leading-relaxed break-words">
                                            {activeSymptom.name_bn}
                                        </p>
                                    </div>
                                )}

                                {activeSymptom.modalities && (
                                    <div>
                                        <span className="block text-[10px] font-bold uppercase tracking-wider text-amber-800 mb-0.5">
                                            Clinical Modalities (&lt; Aggravation / &gt; Amelioration)
                                        </span>
                                        <p className="text-amber-950 bg-amber-50/80 border border-amber-200 px-3 py-2 rounded-lg text-xs leading-relaxed break-words">
                                            {activeSymptom.modalities}
                                        </p>
                                    </div>
                                )}

                                {activeSymptom.cross_references && (
                                    <div>
                                        <span className="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-0.5">
                                            RADAR Cross-References
                                        </span>
                                        <p className="text-xs text-teal-900 bg-teal-50/60 border border-teal-200 px-3 py-2 rounded-lg break-words">
                                            {activeSymptom.cross_references}
                                        </p>
                                    </div>
                                )}
                            </div>

                            {/* Approved Mapped Remedies (Grade 4 -> 1) */}
                            <div className="space-y-2.5">
                                <div className="flex flex-wrap items-center justify-between gap-2">
                                    <h3 className="text-xs font-bold uppercase tracking-wider text-slate-800 flex items-center gap-1.5">
                                        <span>⚡</span>
                                        <span>Approved Mapped Remedies ({mappedRemedies.length})</span>
                                    </h3>
                                    <span className="text-[11px] text-slate-500">
                                        Sorted by classical repertory grade (4 → 1)
                                    </span>
                                </div>

                                {loading ? (
                                    <div className="space-y-2 animate-pulse">
                                        <div className="h-16 bg-slate-100 rounded-xl" />
                                        <div className="h-16 bg-slate-100 rounded-xl" />
                                    </div>
                                ) : loadError ? (
                                    <div className="rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-xs text-rose-800">
                                        {loadError}
                                    </div>
                                ) : mappedRemedies.length === 0 ? (
                                    <div className="rounded-xl border border-dashed border-slate-300 bg-slate-50 px-4 py-5 text-center text-xs text-slate-500">
                                        No approved remedy mappings exist for this rubric yet.
                                    </div>
                                ) : (
                                    <div className="space-y-2">
                                        {mappedRemedies.map((rem) => {
                                            const gradeMeta = GRADE_META[rem.grade] || GRADE_META[1];
                                            return (
                                                <div
                                                    key={rem.id || rem.medicine_id}
                                                    className="rounded-xl border border-slate-200 bg-white p-3.5 shadow-2xs space-y-2"
                                                >
                                                    <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                                                        <div className="flex flex-wrap items-center gap-1.5 min-w-0">
                                                            <span className={`inline-flex items-center justify-center px-2 py-0.5 rounded text-[11px] ${gradeMeta.badge}`}>
                                                                Grade {rem.grade}
                                                            </span>
                                                            <span className="font-bold text-slate-900 text-sm">
                                                                {rem.medicine_name}
                                                            </span>
                                                            {rem.abbreviation && (
                                                                <span className="font-mono text-[11px] font-bold text-teal-800 bg-teal-50 px-1.5 py-0.5 rounded border border-teal-200">
                                                                    {rem.abbreviation}
                                                                </span>
                                                            )}
                                                            {rem.potency && (
                                                                <span className="text-[11px] font-semibold text-slate-600 bg-slate-100 px-1.5 py-0.5 rounded">
                                                                    {rem.potency}
                                                                </span>
                                                            )}
                                                            {rem.kingdom && (
                                                                <span className="text-[10px] font-medium px-1.5 py-0.5 rounded bg-indigo-50 text-indigo-700 border border-indigo-200">
                                                                    {rem.kingdom}
                                                                </span>
                                                            )}
                                                            {rem.thermal_state && (
                                                                <span className="text-[10px] font-medium px-1.5 py-0.5 rounded bg-amber-50 text-amber-800 border border-amber-200">
                                                                    {rem.thermal_state}
                                                                </span>
                                                            )}
                                                            <span className={`text-[10px] font-semibold px-1.5 py-0.5 rounded ${
                                                                rem.stock_qty > 0
                                                                    ? 'bg-emerald-50 text-emerald-700 border border-emerald-200'
                                                                    : 'bg-slate-100 text-slate-600 border border-slate-200'
                                                            }`}>
                                                                {rem.stock_qty > 0 ? `Stock: ${rem.stock_qty}` : 'Out of Stock'}
                                                            </span>
                                                        </div>

                                                        {onReviewSuggestion && (
                                                            <button
                                                                type="button"
                                                                onClick={() => {
                                                                    onClose();
                                                                    onReviewSuggestion(rem);
                                                                }}
                                                                className="shrink-0 min-h-[40px] sm:min-h-[32px] px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-2xs transition cursor-pointer"
                                                            >
                                                                Review &amp; Rx →
                                                            </button>
                                                        )}
                                                    </div>

                                                    {rem.note && (
                                                        <p className="text-xs text-slate-700 leading-relaxed bg-slate-50 px-2.5 py-1.5 rounded border border-slate-100">
                                                            {rem.note}
                                                        </p>
                                                    )}

                                                    {(rem.source_title || rem.source_author || rem.keynotes) && (
                                                        <div className="space-y-1 text-[11px] text-slate-600">
                                                            {rem.keynotes && (
                                                                <p className="leading-relaxed">
                                                                    <strong className="text-slate-800">Keynotes:</strong> {rem.keynotes}
                                                                </p>
                                                            )}
                                                            {(rem.source_title || rem.source_author) && (
                                                                <p className="text-slate-500">
                                                                    Source: {[rem.source_author, rem.source_title, rem.source_edition, rem.source_page ? `p. ${rem.source_page}` : null].filter(Boolean).join(' · ')}
                                                                </p>
                                                            )}
                                                        </div>
                                                    )}
                                                </div>
                                            );
                                        })}
                                    </div>
                                )}
                            </div>

                            {/* Pending / Draft Mappings (Visible to Permitted Catalog/Map Viewers) */}
                            {pendingMappings.length > 0 && (
                                <div className="rounded-xl border border-amber-200 bg-amber-50/50 p-3.5 space-y-2">
                                    <div className="flex flex-wrap items-center justify-between gap-2">
                                        <span className="text-xs font-bold text-amber-950">
                                            Pending Review / Draft Mappings ({pendingMappings.length})
                                        </span>
                                        <span className="text-[11px] text-amber-800">
                                            Not active in RADAR CDSS until reviewed &amp; approved
                                        </span>
                                    </div>
                                    <div className="space-y-1.5">
                                        {pendingMappings.map((pm) => (
                                            <div key={pm.id} className="bg-white rounded-lg border border-amber-200 px-3 py-2 text-xs flex flex-wrap items-center justify-between gap-2">
                                                <div className="flex flex-wrap items-center gap-1.5">
                                                    <span className="px-1.5 py-0.5 rounded bg-amber-100 text-amber-900 font-bold text-[10px] uppercase">
                                                        {pm.review_status}
                                                    </span>
                                                    <span className="font-semibold text-slate-900">{pm.medicine_name}</span>
                                                    {pm.abbreviation && <span className="font-mono text-[10px] text-slate-600">[{pm.abbreviation}]</span>}
                                                    <span className="text-[11px] text-slate-600">· Grade {pm.grade}</span>
                                                    {pm.note && <span className="text-[11px] text-slate-500">({pm.note})</span>}
                                                </div>
                                                {canViewMaps && (
                                                    <a
                                                        href={route('admin.symptom_medicine_map.index', { symptom_id: activeSymptom.id })}
                                                        target="_blank"
                                                        rel="noopener noreferrer"
                                                        className="text-[11px] font-bold text-teal-700 hover:underline shrink-0"
                                                    >
                                                        Review in Symptom Map ↗
                                                    </a>
                                                )}
                                            </div>
                                        ))}
                                    </div>
                                </div>
                            )}
                        </>
                    )}

                    {/* Tab 2: Quick Edit / Quick Create Rubric Form */}
                    {activeTab === 'form' && showFormTab && (
                        <form id="rubric-quick-manage-form" onSubmit={handleSaveRubric} className="space-y-4 text-xs">
                            {formBanner && (
                                <div className="rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-xs text-rose-800">
                                    {formBanner}
                                </div>
                            )}

                            <div className="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                <div className="sm:col-span-2">
                                    <label htmlFor="rubric-modal-name-en" className="block font-bold text-slate-800 mb-1">
                                        Rubric / Symptom Name (English) <span className="text-rose-500">*</span>
                                    </label>
                                    <input
                                        id="rubric-modal-name-en"
                                        name="name_en"
                                        type="text"
                                        required
                                        value={form.name_en}
                                        onChange={(e) => setForm((prev) => ({ ...prev, name_en: e.target.value }))}
                                        className="w-full min-h-[40px] rounded-lg border-slate-300 text-xs focus:border-teal-500 focus:ring-teal-500"
                                        placeholder="e.g. Vertigo on rising from bed or turning head"
                                    />
                                    {formErrors.name_en && <p className="mt-1 text-rose-600">{formErrors.name_en[0]}</p>}
                                </div>

                                <div>
                                    <label htmlFor="rubric-modal-code" className="block font-bold text-slate-800 mb-1">
                                        Code
                                    </label>
                                    <input
                                        id="rubric-modal-code"
                                        name="code"
                                        type="text"
                                        value={form.code}
                                        onChange={(e) => setForm((prev) => ({ ...prev, code: e.target.value }))}
                                        className="w-full min-h-[40px] rounded-lg border-slate-300 font-mono text-xs focus:border-teal-500 focus:ring-teal-500"
                                        placeholder="e.g. VERT-04"
                                    />
                                    {formErrors.code && <p className="mt-1 text-rose-600">{formErrors.code[0]}</p>}
                                </div>
                            </div>

                            <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label htmlFor="rubric-modal-category" className="block font-bold text-slate-800 mb-1">
                                        Kent / Synthesis Chapter
                                    </label>
                                    <select
                                        id="rubric-modal-category"
                                        name="category"
                                        value={form.category}
                                        onChange={(e) => setForm((prev) => ({ ...prev, category: e.target.value }))}
                                        className="w-full min-h-[40px] pr-8 rounded-lg border-slate-300 text-xs focus:border-teal-500 focus:ring-teal-500"
                                    >
                                        {REPERTORY_CHAPTER_OPTIONS.map((opt) => (
                                            <option key={opt.value} value={opt.value}>{opt.label}</option>
                                        ))}
                                    </select>
                                </div>

                                <div>
                                    <label htmlFor="rubric-modal-source" className="block font-bold text-slate-800 mb-1">
                                        Repertory Source
                                    </label>
                                    <select
                                        id="rubric-modal-source"
                                        name="repertory_source"
                                        value={form.repertory_source}
                                        onChange={(e) => setForm((prev) => ({ ...prev, repertory_source: e.target.value }))}
                                        className="w-full min-h-[40px] pr-8 rounded-lg border-slate-300 text-xs focus:border-teal-500 focus:ring-teal-500"
                                    >
                                        {REPERTORY_SOURCES.map((src) => (
                                            <option key={src} value={src}>{src}</option>
                                        ))}
                                    </select>
                                </div>
                            </div>

                            <div>
                                <label htmlFor="rubric-modal-rubric-path" className="block font-bold text-slate-800 mb-1">
                                    RADAR Hierarchy Path
                                </label>
                                <input
                                    id="rubric-modal-rubric-path"
                                    name="rubric_path"
                                    type="text"
                                    value={form.rubric_path}
                                    onChange={(e) => setForm((prev) => ({ ...prev, rubric_path: e.target.value }))}
                                    className="w-full min-h-[40px] rounded-lg border-slate-300 font-mono text-xs focus:border-teal-500 focus:ring-teal-500"
                                    placeholder="e.g. THROAT > INFLAMMATION > tonsils > stitching to ear"
                                />
                                {formErrors.rubric_path && <p className="mt-1 text-rose-600">{formErrors.rubric_path[0]}</p>}
                            </div>

                            <div>
                                <label htmlFor="rubric-modal-name-bn" className="block font-bold text-slate-800 mb-1">
                                    Bengali Translation (বাংলা অর্থ)
                                </label>
                                <input
                                    id="rubric-modal-name-bn"
                                    name="name_bn"
                                    type="text"
                                    value={form.name_bn}
                                    onChange={(e) => setForm((prev) => ({ ...prev, name_bn: e.target.value }))}
                                    className="w-full min-h-[40px] rounded-lg border-slate-300 text-xs focus:border-teal-500 focus:ring-teal-500"
                                    placeholder="বাংলায় লক্ষণের বিস্তারিত বিবরণ..."
                                />
                            </div>

                            <div>
                                <label htmlFor="rubric-modal-modalities" className="block font-bold text-slate-800 mb-1">
                                    Clinical Modalities (&lt; Aggravation / &gt; Amelioration)
                                </label>
                                <textarea
                                    id="rubric-modal-modalities"
                                    name="modalities"
                                    rows={2}
                                    value={form.modalities}
                                    onChange={(e) => setForm((prev) => ({ ...prev, modalities: e.target.value }))}
                                    className="w-full rounded-lg border-slate-300 text-xs focus:border-teal-500 focus:ring-teal-500"
                                    placeholder="< Night, cold air, swallowing; > Warm drinks, rest..."
                                />
                            </div>

                            <div>
                                <label htmlFor="rubric-modal-cross-refs" className="block font-bold text-slate-800 mb-1">
                                    Cross-References
                                </label>
                                <input
                                    id="rubric-modal-cross-refs"
                                    name="cross_references"
                                    type="text"
                                    value={form.cross_references}
                                    onChange={(e) => setForm((prev) => ({ ...prev, cross_references: e.target.value }))}
                                    className="w-full min-h-[40px] rounded-lg border-slate-300 text-xs focus:border-teal-500 focus:ring-teal-500"
                                    placeholder="Related rubrics or chapter links..."
                                />
                            </div>
                        </form>
                    )}

                    {/* Tab 3: Propose Remedy Map Form */}
                    {activeTab === 'map' && showMapTab && (
                        <form id="rubric-quick-map-form" onSubmit={handleCreateMapping} className="space-y-4 text-xs">
                            <div className="rounded-xl border border-amber-200 bg-amber-50 p-3 text-xs text-amber-950 leading-relaxed">
                                Proposed mappings are saved safely as <strong>Draft</strong> entries without interrupting your active consultation. Submit &amp; approve them in Symptom Map before they alter RADAR CDSS scoring.
                            </div>

                            <div>
                                <span className="block font-bold text-slate-800 mb-1">
                                    Homeopathic Remedy <span className="text-rose-500">*</span>
                                </span>
                                <HomeopathicRemedySelector
                                    medicines={medicines}
                                    value={mapForm.medicine_id}
                                    index="quick-map"
                                    onChange={(selectedId) => setMapForm((prev) => ({ ...prev, medicine_id: selectedId }))}
                                    error={mapErrors.medicine_id?.[0]}
                                />
                            </div>

                            <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label htmlFor="rubric-map-priority" className="block font-bold text-slate-800 mb-1">
                                        Repertory Grade (4 → 1) <span className="text-rose-500">*</span>
                                    </label>
                                    <select
                                        id="rubric-map-priority"
                                        name="priority"
                                        value={mapForm.priority}
                                        onChange={(e) => setMapForm((prev) => ({ ...prev, priority: e.target.value }))}
                                        className="w-full min-h-[40px] pr-8 rounded-lg border-slate-300 text-xs focus:border-teal-500 focus:ring-teal-500"
                                    >
                                        <option value="4">Grade 4 — Bold / Keynote</option>
                                        <option value="3">Grade 3 — Italics / Strong</option>
                                        <option value="2">Grade 2 — Moderate</option>
                                        <option value="1">Grade 1 — Ordinary</option>
                                    </select>
                                    {mapErrors.priority && <p className="mt-1 text-rose-600">{mapErrors.priority[0]}</p>}
                                </div>

                                <div>
                                    <label htmlFor="rubric-map-source" className="block font-bold text-slate-800 mb-1">
                                        Literature Citation Source
                                    </label>
                                    <input
                                        id="rubric-map-source"
                                        name="source_title"
                                        type="text"
                                        value={mapForm.source_title}
                                        onChange={(e) => setMapForm((prev) => ({ ...prev, source_title: e.target.value }))}
                                        className="w-full min-h-[40px] rounded-lg border-slate-300 text-xs focus:border-teal-500 focus:ring-teal-500"
                                        placeholder="e.g. Kent Repertory, Boericke Materia Medica"
                                    />
                                    {mapErrors.source_title && <p className="mt-1 text-rose-600">{mapErrors.source_title[0]}</p>}
                                </div>
                            </div>

                            <div>
                                <label htmlFor="rubric-map-note" className="block font-bold text-slate-800 mb-1">
                                    Clinical Mapping Note
                                </label>
                                <textarea
                                    id="rubric-map-note"
                                    name="note"
                                    rows={3}
                                    value={mapForm.note}
                                    onChange={(e) => setMapForm((prev) => ({ ...prev, note: e.target.value }))}
                                    className="w-full rounded-lg border-slate-300 text-xs focus:border-teal-500 focus:ring-teal-500"
                                    placeholder="Keynote differentiation, thermal or modality qualifier..."
                                />
                                {mapErrors.note && <p className="mt-1 text-rose-600">{mapErrors.note[0]}</p>}
                            </div>
                        </form>
                    )}
                </div>

                {/* Pinned Action Footer */}
                <div className="shrink-0 border-t border-slate-200 bg-slate-50 px-4 py-3 sm:px-6 flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
                    <div className="flex flex-wrap items-center gap-2 text-xs">
                        {mode !== 'create' && activeSymptom?.id && canUpdateSymptom && (
                            <a
                                href={route('admin.symptoms.edit', activeSymptom.id)}
                                target="_blank"
                                rel="noopener noreferrer"
                                className="inline-flex items-center gap-1 min-h-[40px] sm:min-h-[34px] px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white text-slate-700 hover:bg-slate-100 font-semibold transition"
                            >
                                Edit in Symptoms ↗
                            </a>
                        )}
                        {mode !== 'create' && activeSymptom?.id && canViewMaps && (
                            <a
                                href={route('admin.symptom_medicine_map.index', { symptom_id: activeSymptom.id })}
                                target="_blank"
                                rel="noopener noreferrer"
                                className="inline-flex items-center gap-1 min-h-[40px] sm:min-h-[34px] px-2.5 py-1.5 rounded-lg border border-teal-300 bg-teal-50 text-teal-800 hover:bg-teal-100 font-semibold transition"
                            >
                                Manage Mappings ↗
                            </a>
                        )}
                    </div>

                    <div className="flex flex-wrap items-center justify-end gap-2">
                        <button
                            type="button"
                            onClick={onClose}
                            className="min-h-[44px] sm:min-h-[38px] px-4 py-2 rounded-lg border border-slate-300 bg-white text-slate-700 hover:bg-slate-100 text-xs font-semibold transition cursor-pointer"
                        >
                            Close
                        </button>

                        {activeTab === 'form' && showFormTab && (
                            <button
                                type="submit"
                                form="rubric-quick-manage-form"
                                disabled={formSaving}
                                className="min-h-[44px] sm:min-h-[38px] px-4 py-2 rounded-lg bg-teal-700 hover:bg-teal-800 text-white text-xs font-bold shadow-xs transition disabled:opacity-50 cursor-pointer"
                            >
                                {formSaving ? 'Saving...' : mode === 'create' ? 'Save Rubric to Catalog' : 'Save Rubric Changes'}
                            </button>
                        )}

                        {activeTab === 'map' && showMapTab && (
                            <button
                                type="submit"
                                form="rubric-quick-map-form"
                                disabled={mapSaving || !mapForm.medicine_id}
                                className="min-h-[44px] sm:min-h-[38px] px-4 py-2 rounded-lg bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-bold shadow-xs transition disabled:opacity-50 cursor-pointer"
                            >
                                {mapSaving ? 'Queuing...' : 'Queue Draft Mapping'}
                            </button>
                        )}

                        {activeTab === 'details' && activeSymptom && onToggleSelect && (
                            <button
                                type="button"
                                disabled={maxSelectedReached}
                                onClick={() => {
                                    onToggleSelect(activeSymptom.id, !isSelected);
                                    onClose();
                                }}
                                className={`min-h-[44px] sm:min-h-[38px] px-4 py-2 rounded-lg text-xs font-bold shadow-xs transition disabled:opacity-50 cursor-pointer ${
                                    isSelected
                                        ? 'bg-rose-600 hover:bg-rose-700 text-white'
                                        : 'bg-primary-700 hover:bg-primary-800 text-white'
                                }`}
                            >
                                {isSelected
                                    ? '✕ Unmark Rubric from Case'
                                    : maxSelectedReached
                                        ? 'Max 20 Rubrics Reached'
                                        : '✓ Mark Rubric for Case'}
                            </button>
                        )}
                    </div>
                </div>
            </section>
        </div>
    );
}
