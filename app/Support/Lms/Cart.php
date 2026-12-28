<?php

namespace App\Support\Lms;

use Throwable;

/**
 * Reads the current visitor's cart item count without depending on the
 * commerce domain's concrete service shape.
 */
class Cart
{
    public static function count(): int
    {
        try {
            $cartClass = 'Modules\\Lms\\Models\\Cart';
            $itemClass = 'Modules\\Lms\\Models\\CartItem';

            if (class_exists($cartClass) && class_exists($itemClass)) {
                $cartId = null;
                $userId = auth('web')->id();

                if ($userId !== null && $userId !== '') {
                    $cartId = $cartClass::query()->where('user_id', (string) $userId)->value('id');
                }

                if ($cartId === null) {
                    $sessionKey = session('lms_cart_key');

                    if (is_string($sessionKey) && $sessionKey !== '') {
                        $cartId = $cartClass::query()->where('session_key', $sessionKey)->value('id');
                    }
                }

                if ($cartId !== null) {
                    return (int) $itemClass::query()->where('cart_id', $cartId)->count();
                }
            }
        } catch (Throwable) {
            // Tables may not exist yet during early installs.
        }

        try {
            $serviceClass = 'Modules\\Lms\\Services\\CartService';

            if (class_exists($serviceClass)) {
                $service = app()->bound($serviceClass) ? app($serviceClass) : app()->make($serviceClass);

                foreach (['count', 'itemCount', 'totalItems', 'itemsCount'] as $method) {
                    if (is_object($service) && method_exists($service, $method)) {
                        return (int) $service->{$method}();
                    }
                }
            }
        } catch (Throwable) {
            // Fall through to zero.
        }

        return 0;
    }
}
