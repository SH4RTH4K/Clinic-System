<?php

namespace Tests\Feature;

use App\Models\Medicine;
use App\Models\Symptom;
use App\Models\SymptomMedicineMap;
use App\Models\User;
use Database\Seeders\MedicineSeeder;
use Database\Seeders\SymptomMedicineMapSeeder;
use Database\Seeders\SymptomSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class MedicineWorkstationTest extends TestCase
{
    use RefreshDatabase;

    private User $authorizedUser;

    protected function setUp(): void
    {
        parent::setUp();

        Permission::findOrCreate('medicines.view', 'web');
        Permission::findOrCreate('medicines.create', 'web');
        Permission::findOrCreate('medicines.update', 'web');
        Permission::findOrCreate('medicines.delete', 'web');

        $role = Role::findOrCreate('Pharmacist', 'web');
        $role->givePermissionTo(['medicines.view', 'medicines.create', 'medicines.update', 'medicines.delete']);

        $this->authorizedUser = User::factory()->create(['is_active' => true, 'must_change_password' => false]);
        $this->authorizedUser->assignRole($role);
    }

    public function test_authenticated_staff_with_view_permission_can_view_medicines_index_with_kpis(): void
    {
        Medicine::create([
            'name' => 'Arnica Montana',
            'potency' => '30C',
            'form' => 'drops',
            'is_active' => true,
        ]);

        Medicine::create([
            'name' => 'Nux Vomica',
            'potency' => '0/1',
            'form' => 'liquid',
            'is_active' => true,
        ]);

        Medicine::create([
            'name' => 'Bryonia Alba',
            'potency' => '6X',
            'form' => 'pills',
            'is_active' => true,
        ]);

        Medicine::create([
            'name' => 'Calendula',
            'potency' => 'Q',
            'form' => 'liquid',
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->authorizedUser)
            ->get(route('admin.medicines.index'));

        $response->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Medicines/Index')
                ->has('medicines.data', 4)
                ->has('filters')
                ->has('availableForms')
                ->has('kpis', fn (Assert $kpi) => $kpi
                    ->where('total_remedies', 4)
                    ->where('ch_count', 1)
                    ->where('lm_count', 1)
                    ->where('x_count', 1)
                    ->where('mother_tincture_count', 1)
                    ->has('in_stock_count')
                    ->where('with_keynotes_count', 0)
                )
            );
    }

    public function test_medicines_index_can_filter_by_search_query(): void
    {
        Medicine::create([
            'name' => 'Arnica Montana',
            'potency' => '200C',
            'form' => 'drops',
            'is_active' => true,
        ]);

        Medicine::create([
            'name' => 'Belladonna',
            'potency' => '30C',
            'form' => 'pills',
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->authorizedUser)
            ->get(route('admin.medicines.index', ['search' => 'Arnica']));

        $response->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Medicines/Index')
                ->has('medicines.data', 1)
                ->where('medicines.data.0.name', 'Arnica Montana')
            );
    }

    public function test_medicines_index_can_filter_by_potency_scale(): void
    {
        Medicine::create([
            'name' => 'Arnica Montana',
            'potency' => '30C',
            'form' => 'drops',
            'is_active' => true,
        ]);

        Medicine::create([
            'name' => 'Thuja Occidentalis',
            'potency' => '0/3',
            'form' => 'liquid',
            'is_active' => true,
        ]);

        // Filter Centesimal (CH)
        $responseCh = $this->actingAs($this->authorizedUser)
            ->get(route('admin.medicines.index', ['scale' => 'ch']));

        $responseCh->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Medicines/Index')
                ->has('medicines.data', 1)
                ->where('medicines.data.0.name', 'Arnica Montana')
            );

        // Filter 50-Millesimal (LM)
        $responseLm = $this->actingAs($this->authorizedUser)
            ->get(route('admin.medicines.index', ['scale' => 'lm']));

        $responseLm->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Medicines/Index')
                ->has('medicines.data', 1)
                ->where('medicines.data.0.name', 'Thuja Occidentalis')
            );
    }

    public function test_medicines_index_can_filter_by_formulation(): void
    {
        Medicine::create([
            'name' => 'Pulsatilla',
            'potency' => '30C',
            'form' => 'drops',
            'is_active' => true,
        ]);

        Medicine::create([
            'name' => 'Rhus Tox',
            'potency' => '200C',
            'form' => 'pills',
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->authorizedUser)
            ->get(route('admin.medicines.index', ['form' => 'pills']));

        $response->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Medicines/Index')
                ->has('medicines.data', 1)
                ->where('medicines.data.0.name', 'Rhus Tox')
            );
    }

    public function test_medicines_can_be_exported_as_csv(): void
    {
        Medicine::create([
            'name' => 'Lycopodium',
            'potency' => '1M',
            'form' => 'drops',
            'is_active' => true,
        ]);
        Medicine::create([
            'name' => 'Arnica Montana',
            'potency' => '30C',
            'form' => 'pills',
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->authorizedUser)
            ->get(route('admin.medicines.export'));

        $response->assertOk();
        $this->assertStringContainsString('text/csv', (string) $response->headers->get('content-type'));
        $this->assertStringContainsString('homeopathic-medicines-catalog-', (string) $response->headers->get('content-disposition'));

        $content = $response->streamedContent();
        $cleanCsv = ltrim($content, "\xEF\xBB\xBF");
        $lines = array_values(array_filter(preg_split('/\R/', trim($cleanCsv)) ?: []));

        $this->assertSame('SL', str_getcsv($lines[0])[0]);
        $this->assertSame('Remedy Name', str_getcsv($lines[0])[1]);
        $this->assertSame('1', str_getcsv($lines[1])[0]);
        $this->assertSame('Arnica Montana', str_getcsv($lines[1])[1]);
        $this->assertSame('2', str_getcsv($lines[2])[0]);
        $this->assertSame('Lycopodium', str_getcsv($lines[2])[1]);

        $reimportCsv = implode("\n", [
            'SL,Remedy Name,Potency,Form,Is Active',
            '99,Pulsatilla,200C,drops,1',
        ]);
        $file = UploadedFile::fake()->createWithContent('reimport-with-sl.csv', $reimportCsv);

        $this->actingAs($this->authorizedUser)
            ->post(route('admin.medicines.import'), [
                'file' => $file,
                'duplicate_strategy' => 'skip',
            ])
            ->assertRedirect(route('admin.medicines.index'));

        $this->assertDatabaseHas('medicines', ['name' => 'Pulsatilla', 'potency' => '200C']);
    }

    public function test_medicines_index_exposes_continuous_pagination_from_offsets_for_serial_column(): void
    {
        for ($i = 1; $i <= 18; $i++) {
            Medicine::create([
                'name' => sprintf('Test Remedy %02d', $i),
                'potency' => '30C',
                'form' => 'drops',
                'is_active' => true,
            ]);
        }

        $this->actingAs($this->authorizedUser)
            ->get(route('admin.medicines.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('medicines.from', 1)
                ->where('medicines.to', 15)
                ->where('medicines.total', 18)
            );

        $this->actingAs($this->authorizedUser)
            ->get(route('admin.medicines.index', ['page' => 2]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('medicines.from', 16)
                ->where('medicines.to', 18)
                ->where('medicines.total', 18)
                ->has('medicines.data', 3)
            );
    }

    public function test_medicine_can_be_soft_deactivated(): void
    {
        $medicine = Medicine::create([
            'name' => 'Aconite',
            'potency' => '30C',
            'form' => 'drops',
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->authorizedUser)
            ->delete(route('admin.medicines.destroy', $medicine->id));

        $response->assertRedirect(route('admin.medicines.index'));
        $this->assertFalse($medicine->fresh()->is_active);
    }

    public function test_unauthorized_staff_cannot_access_medicines_index(): void
    {
        $role = Role::findOrCreate('GuestStaff', 'web');
        $user = User::factory()->create(['is_active' => true, 'must_change_password' => false]);
        $user->assignRole($role);

        $this->actingAs($user)
            ->get(route('admin.medicines.index'))
            ->assertForbidden();
    }

    public function test_radar_homeopathic_metadata_can_be_stored_and_filtered(): void
    {
        $this->actingAs($this->authorizedUser)
            ->post(route('admin.medicines.store'), [
                'name' => 'Aconitum Napellus',
                'abbreviation' => 'acon.',
                'common_name' => 'Monkshood',
                'kingdom' => 'Plant',
                'family' => 'Ranunculaceae',
                'miasm' => 'Acute',
                'thermal_state' => 'Chilly',
                'potency' => '30C',
                'form' => 'drops',
                'keynotes' => 'Sudden violent onset with fear of death.',
                'relationships' => 'Ars., Bell., Sulph.',
                'is_active' => true,
            ])
            ->assertRedirect(route('admin.medicines.index'));

        Medicine::create([
            'name' => 'Sulphur',
            'abbreviation' => 'sulph.',
            'kingdom' => 'Mineral',
            'thermal_state' => 'Hot',
            'potency' => '200C',
            'form' => 'pills',
            'is_active' => true,
        ]);

        $this->actingAs($this->authorizedUser)
            ->get(route('admin.medicines.index', ['kingdom' => 'Plant', 'thermal_state' => 'Chilly']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Medicines/Index')
                ->has('medicines.data', 1)
                ->where('medicines.data.0.abbreviation', 'acon.')
                ->where('filters.kingdom', 'Plant')
            );

        $this->actingAs($this->authorizedUser)
            ->get(route('admin.medicines.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('filters.search', null)
                ->where('filters.kingdom', null)
            );
    }

    public function test_radar_seeders_and_repertory_suggestions_work_end_to_end(): void
    {
        $this->seed([
            MedicineSeeder::class,
            SymptomSeeder::class,
            SymptomMedicineMapSeeder::class,
        ]);

        $this->assertGreaterThanOrEqual(340, Medicine::count());
        $this->assertGreaterThanOrEqual(135, Symptom::count());
        $this->assertGreaterThanOrEqual(18, Symptom::distinct('category')->count('category'));
        $this->assertGreaterThanOrEqual(400, SymptomMedicineMap::count());

        Permission::findOrCreate('symptom_medicine_map.create', 'web');
        Permission::findOrCreate('clinical_records.view', 'web');
        Permission::findOrCreate('visits.view', 'web');

        $doctorRole = Role::findOrCreate('RepertoryDoctor', 'web');
        $doctorRole->givePermissionTo(['symptom_medicine_map.create', 'clinical_records.view', 'visits.view']);

        $doctor = User::factory()->create(['is_active' => true, 'must_change_password' => false]);
        $doctor->assignRole($doctorRole);

        $this->actingAs($doctor)
            ->get(route('admin.symptom_medicine_map.create'))
            ->assertOk();

        $symptomIds = Symptom::query()
            ->whereHas('symptomMedicineMaps', fn ($q) => $q->where('is_approved', true))
            ->limit(15)
            ->pluck('id')
            ->all();

        $this->assertCount(15, $symptomIds);

        $this->actingAs($doctor)
            ->getJson(route('admin.visits.suggestions', [
                'symptoms' => $symptomIds,
            ]))
            ->assertOk()
            ->assertJsonStructure([
                '*' => [
                    'medicine_id',
                    'medicine_name',
                    'abbreviation',
                    'kingdom',
                    'miasm',
                    'thermal_state',
                    'cumulative_grade',
                    'matched_symptoms',
                ],
            ]);
    }

    public function test_medicines_and_repertory_routes_degrade_gracefully_before_radar_migrations_run(): void
    {
        Permission::findOrCreate('symptoms.view', 'web');
        Permission::findOrCreate('symptom_medicine_map.create', 'web');

        $superAdminRole = Role::findOrCreate('Super Admin', 'web');
        $superAdminRole->givePermissionTo(['medicines.view', 'symptoms.view', 'symptom_medicine_map.create']);

        $superAdmin = User::factory()->create(['is_active' => true, 'must_change_password' => false]);
        $superAdmin->assignRole($superAdminRole);

        Medicine::create([
            'name' => 'Belladonna',
            'potency' => '30C',
            'form' => 'drops',
            'is_active' => true,
        ]);

        Symptom::create([
            'name_en' => 'Throbbing headache',
            'category' => 'head',
            'is_active' => true,
        ]);

        $this->artisan('migrate:rollback', ['--step' => 2, '--force' => true]);

        try {
            $this->actingAs($superAdmin)
                ->get(route('admin.medicines.index', ['search' => 'Bell', 'kingdom' => 'Plant', 'thermal_state' => 'Hot']))
                ->assertOk()
                ->assertInertia(fn (Assert $page) => $page
                    ->where('systemAlerts.pending_migrations', 2)
                    ->where('kpis.with_keynotes_count', 0)
                );

            $this->actingAs($superAdmin)
                ->get(route('admin.symptoms.index', ['search' => 'Throbbing']))
                ->assertOk();

            $this->actingAs($superAdmin)
                ->get(route('admin.symptom_medicine_map.create'))
                ->assertOk();

            $this->actingAs($superAdmin)
                ->get(route('admin.medicines.export'))
                ->assertOk();
        } finally {
            $this->artisan('migrate', ['--force' => true]);
        }
    }
}
