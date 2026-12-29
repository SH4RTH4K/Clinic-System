import React from 'react';
import { Head } from '@inertiajs/react';
import { normalizeMultiGeneralValue } from '@/Components/PhysicalGeneralsCard';
import {
    formatChiefComplaintText,
    formatDoseUnitLabel,
    formatMealRelationLabel,
    formatTimingLabels,
    resolveDilutionInstruction,
} from '@/Utils/clinicalHistoryHelpers';
import { formatDurationDisplay } from '@/Utils/prescriptionDuration';
import { normalizePrintFontSizes } from '@/Utils/printFontSizes';

export default function DigitalPrescription({ visit, clinic, prescriptionConfig = null, rxDisplayMap = {}, token }) {
    const patient = visit.patient;
    const doctor = visit.doctor;
    const vitals = visit.vital;
    const items = visit.prescription_items || [];
    const advice = visit.advice_items || [];
    const foodRestrictions = visit.food_restrictions || [];
    const labOrders = visit.lab_investigations || [];
    const pg = visit.physical_generals || {};
    const sleepTags = normalizeMultiGeneralValue(pg.sleep_dreams);
    const mindTags = normalizeMultiGeneralValue(pg.mind_disposition);
    const aggTags = normalizeMultiGeneralValue(pg.modalities_aggravation);
    const amelTags = normalizeMultiGeneralValue(pg.modalities_amelioration);
    const isAllopathyOnly = clinic?.practice_type === 'general_practice' || clinic?.practice_type === 'allopathy';
    const pf = normalizePrintFontSizes(prescriptionConfig?.print_font_sizes).prescription_pdf;
    const headerBnSize = Math.max(10, Number(pf.header_title_px) - 3);
    const partyHeadingSize = Math.max(11, Number(pf.patient_vitals_px) + 2.5);
    const rxSymbolSize = Math.max(16, Number(pf.rx_medicine_px) + 8);
    const microHeadingSize = Math.max(8.5, Number(pf.section_heading_px) - 1.5);

    const handlePrint = () => {
        window.print();
    };

    return (
        <div className="min-h-screen bg-neutral-100 py-6 px-3 sm:px-6 lg:px-8 font-sans print:bg-white print:p-0 print:m-0">
            <Head title={`Digital Prescription - ${patient?.name || 'Patient'} - ${clinic.name}`} />

            {/* Top Toolbar (Hidden when printing) */}
            <div className="max-w-4xl mx-auto mb-4 flex items-center justify-between print:hidden">
                <div className="flex items-center gap-2">
                    <span className="w-2.5 h-2.5 rounded-full bg-emerald-500"></span>
                    <span className="text-xs font-bold text-neutral-600 uppercase tracking-wider">
                        Verified Digital Prescription
                    </span>
                </div>

                <div className="flex items-center gap-2.5">
                    <button
                        type="button"
                        onClick={handlePrint}
                        className="inline-flex items-center gap-1.5 px-3 py-1.5 bg-white hover:bg-neutral-50 text-neutral-700 rounded-lg text-xs font-semibold border border-neutral-300 shadow-sm transition"
                    >
                        <svg className="w-4 h-4 text-neutral-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                        </svg>
                        Print
                    </button>

                    <a
                        href={route('rx.pdf', token)}
                        className="inline-flex items-center gap-1.5 px-4 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-xs font-bold shadow-sm transition"
                    >
                        <svg className="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                        </svg>
                        Download PDF
                    </a>
                </div>
            </div>

            {/* Main Prescription Card (A4 proportioned) */}
            <div className="max-w-4xl mx-auto bg-white rounded-2xl border border-neutral-200 shadow-lg overflow-hidden print:border-none print:shadow-none print:rounded-none">
                {/* Clinic Header */}
                <header className="p-6 sm:p-8 bg-gradient-to-r from-emerald-800 to-teal-900 text-white flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 border-b-4 border-emerald-500 print:bg-white print:text-neutral-900 print:border-neutral-900 print:p-4">
                    <div className="space-y-1 min-w-0">
                        <h1 className="font-black tracking-tight break-words" style={{ fontSize: `${pf.header_title_px}px` }}>{clinic.name}</h1>
                        {clinic.name_bn && (
                            <p className="font-semibold text-emerald-200 print:text-neutral-700 font-bangla break-words" style={{ fontSize: `${headerBnSize}px` }}>
                                {clinic.name_bn}
                            </p>
                        )}
                        {clinic.address && (
                            <p className="text-emerald-100 print:text-neutral-500 max-w-md break-words" style={{ fontSize: `${pf.header_meta_px}px` }}>
                                {clinic.address}
                            </p>
                        )}
                    </div>

                    <div className="text-left sm:text-right text-emerald-100 print:text-neutral-600 space-y-1 border-t sm:border-t-0 pt-2 sm:pt-0 border-emerald-700 shrink-0" style={{ fontSize: `${pf.header_meta_px}px` }}>
                        {clinic.phone && (
                            <p className="font-mono">Helpline: <strong className="text-white print:text-neutral-900">{clinic.phone}</strong></p>
                        )}
                        <p className="font-mono">Date: {new Date(visit.visit_date).toLocaleDateString([], { day: '2-digit', month: 'short', year: 'numeric' })}</p>
                        <p className="font-mono">Rx ID: #{visit.id}</p>
                    </div>
                </header>

                {/* Doctor & Patient Metadata Row */}
                <div className="p-6 border-b border-neutral-200 bg-neutral-50/70 grid grid-cols-1 md:grid-cols-2 gap-4" style={{ fontSize: `${pf.patient_vitals_px}px` }}>
                    {/* Patient Information */}
                    <div className="bg-white p-4 rounded-xl border border-neutral-200/80 shadow-xs space-y-1.5 min-w-0">
                        <span className="font-bold uppercase tracking-wider text-neutral-400 block" style={{ fontSize: `${microHeadingSize}px` }}>Patient Information</span>
                        <div className="font-bold text-neutral-900 break-words" style={{ fontSize: `${partyHeadingSize}px` }}>{visit.patient_snapshot?.name || patient?.name || 'Patient'}</div>
                        <div className="flex flex-wrap gap-x-4 text-neutral-600">
                            {(visit.patient_snapshot?.patient_identifier || patient?.patient_identifier || patient?.patient_number) && (
                                <span>ID: <strong className="text-neutral-800 font-mono">#{visit.patient_snapshot?.patient_identifier || patient?.patient_identifier || patient?.patient_number}</strong></span>
                            )}
                            {(visit.patient_snapshot?.gender || patient?.gender) && (
                                <span>Gender: <strong className="capitalize text-neutral-800">{visit.patient_snapshot?.gender || patient?.gender}</strong></span>
                            )}
                            {visit.age_summary && <span>Age: <strong className="text-neutral-800">{visit.age_summary}</strong></span>}
                            {(visit.patient_snapshot?.blood_group || patient?.blood_group) && (
                                <span>Blood: <strong className="text-rose-700 font-bold">{visit.patient_snapshot?.blood_group || patient?.blood_group}</strong></span>
                            )}
                        </div>
                    </div>

                    {/* Consulting Doctor */}
                    <div className="bg-white p-4 rounded-xl border border-neutral-200/80 shadow-xs space-y-1 min-w-0">
                        <span className="font-bold uppercase tracking-wider text-neutral-400 block" style={{ fontSize: `${microHeadingSize}px` }}>Prescribing Physician</span>
                        <div className="font-bold text-neutral-900 break-words" style={{ fontSize: `${partyHeadingSize}px` }}>{doctor?.name || 'Physician'}</div>
                        {doctor?.credentials && (
                            <p className="text-neutral-600 font-medium break-words">{doctor.credentials}</p>
                        )}
                        {doctor?.specialty && (
                            <p className="text-emerald-700 font-semibold break-words">{doctor.specialty}</p>
                        )}
                        {doctor?.govt_reg_no && (
                            <p className="text-neutral-400 font-mono">Reg: {doctor.govt_reg_no}</p>
                        )}
                    </div>
                </div>

                {/* Vitals Ribbon (If recorded) */}
                {vitals && (
                    <div className="px-6 py-3 bg-emerald-50/50 border-b border-emerald-100 flex flex-wrap items-center gap-x-6 gap-y-1" style={{ fontSize: `${pf.patient_vitals_px}px` }}>
                        <span className="font-bold text-emerald-950 uppercase tracking-wider" style={{ fontSize: `${microHeadingSize}px` }}>Clinical Vitals:</span>
                        {vitals.bp_systolic && (
                            <span>BP: <strong className="font-mono text-neutral-800">{vitals.bp_systolic}/{vitals.bp_diastolic} mmHg</strong></span>
                        )}
                        {vitals.pulse_rate && (
                            <span>Pulse: <strong className="font-mono text-neutral-800">{vitals.pulse_rate} bpm</strong></span>
                        )}
                        {vitals.temperature_f && (
                            <span>Temp: <strong className="font-mono text-neutral-800">{vitals.temperature_f} °F</strong></span>
                        )}
                        {vitals.weight_kg && (
                            <span>Weight: <strong className="font-mono text-neutral-800">{vitals.weight_kg} kg</strong></span>
                        )}
                        {vitals.bmi && (
                            <span>BMI: <strong className="font-mono text-neutral-800">{vitals.bmi}</strong></span>
                        )}
                        {vitals.spo2 && (
                            <span>SpO2: <strong className="font-mono text-neutral-800">{vitals.spo2}%</strong></span>
                        )}
                        {vitals.respiratory_rate && (
                            <span>RR: <strong className="font-mono text-neutral-800">{vitals.respiratory_rate}/min</strong></span>
                        )}
                        {vitals.blood_sugar_rbs && (
                            <span>RBS: <strong className="font-mono text-neutral-800">{vitals.blood_sugar_rbs} mmol/L</strong></span>
                        )}
                        {vitals.blood_sugar_fbs && (
                            <span>FBS: <strong className="font-mono text-neutral-800">{vitals.blood_sugar_fbs} mmol/L</strong></span>
                        )}
                        {vitals.notes && (
                            <span className="text-neutral-600">Notes: <strong className="font-medium text-neutral-800">{vitals.notes}</strong></span>
                        )}
                    </div>
                )}

                {/* Chief Complaint & Clinical Notes (If recorded) */}
                {formatChiefComplaintText(visit.chief_complaint) && (
                    <div className="px-6 py-3 bg-white border-b border-neutral-200" style={{ fontSize: `${pf.clinical_body_px}px` }}>
                        <span className="font-bold text-neutral-500 uppercase tracking-wider block mb-1" style={{ fontSize: `${pf.section_heading_px}px` }}>Chief Complaints &amp; Notes</span>
                        <p className="text-neutral-800 whitespace-pre-line leading-relaxed break-words">{formatChiefComplaintText(visit.chief_complaint)}</p>
                    </div>
                )}

                {/* Diagnoses Banner (If recorded) */}
                {(visit.provisional_diagnosis || visit.final_diagnosis || visit.diagnosis_notes) && (
                    <div className="px-6 py-3 bg-neutral-50 border-b border-neutral-200 flex flex-wrap items-center gap-4" style={{ fontSize: `${pf.clinical_body_px}px` }}>
                        <span className="font-bold text-neutral-500 uppercase tracking-wider" style={{ fontSize: `${pf.section_heading_px}px` }}>Diagnosis:</span>
                        {visit.final_diagnosis && (
                            <span className="font-bold text-neutral-900 bg-neutral-200/70 px-2.5 py-0.5 rounded">
                                {visit.final_diagnosis}
                            </span>
                        )}
                        {visit.provisional_diagnosis && (
                            <span className="text-neutral-700 italic">
                                Prov: {visit.provisional_diagnosis}
                            </span>
                        )}
                    </div>
                )}

                {/* Clinical Modifiers & Modalities Banner */}
                {(sleepTags.length > 0 || mindTags.length > 0 || aggTags.length > 0 || amelTags.length > 0) && (
                    <div className="px-6 py-3 bg-white border-b border-neutral-200 space-y-1.5" style={{ fontSize: `${pf.clinical_body_px}px` }}>
                        {sleepTags.length > 0 && (
                            <div className="flex flex-wrap items-center gap-1.5">
                                <span className="font-bold text-indigo-800 uppercase text-[10px] tracking-wider mr-1">
                                    {isAllopathyOnly ? 'Sleep Pattern:' : 'Sleep & Dreams:'}
                                </span>
                                {sleepTags.map((tag, idx) => (
                                    <span key={idx} className="px-2 py-0.5 bg-indigo-50 text-indigo-900 rounded border border-indigo-200 font-medium">
                                        {tag}
                                    </span>
                                ))}
                            </div>
                        )}
                        {mindTags.length > 0 && (
                            <div className="flex flex-wrap items-center gap-1.5">
                                <span className="font-bold text-purple-800 uppercase text-[10px] tracking-wider mr-1">
                                    {isAllopathyOnly ? 'Mental Status:' : 'Mind:'}
                                </span>
                                {mindTags.map((tag, idx) => (
                                    <span key={idx} className="px-2 py-0.5 bg-purple-50 text-purple-900 rounded border border-purple-200 font-medium">
                                        {tag}
                                    </span>
                                ))}
                            </div>
                        )}
                        {aggTags.length > 0 && (
                            <div className="flex flex-wrap items-center gap-1.5">
                                <span className="font-bold text-rose-700 uppercase text-[10px] tracking-wider mr-1">
                                    &lt; {isAllopathyOnly ? 'Aggravating Factors:' : 'Aggravation:'}
                                </span>
                                {aggTags.map((tag, idx) => (
                                    <span key={idx} className="px-2 py-0.5 bg-rose-50 text-rose-900 rounded border border-rose-200 font-medium">
                                        {tag}
                                    </span>
                                ))}
                            </div>
                        )}
                        {amelTags.length > 0 && (
                            <div className="flex flex-wrap items-center gap-1.5">
                                <span className="font-bold text-emerald-700 uppercase text-[10px] tracking-wider mr-1">
                                    &gt; {isAllopathyOnly ? 'Relieving Factors:' : 'Amelioration:'}
                                </span>
                                {amelTags.map((tag, idx) => (
                                    <span key={idx} className="px-2 py-0.5 bg-emerald-50 text-emerald-900 rounded border border-emerald-200 font-medium">
                                        {tag}
                                    </span>
                                ))}
                            </div>
                        )}
                    </div>
                )}

                {/* Prescription Body (Rx) */}
                <div className="p-6 sm:p-8 space-y-6">
                    <div>
                        <div className="flex items-center gap-2 pb-2 border-b-2 border-neutral-900 mb-4">
                            <span className="font-serif font-black italic" style={{ fontSize: `${rxSymbolSize}px` }}>℞</span>
                            <h2 className="font-extrabold uppercase tracking-widest text-neutral-800" style={{ fontSize: `${pf.section_heading_px}px` }}>
                                Medications &amp; Dosage Directions (ঔষধের নির্দেশিকা)
                            </h2>
                        </div>

                        {items.length > 0 ? (
                            <div className="space-y-4">
                                {items.map((item, idx) => {
                                    const snapshot = item.prescription_snapshot || {};
                                    const directions = snapshot.directions || {};
                                    const isPharma = (snapshot.item_type || item.item_type) === 'pharmaceutical'
                                        || Boolean(item.pharmaceutical_id)
                                        || Boolean(snapshot.brand_name)
                                        || Boolean(item.brand_name);
                                    const displayInfo = rxDisplayMap?.[item.id] ?? rxDisplayMap?.[idx];
                                    const isMasked = !isPharma && Boolean(displayInfo?.is_masked);
                                    const isTitleOmitted = isMasked && Boolean(displayInfo?.title_omitted);
                                    const name = isPharma
                                        ? (snapshot.brand_name || item.brand_name || item.pharmaceutical?.brand_name || 'Medicine')
                                        : (isMasked
                                            ? (isTitleOmitted ? '' : (displayInfo?.display_name || item.formula_label || 'Homoeo Rx'))
                                            : (snapshot.medicine_name || item.medicine?.name || 'Remedy'));
                                    const subtitle = isMasked ? (displayInfo?.display_subtitle || null) : null;
                                    const generic = isPharma
                                        ? (snapshot.generic_name || item.generic_name || item.pharmaceutical?.generic_name)
                                        : null;
                                    const potency = isMasked
                                        ? (displayInfo?.visible_potency || '')
                                        : (snapshot.potency || item.medicine?.potency || item.potency_name);
                                    const form = isMasked
                                        ? ''
                                        : (snapshot.dosage_form || snapshot.formulation || item.dosage_form || item.pharmaceutical?.form || item.form || '');
                                    const strength = snapshot.strength || item.strength || item.pharmaceutical?.strength || '';
                                    const timingRaw = directions.timing ?? item.timing;
                                    const timingDisplay = Array.isArray(timingRaw)
                                        ? formatTimingLabels(timingRaw, prescriptionConfig || {})
                                        : (timingRaw || '');
                                    const mealRaw = directions.before_after || item.before_after || item.meal_relation || '';
                                    const mealDisplay = mealRaw
                                        ? formatMealRelationLabel(mealRaw, prescriptionConfig || {})
                                        : '';
                                    const doseQtyRaw = directions.dose_qty ?? item.dose_qty;
                                    const doseQtyDisplay = doseQtyRaw !== undefined && doseQtyRaw !== null && String(doseQtyRaw) !== ''
                                        ? String(doseQtyRaw).replace(/\.00$/, '')
                                        : '';
                                    const doseUnitDisplay = formatDoseUnitLabel(directions.dose_unit || item.dose_unit || '', prescriptionConfig || {}, { bilingual: true });
                                    const dilutionNote = resolveDilutionInstruction(
                                        directions.dilution_note ?? item.dilution_note ?? item.dilution_instruction ?? '',
                                        prescriptionConfig || {},
                                    );
                                    const durationText = formatDurationDisplay(item, prescriptionConfig, { bilingual: true });

                                    return (
                                        <div key={item.id || idx} className="p-4 rounded-xl bg-neutral-50/70 border border-neutral-200/80 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                                            <div className="space-y-1 min-w-0">
                                                <div className="flex flex-wrap items-baseline gap-2" style={{ fontSize: `${pf.rx_medicine_px}px` }}>
                                                    <span className="w-5 h-5 rounded-full bg-emerald-100 text-emerald-800 text-xs font-bold flex items-center justify-center shrink-0">
                                                        {idx + 1}
                                                    </span>
                                                    <span className="font-bold text-neutral-900 break-words">
                                                        {isTitleOmitted
                                                            ? `${doseQtyDisplay} ${doseUnitDisplay}`.trim()
                                                            : name}
                                                    </span>
                                                    {potency && (
                                                        <span className="px-2 py-0.5 rounded bg-emerald-100 text-emerald-900 font-bold text-xs font-mono">
                                                            {potency}
                                                        </span>
                                                    )}
                                                    {strength && (
                                                        <span className="px-2 py-0.5 rounded bg-blue-100 text-blue-900 font-bold text-xs font-mono">
                                                            {strength}
                                                        </span>
                                                    )}
                                                    {form && (
                                                        <span className="text-neutral-500 capitalize" style={{ fontSize: `${pf.rx_directions_px}px` }}>({form})</span>
                                                    )}
                                                </div>

                                                {subtitle && (
                                                    <p className="text-neutral-600 pl-7 font-bengali break-words" style={{ fontSize: `${pf.rx_directions_px}px` }}>{subtitle}</p>
                                                )}

                                                {generic && (
                                                    <p className="text-neutral-500 pl-7 italic break-words" style={{ fontSize: `${pf.rx_directions_px}px` }}>Generic: {generic}</p>
                                                )}

                                                {/* Dosage & Timing directions */}
                                                <div className="pl-7 text-neutral-700 font-medium flex flex-wrap items-center gap-x-2 gap-y-1" style={{ fontSize: `${pf.rx_directions_px}px` }}>
                                                    {doseQtyDisplay && (
                                                        <span className="font-semibold text-neutral-900">
                                                            {doseQtyDisplay} {doseUnitDisplay}
                                                        </span>
                                                    )}
                                                    {timingDisplay && <span className="font-bold text-emerald-800">{doseQtyDisplay ? '• ' : ''}{timingDisplay}</span>}
                                                    {mealDisplay && <span>• {mealDisplay}</span>}
                                                    {dilutionNote && <span className="text-neutral-600 break-words">({dilutionNote})</span>}
                                                    {durationText && <span className="text-neutral-600 font-semibold">— {durationText}</span>}
                                                </div>
                                            </div>

                                            {item.instructions_bn && (
                                                <div className="font-bangla text-emerald-900 bg-emerald-50 px-3 py-1.5 rounded-lg border border-emerald-200/60 max-w-xs" style={{ fontSize: `${pf.rx_directions_px}px` }}>
                                                    {item.instructions_bn}
                                                </div>
                                            )}
                                        </div>
                                    );
                                })}
                            </div>
                        ) : (
                            <p className="text-xs text-neutral-400 py-3 italic">No medications prescribed for this visit.</p>
                        )}
                    </div>

                    {/* Clinical Advice & Dietary Restrictions */}
                    {(advice.length > 0 || foodRestrictions.length > 0) && (
                        <div className="grid grid-cols-1 md:grid-cols-2 gap-4 pt-4 border-t border-neutral-200">
                            {advice.length > 0 && (
                                <div className="space-y-2">
                                    <h3 className="font-bold uppercase tracking-wider text-neutral-700" style={{ fontSize: `${pf.section_heading_px}px` }}>
                                        Clinical Advice (উপদেশ)
                                    </h3>
                                    <ul className="space-y-1.5 text-neutral-700 list-disc list-inside" style={{ fontSize: `${pf.guidance_footer_px}px` }}>
                                        {advice.map((adv) => (
                                            <li key={adv.id}>
                                                <span>{adv.text_en || adv.advice_en}</span>
                                                {(adv.text_bn || adv.advice_bn) && <span className="font-bangla block text-neutral-600 pl-4">{adv.text_bn || adv.advice_bn}</span>}
                                            </li>
                                        ))}
                                    </ul>
                                </div>
                            )}

                            {foodRestrictions.length > 0 && (
                                <div className="space-y-2">
                                    <h3 className="font-bold uppercase tracking-wider text-red-800" style={{ fontSize: `${pf.section_heading_px}px` }}>
                                        Dietary Restrictions (খাদ্য নিষেধ)
                                    </h3>
                                    <ul className="space-y-1.5 text-red-900 list-disc list-inside" style={{ fontSize: `${pf.guidance_footer_px}px` }}>
                                        {foodRestrictions.map((food) => (
                                            <li key={food.id}>
                                                <span>{food.text_en || food.restriction_en}</span>
                                                {(food.text_bn || food.restriction_bn) && <span className="font-bangla block text-red-700 pl-4">{food.text_bn || food.restriction_bn}</span>}
                                            </li>
                                        ))}
                                    </ul>
                                </div>
                            )}
                        </div>
                    )}

                    {/* Diagnostic Investigations Ordered */}
                    {labOrders.length > 0 && (
                        <div className="pt-4 border-t border-neutral-200 space-y-2">
                            <h3 className="font-bold uppercase tracking-wider text-neutral-700" style={{ fontSize: `${pf.section_heading_px}px` }}>
                                Diagnostic Lab Investigations (পরীক্ষা-নিরীক্ষা)
                            </h3>
                            <div className="flex flex-wrap gap-2">
                                {labOrders.map((order) => (
                                    <span key={order.id} className="px-3 py-1 bg-neutral-100 text-neutral-800 font-semibold rounded-lg border border-neutral-200" style={{ fontSize: `${pf.clinical_body_px}px` }}>
                                        🔬 {order.test_name || order.lab_investigation?.name || 'Lab Test'}
                                    </span>
                                ))}
                            </div>
                        </div>
                    )}
                </div>

                {/* Footer Signature & Verification Block */}
                <footer className="p-6 bg-neutral-50 border-t border-neutral-200 flex flex-col sm:flex-row items-center justify-between gap-4 text-neutral-500" style={{ fontSize: `${pf.guidance_footer_px}px` }}>
                    <div>
                        <p className="font-semibold text-neutral-700">RemediQ Digital Prescription System</p>
                        <p className="text-neutral-400">Authentic digital document • Generated on {new Date(visit.finalized_at || visit.created_at).toLocaleString()}</p>
                    </div>

                    <div className="text-center sm:text-right">
                        <div className="font-bold text-neutral-900">{doctor?.name}</div>
                        <div className="text-[11px] text-neutral-500">{doctor?.credentials}</div>
                    </div>
                </footer>
            </div>
        </div>
    );
}
