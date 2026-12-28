<?php

namespace Modules\Lms\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Reaction extends Model
{
    use HasUuids;

    public const TYPE_LIKE = 'like';

    protected $table = 'lms_reactions';

    protected $fillable = ['user_id', 'reactable_type', 'reactable_id', 'type'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(config('auth.providers.users.model'), 'user_id');
    }

    public function reactable(): MorphTo
    {
        return $this->morphTo();
    }
}
