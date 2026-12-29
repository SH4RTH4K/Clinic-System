<?php

namespace Tests\Feature;

use App\Models\ClinicSetting;
use App\Models\Doctor;
use App\Models\Medicine;
use App\Models\Patient;
use App\Models\User;
use App\Models\Visit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PrescriptionConfigTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $modules = [
            'patients', 'visits', 'clinical_records', 'medicines', 'symptoms', 'symptom_medicine_map',
            'appointments', 'reports', 'settings', 'users', 'roles', 'activity_logs',
        ];
        $actions = ['view', 'create', 'update', 'delete', 'export', 'amend'];

        foreach ($modules as $module) {
            foreach ($actions as $action) {
                Permission::firstOrCreate(['name' => "{$module}.{$action}"]);
            }
        }

        $superAdmin = Role::firstOrCreate(['name' => 'Super Admin']);
        $doctor = Role::firstOrCreate(['name' => 'Doctor']);
        $receptionist = Role::firstOrCreate(['name' => 'Receptionist']);

        $superAdmin->givePermissionTo(Permission::all());
        $doctor->givePermissionTo([
            'patients.view', 'patients.create', 'patients.update',
            'visits.view', 'visits.create', 'visits.update', 'visits.delete',
            'clinical_records.view',
            'medicines.view', 'symptoms.view',
        ]);
        $receptionist->givePermissionTo([
            'patients.view', 'visits.view',
        ]);
    }

    private function userWithRole(string $roleName): User
    {
        $user = User::factory()->create([
            'password' => Hash::make('Password1!'),
            'is_active' => true,
            'must_change_password' => false,
        ]);
        $user->assignRole($roleName);

        return $user;
    }

    public function test_super_admin_can_update_prescription_config_via_json(): void
    {
        $admin = $this->userWithRole('Super Admin');

        $newConfig = [
            'timing_options' => [
                ['key' => 'morning', 'label_en' => 'Morning', 'label_bn' => 'সকাল'],
                ['key' => 'noon', 'label_en' => 'Noon', 'label_bn' => 'দুপুর'],
                ['key' => 'bedtime', 'label_en' => 'Bedtime', 'label_bn' => 'ঘুমানোর পূর্বে'],
            ],
            'dose_units' => [
                ['key' => 'drops', 'label_en' => 'Drops', 'label_bn' => 'ফোটা'],
                ['key' => 'tablets', 'label_en' => 'Tablets', 'label_bn' => 'ট্যাবলেট'],
            ],
            'meal_relations' => [
                ['key' => 'before', 'label_en' => 'Before meal', 'label_bn' => 'আগে'],
                ['key' => 'after', 'label_en' => 'After meal', 'label_bn' => 'পরে'],
            ],
            'dilution_instructions' => [
                'with lukewarm water (কুসুম গরম পানি)',
            ],
            'duration_presets' => [5, 10, 20],
            'default_duration_days' => 10,
            'default_dose_qty' => 3.5,
            'default_dose_unit' => 'tablets',
        ];

        $response = $this->actingAs($admin)
            ->putJson(route('admin.settings.prescription_config'), $newConfig);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('prescription_config.default_dose_unit', 'tablets')
            ->assertJsonPath('prescription_config.default_duration_days', 10);

        $settings = ClinicSetting::first();
        $this->assertNotNull($settings);
        $this->assertEquals('tablets', $settings->prescription_config['default_dose_unit']);
    }

    public function test_receptionist_cannot_update_prescription_config(): void
    {
        $receptionist = $this->userWithRole('Receptionist');

        $response = $this->actingAs($receptionist)
            ->putJson(route('admin.settings.prescription_config'), [
                'timing_options' => [['key' => 'morning', 'label_en' => 'Morning']],
            ]);

        $response->assertForbidden();

        $response2 = $this->actingAs($receptionist)
            ->putJson(route('admin.prescription_options.update'), [
                'timing_options' => [['key' => 'morning', 'label_en' => 'Morning']],
            ]);

        $response2->assertForbidden();
    }

    public function test_create_permission_allows_adding_prescription_options(): void
    {
        Role::findByName('Receptionist')->givePermissionTo('prescription_options.create');
        $config = ClinicSetting::defaultPrescriptionConfig();
        $config['timing_options'][] = [
            'key' => 'evening',
            'label_en' => 'Evening',
            'label_bn' => null,
        ];

        $this->actingAs($this->userWithRole('Receptionist'))
            ->putJson(route('admin.prescription_options.update'), $config)
            ->assertOk();

        $this->assertTrue(collect(ClinicSetting::first()->getPrescriptionConfig()['timing_options'])
            ->contains('key', 'evening'));
    }

    public function test_update_permission_allows_editing_but_not_adding_prescription_options(): void
    {
        Role::findByName('Receptionist')->givePermissionTo('prescription_options.update');
        $config = ClinicSetting::defaultPrescriptionConfig();
        $config['timing_options'][0]['label_en'] = 'Morning dose';

        $this->actingAs($this->userWithRole('Receptionist'))
            ->putJson(route('admin.prescription_options.update'), $config)
            ->assertOk();

        $this->assertSame(
            'Morning dose',
            ClinicSetting::first()->getPrescriptionConfig()['timing_options'][0]['label_en'],
        );

        $config['timing_options'][] = ['key' => 'evening', 'label_en' => 'Evening', 'label_bn' => null];

        $this->actingAs($this->userWithRole('Receptionist'))
            ->putJson(route('admin.prescription_options.update'), $config)
            ->assertForbidden();
    }

    public function test_delete_permission_allows_removing_prescription_options(): void
    {
        Role::findByName('Receptionist')->givePermissionTo('prescription_options.delete');
        $config = ClinicSetting::defaultPrescriptionConfig();
        array_pop($config['timing_options']);

        $this->actingAs($this->userWithRole('Receptionist'))
            ->putJson(route('admin.prescription_options.update'), $config)
            ->assertOk();

        $this->assertCount(
            count(ClinicSetting::defaultPrescriptionConfig()['timing_options']) - 1,
            ClinicSetting::first()->getPrescriptionConfig()['timing_options'],
        );
    }

    public function test_clinic_settings_permission_cannot_bypass_prescription_option_permissions(): void
    {
        Role::findByName('Receptionist')->givePermissionTo('clinic_settings.update');
        $existingConfig = ClinicSetting::defaultPrescriptionConfig();
        ClinicSetting::create([
            'clinic_name_en' => 'Test Clinic',
            'phone' => '01700000000',
            'address' => 'Dhaka',
            'patient_no_series' => 'A',
            'patient_no_next' => 1,
            'doctor_name' => '',
            'doctor_credentials' => '',
            'prescription_config' => $existingConfig,
        ]);

        $changedConfig = $existingConfig;
        $changedConfig['timing_options'][0]['label_en'] = 'Changed without prescription permission';

        $this->actingAs($this->userWithRole('Receptionist'))
            ->put(route('admin.settings.update'), [
                'clinic_name_en' => 'Updated Clinic',
                'phone' => '01700000000',
                'address' => 'Dhaka',
                'patient_no_series' => 'A',
                'patient_no_next' => 1,
                'prescription_config' => $changedConfig,
            ])
            ->assertForbidden();

        $this->assertSame(
            'Morning',
            ClinicSetting::first()->getPrescriptionConfig()['timing_options'][0]['label_en'],
        );
    }

    public function test_super_admin_can_view_dedicated_prescription_options_page(): void
    {
        $admin = $this->userWithRole('Super Admin');

        $this->actingAs($admin)
            ->get(route('admin.prescription_options.edit'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Admin/PrescriptionOptions/Edit')
                ->has('config')
                ->has('config.timing_options')
                ->has('config.dose_units')
            );
    }

    public function test_user_without_settings_view_cannot_view_dedicated_prescription_options_page(): void
    {
        $receptionist = $this->userWithRole('Receptionist');

        $this->actingAs($receptionist)
            ->get(route('admin.prescription_options.edit'))
            ->assertForbidden();
    }

    public function test_super_admin_can_update_via_dedicated_prescription_options_route(): void
    {
        $admin = $this->userWithRole('Super Admin');

        $this->actingAs($admin)
            ->put(route('admin.prescription_options.update'), [
                'timing_options' => [
                    ['key' => 'morning', 'label_en' => 'Morning', 'label_bn' => 'সকাল'],
                    ['key' => 'bedtime', 'label_en' => 'Bedtime', 'label_bn' => 'ঘুমানোর পূর্বে'],
                ],
                'dose_units' => [
                    ['key' => 'drops', 'label_en' => 'Drops', 'label_bn' => 'ফোটা'],
                ],
                'meal_relations' => [
                    ['key' => 'before', 'label_en' => 'Before', 'label_bn' => 'আগে'],
                ],
                'dilution_instructions' => ['with lukewarm water'],
                'duration_presets' => [7, 14, 30],
                'default_duration_days' => 14,
                'default_dose_qty' => 10,
                'default_dose_unit' => 'drops',
            ])
            ->assertSessionHas('success');

        $settings = ClinicSetting::first();
        $this->assertEquals(14, $settings->prescription_config['default_duration_days']);
    }

    public function test_prescription_config_is_passed_to_visit_create_and_edit_screens(): void
    {
        $doctor = $this->userWithRole('Doctor');
        $doctorProfile = Doctor::query()->create([
            'name' => 'Configuration Test Doctor',
            'user_id' => $doctor->id,
            'is_active' => true,
            'sort_order' => 1,
        ]);
        $patient = Patient::factory()->create();
        $visit = Visit::factory()->create([
            'patient_id' => $patient->id,
            'doctor_id' => $doctorProfile->id,
            'created_by' => $doctor->id,
            'status' => 'draft',
        ]);

        $this->actingAs($doctor)
            ->get(route('admin.visits.create'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Admin/Visits/Create')
                ->has('prescriptionConfig')
                ->has('prescriptionConfig.timing_options')
                ->has('prescriptionConfig.dose_units')
            );

        $this->actingAs($doctor)
            ->get(route('admin.visits.edit', $visit->id))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Admin/Visits/Edit')
                ->has('prescriptionConfig')
                ->has('prescriptionConfig.timing_options')
                ->has('prescriptionConfig.dose_units')
            );
    }

    public function test_visit_can_be_stored_with_custom_prescription_timing_and_units(): void
    {
        $admin = $this->userWithRole('Super Admin');
        $doctor = $this->userWithRole('Doctor');

        // Configure custom options in settings
        $this->actingAs($admin)
            ->putJson(route('admin.settings.prescription_config'), [
                'timing_options' => [
                    ['key' => 'morning', 'label_en' => 'Morning', 'label_bn' => 'সকাল'],
                    ['key' => 'bedtime', 'label_en' => 'Bedtime', 'label_bn' => 'ঘুমানোর পূর্বে'],
                ],
                'dose_units' => [
                    ['key' => 'tablets', 'label_en' => 'Tablets', 'label_bn' => 'ট্যাবলেট'],
                ],
            ]);

        $patient = Patient::factory()->create();
        $medicine = Medicine::create([
            'name' => 'Thuja Occidentalis',
            'potency' => '200C',
            'form' => 'drops',
            'is_active' => true,
        ]);

        $this->actingAs($doctor)
            ->post(route('admin.visits.store'), [
                'patient_id' => $patient->id,
                'visit_date' => now()->toDateString(),
                'chief_complaint' => 'Skin warts',
                'status' => 'draft',
                'prescription_items' => [
                    [
                        'medicine_id' => $medicine->id,
                        'timing' => ['bedtime'],
                        'before_after' => 'before',
                        'dose_qty' => 2.5,
                        'dose_unit' => 'tablets',
                        'dilution_note' => 'dissolve under tongue',
                        'duration_days' => 15,
                    ],
                ],
            ])
            ->assertRedirect(route('admin.visits.index'));

        $this->assertDatabaseHas('prescription_items', [
            'medicine_id' => $medicine->id,
            'dose_unit' => 'tablets',
            'before_after' => 'before',
            'dilution_note' => 'dissolve under tongue',
            'duration_days' => 15,
        ]);
    }

    public function test_prescription_options_updates_reflect_in_existing_visit_pdf_and_preserve_custom_notes(): void
    {
        Permission::firstOrCreate(['name' => 'visits.finalize']);
        Role::findByName('Super Admin')->givePermissionTo('visits.finalize');

        $admin = $this->userWithRole('Super Admin');
        $doctor = Doctor::create([
            'name' => 'Dr. Live Sync',
            'credentials' => 'DHMS',
            'is_active' => true,
        ]);
        $patient = Patient::factory()->create();
        $medicine = Medicine::create([
            'name' => 'Nux Vomica',
            'potency' => '200C',
            'form' => 'drops',
            'is_active' => true,
        ]);

        ClinicSetting::create([
            'clinic_name_en' => 'Sync Clinic',
            'phone' => '01700000000',
            'address' => 'Bogura',
            'patient_no_series' => 'SC',
            'patient_no_next' => 1,
            'doctor_name' => $doctor->name,
            'doctor_credentials' => $doctor->credentials,
            'practice_type' => 'homeopathy',
            'prescription_config' => array_replace(ClinicSetting::defaultPrescriptionConfig(), [
                'dilution_instructions' => [
                    'with half a cup of water',
                    'directly on tongue',
                ],
                'continue_label_en' => 'Continue',
                'continue_label_bn' => 'চলবে',
            ]),
        ]);

        $this->actingAs($admin)
            ->post(route('admin.visits.finalize'), [
                'patient_id' => $patient->id,
                'doctor_id' => $doctor->id,
                'visit_date' => now()->toDateString(),
                'chief_complaint' => 'Dyspepsia',
                'redirect_to' => 'show',
                'prescription_items' => [
                    [
                        'medicine_id' => $medicine->id,
                        'timing' => ['morning', 'night'],
                        'before_after' => 'before',
                        'dose_qty' => 5,
                        'dose_unit' => 'drops',
                        'dilution_note' => 'with half a cup of water',
                        'duration_mode' => 'continue',
                        'duration_label' => 'Continue',
                    ],
                    [
                        'medicine_id' => $medicine->id,
                        'timing' => ['night'],
                        'before_after' => 'after',
                        'dose_qty' => 3,
                        'dose_unit' => 'drops',
                        'dilution_note' => 'Custom doctor instruction unchanged',
                        'duration_days' => 7,
                        'duration_mode' => 'days',
                    ],
                ],
            ])
            ->assertRedirect();

        $visit = Visit::latest('id')->firstOrFail();
        $this->assertSame('finalized', $visit->status);
        $this->assertSame('finalized', $visit->prescription_status);

        // Step 1: Update dilution instruction to include Bengali phrasing + change continue label
        $updatedConfig = ClinicSetting::firstOrFail()->getPrescriptionConfig();
        $updatedConfig['dilution_instructions'] = [
            'with half a cup of water (আধা কাপ পানির সাথে)',
            'directly on tongue (জিহ্বায় সরাসরি)',
        ];
        $updatedConfig['continue_label_en'] = 'Ongoing';
        $updatedConfig['continue_label_bn'] = 'চলমান';

        $this->actingAs($admin)
            ->putJson(route('admin.prescription_options.update'), $updatedConfig)
            ->assertOk();

        $freshSettings = ClinicSetting::firstOrFail();
        $freshConfig = $freshSettings->getPrescriptionConfig();
        $visit->load(['patient', 'doctor', 'prescriptionItems.medicine', 'prescriptionItems.pharmaceutical', 'adviceItems', 'foodRestrictions']);

        $htmlAfterBanglaEdit = view('pdf.prescription', [
            'visit' => $visit,
            'vital' => null,
            'settings' => $freshSettings,
            'practiceType' => 'homeopathy',
            'prescriptionConfig' => $freshConfig,
            'isPrePrinted' => false,
            'logoBase64' => null,
            'signatureBase64' => null,
            'sealBase64' => null,
        ])->render();

        $this->assertStringContainsString('with half a cup of water (আধা কাপ পানির সাথে)', $htmlAfterBanglaEdit);
        $this->assertStringContainsString('Custom doctor instruction unchanged', $htmlAfterBanglaEdit);
        $this->assertStringContainsString('চলমান', $htmlAfterBanglaEdit);

        // Step 2: Completely rewrite the template text in-place -> alias resolution updates stored PDF text
        $rewrittenConfig = $freshConfig;
        $rewrittenConfig['dilution_instructions'] = [
            'আধা কাপ কুসুম গরম পানিতে মিশিয়ে খাবেন',
            'directly on tongue (জিহ্বায় সরাসরি)',
        ];

        $this->actingAs($admin)
            ->putJson(route('admin.prescription_options.update'), $rewrittenConfig)
            ->assertOk();

        $latestSettings = ClinicSetting::firstOrFail();
        $latestConfig = $latestSettings->getPrescriptionConfig();

        $htmlAfterFullRewrite = view('pdf.prescription', [
            'visit' => $visit->fresh(['patient', 'doctor', 'prescriptionItems.medicine', 'prescriptionItems.pharmaceutical', 'adviceItems', 'foodRestrictions']),
            'vital' => null,
            'settings' => $latestSettings,
            'practiceType' => 'homeopathy',
            'prescriptionConfig' => $latestConfig,
            'isPrePrinted' => false,
            'logoBase64' => null,
            'signatureBase64' => null,
            'sealBase64' => null,
        ])->render();

        $this->assertStringContainsString('আধা কাপ কুসুম গরম পানিতে মিশিয়ে খাবেন', $htmlAfterFullRewrite);
        $this->assertStringContainsString('Custom doctor instruction unchanged', $htmlAfterFullRewrite);

        // Step 3: Live PDF HTTP endpoint returns fresh non-cacheable PDF bytes
        $pdfResponse = $this->actingAs($admin)->get(route('admin.visits.pdf', $visit->id));
        $pdfResponse->assertOk();
        $this->assertStringContainsString('no-store', (string) $pdfResponse->headers->get('Cache-Control'));

        // Step 4: Admin Visit Show & Public Digital Rx both receive the live updated config
        $this->actingAs($admin)
            ->get(route('admin.visits.show', $visit->id))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('prescriptionConfig.dilution_instructions.0', 'আধা কাপ কুসুম গরম পানিতে মিশিয়ে খাবেন')
                ->where('prescriptionConfig.continue_label_bn', 'চলমান')
            );

        $this->get(route('rx.show', $visit->share_token))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('prescriptionConfig.dilution_instructions.0', 'আধা কাপ কুসুম গরম পানিতে মিশিয়ে খাবেন')
                ->where('prescriptionConfig.continue_label_bn', 'চলমান')
            );
    }

    public function test_section_wise_print_font_sizes_validate_persist_and_apply_to_pdf_and_digital_rx(): void
    {
        Permission::firstOrCreate(['name' => 'clinic_settings.view']);
        Permission::firstOrCreate(['name' => 'clinic_settings.update']);
        Permission::firstOrCreate(['name' => 'visits.finalize']);
        Role::findByName('Super Admin')->givePermissionTo([
            'clinic_settings.view',
            'clinic_settings.update',
            'visits.finalize',
        ]);

        $admin = $this->userWithRole('Super Admin');
        $doctor = Doctor::create([
            'name' => 'Dr. Typography',
            'credentials' => 'BHMS',
            'is_active' => true,
        ]);
        $patient = Patient::factory()->create();
        $medicine = Medicine::create([
            'name' => 'Pulsatilla',
            'potency' => '200C',
            'form' => 'drops',
            'is_active' => true,
        ]);

        ClinicSetting::create([
            'clinic_name_en' => 'Typography Clinic',
            'phone' => '01700000000',
            'address' => 'Bogura',
            'patient_no_series' => 'TC',
            'patient_no_next' => 1,
            'doctor_name' => $doctor->name,
            'doctor_credentials' => $doctor->credentials,
            'practice_type' => 'homeopathy',
        ]);

        // Out-of-range section font sizes must be rejected by server validation
        $this->actingAs($admin)
            ->put(route('admin.settings.update'), [
                'clinic_name_en' => 'Typography Clinic',
                'phone' => '01700000000',
                'address' => 'Bogura',
                'print_font_sizes' => [
                    'prescription_pdf' => ['rx_medicine_px' => 4],
                    'invoice_a4' => ['header_title_px' => 50],
                ],
            ])
            ->assertSessionHasErrors([
                'print_font_sizes.prescription_pdf.rx_medicine_px',
                'print_font_sizes.invoice_a4.header_title_px',
            ]);

        // Save valid custom section sizes (using string inputs matching FormData submission)
        $this->actingAs($admin)
            ->post(route('admin.settings.update'), [
                '_method' => 'put',
                'clinic_name_en' => 'Typography Clinic',
                'phone' => '01700000000',
                'address' => 'Bogura',
                'print_font_sizes' => [
                    'prescription_pdf' => [
                        'header_title_px' => '21',
                        'header_meta_px' => '11',
                        'patient_vitals_px' => '11.5',
                        'section_heading_px' => '13',
                        'clinical_body_px' => '9.5',
                        'rx_medicine_px' => '15.5',
                        'rx_directions_px' => '13',
                        'guidance_footer_px' => '11',
                    ],
                    'invoice_a4' => [
                        'header_title_px' => '24',
                        'header_meta_px' => '13',
                        'party_details_px' => '13.5',
                        'items_table_px' => '14',
                        'totals_summary_px' => '15',
                        'footer_px' => '12.5',
                    ],
                    'pos_80mm' => [
                        'header_px' => '16',
                        'metadata_px' => '11.5',
                        'items_px' => '13.5',
                        'totals_px' => '14',
                        'footer_px' => '11',
                    ],
                ],
            ])
            ->assertRedirect(route('admin.settings.edit'));

        // Verify /admin/settings exposes updated printFontSizes & bounds
        $this->actingAs($admin)
            ->get(route('admin.settings.edit'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('printFontSizes.prescription_pdf.rx_medicine_px', 15.5)
                ->where('printFontSizes.invoice_a4.header_title_px', 24)
                ->where('printFontSizes.pos_80mm.items_px', 13.5)
                ->has('printFontBounds.prescription_pdf.rx_medicine_px')
            );

        // Updating timing/dilution presets via Prescription Options must preserve print_font_sizes
        $rxConfig = ClinicSetting::firstOrFail()->getPrescriptionConfig();
        $this->actingAs($admin)
            ->putJson(route('admin.prescription_options.update'), [
                'timing_options' => $rxConfig['timing_options'],
                'dose_units' => $rxConfig['dose_units'],
                'meal_relations' => $rxConfig['meal_relations'],
                'dilution_instructions' => $rxConfig['dilution_instructions'],
                'duration_presets' => $rxConfig['duration_presets'],
                'default_duration_days' => 10,
                'default_dose_qty' => 5,
                'default_dose_unit' => 'drops',
            ])
            ->assertOk();

        $preservedFonts = ClinicSetting::firstOrFail()->getPrintFontSizes();
        $this->assertEquals(15.5, $preservedFonts['prescription_pdf']['rx_medicine_px']);
        $this->assertEquals(24, $preservedFonts['invoice_a4']['header_title_px']);
        $this->assertEquals(13.5, $preservedFonts['pos_80mm']['items_px']);

        // Finalize a visit and verify PDF HTML & Digital Rx receive exact section sizes
        $this->actingAs($admin)
            ->post(route('admin.visits.finalize'), [
                'patient_id' => $patient->id,
                'doctor_id' => $doctor->id,
                'visit_date' => now()->toDateString(),
                'chief_complaint' => 'Migraine headache',
                'redirect_to' => 'show',
                'prescription_items' => [
                    [
                        'medicine_id' => $medicine->id,
                        'timing' => ['morning', 'night'],
                        'before_after' => 'before',
                        'dose_qty' => 5,
                        'dose_unit' => 'drops',
                        'dilution_note' => 'with lukewarm water',
                        'duration_days' => 7,
                        'duration_mode' => 'days',
                    ],
                ],
            ])
            ->assertRedirect();

        $visit = Visit::latest('id')->firstOrFail();
        $freshSettings = ClinicSetting::firstOrFail();

        $pdfHtml = view('pdf.prescription', [
            'visit' => $visit->load(['patient', 'doctor', 'prescriptionItems.medicine', 'prescriptionItems.pharmaceutical', 'adviceItems', 'foodRestrictions']),
            'vital' => null,
            'settings' => $freshSettings,
            'practiceType' => 'homeopathy',
            'prescriptionConfig' => $freshSettings->getPrescriptionConfig(),
            'isPrePrinted' => false,
            'logoBase64' => null,
            'signatureBase64' => null,
            'sealBase64' => null,
        ])->render();

        $this->assertStringContainsString('font-size: 21px;', $pdfHtml);
        $this->assertStringContainsString('font-size: 15.5px;', $pdfHtml);
        $this->assertStringContainsString('font-size: 13px;', $pdfHtml);
        $this->assertStringContainsString('font-size: 9.5px;', $pdfHtml);

        $this->get(route('rx.show', $visit->share_token))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('prescriptionConfig.print_font_sizes.prescription_pdf.rx_medicine_px', 15.5)
                ->where('prescriptionConfig.print_font_sizes.prescription_pdf.clinical_body_px', 9.5)
            );
    }
}
