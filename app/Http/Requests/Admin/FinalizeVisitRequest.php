<?php

namespace App\Http\Requests\Admin;

use App\Models\User;
use App\Models\Visit;
use App\Services\Admin\VisitAuthorizationService;
use Illuminate\Validation\Rule;

class FinalizeVisitRequest extends StoreVisitRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $visit = $this->route('visit');

        if (! $user instanceof User) {
            return false;
        }

        if ($visit instanceof Visit) {
            return app(VisitAuthorizationService::class)->canFinalizeDraft($user, $visit);
        }

        return app(VisitAuthorizationService::class)->canFinalizeNewVisit($user);
    }

    public function rules(): array
    {
        $rules = parent::rules();
        $visit = $this->route('visit');
        $isSuperAdmin = $this->user()?->is_active === true && $this->user()?->hasRole('Super Admin') === true;

        if ($isSuperAdmin) {
            $hasExistingDoctor = $visit instanceof Visit && $visit->doctor_id !== null;
            $rules['doctor_id'] = [
                $hasExistingDoctor ? 'nullable' : 'required',
                'integer',
                Rule::exists('doctors', 'id')->where('is_active', true),
            ];
        } else {
            $rules['doctor_id'] = ['prohibited'];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'doctor_id.required' => 'Please select an active Treating Doctor before finalizing this prescription.',
            'doctor_id.exists' => 'The selected Treating Doctor is invalid or inactive.',
        ];
    }
}
