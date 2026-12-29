<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\AdviceItem;
use App\Models\AppointmentRequest;
use App\Models\Doctor;
use App\Models\DoctorSchedule;
use App\Models\FoodRestriction;
use App\Models\Invoice;
use App\Models\LabInvestigation;
use App\Models\Manufacturer;
use App\Models\Medicine;
use App\Models\MedicineBatch;
use App\Models\Patient;
use App\Models\PatientNotification;
use App\Models\PatientNumberingProfile;
use App\Models\PatientQueueToken;
use App\Models\Payment;
use App\Models\StockTransaction;
use App\Models\Symptom;
use App\Models\SymptomMedicineMap;
use App\Models\User;
use App\Models\Visit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Inertia\Testing\AssertableInertia as Assert;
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
            'visits.view', 'visits.create', 'visits.export',
            'doctors.view', 'doctors.create', 'appointments.view', 'appointments.create',
            'calendar.view', 'calendar.manage', 'billing.view', 'billing.create',
            'queue.view', 'queue.manage',
            'communications.view', 'communications.send',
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
            'admin.doctors.import_template',
            'admin.appointment_requests.export',
            'admin.appointment_requests.import_template',
            'admin.doctor_schedules.export',
            'admin.doctor_schedules.import_template',
            'admin.visits.import_template',
            'admin.billing.cash_register.export',
            'admin.invoices.import_template',
            'admin.queue.export',
            'admin.queue.import_template',
            'admin.calendar.export',
            'admin.calendar.leaves.import_template',
            'admin.users.export',
            'admin.communications.export',
            'admin.communications.import_template',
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
            'admin.visits.import',
            'admin.doctors.import',
            'admin.appointment_requests.import',
            'admin.doctor_schedules.import',
            'admin.queue.import',
            'admin.calendar.leaves.import',
            'admin.invoices.import',
            'admin.communications.import',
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

    public function test_visits_import_enforces_clinical_records_gate_and_preserves_inventory(): void
    {
        $visitCreatorWithoutClinical = User::factory()->create([
            'email' => 'frontdesk-no-clinical@remediq.test',
            'is_active' => true,
            'must_change_password' => false,
        ]);
        $visitCreatorWithoutClinical->givePermissionTo(['visits.create']);

        $this->actingAs($visitCreatorWithoutClinical)
            ->get(route('admin.visits.import_template'))
            ->assertForbidden();

        $fileDenied = UploadedFile::fake()->createWithContent('visits.csv', "Visit Date,Chief Complaint\n2026-02-01,Fever");
        $this->actingAs($visitCreatorWithoutClinical)
            ->post(route('admin.visits.import'), ['file' => $fileDenied, 'duplicate_strategy' => 'skip'])
            ->assertForbidden();

        $medicine = Medicine::create(['name' => 'Belladonna', 'potency' => '30C', 'form' => 'drops', 'is_active' => true]);
        $batch = MedicineBatch::create([
            'item_type' => 'remedy',
            'medicine_id' => $medicine->id,
            'batch_number' => 'LOCK-STOCK-1',
            'expiry_date' => '2028-12-31',
            'initial_quantity' => 40,
            'current_quantity' => 40,
            'unit' => 'bottles',
        ]);

        $doctor = Doctor::create(['name' => 'Dr. Clinical Importer', 'is_active' => true]);
        $patient = Patient::factory()->create([
            'name' => 'History Visit Patient',
            'phone' => '01788990011',
            'patient_code' => 'PAT-9001',
            'old_or_other_id' => 'OLD-V1',
        ]);

        $tpl = $this->actingAs($this->superAdmin)->get(route('admin.visits.import_template'));
        $tpl->assertOk();
        $this->assertStringContainsString('Chief Complaint', $tpl->streamedContent());

        $csv = UploadedFile::fake()->createWithContent('visits.csv', implode("\n", [
            'Patient Code,Old Or Other ID,Patient Name,Patient Phone,Visit Date,Doctor Name,Chief Complaint,Provisional Diagnosis,Final Diagnosis,Clinical Notes,Diagnosis Notes,Prescribed Medications,Follow-up Date,Status',
            'PAT-9001,,History Visit Patient,01788990011,2026-02-10,Dr. Clinical Importer,Throbbing headache,Migraine,Classical Migraine,Worse sunlight,Drink water,Belladonna 30C (5 drops BD),2026-02-20,finalized',
            ',OLD-V1,History Visit Patient,01788990011,2026-02-12,Dr. Clinical Importer,Mild acidity,Dyspepsia,,After oily food,,,2026-02-25,draft',
            'UNKNOWN-CODE,,,01999999999,2026-02-15,,Ghost Complaint,,,,,,,draft',
        ]));

        $this->actingAs($this->superAdmin)
            ->post(route('admin.visits.import'), ['file' => $csv, 'duplicate_strategy' => 'skip'])
            ->assertRedirect(route('admin.visits.index'))
            ->assertSessionHas('success')
            ->assertSessionHas('warning');

        $this->assertDatabaseHas('visits', [
            'patient_id' => $patient->id,
            'doctor_id' => $doctor->id,
            'chief_complaint' => 'Throbbing headache',
            'final_diagnosis' => 'Classical Migraine',
            'status' => 'finalized',
        ]);

        $finalizedVisit = Visit::where('chief_complaint', 'Throbbing headache')->firstOrFail();
        $this->assertStringContainsString('[Imported Rx]: Belladonna 30C (5 drops BD)', (string) $finalizedVisit->diagnosis_notes);
        $this->assertSame(40, (int) $batch->fresh()->current_quantity);

        $updateCsv = UploadedFile::fake()->createWithContent('visits-update.csv', implode("\n", [
            'Patient Code,Visit Date,Chief Complaint,Final Diagnosis,Status',
            'PAT-9001,2026-02-10,Throbbing headache,Attempted Overwrite,finalized',
            'PAT-9001,2026-02-12,Mild acidity,Updated Draft Diagnosis,draft',
        ]));

        $this->actingAs($this->superAdmin)
            ->post(route('admin.visits.import'), ['file' => $updateCsv, 'duplicate_strategy' => 'update'])
            ->assertRedirect(route('admin.visits.index'))
            ->assertSessionHas('warning');

        $this->assertSame('Classical Migraine', $finalizedVisit->fresh()->final_diagnosis);
        $this->assertDatabaseHas('visits', [
            'patient_id' => $patient->id,
            'chief_complaint' => 'Mild acidity',
            'final_diagnosis' => 'Updated Draft Diagnosis',
        ]);
    }

    public function test_doctors_appointments_and_schedules_import_and_operational_exports(): void
    {
        $docCsv = UploadedFile::fake()->createWithContent('doctors.csv', implode("\n", [
            'Name,Name (BN),Credentials,Specialty,Govt Reg No,Phone,Email,Sort Order,Active',
            'Dr. Imported Specialist,ডাঃ স্পেশালিস্ট,BHMS,Homeopathy,H-7788,01711112222,docimport@remediq.test,3,1',
        ]));

        $this->actingAs($this->superAdmin)
            ->post(route('admin.doctors.import'), ['file' => $docCsv, 'duplicate_strategy' => 'skip'])
            ->assertRedirect(route('admin.doctors.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('doctors', ['name' => 'Dr. Imported Specialist', 'govt_reg_no' => 'H-7788']);
        $doctorsExport = $this->actingAs($this->superAdmin)->get(route('admin.doctors.export'))->streamedContent();
        $this->assertStringContainsString('H-7788', $doctorsExport);

        $apptCsv = UploadedFile::fake()->createWithContent('appointments.csv', implode("\n", [
            'Patient Name,Phone,Preferred Date,Preferred Time,Status,Source,Concern / Notes',
            'Camp Inquiry,01799887766,2026-12-30,11:00,scheduled,camp,Seasonal allergy',
        ]));

        $this->actingAs($this->superAdmin)
            ->post(route('admin.appointment_requests.import'), ['file' => $apptCsv, 'duplicate_strategy' => 'skip'])
            ->assertRedirect(route('admin.appointment_requests.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('appointment_requests', ['name' => 'Camp Inquiry', 'source' => 'camp', 'status' => 'scheduled']);

        $schedCsv = UploadedFile::fake()->createWithContent('schedules.csv', implode("\n", [
            'Doctor Name,Doctor Email,Day Of Week,Start Time,End Time,Chamber No,Slot Minutes,Max Patients,Active',
            ',docimport@remediq.test,Saturday,09:00,13:00,Chamber 2,15,25,1',
        ]));

        $this->actingAs($this->superAdmin)
            ->post(route('admin.doctor_schedules.import'), ['file' => $schedCsv, 'duplicate_strategy' => 'update'])
            ->assertRedirect(route('admin.doctor_schedules.index'))
            ->assertSessionHas('success');

        $importedDoc = Doctor::where('email', 'docimport@remediq.test')->firstOrFail();
        $this->assertDatabaseHas('doctor_schedules', [
            'doctor_id' => $importedDoc->id,
            'day_of_week' => 6,
            'chamber_no' => 'Chamber 2',
        ]);
        $schedExport = $this->actingAs($this->superAdmin)->get(route('admin.doctor_schedules.export'))->streamedContent();
        $this->assertStringContainsString('Dr. Imported Specialist', $schedExport);

        $patient = Patient::factory()->create(['name' => 'Cash Export Patient']);
        $invoice = Invoice::create([
            'invoice_number' => 'INV-EXP-01',
            'patient_id' => $patient->id,
            'invoice_date' => '2026-12-28',
            'subtotal' => 500,
            'total_amount' => 500,
            'paid_amount' => 500,
            'due_amount' => 0,
            'status' => 'paid',
        ]);
        Payment::create([
            'payment_number' => 'PAY-EXP-01',
            'invoice_id' => $invoice->id,
            'payment_method' => 'bkash',
            'amount' => 500,
            'transaction_reference' => 'TRX9988',
            'payment_date' => '2026-12-28',
            'received_by' => $this->superAdmin->id,
        ]);

        $cashCsv = $this->actingAs($this->superAdmin)
            ->get(route('admin.billing.cash_register.export', ['start_date' => '2026-12-28', 'end_date' => '2026-12-28']))
            ->streamedContent();
        $this->assertStringContainsString('PAY-EXP-01', $cashCsv);
        $this->assertStringContainsString('TRX9988', $cashCsv);

        PatientQueueToken::create([
            'token_number' => 1,
            'token_code' => 'T-001',
            'token_date' => '2026-12-28',
            'patient_id' => $patient->id,
            'patient_name' => 'Cash Export Patient',
            'doctor_id' => $importedDoc->id,
            'status' => 'waiting',
        ]);

        $queueCsv = $this->actingAs($this->superAdmin)
            ->get(route('admin.queue.export', ['date' => '2026-12-28']))
            ->streamedContent();
        $this->assertStringContainsString('T-001', $queueCsv);
        $this->assertStringContainsString('Cash Export Patient', $queueCsv);

        $usersCsv = $this->actingAs($this->superAdmin)->get(route('admin.users.export'))->streamedContent();
        $this->assertStringContainsString('superadmin-transfer@remediq.test', $usersCsv);
        $this->assertStringNotContainsString($this->superAdmin->password, $usersCsv);
    }

    public function test_queue_calendar_invoices_and_bulk_sms_imports_respect_safety_guards(): void
    {
        $doctor = Doctor::create(['name' => 'Dr. Ops Roster', 'email' => 'opsdoc@remediq.test', 'is_active' => true]);
        DoctorSchedule::create([
            'doctor_id' => $doctor->id,
            'day_of_week' => 1,
            'start_time' => '09:00',
            'end_time' => '13:00',
            'chamber_no' => 'OPD Chamber 3',
            'slot_duration_minutes' => 15,
            'is_active' => true,
        ]);

        $patient = Patient::factory()->create([
            'name' => 'Camp Registered Patient',
            'phone' => '01722334455',
            'patient_code' => 'PAT-7301',
        ]);

        // 1. Queue Token Import (no SMS flood, assigns sequential tokens)
        $queueCsv = UploadedFile::fake()->createWithContent('queue.csv', implode("\n", [
            'Patient Code,Patient Name,Patient Phone,Token Date,Doctor Name,Chamber No,Priority,Notes',
            'PAT-7301,,01722334455,2026-12-28,Dr. Ops Roster,,normal,Monday camp checkup',
            ',Walk-in Guest,01822334455,2026-12-28,Dr. Ops Roster,Triage Bay,urgent,Fever urgent',
        ]));

        $this->actingAs($this->superAdmin)
            ->post(route('admin.queue.import'), ['file' => $queueCsv, 'duplicate_strategy' => 'skip'])
            ->assertRedirect(route('admin.queue.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('patient_queue_tokens', [
            'token_code' => 'T-001',
            'patient_id' => $patient->id,
            'service_room' => 'OPD Chamber 3',
            'priority' => 'normal',
        ]);
        $this->assertDatabaseHas('patient_queue_tokens', [
            'token_code' => 'T-002',
            'patient_name' => 'Walk-in Guest',
            'service_room' => 'Triage Bay',
            'priority' => 'urgent',
        ]);
        $this->assertSame(0, PatientNotification::count());

        // 2. Calendar Leaves Import (conflict detection + calendar export)
        $leavesCsv = UploadedFile::fake()->createWithContent('leaves.csv', implode("\n", [
            'Doctor Name,Doctor Email,Leave Date,Leave End Date,Reason',
            'Dr. Ops Roster,,2026-12-28,2026-12-29,Annual Conference',
        ]));

        $this->actingAs($this->superAdmin)
            ->post(route('admin.calendar.leaves.import'), ['file' => $leavesCsv, 'duplicate_strategy' => 'skip'])
            ->assertRedirect(route('admin.calendar.index'))
            ->assertSessionHas('success')
            ->assertSessionHas('warning');

        $this->assertDatabaseHas('doctor_leaves', [
            'doctor_id' => $doctor->id,
            'reason' => 'Annual Conference',
        ]);

        $calCsv = $this->actingAs($this->superAdmin)
            ->get(route('admin.calendar.export', ['month' => '2026-12']))
            ->streamedContent();
        $this->assertStringContainsString('Annual Conference', $calCsv);
        $this->assertStringContainsString('Doctor Leave', $calCsv);

        // 3. Historical Invoices Import (zero inventory deduction + locked settled protection)
        $medicine = Medicine::create(['name' => 'Arsenicum', 'potency' => '30C', 'form' => 'drops', 'is_active' => true]);
        $batch = MedicineBatch::create([
            'item_type' => 'remedy',
            'medicine_id' => $medicine->id,
            'batch_number' => 'HIST-BILL-LOCK',
            'expiry_date' => '2028-12-31',
            'initial_quantity' => 50,
            'current_quantity' => 50,
            'unit' => 'bottles',
        ]);

        $invCsv = UploadedFile::fake()->createWithContent('invoices.csv', implode("\n", [
            'Invoice Number,Invoice Date,Patient Code,Item Type,Item Name,Subtotal,Discount,Tax,Paid Amount,Payment Method,Transaction Ref,Notes',
            'INV-HIST-73,2026-12-20,PAT-7301,consultation,Historical Consultation Fee,850,50,0,500,bkash,TRX73,Opening balance',
            'INV-PAID-73,2026-12-21,PAT-7301,other,Paid Historical Bill,600,0,0,600,cash,,Settled bill',
        ]));

        $this->actingAs($this->superAdmin)
            ->post(route('admin.invoices.import'), ['file' => $invCsv, 'duplicate_strategy' => 'skip'])
            ->assertRedirect(route('admin.invoices.index'))
            ->assertSessionHas('success');

        $partialInv = Invoice::where('invoice_number', 'INV-HIST-73')->firstOrFail();
        $this->assertSame('800.00', (string) $partialInv->total_amount);
        $this->assertSame('500.00', (string) $partialInv->paid_amount);
        $this->assertSame('300.00', (string) $partialInv->due_amount);
        $this->assertSame('partially_paid', $partialInv->status);
        $this->assertSame(50, (int) $batch->fresh()->current_quantity);

        $paidInv = Invoice::where('invoice_number', 'INV-PAID-73')->firstOrFail();
        $this->assertSame('paid', $paidInv->status);

        $invUpdateCsv = UploadedFile::fake()->createWithContent('invoices-upd.csv', implode("\n", [
            'Invoice Number,Invoice Date,Patient Code,Item Type,Item Name,Subtotal,Discount,Tax,Paid Amount',
            'INV-PAID-73,2026-12-21,PAT-7301,other,Tampered Bill,9999,0,0,0',
            'INV-HIST-73,2026-12-20,PAT-7301,consultation,Adjusted Historical Fee,950,50,0,0',
        ]));

        $this->actingAs($this->superAdmin)
            ->post(route('admin.invoices.import'), ['file' => $invUpdateCsv, 'duplicate_strategy' => 'update'])
            ->assertRedirect(route('admin.invoices.index'))
            ->assertSessionHas('warning');

        $this->assertSame('600.00', (string) $paidInv->fresh()->total_amount);
        $this->assertSame('900.00', (string) $partialInv->fresh()->total_amount);

        // 4. Bulk SMS Campaign Dispatch Import (validates & logs real dispatches)
        $smsCsv = UploadedFile::fake()->createWithContent('bulk-sms.csv', implode("\n", [
            'Phone,Patient Code,Patient Name,Message',
            '01722334455,PAT-7301,Camp Registered Patient,"Dear {patient_name}, camp hours start at 9 AM."',
            ',,Missing Phone,Should skip cleanly',
        ]));

        $this->actingAs($this->superAdmin)
            ->post(route('admin.communications.import'), ['file' => $smsCsv, 'duplicate_strategy' => 'skip'])
            ->assertRedirect(route('admin.communications.index'))
            ->assertSessionHas('success')
            ->assertSessionHas('warning');

        $this->assertDatabaseHas('patient_notifications', [
            'patient_id' => $patient->id,
            'event_type' => 'bulk_campaign',
            'message_body' => 'Dear Camp Registered Patient, camp hours start at 9 AM.',
            'status' => 'sent',
        ]);
    }

    public function test_symptom_map_and_inventory_csv_exports_reimport_cleanly(): void
    {
        $symptom = Symptom::create(['name_en' => 'Throbbing frontal headache', 'category' => 'head', 'is_active' => true]);
        $medicine = Medicine::create(['name' => 'Belladonna', 'potency' => '30C', 'form' => 'drops', 'is_active' => true]);
        SymptomMedicineMap::create([
            'symptom_id' => $symptom->id,
            'medicine_id' => $medicine->id,
            'priority' => 4,
            'note' => 'Sudden violent onset',
            'review_status' => 'approved',
            'is_approved' => true,
        ]);

        // Export Symptom Map CSV (includes review_status column) -> Upload to Import Preview must succeed cleanly
        $exportedMapCsv = $this->actingAs($this->superAdmin)
            ->get(route('admin.symptom_medicine_map.export'))
            ->streamedContent();
        $this->assertStringContainsString('review_status', $exportedMapCsv);

        $mapUpload = UploadedFile::fake()->createWithContent('repertory-export.csv', $exportedMapCsv);
        $this->actingAs($this->superAdmin)
            ->post(route('admin.symptom_medicine_map.import'), ['csv_file' => $mapUpload])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('importPreviewToken');

        // Export Inventory Stocktake Audit CSV (includes (BDT), '—', 'No Expiry') -> Re-import cleanly under update
        $batch = MedicineBatch::create([
            'item_type' => 'remedy',
            'medicine_id' => $medicine->id,
            'batch_number' => 'AUDIT-ROUNDTRIP-01',
            'potency' => '30C',
            'purchase_price' => 95,
            'selling_price' => 145,
            'initial_quantity' => 30,
            'current_quantity' => 30,
            'reorder_level' => 5,
            'expiry_date' => null,
            'supplier_name' => null,
            'is_active' => true,
        ]);

        $exportedInventoryCsv = $this->actingAs($this->superAdmin)
            ->get(route('admin.inventory.export'))
            ->streamedContent();
        $this->assertStringContainsString('Purchase Price (BDT)', $exportedInventoryCsv);
        $this->assertStringContainsString('No Expiry', $exportedInventoryCsv);

        $updatedCsv = str_replace('145.00', '165.00', $exportedInventoryCsv);
        $invUpload = UploadedFile::fake()->createWithContent('inventory-export.csv', $updatedCsv);

        $this->actingAs($this->superAdmin)
            ->post(route('admin.inventory.import'), [
                'file' => $invUpload,
                'duplicate_strategy' => 'update',
            ])
            ->assertRedirect(route('admin.inventory.index'))
            ->assertSessionHas('success')
            ->assertSessionMissing('warning');

        $this->assertSame('165.00', (string) $batch->fresh()->selling_price);
        $this->assertSame('95.00', (string) $batch->fresh()->purchase_price);
        $this->assertNull($batch->fresh()->expiry_date);
    }

    public function test_paginated_admin_directories_expose_continuous_from_to_total_offsets(): void
    {
        for ($i = 1; $i <= 18; $i++) {
            Manufacturer::create([
                'name' => sprintf('Vendor Co %02d', $i),
                'type' => 'homeopathic',
                'is_active' => true,
            ]);

            Symptom::create([
                'code' => sprintf('SYM-%02d', $i),
                'name_en' => sprintf('Clinical Rubric %02d', $i),
                'category' => 'mind',
                'is_active' => true,
            ]);
        }

        for ($i = 1; $i <= 12; $i++) {
            Patient::create([
                'patient_no' => $i,
                'patient_series' => 'A',
                'patient_code' => sprintf('A-2026-%06d', $i),
                'name' => sprintf('Patient %02d', $i),
                'gender' => 'male',
                'phone' => sprintf('0170000%04d', $i),
            ]);
        }

        for ($i = 1; $i <= 27; $i++) {
            PatientNotification::create([
                'channel' => 'sms',
                'recipient_phone' => sprintf('0180000%04d', $i),
                'event_type' => 'manual',
                'message_body' => "Notification #{$i}",
                'status' => 'sent',
                'sender_id' => $this->superAdmin->id,
            ]);
        }

        $this->actingAs($this->superAdmin)
            ->get(route('admin.manufacturers.index', ['page' => 2]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('manufacturers.from', 16)
                ->where('manufacturers.to', 18)
                ->where('manufacturers.total', 18)
                ->has('manufacturers.data', 3)
            );

        $this->actingAs($this->superAdmin)
            ->get(route('admin.symptoms.index', ['page' => 2]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('symptoms.from', 16)
                ->where('symptoms.to', 18)
                ->where('symptoms.total', 18)
                ->has('symptoms.data', 3)
            );

        $this->actingAs($this->superAdmin)
            ->get(route('admin.patients.index', ['page' => 2]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('patients.from', 11)
                ->where('patients.to', 12)
                ->where('patients.total', 12)
                ->has('patients.data', 2)
            );

        $this->actingAs($this->superAdmin)
            ->get(route('admin.communications.index', ['page' => 2]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('notifications.from', 26)
                ->where('notifications.to', 27)
                ->where('notifications.total', 27)
                ->has('notifications.data', 2)
            );
    }

    public function test_all_directory_and_operational_csv_exports_include_leading_sl_and_reimport_cleanly(): void
    {
        $manufacturer = Manufacturer::create([
            'name' => 'Apex Homeo Lab',
            'short_name' => 'Apex',
            'type' => 'homeopathic',
            'is_active' => true,
        ]);

        $medicine = Medicine::create([
            'name' => 'Sulphur',
            'potency' => '200C',
            'form' => 'drops',
            'is_active' => true,
        ]);

        $symptom = Symptom::create([
            'code' => 'SKIN-99',
            'name_en' => 'Burning itching eruption',
            'category' => 'skin',
            'is_active' => true,
        ]);

        SymptomMedicineMap::create([
            'symptom_id' => $symptom->id,
            'medicine_id' => $medicine->id,
            'priority' => 4,
            'review_status' => 'approved',
            'is_approved' => true,
        ]);

        LabInvestigation::create([
            'code' => 'CBC',
            'name' => 'Complete Blood Count',
            'category' => 'hematology',
            'specimen_type' => 'blood',
            'standard_cost' => 350,
            'is_active' => true,
        ]);

        AdviceItem::create([
            'text_bn' => 'সকালে খালি পেটে ওষুধ খাবেন',
            'text_en' => 'Take on an empty stomach',
            'category' => 'general',
            'is_default' => true,
            'is_active' => true,
        ]);

        FoodRestriction::create([
            'text_bn' => 'টক খাবার পরিহার করুন',
            'text_en' => 'Avoid sour foods',
            'category' => 'general',
            'is_default' => true,
            'is_active' => true,
        ]);

        $batch = MedicineBatch::create([
            'item_type' => 'remedy',
            'medicine_id' => $medicine->id,
            'batch_number' => 'SUL-LOW-01',
            'potency' => '200C',
            'purchase_price' => 80,
            'selling_price' => 130,
            'initial_quantity' => 10,
            'current_quantity' => 2,
            'reorder_level' => 10,
            'supplier_name' => $manufacturer->name,
            'is_active' => true,
        ]);

        StockTransaction::create([
            'medicine_batch_id' => $batch->id,
            'transaction_type' => 'purchase',
            'quantity' => 10,
            'balance_after' => 10,
            'performed_by' => $this->superAdmin->id,
        ]);

        $doctor = Doctor::create([
            'name' => 'Dr. Serial Audit',
            'specialty' => 'Classical Homeopathy',
            'is_active' => true,
        ]);

        DoctorSchedule::create([
            'doctor_id' => $doctor->id,
            'day_of_week' => 0,
            'start_time' => '09:00',
            'end_time' => '13:00',
            'chamber_no' => 'Chamber 1',
            'slot_duration_minutes' => 15,
            'max_patients' => 20,
            'is_active' => true,
        ]);

        $patient = Patient::create([
            'patient_no' => 501,
            'patient_series' => 'A',
            'patient_code' => 'A-2026-000501',
            'name' => 'Karim Uddin',
            'gender' => 'male',
            'phone' => '01755551111',
        ]);

        $visit = Visit::create([
            'patient_id' => $patient->id,
            'doctor_id' => $doctor->id,
            'visit_date' => now()->toDateString(),
            'chief_complaint' => 'Pruritus',
            'status' => 'finalized',
            'created_by' => $this->superAdmin->id,
        ]);

        PatientQueueToken::create([
            'token_number' => 1,
            'token_code' => 'Q-001',
            'token_date' => now()->toDateString(),
            'patient_id' => $patient->id,
            'patient_name' => $patient->name,
            'doctor_id' => $doctor->id,
            'status' => 'waiting',
            'priority' => 'normal',
        ]);

        AppointmentRequest::create([
            'name' => 'Scheduled Caller',
            'phone' => '01755552222',
            'preferred_date' => now()->toDateString(),
            'scheduled_date' => now()->toDateString(),
            'scheduled_time' => '10:30',
            'doctor_id' => $doctor->id,
            'status' => 'scheduled',
        ]);

        $invoice = Invoice::create([
            'invoice_number' => 'INV-SL-01',
            'patient_id' => $patient->id,
            'visit_id' => $visit->id,
            'invoice_date' => now()->toDateString(),
            'subtotal' => 500,
            'total_amount' => 500,
            'paid_amount' => 500,
            'due_amount' => 0,
            'status' => 'paid',
            'created_by' => $this->superAdmin->id,
        ]);

        Payment::create([
            'invoice_id' => $invoice->id,
            'payment_number' => 'PAY-SL-01',
            'amount' => 500,
            'payment_method' => 'cash',
            'payment_date' => now()->toDateString(),
            'received_by' => $this->superAdmin->id,
        ]);

        PatientNotification::create([
            'channel' => 'sms',
            'patient_id' => $patient->id,
            'recipient_phone' => '01755551111',
            'event_type' => 'manual',
            'message_body' => 'Appointment confirmed.',
            'status' => 'sent',
            'sender_id' => $this->superAdmin->id,
        ]);

        Activity::create([
            'log_name' => 'default',
            'description' => 'audit.sl.verified',
            'event' => 'tested',
            'causer_type' => User::class,
            'causer_id' => $this->superAdmin->id,
        ]);

        $exportRoutes = [
            route('admin.manufacturers.export'),
            route('admin.symptoms.export'),
            route('admin.symptom_medicine_map.export'),
            route('admin.lab_investigations.export'),
            route('admin.advice_items.export'),
            route('admin.food_restrictions.export'),
            route('admin.inventory.export'),
            route('admin.inventory.purchase_order_draft'),
            route('admin.inventory.transactions.export'),
            route('admin.patients.export'),
            route('admin.visits.export'),
            route('admin.queue.export', ['date' => now()->toDateString()]),
            route('admin.appointment_requests.export'),
            route('admin.invoices.export'),
            route('admin.billing.cash_register.export', ['start_date' => now()->toDateString(), 'end_date' => now()->toDateString()]),
            route('admin.communications.export'),
            route('admin.reports.export'),
            route('admin.doctors.export'),
            route('admin.doctor_schedules.export'),
            route('admin.calendar.export', ['month' => now()->format('Y-m')]),
            route('admin.users.export'),
            route('admin.activity_logs.export'),
        ];

        foreach ($exportRoutes as $url) {
            $response = $this->actingAs($this->superAdmin)->get($url);
            $response->assertOk();

            $cleanCsv = ltrim($response->streamedContent(), "\xEF\xBB\xBF");
            $lines = array_values(array_filter(preg_split('/\R/', trim($cleanCsv)) ?: []));

            $this->assertGreaterThanOrEqual(2, count($lines), "Expected non-empty CSV for {$url}");
            $this->assertSame('SL', str_getcsv($lines[0])[0], "Missing leading SL header for {$url}");
            $this->assertSame('1', str_getcsv($lines[1])[0], "Expected first row SL=1 for {$url}");
        }

        // Verify blank import templates remain free of display SL column
        foreach ([
            route('admin.manufacturers.import_template'),
            route('admin.symptoms.import_template'),
            route('admin.symptom_medicine_map.import_template'),
            route('admin.patients.import_template'),
        ] as $templateUrl) {
            $tplContent = ltrim($this->actingAs($this->superAdmin)->get($templateUrl)->streamedContent(), "\xEF\xBB\xBF");
            $tplLines = array_values(array_filter(preg_split('/\R/', trim($tplContent)) ?: []));
            $this->assertNotSame('SL', str_getcsv($tplLines[0])[0], "Import template {$templateUrl} should not require SL");
        }

        // Verify SL-prefixed Manufacturers CSV re-imports seamlessly without duplicating or failing
        $exportedManufacturers = $this->actingAs($this->superAdmin)->get(route('admin.manufacturers.export'))->streamedContent();
        $mfgUpload = UploadedFile::fake()->createWithContent('manufacturers-with-sl.csv', $exportedManufacturers);
        $this->actingAs($this->superAdmin)
            ->post(route('admin.manufacturers.import'), ['file' => $mfgUpload, 'duplicate_strategy' => 'skip'])
            ->assertRedirect(route('admin.manufacturers.index'))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');
        $this->assertSame(1, Manufacturer::where('name', 'Apex Homeo Lab')->count());
    }
}
