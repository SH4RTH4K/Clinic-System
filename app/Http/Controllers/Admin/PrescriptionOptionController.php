<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ImportPrescriptionOptionsRequest;
use App\Http\Requests\Admin\UpdatePrescriptionOptionsRequest;
use App\Models\ClinicSetting;
use App\Services\Admin\CsvDataTransferService;
use App\Services\PrescriptionDisclosureService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

class PrescriptionOptionController extends Controller
{
    public function edit(): Response
    {
        $settings = ClinicSetting::first();
        $config = $settings ? $settings->getPrescriptionConfig() : ClinicSetting::defaultPrescriptionConfig();

        $kpis = [
            'total_timings' => count($config['timing_options'] ?? []),
            'total_dose_units' => count($config['dose_units'] ?? []),
            'total_meal_relations' => count($config['meal_relations'] ?? []),
            'total_instructions' => count($config['dilution_instructions'] ?? []),
            'total_duration_presets' => count($config['duration_presets'] ?? []),
            'default_duration_days' => $config['default_duration_days'] ?? 7,
            'default_duration_mode' => $config['default_duration_mode'] ?? 'days',
            'allow_continue_duration' => (bool) ($config['allow_continue_duration'] ?? true),
            'continue_label_en' => $config['continue_label_en'] ?? 'Continue',
            'continue_label_bn' => $config['continue_label_bn'] ?? 'চলবে',
            'default_dose_unit' => $config['default_dose_unit'] ?? 'drops',
            'homeo_print_mode' => $config['homeo_print_mode'] ?? 'per_item_mention',
            'secret_display_style' => $config['secret_display_style'] ?? 'smart_form',
            'hide_secret_formula_potency' => (bool) ($config['hide_secret_formula_potency'] ?? true),
            'amendment_reason_min_length' => (int) ($config['amendment_reason_min_length'] ?? 10),
            'amendment_reason_max_length' => (int) ($config['amendment_reason_max_length'] ?? 2000),
        ];

        return Inertia::render('Admin/PrescriptionOptions/Edit', [
            'config' => $config,
            'kpis' => $kpis,
            'practiceType' => $settings?->practice_type ?? 'homeopathy',
        ]);
    }

    public function update(UpdatePrescriptionOptionsRequest $request)
    {
        $settings = ClinicSetting::first();
        $existingConfig = $settings?->getPrescriptionConfig() ?? ClinicSetting::defaultPrescriptionConfig();
        $validatedInput = $request->validated();
        if (($validatedInput['default_duration_mode'] ?? null) === 'continue' && ! array_key_exists('default_duration_days', $validatedInput)) {
            $validatedInput['default_duration_days'] = $existingConfig['default_duration_days'] ?? 7;
        }
        if (array_key_exists('default_duration_days', $validatedInput) && $validatedInput['default_duration_days'] === null) {
            $validatedInput['default_duration_days'] = $existingConfig['default_duration_days'] ?? 7;
        }
        if (array_key_exists('continue_label_en', $validatedInput) && blank($validatedInput['continue_label_en'])) {
            $validatedInput['continue_label_en'] = 'Continue';
        }
        if (array_key_exists('secret_formula_label_en', $validatedInput) && blank($validatedInput['secret_formula_label_en'])) {
            $validatedInput['secret_formula_label_en'] = 'Homoeo Rx';
        }
        if (array_key_exists('secret_formula_label_bn', $validatedInput)) {
            $validatedInput['secret_formula_label_bn'] = trim((string) ($validatedInput['secret_formula_label_bn'] ?? ''));
        }
        if (array_key_exists('amendment_reason_min_length', $validatedInput) && $validatedInput['amendment_reason_min_length'] === null) {
            $validatedInput['amendment_reason_min_length'] = $existingConfig['amendment_reason_min_length'] ?? 10;
        }
        if (array_key_exists('amendment_reason_max_length', $validatedInput) && $validatedInput['amendment_reason_max_length'] === null) {
            $validatedInput['amendment_reason_max_length'] = $existingConfig['amendment_reason_max_length'] ?? 2000;
        }
        $submittedAliases = is_array($validatedInput['dilution_instruction_aliases'] ?? null)
            ? $validatedInput['dilution_instruction_aliases']
            : [];
        unset($validatedInput['dilution_instruction_aliases'], $validatedInput['print_font_sizes']);

        $validated = array_replace($existingConfig, $validatedInput);
        $validated['dilution_instruction_aliases'] = ClinicSetting::mergeDilutionAliases(
            $existingConfig['dilution_instruction_aliases'] ?? [],
            $existingConfig['dilution_instructions'] ?? [],
            $validated['dilution_instructions'] ?? [],
            $submittedAliases,
        );
        $validated['print_font_sizes'] = ClinicSetting::normalizePrintFontSizes(
            $existingConfig['print_font_sizes'] ?? null,
        );
        $requiredPermissions = $this->permissionsForChanges($existingConfig, $validated);

        foreach ($requiredPermissions as $permission) {
            abort_unless(
                $request->user()->hasRole('Super Admin') || $request->user()->can($permission),
                403,
            );
        }

        $settings = $this->resolveClinicSetting($settings);
        $settings->update(['prescription_config' => $validated]);

        if ($request->wantsJson() && ! $request->header('X-Inertia')) {
            return response()->json([
                'success' => true,
                'message' => 'Prescription configuration updated.',
                'prescription_config' => $settings->getPrescriptionConfig(),
            ]);
        }

        return back()->with('success', 'Prescription options and presets updated successfully.');
    }

    public function export(Request $request, CsvDataTransferService $csv): HttpResponse
    {
        $settings = ClinicSetting::first();
        $config = $settings ? $settings->getPrescriptionConfig() : ClinicSetting::defaultPrescriptionConfig();
        $format = strtolower((string) $request->query('format', 'csv'));

        if ($format === 'json') {
            $filename = 'prescription-options-'.now()->format('Y-m-d').'.json';

            return response()->json(
                $config,
                200,
                [
                    'Content-Disposition' => "attachment; filename=\"{$filename}\"",
                    'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
                ],
                JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE,
            );
        }

        $rows = [];
        foreach ($config['timing_options'] ?? [] as $item) {
            $rows[] = ['timing_option', $item['key'] ?? '', $item['label_en'] ?? '', $item['label_bn'] ?? ''];
        }
        foreach ($config['meal_relations'] ?? [] as $item) {
            $rows[] = ['meal_relation', $item['key'] ?? '', $item['label_en'] ?? '', $item['label_bn'] ?? ''];
        }
        foreach ($config['dose_units'] ?? [] as $item) {
            $rows[] = ['dose_unit', $item['key'] ?? '', $item['label_en'] ?? '', $item['label_bn'] ?? ''];
        }
        foreach ($config['dilution_instructions'] ?? [] as $instruction) {
            $rows[] = ['dilution_instruction', '', $instruction, ''];
        }
        foreach ($config['duration_presets'] ?? [] as $days) {
            $rows[] = ['duration_preset', (string) $days, '', ''];
        }
        $rows[] = ['baseline_default', 'default_duration_days', (string) ($config['default_duration_days'] ?? 7), ''];
        $rows[] = ['baseline_default', 'default_duration_mode', (string) ($config['default_duration_mode'] ?? 'days'), ''];
        $rows[] = ['baseline_default', 'allow_continue_duration', ! empty($config['allow_continue_duration']) ? '1' : '0', ''];
        $rows[] = ['baseline_default', 'continue_label', (string) ($config['continue_label_en'] ?? 'Continue'), (string) ($config['continue_label_bn'] ?? 'চলবে')];
        $rows[] = ['baseline_default', 'default_dose_qty', (string) ($config['default_dose_qty'] ?? 5), ''];
        $rows[] = ['baseline_default', 'default_dose_unit', (string) ($config['default_dose_unit'] ?? 'drops'), ''];
        $rows[] = ['baseline_default', 'homeo_print_mode', (string) ($config['homeo_print_mode'] ?? 'per_item_mention'), ''];
        $rows[] = ['baseline_default', 'secret_display_style', (string) ($config['secret_display_style'] ?? 'smart_form'), ''];
        $rows[] = ['baseline_default', 'secret_formula_label', (string) ($config['secret_formula_label_en'] ?? 'Homoeo Rx'), (string) ($config['secret_formula_label_bn'] ?? '')];
        $rows[] = ['baseline_default', 'hide_secret_formula_potency', ! empty($config['hide_secret_formula_potency']) ? '1' : '0', ''];
        $rows[] = ['baseline_default', 'amendment_reason_min_length', (string) ($config['amendment_reason_min_length'] ?? 10), ''];
        $rows[] = ['baseline_default', 'amendment_reason_max_length', (string) ($config['amendment_reason_max_length'] ?? 2000), ''];

        return $csv->streamNumberedCsv(
            'prescription-options-'.now()->format('Y-m-d').'.csv',
            ['Category', 'Key', 'Label En', 'Label Bn'],
            $rows,
        );
    }

    public function downloadTemplate(CsvDataTransferService $csv): HttpResponse
    {
        return $csv->streamCsv(
            'prescription-options-template.csv',
            ['Category', 'Key', 'Label En', 'Label Bn'],
            [
                ['timing_option', 'early_morning', 'Early Morning', 'ভোরবেলা'],
                ['meal_relation', 'empty_stomach', 'Empty stomach', 'খালি পেটে'],
                ['dose_unit', 'globules', 'Globules', 'গ্লোবিউলস'],
                ['dilution_instruction', '', '১০ ঝাঁকিসহ আধা কাপ পানির সাথে খাবেন (with half a cup of water, 10 succussions)', ''],
                ['duration_preset', '21', '', ''],
                ['baseline_default', 'default_duration_days', '7', ''],
            ],
        );
    }

    public function import(ImportPrescriptionOptionsRequest $request, CsvDataTransferService $csv): RedirectResponse
    {
        $file = $request->file('file');
        $strategy = (string) $request->input('duplicate_strategy', 'skip');
        $settings = ClinicSetting::first();
        $existingConfig = $settings?->getPrescriptionConfig() ?? ClinicSetting::defaultPrescriptionConfig();
        $mergedConfig = $existingConfig;

        $added = 0;
        $updated = 0;
        $skipped = 0;

        $extension = strtolower((string) $file->getClientOriginalExtension());
        if ($extension === 'json') {
            $raw = file_get_contents($file->getRealPath());
            $decoded = is_string($raw) ? json_decode($raw, true) : null;
            if (is_array($decoded) && $this->looksLikeStructuredConfigJson($decoded)) {
                $this->validateStructuredConfigPayload($decoded);
                [$mergedConfig, $added, $updated, $skipped] = $this->mergeStructuredJsonConfig($existingConfig, $decoded, $strategy);
            } else {
                $rows = $this->parsePresetCsvOrJsonRows($file, $csv);
                [$mergedConfig, $added, $updated, $skipped] = $this->mergeTabularRows($existingConfig, $rows, $strategy);
            }
        } else {
            $rows = $this->parsePresetCsvOrJsonRows($file, $csv);
            [$mergedConfig, $added, $updated, $skipped] = $this->mergeTabularRows($existingConfig, $rows, $strategy);
        }

        // Ensure baseline default dose unit stays valid against merged units and continue mode stays consistent
        if (! ($mergedConfig['allow_continue_duration'] ?? true)) {
            $mergedConfig['default_duration_mode'] = 'days';
        }
        $validUnitKeys = collect($mergedConfig['dose_units'] ?? [])->pluck('key')->filter()->all();
        if (! in_array($mergedConfig['default_dose_unit'] ?? '', $validUnitKeys, true)) {
            $mergedConfig['default_dose_unit'] = $validUnitKeys[0] ?? 'drops';
        }

        $requiredPermissions = $this->permissionsForChanges($existingConfig, $mergedConfig);
        foreach ($requiredPermissions as $permission) {
            abort_unless(
                $request->user()->hasRole('Super Admin') || $request->user()->can($permission),
                403,
            );
        }

        $settings = $this->resolveClinicSetting($settings);
        $mergedConfig['dilution_instruction_aliases'] = ClinicSetting::mergeDilutionAliases(
            $existingConfig['dilution_instruction_aliases'] ?? [],
            $existingConfig['dilution_instructions'] ?? [],
            $mergedConfig['dilution_instructions'] ?? [],
            [],
        );
        $mergedConfig['print_font_sizes'] = ClinicSetting::normalizePrintFontSizes(
            $existingConfig['print_font_sizes'] ?? null,
        );
        $settings->update(['prescription_config' => $mergedConfig]);

        return back()->with(
            'success',
            "Imported prescription presets: {$added} added, {$updated} updated, {$skipped} skipped.",
        );
    }

    private function resolveClinicSetting(?ClinicSetting $settings): ClinicSetting
    {
        return $settings ?? ClinicSetting::firstOrCreate([], [
            'clinic_name_en' => 'Homeopathy Clinic',
            'phone' => '01700000000',
            'address' => 'Dhaka',
            'patient_no_series' => 'HC',
            'patient_no_next' => 1,
            'doctor_name' => '',
            'doctor_credentials' => '',
        ]);
    }

    /**
     * @param  array<mixed>  $decoded
     */
    private function looksLikeStructuredConfigJson(array $decoded): bool
    {
        return isset($decoded['timing_options'])
            || isset($decoded['dose_units'])
            || isset($decoded['meal_relations'])
            || isset($decoded['dilution_instructions'])
            || isset($decoded['duration_presets'])
            || array_key_exists('default_duration_days', $decoded)
            || array_key_exists('default_duration_mode', $decoded)
            || array_key_exists('allow_continue_duration', $decoded)
            || array_key_exists('continue_label_en', $decoded)
            || array_key_exists('continue_label_bn', $decoded)
            || array_key_exists('default_dose_qty', $decoded)
            || array_key_exists('default_dose_unit', $decoded)
            || array_key_exists('homeo_print_mode', $decoded)
            || array_key_exists('secret_display_style', $decoded)
            || array_key_exists('secret_formula_label_en', $decoded)
            || array_key_exists('secret_formula_label_bn', $decoded)
            || array_key_exists('hide_secret_formula_potency', $decoded)
            || array_key_exists('amendment_reason_min_length', $decoded)
            || array_key_exists('amendment_reason_max_length', $decoded);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function validateStructuredConfigPayload(array $payload): void
    {
        $rules = (new UpdatePrescriptionOptionsRequest)->rules();
        unset($rules['default_dose_unit']);
        $rules['default_dose_unit'] = ['nullable', 'string', 'max:50'];

        $validator = Validator::make($payload, $rules);
        if ($validator->fails()) {
            throw ValidationException::withMessages([
                'file' => $validator->errors()->first(),
            ]);
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function parsePresetCsvOrJsonRows(mixed $file, CsvDataTransferService $csv): array
    {
        $rows = $csv->parseUploadedFile(
            $file,
            [
                'category' => ['category', 'type', 'section', 'group'],
                'key' => ['key', 'code', 'value', 'days'],
                'label_en' => ['labelen', 'label_en', 'english', 'englishlabel', 'instruction', 'text'],
                'label_bn' => ['labelbn', 'label_bn', 'bengali', 'banglalabel'],
            ],
            ['category'],
        );

        if ($rows === []) {
            throw ValidationException::withMessages([
                'file' => 'No preset rows were found in the uploaded file.',
            ]);
        }

        return $rows;
    }

    /**
     * @param  array<string, mixed>  $existingConfig
     * @param  array<string, mixed>  $incomingConfig
     * @return array{0: array<string, mixed>, 1: int, 2: int, 3: int}
     */
    private function mergeStructuredJsonConfig(array $existingConfig, array $incomingConfig, string $strategy): array
    {
        $merged = $existingConfig;
        $added = 0;
        $updated = 0;
        $skipped = 0;

        foreach (['timing_options', 'dose_units', 'meal_relations'] as $listKey) {
            $currentList = $merged[$listKey] ?? [];
            $indexByKey = [];
            foreach ($currentList as $idx => $item) {
                $k = strtolower(trim((string) ($item['key'] ?? '')));
                if ($k !== '') {
                    $indexByKey[$k] = $idx;
                }
            }

            foreach ($incomingConfig[$listKey] ?? [] as $item) {
                if (! is_array($item)) {
                    continue;
                }
                $normalizedKey = $this->normalizePresetKey((string) ($item['key'] ?? ''));
                $labelEn = trim((string) ($item['label_en'] ?? ''));
                $labelBn = trim((string) ($item['label_bn'] ?? ''));
                if ($normalizedKey === '' || $labelEn === '') {
                    continue;
                }

                if (isset($indexByKey[$normalizedKey])) {
                    if ($strategy === 'update') {
                        $currentList[$indexByKey[$normalizedKey]] = [
                            'key' => $normalizedKey,
                            'label_en' => $labelEn,
                            'label_bn' => $labelBn,
                        ];
                        $updated++;
                    } else {
                        $skipped++;
                    }
                } else {
                    $indexByKey[$normalizedKey] = count($currentList);
                    $currentList[] = [
                        'key' => $normalizedKey,
                        'label_en' => $labelEn,
                        'label_bn' => $labelBn,
                    ];
                    $added++;
                }
            }

            $merged[$listKey] = array_values($currentList);
        }

        $existingInstructions = array_values($merged['dilution_instructions'] ?? []);
        foreach ($incomingConfig['dilution_instructions'] ?? [] as $inst) {
            $trimmed = trim((string) $inst);
            if ($trimmed === '') {
                continue;
            }
            if (in_array($trimmed, $existingInstructions, true)) {
                $skipped++;
            } else {
                $existingInstructions[] = $trimmed;
                $added++;
            }
        }
        $merged['dilution_instructions'] = $existingInstructions;

        $existingDurations = array_values($merged['duration_presets'] ?? []);
        foreach ($incomingConfig['duration_presets'] ?? [] as $daysRaw) {
            $days = (int) $daysRaw;
            if ($days < 1 || $days > 365) {
                continue;
            }
            if (in_array($days, $existingDurations, true)) {
                $skipped++;
            } else {
                $existingDurations[] = $days;
                $added++;
            }
        }
        sort($existingDurations);
        $merged['duration_presets'] = $existingDurations;

        if ($strategy === 'update') {
            foreach (['default_duration_days', 'default_duration_mode', 'allow_continue_duration', 'continue_label_en', 'continue_label_bn', 'default_dose_qty', 'default_dose_unit', 'homeo_print_mode', 'secret_display_style', 'secret_formula_label_en', 'secret_formula_label_bn', 'hide_secret_formula_potency', 'amendment_reason_min_length', 'amendment_reason_max_length'] as $defaultField) {
                if (array_key_exists($defaultField, $incomingConfig) && $incomingConfig[$defaultField] !== null) {
                    if (($merged[$defaultField] ?? null) !== $incomingConfig[$defaultField]) {
                        $merged[$defaultField] = $incomingConfig[$defaultField];
                        $updated++;
                    }
                }
            }
        }

        return [$merged, $added, $updated, $skipped];
    }

    /**
     * @param  array<string, mixed>  $existingConfig
     * @param  list<array<string, mixed>>  $rows
     * @return array{0: array<string, mixed>, 1: int, 2: int, 3: int}
     */
    private function mergeTabularRows(array $existingConfig, array $rows, string $strategy): array
    {
        $merged = $existingConfig;
        $added = 0;
        $updated = 0;
        $skipped = 0;

        $categoryMap = [
            'timing' => 'timing_options',
            'timing_option' => 'timing_options',
            'timing_options' => 'timing_options',
            'meal' => 'meal_relations',
            'meal_relation' => 'meal_relations',
            'meal_relations' => 'meal_relations',
            'unit' => 'dose_units',
            'dose_unit' => 'dose_units',
            'dose_units' => 'dose_units',
            'instruction' => 'dilution_instructions',
            'dilution' => 'dilution_instructions',
            'dilution_instruction' => 'dilution_instructions',
            'dilution_instructions' => 'dilution_instructions',
            'duration' => 'duration_presets',
            'duration_preset' => 'duration_presets',
            'duration_presets' => 'duration_presets',
            'default' => 'baseline_default',
            'baseline_default' => 'baseline_default',
        ];

        foreach ($rows as $index => $row) {
            $rawCat = strtolower(trim((string) ($row['category'] ?? '')));
            $rawCat = (string) preg_replace('/[\s\-]+/', '_', $rawCat);
            $target = $categoryMap[$rawCat] ?? null;

            if ($target === null) {
                $rowNum = $index + 2;

                throw ValidationException::withMessages([
                    'file' => "Row {$rowNum}: Unsupported category \"{$row['category']}\". Use timing_option, meal_relation, dose_unit, dilution_instruction, duration_preset, or baseline_default.",
                ]);
            }

            if (in_array($target, ['timing_options', 'meal_relations', 'dose_units'], true)) {
                $key = $this->normalizePresetKey((string) ($row['key'] ?? ''));
                $labelEn = trim((string) ($row['label_en'] ?? ''));
                $labelBn = trim((string) ($row['label_bn'] ?? ''));
                if ($key === '' || $labelEn === '') {
                    $skipped++;

                    continue;
                }

                $list = $merged[$target] ?? [];
                $existingIdx = null;
                foreach ($list as $idx => $item) {
                    if (($item['key'] ?? '') === $key) {
                        $existingIdx = $idx;
                        break;
                    }
                }

                if ($existingIdx !== null) {
                    if ($strategy === 'update') {
                        $list[$existingIdx] = [
                            'key' => $key,
                            'label_en' => $labelEn,
                            'label_bn' => $labelBn,
                        ];
                        $merged[$target] = $list;
                        $updated++;
                    } else {
                        $skipped++;
                    }
                } else {
                    $list[] = [
                        'key' => $key,
                        'label_en' => $labelEn,
                        'label_bn' => $labelBn,
                    ];
                    $merged[$target] = $list;
                    $added++;
                }

                continue;
            }

            if ($target === 'dilution_instructions') {
                $text = trim((string) ($row['label_en'] ?? '') ?: (string) ($row['key'] ?? ''));
                if ($text === '') {
                    $skipped++;

                    continue;
                }
                if (in_array($text, $merged['dilution_instructions'] ?? [], true)) {
                    $skipped++;
                } else {
                    $merged['dilution_instructions'][] = $text;
                    $added++;
                }

                continue;
            }

            if ($target === 'duration_presets') {
                $days = (int) trim((string) ($row['key'] ?? $row['label_en'] ?? ''));
                if ($days < 1 || $days > 365) {
                    $skipped++;

                    continue;
                }
                $presets = $merged['duration_presets'] ?? [];
                if (in_array($days, $presets, true)) {
                    $skipped++;
                } else {
                    $presets[] = $days;
                    sort($presets);
                    $merged['duration_presets'] = $presets;
                    $added++;
                }

                continue;
            }

            // baseline_default
            $defaultKey = strtolower(trim((string) ($row['key'] ?? '')));
            $defaultVal = trim((string) ($row['label_en'] ?? ''));
            if ($strategy !== 'update' && isset($merged[$defaultKey])) {
                $skipped++;

                continue;
            }
            if ($defaultKey === 'default_duration_days') {
                $val = (int) $defaultVal;
                if ($val >= 1 && $val <= 365) {
                    $merged['default_duration_days'] = $val;
                    $updated++;
                }
            } elseif ($defaultKey === 'default_duration_mode' && in_array(strtolower($defaultVal), ['days', 'continue'], true)) {
                $merged['default_duration_mode'] = strtolower($defaultVal);
                $updated++;
            } elseif ($defaultKey === 'allow_continue_duration') {
                $merged['allow_continue_duration'] = in_array(strtolower($defaultVal), ['1', 'true', 'yes', 'on'], true);
                $updated++;
            } elseif ($defaultKey === 'continue_label') {
                if ($defaultVal !== '') {
                    $merged['continue_label_en'] = $defaultVal;
                }
                $bnVal = trim((string) ($row['label_bn'] ?? ''));
                if ($bnVal !== '') {
                    $merged['continue_label_bn'] = $bnVal;
                }
                $updated++;
            } elseif ($defaultKey === 'default_dose_qty') {
                $val = (float) $defaultVal;
                if ($val >= 0.1 && $val <= 100) {
                    $merged['default_dose_qty'] = $val;
                    $updated++;
                }
            } elseif ($defaultKey === 'default_dose_unit' && $defaultVal !== '') {
                $merged['default_dose_unit'] = $this->normalizePresetKey($defaultVal);
                $updated++;
            } elseif ($defaultKey === 'homeo_print_mode' && in_array(strtolower($defaultVal), PrescriptionDisclosureService::validModes(), true)) {
                $merged['homeo_print_mode'] = strtolower($defaultVal);
                $updated++;
            } elseif ($defaultKey === 'secret_display_style' && in_array(strtolower($defaultVal), PrescriptionDisclosureService::validDisplayStyles(), true)) {
                $merged['secret_display_style'] = strtolower($defaultVal);
                $updated++;
            } elseif ($defaultKey === 'secret_formula_label') {
                if ($defaultVal !== '') {
                    $merged['secret_formula_label_en'] = $defaultVal;
                }
                $bnVal = trim((string) ($row['label_bn'] ?? ''));
                if ($bnVal !== '') {
                    $merged['secret_formula_label_bn'] = $bnVal;
                }
                $updated++;
            } elseif ($defaultKey === 'hide_secret_formula_potency') {
                $merged['hide_secret_formula_potency'] = in_array(strtolower($defaultVal), ['1', 'true', 'yes', 'on'], true);
                $updated++;
            } elseif ($defaultKey === 'amendment_reason_min_length' && is_numeric($defaultVal)) {
                $val = (int) $defaultVal;
                if ($val >= 0 && $val <= 500) {
                    $merged['amendment_reason_min_length'] = $val;
                    if (($merged['amendment_reason_max_length'] ?? 2000) < $val) {
                        $merged['amendment_reason_max_length'] = max(20, $val);
                    }
                    $updated++;
                }
            } elseif ($defaultKey === 'amendment_reason_max_length' && is_numeric($defaultVal)) {
                $val = (int) $defaultVal;
                if ($val >= 20 && $val <= 5000 && $val >= (int) ($merged['amendment_reason_min_length'] ?? 10)) {
                    $merged['amendment_reason_max_length'] = $val;
                    $updated++;
                }
            }
        }

        return [$merged, $added, $updated, $skipped];
    }

    private function normalizePresetKey(string $rawKey): string
    {
        return (string) preg_replace('/\s+/', '_', strtolower(trim($rawKey)));
    }

    /**
     * @param  array<string, mixed>  $existingConfig
     * @param  array<string, mixed>  $updatedConfig
     * @return array<int, string>
     */
    private function permissionsForChanges(array $existingConfig, array $updatedConfig): array
    {
        $requiredPermissions = [];

        foreach (['timing_options', 'dose_units', 'meal_relations'] as $field) {
            $existingItems = collect($existingConfig[$field] ?? [])->keyBy('key')->all();
            $updatedItems = collect($updatedConfig[$field] ?? [])->keyBy('key')->all();
            $existingKeys = array_keys($existingItems);
            $updatedKeys = array_keys($updatedItems);

            if (array_diff($updatedKeys, $existingKeys) !== []) {
                $requiredPermissions[] = 'prescription_options.create';
            }

            if (array_diff($existingKeys, $updatedKeys) !== []) {
                $requiredPermissions[] = 'prescription_options.delete';
            }

            foreach (array_intersect($existingKeys, $updatedKeys) as $key) {
                if ($existingItems[$key] !== $updatedItems[$key]) {
                    $requiredPermissions[] = 'prescription_options.update';
                    break;
                }
            }
        }

        foreach (['dilution_instructions', 'duration_presets'] as $field) {
            $existingItems = array_values($existingConfig[$field] ?? []);
            $updatedItems = array_values($updatedConfig[$field] ?? []);

            if (array_diff($updatedItems, $existingItems) !== []) {
                $requiredPermissions[] = 'prescription_options.create';
            }

            if (array_diff($existingItems, $updatedItems) !== []) {
                $requiredPermissions[] = 'prescription_options.delete';
            }

            if ($existingItems !== $updatedItems
                && array_diff($updatedItems, $existingItems) === []
                && array_diff($existingItems, $updatedItems) === []) {
                $requiredPermissions[] = 'prescription_options.update';
            }
        }

        foreach (['default_duration_days', 'default_duration_mode', 'allow_continue_duration', 'continue_label_en', 'continue_label_bn', 'default_dose_qty', 'default_dose_unit', 'homeo_print_mode', 'secret_display_style', 'secret_formula_label_en', 'secret_formula_label_bn', 'hide_secret_formula_potency', 'amendment_reason_min_length', 'amendment_reason_max_length'] as $field) {
            if (Arr::get($existingConfig, $field) !== Arr::get($updatedConfig, $field)) {
                $requiredPermissions[] = 'prescription_options.update';
            }
        }

        return array_values(array_unique($requiredPermissions));
    }
}
