import { formatDoseQtyValue } from '@/Utils/prescriptionDose';
import { getContinueDurationLabels, isContinueDuration } from '@/Utils/prescriptionDuration';

export function getDefaultTimingKeys(config = {}) {
    if (Array.isArray(config?.timing_options) && config.timing_options.length > 0) {
        return [
            config.timing_options[0].key,
            config.timing_options[config.timing_options.length - 1].key,
        ];
    }

    return ['morning', 'night'];
}

export function formatTimingLabels(timing = [], config = {}) {
    if (!Array.isArray(timing) || timing.length === 0) {
        return '';
    }

    const optionMap = new Map(
        (config?.timing_options || []).map((option) => [option.key, option.label_en || option.label_bn || option.key])
    );

    return timing
        .map((key) => optionMap.get(key) || String(key).replaceAll('_', ' '))
        .join(', ');
}

export function formatMealRelationLabel(beforeAfter, config = {}) {
    if (!beforeAfter) {
        return '';
    }

    const match = (config?.meal_relations || []).find((relation) => relation.key === beforeAfter);
    if (match) {
        return match.label_en || match.label_bn || beforeAfter;
    }

    return String(beforeAfter).replaceAll('_', ' ');
}

export function formatDoseUnitLabel(doseUnit, config = {}, { preferBn = false, bilingual = false } = {}) {
    if (!doseUnit) {
        return '';
    }

    const match = (config?.dose_units || []).find((unit) => unit.key === doseUnit);
    if (!match) {
        return String(doseUnit);
    }

    if (bilingual && match.label_en && match.label_bn && match.label_bn !== match.label_en) {
        return `${match.label_en} (${match.label_bn})`;
    }

    if (preferBn) {
        return match.label_bn || match.label_en || String(doseUnit);
    }

    return match.label_en || match.label_bn || String(doseUnit);
}

function normalizeDilutionKey(value) {
    return String(value ?? '')
        .trim()
        .replace(/\s+/g, ' ')
        .replace(/[.,;:\u0964\s]+$/u, '')
        .toLowerCase();
}

function stripDilutionParenthetical(value) {
    return normalizeDilutionKey(String(value ?? '').replace(/\([^)]*\)/g, ' '));
}

export function resolveDilutionInstruction(rawInstruction, config = {}) {
    const trimmed = String(rawInstruction ?? '').trim();
    if (!trimmed) {
        return '';
    }

    const candidates = (Array.isArray(config?.dilution_instructions) ? config.dilution_instructions : [])
        .filter((inst) => typeof inst === 'string' && inst.trim() !== '')
        .map((inst) => inst.trim());

    if (candidates.length === 0) {
        return trimmed;
    }

    const normRaw = normalizeDilutionKey(trimmed);
    const exactMatch = candidates.find((cand) => normalizeDilutionKey(cand) === normRaw);
    if (exactMatch) {
        return exactMatch;
    }

    const aliases = config?.dilution_instruction_aliases && typeof config.dilution_instruction_aliases === 'object'
        ? config.dilution_instruction_aliases
        : {};
    const validByNorm = new Map(candidates.map((cand) => [normalizeDilutionKey(cand), cand]));
    const normalizedAliases = new Map();
    Object.entries(aliases).forEach(([k, v]) => {
        const nk = normalizeDilutionKey(k);
        if (nk && typeof v === 'string' && v.trim() !== '') {
            normalizedAliases.set(nk, v.trim());
        }
    });

    const resolveAliasTarget = (startKey) => {
        let target = normalizedAliases.get(startKey);
        const visited = new Set([startKey]);
        for (let hop = 0; hop < 8 && target; hop += 1) {
            const nt = normalizeDilutionKey(target);
            if (validByNorm.has(nt)) {
                return validByNorm.get(nt);
            }
            if (!normalizedAliases.has(nt) || visited.has(nt)) {
                break;
            }
            visited.add(nt);
            target = normalizedAliases.get(nt);
        }
        return null;
    };

    const directAlias = resolveAliasTarget(normRaw);
    if (directAlias) {
        return directAlias;
    }

    const rawBase = stripDilutionParenthetical(trimmed);
    if (rawBase) {
        const baseAlias = resolveAliasTarget(rawBase);
        if (baseAlias) {
            return baseAlias;
        }

        const baseMatches = candidates.filter((cand) => stripDilutionParenthetical(cand) === rawBase);
        if (baseMatches.length === 1) {
            return baseMatches[0];
        }
        if (baseMatches.length > 1 && !trimmed.includes('(')) {
            const prefixMatches = baseMatches.filter((cand) => {
                const normCand = normalizeDilutionKey(cand);
                return normCand.startsWith(`${normRaw} (`) || normCand.startsWith(normRaw);
            });
            if (prefixMatches.length === 1) {
                return prefixMatches[0];
            }
        }
    }

    return trimmed;
}

export function filterRepeatableItemsByPracticeType(items = [], practiceType = 'homeopathy') {
    if (!Array.isArray(items) || items.length === 0) {
        return [];
    }

    const isAllopathyOnly = practiceType === 'general_practice' || practiceType === 'allopathy';
    const isHomeopathyOnly = practiceType === 'homeopathy';

    return items.filter((item) => {
        const isPharma = item.item_type === 'pharmaceutical' || (!item.medicine_id && Boolean(item.pharmaceutical_id || item.brand_name));
        if (isHomeopathyOnly) {
            return !isPharma;
        }
        if (isAllopathyOnly) {
            return isPharma;
        }
        return true;
    });
}

export function mapPrescriptionItemsForDraft(items = [], { practiceType = 'homeopathy', config = {} } = {}) {
    const defaultTiming = getDefaultTimingKeys(config);

    return filterRepeatableItemsByPracticeType(items, practiceType).map((item) => {
        const isPharma = item.item_type === 'pharmaceutical' || (!item.medicine_id && Boolean(item.pharmaceutical_id || item.brand_name));
        const continueMode = isContinueDuration(item);
        const continueLabels = getContinueDurationLabels(config, item);
        const isSecretFormula = !isPharma && Boolean(item.is_secret_formula ?? item.prescription_snapshot?.is_secret_formula);

        return {
            item_type: isPharma ? 'pharmaceutical' : 'remedy',
            medicine_id: isPharma ? '' : (item.medicine_id || ''),
            medicine_name: isPharma ? '' : (item.medicine_name || item.medicine?.name || ''),
            pharmaceutical_id: isPharma ? (item.pharmaceutical_id || '') : '',
            brand_name: isPharma ? (item.brand_name || item.pharmaceutical?.brand_name || '') : '',
            generic_name: isPharma ? (item.generic_name || item.pharmaceutical?.generic_name || '') : '',
            strength: isPharma ? (item.strength || item.pharmaceutical?.strength || '') : '',
            dosage_form: isPharma ? (item.dosage_form || item.pharmaceutical?.dosage_form || 'Tablet') : '',
            timing: Array.isArray(item.timing) && item.timing.length > 0 ? item.timing : defaultTiming,
            before_after: item.before_after || 'after',
            dose_qty: formatDoseQtyValue(item.dose_qty, isPharma ? '1' : '5'),
            dose_unit: item.dose_unit || (isPharma ? 'piece' : 'drops'),
            dilution_note: item.dilution_note || '',
            duration_days: continueMode ? null : (item.duration_days || (isPharma ? 5 : 7)),
            duration_mode: continueMode ? 'continue' : 'days',
            duration_label: continueMode ? continueLabels.en : null,
            is_secret_formula: isSecretFormula,
            formula_label: isSecretFormula ? (item.formula_label ?? item.prescription_snapshot?.formula_label ?? '') : '',
        };
    });
}

export function buildVitalMetricsList(vital) {
    if (!vital) {
        return [];
    }

    const metrics = [];
    if (vital.bp || (vital.bp_systolic && vital.bp_diastolic)) {
        metrics.push({ label: 'BP', value: `${vital.bp || `${vital.bp_systolic}/${vital.bp_diastolic}`} mmHg` });
    }
    if (vital.pulse_rate !== null && vital.pulse_rate !== undefined && vital.pulse_rate !== '') {
        metrics.push({ label: 'Pulse', value: `${vital.pulse_rate} bpm` });
    }
    if (vital.temperature_f !== null && vital.temperature_f !== undefined && vital.temperature_f !== '') {
        metrics.push({ label: 'Temp', value: `${vital.temperature_f}°F` });
    }
    if (vital.spo2 !== null && vital.spo2 !== undefined && vital.spo2 !== '') {
        metrics.push({ label: 'SpO2', value: `${vital.spo2}%` });
    }
    if (vital.respiratory_rate !== null && vital.respiratory_rate !== undefined && vital.respiratory_rate !== '') {
        metrics.push({ label: 'RR', value: `${vital.respiratory_rate}/min` });
    }
    if (vital.weight_kg !== null && vital.weight_kg !== undefined && vital.weight_kg !== '') {
        metrics.push({
            label: 'Weight',
            value: vital.bmi ? `${vital.weight_kg} kg (BMI ${vital.bmi})` : `${vital.weight_kg} kg`,
        });
    }
    if (vital.blood_sugar_rbs !== null && vital.blood_sugar_rbs !== undefined && vital.blood_sugar_rbs !== '') {
        metrics.push({ label: 'RBS', value: `${vital.blood_sugar_rbs} mmol/L` });
    }
    if (vital.blood_sugar_fbs !== null && vital.blood_sugar_fbs !== undefined && vital.blood_sugar_fbs !== '') {
        metrics.push({ label: 'FBS', value: `${vital.blood_sugar_fbs} mmol/L` });
    }

    return metrics;
}

export function isItemRepeatable(visit, practiceType = 'homeopathy') {
    if (!visit || visit.prescription_status === 'cancelled' || visit.status === 'cancelled') {
        return false;
    }

    return filterRepeatableItemsByPracticeType(visit.prescription_items || [], practiceType).length > 0;
}

export function formatChiefComplaintText(value) {
    if (typeof value !== 'string') {
        return '';
    }

    const normalized = value.replace(/\r\n?/g, '\n').trim();
    if (!normalized) {
        return '';
    }

    return normalized
        .replace(/(?:^|\n+)\s*\[(?:Chief Complaints|বর্তমান প্রধান লক্ষণ)[^\]]*\]:\s*$/u, '')
        .replace(/^\[(?:Chief Complaints|বর্তমান প্রধান লক্ষণ)[^\]]*\]:\s*$/u, '')
        .replace(/\n{3,}/g, '\n\n')
        .trim();
}
