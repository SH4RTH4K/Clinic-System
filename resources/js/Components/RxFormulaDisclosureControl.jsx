import {
    SECRET_FORMULA_PRESETS,
    isPharmaceuticalItem,
    resolveFormulaDisplayTitle,
    shouldMaskHomeopathicItem,
} from '@/Utils/prescriptionDisclosure';

export default function RxFormulaDisclosureControl({
    item,
    rxConfig = {},
    index = 0,
    maskedIndex = 1,
    disabled = false,
    compact = false,
    onChange = () => {},
}) {
    if (isPharmaceuticalItem(item)) {
        return (
            <div className="inline-flex items-center gap-1.5 rounded-full bg-blue-50 border border-blue-200 px-2.5 py-1 text-[11px] font-semibold text-blue-900">
                <span aria-hidden="true">💊</span>
                <span>Always Mentioned on Print (Allopathic Safety)</span>
            </div>
        );
    }

    const clinicMode = rxConfig?.homeo_print_mode || 'per_item_mention';
    const isSecret = Boolean(item?.is_secret_formula);
    const willMaskOnPrint = shouldMaskHomeopathicItem(item, rxConfig, 'auto');
    const preview = resolveFormulaDisplayTitle(item, rxConfig, maskedIndex);
    const previewText = preview.titleOmitted
        ? `[${preview.badgeLabel} — Dosing Schedule Only]`
        : preview.displaySubtitle
            ? `${preview.displayName} — ${preview.displaySubtitle}`
            : preview.displayName;

    const handleToggle = (nextSecret) => {
        if (disabled) return;
        onChange({
            is_secret_formula: nextSecret,
            formula_label: nextSecret ? (item?.formula_label ?? '') : '',
        });
    };

    return (
        <div className={compact ? 'space-y-2' : 'space-y-2'}>
            <div className="flex flex-wrap items-center justify-between gap-2">
                <div
                    role="group"
                    aria-label={`Medicine print visibility for item ${index + 1}`}
                    className="inline-flex flex-wrap items-center rounded-lg border border-gray-200 bg-gray-50 p-0.5 gap-1"
                >
                    <button
                        type="button"
                        disabled={disabled}
                        onClick={() => handleToggle(false)}
                        className={`min-h-[44px] sm:min-h-[30px] px-2.5 py-1 rounded-md text-[11px] font-semibold transition cursor-pointer disabled:opacity-50 ${
                            !isSecret
                                ? 'bg-white text-teal-900 shadow-2xs ring-1 ring-teal-500/50'
                                : 'text-gray-700 hover:bg-white/70'
                        }`}
                    >
                        👁️ Disclose Remedy
                    </button>
                    <button
                        type="button"
                        disabled={disabled}
                        onClick={() => handleToggle(true)}
                        className={`min-h-[44px] sm:min-h-[30px] px-2.5 py-1 rounded-md text-[11px] font-semibold transition cursor-pointer disabled:opacity-50 ${
                            isSecret
                                ? 'bg-amber-700 text-white shadow-2xs'
                                : 'text-gray-700 hover:bg-white/70'
                        }`}
                    >
                        🏷️ Chamber Code (Hide Name)
                    </button>
                </div>

                {clinicMode === 'always_hide_homeo' && (
                    <span className="inline-flex items-center px-2 py-0.5 rounded bg-amber-100 text-amber-950 border border-amber-300 text-[11px] font-semibold">
                        Clinic Policy: Uses Chamber Coding on Patient Print
                    </span>
                )}
                {clinicMode === 'always_mention_homeo' && isSecret && (
                    <span className="inline-flex items-center px-2 py-0.5 rounded bg-teal-50 text-teal-900 border border-teal-200 text-[11px] font-semibold">
                        Clinic Policy: Mentioned Unless Printed with Hide Homeo
                    </span>
                )}
            </div>

            {(isSecret || clinicMode === 'always_hide_homeo') && (
                <div className="rounded-lg border border-amber-200 bg-amber-50/70 p-2.5 space-y-2">
                    <div className="flex flex-wrap items-center justify-between gap-2 text-[11px]">
                        <span className="font-semibold text-amber-950">
                            {willMaskOnPrint ? 'Patient Print Preview: ' : 'When Hidden Preview: '}
                            <span className="font-bold text-gray-900">{previewText}</span>
                        </span>
                        <span className="text-amber-900">
                            Real remedy remains saved in EHR &amp; Inventory
                        </span>
                    </div>

                    <div className="flex flex-wrap items-center gap-1.5">
                        {SECRET_FORMULA_PRESETS.map((preset) => {
                            const currentVal = String(item?.formula_label || '');
                            const isSelected = currentVal === preset.value;
                            return (
                                <button
                                    key={preset.key}
                                    type="button"
                                    disabled={disabled}
                                    onClick={() =>
                                        onChange({
                                            is_secret_formula: true,
                                            formula_label: preset.value,
                                        })
                                    }
                                    className={`min-h-[38px] sm:min-h-[26px] px-2 py-0.5 rounded border text-[11px] font-medium transition cursor-pointer disabled:opacity-50 ${
                                        isSelected
                                            ? 'bg-amber-700 text-white border-amber-700'
                                            : 'bg-white text-gray-800 border-amber-200 hover:bg-amber-100/70'
                                    }`}
                                >
                                    {preset.label}
                                </button>
                            );
                        })}
                    </div>

                    <div>
                        <label
                            htmlFor={`rx-formula-label-${index}`}
                            className="block text-[11px] font-semibold text-gray-800 mb-1"
                        >
                            Patient-Facing Bottle / Chamber Code Label (Optional)
                        </label>
                        <input
                            id={`rx-formula-label-${index}`}
                            name={`prescription_items[${index}][formula_label]`}
                            type="text"
                            maxLength={120}
                            disabled={disabled}
                            value={item?.formula_label || ''}
                            onChange={(e) =>
                                onChange({
                                    is_secret_formula: true,
                                    formula_label: e.target.value,
                                })
                            }
                            placeholder={`Leave blank for smart label (${preview.badgeLabel})`}
                            className="w-full min-h-[44px] sm:min-h-[34px] rounded-md border-amber-300 bg-white text-xs text-gray-900 placeholder-gray-400 focus:border-amber-500 focus:ring-amber-500"
                        />
                    </div>
                </div>
            )}
        </div>
    );
}
