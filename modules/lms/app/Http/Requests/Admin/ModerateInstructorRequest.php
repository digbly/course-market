<?php

namespace Modules\Lms\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Lms\Actions\Catalog\ModerateInstructor;

class ModerateInstructorRequest extends FormRequest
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
            'action' => ['required', 'string', Rule::in(ModerateInstructor::ACTIONS)],
            'reason' => ['nullable', 'string', 'max:2000'],
            'note' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function attributes(): array
    {
        return [
            'action' => __('lms_catalog.admin.instructors.moderation.action'),
            'reason' => __('lms_catalog.admin.instructors.moderation.reason'),
            'note' => __('lms_catalog.admin.instructors.moderation.note'),
        ];
    }
}
