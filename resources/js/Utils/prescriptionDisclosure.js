export const HOMEO_PRINT_MODES = [
    {
        key: 'per_item_mention',
        label: 'Per-Item (Disclose by Default)',
        labelBn: 'প্রতি ঔষধে নিয়ন্ত্রণ (ডিফল্ট নাম দেখাবে)',
        description: 'Shows remedy names by default, with per-item Chamber Code toggle and print-time override.',
    },
    {
        key: 'per_item_secret',
        label: 'Per-Item (Chamber Code by Default)',
        labelBn: 'প্রতি ঔষধে নিয়ন্ত্রণ (ডিফল্ট চেম্বার কোড)',
        description: 'Starts new Homeopathic Rx rows with clean Chamber Coding; clinicians can disclose individual names anytime.',
    },
    {
        key: 'always_hide_homeo',
        label: 'Chamber-Wide Coded Rx (Hide Homeo Names)',
        labelBn: 'সব হোমিও ঔষধের নাম গোপন রাখুন',
        description: 'Presents all Homeopathic medicines via clean chamber labels on patient PDFs, Digital Rx, and POS invoices.',
    },
    {
        key: 'always_mention_homeo',
        label: 'Always Disclose All Homeo Names',
        labelBn: 'সব হোমিও ঔষধের নাম সবসময় দেখাবে',
        description: 'Traditional open printing for all remedies unless staff choose Hide Homeo Names at print time.',
    },
];

export const SECRET_DISPLAY_STYLES = [
    {
        key: 'smart_form',
        label: 'Smart Form-Aware (Recommended)',
        labelBn: 'ডোজের ধরন অনুযায়ী স্মার্ট নাম',
        example: 'Homoeo Drops #1 / Homoeo Pills #1',
        description: 'Automatically prints natural clinical labels from the dose form without saying "Mixed" or "Secret".',
    },
    {
        key: 'coded_prefix',
        label: 'Chamber Prefix Code',
        labelBn: 'নির্ধারিত চেম্বার কোড',
        example: 'Homoeo Rx #1 / Medicine #1',
        description: 'Uses your clinic’s custom neutral label prefix followed by sequential numbering (#1, #2).',
    },
    {
        key: 'dosage_only',
        label: 'Dosage-Only (No Title Line)',
        labelBn: 'শুধু সেবনবিধি (নাম ছাড়া)',
        example: '1. 5 Drops — Morning + Night',
        description: 'Omits the medicine title completely and prints clean dosing instructions directly beside the Rx number.',
    },
];

export const CHAMBER_CODE_PRESETS = [
    { key: 'auto', label: 'Auto (Smart Type)', value: '' },
    { key: 'bottle_1', label: 'Bottle #1', value: 'Bottle #1' },
    { key: 'bottle_2', label: 'Bottle #2', value: 'Bottle #2' },
    { key: 'rx_01', label: 'Rx-01', value: 'Rx-01' },
    { key: 'med_1', label: 'Medicine #1', value: 'Medicine #1' },
    { key: 'drop_1', label: 'Drop #1', value: 'Drop #1' },
    { key: 'bn_bottle', label: 'শিশি নং - ১', value: 'শিশি নং - ১' },
    { key: 'bn_med', label: 'ঔষধ নং - ১', value: 'ঔষধ নং - ১' },
];

export const SECRET_FORMULA_PRESETS = CHAMBER_CODE_PRESETS;

export function normalizeLegacyDisclosureLabelEn(rawValue) {
    const trimmed = String(rawValue ?? '').trim();
    if (!trimmed || trimmed === 'Mixed Homeopathic Formula') {
        return 'Homoeo Rx';
    }
    return trimmed;
}

export function normalizeLegacyDisclosureLabelBn(rawValue) {
    const trimmed = String(rawValue ?? '').trim();
    if (trimmed === 'চেম্বার মিশ্র ফর্মুলা (বোতল)') {
        return '';
    }
    return trimmed;
}

export function isPharmaceuticalItem(item) {
    if (!item || typeof item !== 'object') {
        return false;
    }

    const itemType = String(item.item_type || '').toLowerCase().trim();
    if (itemType === 'pharmaceutical' || Boolean(item.pharmaceutical_id)) {
        return true;
    }

    return itemType === '' && Boolean(String(item.brand_name || '').trim());
}

export function defaultSecretFormulaForConfig(config = {}) {
    return (config?.homeo_print_mode || 'per_item_mention') === 'per_item_secret';
}

export function shouldMaskHomeopathicItem(item, config = {}, override = 'auto') {
    if (isPharmaceuticalItem(item)) {
        return false;
    }

    const normalizedOverride = String(override || 'auto').toLowerCase().trim();
    if (normalizedOverride === 'hide') {
        return true;
    }
    if (normalizedOverride === 'show') {
        return false;
    }

    const clinicMode = config?.homeo_print_mode || 'per_item_mention';
    if (clinicMode === 'always_hide_homeo') {
        return true;
    }
    if (clinicMode === 'always_mention_homeo') {
        return false;
    }

    return Boolean(item?.is_secret_formula);
}

export function resolveSmartFormTitle(item, maskedIndex = 1) {
    const doseUnit = String(item?.dose_unit || item?.prescription_snapshot?.directions?.dose_unit || '').toLowerCase().trim();
    const form = String(item?.medicine?.form || item?.prescription_snapshot?.formulation || '').toLowerCase().trim();
    const seqSuffix = maskedIndex > 0 ? ` #${maskedIndex}` : '';

    if (doseUnit === 'drops' || form === 'mother_tincture' || (!doseUnit && form === 'drops')) {
        return { en: `Homoeo Drops${seqSuffix}`, bn: `হোমিও ড্রপস${seqSuffix}` };
    }
    if (doseUnit === 'globules' || form === 'globules') {
        return { en: `Homoeo Globules${seqSuffix}`, bn: `হোমিও বটিকা${seqSuffix}` };
    }
    if (doseUnit === 'pills' || form === 'pills') {
        return { en: `Homoeo Pills${seqSuffix}`, bn: `হোমিও বটিকা${seqSuffix}` };
    }
    if (doseUnit === 'powder' || form === 'powder' || form === 'trituration') {
        return { en: `Homoeo Powder${seqSuffix}`, bn: `হোমিও পুরিয়া${seqSuffix}` };
    }
    if (['ml', 'spoon', 'syrup'].includes(doseUnit)) {
        return { en: `Homoeo Liquid${seqSuffix}`, bn: `হোমিও তরল${seqSuffix}` };
    }

    return { en: `Homoeo Rx${seqSuffix}`, bn: `হোমিও ঔষধ${seqSuffix}` };
}

export function resolveFormulaDisplayTitle(item, config = {}, maskedIndex = 1) {
    const customLabel = String(item?.formula_label || '').trim();
    const labelEn = normalizeLegacyDisclosureLabelEn(config?.secret_formula_label_en);
    const labelBn = normalizeLegacyDisclosureLabelBn(config?.secret_formula_label_bn);
    const style = SECRET_DISPLAY_STYLES.some((s) => s.key === config?.secret_display_style)
        ? config.secret_display_style
        : 'smart_form';

    const seqSuffix = maskedIndex > 0 ? ` #${maskedIndex}` : '';
    const smart = resolveSmartFormTitle(item, maskedIndex);

    if (customLabel) {
        const hasBengali = /[\u0980-\u09FF]/.test(customLabel);
        const alreadyIncludesBn = labelBn && customLabel.includes(labelBn);
        return {
            displayName: customLabel,
            displayNameBn: customLabel,
            displaySubtitle: !hasBengali && labelBn && !alreadyIncludesBn ? labelBn : null,
            titleOmitted: false,
            badgeLabel: customLabel,
            displayStyle: style,
        };
    }

    if (style === 'dosage_only') {
        return {
            displayName: '',
            displayNameBn: '',
            displaySubtitle: null,
            titleOmitted: true,
            badgeLabel: `Dosage Only${seqSuffix}`,
            displayStyle: style,
        };
    }

    if (style === 'smart_form') {
        return {
            displayName: smart.en,
            displayNameBn: labelBn ? `${labelBn}${seqSuffix}` : smart.bn,
            displaySubtitle: labelBn ? `${labelBn}${seqSuffix}` : null,
            titleOmitted: false,
            badgeLabel: smart.en,
            displayStyle: style,
        };
    }

    const prefixEn = labelEn || 'Homoeo Rx';
    const displayName = `${prefixEn}${seqSuffix}`;
    return {
        displayName,
        displayNameBn: labelBn ? `${labelBn}${seqSuffix}` : smart.bn,
        displaySubtitle: labelBn ? `${labelBn}${seqSuffix}` : null,
        titleOmitted: false,
        badgeLabel: displayName,
        displayStyle: style,
    };
}

export function buildClientRxDisplayMap(items = [], config = {}, override = 'auto') {
    let maskedSequence = 0;
    const hidePotencyConfig = config?.hide_secret_formula_potency !== undefined
        ? Boolean(config.hide_secret_formula_potency)
        : true;

    return (items || []).map((item) => {
        const isPharma = isPharmaceuticalItem(item);
        const isMasked = shouldMaskHomeopathicItem(item, config, override);

        if (isMasked) {
            maskedSequence += 1;
            const titles = resolveFormulaDisplayTitle(item, config, maskedSequence);
            const rawPotency = String(
                item?.medicine?.potency
                || item?.prescription_snapshot?.potency
                || item?.potency
                || ''
            ).trim();

            return {
                is_pharmaceutical: false,
                is_masked: true,
                hide_potency: hidePotencyConfig,
                display_name: titles.displayName,
                display_name_bn: titles.displayNameBn,
                display_subtitle: titles.displaySubtitle,
                title_omitted: titles.titleOmitted,
                badge_label: titles.badgeLabel,
                display_style: titles.displayStyle,
                visible_potency: !hidePotencyConfig && rawPotency ? rawPotency : null,
                masked_sequence: maskedSequence,
            };
        }

        const rawPotency = String(
            item?.medicine?.potency
            || item?.prescription_snapshot?.potency
            || item?.potency
            || ''
        ).trim();

        const displayName = isPharma
            ? String(item?.brand_name || item?.pharmaceutical?.brand_name || 'Medicine').trim()
            : String(item?.medicine?.name || item?.prescription_snapshot?.medicine_name || item?.medicine_name || 'Remedy').trim();

        return {
            is_pharmaceutical: isPharma,
            is_masked: false,
            hide_potency: false,
            display_name: displayName,
            display_name_bn: displayName,
            display_subtitle: null,
            title_omitted: false,
            badge_label: displayName,
            display_style: null,
            visible_potency: rawPotency || null,
            masked_sequence: null,
        };
    });
}
