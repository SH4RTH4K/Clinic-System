<?php

namespace Tests\Feature;

use App\Models\AdviceItem;
use App\Models\FoodRestriction;
use App\Models\LabInvestigation;
use App\Models\Manufacturer;
use App\Models\Medicine;
use App\Models\MedicineBatch;
use App\Models\Patient;
use App\Models\Pharmaceutical;
use App\Models\Symptom;
use App\Models\SymptomMedicineMap;
use App\Models\User;
use App\Services\SystemHealthBackupScheduleService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SystemHealthWorkstationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Storage::fake('public');
    }

    public function test_super_admin_receives_consolidated_kpis_on_system_health_index(): void
    {
        $role = Role::findOrCreate('Super Admin', 'web');
        $superAdmin = User::factory()->create(['is_active' => true, 'must_change_password' => false]);
        $superAdmin->assignRole($role);

        $response = $this->actingAs($superAdmin)
            ->get(route('admin.system_health.index'));

        $response->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/SystemHealth')
                ->has('health')
                ->has('backups')
                ->has('backupCapabilities')
                ->has('kpis', fn (Assert $kpi) => $kpi
                    ->has('overall_status')
                    ->has('database_healthy')
                    ->has('storage_healthy')
                    ->has('migrations_healthy')
                    ->has('total_backups_count')
                    ->has('total_backups_bytes')
                    ->has('database_size_bytes')
                    ->has('uploads_size_bytes')
                    ->has('uploads_files_count')
                    ->has('scheduler_enabled')
                    ->has('scheduler_time')
                    ->has('scheduler_timezone')
                )
                ->has('csrfToken')
            );
    }

    public function test_user_with_system_health_manage_permission_can_access_workstation(): void
    {
        Permission::findOrCreate('system_health.manage', 'web');
        $role = Role::findOrCreate('IT Admin', 'web');
        $role->givePermissionTo('system_health.manage');

        $user = User::factory()->create(['is_active' => true, 'must_change_password' => false]);
        $user->assignRole($role);

        $response = $this->actingAs($user)
            ->get(route('admin.system_health.index'));

        $response->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/SystemHealth')
                ->where('backupCapabilities.cpanel', false)
            );
    }

    public function test_unauthorized_user_is_forbidden_from_system_health_workstation(): void
    {
        $role = Role::findOrCreate('Receptionist', 'web');
        $user = User::factory()->create(['is_active' => true, 'must_change_password' => false]);
        $user->assignRole($role);

        $this->actingAs($user)
            ->get(route('admin.system_health.index'))
            ->assertForbidden();
    }

    public function test_super_admin_can_update_backup_schedule(): void
    {
        $role = Role::findOrCreate('Super Admin', 'web');
        $superAdmin = User::factory()->create(['is_active' => true, 'must_change_password' => false]);
        $superAdmin->assignRole($role);

        $response = $this->actingAs($superAdmin)
            ->post(route('admin.system_health.backup_schedule'), [
                'enabled' => '1',
                'backup_time' => '03:45',
            ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect();

        $scheduleService = app(SystemHealthBackupScheduleService::class);
        $settings = $scheduleService->settings();

        $this->assertTrue($settings['enabled']);
        $this->assertSame('03:45', $settings['time']);
    }

    public function test_super_admin_can_clear_compiled_caches(): void
    {
        $role = Role::findOrCreate('Super Admin', 'web');
        $superAdmin = User::factory()->create(['is_active' => true, 'must_change_password' => false]);
        $superAdmin->assignRole($role);

        $response = $this->actingAs($superAdmin)
            ->post(route('admin.system_health.clear_caches'));

        $response->assertSessionHasNoErrors();
        $response->assertRedirect();
        $response->assertSessionHas('success');
    }

    public function test_unauthorized_staff_cannot_clear_caches_or_update_schedule(): void
    {
        $role = Role::findOrCreate('Nurse', 'web');
        $user = User::factory()->create(['is_active' => true, 'must_change_password' => false]);
        $user->assignRole($role);

        $this->actingAs($user)
            ->post(route('admin.system_health.clear_caches'))
            ->assertForbidden();

        $this->actingAs($user)
            ->post(route('admin.system_health.backup_schedule'), [
                'enabled' => '1',
                'backup_time' => '03:00',
            ])
            ->assertForbidden();

        $this->actingAs($user)
            ->post(route('admin.system_health.sync_database'))
            ->assertForbidden();
    }

    public function test_super_admin_can_sync_pending_migrations_and_radar_catalog(): void
    {
        $this->artisan('migrate:rollback', ['--step' => 2, '--force' => true]);

        $role = Role::findOrCreate('Super Admin', 'web');
        $superAdmin = User::factory()->create(['is_active' => true, 'must_change_password' => false]);
        $superAdmin->assignRole($role);

        $response = $this->actingAs($superAdmin)
            ->post(route('admin.system_health.sync_database'));

        $response->assertSessionHasNoErrors();
        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertTrue(Medicine::hasRadarColumns());
        $this->assertTrue(Symptom::hasRepertoryColumns());
        $this->assertGreaterThanOrEqual(340, Medicine::count());
        $this->assertGreaterThanOrEqual(75, Symptom::count());
    }

    public function test_non_super_admin_cannot_export_or_import_catalog_bundle(): void
    {
        Permission::findOrCreate('system_health.manage', 'web');
        $role = Role::findOrCreate('IT Admin', 'web');
        $role->givePermissionTo('system_health.manage');

        $itAdmin = User::factory()->create(['is_active' => true, 'must_change_password' => false]);
        $itAdmin->assignRole($role);

        $this->actingAs($itAdmin)
            ->get(route('admin.system_health.catalog_bundle.export'))
            ->assertForbidden();

        $file = UploadedFile::fake()->createWithContent('bundle.json', '{"bundle_type":"remediq_medicines_repertory","datasets":{}}');

        $this->actingAs($itAdmin)
            ->post(route('admin.system_health.catalog_bundle.import'), [
                'bundle_file' => $file,
                'duplicate_strategy' => 'skip',
            ])
            ->assertForbidden();
    }

    public function test_super_admin_can_export_unified_catalog_bundle_with_natural_keys(): void
    {
        $role = Role::findOrCreate('Super Admin', 'web');
        $superAdmin = User::factory()->create(['is_active' => true, 'must_change_password' => false]);
        $superAdmin->assignRole($role);

        Manufacturer::create(['name' => 'Schwabe India', 'type' => 'homeopathic', 'is_active' => true]);
        $med = Medicine::create(['name' => 'Arnica Montana', 'potency' => '200C', 'form' => 'drops', 'is_active' => true]);
        Pharmaceutical::create([
            'brand_name' => 'Napa',
            'generic_name' => 'Paracetamol',
            'dosage_form' => 'Tablet',
            'strength' => '500mg',
            'manufacturer' => 'Beximco',
            'is_active' => true,
        ]);
        $symptom = Symptom::create(['code' => 'EXT-01', 'name_en' => 'Bruised sore pain', 'category' => 'extremities', 'is_active' => true]);
        SymptomMedicineMap::create([
            'symptom_id' => $symptom->id,
            'medicine_id' => $med->id,
            'priority' => 4,
            'review_status' => 'approved',
            'is_approved' => true,
        ]);
        LabInvestigation::create(['code' => 'CBC', 'name' => 'Complete Blood Count', 'category' => 'hematology', 'specimen_type' => 'blood', 'standard_cost' => 450, 'is_active' => true]);
        AdviceItem::create(['text_bn' => 'বিশ্রাম নিন', 'text_en' => 'Take rest', 'category' => 'general', 'is_active' => true]);
        FoodRestriction::create(['text_bn' => 'টক খাবেন না', 'text_en' => 'Avoid sour foods', 'category' => 'sour_cold', 'is_active' => true]);
        MedicineBatch::create([
            'item_type' => 'remedy',
            'medicine_id' => $med->id,
            'batch_number' => 'EXP-BUNDLE-01',
            'potency' => '200C',
            'initial_quantity' => 25,
            'current_quantity' => 25,
            'selling_price' => 150,
            'is_active' => true,
        ]);

        $response = $this->actingAs($superAdmin)->get(route('admin.system_health.catalog_bundle.export', [
            'include_catalogs' => 1,
            'include_guidelines' => 1,
            'include_inventory' => 1,
        ]));

        $response->assertOk();
        $payload = json_decode($response->streamedContent(), true, flags: JSON_THROW_ON_ERROR);

        $this->assertSame('remediq_medicines_repertory', $payload['bundle_type']);
        $this->assertSame(1, $payload['schema_version']);
        $this->assertSame('Schwabe India', $payload['datasets']['manufacturers'][0]['name']);
        $this->assertSame('200C', $payload['datasets']['medicines'][0]['potency']);
        $this->assertSame('EXT-01', $payload['datasets']['symptom_medicine_maps'][0]['symptom_code']);
        $this->assertSame('200C', $payload['datasets']['symptom_medicine_maps'][0]['medicine_potency']);
        $this->assertSame('EXP-BUNDLE-01', $payload['datasets']['medicine_batches'][0]['batch_number']);
    }

    public function test_super_admin_can_import_catalog_bundle_without_duplication_across_skip_and_update(): void
    {
        $role = Role::findOrCreate('Super Admin', 'web');
        $superAdmin = User::factory()->create(['is_active' => true, 'must_change_password' => false]);
        $superAdmin->assignRole($role);

        // Live database already has existing patients & some catalog entries
        $livePatient = Patient::factory()->create(['name' => 'Live Existing Patient']);
        Manufacturer::create(['name' => 'Live Lab', 'phone' => '01700000001', 'type' => 'homeopathic', 'is_active' => true]);
        $med30 = Medicine::create(['name' => 'Arnica Montana', 'potency' => '30C', 'form' => 'drops', 'keynotes' => 'Live keynote', 'is_active' => true]);
        $med200 = Medicine::create(['name' => 'Arnica Montana', 'potency' => '200C', 'form' => 'drops', 'is_active' => true]);
        Pharmaceutical::create(['brand_name' => 'Napa', 'generic_name' => 'Paracetamol', 'dosage_form' => 'Tablet', 'strength' => '500mg', 'description' => 'Live desc', 'is_active' => true]);
        $symptom = Symptom::create(['code' => 'MIND-01', 'name_en' => 'Fear of touch', 'category' => 'mind', 'is_active' => true]);
        $approvedMap = SymptomMedicineMap::create([
            'symptom_id' => $symptom->id,
            'medicine_id' => $med30->id,
            'priority' => 3,
            'review_status' => 'approved',
            'is_approved' => true,
        ]);
        LabInvestigation::create(['code' => 'FBS', 'name' => 'Fasting Blood Sugar', 'category' => 'biochemistry', 'specimen_type' => 'blood', 'standard_cost' => 200, 'is_active' => true]);
        AdviceItem::create(['text_bn' => 'বিশ্রাম নিন', 'text_en' => 'Live Rest', 'category' => 'general', 'is_active' => true]);
        FoodRestriction::create(['text_bn' => 'কফি বর্জন করুন', 'text_en' => 'Live Avoid Coffee', 'category' => 'homeopathic_antidote', 'is_active' => true]);
        $liveBatch = MedicineBatch::create([
            'item_type' => 'remedy',
            'medicine_id' => $med30->id,
            'batch_number' => 'BATCH-LIVE-01',
            'potency' => '30C',
            'purchase_price' => 80,
            'selling_price' => 110,
            'initial_quantity' => 50,
            'current_quantity' => 42,
            'is_active' => true,
        ]);

        $bundleJson = json_encode([
            'bundle_type' => 'remediq_medicines_repertory',
            'schema_version' => 1,
            'datasets' => [
                'manufacturers' => [
                    ['name' => 'Live Lab', 'phone' => '01999999999', 'type' => 'homeopathic', 'is_active' => true],
                    ['name' => 'New Local Lab', 'phone' => '01811111111', 'type' => 'dual', 'is_active' => true],
                ],
                'medicines' => [
                    ['name' => 'Arnica Montana', 'potency' => '30C', 'form' => 'drops', 'keynotes' => 'Updated Local Keynote', 'is_active' => true],
                    ['name' => 'Nux Vomica', 'potency' => '30C', 'form' => 'drops', 'keynotes' => 'Chilly impatient', 'is_active' => true],
                ],
                'pharmaceuticals' => [
                    ['brand_name' => 'Napa', 'generic_name' => 'Paracetamol', 'dosage_form' => 'Tablet', 'strength' => '500mg', 'description' => 'Updated Local Desc', 'is_active' => true],
                    ['brand_name' => 'Seclo', 'generic_name' => 'Omeprazole', 'dosage_form' => 'Capsule', 'strength' => '20mg', 'is_active' => true],
                ],
                'symptoms' => [
                    ['code' => 'MIND-01', 'name_en' => 'Fear of touch', 'category' => 'mind', 'modalities' => 'Updated < jar', 'is_active' => true],
                    ['code' => 'DIG-01', 'name_en' => 'Acid reflux after meals', 'category' => 'stomach', 'is_active' => true],
                ],
                'symptom_medicine_maps' => [
                    // Existing approved mapping for 30C + new approved mapping targeting specific 200C potency + new draft mapping
                    ['symptom_code' => 'MIND-01', 'symptom_name_en' => 'Fear of touch', 'medicine_name' => 'Arnica Montana', 'medicine_potency' => '30C', 'priority' => 4, 'review_status' => 'draft', 'is_approved' => false],
                    ['symptom_code' => 'MIND-01', 'symptom_name_en' => 'Fear of touch', 'medicine_name' => 'Arnica Montana', 'medicine_potency' => '200C', 'priority' => 4, 'note' => 'High potency match', 'review_status' => 'approved', 'is_approved' => true],
                    ['symptom_code' => 'DIG-01', 'symptom_name_en' => 'Acid reflux after meals', 'medicine_name' => 'Nux Vomica', 'medicine_potency' => '30C', 'priority' => 3, 'review_status' => 'approved', 'is_approved' => true],
                ],
                'lab_investigations' => [
                    ['code' => 'FBS', 'name' => 'Fasting Blood Sugar', 'category' => 'biochemistry', 'specimen_type' => 'blood', 'standard_cost' => 250, 'is_active' => true],
                    ['code' => 'CRP', 'name' => 'C-Reactive Protein', 'category' => 'biochemistry', 'specimen_type' => 'blood', 'standard_cost' => 600, 'is_active' => true],
                ],
                'advice_items' => [
                    ['text_bn' => 'বিশ্রাম নিন', 'text_en' => 'Updated English Rest', 'category' => 'general', 'is_active' => true],
                    ['text_bn' => 'প্রচুর পানি পান করুন', 'text_en' => 'Drink water', 'category' => 'general', 'is_active' => true],
                ],
                'food_restrictions' => [
                    ['text_bn' => 'কফি বর্জন করুন', 'text_en' => 'Updated Avoid Coffee', 'category' => 'homeopathic_antidote', 'is_active' => true],
                    ['text_bn' => 'অতিরিক্ত চিনি এড়িয়ে চলুন', 'text_en' => 'Avoid excess sugar', 'category' => 'chronic_metabolic', 'is_active' => true],
                ],
                'medicine_batches' => [
                    ['item_type' => 'remedy', 'item_name' => 'Arnica Montana', 'potency_or_strength' => '30C', 'batch_number' => 'BATCH-LIVE-01', 'purchase_price' => 90, 'selling_price' => 135, 'initial_quantity' => 99, 'unit' => 'bottles'],
                    ['item_type' => 'remedy', 'item_name' => 'Nux Vomica', 'potency_or_strength' => '30C', 'batch_number' => 'BATCH-NEW-02', 'purchase_price' => 70, 'selling_price' => 120, 'initial_quantity' => 15, 'unit' => 'bottles'],
                ],
            ],
        ], JSON_THROW_ON_ERROR);

        $file = UploadedFile::fake()->createWithContent('bundle.json', $bundleJson);

        // Pass 1: SKIP EXISTING (keeps existing Live items untouched, inserts only missing ones)
        $this->actingAs($superAdmin)
            ->post(route('admin.system_health.catalog_bundle.import'), [
                'bundle_file' => $file,
                'duplicate_strategy' => 'skip',
                'include_catalogs' => '1',
                'include_guidelines' => '1',
                'include_inventory' => '1',
                'preserve_approved_maps' => '1',
            ])
            ->assertRedirect(route('admin.system_health.index'))
            ->assertSessionHas('success')
            ->assertSessionHas('catalog_bundle_report');

        $this->assertDatabaseHas('patients', ['id' => $livePatient->id, 'name' => 'Live Existing Patient']);
        $this->assertSame(2, Manufacturer::count());
        $this->assertSame('01700000001', Manufacturer::where('name', 'Live Lab')->value('phone'));
        $this->assertSame(3, Medicine::count());
        $this->assertSame('Live keynote', $med30->fresh()->keynotes);
        $this->assertSame(2, Pharmaceutical::count());
        $this->assertSame(2, Symptom::count());
        $this->assertSame(3, SymptomMedicineMap::count());

        // Exact potency linking (200C) and approved preservation verified
        $this->assertDatabaseHas('symptom_medicine_map', [
            'symptom_id' => $symptom->id,
            'medicine_id' => $med200->id,
            'priority' => 4,
            'review_status' => 'approved',
            'is_approved' => 1,
        ]);

        // Live stock untouched, new batch created
        $this->assertSame('42.00', (string) $liveBatch->fresh()->current_quantity);
        $this->assertSame('110.00', (string) $liveBatch->fresh()->selling_price);
        $this->assertDatabaseHas('medicine_batches', [
            'batch_number' => 'BATCH-NEW-02',
            'current_quantity' => 15.00,
        ]);

        // Pass 2: UPDATE EXISTING (updates Live metadata without duplication or mutating batch qty)
        $file2 = UploadedFile::fake()->createWithContent('bundle2.json', $bundleJson);
        $this->actingAs($superAdmin)
            ->post(route('admin.system_health.catalog_bundle.import'), [
                'bundle_file' => $file2,
                'duplicate_strategy' => 'update',
                'include_catalogs' => '1',
                'include_guidelines' => '1',
                'include_inventory' => '1',
                'preserve_approved_maps' => '0',
            ])
            ->assertRedirect(route('admin.system_health.index'))
            ->assertSessionHas('success');

        $this->assertSame(2, Manufacturer::count());
        $this->assertSame('01999999999', Manufacturer::where('name', 'Live Lab')->value('phone'));
        $this->assertSame(3, Medicine::count());
        $this->assertSame('Updated Local Keynote', $med30->fresh()->keynotes);
        $this->assertSame('250.00', (string) LabInvestigation::where('code', 'FBS')->value('standard_cost'));
        $this->assertSame('Updated English Rest', AdviceItem::where('text_bn', 'বিশ্রাম নিন')->value('text_en'));

        // Live approved mapping remains protected; Live batch stock remains 42.00 while selling price updated
        $this->assertSame('approved', $approvedMap->fresh()->review_status);
        $this->assertSame(4, $approvedMap->fresh()->priority);
        $this->assertSame('42.00', (string) $liveBatch->fresh()->current_quantity);
        $this->assertSame('135.00', (string) $liveBatch->fresh()->selling_price);
    }

    public function test_catalog_bundle_import_rejects_invalid_json_file(): void
    {
        $role = Role::findOrCreate('Super Admin', 'web');
        $superAdmin = User::factory()->create(['is_active' => true, 'must_change_password' => false]);
        $superAdmin->assignRole($role);

        $badFile = UploadedFile::fake()->createWithContent('broken.json', '{not valid json');

        $this->actingAs($superAdmin)
            ->post(route('admin.system_health.catalog_bundle.import'), [
                'bundle_file' => $badFile,
                'duplicate_strategy' => 'skip',
            ])
            ->assertSessionHasErrors('bundle_file');
    }
}
