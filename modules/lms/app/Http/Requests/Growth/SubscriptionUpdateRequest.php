<?php

namespace Modules\Lms\Http\Requests\Growth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SubscriptionUpdateRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'action' => [
                'nullable',
                'required_without:status',
                Rule::in([
                    'cancel',
                    'cancel_immediate',
                    'expire',
                    'activate',
                    'cancelled',
                    'expired',
                    'active',
                ]),
            ],
            'status' => [
                'nullable',
                'required_without:action',
                Rule::in(['cancelled', 'expired', 'active']),
            ],
            'immediate' => ['nullable', 'boolean'],
        ];
    }
}
