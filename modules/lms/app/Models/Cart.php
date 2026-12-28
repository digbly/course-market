<?php

namespace Modules\Lms\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Cart extends Model
{
    use HasUuids;

    protected $table = 'lms_carts';

    protected $fillable = ['user_id', 'session_key', 'coupon_code'];

    public function items(): HasMany
    {
        return $this->hasMany(CartItem::class, 'cart_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(config('auth.providers.users.model'), 'user_id');
    }

    public function isEmpty(): bool
    {
        return $this->items()->doesntExist();
    }

    public function itemsCount(): int
    {
        return $this->items()->count();
    }

    public function hasItem(string $type, string $id): bool
    {
        return $this->items()
            ->where('item_type', $type)
            ->where('item_id', $id)
            ->exists();
    }
}
