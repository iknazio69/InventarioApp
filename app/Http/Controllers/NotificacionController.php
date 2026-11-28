<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class NotificacionController extends Controller
{
    public function index(Request $request)
    {
        $usuario = $request->user();
        $filtro = $request->query('filtro') === 'no_leidas' ? 'no_leidas' : 'todas';

        $notificaciones = ($filtro === 'no_leidas' ? $usuario->unreadNotifications() : $usuario->notifications())
            ->paginate(15)
            ->withQueryString();

        return view('notificaciones.index', [
            'notificaciones' => $notificaciones,
            'filtro' => $filtro,
            'totalNoLeidas' => $usuario->unreadNotifications()->count(),
        ]);
    }

    // Marca el aviso como leído y lleva a la pantalla correspondiente
    public function abrir(Request $request, string $id)
    {
        $notificacion = $request->user()->notifications()->findOrFail($id);
        $notificacion->markAsRead();

        $destino = $notificacion->data['url'] ?? null;

        // Solo rutas internas del sistema
        if (! is_string($destino) || ! str_starts_with($destino, '/') || str_starts_with($destino, '//')) {
            return redirect()->route('notificaciones.index');
        }

        return redirect($destino);
    }

    public function leerTodas(Request $request)
    {
        $request->user()->unreadNotifications->markAsRead();

        return back();
    }

    // Lo usa la campana para refrescar el contador y la lista
    public function resumen(Request $request)
    {
        $usuario = $request->user();
        $respuesta = ['total' => $usuario->unreadNotifications()->count()];

        if ($request->boolean('lista')) {
            $respuesta['html'] = view('layouts._notificaciones-lista', [
                'notificaciones' => $usuario->notifications()->limit(8)->get(),
            ])->render();
        }

        return response()->json($respuesta);
    }
}