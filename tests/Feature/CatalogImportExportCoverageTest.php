<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\AppointmentRequest;
use App\Models\Doctor;
use App\Models\Manufacturer;
use App\Models\Medicine;
use App\Models\MedicineBatch;
use App\Models\Patient;
use App\Models\PatientNotification;
use App\Models\PatientNumberingProfile;
use App\Models\Symptom;
use App\Models\SymptomMedicineMap;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class CatalogImportExportCoverageTest extends TestCase
{
    use RefreshDatabase;

    private User $superAdmin;

    private User $unauthorizedUser;

    protected function setUp(): void
    {
        parent::setUp();

        $permissions = [
            'medicines.view', 'medicines.create', 'medicines.update',
            'pharmaceuticals.view', 'pharmaceuticals.create', 'pharmaceuticals.update',
            'symptoms.view', 'symptoms.create', 'symptoms.update',
            'symptom_medicine_map.view', 'symptom_medicine_map.create', 'symptom_medicine_map.review',
            'lab_investigations.view', 'lab_investigations.create', 'lab_investigations.update',
            'manufacturers.view', 'manufacturers.create', 'manufacturers.update',
            'advice_items.view', 'advice_items.create', 'advice_items.update',
            'food_restrictions.view', 'food_restrictions.create', 'food_restrictions.update',
            'inventory.view', 'inventory.create', 'inventory.update',
            'patients.view', 'patients.create', 'patients.update', 'clinical_records.view',
            'visits.view', 'visits.export',
            'doctors.view', 'appointments.view', 'communications.view',
            'activity_logs.view', 'activity_logs.export',
        ];

        foreach ($permissions as $name) {
            Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
        }

        $role = Role::firstOrCreate(['name' => 'Super Admin', 'guard_name' => 'web']);
        $role->syncPermissions($permissions);

        $this->app->make(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->superAdmin = User::factory()->create([
            'email' => 'superadmin-transfer@remediq.test',
            'is_active' => true,
            'must_change_password' => false,
        ]);
        $this->superAdmin->assignRole($role);

        $this->unauthorizedUser = User::factory()->create([
            'email' => 'restricted-transfer@remediq.test',
            'is_active' => true,
            'must_change_password' => false,
        ]);
    }

    public function test_unauthenticated_and_unauthorized_users_cannot_access_new_import_or_export_routes(): void
    {
        $getRoutes = [
            'admin.symptoms.export',
            'admin.symptoms.import_template',
            'admin.symptom_medicine_map.export',
            'admin.symptom_medicine_map.import_template',
            'admin.pharmaceuticals.import_template',
            'admin.lab_investigations.export',
            'admin.lab_investigations.import_template',
            'admin.manufacturers.export',
            'admin.manufacturers.import_template',
            'admin.advice_items.export',
            'admin.advice_items.import_template',
            'admin.food_restrictions.export',
            'admin.food_restrictions.import_template',
            'admin.inventory.transactions.export',
            'admin.inventory.import_template',
            'admin.patients.import_template',
            'admin.doctors.export',
            'admin.appointment_requests.export',
            'admin.communications.export',
        ];

        foreach ($getRoutes as $name) {
            $this->get(route($name))->assertRedirect(route('login'));
        }

        foreach ($postRoutes = [
            'admin.symptoms.import',
            'admin.pharmaceuticals.import',
            'admin.lab_investigations.import',
            'admin.manufacturers.import',
            'admin.advice_items.import',
            'admin.food_restrictions.import',
            'admin.inventory.import',
            'admin.patients.import',
        ] as $name) {
            $this->post(route($name))->assertRedirect(route('login'));
        }

        foreach ($getRoutes as $name) {
            $this->actingAs($this->unauthorizedUser)->get(route($name))->assertForbidden();
        }

        foreach ($postRoutes as $name) {
            $this->actingAs($this->unauthorizedUser)->post(route($name))->assertForbidden();
        }
    }

    public function test_medicines_template_includes_radar_columns_and_export_respects_stock_status(): void
    {
        $templateRes = $this->actingAs($this->superAdmin)->get(route('admin.medicines.import_template'));
        $templateRes->assertOk();
        $templateContent = $templateRes->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $templateContent);
        $this->assertStringContainsString('Abbreviation', $templateContent);
        $this->assertStringContainsString('Kingdom', $templateContent);
        $this->assertStringContainsString('Keynotes', $templateContent);

        $inStockMed = Medicine::create(['name' => 'InStockArnica', 'potency' => '30C', 'form' => 'drops', 'is_active' => true]);
        Medicine::create(['name' => 'OutStockBryonia', 'potency' => '200C', 'form' => 'drops', 'is_active' => true]);

        MedicineBatch::create([
            'item_type' => 'remedy',
            'medicine_id' => $inStockMed->id,
            'batch_number' => 'MED-INSTOCK-1',
            'potency' => '30C',
            'purchase_price' => 50,
            'selling_price' => 100,
            'initial_quantity' => 10,
            'current_quantity' => 10,
            'unit' => 'bottles',
            'reorder_level' => 2,
            'is_active' => true,
        ]);

        $inStockCsv = $this->actingAs($this->superAdmin)
            ->get(route('admin.medicines.export', ['stock_status' => 'in_stock']))
            ->streamedContent();
        $this->assertStringContainsString('InStockArnica', $inStockCsv);
        $this->assertStringNotContainsString('OutStockBryonia', $inStockCsv);

        $outStockCsv = $this->actingAs($this->superAdmin)
            ->get(route('admin.medicines.export', ['stock_status' => 'out_of_stock']))
            ->streamedContent();
        $this->assertStringContainsString('OutStockBryonia', $outStockCsv);
        $this->assertStringNotContainsString('InStockArnica', $outStockCsv);
    }

    public function test_csv_exporters_emit_utf8_bom_and_neutralize_formula_injection(): void
    {
        Patient::create([
            'patient_no' => 9001,
            'patient_series' => 'A',
            'patient_code' => 'A-9001',
            'name' => '=CMD|\'/C calc\'!A0 রোগী',
            'gender' => 'male',
            'phone' => '01700000001',
            'address' => '@SUM(1+1)',
        ]);

        $patientCsv = $this->actingAs($this->superAdmin)->get(route('admin.patients.export'))->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $patientCsv);
        $this->assertStringContainsString("'=CMD", $patientCsv);
        $this->assertStringContainsString("'@SUM(1+1)", $patientCsv);

        Activity::create([
            'log_name' => 'default',
            'description' => '+1+1',
            'event' => 'tested',
            'causer_type' => User::class,
            'causer_id' => $this->superAdmin->id,
        ]);

        $logCsv = $this->actingAs($this->superAdmin)->get(route('admin.activity_logs.export'))->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $logCsv);
        $this->assertStringContainsString("'+1+1", $logCsv);
    }

    public function test_symptom_medicine_map_template_and_export_work_with_filters(): void
    {
        $symptom = Symptom::create(['code' => 'MIND-T1', 'name_en' => 'Fear of dark', 'category' => 'mind', 'is_active' => true]);
        $medicine = Medicine::create(['name' => 'Stramonium', 'potency' => '200C', 'form' => 'drops', 'is_active' => true]);

        SymptomMedicineMap::create([
            'symptom_id' => $symptom->id,
            'medicine_id' => $medicine->id,
            'priority' => 4,
            'note' => 'Keynote dark terror',
            'review_status' => 'approved',
            'is_approved' => true,
        ]);

        $template = $this->actingAs($this->superAdmin)->get(route('admin.symptom_medicine_map.import_template'));
        $template->assertOk();
        $this->assertStringContainsString('symptom_name,medicine_name', $template->streamedContent());

        $export = $this->actingAs($this->superAdmin)->get(route('admin.symptom_medicine_map.export', ['status' => 'approved']));
        $export->assertOk();
        $content = $export->streamedContent();
        $this->assertStringContainsString('Fear of dark', $content);
        $this->assertStringContainsString('Stramonium', $content);
    }

    public function test_symptoms_pharmaceuticals_and_labs_support_import_and_export(): void
    {
        Symptom::create(['code' => 'HEAD-1', 'name_en' => 'Bursting headache', 'category' => 'head', 'is_active' => true]);

        $symptomFile = UploadedFile::fake()->createWithContent('symptoms.csv', implode("\n", [
            'Code,Name (EN),Name (BN),Chapter,Is Active',
            'HEAD-1,Bursting headache Updated,ফাটা মাথাব্যথা,head,1',
            'GEN-88,Morning lassitude,সকালের অবসাদ,generalities,1',
        ]));

        $this->actingAs($this->superAdmin)
            ->post(route('admin.symptoms.import'), ['file' => $symptomFile, 'duplicate_strategy' => 'update'])
            ->assertRedirect(route('admin.symptoms.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('symptoms', ['code' => 'HEAD-1', 'name_bn' => 'ফাটা মাথাব্যথা']);
        $this->assertDatabaseHas('symptoms', ['code' => 'GEN-88', 'name_en' => 'Morning lassitude']);

        $symptomCsv = $this->actingAs($this->superAdmin)->get(route('admin.symptoms.export'))->streamedContent();
        $this->assertStringContainsString('GEN-88', $symptomCsv);

        $pharmaFile = UploadedFile::fake()->createWithContent('pharma.json', json_encode([
            ['brand_name' => 'Ace Plus', 'generic_name' => 'Paracetamol + Caffeine', 'dosage_form' => 'Tablet', 'strength' => '500mg+65mg', 'manufacturer' => 'Square'],
        ], JSON_THROW_ON_ERROR));

        $this->actingAs($this->superAdmin)
            ->post(route('admin.pharmaceuticals.import'), ['file' => $pharmaFile, 'duplicate_strategy' => 'skip'])
            ->assertRedirect(route('admin.pharmaceuticals.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('pharmaceuticals', ['brand_name' => 'Ace Plus', 'generic_name' => 'Paracetamol + Caffeine']);

        $labFile = UploadedFile::fake()->createWithContent('labs.csv', implode("\n", [
            'Code,Test Name,Name (BN),Category,Specimen Type,Standard Cost,Is Active',
            'ESR,Erythrocyte Sedimentation Rate,ইএসআর,hematology,blood,150,1',
        ]));

        $this->actingAs($this->superAdmin)
            ->post(route('admin.lab_investigations.import'), ['file' => $labFile, 'duplicate_strategy' => 'skip'])
            ->assertRedirect(route('admin.lab_investigations.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('lab_investigations', ['code' => 'ESR', 'category' => 'hematology']);
        $this->assertStringContainsString('Erythrocyte Sedimentation Rate', $this->actingAs($this->superAdmin)->get(route('admin.lab_investigations.export'))->streamedContent());
    }

    public function test_manufacturers_advice_and_food_restrictions_support_import_and_export(): void
    {
        Manufacturer::create(['name' => 'Square Pharma', 'type' => 'allopathic', 'is_active' => true]);

        $mfrCsv = UploadedFile::fake()->createWithContent('mfr.csv', implode("\n", [
            'Name,Short Name,Type,Phone,Is Active',
            'Square Pharma,Square,allopathic,01711111111,1',
            'Schwabe India,Schwabe,homeopathic,01811111111,1',
        ]));

        $this->actingAs($this->superAdmin)
            ->post(route('admin.manufacturers.import'), ['file' => $mfrCsv, 'duplicate_strategy' => 'append'])
            ->assertRedirect(route('admin.manufacturers.index'))
            ->assertSessionHas('success')
            ->assertSessionHas('warning');

        $this->assertDatabaseHas('manufacturers', ['name' => 'Schwabe India', 'type' => 'homeopathic']);
        $this->assertStringContainsString('Schwabe India', $this->actingAs($this->superAdmin)->get(route('admin.manufacturers.export'))->streamedContent());

        $adviceCsv = UploadedFile::fake()->createWithContent('advice.csv', implode("\n", [
            'Text (BN),Text (EN),Category,Is Default,Is Active,Sort Order',
            'পর্যাপ্ত পানি পান করুন,Drink plenty of water,general,1,1,5',
        ]));
        $this->actingAs($this->superAdmin)
            ->post(route('admin.advice_items.import'), ['file' => $adviceCsv, 'duplicate_strategy' => 'skip'])
            ->assertRedirect(route('admin.advice_items.index'))
            ->assertSessionHas('success');
        $this->assertDatabaseHas('advice_items', ['text_en' => 'Drink plenty of water', 'is_default' => true]);
        $this->assertStringContainsString('Drink plenty of water', $this->actingAs($this->superAdmin)->get(route('admin.advice_items.export'))->streamedContent());

        $foodCsv = UploadedFile::fake()->createWithContent('food.csv', implode("\n", [
            'Text (BN),Text (EN),Category,Is Default,Is Active,Sort Order',
            'কাঁচা পেঁয়াজ বর্জন করুন,Avoid raw onion,homeopathic_antidote,1,1,10',
        ]));
        $this->actingAs($this->superAdmin)
            ->post(route('admin.food_restrictions.import'), ['file' => $foodCsv, 'duplicate_strategy' => 'skip'])
            ->assertRedirect(route('admin.food_restrictions.index'))
            ->assertSessionHas('success');
        $this->assertDatabaseHas('food_restrictions', ['text_en' => 'Avoid raw onion']);
        $this->assertStringContainsString('Avoid raw onion', $this->actingAs($this->superAdmin)->get(route('admin.food_restrictions.export'))->streamedContent());
    }

    public function test_inventory_batch_import_patients_import_and_operational_exports_work(): void
    {
        $medicine = Medicine::create(['name' => 'Belladonna', 'potency' => '30C', 'form' => 'drops', 'is_active' => true]);

        $batchFile = UploadedFile::fake()->createWithContent('batches.csv', implode("\n", [
            'Item Type,Item Name,Potency Or Strength,Batch Number,Expiry Date,Purchase Price,Selling Price,Initial Quantity,Unit,Reorder Level,Supplier Name',
            'remedy,Belladonna,30C,BEL-2027-01,2027-12-31,80,150,25,bottles,5,Schwabe',
            'remedy,UnknownRemedy,30C,UNK-01,2027-12-31,10,20,5,bottles,1,Test',
        ]));

        $this->actingAs($this->superAdmin)
            ->post(route('admin.inventory.import'), ['file' => $batchFile, 'duplicate_strategy' => 'skip'])
            ->assertRedirect(route('admin.inventory.index'))
            ->assertSessionHas('success')
            ->assertSessionHas('warning');

        $this->assertDatabaseHas('medicine_batches', ['medicine_id' => $medicine->id, 'batch_number' => 'BEL-2027-01', 'current_quantity' => 25]);
        $ledgerCsv = $this->actingAs($this->superAdmin)->get(route('admin.inventory.transactions.export'))->streamedContent();
        $this->assertStringContainsString('BEL-2027-01', $ledgerCsv);

        $profile = PatientNumberingProfile::query()->where('is_active', true)->where('is_default', true)->first()
            ?? PatientNumberingProfile::create([
                'name' => 'General Profile',
                'category' => 'General',
                'prefix' => 'A',
                'separator' => '-',
                'starting_number' => 500,
                'number_padding' => 4,
                'is_default' => true,
                'is_active' => true,
            ]);

        $patientsFile = UploadedFile::fake()->createWithContent('patients.csv', implode("\n", [
            'Name,Gender,Phone,Age Years,Old Or Other ID',
            'Migrated Patient,female,01755555555,29,LEG-99',
        ]));

        $this->actingAs($this->superAdmin)
            ->post(route('admin.patients.import'), ['file' => $patientsFile, 'duplicate_strategy' => 'skip'])
            ->assertRedirect(route('admin.patients.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('patients', [
            'name' => 'Migrated Patient',
            'old_or_other_id' => 'LEG-99',
            'patient_numbering_profile_id' => $profile->id,
        ]);

        Doctor::create(['name' => 'Dr. Roster Test', 'specialty' => 'Classical Homeopath', 'is_active' => true]);
        AppointmentRequest::create(['name' => 'Inquiry Patient', 'phone' => '01800000000', 'status' => 'pending']);
        PatientNotification::create(['channel' => 'sms', 'recipient_phone' => '01900000000', 'message_body' => 'Token issued', 'status' => 'sent']);

        $this->assertStringContainsString('Dr. Roster Test', $this->actingAs($this->superAdmin)->get(route('admin.doctors.export'))->streamedContent());
        $this->assertStringContainsString('Inquiry Patient', $this->actingAs($this->superAdmin)->get(route('admin.appointment_requests.export'))->streamedContent());
        $this->assertStringContainsString('Token issued', $this->actingAs($this->superAdmin)->get(route('admin.communications.export'))->streamedContent());
    }
}
