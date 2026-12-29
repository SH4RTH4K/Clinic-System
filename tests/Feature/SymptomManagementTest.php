<?php

namespace Tests\Feature;

use App\Models\Medicine;
use App\Models\Symptom;
use App\Models\SymptomMedicineMap;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SymptomManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $role = Role::firstOrCreate(['name' => 'Super Admin', 'guard_name' => 'web']);
        $permissions = [
            'symptoms.view',
            'symptoms.create',
            'symptoms.update',
            'symptoms.delete',
            'clinical_records.view',
            'visits.view',
        ];

        foreach ($permissions as $perm) {
            Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
        }
        $role->givePermissionTo($permissions);

        $this->admin = User::factory()->create(['is_active' => true]);
        $this->admin->assignRole('Super Admin');
    }

    public function test_authorized_user_can_view_symptoms_directory_with_kpi_metrics(): void
    {
        $symptom = Symptom::create([
            'name_en' => 'Anxiety with restless tossing',
            'code' => 'MIND-01',
            'name_bn' => 'মৃত্যুভয় ও ছটফটানি',
            'category' => 'mind',
            'modalities' => '< Midnight; > Warmth',
            'is_active' => true,
        ]);

        $medicine = Medicine::create([
            'name' => 'Aconitum Napellus',
            'potency' => '30C',
            'form' => 'drops',
            'is_active' => true,
        ]);

        SymptomMedicineMap::create([
            'symptom_id' => $symptom->id,
            'medicine_id' => $medicine->id,
            'priority' => 1,
            'review_status' => 'approved',
            'is_approved' => true,
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.symptoms.index'));

        $response->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Symptoms/Index')
                ->has('symptoms.data')
                ->has('metrics')
                ->where('metrics.total', 1)
                ->where('metrics.active', 1)
                ->where('metrics.mapped', 1)
                ->where('metrics.unmapped', 0)
            );
    }

    public function test_filtering_symptoms_by_repertory_chapter_and_mapping(): void
    {
        $mindSymptom = Symptom::create([
            'name_en' => 'Restlessness',
            'code' => 'MIND-01',
            'category' => 'mind',
            'is_active' => true,
        ]);

        $stomachSymptom = Symptom::create([
            'name_en' => 'Thirst for cold water',
            'code' => 'DIG-01',
            'category' => 'digestion',
            'is_active' => true,
        ]);

        $medicine = Medicine::create([
            'name' => 'Bryonia Alba',
            'potency' => '200C',
            'form' => 'drops',
            'is_active' => true,
        ]);

        SymptomMedicineMap::create([
            'symptom_id' => $stomachSymptom->id,
            'medicine_id' => $medicine->id,
            'priority' => 1,
            'review_status' => 'approved',
            'is_approved' => true,
        ]);

        // Filter by Chapter
        $chapResponse = $this->actingAs($this->admin)->get(route('admin.symptoms.index', ['category' => 'mind']));
        $chapResponse->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('symptoms.data', 1)
                ->where('symptoms.data.0.code', 'MIND-01')
            );

        // Filter by Mapped Status
        $mappedResponse = $this->actingAs($this->admin)->get(route('admin.symptoms.index', ['mapped' => 'mapped']));
        $mappedResponse->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('symptoms.data', 1)
                ->where('symptoms.data.0.code', 'DIG-01')
            );
    }

    public function test_debounced_search_matches_english_bengali_and_modalities(): void
    {
        Symptom::create([
            'name_en' => 'Throbbing congestive headache',
            'code' => 'HEAD-01',
            'name_bn' => 'দপদপানি মাথাব্যথা',
            'category' => 'head',
            'modalities' => '< Light and noise; > Dark room',
            'is_active' => true,
        ]);

        // Search by English Name
        $enResponse = $this->actingAs($this->admin)->get(route('admin.symptoms.index', ['search' => 'Throbbing']));
        $enResponse->assertOk()
            ->assertInertia(fn ($page) => $page->has('symptoms.data', 1));

        // Search by Bengali Name
        $bnResponse = $this->actingAs($this->admin)->get(route('admin.symptoms.index', ['search' => 'দপদপানি']));
        $bnResponse->assertOk()
            ->assertInertia(fn ($page) => $page->has('symptoms.data', 1));

        // Search by Modalities
        $modResponse = $this->actingAs($this->admin)->get(route('admin.symptoms.index', ['search' => 'Dark room']));
        $modResponse->assertOk()
            ->assertInertia(fn ($page) => $page->has('symptoms.data', 1));
    }

    public function test_authorized_user_can_access_create_form(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.symptoms.create'));

        $response->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Symptoms/Create')
            );
    }

    public function test_authorized_user_can_create_symptom_rubric_with_modalities(): void
    {
        $payload = [
            'name_en' => 'Early morning diarrhea at 5 AM',
            'code' => 'ABD-02',
            'name_bn' => 'ভোরবেলা বিছানা ত্যাগে বাধ্যকারী ডায়রিয়া',
            'category' => 'abdomen_stool',
            'modalities' => '< 5 AM, warmth of bed; > Dry warm weather',
            'is_active' => true,
        ];

        $response = $this->actingAs($this->admin)
            ->post(route('admin.symptoms.store'), $payload);

        $response->assertRedirect(route('admin.symptoms.index'));

        $this->assertDatabaseHas('symptoms', [
            'name_en' => 'Early morning diarrhea at 5 AM',
            'code' => 'ABD-02',
            'category' => 'abdomen_stool',
        ]);
    }

    public function test_authorized_user_can_edit_and_update_symptom(): void
    {
        $symptom = Symptom::create([
            'name_en' => 'Old Rubric Name',
            'code' => 'OLD-01',
            'category' => 'other',
            'is_active' => true,
        ]);

        $editResponse = $this->actingAs($this->admin)
            ->get(route('admin.symptoms.edit', $symptom->id));

        $editResponse->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Symptoms/Edit')
                ->where('symptom.name_en', 'Old Rubric Name')
            );

        $updateResponse = $this->actingAs($this->admin)
            ->put(route('admin.symptoms.update', $symptom->id), [
                'name_en' => 'Updated Rubric Name',
                'code' => 'NEW-01',
                'name_bn' => 'হালনাগাদ রুব্রিক',
                'category' => 'mind',
                'modalities' => '< Motion; > Rest',
                'is_active' => true,
            ]);

        $updateResponse->assertRedirect(route('admin.symptoms.index'));

        $this->assertDatabaseHas('symptoms', [
            'id' => $symptom->id,
            'name_en' => 'Updated Rubric Name',
            'code' => 'NEW-01',
            'category' => 'mind',
        ]);
    }

    public function test_deactivating_symptom_when_linked_to_mappings(): void
    {
        $symptom = Symptom::create([
            'name_en' => 'Symptom with mappings',
            'code' => 'SYM-01',
            'category' => 'skin',
            'is_active' => true,
        ]);

        $medicine = Medicine::create([
            'name' => 'Sulphur',
            'potency' => '200C',
            'form' => 'drops',
            'is_active' => true,
        ]);

        SymptomMedicineMap::create([
            'symptom_id' => $symptom->id,
            'medicine_id' => $medicine->id,
            'priority' => 1,
            'review_status' => 'approved',
            'is_approved' => true,
        ]);

        $response = $this->actingAs($this->admin)
            ->delete(route('admin.symptoms.destroy', $symptom->id));

        $response->assertRedirect(route('admin.symptoms.index'));
        $this->assertDatabaseHas('symptoms', ['id' => $symptom->id, 'is_active' => false]);
    }

    public function test_unlinked_symptom_is_removed_on_delete(): void
    {
        $symptom = Symptom::create([
            'name_en' => 'Unlinked symptom to delete',
            'code' => 'DEL-01',
            'category' => 'other',
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->admin)
            ->delete(route('admin.symptoms.destroy', $symptom->id));

        $response->assertRedirect(route('admin.symptoms.index'));
        $this->assertDatabaseMissing('symptoms', ['id' => $symptom->id]);
    }

    public function test_repertorization_suggestion_endpoint_returns_ranked_remedies(): void
    {
        $symptom = Symptom::create([
            'name_en' => 'Joint pain better motion',
            'code' => 'EXT-01',
            'category' => 'extremities',
            'is_active' => true,
        ]);

        $rhusTox = Medicine::create([
            'name' => 'Rhus Toxicodendron',
            'potency' => '200C',
            'form' => 'drops',
            'is_active' => true,
        ]);

        SymptomMedicineMap::create([
            'symptom_id' => $symptom->id,
            'medicine_id' => $rhusTox->id,
            'priority' => 1,
            'review_status' => 'approved',
            'is_approved' => true,
        ]);

        $response = $this->actingAs($this->admin)
            ->getJson(route('admin.visits.suggestions', ['symptoms' => [$symptom->id]]));

        $response->assertOk()
            ->assertJsonFragment([
                'medicine_id' => $rhusTox->id,
                'medicine_name' => 'Rhus Toxicodendron',
                'reference_match_count' => 1,
                'best_priority' => 1,
            ]);
    }

    public function test_unauthorized_user_without_permission_is_forbidden(): void
    {
        $unauthorized = User::factory()->create(['is_active' => true]);

        $response = $this->actingAs($unauthorized)
            ->post(route('admin.symptoms.store'), [
                'name_en' => 'Forbidden Rubric',
            ]);

        $response->assertForbidden();
    }

    public function test_repertorization_ranks_higher_grade_and_cumulative_score_first_with_radar_metadata(): void
    {
        $symptom = Symptom::create([
            'name_en' => 'Fear of death with restlessness',
            'code' => 'MIND-01',
            'rubric_path' => 'MIND > FEAR > death, of',
            'repertory_source' => 'Synthesis 8.1 / Kent',
            'category' => 'mind',
            'is_active' => true,
        ]);

        $ordinary = Medicine::create([
            'name' => 'Rhus Toxicodendron',
            'abbreviation' => 'rhus-t.',
            'potency' => '30C',
            'form' => 'drops',
            'is_active' => true,
        ]);

        $keynote = Medicine::create([
            'name' => 'Aconitum Napellus',
            'abbreviation' => 'acon.',
            'common_name' => 'Monkshood',
            'kingdom' => 'Plant',
            'thermal_state' => 'Chilly',
            'keynotes' => 'Sudden panic and fear of death.',
            'relationships' => 'Ars., Bell.',
            'potency' => '30C',
            'form' => 'drops',
            'is_active' => true,
        ]);

        SymptomMedicineMap::create([
            'symptom_id' => $symptom->id,
            'medicine_id' => $ordinary->id,
            'priority' => 1,
            'review_status' => 'approved',
            'is_approved' => true,
        ]);

        SymptomMedicineMap::create([
            'symptom_id' => $symptom->id,
            'medicine_id' => $keynote->id,
            'priority' => 4,
            'note' => 'Primary acute keynote.',
            'review_status' => 'approved',
            'is_approved' => true,
        ]);

        $this->actingAs($this->admin)
            ->getJson(route('admin.visits.suggestions', ['symptoms' => [$symptom->id]]))
            ->assertOk()
            ->assertJsonPath('0.medicine_id', $keynote->id)
            ->assertJsonPath('0.abbreviation', 'acon.')
            ->assertJsonPath('0.cumulative_grade', 4)
            ->assertJsonPath('0.best_priority', 4)
            ->assertJsonPath('0.matched_symptoms.0.grade', 4)
            ->assertJsonPath('1.medicine_id', $ordinary->id);
    }

    public function test_doctor_can_inspect_full_rubric_details_and_mapped_remedies_before_marking(): void
    {
        Permission::firstOrCreate(['name' => 'symptom_medicine_map.view', 'guard_name' => 'web']);
        Permission::firstOrCreate(['name' => 'visits.create', 'guard_name' => 'web']);

        $doctorRole = Role::firstOrCreate(['name' => 'Doctor', 'guard_name' => 'web']);
        $doctorRole->syncPermissions(['visits.view', 'visits.create', 'clinical_records.view', 'symptoms.view']);

        $doctor = User::factory()->create(['is_active' => true]);
        $doctor->assignRole($doctorRole);

        $symptom = Symptom::create([
            'name_en' => 'Acute follicular tonsillitis with dark-red swollen throat, stitching pain to ear',
            'code' => 'THR-01',
            'rubric_path' => 'THROAT > INFLAMMATION > tonsils > stitching extending to ear',
            'repertory_source' => 'Synthesis 9.1 / RADAR',
            'name_bn' => 'তীব্র টনসিল প্রদাহ, গলা গাঢ় লাল ও ফোলা, কানে খোঁচা ব্যথা',
            'category' => 'mouth_throat',
            'modalities' => '< Cold drinks, swallowing; > Warm liquids',
            'cross_references' => 'THROAT > PAIN > ear, extending to',
            'is_active' => true,
        ]);

        $keynote = Medicine::create([
            'name' => 'Phytolacca Decandra',
            'abbreviation' => 'phyt.',
            'potency' => '30C',
            'form' => 'drops',
            'kingdom' => 'Plant',
            'thermal_state' => 'Chilly',
            'is_active' => true,
        ]);

        $moderate = Medicine::create([
            'name' => 'Mercurius Solubilis',
            'abbreviation' => 'merc.',
            'potency' => '200C',
            'form' => 'drops',
            'kingdom' => 'Mineral',
            'thermal_state' => 'Ambitendent',
            'is_active' => true,
        ]);

        $draftOnly = Medicine::create([
            'name' => 'Hepar Sulphuris',
            'abbreviation' => 'hep.',
            'potency' => '30C',
            'form' => 'drops',
            'is_active' => true,
        ]);

        SymptomMedicineMap::create([
            'symptom_id' => $symptom->id,
            'medicine_id' => $moderate->id,
            'priority' => 2,
            'note' => 'Offensive saliva with moist tongue.',
            'review_status' => 'approved',
            'is_approved' => true,
        ]);

        SymptomMedicineMap::create([
            'symptom_id' => $symptom->id,
            'medicine_id' => $keynote->id,
            'priority' => 4,
            'note' => 'Dark red uvula, pain shoots to ear on swallowing.',
            'source_title' => 'Boericke Materia Medica',
            'review_status' => 'approved',
            'is_approved' => true,
        ]);

        SymptomMedicineMap::create([
            'symptom_id' => $symptom->id,
            'medicine_id' => $draftOnly->id,
            'priority' => 3,
            'note' => 'Unreviewed fishbone sensation draft.',
            'review_status' => 'draft',
            'is_approved' => false,
        ]);

        $this->actingAs($doctor)
            ->getJson(route('admin.visits.symptom_details', $symptom))
            ->assertOk()
            ->assertJsonPath('symptom.code', 'THR-01')
            ->assertJsonPath('symptom.rubric_path', 'THROAT > INFLAMMATION > tonsils > stitching extending to ear')
            ->assertJsonPath('symptom.cross_references', 'THROAT > PAIN > ear, extending to')
            ->assertJsonPath('symptom.approved_medicines_count', 2)
            ->assertJsonCount(2, 'mapped_remedies')
            ->assertJsonPath('mapped_remedies.0.medicine_id', $keynote->id)
            ->assertJsonPath('mapped_remedies.0.grade', 4)
            ->assertJsonPath('mapped_remedies.1.medicine_id', $moderate->id)
            ->assertJsonPath('mapped_remedies.1.grade', 2)
            ->assertJsonCount(0, 'pending_mappings');

        $this->admin->givePermissionTo('symptom_medicine_map.view');

        $this->actingAs($this->admin)
            ->getJson(route('admin.visits.symptom_details', $symptom))
            ->assertOk()
            ->assertJsonCount(1, 'pending_mappings')
            ->assertJsonPath('pending_mappings.0.medicine_id', $draftOnly->id)
            ->assertJsonPath('pending_mappings.0.review_status', 'draft');
    }

    public function test_visits_create_shares_approved_medicines_count_for_rubric_cards(): void
    {
        Permission::firstOrCreate(['name' => 'visits.create', 'guard_name' => 'web']);
        $this->admin->givePermissionTo('visits.create');

        $symptom = Symptom::create([
            'name_en' => 'Spongy bleeding gums',
            'code' => 'MTH-01',
            'category' => 'mouth_throat',
            'is_active' => true,
        ]);

        $approvedMed = Medicine::create(['name' => 'Kreosotum', 'potency' => '30C', 'form' => 'drops', 'is_active' => true]);
        $draftMed = Medicine::create(['name' => 'Nitric Acid', 'potency' => '30C', 'form' => 'drops', 'is_active' => true]);

        SymptomMedicineMap::create([
            'symptom_id' => $symptom->id,
            'medicine_id' => $approvedMed->id,
            'priority' => 3,
            'review_status' => 'approved',
            'is_approved' => true,
        ]);
        SymptomMedicineMap::create([
            'symptom_id' => $symptom->id,
            'medicine_id' => $draftMed->id,
            'priority' => 2,
            'review_status' => 'draft',
            'is_approved' => false,
        ]);

        $this->actingAs($this->admin)
            ->get(route('admin.visits.create'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Visits/Create')
                ->where('symptoms.0.id', $symptom->id)
                ->where('symptoms.0.approved_medicines_count', 1)
            );
    }

    public function test_consultation_inline_rubric_and_mapping_management_enforces_rbac_and_draft_governance(): void
    {
        Permission::firstOrCreate(['name' => 'visits.create', 'guard_name' => 'web']);
        Permission::firstOrCreate(['name' => 'symptom_medicine_map.create', 'guard_name' => 'web']);

        $doctorRole = Role::firstOrCreate(['name' => 'Doctor', 'guard_name' => 'web']);
        $doctorRole->syncPermissions(['visits.view', 'visits.create', 'clinical_records.view', 'symptoms.view']);

        $doctor = User::factory()->create(['is_active' => true]);
        $doctor->assignRole($doctorRole);

        $existing = Symptom::create([
            'name_en' => 'Original Rubric',
            'code' => 'MTH-09',
            'category' => 'mouth_throat',
            'is_active' => true,
        ]);
        $medicine = Medicine::create(['name' => 'Merc Sol', 'potency' => '30C', 'form' => 'drops', 'is_active' => true]);

        $this->actingAs($doctor)
            ->postJson(route('admin.visits.symptoms.store'), ['name_en' => 'Blocked Rubric'])
            ->assertForbidden();

        $this->actingAs($doctor)
            ->putJson(route('admin.visits.symptoms.update', $existing), ['name_en' => 'Blocked Edit'])
            ->assertForbidden();

        $this->actingAs($doctor)
            ->postJson(route('admin.visits.symptom_maps.store'), [
                'symptom_id' => $existing->id,
                'medicine_id' => $medicine->id,
                'priority' => 3,
            ])
            ->assertForbidden();

        $this->admin->givePermissionTo('symptom_medicine_map.create');

        $created = $this->actingAs($this->admin)
            ->postJson(route('admin.visits.symptoms.store'), [
                'name_en' => 'Inline Consultation Rubric',
                'code' => 'THR-99',
                'category' => 'mouth_throat',
                'rubric_path' => 'THROAT > PAIN > inline test',
                'modalities' => '< Cold air; > Warm tea',
            ])
            ->assertCreated()
            ->assertJsonPath('symptom.code', 'THR-99')
            ->assertJsonPath('symptom.approved_medicines_count', 0);

        $symptomId = $created->json('symptom.id');

        $this->actingAs($this->admin)
            ->putJson(route('admin.visits.symptoms.update', $symptomId), [
                'name_en' => 'Updated Inline Consultation Rubric',
                'code' => 'THR-99',
                'category' => 'mouth_throat',
                'is_active' => true,
            ])
            ->assertOk()
            ->assertJsonPath('symptom.name_en', 'Updated Inline Consultation Rubric');

        $this->actingAs($this->admin)
            ->postJson(route('admin.visits.symptom_maps.store'), [
                'symptom_id' => $symptomId,
                'medicine_id' => $medicine->id,
                'priority' => 4,
                'note' => 'Inline proposed keynote.',
                'source_title' => 'Kent Repertory',
            ])
            ->assertCreated()
            ->assertJsonPath('mapping.review_status', 'draft')
            ->assertJsonPath('mapping.grade', 4);

        $this->assertDatabaseHas('symptom_medicine_map', [
            'symptom_id' => $symptomId,
            'medicine_id' => $medicine->id,
            'review_status' => 'draft',
            'is_approved' => false,
        ]);

        // Governance invariant: draft mapping must NOT surface in CDSS suggestions
        $this->actingAs($this->admin)
            ->getJson(route('admin.visits.suggestions', ['symptoms' => [$symptomId]]))
            ->assertOk()
            ->assertExactJson([]);

        // Duplicate (symptom_id, medicine_id) must be rejected cleanly
        $this->actingAs($this->admin)
            ->postJson(route('admin.visits.symptom_maps.store'), [
                'symptom_id' => $symptomId,
                'medicine_id' => $medicine->id,
                'priority' => 3,
            ])
            ->assertUnprocessable();
    }
}
