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
            'tipo' => 'required|in:salida,ajuste',
            'productos' => 'required|array|min:1|max:30',
            'productos.*' => 'required|integer|exists:productos,id',
            'lotes' => 'nullable|array',
            'lotes.*' => 'nullable|integer|exists:lotes,id',
            'cantidades' => 'required|array|min:1',
            'cantidades.*' => 'required|integer|min:1',
            'motivo' => 'nullable|string|max:255',
        ], [
            'tipo.in' => 'Las entradas de stock se registran desde las órdenes de compra o como lote manual.',
            'productos.required' => 'Agrega al menos un producto.',
            'productos.*.required' => 'Selecciona el producto en todas las filas.',
            'productos.*.exists' => 'Uno de los productos seleccionados no existe.',
            'lotes.*.exists' => 'Uno de los lotes seleccionados no existe.',
            'cantidades.*.required' => 'Indica la cantidad en todas las filas.',
            'cantidades.*.integer' => 'Las cantidades deben ser números enteros.',
            'cantidades.*.min' => 'Las cantidades deben ser de al menos 1.',
        ]);

        $tipo = $request->tipo;
        $motivo = $request->motivo;

        $productosIn = array_values($request->productos);
        $lotesIn = array_values($request->lotes ?? []);
        $cantidadesIn = array_values($request->cantidades);

        if (count($productosIn) !== count($cantidadesIn)) {
            return back()->withInput()->withErrors(['items' => 'Los datos del formulario no coinciden. Recarga la página e inténtalo de nuevo.']);
        }

        $filas = [];

        foreach ($productosIn as $i => $productoId) {
            $filas[] = [
                'n' => $i + 1,
                'producto_id' => (int) $productoId,
                'lote_id' => ! empty($lotesIn[$i]) ? (int) $lotesIn[$i] : null,
                'cantidad' => (int) $cantidadesIn[$i],
            ];
        }

        $afectados = [];

        DB::transaction(function () use ($filas, $tipo, $motivo, &$afectados) {
            $productos = Producto::whereIn('id', array_column($filas, 'producto_id'))->get()->keyBy('id');

            // Los lotes se bloquean mientras dura la operación: dos salidas simultáneas no pueden pasarse del stock
            $idsLotes = array_values(array_filter(array_column($filas, 'lote_id')));
            $lotes = Lote::whereIn('id', $idsLotes)->lockForUpdate()->get()->keyBy('id');

            // Stock total de cada producto antes de mover nada (para el aviso de stock bajo)
            foreach ($productos as $p) {
                $afectados[$p->id] = ['producto' => $p, 'antes' => (int) $p->lotes()->sum('cantidad')];
            }

            $errores = [];
            $usado = [];      // unidades que cada lote entrega en esta operación
            $ajustados = [];  // lotes que ya se ajustan en esta operación
            $hoy = Carbon::today();

            foreach ($filas as $f) {
                $p = $productos->get($f['producto_id']);
                $pre = "Fila {$f['n']} ({$p->nombre}): ";

                if (! $p->activo) {
                    $errores[] = $pre . 'el producto está desactivado.';
                    continue;
                }

                if (! $f['lote_id']) {
                    $errores[] = $pre . 'selecciona el lote.';
                    continue;
                }

                $lote = $lotes->get($f['lote_id']);
                $nombreLote = $lote->numero_lote ?? ('#' . $lote->id);

                if ($lote->producto_id != $p->id) {
                    $errores[] = $pre . 'el lote seleccionado no corresponde a este producto.';
                    continue;
                }

                if ($lote->cantidad <= 0) {
                    $errores[] = $pre . "el lote {$nombreLote} está agotado. Registra la mercadería nueva como un lote nuevo en Lotes → Nuevo lote manual.";
                    continue;
                }

                if ($tipo === 'salida') {
                    $yaUsado = $usado[$lote->id] ?? 0;
                    $disponible = $lote->cantidad - $yaUsado;

                    if ($f['cantidad'] > $disponible) {
                        $errores[] = $pre . "stock insuficiente en el lote {$nombreLote}: quedan {$disponible} unidades"
                            . ($yaUsado > 0 ? ' (descontando lo que pides en otras filas).' : '.');
                        continue;
                    }

                    $usado[$lote->id] = $yaUsado + $f['cantidad'];

                    if ($lote->fecha_vencimiento
                        && Carbon::parse($lote->fecha_vencimiento)->lt($hoy)
                        && blank($motivo)) {
                        $errores[] = $pre . "el lote {$nombreLote} está vencido: indica el motivo de la salida (por ejemplo, baja por vencimiento).";
                    }
                }

                if ($tipo === 'ajuste') {
                    if (isset($ajustados[$lote->id])) {
                        $errores[] = $pre . "el lote {$nombreLote} ya se ajusta en otra fila.";
                        continue;
                    }

                    $ajustados[$lote->id] = true;
                }
            }

            if ($errores) {
                throw ValidationException::withMessages(['items' => array_values(array_unique($errores))]);
            }

            foreach ($filas as $f) {
                Movimiento::create([
                    'producto_id' => $f['producto_id'],
                    'lote_id' => $f['lote_id'],
                    'user_id' => auth()->id(),
                    'tipo' => $tipo,
                    'cantidad' => $f['cantidad'],
                    'motivo' => $motivo,
                ]);

                if ($f['lote_id']) {
                    $lote = $lotes->get($f['lote_id']);

                    if ($tipo === 'salida') {
                        $lote->cantidad -= $f['cantidad'];
                    } else {
                        $lote->cantidad = $f['cantidad'];
                    }

                    $lote->save();
                }
            }
        });

        foreach ($afectados as $a) {
            Avisos::stockBajo($a['producto'], $a['antes'], (int) $a['producto']->lotes()->sum('cantidad'));
        }

        $n = count($filas);

        return redirect()->route('movimientos.index')->with(
            'success',
            $n === 1 ? 'Movimiento registrado correctamente.' : "{$n} movimientos registrados correctamente."
        );
    }
}
