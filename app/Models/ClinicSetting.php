<?php

namespace App\Models;

use App\Services\PrescriptionDisclosureService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class ClinicSetting extends Model
{
    use HasFactory, LogsActivity;

    /**
     * Canonical weekday display order starting Saturday.
     *
     * @var list<string>
     */
    public const array VISITING_DAYS = [
        'Saturday',
        'Sunday',
        'Monday',
        'Tuesday',
        'Wednesday',
        'Thursday',
        'Friday',
    ];

    protected $guarded = [];

    protected $casts = [
        'visiting_hours_schedule' => 'array',
        'prescription_config' => 'array',
        'patient_form_config' => 'array',
        'auto_deduct_inventory' => 'boolean',
        'default_consultation_fee' => 'decimal:2',
        'sms_config' => 'array',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logAll()->logOnlyDirty()->dontSubmitEmptyLogs();
    }

    public function isHomeopathyOnly(): bool
    {
        return ($this->practice_type ?? 'homeopathy') === 'homeopathy';
    }

    public function isGeneralPracticeOnly(): bool
    {
        return ($this->practice_type ?? 'homeopathy') === 'general_practice';
    }

    public function isDualPractice(): bool
    {
        return ($this->practice_type ?? 'homeopathy') === 'integrative_dual';
    }

    /**
     * @return array<string, array{label: string, visible: bool, required: bool, order: int, max_length?: int}>
     */
    public static function defaultPatientFormConfig(): array
    {
        return [
            'name' => ['label' => 'Patient Full Name', 'visible' => true, 'required' => true, 'order' => 1],
            'old_or_other_id' => ['label' => 'Old/Other ID', 'visible' => true, 'required' => false, 'order' => 2, 'max_length' => 50],
            'guardian_relationship' => ['label' => 'Relationship to Patient', 'visible' => true, 'required' => false, 'order' => 3],
            'guardian_name' => ['label' => 'Guardian / Primary Contact Name', 'visible' => true, 'required' => false, 'order' => 4],
            'gender' => ['label' => 'Gender', 'visible' => true, 'required' => true, 'order' => 5],
            'age_years' => ['label' => 'Years', 'visible' => true, 'required' => false, 'order' => 6],
            'age_months' => ['label' => 'Months', 'visible' => true, 'required' => false, 'order' => 6],
            'age_days' => ['label' => 'Days', 'visible' => true, 'required' => false, 'order' => 6],
            'dob' => ['label' => 'Date of Birth', 'visible' => true, 'required' => false, 'order' => 7],
            'phone' => ['label' => 'Mobile Phone Number', 'visible' => true, 'required' => false, 'order' => 8],
            'referred_by' => ['label' => 'Referred By', 'visible' => true, 'required' => false, 'order' => 9],
            'address' => ['label' => 'Residential Address / Village & Area', 'visible' => true, 'required' => false, 'order' => 10],
            'blood_group' => ['label' => 'Blood Group', 'visible' => true, 'required' => false, 'order' => 11],
            'known_allergies' => ['label' => 'Known Allergies / Sensitivities', 'visible' => true, 'required' => false, 'order' => 12],
            'medical_history' => ['label' => 'Medical History / অতীত চিকিৎসা ইতিহাস', 'visible' => true, 'required' => false, 'order' => 13],
            'reference_number' => ['label' => 'Reference Number', 'visible' => true, 'required' => false, 'order' => 14, 'max_length' => 100],
            'manual_last_visit_date' => ['label' => 'Last Visit Date (Migration) / শেষ সাক্ষাতের তারিখ', 'visible' => false, 'required' => false, 'order' => 15],
            'legacy_visits_count' => ['label' => 'Past Visits Count (Migration) / পূর্ববর্তী সাক্ষাতের সংখ্যা', 'visible' => false, 'required' => false, 'order' => 16],
        ];
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function defaultPatientRelationshipOptions(): array
    {
        return [
            ['value' => 'father', 'label' => 'Father'],
            ['value' => 'mother', 'label' => 'Mother'],
            ['value' => 'spouse', 'label' => 'Spouse'],
            ['value' => 'son', 'label' => 'Son'],
            ['value' => 'daughter', 'label' => 'Daughter'],
            ['value' => 'brother', 'label' => 'Brother'],
            ['value' => 'sister', 'label' => 'Sister'],
            ['value' => 'grandfather', 'label' => 'Grandfather'],
            ['value' => 'grandmother', 'label' => 'Grandmother'],
            ['value' => 'grandson', 'label' => 'Grandson'],
            ['value' => 'granddaughter', 'label' => 'Granddaughter'],
            ['value' => 'uncle', 'label' => 'Uncle'],
            ['value' => 'aunt', 'label' => 'Aunt'],
            ['value' => 'cousin', 'label' => 'Cousin'],
            ['value' => 'legal_guardian', 'label' => 'Legal guardian'],
            ['value' => 'caregiver', 'label' => 'Caregiver'],
            ['value' => 'friend', 'label' => 'Friend'],
            ['value' => 'neighbor', 'label' => 'Neighbor'],
        ];
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function currentPatientRelationshipOptions(): array
    {
        return static::query()->first()?->getPatientRelationshipOptions() ?? self::defaultPatientRelationshipOptions();
    }

    /**
     * @return array<string, list<string>>
     */
    public static function patientFormFieldOrderGroups(): array
    {
        return [
            'name' => ['name'],
            'old_or_other_id' => ['old_or_other_id'],
            'guardian_relationship' => ['guardian_relationship'],
            'guardian_name' => ['guardian_name'],
            'gender' => ['gender'],
            'age_years' => ['age_years', 'age_months', 'age_days'],
            'dob' => ['dob'],
            'phone' => ['phone'],
            'referred_by' => ['referred_by'],
            'address' => ['address'],
            'blood_group' => ['blood_group'],
            'known_allergies' => ['known_allergies'],
            'medical_history' => ['medical_history'],
            'reference_number' => ['reference_number'],
            'manual_last_visit_date' => ['manual_last_visit_date'],
            'legacy_visits_count' => ['legacy_visits_count'],
        ];
    }

    /**
     * @return list<array{key: string, name: string, label: string, visible: bool, is_core: bool, order: int}>
     */
    public static function defaultPatientFormSections(): array
    {
        return [
            [
                'key' => 'identity',
                'name' => 'Identity',
                'label' => 'Identity & Demographics',
                'visible' => true,
                'is_core' => true,
                'order' => 1,
            ],
            [
                'key' => 'medical_background',
                'name' => 'Medical background',
                'label' => 'Medical Background (চিকিৎসা ইতিহাস)',
                'visible' => true,
                'is_core' => false,
                'order' => 2,
            ],
            [
                'key' => 'contact',
                'name' => 'Contact',
                'label' => 'Contact & Residential Location',
                'visible' => true,
                'is_core' => false,
                'order' => 3,
            ],
            [
                'key' => 'legacy_migration',
                'name' => 'Legacy migration',
                'label' => 'Legacy Migration & Historical Records',
                'visible' => true,
                'is_core' => false,
                'order' => 4,
            ],
        ];
    }

    /**
     * @return list<array{key: string, name: string, label: string, visible: bool, is_core: bool, order: int}>
     */
    public static function currentPatientFormSections(): array
    {
        return static::query()->first()?->getPatientFormSections() ?? self::defaultPatientFormSections();
    }

    /**
     * @return list<array{key: string, name: string, label: string, visible: bool, is_core: bool, order: int}>
     */
    public function getPatientFormSections(): array
    {
        $defaults = self::defaultPatientFormSections();
        $storedSections = $this->patient_form_config['sections'] ?? null;

        if (! is_array($storedSections)) {
            return $defaults;
        }

        $defaultsByKey = collect($defaults)->keyBy('key')->all();
        $sections = [];

        foreach ($storedSections as $index => $stored) {
            if (! is_array($stored) || ! isset($stored['key']) || ! isset($defaultsByKey[$stored['key']])) {
                continue;
            }

            $key = $stored['key'];
            $default = $defaultsByKey[$key];

            $sections[] = [
                'key' => $key,
                'name' => $default['name'],
                'label' => is_string($stored['label'] ?? null) && trim($stored['label']) !== ''
                    ? trim($stored['label'])
                    : $default['label'],
                'visible' => $default['is_core'] ? true : (bool) ($stored['visible'] ?? $default['visible']),
                'is_core' => $default['is_core'],
                'order' => isset($stored['order']) ? (int) $stored['order'] : ($index + 1),
            ];
            unset($defaultsByKey[$key]);
        }

        $nextOrder = count($sections) + 1;
        foreach ($defaultsByKey as $remaining) {
            $remaining['order'] = $nextOrder++;
            $sections[] = $remaining;
        }

        usort($sections, fn (array $first, array $second): int => $first['order'] <=> $second['order']);

        foreach ($sections as $i => &$sec) {
            $sec['order'] = $i + 1;
        }
        unset($sec);

        return array_values($sections);
    }

    /**
     * @return list<string>
     */
    public static function patientFormSections(): array
    {
        $sections = static::currentPatientFormSections();

        return array_values(array_map(fn (array $section): string => $section['name'], $sections));
    }

    /**
     * @return array<string, string>
     */
    public static function patientFieldSections(): array
    {
        return [
            'name' => 'Identity',
            'old_or_other_id' => 'Identity',
            'reference_number' => 'Identity',
            'guardian_relationship' => 'Identity',
            'guardian_name' => 'Identity',
            'gender' => 'Identity',
            'age_years' => 'Identity',
            'age_months' => 'Identity',
            'age_days' => 'Identity',
            'dob' => 'Identity',
            'blood_group' => 'Medical background',
            'known_allergies' => 'Medical background',
            'medical_history' => 'Medical background',
            'phone' => 'Contact',
            'referred_by' => 'Contact',
            'address' => 'Contact',
            'manual_last_visit_date' => 'Legacy migration',
            'legacy_visits_count' => 'Legacy migration',
        ];
    }

    /**
     * @return array{mode: string, prefix: string, number_padding: int, allow_staff_override: bool, max_length: int}
     */
    public static function defaultOldOrOtherIdConfig(): array
    {
        return [
            'mode' => 'auto',
            'prefix' => 'OLD-',
            'number_padding' => 4,
            'allow_staff_override' => true,
            'max_length' => 50,
        ];
    }

    /**
     * @return array{mode: string, prefix: string, number_padding: int, allow_staff_override: bool, max_length: int}
     */
    public static function currentOldOrOtherIdConfig(): array
    {
        $settings = static::query()->first();
        $defaults = self::defaultOldOrOtherIdConfig();

        if (! $settings) {
            return $defaults;
        }

        $stored = $settings->patient_form_config['old_or_other_id_numbering']
            ?? $settings->patient_form_config['fields']['old_or_other_id']
            ?? [];

        return [
            'mode' => in_array($stored['mode'] ?? '', ['auto', 'manual'], true) ? $stored['mode'] : $defaults['mode'],
            'prefix' => array_key_exists('prefix', $stored) ? (string) $stored['prefix'] : $defaults['prefix'],
            'number_padding' => max(0, min(10, (int) ($stored['number_padding'] ?? $defaults['number_padding']))),
            'allow_staff_override' => (bool) ($stored['allow_staff_override'] ?? $defaults['allow_staff_override']),
            'max_length' => min(255, max(1, (int) ($stored['max_length'] ?? $defaults['max_length']))),
        ];
    }

    /**
     * @return array<string, array{label: string, visible: bool, required: bool, order: int, max_length?: int}>
     */
    public static function currentPatientFormConfig(): array
    {
        return static::query()->first()?->getPatientFormConfig() ?? self::defaultPatientFormConfig();
    }

    /**
     * @return array<string, array{label: string, visible: bool, required: bool, order: int, max_length?: int}>
     */
    public function getPatientFormConfig(): array
    {
        $defaults = self::defaultPatientFormConfig();
        $storedConfig = $this->patient_form_config ?? [];
        $savedConfig = $storedConfig['fields'] ?? $storedConfig;
        $config = [];

        foreach ($defaults as $key => $default) {
            $saved = $savedConfig[$key] ?? [];
            $config[$key] = [
                'label' => is_string($saved['label'] ?? null) && trim($saved['label']) !== ''
                    ? trim($saved['label'])
                    : $default['label'],
                'visible' => in_array($key, ['name', 'gender'], true) ? true : (bool) ($saved['visible'] ?? $default['visible']),
                'required' => in_array($key, ['name', 'gender'], true) ? true : (bool) ($saved['required'] ?? $default['required']),
                'order' => max(1, (int) ($saved['order'] ?? $default['order'])),
            ];

            if ($key === 'reference_number' || $key === 'old_or_other_id') {
                $maxLen = $saved['max_length'] ?? ($storedConfig['old_or_other_id_numbering']['max_length'] ?? $default['max_length']);
                $config[$key]['max_length'] = min(255, max(1, (int) $maxLen));
            }

            if ($key === 'guardian_name' && $config[$key]['label'] === 'Contact Name') {
                $config[$key]['label'] = $default['label'];
            }
        }

        return $config;
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public function getPatientRelationshipOptions(): array
    {
        $storedOptions = $this->patient_form_config['relationships'] ?? null;

        if (! is_array($storedOptions)) {
            return self::defaultPatientRelationshipOptions();
        }

        return array_values(array_filter(array_map(
            fn (mixed $option): ?array => is_array($option) && isset($option['value'], $option['label'])
                ? [
                    'value' => (string) $option['value'],
                    'label' => (string) $option['label'],
                ]
                : null,
            $storedOptions,
        )));
    }

    /**
     * Default prescription pad configuration options.
     *
     * @return array<string, mixed>
     */
    public static function defaultPrescriptionConfig(): array
    {
        return [
            'timing_options' => [
                ['key' => 'morning', 'label_en' => 'Morning', 'label_bn' => 'সকাল'],
                ['key' => 'noon', 'label_en' => 'Noon', 'label_bn' => 'দুপুর'],
                ['key' => 'afternoon', 'label_en' => 'Afternoon', 'label_bn' => 'বিকাল'],
                ['key' => 'night', 'label_en' => 'Night', 'label_bn' => 'রাত'],
                ['key' => 'bedtime', 'label_en' => 'Bedtime', 'label_bn' => 'ঘুমানোর পূর্বে'],
                ['key' => 'as_needed', 'label_en' => 'As needed (SOS)', 'label_bn' => 'প্রয়োজনমতো (SOS)'],
            ],
            'dose_units' => [
                ['key' => 'drops', 'label_en' => 'Drops', 'label_bn' => 'ফোটা'],
                ['key' => 'pills', 'label_en' => 'Pills', 'label_bn' => 'বটিকা'],
                ['key' => 'tablets', 'label_en' => 'Tablets', 'label_bn' => 'ট্যাবলেট'],
                ['key' => 'capsules', 'label_en' => 'Capsules', 'label_bn' => 'ক্যাপসুল'],
                ['key' => 'powder', 'label_en' => 'Powder', 'label_bn' => 'পুরিয়া'],
                ['key' => 'spoon', 'label_en' => 'Spoon / Tsp', 'label_bn' => 'চামচ'],
                ['key' => 'ml', 'label_en' => 'ml', 'label_bn' => 'মিলি'],
                ['key' => 'globules', 'label_en' => 'Globules', 'label_bn' => 'গ্লোবিউলস'],
                ['key' => 'sachets', 'label_en' => 'Sachets', 'label_bn' => 'স্যাচেট'],
                ['key' => 'puffs', 'label_en' => 'Puffs (Inhaler)', 'label_bn' => 'পাফ (ইনহেলার)'],
            ],
            'meal_relations' => [
                ['key' => 'before', 'label_en' => 'Before meal', 'label_bn' => 'খাবার আগে (Before)'],
                ['key' => 'after', 'label_en' => 'After meal', 'label_bn' => 'খাবার পরে (After)'],
                ['key' => 'with', 'label_en' => 'With meal', 'label_bn' => 'খাবারের সাথে'],
                ['key' => 'empty_stomach', 'label_en' => 'Empty stomach', 'label_bn' => 'খালি পেটে'],
                ['key' => '30_min_before', 'label_en' => '30 min before meal', 'label_bn' => 'খাবারের ৩০ মিনিট পূর্বে'],
                ['key' => '1_hr_after', 'label_en' => '1 hour after meal', 'label_bn' => 'খাবারের ১ ঘন্টা পরে'],
            ],
            'dilution_instructions' => [
                '১০ ঝাঁকিসহ আধা কাপ পানির সাথে খাবেন (with half a cup of water, 10 succussions)',
                'খাবার আগে শিশি ১০ বার ঝাঁকিয়ে নিবেন (shake bottle 10 times before taking)',
                'with half a cup of water (আধা কাপ পানির সাথে মিশিয়ে)',
                'directly on tongue (জিহ্বায় সরাসরি ৩-৫ ফোটা)',
                'chew or dissolve in mouth (চুষে খাবেন / বটিকা)',
                'with lukewarm water (কুসুম গরম পানির সাথে)',
                'empty stomach in the morning (সকালে বাসি/খালি পেটে)',
                'চিনির বড়িতে করে সেব্য (on medicated cane sugar globules)',
            ],
            'duration_presets' => [3, 5, 7, 10, 14, 15, 21, 30],
            'default_duration_days' => 7,
            'default_duration_mode' => 'days',
            'allow_continue_duration' => true,
            'continue_label_en' => 'Continue',
            'continue_label_bn' => 'চলবে',
            'default_dose_qty' => 5,
            'default_dose_unit' => 'drops',
            'pre_printed_top_margin_mm' => 38,
            'homeo_print_mode' => PrescriptionDisclosureService::MODE_PER_ITEM_MENTION,
            'secret_display_style' => PrescriptionDisclosureService::STYLE_SMART_FORM,
            'secret_formula_label_en' => 'Homoeo Rx',
            'secret_formula_label_bn' => '',
            'hide_secret_formula_potency' => true,
            'amendment_reason_min_length' => 10,
            'amendment_reason_max_length' => 2000,
            'dilution_instruction_aliases' => [],
            'print_font_sizes' => self::defaultPrintFontSizes(),
        ];
    }

    /**
     * Get prescription configuration with defaults merged.
     *
     * @return array<string, mixed>
     */
    public function getPrescriptionConfig(): array
    {
        $defaults = self::defaultPrescriptionConfig();
        $stored = $this->prescription_config;

        if (empty($stored) || ! is_array($stored)) {
            return $defaults;
        }

        $rawLabelEn = filled($stored['secret_formula_label_en'] ?? null)
            ? trim((string) $stored['secret_formula_label_en'])
            : $defaults['secret_formula_label_en'];
        if ($rawLabelEn === 'Mixed Homeopathic Formula') {
            $rawLabelEn = $defaults['secret_formula_label_en'];
        }

        $rawLabelBn = array_key_exists('secret_formula_label_bn', $stored)
            ? trim((string) ($stored['secret_formula_label_bn'] ?? ''))
            : $defaults['secret_formula_label_bn'];
        if ($rawLabelBn === 'চেম্বার মিশ্র ফর্মুলা (বোতল)') {
            $rawLabelBn = $defaults['secret_formula_label_bn'];
        }

        $amendmentMinLength = array_key_exists('amendment_reason_min_length', $stored)
            && $stored['amendment_reason_min_length'] !== null
            && $stored['amendment_reason_min_length'] !== ''
            ? max(0, min(500, (int) $stored['amendment_reason_min_length']))
            : $defaults['amendment_reason_min_length'];

        $amendmentMaxLength = array_key_exists('amendment_reason_max_length', $stored)
            && $stored['amendment_reason_max_length'] !== null
            && $stored['amendment_reason_max_length'] !== ''
            ? max(20, min(5000, (int) $stored['amendment_reason_max_length']))
            : $defaults['amendment_reason_max_length'];

        if ($amendmentMaxLength < $amendmentMinLength) {
            $amendmentMaxLength = max(20, $amendmentMinLength);
        }

        $resolvedDilutions = ! empty($stored['dilution_instructions']) ? $stored['dilution_instructions'] : $defaults['dilution_instructions'];

        return [
            'timing_options' => ! empty($stored['timing_options']) ? $stored['timing_options'] : $defaults['timing_options'],
            'dose_units' => ! empty($stored['dose_units']) ? $stored['dose_units'] : $defaults['dose_units'],
            'meal_relations' => ! empty($stored['meal_relations']) ? $stored['meal_relations'] : $defaults['meal_relations'],
            'dilution_instructions' => $resolvedDilutions,
            'dilution_instruction_aliases' => self::normalizeDilutionAliases(
                $stored['dilution_instruction_aliases'] ?? [],
                $resolvedDilutions,
            ),
            'duration_presets' => ! empty($stored['duration_presets']) ? $stored['duration_presets'] : $defaults['duration_presets'],
            'default_duration_days' => $stored['default_duration_days'] ?? $defaults['default_duration_days'],
            'default_duration_mode' => in_array(($stored['default_duration_mode'] ?? null), ['days', 'continue'], true)
                ? $stored['default_duration_mode']
                : $defaults['default_duration_mode'],
            'allow_continue_duration' => array_key_exists('allow_continue_duration', $stored)
                ? (bool) $stored['allow_continue_duration']
                : $defaults['allow_continue_duration'],
            'continue_label_en' => filled($stored['continue_label_en'] ?? null)
                ? (string) $stored['continue_label_en']
                : $defaults['continue_label_en'],
            'continue_label_bn' => array_key_exists('continue_label_bn', $stored)
                ? (string) ($stored['continue_label_bn'] ?? '')
                : $defaults['continue_label_bn'],
            'default_dose_qty' => $stored['default_dose_qty'] ?? $defaults['default_dose_qty'],
            'default_dose_unit' => $stored['default_dose_unit'] ?? $defaults['default_dose_unit'],
            'pre_printed_top_margin_mm' => max(10, min(90, (int) ($stored['pre_printed_top_margin_mm'] ?? $defaults['pre_printed_top_margin_mm']))),
            'homeo_print_mode' => in_array(($stored['homeo_print_mode'] ?? null), PrescriptionDisclosureService::validModes(), true)
                ? $stored['homeo_print_mode']
                : $defaults['homeo_print_mode'],
            'secret_display_style' => in_array(($stored['secret_display_style'] ?? null), PrescriptionDisclosureService::validDisplayStyles(), true)
                ? $stored['secret_display_style']
                : $defaults['secret_display_style'],
            'secret_formula_label_en' => $rawLabelEn,
            'secret_formula_label_bn' => $rawLabelBn,
            'hide_secret_formula_potency' => array_key_exists('hide_secret_formula_potency', $stored)
                ? (bool) $stored['hide_secret_formula_potency']
                : $defaults['hide_secret_formula_potency'],
            'amendment_reason_min_length' => $amendmentMinLength,
            'amendment_reason_max_length' => $amendmentMaxLength,
            'print_font_sizes' => self::normalizePrintFontSizes($stored['print_font_sizes'] ?? null),
        ];
    }

    /**
     * Normalize an instruction string for case/whitespace/punctuation-insensitive matching.
     */
    public static function normalizeDilutionKey(string $value): string
    {
        $collapsed = (string) preg_replace('/\s+/u', ' ', trim($value));
        $stripped = rtrim($collapsed, ".,;:\u{0964} ");

        return mb_strtolower($stripped, 'UTF-8');
    }

    /**
     * Strip parenthetical bilingual/helper suffixes to extract the base phrase.
     */
    public static function stripDilutionParenthetical(string $value): string
    {
        $withoutParens = (string) preg_replace('/\([^)]*\)/u', ' ', $value);

        return self::normalizeDilutionKey($withoutParens);
    }

    /**
     * Sanitize stored instruction rename aliases against the active template list.
     *
     * @param  array<int, mixed>  $validInstructions
     * @return array<string, string>
     */
    public static function normalizeDilutionAliases(mixed $rawAliases, array $validInstructions): array
    {
        if (! is_array($rawAliases) || empty($rawAliases)) {
            return [];
        }

        $validByNorm = [];
        foreach ($validInstructions as $inst) {
            if (! is_string($inst)) {
                continue;
            }
            $trimmed = trim($inst);
            if ($trimmed === '') {
                continue;
            }
            $validByNorm[self::normalizeDilutionKey($trimmed)] = $trimmed;
        }

        if ($validByNorm === []) {
            return [];
        }

        $rawMap = [];
        foreach ($rawAliases as $oldKey => $newTarget) {
            if (! is_string($oldKey) || ! is_string($newTarget)) {
                continue;
            }
            $normOld = self::normalizeDilutionKey($oldKey);
            $trimmedTarget = trim($newTarget);
            if ($normOld === '' || $trimmedTarget === '') {
                continue;
            }
            $rawMap[$normOld] = $trimmedTarget;
        }

        $resolved = [];
        foreach ($rawMap as $normOld => $target) {
            $cursor = $target;
            $visited = [$normOld => true];

            for ($hop = 0; $hop < 8; $hop++) {
                $normCursor = self::normalizeDilutionKey($cursor);
                if (isset($validByNorm[$normCursor])) {
                    $canonical = $validByNorm[$normCursor];
                    if ($normOld !== self::normalizeDilutionKey($canonical)) {
                        $resolved[$normOld] = $canonical;
                    }
                    break;
                }
                if (! isset($rawMap[$normCursor]) || isset($visited[$normCursor])) {
                    break;
                }
                $visited[$normCursor] = true;
                $cursor = $rawMap[$normCursor];
            }
        }

        return $resolved;
    }

    /**
     * Merge preserved, submitted, and in-place instruction edits into canonical rename aliases.
     *
     * @param  array<string, mixed>  $existingAliases
     * @param  array<int, mixed>  $oldInstructions
     * @param  array<int, mixed>  $newInstructions
     * @param  array<string, mixed>  $submittedAliases
     * @return array<string, string>
     */
    public static function mergeDilutionAliases(
        array $existingAliases,
        array $oldInstructions,
        array $newInstructions,
        array $submittedAliases = [],
    ): array {
        $combined = [];

        foreach ($existingAliases as $k => $v) {
            if (is_string($k) && is_string($v)) {
                $combined[self::normalizeDilutionKey($k)] = trim($v);
            }
        }

        foreach ($submittedAliases as $k => $v) {
            if (is_string($k) && is_string($v)) {
                $combined[self::normalizeDilutionKey($k)] = trim($v);
            }
        }

        if (count($oldInstructions) === count($newInstructions)) {
            $newNormSet = [];
            foreach ($newInstructions as $inst) {
                if (is_string($inst) && trim($inst) !== '') {
                    $newNormSet[self::normalizeDilutionKey($inst)] = true;
                }
            }

            foreach ($oldInstructions as $idx => $oldText) {
                $newText = $newInstructions[$idx] ?? null;
                if (! is_string($oldText) || ! is_string($newText)) {
                    continue;
                }
                $oldTrimmed = trim($oldText);
                $newTrimmed = trim($newText);
                $oldNorm = self::normalizeDilutionKey($oldTrimmed);
                $newNorm = self::normalizeDilutionKey($newTrimmed);

                if ($oldNorm !== '' && $newNorm !== '' && $oldNorm !== $newNorm && ! isset($newNormSet[$oldNorm])) {
                    $combined[$oldNorm] = $newTrimmed;
                    $oldBase = self::stripDilutionParenthetical($oldTrimmed);
                    if ($oldBase !== '' && ! isset($newNormSet[$oldBase]) && ! isset($combined[$oldBase])) {
                        $combined[$oldBase] = $newTrimmed;
                    }
                }
            }
        }

        return self::normalizeDilutionAliases($combined, $newInstructions);
    }

    /**
     * Resolve a stored prescription dilution instruction against current clinic templates.
     *
     * @param  array<string, mixed>  $config
     */
    public static function resolveDilutionInstruction(?string $rawInstruction, array $config = []): string
    {
        $trimmed = trim((string) $rawInstruction);
        if ($trimmed === '') {
            return '';
        }

        $candidates = [];
        foreach ($config['dilution_instructions'] ?? [] as $inst) {
            if (! is_string($inst)) {
                continue;
            }
            $candidate = trim($inst);
            if ($candidate !== '') {
                $candidates[] = $candidate;
            }
        }

        if ($candidates === []) {
            return $trimmed;
        }

        $normRaw = self::normalizeDilutionKey($trimmed);
        $candidateByNorm = [];
        foreach ($candidates as $candidate) {
            $normCand = self::normalizeDilutionKey($candidate);
            if ($normCand === $normRaw) {
                return $candidate;
            }
            $candidateByNorm[$normCand] = $candidate;
        }

        $aliases = self::normalizeDilutionAliases($config['dilution_instruction_aliases'] ?? [], $candidates);
        if (isset($aliases[$normRaw])) {
            return $aliases[$normRaw];
        }

        $rawBase = self::stripDilutionParenthetical($trimmed);
        if ($rawBase !== '') {
            if (isset($aliases[$rawBase])) {
                return $aliases[$rawBase];
            }

            $baseMatches = [];
            foreach ($candidates as $candidate) {
                if (self::stripDilutionParenthetical($candidate) === $rawBase) {
                    $baseMatches[] = $candidate;
                }
            }

            if (count($baseMatches) === 1) {
                return $baseMatches[0];
            }

            if (count($baseMatches) > 1 && ! str_contains($trimmed, '(')) {
                $prefixMatches = array_values(array_filter(
                    $baseMatches,
                    fn (string $cand): bool => str_starts_with(self::normalizeDilutionKey($cand), $normRaw.' (')
                        || str_starts_with(self::normalizeDilutionKey($cand), $normRaw),
                ));
                if (count($prefixMatches) === 1) {
                    return $prefixMatches[0];
                }
            }
        }

        return $trimmed;
    }

    /**
     * Resolve bilingual Continue/Ongoing labels, keeping clinic configuration live across edits.
     *
     * @param  array<string, mixed>  $config
     * @return array{en: string, bn: string}
     */
    public static function resolveContinueDurationLabels(?string $itemLabelEn, ?string $itemLabelBn, array $config = []): array
    {
        $hasConfigEn = array_key_exists('continue_label_en', $config) && filled($config['continue_label_en']);
        $hasConfigBn = array_key_exists('continue_label_bn', $config);

        $en = $hasConfigEn
            ? trim((string) $config['continue_label_en'])
            : (trim((string) $itemLabelEn) ?: 'Continue');

        $bn = $hasConfigBn
            ? trim((string) ($config['continue_label_bn'] ?? ''))
            : trim((string) ($itemLabelBn ?? ''));

        return [
            'en' => $en !== '' ? $en : 'Continue',
            'bn' => $bn,
        ];
    }

    /**
     * Authoritative section-wise print font size definitions & safe bounds (px).
     *
     * @return array<string, array<string, array{min: float|int, max: float|int, step: float|int, default: float|int}>>
     */
    public static function printFontSizeBounds(): array
    {
        return [
            'prescription_pdf' => [
                'header_title_px' => ['min' => 12, 'max' => 26, 'step' => 1, 'default' => 17],
                'header_meta_px' => ['min' => 8, 'max' => 16, 'step' => 0.5, 'default' => 10],
                'patient_vitals_px' => ['min' => 8, 'max' => 16, 'step' => 0.5, 'default' => 10.5],
                'section_heading_px' => ['min' => 9, 'max' => 18, 'step' => 0.5, 'default' => 11.5],
                'clinical_body_px' => ['min' => 8, 'max' => 16, 'step' => 0.5, 'default' => 10.5],
                'rx_medicine_px' => ['min' => 10, 'max' => 20, 'step' => 0.5, 'default' => 12],
                'rx_directions_px' => ['min' => 8, 'max' => 17, 'step' => 0.5, 'default' => 10.5],
                'guidance_footer_px' => ['min' => 8, 'max' => 15, 'step' => 0.5, 'default' => 10],
            ],
            'invoice_a4' => [
                'header_title_px' => ['min' => 14, 'max' => 30, 'step' => 1, 'default' => 20],
                'header_meta_px' => ['min' => 9, 'max' => 18, 'step' => 0.5, 'default' => 12],
                'party_details_px' => ['min' => 9, 'max' => 18, 'step' => 0.5, 'default' => 12],
                'items_table_px' => ['min' => 9, 'max' => 18, 'step' => 0.5, 'default' => 12],
                'totals_summary_px' => ['min' => 10, 'max' => 20, 'step' => 0.5, 'default' => 12],
                'footer_px' => ['min' => 8, 'max' => 16, 'step' => 0.5, 'default' => 12],
            ],
            'pos_80mm' => [
                'header_px' => ['min' => 11, 'max' => 20, 'step' => 0.5, 'default' => 14],
                'metadata_px' => ['min' => 8, 'max' => 15, 'step' => 0.5, 'default' => 10.5],
                'items_px' => ['min' => 8, 'max' => 16, 'step' => 0.5, 'default' => 11],
                'totals_px' => ['min' => 9, 'max' => 17, 'step' => 0.5, 'default' => 11],
                'footer_px' => ['min' => 8, 'max' => 14, 'step' => 0.5, 'default' => 10],
            ],
        ];
    }

    /**
     * Default section-wise font sizes across prescription and billing print layouts.
     *
     * @return array<string, array<string, float|int>>
     */
    public static function defaultPrintFontSizes(): array
    {
        $defaults = [];
        foreach (self::printFontSizeBounds() as $group => $fields) {
            foreach ($fields as $key => $spec) {
                $defaults[$group][$key] = $spec['default'];
            }
        }

        return $defaults;
    }

    /**
     * Clamp and normalize section-wise print font sizes with baseline fallbacks.
     *
     * @param  array<string, mixed>|null  $base
     * @return array<string, array<string, float|int>>
     */
    public static function normalizePrintFontSizes(mixed $raw, ?array $base = null): array
    {
        $fallbackGroups = is_array($base) && $base !== []
            ? $base
            : self::defaultPrintFontSizes();
        $sourceGroups = is_array($raw) ? $raw : [];
        $normalized = [];

        foreach (self::printFontSizeBounds() as $group => $fields) {
            $sourceGroup = is_array($sourceGroups[$group] ?? null) ? $sourceGroups[$group] : [];
            $fallbackGroup = is_array($fallbackGroups[$group] ?? null) ? $fallbackGroups[$group] : [];

            foreach ($fields as $key => $spec) {
                $fallbackVal = is_numeric($fallbackGroup[$key] ?? null)
                    ? (float) $fallbackGroup[$key]
                    : (float) $spec['default'];
                $candidate = $sourceGroup[$key] ?? $fallbackVal;
                $numeric = is_numeric($candidate) ? (float) $candidate : (float) $spec['default'];
                $clamped = max((float) $spec['min'], min((float) $spec['max'], $numeric));
                $step = (float) $spec['step'];

                if ($step > 0 && $step < 1) {
                    $rounded = round($clamped / $step) * $step;
                    $rounded = round($rounded, 1);
                } else {
                    $rounded = round($clamped, 0);
                }

                $normalized[$group][$key] = fmod($rounded, 1.0) === 0.0
                    ? (int) $rounded
                    : $rounded;
            }
        }

        return $normalized;
    }

    /**
     * Retrieve normalized section-wise print font sizes for this clinic setting.
     *
     * @return array<string, array<string, float|int>>
     */
    public function getPrintFontSizes(): array
    {
        return $this->getPrescriptionConfig()['print_font_sizes'] ?? self::defaultPrintFontSizes();
    }

    public static function publicImageDataUri(?string $path): ?string
    {
        if (empty($path) || ! Storage::disk('public')->exists($path)) {
            return null;
        }

        $content = Storage::disk('public')->get($path);
        $mime = Storage::disk('public')->mimeType($path) ?: 'image/png';

        return 'data:'.$mime.';base64,'.base64_encode($content);
    }

    /**
     * Default SMS and communication gateway configuration.
     *
     * @return array<string, mixed>
     */
    public static function defaultSmsConfig(): array
    {
        return [
            'sms_enabled' => false,
            'sms_provider' => 'log',
            'api_url' => '',
            'api_key' => '',
            'sender_id' => 'RemediQ',
            'auto_sms_appointments' => true,
            'auto_sms_queue' => true,
            'auto_sms_prescriptions' => false,
            'templates' => [
                'appointment_confirmed' => 'Dear {patient_name}, your appointment with {doctor_name} at {clinic_name} is confirmed for {date} at {time}. Helpline: {phone}',
                'queue_token_issued' => 'Token {token_code} issued for {patient_name} at {clinic_name}. Assigned to {doctor_name} ({service_room}). Please watch waiting room display.',
                'prescription_ready' => 'Dear {patient_name}, your digital prescription from {clinic_name} by {doctor_name} is ready. View online: {prescription_url}',
                'whatsapp_prescription' => "Dear {patient_name},\n\nHere is your Digital Prescription from {clinic_name} prescribed by {doctor_name} on {date}:\n👉 View & Download: {prescription_url}\n\nFor any query, contact our clinic at {phone}.\n\n— {clinic_name}",
            ],
        ];
    }

    /**
     * Normalize stored visiting hours JSON (supporting both legacy and mode/days formats).
     *
     * @param  array<mixed>|null  $scheduleRaw
     * @return array{mode: string, days: array<string, list<array{from: string, to: string}>>}
     */
    public static function normalizeVisitingHoursSchedule(?array $scheduleRaw): array
    {
        $days = array_fill_keys(self::VISITING_DAYS, []);

        if (empty($scheduleRaw)) {
            return [
                'mode' => 'no_hours',
                'days' => $days,
            ];
        }

        // Legacy list-of-day-rows format
        if (isset($scheduleRaw[0]) && is_array($scheduleRaw[0]) && array_key_exists('day', $scheduleRaw[0])) {
            foreach ($scheduleRaw as $row) {
                $day = $row['day'] ?? null;
                if (! is_string($day) || ! array_key_exists($day, $days)) {
                    continue;
                }

                $isClosed = (isset($row['open']) && ! $row['open']) || ! empty($row['is_closed']);
                if ($isClosed) {
                    $days[$day] = [];

                    continue;
                }

                $slots = [];
                if (! empty($row['morning_from']) && ! empty($row['morning_to'])) {
                    $slots[] = ['from' => (string) $row['morning_from'], 'to' => (string) $row['morning_to']];
                }
                if (! empty($row['evening_from']) && ! empty($row['evening_to'])) {
                    $slots[] = ['from' => (string) $row['evening_from'], 'to' => (string) $row['evening_to']];
                }
                $days[$day] = $slots;
            }

            return [
                'mode' => 'selected_hours',
                'days' => $days,
            ];
        }

        $allowedModes = ['no_hours', 'always_open', 'permanently_closed', 'temporarily_closed', 'selected_hours'];
        $rawMode = $scheduleRaw['mode'] ?? 'no_hours';
        $mode = in_array($rawMode, $allowedModes, true) ? $rawMode : 'no_hours';

        $rawDays = is_array($scheduleRaw['days'] ?? null) ? $scheduleRaw['days'] : [];
        foreach (self::VISITING_DAYS as $day) {
            $rawSlots = $rawDays[$day] ?? [];
            if (! is_array($rawSlots)) {
                continue;
            }

            $validSlots = [];
            foreach ($rawSlots as $slot) {
                if (! is_array($slot)) {
                    continue;
                }
                $from = trim((string) ($slot['from'] ?? ''));
                $to = trim((string) ($slot['to'] ?? ''));
                if ($from !== '' && $to !== '') {
                    $validSlots[] = ['from' => $from, 'to' => $to];
                }
            }
            $days[$day] = $validSlots;
        }

        return [
            'mode' => $mode,
            'days' => $days,
        ];
    }

    /**
     * Get this clinic setting's normalized visiting hours schedule.
     *
     * @return array{mode: string, days: array<string, list<array{from: string, to: string}>>}
     */
    public function normalizedVisitingHoursSchedule(): array
    {
        return self::normalizeVisitingHoursSchedule($this->visiting_hours_schedule);
    }

    /**
     * Format a human-readable visiting hours summary from the structured schedule.
     */
    public function formatVisitingHoursSummary(string $locale = 'en'): ?string
    {
        $schedule = $this->normalizedVisitingHoursSchedule();
        $mode = $schedule['mode'];
        $isBn = $locale === 'bn';

        return match ($mode) {
            'always_open' => $isBn ? 'সর্বদা খোলা (২৪ ঘণ্টা)' : 'Always Open (24/7)',
            'permanently_closed' => $isBn ? 'স্থায়ীভাবে বন্ধ' : 'Permanently Closed',
            'temporarily_closed' => $isBn ? 'সাময়িকভাবে বন্ধ' : 'Temporarily Closed',
            'selected_hours' => $this->formatSelectedDaysSummary($schedule['days'], $isBn),
            default => null,
        };
    }

    /**
     * Group consecutive days with matching hours into concise summary lines.
     *
     * @param  array<string, list<array{from: string, to: string}>>  $days
     */
    private function formatSelectedDaysSummary(array $days, bool $isBn): string
    {
        $dayLabelsBn = [
            'Saturday' => 'শনিবার',
            'Sunday' => 'রবিবার',
            'Monday' => 'সোমবার',
            'Tuesday' => 'মঙ্গলবার',
            'Wednesday' => 'বুধবার',
            'Thursday' => 'বৃহস্পতিবার',
            'Friday' => 'শুক্রবার',
        ];

        $formatTime = static function (string $time): string {
            try {
                return Carbon::parse($time)->format('g:i A');
            } catch (\Throwable) {
                return $time;
            }
        };

        $groups = [];
        foreach (self::VISITING_DAYS as $day) {
            $slots = $days[$day] ?? [];
            $signature = empty($slots)
                ? 'CLOSED'
                : collect($slots)
                    ->map(fn (array $slot): string => $formatTime($slot['from']).' - '.$formatTime($slot['to']))
                    ->implode(', ');

            $lastIndex = count($groups) - 1;
            if ($lastIndex >= 0 && $groups[$lastIndex]['signature'] === $signature) {
                $groups[$lastIndex]['end'] = $day;
            } else {
                $groups[] = [
                    'start' => $day,
                    'end' => $day,
                    'signature' => $signature,
                ];
            }
        }

        return collect($groups)->map(function (array $group) use ($dayLabelsBn, $isBn): string {
            $startLabel = $isBn ? ($dayLabelsBn[$group['start']] ?? $group['start']) : $group['start'];
            $endLabel = $isBn ? ($dayLabelsBn[$group['end']] ?? $group['end']) : $group['end'];
            $dayRange = $group['start'] === $group['end'] ? $startLabel : "{$startLabel} - {$endLabel}";
            $hoursText = $group['signature'] === 'CLOSED'
                ? ($isBn ? 'বন্ধ' : 'Closed')
                : $group['signature'];

            return "{$dayRange}: {$hoursText}";
        })->implode("\n");
    }

    /**
     * Get SMS configuration with defaults merged.
     *
     * @return array<string, mixed>
     */
    public function getSmsConfig(): array
    {
        $defaults = self::defaultSmsConfig();
        $stored = $this->sms_config;

        if (empty($stored) || ! is_array($stored)) {
            return $defaults;
        }

        return array_replace_recursive($defaults, $stored);
    }
}
