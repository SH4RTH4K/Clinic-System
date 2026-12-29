import RepertoryAnalysisMatrix from '@/Components/RepertoryAnalysisMatrix';
import { REPERTORY_CHAPTER_CONFIG } from '@/Components/RepertoryChapters';
import { useMemo, useState } from 'react';

export default function HomeopathicRepertorySection({
    symptoms = [],
    selectedSymptomIds = [],
    onToggleSymptom,
    onClearSymptoms,
    suggestions = [],
    onReviewSuggestion,
    showSection,
    onToggleSection,
}) {
    const [symptomFilter, setSymptomFilter] = useState('');
    const [chapterFilter, setChapterFilter] = useState('all');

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
            );
        });
    }, [symptoms, symptomFilter, chapterFilter]);

    return (
        <div className="bg-white rounded-xl shadow-xs border border-gray-200 overflow-hidden">
            <div
                onClick={onToggleSection}
                className="bg-gray-50/80 px-4 sm:px-5 py-3 border-b border-gray-200 flex items-center justify-between gap-2 cursor-pointer hover:bg-gray-100/80 transition select-none"
            >
                <div className="flex items-center gap-2 min-w-0">
                    <span className="w-6 h-6 rounded-full bg-primary-100 text-primary-700 flex items-center justify-center font-bold text-xs shrink-0">
                        3
                    </span>
                    <h3 className="text-sm font-bold text-gray-900 truncate">
                        Homeopathic Repertory Reference Consultation
                    </h3>
                    <span className="bg-primary-50 text-primary-700 font-bold text-xs px-2 py-0.5 rounded-full border border-primary-200 shrink-0">
                        {selectedSymptomIds.length}/20 selected
                    </span>
                </div>
                <div className="flex items-center gap-2 text-xs text-gray-500 font-semibold shrink-0">
                    <span className="hidden sm:inline">{showSection ? 'Hide' : 'Show'} Rubrics</span>
                    <span>{showSection ? '▲' : '▼'}</span>
                </div>
            </div>

            {showSection && (
                <div className="p-4 sm:p-5 space-y-4">
                    <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <p className="text-xs text-gray-600">
                            Filter by Kent/Synthesis chapter or search code/rubric path. Select up to 20 symptoms to run RADAR-style Grade 4→1 repertorization.
                        </p>
                        <div className="w-full sm:w-72 shrink-0">
                            <input
                                type="text"
                                value={symptomFilter}
                                onChange={(e) => setSymptomFilter(e.target.value)}
                                placeholder="🔍 Filter rubrics (MIND-01, লক্ষণ, vertigo)..."
                                className="w-full text-xs rounded-lg border-gray-300 py-1.5 px-2.5 focus:border-primary-500 focus:ring-primary-500"
                            />
                        </div>
                    </div>

                    {/* Chapter Filter Strip */}
                    {activeChapters.length > 0 && (
                        <div className="flex items-center gap-1.5 overflow-x-auto pb-1">
                            <button
                                type="button"
                                onClick={() => setChapterFilter('all')}
                                className={`px-2.5 py-1 rounded-full text-[11px] font-semibold border whitespace-nowrap transition cursor-pointer ${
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
                                    className={`inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-semibold border whitespace-nowrap transition cursor-pointer ${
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
                                <button
                                    key={s.id}
                                    type="button"
                                    onClick={() => onToggleSymptom(s.id, false)}
                                    className="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-white border border-teal-300 text-[11px] font-semibold text-teal-900 hover:bg-rose-50 hover:border-rose-300 hover:text-rose-800 transition cursor-pointer"
                                    title={s.rubric_path || s.name_en}
                                >
                                    {s.code && <span className="font-mono text-[10px] text-teal-700">{s.code}</span>}
                                    <span className="max-w-[180px] truncate">{s.name_en}</span>
                                    <span className="text-gray-400">×</span>
                                </button>
                            ))}
                            {onClearSymptoms && selectedSymptoms.length > 1 && (
                                <button
                                    type="button"
                                    onClick={onClearSymptoms}
                                    className="ml-auto text-[11px] font-semibold text-rose-700 hover:underline px-1.5 py-0.5 cursor-pointer"
                                >
                                    Clear all
                                </button>
                            )}
                        </div>
                    )}

                    {/* Rubrics Grid */}
                    <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-2 max-h-[min(30rem,58vh)] overflow-y-auto overscroll-contain p-3 border border-gray-200 rounded-xl bg-gray-50/40">
                        {filteredSymptoms.length === 0 ? (
                            <div className="col-span-full text-center py-6 text-xs text-gray-400">
                                No rubrics matching &quot;{symptomFilter || chapterFilter}&quot;.
                            </div>
                        ) : (
                            filteredSymptoms.map((s) => {
                                const isSelected = selectedSymptomIds.includes(s.id);
                                const disabled = !isSelected && selectedSymptomIds.length >= 20;
                                return (
                                    <label
                                        key={s.id}
                                        title={s.rubric_path || s.modalities || s.name_en}
                                        className={`flex items-start gap-2 p-2.5 rounded-lg text-xs cursor-pointer border transition ${
                                            isSelected
                                                ? 'bg-primary-50/80 border-primary-400 text-primary-950 font-semibold shadow-2xs'
                                                : 'bg-white border-gray-200 text-gray-700 hover:bg-gray-100 hover:border-gray-300'
                                        }`}
                                    >
                                        <input
                                            type="checkbox"
                                            value={s.id}
                                            checked={isSelected}
                                            disabled={disabled}
                                            onChange={(e) => onToggleSymptom(s.id, e.target.checked)}
                                            className="mt-0.5 rounded border-gray-300 text-primary-600 focus:ring-primary-500 h-3.5 w-3.5 disabled:cursor-not-allowed disabled:opacity-40 shrink-0"
                                        />
                                        <div className="min-w-0 flex-1 space-y-0.5">
                                            <div className="flex items-center gap-1.5 flex-wrap">
                                                {s.code && (
                                                    <span className="font-mono text-[10px] font-bold px-1 py-0.2 rounded bg-gray-100 text-gray-700 border border-gray-200">
                                                        {s.code}
                                                    </span>
                                                )}
                                                <span className="font-medium leading-snug line-clamp-2">
                                                    {s.name_en}
                                                </span>
                                            </div>
                                            {s.name_bn && (
                                                <div className="text-[11px] text-gray-500 truncate">{s.name_bn}</div>
                                            )}
                                            {s.modalities && (
                                                <div className="text-[10px] text-amber-800/80 truncate">{s.modalities}</div>
                                            )}
                                        </div>
                                    </label>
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
                    />

                    <p className="text-xs text-slate-600">
                        Repertory references are not proof of clinical effectiveness or suitability and must not replace established medical treatment. No patient-specific treatment rule is applied.
                    </p>
                </div>
            )}
        </div>
    );
}
