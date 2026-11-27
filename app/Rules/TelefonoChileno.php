<?php

namespace App\Rules;

use App\Support\Chile;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class TelefonoChileno implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (Chile::telefonoNacional((string) $value) === null) {
            $fail('El teléfono no es válido. Debe tener 9 dígitos, por ejemplo +56 9 1234 5678 (celular) o +56 2 2345 6789 (fijo, con código de área).');
        }
    }
}