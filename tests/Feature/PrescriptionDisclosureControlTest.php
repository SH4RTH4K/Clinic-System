<?php

namespace Tests\Feature;

use App\Models\ClinicSetting;
use App\Models\Doctor;
use App\Models\Medicine;
use App\Models\MedicineBatch;
use App\Models\Patient;
use App\Models\PatientVital;
use App\Models\Pharmaceutical;
use App\Models\User;
use App\Models\Visit;
use App\Models\VisitDraft;
use App\Services\BillingService;
use App\Services\InventoryService;
use App\Services\Pdf\PdfRendererService;
use App\Services\PrescriptionDisclosureService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PrescriptionDisclosureControlTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $modules = ['patients', 'visits', 'clinical_records', 'medicines', 'symptoms', 'settings', 'prescription_options', 'billing', 'reports', 'users', 'roles'];
        $actions = ['view', 'create', 'update', 'delete', 'finalize', 'amend', 'export'];

        foreach ($modules as $module) {
            foreach ($actions as $action) {
                Permission::firstOrCreate(['name' => "{$module}.{$action}", 'guard_name' => 'web']);
            }
        }

        $superAdmin = Role::firstOrCreate(['name' => 'Super Admin', 'guard_name' => 'web']);
        $doctorRole = Role::firstOrCreate(['name' => 'Doctor', 'guard_name' => 'web']);
        $receptionistRole = Role::firstOrCreate(['name' => 'Receptionist', 'guard_name' => 'web']);

        $superAdmin->givePermissionTo(Permission::all());
        $doctorRole->givePermissionTo([
            'patients.view', 'patients.create', 'patients.update',
            'visits.view', 'visits.create', 'visits.update', 'visits.finalize', 'visits.amend', 'visits.export',
            'clinical_records.view',
            'prescription_options.view',
        ]);
        $receptionistRole->givePermissionTo([
            'patients.view', 'patients.create',
            'visits.view',
            'billing.view', 'billing.create',
        ]);
    }

    private function createUserWithRole(string $roleName): User
    {
        $slug = strtolower(str_replace(' ', '.', $roleName)).uniqid();
        $user = User::create([
            'name' => "{$roleName} User",
            'username' => $slug,
            'email' => $slug.'@clinic.test',
            'password' => Hash::make('password123'),
            'is_active' => true,
        ]);
        $user->assignRole($roleName);

        return $user;
    }

    private function createDoctorForUser(User $user): Doctor
    {
        return Doctor::create([
            'user_id' => $user->id,
            'name' => 'Dr. Fazlul Karim',
            'credentials' => 'D.H.M.S (B.H.B), Dhaka',
            'govt_reg_no' => '23941',
            'is_active' => true,
        ]);
    }

    private function seedDualClinicSettings(array $rxOverrides = []): ClinicSetting
    {
        $config = array_merge(ClinicSetting::defaultPrescriptionConfig(), $rxOverrides);

        return ClinicSetting::create([
            'clinic_name_en' => 'JB Homeo & Medical Hall',
            'clinic_name_bn' => 'জে বি হোমিও হল',
            'phone' => '01754-064487',
            'address' => 'Sutrapur, Bogura',
            'patient_no_series' => 'A',
            'patient_no_next' => 1,
            'doctor_name' => 'Dr. Fazlul Karim',
            'doctor_credentials' => 'D.H.M.S (B.H.B), Dhaka',
            'practice_type' => 'integrative_dual',
            'prescription_config' => $config,
        ]);
    }

    public function test_clinic_disclosure_policy_updates_and_exports_imports_round_trip(): void
    {
        $admin = $this->createUserWithRole('Super Admin');
        $this->seedDualClinicSettings();

        $this->actingAs($admin)
            ->putJson(route('admin.prescription_options.update'), [
                'timing_options' => [
                    ['key' => 'morning', 'label_en' => 'Morning', 'label_bn' => 'সকাল'],
                ],
                'dose_units' => [
                    ['key' => 'drops', 'label_en' => 'Drops', 'label_bn' => 'ফোটা'],
                ],
                'meal_relations' => [
                    ['key' => 'before', 'label_en' => 'Before', 'label_bn' => 'খাবার আগে'],
                ],
                'dilution_instructions' => ['with half a cup of water'],
                'duration_presets' => [7, 14],
                'default_duration_days' => 7,
                'default_duration_mode' => 'days',
                'allow_continue_duration' => true,
                'continue_label_en' => 'Continue',
                'continue_label_bn' => 'চলবে',
                'default_dose_qty' => 5,
                'default_dose_unit' => 'drops',
                'homeo_print_mode' => 'per_item_secret',
                'secret_display_style' => 'coded_prefix',
                'secret_formula_label_en' => 'Chamber Compound',
                'secret_formula_label_bn' => 'চেম্বার কোড',
                'hide_secret_formula_potency' => false,
            ])
            ->assertOk()
            ->assertJsonPath('prescription_config.homeo_print_mode', 'per_item_secret')
            ->assertJsonPath('prescription_config.secret_display_style', 'coded_prefix')
            ->assertJsonPath('prescription_config.secret_formula_label_en', 'Chamber Compound')
            ->assertJsonPath('prescription_config.secret_formula_label_bn', 'চেম্বার কোড')
            ->assertJsonPath('prescription_config.hide_secret_formula_potency', false);

        // Invalid homeo_print_mode must fail validation
        $this->actingAs($admin)
            ->putJson(route('admin.prescription_options.update'), [
                'timing_options' => [['key' => 'morning', 'label_en' => 'Morning', 'label_bn' => 'সকাল']],
                'dose_units' => [['key' => 'drops', 'label_en' => 'Drops', 'label_bn' => 'ফোটা']],
                'meal_relations' => [['key' => 'before', 'label_en' => 'Before', 'label_bn' => 'খাবার আগে']],
                'default_dose_qty' => 5,
                'default_dose_unit' => 'drops',
                'homeo_print_mode' => 'hide_allopathy_too',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['homeo_print_mode']);

        // CSV Export contains baseline_default disclosure policy rows
        $csvExport = $this->actingAs($admin)
            ->get(route('admin.prescription_options.export', ['format' => 'csv']))
            ->assertOk()
            ->streamedContent();

        $this->assertStringContainsString('homeo_print_mode,per_item_secret', $csvExport);
        $this->assertStringContainsString('secret_display_style,coded_prefix', $csvExport);
        $this->assertStringContainsString('secret_formula_label,"Chamber Compound","চেম্বার কোড"', $csvExport);
        $this->assertStringContainsString('hide_secret_formula_potency,0', $csvExport);

        // CSV Import updates disclosure policy cleanly
        $csvImport = UploadedFile::fake()->createWithContent(
            'disclosure-policy.csv',
            "SL,Category,Key,Label En,Label Bn\n".
            "1,baseline_default,homeo_print_mode,always_hide_homeo,\n".
            "2,baseline_default,secret_display_style,smart_form,\n".
            "3,baseline_default,secret_formula_label,Homoeo Rx,হোমিও ঔষধ\n".
            "4,baseline_default,hide_secret_formula_potency,1,\n"
        );

        $this->actingAs($admin)
            ->post(route('admin.prescription_options.import'), [
                'file' => $csvImport,
                'duplicate_strategy' => 'update',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $reimported = ClinicSetting::firstOrFail()->getPrescriptionConfig();
        $this->assertSame('always_hide_homeo', $reimported['homeo_print_mode']);
        $this->assertSame('smart_form', $reimported['secret_display_style']);
        $this->assertSame('Homoeo Rx', $reimported['secret_formula_label_en']);
        $this->assertSame('হোমিও ঔষধ', $reimported['secret_formula_label_bn']);
        $this->assertTrue($reimported['hide_secret_formula_potency']);
    }

    public function test_secret_formula_masks_homeo_and_always_discloses_allopathy_across_pdf_digital_rx_billing_and_ehr(): void
    {
        $doctorUser = $this->createUserWithRole('Doctor');
        $doctor = $this->createDoctorForUser($doctorUser);
        $this->seedDualClinicSettings([
            'homeo_print_mode' => 'per_item_mention',
            'secret_display_style' => 'smart_form',
            'secret_formula_label_en' => 'Homoeo Rx',
            'secret_formula_label_bn' => '',
            'hide_secret_formula_potency' => true,
        ]);

        $patient = Patient::create([
            'patient_no' => 1,
            'patient_series' => 'A',
            'name' => 'Secret Formula Patient',
            'gender' => 'male',
            'age_years' => 38,
            'phone' => '01718000001',
        ]);

        $remedySecret = Medicine::create([
            'name' => 'Agnus Castus',
            'potency' => '30C',
            'form' => 'drops',
            'common_name' => 'Vitex agnus-castus',
            'default_instruction' => '১০ ঝাঁকি দিয়ে সেব্য',
        ]);
        $remedyOpen = Medicine::create([
            'name' => 'Nux Vomica',
            'potency' => '200C',
            'form' => 'drops',
        ]);
        $remedyAutoMasked = Medicine::create([
            'name' => 'Damiana',
            'potency' => 'Q',
            'form' => 'drops',
        ]);
        $pharma = Pharmaceutical::create([
            'brand_name' => 'Napa Extra',
            'generic_name' => 'Paracetamol + Caffeine',
            'strength' => '500mg+65mg',
            'dosage_form' => 'Tab.',
        ]);

        MedicineBatch::factory()->forRemedy($remedySecret)->create([
            'selling_price' => 250.00,
            'current_quantity' => 15,
            'is_active' => true,
        ]);

        // Draft autosave accepts disclosure flags and labels
        $this->actingAs($doctorUser)
            ->putJson(route('admin.visits.draft.update'), [
                'owner_token' => VisitDraft::ownerTokenFor($doctorUser),
                'payload' => [
                    'patient_id' => $patient->id,
                    'doctor_id' => $doctor->id,
                    'chief_complaint' => 'Vitality weakness',
                    'prescription_items' => [
                        [
                            'item_type' => 'remedy',
                            'medicine_id' => $remedySecret->id,
                            'timing' => ['morning', 'night'],
                            'before_after' => 'before',
                            'dose_qty' => 5,
                            'dose_unit' => 'drops',
                            'duration_days' => null,
                            'duration_mode' => 'continue',
                            'is_secret_formula' => true,
                            'formula_label' => 'Bottle #1',
                        ],
                    ],
                ],
            ])
            ->assertOk();

        // Finalize mixed Rx via admin.visits.finalize as Doctor (doctor_id derived from user's profile; pharma secret flag MUST coerce to false!)
        $this->actingAs($doctorUser)
            ->post(route('admin.visits.finalize'), [
                'patient_id' => $patient->id,
                'visit_date' => now()->toDateString(),
                'chief_complaint' => 'Chronic weakness & mild fever',
                'status' => 'finalized',
                'prescription_items' => [
                    [
                        'item_type' => 'remedy',
                        'medicine_id' => $remedySecret->id,
                        'timing' => ['morning', 'night'],
                        'before_after' => 'before',
                        'dose_qty' => 5,
                        'dose_unit' => 'drops',
                        'dilution_note' => 'with half a cup of water',
                        'duration_days' => null,
                        'duration_mode' => 'continue',
                        'duration_label' => 'Continue',
                        'is_secret_formula' => true,
                        'formula_label' => 'Bottle #1',
                    ],
                    [
                        'item_type' => 'remedy',
                        'medicine_id' => $remedyOpen->id,
                        'timing' => ['night'],
                        'before_after' => 'after',
                        'dose_qty' => 5,
                        'dose_unit' => 'drops',
                        'duration_days' => 7,
                        'duration_mode' => 'days',
                        'is_secret_formula' => false,
                    ],
                    [
                        'item_type' => 'remedy',
                        'medicine_id' => $remedyAutoMasked->id,
                        'timing' => ['morning'],
                        'before_after' => 'after',
                        'dose_qty' => 10,
                        'dose_unit' => 'drops',
                        'duration_days' => 14,
                        'duration_mode' => 'days',
                        'is_secret_formula' => true,
                        'formula_label' => null,
                    ],
                    [
                        'item_type' => 'pharmaceutical',
                        'pharmaceutical_id' => $pharma->id,
                        'brand_name' => $pharma->brand_name,
                        'generic_name' => $pharma->generic_name,
                        'strength' => $pharma->strength,
                        'dosage_form' => $pharma->dosage_form,
                        'timing' => ['morning', 'night'],
                        'before_after' => 'after',
                        'dose_qty' => 1,
                        'dose_unit' => 'tablets',
                        'duration_days' => 5,
                        'duration_mode' => 'days',
                        'is_secret_formula' => true, // malicious / accidental toggle MUST be ignored
                        'formula_label' => 'Attempted Hidden Pharma',
                    ],
                ],
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $visit = Visit::latest('id')->firstOrFail();
        $visit->ensureShareToken();
        $items = $visit->prescriptionItems()->orderBy('sort_order')->get();
        $this->assertCount(4, $items);

        $this->assertTrue((bool) $items[0]->is_secret_formula);
        $this->assertSame('Bottle #1', $items[0]->formula_label);
        $this->assertFalse((bool) $items[1]->is_secret_formula);
        $this->assertTrue((bool) $items[2]->is_secret_formula);
        $this->assertNull($items[2]->formula_label);
        $this->assertFalse((bool) $items[3]->is_secret_formula);
        $this->assertNull($items[3]->formula_label);

        // Authenticated clinician EHR View ALWAYS sees real remedy names alongside print badge
        $this->actingAs($doctorUser)
            ->get(route('admin.visits.show', $visit->id))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('visit.prescription_items.0.medicine.name', 'Agnus Castus')
                ->where('visit.prescription_items.0.is_secret_formula', true)
                ->where('visit.prescription_items.0.formula_label', 'Bottle #1')
                ->where("rxDisplayMap.{$items[0]->id}.is_masked", true)
                ->where("rxDisplayMap.{$items[0]->id}.display_name", 'Bottle #1')
            );

        // Staff PDF endpoints stream valid PDF in auto, hide, show & pre_printed modes
        $pdfDefault = $this->actingAs($doctorUser)->get(route('admin.visits.pdf', $visit->id));
        $pdfDefault->assertOk();
        $this->assertStringStartsWith('%PDF-', $pdfDefault->getContent());

        $pdfHidden = $this->actingAs($doctorUser)->get(route('admin.visits.pdf', [$visit->id, 'pre_printed' => 1, 'homeo_visibility' => 'hide']));
        $pdfHidden->assertOk();
        $this->assertStringStartsWith('%PDF-', $pdfHidden->getContent());

        $pdfShown = $this->actingAs($doctorUser)->get(route('admin.visits.pdf', [$visit->id, 'homeo_visibility' => 'show']));
        $pdfShown->assertOk();
        $this->assertStringStartsWith('%PDF-', $pdfShown->getContent());

        // Verify Blade HTML rendering rules across all 3 overrides
        $service = app(PrescriptionDisclosureService::class);
        $rxConfig = ClinicSetting::firstOrFail()->getPrescriptionConfig();
        $visit->load(['patient', 'doctor', 'symptoms', 'adviceItems', 'foodRestrictions', 'labInvestigations', 'vital', 'prescriptionItems.medicine', 'prescriptionItems.pharmaceutical']);

        $htmlAuto = view('pdf.prescription', [
            'visit' => $visit,
            'vital' => $visit->vital,
            'settings' => ClinicSetting::first(),
            'practiceType' => 'integrative_dual',
            'prescriptionConfig' => $rxConfig,
            'isPrePrinted' => false,
            'rxDisplayMap' => $service->buildItemDisplayMap($visit->prescriptionItems, $rxConfig, 'auto', true),
            'homeoVisibility' => 'auto',
            'logoBase64' => null,
            'signatureBase64' => null,
            'sealBase64' => null,
        ])->render();

        $this->assertStringContainsString('Bottle #1', $htmlAuto);
        $this->assertStringNotContainsString('Mixed Homeopathic Formula', $htmlAuto);
        $this->assertStringNotContainsString('চেম্বার মিশ্র ফর্মুলা', $htmlAuto);
        $this->assertStringNotContainsString('Agnus Castus', $htmlAuto);
        $this->assertStringNotContainsString('(30C)', $htmlAuto);
        $this->assertStringContainsString('Nux Vomica', $htmlAuto);
        $this->assertStringContainsString('(200C)', $htmlAuto);
        $this->assertStringContainsString('Homoeo Drops #2', $htmlAuto);
        $this->assertStringNotContainsString('Damiana', $htmlAuto);
        $this->assertStringContainsString('Napa Extra', $htmlAuto);
        $this->assertStringContainsString('Paracetamol + Caffeine', $htmlAuto);

        $htmlHideAll = view('pdf.prescription', [
            'visit' => $visit,
            'vital' => $visit->vital,
            'settings' => ClinicSetting::first(),
            'practiceType' => 'integrative_dual',
            'prescriptionConfig' => $rxConfig,
            'isPrePrinted' => false,
            'rxDisplayMap' => $service->buildItemDisplayMap($visit->prescriptionItems, $rxConfig, 'hide', true),
            'homeoVisibility' => 'hide',
            'logoBase64' => null,
            'signatureBase64' => null,
            'sealBase64' => null,
        ])->render();

        $this->assertStringNotContainsString('Nux Vomica', $htmlHideAll);
        $this->assertStringContainsString('Homoeo Drops #2', $htmlHideAll);
        $this->assertStringContainsString('Homoeo Drops #3', $htmlHideAll);
        $this->assertStringContainsString('Napa Extra', $htmlHideAll); // Allopathy STILL disclosed

        $htmlShowAll = view('pdf.prescription', [
            'visit' => $visit,
            'vital' => $visit->vital,
            'settings' => ClinicSetting::first(),
            'practiceType' => 'integrative_dual',
            'prescriptionConfig' => $rxConfig,
            'isPrePrinted' => false,
            'rxDisplayMap' => $service->buildItemDisplayMap($visit->prescriptionItems, $rxConfig, 'show', true),
            'homeoVisibility' => 'show',
            'logoBase64' => null,
            'signatureBase64' => null,
            'sealBase64' => null,
        ])->render();

        $this->assertStringContainsString('Agnus Castus', $htmlShowAll);
        $this->assertStringContainsString('(30C)', $htmlShowAll);
        $this->assertStringContainsString('Damiana', $htmlShowAll);
        $this->assertStringContainsString('Napa Extra', $htmlShowAll);

        // Public Digital Rx (/rx/{token}) & PDF MUST strip secret remedy data even if ?homeo_visibility=show is attempted!
        $digitalRxResponse = $this->get(route('rx.show', ['token' => $visit->share_token, 'homeo_visibility' => 'show']));
        $digitalRxResponse->assertOk();
        $digitalRxHtml = $digitalRxResponse->getContent();
        $this->assertStringNotContainsString('Agnus Castus', $digitalRxHtml);
        $this->assertStringNotContainsString('Vitex agnus-castus', $digitalRxHtml);
        $this->assertStringNotContainsString('Damiana', $digitalRxHtml);
        $this->assertStringContainsString('Bottle #1', $digitalRxHtml);
        $this->assertStringContainsString('Nux Vomica', $digitalRxHtml);
        $this->assertStringContainsString('Napa Extra', $digitalRxHtml);

        $digitalRxResponse->assertInertia(fn (AssertableInertia $page) => $page
            ->where('visit.prescription_items.0.medicine_id', null)
            ->where('visit.prescription_items.0.medicine', null)
            ->where('visit.prescription_items.0.prescription_snapshot.medicine_name', 'Bottle #1')
            ->where('visit.prescription_items.0.prescription_snapshot.potency', null)
        );

        $publicPdf = $this->get(route('rx.pdf', ['token' => $visit->share_token, 'homeo_visibility' => 'show']));
        $publicPdf->assertOk();
        $this->assertStringStartsWith('%PDF-', $publicPdf->getContent());

        // POS Billing masks secret item_name cleanly without saying "Formula" while keeping real medicine_batch_id for pricing & inventory
        $billingData = app(BillingService::class)->buildItemsFromVisit($visit);
        $medRows = collect($billingData['items'])->where('item_type', 'medicine')->values();
        $this->assertSame('Homeopathic Medicine (Bottle #1)', $medRows[0]['item_name']);
        $this->assertStringNotContainsString('Agnus Castus', $medRows[0]['item_name']);
        $this->assertStringNotContainsString('Mixed Homeopathic Formula', $medRows[0]['item_name']);
        $this->assertNotNull($medRows[0]['medicine_batch_id']);
        $this->assertSame(250.00, (float) $medRows[0]['unit_price']);
        $this->assertSame('Napa Extra 500mg+65mg', $medRows[3]['item_name']);

        // Inventory batch deduction still works accurately by real medicine_id
        app(InventoryService::class)->deductForPrescription($visit, $doctorUser);
        $this->assertSame(14.0, (float) MedicineBatch::firstOrFail()->current_quantity);

        // Amendment on finalized visit toggling item[1] (Nux Vomica) to secret updates snapshot & increments version
        $this->actingAs($doctorUser)
            ->put(route('admin.visits.update', $visit->id), [
                'patient_id' => $patient->id,
                'visit_date' => now()->toDateString(),
                'chief_complaint' => $visit->chief_complaint,
                'status' => 'finalized',
                'amendment_reason' => 'Patient opted for chamber dispensed mixed bottle',
                'prescription_items' => [
                    [
                        'item_type' => 'remedy',
                        'medicine_id' => $remedySecret->id,
                        'timing' => ['morning', 'night'],
                        'before_after' => 'before',
                        'dose_qty' => 5,
                        'dose_unit' => 'drops',
                        'dilution_note' => 'with half a cup of water',
                        'duration_days' => null,
                        'duration_mode' => 'continue',
                        'duration_label' => 'Continue',
                        'is_secret_formula' => true,
                        'formula_label' => 'Bottle #1',
                    ],
                    [
                        'item_type' => 'remedy',
                        'medicine_id' => $remedyOpen->id,
                        'timing' => ['night'],
                        'before_after' => 'after',
                        'dose_qty' => 5,
                        'dose_unit' => 'drops',
                        'duration_days' => 7,
                        'duration_mode' => 'days',
                        'is_secret_formula' => true,
                        'formula_label' => 'Drop Mix #2',
                    ],
                ],
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $amendedItems = $visit->fresh()->prescriptionItems()->orderBy('sort_order')->get();
        $this->assertSame(2, (int) $amendedItems[0]->prescription_version);
        $this->assertTrue((bool) $amendedItems[1]->is_secret_formula);
        $this->assertSame('Drop Mix #2', $amendedItems[1]->formula_label);

        // Compile real A4 mPDF binary cleanly
        $compiledPdf = app(PdfRendererService::class)->renderView('pdf.prescription', [
            'visit' => $visit->fresh(['patient', 'doctor', 'symptoms', 'adviceItems', 'foodRestrictions', 'labInvestigations', 'vital', 'prescriptionItems.medicine', 'prescriptionItems.pharmaceutical']),
            'vital' => $visit->vital,
            'settings' => ClinicSetting::first(),
            'practiceType' => 'integrative_dual',
            'prescriptionConfig' => $rxConfig,
            'isPrePrinted' => false,
            'rxDisplayMap' => $service->buildItemDisplayMap($amendedItems, $rxConfig, 'auto', true),
            'homeoVisibility' => 'auto',
            'logoBase64' => null,
            'signatureBase64' => null,
            'sealBase64' => null,
        ], ['format' => 'A4', 'margin_left' => 11, 'margin_right' => 11, 'margin_top' => 9, 'margin_bottom' => 10]);

        $this->assertStringStartsWith('%PDF-', $compiledPdf['bytes']);
        $this->assertSame(1, $compiledPdf['pages']);
    }

    public function test_always_hide_homeo_policy_and_visible_potency_option_behave_consistently(): void
    {
        $admin = $this->createUserWithRole('Super Admin');
        $doctor = $this->createDoctorForUser($admin);
        $this->seedDualClinicSettings([
            'homeo_print_mode' => 'always_hide_homeo',
            'secret_display_style' => 'coded_prefix',
            'secret_formula_label_en' => 'Chamber Rx',
            'secret_formula_label_bn' => '',
            'hide_secret_formula_potency' => false,
        ]);

        $patient = Patient::create([
            'patient_no' => 2,
            'patient_series' => 'A',
            'name' => 'Clinic Policy Patient',
            'gender' => 'female',
            'age_years' => 29,
        ]);
        $medicine = Medicine::create([
            'name' => 'Pulsatilla',
            'potency' => '200C',
            'form' => 'drops',
        ]);
        $pharma = Pharmaceutical::create([
            'brand_name' => 'Sergel',
            'generic_name' => 'Esomeprazole',
            'strength' => '20mg',
            'dosage_form' => 'Cap.',
        ]);

        $this->actingAs($admin)->post(route('admin.visits.finalize'), [
            'patient_id' => $patient->id,
            'doctor_id' => $doctor->id,
            'visit_date' => now()->toDateString(),
            'chief_complaint' => 'Gastric discomfort',
            'status' => 'finalized',
            'prescription_items' => [
                [
                    'item_type' => 'remedy',
                    'medicine_id' => $medicine->id,
                    'timing' => ['morning'],
                    'before_after' => 'before',
                    'dose_qty' => 5,
                    'dose_unit' => 'drops',
                    'duration_days' => 7,
                    'duration_mode' => 'days',
                    'is_secret_formula' => false,
                ],
                [
                    'item_type' => 'pharmaceutical',
                    'pharmaceutical_id' => $pharma->id,
                    'brand_name' => $pharma->brand_name,
                    'generic_name' => $pharma->generic_name,
                    'strength' => $pharma->strength,
                    'dosage_form' => $pharma->dosage_form,
                    'timing' => ['morning'],
                    'before_after' => 'before',
                    'dose_qty' => 1,
                    'dose_unit' => 'capsules',
                    'duration_days' => 14,
                    'duration_mode' => 'days',
                ],
            ],
        ])->assertRedirect()->assertSessionHasNoErrors();

        $visit = Visit::latest('id')->firstOrFail();
        $visit->ensureShareToken();

        $publicHtml = $this->get(route('rx.show', $visit->share_token))
            ->assertOk()
            ->getContent();

        // Even though item had is_secret_formula=false, clinic mode always_hide_homeo scrubs Pulsatilla
        // while keeping visible potency (200C because hide_secret_formula_potency=false) & Allopathy drug
        $this->assertStringNotContainsString('Pulsatilla', $publicHtml);
        $this->assertStringContainsString('Chamber Rx #1', $publicHtml);
        $this->assertStringContainsString('200C', $publicHtml);
        $this->assertStringContainsString('Sergel', $publicHtml);
        $this->assertStringContainsString('Esomeprazole', $publicHtml);
    }

    public function test_dosage_only_representation_omits_pseudo_title_and_keeps_dosing_and_allopathy_clear(): void
    {
        $admin = $this->createUserWithRole('Super Admin');
        $doctor = $this->createDoctorForUser($admin);
        $this->seedDualClinicSettings([
            'homeo_print_mode' => 'per_item_secret',
            'secret_display_style' => 'dosage_only',
            'hide_secret_formula_potency' => true,
        ]);

        $patient = Patient::create([
            'patient_no' => 3,
            'patient_series' => 'A',
            'name' => 'Dosage Only Patient',
            'gender' => 'male',
            'age_years' => 45,
        ]);
        $medicine = Medicine::create([
            'name' => 'Sulphur',
            'potency' => '30C',
            'form' => 'pills',
        ]);

        $this->actingAs($admin)->post(route('admin.visits.finalize'), [
            'patient_id' => $patient->id,
            'doctor_id' => $doctor->id,
            'visit_date' => now()->toDateString(),
            'chief_complaint' => 'Skin complaint',
            'status' => 'finalized',
            'prescription_items' => [
                [
                    'item_type' => 'remedy',
                    'medicine_id' => $medicine->id,
                    'timing' => ['morning'],
                    'before_after' => 'before',
                    'dose_qty' => 4,
                    'dose_unit' => 'pills',
                    'duration_days' => 10,
                    'duration_mode' => 'days',
                    'is_secret_formula' => true,
                    'formula_label' => null,
                ],
            ],
        ])->assertRedirect()->assertSessionHasNoErrors();

        $visit = Visit::latest('id')->firstOrFail();
        $visit->ensureShareToken();

        $service = app(PrescriptionDisclosureService::class);
        $rxConfig = ClinicSetting::firstOrFail()->getPrescriptionConfig();
        $visit->load(['patient', 'doctor', 'symptoms', 'adviceItems', 'foodRestrictions', 'labInvestigations', 'vital', 'prescriptionItems.medicine', 'prescriptionItems.pharmaceutical']);

        $html = view('pdf.prescription', [
            'visit' => $visit,
            'vital' => $visit->vital,
            'settings' => ClinicSetting::first(),
            'practiceType' => 'integrative_dual',
            'prescriptionConfig' => $rxConfig,
            'isPrePrinted' => false,
            'rxDisplayMap' => $service->buildItemDisplayMap($visit->prescriptionItems, $rxConfig, 'auto', true),
            'homeoVisibility' => 'auto',
            'logoBase64' => null,
            'signatureBase64' => null,
            'sealBase64' => null,
        ])->render();

        $this->assertStringNotContainsString('Sulphur', $html);
        $this->assertStringNotContainsString('Mixed Homeopathic Formula', $html);
        $this->assertStringContainsString('4 বটিকা', $html);

        $this->get(route('rx.show', $visit->share_token))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('visit.prescription_items.0.medicine_id', null)
                ->where('visit.prescription_items.0.medicine_name', '')
                ->where('visit.prescription_items.0.prescription_snapshot.title_omitted', true)
            );
    }

    public function test_visits_index_and_clinical_reports_load_cleanly_with_patient_vitals_records(): void
    {
        $admin = $this->createUserWithRole('Super Admin');
        $doctor = $this->createDoctorForUser($admin);
        $this->seedDualClinicSettings();

        $patient = Patient::create([
            'patient_no' => 10,
            'patient_series' => 'A',
            'name' => 'Vitals Query Regression Patient',
            'gender' => 'female',
            'age_years' => 31,
            'phone' => '01711112233',
        ]);

        $visit = Visit::create([
            'patient_id' => $patient->id,
            'doctor_id' => $doctor->id,
            'visit_date' => now()->toDateString(),
            'chief_complaint' => 'Routine checkup',
            'status' => 'finalized',
            'prescription_status' => 'finalized',
            'finalized_at' => now(),
            'finalized_by' => $admin->id,
        ]);

        PatientVital::create([
            'patient_id' => $patient->id,
            'visit_id' => $visit->id,
            'bp_systolic' => 120,
            'bp_diastolic' => 80,
            'pulse_rate' => 76,
            'temperature_f' => 98.4,
            'weight_kg' => 62.5,
            'height_cm' => 165.0,
            'bmi' => 23.0,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.visits.index'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Admin/Visits/Index')
                ->where('visits.data.0.vital.bp_systolic', 120)
                ->where('visits.data.0.vital.bp_diastolic', 80)
                ->where('visits.data.0.vital.pulse_rate', 76)
                ->where('visits.data.0.vital.weight_kg', 62.5)
            );

        $this->actingAs($admin)
            ->get(route('admin.reports.index', ['tab' => 'clinical']))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Admin/Reports/Index')
                ->where('visits.data.0.vital.bp_systolic', 120)
                ->where('visits.data.0.vital.bp_diastolic', 80)
                ->where('visits.data.0.vital.pulse_rate', 76)
                ->where('visits.data.0.vital.temperature_f', 98.4)
            );
    }
}
