import {
    computeDiscountValue,
    formatBillingDate,
    formatPaymentMethodLabel,
    resolveCashierName,
} from '@/Utils/billingFormatters';
import usePermission from '@/Components/usePermission';
import { normalizePrintFontSizes } from '@/Utils/printFontSizes';
import { Head, Link } from '@inertiajs/react';
import { useState } from 'react';

export default function Print({
    invoice,
    clinic = {},
    printFonts = null,
    cashierName: serverCashierName = null,
    mode: initialMode = 'standard',
}) {
    const can = usePermission();
    const canCustomizeFonts = can('clinic_settings.update');
    const [mode, setMode] = useState(initialMode);

    const fontConfig = normalizePrintFontSizes(printFonts ?? clinic?.print_fonts);
    const a4 = fontConfig.invoice_a4;
    const pos = fontConfig.pos_80mm;

    const a4HeaderBnSize = Math.max(10, Number(a4.header_title_px) - 5);
    const a4PartyHeadingSize = Math.max(11, Number(a4.party_details_px) + 2);
    const a4PartyTagSize = Math.max(9, Number(a4.party_details_px) - 2);
    const a4ItemSubSize = Math.max(8.5, Number(a4.items_table_px) - 2);
    const a4TotalPayableSize = Number(a4.totals_summary_px) + 2;
    const a4PaymentListSize = Math.max(9, Number(a4.totals_summary_px) - 1);
    const a4FooterSubSize = Math.max(8.5, Number(a4.footer_px) - 2);

    const posHeaderBnSize = Math.max(9, Number(pos.header_px) - 3);
    const posHeaderMetaSize = Math.max(8.5, Number(pos.header_px) - 4);
    const posBadgeSize = Math.max(9.5, Number(pos.header_px) - 2);
    const posItemSubSize = Math.max(8.5, Number(pos.items_px) - 1);
    const posItemTagSize = Math.max(8, Number(pos.items_px) - 2);
    const posTotalHighlightSize = Number(pos.totals_px) + 1;
    const posTotalStatusSize = Math.max(9, Number(pos.totals_px) - 1);
    const posFooterSubSize = Math.max(8.5, Number(pos.footer_px) - 0.5);
    const posFooterCreditSize = Math.max(8, Number(pos.footer_px) - 1.5);

    const consultationItem = invoice.items?.find((i) => i.item_type === 'consultation');
    const consultationDoctor = consultationItem?.notes?.startsWith('Doctor:')
        ? consultationItem.notes.replace('Doctor: ', '').trim()
        : (consultationItem?.item_name?.includes('(') ? consultationItem.item_name.match(/\((.*?)\)/)?.[1] : null);
    const doctorDisplayName = invoice.visit?.doctor?.name || consultationDoctor || 'Clinic Desk';
    const cashierDisplayName = resolveCashierName(invoice, serverCashierName);

    const formattedInvoiceDate = formatBillingDate(invoice.invoice_date);
    const patientIdentifier = invoice.patient?.patient_code || invoice.patient?.patient_identifier || invoice.patient?.id || '—';
    const clinicAddress = clinic.address || clinic.address_bn || '';
    const clinicFooterNote = clinic.footer_note || (mode === 'thermal_pos' ? 'Get well soon!' : 'Thank you for choosing us for your healthcare.');

    const discountValue = computeDiscountValue(invoice);
    const taxAmount = Number(invoice.tax_amount || 0);
    const paidAmount = Number(invoice.paid_amount || 0);
    const dueAmount = Number(invoice.due_amount || 0);
    const statusLabel = String(invoice.status || 'unpaid').replaceAll('_', ' ');

    return (
        <div className="min-h-screen bg-slate-100 py-4 sm:py-6 px-3 sm:px-4 text-gray-900 print:bg-white print:p-0 print:m-0 print:text-black">
            <Head title={`Print Invoice #${invoice.invoice_number}`} />

            <style>{`
                @media print {
                    @page {
                        size: ${mode === 'thermal_pos' ? '80mm auto' : 'A4 portrait'};
                        margin: ${mode === 'thermal_pos' ? '2mm 3mm' : '12mm'};
                    }
                    html, body {
                        margin: 0 !important;
                        padding: 0 !important;
                        background: #fff !important;
                    }
                }
            `}</style>

            {/* Floating Top Action Toolbar (Hidden cleanly in print) */}
            <div className="no-print print:hidden mx-auto mb-5 flex max-w-4xl flex-wrap items-center justify-between gap-2.5 rounded-xl border border-gray-200 bg-white p-3 sm:p-4 shadow-sm">
                <div className="flex flex-wrap items-center gap-2 sm:gap-3">
                    <Link
                        href={route('admin.invoices.show', invoice.id)}
                        className="min-h-[44px] sm:min-h-[34px] inline-flex items-center rounded-lg border border-gray-300 bg-white px-3 py-1.5 text-xs font-semibold text-gray-700 hover:bg-gray-50 transition"
                    >
                        ← Back to Invoice
                    </Link>
                    <span className="text-xs font-mono font-bold text-gray-700 bg-gray-100 px-2.5 py-1 rounded">
                        {invoice.invoice_number}
                    </span>
                </div>

                <div className="flex flex-wrap items-center gap-2 w-full sm:w-auto justify-between sm:justify-end">
                    <div className="inline-flex rounded-lg border border-gray-200 bg-gray-50 p-0.5">
                        <button
                            type="button"
                            onClick={() => setMode('standard')}
                            className={`min-h-[40px] sm:min-h-[32px] rounded-md px-3 py-1 text-xs font-semibold transition cursor-pointer ${
                                mode === 'standard' ? 'bg-white shadow-2xs text-gray-900' : 'text-gray-600 hover:text-gray-900'
                            }`}
                        >
                            Standard A4/A5
                        </button>
                        <button
                            type="button"
                            onClick={() => setMode('thermal_pos')}
                            className={`min-h-[40px] sm:min-h-[32px] rounded-md px-3 py-1 text-xs font-semibold transition cursor-pointer ${
                                mode === 'thermal_pos' ? 'bg-white shadow-2xs text-emerald-800' : 'text-gray-600 hover:text-gray-900'
                            }`}
                        >
                            Thermal 80mm
                        </button>
                    </div>

                    {canCustomizeFonts && (
                        <Link
                            href={route('admin.settings.edit', { section: 'print_fonts' })}
                            className="min-h-[44px] sm:min-h-[34px] inline-flex items-center gap-1 rounded-lg border border-indigo-200 bg-indigo-50 px-3 py-1.5 text-xs font-semibold text-indigo-800 hover:bg-indigo-100 transition"
                        >
                            <span>🖋️</span> Customize Fonts
                        </Link>
                    )}

                    <button
                        type="button"
                        onClick={() => window.print()}
                        className="min-h-[44px] sm:min-h-[34px] inline-flex items-center gap-1.5 rounded-lg bg-emerald-700 px-4 py-1.5 text-xs font-bold text-white shadow-xs hover:bg-emerald-800 transition cursor-pointer"
                    >
                        <span>🖨️</span> Print Receipt
                    </button>
                </div>
            </div>

            {/* Document Content */}
            {mode === 'standard' ? (
                /* Standard A4 / A5 Medical Invoice Layout */
                <div className="mx-auto max-w-3xl rounded-xl border border-gray-300 bg-white p-4 sm:p-8 shadow-sm print:max-w-none print:border-none print:p-0 print:shadow-none">
                    {/* Header */}
                    <div className="flex flex-col sm:flex-row sm:items-start justify-between gap-4 border-b pb-5">
                        <div className="flex items-center gap-3 sm:gap-4 min-w-0">
                            {clinic.logo_url && (
                                <img src={clinic.logo_url} alt="Clinic Logo" className="h-12 sm:h-14 w-auto object-contain shrink-0" />
                            )}
                            <div className="min-w-0">
                                <h1 className="font-black text-gray-950 uppercase tracking-tight break-words" style={{ fontSize: `${a4.header_title_px}px` }}>{clinic.name}</h1>
                                {clinic.name_bn && (
                                    <p className="font-bengali font-semibold text-gray-700 break-words" style={{ fontSize: `${a4HeaderBnSize}px` }}>{clinic.name_bn}</p>
                                )}
                                {clinicAddress && <p className="text-gray-600 mt-1 break-words" style={{ fontSize: `${a4.header_meta_px}px` }}>{clinicAddress}</p>}
                                {clinic.phone && <p className="text-gray-600" style={{ fontSize: `${a4.header_meta_px}px` }}>Phone: {clinic.phone}</p>}
                            </div>
                        </div>

                        <div className="sm:text-right shrink-0" style={{ fontSize: `${a4.header_meta_px}px` }}>
                            <span className="inline-block rounded-md bg-emerald-50 border border-emerald-200 px-3 py-1 font-extrabold uppercase text-emerald-800 tracking-wider">
                                Invoice &amp; Receipt
                            </span>
                            <p className="mt-2 font-mono font-bold text-gray-900" style={{ fontSize: `${Math.max(11, Number(a4.header_meta_px) + 1)}px` }}>{invoice.invoice_number}</p>
                            <p className="text-gray-600">Date: {formattedInvoiceDate}</p>
                            <p className="font-semibold text-emerald-700 capitalize">Status: {statusLabel}</p>
                        </div>
                    </div>

                    {/* Patient & Doctor Sub-Header */}
                    <div className="grid grid-cols-1 sm:grid-cols-2 gap-3 sm:gap-4 py-4 border-b text-gray-700" style={{ fontSize: `${a4.party_details_px}px` }}>
                        <div className="min-w-0">
                            <span className="font-bold uppercase text-gray-500 block mb-0.5" style={{ fontSize: `${a4PartyTagSize}px` }}>Patient Details</span>
                            <p className="font-bold text-gray-900 break-words" style={{ fontSize: `${a4PartyHeadingSize}px` }}>{invoice.patient?.name || 'Walk-in Patient'}</p>
                            <p>
                                Patient ID: <span className="font-mono font-semibold">{patientIdentifier}</span>
                                {invoice.patient?.old_or_other_id && (
                                    <span className="text-gray-500 ml-1.5">(Old: {invoice.patient.old_or_other_id})</span>
                                )}
                            </p>
                            <p>Phone: {invoice.patient?.phone || 'N/A'}</p>
                        </div>
                        <div className="sm:text-right min-w-0">
                            <span className="font-bold uppercase text-gray-500 block mb-0.5" style={{ fontSize: `${a4PartyTagSize}px` }}>Clinical Reference</span>
                            <p className="font-bold text-gray-900 break-words" style={{ fontSize: `${a4PartyHeadingSize}px` }}>
                                Doctor: {doctorDisplayName}
                            </p>
                            {invoice.visit_id && <p>Visit ID: #{invoice.visit_id}</p>}
                            <p>Cashier: {cashierDisplayName}</p>
                        </div>
                    </div>

                    {/* Items Table */}
                    <div className="py-4 overflow-x-auto">
                        <table className="w-full min-w-[460px] text-left border-collapse" style={{ fontSize: `${a4.items_table_px}px` }}>
                            <thead>
                                <tr className="border-b-2 border-gray-900 text-gray-900 font-bold uppercase">
                                    <th className="py-2 w-8">#</th>
                                    <th className="py-2">Item / Service Description</th>
                                    <th className="py-2 w-24 text-center">Category</th>
                                    <th className="py-2 w-14 text-right">Qty</th>
                                    <th className="py-2 w-24 text-right whitespace-nowrap">Rate (৳)</th>
                                    <th className="py-2 w-24 text-right whitespace-nowrap">Total (৳)</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-gray-200">
                                {invoice.items?.map((item, idx) => (
                                    <tr key={item.id || idx}>
                                        <td className="py-2 text-gray-500 font-mono">{idx + 1}</td>
                                        <td className="py-2 font-semibold text-gray-900">
                                            <div>{item.item_name}</div>
                                            {item.medicine_batch?.batch_number && (
                                                <div className="font-normal text-gray-500 font-mono" style={{ fontSize: `${a4ItemSubSize}px` }}>
                                                    Batch: {item.medicine_batch.batch_number}
                                                </div>
                                            )}
                                            {item.notes && !item.notes.startsWith('Doctor:') && (
                                                <div className="font-normal text-gray-500" style={{ fontSize: `${a4ItemSubSize}px` }}>{item.notes}</div>
                                            )}
                                        </td>
                                        <td className="py-2 text-center font-semibold text-gray-600 uppercase whitespace-nowrap" style={{ fontSize: `${a4ItemSubSize}px` }}>
                                            {item.item_type}
                                        </td>
                                        <td className="py-2 text-right font-mono">{Number(item.quantity)}</td>
                                        <td className="py-2 text-right font-mono whitespace-nowrap">৳{Number(item.unit_price).toFixed(2)}</td>
                                        <td className="py-2 text-right font-bold text-gray-900 font-mono whitespace-nowrap">৳{Number(item.total_price).toFixed(2)}</td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>

                    {/* Total & Summary Block */}
                    <div className="flex flex-col sm:flex-row sm:items-start justify-between gap-4 border-t-2 border-gray-900 pt-4">
                        <div className="w-full sm:max-w-sm space-y-2.5 min-w-0">
                            {invoice.notes && (
                                <p className="italic text-gray-600 break-words" style={{ fontSize: `${a4.footer_px}px` }}>Note: {invoice.notes}</p>
                            )}
                            {invoice.payments?.length > 0 && (
                                <div className="rounded-lg bg-gray-50 p-2.5 border space-y-1" style={{ fontSize: `${a4PaymentListSize}px` }}>
                                    <span className="font-bold text-gray-700 block">Payment Received:</span>
                                    {invoice.payments.map((p) => (
                                        <div key={p.id} className="flex items-center justify-between gap-3 text-gray-700">
                                            <span>
                                                {formatPaymentMethodLabel(p.payment_method)} ({formatBillingDate(p.payment_date)})
                                            </span>
                                            <span className="font-bold font-mono shrink-0">৳{Number(p.amount).toFixed(2)}</span>
                                        </div>
                                    ))}
                                </div>
                            )}
                            {dueAmount > 0 && clinic.bkash_number && (
                                <div className="rounded-lg bg-pink-50 border border-pink-200 px-3 py-2 text-pink-900" style={{ fontSize: `${a4.footer_px}px` }}>
                                    <span className="font-bold">bKash Send Money / Payment:</span>{' '}
                                    <span className="font-mono font-bold">{clinic.bkash_number}</span>
                                </div>
                            )}
                        </div>

                        <div className="w-full sm:w-72 space-y-1.5 font-mono shrink-0" style={{ fontSize: `${a4.totals_summary_px}px` }}>
                            <div className="flex justify-between gap-3 text-gray-600">
                                <span>Subtotal:</span>
                                <span>৳{Number(invoice.subtotal).toFixed(2)}</span>
                            </div>
                            {discountValue > 0 && (
                                <div className="flex justify-between gap-3 text-rose-700">
                                    <span>
                                        Discount{invoice.discount_type === 'percentage' ? ` (${Number(invoice.discount_amount)}%)` : ''}:
                                    </span>
                                    <span>-৳{discountValue.toFixed(2)}</span>
                                </div>
                            )}
                            {taxAmount > 0 && (
                                <div className="flex justify-between gap-3 text-gray-700">
                                    <span>Tax / VAT:</span>
                                    <span>+৳{taxAmount.toFixed(2)}</span>
                                </div>
                            )}
                            <div className="border-t pt-1.5 flex justify-between gap-3 font-bold text-gray-950" style={{ fontSize: `${a4TotalPayableSize}px` }}>
                                <span>Total Payable:</span>
                                <span>৳{Number(invoice.total_amount).toFixed(2)}</span>
                            </div>
                            <div className="flex justify-between gap-3 font-semibold text-emerald-800">
                                <span>Paid Amount:</span>
                                <span>৳{paidAmount.toFixed(2)}</span>
                            </div>
                            <div className="border-t pt-1.5 flex justify-between gap-3 font-extrabold" style={{ fontSize: `${a4TotalPayableSize}px` }}>
                                <span className={dueAmount > 0 ? 'text-rose-700' : 'text-gray-900'}>Due Balance:</span>
                                <span className={dueAmount > 0 ? 'text-rose-700' : 'text-gray-900'}>৳{dueAmount.toFixed(2)}</span>
                            </div>
                        </div>
                    </div>

                    {/* Footer / Signatures */}
                    <div className="mt-10 pt-5 border-t flex flex-col sm:flex-row sm:items-end justify-between gap-6 text-gray-500" style={{ fontSize: `${a4.footer_px}px` }}>
                        <div>
                            <p className="font-semibold text-gray-700 font-bengali">{clinicFooterNote}</p>
                            <p className="text-gray-500 mt-1" style={{ fontSize: `${a4FooterSubSize}px` }}>
                                Generated electronically &middot; {clinic.name}
                            </p>
                        </div>
                        <div className="text-center w-44 sm:ml-auto">
                            <div className="border-b border-gray-400 pb-1 mb-1 font-semibold text-gray-800">
                                Authorized Signature
                            </div>
                            <span className="text-gray-500" style={{ fontSize: `${a4FooterSubSize}px` }}>{cashierDisplayName}</span>
                        </div>
                    </div>
                </div>
            ) : (
                /* Thermal 80mm POS Slip Receipt Layout */
                <div className="mx-auto w-full max-w-[80mm] bg-white p-4 font-sans leading-snug text-gray-950 shadow-sm print:m-0 print:w-[80mm] print:max-w-[80mm] print:p-0 print:shadow-none">
                    <div className="text-center space-y-1 pb-2 border-b border-dashed border-gray-500">
                        {clinic.logo_url && (
                            <img src={clinic.logo_url} alt="Clinic Logo" className="h-10 w-auto mx-auto object-contain mb-1" />
                        )}
                        <h2 className="font-black uppercase tracking-tight text-black break-words" style={{ fontSize: `${pos.header_px}px` }}>{clinic.name}</h2>
                        {clinic.name_bn && (
                            <p className="font-bengali font-semibold text-gray-800 break-words" style={{ fontSize: `${posHeaderBnSize}px` }}>{clinic.name_bn}</p>
                        )}
                        {clinicAddress && <p className="text-gray-700 leading-tight break-words" style={{ fontSize: `${posHeaderMetaSize}px` }}>{clinicAddress}</p>}
                        {clinic.phone && <p className="text-gray-700 font-mono" style={{ fontSize: `${posHeaderMetaSize}px` }}>Tel: {clinic.phone}</p>}
                    </div>

                    <div className="py-1.5 text-center border-b border-dashed border-gray-500">
                        <p className="font-extrabold uppercase tracking-wider text-black" style={{ fontSize: `${posBadgeSize}px` }}>
                            MONEY RECEIPT &middot; রিসিট
                        </p>
                    </div>

                    {/* Receipt Metadata */}
                    <div className="py-2 space-y-1 border-b border-dashed border-gray-500" style={{ fontSize: `${pos.metadata_px}px` }}>
                        <div className="flex justify-between gap-2">
                            <span className="text-gray-600 shrink-0">Receipt #:</span>
                            <span className="font-mono font-bold text-right text-black">{invoice.invoice_number}</span>
                        </div>
                        <div className="flex justify-between gap-2">
                            <span className="text-gray-600 shrink-0">Date:</span>
                            <span className="font-mono text-right">{formattedInvoiceDate}</span>
                        </div>
                        <div className="flex justify-between gap-2">
                            <span className="text-gray-600 shrink-0">Patient:</span>
                            <span className="font-bold text-right break-words text-black">{invoice.patient?.name || 'Walk-in'}</span>
                        </div>
                        <div className="flex justify-between gap-2">
                            <span className="text-gray-600 shrink-0">Patient ID:</span>
                            <span className="font-mono text-right">{patientIdentifier}</span>
                        </div>
                        {invoice.patient?.phone && (
                            <div className="flex justify-between gap-2">
                                <span className="text-gray-600 shrink-0">Mobile:</span>
                                <span className="font-mono text-right">{invoice.patient.phone}</span>
                            </div>
                        )}
                        {doctorDisplayName && doctorDisplayName !== 'Clinic Desk' && (
                            <div className="flex justify-between gap-2">
                                <span className="text-gray-600 shrink-0">Doctor:</span>
                                <span className="font-semibold text-right break-words">{doctorDisplayName}</span>
                            </div>
                        )}
                        {invoice.visit_id && (
                            <div className="flex justify-between gap-2">
                                <span className="text-gray-600 shrink-0">Visit ID:</span>
                                <span className="font-mono text-right">#{invoice.visit_id}</span>
                            </div>
                        )}
                        <div className="flex justify-between gap-2">
                            <span className="text-gray-600 shrink-0">Cashier:</span>
                            <span className="text-right">{cashierDisplayName}</span>
                        </div>
                    </div>

                    {/* Items Table */}
                    <div className="py-2 space-y-1.5 border-b border-dashed border-gray-500">
                        <div className="flex justify-between font-bold uppercase text-gray-800 pb-1 border-b border-gray-300" style={{ fontSize: `${posItemSubSize}px` }}>
                            <span>Item Description</span>
                            <span>Total</span>
                        </div>
                        {invoice.items?.map((item, idx) => (
                            <div key={item.id || idx} className="space-y-0.5 pt-0.5">
                                <div className="font-semibold font-bengali text-black break-words" style={{ fontSize: `${pos.items_px}px` }}>
                                    {idx + 1}. {item.item_name}
                                    {item.item_type && (
                                        <span className="ml-1 font-sans uppercase text-gray-500" style={{ fontSize: `${posItemTagSize}px` }}>[{item.item_type}]</span>
                                    )}
                                </div>
                                {item.medicine_batch?.batch_number && (
                                    <div className="font-mono text-gray-600 pl-3" style={{ fontSize: `${posItemSubSize}px` }}>
                                        Batch: {item.medicine_batch.batch_number}
                                    </div>
                                )}
                                <div className="flex justify-between gap-2 font-mono text-gray-700 pl-3" style={{ fontSize: `${posItemSubSize}px` }}>
                                    <span>{Number(item.quantity)} &times; ৳{Number(item.unit_price).toFixed(2)}</span>
                                    <span className="font-bold text-black">৳{Number(item.total_price).toFixed(2)}</span>
                                </div>
                            </div>
                        ))}
                    </div>

                    {/* Financials */}
                    <div className="py-2 space-y-1 font-mono border-b border-dashed border-gray-500" style={{ fontSize: `${pos.totals_px}px` }}>
                        <div className="flex justify-between gap-2 font-semibold">
                            <span>Subtotal:</span>
                            <span>৳{Number(invoice.subtotal).toFixed(2)}</span>
                        </div>
                        {discountValue > 0 && (
                            <div className="flex justify-between gap-2 font-semibold text-gray-800">
                                <span>
                                    Discount{invoice.discount_type === 'percentage' ? ` (${Number(invoice.discount_amount)}%)` : ''}:
                                </span>
                                <span>-৳{discountValue.toFixed(2)}</span>
                            </div>
                        )}
                        {taxAmount > 0 && (
                            <div className="flex justify-between gap-2 font-semibold">
                                <span>Tax / VAT:</span>
                                <span>+৳{taxAmount.toFixed(2)}</span>
                            </div>
                        )}
                        <div className="flex justify-between gap-2 font-black border-t border-b border-black py-1 text-black" style={{ fontSize: `${posTotalHighlightSize}px` }}>
                            <span>TOTAL:</span>
                            <span>৳{Number(invoice.total_amount).toFixed(2)}</span>
                        </div>

                        {invoice.payments?.length > 0 ? (
                            invoice.payments.map((p, pIdx) => (
                                <div key={p.id || pIdx} className="flex justify-between gap-2 font-semibold" style={{ fontSize: `${posTotalStatusSize}px` }}>
                                    <span>Paid ({formatPaymentMethodLabel(p.payment_method)}):</span>
                                    <span>৳{Number(p.amount).toFixed(2)}</span>
                                </div>
                            ))
                        ) : (
                            <div className="flex justify-between gap-2 font-semibold" style={{ fontSize: `${posTotalStatusSize}px` }}>
                                <span>Paid Amount:</span>
                                <span>৳{paidAmount.toFixed(2)}</span>
                            </div>
                        )}

                        <div className="flex justify-between gap-2 font-bold pt-0.5 border-t border-gray-300" style={{ fontSize: `${posTotalHighlightSize}px` }}>
                            <span>Due Balance:</span>
                            <span>৳{dueAmount.toFixed(2)}</span>
                        </div>
                        <div className="flex justify-between gap-2 font-sans font-bold uppercase text-gray-700 pt-0.5" style={{ fontSize: `${posTotalStatusSize}px` }}>
                            <span>Status:</span>
                            <span>{statusLabel}</span>
                        </div>
                    </div>

                    {(invoice.notes || (dueAmount > 0 && clinic.bkash_number)) && (
                        <div className="py-2 space-y-1 border-b border-dashed border-gray-500" style={{ fontSize: `${pos.footer_px}px` }}>
                            {invoice.notes && (
                                <p className="italic text-gray-700 break-words">Note: {invoice.notes}</p>
                            )}
                            {dueAmount > 0 && clinic.bkash_number && (
                                <p className="font-semibold text-gray-900">
                                    bKash Payment: <span className="font-mono">{clinic.bkash_number}</span>
                                </p>
                            )}
                        </div>
                    )}

                    {/* Footer */}
                    <div className="mt-3 text-center space-y-1" style={{ fontSize: `${pos.footer_px}px` }}>
                        <p className="font-bold font-bengali text-gray-900">{clinicFooterNote}</p>
                        <p className="text-gray-600" style={{ fontSize: `${posFooterSubSize}px` }}>Please preserve this receipt for follow-up.</p>
                        <p className="text-gray-500 pt-1" style={{ fontSize: `${posFooterCreditSize}px` }}>{clinic.name}</p>
                    </div>
                </div>
            )}
        </div>
    );
}
