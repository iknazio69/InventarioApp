<?php

namespace App\Http\Controllers;

use App\Models\Movimiento;
use App\Models\Producto;
use App\Models\Lote;
use App\Models\OrdenCompra;
use App\Services\Avisos;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MovimientoController extends Controller
{
    public function index(Request $request)
    {
        // Resumen de movimientos del mes actual.
        $resumen = Movimiento::whereBetween('created_at', [
            now()->startOfMonth(),
            now()->endOfMonth(),
        ])
            ->selectRaw("
                COUNT(*) as total_movimientos,
                COALESCE(SUM(CASE WHEN tipo = 'entrada' THEN cantidad ELSE 0 END), 0) as total_entradas,
                COALESCE(SUM(CASE WHEN tipo = 'salida' THEN cantidad ELSE 0 END), 0) as total_salidas,
                COUNT(CASE WHEN tipo = 'ajuste' THEN 1 END) as total_ajustes
            ")
            ->first();

        // Consulta del historial.
        $query = Movimiento::with([
            'producto.categoria',
            'lote',
            'user',
        ]);

        if ($request->filled('buscar')) {
            $query->whereHas('producto', function ($q) use ($request) {
                $q->where('nombre', 'like', '%' . $request->buscar . '%');
            });
        }

        if ($request->filled('tipo')) {
            $query->where('tipo', $request->tipo);
        }

        if ($request->filled('desde')) {
            $query->whereDate('created_at', '>=', $request->desde);
        }

        if ($request->filled('hasta')) {
            $query->whereDate('created_at', '<=', $request->hasta);
        }

        // Filtro por orden de compra (viene de «Ver movimientos» en Lotes y en el detalle de la orden).
        // El parámetro de la URL sigue llamándose "recepcion", pero lleva el id de una orden.
        if ($request->filled('recepcion')) {
            $query->where('orden_compra_id', $request->recepcion);
        }

        // Orden seleccionada, si existe.
        $recepcionFiltro = $request->filled('recepcion')
            ? OrdenCompra::find($request->recepcion)
            : null;

        // Historial paginado.
        $movimientos = $query
            ->latest()
            ->paginate(10)
            ->withQueryString();

        // Productos activos para el formulario.
        $productos = Producto::where('activo', true)
            ->orderBy('nombre')
            ->get();

        // Lotes con stock disponible.
        $lotes = Lote::with('producto')
            ->where('cantidad', '>', 0)
            ->orderBy('fecha_vencimiento')
            ->get();

        return view('movimientos.index', compact(
            'movimientos',
            'recepcionFiltro',
            'resumen',
            'productos',
            'lotes'
        ));
    }

    public function store(Request $request)
    {
        $request->validate([
            'producto_id' => 'required|exists:productos,id',
            'lote_id' => [$request->tipo === 'salida' ? 'required' : 'nullable', 'exists:lotes,id'],
            'tipo' => 'required|in:entrada,salida,ajuste',
            'cantidad' => 'required|integer|min:1',
            'motivo' => 'nullable|string|max:255',
        ], [
            'lote_id.required' => 'Selecciona el lote del que sale el producto.',
        ]);

        if ($request->lote_id) {
            $lote = Lote::find($request->lote_id);

            if ($lote->producto_id != $request->producto_id) {
                return back()->withInput()->withErrors(['lote_id' => 'El lote seleccionado no corresponde al producto elegido.']);
            }

            if ($lote->cantidad <= 0) {
                return back()->withInput()->withErrors(['lote_id' => 'Este lote está agotado. Registra la mercadería nueva como un lote nuevo en Lotes → Nuevo lote manual.']);
            }

            if ($request->tipo === 'salida' && $request->cantidad > $lote->cantidad) {
                return back()->withInput()->withErrors(['cantidad' => "Stock insuficiente. El lote solo tiene {$lote->cantidad} unidades disponibles."]);
            }

            if (
                $request->tipo === 'salida'
                && $lote->fecha_vencimiento
                && Carbon::parse($lote->fecha_vencimiento)->lt(Carbon::today())
                && blank($request->motivo)
            ) {
                return back()->withInput()->withErrors([
                    'motivo' => 'Este lote está vencido: indica el motivo de la salida (por ejemplo, baja por vencimiento).',
                ]);
            }
        }

        $producto = Producto::findOrFail($request->producto_id);
        $stockAntes = (int) $producto->lotes()->sum('cantidad');

        DB::transaction(function () use ($request) {
            Movimiento::create([
                'producto_id' => $request->producto_id,
                'lote_id' => $request->lote_id,
                'user_id' => auth()->id(),
                'tipo' => $request->tipo,
                'cantidad' => $request->cantidad,
                'motivo' => $request->motivo,
            ]);

            if ($request->lote_id) {
                $lote = Lote::find($request->lote_id);

                if ($request->tipo === 'entrada') {
                    $lote->increment('cantidad', $request->cantidad, [
                        'cantidad_inicial' => $lote->cantidad_inicial + $request->cantidad,
                    ]);
                } elseif ($request->tipo === 'salida') {
                    $lote->decrement('cantidad', $request->cantidad);
                } else {
                    $lote->update(['cantidad' => $request->cantidad]);
                }
            }
        });

        Avisos::stockBajo($producto, $stockAntes, (int) $producto->lotes()->sum('cantidad'));

        return redirect()->route('movimientos.index')->with('success', 'Movimiento registrado correctamente.');
    }
}