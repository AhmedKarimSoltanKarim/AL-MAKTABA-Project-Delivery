<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Laravel 10's `email` rule lets CR/LF through (GHSA-5vg9-5847-vvmq) and 10.x
 * won't get a fix, so pair this with `email` on every address field.
 */
class SafeEmailAddress implements ValidationRule
{
    // Any control character, space or DEL.
    private const FORBIDDEN = '/[\x00-\x20\x7F]/';

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || preg_match(self::FORBIDDEN, $value) === 1) {
            $fail(__('validation.email'));
        }
    }
}
