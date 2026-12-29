<?php

namespace App\Http\Requests\Admin;

use App\Models\ClinicSetting;
use App\Models\User;
use App\Models\Visit;
use App\Services\Admin\VisitAuthorizationService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateVisitRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Visit $visit */
        $visit = $this->route('visit');
        $user = $this->user();

        return $user instanceof User
            && $visit instanceof Visit
            && app(VisitAuthorizationService::class)->canEdit($user, $visit);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var Visit $visit */
        $visit = $this->route('visit');
        $settings = ClinicSetting::first();
        $prescriptionConfig = $settings ? $settings->getPrescriptionConfig() : ClinicSetting::defaultPrescriptionConfig();
        $timingKeys = collect($prescriptionConfig['timing_options'] ?? [])->pluck('key')->filter()->all();
        if (empty($timingKeys)) {
            $timingKeys = ['morning', 'noon', 'afternoon', 'night', 'bedtime'];
        }

        $amendmentMinLength = max(0, min(500, (int) ($prescriptionConfig['amendment_reason_min_length'] ?? 10)));
        $amendmentMaxLength = max(max(20, $amendmentMinLength), min(5000, (int) ($prescriptionConfig['amendment_reason_max_length'] ?? 2000)));
        $amendmentReasonRule = ['prohibited'];
        if ($visit->status === 'finalized') {
            $amendmentReasonRule = $amendmentMinLength > 0
                ? ['required', 'string', "min:{$amendmentMinLength}", "max:{$amendmentMaxLength}"]
                : ['nullable', 'string', "max:{$amendmentMaxLength}"];
        }

        $isSuperAdmin = $this->user()?->is_active === true && $this->user()?->hasRole('Super Admin') === true;
        $doctorIdRule = ['prohibited'];
        if ($isSuperAdmin) {
            $doctorIdRule = $visit->status === 'finalized'
                ? ['nullable', 'integer', Rule::in([$visit->doctor_id])]
                : ['nullable', 'integer', Rule::exists('doctors', 'id')->where('is_active', true)];
        }

        return [
            'patient_id' => $visit->status === 'finalized'
                ? ['required', 'integer', Rule::in([$visit->patient_id])]
                : 'required|exists:patients,id',
            'doctor_id' => $doctorIdRule,
            'visit_date' => 'required|date|before_or_equal:today',
            'age_at_visit' => 'nullable|integer|min:0|max:150',
            'age_months' => 'nullable|integer|min:0|max:11',
            'age_days' => 'nullable|integer|min:0|max:31',
            'patient_dob' => 'nullable|date|before_or_equal:today',
            'chief_complaint' => 'required|string|max:5000',
            'bp_symptoms_notes' => 'nullable|string|max:5000',
            'diagnosis_notes' => 'nullable|string|max:5000',
            'provisional_diagnosis' => 'nullable|string|max:255',
            'final_diagnosis' => 'nullable|string|max:255',
            'physical_generals' => 'nullable|array',
            'physical_generals.thermal_state' => ['nullable', 'string', Rule::in(Visit::allowedThermalStates())],
            'physical_generals.thirst' => ['nullable', Visit::stringOrTagArrayRule('thirst')],
            'physical_generals.food_cravings' => 'nullable|array',
            'physical_generals.food_cravings.*' => 'string|max:120',
            'physical_generals.food_aversions' => 'nullable|array',
            'physical_generals.food_aversions.*' => 'string|max:120',
            'physical_generals.sleep_dreams' => ['nullable', Visit::stringOrTagArrayRule('sleep and dreams')],
            'physical_generals.sweat' => ['nullable', Visit::stringOrTagArrayRule('perspiration')],
            'physical_generals.tongue' => ['nullable', Visit::stringOrTagArrayRule('tongue')],
            'physical_generals.modalities_aggravation' => ['nullable', Visit::stringOrTagArrayRule('aggravation modalities')],
            'physical_generals.modalities_amelioration' => ['nullable', Visit::stringOrTagArrayRule('amelioration modalities')],
            'physical_generals.mind_disposition' => ['nullable', Visit::stringOrTagArrayRule('mind and disposition')],
            'vitals' => 'nullable|array',
            'vitals.bp_systolic' => 'nullable|integer|min:30|max:300',
            'vitals.bp_diastolic' => 'nullable|integer|min:20|max:200',
            'vitals.pulse_rate' => 'nullable|integer|min:20|max:300',
            'vitals.temperature_f' => 'nullable|numeric|min:80|max:115',
            'vitals.respiratory_rate' => 'nullable|integer|min:5|max:100',
            'vitals.spo2' => 'nullable|integer|min:40|max:100',
            'vitals.weight_kg' => 'nullable|numeric|min:0.5|max:500',
            'vitals.height_cm' => 'nullable|numeric|min:20|max:300',
            'vitals.bmi' => 'nullable|numeric|min:5|max:120',
            'vitals.blood_sugar_rbs' => 'nullable|numeric|min:0.5|max:60',
            'vitals.blood_sugar_fbs' => 'nullable|numeric|min:0.5|max:60',
            'vitals.notes' => 'nullable|string|max:1000',
            'follow_up_date' => 'nullable|date|after_or_equal:visit_date',
            'status' => ['required', Rule::in([$visit->status])],
            'amendment_reason' => $amendmentReasonRule,
            'symptoms' => 'nullable|array',
            'symptoms.*' => 'integer|exists:symptoms,id',
            'advice_items' => 'nullable|array',
            'advice_items.*' => 'integer|exists:advice_items,id',
            'food_restrictions' => 'nullable|array',
            'food_restrictions.*' => 'integer|exists:food_restrictions,id',
            'lab_investigations' => 'nullable|array',
            'lab_investigations.*.lab_investigation_id' => 'nullable|integer|exists:lab_investigations,id',
            'lab_investigations.*.test_name' => 'required|string|max:255',
            'lab_investigations.*.instructions' => 'nullable|string|max:500',
            'lab_investigations.*.status' => ['nullable', 'string', Rule::in(['ordered', 'completed', 'cancelled'])],
            'prescription_items' => 'nullable|array',
            'prescription_items.*.item_type' => ['nullable', 'string', Rule::in(['remedy', 'pharmaceutical'])],
            'prescription_items.*.medicine_id' => 'nullable|integer|exists:medicines,id',
            'prescription_items.*.pharmaceutical_id' => 'nullable|integer|exists:pharmaceuticals,id',
            'prescription_items.*.brand_name' => 'nullable|string|max:255',
            'prescription_items.*.generic_name' => 'nullable|string|max:255',
            'prescription_items.*.strength' => 'nullable|string|max:100',
            'prescription_items.*.dosage_form' => 'nullable|string|max:50',
            'prescription_items.*.timing' => 'required|array|min:1',
            'prescription_items.*.timing.*' => ['required', 'string', Rule::in($timingKeys)],
            'prescription_items.*.before_after' => 'required|string|max:50',
            'prescription_items.*.dose_qty' => 'required|numeric|min:0.1|max:100',
            'prescription_items.*.dose_unit' => 'required|string|max:50',
            'prescription_items.*.dilution_note' => 'nullable|string|max:255',
            'prescription_items.*.duration_days' => 'nullable|integer|min:1|max:365',
            'prescription_items.*.duration_mode' => 'nullable|string|in:days,continue',
            'prescription_items.*.duration_label' => 'nullable|string|max:100',
            'prescription_items.*.is_secret_formula' => 'nullable|boolean',
            'prescription_items.*.formula_label' => 'nullable|string|max:120',
        ];
    }
}
