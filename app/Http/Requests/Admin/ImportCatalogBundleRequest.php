<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class ImportCatalogBundleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('Super Admin') ?? false;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'bundle_file' => ['required', 'file', 'max:25600'],
            'duplicate_strategy' => ['required', 'string', 'in:skip,update'],
            'include_catalogs' => ['nullable', 'boolean'],
            'include_guidelines' => ['nullable', 'boolean'],
            'include_inventory' => ['nullable', 'boolean'],
            'preserve_approved_maps' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'bundle_file.required' => 'Please select a RemediQ Catalog Bundle (.json) file to import.',
            'bundle_file.file' => 'The uploaded bundle must be a valid file.',
            'bundle_file.max' => 'The catalog bundle file must not exceed 25 MB.',
            'duplicate_strategy.required' => 'Please select how duplicate records on Live should be handled.',
            'duplicate_strategy.in' => 'Duplicate handling must be either Skip Existing or Update Existing.',
        ];
    }
}
