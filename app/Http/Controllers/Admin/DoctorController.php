<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ImportCatalogFileRequest;
use App\Http\Requests\Admin\StoreDoctorRequest;
use App\Http\Requests\Admin\UpdateDoctorRequest;
use App\Models\Doctor;
use App\Models\User;
use App\Models\Visit;
use App\Services\Admin\CatalogImportExportService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DoctorController extends Controller
{
    public function index(Request $request): Response
    {
        $search = $request->query('search');
        $status = $request->query('status', 'all');
        $account = $request->query('account', 'all');

        $query = Doctor::query()
            ->with(['user:id,name,username,email'])
            ->withCount(['visits', 'schedules', 'leaves'])
            ->search($search)
            ->account($account);

        if ($status === 'active') {
            $query->where('is_active', true);
        } elseif ($status === 'inactive') {
            $query->where('is_active', false);
        }

        $query->orderBy('sort_order', 'asc')->orderBy('name', 'asc');

        $kpis = [
            'total' => Doctor::count(),
            'active' => Doctor::where('is_active', true)->count(),
            'inactive' => Doctor::where('is_active', false)->count(),
            'linked_account' => Doctor::whereNotNull('user_id')->count(),
            'scheduled' => Doctor::whereHas('schedules', fn ($q) => $q->where('is_active', true))->count(),
            'total_visits' => Visit::count(),
        ];

        return Inertia::render('Admin/Doctors/Index', [
            'doctors' => $query->paginate(15)->withQueryString(),
            'kpis' => $kpis,
            'filters' => [
                'search' => $search ?? '',
                'status' => $status,
                'account' => $account,
            ],
        ]);
    }

    public function show(Doctor $doctor): Response
    {
        $doctor->load(['user:id,name,username,email', 'schedules' => fn ($q) => $q->orderBy('day_of_week')]);
        $doctor->loadCount(['visits', 'schedules', 'leaves', 'queueTokens']);

        return Inertia::render('Admin/Doctors/Show', [
            'doctor' => [
                ...$doctor->toArray(),
                'photo_url' => $doctor->photo_path ? route('doctors.photo', $doctor) : null,
                'signature_url' => $doctor->signature_path ? route('doctors.signature', $doctor) : null,
                'seal_url' => $doctor->seal_path ? route('doctors.seal', $doctor) : null,
            ],
        ]);
    }

    public function create(): Response
    {
        $canManageDoctorAccounts = request()->user()->hasRole('Super Admin');

        return Inertia::render('Admin/Doctors/Create', [
            'canManageDoctorAccounts' => $canManageDoctorAccounts,
            'doctorAccounts' => $canManageDoctorAccounts ? $this->availableDoctorAccounts() : [],
        ]);
    }

    public function store(StoreDoctorRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        if ($request->hasFile('photo')) {
            $validated['photo_path'] = $request->file('photo')->store('doctors', 'public');
        }
        if ($request->hasFile('signature')) {
            $validated['signature_path'] = $request->file('signature')->store('doctors', 'public');
        }
        if ($request->hasFile('seal')) {
            $validated['seal_path'] = $request->file('seal')->store('doctors', 'public');
        }

        unset($validated['photo'], $validated['signature'], $validated['seal'], $validated['remove_photo'], $validated['remove_signature'], $validated['remove_seal']);
        $validated['is_active'] = $validated['is_active'] ?? false;
        $validated['sort_order'] = $validated['sort_order'] ?? 0;

        Doctor::create($validated);

        return redirect()->route('admin.doctors.index')->with('success', 'Doctor added successfully.');
    }

    public function edit(Doctor $doctor): Response
    {
        $canManageDoctorAccounts = request()->user()->hasRole('Super Admin');

        return Inertia::render('Admin/Doctors/Edit', [
            'doctor' => [
                ...$doctor->toArray(),
                'photo_url' => $doctor->photo_path ? route('doctors.photo', $doctor) : null,
                'signature_url' => $doctor->signature_path ? route('doctors.signature', $doctor) : null,
                'seal_url' => $doctor->seal_path ? route('doctors.seal', $doctor) : null,
            ],
            'canManageDoctorAccounts' => $canManageDoctorAccounts,
            'doctorAccounts' => $canManageDoctorAccounts ? $this->availableDoctorAccounts($doctor) : [],
        ]);
    }

    public function update(UpdateDoctorRequest $request, Doctor $doctor): RedirectResponse
    {
        $validated = $request->validated();

        // Photo handling
        $newPhotoPath = null;
        if ($request->boolean('remove_photo')) {
            $validated['photo_path'] = null;
        } elseif ($request->hasFile('photo')) {
            $newPhotoPath = $request->file('photo')->store('doctors', 'public');
            $validated['photo_path'] = $newPhotoPath;
        }

        // Signature handling
        $newSignaturePath = null;
        if ($request->boolean('remove_signature')) {
            $validated['signature_path'] = null;
        } elseif ($request->hasFile('signature')) {
            $newSignaturePath = $request->file('signature')->store('doctors', 'public');
            $validated['signature_path'] = $newSignaturePath;
        }

        // Seal handling
        $newSealPath = null;
        if ($request->boolean('remove_seal')) {
            $validated['seal_path'] = null;
        } elseif ($request->hasFile('seal')) {
            $newSealPath = $request->file('seal')->store('doctors', 'public');
            $validated['seal_path'] = $newSealPath;
        }

        unset(
            $validated['photo'],
            $validated['signature'],
            $validated['seal'],
            $validated['remove_photo'],
            $validated['remove_signature'],
            $validated['remove_seal'],
        );

        $wasUpdated = DB::transaction(function () use ($doctor, $validated): bool {
            $lockedDoctor = Doctor::query()->lockForUpdate()->findOrFail($doctor->id);

            if (array_key_exists('user_id', $validated)
                && (string) $validated['user_id'] !== (string) $lockedDoctor->user_id
                && Visit::withTrashed()->where('doctor_id', $lockedDoctor->id)->exists()) {
                return false;
            }

            $lockedDoctor->update($validated);

            return true;
        });

        if (! $wasUpdated) {
            if ($newPhotoPath !== null) {
                Storage::disk('public')->delete($newPhotoPath);
            }
            if ($newSignaturePath !== null) {
                Storage::disk('public')->delete($newSignaturePath);
            }
            if ($newSealPath !== null) {
                Storage::disk('public')->delete($newSealPath);
            }

            return back()->withErrors([
                'user_id' => 'This Doctor has visit history. Changing the linked account requires a separately approved handover process.',
            ]);
        }

        if (($newPhotoPath !== null || $request->boolean('remove_photo')) && $doctor->photo_path !== null) {
            $this->deleteDoctorPhotoIfUnused($doctor->photo_path, $doctor->id);
        }
        if (($newSignaturePath !== null || $request->boolean('remove_signature')) && $doctor->signature_path !== null) {
            $this->deleteDoctorPhotoIfUnused($doctor->signature_path, $doctor->id);
        }
        if (($newSealPath !== null || $request->boolean('remove_seal')) && $doctor->seal_path !== null) {
            $this->deleteDoctorPhotoIfUnused($doctor->seal_path, $doctor->id);
        }

        return redirect()->route('admin.doctors.index')->with('success', 'Doctor updated successfully.');
    }

    public function destroy(Doctor $doctor): RedirectResponse
    {
        $deleted = DB::transaction(function () use ($doctor): bool {
            $lockedDoctor = Doctor::query()->lockForUpdate()->findOrFail($doctor->id);

            if (Visit::withTrashed()->where('doctor_id', $lockedDoctor->id)->exists()) {
                return false;
            }

            $lockedDoctor->delete();

            return true;
        });

        if (! $deleted) {
            return back()->withErrors([
                'doctor' => 'This Doctor has visit history. Deactivate the profile instead to preserve clinical authorship.',
            ]);
        }

        if ($doctor->photo_path) {
            Storage::disk('public')->delete($doctor->photo_path);
        }

        return back()->with('success', 'Doctor deleted.');
    }

    public function toggleStatus(Doctor $doctor): RedirectResponse
    {
        $doctor->update(['is_active' => ! $doctor->is_active]);

        $statusText = $doctor->is_active ? 'activated' : 'deactivated';

        return back()->with('success', "Doctor {$doctor->name} has been {$statusText}.");
    }

    /**
     * @return Collection<int, User>
     */
    private function availableDoctorAccounts(?Doctor $doctor = null): Collection
    {
        return User::query()
            ->where('is_active', true)
            ->where(function ($query) use ($doctor): void {
                $query->whereDoesntHave('doctorProfile');

                if ($doctor !== null) {
                    $query->orWhereHas('doctorProfile', fn ($profileQuery) => $profileQuery->whereKey($doctor->id));
                }
            })
            ->orderBy('name')
            ->get(['id', 'name', 'username']);
    }

    private function deleteDoctorPhotoIfUnused(?string $path, int $doctorId): void
    {
        if (! is_string($path)
            || preg_match('/\Adoctors\/[a-z0-9][a-z0-9._-]*\.(?:jpe?g|png|webp)\z/i', $path) !== 1
            || Doctor::query()->where(function ($query) use ($path) {
                $query->where('photo_path', $path)
                    ->orWhere('signature_path', $path)
                    ->orWhere('seal_path', $path);
            })->where('id', '!=', $doctorId)->exists()) {
            return;
        }

        Storage::disk('public')->delete($path);

        $legacyRoot = realpath(public_path('storage/doctors'));
        $legacyPath = realpath(public_path('storage/'.$path));

        if (is_string($legacyRoot)
            && is_string($legacyPath)
            && is_file($legacyPath)
            && str_starts_with(
                strtolower($legacyPath),
                strtolower(rtrim($legacyRoot, '\\/').DIRECTORY_SEPARATOR),
            )) {
            File::delete($legacyPath);
        }
    }

    public function export(Request $request, CatalogImportExportService $service): StreamedResponse
    {
        return $service->exportDoctors($request);
    }

    public function downloadTemplate(CatalogImportExportService $service): StreamedResponse
    {
        return $service->templateDoctors();
    }

    public function import(ImportCatalogFileRequest $request, CatalogImportExportService $service): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user && ($user->hasRole('Super Admin') || $user->can('doctors.create')), 403);

        $result = $service->importDoctors(
            $request->file('file'),
            (string) $request->validated('duplicate_strategy')
        );
        $flash = $service->formatImportSummary('Doctors', $result);

        $response = redirect()->route('admin.doctors.index')->with('success', $flash['success']);
        if ($flash['warning'] !== null) {
            $response->with('warning', $flash['warning']);
        }

        return $response;
    }
}
