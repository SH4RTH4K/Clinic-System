import { Link } from '@inertiajs/react';
import { useState } from 'react';
import {
    PRINT_FONT_BOUNDS,
    PRINT_FONT_DEFAULTS,
    PRINT_FONT_PRESETS,
    PRINT_FONT_SECTION_META,
    clampFontSize,
    normalizePrintFontSizes,
} from '@/Utils/printFontSizes';

const DOC_TABS = [
    {
        id: 'prescription_pdf',
        label: 'Prescription PDF & Digital Rx',
        shortLabel: 'Prescription (Rx)',
        icon: '📋',
        badge: 'mPDF A4 / Pre-Printed / /rx',
    },
    {
        id: 'invoice_a4',
        label: 'Standard Bill (A4 / A5)',
        shortLabel: 'Invoice (A4/A5)',
        icon: '📄',
        badge: 'Billing Print',
    },
    {
        id: 'pos_80mm',
        label: 'Thermal POS Receipt (80mm)',
        shortLabel: 'POS Slip (80mm)',
        icon: '🧾',
        badge: '80mm Thermal',
    },
];

export default function PrintTypographyStudio({
    value,
    bounds = PRINT_FONT_BOUNDS,
    onChange,
    errors = {},
    canUpdate = true,
    practiceType = 'homeopathy',
    clinicName = 'JB Homeo Hall',
    clinicNameBn = 'জে বি হোমিও হল',
    canViewPrescriptionOptions = false,
}) {
    const [activeDoc, setActiveDoc] = useState('prescription_pdf');
    const fonts = normalizePrintFontSizes(value, bounds);
    const activeGroup = fonts[activeDoc] || {};
    const activeBounds = bounds[activeDoc] || PRINT_FONT_BOUNDS[activeDoc] || {};
    const sectionFields = PRINT_FONT_SECTION_META[activeDoc] || [];

    const updateField = (group, key, nextVal) => {
        if (!canUpdate) return;
        const spec = (bounds[group] || PRINT_FONT_BOUNDS[group])?.[key];
        const nextGroup = {
            ...(fonts[group] || {}),
            [key]: nextVal === '' ? '' : nextVal,
        };
        if (spec && nextVal !== '' && typeof nextVal === 'number') {
            nextGroup[key] = clampFontSize(nextVal, spec);
        }
        onChange({
            ...fonts,
            [group]: nextGroup,
        });
    };

    const stepField = (group, key, delta) => {
        if (!canUpdate) return;
        const spec = (bounds[group] || PRINT_FONT_BOUNDS[group])?.[key];
        if (!spec) return;
        const current = Number(fonts[group]?.[key] ?? spec.default);
        const safeCurrent = Number.isFinite(current) ? current : Number(spec.default);
        updateField(group, key, clampFontSize(safeCurrent + delta, spec));
    };

    const applyGroupPreset = (presetName) => {
        if (!canUpdate) return;
        const preset = PRINT_FONT_PRESETS[activeDoc]?.[presetName];
        if (!preset) return;
        onChange({
            ...fonts,
            [activeDoc]: { ...preset },
        });
    };

    const resetAllToDefaults = () => {
        if (!canUpdate) return;
        onChange(normalizePrintFontSizes(PRINT_FONT_DEFAULTS, bounds));
    };

    const pdfPreview = fonts.prescription_pdf || PRINT_FONT_DEFAULTS.prescription_pdf;
    const invPreview = fonts.invoice_a4 || PRINT_FONT_DEFAULTS.invoice_a4;
    const posPreview = fonts.pos_80mm || PRINT_FONT_DEFAULTS.pos_80mm;

    return (
        <div className="space-y-4">
            {/* Document Type Tabs + Global Reset */}
            <div className="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                <div className="flex flex-wrap gap-2" role="tablist" aria-label="Print layout typography targets">
                    {DOC_TABS.map((tab) => {
                        const isActive = activeDoc === tab.id;
                        return (
                            <button
                                key={tab.id}
                                type="button"
                                role="tab"
                                aria-selected={isActive}
                                onClick={() => setActiveDoc(tab.id)}
                                className={`min-h-[44px] lg:min-h-[36px] px-3 py-1.5 rounded-lg border text-xs font-semibold transition cursor-pointer inline-flex items-center gap-2 ${
                                    isActive
                                        ? 'bg-primary-700 text-white border-primary-700 shadow-2xs'
                                        : 'bg-white text-gray-700 border-gray-300 hover:bg-gray-50'
                                }`}
                            >
                                <span>{tab.icon}</span>
                                <span>{tab.label}</span>
                            </button>
                        );
                    })}
                </div>

                {canUpdate && (
                    <button
                        type="button"
                        onClick={resetAllToDefaults}
                        className="min-h-[44px] lg:min-h-[34px] px-3 py-1.5 rounded-lg border border-gray-300 bg-white hover:bg-gray-50 text-xs font-semibold text-gray-700 transition cursor-pointer self-start lg:self-auto"
                    >
                        ↺ Reset All Print Fonts to Default
                    </button>
                )}
            </div>

            {/* 1-Click Presets Toolbar for Active Document */}
            <div className="rounded-xl border border-indigo-200 bg-indigo-50/50 p-3 flex flex-col lg:flex-row lg:items-center justify-between gap-2.5">
                <div className="text-xs text-indigo-950">
                    <span className="font-bold">⚡ Quick Size Presets:</span>{' '}
                    <span className="text-indigo-800">Adjust every section proportionally in one click or customize individual sections below.</span>
                </div>
                <div className="flex flex-wrap items-center gap-2 shrink-0">
                    {[
                        { key: 'compact', label: 'Compact (1-Page Fit)' },
                        { key: 'standard', label: 'Standard Default' },
                        { key: 'large', label: 'Large / Senior-Friendly' },
                    ].map((preset) => (
                        <button
                            key={preset.key}
                            type="button"
                            disabled={!canUpdate}
                            onClick={() => applyGroupPreset(preset.key)}
                            className="min-h-[44px] lg:min-h-[30px] px-3 py-1 rounded-md border border-indigo-300 bg-white hover:bg-indigo-100 text-xs font-semibold text-indigo-900 transition cursor-pointer disabled:opacity-50"
                        >
                            {preset.label}
                        </button>
                    ))}
                </div>
            </div>

            {/* Section Controls + Live Miniature Preview */}
            <div className="grid grid-cols-1 xl:grid-cols-12 gap-5 items-start">
                {/* Controls Column */}
                <div className="xl:col-span-7 grid grid-cols-1 lg:grid-cols-2 gap-3">
                    {sectionFields.map((field) => {
                        const spec = activeBounds[field.key] || { min: 8, max: 24, step: 0.5, default: 12 };
                        const rawVal = value?.[activeDoc]?.[field.key];
                        const displayVal = rawVal === '' ? '' : (activeGroup[field.key] ?? spec.default);
                        const inputId = `print-font-${activeDoc}-${field.key}`;
                        const errorKey = `print_font_sizes.${activeDoc}.${field.key}`;

                        return (
                            <div
                                key={field.key}
                                className="rounded-xl border border-gray-200 bg-white p-3.5 shadow-2xs space-y-2.5 flex flex-col justify-between"
                            >
                                <div>
                                    <div className="flex items-start justify-between gap-2">
                                        <label htmlFor={inputId} className="block text-xs font-bold text-gray-900">
                                            {field.labelEn}
                                            <span className="block font-bengali font-medium text-teal-800 text-[11px] mt-0.5">
                                                {field.labelBn}
                                            </span>
                                        </label>
                                        <span className="shrink-0 font-mono text-[11px] font-bold px-2 py-0.5 rounded bg-primary-50 text-primary-800 border border-primary-200">
                                            {displayVal === '' ? spec.default : displayVal}px
                                        </span>
                                    </div>
                                    <p className="text-[11px] text-gray-600 mt-1 leading-snug">{field.desc}</p>
                                </div>

                                <div className="space-y-1.5">
                                    <div className="flex items-center gap-1.5">
                                        <button
                                            type="button"
                                            disabled={!canUpdate || Number(displayVal || spec.default) <= spec.min}
                                            onClick={() => stepField(activeDoc, field.key, -spec.step)}
                                            aria-label={`Decrease ${field.labelEn}`}
                                            className="min-h-[44px] min-w-[44px] lg:min-h-[34px] lg:min-w-[34px] rounded-md border border-gray-300 bg-gray-50 hover:bg-gray-100 text-sm font-bold text-gray-800 flex items-center justify-center cursor-pointer disabled:opacity-40"
                                        >
                                            −
                                        </button>
                                        <input
                                            id={inputId}
                                            name={`print_font_sizes[${activeDoc}][${field.key}]`}
                                            type="number"
                                            min={spec.min}
                                            max={spec.max}
                                            step={spec.step}
                                            disabled={!canUpdate}
                                            value={displayVal}
                                            onChange={(e) => {
                                                const v = e.target.value;
                                                if (v === '') {
                                                    updateField(activeDoc, field.key, '');
                                                    return;
                                                }
                                                const num = Number(v);
                                                updateField(activeDoc, field.key, Number.isFinite(num) ? num : spec.default);
                                            }}
                                            onBlur={() => {
                                                if (rawVal === '' || !Number.isFinite(Number(rawVal))) {
                                                    updateField(activeDoc, field.key, spec.default);
                                                } else {
                                                    updateField(activeDoc, field.key, clampFontSize(Number(rawVal), spec));
                                                }
                                            }}
                                            className="flex-1 min-w-0 min-h-[44px] lg:min-h-[34px] rounded-md border-gray-300 text-center text-xs font-mono font-bold shadow-2xs focus:border-primary-500 focus:ring-primary-500"
                                        />
                                        <button
                                            type="button"
                                            disabled={!canUpdate || Number(displayVal || spec.default) >= spec.max}
                                            onClick={() => stepField(activeDoc, field.key, spec.step)}
                                            aria-label={`Increase ${field.labelEn}`}
                                            className="min-h-[44px] min-w-[44px] lg:min-h-[34px] lg:min-w-[34px] rounded-md border border-gray-300 bg-gray-50 hover:bg-gray-100 text-sm font-bold text-gray-800 flex items-center justify-center cursor-pointer disabled:opacity-40"
                                        >
                                            +
                                        </button>
                                    </div>
                                    <div className="flex items-center justify-between text-[10px] text-gray-500">
                                        <span>Range: {spec.min}–{spec.max}px (step {spec.step})</span>
                                        <span>Default: {spec.default}px</span>
                                    </div>
                                    {errors[errorKey] && (
                                        <p className="text-[11px] font-semibold text-red-600">{errors[errorKey]}</p>
                                    )}
                                </div>
                            </div>
                        );
                    })}
                </div>

                {/* Live Miniature Preview Column */}
                <div className="xl:col-span-5 rounded-xl border border-slate-300 bg-slate-100/80 p-3.5 space-y-2.5">
                    <div className="flex items-center justify-between gap-2">
                        <span className="text-xs font-bold text-slate-800 uppercase tracking-wider">
                            👁️ Live Section Size Preview
                        </span>
                        <span className="text-[11px] font-medium text-slate-600">
                            Exact px scale
                        </span>
                    </div>

                    {activeDoc === 'prescription_pdf' && (
                        <div className="bg-white rounded-lg border border-slate-300 p-3.5 shadow-2xs space-y-2 overflow-hidden text-gray-900">
                            <div className="text-center border-b border-cyan-700 pb-1.5">
                                <div className="font-bold text-cyan-800 leading-tight break-words" style={{ fontSize: `${pdfPreview.header_title_px}px` }}>
                                    {clinicName} {clinicNameBn ? `(${clinicNameBn})` : ''}
                                </div>
                                <div className="font-bold text-gray-800 mt-0.5" style={{ fontSize: `${Math.max(9.5, Number(pdfPreview.header_title_px) - 4.5)}px` }}>
                                    Dr. Md. Fazlul Karim
                                </div>
                                <div className="text-gray-600 mt-0.5" style={{ fontSize: `${pdfPreview.header_meta_px}px` }}>
                                    Sutrapur, Bogura | Phone: 01700000000
                                </div>
                            </div>

                            <div className="border-b border-dotted border-slate-400 pb-1 text-gray-800" style={{ fontSize: `${pdfPreview.patient_vitals_px}px` }}>
                                <strong>Patient:</strong> Sample Patient (28Y / Male) &nbsp;|&nbsp; <strong>BP:</strong> 120/80 mmHg
                            </div>

                            <div className="grid grid-cols-1 sm:grid-cols-12 gap-2.5">
                                <div className="sm:col-span-5 sm:border-r border-cyan-700 sm:pr-2 space-y-1">
                                    <div className="font-bold text-cyan-800 border-b border-gray-200" style={{ fontSize: `${pdfPreview.section_heading_px}px` }}>
                                        C/C &amp; Notes
                                    </div>
                                    <div className="text-gray-700 leading-snug" style={{ fontSize: `${pdfPreview.clinical_body_px}px` }}>
                                        Seasonal cough &amp; throat irritation &lt; cold air.
                                    </div>
                                    {practiceType !== 'general_practice' && (
                                        <>
                                            <div className="font-bold text-cyan-800 border-b border-gray-200 pt-1" style={{ fontSize: `${pdfPreview.section_heading_px}px` }}>
                                                Physical Generals
                                            </div>
                                            <div className="text-gray-700 leading-snug" style={{ fontSize: `${pdfPreview.clinical_body_px}px` }}>
                                                Thermal: Chilly · Thirst: Small sips
                                            </div>
                                        </>
                                    )}
                                </div>

                                <div className="sm:col-span-7 space-y-1.5">
                                    <div className="font-bold text-cyan-800 border-b border-slate-300 leading-none pb-0.5" style={{ fontSize: `${Number(pdfPreview.rx_medicine_px) + 6}px` }}>
                                        ℞
                                    </div>
                                    <div>
                                        <div className="font-bold text-gray-900 leading-snug" style={{ fontSize: `${pdfPreview.rx_medicine_px}px` }}>
                                            {practiceType === 'general_practice'
                                                ? '1. Tab. Napa (500mg)'
                                                : '1. Homoeo Drops #1'}
                                        </div>
                                        <div className="text-gray-800 leading-snug" style={{ fontSize: `${pdfPreview.rx_directions_px}px` }}>
                                            {practiceType === 'general_practice'
                                                ? '1 Tablet — সকাল + রাত (খাবার পরে) · 5 দিন'
                                                : '5 ফোটা — সকাল + রাত (খাবার আগে)'}
                                        </div>
                                        <div className="italic text-gray-600 leading-snug" style={{ fontSize: `${pdfPreview.rx_directions_px}px` }}>
                                            with half a cup of water (আধা কাপ পানির সাথে) — চলবে
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div className="border-t border-dotted border-slate-400 pt-1.5 flex items-end justify-between gap-2 text-gray-700" style={{ fontSize: `${pdfPreview.guidance_footer_px}px` }}>
                                <span>পরামর্শ: বিশুদ্ধ পানি পান করুন।</span>
                                <span className="font-bold border-t border-gray-400 pt-0.5">Doctor Signature</span>
                            </div>
                        </div>
                    )}

                    {activeDoc === 'invoice_a4' && (
                        <div className="bg-white rounded-lg border border-slate-300 p-3.5 shadow-2xs space-y-2 overflow-hidden text-gray-900">
                            <div className="flex items-start justify-between gap-2 border-b pb-2">
                                <div className="min-w-0">
                                    <div className="font-black uppercase leading-tight break-words" style={{ fontSize: `${invPreview.header_title_px}px` }}>
                                        {clinicName}
                                    </div>
                                    <div className="text-gray-600 mt-0.5" style={{ fontSize: `${invPreview.header_meta_px}px` }}>
                                        Sutrapur, Bogura · Phone: 01700000000
                                    </div>
                                </div>
                                <div className="text-right shrink-0" style={{ fontSize: `${invPreview.header_meta_px}px` }}>
                                    <div className="font-bold text-emerald-800">INV-2026-0001</div>
                                    <div className="text-gray-600">29/12/2026</div>
                                </div>
                            </div>

                            <div className="flex justify-between gap-2 border-b pb-1.5 text-gray-800" style={{ fontSize: `${invPreview.party_details_px}px` }}>
                                <span><strong>Patient:</strong> Sample Patient</span>
                                <span><strong>Cashier:</strong> Desk</span>
                            </div>

                            <div className="border-b-2 border-gray-900 pb-1.5 space-y-1 text-gray-900" style={{ fontSize: `${invPreview.items_table_px}px` }}>
                                <div className="flex justify-between font-bold border-b border-gray-300 pb-0.5">
                                    <span>1. Consultation Fee</span>
                                    <span className="font-mono">৳500.00</span>
                                </div>
                                <div className="flex justify-between">
                                    <span>2. Homoeo Medicine</span>
                                    <span className="font-mono font-bold">৳150.00</span>
                                </div>
                            </div>

                            <div className="flex justify-end" style={{ fontSize: `${invPreview.totals_summary_px}px` }}>
                                <div className="w-44 space-y-0.5 font-mono">
                                    <div className="flex justify-between text-gray-600">
                                        <span>Subtotal:</span>
                                        <span>৳650.00</span>
                                    </div>
                                    <div className="flex justify-between font-bold text-gray-950" style={{ fontSize: `${Number(invPreview.totals_summary_px) + 2}px` }}>
                                        <span>Payable:</span>
                                        <span>৳650.00</span>
                                    </div>
                                </div>
                            </div>

                            <div className="border-t pt-1.5 flex items-center justify-between text-gray-600" style={{ fontSize: `${invPreview.footer_px}px` }}>
                                <span className="font-bengali">Thank you for visiting!</span>
                                <span className="border-t border-gray-400 pt-0.5">Signature</span>
                            </div>
                        </div>
                    )}

                    {activeDoc === 'pos_80mm' && (
                        <div className="mx-auto max-w-[80mm] bg-white rounded-lg border border-slate-300 p-3 shadow-2xs space-y-1.5 overflow-hidden text-gray-950">
                            <div className="text-center border-b border-dashed border-gray-400 pb-1.5">
                                <div className="font-black uppercase leading-tight break-words" style={{ fontSize: `${posPreview.header_px}px` }}>
                                    {clinicName}
                                </div>
                                {clinicNameBn && (
                                    <div className="font-bengali font-semibold text-gray-800" style={{ fontSize: `${Math.max(9, Number(posPreview.header_px) - 3)}px` }}>
                                        {clinicNameBn}
                                    </div>
                                )}
                                <div className="font-extrabold uppercase mt-0.5" style={{ fontSize: `${Math.max(9.5, Number(posPreview.header_px) - 2)}px` }}>
                                    MONEY RECEIPT · রিসিট
                                </div>
                            </div>

                            <div className="space-y-0.5 border-b border-dashed border-gray-400 pb-1.5" style={{ fontSize: `${posPreview.metadata_px}px` }}>
                                <div className="flex justify-between"><span>Receipt #:</span><span className="font-mono font-bold">INV-0001</span></div>
                                <div className="flex justify-between"><span>Patient:</span><span className="font-bold">Sample Patient</span></div>
                            </div>

                            <div className="space-y-0.5 border-b border-dashed border-gray-400 pb-1.5" style={{ fontSize: `${posPreview.items_px}px` }}>
                                <div className="font-semibold">1. Doctor Consultation Fee</div>
                                <div className="flex justify-between font-mono text-gray-700" style={{ fontSize: `${Math.max(8.5, Number(posPreview.items_px) - 1)}px` }}>
                                    <span>1 × ৳500.00</span>
                                    <span className="font-bold text-black">৳500.00</span>
                                </div>
                            </div>

                            <div className="space-y-0.5 border-b border-dashed border-gray-400 pb-1.5 font-mono" style={{ fontSize: `${posPreview.totals_px}px` }}>
                                <div className="flex justify-between"><span>Subtotal:</span><span>৳500.00</span></div>
                                <div className="flex justify-between font-black" style={{ fontSize: `${Number(posPreview.totals_px) + 1}px` }}>
                                    <span>TOTAL:</span><span>৳500.00</span>
                                </div>
                            </div>

                            <div className="text-center text-gray-700 pt-0.5" style={{ fontSize: `${posPreview.footer_px}px` }}>
                                <div className="font-bold font-bengali">Get well soon!</div>
                                <div style={{ fontSize: `${Math.max(8, Number(posPreview.footer_px) - 0.5)}px` }}>Preserve this receipt for follow-up.</div>
                            </div>
                        </div>
                    )}

                    {canViewPrescriptionOptions && activeDoc === 'prescription_pdf' && (
                        <div className="rounded-lg border border-teal-200 bg-teal-50/70 px-3 py-2 flex items-center justify-between gap-2 text-[11px] text-teal-950">
                            <span>Looking for timing/dilution text or Chamber Coding rules?</span>
                            <Link
                                href={route('admin.prescription_options.edit')}
                                className="font-bold text-teal-800 hover:underline shrink-0"
                            >
                                Prescription Options →
                            </Link>
                        </div>
                    )}
                </div>
            </div>
        </div>
    );
}
