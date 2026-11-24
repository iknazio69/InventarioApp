<?php

namespace App\Http\Controllers;

use App\Models\Bitacora;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Role;

class BitacoraController extends Controller
{
    // ---------- Accesos ----------

    public function accesos(Request $request)
    {
        $registros = $this->consultaAccesos($request)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $conteos = $this->aplicarRango(
            Bitacora::whereIn('evento', Bitacora::EVENTOS_ACCESO),
            $request
        )
            ->selectRaw('evento, COUNT(*) as cantidad')
            ->groupBy('evento')
            ->pluck('cantidad', 'evento');

        // Intentos fallidos agrupados por correo, sin almacenar IP
        $intentos = $this->aplicarRango(
            Bitacora::whereIn('evento', ['login_fallido', 'bloqueo']),
            $request
        )
            ->selectRaw("
                correo,
                SUM(CASE WHEN evento = 'login_fallido' THEN 1 ELSE 0 END) as intentos,
                SUM(CASE WHEN evento = 'bloqueo' THEN 1 ELSE 0 END) as bloqueos,
                MAX(created_at) as ultimo_intento
            ")
            ->groupBy('correo')
            ->orderByDesc('ultimo_intento')
            ->limit(8)
            ->get();

        $ultimosAccesos = $this->aplicarRango(
            Bitacora::where('evento', 'login')->whereNotNull('user_id'),
            $request
        )
            ->selectRaw('user_id, COUNT(*) as veces, MAX(created_at) as ultimo')
            ->groupBy('user_id')
            ->orderByDesc('ultimo')
            ->with('usuario.roles')
            ->limit(8)
            ->get();

        return view('auditoria.accesos', compact(
            'registros',
            'conteos',
            'intentos',
            'ultimosAccesos'
        ));
    }

    public function exportarAccesos(Request $request)
    {
        return $this->descargarCsv(
            'accesos',
            ['Fecha', 'Hora', 'Evento', 'Usuario', 'Correo', 'Rol', 'Dispositivo', 'Detalle'],
            $this->consultaAccesos($request),
            fn ($r) => [
                $r->created_at->format('d-m-Y'),
                $r->created_at->format('H:i:s'),
                Bitacora::EVENTOS[$r->evento]['texto'] ?? $r->evento,
                $r->usuario_nombre ?? '',
                $r->correo ?? '',
                $r->usuario_rol ?? '',
                $r->dispositivo,
                $r->descripcion,
            ]
        );
    }

    // ---------- Actividad (crear / modificar / eliminar) ----------

    public function actividad(Request $request)
    {
        $registros = $this->consultaActividad($request)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $base = fn () => $this->aplicarRango(
            Bitacora::whereIn('evento', Bitacora::EVENTOS_CAMBIO),
            $request
        );

        $conteos = $base()
            ->selectRaw('evento, COUNT(*) as cantidad')
            ->groupBy('evento')
            ->pluck('cantidad', 'evento');

        $usuariosActivos = $base()
            ->whereNotNull('user_id')
            ->distinct()
            ->count('user_id');

        $modulos = collect(Bitacora::MODULOS)
            ->map(fn ($m) => $m[0])
            ->unique()
            ->values();

        $usuarios = User::orderBy('name')->get(['id', 'name']);
        $roles = Role::orderBy('name')->pluck('name');

        return view('auditoria.actividad', compact(
            'registros',
            'conteos',
            'usuariosActivos',
            'modulos',
            'usuarios',
            'roles'
        ));
    }

    public function exportarActividad(Request $request)
    {
        return $this->descargarCsv(
            'actividad',
            ['Fecha', 'Hora', 'Usuario', 'Rol', 'Acción', 'Módulo', 'Descripción', 'Antes', 'Después'],
            $this->consultaActividad($request),
            fn ($r) => [
                $r->created_at->format('d-m-Y'),
                $r->created_at->format('H:i:s'),
                $r->usuario_nombre ?? 'Sistema',
                $r->usuario_rol ?? '',
                Bitacora::EVENTOS[$r->evento]['texto'] ?? $r->evento,
                $r->modulo ?? '',
                $r->descripcion,
                $r->antes ? json_encode($r->antes, JSON_UNESCAPED_UNICODE) : '',
                $r->despues ? json_encode($r->despues, JSON_UNESCAPED_UNICODE) : '',
            ]
        );
    }

    // ---------- Métodos de apoyo ----------

    private function consultaAccesos(Request $request)
    {
        $query = Bitacora::whereIn('evento', Bitacora::EVENTOS_ACCESO);

        if (
            $request->filled('evento') &&
            in_array($request->evento, Bitacora::EVENTOS_ACCESO)
        ) {
            $query->where('evento', $request->evento);
        }

        if ($request->filled('buscar')) {
            $b = $request->buscar;

            $query->where(function ($q) use ($b) {
                $q->where('usuario_nombre', 'like', "%{$b}%")
                    ->orWhere('correo', 'like', "%{$b}%");
            });
        }

        return $this->aplicarRango($query, $request);
    }

    private function consultaActividad(Request $request)
    {
        $query = Bitacora::whereIn('evento', Bitacora::EVENTOS_CAMBIO);

        if (
            $request->filled('evento') &&
            in_array($request->evento, Bitacora::EVENTOS_CAMBIO)
        ) {
            $query->where('evento', $request->evento);
        }

        if ($request->filled('modulo')) {
            $query->where('modulo', $request->modulo);
        }

        if ($request->filled('user_id')) {
            $query->where('user_id', $request->user_id);
        }

        if ($request->filled('rol')) {
            $query->where('usuario_rol', $request->rol);
        }

        if ($request->filled('buscar')) {
            $query->where(
                'descripcion',
                'like',
                '%' . $request->buscar . '%'
            );
        }

        return $this->aplicarRango($query, $request);
    }

    private function aplicarRango($query, Request $request)
    {
        if ($request->filled('desde')) {
            $query->whereDate('created_at', '>=', $request->desde);
        }

        if ($request->filled('hasta')) {
            $query->whereDate('created_at', '<=', $request->hasta);
        }

        return $query;
    }

    private function descargarCsv(
        string $nombre,
        array $encabezados,
        $query,
        callable $fila
    ) {
        $archivo = 'auditoria_' . $nombre . '_' . Carbon::today()->format('Y-m-d') . '.csv';

        return response()->streamDownload(function () use (
            $encabezados,
            $query,
            $fila
        ) {
            $salida = fopen('php://output', 'w');

            fwrite($salida, "\xEF\xBB\xBF");

            fputcsv($salida, $encabezados, ';');

            $query->orderBy('id')->chunk(500, function ($registros) use (
                $salida,
                $fila
            ) {
                foreach ($registros as $registro) {
                    fputcsv($salida, $fila($registro), ';');
                }
            });

            fclose($salida);
        }, $archivo, [
            'Content-Type' => 'text/csv; charset=UTF-8'
        ]);
    }
}