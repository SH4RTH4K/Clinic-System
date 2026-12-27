import { useState } from 'react';

const GRADE_STYLES = {
    4: 'bg-purple-600 text-white font-extrabold',
    3: 'bg-indigo-600 text-white font-bold',
    2: 'bg-teal-100 text-teal-900 font-semibold border border-teal-300',
    1: 'bg-amber-50 text-amber-800 font-medium border border-amber-200',
};

export default function RepertoryAnalysisMatrix({ suggestions = [], selectedSymptomIds = [], symptoms = [], onReviewSuggestion }) {
    const [viewMode, setViewMode] = useState('matrix');
    const [activeMateriaMedica, setActiveMateriaMedica] = useState(null);

    if (!Array.isArray(suggestions) || suggestions.length === 0) {
        return null;
    }

    const selectedSymptoms = selectedSymptomIds
        .map((id) => symptoms.find((s) => Number(s.id) === Number(id)))
        .filter(Boolean);

    const topRemedies = suggestions.slice(0, 8);

    const getCellGrade = (remedy, symptomId) => {
        const list = Array.isArray(remedy.matched_symptoms) ? remedy.matched_symptoms : [];
        return list.find((item) => Number(item.symptom_id) === Number(symptomId));
    };

    return (
        <div className="bg-emerald-50/70 border border-emerald-300 p-4 rounded-xl space-y-3 shadow-xs">
            <div className="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h4 className="text-xs font-bold text-emerald-950 uppercase tracking-wider flex items-center gap-1.5">
                        <span>⚡</span> Approved Repertorization Analysis (RADAR Matrix)
                    </h4>
                    <p className="text-[11px] text-emerald-800/90 mt-0.5">
                        Ranked by symptom coverage &amp; cumulative grade (Grade 4 = Keynote … Grade 1 = Ordinary). Reference only; assess independently.
                    </p>
                </div>
                <div className="inline-flex rounded-lg bg-white/90 p-0.5 border border-emerald-200 text-[11px]">
                    <button
                        type="button"
                        onClick={() => setViewMode('matrix')}
                        className={`px-2.5 py-1 rounded-md font-semibold transition ${
                            viewMode === 'matrix' ? 'bg-emerald-600 text-white shadow-2xs' : 'text-emerald-900 hover:bg-emerald-50'
                        }`}
                    >
                        Matrix Sheet
                    </button>
                    <button
                        type="button"
                        onClick={() => setViewMode('chips')}
                        className={`px-2.5 py-1 rounded-md font-semibold transition ${
                            viewMode === 'chips' ? 'bg-emerald-600 text-white shadow-2xs' : 'text-emerald-900 hover:bg-emerald-50'
                        }`}
                    >
                        Quick Pills
                    </button>
                </div>
            </div>

            {viewMode === 'matrix' && selectedSymptoms.length > 0 ? (
                <div className="overflow-x-auto rounded-lg border border-emerald-200 bg-white">
                    <table className="min-w-full text-xs">
                        <thead>
                            <tr className="bg-emerald-900/95 text-white">
                                <th className="px-3 py-2 text-left font-semibold min-w-[200px]">Selected Rubric / Symptom</th>
                                {topRemedies.map((rem) => (
                                    <th key={rem.medicine_id} className="px-2.5 py-2 text-center font-bold min-w-[88px] border-l border-emerald-800">
                                        <button
                                            type="button"
                                            onClick={() => setActiveMateriaMedica(activeMateriaMedica?.medicine_id === rem.medicine_id ? null : rem)}
                                            className="hover:underline text-emerald-100 hover:text-white block w-full"
                                            title={`${rem.medicine_name}${rem.common_name ? ` (${rem.common_name})` : ''} — Click for Materia Medica keynotes`}
                                        >
                                            <span className="font-mono text-xs">{rem.abbreviation || rem.medicine_name.slice(0, 8)}</span>
                                            <span className="block text-[10px] font-normal text-emerald-200 truncate max-w-[84px] mx-auto">
                                                {rem.medicine_name}
                                            </span>
                                        </button>
                                    </th>
                                ))}
                            </tr>
                            <tr className="bg-emerald-50 text-emerald-950 border-b border-emerald-200 font-bold">
                                <td className="px-3 py-1.5 text-[11px] uppercase tracking-wider">Tot Rubrics / Cumul. Grade</td>
                                {topRemedies.map((rem) => (
                                    <td key={`tot-${rem.medicine_id}`} className="px-2 py-1.5 text-center border-l border-emerald-100">
                                        <span className="text-xs font-extrabold">{rem.reference_match_count}</span>
                                        <span className="text-emerald-700 mx-0.5">/</span>
                                        <span className="text-xs text-purple-800 font-bold">{rem.cumulative_grade ?? rem.best_priority}</span>
                                    </td>
                                ))}
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-gray-100">
                            {selectedSymptoms.map((sym) => (
                                <tr key={sym.id} className="hover:bg-gray-50/70">
                                    <td className="px-3 py-2 text-gray-800">
                                        <span className="font-mono text-[10px] bg-gray-100 text-gray-700 px-1.5 py-0.5 rounded mr-1.5">
                                            {sym.code || 'RUB'}
                                        </span>
                                        <span className="font-medium">{sym.name_en}</span>
                                    </td>
                                    {topRemedies.map((rem) => {
                                        const cell = getCellGrade(rem, sym.id);
                                        return (
                                            <td key={`${sym.id}-${rem.medicine_id}`} className="px-2 py-2 text-center border-l border-gray-100">
                                                {cell ? (
                                                    <span
                                                        className={`inline-flex w-6 h-6 items-center justify-center rounded-md text-[11px] ${GRADE_STYLES[cell.grade] || GRADE_STYLES[1]}`}
                                                        title={cell.note || `Grade ${cell.grade}`}
                                                    >
                                                        {cell.grade}
                                                    </span>
                                                ) : (
                                                    <span className="text-gray-300">—</span>
                                                )}
                                            </td>
                                        );
                                    })}
                                </tr>
                            ))}
                        </tbody>
                        <tfoot>
                            <tr className="bg-gray-50 border-t border-emerald-200">
                                <td className="px-3 py-2 text-[11px] font-semibold text-gray-600">Select to review &amp; add to draft</td>
                                {topRemedies.map((rem) => (
                                    <td key={`act-${rem.medicine_id}`} className="px-1.5 py-2 text-center border-l border-gray-100">
                                        <button
                                            type="button"
                                            onClick={() => onReviewSuggestion(rem)}
                                            className="px-2 py-1 rounded bg-emerald-600 hover:bg-emerald-700 text-white text-[10px] font-bold transition shadow-2xs whitespace-nowrap"
                                        >
                                            Review {rem.abbreviation || ''}
                                        </button>
                                    </td>
                                ))}
                            </tr>
                        </tfoot>
                    </table>
                </div>
            ) : null}

            {/* Quick Pills (always accessible or when in chips mode, and keeps Review buttons obvious) */}
            <div className="flex flex-wrap gap-2">
                {suggestions.map((sugg) => (
                    <div key={sugg.medicine_id} className="inline-flex items-center rounded-lg border border-emerald-300 bg-white shadow-2xs overflow-hidden">
                        <button
                            type="button"
                            onClick={() => onReviewSuggestion(sugg)}
                            className="inline-flex items-center gap-2 text-emerald-950 px-3 py-1.5 text-xs font-bold hover:bg-emerald-100 transition cursor-pointer"
                        >
                            <span>Review {sugg.medicine_name}</span>
                            {sugg.abbreviation && (
                                <span className="font-mono text-[10px] text-primary-700 bg-primary-50 px-1.5 py-0.5 rounded">
                                    {sugg.abbreviation}
                                </span>
                            )}
                            <span className="bg-emerald-100 text-emerald-800 text-[10px] px-2 py-0.5 rounded-full font-extrabold border border-emerald-200">
                                {sugg.reference_match_count} {sugg.reference_match_count === 1 ? 'match' : 'matches'} · {sugg.cumulative_grade ?? sugg.best_priority} pts
                            </span>
                        </button>
                        {sugg.keynotes && (
                            <button
                                type="button"
                                onClick={() => setActiveMateriaMedica(activeMateriaMedica?.medicine_id === sugg.medicine_id ? null : sugg)}
                                className="px-2 py-1.5 text-xs text-teal-700 hover:bg-teal-50 border-l border-emerald-200 font-semibold"
                                title="View RADAR Keynotes & Relationships"
                            >
                                📖
                            </button>
                        )}
                    </div>
                ))}
            </div>

            {/* Materia Medica Quick-Peek Drawer */}
            {activeMateriaMedica && (
                <div className="bg-white border border-teal-300 rounded-lg p-3.5 shadow-xs space-y-2 text-xs">
                    <div className="flex flex-wrap items-center justify-between gap-2 border-b border-gray-100 pb-2">
                        <div className="flex flex-wrap items-center gap-2">
                            <span className="font-bold text-sm text-gray-900">{activeMateriaMedica.medicine_name}</span>
                            {activeMateriaMedica.abbreviation && (
                                <span className="font-mono bg-primary-50 text-primary-800 px-2 py-0.5 rounded border border-primary-200 font-bold">
                                    {activeMateriaMedica.abbreviation}
                                </span>
                            )}
                            {activeMateriaMedica.common_name && (
                                <span className="text-gray-500 italic">({activeMateriaMedica.common_name})</span>
                            )}
                            {activeMateriaMedica.kingdom && (
                                <span className="px-2 py-0.5 rounded-full bg-slate-100 text-slate-700 font-semibold text-[10px]">
                                    {activeMateriaMedica.kingdom}
                                </span>
                            )}
                            {activeMateriaMedica.thermal_state && (
                                <span className={`px-2 py-0.5 rounded-full font-semibold text-[10px] ${
                                    activeMateriaMedica.thermal_state === 'Chilly'
                                        ? 'bg-sky-50 text-sky-800 border border-sky-200'
                                        : 'bg-orange-50 text-orange-800 border border-orange-200'
                                }`}>
                                    {activeMateriaMedica.thermal_state}
                                </span>
                            )}
                        </div>
                        <button
                            type="button"
                            onClick={() => setActiveMateriaMedica(null)}
                            className="text-gray-400 hover:text-gray-700 font-bold px-1.5 py-0.5"
                        >
                            ✕
                        </button>
                    </div>
                    {activeMateriaMedica.keynotes ? (
                        <p className="text-gray-700 leading-relaxed">{activeMateriaMedica.keynotes}</p>
                    ) : (
                        <p className="text-gray-500 italic">No keynote summary recorded yet.</p>
                    )}
                    {activeMateriaMedica.relationships && (
                        <p className="text-[11px] text-teal-800 bg-teal-50 px-2.5 py-1.5 rounded border border-teal-100">
                            <strong>Compare / Complementary:</strong> {activeMateriaMedica.relationships}
                        </p>
                    )}
                </div>
            )}
        </div>
    );
}

