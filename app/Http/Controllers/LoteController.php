<?php

namespace App\Http\Controllers;

use App\Models\Lote;
use App\Models\OrdenCompra;
use App\Models\Producto;
use App\Models\Proveedor;
use App\Rules\NumeroDeLoteDisponible;
use App\Services\RegistroDeLotes;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class LoteController extends Controller
{
    public function index(Request $request)
    {
        $query = OrdenCompra::has('lotes')
            ->with(['proveedor', 'lotes.producto'])
            ->withMax('lotes', 'created_at');

        if ($request->filled('buscar')) {
            $b = trim($request->buscar);

            $query->where(function ($q) use ($b) {
                $q->whereHas('lotes', fn ($l) => $l->where('numero_lote', 'like', "%{$b}%"))
                  ->orWhereHas('lotes.producto', fn ($p) => $p->where('nombre', 'like', "%{$b}%"))
                  ->orWhereHas('proveedor', fn ($p) => $p->where('nombre', 'like', "%{$b}%"));

                // Búsqueda por código de la orden (OC-0007)
                if (stripos($b, 'oc') !== false && preg_match('/(\d+)/', $b, $m)) {
                    $q->orWhere('id', (int) $m[1]);
                }
            });
        }

        $ordenes = $query->orderByDesc('lotes_max_created_at')->paginate(10)->withQueryString();

        return view('lotes.index', [
            'ordenes' => $ordenes,
            'estadoInventario' => $this->estadoInventario(),
            'totalLotes' => Lote::count(),
        ]);
    }

    // Formulario de lote manual (sin orden de compra previa)
    public function create()
    {
        $hoy = Carbon::today();

        return view('lotes.create', [
            'productos' => Producto::where('activo', true)->orderBy('nombre')->get(),
            'proveedores' => Proveedor::orderBy('nombre')->get(),
            'motivos' => OrdenCompra::MOTIVOS_MANUALES,
            'proximos' => Lote::with('producto')
                ->where('cantidad', '>', 0)
                ->whereBetween('fecha_vencimiento', [$hoy, $hoy->copy()->addDays(30)])
                ->orderBy('fecha_vencimiento')
                ->take(4)
                ->get(),
            'estadoInventario' => $this->estadoInventario(),
            'totalLotes' => Lote::count(),
        ]);
    }

    public function store(Request $request, RegistroDeLotes $registro)
    {
        $producto = Producto::find($request->producto_id);
        $vence = $producto ? (bool) $producto->requiere_vencimiento : true;

        $request->merge(['numero_lote' => \Illuminate\Support\Str::upper(trim((string) $request->numero_lote))]);

        $request->validate([
            'producto_id' => 'required|exists:productos,id',
            'cantidad' => 'required|integer|min:1',
            'numero_lote' => ['required', 'string', 'max:255', new NumeroDeLoteDisponible()],
            'fecha_vencimiento' => [$vence ? 'required' : 'nullable', 'date', 'after_or_equal:today',
                'before_or_equal:' . now()->addYears(10)->toDateString()],
            'motivo' => ['required', Rule::in(array_keys(OrdenCompra::MOTIVOS_MANUALES))],
            'proveedor_id' => 'nullable|exists:proveedores,id',
            'observacion' => [$request->motivo === 'otro' ? 'required' : 'nullable', 'string', 'max:500'],
            'documento' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:4096',
        ], [
            'fecha_vencimiento.required' => 'Este producto vence: indica la fecha de vencimiento.',
            'fecha_vencimiento.after_or_equal' => 'La fecha de vencimiento no puede ser anterior a hoy.',
            'fecha_vencimiento.before_or_equal' => 'La fecha de vencimiento parece incorrecta (más de 10 años). Revisa el año.',
            'motivo.required' => 'Selecciona el motivo del ingreso.',
            'observacion.required' => 'Con el motivo «Otro» debes explicar el origen en el detalle.',
            'documento.mimes' => 'El documento debe ser PDF, JPG o PNG.',
            'documento.max' => 'El documento no puede superar los 4 MB.',
        ]);

        // Documento privado: se guarda fuera de la carpeta pública y se descarga con sesión iniciada
        $ruta = $request->file('documento') ? $request->file('documento')->store('respaldos', 'local') : null;

        try {
            $orden = DB::transaction(function () use ($request, $registro, $ruta, $vence) {
                $orden = OrdenCompra::create([
                    'proveedor_id' => $request->proveedor_id,
                    'user_id' => auth()->id(),
                    'estado' => 'recibida',
                    'tipo' => 'manual',
                    'motivo_manual' => $request->motivo,
                    'fecha' => Carbon::today()->toDateString(),
                    'notas' => $request->observacion,
                    'documento_respaldo' => $ruta,
                    'recibida_por' => auth()->id(),
                    'recibida_at' => now(),
                ]);

                $item = $orden->items()->create([
                    'producto_id' => $request->producto_id,
                    'cantidad' => $request->cantidad,
                ]);

                $detalle = $request->observacion ? ': ' . Str::limit($request->observacion, 150) : '';

                $registro->registrar($orden, $item, [
                    'numero_lote' => $request->numero_lote,
                    'cantidad' => (int) $request->cantidad,
                    'fecha_vencimiento' => $vence ? $request->fecha_vencimiento : null,
                    'observacion' => $request->observacion,
                    'motivo' => 'Lote manual (' . OrdenCompra::MOTIVOS_MANUALES[$request->motivo] . ')' . $detalle,
                ]);

                return $orden;
            });
        } catch (\Throwable $e) {
            if ($ruta) {
                Storage::disk('local')->delete($ruta);
            }
            throw $e;
        }

        return redirect()->route('lotes.index')
            ->with('success', "Lote registrado. Se creó la orden de compra manual {$orden->codigo}.");
    }

    private function estadoInventario(): array
    {
        $hoy = Carbon::today();

        if (Lote::where('cantidad', '>', 0)->where('fecha_vencimiento', '<', $hoy)->exists()) {
            return ['texto' => 'Hay lotes vencidos', 'color' => '#DC2626', 'bg' => '#FEE2E2'];
        }

        if (Lote::where('cantidad', '>', 0)->whereBetween('fecha_vencimiento', [$hoy, $hoy->copy()->addDays(30)])->exists()) {
            return ['texto' => 'Lotes por vencer', 'color' => '#D97706', 'bg' => '#FEF3C7'];
        }

        return ['texto' => 'Todo bajo control', 'color' => '#16A34A', 'bg' => '#DCFCE7'];
    }
}