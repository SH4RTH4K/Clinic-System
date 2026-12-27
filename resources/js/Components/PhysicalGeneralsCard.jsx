import React, { useMemo, useState } from 'react';

const CRAVING_PRESETS = [
    { key: 'sweets', label: 'মিষ্টি (Sweets)' },
    { key: 'salt', label: 'লবণ (Salt)' },
    { key: 'sour', label: 'টক (Sour)' },
    { key: 'spicy', label: 'ঝাল (Spicy)' },
    { key: 'fat', label: 'চর্বি (Fat)' },
    { key: 'meat', label: 'মাংস (Meat)' },
    { key: 'milk', label: 'দুধ (Milk)' },
    { key: 'eggs', label: 'ডিম (Eggs)' },
    { key: 'warm_food', label: 'গরম খাবার (Warm Food)' },
    { key: 'cold_drinks', label: 'ঠান্ডা পানীয় (Cold Drinks)' },
];

const AVERSION_PRESETS = [
    { key: 'meat', label: 'মাংস (Meat)' },
    { key: 'milk', label: 'দুধ (Milk)' },
    { key: 'fat', label: 'চর্বি (Fat)' },
    { key: 'fish', label: 'মাছ (Fish)' },
    { key: 'sweets', label: 'মিষ্টি (Sweets)' },
    { key: 'bread', label: 'রুটি (Bread)' },
    { key: 'spicy', label: 'ঝাল (Spicy)' },
    { key: 'onions', label: 'পেঁয়াজ (Onions)' },
];

const TONGUE_OPTIONS = [
    'Clean & Pink (স্বাভাবিক)',
    'White Coated (সাদা লেপযুক্ত)',
    'Yellow Coated (হলুদ লেপযুক্ত)',
    'Thick Coating (পুরু লেপ)',
    'Mapped Tongue (মানচিত্রবৎ)',
    'Flabby & Indented (দাঁতের দাগযুক্ত)',
    'Red Triangular Tip (লাল অগ্রভাগ)',
];

const SWEAT_OPTIONS = [
    'Profuse (প্রচুর ঘাম)',
    'Scanty / Absent (ঘাম কম/নেই)',
    'Offensive / Sour (দুর্গন্ধযুক্ত)',
    'Staining Yellow (হলদে দাগ ফেলে)',
    'Head Sweat in Sleep (মাথায় ঘাম)',
    'Palms & Soles (হাত-পায়ের তালু)',
    'Night Sweats (রাতে ঘাম)',
];

const HOMEO_MIND_PRESETS = [
    'Anxious / Fear of Death (উদ্বিগ্ন ও মৃত্যুভয়)',
    'Irritable / Impatient (খিটখিটে ও অধৈর্য)',
    'Mild / Yielding / Weeping (নম্র ও সহজে কান্না)',
    'Silent Grief / Brooding (নীরব শোক)',
    'Fear / Panic / Restless (ভয় ও অস্থিরতা)',
    'Fastidious / Perfectionist (খুঁতখুঁতে স্বভাব)',
    'Anticipatory Anxiety (আগাম উৎকণ্ঠা)',
    'Loquacious / Suspicious (অতিরিক্ত বাচাল/সন্দেহপ্রবণ)',
    'Indifferent / Apathetic (উদাসীন ও নিস্তেজ)',
    'Dullness / Forgetful (স্মৃতিশক্তি হ্রাস/জড়তা)',
];

const ALLO_MIND_PRESETS = [
    'Alert & Oriented (স্বাভাবিক ও সচেতন)',
    'Anxious / Worried (মানসিক উদ্বেগ)',
    'Depressed / Low Mood (বিষন্ন মন)',
    'Insomnia / Sleep Deprived (ঘুমের অভাব)',
    'Irritable / Agitated (খিটখিটে/উত্তেজিত)',
    'Lethargic / Fatigued (অবসন্ন ও দুর্বল)',
    'Panic / Acute Stress (তীব্র মানসিক চাপ)',
    'Disoriented / Confused (বিভ্রান্ত/অসংলগ্ন)',
];

const HOMEO_AGGRAVATION_PRESETS = [
    'Cold Air / Draft (ঠান্ডা বাতাস)',
    'Cold Damp Weather (শীতল ও স্যাঁতসেঁতে আবহাওয়া)',
    'Warm Room / Heat (গরম ঘর/তাপ)',
    'Midnight 12-2 AM (গভীর রাত ১২-২টা)',
    'Evening / 4-8 PM (বিকাল ৪-৮টা)',
    'Morning on Waking (সকালে ঘুম থেকে উঠে)',
    'Slightest Motion (সামান্য নড়াচড়ায়)',
    'Rest / Lying Down (বিশ্রাম/শোয়া অবস্থায়)',
    'Sun / Heat of Sun (রোদের তাপ)',
    'Consolation / Sympathy (সান্ত্বনায়)',
    'Rich / Fatty Food (তৈলাক্ত/ভারি খাবার)',
    'Touch / Jar / Noise (স্পর্শ/ঝাঁকুনি/শব্দ)',
];

const ALLO_AGGRAVATION_PRESETS = [
    'Physical Exertion / Walking (হাঁটাচলা/পরিশ্রম)',
    'Lying Flat / Supine (চিত হয়ে শুলে)',
    'Spicy / Fatty / Oily Food (ঝাল-তেল খাবার)',
    'Empty Stomach / Fasting (খালি পেটে)',
    'Dust / Cold Air / Smoke (ধূলা-ধোঁয়া/ঠান্ডা বাতাস)',
    'NSAIDs / Painkillers (ব্যথার ওষুধ সেবনে)',
    'Prolonged Standing / Bending (দাঁড়িয়ে/ঝুঁকে থাকলে)',
    'Night / Late Evening (রাতে বৃদ্ধি)',
    'Emotional Stress (মানসিক চাপ)',
    'Deep Breathing / Coughing (গভীর শ্বাস/কাশিতে)',
];

const HOMEO_AMELIORATION_PRESETS = [
    'Warmth / Hot Drinks (গরম সেঁক/উষ্ণ পানীয়)',
    'Open Cool Air (খোলা ঠান্ডা বাতাস)',
    'Continued Gentle Motion (ধীরে হাঁটাচলা করলে)',
    'Absolute Rest / Quiet (সম্পূর্ণ বিশ্রামে)',
    'Firm Pressure / Bending Double (শক্ত চাপ/সামনে ঝুঁকলে)',
    'Cold Applications (ঠান্ডা পানি/বরফ সেঁক)',
    'After Eating (খাওয়ার পরে)',
    'Profuse Urination / Sweat (প্রস্রাব/ঘামের পরে)',
    'Consolation / Company (সহানুভূতি/সঙ্গ পেলে)',
    'Warm Wrapping / Covering (গরম কাপড় জড়ালে)',
];

const ALLO_AMELIORATION_PRESETS = [
    'Rest / Lying Down (বিশ্রাম নিলে)',
    'Sitting Upright / Propped Up (বসে থাকলে/বালিশ উঁচু করে)',
    'Warmth / Hot Compress (গরম সেঁক দিলে)',
    'Cold Compress / Ice Pack (ঠান্ডা সেঁক দিলে)',
    'After Taking Food (খাবার গ্রহণের পর)',
    'Antacids / PPI (গ্যাস্ট্রিকের ওষুধে)',
    'Bronchodilator / Fresh Air (খোলা বাতাস/ইনহেলারে)',
    'Analgesics / Painkillers (ব্যথার ওষুধে)',
    'Gentle Pressure / Massage (হালকা চাপ বা ম্যাসাজে)',
];

export const normalizeMultiGeneralValue = (val) => {
    if (Array.isArray(val)) {
        return val.map((item) => String(item).trim()).filter(Boolean);
    }
    if (typeof val === 'string') {
        return val
            .split(/[,\n;]+/)
            .map((part) => part.trim())
            .filter(Boolean);
    }
    return [];
};

const TONE_CLASSES = {
    purple: {
        box: 'bg-purple-50/30 border-purple-100',
        label: 'text-purple-950',
        chipActive: 'bg-purple-700 text-white border-purple-700 font-bold shadow-2xs',
        chipIdle: 'bg-white text-gray-700 border-gray-200 hover:bg-purple-50 hover:border-purple-200',
        tag: 'bg-purple-100 text-purple-900 border-purple-300',
        btn: 'bg-purple-700 hover:bg-purple-800 text-white',
    },
    rose: {
        box: 'bg-rose-50/35 border-rose-200/80',
        label: 'text-rose-800',
        chipActive: 'bg-rose-700 text-white border-rose-700 font-bold shadow-2xs',
        chipIdle: 'bg-white text-gray-700 border-gray-200 hover:bg-rose-50 hover:border-rose-200',
        tag: 'bg-rose-100 text-rose-900 border-rose-300',
        btn: 'bg-rose-700 hover:bg-rose-800 text-white',
    },
    emerald: {
        box: 'bg-emerald-50/35 border-emerald-200/80',
        label: 'text-emerald-800',
        chipActive: 'bg-emerald-700 text-white border-emerald-700 font-bold shadow-2xs',
        chipIdle: 'bg-white text-gray-700 border-gray-200 hover:bg-emerald-50 hover:border-emerald-200',
        tag: 'bg-emerald-100 text-emerald-900 border-emerald-300',
        btn: 'bg-emerald-700 hover:bg-emerald-800 text-white',
    },
    sky: {
        box: 'bg-sky-50/40 border-sky-200/80',
        label: 'text-sky-900',
        chipActive: 'bg-sky-700 text-white border-sky-700 font-bold shadow-2xs',
        chipIdle: 'bg-white text-gray-700 border-gray-200 hover:bg-sky-50 hover:border-sky-200',
        tag: 'bg-sky-100 text-sky-900 border-sky-300',
        btn: 'bg-sky-700 hover:bg-sky-800 text-white',
    },
};

function MultiSelectTagField({
    label,
    badge,
    presets = [],
    value = [],
    onChange,
    placeholder = 'Select preset or type custom note...',
    tone = 'purple',
}) {
    const [customText, setCustomText] = useState('');
    const [selectedDropdown, setSelectedDropdown] = useState('');
    const selectedItems = useMemo(() => normalizeMultiGeneralValue(value), [value]);
    const styles = TONE_CLASSES[tone] || TONE_CLASSES.purple;

    const addItem = (raw) => {
        const clean = String(raw || '').trim();
        if (!clean || selectedItems.includes(clean)) {
            return;
        }
        onChange([...selectedItems, clean]);
    };

    const toggleItem = (item) => {
        if (selectedItems.includes(item)) {
            onChange(selectedItems.filter((i) => i !== item));
        } else {
            onChange([...selectedItems, item]);
        }
    };

    const handleDropdownChange = (e) => {
        const picked = e.target.value;
        if (!picked) return;
        addItem(picked);
        setSelectedDropdown('');
    };

    const handleAddCustom = () => {
        if (!customText.trim()) return;
        addItem(customText);
        setCustomText('');
    };

    const remainingPresets = presets.filter((p) => !selectedItems.includes(p));

    return (
        <div className={`p-3 rounded-xl border space-y-2.5 ${styles.box}`}>
            <div className="flex flex-wrap items-center justify-between gap-2">
                <label className={`text-xs font-bold uppercase tracking-wider flex items-center gap-1.5 ${styles.label}`}>
                    {badge && <span>{badge}</span>}
                    <span>{label}</span>
                </label>
                {selectedItems.length > 0 && (
                    <span className="text-[10px] font-bold px-2 py-0.5 rounded-full bg-white border border-gray-200 text-gray-700">
                        {selectedItems.length} selected
                    </span>
                )}
            </div>

            {/* Selected Tag Badges */}
            {selectedItems.length > 0 && (
                <div className="flex flex-wrap gap-1.5 bg-white/80 p-2 rounded-lg border border-gray-200/80">
                    {selectedItems.map((item) => (
                        <button
                            key={item}
                            type="button"
                            onClick={() => toggleItem(item)}
                            className={`inline-flex items-center gap-1 px-2.5 py-1 rounded-md text-[11px] font-semibold border transition cursor-pointer ${styles.tag}`}
                            title="Click to remove"
                        >
                            <span>{item}</span>
                            <span className="opacity-70 hover:opacity-100 font-bold">×</span>
                        </button>
                    ))}
                </div>
            )}

            {/* Quick Select Dropdown + Custom Add */}
            <div className="grid grid-cols-1 sm:grid-cols-2 gap-2">
                <select
                    value={selectedDropdown}
                    onChange={handleDropdownChange}
                    className="w-full text-xs rounded-lg border-gray-300 py-2 px-2.5 bg-white focus:border-primary-500 focus:ring-primary-500"
                >
                    <option value="">-- Quick Add from List --</option>
                    {remainingPresets.map((opt) => (
                        <option key={opt} value={opt}>
                            {opt}
                        </option>
                    ))}
                </select>

                <div className="flex items-center gap-1.5">
                    <input
                        type="text"
                        value={customText}
                        onChange={(e) => setCustomText(e.target.value)}
                        onKeyDown={(e) => {
                            if (e.key === 'Enter') {
                                e.preventDefault();
                                handleAddCustom();
                            }
                        }}
                        placeholder={placeholder}
                        className="flex-1 min-w-0 text-xs rounded-lg border-gray-300 py-2 px-2.5 bg-white focus:border-primary-500 focus:ring-primary-500"
                    />
                    <button
                        type="button"
                        onClick={handleAddCustom}
                        className={`px-3 py-2 rounded-lg text-xs font-bold transition cursor-pointer shrink-0 ${styles.btn}`}
                    >
                        + Add
                    </button>
                </div>
            </div>

            {/* Tap-to-Select Multi-Select Chips */}
            <div className="flex flex-wrap gap-1.5">
                {presets.map((item) => {
                    const isSelected = selectedItems.includes(item);
                    return (
                        <button
                            type="button"
                            key={item}
                            onClick={() => toggleItem(item)}
                            className={`px-2.5 py-1.5 rounded-lg text-xs transition cursor-pointer border text-left ${
                                isSelected ? styles.chipActive : styles.chipIdle
                            }`}
                        >
                            {isSelected ? '✓ ' : '+ '}
                            {item}
                        </button>
                    );
                })}
            </div>
        </div>
    );
}

export default function PhysicalGeneralsCard({
    physicalGenerals = {},
    onChange,
    practiceType = 'homeopathy',
}) {
    const [isOpen, setIsOpen] = useState(true);
    const pg = physicalGenerals || {};

    const isAllopathyOnly = practiceType === 'general_practice' || practiceType === 'allopathy';
    const isDualMode = practiceType === 'integrative_dual';

    const mindPresets = useMemo(() => {
        if (isAllopathyOnly) return ALLO_MIND_PRESETS;
        if (isDualMode) return Array.from(new Set([...HOMEO_MIND_PRESETS, ...ALLO_MIND_PRESETS]));
        return HOMEO_MIND_PRESETS;
    }, [isAllopathyOnly, isDualMode]);

    const aggravationPresets = useMemo(() => {
        if (isAllopathyOnly) return ALLO_AGGRAVATION_PRESETS;
        if (isDualMode) return Array.from(new Set([...HOMEO_AGGRAVATION_PRESETS, ...ALLO_AGGRAVATION_PRESETS]));
        return HOMEO_AGGRAVATION_PRESETS;
    }, [isAllopathyOnly, isDualMode]);

    const ameliorationPresets = useMemo(() => {
        if (isAllopathyOnly) return ALLO_AMELIORATION_PRESETS;
        if (isDualMode) return Array.from(new Set([...HOMEO_AMELIORATION_PRESETS, ...ALLO_AMELIORATION_PRESETS]));
        return HOMEO_AMELIORATION_PRESETS;
    }, [isAllopathyOnly, isDualMode]);

    const handleFieldChange = (field, val) => {
        onChange({ ...pg, [field]: val });
    };

    const toggleArrayItem = (field, item) => {
        const currentList = Array.isArray(pg[field]) ? pg[field] : [];
        const exists = currentList.includes(item);
        const updated = exists ? currentList.filter((i) => i !== item) : [...currentList, item];
        onChange({ ...pg, [field]: updated });
    };

    const cravings = Array.isArray(pg.food_cravings) ? pg.food_cravings : [];
    const aversions = Array.isArray(pg.food_aversions) ? pg.food_aversions : [];

    const selectedMindCount = normalizeMultiGeneralValue(pg.mind_disposition).length;
    const selectedAggCount = normalizeMultiGeneralValue(pg.modalities_aggravation).length;
    const selectedAmelCount = normalizeMultiGeneralValue(pg.modalities_amelioration).length;

    return (
        <div
            className={`bg-white rounded-xl shadow-xs overflow-hidden border ${
                isAllopathyOnly ? 'border-sky-200' : 'border-purple-200'
            }`}
        >
            <div
                onClick={() => setIsOpen(!isOpen)}
                className={`px-4 sm:px-5 py-3 border-b flex items-center justify-between gap-2 cursor-pointer transition select-none ${
                    isAllopathyOnly
                        ? 'bg-sky-50/80 border-sky-200 hover:bg-sky-100/70'
                        : 'bg-purple-50/80 border-purple-200 hover:bg-purple-100/70'
                }`}
            >
                <div className="flex items-center gap-2 min-w-0 flex-wrap">
                    <span
                        className={`w-6 h-6 rounded-full flex items-center justify-center font-bold text-xs shrink-0 ${
                            isAllopathyOnly ? 'bg-sky-200 text-sky-900' : 'bg-purple-200 text-purple-800'
                        }`}
                    >
                        {isAllopathyOnly ? '🩺' : '🌿'}
                    </span>
                    <h3 className={`text-sm font-bold ${isAllopathyOnly ? 'text-sky-950' : 'text-purple-950'}`}>
                        {isAllopathyOnly
                            ? 'Clinical Mental Status & Symptom Modifiers'
                            : 'Homeopathic Physical Generals & Modalities'}
                    </h3>
                    <span className={`text-xs font-medium ${isAllopathyOnly ? 'text-sky-700' : 'text-purple-700'}`}>
                        {isAllopathyOnly
                            ? '(মানসিক অবস্থা ও রোগ হ্রাস-বৃদ্ধির কারণ)'
                            : '(ধাতুগত লক্ষণ, কাতরতা ও হ্রাস-বৃদ্ধি)'}
                    </span>
                </div>
                <div className={`flex items-center gap-2 text-xs font-semibold shrink-0 ${isAllopathyOnly ? 'text-sky-700' : 'text-purple-700'}`}>
                    {!isAllopathyOnly && pg.thermal_state && (
                        <span className="hidden sm:inline-block bg-white px-2 py-0.5 rounded-full border border-purple-300 font-bold uppercase text-[10px]">
                            {pg.thermal_state === 'chilly' && '❄️ Chilly'}
                            {pg.thermal_state === 'hot' && '🔥 Hot'}
                            {pg.thermal_state === 'ambithermal' && '⚖️ Ambithermal'}
                        </span>
                    )}
                    {(selectedMindCount + selectedAggCount + selectedAmelCount) > 0 && (
                        <span className="hidden sm:inline-block bg-white px-2 py-0.5 rounded-full border border-gray-200 text-[10px] font-bold text-gray-700">
                            {selectedMindCount + selectedAggCount + selectedAmelCount} tags
                        </span>
                    )}
                    <span>{isOpen ? '▲ Hide' : '▼ Show'}</span>
                </div>
            </div>

            {isOpen && (
                <div className="p-4 sm:p-5 space-y-4">
                    {/* Homeopathic Constitutional Rows (Hidden in Pure Allopathy Mode) */}
                    {!isAllopathyOnly && (
                        <>
                            {/* Row 1: Thermal State & Thirst */}
                            <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                                {/* Thermal State */}
                                <div className="bg-purple-50/30 p-3 rounded-xl border border-purple-100 space-y-2">
                                    <label className="block text-xs font-bold text-purple-950 uppercase tracking-wider">
                                        Thermal State (শীত-উষ্ণ কাতরতা)
                                    </label>
                                    <div className="grid grid-cols-1 sm:grid-cols-3 gap-2">
                                        {[
                                            { key: 'chilly', label: '❄️ Chilly (শীতকাতর)', desc: 'Cannot tolerate cold' },
                                            { key: 'hot', label: '🔥 Hot (উষ্ণকাতর)', desc: 'Cannot tolerate heat' },
                                            { key: 'ambithermal', label: '⚖️ Ambithermal (উভয়কাতর)', desc: 'Sensitive to both' },
                                        ].map((t) => {
                                            const isSelected = pg.thermal_state === t.key;
                                            return (
                                                <button
                                                    type="button"
                                                    key={t.key}
                                                    onClick={() => handleFieldChange('thermal_state', isSelected ? null : t.key)}
                                                    className={`p-2.5 rounded-lg text-xs text-center border transition cursor-pointer flex flex-col items-center justify-center gap-0.5 ${
                                                        isSelected
                                                            ? 'bg-purple-700 text-white font-bold border-purple-700 shadow-xs'
                                                            : 'bg-white text-gray-700 hover:bg-purple-50 border-gray-200'
                                                    }`}
                                                >
                                                    <span className="font-bold">{t.label}</span>
                                                    <span className={`text-[10px] ${isSelected ? 'text-purple-200' : 'text-gray-400'}`}>
                                                        {t.desc}
                                                    </span>
                                                </button>
                                            );
                                        })}
                                    </div>
                                </div>

                                {/* Thirst */}
                                <div className="bg-purple-50/30 p-3 rounded-xl border border-purple-100 space-y-2">
                                    <label className="block text-xs font-bold text-purple-950 uppercase tracking-wider">
                                        Thirst (পিপাসা)
                                    </label>
                                    <div className="flex flex-wrap gap-1.5">
                                        {[
                                            'Thirsty (প্রচণ্ড পিপাসা)',
                                            'Thirstless (পিপাসাহীন)',
                                            'Small quantity frequently (অল্প পানি বারবার)',
                                            'Large quantity infrequently (বেশি পানি দেরিতে)',
                                            'Desires Cold Drinks (ঠান্ডা পানি চায়)',
                                            'Desires Warm Drinks (গরম পানি চায়)',
                                        ].map((th) => {
                                            const isSelected = pg.thirst === th;
                                            return (
                                                <button
                                                    type="button"
                                                    key={th}
                                                    onClick={() => handleFieldChange('thirst', isSelected ? '' : th)}
                                                    className={`px-2.5 py-1.5 rounded-lg text-xs transition cursor-pointer border ${
                                                        isSelected
                                                            ? 'bg-purple-700 text-white font-bold border-purple-700'
                                                            : 'bg-white text-gray-700 hover:bg-purple-50 border-gray-200'
                                                    }`}
                                                >
                                                    {isSelected ? '✓ ' : '+ '}
                                                    {th}
                                                </button>
                                            );
                                        })}
                                    </div>
                                </div>
                            </div>

                            {/* Row 2: Food Cravings & Aversions */}
                            <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div className="bg-purple-50/30 p-3 rounded-xl border border-purple-100 space-y-2">
                                    <label className="block text-xs font-bold text-purple-950 uppercase tracking-wider">
                                        Food Cravings / Desires (খাবারে তীব্র রুচি / আকাঙ্ক্ষা)
                                    </label>
                                    <div className="flex flex-wrap gap-1.5">
                                        {CRAVING_PRESETS.map((cr) => {
                                            const isSelected = cravings.includes(cr.label);
                                            return (
                                                <button
                                                    type="button"
                                                    key={cr.key}
                                                    onClick={() => toggleArrayItem('food_cravings', cr.label)}
                                                    className={`px-2.5 py-1.5 rounded-lg text-xs transition cursor-pointer border ${
                                                        isSelected
                                                            ? 'bg-purple-700 text-white font-bold border-purple-700'
                                                            : 'bg-white text-gray-700 hover:bg-purple-50 border-gray-200'
                                                    }`}
                                                >
                                                    {isSelected ? '✓ ' : '+ '}
                                                    {cr.label}
                                                </button>
                                            );
                                        })}
                                    </div>
                                </div>

                                <div className="bg-purple-50/30 p-3 rounded-xl border border-purple-100 space-y-2">
                                    <label className="block text-xs font-bold text-purple-950 uppercase tracking-wider">
                                        Food Aversions (অরুচি / বিতৃষ্ণা)
                                    </label>
                                    <div className="flex flex-wrap gap-1.5">
                                        {AVERSION_PRESETS.map((av) => {
                                            const isSelected = aversions.includes(av.label);
                                            return (
                                                <button
                                                    type="button"
                                                    key={av.key}
                                                    onClick={() => toggleArrayItem('food_aversions', av.label)}
                                                    className={`px-2.5 py-1.5 rounded-lg text-xs transition cursor-pointer border ${
                                                        isSelected
                                                            ? 'bg-rose-700 text-white font-bold border-rose-700'
                                                            : 'bg-white text-gray-700 hover:bg-rose-50 border-gray-200'
                                                    }`}
                                                >
                                                    {isSelected ? '✕ ' : '+ '}
                                                    {av.label}
                                                </button>
                                            );
                                        })}
                                    </div>
                                </div>
                            </div>

                            {/* Row 3: Tongue, Sweat, Sleep & Dreams */}
                            <div className="grid grid-cols-1 md:grid-cols-3 gap-4">
                                <div className="space-y-1.5">
                                    <label className="block text-xs font-bold text-gray-700 uppercase tracking-wider">
                                        Tongue (জিহ্বা)
                                    </label>
                                    <select
                                        value={pg.tongue || ''}
                                        onChange={(e) => handleFieldChange('tongue', e.target.value)}
                                        className="w-full text-xs rounded-lg border-gray-300 py-2 focus:border-purple-500 focus:ring-purple-500 bg-white"
                                    >
                                        <option value="">-- Select Tongue Observation --</option>
                                        {TONGUE_OPTIONS.map((t) => (
                                            <option key={t} value={t}>{t}</option>
                                        ))}
                                    </select>
                                </div>

                                <div className="space-y-1.5">
                                    <label className="block text-xs font-bold text-gray-700 uppercase tracking-wider">
                                        Perspiration / Sweat (ঘাম)
                                    </label>
                                    <select
                                        value={pg.sweat || ''}
                                        onChange={(e) => handleFieldChange('sweat', e.target.value)}
                                        className="w-full text-xs rounded-lg border-gray-300 py-2 focus:border-purple-500 focus:ring-purple-500 bg-white"
                                    >
                                        <option value="">-- Select Perspiration Type --</option>
                                        {SWEAT_OPTIONS.map((s) => (
                                            <option key={s} value={s}>{s}</option>
                                        ))}
                                    </select>
                                </div>

                                <div className="space-y-1.5">
                                    <label className="block text-xs font-bold text-gray-700 uppercase tracking-wider">
                                        Sleep &amp; Dreams (ঘুম ও স্বপ্ন)
                                    </label>
                                    <input
                                        type="text"
                                        placeholder="Sound sleep, insomnia, scary dreams..."
                                        value={pg.sleep_dreams || ''}
                                        onChange={(e) => handleFieldChange('sleep_dreams', e.target.value)}
                                        className="w-full text-xs rounded-lg border-gray-300 py-2 px-2.5 focus:border-purple-500 focus:ring-purple-500 bg-white"
                                    />
                                </div>
                            </div>
                        </>
                    )}

                    {/* Multi-Select Mind / Mental Status (Both Homeopathy & Allopathy) */}
                    <MultiSelectTagField
                        label={
                            isAllopathyOnly
                                ? 'Mood & Mental Status (মানসিক অবস্থা)'
                                : 'Mind & Disposition (মানসিক লক্ষণ)'
                        }
                        badge="🧠"
                        presets={mindPresets}
                        value={pg.mind_disposition}
                        onChange={(items) => handleFieldChange('mind_disposition', items)}
                        placeholder={
                            isAllopathyOnly
                                ? 'Custom mood / mental status note...'
                                : 'Custom mental symptom / disposition...'
                        }
                        tone={isAllopathyOnly ? 'sky' : 'purple'}
                    />

                    {/* Multi-Select Modalities: Aggravation (<) & Amelioration (>) (Both Homeopathy & Allopathy) */}
                    <div className="grid grid-cols-1 xl:grid-cols-2 gap-4">
                        <MultiSelectTagField
                            label={
                                isAllopathyOnly
                                    ? 'Aggravating / Triggering Factors (কিসে রোগ বাড়ে)'
                                    : 'Modalities: Aggravation (কিসে রোগ বাড়ে)'
                            }
                            badge="<"
                            presets={aggravationPresets}
                            value={pg.modalities_aggravation}
                            onChange={(items) => handleFieldChange('modalities_aggravation', items)}
                            placeholder="Add custom aggravating factor..."
                            tone="rose"
                        />

                        <MultiSelectTagField
                            label={
                                isAllopathyOnly
                                    ? 'Relieving / Alleviating Factors (কিসে আরাম বোধ হয়)'
                                    : 'Modalities: Amelioration (কিসে আরাম বোধ হয়)'
                            }
                            badge=">"
                            presets={ameliorationPresets}
                            value={pg.modalities_amelioration}
                            onChange={(items) => handleFieldChange('modalities_amelioration', items)}
                            placeholder="Add custom relieving factor..."
                            tone="emerald"
                        />
                    </div>
                </div>
            )}
        </div>
    );
}
