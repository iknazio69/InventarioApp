<?php

namespace App\Http\Controllers;

use App\Models\Categoria;
use App\Models\Solicitud;
use App\Services\SolicitudesDeInsumos;
use Illuminate\Http\Request;

class SolicitudController extends Controller
{
    public function __construct(private SolicitudesDeInsumos $servicio) {}

    // Catálogo de insumos disponibles (asistente)
    public function catalogo(Request $request)
    {
        $query = $this->servicio->consultaDisponible()->with('categoria');

        if ($request->filled('buscar')) {
            $b = $request->buscar;
            $query->where(fn ($q) => $q->where('nombre', 'like', "%{$b}%")
                ->orWhereHas('categoria', fn ($c) => $c->where('nombre', 'like', "%{$b}%")));
        }

        if ($request->filled('categoria')) {
            $query->where('categoria_id', $request->categoria);
        }

        return view('insumos.index', [
            'productos' => $query->orderBy('nombre')->paginate(12)->withQueryString(),
            'categorias' => Categoria::orderBy('nombre')->get(),
        ]);
    }

    public function index(Request $request)
    {
        $usuario = $request->user();
        $esAsistente = $usuario->hasRole('asistente');

        $base = Solicitud::query();

        if ($esAsistente) {
            $base->where('user_id', $usuario->id);
        }

        $conteos = (clone $base)->selectRaw('estado, COUNT(*) as cantidad')->groupBy('estado')->pluck('cantidad', 'estado');

        $query = (clone $base)->with(['user', 'items.producto']);

        if ($request->filled('estado') && array_key_exists($request->estado, Solicitud::ESTADOS)) {
            $query->where('estado', $request->estado);
        }

        $solicitudes = $query->latest()->paginate(10)->withQueryString();

        $productos = collect();

        if ($esAsistente) {
            $productos = $this->servicio->consultaDisponible()->orderBy('nombre')->get()
                ->filter(fn ($p) => (int) ($p->disponible ?? 0) > 0)->values();
        }

        return view('solicitudes.index', [
            'solicitudes' => $solicitudes,
            'conteos' => $conteos,
            'productos' => $productos,
            'esAsistente' => $esAsistente,
            'pedirId' => $request->integer('pedir'),
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'productos' => 'required|array|min:1|max:20',
            'productos.*' => 'required|integer|exists:productos,id',
            'cantidades' => 'required|array|min:1',
            'cantidades.*' => 'required|integer|min:1',
            'motivo' => 'required|string|min:3|max:500',
        ], [
            'motivo.required' => 'Indica para qué atención necesitas los insumos.',
            'motivo.min' => 'El motivo debe tener al menos 3 caracteres.',
        ]);

        // Si el mismo insumo viene repetido, se suman las cantidades
        $items = [];

        foreach ($request->productos as $i => $productoId) {
            $items[(int) $productoId] = ($items[(int) $productoId] ?? 0) + (int) $request->cantidades[$i];
        }

        $solicitud = $this->servicio->crear($request->user(), $items, $request->motivo, 'formulario');

        return redirect()->route('solicitudes.show', $solicitud)
            ->with('success', "Solicitud {$solicitud->codigo} enviada. Bodega ya fue avisada.");
    }

    public function show(Request $request, Solicitud $solicitud)
    {
        $usuario = $request->user();

        abort_if($usuario->hasRole('asistente') && (int) $solicitud->user_id !== (int) $usuario->id, 403);

        $solicitud->load(['user', 'atendedor', 'items.producto', 'movimientos.lote']);

        $sugerencias = [];

        if ($solicitud->estaPendiente() && $usuario->hasAnyRole(['admin', 'bodega'])) {
            foreach ($solicitud->items as $item) {
                $lotes = $this->servicio->lotesEntregables($item->producto_id);
                $disponible = (int) $lotes->sum('cantidad');
                $entregar = min($disponible, (int) $item->cantidad_solicitada);

                $sugerencias[$item->id] = [
                    'disponible' => $disponible,
                    'entregar' => $entregar,
                    'reparto' => $this->servicio->repartir($lotes, $entregar)['reparto'],
                ];
            }
        }

        return view('solicitudes.show', compact('solicitud', 'sugerencias'));
    }

    public function cancelar(Request $request, Solicitud $solicitud)
    {
        $this->servicio->cancelar($solicitud, $request->user());

        return redirect()->route('solicitudes.show', $solicitud)->with('success', 'Solicitud cancelada.');
    }

    public function atender(Request $request, Solicitud $solicitud)
    {
        $request->validate([
            'entregas' => 'required|array',
            'entregas.*' => 'required|integer|min:0',
            'observacion' => 'nullable|string|max:500',
        ]);

        $this->servicio->atender($solicitud, $request->entregas, $request->observacion, $request->user());

        return redirect()->route('solicitudes.show', $solicitud)
            ->with('success', 'Solicitud atendida. Se registraron las salidas y se descontó el stock.');
    }

    public function rechazar(Request $request, Solicitud $solicitud)
    {
        $request->validate([
            'motivo_rechazo' => 'required|string|min:5|max:500',
        ], [
            'motivo_rechazo.required' => 'Indica el motivo del rechazo para que el asistente lo sepa.',
            'motivo_rechazo.min' => 'El motivo debe tener al menos 5 caracteres.',
        ]);

        $this->servicio->rechazar($solicitud, $request->motivo_rechazo, $request->user());

        return redirect()->route('solicitudes.show', $solicitud)->with('success', 'Solicitud rechazada.');
    }
}