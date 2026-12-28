<?php

namespace Modules\Lms\Http\Requests\Growth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AffiliateUpdateRequest extends FormRequest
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
                Rule::in(['approve', 'reject', 'suspend', 'resume']),
            ],
            'status' => [
                'nullable',
                'required_without:action',
                Rule::in(['approved', 'rejected', 'suspended']),
            ],
            'reason' => ['nullable', 'string', 'max:1000'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
