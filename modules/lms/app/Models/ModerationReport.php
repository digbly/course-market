<?php

namespace Modules\Lms\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class ModerationReport extends Model
{
    use HasUuids;

    public const STATUS_OPEN = 'open';

    public const STATUS_RESOLVED = 'resolved';

    public const STATUS_DISMISSED = 'dismissed';

    protected $table = 'lms_moderation_reports';

    protected $fillable = [
        'reporter_id', 'reportable_type', 'reportable_id', 'reason', 'status', 'resolved_by', 'note',
    ];

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(config('auth.providers.users.model'), 'reporter_id');
    }

    public function resolver(): BelongsTo
    {
        return $this->belongsTo(config('auth.providers.users.model'), 'resolved_by');
    }

    public function reportable(): MorphTo
    {
        return $this->morphTo();
    }
}
