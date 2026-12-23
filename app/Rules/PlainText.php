<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

final class PlainText implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        // A content policy for profile text. Blade must still escape all output.
        if (is_string($value) && preg_match('~</?[a-z][a-z0-9:-]*(?:\s[^<>]*)?/?>~i', $value)) {
            $fail('اكتب النص من غير وسوم HTML.');
        }
    }
}
