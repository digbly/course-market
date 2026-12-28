<?php

namespace Modules\Lms\Http\Requests\Instructor;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Lms\Models\Lesson;

class LessonRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $translations = collect((array) $this->input('translations'))
            ->filter(fn ($row) => is_array($row) && blank($row['title'] ?? null) === false)
            ->values()
            ->all();

        $merge = ['translations' => $translations];

        if ($this->has('is_downloadable') && ! $this->has('downloadable')) {
            $merge['downloadable'] = $this->input('is_downloadable');
        }

        $this->merge($merge);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $type = (string) $this->input('type');
        $maxMb = match ($type) {
            Lesson::TYPE_VIDEO => (int) config('lms.media.max_video_mb', 2048),
            Lesson::TYPE_AUDIO => (int) config('lms.media.max_audio_mb', 512),
            Lesson::TYPE_PDF => (int) config('lms.media.max_document_mb', 100),
            default => (int) config('lms.media.max_image_mb', 20),
        };

        $mimes = match ($type) {
            Lesson::TYPE_VIDEO => 'mp4,mov,webm,mkv,avi,m4v',
            Lesson::TYPE_AUDIO => 'mp3,wav,m4a,ogg,aac,flac',
            Lesson::TYPE_PDF => 'pdf',
            default => null,
        };

        $fileRules = ['nullable', 'file', 'max:'.($maxMb * 1024)];

        if ($mimes !== null) {
            $fileRules[] = 'mimes:'.$mimes;
        } else {
            $fileRules[] = 'prohibited';
        }

        return [
            'translations' => ['required', 'array', 'min:1'],
            'translations.*.locale' => ['required', 'string', 'max:5', 'distinct'],
            'translations.*.title' => ['required', 'string', 'max:255'],
            'translations.*.description' => ['nullable', 'string', 'max:5000'],
            'translations.*.content' => ['nullable', 'string', 'max:65000'],
            'type' => ['required', 'string', Rule::in([
                Lesson::TYPE_VIDEO, Lesson::TYPE_TEXT, Lesson::TYPE_PDF, Lesson::TYPE_AUDIO,
                Lesson::TYPE_LIVE, Lesson::TYPE_QUIZ, Lesson::TYPE_ASSIGNMENT, Lesson::TYPE_EXTERNAL_LINK,
            ])],
            'chapter_id' => ['nullable', 'uuid', 'exists:lms_chapters,id'],
            'is_published' => ['sometimes', 'boolean'],
            'is_free_preview' => ['sometimes', 'boolean'],
            'is_required' => ['sometimes', 'boolean'],
            'unlock_type' => ['nullable', 'string', Rule::in([
                Lesson::UNLOCK_IMMEDIATE, Lesson::UNLOCK_DAYS_AFTER, Lesson::UNLOCK_DATE,
                Lesson::UNLOCK_AFTER_PREVIOUS, Lesson::UNLOCK_COMBINED,
            ])],
            'unlock_days' => ['nullable', 'integer', 'min:0', 'max:36500'],
            'unlock_at' => ['nullable', 'date'],
            'unlock_after_lesson_id' => ['nullable', 'uuid', 'exists:lms_lessons,id'],
            'duration_seconds' => ['nullable', 'integer', 'min:0', 'max:100000000'],
            'media_id' => ['nullable', 'uuid', 'exists:lms_media,id'],
            'media_file' => $fileRules,
            'thumbnail_media_id' => ['nullable', 'uuid'],
            'video_url' => ['nullable', 'url:http,https', 'max:2048'],
            'external_url' => ['nullable', 'url:http,https', 'max:2048'],
            'attachment_media_ids' => ['nullable', 'array'],
            'attachment_media_ids.*' => ['uuid', 'exists:lms_media,id'],
            'downloadable' => ['sometimes', 'boolean'],
            'quiz_id' => ['nullable', 'uuid', 'exists:lms_quizzes,id'],
            'assignment_id' => ['nullable', 'uuid', 'exists:lms_assignments,id'],
            'live_session_id' => ['nullable', 'uuid', 'exists:lms_live_sessions,id'],
            'settings' => ['nullable', 'array'],
        ];
    }

    public function attributes(): array
    {
        return [
            'translations.*.title' => __('lms_catalog.instructor.curriculum.lessons.form_title'),
            'translations.*.content' => __('lms_catalog.instructor.curriculum.lessons.form_content'),
            'type' => __('lms_catalog.instructor.curriculum.lessons.type'),
            'media_file' => __('lms_catalog.instructor.curriculum.lessons.media_file'),
            'video_url' => __('lms_catalog.instructor.curriculum.lessons.video_url'),
            'external_url' => __('lms_catalog.instructor.curriculum.lessons.external_url'),
        ];
    }

    public function messages(): array
    {
        return [
            'media_file.mimes' => __('lms_catalog.validation.upload_mimes'),
            'media_file.prohibited' => __('lms_catalog.instructor.curriculum.errors.upload_unsupported'),
            'media_file.max' => __('lms_catalog.instructor.curriculum.errors.upload_too_large'),
        ];
    }
}
