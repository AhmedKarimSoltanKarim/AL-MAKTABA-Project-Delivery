<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

// Expects the normalised form BookRequest produces: digits only, with an optional trailing X on ISBN-10.
class Isbn implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $isbn = is_string($value) ? $value : '';

        $valid = match (true) {
            preg_match('/^\d{9}[\dX]$/', $isbn) === 1 => $this->checksum10($isbn),
            preg_match('/^97[89]\d{10}$/', $isbn) === 1 => $this->checksum13($isbn),
            default => false,
        };

        if (! $valid) {
            $fail(__('The ISBN is not valid.'));
        }
    }

    private function checksum10(string $isbn): bool
    {
        $sum = 0;
        foreach (str_split($isbn) as $i => $char) {
            $sum += ($char === 'X' ? 10 : (int) $char) * (10 - $i);
        }

        return $sum % 11 === 0;
    }

    private function checksum13(string $isbn): bool
    {
        $sum = 0;
        foreach (str_split($isbn) as $i => $digit) {
            $sum += (int) $digit * ($i % 2 === 0 ? 1 : 3);
        }

        return $sum % 10 === 0;
    }
}
