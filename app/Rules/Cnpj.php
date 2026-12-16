<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Str;

class Cnpj implements ValidationRule
{
    private const array WEIGHTS = [6, 5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2];

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($this->isValid($value)) {
            return;
        }

        $fail('carriers.validation.cnpj')->translate();
    }

    private function isValid(mixed $value): bool
    {
        if (! is_string($value) || ! preg_match('/^\d{2}\.?\d{3}\.?\d{3}\/?\d{4}-?\d{2}$/', $value)) {
            return false;
        }

        $digits = Str::numbers($value);

        if (preg_match('/^(\d)\1{13}$/', $digits)) {
            return false;
        }

        return $digits[12] === $this->checkDigit(substr($digits, 0, 12))
            && $digits[13] === $this->checkDigit(substr($digits, 0, 13));
    }

    private function checkDigit(string $base): string
    {
        $weights = array_slice(self::WEIGHTS, -strlen($base));
        $sum = 0;

        foreach (str_split($base) as $index => $digit) {
            $sum += (int) $digit * $weights[$index];
        }

        $remainder = $sum % 11;

        return (string) ($remainder < 2 ? 0 : 11 - $remainder);
    }
}
