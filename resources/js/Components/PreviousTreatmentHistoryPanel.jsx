import { useEffect, useState } from 'react';
import {
    buildVitalMetricsList,
    filterRepeatableItemsByPracticeType,
    formatDoseUnitLabel,
    formatMealRelationLabel,
    formatTimingLabels,
    isItemRepeatable,
    resolveDilutionInstruction,
} from '@/Utils/clinicalHistoryHelpers';
import { formatDoseQtyValue } from '@/Utils/prescriptionDose';
import { formatDurationDisplay } from '@/Utils/prescriptionDuration';

export default function PreviousTreatmentHistoryPanel({
    selectedPatient = null,
    pastVisits = [],
    lastPrescription = null,
    attachments = [],
    historyLoading = false,
    practiceType = 'homeopathy',
    config = {},
    onOpenDrawer = null,
    onRepeatLastRx = null,
    onRepeatVisitRx = null,
    onCopyVisitLabs = null,
    onOpenMedicalModal = null,
}) {
    const [isExpanded, setIsExpanded] = useState(true);
    const [selectedVisitId, setSelectedVisitId] = useState(null);

    const legacyVisitsCount = Number(selectedPatient?.legacy_visits_count || 0);
    const manualLastVisitDate = selectedPatient?.manual_last_visit_date || null;
    const isAllopathyOnly = practiceType === 'general_practice' || practiceType === 'allopathy';
    const isHomeopathyOnly = practiceType === 'homeopathy';

    useEffect(() => {
        if (pastVisits.length > 0) {
            setSelectedVisitId(pastVisits[0].id);
        } else {
            setSelectedVisitId(null);
        }
    }, [selectedPatient?.id, pastVisits]);

    if (!selectedPatient) {
        return null;
    }

    const hasDigitalVisits = pastVisits.length > 0;
    const hasLegacyHistory = legacyVisitsCount > 0 || Boolean(manualLastVisitDate);

    if (!historyLoading && !hasDigitalVisits && !hasLegacyHistory) {
        return null;
    }

    const activeVisit = pastVisits.find((visit) => visit.id === selectedVisitId) || pastVisits[0] || null;
    const totalEffectiveVisits = selectedPatient.effective_visits_count ?? (pastVisits.length + legacyVisitsCount);
    const lastVisitLabel = selectedPatient.effective_last_visit_date || activeVisit?.visit_date || manualLastVisitDate || 'Recorded';
    const lastRxRepeatableCount = lastPrescription?.items
        ? filterRepeatableItemsByPracticeType(lastPrescription.items, practiceType).length
        : 0;

    if (historyLoading && !hasDigitalVisits) {
        return (
            <div className="bg-indigo-50/70 border border-indigo-200 rounded-xl px-4 py-3 text-xs text-indigo-900 flex items-center gap-2.5 animate-pulse">
                <span aria-hidden="true">⏳</span>
                <span className="font-semibold">Loading previous patient treatment history...</span>
            </div>
        );
    }

    if (!hasDigitalVisits && hasLegacyHistory) {
        return (
            <div
                data-testid="legacy-treatment-history-banner"
                className="bg-amber-50/90 border border-amber-200 rounded-xl p-4 shadow-2xs space-y-2"
            >
                <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
                    <div className="space-y-0.5 min-w-0">
                        <div className="flex items-center gap-2 flex-wrap">
                            <span className="text-sm font-bold text-amber-950 flex items-center gap-1.5">
                                <span aria-hidden="true">📜</span> Previous Paper / Legacy Visits Recorded
                            </span>
                            <span className="inline-flex items-center bg-amber-200/80 text-amber-950 text-[11px] font-bold px-2 py-0.5 rounded-full">
                                {legacyVisitsCount} Prior Visit(s)
                            </span>
                            {manualLastVisitDate && (
                                <span className="inline-flex items-center bg-white text-amber-900 border border-amber-300 text-[11px] font-semibold px-2 py-0.5 rounded-full">
                                    Last Visit: {manualLastVisitDate}
                                </span>
                            )}
                        </div>
                        <p className="text-xs text-amber-900/90">
                            Historical visits were migrated before digital prescriptions began.
                            {selectedPatient.medical_history ? ` Permanent history: ${selectedPatient.medical_history}` : ''}
                        </p>
                    </div>
                    <div className="flex flex-wrap items-center gap-2 shrink-0">
                        {onOpenMedicalModal && (
                            <button
                                type="button"
                                onClick={onOpenMedicalModal}
                                className="min-h-10 sm:min-h-0 px-3 py-1.5 rounded-lg border border-amber-300 bg-white hover:bg-amber-100 text-amber-950 text-xs font-bold transition cursor-pointer whitespace-nowrap"
                            >
                                ✏️ Update Permanent History
                            </button>
                        )}
                        {onOpenDrawer && (
                            <button
                                type="button"
                                onClick={onOpenDrawer}
                                className="min-h-10 sm:min-h-0 px-3 py-1.5 rounded-lg border border-indigo-200 bg-white hover:bg-indigo-50 text-indigo-800 text-xs font-bold transition cursor-pointer whitespace-nowrap"
                            >
                                📜 Open History Drawer
                            </button>
                        )}
                    </div>
                </div>
            </div>
        );
    }

    const activeVitals = buildVitalMetricsList(activeVisit?.vital);
    const activeCanRepeatRx = isItemRepeatable(activeVisit, practiceType);
    const activeRepeatableCount = activeVisit
        ? filterRepeatableItemsByPracticeType(activeVisit.prescription_items || [], practiceType).length
        : 0;

    return (
        <section
            aria-label="Previous Patient Treatment History"
            data-testid="previous-treatment-history-panel"
            className="bg-indigo-50/50 border border-indigo-200 rounded-xl shadow-xs overflow-hidden"
        >
            {/* Responsive Header Strip */}
            <div className="bg-indigo-900 text-white px-4 sm:px-5 py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div className="space-y-1 min-w-0">
                    <div className="flex items-center gap-2 flex-wrap">
                        <span aria-hidden="true" className="text-base">🩺</span>
                        <h3 className="text-sm font-bold tracking-wide">
                            Previous Treatment History (পূর্ববর্তী চিকিৎসা ইতিহাস)
                        </h3>
                        <span className="inline-flex items-center bg-white/15 text-white text-[11px] font-bold px-2 py-0.5 rounded-full">
                            {pastVisits.length} Recorded{totalEffectiveVisits > pastVisits.length ? ` · ${totalEffectiveVisits} Total` : ''}
                        </span>
                    </div>
                    <p className="text-xs text-indigo-200 flex flex-wrap items-center gap-x-2 gap-y-0.5">
                        <span>Last visit: <strong className="text-white">{lastVisitLabel}</strong></span>
                        {activeVisit?.doctor?.name && (
                            <>
                                <span>•</span>
                                <span>Doctor: <strong className="text-white">{activeVisit.doctor.name}</strong></span>
                            </>
                        )}
                        {activeVisit?.final_diagnosis && (
                            <>
                                <span>•</span>
                                <span>Last Dx: <strong className="text-emerald-200">{activeVisit.final_diagnosis}</strong></span>
                            </>
                        )}
                    </p>
                </div>

                <div className="flex flex-wrap items-center gap-2 shrink-0">
                    {onRepeatLastRx && lastRxRepeatableCount > 0 && (
                        <button
                            type="button"
                            onClick={onRepeatLastRx}
                            className="min-h-10 sm:min-h-0 inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-emerald-500 hover:bg-emerald-600 text-white text-xs font-bold shadow-xs transition cursor-pointer whitespace-nowrap"
                            title={`Append ${lastRxRepeatableCount} item(s) from previous consultation on ${lastPrescription.visit_date}`}
                        >
                            <span aria-hidden="true">📋</span> Repeat Last Rx ({lastRxRepeatableCount})
                        </button>
                    )}
                    {onOpenDrawer && (
                        <button
                            type="button"
                            onClick={onOpenDrawer}
                            className="min-h-10 sm:min-h-0 inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white/10 hover:bg-white/20 border border-white/20 text-white text-xs font-semibold transition cursor-pointer whitespace-nowrap"
                        >
                            <span aria-hidden="true">📜</span> Full Drawer ({pastVisits.length}{attachments.length > 0 ? ` · ${attachments.length} files` : ''})
                        </button>
                    )}
                    <button
                        type="button"
                        onClick={() => setIsExpanded((prev) => !prev)}
                        aria-expanded={isExpanded}
                        className="min-h-10 sm:min-h-0 inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-white text-indigo-950 hover:bg-indigo-50 text-xs font-bold transition cursor-pointer whitespace-nowrap"
                    >
                        {isExpanded ? '▾ Hide' : '▸ Show'}
                    </button>
                </div>
            </div>

            {isExpanded && activeVisit && (
                <div className="p-4 sm:p-5 space-y-4 bg-white">
                    {/* Visit Selector Tabs when > 1 visit exists */}
                    {pastVisits.length > 1 && (
                        <div className="flex items-center gap-2 overflow-x-auto pb-1">
                            {pastVisits.slice(0, 6).map((visit, index) => {
                                const isSelected = visit.id === activeVisit.id;
                                return (
                                    <button
                                        key={visit.id}
                                        type="button"
                                        onClick={() => setSelectedVisitId(visit.id)}
                                        className={`shrink-0 min-h-9 px-3 py-1.5 rounded-lg border text-xs font-semibold transition cursor-pointer flex items-center gap-1.5 ${
                                            isSelected
                                                ? 'bg-indigo-700 border-indigo-700 text-white shadow-xs'
                                                : 'bg-gray-50 border-gray-200 text-gray-700 hover:bg-indigo-50 hover:border-indigo-300'
                                        }`}
                                    >
                                        <span>{index === 0 ? 'Latest:' : `#${index + 1}:`}</span>
                                        <span className="font-mono">{visit.visit_date}</span>
                                        {visit.final_diagnosis && (
                                            <span className={`hidden sm:inline max-w-[140px] truncate ${isSelected ? 'text-indigo-100' : 'text-gray-500'}`}>
                                                · {visit.final_diagnosis}
                                            </span>
                                        )}
                                    </button>
                                );
                            })}
                        </div>
                    )}

                    {/* Active Visit Meta & Direct Actions */}
                    <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-3 border-b border-gray-200">
                        <div className="flex items-center gap-2 flex-wrap text-xs">
                            <span className="font-bold text-gray-900 text-sm">
                                📅 {activeVisit.visit_date}
                            </span>
                            <span className={`px-2 py-0.5 rounded-full text-[11px] font-bold uppercase ${
                                activeVisit.status === 'finalized'
                                    ? 'bg-emerald-100 text-emerald-800'
                                    : 'bg-amber-100 text-amber-800'
                            }`}>
                                {activeVisit.status}
                            </span>
                            {activeVisit.prescription_status === 'cancelled' && (
                                <span className="px-2 py-0.5 rounded-full text-[11px] font-bold uppercase bg-rose-100 text-rose-800">
                                    Rx Cancelled
                                </span>
                            )}
                            {activeVisit.doctor?.name && (
                                <span className="text-gray-600">
                                    Prescriber: <strong className="text-gray-900">{activeVisit.doctor.name}</strong>
                                    {activeVisit.doctor.credentials ? ` (${activeVisit.doctor.credentials})` : ''}
                                </span>
                            )}
                            {activeVisit.follow_up_date && (
                                <span className="inline-flex items-center gap-1 bg-sky-50 text-sky-900 border border-sky-200 px-2 py-0.5 rounded-full text-[11px] font-semibold">
                                    🗓️ Follow-up: {activeVisit.follow_up_date}
                                </span>
                            )}
                        </div>

                        <div className="flex flex-wrap items-center gap-2 shrink-0">
                            {activeVisit.show_url && (
                                <a
                                    href={activeVisit.show_url}
                                    target="_blank"
                                    rel="noreferrer"
                                    className="min-h-9 sm:min-h-0 inline-flex items-center gap-1 px-2.5 py-1 rounded-lg border border-gray-300 bg-white hover:bg-gray-50 text-gray-700 text-xs font-semibold transition whitespace-nowrap"
                                >
                                    🔗 Open Full Rx
                                </a>
                            )}
                            {activeVisit.pdf_url && (
                                <a
                                    href={activeVisit.pdf_url}
                                    target="_blank"
                                    rel="noreferrer"
                                    className="min-h-9 sm:min-h-0 inline-flex items-center gap-1 px-2.5 py-1 rounded-lg border border-gray-300 bg-white hover:bg-gray-50 text-gray-700 text-xs font-semibold transition whitespace-nowrap"
                                >
                                    🖨️ PDF
                                </a>
                            )}
                        </div>
                    </div>

                    {/* 2-Column Adaptive Clinical Summary */}
                    <div className="grid grid-cols-1 lg:grid-cols-12 gap-4 items-start">
                        {/* Left Column: Clinical Assessment, Vitals & Case Details */}
                        <div className="lg:col-span-6 space-y-3">
                            {activeVitals.length > 0 && (
                                <div className="bg-slate-50 border border-slate-200 rounded-lg p-3 space-y-1.5">
                                    <div className="text-[11px] font-bold text-slate-700 uppercase tracking-wider">
                                        📊 Recorded Vitals ({activeVisit.visit_date})
                                    </div>
                                    <div className="flex flex-wrap gap-1.5">
                                        {activeVitals.map((metric) => (
                                            <span
                                                key={metric.label}
                                                className="inline-flex items-center gap-1 bg-white border border-slate-200 rounded-md px-2 py-0.5 text-xs text-slate-800"
                                            >
                                                <span className="font-semibold text-slate-500">{metric.label}:</span>
                                                <strong>{metric.value}</strong>
                                            </span>
                                        ))}
                                    </div>
                                    {activeVisit.vital?.notes && (
                                        <p className="text-xs text-slate-600">{activeVisit.vital.notes}</p>
                                    )}
                                </div>
                            )}

                            {(activeVisit.final_diagnosis || activeVisit.provisional_diagnosis || activeVisit.diagnosis_notes) && (
                                <div className="bg-emerald-50/70 border border-emerald-200 rounded-lg p-3 space-y-1 text-xs">
                                    {activeVisit.final_diagnosis && (
                                        <div>
                                            <span className="font-bold text-emerald-900 uppercase tracking-wider text-[11px]">Final Diagnosis: </span>
                                            <span className="font-bold text-emerald-950">{activeVisit.final_diagnosis}</span>
                                        </div>
                                    )}
                                    {activeVisit.provisional_diagnosis && (
                                        <div className="text-emerald-900">
                                            <span className="font-semibold">Provisional Diagnosis: </span>
                                            <span>{activeVisit.provisional_diagnosis}</span>
                                        </div>
                                    )}
                                    {activeVisit.diagnosis_notes && (
                                        <div className="text-gray-700 whitespace-pre-wrap">{activeVisit.diagnosis_notes}</div>
                                    )}
                                </div>
                            )}

                            {activeVisit.chief_complaint && (
                                <div className="bg-gray-50 border border-gray-200 rounded-lg p-3 text-xs space-y-1">
                                    <div className="font-bold text-gray-600 uppercase tracking-wider text-[11px]">
                                        Chief Complaints
                                    </div>
                                    <p className="text-gray-800 whitespace-pre-wrap leading-relaxed">
                                        {activeVisit.chief_complaint}
                                    </p>
                                </div>
                            )}

                            {activeVisit.bp_symptoms_notes && (
                                <div className="bg-gray-50 border border-gray-200 rounded-lg p-3 text-xs space-y-1">
                                    <div className="font-bold text-gray-600 uppercase tracking-wider text-[11px]">
                                        Examination &amp; Physical Findings
                                    </div>
                                    <p className="text-gray-800 whitespace-pre-wrap leading-relaxed">
                                        {activeVisit.bp_symptoms_notes}
                                    </p>
                                </div>
                            )}

                            {!isAllopathyOnly && activeVisit.symptoms?.length > 0 && (
                                <div className="bg-primary-50/50 border border-primary-200 rounded-lg p-3 text-xs space-y-1.5">
                                    <div className="font-bold text-primary-900 uppercase tracking-wider text-[11px]">
                                        📚 Repertory Rubrics ({activeVisit.symptoms.length})
                                    </div>
                                    <div className="flex flex-wrap gap-1.5">
                                        {activeVisit.symptoms.map((symptom) => (
                                            <span
                                                key={symptom.id}
                                                className="inline-flex items-center gap-1 bg-white border border-primary-200 rounded-md px-2 py-0.5 text-[11px] text-primary-950 font-medium"
                                            >
                                                {symptom.code && <span className="font-mono font-bold text-primary-700">{symptom.code}</span>}
                                                <span>{symptom.name_en}</span>
                                            </span>
                                        ))}
                                    </div>
                                </div>
                            )}

                            {activeVisit.physical_generals_summary?.length > 0 && (
                                <div className="bg-amber-50/60 border border-amber-200 rounded-lg p-3 text-xs space-y-1">
                                    <div className="font-bold text-amber-950 uppercase tracking-wider text-[11px]">
                                        Case Generals &amp; Modalities
                                    </div>
                                    <div className="space-y-1 text-gray-800">
                                        {activeVisit.physical_generals_summary
                                            .filter((entry) => !isAllopathyOnly || ['mind_disposition', 'sleep_dreams', 'modalities_aggravation', 'modalities_amelioration'].includes(entry.key))
                                            .map((entry) => (
                                                <div key={entry.key}>
                                                    <span className="font-semibold text-amber-900">{entry.label}: </span>
                                                    <span>{entry.value}</span>
                                                </div>
                                            ))}
                                    </div>
                                </div>
                            )}
                        </div>

                        {/* Right Column: Previous Prescriptions, Lab Orders & Follow-up Guidance */}
                        <div className="lg:col-span-6 space-y-3">
                            <div className="bg-gray-50 border border-gray-200 rounded-lg p-3 space-y-2.5">
                                <div className="flex flex-wrap items-center justify-between gap-2">
                                    <div className="font-bold text-gray-800 uppercase tracking-wider text-[11px] flex items-center gap-1.5">
                                        <span aria-hidden="true">💊</span>
                                        <span>Prescribed Treatment ({activeVisit.prescription_items?.length || 0})</span>
                                    </div>
                                    {onRepeatVisitRx && activeCanRepeatRx && (
                                        <button
                                            type="button"
                                            onClick={() => onRepeatVisitRx(activeVisit)}
                                            className="min-h-9 sm:min-h-0 px-2.5 py-1 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-[11px] font-bold transition cursor-pointer whitespace-nowrap"
                                        >
                                            📋 Repeat This Rx ({activeRepeatableCount})
                                        </button>
                                    )}
                                </div>

                                {activeVisit.prescription_status === 'cancelled' && (
                                    <div className="bg-rose-50 border border-rose-200 text-rose-800 text-xs rounded-md px-2.5 py-1.5 font-medium">
                                        This consultation&apos;s prescription was cancelled and cannot be auto-repeated.
                                    </div>
                                )}

                                {!activeVisit.prescription_items || activeVisit.prescription_items.length === 0 ? (
                                    <p className="text-xs text-gray-500">No medications recorded in this visit.</p>
                                ) : (
                                    <ul className="space-y-2">
                                        {activeVisit.prescription_items.map((pi, idx) => {
                                            const isPharma = pi.item_type === 'pharmaceutical' || (!pi.medicine_id && Boolean(pi.pharmaceutical_id || pi.brand_name));
                                            const timingLabel = formatTimingLabels(pi.timing, config);
                                            const mealLabel = formatMealRelationLabel(pi.before_after, config);
                                            const potency = pi.medicine_potency || pi.medicine?.potency;

                                            return (
                                                <li
                                                    key={pi.id || idx}
                                                    className="bg-white border border-gray-200 rounded-lg p-2.5 text-xs space-y-1"
                                                >
                                                    <div className="flex flex-wrap items-center gap-1.5">
                                                        <span className={`px-1.5 py-0.5 rounded text-[10px] font-bold ${
                                                            isPharma
                                                                ? 'bg-emerald-100 text-emerald-800'
                                                                : 'bg-primary-100 text-primary-800'
                                                        }`}>
                                                            {isPharma ? 'Drug' : 'Remedy'}
                                                        </span>
                                                        <strong className="text-gray-900">
                                                            {isPharma
                                                                ? (pi.brand_name || pi.pharmaceutical?.brand_name || 'Medication')
                                                                : (pi.medicine_name || pi.medicine?.name || 'Remedy')}
                                                        </strong>
                                                        {!isPharma && potency && (
                                                            <span className="bg-amber-100 text-amber-900 font-bold px-1.5 py-0.5 rounded text-[11px]">
                                                                {potency}
                                                            </span>
                                                        )}
                                                        {!isPharma && Boolean(pi.is_secret_formula) && (
                                                            <span className="bg-amber-50 text-amber-900 border border-amber-200 font-semibold px-1.5 py-0.5 rounded text-[10px]">
                                                                🏷️ Printed as: {pi.formula_label || 'Chamber Code'}
                                                            </span>
                                                        )}
                                                        {isPharma && (pi.strength || pi.dosage_form) && (
                                                            <span className="text-gray-600 font-medium">
                                                                {[pi.strength, pi.dosage_form].filter(Boolean).join(' · ')}
                                                            </span>
                                                        )}
                                                    </div>

                                                    {isPharma && pi.generic_name && (
                                                        <div className="text-[11px] text-gray-500">
                                                            Generic: {pi.generic_name}
                                                        </div>
                                                    )}

                                                    <div className="text-[11px] text-gray-700 flex flex-wrap gap-x-2 gap-y-0.5">
                                                        {pi.dose_qty && (
                                                            <span>
                                                                Dose: <strong>{formatDoseQtyValue(pi.dose_qty, '')} {formatDoseUnitLabel(pi.dose_unit || '', config)}</strong>
                                                            </span>
                                                        )}
                                                        {timingLabel && (
                                                            <span>• Schedule: <strong>{timingLabel}</strong></span>
                                                        )}
                                                        {mealLabel && (
                                                            <span>• {mealLabel}</span>
                                                        )}
                                                        {formatDurationDisplay(pi, config, { bilingual: true }) && (
                                                            <span className="font-semibold text-teal-800">
                                                                • {formatDurationDisplay(pi, config, { bilingual: true })}
                                                            </span>
                                                        )}
                                                    </div>

                                                    {pi.dilution_note && (
                                                        <div className="text-[11px] text-gray-500 italic">
                                                            Note: {resolveDilutionInstruction(pi.dilution_note, config)}
                                                        </div>
                                                    )}
                                                </li>
                                            );
                                        })}
                                    </ul>
                                )}

                                {!isHomeopathyOnly && activeVisit.prescription_items?.some((item) => item.item_type !== 'pharmaceutical') && isAllopathyOnly && (
                                    <p className="text-[11px] text-amber-800">
                                        Some prior items were recorded in Homeopathy mode and remain view-only under current General Practice settings.
                                    </p>
                                )}
                            </div>

                            {activeVisit.lab_investigations?.length > 0 && (
                                <div className="bg-sky-50/70 border border-sky-200 rounded-lg p-3 text-xs space-y-2">
                                    <div className="flex flex-wrap items-center justify-between gap-2">
                                        <span className="font-bold text-sky-950 uppercase tracking-wider text-[11px]">
                                            🧪 Advised Lab Investigations ({activeVisit.lab_investigations.length})
                                        </span>
                                        {onCopyVisitLabs && (
                                            <button
                                                type="button"
                                                onClick={() => onCopyVisitLabs(activeVisit)}
                                                className="min-h-8 px-2.5 py-1 rounded-md border border-sky-300 bg-white hover:bg-sky-100 text-sky-900 text-[11px] font-bold transition cursor-pointer"
                                            >
                                                + Re-order Labs
                                            </button>
                                        )}
                                    </div>
                                    <div className="flex flex-wrap gap-1.5">
                                        {activeVisit.lab_investigations.map((lab, labIdx) => (
                                            <span
                                                key={lab.id || labIdx}
                                                className="inline-flex items-center gap-1 bg-white border border-sky-200 rounded-md px-2 py-0.5 text-[11px] text-sky-950 font-medium"
                                            >
                                                <span>{lab.test_name}</span>
                                                {lab.status && (
                                                    <span className="text-[10px] text-sky-700 uppercase font-mono">({lab.status})</span>
                                                )}
                                            </span>
                                        ))}
                                    </div>
                                </div>
                            )}

                            {(activeVisit.advice_items?.length > 0 || activeVisit.food_restrictions?.length > 0) && (
                                <div className="bg-gray-50 border border-gray-200 rounded-lg p-3 text-xs space-y-1.5">
                                    {activeVisit.advice_items?.length > 0 && (
                                        <div>
                                            <span className="font-bold text-gray-600 uppercase tracking-wider text-[11px] block mb-1">
                                                Advice Given
                                            </span>
                                            <div className="flex flex-wrap gap-1">
                                                {activeVisit.advice_items.map((adv) => (
                                                    <span key={adv.id} className="bg-white border border-gray-200 rounded px-2 py-0.5 text-[11px] text-gray-700">
                                                        {adv.text_en || adv.text_bn}
                                                    </span>
                                                ))}
                                            </div>
                                        </div>
                                    )}
                                    {activeVisit.food_restrictions?.length > 0 && (
                                        <div>
                                            <span className="font-bold text-gray-600 uppercase tracking-wider text-[11px] block mb-1">
                                                Dietary Restrictions
                                            </span>
                                            <div className="flex flex-wrap gap-1">
                                                {activeVisit.food_restrictions.map((food) => (
                                                    <span key={food.id} className="bg-white border border-gray-200 rounded px-2 py-0.5 text-[11px] text-gray-700">
                                                        {food.text_en || food.text_bn}
                                                    </span>
                                                ))}
                                            </div>
                                        </div>
                                    )}
                                </div>
                            )}

                            {attachments.length > 0 && onOpenDrawer && (
                                <div className="flex items-center justify-between gap-2 bg-gray-50 border border-gray-200 rounded-lg px-3 py-2 text-xs">
                                    <span className="font-semibold text-gray-700">
                                        📎 {attachments.length} Lab Report(s) / Diagnostic Scan(s) available
                                    </span>
                                    <button
                                        type="button"
                                        onClick={onOpenDrawer}
                                        className="text-primary-700 hover:text-primary-900 font-bold underline cursor-pointer shrink-0"
                                    >
                                        View Files
                                    </button>
                                </div>
                            )}
                        </div>
                    </div>
                </div>
            )}
        </section>
    );
}
