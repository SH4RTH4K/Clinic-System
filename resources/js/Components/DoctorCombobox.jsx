import SearchableCombobox from '@/Components/SearchableCombobox';

const ALL_DOCTORS_SENTINEL = '__ALL_DOCTORS__';

export default function DoctorCombobox({
    doctors = [],
    value = '',
    onChange,
    id = 'doctor-combobox',
    placeholder = 'Search doctor by name, credentials, specialty...',
    allOptionLabel = null,
    allOptionValue = '',
    extraOptions = [],
    queueCounts = null,
    disabled = false,
    required = false,
    className = '',
}) {
    const hasAllOption = typeof allOptionLabel === 'string' && allOptionLabel.trim() !== '';

    const normalizedDoctors = [
        ...(hasAllOption
            ? [{
                id: ALL_DOCTORS_SENTINEL,
                name: allOptionLabel,
                credentials: 'All Clinic Physicians',
            }]
            : []),
        ...extraOptions.map((opt) => ({
            ...opt,
            id: String(opt.id),
        })),
        ...doctors.map((doc) => ({
            ...doc,
            id: String(doc.id),
        })),
    ];

    const mappedValue = hasAllOption
        && (value === '' || value === null || value === undefined || String(value) === String(allOptionValue))
        ? ALL_DOCTORS_SENTINEL
        : (value !== null && value !== undefined ? String(value) : '');

    const handleChange = (selectedVal) => {
        if (!onChange) {
            return;
        }
        if (hasAllOption && (selectedVal === ALL_DOCTORS_SENTINEL || selectedVal === '')) {
            onChange(allOptionValue);
            return;
        }
        onChange(selectedVal ? String(selectedVal) : '');
    };

    return (
        <SearchableCombobox
            id={id}
            value={mappedValue}
            onChange={handleChange}
            options={normalizedDoctors}
            labelKey="name"
            valueKey="id"
            subLabel={(doc) => {
                if (doc.id === ALL_DOCTORS_SENTINEL) {
                    return doc.credentials || '';
                }
                const parts = [
                    doc.credentials,
                    doc.specialty,
                    doc.govt_reg_no ? `Reg: ${doc.govt_reg_no}` : null,
                    queueCounts && queueCounts[doc.id] !== undefined
                        ? `${queueCounts[doc.id] || 0} waiting today`
                        : null,
                ].filter(Boolean);
                return parts.join(' · ') || doc.name_bn || '';
            }}
            allowCustom={false}
            placeholder={placeholder}
            disabled={disabled}
            required={required}
            className={className}
        />
    );
}
