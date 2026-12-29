<?php

namespace App\Services\Admin;

use App\Models\Medicine;
use App\Models\Patient;
use App\Models\PatientAttachment;
use App\Models\PrescriptionItem;
use App\Models\Symptom;
use App\Models\User;
use App\Models\Visit;

class PatientClinicalHistoryService
{
    /**
     * Build longitudinal clinical history, repeatable prescription summary, and attachments for a patient.
     *
     * @return array<string, mixed>
     */
    public function buildForPatient(
        Patient $patient,
        ?User $user = null,
        ?int $excludeVisitId = null,
        int $limit = 15,
    ): array {
        $canViewClinical = $user === null
            || ($user->is_active === true && ($user->hasRole('Super Admin') || $user->can('clinical_records.view')));

        $canViewAttachments = $canViewClinical
            || ($user !== null && $user->is_active === true && $user->can('attachments.view'));

        $pastVisits = [];
        $lastPrescription = null;

        if ($canViewClinical) {
            $medicineColumns = Medicine::hasRadarColumns()
                ? 'id,name,potency,abbreviation,kingdom'
                : 'id,name,potency';
            $symptomColumns = Symptom::hasRepertoryColumns()
                ? 'id,code,name_en,name_bn,category,rubric_path'
                : 'id,code,name_en,name_bn,category';

            $visits = $patient->visits()
                ->where('status', '!=', 'cancelled')
                ->when($excludeVisitId !== null, fn ($query) => $query->where('id', '!=', $excludeVisitId))
                ->with([
                    'doctor:id,name,name_bn,credentials',
                    'vital',
                    "symptoms:{$symptomColumns}",
                    'labInvestigations:id,visit_id,lab_investigation_id,test_name,instructions,status',
                    'adviceItems:id,text_en,text_bn',
                    'foodRestrictions:id,text_en,text_bn',
                    "prescriptionItems.medicine:{$medicineColumns}",
                    'prescriptionItems.pharmaceutical:id,brand_name,generic_name,strength,dosage_form',
                ])
                ->orderByDesc('visit_date')
                ->orderByDesc('id')
                ->limit($limit)
                ->get();

            $pastVisits = $visits
                ->map(fn (Visit $visit): array => $this->formatVisit($visit))
                ->values()
                ->all();

            $repeatableVisits = $visits->filter(
                fn (Visit $visit): bool => $visit->prescriptionItems->isNotEmpty()
                    && $visit->prescription_status !== 'cancelled'
            );

            $latestVisitWithRx = $repeatableVisits->firstWhere('status', 'finalized')
                ?? $repeatableVisits->first();

            if ($latestVisitWithRx !== null) {
                $lastPrescription = $this->formatLastPrescription($latestVisitWithRx);
            }
        }

        $attachments = $canViewAttachments
            ? $patient->attachments()
                ->latest()
                ->limit(10)
                ->get()
                ->map(fn (PatientAttachment $attachment): array => [
                    'id' => $attachment->id,
                    'visit_id' => $attachment->visit_id,
                    'title' => $attachment->title,
                    'category' => $attachment->category,
                    'file_name' => $attachment->file_name,
                    'file_size_formatted' => $attachment->file_size_formatted,
                    'mime_type' => $attachment->mime_type,
                    'notes' => $attachment->notes,
                    'created_at' => $attachment->created_at?->format('d M Y, h:i A'),
                    'view_url' => route('admin.attachments.show', $attachment),
                    'download_url' => route('admin.attachments.download', $attachment),
                ])
                ->values()
                ->all()
            : [];

        return [
            'medical_history' => $canViewClinical ? $patient->medical_history : null,
            'known_allergies' => $canViewClinical ? $patient->known_allergies : null,
            'blood_group' => $canViewClinical ? $patient->blood_group : null,
            'effective_last_visit_date' => $patient->effective_last_visit_date,
            'effective_visits_count' => $patient->effective_visits_count,
            'manual_last_visit_date' => $patient->manual_last_visit_date?->toDateString(),
            'legacy_visits_count' => (int) ($patient->legacy_visits_count ?? 0),
            'today_queue_token' => $patient->todayQueueToken,
            'last_prescription' => $lastPrescription,
            'past_visits' => $pastVisits,
            'attachments' => $attachments,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function formatVisit(Visit $visit): array
    {
        $generals = is_array($visit->physical_generals) ? $visit->physical_generals : [];
        $thermalState = is_string($generals['thermal_state'] ?? null) ? $generals['thermal_state'] : null;

        return [
            'id' => $visit->id,
            'visit_date' => $visit->visit_date?->toDateString(),
            'follow_up_date' => $visit->follow_up_date?->toDateString(),
            'status' => $visit->status,
            'prescription_status' => $visit->prescription_status,
            'chief_complaint' => $visit->chief_complaint,
            'bp_symptoms_notes' => $visit->bp_symptoms_notes,
            'provisional_diagnosis' => $visit->provisional_diagnosis,
            'final_diagnosis' => $visit->final_diagnosis,
            'diagnosis_notes' => $visit->diagnosis_notes,
            'physical_generals_summary' => $this->formatPhysicalGeneralsSummary($generals, $thermalState),
            'doctor' => $visit->doctor ? [
                'id' => $visit->doctor->id,
                'name' => $visit->doctor->name,
                'name_bn' => $visit->doctor->name_bn,
                'credentials' => $visit->doctor->credentials,
            ] : null,
            'vital' => $this->formatVital($visit),
            'symptoms' => $visit->symptoms->map(fn ($symptom): array => [
                'id' => $symptom->id,
                'code' => $symptom->code,
                'name_en' => $symptom->name_en,
                'name_bn' => $symptom->name_bn,
                'category' => $symptom->category,
                'rubric_path' => $symptom->rubric_path ?? null,
                'note' => $symptom->pivot?->note,
            ])->values()->all(),
            'lab_investigations' => $visit->labInvestigations->map(fn ($lab): array => [
                'id' => $lab->id,
                'lab_investigation_id' => $lab->lab_investigation_id,
                'test_name' => $lab->test_name,
                'instructions' => $lab->instructions,
                'status' => $lab->status,
            ])->values()->all(),
            'advice_items' => $visit->adviceItems->map(fn ($advice): array => [
                'id' => $advice->id,
                'text_en' => $advice->text_en,
                'text_bn' => $advice->text_bn,
            ])->values()->all(),
            'food_restrictions' => $visit->foodRestrictions->map(fn ($food): array => [
                'id' => $food->id,
                'text_en' => $food->text_en,
                'text_bn' => $food->text_bn,
            ])->values()->all(),
            'prescription_items' => $visit->prescriptionItems
                ->map(fn (PrescriptionItem $item): array => $this->formatPrescriptionItem($item))
                ->values()
                ->all(),
            'show_url' => route('admin.visits.show', $visit->id),
            'pdf_url' => route('admin.visits.pdf', $visit->id),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function formatLastPrescription(Visit $visit): array
    {
        return [
            'visit_id' => $visit->id,
            'visit_date' => $visit->visit_date?->toDateString(),
            'doctor_name' => $visit->doctor?->name,
            'items' => $visit->prescriptionItems
                ->map(fn (PrescriptionItem $item): array => $this->formatPrescriptionItem($item))
                ->values()
                ->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function formatPrescriptionItem(PrescriptionItem $item): array
    {
        $directions = is_array($item->prescription_snapshot['directions'] ?? null)
            ? $item->prescription_snapshot['directions']
            : [];
        $durationMode = $item->duration_mode ?? ($directions['duration_mode'] ?? ($item->duration_days ? 'days' : null));
        $isPharma = ($item->item_type ?? ($item->pharmaceutical_id ? 'pharmaceutical' : 'remedy')) === 'pharmaceutical';
        $isSecretFormula = ! $isPharma && (bool) ($item->is_secret_formula ?? ($item->prescription_snapshot['is_secret_formula'] ?? false));
        $formulaLabel = $isSecretFormula
            ? ($item->formula_label ?? ($item->prescription_snapshot['formula_label'] ?? null))
            : null;

        return [
            'id' => $item->id,
            'item_type' => $item->item_type ?? ($item->pharmaceutical_id ? 'pharmaceutical' : 'remedy'),
            'medicine_id' => $item->medicine_id,
            'medicine_name' => $item->medicine?->name,
            'medicine_potency' => $item->medicine?->potency,
            'medicine_abbreviation' => $item->medicine?->abbreviation,
            'medicine' => $item->medicine ? [
                'id' => $item->medicine->id,
                'name' => $item->medicine->name,
                'potency' => $item->medicine->potency,
                'abbreviation' => $item->medicine->abbreviation,
                'kingdom' => $item->medicine->kingdom,
            ] : null,
            'pharmaceutical_id' => $item->pharmaceutical_id,
            'brand_name' => $item->brand_name ?: $item->pharmaceutical?->brand_name,
            'generic_name' => $item->generic_name ?: $item->pharmaceutical?->generic_name,
            'strength' => $item->strength ?: $item->pharmaceutical?->strength,
            'dosage_form' => $item->dosage_form ?: $item->pharmaceutical?->dosage_form,
            'pharmaceutical' => $item->pharmaceutical ? [
                'id' => $item->pharmaceutical->id,
                'brand_name' => $item->pharmaceutical->brand_name,
                'generic_name' => $item->pharmaceutical->generic_name,
                'strength' => $item->pharmaceutical->strength,
                'dosage_form' => $item->pharmaceutical->dosage_form,
            ] : null,
            'timing' => is_array($item->timing) ? $item->timing : [],
            'before_after' => $item->before_after,
            'dose_qty' => $item->dose_qty,
            'dose_unit' => $item->dose_unit,
            'dilution_note' => $item->dilution_note,
            'duration_days' => $durationMode === 'continue'
                ? null
                : ($directions['duration_days'] ?? $item->duration_days),
            'duration_mode' => $durationMode,
            'duration_label' => $item->duration_label ?? ($directions['duration_label'] ?? null),
            'is_secret_formula' => $isSecretFormula,
            'formula_label' => $formulaLabel,
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function formatVital(Visit $visit): ?array
    {
        $vital = $visit->vital;
        if ($vital === null) {
            return null;
        }

        $hasAnyMetric = $vital->bp_systolic !== null
            || $vital->bp_diastolic !== null
            || $vital->pulse_rate !== null
            || $vital->temperature_f !== null
            || $vital->respiratory_rate !== null
            || $vital->spo2 !== null
            || $vital->weight_kg !== null
            || $vital->height_cm !== null
            || $vital->bmi !== null
            || $vital->blood_sugar_rbs !== null
            || $vital->blood_sugar_fbs !== null
            || trim((string) $vital->notes) !== '';

        if (! $hasAnyMetric) {
            return null;
        }

        return [
            'bp' => ($vital->bp_systolic !== null && $vital->bp_diastolic !== null)
                ? "{$vital->bp_systolic}/{$vital->bp_diastolic}"
                : null,
            'bp_systolic' => $vital->bp_systolic,
            'bp_diastolic' => $vital->bp_diastolic,
            'pulse_rate' => $vital->pulse_rate,
            'temperature_f' => $vital->temperature_f,
            'respiratory_rate' => $vital->respiratory_rate,
            'spo2' => $vital->spo2,
            'weight_kg' => $vital->weight_kg,
            'height_cm' => $vital->height_cm,
            'bmi' => $vital->bmi,
            'blood_sugar_rbs' => $vital->blood_sugar_rbs,
            'blood_sugar_fbs' => $vital->blood_sugar_fbs,
            'notes' => $vital->notes,
        ];
    }

    /**
     * @param  array<string, mixed>  $generals
     * @return list<array{key: string, label: string, value: string}>
     */
    private function formatPhysicalGeneralsSummary(array $generals, ?string $thermalState): array
    {
        $summary = [];

        $thermalLabel = Visit::formatThermalStateLabel($thermalState);
        if ($thermalLabel !== '') {
            $summary[] = [
                'key' => 'thermal_state',
                'label' => 'Thermal',
                'value' => $thermalLabel,
            ];
        }

        $fieldLabels = [
            'thirst' => 'Thirst',
            'mind_disposition' => 'Mind / Mood',
            'sleep_dreams' => 'Sleep',
            'modalities_aggravation' => 'Aggravation (<)',
            'modalities_amelioration' => 'Amelioration (>)',
            'food_cravings' => 'Cravings',
            'food_aversions' => 'Aversions',
            'tongue' => 'Tongue',
            'sweat' => 'Sweat',
        ];

        foreach ($fieldLabels as $field => $label) {
            $formatted = Visit::formatPhysicalGeneralText($generals[$field] ?? null);
            if ($formatted !== '') {
                $summary[] = [
                    'key' => $field,
                    'label' => $label,
                    'value' => $formatted,
                ];
            }
        }

        return $summary;
    }
}
