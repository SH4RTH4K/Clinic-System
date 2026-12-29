<?php

namespace Tests\Feature;

use App\Models\Doctor;
use App\Models\Medicine;
use App\Models\Patient;
use App\Models\Symptom;
use App\Models\SymptomMedicineMap;
use App\Models\User;
use App\Models\Visit;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class DoctorDefaultPermissionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeded_doctor_receives_care_permissions_without_delete_or_approval_authority(): void
    {
        $this->seedApplicationDefaults();

        $doctor = Role::query()->where('name', 'Doctor')->firstOrFail();

        foreach ([
            'patients.view', 'patients.create', 'patients.update',
            'visits.view', 'visits.create', 'visits.update',
            'medicines.view',
            'symptoms.view',
            'symptom_medicine_map.view',
        ] as $permissionName) {
            $this->assertTrue($doctor->hasPermissionTo($permissionName), "Expected {$permissionName} for the Doctor role.");
        }

        foreach ([
            'patients.delete', 'visits.delete', 'medicines.delete', 'symptoms.delete',
            'medicines.create', 'medicines.update',
            'symptoms.create', 'symptoms.update',
            'symptom_medicine_map.create', 'symptom_medicine_map.update', 'symptom_medicine_map.delete',
            'visits.finalize', 'visits.cancel', 'visits.cancel_other', 'symptom_medicine_map.review',
        ] as $permissionName) {
            $this->assertFalse($doctor->hasPermissionTo($permissionName), "Unexpected {$permissionName} grant on the Doctor role.");
        }

        $superAdmin = Role::query()->where('name', 'Super Admin')->firstOrFail();
        foreach (Permission::query()->where('guard_name', 'web')->pluck('name') as $permissionName) {
            $this->assertTrue($superAdmin->hasPermissionTo($permissionName), "Expected {$permissionName} for the Super Admin role.");
        }

        $superAdminUser = User::query()->where('username', 'superadmin')->firstOrFail();
        $superAdminUser->update(['is_active' => true, 'must_change_password' => false]);
        foreach (Permission::query()->where('guard_name', 'web')->pluck('name') as $permissionName) {
            $this->assertTrue($superAdminUser->can($permissionName), "Expected {$permissionName} capability for active Super Admin.");
        }
    }

    public function test_super_admin_can_open_visit_workflow_and_finalize_with_selected_active_doctor(): void
    {
        $this->withoutVite();
        $this->seedApplicationDefaults();

        $superAdmin = User::query()->where('username', 'superadmin')->firstOrFail();
        $superAdmin->update(['must_change_password' => false]);
        $patient = Patient::factory()->create();

        $this->actingAs($superAdmin)
            ->get(route('admin.visits.index'))
            ->assertOk();

        $this->actingAs($superAdmin)
            ->get(route('admin.visits.create'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('responsibleDoctor', null)
                ->where('canSelectDoctor', true)
                ->where('doctors', [])
                ->where('canFinalize', false));

        $visitPayload = [
            'patient_id' => $patient->id,
            'visit_date' => now()->toDateString(),
            'chief_complaint' => 'Synthetic Super Admin visit draft',
        ];

        $this->actingAs($superAdmin)
            ->post(route('admin.visits.finalize'), $visitPayload)
            ->assertSessionHasErrors('doctor_id');

        $this->assertDatabaseCount('visits', 0);

        $activeDoctor = Doctor::query()->create([
            'name' => 'Dr. Super Admin Prescriber',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $this->actingAs($superAdmin)
            ->get(route('admin.visits.create'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('canSelectDoctor', true)
                ->where('initialDoctorId', $activeDoctor->id)
                ->where('canFinalize', true));

        $this->actingAs($superAdmin)
            ->post(route('admin.visits.finalize'), [
                ...$visitPayload,
                'doctor_id' => $activeDoctor->id,
            ])
            ->assertRedirect(route('admin.visits.index'));

        $this->assertDatabaseHas('visits', [
            'patient_id' => $patient->id,
            'doctor_id' => $activeDoctor->id,
            'status' => 'finalized',
        ]);
    }

    public function test_super_admin_can_open_catalog_and_symptom_map_create_forms(): void
    {
        $this->withoutVite();
        $this->seedApplicationDefaults();

        $superAdmin = User::query()->where('username', 'superadmin')->firstOrFail();
        $superAdmin->update(['must_change_password' => false]);

        foreach ([
            'admin.medicines.create',
            'admin.symptoms.create',
            'admin.symptom_medicine_map.create',
        ] as $routeName) {
            $this->actingAs($superAdmin)
                ->get(route($routeName))
                ->assertOk();
        }
    }

    public function test_existing_super_admin_role_receives_applicable_web_permissions_idempotently(): void
    {
        $superAdmin = Role::query()->create(['name' => 'Super Admin', 'guard_name' => 'web']);
        $doctor = Role::query()->create(['name' => 'Doctor', 'guard_name' => 'web']);
        $superAdminPermission = Permission::query()->firstOrCreate(['name' => 'visits.finalize', 'guard_name' => 'web']);
        $catalogPermission = Permission::query()->firstOrCreate(['name' => 'medicines.create', 'guard_name' => 'web']);
        $otherGuardPermission = Permission::query()->create(['name' => 'other.guard.permission', 'guard_name' => 'api']);
        $doctor->givePermissionTo($catalogPermission);

        $migration = require database_path('migrations/2026_11_07_090000_grant_super_admin_feature_permissions.php');
        $migration->up();
        $migration->up();

        $this->assertTrue($superAdmin->fresh()->hasPermissionTo($superAdminPermission));
        $this->assertTrue($superAdmin->fresh()->hasPermissionTo($catalogPermission));
        foreach (['visits.cancel_other', 'symptom_medicine_map.review'] as $restrictedPermissionName) {
            $restrictedPermission = Permission::query()->firstOrCreate([
                'name' => $restrictedPermissionName,
                'guard_name' => 'web',
            ]);
            $this->assertSame(0, DB::table('role_has_permissions')
                ->where('role_id', $superAdmin->id)
                ->where('permission_id', $restrictedPermission->id)
                ->count());
        }
        $this->assertSame(0, DB::table('role_has_permissions')
            ->where('role_id', $superAdmin->id)
            ->where('permission_id', $otherGuardPermission->id)
            ->count());
        $this->assertTrue($doctor->fresh()->hasPermissionTo($catalogPermission));
        $this->assertSame(1, DB::table('role_has_permissions')
            ->where('role_id', $superAdmin->id)
            ->where('permission_id', $superAdminPermission->id)
            ->count());
    }

    public function test_default_doctor_cannot_delete_patients_visits_medicines_symptoms_or_mappings(): void
    {
        $this->seedApplicationDefaults();
        $doctor = User::factory()->create(['must_change_password' => false]);
        $doctor->assignRole('Doctor');
        $this->assertTrue($doctor->can('clinical_records.view'));
        $this->assertTrue($doctor->can('visits.view'));

        $patient = Patient::factory()->create();
        $visit = Visit::factory()->create(['patient_id' => $patient->id, 'status' => 'draft']);
        $medicine = Medicine::query()->create([
            'name' => 'Synthetic least privilege medicine',
            'potency' => 'synthetic',
            'form' => 'drops',
            'is_active' => true,
        ]);
        $symptom = Symptom::query()->create([
            'name_en' => 'Synthetic least privilege symptom',
            'is_active' => true,
        ]);
        $mapping = SymptomMedicineMap::query()->create([
            'symptom_id' => $symptom->id,
            'medicine_id' => $medicine->id,
            'priority' => 1,
            'is_approved' => false,
            'review_status' => 'draft',
        ]);

        $this->actingAs($doctor)
            ->delete(route('admin.patients.destroy', $patient))
            ->assertForbidden();
        $this->actingAs($doctor)
            ->delete(route('admin.visits.destroy', $visit))
            ->assertForbidden();
        $this->actingAs($doctor)
            ->delete(route('admin.medicines.destroy', $medicine))
            ->assertForbidden();
        $this->actingAs($doctor)
            ->delete(route('admin.symptoms.destroy', $symptom))
            ->assertForbidden();
        $this->actingAs($doctor)
            ->delete(route('admin.symptom_medicine_map.destroy', $mapping))
            ->assertForbidden();

        $this->actingAs($doctor)
            ->post(route('admin.medicines.store'), [
                'name' => 'Unauthorized synthetic medicine',
                'potency' => '30C',
                'form' => 'drops',
            ])
            ->assertForbidden();
        $this->actingAs($doctor)
            ->put(route('admin.medicines.update', $medicine), [
                'name' => 'Changed synthetic medicine',
                'potency' => $medicine->potency,
                'form' => $medicine->form,
            ])
            ->assertForbidden();
        $this->actingAs($doctor)
            ->post(route('admin.symptoms.store'), ['name_en' => 'Unauthorized synthetic symptom'])
            ->assertForbidden();
        $this->actingAs($doctor)
            ->put(route('admin.symptoms.update', $symptom), ['name_en' => 'Changed synthetic symptom'])
            ->assertForbidden();
        $this->actingAs($doctor)
            ->post(route('admin.symptom_medicine_map.store'), [
                'symptom_id' => $symptom->id,
                'medicine_id' => $medicine->id,
                'priority' => 2,
            ])
            ->assertForbidden();
        $this->actingAs($doctor)
            ->put(route('admin.symptom_medicine_map.update', $mapping), [
                'symptom_id' => $symptom->id,
                'medicine_id' => $medicine->id,
                'priority' => 2,
            ])
            ->assertForbidden();
        $this->actingAs($doctor)
            ->post(route('admin.symptom_medicine_map.review', $mapping), [
                'decision' => 'approved',
                'review_acknowledged' => true,
            ])
            ->assertForbidden();

        $this->assertModelExists($patient);
        $this->assertModelExists($visit);
        $this->assertModelExists($medicine);
        $this->assertModelExists($symptom);
        $this->assertModelExists($mapping);
        $this->assertSame('Synthetic least privilege medicine', $medicine->fresh()->name);
        $this->assertSame('Synthetic least privilege symptom', $symptom->fresh()->name_en);
        $this->assertDatabaseHas('medicines', ['id' => $medicine->id]);
        $this->assertDatabaseHas('symptoms', ['id' => $symptom->id]);
        $this->assertDatabaseHas('symptom_medicine_map', ['id' => $mapping->id]);
    }

    public function test_doctor_can_view_approved_reference_suggestions_without_creating_prescriptions(): void
    {
        $this->seedApplicationDefaults();
        $doctor = User::factory()->create(['must_change_password' => false]);
        $doctor->assignRole('Doctor');
        $this->assertTrue($doctor->can('clinical_records.view'));
        $this->assertTrue($doctor->can('visits.view'));
        $medicine = Medicine::query()->create([
            'name' => 'Synthetic approved reference medicine',
            'potency' => '30C',
            'form' => 'drops',
            'is_active' => true,
        ]);
        $symptom = Symptom::query()->create([
            'name_en' => 'Synthetic approved reference symptom',
            'is_active' => true,
        ]);
        SymptomMedicineMap::query()->create([
            'symptom_id' => $symptom->id,
            'medicine_id' => $medicine->id,
            'priority' => 1,
            'is_approved' => true,
            'review_status' => 'approved',
            'source_title' => 'Synthetic documented source',
        ]);

        $this->actingAs($doctor)
            ->getJson(route('admin.visits.suggestions', ['symptoms' => [$symptom->id]]))
            ->assertOk()
            ->assertJsonPath('0.medicine_id', $medicine->id);

        $this->assertDatabaseCount('visits', 0);
        $this->assertDatabaseCount('prescription_items', 0);
    }

    public function test_explicit_specialist_permissions_allow_catalog_maintenance_and_review(): void
    {
        $this->seedApplicationDefaults();

        $medicineManager = $this->userForRoleWithPermissions('Medicine Manager', ['medicines.create', 'medicines.update']);
        $symptomEditor = $this->userForRoleWithPermissions('Symptom Editor', ['symptoms.create', 'symptoms.update']);
        $referenceEditor = $this->userForRoleWithPermissions('Reference Editor', ['symptom_medicine_map.create', 'symptom_medicine_map.update']);
        $reviewer = $this->userForRoleWithPermissions('Clinical Reviewer', ['symptom_medicine_map.review']);

        $this->actingAs($medicineManager)->post(route('admin.medicines.store'), [
            'name' => 'Managed synthetic medicine',
            'potency' => '30C',
            'form' => 'drops',
        ])->assertRedirect(route('admin.medicines.index'));
        $medicine = Medicine::query()->firstOrFail();
        $this->actingAs($medicineManager)->put(route('admin.medicines.update', $medicine), [
            'name' => 'Updated managed synthetic medicine',
            'potency' => '30C',
            'form' => 'drops',
        ])->assertRedirect(route('admin.medicines.index'));

        $this->actingAs($symptomEditor)->post(route('admin.symptoms.store'), [
            'name_en' => 'Managed synthetic symptom',
        ])->assertRedirect(route('admin.symptoms.index'));
        $symptom = Symptom::query()->firstOrFail();
        $this->actingAs($symptomEditor)->put(route('admin.symptoms.update', $symptom), [
            'name_en' => 'Updated managed synthetic symptom',
        ])->assertRedirect(route('admin.symptoms.index'));

        $this->actingAs($referenceEditor)->post(route('admin.symptom_medicine_map.store'), [
            'symptom_id' => $symptom->id,
            'medicine_id' => $medicine->id,
            'priority' => 1,
            'source_title' => 'Synthetic review source',
        ])->assertRedirect();
        $mapping = SymptomMedicineMap::query()->firstOrFail();
        $this->actingAs($referenceEditor)->put(route('admin.symptom_medicine_map.update', $mapping), [
            'symptom_id' => $symptom->id,
            'medicine_id' => $medicine->id,
            'priority' => 2,
            'source_title' => 'Synthetic review source',
        ])->assertRedirect();
        $mapping->update(['review_status' => 'pending_review']);

        $this->actingAs($reviewer)->post(route('admin.symptom_medicine_map.review', $mapping), [
            'decision' => 'approved',
            'review_acknowledged' => true,
        ])->assertRedirect();

        $this->assertSame('approved', $mapping->fresh()->review_status);
        $this->assertSame('Updated managed synthetic medicine', $medicine->fresh()->name);
        $this->assertSame('Updated managed synthetic symptom', $symptom->fresh()->name_en);
    }

    public function test_reseeding_default_permissions_does_not_revoke_existing_role_grants(): void
    {
        $doctorRole = Role::firstOrCreate(['name' => 'Doctor', 'guard_name' => 'web']);
        $deletePermission = Permission::firstOrCreate(['name' => 'patients.delete', 'guard_name' => 'web']);
        $doctorRole->givePermissionTo($deletePermission);
        $catalogPermission = Permission::firstOrCreate(['name' => 'medicines.create', 'guard_name' => 'web']);
        $doctorRole->givePermissionTo($catalogPermission);
        $user = User::factory()->create(['must_change_password' => false]);
        $user->assignRole($doctorRole);

        $this->seedApplicationDefaults();

        $this->assertTrue($doctorRole->fresh()->hasPermissionTo($deletePermission));
        $this->assertTrue($doctorRole->fresh()->hasPermissionTo($catalogPermission));
        $this->assertTrue($user->fresh()->hasRole('Doctor'));
        $this->assertTrue($user->fresh()->can('patients.delete'));
    }

    private function seedApplicationDefaults(): void
    {
        $previousPassword = getenv('SEED_ADMIN_PASSWORD');
        putenv('SEED_ADMIN_PASSWORD=synthetic-test-seed-password');

        try {
            $this->seed(DatabaseSeeder::class);
        } finally {
            if ($previousPassword === false) {
                putenv('SEED_ADMIN_PASSWORD');
            } else {
                putenv('SEED_ADMIN_PASSWORD='.$previousPassword);
            }
        }
    }

    /**
     * @param  array<int, string>  $permissions
     */
    private function userForRoleWithPermissions(string $roleName, array $permissions): User
    {
        $role = Role::query()->create(['name' => $roleName, 'guard_name' => 'web']);
        $role->givePermissionTo($permissions);
        $user = User::factory()->create(['must_change_password' => false]);
        $user->assignRole($role);

        return $user;
    }
}
