import React, { useMemo, useState } from 'react';

const escapeRegex = (str) => str.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');

export const hasPhraseInText = (text, phrase) => {
    const cleanText = String(text || '').toLowerCase();
    const cleanPhrase = String(phrase || '').trim().toLowerCase();
    if (!cleanPhrase) return false;
    return cleanText.includes(cleanPhrase);
};

export const appendPhraseToText = (text, phrase) => {
    const raw = String(text ?? '');
    const clean = String(phrase || '').trim();
    if (!clean || hasPhraseInText(raw, clean)) {
        return raw;
    }

    if (raw.trim() === '') {
        return clean;
    }

    if (raw.endsWith('\n') || raw.trimEnd().endsWith(':')) {
        return `${raw}${clean}`;
    }

    const trimmedEnd = raw.trimEnd().replace(/,\s*$/, '');
    return `${trimmedEnd}, ${clean}`;
};

export const togglePhraseInText = (text, phrase) => {
    const raw = String(text ?? '');
    const clean = String(phrase || '').trim();
    if (!clean) return raw;

    if (!hasPhraseInText(raw, clean)) {
        return appendPhraseToText(raw, clean);
    }

    // Remove phrase cleanly without breaking surrounding lines or medical history blocks
    const pattern = new RegExp(`(?:,\\s*)?${escapeRegex(clean)}(?:\\s*,)?`, 'gi');
    const updated = raw
        .split('\n')
        .map((line) => line
            .replace(pattern, (match, offset, full) => {
                const before = full.slice(0, offset);
                const after = full.slice(offset + match.length);
                return before.trim() && after.trim() && match.startsWith(',') && match.endsWith(',')
                    ? ', '
                    : '';
            })
            .replace(/^[\s,]+/, (m) => (m.includes(',') ? '' : m))
            .replace(/,\s*$/, '')
            .replace(/\s{2,}/g, ' '))
        .join('\n')
        .trim();

    return updated;
};

export default function ClinicalTextMultiSelector({
    label,
    presets = [],
    value = '',
    onChange,
    dropdownPlaceholder = '-- Quick Select Option --',
    tone = 'primary',
    initialChipLimit = 6,
}) {
    const [selectedOption, setSelectedOption] = useState('');
    const [showAll, setShowAll] = useState(false);

    const activeCount = useMemo(
        () => presets.filter((p) => hasPhraseInText(value, p)).length,
        [presets, value]
    );

    const visibleChips = showAll || presets.length <= initialChipLimit
        ? presets
        : presets.slice(0, initialChipLimit);
    const hiddenCount = Math.max(0, presets.length - visibleChips.length);

    const toneMap = {
        primary: {
            active: 'bg-primary-700 text-white border-primary-700 font-semibold',
            idle: 'bg-white text-gray-700 border-gray-200 hover:bg-primary-50 hover:border-primary-200',
            badge: 'bg-primary-100 text-primary-800',
        },
        cyan: {
            active: 'bg-cyan-700 text-white border-cyan-700 font-semibold',
            idle: 'bg-white text-gray-700 border-gray-200 hover:bg-cyan-50 hover:border-cyan-200',
            badge: 'bg-cyan-100 text-cyan-900',
        },
        emerald: {
            active: 'bg-emerald-700 text-white border-emerald-700 font-semibold',
            idle: 'bg-white text-gray-700 border-gray-200 hover:bg-emerald-50 hover:border-emerald-200',
            badge: 'bg-emerald-100 text-emerald-900',
        },
    };
    const styles = toneMap[tone] || toneMap.primary;

    const handleDropdownPick = (e) => {
        const picked = e.target.value;
        if (!picked) return;
        onChange(appendPhraseToText(value, picked));
        setSelectedOption('');
    };

    return (
        <div className="space-y-2">
            <div className="flex flex-wrap items-center justify-between gap-2">
                {label && (
                    <span className="text-[11px] font-bold uppercase tracking-wider text-gray-500">
                        {label}
                    </span>
                )}
                {activeCount > 0 && (
                    <span className={`text-[10px] font-bold px-2 py-0.5 rounded-full ${styles.badge}`}>
                        {activeCount} added
                    </span>
                )}
            </div>

            <select
                value={selectedOption}
                onChange={handleDropdownPick}
                className="w-full text-xs rounded-lg border-gray-300 py-1.5 px-2.5 bg-white focus:border-primary-500 focus:ring-primary-500"
                aria-label={label || dropdownPlaceholder}
            >
                <option value="">{dropdownPlaceholder}</option>
                {presets.map((item) => (
                    <option key={item} value={item}>
                        {hasPhraseInText(value, item) ? `✓ ${item}` : item}
                    </option>
                ))}
            </select>

            <div className="flex flex-wrap gap-1.5 max-h-32 overflow-y-auto sm:max-h-none pr-0.5">
                {visibleChips.map((item) => {
                    const active = hasPhraseInText(value, item);
                    return (
                        <button
                            key={item}
                            type="button"
                            onClick={() => onChange(togglePhraseInText(value, item))}
                            className={`px-2 py-1 rounded-md text-[11px] border transition cursor-pointer text-left ${
                                active ? styles.active : styles.idle
                            }`}
                        >
                            {active ? '✓ ' : '+ '}
                            {item}
                        </button>
                    );
                })}
                {presets.length > initialChipLimit && (
                    <button
                        type="button"
                        onClick={() => setShowAll(!showAll)}
                        className="px-2 py-1 rounded-md text-[11px] font-semibold bg-white text-gray-600 border border-dashed border-gray-300 hover:bg-gray-100 transition cursor-pointer"
                    >
                        {showAll ? '▲ Fewer' : `+ ${hiddenCount} more`}
                    </button>
                )}
            </div>
        </div>
    );
}
