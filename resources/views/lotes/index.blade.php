<x-app-layout>
    <x-slot name="header">Lotes</x-slot>

    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @include('lotes._encabezado', [
        'titulo' => 'Contenido de lotes',
        'subtitulo' => 'Cada lote pertenece a una orden de compra. Abre una fila para ver sus productos.',
        'icono' => 'bi-archive',
        'activa' => 'contenido',
    ])

    <style>
        .fila-lote { cursor: pointer; }
        .fila-lote .chev { transition: transform .2s; }
        .fila-lote[aria-expanded="true"] .chev { transform: rotate(180deg); }
    </style>

    <div class="ds-card p-0">
        <div class="p-3 border-bottom d-flex justify-content-between align-items-center">
            <div class="d-flex align-items-center gap-3">
                <div class="rounded-3 d-flex align-items-center justify-content-center" style="width:44px;height:44px;background:#DBEAFE;">
                    <i class="bi bi-archive fs-5" style="color:#3B82F6"></i>
                </div>
                <div>
                    <div class="fw-semibold">Lotes registrados</div>
                    <div class="text-muted small">Agrupados por la orden de compra de la que provienen.</div>
                </div>
            </div>
            <span class="badge rounded-pill" style="background:#F1F5F9;color:#334155;">
                {{ $ordenes->total() }} {{ $ordenes->total() == 1 ? 'orden' : 'órdenes' }}
            </span>
        </div>

        <div class="p-3 border-bottom">
            <form method="GET" style="max-width:420px;">
                <div class="input-group">
                    <span class="input-group-text bg-white border-end-0"><i class="bi bi-search text-muted"></i></span>
                    <input type="text" name="buscar" class="form-control border-start-0"
                           placeholder="Buscar por orden, lote, proveedor o producto..." value="{{ request('buscar') }}">
                </div>
            </form>
        </div>

        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr class="text-muted small">
                        <th class="ps-3 fw-normal">Orden</th>
                        <th class="fw-normal">Proveedor / origen</th>
                        <th class="fw-normal">Ingreso</th>
                        <th class="fw-normal">Vencimiento</th>
                        <th class="fw-normal">Lotes</th>
                        <th class="fw-normal">Estado</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($ordenes as $o)
                        @php
                            $e = \App\Models\Lote::ESTADOS[$o->estado_lotes];
                            $n = $o->lotes->count();
                            $enStock = $o->lotes->sum('cantidad');
                            $proximo = $o->proximo_vencimiento;
                            $ingreso = $o->lotes->min('fecha_ingreso');
                        @endphp
                        <tr class="fila-lote collapsed" data-bs-toggle="collapse" data-bs-target="#contenido{{ $o->id }}" aria-expanded="false">
                            <td class="ps-3">
                                <div class="d-flex align-items-center gap-2">
                                    <div class="rounded-3 d-flex align-items-center justify-content-center" style="width:36px;height:36px;background:#DBEAFE;">
                                        <i class="bi bi-box-seam" style="color:#3B82F6"></i>
                                    </div>
                                    <div>
                                        <div class="fw-semibold">{{ $o->codigo }}</div>
                                        @if ($o->esManual())
                                            <span class="badge rounded-pill" style="background:#F3E8FF;color:#7E22CE;font-weight:500;">Manual</span>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td class="text-muted">
                                @if ($o->esManual())
                                    {{ $o->origen }}@if ($o->proveedor) · {{ $o->proveedor->nombre }}@endif
                                @else
                                    {{ $o->proveedor->nombre ?? '-' }}
                                @endif
                            </td>
                            <td class="text-muted text-nowrap">{{ $ingreso ? \Carbon\Carbon::parse($ingreso)->format('d-m-Y') : '-' }}</td>
                            <td class="text-muted text-nowrap">{{ $proximo ? \Carbon\Carbon::parse($proximo)->format('d-m-Y') : 'No vence' }}</td>
                            <td><strong>{{ $n }}</strong> {{ $n == 1 ? 'lote' : 'lotes' }}</td>
                            <td>
                                <span class="badge rounded-pill px-3 py-2" style="background:{{ $e['color'] }}1A;color:{{ $e['color'] }};">
                                    <i class="bi bi-circle-fill" style="font-size:.45rem;"></i> {{ $e['texto'] }}
                                </span>
                            </td>
                            <td class="text-end pe-3"><i class="bi bi-chevron-down chev text-muted"></i></td>
                        </tr>
                        <tr>
                            <td colspan="7" class="p-0 border-0">
                                <div class="collapse" id="contenido{{ $o->id }}">
                                    <div class="m-3 p-3 rounded-3" style="background:#F8FAFC;border:1px solid #EEF0F4;">
                                        <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
                                            <div>
                                                <div class="fw-semibold">Contenido del lote</div>
                                                <div class="text-muted small">{{ $n }} {{ $n == 1 ? 'lote' : 'lotes' }} · {{ $enStock }} unidades en stock</div>
                                            </div>
                                            <div class="d-flex gap-2">
                                                <a href="{{ route('ordenes-compra.show', $o) }}" class="btn btn-sm btn-outline-secondary">
                                                    <i class="bi bi-receipt"></i> Ver orden
                                                </a>
                                                <a href="{{ route('movimientos.index', ['recepcion' => $o->id]) }}" class="btn btn-sm btn-outline-secondary">
                                                    <i class="bi bi-clipboard-data"></i> Ver movimientos
                                                </a>
                                            </div>
                                        </div>

                                        <div class="row g-2">
                                            @foreach ($o->lotes as $item)
                                                @php $ei = \App\Models\Lote::ESTADOS[$item->estado]; @endphp
                                                <div class="col-md-6 col-xl-4">
                                                    <div class="ds-card p-3 h-100">
                                                        <div class="d-flex justify-content-between align-items-start gap-2">
                                                            <div>
                                                                <div class="fw-semibold small">{{ $item->producto->nombre }}</div>
                                                                <div class="text-muted" style="font-size:.72rem;">
                                                                    Lote {{ $item->numero_lote ?? '-' }} ·
                                                                    {{ $item->fecha_vencimiento ? 'Vence ' . \Carbon\Carbon::parse($item->fecha_vencimiento)->format('d-m-Y') : 'No vence' }}
                                                                </div>
                                                                <span class="badge rounded-pill mt-1" style="background:{{ $ei['color'] }}1A;color:{{ $ei['color'] }};font-size:.65rem;">{{ $ei['texto'] }}</span>
                                                            </div>
                                                            <div class="text-end">
                                                                <div class="fs-5 fw-bold" style="color:#3B82F6">{{ $item->cantidad }}</div>
                                                                <div class="text-muted" style="font-size:.7rem;">de {{ $item->cantidad_inicial }} {{ $item->producto->unidad_medida }}</div>
                                                            </div>
                                                        </div>
                                                        @if ($item->observacion)
                                                            <div class="text-muted small mt-2 border-top pt-2">
                                                                <i class="bi bi-chat-left-text me-1"></i> {{ $item->observacion }}
                                                            </div>
                                                        @endif
                                                    </div>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-5">
                                <i class="bi bi-archive fs-1 text-muted d-block mb-2"></i>
                                <div class="fw-semibold">No se encontraron lotes</div>
                                <div class="text-muted small mt-1">Los lotes aparecen al recibir una orden de compra o al crear un lote manual.</div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3">
        <span class="text-muted small">Mostrando {{ $ordenes->firstItem() ?? 0 }} - {{ $ordenes->lastItem() ?? 0 }} de {{ $ordenes->total() }} órdenes</span>
        {{ $ordenes->links() }}
    </div>
</x-app-layout>