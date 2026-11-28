<?php

namespace App\Listeners;

use App\Models\Bitacora;
use App\Services\Avisos;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Events\Dispatcher;

class RegistrarAccesos
{
    public function subscribe(Dispatcher $events): array
    {
        return [
            Login::class => 'alIniciarSesion',
            Logout::class => 'alCerrarSesion',
            Failed::class => 'alFallarInicio',
            Lockout::class => 'alBloquear',
        ];
    }

    public function alIniciarSesion(Login $evento): void
    {
        Bitacora::registrar('login', 'Inició sesión', $this->datos($evento->user));
    }

    public function alCerrarSesion(Logout $evento): void
    {
        if ($evento->user) {
            Bitacora::registrar('logout', 'Cerró sesión', $this->datos($evento->user));
        }
    }

    public function alFallarInicio(Failed $evento): void
    {
        $motivo = $evento->user ? 'contraseña incorrecta' : 'correo no registrado';

        Bitacora::registrar('login_fallido', "Intento de inicio de sesión fallido ({$motivo})", array_merge(
            $this->datos($evento->user),
            ['correo' => $evento->credentials['email'] ?? null]
        ));
    }

    public function alBloquear(Lockout $evento): void
    {
        $correo = $evento->request->input('email');
        $ip = $evento->request->ip();

        Bitacora::registrar('bloqueo', 'Acceso bloqueado temporalmente por demasiados intentos', [
            'correo' => $correo,
        ]);

        // Un aviso por correo e IP cada hora, aunque sigan intentando
        Avisos::enviar([
            'clave' => 'bloqueo:' . md5(strtolower((string) $correo) . '|' . $ip) . ':' . now()->format('YmdH'),
            'titulo' => 'Acceso bloqueado por intentos fallidos',
            'mensaje' => 'Se bloqueó temporalmente el correo ' . $correo . ' (IP ' . $ip . ') tras varios intentos fallidos.',
            'url' => route('auditoria.accesos', ['evento' => 'bloqueo'], false),
            'icono' => 'bi-shield-exclamation',
            'color' => '#DC2626',
        ], ['admin', 'auditor']);
    }

    private function datos($usuario): array
    {
        return [
            'user_id' => $usuario?->id,
            'usuario_nombre' => $usuario?->name,
            'usuario_rol' => $usuario?->getRoleNames()->first(),
            'correo' => $usuario?->email,
        ];
    }
}