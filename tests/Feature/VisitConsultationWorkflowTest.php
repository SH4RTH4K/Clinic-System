<?php

namespace Tests\Feature;

use App\Models\AdviceItem;
use App\Models\ClinicSetting;
use App\Models\Doctor;
use App\Models\FoodRestriction;
use App\Models\LabInvestigation;
use App\Models\Medicine;
use App\Models\Patient;
use App\Models\PatientAttachment;
use App\Models\PatientQueueToken;
use App\Models\PatientVital;
use App\Models\Pharmaceutical;
use App\Models\PrescriptionItem;
use App\Models\Symptom;
use App\Models\User;
use App\Models\Visit;
use App\Models\VisitDraft;
use App\Models\VisitLabInvestigation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class VisitConsultationWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $modules = ['patients', 'visits', 'clinical_records', 'medicines', 'symptoms', 'settings', 'users', 'roles'];
        $actions = ['view', 'create', 'update', 'delete', 'finalize'];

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
            'visits.view', 'visits.create', 'visits.update', 'visits.finalize',
            'clinical_records.view',
        ]);
        $receptionistRole->givePermissionTo([
            'patients.view', 'patients.create',
        ]);

        ClinicSetting::create([
            'clinic_name_en' => 'RemediQ Test Clinic',
            'phone' => '01700000000',
            'address' => 'Dhaka',
            'doctor_name' => 'Dr. Test Doctor',
            'doctor_credentials' => 'BHMS, MD',
            'practice_type' => 'integrative_dual',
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

    private function createDoctorWithUser(User $user): Doctor
    {
        return Doctor::create([
            'user_id' => $user->id,
            'name' => 'Dr. '.$user->name,
            'credentials' => 'BHMS, MD',
            'is_active' => true,
        ]);
    }

    public function test_patient_search_includes_old_or_other_id_and_guardian_for_disambiguation(): void
    {
        $user = $this->userWithRole('Doctor');

        $patient = Patient::create([
            'patient_no' => 101,
            'patient_series' => 'A',
            'patient_code' => 'P-101A',
            'old_or_other_id' => 'OLD-9999',
            'name' => 'Abdur Rahim',
            'guardian_name' => 'Karim Box',
            'guardian_relationship' => 'Father',
            'gender' => 'male',
            'age_years' => 45,
        ]);

        $response = $this->actingAs($user)->getJson(route('admin.patients.search', ['q' => 'Rahim']));

        $response->assertOk();
        $data = $response->json();

        $this->assertCount(1, $data);
        $this->assertSame($patient->id, $data[0]['id']);
        $this->assertSame('OLD-9999', $data[0]['old_or_other_id']);
        $this->assertSame('Karim Box', $data[0]['guardian_name']);
        $this->assertSame(45, $data[0]['age_years']);
    }

    public function test_visits_create_page_receives_today_waiting_queue_tokens_for_doctor(): void
    {
        $user = $this->userWithRole('Doctor');
        $doctor = $this->createDoctorWithUser($user);

        $patient = Patient::create([
            'patient_no' => 102,
            'patient_series' => 'A',
            'name' => 'Begum Rokeya',
            'phone' => '01811223344',
            'gender' => 'female',
            'age_years' => 32,
        ]);

        $token = PatientQueueToken::create([
            'token_date' => now()->toDateString(),
            'token_number' => 5,
            'token_code' => 'T-005',
            'patient_id' => $patient->id,
            'patient_name' => $patient->name,
            'doctor_id' => $doctor->id,
            'status' => 'waiting',
            'priority' => 'normal',
        ]);

        $this->actingAs($user)->get(route('admin.visits.create'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Admin/Visits/Create')
                ->has('todayWaitingQueueTokens', 1)
                ->where('todayWaitingQueueTokens.0.id', $token->id)
                ->where('todayWaitingQueueTokens.0.token_code', 'T-005')
                ->where('todayWaitingQueueTokens.0.patient.name', 'Begum Rokeya')
            );
    }

    public function test_doctor_can_quick_update_patient_medical_history_inline(): void
    {
        $user = $this->userWithRole('Doctor');

        $patient = Patient::create([
            'patient_no' => 103,
            'patient_series' => 'A',
            'name' => 'Kamal Hossain',
            'gender' => 'male',
            'age_years' => 50,
            'medical_history' => null,
            'known_allergies' => null,
            'blood_group' => null,
        ]);

        $response = $this->actingAs($user)->postJson(route('admin.patients.quick_medical_update', $patient->id), [
            'medical_history' => 'Hypertension since 2018. Appendectomy in 2012.',
            'known_allergies' => 'Penicillin, dust mites',
            'blood_group' => 'O+',
        ]);

        $response->assertOk()
            ->assertJsonPath('patient.medical_history', 'Hypertension since 2018. Appendectomy in 2012.')
            ->assertJsonPath('patient.known_allergies', 'Penicillin, dust mites')
            ->assertJsonPath('patient.blood_group', 'O+');

        $this->assertSame('Hypertension since 2018. Appendectomy in 2012.', $patient->fresh()->medical_history);
        $this->assertSame('Penicillin, dust mites', $patient->fresh()->known_allergies);
        $this->assertSame('O+', $patient->fresh()->blood_group);
    }

    public function test_non_authorized_user_cannot_quick_update_patient_medical_history(): void
    {
        $user = $this->userWithRole('Receptionist');

        $patient = Patient::create([
            'patient_no' => 104,
            'patient_series' => 'A',
            'name' => 'Test Patient',
            'gender' => 'male',
        ]);

        $this->actingAs($user)->postJson(route('admin.patients.quick_medical_update', $patient->id), [
            'medical_history' => 'Unauthorized update',
        ])->assertForbidden();
    }

    public function test_finalizing_visit_redirects_to_visit_show_when_requested(): void
    {
        $user = $this->userWithRole('Doctor');
        $doctor = $this->createDoctorWithUser($user);

        $patient = Patient::create([
            'patient_no' => 105,
            'patient_series' => 'A',
            'name' => 'Shirin Akter',
            'gender' => 'female',
            'age_years' => 29,
        ]);

        $medicine = Medicine::create([
            'name' => 'Arnica Montana',
            'potency' => '30CH',
            'form' => 'drops',
        ]);

        $token = PatientQueueToken::create([
            'token_date' => now()->toDateString(),
            'token_number' => 8,
            'token_code' => 'T-008',
            'patient_id' => $patient->id,
            'patient_name' => $patient->name,
            'doctor_id' => $doctor->id,
            'status' => 'calling',
        ]);

        $payload = [
            'patient_id' => $patient->id,
            'token_id' => $token->id,
            'visit_date' => now()->toDateString(),
            'chief_complaint' => 'Headache and fatigue for 3 days.',
            'final_diagnosis' => 'Tension Headache',
            'sync_diagnosis_to_medical_history' => true,
            'redirect_to' => 'show',
            'prescription_items' => [
                [
                    'item_type' => 'remedy',
                    'medicine_id' => $medicine->id,
                    'timing' => ['morning', 'night'],
                    'before_after' => 'after',
                    'dose_qty' => 5,
                    'dose_unit' => 'drops',
                    'duration_days' => 5,
                ],
            ],
        ];

        $response = $this->actingAs($user)->post(route('admin.visits.finalize'), $payload);

        $createdVisit = Visit::latest('id')->first();
        $this->assertNotNull($createdVisit);

        $response->assertRedirect(route('admin.visits.show', $createdVisit->id));
        $this->assertSame('completed', $token->fresh()->status);
        $this->assertSame($createdVisit->id, $token->fresh()->visit_id);

        // Verify diagnosis was synced to permanent medical history
        $this->assertStringContainsString('Tension Headache', (string) $patient->fresh()->medical_history);
    }

    public function test_visit_create_excludes_cancelled_visits_and_loads_complete_treatment_history(): void
    {
        $admin = $this->userWithRole('Super Admin');
        $doctor = Doctor::create([
            'name' => 'Dr. History Tester',
            'credentials' => 'BHMS',
            'is_active' => true,
        ]);

        $patient = Patient::create([
            'patient_no' => 106,
            'patient_series' => 'A',
            'name' => 'Tariqul Islam',
            'gender' => 'male',
            'age_years' => 38,
        ]);

        $remedy = Medicine::create([
            'name' => 'Nux Vomica',
            'potency' => '200C',
            'abbreviation' => 'nux-v.',
            'form' => 'drops',
            'is_active' => true,
        ]);

        $pharma = Pharmaceutical::create([
            'brand_name' => 'Seclo',
            'generic_name' => 'Omeprazole',
            'strength' => '20mg',
            'dosage_form' => 'Capsule',
            'is_active' => true,
        ]);

        $symptom = Symptom::create([
            'code' => 'STOM-01',
            'name_en' => 'Acidity worse morning',
            'category' => 'digestion',
            'is_active' => true,
        ]);

        $advice = AdviceItem::create([
            'text_en' => 'Avoid spicy food',
            'text_bn' => 'ঝাল খাবার বর্জন করুন',
            'is_active' => true,
        ]);

        $food = FoodRestriction::create([
            'text_en' => 'No coffee during dosing',
            'text_bn' => 'কফি পরিহার করুন',
            'is_active' => true,
        ]);

        $lab = LabInvestigation::create([
            'name' => 'CBC with ESR',
            'category' => 'Hematology',
            'standard_cost' => 500,
            'is_active' => true,
        ]);

        $finalizedVisit = Visit::create([
            'patient_id' => $patient->id,
            'doctor_id' => $doctor->id,
            'visit_date' => now()->subDays(10)->toDateString(),
            'follow_up_date' => now()->addDays(5)->toDateString(),
            'chief_complaint' => 'Chronic acidity and bloating',
            'bp_symptoms_notes' => 'Abdomen soft, epigastric tenderness',
            'final_diagnosis' => 'Chronic Gastritis',
            'physical_generals' => ['thermal_state' => 'chilly'],
            'status' => 'finalized',
            'prescription_status' => 'finalized',
        ]);

        PatientVital::create([
            'patient_id' => $patient->id,
            'visit_id' => $finalizedVisit->id,
            'bp_systolic' => 120,
            'bp_diastolic' => 80,
            'pulse_rate' => 76,
            'temperature_f' => 98.4,
        ]);

        $finalizedVisit->symptoms()->attach($symptom->id);
        $finalizedVisit->adviceItems()->attach($advice->id);
        $finalizedVisit->foodRestrictions()->attach($food->id);
        VisitLabInvestigation::create([
            'visit_id' => $finalizedVisit->id,
            'lab_investigation_id' => $lab->id,
            'test_name' => 'CBC with ESR',
            'status' => 'ordered',
        ]);

        PrescriptionItem::create([
            'visit_id' => $finalizedVisit->id,
            'item_type' => 'remedy',
            'medicine_id' => $remedy->id,
            'sort_order' => 0,
            'timing' => ['morning', 'night'],
            'before_after' => 'before',
            'dose_qty' => 5,
            'dose_unit' => 'drops',
            'dilution_note' => 'with half cup water',
            'duration_days' => 7,
        ]);

        PrescriptionItem::create([
            'visit_id' => $finalizedVisit->id,
            'item_type' => 'pharmaceutical',
            'pharmaceutical_id' => $pharma->id,
            'brand_name' => 'Seclo',
            'generic_name' => 'Omeprazole',
            'strength' => '20mg',
            'dosage_form' => 'Capsule',
            'sort_order' => 1,
            'timing' => ['morning'],
            'before_after' => 'before',
            'dose_qty' => 1,
            'dose_unit' => 'piece',
            'duration_days' => 14,
        ]);

        // Cancelled visit that must not pollute treatment history or Repeat Last Rx
        $cancelledVisit = Visit::create([
            'patient_id' => $patient->id,
            'doctor_id' => $doctor->id,
            'visit_date' => now()->subDay()->toDateString(),
            'chief_complaint' => 'Cancelled test complaint',
            'status' => 'cancelled',
        ]);
        PrescriptionItem::create([
            'visit_id' => $cancelledVisit->id,
            'medicine_id' => $remedy->id,
            'sort_order' => 0,
            'timing' => ['night'],
            'before_after' => 'after',
            'dose_qty' => 2,
            'dose_unit' => 'pills',
            'duration_days' => 3,
        ]);

        $attachment = PatientAttachment::create([
            'patient_id' => $patient->id,
            'visit_id' => $finalizedVisit->id,
            'title' => 'Endoscopy Scan',
            'category' => 'lab_report',
            'file_path' => 'attachments/patient_106/scan.pdf',
            'file_name' => 'scan.pdf',
            'mime_type' => 'application/pdf',
            'file_size_bytes' => 1024,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.visits.create', ['patient_id' => $patient->id]))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Admin/Visits/Create')
                ->has('initialPastVisits', 1)
                ->where('initialPastVisits.0.id', $finalizedVisit->id)
                ->where('initialPastVisits.0.vital.bp', '120/80')
                ->where('initialPastVisits.0.symptoms.0.code', 'STOM-01')
                ->where('initialPastVisits.0.lab_investigations.0.test_name', 'CBC with ESR')
                ->where('initialPastVisits.0.advice_items.0.text_en', 'Avoid spicy food')
                ->where('initialPastVisits.0.food_restrictions.0.text_en', 'No coffee during dosing')
                ->where('initialPastVisits.0.prescription_items.0.medicine_potency', '200C')
                ->where('initialPastVisits.0.prescription_items.1.generic_name', 'Omeprazole')
                ->where('initialLastPrescription.visit_id', $finalizedVisit->id)
                ->has('initialLastPrescription.items', 2)
                ->has('initialAttachments', 1)
                ->where('initialAttachments.0.view_url', route('admin.attachments.show', $attachment))
            );
    }

    public function test_visit_edit_receives_previous_treatment_history_excluding_current_visit(): void
    {
        $user = $this->userWithRole('Doctor');
        $doctor = $this->createDoctorWithUser($user);

        $patient = Patient::create([
            'patient_no' => 107,
            'patient_series' => 'A',
            'name' => 'Farida Yasmin',
            'gender' => 'female',
            'age_years' => 31,
        ]);

        $remedy = Medicine::create([
            'name' => 'Pulsatilla',
            'potency' => '30C',
            'form' => 'drops',
            'is_active' => true,
        ]);

        $priorVisit = Visit::create([
            'patient_id' => $patient->id,
            'doctor_id' => $doctor->id,
            'visit_date' => now()->subDays(14)->toDateString(),
            'chief_complaint' => 'Migraine headache',
            'final_diagnosis' => 'Migraine',
            'status' => 'finalized',
            'prescription_status' => 'finalized',
        ]);

        PrescriptionItem::create([
            'visit_id' => $priorVisit->id,
            'medicine_id' => $remedy->id,
            'sort_order' => 0,
            'timing' => ['morning'],
            'before_after' => 'after',
            'dose_qty' => 5,
            'dose_unit' => 'drops',
            'duration_days' => 7,
        ]);

        $currentDraft = Visit::create([
            'patient_id' => $patient->id,
            'doctor_id' => $doctor->id,
            'visit_date' => now()->toDateString(),
            'chief_complaint' => 'Follow-up headache review',
            'status' => 'draft',
        ]);

        $this->actingAs($user)
            ->get(route('admin.visits.edit', $currentDraft))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Admin/Visits/Edit')
                ->has('initialPastVisits', 1)
                ->where('initialPastVisits.0.id', $priorVisit->id)
                ->where('initialLastPrescription.visit_id', $priorVisit->id)
            );
    }

    public function test_visit_draft_autosave_accepts_full_consultation_payload(): void
    {
        $admin = $this->userWithRole('Super Admin');
        $doctor = Doctor::create([
            'name' => 'Dr. Draft Autosave',
            'is_active' => true,
        ]);
        $patient = Patient::create([
            'patient_no' => 108,
            'patient_series' => 'A',
            'name' => 'Draft Autosave Patient',
            'gender' => 'male',
            'age_years' => 42,
        ]);
        $token = PatientQueueToken::create([
            'token_date' => now()->toDateString(),
            'token_number' => 9,
            'token_code' => 'T-009',
            'patient_id' => $patient->id,
            'patient_name' => $patient->name,
            'doctor_id' => $doctor->id,
            'status' => 'waiting',
        ]);
        $pharma = Pharmaceutical::create([
            'brand_name' => 'Napa',
            'generic_name' => 'Paracetamol',
            'strength' => '500mg',
            'dosage_form' => 'Tablet',
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->putJson(route('admin.visits.draft.update'), [
                'owner_token' => VisitDraft::ownerTokenFor($admin),
                'payload' => [
                    'patient_id' => $patient->id,
                    'token_id' => $token->id,
                    'doctor_id' => $doctor->id,
                    'visit_date' => now()->toDateString(),
                    'age_at_visit' => 42,
                    'age_months' => 0,
                    'age_days' => 0,
                    'chief_complaint' => 'Fever and body ache',
                    'provisional_diagnosis' => 'Viral fever',
                    'final_diagnosis' => '',
                    'physical_generals' => [
                        'thermal_state' => 'chilly',
                        'thirst' => ['Thirsty for small sips'],
                    ],
                    'vitals' => [
                        'bp_systolic' => 120,
                        'bp_diastolic' => 80,
                        'temperature_f' => 100.2,
                    ],
                    'lab_investigations' => [[
                        'lab_investigation_id' => null,
                        'test_name' => 'Dengue NS1',
                        'instructions' => 'Morning sample',
                        'status' => 'ordered',
                    ]],
                    'prescription_items' => [[
                        'item_type' => 'pharmaceutical',
                        'pharmaceutical_id' => $pharma->id,
                        'brand_name' => 'Napa',
                        'generic_name' => 'Paracetamol',
                        'strength' => '500mg',
                        'dosage_form' => 'Tablet',
                        'timing' => ['morning', 'night'],
                        'before_after' => 'after',
                        'dose_qty' => 1,
                        'dose_unit' => 'piece',
                        'duration_days' => 3,
                    ]],
                    'redirect_to' => 'show',
                    'sync_diagnosis_to_medical_history' => false,
                ],
            ])
            ->assertOk()
            ->assertJson(['saved' => true]);
    }

    public function test_continue_duration_persists_across_draft_finalization_show_digital_rx_and_pdf(): void
    {
        $admin = $this->userWithRole('Super Admin');
        $doctor = $this->createDoctorWithUser($admin);
        $patient = Patient::create([
            'patient_no' => 112,
            'patient_series' => 'A',
            'name' => 'Continue Duration Patient',
            'gender' => 'female',
            'age_years' => 38,
        ]);
        $medicine = Medicine::create([
            'name' => 'Sulphur',
            'potency' => '200CH',
            'form' => 'drops',
        ]);
        $pharma = Pharmaceutical::create([
            'brand_name' => 'Amlodipine',
            'generic_name' => 'Amlodipine Besylate',
            'strength' => '5mg',
            'dosage_form' => 'Tablet',
            'is_active' => true,
        ]);

        // 1. Draft autosave accepts duration_mode = 'continue' & duration_days = null for both Homeo & Pharma
        $this->actingAs($admin)
            ->putJson(route('admin.visits.draft.update'), [
                'owner_token' => VisitDraft::ownerTokenFor($admin),
                'payload' => [
                    'patient_id' => $patient->id,
                    'doctor_id' => $doctor->id,
                    'visit_date' => now()->toDateString(),
                    'chief_complaint' => 'Hypertension maintenance',
                    'prescription_items' => [
                        [
                            'item_type' => 'remedy',
                            'medicine_id' => $medicine->id,
                            'timing' => ['morning'],
                            'before_after' => 'before',
                            'dose_qty' => 5,
                            'dose_unit' => 'drops',
                            'duration_days' => null,
                            'duration_mode' => 'continue',
                            'duration_label' => 'Continue',
                        ],
                        [
                            'item_type' => 'pharmaceutical',
                            'pharmaceutical_id' => $pharma->id,
                            'brand_name' => 'Amlodipine',
                            'generic_name' => 'Amlodipine Besylate',
                            'strength' => '5mg',
                            'dosage_form' => 'Tablet',
                            'timing' => ['night'],
                            'before_after' => 'after',
                            'dose_qty' => 1,
                            'dose_unit' => 'piece',
                            'duration_days' => null,
                            'duration_mode' => 'continue',
                            'duration_label' => 'Continue',
                        ],
                    ],
                ],
            ])
            ->assertOk()
            ->assertJson(['saved' => true]);

        // 2. Finalization normalizes duration_days to null even if a stale numeric value is passed alongside duration_mode='continue'
        $finalizeResponse = $this->actingAs($admin)->post(route('admin.visits.finalize'), [
            'patient_id' => $patient->id,
            'doctor_id' => $doctor->id,
            'visit_date' => now()->toDateString(),
            'chief_complaint' => 'Hypertension maintenance',
            'redirect_to' => 'show',
            'prescription_items' => [
                [
                    'item_type' => 'remedy',
                    'medicine_id' => $medicine->id,
                    'timing' => ['morning'],
                    'before_after' => 'before',
                    'dose_qty' => 5,
                    'dose_unit' => 'drops',
                    'duration_days' => 7,
                    'duration_mode' => 'continue',
                    'duration_label' => 'Continue',
                ],
                [
                    'item_type' => 'pharmaceutical',
                    'pharmaceutical_id' => $pharma->id,
                    'brand_name' => 'Amlodipine',
                    'generic_name' => 'Amlodipine Besylate',
                    'strength' => '5mg',
                    'dosage_form' => 'Tablet',
                    'timing' => ['night'],
                    'before_after' => 'after',
                    'dose_qty' => 1,
                    'dose_unit' => 'piece',
                    'duration_days' => null,
                    'duration_mode' => 'continue',
                    'duration_label' => 'Continue',
                ],
            ],
        ]);

        $visit = Visit::latest('id')->firstOrFail();
        $finalizeResponse->assertRedirect(route('admin.visits.show', $visit->id));

        $visit->load('prescriptionItems');
        $this->assertCount(2, $visit->prescriptionItems);
        foreach ($visit->prescriptionItems as $item) {
            $this->assertSame('continue', $item->duration_mode);
            $this->assertNull($item->duration_days);
            $this->assertSame('Continue', $item->duration_label);
            $this->assertSame('continue', $item->prescription_snapshot['directions']['duration_mode'] ?? null);
            $this->assertNull($item->prescription_snapshot['directions']['duration_days'] ?? null);
            $this->assertSame('চলবে', $item->prescription_snapshot['directions']['duration_label_bn'] ?? null);
        }

        // 3. Visit Show and Public Digital Rx receive prescriptionConfig & duration_mode='continue'
        $this->actingAs($admin)
            ->get(route('admin.visits.show', $visit->id))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('prescriptionConfig.continue_label_bn', 'চলবে')
                ->where('visit.prescription_items.0.duration_mode', 'continue')
                ->where('visit.prescription_items.1.duration_mode', 'continue')
            );

        $this->get(route('rx.show', $visit->share_token))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('prescriptionConfig.continue_label_bn', 'চলবে')
                ->where('visit.prescription_items.0.duration_mode', 'continue')
                ->where('visit.prescription_items.1.duration_mode', 'continue')
            );

        // 4. Printed PDF Blade renders 'চলবে' for both Homeo and Pharma rows
        $settings = ClinicSetting::first();
        $pdfHtml = view('pdf.prescription', [
            'visit' => $visit->load(['patient', 'doctor', 'prescriptionItems.medicine', 'prescriptionItems.pharmaceutical', 'adviceItems', 'foodRestrictions']),
            'settings' => $settings,
            'practiceType' => $settings?->practice_type ?? 'integrative_dual',
            'prescriptionConfig' => $settings?->getPrescriptionConfig() ?? ClinicSetting::defaultPrescriptionConfig(),
            'isPrePrinted' => false,
            'logoBase64' => null,
            'qrCodeSvg' => null,
        ])->render();

        $this->assertSame(2, substr_count($pdfHtml, 'চলবে'));
    }

    public function test_updating_visit_switches_cleanly_between_continue_and_fixed_days(): void
    {
        $admin = $this->userWithRole('Super Admin');
        $doctor = $this->createDoctorWithUser($admin);
        $patient = Patient::create([
            'patient_no' => 113,
            'patient_series' => 'A',
            'name' => 'Switch Duration Patient',
            'gender' => 'male',
            'age_years' => 33,
        ]);
        $medicine = Medicine::create([
            'name' => 'Lycopodium',
            'potency' => '1M',
            'form' => 'drops',
        ]);

        $this->actingAs($admin)->post(route('admin.visits.store'), [
            'patient_id' => $patient->id,
            'doctor_id' => $doctor->id,
            'visit_date' => now()->toDateString(),
            'chief_complaint' => 'Digestive complaint',
            'prescription_items' => [
                [
                    'item_type' => 'remedy',
                    'medicine_id' => $medicine->id,
                    'timing' => ['morning'],
                    'before_after' => 'after',
                    'dose_qty' => 5,
                    'dose_unit' => 'drops',
                    'duration_days' => null,
                    'duration_mode' => 'continue',
                    'duration_label' => 'Continue',
                ],
            ],
        ])->assertRedirect()->assertSessionHasNoErrors();

        $visit = Visit::latest('id')->firstOrFail();
        $this->assertSame('continue', $visit->prescriptionItems()->firstOrFail()->duration_mode);

        // Switch from Continue -> 14 days
        $this->actingAs($admin)->put(route('admin.visits.update', $visit->id), [
            'patient_id' => $patient->id,
            'doctor_id' => $doctor->id,
            'visit_date' => now()->toDateString(),
            'chief_complaint' => 'Digestive complaint',
            'status' => 'draft',
            'prescription_items' => [
                [
                    'item_type' => 'remedy',
                    'medicine_id' => $medicine->id,
                    'timing' => ['morning'],
                    'before_after' => 'after',
                    'dose_qty' => 5,
                    'dose_unit' => 'drops',
                    'duration_days' => 14,
                    'duration_mode' => 'days',
                ],
            ],
        ])->assertRedirect()->assertSessionHasNoErrors();

        $updatedItem = $visit->prescriptionItems()->firstOrFail();
        $this->assertSame('days', $updatedItem->duration_mode);
        $this->assertSame(14, $updatedItem->duration_days);
        $this->assertNull($updatedItem->duration_label);

        // Switch back from 14 days -> Continue
        $this->actingAs($admin)->put(route('admin.visits.update', $visit->id), [
            'patient_id' => $patient->id,
            'doctor_id' => $doctor->id,
            'visit_date' => now()->toDateString(),
            'chief_complaint' => 'Digestive complaint',
            'status' => 'draft',
            'prescription_items' => [
                [
                    'item_type' => 'remedy',
                    'medicine_id' => $medicine->id,
                    'timing' => ['morning'],
                    'before_after' => 'after',
                    'dose_qty' => 5,
                    'dose_unit' => 'drops',
                    'duration_days' => null,
                    'duration_mode' => 'continue',
                    'duration_label' => 'Continue',
                ],
            ],
        ])->assertRedirect()->assertSessionHasNoErrors();

        $revertedItem = $visit->prescriptionItems()->firstOrFail();
        $this->assertSame('continue', $revertedItem->duration_mode);
        $this->assertNull($revertedItem->duration_days);
        $this->assertSame('Continue', $revertedItem->duration_label);
    }

    public function test_round_and_decimal_dose_quantities_persist_for_homeopathy_and_pharmaceuticals_and_render_cleanly(): void
    {
        ClinicSetting::updateOrCreate([], [
            'practice_type' => 'integrative_dual',
        ]);

        $admin = $this->userWithRole('Super Admin');
        $doctor = $this->createDoctorWithUser($admin);
        $patient = Patient::create([
            'patient_no' => 114,
            'patient_series' => 'A',
            'name' => 'Dose Stepper Patient',
            'gender' => 'male',
            'age_years' => 30,
        ]);
        $medicine = Medicine::create([
            'name' => 'Selenium Metallicum',
            'potency' => '30C',
            'form' => 'drops',
        ]);
        $tablet = Pharmaceutical::create([
            'brand_name' => 'Napa Extra',
            'generic_name' => 'Paracetamol + Caffeine',
            'strength' => '500mg',
            'dosage_form' => 'Tablet',
            'is_active' => true,
        ]);
        $syrup = Pharmaceutical::create([
            'brand_name' => 'Azithro Syrup',
            'generic_name' => 'Azithromycin',
            'strength' => '200mg/5ml',
            'dosage_form' => 'Syrup',
            'is_active' => true,
        ]);

        $this->actingAs($admin)->post(route('admin.visits.store'), [
            'patient_id' => $patient->id,
            'doctor_id' => $doctor->id,
            'visit_date' => now()->toDateString(),
            'chief_complaint' => 'Fever and exhaustion',
            'status' => 'draft',
            'prescription_items' => [
                [
                    'item_type' => 'remedy',
                    'medicine_id' => $medicine->id,
                    'timing' => ['morning'],
                    'before_after' => 'after',
                    'dose_qty' => 13,
                    'dose_unit' => 'drops',
                    'duration_days' => 7,
                    'duration_mode' => 'days',
                ],
                [
                    'item_type' => 'pharmaceutical',
                    'pharmaceutical_id' => $tablet->id,
                    'brand_name' => 'Napa Extra',
                    'generic_name' => 'Paracetamol + Caffeine',
                    'strength' => '500mg',
                    'dosage_form' => 'Tablet',
                    'timing' => ['morning', 'night'],
                    'before_after' => 'after',
                    'dose_qty' => 2,
                    'dose_unit' => 'tablets',
                    'duration_days' => 5,
                    'duration_mode' => 'days',
                ],
                [
                    'item_type' => 'pharmaceutical',
                    'pharmaceutical_id' => $syrup->id,
                    'brand_name' => 'Azithro Syrup',
                    'generic_name' => 'Azithromycin',
                    'strength' => '200mg/5ml',
                    'dosage_form' => 'Syrup',
                    'timing' => ['morning'],
                    'before_after' => 'after',
                    'dose_qty' => 2.5,
                    'dose_unit' => 'spoon',
                    'duration_days' => 5,
                    'duration_mode' => 'days',
                ],
            ],
        ])->assertRedirect()->assertSessionHasNoErrors();

        $visit = Visit::latest('id')->firstOrFail();

        $this->actingAs($admin)->put(route('admin.visits.update', $visit->id), [
            'patient_id' => $patient->id,
            'doctor_id' => $doctor->id,
            'visit_date' => now()->toDateString(),
            'chief_complaint' => 'Fever and exhaustion',
            'status' => 'draft',
            'prescription_items' => [
                [
                    'item_type' => 'remedy',
                    'medicine_id' => $medicine->id,
                    'timing' => ['morning'],
                    'before_after' => 'after',
                    'dose_qty' => 14,
                    'dose_unit' => 'drops',
                    'duration_days' => 7,
                    'duration_mode' => 'days',
                ],
                [
                    'item_type' => 'pharmaceutical',
                    'pharmaceutical_id' => $tablet->id,
                    'brand_name' => 'Napa Extra',
                    'generic_name' => 'Paracetamol + Caffeine',
                    'strength' => '500mg',
                    'dosage_form' => 'Tablet',
                    'timing' => ['morning', 'night'],
                    'before_after' => 'after',
                    'dose_qty' => 3,
                    'dose_unit' => 'tablets',
                    'duration_days' => 5,
                    'duration_mode' => 'days',
                ],
                [
                    'item_type' => 'pharmaceutical',
                    'pharmaceutical_id' => $syrup->id,
                    'brand_name' => 'Azithro Syrup',
                    'generic_name' => 'Azithromycin',
                    'strength' => '200mg/5ml',
                    'dosage_form' => 'Syrup',
                    'timing' => ['morning'],
                    'before_after' => 'after',
                    'dose_qty' => 2.5,
                    'dose_unit' => 'spoon',
                    'duration_days' => 5,
                    'duration_mode' => 'days',
                ],
            ],
        ])->assertRedirect()->assertSessionHasNoErrors();

        $visit->refresh()->load(['patient', 'doctor', 'prescriptionItems.medicine', 'prescriptionItems.pharmaceutical', 'adviceItems', 'foodRestrictions']);
        $this->assertCount(3, $visit->prescriptionItems);
        $this->assertSame(14.0, (float) $visit->prescriptionItems[0]->dose_qty);
        $this->assertSame('drops', $visit->prescriptionItems[0]->dose_unit);
        $this->assertSame(3.0, (float) $visit->prescriptionItems[1]->dose_qty);
        $this->assertSame('tablets', $visit->prescriptionItems[1]->dose_unit);
        $this->assertSame(2.5, (float) $visit->prescriptionItems[2]->dose_qty);
        $this->assertSame('spoon', $visit->prescriptionItems[2]->dose_unit);

        $this->actingAs($admin)
            ->get(route('admin.visits.edit', $visit->id))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->has('visit.prescription_items', 3)
                ->where('visit.prescription_items.0.dose_unit', 'drops')
                ->where('visit.prescription_items.1.dose_unit', 'tablets')
                ->where('visit.prescription_items.2.dose_unit', 'spoon')
            );

        $settings = ClinicSetting::first();
        $pdfHtml = view('pdf.prescription', [
            'visit' => $visit,
            'settings' => $settings,
            'practiceType' => 'integrative_dual',
            'prescriptionConfig' => $settings?->getPrescriptionConfig() ?? ClinicSetting::defaultPrescriptionConfig(),
            'isPrePrinted' => false,
            'logoBase64' => null,
            'qrCodeSvg' => null,
        ])->render();

        $this->assertStringContainsString('14', $pdfHtml);
        $this->assertStringContainsString('3 ট্যাবলেট', $pdfHtml);
        $this->assertStringContainsString('2.5 চামচ', $pdfHtml);
        $this->assertStringNotContainsString('14.00', $pdfHtml);
        $this->assertStringNotContainsString('3.00', $pdfHtml);
    }

    public function test_dose_qty_out_of_bounds_fails_validation_on_consultation_store(): void
    {
        $admin = $this->userWithRole('Super Admin');
        $doctor = $this->createDoctorWithUser($admin);
        $patient = Patient::create([
            'patient_no' => 115,
            'patient_series' => 'A',
            'name' => 'Dose Bounds Patient',
            'gender' => 'female',
            'age_years' => 27,
        ]);
        $medicine = Medicine::create([
            'name' => 'Arnica Montana',
            'potency' => '200CH',
            'form' => 'drops',
        ]);

        foreach ([0.05, 101] as $invalidDose) {
            $this->actingAs($admin)->post(route('admin.visits.store'), [
                'patient_id' => $patient->id,
                'doctor_id' => $doctor->id,
                'visit_date' => now()->toDateString(),
                'chief_complaint' => 'Validation check',
                'prescription_items' => [
                    [
                        'item_type' => 'remedy',
                        'medicine_id' => $medicine->id,
                        'timing' => ['morning'],
                        'before_after' => 'after',
                        'dose_qty' => $invalidDose,
                        'dose_unit' => 'drops',
                        'duration_days' => 7,
                        'duration_mode' => 'days',
                    ],
                ],
            ])->assertSessionHasErrors('prescription_items.0.dose_qty');
        }

        $this->assertDatabaseCount('visits', 0);
    }
}
