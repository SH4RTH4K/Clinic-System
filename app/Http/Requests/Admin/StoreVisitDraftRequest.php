<?php

namespace App\Http\Requests\Admin;

use App\Models\ClinicSetting;
use App\Models\Visit;
use App\Models\VisitDraft;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreVisitDraftRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $payload = $this->input('payload');

        if (! is_array($payload) || ! array_key_exists('doctor_id', $payload)) {
            return;
        }

        $isSuperAdmin = $this->user()?->is_active === true && $this->user()?->hasRole('Super Admin') === true;
        if (! $isSuperAdmin) {
            unset($payload['doctor_id']);
            $this->merge(['payload' => $payload]);
        }
    }

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $user = $this->user();
        $ownerToken = $this->input('owner_token');

        return $user !== null
            && $user->can('clinical_records.view')
            && $user->can('visits.create')
            && is_string($ownerToken)
            && hash_equals(VisitDraft::ownerTokenFor($user), $ownerToken);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $settings = ClinicSetting::first();
        $timingKeys = $settings
            ? collect($settings->getPrescriptionConfig()['timing_options'] ?? [])->pluck('key')->filter()->all()
            : [];

        if ($timingKeys === []) {
            $timingKeys = ['morning', 'noon', 'afternoon', 'night', 'bedtime'];
        }

        return [
            'owner_token' => ['required', 'string', 'size:64'],
            'payload' => ['required', 'array:patient_id,token_id,doctor_id,visit_date,age_at_visit,age_months,age_days,patient_dob,chief_complaint,bp_symptoms_notes,diagnosis_notes,provisional_diagnosis,final_diagnosis,physical_generals,vitals,follow_up_date,status,redirect_to,sync_diagnosis_to_medical_history,symptoms,lab_investigations,prescription_items,advice_items,food_restrictions'],
            'payload.patient_id' => ['nullable', 'integer', 'exists:patients,id'],
            'payload.token_id' => ['nullable', 'integer', 'exists:patient_queue_tokens,id'],
            'payload.doctor_id' => ['nullable', 'integer', Rule::exists('doctors', 'id')->where('is_active', true)],
            'payload.visit_date' => ['nullable', 'date'],
            'payload.age_at_visit' => ['nullable', 'integer', 'min:0', 'max:150'],
            'payload.age_months' => ['nullable', 'integer', 'min:0', 'max:11'],
            'payload.age_days' => ['nullable', 'integer', 'min:0', 'max:31'],
            'payload.patient_dob' => ['nullable', 'date'],
            'payload.chief_complaint' => ['nullable', 'string', 'max:5000'],
            'payload.bp_symptoms_notes' => ['nullable', 'string', 'max:5000'],
            'payload.diagnosis_notes' => ['nullable', 'string', 'max:5000'],
            'payload.provisional_diagnosis' => ['nullable', 'string', 'max:255'],
            'payload.final_diagnosis' => ['nullable', 'string', 'max:255'],
            'payload.physical_generals' => ['sometimes', 'nullable', 'array:thermal_state,thirst,food_cravings,food_aversions,tongue,sweat,sleep_dreams,modalities_aggravation,modalities_amelioration,mind_disposition'],
            'payload.physical_generals.thermal_state' => ['nullable', 'string', Rule::in(Visit::allowedThermalStates())],
            'payload.physical_generals.thirst' => ['nullable', Visit::stringOrTagArrayRule('thirst')],
            'payload.physical_generals.food_cravings' => ['nullable', 'array'],
            'payload.physical_generals.food_cravings.*' => ['string', 'max:120'],
            'payload.physical_generals.food_aversions' => ['nullable', 'array'],
            'payload.physical_generals.food_aversions.*' => ['string', 'max:120'],
            'payload.physical_generals.tongue' => ['nullable', Visit::stringOrTagArrayRule('tongue')],
            'payload.physical_generals.sweat' => ['nullable', Visit::stringOrTagArrayRule('perspiration')],
            'payload.physical_generals.sleep_dreams' => ['nullable', Visit::stringOrTagArrayRule('sleep and dreams')],
            'payload.physical_generals.modalities_aggravation' => ['nullable', Visit::stringOrTagArrayRule('aggravation modalities')],
            'payload.physical_generals.modalities_amelioration' => ['nullable', Visit::stringOrTagArrayRule('amelioration modalities')],
            'payload.physical_generals.mind_disposition' => ['nullable', Visit::stringOrTagArrayRule('mind and disposition')],
            'payload.vitals' => ['sometimes', 'nullable', 'array:bp_systolic,bp_diastolic,pulse_rate,temperature_f,respiratory_rate,spo2,weight_kg,height_cm,bmi,blood_sugar_rbs,blood_sugar_fbs,notes'],
            'payload.vitals.bp_systolic' => ['nullable', 'integer', 'min:30', 'max:300'],
            'payload.vitals.bp_diastolic' => ['nullable', 'integer', 'min:20', 'max:200'],
            'payload.vitals.pulse_rate' => ['nullable', 'integer', 'min:20', 'max:300'],
            'payload.vitals.temperature_f' => ['nullable', 'numeric', 'min:80', 'max:115'],
            'payload.vitals.respiratory_rate' => ['nullable', 'integer', 'min:5', 'max:100'],
            'payload.vitals.spo2' => ['nullable', 'integer', 'min:40', 'max:100'],
            'payload.vitals.weight_kg' => ['nullable', 'numeric', 'min:0.5', 'max:500'],
            'payload.vitals.height_cm' => ['nullable', 'numeric', 'min:20', 'max:300'],
            'payload.vitals.bmi' => ['nullable', 'numeric', 'min:5', 'max:120'],
            'payload.vitals.blood_sugar_rbs' => ['nullable', 'numeric', 'min:0.5', 'max:60'],
            'payload.vitals.blood_sugar_fbs' => ['nullable', 'numeric', 'min:0.5', 'max:60'],
            'payload.vitals.notes' => ['nullable', 'string', 'max:1000'],
            'payload.follow_up_date' => ['nullable', 'date'],
            'payload.status' => ['nullable', Rule::in(['draft', 'finalized'])],
            'payload.redirect_to' => ['nullable', 'string', Rule::in(['index', 'show'])],
            'payload.sync_diagnosis_to_medical_history' => ['nullable', 'boolean'],
            'payload.symptoms' => ['sometimes', 'array'],
            'payload.symptoms.*' => ['integer', 'exists:symptoms,id'],
            'payload.lab_investigations' => ['sometimes', 'array'],
            'payload.lab_investigations.*' => ['array:lab_investigation_id,test_name,instructions,status'],
            'payload.lab_investigations.*.lab_investigation_id' => ['nullable', 'integer', 'exists:lab_investigations,id'],
            'payload.lab_investigations.*.test_name' => ['nullable', 'string', 'max:255'],
            'payload.lab_investigations.*.instructions' => ['nullable', 'string', 'max:500'],
            'payload.lab_investigations.*.status' => ['nullable', 'string', Rule::in(['ordered', 'completed', 'cancelled'])],
            'payload.prescription_items' => ['sometimes', 'array'],
            'payload.prescription_items.*' => ['array:item_type,medicine_id,medicine_name,pharmaceutical_id,brand_name,generic_name,strength,dosage_form,timing,before_after,dose_qty,dose_unit,dilution_note,duration_days,duration_mode,duration_label,is_secret_formula,formula_label'],
            'payload.prescription_items.*.item_type' => ['nullable', 'string', Rule::in(['remedy', 'pharmaceutical'])],
            'payload.prescription_items.*.medicine_id' => ['nullable', 'integer', 'exists:medicines,id'],
            'payload.prescription_items.*.medicine_name' => ['nullable', 'string', 'max:255'],
            'payload.prescription_items.*.pharmaceutical_id' => ['nullable', 'integer', 'exists:pharmaceuticals,id'],
            'payload.prescription_items.*.brand_name' => ['nullable', 'string', 'max:255'],
            'payload.prescription_items.*.generic_name' => ['nullable', 'string', 'max:255'],
            'payload.prescription_items.*.strength' => ['nullable', 'string', 'max:100'],
            'payload.prescription_items.*.dosage_form' => ['nullable', 'string', 'max:50'],
            'payload.prescription_items.*.timing' => ['sometimes', 'array'],
            'payload.prescription_items.*.timing.*' => ['string', Rule::in($timingKeys)],
            'payload.prescription_items.*.before_after' => ['nullable', 'string', 'max:50'],
            'payload.prescription_items.*.dose_qty' => ['nullable', 'numeric', 'min:0.1', 'max:100'],
            'payload.prescription_items.*.dose_unit' => ['nullable', 'string', 'max:50'],
            'payload.prescription_items.*.dilution_note' => ['nullable', 'string', 'max:255'],
            'payload.prescription_items.*.duration_days' => ['nullable', 'integer', 'min:1', 'max:365'],
            'payload.prescription_items.*.duration_mode' => ['nullable', 'string', 'in:days,continue'],
            'payload.prescription_items.*.duration_label' => ['nullable', 'string', 'max:100'],
            'payload.prescription_items.*.is_secret_formula' => ['nullable', 'boolean'],
            'payload.prescription_items.*.formula_label' => ['nullable', 'string', 'max:120'],
            'payload.advice_items' => ['sometimes', 'array'],
            'payload.advice_items.*' => ['integer', 'exists:advice_items,id'],
            'payload.food_restrictions' => ['sometimes', 'array'],
            'payload.food_restrictions.*' => ['integer', 'exists:food_restrictions,id'],
        ];
    }
}
