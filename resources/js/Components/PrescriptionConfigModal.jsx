import Modal from '@/Components/Modal';
import ConfirmDialog from '@/Components/ConfirmDialog';
import PrimaryButton from '@/Components/PrimaryButton';
import RxDoseQuantityControl from '@/Components/RxDoseQuantityControl';
import SecondaryButton from '@/Components/SecondaryButton';
import usePermission from '@/Components/usePermission';
import {
    HOMEO_PRINT_MODES,
    SECRET_DISPLAY_STYLES,
    normalizeLegacyDisclosureLabelBn,
    normalizeLegacyDisclosureLabelEn,
} from '@/Utils/prescriptionDisclosure';
import { Link } from '@inertiajs/react';
import { useState, useEffect, useMemo } from 'react';
import axios from 'axios';

export default function PrescriptionConfigModal({
    isOpen = false,
    onClose = () => {},
    initialConfig = {},
    onConfigSaved = () => {},
    onConfigChange = () => {},
    hasUnsavedChanges = false,
    inline = false,
    practiceType = 'homeopathy',
}) {
    const can = usePermission();
    const canCreate = can('prescription_options.create');
    const canUpdate = can('prescription_options.update');
    const canDelete = can('prescription_options.delete');
    const canSave = canCreate || canUpdate || canDelete;
    const canRenameKey = canCreate && canDelete;
    const canEditClinicSettings = can('clinic_settings.view') || can('clinic_settings.update');

    const defaultConfig = {
        timing_options: [
            { key: 'morning', label_en: 'Morning', label_bn: 'সকাল' },
            { key: 'noon', label_en: 'Noon', label_bn: 'দুপুর' },
            { key: 'afternoon', label_en: 'Afternoon', label_bn: 'বিকাল' },
            { key: 'night', label_en: 'Night', label_bn: 'রাত' },
            { key: 'bedtime', label_en: 'Bedtime', label_bn: 'ঘুমানোর পূর্বে' },
            { key: 'as_needed', label_en: 'As needed (SOS)', label_bn: 'প্রয়োজনমতো (SOS)' },
        ],
        dose_units: [
            { key: 'drops', label_en: 'Drops', label_bn: 'ফোটা' },
            { key: 'pills', label_en: 'Pills', label_bn: 'বটিকা' },
            { key: 'tablets', label_en: 'Tablets', label_bn: 'ট্যাবলেট' },
            { key: 'capsules', label_en: 'Capsules', label_bn: 'ক্যাপসুল' },
            { key: 'powder', label_en: 'Powder', label_bn: 'পুরিয়া' },
            { key: 'spoon', label_en: 'Spoon / Tsp', label_bn: 'চামচ' },
            { key: 'ml', label_en: 'ml', label_bn: 'মিলি' },
            { key: 'globules', label_en: 'Globules', label_bn: 'গ্লোবিউলস' },
            { key: 'sachets', label_en: 'Sachets', label_bn: 'স্যাচেট' },
            { key: 'puffs', label_en: 'Puffs (Inhaler)', label_bn: 'পাফ (ইনহেলার)' },
        ],
        meal_relations: [
            { key: 'before', label_en: 'Before meal', label_bn: 'খাবার আগে (Before)' },
            { key: 'after', label_en: 'After meal', label_bn: 'খাবার পরে (After)' },
            { key: 'with', label_en: 'With meal', label_bn: 'খাবারের সাথে' },
            { key: 'empty_stomach', label_en: 'Empty stomach', label_bn: 'খালি পেটে' },
            { key: '30_min_before', label_en: '30 min before meal', label_bn: 'খাবারের ৩০ মিনিট পূর্বে' },
            { key: '1_hr_after', label_en: '1 hour after meal', label_bn: 'খাবারের ১ ঘন্টা পরে' },
        ],
        dilution_instructions: [
            '১০ ঝাঁকিসহ আধা কাপ পানির সাথে খাবেন (with half a cup of water, 10 succussions)',
            'খাবার আগে শিশি ১০ বার ঝাঁকিয়ে নিবেন (shake bottle 10 times before taking)',
            'with half a cup of water (আধা কাপ পানির সাথে মিশিয়ে)',
            'directly on tongue (জিহ্বায় সরাসরি ৩-৫ ফোটা)',
            'chew or dissolve in mouth (চুষে খাবেন / বটিকা)',
            'with lukewarm water (কুসুম গরম পানির সাথে)',
            'empty stomach in the morning (সকালে বাসি/খালি পেটে)',
            'চিনির বড়িতে করে সেব্য (on medicated cane sugar globules)',
        ],
        duration_presets: [3, 5, 7, 10, 14, 15, 21, 30],
        default_duration_days: 7,
        default_duration_mode: 'days',
        allow_continue_duration: true,
        continue_label_en: 'Continue',
        continue_label_bn: 'চলবে',
        default_dose_qty: 5,
        default_dose_unit: 'drops',
        homeo_print_mode: 'per_item_mention',
        secret_display_style: 'smart_form',
        secret_formula_label_en: 'Homoeo Rx',
        secret_formula_label_bn: '',
        hide_secret_formula_potency: true,
        amendment_reason_min_length: 10,
        amendment_reason_max_length: 2000,
        dilution_instruction_aliases: {},
    };

    const normalizeIncomingConfig = (incoming) => {
        const allowContinue = incoming?.allow_continue_duration !== undefined
            ? Boolean(incoming.allow_continue_duration)
            : defaultConfig.allow_continue_duration;

        return {
            timing_options: incoming?.timing_options || defaultConfig.timing_options,
            dose_units: incoming?.dose_units || defaultConfig.dose_units,
            meal_relations: incoming?.meal_relations || defaultConfig.meal_relations,
            dilution_instructions: incoming?.dilution_instructions || defaultConfig.dilution_instructions,
            duration_presets: incoming?.duration_presets || defaultConfig.duration_presets,
            default_duration_days: incoming?.default_duration_days ?? defaultConfig.default_duration_days,
            default_duration_mode: allowContinue && incoming?.default_duration_mode === 'continue' ? 'continue' : 'days',
            allow_continue_duration: allowContinue,
            continue_label_en: incoming?.continue_label_en || defaultConfig.continue_label_en,
            continue_label_bn: incoming?.continue_label_bn ?? defaultConfig.continue_label_bn,
            default_dose_qty: incoming?.default_dose_qty ?? defaultConfig.default_dose_qty,
            default_dose_unit: incoming?.default_dose_unit || defaultConfig.default_dose_unit,
            homeo_print_mode: HOMEO_PRINT_MODES.some((m) => m.key === incoming?.homeo_print_mode)
                ? incoming.homeo_print_mode
                : defaultConfig.homeo_print_mode,
            secret_display_style: SECRET_DISPLAY_STYLES.some((s) => s.key === incoming?.secret_display_style)
                ? incoming.secret_display_style
                : defaultConfig.secret_display_style,
            secret_formula_label_en: normalizeLegacyDisclosureLabelEn(incoming?.secret_formula_label_en),
            secret_formula_label_bn: normalizeLegacyDisclosureLabelBn(incoming?.secret_formula_label_bn),
            hide_secret_formula_potency: incoming?.hide_secret_formula_potency !== undefined
                ? Boolean(incoming.hide_secret_formula_potency)
                : defaultConfig.hide_secret_formula_potency,
            amendment_reason_min_length: incoming?.amendment_reason_min_length !== undefined && incoming?.amendment_reason_min_length !== null
                ? Number(incoming.amendment_reason_min_length)
                : defaultConfig.amendment_reason_min_length,
            amendment_reason_max_length: incoming?.amendment_reason_max_length !== undefined && incoming?.amendment_reason_max_length !== null
                ? Number(incoming.amendment_reason_max_length)
                : defaultConfig.amendment_reason_max_length,
            dilution_instruction_aliases: incoming?.dilution_instruction_aliases && typeof incoming.dilution_instruction_aliases === 'object'
                ? incoming.dilution_instruction_aliases
                : {},
        };
    };

    const [config, setConfig] = useState(() => normalizeIncomingConfig(initialConfig));

    useEffect(() => {
        if (initialConfig && Object.keys(initialConfig).length > 0) {
            setConfig(normalizeIncomingConfig(initialConfig));
        }
    }, [initialConfig, isOpen]);

    const updateConfigState = (updater) => {
        setConfig((prev) => {
            const next = typeof updater === 'function' ? updater(prev) : updater;
            onConfigChange(next);
            return next;
        });
    };

    const [activeTab, setActiveTab] = useState('timing'); // 'timing' | 'dose' | 'instructions' | 'duration'
    const [saving, setSaving] = useState(false);
    const [savedNotice, setSavedNotice] = useState(false);
    const [errorMsg, setErrorMsg] = useState('');
    const [pendingDelete, setPendingDelete] = useState(null);

    // ── Search Filter Across All Tabs ─────────────────────────────────────────
    const [presetSearch, setPresetSearch] = useState('');
    const query = presetSearch.toLowerCase().trim();

    const clearAllEdits = () => {
        setEditingTimingIndex(null);
        setEditingMealRelationIndex(null);
        setEditingDoseUnitIndex(null);
        setEditingInstructionIndex(null);
        setEditingDurationIndex(null);
        setErrorMsg('');
    };

    // Filtered lists
    const filteredTimings = useMemo(() => {
        if (!query) return config.timing_options;
        return config.timing_options.filter((t) =>
            t.key.toLowerCase().includes(query) ||
            t.label_en.toLowerCase().includes(query) ||
            (t.label_bn && t.label_bn.toLowerCase().includes(query))
        );
    }, [config.timing_options, query]);

    const filteredMealRelations = useMemo(() => {
        if (!query) return config.meal_relations || [];
        return (config.meal_relations || []).filter((m) =>
            m.key.toLowerCase().includes(query) ||
            m.label_en.toLowerCase().includes(query) ||
            (m.label_bn && m.label_bn.toLowerCase().includes(query))
        );
    }, [config.meal_relations, query]);

    const filteredDoseUnits = useMemo(() => {
        if (!query) return config.dose_units;
        return config.dose_units.filter((u) =>
            u.key.toLowerCase().includes(query) ||
            u.label_en.toLowerCase().includes(query) ||
            (u.label_bn && u.label_bn.toLowerCase().includes(query))
        );
    }, [config.dose_units, query]);

    const filteredInstructions = useMemo(() => {
        if (!query) return config.dilution_instructions;
        return config.dilution_instructions.filter((inst) =>
            inst.toLowerCase().includes(query)
        );
    }, [config.dilution_instructions, query]);

    const filteredDurations = useMemo(() => {
        if (!query) return config.duration_presets;
        return config.duration_presets.filter((d) =>
            String(d).includes(query)
        );
    }, [config.duration_presets, query]);

    // ── 1-Click Fast-Track Clinical Preset Packs ──────────────────────────────
    const applyHomeopathyPack = () => {
        if (!canCreate && !canUpdate) return;
        const homeoTimings = [
            { key: 'morning', label_en: 'Morning', label_bn: 'সকাল' },
            { key: 'noon', label_en: 'Noon', label_bn: 'দুপুর' },
            { key: 'afternoon', label_en: 'Afternoon', label_bn: 'বিকাল' },
            { key: 'night', label_en: 'Night', label_bn: 'রাত' },
            { key: 'bedtime', label_en: 'Bedtime', label_bn: 'ঘুমানোর পূর্বে' },
            { key: 'as_needed', label_en: 'As needed (SOS)', label_bn: 'প্রয়োজনমতো' },
        ];
        const homeoUnits = [
            { key: 'drops', label_en: 'Drops', label_bn: 'ফোটা' },
            { key: 'pills', label_en: 'Pills', label_bn: 'বটিকা' },
            { key: 'globules', label_en: 'Globules', label_bn: 'গ্লোবিউলস' },
            { key: 'powder', label_en: 'Powder', label_bn: 'পুরিয়া' },
            { key: 'spoon', label_en: 'Spoon', label_bn: 'চামচ' },
            { key: 'ml', label_en: 'ml', label_bn: 'মিলি' },
            { key: 'tablets', label_en: 'Trituration Tablets', label_bn: 'ট্যাবলেট' },
        ];
        const homeoMeals = [
            { key: 'before', label_en: 'Before meal', label_bn: 'খাবার আগে' },
            { key: 'after', label_en: 'After meal', label_bn: 'খাবার পরে' },
            { key: 'empty_stomach', label_en: 'Empty stomach', label_bn: 'খালি পেটে' },
            { key: '30_min_before', label_en: '30 min before meal', label_bn: 'খাবারের ৩০ মিনিট পূর্বে' },
        ];
        const homeoInstructions = [
            '১০ ঝাঁকিসহ আধা কাপ পানির সাথে খাবেন (with half a cup of water, 10 succussions)',
            'খাবার আগে শিশি ১০ বার ঝাঁকিয়ে নিবেন (shake bottle 10 times before taking)',
            'with half a cup of water (আধা কাপ পানির সাথে মিশিয়ে)',
            'directly on tongue (জিহ্বায় সরাসরি ৩-৫ ফোটা)',
            'chew or dissolve in mouth (চুষে খাবেন / বটিকা)',
            'with lukewarm water (কুসুম গরম পানির সাথে)',
            'empty stomach in the morning (সকালে বাসি/খালি পেটে)',
            'চিনির বড়িতে করে সেব্য (on medicated cane sugar globules)',
        ];

        updateConfigState((prev) => {
            const mergedTimings = [...prev.timing_options];
            homeoTimings.forEach((ht) => {
                if (!mergedTimings.some((t) => t.key === ht.key)) mergedTimings.push(ht);
            });
            const mergedUnits = [...prev.dose_units];
            homeoUnits.forEach((hu) => {
                if (!mergedUnits.some((u) => u.key === hu.key)) mergedUnits.push(hu);
            });
            const mergedMeals = [...prev.meal_relations];
            homeoMeals.forEach((hm) => {
                if (!mergedMeals.some((m) => m.key === hm.key)) mergedMeals.push(hm);
            });
            const mergedInstructions = Array.from(new Set([...prev.dilution_instructions, ...homeoInstructions]));

            return {
                ...prev,
                timing_options: mergedTimings,
                dose_units: mergedUnits,
                meal_relations: mergedMeals,
                dilution_instructions: mergedInstructions,
                default_dose_unit: 'drops',
            };
        });
        setPresetSearch('');
        setErrorMsg('');
    };

    const applyAllopathyPack = () => {
        if (!canCreate && !canUpdate) return;
        const allopathUnits = [
            { key: 'tablets', label_en: 'Tablets', label_bn: 'ট্যাবলেট' },
            { key: 'capsules', label_en: 'Capsules', label_bn: 'ক্যাপসুল' },
            { key: 'syrup', label_en: 'Syrup / Tsp', label_bn: 'সিরাপ (চামচ)' },
            { key: 'sachets', label_en: 'Sachets', label_bn: 'স্যাচেট' },
            { key: 'puffs', label_en: 'Puffs (Inhaler)', label_bn: 'পাফ' },
            { key: 'drops', label_en: 'Eye/Ear Drops', label_bn: 'ড্রপ্স' },
            { key: 'cream', label_en: 'Ointment / Cream', label_bn: 'মলম / ক্রিম' },
        ];
        const allopathMeals = [
            { key: 'after', label_en: 'After meal', label_bn: 'ভরা পেটে (খাবার পরে)' },
            { key: 'before', label_en: 'Before meal', label_bn: 'খালি পেটে (খাবার আগে)' },
            { key: 'with', label_en: 'With meal', label_bn: 'খাবারের সাথে' },
            { key: 'bedtime', label_en: 'Bedtime', label_bn: 'রাতে শোয়ার সময়' },
            { key: '30_min_before', label_en: '30 min before meal', label_bn: 'খাবারের ৩০ মিনিট পূর্বে' },
        ];

        updateConfigState((prev) => {
            const mergedUnits = [...prev.dose_units];
            allopathUnits.forEach((au) => {
                if (!mergedUnits.some((u) => u.key === au.key)) mergedUnits.push(au);
            });
            const mergedMeals = [...prev.meal_relations];
            allopathMeals.forEach((am) => {
                if (!mergedMeals.some((m) => m.key === am.key)) mergedMeals.push(am);
            });
            return {
                ...prev,
                dose_units: mergedUnits,
                meal_relations: mergedMeals,
            };
        });
        setPresetSearch('');
        setErrorMsg('');
    };

    const resetToDefaults = () => {
        if (!canCreate && !canUpdate) return;
        updateConfigState({ ...defaultConfig });
        setPresetSearch('');
        setErrorMsg('');
    };

    const discardStagedChanges = () => {
        updateConfigState(normalizeIncomingConfig(initialConfig));
        clearAllEdits();
    };

    // ── 1. Timing Options State & Handlers ─────────────────────────────────────
    const [newTiming, setNewTiming] = useState({ key: '', label_en: '', label_bn: '' });
    const [editingTimingIndex, setEditingTimingIndex] = useState(null);
    const [editingTimingData, setEditingTimingData] = useState({ key: '', label_en: '', label_bn: '' });

    const addTiming = (e) => {
        if (!canCreate) return;
        if (e && e.preventDefault) e.preventDefault();
        if (!newTiming.key.trim() || !newTiming.label_en.trim()) {
            setErrorMsg('Timing Key and English Label are required.');
            return;
        }
        const normalizedKey = newTiming.key.toLowerCase().trim().replace(/\s+/g, '_');
        if (config.timing_options.some((t) => t.key === normalizedKey)) {
            setErrorMsg(`Timing key "${normalizedKey}" already exists.`);
            return;
        }
        updateConfigState((prev) => ({
            ...prev,
            timing_options: [
                ...prev.timing_options,
                { key: normalizedKey, label_en: newTiming.label_en.trim(), label_bn: newTiming.label_bn.trim() },
            ],
        }));
        setNewTiming({ key: '', label_en: '', label_bn: '' });
        setErrorMsg('');
    };

    const removeTiming = (keyToRemove) => {
        if (!canDelete) return;
        if (config.timing_options.length <= 1) {
            setErrorMsg('At least one timing option must remain.');
            return;
        }
        updateConfigState((prev) => ({
            ...prev,
            timing_options: prev.timing_options.filter((t) => t.key !== keyToRemove),
        }));
        if (editingTimingIndex !== null) clearAllEdits();
    };

    const startEditingTiming = (index) => {
        if (!canUpdate) return;
        clearAllEdits();
        setEditingTimingIndex(index);
        setEditingTimingData({ ...config.timing_options[index] });
    };

    const saveEditingTiming = () => {
        if (!canUpdate) return;
        if (editingTimingIndex === null) return;
        const { key, label_en, label_bn } = editingTimingData;
        if (!key || !label_en) {
            setErrorMsg('Key and English label are required.');
            return;
        }
        const normalizedKey = canRenameKey
            ? key.toLowerCase().trim().replace(/\s+/g, '_')
            : config.timing_options[editingTimingIndex]?.key;
        const existingIndex = config.timing_options.findIndex((t) => t.key === normalizedKey);
        if (existingIndex !== -1 && existingIndex !== editingTimingIndex) {
            setErrorMsg(`Timing key "${normalizedKey}" already exists.`);
            return;
        }
        const updated = [...config.timing_options];
        updated[editingTimingIndex] = {
            key: normalizedKey,
            label_en: label_en.trim(),
            label_bn: (label_bn || '').trim(),
        };
        updateConfigState((prev) => ({ ...prev, timing_options: updated }));
        setEditingTimingIndex(null);
        setErrorMsg('');
    };

    const cancelEditingTiming = () => {
        setEditingTimingIndex(null);
        setErrorMsg('');
    };

    // ── 2A. Meal Relations State & Handlers ────────────────────────────────────
    const [newMealRelation, setNewMealRelation] = useState({ key: '', label_en: '', label_bn: '' });
    const [editingMealRelationIndex, setEditingMealRelationIndex] = useState(null);
    const [editingMealRelationData, setEditingMealRelationData] = useState({ key: '', label_en: '', label_bn: '' });

    const addMealRelation = (e) => {
        if (!canCreate) return;
        if (e && e.preventDefault) e.preventDefault();
        if (!newMealRelation.key.trim() || !newMealRelation.label_en.trim()) {
            setErrorMsg('Meal relation Key and English Label are required.');
            return;
        }
        const normalizedKey = newMealRelation.key.toLowerCase().trim().replace(/\s+/g, '_');
        if ((config.meal_relations || []).some((m) => m.key === normalizedKey)) {
            setErrorMsg(`Meal relation key "${normalizedKey}" already exists.`);
            return;
        }
        updateConfigState((prev) => ({
            ...prev,
            meal_relations: [
                ...(prev.meal_relations || []),
                { key: normalizedKey, label_en: newMealRelation.label_en.trim(), label_bn: newMealRelation.label_bn.trim() },
            ],
        }));
        setNewMealRelation({ key: '', label_en: '', label_bn: '' });
        setErrorMsg('');
    };

    const removeMealRelation = (keyToRemove) => {
        if (!canDelete) return;
        if ((config.meal_relations || []).length <= 1) {
            setErrorMsg('At least one meal relation must remain.');
            return;
        }
        updateConfigState((prev) => ({
            ...prev,
            meal_relations: prev.meal_relations.filter((m) => m.key !== keyToRemove),
        }));
        if (editingMealRelationIndex !== null) clearAllEdits();
    };

    const startEditingMealRelation = (index) => {
        if (!canUpdate) return;
        clearAllEdits();
        setEditingMealRelationIndex(index);
        setEditingMealRelationData({ ...config.meal_relations[index] });
    };

    const saveEditingMealRelation = () => {
        if (!canUpdate) return;
        if (editingMealRelationIndex === null) return;
        const { key, label_en, label_bn } = editingMealRelationData;
        if (!key || !label_en) {
            setErrorMsg('Key and English label are required.');
            return;
        }
        const normalizedKey = canRenameKey
            ? key.toLowerCase().trim().replace(/\s+/g, '_')
            : config.meal_relations[editingMealRelationIndex]?.key;
        const existingIndex = (config.meal_relations || []).findIndex((m) => m.key === normalizedKey);
        if (existingIndex !== -1 && existingIndex !== editingMealRelationIndex) {
            setErrorMsg(`Meal relation key "${normalizedKey}" already exists.`);
            return;
        }
        const updated = [...(config.meal_relations || [])];
        updated[editingMealRelationIndex] = {
            key: normalizedKey,
            label_en: label_en.trim(),
            label_bn: (label_bn || '').trim(),
        };
        updateConfigState((prev) => ({ ...prev, meal_relations: updated }));
        setEditingMealRelationIndex(null);
        setErrorMsg('');
    };

    const cancelEditingMealRelation = () => {
        setEditingMealRelationIndex(null);
        setErrorMsg('');
    };

    // ── 2B. Dose Units State & Handlers ───────────────────────────────────────
    const [newDoseUnit, setNewDoseUnit] = useState({ key: '', label_en: '', label_bn: '' });
    const [editingDoseUnitIndex, setEditingDoseUnitIndex] = useState(null);
    const [editingDoseUnitData, setEditingDoseUnitData] = useState({ key: '', label_en: '', label_bn: '' });

    const addDoseUnit = (e) => {
        if (!canCreate) return;
        if (e && e.preventDefault) e.preventDefault();
        if (!newDoseUnit.key.trim() || !newDoseUnit.label_en.trim()) {
            setErrorMsg('Dose unit Key and English Label are required.');
            return;
        }
        const normalizedKey = newDoseUnit.key.toLowerCase().trim().replace(/\s+/g, '_');
        if (config.dose_units.some((u) => u.key === normalizedKey)) {
            setErrorMsg(`Dose unit key "${normalizedKey}" already exists.`);
            return;
        }
        updateConfigState((prev) => ({
            ...prev,
            dose_units: [
                ...prev.dose_units,
                { key: normalizedKey, label_en: newDoseUnit.label_en.trim(), label_bn: newDoseUnit.label_bn.trim() },
            ],
        }));
        setNewDoseUnit({ key: '', label_en: '', label_bn: '' });
        setErrorMsg('');
    };

    const removeDoseUnit = (keyToRemove) => {
        if (!canDelete) return;
        if (config.dose_units.length <= 1) {
            setErrorMsg('At least one dose unit must remain.');
            return;
        }
        if (keyToRemove === config.default_dose_unit) {
            setErrorMsg(`Cannot remove "${keyToRemove}" because it is currently selected as the Default Dose Unit. Change the default under Tab 4 first.`);
            return;
        }
        updateConfigState((prev) => ({
            ...prev,
            dose_units: prev.dose_units.filter((u) => u.key !== keyToRemove),
        }));
        if (editingDoseUnitIndex !== null) clearAllEdits();
    };

    const startEditingDoseUnit = (index) => {
        if (!canUpdate) return;
        clearAllEdits();
        setEditingDoseUnitIndex(index);
        setEditingDoseUnitData({ ...config.dose_units[index] });
    };

    const saveEditingDoseUnit = () => {
        if (!canUpdate) return;
        if (editingDoseUnitIndex === null) return;
        const { key, label_en, label_bn } = editingDoseUnitData;
        if (!key || !label_en) {
            setErrorMsg('Key and English label are required.');
            return;
        }
        const normalizedKey = canRenameKey
            ? key.toLowerCase().trim().replace(/\s+/g, '_')
            : config.dose_units[editingDoseUnitIndex]?.key;
        const existingIndex = config.dose_units.findIndex((u) => u.key === normalizedKey);
        if (existingIndex !== -1 && existingIndex !== editingDoseUnitIndex) {
            setErrorMsg(`Dose unit key "${normalizedKey}" already exists.`);
            return;
        }
        const oldKey = config.dose_units[editingDoseUnitIndex]?.key;
        const updated = [...config.dose_units];
        updated[editingDoseUnitIndex] = {
            key: normalizedKey,
            label_en: label_en.trim(),
            label_bn: (label_bn || '').trim(),
        };

        let newDefault = config.default_dose_unit;
        if (oldKey === config.default_dose_unit && normalizedKey !== oldKey) {
            newDefault = normalizedKey;
        }

        updateConfigState((prev) => ({
            ...prev,
            dose_units: updated,
            default_dose_unit: newDefault,
        }));
        setEditingDoseUnitIndex(null);
        setErrorMsg('');
    };

    const cancelEditingDoseUnit = () => {
        setEditingDoseUnitIndex(null);
        setErrorMsg('');
    };

    // ── 3. Dilution Instructions State & Handlers ─────────────────────────────
    const [newInstruction, setNewInstruction] = useState('');
    const [editingInstructionIndex, setEditingInstructionIndex] = useState(null);
    const [editingInstructionText, setEditingInstructionText] = useState('');

    const addInstruction = (e) => {
        if (!canCreate) return;
        if (e && e.preventDefault) e.preventDefault();
        if (!newInstruction.trim()) {
            setErrorMsg('Please enter instruction text before adding.');
            return;
        }
        if (config.dilution_instructions.includes(newInstruction.trim())) {
            setErrorMsg('Instruction already exists.');
            return;
        }
        updateConfigState((prev) => ({
            ...prev,
            dilution_instructions: [...prev.dilution_instructions, newInstruction.trim()],
        }));
        setNewInstruction('');
        setErrorMsg('');
    };

    const removeInstruction = (indexToRemove) => {
        if (!canDelete) return;
        updateConfigState((prev) => ({
            ...prev,
            dilution_instructions: prev.dilution_instructions.filter((_, i) => i !== indexToRemove),
        }));
        if (editingInstructionIndex !== null) clearAllEdits();
    };

    const startEditingInstruction = (index) => {
        if (!canUpdate) return;
        clearAllEdits();
        setEditingInstructionIndex(index);
        setEditingInstructionText(config.dilution_instructions[index]);
    };

    const saveEditingInstruction = () => {
        if (!canUpdate) return;
        if (editingInstructionIndex === null) return;
        const nextText = editingInstructionText.trim();
        if (!nextText) {
            setErrorMsg('Instruction text cannot be empty.');
            return;
        }
        const prevText = String(config.dilution_instructions[editingInstructionIndex] ?? '').trim();
        const updated = [...config.dilution_instructions];
        updated[editingInstructionIndex] = nextText;
        updateConfigState((prev) => {
            const nextAliases = { ...(prev.dilution_instruction_aliases || {}) };
            if (prevText && prevText !== nextText) {
                Object.keys(nextAliases).forEach((aliasKey) => {
                    if (nextAliases[aliasKey] === prevText) {
                        nextAliases[aliasKey] = nextText;
                    }
                });
                nextAliases[prevText.toLowerCase()] = nextText;
            }
            return {
                ...prev,
                dilution_instructions: updated,
                dilution_instruction_aliases: nextAliases,
            };
        });
        setEditingInstructionIndex(null);
        setErrorMsg('');
    };

    const cancelEditingInstruction = () => {
        setEditingInstructionIndex(null);
        setErrorMsg('');
    };

    // ── 4. Duration Presets State & Handlers ──────────────────────────────────
    const [newDuration, setNewDuration] = useState('');
    const [editingDurationIndex, setEditingDurationIndex] = useState(null);
    const [editingDurationDays, setEditingDurationDays] = useState('');

    const addDurationPreset = (e) => {
        if (!canCreate) return;
        if (e && e.preventDefault) e.preventDefault();
        const days = parseInt(newDuration, 10);
        if (isNaN(days) || days < 1 || days > 365) {
            setErrorMsg('Enter a duration between 1 and 365 days.');
            return;
        }
        if (config.duration_presets.includes(days)) {
            setErrorMsg(`Duration ${days} days is already in presets.`);
            return;
        }
        const updated = [...config.duration_presets, days].sort((a, b) => a - b);
        updateConfigState((prev) => ({
            ...prev,
            duration_presets: updated,
        }));
        setNewDuration('');
        setErrorMsg('');
    };

    const removeDurationPreset = (daysToRemove) => {
        if (!canDelete) return;
        updateConfigState((prev) => ({
            ...prev,
            duration_presets: prev.duration_presets.filter((d) => d !== daysToRemove),
        }));
        if (editingDurationIndex !== null) clearAllEdits();
    };

    const requestDelete = (type, value, label) => {
        if (!canDelete) return;
        if (type === 'doseUnit' && value === config.default_dose_unit) {
            setErrorMsg(`Cannot delete "${value}" because it is currently selected as the Default Dose Unit in Tab 4. Change default unit first.`);
            return;
        }
        setPendingDelete({ type, value, label });
    };

    const confirmDelete = () => {
        if (!canDelete || !pendingDelete) return;

        const { type, value } = pendingDelete;
        const removeOption = {
            timing: removeTiming,
            mealRelation: removeMealRelation,
            doseUnit: removeDoseUnit,
            instruction: removeInstruction,
            duration: removeDurationPreset,
        }[type];

        removeOption(value);
        setPendingDelete(null);
    };

    const startEditingDuration = (index) => {
        if (!canUpdate) return;
        clearAllEdits();
        setEditingDurationIndex(index);
        setEditingDurationDays(String(config.duration_presets[index]));
    };

    const saveEditingDuration = () => {
        if (!canUpdate) return;
        if (editingDurationIndex === null) return;
        const days = parseInt(editingDurationDays, 10);
        if (isNaN(days) || days < 1 || days > 365) {
            setErrorMsg('Please enter a valid number of days between 1 and 365.');
            return;
        }
        const existingIndex = config.duration_presets.findIndex((d) => d === days);
        if (existingIndex !== -1 && existingIndex !== editingDurationIndex) {
            setErrorMsg(`Duration ${days} days is already in presets.`);
            return;
        }
        const updated = [...config.duration_presets];
        updated[editingDurationIndex] = days;
        updated.sort((a, b) => a - b);
        updateConfigState((prev) => ({ ...prev, duration_presets: updated }));
        setEditingDurationIndex(null);
        setErrorMsg('');
    };

    const cancelEditingDuration = () => {
        setEditingDurationIndex(null);
        setErrorMsg('');
    };

    // ── Save to Backend ──────────────────────────────────────────────────────
    const saveConfiguration = () => {
        if (!canSave) return;

        const isContinueDefault = config.default_duration_mode === 'continue';
        if (isContinueDefault && !config.allow_continue_duration) {
            setErrorMsg('Enable the "Continue / Ongoing" option before setting it as the baseline default.');
            setActiveTab('duration');
            return;
        }

        const continueLabelEn = (config.continue_label_en || '').trim();
        if (config.allow_continue_duration && !continueLabelEn) {
            setErrorMsg('Please enter an English label for Continue / Ongoing duration (e.g. Continue).');
            setActiveTab('duration');
            return;
        }

        const rawDurDays = Number(config.default_duration_days);
        const hasValidDurDays = Number.isInteger(rawDurDays) && rawDurDays >= 1 && rawDurDays <= 365;
        if (!isContinueDefault && !hasValidDurDays) {
            setErrorMsg('Default duration must be a whole number between 1 and 365 days.');
            setActiveTab('duration');
            return;
        }

        const amendMin = Number(config.amendment_reason_min_length ?? 10);
        if (!Number.isInteger(amendMin) || amendMin < 0 || amendMin > 500) {
            setErrorMsg('Amendment reason minimum length must be a whole number between 0 and 500 characters.');
            setActiveTab('duration');
            return;
        }

        const amendMax = Number(config.amendment_reason_max_length ?? 2000);
        if (!Number.isInteger(amendMax) || amendMax < 20 || amendMax > 5000 || amendMax < amendMin) {
            setErrorMsg('Amendment reason maximum length must be between 20 and 5000 characters and at least the minimum length.');
            setActiveTab('duration');
            return;
        }

        const payload = {
            ...config,
            default_duration_days: hasValidDurDays ? rawDurDays : 7,
            default_duration_mode: isContinueDefault && config.allow_continue_duration ? 'continue' : 'days',
            allow_continue_duration: Boolean(config.allow_continue_duration),
            continue_label_en: continueLabelEn || 'Continue',
            continue_label_bn: (config.continue_label_bn || '').trim() || 'চলবে',
            homeo_print_mode: HOMEO_PRINT_MODES.some((m) => m.key === config.homeo_print_mode)
                ? config.homeo_print_mode
                : 'per_item_mention',
            secret_display_style: SECRET_DISPLAY_STYLES.some((s) => s.key === config.secret_display_style)
                ? config.secret_display_style
                : 'smart_form',
            secret_formula_label_en: normalizeLegacyDisclosureLabelEn(config.secret_formula_label_en),
            secret_formula_label_bn: normalizeLegacyDisclosureLabelBn(config.secret_formula_label_bn),
            hide_secret_formula_potency: Boolean(
                config.hide_secret_formula_potency !== undefined ? config.hide_secret_formula_potency : true,
            ),
            amendment_reason_min_length: amendMin,
            amendment_reason_max_length: amendMax,
            dilution_instruction_aliases: config.dilution_instruction_aliases || {},
        };

        const doseQty = Number(config.default_dose_qty);
        if (Number.isNaN(doseQty) || doseQty < 0.1 || doseQty > 100) {
            setErrorMsg('Default dose quantity must be between 0.1 and 100.');
            setActiveTab('duration');
            return;
        }

        if (!(config.dose_units || []).some((u) => u.key === config.default_dose_unit)) {
            setErrorMsg('Default dose unit must match one of the configured dose units in Tab 2.');
            setActiveTab('duration');
            return;
        }

        setSaving(true);
        setErrorMsg('');
        setSavedNotice(false);

        const targetRoute = typeof route === 'function' && route().has && route().has('admin.prescription_options.update')
            ? route('admin.prescription_options.update')
            : route('admin.settings.prescription_config');

        axios
            .put(targetRoute, payload)
            .then((res) => {
                setSaving(false);
                setSavedNotice(true);
                const updated = res.data?.prescription_config || payload;
                onConfigSaved(updated);
                setTimeout(() => {
                    setSavedNotice(false);
                    if (!inline) onClose();
                }, 1200);
            })
            .catch((err) => {
                setSaving(false);
                const validationErrors = err.response?.data?.errors;
                const firstErr = validationErrors ? Object.values(validationErrors).flat()[0] : null;
                const message = firstErr || err.response?.data?.message || 'Failed to save configuration. Please try again.';
                setErrorMsg(message);
            });
    };

    const doseTabMatches = filteredMealRelations.length + filteredDoseUnits.length;

    const content = (
        <div className="space-y-5">
            {/* Header info */}
            <div className="border-b border-gray-100 pb-3 flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                <div>
                    <h2 id="rx-config-heading" className="text-base font-bold text-gray-900 flex items-center gap-2">
                        <span>⚙️</span> Prescription Options &amp; Presets Configuration
                    </h2>
                    <p className="text-xs text-gray-600 mt-0.5">
                        Configure available timings, meal relations, dose units, dilution instructions, and duration presets.
                    </p>
                </div>

                {/* 1-Click Fast-Track Preset Packs Toolbar */}
                <div className="flex flex-wrap items-center gap-2">
                    <button
                        type="button"
                        onClick={applyHomeopathyPack}
                        disabled={!canCreate && !canUpdate}
                        className="min-h-[44px] lg:min-h-[32px] px-3 py-1.5 text-xs font-semibold rounded-md bg-emerald-50 text-emerald-900 border border-emerald-300 hover:bg-emerald-100 transition inline-flex items-center gap-1.5 shadow-2xs cursor-pointer disabled:opacity-50"
                        title="Load classical homeopathic dilution and succussion presets"
                    >
                        <span>🌿</span> Homeopathy Pack
                    </button>
                    <button
                        type="button"
                        onClick={applyAllopathyPack}
                        disabled={!canCreate && !canUpdate}
                        className="min-h-[44px] lg:min-h-[32px] px-3 py-1.5 text-xs font-semibold rounded-md bg-blue-50 text-blue-900 border border-blue-300 hover:bg-blue-100 transition inline-flex items-center gap-1.5 shadow-2xs cursor-pointer disabled:opacity-50"
                        title="Load general practice capsules, syrups, sachets, and meal rules"
                    >
                        <span>💊</span> Allopathy Pack
                    </button>
                    <button
                        type="button"
                        onClick={resetToDefaults}
                        disabled={!canCreate && !canUpdate}
                        className="min-h-[44px] lg:min-h-[32px] px-3 py-1.5 text-xs font-semibold rounded-md bg-gray-100 text-gray-800 border border-gray-300 hover:bg-gray-200 transition inline-flex items-center gap-1.5 cursor-pointer disabled:opacity-50"
                        title="Reset all settings to initial safe defaults"
                    >
                        <span>🔄</span> Defaults
                    </button>
                </div>
            </div>

            {/* Error or Success notification */}
            {errorMsg && (
                <div role="alert" className="rounded-md bg-red-50 p-3 text-xs text-red-800 border border-red-200 flex items-center justify-between gap-2">
                    <span>{errorMsg}</span>
                    <button
                        type="button"
                        onClick={() => setErrorMsg('')}
                        aria-label="Dismiss error message"
                        className="min-w-[36px] min-h-[36px] flex items-center justify-center font-bold text-red-700 hover:text-red-900 rounded cursor-pointer"
                    >
                        ✕
                    </button>
                </div>
            )}
            {savedNotice && (
                <div role="status" className="rounded-md bg-emerald-50 p-3 text-xs font-semibold text-emerald-900 border border-emerald-200 flex items-center gap-2">
                    <span>✓</span> Configuration saved successfully!
                </div>
            )}

            {/* Real-Time Preset Search Filter Bar */}
            <div className="relative">
                <label htmlFor="preset-search" className="sr-only">
                    Search prescription presets
                </label>
                <div className="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3">
                    <svg className="h-4 w-4 text-gray-500" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path fillRule="evenodd" d="M8 4a4 4 0 100 8 4 4 0 000-8zM2 8a6 6 0 1110.89 3.476l4.817 4.817a1 1 0 01-1.414 1.414l-4.816-4.816A6 6 0 012 8z" clipRule="evenodd" />
                    </svg>
                </div>
                <input
                    id="preset-search"
                    name="preset_search"
                    type="text"
                    aria-label="Search presets by English, Bengali, or key"
                    value={presetSearch}
                    onChange={(e) => setPresetSearch(e.target.value)}
                    placeholder="Search EN, BN, key, or days..."
                    className="w-full pl-9 pr-10 py-2.5 lg:py-2 border border-gray-300 rounded-lg text-xs focus:ring-teal-600 focus:border-teal-600 bg-white shadow-2xs"
                />
                {presetSearch && (
                    <button
                        type="button"
                        onClick={() => setPresetSearch('')}
                        aria-label="Clear preset search"
                        className="absolute inset-y-0 right-0 pr-3 flex items-center text-gray-600 hover:text-gray-900 text-xs font-bold cursor-pointer"
                    >
                        ✕
                    </button>
                )}
            </div>

            {/* Navigation Tabs (2x2 below lg so 768px Tablet sidebar never squishes 4 cols; 4-col on lg+) */}
            <div className="grid grid-cols-2 lg:grid-cols-4 gap-1.5 bg-gray-100 p-1.5 rounded-lg text-xs font-semibold">
                <button
                    type="button"
                    onClick={() => { setActiveTab('timing'); clearAllEdits(); }}
                    className={`min-h-[48px] py-2 px-2.5 rounded-md text-center transition cursor-pointer flex flex-col items-center justify-center ${
                        activeTab === 'timing'
                            ? 'bg-white text-teal-900 font-bold shadow-xs'
                            : 'text-gray-700 hover:text-gray-900 hover:bg-gray-200/60'
                    }`}
                >
                    <span>
                        1. Timing ({config.timing_options.length})
                        {query && <span className="ml-1 text-[10px] font-bold text-teal-800">[{filteredTimings.length}]</span>}
                    </span>
                    <span className="text-[11px] text-gray-600 font-normal">খাওয়ার সময়</span>
                </button>
                <button
                    type="button"
                    onClick={() => { setActiveTab('dose'); clearAllEdits(); }}
                    className={`min-h-[48px] py-2 px-2.5 rounded-md text-center transition cursor-pointer flex flex-col items-center justify-center ${
                        activeTab === 'dose'
                            ? 'bg-white text-teal-900 font-bold shadow-xs'
                            : 'text-gray-700 hover:text-gray-900 hover:bg-gray-200/60'
                    }`}
                >
                    <span>
                        2. Meal &amp; Dose ({(config.meal_relations?.length || 0) + config.dose_units.length})
                        {query && <span className="ml-1 text-[10px] font-bold text-teal-800">[{doseTabMatches}]</span>}
                    </span>
                    <span className="text-[11px] text-gray-600 font-normal">খাবার সম্পর্ক ও ডোজ</span>
                </button>
                <button
                    type="button"
                    onClick={() => { setActiveTab('instructions'); clearAllEdits(); }}
                    className={`min-h-[48px] py-2 px-2.5 rounded-md text-center transition cursor-pointer flex flex-col items-center justify-center ${
                        activeTab === 'instructions'
                            ? 'bg-white text-teal-900 font-bold shadow-xs'
                            : 'text-gray-700 hover:text-gray-900 hover:bg-gray-200/60'
                    }`}
                >
                    <span>
                        3. Instructions ({config.dilution_instructions.length})
                        {query && <span className="ml-1 text-[10px] font-bold text-teal-800">[{filteredInstructions.length}]</span>}
                    </span>
                    <span className="text-[11px] text-gray-600 font-normal">সেবনবিধি ও ডিলিউশন</span>
                </button>
                <button
                    type="button"
                    onClick={() => { setActiveTab('duration'); clearAllEdits(); }}
                    className={`min-h-[48px] py-2 px-2.5 rounded-md text-center transition cursor-pointer flex flex-col items-center justify-center ${
                        activeTab === 'duration'
                            ? 'bg-white text-teal-900 font-bold shadow-xs'
                            : 'text-gray-700 hover:text-gray-900 hover:bg-gray-200/60'
                    }`}
                >
                    <span>
                        4. Duration &amp; Defaults
                        {query && <span className="ml-1 text-[10px] font-bold text-teal-800">[{filteredDurations.length}]</span>}
                    </span>
                    <span className="text-[11px] text-gray-600 font-normal">মেয়াদ ও ডিফল্ট সেটিংস</span>
                </button>
            </div>

            {/* ── Tab 1: Timing Options ──────────────────────────────────────── */}
            {activeTab === 'timing' && (
                <div className="space-y-4">
                    <div className="flex flex-wrap items-center justify-between gap-2 text-xs text-gray-700">
                        <p>These options appear as checkboxes for each prescribed medicine row. Add, edit, or delete presets below.</p>
                        {query && <span className="font-semibold text-teal-800">Matching {filteredTimings.length} of {config.timing_options.length}</span>}
                    </div>

                    <div className="divide-y divide-gray-100 border border-gray-200 rounded-md bg-white">
                        {filteredTimings.length === 0 ? (
                            <div className="p-4 text-center text-xs text-gray-600">No timing options match &quot;{presetSearch}&quot;.</div>
                        ) : (
                            filteredTimings.map((t, idx) => {
                                const originalIndex = config.timing_options.findIndex((item) => item.key === t.key);
                                const slNumber = originalIndex + 1;
                                return (
                                    <div key={t.key || idx} className="p-2.5 text-xs transition hover:bg-gray-50/60">
                                        {editingTimingIndex === originalIndex ? (
                                            <div className="bg-teal-50/70 p-3 rounded-lg border border-teal-200 space-y-2.5">
                                                <div className="flex flex-wrap items-center justify-between gap-1">
                                                    <span className="text-[11px] font-bold text-teal-900 uppercase tracking-wider">
                                                        Edit Timing Option #{slNumber}
                                                    </span>
                                                    <span className="text-[11px] text-gray-600">Press Enter to update, Esc to cancel</span>
                                                </div>
                                                <div className="grid grid-cols-1 lg:grid-cols-3 gap-2">
                                                    <div>
                                                        <label htmlFor={`edit-timing-key-${originalIndex}`} className="block text-[11px] font-semibold text-gray-700 mb-0.5">Key</label>
                                                        <input
                                                            id={`edit-timing-key-${originalIndex}`}
                                                            name={`edit_timing_key_${originalIndex}`}
                                                            type="text"
                                                            value={editingTimingData.key}
                                                            disabled={!canRenameKey}
                                                            title={canRenameKey ? 'Renaming a key may affect draft prescriptions using the old key' : 'Renaming keys requires create and delete permissions'}
                                                            onChange={(e) => setEditingTimingData({ ...editingTimingData, key: e.target.value })}
                                                            onKeyDown={(e) => {
                                                                if (e.key === 'Enter') { e.preventDefault(); saveEditingTiming(); }
                                                                if (e.key === 'Escape') { e.preventDefault(); cancelEditingTiming(); }
                                                            }}
                                                            className={`w-full rounded text-xs border-gray-300 font-mono ${canRenameKey ? 'bg-white' : 'bg-gray-100 text-gray-600 cursor-not-allowed'}`}
                                                        />
                                                    </div>
                                                    <div>
                                                        <label htmlFor={`edit-timing-en-${originalIndex}`} className="block text-[11px] font-semibold text-gray-700 mb-0.5">English Label</label>
                                                        <input
                                                            id={`edit-timing-en-${originalIndex}`}
                                                            name={`edit_timing_en_${originalIndex}`}
                                                            type="text"
                                                            value={editingTimingData.label_en}
                                                            onChange={(e) => setEditingTimingData({ ...editingTimingData, label_en: e.target.value })}
                                                            onKeyDown={(e) => {
                                                                if (e.key === 'Enter') { e.preventDefault(); saveEditingTiming(); }
                                                                if (e.key === 'Escape') { e.preventDefault(); cancelEditingTiming(); }
                                                            }}
                                                            className="w-full rounded text-xs border-gray-300 bg-white"
                                                        />
                                                    </div>
                                                    <div>
                                                        <label htmlFor={`edit-timing-bn-${originalIndex}`} className="block text-[11px] font-semibold text-gray-700 mb-0.5">Bengali Label</label>
                                                        <input
                                                            id={`edit-timing-bn-${originalIndex}`}
                                                            name={`edit_timing_bn_${originalIndex}`}
                                                            type="text"
                                                            value={editingTimingData.label_bn}
                                                            onChange={(e) => setEditingTimingData({ ...editingTimingData, label_bn: e.target.value })}
                                                            onKeyDown={(e) => {
                                                                if (e.key === 'Enter') { e.preventDefault(); saveEditingTiming(); }
                                                                if (e.key === 'Escape') { e.preventDefault(); cancelEditingTiming(); }
                                                            }}
                                                            className="w-full rounded text-xs border-gray-300 bg-white"
                                                        />
                                                    </div>
                                                </div>
                                                <div className="flex justify-end gap-2 pt-1">
                                                    <button
                                                        type="button"
                                                        onClick={cancelEditingTiming}
                                                        className="min-h-[44px] lg:min-h-[30px] px-3 py-1 bg-white hover:bg-gray-100 text-gray-800 border border-gray-300 rounded text-xs font-medium cursor-pointer"
                                                    >
                                                        Cancel
                                                    </button>
                                                    <button
                                                        type="button"
                                                        onClick={saveEditingTiming}
                                                        className="min-h-[44px] lg:min-h-[30px] px-3 py-1 bg-teal-700 hover:bg-teal-800 text-white rounded text-xs font-semibold flex items-center gap-1 cursor-pointer shadow-xs"
                                                    >
                                                        <span>✓</span> Update
                                                    </button>
                                                </div>
                                            </div>
                                        ) : (
                                            <div>
                                                {/* Desktop View (lg+) */}
                                                <div className="hidden lg:flex items-center justify-between gap-2">
                                                    <div className="flex items-center gap-3 min-w-0">
                                                        <span className="w-7 text-center font-mono tabular-nums text-[11px] font-bold text-gray-600 bg-gray-100 rounded px-1 py-0.5 shrink-0" title={`SL #${slNumber}`}>
                                                            {slNumber}
                                                        </span>
                                                        <span className="font-mono bg-gray-100 px-1.5 py-0.5 rounded text-gray-800 font-medium">
                                                            {t.key}
                                                        </span>
                                                        <span className="font-semibold text-gray-900">{t.label_en}</span>
                                                        {t.label_bn && <span className="text-gray-700 font-bengali">({t.label_bn})</span>}
                                                    </div>
                                                    <div className="flex items-center gap-1 shrink-0">
                                                        <button
                                                            type="button"
                                                            onClick={() => startEditingTiming(originalIndex)}
                                                            disabled={!canUpdate}
                                                            className="text-gray-700 hover:text-teal-800 font-medium px-2.5 py-1 rounded hover:bg-gray-100 transition cursor-pointer flex items-center gap-1"
                                                        >
                                                            <span>✏️</span> Edit
                                                        </button>
                                                        <button
                                                            type="button"
                                                            onClick={() => requestDelete('timing', t.key, t.label_en)}
                                                            disabled={!canDelete}
                                                            aria-label={`Delete ${t.label_en}`}
                                                            className="text-gray-600 hover:text-red-700 font-bold px-2.5 py-1 rounded hover:bg-red-50 transition cursor-pointer"
                                                        >
                                                            ✕
                                                        </button>
                                                    </div>
                                                </div>

                                                {/* Tablet & Mobile Touch Card (< lg) */}
                                                <div className="block lg:hidden space-y-2">
                                                    <div className="flex items-center justify-between gap-2">
                                                        <div className="flex items-center gap-2">
                                                            <span className="font-mono tabular-nums text-[11px] font-bold bg-teal-50 text-teal-900 border border-teal-200 rounded px-1.5 py-0.5">
                                                                #{slNumber}
                                                            </span>
                                                            <span className="font-mono bg-gray-100 px-1.5 py-0.5 rounded text-[11px] text-gray-800 font-medium">
                                                                {t.key}
                                                            </span>
                                                        </div>
                                                        <span className="text-xs font-bold text-gray-900 text-right">{t.label_en}</span>
                                                    </div>
                                                    {t.label_bn && (
                                                        <div className="text-xs text-gray-700 font-bengali">
                                                            {t.label_bn}
                                                        </div>
                                                    )}
                                                    <div className="flex items-center gap-2 pt-1 border-t border-gray-100">
                                                        <button
                                                            type="button"
                                                            onClick={() => startEditingTiming(originalIndex)}
                                                            disabled={!canUpdate}
                                                            className="flex-1 min-h-[44px] flex items-center justify-center text-xs font-semibold text-teal-900 bg-teal-50 border border-teal-300 rounded-lg hover:bg-teal-100 transition cursor-pointer"
                                                        >
                                                            Edit Option
                                                        </button>
                                                        <button
                                                            type="button"
                                                            onClick={() => requestDelete('timing', t.key, t.label_en)}
                                                            disabled={!canDelete}
                                                            className="min-h-[44px] px-4 flex items-center justify-center text-xs font-semibold text-red-800 bg-red-50 border border-red-200 rounded-lg hover:bg-red-100 transition cursor-pointer"
                                                        >
                                                            Delete
                                                        </button>
                                                    </div>
                                                </div>
                                            </div>
                                        )}
                                    </div>
                                );
                            })
                        )}
                    </div>

                    <div className="bg-gray-50 p-3 rounded-lg border border-gray-200 space-y-2.5">
                        <span className="text-xs font-semibold text-gray-800 block">+ Add New Timing Option:</span>
                        <div className="grid grid-cols-1 lg:grid-cols-3 gap-2">
                            <div>
                                <label htmlFor="new-timing-key" className="sr-only">New timing key</label>
                                <input
                                    id="new-timing-key"
                                    name="new_timing_key"
                                    type="text"
                                    placeholder="Key (e.g. bedtime, as_needed)"
                                    value={newTiming.key}
                                    onChange={(e) => setNewTiming({ ...newTiming, key: e.target.value })}
                                    onKeyDown={(e) => { if (e.key === 'Enter') { e.preventDefault(); addTiming(); } }}
                                    className="w-full rounded text-xs border-gray-300"
                                />
                            </div>
                            <div>
                                <label htmlFor="new-timing-en" className="sr-only">New timing English label</label>
                                <input
                                    id="new-timing-en"
                                    name="new_timing_en"
                                    type="text"
                                    placeholder="English Label (e.g. Bedtime)"
                                    value={newTiming.label_en}
                                    onChange={(e) => setNewTiming({ ...newTiming, label_en: e.target.value })}
                                    onKeyDown={(e) => { if (e.key === 'Enter') { e.preventDefault(); addTiming(); } }}
                                    className="w-full rounded text-xs border-gray-300"
                                />
                            </div>
                            <div>
                                <label htmlFor="new-timing-bn" className="sr-only">New timing Bengali label</label>
                                <input
                                    id="new-timing-bn"
                                    name="new_timing_bn"
                                    type="text"
                                    placeholder="Bengali Label (e.g. ঘুমানোর পূর্বে)"
                                    value={newTiming.label_bn}
                                    onChange={(e) => setNewTiming({ ...newTiming, label_bn: e.target.value })}
                                    onKeyDown={(e) => { if (e.key === 'Enter') { e.preventDefault(); addTiming(); } }}
                                    className="w-full rounded text-xs border-gray-300"
                                />
                            </div>
                        </div>
                        <div className="flex justify-end pt-1">
                            <button
                                type="button"
                                onClick={addTiming}
                                disabled={!canCreate}
                                className="w-full lg:w-auto min-h-[44px] lg:min-h-[32px] px-4 py-1.5 bg-teal-700 hover:bg-teal-800 text-white rounded-md text-xs font-semibold shadow-xs transition cursor-pointer"
                            >
                                + Add Timing
                            </button>
                        </div>
                    </div>
                </div>
            )}

            {/* ── Tab 2: Meal Relation & Dose Units ───────────────────────────── */}
            {activeTab === 'dose' && (
                <div className="space-y-6">
                    {/* Part A: Meal Relations */}
                    <div className="space-y-3">
                        <div className="flex flex-wrap items-center justify-between gap-2 border-b border-gray-100 pb-1">
                            <div>
                                <h3 className="text-xs font-bold text-gray-900 uppercase tracking-wider">
                                    Meal Relations (খাবার সম্পর্ক)
                                </h3>
                                <p className="text-xs text-gray-600">
                                    Options like Before meal, After meal, With meal, 30 min before, etc.
                                </p>
                            </div>
                            {query && <span className="text-xs font-semibold text-teal-800">Matching {filteredMealRelations.length} of {config.meal_relations?.length || 0}</span>}
                        </div>

                        <div className="divide-y divide-gray-100 border border-gray-200 rounded-md bg-white">
                            {filteredMealRelations.length === 0 ? (
                                <div className="p-3 text-center text-xs text-gray-600">No meal relations match &quot;{presetSearch}&quot;.</div>
                            ) : (
                                filteredMealRelations.map((m, idx) => {
                                    const originalIndex = (config.meal_relations || []).findIndex((item) => item.key === m.key);
                                    const slNumber = originalIndex + 1;
                                    return (
                                        <div key={m.key || idx} className="p-2.5 text-xs transition hover:bg-gray-50/60">
                                            {editingMealRelationIndex === originalIndex ? (
                                                <div className="bg-teal-50/70 p-3 rounded-lg border border-teal-200 space-y-2.5">
                                                    <div className="flex flex-wrap items-center justify-between gap-1">
                                                        <span className="text-[11px] font-bold text-teal-900 uppercase tracking-wider">
                                                            Edit Meal Relation #{slNumber}
                                                        </span>
                                                        <span className="text-[11px] text-gray-600">Press Enter to update, Esc to cancel</span>
                                                    </div>
                                                    <div className="grid grid-cols-1 lg:grid-cols-3 gap-2">
                                                        <div>
                                                            <label htmlFor={`edit-meal-key-${originalIndex}`} className="block text-[11px] font-semibold text-gray-700 mb-0.5">Key</label>
                                                            <input
                                                                id={`edit-meal-key-${originalIndex}`}
                                                                name={`edit_meal_key_${originalIndex}`}
                                                                type="text"
                                                                value={editingMealRelationData.key}
                                                                disabled={!canRenameKey}
                                                                onChange={(e) => setEditingMealRelationData({ ...editingMealRelationData, key: e.target.value })}
                                                                onKeyDown={(e) => {
                                                                    if (e.key === 'Enter') { e.preventDefault(); saveEditingMealRelation(); }
                                                                    if (e.key === 'Escape') { e.preventDefault(); cancelEditingMealRelation(); }
                                                                }}
                                                                className={`w-full rounded text-xs border-gray-300 font-mono ${canRenameKey ? 'bg-white' : 'bg-gray-100 text-gray-600 cursor-not-allowed'}`}
                                                            />
                                                        </div>
                                                        <div>
                                                            <label htmlFor={`edit-meal-en-${originalIndex}`} className="block text-[11px] font-semibold text-gray-700 mb-0.5">English Label</label>
                                                            <input
                                                                id={`edit-meal-en-${originalIndex}`}
                                                                name={`edit_meal_en_${originalIndex}`}
                                                                type="text"
                                                                value={editingMealRelationData.label_en}
                                                                onChange={(e) => setEditingMealRelationData({ ...editingMealRelationData, label_en: e.target.value })}
                                                                onKeyDown={(e) => {
                                                                    if (e.key === 'Enter') { e.preventDefault(); saveEditingMealRelation(); }
                                                                    if (e.key === 'Escape') { e.preventDefault(); cancelEditingMealRelation(); }
                                                                }}
                                                                className="w-full rounded text-xs border-gray-300 bg-white"
                                                            />
                                                        </div>
                                                        <div>
                                                            <label htmlFor={`edit-meal-bn-${originalIndex}`} className="block text-[11px] font-semibold text-gray-700 mb-0.5">Bengali Label</label>
                                                            <input
                                                                id={`edit-meal-bn-${originalIndex}`}
                                                                name={`edit_meal_bn_${originalIndex}`}
                                                                type="text"
                                                                value={editingMealRelationData.label_bn}
                                                                onChange={(e) => setEditingMealRelationData({ ...editingMealRelationData, label_bn: e.target.value })}
                                                                onKeyDown={(e) => {
                                                                    if (e.key === 'Enter') { e.preventDefault(); saveEditingMealRelation(); }
                                                                    if (e.key === 'Escape') { e.preventDefault(); cancelEditingMealRelation(); }
                                                                }}
                                                                className="w-full rounded text-xs border-gray-300 bg-white"
                                                            />
                                                        </div>
                                                    </div>
                                                    <div className="flex justify-end gap-2 pt-1">
                                                        <button
                                                            type="button"
                                                            onClick={cancelEditingMealRelation}
                                                            className="min-h-[44px] lg:min-h-[30px] px-3 py-1 bg-white hover:bg-gray-100 text-gray-800 border border-gray-300 rounded text-xs font-medium cursor-pointer"
                                                        >
                                                            Cancel
                                                        </button>
                                                        <button
                                                            type="button"
                                                            onClick={saveEditingMealRelation}
                                                            className="min-h-[44px] lg:min-h-[30px] px-3 py-1 bg-teal-700 hover:bg-teal-800 text-white rounded text-xs font-semibold flex items-center gap-1 cursor-pointer shadow-xs"
                                                        >
                                                            <span>✓</span> Update
                                                        </button>
                                                    </div>
                                                </div>
                                            ) : (
                                                <div>
                                                    {/* Desktop View (lg+) */}
                                                    <div className="hidden lg:flex items-center justify-between gap-2">
                                                        <div className="flex items-center gap-3 min-w-0">
                                                            <span className="w-7 text-center font-mono tabular-nums text-[11px] font-bold text-gray-600 bg-gray-100 rounded px-1 py-0.5 shrink-0" title={`SL #${slNumber}`}>
                                                                {slNumber}
                                                            </span>
                                                            <span className="font-mono bg-gray-100 px-1.5 py-0.5 rounded text-gray-800 font-medium">
                                                                {m.key}
                                                            </span>
                                                            <span className="font-semibold text-gray-900">{m.label_en}</span>
                                                            {m.label_bn && <span className="text-gray-700 font-bengali">({m.label_bn})</span>}
                                                        </div>
                                                        <div className="flex items-center gap-1 shrink-0">
                                                            <button
                                                                type="button"
                                                                onClick={() => startEditingMealRelation(originalIndex)}
                                                                disabled={!canUpdate}
                                                                className="text-gray-700 hover:text-teal-800 font-medium px-2.5 py-1 rounded hover:bg-gray-100 transition cursor-pointer flex items-center gap-1"
                                                            >
                                                                <span>✏️</span> Edit
                                                            </button>
                                                            <button
                                                                type="button"
                                                                onClick={() => requestDelete('mealRelation', m.key, m.label_en)}
                                                                disabled={!canDelete}
                                                                aria-label={`Delete ${m.label_en}`}
                                                                className="text-gray-600 hover:text-red-700 font-bold px-2.5 py-1 rounded hover:bg-red-50 transition cursor-pointer"
                                                            >
                                                                ✕
                                                            </button>
                                                        </div>
                                                    </div>

                                                    {/* Tablet & Mobile Touch Card (< lg) */}
                                                    <div className="block lg:hidden space-y-2">
                                                        <div className="flex items-center justify-between gap-2">
                                                            <div className="flex items-center gap-2">
                                                                <span className="font-mono tabular-nums text-[11px] font-bold bg-teal-50 text-teal-900 border border-teal-200 rounded px-1.5 py-0.5">
                                                                    #{slNumber}
                                                                </span>
                                                                <span className="font-mono bg-gray-100 px-1.5 py-0.5 rounded text-[11px] text-gray-800 font-medium">
                                                                    {m.key}
                                                                </span>
                                                            </div>
                                                            <span className="text-xs font-bold text-gray-900 text-right">{m.label_en}</span>
                                                        </div>
                                                        {m.label_bn && (
                                                            <div className="text-xs text-gray-700 font-bengali">
                                                                {m.label_bn}
                                                            </div>
                                                        )}
                                                        <div className="flex items-center gap-2 pt-1 border-t border-gray-100">
                                                            <button
                                                                type="button"
                                                                onClick={() => startEditingMealRelation(originalIndex)}
                                                                disabled={!canUpdate}
                                                                className="flex-1 min-h-[44px] flex items-center justify-center text-xs font-semibold text-teal-900 bg-teal-50 border border-teal-300 rounded-lg hover:bg-teal-100 transition cursor-pointer"
                                                            >
                                                                Edit Relation
                                                            </button>
                                                            <button
                                                                type="button"
                                                                onClick={() => requestDelete('mealRelation', m.key, m.label_en)}
                                                                disabled={!canDelete}
                                                                className="min-h-[44px] px-4 flex items-center justify-center text-xs font-semibold text-red-800 bg-red-50 border border-red-200 rounded-lg hover:bg-red-100 transition cursor-pointer"
                                                            >
                                                                Delete
                                                            </button>
                                                        </div>
                                                    </div>
                                                </div>
                                            )}
                                        </div>
                                    );
                                })
                            )}
                        </div>

                        <div className="bg-gray-50 p-3 rounded-lg border border-gray-200 space-y-2.5">
                            <span className="text-xs font-semibold text-gray-800 block">+ Add New Meal Relation:</span>
                            <div className="grid grid-cols-1 lg:grid-cols-3 gap-2">
                                <div>
                                    <label htmlFor="new-meal-key" className="sr-only">New meal relation key</label>
                                    <input
                                        id="new-meal-key"
                                        name="new_meal_key"
                                        type="text"
                                        placeholder="Key (e.g. 30_min_before)"
                                        value={newMealRelation.key}
                                        onChange={(e) => setNewMealRelation({ ...newMealRelation, key: e.target.value })}
                                        onKeyDown={(e) => { if (e.key === 'Enter') { e.preventDefault(); addMealRelation(); } }}
                                        className="w-full rounded text-xs border-gray-300"
                                    />
                                </div>
                                <div>
                                    <label htmlFor="new-meal-en" className="sr-only">New meal relation English label</label>
                                    <input
                                        id="new-meal-en"
                                        name="new_meal_en"
                                        type="text"
                                        placeholder="English (e.g. 30 min before meal)"
                                        value={newMealRelation.label_en}
                                        onChange={(e) => setNewMealRelation({ ...newMealRelation, label_en: e.target.value })}
                                        onKeyDown={(e) => { if (e.key === 'Enter') { e.preventDefault(); addMealRelation(); } }}
                                        className="w-full rounded text-xs border-gray-300"
                                    />
                                </div>
                                <div>
                                    <label htmlFor="new-meal-bn" className="sr-only">New meal relation Bengali label</label>
                                    <input
                                        id="new-meal-bn"
                                        name="new_meal_bn"
                                        type="text"
                                        placeholder="Bengali (e.g. খাবারের ৩০ মিনিট পূর্বে)"
                                        value={newMealRelation.label_bn}
                                        onChange={(e) => setNewMealRelation({ ...newMealRelation, label_bn: e.target.value })}
                                        onKeyDown={(e) => { if (e.key === 'Enter') { e.preventDefault(); addMealRelation(); } }}
                                        className="w-full rounded text-xs border-gray-300"
                                    />
                                </div>
                            </div>
                            <div className="flex justify-end pt-1">
                                <button
                                    type="button"
                                    onClick={addMealRelation}
                                    disabled={!canCreate}
                                    className="w-full lg:w-auto min-h-[44px] lg:min-h-[32px] px-4 py-1.5 bg-teal-700 hover:bg-teal-800 text-white rounded-md text-xs font-semibold shadow-xs transition cursor-pointer"
                                >
                                    + Add Relation
                                </button>
                            </div>
                        </div>
                    </div>

                    {/* Part B: Dose Units */}
                    <div className="space-y-3 pt-3 border-t border-gray-200">
                        <div className="flex flex-wrap items-center justify-between gap-2 border-b border-gray-100 pb-1">
                            <div>
                                <h3 className="text-xs font-bold text-gray-900 uppercase tracking-wider">
                                    Dose Units (ডোজ ইউনিট)
                                </h3>
                                <p className="text-xs text-gray-600">
                                    Units like Drops, Pills, Tablets, Capsules, Sachets, Spoon, etc.
                                </p>
                            </div>
                            {query && <span className="text-xs font-semibold text-teal-800">Matching {filteredDoseUnits.length} of {config.dose_units.length}</span>}
                        </div>

                        <div className="divide-y divide-gray-100 border border-gray-200 rounded-md bg-white">
                            {filteredDoseUnits.length === 0 ? (
                                <div className="p-3 text-center text-xs text-gray-600">No dose units match &quot;{presetSearch}&quot;.</div>
                            ) : (
                                filteredDoseUnits.map((u, idx) => {
                                    const originalIndex = config.dose_units.findIndex((item) => item.key === u.key);
                                    const slNumber = originalIndex + 1;
                                    const isDefaultUnit = u.key === config.default_dose_unit;
                                    return (
                                        <div key={u.key || idx} className="p-2.5 text-xs transition hover:bg-gray-50/60">
                                            {editingDoseUnitIndex === originalIndex ? (
                                                <div className="bg-teal-50/70 p-3 rounded-lg border border-teal-200 space-y-2.5">
                                                    <div className="flex flex-wrap items-center justify-between gap-1">
                                                        <span className="text-[11px] font-bold text-teal-900 uppercase tracking-wider">
                                                            Edit Dose Unit #{slNumber}
                                                        </span>
                                                        <span className="text-[11px] text-gray-600">Press Enter to update, Esc to cancel</span>
                                                    </div>
                                                    <div className="grid grid-cols-1 lg:grid-cols-3 gap-2">
                                                        <div>
                                                            <label htmlFor={`edit-unit-key-${originalIndex}`} className="block text-[11px] font-semibold text-gray-700 mb-0.5">Key</label>
                                                            <input
                                                                id={`edit-unit-key-${originalIndex}`}
                                                                name={`edit_unit_key_${originalIndex}`}
                                                                type="text"
                                                                value={editingDoseUnitData.key}
                                                                disabled={!canRenameKey}
                                                                onChange={(e) => setEditingDoseUnitData({ ...editingDoseUnitData, key: e.target.value })}
                                                                onKeyDown={(e) => {
                                                                    if (e.key === 'Enter') { e.preventDefault(); saveEditingDoseUnit(); }
                                                                    if (e.key === 'Escape') { e.preventDefault(); cancelEditingDoseUnit(); }
                                                                }}
                                                                className={`w-full rounded text-xs border-gray-300 font-mono ${canRenameKey ? 'bg-white' : 'bg-gray-100 text-gray-600 cursor-not-allowed'}`}
                                                            />
                                                        </div>
                                                        <div>
                                                            <label htmlFor={`edit-unit-en-${originalIndex}`} className="block text-[11px] font-semibold text-gray-700 mb-0.5">English Label</label>
                                                            <input
                                                                id={`edit-unit-en-${originalIndex}`}
                                                                name={`edit_unit_en_${originalIndex}`}
                                                                type="text"
                                                                value={editingDoseUnitData.label_en}
                                                                onChange={(e) => setEditingDoseUnitData({ ...editingDoseUnitData, label_en: e.target.value })}
                                                                onKeyDown={(e) => {
                                                                    if (e.key === 'Enter') { e.preventDefault(); saveEditingDoseUnit(); }
                                                                    if (e.key === 'Escape') { e.preventDefault(); cancelEditingDoseUnit(); }
                                                                }}
                                                                className="w-full rounded text-xs border-gray-300 bg-white"
                                                            />
                                                        </div>
                                                        <div>
                                                            <label htmlFor={`edit-unit-bn-${originalIndex}`} className="block text-[11px] font-semibold text-gray-700 mb-0.5">Bengali Label</label>
                                                            <input
                                                                id={`edit-unit-bn-${originalIndex}`}
                                                                name={`edit_unit_bn_${originalIndex}`}
                                                                type="text"
                                                                value={editingDoseUnitData.label_bn}
                                                                onChange={(e) => setEditingDoseUnitData({ ...editingDoseUnitData, label_bn: e.target.value })}
                                                                onKeyDown={(e) => {
                                                                    if (e.key === 'Enter') { e.preventDefault(); saveEditingDoseUnit(); }
                                                                    if (e.key === 'Escape') { e.preventDefault(); cancelEditingDoseUnit(); }
                                                                }}
                                                                className="w-full rounded text-xs border-gray-300 bg-white"
                                                            />
                                                        </div>
                                                    </div>
                                                    <div className="flex justify-end gap-2 pt-1">
                                                        <button
                                                            type="button"
                                                            onClick={cancelEditingDoseUnit}
                                                            className="min-h-[44px] lg:min-h-[30px] px-3 py-1 bg-white hover:bg-gray-100 text-gray-800 border border-gray-300 rounded text-xs font-medium cursor-pointer"
                                                        >
                                                            Cancel
                                                        </button>
                                                        <button
                                                            type="button"
                                                            onClick={saveEditingDoseUnit}
                                                            className="min-h-[44px] lg:min-h-[30px] px-3 py-1 bg-teal-700 hover:bg-teal-800 text-white rounded text-xs font-semibold flex items-center gap-1 cursor-pointer shadow-xs"
                                                        >
                                                            <span>✓</span> Update
                                                        </button>
                                                    </div>
                                                </div>
                                            ) : (
                                                <div>
                                                    {/* Desktop View (lg+) */}
                                                    <div className="hidden lg:flex items-center justify-between gap-2">
                                                        <div className="flex items-center gap-3 min-w-0">
                                                            <span className="w-7 text-center font-mono tabular-nums text-[11px] font-bold text-gray-600 bg-gray-100 rounded px-1 py-0.5 shrink-0" title={`SL #${slNumber}`}>
                                                                {slNumber}
                                                            </span>
                                                            <span className="font-mono bg-gray-100 px-1.5 py-0.5 rounded text-gray-800 font-medium">
                                                                {u.key}
                                                            </span>
                                                            <span className="font-semibold text-gray-900">{u.label_en}</span>
                                                            {u.label_bn && <span className="text-gray-700 font-bengali">({u.label_bn})</span>}
                                                            {isDefaultUnit && (
                                                                <span className="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-900 border border-amber-300">
                                                                    Default Unit
                                                                </span>
                                                            )}
                                                        </div>
                                                        <div className="flex items-center gap-1 shrink-0">
                                                            <button
                                                                type="button"
                                                                onClick={() => startEditingDoseUnit(originalIndex)}
                                                                disabled={!canUpdate}
                                                                className="text-gray-700 hover:text-teal-800 font-medium px-2.5 py-1 rounded hover:bg-gray-100 transition cursor-pointer flex items-center gap-1"
                                                            >
                                                                <span>✏️</span> Edit
                                                            </button>
                                                            <button
                                                                type="button"
                                                                onClick={() => requestDelete('doseUnit', u.key, u.label_en)}
                                                                disabled={!canDelete}
                                                                aria-label={`Delete ${u.label_en}`}
                                                                className="text-gray-600 hover:text-red-700 font-bold px-2.5 py-1 rounded hover:bg-red-50 transition cursor-pointer"
                                                                title={isDefaultUnit ? 'Cannot delete default unit' : 'Delete unit'}
                                                            >
                                                                ✕
                                                            </button>
                                                        </div>
                                                    </div>

                                                    {/* Tablet & Mobile Touch Card (< lg) */}
                                                    <div className="block lg:hidden space-y-2">
                                                        <div className="flex items-center justify-between gap-2">
                                                            <div className="flex items-center gap-1.5 flex-wrap">
                                                                <span className="font-mono tabular-nums text-[11px] font-bold bg-teal-50 text-teal-900 border border-teal-200 rounded px-1.5 py-0.5">
                                                                    #{slNumber}
                                                                </span>
                                                                <span className="font-mono bg-gray-100 px-1.5 py-0.5 rounded text-[11px] text-gray-800 font-medium">
                                                                    {u.key}
                                                                </span>
                                                                {isDefaultUnit && (
                                                                    <span className="px-1.5 py-0.5 rounded text-[10px] font-bold bg-amber-100 text-amber-900 border border-amber-300">
                                                                        Default
                                                                    </span>
                                                                )}
                                                            </div>
                                                            <span className="text-xs font-bold text-gray-900 text-right">{u.label_en}</span>
                                                        </div>
                                                        {u.label_bn && (
                                                            <div className="text-xs text-gray-700 font-bengali">
                                                                {u.label_bn}
                                                            </div>
                                                        )}
                                                        <div className="flex items-center gap-2 pt-1 border-t border-gray-100">
                                                            <button
                                                                type="button"
                                                                onClick={() => startEditingDoseUnit(originalIndex)}
                                                                disabled={!canUpdate}
                                                                className="flex-1 min-h-[44px] flex items-center justify-center text-xs font-semibold text-teal-900 bg-teal-50 border border-teal-300 rounded-lg hover:bg-teal-100 transition cursor-pointer"
                                                            >
                                                                Edit Unit
                                                            </button>
                                                            <button
                                                                type="button"
                                                                onClick={() => requestDelete('doseUnit', u.key, u.label_en)}
                                                                disabled={!canDelete}
                                                                className="min-h-[44px] px-4 flex items-center justify-center text-xs font-semibold text-red-800 bg-red-50 border border-red-200 rounded-lg hover:bg-red-100 transition cursor-pointer"
                                                            >
                                                                Delete
                                                            </button>
                                                        </div>
                                                    </div>
                                                </div>
                                            )}
                                        </div>
                                    );
                                })
                            )}
                        </div>

                        <div className="bg-gray-50 p-3 rounded-lg border border-gray-200 space-y-2.5">
                            <span className="text-xs font-semibold text-gray-800 block">+ Add New Dose Unit:</span>
                            <div className="grid grid-cols-1 lg:grid-cols-3 gap-2">
                                <div>
                                    <label htmlFor="new-unit-key" className="sr-only">New dose unit key</label>
                                    <input
                                        id="new-unit-key"
                                        name="new_unit_key"
                                        type="text"
                                        placeholder="Key (e.g. capsules, sachets, puffs)"
                                        value={newDoseUnit.key}
                                        onChange={(e) => setNewDoseUnit({ ...newDoseUnit, key: e.target.value })}
                                        onKeyDown={(e) => { if (e.key === 'Enter') { e.preventDefault(); addDoseUnit(); } }}
                                        className="w-full rounded text-xs border-gray-300"
                                    />
                                </div>
                                <div>
                                    <label htmlFor="new-unit-en" className="sr-only">New dose unit English label</label>
                                    <input
                                        id="new-unit-en"
                                        name="new_unit_en"
                                        type="text"
                                        placeholder="English (e.g. Capsules)"
                                        value={newDoseUnit.label_en}
                                        onChange={(e) => setNewDoseUnit({ ...newDoseUnit, label_en: e.target.value })}
                                        onKeyDown={(e) => { if (e.key === 'Enter') { e.preventDefault(); addDoseUnit(); } }}
                                        className="w-full rounded text-xs border-gray-300"
                                    />
                                </div>
                                <div>
                                    <label htmlFor="new-unit-bn" className="sr-only">New dose unit Bengali label</label>
                                    <input
                                        id="new-unit-bn"
                                        name="new_unit_bn"
                                        type="text"
                                        placeholder="Bengali (e.g. ক্যাপসুল)"
                                        value={newDoseUnit.label_bn}
                                        onChange={(e) => setNewDoseUnit({ ...newDoseUnit, label_bn: e.target.value })}
                                        onKeyDown={(e) => { if (e.key === 'Enter') { e.preventDefault(); addDoseUnit(); } }}
                                        className="w-full rounded text-xs border-gray-300"
                                    />
                                </div>
                            </div>
                            <div className="flex justify-end pt-1">
                                <button
                                    type="button"
                                    onClick={addDoseUnit}
                                    disabled={!canCreate}
                                    className="w-full lg:w-auto min-h-[44px] lg:min-h-[32px] px-4 py-1.5 bg-teal-700 hover:bg-teal-800 text-white rounded-md text-xs font-semibold shadow-xs transition cursor-pointer"
                                >
                                    + Add Unit
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            )}

            {/* ── Tab 3: Instructions / Dilution ─────────────────────────────── */}
            {activeTab === 'instructions' && (
                <div className="space-y-4">
                    <div className="flex flex-wrap items-center justify-between gap-2 text-xs text-gray-700">
                        <p>Predefined dilution and succussion instructions (include Bengali phrasing for Bengali Rx lines). Doctors click these to quickly auto-fill prescription rows.</p>
                        {query && <span className="font-semibold text-teal-800">Matching {filteredInstructions.length} of {config.dilution_instructions.length}</span>}
                    </div>

                    <div className="divide-y divide-gray-100 border border-gray-200 rounded-md bg-white">
                        {filteredInstructions.length === 0 ? (
                            <div className="p-3 text-center text-xs text-gray-600">No instructions match &quot;{presetSearch}&quot;.</div>
                        ) : (
                            filteredInstructions.map((inst, idx) => {
                                const originalIndex = config.dilution_instructions.findIndex((item) => item === inst);
                                const slNumber = originalIndex + 1;
                                return (
                                    <div key={idx} className="p-2.5 text-xs transition hover:bg-gray-50/60">
                                        {editingInstructionIndex === originalIndex ? (
                                            <div className="bg-teal-50/70 p-3 rounded-lg border border-teal-200 space-y-2.5">
                                                <div className="flex flex-wrap items-center justify-between gap-1">
                                                    <label htmlFor={`edit-instruction-${originalIndex}`} className="text-[11px] font-bold text-teal-900 uppercase tracking-wider">
                                                        Edit Instruction Template #{slNumber}
                                                    </label>
                                                    <span className="text-[11px] text-gray-600">Press Enter to update, Esc to cancel</span>
                                                </div>
                                                <input
                                                    id={`edit-instruction-${originalIndex}`}
                                                    name={`edit_instruction_${originalIndex}`}
                                                    type="text"
                                                    value={editingInstructionText}
                                                    onChange={(e) => setEditingInstructionText(e.target.value)}
                                                    onKeyDown={(e) => {
                                                        if (e.key === 'Enter') { e.preventDefault(); saveEditingInstruction(); }
                                                        if (e.key === 'Escape') { e.preventDefault(); cancelEditingInstruction(); }
                                                    }}
                                                    className="w-full rounded text-xs border-gray-300 bg-white"
                                                />
                                                <div className="flex justify-end gap-2 pt-1">
                                                    <button
                                                        type="button"
                                                        onClick={cancelEditingInstruction}
                                                        className="min-h-[44px] lg:min-h-[30px] px-3 py-1 bg-white hover:bg-gray-100 text-gray-800 border border-gray-300 rounded text-xs font-medium cursor-pointer"
                                                    >
                                                        Cancel
                                                    </button>
                                                    <button
                                                        type="button"
                                                        onClick={saveEditingInstruction}
                                                        className="min-h-[44px] lg:min-h-[30px] px-3 py-1 bg-teal-700 hover:bg-teal-800 text-white rounded text-xs font-semibold flex items-center gap-1 cursor-pointer shadow-xs"
                                                    >
                                                        <span>✓</span> Update
                                                    </button>
                                                </div>
                                            </div>
                                        ) : (
                                            <div>
                                                {/* Desktop View (lg+) */}
                                                <div className="hidden lg:flex items-center justify-between gap-3">
                                                    <div className="flex items-start gap-2.5 min-w-0">
                                                        <span className="w-7 text-center font-mono tabular-nums text-[11px] font-bold text-gray-600 bg-gray-100 rounded px-1 py-0.5 shrink-0" title={`SL #${slNumber}`}>
                                                            {slNumber}
                                                        </span>
                                                        <span className="text-gray-900 font-medium leading-relaxed break-words">{inst}</span>
                                                    </div>
                                                    <div className="flex items-center gap-1 shrink-0">
                                                        <button
                                                            type="button"
                                                            onClick={() => startEditingInstruction(originalIndex)}
                                                            disabled={!canUpdate}
                                                            className="text-gray-700 hover:text-teal-800 font-medium px-2.5 py-1 rounded hover:bg-gray-100 transition cursor-pointer flex items-center gap-1"
                                                        >
                                                            <span>✏️</span> Edit
                                                        </button>
                                                        <button
                                                            type="button"
                                                            onClick={() => requestDelete('instruction', originalIndex, inst)}
                                                            disabled={!canDelete}
                                                            aria-label={`Delete instruction ${slNumber}`}
                                                            className="text-gray-600 hover:text-red-700 font-bold px-2.5 py-1 rounded hover:bg-red-50 transition cursor-pointer"
                                                        >
                                                            ✕
                                                        </button>
                                                    </div>
                                                </div>

                                                {/* Tablet & Mobile Touch Card (< lg) */}
                                                <div className="block lg:hidden space-y-2">
                                                    <div className="flex items-start gap-2">
                                                        <span className="font-mono tabular-nums text-[11px] font-bold bg-teal-50 text-teal-900 border border-teal-200 rounded px-1.5 py-0.5 shrink-0">
                                                            #{slNumber}
                                                        </span>
                                                        <div className="text-xs font-medium text-gray-900 leading-relaxed break-words">
                                                            {inst}
                                                        </div>
                                                    </div>
                                                    <div className="flex items-center gap-2 pt-1 border-t border-gray-100">
                                                        <button
                                                            type="button"
                                                            onClick={() => startEditingInstruction(originalIndex)}
                                                            disabled={!canUpdate}
                                                            className="flex-1 min-h-[44px] flex items-center justify-center text-xs font-semibold text-teal-900 bg-teal-50 border border-teal-300 rounded-lg hover:bg-teal-100 transition cursor-pointer"
                                                        >
                                                            Edit Template
                                                        </button>
                                                        <button
                                                            type="button"
                                                            onClick={() => requestDelete('instruction', originalIndex, inst)}
                                                            disabled={!canDelete}
                                                            className="min-h-[44px] px-4 flex items-center justify-center text-xs font-semibold text-red-800 bg-red-50 border border-red-200 rounded-lg hover:bg-red-100 transition cursor-pointer"
                                                        >
                                                            Delete
                                                        </button>
                                                    </div>
                                                </div>
                                            </div>
                                        )}
                                    </div>
                                );
                            })
                        )}
                    </div>

                    <div className="bg-gray-50 p-3 rounded-lg border border-gray-200 flex flex-col lg:flex-row gap-2">
                        <label htmlFor="new-instruction-text" className="sr-only">New dilution instruction phrase</label>
                        <input
                            id="new-instruction-text"
                            name="new_instruction_text"
                            type="text"
                            placeholder="Add reusable instruction phrase (e.g. ১০ ঝাঁকিসহ আধা কাপ পানিতে মিশিয়ে)..."
                            value={newInstruction}
                            onChange={(e) => setNewInstruction(e.target.value)}
                            onKeyDown={(e) => { if (e.key === 'Enter') { e.preventDefault(); addInstruction(); } }}
                            className="flex-1 rounded text-xs border-gray-300"
                        />
                        <button
                            type="button"
                            onClick={addInstruction}
                            disabled={!canCreate}
                            className="min-h-[44px] lg:min-h-[34px] px-4 py-1.5 bg-teal-700 hover:bg-teal-800 text-white rounded-md text-xs font-semibold shadow-xs transition shrink-0 cursor-pointer flex items-center justify-center"
                        >
                            + Add Template
                        </button>
                    </div>
                </div>
            )}

            {/* ── Tab 4: Duration & Defaults ─────────────────────────────────── */}
            {activeTab === 'duration' && (
                <div className="space-y-5">
                    <div>
                        <div className="flex flex-wrap items-center justify-between gap-2">
                            <span className="block text-xs font-bold text-gray-800 mb-1">
                                Quick Duration Presets (Days)
                            </span>
                            {query && <span className="text-xs font-semibold text-teal-800">Matching {filteredDurations.length} of {config.duration_presets.length}</span>}
                        </div>
                        <p className="text-xs text-gray-600 mb-2">
                            Quick-click day chips available on each medicine row (valid range: 1–365 days).
                        </p>

                        {/* Desktop Pill Strip (lg+) with >= 24x24px WCAG icon buttons + #SL */}
                        <div className="hidden lg:flex flex-wrap gap-2 items-center">
                            {filteredDurations.map((d, idx) => {
                                const originalIndex = config.duration_presets.findIndex((item) => item === d);
                                const slNumber = originalIndex + 1;
                                return (
                                    <div key={idx}>
                                        {editingDurationIndex === originalIndex ? (
                                            <div className="inline-flex items-center gap-1.5 p-1 bg-teal-50 rounded border border-teal-300 text-xs shadow-xs">
                                                <label htmlFor={`edit-duration-${originalIndex}`} className="sr-only">
                                                    Duration days
                                                </label>
                                                <input
                                                    id={`edit-duration-${originalIndex}`}
                                                    name={`edit_duration_${originalIndex}`}
                                                    type="number"
                                                    min="1"
                                                    max="365"
                                                    value={editingDurationDays}
                                                    onChange={(e) => setEditingDurationDays(e.target.value)}
                                                    onKeyDown={(e) => {
                                                        if (e.key === 'Enter') { e.preventDefault(); saveEditingDuration(); }
                                                        if (e.key === 'Escape') { e.preventDefault(); cancelEditingDuration(); }
                                                    }}
                                                    className="w-16 rounded text-xs border-gray-300 text-center py-0.5 px-1 bg-white font-mono"
                                                    autoFocus
                                                />
                                                <span className="text-gray-700 font-medium">days</span>
                                                <button
                                                    type="button"
                                                    onClick={saveEditingDuration}
                                                    disabled={!canUpdate}
                                                    aria-label="Save duration days"
                                                    className="min-w-[28px] min-h-[28px] text-teal-800 hover:text-teal-950 font-bold rounded hover:bg-teal-100 cursor-pointer flex items-center justify-center"
                                                >
                                                    ✓
                                                </button>
                                                <button
                                                    type="button"
                                                    onClick={cancelEditingDuration}
                                                    aria-label="Cancel duration edit"
                                                    className="min-w-[28px] min-h-[28px] text-gray-700 hover:text-gray-900 font-bold rounded hover:bg-gray-200 cursor-pointer flex items-center justify-center"
                                                >
                                                    ✕
                                                </button>
                                            </div>
                                        ) : (
                                            <span className="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-gray-100 text-gray-900 text-xs font-semibold border border-gray-300 hover:border-gray-400 transition">
                                                <span className="font-mono text-[10px] text-gray-600">#{slNumber}</span>
                                                <span className="font-mono">{d} days</span>
                                                <button
                                                    type="button"
                                                    onClick={() => startEditingDuration(originalIndex)}
                                                    disabled={!canUpdate}
                                                    aria-label={`Edit ${d} days preset`}
                                                    className="min-w-[28px] min-h-[28px] inline-flex items-center justify-center rounded text-gray-700 hover:text-teal-800 hover:bg-white transition cursor-pointer"
                                                >
                                                    ✏️
                                                </button>
                                                <button
                                                    type="button"
                                                    onClick={() => requestDelete('duration', d, `${d} days`)}
                                                    disabled={!canDelete}
                                                    aria-label={`Delete ${d} days preset`}
                                                    className="min-w-[28px] min-h-[28px] inline-flex items-center justify-center rounded text-gray-700 hover:text-red-700 hover:bg-red-50 font-bold cursor-pointer"
                                                >
                                                    ×
                                                </button>
                                            </span>
                                        )}
                                    </div>
                                );
                            })}
                        </div>

                        {/* Tablet & Mobile Touch Cards (< lg) with 44px+ buttons & #SL */}
                        <div className="block lg:hidden divide-y divide-gray-100 border border-gray-200 rounded-lg bg-white">
                            {filteredDurations.length === 0 ? (
                                <div className="p-3 text-center text-xs text-gray-600">No duration presets match &quot;{presetSearch}&quot;.</div>
                            ) : (
                                filteredDurations.map((d, idx) => {
                                    const originalIndex = config.duration_presets.findIndex((item) => item === d);
                                    const slNumber = originalIndex + 1;
                                    return (
                                        <div key={idx} className="p-2.5 text-xs">
                                            {editingDurationIndex === originalIndex ? (
                                                <div className="bg-teal-50/70 p-2.5 rounded-lg border border-teal-200 space-y-2">
                                                    <label htmlFor={`edit-duration-mobile-${originalIndex}`} className="block text-[11px] font-bold text-teal-900">
                                                        Edit Preset #{slNumber} (1–365 days)
                                                    </label>
                                                    <input
                                                        id={`edit-duration-mobile-${originalIndex}`}
                                                        name={`edit_duration_mobile_${originalIndex}`}
                                                        type="number"
                                                        min="1"
                                                        max="365"
                                                        value={editingDurationDays}
                                                        onChange={(e) => setEditingDurationDays(e.target.value)}
                                                        className="w-full rounded text-xs border-gray-300 text-center font-mono bg-white"
                                                    />
                                                    <div className="flex items-center gap-2">
                                                        <button
                                                            type="button"
                                                            onClick={cancelEditingDuration}
                                                            className="flex-1 min-h-[44px] rounded-lg border border-gray-300 bg-white text-xs font-semibold text-gray-800 cursor-pointer"
                                                        >
                                                            Cancel
                                                        </button>
                                                        <button
                                                            type="button"
                                                            onClick={saveEditingDuration}
                                                            className="flex-1 min-h-[44px] rounded-lg bg-teal-700 text-xs font-semibold text-white cursor-pointer"
                                                        >
                                                            ✓ Update
                                                        </button>
                                                    </div>
                                                </div>
                                            ) : (
                                                <div className="flex items-center justify-between gap-2">
                                                    <div className="flex items-center gap-2">
                                                        <span className="font-mono tabular-nums text-[11px] font-bold bg-teal-50 text-teal-900 border border-teal-200 rounded px-1.5 py-0.5">
                                                            #{slNumber}
                                                        </span>
                                                        <span className="font-mono font-bold text-gray-900">{d} days</span>
                                                    </div>
                                                    <div className="flex items-center gap-1.5">
                                                        <button
                                                            type="button"
                                                            onClick={() => startEditingDuration(originalIndex)}
                                                            disabled={!canUpdate}
                                                            className="min-h-[44px] px-3 rounded-lg bg-teal-50 border border-teal-300 text-xs font-semibold text-teal-900 cursor-pointer"
                                                        >
                                                            Edit
                                                        </button>
                                                        <button
                                                            type="button"
                                                            onClick={() => requestDelete('duration', d, `${d} days`)}
                                                            disabled={!canDelete}
                                                            className="min-h-[44px] px-3 rounded-lg bg-red-50 border border-red-200 text-xs font-semibold text-red-800 cursor-pointer"
                                                        >
                                                            Delete
                                                        </button>
                                                    </div>
                                                </div>
                                            )}
                                        </div>
                                    );
                                })
                            )}
                        </div>
                    </div>

                    <div className="bg-gray-50 p-3 rounded-lg border border-gray-200 flex flex-col lg:flex-row gap-2 items-stretch lg:items-center">
                        <label htmlFor="new-duration-days" className="text-xs font-semibold text-gray-800 shrink-0">
                            + Add Duration Days (1–365):
                        </label>
                        <input
                            id="new-duration-days"
                            name="new_duration_days"
                            type="number"
                            min="1"
                            max="365"
                            placeholder="e.g. 21"
                            value={newDuration}
                            onChange={(e) => setNewDuration(e.target.value)}
                            onKeyDown={(e) => { if (e.key === 'Enter') { e.preventDefault(); addDurationPreset(); } }}
                            className="w-full lg:w-28 rounded text-xs border-gray-300 text-center font-mono"
                        />
                        <button
                            type="button"
                            onClick={addDurationPreset}
                            disabled={!canCreate}
                            className="min-h-[44px] lg:min-h-[34px] px-4 py-1.5 bg-teal-700 hover:bg-teal-800 text-white rounded-md text-xs font-semibold shadow-xs transition shrink-0 cursor-pointer flex items-center justify-center"
                        >
                            + Add Preset
                        </button>
                    </div>

                    {/* Open-Ended / Continuous Duration Option */}
                    <div className="border-t border-gray-200 pt-4 space-y-3">
                        <div className="bg-teal-50/50 border border-teal-200 rounded-lg p-3.5 space-y-3">
                            <div className="flex flex-wrap items-start justify-between gap-3">
                                <label htmlFor="allow-continue-duration" className="flex items-start gap-2.5 cursor-pointer select-none">
                                    <input
                                        id="allow-continue-duration"
                                        name="allow_continue_duration"
                                        type="checkbox"
                                        checked={Boolean(config.allow_continue_duration)}
                                        disabled={!canUpdate}
                                        onChange={(e) => {
                                            const enabled = e.target.checked;
                                            updateConfigState({
                                                ...config,
                                                allow_continue_duration: enabled,
                                                default_duration_mode: enabled ? config.default_duration_mode : 'days',
                                            });
                                        }}
                                        className="mt-0.5 rounded border-gray-300 text-teal-700 focus:ring-teal-500"
                                    />
                                    <div>
                                        <span className="block text-xs font-bold text-gray-900">
                                            Enable &quot;Continue / Ongoing&quot; Duration Option (চলবে / সীমাহীন মেয়াদ)
                                        </span>
                                        <span className="block text-[11px] text-gray-600 mt-0.5">
                                            Allows clinicians in Homeopathy &amp; Allopathy modes to prescribe ongoing medications without a fixed day limit.
                                        </span>
                                    </div>
                                </label>
                            </div>

                            {config.allow_continue_duration && (
                                <div className="grid grid-cols-1 md:grid-cols-2 gap-3 pt-1">
                                    <div>
                                        <label htmlFor="continue-label-en" className="block text-xs font-semibold text-gray-800 mb-1">
                                            English Label (ইংরেজি নাম)
                                        </label>
                                        <input
                                            id="continue-label-en"
                                            name="continue_label_en"
                                            type="text"
                                            maxLength={60}
                                            value={config.continue_label_en ?? 'Continue'}
                                            disabled={!canUpdate}
                                            onChange={(e) => updateConfigState({ ...config, continue_label_en: e.target.value })}
                                            placeholder="e.g. Continue"
                                            className="w-full rounded text-xs border-gray-300"
                                        />
                                    </div>
                                    <div>
                                        <label htmlFor="continue-label-bn" className="block text-xs font-semibold text-gray-800 mb-1">
                                            Bengali Label (বাংলা নাম)
                                        </label>
                                        <input
                                            id="continue-label-bn"
                                            name="continue_label_bn"
                                            type="text"
                                            maxLength={60}
                                            value={config.continue_label_bn ?? 'চলবে'}
                                            disabled={!canUpdate}
                                            onChange={(e) => updateConfigState({ ...config, continue_label_bn: e.target.value })}
                                            placeholder="e.g. চলবে / পরবর্তী সাক্ষাৎ পর্যন্ত"
                                            className="w-full rounded text-xs border-gray-300 font-bengali"
                                        />
                                    </div>
                                </div>
                            )}
                        </div>
                    </div>

                    {/* Baseline Defaults */}
                    <div className="border-t border-gray-200 pt-4 space-y-3">
                        {config.allow_continue_duration && (
                            <div>
                                <span className="block text-xs font-semibold text-gray-800 mb-1.5">
                                    Baseline Default Duration Mode (নতুন ওষুধের ডিফল্ট মেয়াদ)
                                </span>
                                <div className="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                    <button
                                        type="button"
                                        disabled={!canUpdate}
                                        onClick={() => updateConfigState({ ...config, default_duration_mode: 'days' })}
                                        className={`min-h-[44px] lg:min-h-[36px] px-3 py-2 rounded-lg border text-left text-xs font-semibold transition cursor-pointer disabled:opacity-50 ${
                                            config.default_duration_mode !== 'continue'
                                                ? 'bg-teal-50 border-teal-600 text-teal-950 ring-1 ring-teal-500'
                                                : 'bg-white border-gray-300 text-gray-700 hover:bg-gray-50'
                                        }`}
                                    >
                                        📅 Fixed Days ({config.default_duration_days || 7} Days)
                                    </button>
                                    <button
                                        type="button"
                                        disabled={!canUpdate}
                                        onClick={() => updateConfigState({ ...config, default_duration_mode: 'continue' })}
                                        className={`min-h-[44px] lg:min-h-[36px] px-3 py-2 rounded-lg border text-left text-xs font-semibold transition cursor-pointer disabled:opacity-50 ${
                                            config.default_duration_mode === 'continue'
                                                ? 'bg-teal-50 border-teal-600 text-teal-950 ring-1 ring-teal-500'
                                                : 'bg-white border-gray-300 text-gray-700 hover:bg-gray-50'
                                        }`}
                                    >
                                        ♾️ {config.continue_label_en || 'Continue'} ({config.continue_label_bn || 'চলবে'})
                                    </button>
                                </div>
                            </div>
                        )}

                        <div className="grid grid-cols-1 lg:grid-cols-3 gap-3">
                        <div>
                            <label htmlFor="default-duration-days" className="block text-xs font-semibold text-gray-800 mb-1">
                                Default Duration (Days)
                            </label>
                            <input
                                id="default-duration-days"
                                name="default_duration_days"
                                type="number"
                                min="1"
                                max="365"
                                value={config.default_duration_days}
                                disabled={!canUpdate}
                                onChange={(e) => {
                                    const raw = e.target.value;
                                    updateConfigState({
                                        ...config,
                                        default_duration_days: raw === '' ? '' : parseInt(raw, 10),
                                    });
                                }}
                                className="w-full rounded text-xs border-gray-300 text-center font-mono"
                            />
                            <p className="mt-1 text-[11px] text-gray-600">
                                {config.default_duration_mode === 'continue'
                                    ? 'Fallback fixed days when doctor switches to numeric mode'
                                    : 'Allowed: 1 to 365 whole days'}
                            </p>
                        </div>
                        <div>
                            <label htmlFor="default-dose-qty" className="block text-xs font-semibold text-gray-800 mb-1">
                                Default Dose Quantity
                            </label>
                            <RxDoseQuantityControl
                                id="default-dose-qty"
                                name="default_dose_qty"
                                ariaLabel="Default Dose Quantity"
                                value={config.default_dose_qty}
                                disabled={!canUpdate}
                                showUnitSelect={false}
                                fullWidth={true}
                                defaultStepFallback={5}
                                placeholder="5"
                                onChange={(raw) => {
                                    const nextValue =
                                        raw === ''
                                            ? ''
                                            : raw.endsWith('.') || /\.\d*0$/.test(raw) || Number.isNaN(Number(raw))
                                              ? raw
                                              : parseFloat(raw);
                                    updateConfigState({
                                        ...config,
                                        default_dose_qty: nextValue,
                                    });
                                }}
                            />
                            <p className="mt-1 text-[11px] text-gray-600">
                                Arrows &amp; −/+ step in round figures (1–100); decimals 0.1–100 may be typed manually.
                            </p>
                        </div>
                        <div>
                            <label htmlFor="default-dose-unit" className="block text-xs font-semibold text-gray-800 mb-1">
                                Default Dose Unit
                            </label>
                            <select
                                id="default-dose-unit"
                                name="default_dose_unit"
                                value={config.default_dose_unit}
                                disabled={!canUpdate}
                                onChange={(e) => updateConfigState({ ...config, default_dose_unit: e.target.value })}
                                className="w-full rounded text-xs border-gray-300 pr-8"
                            >
                                {config.dose_units.map((u) => (
                                    <option key={u.key} value={u.key}>
                                        {u.label_en} {u.label_bn && `(${u.label_bn})`}
                                    </option>
                                ))}
                            </select>
                            <p className="mt-1 text-[11px] text-gray-600">Pre-selected when adding new Rx items</p>
                        </div>
                        </div>
                    </div>

                    {practiceType !== 'general_practice' && (
                        <div className="border-t border-gray-200 pt-4 space-y-3">
                            <div className="bg-amber-50/60 border border-amber-200 rounded-lg p-3.5 space-y-3.5">
                                <div className="flex flex-col lg:flex-row lg:items-center justify-between gap-2">
                                    <div>
                                        <h4 className="text-xs font-bold text-amber-950">
                                            Homeopathic Remedy Print &amp; Chamber Coding Policy (হোমিও ঔষধ প্রদর্শন নীতি)
                                        </h4>
                                        <p className="text-[11px] text-amber-900 mt-0.5">
                                            Control whether Homeopathic remedy names print openly or use clean chamber coding.
                                            {' '}<strong>Allopathic medicines ALWAYS remain visible on every prescription.</strong>
                                        </p>
                                    </div>
                                    <span className="inline-flex items-center self-start lg:self-auto px-2.5 py-1 rounded-md bg-white border border-amber-300 text-[11px] font-semibold text-amber-900 shrink-0">
                                        💊 Allopathy: Always Disclosed
                                    </span>
                                </div>

                                <div className="grid grid-cols-1 lg:grid-cols-2 gap-2">
                                    {HOMEO_PRINT_MODES.map((mode) => {
                                        const isActive = (config.homeo_print_mode || 'per_item_mention') === mode.key;
                                        return (
                                            <button
                                                key={mode.key}
                                                type="button"
                                                disabled={!canUpdate}
                                                onClick={() => updateConfigState({ ...config, homeo_print_mode: mode.key })}
                                                className={`min-h-[44px] p-2.5 rounded-lg border text-left transition cursor-pointer disabled:opacity-50 ${
                                                    isActive
                                                        ? 'bg-white border-amber-600 ring-1 ring-amber-500 shadow-2xs'
                                                        : 'bg-white/75 border-gray-300 hover:bg-white'
                                                }`}
                                            >
                                                <div className="text-xs font-bold text-gray-900 flex items-center justify-between gap-2">
                                                    <span>{mode.label}</span>
                                                    {isActive && (
                                                        <span className="text-[10px] px-1.5 py-0.5 rounded bg-amber-100 text-amber-900 font-semibold shrink-0">
                                                            Active
                                                        </span>
                                                    )}
                                                </div>
                                                <div className="text-[11px] font-bengali text-teal-900 mt-0.5">
                                                    {mode.labelBn}
                                                </div>
                                                <div className="text-[11px] text-gray-600 mt-1 leading-snug">
                                                    {mode.description}
                                                </div>
                                            </button>
                                        );
                                    })}
                                </div>

                                <div className="border-t border-amber-200/80 pt-3 space-y-2">
                                    <span className="block text-xs font-bold text-gray-900">
                                        Patient-Facing Representation Style (নাম গোপন রাখলে প্রেসক্রিপশনে যেভাবে দেখাবে)
                                    </span>
                                    <div className="grid grid-cols-1 lg:grid-cols-3 gap-2">
                                        {SECRET_DISPLAY_STYLES.map((styleOpt) => {
                                            const isSelected = (config.secret_display_style || 'smart_form') === styleOpt.key;
                                            return (
                                                <button
                                                    key={styleOpt.key}
                                                    type="button"
                                                    disabled={!canUpdate}
                                                    onClick={() => updateConfigState({ ...config, secret_display_style: styleOpt.key })}
                                                    className={`min-h-[44px] p-2.5 rounded-lg border text-left transition cursor-pointer disabled:opacity-50 ${
                                                        isSelected
                                                            ? 'bg-teal-50/80 border-teal-600 ring-1 ring-teal-500 shadow-2xs'
                                                            : 'bg-white/80 border-gray-300 hover:bg-white'
                                                    }`}
                                                >
                                                    <div className="text-xs font-bold text-gray-900">{styleOpt.label}</div>
                                                    <div className="text-[11px] font-bengali text-teal-900 mt-0.5">{styleOpt.labelBn}</div>
                                                    <div className="text-[11px] font-mono text-gray-700 bg-gray-100/90 px-1.5 py-0.5 rounded mt-1">
                                                        {styleOpt.example}
                                                    </div>
                                                    <div className="text-[11px] text-gray-600 mt-1 leading-snug">{styleOpt.description}</div>
                                                </button>
                                            );
                                        })}
                                    </div>
                                </div>

                                <div className="grid grid-cols-1 lg:grid-cols-2 gap-3 pt-1">
                                    <div>
                                        <label htmlFor="secret-formula-label-en" className="block text-xs font-semibold text-gray-800 mb-1">
                                            Chamber Code Prefix (English — Used by Prefix Style)
                                        </label>
                                        <input
                                            id="secret-formula-label-en"
                                            name="secret_formula_label_en"
                                            type="text"
                                            maxLength={80}
                                            value={config.secret_formula_label_en ?? 'Homoeo Rx'}
                                            disabled={!canUpdate}
                                            onChange={(e) => updateConfigState({ ...config, secret_formula_label_en: e.target.value })}
                                            placeholder="e.g. Homoeo Rx, Medicine, Rx"
                                            className="w-full min-h-[44px] lg:min-h-[34px] py-2 lg:py-1.5 rounded text-xs border-gray-300 bg-white"
                                        />
                                    </div>
                                    <div>
                                        <label htmlFor="secret-formula-label-bn" className="block text-xs font-semibold text-gray-800 mb-1">
                                            Optional Bengali Label (ঐচ্ছিক বাংলা — খালি রাখলে শুধু স্মার্ট নাম দেখাবে)
                                        </label>
                                        <input
                                            id="secret-formula-label-bn"
                                            name="secret_formula_label_bn"
                                            type="text"
                                            maxLength={80}
                                            value={config.secret_formula_label_bn ?? ''}
                                            disabled={!canUpdate}
                                            onChange={(e) => updateConfigState({ ...config, secret_formula_label_bn: e.target.value })}
                                            placeholder="Optional e.g. হোমিও ঔষধ (leave empty to avoid extra text)"
                                            className="w-full min-h-[44px] lg:min-h-[34px] py-2 lg:py-1.5 rounded text-xs border-gray-300 bg-white font-bengali"
                                        />
                                    </div>
                                </div>

                                <label htmlFor="hide-secret-formula-potency" className="flex items-start gap-2.5 cursor-pointer select-none pt-1">
                                    <input
                                        id="hide-secret-formula-potency"
                                        name="hide_secret_formula_potency"
                                        type="checkbox"
                                        checked={config.hide_secret_formula_potency !== undefined ? Boolean(config.hide_secret_formula_potency) : true}
                                        disabled={!canUpdate}
                                        onChange={(e) => updateConfigState({ ...config, hide_secret_formula_potency: e.target.checked })}
                                        className="mt-0.5 rounded border-gray-300 text-amber-700 focus:ring-amber-500"
                                    />
                                    <div>
                                        <span className="block text-xs font-semibold text-gray-900">
                                            Also Hide Potency (30C, 200C, 1M) Under Chamber Coding (পাওয়ার/পটেন্সি গোপন রাখুন)
                                        </span>
                                        <span className="block text-[11px] text-gray-600">
                                            Shows clean dose code and clear timing/dilution instructions without exposing potency ratios.
                                        </span>
                                    </div>
                                </label>

                                <p className="text-[11px] text-amber-900 bg-white/80 border border-amber-200 rounded-md px-2.5 py-2 leading-relaxed">
                                    <strong>Note for Existing PDFs:</strong> Selecting <strong>Chamber-Wide Coded Rx</strong> or <strong>Always Disclose All</strong> applies immediately to every existing and new PDF.
                                    Under <strong>Per-Item</strong> modes, existing visits keep their saved per-item checkbox and any custom chamber code (e.g. <em>Bottle #1</em>).
                                </p>
                            </div>
                        </div>
                    )}

                    {/* Finalized Visit Amendment Reason Length Rules */}
                    <div className="border-t border-gray-200 pt-4 space-y-3">
                        <div className="bg-slate-50 border border-slate-200 rounded-lg p-3.5 space-y-3">
                            <div>
                                <h4 className="text-xs font-bold text-slate-900">
                                    Finalized Visit Amendment Reason Text Length (সংশোধনের কারণ অক্ষর সীমা)
                                </h4>
                                <p className="text-[11px] text-slate-600 mt-0.5">
                                    Configure how many characters doctors must enter when amending a finalized visit (set min to 0 to make it optional).
                                </p>
                            </div>
                            <div className="grid grid-cols-1 lg:grid-cols-2 gap-3">
                                <div>
                                    <label htmlFor="rx-amendment-min-length" className="block text-xs font-semibold text-gray-800 mb-1">
                                        Minimum Characters (0–500)
                                    </label>
                                    <input
                                        id="rx-amendment-min-length"
                                        name="amendment_reason_min_length"
                                        type="number"
                                        min="0"
                                        max="500"
                                        disabled={!canUpdate}
                                        value={config.amendment_reason_min_length ?? 10}
                                        onChange={(e) => {
                                            const raw = e.target.value;
                                            updateConfigState({
                                                ...config,
                                                amendment_reason_min_length: raw === '' ? '' : parseInt(raw, 10),
                                            });
                                        }}
                                        className="w-full min-h-[44px] lg:min-h-[34px] py-2 lg:py-1.5 rounded text-xs border-gray-300 text-center font-mono bg-white"
                                    />
                                </div>
                                <div>
                                    <label htmlFor="rx-amendment-max-length" className="block text-xs font-semibold text-gray-800 mb-1">
                                        Maximum Characters (20–5000)
                                    </label>
                                    <input
                                        id="rx-amendment-max-length"
                                        name="amendment_reason_max_length"
                                        type="number"
                                        min="20"
                                        max="5000"
                                        disabled={!canUpdate}
                                        value={config.amendment_reason_max_length ?? 2000}
                                        onChange={(e) => {
                                            const raw = e.target.value;
                                            updateConfigState({
                                                ...config,
                                                amendment_reason_max_length: raw === '' ? '' : parseInt(raw, 10),
                                            });
                                        }}
                                        className="w-full min-h-[44px] lg:min-h-[34px] py-2 lg:py-1.5 rounded text-xs border-gray-300 text-center font-mono bg-white"
                                    />
                                </div>
                            </div>
                        </div>
                    </div>

                    {canEditClinicSettings && typeof route === 'function' && route().has && route().has('admin.settings.edit') && (
                        <div className="border-t border-gray-200 pt-4">
                            <div className="rounded-lg border border-indigo-200 bg-indigo-50/60 p-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
                                <div>
                                    <h4 className="text-xs font-bold text-indigo-950">
                                        🖋️ Section-Wise Print Font Sizes (প্রেসক্রিপশন ও বিল ফন্ট সাইজ)
                                    </h4>
                                    <p className="text-[11px] text-indigo-900 mt-0.5">
                                        Customize per-section font sizes (Header, Patient/Vitals, Left Notes, Rx Medicine, Directions, Advice/Footer, and A4/80mm Bills).
                                    </p>
                                </div>
                                <Link
                                    href={route('admin.settings.edit', { section: 'print_fonts' })}
                                    className="min-h-[44px] lg:min-h-[34px] px-3.5 py-1.5 rounded-lg bg-indigo-700 hover:bg-indigo-800 text-white text-xs font-semibold shadow-2xs transition inline-flex items-center justify-center shrink-0"
                                >
                                    Customize Print Font Sizes →
                                </Link>
                            </div>
                        </div>
                    )}
                </div>
            )}

            {/* Footer Buttons */}
            <div className="flex flex-wrap items-center justify-between gap-2 pt-4 border-t border-gray-100">
                <div>
                    {hasUnsavedChanges && (
                        <button
                            type="button"
                            onClick={discardStagedChanges}
                            className="min-h-[44px] lg:min-h-[34px] px-3 py-1.5 rounded-lg border border-gray-300 bg-white text-xs font-semibold text-gray-700 hover:bg-gray-50 transition cursor-pointer"
                        >
                            Discard Changes
                        </button>
                    )}
                </div>
                <div className="flex items-center gap-2 ml-auto">
                    {!inline && (
                        <SecondaryButton onClick={onClose} disabled={saving} className="min-h-[44px] sm:min-h-0">
                            Cancel
                        </SecondaryButton>
                    )}
                    <PrimaryButton
                        onClick={saveConfiguration}
                        disabled={!canSave || saving}
                        className="min-h-[44px] lg:min-h-[36px] bg-teal-700 hover:bg-teal-800 focus:bg-teal-800"
                    >
                        {saving ? 'Saving Changes...' : 'Save Configuration'}
                    </PrimaryButton>
                </div>
            </div>

            {/* Sticky Mobile Action Bar for Inline Workstation (< md) */}
            {inline && canSave && (
                <div className="fixed bottom-0 inset-x-0 z-30 border-t border-gray-200 bg-white/95 backdrop-blur-sm px-4 py-2.5 flex items-center justify-between gap-2 md:hidden shadow-lg">
                    <div className="text-xs font-semibold text-gray-800 truncate">
                        {hasUnsavedChanges ? '⚠️ Unsaved edits staged' : 'Ready to save presets'}
                    </div>
                    <button
                        type="button"
                        onClick={saveConfiguration}
                        disabled={saving}
                        className="min-h-[44px] px-4 py-2 rounded-lg bg-teal-700 hover:bg-teal-800 text-white text-xs font-bold uppercase tracking-wider shadow-xs cursor-pointer shrink-0 disabled:opacity-50"
                    >
                        {saving ? 'Saving...' : 'Save Configuration'}
                    </button>
                </div>
            )}

            <ConfirmDialog
                isOpen={Boolean(pendingDelete)}
                title="Delete prescription option?"
                message={`Remove ${pendingDelete?.label ?? 'this option'} from the pending configuration? Save Configuration afterward to apply the change.`}
                confirmLabel="Delete option"
                isDestructive
                onConfirm={confirmDelete}
                onCancel={() => setPendingDelete(null)}
            />
        </div>
    );

    if (inline) {
        return content;
    }

    return (
        <Modal show={isOpen} onClose={onClose} maxWidth="3xl">
            <div className="p-6">{content}</div>
        </Modal>
    );
}
