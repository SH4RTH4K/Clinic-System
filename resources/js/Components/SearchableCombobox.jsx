import React, { useState, useRef, useEffect, useId } from 'react';

const TYPE_BADGES = {
    allopathic: { label: 'Allopathy', icon: '💊', badge: 'bg-sky-50 text-sky-700 border-sky-200 dark:bg-sky-950/40 dark:text-sky-300 dark:border-sky-800' },
    homeopathic: { label: 'Homeo', icon: '🌿', badge: 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800' },
    surgical: { label: 'Surgical', icon: '🩺', badge: 'bg-amber-50 text-amber-700 border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800' },
    dual: { label: 'Dual', icon: '🏥', badge: 'bg-purple-50 text-purple-700 border-purple-200 dark:bg-purple-950/40 dark:text-purple-300 dark:border-purple-800' },
};

export default function SearchableCombobox({
    value = '',
    onChange,
    onSelect,
    options = [],
    placeholder = 'Search...',
    id = '',
    name = '',
    className = '',
    labelKey = 'name',
    valueKey = null,
    subLabel = null,
    badgeKey = 'type',
    allowCustom = true,
    required = false,
    disabled = false,
    maxResults = 150,
}) {
    const generatedId = useId();
    const resolvedId = id || `searchable-combobox-${generatedId}`;
    const resolvedName = name || resolvedId;
    const [isOpen, setIsOpen] = useState(false);
    const [hasTypedFilter, setHasTypedFilter] = useState(false);
    const [highlightedIndex, setHighlightedIndex] = useState(-1);
    const containerRef = useRef(null);
    const optionRefs = useRef([]);

    // Helper to resolve display label from value
    const resolveDisplayLabel = (val) => {
        if (!val && val !== 0) return '';
        if (valueKey) {
            const matched = options.find((opt) => String(opt[valueKey]) === String(val));
            if (matched) return matched[labelKey] || matched.name || '';
        }
        return String(val);
    };

    const [query, setQuery] = useState(() => resolveDisplayLabel(value));

    // Keep internal query synchronized when external value changes
    useEffect(() => {
        setQuery(resolveDisplayLabel(value));
    }, [value, options]);

    // Close on outside click
    useEffect(() => {
        const handleClickOutside = (e) => {
            if (containerRef.current && !containerRef.current.contains(e.target)) {
                setIsOpen(false);
                setHasTypedFilter(false);
                setHighlightedIndex(-1);
                // If custom is not allowed and query does not match selected value, reset
                if (!allowCustom) {
                    setQuery(resolveDisplayLabel(value));
                }
            }
        };
        document.addEventListener('mousedown', handleClickOutside);
        return () => document.removeEventListener('mousedown', handleClickOutside);
    }, [value, allowCustom, options]);

    const allFilteredOptions = !hasTypedFilter || query.trim() === ''
        ? options
        : options.filter((opt) => {
            const q = query.toLowerCase();
            const textFields = [
                opt[labelKey],
                opt.name,
                opt.credentials,
                opt.specialty,
                opt.govt_reg_no,
                opt.abbreviation,
                opt.common_name,
                opt.short_name,
                opt.name_bn,
                opt.kingdom,
                opt.thermal_state,
                opt.type,
                opt.brand_name,
                opt.generic_name,
                opt.strength,
                opt.potency,
                opt.dosage_form,
            ].filter(Boolean);

            return textFields.some((field) => String(field).toLowerCase().includes(q));
        });

    const filteredOptions = maxResults > 0
        ? allFilteredOptions.slice(0, maxResults)
        : allFilteredOptions;
    const isTruncated = allFilteredOptions.length > filteredOptions.length;

    useEffect(() => {
        if (!isOpen) {
            setHighlightedIndex(-1);
            return;
        }
        setHighlightedIndex((prev) => {
            if (filteredOptions.length === 0) return -1;
            if (prev >= filteredOptions.length) return filteredOptions.length - 1;
            return prev;
        });
    }, [isOpen, filteredOptions.length]);

    useEffect(() => {
        if (isOpen && highlightedIndex >= 0 && optionRefs.current[highlightedIndex]) {
            optionRefs.current[highlightedIndex].scrollIntoView({ block: 'nearest' });
        }
    }, [isOpen, highlightedIndex]);

    const handleInputChange = (e) => {
        const text = e.target.value;
        setQuery(text);
        setHasTypedFilter(true);
        setHighlightedIndex(0);
        if (allowCustom) {
            if (onChange) onChange(text);
        }
        setIsOpen(true);
    };

    const handleSelectOption = (opt) => {
        const displayText = opt[labelKey] || opt.name || '';
        setQuery(displayText);
        setHasTypedFilter(false);
        setHighlightedIndex(-1);

        if (onSelect) {
            onSelect(opt);
        }

        if (onChange) {
            onChange(valueKey ? opt[valueKey] : displayText);
        }

        setIsOpen(false);
    };

    const handleClear = () => {
        setQuery('');
        setHasTypedFilter(false);
        setHighlightedIndex(-1);
        if (onSelect) onSelect(null);
        if (onChange) onChange(valueKey ? '' : '');
        setIsOpen(false);
    };

    const handleInputKeyDown = (e) => {
        if (disabled) return;

        if (e.key === 'ArrowDown') {
            e.preventDefault();
            if (!isOpen) {
                setHasTypedFilter(false);
                setIsOpen(true);
                setHighlightedIndex(filteredOptions.length > 0 ? 0 : -1);
                return;
            }
            if (filteredOptions.length > 0) {
                setHighlightedIndex((prev) => (prev + 1) % filteredOptions.length);
            }
        } else if (e.key === 'ArrowUp') {
            e.preventDefault();
            if (!isOpen) {
                setHasTypedFilter(false);
                setIsOpen(true);
                setHighlightedIndex(filteredOptions.length > 0 ? filteredOptions.length - 1 : -1);
                return;
            }
            if (filteredOptions.length > 0) {
                setHighlightedIndex((prev) => (prev <= 0 ? filteredOptions.length - 1 : prev - 1));
            }
        } else if (e.key === 'Enter' && isOpen && highlightedIndex >= 0 && filteredOptions[highlightedIndex]) {
            e.preventDefault();
            handleSelectOption(filteredOptions[highlightedIndex]);
        } else if (e.key === 'Escape' && isOpen) {
            e.preventDefault();
            setIsOpen(false);
            setHighlightedIndex(-1);
        } else if (e.key === 'Tab') {
            setIsOpen(false);
            setHighlightedIndex(-1);
        }
    };

    return (
        <div ref={containerRef} className={`relative ${className}`}>
            <div className="relative">
                {/* Search Magnifying Glass Icon */}
                <div className="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-gray-400">
                    <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                </div>

                {/* Search Text Input Field */}
                <input
                    type="text"
                    id={resolvedId}
                    name={resolvedName}
                    role="combobox"
                    aria-autocomplete="list"
                    aria-expanded={isOpen}
                    aria-controls={`${resolvedId}-listbox`}
                    aria-activedescendant={isOpen && highlightedIndex >= 0 ? `${resolvedId}-option-${highlightedIndex}` : undefined}
                    required={required && !value}
                    disabled={disabled}
                    value={query}
                    onChange={handleInputChange}
                    onKeyDown={handleInputKeyDown}
                    onFocus={() => {
                        if (!disabled) {
                            setHasTypedFilter(false);
                            setIsOpen(true);
                        }
                    }}
                    placeholder={placeholder}
                    className="w-full min-h-[42px] sm:min-h-[38px] pl-8 pr-14 rounded-lg border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900 text-xs shadow-xs focus:border-teal-500 focus:ring-teal-500 disabled:bg-gray-100 disabled:cursor-not-allowed"
                    autoComplete="off"
                />

                {/* Right Action Icons: Clear & Toggle Dropdown */}
                <div className="absolute inset-y-0 right-0 pr-1.5 flex items-center gap-0.5">
                    {query && (
                        <button
                            type="button"
                            onClick={handleClear}
                            className="p-1 text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 rounded-md transition"
                            title="Clear search text"
                            aria-label="Clear search text"
                        >
                            <svg className="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    )}
                    <button
                        type="button"
                        disabled={disabled}
                        onClick={() => {
                            if (!disabled) {
                                setHasTypedFilter(false);
                                setIsOpen(!isOpen);
                            }
                        }}
                        className="p-1 text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 rounded-md transition disabled:opacity-40"
                        title="Toggle options list"
                        aria-label="Toggle options list"
                    >
                        <svg className={`w-3.5 h-3.5 transition-transform duration-200 ${isOpen ? 'rotate-180' : ''}`} fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M19 9l-7 7-7-7" />
                        </svg>
                    </button>
                </div>
            </div>

            {/* Interactive Dropdown Results Panel */}
            {isOpen && (
                <div
                    id={`${resolvedId}-listbox`}
                    role="listbox"
                    className="absolute z-50 left-0 right-0 mt-1 max-h-[min(34rem,62vh)] sm:max-h-[min(36rem,68vh)] overflow-y-auto overscroll-contain rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 shadow-xl py-1 text-xs"
                >
                    {filteredOptions.length > 0 ? (
                        <>
                            {allFilteredOptions.length > 1 && (
                                <div className="px-3 py-1 text-[10px] font-medium text-gray-500 dark:text-gray-400 border-b border-gray-100 dark:border-gray-700/70 flex items-center justify-between">
                                    <span>
                                        {isTruncated
                                            ? `Showing ${filteredOptions.length} of ${allFilteredOptions.length} matches — type to filter`
                                            : `${allFilteredOptions.length} matching items`}
                                    </span>
                                    {allFilteredOptions.length > 10 && (
                                        <span className="text-[10px] text-teal-600 dark:text-teal-400">Scroll for more</span>
                                    )}
                                </div>
                            )}
                            {filteredOptions.map((opt, index) => {
                                const displayText = opt[labelKey] || opt.name || '';
                                const secondaryText = typeof subLabel === 'function'
                                    ? subLabel(opt)
                                    : (subLabel ? opt[subLabel] : (opt.name_bn || opt.short_name || ''));

                                const badgeType = opt[badgeKey];
                                const badge = badgeType && TYPE_BADGES[badgeType];
                                const isSelected = valueKey
                                    ? String(value) === String(opt[valueKey])
                                    : query.toLowerCase() === displayText.toLowerCase();
                                const isHighlighted = index === highlightedIndex;

                                return (
                                    <button
                                        key={opt.id || displayText}
                                        id={`${resolvedId}-option-${index}`}
                                        ref={(el) => {
                                            optionRefs.current[index] = el;
                                        }}
                                        type="button"
                                        role="option"
                                        aria-selected={isSelected}
                                        onClick={() => handleSelectOption(opt)}
                                        onMouseEnter={() => setHighlightedIndex(index)}
                                        className={`w-full px-3 py-1.5 sm:py-2 text-left transition flex items-center justify-between gap-2 hover:bg-teal-50 dark:hover:bg-gray-700/60 ${
                                            isSelected
                                                ? 'bg-teal-50/80 dark:bg-gray-700 font-semibold text-teal-800 dark:text-teal-300'
                                                : isHighlighted
                                                    ? 'bg-teal-50/70 dark:bg-gray-700/60 text-gray-900 dark:text-white'
                                                    : 'text-gray-800 dark:text-gray-200'
                                        }`}
                                    >
                                        <div className="min-w-0 flex-1">
                                            <div className="flex items-center gap-1.5">
                                                <span className="truncate">{displayText}</span>
                                                {opt.potency && (
                                                    <span className="shrink-0 text-[10px] font-semibold text-teal-600 dark:text-teal-400 bg-teal-50 dark:bg-teal-950/40 px-1.5 py-0.2 rounded border border-teal-200 dark:border-teal-800">
                                                        {opt.potency}
                                                    </span>
                                                )}
                                            </div>
                                            {secondaryText && (
                                                <p className="text-[10px] text-gray-600 dark:text-gray-300 truncate mt-0.5">{secondaryText}</p>
                                            )}
                                        </div>
                                        {badge && (
                                            <span className={`shrink-0 px-1.5 py-0.5 rounded text-[10px] font-medium border flex items-center gap-1 ${badge.badge}`}>
                                                <span>{badge.icon}</span>
                                                <span>{badge.label}</span>
                                            </span>
                                        )}
                                    </button>
                                );
                            })}
                        </>
                    ) : (
                        <div className="px-3 py-2 text-gray-500 text-center">
                            <p className="text-[11px] font-medium">No matching items found in catalog.</p>
                            {allowCustom && (
                                <p className="text-[10px] text-teal-600 dark:text-teal-400 mt-0.5">
                                    You can keep typed text to save as custom entry.
                                </p>
                            )}
                        </div>
                    )}
                </div>
            )}
        </div>
    );
}
