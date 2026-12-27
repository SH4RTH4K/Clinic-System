export const REPERTORY_CHAPTER_CONFIG = {
    mind: { label: 'Mind & Emotion', bn: 'মন ও আবেগ', color: 'bg-purple-50 text-purple-700 border-purple-200', border: 'border-l-purple-500', icon: '🧠' },
    vertigo: { label: 'Vertigo', bn: 'মাথাঘোরা', color: 'bg-fuchsia-50 text-fuchsia-700 border-fuchsia-200', border: 'border-l-fuchsia-500', icon: '💫' },
    head: { label: 'Head & Migraine', bn: 'মাথা ও মাইগ্রেন', color: 'bg-rose-50 text-rose-700 border-rose-200', border: 'border-l-rose-500', icon: '🤕' },
    eyes_ent: { label: 'Eyes, Ear & Nose', bn: 'চোখ, কান ও নাক', color: 'bg-sky-50 text-sky-700 border-sky-200', border: 'border-l-sky-500', icon: '👃' },
    mouth_throat: { label: 'Mouth, Teeth & Throat', bn: 'মুখ, দাঁত ও গলা', color: 'bg-cyan-50 text-cyan-800 border-cyan-200', border: 'border-l-cyan-500', icon: '🦷' },
    digestion: { label: 'Stomach & Thirst', bn: 'পাকস্থলী ও পিপাসা', color: 'bg-amber-50 text-amber-700 border-amber-200', border: 'border-l-amber-500', icon: '🍽️' },
    abdomen_stool: { label: 'Abdomen, Rectum & Stool', bn: 'তলপেট ও মল', color: 'bg-orange-50 text-orange-700 border-orange-200', border: 'border-l-orange-500', icon: '🩺' },
    urinary: { label: 'Urinary & Kidneys', bn: 'মূত্রযন্ত্র ও কিডনি', color: 'bg-indigo-50 text-indigo-700 border-indigo-200', border: 'border-l-indigo-500', icon: '🧪' },
    male: { label: 'Male & Prostate', bn: 'পুরুষাঙ্গ ও প্রোস্টেট', color: 'bg-blue-50 text-blue-700 border-blue-200', border: 'border-l-blue-500', icon: '♂️' },
    female: { label: 'Female & Menses', bn: 'স্ত্রী-রোগ ও ঋতুস্রাব', color: 'bg-pink-50 text-pink-800 border-pink-200', border: 'border-l-pink-500', icon: '♀️' },
    respiratory: { label: 'Respiratory, Cough & Chest', bn: 'শ্বাসযন্ত্র, কাশি ও বুক', color: 'bg-cyan-50 text-cyan-700 border-cyan-200', border: 'border-l-cyan-500', icon: '🫁' },
    heart_circulation: { label: 'Heart & Circulation', bn: 'হৃৎপিণ্ড ও রক্তসঞ্চালন', color: 'bg-red-50 text-red-800 border-red-200', border: 'border-l-red-500', icon: '❤️' },
    back: { label: 'Back & Spine', bn: 'পিঠ ও মেরুদণ্ড', color: 'bg-lime-50 text-lime-800 border-lime-200', border: 'border-l-lime-500', icon: '🦴' },
    extremities: { label: 'Extremities & Joints', bn: 'হাত-পা ও বাতের ব্যথা', color: 'bg-teal-50 text-teal-700 border-teal-200', border: 'border-l-teal-500', icon: '🦵' },
    sleep: { label: 'Sleep & Dreams', bn: 'ঘুম ও স্বপ্ন', color: 'bg-violet-50 text-violet-700 border-violet-200', border: 'border-l-violet-500', icon: '🌙' },
    skin: { label: 'Skin, Hair & Nails', bn: 'চর্ম, চুল ও নখ', color: 'bg-pink-50 text-pink-700 border-pink-200', border: 'border-l-pink-500', icon: '🩹' },
    fever: { label: 'Fever, Chills & Sweat', bn: 'জ্বর, শীতভাব ও ঘাম', color: 'bg-red-50 text-red-700 border-red-200', border: 'border-l-red-500', icon: '🌡️' },
    generalities: { label: 'Generalities & Modalities', bn: 'সাধারণ লক্ষণ ও উপশম/বৃদ্ধি', color: 'bg-emerald-50 text-emerald-700 border-emerald-200', border: 'border-l-emerald-500', icon: '⚡' },
    other: { label: 'Other Rubrics', bn: 'অন্যান্য', color: 'bg-slate-50 text-slate-700 border-slate-200', border: 'border-l-slate-500', icon: '📋' },
};

export const REPERTORY_CHAPTER_OPTIONS = Object.entries(REPERTORY_CHAPTER_CONFIG).map(([value, cfg]) => ({
    value,
    label: `${cfg.label} (${cfg.bn}) ${cfg.icon}`,
}));

export const REPERTORY_SOURCES = [
    'Kent Repertory',
    'Synthesis 8.1 / Kent',
    'Synthesis 9.1 / RADAR',
    'Boericke Repertory',
    'Murphy Repertory',
    'Clinical Verification',
];
