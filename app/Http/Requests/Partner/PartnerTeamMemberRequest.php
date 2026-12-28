<?php

namespace App\Http\Requests\Partner;

use App\Models\PartnerUser;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PartnerTeamMemberRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user('partner');

        return $user instanceof PartnerUser && $user->isFirmAdmin();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $member = $this->route('member');
        $ignore = $member instanceof PartnerUser ? $member->getKey() : $this->route('member');

        return [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:190', Rule::unique('partner_users', 'email')->ignore($ignore)],
            'is_supervising_lawyer' => ['required', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return ['email.unique' => 'That email already belongs to a partner account.'];
    }
}
