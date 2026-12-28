<?php

namespace Modules\Lms\Http\Requests\Instructor;

use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Modules\Lms\Models\InstructorProfile;

class StoreInstructorApplicationRequest extends FormRequest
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
        $existing = InstructorProfile::query()->where('user_id', $this->user()?->getKey())->first();
        $ignoreId = $existing?->getKey();
        $existingPayment = is_array($existing?->payment_details) ? $existing->payment_details : [];
        $hasExistingPayment = filled($existingPayment['bank_name'] ?? null)
            && filled($existingPayment['account_name'] ?? null)
            && filled($existingPayment['account_number'] ?? null);

        $paymentRules = $hasExistingPayment
            ? [
                'payment' => ['nullable', 'array'],
                'payment.bank_name' => ['nullable', 'string', 'max:255'],
                'payment.account_name' => ['nullable', 'string', 'max:255'],
                'payment.account_number' => ['nullable', 'string', 'max:255'],
                'payment.notes' => ['nullable', 'string', 'max:1000'],
            ]
            : [
                'payment' => ['required', 'array'],
                'payment.bank_name' => ['required', 'string', 'max:255'],
                'payment.account_name' => ['required', 'string', 'max:255'],
                'payment.account_number' => ['required', 'string', 'max:255'],
                'payment.notes' => ['nullable', 'string', 'max:1000'],
            ];

        return $paymentRules + [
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
            'is_organization' => ['sometimes', 'boolean'],
            'organization_name' => ['nullable', 'string', 'max:255', 'required_if:is_organization,1,true'],
            'accept_terms' => ['accepted'],
        ];
    }

    public function attributes(): array
    {
        return [
            'display_name' => __('lms_catalog.instructor.apply.fields.display_name'),
            'slug' => __('lms_catalog.instructor.apply.fields.slug'),
            'headline' => __('lms_catalog.instructor.apply.fields.headline'),
            'bio' => __('lms_catalog.instructor.apply.fields.bio'),
            'expertise' => __('lms_catalog.instructor.apply.fields.expertise'),
            'payment.bank_name' => __('lms_catalog.instructor.apply.fields.bank_name'),
            'payment.account_name' => __('lms_catalog.instructor.apply.fields.account_name'),
            'payment.account_number' => __('lms_catalog.instructor.apply.fields.account_number'),
            'payment.notes' => __('lms_catalog.instructor.apply.fields.payment_notes'),
            'organization_name' => __('lms_catalog.instructor.apply.fields.organization_name'),
            'accept_terms' => __('lms_catalog.instructor.apply.fields.accept_terms'),
        ];
    }

    public function messages(): array
    {
        return [
            'payment.bank_name.required' => __('lms_catalog.validation.bank_name_required'),
            'payment.account_name.required' => __('lms_catalog.validation.account_name_required'),
            'payment.account_number.required' => __('lms_catalog.validation.account_number_required'),
            'accept_terms.accepted' => __('lms_catalog.validation.terms_required'),
            'organization_name.required_if' => __('lms_catalog.validation.organization_name_required'),
            'display_name.required' => __('lms_catalog.validation.display_name_required'),
        ];
    }
}
