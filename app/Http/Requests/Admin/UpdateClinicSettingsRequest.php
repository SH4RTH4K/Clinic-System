<?php

namespace App\Http\Requests\Admin;

use App\Models\ClinicSetting;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateClinicSettingsRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $rules = [
            'clinic_name_en' => ['required', 'string', 'max:255'],
            'clinic_name_bn' => ['nullable', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:255'],
            'bkash_number' => ['nullable', 'string', 'max:50'],
            'address' => ['required', 'string'],
            'visiting_hours' => ['nullable', 'string'],
            'practice_type' => ['nullable', 'string', 'in:homeopathy,general_practice,integrative_dual'],
            'auto_deduct_inventory' => ['nullable', 'boolean'],
            'default_consultation_fee' => ['nullable', 'numeric', 'min:0'],
            'invoice_footer_note' => ['nullable', 'string', 'max:500'],
            'pre_printed_top_margin_mm' => ['nullable', 'integer', 'min:10', 'max:90'],
            'amendment_reason_min_length' => ['nullable', 'integer', 'min:0', 'max:500'],
            'amendment_reason_max_length' => ['nullable', 'integer', 'min:20', 'max:5000'],
            'print_font_sizes' => ['nullable', 'array'],
            'prescription_header_image' => ['nullable', 'string'],
            'footer_text' => ['nullable', 'string', 'max:255'],
            'about_text' => ['nullable', 'string', 'max:5000'],
            'about_text_bn' => ['nullable', 'string', 'max:5000'],
            'developer_name' => ['nullable', 'string', 'max:255'],
            'developer_link' => ['nullable', 'url', 'max:255'],
            'visiting_hours_schedule' => ['nullable', 'array'],
            'visiting_hours_schedule.mode' => ['nullable', 'string', 'in:no_hours,always_open,permanently_closed,temporarily_closed,selected_hours'],
            'visiting_hours_schedule.days' => ['nullable', 'array'],
            'logo' => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp,svg', 'max:2048'],
            'favicon' => ['nullable', 'file', 'mimes:ico,png,svg', 'max:1024'],
            'remove_logo' => ['nullable', 'boolean'],
            'remove_favicon' => ['nullable', 'boolean'],
        ];

        foreach (ClinicSetting::printFontSizeBounds() as $group => $fields) {
            $rules["print_font_sizes.{$group}"] = ['nullable', 'array'];
            foreach ($fields as $key => $spec) {
                $rules["print_font_sizes.{$group}.{$key}"] = [
                    'nullable',
                    'numeric',
                    "min:{$spec['min']}",
                    "max:{$spec['max']}",
                ];
            }
        }

        return $rules;
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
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
}
