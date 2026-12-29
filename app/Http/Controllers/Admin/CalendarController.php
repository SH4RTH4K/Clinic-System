<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ImportCatalogFileRequest;
use App\Models\AppointmentRequest;
use App\Models\Doctor;
use App\Models\DoctorLeave;
use App\Models\Visit;
use App\Services\Admin\CatalogImportExportService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CalendarController extends Controller
{
    /**
     * Display the Doctor Visual Calendar.
     */
    public function index(Request $request): Response
    {
        $doctorId = $request->input('doctor_id');
        $month = $request->input('month', Carbon::today()->format('Y-m'));
        $search = trim($request->input('search', ''));
        $eventType = $request->input('event_type', 'all');

        $startDate = Carbon::parse($month.'-01')->startOfMonth()->toDateString();
        $endDate = Carbon::parse($month.'-01')->endOfMonth()->toDateString();

        $doctors = Doctor::query()
            ->where('is_active', true)
            ->with(['schedules' => fn ($q) => $q->active()])
            ->orderBy('sort_order')
            ->get();

        // 1. Scheduled Appointments (clinic-wide or filtered by doctor)
        $appointments = AppointmentRequest::query()
            ->with('doctor:id,name')
            ->whereNotNull('scheduled_date')
            ->whereDate('scheduled_date', '>=', $startDate)
            ->whereDate('scheduled_date', '<=', $endDate)
            ->when($doctorId, fn ($q) => $q->where('doctor_id', $doctorId))
            ->when($search, function ($q, $search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%")
                        ->orWhere('message', 'like', "%{$search}%")
                        ->orWhereHas('doctor', fn ($dq) => $dq->where('name', 'like', "%{$search}%"));
                });
            })
            ->get(['id', 'name', 'phone', 'scheduled_date', 'scheduled_time', 'status', 'doctor_id']);

        // 2. Clinical Visits
        $visits = Visit::query()
            ->with(['patient:id,name,phone,patient_no,patient_series,patient_code', 'doctor:id,name'])
            ->whereDate('visit_date', '>=', $startDate)
            ->whereDate('visit_date', '<=', $endDate)
            ->when($doctorId, fn ($q) => $q->where('doctor_id', $doctorId))
            ->when($search, function ($q, $search) {
                $q->where(function ($query) use ($search) {
                    $query->whereHas('patient', function ($sub) use ($search) {
                        $sub->where('name', 'like', "%{$search}%")
                            ->orWhere('phone', 'like', "%{$search}%")
                            ->orWhere('patient_code', 'like', "%{$search}%")
                            ->orWhere('patient_no', 'like', "%{$search}%");
                    })->orWhereHas('doctor', function ($sub) use ($search) {
                        $sub->where('name', 'like', "%{$search}%");
                    });
                });
            })
            ->get(['id', 'visit_date', 'patient_id', 'doctor_id', 'status']);

        // 3. Doctor Leaves / Holidays
        $leaves = DoctorLeave::query()
            ->with('doctor:id,name')
            ->whereDate('leave_date', '>=', $startDate)
            ->whereDate('leave_date', '<=', $endDate)
            ->when($doctorId, fn ($q) => $q->where('doctor_id', $doctorId))
            ->when($search, function ($q, $search) {
                $q->where(function ($query) use ($search) {
                    $query->whereHas('doctor', fn ($sub) => $sub->where('name', 'like', "%{$search}%"))
                        ->orWhere('reason', 'like', "%{$search}%");
                });
            })
            ->get();

        // 4. Compute recurring weekly doctor shifts mapped by day_of_week (0=Sun .. 6=Sat)
        $doctorShifts = [];
        foreach ($doctors as $doc) {
            if ($doctorId && (int) $doc->id !== (int) $doctorId) {
                continue;
            }
            foreach ($doc->schedules as $sch) {
                if ($sch->is_active) {
                    $doctorShifts[$sch->day_of_week][] = [
                        'doctor_id' => $doc->id,
                        'doctor_name' => $doc->name,
                        'chamber_no' => $sch->chamber_no ?? 'Chamber 1',
                        'start_time' => $sch->start_time ? substr($sch->start_time, 0, 5) : '09:00',
                        'end_time' => $sch->end_time ? substr($sch->end_time, 0, 5) : '14:00',
                        'max_patients' => $sch->max_patients,
                    ];
                }
            }
        }

        // 5. Monthly Executive KPI summary
        $todayStr = Carbon::today()->toDateString();
        $todayApptsCount = AppointmentRequest::query()->whereDate('scheduled_date', $todayStr)->count();
        $todayVisitsCount = Visit::query()->whereDate('visit_date', $todayStr)->count();

        $kpis = [
            'total_appointments' => $appointments->count(),
            'total_visits' => $visits->count(),
            'total_leaves' => $leaves->count(),
            'today_activity' => $todayApptsCount + $todayVisitsCount,
            'active_doctors' => $doctors->count(),
        ];

        return Inertia::render('Admin/Calendar/Index', [
            'doctors' => $doctors,
            'appointments' => $appointments,
            'visits' => $visits,
            'leaves' => $leaves,
            'doctorShifts' => $doctorShifts,
            'kpis' => $kpis,
            'filters' => [
                'doctor_id' => $doctorId,
                'month' => $month,
                'search' => $search,
                'event_type' => $eventType,
            ],
            'startDate' => $startDate,
            'endDate' => $endDate,
        ]);
    }

    /**
     * JSON events feed for interactive calendar views.
     */
    public function events(Request $request): JsonResponse
    {
        $doctorId = $request->input('doctor_id');
        $start = $request->input('start', Carbon::today()->startOfMonth()->toDateString());
        $end = $request->input('end', Carbon::today()->endOfMonth()->toDateString());

        $appointments = AppointmentRequest::query()
            ->with('doctor:id,name')
            ->whereNotNull('scheduled_date')
            ->whereDate('scheduled_date', '>=', $start)
            ->whereDate('scheduled_date', '<=', $end)
            ->when($doctorId, fn ($q) => $q->where('doctor_id', $doctorId))
            ->get()
            ->map(fn ($appt) => [
                'id' => 'appt-'.$appt->id,
                'type' => 'appointment',
                'title' => 'Appt: '.$appt->name.($appt->doctor ? ' · '.$appt->doctor->name : ''),
                'date' => $appt->scheduled_date->toDateString(),
                'time' => $appt->scheduled_time,
                'status' => $appt->status,
                'doctor_id' => $appt->doctor_id,
                'url' => route('admin.appointment_requests.edit', $appt->id),
            ]);

        $visits = Visit::query()
            ->with(['patient:id,name'])
            ->whereDate('visit_date', '>=', $start)
            ->whereDate('visit_date', '<=', $end)
            ->when($doctorId, fn ($q) => $q->where('doctor_id', $doctorId))
            ->get()
            ->map(fn ($visit) => [
                'id' => 'visit-'.$visit->id,
                'type' => 'visit',
                'title' => 'Visit: '.($visit->patient?->name ?? 'Patient'),
                'date' => $visit->visit_date->toDateString(),
                'status' => $visit->status,
                'url' => route('admin.visits.show', $visit->id),
            ]);

        $leaves = DoctorLeave::query()
            ->with('doctor:id,name')
            ->whereDate('leave_date', '>=', $start)
            ->whereDate('leave_date', '<=', $end)
            ->when($doctorId, fn ($q) => $q->where('doctor_id', $doctorId))
            ->get()
            ->map(fn ($leave) => [
                'id' => 'leave-'.$leave->id,
                'type' => 'leave',
                'title' => 'Off: '.($leave->doctor?->name ?? 'Doctor').($leave->reason ? " ({$leave->reason})" : ''),
                'date' => $leave->leave_date->toDateString(),
                'status' => 'off',
            ]);

        return response()->json([
            'events' => $appointments->concat($visits)->concat($leaves)->values(),
        ]);
    }

    public function export(Request $request, CatalogImportExportService $service): StreamedResponse
    {
        return $service->exportCalendarEvents($request);
    }

    public function downloadLeaveTemplate(CatalogImportExportService $service): StreamedResponse
    {
        return $service->templateDoctorLeaves();
    }

    public function importLeaves(ImportCatalogFileRequest $request, CatalogImportExportService $service): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user && ($user->hasRole('Super Admin') || $user->can('calendar.manage')), 403);

        $result = $service->importDoctorLeaves(
            $request->file('file'),
            (string) $request->validated('duplicate_strategy')
        );
        $flash = $service->formatImportSummary('Doctor Leaves', $result);

        $response = redirect()->route('admin.calendar.index')->with('success', $flash['success']);
        if ($flash['warning'] !== null) {
            $response->with('warning', $flash['warning']);
        }

        return $response;
    }
}
