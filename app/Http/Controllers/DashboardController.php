<?php

namespace App\Http\Controllers;

use App\Models\Producto;
use App\Models\Lote;
use App\Models\Movimiento;
use Carbon\Carbon;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        if ($request->user()->hasRole('auditor') && ! $request->user()->hasRole('admin')) {
            return redirect()->route('auditoria.index');
        }

        if ($request->user()->hasRole('asistente')) {
            return redirect()->route('insumos.index');
        }

        $productos = Producto::withSum('lotes', 'cantidad')->where('activo', true)->get();

        $productosBajoStock = $productos->filter(function ($producto) {
            $stock = $producto->lotes_sum_cantidad ?? 0;
            return $stock < $producto->stock_minimo;
        });

        $lotesVencidos = Lote::with('producto')
            ->where('cantidad', '>', 0)
            ->where('fecha_vencimiento', '<', Carbon::today())
            ->orderBy('fecha_vencimiento')
            ->get();

        $lotesPorVencer = Lote::with('producto')
            ->where('cantidad', '>', 0)
            ->whereBetween('fecha_vencimiento', [Carbon::today(), Carbon::today()->addDays(30)])
            ->orderBy('fecha_vencimiento')
            ->get();

        // Datos para el gráfico de línea: movimientos de los últimos 7 días
        $etiquetasDias = [];
        $movimientosPorDia = [];
        for ($i = 6; $i >= 0; $i--) {
            $fecha = Carbon::today()->subDays($i);
            $etiquetasDias[] = $fecha->format('d-m');
            $movimientosPorDia[] = Movimiento::whereDate('created_at', $fecha)->count();
        }

        // Datos para el gráfico de dona: distribución por tipo (últimos 30 días)
        $tiposMovimiento = Movimiento::where('created_at', '>=', Carbon::today()->subDays(30))
            ->selectRaw('tipo, count(*) as total')
            ->groupBy('tipo')
            ->pluck('total', 'tipo');

        return view('dashboard', compact(
            'productosBajoStock',
            'lotesVencidos',
            'lotesPorVencer',
            'etiquetasDias',
            'movimientosPorDia',
            'tiposMovimiento'
        ));
    }
}