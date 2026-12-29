<?php

namespace App\Http\Requests\Admin;

use App\Models\ClinicSetting;
use App\Services\PrescriptionDisclosureService;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdatePrescriptionOptionsRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $user = $this->user();

        return $user?->hasRole('Super Admin') === true
            || ($user?->hasAnyPermission([
                'prescription_options.create',
                'prescription_options.update',
                'prescription_options.delete',
            ]) ?? false);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, ValidationRule|string>>
     */
    public function rules(): array
    {
        $submittedUnits = $this->input('dose_units');
        $doseUnitsSource = is_array($submittedUnits)
            ? $submittedUnits
            : (ClinicSetting::first()?->getPrescriptionConfig()['dose_units'] ?? ClinicSetting::defaultPrescriptionConfig()['dose_units']);

        $allowedDoseUnitKeys = collect($doseUnitsSource)
            ->pluck('key')
            ->filter(fn (mixed $key): bool => is_string($key) && trim($key) !== '')
            ->values()
            ->all();

        $defaultDoseUnitRules = ['nullable', 'string', 'max:50'];
        if ($allowedDoseUnitKeys !== []) {
            $defaultDoseUnitRules[] = Rule::in($allowedDoseUnitKeys);
        }

        return [
            'timing_options' => ['nullable', 'array'],
            'timing_options.*.key' => ['required', 'string', 'max:50', 'distinct:strict'],
            'timing_options.*.label_en' => ['required', 'string', 'max:100'],
            'timing_options.*.label_bn' => ['nullable', 'string', 'max:100'],
            'dose_units' => ['nullable', 'array'],
            'dose_units.*.key' => ['required', 'string', 'max:50', 'distinct:strict'],
            'dose_units.*.label_en' => ['required', 'string', 'max:100'],
            'dose_units.*.label_bn' => ['nullable', 'string', 'max:100'],
            'meal_relations' => ['nullable', 'array'],
            'meal_relations.*.key' => ['required', 'string', 'max:50', 'distinct:strict'],
            'meal_relations.*.label_en' => ['required', 'string', 'max:100'],
            'meal_relations.*.label_bn' => ['nullable', 'string', 'max:100'],
            'dilution_instructions' => ['nullable', 'array'],
            'dilution_instructions.*' => ['required', 'string', 'max:255', 'distinct:strict'],
            'dilution_instruction_aliases' => ['nullable', 'array'],
            'dilution_instruction_aliases.*' => ['required', 'string', 'max:255'],
            'duration_presets' => ['nullable', 'array'],
            'duration_presets.*' => ['required', 'integer', 'min:1', 'max:365', 'distinct:strict'],
            'default_duration_days' => ['nullable', 'integer', 'min:1', 'max:365'],
            'default_duration_mode' => ['nullable', 'string', Rule::in(['days', 'continue'])],
            'allow_continue_duration' => ['nullable', 'boolean'],
            'continue_label_en' => ['nullable', 'string', 'max:60'],
            'continue_label_bn' => ['nullable', 'string', 'max:60'],
            'default_dose_qty' => ['nullable', 'numeric', 'min:0.1', 'max:100'],
            'default_dose_unit' => $defaultDoseUnitRules,
            'homeo_print_mode' => ['nullable', 'string', Rule::in(PrescriptionDisclosureService::validModes())],
            'secret_display_style' => ['nullable', 'string', Rule::in(PrescriptionDisclosureService::validDisplayStyles())],
            'secret_formula_label_en' => ['nullable', 'string', 'max:80'],
            'secret_formula_label_bn' => ['nullable', 'string', 'max:80'],
            'hide_secret_formula_potency' => ['nullable', 'boolean'],
            'amendment_reason_min_length' => ['nullable', 'integer', 'min:0', 'max:500'],
            'amendment_reason_max_length' => ['nullable', 'integer', 'min:20', 'max:5000'],
            'print_font_sizes' => ['nullable', 'array'],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            $allowContinue = $this->has('allow_continue_duration')
                ? $this->boolean('allow_continue_duration')
                : true;
            $defaultMode = $this->input('default_duration_mode', 'days');

            if ($defaultMode === 'continue' && ! $allowContinue) {
                $validator->errors()->add(
                    'default_duration_mode',
                    'Enable the Continue / Ongoing duration option before setting it as the clinic baseline default.'
                );
            }

            $min = $this->input('amendment_reason_min_length');
            $max = $this->input('amendment_reason_max_length');
            if (is_numeric($min) && is_numeric($max) && (int) $max < (int) $min) {
                $validator->errors()->add(
                    'amendment_reason_max_length',
                    'Maximum amendment reason length must be greater than or equal to the minimum length.'
                );
            }
        }];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'default_dose_unit.in' => 'The default dose unit must match one of the configured dose unit keys.',
        ];
    }
}
