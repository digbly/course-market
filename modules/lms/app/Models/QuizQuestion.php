<?php

namespace Modules\Lms\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class QuizQuestion extends Model
{
    use HasUuids;

    public const TYPE_SINGLE = 'single';

    public const TYPE_MULTIPLE = 'multiple';

    public const TYPE_TRUE_FALSE = 'true_false';

    public const TYPE_FILL_BLANK = 'fill_blank';

    public const TYPE_ESSAY = 'essay';

    public const TYPE_FILE_UPLOAD = 'file_upload';

    /** @var list<string> */
    public const TYPES = [
        self::TYPE_SINGLE,
        self::TYPE_MULTIPLE,
        self::TYPE_TRUE_FALSE,
        self::TYPE_FILL_BLANK,
        self::TYPE_ESSAY,
        self::TYPE_FILE_UPLOAD,
    ];

    /** @var list<string> */
    public const AUTO_GRADABLE_TYPES = [
        self::TYPE_SINGLE,
        self::TYPE_MULTIPLE,
        self::TYPE_TRUE_FALSE,
        self::TYPE_FILL_BLANK,
    ];

    protected $table = 'lms_quiz_questions';

    protected $fillable = [
        'quiz_id', 'type', 'content', 'attachment_media_id', 'points',
        'explanation', 'position', 'correct_answers',
    ];

    protected $casts = [
        'points' => 'integer',
        'position' => 'integer',
        'correct_answers' => 'array',
    ];

    public function quiz(): BelongsTo
    {
        return $this->belongsTo(Quiz::class, 'quiz_id');
    }

    public function options(): HasMany
    {
        return $this->hasMany(QuizOption::class, 'question_id')->orderBy('position')->orderBy('id');
    }

    public function attachment(): BelongsTo
    {
        return $this->belongsTo(MediaAsset::class, 'attachment_media_id');
    }

    public function isAutoGradable(): bool
    {
        return in_array($this->type, self::AUTO_GRADABLE_TYPES, true);
    }

    /**
     * @return list<string>
     */
    public static function types(): array
    {
        return self::TYPES;
    }
}
