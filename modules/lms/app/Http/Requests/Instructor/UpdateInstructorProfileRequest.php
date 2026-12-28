<?php

namespace Modules\Lms\Http\Requests\Instructor;

use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;
use Modules\Lms\Models\InstructorProfile;

class UpdateInstructorProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $profile = InstructorProfile::query()->where('user_id', $this->user()?->getKey())->first();
        $ignoreId = $profile?->getKey();
        $maxImageKb = (int) config('lms.media.max_image_mb', 20) * 1024;

        return [
            'display_name' => ['required', 'string', 'max:255'],
            'slug' => [
                'nullable',
                'string',
                'max:170',
                'alpha_dash',
                function (string $attribute, mixed $value, Closure $fail) use ($ignoreId): void {
                    if (blank($value)) {
                        return;
                    }

                    $taken = InstructorProfile::query()
                        ->where('slug', $value)
                        ->when($ignoreId, fn ($query) => $query->whereKeyNot($ignoreId))
                        ->exists();

                    if ($taken) {
                        $fail(__('lms_catalog.validation.slug_taken'));
                    }
                },
            ],
            'headline' => ['nullable', 'string', 'max:255'],
            'bio' => ['nullable', 'string', 'max:5000'],
            'expertise' => ['nullable', 'string', 'max:3000'],
            'social_links' => ['nullable', 'array'],
            'social_links.website' => ['nullable', 'url:http,https', 'max:2048'],
            'social_links.linkedin' => ['nullable', 'url:http,https', 'max:2048'],
            'social_links.youtube' => ['nullable', 'url:http,https', 'max:2048'],
            'social_links.twitter' => ['nullable', 'url:http,https', 'max:2048'],
            'social_links.facebook' => ['nullable', 'url:http,https', 'max:2048'],
            'payment' => ['nullable', 'array'],
            'payment.bank_name' => ['nullable', 'string', 'max:255'],
            'payment.account_name' => ['nullable', 'string', 'max:255'],
            'payment.account_number' => ['nullable', 'string', 'max:255'],
            'payment.notes' => ['nullable', 'string', 'max:1000'],
            'is_organization' => ['sometimes', 'boolean'],
            'organization_name' => ['nullable', 'string', 'max:255', 'required_if:is_organization,1,true'],
            'avatar' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:'.$maxImageKb],
            'cover' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:'.$maxImageKb],
            'avatar_media_id' => ['nullable', 'uuid', 'exists:media_items,id'],
            'cover_media_id' => ['nullable', 'uuid', 'exists:media_items,id'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $payment = (array) $this->input('payment', []);
            $filled = filled($payment['bank_name'] ?? null)
                || filled($payment['account_name'] ?? null)
                || filled($payment['account_number'] ?? null);

            if (! $filled) {
                return;
            }

            if (blank($payment['bank_name'] ?? null)) {
                $validator->errors()->add('payment.bank_name', __('lms_catalog.validation.bank_name_required'));
            }

            if (blank($payment['account_name'] ?? null)) {
                $validator->errors()->add('payment.account_name', __('lms_catalog.validation.account_name_required'));
            }

            if (blank($payment['account_number'] ?? null)) {
                $validator->errors()->add('payment.account_number', __('lms_catalog.validation.account_number_required'));
            }
        });
    }

    public function attributes(): array
    {
        return [
            'display_name' => __('lms_catalog.instructor.profile.fields.display_name'),
            'slug' => __('lms_catalog.instructor.profile.fields.slug'),
            'headline' => __('lms_catalog.instructor.profile.fields.headline'),
            'bio' => __('lms_catalog.instructor.profile.fields.bio'),
            'expertise' => __('lms_catalog.instructor.profile.fields.expertise'),
            'organization_name' => __('lms_catalog.instructor.profile.fields.organization_name'),
            'avatar' => __('lms_catalog.instructor.profile.fields.avatar'),
            'cover' => __('lms_catalog.instructor.profile.fields.cover'),
        ];
    }

    public function messages(): array
    {
        return [
            'organization_name.required_if' => __('lms_catalog.validation.organization_name_required'),
            'avatar.mimes' => __('lms_catalog.validation.upload_mimes'),
            'cover.mimes' => __('lms_catalog.validation.upload_mimes'),
            'display_name.required' => __('lms_catalog.validation.display_name_required'),
        ];
    }
}
