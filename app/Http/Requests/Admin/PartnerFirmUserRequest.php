<?php

namespace App\Http\Requests\Admin;

use App\Models\PartnerUser;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PartnerFirmUserRequest extends FormRequest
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
        $member = $this->route('partnerUser');

        return [
            'name' => ['required', 'string', 'max:100'],
            'email' => [
                'required', 'email', 'max:190',
                Rule::unique('partner_users', 'email')->ignore($member?->getKey()),
            ],
            'role' => ['required', Rule::in([PartnerUser::ROLE_FIRM_ADMIN, PartnerUser::ROLE_LAWYER])],
            'is_supervising_lawyer' => ['required', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return ['email.unique' => 'That email already belongs to a partner account.'];
    }
}
