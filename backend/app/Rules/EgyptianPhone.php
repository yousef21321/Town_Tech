<?php

namespace App\Rules;

use App\Support\Phone;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class EgyptianPhone implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) && ! is_numeric($value)) {
            $fail('رقم الموبايل لازم يكون رقم مصري صحيح (مثال: 01012345678).');
            return;
        }
        if (! Phone::isValidEgyptianMobile((string) $value)) {
            $fail('رقم الموبايل لازم يكون رقم مصري صحيح (مثال: 01012345678).');
        }
    }
}
