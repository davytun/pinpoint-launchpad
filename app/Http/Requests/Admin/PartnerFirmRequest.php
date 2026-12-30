<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PartnerFirmRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'superadmin';
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $creating = $this->isMethod('POST');

        return [
            'name' => ['required', 'string', 'max:150'],
            'contact_email' => ['required', 'email', 'max:190'],
            'is_related_party' => ['required', 'boolean'],
            'related_party_note' => ['nullable', 'required_if:is_related_party,true', 'string', 'max:500'],
            'admin_name' => [Rule::requiredIf($creating), 'nullable', 'string', 'max:100'],
            'admin_email' => [
                Rule::requiredIf($creating), 'nullable', 'email', 'max:190',
                Rule::unique('partner_users', 'email'),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'related_party_note.required_if' => 'Describe the relationship. The founder is told this when the Work Order is issued.',
            'admin_email.unique' => 'That email already belongs to a partner account.',
        ];
    }
}
