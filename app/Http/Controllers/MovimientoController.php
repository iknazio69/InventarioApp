<?php

namespace App\Http\Controllers;

use App\Models\Movimiento;
use App\Models\Producto;
use App\Models\Lote;
use App\Models\Recepcion;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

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

        if ($request->filled('recepcion')) {
            $query->whereHas('lote', function ($q) use ($request) {
                $q->where('recepcion_id', $request->recepcion);
            });
        }

        // Recepción seleccionada, si existe.
        $recepcionFiltro = $request->filled('recepcion')
            ? Recepcion::find($request->recepcion)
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
        $datos = $request->validate([
            'producto_id' => 'required|exists:productos,id',
            'lote_id' => 'required|exists:lotes,id',
            'tipo' => 'required|in:entrada,salida,ajuste',
            'cantidad' => 'required|integer|min:1',
            'motivo' => 'nullable|string|max:255',
        ]);

        DB::transaction(function () use ($datos) {

            // Bloquear el lote para evitar modificaciones simultáneas.
            $lote = Lote::whereKey($datos['lote_id'])
                ->lockForUpdate()
                ->firstOrFail();

            // Verificar que el lote corresponda al producto.
            if ($lote->producto_id != $datos['producto_id']) {
                throw ValidationException::withMessages([
                    'lote_id' => 'El lote seleccionado no corresponde al producto elegido.',
                ]);
            }

            // No permitir movimientos sobre lotes agotados,
            // excepto cuando se trate de una entrada.
            if (
                $datos['tipo'] !== 'entrada'
                && $lote->cantidad <= 0
            ) {
                throw ValidationException::withMessages([
                    'lote_id' => 'Este lote está agotado. Selecciona otro lote con stock disponible.',
                ]);
            }

            // Validar que la salida no supere las existencias.
            if (
                $datos['tipo'] === 'salida'
                && $datos['cantidad'] > $lote->cantidad
            ) {
                throw ValidationException::withMessages([
                    'cantidad' => "Stock insuficiente. El lote solo tiene {$lote->cantidad} unidades disponibles.",
                ]);
            }

            // Registrar el movimiento.
            Movimiento::create([
                'producto_id' => $datos['producto_id'],
                'lote_id' => $lote->id,
                'user_id' => auth()->id(),
                'tipo' => $datos['tipo'],
                'cantidad' => $datos['cantidad'],
                'motivo' => $datos['motivo'] ?? null,
            ]);

            // Actualizar el stock del lote.
            if ($datos['tipo'] === 'entrada') {

                // Sumar al stock disponible y al total ingresado del lote.
                $lote->increment('cantidad', $datos['cantidad']);

                $lote->increment('cantidad_inicial', $datos['cantidad']);

            } elseif ($datos['tipo'] === 'salida') {

                $lote->decrement('cantidad', $datos['cantidad']);

            } else {

                // El ajuste establece el stock final del lote.
                $lote->update([
                    'cantidad' => $datos['cantidad'],
                ]);
            }
        });

        return redirect()
            ->route('movimientos.index')
            ->with('success', 'Movimiento registrado correctamente.');
    }
}