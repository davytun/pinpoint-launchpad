<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class ScoringWeightsRequest extends FormRequest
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
        $rules = ['weights' => ['required', 'array']];

        foreach (config('assessment_scoring.dimensions') as $dimension) {
            $rules["weights.$dimension"] = ['required', 'integer', 'min:0', 'max:100'];
        }

        return $rules;
    }

    public function after(): array
    {
        return [function ($validator) {
            $weights = $this->input('weights', []);

            if (! $validator->errors()->any() && array_sum($weights) !== 100) {
                $validator->errors()->add('weights', 'The seven weights must add up to 100. They add up to '.array_sum($weights).'.');
            }
        }];
    }
}
