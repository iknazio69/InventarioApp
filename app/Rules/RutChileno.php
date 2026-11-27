<?php

namespace App\Rules;

use App\Support\Chile;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class RutChileno implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! Chile::rutValido((string) $value)) {
            $fail('El RUT no es válido. Debe tener 7 u 8 dígitos más el dígito verificador, por ejemplo 12.345.678-5.');
        }
    }
}