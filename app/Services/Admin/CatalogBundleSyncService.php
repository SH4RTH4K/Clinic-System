<?php

declare(strict_types=1);

namespace App\Services\Admin;

use App\Models\AdviceItem;
use App\Models\ClinicSetting;
use App\Models\FoodRestriction;
use App\Models\LabInvestigation;
use App\Models\Manufacturer;
use App\Models\Medicine;
use App\Models\MedicineBatch;
use App\Models\Pharmaceutical;
use App\Models\Symptom;
use App\Models\SymptomMedicineMap;
use App\Models\User;
use App\Services\InventoryService;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

class CatalogBundleSyncService
{
    public function __construct(
        private readonly CsvDataTransferService $csvTransfer,
        private readonly InventoryService $inventoryService,
    ) {}

    /**
     * Return live record counts for all 9 Medicines & Repertory modules.
     *
     * @return array<string, int>
     */
    public function catalogSummary(): array
    {
        return [
            'manufacturers' => Manufacturer::query()->count(),
            'medicines' => Medicine::query()->count(),
            'pharmaceuticals' => Pharmaceutical::query()->count(),
            'symptoms' => Symptom::query()->count(),
            'symptom_medicine_maps' => SymptomMedicineMap::query()->count(),
            'lab_investigations' => LabInvestigation::query()->count(),
            'advice_items' => AdviceItem::query()->count(),
            'food_restrictions' => FoodRestriction::query()->count(),
            'medicine_batches' => MedicineBatch::query()->count(),
        ];
    }

    /**
     * Build a portable natural-key JSON bundle covering all 9 Medicines & Repertory modules.
     *
     * @param  array<string, mixed>  $options
     * @return array<string, mixed>
     */
    public function exportBundle(array $options = []): array
    {
        $includeCatalogs = (bool) ($options['include_catalogs'] ?? true);
        $includeGuidelines = (bool) ($options['include_guidelines'] ?? true);
        $includeInventory = (bool) ($options['include_inventory'] ?? false);

        $datasets = [];

        if ($includeCatalogs) {
            $hasRadarColumns = Medicine::hasRadarColumns();
            $hasRepertoryColumns = Symptom::hasRepertoryColumns();

            $datasets['manufacturers'] = Manufacturer::query()
                ->orderBy('name')
                ->get()
                ->map(fn (Manufacturer $m): array => [
                    'name' => $m->name,
                    'short_name' => $m->short_name,
                    'name_bn' => $m->name_bn,
                    'type' => $m->type,
                    'contact_person' => $m->contact_person,
                    'phone' => $m->phone,
                    'email' => $m->email,
                    'address' => $m->address,
                    'website' => $m->website,
                    'notes' => $m->notes,
                    'is_active' => (bool) $m->is_active,
                ])
                ->values()
                ->all();

            $datasets['medicines'] = Medicine::query()
                ->orderBy('name')
                ->orderBy('potency')
                ->get()
                ->map(function (Medicine $m) use ($hasRadarColumns): array {
                    $row = [
                        'name' => $m->name,
                        'potency' => $m->potency,
                        'form' => $m->form,
                        'default_instruction' => $m->default_instruction,
                        'is_active' => (bool) $m->is_active,
                        'stock_qty' => (int) ($m->stock_qty ?? 0),
                    ];

                    if ($hasRadarColumns) {
                        $row['abbreviation'] = $m->abbreviation;
                        $row['common_name'] = $m->common_name;
                        $row['kingdom'] = $m->kingdom;
                        $row['family'] = $m->family;
                        $row['miasm'] = $m->miasm;
                        $row['thermal_state'] = $m->thermal_state;
                        $row['keynotes'] = $m->keynotes;
                        $row['relationships'] = $m->relationships;
                    }

                    return $row;
                })
                ->values()
                ->all();

            $datasets['pharmaceuticals'] = Pharmaceutical::query()
                ->orderBy('brand_name')
                ->orderBy('strength')
                ->get()
                ->map(fn (Pharmaceutical $p): array => [
                    'brand_name' => $p->brand_name,
                    'generic_name' => $p->generic_name,
                    'dosage_form' => $p->dosage_form,
                    'strength' => $p->strength,
                    'manufacturer' => $p->manufacturer,
                    'description' => $p->description,
                    'is_active' => (bool) $p->is_active,
                ])
                ->values()
                ->all();

            $datasets['symptoms'] = Symptom::query()
                ->orderBy('category')
                ->orderBy('name_en')
                ->get()
                ->map(function (Symptom $s) use ($hasRepertoryColumns): array {
                    $row = [
                        'code' => $s->code,
                        'name_en' => $s->name_en,
                        'name_bn' => $s->name_bn,
                        'category' => $s->category,
                        'modalities' => $s->modalities,
                        'is_active' => (bool) $s->is_active,
                    ];

                    if ($hasRepertoryColumns) {
                        $row['rubric_path'] = $s->rubric_path;
                        $row['repertory_source'] = $s->repertory_source;
                        $row['cross_references'] = $s->cross_references;
                    }

                    return $row;
                })
                ->values()
                ->all();

            $datasets['symptom_medicine_maps'] = SymptomMedicineMap::query()
                ->with(['symptom:id,code,name_en', 'medicine:id,name,potency'])
                ->orderBy('priority')
                ->orderBy('id')
                ->get()
                ->filter(fn (SymptomMedicineMap $m): bool => $m->symptom !== null && $m->medicine !== null)
                ->map(fn (SymptomMedicineMap $m): array => [
                    'symptom_code' => $m->symptom->code,
                    'symptom_name_en' => $m->symptom->name_en,
                    'medicine_name' => $m->medicine->name,
                    'medicine_potency' => $m->medicine->potency,
                    'priority' => (int) ($m->priority ?? 1),
                    'note' => $m->note,
                    'source_title' => $m->source_title,
                    'source_author' => $m->source_author,
                    'source_edition' => $m->source_edition,
                    'source_page' => $m->source_page,
                    'source_url' => $m->source_url,
                    'review_status' => $m->review_status ?? ($m->is_approved ? 'approved' : 'draft'),
                    'is_approved' => (bool) $m->is_approved,
                ])
                ->values()
                ->all();

            $datasets['lab_investigations'] = LabInvestigation::query()
                ->orderBy('name')
                ->get()
                ->map(fn (LabInvestigation $t): array => [
                    'code' => $t->code,
                    'name' => $t->name,
                    'name_bn' => $t->name_bn,
                    'category' => $t->category,
                    'specimen_type' => $t->specimen_type,
                    'standard_cost' => round((float) ($t->standard_cost ?? 0), 2),
                    'turnaround_time' => $t->turnaround_time,
                    'reference_range' => $t->reference_range,
                    'default_instructions' => $t->default_instructions,
                    'is_active' => (bool) $t->is_active,
                ])
                ->values()
                ->all();
        }

        if ($includeGuidelines) {
            $datasets['advice_items'] = AdviceItem::query()
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get()
                ->map(fn (AdviceItem $item): array => [
                    'text_bn' => $item->text_bn,
                    'text_en' => $item->text_en,
                    'category' => $item->category ?? 'general',
                    'is_default' => (bool) $item->is_default,
                    'is_active' => (bool) $item->is_active,
                    'sort_order' => (int) ($item->sort_order ?? 0),
                ])
                ->values()
                ->all();

            $datasets['food_restrictions'] = FoodRestriction::query()
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get()
                ->map(fn (FoodRestriction $item): array => [
                    'text_bn' => $item->text_bn,
                    'text_en' => $item->text_en,
                    'category' => $item->category ?? 'general',
                    'is_default' => (bool) $item->is_default,
                    'is_active' => (bool) $item->is_active,
                    'sort_order' => (int) ($item->sort_order ?? 0),
                ])
                ->values()
                ->all();
        }

        if ($includeInventory) {
            $datasets['medicine_batches'] = MedicineBatch::query()
                ->with(['medicine:id,name,potency', 'pharmaceutical:id,brand_name,strength'])
                ->orderBy('id')
                ->get()
                ->map(function (MedicineBatch $b): ?array {
                    $itemName = $b->item_type === 'pharmaceutical'
                        ? $b->pharmaceutical?->brand_name
                        : $b->medicine?->name;

                    if (blank($itemName)) {
                        return null;
                    }

                    $spec = $b->item_type === 'pharmaceutical'
                        ? ($b->pharmaceutical?->strength ?? '')
                        : ($b->potency ?? $b->medicine?->potency ?? '');

                    return [
                        'item_type' => $b->item_type,
                        'item_name' => $itemName,
                        'potency_or_strength' => $spec,
                        'batch_number' => $b->batch_number,
                        'potency' => $b->potency,
                        'form' => $b->form,
                        'expiry_date' => $b->expiry_date?->format('Y-m-d'),
                        'purchase_date' => $b->purchase_date?->format('Y-m-d'),
                        'purchase_price' => round((float) $b->purchase_price, 2),
                        'selling_price' => round((float) $b->selling_price, 2),
                        'initial_quantity' => round((float) $b->current_quantity, 2),
                        'unit' => $b->unit ?? 'units',
                        'reorder_level' => round((float) ($b->reorder_level ?? 5), 2),
                        'supplier_name' => $b->supplier_name,
                        'notes' => $b->notes,
                        'is_active' => (bool) $b->is_active,
                    ];
                })
                ->filter()
                ->values()
                ->all();
        }

        $counts = [];
        foreach ($datasets as $key => $rows) {
            $counts[$key] = count($rows);
        }

        $practiceType = ClinicSetting::query()->value('practice_type') ?? 'homeopathy';

        return [
            'bundle_type' => 'remediq_medicines_repertory',
            'schema_version' => 1,
            'exported_at' => now()->toIso8601String(),
            'app_version' => config('app.version', '1.0'),
            'practice_type' => $practiceType,
            'counts' => $counts,
            'datasets' => $datasets,
        ];
    }

    /**
     * Import a Medicines & Repertory JSON bundle idempotently without duplicating records
     * or altering existing Live patient/visit/stock quantity balances.
     *
     * @param  array<string, mixed>  $options
     * @return array{
     *     total_rows: int,
     *     created: int,
     *     updated: int,
     *     skipped: int,
     *     errors_count: int,
     *     errors: array<int, string>,
     *     strategy: string,
     *     modules: array<string, array{label: string, total: int, created: int, updated: int, skipped: int, errors: int}>
     * }
     */
    public function importBundle(UploadedFile $file, array $options = [], ?User $user = null): array
    {
        if (function_exists('set_time_limit')) {
            @set_time_limit(120);
        }

        $content = file_get_contents($file->getRealPath());
        if ($content === false) {
            throw ValidationException::withMessages([
                'bundle_file' => 'Could not read the uploaded catalog bundle file.',
            ]);
        }

        $content = preg_replace('/^\xEF\xBB\xBF/', '', $content) ?? $content;
        $decoded = json_decode($content, true);

        if (! is_array($decoded)) {
            throw ValidationException::withMessages([
                'bundle_file' => 'The uploaded file is not valid JSON.',
            ]);
        }

        $bundleType = $decoded['bundle_type'] ?? null;
        if ($bundleType !== null && $bundleType !== 'remediq_medicines_repertory') {
            throw ValidationException::withMessages([
                'bundle_file' => 'Unrecognized bundle format. Export the bundle from RemediQ System Health.',
            ]);
        }

        $datasets = isset($decoded['datasets']) && is_array($decoded['datasets'])
            ? $decoded['datasets']
            : $decoded;

        $knownSections = [
            'manufacturers',
            'medicines',
            'pharmaceuticals',
            'symptoms',
            'symptom_medicine_maps',
            'lab_investigations',
            'advice_items',
            'food_restrictions',
            'medicine_batches',
        ];

        $hasAnySection = false;
        foreach ($knownSections as $section) {
            if (array_key_exists($section, $datasets) && is_array($datasets[$section])) {
                $hasAnySection = true;
                break;
            }
        }

        if (! $hasAnySection) {
            throw ValidationException::withMessages([
                'bundle_file' => 'The JSON bundle does not contain any supported Medicines & Repertory datasets.',
            ]);
        }

        $strategy = ($options['duplicate_strategy'] ?? 'skip') === 'update' ? 'update' : 'skip';
        $includeCatalogs = (bool) ($options['include_catalogs'] ?? true);
        $includeGuidelines = (bool) ($options['include_guidelines'] ?? true);
        $includeInventory = (bool) ($options['include_inventory'] ?? false);
        $preserveApprovedMaps = (bool) ($options['preserve_approved_maps'] ?? true);

        $modules = [];
        $allErrors = [];

        $runSync = function () use (
            $datasets,
            $strategy,
            $includeCatalogs,
            $includeGuidelines,
            $includeInventory,
            $preserveApprovedMaps,
            $user,
            &$modules,
            &$allErrors
        ): void {
            DB::transaction(function () use (
                $datasets,
                $strategy,
                $includeCatalogs,
                $includeGuidelines,
                $includeInventory,
                $preserveApprovedMaps,
                $user,
                &$modules,
                &$allErrors
            ): void {
                if ($includeCatalogs) {
                    if (isset($datasets['manufacturers']) && is_array($datasets['manufacturers'])) {
                        $res = $this->syncManufacturers($datasets['manufacturers'], $strategy);
                        $this->recordModuleResult('manufacturers', 'Manufacturers', $res, $modules, $allErrors);
                    }

                    if (isset($datasets['medicines']) && is_array($datasets['medicines'])) {
                        $res = $this->syncMedicines($datasets['medicines'], $strategy);
                        $this->recordModuleResult('medicines', 'Medicines', $res, $modules, $allErrors);
                    }

                    if (isset($datasets['pharmaceuticals']) && is_array($datasets['pharmaceuticals'])) {
                        $res = $this->syncPharmaceuticals($datasets['pharmaceuticals'], $strategy);
                        $this->recordModuleResult('pharmaceuticals', 'Pharmaceuticals', $res, $modules, $allErrors);
                    }

                    if (isset($datasets['symptoms']) && is_array($datasets['symptoms'])) {
                        $res = $this->syncSymptoms($datasets['symptoms'], $strategy);
                        $this->recordModuleResult('symptoms', 'Symptoms & Rubrics', $res, $modules, $allErrors);
                    }

                    if (isset($datasets['symptom_medicine_maps']) && is_array($datasets['symptom_medicine_maps'])) {
                        $res = $this->syncSymptomMedicineMaps(
                            $datasets['symptom_medicine_maps'],
                            $strategy,
                            $preserveApprovedMaps,
                            $user
                        );
                        $this->recordModuleResult('symptom_medicine_maps', 'Symptom–Medicine Map', $res, $modules, $allErrors);
                    }

                    if (isset($datasets['lab_investigations']) && is_array($datasets['lab_investigations'])) {
                        $res = $this->syncLabInvestigations($datasets['lab_investigations'], $strategy);
                        $this->recordModuleResult('lab_investigations', 'Lab Investigations', $res, $modules, $allErrors);
                    }
                }

                if ($includeGuidelines) {
                    if (isset($datasets['advice_items']) && is_array($datasets['advice_items'])) {
                        $res = $this->syncGuidelines(
                            $datasets['advice_items'],
                            $strategy,
                            AdviceItem::class,
                            ['general', 'homeopathic', 'diet', 'lifestyle', 'hygiene', 'warning'],
                            'general'
                        );
                        $this->recordModuleResult('advice_items', 'Advice Items', $res, $modules, $allErrors);
                    }

                    if (isset($datasets['food_restrictions']) && is_array($datasets['food_restrictions'])) {
                        $res = $this->syncGuidelines(
                            $datasets['food_restrictions'],
                            $strategy,
                            FoodRestriction::class,
                            ['general', 'homeopathic_antidote', 'sour_cold', 'spicy_oily', 'allergic_histamine', 'chronic_metabolic'],
                            'general'
                        );
                        $this->recordModuleResult('food_restrictions', 'Food Restrictions', $res, $modules, $allErrors);
                    }
                }

                if ($includeInventory && isset($datasets['medicine_batches']) && is_array($datasets['medicine_batches'])) {
                    $res = $this->syncMedicineBatches($datasets['medicine_batches'], $strategy, $user);
                    $this->recordModuleResult('medicine_batches', 'Pharmacy Inventory', $res, $modules, $allErrors);
                }
            });
        };

        // Suppress thousands of row-level model activity log rows during bulk sync on shared hosting.
        if (function_exists('activity')) {
            activity()->withoutLogs($runSync);
        } else {
            $runSync();
        }

        $totalRows = 0;
        $totalCreated = 0;
        $totalUpdated = 0;
        $totalSkipped = 0;

        foreach ($modules as $stat) {
            $totalRows += $stat['total'];
            $totalCreated += $stat['created'];
            $totalUpdated += $stat['updated'];
            $totalSkipped += $stat['skipped'];
        }

        if (function_exists('activity')) {
            try {
                activity('system_health')
                    ->causedBy($user)
                    ->event('catalog_bundle.imported')
                    ->withProperties([
                        'strategy' => $strategy,
                        'total_rows' => $totalRows,
                        'created' => $totalCreated,
                        'updated' => $totalUpdated,
                        'skipped' => $totalSkipped,
                        'errors_count' => count($allErrors),
                        'modules' => $modules,
                    ])
                    ->log('Imported Medicines & Repertory Catalog Bundle');
            } catch (Throwable) {
                // Non-fatal if activity log storage is unavailable
            }
        }

        return [
            'total_rows' => $totalRows,
            'created' => $totalCreated,
            'updated' => $totalUpdated,
            'skipped' => $totalSkipped,
            'errors_count' => count($allErrors),
            'errors' => array_slice($allErrors, 0, 20),
            'strategy' => $strategy,
            'modules' => $modules,
        ];
    }

    /**
     * @param  array{total: int, created: int, updated: int, skipped: int, errors: array<int, string>}  $result
     * @param  array<string, array{label: string, total: int, created: int, updated: int, skipped: int, errors: int}>  $modules
     * @param  array<int, string>  $allErrors
     */
    private function recordModuleResult(
        string $key,
        string $label,
        array $result,
        array &$modules,
        array &$allErrors
    ): void {
        $modules[$key] = [
            'label' => $label,
            'total' => $result['total'],
            'created' => $result['created'],
            'updated' => $result['updated'],
            'skipped' => $result['skipped'],
            'errors' => count($result['errors']),
        ];

        foreach ($result['errors'] as $error) {
            $allErrors[] = "{$label}: {$error}";
        }
    }

    /**
     * @param  array<int, mixed>  $rows
     * @return array{total: int, created: int, updated: int, skipped: int, errors: array<int, string>}
     */
    private function syncManufacturers(array $rows, string $strategy): array
    {
        $allowedTypes = ['allopathic', 'homeopathic', 'dual', 'surgical'];
        $existing = Manufacturer::query()->get()->keyBy(
            fn (Manufacturer $m): string => $this->csvTransfer->compositeKey($m->name)
        );

        $created = 0;
        $updated = 0;
        $skipped = 0;
        $errors = [];
        $validTotal = 0;

        foreach ($rows as $index => $row) {
            if (! is_array($row)) {
                continue;
            }
            $validTotal++;
            $name = trim((string) ($row['name'] ?? ''));
            if ($name === '') {
                $errors[] = 'Item #'.($index + 1).' skipped: Manufacturer Name is required.';

                continue;
            }

            $rawType = strtolower(trim((string) ($row['type'] ?? 'allopathic')));
            $type = in_array($rawType, $allowedTypes, true) ? $rawType : 'allopathic';
            $email = $this->csvTransfer->nullableTrimmed($row['email'] ?? null);
            if ($email !== null && filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
                $email = null;
            }

            $payload = [
                'name' => mb_substr($name, 0, 255),
                'short_name' => $this->csvTransfer->nullableTrimmed($row['short_name'] ?? null),
                'name_bn' => $this->csvTransfer->nullableTrimmed($row['name_bn'] ?? null),
                'type' => $type,
                'contact_person' => $this->csvTransfer->nullableTrimmed($row['contact_person'] ?? null),
                'phone' => $this->csvTransfer->nullableTrimmed($row['phone'] ?? null),
                'email' => $email,
                'address' => $this->csvTransfer->nullableTrimmed($row['address'] ?? null),
                'website' => $this->csvTransfer->nullableTrimmed($row['website'] ?? null),
                'notes' => $this->csvTransfer->nullableTrimmed($row['notes'] ?? null),
                'is_active' => $this->csvTransfer->normalizeBoolean($row['is_active'] ?? true),
            ];

            $key = $this->csvTransfer->compositeKey($name);
            if ($existing->has($key)) {
                if ($strategy === 'update') {
                    $existing->get($key)->update($payload);
                    $updated++;
                } else {
                    $skipped++;
                }

                continue;
            }

            $createdRecord = Manufacturer::create($payload);
            $existing->put($key, $createdRecord);
            $created++;
        }

        return ['total' => $validTotal, 'created' => $created, 'updated' => $updated, 'skipped' => $skipped, 'errors' => $errors];
    }

    /**
     * @param  array<int, mixed>  $rows
     * @return array{total: int, created: int, updated: int, skipped: int, errors: array<int, string>}
     */
    private function syncMedicines(array $rows, string $strategy): array
    {
        $hasRadar = Medicine::hasRadarColumns();
        $existing = Medicine::query()->get()->keyBy(
            fn (Medicine $m): string => $this->csvTransfer->compositeKey($m->name, $m->potency)
        );

        $created = 0;
        $updated = 0;
        $skipped = 0;
        $errors = [];
        $validTotal = 0;

        foreach ($rows as $index => $row) {
            if (! is_array($row)) {
                continue;
            }
            $validTotal++;
            $name = trim((string) ($row['name'] ?? ''));
            $potency = trim((string) ($row['potency'] ?? ''));
            if ($name === '' || $potency === '') {
                $errors[] = 'Item #'.($index + 1).' skipped: Remedy Name and Potency are required.';

                continue;
            }

            $form = strtolower(trim((string) ($row['form'] ?? 'drops')));
            if (! in_array($form, ['drops', 'pills', 'liquid'], true)) {
                $form = 'drops';
            }

            $key = $this->csvTransfer->compositeKey($name, $potency);
            $stockQty = isset($row['stock_qty']) && is_numeric($row['stock_qty'])
                ? max(0, (int) $row['stock_qty'])
                : null;

            $radarPayload = [];
            if ($hasRadar) {
                $radarPayload = [
                    'abbreviation' => $this->csvTransfer->nullableTrimmed($row['abbreviation'] ?? null),
                    'common_name' => $this->csvTransfer->nullableTrimmed($row['common_name'] ?? null),
                    'kingdom' => $this->csvTransfer->nullableTrimmed($row['kingdom'] ?? null),
                    'family' => $this->csvTransfer->nullableTrimmed($row['family'] ?? null),
                    'miasm' => $this->csvTransfer->nullableTrimmed($row['miasm'] ?? null),
                    'thermal_state' => $this->csvTransfer->nullableTrimmed($row['thermal_state'] ?? null),
                    'keynotes' => $this->csvTransfer->nullableTrimmed($row['keynotes'] ?? null),
                    'relationships' => $this->csvTransfer->nullableTrimmed($row['relationships'] ?? null),
                ];
            }

            if ($existing->has($key)) {
                if ($strategy === 'update') {
                    $record = $existing->get($key);
                    $updateData = [
                        'form' => $form,
                        'default_instruction' => $this->csvTransfer->nullableTrimmed($row['default_instruction'] ?? null) ?? $record->default_instruction,
                        'is_active' => $this->csvTransfer->normalizeBoolean($row['is_active'] ?? true),
                    ];
                    if ($hasRadar) {
                        foreach ($radarPayload as $col => $val) {
                            $updateData[$col] = $val ?? $record->{$col};
                        }
                    }
                    if ($stockQty !== null) {
                        $updateData['stock_qty'] = $stockQty;
                    }
                    $record->update($updateData);
                    $updated++;
                } else {
                    $skipped++;
                }

                continue;
            }

            $createPayload = [
                'name' => mb_substr($name, 0, 255),
                'potency' => mb_substr($potency, 0, 255),
                'form' => $form,
                'default_instruction' => $this->csvTransfer->nullableTrimmed($row['default_instruction'] ?? null),
                'is_active' => $this->csvTransfer->normalizeBoolean($row['is_active'] ?? true),
                'stock_qty' => $stockQty ?? 0,
                ...$radarPayload,
            ];

            $record = Medicine::create($createPayload);
            $existing->put($key, $record);
            $created++;
        }

        return ['total' => $validTotal, 'created' => $created, 'updated' => $updated, 'skipped' => $skipped, 'errors' => $errors];
    }

    /**
     * @param  array<int, mixed>  $rows
     * @return array{total: int, created: int, updated: int, skipped: int, errors: array<int, string>}
     */
    private function syncPharmaceuticals(array $rows, string $strategy): array
    {
        $existing = Pharmaceutical::query()->get()->keyBy(
            fn (Pharmaceutical $p): string => $this->csvTransfer->compositeKey($p->brand_name, $p->strength ?? '', $p->dosage_form ?? '')
        );

        $created = 0;
        $updated = 0;
        $skipped = 0;
        $errors = [];
        $validTotal = 0;

        foreach ($rows as $index => $row) {
            if (! is_array($row)) {
                continue;
            }
            $validTotal++;
            $brand = trim((string) ($row['brand_name'] ?? ''));
            $generic = trim((string) ($row['generic_name'] ?? ''));
            if ($brand === '' || $generic === '') {
                $errors[] = 'Item #'.($index + 1).' skipped: Brand Name and Generic Name are required.';

                continue;
            }

            $dosageForm = $this->csvTransfer->nullableTrimmed($row['dosage_form'] ?? null) ?? 'Tablet';
            $strength = trim((string) ($row['strength'] ?? '')) ?: 'Standard';
            $key = $this->csvTransfer->compositeKey($brand, $strength, $dosageForm);

            $payload = [
                'brand_name' => mb_substr($brand, 0, 255),
                'generic_name' => mb_substr($generic, 0, 255),
                'dosage_form' => mb_substr($dosageForm, 0, 50),
                'strength' => mb_substr($strength, 0, 100),
                'manufacturer' => $this->csvTransfer->nullableTrimmed($row['manufacturer'] ?? null),
                'description' => $this->csvTransfer->nullableTrimmed($row['description'] ?? null),
                'is_active' => $this->csvTransfer->normalizeBoolean($row['is_active'] ?? true),
            ];

            if ($existing->has($key)) {
                if ($strategy === 'update') {
                    $existing->get($key)->update($payload);
                    $updated++;
                } else {
                    $skipped++;
                }

                continue;
            }

            $record = Pharmaceutical::create($payload);
            $existing->put($key, $record);
            $created++;
        }

        return ['total' => $validTotal, 'created' => $created, 'updated' => $updated, 'skipped' => $skipped, 'errors' => $errors];
    }

    /**
     * @param  array<int, mixed>  $rows
     * @return array{total: int, created: int, updated: int, skipped: int, errors: array<int, string>}
     */
    private function syncSymptoms(array $rows, string $strategy): array
    {
        $hasRepertory = Symptom::hasRepertoryColumns();
        $byCode = [];
        $byName = [];
        foreach (Symptom::query()->get() as $symptom) {
            if (filled($symptom->code)) {
                $byCode[$this->csvTransfer->compositeKey((string) $symptom->code)] = $symptom;
            }
            $byName[$this->csvTransfer->compositeKey($symptom->name_en)] = $symptom;
        }

        $created = 0;
        $updated = 0;
        $skipped = 0;
        $errors = [];
        $validTotal = 0;

        foreach ($rows as $index => $row) {
            if (! is_array($row)) {
                continue;
            }
            $validTotal++;
            $nameEn = trim((string) ($row['name_en'] ?? ''));
            if ($nameEn === '') {
                $errors[] = 'Item #'.($index + 1).' skipped: Name (EN) is required.';

                continue;
            }

            $code = $this->csvTransfer->nullableTrimmed($row['code'] ?? null);
            $codeKey = $code !== null ? $this->csvTransfer->compositeKey($code) : null;
            $nameKey = $this->csvTransfer->compositeKey($nameEn);
            $existing = ($codeKey !== null ? ($byCode[$codeKey] ?? null) : null) ?? ($byName[$nameKey] ?? null);

            $payload = [
                'code' => $code,
                'name_en' => mb_substr($nameEn, 0, 255),
                'name_bn' => $this->csvTransfer->nullableTrimmed($row['name_bn'] ?? null),
                'category' => $this->csvTransfer->nullableTrimmed($row['category'] ?? null) ?? 'generalities',
                'modalities' => $this->csvTransfer->nullableTrimmed($row['modalities'] ?? null),
                'is_active' => $this->csvTransfer->normalizeBoolean($row['is_active'] ?? true),
            ];

            if ($hasRepertory) {
                $payload['rubric_path'] = $this->csvTransfer->nullableTrimmed($row['rubric_path'] ?? null);
                $payload['repertory_source'] = $this->csvTransfer->nullableTrimmed($row['repertory_source'] ?? null);
                $payload['cross_references'] = $this->csvTransfer->nullableTrimmed($row['cross_references'] ?? null);
            }

            if ($existing !== null) {
                if ($strategy === 'update') {
                    $existing->update($payload);
                    $updated++;
                } else {
                    $skipped++;
                }

                continue;
            }

            $record = Symptom::create($payload);
            if ($codeKey !== null) {
                $byCode[$codeKey] = $record;
            }
            $byName[$nameKey] = $record;
            $created++;
        }

        return ['total' => $validTotal, 'created' => $created, 'updated' => $updated, 'skipped' => $skipped, 'errors' => $errors];
    }

    /**
     * @param  array<int, mixed>  $rows
     * @return array{total: int, created: int, updated: int, skipped: int, errors: array<int, string>}
     */
    private function syncSymptomMedicineMaps(
        array $rows,
        string $strategy,
        bool $preserveApprovedMaps,
        ?User $user
    ): array {
        $symptomsByCode = [];
        $symptomsByName = [];
        foreach (Symptom::query()->get(['id', 'code', 'name_en']) as $symptom) {
            if (filled($symptom->code)) {
                $symptomsByCode[$this->csvTransfer->compositeKey((string) $symptom->code)] = $symptom;
            }
            $symptomsByName[$this->csvTransfer->compositeKey($symptom->name_en)] = $symptom;
        }

        $medicinesByNamePotency = [];
        /** @var Collection<string, Collection<int, Medicine>> $medicinesByName */
        $medicinesByName = collect();
        foreach (Medicine::query()->orderByDesc('is_active')->orderBy('id')->get(['id', 'name', 'potency', 'is_active']) as $med) {
            $medicinesByNamePotency[$this->csvTransfer->compositeKey($med->name, $med->potency)] = $med;
            $nameKey = $this->csvTransfer->compositeKey($med->name);
            if (! $medicinesByName->has($nameKey)) {
                $medicinesByName->put($nameKey, collect());
            }
            $medicinesByName->get($nameKey)->push($med);
        }

        $activeMaps = [];
        $trashedMaps = [];
        foreach (SymptomMedicineMap::withTrashed()->get() as $mapping) {
            $pair = $mapping->symptom_id.':'.$mapping->medicine_id;
            if ($mapping->trashed()) {
                $trashedMaps[$pair] = $mapping;
            } elseif (! isset($activeMaps[$pair])) {
                $activeMaps[$pair] = $mapping;
            }
        }

        $created = 0;
        $updated = 0;
        $skipped = 0;
        $errors = [];
        $validTotal = 0;

        foreach ($rows as $index => $row) {
            if (! is_array($row)) {
                continue;
            }
            $validTotal++;

            $symptomCode = $this->csvTransfer->nullableTrimmed($row['symptom_code'] ?? null);
            $symptomName = trim((string) ($row['symptom_name_en'] ?? ($row['symptom_name'] ?? '')));
            $medicineName = trim((string) ($row['medicine_name'] ?? ''));
            $medicinePotency = trim((string) ($row['medicine_potency'] ?? ($row['potency'] ?? '')));

            $symptom = ($symptomCode !== null ? ($symptomsByCode[$this->csvTransfer->compositeKey($symptomCode)] ?? null) : null)
                ?? ($symptomName !== '' ? ($symptomsByName[$this->csvTransfer->compositeKey($symptomName)] ?? null) : null);

            if (! $symptom) {
                $errors[] = 'Mapping #'.($index + 1).' skipped: symptom rubric "'.($symptomName ?: $symptomCode).'" not found.';

                continue;
            }

            $medicine = null;
            if ($medicineName !== '' && $medicinePotency !== '') {
                $medicine = $medicinesByNamePotency[$this->csvTransfer->compositeKey($medicineName, $medicinePotency)] ?? null;
            }
            if (! $medicine && $medicineName !== '') {
                $candidates = $medicinesByName->get($this->csvTransfer->compositeKey($medicineName));
                if ($candidates !== null && $candidates->isNotEmpty()) {
                    $medicine = $candidates->firstWhere('is_active', true) ?? $candidates->first();
                }
            }

            if (! $medicine) {
                $errors[] = 'Mapping #'.($index + 1).' skipped: medicine "'.$medicineName.'" not found.';

                continue;
            }

            $pair = $symptom->id.':'.$medicine->id;
            $priority = is_numeric($row['priority'] ?? null) ? max(1, min(9999, (int) $row['priority'])) : 1;
            $incomingApproved = $preserveApprovedMaps
                && (($row['review_status'] ?? null) === 'approved' || ($row['is_approved'] ?? false) === true);

            $baseAttributes = [
                'symptom_id' => $symptom->id,
                'medicine_id' => $medicine->id,
                'priority' => $priority,
                'note' => $this->csvTransfer->nullableTrimmed($row['note'] ?? null),
                'source_title' => $this->csvTransfer->nullableTrimmed($row['source_title'] ?? null),
                'source_author' => $this->csvTransfer->nullableTrimmed($row['source_author'] ?? null),
                'source_edition' => $this->csvTransfer->nullableTrimmed($row['source_edition'] ?? null),
                'source_page' => $this->csvTransfer->nullableTrimmed($row['source_page'] ?? null),
                'source_url' => $this->csvTransfer->nullableTrimmed($row['source_url'] ?? null),
                'updated_by' => $user?->id,
            ];

            if (isset($activeMaps[$pair])) {
                if ($strategy === 'skip') {
                    $skipped++;

                    continue;
                }

                $existingMap = $activeMaps[$pair];
                $alreadyApproved = (bool) $existingMap->is_approved || $existingMap->review_status === 'approved';
                if ($incomingApproved || $alreadyApproved) {
                    $baseAttributes['review_status'] = 'approved';
                    $baseAttributes['is_approved'] = true;
                    $baseAttributes['reviewed_by'] = $existingMap->reviewed_by ?? $user?->id;
                    $baseAttributes['reviewer_name'] = $existingMap->reviewer_name ?? $user?->name;
                    $baseAttributes['reviewed_at'] = $existingMap->reviewed_at ?? now();
                } else {
                    $baseAttributes['review_status'] = 'draft';
                    $baseAttributes['is_approved'] = false;
                }

                $existingMap->update($baseAttributes);
                $updated++;

                continue;
            }

            if ($incomingApproved) {
                $baseAttributes['review_status'] = 'approved';
                $baseAttributes['is_approved'] = true;
                $baseAttributes['reviewed_by'] = $user?->id;
                $baseAttributes['reviewer_name'] = $user?->name;
                $baseAttributes['reviewed_at'] = now();
            } else {
                $baseAttributes['review_status'] = 'draft';
                $baseAttributes['is_approved'] = false;
            }

            if (isset($trashedMaps[$pair])) {
                $restored = $trashedMaps[$pair];
                $restored->restore();
                $restored->update($baseAttributes);
                unset($trashedMaps[$pair]);
                $activeMaps[$pair] = $restored;
                $updated++;

                continue;
            }

            $createdMap = SymptomMedicineMap::create([
                ...$baseAttributes,
                'created_by' => $user?->id,
            ]);
            $activeMaps[$pair] = $createdMap;
            $created++;
        }

        return ['total' => $validTotal, 'created' => $created, 'updated' => $updated, 'skipped' => $skipped, 'errors' => $errors];
    }

    /**
     * @param  array<int, mixed>  $rows
     * @return array{total: int, created: int, updated: int, skipped: int, errors: array<int, string>}
     */
    private function syncLabInvestigations(array $rows, string $strategy): array
    {
        $allowedCategories = ['hematology', 'biochemistry', 'radiology', 'ultrasound', 'microbiology', 'other'];
        $allowedSpecimens = ['blood', 'urine', 'stool', 'sputum', 'swab', 'imaging', 'tissue', 'other'];

        $byCode = [];
        $byName = [];
        foreach (LabInvestigation::query()->get() as $test) {
            if (filled($test->code)) {
                $byCode[$this->csvTransfer->compositeKey((string) $test->code)] = $test;
            }
            $byName[$this->csvTransfer->compositeKey($test->name)] = $test;
        }

        $created = 0;
        $updated = 0;
        $skipped = 0;
        $errors = [];
        $validTotal = 0;

        foreach ($rows as $index => $row) {
            if (! is_array($row)) {
                continue;
            }
            $validTotal++;
            $name = trim((string) ($row['name'] ?? ''));
            if ($name === '') {
                $errors[] = 'Item #'.($index + 1).' skipped: Test Name is required.';

                continue;
            }

            $code = $this->csvTransfer->nullableTrimmed($row['code'] ?? null);
            $codeKey = $code !== null ? $this->csvTransfer->compositeKey($code) : null;
            $nameKey = $this->csvTransfer->compositeKey($name);
            $existing = ($codeKey !== null ? ($byCode[$codeKey] ?? null) : null) ?? ($byName[$nameKey] ?? null);

            $rawCat = strtolower(trim((string) ($row['category'] ?? 'other')));
            $category = in_array($rawCat, $allowedCategories, true) ? $rawCat : 'other';

            $rawSpec = strtolower(trim((string) ($row['specimen_type'] ?? 'blood')));
            $specimen = in_array($rawSpec, $allowedSpecimens, true) ? $rawSpec : 'blood';

            $cost = isset($row['standard_cost']) && is_numeric($row['standard_cost'])
                ? max(0.0, (float) $row['standard_cost'])
                : 0.0;

            $payload = [
                'code' => $code !== null ? mb_substr($code, 0, 50) : null,
                'name' => mb_substr($name, 0, 255),
                'name_bn' => $this->csvTransfer->nullableTrimmed($row['name_bn'] ?? null),
                'category' => $category,
                'specimen_type' => $specimen,
                'standard_cost' => round($cost, 2),
                'turnaround_time' => $this->csvTransfer->nullableTrimmed($row['turnaround_time'] ?? null),
                'reference_range' => $this->csvTransfer->nullableTrimmed($row['reference_range'] ?? null),
                'default_instructions' => $this->csvTransfer->nullableTrimmed($row['default_instructions'] ?? null),
                'is_active' => $this->csvTransfer->normalizeBoolean($row['is_active'] ?? true),
            ];

            if ($existing !== null) {
                if ($strategy === 'update') {
                    $existing->update($payload);
                    $updated++;
                } else {
                    $skipped++;
                }

                continue;
            }

            $record = LabInvestigation::create($payload);
            if ($codeKey !== null) {
                $byCode[$codeKey] = $record;
            }
            $byName[$nameKey] = $record;
            $created++;
        }

        return ['total' => $validTotal, 'created' => $created, 'updated' => $updated, 'skipped' => $skipped, 'errors' => $errors];
    }

    /**
     * @param  array<int, mixed>  $rows
     * @param  class-string<AdviceItem|FoodRestriction>  $modelClass
     * @param  list<string>  $allowedCategories
     * @return array{total: int, created: int, updated: int, skipped: int, errors: array<int, string>}
     */
    private function syncGuidelines(
        array $rows,
        string $strategy,
        string $modelClass,
        array $allowedCategories,
        string $defaultCategory
    ): array {
        $existing = $modelClass::query()->get()->keyBy(
            fn (AdviceItem|FoodRestriction $item): string => $this->csvTransfer->compositeKey($item->text_bn)
        );

        $created = 0;
        $updated = 0;
        $skipped = 0;
        $errors = [];
        $validTotal = 0;

        foreach ($rows as $index => $row) {
            if (! is_array($row)) {
                continue;
            }
            $validTotal++;
            $textBn = trim((string) ($row['text_bn'] ?? ''));
            if ($textBn === '') {
                $errors[] = 'Item #'.($index + 1).' skipped: Text (BN) is required.';

                continue;
            }

            $rawCat = strtolower(trim((string) ($row['category'] ?? $defaultCategory)));
            $category = in_array($rawCat, $allowedCategories, true) ? $rawCat : $defaultCategory;

            $payload = [
                'text_bn' => $textBn,
                'text_en' => $this->csvTransfer->nullableTrimmed($row['text_en'] ?? null),
                'category' => $category,
                'is_default' => $this->csvTransfer->normalizeBoolean($row['is_default'] ?? false, false),
                'is_active' => $this->csvTransfer->normalizeBoolean($row['is_active'] ?? true),
                'sort_order' => is_numeric($row['sort_order'] ?? null) ? max(0, (int) $row['sort_order']) : 0,
            ];

            $key = $this->csvTransfer->compositeKey($textBn);
            if ($existing->has($key)) {
                if ($strategy === 'update') {
                    $existing->get($key)->update($payload);
                    $updated++;
                } else {
                    $skipped++;
                }

                continue;
            }

            $record = $modelClass::create($payload);
            $existing->put($key, $record);
            $created++;
        }

        return ['total' => $validTotal, 'created' => $created, 'updated' => $updated, 'skipped' => $skipped, 'errors' => $errors];
    }

    /**
     * @param  array<int, mixed>  $rows
     * @return array{total: int, created: int, updated: int, skipped: int, errors: array<int, string>}
     */
    private function syncMedicineBatches(array $rows, string $strategy, ?User $user): array
    {
        $medicines = Medicine::query()->get();
        $pharmas = Pharmaceutical::query()->get();
        $existingBatches = MedicineBatch::query()->get()->keyBy(
            fn (MedicineBatch $b): string => $this->csvTransfer->compositeKey($b->batch_number)
        );

        $created = 0;
        $updated = 0;
        $skipped = 0;
        $errors = [];
        $validTotal = 0;

        foreach ($rows as $index => $row) {
            if (! is_array($row)) {
                continue;
            }
            $validTotal++;
            $itemName = trim((string) ($row['item_name'] ?? ''));
            $batchNumber = trim((string) ($row['batch_number'] ?? ''));
            if ($itemName === '' || $batchNumber === '') {
                $errors[] = 'Batch #'.($index + 1).' skipped: Item Name and Batch Number are required.';

                continue;
            }

            $rawType = strtolower(trim((string) ($row['item_type'] ?? 'remedy')));
            $isPharma = str_contains($rawType, 'pharma') || str_contains($rawType, 'allo') || str_contains($rawType, 'conventional');
            $itemType = $isPharma ? 'pharmaceutical' : 'remedy';
            $spec = trim((string) ($row['potency_or_strength'] ?? ''));

            $expiryRaw = $this->csvTransfer->nullableTrimmed($row['expiry_date'] ?? null);
            $expiryDate = null;
            if ($expiryRaw !== null && strcasecmp($expiryRaw, 'No Expiry') !== 0) {
                try {
                    $expiryDate = Carbon::parse($expiryRaw)->toDateString();
                } catch (Throwable) {
                    $errors[] = "Batch '{$batchNumber}' skipped: invalid expiry date '{$expiryRaw}'.";

                    continue;
                }
            }

            $purchasePrice = is_numeric($row['purchase_price'] ?? null) ? max(0.0, (float) $row['purchase_price']) : 0.0;
            $sellingPrice = is_numeric($row['selling_price'] ?? null) ? max(0.0, (float) $row['selling_price']) : 0.0;
            $reorderLevel = is_numeric($row['reorder_level'] ?? null) ? max(0.0, (float) $row['reorder_level']) : 5.0;

            $batchKey = $this->csvTransfer->compositeKey($batchNumber);
            if ($existingBatches->has($batchKey)) {
                if ($strategy === 'skip') {
                    $skipped++;

                    continue;
                }

                // Never overwrite Live current_quantity during catalog merge
                $existingBatch = $existingBatches->get($batchKey);
                $existingBatch->update([
                    'expiry_date' => $expiryDate ?? $existingBatch->expiry_date,
                    'purchase_price' => $purchasePrice,
                    'selling_price' => $sellingPrice,
                    'reorder_level' => $reorderLevel,
                    'supplier_name' => $this->csvTransfer->nullableTrimmed($row['supplier_name'] ?? null) ?? $existingBatch->supplier_name,
                    'notes' => $this->csvTransfer->nullableTrimmed($row['notes'] ?? null) ?? $existingBatch->notes,
                    'is_active' => $this->csvTransfer->normalizeBoolean($row['is_active'] ?? true),
                ]);
                $updated++;

                continue;
            }

            $medicineId = null;
            $pharmaId = null;

            if ($itemType === 'remedy') {
                $match = $medicines->first(function (Medicine $m) use ($itemName, $spec): bool {
                    $sameName = mb_strtolower($m->name) === mb_strtolower($itemName);

                    return $sameName && ($spec === '' || mb_strtolower((string) $m->potency) === mb_strtolower($spec));
                }) ?? $medicines->first(fn (Medicine $m): bool => mb_strtolower($m->name) === mb_strtolower($itemName));

                if (! $match) {
                    $errors[] = "Batch '{$batchNumber}' skipped: medicine '{$itemName}' not found.";

                    continue;
                }
                $medicineId = $match->id;
            } else {
                $match = $pharmas->first(function (Pharmaceutical $p) use ($itemName, $spec): bool {
                    $sameName = mb_strtolower($p->brand_name) === mb_strtolower($itemName);

                    return $sameName && ($spec === '' || mb_strtolower((string) $p->strength) === mb_strtolower($spec));
                }) ?? $pharmas->first(fn (Pharmaceutical $p): bool => mb_strtolower($p->brand_name) === mb_strtolower($itemName));

                if (! $match) {
                    $errors[] = "Batch '{$batchNumber}' skipped: pharmaceutical '{$itemName}' not found.";

                    continue;
                }
                $pharmaId = $match->id;
            }

            $initialQty = is_numeric($row['initial_quantity'] ?? null) ? max(0.0, (float) $row['initial_quantity']) : 0.0;
            $unit = $this->csvTransfer->nullableTrimmed($row['unit'] ?? null) ?? 'units';
            $purchaseDateRaw = $this->csvTransfer->nullableTrimmed($row['purchase_date'] ?? null);
            $purchaseDate = now()->toDateString();
            if ($purchaseDateRaw !== null) {
                try {
                    $purchaseDate = Carbon::parse($purchaseDateRaw)->toDateString();
                } catch (Throwable) {
                    $purchaseDate = now()->toDateString();
                }
            }

            $batch = $this->inventoryService->receiveStock([
                'item_type' => $itemType,
                'medicine_id' => $medicineId,
                'pharmaceutical_id' => $pharmaId,
                'batch_number' => mb_substr($batchNumber, 0, 100),
                'potency' => $itemType === 'remedy' ? ($this->csvTransfer->nullableTrimmed($row['potency'] ?? null) ?? ($spec !== '' ? $spec : null)) : null,
                'form' => $this->csvTransfer->nullableTrimmed($row['form'] ?? null),
                'expiry_date' => $expiryDate,
                'purchase_date' => $purchaseDate,
                'purchase_price' => $purchasePrice,
                'selling_price' => $sellingPrice,
                'initial_quantity' => $initialQty,
                'unit' => mb_substr($unit, 0, 50),
                'reorder_level' => $reorderLevel,
                'supplier_name' => $this->csvTransfer->nullableTrimmed($row['supplier_name'] ?? null),
                'notes' => $this->csvTransfer->nullableTrimmed($row['notes'] ?? null),
                'is_active' => $this->csvTransfer->normalizeBoolean($row['is_active'] ?? true),
            ], $user);

            $existingBatches->put($batchKey, $batch);
            $created++;
        }

        return ['total' => $validTotal, 'created' => $created, 'updated' => $updated, 'skipped' => $skipped, 'errors' => $errors];
    }
}
