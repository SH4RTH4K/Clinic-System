import SearchableCombobox from '@/Components/SearchableCombobox';
import { useMemo, useState } from 'react';

export default function HomeopathicRemedySelector({
    medicines = [],
    value,
    onChange,
    error,
    index,
    wrapperClassName = '',
}) {
    const [showMateriaMedica, setShowMateriaMedica] = useState(false);

    const selectedMedicine = useMemo(
        () => medicines.find((m) => String(m.id) === String(value)) || null,
        [medicines, value]
    );

    const comboboxOptions = useMemo(
        () =>
            medicines.map((m) => ({
                ...m,
                type: 'homeopathic',
                displayLabel: `${m.name}${m.abbreviation ? ` [${m.abbreviation}]` : ''}${m.potency ? ` — ${m.potency}` : ''}`,
            })),
        [medicines]
    );

    return (
        <div className={wrapperClassName || 'w-full flex-1 min-w-0 sm:min-w-[240px] max-w-xl space-y-1.5'}>
            <SearchableCombobox
                id={`remedy-combobox-${index}`}
                value={value || ''}
                valueKey="id"
                labelKey="displayLabel"
                allowCustom={false}
                required
                options={comboboxOptions}
                placeholder="Search remedy, RADAR abbr (acon.), common name, or বাংলা..."
                subLabel={(m) =>
                    [
                        m.name_bn,
                        m.common_name,
                        m.kingdom ? `Kingdom: ${m.kingdom}` : null,
                        m.thermal_state ? `Thermal: ${m.thermal_state}` : null,
                    ]
                        .filter(Boolean)
                        .join(' · ')
                }
                onChange={(selectedId) => {
                    onChange(selectedId);
                }}
            />

            {selectedMedicine && (selectedMedicine.kingdom || selectedMedicine.thermal_state || selectedMedicine.keynotes || selectedMedicine.relationships) && (
                <div className="flex flex-wrap items-center gap-1.5 text-[11px]">
                    {selectedMedicine.abbreviation && (
                        <span className="font-mono font-bold px-1.5 py-0.2 rounded bg-teal-50 text-teal-800 border border-teal-200">
                            {selectedMedicine.abbreviation}
                        </span>
                    )}
                    {selectedMedicine.kingdom && (
                        <span className="px-1.5 py-0.2 rounded bg-indigo-50 text-indigo-700 border border-indigo-200 font-medium">
                            {selectedMedicine.kingdom}
                        </span>
                    )}
                    {selectedMedicine.thermal_state && (
                        <span className="px-1.5 py-0.2 rounded bg-amber-50 text-amber-800 border border-amber-200 font-medium">
                            {selectedMedicine.thermal_state}
                        </span>
                    )}
                    {(selectedMedicine.keynotes || selectedMedicine.relationships) && (
                        <button
                            type="button"
                            onClick={() => setShowMateriaMedica((prev) => !prev)}
                            className="text-primary-700 hover:underline font-semibold ml-1 cursor-pointer"
                        >
                            {showMateriaMedica ? 'Hide Keynotes ▲' : 'Materia Medica Keynotes ▼'}
                        </button>
                    )}
                </div>
            )}

            {showMateriaMedica && selectedMedicine && (
                <div className="rounded-lg border border-teal-200 bg-teal-50/50 p-2.5 text-[11px] text-gray-700 space-y-1">
                    {selectedMedicine.common_name && (
                        <div>
                            <span className="font-bold text-gray-800">Common:</span> {selectedMedicine.common_name}
                            {selectedMedicine.family ? ` (${selectedMedicine.family})` : ''}
                            {selectedMedicine.miasm ? ` · Miasm: ${selectedMedicine.miasm}` : ''}
                        </div>
                    )}
                    {selectedMedicine.keynotes && (
                        <div>
                            <span className="font-bold text-teal-900">Keynotes:</span> {selectedMedicine.keynotes}
                        </div>
                    )}
                    {selectedMedicine.relationships && (
                        <div className="text-gray-600">
                            <span className="font-bold text-gray-800">Relationships:</span> {selectedMedicine.relationships}
                        </div>
                    )}
                </div>
            )}

            {error && <p className="text-xs text-red-600 font-semibold mt-1">{error}</p>}
        </div>
    );
}
