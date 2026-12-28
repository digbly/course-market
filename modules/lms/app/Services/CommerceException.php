<?php

namespace Modules\Lms\Services;

use RuntimeException;

/**
 * A commerce business rule violation whose message is already translated.
 */
class CommerceException extends RuntimeException
{
    /**
     * @param  array<string, string|int|float>  $replace
     */
    public static function make(string $key, array $replace = []): self
    {
        $message = __('lms_commerce.errors.'.$key, $replace);

        if ($message === 'lms_commerce.errors.'.$key) {
            $message = __('lms.errors.'.$key, $replace);
        }

        return new self($message);
    }
}
