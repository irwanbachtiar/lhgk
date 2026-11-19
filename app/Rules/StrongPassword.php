<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class StrongPassword implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || strlen($value) < 6) {
            $fail('Password minimal 6 karakter.');

            return;
        }

        if (! preg_match('/[A-Z]/', $value)) {
            $fail('Password harus mengandung minimal satu huruf besar.');
        }

        if (! preg_match('/[0-9]/', $value)) {
            $fail('Password harus mengandung minimal satu angka.');
        }

        if (! preg_match('/[^a-zA-Z0-9]/', $value)) {
            $fail('Password harus mengandung minimal satu simbol (contoh: ! @ # $ %).');
        }
    }
}
