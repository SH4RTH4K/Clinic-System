import SearchableCombobox from '@/Components/SearchableCombobox';

export default function TreatingDoctorSelector({
    canSelectDoctor = false,
    doctors = [],
    value = '',
    fallbackDoctorName = null,
    error = null,
    onChange,
    isDraft = true,
}) {
    const selectedDoctor = doctors.find((doc) => String(doc.id) === String(value)) || null;

    return (
        <div>
            <label htmlFor={canSelectDoctor ? 'treating-doctor-select' : undefined} className="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1">
                Treating Doctor (চিকিৎসক) {canSelectDoctor && <span className="text-red-500">*</span>}
            </label>

            {canSelectDoctor ? (
                <div className="space-y-1.5">
                    <SearchableCombobox
                        id="treating-doctor-select"
                        value={value}
                        onChange={(val) => onChange?.(val ? String(val) : '')}
                        options={doctors}
                        labelKey="name"
                        valueKey="id"
                        subLabel={(doc) => [doc.credentials, doc.specialty, doc.govt_reg_no ? `Reg: ${doc.govt_reg_no}` : null].filter(Boolean).join(' · ') || doc.name_bn || ''}
                        allowCustom={false}
                        placeholder="Search & select Treating Doctor..."
                        className="w-full"
                    />
                    {selectedDoctor && (
                        <p className="text-[11px] text-emerald-700 font-medium truncate">
                            ✓ Prescribing as: {selectedDoctor.name}
                            {selectedDoctor.credentials ? ` (${selectedDoctor.credentials})` : ''}
                        </p>
                    )}
                    {!selectedDoctor && doctors.length === 0 && (
                        <p className="text-xs text-amber-700">
                            No active Doctor profile is available. Add or activate a Doctor profile in Doctors first.
                        </p>
                    )}
                    {!selectedDoctor && doctors.length > 0 && (
                        <p className="text-xs text-amber-700">
                            Select an active Doctor to finalize this prescription (drafts can be saved without one).
                        </p>
                    )}
                    {error && (
                        <p className="text-xs text-red-600 font-semibold">{error}</p>
                    )}
                </div>
            ) : (
                <>
                    <p className="w-full rounded-lg border border-gray-200 bg-gray-50 px-3 py-2 text-xs font-semibold text-gray-800">
                        {fallbackDoctorName || 'Not assigned'}
                    </p>
                    {!fallbackDoctorName && isDraft && (
                        <p className="mt-1 text-xs text-amber-700">
                            This draft has no linked Doctor and cannot be finalized until its responsibility is reviewed.
                        </p>
                    )}
                </>
            )}
        </div>
    );
}
