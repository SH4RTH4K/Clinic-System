/**
 * Shared utilities for formatting, clamping, and round-figure stepping
 * of prescription dose quantities across Homeopathy and Allopathy workflows.
 */

export const MIN_DOSE_QTY = 0.1;
export const MIN_STEP_DOSE_QTY = 1;
export const MAX_DOSE_QTY = 100;

/**
 * Normalize raw dose quantity strings/numbers for display and controlled inputs.
 * Trims trailing decimal zeroes (e.g. "5.00" -> "5", "2.50" -> "2.5").
 *
 * @param {number|string|null|undefined} value
 * @param {string} fallback
 * @returns {string}
 */
export function formatDoseQtyValue(value, fallback = '') {
    if (value === null || value === undefined || value === '') {
        return fallback;
    }

    if (typeof value === 'number') {
        if (!Number.isFinite(value)) {
            return fallback;
        }
        return String(parseFloat(value.toFixed(2)));
    }

    const trimmed = String(value).trim();
    if (trimmed === '') {
        return fallback;
    }

    if (!/^-?\d+(?:\.\d+)?$/.test(trimmed)) {
        return trimmed;
    }

    const parsed = Number(trimmed);
    if (!Number.isFinite(parsed)) {
        return fallback;
    }

    return String(parseFloat(parsed.toFixed(2)));
}

/**
 * Clamp a numeric dose quantity within valid server and UI bounds.
 *
 * @param {number|string} value
 * @param {number} min
 * @param {number} max
 * @returns {number}
 */
export function clampDoseQty(value, min = MIN_DOSE_QTY, max = MAX_DOSE_QTY) {
    const parsed = Number(value);
    if (!Number.isFinite(parsed)) {
        return min;
    }

    const bounded = Math.min(max, Math.max(min, parsed));
    return parseFloat(bounded.toFixed(2));
}

/**
 * Step dose quantity in clean round whole numbers within [minStep, max].
 * - Whole integers step by +-1 (e.g. 5 -> 6, 5 -> 4, 1 -> 1).
 * - Fractional inputs snap to the next whole integer in the chosen direction
 *   (e.g. 13.5 up -> 14, 13.5 down -> 13, 0.5 up -> 1).
 * - Empty or non-numeric inputs reset to the rounded fallback value.
 *
 * @param {number|string|null|undefined} currentValue
 * @param {number} direction Positive to increment, negative to decrement
 * @param {{ minStep?: number, max?: number, fallback?: number }} options
 * @returns {number}
 */
export function stepDoseQtyRound(currentValue, direction, options = {}) {
    const minStep = options.minStep ?? MIN_STEP_DOSE_QTY;
    const max = options.max ?? MAX_DOSE_QTY;
    const fallback = options.fallback ?? 5;

    const rawStr = currentValue === null || currentValue === undefined ? '' : String(currentValue).trim();
    if (rawStr === '' || Number.isNaN(Number(rawStr))) {
        const base = Math.round(Number(fallback) || minStep);
        return Math.min(max, Math.max(minStep, base));
    }

    const numeric = Number(rawStr);
    const eps = 1e-9;

    if (direction > 0) {
        const nextInt = Math.floor(numeric + eps) + 1;
        return Math.min(max, Math.max(minStep, nextInt));
    }

    const prevInt = Math.ceil(numeric - eps) - 1;
    return Math.min(max, Math.max(minStep, prevInt));
}

/**
 * Pick a matching default dose unit key for a pharmaceutical dosage form
 * from configured clinic dose units, falling back cleanly if absent.
 *
 * @param {string|null|undefined} dosageForm
 * @param {Array<{ key?: string }>} doseUnits
 * @param {string} fallback
 * @returns {string}
 */
export function resolveDefaultPharmaDoseUnit(dosageForm, doseUnits = [], fallback = 'piece') {
    const normalizedForm = String(dosageForm || '').trim().toLowerCase();
    const list = Array.isArray(doseUnits) ? doseUnits : [];

    const findMatchingKey = (candidates) => {
        for (const candidate of candidates) {
            const match = list.find((u) => String(u?.key || '').toLowerCase() === candidate);
            if (match?.key) {
                return match.key;
            }
        }
        return null;
    };

    if (normalizedForm.includes('tablet')) {
        return findMatchingKey(['tablets', 'tablet', 'tab', 'pills', 'piece']) || fallback;
    }
    if (normalizedForm.includes('capsule')) {
        return findMatchingKey(['capsules', 'capsule', 'cap', 'pills', 'piece']) || fallback;
    }
    if (normalizedForm.includes('syrup') || normalizedForm.includes('suspension') || normalizedForm.includes('infusion')) {
        return findMatchingKey(['spoon', 'tsf', 'ml', 'piece']) || fallback;
    }
    if (normalizedForm.includes('drop')) {
        return findMatchingKey(['drops', 'drop', 'ml']) || fallback;
    }
    if (normalizedForm.includes('inhaler') || normalizedForm.includes('spray')) {
        return findMatchingKey(['puffs', 'puff', 'sprays', 'drops']) || fallback;
    }
    if (normalizedForm.includes('powder') || normalizedForm.includes('sachet')) {
        return findMatchingKey(['sachets', 'sachet', 'packets', 'spoon']) || fallback;
    }
    if (normalizedForm.includes('ointment') || normalizedForm.includes('cream') || normalizedForm.includes('gel') || normalizedForm.includes('lotion')) {
        return findMatchingKey(['application', 'drops', 'piece']) || fallback;
    }
    if (normalizedForm.includes('injection')) {
        return findMatchingKey(['ml', 'vial', 'ampoule', 'piece']) || fallback;
    }

    return findMatchingKey(['tablets', 'tablet', 'piece']) || fallback;
}
