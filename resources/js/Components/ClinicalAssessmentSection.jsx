import ClinicalTextMultiSelector, { appendPhraseToText, hasPhraseInText } from '@/Components/ClinicalTextMultiSelector';
import { useMemo } from 'react';

const SHARED_COMPLAINT_PRESETS = [
    'Fever & Chills (জ্বর ও শীতভাব)',
    'Cough & Cold / Coryza (কাশি ও সর্দি)',
    'Headache / Migraine (মাথাব্যথা/আধকপালি)',
    'Acidity, Heartburn & Gas (অম্বল, বুকজ্বালা ও গ্যাস)',
    'Abdominal Pain / IBS (পেটব্যথা ও আইবিএস)',
    'Joint, Back & Knee Pain (জয়েন্ট ও কোমর ব্যথা)',
    'Skin Rash, Itching & Eczema (চর্মরোগ ও চুলকানি)',
    'Burning Urination / UTI (প্রস্রাবে জ্বালাপোড়া)',
    'Generalized Weakness & Vertigo (দুর্বলতা ও মাথাঘোরা)',
    'Anxiety, Stress & Insomnia (উদ্বেগ ও অনিদ্রা)',
    'Loose Stools / Dysentery (পাতলা পায়খানা ও আমাশয়)',
    'Constipation & Bloating (কোষ্ঠকাঠিন্য ও পেট ফাঁপা)',
];

const HOMEO_COMPLAINT_ADDITIONS = [
    'Recurrent Tonsillitis / Earache (বারবার টনসিল ও কান ব্যথা)',
    'Allergic Rhinitis / Sinusitis (অ্যালার্জিক সর্দি ও সাইনাস)',
    'Menstrual Irregularity / Dysmenorrhea (অনিয়মিত ও ব্যথাযুক্ত ঋতুস্রাব)',
    'Hairfall & Dandruff (চুল পড়া ও খুশকি)',
];

const ALLO_COMPLAINT_ADDITIONS = [
    'Hypertension Follow-Up (উচ্চ রক্তচাপ নিয়ন্ত্রণ)',
    'Diabetes Mellitus Review (ডায়াবেটিস পর্যালোচনা)',
    'Chest Tightness / Dyspnea (শ্বাসকষ্ট ও বুক ধড়ফড়ানি)',
    'Acute Pharyngitis / Sore Throat (গলা ব্যথা)',
];

const COMPLAINT_DURATIONS = [
    'Since Today (আজ থেকে)',
    '2-3 Days (২-৩ দিন)',
    '1 Week (১ সপ্তাহ)',
    '2-4 Weeks (২-৪ সপ্তাহ)',
    'Months / Chronic (কয়েক মাস / দীর্ঘমেয়াদী)',
];

const SHARED_EXAM_PRESETS = [
    'Alert & Well-Oriented (স্বাভাবিক ও সচেতন)',
    'Pallor: Negative (রক্তশূন্যতা নেই)',
    'Pallor: Mild / Present (রক্তশূন্যতা আছে)',
    'Icterus / Jaundice: Negative (জন্ডিস নেই)',
    'Pedal Edema: Absent (পায়ে পানি/ফোলা নেই)',
    'Pedal Edema: Present (পায়ে ফোলা আছে)',
    'Dehydration: Absent (পানিশূন্যতা নেই)',
    'Chest: B/L Clear, No Added Sounds (বুক পরিষ্কার)',
    'CVS: S1+S2 Audible, No Murmur (হার্ট সাউন্ড স্বাভাবিক)',
    'Abdomen: Soft & Non-Tender (পেট নরম ও ব্যথাহীন)',
    'Throat / Tonsils Congested (গলা/টনসিল লাল ও ফোলা)',
    'Lymph Nodes: Non-Palpable (লিম্ফ নোড স্বাভাবিক)',
];

const HOMEO_EXAM_ADDITIONS = [
    'General Build: Obese / Flabby (স্থূল ও নরম গঠন)',
    'General Build: Thin / Emaciated (রোগা ও ক্ষীণ গঠন)',
    'Skin Unhealthy / Tending to Suppuration (ত্বকে সহজে পুঁজ)',
    'Tongue & Oral Mucosa Examined (মুখগহ্বর ও জিহ্বা পরীক্ষিত)',
];

const ALLO_EXAM_ADDITIONS = [
    'B/L Ronchi / Expiratory Wheeze (বুকে শাঁ-শাঁ/হুইজ)',
    'Basal Crepitations Present (ফুসফুসে ক্রেপিটেশন)',
    'Epigastric / LIF Tenderness (পেটে নির্দিষ্ট স্থানে ব্যথা)',
    'Hepatomegaly / Splenomegaly Absent (লিভার-প্লীহা স্বাভাবিক)',
];

const COMMON_DIAGNOSES = [
    'Acute Bronchitis',
    'Allergic Rhinitis',
    'Bronchial Asthma',
    'Chronic Gastritis / PUD',
    'Common Cold / Acute Coryza',
    'Contact Dermatitis',
    'Eczema (Atopic)',
    'Essential Hypertension',
    'Gastroesophageal Reflux (GERD)',
    'Irritable Bowel Syndrome (IBS)',
    'Migraine / Tension Headache',
    'Osteoarthritis',
    'Rheumatoid Arthritis',
    'Type 2 Diabetes Mellitus',
    'Urinary Tract Infection (UTI)',
    'Viral Fever / Pyrexia of Unknown Origin',
];

export default function ClinicalAssessmentSection({
    data,
    setData,
    errors = {},
    practiceType = 'homeopathy',
    selectedPatient = null,
    onOpenMedicalModal = null,
    onInsertMedicalHistory = null,
    showHistorySyncToggle = false,
}) {
    const isAllopathyOnly = practiceType === 'general_practice' || practiceType === 'allopathy';
    const isHomeopathyOnly = practiceType === 'homeopathy';

    const complaintPresets = useMemo(() => {
        if (isAllopathyOnly) {
            return [...SHARED_COMPLAINT_PRESETS, ...ALLO_COMPLAINT_ADDITIONS];
        }
        if (isHomeopathyOnly) {
            return [...SHARED_COMPLAINT_PRESETS, ...HOMEO_COMPLAINT_ADDITIONS];
        }
        return Array.from(new Set([...SHARED_COMPLAINT_PRESETS, ...HOMEO_COMPLAINT_ADDITIONS, ...ALLO_COMPLAINT_ADDITIONS]));
    }, [isAllopathyOnly, isHomeopathyOnly]);

    const examPresets = useMemo(() => {
        if (isAllopathyOnly) {
            return [...SHARED_EXAM_PRESETS, ...ALLO_EXAM_ADDITIONS];
        }
        if (isHomeopathyOnly) {
            return [...SHARED_EXAM_PRESETS, ...HOMEO_EXAM_ADDITIONS];
        }
        return Array.from(new Set([...SHARED_EXAM_PRESETS, ...HOMEO_EXAM_ADDITIONS, ...ALLO_EXAM_ADDITIONS]));
    }, [isAllopathyOnly, isHomeopathyOnly]);

    return (
        <div className="bg-white rounded-xl shadow-xs border border-gray-200 overflow-hidden">
            <div className="bg-gray-50/80 px-4 sm:px-5 py-3 border-b border-gray-200 flex flex-wrap items-center justify-between gap-2">
                <div className="flex items-center gap-2">
                    <span className="w-6 h-6 rounded-full bg-primary-100 text-primary-700 flex items-center justify-center font-bold text-xs shrink-0">
                        2
                    </span>
                    <h3 className="text-sm font-bold text-gray-900">Clinical History &amp; Examination Notes</h3>
                </div>
                <span className="text-xs text-gray-500">রোগীর লক্ষণ, শারীরিক পরীক্ষা ও ডায়াগনোসিস</span>
            </div>

            <div className="p-4 sm:p-5 grid grid-cols-1 xl:grid-cols-3 gap-4 sm:gap-5">
                {/* Card A: Chief Complaints */}
                <div className="bg-gray-50/50 rounded-xl border border-gray-200 p-4 space-y-3">
                    <div className="flex items-center justify-between gap-2">
                        <label className="text-xs font-bold text-gray-900 flex items-center gap-1.5 uppercase tracking-wider">
                            <span>🩺</span> Chief Complaints <span className="text-red-500">*</span>
                        </label>
                        <span className="text-[11px] text-gray-500">প্রধান লক্ষণ</span>
                    </div>

                    {/* Medical History Context Banner */}
                    {(selectedPatient?.medical_history || selectedPatient?.known_allergies) ? (
                        <div className="bg-amber-50/80 border border-amber-200 rounded-lg p-2.5 text-xs text-amber-900 space-y-1.5">
                            <div className="flex flex-wrap items-center justify-between gap-2">
                                <span className="font-bold text-[11px] uppercase tracking-wider text-amber-950 flex items-center gap-1">
                                    <span>📋</span> Medical History
                                </span>
                                {(onOpenMedicalModal || onInsertMedicalHistory) && (
                                    <div className="flex flex-wrap items-center gap-1.5">
                                        {onOpenMedicalModal && (
                                            <button
                                                type="button"
                                                onClick={onOpenMedicalModal}
                                                className="min-h-8 sm:min-h-0 text-[10px] bg-white hover:bg-amber-100 text-amber-900 border border-amber-300 rounded px-2 py-1 font-bold shadow-2xs transition cursor-pointer whitespace-nowrap"
                                                title="Update permanent medical record for this patient"
                                            >
                                                ✏️ Edit Record
                                            </button>
                                        )}
                                        {onInsertMedicalHistory && (
                                            <button
                                                type="button"
                                                onClick={onInsertMedicalHistory}
                                                className="min-h-8 sm:min-h-0 text-[10px] bg-white hover:bg-amber-100 text-amber-900 border border-amber-300 rounded px-2 py-1 font-bold shadow-2xs transition cursor-pointer whitespace-nowrap"
                                                title="Insert or prepend this medical history into Chief Complaints"
                                            >
                                                + Insert History
                                            </button>
                                        )}
                                    </div>
                                )}
                            </div>
                            {selectedPatient.medical_history && (
                                <p className="text-[11px] text-amber-900/90 leading-tight line-clamp-2">
                                    {selectedPatient.medical_history}
                                </p>
                            )}
                            {selectedPatient.known_allergies && (
                                <p className="text-[10px] text-red-700 font-semibold">
                                    ⚠️ Allergies: {selectedPatient.known_allergies}
                                </p>
                            )}
                        </div>
                    ) : (
                        selectedPatient && onOpenMedicalModal && (
                            <div className="flex items-center justify-between text-[11px] text-gray-500 bg-white p-2 rounded-lg border border-dashed border-gray-200">
                                <span>No permanent medical history recorded.</span>
                                <button
                                    type="button"
                                    onClick={onOpenMedicalModal}
                                    className="text-primary-700 font-bold hover:underline cursor-pointer"
                                >
                                    + Add Medical History
                                </button>
                            </div>
                        )
                    )}

                    <ClinicalTextMultiSelector
                        label="Quick Complaint Selectors"
                        presets={complaintPresets}
                        value={data.chief_complaint}
                        onChange={(nextVal) => setData('chief_complaint', nextVal)}
                        dropdownPlaceholder="-- Add Common Chief Complaint --"
                        tone="primary"
                        initialChipLimit={6}
                    />

                    {/* Quick Duration Strip */}
                    <div className="flex flex-wrap items-center gap-1 pt-0.5">
                        <span className="text-[10px] font-bold text-gray-500 uppercase mr-1">Duration:</span>
                        {COMPLAINT_DURATIONS.map((dur) => {
                            const tag = `[${dur}]`;
                            const active = hasPhraseInText(data.chief_complaint, tag);
                            return (
                                <button
                                    key={dur}
                                    type="button"
                                    onClick={() => setData('chief_complaint', appendPhraseToText(data.chief_complaint, tag))}
                                    className={`px-2 py-0.5 rounded text-[10px] font-semibold border transition cursor-pointer ${
                                        active
                                            ? 'bg-amber-600 text-white border-amber-600'
                                            : 'bg-white text-gray-600 border-gray-200 hover:bg-amber-50 hover:border-amber-200'
                                    }`}
                                >
                                    + {dur}
                                </button>
                            );
                        })}
                    </div>

                    <textarea
                        value={data.chief_complaint}
                        onChange={(e) => setData('chief_complaint', e.target.value)}
                        className="w-full rounded-lg border-gray-300 shadow-xs text-xs focus:border-primary-500 focus:ring-primary-500 bg-white"
                        rows={selectedPatient?.medical_history ? 5 : 4}
                        placeholder="Primary complaints, onset, duration, location, and clinical course..."
                        required
                    />
                    {errors.chief_complaint && (
                        <p className="text-xs text-red-600 font-semibold">{errors.chief_complaint}</p>
                    )}
                </div>

                {/* Card B: General & Systemic Examination */}
                <div className="bg-gray-50/50 rounded-xl border border-gray-200 p-4 space-y-3">
                    <div className="flex items-center justify-between gap-2">
                        <label className="text-xs font-bold text-gray-900 flex items-center gap-1.5 uppercase tracking-wider">
                            <span>📊</span> Examination &amp; Physical Findings
                        </label>
                        <span className="text-[11px] text-gray-500">শারীরিক পরীক্ষা</span>
                    </div>

                    <ClinicalTextMultiSelector
                        label="General & Systemic Exam Selectors"
                        presets={examPresets}
                        value={data.bp_symptoms_notes}
                        onChange={(nextVal) => setData('bp_symptoms_notes', nextVal)}
                        dropdownPlaceholder="-- Add General / Systemic Exam Finding --"
                        tone="emerald"
                        initialChipLimit={6}
                    />

                    <textarea
                        value={data.bp_symptoms_notes}
                        onChange={(e) => setData('bp_symptoms_notes', e.target.value)}
                        className="w-full rounded-lg border-gray-300 shadow-xs text-xs focus:border-primary-500 focus:ring-primary-500 bg-white"
                        rows={5}
                        placeholder="General exam (pallor, icterus, edema), chest auscultation, CVS, abdominal & ENT findings..."
                    />
                    {errors.bp_symptoms_notes && (
                        <p className="text-xs text-red-600 font-semibold">{errors.bp_symptoms_notes}</p>
                    )}
                </div>

                {/* Card C: Diagnosis / Assessment */}
                <div className="bg-gray-50/50 rounded-xl border border-gray-200 p-4 space-y-3">
                    <div className="flex items-center justify-between gap-2">
                        <label className="text-xs font-bold text-gray-900 flex items-center gap-1.5 uppercase tracking-wider">
                            <span>📋</span> {isAllopathyOnly ? 'Clinical Diagnosis & Assessment' : 'Clinical Diagnosis & Miasm'}
                        </label>
                        <span className="text-[11px] text-gray-500">রোগ নির্ণয়</span>
                    </div>
                    <div className="space-y-2">
                        <input
                            type="text"
                            list="common-diagnoses-list"
                            placeholder="Final Diagnosis (চূড়ান্ত রোগ নির্ণয়)"
                            value={data.final_diagnosis}
                            onChange={(e) => setData('final_diagnosis', e.target.value)}
                            className="w-full rounded-lg border-gray-300 shadow-xs text-xs font-bold focus:border-primary-500 focus:ring-primary-500 bg-white py-2"
                        />
                        {showHistorySyncToggle && data.final_diagnosis && (
                            <label className="flex items-center gap-1.5 text-[11px] text-primary-800 cursor-pointer pt-0.5">
                                <input
                                    type="checkbox"
                                    checked={data.sync_diagnosis_to_medical_history}
                                    onChange={(e) => setData('sync_diagnosis_to_medical_history', e.target.checked)}
                                    className="rounded border-gray-300 text-primary-600 focus:ring-primary-500 h-3 w-3"
                                />
                                <span>Add to patient&apos;s permanent medical history</span>
                            </label>
                        )}
                        <input
                            type="text"
                            list="common-diagnoses-list"
                            placeholder="Provisional / Differential Diagnosis"
                            value={data.provisional_diagnosis}
                            onChange={(e) => setData('provisional_diagnosis', e.target.value)}
                            className="w-full rounded-lg border-gray-300 shadow-xs text-xs focus:border-primary-500 focus:ring-primary-500 bg-white py-2"
                        />
                        <datalist id="common-diagnoses-list">
                            {COMMON_DIAGNOSES.map((d) => (
                                <option key={d} value={d} />
                            ))}
                        </datalist>
                    </div>
                    <textarea
                        value={data.diagnosis_notes}
                        onChange={(e) => setData('diagnosis_notes', e.target.value)}
                        className="w-full rounded-lg border-gray-300 shadow-xs text-xs focus:border-primary-500 focus:ring-primary-500 bg-white"
                        rows={4}
                        placeholder={
                            isAllopathyOnly
                                ? 'Clinical impression, differential reasoning, and risk stratification notes...'
                                : 'Clinical assessment, homeopathic miasm (Psora/Sycosis/Syphilis), constitutional notes...'
                        }
                    />
                    {errors.diagnosis_notes && (
                        <p className="text-xs text-red-600 font-semibold">{errors.diagnosis_notes}</p>
                    )}
                </div>
            </div>
        </div>
    );
}
