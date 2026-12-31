import React from 'react';
import {
    MAX_DOSE_QTY,
    MIN_DOSE_QTY,
    MIN_STEP_DOSE_QTY,
    stepDoseQtyRound,
} from '@/Utils/prescriptionDose';

/**
 * Unified round-figure Dose Quantity stepper & optional Unit selector.
 * Uses explicit +/- buttons and ArrowUp/ArrowDown whole-number handlers
 * so stepping never drifts by 0.1 or 0.5 fractions while preserving manual
 * decimal entry (0.1..100) when typed directly.
 */
export default function RxDoseQuantityControl({
    id,
    name = 'dose_qty',
    ariaLabel = 'Dose quantity',
    prefixLabel = '',
    value,
    onChange,
    doseUnit,
    onDoseUnitChange,
    doseUnits = [],
    unitId,
    unitName = 'dose_unit',
    unitAriaLabel = 'Dose unit',
    showUnitSelect = true,
    min = MIN_DOSE_QTY,
    max = MAX_DOSE_QTY,
    minStep = MIN_STEP_DOSE_QTY,
    defaultStepFallback = 5,
    placeholder = '5',
    disabled = false,
    hasError = false,
    fullWidth = false,
    className = '',
}) {
    const rawStr = value === null || value === undefined ? '' : String(value).trim();
    const numericVal = rawStr !== '' && !Number.isNaN(Number(rawStr)) ? Number(rawStr) : null;
    const isAtMinStep = numericVal !== null && numericVal <= minStep;
    const isAtMax = numericVal !== null && numericVal >= max;

    const handleStep = (direction) => {
        if (disabled) {
            return;
        }
        const nextVal = stepDoseQtyRound(value, direction, {
            minStep,
            max,
            fallback: defaultStepFallback,
        });
        onChange?.(String(nextVal));
    };

    const handleKeyDown = (event) => {
        if (event.key === 'ArrowUp') {
            event.preventDefault();
            handleStep(1);
        } else if (event.key === 'ArrowDown') {
            event.preventDefault();
            handleStep(-1);
        }
    };

    const hasMatchingUnitOption =
        !doseUnit || (Array.isArray(doseUnits) && doseUnits.some((u) => u?.key === doseUnit));

    const stepperBorderClass = hasError
        ? 'border-red-400 bg-red-50/30'
        : 'border-gray-300 bg-white focus-within:border-emerald-500 focus-within:ring-1 focus-within:ring-emerald-500';

    const stepperGroup = (
        <div
            className={`inline-flex items-stretch overflow-hidden rounded-md border transition ${stepperBorderClass} ${
                fullWidth ? 'w-full flex' : 'shrink-0'
            }`}
        >
            <button
                type="button"
                onClick={() => handleStep(-1)}
                disabled={disabled || isAtMinStep}
                aria-label="Decrease dose quantity"
                title="Decrease by 1 whole unit (Arrow Down)"
                className="flex min-h-[44px] min-w-[44px] sm:min-h-[30px] sm:min-w-[26px] items-center justify-center border-r border-gray-200 bg-gray-50 px-2 sm:px-1.5 text-sm font-bold text-gray-700 transition hover:bg-emerald-50 hover:text-emerald-800 active:bg-emerald-100 disabled:cursor-not-allowed disabled:opacity-40 select-none cursor-pointer"
            >
                −
            </button>
            <input
                id={id}
                name={name}
                type="number"
                inputMode="decimal"
                min={min}
                max={max}
                step="any"
                aria-label={ariaLabel}
                value={value ?? ''}
                disabled={disabled}
                onChange={(event) => onChange?.(event.target.value)}
                onKeyDown={handleKeyDown}
                onWheel={(event) => event.currentTarget.blur()}
                placeholder={placeholder}
                className={`no-number-spinners border-0 bg-transparent px-1.5 sm:px-1 py-1.5 sm:py-1 text-center text-sm sm:text-xs font-bold text-gray-900 focus:outline-none focus:ring-0 min-h-[44px] sm:min-h-[30px] ${
                    fullWidth ? 'flex-1 min-w-[3.5rem] font-mono' : 'w-16 sm:w-14'
                }`}
            />
            <button
                type="button"
                onClick={() => handleStep(1)}
                disabled={disabled || isAtMax}
                aria-label="Increase dose quantity"
                title="Increase by 1 whole unit (Arrow Up)"
                className="flex min-h-[44px] min-w-[44px] sm:min-h-[30px] sm:min-w-[26px] items-center justify-center border-l border-gray-200 bg-gray-50 px-2 sm:px-1.5 text-sm font-bold text-gray-700 transition hover:bg-emerald-50 hover:text-emerald-800 active:bg-emerald-100 disabled:cursor-not-allowed disabled:opacity-40 select-none cursor-pointer"
            >
                +
            </button>
        </div>
    );

    if (!showUnitSelect) {
        return <div className={className}>{stepperGroup}</div>;
    }

    return (
        <div
            className={`flex flex-wrap sm:flex-nowrap items-center gap-1 rounded-lg border bg-gray-50 p-1.5 sm:p-1 ${
                hasError ? 'border-red-300 bg-red-50/40' : 'border-gray-200'
            } ${className}`}
        >
            {prefixLabel && (
                <span className="text-[11px] font-semibold text-gray-600 pl-0.5 shrink-0">{prefixLabel}</span>
            )}
            {stepperGroup}
            <select
                id={unitId}
                name={unitName}
                aria-label={unitAriaLabel}
                value={doseUnit ?? ''}
                disabled={disabled}
                onChange={(event) => onDoseUnitChange?.(event.target.value)}
                className="flex-1 min-w-[116px] min-h-[44px] sm:min-h-[30px] rounded-md border-gray-300 bg-white pl-2 pr-7 py-1.5 sm:py-1 text-xs font-medium text-gray-900 focus:border-emerald-500 focus:ring-emerald-500"
            >
                {Array.isArray(doseUnits) &&
                    doseUnits.map((unit) => (
                        <option key={unit.key} value={unit.key}>
                            {unit.label_en} {unit.label_bn && `(${unit.label_bn})`}
                        </option>
                    ))}
                {!hasMatchingUnitOption && (
                    <option key={doseUnit} value={doseUnit}>
                        {doseUnit}
                    </option>
                )}
            </select>
        </div>
    );
}
