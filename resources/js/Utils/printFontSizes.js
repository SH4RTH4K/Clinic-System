export const PRINT_FONT_BOUNDS = {
    prescription_pdf: {
        header_title_px: { min: 12, max: 26, step: 1, default: 17 },
        header_meta_px: { min: 8, max: 16, step: 0.5, default: 10 },
        patient_vitals_px: { min: 8, max: 16, step: 0.5, default: 10.5 },
        section_heading_px: { min: 9, max: 18, step: 0.5, default: 11.5 },
        clinical_body_px: { min: 8, max: 16, step: 0.5, default: 10.5 },
        rx_medicine_px: { min: 10, max: 20, step: 0.5, default: 12 },
        rx_directions_px: { min: 8, max: 17, step: 0.5, default: 10.5 },
        guidance_footer_px: { min: 8, max: 15, step: 0.5, default: 10 },
    },
    invoice_a4: {
        header_title_px: { min: 14, max: 30, step: 1, default: 20 },
        header_meta_px: { min: 9, max: 18, step: 0.5, default: 12 },
        party_details_px: { min: 9, max: 18, step: 0.5, default: 12 },
        items_table_px: { min: 9, max: 18, step: 0.5, default: 12 },
        totals_summary_px: { min: 10, max: 20, step: 0.5, default: 12 },
        footer_px: { min: 8, max: 16, step: 0.5, default: 12 },
    },
    pos_80mm: {
        header_px: { min: 11, max: 20, step: 0.5, default: 14 },
        metadata_px: { min: 8, max: 15, step: 0.5, default: 10.5 },
        items_px: { min: 8, max: 16, step: 0.5, default: 11 },
        totals_px: { min: 9, max: 17, step: 0.5, default: 11 },
        footer_px: { min: 8, max: 14, step: 0.5, default: 10 },
    },
};

export const PRINT_FONT_DEFAULTS = Object.fromEntries(
    Object.entries(PRINT_FONT_BOUNDS).map(([group, fields]) => [
        group,
        Object.fromEntries(Object.entries(fields).map(([key, spec]) => [key, spec.default])),
    ]),
);

export const PRINT_FONT_PRESETS = {
    prescription_pdf: {
        compact: {
            header_title_px: 15,
            header_meta_px: 9,
            patient_vitals_px: 9.5,
            section_heading_px: 10.5,
            clinical_body_px: 9.5,
            rx_medicine_px: 11,
            rx_directions_px: 9.5,
            guidance_footer_px: 9,
        },
        standard: { ...PRINT_FONT_DEFAULTS.prescription_pdf },
        large: {
            header_title_px: 20,
            header_meta_px: 11.5,
            patient_vitals_px: 12,
            section_heading_px: 13,
            clinical_body_px: 12,
            rx_medicine_px: 14,
            rx_directions_px: 12.5,
            guidance_footer_px: 11.5,
        },
    },
    invoice_a4: {
        compact: {
            header_title_px: 17,
            header_meta_px: 10.5,
            party_details_px: 10.5,
            items_table_px: 10.5,
            totals_summary_px: 11,
            footer_px: 10.5,
        },
        standard: { ...PRINT_FONT_DEFAULTS.invoice_a4 },
        large: {
            header_title_px: 24,
            header_meta_px: 13.5,
            party_details_px: 14,
            items_table_px: 14,
            totals_summary_px: 15,
            footer_px: 13.5,
        },
    },
    pos_80mm: {
        compact: {
            header_px: 13,
            metadata_px: 9.5,
            items_px: 10,
            totals_px: 10.5,
            footer_px: 9,
        },
        standard: { ...PRINT_FONT_DEFAULTS.pos_80mm },
        large: {
            header_px: 16,
            metadata_px: 12,
            items_px: 12.5,
            totals_px: 13,
            footer_px: 11.5,
        },
    },
};

export const PRINT_FONT_SECTION_META = {
    prescription_pdf: [
        {
            key: 'header_title_px',
            labelEn: 'Clinic Header & Doctor Name',
            labelBn: 'ক্লিনিক ও ডাক্তারের নাম',
            desc: 'Clinic H1 title & prescribing physician H3 name on official header.',
        },
        {
            key: 'header_meta_px',
            labelEn: 'Header Contact, Credentials & Banner',
            labelBn: 'ঠিকানা, ডিগ্রি ও ব্যানার',
            desc: 'Degrees, specialty, address, phone, and status strip.',
        },
        {
            key: 'patient_vitals_px',
            labelEn: 'Patient Info & Vitals Bar',
            labelBn: 'রোগীর তথ্য ও ভাইটালস',
            desc: 'Patient ID, Name, Age, Phone, Date, and BP/Pulse/Temp bar.',
        },
        {
            key: 'section_heading_px',
            labelEn: 'Clinical Section Headings',
            labelBn: 'বিভাগীয় শিরোনাম',
            desc: 'Headings for C/C, Diagnosis, Physical Generals, Symptoms, Advice.',
        },
        {
            key: 'clinical_body_px',
            labelEn: 'Left Clinical Notes & Lists',
            labelBn: 'লক্ষণ, ডায়াগনোসিস ও পরীক্ষা',
            desc: 'Complaints, provisional/final diagnosis, modalities, labs.',
        },
        {
            key: 'rx_medicine_px',
            labelEn: 'Rx Remedy / Medicine Titles',
            labelBn: '℞ ঔষধের নাম ও পটেন্সি',
            desc: 'Remedy or pharmaceutical brand name & Rx symbol size.',
        },
        {
            key: 'rx_directions_px',
            labelEn: 'Rx Dosage, Timing & Dilution',
            labelBn: 'সেবনবিধি, মাত্রা ও মেয়াদ',
            desc: 'Dose quantity, Morning/Night, meal timing, dilution note, duration.',
        },
        {
            key: 'guidance_footer_px',
            labelEn: 'Advice, Restrictions & Signature',
            labelBn: 'পরামর্শ, নিষেধ ও স্বাক্ষর',
            desc: 'Guidance bullets, follow-up date, authorization & signature.',
        },
    ],
    invoice_a4: [
        {
            key: 'header_title_px',
            labelEn: 'Clinic Name & Header Title',
            labelBn: 'ক্লিনিকের নাম',
            desc: 'Main invoice clinic title and bilingual clinic name.',
        },
        {
            key: 'header_meta_px',
            labelEn: 'Address, Phone & Invoice Badge',
            labelBn: 'ঠিকানা ও ইনভয়েস নম্বর',
            desc: 'Clinic address, telephone, invoice number, date & status badge.',
        },
        {
            key: 'party_details_px',
            labelEn: 'Patient, Doctor & Cashier Details',
            labelBn: 'রোগী ও ডাক্তারের বিবরণ',
            desc: 'Patient Name, ID, Phone, Referring Doctor & Cashier.',
        },
        {
            key: 'items_table_px',
            labelEn: 'Invoice Line Items Table',
            labelBn: 'সেবা ও ঔষধের তালিকা',
            desc: 'Table column headers, item names, batch info, Qty, Rate & Total.',
        },
        {
            key: 'totals_summary_px',
            labelEn: 'Totals, Payments & Due Summary',
            labelBn: 'মোট, জমা ও বকেয়া',
            desc: 'Subtotal, Discount, Tax, Payable Total, Paid & Due Balance.',
        },
        {
            key: 'footer_px',
            labelEn: 'Footer Note, bKash & Signature',
            labelBn: 'ফুটার বার্তা ও স্বাক্ষর',
            desc: 'Closing greeting, bKash payment notice & signature line.',
        },
    ],
    pos_80mm: [
        {
            key: 'header_px',
            labelEn: 'POS Clinic Header',
            labelBn: 'পিওএস ক্লিনিক শিরোনাম',
            desc: 'Thermal slip clinic title, Bangla name & receipt heading.',
        },
        {
            key: 'metadata_px',
            labelEn: 'Receipt Meta & Patient Info',
            labelBn: 'রিসিট নম্বর ও রোগীর তথ্য',
            desc: 'Receipt #, Date, Patient Name, Mobile, Doctor & Cashier rows.',
        },
        {
            key: 'items_px',
            labelEn: 'POS Item Lines',
            labelBn: 'আইটেম ও মূল্য তালিকা',
            desc: 'Item names, batch code, qty × rate and line totals.',
        },
        {
            key: 'totals_px',
            labelEn: 'POS Totals, Paid & Due',
            labelBn: 'মোট, পরিশোধ ও বকেয়া',
            desc: 'Subtotal, Discount, bold TOTAL, Paid & Due Balance rows.',
        },
        {
            key: 'footer_px',
            labelEn: 'POS Footer & Reminder',
            labelBn: 'রিসিট ফুটার বার্তা',
            desc: 'Thank-you note, follow-up reminder & bottom credit.',
        },
    ],
};

export function clampFontSize(value, spec) {
    const parsed = Number(value);
    const fallback = Number(spec?.default ?? 12);
    if (!Number.isFinite(parsed)) {
        return fallback;
    }
    const clamped = Math.max(spec.min, Math.min(spec.max, parsed));
    const step = Number(spec.step || 1);
    const snapped = step > 0 && step < 1
        ? Math.round(clamped / step) * step
        : Math.round(clamped);
    return Math.round(snapped * 10) / 10;
}

export function normalizePrintFontSizes(raw, effectiveBounds = PRINT_FONT_BOUNDS) {
    const source = raw && typeof raw === 'object' ? raw : {};
    const normalized = {};

    Object.entries(effectiveBounds).forEach(([group, fields]) => {
        const groupSource = source[group] && typeof source[group] === 'object' ? source[group] : {};
        normalized[group] = {};
        Object.entries(fields).forEach(([key, spec]) => {
            normalized[group][key] = clampFontSize(
                groupSource[key] !== undefined && groupSource[key] !== null && groupSource[key] !== ''
                    ? groupSource[key]
                    : spec.default,
                spec,
            );
        });
    });

    return normalized;
}
