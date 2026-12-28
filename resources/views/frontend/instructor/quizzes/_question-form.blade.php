@php
    $type = old('type', $question->type ?? 'single');
    $existingOptions = $question->exists
        ? $question->options->sortBy('position')->values()
        : collect();
    $oldOptions = old('options');

    if (is_array($oldOptions)) {
        $optionRows = collect($oldOptions)
            ->map(fn ($row) => [
                'content' => (string) ($row['content'] ?? ''),
                'is_correct' => false,
            ])
            ->values()
            ->all();
    } else {
        $optionRows = $existingOptions
            ->map(fn ($option) => [
                'content' => (string) $option->content,
                'is_correct' => (bool) $option->is_correct,
            ])
            ->values()
            ->all();

        if ($optionRows === [] && in_array($type, ['single', 'multiple', 'true_false'], true)) {
            $optionRows = $type === 'true_false'
                ? [['content' => 'True', 'is_correct' => true], ['content' => 'False', 'is_correct' => false]]
                : [['content' => '', 'is_correct' => false], ['content' => '', 'is_correct' => false]];
        }
    }

    $correctOption = old('correct_option');
    if ($correctOption === null) {
        $correctOption = 0;
        foreach ($optionRows as $index => $row) {
            if (! empty($row['is_correct'])) {
                $correctOption = $index;
                break;
            }
        }
    }
    $correctOption = (int) $correctOption;

    $correctOptions = old('correct_options');
    if (! is_array($correctOptions)) {
        $correctOptions = [];
        foreach ($optionRows as $index => $row) {
            if (! empty($row['is_correct'])) {
                $correctOptions[] = (int) $index;
            }
        }
    } else {
        $correctOptions = array_map('intval', $correctOptions);
    }

    $correctAnswers = old(
        'correct_answers',
        is_array($question->correct_answers) ? implode(', ', $question->correct_answers) : ''
    );

    $types = \Modules\Lms\Models\QuizQuestion::TYPES;
    $inputClass = 'w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20';
@endphp

<form method="POST" action="{{ $formAction }}" class="space-y-4" x-data="{
    type: @js($type),
    options: @js($optionRows),
    correctOption: @js($correctOption),
    correctOptions: @js($correctOptions),
    addOption() { this.options.push({ content: '', is_correct: false }); },
    removeOption(index) {
        this.options.splice(index, 1);
        if (this.correctOption >= this.options.length) { this.correctOption = 0; }
        this.correctOptions = this.correctOptions.filter(i => i !== index).map(i => i > index ? i - 1 : i);
    }
}">
    @csrf
    @if ($formMethod !== 'POST')
        @method($formMethod)
    @endif

    <div class="grid gap-4 sm:grid-cols-4">
        <div>
            <label class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-600">{{ __('lms_learning.fields.type') }}</label>
            <select name="type" x-model="type" class="{{ $inputClass }}">
                @foreach ($types as $optionType)
                    <option value="{{ $optionType }}" @selected($type === $optionType)>{{ __('lms_learning.instructor.quizzes.type_'.$optionType) }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-600">{{ __('lms_learning.fields.points') }}</label>
            <input type="number" name="points" min="1" max="1000" value="{{ old('points', $question->points ?? 1) }}" class="{{ $inputClass }}">
        </div>
        <div>
            <label class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-600">{{ __('lms.fields.position') }}</label>
            <input type="number" name="position" min="0" value="{{ old('position', $question->position ?? '') }}" class="{{ $inputClass }}">
        </div>
        <div>
            <label class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-600">{{ __('lms_learning.instructor.quizzes.attachment') }}</label>
            <input type="text" name="attachment_media_id" value="{{ old('attachment_media_id', $question->attachment_media_id) }}" class="{{ $inputClass }}" placeholder="{{ __('lms_learning.fields.attachment_media_id') }}">
        </div>
    </div>

    <div>
        <label class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-600">{{ __('lms_learning.instructor.quizzes.question_content') }}</label>
        <textarea name="content" rows="2" required class="{{ $inputClass }}">{{ old('content', $question->content) }}</textarea>
    </div>

    <div x-show="['single', 'multiple', 'true_false'].includes(type)" class="space-y-3 rounded-xl border border-slate-200 bg-slate-50/70 p-4">
        <p class="text-xs font-semibold uppercase tracking-wider text-slate-600">{{ __('lms_learning.fields.options') }}</p>

        <template x-for="(option, index) in options" :key="index">
            <div class="flex flex-wrap items-center gap-3">
                <template x-if="type === 'single' || type === 'true_false'">
                    <input type="radio" name="correct_option" x-model.number="correctOption" :value="index" :checked="correctOption === index" class="h-4 w-4 text-indigo-600">
                </template>
                <template x-if="type === 'multiple'">
                    <input type="checkbox" name="correct_options[]" x-model="correctOptions" :value="index" class="h-4 w-4 rounded border-slate-300 text-indigo-600">
                </template>
                <input type="text" :name="'options[' + index + '][content]'" x-model="option.content" class="{{ $inputClass }} flex-1" placeholder="{{ __('lms_learning.instructor.quizzes.option_content') }}">
                <button type="button" x-on:click="removeOption(index)" x-show="options.length > 2" class="rounded-lg px-2.5 py-1.5 text-xs font-medium text-rose-600 hover:bg-rose-50">
                    {{ __('lms_learning.instructor.quizzes.remove_option') }}
                </button>
            </div>
        </template>

        <button type="button" x-on:click="addOption()" x-show="options.length < 20" class="rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100">
            {{ __('lms_learning.instructor.quizzes.add_option') }}
        </button>
    </div>

    <div x-show="type === 'fill_blank'" class="rounded-xl border border-slate-200 bg-slate-50/70 p-4">
        <label class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-600">{{ __('lms_learning.instructor.quizzes.correct_answers') }}</label>
        <input type="text" name="correct_answers" value="{{ $correctAnswers }}" class="{{ $inputClass }}">
        <p class="mt-1.5 text-xs text-slate-500">{{ __('lms_learning.instructor.quizzes.correct_answers_hint') }}</p>
    </div>

    <div x-show="['essay', 'file_upload'].includes(type)" class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
        {{ __('lms_learning.instructor.quizzes.manual_hint') }}
    </div>

    <div>
        <label class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-600">{{ __('lms_learning.instructor.quizzes.explanation') }}</label>
        <textarea name="explanation" rows="2" class="{{ $inputClass }}">{{ old('explanation', $question->explanation) }}</textarea>
    </div>

    <div class="flex justify-end">
        <button type="submit" class="inline-flex items-center rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-indigo-500">{{ $submitLabel }}</button>
    </div>
</form>
