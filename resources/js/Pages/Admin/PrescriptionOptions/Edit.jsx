import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import CatalogImportModal from '@/Components/CatalogImportModal';
import PageHeader from '@/Components/PageHeader';
import PrescriptionConfigModal from '@/Components/PrescriptionConfigModal';
import RxDoseQuantityControl from '@/Components/RxDoseQuantityControl';
import usePermission from '@/Components/usePermission';
import { formatDoseQtyValue } from '@/Utils/prescriptionDose';
import { HOMEO_PRINT_MODES, resolveFormulaDisplayTitle } from '@/Utils/prescriptionDisclosure';
import { Head, Link } from '@inertiajs/react';
import { useEffect, useMemo, useState } from 'react';

const SAMPLE_DRUG_BY_MODE = {
    homeopathy: 'Arnica Montana 200CH',
    general_practice: 'Tab. Napa Extra 500mg',
    integrative_dual: 'Arnica Montana 200CH',
};

const PRACTICE_LABELS = {
    homeopathy: '🌿 Classical Homeopathy',
    general_practice: '💊 General Practice',
    integrative_dual: '⚖️ Integrative Dual',
};

export default function Edit({ config = {}, kpis = {}, practiceType = 'homeopathy' }) {
    const can = usePermission();
    const canImport = can('prescription_options.create') || can('prescription_options.update');

    const [savedConfig, setSavedConfig] = useState(config);
    const [currentConfig, setCurrentConfig] = useState(config);
    const [showImportModal, setShowImportModal] = useState(false);

    // Refresh state cleanly when Inertia reloads props after CSV/JSON import
    useEffect(() => {
        setSavedConfig(config);
        setCurrentConfig(config);
    }, [config]);

    const hasUnsavedChanges = useMemo(
        () => JSON.stringify(currentConfig) !== JSON.stringify(savedConfig),
        [currentConfig, savedConfig],
    );

    useEffect(() => {
        if (!hasUnsavedChanges) return undefined;

        const handleBeforeUnload = (event) => {
            event.preventDefault();
            event.returnValue = '';
        };
        window.addEventListener('beforeunload', handleBeforeUnload);
        return () => window.removeEventListener('beforeunload', handleBeforeUnload);
    }, [hasUnsavedChanges]);

    // Compute live KPI stats from staged currentConfig
    const stats = useMemo(() => {
        const defaultUnitKey = currentConfig.default_dose_unit ?? kpis.default_dose_unit ?? 'drops';
        const matchedUnit = (currentConfig.dose_units || []).find((u) => u.key === defaultUnitKey);
        const defaultUnitDisplay = matchedUnit
            ? `${matchedUnit.label_en}${matchedUnit.label_bn ? ` (${matchedUnit.label_bn})` : ''}`
            : defaultUnitKey;

        return {
            total_timings: currentConfig.timing_options?.length ?? kpis.total_timings ?? 0,
            total_dose_units: currentConfig.dose_units?.length ?? kpis.total_dose_units ?? 0,
            total_meal_relations: currentConfig.meal_relations?.length ?? kpis.total_meal_relations ?? 0,
            total_instructions: currentConfig.dilution_instructions?.length ?? kpis.total_instructions ?? 0,
            total_duration_presets: currentConfig.duration_presets?.length ?? kpis.total_duration_presets ?? 0,
            default_duration_days: currentConfig.default_duration_days ?? kpis.default_duration_days ?? 7,
            default_duration_mode: (currentConfig.allow_continue_duration !== false && (currentConfig.default_duration_mode ?? kpis.default_duration_mode) === 'continue') ? 'continue' : 'days',
            allow_continue_duration: currentConfig.allow_continue_duration !== undefined ? Boolean(currentConfig.allow_continue_duration) : true,
            continue_label_en: currentConfig.continue_label_en || 'Continue',
            continue_label_bn: currentConfig.continue_label_bn || 'চলবে',
            default_dose_unit: defaultUnitKey,
            default_dose_unit_display: defaultUnitDisplay,
        };
    }, [currentConfig, kpis]);

    // Live WYSIWYG Prescription Simulator State (Practice-Mode Adaptive)
    const [simPreviewMode, setSimPreviewMode] = useState(
        practiceType === 'general_practice' ? 'general_practice' : 'homeopathy',
    );
    const [simMedicine, setSimMedicine] = useState(
        SAMPLE_DRUG_BY_MODE[practiceType] || 'Arnica Montana 200CH',
    );
    const [simDoseQty, setSimDoseQty] = useState(formatDoseQtyValue(currentConfig.default_dose_qty ?? 5, '5'));
    const [simDoseUnit, setSimDoseUnit] = useState(
        practiceType === 'general_practice' && currentConfig.dose_units?.some((u) => u.key === 'tablets')
            ? 'tablets'
            : (currentConfig.default_dose_unit || 'drops'),
    );
    const [simTiming, setSimTiming] = useState(currentConfig.timing_options?.[0]?.key || 'morning');
    const [simMeal, setSimMeal] = useState(currentConfig.meal_relations?.[0]?.key || 'before');
    const [simDilution, setSimDilution] = useState(currentConfig.dilution_instructions?.[0] || '');
    const [simDuration, setSimDuration] = useState(
        currentConfig.allow_continue_duration !== false && currentConfig.default_duration_mode === 'continue'
            ? 'continue'
            : (currentConfig.default_duration_days ?? 7),
    );
    const [simPrivacyOverride, setSimPrivacyOverride] = useState('auto');

    const simIsPharmaMode = practiceType === 'general_practice' || (practiceType === 'integrative_dual' && simPreviewMode === 'general_practice');
    const simIsMasked = !simIsPharmaMode && (
        simPrivacyOverride === 'secret'
        || (simPrivacyOverride === 'auto' && ['per_item_secret', 'always_hide_homeo'].includes(currentConfig.homeo_print_mode || 'per_item_mention'))
    );
    const simFormulaTitles = resolveFormulaDisplayTitle(
        { dose_unit: simDoseUnit, formula_label: '' },
        currentConfig,
        1,
    );
    const activeHomeoPolicy = HOMEO_PRINT_MODES.find((m) => m.key === (currentConfig.homeo_print_mode || 'per_item_mention'));

    // Keep simulator selections valid if options are edited/removed live
    useEffect(() => {
        const unitKeys = (currentConfig.dose_units || []).map((u) => u.key);
        if (unitKeys.length > 0 && !unitKeys.includes(simDoseUnit)) {
            setSimDoseUnit(
                unitKeys.includes(currentConfig.default_dose_unit) ? currentConfig.default_dose_unit : unitKeys[0],
            );
        }
        const timingKeys = (currentConfig.timing_options || []).map((t) => t.key);
        if (timingKeys.length > 0 && !timingKeys.includes(simTiming)) {
            setSimTiming(timingKeys[0]);
        }
        const mealKeys = (currentConfig.meal_relations || []).map((m) => m.key);
        if (mealKeys.length > 0 && !mealKeys.includes(simMeal)) {
            setSimMeal(mealKeys[0]);
        }
        const instructions = currentConfig.dilution_instructions || [];
        if (instructions.length > 0 && !instructions.includes(simDilution)) {
            setSimDilution(instructions[0]);
        }
        if (simDuration === 'continue' && currentConfig.allow_continue_duration === false) {
            setSimDuration(currentConfig.default_duration_days ?? 7);
        }
    }, [currentConfig, simDoseUnit, simTiming, simMeal, simDilution, simDuration]);

    const switchDualSimulatorMode = (nextMode) => {
        setSimPreviewMode(nextMode);
        if (nextMode === 'general_practice') {
            setSimMedicine('Tab. Napa Extra 500mg');
            setSimDoseQty(1);
            if (currentConfig.dose_units?.some((u) => u.key === 'tablets')) {
                setSimDoseUnit('tablets');
            }
            if (currentConfig.meal_relations?.some((m) => m.key === 'after')) {
                setSimMeal('after');
            }
        } else {
            setSimMedicine('Arnica Montana 200CH');
            setSimDoseQty(formatDoseQtyValue(currentConfig.default_dose_qty ?? 5, '5'));
            setSimDoseUnit(currentConfig.default_dose_unit || currentConfig.dose_units?.[0]?.key || 'drops');
            setSimMeal(currentConfig.meal_relations?.[0]?.key || 'before');
        }
    };

    const activeUnitObj = currentConfig.dose_units?.find((u) => u.key === simDoseUnit) || { label_en: 'Drops', label_bn: 'ফোটা' };
    const activeTimingObj = currentConfig.timing_options?.find((t) => t.key === simTiming) || { label_en: 'Morning', label_bn: 'সকাল' };
    const activeMealObj = currentConfig.meal_relations?.find((m) => m.key === simMeal) || { label_en: 'Before meal', label_bn: 'খাবার আগে' };
    const activePracticeLabel = PRACTICE_LABELS[practiceType] || PRACTICE_LABELS.homeopathy;

    return (
        <AuthenticatedLayout>
            <Head title="Prescription Options & Presets" />

            <div className="py-6 pb-24 md:pb-8 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
                <PageHeader
                    stackBelowLg
                    title="Prescription Options &amp; Presets (প্রেসক্রিপশন অপশন ও প্রিসেট)"
                    subtitle="Configure timing intervals, meal relations, dosage units, classical succussion formulas, and duration presets for consultation visits"
                    actions={
                        <div className="flex flex-wrap items-center gap-2 w-full sm:w-auto">
                            <a
                                href={route('admin.prescription_options.export', { format: 'csv' })}
                                target="_blank"
                                rel="noopener noreferrer"
                                className="flex-1 sm:flex-initial min-h-[44px] lg:min-h-[34px] px-3 py-1.5 bg-emerald-700 hover:bg-emerald-800 text-white rounded-lg text-xs font-semibold shadow-2xs transition inline-flex items-center justify-center gap-1.5 whitespace-nowrap"
                            >
                                <span>📥</span> Export CSV
                            </a>
                            <a
                                href={route('admin.prescription_options.export', { format: 'json' })}
                                target="_blank"
                                rel="noopener noreferrer"
                                className="flex-1 sm:flex-initial min-h-[44px] lg:min-h-[34px] px-3 py-1.5 bg-white border border-gray-300 hover:bg-gray-50 text-gray-800 rounded-lg text-xs font-semibold shadow-2xs transition inline-flex items-center justify-center gap-1.5 whitespace-nowrap"
                            >
                                <span>📄</span> Export JSON
                            </a>
                            {canImport && (
                                <button
                                    type="button"
                                    onClick={() => setShowImportModal(true)}
                                    className="flex-1 sm:flex-initial min-h-[44px] lg:min-h-[34px] px-3 py-1.5 bg-teal-50 border border-teal-300 hover:bg-teal-100 text-teal-900 rounded-lg text-xs font-semibold shadow-2xs transition inline-flex items-center justify-center gap-1.5 whitespace-nowrap cursor-pointer"
                                >
                                    <span>⬆️</span> Import
                                </button>
                            )}
                            <Link
                                href={route('admin.visits.index')}
                                className="flex-1 sm:flex-initial min-h-[44px] lg:min-h-[34px] px-3 py-1.5 bg-white border border-gray-300 hover:bg-gray-50 text-gray-800 rounded-lg text-xs font-semibold shadow-2xs transition inline-flex items-center justify-center gap-1.5 whitespace-nowrap"
                            >
                                <span>📋</span> Consultations
                            </Link>
                            <Link
                                href={route('admin.settings.edit')}
                                className="flex-1 sm:flex-initial min-h-[44px] lg:min-h-[34px] px-3 py-1.5 bg-white border border-gray-300 hover:bg-gray-50 text-gray-800 rounded-lg text-xs font-semibold shadow-2xs transition inline-flex items-center justify-center gap-1.5 whitespace-nowrap"
                            >
                                <span>⚙️</span> Clinic Settings
                            </Link>
                        </div>
                    }
                />

                {/* Unsaved Staged Changes Banner */}
                {hasUnsavedChanges && (
                    <div
                        role="status"
                        className="rounded-xl border border-amber-300 bg-amber-50 px-4 py-3 text-xs text-amber-950 flex flex-col sm:flex-row sm:items-center justify-between gap-2 shadow-2xs"
                    >
                        <div className="flex items-center gap-2 font-semibold">
                            <span>⚠️</span>
                            <span>You have unsaved preset changes below. Click &ldquo;Save Configuration&rdquo; to apply them to consultations.</span>
                        </div>
                        <span className="text-[11px] font-medium text-amber-800">Simulator &amp; KPIs preview staged edits live</span>
                    </div>
                )}

                {/* Executive KPI Ribbon (5 Tiles; stacks cleanly at 768px Tablet) */}
                <div className="grid grid-cols-2 lg:grid-cols-5 gap-3">
                    <div className="bg-white p-3.5 rounded-xl border border-gray-200 shadow-2xs flex flex-col justify-between">
                        <div className="text-[11px] font-semibold text-gray-600 uppercase tracking-wider">Timing Options</div>
                        <div className="text-2xl font-bold text-gray-900 mt-1">{stats.total_timings}</div>
                        <div className="text-[11px] text-gray-600 mt-0.5">খাওয়ার সময়সূচি</div>
                    </div>
                    <div className="bg-white p-3.5 rounded-xl border border-teal-200 shadow-2xs flex flex-col justify-between">
                        <div className="text-[11px] font-semibold text-teal-800 uppercase tracking-wider">Dose Units</div>
                        <div className="text-2xl font-bold text-teal-900 mt-1">{stats.total_dose_units}</div>
                        <div className="text-[11px] text-teal-700 mt-0.5">ডোজের পরিমাপক একক</div>
                    </div>
                    <div className="bg-white p-3.5 rounded-xl border border-blue-200 shadow-2xs flex flex-col justify-between">
                        <div className="text-[11px] font-semibold text-blue-800 uppercase tracking-wider">Meal Relations</div>
                        <div className="text-2xl font-bold text-blue-900 mt-1">{stats.total_meal_relations}</div>
                        <div className="text-[11px] text-blue-700 mt-0.5">খাবারের সাথে সম্পর্ক</div>
                    </div>
                    <div className="bg-white p-3.5 rounded-xl border border-purple-200 shadow-2xs flex flex-col justify-between">
                        <div className="text-[11px] font-semibold text-purple-800 uppercase tracking-wider">Dilution Templates</div>
                        <div className="text-2xl font-bold text-purple-900 mt-1">{stats.total_instructions}</div>
                        <div className="text-[11px] text-purple-700 mt-0.5">সেবনবিধি ও ঝাঁকি নিয়ম</div>
                    </div>
                    <div className="bg-white p-3.5 rounded-xl border border-amber-200 shadow-2xs flex flex-col justify-between col-span-2 lg:col-span-1">
                        <div className="text-[11px] font-semibold text-amber-800 uppercase tracking-wider">Baseline Defaults</div>
                        <div className="text-base sm:text-lg font-bold text-amber-950 mt-1 break-words">
                            {stats.default_duration_mode === 'continue'
                                ? `${stats.continue_label_en} (${stats.continue_label_bn})`
                                : `${stats.default_duration_days || 7} Days`}
                            {' '}&bull; {stats.default_dose_unit_display}
                        </div>
                        <div className="text-[11px] text-amber-800 mt-0.5">
                            {practiceType !== 'general_practice' && activeHomeoPolicy
                                ? activeHomeoPolicy.label
                                : 'ডিফল্ট পরামর্শ ও মাত্রা'}
                        </div>
                    </div>
                </div>

                {/* Live WYSIWYG Clinical Prescription Line Simulator */}
                <section
                    aria-labelledby="rx-simulator-heading"
                    className="bg-gradient-to-r from-teal-50/70 via-white to-blue-50/50 rounded-xl border border-teal-200 p-4 shadow-2xs space-y-3"
                >
                    <div className="flex flex-col lg:flex-row lg:items-center justify-between gap-2 border-b border-teal-100 pb-2.5">
                        <div className="flex items-start sm:items-center gap-2">
                            <span className="text-lg">🔬</span>
                            <div>
                                <h2 id="rx-simulator-heading" className="text-xs font-bold text-teal-900 uppercase tracking-wider">
                                    Live Clinical Prescription Simulator (ব্যবস্থাপত্র লাইন সিমুলেটর)
                                </h2>
                                <p className="text-xs text-teal-800">
                                    Simulate how configured timings, dose units, and dilution phrases assemble into real clinical prescriptions.
                                </p>
                            </div>
                        </div>
                        <div className="flex flex-wrap items-center gap-2">
                            <span className="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-semibold bg-white text-gray-800 border border-gray-200">
                                {activePracticeLabel}
                            </span>
                            {practiceType === 'integrative_dual' && (
                                <div className="inline-flex rounded-lg border border-teal-200 bg-white p-0.5 text-[11px] font-semibold">
                                    <button
                                        type="button"
                                        onClick={() => switchDualSimulatorMode('homeopathy')}
                                        className={`px-2 py-1 rounded-md transition cursor-pointer ${
                                            simPreviewMode === 'homeopathy'
                                                ? 'bg-teal-700 text-white'
                                                : 'text-gray-700 hover:bg-gray-100'
                                        }`}
                                    >
                                        🌿 Remedy
                                    </button>
                                    <button
                                        type="button"
                                        onClick={() => switchDualSimulatorMode('general_practice')}
                                        className={`px-2 py-1 rounded-md transition cursor-pointer ${
                                            simPreviewMode === 'general_practice'
                                                ? 'bg-teal-700 text-white'
                                                : 'text-gray-700 hover:bg-gray-100'
                                        }`}
                                    >
                                        💊 Medicine
                                    </button>
                                </div>
                            )}
                            <span className="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-teal-100 text-teal-900 border border-teal-200">
                                WYSIWYG Preview
                            </span>
                        </div>
                    </div>

                    {/* Interactive Controls Row (1-col below lg so 768px Tablet with 256px sidebar never crushes selects) */}
                    <div className="grid grid-cols-1 lg:grid-cols-6 gap-2.5 text-xs">
                        <div className="lg:col-span-2">
                            <label htmlFor="sim-medicine" className="block text-[11px] font-bold text-gray-700 mb-1">
                                Test Remedy / Drug
                            </label>
                            <input
                                id="sim-medicine"
                                name="sim_medicine"
                                type="text"
                                value={simMedicine}
                                onChange={(e) => setSimMedicine(e.target.value)}
                                className="w-full text-xs rounded-md border-gray-300 py-1.5 px-2.5 bg-white"
                                placeholder="Medicine name..."
                            />
                        </div>
                        <div>
                            <label htmlFor="sim-dose-qty" className="block text-[11px] font-bold text-gray-700 mb-1">
                                Dose Qty
                            </label>
                            <RxDoseQuantityControl
                                id="sim-dose-qty"
                                name="sim_dose_qty"
                                ariaLabel="Simulator Dose Qty"
                                value={simDoseQty}
                                onChange={(val) => setSimDoseQty(val)}
                                showUnitSelect={false}
                                fullWidth={true}
                                defaultStepFallback={simPreviewMode === 'general_practice' ? 1 : Number(currentConfig.default_dose_qty) || 5}
                                placeholder="5"
                            />
                        </div>
                        <div>
                            <label htmlFor="sim-dose-unit" className="block text-[11px] font-bold text-gray-700 mb-1">
                                Unit
                            </label>
                            <select
                                id="sim-dose-unit"
                                name="sim_dose_unit"
                                value={simDoseUnit}
                                onChange={(e) => setSimDoseUnit(e.target.value)}
                                className="w-full text-xs rounded-md border-gray-300 py-1.5 pl-2.5 pr-8 bg-white"
                            >
                                {(currentConfig.dose_units || []).map((u) => (
                                    <option key={u.key} value={u.key}>
                                        {u.label_en} ({u.label_bn || u.key})
                                    </option>
                                ))}
                            </select>
                        </div>
                        <div>
                            <label htmlFor="sim-timing" className="block text-[11px] font-bold text-gray-700 mb-1">
                                Timing
                            </label>
                            <select
                                id="sim-timing"
                                name="sim_timing"
                                value={simTiming}
                                onChange={(e) => setSimTiming(e.target.value)}
                                className="w-full text-xs rounded-md border-gray-300 py-1.5 pl-2.5 pr-8 bg-white"
                            >
                                {(currentConfig.timing_options || []).map((t) => (
                                    <option key={t.key} value={t.key}>
                                        {t.label_en} ({t.label_bn || t.key})
                                    </option>
                                ))}
                            </select>
                        </div>
                        <div>
                            <label htmlFor="sim-meal" className="block text-[11px] font-bold text-gray-700 mb-1">
                                Meal Relation
                            </label>
                            <select
                                id="sim-meal"
                                name="sim_meal"
                                value={simMeal}
                                onChange={(e) => setSimMeal(e.target.value)}
                                className="w-full text-xs rounded-md border-gray-300 py-1.5 pl-2.5 pr-8 bg-white"
                            >
                                {(currentConfig.meal_relations || []).map((m) => (
                                    <option key={m.key} value={m.key}>
                                        {m.label_en} ({m.label_bn || m.key})
                                    </option>
                                ))}
                            </select>
                        </div>
                    </div>

                    {/* Dilution Selector & Duration Chips */}
                    <div className="grid grid-cols-1 lg:grid-cols-4 gap-2.5 text-xs">
                        <div className="lg:col-span-2">
                            <label htmlFor="sim-dilution" className="block text-[11px] font-bold text-gray-700 mb-1">
                                Dilution / Succussion Instruction
                            </label>
                            <select
                                id="sim-dilution"
                                name="sim_dilution"
                                value={simDilution}
                                onChange={(e) => setSimDilution(e.target.value)}
                                className="w-full text-xs rounded-md border-gray-300 py-1.5 pl-2.5 pr-8 bg-white"
                            >
                                {(currentConfig.dilution_instructions || []).map((inst, i) => (
                                    <option key={i} value={inst}>
                                        {inst}
                                    </option>
                                ))}
                            </select>
                        </div>
                        <div className="lg:col-span-2">
                            <span className="block text-[11px] font-bold text-gray-700 mb-1">Duration</span>
                            <div className="flex flex-wrap items-center gap-1.5" role="group" aria-label="Simulator duration presets">
                                {(currentConfig.duration_presets || [3, 5, 7, 14, 30]).map((d) => (
                                    <button
                                        key={d}
                                        type="button"
                                        onClick={() => setSimDuration(d)}
                                        className={`min-h-[44px] min-w-[44px] lg:min-h-[30px] lg:min-w-0 px-3 py-1 rounded text-xs font-semibold border transition cursor-pointer ${
                                            simDuration === d
                                                ? 'bg-teal-700 text-white border-teal-700'
                                                : 'bg-white text-gray-800 border-gray-300 hover:bg-gray-50'
                                        }`}
                                    >
                                        {d}d
                                    </button>
                                ))}
                                {currentConfig.allow_continue_duration !== false && (
                                    <button
                                        type="button"
                                        onClick={() => setSimDuration('continue')}
                                        className={`min-h-[44px] lg:min-h-[30px] px-3 py-1 rounded text-xs font-semibold border transition cursor-pointer ${
                                            simDuration === 'continue'
                                                ? 'bg-teal-700 text-white border-teal-700'
                                                : 'bg-teal-50/70 text-teal-900 border-teal-300 hover:bg-teal-100'
                                        }`}
                                    >
                                        ♾️ {currentConfig.continue_label_en || 'Continue'} ({currentConfig.continue_label_bn || 'চলবে'})
                                    </button>
                                )}
                            </div>
                        </div>
                    </div>

                    {/* Rendered Prescription Lines Box */}
                    <div className="bg-white rounded-lg border border-teal-200 p-3 shadow-2xs space-y-2">
                        <div className="text-[11px] font-bold text-teal-900 uppercase tracking-wider flex flex-wrap items-center justify-between gap-2">
                            <span>📄 Rendered Prescription Line Output (ব্যবস্থাপত্রের দৃশ্যমান লাইন):</span>
                            <div className="flex flex-wrap items-center gap-2">
                                {!simIsPharmaMode ? (
                                    <div className="inline-flex flex-wrap rounded-md border border-gray-200 bg-gray-50 p-0.5 normal-case gap-1">
                                        {[
                                            { key: 'auto', label: 'Auto Policy' },
                                            { key: 'mention', label: '👁️ Mention' },
                                            { key: 'secret', label: '🏷️ Chamber Code' },
                                        ].map((opt) => (
                                            <button
                                                key={opt.key}
                                                type="button"
                                                onClick={() => setSimPrivacyOverride(opt.key)}
                                                className={`min-h-[44px] lg:min-h-[28px] px-3 py-1 rounded text-[11px] font-semibold cursor-pointer ${
                                                    simPrivacyOverride === opt.key
                                                        ? 'bg-amber-700 text-white'
                                                        : 'text-gray-700 hover:bg-gray-100'
                                                }`}
                                            >
                                                {opt.label}
                                            </button>
                                        ))}
                                    </div>
                                ) : (
                                    <span className="inline-flex items-center px-2 py-0.5 rounded bg-blue-50 text-blue-900 border border-blue-200 text-[11px] font-semibold normal-case">
                                        💊 Allopathy: Always Disclosed
                                    </span>
                                )}
                                <span className="text-[11px] font-normal text-gray-600">Printed on Patient Rx &amp; PDF</span>
                            </div>
                        </div>

                        {/* Bengali Line */}
                        <div className="bg-emerald-50/70 p-2.5 rounded border border-emerald-200 font-bengali text-sm text-emerald-950 flex items-start gap-2">
                            <span className="font-bold text-emerald-800 select-none">১নং</span>
                            <div className="flex-1 font-medium leading-relaxed break-words">
                                {!(simIsMasked && simFormulaTitles.titleOmitted) && (
                                    <>
                                        <span className="font-bold text-emerald-950">
                                            {simIsMasked
                                                ? `${simFormulaTitles.displayNameBn || simFormulaTitles.displayName}${currentConfig.hide_secret_formula_potency === false ? ' (200CH)' : ''}`
                                                : simMedicine}
                                        </span>
                                        {' — '}
                                    </>
                                )}
                                <span className={simIsMasked && simFormulaTitles.titleOmitted ? 'font-bold text-emerald-950' : ''}>
                                    {formatDoseQtyValue(simDoseQty, '1')} {activeUnitObj.label_bn || activeUnitObj.label_en}
                                </span>
                                {', '}
                                <span className="text-teal-900 font-semibold">{activeTimingObj.label_bn || activeTimingObj.label_en}</span>
                                {' '}
                                <span>{activeMealObj.label_bn || activeMealObj.label_en}</span>
                                {simDilution && (
                                    <>
                                        {', '}
                                        <span className="text-gray-900">{simDilution}</span>
                                    </>
                                )}
                                {' '}
                                <span className="text-emerald-900 font-semibold">
                                    ({simDuration === 'continue'
                                        ? (currentConfig.continue_label_bn || currentConfig.continue_label_en || 'চলবে')
                                        : `${simDuration} দিন`})
                                </span>
                            </div>
                        </div>

                        {/* English Line */}
                        <div className="bg-gray-50 p-2.5 rounded border border-gray-200 font-mono text-xs text-gray-900 flex items-start gap-2">
                            <span className="font-bold text-teal-800 select-none">Rx 1:</span>
                            <div className="flex-1 break-words">
                                {!(simIsMasked && simFormulaTitles.titleOmitted) && (
                                    <>
                                        <span className="font-bold text-gray-900">
                                            {simIsMasked
                                                ? `${simFormulaTitles.displayName}${currentConfig.hide_secret_formula_potency === false ? ' (200CH)' : ''}`
                                                : simMedicine}
                                        </span>
                                        {' — '}
                                    </>
                                )}
                                <span className={simIsMasked && simFormulaTitles.titleOmitted ? 'font-bold text-gray-900' : ''}>
                                    {formatDoseQtyValue(simDoseQty, '1')} {activeUnitObj.label_en}
                                </span>
                                {', '}
                                <span>{activeTimingObj.label_en}</span>
                                {' '}
                                <span>{activeMealObj.label_en}</span>
                                {simDilution && (
                                    <>
                                        {', '}
                                        <span>{simDilution}</span>
                                    </>
                                )}
                                {' '}
                                <span className="font-bold text-teal-900">
                                    ({simDuration === 'continue'
                                        ? (currentConfig.continue_label_en || 'Continue')
                                        : `${simDuration} Days`})
                                </span>
                            </div>
                        </div>
                    </div>
                </section>

                {/* Configuration Workstation Card */}
                <section aria-labelledby="rx-config-heading" className="bg-white rounded-xl shadow-xs border border-gray-200 p-4 sm:p-6">
                    <PrescriptionConfigModal
                        inline={true}
                        practiceType={practiceType}
                        initialConfig={savedConfig}
                        hasUnsavedChanges={hasUnsavedChanges}
                        onConfigChange={(draft) => setCurrentConfig(draft)}
                        onConfigSaved={(updated) => {
                            setSavedConfig(updated);
                            setCurrentConfig(updated);
                        }}
                    />
                </section>
            </div>

            {canImport && (
                <CatalogImportModal
                    show={showImportModal}
                    onClose={() => setShowImportModal(false)}
                    title="Import Prescription Options & Presets"
                    subtitle="Upload a CSV or JSON preset file (accepts exported SL or template CSV and exported JSON)"
                    templateRoute={route('admin.prescription_options.import_template')}
                    templateHelpText="Download the sample CSV template (Category, Key, Label En, Label Bn) or upload a JSON exported from Prescription Options."
                    importRoute={route('admin.prescription_options.import')}
                    matchKeyLabel="Category & Key"
                    importLabel="Import Presets"
                    allowAppend={false}
                />
            )}
        </AuthenticatedLayout>
    );
}
