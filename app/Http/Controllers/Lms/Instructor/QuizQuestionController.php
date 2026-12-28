<?php

namespace App\Http\Controllers\Lms\Instructor;

use App\Http\Controllers\Lms\Instructor\Concerns\OwnedCourseHelpers;
use Digbly\Core\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Modules\Lms\Models\Quiz;
use Modules\Lms\Models\QuizQuestion;
use Modules\Lms\Services\Learning\LearningLinks;

class QuizQuestionController extends Controller
{
    use OwnedCourseHelpers;

    public function store(Request $request, Quiz $quiz): RedirectResponse
    {
        $user = $request->user();
        $this->assertOwnsCourse($user, $quiz->course_id);

        [$questionData, $options] = $this->questionPayload($request);

        DB::transaction(function () use ($quiz, $questionData, $options): void {
            $questionData['position'] ??= ((int) QuizQuestion::query()->where('quiz_id', $quiz->getKey())->max('position')) + 1;

            $question = QuizQuestion::query()->create([
                'quiz_id' => (string) $quiz->getKey(),
                ...$questionData,
            ]);

            foreach ($options as $index => $option) {
                $question->options()->create([
                    'content' => $option['content'],
                    'is_correct' => (bool) $option['is_correct'],
                    'position' => $index,
                ]);
            }
        });

        return redirect()
            ->to(LearningLinks::route('instructor.quizzes.edit', ['quiz' => $quiz->getKey()]) ?? url('/instructor/quizzes'))
            ->with('success', __('lms_learning.messages.question_created'));
    }

    public function update(Request $request, QuizQuestion $question): RedirectResponse
    {
        $user = $request->user();
        $question->loadMissing('quiz');

        if ($question->quiz === null) {
            abort(404);
        }

        $this->assertOwnsCourse($user, $question->quiz->course_id);

        [$questionData, $options] = $this->questionPayload($request);

        if (! isset($questionData['position'])) {
            $questionData['position'] = $question->position;
        }

        DB::transaction(function () use ($question, $questionData, $options): void {
            $question->fill($questionData);
            $question->save();

            $question->options()->delete();

            foreach ($options as $index => $option) {
                $question->options()->create([
                    'content' => $option['content'],
                    'is_correct' => (bool) $option['is_correct'],
                    'position' => $index,
                ]);
            }
        });

        return redirect()
            ->to(LearningLinks::route('instructor.quizzes.edit', ['quiz' => $question->quiz_id]) ?? url('/instructor/quizzes'))
            ->with('success', __('lms_learning.messages.question_updated'));
    }

    public function destroy(Request $request, QuizQuestion $question): RedirectResponse
    {
        $user = $request->user();
        $question->loadMissing('quiz');

        if ($question->quiz === null) {
            abort(404);
        }

        $this->assertOwnsCourse($user, $question->quiz->course_id);

        $quizId = (string) $question->quiz_id;
        $question->delete();

        return redirect()
            ->to(LearningLinks::route('instructor.quizzes.edit', ['quiz' => $quizId]) ?? url('/instructor/quizzes'))
            ->with('success', __('lms_learning.messages.question_deleted'));
    }

    /**
     * @return array{0: array<string, mixed>, 1: list<array{content: string, is_correct: bool}>}
     */
    protected function questionPayload(Request $request): array
    {
        $data = $request->validate([
            'type' => ['required', 'string', Rule::in(QuizQuestion::TYPES)],
            'content' => ['required', 'string'],
            'points' => ['nullable', 'integer', 'min:1', 'max:1000'],
            'position' => ['nullable', 'integer', 'min:0'],
            'explanation' => ['nullable', 'string', 'max:5000'],
            'attachment_media_id' => ['nullable', 'uuid', 'exists:lms_media,id'],
            'options' => ['nullable', 'array'],
            'options.*.content' => ['nullable', 'string', 'max:2000'],
            'correct_option' => ['nullable', 'integer', 'min:0'],
            'correct_options' => ['nullable', 'array'],
            'correct_answers' => ['nullable'],
        ], [
            'content.required' => __('lms_learning.errors.question_content_required'),
        ]);

        $type = (string) $data['type'];
        $options = [];
        $correctAnswers = null;

        if (in_array($type, [QuizQuestion::TYPE_SINGLE, QuizQuestion::TYPE_MULTIPLE, QuizQuestion::TYPE_TRUE_FALSE], true)) {
            $rawOptions = is_array($request->input('options', [])) ? $request->input('options', []) : [];
            $normalized = [];

            foreach ($rawOptions as $index => $row) {
                if (! is_array($row)) {
                    continue;
                }

                $content = trim((string) ($row['content'] ?? ''));

                if ($content === '') {
                    continue;
                }

                $normalized[(int) $index] = [
                    'content' => $content,
                    'submitted_correct' => filter_var($row['is_correct'] ?? false, FILTER_VALIDATE_BOOLEAN),
                ];
            }

            if ($type === QuizQuestion::TYPE_TRUE_FALSE && $normalized === []) {
                $answer = $request->input('correct_answer', $request->input('correct_answers'));
                if (is_array($answer)) {
                    $answer = reset($answer);
                }
                $isTrue = filter_var($answer, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
                $isTrue ??= true;

                $normalized = [
                    0 => ['content' => 'True', 'submitted_correct' => $isTrue],
                    1 => ['content' => 'False', 'submitted_correct' => ! $isTrue],
                ];
            }

            if (count($normalized) < 2) {
                throw ValidationException::withMessages([
                    'options' => __('lms_learning.errors.options_required'),
                ]);
            }

            $keys = array_keys($normalized);
            $correctKeys = [];

            if ($type === QuizQuestion::TYPE_MULTIPLE) {
                $submitted = array_values(array_filter(array_map('intval', (array) $request->input('correct_options', [])), fn (int $value): bool => true));

                foreach ($submitted as $candidate) {
                    if (array_key_exists($candidate, $normalized)) {
                        $correctKeys[] = $candidate;
                    } elseif (isset($keys[$candidate])) {
                        $correctKeys[] = $keys[$candidate];
                    }
                }

                if ($correctKeys === []) {
                    foreach ($normalized as $key => $row) {
                        if ($row['submitted_correct']) {
                            $correctKeys[] = $key;
                        }
                    }
                }

                if ($correctKeys === []) {
                    throw ValidationException::withMessages([
                        'correct_options' => __('lms_learning.errors.correct_option_required'),
                    ]);
                }
            } else {
                $correctOption = $request->input('correct_option');

                if ($correctOption !== null && $correctOption !== '' && is_numeric($correctOption)) {
                    $candidate = (int) $correctOption;

                    if (array_key_exists($candidate, $normalized)) {
                        $correctKeys[] = $candidate;
                    } elseif (isset($keys[$candidate])) {
                        $correctKeys[] = $keys[$candidate];
                    }
                }

                if ($correctKeys === []) {
                    foreach ($normalized as $key => $row) {
                        if ($row['submitted_correct']) {
                            $correctKeys[] = $key;
                        }
                    }
                }

                if ($correctKeys === []) {
                    throw ValidationException::withMessages([
                        'correct_option' => __('lms_learning.errors.correct_option_required'),
                    ]);
                }

                $correctKeys = [$correctKeys[0]];
            }

            $position = 0;

            foreach ($normalized as $key => $row) {
                $options[] = [
                    'content' => $row['content'],
                    'is_correct' => in_array($key, $correctKeys, true),
                    'position' => $position++,
                ];
            }
        } elseif ($type === QuizQuestion::TYPE_FILL_BLANK) {
            $raw = $request->input('correct_answers');

            if (is_string($raw)) {
                $raw = preg_split('/[,\n]/', $raw) ?: [];
            }

            if (! is_array($raw)) {
                $raw = [];
            }

            $answers = [];

            foreach ($raw as $item) {
                if (! is_scalar($item)) {
                    continue;
                }

                $value = trim((string) $item);

                if ($value !== '') {
                    $answers[] = $value;
                }
            }

            $answers = array_values(array_unique($answers));

            if ($answers === []) {
                throw ValidationException::withMessages([
                    'correct_answers' => __('lms_learning.errors.correct_answers_required'),
                ]);
            }

            $correctAnswers = $answers;
        }

        $payload = [
            'type' => $type,
            'content' => trim((string) $data['content']),
            'attachment_media_id' => $data['attachment_media_id'] ?? null,
            'points' => (int) ($data['points'] ?? 1),
            'explanation' => isset($data['explanation']) && trim((string) $data['explanation']) !== ''
                ? (string) $data['explanation']
                : null,
            'correct_answers' => $correctAnswers,
        ];

        if (array_key_exists('position', $data) && $data['position'] !== null) {
            $payload['position'] = (int) $data['position'];
        } else {
            $payload['position'] = null;
        }

        return [$payload, array_map(fn (array $option): array => [
            'content' => $option['content'],
            'is_correct' => $option['is_correct'],
        ], $options)];
    }
}
