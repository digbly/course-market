<?php

namespace Modules\Lms\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CertificateTemplateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'title' => ['required', 'string', 'max:255'],
            'body' => ['required', 'string'],
            'background_media_id' => ['nullable', 'uuid', 'exists:media_items,id'],
            'signature_name' => ['nullable', 'string', 'max:255'],
            'signature_media_id' => ['nullable', 'uuid', 'exists:media_items,id'],
            'is_default' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => __('lms_learning.fields.name'),
            'title' => __('lms_learning.fields.title'),
            'body' => __('lms_learning.fields.body'),
            'background_media_id' => __('lms_learning.fields.background'),
            'signature_name' => __('lms_learning.fields.signature_name'),
            'signature_media_id' => __('lms_learning.fields.signature'),
            'is_default' => __('lms_learning.fields.is_default'),
        ];
    }
}
