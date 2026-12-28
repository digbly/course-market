<?php

namespace Modules\Lms\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CertificateTemplate extends Model
{
    use HasUuids;

    protected $table = 'lms_certificate_templates';

    protected $fillable = [
        'name', 'title', 'body', 'background_media_id', 'signature_name',
        'signature_media_id', 'is_default',
    ];

    protected $casts = [
        'is_default' => 'boolean',
    ];

    public function certificates(): HasMany
    {
        return $this->hasMany(Certificate::class, 'template_id');
    }

    public function backgroundMedia(): BelongsTo
    {
        return $this->belongsTo(MediaAsset::class, 'background_media_id');
    }

    public function signatureMedia(): BelongsTo
    {
        return $this->belongsTo(MediaAsset::class, 'signature_media_id');
    }
}
