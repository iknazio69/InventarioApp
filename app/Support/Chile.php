<?php

namespace App\Support;

class Chile
{
    public static function limpiarRut(?string $rut): string
    {
        return strtoupper(preg_replace('/[^0-9kK]/', '', (string) $rut));
    }

    // Dígito verificador (módulo 11)
    public static function dvRut(string $cuerpo): string
    {
        $suma = 0;
        $factor = 2;

        for ($i = strlen($cuerpo) - 1; $i >= 0; $i--) {
            $suma += (int) $cuerpo[$i] * $factor;
            $factor = $factor === 7 ? 2 : $factor + 1;
        }

        $resto = 11 - ($suma % 11);

        return match ($resto) {
            11 => '0',
            10 => 'K',
            default => (string) $resto,
        };
    }

    public static function rutValido(?string $rut): bool
    {
        $limpio = self::limpiarRut($rut);

        // Cuerpo de 7 u 8 dígitos (sin cero inicial) + dígito verificador
        if (! preg_match('/^[1-9]\d{6,7}[0-9K]$/', $limpio)) {
            return false;
        }

        return self::dvRut(substr($limpio, 0, -1)) === substr($limpio, -1);
    }

    // 12345678K => 12.345.678-K
    public static function formatearRut(?string $rut): ?string
    {
        $limpio = self::limpiarRut($rut);

        if (strlen($limpio) < 2) {
            return null;
        }

        return number_format((int) substr($limpio, 0, -1), 0, '', '.') . '-' . substr($limpio, -1);
    }

    // Devuelve los 9 dígitos nacionales, o null si no es un teléfono chileno válido
    public static function telefonoNacional(?string $telefono): ?string
    {
        $digitos = preg_replace('/\D/', '', (string) $telefono);

        if (str_starts_with($digitos, '0056')) {
            $digitos = substr($digitos, 4);
        } elseif (str_starts_with($digitos, '56') && strlen($digitos) === 11) {
            $digitos = substr($digitos, 2);
        }

        return preg_match('/^[2-9]\d{8}$/', $digitos) ? $digitos : null;
    }

    public static function formatearTelefono(?string $telefono): ?string
    {
        $n = self::telefonoNacional($telefono);

        if (! $n) {
            return null;
        }

        return match (true) {
            in_array($n[0], ['9', '2']) => '+56 ' . $n[0] . ' ' . substr($n, 1, 4) . ' ' . substr($n, 5),
            default => '+56 ' . substr($n, 0, 2) . ' ' . substr($n, 2, 3) . ' ' . substr($n, 5),
        };
    }
}