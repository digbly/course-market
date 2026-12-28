<?php

namespace Modules\Lms\Models;

use Digbly\Core\Auth\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;
use Throwable;

class MediaAsset extends Model
{
    use HasUuids;

    public const TYPE_VIDEO = 'video';

    public const TYPE_AUDIO = 'audio';

    public const TYPE_PDF = 'pdf';

    public const TYPE_IMAGE = 'image';

    public const TYPE_SUBTITLE = 'subtitle';

    public const STATUS_UPLOADED = 'uploaded';

    public const STATUS_QUEUED = 'queued';

    public const STATUS_PROCESSING = 'processing';

    public const STATUS_READY = 'ready';

    public const STATUS_FAILED = 'failed';

    public const STATUS_DELETED = 'deleted';

    protected $table = 'lms_media';

    protected $fillable = [
        'owner_id', 'type', 'title', 'original_name', 'path', 'disk', 'url',
        'mime_type', 'size', 'duration_seconds', 'status', 'metadata',
    ];

    protected $casts = [
        'size' => 'integer',
        'duration_seconds' => 'integer',
        'metadata' => 'array',
    ];

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function scopeReady(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_READY);
    }

    public function isPlayable(): bool
    {
        return in_array($this->type, [self::TYPE_VIDEO, self::TYPE_AUDIO], true);
    }

    public function url(): string
    {
        if (filled($this->url)) {
            return (string) $this->url;
        }

        try {
            return Storage::disk($this->disk ?: 'local')->url((string) $this->path);
        } catch (Throwable) {
            return (string) $this->path;
        }
    }
}
