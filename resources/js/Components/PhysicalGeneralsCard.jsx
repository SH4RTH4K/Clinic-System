import React, { useMemo, useState } from 'react';

export const THERMAL_STATE_OPTIONS = [
    { key: 'chilly', label: '❄️ Chilly (শীতকাতর)', desc: 'Cannot tolerate cold / drafts' },
    { key: 'hot', label: '🔥 Hot (উষ্ণকাতর)', desc: 'Cannot tolerate heat / warm room' },
    { key: 'ambithermal', label: '⚖️ Ambithermal (উভয়কাতর)', desc: 'Sensitive to both heat & cold' },
    { key: 'chilly_open_air', label: '🌬️ Chilly + Craves Open Air', desc: 'Chilly body yet desires fresh air' },
    { key: 'hot_head_cold_feet', label: '🌡️ Hot Head, Cold Feet', desc: 'Congested warm head, cold limbs' },
    { key: 'variable_normal', label: '✅ Balanced / Variable (স্বাভাবিক)', desc: 'No marked thermal extremity' },
];

export const resolveThermalOption = (key) => (
    THERMAL_STATE_OPTIONS.find((item) => item.key === key) || null
);

const THIRST_PRESETS = [
    'Extreme / Unquenchable Thirst (প্রচণ্ড অদম্য পিপাসা)',
    'Thirsty (স্বাভাবিক/বেশি পিপাসা)',
    'Thirstless (পিপাসাহীন)',
    'Dry Mouth Yet Thirstless (মুখ শুষ্ক কিন্তু পিপাসা নেই)',
    'Small Sips Frequently (অল্প পানি ঘন ঘন)',
    'Large Quantities Infrequently (বেশি পানি দেরিতে)',
    'Craves Ice-Cold Water (বরফ-ঠান্ডা পানি চায়)',
    'Desires Warm / Hot Drinks (গরম পানীয় চায়)',
    'Thirsty Only During Chill / Fever (শুধু শীত বা জ্বরের সময় পিপাসা)',
    'Thirsty After Sweat / Night Only (ঘামের পর বা শুধু রাতে পিপাসা)',
    'Water Feels Heavy / Immediately Vomited (পানি খেলে পেটে ভার বা বমি)',
    'Craves Acidic / Lemonade / Sparkling Drinks (টক বা লেবু পানীয় চায়)',
];

const CRAVING_PRESETS = [
    'মিষ্টি (Sweets)',
    'লবণ (Salt)',
    'টক (Sour)',
    'ঝাল (Spicy)',
    'চর্বি (Fat)',
    'মাংস (Meat)',
    'দুধ (Milk)',
    'ডিম (Eggs)',
    'গরম খাবার (Warm Food)',
    'ঠান্ডা পানীয় (Cold Drinks)',
    'বরফ / আইসক্রিম (Ice / Ice Cream)',
    'আচার / ভিনেগার / লেবু (Pickles / Vinegar)',
    'চা / কফি (Tea / Coffee)',
    'মাছ / শুঁটকি (Fish)',
    'ভাজা ও মচমচে খাবার (Fried / Crisp Food)',
    'রসালো ফল (Juicy Fruits)',
    'মাখন ও পনির (Butter / Cheese)',
    'রুটি ও শর্করা (Bread / Starch)',
    'চক / মাটি / কয়লা [পাইকা] (Chalk / Earth / Charcoal)',
    'তিতা বা নেশাজাতীয় পানীয় (Bitter Drinks / Stimulants)',
];

const AVERSION_PRESETS = [
    'মাংস (Meat)',
    'দুধ (Milk)',
    'চর্বি (Fat)',
    'মাছ (Fish)',
    'মিষ্টি (Sweets)',
    'রুটি (Bread)',
    'ঝাল (Spicy)',
    'পেঁয়াজ (Onions)',
    'পানি / তরল পানীয় (Water / Fluids)',
    'গরম বা রান্না করা খাবার (Hot / Cooked Food)',
    'ডিম (Eggs)',
    'লবণ (Salt)',
    'টক খাবার (Sour / Acidic Food)',
    'কফি / চা (Coffee / Tea)',
    'ফল ও শাকসবজি (Fruits / Vegetables)',
    'খাবারের গন্ধে বমি ভাব (Smell / Sight of Food Agg.)',
    'মায়ের দুধ [শিশুদের] (Mother\'s Milk [Infants])',
];

const TONGUE_OPTIONS = [
    'Clean & Pink (স্বাভাবিক)',
    'White Coated (সাদা লেপযুক্ত)',
    'Yellow Coated (হলুদ লেপযুক্ত)',
    'Thick Coating (পুরু লেপ)',
    'Mapped Tongue (মানচিত্রবৎ)',
    'Flabby & Indented (দাঁতের দাগযুক্ত)',
    'Red Triangular Tip (লাল অগ্রভাগ)',
    'Dry, Hard & Cracked (শুষ্ক ও ফাটা জিহ্বা)',
    'Beefy Red & Glazed (লাল ও চকচকে)',
    'Clean Red Tip with Coated Base (অগ্রভাগ লাল, গোড়ায় লেপ)',
    'Tremulous / Difficult to Protrude (কাঁপা ও বের করতে কষ্ট)',
    'Black / Dark Brownish Coating (কালো বা বাদামী লেপ)',
    'Strawberry Tongue / Prominent Papillae (স্ট্রবেরি জিহ্বা)',
    'Aphthae / Ulcerated Tongue (জিহ্বায় ঘা/ক্ষত)',
    'Swollen & Pale (ফোলা ও ফ্যাকাশে)',
    'One-Sided Lateral Coating (একপাশে লেপযুক্ত)',
];

const SWEAT_OPTIONS = [
    'Profuse (প্রচুর ঘাম)',
    'Scanty / Absent (ঘাম কম/নেই)',
    'Offensive / Sour (দুর্গন্ধযুক্ত/টক)',
    'Staining Yellow (হলদে দাগ ফেলে)',
    'Head Sweat in Sleep (ঘুমে মাথায় ঘাম)',
    'Palms & Soles (হাত-পায়ের তালু)',
    'Night Sweats (রাতে ঘাম)',
    'Cold Clammy Sweat (ঠান্ডা আঠালো ঘাম)',
    'Warm / Hot Sweat (গরম ঘাম)',
    'Sweat Relieves Complaints (ঘামলে উপশম হয়)',
    'Sweat Aggravates / Weakens (ঘামলে রোগ বাড়ে/দুর্বলতা)',
    'One-Sided / Unilateral Sweat (শরীরের একপাশে ঘাম)',
    'Forehead / Face Cold Sweat (কপালে ঠান্ডা ঘাম)',
    'Axillae / Groin Offensive (বগল ও কুঁচকিতে দুর্গন্ধ)',
    'Foot Sweat Offensive / Excoriating (পায়ে দুর্গন্ধ ও ক্ষতকারী ঘাম)',
    'Greasy / Oily Sweat (তৈলাক্ত ঘাম)',
];

const HOMEO_SLEEP_PRESETS = [
    'Sound & Refreshing Sleep (স্বাভাবিক প্রশান্ত ঘুম)',
    'Sleeplessness / Insomnia (অনিদ্রা)',
    'Wakes 2-4 AM Unable to Sleep (রাত ২-৪টায় ঘুম ভেঙে যাওয়া)',
    'Unrefreshing / Wakes Exhausted (ঘুম থেকে উঠে ক্লান্তি)',
    'Sleepy by Day, Sleepless at Night (দিনে তন্দ্রা, রাতে ঘুম নেই)',
    'Starting / Jerking in Sleep (ঘুমে চমকে বা কেঁপে ওঠা)',
    'Grinding Teeth / Talking in Sleep (ঘুমে দাঁত কিড়মিড়/কথা বলা)',
    'Sleeps on Abdomen / Knee-Chest (উপুড় হয়ে ঘুমানো)',
    'Drowsy / Comatose Heavy Sleep (গভীর তন্দ্রাচ্ছন্ন ভাব)',
    'Frightful Nightmares / Terror (ভয়ঙ্কর দুঃস্বপ্ন দেখে চিৎকার)',
    'Dreams of Snakes / Animals (সাপ বা হিংস্র প্রাণীর স্বপ্ন)',
    'Dreams of Dead People / Graves (মৃত ব্যক্তি বা কবরের স্বপ্ন)',
    'Dreams of Falling / Flying (উঁচু থেকে পড়ে যাওয়ার স্বপ্ন)',
    'Dreams of Water / Drowning / Fire (পানি বা আগুনের স্বপ্ন)',
    'Dreams of Daily Business / Unfinished Work (দৈনন্দিন কাজের স্বপ্ন)',
    'Wakes with Palpitation / Anxiety (বুক ধড়ফড়ানি নিয়ে ঘুম ভাঙে)',
];

const ALLO_SLEEP_PRESETS = [
    'Normal Sound Sleep 6-8 Hrs (স্বাভাবিক ৬-৮ ঘণ্টা ঘুম)',
    'Difficulty Falling Asleep / Initial Insomnia (ঘুম আসতে দেরি হওয়া)',
    'Frequent Night Awakenings (রাতে বারবার ঘুম ভেঙে যাওয়া)',
    'Early Morning Awakening (ভোরের আগেই ঘুম ভেঙে যাওয়া)',
    'Non-Restorative / Wakes Fatigued (ঘুমের পরও ক্লান্তি থাকা)',
    'Loud Snoring / Suspected Sleep Apnea (নাক ডাকা / শ্বাস আটকে যাওয়া)',
    'Excessive Daytime Sleepiness (দিনে অতিরিক্ত ঘুমভাব)',
    'Nightmares / Vivid Disturbing Dreams (ভয়াবহ দুঃস্বপ্ন)',
    'Shift-Work / Circadian Disruption (অনিয়মিত ঘুমের সময়সূচী)',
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
    'Disappointed Love / Emotional Shock (মানসিক আঘাত/ব্যর্থতা)',
    'Consolation Aggravates / Weeps Alone (সান্ত্বনায় বাড়ে, একা কাঁদে)',
    'Craves Company / Fear of Being Alone (সঙ্গপ্রিয়, একাকী থাকতে ভয়)',
    'Obstinate / Headstrong / Defiant (একগুঁয়ে ও জেদি স্বভাব)',
    'Jealous / Revengeful (ঈর্ষাপরায়ণ ও প্রতিহিংসাপরায়ণ)',
    'Hurried / Time Passes Slowly (তাড়াহুড়ো ও অস্থির সময়বোধ)',
    'Lacks Self-Confidence / Fear of Failure (আত্মবিশ্বাসের অভাব)',
    'Sensitive to Noise, Light or Music (শব্দ, আলো বা গানে অতিসংবেদনশীল)',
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
    'Health Anxiety / Somatic Concern (অসুস্থতা নিয়ে অতিরিক্ত ভীতি)',
    'Work / Academic Burnout (কর্মক্ষেত্র বা পড়াশোনার অবসাদ)',
    'Postpartum / Hormonal Mood Swing (হরমোনজনিত মনমেজাজ পরিবর্তন)',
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
    'Before & During Menses (মাসিকের আগে ও চলাকালীন)',
    'Suppression of Discharges / Skin (স্রাব বা চর্মরোগ চাপা পড়া)',
    'Weather / Season Change (আবহাওয়া বা ঋতু পরিবর্তনে)',
    'Empty Stomach / Fasting (খালি পেটে)',
    'Cold Drinks / Ice Cream (ঠান্ডা পানীয়/আইসক্রিম)',
    'After Sleep (ঘুমের পরে)',
    'Night / Warmth of Bed (রাতে ও বিছানার গরমে)',
    'Sexual Excess / Fluid Loss (দুর্বলতা/রসক্ষয়ের পর)',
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
    'Morning Stiffness > 30 Mins (সকালে জয়েন্ট শক্ত হয়ে থাকা)',
    'Sunlight / UV Exposure (রোদে গেলে বৃদ্ধি)',
    'Alcohol / Smoking / Caffeine (ধূমপান/কফি/অ্যালকোহলে)',
    'Heavy Lifting / Strain (ভারি জিনিস তোলায়)',
    'Immediately After Meals (খাওয়ার সাথে সাথে বৃদ্ধি)',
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
    'Slow Gentle Walking (ধীরে ধীরে হাঁটলে)',
    'Heat of Stove / Wrapping Head (আগুনের তাপ/মাথা বাঁধলে)',
    'Holding Cold Water in Mouth (মুখে ঠান্ডা পানি ধরে রাখলে)',
    'Lying on Painful Side / Tight Bandage (আক্রান্ত পাশে শুলে/শক্ত বাঁধনে)',
    'Dark Quiet Room / Closing Eyes (অন্ধকার শান্ত ঘরে চোখ বন্ধ রাখলে)',
    'Loosening Tight Clothing (ঢিলেঢালা কাপড় পরলে)',
    'Eruption or Discharge Appearing (দানা বা স্রাব বের হলে)',
    'Motion of Carriage / Music (যানবাহনের গতি বা গানে)',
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
    'Hydration / Fluid Intake (পর্যাপ্ত পানি পানে)',
    'Elevation of Limb (পা বা হাত উঁচু করে রাখলে)',
    'Physiotherapy / Stretching (ব্যায়াম ও স্ট্রেচিং করলে)',
    'Topical Balm / Moisturizer (মলম বা ময়েশ্চারাইজারে)',
    'Steam Inhalation (গরম পানির ভাপ নিলে)',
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
    indigo: {
        box: 'bg-indigo-50/35 border-indigo-200/80',
        label: 'text-indigo-950',
        chipActive: 'bg-indigo-700 text-white border-indigo-700 font-bold shadow-2xs',
        chipIdle: 'bg-white text-gray-700 border-gray-200 hover:bg-indigo-50 hover:border-indigo-200',
        tag: 'bg-indigo-100 text-indigo-900 border-indigo-300',
        btn: 'bg-indigo-700 hover:bg-indigo-800 text-white',
    },
    amber: {
        box: 'bg-amber-50/35 border-amber-200/80',
        label: 'text-amber-950',
        chipActive: 'bg-amber-700 text-white border-amber-700 font-bold shadow-2xs',
        chipIdle: 'bg-white text-gray-700 border-gray-200 hover:bg-amber-50 hover:border-amber-200',
        tag: 'bg-amber-100 text-amber-900 border-amber-300',
        btn: 'bg-amber-700 hover:bg-amber-800 text-white',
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
    removePrefix = '✓ ',
    initialChipLimit = 8,
}) {
    const [customText, setCustomText] = useState('');
    const [selectedDropdown, setSelectedDropdown] = useState('');
    const [showAllChips, setShowAllChips] = useState(false);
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
    const displayedChips = showAllChips || presets.length <= initialChipLimit
        ? presets
        : presets.slice(0, initialChipLimit);
    const hiddenChipCount = Math.max(0, presets.length - displayedChips.length);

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
                <div className="flex flex-wrap gap-1.5 bg-white/85 p-2 rounded-lg border border-gray-200/80">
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
                    aria-label={label}
                >
                    <option value="">-- Select from {presets.length} Options --</option>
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
            <div className="flex flex-wrap gap-1.5 max-h-44 overflow-y-auto sm:max-h-none pr-0.5">
                {displayedChips.map((item) => {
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
                            {isSelected ? removePrefix : '+ '}
                            {item}
                        </button>
                    );
                })}
                {presets.length > initialChipLimit && (
                    <button
                        type="button"
                        onClick={() => setShowAllChips(!showAllChips)}
                        className="px-2.5 py-1.5 rounded-lg text-xs font-semibold bg-white/90 text-gray-700 border border-dashed border-gray-300 hover:bg-gray-100 transition cursor-pointer"
                    >
                        {showAllChips ? '▲ Show fewer' : `+ ${hiddenChipCount} more options`}
                    </button>
                )}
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

    const sleepPresets = useMemo(() => {
        if (isAllopathyOnly) return ALLO_SLEEP_PRESETS;
        if (isDualMode) return Array.from(new Set([...HOMEO_SLEEP_PRESETS, ...ALLO_SLEEP_PRESETS]));
        return HOMEO_SLEEP_PRESETS;
    }, [isAllopathyOnly, isDualMode]);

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

    const totalSelectedTags = useMemo(() => {
        return [
            pg.thirst,
            pg.food_cravings,
            pg.food_aversions,
            pg.tongue,
            pg.sweat,
            pg.sleep_dreams,
            pg.mind_disposition,
            pg.modalities_aggravation,
            pg.modalities_amelioration,
        ].reduce((acc, val) => acc + normalizeMultiGeneralValue(val).length, 0)
            + (pg.thermal_state ? 1 : 0);
    }, [pg]);

    const activeThermalOption = resolveThermalOption(pg.thermal_state);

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
                            ? 'Clinical Mental Status, Sleep & Symptom Modifiers'
                            : 'Homeopathic Physical Generals & Modalities'}
                    </h3>
                    <span className={`text-xs font-medium ${isAllopathyOnly ? 'text-sky-700' : 'text-purple-700'}`}>
                        {isAllopathyOnly
                            ? '(মানসিক অবস্থা, ঘুম ও রোগ হ্রাস-বৃদ্ধির কারণ)'
                            : '(ধাতুগত লক্ষণ, কাতরতা, ঘুম ও হ্রাস-বৃদ্ধি)'}
                    </span>
                </div>
                <div className={`flex items-center gap-2 text-xs font-semibold shrink-0 ${isAllopathyOnly ? 'text-sky-700' : 'text-purple-700'}`}>
                    {!isAllopathyOnly && activeThermalOption && (
                        <span className="hidden md:inline-block bg-white px-2 py-0.5 rounded-full border border-purple-300 font-bold text-[10px]">
                            {activeThermalOption.label}
                        </span>
                    )}
                    {totalSelectedTags > 0 && (
                        <span className="hidden sm:inline-block bg-white px-2 py-0.5 rounded-full border border-gray-200 text-[10px] font-bold text-gray-700">
                            {totalSelectedTags} selected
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
                            {/* Thermal State (6 Constitutional States) */}
                            <div className="bg-purple-50/30 p-3 rounded-xl border border-purple-100 space-y-2">
                                <div className="flex flex-wrap items-center justify-between gap-2">
                                    <label className="block text-xs font-bold text-purple-950 uppercase tracking-wider">
                                        Thermal State (শীত-উষ্ণ কাতরতা)
                                    </label>
                                    {activeThermalOption && (
                                        <span className="text-[10px] font-bold px-2 py-0.5 rounded-full bg-white border border-purple-200 text-purple-800">
                                            {activeThermalOption.label}
                                        </span>
                                    )}
                                </div>
                                <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2">
                                    {THERMAL_STATE_OPTIONS.map((t) => {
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

                            {/* Thirst & Tongue */}
                            <div className="grid grid-cols-1 lg:grid-cols-2 gap-4">
                                <MultiSelectTagField
                                    label="Thirst (পিপাসা)"
                                    badge="💧"
                                    presets={THIRST_PRESETS}
                                    value={pg.thirst}
                                    onChange={(items) => handleFieldChange('thirst', items)}
                                    placeholder="Custom thirst observation..."
                                    tone="sky"
                                />

                                <MultiSelectTagField
                                    label="Tongue (জিহ্বা)"
                                    badge="👅"
                                    presets={TONGUE_OPTIONS}
                                    value={pg.tongue}
                                    onChange={(items) => handleFieldChange('tongue', items)}
                                    placeholder="Custom tongue finding..."
                                    tone="amber"
                                />
                            </div>

                            {/* Food Cravings & Aversions */}
                            <div className="grid grid-cols-1 lg:grid-cols-2 gap-4">
                                <MultiSelectTagField
                                    label="Food Cravings / Desires (খাবারে তীব্র রুচি / আকাঙ্ক্ষা)"
                                    badge="🍽️"
                                    presets={CRAVING_PRESETS}
                                    value={pg.food_cravings}
                                    onChange={(items) => handleFieldChange('food_cravings', items)}
                                    placeholder="Add custom food desire..."
                                    tone="purple"
                                />

                                <MultiSelectTagField
                                    label="Food Aversions (অরুচি / বিতৃষ্ণা)"
                                    badge="🚫"
                                    presets={AVERSION_PRESETS}
                                    value={pg.food_aversions}
                                    onChange={(items) => handleFieldChange('food_aversions', items)}
                                    placeholder="Add custom food aversion..."
                                    tone="rose"
                                    removePrefix="✕ "
                                />
                            </div>

                            {/* Sweat */}
                            <MultiSelectTagField
                                label="Perspiration / Sweat (ঘাম)"
                                badge="💦"
                                presets={SWEAT_OPTIONS}
                                value={pg.sweat}
                                onChange={(items) => handleFieldChange('sweat', items)}
                                placeholder="Add custom sweat location or character..."
                                tone="indigo"
                            />
                        </>
                    )}

                    {/* Sleep & Dreams + Mind & Disposition (Available across Homeopathy, Allopathy & Dual modes) */}
                    <div className="grid grid-cols-1 xl:grid-cols-2 gap-4">
                        <MultiSelectTagField
                            label={
                                isAllopathyOnly
                                    ? 'Sleep Pattern & Quality (ঘুমের ধরন ও সমস্যা)'
                                    : 'Sleep & Dreams (ঘুম ও স্বপ্ন)'
                            }
                            badge="🌙"
                            presets={sleepPresets}
                            value={pg.sleep_dreams}
                            onChange={(items) => handleFieldChange('sleep_dreams', items)}
                            placeholder={
                                isAllopathyOnly
                                    ? 'Add sleep duration, apnea, or insomnia note...'
                                    : 'Add custom sleep habit or recurring dream...'
                            }
                            tone="indigo"
                        />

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
                    </div>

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
