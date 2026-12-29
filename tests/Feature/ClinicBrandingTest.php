<?php

namespace Tests\Feature;

use App\Models\AdviceItem;
use App\Models\ClinicSetting;
use App\Models\Doctor;
use App\Models\FoodRestriction;
use App\Models\Medicine;
use App\Models\Patient;
use App\Models\Pharmaceutical;
use App\Models\PrescriptionItem;
use App\Models\User;
use App\Models\Visit;
use App\Services\Pdf\PdfRendererService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ClinicBrandingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');

        foreach ([
            'clinic_settings.view',
            'clinic_settings.update',
            'doctors.view',
            'doctors.create',
            'doctors.update',
            'clinical_records.view',
            'patients.view',
            'visits.view',
            'visits.export',
        ] as $permission) {
            Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
        }

        $role = Role::firstOrCreate(['name' => 'Super Admin', 'guard_name' => 'web']);
        $role->syncPermissions(Permission::all());
    }

    public function test_super_admin_can_upload_clinic_logo_and_favicon(): void
    {
        $admin = User::factory()->create(['is_active' => true]);
        $admin->assignRole('Super Admin');

        ClinicSetting::create([
            'clinic_name_en' => 'RemediQ Health',
            'phone' => '+8801700000000',
            'address' => 'Dhaka, Bangladesh',
            'doctor_name' => 'Dr. Homeopath',
            'doctor_credentials' => 'BHMS',
        ]);

        $logoFile = UploadedFile::fake()->image('remediq_logo.png', 300, 100);
        $faviconFile = UploadedFile::fake()->create('favicon.ico', 32, 'image/x-icon');

        $response = $this->actingAs($admin)
            ->post(route('admin.settings.update'), [
                '_method' => 'put',
                'clinic_name_en' => 'RemediQ Health Center',
                'phone' => '+8801700000000',
                'address' => 'Dhaka, Bangladesh',
                'logo' => $logoFile,
                'favicon' => $faviconFile,
            ]);

        $response->assertRedirect(route('admin.settings.edit'));
        $response->assertSessionHas('success');

        $settings = ClinicSetting::first();
        $this->assertNotNull($settings->logo_path);
        $this->assertNotNull($settings->favicon_path);

        Storage::disk('public')->assertExists($settings->logo_path);
        Storage::disk('public')->assertExists($settings->favicon_path);
    }

    public function test_public_routes_stream_clinic_logo_and_favicon(): void
    {
        $logoFile = UploadedFile::fake()->image('remediq_logo.png', 200, 80);
        $logoPath = $logoFile->store('branding', 'public');

        $faviconFile = UploadedFile::fake()->create('remediq_favicon.png', 32, 'image/png');
        $faviconPath = $faviconFile->store('branding', 'public');

        ClinicSetting::create([
            'clinic_name_en' => 'RemediQ Clinic',
            'phone' => '+8801700000000',
            'address' => 'Dhaka',
            'doctor_name' => 'Dr. Hahnemann',
            'doctor_credentials' => 'MD',
            'logo_path' => $logoPath,
            'favicon_path' => $faviconPath,
        ]);

        $logoResponse = $this->get(route('clinic.logo'));
        $logoResponse->assertOk();
        $logoResponse->assertHeader('X-Content-Type-Options', 'nosniff');

        $faviconResponse = $this->get(route('clinic.favicon'));
        $faviconResponse->assertOk();
    }

    public function test_super_admin_can_remove_uploaded_logo_and_favicon(): void
    {
        $admin = User::factory()->create(['is_active' => true]);
        $admin->assignRole('Super Admin');

        $logoFile = UploadedFile::fake()->image('logo.png', 100, 100);
        $logoPath = $logoFile->store('branding', 'public');

        $faviconFile = UploadedFile::fake()->create('favicon.ico', 16, 'image/x-icon');
        $faviconPath = $faviconFile->store('branding', 'public');

        $settings = ClinicSetting::create([
            'clinic_name_en' => 'RemediQ',
            'phone' => '123456',
            'address' => 'Test',
            'doctor_name' => 'Dr',
            'doctor_credentials' => 'MBBS',
            'logo_path' => $logoPath,
            'favicon_path' => $faviconPath,
        ]);

        $response = $this->actingAs($admin)
            ->post(route('admin.settings.update'), [
                '_method' => 'put',
                'clinic_name_en' => 'RemediQ',
                'phone' => '123456',
                'address' => 'Test',
                'remove_logo' => true,
                'remove_favicon' => true,
            ]);

        $response->assertRedirect(route('admin.settings.edit'));

        $settings->refresh();
        $this->assertNull($settings->logo_path);
        $this->assertNull($settings->favicon_path);

        Storage::disk('public')->assertMissing($logoPath);
        Storage::disk('public')->assertMissing($faviconPath);
    }

    public function test_doctor_signature_and_seal_upload_and_streaming(): void
    {
        $admin = User::factory()->create(['is_active' => true]);
        $admin->assignRole('Super Admin');

        $doctor = Doctor::create([
            'name' => 'Dr. Samuel Hahnemann',
            'qualification' => 'MD',
            'specialty' => 'Homeopathy',
            'is_active' => true,
        ]);

        $signatureFile = UploadedFile::fake()->image('doctor_signature.png', 200, 80);
        $sealFile = UploadedFile::fake()->image('doctor_seal.png', 100, 100);

        $response = $this->actingAs($admin)
            ->post(route('admin.doctors.update', $doctor), [
                '_method' => 'put',
                'name' => 'Dr. Samuel Hahnemann',
                'signature' => $signatureFile,
                'seal' => $sealFile,
            ]);

        $response->assertRedirect(route('admin.doctors.index'));

        $doctor->refresh();
        $this->assertNotNull($doctor->signature_path);
        $this->assertNotNull($doctor->seal_path);

        Storage::disk('public')->assertExists($doctor->signature_path);
        Storage::disk('public')->assertExists($doctor->seal_path);

        $sigResponse = $this->get(route('doctors.signature', $doctor));
        $sigResponse->assertOk();
        $sigResponse->assertHeader('X-Content-Type-Options', 'nosniff');

        $sealResponse = $this->get(route('doctors.seal', $doctor));
        $sealResponse->assertOk();
        $sealResponse->assertHeader('X-Content-Type-Options', 'nosniff');
    }

    public function test_prescription_pdf_supports_pre_printed_pad_mode(): void
    {
        $admin = User::factory()->create(['is_active' => true]);
        $admin->assignRole('Super Admin');
        $admin->givePermissionTo(['clinical_records.view', 'patients.view', 'visits.view', 'visits.export']);

        ClinicSetting::create([
            'clinic_name_en' => 'RemediQ Holistic Clinic',
            'phone' => '+8801700000000',
            'address' => 'Dhaka, Bangladesh',
            'doctor_name' => 'Dr. Lead Practitioner',
            'doctor_credentials' => 'BHMS',
        ]);

        $patient = Patient::factory()->create([
            'name' => 'John Doe',
            'phone' => '+8801711111111',
            'gender' => 'male',
        ]);

        $doctor = Doctor::create([
            'name' => 'Dr. Lead Practitioner',
            'qualification' => 'BHMS (Gold Medalist)',
            'is_active' => true,
        ]);

        $visit = Visit::factory()->finalized()->create([
            'patient_id' => $patient->id,
            'doctor_id' => $doctor->id,
            'visit_date' => now()->toDateString(),
            'chief_complaint' => 'Headache and fever',
            'finalized_at' => now(),
            'finalized_by' => $admin->id,
            'patient_snapshot' => [
                'name' => 'John Doe',
                'patient_identifier' => 'T-1',
                'patient_id' => '1',
                'phone' => '+8801711111111',
                'gender' => 'male',
            ],
            'prescription_authorizer_snapshot' => [
                'authorized_at' => now()->toIso8601String(),
                'doctor_name' => 'Dr. Lead Practitioner',
            ],
        ]);

        $medicine = Medicine::create([
            'name' => 'Arnica Montana',
            'potency' => '200C',
            'form' => 'drops',
        ]);

        PrescriptionItem::create([
            'visit_id' => $visit->id,
            'medicine_id' => $medicine->id,
            'sort_order' => 0,
            'timing' => ['morning'],
            'before_after' => 'after',
            'dose_qty' => 4,
            'dose_unit' => 'drops',
            'dilution_note' => 'With half cup water',
            'duration_days' => 7,
            'prescription_version' => 1,
            'prescription_snapshot' => [
                'medicine_id' => $medicine->id,
                'medicine_name' => $medicine->name,
                'potency' => $medicine->potency,
                'formulation' => $medicine->form,
                'authorizer' => [
                    'authorized_by_user_id' => $admin->id,
                    'authorized_at' => now()->toISOString(),
                ],
                'provenance' => [
                    'kind' => 'prescriber_authorized_capture',
                    'status' => 'captured_at_authorization',
                    'captured_at' => now()->toISOString(),
                ],
                'directions' => [
                    'timing' => ['morning'],
                    'before_after' => 'after',
                    'dose_qty' => 4,
                    'dose_unit' => 'drops',
                    'dilution_note' => 'With half cup water',
                    'duration_days' => 7,
                ],
            ],
        ]);

        // Regular PDF export
        $responseRegular = $this->actingAs($admin)->get(route('admin.visits.pdf', $visit));
        $responseRegular->assertOk();
        $responseRegular->assertHeader('Content-Type', 'application/pdf');

        // Pre-printed pad mode export
        $responsePrePrinted = $this->actingAs($admin)->get(route('admin.visits.pdf', [$visit, 'pre_printed' => 1]));
        $responsePrePrinted->assertOk();
        $responsePrePrinted->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_pre_printed_and_standard_pdf_render_single_page_with_bold_bengali_fonts_and_custom_margin(): void
    {
        $admin = User::factory()->create(['is_active' => true]);
        $admin->assignRole('Super Admin');

        $this->actingAs($admin)->put(route('admin.settings.update'), [
            'clinic_name_en' => 'RemediQ Holistic Clinic',
            'clinic_name_bn' => 'রেমেডিকিউ ক্লিনিক',
            'phone' => '+8801700000000',
            'address' => 'Dhaka, Bangladesh',
            'pre_printed_top_margin_mm' => 45,
        ])->assertRedirect()->assertSessionHasNoErrors();

        $settings = ClinicSetting::firstOrFail();
        $this->assertSame(45, $settings->getPrescriptionConfig()['pre_printed_top_margin_mm']);

        $patient = Patient::factory()->create(['name' => 'Test Patient', 'gender' => 'male']);
        $doctor = Doctor::create(['name' => 'Dr. Test Prescriber', 'qualification' => 'BHMS', 'is_active' => true]);
        $medicine = Medicine::create(['name' => 'Sulphur', 'potency' => '200CH', 'form' => 'drops']);

        $visit = Visit::factory()->finalized()->create([
            'patient_id' => $patient->id,
            'doctor_id' => $doctor->id,
            'visit_date' => '2026-12-29',
            'chief_complaint' => 'Chronic skin eruption and irritation.',
            'finalized_at' => now(),
            'finalized_by' => $admin->id,
            'patient_snapshot' => [
                'patient_id' => $patient->id,
                'patient_identifier' => 'A-2026-0001',
                'name' => 'Test Patient',
                'gender' => 'male',
            ],
            'prescription_authorizer_snapshot' => [
                'doctor_id' => $doctor->id,
                'doctor_name' => $doctor->name,
                'credentials' => 'BHMS',
                'authorized_by_user_id' => $admin->id,
                'authorized_by_name' => $admin->name,
                'authorized_at' => now()->toISOString(),
            ],
        ]);

        PrescriptionItem::create([
            'visit_id' => $visit->id,
            'medicine_id' => $medicine->id,
            'timing' => ['morning', 'night'],
            'before_after' => 'before',
            'dose_qty' => 5.00,
            'dose_unit' => 'drops',
            'dilution_note' => 'with half a cup of water',
            'duration_days' => null,
            'duration_mode' => 'continue',
            'duration_label' => 'Continue',
            'prescription_version' => 1,
            'prescription_snapshot' => [
                'medicine_id' => $medicine->id,
                'medicine_name' => $medicine->name,
                'potency' => $medicine->potency,
                'formulation' => $medicine->form,
                'authorizer' => [
                    'authorized_by_user_id' => $admin->id,
                    'authorized_by_name' => $admin->name,
                    'authorized_at' => now()->toISOString(),
                ],
                'provenance' => [
                    'kind' => 'prescriber_authorized_capture',
                    'status' => 'captured_at_authorization',
                    'captured_at' => now()->toISOString(),
                ],
                'directions' => [
                    'timing' => ['morning', 'night'],
                    'before_after' => 'before',
                    'dose_qty' => '5.00',
                    'dose_unit' => 'drops',
                    'dilution_note' => 'with half a cup of water',
                    'duration_days' => null,
                    'duration_mode' => 'continue',
                    'duration_label' => 'Continue',
                    'duration_label_bn' => 'চলবে',
                ],
            ],
        ]);

        $adviceIds = collect(range(1, 10))->map(fn (int $i): int => AdviceItem::create([
            'text_bn' => "পরামর্শ {$i}",
            'text_en' => "Advice {$i}",
            'is_active' => true,
        ])->id)->all();
        $foodIds = collect(range(1, 8))->map(fn (int $i): int => FoodRestriction::create([
            'text_bn' => "নিষেধ {$i}",
            'text_en' => "Restriction {$i}",
            'is_active' => true,
        ])->id)->all();
        $visit->adviceItems()->sync($adviceIds);
        $visit->foodRestrictions()->sync($foodIds);

        $visit->load(['patient', 'doctor', 'prescriptionItems.medicine', 'prescriptionItems.pharmaceutical', 'adviceItems', 'foodRestrictions']);
        $config = $settings->getPrescriptionConfig();

        foreach ([true, false] as $isPrePrinted) {
            $html = view('pdf.prescription', [
                'visit' => $visit,
                'vital' => null,
                'settings' => $settings,
                'practiceType' => 'homeopathy',
                'prescriptionConfig' => $config,
                'isPrePrinted' => $isPrePrinted,
                'logoBase64' => null,
                'signatureBase64' => null,
                'sealBase64' => null,
            ])->render();

            $this->assertStringNotContainsString('5.00 ফোটা', $html);
            $this->assertStringContainsString('5 ফোটা', $html);
            $this->assertStringContainsString('চলবে', $html);

            if ($isPrePrinted) {
                $this->assertStringContainsString('margin: 45mm', $html);
                $this->assertStringNotContainsString('<div class="document-status"', $html);
            } else {
                $this->assertStringContainsString('<div class="document-status"', $html);
            }

            $rendered = app(PdfRendererService::class)->renderHtml($html, [
                'format' => 'A4',
                'margin_left' => 11,
                'margin_right' => 11,
                'margin_top' => $isPrePrinted ? 45 : 9,
                'margin_bottom' => 10,
            ]);

            $this->assertSame(1, $rendered['pages']);
            $this->assertStringStartsWith('%PDF-', $rendered['bytes']);
            $this->assertMatchesRegularExpression('/\/BaseFont\s+\/[A-Z0-9+]+FreeSans\b/', $rendered['bytes']);
            $this->assertMatchesRegularExpression('/\/BaseFont\s+\/[A-Z0-9+]+DejaVuSans/', $rendered['bytes']);
            $this->assertDoesNotMatchRegularExpression('/\/BaseFont\s+\/[A-Z0-9+]*Helvetica/i', $rendered['bytes']);
        }
    }

    public function test_prescription_pdf_renders_complete_clinical_data_and_cleans_dangling_complaint_template(): void
    {
        $admin = User::factory()->create(['is_active' => true]);
        $admin->assignRole('Super Admin');

        $settings = ClinicSetting::create([
            'clinic_name_en' => 'JB Homeo Hall',
            'clinic_name_bn' => 'জে বি হোমিও হল',
            'doctor_name' => 'Dr. Fazlul Karim',
            'doctor_credentials' => 'D.H.M.S (B.H.B)',
            'phone' => '01754-064487',
            'address' => 'Sutrapur, Bogura',
            'practice_type' => 'integrative_dual',
        ]);

        $patient = Patient::factory()->create([
            'name' => 'Test Patient',
            'gender' => 'male',
            'blood_group' => 'B+',
            'phone' => '01718784114',
        ]);

        $doctor = Doctor::create([
            'name' => 'Dr. Fazlul Karim',
            'name_bn' => 'ডাঃ মোঃ ফজলুল করিম',
            'credentials' => 'D.H.M.S (B.H.B), Dhaka',
            'credentials_bn' => 'ডি.এইচ.এম.এস (বি.এইচ.বি) ঢাকা',
            'specialty' => 'Chronic disease care',
            'specialty_bn' => 'দীর্ঘস্থায়ী রোগের চিকিৎসা',
            'govt_reg_no' => '23941',
            'is_active' => true,
        ]);

        $visit = Visit::factory()->finalized()->create([
            'patient_id' => $patient->id,
            'doctor_id' => $doctor->id,
            'visit_date' => '2026-12-29',
            'chief_complaint' => "[Known Allergies / এলার্জি]: Cold\n\n[Chief Complaints / বর্তমান প্রধান লক্ষণ]:",
            'final_diagnosis' => 'Allergic Rhinitis',
            'provisional_diagnosis' => 'Sinus Congestion',
            'diagnosis_notes' => 'Psora-Sycosis; seasonal trigger with morning sneezing.',
            'physical_generals' => [
                'thermal_state' => 'chilly',
                'food_cravings' => ['Warm drinks', 'Sweets'],
                'food_aversions' => ['Sour foods'],
            ],
            'finalized_at' => now(),
            'finalized_by' => $admin->id,
            'patient_snapshot' => [
                'patient_id' => $patient->id,
                'patient_identifier' => 'A-2026-000001',
                'name' => $patient->name,
                'gender' => 'male',
                'blood_group' => 'B+',
                'phone' => '01718784114',
            ],
            'prescription_authorizer_snapshot' => [
                'doctor_id' => $doctor->id,
                'doctor_name' => $doctor->name,
                'doctor_name_bn' => $doctor->name_bn,
                'credentials' => $doctor->credentials,
                'credentials_bn' => $doctor->credentials_bn,
                'specialty' => $doctor->specialty,
                'specialty_bn' => $doctor->specialty_bn,
                'registration_number' => $doctor->govt_reg_no,
                'authorized_by_user_id' => $admin->id,
                'authorized_by_name' => $admin->name,
                'authorized_at' => now()->toISOString(),
            ],
        ]);

        $medicine = Medicine::create(['name' => 'Agnus Castus', 'potency' => '30C', 'form' => 'drops']);
        $pharma = Pharmaceutical::create([
            'brand_name' => 'Napa',
            'generic_name' => 'Paracetamol',
            'strength' => '500mg',
            'dosage_form' => 'Tablet',
            'is_active' => true,
        ]);

        PrescriptionItem::create([
            'visit_id' => $visit->id,
            'item_type' => 'remedy',
            'medicine_id' => $medicine->id,
            'timing' => ['morning', 'night'],
            'before_after' => 'before',
            'dose_qty' => 5,
            'dose_unit' => 'drops',
            'dilution_note' => 'with half a cup of water',
            'duration_mode' => 'continue',
            'duration_label' => 'Continue',
            'prescription_version' => 1,
            'prescription_snapshot' => [
                'item_type' => 'remedy',
                'medicine_id' => $medicine->id,
                'medicine_name' => $medicine->name,
                'potency' => '30C',
                'formulation' => 'drops',
                'authorizer' => ['authorized_by_user_id' => $admin->id, 'authorized_at' => now()->toISOString()],
                'provenance' => ['kind' => 'prescriber_authorized_capture', 'status' => 'captured_at_authorization'],
                'directions' => [
                    'timing' => ['morning', 'night'],
                    'before_after' => 'before',
                    'dose_qty' => 5,
                    'dose_unit' => 'drops',
                    'dilution_note' => 'with half a cup of water',
                    'duration_mode' => 'continue',
                    'duration_label' => 'Continue',
                    'duration_label_bn' => 'চলবে',
                ],
            ],
        ]);

        PrescriptionItem::create([
            'visit_id' => $visit->id,
            'item_type' => 'pharmaceutical',
            'pharmaceutical_id' => $pharma->id,
            'brand_name' => 'Napa',
            'generic_name' => 'Paracetamol',
            'strength' => '500mg',
            'dosage_form' => 'Tablet',
            'timing' => ['morning', 'night'],
            'before_after' => 'after',
            'dose_qty' => 1,
            'dose_unit' => 'tablets',
            'dilution_note' => 'SOS for fever',
            'duration_days' => 5,
            'duration_mode' => 'days',
            'prescription_version' => 1,
            'prescription_snapshot' => [
                'item_type' => 'pharmaceutical',
                'pharmaceutical_id' => $pharma->id,
                'brand_name' => 'Napa',
                'generic_name' => 'Paracetamol',
                'strength' => '500mg',
                'dosage_form' => 'Tablet',
                'authorizer' => ['authorized_by_user_id' => $admin->id, 'authorized_at' => now()->toISOString()],
                'provenance' => ['kind' => 'prescriber_authorized_capture', 'status' => 'captured_at_authorization'],
                'directions' => [
                    'timing' => ['morning', 'night'],
                    'before_after' => 'after',
                    'dose_qty' => 1,
                    'dose_unit' => 'tablets',
                    'dilution_note' => 'SOS for fever',
                    'duration_days' => 5,
                    'duration_mode' => 'days',
                ],
            ],
        ]);

        $visit->load(['patient', 'doctor', 'prescriptionItems.medicine', 'prescriptionItems.pharmaceutical']);
        $config = ClinicSetting::defaultPrescriptionConfig();

        $html = view('pdf.prescription', [
            'visit' => $visit,
            'vital' => null,
            'settings' => $settings,
            'practiceType' => 'integrative_dual',
            'prescriptionConfig' => $config,
            'isPrePrinted' => false,
            'logoBase64' => null,
            'signatureBase64' => null,
            'sealBase64' => null,
        ])->render();

        $this->assertStringContainsString('[Known Allergies / এলার্জি]: Cold', $html);
        $this->assertStringNotContainsString('[Chief Complaints / বর্তমান প্রধান লক্ষণ]:', $html);
        $this->assertStringContainsString('Blood:</strong> B+', $html);
        $this->assertStringContainsString('Chronic disease care', $html);
        $this->assertStringContainsString('দীর্ঘস্থায়ী রোগের চিকিৎসা', $html);
        $this->assertStringContainsString('জে বি হোমিও হল', $html);
        $this->assertStringContainsString('Psora-Sycosis; seasonal trigger with morning sneezing.', $html);
        $this->assertStringContainsString('Warm drinks, Sweets', $html);
        $this->assertStringContainsString('Sour foods', $html);
        $this->assertStringContainsString('1 ট্যাবলেট', $html);
        $this->assertStringContainsString('SOS for fever', $html);
        $this->assertStringNotContainsString('((', $html);

        $rendered = app(PdfRendererService::class)->renderHtml($html);
        $this->assertGreaterThanOrEqual(1, $rendered['pages']);
        $this->assertStringStartsWith('%PDF-', $rendered['bytes']);
    }
}
