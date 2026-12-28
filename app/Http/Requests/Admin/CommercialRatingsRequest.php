<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CommercialRatingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return in_array($this->user()?->role, ['superadmin', 'analyst'], true);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $allowed = config('assessment_scoring.analyst_ratings');

        return [
            'ratings' => ['present', 'array'],
            'ratings.*' => ['nullable', Rule::in($allowed)],
            'extras' => ['nullable', 'array', 'max:'.config('assessment_scoring.max_extra_metrics')],
            'extras.*.label' => ['required', 'string', 'max:120'],
            'extras.*.rating' => ['required', Rule::in($allowed)],
        ];
    }
}
