<?php

namespace App\Http\Requests\Admin;

use App\Models\Founder;
use App\Models\PartnerWorkOrder;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PartnerWorkOrderRequest extends FormRequest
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
        return [
            'partner_firm_id' => ['required', 'string', Rule::exists('partner_firms', 'id')->where('status', 'active')],
            'founder_id' => ['required', 'string', Rule::exists('founders', 'id')->whereNotNull('submission_completed_at')],
            'stage' => ['required', 'integer', 'between:1,3', function (string $attribute, mixed $value, Closure $fail) {
                // A lower stage would leave out legal matters the founder paid to have reviewed.
                $paid = PartnerWorkOrder::stageForTier(Founder::with('payment:id,tier')->find((string) $this->input('founder_id'))?->payment?->tier);

                if ((int) $value < $paid) {
                    $fail("This client paid for Stage {$paid}. Issue the Work Order at Stage {$paid} or higher.");
                }
            }],
            'scope' => ['required', 'string', 'min:30', 'max:2000'],
            'jurisdictions' => ['required', 'array', 'min:1', 'max:10'],
            'jurisdictions.*' => ['required', 'string', 'max:80'],
            'fee_amount' => ['required', 'integer', 'min:0', 'max:100000000'],
            'currency' => ['required', Rule::in(['USD', 'NGN', 'GBP', 'EUR'])],
            'target_turnaround_days' => ['required', 'integer', 'between:1,120'],
        ];
    }

    public function messages(): array
    {
        return [
            'founder_id.exists' => 'Confirm this company\'s submission is complete first (Assessment ratings page), then issue the Work Order.',
            'partner_firm_id.exists' => 'Choose an active partner firm.',
            'jurisdictions.required' => 'Add at least one jurisdiction.',
            'scope.min' => 'Describe the scope in a sentence or two (at least 30 characters). The firm decides whether to accept from this.',
        ];
    }
}
