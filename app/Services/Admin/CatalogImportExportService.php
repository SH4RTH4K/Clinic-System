<?php

declare(strict_types=1);

namespace App\Services\Admin;

use App\Models\AdviceItem;
use App\Models\AppointmentRequest;
use App\Models\Doctor;
use App\Models\DoctorLeave;
use App\Models\DoctorSchedule;
use App\Models\FoodRestriction;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\LabInvestigation;
use App\Models\Manufacturer;
use App\Models\Medicine;
use App\Models\MedicineBatch;
use App\Models\Patient;
use App\Models\PatientNotification;
use App\Models\PatientNumberingProfile;
use App\Models\PatientQueueToken;
use App\Models\Payment;
use App\Models\Pharmaceutical;
use App\Models\StockTransaction;
use App\Models\Symptom;
use App\Models\SymptomMedicineMap;
use App\Models\User;
use App\Models\Visit;
use App\Services\BillingService;
use App\Services\CommunicationService;
use App\Services\InventoryService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CatalogImportExportService
{
    public function __construct(
        private readonly CsvDataTransferService $csvTransfer,
        private readonly InventoryService $inventoryService,
        private readonly BillingService $billingService,
        private readonly CommunicationService $communicationService,
    ) {}

    /**
     * Format standardized flash messages for catalog imports.
     *
     * @param  array{total_rows: int, created: int, updated: int, skipped: int, errors: array<int, string>}  $result
     * @return array{success: string, warning: ?string}
     */
    public function formatImportSummary(string $label, array $result): array
    {
        $success = "{$label} import completed: {$result['created']} added, {$result['updated']} updated, {$result['skipped']} skipped (out of {$result['total_rows']} total rows).";
        $warning = null;

        if ($result['errors'] !== []) {
            $slice = implode(' | ', array_slice($result['errors'], 0, 5));
            if (count($result['errors']) > 5) {
                $slice .= ' ...and '.(count($result['errors']) - 5).' more.';
            }
            $warning = 'Some rows had validation notices: '.$slice;
        }

        return [
            'success' => $success,
            'warning' => $warning,
        ];
    }

    // =========================================================================
    // 1. Symptom-Medicine Repertory Knowledge Graph (Export + Template)
    // =========================================================================

    public function exportSymptomMaps(Request $request): StreamedResponse
    {
        $search = $request->query('search');
        $status = $request->query('status', 'all');
        $priority = $request->query('priority');
        $category = $request->query('category');
        $symptomId = $request->query('symptom_id');
        $medicineId = $request->query('medicine_id');
        $trashed = $request->query('trashed', 'with');

        $query = SymptomMedicineMap::query()->with(['symptom', 'medicine']);

        if ($trashed === 'only') {
            $query->onlyTrashed();
        } elseif ($trashed !== 'without') {
            $query->withTrashed();
        }

        $query->search($search)
            ->filterStatus($status)
            ->filterPriority($priority)
            ->filterChapter($category)
            ->filterSymptom($symptomId)
            ->filterMedicine($medicineId)
            ->orderBy('priority', 'asc')
            ->latest('id');

        $rows = $query->get()->map(fn (SymptomMedicineMap $m): array => [
            $m->symptom?->name_en ?? '',
            $m->medicine?->name ?? '',
            $m->priority ?? 1,
            $m->note ?? '',
            $m->source_title ?? '',
            $m->source_author ?? '',
            $m->source_edition ?? '',
            $m->source_page ?? '',
            $m->source_url ?? '',
            $m->review_status ?? ($m->is_approved ? 'approved' : 'draft'),
        ]);

        return $this->csvTransfer->streamNumberedCsv(
            'repertory-mappings-'.now()->format('Y-m-d').'.csv',
            [
                'symptom_name',
                'medicine_name',
                'priority',
                'note',
                'source_title',
                'source_author',
                'source_edition',
                'source_page',
                'source_url',
                'review_status',
            ],
            $rows
        );
    }

    public function templateSymptomMaps(): StreamedResponse
    {
        $sampleSymptom = Symptom::where('is_active', true)->value('name_en') ?? 'Vertigo on rising from bed';
        $sampleMedicine = Medicine::where('is_active', true)->value('name') ?? 'Bryonia Alba';

        return $this->csvTransfer->streamCsv(
            'repertory-mappings-import-template.csv',
            [
                'symptom_name',
                'medicine_name',
                'priority',
                'note',
                'source_title',
                'source_author',
                'source_edition',
                'source_page',
                'source_url',
            ],
            [
                [$sampleSymptom, $sampleMedicine, '4', 'Worse from least motion', 'Kent Repertory', 'Dr. J.T. Kent', '6th American Ed.', '101', ''],
            ]
        );
    }

    // =========================================================================
    // 2. Repertory Symptoms / Rubrics (Export + Template + Import)
    // =========================================================================

    public function exportSymptoms(Request $request): StreamedResponse
    {
        $query = Symptom::query()->withCount('medicines');

        if ($search = $request->input('search')) {
            $query->search((string) $search);
        }
        if ($category = $request->input('category')) {
            $query->category((string) $category);
        }
        if ($status = $request->input('status')) {
            if ($status === 'active') {
                $query->where('is_active', true);
            } elseif ($status === 'inactive') {
                $query->where('is_active', false);
            }
        }
        if ($mapped = $request->input('mapped')) {
            if ($mapped === 'mapped') {
                $query->has('medicines');
            } elseif ($mapped === 'unmapped') {
                $query->doesntHave('medicines');
            }
        }

        $hasRep = Symptom::hasRepertoryColumns();

        $rows = $query->orderBy('name_en')->get()->map(fn (Symptom $s): array => [
            $s->code ?? '',
            $s->name_en,
            $s->name_bn ?? '',
            $s->category ?? 'generalities',
            $hasRep ? ($s->rubric_path ?? '') : '',
            $hasRep ? ($s->repertory_source ?? '') : '',
            $s->modalities ?? '',
            $hasRep ? ($s->cross_references ?? '') : '',
            $s->is_active ? '1' : '0',
            $s->medicines_count ?? 0,
        ]);

        return $this->csvTransfer->streamNumberedCsv(
            'repertory-symptoms-catalog-'.now()->format('Y-m-d').'.csv',
            ['Code', 'Name (EN)', 'Name (BN)', 'Chapter', 'Rubric Path', 'Repertory Source', 'Modalities', 'Cross References', 'Is Active', 'Mapped Remedies (Ref)'],
            $rows
        );
    }

    public function templateSymptoms(): StreamedResponse
    {
        return $this->csvTransfer->streamCsv(
            'symptoms-import-template.csv',
            ['Code', 'Name (EN)', 'Name (BN)', 'Chapter', 'Rubric Path', 'Repertory Source', 'Modalities', 'Cross References', 'Is Active'],
            [
                ['MIND-99', 'Anxiety of conscience', 'বিবেকের উদ্বেগ ও অস্থিরতা', 'mind', 'MIND > ANXIETY > conscience, of', 'Synthesis 8.1v', '< night, > open air', 'FEAR, RESTLESSNESS', '1'],
                ['GEN-99', 'Weakness after acute illness', 'তীব্র রোগের পর দুর্বলতা', 'generalities', 'GENERALITIES > WEAKNESS > illness, after', 'Kent Repertory', '< exertion, morning', 'CONVALESCENCE', '1'],
            ]
        );
    }

    /**
     * @return array{total_rows: int, created: int, updated: int, skipped: int, errors: array<int, string>}
     */
    public function importSymptoms(UploadedFile $file, string $strategy = 'skip'): array
    {
        $rows = $this->csvTransfer->parseUploadedFile(
            $file,
            [
                'code' => ['code', 'rubriccode', 'symcode'],
                'name_en' => ['nameen', 'name', 'symptom', 'rubric', 'titleen', 'englishname'],
                'name_bn' => ['namebn', 'bengaliname', 'bangla', 'titlebn'],
                'category' => ['category', 'chapter', 'repertorychapter'],
                'rubric_path' => ['rubricpath', 'path', 'hierarchy'],
                'repertory_source' => ['repertorysource', 'source', 'repertory'],
                'modalities' => ['modalities', 'modality', 'aggravationamelioration'],
                'cross_references' => ['crossreferences', 'crossref', 'seealso'],
                'is_active' => ['isactive', 'active', 'status'],
            ],
            ['name_en'],
            ['symptoms', 'data']
        );

        $hasRep = Symptom::hasRepertoryColumns();
        $existingByCode = [];
        $existingByName = [];

        foreach (Symptom::query()->get() as $symptom) {
            if (filled($symptom->code)) {
                $existingByCode[$this->csvTransfer->compositeKey((string) $symptom->code)] = $symptom;
            }
            $existingByName[$this->csvTransfer->compositeKey($symptom->name_en)] = $symptom;
        }

        $created = 0;
        $updated = 0;
        $skipped = 0;
        $errors = [];

        DB::transaction(function () use ($rows, $strategy, $hasRep, &$existingByCode, &$existingByName, &$created, &$updated, &$skipped, &$errors): void {
            foreach ($rows as $index => $row) {
                $line = $index + 2;
                $nameEn = trim((string) ($row['name_en'] ?? ''));
                if ($nameEn === '') {
                    $errors[] = "Row {$line}: Name (EN) is required.";

                    continue;
                }

                $code = $this->csvTransfer->nullableTrimmed($row['code'] ?? null);
                $codeKey = $code !== null ? $this->csvTransfer->compositeKey($code) : null;
                $nameKey = $this->csvTransfer->compositeKey($nameEn);
                $existing = ($codeKey !== null ? ($existingByCode[$codeKey] ?? null) : null) ?? ($existingByName[$nameKey] ?? null);

                $payload = [
                    'code' => $code,
                    'name_en' => mb_substr($nameEn, 0, 255),
                    'name_bn' => $this->csvTransfer->nullableTrimmed($row['name_bn'] ?? null),
                    'category' => $this->csvTransfer->nullableTrimmed($row['category'] ?? null) ?? 'generalities',
                    'modalities' => $this->csvTransfer->nullableTrimmed($row['modalities'] ?? null),
                    'is_active' => $this->csvTransfer->normalizeBoolean($row['is_active'] ?? true),
                ];

                if ($hasRep) {
                    $payload['rubric_path'] = $this->csvTransfer->nullableTrimmed($row['rubric_path'] ?? null);
                    $payload['repertory_source'] = $this->csvTransfer->nullableTrimmed($row['repertory_source'] ?? null);
                    $payload['cross_references'] = $this->csvTransfer->nullableTrimmed($row['cross_references'] ?? null);
                }

                if ($existing !== null) {
                    if ($strategy === 'skip') {
                        $skipped++;

                        continue;
                    }
                    if ($strategy === 'update') {
                        $existing->update($payload);
                        $updated++;

                        continue;
                    }
                }

                $createdRecord = Symptom::create($payload);
                if ($codeKey !== null) {
                    $existingByCode[$codeKey] = $createdRecord;
                }
                $existingByName[$nameKey] = $createdRecord;
                $created++;
            }
        });

        return [
            'total_rows' => count($rows),
            'created' => $created,
            'updated' => $updated,
            'skipped' => $skipped,
            'errors' => $errors,
        ];
    }

    // =========================================================================
    // 3. Pharmaceuticals (Template + Import)
    // =========================================================================

    public function templatePharmaceuticals(): StreamedResponse
    {
        return $this->csvTransfer->streamCsv(
            'pharmaceuticals-import-template.csv',
            ['Brand Name', 'Generic Name', 'Dosage Form', 'Strength', 'Manufacturer', 'Description', 'Is Active'],
            [
                ['Napa Extend', 'Paracetamol', 'Tablet', '665mg', 'Beximco Pharmaceuticals', 'Extended-release analgesic & antipyretic', '1'],
                ['Seclo', 'Omeprazole', 'Capsule', '20mg', 'Square Pharmaceuticals', 'Proton pump inhibitor for acid-related disorders', '1'],
            ]
        );
    }

    /**
     * @return array{total_rows: int, created: int, updated: int, skipped: int, errors: array<int, string>}
     */
    public function importPharmaceuticals(UploadedFile $file, string $strategy = 'skip'): array
    {
        $rows = $this->csvTransfer->parseUploadedFile(
            $file,
            [
                'brand_name' => ['brandname', 'brand', 'tradename', 'name'],
                'generic_name' => ['genericname', 'generic', 'molecule'],
                'dosage_form' => ['dosageform', 'form', 'type'],
                'strength' => ['strength', 'concentration', 'dose'],
                'manufacturer' => ['manufacturer', 'company', 'vendor', 'lab'],
                'description' => ['description', 'notes', 'indication'],
                'is_active' => ['isactive', 'active', 'status'],
            ],
            ['brand_name', 'generic_name'],
            ['pharmaceuticals', 'data']
        );

        $existing = Pharmaceutical::query()->get()->keyBy(
            fn (Pharmaceutical $p): string => $this->csvTransfer->compositeKey($p->brand_name, $p->strength ?? '', $p->dosage_form ?? '')
        );

        $created = 0;
        $updated = 0;
        $skipped = 0;
        $errors = [];

        DB::transaction(function () use ($rows, $strategy, $existing, &$created, &$updated, &$skipped, &$errors): void {
            foreach ($rows as $index => $row) {
                $line = $index + 2;
                $brand = trim((string) ($row['brand_name'] ?? ''));
                $generic = trim((string) ($row['generic_name'] ?? ''));

                if ($brand === '' || $generic === '') {
                    $errors[] = "Row {$line}: Brand Name and Generic Name are required.";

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
                    $record = $existing->get($key);
                    if ($strategy === 'skip') {
                        $skipped++;

                        continue;
                    }
                    if ($strategy === 'update') {
                        $record->update($payload);
                        $updated++;

                        continue;
                    }
                }

                $record = Pharmaceutical::create($payload);
                $existing->put($key, $record);
                $created++;
            }
        });

        return [
            'total_rows' => count($rows),
            'created' => $created,
            'updated' => $updated,
            'skipped' => $skipped,
            'errors' => $errors,
        ];
    }

    // =========================================================================
    // 4. Lab Investigations (Export + Template + Import)
    // =========================================================================

    public function exportLabInvestigations(Request $request): StreamedResponse
    {
        $query = LabInvestigation::query();

        if ($search = $request->input('search')) {
            $query->search((string) $search);
        }
        if ($category = $request->input('category')) {
            $query->category((string) $category);
        }
        if ($specimen = $request->input('specimen')) {
            $query->specimen((string) $specimen);
        }
        if ($status = $request->input('status')) {
            if ($status === 'active') {
                $query->where('is_active', true);
            } elseif ($status === 'inactive') {
                $query->where('is_active', false);
            }
        }

        $rows = $query->orderBy('name')->get()->map(fn (LabInvestigation $t): array => [
            $t->code ?? '',
            $t->name,
            $t->name_bn ?? '',
            $t->category,
            $t->specimen_type,
            number_format((float) ($t->standard_cost ?? 0), 2, '.', ''),
            $t->turnaround_time ?? '',
            $t->reference_range ?? '',
            $t->default_instructions ?? '',
            $t->is_active ? '1' : '0',
        ]);

        return $this->csvTransfer->streamNumberedCsv(
            'lab-investigations-catalog-'.now()->format('Y-m-d').'.csv',
            ['Code', 'Test Name', 'Name (BN)', 'Category', 'Specimen Type', 'Standard Cost (BDT)', 'Turnaround Time', 'Reference Range', 'Default Instructions', 'Is Active'],
            $rows
        );
    }

    public function templateLabInvestigations(): StreamedResponse
    {
        return $this->csvTransfer->streamCsv(
            'lab-investigations-import-template.csv',
            ['Code', 'Test Name', 'Name (BN)', 'Category', 'Specimen Type', 'Standard Cost', 'Turnaround Time', 'Reference Range', 'Default Instructions', 'Is Active'],
            [
                ['CBC', 'Complete Blood Count (CBC)', 'কমপ্লিট ব্লাড কাউন্ট (রক্তের পূর্ণ পরীক্ষা)', 'hematology', 'blood', '450.00', '4 hours', 'Hb: 12-16 g/dL', 'No fasting required', '1'],
                ['FBS', 'Fasting Blood Sugar (FBS)', 'খালি পেটে রক্তের শর্করা', 'biochemistry', 'blood', '200.00', '2 hours', '70-99 mg/dL', 'Minimum 8 hours overnight fasting', '1'],
            ]
        );
    }

    /**
     * @return array{total_rows: int, created: int, updated: int, skipped: int, errors: array<int, string>}
     */
    public function importLabInvestigations(UploadedFile $file, string $strategy = 'skip'): array
    {
        $allowedCategories = ['hematology', 'biochemistry', 'radiology', 'ultrasound', 'microbiology', 'other'];
        $allowedSpecimens = ['blood', 'urine', 'stool', 'sputum', 'swab', 'imaging', 'tissue', 'other'];

        $rows = $this->csvTransfer->parseUploadedFile(
            $file,
            [
                'code' => ['code', 'testcode', 'shortcode'],
                'name' => ['name', 'testname', 'investigation', 'investigationtestname'],
                'name_bn' => ['namebn', 'bengaliname', 'bangla'],
                'category' => ['category', 'discipline', 'department'],
                'specimen_type' => ['specimentype', 'specimen', 'sample'],
                'standard_cost' => ['standardcost', 'standardcostbdt', 'fee', 'price', 'cost'],
                'turnaround_time' => ['turnaroundtime', 'tat', 'duration'],
                'reference_range' => ['referencerange', 'normalrange', 'range'],
                'default_instructions' => ['defaultinstructions', 'instructions', 'preparation'],
                'is_active' => ['isactive', 'active', 'status'],
            ],
            ['name'],
            ['lab_investigations', 'tests', 'data']
        );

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

        DB::transaction(function () use ($rows, $strategy, $allowedCategories, $allowedSpecimens, &$byCode, &$byName, &$created, &$updated, &$skipped, &$errors): void {
            foreach ($rows as $index => $row) {
                $line = $index + 2;
                $name = trim((string) ($row['name'] ?? ''));
                if ($name === '') {
                    $errors[] = "Row {$line}: Test Name is required.";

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
                    if ($strategy === 'skip') {
                        $skipped++;

                        continue;
                    }
                    if ($strategy === 'update') {
                        $existing->update($payload);
                        $updated++;

                        continue;
                    }
                }

                $record = LabInvestigation::create($payload);
                if ($codeKey !== null) {
                    $byCode[$codeKey] = $record;
                }
                $byName[$nameKey] = $record;
                $created++;
            }
        });

        return [
            'total_rows' => count($rows),
            'created' => $created,
            'updated' => $updated,
            'skipped' => $skipped,
            'errors' => $errors,
        ];
    }

    // =========================================================================
    // 5. Manufacturers (Export + Template + Import)
    // =========================================================================

    public function exportManufacturers(Request $request): StreamedResponse
    {
        $query = Manufacturer::query();

        if ($search = $request->input('search')) {
            $query->search((string) $search);
        }
        if ($request->filled('type') && $request->input('type') !== 'all') {
            $query->type((string) $request->input('type'));
        }
        if ($request->filled('status') && $request->input('status') !== 'all') {
            $query->where('is_active', $request->input('status') === 'active');
        }

        $rows = $query->orderBy('name')->get()->map(fn (Manufacturer $m): array => [
            $m->name,
            $m->short_name ?? '',
            $m->name_bn ?? '',
            $m->type,
            $m->contact_person ?? '',
            $m->phone ?? '',
            $m->email ?? '',
            $m->address ?? '',
            $m->website ?? '',
            $m->notes ?? '',
            $m->is_active ? '1' : '0',
        ]);

        return $this->csvTransfer->streamNumberedCsv(
            'manufacturers-suppliers-'.now()->format('Y-m-d').'.csv',
            ['Name', 'Short Name', 'Name (BN)', 'Type', 'Contact Person', 'Phone', 'Email', 'Address', 'Website', 'Notes', 'Is Active'],
            $rows
        );
    }

    public function templateManufacturers(): StreamedResponse
    {
        return $this->csvTransfer->streamCsv(
            'manufacturers-import-template.csv',
            ['Name', 'Short Name', 'Name (BN)', 'Type', 'Contact Person', 'Phone', 'Email', 'Address', 'Website', 'Notes', 'Is Active'],
            [
                ['Dr. Willmar Schwabe India', 'Schwabe', 'ডাঃ উইলমার শোয়াবে', 'homeopathic', 'Territory Sales Officer', '01711000000', 'orders@schwabe.example', 'Sector 62, Noida', 'https://schwabeindia.example', 'German/Indian classical homeo supplier', '1'],
                ['Square Pharmaceuticals Ltd.', 'Square', 'স্কয়ার ফার্মাসিউটিক্যালস', 'allopathic', 'Medical Representative', '01811000000', 'desk@square.example', 'Mohakhali, Dhaka', 'https://squarepharma.example', 'Leading allopathic formulary vendor', '1'],
            ]
        );
    }

    /**
     * @return array{total_rows: int, created: int, updated: int, skipped: int, errors: array<int, string>}
     */
    public function importManufacturers(UploadedFile $file, string $strategy = 'skip'): array
    {
        $allowedTypes = ['allopathic', 'homeopathic', 'dual', 'surgical'];

        $rows = $this->csvTransfer->parseUploadedFile(
            $file,
            [
                'name' => ['name', 'companyname', 'manufacturer', 'vendor'],
                'short_name' => ['shortname', 'abbr', 'code'],
                'name_bn' => ['namebn', 'bengaliname', 'bangla'],
                'type' => ['type', 'category'],
                'contact_person' => ['contactperson', 'mr', 'representative'],
                'phone' => ['phone', 'mobile', 'hotline', 'contact'],
                'email' => ['email', 'mail'],
                'address' => ['address', 'location'],
                'website' => ['website', 'url'],
                'notes' => ['notes', 'remarks'],
                'is_active' => ['isactive', 'active', 'status'],
            ],
            ['name'],
            ['manufacturers', 'data']
        );

        $existing = Manufacturer::query()->get()->keyBy(
            fn (Manufacturer $m): string => $this->csvTransfer->compositeKey($m->name)
        );

        $created = 0;
        $updated = 0;
        $skipped = 0;
        $errors = [];

        DB::transaction(function () use ($rows, $strategy, $allowedTypes, $existing, &$created, &$updated, &$skipped, &$errors): void {
            foreach ($rows as $index => $row) {
                $line = $index + 2;
                $name = trim((string) ($row['name'] ?? ''));
                if ($name === '') {
                    $errors[] = "Row {$line}: Manufacturer Name is required.";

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
                    if ($strategy === 'skip') {
                        $skipped++;

                        continue;
                    }
                    if ($strategy === 'update') {
                        $existing->get($key)->update($payload);
                        $updated++;

                        continue;
                    }
                    // manufacturers.name is unique in schema
                    $errors[] = "Row {$line}: Manufacturer '{$name}' already exists; use Skip or Update instead of Append.";
                    $skipped++;

                    continue;
                }

                $record = Manufacturer::create($payload);
                $existing->put($key, $record);
                $created++;
            }
        });

        return [
            'total_rows' => count($rows),
            'created' => $created,
            'updated' => $updated,
            'skipped' => $skipped,
            'errors' => $errors,
        ];
    }

    // =========================================================================
    // 6. Clinical Advice Items & Dietary Restrictions (Export + Template + Import)
    // =========================================================================

    public function exportAdviceItems(Request $request): StreamedResponse
    {
        $query = AdviceItem::query()
            ->search($request->query('search'))
            ->category($request->query('category', 'all'));

        $defaultFilter = $request->query('default', 'all');
        if ($defaultFilter === 'default') {
            $query->where('is_default', true);
        } elseif ($defaultFilter === 'optional') {
            $query->where('is_default', false);
        }

        $status = $request->query('status', 'all');
        if ($status === 'active') {
            $query->where('is_active', true);
        } elseif ($status === 'inactive') {
            $query->where('is_active', false);
        }

        $rows = $query->orderBy('sort_order')->orderBy('id')->get()->map(fn (AdviceItem $item): array => [
            $item->text_bn,
            $item->text_en ?? '',
            $item->category ?? 'general',
            $item->is_default ? '1' : '0',
            $item->is_active ? '1' : '0',
            $item->sort_order ?? 0,
        ]);

        return $this->csvTransfer->streamNumberedCsv(
            'clinical-advice-items-'.now()->format('Y-m-d').'.csv',
            ['Text (BN)', 'Text (EN)', 'Category', 'Is Default', 'Is Active', 'Sort Order'],
            $rows
        );
    }

    public function templateAdviceItems(): StreamedResponse
    {
        return $this->csvTransfer->streamCsv(
            'advice-items-import-template.csv',
            ['Text (BN)', 'Text (EN)', 'Category', 'Is Default', 'Is Active', 'Sort Order'],
            [
                ['ওষুধ সেবনের আধা ঘন্টা আগে ও পরে কিছু খাবেন না', 'Do not eat or drink anything 30 minutes before or after medicine', 'homeopathic', '1', '1', '10'],
                ['পর্যাপ্ত বিশ্রাম নিন ও প্রচুর পরিষ্কার পানি পান করুন', 'Take adequate rest and drink plenty of clean water', 'general', '0', '1', '20'],
            ]
        );
    }

    /**
     * @return array{total_rows: int, created: int, updated: int, skipped: int, errors: array<int, string>}
     */
    public function importAdviceItems(UploadedFile $file, string $strategy = 'skip'): array
    {
        return $this->importBilingualGuideline(
            $file,
            $strategy,
            AdviceItem::class,
            ['general', 'homeopathic', 'diet', 'lifestyle', 'hygiene', 'warning'],
            'general',
            ['advice_items', 'advice', 'data']
        );
    }

    public function exportFoodRestrictions(Request $request): StreamedResponse
    {
        $query = FoodRestriction::query()
            ->search($request->query('search'))
            ->category($request->query('category', 'all'));

        $defaultFilter = $request->query('default', 'all');
        if ($defaultFilter === 'default') {
            $query->where('is_default', true);
        } elseif ($defaultFilter === 'optional') {
            $query->where('is_default', false);
        }

        $status = $request->query('status', 'all');
        if ($status === 'active') {
            $query->where('is_active', true);
        } elseif ($status === 'inactive') {
            $query->where('is_active', false);
        }

        $rows = $query->orderBy('sort_order')->orderBy('id')->get()->map(fn (FoodRestriction $item): array => [
            $item->text_bn,
            $item->text_en ?? '',
            $item->category ?? 'general',
            $item->is_default ? '1' : '0',
            $item->is_active ? '1' : '0',
            $item->sort_order ?? 0,
        ]);

        return $this->csvTransfer->streamNumberedCsv(
            'food-restrictions-'.now()->format('Y-m-d').'.csv',
            ['Text (BN)', 'Text (EN)', 'Category', 'Is Default', 'Is Active', 'Sort Order'],
            $rows
        );
    }

    public function templateFoodRestrictions(): StreamedResponse
    {
        return $this->csvTransfer->streamCsv(
            'food-restrictions-import-template.csv',
            ['Text (BN)', 'Text (EN)', 'Category', 'Is Default', 'Is Active', 'Sort Order'],
            [
                ['কাঁচা পেঁয়াজ, রসুন, কফি ও তীব্র সুগন্ধি পরিহার করুন', 'Avoid raw onion, garlic, coffee, and strong perfumes', 'homeopathic_antidote', '1', '1', '10'],
                ['অতিরিক্ত তেল-মশলাযুক্ত ও ভাজাপোড়া খাবার বর্জন করুন', 'Avoid overly oily, spicy, and deep-fried foods', 'spicy_oily', '0', '1', '20'],
            ]
        );
    }

    /**
     * @return array{total_rows: int, created: int, updated: int, skipped: int, errors: array<int, string>}
     */
    public function importFoodRestrictions(UploadedFile $file, string $strategy = 'skip'): array
    {
        return $this->importBilingualGuideline(
            $file,
            $strategy,
            FoodRestriction::class,
            ['general', 'homeopathic_antidote', 'sour_cold', 'spicy_oily', 'allergic_histamine', 'chronic_metabolic'],
            'general',
            ['food_restrictions', 'restrictions', 'data']
        );
    }

    /**
     * @param  class-string<AdviceItem|FoodRestriction>  $modelClass
     * @param  list<string>  $allowedCategories
     * @param  list<string>  $jsonWrappers
     * @return array{total_rows: int, created: int, updated: int, skipped: int, errors: array<int, string>}
     */
    private function importBilingualGuideline(
        UploadedFile $file,
        string $strategy,
        string $modelClass,
        array $allowedCategories,
        string $defaultCategory,
        array $jsonWrappers
    ): array {
        $rows = $this->csvTransfer->parseUploadedFile(
            $file,
            [
                'text_bn' => ['textbn', 'bengali', 'bangla', 'descriptionbn', 'text'],
                'text_en' => ['texten', 'english', 'descriptionen'],
                'category' => ['category', 'group', 'discipline'],
                'is_default' => ['isdefault', 'default', 'autoselect'],
                'is_active' => ['isactive', 'active', 'status'],
                'sort_order' => ['sortorder', 'order', 'sort'],
            ],
            ['text_bn'],
            $jsonWrappers
        );

        $existing = $modelClass::query()->get()->keyBy(
            fn ($item): string => $this->csvTransfer->compositeKey((string) $item->text_bn)
        );

        $created = 0;
        $updated = 0;
        $skipped = 0;
        $errors = [];

        DB::transaction(function () use ($rows, $strategy, $modelClass, $allowedCategories, $defaultCategory, $existing, &$created, &$updated, &$skipped, &$errors): void {
            foreach ($rows as $index => $row) {
                $line = $index + 2;
                $textBn = trim((string) ($row['text_bn'] ?? ''));
                if ($textBn === '') {
                    $errors[] = "Row {$line}: Text (BN) is required.";

                    continue;
                }

                $rawCat = strtolower(trim((string) ($row['category'] ?? $defaultCategory)));
                $category = in_array($rawCat, $allowedCategories, true) ? $rawCat : $defaultCategory;

                $payload = [
                    'text_bn' => mb_substr($textBn, 0, 500),
                    'text_en' => $this->csvTransfer->nullableTrimmed($row['text_en'] ?? null),
                    'category' => $category,
                    'is_default' => $this->csvTransfer->normalizeBoolean($row['is_default'] ?? false, false),
                    'is_active' => $this->csvTransfer->normalizeBoolean($row['is_active'] ?? true),
                    'sort_order' => isset($row['sort_order']) && is_numeric($row['sort_order']) ? max(0, (int) $row['sort_order']) : 0,
                ];

                $key = $this->csvTransfer->compositeKey($textBn);
                if ($existing->has($key)) {
                    $record = $existing->get($key);
                    if ($strategy === 'skip') {
                        $skipped++;

                        continue;
                    }
                    if ($strategy === 'update') {
                        $record->update($payload);
                        $updated++;

                        continue;
                    }
                }

                $record = $modelClass::create($payload);
                $existing->put($key, $record);
                $created++;
            }
        });

        return [
            'total_rows' => count($rows),
            'created' => $created,
            'updated' => $updated,
            'skipped' => $skipped,
            'errors' => $errors,
        ];
    }

    // =========================================================================
    // 7. Pharmacy Inventory Stock Ledger Export + Batch Stock Import
    // =========================================================================

    public function exportStockTransactions(Request $request): StreamedResponse
    {
        $query = StockTransaction::query()
            ->with(['batch.medicine', 'batch.pharmaceutical', 'performedBy:id,name'])
            ->latest();

        if ($type = $request->input('type')) {
            $query->where('transaction_type', $type);
        }

        if ($batchId = $request->input('batch_id')) {
            $query->where('medicine_batch_id', $batchId);
        }

        $rows = $query->get()->map(fn (StockTransaction $tx): array => [
            $tx->id,
            $tx->created_at?->format('Y-m-d H:i:s') ?? '',
            $tx->batch?->batch_number ?? '—',
            $tx->batch?->item_type === 'pharmaceutical' ? 'Pharmaceutical' : 'Homeopathic Remedy',
            $tx->batch?->item_name ?? '—',
            ucfirst((string) $tx->transaction_type),
            (float) $tx->quantity,
            (float) $tx->balance_after,
            $tx->reference_number ?? '',
            $tx->performedBy?->name ?? 'System',
            $tx->notes ?? '',
        ]);

        return $this->csvTransfer->streamNumberedCsv(
            'pharmacy-stock-ledger-'.now()->format('Y-m-d').'.csv',
            ['Tx ID', 'Date/Time', 'Batch Number', 'Item Type', 'Item Name', 'Transaction Type', 'Quantity Delta', 'Balance After', 'Reference No.', 'Performed By', 'Notes'],
            $rows
        );
    }

    public function templateInventoryBatches(): StreamedResponse
    {
        return $this->csvTransfer->streamCsv(
            'inventory-batches-import-template.csv',
            ['Item Type', 'Item Name', 'Potency Or Strength', 'Batch Number', 'Expiry Date', 'Purchase Price', 'Selling Price', 'Initial Quantity', 'Unit', 'Reorder Level', 'Supplier Name', 'Purchase Invoice', 'Notes'],
            [
                ['remedy', 'Arnica Montana', '30C', 'ARN-30C-2027', '2027-12-31', '120.00', '180.00', '20', 'bottles', '5', 'Schwabe India', 'INV-1001', '30ml sealed vials'],
                ['pharmaceutical', 'Napa Extend', '665mg', 'NAPA-665-2027', '2027-10-31', '180.00', '240.00', '15', 'boxes', '3', 'Beximco Pharmaceuticals', 'INV-1002', '100 tabs per box'],
            ]
        );
    }

    /**
     * @return array{total_rows: int, created: int, updated: int, skipped: int, errors: array<int, string>}
     */
    public function importInventoryBatches(UploadedFile $file, string $strategy = 'skip', ?User $user = null): array
    {
        $rows = $this->csvTransfer->parseUploadedFile(
            $file,
            [
                'item_type' => ['itemtype', 'type'],
                'item_name' => ['itemname', 'name', 'medicinename', 'brandname'],
                'potency_or_strength' => ['potencyorstrength', 'potencystrength', 'potency', 'strength'],
                'batch_number' => ['batchnumber', 'batch', 'batchno'],
                'expiry_date' => ['expirydate', 'expiry', 'exp'],
                'purchase_price' => ['purchaseprice', 'purchasepricebdt', 'cost', 'buyprice'],
                'selling_price' => ['sellingprice', 'sellingpricebdt', 'mrp', 'price'],
                'initial_quantity' => ['initialquantity', 'quantity', 'qty', 'stock', 'currentstock'],
                'unit' => ['unit', 'packunit'],
                'reorder_level' => ['reorderlevel', 'minstock', 'reorder'],
                'supplier_name' => ['suppliername', 'suppliermanufacturer', 'supplier', 'vendor', 'manufacturer'],
                'purchase_invoice' => ['purchaseinvoice', 'invoice', 'referenceno'],
                'notes' => ['notes', 'remarks'],
            ],
            ['item_name', 'batch_number'],
            ['batches', 'inventory', 'data']
        );

        $medicines = Medicine::query()->get();
        $pharmas = Pharmaceutical::query()->get();
        $existingBatches = MedicineBatch::query()->get()->keyBy(
            fn (MedicineBatch $b): string => $this->csvTransfer->compositeKey($b->batch_number)
        );

        $created = 0;
        $updated = 0;
        $skipped = 0;
        $errors = [];

        DB::transaction(function () use ($rows, $strategy, $user, $medicines, $pharmas, $existingBatches, &$created, &$updated, &$skipped, &$errors): void {
            foreach ($rows as $index => $row) {
                $line = $index + 2;
                $itemName = trim((string) ($row['item_name'] ?? ''));
                $batchNumber = trim((string) ($row['batch_number'] ?? ''));

                if ($itemName === '' || $batchNumber === '') {
                    $errors[] = "Row {$line}: Item Name and Batch Number are required.";

                    continue;
                }

                $rawType = strtolower(trim((string) ($row['item_type'] ?? 'remedy')));
                $isPharma = str_contains($rawType, 'pharma') || str_contains($rawType, 'allo') || str_contains($rawType, 'conventional');
                $itemType = $isPharma ? 'pharmaceutical' : 'remedy';
                $spec = trim((string) ($row['potency_or_strength'] ?? ''));
                if ($spec === '—' || $spec === '-') {
                    $spec = '';
                }

                $expiryRaw = $this->csvTransfer->nullableTrimmed($row['expiry_date'] ?? null);
                $expiryDate = null;
                if ($expiryRaw !== null && strcasecmp($expiryRaw, 'No Expiry') !== 0 && $expiryRaw !== '—') {
                    try {
                        $expiryDate = Carbon::parse($expiryRaw)->toDateString();
                    } catch (\Throwable) {
                        $errors[] = "Row {$line}: Invalid expiry date '{$expiryRaw}'.";

                        continue;
                    }
                }

                $purchasePrice = is_numeric($row['purchase_price'] ?? null) ? max(0.0, (float) $row['purchase_price']) : 0.0;
                $sellingPrice = is_numeric($row['selling_price'] ?? null) ? max(0.0, (float) $row['selling_price']) : 0.0;
                $initialQty = is_numeric($row['initial_quantity'] ?? null) ? max(0.0, (float) $row['initial_quantity']) : 0.0;
                $reorderLevel = is_numeric($row['reorder_level'] ?? null) ? max(0.0, (float) $row['reorder_level']) : 5.0;
                $unit = $this->csvTransfer->nullableTrimmed($row['unit'] ?? null) ?? 'units';
                $supplierName = $this->csvTransfer->nullableTrimmed($row['supplier_name'] ?? null);
                if ($supplierName === '—' || $supplierName === '-') {
                    $supplierName = null;
                }

                $batchKey = $this->csvTransfer->compositeKey($batchNumber);
                if ($existingBatches->has($batchKey)) {
                    $existingBatch = $existingBatches->get($batchKey);
                    if ($strategy === 'skip') {
                        $skipped++;

                        continue;
                    }
                    if ($strategy === 'update') {
                        $existingBatch->update([
                            'expiry_date' => $expiryDate ?? $existingBatch->expiry_date,
                            'purchase_price' => $purchasePrice,
                            'selling_price' => $sellingPrice,
                            'reorder_level' => $reorderLevel,
                            'supplier_name' => $supplierName ?? $existingBatch->supplier_name,
                            'notes' => $this->csvTransfer->nullableTrimmed($row['notes'] ?? null) ?? $existingBatch->notes,
                        ]);
                        $updated++;

                        continue;
                    }
                }

                $normalizedItemName = trim((string) preg_replace(['/\s*\([^)]*\)\s*$/', '/\s*\[[^\]]*\]\s*$/'], '', $itemName));
                $medicineId = null;
                $pharmaId = null;

                if ($itemType === 'remedy') {
                    $match = $medicines->first(function (Medicine $m) use ($itemName, $normalizedItemName, $spec): bool {
                        $sameBase = mb_strtolower($m->name) === mb_strtolower($itemName)
                            || mb_strtolower($m->name) === mb_strtolower($normalizedItemName);
                        $sameComposite = $spec !== '' && mb_strtolower(trim($m->name.' '.$m->potency)) === mb_strtolower($normalizedItemName);

                        return ($sameBase && ($spec === '' || mb_strtolower((string) $m->potency) === mb_strtolower($spec)))
                            || $sameComposite;
                    });
                    if (! $match) {
                        $errors[] = "Row {$line}: Active homeopathic medicine '{$itemName}' not found.";

                        continue;
                    }
                    $medicineId = $match->id;
                } else {
                    $match = $pharmas->first(function (Pharmaceutical $p) use ($itemName, $normalizedItemName, $spec): bool {
                        $sameBase = mb_strtolower($p->brand_name) === mb_strtolower($itemName)
                            || mb_strtolower($p->brand_name) === mb_strtolower($normalizedItemName);
                        $sameComposite = $spec !== '' && mb_strtolower(trim($p->brand_name.' '.$p->strength)) === mb_strtolower($normalizedItemName);

                        return ($sameBase && ($spec === '' || mb_strtolower((string) $p->strength) === mb_strtolower($spec)))
                            || $sameComposite;
                    });
                    if (! $match) {
                        $errors[] = "Row {$line}: Active pharmaceutical '{$itemName}' not found.";

                        continue;
                    }
                    $pharmaId = $match->id;
                }

                $batch = $this->inventoryService->receiveStock([
                    'item_type' => $itemType,
                    'medicine_id' => $medicineId,
                    'pharmaceutical_id' => $pharmaId,
                    'batch_number' => mb_substr($batchNumber, 0, 100),
                    'potency' => $itemType === 'remedy' && $spec !== '' ? $spec : null,
                    'expiry_date' => $expiryDate,
                    'purchase_date' => now()->toDateString(),
                    'purchase_price' => $purchasePrice,
                    'selling_price' => $sellingPrice,
                    'initial_quantity' => $initialQty,
                    'unit' => mb_substr($unit, 0, 50),
                    'reorder_level' => $reorderLevel,
                    'supplier_name' => $supplierName,
                    'purchase_invoice' => $this->csvTransfer->nullableTrimmed($row['purchase_invoice'] ?? null),
                    'notes' => $this->csvTransfer->nullableTrimmed($row['notes'] ?? null),
                ], $user);

                $existingBatches->put($batchKey, $batch);
                $created++;
            }
        });

        return [
            'total_rows' => count($rows),
            'created' => $created,
            'updated' => $updated,
            'skipped' => $skipped,
            'errors' => $errors,
        ];
    }

    // =========================================================================
    // 8. Legacy Patient CSV Migration Import (Template + Import)
    // =========================================================================

    public function templatePatients(): StreamedResponse
    {
        return $this->csvTransfer->streamCsv(
            'patients-import-template.csv',
            ['Name', 'Gender', 'Phone', 'Age Years', 'Date of Birth', 'Guardian Relationship', 'Guardian Name', 'Blood Group', 'Address', 'Old Or Other ID', 'Last Visit Date', 'Legacy Visits Count', 'Referred By'],
            [
                ['Md. Karim Uddin', 'male', '01711223344', '42', '1984-05-12', 'Father', 'Abdul Jalil', 'B+', 'Mirpur 10, Dhaka', 'REG-2023-088', '2025-11-10', '3', 'Walk-in'],
                ['Fatema Begum', 'female', '01819223344', '31', '', 'Husband', 'Rafiqul Islam', 'O+', 'Dhanmondi, Dhaka', 'REG-2024-014', '', '0', 'Dr. Referral'],
            ]
        );
    }

    /**
     * @return array{total_rows: int, created: int, updated: int, skipped: int, errors: array<int, string>}
     */
    public function importPatients(UploadedFile $file, string $strategy = 'skip', ?User $user = null): array
    {
        $rows = $this->csvTransfer->parseUploadedFile(
            $file,
            [
                'name' => ['name', 'patientname', 'fullname'],
                'gender' => ['gender', 'sex'],
                'phone' => ['phone', 'mobile', 'contact', 'mobileno'],
                'age_years' => ['ageyears', 'age', 'years'],
                'dob' => ['dateofbirth', 'dob', 'birthdate'],
                'guardian_relationship' => ['guardianrelationship', 'relationship', 'relation'],
                'guardian_name' => ['guardianname', 'guardian', 'co'],
                'blood_group' => ['bloodgroup', 'blood'],
                'address' => ['address', 'location'],
                'old_or_other_id' => ['oldorotherid', 'oldid', 'legacyid', 'otherid'],
                'manual_last_visit_date' => ['lastvisitdate', 'manuallastvisitdate', 'lastvisit'],
                'legacy_visits_count' => ['legacyvisitscount', 'visitscount', 'oldvisits'],
                'referred_by' => ['referredby', 'reference'],
            ],
            ['name'],
            ['patients', 'data']
        );

        $created = 0;
        $updated = 0;
        $skipped = 0;
        $errors = [];

        DB::transaction(function () use ($rows, $strategy, $user, &$created, &$updated, &$skipped, &$errors): void {
            $profile = PatientNumberingProfile::query()
                ->where('is_active', true)
                ->orderByDesc('is_default')
                ->lockForUpdate()
                ->first();

            $periodKey = $profile?->reset_annually ? now()->format('Y') : 'all';
            $sequence = $profile
                ? $profile->sequences()->firstOrCreate(
                    ['period_key' => $periodKey],
                    ['next_number' => $profile->starting_number]
                )
                : null;

            $fallbackNextNumber = ((int) Patient::withTrashed()->max('patient_no')) + 1;

            $byOldId = [];
            $byNamePhone = [];
            foreach (Patient::query()->get(['id', 'name', 'phone', 'old_or_other_id']) as $p) {
                if (filled($p->old_or_other_id)) {
                    $byOldId[$this->csvTransfer->compositeKey((string) $p->old_or_other_id)] = $p;
                }
                if (filled($p->phone)) {
                    $byNamePhone[$this->csvTransfer->compositeKey($p->name, (string) $p->phone)] = $p;
                }
            }

            foreach ($rows as $index => $row) {
                $line = $index + 2;
                $name = trim((string) ($row['name'] ?? ''));
                if ($name === '') {
                    $errors[] = "Row {$line}: Patient Name is required.";

                    continue;
                }

                $rawGender = strtolower(trim((string) ($row['gender'] ?? 'male')));
                $gender = match ($rawGender) {
                    'f', 'female', 'woman', 'মহিলা' => 'female',
                    'o', 'other', 'অন্যান্য' => 'other',
                    default => 'male',
                };

                $phone = $this->csvTransfer->nullableTrimmed($row['phone'] ?? null);
                $oldId = $this->csvTransfer->nullableTrimmed($row['old_or_other_id'] ?? null);
                $dobRaw = $this->csvTransfer->nullableTrimmed($row['dob'] ?? null);
                $lastVisitRaw = $this->csvTransfer->nullableTrimmed($row['manual_last_visit_date'] ?? null);

                $dob = null;
                if ($dobRaw !== null) {
                    try {
                        $dob = Carbon::parse($dobRaw)->toDateString();
                    } catch (\Throwable) {
                        $dob = null;
                    }
                }

                $lastVisit = null;
                if ($lastVisitRaw !== null) {
                    try {
                        $lastVisit = Carbon::parse($lastVisitRaw)->toDateString();
                    } catch (\Throwable) {
                        $lastVisit = null;
                    }
                }

                $match = null;
                if ($oldId !== null && isset($byOldId[$this->csvTransfer->compositeKey($oldId)])) {
                    $match = $byOldId[$this->csvTransfer->compositeKey($oldId)];
                } elseif ($phone !== null && isset($byNamePhone[$this->csvTransfer->compositeKey($name, $phone)])) {
                    $match = $byNamePhone[$this->csvTransfer->compositeKey($name, $phone)];
                }

                $attributes = [
                    'name' => mb_substr($name, 0, 255),
                    'gender' => $gender,
                    'phone' => $phone,
                    'age_years' => isset($row['age_years']) && is_numeric($row['age_years']) ? max(0, min(150, (int) $row['age_years'])) : null,
                    'dob' => $dob,
                    'guardian_relationship' => $this->csvTransfer->nullableTrimmed($row['guardian_relationship'] ?? null),
                    'guardian_name' => $this->csvTransfer->nullableTrimmed($row['guardian_name'] ?? null),
                    'blood_group' => $this->csvTransfer->nullableTrimmed($row['blood_group'] ?? null),
                    'address' => $this->csvTransfer->nullableTrimmed($row['address'] ?? null),
                    'old_or_other_id' => $oldId,
                    'manual_last_visit_date' => $lastVisit,
                    'legacy_visits_count' => isset($row['legacy_visits_count']) && is_numeric($row['legacy_visits_count']) ? max(0, (int) $row['legacy_visits_count']) : 0,
                    'referred_by' => $this->csvTransfer->nullableTrimmed($row['referred_by'] ?? null),
                ];

                if ($match !== null) {
                    if ($strategy === 'skip') {
                        $skipped++;

                        continue;
                    }
                    if ($strategy === 'update') {
                        $match->update($attributes);
                        $updated++;

                        continue;
                    }
                }

                if ($profile && $sequence) {
                    $number = $sequence->next_number;
                    $sequence->update(['next_number' => $number + 1]);
                    $series = $profile->seriesFor();
                    $code = $profile->formatPatientIdentifier($number);
                    $profileData = [
                        'patient_no' => $number,
                        'patient_series' => $series,
                        'patient_numbering_profile_id' => $profile->id,
                        'patient_category' => $profile->category,
                        'patient_code' => $code,
                    ];
                } else {
                    $number = $fallbackNextNumber++;
                    $profileData = [
                        'patient_no' => $number,
                        'patient_series' => 'A',
                        'patient_code' => "A-{$number}",
                    ];
                }

                $createdPatient = Patient::create(array_merge($attributes, $profileData, [
                    'created_by' => $user?->id,
                ]));

                if ($oldId !== null) {
                    $byOldId[$this->csvTransfer->compositeKey($oldId)] = $createdPatient;
                }
                if ($phone !== null) {
                    $byNamePhone[$this->csvTransfer->compositeKey($name, $phone)] = $createdPatient;
                }
                $created++;
            }
        });

        return [
            'total_rows' => count($rows),
            'created' => $created,
            'updated' => $updated,
            'skipped' => $skipped,
            'errors' => $errors,
        ];
    }

    // =========================================================================
    // 9. Operational Directories (Appointments, Communications, Doctors Export)
    // =========================================================================

    public function exportAppointments(Request $request): StreamedResponse
    {
        $status = $request->input('status');
        $search = trim((string) $request->input('search', ''));
        $datePreset = $request->input('date_preset', 'all');

        $query = AppointmentRequest::query()
            ->with(['creator:id,name', 'handler:id,name'])
            ->latest();

        if ($status) {
            $query->where('status', $status);
        }
        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('message', 'like', "%{$search}%");
            });
        }

        $today = Carbon::today()->toDateString();
        $tomorrow = Carbon::tomorrow()->toDateString();
        $startOfWeek = Carbon::now()->startOfWeek()->toDateString();
        $endOfWeek = Carbon::now()->endOfWeek()->toDateString();

        if ($datePreset === 'today') {
            $query->where(fn ($q) => $q->whereDate('scheduled_date', $today)->orWhere(fn ($sub) => $sub->whereNull('scheduled_date')->whereDate('preferred_date', $today)));
        } elseif ($datePreset === 'tomorrow') {
            $query->where(fn ($q) => $q->whereDate('scheduled_date', $tomorrow)->orWhere(fn ($sub) => $sub->whereNull('scheduled_date')->whereDate('preferred_date', $tomorrow)));
        } elseif ($datePreset === 'this_week') {
            $query->where(fn ($q) => $q->whereBetween('scheduled_date', [$startOfWeek, $endOfWeek])->orWhere(fn ($sub) => $sub->whereNull('scheduled_date')->whereBetween('preferred_date', [$startOfWeek, $endOfWeek])));
        } elseif ($datePreset === 'pending') {
            $query->where('status', 'pending');
        }

        $rows = $query->get()->map(fn (AppointmentRequest $r): array => [
            $r->id,
            $r->name,
            $r->phone,
            $r->preferred_date?->format('Y-m-d') ?? '',
            $r->scheduled_date?->format('Y-m-d') ?? '',
            $r->scheduled_time ?? '',
            ucfirst((string) $r->status),
            $r->message ?? '',
            $r->handler?->name ?? $r->creator?->name ?? '',
            $r->created_at?->format('Y-m-d H:i') ?? '',
        ]);

        return $this->csvTransfer->streamNumberedCsv(
            'appointment-requests-'.now()->format('Y-m-d').'.csv',
            ['ID', 'Patient Name', 'Phone', 'Preferred Date', 'Scheduled Date', 'Scheduled Time', 'Status', 'Concern / Notes', 'Handled By', 'Requested At'],
            $rows
        );
    }

    public function exportCommunications(Request $request): StreamedResponse
    {
        $query = PatientNotification::query()
            ->with(['patient:id,name,phone,patient_code', 'sender:id,name'])
            ->latest('id');

        if ($channel = $request->input('channel')) {
            $query->where('channel', $channel);
        }
        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }
        if ($eventType = $request->input('event_type')) {
            $query->where('event_type', $eventType);
        }
        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search): void {
                $q->where('recipient_phone', 'like', "%{$search}%")
                    ->orWhere('message_body', 'like', "%{$search}%")
                    ->orWhereHas('patient', function ($pq) use ($search): void {
                        $pq->where('name', 'like', "%{$search}%")
                            ->orWhere('phone', 'like', "%{$search}%")
                            ->orWhere('patient_code', 'like', "%{$search}%");
                    });
            });
        }

        $rows = $query->get()->map(fn (PatientNotification $n): array => [
            $n->id,
            $n->created_at?->format('Y-m-d H:i') ?? '',
            strtoupper((string) $n->channel),
            $n->event_type ?? 'manual',
            $n->patient?->name ?? 'Direct / Unlinked',
            $n->patient?->patient_code ?? '',
            $n->recipient_phone,
            ucfirst((string) $n->status),
            $n->sender?->name ?? 'System',
            $n->message_body ?? '',
        ]);

        return $this->csvTransfer->streamNumberedCsv(
            'communications-log-'.now()->format('Y-m-d').'.csv',
            ['ID', 'Timestamp', 'Channel', 'Event Type', 'Patient Name', 'Patient Code', 'Phone', 'Status', 'Sent By', 'Message Body'],
            $rows
        );
    }

    public function exportDoctors(Request $request): StreamedResponse
    {
        $search = $request->query('search');
        $status = $request->query('status', 'all');
        $account = $request->query('account', 'all');

        $query = Doctor::query()
            ->with(['user:id,name,username,email'])
            ->withCount(['visits', 'schedules'])
            ->search($search)
            ->account($account);

        if ($status === 'active') {
            $query->where('is_active', true);
        } elseif ($status === 'inactive') {
            $query->where('is_active', false);
        }

        $rows = $query->orderBy('sort_order')->orderBy('name')->get()->map(fn (Doctor $d): array => [
            $d->id,
            $d->name,
            $d->name_bn ?? '',
            $d->credentials ?? '',
            $d->specialty ?? '',
            $d->govt_reg_no ?? '',
            $d->phone ?? '',
            $d->email ?? '',
            $d->user ? ($d->user->username ?: $d->user->email) : 'Not Linked',
            $d->visits_count ?? 0,
            $d->schedules_count ?? 0,
            $d->is_active ? 'Active' : 'Inactive',
        ]);

        return $this->csvTransfer->streamNumberedCsv(
            'doctors-roster-'.now()->format('Y-m-d').'.csv',
            ['ID', 'Name', 'Name (BN)', 'Credentials', 'Specialty', 'Reg. Number', 'Phone', 'Email', 'Linked Account', 'Visits Count', 'Schedules Count', 'Status'],
            $rows
        );
    }

    // =========================================================================
    // 10. Clinical Visits Migration Import (Template + Import)
    // =========================================================================

    public function templateVisits(): StreamedResponse
    {
        return $this->csvTransfer->streamCsv(
            'visits-import-template.csv',
            [
                'Patient Code',
                'Old Or Other ID',
                'Patient Name',
                'Patient Phone',
                'Visit Date',
                'Doctor Name',
                'Chief Complaint',
                'Provisional Diagnosis',
                'Final Diagnosis',
                'Clinical Notes',
                'Diagnosis Notes',
                'Prescribed Medications',
                'Follow-up Date',
                'Status',
            ],
            [
                [
                    'PAT-00100',
                    'REG-2023-088',
                    'Md. Karim Uddin',
                    '01711223344',
                    '2026-01-15',
                    'Dr. A. Rahman',
                    'Right-sided throbbing headache worse from light and noise',
                    'Vascular Headache',
                    'Classical Migraine',
                    'Thermal: Hot; Thirst: Small sips; Aggravation: Sunlight',
                    'Avoid spicy food and bright glare',
                    'Belladonna 30C (5 drops Morning-Night x 7d)',
                    '2026-02-01',
                    'finalized',
                ],
                [
                    '',
                    'REG-2024-014',
                    'Fatema Begum',
                    '01819223344',
                    '2026-01-18',
                    '',
                    'Fever with sore throat and cough for 3 days',
                    'Acute Pharyngitis',
                    '',
                    'Temp: 101F; Pharynx congested',
                    'Warm saline gargle TDS',
                    'Napa 500mg (1+0+1 after meal x 5d)',
                    '',
                    'draft',
                ],
            ]
        );
    }

    /**
     * @return array{total_rows: int, created: int, updated: int, skipped: int, errors: array<int, string>}
     */
    public function importVisits(UploadedFile $file, string $strategy = 'skip', ?User $user = null): array
    {
        $rows = $this->csvTransfer->parseUploadedFile(
            $file,
            [
                'patient_code' => ['patientcode', 'patientidentifier', 'patientid', 'patid', 'code'],
                'old_or_other_id' => ['oldorotherid', 'oldid', 'legacyid', 'otherid'],
                'patient_name' => ['patientname', 'name', 'fullname'],
                'patient_phone' => ['patientphone', 'phone', 'mobile', 'contact', 'mobileno'],
                'visit_date' => ['visitdate', 'date', 'consultationdate'],
                'doctor_name' => ['doctorname', 'doctor', 'physician', 'attendingdoctor'],
                'chief_complaint' => ['chiefcomplaint', 'complaints', 'complaint', 'symptoms'],
                'provisional_diagnosis' => ['provisionaldiagnosis', 'provisional'],
                'final_diagnosis' => ['finaldiagnosis', 'diagnosis', 'primarydiagnosis'],
                'bp_symptoms_notes' => ['clinicalnotes', 'bpsymptomsnotes', 'notes', 'examinationnotes'],
                'diagnosis_notes' => ['diagnosisnotes', 'advice', 'remarks'],
                'prescribed_medications' => ['prescribedmedications', 'prescriptions', 'prescription', 'medications', 'remedies'],
                'follow_up_date' => ['followupdate', 'followup', 'nextvisit'],
                'status' => ['status', 'visitstatus'],
            ],
            ['visit_date', 'chief_complaint'],
            ['visits', 'data']
        );

        $created = 0;
        $updated = 0;
        $skipped = 0;
        $errors = [];

        DB::transaction(function () use ($rows, $strategy, $user, &$created, &$updated, &$skipped, &$errors): void {
            $patientMaps = $this->buildPatientLookupMaps();

            $doctorsByName = [];
            foreach (Doctor::query()->get(['id', 'name', 'credentials', 'user_id']) as $d) {
                $doctorsByName[$this->csvTransfer->compositeKey($d->name)] = $d;
            }
            $actorDoctor = $user ? Doctor::query()->where('user_id', $user->id)->first(['id', 'name', 'credentials']) : null;

            $existingByKey = [];
            foreach (Visit::query()->get(['id', 'patient_id', 'visit_date', 'chief_complaint', 'status']) as $v) {
                $dateKey = $v->visit_date ? $v->visit_date->format('Y-m-d') : '';
                $k = $this->csvTransfer->compositeKey((string) $v->patient_id, $dateKey, mb_substr((string) $v->chief_complaint, 0, 180));
                $existingByKey[$k] = $v;
            }

            foreach ($rows as $index => $row) {
                $line = $index + 2;
                $complaint = trim((string) ($row['chief_complaint'] ?? ''));
                $visitDateRaw = $this->csvTransfer->nullableTrimmed($row['visit_date'] ?? null);

                if ($complaint === '' || $visitDateRaw === null) {
                    $errors[] = "Row {$line}: Visit Date and Chief Complaint are required.";

                    continue;
                }

                try {
                    $visitDate = Carbon::parse($visitDateRaw)->toDateString();
                } catch (\Throwable) {
                    $errors[] = "Row {$line}: Invalid Visit Date '{$visitDateRaw}'.";

                    continue;
                }

                $resolution = $this->resolvePatientFromMaps(
                    $patientMaps,
                    $this->csvTransfer->nullableTrimmed($row['patient_code'] ?? null),
                    $this->csvTransfer->nullableTrimmed($row['old_or_other_id'] ?? null),
                    $this->csvTransfer->nullableTrimmed($row['patient_name'] ?? null),
                    $this->csvTransfer->nullableTrimmed($row['patient_phone'] ?? null),
                    $line
                );

                if ($resolution['error'] !== null) {
                    $errors[] = $resolution['error'];

                    continue;
                }

                $patient = $resolution['patient'];
                if ($patient === null) {
                    $errors[] = "Row {$line}: Matching patient not found (import or register patient first).";

                    continue;
                }

                $doctorNameRaw = $this->csvTransfer->nullableTrimmed($row['doctor_name'] ?? null);
                $doctor = $actorDoctor;
                if ($doctorNameRaw !== null) {
                    $doctor = $doctorsByName[$this->csvTransfer->compositeKey($doctorNameRaw)] ?? null;
                    if ($doctor === null) {
                        $errors[] = "Row {$line}: Doctor '{$doctorNameRaw}' not found.";

                        continue;
                    }
                }

                $followUpDate = null;
                $followUpRaw = $this->csvTransfer->nullableTrimmed($row['follow_up_date'] ?? null);
                if ($followUpRaw !== null) {
                    try {
                        $followUpDate = Carbon::parse($followUpRaw)->toDateString();
                    } catch (\Throwable) {
                        $followUpDate = null;
                    }
                }

                $rawStatus = strtolower(trim((string) ($row['status'] ?? 'draft')));
                $status = in_array($rawStatus, ['finalized', 'final', 'completed', 'complete'], true)
                    ? 'finalized'
                    : 'draft';

                $diagnosisNotes = $this->csvTransfer->nullableTrimmed($row['diagnosis_notes'] ?? null);
                $prescribedMeds = $this->csvTransfer->nullableTrimmed($row['prescribed_medications'] ?? null);
                if ($prescribedMeds !== null) {
                    $rxPrefix = '[Imported Rx]: '.$prescribedMeds;
                    $diagnosisNotes = $diagnosisNotes !== null
                        ? (str_contains($diagnosisNotes, $prescribedMeds) ? $diagnosisNotes : $diagnosisNotes."\n".$rxPrefix)
                        : $rxPrefix;
                }

                $patientSnapshot = [
                    'patient_id' => $patient->id,
                    'patient_identifier' => $patient->patient_identifier,
                    'old_or_other_id' => $patient->old_or_other_id,
                    'name' => $patient->name,
                    'gender' => $patient->gender,
                    'phone' => $patient->phone,
                ];

                $attributes = [
                    'patient_id' => $patient->id,
                    'doctor_id' => $doctor?->id,
                    'visit_date' => $visitDate,
                    'age_at_visit' => $patient->age_years,
                    'age_months' => $patient->age_months,
                    'age_days' => $patient->age_days,
                    'chief_complaint' => $complaint,
                    'provisional_diagnosis' => $this->csvTransfer->nullableTrimmed($row['provisional_diagnosis'] ?? null),
                    'final_diagnosis' => $this->csvTransfer->nullableTrimmed($row['final_diagnosis'] ?? null),
                    'bp_symptoms_notes' => $this->csvTransfer->nullableTrimmed($row['bp_symptoms_notes'] ?? null),
                    'diagnosis_notes' => $diagnosisNotes,
                    'follow_up_date' => $followUpDate,
                    'status' => $status,
                    'prescription_status' => $status === 'finalized' ? 'finalized' : 'draft',
                    'finalized_by' => $status === 'finalized' ? $user?->id : null,
                    'finalized_at' => $status === 'finalized' ? now() : null,
                    'patient_snapshot' => $patientSnapshot,
                    'prescriber_snapshot' => $doctor ? [
                        'doctor_id' => $doctor->id,
                        'name' => $doctor->name,
                        'credentials' => $doctor->credentials,
                    ] : null,
                ];

                $dupKey = $this->csvTransfer->compositeKey((string) $patient->id, $visitDate, mb_substr($complaint, 0, 180));
                $existing = $existingByKey[$dupKey] ?? null;

                if ($existing !== null) {
                    if ($strategy === 'skip') {
                        $skipped++;

                        continue;
                    }
                    if ($strategy === 'update') {
                        if ($existing->status === 'finalized') {
                            $errors[] = "Row {$line}: Existing finalized visit on {$visitDate} is locked and skipped.";
                            $skipped++;

                            continue;
                        }
                        $existing->update($attributes);
                        $updated++;

                        continue;
                    }
                }

                $createdVisit = Visit::create(array_merge($attributes, [
                    'created_by' => $user?->id,
                ]));
                $existingByKey[$dupKey] = $createdVisit;
                $created++;
            }
        });

        return [
            'total_rows' => count($rows),
            'created' => $created,
            'updated' => $updated,
            'skipped' => $skipped,
            'errors' => $errors,
        ];
    }

    // =========================================================================
    // 11. Doctors Import, Appointments Import, Doctor Schedules Transfer
    // =========================================================================

    public function templateDoctors(): StreamedResponse
    {
        return $this->csvTransfer->streamCsv(
            'doctors-import-template.csv',
            ['Name', 'Name (BN)', 'Credentials', 'Credentials (BN)', 'Specialty', 'Specialty (BN)', 'Govt Reg No', 'Phone', 'Appointment Phone', 'Email', 'Sort Order', 'Active'],
            [
                ['Dr. A. Rahman', 'ডাঃ এ. রহমান', 'BHMS (DU), DHMS', 'বিএইচএমএস (ঢাবি)', 'Classical Homeopathy', 'ক্লাসিক্যাল হোমিওপ্যাথি', 'H-1042', '01711000111', '01711000112', 'rahman@clinic.local', '1', '1'],
                ['Dr. Nusrat Jahan', 'ডাঃ নুসরাত জাহান', 'MBBS, FCPS (Med)', 'এমবিবিএস', 'General Medicine', 'মেডিসিন বিশেষজ্ঞ', 'A-44890', '01811000222', '', 'nusrat@clinic.local', '2', '1'],
            ]
        );
    }

    /**
     * @return array{total_rows: int, created: int, updated: int, skipped: int, errors: array<int, string>}
     */
    public function importDoctors(UploadedFile $file, string $strategy = 'skip'): array
    {
        $rows = $this->csvTransfer->parseUploadedFile(
            $file,
            [
                'name' => ['name', 'doctorname', 'fullname'],
                'name_bn' => ['namebn', 'banglaname'],
                'credentials' => ['credentials', 'qualifications', 'degree'],
                'credentials_bn' => ['credentialsbn', 'qualificationsbn'],
                'specialty' => ['specialty', 'department'],
                'specialty_bn' => ['specialtybn'],
                'govt_reg_no' => ['govtregno', 'regnumber', 'regno', 'registrationnumber', 'bmdc'],
                'phone' => ['phone', 'mobile', 'contact'],
                'appointment_phone' => ['appointmentphone', 'bookingphone'],
                'email' => ['email', 'emailaddress'],
                'sort_order' => ['sortorder', 'order', 'sort'],
                'is_active' => ['active', 'isactive', 'status'],
            ],
            ['name'],
            ['doctors', 'data']
        );

        $created = 0;
        $updated = 0;
        $skipped = 0;
        $errors = [];

        DB::transaction(function () use ($rows, $strategy, &$created, &$updated, &$skipped, &$errors): void {
            $byReg = [];
            $byEmail = [];
            $byName = [];

            foreach (Doctor::query()->get(['id', 'name', 'govt_reg_no', 'email']) as $d) {
                if (filled($d->govt_reg_no)) {
                    $byReg[$this->csvTransfer->compositeKey((string) $d->govt_reg_no)] = $d;
                }
                if (filled($d->email)) {
                    $byEmail[$this->csvTransfer->compositeKey((string) $d->email)] = $d;
                }
                $byName[$this->csvTransfer->compositeKey($d->name)] = $d;
            }

            foreach ($rows as $index => $row) {
                $line = $index + 2;
                $name = trim((string) ($row['name'] ?? ''));
                if ($name === '') {
                    $errors[] = "Row {$line}: Doctor Name is required.";

                    continue;
                }

                $regNo = $this->csvTransfer->nullableTrimmed($row['govt_reg_no'] ?? null);
                $email = $this->csvTransfer->nullableTrimmed($row['email'] ?? null);
                if ($email !== null && ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $errors[] = "Row {$line}: Invalid email '{$email}'.";

                    continue;
                }

                $match = null;
                if ($regNo !== null && isset($byReg[$this->csvTransfer->compositeKey($regNo)])) {
                    $match = $byReg[$this->csvTransfer->compositeKey($regNo)];
                } elseif ($email !== null && isset($byEmail[$this->csvTransfer->compositeKey($email)])) {
                    $match = $byEmail[$this->csvTransfer->compositeKey($email)];
                } elseif (isset($byName[$this->csvTransfer->compositeKey($name)])) {
                    $match = $byName[$this->csvTransfer->compositeKey($name)];
                }

                $attributes = [
                    'name' => mb_substr($name, 0, 255),
                    'name_bn' => $this->csvTransfer->nullableTrimmed($row['name_bn'] ?? null),
                    'credentials' => $this->csvTransfer->nullableTrimmed($row['credentials'] ?? null),
                    'credentials_bn' => $this->csvTransfer->nullableTrimmed($row['credentials_bn'] ?? null),
                    'specialty' => $this->csvTransfer->nullableTrimmed($row['specialty'] ?? null),
                    'specialty_bn' => $this->csvTransfer->nullableTrimmed($row['specialty_bn'] ?? null),
                    'govt_reg_no' => $regNo,
                    'phone' => $this->csvTransfer->nullableTrimmed($row['phone'] ?? null),
                    'appointment_phone' => $this->csvTransfer->nullableTrimmed($row['appointment_phone'] ?? null),
                    'email' => $email,
                    'sort_order' => isset($row['sort_order']) && is_numeric($row['sort_order']) ? max(0, (int) $row['sort_order']) : 0,
                    'is_active' => $this->csvTransfer->normalizeBoolean($row['is_active'] ?? null, true),
                ];

                if ($match !== null) {
                    if ($strategy === 'update') {
                        $match->update($attributes);
                        $updated++;

                        continue;
                    }
                    $skipped++;

                    continue;
                }

                $doctor = Doctor::create($attributes);
                if ($regNo !== null) {
                    $byReg[$this->csvTransfer->compositeKey($regNo)] = $doctor;
                }
                if ($email !== null) {
                    $byEmail[$this->csvTransfer->compositeKey($email)] = $doctor;
                }
                $byName[$this->csvTransfer->compositeKey($name)] = $doctor;
                $created++;
            }
        });

        return [
            'total_rows' => count($rows),
            'created' => $created,
            'updated' => $updated,
            'skipped' => $skipped,
            'errors' => $errors,
        ];
    }

    public function templateAppointments(): StreamedResponse
    {
        return $this->csvTransfer->streamCsv(
            'appointment-requests-import-template.csv',
            ['Patient Name', 'Phone', 'Preferred Date', 'Preferred Time', 'Scheduled Date', 'Scheduled Time', 'Status', 'Source', 'Concern / Notes'],
            [
                ['Hasan Mahmud', '01712000999', '2026-12-30', '10:30', '2026-12-30', '10:30', 'scheduled', 'phone', 'Follow-up skin rash consultation'],
                ['Salma Akter', '01911223399', '2026-12-31', '17:00', '', '', 'pending', 'camp', 'General health check'],
            ]
        );
    }

    /**
     * @return array{total_rows: int, created: int, updated: int, skipped: int, errors: array<int, string>}
     */
    public function importAppointments(UploadedFile $file, string $strategy = 'skip', ?User $user = null): array
    {
        $rows = $this->csvTransfer->parseUploadedFile(
            $file,
            [
                'name' => ['patientname', 'name', 'fullname'],
                'phone' => ['phone', 'mobile', 'contact', 'mobileno'],
                'preferred_date' => ['preferreddate', 'date', 'requesteddate'],
                'preferred_time' => ['preferredtime', 'time', 'requestedtime'],
                'scheduled_date' => ['scheduleddate', 'confirmeddate'],
                'scheduled_time' => ['scheduledtime', 'confirmedtime'],
                'status' => ['status'],
                'source' => ['source', 'channel'],
                'message' => ['concernnotes', 'message', 'notes', 'concern'],
            ],
            ['name', 'phone'],
            ['appointments', 'appointment_requests', 'data']
        );

        $created = 0;
        $updated = 0;
        $skipped = 0;
        $errors = [];

        $allowedStatuses = ['pending', 'confirmed', 'scheduled', 'completed', 'cancelled'];

        DB::transaction(function () use ($rows, $strategy, $user, $allowedStatuses, &$created, &$updated, &$skipped, &$errors): void {
            $existingByKey = [];
            foreach (AppointmentRequest::query()->get(['id', 'name', 'phone', 'preferred_date']) as $req) {
                $dateKey = $req->preferred_date ? $req->preferred_date->format('Y-m-d') : '';
                $existingByKey[$this->csvTransfer->compositeKey($req->phone, $dateKey)] = $req;
            }

            foreach ($rows as $index => $row) {
                $line = $index + 2;
                $name = trim((string) ($row['name'] ?? ''));
                $phone = trim((string) ($row['phone'] ?? ''));
                if ($name === '' || $phone === '') {
                    $errors[] = "Row {$line}: Patient Name and Phone are required.";

                    continue;
                }

                $preferredDate = $this->parseDateOrNull($this->csvTransfer->nullableTrimmed($row['preferred_date'] ?? null));
                $scheduledDate = $this->parseDateOrNull($this->csvTransfer->nullableTrimmed($row['scheduled_date'] ?? null));

                $rawStatus = strtolower(trim((string) ($row['status'] ?? 'pending')));
                $status = in_array($rawStatus, $allowedStatuses, true) ? $rawStatus : 'pending';

                $attributes = [
                    'name' => mb_substr($name, 0, 255),
                    'phone' => mb_substr($phone, 0, 50),
                    'preferred_date' => $preferredDate,
                    'preferred_time' => $this->normalizeTimeOrNull($row['preferred_time'] ?? null),
                    'scheduled_date' => $scheduledDate,
                    'scheduled_time' => $this->normalizeTimeOrNull($row['scheduled_time'] ?? null),
                    'status' => $status,
                    'source' => mb_substr((string) ($this->csvTransfer->nullableTrimmed($row['source'] ?? null) ?? 'import'), 0, 50),
                    'message' => $this->csvTransfer->nullableTrimmed($row['message'] ?? null),
                    'handled_by' => $status !== 'pending' ? $user?->id : null,
                ];

                $key = $this->csvTransfer->compositeKey($phone, $preferredDate ?? '');
                $existing = $existingByKey[$key] ?? null;

                if ($existing !== null) {
                    if ($strategy === 'skip') {
                        $skipped++;

                        continue;
                    }
                    if ($strategy === 'update') {
                        $existing->update($attributes);
                        $updated++;

                        continue;
                    }
                }

                $createdReq = AppointmentRequest::create(array_merge($attributes, [
                    'created_by' => $user?->id,
                ]));
                $existingByKey[$key] = $createdReq;
                $created++;
            }
        });

        return [
            'total_rows' => count($rows),
            'created' => $created,
            'updated' => $updated,
            'skipped' => $skipped,
            'errors' => $errors,
        ];
    }

    public function exportDoctorSchedules(Request $request): StreamedResponse
    {
        $query = DoctorSchedule::query()
            ->with(['doctor:id,name,email'])
            ->orderBy('doctor_id')
            ->orderBy('day_of_week');

        if ($doctorId = $request->query('doctor_id')) {
            $query->where('doctor_id', $doctorId);
        }

        $rows = $query->get()->map(fn (DoctorSchedule $s): array => [
            $s->doctor?->name ?? '',
            $s->doctor?->email ?? '',
            $s->day_name,
            $s->day_of_week,
            substr((string) $s->start_time, 0, 5),
            substr((string) $s->end_time, 0, 5),
            $s->chamber_no ?? 'Chamber 1',
            $s->slot_duration_minutes ?? 15,
            $s->max_patients ?? '',
            $s->is_active ? 'Active' : 'Inactive',
        ]);

        return $this->csvTransfer->streamNumberedCsv(
            'doctor-schedules-'.now()->format('Y-m-d').'.csv',
            ['Doctor Name', 'Doctor Email', 'Day Name', 'Day Index (0-6)', 'Start Time', 'End Time', 'Chamber No', 'Slot Minutes', 'Max Patients', 'Status'],
            $rows
        );
    }

    public function templateDoctorSchedules(): StreamedResponse
    {
        return $this->csvTransfer->streamCsv(
            'doctor-schedules-import-template.csv',
            ['Doctor Name', 'Doctor Email', 'Day Of Week', 'Start Time', 'End Time', 'Chamber No', 'Slot Minutes', 'Max Patients', 'Active'],
            [
                ['Dr. A. Rahman', '', 'Saturday', '09:00', '13:00', 'Chamber 1', '15', '20', '1'],
                ['Dr. A. Rahman', '', 'Sunday', '16:00', '20:30', 'Chamber 1', '15', '25', '1'],
            ]
        );
    }

    /**
     * @return array{total_rows: int, created: int, updated: int, skipped: int, errors: array<int, string>}
     */
    public function importDoctorSchedules(UploadedFile $file, string $strategy = 'skip'): array
    {
        $rows = $this->csvTransfer->parseUploadedFile(
            $file,
            [
                'doctor_name' => ['doctorname', 'doctor'],
                'doctor_email' => ['doctoremail', 'email'],
                'day_of_week' => ['dayofweek', 'day', 'dayname', 'dayindex06'],
                'start_time' => ['starttime', 'start', 'from'],
                'end_time' => ['endtime', 'end', 'to'],
                'chamber_no' => ['chamberno', 'chamber', 'room'],
                'slot_duration_minutes' => ['slotminutes', 'slotdurationminutes', 'slotduration'],
                'max_patients' => ['maxpatients', 'capacity', 'limit'],
                'is_active' => ['active', 'isactive', 'status'],
            ],
            ['day_of_week', 'start_time', 'end_time'],
            ['schedules', 'doctor_schedules', 'data']
        );

        $created = 0;
        $updated = 0;
        $skipped = 0;
        $errors = [];

        $dayMap = [
            '0' => 0, 'sun' => 0, 'sunday' => 0,
            '1' => 1, 'mon' => 1, 'monday' => 1,
            '2' => 2, 'tue' => 2, 'tuesday' => 2,
            '3' => 3, 'wed' => 3, 'wednesday' => 3,
            '4' => 4, 'thu' => 4, 'thursday' => 4,
            '5' => 5, 'fri' => 5, 'friday' => 5,
            '6' => 6, 'sat' => 6, 'saturday' => 6,
        ];

        DB::transaction(function () use ($rows, $strategy, $dayMap, &$created, &$updated, &$skipped, &$errors): void {
            $byEmail = [];
            $byName = [];
            foreach (Doctor::query()->get(['id', 'name', 'email']) as $d) {
                if (filled($d->email)) {
                    $byEmail[$this->csvTransfer->compositeKey((string) $d->email)] = $d;
                }
                $byName[$this->csvTransfer->compositeKey($d->name)] = $d;
            }

            foreach ($rows as $index => $row) {
                $line = $index + 2;
                $docEmail = $this->csvTransfer->nullableTrimmed($row['doctor_email'] ?? null);
                $docName = $this->csvTransfer->nullableTrimmed($row['doctor_name'] ?? null);

                $doctor = null;
                if ($docEmail !== null && isset($byEmail[$this->csvTransfer->compositeKey($docEmail)])) {
                    $doctor = $byEmail[$this->csvTransfer->compositeKey($docEmail)];
                } elseif ($docName !== null && isset($byName[$this->csvTransfer->compositeKey($docName)])) {
                    $doctor = $byName[$this->csvTransfer->compositeKey($docName)];
                }

                if ($doctor === null) {
                    $errors[] = "Row {$line}: Matching Doctor not found.";

                    continue;
                }

                $rawDay = strtolower(trim((string) ($row['day_of_week'] ?? '')));
                $dayOfWeek = $dayMap[$rawDay] ?? null;
                if ($dayOfWeek === null) {
                    $errors[] = "Row {$line}: Invalid Day Of Week '{$rawDay}'.";

                    continue;
                }

                $startTime = $this->normalizeTimeOrNull($row['start_time'] ?? null);
                $endTime = $this->normalizeTimeOrNull($row['end_time'] ?? null);
                if ($startTime === null || $endTime === null || $startTime >= $endTime) {
                    $errors[] = "Row {$line}: Start Time and End Time must be valid (HH:MM) with Start < End.";

                    continue;
                }

                $attributes = [
                    'start_time' => $startTime,
                    'end_time' => $endTime,
                    'chamber_no' => $this->csvTransfer->nullableTrimmed($row['chamber_no'] ?? null) ?? 'Chamber 1',
                    'slot_duration_minutes' => isset($row['slot_duration_minutes']) && is_numeric($row['slot_duration_minutes'])
                        ? max(5, min(120, (int) $row['slot_duration_minutes']))
                        : 15,
                    'max_patients' => isset($row['max_patients']) && is_numeric($row['max_patients'])
                        ? max(1, min(500, (int) $row['max_patients']))
                        : null,
                    'is_active' => $this->csvTransfer->normalizeBoolean($row['is_active'] ?? null, true),
                ];

                $existing = DoctorSchedule::query()
                    ->where('doctor_id', $doctor->id)
                    ->where('day_of_week', $dayOfWeek)
                    ->first();

                if ($existing !== null) {
                    if ($strategy === 'update') {
                        $existing->update($attributes);
                        $updated++;

                        continue;
                    }
                    $skipped++;

                    continue;
                }

                DoctorSchedule::create(array_merge($attributes, [
                    'doctor_id' => $doctor->id,
                    'day_of_week' => $dayOfWeek,
                ]));
                $created++;
            }
        });

        return [
            'total_rows' => count($rows),
            'created' => $created,
            'updated' => $updated,
            'skipped' => $skipped,
            'errors' => $errors,
        ];
    }

    // =========================================================================
    // 12. Sanitized Operational & Financial Exports (Queue, Cash Register, Users)
    // =========================================================================

    public function exportQueueTokens(Request $request): StreamedResponse
    {
        $date = $request->input('date', Carbon::today()->toDateString());
        $doctorId = $request->input('doctor_id');
        $status = $request->input('status');
        $search = trim((string) ($request->input('search') ?: $request->input('q')));

        $query = PatientQueueToken::query()
            ->with(['patient:id,patient_no,patient_series,patient_code', 'doctor:id,name'])
            ->whereDate('token_date', $date);

        if ($doctorId) {
            $query->where('doctor_id', $doctorId);
        }
        if ($status) {
            $query->where('status', $status);
        }
        if ($search !== '') {
            $numericSearch = ltrim((string) preg_replace('/[^0-9]/', '', $search), '0');
            $query->where(function ($q) use ($search, $numericSearch): void {
                $q->where('token_code', 'like', "%{$search}%")
                    ->orWhere('patient_name', 'like', "%{$search}%")
                    ->orWhere('patient_phone', 'like', "%{$search}%")
                    ->orWhere('service_room', 'like', "%{$search}%")
                    ->orWhereHas('doctor', fn ($dq) => $dq->where('name', 'like', "%{$search}%"));

                if ($numericSearch !== '' && is_numeric($numericSearch)) {
                    $q->orWhere('token_number', (int) $numericSearch);
                }
            });
        }

        $rows = $query->orderBy('token_number')->get()->map(fn (PatientQueueToken $t): array => [
            $t->token_code,
            $t->token_date?->format('Y-m-d') ?? $date,
            $t->patient?->patient_identifier ?? $t->patient?->patient_code ?? 'Walk-in',
            $t->patient_name,
            $t->patient_phone ?? '',
            $t->doctor?->name ?? 'Unassigned',
            $t->service_room ?? '',
            ucfirst((string) $t->priority),
            ucwords(str_replace('_', ' ', (string) $t->status)),
            $t->called_at?->format('H:i') ?? '',
            $t->started_at?->format('H:i') ?? '',
            $t->completed_at?->format('H:i') ?? '',
            $t->notes ?? '',
        ]);

        return $this->csvTransfer->streamNumberedCsv(
            "queue-tokens-{$date}.csv",
            ['Token Code', 'Date', 'Patient ID', 'Patient Name', 'Phone', 'Doctor', 'Chamber', 'Priority', 'Status', 'Called At', 'Started At', 'Completed At', 'Notes'],
            $rows
        );
    }

    public function exportCashRegister(string $startDate, string $endDate): StreamedResponse
    {
        $rows = Payment::query()
            ->with(['invoice.patient:id,name,patient_code', 'receivedBy:id,name'])
            ->whereDate('payment_date', '>=', $startDate)
            ->whereDate('payment_date', '<=', $endDate)
            ->latest('id')
            ->get()
            ->map(fn (Payment $p): array => [
                $p->payment_number,
                $p->payment_date?->format('Y-m-d') ?? (string) $p->payment_date,
                $p->invoice?->invoice_number ?? "#{$p->invoice_id}",
                $p->invoice?->patient?->name ?? 'Walk-in',
                strtoupper((string) ($p->payment_method ?: 'cash')),
                $p->transaction_reference ?? '',
                number_format((float) $p->amount, 2, '.', ''),
                $p->receivedBy?->name ?? 'Staff',
            ]);

        return $this->csvTransfer->streamNumberedCsv(
            "cash-register-{$startDate}-to-{$endDate}.csv",
            ['Receipt #', 'Payment Date', 'Invoice #', 'Patient Name', 'Payment Method', 'Transaction Ref', 'Amount (BDT)', 'Cashier'],
            $rows
        );
    }

    public function exportUsers(Request $request): StreamedResponse
    {
        $search = $request->string('search')->trim()->value();
        $role = $request->string('role')->trim()->value();
        $status = $request->string('status', 'all')->trim()->value();

        $rows = User::query()
            ->with('roles:id,name')
            ->search($search)
            ->roleFilter($role)
            ->status($status)
            ->orderByDesc('id')
            ->get()
            ->map(fn (User $u): array => [
                $u->id,
                $u->name,
                $u->username ?? '',
                $u->email,
                $u->phone ?? '',
                $u->roles->pluck('name')->join(', '),
                $u->is_active ? 'Active' : 'Inactive',
                $u->must_change_password ? 'Yes' : 'No',
                $u->created_at?->format('Y-m-d') ?? '',
            ]);

        return $this->csvTransfer->streamNumberedCsv(
            'staff-users-audit-'.now()->format('Y-m-d').'.csv',
            ['ID', 'Name', 'Username', 'Email', 'Phone', 'Roles', 'Status', 'Password Reset Pending', 'Created At'],
            $rows
        );
    }

    // =========================================================================
    // 13. Queue Tokens Import, Calendar Export & Leaves Import, Invoices Import, Bulk SMS Import
    // =========================================================================

    public function templateQueueTokens(): StreamedResponse
    {
        return $this->csvTransfer->streamCsv(
            'queue-tokens-import-template.csv',
            ['Patient Code', 'Old Or Other ID', 'Patient Name', 'Patient Phone', 'Token Date', 'Doctor Name', 'Chamber No', 'Priority', 'Notes'],
            [
                ['PAT-00100', '', 'Md. Karim Uddin', '01711223344', now()->toDateString(), 'Dr. A. Rahman', 'Chamber 1', 'normal', 'Pre-booked camp serial #1'],
                ['', '', 'Walk-in Camp Visitor', '01811223344', now()->toDateString(), '', 'Consultation Room', 'urgent', 'Priority triage'],
            ]
        );
    }

    /**
     * @return array{total_rows: int, created: int, updated: int, skipped: int, errors: array<int, string>}
     */
    public function importQueueTokens(UploadedFile $file, string $strategy = 'skip', ?User $user = null): array
    {
        $rows = $this->csvTransfer->parseUploadedFile(
            $file,
            [
                'patient_code' => ['patientcode', 'patientidentifier', 'patientid', 'patid', 'code'],
                'old_or_other_id' => ['oldorotherid', 'oldid', 'legacyid', 'otherid'],
                'patient_name' => ['patientname', 'name', 'fullname'],
                'patient_phone' => ['patientphone', 'phone', 'mobile', 'contact', 'mobileno'],
                'token_date' => ['tokendate', 'date'],
                'doctor_name' => ['doctorname', 'doctor', 'physician'],
                'service_room' => ['chamberno', 'serviceroom', 'chamber', 'room'],
                'priority' => ['priority', 'urgency'],
                'notes' => ['notes', 'remark', 'remarks'],
            ],
            ['patient_name'],
            ['tokens', 'queue', 'data']
        );

        $created = 0;
        $updated = 0;
        $skipped = 0;
        $errors = [];

        DB::transaction(function () use ($rows, $strategy, $user, &$created, &$updated, &$skipped, &$errors): void {
            $patientMaps = $this->buildPatientLookupMaps();

            $doctorsByName = [];
            foreach (Doctor::query()->with(['schedules' => fn ($q) => $q->active()])->get() as $d) {
                $doctorsByName[$this->csvTransfer->compositeKey($d->name)] = $d;
            }

            $nextSeqByDate = [];
            $existingByKey = [];

            foreach ($rows as $index => $row) {
                $line = $index + 2;
                $codeRaw = $this->csvTransfer->nullableTrimmed($row['patient_code'] ?? null);
                $oldIdRaw = $this->csvTransfer->nullableTrimmed($row['old_or_other_id'] ?? null);
                $nameRaw = $this->csvTransfer->nullableTrimmed($row['patient_name'] ?? null);
                $phoneRaw = $this->csvTransfer->nullableTrimmed($row['patient_phone'] ?? null);

                $resolution = $this->resolvePatientFromMaps($patientMaps, $codeRaw, $oldIdRaw, $nameRaw, $phoneRaw, $line);
                if ($resolution['error'] !== null) {
                    $errors[] = $resolution['error'];

                    continue;
                }

                $patient = $resolution['patient'];
                $resolvedName = $nameRaw ?: $patient?->name;
                $resolvedPhone = $phoneRaw ?: $patient?->phone;

                if ($resolvedName === null || $resolvedName === '') {
                    $errors[] = "Row {$line}: Patient Name (or valid registered Patient Code) is required.";

                    continue;
                }

                $tokenDateRaw = $this->csvTransfer->nullableTrimmed($row['token_date'] ?? null);
                $tokenDate = $this->parseDateOrNull($tokenDateRaw) ?? Carbon::today()->toDateString();
                if ($tokenDateRaw !== null && $this->parseDateOrNull($tokenDateRaw) === null) {
                    $errors[] = "Row {$line}: Invalid Token Date '{$tokenDateRaw}'.";

                    continue;
                }

                $doctorNameRaw = $this->csvTransfer->nullableTrimmed($row['doctor_name'] ?? null);
                $doctor = null;
                if ($doctorNameRaw !== null) {
                    $doctor = $doctorsByName[$this->csvTransfer->compositeKey($doctorNameRaw)] ?? null;
                    if ($doctor === null) {
                        $errors[] = "Row {$line}: Doctor '{$doctorNameRaw}' not found.";

                        continue;
                    }
                }

                $serviceRoom = $this->csvTransfer->nullableTrimmed($row['service_room'] ?? null);
                if ($serviceRoom === null && $doctor !== null) {
                    $dow = Carbon::parse($tokenDate)->dayOfWeek;
                    $sch = $doctor->schedules->firstWhere('day_of_week', $dow);
                    $serviceRoom = $sch?->chamber_no;
                }
                $serviceRoom ??= 'Consultation Room';

                $rawPriority = strtolower(trim((string) ($row['priority'] ?? 'normal')));
                $priority = $rawPriority === 'urgent' ? 'urgent' : 'normal';
                $notes = $this->csvTransfer->nullableTrimmed($row['notes'] ?? null);

                if (! isset($existingByKey[$tokenDate])) {
                    $existingByKey[$tokenDate] = [];
                    foreach (PatientQueueToken::query()
                        ->whereDate('token_date', $tokenDate)
                        ->whereNotIn('status', ['cancelled', 'skipped'])
                        ->get(['id', 'doctor_id', 'patient_name', 'patient_phone']) as $tok) {
                        $dedupIdentity = $tok->patient_phone ?: $tok->patient_name;
                        $k = $this->csvTransfer->compositeKey((string) ($tok->doctor_id ?? ''), (string) $dedupIdentity);
                        $existingByKey[$tokenDate][$k] = $tok;
                    }
                }

                $rowDedupKey = $this->csvTransfer->compositeKey((string) ($doctor?->id ?? ''), (string) ($resolvedPhone ?: $resolvedName));
                $existing = $existingByKey[$tokenDate][$rowDedupKey] ?? null;

                if ($existing !== null) {
                    if ($strategy === 'skip') {
                        $skipped++;

                        continue;
                    }
                    if ($strategy === 'update') {
                        $existing->update([
                            'patient_id' => $patient?->id ?? $existing->patient_id,
                            'patient_name' => mb_substr($resolvedName, 0, 255),
                            'patient_phone' => $resolvedPhone ? mb_substr($resolvedPhone, 0, 50) : $existing->patient_phone,
                            'service_room' => mb_substr($serviceRoom, 0, 100),
                            'priority' => $priority,
                            'notes' => $notes,
                        ]);
                        $updated++;

                        continue;
                    }
                }

                if (! isset($nextSeqByDate[$tokenDate])) {
                    $max = (int) PatientQueueToken::query()
                        ->whereDate('token_date', $tokenDate)
                        ->lockForUpdate()
                        ->max('token_number');
                    $nextSeqByDate[$tokenDate] = $max + 1;
                }

                $num = $nextSeqByDate[$tokenDate]++;
                $code = sprintf('T-%03d', $num);

                $createdToken = PatientQueueToken::create([
                    'token_number' => $num,
                    'token_code' => $code,
                    'token_date' => $tokenDate,
                    'patient_id' => $patient?->id,
                    'patient_name' => mb_substr($resolvedName, 0, 255),
                    'patient_phone' => $resolvedPhone ? mb_substr($resolvedPhone, 0, 50) : null,
                    'doctor_id' => $doctor?->id,
                    'service_room' => mb_substr($serviceRoom, 0, 100),
                    'priority' => $priority,
                    'status' => 'waiting',
                    'notes' => $notes,
                    'created_by' => $user?->id,
                ]);

                $existingByKey[$tokenDate][$rowDedupKey] = $createdToken;
                $created++;
            }
        });

        return [
            'total_rows' => count($rows),
            'created' => $created,
            'updated' => $updated,
            'skipped' => $skipped,
            'errors' => $errors,
        ];
    }

    public function exportCalendarEvents(Request $request): StreamedResponse
    {
        $doctorId = $request->input('doctor_id');
        $month = (string) $request->input('month', Carbon::today()->format('Y-m'));
        $search = trim((string) $request->input('search', ''));
        $eventType = (string) $request->input('event_type', 'all');

        $startDate = Carbon::parse($month.'-01')->startOfMonth()->toDateString();
        $endDate = Carbon::parse($month.'-01')->endOfMonth()->toDateString();

        $events = [];

        if (in_array($eventType, ['all', 'appointments'], true)) {
            $appts = AppointmentRequest::query()
                ->with('doctor:id,name')
                ->whereNotNull('scheduled_date')
                ->whereDate('scheduled_date', '>=', $startDate)
                ->whereDate('scheduled_date', '<=', $endDate)
                ->when($doctorId, fn ($q) => $q->where('doctor_id', $doctorId))
                ->when($search !== '', function ($q) use ($search): void {
                    $q->where(function ($sub) use ($search): void {
                        $sub->where('name', 'like', "%{$search}%")
                            ->orWhere('phone', 'like', "%{$search}%")
                            ->orWhere('message', 'like', "%{$search}%")
                            ->orWhereHas('doctor', fn ($dq) => $dq->where('name', 'like', "%{$search}%"));
                    });
                })
                ->get(['id', 'name', 'phone', 'scheduled_date', 'scheduled_time', 'status', 'message', 'doctor_id']);

            foreach ($appts as $a) {
                $events[] = [
                    'date' => $a->scheduled_date?->format('Y-m-d') ?? '',
                    'row' => [
                        $a->scheduled_date?->format('Y-m-d') ?? '',
                        'Appointment',
                        $a->doctor?->name ?? 'Clinic Intake',
                        $a->name,
                        $a->phone,
                        $a->scheduled_time ? substr((string) $a->scheduled_time, 0, 5) : 'Flexible',
                        ucfirst((string) $a->status),
                        $a->message ?? '',
                    ],
                ];
            }
        }

        if (in_array($eventType, ['all', 'visits'], true)) {
            $visits = Visit::query()
                ->with(['patient:id,name,phone', 'doctor:id,name'])
                ->whereDate('visit_date', '>=', $startDate)
                ->whereDate('visit_date', '<=', $endDate)
                ->when($doctorId, fn ($q) => $q->where('doctor_id', $doctorId))
                ->when($search !== '', function ($q) use ($search): void {
                    $q->where(function ($sub) use ($search): void {
                        $sub->whereHas('patient', fn ($pq) => $pq->where('name', 'like', "%{$search}%")->orWhere('phone', 'like', "%{$search}%"))
                            ->orWhereHas('doctor', fn ($dq) => $dq->where('name', 'like', "%{$search}%"));
                    });
                })
                ->get(['id', 'visit_date', 'patient_id', 'doctor_id', 'status', 'final_diagnosis']);

            foreach ($visits as $v) {
                $events[] = [
                    'date' => $v->visit_date?->format('Y-m-d') ?? '',
                    'row' => [
                        $v->visit_date?->format('Y-m-d') ?? '',
                        'Visit',
                        $v->doctor?->name ?? 'Doctor',
                        $v->patient?->name ?? 'Patient',
                        $v->patient?->phone ?? '',
                        "Visit #{$v->id}",
                        ucfirst((string) $v->status),
                        $v->final_diagnosis ?? '',
                    ],
                ];
            }
        }

        if (in_array($eventType, ['all', 'leaves'], true)) {
            $leaves = DoctorLeave::query()
                ->with('doctor:id,name')
                ->whereDate('leave_date', '>=', $startDate)
                ->whereDate('leave_date', '<=', $endDate)
                ->when($doctorId, fn ($q) => $q->where('doctor_id', $doctorId))
                ->when($search !== '', function ($q) use ($search): void {
                    $q->where(function ($sub) use ($search): void {
                        $sub->whereHas('doctor', fn ($dq) => $dq->where('name', 'like', "%{$search}%"))
                            ->orWhere('reason', 'like', "%{$search}%");
                    });
                })
                ->get();

            foreach ($leaves as $l) {
                $events[] = [
                    'date' => $l->leave_date?->format('Y-m-d') ?? '',
                    'row' => [
                        $l->leave_date?->format('Y-m-d') ?? '',
                        'Doctor Leave',
                        $l->doctor?->name ?? 'Doctor',
                        '—',
                        '—',
                        'Full Day Off',
                        'Scheduled Leave',
                        $l->reason ?? 'Official Leave',
                    ],
                ];
            }
        }

        usort($events, static fn (array $a, array $b): int => strcmp($a['date'], $b['date']));

        return $this->csvTransfer->streamNumberedCsv(
            "clinic-calendar-{$month}.csv",
            ['Date', 'Event Type', 'Doctor', 'Patient Name', 'Phone', 'Slot / Reference', 'Status', 'Details / Reason'],
            array_map(static fn (array $item): array => $item['row'], $events)
        );
    }

    public function templateDoctorLeaves(): StreamedResponse
    {
        return $this->csvTransfer->streamCsv(
            'doctor-leaves-import-template.csv',
            ['Doctor Name', 'Doctor Email', 'Leave Date', 'Leave End Date', 'Reason'],
            [
                ['Dr. A. Rahman', '', now()->addDays(7)->toDateString(), '', 'Clinical Conference'],
                ['Dr. A. Rahman', '', now()->addDays(14)->toDateString(), now()->addDays(15)->toDateString(), 'Annual Leave'],
            ]
        );
    }

    /**
     * @return array{total_rows: int, created: int, updated: int, skipped: int, errors: array<int, string>}
     */
    public function importDoctorLeaves(UploadedFile $file, string $strategy = 'skip'): array
    {
        $rows = $this->csvTransfer->parseUploadedFile(
            $file,
            [
                'doctor_name' => ['doctorname', 'doctor'],
                'doctor_email' => ['doctoremail', 'email'],
                'leave_date' => ['leavedate', 'date', 'startdate', 'fromdate'],
                'leave_end_date' => ['leaveenddate', 'enddate', 'todate'],
                'reason' => ['reason', 'notes', 'note'],
            ],
            ['leave_date'],
            ['leaves', 'doctor_leaves', 'data']
        );

        $created = 0;
        $updated = 0;
        $skipped = 0;
        $errors = [];

        DB::transaction(function () use ($rows, $strategy, &$created, &$updated, &$skipped, &$errors): void {
            $byEmail = [];
            $byName = [];
            foreach (Doctor::query()->get(['id', 'name', 'email']) as $d) {
                if (filled($d->email)) {
                    $byEmail[$this->csvTransfer->compositeKey((string) $d->email)] = $d;
                }
                $byName[$this->csvTransfer->compositeKey($d->name)] = $d;
            }

            $totalConflicts = 0;

            foreach ($rows as $index => $row) {
                $line = $index + 2;
                $docEmail = $this->csvTransfer->nullableTrimmed($row['doctor_email'] ?? null);
                $docName = $this->csvTransfer->nullableTrimmed($row['doctor_name'] ?? null);

                $doctor = null;
                if ($docEmail !== null && isset($byEmail[$this->csvTransfer->compositeKey($docEmail)])) {
                    $doctor = $byEmail[$this->csvTransfer->compositeKey($docEmail)];
                } elseif ($docName !== null && isset($byName[$this->csvTransfer->compositeKey($docName)])) {
                    $doctor = $byName[$this->csvTransfer->compositeKey($docName)];
                }

                if ($doctor === null) {
                    $errors[] = "Row {$line}: Matching Doctor not found.";

                    continue;
                }

                $startStr = $this->parseDateOrNull($this->csvTransfer->nullableTrimmed($row['leave_date'] ?? null));
                if ($startStr === null) {
                    $errors[] = "Row {$line}: Valid Leave Date is required.";

                    continue;
                }

                $endRaw = $this->csvTransfer->nullableTrimmed($row['leave_end_date'] ?? null);
                $endStr = $endRaw !== null ? $this->parseDateOrNull($endRaw) : $startStr;
                if ($endStr === null || $endStr < $startStr) {
                    $errors[] = "Row {$line}: Leave End Date must be on or after Leave Date.";

                    continue;
                }

                $startDate = Carbon::parse($startStr);
                $endDate = Carbon::parse($endStr);
                if ($startDate->diffInDays($endDate) > 60) {
                    $errors[] = "Row {$line}: Leave date span exceeds 60 days per row.";

                    continue;
                }

                $reason = mb_substr($this->csvTransfer->nullableTrimmed($row['reason'] ?? null) ?? 'Official Leave', 0, 255);

                $cursor = $startDate->copy();
                while ($cursor->lte($endDate)) {
                    $dateString = $cursor->toDateString();
                    $existing = DoctorLeave::query()
                        ->where('doctor_id', $doctor->id)
                        ->whereDate('leave_date', $dateString)
                        ->first();

                    if ($existing !== null) {
                        if ($strategy === 'update') {
                            $existing->update(['reason' => $reason]);
                            $updated++;
                        } else {
                            $skipped++;
                        }
                    } else {
                        DoctorLeave::create([
                            'doctor_id' => $doctor->id,
                            'leave_date' => $dateString,
                            'reason' => $reason,
                        ]);
                        $created++;

                        $totalConflicts += PatientQueueToken::query()
                            ->where('doctor_id', $doctor->id)
                            ->whereDate('token_date', $dateString)
                            ->whereIn('status', ['waiting', 'in_consultation'])
                            ->count();
                        $totalConflicts += AppointmentRequest::query()
                            ->whereDate('scheduled_date', $dateString)
                            ->whereIn('status', ['pending', 'scheduled'])
                            ->count();
                    }

                    $cursor->addDay();
                }
            }

            if ($totalConflicts > 0) {
                $errors[] = "Note: {$totalConflicts} active booking/queue conflict(s) exist on imported leave dates. Review Visual Calendar to reschedule.";
            }
        });

        return [
            'total_rows' => count($rows),
            'created' => $created,
            'updated' => $updated,
            'skipped' => $skipped,
            'errors' => $errors,
        ];
    }

    public function templateInvoices(): StreamedResponse
    {
        return $this->csvTransfer->streamCsv(
            'invoices-import-template.csv',
            ['Invoice Number', 'Invoice Date', 'Patient Code', 'Old Or Other ID', 'Patient Name', 'Patient Phone', 'Item Type', 'Item Name', 'Subtotal', 'Discount', 'Tax', 'Paid Amount', 'Payment Method', 'Transaction Ref', 'Notes'],
            [
                ['INV-HIST-1001', '2026-01-10', 'PAT-00100', '', 'Md. Karim Uddin', '01711223344', 'consultation', 'Historical Consultation & Medicine Balance', '850.00', '50.00', '0.00', '500.00', 'cash', '', 'Opening balance migration'],
                ['', '2026-01-12', '', 'REG-2024-014', 'Fatema Begum', '01819223344', 'other', 'Legacy Lab & Chamber Fee', '1200.00', '0.00', '0.00', '1200.00', 'bkash', 'TRX9901', 'Settled legacy receipt'],
            ]
        );
    }

    /**
     * @return array{total_rows: int, created: int, updated: int, skipped: int, errors: array<int, string>}
     */
    public function importInvoices(UploadedFile $file, string $strategy = 'skip', ?User $user = null): array
    {
        $rows = $this->csvTransfer->parseUploadedFile(
            $file,
            [
                'invoice_number' => ['invoicenumber', 'invoice', 'billno', 'receiptno'],
                'invoice_date' => ['invoicedate', 'date', 'billdate'],
                'patient_code' => ['patientcode', 'patientidentifier', 'patientid', 'patid', 'code'],
                'old_or_other_id' => ['oldorotherid', 'oldid', 'legacyid', 'otherid'],
                'patient_name' => ['patientname', 'name', 'fullname'],
                'patient_phone' => ['patientphone', 'phone', 'mobile', 'contact'],
                'item_type' => ['itemtype', 'type', 'category'],
                'item_name' => ['itemname', 'description', 'service', 'particulars'],
                'subtotal' => ['subtotal', 'amount', 'totalinvoiced', 'totalamount', 'grossamount'],
                'discount_amount' => ['discount', 'discountamount'],
                'tax_amount' => ['tax', 'taxamount', 'vat'],
                'paid_amount' => ['paidamount', 'paid'],
                'payment_method' => ['paymentmethod', 'method'],
                'transaction_reference' => ['transactionref', 'transactionreference', 'trxid', 'ref'],
                'notes' => ['notes', 'remarks'],
            ],
            ['invoice_date', 'subtotal'],
            ['invoices', 'data']
        );

        $created = 0;
        $updated = 0;
        $skipped = 0;
        $errors = [];

        $allowedItemTypes = ['consultation', 'medicine', 'investigation', 'procedure', 'other'];
        $allowedMethods = ['cash', 'bkash', 'nagad', 'rocket', 'card', 'bank', 'other'];

        DB::transaction(function () use ($rows, $strategy, $user, $allowedItemTypes, $allowedMethods, &$created, &$updated, &$skipped, &$errors): void {
            $patientMaps = $this->buildPatientLookupMaps();
            $existingByNumber = [];

            foreach (Invoice::withTrashed()->get(['id', 'invoice_number', 'status', 'patient_id']) as $inv) {
                $existingByNumber[$this->csvTransfer->compositeKey($inv->invoice_number)] = $inv;
            }

            foreach ($rows as $index => $row) {
                $line = $index + 2;
                $invDate = $this->parseDateOrNull($this->csvTransfer->nullableTrimmed($row['invoice_date'] ?? null));
                if ($invDate === null) {
                    $errors[] = "Row {$line}: Valid Invoice Date is required.";

                    continue;
                }

                $rawSubtotal = $row['subtotal'] ?? null;
                if ($rawSubtotal === null || ! is_numeric($rawSubtotal) || (float) $rawSubtotal < 0) {
                    $errors[] = "Row {$line}: Valid non-negative Subtotal is required.";

                    continue;
                }

                $subtotal = round((float) $rawSubtotal, 2);
                $discount = is_numeric($row['discount_amount'] ?? null) ? max(0.0, round((float) $row['discount_amount'], 2)) : 0.0;
                $tax = is_numeric($row['tax_amount'] ?? null) ? max(0.0, round((float) $row['tax_amount'], 2)) : 0.0;
                $paid = is_numeric($row['paid_amount'] ?? null) ? max(0.0, round((float) $row['paid_amount'], 2)) : 0.0;

                $resolution = $this->resolvePatientFromMaps(
                    $patientMaps,
                    $this->csvTransfer->nullableTrimmed($row['patient_code'] ?? null),
                    $this->csvTransfer->nullableTrimmed($row['old_or_other_id'] ?? null),
                    $this->csvTransfer->nullableTrimmed($row['patient_name'] ?? null),
                    $this->csvTransfer->nullableTrimmed($row['patient_phone'] ?? null),
                    $line
                );

                if ($resolution['error'] !== null) {
                    $errors[] = $resolution['error'];

                    continue;
                }

                $patient = $resolution['patient'];
                if ($patient === null) {
                    $errors[] = "Row {$line}: Matching registered patient required for invoice import.";

                    continue;
                }

                $rawItemType = strtolower(trim((string) ($row['item_type'] ?? 'other')));
                $itemType = in_array($rawItemType, $allowedItemTypes, true) ? $rawItemType : 'other';
                $itemName = mb_substr($this->csvTransfer->nullableTrimmed($row['item_name'] ?? null) ?? 'Historical Billing Entry', 0, 255);

                $rawMethod = strtolower(trim((string) ($row['payment_method'] ?? 'cash')));
                $method = in_array($rawMethod, $allowedMethods, true) ? $rawMethod : 'cash';
                $trxRef = $this->csvTransfer->nullableTrimmed($row['transaction_reference'] ?? null);
                $notes = $this->csvTransfer->nullableTrimmed($row['notes'] ?? null);

                $suppliedInvNo = $this->csvTransfer->nullableTrimmed($row['invoice_number'] ?? null);
                $existing = $suppliedInvNo !== null
                    ? ($existingByNumber[$this->csvTransfer->compositeKey($suppliedInvNo)] ?? null)
                    : null;

                if ($existing !== null) {
                    if ($strategy === 'skip') {
                        $skipped++;

                        continue;
                    }
                    if ($strategy === 'update') {
                        if (in_array($existing->status, ['paid', 'cancelled', 'waived'], true) || $existing->trashed()) {
                            $errors[] = "Row {$line}: Invoice '{$existing->invoice_number}' is locked ({$existing->status}) and skipped.";
                            $skipped++;

                            continue;
                        }

                        $existing->update([
                            'patient_id' => $patient->id,
                            'invoice_date' => $invDate,
                            'discount_amount' => $discount,
                            'discount_type' => 'fixed',
                            'tax_amount' => $tax,
                            'notes' => $notes ?? $existing->notes,
                            'updated_by' => $user?->id,
                        ]);

                        $existing->items()->delete();
                        InvoiceItem::create([
                            'invoice_id' => $existing->id,
                            'item_type' => $itemType,
                            'item_name' => $itemName,
                            'quantity' => 1,
                            'unit_price' => $subtotal,
                            'total_price' => $subtotal,
                            'medicine_batch_id' => null,
                            'notes' => 'Imported historical billing item',
                        ]);

                        $existing->recalculateTotals();
                        $updated++;

                        continue;
                    }
                }

                $invNumber = $suppliedInvNo !== null && ! isset($existingByNumber[$this->csvTransfer->compositeKey($suppliedInvNo)])
                    ? mb_substr($suppliedInvNo, 0, 50)
                    : $this->billingService->generateInvoiceNumber();

                $invoice = Invoice::create([
                    'invoice_number' => $invNumber,
                    'patient_id' => $patient->id,
                    'invoice_date' => $invDate,
                    'discount_amount' => $discount,
                    'discount_type' => 'fixed',
                    'tax_amount' => $tax,
                    'notes' => $notes ?? 'Imported historical invoice',
                    'created_by' => $user?->id,
                ]);

                InvoiceItem::create([
                    'invoice_id' => $invoice->id,
                    'item_type' => $itemType,
                    'item_name' => $itemName,
                    'quantity' => 1,
                    'unit_price' => $subtotal,
                    'total_price' => $subtotal,
                    'medicine_batch_id' => null,
                    'notes' => 'Imported historical billing item',
                ]);

                if ($paid > 0) {
                    $this->billingService->recordPayment($invoice, [
                        'payment_method' => $method,
                        'amount' => $paid,
                        'transaction_reference' => $trxRef,
                        'payment_date' => $invDate,
                        'notes' => 'Imported historical payment',
                    ], $user);
                } else {
                    $invoice->recalculateTotals();
                }

                $existingByNumber[$this->csvTransfer->compositeKey($invNumber)] = $invoice;
                $created++;
            }
        });

        return [
            'total_rows' => count($rows),
            'created' => $created,
            'updated' => $updated,
            'skipped' => $skipped,
            'errors' => $errors,
        ];
    }

    public function templateSmsDispatch(): StreamedResponse
    {
        return $this->csvTransfer->streamCsv(
            'communications-bulk-sms-template.csv',
            ['Phone', 'Patient Code', 'Patient Name', 'Message'],
            [
                ['01711223344', 'PAT-00100', 'Md. Karim Uddin', 'Dear {patient_name}, your follow-up consultation reminder is scheduled for tomorrow morning.'],
                ['01819223344', '', 'Salma Akter', 'Clinic notice: Chamber hours will remain open this Friday from 4 PM to 8 PM.'],
            ]
        );
    }

    /**
     * @return array{total_rows: int, created: int, updated: int, skipped: int, errors: array<int, string>}
     */
    public function importSmsDispatch(UploadedFile $file, ?User $user = null): array
    {
        $rows = $this->csvTransfer->parseUploadedFile(
            $file,
            [
                'phone' => ['phone', 'recipientphone', 'mobile', 'contact'],
                'patient_code' => ['patientcode', 'patientidentifier', 'code'],
                'patient_name' => ['patientname', 'name'],
                'message' => ['message', 'messagetext', 'sms', 'body', 'text'],
            ],
            ['phone', 'message'],
            ['recipients', 'communications', 'data'],
            500
        );

        $sentCount = 0;
        $skippedCount = 0;
        $errors = [];

        $patientMaps = $this->buildPatientLookupMaps();

        foreach ($rows as $index => $row) {
            $line = $index + 2;
            $phone = $this->csvTransfer->nullableTrimmed($row['phone'] ?? null);
            $rawMessage = $this->csvTransfer->nullableTrimmed($row['message'] ?? null);

            if ($phone === null || $rawMessage === null) {
                $errors[] = "Row {$line}: Phone and Message are required.";
                $skippedCount++;

                continue;
            }

            if (mb_strlen($rawMessage) > 1000) {
                $errors[] = "Row {$line}: Message exceeds 1000 characters.";
                $skippedCount++;

                continue;
            }

            $codeRaw = $this->csvTransfer->nullableTrimmed($row['patient_code'] ?? null);
            $nameRaw = $this->csvTransfer->nullableTrimmed($row['patient_name'] ?? null);
            $resolution = $this->resolvePatientFromMaps($patientMaps, $codeRaw, null, $nameRaw, $phone, $line);
            $patient = $resolution['patient'];

            $resolvedName = $nameRaw ?: ($patient?->name ?? 'Patient');
            $finalMessage = str_replace('{patient_name}', $resolvedName, $rawMessage);

            $notification = $this->communicationService->sendSms(
                $phone,
                $finalMessage,
                'bulk_campaign',
                $patient?->id,
                $user
            );

            if ($notification->status === 'sent') {
                $sentCount++;
            } else {
                $skippedCount++;
                $errors[] = "Row {$line}: Gateway failed for {$phone}.";
            }
        }

        return [
            'total_rows' => count($rows),
            'created' => $sentCount,
            'updated' => 0,
            'skipped' => $skippedCount,
            'errors' => $errors,
        ];
    }

    /**
     * @return array{
     *     byCode: array<string, Patient>,
     *     byOldId: array<string, Patient>,
     *     byNamePhone: array<string, Patient>,
     *     byPhone: array<string, list<Patient>>
     * }
     */
    private function buildPatientLookupMaps(): array
    {
        $byCode = [];
        $byOldId = [];
        $byNamePhone = [];
        $byPhone = [];

        foreach (Patient::query()->get([
            'id', 'name', 'phone', 'gender', 'age_years', 'age_months', 'age_days',
            'patient_no', 'patient_series', 'patient_code', 'old_or_other_id',
        ]) as $p) {
            if (filled($p->patient_code)) {
                $byCode[$this->csvTransfer->compositeKey((string) $p->patient_code)] = $p;
            }
            if ($p->patient_no && $p->patient_series) {
                $byCode[$this->csvTransfer->compositeKey("{$p->patient_no}{$p->patient_series}")] = $p;
                $byCode[$this->csvTransfer->compositeKey("{$p->patient_series}-{$p->patient_no}")] = $p;
            }
            if (filled($p->old_or_other_id)) {
                $byOldId[$this->csvTransfer->compositeKey((string) $p->old_or_other_id)] = $p;
            }
            if (filled($p->phone)) {
                $phoneKey = $this->csvTransfer->compositeKey((string) $p->phone);
                $byPhone[$phoneKey][] = $p;
                $byNamePhone[$this->csvTransfer->compositeKey($p->name, (string) $p->phone)] = $p;
            }
        }

        return [
            'byCode' => $byCode,
            'byOldId' => $byOldId,
            'byNamePhone' => $byNamePhone,
            'byPhone' => $byPhone,
        ];
    }

    /**
     * @param  array{byCode: array<string, Patient>, byOldId: array<string, Patient>, byNamePhone: array<string, Patient>, byPhone: array<string, list<Patient>>}  $maps
     * @return array{patient: ?Patient, error: ?string}
     */
    private function resolvePatientFromMaps(
        array $maps,
        ?string $codeRaw,
        ?string $oldIdRaw,
        ?string $nameRaw,
        ?string $phoneRaw,
        int $line
    ): array {
        $patient = null;

        if ($codeRaw !== null) {
            $patient = $maps['byCode'][$this->csvTransfer->compositeKey($codeRaw)] ?? null;
        }
        if ($patient === null && $oldIdRaw !== null) {
            $patient = $maps['byOldId'][$this->csvTransfer->compositeKey($oldIdRaw)] ?? null;
        }
        if ($patient === null && $nameRaw !== null && $phoneRaw !== null) {
            $patient = $maps['byNamePhone'][$this->csvTransfer->compositeKey($nameRaw, $phoneRaw)] ?? null;
        }
        if ($patient === null && $phoneRaw !== null) {
            $matches = $maps['byPhone'][$this->csvTransfer->compositeKey($phoneRaw)] ?? [];
            if (count($matches) === 1) {
                $patient = $matches[0];
            } elseif (count($matches) > 1) {
                return [
                    'patient' => null,
                    'error' => "Row {$line}: Multiple patients share phone '{$phoneRaw}'; specify Patient Code or Patient Name.",
                ];
            }
        }

        return [
            'patient' => $patient,
            'error' => null,
        ];
    }

    private function parseDateOrNull(?string $raw): ?string
    {
        if ($raw === null) {
            return null;
        }

        try {
            return Carbon::parse($raw)->toDateString();
        } catch (\Throwable) {
            return null;
        }
    }

    private function normalizeTimeOrNull(mixed $raw): ?string
    {
        $value = $this->csvTransfer->nullableTrimmed($raw);
        if ($value === null) {
            return null;
        }

        try {
            return Carbon::parse($value)->format('H:i');
        } catch (\Throwable) {
            return null;
        }
    }
}
