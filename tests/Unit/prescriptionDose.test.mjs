import test from 'node:test';
import assert from 'node:assert/strict';
import {
    clampDoseQty,
    formatDoseQtyValue,
    resolveDefaultPharmaDoseUnit,
    stepDoseQtyRound,
} from '../../resources/js/Utils/prescriptionDose.js';

const CLINIC_DOSE_UNITS = [
    { key: 'drops', label_en: 'Drops', label_bn: 'ফোটা' },
    { key: 'pills', label_en: 'Pills', label_bn: 'বটিকা' },
    { key: 'tablets', label_en: 'Tablets', label_bn: 'ট্যাবলেট' },
    { key: 'capsules', label_en: 'Capsules', label_bn: 'ক্যাপসুল' },
    { key: 'powder', label_en: 'Powder', label_bn: 'পুরিয়া' },
    { key: 'spoon', label_en: 'Spoon / Tsp', label_bn: 'চামচ' },
    { key: 'ml', label_en: 'ml', label_bn: 'মিলি' },
    { key: 'globules', label_en: 'Globules', label_bn: 'গ্লোবিউলস' },
    { key: 'sachets', label_en: 'Sachets', label_bn: 'স্যাচেট' },
    { key: 'puffs', label_en: 'Puffs (Inhaler)', label_bn: 'পাফ (ইনহেলার)' },
];

test('stepDoseQtyRound steps whole numbers cleanly and snaps fractions to round figures', () => {
    assert.equal(stepDoseQtyRound(5, 1), 6);
    assert.equal(stepDoseQtyRound('5', -1), 4);
    assert.equal(stepDoseQtyRound('5.00', 1), 6);
    assert.equal(stepDoseQtyRound('13.5', 1), 14);
    assert.equal(stepDoseQtyRound('13.5', -1), 13);
    assert.equal(stepDoseQtyRound('2.1', 1), 3);
    assert.equal(stepDoseQtyRound('2.1', -1), 2);
    assert.equal(stepDoseQtyRound('0.5', 1), 1);
    assert.equal(stepDoseQtyRound('0.5', -1), 1);
    assert.equal(stepDoseQtyRound('1', -1), 1);
    assert.equal(stepDoseQtyRound('100', 1), 100);
    assert.equal(stepDoseQtyRound('99', 1), 100);
    assert.equal(stepDoseQtyRound('', 1, { fallback: 5 }), 5);
    assert.equal(stepDoseQtyRound('', -1, { fallback: 1 }), 1);
});

test('formatDoseQtyValue trims trailing decimal zeroes cleanly while keeping true decimals', () => {
    assert.equal(formatDoseQtyValue('5.00'), '5');
    assert.equal(formatDoseQtyValue('13.50'), '13.5');
    assert.equal(formatDoseQtyValue(10), '10');
    assert.equal(formatDoseQtyValue(0.5), '0.5');
    assert.equal(formatDoseQtyValue('', '5'), '5');
    assert.equal(formatDoseQtyValue(null, '1'), '1');
});

test('clampDoseQty keeps numeric inputs inside server validation range', () => {
    assert.equal(clampDoseQty(0), 0.1);
    assert.equal(clampDoseQty(150), 100);
    assert.equal(clampDoseQty('2.50'), 2.5);
});

test('resolveDefaultPharmaDoseUnit picks dosage-appropriate units with safe fallback', () => {
    assert.equal(resolveDefaultPharmaDoseUnit('Tablet', CLINIC_DOSE_UNITS), 'tablets');
    assert.equal(resolveDefaultPharmaDoseUnit('Capsule', CLINIC_DOSE_UNITS), 'capsules');
    assert.equal(resolveDefaultPharmaDoseUnit('Syrup', CLINIC_DOSE_UNITS), 'spoon');
    assert.equal(resolveDefaultPharmaDoseUnit('Eye Drops', CLINIC_DOSE_UNITS), 'drops');
    assert.equal(resolveDefaultPharmaDoseUnit('Inhaler', CLINIC_DOSE_UNITS), 'puffs');
    assert.equal(resolveDefaultPharmaDoseUnit('Powder / Sachet', CLINIC_DOSE_UNITS), 'sachets');
    assert.equal(resolveDefaultPharmaDoseUnit('Injection', CLINIC_DOSE_UNITS), 'ml');
    assert.equal(resolveDefaultPharmaDoseUnit('Tablet', [], 'piece'), 'piece');
});
