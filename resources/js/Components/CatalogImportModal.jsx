import { useForm } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';

export default function CatalogImportModal({
    show = false,
    onClose = () => {},
    title = 'Import Catalog',
    subtitle = 'Upload a CSV or JSON file with duplicate protection',
    templateRoute,
    templateHelpText = 'Download the sample CSV template with supported headers and example rows.',
    importRoute,
    matchKeyLabel = 'Primary key',
    importLabel = 'Start Import',
    allowAppend = true,
    hideStrategy = false,
    accept = '.csv,.json,.txt',
}) {
    const fileInputRef = useRef(null);
    const [dragOver, setDragOver] = useState(false);
    const [selectedFileName, setSelectedFileName] = useState('');
    const [selectedFileSize, setSelectedFileSize] = useState('');

    const { data, setData, post, processing, errors, reset, clearErrors, progress } = useForm({
        file: null,
        duplicate_strategy: 'skip',
    });

    useEffect(() => {
        if (!show) return undefined;

        const prevOverflow = document.body.style.overflow;
        document.body.style.overflow = 'hidden';

        const handleEscape = (e) => {
            if (e.key === 'Escape' && !processing) {
                handleClose();
            }
        };
        window.addEventListener('keydown', handleEscape);

        return () => {
            document.body.style.overflow = prevOverflow;
            window.removeEventListener('keydown', handleEscape);
        };
    }, [show, processing]);

    if (!show) {
        return null;
    }

    const handleFileChange = (file) => {
        if (!file) return;
        setData('file', file);
        setSelectedFileName(file.name);
        setSelectedFileSize(`${(file.size / 1024).toFixed(1)} KB`);
        clearErrors('file');
    };

    const handleDrop = (e) => {
        e.preventDefault();
        setDragOver(false);
        if (e.dataTransfer.files && e.dataTransfer.files[0]) {
            handleFileChange(e.dataTransfer.files[0]);
        }
    };

    const handleClose = () => {
        if (processing) return;
        reset();
        setSelectedFileName('');
        setSelectedFileSize('');
        clearErrors();
        onClose();
    };

    const handleSubmit = (e) => {
        e.preventDefault();
        if (!data.file) return;

        post(importRoute, {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                reset();
                setSelectedFileName('');
                setSelectedFileSize('');
                onClose();
            },
        });
    };

    const strategies = [
        {
            key: 'skip',
            title: 'Skip Existing Records (ডুপ্লিকেট বাদ দিন)',
            badge: 'Safe',
            badgeClass: 'bg-emerald-100 text-emerald-800',
            description: 'Keep existing records unchanged and insert only new items.',
        },
        {
            key: 'update',
            title: 'Update Existing Records (বিদ্যমান ডাটা আপডেট করুন)',
            badge: null,
            description: 'Update matching existing records with incoming file values while creating new ones.',
        },
        ...(allowAppend
            ? [
                {
                    key: 'append',
                    title: 'Always Append (সব নতুন হিসেবে যোগ করুন)',
                    badge: null,
                    description: 'Insert every row as a new entry regardless of existing matches.',
                },
            ]
            : []),
    ];

    return (
        <div
            className="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-slate-950/55 p-0 sm:p-4 backdrop-blur-[1px]"
            role="presentation"
            onMouseDown={(e) => e.target === e.currentTarget && handleClose()}
        >
            <section
                role="dialog"
                aria-modal="true"
                aria-labelledby="catalog-import-modal-title"
                className="flex flex-col w-full max-w-xl max-h-[94vh] sm:max-h-[90vh] rounded-t-2xl sm:rounded-2xl bg-white shadow-2xl overflow-hidden border border-slate-200"
            >
                {/* Pinned Header */}
                <div className="shrink-0 flex items-start justify-between gap-3 px-4 py-3.5 sm:px-6 sm:py-4 border-b border-gray-100 bg-white">
                    <div className="flex items-start gap-3 min-w-0">
                        <div className="w-10 h-10 rounded-xl bg-primary-50 text-primary-600 flex items-center justify-center shrink-0 border border-primary-200 shadow-2xs">
                            <svg className="w-5 h-5" fill="none" viewBox="0 0 24 24" strokeWidth="1.75" stroke="currentColor">
                                <path strokeLinecap="round" strokeLinejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5m-13.5-9L12 3m0 0l4.5 4.5M12 3v13.5" />
                            </svg>
                        </div>
                        <div className="min-w-0">
                            <h3 id="catalog-import-modal-title" className="text-sm sm:text-base font-bold text-gray-900">
                                {title}
                            </h3>
                            <p className="text-xs text-gray-500 mt-0.5">{subtitle}</p>
                        </div>
                    </div>
                    <button
                        type="button"
                        onClick={handleClose}
                        disabled={processing}
                        aria-label="Close import dialog"
                        className="shrink-0 min-w-[40px] min-h-[40px] flex items-center justify-center text-gray-400 hover:text-gray-700 hover:bg-gray-100 rounded-lg transition cursor-pointer"
                    >
                        ✕
                    </button>
                </div>

                {/* Scrollable Form Body */}
                <form id="catalog-import-form" onSubmit={handleSubmit} className="flex-1 overflow-y-auto px-4 py-4 sm:px-6 sm:py-5 space-y-4">
                    {/* Sample Template Download Banner */}
                    {templateRoute && (
                        <div className="bg-sky-50 border border-sky-200 rounded-xl p-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs">
                            <div className="flex items-start gap-2.5 text-sky-900">
                                <svg className="w-4 h-4 text-sky-600 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" strokeWidth="2" stroke="currentColor">
                                    <path strokeLinecap="round" strokeLinejoin="round" d="M11.25 11.25l.041-.02a.75.75 0 011.063.852l-.708 2.836a.75.75 0 001.063.853l.041-.021M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-9-3.75h.008v.008H12V8.25z" />
                                </svg>
                                <span>{templateHelpText}</span>
                            </div>
                            <a
                                href={templateRoute}
                                className="inline-flex items-center justify-center gap-1.5 min-h-[38px] bg-white hover:bg-sky-100 text-sky-700 font-bold px-3 py-1.5 rounded-lg border border-sky-300 shadow-2xs shrink-0 transition"
                            >
                                <svg className="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" strokeWidth="2" stroke="currentColor">
                                    <path strokeLinecap="round" strokeLinejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3" />
                                </svg>
                                Template CSV
                            </a>
                        </div>
                    )}

                    {/* File Dropzone */}
                    <div>
                        <label htmlFor="catalog-import-file" className="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-2">
                            Select File (.csv, .json) <span className="text-rose-500">*</span>
                        </label>
                        <div
                            onDragOver={(e) => {
                                e.preventDefault();
                                setDragOver(true);
                            }}
                            onDragLeave={() => setDragOver(false)}
                            onDrop={handleDrop}
                            onClick={() => fileInputRef.current?.click()}
                            className={`border-2 border-dashed rounded-xl p-5 text-center cursor-pointer transition ${
                                dragOver
                                    ? 'border-primary-500 bg-primary-50/50'
                                    : errors.file
                                        ? 'border-rose-300 bg-rose-50/30'
                                        : 'border-gray-300 bg-gray-50/50 hover:bg-gray-100/60'
                            }`}
                        >
                            <input
                                ref={fileInputRef}
                                id="catalog-import-file"
                                name="catalog_import_file"
                                aria-label="Select CSV or JSON file to import"
                                type="file"
                                accept={accept}
                                className="hidden"
                                onChange={(e) => {
                                    if (e.target.files && e.target.files[0]) {
                                        handleFileChange(e.target.files[0]);
                                    }
                                }}
                            />

                            {selectedFileName ? (
                                <div className="flex items-center justify-center gap-3">
                                    <div className="w-9 h-9 rounded-lg bg-emerald-100 text-emerald-700 flex items-center justify-center font-bold">
                                        📄
                                    </div>
                                    <div className="text-left min-w-0">
                                        <p className="text-sm font-bold text-gray-900 truncate">{selectedFileName}</p>
                                        <p className="text-xs text-gray-500">{selectedFileSize} · Click or drop to change</p>
                                    </div>
                                </div>
                            ) : (
                                <div className="space-y-1.5">
                                    <div className="w-10 h-10 mx-auto rounded-full bg-gray-100 text-gray-500 flex items-center justify-center">
                                        <svg className="w-5 h-5" fill="none" viewBox="0 0 24 24" strokeWidth="1.5" stroke="currentColor">
                                            <path strokeLinecap="round" strokeLinejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m6.75 12l-3-3m0 0l-3 3m3-3v6m-1.5-15H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" />
                                        </svg>
                                    </div>
                                    <p className="text-xs font-semibold text-gray-700">
                                        Click to browse or drag &amp; drop CSV / JSON file
                                    </p>
                                    <p className="text-[11px] text-gray-500">
                                        Supported: UTF-8 CSV or JSON array (Max: 10MB, up to 5,000 rows)
                                    </p>
                                </div>
                            )}
                        </div>
                        {errors.file && <p className="mt-1.5 text-xs text-rose-600 font-semibold">{errors.file}</p>}
                    </div>

                    {/* Deduplication Strategy */}
                    {!hideStrategy && (
                        <div>
                            <div className="flex flex-wrap items-center justify-between gap-1 mb-2">
                                <span id="deduplication-strategy-heading" className="block text-xs font-bold text-gray-700 uppercase tracking-wider">
                                    Deduplication Strategy <span className="text-rose-500">*</span>
                                </span>
                                <span className="text-[11px] text-gray-500">Match key: {matchKeyLabel}</span>
                            </div>

                            <div role="radiogroup" aria-labelledby="deduplication-strategy-heading" className="space-y-2">
                                {strategies.map((item) => (
                                    <label
                                        key={item.key}
                                        className={`flex items-start gap-3 p-3 rounded-xl border cursor-pointer transition ${
                                            data.duplicate_strategy === item.key
                                                ? 'border-primary-500 bg-primary-50/40 ring-1 ring-primary-500'
                                                : 'border-gray-200 hover:bg-gray-50'
                                        }`}
                                    >
                                        <input
                                            id={`duplicate-strategy-${item.key}`}
                                            type="radio"
                                            name="duplicate_strategy"
                                            value={item.key}
                                            checked={data.duplicate_strategy === item.key}
                                            onChange={(e) => setData('duplicate_strategy', e.target.value)}
                                            className="mt-0.5 text-primary-600 focus:ring-primary-500"
                                        />
                                        <div className="text-xs">
                                            <div className="font-bold text-gray-900 flex flex-wrap items-center gap-1.5">
                                                <span>{item.title}</span>
                                                {item.badge && (
                                                    <span className={`text-[10px] font-bold px-1.5 py-0.5 rounded ${item.badgeClass}`}>
                                                        {item.badge}
                                                    </span>
                                                )}
                                            </div>
                                            <p className="text-gray-500 mt-0.5">{item.description}</p>
                                        </div>
                                    </label>
                                ))}
                            </div>
                            {errors.duplicate_strategy && (
                                <p className="mt-1.5 text-xs text-rose-600 font-semibold">{errors.duplicate_strategy}</p>
                            )}
                        </div>
                    )}

                    {progress && (
                        <div className="w-full bg-gray-200 rounded-full h-2.5 overflow-hidden">
                            <div
                                className="bg-primary-600 h-2.5 rounded-full transition-all duration-300"
                                style={{ width: `${progress.percentage}%` }}
                            />
                        </div>
                    )}
                </form>

                {/* Pinned Responsive Footer */}
                <div className="shrink-0 flex flex-col-reverse sm:flex-row sm:justify-end gap-2.5 px-4 py-3.5 sm:px-6 sm:py-4 border-t border-gray-100 bg-gray-50">
                    <button
                        type="button"
                        onClick={handleClose}
                        disabled={processing}
                        className="min-h-[44px] w-full sm:w-auto px-4 py-2 text-xs font-semibold text-gray-700 bg-white border border-gray-300 rounded-lg shadow-2xs hover:bg-gray-50 transition cursor-pointer"
                    >
                        Cancel (বাতিল)
                    </button>
                    <button
                        type="submit"
                        form="catalog-import-form"
                        disabled={processing || !data.file}
                        className="min-h-[44px] w-full sm:w-auto inline-flex items-center justify-center gap-2 px-5 py-2 text-xs font-bold text-white bg-primary-600 rounded-lg shadow-2xs hover:bg-primary-700 disabled:opacity-50 transition cursor-pointer"
                    >
                        {processing ? 'Processing Import...' : importLabel}
                    </button>
                </div>
            </section>
        </div>
    );
}
