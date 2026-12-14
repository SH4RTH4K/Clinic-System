<?php

namespace Tests\Feature;

use App\Models\AppointmentRequest;
use App\Models\ClinicSetting;
use App\Models\Doctor;
use App\Models\Invoice;
use App\Models\Medicine;
use App\Models\Patient;
use App\Models\PatientQueueToken;
use App\Models\Payment;
use App\Models\Pharmaceutical;
use App\Models\PrescriptionItem;
use App\Models\User;
use App\Models\Visit;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ExecutiveDashboardTest extends TestCase
{
    use RefreshDatabase;

    private function setupPermissions(): void
    {
        $permissions = [
            'clinical_records.view',
            'visits.view',
            'visits.create',
            'patients.view',
            'appointments.view',
            'medicines.view',
            'pharmaceuticals.view',
            'doctors.view',
            'queue.view',
            'queue.manage',
            'billing.view',
            'reports.view',
        ];

        foreach ($permissions as $name) {
            Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
        }
    }

    private function createExecutiveUser(array $perms = []): User
    {
        $this->setupPermissions();
        $user = User::factory()->create();
        $role = Role::firstOrCreate(['name' => 'Executive Role', 'guard_name' => 'web']);
        $role->syncPermissions($perms);
        $user->assignRole($role);

        return $user;
    }

    public function test_dashboard_provides_six_tile_kpis_and_practice_metadata_for_authorized_staff(): void
    {
        ClinicSetting::create([
            'clinic_name_en' => 'Apex Healthcare',
            'clinic_name_bn' => 'এপেক্স হেলথকেয়ার',
            'practice_type' => 'dual',
            'doctor_name' => 'Dr. Rahman',
            'doctor_credentials' => 'MBBS, BHMS',
            'address' => 'Dhaka, Bangladesh',
            'phone' => '01711111111',
        ]);

        $doctorUser = User::factory()->create();
        $doctor = Doctor::create([
            'user_id' => $doctorUser->id,
            'name' => 'Dr. Rahman',
            'specialization' => 'Homeopathy & General',
            'is_active' => true,
        ]);

        $patient = Patient::factory()->create(['name' => 'Rahim Uddin']);

        // Queue Token
        PatientQueueToken::factory()->create([
            'patient_id' => $patient->id,
            'doctor_id' => $doctor->id,
            'status' => 'waiting',
            'created_at' => Carbon::today()->setHour(10),
        ]);

        $user = $this->createExecutiveUser([
            'clinical_records.view',
            'visits.view',
            'patients.view',
            'appointments.view',
            'queue.view',
            'billing.view',
            'reports.view',
        ]);

        // Invoice
        Invoice::create([
            'invoice_number' => 'INV-2026-0001',
            'patient_id' => $patient->id,
            'subtotal' => 1000,
            'discount_amount' => 100,
            'tax_amount' => 0,
            'total_amount' => 900,
            'paid_amount' => 500,
            'due_amount' => 400,
            'status' => 'partially_paid',
            'invoice_date' => Carbon::today()->toDateString(),
            'created_by' => $user->id,
        ]);

        // Visit
        Visit::factory()->for($patient)->create([
            'doctor_id' => $doctor->id,
            'visit_date' => Carbon::today()->toDateString(),
            'chief_complaint' => 'Chronic Migraine',
            'status' => 'finalized',
        ]);

        // Pending Appointment Request
        AppointmentRequest::create([
            'name' => 'Karim Ahmed',
            'phone' => '01822222222',
            'status' => 'pending',
            'request_date' => Carbon::today(),
            'notes' => 'Headache and fever',
        ]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Dashboard')
                ->where('practice_type', 'dual')
                ->where('clinic_name', 'Apex Healthcare')
                ->where('access.queue', true)
                ->where('access.billing', true)
                ->where('access.reports', true)
                ->where('access.visits', true)
                ->where('metrics.waiting_queue_count', 1)
                ->where('metrics.today_revenue', fn ($val) => (float) $val === 500.0)
                ->where('metrics.month_revenue', fn ($val) => (float) $val === 500.0)
                ->where('metrics.total_due_amount', fn ($val) => (float) $val === 400.0)
                ->where('metrics.due_invoices_count', 1)
                ->where('metrics.todays_visits', 1)
                ->where('metrics.total_visits', 1)
                ->where('metrics.pending_requests', 1)
                ->where('metrics.total_patients', 1)
                ->where('metrics.new_patients_today', 1)
                ->has('clinic_status.today_label')
                ->has('recent_patients', 1)
                ->has('live_queue', 1)
                ->has('weekly_revenue', 7)
                ->has('recent_invoices', 1)
            );
    }

    public function test_dashboard_includes_follow_ups_doctors_roster_and_catalog_counts_when_permitted(): void
    {
        $user = $this->createExecutiveUser([
            'clinical_records.view',
            'visits.view',
            'patients.view',
            'doctors.view',
            'medicines.view',
        ]);

        $doctor = Doctor::create([
            'name' => 'Dr. Nasrin',
            'specialization' => 'Classical Homeopathy',
            'is_active' => true,
        ]);

        $patient = Patient::factory()->create(['name' => 'Kamal Hasan', 'gender' => 'male']);

        Visit::factory()->for($patient)->create([
            'doctor_id' => $doctor->id,
            'visit_date' => Carbon::today()->subDays(2)->toDateString(),
            'follow_up_date' => Carbon::today()->toDateString(),
            'chief_complaint' => 'Follow-up allergy check',
            'status' => 'finalized',
        ]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('metrics.follow_ups_due_today', 1)
                ->where('metrics.upcoming_follow_ups_count', 1)
                ->where('metrics.active_doctors', 1)
                ->where('patient_demographics.male', 1)
                ->where('doctors_roster.0.name', 'Dr. Nasrin')
                ->where('upcoming_follow_ups.0.is_today', true)
                ->where('upcoming_follow_ups.0.patient.name', 'Kamal Hasan')
            );
    }

    public function test_dashboard_omits_queue_and_billing_metrics_when_permissions_are_missing(): void
    {
        $user = $this->createExecutiveUser([
            'patients.view',
        ]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Dashboard')
                ->where('access.queue', false)
                ->where('access.billing', false)
                ->missing('metrics.waiting_queue_count')
                ->missing('metrics.today_revenue')
                ->missing('metrics.due_invoices_count')
            );
    }

    public function test_dashboard_is_accessible_via_admin_and_admin_dashboard_urls(): void
    {
        $user = $this->createExecutiveUser(['patients.view']);

        $this->actingAs($user)
            ->get('/admin')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Admin/Dashboard'));

        $this->actingAs($user)
            ->get('/admin/dashboard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Admin/Dashboard'));
    }

    public function test_dashboard_aggregates_dual_medications_excludes_cancelled_visits_and_tracks_doctor_queue_and_cash_drawer(): void
    {
        $user = $this->createExecutiveUser([
            'clinical_records.view',
            'visits.view',
            'patients.view',
            'doctors.view',
            'medicines.view',
            'pharmaceuticals.view',
            'queue.view',
            'billing.view',
        ]);

        $doctor = Doctor::create([
            'name' => 'Dr. Dual Care',
            'specialization' => 'Integrative Medicine',
            'is_active' => true,
        ]);

        $patient = Patient::factory()->create(['name' => 'Salma Begum']);

        PatientQueueToken::factory()->create([
            'patient_id' => $patient->id,
            'doctor_id' => $doctor->id,
            'status' => 'waiting',
            'token_date' => Carbon::today()->toDateString(),
        ]);

        $medicine = Medicine::create([
            'name' => 'Arnica Montana',
            'potency' => '200C',
            'form' => 'drops',
            'is_active' => true,
        ]);

        $pharma = Pharmaceutical::create([
            'generic_name' => 'Paracetamol',
            'brand_name' => 'Napa Extra',
            'dosage_form' => 'Tablet',
            'strength' => '500mg',
            'is_active' => true,
        ]);

        $finalizedVisit = Visit::factory()->for($patient)->create([
            'doctor_id' => $doctor->id,
            'visit_date' => Carbon::today()->toDateString(),
            'follow_up_date' => Carbon::today()->toDateString(),
            'status' => 'finalized',
        ]);

        $cancelledVisit = Visit::factory()->for($patient)->create([
            'doctor_id' => $doctor->id,
            'visit_date' => Carbon::today()->toDateString(),
            'follow_up_date' => Carbon::today()->toDateString(),
            'status' => 'cancelled',
        ]);

        PrescriptionItem::create([
            'visit_id' => $finalizedVisit->id,
            'item_type' => 'remedy',
            'medicine_id' => $medicine->id,
            'timing' => ['morning'],
            'before_after' => 'before',
            'dose_qty' => 5,
            'dose_unit' => 'drops',
        ]);

        PrescriptionItem::create([
            'visit_id' => $finalizedVisit->id,
            'item_type' => 'pharmaceutical',
            'pharmaceutical_id' => $pharma->id,
            'brand_name' => 'Napa Extra',
            'generic_name' => 'Paracetamol',
            'strength' => '500mg',
            'dosage_form' => 'Tablet',
            'timing' => ['morning', 'night'],
            'before_after' => 'after',
            'dose_qty' => 1,
            'dose_unit' => 'tablets',
        ]);

        // Cancelled visit items should not be counted in top medications
        PrescriptionItem::create([
            'visit_id' => $cancelledVisit->id,
            'item_type' => 'remedy',
            'medicine_id' => $medicine->id,
            'timing' => ['morning'],
            'before_after' => 'before',
            'dose_qty' => 5,
            'dose_unit' => 'drops',
        ]);

        $olderInvoice = Invoice::create([
            'invoice_number' => 'INV-2026-OLD1',
            'patient_id' => $patient->id,
            'subtotal' => 600,
            'discount_amount' => 0,
            'tax_amount' => 0,
            'total_amount' => 600,
            'paid_amount' => 600,
            'due_amount' => 0,
            'status' => 'paid',
            'invoice_date' => Carbon::today()->subDays(5)->toDateString(),
            'created_by' => $user->id,
        ]);

        Payment::create([
            'payment_number' => 'PAY-2026-0001',
            'invoice_id' => $olderInvoice->id,
            'payment_method' => 'bkash',
            'amount' => 300,
            'payment_date' => Carbon::today()->toDateString(),
            'received_by' => $user->id,
        ]);

        // Cancelled invoice should be excluded from today_revenue
        Invoice::create([
            'invoice_number' => 'INV-2026-CANC',
            'patient_id' => $patient->id,
            'subtotal' => 999,
            'discount_amount' => 0,
            'tax_amount' => 0,
            'total_amount' => 999,
            'paid_amount' => 999,
            'due_amount' => 0,
            'status' => 'cancelled',
            'invoice_date' => Carbon::today()->toDateString(),
            'created_by' => $user->id,
        ]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('access.top_medicines', true)
                ->where('metrics.follow_ups_due_today', 1)
                ->where('metrics.upcoming_follow_ups_count', 1)
                ->where('metrics.unbilled_visits_today', 1)
                ->where('metrics.today_revenue', fn ($val) => (float) $val === 0.0)
                ->where('metrics.today_cash_collected', fn ($val) => (float) $val === 300.0)
                ->where('doctors_roster.0.waiting_count', 1)
                ->has('top_medicines', 2)
                ->where('top_medicines.0.count', 1)
                ->where('top_medicines.1.count', 1)
            );
    }
}
