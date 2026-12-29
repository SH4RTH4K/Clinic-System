<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AppointmentRequest;
use App\Models\ClinicSetting;
use App\Models\Doctor;
use App\Models\Invoice;
use App\Models\LabInvestigation;
use App\Models\Medicine;
use App\Models\Patient;
use App\Models\PatientNotification;
use App\Models\PatientQueueToken;
use App\Models\Payment;
use App\Models\Pharmaceutical;
use App\Models\PrescriptionItem;
use App\Models\Symptom;
use App\Models\SymptomMedicineMap;
use App\Models\User;
use App\Models\Visit;
use App\Services\InventoryService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $canViewClinicalRecords = $user->can('clinical_records.view');
        $access = [
            'patients' => $this->canView($user, 'patients.view'),
            'patients_create' => $this->canView($user, 'patients.create'),
            'clinical_records' => $canViewClinicalRecords,
            'visits' => $canViewClinicalRecords && $this->canView($user, 'visits.view'),
            'visits_create' => $canViewClinicalRecords && $user->can('visits.create'),
            'visits_update' => $canViewClinicalRecords && ($user->can('visits.update') || $user->can('visits.amend')),
            'appointments' => $this->canView($user, 'appointments.view'),
            'appointments_create' => $this->canView($user, 'appointments.create'),
            'appointments_update' => $this->canView($user, 'appointments.update'),
            'doctors' => $this->canView($user, 'doctors.view'),
            'calendar' => $this->canView($user, 'calendar.view'),
            'medicines' => $this->canView($user, 'medicines.view'),
            'symptoms' => $this->canView($user, 'symptoms.view'),
            'repertory' => $this->canView($user, 'symptom_medicine_map.view'),
            'pharmaceuticals' => $this->canView($user, 'pharmaceuticals.view'),
            'lab_investigations' => $this->canView($user, 'lab_investigations.view'),
            'queue' => $this->canView($user, 'queue.view'),
            'queue_manage' => $this->canView($user, 'queue.manage'),
            'billing' => $this->canView($user, 'billing.view'),
            'billing_create' => $this->canView($user, 'billing.create'),
            'reports' => $this->canView($user, 'reports.view'),
            'reports_access' => $canViewClinicalRecords && $this->canView($user, 'patients.view') && $this->canView($user, 'visits.view') && $user->can('reports.view'),
            'inventory' => $user->can('inventory.view'),
            'inventory_create' => $user->can('inventory.create'),
            'communications' => $this->canView($user, 'communications.view'),
            'communications_send' => $this->canView($user, 'communications.send'),
            'clinic_settings' => $user->hasRole('Super Admin') && $user->can('clinic_settings.view'),
        ];
        $access['top_medicines'] = $access['visits'] && ($access['medicines'] || $access['pharmaceuticals']);

        $today = Carbon::today();
        $weekStart = $today->copy()->subDays(6);
        $monthStart = $today->copy()->startOfMonth();

        $clinicSetting = $this->safeQuery(fn () => ClinicSetting::first());

        $props = [
            'access' => $access,
            'metrics' => [],
            'practice_type' => $clinicSetting?->practice_type ?? 'homeopathy',
            'clinic_name' => $clinicSetting?->clinic_name_en ?? 'RemediQ Clinic',
            'clinic_name_bn' => $clinicSetting?->clinic_name_bn,
            'clinic_status' => $this->buildClinicStatus($clinicSetting, $today),
        ];

        if ($access['patients']) {
            $props['metrics']['total_patients'] = $this->safeQuery(fn () => Patient::count(), 0);
            $props['metrics']['new_patients_today'] = $this->safeQuery(
                fn () => Patient::whereDate('created_at', $today)->count(),
                0
            );
            $props['metrics']['new_patients_this_week'] = $this->safeQuery(
                fn () => Patient::where('created_at', '>=', $today->copy()->startOfWeek())->count(),
                0
            );
            $props['metrics']['new_patients_this_month'] = $this->safeQuery(
                fn () => Patient::where('created_at', '>=', $monthStart)->count(),
                0
            );

            $genderCounts = $this->safeQuery(
                fn () => Patient::selectRaw("LOWER(COALESCE(gender, 'other')) as gender_key, count(*) as total")
                    ->groupByRaw("LOWER(COALESCE(gender, 'other'))")
                    ->pluck('total', 'gender_key'),
                collect()
            );
            $props['patient_demographics'] = [
                'male' => (int) ($genderCounts['male'] ?? 0),
                'female' => (int) ($genderCounts['female'] ?? 0),
                'other' => (int) collect($genderCounts)->except(['male', 'female'])->sum(),
            ];

            $props['recent_patients'] = $this->safeQuery(
                fn () => Patient::query()
                    ->latest('id')
                    ->limit(5)
                    ->get([
                        'id',
                        'name',
                        'phone',
                        'gender',
                        'age_years',
                        'age_months',
                        'age_days',
                        'patient_no',
                        'patient_series',
                        'patient_code',
                        'created_at',
                    ])
                    ->map(fn (Patient $patient): array => [
                        'id' => $patient->id,
                        'name' => $patient->name,
                        'phone' => $patient->phone,
                        'gender' => $patient->gender,
                        'age_years' => $patient->age_years,
                        'age_months' => $patient->age_months,
                        'age_days' => $patient->age_days,
                        'patient_identifier' => $patient->patient_identifier,
                        'created_at' => $patient->created_at?->toDateString(),
                    ])
                    ->all(),
                []
            );
        }

        if ($access['queue']) {
            $todayQueueQuery = fn () => PatientQueueToken::where(function ($query) use ($today): void {
                $query->whereDate('token_date', $today)
                    ->orWhere(function ($fallback) use ($today): void {
                        $fallback->whereNull('token_date')
                            ->whereDate('created_at', $today);
                    })
                    ->orWhereDate('created_at', $today);
            });

            $queueStatusCounts = $this->safeQuery(
                fn () => $todayQueueQuery()
                    ->selectRaw('status, count(*) as total')
                    ->groupBy('status')
                    ->pluck('total', 'status'),
                collect()
            );

            $props['metrics']['waiting_queue_count'] = (int) (($queueStatusCounts['waiting'] ?? 0) + ($queueStatusCounts['calling'] ?? 0));
            $props['metrics']['in_consultation_count'] = (int) ($queueStatusCounts['in_consultation'] ?? 0);
            $props['metrics']['completed_queue_count'] = (int) ($queueStatusCounts['completed'] ?? 0);
            $props['metrics']['total_queue_today'] = (int) collect($queueStatusCounts)->sum();

            $props['live_queue'] = $this->safeQuery(
                fn () => $todayQueueQuery()
                    ->with('doctor:id,name')
                    ->whereIn('status', ['in_consultation', 'calling', 'waiting'])
                    ->orderByRaw("CASE status WHEN 'in_consultation' THEN 0 WHEN 'calling' THEN 1 ELSE 2 END")
                    ->orderBy('token_number')
                    ->limit(6)
                    ->get([
                        'id',
                        'token_code',
                        'token_number',
                        'patient_id',
                        'patient_name',
                        'doctor_id',
                        'service_room',
                        'priority',
                        'status',
                    ])
                    ->map(fn (PatientQueueToken $token): array => [
                        'id' => $token->id,
                        'token_code' => $token->token_code,
                        'status' => $token->status,
                        'priority' => $token->priority,
                        'service_room' => $token->service_room,
                        'doctor_id' => $token->doctor_id,
                        'doctor_name' => $token->doctor?->name,
                        'patient_id' => $access['patients'] ? $token->patient_id : null,
                        'patient_name' => $access['patients'] ? ($token->patient_name ?: $token->masked_patient_name) : $token->masked_patient_name,
                    ])
                    ->all(),
                []
            );
        }

        if ($access['billing']) {
            $props['metrics']['today_revenue'] = (float) $this->safeQuery(
                fn () => Invoice::whereDate('invoice_date', $today)
                    ->whereNotIn('status', ['cancelled', 'waived'])
                    ->sum('paid_amount'),
                0.0
            );
            $props['metrics']['today_cash_collected'] = (float) $this->safeQuery(
                fn () => Payment::whereDate('payment_date', $today)->sum('amount'),
                0.0
            );
            $props['metrics']['today_billed'] = (float) $this->safeQuery(
                fn () => Invoice::whereDate('invoice_date', $today)
                    ->whereNotIn('status', ['cancelled', 'waived'])
                    ->sum('total_amount'),
                0.0
            );
            $props['metrics']['today_invoices_count'] = $this->safeQuery(
                fn () => Invoice::whereDate('invoice_date', $today)
                    ->whereNotIn('status', ['cancelled', 'waived'])
                    ->count(),
                0
            );
            $props['metrics']['month_revenue'] = (float) $this->safeQuery(
                fn () => Invoice::whereDate('invoice_date', '>=', $monthStart->toDateString())
                    ->whereDate('invoice_date', '<=', $today->toDateString())
                    ->whereNotIn('status', ['cancelled', 'waived'])
                    ->sum('paid_amount'),
                0.0
            );
            $props['metrics']['due_invoices_count'] = $this->safeQuery(
                fn () => Invoice::due()->count(),
                0
            );
            $props['metrics']['total_due_amount'] = (float) $this->safeQuery(
                fn () => Invoice::due()->sum('due_amount'),
                0.0
            );

            $weeklyRevenueRows = $this->safeQuery(
                fn () => Invoice::selectRaw('DATE(invoice_date) as rev_day, SUM(paid_amount) as paid_total, SUM(total_amount) as billed_total')
                    ->whereDate('invoice_date', '>=', $weekStart->toDateString())
                    ->whereDate('invoice_date', '<=', $today->toDateString())
                    ->whereNotIn('status', ['cancelled', 'waived'])
                    ->groupByRaw('DATE(invoice_date)')
                    ->get()
                    ->keyBy('rev_day'),
                collect()
            );

            $props['weekly_revenue'] = collect(range(6, 0))->map(function (int $daysAgo) use ($today, $weeklyRevenueRows): array {
                $date = $today->copy()->subDays($daysAgo);
                $row = $weeklyRevenueRows[$date->toDateString()] ?? null;

                return [
                    'date' => $date->toDateString(),
                    'label' => $date->format('D'),
                    'revenue' => round((float) ($row?->paid_total ?? 0), 2),
                    'billed' => round((float) ($row?->billed_total ?? 0), 2),
                ];
            })->all();

            $recentInvoiceQuery = Invoice::query()
                ->latest('invoice_date')
                ->latest('id')
                ->limit(5);

            if ($access['patients']) {
                $recentInvoiceQuery->with('patient:id,name,patient_no,patient_series,patient_code');
            }

            $props['recent_invoices'] = $this->safeQuery(
                fn () => $recentInvoiceQuery->get([
                    'id',
                    'invoice_number',
                    'patient_id',
                    'invoice_date',
                    'total_amount',
                    'paid_amount',
                    'due_amount',
                    'status',
                ])->map(fn (Invoice $invoice): array => [
                    'id' => $invoice->id,
                    'invoice_number' => $invoice->invoice_number,
                    'invoice_date' => $invoice->invoice_date?->toDateString(),
                    'total_amount' => (float) $invoice->total_amount,
                    'paid_amount' => (float) $invoice->paid_amount,
                    'due_amount' => (float) $invoice->due_amount,
                    'status' => $invoice->status,
                    'patient_name' => $access['patients'] ? ($invoice->patient?->name ?? 'Walk-in / Patient') : null,
                ])->all(),
                []
            );
        }

        if ($access['visits']) {
            $weeklyVisitCounts = $this->safeQuery(
                fn () => Visit::selectRaw('DATE(visit_date) as visit_day, count(*) as total')
                    ->whereDate('visit_date', '>=', $weekStart->toDateString())
                    ->whereDate('visit_date', '<=', $today->toDateString())
                    ->groupByRaw('DATE(visit_date)')
                    ->pluck('total', 'visit_day'),
                collect()
            );
            $weeklyVisits = collect(range(6, 0))->map(function (int $daysAgo) use ($today, $weeklyVisitCounts): array {
                $date = $today->copy()->subDays($daysAgo);

                return [
                    'date' => $date->toDateString(),
                    'label' => $date->format('D'),
                    'total' => (int) ($weeklyVisitCounts[$date->toDateString()] ?? 0),
                ];
            });

            $props['metrics']['todays_visits'] = $this->safeQuery(fn () => Visit::whereDate('visit_date', $today)->count(), 0);
            $props['metrics']['weekly_visits_total'] = (int) $weeklyVisits->sum('total');
            $props['metrics']['month_visits'] = $this->safeQuery(
                fn () => Visit::whereDate('visit_date', '>=', $monthStart->toDateString())
                    ->whereDate('visit_date', '<=', $today->toDateString())
                    ->count(),
                0
            );
            $props['metrics']['total_visits'] = $this->safeQuery(fn () => Visit::count(), 0);
            $props['metrics']['draft_visits'] = $this->safeQuery(fn () => Visit::where('status', 'draft')->count(), 0);
            $props['metrics']['finalized_visits'] = $this->safeQuery(fn () => Visit::where('status', 'finalized')->count(), 0);

            $followUpWindowEnd = $today->copy()->addDays(7)->toDateString();
            $props['metrics']['follow_ups_due_today'] = $this->safeQuery(
                fn () => Visit::where('status', '!=', 'cancelled')
                    ->whereDate('follow_up_date', $today)
                    ->count(),
                0
            );
            $props['metrics']['upcoming_follow_ups_count'] = $this->safeQuery(
                fn () => Visit::where('status', '!=', 'cancelled')
                    ->whereNotNull('follow_up_date')
                    ->whereDate('follow_up_date', '>=', $today->toDateString())
                    ->whereDate('follow_up_date', '<=', $followUpWindowEnd)
                    ->count(),
                0
            );

            if ($access['billing']) {
                $props['metrics']['unbilled_visits_today'] = $this->safeQuery(
                    fn () => Visit::whereDate('visit_date', $today)
                        ->where('status', 'finalized')
                        ->whereDoesntHave('invoice', fn ($q) => $q->whereNotIn('status', ['cancelled', 'waived']))
                        ->count(),
                    0
                );
            }

            $props['weekly_visits'] = $weeklyVisits;
            $props['recent_visits'] = $this->safeQuery(
                fn () => $this->recentVisits($access['patients'], $access['doctors'], $access['billing']),
                []
            );
            $props['upcoming_follow_ups'] = $this->safeQuery(
                fn () => $this->upcomingFollowUps($today, $followUpWindowEnd, $access['patients'], $access['doctors']),
                []
            );

            if ($access['top_medicines']) {
                $topMedications = $this->safeQuery(
                    fn () => $this->topPrescribedMedications($access['medicines'], $access['pharmaceuticals']),
                    collect()
                );

                $props['top_medicines'] = $topMedications;
                $props['top_medicine_max'] = max((int) $topMedications->max('count'), 1);
            }
        }

        if ($access['appointments']) {
            $appointmentStatusCounts = $this->safeQuery(
                fn () => AppointmentRequest::select('status')
                    ->selectRaw('count(*) as total')
                    ->groupBy('status')
                    ->pluck('total', 'status'),
                collect()
            );

            $props['metrics']['pending_requests'] = (int) ($appointmentStatusCounts['pending'] ?? 0);
            $props['appointment_status'] = [
                'pending' => (int) ($appointmentStatusCounts['pending'] ?? 0),
                'contacted' => (int) ($appointmentStatusCounts['contacted'] ?? 0),
                'scheduled' => (int) ($appointmentStatusCounts['scheduled'] ?? 0),
                'cancelled' => (int) ($appointmentStatusCounts['cancelled'] ?? 0),
            ];
            $props['recent_requests'] = $this->safeQuery(
                fn () => AppointmentRequest::latest()
                    ->limit(5)
                    ->get([
                        'id',
                        'name',
                        'phone',
                        'preferred_date',
                        'preferred_time',
                        'scheduled_date',
                        'scheduled_time',
                        'source',
                        'status',
                        'created_at',
                    ]),
                collect()
            );
        }

        if ($access['doctors']) {
            $props['metrics']['total_doctors'] = $this->safeQuery(fn () => Doctor::count(), 0);
            $props['metrics']['active_doctors'] = $this->safeQuery(fn () => Doctor::where('is_active', true)->count(), 0);

            $dayOfWeek = $today->dayOfWeek;
            $doctorQueueCounts = $access['queue']
                ? $this->safeQuery(
                    fn () => PatientQueueToken::where(function ($query) use ($today): void {
                        $query->whereDate('token_date', $today)
                            ->orWhere(function ($fallback) use ($today): void {
                                $fallback->whereNull('token_date')
                                    ->whereDate('created_at', $today);
                            })
                            ->orWhereDate('created_at', $today);
                    })
                        ->whereIn('status', ['waiting', 'calling', 'in_consultation'])
                        ->whereNotNull('doctor_id')
                        ->selectRaw('doctor_id, count(*) as total')
                        ->groupBy('doctor_id')
                        ->pluck('total', 'doctor_id'),
                    collect()
                )
                : collect();

            $props['doctors_roster'] = $this->safeQuery(
                fn () => Doctor::where('is_active', true)
                    ->with([
                        'schedules' => fn ($q) => $q->where('is_active', true)->where('day_of_week', $dayOfWeek)->orderBy('start_time'),
                        'leaves' => fn ($q) => $q->whereDate('leave_date', $today),
                    ])
                    ->orderBy('sort_order')
                    ->orderBy('name')
                    ->limit(6)
                    ->get(['id', 'name', 'specialty'])
                    ->map(fn (Doctor $doctor): array => [
                        'id' => $doctor->id,
                        'name' => $doctor->name,
                        'specialty' => $doctor->specialty,
                        'is_on_leave' => $doctor->leaves->isNotEmpty(),
                        'waiting_count' => $access['queue'] ? (int) ($doctorQueueCounts[$doctor->id] ?? 0) : null,
                        'today_slots' => $doctor->schedules->map(fn ($slot): array => [
                            'time' => substr((string) $slot->start_time, 0, 5).'–'.substr((string) $slot->end_time, 0, 5),
                            'chamber_no' => $slot->chamber_no,
                        ])->values()->all(),
                    ])
                    ->all(),
                []
            );
        }

        if ($access['medicines']) {
            $props['metrics']['total_medicines'] = $this->safeQuery(fn () => Medicine::count(), 0);
            $props['metrics']['active_medicines'] = $this->safeQuery(fn () => Medicine::where('is_active', true)->count(), 0);
        }

        if ($access['symptoms']) {
            $props['metrics']['total_symptoms'] = $this->safeQuery(fn () => Symptom::where('is_active', true)->count(), 0);
        }

        if ($access['repertory']) {
            $props['metrics']['repertory_links'] = $this->safeQuery(fn () => SymptomMedicineMap::count(), 0);
        }

        if ($access['pharmaceuticals']) {
            $props['metrics']['total_pharmaceuticals'] = $this->safeQuery(fn () => Pharmaceutical::where('is_active', true)->count(), 0);
        }

        if ($access['lab_investigations']) {
            $props['metrics']['total_lab_investigations'] = $this->safeQuery(fn () => LabInvestigation::where('is_active', true)->count(), 0);
        }

        if ($access['communications']) {
            $props['metrics']['failed_notifications_count'] = $this->safeQuery(
                fn () => PatientNotification::failed()->whereDate('created_at', $today)->count(),
                0
            );
        }

        if ($access['inventory']) {
            $props['inventory_metrics'] = $this->safeQuery(function (): array {
                $inventoryService = app(InventoryService::class);
                $invMetrics = $inventoryService->getDashboardMetrics();

                $mapBatches = static fn ($items): array => collect($items)->map(fn ($batch): array => [
                    'id' => $batch->id,
                    'item_name' => $batch->item_name,
                    'batch_number' => $batch->batch_number,
                    'current_quantity' => (float) $batch->current_quantity,
                    'reorder_level' => (float) $batch->reorder_level,
                    'unit' => $batch->unit,
                    'expiry_date' => $batch->expiry_date?->toDateString(),
                    'days_until_expiry' => $batch->days_until_expiry,
                ])->values()->all();

                return [
                    'low_stock_count' => $invMetrics['low_stock_count'] ?? 0,
                    'expiring_soon_count' => $invMetrics['expiring_count'] ?? 0,
                    'expired_count' => $invMetrics['expired_count'] ?? 0,
                    'out_of_stock_count' => $invMetrics['out_of_stock_count'] ?? 0,
                    'total_batches' => $invMetrics['total_batches'] ?? 0,
                    'total_selling_value' => $invMetrics['total_selling_value'] ?? 0,
                    'low_stock_items' => $mapBatches($invMetrics['low_stock_items'] ?? []),
                    'expiring_items' => $mapBatches($invMetrics['expiring_items'] ?? []),
                ];
            }, [
                'low_stock_count' => 0,
                'expiring_soon_count' => 0,
                'expired_count' => 0,
                'out_of_stock_count' => 0,
                'total_batches' => 0,
                'total_selling_value' => 0,
                'low_stock_items' => [],
                'expiring_items' => [],
            ]);
        }

        return Inertia::render('Admin/Dashboard', $props);
    }

    /**
     * Build non-sensitive clinic schedule summary for today.
     *
     * @return array<string, mixed>
     */
    private function buildClinicStatus(?ClinicSetting $clinicSetting, Carbon $today): array
    {
        $dayName = $today->format('l');
        $schedule = $clinicSetting?->visiting_hours_schedule;
        $mode = is_array($schedule) ? ($schedule['mode'] ?? 'selected_hours') : null;
        $todayHoursText = $clinicSetting?->visiting_hours ?: 'Schedule not configured';
        $isOpenToday = true;

        if ($mode === 'always_open') {
            $todayHoursText = 'Open 24/7';
            $isOpenToday = true;
        } elseif ($mode === 'permanently_closed' || $mode === 'temporarily_closed') {
            $todayHoursText = $mode === 'temporarily_closed' ? 'Temporarily Closed' : 'Closed';
            $isOpenToday = false;
        } elseif ($mode === 'selected_hours' && is_array($schedule['days'] ?? null)) {
            $slots = $schedule['days'][$dayName] ?? [];
            if (is_array($slots) && count($slots) > 0) {
                $todayHoursText = collect($slots)
                    ->filter(fn ($slot) => is_array($slot) && ! empty($slot['from']) && ! empty($slot['to']))
                    ->map(fn (array $slot) => "{$slot['from']} – {$slot['to']}")
                    ->implode(', ') ?: $todayHoursText;
            } else {
                $todayHoursText = "Closed on {$dayName}";
                $isOpenToday = false;
            }
        } elseif (is_array($schedule) && isset($schedule[0]['day'])) {
            $matched = collect($schedule)->firstWhere('day', $dayName);
            if (is_array($matched)) {
                $parts = [];
                if (! empty($matched['morning_from']) && ! empty($matched['morning_to'])) {
                    $parts[] = "{$matched['morning_from']} – {$matched['morning_to']}";
                }
                if (! empty($matched['evening_from']) && ! empty($matched['evening_to'])) {
                    $parts[] = "{$matched['evening_from']} – {$matched['evening_to']}";
                }
                if ($parts !== []) {
                    $todayHoursText = implode(', ', $parts);
                } elseif (! empty($matched['is_closed'])) {
                    $todayHoursText = "Closed on {$dayName}";
                    $isOpenToday = false;
                }
            }
        }

        return [
            'today_label' => $today->format('D, d M Y'),
            'day_name' => $dayName,
            'today_hours' => $todayHoursText,
            'is_open_today' => $isOpenToday,
            'default_fee' => $clinicSetting?->default_consultation_fee !== null ? (float) $clinicSetting->default_consultation_fee : null,
        ];
    }

    /**
     * Safely run a metric query with error capture and fallback.
     */
    private function safeQuery(callable $callback, mixed $default = null): mixed
    {
        try {
            return $callback();
        } catch (\Throwable $e) {
            Log::warning('Dashboard metric failed: '.$e->getMessage(), [
                'exception' => get_class($e),
                'file' => $e->getFile().':'.$e->getLine(),
            ]);

            return $default;
        }
    }

    private function canView(User $user, string $permission): bool
    {
        return $user->hasRole('Super Admin') || $user->can($permission);
    }

    /** @return array<int, array<string, mixed>> */
    private function recentVisits(bool $canViewPatients, bool $canViewDoctors = false, bool $canViewBilling = false): array
    {
        $query = Visit::query()
            ->latest('visit_date')
            ->latest('id')
            ->limit(5);

        if ($canViewPatients) {
            $query->with('patient:id,name,patient_no,patient_series,patient_code');
        }

        if ($canViewDoctors) {
            $query->with('doctor:id,name');
        }

        if ($canViewBilling) {
            $query->withExists(['invoice as is_billed' => fn ($q) => $q->whereNotIn('status', ['cancelled', 'waived'])]);
        }

        return $query->get(['id', 'patient_id', 'doctor_id', 'visit_date', 'status', 'chief_complaint', 'final_diagnosis', 'share_token'])
            ->map(fn (Visit $visit): array => [
                'id' => $visit->id,
                'visit_date' => $visit->visit_date?->toDateString(),
                'status' => $visit->status,
                'chief_complaint' => $visit->chief_complaint,
                'final_diagnosis' => $visit->final_diagnosis,
                'doctor_name' => $canViewDoctors ? $visit->doctor?->name : null,
                'is_billed' => $canViewBilling ? (bool) ($visit->is_billed ?? false) : null,
                'patient' => $canViewPatients && $visit->patient ? [
                    'id' => $visit->patient->id,
                    'name' => $visit->patient->name,
                    'patient_identifier' => $visit->patient->patient_identifier,
                ] : null,
            ])
            ->all();
    }

    /** @return array<int, array<string, mixed>> */
    private function upcomingFollowUps(Carbon $today, string $windowEnd, bool $canViewPatients, bool $canViewDoctors): array
    {
        $query = Visit::query()
            ->where('status', '!=', 'cancelled')
            ->whereNotNull('follow_up_date')
            ->whereDate('follow_up_date', '>=', $today->toDateString())
            ->whereDate('follow_up_date', '<=', $windowEnd)
            ->orderBy('follow_up_date')
            ->orderBy('id')
            ->limit(5);

        if ($canViewPatients) {
            $query->with('patient:id,name,phone,patient_no,patient_series,patient_code');
        }

        if ($canViewDoctors) {
            $query->with('doctor:id,name');
        }

        return $query->get(['id', 'patient_id', 'doctor_id', 'visit_date', 'follow_up_date', 'chief_complaint'])
            ->map(fn (Visit $visit): array => [
                'id' => $visit->id,
                'visit_date' => $visit->visit_date?->toDateString(),
                'follow_up_date' => $visit->follow_up_date?->toDateString(),
                'is_today' => $visit->follow_up_date?->isSameDay($today) ?? false,
                'chief_complaint' => $visit->chief_complaint,
                'doctor_name' => $canViewDoctors ? $visit->doctor?->name : null,
                'patient' => $canViewPatients && $visit->patient ? [
                    'id' => $visit->patient->id,
                    'name' => $visit->patient->name,
                    'phone' => $visit->patient->phone,
                    'patient_identifier' => $visit->patient->patient_identifier,
                ] : null,
            ])
            ->all();
    }

    /**
     * Aggregate top prescribed remedies and conventional pharmaceuticals over the last 30 days.
     *
     * @return Collection<int, array<string, mixed>>
     */
    private function topPrescribedMedications(bool $includeRemedies, bool $includePharmaceuticals): Collection
    {
        $since = now()->subDays(30);
        $entries = collect();

        if ($includeRemedies) {
            $remedies = PrescriptionItem::with('medicine:id,name,potency')
                ->selectRaw('medicine_id, count(*) as count')
                ->whereNotNull('medicine_id')
                ->where('created_at', '>=', $since)
                ->whereHas('visit', fn ($q) => $q->where('status', '!=', 'cancelled'))
                ->groupBy('medicine_id')
                ->orderByRaw('count(*) desc')
                ->limit(5)
                ->get()
                ->map(fn (PrescriptionItem $item): array => [
                    'item_key' => 'med-'.$item->medicine_id,
                    'item_type' => 'remedy',
                    'medicine_id' => $item->medicine_id,
                    'pharmaceutical_id' => null,
                    'name' => $item->medicine?->name ?? 'Unknown remedy',
                    'potency' => $item->medicine?->potency,
                    'generic_name' => null,
                    'count' => (int) $item->count,
                ]);

            $entries = $entries->concat($remedies);
        }

        if ($includePharmaceuticals) {
            $pharmaceuticals = PrescriptionItem::with('pharmaceutical:id,brand_name,generic_name,strength')
                ->selectRaw('pharmaceutical_id, count(*) as count')
                ->whereNotNull('pharmaceutical_id')
                ->where('created_at', '>=', $since)
                ->whereHas('visit', fn ($q) => $q->where('status', '!=', 'cancelled'))
                ->groupBy('pharmaceutical_id')
                ->orderByRaw('count(*) desc')
                ->limit(5)
                ->get()
                ->map(fn (PrescriptionItem $item): array => [
                    'item_key' => 'pharma-'.$item->pharmaceutical_id,
                    'item_type' => 'pharmaceutical',
                    'medicine_id' => null,
                    'pharmaceutical_id' => $item->pharmaceutical_id,
                    'name' => $item->pharmaceutical?->brand_name ?? 'Unknown drug',
                    'potency' => $item->pharmaceutical?->strength,
                    'generic_name' => $item->pharmaceutical?->generic_name,
                    'count' => (int) $item->count,
                ]);

            $entries = $entries->concat($pharmaceuticals);
        }

        return $entries
            ->sortByDesc('count')
            ->take(5)
            ->values();
    }
}
