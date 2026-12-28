<?php

namespace Modules\Lms\Support;

use RuntimeException;

/**
 * A business rule violation whose message is already translated for the user.
 */
class LmsException extends RuntimeException
{
    public static function make(string $key, array $replace = []): self
    {
        return new self(__('lms.errors.'.$key, $replace));
    }
}
