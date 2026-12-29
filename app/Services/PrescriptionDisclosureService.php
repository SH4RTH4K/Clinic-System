<?php

namespace App\Services;

use App\Models\ClinicSetting;
use App\Models\Visit;
use Illuminate\Support\Collection;

class PrescriptionDisclosureService
{
    public const MODE_PER_ITEM_MENTION = 'per_item_mention';

    public const MODE_PER_ITEM_SECRET = 'per_item_secret';

    public const MODE_ALWAYS_HIDE_HOMEO = 'always_hide_homeo';

    public const MODE_ALWAYS_MENTION_HOMEO = 'always_mention_homeo';

    public const OVERRIDE_AUTO = 'auto';

    public const OVERRIDE_HIDE = 'hide';

    public const OVERRIDE_SHOW = 'show';

    public const STYLE_SMART_FORM = 'smart_form';

    public const STYLE_CODED_PREFIX = 'coded_prefix';

    public const STYLE_DOSAGE_ONLY = 'dosage_only';

    /**
     * All valid clinic-level Homeopathic disclosure modes.
     *
     * @return array<int, string>
     */
    public static function validModes(): array
    {
        return [
            self::MODE_PER_ITEM_MENTION,
            self::MODE_PER_ITEM_SECRET,
            self::MODE_ALWAYS_HIDE_HOMEO,
            self::MODE_ALWAYS_MENTION_HOMEO,
        ];
    }

    /**
     * Valid patient-facing representation styles for concealed Homeopathic items.
     *
     * @return array<int, string>
     */
    public static function validDisplayStyles(): array
    {
        return [
            self::STYLE_SMART_FORM,
            self::STYLE_CODED_PREFIX,
            self::STYLE_DOSAGE_ONLY,
        ];
    }

    /**
     * Normalize requested print-time visibility override.
     */
    public function normalizeOverride(?string $override, bool $allowShowOverride = true): string
    {
        $normalized = strtolower(trim((string) $override));

        if ($normalized === self::OVERRIDE_HIDE) {
            return self::OVERRIDE_HIDE;
        }

        if ($normalized === self::OVERRIDE_SHOW && $allowShowOverride) {
            return self::OVERRIDE_SHOW;
        }

        return self::OVERRIDE_AUTO;
    }

    /**
     * Determine whether an item represents an Allopathic / Pharmaceutical drug.
     *
     * @param  array<string, mixed>|object  $item
     */
    public function isPharmaceutical(array|object $item): bool
    {
        $itemType = strtolower(trim((string) data_get($item, 'item_type', '')));
        $pharmaceuticalId = data_get($item, 'pharmaceutical_id');
        $brandName = trim((string) data_get($item, 'brand_name', ''));

        if ($itemType === 'pharmaceutical' || ! empty($pharmaceuticalId)) {
            return true;
        }

        return $itemType === '' && $brandName !== '';
    }

    /**
     * Normalize disclosure attributes prior to saving into prescription_items / drafts / snapshots.
     * Pharmaceutical items are strictly locked to disclosed (is_secret_formula = false, formula_label = null).
     *
     * @param  array<string, mixed>  $item
     * @return array{is_secret_formula: bool, formula_label: ?string}
     */
    public function normalizeDisclosureAttributes(array $item, ?array $rxConfig = null): array
    {
        if ($this->isPharmaceutical($item)) {
            return [
                'is_secret_formula' => false,
                'formula_label' => null,
            ];
        }

        $mode = (string) (($rxConfig['homeo_print_mode'] ?? null) ?: self::MODE_PER_ITEM_MENTION);
        $hasExplicitSecret = array_key_exists('is_secret_formula', $item) && $item['is_secret_formula'] !== null;
        $isSecret = $hasExplicitSecret
            ? filter_var($item['is_secret_formula'], FILTER_VALIDATE_BOOLEAN)
            : ($mode === self::MODE_PER_ITEM_SECRET);

        $formulaLabel = isset($item['formula_label']) ? trim((string) $item['formula_label']) : '';
        if ($formulaLabel === '') {
            $formulaLabel = null;
        } elseif (mb_strlen($formulaLabel) > 120) {
            $formulaLabel = mb_substr($formulaLabel, 0, 120);
        }

        return [
            'is_secret_formula' => (bool) $isSecret,
            'formula_label' => $isSecret ? $formulaLabel : null,
        ];
    }

    /**
     * Decide whether a Homeopathic item's identity should be masked on patient-facing outputs.
     *
     * @param  array<string, mixed>|object  $item
     * @param  array<string, mixed>  $rxConfig
     */
    public function shouldMaskHomeopathicName(
        array|object $item,
        array $rxConfig,
        string $overrideVisibility = self::OVERRIDE_AUTO,
        bool $allowShowOverride = true
    ): bool {
        if ($this->isPharmaceutical($item)) {
            return false;
        }

        $override = $this->normalizeOverride($overrideVisibility, $allowShowOverride);

        if ($override === self::OVERRIDE_HIDE) {
            return true;
        }

        if ($override === self::OVERRIDE_SHOW) {
            return false;
        }

        $clinicMode = (string) ($rxConfig['homeo_print_mode'] ?? self::MODE_PER_ITEM_MENTION);

        return match ($clinicMode) {
            self::MODE_ALWAYS_HIDE_HOMEO => true,
            self::MODE_ALWAYS_MENTION_HOMEO => false,
            default => (bool) data_get($item, 'is_secret_formula', false),
        };
    }

    /**
     * Map dose unit / remedy form to natural clinical code names (zero "Mixed" / "Secret" text).
     *
     * @param  array<string, mixed>|object  $item
     * @return array{en: string, bn: string}
     */
    public function resolveSmartFormTitle(array|object $item, int $maskedIndex = 1): array
    {
        $doseUnit = strtolower(trim((string) (
            data_get($item, 'dose_unit')
            ?? data_get($item, 'prescription_snapshot.directions.dose_unit')
            ?? ''
        )));
        $form = strtolower(trim((string) (
            data_get($item, 'medicine.form')
            ?? data_get($item, 'prescription_snapshot.formulation')
            ?? ''
        )));
        $seqSuffix = $maskedIndex > 0 ? " #{$maskedIndex}" : '';

        if ($doseUnit === 'drops' || $form === 'mother_tincture' || ($doseUnit === '' && $form === 'drops')) {
            return ['en' => "Homoeo Drops{$seqSuffix}", 'bn' => "হোমিও ড্রপস{$seqSuffix}"];
        }

        if ($doseUnit === 'globules' || $form === 'globules') {
            return ['en' => "Homoeo Globules{$seqSuffix}", 'bn' => "হোমিও বটিকা{$seqSuffix}"];
        }

        if ($doseUnit === 'pills' || $form === 'pills') {
            return ['en' => "Homoeo Pills{$seqSuffix}", 'bn' => "হোমিও বটিকা{$seqSuffix}"];
        }

        if ($doseUnit === 'powder' || $form === 'powder' || $form === 'trituration') {
            return ['en' => "Homoeo Powder{$seqSuffix}", 'bn' => "হোমিও পুরিয়া{$seqSuffix}"];
        }

        if (in_array($doseUnit, ['ml', 'spoon', 'syrup'], true)) {
            return ['en' => "Homoeo Liquid{$seqSuffix}", 'bn' => "হোমিও তরল{$seqSuffix}"];
        }

        return ['en' => "Homoeo Rx{$seqSuffix}", 'bn' => "হোমিও ঔষধ{$seqSuffix}"];
    }

    /**
     * Resolve patient-facing title, subtitle, and POS billing label for a concealed Homeopathic item.
     *
     * @param  array<string, mixed>|object  $item
     * @param  array<string, mixed>  $rxConfig
     * @return array{
     *     display_name: string,
     *     display_name_bn: string,
     *     display_subtitle: ?string,
     *     billing_name: string,
     *     title_omitted: bool,
     *     badge_label: string,
     *     display_style: string
     * }
     */
    public function resolveFormulaDisplayTitle(array|object $item, array $rxConfig, int $maskedIndex = 1): array
    {
        $customLabel = trim((string) data_get($item, 'formula_label', ''));
        $labelEn = trim((string) ($rxConfig['secret_formula_label_en'] ?? 'Homoeo Rx'));
        if ($labelEn === 'Mixed Homeopathic Formula') {
            $labelEn = 'Homoeo Rx';
        }
        $labelBn = trim((string) ($rxConfig['secret_formula_label_bn'] ?? ''));
        if ($labelBn === 'চেম্বার মিশ্র ফর্মুলা (বোতল)') {
            $labelBn = '';
        }

        $displayStyle = in_array(($rxConfig['secret_display_style'] ?? null), self::validDisplayStyles(), true)
            ? (string) $rxConfig['secret_display_style']
            : self::STYLE_SMART_FORM;

        $seqSuffix = $maskedIndex > 0 ? " #{$maskedIndex}" : '';
        $smart = $this->resolveSmartFormTitle($item, $maskedIndex);

        if ($customLabel !== '') {
            $containsBengali = preg_match('/[\x{0980}-\x{09FF}]/u', $customLabel) === 1;
            $containsBnBase = $labelBn !== '' && str_contains($customLabel, $labelBn);
            $subtitle = (! $containsBengali && $labelBn !== '' && ! $containsBnBase) ? $labelBn : null;

            $alreadyDescribesHomeo = preg_match('/homeo|homoeo|remedy|\brx\b|medicine|হোমিও|ঔষধ/i', $customLabel) === 1;
            $billingName = $alreadyDescribesHomeo
                ? $customLabel
                : "Homeopathic Medicine ({$customLabel})";

            return [
                'display_name' => $customLabel,
                'display_name_bn' => $customLabel,
                'display_subtitle' => $subtitle,
                'billing_name' => $billingName,
                'title_omitted' => false,
                'badge_label' => $customLabel,
                'display_style' => $displayStyle,
            ];
        }

        if ($displayStyle === self::STYLE_DOSAGE_ONLY) {
            return [
                'display_name' => '',
                'display_name_bn' => '',
                'display_subtitle' => null,
                'billing_name' => "Homeopathic Medicine ({$smart['en']})",
                'title_omitted' => true,
                'badge_label' => "Dosage Only{$seqSuffix}",
                'display_style' => $displayStyle,
            ];
        }

        if ($displayStyle === self::STYLE_SMART_FORM) {
            $subtitle = $labelBn !== '' ? ($labelBn.$seqSuffix) : null;

            return [
                'display_name' => $smart['en'],
                'display_name_bn' => $labelBn !== '' ? ($labelBn.$seqSuffix) : $smart['bn'],
                'display_subtitle' => $subtitle,
                'billing_name' => $smart['en'],
                'title_omitted' => false,
                'badge_label' => $smart['en'],
                'display_style' => $displayStyle,
            ];
        }

        $prefixEn = $labelEn !== '' ? $labelEn : 'Homoeo Rx';
        $displayName = $prefixEn.$seqSuffix;
        $displayNameBn = $labelBn !== '' ? ($labelBn.$seqSuffix) : $smart['bn'];
        $displaySubtitle = $labelBn !== '' ? ($labelBn.$seqSuffix) : null;

        return [
            'display_name' => $displayName,
            'display_name_bn' => $displayNameBn,
            'display_subtitle' => $displaySubtitle,
            'billing_name' => preg_match('/homeo|homoeo|medicine|\brx\b/i', $prefixEn) === 1
                ? $displayName
                : "Homeopathic Medicine ({$displayName})",
            'title_omitted' => false,
            'badge_label' => $displayName,
            'display_style' => $displayStyle,
        ];
    }

    /**
     * Build a sequential per-item disclosure map for a collection of prescription items or snapshot entries.
     *
     * @param  iterable<int, array<string, mixed>|object>  $items
     * @param  array<string, mixed>|null  $rxConfig
     * @return array<int|string, array<string, mixed>>
     */
    public function buildItemDisplayMap(
        iterable $items,
        ?array $rxConfig = null,
        string $overrideVisibility = self::OVERRIDE_AUTO,
        bool $allowShowOverride = true
    ): array {
        $config = $rxConfig ?? ClinicSetting::current()->getPrescriptionConfig();
        $hidePotencyConfig = array_key_exists('hide_secret_formula_potency', $config)
            ? (bool) $config['hide_secret_formula_potency']
            : true;

        $maskedSequence = 0;
        $map = [];

        foreach ($items as $index => $item) {
            $isPharma = $this->isPharmaceutical($item);
            $isMasked = $this->shouldMaskHomeopathicName($item, $config, $overrideVisibility, $allowShowOverride);
            $itemKey = data_get($item, 'id') ?? $index;

            if ($isMasked) {
                $maskedSequence++;
                $titles = $this->resolveFormulaDisplayTitle($item, $config, $maskedSequence);
                $potency = trim((string) (
                    data_get($item, 'medicine.potency')
                    ?? data_get($item, 'prescription_snapshot.potency')
                    ?? data_get($item, 'potency', '')
                ));

                $map[$itemKey] = [
                    'is_pharmaceutical' => false,
                    'is_masked' => true,
                    'hide_potency' => $hidePotencyConfig,
                    'display_name' => $titles['display_name'],
                    'display_name_bn' => $titles['display_name_bn'],
                    'display_subtitle' => $titles['display_subtitle'],
                    'billing_name' => $titles['billing_name'],
                    'title_omitted' => $titles['title_omitted'],
                    'badge_label' => $titles['badge_label'],
                    'display_style' => $titles['display_style'],
                    'visible_potency' => (! $hidePotencyConfig && $potency !== '') ? $potency : null,
                    'masked_sequence' => $maskedSequence,
                ];
            } else {
                $potency = trim((string) (
                    data_get($item, 'medicine.potency')
                    ?? data_get($item, 'prescription_snapshot.potency')
                    ?? data_get($item, 'potency', '')
                ));
                $medicineName = $isPharma
                    ? trim((string) (data_get($item, 'brand_name') ?? data_get($item, 'pharmaceutical.brand_name') ?? 'Medicine'))
                    : trim((string) (data_get($item, 'medicine.name') ?? data_get($item, 'prescription_snapshot.medicine_name') ?? data_get($item, 'medicine_name') ?? 'Remedy'));

                $map[$itemKey] = [
                    'is_pharmaceutical' => $isPharma,
                    'is_masked' => false,
                    'hide_potency' => false,
                    'display_name' => $medicineName,
                    'display_name_bn' => $medicineName,
                    'display_subtitle' => null,
                    'billing_name' => $isPharma
                        ? trim($medicineName.' '.(data_get($item, 'strength') ?? ''))
                        : trim($medicineName.($potency !== '' ? ' '.$potency : '')),
                    'title_omitted' => false,
                    'badge_label' => $medicineName,
                    'display_style' => null,
                    'visible_potency' => $potency !== '' ? $potency : null,
                    'masked_sequence' => null,
                ];
            }
        }

        return $map;
    }

    /**
     * Resolve display metadata for a single prescription item within its parent visit items collection.
     *
     * @param  Collection<int, mixed>|array<int, mixed>|null  $allItems
     * @param  array<string, mixed>|null  $rxConfig
     * @return array<string, mixed>
     */
    public function resolveSingleItemDisplay(
        array|object $item,
        Collection|array|null $allItems = null,
        ?array $rxConfig = null,
        string $overrideVisibility = self::OVERRIDE_AUTO,
        bool $allowShowOverride = true
    ): array {
        $config = $rxConfig ?? ClinicSetting::current()->getPrescriptionConfig();
        $items = $allItems ?? [$item];
        $map = $this->buildItemDisplayMap($items, $config, $overrideVisibility, $allowShowOverride);
        $key = data_get($item, 'id');

        if ($key !== null && isset($map[$key])) {
            return $map[$key];
        }

        $single = $this->buildItemDisplayMap([$item], $config, $overrideVisibility, $allowShowOverride);

        return reset($single) ?: [
            'is_pharmaceutical' => $this->isPharmaceutical($item),
            'is_masked' => false,
            'hide_potency' => false,
            'display_name' => 'Medicine',
            'display_subtitle' => null,
            'billing_name' => 'Medicine',
            'visible_potency' => null,
            'masked_sequence' => null,
        ];
    }

    /**
     * Sanitize a loaded Visit model (in memory only — never persisted) for unauthenticated public Digital Rx views/PDFs.
     * Strips medicine IDs, names, common_name, and optionally potency from masked Homeopathic items while preserving
     * Pharmaceutical items intact and blocking ?homeo_visibility=show.
     *
     * @param  array<string, mixed>|null  $rxConfig
     */
    public function sanitizeVisitForPublicDisplay(Visit $visit, ?array $rxConfig = null): Visit
    {
        $config = $rxConfig ?? ClinicSetting::current()->getPrescriptionConfig();
        $items = $visit->prescriptionItems ?? collect();
        $displayMap = $this->buildItemDisplayMap($items, $config, self::OVERRIDE_AUTO, false);

        foreach ($items as $index => $item) {
            $itemKey = $item->id ?? $index;
            $resolved = $displayMap[$itemKey] ?? null;
            if (! $resolved) {
                continue;
            }

            $item->setAttribute('disclosure_display', $resolved);

            if (! empty($resolved['is_masked'])) {
                $item->setAttribute('medicine_id', null);
                $item->setAttribute('medicine_name', $resolved['display_name']);
                $item->setAttribute('formula_label', $resolved['display_name']);
                $item->setAttribute('is_secret_formula', true);
                if (! empty($resolved['hide_potency'])) {
                    $item->setAttribute('potency', null);
                }
                $item->setRelation('medicine', null);

                $itemSnapshot = $item->getAttribute('prescription_snapshot');
                if (is_array($itemSnapshot)) {
                    $itemSnapshot['medicine_id'] = null;
                    $itemSnapshot['medicine_name'] = $resolved['display_name'];
                    $itemSnapshot['formula_label'] = $resolved['display_name'];
                    $itemSnapshot['is_secret_formula'] = true;
                    $itemSnapshot['display_name'] = $resolved['display_name'];
                    $itemSnapshot['display_subtitle'] = $resolved['display_subtitle'];
                    $itemSnapshot['title_omitted'] = ! empty($resolved['title_omitted']);
                    $itemSnapshot['badge_label'] = $resolved['badge_label'] ?? $resolved['display_name'];
                    if (! empty($resolved['hide_potency'])) {
                        $itemSnapshot['potency'] = null;
                    }
                    unset($itemSnapshot['common_name'], $itemSnapshot['catalog_instruction'], $itemSnapshot['formulation']);
                    $item->setAttribute('prescription_snapshot', $itemSnapshot);
                }
            }
        }

        $snapshot = $visit->prescription_snapshot;
        if (is_array($snapshot) && isset($snapshot['prescription_items']) && is_array($snapshot['prescription_items'])) {
            $snapshotMap = $this->buildItemDisplayMap($snapshot['prescription_items'], $config, self::OVERRIDE_AUTO, false);
            $maskedSnapshotItems = [];

            foreach ($snapshot['prescription_items'] as $idx => $snapItem) {
                if (! is_array($snapItem)) {
                    continue;
                }
                $key = $snapItem['id'] ?? $idx;
                $resolved = $snapshotMap[$key] ?? null;

                if ($resolved && ! empty($resolved['is_masked'])) {
                    $snapItem['medicine_id'] = null;
                    $snapItem['medicine_name'] = $resolved['display_name'];
                    $snapItem['formula_label'] = $resolved['display_name'];
                    $snapItem['is_secret_formula'] = true;
                    $snapItem['display_subtitle'] = $resolved['display_subtitle'];
                    if (! empty($resolved['hide_potency'])) {
                        $snapItem['potency'] = null;
                    }
                    unset($snapItem['common_name'], $snapItem['catalog_instruction']);
                }

                $maskedSnapshotItems[] = $snapItem;
            }

            $snapshot['prescription_items'] = $maskedSnapshotItems;
            $visit->setAttribute('prescription_snapshot', $snapshot);
        }

        return $visit;
    }
}
