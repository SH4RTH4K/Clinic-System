<?php

namespace Tests\Feature;

use App\Models\ClinicSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PrescriptionOptionsWorkstationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $permissions = [
            'prescription_options.view',
            'prescription_options.create',
            'prescription_options.update',
            'prescription_options.delete',
            'settings.view',
            'settings.update',
            'visits.view',
        ];

        foreach ($permissions as $perm) {
            Permission::firstOrCreate(['name' => $perm]);
        }

        $superAdmin = Role::firstOrCreate(['name' => 'Super Admin']);
        $doctor = Role::firstOrCreate(['name' => 'Doctor']);
        $receptionist = Role::firstOrCreate(['name' => 'Receptionist']);

        $superAdmin->givePermissionTo(Permission::all());
        $doctor->givePermissionTo([
            'prescription_options.view',
            'visits.view',
        ]);
        $receptionist->givePermissionTo([
            'visits.view',
        ]);
    }

    private function createUser(string $role): User
    {
        $user = User::factory()->create([
            'password' => Hash::make('Password1!'),
            'is_active' => true,
            'must_change_password' => false,
        ]);
        $user->assignRole($role);

        return $user;
    }

    public function test_super_admin_can_access_prescription_options_workstation_with_kpis(): void
    {
        $admin = $this->createUser('Super Admin');

        $response = $this->actingAs($admin)
            ->get(route('admin.prescription_options.edit'));

        $response->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Admin/PrescriptionOptions/Edit')
                ->has('config')
                ->has('config.timing_options')
                ->has('config.dose_units')
                ->has('config.meal_relations')
                ->has('config.dilution_instructions')
                ->has('config.duration_presets')
                ->has('kpis')
                ->where('practiceType', 'homeopathy')
                ->where('kpis.default_dose_unit', 'drops')
                ->where('kpis.default_duration_days', 7)
            );
    }

    public function test_workstation_exposes_active_clinic_practice_type(): void
    {
        $admin = $this->createUser('Super Admin');
        ClinicSetting::create([
            'clinic_name_en' => 'Dual Clinic',
            'phone' => '01700000000',
            'address' => 'Bogura',
            'patient_no_series' => 'DC',
            'patient_no_next' => 1,
            'doctor_name' => '',
            'doctor_credentials' => '',
            'practice_type' => 'integrative_dual',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.prescription_options.edit'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('practiceType', 'integrative_dual')
            );
    }

    public function test_doctor_with_view_permission_can_view_workstation(): void
    {
        $doctor = $this->createUser('Doctor');

        $this->actingAs($doctor)
            ->get(route('admin.prescription_options.edit'))
            ->assertOk();
    }

    public function test_unprivileged_user_cannot_access_prescription_options_workstation(): void
    {
        $receptionist = $this->createUser('Receptionist');

        $this->actingAs($receptionist)
            ->get(route('admin.prescription_options.edit'))
            ->assertForbidden();
    }

    public function test_super_admin_can_update_prescription_options_with_succussion_and_allopathy_units(): void
    {
        $admin = $this->createUser('Super Admin');

        $updatedConfig = [
            'timing_options' => [
                ['key' => 'morning', 'label_en' => 'Morning', 'label_bn' => 'সকাল'],
                ['key' => 'noon', 'label_en' => 'Noon', 'label_bn' => 'দুপুর'],
                ['key' => 'night', 'label_en' => 'Night', 'label_bn' => 'রাত'],
                ['key' => 'as_needed', 'label_en' => 'As needed (SOS)', 'label_bn' => 'প্রয়োজনমতো'],
            ],
            'dose_units' => [
                ['key' => 'drops', 'label_en' => 'Drops', 'label_bn' => 'ফোটা'],
                ['key' => 'pills', 'label_en' => 'Pills', 'label_bn' => 'বটিকা'],
                ['key' => 'tablets', 'label_en' => 'Tablets', 'label_bn' => 'ট্যাবলেট'],
                ['key' => 'capsules', 'label_en' => 'Capsules', 'label_bn' => 'ক্যাপসুল'],
                ['key' => 'sachets', 'label_en' => 'Sachets', 'label_bn' => 'স্যাচেট'],
            ],
            'meal_relations' => [
                ['key' => 'before', 'label_en' => 'Before meal', 'label_bn' => 'খাবার আগে'],
                ['key' => 'after', 'label_en' => 'After meal', 'label_bn' => 'খাবার পরে'],
                ['key' => '30_min_before', 'label_en' => '30 min before meal', 'label_bn' => 'খাবারের ৩০ মিনিট পূর্বে'],
            ],
            'dilution_instructions' => [
                '১০ ঝাঁকিসহ আধা কাপ পানির সাথে খাবেন',
                'খাবার আগে শিশি ১০ বার ঝাঁকিয়ে নিবেন',
                'with half a cup of water',
            ],
            'duration_presets' => [3, 7, 14, 21, 30],
            'default_duration_days' => 14,
            'default_dose_qty' => 10,
            'default_dose_unit' => 'drops',
        ];

        $response = $this->actingAs($admin)
            ->put(route('admin.prescription_options.update'), $updatedConfig);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $savedConfig = ClinicSetting::first()->getPrescriptionConfig();
        $this->assertSame(14, $savedConfig['default_duration_days']);
        $this->assertSame('drops', $savedConfig['default_dose_unit']);
        $this->assertCount(5, $savedConfig['dose_units']);
        $this->assertCount(3, $savedConfig['dilution_instructions']);
        $this->assertSame('১০ ঝাঁকিসহ আধা কাপ পানির সাথে খাবেন', $savedConfig['dilution_instructions'][0]);
    }

    public function test_api_json_update_returns_updated_configuration_payload(): void
    {
        $admin = $this->createUser('Super Admin');

        $updatedConfig = [
            'timing_options' => [
                ['key' => 'morning', 'label_en' => 'Morning', 'label_bn' => 'সকাল'],
                ['key' => 'night', 'label_en' => 'Night', 'label_bn' => 'রাত'],
            ],
            'dose_units' => [
                ['key' => 'drops', 'label_en' => 'Drops', 'label_bn' => 'ফোটা'],
                ['key' => 'capsules', 'label_en' => 'Capsules', 'label_bn' => 'ক্যাপসুল'],
            ],
            'meal_relations' => [
                ['key' => 'before', 'label_en' => 'Before', 'label_bn' => 'আগে'],
            ],
            'dilution_instructions' => [
                '১০ বার ঝাঁকিয়ে খাবেন',
            ],
            'duration_presets' => [7, 14],
            'default_duration_days' => 7,
            'default_dose_qty' => 5,
            'default_dose_unit' => 'drops',
        ];

        $response = $this->actingAs($admin)
            ->putJson(route('admin.prescription_options.update'), $updatedConfig);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Prescription configuration updated.')
            ->assertJsonPath('prescription_config.default_dose_unit', 'drops')
            ->assertJsonPath('prescription_config.dilution_instructions.0', '১০ বার ঝাঁকিয়ে খাবেন');
    }

    public function test_update_rejects_default_dose_unit_missing_from_dose_units(): void
    {
        $admin = $this->createUser('Super Admin');

        $response = $this->actingAs($admin)->putJson(route('admin.prescription_options.update'), [
            'timing_options' => [
                ['key' => 'morning', 'label_en' => 'Morning', 'label_bn' => 'সকাল'],
            ],
            'dose_units' => [
                ['key' => 'drops', 'label_en' => 'Drops', 'label_bn' => 'ফোটা'],
            ],
            'meal_relations' => [
                ['key' => 'before', 'label_en' => 'Before meal', 'label_bn' => 'আগে'],
            ],
            'default_duration_days' => 7,
            'default_dose_qty' => 5,
            'default_dose_unit' => 'tablets',
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['default_dose_unit']);
    }

    public function test_prescription_options_csv_and_json_export_and_template_contracts(): void
    {
        $admin = $this->createUser('Super Admin');

        $csvResponse = $this->actingAs($admin)->get(route('admin.prescription_options.export', ['format' => 'csv']));
        $csvResponse->assertOk();
        $csvBody = $csvResponse->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csvBody);
        $this->assertStringContainsString('SL,Category,Key,"Label En","Label Bn"', $csvBody);
        $this->assertStringContainsString('1,timing_option,morning,Morning,সকাল', $csvBody);
        $this->assertStringContainsString('dose_unit,drops,Drops,ফোটা', $csvBody);
        $this->assertStringContainsString('baseline_default,default_dose_unit,drops,', $csvBody);

        $jsonResponse = $this->actingAs($admin)->get(route('admin.prescription_options.export', ['format' => 'json']));
        $jsonResponse->assertOk()
            ->assertJsonStructure([
                'timing_options',
                'dose_units',
                'meal_relations',
                'dilution_instructions',
                'duration_presets',
                'default_duration_days',
                'default_dose_qty',
                'default_dose_unit',
            ]);

        $templateResponse = $this->actingAs($admin)->get(route('admin.prescription_options.import_template'));
        $templateResponse->assertOk();
        $templateBody = $templateResponse->streamedContent();
        $this->assertStringNotContainsString('SL,', $templateBody);
        $this->assertStringContainsString('Category,Key,"Label En","Label Bn"', $templateBody);
    }

    public function test_exported_csv_and_json_can_be_reimported_with_skip_and_update_strategies(): void
    {
        $admin = $this->createUser('Super Admin');

        // Seed existing settings and export CSV with SL column
        $csvResponse = $this->actingAs($admin)->get(route('admin.prescription_options.export', ['format' => 'csv']));
        $csvBody = $csvResponse->streamedContent();

        $appendedCsv = $csvBody."99,timing_option,late_night,Late Night,গভীর রাত\n999,dose_unit,drops,Drops Updated,আপডেট ফোটা\n";
        $csvFile = UploadedFile::fake()->createWithContent('presets.csv', $appendedCsv);

        // Skip strategy: inserts new 'late_night', leaves existing 'drops' label unchanged
        $this->actingAs($admin)
            ->post(route('admin.prescription_options.import'), [
                'file' => $csvFile,
                'duplicate_strategy' => 'skip',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $afterSkip = ClinicSetting::firstOrFail()->getPrescriptionConfig();
        $this->assertTrue(collect($afterSkip['timing_options'])->contains('key', 'late_night'));
        $this->assertSame('Drops', collect($afterSkip['dose_units'])->firstWhere('key', 'drops')['label_en']);

        // Update strategy: updates existing 'drops' label cleanly without duplication
        $csvFile2 = UploadedFile::fake()->createWithContent('presets_update.csv', $appendedCsv);
        $this->actingAs($admin)
            ->post(route('admin.prescription_options.import'), [
                'file' => $csvFile2,
                'duplicate_strategy' => 'update',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $afterUpdate = ClinicSetting::firstOrFail()->getPrescriptionConfig();
        $this->assertSame('Drops Updated', collect($afterUpdate['dose_units'])->firstWhere('key', 'drops')['label_en']);

        // Structured JSON import adds new instruction & duration cleanly
        $jsonPayload = json_encode([
            'timing_options' => [
                ['key' => 'after_dinner', 'label_en' => 'After Dinner', 'label_bn' => 'রাতের খাবারের পর'],
            ],
            'duration_presets' => [45],
        ], JSON_UNESCAPED_UNICODE);
        $jsonFile = UploadedFile::fake()->createWithContent('presets.json', $jsonPayload);

        $this->actingAs($admin)
            ->post(route('admin.prescription_options.import'), [
                'file' => $jsonFile,
                'duplicate_strategy' => 'skip',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $afterJson = ClinicSetting::firstOrFail()->getPrescriptionConfig();
        $this->assertTrue(collect($afterJson['timing_options'])->contains('key', 'after_dinner'));
        $this->assertContains(45, $afterJson['duration_presets']);
    }

    public function test_unprivileged_and_view_only_users_cannot_export_or_import_without_permissions(): void
    {
        $receptionist = $this->createUser('Receptionist');
        $this->actingAs($receptionist)
            ->get(route('admin.prescription_options.export'))
            ->assertForbidden();

        $doctor = $this->createUser('Doctor'); // has prescription_options.view only
        $this->actingAs($doctor)
            ->get(route('admin.prescription_options.export'))
            ->assertOk();

        $csvFile = UploadedFile::fake()->createWithContent('preset.csv', "Category,Key,Label En,Label Bn\ntiming_option,dawn,Dawn,ভোর\n");
        $this->actingAs($doctor)
            ->post(route('admin.prescription_options.import'), ['file' => $csvFile])
            ->assertForbidden();
    }

    public function test_continue_duration_configuration_and_export_import_round_trip(): void
    {
        $admin = $this->createUser('Super Admin');

        $payload = [
            'timing_options' => [
                ['key' => 'morning', 'label_en' => 'Morning', 'label_bn' => 'সকাল'],
            ],
            'dose_units' => [
                ['key' => 'drops', 'label_en' => 'Drops', 'label_bn' => 'ফোটা'],
            ],
            'meal_relations' => [
                ['key' => 'before', 'label_en' => 'Before', 'label_bn' => 'আগে'],
            ],
            'dilution_instructions' => [
                'with half a cup of water',
            ],
            'duration_presets' => [3, 7, 14],
            'default_duration_days' => null,
            'default_duration_mode' => 'continue',
            'allow_continue_duration' => true,
            'continue_label_en' => 'Ongoing',
            'continue_label_bn' => 'চলমান',
            'default_dose_qty' => 5,
            'default_dose_unit' => 'drops',
        ];

        $this->actingAs($admin)
            ->putJson(route('admin.prescription_options.update'), $payload)
            ->assertOk()
            ->assertJsonPath('prescription_config.default_duration_mode', 'continue')
            ->assertJsonPath('prescription_config.allow_continue_duration', true)
            ->assertJsonPath('prescription_config.continue_label_en', 'Ongoing')
            ->assertJsonPath('prescription_config.continue_label_bn', 'চলমান')
            ->assertJsonPath('prescription_config.default_duration_days', 7);

        $this->actingAs($admin)
            ->get(route('admin.prescription_options.edit'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('kpis.default_duration_mode', 'continue')
                ->where('kpis.continue_label_en', 'Ongoing')
                ->where('kpis.continue_label_bn', 'চলমান')
            );

        $csvExport = $this->actingAs($admin)
            ->get(route('admin.prescription_options.export', ['format' => 'csv']))
            ->assertOk()
            ->streamedContent();
        $this->assertStringContainsString('default_duration_mode,continue', $csvExport);
        $this->assertStringContainsString('continue_label,Ongoing,চলমান', $csvExport);

        $jsonImport = UploadedFile::fake()->createWithContent('continue_config.json', json_encode([
            'default_duration_mode' => 'continue',
            'allow_continue_duration' => true,
            'continue_label_en' => 'Till Next Visit',
            'continue_label_bn' => 'পরবর্তী সাক্ষাৎ পর্যন্ত',
        ], JSON_UNESCAPED_UNICODE));

        $this->actingAs($admin)
            ->post(route('admin.prescription_options.import'), [
                'file' => $jsonImport,
                'duplicate_strategy' => 'update',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $reimported = ClinicSetting::firstOrFail()->getPrescriptionConfig();
        $this->assertSame('continue', $reimported['default_duration_mode']);
        $this->assertSame('Till Next Visit', $reimported['continue_label_en']);
        $this->assertSame('পরবর্তী সাক্ষাৎ পর্যন্ত', $reimported['continue_label_bn']);
    }

    public function test_update_rejects_continue_as_default_when_continue_duration_is_disabled(): void
    {
        $admin = $this->createUser('Super Admin');

        $this->actingAs($admin)
            ->putJson(route('admin.prescription_options.update'), [
                'timing_options' => [
                    ['key' => 'morning', 'label_en' => 'Morning', 'label_bn' => 'সকাল'],
                ],
                'dose_units' => [
                    ['key' => 'drops', 'label_en' => 'Drops', 'label_bn' => 'ফোটা'],
                ],
                'meal_relations' => [
                    ['key' => 'before', 'label_en' => 'Before', 'label_bn' => 'আগে'],
                ],
                'dilution_instructions' => [],
                'duration_presets' => [3, 7],
                'default_duration_days' => 7,
                'default_duration_mode' => 'continue',
                'allow_continue_duration' => false,
                'continue_label_en' => 'Continue',
                'continue_label_bn' => 'চলবে',
                'default_dose_qty' => 5,
                'default_dose_unit' => 'drops',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['default_duration_mode']);
    }
}
