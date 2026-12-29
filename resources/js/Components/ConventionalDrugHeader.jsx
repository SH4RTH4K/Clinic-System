import SearchableCombobox from '@/Components/SearchableCombobox';
import { useMemo } from 'react';

const DOSAGE_FORMS = [
    'Tablet',
    'Capsule',
    'Syrup',
    'Suspension',
    'Injection',
    'Drops',
    'Inhaler',
    'Ointment',
    'Cream',
    'Gel',
    'Lotion',
    'Eye Drops',
    'Ear Drops',
    'Nasal Spray',
    'Powder / Sachet',
    'IV Infusion',
];

export default function ConventionalDrugHeader({
    item,
    idx,
    pharmaceuticals = [],
    onUpdateRow,
    onUpdateField,
}) {
    const comboboxOptions = useMemo(
        () =>
            pharmaceuticals.map((p) => ({
                ...p,
                type: 'allopathic',
                name: `${p.brand_name}${p.strength ? ` (${p.strength})` : ''}`,
            })),
        [pharmaceuticals]
    );

    return (
        <div className="flex flex-wrap items-center gap-2.5 sm:gap-3 flex-1 min-w-0">
            <span className="bg-emerald-700 text-white text-xs font-mono font-bold px-2.5 py-1 rounded-md shadow-2xs shrink-0">
                Rx #{idx + 1} (Pharma)
            </span>
            <div className="w-full sm:w-auto flex-1 grid grid-cols-1 sm:grid-cols-4 gap-2 min-w-0">
                <div>
                    <select
                        id={`pharma-dosage-form-${idx}`}
                        name={`pharma_dosage_form_${idx}`}
                        value={item.dosage_form || 'Tablet'}
                        onChange={(e) => onUpdateField(idx, 'dosage_form', e.target.value)}
                        className="w-full rounded-lg border-gray-300 text-xs font-semibold py-1.5"
                    >
                        {DOSAGE_FORMS.map((formName) => (
                            <option key={formName} value={formName}>
                                {formName}
                            </option>
                        ))}
                    </select>
                </div>
                <div className="sm:col-span-2">
                    <SearchableCombobox
                        id={`pharma-combobox-${idx}`}
                        value={item.brand_name || ''}
                        labelKey="brand_name"
                        allowCustom
                        required
                        options={comboboxOptions}
                        placeholder="Search brand or generic (e.g. Napa, Seclo, Azithromycin)..."
                        subLabel={(p) =>
                            [p.generic_name, p.strength, p.dosage_form, p.manufacturer]
                                .filter(Boolean)
                                .join(' · ')
                        }
                        onSelect={(matched) => {
                            if (!matched) {
                                onUpdateRow(idx, {
                                    pharmaceutical_id: '',
                                    brand_name: '',
                                });
                                return;
                            }

                            onUpdateRow(idx, {
                                pharmaceutical_id: matched.id,
                                brand_name: matched.brand_name,
                                generic_name: matched.generic_name,
                                strength: matched.strength,
                                dosage_form: matched.dosage_form,
                            });
                        }}
                        onChange={(text) => {
                            const matched = pharmaceuticals.find(
                                (p) => String(p.brand_name).toLowerCase() === String(text).trim().toLowerCase()
                            );
                            if (matched) {
                                onUpdateRow(idx, {
                                    pharmaceutical_id: matched.id,
                                    brand_name: matched.brand_name,
                                    generic_name: matched.generic_name,
                                    strength: matched.strength,
                                    dosage_form: matched.dosage_form,
                                });
                            } else {
                                onUpdateRow(idx, {
                                    pharmaceutical_id: '',
                                    brand_name: text,
                                });
                            }
                        }}
                    />
                </div>
                <div>
                    <input
                        type="text"
                        placeholder="Strength (e.g. 500mg)"
                        value={item.strength || ''}
                        onChange={(e) => onUpdateField(idx, 'strength', e.target.value)}
                        className="w-full rounded-lg border-gray-300 text-xs py-1.5"
                    />
                </div>
            </div>
        </div>
    );
}
