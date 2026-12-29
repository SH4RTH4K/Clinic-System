import SearchableCombobox from '@/Components/SearchableCombobox';
import { useMemo, useState } from 'react';

const LAB_CATEGORY_TABS = [
    { key: 'all', label: 'All Tests', icon: '🧪' },
    { key: 'hematology', label: 'Hematology', icon: '🩸' },
    { key: 'biochemistry', label: 'Biochemistry & Hormones', icon: '🧬' },
    { key: 'microbiology', label: 'Microbiology & Serology', icon: '🧫' },
    { key: 'radiology', label: 'X-Ray / CT / MRI', icon: '🩻' },
    { key: 'ultrasound', label: 'Ultrasound', icon: '🔬' },
    { key: 'other', label: 'Cardiac / PFT', icon: '❤️' },
];

export default function DiagnosticInvestigationsSection({
    labInvestigations = [],
    selectedLabs = [],
    showSection = true,
    onToggleSection,
    onAddLab,
    onUpdateLabFields,
    onRemoveLab,
}) {
    const [activeCategory, setActiveCategory] = useState('all');

    const categoryCounts = useMemo(() => {
        const counts = { all: labInvestigations.length };
        labInvestigations.forEach((item) => {
            const cat = item.category || 'other';
            counts[cat] = (counts[cat] || 0) + 1;
        });
        return counts;
    }, [labInvestigations]);

    const visibleQuickTests = useMemo(() => {
        const filtered = activeCategory === 'all'
            ? labInvestigations
            : labInvestigations.filter((t) => (t.category || 'other') === activeCategory);

        return filtered.slice(0, activeCategory === 'all' ? 14 : 24);
    }, [labInvestigations, activeCategory]);

    const handleLabInputChange = (idx, text) => {
        const matched = labInvestigations.find(
            (opt) => (opt.name || '').toLowerCase() === String(text || '').trim().toLowerCase()
        );
        onUpdateLabFields(idx, {
            test_name: text,
            lab_investigation_id: matched ? matched.id : '',
        });
    };

    const handleLabSelect = (idx, opt) => {
        if (!opt) {
            onUpdateLabFields(idx, {
                lab_investigation_id: '',
                test_name: '',
            });
            return;
        }
        onUpdateLabFields(idx, {
            lab_investigation_id: opt.id,
            test_name: opt.name,
            instructions: opt.default_instructions || '',
        });
    };

    return (
        <div className="bg-white rounded-xl shadow-xs border border-gray-200 overflow-visible">
            <div
                onClick={onToggleSection}
                className="bg-gray-50/80 px-4 sm:px-5 py-3 border-b border-gray-200 flex items-center justify-between gap-2 cursor-pointer hover:bg-gray-100/80 transition select-none rounded-t-xl"
            >
                <div className="flex items-center gap-2 min-w-0">
                    <span className="w-6 h-6 rounded-full bg-emerald-100 text-emerald-700 flex items-center justify-center font-bold text-xs shrink-0">
                        🧪
                    </span>
                    <h3 className="text-sm font-bold text-gray-900 truncate">Advised Diagnostic Investigations</h3>
                    <span className="bg-emerald-50 text-emerald-700 font-bold text-xs px-2 py-0.5 rounded-full border border-emerald-200 shrink-0">
                        {selectedLabs.length} tests
                    </span>
                </div>
                <div className="flex items-center gap-2 shrink-0">
                    <button
                        type="button"
                        onClick={(e) => {
                            e.stopPropagation();
                            if (!showSection && onToggleSection) {
                                onToggleSection();
                            }
                            onAddLab();
                        }}
                        className="inline-flex items-center gap-1.5 text-xs bg-emerald-600 hover:bg-emerald-700 text-white font-bold px-3 py-1.5 rounded-lg shadow-2xs transition cursor-pointer"
                    >
                        <span>+</span> Add Test
                    </button>
                    <span className="text-xs text-gray-400 font-semibold">{showSection ? '▲' : '▼'}</span>
                </div>
            </div>

            {(showSection || selectedLabs.length > 0) && (
                <div className="p-4 space-y-3">
                    {labInvestigations.length > 0 && (
                        <div className="space-y-2 pb-2.5 border-b border-gray-100">
                            {/* Category Filter Strip */}
                            <div className="flex items-center gap-1.5 overflow-x-auto pb-1">
                                {LAB_CATEGORY_TABS.filter((tab) => (categoryCounts[tab.key] || 0) > 0).map((tab) => (
                                    <button
                                        key={tab.key}
                                        type="button"
                                        onClick={() => setActiveCategory(tab.key)}
                                        className={`inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-semibold border whitespace-nowrap transition cursor-pointer ${
                                            activeCategory === tab.key
                                                ? 'bg-emerald-700 text-white border-emerald-700 shadow-2xs'
                                                : 'bg-white text-gray-700 border-gray-200 hover:bg-emerald-50'
                                        }`}
                                    >
                                        <span>{tab.icon}</span>
                                        <span>{tab.label}</span>
                                        <span className="opacity-75 text-[10px]">({categoryCounts[tab.key]})</span>
                                    </button>
                                ))}
                            </div>

                            {/* Quick Select Chips */}
                            <div className="flex flex-wrap gap-1.5 items-center">
                                <span className="text-[11px] font-bold text-gray-500 uppercase mr-1">Quick Add:</span>
                                {visibleQuickTests.map((test) => {
                                    const alreadyAdded = selectedLabs.some(
                                        (l) => String(l.lab_investigation_id) === String(test.id)
                                            || (l.test_name || '').toLowerCase() === (test.name || '').toLowerCase()
                                    );
                                    return (
                                        <button
                                            key={test.id}
                                            type="button"
                                            onClick={() => !alreadyAdded && onAddLab(test)}
                                            disabled={alreadyAdded}
                                            title={test.default_instructions || test.name}
                                            className={`px-2 py-1 text-xs rounded-md border transition flex items-center gap-1 ${
                                                alreadyAdded
                                                    ? 'bg-emerald-50 text-emerald-800 border-emerald-300 font-semibold cursor-default opacity-75'
                                                    : 'bg-gray-100 hover:bg-emerald-50 hover:text-emerald-700 hover:border-emerald-300 border-gray-200 text-gray-700 cursor-pointer'
                                            }`}
                                        >
                                            {test.code && (
                                                <span className="font-mono font-bold text-[10px] text-teal-700 bg-teal-50 px-1 rounded">
                                                    {test.code}
                                                </span>
                                            )}
                                            <span>{alreadyAdded ? '✓ ' : '+ '}{test.name}</span>
                                            {Number(test.standard_cost) > 0 && (
                                                <span className="text-[10px] text-gray-500 font-mono">
                                                    ৳{Number(test.standard_cost).toFixed(0)}
                                                </span>
                                            )}
                                        </button>
                                    );
                                })}
                            </div>
                        </div>
                    )}

                    {selectedLabs.length === 0 ? (
                        <p className="text-xs text-gray-400 italic text-center py-2">
                            No diagnostic lab investigations ordered for this visit. Click a quick test above or search below with + Add Test.
                        </p>
                    ) : (
                        <div className="space-y-2.5">
                            {selectedLabs.map((lab, idx) => (
                                <div
                                    key={idx}
                                    className="bg-gray-50/70 p-2.5 sm:p-3 rounded-xl border border-gray-200 space-y-2 lg:space-y-0 lg:flex lg:items-center lg:gap-2.5"
                                >
                                    <div className="flex items-center justify-between lg:justify-start lg:w-auto gap-2 shrink-0">
                                        <span className="text-xs font-mono font-bold text-gray-500 bg-white px-2 py-1 rounded border border-gray-200">
                                            #{idx + 1}
                                        </span>
                                        {lab.lab_investigation_id ? (
                                            <span className="lg:hidden text-[10px] font-semibold px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800">
                                                Catalog Linked
                                            </span>
                                        ) : null}
                                        <button
                                            type="button"
                                            onClick={() => onRemoveLab(idx)}
                                            className="lg:hidden text-red-600 hover:text-red-700 text-xs font-bold px-2.5 py-1 rounded-lg bg-red-50 border border-red-200 cursor-pointer"
                                            title="Remove test"
                                        >
                                            Remove ✕
                                        </button>
                                    </div>

                                    <div className="flex-1 min-w-0">
                                        <SearchableCombobox
                                            id={`lab-test-combobox-${idx}`}
                                            value={lab.test_name || ''}
                                            options={labInvestigations.map((t) => ({
                                                ...t,
                                                short_name: t.code,
                                                type: t.category,
                                            }))}
                                            labelKey="name"
                                            subLabel={(opt) => [opt.code, opt.name_bn, opt.specimen_type].filter(Boolean).join(' • ')}
                                            badgeKey={null}
                                            allowCustom={true}
                                            required={true}
                                            placeholder="Search investigation (CBC, TSH, USG, X-Ray, Ferritin...)"
                                            onChange={(val) => handleLabInputChange(idx, val)}
                                            onSelect={(opt) => handleLabSelect(idx, opt)}
                                        />
                                    </div>

                                    <input
                                        id={`lab-instructions-${idx}`}
                                        name={`lab_instructions_${idx}`}
                                        type="text"
                                        placeholder="Preparation instructions (e.g. 10hr fasting, full bladder)"
                                        value={lab.instructions || ''}
                                        onChange={(e) => onUpdateLabFields(idx, { instructions: e.target.value })}
                                        className="flex-1 w-full rounded-lg border-gray-300 text-xs py-2 px-2.5 bg-white focus:border-emerald-500 focus:ring-emerald-500"
                                    />

                                    <button
                                        type="button"
                                        onClick={() => onRemoveLab(idx)}
                                        className="hidden lg:inline-flex items-center justify-center text-red-500 hover:text-red-700 hover:bg-red-50 text-xs font-bold px-2.5 py-2 rounded-lg transition cursor-pointer shrink-0"
                                        title="Remove test"
                                    >
                                        ✕
                                    </button>
                                </div>
                            ))}
                        </div>
                    )}
                </div>
            )}
        </div>
    );
}
