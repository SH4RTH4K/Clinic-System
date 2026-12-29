import HomeopathicRemedySelector from '@/Components/HomeopathicRemedySelector';
import PrescriptionDurationControl from '@/Components/PrescriptionDurationControl';
import RxFormulaDisclosureControl from '@/Components/RxFormulaDisclosureControl';
import { resolveDefaultDurationProps } from '@/Utils/prescriptionDuration';
import { defaultSecretFormulaForConfig } from '@/Utils/prescriptionDisclosure';
import { useEffect, useMemo, useState } from 'react';

const GRADE_BADGES = {
    4: 'bg-purple-700 text-white font-extrabold',
    3: 'bg-indigo-600 text-white font-bold',
    2: 'bg-teal-100 text-teal-900 font-semibold border border-teal-300',
    1: 'bg-amber-50 text-amber-800 font-medium border border-amber-200',
};

const FALLBACK_TIMING_OPTIONS = [
    { key: 'morning', label_en: 'Morning', label_bn: 'সকাল' },
    { key: 'noon', label_en: 'Noon', label_bn: 'দুপুর' },
    { key: 'afternoon', label_en: 'Afternoon', label_bn: 'বিকাল' },
    { key: 'night', label_en: 'Night', label_bn: 'রাত' },
    { key: 'bedtime', label_en: 'Bedtime', label_bn: 'ঘুমানোর পূর্বে' },
    { key: 'as_needed', label_en: 'As needed (SOS)', label_bn: 'প্রয়োজনমতো (SOS)' },
];

const FALLBACK_DOSE_UNITS = [
    { key: 'drops', label_en: 'Drops', label_bn: 'ফোটা' },
    { key: 'pills', label_en: 'Pills', label_bn: 'বটিকা' },
    { key: 'tablets', label_en: 'Tablets', label_bn: 'ট্যাবলেট' },
    { key: 'powder', label_en: 'Powder', label_bn: 'পুরিয়া' },
    { key: 'globules', label_en: 'Globules', label_bn: 'গ্লোবিউলস' },
];

const FALLBACK_MEAL_RELATIONS = [
    { key: 'before', label_en: 'Before meal', label_bn: 'খাবার আগে (Before)' },
    { key: 'after', label_en: 'After meal', label_bn: 'খাবার পরে (After)' },
    { key: 'with', label_en: 'With meal', label_bn: 'খাবারের সাথে' },
    { key: 'empty_stomach', label_en: 'Empty stomach', label_bn: 'খালি পেটে' },
    { key: '30_min_before', label_en: '30 min before meal', label_bn: 'খাবারের ৩০ মিনিট পূর্বে' },
    { key: '1_hr_after', label_en: '1 hour after meal', label_bn: 'খাবারের ১ ঘন্টা পরে' },
];

export default function RepertoryReferenceReview({
    suggestion,
    medicines = [],
    config = {},
    existingMedicineIds = [],
    onCancel,
    onAdd,
}) {
    const activeMedicines = useMemo(
        () => (medicines || []).filter((medicine) => medicine.is_active !== false),
        [medicines]
    );

    const timingOptions = useMemo(
        () => (config?.timing_options?.length ? config.timing_options : FALLBACK_TIMING_OPTIONS),
        [config]
    );

    const doseUnits = useMemo(
        () => (config?.dose_units?.length ? config.dose_units : FALLBACK_DOSE_UNITS),
        [config]
    );

    const mealRelations = useMemo(
        () => (config?.meal_relations?.length ? config.meal_relations : FALLBACK_MEAL_RELATIONS),
        [config]
    );

    const dilutionInstructions = useMemo(
        () => (Array.isArray(config?.dilution_instructions) ? config.dilution_instructions : []),
        [config]
    );

    const initialTiming = timingOptions.length > 0 ? [timingOptions[0].key] : [];
    const defaultMealKey = mealRelations.some((rel) => rel.key === 'after')
        ? 'after'
        : (mealRelations[0]?.key || 'after');

    const initialMedicine = useMemo(
        () => activeMedicines.find((medicine) => String(medicine.id) === String(suggestion?.medicine_id)) || null,
        [activeMedicines, suggestion]
    );

    const initialDilutionNote = String(
        initialMedicine?.default_instruction
        || dilutionInstructions[0]
        || 'with half a cup of water'
    ).slice(0, 255);

    const [medicineId, setMedicineId] = useState(String(suggestion?.medicine_id ?? ''));
    const [doseQty, setDoseQty] = useState(config?.default_dose_qty ?? 5);
    const [doseUnit, setDoseUnit] = useState(config?.default_dose_unit || doseUnits[0].key);
    const initialDuration = resolveDefaultDurationProps(config, 7);
    const [timing, setTiming] = useState(initialTiming);
    const [beforeAfter, setBeforeAfter] = useState(defaultMealKey);
    const [dilutionNote, setDilutionNote] = useState(initialDilutionNote);
    const [durationDays, setDurationDays] = useState(initialDuration.duration_days ?? '');
    const [durationMode, setDurationMode] = useState(initialDuration.duration_mode);
    const [durationLabel, setDurationLabel] = useState(initialDuration.duration_label || '');
    const [isSecretFormula, setIsSecretFormula] = useState(defaultSecretFormulaForConfig(config));
    const [formulaLabel, setFormulaLabel] = useState('');
    const [isVerified, setIsVerified] = useState(false);
    const [showRubricDetails, setShowRubricDetails] = useState(true);

    const selectedMedicine = useMemo(
        () => activeMedicines.find((medicine) => String(medicine.id) === String(medicineId)) || null,
        [activeMedicines, medicineId]
    );

    const isSameAsSuggested = String(medicineId) === String(suggestion?.medicine_id ?? '');
    const isDuplicateInDraft = useMemo(
        () => Boolean(medicineId) && existingMedicineIds.some((id) => String(id) === String(medicineId)),
        [existingMedicineIds, medicineId]
    );

    const numericDose = Number(doseQty);
    const isDoseValid = String(doseQty).trim() !== '' && Number.isFinite(numericDose) && numericDose >= 0.1 && numericDose <= 100;
    const isContinueSelected = durationMode === 'continue';
    const numericDuration = Number(durationDays);
    const isDurationValid = isContinueSelected
        ? config?.allow_continue_duration !== false
        : (String(durationDays).trim() !== '' && Number.isInteger(numericDuration) && numericDuration >= 1 && numericDuration <= 365);
    const isInstructionValid = String(dilutionNote ?? '').length <= 255;

    const validationBlockers = useMemo(() => {
        const list = [];
        if (!selectedMedicine) list.push('Select an active homeopathic remedy.');
        if (!isDoseValid) list.push('Dose quantity must be between 0.1 and 100.');
        if (!isDurationValid) list.push('Duration must be an integer between 1 and 365 days, or set to Continue.');
        if (timing.length === 0) list.push('Select at least one timing slot.');
        if (!beforeAfter) list.push('Select a meal relation.');
        if (!isInstructionValid) list.push('Administration instruction must be 255 characters or fewer.');
        if (!isVerified) list.push('Confirm independent clinician verification before adding to draft.');
        return list;
    }, [selectedMedicine, isDoseValid, isDurationValid, timing, beforeAfter, isInstructionValid, isVerified]);

    const canAdd = validationBlockers.length === 0;

    useEffect(() => {
        const previousOverflow = document.body.style.overflow;
        document.body.style.overflow = 'hidden';

        const handleEscape = (event) => {
            if (event.key === 'Escape') {
                onCancel();
            }
        };
        window.addEventListener('keydown', handleEscape);

        return () => {
            document.body.style.overflow = previousOverflow;
            window.removeEventListener('keydown', handleEscape);
        };
    }, [onCancel]);

    const toggleTiming = (key) => {
        setTiming((current) => (
            current.includes(key) ? current.filter((value) => value !== key) : [...current, key]
        ));
        setIsVerified(false);
    };

    const updateAndResetVerification = (setter) => (value) => {
        setter(value);
        setIsVerified(false);
    };

    const handleMedicineChange = (selectedId) => {
        setMedicineId(String(selectedId || ''));
        setIsVerified(false);
    };

    const matchedSymptoms = Array.isArray(suggestion?.matched_symptoms) ? suggestion.matched_symptoms : [];
    const hasSuggestionContext = Boolean(
        suggestion?.reference_match_count
        || matchedSymptoms.length > 0
        || suggestion?.keynotes
        || suggestion?.relationships
        || suggestion?.kingdom
        || suggestion?.thermal_state
    );

    const handleSubmit = () => {
        if (!canAdd) return;
        onAdd({
            medicine_id: medicineId,
            dose_qty: doseQty,
            dose_unit: doseUnit,
            timing,
            before_after: beforeAfter,
            dilution_note: String(dilutionNote ?? '').slice(0, 255),
            duration_days: isContinueSelected ? null : numericDuration,
            duration_mode: isContinueSelected ? 'continue' : 'days',
            duration_label: isContinueSelected ? (durationLabel || config?.continue_label_en || 'Continue') : null,
            is_secret_formula: Boolean(isSecretFormula),
            formula_label: isSecretFormula ? String(formulaLabel || '').trim() : '',
        });
    };

    return (
        <div
            className="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-slate-950/55 p-0 sm:p-4 backdrop-blur-[1px]"
            role="presentation"
            onMouseDown={(event) => event.target === event.currentTarget && onCancel()}
        >
            <section
                role="dialog"
                aria-modal="true"
                aria-labelledby="repertory-review-title"
                className="flex flex-col w-full max-w-3xl max-h-[94vh] sm:max-h-[90vh] rounded-t-2xl sm:rounded-2xl bg-white shadow-2xl overflow-hidden border border-slate-200"
            >
                {/* Pinned Header */}
                <div className="shrink-0 border-b border-slate-200 bg-white px-4 py-3.5 sm:px-6 sm:py-4 flex items-start justify-between gap-3">
                    <div className="min-w-0">
                        <div className="flex flex-wrap items-center gap-2">
                            <h2 id="repertory-review-title" className="text-base sm:text-lg font-bold text-slate-900">
                                Review repertory reference
                            </h2>
                            <span className="text-xs font-medium text-teal-800 bg-teal-50 border border-teal-200 px-2 py-0.5 rounded-full">
                                রেপার্টরি রেফারেন্স যাচাই
                            </span>
                        </div>
                        <p className="mt-1 text-xs sm:text-sm text-slate-600 leading-relaxed">
                            A repertory match is reference information only. It does not establish effectiveness or suitability and is not a substitute for established medical treatment.
                        </p>
                    </div>
                    <button
                        type="button"
                        onClick={onCancel}
                        className="shrink-0 min-w-[40px] min-h-[40px] flex items-center justify-center rounded-lg text-slate-500 hover:text-slate-800 hover:bg-slate-100 text-xl leading-none transition cursor-pointer"
                        aria-label="Close review"
                    >
                        ×
                    </button>
                </div>

                {/* Scrollable Body */}
                <div className="flex-1 overflow-y-auto px-4 py-4 sm:px-6 sm:py-5 space-y-4">
                    {/* Independent Clinical Judgment Banner */}
                    <div className="rounded-xl border border-amber-200 bg-amber-50 p-3 text-xs sm:text-sm text-amber-950 leading-relaxed">
                        Independently assess the case. No patient-specific treatment rule is applied. Review every prescription detail; this process will only add an editable row to the unsaved visit draft.
                    </div>

                    {/* Repertory Match & RADAR Context Panel */}
                    {hasSuggestionContext && (
                        <div className="rounded-xl border border-emerald-200 bg-emerald-50/60 p-3.5 space-y-2.5">
                            <div className="flex flex-wrap items-center justify-between gap-2">
                                <div className="flex flex-wrap items-center gap-1.5 text-xs">
                                    <span className="font-bold text-emerald-950">
                                        {isSameAsSuggested
                                            ? 'Repertory Match Context'
                                            : `Original Reference: ${suggestion?.medicine_name || 'Remedy'}`}
                                    </span>
                                    {suggestion?.reference_match_count > 0 && (
                                        <span className="px-2 py-0.5 rounded-full bg-emerald-700 text-white font-bold text-[11px]">
                                            {suggestion.reference_match_count} {suggestion.reference_match_count === 1 ? 'rubric' : 'rubrics'} · {suggestion.cumulative_grade ?? suggestion.best_priority} pts
                                        </span>
                                    )}
                                    {suggestion?.kingdom && (
                                        <span className="px-2 py-0.5 rounded-full bg-white text-indigo-700 border border-indigo-200 font-semibold text-[11px]">
                                            {suggestion.kingdom}
                                        </span>
                                    )}
                                    {suggestion?.thermal_state && (
                                        <span className="px-2 py-0.5 rounded-full bg-white text-amber-800 border border-amber-200 font-semibold text-[11px]">
                                            {suggestion.thermal_state}
                                        </span>
                                    )}
                                </div>
                                <button
                                    type="button"
                                    onClick={() => setShowRubricDetails((prev) => !prev)}
                                    className="text-[11px] font-semibold text-emerald-800 hover:underline cursor-pointer"
                                >
                                    {showRubricDetails ? 'Hide Reference Details ▲' : 'Show Reference Details ▼'}
                                </button>
                            </div>

                            {showRubricDetails && (
                                <div className="space-y-2 text-xs">
                                    {matchedSymptoms.length > 0 && (
                                        <div className="flex flex-wrap gap-1.5">
                                            {matchedSymptoms.map((item) => (
                                                <span
                                                    key={item.symptom_id}
                                                    title={item.note || `Grade ${item.grade}`}
                                                    className="inline-flex items-center gap-1.5 rounded-lg bg-white border border-emerald-200 px-2 py-1 text-[11px] text-slate-800 shadow-2xs"
                                                >
                                                    <span className={`inline-flex items-center justify-center w-5 h-5 rounded text-[10px] ${GRADE_BADGES[item.grade] || GRADE_BADGES[1]}`}>
                                                        {item.grade}
                                                    </span>
                                                    <span className="font-mono text-[10px] text-slate-500">{item.symptom_code}</span>
                                                    <span className="font-medium">{item.symptom_name}</span>
                                                </span>
                                            ))}
                                        </div>
                                    )}

                                    {suggestion?.keynotes && (
                                        <p className="text-[11px] text-slate-700 leading-relaxed bg-white/80 rounded-lg p-2.5 border border-emerald-100">
                                            <span className="font-bold text-emerald-950">RADAR Keynotes: </span>
                                            {suggestion.keynotes}
                                        </p>
                                    )}

                                    {suggestion?.relationships && (
                                        <p className="text-[11px] text-teal-900 bg-teal-50/70 rounded-lg px-2.5 py-1.5 border border-teal-100">
                                            <span className="font-bold">Relationships: </span>
                                            {suggestion.relationships}
                                        </p>
                                    )}
                                </div>
                            )}
                        </div>
                    )}

                    {/* Medicine Selection (Searchable RADAR Remedy Selector) */}
                    <div className="rounded-xl border border-slate-200 bg-slate-50/60 p-3.5 sm:p-4 space-y-2.5 overflow-visible">
                        <div className="flex flex-wrap items-center justify-between gap-2">
                            <span className="text-xs sm:text-sm font-bold text-slate-800">
                                Medicine Choice (ওষুধ নির্বাচন) <span className="text-red-500">*</span>
                            </span>
                            <div className="flex flex-wrap items-center gap-1.5">
                                {selectedMedicine && typeof selectedMedicine.stock_qty === 'number' && (
                                    <span
                                        className={`text-[11px] font-semibold px-2 py-0.5 rounded-full border ${
                                            selectedMedicine.stock_qty > 0
                                                ? 'bg-emerald-50 text-emerald-800 border-emerald-200'
                                                : 'bg-amber-50 text-amber-800 border-amber-200'
                                        }`}
                                    >
                                        {selectedMedicine.stock_qty > 0
                                            ? `In stock: ${selectedMedicine.stock_qty}`
                                            : 'Stock: 0'}
                                    </span>
                                )}
                                {isDuplicateInDraft && (
                                    <span className="text-[11px] font-bold px-2 py-0.5 rounded-full bg-amber-100 text-amber-900 border border-amber-300">
                                        Already in current Rx draft
                                    </span>
                                )}
                            </div>
                        </div>

                        <HomeopathicRemedySelector
                            medicines={activeMedicines}
                            value={medicineId}
                            index="repertory-review"
                            wrapperClassName="w-full min-w-0 space-y-1.5"
                            onChange={handleMedicineChange}
                        />
                    </div>

                    {/* Dose Quantity, Unit & Duration */}
                    <div className="grid gap-4 sm:grid-cols-2">
                        <div className="rounded-xl border border-slate-200 p-3.5 space-y-2">
                            <label className="block text-xs sm:text-sm font-bold text-slate-800">
                                Dose quantity &amp; unit (মাত্রা ও একক) <span className="text-red-500">*</span>
                            </label>
                            <div className="grid grid-cols-[96px_1fr] gap-2">
                                <input
                                    type="number"
                                    min="0.1"
                                    max="100"
                                    step="any"
                                    value={doseQty}
                                    onChange={(event) => updateAndResetVerification(setDoseQty)(event.target.value)}
                                    className={`w-full rounded-lg text-sm font-bold text-center ${
                                        isDoseValid ? 'border-slate-300' : 'border-red-400 bg-red-50/40'
                                    }`}
                                />
                                <select
                                    value={doseUnit}
                                    onChange={(event) => updateAndResetVerification(setDoseUnit)(event.target.value)}
                                    className="w-full rounded-lg border-slate-300 text-xs sm:text-sm font-medium"
                                >
                                    {doseUnits.map((unit) => (
                                        <option key={unit.key} value={unit.key}>
                                            {unit.label_en || unit.key}{unit.label_bn ? ` (${unit.label_bn})` : ''}
                                        </option>
                                    ))}
                                </select>
                            </div>
                            <p className="text-[11px] text-slate-500">
                                Shown from clinic defaults; clinician must verify or change it (0.1–100).
                            </p>
                        </div>

                        <div className="rounded-xl border border-slate-200 p-3.5 space-y-2">
                            <PrescriptionDurationControl
                                inputId="repertory-review-duration"
                                inputName="repertory_review_duration"
                                durationDays={durationDays}
                                durationMode={durationMode}
                                durationLabel={durationLabel}
                                config={config}
                                fallbackDays={7}
                                inputWidthClass="w-24"
                                onChange={(fields) => {
                                    setDurationDays(fields.duration_days ?? '');
                                    setDurationMode(fields.duration_mode);
                                    setDurationLabel(fields.duration_label || '');
                                    setIsVerified(false);
                                }}
                                error={!isDurationValid ? 'Select 1–365 days or Continue.' : null}
                            />
                            <p className="text-[11px] text-slate-500">
                                Shown from clinic defaults; clinician must verify fixed days (1–365) or select Continue.
                            </p>
                        </div>
                    </div>

                    {/* Timing & Meal Relation */}
                    <div className="grid gap-4 md:grid-cols-2">
                        <fieldset className="rounded-xl border border-slate-200 p-3.5 space-y-2">
                            <legend className="px-1 text-xs sm:text-sm font-bold text-slate-800">
                                Timing (খাওয়ার সময়) <span className="text-red-500">*</span>
                            </legend>
                            <div className="flex flex-wrap gap-1.5">
                                {timingOptions.map((option) => {
                                    const isSelected = timing.includes(option.key);
                                    return (
                                        <button
                                            type="button"
                                            key={option.key}
                                            onClick={() => toggleTiming(option.key)}
                                            aria-pressed={isSelected}
                                            className={`min-h-[38px] px-2.5 py-1.5 rounded-lg text-xs font-medium transition cursor-pointer inline-flex items-center gap-1.5 ${
                                                isSelected
                                                    ? 'bg-primary-700 text-white font-bold shadow-xs'
                                                    : 'bg-slate-100 text-slate-700 hover:bg-slate-200 border border-slate-200'
                                            }`}
                                        >
                                            <span
                                                className={`w-3.5 h-3.5 rounded-full flex items-center justify-center text-[10px] ${
                                                    isSelected ? 'bg-white text-primary-800 font-extrabold' : 'bg-slate-300 text-transparent'
                                                }`}
                                            >
                                                ✓
                                            </span>
                                            <span>{option.label_bn || option.label_en}</span>
                                        </button>
                                    );
                                })}
                            </div>
                        </fieldset>

                        <fieldset className="rounded-xl border border-slate-200 p-3.5 space-y-2">
                            <legend className="px-1 text-xs sm:text-sm font-bold text-slate-800">
                                Meal relation (খাবার সম্পর্ক) <span className="text-red-500">*</span>
                            </legend>
                            <div className="grid grid-cols-1 sm:grid-cols-2 gap-1.5">
                                {mealRelations.map((rel) => {
                                    const isSelected = beforeAfter === rel.key;
                                    return (
                                        <button
                                            type="button"
                                            key={rel.key}
                                            onClick={() => updateAndResetVerification(setBeforeAfter)(rel.key)}
                                            aria-pressed={isSelected}
                                            className={`min-h-[38px] py-1.5 px-2.5 rounded-lg text-xs text-left sm:text-center transition cursor-pointer font-medium ${
                                                isSelected
                                                    ? 'bg-primary-700 text-white font-bold shadow-xs'
                                                    : 'bg-slate-100 text-slate-700 hover:bg-slate-200 border border-slate-200'
                                            }`}
                                        >
                                            {rel.label_bn || rel.label_en}
                                        </button>
                                    );
                                })}
                            </div>
                        </fieldset>
                    </div>

                    {/* Administration / Dilution Instruction */}
                    <div className="rounded-xl border border-slate-200 p-3.5 space-y-2.5">
                        <div className="flex flex-wrap items-center justify-between gap-2">
                            <label htmlFor="repertory-dilution-input" className="text-xs sm:text-sm font-bold text-slate-800">
                                Administration instruction (সেবনবিধি / মিশ্রণ)
                            </label>
                            {dilutionInstructions.length > 0 && (
                                <select
                                    value=""
                                    onChange={(event) => {
                                        if (event.target.value) {
                                            updateAndResetVerification(setDilutionNote)(event.target.value.slice(0, 255));
                                        }
                                    }}
                                    className="text-xs py-1 px-2 rounded-lg border-slate-300 text-primary-800 bg-primary-50/60 hover:bg-primary-50 cursor-pointer font-semibold max-w-full sm:max-w-[260px]"
                                    aria-label="Select administration instruction preset"
                                >
                                    <option value="">⚡ Quick Clinic Presets...</option>
                                    {dilutionInstructions.map((inst, idx) => (
                                        <option key={idx} value={inst}>
                                            {inst}
                                        </option>
                                    ))}
                                </select>
                            )}
                        </div>

                        <input
                            id="repertory-dilution-input"
                            type="text"
                            value={dilutionNote}
                            maxLength={255}
                            onChange={(event) => updateAndResetVerification(setDilutionNote)(event.target.value)}
                            placeholder="e.g. ১০ ঝাঁকিসহ আধা কাপ পানির সাথে খাবেন..."
                            className="block w-full rounded-lg border-slate-300 text-xs sm:text-sm"
                        />

                        {(selectedMedicine?.default_instruction || dilutionInstructions.length > 0) && (
                            <div className="flex flex-wrap gap-1.5 pt-0.5">
                                {selectedMedicine?.default_instruction && (
                                    <button
                                        type="button"
                                        onClick={() => updateAndResetVerification(setDilutionNote)(String(selectedMedicine.default_instruction).slice(0, 255))}
                                        className={`text-[11px] px-2.5 py-1 rounded-md transition cursor-pointer text-left leading-snug border ${
                                            dilutionNote === selectedMedicine.default_instruction
                                                ? 'bg-teal-700 text-white border-teal-700 font-bold'
                                                : 'bg-teal-50 text-teal-900 border-teal-200 hover:bg-teal-100 font-semibold'
                                        }`}
                                    >
                                        Remedy default: {selectedMedicine.default_instruction}
                                    </button>
                                )}
                                {dilutionInstructions.map((inst, idx) => {
                                    const truncatedInst = String(inst).slice(0, 255);
                                    const isSelected = dilutionNote === truncatedInst;
                                    return (
                                        <button
                                            type="button"
                                            key={idx}
                                            onClick={() => updateAndResetVerification(setDilutionNote)(truncatedInst)}
                                            className={`text-[11px] px-2.5 py-1 rounded-md transition cursor-pointer text-left leading-snug ${
                                                isSelected
                                                    ? 'bg-primary-700 text-white font-bold shadow-xs'
                                                    : 'bg-slate-100 hover:bg-slate-200 text-slate-700 border border-slate-200'
                                            }`}
                                        >
                                            {isSelected ? '✓ ' : '+ '}
                                            {inst}
                                        </button>
                                    );
                                })}
                            </div>
                        )}
                    </div>

                    {/* Patient-Facing Medicine Name Disclosure Control */}
                    <div className="rounded-xl border border-slate-200 p-3.5 space-y-2">
                        <span className="block text-xs sm:text-sm font-bold text-slate-800">
                            Prescription Print Visibility (নাম প্রদর্শন / চেম্বার কোড)
                        </span>
                        <RxFormulaDisclosureControl
                            item={{
                                item_type: 'remedy',
                                medicine_id: medicineId,
                                is_secret_formula: isSecretFormula,
                                formula_label: formulaLabel,
                            }}
                            rxConfig={config}
                            index={0}
                            maskedIndex={1}
                            compact={true}
                            onChange={(fields) => {
                                setIsSecretFormula(Boolean(fields.is_secret_formula));
                                setFormulaLabel(fields.formula_label ?? '');
                                setIsVerified(false);
                            }}
                        />
                    </div>
                </div>

                {/* Sticky Footer with Clinician Verification Gate */}
                <div className="shrink-0 border-t border-slate-200 bg-slate-50 px-4 py-3.5 sm:px-6 sm:py-4 space-y-3">
                    <label
                        className={`flex items-start gap-2.5 rounded-xl border p-3 text-xs sm:text-sm cursor-pointer transition ${
                            isVerified
                                ? 'border-emerald-300 bg-emerald-50 text-emerald-950 font-semibold'
                                : 'border-amber-200 bg-amber-50/70 text-slate-800 hover:border-amber-300'
                        }`}
                    >
                        <input
                            type="checkbox"
                            checked={isVerified}
                            onChange={(event) => setIsVerified(event.target.checked)}
                            className="mt-0.5 h-4 w-4 rounded border-slate-300 text-primary-700 focus:ring-primary-600 shrink-0"
                        />
                        <span>
                            I have independently assessed the case and verified the medicine, dose, timing, meal relation, administration instruction, and duration.
                        </span>
                    </label>

                    {!canAdd && (
                        <p className="text-[11px] font-medium text-amber-800">
                            {validationBlockers[0]}
                        </p>
                    )}

                    <div className="flex flex-col-reverse sm:flex-row sm:justify-end gap-2.5">
                        <button
                            type="button"
                            onClick={onCancel}
                            className="min-h-[44px] w-full sm:w-auto rounded-xl border border-slate-300 bg-white hover:bg-slate-100 px-4 py-2 text-sm font-semibold text-slate-700 transition cursor-pointer"
                        >
                            Cancel
                        </button>
                        <button
                            type="button"
                            disabled={!canAdd}
                            onClick={handleSubmit}
                            className="min-h-[44px] w-full sm:w-auto rounded-xl bg-primary-700 hover:bg-primary-800 px-5 py-2 text-sm font-bold text-white shadow-sm transition cursor-pointer disabled:cursor-not-allowed disabled:opacity-50"
                        >
                            Add reviewed details to draft
                        </button>
                    </div>
                </div>
            </section>
        </div>
    );
}
