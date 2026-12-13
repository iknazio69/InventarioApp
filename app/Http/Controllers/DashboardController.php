<?php

namespace App\Http\Controllers;

use App\Models\Lote;
use App\Models\Movimiento;
use App\Models\OrdenCompra;
use App\Models\Producto;
use App\Models\Solicitud;
use Carbon\Carbon;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $usuario = $request->user();

        // Cada rol aterriza en su propia pantalla
        if ($usuario->hasRole('asistente')) {
            return redirect()->route('insumos.index');
        }



        $hoy = Carbon::today();
        $limite = $hoy->copy()->addDays(30);
        $hora = now()->hour;
        $saludo = $hora < 12 ? 'Buenos días' : ($hora < 20 ? 'Buenas tardes' : 'Buenas noches');

        // ---- Productos y stock ----
        $productos = Producto::with('categoria')->withSum('lotes', 'cantidad')->where('activo', true)->get();
        $stockDe = fn ($p) => (int) ($p->lotes_sum_cantidad ?? 0);

        $bajoMinimo = $productos
            ->filter(fn ($p) => $stockDe($p) < $p->stock_minimo)
            ->sortBy(fn ($p) => $p->stock_minimo > 0 ? $stockDe($p) / $p->stock_minimo : 1)
            ->values();

        $sinStock = $productos->filter(fn ($p) => $stockDe($p) === 0)->count();
        $unidadesTotales = $productos->sum($stockDe);
        $lotesConStock = Lote::where('cantidad', '>', 0)->count();

        // ---- Lotes ----
        $lotesVencidos = Lote::with('producto')
            ->where('cantidad', '>', 0)
            ->where('fecha_vencimiento', '<', $hoy)
            ->orderBy('fecha_vencimiento')
            ->get();

        $lotesPorVencer = Lote::with('producto')
            ->where('cantidad', '>', 0)
            ->whereBetween('fecha_vencimiento', [$hoy, $limite])
            ->orderBy('fecha_vencimiento')
            ->get();

        $distribucion = [
            [
                'label' => 'Vigentes',
                'color' => '#16A34A',
                'total' => Lote::where('cantidad', '>', 0)
                    ->where(fn ($q) => $q->whereNull('fecha_vencimiento')->orWhere('fecha_vencimiento', '>', $limite))
                    ->count(),
            ],
            ['label' => 'Por vencer', 'color' => '#F59E0B', 'total' => $lotesPorVencer->count()],
            ['label' => 'Vencidos', 'color' => '#DC2626', 'total' => $lotesVencidos->count()],
            ['label' => 'Agotados', 'color' => '#94A3B8', 'total' => Lote::where('cantidad', '<=', 0)->count()],
        ];
        $totalLotes = array_sum(array_column($distribucion, 'total'));

        // ---- Movimientos: unidades que entran y salen por día (últimos 30 días) ----
        $desde = $hoy->copy()->subDays(29);

        $filas = Movimiento::where('created_at', '>=', $desde)
            ->whereIn('tipo', ['entrada', 'salida'])
            ->selectRaw('DATE(created_at) as dia, tipo, SUM(cantidad) as unidades')
            ->groupByRaw('DATE(created_at), tipo')
            ->get()
            ->mapWithKeys(fn ($r) => [$r->dia . '|' . $r->tipo => (int) $r->unidades]);

        $etiquetas = [];
        $entradas = [];
        $salidas = [];

        for ($i = 0; $i < 30; $i++) {
            $f = $desde->copy()->addDays($i);
            $clave = $f->format('Y-m-d');

            $etiquetas[] = $f->format('d-m');
            $entradas[] = $filas->get($clave . '|entrada', 0);
            $salidas[] = $filas->get($clave . '|salida', 0);
        }

        $movHoy = Movimiento::whereDate('created_at', $hoy)->count();
        $movAyer = Movimiento::whereDate('created_at', $hoy->copy()->subDay())->count();

        // ---- Productos con más salidas (30 días) ----
        $topSalidas = Movimiento::where('tipo', 'salida')
            ->where('created_at', '>=', $desde)
            ->selectRaw('producto_id, SUM(cantidad) as unidades')
            ->groupBy('producto_id')
            ->orderByDesc('unidades')
            ->limit(5)
            ->with('producto')
            ->get();

        // ---- Stock por categoría ----
        $porCategoria = $productos
            ->groupBy(fn ($p) => $p->categoria->nombre ?? 'Sin categoría')
            ->map(fn ($grupo) => $grupo->sum($stockDe))
            ->sortDesc();

        $categoriasTop = $porCategoria->take(6);
        $otras = $porCategoria->slice(6)->sum();

        if ($otras > 0) {
            $categoriasTop->put('Otras', $otras);
        }

        $catEtiquetas = $categoriasTop->keys()->all();
        $catValores = $categoriasTop->values()->all();

        // ---- Actividad reciente ----
        $recientes = Movimiento::with(['producto', 'user'])->latest()->limit(6)->get();

        // ---- Pendientes según el rol ----
        $pendientes = [];

        if ($usuario->hasRole('admin')) {
            $pendientes[] = [
                'titulo' => 'Órdenes por revisar',
                'valor' => OrdenCompra::where('estado', 'en_revision')->count(),
                'icono' => 'bi-hourglass-split',
                'color' => '#2563EB',
                'url' => route('ordenes-compra.index', ['estado' => 'en_revision']),
            ];
        }

        if ($usuario->hasAnyRole(['admin', 'bodega'])) {
            $pendientes[] = [
                'titulo' => 'Solicitudes de insumos',
                'valor' => Solicitud::where('estado', 'pendiente')->count(),
                'icono' => 'bi-bag',
                'color' => '#7C3AED',
                'url' => route('solicitudes.index', ['estado' => 'pendiente']),
            ];
            $pendientes[] = [
                'titulo' => 'Órdenes por recibir',
                'valor' => OrdenCompra::where('estado', 'enviada')->where('tipo', 'normal')->count(),
                'icono' => 'bi-truck',
                'color' => '#0F766E',
                'url' => route('ordenes-compra.index', ['estado' => 'enviada']),
            ];
        }

        if ($usuario->hasAnyRole(['admin', 'comprador'])) {
            $propias = fn ($q) => $usuario->hasRole('admin') ? $q : $q->where('user_id', $usuario->id);

            $pendientes[] = [
                'titulo' => 'Órdenes rechazadas',
                'valor' => $propias(OrdenCompra::where('estado', 'rechazada'))->count(),
                'icono' => 'bi-x-circle',
                'color' => '#DC2626',
                'url' => route('ordenes-compra.index', ['estado' => 'rechazada']),
            ];
            $pendientes[] = [
                'titulo' => 'Órdenes en borrador',
                'valor' => $propias(OrdenCompra::where('estado', 'borrador'))->count(),
                'icono' => 'bi-file-earmark',
                'color' => '#475569',
                'url' => route('ordenes-compra.index', ['estado' => 'borrador']),
            ];
        }

        $alertas = $bajoMinimo->count() + $lotesVencidos->count() + $lotesPorVencer->count();

        return view('dashboard', compact(
            'hoy', 'saludo', 'productos', 'bajoMinimo', 'sinStock', 'unidadesTotales', 'lotesConStock',
            'lotesVencidos', 'lotesPorVencer', 'distribucion', 'totalLotes',
            'etiquetas', 'entradas', 'salidas', 'movHoy', 'movAyer',
            'topSalidas', 'porCategoria', 'catEtiquetas', 'catValores',
            'recientes', 'pendientes', 'alertas'
        ));
    }
}