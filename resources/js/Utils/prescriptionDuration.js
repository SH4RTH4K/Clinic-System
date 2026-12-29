export function getContinueDurationLabels(config = null, item = null) {
    const directions = item?.prescription_snapshot?.directions || {};
    const hasConfigEn = Boolean(config && Object.prototype.hasOwnProperty.call(config, 'continue_label_en') && String(config.continue_label_en || '').trim() !== '');
    const hasConfigBn = Boolean(config && Object.prototype.hasOwnProperty.call(config, 'continue_label_bn'));

    const en = hasConfigEn
        ? String(config.continue_label_en).trim()
        : (item?.duration_label || directions?.duration_label || 'Continue');
    const bn = hasConfigBn
        ? String(config.continue_label_bn ?? '').trim()
        : (item?.duration_label_bn || directions?.duration_label_bn || 'চলবে');

    return {
        en: String(en).trim() || 'Continue',
        bn: String(bn).trim() || String(en).trim() || 'Continue',
    };
}

export function isContinueDuration(item) {
    if (!item || typeof item !== 'object') {
        return false;
    }

    const directions = item.prescription_snapshot?.directions || {};
    const mode = item.duration_mode ?? directions.duration_mode;

    return mode === 'continue';
}

export function resolveDefaultDurationProps(config = null, fallbackDays = 7) {
    const allowContinue = config?.allow_continue_duration !== false;
    if (allowContinue && config?.default_duration_mode === 'continue') {
        return {
            duration_days: null,
            duration_mode: 'continue',
            duration_label: (config?.continue_label_en || 'Continue').trim() || 'Continue',
        };
    }

    const rawDays = Number(config?.default_duration_days);
    const defaultDays = Number.isInteger(rawDays) && rawDays >= 1 && rawDays <= 365 ? rawDays : fallbackDays;

    return {
        duration_days: defaultDays,
        duration_mode: 'days',
        duration_label: null,
    };
}

export function formatDurationDisplay(item, config = null, { bilingual = false, locale = 'en', unitStyle = 'long' } = {}) {
    if (!item) {
        return null;
    }

    if (isContinueDuration(item)) {
        const { en, bn } = getContinueDurationLabels(config, item);
        if (bilingual && bn && bn !== en) {
            return `${en} (${bn})`;
        }

        return locale === 'bn' ? (bn || en) : en;
    }

    const directions = item.prescription_snapshot?.directions || {};
    const rawDays = directions.duration_days ?? item.duration_days;
    const numericDays = Number(rawDays);

    if (!Number.isFinite(numericDays) || numericDays <= 0) {
        return null;
    }

    if (locale === 'bn') {
        return `${numericDays} দিন`;
    }

    return unitStyle === 'short' ? `${numericDays}d` : `${numericDays} days`;
}
