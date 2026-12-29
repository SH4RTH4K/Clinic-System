<?php

declare(strict_types=1);

namespace App\Services\Admin;

use App\Models\Medicine;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MedicineImportExportService
{
    private const HEADER_ALIASES = [
        'name' => ['name', 'remedyname', 'remedy', 'medicinename', 'medicine'],
        'abbreviation' => ['abbreviation', 'abbr', 'radarabbr', 'shortname'],
        'common_name' => ['commonname', 'synonym', 'englishname'],
        'kingdom' => ['kingdom', 'sourcekingdom'],
        'family' => ['family', 'botanicalfamily', 'group'],
        'miasm' => ['miasm', 'miasmatic'],
        'thermal_state' => ['thermalstate', 'thermal', 'temperament'],
        'potency' => ['potency', 'power', 'scale'],
        'form' => ['form', 'formulation', 'type'],
        'default_instruction' => ['defaultinstruction', 'instruction', 'instructions', 'dosage', 'direction'],
        'keynotes' => ['keynotes', 'keynote', 'materiamedica'],
        'relationships' => ['relationships', 'related', 'complementary', 'dd'],
        'is_active' => ['isactive', 'active', 'status'],
        'stock_qty' => ['stockqty', 'stock', 'quantity', 'qty'],
    ];

    public function __construct(private readonly CsvDataTransferService $csvTransfer) {}

    /**
     * Export medicines matching request filters to streamed CSV.
     */
    public function exportCsv(Request $request): StreamedResponse
    {
        $query = Medicine::query()
            ->withSum(['batches as total_stock' => function ($q): void {
                $q->active();
            }], 'current_quantity')
            ->withCount(['batches as active_batches_count' => function ($q): void {
                $q->active();
            }]);

        if ($search = $request->input('search')) {
            $query->search((string) $search);
        }

        if ($request->filled('scale') && $request->input('scale') !== 'all') {
            $query->scale((string) $request->input('scale'));
        }

        if ($request->filled('form') && $request->input('form') !== 'all') {
            $query->where('form', (string) $request->input('form'));
        }

        if ($request->filled('kingdom') && $request->input('kingdom') !== 'all') {
            $query->kingdom((string) $request->input('kingdom'));
        }

        if ($request->filled('thermal_state') && $request->input('thermal_state') !== 'all') {
            $query->thermal((string) $request->input('thermal_state'));
        }

        if ($request->filled('status') && $request->input('status') !== 'all') {
            $query->where('is_active', $request->input('status') === 'active');
        }

        if ($request->filled('stock_status') && $request->input('stock_status') !== 'all') {
            if ($request->input('stock_status') === 'in_stock') {
                $query->whereHas('batches', fn ($b) => $b->active()->where('current_quantity', '>', 0));
            } elseif ($request->input('stock_status') === 'out_of_stock') {
                $query->whereDoesntHave('batches', fn ($b) => $b->active()->where('current_quantity', '>', 0));
            }
        }

        $medicines = $query->orderBy('name')->get()->values();
        $hasRadar = Medicine::hasRadarColumns();

        $rowHeader = ['SL', 'Remedy Name'];
        if ($hasRadar) {
            array_push($rowHeader, 'Abbreviation', 'Common Name', 'Kingdom', 'Family', 'Miasm', 'Thermal State');
        }
        array_push($rowHeader, 'Potency', 'Form', 'Default Instruction');
        if ($hasRadar) {
            array_push($rowHeader, 'Keynotes', 'Relationships');
        }
        array_push($rowHeader, 'Is Active', 'Stock Qty', 'Physical Batch Stock (Ref)');

        $rows = [];
        foreach ($medicines as $index => $m) {
            $row = [$index + 1, $m->name];
            if ($hasRadar) {
                array_push(
                    $row,
                    $m->abbreviation ?? '',
                    $m->common_name ?? '',
                    $m->kingdom ?? '',
                    $m->family ?? '',
                    $m->miasm ?? '',
                    $m->thermal_state ?? ''
                );
            }
            array_push($row, $m->potency, $m->form, $m->default_instruction ?? '');
            if ($hasRadar) {
                array_push($row, $m->keynotes ?? '', $m->relationships ?? '');
            }
            array_push($row, $m->is_active ? '1' : '0', $m->stock_qty ?? 0, (float) ($m->total_stock ?? 0));
            $rows[] = $row;
        }

        return $this->csvTransfer->streamCsv(
            'homeopathic-medicines-catalog-'.now()->format('Y-m-d').'.csv',
            $rowHeader,
            $rows
        );
    }

    /**
     * Export template CSV with sample homeopathic remedies and RADAR taxonomy columns.
     */
    public function downloadTemplate(): StreamedResponse
    {
        $headers = [
            'Remedy Name',
            'Abbreviation',
            'Common Name',
            'Kingdom',
            'Family',
            'Miasm',
            'Thermal State',
            'Potency',
            'Form',
            'Default Instruction',
            'Keynotes',
            'Relationships',
            'Is Active',
            'Stock Qty',
        ];

        $samples = [
            ['Arnica Montana', 'arn.', "Leopard's Bane", 'Plant', 'Compositae', 'Sycosis', 'Chilly', '30C', 'drops', '৫ ফোটা করে দিনে ৩ বার খাবার আধা ঘন্টা আগে', 'Trauma, soreness, bruised feeling as if beaten; refuses touch.', 'Complementary: Acon., Rhus-t.', '1', '10'],
            ['Thuja Occidentalis', 'thuj.', 'Arbor Vitae', 'Plant', 'Coniferae', 'Sycosis', 'Chilly', '200C', 'pills', '৪টি করে গ্লোবিউলস সকালে খালি পেটে', 'Fixed ideas, fig warts, profuse sweat on uncovered parts.', 'Follows well: Med., Merc., Sulph.', '1', '15'],
            ['Aconitum Napellus', 'acon.', 'Monkshood', 'Plant', 'Ranunculaceae', 'Acute/Psora', 'Ambitendent', '1M', 'liquid', '৩ ফোটা জিহ্বায় সরাসরি সকাল ও রাতে', 'Sudden onset after cold dry wind; intense fear and restlessness.', 'Complementary: Coff., Sulph.', '1', '5'],
            ['Nux Vomica', 'nux-v.', 'Poison Nut', 'Plant', 'Loganiaceae', 'Psora/Sycotic', 'Chilly', '30C', 'drops', '৫ ফোটা রাতে ঘুমানোর পূর্বে', 'Irritable, chilly, oversensitive; gastric upsets from stimulants.', 'Incompatible: Zinc.', '1', '20'],
            ['Bryonia Alba', 'bry.', 'Wild Hops', 'Plant', 'Cucurbitaceae', 'Psora', 'Hot', '200C', 'drops', '৫ ফোটা দিনে ২ বার কুসুম গরম পানির সাথে', 'Worse from least motion; great thirst for large quantities.', 'Complementary: Alum., Rhus-t.', '1', '8'],
            ['Sulphur', 'sulph.', 'Brimstone', 'Mineral', 'Elemental', 'Psora', 'Hot', '0/1', 'pills', '৪টি করে বড়ি প্রতি সকালে ১ বার', 'Burning heat, aversion to washing, 11 AM empty stomach sinking.', 'Follows well: Acon., Nux-v.', '1', '12'],
            ['Calendula Officinalis', 'calen.', 'Marigold', 'Plant', 'Compositae', 'Psora', 'Ambitendent', 'Q', 'liquid', 'বাহ্যিক প্রয়োগ অথবা ১০ ফোটা পানির সাথে', 'Rapid healing of open wounds and lacerations; prevents suppuration.', 'Compare: Arn., Hyper.', '1', '25'],
        ];

        return $this->csvTransfer->streamCsv('medicines-import-template.csv', $headers, $samples);
    }

    /**
     * Import medicines from an uploaded CSV or JSON file with duplicate avoidance strategy.
     *
     * @return array{total_rows: int, created: int, updated: int, skipped: int, errors: array<int, string>}
     */
    public function import(UploadedFile $file, string $duplicateStrategy = 'skip'): array
    {
        $parsedRows = $this->csvTransfer->parseUploadedFile(
            $file,
            self::HEADER_ALIASES,
            ['name', 'potency'],
            ['medicines', 'data']
        );

        $created = 0;
        $updated = 0;
        $skipped = 0;
        $errors = [];

        /** @var Collection<string, Medicine> $existingCatalog */
        $existingCatalog = Medicine::query()
            ->get()
            ->keyBy(fn (Medicine $m): string => $this->csvTransfer->compositeKey($m->name, $m->potency));

        $hasRadarColumns = Medicine::hasRadarColumns();

        DB::transaction(function () use ($parsedRows, $duplicateStrategy, &$created, &$updated, &$skipped, &$errors, $existingCatalog, $hasRadarColumns): void {
            foreach ($parsedRows as $index => $row) {
                $lineNumber = $index + 2;

                $name = trim((string) ($row['name'] ?? ''));
                $potency = trim((string) ($row['potency'] ?? ''));

                if ($name === '' || $potency === '') {
                    $errors[] = "Row {$lineNumber}: Remedy Name and Potency are required fields.";

                    continue;
                }

                $form = $this->normalizeForm((string) ($row['form'] ?? 'drops'));
                $defaultInstruction = $this->csvTransfer->nullableTrimmed($row['default_instruction'] ?? null);
                $abbreviation = $this->csvTransfer->nullableTrimmed($row['abbreviation'] ?? null);
                $commonName = $this->csvTransfer->nullableTrimmed($row['common_name'] ?? null);
                $kingdom = $this->csvTransfer->nullableTrimmed($row['kingdom'] ?? null);
                $family = $this->csvTransfer->nullableTrimmed($row['family'] ?? null);
                $miasm = $this->csvTransfer->nullableTrimmed($row['miasm'] ?? null);
                $thermalState = $this->csvTransfer->nullableTrimmed($row['thermal_state'] ?? null);
                $keynotes = $this->csvTransfer->nullableTrimmed($row['keynotes'] ?? null);
                $relationships = $this->csvTransfer->nullableTrimmed($row['relationships'] ?? null);
                $isActive = $this->csvTransfer->normalizeBoolean($row['is_active'] ?? true);
                $stockQty = isset($row['stock_qty']) && is_numeric($row['stock_qty'])
                    ? max(0, (int) $row['stock_qty'])
                    : null;

                $key = $this->csvTransfer->compositeKey($name, $potency);

                if ($existingCatalog->has($key)) {
                    $existing = $existingCatalog->get($key);

                    if ($duplicateStrategy === 'skip') {
                        $skipped++;

                        continue;
                    }

                    if ($duplicateStrategy === 'update') {
                        $updateData = [
                            'form' => $form,
                            'default_instruction' => $defaultInstruction ?? $existing->default_instruction,
                            'is_active' => $isActive,
                        ];

                        if ($hasRadarColumns) {
                            $updateData['abbreviation'] = $abbreviation ?? $existing->abbreviation;
                            $updateData['common_name'] = $commonName ?? $existing->common_name;
                            $updateData['kingdom'] = $kingdom ?? $existing->kingdom;
                            $updateData['family'] = $family ?? $existing->family;
                            $updateData['miasm'] = $miasm ?? $existing->miasm;
                            $updateData['thermal_state'] = $thermalState ?? $existing->thermal_state;
                            $updateData['keynotes'] = $keynotes ?? $existing->keynotes;
                            $updateData['relationships'] = $relationships ?? $existing->relationships;
                        }

                        if ($stockQty !== null) {
                            $updateData['stock_qty'] = $stockQty;
                        }

                        $existing->update($updateData);
                        $updated++;

                        continue;
                    }
                }

                $createPayload = [
                    'name' => $name,
                    'potency' => $potency,
                    'form' => $form,
                    'default_instruction' => $defaultInstruction,
                    'is_active' => $isActive,
                    'stock_qty' => $stockQty ?? 0,
                ];

                if ($hasRadarColumns) {
                    $createPayload['abbreviation'] = $abbreviation;
                    $createPayload['common_name'] = $commonName;
                    $createPayload['kingdom'] = $kingdom;
                    $createPayload['family'] = $family;
                    $createPayload['miasm'] = $miasm;
                    $createPayload['thermal_state'] = $thermalState;
                    $createPayload['keynotes'] = $keynotes;
                    $createPayload['relationships'] = $relationships;
                }

                $medicine = Medicine::create($createPayload);
                $existingCatalog->put($key, $medicine);
                $created++;
            }
        });

        return [
            'total_rows' => count($parsedRows),
            'created' => $created,
            'updated' => $updated,
            'skipped' => $skipped,
            'errors' => $errors,
        ];
    }

    private function normalizeForm(string $rawForm): string
    {
        $cleaned = mb_strtolower(trim($rawForm));

        if (in_array($cleaned, ['pills', 'pill', 'globules', 'globule', 'বড়ি', 'পিল', 'ট্যাবলেট', 'tablets', 'tablet', 'tab'], true)) {
            return 'pills';
        }

        if (in_array($cleaned, ['liquid', 'dilution', 'লিকুইড', 'liq', 'mother tincture', 'tincture', 'q', 'mt', 'ø'], true)) {
            return 'liquid';
        }

        return 'drops';
    }
}
