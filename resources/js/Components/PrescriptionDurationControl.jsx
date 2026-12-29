import { getContinueDurationLabels } from '@/Utils/prescriptionDuration';

const FALLBACK_DURATION_PRESETS = [3, 5, 7, 10, 14, 15, 21, 30];

export default function PrescriptionDurationControl({
    inputId,
    inputName,
    durationDays = '',
    durationMode = 'days',
    durationLabel = '',
    config = {},
    fallbackDays = 7,
    onChange,
    error = null,
    modeError = null,
    inputWidthClass = 'w-20',
    wrapperClass = 'space-y-1.5',
}) {
    const isContinue = durationMode === 'continue';
    const allowContinue = config?.allow_continue_duration !== false;
    const { en: continueLabelEn, bn: continueLabelBn } = getContinueDurationLabels(config, {
        duration_label: durationLabel,
    });
    const presets = Array.isArray(config?.duration_presets) && config.duration_presets.length > 0
        ? config.duration_presets
        : FALLBACK_DURATION_PRESETS;

    const rawDefaultDays = Number(config?.default_duration_days);
    const defaultFixedDays = Number.isInteger(rawDefaultDays) && rawDefaultDays >= 1 && rawDefaultDays <= 365
        ? rawDefaultDays
        : fallbackDays;

    const handleNumericChange = (event) => {
        const val = event.target.value;
        onChange({
            duration_days: val,
            duration_mode: val === '' ? null : 'days',
            duration_label: null,
        });
    };

    const handlePresetClick = (days) => {
        onChange({
            duration_days: days,
            duration_mode: 'days',
            duration_label: null,
        });
    };

    const handleContinueToggle = () => {
        if (isContinue) {
            onChange({
                duration_days: defaultFixedDays,
                duration_mode: 'days',
                duration_label: null,
            });
            return;
        }

        onChange({
            duration_days: null,
            duration_mode: 'continue',
            duration_label: continueLabelEn,
        });
    };

    const continueDisplay = continueLabelBn && continueLabelBn !== continueLabelEn
        ? `${continueLabelEn} (${continueLabelBn})`
        : continueLabelEn;

    return (
        <div className={wrapperClass}>
            <label
                htmlFor={inputId}
                className="block font-bold text-gray-800 uppercase tracking-wider text-[11px]"
            >
                Duration (মেয়াদ)
            </label>

            <div className="flex flex-wrap items-center gap-2">
                {isContinue ? (
                    <>
                        <input
                            id={inputId}
                            name={inputName}
                            type="text"
                            readOnly
                            value={continueDisplay}
                            onClick={handleContinueToggle}
                            title="Continuous / open-ended duration. Click any day preset or the Continue button to switch to fixed days."
                            className="min-w-[140px] max-w-full rounded-lg border-teal-400 bg-teal-50/80 text-teal-900 text-xs font-bold py-1.5 px-2.5 text-center cursor-pointer"
                        />
                        <button
                            type="button"
                            onClick={handleContinueToggle}
                            className="min-h-[38px] sm:min-h-[28px] px-2 py-1 rounded-md text-[11px] font-semibold bg-white border border-gray-300 text-gray-700 hover:bg-gray-50 cursor-pointer"
                        >
                            Set Days
                        </button>
                    </>
                ) : (
                    <>
                        <input
                            id={inputId}
                            name={inputName}
                            type="number"
                            min="1"
                            max="365"
                            step="1"
                            value={durationDays ?? ''}
                            onChange={handleNumericChange}
                            placeholder={String(fallbackDays)}
                            className={`${inputWidthClass} rounded-lg border-gray-300 text-xs font-bold text-center py-1.5 bg-white`}
                        />
                        <span className="text-gray-600 font-semibold text-xs">days (দিন)</span>
                    </>
                )}
            </div>

            {(presets.length > 0 || allowContinue) && (
                <div className="flex flex-wrap gap-1.5 pt-0.5">
                    {presets.map((days) => {
                        const isSelected = !isContinue && parseInt(durationDays, 10) === Number(days);
                        return (
                            <button
                                key={days}
                                type="button"
                                onClick={() => handlePresetClick(days)}
                                className={`min-h-[38px] sm:min-h-[28px] min-w-[38px] sm:min-w-0 px-2.5 sm:px-2 py-1 rounded-md text-xs font-bold transition cursor-pointer ${
                                    isSelected
                                        ? 'bg-primary-700 text-white shadow-xs'
                                        : 'bg-gray-100 text-gray-700 hover:bg-gray-200 border border-gray-200'
                                }`}
                            >
                                {days}d
                            </button>
                        );
                    })}

                    {allowContinue && (
                        <button
                            type="button"
                            onClick={handleContinueToggle}
                            aria-pressed={isContinue}
                            className={`min-h-[38px] sm:min-h-[28px] px-2.5 py-1 rounded-md text-xs font-bold transition cursor-pointer ${
                                isContinue
                                    ? 'bg-teal-700 text-white border border-teal-700 shadow-xs'
                                    : 'bg-teal-50/70 text-teal-900 hover:bg-teal-100 border border-teal-300'
                            }`}
                        >
                            ♾️ {continueDisplay}
                        </button>
                    )}
                </div>
            )}

            {(error || modeError) && (
                <p className="text-xs text-red-600 font-semibold mt-1">
                    {error || modeError}
                </p>
            )}
        </div>
    );
}
