import { useEffect } from 'react';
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

export default function ClinicalHistoryDrawer({
    isOpen = false,
    onClose,
    selectedPatient = null,
    pastVisits = [],
    lastPrescription = null,
    attachments = [],
    historyLoading = false,
    practiceType = 'homeopathy',
    config = {},
    onRepeatLastRx = null,
    onRepeatVisitRx = null,
    onOpenMedicalModal = null,
    onInsertMedicalHistory = null,
}) {
    useEffect(() => {
        if (!isOpen) {
            return undefined;
        }

        const handleKeyDown = (event) => {
            if (event.key === 'Escape') {
                onClose?.();
            }
        };

        window.addEventListener('keydown', handleKeyDown);

        return () => window.removeEventListener('keydown', handleKeyDown);
    }, [isOpen, onClose]);

    if (!isOpen) {
        return null;
    }

    const legacyVisitsCount = Number(selectedPatient?.legacy_visits_count || 0);
    const manualLastVisitDate = selectedPatient?.manual_last_visit_date || null;
    const isAllopathyOnly = practiceType === 'general_practice' || practiceType === 'allopathy';
    const lastRxRepeatableCount = lastPrescription?.items
        ? filterRepeatableItemsByPracticeType(lastPrescription.items, practiceType).length
        : 0;

    return (
        <div className="fixed inset-0 z-50 overflow-hidden" role="dialog" aria-modal="true" aria-label="Clinical Records and Past History">
            <div className="absolute inset-0 bg-gray-900/50 backdrop-blur-xs transition-opacity" onClick={onClose} />
            <div className="fixed inset-y-0 right-0 max-w-full flex pl-0 sm:pl-10">
                <div className="w-screen sm:max-w-xl bg-white shadow-2xl border-l border-gray-200 flex flex-col">
                    {/* Drawer Header */}
                    <div className="bg-primary-900 text-white px-4 sm:px-5 py-3.5 flex items-center justify-between gap-3">
                        <div className="min-w-0">
                            <h3 className="text-sm font-bold flex items-center gap-2">
                                <span aria-hidden="true">📜</span> Clinical Records &amp; Past History
                            </h3>
                            <p className="text-xs text-primary-200 mt-0.5 truncate">
                                {selectedPatient?.name}{' '}
                                {selectedPatient && `· ID: ${selectedPatient.patient_identifier || `${selectedPatient.patient_no}${selectedPatient.patient_series || ''}`}`}
                            </p>
                        </div>
                        <button
                            type="button"
                            onClick={onClose}
                            aria-label="Close clinical history drawer"
                            className="min-w-[44px] min-h-[44px] inline-flex items-center justify-center rounded-lg text-white hover:bg-white/15 hover:text-gray-100 text-xl font-bold cursor-pointer shrink-0 transition"
                            title="Close drawer (Esc)"
                        >
                            ✕
                        </button>
                    </div>

                    {/* Drawer Content */}
                    <div className="flex-1 overflow-y-auto p-4 sm:p-5 space-y-5">
                        {/* Medical History & Allergies Card */}
                        <div className="bg-amber-50/80 border border-amber-200 rounded-xl p-4 space-y-2.5">
                            <div className="flex flex-wrap items-center justify-between gap-2">
                                <h4 className="text-xs font-bold text-amber-950 uppercase tracking-wider">
                                    Permanent Medical History
                                </h4>
                                {(onOpenMedicalModal || onInsertMedicalHistory) && (
                                    <div className="flex flex-wrap items-center gap-1.5">
                                        {onOpenMedicalModal && (
                                            <button
                                                type="button"
                                                onClick={onOpenMedicalModal}
                                                className="min-h-9 sm:min-h-0 text-[11px] bg-white text-amber-900 font-bold px-2.5 py-1 rounded border border-amber-300 hover:bg-amber-100 shadow-2xs cursor-pointer whitespace-nowrap"
                                            >
                                                ✏️ Edit
                                            </button>
                                        )}
                                        {onInsertMedicalHistory && (
                                            <button
                                                type="button"
                                                onClick={onInsertMedicalHistory}
                                                className="min-h-9 sm:min-h-0 text-[11px] bg-white text-amber-900 font-bold px-2.5 py-1 rounded border border-amber-300 hover:bg-amber-100 shadow-2xs cursor-pointer whitespace-nowrap"
                                            >
                                                + Insert to Complaints
                                            </button>
                                        )}
                                    </div>
                                )}
                            </div>
                            <p className="text-xs text-gray-800 whitespace-pre-wrap">
                                {selectedPatient?.medical_history || 'No permanent medical history recorded.'}
                            </p>
                            {selectedPatient?.known_allergies && (
                                <div className="text-xs text-red-700 font-semibold pt-1.5 border-t border-amber-200">
                                    ⚠️ Known Allergies: {selectedPatient.known_allergies}
                                </div>
                            )}
                        </div>

                        {/* Past Consultations List */}
                        <div className="space-y-3">
                            <div className="flex flex-wrap items-center justify-between gap-2">
                                <h4 className="text-xs font-bold text-gray-900 uppercase tracking-wider">
                                    Previous Consultations ({pastVisits.length})
                                </h4>
                                {onRepeatLastRx && lastRxRepeatableCount > 0 && (
                                    <button
                                        type="button"
                                        onClick={() => {
                                            onRepeatLastRx();
                                            onClose?.();
                                        }}
                                        className="min-h-9 sm:min-h-0 text-[11px] bg-indigo-50 text-indigo-700 font-bold px-2.5 py-1 rounded-lg border border-indigo-200 hover:bg-indigo-100 transition shadow-2xs cursor-pointer whitespace-nowrap"
                                    >
                                        📋 Repeat Last Rx ({lastRxRepeatableCount})
                                    </button>
                                )}
                            </div>

                            {historyLoading ? (
                                <div className="py-8 text-center text-xs text-gray-500">Loading clinical history...</div>
                            ) : pastVisits.length === 0 ? (
                                <div className="p-5 text-center bg-gray-50 rounded-xl border border-gray-200 text-xs text-gray-600 space-y-1">
                                    <div className="font-semibold text-gray-800">
                                        No digital consultations found for this patient.
                                    </div>
                                    {(legacyVisitsCount > 0 || manualLastVisitDate) && (
                                        <p className="text-amber-800">
                                            Migrated history notes {legacyVisitsCount} paper/legacy visit(s)
                                            {manualLastVisitDate ? ` (last visit: ${manualLastVisitDate})` : ''}.
                                        </p>
                                    )}
                                </div>
                            ) : (
                                pastVisits.map((v) => {
                                    const vitals = buildVitalMetricsList(v.vital);
                                    const canRepeatThisVisit = isItemRepeatable(v, practiceType);
                                    const repeatableCount = filterRepeatableItemsByPracticeType(v.prescription_items || [], practiceType).length;

                                    return (
                                        <div key={v.id} className="bg-gray-50/80 border border-gray-200 rounded-xl p-3.5 space-y-2.5 text-xs">
                                            <div className="flex flex-wrap items-center justify-between gap-2">
                                                <div className="flex items-center gap-2 flex-wrap">
                                                    <span className="font-bold text-gray-900">
                                                        📅 {v.visit_date}
                                                    </span>
                                                    <span className={`px-2 py-0.5 rounded text-[10px] font-bold uppercase ${
                                                        v.status === 'finalized'
                                                            ? 'bg-emerald-100 text-emerald-800'
                                                            : 'bg-amber-100 text-amber-800'
                                                    }`}>
                                                        {v.status}
                                                    </span>
                                                    {v.prescription_status === 'cancelled' && (
                                                        <span className="px-2 py-0.5 rounded text-[10px] font-bold uppercase bg-rose-100 text-rose-800">
                                                            Rx Cancelled
                                                        </span>
                                                    )}
                                                </div>
                                                <div className="flex items-center gap-2">
                                                    {v.show_url && (
                                                        <a
                                                            href={v.show_url}
                                                            target="_blank"
                                                            rel="noreferrer"
                                                            className="text-[11px] font-bold text-primary-700 hover:text-primary-900 underline"
                                                        >
                                                            Open Rx
                                                        </a>
                                                    )}
                                                    {onRepeatVisitRx && canRepeatThisVisit && (
                                                        <button
                                                            type="button"
                                                            onClick={() => {
                                                                onRepeatVisitRx(v);
                                                                onClose?.();
                                                            }}
                                                            className="px-2 py-0.5 rounded bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-[10px] cursor-pointer"
                                                        >
                                                            📋 Repeat ({repeatableCount})
                                                        </button>
                                                    )}
                                                </div>
                                            </div>

                                            {v.doctor?.name && (
                                                <div className="text-gray-500 text-[11px]">
                                                    Doctor: <strong className="text-gray-700">{v.doctor.name}</strong>
                                                    {v.follow_up_date && (
                                                        <span className="ml-2 text-sky-800">· Follow-up: {v.follow_up_date}</span>
                                                    )}
                                                </div>
                                            )}

                                            {vitals.length > 0 && (
                                                <div className="flex flex-wrap gap-1">
                                                    {vitals.map((metric) => (
                                                        <span
                                                            key={metric.label}
                                                            className="bg-white border border-gray-200 rounded px-1.5 py-0.5 text-[10px] text-gray-700"
                                                        >
                                                            {metric.label}: <strong>{metric.value}</strong>
                                                        </span>
                                                    ))}
                                                </div>
                                            )}

                                            {(v.final_diagnosis || v.provisional_diagnosis) && (
                                                <div>
                                                    <span className="font-semibold text-gray-700">Diagnosis: </span>
                                                    <span className="text-primary-800 font-bold">
                                                        {v.final_diagnosis || v.provisional_diagnosis}
                                                    </span>
                                                </div>
                                            )}

                                            {v.chief_complaint && (
                                                <div className="bg-white p-2.5 rounded-lg border border-gray-200 text-gray-700 whitespace-pre-wrap">
                                                    <span className="font-semibold text-gray-500 block mb-0.5">Chief Complaints:</span>
                                                    {v.chief_complaint}
                                                </div>
                                            )}

                                            {!isAllopathyOnly && v.symptoms?.length > 0 && (
                                                <div className="flex flex-wrap gap-1">
                                                    {v.symptoms.map((sym) => (
                                                        <span key={sym.id} className="bg-primary-50 border border-primary-200 text-primary-900 rounded px-1.5 py-0.5 text-[10px] font-medium">
                                                            {sym.code ? `${sym.code} ` : ''}{sym.name_en}
                                                        </span>
                                                    ))}
                                                </div>
                                            )}

                                            {v.prescription_items && v.prescription_items.length > 0 && (
                                                <div className="bg-white p-2.5 rounded-lg border border-gray-200 space-y-1">
                                                    <span className="font-semibold text-gray-500 block">Prescribed Medicines:</span>
                                                    <ul className="list-disc list-inside space-y-0.5 text-[11px] text-gray-800">
                                                        {v.prescription_items.map((pi, piIdx) => {
                                                            const isPharma = pi.item_type === 'pharmaceutical' || (!pi.medicine_id && Boolean(pi.pharmaceutical_id || pi.brand_name));
                                                            const potency = pi.medicine_potency || pi.medicine?.potency;
                                                            const timingLabel = formatTimingLabels(pi.timing, config);
                                                            const mealLabel = formatMealRelationLabel(pi.before_after, config);
                                                            const durationText = formatDurationDisplay(pi, config, { bilingual: true });

                                                            return (
                                                                <li key={pi.id || piIdx}>
                                                                    <strong>
                                                                        {isPharma
                                                                            ? (pi.brand_name || pi.pharmaceutical?.brand_name || 'Medicine')
                                                                            : (pi.medicine_name || pi.medicine?.name || 'Medicine')}
                                                                    </strong>
                                                                    {!isPharma && potency ? ` (${potency})` : ''}
                                                                    {!isPharma && Boolean(pi.is_secret_formula) ? ` [🏷️ Printed as: ${pi.formula_label || 'Chamber Code'}]` : ''}
                                                                    {isPharma && (pi.strength || pi.dosage_form) ? ` (${[pi.strength, pi.dosage_form].filter(Boolean).join(' · ')})` : ''}
                                                                    {pi.dose_qty ? ` — ${formatDoseQtyValue(pi.dose_qty, '')} ${formatDoseUnitLabel(pi.dose_unit || '', config)}` : ''}
                                                                    {timingLabel ? ` · ${timingLabel}` : ''}
                                                                    {mealLabel ? ` · ${mealLabel}` : ''}
                                                                    {pi.dilution_note ? ` · ${resolveDilutionInstruction(pi.dilution_note, config)}` : ''}
                                                                    {durationText ? ` · ${durationText}` : ''}
                                                                </li>
                                                            );
                                                        })}
                                                    </ul>
                                                </div>
                                            )}

                                            {v.lab_investigations?.length > 0 && (
                                                <div className="flex flex-wrap gap-1">
                                                    {v.lab_investigations.map((lab, labIdx) => (
                                                        <span key={lab.id || labIdx} className="bg-sky-50 border border-sky-200 text-sky-900 rounded px-1.5 py-0.5 text-[10px]">
                                                            🧪 {lab.test_name}
                                                        </span>
                                                    ))}
                                                </div>
                                            )}
                                        </div>
                                    );
                                })
                            )}
                        </div>

                        {/* Patient Attachments / Lab Reports */}
                        {attachments.length > 0 && (
                            <div className="space-y-2 pt-2 border-t border-gray-200">
                                <h4 className="text-xs font-bold text-gray-900 uppercase tracking-wider">
                                    Lab Reports &amp; Diagnostic Scans ({attachments.length})
                                </h4>
                                <div className="space-y-1.5">
                                    {attachments.map((att) => (
                                        <div key={att.id} className="flex items-center justify-between gap-2 p-2.5 bg-gray-50 rounded-lg border border-gray-200 text-xs">
                                            <div className="min-w-0">
                                                <div className="font-bold text-gray-800 truncate">{att.title || att.file_name}</div>
                                                <div className="text-gray-400 text-[10px] uppercase font-mono">
                                                    {att.category}{att.created_at ? ` · ${att.created_at}` : ''}
                                                </div>
                                            </div>
                                            <div className="flex items-center gap-2 shrink-0">
                                                <a
                                                    href={att.view_url || route('admin.attachments.show', att.id)}
                                                    target="_blank"
                                                    rel="noreferrer"
                                                    className="min-h-8 inline-flex items-center px-2 py-1 rounded bg-white border border-gray-300 text-primary-700 hover:text-primary-900 font-bold text-[11px]"
                                                >
                                                    View
                                                </a>
                                                {att.download_url && (
                                                    <a
                                                        href={att.download_url}
                                                        className="min-h-8 inline-flex items-center px-2 py-1 rounded bg-white border border-gray-300 text-gray-700 hover:text-gray-900 font-semibold text-[11px]"
                                                    >
                                                        Save
                                                    </a>
                                                )}
                                            </div>
                                        </div>
                                    ))}
                                </div>
                            </div>
                        )}
                    </div>
                </div>
            </div>
        </div>
    );
}
