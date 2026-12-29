<?php

namespace Tests\Feature;

use App\Models\AppointmentRequest;
use App\Models\Doctor;
use App\Models\Invoice;
use App\Models\Medicine;
use App\Models\Patient;
use App\Models\PatientQueueToken;
use App\Models\User;
use App\Models\Visit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class DashboardAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_receives_full_dashboard_access_while_unpermitted_staff_remains_isolated(): void
    {
        $this->createDashboardRecords();
        $superAdmin = $this->userWithPermissions('Super Admin');

        $this->actingAs($superAdmin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Dashboard')
                ->where('access.patients', true)
                ->where('access.visits', true)
                ->where('access.appointments', true)
                ->where('metrics.total_patients', 1)
                ->where('metrics.todays_visits', 1)
                ->where('metrics.pending_requests', 1)
                ->where('recent_requests.0.name', 'Appointment Contact')
                ->where('recent_requests.0.phone', '01700000000'));

        $officeAdmin = $this->userWithPermissions('Office Admin', ['patients.view', 'appointments.view']);

        $this->actingAs($officeAdmin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Dashboard')
                ->where('access.patients', true)
                ->where('access.visits', false)
                ->where('access.appointments', true)
                ->where('metrics.total_patients', 1)
                ->missing('metrics.todays_visits')
                ->where('metrics.pending_requests', 1)
                ->missing('recent_visits')
                ->where('recent_requests.0.name', 'Appointment Contact'));
    }

    public function test_doctor_gets_patient_and_visit_data_but_not_appointment_contacts_without_permission(): void
    {
        $this->createDashboardRecords();
        $doctor = $this->userWithPermissions('Doctor', ['patients.view', 'visits.view']);

        $this->actingAs($doctor)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('access.patients', true)
                ->where('access.visits', true)
                ->where('access.appointments', false)
                ->where('metrics.total_patients', 1)
                ->where('metrics.todays_visits', 1)
                ->where('recent_visits.0.patient.name', 'Dashboard Patient')
                ->where('recent_visits.0.chief_complaint', 'Sensitive clinical complaint')
                ->missing('appointment_status')
                ->missing('recent_requests')
                ->missing('metrics.pending_requests'));
    }

    public function test_visit_permission_does_not_reveal_patient_identity_without_patient_permission(): void
    {
        $this->createDashboardRecords();
        $doctor = $this->userWithPermissions('Doctor', ['visits.view']);

        $this->actingAs($doctor)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('access.patients', false)
                ->where('access.visits', true)
                ->where('recent_visits.0.patient', null)
                ->where('recent_visits.0.chief_complaint', 'Sensitive clinical complaint')
                ->missing('recent_visits.0.patient_id')
                ->missing('metrics.total_patients'));
    }

    public function test_receptionist_gets_patient_and_appointment_data_without_clinical_visit_details(): void
    {
        $this->createDashboardRecords();
        $receptionist = $this->userWithPermissions('Receptionist', ['patients.view', 'appointments.view']);

        $this->actingAs($receptionist)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('access.patients', true)
                ->where('access.visits', false)
                ->where('access.appointments', true)
                ->where('metrics.total_patients', 1)
                ->where('metrics.pending_requests', 1)
                ->where('recent_requests.0.name', 'Appointment Contact')
                ->where('recent_requests.0.phone', '01700000000')
                ->missing('recent_visits')
                ->missing('weekly_visits')
                ->missing('top_medicines')
                ->missing('metrics.todays_visits'));
    }

    public function test_accountant_can_receive_authorized_non_sensitive_metrics_only(): void
    {
        $this->createDashboardRecords();
        Doctor::create(['name' => 'Dashboard Doctor', 'is_active' => true, 'sort_order' => 1]);
        Medicine::create(['name' => 'Dashboard Medicine', 'potency' => '30C', 'form' => 'pills', 'is_active' => true]);
        $accountant = $this->userWithPermissions('Accountant', ['reports.view', 'doctors.view', 'medicines.view']);

        $this->actingAs($accountant)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('access.patients', false)
                ->where('access.visits', false)
                ->where('access.appointments', false)
                ->where('access.doctors', true)
                ->where('access.medicines', true)
                ->where('metrics.active_doctors', 1)
                ->where('metrics.total_medicines', 1)
                ->missing('metrics.total_patients')
                ->missing('metrics.todays_visits')
                ->missing('metrics.pending_requests')
                ->missing('recent_visits')
                ->missing('recent_requests'));
    }

    public function test_user_without_relevant_permissions_cannot_retrieve_protected_dashboard_data(): void
    {
        $this->createDashboardRecords();
        $user = $this->userWithPermissions('Limited Staff', ['reports.view']);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('metrics', [])
                ->where('access.patients', false)
                ->where('access.visits', false)
                ->where('access.appointments', false)
                ->missing('recent_visits')
                ->missing('recent_requests')
                ->missing('recent_patients')
                ->missing('recent_invoices')
                ->missing('live_queue')
                ->missing('upcoming_follow_ups')
                ->missing('doctors_roster')
                ->missing('appointment_status')
                ->missing('weekly_visits')
                ->missing('top_medicines'));
    }

    public function test_queue_and_billing_hide_unmasked_patient_identities_without_patient_permission(): void
    {
        $patient = Patient::factory()->create(['name' => 'Confidential Patient']);
        $doctor = Doctor::create(['name' => 'Dr. Test', 'is_active' => true]);

        PatientQueueToken::factory()->create([
            'patient_id' => $patient->id,
            'patient_name' => 'Confidential Patient',
            'doctor_id' => $doctor->id,
            'status' => 'waiting',
            'token_date' => now()->toDateString(),
        ]);

        Invoice::create([
            'invoice_number' => 'INV-PRIV-001',
            'patient_id' => $patient->id,
            'subtotal' => 200,
            'discount_amount' => 0,
            'tax_amount' => 0,
            'total_amount' => 200,
            'paid_amount' => 200,
            'due_amount' => 0,
            'status' => 'paid',
            'invoice_date' => now()->toDateString(),
        ]);

        $staff = $this->userWithPermissions('Front Desk Limited', ['queue.view', 'billing.view']);

        $this->actingAs($staff)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('access.patients', false)
                ->where('access.queue', true)
                ->where('access.billing', true)
                ->where('live_queue.0.patient_id', null)
                ->where('live_queue.0.patient_name', fn ($val) => $val !== 'Confidential Patient')
                ->where('recent_invoices.0.patient_name', null)
                ->missing('recent_patients')
            );
    }

    public function test_dashboard_launcher_access_flags_match_exact_server_route_permissions(): void
    {
        $receptionist = $this->userWithPermissions('Receptionist', [
            'patients.view',
            'patients.create',
            'queue.view',
            'queue.manage',
            'appointments.view',
            'appointments.create',
        ]);

        $this->actingAs($receptionist)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('access.queue_manage', true)
                ->where('access.patients_create', true)
                ->where('access.appointments_create', true)
                ->where('access.visits_create', false)
                ->where('access.reports_access', false)
                ->where('access.clinic_settings', false)
            );

        $accountant = $this->userWithPermissions('Accountant', [
            'reports.view',
            'billing.view',
            'billing.create',
        ]);

        $this->actingAs($accountant)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('access.billing', true)
                ->where('access.billing_create', true)
                ->where('access.reports', true)
                ->where('access.reports_access', false)
                ->where('access.visits_create', false)
            );

        $superAdmin = $this->userWithPermissions('Super Admin', ['clinic_settings.view']);

        $this->actingAs($superAdmin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('access.clinic_settings', true)
                ->where('access.visits_create', true)
                ->where('access.visits_update', true)
                ->where('access.inventory', true)
                ->where('access.inventory_create', true)
                ->where('access.reports_access', true)
            );

        $settingsAssistant = $this->userWithPermissions('Settings Assistant', ['clinic_settings.view', 'doctors.view']);

        $this->actingAs($settingsAssistant)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('access.clinic_settings', false)
                ->where('access.doctors', true)
                ->where('access.visits_create', false)
                ->where('access.visits_update', false)
                ->where('access.inventory', false)
                ->where('access.inventory_create', false)
                ->where('access.reports_access', false)
            );

        $pharmacist = $this->userWithPermissions('Pharmacist', ['inventory.view', 'inventory.create', 'medicines.view']);

        $this->actingAs($pharmacist)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('access.inventory', true)
                ->where('access.inventory_create', true)
                ->where('access.medicines', true)
                ->where('access.visits_create', false)
            );
    }

    /** @param array<int, string> $permissions */
    private function userWithPermissions(string $roleName, array $permissions = []): User
    {
        $role = Role::firstOrCreate(['name' => $roleName]);

        if ($roleName === 'Doctor' && in_array('visits.view', $permissions, true)) {
            $permissions[] = 'clinical_records.view';
        }

        foreach ($permissions as $permissionName) {
            $permission = Permission::firstOrCreate(['name' => $permissionName, 'guard_name' => 'web']);
            $role->givePermissionTo($permission);
        }

        $user = User::factory()->create(['is_active' => true, 'must_change_password' => false]);
        $user->assignRole($role);

        return $user;
    }

    private function createDashboardRecords(): void
    {
        $patient = Patient::factory()->create(['name' => 'Dashboard Patient']);

        Visit::factory()->for($patient)->create([
            'visit_date' => now()->toDateString(),
            'chief_complaint' => 'Sensitive clinical complaint',
            'status' => 'finalized',
        ]);

        AppointmentRequest::create([
            'name' => 'Appointment Contact',
            'phone' => '01700000000',
            'preferred_date' => now()->toDateString(),
            'preferred_time' => '10:00:00',
            'status' => 'pending',
        ]);
    }
}
