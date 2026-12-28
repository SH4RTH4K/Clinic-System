import { useForm } from '@inertiajs/react';

const SUMMARY_BADGES = [
    { key: 'manufacturers', label: 'Manufacturers', color: 'border-slate-200 bg-slate-50 text-slate-800' },
    { key: 'medicines', label: 'Medicines', color: 'border-emerald-200 bg-emerald-50/70 text-emerald-900' },
    { key: 'pharmaceuticals', label: 'Pharmaceuticals', color: 'border-sky-200 bg-sky-50/70 text-sky-900' },
    { key: 'symptoms', label: 'Symptoms / Rubrics', color: 'border-indigo-200 bg-indigo-50/70 text-indigo-900' },
    { key: 'symptom_medicine_maps', label: 'Repertory Maps', color: 'border-violet-200 bg-violet-50/70 text-violet-900' },
    { key: 'lab_investigations', label: 'Lab Investigations', color: 'border-cyan-200 bg-cyan-50/70 text-cyan-900' },
    { key: 'advice_items', label: 'Advice Items', color: 'border-amber-200 bg-amber-50/70 text-amber-900' },
    { key: 'food_restrictions', label: 'Food Restrictions', color: 'border-rose-200 bg-rose-50/70 text-rose-900' },
    { key: 'medicine_batches', label: 'Inventory Batches', color: 'border-teal-200 bg-teal-50/70 text-teal-900' },
];

export default function CatalogBundleSyncPanel({ catalogSummary = {}, report = null, pageErrors = {} }) {
    const exportForm = useForm({
        include_catalogs: true,
        include_guidelines: true,
        include_inventory: false,
    });

    const importForm = useForm({
        bundle_file: null,
        duplicate_strategy: 'skip',
        include_catalogs: true,
        include_guidelines: true,
        include_inventory: false,
        preserve_approved_maps: true,
    });

    const exportHref = route('admin.system_health.catalog_bundle.export', {
        include_catalogs: exportForm.data.include_catalogs ? 1 : 0,
        include_guidelines: exportForm.data.include_guidelines ? 1 : 0,
        include_inventory: exportForm.data.include_inventory ? 1 : 0,
    });

    const hasExportSelection =
        exportForm.data.include_catalogs ||
        exportForm.data.include_guidelines ||
        exportForm.data.include_inventory;

    const hasImportSelection =
        importForm.data.include_catalogs ||
        importForm.data.include_guidelines ||
        importForm.data.include_inventory;

    const combinedErrors = { ...pageErrors, ...importForm.errors };

    function handleImportSubmit(event) {
        event.preventDefault();
        if (!importForm.data.bundle_file || !hasImportSelection) {
            return;
        }

        importForm.post(route('admin.system_health.catalog_bundle.import'), {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                importForm.setData('bundle_file', null);
                const inputEl = document.getElementById('catalog-bundle-file-input');
                if (inputEl) {
                    inputEl.value = '';
                }
            },
        });
    }

    const reportModules = report?.modules ? Object.entries(report.modules) : [];

    return (
        <div className="space-y-6 animate-in fade-in duration-150">
            {/* Overview & Live Record Footprint */}
            <section className="rounded-xl border border-slate-200 bg-white p-5 shadow-2xs space-y-4">
                <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                    <div>
                        <h2 className="text-base font-bold text-slate-900">
                            One-Operation Medicines &amp; Repertory Bundle Sync (লোকাল থেকে লাইভ সিঙ্ক)
                        </h2>
                        <p className="mt-1 text-xs text-slate-600 leading-relaxed">
                            Export all 9 <strong>Medicines &amp; Repertory</strong> modules into one portable JSON bundle from Local and import them into Live in a single operation—matched by natural names, potencies, and codes without duplicating records or overwriting existing patients, visits, or live batch stock quantities.
                        </p>
                    </div>
                </div>

                <div className="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-2.5">
                    {SUMMARY_BADGES.map((item) => (
                        <div
                            key={item.key}
                            className={`rounded-lg border px-3 py-2.5 flex items-center justify-between gap-2 ${item.color}`}
                        >
                            <span className="text-xs font-medium truncate">{item.label}</span>
                            <span className="text-sm font-bold tabular-nums">
                                {Number(catalogSummary[item.key] ?? 0).toLocaleString()}
                            </span>
                        </div>
                    ))}
                </div>
            </section>

            {/* Step 1 Export + Step 2 Import Grid */}
            <div className="grid grid-cols-1 lg:grid-cols-2 gap-5">
                {/* Export Card */}
                <section className="rounded-xl border border-slate-200 bg-white p-5 shadow-2xs flex flex-col justify-between space-y-4">
                    <div className="space-y-4">
                        <div>
                            <span className="inline-flex items-center rounded-full bg-cyan-50 px-2.5 py-0.5 text-[11px] font-bold text-cyan-800 border border-cyan-200">
                                Step 1 · On Local Environment
                            </span>
                            <h3 className="mt-2 text-sm font-bold text-slate-900">
                                Export Unified Catalog Bundle (.json)
                            </h3>
                            <p className="mt-1 text-xs text-slate-600">
                                Packages active and inactive catalog entries cleanly with natural-key references for Symptom Maps and Inventory batches.
                            </p>
                        </div>

                        <div className="space-y-2 border-t border-slate-100 pt-3">
                            <label className="flex items-start gap-2.5 rounded-lg border border-slate-200 p-3 min-h-[44px] cursor-pointer hover:bg-slate-50">
                                <input
                                    type="checkbox"
                                    checked={exportForm.data.include_catalogs}
                                    onChange={(e) => exportForm.setData('include_catalogs', e.target.checked)}
                                    className="mt-0.5 h-4 w-4 rounded border-slate-300 text-cyan-700 focus:ring-cyan-600"
                                />
                                <span className="text-xs text-slate-700">
                                    <strong className="block text-slate-900">Clinical &amp; Repertory Catalogs (6 Modules)</strong>
                                    Manufacturers, Medicines, Pharmaceuticals, Symptoms/Rubrics, Symptom Maps &amp; Lab Investigations.
                                </span>
                            </label>

                            <label className="flex items-start gap-2.5 rounded-lg border border-slate-200 p-3 min-h-[44px] cursor-pointer hover:bg-slate-50">
                                <input
                                    type="checkbox"
                                    checked={exportForm.data.include_guidelines}
                                    onChange={(e) => exportForm.setData('include_guidelines', e.target.checked)}
                                    className="mt-0.5 h-4 w-4 rounded border-slate-300 text-cyan-700 focus:ring-cyan-600"
                                />
                                <span className="text-xs text-slate-700">
                                    <strong className="block text-slate-900">Advice Items &amp; Food Restrictions (2 Modules)</strong>
                                    Bilingual clinical advice prescriptions and homeopathic/allopathic dietary rules.
                                </span>
                            </label>

                            <label className="flex items-start gap-2.5 rounded-lg border border-slate-200 p-3 min-h-[44px] cursor-pointer hover:bg-slate-50">
                                <input
                                    type="checkbox"
                                    checked={exportForm.data.include_inventory}
                                    onChange={(e) => exportForm.setData('include_inventory', e.target.checked)}
                                    className="mt-0.5 h-4 w-4 rounded border-slate-300 text-cyan-700 focus:ring-cyan-600"
                                />
                                <span className="text-xs text-slate-700">
                                    <strong className="block text-slate-900">Include Pharmacy Inventory Batches (Optional)</strong>
                                    Include batch numbers, expiry dates, MRP, and opening stock for new missing batches.
                                </span>
                            </label>
                        </div>
                    </div>

                    <div className="pt-2 border-t border-slate-100">
                        {hasExportSelection ? (
                            <a
                                href={exportHref}
                                download
                                className="inline-flex min-h-[44px] w-full items-center justify-center gap-2 rounded-lg bg-slate-900 px-4 py-2.5 text-xs font-bold text-white shadow-2xs transition hover:bg-slate-700 focus:outline-none focus:ring-2 focus:ring-cyan-600 focus:ring-offset-2"
                            >
                                <span>⬇️</span>
                                <span>Download Full Catalog Bundle (.json)</span>
                            </a>
                        ) : (
                            <button
                                type="button"
                                disabled
                                className="inline-flex min-h-[44px] w-full items-center justify-center rounded-lg bg-slate-300 px-4 py-2.5 text-xs font-bold text-slate-500 cursor-not-allowed"
                            >
                                Select at least one dataset group to export
                            </button>
                        )}
                    </div>
                </section>

                {/* Import Card */}
                <section className="rounded-xl border border-emerald-200 bg-white p-5 shadow-2xs space-y-4">
                    <div>
                        <span className="inline-flex items-center rounded-full bg-emerald-50 px-2.5 py-0.5 text-[11px] font-bold text-emerald-800 border border-emerald-200">
                            Step 2 · On Live Server
                        </span>
                        <h3 className="mt-2 text-sm font-bold text-slate-900">
                            Import Catalog Bundle in One Operation
                        </h3>
                        <p className="mt-1 text-xs text-slate-600">
                            Imports modules in dependency order inside one database transaction, re-linking Symptom Maps and batches safely to Live records.
                        </p>
                    </div>

                    <form onSubmit={handleImportSubmit} className="space-y-4">
                        <div>
                            <label htmlFor="catalog-bundle-file-input" className="block text-xs font-semibold text-slate-700">
                                Select Catalog Bundle File (.json, up to 25 MB)
                            </label>
                            <input
                                id="catalog-bundle-file-input"
                                type="file"
                                accept=".json,application/json"
                                onChange={(e) => importForm.setData('bundle_file', e.target.files?.[0] ?? null)}
                                className="mt-1.5 block w-full min-h-[44px] rounded-lg border border-slate-300 bg-slate-50 px-3 py-2 text-xs text-slate-700 file:mr-3 file:rounded-md file:border-0 file:bg-emerald-700 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-white hover:file:bg-emerald-800"
                            />
                            {combinedErrors.bundle_file && (
                                <p className="mt-1 text-xs font-medium text-rose-700">{combinedErrors.bundle_file}</p>
                            )}
                        </div>

                        <div className="space-y-2">
                            <span className="block text-xs font-semibold text-slate-700">Duplicate Handling on Live</span>
                            <div className="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                <label className={`flex items-start gap-2 rounded-lg border p-3 min-h-[44px] cursor-pointer transition ${
                                    importForm.data.duplicate_strategy === 'skip'
                                        ? 'border-emerald-600 bg-emerald-50/70'
                                        : 'border-slate-200 hover:bg-slate-50'
                                }`}>
                                    <input
                                        type="radio"
                                        name="bundle_duplicate_strategy"
                                        value="skip"
                                        checked={importForm.data.duplicate_strategy === 'skip'}
                                        onChange={() => importForm.setData('duplicate_strategy', 'skip')}
                                        className="mt-0.5 h-4 w-4 text-emerald-700 focus:ring-emerald-600"
                                    />
                                    <span className="text-xs text-slate-700">
                                        <strong className="block text-slate-900">Skip Existing (Default)</strong>
                                        Keep Live data untouched; add only missing records.
                                    </span>
                                </label>

                                <label className={`flex items-start gap-2 rounded-lg border p-3 min-h-[44px] cursor-pointer transition ${
                                    importForm.data.duplicate_strategy === 'update'
                                        ? 'border-amber-600 bg-amber-50/70'
                                        : 'border-slate-200 hover:bg-slate-50'
                                }`}>
                                    <input
                                        type="radio"
                                        name="bundle_duplicate_strategy"
                                        value="update"
                                        checked={importForm.data.duplicate_strategy === 'update'}
                                        onChange={() => importForm.setData('duplicate_strategy', 'update')}
                                        className="mt-0.5 h-4 w-4 text-amber-700 focus:ring-amber-600"
                                    />
                                    <span className="text-xs text-slate-700">
                                        <strong className="block text-slate-900">Update Existing</strong>
                                        Update matching Live metadata + add missing records.
                                    </span>
                                </label>
                            </div>
                        </div>

                        <div className="space-y-2 border-t border-slate-100 pt-3">
                            <label className="flex items-center gap-2.5 text-xs text-slate-700 min-h-[36px] cursor-pointer">
                                <input
                                    type="checkbox"
                                    checked={importForm.data.include_catalogs}
                                    onChange={(e) => importForm.setData('include_catalogs', e.target.checked)}
                                    className="h-4 w-4 rounded border-slate-300 text-emerald-700 focus:ring-emerald-600"
                                />
                                <span>Import Clinical &amp; Repertory Catalogs (6 modules)</span>
                            </label>

                            <label className="flex items-center gap-2.5 text-xs text-slate-700 min-h-[36px] cursor-pointer">
                                <input
                                    type="checkbox"
                                    checked={importForm.data.include_guidelines}
                                    onChange={(e) => importForm.setData('include_guidelines', e.target.checked)}
                                    className="h-4 w-4 rounded border-slate-300 text-emerald-700 focus:ring-emerald-600"
                                />
                                <span>Import Advice Items &amp; Food Restrictions (2 modules)</span>
                            </label>

                            <label className="flex items-start gap-2.5 text-xs text-slate-700 min-h-[36px] cursor-pointer">
                                <input
                                    type="checkbox"
                                    checked={importForm.data.preserve_approved_maps}
                                    onChange={(e) => importForm.setData('preserve_approved_maps', e.target.checked)}
                                    className="mt-0.5 h-4 w-4 rounded border-slate-300 text-emerald-700 focus:ring-emerald-600"
                                />
                                <span>
                                    Keep <strong>Approved</strong> status on incoming approved Symptom Maps{' '}
                                    <span className="text-slate-500">(uncheck to import all as Draft)</span>
                                </span>
                            </label>

                            <label className="flex items-start gap-2.5 text-xs text-slate-700 min-h-[36px] cursor-pointer">
                                <input
                                    type="checkbox"
                                    checked={importForm.data.include_inventory}
                                    onChange={(e) => importForm.setData('include_inventory', e.target.checked)}
                                    className="mt-0.5 h-4 w-4 rounded border-slate-300 text-emerald-700 focus:ring-emerald-600"
                                />
                                <span>
                                    Include Pharmacy Inventory Batches{' '}
                                    <span className="text-slate-500">(existing Live stock qty is never overwritten)</span>
                                </span>
                            </label>
                        </div>

                        <button
                            type="submit"
                            disabled={importForm.processing || !importForm.data.bundle_file || !hasImportSelection}
                            className="inline-flex min-h-[44px] w-full items-center justify-center gap-2 rounded-lg bg-emerald-700 px-4 py-2.5 text-xs font-bold text-white shadow-2xs transition hover:bg-emerald-800 focus:outline-none focus:ring-2 focus:ring-emerald-600 focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50"
                        >
                            <span>🚀</span>
                            <span>{importForm.processing ? 'Syncing Catalog Bundle…' : 'Import Catalog Bundle in One Operation'}</span>
                        </button>
                    </form>
                </section>
            </div>

            {/* Per-Module Sync Results */}
            {reportModules.length > 0 && (
                <section className="rounded-xl border border-emerald-200 bg-white p-5 shadow-2xs space-y-4">
                    <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                        <div>
                            <h3 className="text-sm font-bold text-slate-900">
                                Last Bundle Sync Breakdown ({report.strategy === 'update' ? 'Update Existing' : 'Skip Existing'})
                            </h3>
                            <p className="text-xs text-slate-600">
                                Processed {report.total_rows} items: {report.created} added, {report.updated} updated, {report.skipped} skipped
                                {report.errors_count > 0 ? `, ${report.errors_count} notices` : ''}.
                            </p>
                        </div>
                    </div>

                    {/* Desktop Table */}
                    <div className="hidden md:block overflow-x-auto rounded-lg border border-slate-200">
                        <table className="min-w-full divide-y divide-slate-200 text-xs">
                            <thead className="bg-slate-50 text-left font-semibold text-slate-700">
                                <tr>
                                    <th className="px-3.5 py-2.5">Module</th>
                                    <th className="px-3.5 py-2.5 text-right">Incoming</th>
                                    <th className="px-3.5 py-2.5 text-right">Added</th>
                                    <th className="px-3.5 py-2.5 text-right">Updated</th>
                                    <th className="px-3.5 py-2.5 text-right">Skipped</th>
                                    <th className="px-3.5 py-2.5 text-right">Notices</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100 bg-white">
                                {reportModules.map(([key, stat]) => (
                                    <tr key={key}>
                                        <td className="px-3.5 py-2 font-semibold text-slate-900">{stat.label}</td>
                                        <td className="px-3.5 py-2 text-right tabular-nums text-slate-600">{stat.total}</td>
                                        <td className="px-3.5 py-2 text-right tabular-nums font-bold text-emerald-700">{stat.created}</td>
                                        <td className="px-3.5 py-2 text-right tabular-nums font-bold text-amber-700">{stat.updated}</td>
                                        <td className="px-3.5 py-2 text-right tabular-nums text-slate-600">{stat.skipped}</td>
                                        <td className="px-3.5 py-2 text-right tabular-nums text-rose-700">{stat.errors}</td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>

                    {/* Mobile Cards */}
                    <div className="grid grid-cols-1 gap-2.5 md:hidden">
                        {reportModules.map(([key, stat]) => (
                            <div key={key} className="rounded-lg border border-slate-200 bg-slate-50 p-3 space-y-1.5 text-xs">
                                <div className="flex items-center justify-between font-bold text-slate-900">
                                    <span>{stat.label}</span>
                                    <span className="text-slate-500">{stat.total} total</span>
                                </div>
                                <div className="flex flex-wrap gap-2 text-[11px]">
                                    <span className="rounded bg-emerald-100 px-2 py-0.5 font-semibold text-emerald-800">Added: {stat.created}</span>
                                    <span className="rounded bg-amber-100 px-2 py-0.5 font-semibold text-amber-800">Updated: {stat.updated}</span>
                                    <span className="rounded bg-slate-200 px-2 py-0.5 font-semibold text-slate-700">Skipped: {stat.skipped}</span>
                                    {stat.errors > 0 && (
                                        <span className="rounded bg-rose-100 px-2 py-0.5 font-semibold text-rose-800">Notices: {stat.errors}</span>
                                    )}
                                </div>
                            </div>
                        ))}
                    </div>

                    {Array.isArray(report?.errors) && report.errors.length > 0 && (
                        <div className="rounded-lg border border-amber-200 bg-amber-50 p-3 text-xs text-amber-900 space-y-1">
                            <p className="font-bold">Validation / Skipped Row Notices:</p>
                            <ul className="list-disc pl-4 space-y-0.5">
                                {report.errors.map((err, idx) => (
                                    <li key={idx}>{err}</li>
                                ))}
                            </ul>
                        </div>
                    )}
                </section>
            )}
        </div>
    );
}
