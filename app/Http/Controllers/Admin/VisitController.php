<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CancelPrescriptionRequest;
use App\Http\Requests\Admin\FinalizeVisitRequest;
use App\Http\Requests\Admin\ImportCatalogFileRequest;
use App\Http\Requests\Admin\StoreSymptomMedicineMapRequest;
use App\Http\Requests\Admin\StoreSymptomRequest;
use App\Http\Requests\Admin\StoreVisitRequest;
use App\Http\Requests\Admin\SymptomMedicineSuggestionRequest;
use App\Http\Requests\Admin\UpdateSymptomRequest;
use App\Http\Requests\Admin\UpdateVisitRequest;
use App\Models\AdviceItem;
use App\Models\ClinicSetting;
use App\Models\Doctor;
use App\Models\FoodRestriction;
use App\Models\LabInvestigation;
use App\Models\Medicine;
use App\Models\Patient;
use App\Models\PatientQueueToken;
use App\Models\PatientVital;
use App\Models\Pharmaceutical;
use App\Models\PrescriptionItem;
use App\Models\Symptom;
use App\Models\SymptomMedicineMap;
use App\Models\User;
use App\Models\Visit;
use App\Models\VisitAmendment;
use App\Models\VisitDraft;
use App\Services\Admin\CatalogImportExportService;
use App\Services\Admin\ClinicalAccessAuditService;
use App\Services\Admin\CsvDataTransferService;
use App\Services\Admin\PatientClinicalHistoryService;
use App\Services\Admin\VisitAuthorizationService;
use App\Services\CommunicationService;
use App\Services\InventoryService;
use App\Services\Pdf\PdfRendererService;
use App\Services\PrescriptionDisclosureService;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\StreamedResponse;

class VisitController extends Controller
{
    public function __construct(
        private VisitAuthorizationService $visitAuthorization,
        private ClinicalAccessAuditService $clinicalAccessAudit,
        private PatientClinicalHistoryService $clinicalHistoryService,
        private PrescriptionDisclosureService $prescriptionDisclosure,
    ) {}

    public function index(Request $request)
    {
        $user = $request->user();
        $responsibleDoctor = $this->visitAuthorization->activeDoctor($user);

        $query = Visit::query()
            ->with([
                'patient:id,patient_no,patient_series,patient_code,old_or_other_id,name,gender,age_years,age_months,age_days,dob,phone,photo_path',
                'doctor:id,name,credentials',
                'vital:id,visit_id,bp_systolic,bp_diastolic,pulse_rate,weight_kg,bmi',
                'invoice',
            ])
            ->withCount(['prescriptionItems', 'labInvestigations'])
            ->latest('visit_date')
            ->latest('id');

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->whereHas('patient', function ($pq) use ($search) {
                    $pq->where('name', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%")
                        ->orWhere('patient_no', 'like', "%{$search}%")
                        ->orWhere('patient_code', 'like', "%{$search}%")
                        ->orWhere('old_or_other_id', 'like', "%{$search}%");
                })
                    ->orWhereHas('doctor', function ($dq) use ($search) {
                        $dq->where('name', 'like', "%{$search}%");
                    })
                    ->orWhere('final_diagnosis', 'like', "%{$search}%")
                    ->orWhere('provisional_diagnosis', 'like', "%{$search}%")
                    ->orWhere('chief_complaint', 'like', "%{$search}%");
            });
        }

        if ($request->filled('doctor_id')) {
            $query->where('doctor_id', $request->doctor_id);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('date_filter')) {
            match ($request->date_filter) {
                'today' => $query->whereDate('visit_date', now()->toDateString()),
                'yesterday' => $query->whereDate('visit_date', now()->subDay()->toDateString()),
                'this_week' => $query->whereBetween('visit_date', [now()->startOfWeek()->toDateString(), now()->endOfWeek()->toDateString()]),
                'this_month' => $query->whereMonth('visit_date', now()->month)->whereYear('visit_date', now()->year),
                default => null,
            };
        }

        if ($request->filled('from_date')) {
            $query->whereDate('visit_date', '>=', $request->from_date);
        }
        if ($request->filled('to_date')) {
            $query->whereDate('visit_date', '<=', $request->to_date);
        }

        $kpis = [
            'total_visits' => Visit::count(),
            'visits_today' => Visit::whereDate('visit_date', now()->toDateString())->count(),
            'finalized_visits' => Visit::where('status', 'finalized')->count(),
            'draft_visits' => Visit::where('status', 'draft')->count(),
        ];

        $doctors = Doctor::query()
            ->where('is_active', true)
            ->select(['id', 'name', 'name_bn', 'credentials', 'specialty', 'govt_reg_no'])
            ->orderBy('name')
            ->get();

        $settings = ClinicSetting::first();

        return Inertia::render('Admin/Visits/Index', [
            'visits' => $query->paginate(15)->withQueryString(),
            'filters' => $request->only(['search', 'doctor_id', 'status', 'date_filter', 'from_date', 'to_date']),
            'doctors' => $doctors,
            'kpis' => $kpis,
            'currentDoctorId' => $responsibleDoctor?->id,
            'defaultDoctorName' => $settings?->doctor_name ?? 'Doctor',
        ]);
    }

    public function export(Request $request, CsvDataTransferService $csvTransfer)
    {
        $query = Visit::query()
            ->with([
                'patient:id,patient_no,patient_series,patient_code,old_or_other_id,name,gender,age_years,dob,phone',
                'doctor:id,name',
                'invoice',
            ])
            ->withCount(['prescriptionItems', 'labInvestigations'])
            ->latest('visit_date')
            ->latest('id');

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->whereHas('patient', function ($pq) use ($search) {
                    $pq->where('name', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%")
                        ->orWhere('patient_no', 'like', "%{$search}%")
                        ->orWhere('patient_code', 'like', "%{$search}%")
                        ->orWhere('old_or_other_id', 'like', "%{$search}%");
                })
                    ->orWhereHas('doctor', function ($dq) use ($search) {
                        $dq->where('name', 'like', "%{$search}%");
                    })
                    ->orWhere('final_diagnosis', 'like', "%{$search}%")
                    ->orWhere('provisional_diagnosis', 'like', "%{$search}%")
                    ->orWhere('chief_complaint', 'like', "%{$search}%");
            });
        }

        if ($request->filled('doctor_id')) {
            $query->where('doctor_id', $request->doctor_id);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('date_filter')) {
            match ($request->date_filter) {
                'today' => $query->whereDate('visit_date', now()->toDateString()),
                'yesterday' => $query->whereDate('visit_date', now()->subDay()->toDateString()),
                'this_week' => $query->whereBetween('visit_date', [now()->startOfWeek()->toDateString(), now()->endOfWeek()->toDateString()]),
                'this_month' => $query->whereMonth('visit_date', now()->month)->whereYear('visit_date', now()->year),
                default => null,
            };
        }

        if ($request->filled('from_date')) {
            $query->whereDate('visit_date', '>=', $request->from_date);
        }
        if ($request->filled('to_date')) {
            $query->whereDate('visit_date', '<=', $request->to_date);
        }

        $visits = $query->get();

        $rows = $visits->map(function (Visit $v): array {
            $p = $v->patient;

            return [
                $v->visit_date ? $v->visit_date->format('Y-m-d') : '',
                $p?->patient_identifier ?? $p?->patient_code ?? "{$p?->patient_no}{$p?->patient_series}",
                $p?->name ?? 'N/A',
                ucfirst((string) ($p?->gender ?? '')),
                $v->age_summary ?? ($p?->age_years ? "{$p->age_years} Y" : ''),
                $p?->phone ?? '',
                $v->doctor?->name ?? 'Unassigned',
                $v->chief_complaint ?? '',
                $v->final_diagnosis ?: ($v->provisional_diagnosis ?: ''),
                ucfirst((string) $v->status),
                $v->prescription_items_count ?? 0,
                $v->lab_investigations_count ?? 0,
                $v->follow_up_date ? $v->follow_up_date->format('Y-m-d') : '',
                $v->invoice?->invoice_number ?? 'Unbilled',
                $v->invoice?->status ? ucfirst((string) $v->invoice->status) : 'Unbilled',
                $v->invoice?->total_amount ? number_format((float) $v->invoice->total_amount, 2) : '0.00',
            ];
        });

        return $csvTransfer->streamNumberedCsv(
            'visits-export-'.now()->format('Y-m-d-His').'.csv',
            [
                'Visit Date',
                'Patient ID',
                'Patient Name',
                'Gender',
                'Age',
                'Phone',
                'Doctor',
                'Chief Complaint',
                'Diagnosis',
                'Status',
                'Prescription Items',
                'Lab Investigations',
                'Follow-up Date',
                'Invoice Number',
                'Invoice Status',
                'Invoice Total',
            ],
            $rows
        );
    }

    public function create(Request $request)
    {
        $user = $request->user();
        $responsibleDoctor = $this->visitAuthorization->activeDoctor($user);
        $canViewPatients = $user->hasRole('Super Admin') || $user->can('patients.view');
        $patient = null;
        $initialPastVisits = [];
        $initialLastPrescription = null;
        $initialAttachments = [];

        if ($request->patient_id) {
            abort_unless($canViewPatients, 403);

            $selectColumns = [
                'id', 'patient_no', 'patient_series', 'patient_code', 'patient_category',
                'old_or_other_id', 'name', 'age_years', 'age_months', 'age_days', 'dob',
                'gender', 'phone', 'photo_path', 'manual_last_visit_date', 'legacy_visits_count',
            ];
            $canViewClinicalRecords = $user->hasRole('Super Admin') || $user->can('clinical_records.view');
            if ($canViewClinicalRecords) {
                $selectColumns[] = 'blood_group';
                $selectColumns[] = 'known_allergies';
                $selectColumns[] = 'medical_history';
            }

            $patient = Patient::select($selectColumns)->find($request->patient_id);

            if ($patient) {
                $patient->effective_last_visit_date = $patient->effective_last_visit_date;
                $patient->effective_visits_count = $patient->effective_visits_count;
                $patient->today_queue_token = $patient->todayQueueToken;
            }

            if ($patient && $canViewClinicalRecords) {
                $history = $this->clinicalHistoryService->buildForPatient($patient, $user, null, 15);
                $initialPastVisits = $history['past_visits'];
                $initialLastPrescription = $history['last_prescription'];
                $initialAttachments = $history['attachments'];
            }
        }

        VisitDraft::where('expires_at', '<=', now())->delete();
        $hasSavedDraft = ! $patient && VisitDraft::where('user_id', $user->id)
            ->where('expires_at', '>', now())
            ->exists();

        $settings = ClinicSetting::first();
        $prescriptionConfig = $settings ? $settings->getPrescriptionConfig() : ClinicSetting::defaultPrescriptionConfig();
        $practiceType = $settings->practice_type ?? 'homeopathy';

        $todayWaitingQueueTokens = PatientQueueToken::query()
            ->with(['patient:id,name,gender,age_years,age_months,age_days,phone,photo_path,patient_no,patient_series,old_or_other_id'])
            ->whereDate('token_date', now()->toDateString())
            ->whereIn('status', ['waiting', 'calling'])
            ->whereNotNull('patient_id')
            ->when($responsibleDoctor, function ($q) use ($responsibleDoctor) {
                $q->where(function ($sub) use ($responsibleDoctor) {
                    $sub->where('doctor_id', $responsibleDoctor->id)
                        ->orWhereNull('doctor_id');
                });
            })
            ->orderByRaw("CASE WHEN priority = 'urgent' THEN 0 ELSE 1 END")
            ->orderBy('token_number', 'asc')
            ->limit(15)
            ->get(['id', 'token_number', 'token_code', 'patient_id', 'status', 'doctor_id', 'priority', 'service_room']);

        return Inertia::render('Admin/Visits/Create', [
            'patient' => $patient,
            'initialPastVisits' => $initialPastVisits,
            'initialLastPrescription' => $initialLastPrescription,
            'initialAttachments' => $initialAttachments,
            'todayWaitingQueueTokens' => $todayWaitingQueueTokens,
            'responsibleDoctor' => $responsibleDoctor?->only(['id', 'name', 'credentials']),
            'canSelectDoctor' => $this->visitAuthorization->isSuperAdmin($user),
            'doctors' => ($this->visitAuthorization->isSuperAdmin($user)
                ? Doctor::query()
                    ->where('is_active', true)
                    ->orderBy('sort_order')
                    ->orderBy('name')
                    ->get(['id', 'name', 'name_bn', 'credentials', 'specialty', 'govt_reg_no'])
                : collect())->values(),
            'initialDoctorId' => $this->resolveInitialDoctorId($request, $user, $patient, $responsibleDoctor),
            'hasSavedDraft' => $hasSavedDraft,
            'draftOwnerToken' => VisitDraft::ownerTokenFor($user),
            'canFinalize' => $this->visitAuthorization->isSuperAdmin($user)
                ? Doctor::query()->where('is_active', true)->exists()
                : ($user->can('visits.finalize') && $responsibleDoctor !== null),
            'symptoms' => $this->consultationSymptoms(),
            'medicines' => Medicine::where('is_active', true)->get(),
            'pharmaceuticals' => Pharmaceutical::where('is_active', true)->orderBy('brand_name')->get(),
            'labInvestigations' => LabInvestigation::where('is_active', true)->get(),
            'practiceType' => $practiceType,
            'defaultAdvice' => AdviceItem::where('is_default', true)->get(),
            'defaultFood' => FoodRestriction::where('is_default', true)->get(),
            'prescriptionConfig' => $prescriptionConfig,
        ]);
    }

    public function store(StoreVisitRequest $request)
    {
        $validated = $request->validated();
        $user = $request->user();

        DB::transaction(function () use ($validated, $user): void {
            $doctor = $this->resolveVisitDoctor(
                $user,
                isset($validated['doctor_id']) ? (int) $validated['doctor_id'] : null,
                null,
                true,
            );
            $visit = Visit::create([
                'patient_id' => $validated['patient_id'],
                'doctor_id' => $doctor?->id,
                'visit_date' => $validated['visit_date'],
                'age_at_visit' => $validated['age_at_visit'] ?? null,
                'age_months' => $validated['age_months'] ?? null,
                'age_days' => $validated['age_days'] ?? null,
                'chief_complaint' => Visit::formatChiefComplaintText($validated['chief_complaint'], true),
                'bp_symptoms_notes' => $validated['bp_symptoms_notes'] ?? null,
                'diagnosis_notes' => $validated['diagnosis_notes'] ?? null,
                'provisional_diagnosis' => $validated['provisional_diagnosis'] ?? null,
                'final_diagnosis' => $validated['final_diagnosis'] ?? null,
                'physical_generals' => $validated['physical_generals'] ?? null,
                'follow_up_date' => $validated['follow_up_date'] ?? null,
                'status' => 'draft',
                'created_by' => $user->id,
            ]);

            $this->syncMissingPatientDemographics($validated);
            $this->syncVisitRelations($visit, $validated);
        });

        VisitDraft::where('user_id', $request->user()->id)->delete();

        return redirect()->route('admin.visits.index')->with('success', 'Visit saved.');
    }

    public function finalize(FinalizeVisitRequest $request, ?Visit $visit = null)
    {
        $validated = $request->validated();
        $user = $request->user();
        $visit = DB::transaction(function () use ($validated, $user, $visit, $request): Visit {
            if ($visit !== null) {
                $visit = Visit::query()->lockForUpdate()->findOrFail($visit->id);
            }

            $doctor = $this->resolveVisitDoctor(
                $user,
                isset($validated['doctor_id']) ? (int) $validated['doctor_id'] : null,
                $visit,
                true,
            );
            abort_unless($doctor !== null, 403, 'Finalization requires an active linked Doctor profile.');

            if ($visit === null) {
                $finalizedAt = now();
                $visit = Visit::create([
                    'patient_id' => $validated['patient_id'],
                    'doctor_id' => $doctor->id,
                    'visit_date' => $validated['visit_date'],
                    'age_at_visit' => $validated['age_at_visit'] ?? null,
                    'age_months' => $validated['age_months'] ?? null,
                    'age_days' => $validated['age_days'] ?? null,
                    'chief_complaint' => Visit::formatChiefComplaintText($validated['chief_complaint'], true),
                    'bp_symptoms_notes' => $validated['bp_symptoms_notes'] ?? null,
                    'diagnosis_notes' => $validated['diagnosis_notes'] ?? null,
                    'provisional_diagnosis' => $validated['provisional_diagnosis'] ?? null,
                    'final_diagnosis' => $validated['final_diagnosis'] ?? null,
                    'physical_generals' => $validated['physical_generals'] ?? null,
                    'follow_up_date' => $validated['follow_up_date'] ?? null,
                    'status' => 'finalized',
                    'prescription_status' => 'finalized',
                    'created_by' => $user->id,
                    'finalized_by' => $user->id,
                    'finalized_at' => $finalizedAt,
                    'prescriber_snapshot' => $this->prescriberSnapshot($doctor, $user, $finalizedAt),
                    'prescription_authorizer_snapshot' => $this->prescriberSnapshot($doctor, $user, $finalizedAt),
                ]);

            } else {
                abort_unless(
                    $this->visitAuthorization->canFinalizeDraft($user, $visit, $doctor),
                    403,
                    'Only the responsible Doctor can finalize this draft.',
                );

                $finalizedAt = now();
                $visit->update([
                    ...$this->validatedVisitAttributes($validated),
                    'doctor_id' => $doctor->id,
                    'status' => 'finalized',
                    'prescription_status' => 'finalized',
                    'finalized_by' => $user->id,
                    'finalized_at' => $finalizedAt,
                    'prescriber_snapshot' => $this->prescriberSnapshot($doctor, $user, $finalizedAt),
                    'prescription_authorizer_snapshot' => $this->prescriberSnapshot($doctor, $user, $finalizedAt),
                ]);
            }

            $this->syncMissingPatientDemographics($validated);
            $visit->update(['patient_snapshot' => $this->patientSnapshot($visit)]);
            $this->syncVisitRelations($visit, $validated);
            $this->snapshotActivePrescriptionItems($visit);

            $settings = ClinicSetting::query()->first();
            if ($settings?->auto_deduct_inventory) {
                app(InventoryService::class)->deductForPrescription($visit, $user);
            }

            if ($request->has('token_id')) {
                $token = PatientQueueToken::find($request->input('token_id'));
                if ($token) {
                    $token->update([
                        'visit_id' => $visit->id,
                        'status' => 'completed',
                        'completed_at' => now(),
                    ]);
                }
            }

            if (! empty($validated['sync_diagnosis_to_medical_history']) && ! empty($validated['final_diagnosis'])) {
                $patient = $visit->patient;
                if ($patient) {
                    $dateStr = $visit->visit_date ? $visit->visit_date->toDateString() : now()->toDateString();
                    $diagnosisEntry = "[Diagnosis on {$dateStr}]: ".trim($validated['final_diagnosis']);
                    $currentHistory = trim((string) $patient->medical_history);
                    if (! str_contains($currentHistory, trim($validated['final_diagnosis']))) {
                        $updatedHistory = $currentHistory !== '' ? "{$currentHistory}\n{$diagnosisEntry}" : $diagnosisEntry;
                        $patient->update(['medical_history' => $updatedHistory]);
                    }
                }
            }

            $smsConfig = $settings?->getSmsConfig() ?? ClinicSetting::defaultSmsConfig();
            if (! empty($smsConfig['sms_enabled']) && ! empty($smsConfig['auto_sms_prescriptions']) && $visit->patient?->phone) {
                try {
                    $template = $smsConfig['templates']['prescription_ready'] ?? 'Dear {patient_name}, your digital prescription is ready: {prescription_url}';
                    $msg = str_replace(
                        ['{patient_name}', '{doctor_name}', '{clinic_name}', '{prescription_url}'],
                        [$visit->patient->name, $doctor?->name ?? 'Doctor', $settings?->clinic_name_en ?? 'RemediQ Clinic', $visit->share_url],
                        $template
                    );
                    app(CommunicationService::class)->sendSms(
                        $visit->patient->phone,
                        $msg,
                        'prescription_ready',
                        $visit->patient_id,
                        $user
                    );
                } catch (\Throwable $e) {
                    // Fail-safe
                }
            }

            return $visit;
        });

        VisitDraft::where('user_id', $user->id)->delete();

        $targetRoute = ($request->input('redirect_to') === 'show')
            ? 'admin.visits.show'
            : ($request->input('redirect_to') === 'index' ? 'admin.visits.index' : ($visit->wasRecentlyCreated ? 'admin.visits.index' : 'admin.visits.show'));
        $targetParams = $targetRoute === 'admin.visits.show' ? $visit->id : [];

        return redirect()
            ->route($targetRoute, $targetParams)
            ->with('success', 'Visit finalized by the authorized prescriber.');
    }

    public function show(Request $request, Visit $visit)
    {
        $visit->ensureShareToken();

        $visit->load([
            'patient',
            'doctor',
            'finalizedBy:id,name',
            'amendments.amendedBy:id,name',
            'amendments.amendedByDoctor:id,name',
            'symptoms',
            'prescriptionItems.medicine',
            'prescriptionItems.pharmaceutical',
            'adviceItems',
            'foodRestrictions',
            'labInvestigations',
            'vital',
        ]);

        $prescriptionHistory = $visit->prescriptionItems()
            ->withTrashed()
            ->with(['medicine', 'pharmaceutical'])
            ->orderBy('prescription_version')
            ->orderBy('sort_order')
            ->get();

        $this->clinicalAccessAudit->visitDetailViewed($request, $request->user(), $visit);

        $settings = ClinicSetting::first();
        $prescriptionConfig = $settings ? $settings->getPrescriptionConfig() : ClinicSetting::defaultPrescriptionConfig();
        $rxDisplayMap = $this->prescriptionDisclosure->buildItemDisplayMap(
            $visit->prescriptionItems,
            $prescriptionConfig,
            PrescriptionDisclosureService::OVERRIDE_AUTO,
            true,
        );

        return Inertia::render('Admin/Visits/Show', [
            'visit' => $visit,
            'prescriptionHistory' => $prescriptionHistory,
            'canCancelPrescription' => $this->visitAuthorization->canCancelPrescription($request->user(), $visit),
            'practiceType' => $settings?->practice_type ?? 'homeopathy',
            'prescriptionConfig' => $prescriptionConfig,
            'rxDisplayMap' => $rxDisplayMap,
        ]);
    }

    public function edit(Visit $visit)
    {
        $user = request()->user();
        abort_unless($user !== null && $this->visitAuthorization->canEdit($user, $visit), 403);

        $visit->load([
            'patient',
            'doctor',
            'symptoms',
            'prescriptionItems.medicine',
            'prescriptionItems.pharmaceutical',
            'adviceItems',
            'foodRestrictions',
            'labInvestigations',
            'vital',
        ]);

        $settings = ClinicSetting::first();
        $prescriptionConfig = $settings ? $settings->getPrescriptionConfig() : ClinicSetting::defaultPrescriptionConfig();
        $practiceType = $settings->practice_type ?? 'homeopathy';

        $isSuperAdmin = $this->visitAuthorization->isSuperAdmin($user);
        $activeDoctors = $isSuperAdmin
            ? Doctor::query()
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get(['id', 'name', 'name_bn', 'credentials', 'specialty', 'govt_reg_no'])
            : collect();

        $initialDoctorId = $visit->doctor_id;
        if ($isSuperAdmin && $visit->status === 'draft' && $initialDoctorId === null && $activeDoctors->count() === 1) {
            $initialDoctorId = $activeDoctors->first()->id;
        }

        $initialPastVisits = [];
        $initialLastPrescription = null;
        $initialAttachments = [];
        $canViewClinicalRecords = $user->hasRole('Super Admin') || $user->can('clinical_records.view');

        if ($visit->patient) {
            $visit->patient->effective_last_visit_date = $visit->patient->effective_last_visit_date;
            $visit->patient->effective_visits_count = $visit->patient->effective_visits_count;
            $visit->patient->today_queue_token = $visit->patient->todayQueueToken;

            if ($canViewClinicalRecords) {
                $history = $this->clinicalHistoryService->buildForPatient($visit->patient, $user, $visit->id, 15);
                $initialPastVisits = $history['past_visits'];
                $initialLastPrescription = $history['last_prescription'];
                $initialAttachments = $history['attachments'];
            }
        }

        return Inertia::render('Admin/Visits/Edit', [
            'visit' => $visit,
            'initialPastVisits' => $initialPastVisits,
            'initialLastPrescription' => $initialLastPrescription,
            'initialAttachments' => $initialAttachments,
            'canSelectDoctor' => $isSuperAdmin && $visit->status === 'draft',
            'doctors' => $activeDoctors->values(),
            'initialDoctorId' => $initialDoctorId,
            'canFinalize' => $isSuperAdmin
                ? ($visit->doctor_id !== null || $activeDoctors->isNotEmpty())
                : ($user->can('visits.finalize') && $user->doctorProfile()->where('is_active', true)->exists()),
            'symptoms' => $this->consultationSymptoms($visit->symptoms->pluck('id')->all()),
            'medicines' => Medicine::where('is_active', true)->get(),
            'pharmaceuticals' => Pharmaceutical::where('is_active', true)->orderBy('brand_name')->get(),
            'labInvestigations' => LabInvestigation::where('is_active', true)->get(),
            'practiceType' => $practiceType,
            'allAdvice' => AdviceItem::all(),
            'allFood' => FoodRestriction::all(),
            'prescriptionConfig' => $prescriptionConfig,
        ]);
    }

    public function update(UpdateVisitRequest $request, Visit $visit)
    {
        $validated = $request->validated();
        $isAmendment = $visit->status === 'finalized';
        $amendmentReason = $validated['amendment_reason'] ?? null;
        $changedFields = $isAmendment ? $this->changedVisitFields($visit, $validated) : [];
        unset($validated['amendment_reason']);

        $user = $request->user();
        $prescriptionAuthorizer = null;

        DB::transaction(function () use ($validated, $visit, $user, $isAmendment, $amendmentReason, $changedFields, $prescriptionAuthorizer): void {
            $visit = Visit::query()->lockForUpdate()->findOrFail($visit->id);
            $isSuperAdmin = $this->visitAuthorization->isSuperAdmin($user);
            $doctor = $isSuperAdmin
                ? $this->resolveVisitDoctor(
                    $user,
                    $isAmendment ? $visit->doctor_id : (isset($validated['doctor_id']) ? (int) $validated['doctor_id'] : null),
                    $visit,
                    true,
                    $isAmendment,
                )
                : $this->visitAuthorization->activeDoctor($user, true);

            abort_unless(
                $visit->status === ($isAmendment ? 'finalized' : 'draft')
                    && $this->visitAuthorization->canEditWithDoctor($user, $visit, $doctor),
                403,
                'This visit changed state before the update could be saved.',
            );

            if ($isAmendment && in_array('prescription_items', $changedFields, true)) {
                abort_unless($doctor !== null, 403, 'Prescription amendments require an active linked prescriber profile.');
                $prescriptionAuthorizer = $this->prescriberSnapshot($doctor, $user, now());
            }

            $prescriptionVersion = $isAmendment
                ? (int) $visit->prescriptionItems()->withTrashed()->max('prescription_version')
                    + (in_array('prescription_items', $changedFields, true) ? 1 : 0)
                : 1;

            $visitAttributes = $this->validatedVisitAttributes($validated);
            if ($isSuperAdmin && ! $isAmendment && array_key_exists('doctor_id', $validated)) {
                $visitAttributes['doctor_id'] = $validated['doctor_id'];
            }

            $visit->update([
                ...$visitAttributes,
                'status' => $visit->status,
                'prescription_status' => $isAmendment && in_array('prescription_items', $changedFields, true)
                    ? 'amended'
                    : $visit->prescription_status,
                'prescription_authorizer_snapshot' => $prescriptionAuthorizer ?? $visit->prescription_authorizer_snapshot,
            ]);

            $relationUpdates = $validated;

            if ($isAmendment && ! in_array('prescription_items', $changedFields, true)) {
                unset($relationUpdates['prescription_items']);
            }

            $this->syncVisitRelations($visit, $relationUpdates, $prescriptionVersion, $prescriptionAuthorizer);

            if ($isAmendment) {
                VisitAmendment::create([
                    'visit_id' => $visit->id,
                    'amended_by' => $user->id,
                    'reason' => trim((string) ($amendmentReason ?? '')),
                    'changed_fields' => $changedFields,
                ]);
            }
        });

        return redirect()->route('admin.visits.show', $visit->id)
            ->with('success', $isAmendment ? 'Visit amendment recorded.' : 'Visit updated.');
    }

    public function destroy(Visit $visit)
    {
        $user = request()->user();
        abort_unless($user !== null, 403);

        DB::transaction(function () use ($visit, $user): void {
            $visit = Visit::query()->lockForUpdate()->findOrFail($visit->id);
            $doctor = $this->visitAuthorization->activeDoctor($user, true);
            abort_unless($this->visitAuthorization->canDeleteDraft($user, $visit, $doctor), 403);

            $visit->delete();
        });

        return redirect()->route('admin.visits.index')->with('success', 'Visit deleted.');
    }

    public function cancelPrescription(CancelPrescriptionRequest $request, Visit $visit)
    {
        $user = $request->user();
        $reason = $request->validated('reason');

        DB::transaction(function () use ($visit, $user, $reason): void {
            $user = User::query()->lockForUpdate()->findOrFail($user->id);
            abort_unless($user->is_active, 403, 'Active accounts are required to cancel prescriptions.');

            $visit = Visit::query()->lockForUpdate()->findOrFail($visit->id);
            $doctor = $this->visitAuthorization->isSuperAdmin($user)
                ? ($visit->doctor_id ? Doctor::query()->lockForUpdate()->find($visit->doctor_id) : null)
                : $this->visitAuthorization->activeDoctor($user, true);
            abort_unless(
                $this->visitAuthorization->canCancelPrescriptionWithDoctor($user, $visit, $doctor),
                403,
                'You are not authorized to cancel this prescription.',
            );

            $cancelledAt = now();

            $visit->update([
                'prescription_status' => 'cancelled',
                'cancelled_by' => $user->id,
                'cancelled_at' => $cancelledAt,
            ]);

            VisitAmendment::create([
                'visit_id' => $visit->id,
                'amended_by' => $user->id,
                'amended_by_doctor_id' => $doctor?->id,
                'reason' => $reason,
                'changed_fields' => ['prescription_status'],
            ]);
        });

        return redirect()->route('admin.visits.show', $visit->id)->with('success', 'Prescription cancelled and recorded.');
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function validatedVisitAttributes(array $validated): array
    {
        return [
            'patient_id' => $validated['patient_id'],
            'visit_date' => $validated['visit_date'],
            'age_at_visit' => $validated['age_at_visit'] ?? null,
            'age_months' => $validated['age_months'] ?? null,
            'age_days' => $validated['age_days'] ?? null,
            'chief_complaint' => Visit::formatChiefComplaintText($validated['chief_complaint'], true),
            'bp_symptoms_notes' => $validated['bp_symptoms_notes'] ?? null,
            'diagnosis_notes' => $validated['diagnosis_notes'] ?? null,
            'provisional_diagnosis' => $validated['provisional_diagnosis'] ?? null,
            'final_diagnosis' => $validated['final_diagnosis'] ?? null,
            'physical_generals' => $validated['physical_generals'] ?? null,
            'follow_up_date' => $validated['follow_up_date'] ?? null,
        ];
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function syncMissingPatientDemographics(array $validated): void
    {
        $patient = Patient::find($validated['patient_id']);

        if ($patient === null) {
            return;
        }

        $patientUpdates = [];

        if (! empty($validated['patient_dob']) && empty($patient->dob)) {
            $patientUpdates['dob'] = $validated['patient_dob'];
        }

        foreach (['age_at_visit' => 'age_years', 'age_months' => 'age_months', 'age_days' => 'age_days'] as $input => $attribute) {
            if (isset($validated[$input]) && is_null($patient->{$attribute})) {
                $patientUpdates[$attribute] = $validated[$input];
            }
        }

        if ($patientUpdates !== []) {
            $patient->update($patientUpdates);
        }
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function syncVisitRelations(Visit $visit, array $validated, int $prescriptionVersion = 1, ?array $authorizerSnapshot = null): void
    {
        foreach ([
            'symptoms' => 'symptoms',
            'advice_items' => 'adviceItems',
            'food_restrictions' => 'foodRestrictions',
        ] as $input => $relation) {
            if (isset($validated[$input])) {
                $visit->{$relation}()->sync($validated[$input]);
            }
        }

        if (array_key_exists('lab_investigations', $validated)) {
            $visit->labInvestigations()->delete();
            foreach ($validated['lab_investigations'] as $lab) {
                if (! empty($lab['test_name'])) {
                    $visit->labInvestigations()->create([
                        'lab_investigation_id' => $lab['lab_investigation_id'] ?? null,
                        'test_name' => $lab['test_name'],
                        'instructions' => $lab['instructions'] ?? null,
                        'status' => $lab['status'] ?? 'ordered',
                    ]);
                }
            }
        }

        if (array_key_exists('vitals', $validated) && is_array($validated['vitals'])) {
            $vitalsData = $validated['vitals'];
            $hasAnyVital = collect($vitalsData)->filter(fn ($v) => $v !== null && $v !== '')->isNotEmpty();
            if ($hasAnyVital) {
                $height = isset($vitalsData['height_cm']) && is_numeric($vitalsData['height_cm']) ? (float) $vitalsData['height_cm'] : null;
                $weight = isset($vitalsData['weight_kg']) && is_numeric($vitalsData['weight_kg']) ? (float) $vitalsData['weight_kg'] : null;
                $bmi = isset($vitalsData['bmi']) && is_numeric($vitalsData['bmi'])
                    ? (float) $vitalsData['bmi']
                    : PatientVital::calculateBmi($weight, $height);

                PatientVital::updateOrCreate(
                    ['visit_id' => $visit->id],
                    [
                        'patient_id' => $visit->patient_id,
                        'bp_systolic' => ! empty($vitalsData['bp_systolic']) ? (int) $vitalsData['bp_systolic'] : null,
                        'bp_diastolic' => ! empty($vitalsData['bp_diastolic']) ? (int) $vitalsData['bp_diastolic'] : null,
                        'pulse_rate' => ! empty($vitalsData['pulse_rate']) ? (int) $vitalsData['pulse_rate'] : null,
                        'temperature_f' => isset($vitalsData['temperature_f']) && is_numeric($vitalsData['temperature_f']) ? (float) $vitalsData['temperature_f'] : null,
                        'respiratory_rate' => ! empty($vitalsData['respiratory_rate']) ? (int) $vitalsData['respiratory_rate'] : null,
                        'spo2' => ! empty($vitalsData['spo2']) ? (int) $vitalsData['spo2'] : null,
                        'weight_kg' => $weight,
                        'height_cm' => $height,
                        'bmi' => $bmi,
                        'blood_sugar_rbs' => isset($vitalsData['blood_sugar_rbs']) && is_numeric($vitalsData['blood_sugar_rbs']) ? (float) $vitalsData['blood_sugar_rbs'] : null,
                        'blood_sugar_fbs' => isset($vitalsData['blood_sugar_fbs']) && is_numeric($vitalsData['blood_sugar_fbs']) ? (float) $vitalsData['blood_sugar_fbs'] : null,
                        'notes' => $vitalsData['notes'] ?? null,
                        'recorded_by' => auth()->id() ?? $visit->created_by,
                    ]
                );
            }
        }

        if (! isset($validated['prescription_items'])) {
            return;
        }

        $visit->prescriptionItems()->each(fn (PrescriptionItem $item) => $item->delete());

        $medicineIds = collect($validated['prescription_items'])
            ->pluck('medicine_id')
            ->filter();
        $medicines = Medicine::query()
            ->whereIn('id', $medicineIds)
            ->get()
            ->keyBy('id');

        $pharmaceuticalIds = collect($validated['prescription_items'])
            ->pluck('pharmaceutical_id')
            ->filter();
        $pharmaceuticals = Pharmaceutical::query()
            ->whereIn('id', $pharmaceuticalIds)
            ->get()
            ->keyBy('id');

        $settings = ClinicSetting::first();
        $prescriptionConfig = $settings ? $settings->getPrescriptionConfig() : ClinicSetting::defaultPrescriptionConfig();
        $hasDurationColumns = Schema::hasColumns('prescription_items', ['duration_mode', 'duration_label']);
        $hasDisclosureColumns = Schema::hasColumns('prescription_items', ['is_secret_formula', 'formula_label']);

        foreach ($validated['prescription_items'] as $index => $item) {
            $isPharma = ($item['item_type'] ?? '') === 'pharmaceutical' || ! empty($item['pharmaceutical_id']) || ! empty($item['brand_name']);
            $medicine = ! empty($item['medicine_id']) ? $medicines->get($item['medicine_id']) : null;
            $pharma = ! empty($item['pharmaceutical_id']) ? $pharmaceuticals->get($item['pharmaceutical_id']) : null;

            $brandName = $item['brand_name'] ?? $pharma?->brand_name;
            $genericName = $item['generic_name'] ?? $pharma?->generic_name;
            $strength = $item['strength'] ?? $pharma?->strength;
            $dosageForm = $item['dosage_form'] ?? $pharma?->dosage_form;
            $duration = $this->normalizeItemDuration($item, $prescriptionConfig);
            $disclosure = $this->prescriptionDisclosure->normalizeDisclosureAttributes([
                ...$item,
                'item_type' => $isPharma ? 'pharmaceutical' : 'remedy',
            ], $prescriptionConfig);

            $defaultDilution = $isPharma ? '' : trim((string) ($prescriptionConfig['dilution_instructions'][0] ?? ''));
            $resolvedDilution = $item['dilution_note'] ?? $defaultDilution;

            $createPayload = [
                'visit_id' => $visit->id,
                'prescription_version' => $prescriptionVersion,
                'item_type' => $isPharma ? 'pharmaceutical' : 'remedy',
                'medicine_id' => $isPharma ? null : ($item['medicine_id'] ?? null),
                'pharmaceutical_id' => $pharma?->id ?? ($item['pharmaceutical_id'] ?? null),
                'brand_name' => $brandName,
                'generic_name' => $genericName,
                'strength' => $strength,
                'dosage_form' => $dosageForm,
                'sort_order' => $index,
                'timing' => $item['timing'],
                'before_after' => $item['before_after'],
                'dose_qty' => $item['dose_qty'],
                'dose_unit' => $item['dose_unit'],
                'dilution_note' => $resolvedDilution,
                'duration_days' => $duration['duration_days'],
                'prescription_snapshot' => $this->buildPrescriptionSnapshot($medicine, [
                    ...$item,
                    'item_type' => $isPharma ? 'pharmaceutical' : 'remedy',
                    'brand_name' => $brandName,
                    'generic_name' => $genericName,
                    'strength' => $strength,
                    'dosage_form' => $dosageForm,
                    'dilution_note' => $resolvedDilution,
                    'duration_days' => $duration['duration_days'],
                    'duration_mode' => $duration['duration_mode'],
                    'duration_label' => $duration['duration_label'],
                    'duration_label_bn' => $duration['duration_label_bn'],
                    'is_secret_formula' => $disclosure['is_secret_formula'],
                    'formula_label' => $disclosure['formula_label'],
                ], $authorizerSnapshot, $pharma),
            ];

            if ($hasDurationColumns) {
                $createPayload['duration_mode'] = $duration['duration_mode'];
                $createPayload['duration_label'] = $duration['duration_label'];
            }

            if ($hasDisclosureColumns) {
                $createPayload['is_secret_formula'] = $disclosure['is_secret_formula'];
                $createPayload['formula_label'] = $disclosure['formula_label'];
            }

            PrescriptionItem::create($createPayload);
        }
    }

    /**
     * @param  array<string, mixed>  $directions
     * @return array<string, mixed>
     */
    private function buildPrescriptionSnapshot(
        ?Medicine $medicine,
        array $directions,
        ?array $authorizerSnapshot = null,
        ?Pharmaceutical $pharma = null
    ): array {
        $isPharma = ($directions['item_type'] ?? '') === 'pharmaceutical' || $pharma !== null || ! empty($directions['brand_name']);

        return [
            'item_type' => $isPharma ? 'pharmaceutical' : 'remedy',
            'medicine_id' => $medicine?->id,
            'medicine_name' => $medicine?->name,
            'potency' => $medicine?->potency,
            'formulation' => $medicine?->form,
            'catalog_instruction' => $medicine?->default_instruction,
            'is_secret_formula' => ! $isPharma && (bool) ($directions['is_secret_formula'] ?? false),
            'formula_label' => ! $isPharma && ! empty($directions['is_secret_formula']) ? ($directions['formula_label'] ?? null) : null,
            'pharmaceutical_id' => $pharma?->id ?? ($directions['pharmaceutical_id'] ?? null),
            'brand_name' => $directions['brand_name'] ?? $pharma?->brand_name,
            'generic_name' => $directions['generic_name'] ?? $pharma?->generic_name,
            'strength' => $directions['strength'] ?? $pharma?->strength,
            'dosage_form' => $directions['dosage_form'] ?? $pharma?->dosage_form,
            'authorizer' => $authorizerSnapshot,
            'provenance' => [
                'kind' => 'prescriber_authorized_capture',
                'status' => 'captured_at_authorization',
                'captured_at' => now()->toISOString(),
            ],
            'directions' => [
                'timing' => $directions['timing'] ?? [],
                'before_after' => $directions['before_after'] ?? null,
                'dose_qty' => $directions['dose_qty'] ?? null,
                'dose_unit' => $directions['dose_unit'] ?? null,
                'dilution_note' => $directions['dilution_note'] ?? null,
                'duration_days' => $directions['duration_days'] ?? null,
                'duration_mode' => $directions['duration_mode'] ?? null,
                'duration_label' => $directions['duration_label'] ?? null,
                'duration_label_bn' => $directions['duration_label_bn'] ?? null,
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $item
     * @param  array<string, mixed>  $prescriptionConfig
     * @return array{duration_days: ?int, duration_mode: ?string, duration_label: ?string, duration_label_bn: ?string}
     */
    private function normalizeItemDuration(array $item, array $prescriptionConfig): array
    {
        $rawMode = isset($item['duration_mode']) && $item['duration_mode'] !== '' ? (string) $item['duration_mode'] : null;
        $rawDays = isset($item['duration_days']) && $item['duration_days'] !== '' ? (int) $item['duration_days'] : null;

        if ($rawMode === 'continue') {
            $labelEn = trim((string) ($item['duration_label'] ?? ''));
            if ($labelEn === '') {
                $labelEn = (string) ($prescriptionConfig['continue_label_en'] ?? 'Continue');
            }

            return [
                'duration_days' => null,
                'duration_mode' => 'continue',
                'duration_label' => $labelEn,
                'duration_label_bn' => (string) ($prescriptionConfig['continue_label_bn'] ?? 'চলবে'),
            ];
        }

        if ($rawDays !== null) {
            return [
                'duration_days' => $rawDays,
                'duration_mode' => 'days',
                'duration_label' => null,
                'duration_label_bn' => null,
            ];
        }

        return [
            'duration_days' => null,
            'duration_mode' => $rawMode === 'days' ? 'days' : null,
            'duration_label' => null,
            'duration_label_bn' => null,
        ];
    }

    private function snapshotActivePrescriptionItems(Visit $visit): void
    {
        $settings = ClinicSetting::first();
        $prescriptionConfig = $settings ? $settings->getPrescriptionConfig() : ClinicSetting::defaultPrescriptionConfig();

        $visit->prescriptionItems()->with(['medicine', 'pharmaceutical'])->get()->each(function (PrescriptionItem $item) use ($visit, $prescriptionConfig): void {
            $existingSnapshot = is_array($item->prescription_snapshot) ? $item->prescription_snapshot : [];
            $existingDirections = is_array($existingSnapshot['directions'] ?? null)
                ? $existingSnapshot['directions']
                : [];
            $duration = $this->normalizeItemDuration([
                'duration_days' => $item->duration_days ?? ($existingDirections['duration_days'] ?? null),
                'duration_mode' => $item->duration_mode ?? ($existingDirections['duration_mode'] ?? null),
                'duration_label' => $item->duration_label ?? ($existingDirections['duration_label'] ?? null),
            ], $prescriptionConfig);
            $isPharma = $this->prescriptionDisclosure->isPharmaceutical($item);
            $disclosure = $this->prescriptionDisclosure->normalizeDisclosureAttributes([
                'item_type' => $isPharma ? 'pharmaceutical' : 'remedy',
                'is_secret_formula' => $item->is_secret_formula ?? ($existingSnapshot['is_secret_formula'] ?? false),
                'formula_label' => $item->formula_label ?? ($existingSnapshot['formula_label'] ?? null),
            ], $prescriptionConfig);

            $item->update([
                'prescription_snapshot' => $this->buildPrescriptionSnapshot($item->medicine, [
                    'item_type' => $item->item_type,
                    'brand_name' => $item->brand_name,
                    'generic_name' => $item->generic_name,
                    'strength' => $item->strength,
                    'dosage_form' => $item->dosage_form,
                    'timing' => $item->timing,
                    'before_after' => $item->before_after,
                    'dose_qty' => $item->dose_qty,
                    'dose_unit' => $item->dose_unit,
                    'dilution_note' => $item->dilution_note,
                    'duration_days' => $duration['duration_days'],
                    'duration_mode' => $duration['duration_mode'],
                    'duration_label' => $duration['duration_label'],
                    'duration_label_bn' => $duration['duration_label_bn'] ?? ($existingDirections['duration_label_bn'] ?? null),
                    'is_secret_formula' => $disclosure['is_secret_formula'],
                    'formula_label' => $disclosure['formula_label'],
                ], $visit->prescription_authorizer_snapshot ?? $visit->prescriber_snapshot, $item->pharmaceutical),
            ]);
        });
    }

    private function resolveVisitDoctor(
        User $user,
        ?int $requestedDoctorId = null,
        ?Visit $existingVisit = null,
        bool $lockForUpdate = false,
        bool $allowInactiveExisting = false,
    ): ?Doctor {
        if ($this->visitAuthorization->isSuperAdmin($user)) {
            $doctorId = $requestedDoctorId ?? $existingVisit?->doctor_id;
            if ($doctorId === null) {
                return null;
            }

            $query = Doctor::query()->whereKey($doctorId);
            if (! ($allowInactiveExisting && $existingVisit?->status === 'finalized' && (int) $doctorId === (int) $existingVisit->doctor_id)) {
                $query->where('is_active', true);
            }
            if ($lockForUpdate) {
                $query->lockForUpdate();
            }

            return $query->first();
        }

        return $this->visitAuthorization->activeDoctor($user, $lockForUpdate);
    }

    private function resolveInitialDoctorId(
        Request $request,
        User $user,
        ?Patient $patient,
        ?Doctor $responsibleDoctor,
    ): ?int {
        if (! $this->visitAuthorization->isSuperAdmin($user)) {
            return $responsibleDoctor?->id;
        }

        $activeIds = Doctor::query()->where('is_active', true)->orderBy('sort_order')->orderBy('name')->pluck('id');
        if ($activeIds->isEmpty()) {
            return null;
        }

        $requestedDoctorId = $request->integer('doctor_id');
        if ($requestedDoctorId > 0 && $activeIds->contains($requestedDoctorId)) {
            return $requestedDoctorId;
        }

        $requestedTokenId = $request->integer('token_id');
        if ($requestedTokenId > 0) {
            $tokenRecordDoctorId = (int) (PatientQueueToken::query()->whereKey($requestedTokenId)->value('doctor_id') ?? 0);
            if ($tokenRecordDoctorId > 0 && $activeIds->contains($tokenRecordDoctorId)) {
                return $tokenRecordDoctorId;
            }
        }

        $tokenDoctorId = (int) ($patient?->today_queue_token?->doctor_id ?? 0);
        if ($tokenDoctorId > 0 && $activeIds->contains($tokenDoctorId)) {
            return $tokenDoctorId;
        }

        if ($responsibleDoctor !== null && $activeIds->contains($responsibleDoctor->id)) {
            return $responsibleDoctor->id;
        }

        return $activeIds->count() === 1 ? (int) $activeIds->first() : null;
    }

    /**
     * @return array<string, int|string|null>
     */
    private function prescriberSnapshot(Doctor $doctor, User $user, Carbon $finalizedAt): array
    {
        return [
            'doctor_id' => $doctor->id,
            'doctor_name' => $doctor->name,
            'doctor_name_bn' => $doctor->name_bn,
            'credentials' => $doctor->credentials,
            'credentials_bn' => $doctor->credentials_bn,
            'specialty' => $doctor->specialty,
            'specialty_bn' => $doctor->specialty_bn,
            'registration_number' => $doctor->govt_reg_no,
            'authorized_by_user_id' => $user->id,
            'authorized_by_name' => $user->name,
            'authorized_at' => $finalizedAt->toISOString(),
        ];
    }

    /**
     * @return array<string, int|string|null>
     */
    private function patientSnapshot(Visit $visit): array
    {
        $patient = $visit->patient()->firstOrFail();

        return [
            'patient_id' => $patient->id,
            'patient_identifier' => $patient->patient_identifier,
            'old_or_other_id' => $patient->old_or_other_id,
            'name' => $patient->name,
            'gender' => $patient->gender,
            'blood_group' => $patient->blood_group,
            'phone' => $patient->phone,
        ];
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<int, string>
     */
    private function changedVisitFields(Visit $visit, array $validated): array
    {
        $changedFields = [];

        foreach ([
            'patient_id', 'visit_date', 'age_at_visit', 'age_months', 'age_days',
            'chief_complaint', 'bp_symptoms_notes', 'diagnosis_notes', 'provisional_diagnosis', 'final_diagnosis', 'physical_generals', 'follow_up_date',
        ] as $field) {
            $before = $visit->{$field};
            $after = $validated[$field] ?? null;

            if ($before instanceof \DateTimeInterface) {
                $before = $before->format('Y-m-d');
            }

            if (is_array($before) || is_array($after)) {
                if (($before ?? []) !== ($after ?? [])) {
                    $changedFields[] = $field;
                }

                continue;
            }

            if ((string) ($before ?? '') !== (string) ($after ?? '')) {
                $changedFields[] = $field;
            }
        }

        foreach ([
            'symptoms' => 'symptoms',
            'advice_items' => 'adviceItems',
            'food_restrictions' => 'foodRestrictions',
        ] as $input => $relation) {
            if (! array_key_exists($input, $validated)) {
                continue;
            }

            $before = $visit->{$relation}()->get()->modelKeys();
            $before = array_map('intval', $before);
            sort($before);
            $after = collect($validated[$input])->map(fn ($id) => (int) $id)->sort()->values()->all();

            if ($before !== $after) {
                $changedFields[] = $input;
            }
        }

        if (array_key_exists('prescription_items', $validated)) {
            $settings = ClinicSetting::first();
            $prescriptionConfig = $settings ? $settings->getPrescriptionConfig() : ClinicSetting::defaultPrescriptionConfig();
            $normalizeItem = function (array $row) use ($prescriptionConfig): array {
                $isPharma = ($row['item_type'] ?? '') === 'pharmaceutical'
                    || ! empty($row['pharmaceutical_id'])
                    || ! empty($row['brand_name']);
                $duration = $this->normalizeItemDuration($row, $prescriptionConfig);
                $disclosure = $this->prescriptionDisclosure->normalizeDisclosureAttributes([
                    ...$row,
                    'item_type' => $isPharma ? 'pharmaceutical' : 'remedy',
                ], $prescriptionConfig);

                return [
                    'item_type' => $isPharma ? 'pharmaceutical' : 'remedy',
                    'medicine_id' => $isPharma ? null : (isset($row['medicine_id']) ? (int) $row['medicine_id'] : null),
                    'pharmaceutical_id' => isset($row['pharmaceutical_id']) ? (int) $row['pharmaceutical_id'] : null,
                    'brand_name' => $row['brand_name'] ?? null,
                    'generic_name' => $row['generic_name'] ?? null,
                    'strength' => $row['strength'] ?? null,
                    'dosage_form' => $row['dosage_form'] ?? null,
                    'timing' => $row['timing'] ?? [],
                    'before_after' => $row['before_after'] ?? '',
                    'dose_qty' => (string) ($row['dose_qty'] ?? ''),
                    'dose_unit' => $row['dose_unit'] ?? '',
                    'dilution_note' => $row['dilution_note'] ?? ($isPharma ? '' : trim((string) ($prescriptionConfig['dilution_instructions'][0] ?? ''))),
                    'duration_days' => $duration['duration_days'],
                    'duration_mode' => $duration['duration_mode'],
                    'duration_label' => $duration['duration_label'],
                    'is_secret_formula' => $disclosure['is_secret_formula'],
                    'formula_label' => $disclosure['formula_label'],
                ];
            };

            $before = $visit->prescriptionItems()->orderBy('sort_order')->get()->map(function (PrescriptionItem $item) use ($normalizeItem): array {
                $existingSnapshot = is_array($item->prescription_snapshot) ? $item->prescription_snapshot : [];
                $existingDirections = is_array($existingSnapshot['directions'] ?? null)
                    ? $existingSnapshot['directions']
                    : [];

                return $normalizeItem([
                    'item_type' => $item->item_type,
                    'medicine_id' => $item->medicine_id,
                    'pharmaceutical_id' => $item->pharmaceutical_id,
                    'brand_name' => $item->brand_name,
                    'generic_name' => $item->generic_name,
                    'strength' => $item->strength,
                    'dosage_form' => $item->dosage_form,
                    'timing' => $item->timing,
                    'before_after' => $item->before_after,
                    'dose_qty' => $item->dose_qty,
                    'dose_unit' => $item->dose_unit,
                    'dilution_note' => $item->dilution_note,
                    'duration_days' => $item->duration_days,
                    'duration_mode' => $item->duration_mode ?? ($existingDirections['duration_mode'] ?? null),
                    'duration_label' => $item->duration_label ?? ($existingDirections['duration_label'] ?? null),
                    'is_secret_formula' => $item->is_secret_formula ?? ($existingSnapshot['is_secret_formula'] ?? false),
                    'formula_label' => $item->formula_label ?? ($existingSnapshot['formula_label'] ?? null),
                ]);
            })->values()->all();

            $after = collect($validated['prescription_items'])
                ->map(fn (array $item): array => $normalizeItem($item))
                ->values()
                ->all();

            if ($before !== $after) {
                $changedFields[] = 'prescription_items';
            }
        }

        return array_values(array_unique($changedFields));
    }

    public function suggestions(SymptomMedicineSuggestionRequest $request)
    {
        $symptomIds = $request->validated('symptoms');
        if (empty($symptomIds)) {
            return response()->json([]);
        }
        $suggestions = DB::table('symptom_medicine_map')
            ->join('symptoms', 'symptoms.id', '=', 'symptom_medicine_map.symptom_id')
            ->join('medicines', 'medicines.id', '=', 'symptom_medicine_map.medicine_id')
            ->select(
                'symptom_medicine_map.medicine_id',
                DB::raw('COUNT(DISTINCT symptom_medicine_map.symptom_id) AS reference_match_count'),
                DB::raw('SUM(symptom_medicine_map.priority) AS cumulative_grade'),
                DB::raw('MAX(symptom_medicine_map.priority) AS best_priority')
            )
            ->whereIn('symptom_medicine_map.symptom_id', $symptomIds)
            ->where('symptom_medicine_map.review_status', 'approved')
            ->where('symptom_medicine_map.is_approved', true)
            ->whereNull('symptom_medicine_map.deleted_at')
            ->where('symptoms.is_active', true)
            ->where('medicines.is_active', true)
            ->groupBy('symptom_medicine_map.medicine_id')
            ->orderByDesc('reference_match_count')
            ->orderByDesc('cumulative_grade')
            ->orderByDesc('best_priority')
            ->limit(15)
            ->get();

        $medicineIds = $suggestions->pluck('medicine_id');
        $medicines = Medicine::whereIn('id', $medicineIds)->where('is_active', true)->get()->keyBy('id');

        $matchedDetailsSelect = [
            'symptom_medicine_map.medicine_id',
            'symptom_medicine_map.symptom_id',
            'symptom_medicine_map.priority',
            'symptom_medicine_map.note',
            'symptoms.code as symptom_code',
            'symptoms.name_en as symptom_name',
            'symptoms.name_bn as symptom_name_bn',
            'symptoms.modalities as symptom_modalities',
        ];
        if (Symptom::hasRepertoryColumns()) {
            $matchedDetailsSelect[] = 'symptoms.rubric_path as symptom_rubric_path';
        }

        $matchedDetails = DB::table('symptom_medicine_map')
            ->join('symptoms', 'symptoms.id', '=', 'symptom_medicine_map.symptom_id')
            ->select($matchedDetailsSelect)
            ->whereIn('symptom_medicine_map.medicine_id', $medicineIds)
            ->whereIn('symptom_medicine_map.symptom_id', $symptomIds)
            ->where('symptom_medicine_map.review_status', 'approved')
            ->where('symptom_medicine_map.is_approved', true)
            ->whereNull('symptom_medicine_map.deleted_at')
            ->get()
            ->groupBy('medicine_id');

        return response()->json($suggestions->map(function ($suggestion) use ($medicines, $matchedDetails): array {
            $medicine = $medicines->get($suggestion->medicine_id);
            $details = collect($matchedDetails->get($suggestion->medicine_id, []))->map(fn ($row): array => [
                'symptom_id' => (int) $row->symptom_id,
                'symptom_code' => $row->symptom_code,
                'symptom_name' => $row->symptom_name,
                'symptom_name_bn' => $row->symptom_name_bn ?? null,
                'symptom_rubric_path' => $row->symptom_rubric_path ?? null,
                'symptom_modalities' => $row->symptom_modalities ?? null,
                'grade' => (int) $row->priority,
                'note' => $row->note,
            ])->values()->all();

            return [
                'medicine_id' => $suggestion->medicine_id,
                'medicine_name' => $medicine?->name,
                'abbreviation' => $medicine?->abbreviation,
                'common_name' => $medicine?->common_name,
                'potency' => $medicine?->potency,
                'kingdom' => $medicine?->kingdom,
                'family' => $medicine?->family,
                'miasm' => $medicine?->miasm,
                'thermal_state' => $medicine?->thermal_state,
                'keynotes' => $medicine?->keynotes,
                'relationships' => $medicine?->relationships,
                'reference_match_count' => (int) $suggestion->reference_match_count,
                'cumulative_grade' => (int) $suggestion->cumulative_grade,
                'best_priority' => (int) $suggestion->best_priority,
                'matched_symptoms' => $details,
            ];
        })->values());
    }

    public function pdf(Visit $visit, PdfRendererService $pdfRenderer)
    {
        $user = request()->user();

        abort_unless($user instanceof User, 403);

        if (! $user->can('clinical_records.view')
            || ! ($user->hasRole('Super Admin') || $user->can('patients.view'))) {
            $this->clinicalAccessAudit->clinicalAccessDenied(
                request(),
                $user,
                'patients.view',
                (int) $visit->id,
                (int) $visit->patient_id,
            );

            abort(403);
        }
        if ($visit->status !== 'finalized'
            || ! in_array($visit->prescription_status, ['finalized', 'amended'], true)) {
            $this->clinicalAccessAudit->clinicalAccessDenied(
                request(),
                $user,
                'visits.export',
                (int) $visit->id,
                (int) $visit->patient_id,
                'prescription_not_issuable',
            );

            abort(403, 'Only active, finalized prescriptions can be issued.');
        }

        $prescriptionItems = $visit->prescriptionItems()->with(['medicine', 'pharmaceutical'])->get();

        if (! $prescriptionItems->every(fn (PrescriptionItem $item): bool => $this->hasAuthorizedSnapshot($item))) {
            $this->clinicalAccessAudit->clinicalAccessDenied(
                request(),
                $user,
                'visits.export',
                (int) $visit->id,
                (int) $visit->patient_id,
                'unverified_prescription_snapshot',
            );

            abort(403, 'Prescription history without verified capture provenance requires clinical review before issuing.');
        }

        $visit->load(['patient', 'doctor', 'symptoms', 'adviceItems', 'foodRestrictions', 'labInvestigations', 'vital']);
        $visit->setRelation('prescriptionItems', $prescriptionItems);
        $settings = ClinicSetting::first();
        $practiceType = $settings->practice_type ?? 'homeopathy';
        $prescriptionConfig = $settings ? $settings->getPrescriptionConfig() : ClinicSetting::defaultPrescriptionConfig();

        $isPrePrinted = request()->boolean('pre_printed');
        $prePrintedTopMm = max(10, min(90, (int) ($prescriptionConfig['pre_printed_top_margin_mm'] ?? 38)));
        $homeoVisibility = $this->prescriptionDisclosure->normalizeOverride(
            request()->query('homeo_visibility'),
            true,
        );
        $rxDisplayMap = $this->prescriptionDisclosure->buildItemDisplayMap(
            $prescriptionItems,
            $prescriptionConfig,
            $homeoVisibility,
            true,
        );

        $logoBase64 = ClinicSetting::publicImageDataUri($settings?->logo_path);
        $signatureBase64 = ClinicSetting::publicImageDataUri($visit->doctor?->signature_path);
        $sealBase64 = ClinicSetting::publicImageDataUri($visit->doctor?->seal_path);

        $response = $pdfRenderer->streamView('pdf.prescription', [
            'visit' => $visit,
            'vital' => $visit->vital,
            'settings' => $settings,
            'practiceType' => $practiceType,
            'prescriptionConfig' => $prescriptionConfig,
            'isPrePrinted' => $isPrePrinted,
            'rxDisplayMap' => $rxDisplayMap,
            'homeoVisibility' => $homeoVisibility,
            'logoBase64' => $logoBase64,
            'signatureBase64' => $signatureBase64,
            'sealBase64' => $sealBase64,
        ], 'prescription-'.$visit->id.'.pdf', [
            'format' => 'A4',
            'margin_left' => 11,
            'margin_right' => 11,
            'margin_top' => $isPrePrinted ? $prePrintedTopMm : 9,
            'margin_bottom' => 10,
        ]);

        $this->clinicalAccessAudit->prescriptionPdfExported(request(), $user, $visit);

        return $response;
    }

    private function hasAuthorizedSnapshot(PrescriptionItem $item): bool
    {
        $snapshot = $item->prescription_snapshot;

        if (! is_array($snapshot)) {
            return false;
        }

        $provenance = $snapshot['provenance'] ?? null;
        $authorizer = $snapshot['authorizer'] ?? null;

        return is_array($provenance)
            && ($provenance['kind'] ?? null) === 'prescriber_authorized_capture'
            && ($provenance['status'] ?? null) === 'captured_at_authorization'
            && is_array($snapshot['directions'] ?? null)
            && is_array($authorizer)
            && filled($authorizer['authorized_by_user_id'] ?? null)
            && filled($authorizer['authorized_at'] ?? null);
    }

    public function downloadTemplate(CatalogImportExportService $service): StreamedResponse
    {
        return $service->templateVisits();
    }

    public function import(ImportCatalogFileRequest $request, CatalogImportExportService $service): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user && $user->can('clinical_records.view') && $user->can('visits.create'), 403);

        $result = $service->importVisits(
            $request->file('file'),
            (string) $request->validated('duplicate_strategy'),
            $user
        );
        $flash = $service->formatImportSummary('Visits', $result);

        $response = redirect()->route('admin.visits.index')->with('success', $flash['success']);
        if ($flash['warning'] !== null) {
            $response->with('warning', $flash['warning']);
        }

        return $response;
    }

    /**
     * Load active consultation rubrics with approved remedy counts while preserving selected IDs on edits.
     *
     * @param  array<int, int>  $preservedSymptomIds
     */
    private function consultationSymptoms(array $preservedSymptomIds = []): EloquentCollection
    {
        return Symptom::query()
            ->where(function ($query) use ($preservedSymptomIds): void {
                $query->where('is_active', true);
                if ($preservedSymptomIds !== []) {
                    $query->orWhereIn('id', $preservedSymptomIds);
                }
            })
            ->withCount([
                'symptomMedicineMaps as approved_medicines_count' => fn ($query) => $query
                    ->where('review_status', 'approved')
                    ->where('is_approved', true)
                    ->whereNull('deleted_at')
                    ->whereHas('medicine', fn ($medicineQuery) => $medicineQuery->where('is_active', true)),
            ])
            ->orderBy('category')
            ->orderBy('code')
            ->orderBy('name_en')
            ->get();
    }

    /**
     * Inspect full repertory rubric metadata and ranked Grade 4->1 mapped remedies prior to selection.
     */
    public function symptomDetails(Request $request, Symptom $symptom): JsonResponse
    {
        $approvedMaps = SymptomMedicineMap::query()
            ->with('medicine')
            ->where('symptom_id', $symptom->id)
            ->where('review_status', 'approved')
            ->where('is_approved', true)
            ->whereNull('deleted_at')
            ->whereHas('medicine', fn ($query) => $query->where('is_active', true))
            ->orderByDesc('priority')
            ->orderBy('id')
            ->get();

        $mappedRemedies = $approvedMaps->map(function (SymptomMedicineMap $map) use ($symptom): array {
            $medicine = $map->medicine;

            return [
                'id' => $map->id,
                'medicine_id' => $map->medicine_id,
                'medicine_name' => $medicine?->name,
                'abbreviation' => $medicine?->abbreviation,
                'common_name' => $medicine?->common_name,
                'potency' => $medicine?->potency,
                'kingdom' => $medicine?->kingdom,
                'family' => $medicine?->family,
                'miasm' => $medicine?->miasm,
                'thermal_state' => $medicine?->thermal_state,
                'keynotes' => $medicine?->keynotes,
                'relationships' => $medicine?->relationships,
                'stock_qty' => (int) ($medicine?->stock_qty ?? 0),
                'grade' => (int) $map->priority,
                'note' => $map->note,
                'source_title' => $map->source_title,
                'source_author' => $map->source_author,
                'source_edition' => $map->source_edition,
                'source_page' => $map->source_page,
                'reference_match_count' => 1,
                'cumulative_grade' => (int) $map->priority,
                'best_priority' => (int) $map->priority,
                'matched_symptoms' => [
                    [
                        'symptom_id' => $symptom->id,
                        'symptom_code' => $symptom->code,
                        'symptom_name' => $symptom->name_en,
                        'symptom_name_bn' => $symptom->name_bn,
                        'symptom_rubric_path' => $symptom->rubric_path ?? null,
                        'symptom_modalities' => $symptom->modalities,
                        'grade' => (int) $map->priority,
                        'note' => $map->note,
                    ],
                ],
            ];
        })->values()->all();

        $user = $request->user();
        $canViewPendingMaps = $user && (
            $user->hasRole('Super Admin')
            || $user->canAny([
                'symptom_medicine_map.view',
                'symptom_medicine_map.create',
                'symptom_medicine_map.update',
                'symptom_medicine_map.review',
            ])
        );

        $pendingMappings = [];
        if ($canViewPendingMaps) {
            $pendingMappings = SymptomMedicineMap::query()
                ->with('medicine:id,name,abbreviation,potency')
                ->where('symptom_id', $symptom->id)
                ->whereIn('review_status', ['draft', 'pending_review', 'legacy_unreviewed', 'rejected'])
                ->whereNull('deleted_at')
                ->whereHas('medicine', fn ($query) => $query->where('is_active', true))
                ->orderByDesc('id')
                ->get()
                ->map(fn (SymptomMedicineMap $map): array => [
                    'id' => $map->id,
                    'medicine_id' => $map->medicine_id,
                    'medicine_name' => $map->medicine?->name,
                    'abbreviation' => $map->medicine?->abbreviation,
                    'potency' => $map->medicine?->potency,
                    'grade' => (int) $map->priority,
                    'review_status' => $map->review_status,
                    'note' => $map->note,
                    'source_title' => $map->source_title,
                ])
                ->values()
                ->all();
        }

        return response()->json([
            'symptom' => [
                ...$symptom->toArray(),
                'approved_medicines_count' => count($mappedRemedies),
            ],
            'mapped_remedies' => $mappedRemedies,
            'pending_mappings' => $pendingMappings,
        ]);
    }

    /**
     * Create a new rubric inline from consultation workflow without losing visit draft state.
     */
    public function storeQuickSymptom(StoreSymptomRequest $request): JsonResponse
    {
        $validated = $request->validated();
        if (! Symptom::hasRepertoryColumns()) {
            unset($validated['rubric_path'], $validated['repertory_source'], $validated['cross_references']);
        }
        $validated['is_active'] = (bool) ($validated['is_active'] ?? true);

        $symptom = Symptom::create($validated);

        return response()->json([
            'message' => 'Repertory rubric added to catalog.',
            'symptom' => [
                ...$symptom->toArray(),
                'approved_medicines_count' => 0,
            ],
        ], 201);
    }

    /**
     * Update an existing rubric inline from consultation workflow without interrupting the visit form.
     */
    public function updateQuickSymptom(UpdateSymptomRequest $request, Symptom $symptom): JsonResponse
    {
        $validated = $request->validated();
        if (! Symptom::hasRepertoryColumns()) {
            unset($validated['rubric_path'], $validated['repertory_source'], $validated['cross_references']);
        }

        $symptom->update($validated);
        $fresh = $symptom->fresh();
        $approvedCount = $fresh->symptomMedicineMaps()
            ->where('review_status', 'approved')
            ->where('is_approved', true)
            ->whereNull('deleted_at')
            ->whereHas('medicine', fn ($query) => $query->where('is_active', true))
            ->count();

        return response()->json([
            'message' => 'Repertory rubric updated.',
            'symptom' => [
                ...$fresh->toArray(),
                'approved_medicines_count' => $approvedCount,
            ],
        ]);
    }

    /**
     * Propose a new remedy mapping inline from consultation while preserving draft-review governance.
     */
    public function storeQuickSymptomMap(StoreSymptomMedicineMapRequest $request): JsonResponse
    {
        $mapping = SymptomMedicineMap::create([
            ...$request->validated(),
            'created_by' => $request->user()->id,
            'is_approved' => false,
            'review_status' => 'draft',
        ])->load('medicine:id,name,abbreviation,potency');

        return response()->json([
            'message' => 'Mapping queued as Draft (awaiting clinical review before appearing in RADAR CDSS).',
            'mapping' => [
                'id' => $mapping->id,
                'medicine_id' => $mapping->medicine_id,
                'medicine_name' => $mapping->medicine?->name,
                'abbreviation' => $mapping->medicine?->abbreviation,
                'potency' => $mapping->medicine?->potency,
                'grade' => (int) $mapping->priority,
                'review_status' => $mapping->review_status,
                'note' => $mapping->note,
                'source_title' => $mapping->source_title,
            ],
        ], 201);
    }
}
