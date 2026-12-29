import RepertoryAnalysisMatrix from '@/Components/RepertoryAnalysisMatrix';
import RubricDetailModal from '@/Components/RubricDetailModal';
import { REPERTORY_CHAPTER_CONFIG } from '@/Components/RepertoryChapters';
import usePermission from '@/Components/usePermission';
import { useMemo, useState } from 'react';

export default function HomeopathicRepertorySection({
    symptoms = [],
    medicines = [],
    selectedSymptomIds = [],
    onToggleSymptom,
    onClearSymptoms,
    onSymptomSaved,
    suggestions = [],
    onReviewSuggestion,
    showSection,
    onToggleSection,
}) {
    const can = usePermission();
    const canCreateSymptom = can('symptoms.create');
    const canViewSymptoms = can('symptoms.view');
    const canViewMaps = can('symptom_medicine_map.view');

    const [symptomFilter, setSymptomFilter] = useState('');
    const [chapterFilter, setChapterFilter] = useState('all');
    const [showFullCardDetails, setShowFullCardDetails] = useState(false);
    const [detailModal, setDetailModal] = useState({
        isOpen: false,
        mode: 'inspect',
        symptom: null,
    });

    const chapterCounts = useMemo(() => {
        const counts = { all: symptoms.length };
        symptoms.forEach((s) => {
            const cat = s.category || 'other';
            counts[cat] = (counts[cat] || 0) + 1;
        });
        return counts;
    }, [symptoms]);

    const activeChapters = useMemo(
        () => Object.entries(REPERTORY_CHAPTER_CONFIG).filter(([key]) => (chapterCounts[key] || 0) > 0),
        [chapterCounts]
    );

    const selectedSymptoms = useMemo(
        () => symptoms.filter((s) => selectedSymptomIds.includes(s.id)),
        [symptoms, selectedSymptomIds]
    );

    const filteredSymptoms = useMemo(() => {
        const q = symptomFilter.trim().toLowerCase();
        return symptoms.filter((s) => {
            const matchesChapter = chapterFilter === 'all' || (s.category || 'other') === chapterFilter;
            if (!matchesChapter) return false;
            if (!q) return true;

            return (
                (s.name_en || '').toLowerCase().includes(q)
                || (s.name_bn || '').toLowerCase().includes(q)
                || (s.code || '').toLowerCase().includes(q)
                || (s.rubric_path || '').toLowerCase().includes(q)
                || (s.category || '').toLowerCase().includes(q)
                || (s.modalities || '').toLowerCase().includes(q)
                || (s.cross_references || '').toLowerCase().includes(q)
            );
        });
    }, [symptoms, symptomFilter, chapterFilter]);

    const openInspectModal = (sym) => {
        if (!sym) return;
        setDetailModal({
            isOpen: true,
            mode: 'inspect',
            symptom: sym,
        });
    };

    return (
        <div className="bg-white rounded-xl shadow-xs border border-gray-200 overflow-hidden">
            <div
                onClick={onToggleSection}
                className="bg-gray-50/80 px-4 sm:px-5 py-3 border-b border-gray-200 flex flex-wrap items-center justify-between gap-2 cursor-pointer hover:bg-gray-100/80 transition select-none"
            >
                <div className="flex flex-wrap items-center gap-2 min-w-0 flex-1">
                    <span className="w-6 h-6 rounded-full bg-primary-100 text-primary-700 flex items-center justify-center font-bold text-xs shrink-0">
                        3
                    </span>
                    <h3 className="text-sm font-bold text-gray-900 leading-snug">
                        Homeopathic Repertory Reference Consultation
                    </h3>
                    <span className="bg-primary-50 text-primary-700 font-bold text-xs px-2 py-0.5 rounded-full border border-primary-200 shrink-0">
                        {selectedSymptomIds.length}/20 selected
                    </span>
                </div>
                <div className="flex items-center gap-2 text-xs text-gray-500 font-semibold shrink-0">
                    {canViewSymptoms && (
                        <a
                            href={route('admin.symptoms.index')}
                            target="_blank"
                            rel="noopener noreferrer"
                            onClick={(e) => e.stopPropagation()}
                            className="hidden lg:inline-flex items-center gap-1 px-2 py-1 rounded-md border border-gray-200 bg-white text-[11px] font-semibold text-teal-700 hover:bg-teal-50 transition"
                            title="Open Repertory Symptoms Manager in new tab (preserves visit draft)"
                        >
                            Manage Rubrics ↗
                        </a>
                    )}
                    {canViewMaps && (
                        <a
                            href={route('admin.symptom_medicine_map.index')}
                            target="_blank"
                            rel="noopener noreferrer"
                            onClick={(e) => e.stopPropagation()}
                            className="hidden lg:inline-flex items-center gap-1 px-2 py-1 rounded-md border border-gray-200 bg-white text-[11px] font-semibold text-teal-700 hover:bg-teal-50 transition"
                            title="Open Symptom-Medicine Map Manager in new tab (preserves visit draft)"
                        >
                            Manage Maps ↗
                        </a>
                    )}
                    <span className="hidden sm:inline">{showSection ? 'Hide' : 'Show'} Rubrics</span>
                    <span>{showSection ? '▲' : '▼'}</span>
                </div>
            </div>

            {showSection && (
                <div className="p-4 sm:p-5 space-y-4">
                    <div className="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                        <p className="text-xs text-gray-600 leading-relaxed">
                            Filter by Kent/Synthesis chapter or search code/rubric path. Click <strong className="text-gray-800">Details</strong> on any card to inspect full bilingual meaning, modalities, &amp; mapped remedies before marking (up to 20 symptoms).
                        </p>
                        <div className="flex flex-wrap items-center gap-2 shrink-0">
                            <div className="w-full sm:w-64 lg:w-68">
                                <input
                                    id="repertory-rubric-search"
                                    name="repertory_rubric_search"
                                    aria-label="Filter repertory rubrics"
                                    type="text"
                                    value={symptomFilter}
                                    onChange={(e) => setSymptomFilter(e.target.value)}
                                    placeholder="🔍 Filter rubrics (MIND-01, লক্ষণ, throat)..."
                                    className="w-full min-h-[40px] sm:min-h-[34px] text-xs rounded-lg border-gray-300 py-1.5 px-2.5 focus:border-primary-500 focus:ring-primary-500"
                                />
                            </div>
                            <button
                                type="button"
                                onClick={() => setShowFullCardDetails((prev) => !prev)}
                                className={`min-h-[40px] sm:min-h-[34px] px-2.5 py-1.5 rounded-lg border text-xs font-semibold transition cursor-pointer ${
                                    showFullCardDetails
                                        ? 'bg-primary-700 text-white border-primary-700 shadow-2xs'
                                        : 'bg-white text-gray-700 border-gray-300 hover:bg-gray-50'
                                }`}
                            >
                                {showFullCardDetails ? 'Compact Grid' : 'Full Details View'}
                            </button>
                            {canCreateSymptom && (
                                <button
                                    type="button"
                                    onClick={() => setDetailModal({ isOpen: true, mode: 'create', symptom: null })}
                                    className="min-h-[40px] sm:min-h-[34px] px-2.5 py-1.5 rounded-lg bg-teal-700 hover:bg-teal-800 text-white text-xs font-bold shadow-2xs transition cursor-pointer"
                                >
                                    + New Rubric
                                </button>
                            )}
                        </div>
                    </div>

                    {/* Chapter Filter Strip */}
                    {activeChapters.length > 0 && (
                        <div className="flex items-center gap-1.5 overflow-x-auto pb-1">
                            <button
                                type="button"
                                onClick={() => setChapterFilter('all')}
                                className={`min-h-[40px] sm:min-h-[30px] px-3 py-1 rounded-full text-[11px] font-semibold border whitespace-nowrap transition cursor-pointer ${
                                    chapterFilter === 'all'
                                        ? 'bg-primary-700 text-white border-primary-700 shadow-2xs'
                                        : 'bg-white text-gray-700 border-gray-200 hover:bg-gray-50'
                                }`}
                            >
                                All ({chapterCounts.all || 0})
                            </button>
                            {activeChapters.map(([key, cfg]) => (
                                <button
                                    key={key}
                                    type="button"
                                    onClick={() => setChapterFilter(chapterFilter === key ? 'all' : key)}
                                    className={`min-h-[40px] sm:min-h-[30px] inline-flex items-center gap-1 px-3 py-1 rounded-full text-[11px] font-semibold border whitespace-nowrap transition cursor-pointer ${
                                        chapterFilter === key
                                            ? 'bg-primary-700 text-white border-primary-700 shadow-2xs'
                                            : 'bg-white text-gray-700 border-gray-200 hover:bg-gray-50'
                                    }`}
                                >
                                    <span>{cfg.icon}</span>
                                    <span>{cfg.label.split(' & ')[0]}</span>
                                    <span className="opacity-75 text-[10px]">({chapterCounts[key]})</span>
                                </button>
                            ))}
                        </div>
                    )}

                    {/* Selected Symptom Chips */}
                    {selectedSymptoms.length > 0 && (
                        <div className="flex flex-wrap items-center gap-1.5 rounded-xl bg-teal-50/60 border border-teal-200 p-2.5">
                            <span className="text-[11px] font-bold text-teal-800 mr-1">Selected Case Rubrics:</span>
                            {selectedSymptoms.map((s) => (
                                <div
                                    key={s.id}
                                    className="inline-flex items-center rounded-md bg-white border border-teal-300 text-[11px] font-semibold text-teal-900 overflow-hidden shadow-2xs"
                                >
                                    <button
                                        type="button"
                                        onClick={() => openInspectModal(s)}
                                        className="inline-flex items-center gap-1 min-h-[36px] sm:min-h-[26px] px-2 py-0.5 hover:bg-teal-50 transition cursor-pointer"
                                        title={`Inspect details for ${s.code || ''} ${s.name_en}`}
                                    >
                                        {s.code && <span className="font-mono text-[10px] text-teal-700">{s.code}</span>}
                                        <span className="max-w-[180px] truncate">{s.name_en}</span>
                                    </button>
                                    <button
                                        type="button"
                                        onClick={() => onToggleSymptom(s.id, false)}
                                        className="min-h-[36px] min-w-[28px] sm:min-h-[26px] sm:min-w-[22px] px-1.5 text-gray-500 hover:bg-rose-50 hover:text-rose-700 border-l border-teal-200 transition cursor-pointer flex items-center justify-center"
                                        aria-label={`Remove ${s.name_en}`}
                                        title="Unmark rubric"
                                    >
                                        ×
                                    </button>
                                </div>
                            ))}
                            {onClearSymptoms && selectedSymptoms.length > 1 && (
                                <button
                                    type="button"
                                    onClick={onClearSymptoms}
                                    className="ml-auto text-[11px] font-semibold text-rose-700 hover:underline px-2 py-1 cursor-pointer"
                                >
                                    Clear all
                                </button>
                            )}
                        </div>
                    )}

                    {/* Rubrics Grid */}
                    <div className="grid grid-cols-1 lg:grid-cols-2 xl:grid-cols-4 gap-2.5 max-h-[min(32rem,60vh)] overflow-y-auto overscroll-contain p-3 border border-gray-200 rounded-xl bg-gray-50/40">
                        {filteredSymptoms.length === 0 ? (
                            <div className="col-span-full text-center py-6 text-xs text-gray-500">
                                No rubrics matching &quot;{symptomFilter || chapterFilter}&quot;.
                            </div>
                        ) : (
                            filteredSymptoms.map((s) => {
                                const isSelected = selectedSymptomIds.includes(s.id);
                                const disabled = !isSelected && selectedSymptomIds.length >= 20;
                                const remedyCount = Number(s.approved_medicines_count ?? 0);
                                return (
                                    <div
                                        key={s.id}
                                        className={`flex flex-col justify-between gap-2 p-2.5 rounded-lg text-xs border transition ${
                                            isSelected
                                                ? 'bg-primary-50/80 border-primary-400 text-primary-950 shadow-2xs'
                                                : 'bg-white border-gray-200 text-gray-700 hover:border-gray-300'
                                        }`}
                                    >
                                        <div className="flex items-start justify-between gap-2">
                                            <label className="flex items-start gap-2 flex-1 min-w-0 cursor-pointer">
                                                <input
                                                    type="checkbox"
                                                    value={s.id}
                                                    checked={isSelected}
                                                    disabled={disabled}
                                                    onChange={(e) => onToggleSymptom(s.id, e.target.checked)}
                                                    className="mt-0.5 rounded border-gray-300 text-primary-600 focus:ring-primary-500 h-4 w-4 disabled:cursor-not-allowed disabled:opacity-40 shrink-0"
                                                />
                                                <div className="min-w-0 flex-1 space-y-1">
                                                    <div className="flex items-center gap-1.5 flex-wrap">
                                                        {s.code && (
                                                            <span className="font-mono text-[10px] font-bold px-1.5 py-0.5 rounded bg-gray-100 text-gray-700 border border-gray-200">
                                                                {s.code}
                                                            </span>
                                                        )}
                                                        {remedyCount > 0 && (
                                                            <span className="text-[10px] font-semibold px-1.5 py-0.5 rounded bg-emerald-50 text-emerald-800 border border-emerald-200">
                                                                {remedyCount} {remedyCount === 1 ? 'remedy' : 'remedies'}
                                                            </span>
                                                        )}
                                                    </div>
                                                    <div className={`font-semibold leading-snug text-gray-900 ${showFullCardDetails ? '' : 'line-clamp-2'}`}>
                                                        {s.name_en}
                                                    </div>
                                                </div>
                                            </label>

                                            <button
                                                type="button"
                                                onClick={() => openInspectModal(s)}
                                                className="shrink-0 min-h-[34px] sm:min-h-[26px] px-2 py-1 rounded-md border border-teal-200 bg-teal-50/70 hover:bg-teal-100 text-teal-800 text-[11px] font-bold transition cursor-pointer"
                                                aria-label={`View details for ${s.code || s.name_en}`}
                                            >
                                                Details
                                            </button>
                                        </div>

                                        {(s.name_bn || s.modalities || (showFullCardDetails && (s.rubric_path || s.cross_references))) && (
                                            <div
                                                onClick={() => openInspectModal(s)}
                                                className="pl-6 space-y-0.5 cursor-pointer"
                                            >
                                                {s.name_bn && (
                                                    <div className={`text-[11px] text-gray-600 ${showFullCardDetails ? 'leading-relaxed' : 'truncate'}`}>
                                                        {s.name_bn}
                                                    </div>
                                                )}
                                                {s.modalities && (
                                                    <div className={`text-[10px] text-amber-800 ${showFullCardDetails ? 'leading-relaxed' : 'truncate'}`}>
                                                        {s.modalities}
                                                    </div>
                                                )}
                                                {showFullCardDetails && s.rubric_path && (
                                                    <div className="text-[10px] font-mono text-gray-500 pt-0.5 break-words">
                                                        {s.rubric_path}
                                                    </div>
                                                )}
                                                {showFullCardDetails && s.cross_references && (
                                                    <div className="text-[10px] text-teal-700 pt-0.5 break-words">
                                                        Cross-ref: {s.cross_references}
                                                    </div>
                                                )}
                                            </div>
                                        )}
                                    </div>
                                );
                            })
                        )}
                    </div>

                    {/* RADAR Analysis Matrix + Ranked Remedy Suggestions */}
                    <RepertoryAnalysisMatrix
                        suggestions={suggestions}
                        selectedSymptomIds={selectedSymptomIds}
                        symptoms={symptoms}
                        onReviewSuggestion={onReviewSuggestion}
                        onInspectSymptom={(symId) => {
                            const target = symptoms.find((item) => Number(item.id) === Number(symId));
                            if (target) {
                                openInspectModal(target);
                            }
                        }}
                    />

                    <p className="text-xs text-slate-600">
                        Repertory references are not proof of clinical effectiveness or suitability and must not replace established medical treatment. No patient-specific treatment rule is applied.
                    </p>
                </div>
            )}

            <RubricDetailModal
                isOpen={detailModal.isOpen}
                mode={detailModal.mode}
                symptom={detailModal.symptom}
                medicines={medicines}
                isSelected={Boolean(detailModal.symptom && selectedSymptomIds.includes(detailModal.symptom.id))}
                maxSelectedReached={Boolean(
                    detailModal.symptom
                    && !selectedSymptomIds.includes(detailModal.symptom.id)
                    && selectedSymptomIds.length >= 20
                )}
                onToggleSelect={onToggleSymptom}
                onReviewSuggestion={onReviewSuggestion}
                onSymptomSaved={onSymptomSaved}
                onClose={() => setDetailModal({ isOpen: false, mode: 'inspect', symptom: null })}
            />
        </div>
    );
}
