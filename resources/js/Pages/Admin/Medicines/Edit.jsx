import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import PageHeader from '@/Components/PageHeader';
import { Head, Link, useForm } from '@inertiajs/react';

function FieldError({ id, message }) {
    return message ? <p id={id} className="mt-1 text-xs font-medium text-red-700">{message}</p> : null;
}

const POTENCY_PRESETS = ['6X', '6C', '30C', '200C', '1M', '10M', 'LM 0/1', 'Q'];
const KINGDOMS = ['Plant', 'Mineral', 'Animal', 'Nosode', 'Sarcode', 'Imponderabilia'];
const MIASMS = ['Psoric', 'Sycotic', 'Syphilitic', 'Tubercular', 'Acute'];
const THERMALS = ['Chilly', 'Hot', 'Ambithermal'];

export default function Edit({ medicine }) {
    const { data, setData, put, processing, errors } = useForm({
        name: medicine.name || '',
        abbreviation: medicine.abbreviation || '',
        common_name: medicine.common_name || '',
        kingdom: medicine.kingdom || '',
        family: medicine.family || '',
        miasm: medicine.miasm || '',
        thermal_state: medicine.thermal_state || '',
        potency: medicine.potency || '',
        form: medicine.form || 'drops',
        default_instruction: medicine.default_instruction || '',
        keynotes: medicine.keynotes || '',
        relationships: medicine.relationships || '',
        stock_qty: medicine.stock_qty ?? '',
        is_active: Boolean(medicine.is_active),
    });

    const submit = (event) => {
        event.preventDefault();
        put(route('admin.medicines.update', medicine.id));
    };

    return (
        <AuthenticatedLayout>
            <Head title={`Edit ${medicine.name}`} />
            <div className="mx-auto max-w-4xl space-y-6">
                <PageHeader
                    title={`Edit Remedy: ${medicine.name}`}
                    subtitle="Update Materia Medica taxonomy, potency scale, administration instruction, and clinical keynotes"
                    actions={
                        <div className="flex flex-wrap items-center gap-2">
                            <Link
                                href={route('admin.symptom_medicine_map.index', { medicine_id: medicine.id })}
                                className="inline-flex items-center gap-1.5 rounded-lg border border-teal-200 bg-teal-50 px-3 py-2 text-xs font-semibold text-teal-800 hover:bg-teal-100 transition"
                            >
                                🔗 Repertory Mappings
                            </Link>
                            <Link
                                href={route('admin.medicines.index')}
                                className="inline-flex items-center gap-1.5 rounded-lg border border-gray-300 bg-white px-3.5 py-2 text-xs font-semibold text-gray-700 hover:bg-gray-50 shadow-2xs transition"
                            >
                                ← Back to Medicines
                            </Link>
                        </div>
                    }
                />

                <div className="rounded-xl border border-gray-200 bg-white p-5 sm:p-6 shadow-2xs">
                    <form onSubmit={submit} className="space-y-6">
                        <div className="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <div className="md:col-span-2">
                                <label htmlFor="medicine-name" className="block text-xs font-semibold text-gray-800 mb-1">
                                    Remedy Name (Latin / Pharmacopoeia) <span className="text-red-600">*</span>
                                </label>
                                <input
                                    id="medicine-name"
                                    type="text"
                                    value={data.name}
                                    onChange={(event) => setData('name', event.target.value)}
                                    className="w-full rounded-lg border-gray-300 text-sm focus:border-primary-500 focus:ring-primary-500"
                                    required
                                    aria-required="true"
                                    aria-invalid={Boolean(errors.name)}
                                    aria-describedby={errors.name ? 'medicine-name-error' : undefined}
                                />
                                <FieldError id="medicine-name-error" message={errors.name} />
                            </div>

                            <div>
                                <label htmlFor="medicine-abbreviation" className="block text-xs font-semibold text-gray-800 mb-1">
                                    RADAR Abbreviation
                                </label>
                                <input
                                    id="medicine-abbreviation"
                                    type="text"
                                    value={data.abbreviation}
                                    onChange={(event) => setData('abbreviation', event.target.value)}
                                    placeholder="e.g. acon."
                                    className="w-full rounded-lg border-gray-300 font-mono text-sm focus:border-primary-500 focus:ring-primary-500"
                                />
                            </div>
                        </div>

                        <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label htmlFor="medicine-potency" className="block text-xs font-semibold text-gray-800 mb-1">
                                    Potency <span className="text-red-600">*</span>
                                </label>
                                <input
                                    id="medicine-potency"
                                    type="text"
                                    value={data.potency}
                                    onChange={(event) => setData('potency', event.target.value)}
                                    className="w-full rounded-lg border-gray-300 text-sm font-mono font-bold focus:border-primary-500 focus:ring-primary-500"
                                    required
                                    aria-required="true"
                                    aria-invalid={Boolean(errors.potency)}
                                    aria-describedby={errors.potency ? 'medicine-potency-error' : undefined}
                                />
                                <div className="mt-1.5 flex flex-wrap gap-1.5">
                                    {POTENCY_PRESETS.map((p) => (
                                        <button
                                            key={p}
                                            type="button"
                                            onClick={() => setData('potency', p)}
                                            className={`px-2 py-0.5 rounded text-[11px] font-mono font-semibold border transition ${
                                                data.potency === p
                                                    ? 'bg-primary-600 text-white border-primary-600'
                                                    : 'bg-gray-50 text-gray-700 border-gray-200 hover:bg-gray-100'
                                            }`}
                                        >
                                            {p}
                                        </button>
                                    ))}
                                </div>
                                <FieldError id="medicine-potency-error" message={errors.potency} />
                            </div>

                            <div>
                                <label htmlFor="medicine-form" className="block text-xs font-semibold text-gray-800 mb-1">
                                    Formulation <span className="text-red-600">*</span>
                                </label>
                                <select
                                    id="medicine-form"
                                    value={data.form}
                                    onChange={(event) => setData('form', event.target.value)}
                                    className="w-full rounded-lg border-gray-300 text-sm focus:border-primary-500 focus:ring-primary-500"
                                    required
                                    aria-required="true"
                                    aria-invalid={Boolean(errors.form)}
                                    aria-describedby={errors.form ? 'medicine-form-error' : undefined}
                                >
                                    <option value="drops">Drops (ড্রপস)</option>
                                    <option value="pills">Pills / Globules (গ্লোবিউলস)</option>
                                    <option value="liquid">Liquid Dilution / Tincture (লিকুইড)</option>
                                </select>
                                <FieldError id="medicine-form-error" message={errors.form} />
                            </div>
                        </div>

                        <div className="border-t border-gray-100 pt-4 space-y-4">
                            <h3 className="text-xs font-bold uppercase tracking-wider text-gray-500">
                                Materia Medica Classification (RADAR Taxonomy)
                            </h3>
                            <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                                <div>
                                    <label htmlFor="medicine-common-name" className="block text-xs font-semibold text-gray-800 mb-1">
                                        Common Name
                                    </label>
                                    <input
                                        id="medicine-common-name"
                                        type="text"
                                        value={data.common_name}
                                        onChange={(event) => setData('common_name', event.target.value)}
                                        className="w-full rounded-lg border-gray-300 text-xs focus:border-primary-500 focus:ring-primary-500"
                                    />
                                </div>
                                <div>
                                    <label htmlFor="medicine-kingdom" className="block text-xs font-semibold text-gray-800 mb-1">
                                        Kingdom / Source
                                    </label>
                                    <select
                                        id="medicine-kingdom"
                                        value={data.kingdom}
                                        onChange={(event) => setData('kingdom', event.target.value)}
                                        className="w-full rounded-lg border-gray-300 text-xs focus:border-primary-500 focus:ring-primary-500"
                                    >
                                        <option value="">-- Select Kingdom --</option>
                                        {KINGDOMS.map((k) => <option key={k} value={k}>{k}</option>)}
                                    </select>
                                </div>
                                <div>
                                    <label htmlFor="medicine-family" className="block text-xs font-semibold text-gray-800 mb-1">
                                        Botanical / Mineral Family
                                    </label>
                                    <input
                                        id="medicine-family"
                                        type="text"
                                        value={data.family}
                                        onChange={(event) => setData('family', event.target.value)}
                                        className="w-full rounded-lg border-gray-300 text-xs focus:border-primary-500 focus:ring-primary-500"
                                    />
                                </div>
                                <div>
                                    <label htmlFor="medicine-thermal" className="block text-xs font-semibold text-gray-800 mb-1">
                                        Thermal State
                                    </label>
                                    <select
                                        id="medicine-thermal"
                                        value={data.thermal_state}
                                        onChange={(event) => setData('thermal_state', event.target.value)}
                                        className="w-full rounded-lg border-gray-300 text-xs focus:border-primary-500 focus:ring-primary-500"
                                    >
                                        <option value="">-- Any / Unspecified --</option>
                                        {THERMALS.map((t) => <option key={t} value={t}>{t}</option>)}
                                    </select>
                                </div>
                            </div>

                            <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label htmlFor="medicine-miasm" className="block text-xs font-semibold text-gray-800 mb-1">
                                        Primary Miasm
                                    </label>
                                    <select
                                        id="medicine-miasm"
                                        value={data.miasm}
                                        onChange={(event) => setData('miasm', event.target.value)}
                                        className="w-full rounded-lg border-gray-300 text-xs focus:border-primary-500 focus:ring-primary-500"
                                    >
                                        <option value="">-- Unspecified --</option>
                                        {MIASMS.map((m) => <option key={m} value={m}>{m}</option>)}
                                    </select>
                                </div>
                                <div>
                                    <label htmlFor="medicine-relationships" className="block text-xs font-semibold text-gray-800 mb-1">
                                        Complementary / Related Remedies
                                    </label>
                                    <input
                                        id="medicine-relationships"
                                        type="text"
                                        value={data.relationships}
                                        onChange={(event) => setData('relationships', event.target.value)}
                                        className="w-full rounded-lg border-gray-300 text-xs focus:border-primary-500 focus:ring-primary-500"
                                    />
                                </div>
                            </div>

                            <div>
                                <label htmlFor="medicine-keynotes" className="block text-xs font-semibold text-gray-800 mb-1">
                                    Guiding Keynotes &amp; Modalities Synopsis
                                </label>
                                <textarea
                                    id="medicine-keynotes"
                                    rows={3}
                                    value={data.keynotes}
                                    onChange={(event) => setData('keynotes', event.target.value)}
                                    className="w-full rounded-lg border-gray-300 text-xs focus:border-primary-500 focus:ring-primary-500"
                                />
                            </div>
                        </div>

                        <div className="grid grid-cols-1 md:grid-cols-3 gap-4 border-t border-gray-100 pt-4">
                            <div className="md:col-span-2">
                                <label htmlFor="medicine-default-instruction" className="block text-xs font-semibold text-gray-800 mb-1">
                                    Default Administration Instruction
                                </label>
                                <input
                                    id="medicine-default-instruction"
                                    type="text"
                                    value={data.default_instruction}
                                    onChange={(event) => setData('default_instruction', event.target.value)}
                                    className="w-full rounded-lg border-gray-300 text-xs focus:border-primary-500 focus:ring-primary-500"
                                />
                                <FieldError id="medicine-default-instruction-error" message={errors.default_instruction} />
                            </div>
                            <div>
                                <label htmlFor="medicine-stock-qty" className="block text-xs font-semibold text-gray-800 mb-1">
                                    Reference Stock Qty
                                </label>
                                <input
                                    id="medicine-stock-qty"
                                    type="number"
                                    min="0"
                                    value={data.stock_qty}
                                    onChange={(event) => setData('stock_qty', event.target.value)}
                                    className="w-full rounded-lg border-gray-300 text-xs focus:border-primary-500 focus:ring-primary-500"
                                />
                                <FieldError id="medicine-stock-qty-error" message={errors.stock_qty} />
                            </div>
                        </div>

                        <div className="flex flex-wrap items-center justify-between gap-3 pt-4 border-t border-gray-100">
                            <label htmlFor="medicine-active" className="inline-flex items-center gap-2 cursor-pointer">
                                <input
                                    id="medicine-active"
                                    type="checkbox"
                                    checked={data.is_active}
                                    onChange={(event) => setData('is_active', event.target.checked)}
                                    className="rounded border-gray-300 text-primary-600 focus:ring-primary-500"
                                    aria-invalid={Boolean(errors.is_active)}
                                    aria-describedby={errors.is_active ? 'medicine-active-error' : undefined}
                                />
                                <span className="text-xs font-semibold text-gray-700">Active</span>
                            </label>
                            <FieldError id="medicine-active-error" message={errors.is_active} />

                            <div className="flex items-center gap-3 w-full sm:w-auto justify-end">
                                <Link
                                    href={route('admin.medicines.index')}
                                    className="min-h-[40px] px-4 py-2 rounded-lg border border-gray-300 bg-white text-xs font-semibold text-gray-700 hover:bg-gray-50 inline-flex items-center"
                                >
                                    Cancel
                                </Link>
                                <button
                                    type="submit"
                                    disabled={processing}
                                    className="min-h-[40px] rounded-lg bg-primary-600 hover:bg-primary-700 px-5 py-2 text-xs font-bold text-white shadow-2xs transition disabled:cursor-not-allowed disabled:opacity-50"
                                >
                                    {processing ? 'Updating...' : 'Update Remedy'}
                                </button>
                            </div>
                        </div>
                        {processing && <p role="status" className="text-xs text-gray-600">Updating medicine...</p>}
                    </form>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
