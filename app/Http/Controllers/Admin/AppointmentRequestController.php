<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ImportCatalogFileRequest;
use App\Http\Requests\Admin\LinkExistingAppointmentPatientRequest;
use App\Http\Requests\Admin\StoreAppointmentIntakeRequest;
use App\Http\Requests\Admin\UpdateAppointmentRequest;
use App\Models\AppointmentRequest;
use App\Models\AppointmentRequestEvent;
use App\Models\ClinicSetting;
use App\Models\Doctor;
use App\Models\Patient;
use App\Services\Admin\AppointmentRequestPatientMatcher;
use App\Services\Admin\CatalogImportExportService;
use App\Services\CommunicationService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AppointmentRequestController extends Controller
{
    public function index(Request $request, AppointmentRequestPatientMatcher $patientMatcher): Response
    {
        $status = $request->input('status');
        $search = trim($request->input('search', ''));
        $datePreset = $request->input('date_preset', 'all');

        $query = AppointmentRequest::query()
            ->with(['creator:id,name', 'handler:id,name', 'doctor:id,name,name_bn,specialty'])
            ->latest();

        if ($status) {
            $query->where('status', $status);
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('message', 'like', "%{$search}%");
            });
        }

        $today = Carbon::today()->toDateString();
        $tomorrow = Carbon::tomorrow()->toDateString();
        $startOfWeek = Carbon::now()->startOfWeek()->toDateString();
        $endOfWeek = Carbon::now()->endOfWeek()->toDateString();

        if ($datePreset === 'today') {
            $query->where(function ($q) use ($today) {
                $q->whereDate('scheduled_date', $today)
                    ->orWhere(function ($sub) use ($today) {
                        $sub->whereNull('scheduled_date')
                            ->whereDate('preferred_date', $today);
                    });
            });
        } elseif ($datePreset === 'tomorrow') {
            $query->where(function ($q) use ($tomorrow) {
                $q->whereDate('scheduled_date', $tomorrow)
                    ->orWhere(function ($sub) use ($tomorrow) {
                        $sub->whereNull('scheduled_date')
                            ->whereDate('preferred_date', $tomorrow);
                    });
            });
        } elseif ($datePreset === 'this_week') {
            $query->where(function ($q) use ($startOfWeek, $endOfWeek) {
                $q->whereBetween('scheduled_date', [$startOfWeek, $endOfWeek])
                    ->orWhere(function ($sub) use ($startOfWeek, $endOfWeek) {
                        $sub->whereNull('scheduled_date')
                            ->whereBetween('preferred_date', [$startOfWeek, $endOfWeek]);
                    });
            });
        } elseif ($datePreset === 'pending') {
            $query->where('status', 'pending');
        }

        $requests = $query->paginate(15)->withQueryString();
        $user = $request->user();

        if ($user?->hasRole('Super Admin') || $user?->can('patients.view')) {
            $matches = $patientMatcher->matchesForRequests($requests->getCollection());

            $requests->getCollection()->each(function (AppointmentRequest $appointmentRequest) use ($matches, $patientMatcher): void {
                if ($appointmentRequest->converted_patient_id !== null) {
                    $appointmentRequest->setAttribute('existing_patient_match_id', null);
                    $appointmentRequest->setAttribute('has_ambiguous_patient_match', false);

                    return;
                }

                $matchingPatients = $matches->get(
                    $patientMatcher->key($appointmentRequest->name, $appointmentRequest->phone),
                    collect(),
                );

                $appointmentRequest->setAttribute(
                    'existing_patient_match_id',
                    $matchingPatients->count() === 1 ? $matchingPatients->first()->id : null,
                );
                $appointmentRequest->setAttribute('has_ambiguous_patient_match', $matchingPatients->count() > 1);
            });
        }

        $kpis = [
            'total_requests' => AppointmentRequest::count(),
            'pending_triage' => AppointmentRequest::where('status', 'pending')->count(),
            'contacted' => AppointmentRequest::where('status', 'contacted')->count(),
            'scheduled_today' => AppointmentRequest::whereDate('scheduled_date', $today)->count(),
            'converted_patients' => AppointmentRequest::whereNotNull('converted_patient_id')->count(),
        ];

        return Inertia::render('Admin/AppointmentRequests/Index', [
            'requests' => $requests,
            'kpis' => $kpis,
            'filters' => [
                'status' => $status,
                'search' => $search,
                'date_preset' => $datePreset,
            ],
        ]);
    }

    public function create(): Response
    {
        $doctors = Doctor::query()
            ->where('is_active', true)
            ->with([
                'schedules' => fn ($q) => $q->where('is_active', true)->orderBy('day_of_week'),
                'leaves' => fn ($q) => $q->whereDate('leave_date', '>=', now()->toDateString())->orderBy('leave_date'),
            ])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get(['id', 'name', 'name_bn', 'credentials', 'specialty', 'govt_reg_no', 'phone']);

        $recentPatients = Patient::query()
            ->latest('id')
            ->take(12)
            ->get(['id', 'name', 'phone', 'patient_no', 'patient_series', 'patient_code', 'gender', 'age_years', 'photo_path']);

        $settings = ClinicSetting::first();

        return Inertia::render('Admin/AppointmentRequests/Create', [
            'doctors' => $doctors,
            'recentPatients' => $recentPatients,
            'clinicVisitingHours' => filled($settings?->visiting_hours)
                ? $settings->visiting_hours
                : $settings?->formatVisitingHoursSummary('en'),
        ]);
    }

    public function store(StoreAppointmentIntakeRequest $request, CommunicationService $commService): RedirectResponse
    {
        $validated = $request->validated();
        $actor = $request->user();
        $scheduleImmediately = (bool) ($validated['schedule_immediately'] ?? false);

        DB::transaction(function () use ($validated, $actor, $scheduleImmediately, $commService): void {
            $status = $scheduleImmediately ? 'scheduled' : 'pending';
            $scheduledDate = $scheduleImmediately ? ($validated['scheduled_date'] ?? $validated['preferred_date'] ?? now()->toDateString()) : null;
            $scheduledTime = $scheduleImmediately ? ($validated['scheduled_time'] ?? $validated['preferred_time'] ?? null) : null;

            $appointmentRequest = AppointmentRequest::query()->create([
                'name' => $validated['name'],
                'phone' => $validated['phone'],
                'preferred_date' => $validated['preferred_date'] ?? null,
                'preferred_time' => $validated['preferred_time'] ?? null,
                'scheduled_date' => $scheduledDate,
                'scheduled_time' => $scheduledTime,
                'message' => $validated['message'] ?? null,
                'source' => $validated['source'],
                'created_by' => $actor->id,
                'handled_by' => $scheduleImmediately ? $actor->id : null,
                'status' => $status,
                'converted_patient_id' => $validated['patient_id'] ?? null,
                'doctor_id' => $validated['doctor_id'] ?? null,
            ]);

            $appointmentRequest->events()->create([
                'performed_by' => $actor->id,
                'performed_by_name' => $actor->name,
                'event_type' => $scheduleImmediately ? 'scheduled' : 'created',
                'new_status' => $status,
                'new_scheduled_date' => $scheduledDate,
                'new_scheduled_time' => $scheduledTime,
                'note' => $scheduleImmediately ? 'Immediately scheduled at intake' : 'Recorded at front desk intake',
            ]);

            if ($scheduleImmediately) {
                $commService->sendAppointmentConfirmation($appointmentRequest, $actor);
            }
        });

        $msg = $scheduleImmediately
            ? 'Appointment confirmed and scheduled successfully.'
            : 'Appointment request recorded. Confirm availability with the patient before scheduling.';

        return redirect()->route('admin.appointment_requests.index')
            ->with('success', $msg);
    }

    public function edit(AppointmentRequest $appointmentRequest): Response
    {
        $appointmentRequest->load([
            'creator:id,name',
            'handler:id,name',
            'doctor:id,name,name_bn,credentials,specialty',
            'events.performer:id,name',
        ]);

        $doctors = Doctor::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get(['id', 'name', 'name_bn', 'credentials', 'specialty', 'govt_reg_no']);

        return Inertia::render('Admin/AppointmentRequests/Edit', [
            'doctors' => $doctors,
            'appointmentRequest' => [
                'id' => $appointmentRequest->id,
                'name' => $appointmentRequest->name,
                'phone' => $appointmentRequest->phone,
                'preferred_date' => $appointmentRequest->preferred_date?->toDateString(),
                'preferred_time' => $this->formatTime($appointmentRequest->preferred_time),
                'message' => $appointmentRequest->message,
                'source' => $appointmentRequest->source,
                'status' => $appointmentRequest->status,
                'doctor_id' => $appointmentRequest->doctor_id,
                'doctor_name' => $appointmentRequest->doctor?->name,
                'scheduled_date' => $appointmentRequest->scheduled_date?->toDateString(),
                'scheduled_time' => $this->formatTime($appointmentRequest->scheduled_time),
                'creator_name' => $appointmentRequest->creator?->name,
                'handler_name' => $appointmentRequest->handler?->name,
                'events' => $appointmentRequest->events->map(fn (AppointmentRequestEvent $event): array => [
                    'id' => $event->id,
                    'event_type' => $event->event_type,
                    'performed_by_name' => $event->performed_by_name,
                    'previous_status' => $event->previous_status,
                    'new_status' => $event->new_status,
                    'previous_scheduled_date' => $event->previous_scheduled_date?->toDateString(),
                    'previous_scheduled_time' => $this->formatTime($event->previous_scheduled_time),
                    'new_scheduled_date' => $event->new_scheduled_date?->toDateString(),
                    'new_scheduled_time' => $this->formatTime($event->new_scheduled_time),
                    'reason' => $event->reason,
                    'created_at' => $event->created_at?->toIso8601String(),
                ])->values(),
            ],
        ]);
    }

    public function update(UpdateAppointmentRequest $request, AppointmentRequest $appointmentRequest): RedirectResponse
    {
        $validated = $request->validated();
        $actor = $request->user();

        DB::transaction(function () use ($appointmentRequest, $validated, $actor): void {
            $lockedRequest = AppointmentRequest::query()
                ->lockForUpdate()
                ->findOrFail($appointmentRequest->getKey());

            $previousStatus = $lockedRequest->status;
            $previousDate = $lockedRequest->scheduled_date?->toDateString();
            $previousTime = $this->formatTime($lockedRequest->scheduled_time);
            $nextDate = array_key_exists('scheduled_date', $validated)
                ? $validated['scheduled_date']
                : $previousDate;
            $nextTime = array_key_exists('scheduled_time', $validated)
                ? $validated['scheduled_time']
                : $previousTime;
            $statusChanged = $previousStatus !== $validated['status'];
            $slotChanged = $previousDate !== $nextDate || $previousTime !== $nextTime;

            $lockedRequest->update([
                'status' => $validated['status'],
                'doctor_id' => array_key_exists('doctor_id', $validated) ? $validated['doctor_id'] : $lockedRequest->doctor_id,
                'scheduled_date' => $nextDate,
                'scheduled_time' => $nextTime,
                'handled_by' => $actor->id,
            ]);

            if ($statusChanged || $slotChanged) {
                $eventType = $previousStatus === 'scheduled' && $slotChanged
                    ? 'rescheduled'
                    : ($validated['status'] === 'scheduled' && $previousStatus !== 'scheduled' ? 'scheduled' : 'status_changed');

                $lockedRequest->events()->create([
                    'performed_by' => $actor->id,
                    'performed_by_name' => $actor->name,
                    'event_type' => $eventType,
                    'previous_status' => $previousStatus,
                    'new_status' => $validated['status'],
                    'previous_scheduled_date' => $previousDate,
                    'previous_scheduled_time' => $previousTime,
                    'new_scheduled_date' => $nextDate,
                    'new_scheduled_time' => $nextTime,
                    'reason' => $validated['reason'] ?? null,
                ]);

                if ($validated['status'] === 'scheduled') {
                    try {
                        app(CommunicationService::class)->sendAppointmentConfirmation($lockedRequest, $actor);
                    } catch (\Throwable $e) {
                        // Fail-safe: SMS delivery failure must never break status update
                    }
                }
            }
        });

        return redirect()->route('admin.appointment_requests.edit', $appointmentRequest)
            ->with('success', 'Appointment request updated.');
    }

    public function quickStatus(Request $request, AppointmentRequest $appointmentRequest): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'string', 'in:pending,contacted,scheduled,cancelled'],
        ]);

        $actor = $request->user();

        DB::transaction(function () use ($appointmentRequest, $validated, $actor): void {
            $previousStatus = $appointmentRequest->status;
            $appointmentRequest->update([
                'status' => $validated['status'],
                'handled_by' => $actor->id,
            ]);

            $appointmentRequest->events()->create([
                'performed_by' => $actor->id,
                'performed_by_name' => $actor->name,
                'event_type' => 'status_changed',
                'previous_status' => $previousStatus,
                'new_status' => $validated['status'],
                'new_scheduled_date' => $appointmentRequest->scheduled_date,
                'new_scheduled_time' => $appointmentRequest->scheduled_time,
            ]);
        });

        return back()->with('success', "Appointment request #{$appointmentRequest->id} updated to {$validated['status']}.");
    }

    public function convertToPatient(Request $request, AppointmentRequest $appointmentRequest, AppointmentRequestPatientMatcher $patientMatcher): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user?->hasRole('Super Admin') || $user?->can('patients.create'), 403);

        if ($appointmentRequest->converted_patient_id !== null) {
            return redirect()->route('admin.appointment_requests.index')
                ->with('warning', 'This appointment request has already been linked to a patient. No duplicate patient was created.');
        }

        $matchingPatients = $patientMatcher->matchesFor($appointmentRequest);

        if ($matchingPatients->isNotEmpty()) {
            $message = $matchingPatients->count() === 1
                ? 'A patient with the same name and phone already exists. Link the existing patient instead of creating a duplicate.'
                : 'Multiple patients match this request. Review the patient records before continuing; no new patient was created.';

            return redirect()->route('admin.appointment_requests.index')->with('warning', $message);
        }

        return redirect()->route('admin.patients.create', [
            'appointment_request_id' => $appointmentRequest->id,
        ]);
    }

    public function linkExistingPatient(
        LinkExistingAppointmentPatientRequest $request,
        AppointmentRequest $appointmentRequest,
        AppointmentRequestPatientMatcher $patientMatcher,
    ): RedirectResponse {
        $alreadyLinked = false;
        $actor = $request->user();

        DB::transaction(function () use ($request, $appointmentRequest, $patientMatcher, $actor, &$alreadyLinked): void {
            $lockedRequest = AppointmentRequest::query()
                ->lockForUpdate()
                ->findOrFail($appointmentRequest->getKey());

            if ($lockedRequest->converted_patient_id !== null) {
                $alreadyLinked = true;

                return;
            }

            $matchingPatients = $patientMatcher->matchesFor($lockedRequest);
            $selectedPatientId = (int) $request->validated('patient_id');

            if ($matchingPatients->count() !== 1 || (int) $matchingPatients->first()->id !== $selectedPatientId) {
                throw ValidationException::withMessages([
                    'patient_id' => 'The exact patient match changed or is ambiguous. Review the records before linking.',
                ]);
            }

            $lockedRequest->converted_patient_id = $selectedPatientId;
            $lockedRequest->save();
            $lockedRequest->events()->create([
                'performed_by' => $actor->id,
                'performed_by_name' => $actor->name,
                'event_type' => 'patient_linked',
                'previous_status' => $lockedRequest->status,
                'new_status' => $lockedRequest->status,
                'previous_scheduled_date' => $lockedRequest->scheduled_date?->toDateString(),
                'previous_scheduled_time' => $this->formatTime($lockedRequest->scheduled_time),
                'new_scheduled_date' => $lockedRequest->scheduled_date?->toDateString(),
                'new_scheduled_time' => $this->formatTime($lockedRequest->scheduled_time),
                'reason' => 'Staff linked the existing patient after reviewing an exact name and phone match.',
            ]);
        });

        if ($alreadyLinked) {
            return redirect()->route('admin.appointment_requests.index')
                ->with('warning', 'This appointment request has already been linked to a patient.');
        }

        return redirect()->route('admin.appointment_requests.index')
            ->with('success', 'The existing patient was linked to this appointment request.');
    }

    public function destroy(Request $request, AppointmentRequest $appointmentRequest): RedirectResponse
    {
        $actor = $request->user();

        DB::transaction(function () use ($appointmentRequest, $actor): void {
            $lockedRequest = AppointmentRequest::query()
                ->lockForUpdate()
                ->findOrFail($appointmentRequest->getKey());

            $scheduledDate = $lockedRequest->scheduled_date?->toDateString();
            $scheduledTime = $this->formatTime($lockedRequest->scheduled_time);

            $lockedRequest->events()->create([
                'performed_by' => $actor->id,
                'performed_by_name' => $actor->name,
                'event_type' => 'archived',
                'previous_status' => $lockedRequest->status,
                'new_status' => $lockedRequest->status,
                'previous_scheduled_date' => $scheduledDate,
                'previous_scheduled_time' => $scheduledTime,
                'new_scheduled_date' => $scheduledDate,
                'new_scheduled_time' => $scheduledTime,
                'reason' => 'Removed from the active appointment request list.',
            ]);

        });

        return redirect()->route('admin.appointment_requests.index')
            ->with('success', 'Appointment request removed from the active list. Its audit history was preserved.');
    }

    private function formatTime(?string $time): ?string
    {
        return $time === null ? null : substr($time, 0, 5);
    }

    public function export(Request $request, CatalogImportExportService $service): StreamedResponse
    {
        return $service->exportAppointments($request);
    }

    public function downloadTemplate(CatalogImportExportService $service): StreamedResponse
    {
        return $service->templateAppointments();
    }

    public function import(ImportCatalogFileRequest $request, CatalogImportExportService $service): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user && ($user->hasRole('Super Admin') || $user->can('appointments.create')), 403);

        $result = $service->importAppointments(
            $request->file('file'),
            (string) $request->validated('duplicate_strategy'),
            $user
        );
        $flash = $service->formatImportSummary('Appointment Requests', $result);

        $response = redirect()->route('admin.appointment_requests.index')->with('success', $flash['success']);
        if ($flash['warning'] !== null) {
            $response->with('warning', $flash['warning']);
        }

        return $response;
    }
}
