<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateClinicSettingsRequest;
use App\Http\Requests\Admin\UpdateOldOrOtherIdConfigRequest;
use App\Models\ClinicSetting;
use App\Models\Patient;
use App\Models\PatientNumberingProfile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;

class ClinicSettingController extends Controller
{
    public function edit()
    {
        $settings = ClinicSetting::first();

        $schedule = $settings?->visiting_hours_schedule;
        $scheduleMode = $schedule['mode'] ?? 'selected_hours';
        $activeDaysCount = 0;
        if (! empty($schedule['days']) && is_array($schedule['days'])) {
            foreach ($schedule['days'] as $slots) {
                if (! empty($slots) && is_array($slots)) {
                    $activeDaysCount++;
                }
            }
        }

        $practiceType = $settings?->practice_type ?? 'homeopathy';
        $practiceLabel = match ($practiceType) {
            'homeopathy' => '🌿 Classical Homeopathy',
            'general_practice' => '💊 General Practice',
            'integrative_dual' => '⚖️ Integrative Dual',
            default => '🌿 Classical Homeopathy',
        };

        $kpis = [
            'practice_type' => $practiceType,
            'practice_label' => $practiceLabel,
            'auto_deduct_inventory' => (bool) ($settings?->auto_deduct_inventory ?? false),
            'default_consultation_fee' => (float) ($settings?->default_consultation_fee ?? 500),
            'has_custom_logo' => ! empty($settings?->logo_path),
            'has_custom_favicon' => ! empty($settings?->favicon_path),
            'schedule_mode' => $scheduleMode,
            'active_days_count' => $activeDaysCount,
            'bkash_number' => $settings?->bkash_number ?? null,
            'pre_printed_top_margin_mm' => ($settings?->getPrescriptionConfig() ?? ClinicSetting::defaultPrescriptionConfig())['pre_printed_top_margin_mm'] ?? 38,
        ];

        return Inertia::render('Admin/Settings/Edit', [
            'settings' => $settings,
            'kpis' => $kpis,
            'prePrintedTopMarginMm' => $kpis['pre_printed_top_margin_mm'],
            'logoUrl' => $settings?->logo_path ? route('clinic.logo') : null,
            'faviconUrl' => $settings?->favicon_path ? route('clinic.favicon') : null,
        ]);
    }

    public function editGeneral()
    {
        $profiles = PatientNumberingProfile::query()
            ->with('sequences')
            ->withCount('patients')
            ->orderByDesc('is_default')
            ->orderBy('name')
            ->get()
            ->map(function (PatientNumberingProfile $profile): array {
                $periodKey = $profile->reset_annually ? now()->format('Y') : 'all';
                $nextNumber = $profile->sequences->firstWhere('period_key', $periodKey)?->next_number
                    ?? $profile->starting_number;

                return [
                    'id' => $profile->id,
                    'name' => $profile->name,
                    'category' => $profile->category,
                    'category_code' => $profile->category_code,
                    'prefix' => $profile->prefix,
                    'include_year' => $profile->include_year,
                    'reset_annually' => $profile->reset_annually,
                    'separator' => $profile->separator,
                    'number_padding' => $profile->number_padding,
                    'starting_number' => $profile->starting_number,
                    'is_active' => $profile->is_active,
                    'is_default' => $profile->is_default,
                    'patients_count' => $profile->patients_count,
                    'next_number' => $nextNumber,
                    'preview' => $profile->formatPatientIdentifier($nextNumber),
                ];
            });

        $oldOrOtherIdConfig = ClinicSetting::currentOldOrOtherIdConfig();
        $oldOrOtherIdPreview = Patient::generateNextOldOrOtherId(
            $oldOrOtherIdConfig['prefix'],
            $oldOrOtherIdConfig['number_padding']
        );

        $defaultProfile = $profiles->firstWhere('is_default', true);

        $kpis = [
            'total_profiles' => $profiles->count(),
            'active_profiles' => $profiles->where('is_active', true)->count(),
            'default_profile_name' => $defaultProfile['name'] ?? 'None',
            'default_profile_preview' => $defaultProfile['preview'] ?? 'None',
            'old_id_mode' => $oldOrOtherIdConfig['mode'] ?? 'auto',
            'total_registered_patients' => (int) $profiles->sum('patients_count'),
        ];

        return Inertia::render('Admin/Settings/General', [
            'profiles' => $profiles,
            'kpis' => $kpis,
            'oldOrOtherIdConfig' => array_merge($oldOrOtherIdConfig, [
                'preview' => $oldOrOtherIdPreview,
            ]),
        ]);
    }

    public function updateOldOrOtherIdConfig(UpdateOldOrOtherIdConfigRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $settings = ClinicSetting::query()->firstOrCreate([], [
            'clinic_name_en' => 'Clinic',
        ]);

        $stored = $settings->patient_form_config ?? [];
        $stored['old_or_other_id_numbering'] = [
            'mode' => $validated['mode'],
            'prefix' => $validated['prefix'] ?? 'OLD-',
            'number_padding' => (int) $validated['number_padding'],
            'allow_staff_override' => (bool) $validated['allow_staff_override'],
            'max_length' => (int) $validated['max_length'],
        ];

        if (isset($stored['fields']['old_or_other_id'])) {
            $stored['fields']['old_or_other_id']['max_length'] = (int) $validated['max_length'];
            $stored['fields']['old_or_other_id']['mode'] = $validated['mode'];
            $stored['fields']['old_or_other_id']['prefix'] = $validated['prefix'] ?? 'OLD-';
            $stored['fields']['old_or_other_id']['number_padding'] = (int) $validated['number_padding'];
            $stored['fields']['old_or_other_id']['allow_staff_override'] = (bool) $validated['allow_staff_override'];
        }

        $settings->update(['patient_form_config' => $stored]);

        return redirect()->route('admin.general_settings.edit')->with('success', 'Old/Other ID numbering configuration updated successfully.');
    }

    public function update(UpdateClinicSettingsRequest $request)
    {
        $validated = $request->validated();
        $settings = ClinicSetting::first();

        if (array_key_exists('visiting_hours_schedule', $validated) && is_array($validated['visiting_hours_schedule'])) {
            $validated['visiting_hours_schedule'] = ClinicSetting::normalizeVisitingHoursSchedule($validated['visiting_hours_schedule']);
        }

        // Handle Clinic Logo upload / removal
        if ($request->boolean('remove_logo')) {
            if ($settings?->logo_path) {
                Storage::disk('public')->delete($settings->logo_path);
            }
            $validated['logo_path'] = null;
        } elseif ($request->hasFile('logo')) {
            if ($settings?->logo_path) {
                Storage::disk('public')->delete($settings->logo_path);
            }
            $validated['logo_path'] = $request->file('logo')->store('branding', 'public');
        }
        unset($validated['logo'], $validated['remove_logo']);

        // Handle Clinic Favicon upload / removal
        if ($request->boolean('remove_favicon')) {
            if ($settings?->favicon_path) {
                Storage::disk('public')->delete($settings->favicon_path);
            }
            $validated['favicon_path'] = null;
        } elseif ($request->hasFile('favicon')) {
            if ($settings?->favicon_path) {
                Storage::disk('public')->delete($settings->favicon_path);
            }
            $validated['favicon_path'] = $request->file('favicon')->store('branding', 'public');
        }
        unset($validated['favicon'], $validated['remove_favicon']);

        if (array_key_exists('pre_printed_top_margin_mm', $validated) && $validated['pre_printed_top_margin_mm'] !== null) {
            $prescriptionConfig = $settings?->getPrescriptionConfig() ?? ClinicSetting::defaultPrescriptionConfig();
            $prescriptionConfig['pre_printed_top_margin_mm'] = max(10, min(90, (int) $validated['pre_printed_top_margin_mm']));
            $validated['prescription_config'] = $prescriptionConfig;
        }
        unset($validated['pre_printed_top_margin_mm']);

        if ($settings) {
            $settings->update($validated);
        } else {
            ClinicSetting::create([
                ...$validated,
                'doctor_name' => '',
                'doctor_credentials' => '',
                'patient_no_series' => 'A',
                'patient_no_next' => 1,
            ]);
        }

        return redirect()->route('admin.settings.edit')->with('success', 'Settings updated.');
    }
}
