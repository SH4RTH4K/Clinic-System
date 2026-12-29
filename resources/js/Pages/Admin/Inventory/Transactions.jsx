import React, { useState } from 'react';
import { Head, Link, router } from '@inertiajs/react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import PageHeader from '@/Components/PageHeader';
import Pagination from '@/Components/Pagination';

function safeRoute(name, params, fallback = '#') {
    try {
        if (typeof route === 'function' && route().has(name)) {
            return route(name, params);
        }
    } catch {
        // Fallback when route is unavailable
    }

    return fallback;
}

export default function Transactions({ transactions = { data: [] }, filters = {} }) {
    const safeTransactions = (transactions && typeof transactions === 'object') ? transactions : { data: [] };
    const safeData = Array.isArray(safeTransactions.data) ? safeTransactions.data : [];
    const safeFilters = (filters && typeof filters === 'object' && !Array.isArray(filters)) ? filters : {};

    const [selectedType, setSelectedType] = useState(safeFilters?.type || 'all');

    const handleTypeChange = (type) => {
        setSelectedType(type);
        router.get(
            safeRoute('admin.inventory.transactions', undefined, '/admin/inventory/transactions'),
            {
                type: type !== 'all' ? type : undefined,
                batch_id: safeFilters?.batch_id || undefined,
            },
            { preserveState: true, replace: true }
        );
    };

    const typeBadge = (type) => {
        switch (type) {
            case 'purchase':
                return <span className="px-2 py-0.5 rounded text-[10px] font-bold uppercase bg-emerald-100 text-emerald-800">Purchase</span>;
            case 'dispense':
                return <span className="px-2 py-0.5 rounded text-[10px] font-bold uppercase bg-sky-100 text-sky-800">Dispense</span>;
            case 'adjustment':
                return <span className="px-2 py-0.5 rounded text-[10px] font-bold uppercase bg-purple-100 text-purple-800">Adjustment</span>;
            case 'return':
                return <span className="px-2 py-0.5 rounded text-[10px] font-bold uppercase bg-teal-100 text-teal-800">Return</span>;
            case 'wastage':
                return <span className="px-2 py-0.5 rounded text-[10px] font-bold uppercase bg-rose-100 text-rose-800">Wastage</span>;
            default:
                return <span className="px-2 py-0.5 rounded text-[10px] font-bold uppercase bg-gray-100 text-gray-800">{type}</span>;
        }
    };

    return (
        <AuthenticatedLayout>
            <Head title="Pharmacy Stock Ledger" />

            <div className="py-6 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
                <PageHeader
                    title="Pharmacy Stock Ledger & Movement History"
                    subtitle="Immutable chronological ledger of all medication purchases, prescription dispensations, inventory adjustments, returns, and write-offs."
                    actions={
                        <div className="flex flex-wrap items-center gap-2 w-full sm:w-auto">
                            <a
                                href={safeRoute('admin.inventory.transactions.export', {
                                    type: selectedType !== 'all' ? selectedType : undefined,
                                    batch_id: safeFilters?.batch_id || undefined,
                                }, '/admin/inventory/transactions/export')}
                                target="_blank"
                                rel="noopener noreferrer"
                                className="flex-1 sm:flex-initial min-h-[38px] px-3.5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold rounded-lg shadow-xs transition inline-flex items-center justify-center gap-1.5"
                            >
                                <span>📥</span>
                                <span>Export Ledger CSV</span>
                            </a>
                            <Link
                                href={safeRoute('admin.inventory.index', undefined, '/admin/inventory')}
                                className="flex-1 sm:flex-initial min-h-[38px] px-4 py-2 border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 hover:bg-gray-50 text-gray-700 dark:text-gray-200 text-xs font-semibold rounded-lg shadow-xs transition inline-flex items-center justify-center"
                            >
                                Back to Inventory
                            </Link>
                        </div>
                    }
                />

                {/* Filter Pills */}
                <div className="flex bg-white dark:bg-gray-800 p-2 rounded-xl border border-gray-200 dark:border-gray-700 shadow-xs flex-wrap gap-1 text-xs">
                    {['all', 'purchase', 'dispense', 'adjustment', 'return', 'wastage'].map((t) => (
                        <button
                            key={t}
                            type="button"
                            onClick={() => handleTypeChange(t)}
                            className={`px-3 py-1.5 rounded-lg font-semibold uppercase text-[11px] transition ${
                                selectedType === t
                                    ? 'bg-teal-600 text-white shadow-xs'
                                    : 'text-gray-600 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700'
                            }`}
                        >
                            {t === 'all' ? 'All Movements' : t}
                        </button>
                    ))}
                </div>

                {/* Ledger Table & Mobile Cards */}
                <div className="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 shadow-xs overflow-hidden">
                    {/* Mobile Touch Cards (<768px) */}
                    <div className="block md:hidden divide-y divide-gray-200 dark:divide-gray-700">
                        {safeData.length > 0 ? (
                            safeData.map((tx, idx) => {
                                const serialNo = (safeTransactions?.from || 1) + idx;
                                const batch = tx.batch;
                                const qty = Number(tx.quantity);
                                const isNegative = qty < 0;

                                return (
                                    <div key={`m-${tx.id}`} className="p-3.5 space-y-2 text-xs">
                                        <div className="flex items-start justify-between gap-2">
                                            <div className="min-w-0">
                                                <div className="flex items-center gap-1.5 flex-wrap">
                                                    <span className="font-mono text-[11px] font-bold text-gray-600 dark:text-gray-300 bg-gray-100 dark:bg-gray-700 px-1.5 py-0.5 rounded border border-gray-200 dark:border-gray-600">
                                                        #{serialNo}
                                                    </span>
                                                    <div className="font-bold text-gray-900 dark:text-white truncate">
                                                        {batch?.item_name || 'Item'}
                                                    </div>
                                                </div>
                                                <div className="font-mono text-[11px] text-gray-500">
                                                    Batch: {batch?.batch_number || 'N/A'}
                                                </div>
                                            </div>
                                            <div className="text-right shrink-0">
                                                {typeBadge(tx.transaction_type)}
                                                <div className={`font-bold mt-1 ${isNegative ? 'text-rose-600' : 'text-emerald-600'}`}>
                                                    {qty > 0 ? `+${qty}` : qty} {batch?.unit || 'unit'}
                                                </div>
                                            </div>
                                        </div>
                                        <div className="flex flex-wrap items-center justify-between gap-2 text-[11px] text-gray-600 dark:text-gray-400">
                                            <span>Bal: <strong className="text-gray-900 dark:text-white">{Number(tx.balance_after).toLocaleString()} {batch?.unit || 'unit'}</strong></span>
                                            <span>
                                                {tx.visit ? (
                                                    <Link
                                                        href={safeRoute('admin.visits.show', tx.visit.id, `/admin/visits/${tx.visit.id}`)}
                                                        className="text-teal-600 hover:underline font-mono font-medium"
                                                    >
                                                        Visit #{tx.visit.id}
                                                    </Link>
                                                ) : (tx.reference_number || '—')}
                                            </span>
                                        </div>
                                        <div className="flex items-center justify-between text-[11px] text-gray-500">
                                            <span>{new Date(tx.created_at).toLocaleString()}</span>
                                            <span>{tx.performed_by?.name || 'System'}</span>
                                        </div>
                                    </div>
                                );
                            })
                        ) : (
                            <div className="p-8 text-center text-xs text-gray-400">
                                No stock transactions recorded yet.
                            </div>
                        )}
                    </div>

                    <div className="hidden md:block overflow-x-auto">
                        <table className="w-full text-left text-xs">
                            <thead className="bg-gray-50 dark:bg-gray-850 text-gray-600 dark:text-gray-400 font-semibold border-b border-gray-200 dark:border-gray-700">
                                <tr>
                                    <th scope="col" className="p-3.5 w-14 whitespace-nowrap">SL</th>
                                    <th className="p-3.5">Date &amp; Time</th>
                                    <th className="p-3.5">Type</th>
                                    <th className="p-3.5">Item &amp; Batch #</th>
                                    <th className="p-3.5">Quantity Changed</th>
                                    <th className="p-3.5">Balance After</th>
                                    <th className="p-3.5">Prescription / Reference</th>
                                    <th className="p-3.5">Performed By</th>
                                    <th className="p-3.5">Notes</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-gray-100 dark:divide-gray-700/60">
                                {safeData.length > 0 ? (
                                    safeData.map((tx, idx) => {
                                        const serialNo = (safeTransactions?.from || 1) + idx;
                                        const batch = tx.batch;
                                        const qty = Number(tx.quantity);
                                        const isNegative = qty < 0;

                                        return (
                                            <tr key={tx.id} className="hover:bg-gray-50/50 dark:hover:bg-gray-750/30 transition">
                                                <td className="p-3.5 font-mono text-xs font-semibold text-gray-500 tabular-nums whitespace-nowrap">
                                                    {serialNo}
                                                </td>
                                                <td className="p-3.5 font-mono text-gray-600 dark:text-gray-400 whitespace-nowrap">
                                                    {new Date(tx.created_at).toLocaleString()}
                                                </td>
                                                <td className="p-3.5 whitespace-nowrap">
                                                    {typeBadge(tx.transaction_type)}
                                                </td>
                                                <td className="p-3.5">
                                                    <div className="font-bold text-gray-900 dark:text-white">
                                                        {batch?.item_name || 'Item'}
                                                    </div>
                                                    <div className="font-mono text-[11px] text-gray-500">
                                                        Batch: {batch?.batch_number || 'N/A'}
                                                    </div>
                                                </td>
                                                <td className="p-3.5 font-bold whitespace-nowrap">
                                                    <span className={isNegative ? 'text-rose-600' : 'text-emerald-600'}>
                                                        {qty > 0 ? `+${qty}` : qty} {batch?.unit || 'unit'}
                                                    </span>
                                                </td>
                                                <td className="p-3.5 font-semibold text-gray-900 dark:text-white whitespace-nowrap">
                                                    {Number(tx.balance_after).toLocaleString()} {batch?.unit || 'unit'}
                                                </td>
                                                <td className="p-3.5">
                                                    {tx.visit ? (
                                                        <Link
                                                            href={safeRoute('admin.visits.show', tx.visit.id, `/admin/visits/${tx.visit.id}`)}
                                                            className="text-teal-600 hover:text-teal-700 font-mono font-medium"
                                                        >
                                                            Visit #{tx.visit.id} ({tx.visit.patient?.name || 'Patient'})
                                                        </Link>
                                                    ) : (
                                                        <span className="font-mono text-gray-500">
                                                            {tx.reference_number || '—'}
                                                        </span>
                                                    )}
                                                </td>
                                                <td className="p-3.5 text-gray-700 dark:text-gray-300 whitespace-nowrap">
                                                    {tx.performed_by?.name || 'System / Auto'}
                                                </td>
                                                <td className="p-3.5 text-gray-500 max-w-xs truncate" title={tx.notes}>
                                                    {tx.notes || '—'}
                                                </td>
                                            </tr>
                                        );
                                    })
                                ) : (
                                    <tr>
                                        <td colSpan="9" className="p-8 text-center text-xs text-gray-400">
                                            No stock transactions recorded yet.
                                        </td>
                                    </tr>
                                )}
                            </tbody>
                        </table>
                    </div>

                    {/* Pagination */}
                    {(safeTransactions?.total > 0 || safeTransactions.links) && (
                        <div className="px-4 pb-4 border-t border-gray-200 dark:border-gray-700">
                            <Pagination
                                links={safeTransactions.links}
                                from={safeTransactions.from}
                                to={safeTransactions.to}
                                total={safeTransactions.total}
                                itemLabel="transactions"
                            />
                        </div>
                    )}
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
