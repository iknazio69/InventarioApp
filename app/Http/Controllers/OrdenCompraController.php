<?php

namespace App\Http\Controllers;

use App\Models\Bitacora;
use App\Models\OrdenCompra;
use App\Models\OrdenCompraItem;
use App\Models\Producto;
use App\Models\Proveedor;
use App\Services\Avisos;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class OrdenCompraController extends Controller
{
    public function index(Request $request)
    {
        $query = OrdenCompra::with(['proveedor', 'user']);

        if ($request->filled('estado') && array_key_exists($request->estado, OrdenCompra::ESTADOS)) {
            $query->where('estado', $request->estado);
        }

        $ordenes = $query->latest()->paginate(10)->withQueryString();

        // El alias no puede llamarse "total": el modelo tiene un accesor con ese nombre
        $conteos = OrdenCompra::selectRaw('estado, COUNT(*) as cantidad')
            ->groupBy('estado')
            ->pluck('cantidad', 'estado');

        // Para el panel "Nueva orden de compra"
        $proveedores = Proveedor::orderBy('nombre')->get();
        $productos = Producto::where('activo', true)->orderBy('nombre')->get();

        return view('ordenes-compra.index', compact('ordenes', 'conteos', 'proveedores', 'productos'));
    }

    public function store(Request $request)
    {
        $this->validar($request);

        $enRevision = $request->input('accion') === 'revision';

        $orden = DB::transaction(function () use ($request, $enRevision) {
            $orden = OrdenCompra::create([
                'proveedor_id' => $request->proveedor_id,
                'user_id' => auth()->id(),
                'estado' => $enRevision ? 'en_revision' : 'borrador',
                'fecha' => $request->fecha,
                'notas' => $request->notas,
                'enviada_revision_at' => $enRevision ? now() : null,
            ]);

            $this->guardarItems($orden, $request);

            return $orden;
        });

        if ($enRevision) {
            $this->avisarRevision($orden);
        }

        return redirect()->route('ordenes-compra.index')->with(
            'success',
            $enRevision ? 'Orden enviada a revisión del administrador.' : 'Orden guardada como borrador.'
        );
    }

    public function show(OrdenCompra $ordenes_compra)
    {
        $ordenes_compra->load(['proveedor', 'items.producto', 'items.lotes', 'user', 'revisor', 'receptor', 'lotes.producto']);

        return view('ordenes-compra.show', ['orden' => $ordenes_compra]);
    }

    public function edit(OrdenCompra $ordenes_compra)
    {
        if (! $ordenes_compra->puedeEditarse()) {
            return $this->noEditable($ordenes_compra);
        }

        $ordenes_compra->load('items');

        // Productos activos, más los que ya están en la orden aunque se hayan desactivado
        $productos = Producto::where('activo', true)
            ->orWhereIn('id', $ordenes_compra->items->pluck('producto_id'))
            ->orderBy('nombre')
            ->get();

        return view('ordenes-compra.edit', [
            'orden' => $ordenes_compra,
            'proveedores' => Proveedor::orderBy('nombre')->get(),
            'productos' => $productos,
        ]);
    }

    public function update(Request $request, OrdenCompra $ordenes_compra)
    {
        if (! $ordenes_compra->puedeEditarse()) {
            return $this->noEditable($ordenes_compra);
        }

        $this->validar($request);

        $enRevision = $request->input('accion') === 'revision';
        $antes = $this->resumenItems($ordenes_compra);

        DB::transaction(function () use ($request, $ordenes_compra, $enRevision) {
            $ordenes_compra->items()->delete();
            $this->guardarItems($ordenes_compra, $request);

            $ordenes_compra->update([
                'proveedor_id' => $request->proveedor_id,
                'fecha' => $request->fecha,
                'notas' => $request->notas,
                'estado' => $enRevision ? 'en_revision' : $ordenes_compra->estado,
                'enviada_revision_at' => $enRevision ? now() : $ordenes_compra->enviada_revision_at,
            ]);
        });

        $despues = $this->resumenItems($ordenes_compra);

        if ($antes !== $despues) {
            Bitacora::registrar('modificado', 'modificó los productos de la orden de compra «' . $ordenes_compra->codigo . '»', [
                'modulo' => 'Órdenes de compra',
                'entidad_tipo' => OrdenCompra::class,
                'entidad_id' => $ordenes_compra->id,
                'antes' => ['productos' => $antes],
                'despues' => ['productos' => $despues],
            ]);
        }

        if ($enRevision) {
            $this->avisarRevision($ordenes_compra);
        }

        return redirect()->route('ordenes-compra.show', $ordenes_compra)->with(
            'success',
            $enRevision ? 'Orden enviada a revisión del administrador.' : 'Cambios guardados.'
        );
    }

    public function destroy(OrdenCompra $ordenes_compra)
    {
        if (! $ordenes_compra->puedeEditarse()) {
            return redirect()->route('ordenes-compra.index')
                ->with('error', 'Solo se pueden eliminar órdenes en borrador o rechazadas.');
        }

        $ordenes_compra->delete();

        return redirect()->route('ordenes-compra.index')->with('success', 'Orden de compra eliminada.');
    }

    // ---------- Flujo de revisión ----------

    public function enviarARevision(OrdenCompra $ordenes_compra)
    {
        if (! $ordenes_compra->puedeEditarse()) {
            return $this->noEditable($ordenes_compra);
        }

        if ($ordenes_compra->items()->count() === 0) {
            return back()->with('error', 'La orden no tiene productos.');
        }

        $ordenes_compra->update([
            'estado' => 'en_revision',
            'enviada_revision_at' => now(),
        ]);

        $this->avisarRevision($ordenes_compra);

        return redirect()->route('ordenes-compra.show', $ordenes_compra)
            ->with('success', 'Orden enviada a revisión del administrador.');
    }

    public function aprobar(OrdenCompra $ordenes_compra)
    {
        if ($ordenes_compra->estado !== 'en_revision') {
            return back()->with('error', 'Solo se pueden aprobar órdenes que están en revisión.');
        }

        $ordenes_compra->update([
            'estado' => 'aprobada',
            'revisada_por' => auth()->id(),
            'revisada_at' => now(),
            'motivo_rechazo' => null,
        ]);

        Avisos::enviar([
            'titulo' => 'Orden aprobada',
            'mensaje' => $ordenes_compra->codigo . ' fue aprobada por ' . auth()->user()->name . '. Ya puedes descargarla y enviarla al proveedor.',
            'url' => route('ordenes-compra.show', $ordenes_compra, false),
            'icono' => 'bi-check-circle',
            'color' => '#16A34A',
        ], [], $ordenes_compra->user, auth()->id());

        return redirect()->route('ordenes-compra.show', $ordenes_compra)
            ->with('success', 'Orden aprobada. Ya se puede descargar en PDF.');
    }

    public function rechazar(Request $request, OrdenCompra $ordenes_compra)
    {
        if ($ordenes_compra->estado !== 'en_revision') {
            return back()->with('error', 'Solo se pueden rechazar órdenes que están en revisión.');
        }

        $request->validate([
            'motivo_rechazo' => 'required|string|min:5|max:500',
        ], [
            'motivo_rechazo.required' => 'Indica el motivo del rechazo para que el comprador sepa qué corregir.',
            'motivo_rechazo.min' => 'El motivo debe tener al menos 5 caracteres.',
            'motivo_rechazo.max' => 'El motivo no puede superar los 500 caracteres.',
        ]);

        $ordenes_compra->update([
            'estado' => 'rechazada',
            'motivo_rechazo' => $request->motivo_rechazo,
            'revisada_por' => auth()->id(),
            'revisada_at' => now(),
        ]);

        Avisos::enviar([
            'titulo' => 'Orden rechazada',
            'mensaje' => $ordenes_compra->codigo . ' fue rechazada por ' . auth()->user()->name . ': ' . Str::limit($request->motivo_rechazo, 120),
            'url' => route('ordenes-compra.show', $ordenes_compra, false),
            'icono' => 'bi-x-circle',
            'color' => '#DC2626',
        ], [], $ordenes_compra->user, auth()->id());

        return redirect()->route('ordenes-compra.show', $ordenes_compra)
            ->with('success', 'Orden rechazada. Vuelve al comprador para que la corrija.');
    }

    public function marcarEnviada(OrdenCompra $ordenes_compra)
    {
        if ($ordenes_compra->estado !== 'aprobada') {
            return back()->with('error', 'Solo se puede marcar como enviada una orden aprobada.');
        }

        $ordenes_compra->update(['estado' => 'enviada']);
        $ordenes_compra->loadMissing('proveedor');

        Avisos::enviar([
            'titulo' => 'Orden lista para recibir',
            'mensaje' => $ordenes_compra->codigo . ' · ' . ($ordenes_compra->proveedor->nombre ?? 'Sin proveedor')
                . ' fue enviada al proveedor. Regístrala cuando llegue la mercadería.',
            'url' => route('ordenes-compra.recepcion', $ordenes_compra, false),
            'icono' => 'bi-truck',
            'color' => '#B45309',
        ], ['bodega'], null, auth()->id());

        return redirect()->route('ordenes-compra.show', $ordenes_compra)
            ->with('success', 'Orden marcada como enviada al proveedor.');
    }

    public function descargar(OrdenCompra $ordenes_compra)
    {
        if (! in_array($ordenes_compra->estado, ['aprobada', 'enviada', 'recibida']) || $ordenes_compra->esManual()) {
            return redirect()->route('ordenes-compra.show', $ordenes_compra)
                ->with('error', 'El PDF solo está disponible para órdenes de compra aprobadas.');
        }

        $ordenes_compra->load(['proveedor', 'items.producto', 'user', 'revisor']);

        return Pdf::loadView('ordenes-compra.pdf', ['orden' => $ordenes_compra])
            ->setPaper('a4')
            ->download('orden_compra_' . $ordenes_compra->codigo . '.pdf');
    }

    public function documento(OrdenCompra $ordenes_compra)
    {
        abort_unless(
            $ordenes_compra->documento_respaldo && Storage::disk('local')->exists($ordenes_compra->documento_respaldo),
            404
        );

        $extension = pathinfo($ordenes_compra->documento_respaldo, PATHINFO_EXTENSION);

        return Storage::disk('local')->download(
            $ordenes_compra->documento_respaldo,
            'respaldo_' . $ordenes_compra->codigo . '.' . $extension
        );
    }

    // ---------- Apoyo ----------

    private function avisarRevision(OrdenCompra $orden): void
    {
        $orden->loadMissing('proveedor');

        Avisos::enviar([
            'titulo' => 'Orden pendiente de revisión',
            'mensaje' => $orden->codigo . ' · ' . ($orden->proveedor->nombre ?? 'Sin proveedor')
                . ' · enviada por ' . auth()->user()->name . '.',
            'url' => route('ordenes-compra.show', $orden, false),
            'icono' => 'bi-hourglass-split',
            'color' => '#2563EB',
        ], ['admin'], null, auth()->id());
    }

    private function validar(Request $request): void
    {
        $request->validate([
            'proveedor_id' => 'required|exists:proveedores,id',
            'fecha' => 'required|date',
            'notas' => 'nullable|string',
            'productos' => 'required|array|min:1',
            'productos.*' => 'required|exists:productos,id',
            'cantidades' => 'required|array|min:1',
            'cantidades.*' => 'required|integer|min:1',
            'precios' => 'nullable|array',
            'precios.*' => 'nullable|numeric|min:0',
        ]);
    }

    private function guardarItems(OrdenCompra $orden, Request $request): void
    {
        foreach ($request->productos as $i => $productoId) {
            OrdenCompraItem::create([
                'orden_compra_id' => $orden->id,
                'producto_id' => $productoId,
                'cantidad' => $request->cantidades[$i],
                'precio_unitario' => $request->precios[$i] ?? null,
            ]);
        }
    }

    private function resumenItems(OrdenCompra $orden): string
    {
        return $orden->items()->with('producto')->get()
            ->map(fn ($i) => ($i->producto->nombre ?? '#' . $i->producto_id) . ' × ' . $i->cantidad
                . ($i->precio_unitario !== null ? ' a $' . number_format($i->precio_unitario, 0, ',', '.') : ''))
            ->sort()
            ->implode(' · ');
    }

    private function noEditable(OrdenCompra $orden)
    {
        return redirect()->route('ordenes-compra.show', $orden)
            ->with('error', 'Esta orden no se puede modificar en su estado actual.');
    }
}