<x-app-layout>
    <x-slot name="header">Órdenes de compra</x-slot>

    @php
        $e = \App\Models\OrdenCompra::ESTADOS[$orden->estado] ?? ['texto' => ucfirst($orden->estado), 'color' => '#475569', 'bg' => '#F1F5F9', 'icono' => 'bi-circle'];
        $esAdmin = auth()->user()->hasRole('admin');
        $puedeGestionar = auth()->user()->hasAnyRole(['admin', 'comprador']);
        $esManual = $orden->esManual();

        $pasos = ['borrador' => 'Borrador', 'en_revision' => 'En revisión', 'aprobada' => 'Aprobada', 'enviada' => 'Enviada', 'recibida' => 'Recibida'];
        $indiceActual = $orden->estado === 'rechazada' ? 1 : (int) array_search($orden->estado, array_keys($pasos));

        $hayPrecios = $orden->items->contains(fn ($i) => $i->precio_unitario !== null);
        $muestraRecibido = ! $esManual && in_array($orden->estado, ['enviada', 'recibida']);
    @endphp

    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show">
            <i class="bi bi-check-circle me-1"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if (session('error'))
        <div class="alert alert-danger alert-dismissible fade show">
            <i class="bi bi-exclamation-circle me-1"></i> {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    {{-- Encabezado y acciones --}}
    <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-start gap-3 mb-3">
        <div>
            <div class="d-flex align-items-center flex-wrap gap-2 mb-1">
                <h4 class="fw-bold mb-0">Orden de compra {{ $orden->codigo }}</h4>
                <span class="badge rounded-pill px-3 py-2" style="background:{{ $e['bg'] }};color:{{ $e['color'] }};font-weight:500;">
                    <i class="bi {{ $e['icono'] }} me-1"></i> {{ $e['texto'] }}
                </span>
                @if ($esManual)
                    <span class="badge rounded-pill px-3 py-2" style="background:#F3E8FF;color:#7E22CE;font-weight:500;">Manual</span>
                @endif
            </div>
            <p class="text-muted small mb-0">
                Creada por {{ $orden->user->name ?? '-' }} el {{ $orden->created_at->format('d-m-Y') }}
            </p>
        </div>

        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('ordenes-compra.index') }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i> Volver
            </a>

            @if ($puedeGestionar && $orden->puedeEditarse())
                <a href="{{ route('ordenes-compra.edit', $orden) }}" class="btn btn-outline-secondary">
                    <i class="bi bi-pencil me-1"></i> Editar
                </a>

                <form action="{{ route('ordenes-compra.revision', $orden) }}" method="POST">
                    @csrf
                    <button type="submit" class="btn btn-ds-primary text-white">
                        <i class="bi bi-send me-1"></i> Enviar a revisión
                    </button>
                </form>
            @endif

            @if ($esAdmin && $orden->estado === 'en_revision')
                <button type="button" class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#modalRechazar">
                    <i class="bi bi-x-circle me-1"></i> Rechazar
                </button>

                <form action="{{ route('ordenes-compra.aprobar', $orden) }}" method="POST"
                      onsubmit="return confirm('¿Aprobar esta orden de compra?')">
                    @csrf
                    <button type="submit" class="btn btn-success">
                        <i class="bi bi-check-circle me-1"></i> Aprobar
                    </button>
                </form>
            @endif

            @if (! $esManual && in_array($orden->estado, ['aprobada', 'enviada', 'recibida']))
                <a href="{{ route('ordenes-compra.pdf', $orden) }}" class="btn btn-outline-primary">
                    <i class="bi bi-file-earmark-pdf me-1"></i> Descargar PDF
                </a>
            @endif

            @if ($puedeGestionar && $orden->estado === 'aprobada')
                <form action="{{ route('ordenes-compra.enviada', $orden) }}" method="POST"
                      onsubmit="return confirm('¿Confirmas que ya enviaste la orden al proveedor?')">
                    @csrf
                    <button type="submit" class="btn btn-ds-primary text-white">
                        <i class="bi bi-send-check me-1"></i> Marcar como enviada
                    </button>
                </form>
            @endif

            @hasanyrole('admin|bodega')
                @if ($orden->puedeRecibirse())
                    <a href="{{ route('ordenes-compra.recepcion', $orden) }}" class="btn btn-ds-primary text-white">
                        <i class="bi bi-box-seam me-1"></i> Recibir
                    </a>
                @endif
            @endhasanyrole
        </div>
    </div>

    {{-- Avisos según el estado --}}
    @if ($esManual)
        <div class="alert alert-info d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2">
            <span>
                <i class="bi bi-box-seam me-1"></i>
                Orden manual generada por un lote sin orden previa. Motivo: <strong>{{ $orden->origen }}</strong>.
            </span>
            @if ($orden->documento_respaldo)
                <a href="{{ route('ordenes-compra.documento', $orden) }}" class="btn btn-sm btn-outline-primary">
                    <i class="bi bi-paperclip"></i> Documento de respaldo
                </a>
            @endif
        </div>
    @elseif ($orden->estado === 'rechazada')
        <div class="alert alert-danger">
            <div class="fw-bold mb-1"><i class="bi bi-x-circle me-1"></i> Orden rechazada</div>
            <div class="mb-1">{{ $orden->motivo_rechazo }}</div>
            <div class="small">
                Revisada por {{ $orden->revisor->name ?? '-' }}
                @if ($orden->revisada_at) el {{ $orden->revisada_at->format('d-m-Y H:i') }} @endif
                · Corrige lo indicado y vuelve a enviarla a revisión.
            </div>
        </div>
    @elseif ($orden->estado === 'en_revision')
        @if ($orden->motivo_rechazo)
            <div class="alert alert-warning">
                <div class="fw-bold mb-1"><i class="bi bi-arrow-repeat me-1"></i> Reenviada tras un rechazo</div>
                <div class="small">Motivo anterior: {{ $orden->motivo_rechazo }}</div>
            </div>
        @endif

        <div class="alert alert-info">
            <i class="bi bi-hourglass-split me-1"></i>
            Esperando la revisión del administrador. Mientras tanto no se puede modificar.
        </div>
    @elseif ($orden->estado === 'aprobada')
        <div class="alert alert-success">
            <i class="bi bi-check-circle me-1"></i>
            Aprobada por {{ $orden->revisor->name ?? '-' }}
            @if ($orden->revisada_at) el {{ $orden->revisada_at->format('d-m-Y H:i') }} @endif.
            Descarga el PDF, envíalo al proveedor y luego márcala como enviada.
        </div>
    @elseif ($orden->estado === 'enviada')
        <div class="alert alert-warning">
            <i class="bi bi-truck me-1"></i>
            Enviada al proveedor. Pendiente de recepción en bodega.
        </div>
    @elseif ($orden->estado === 'recibida')
        <div class="alert alert-success">
            <i class="bi bi-box-seam me-1"></i>
            Recibida por {{ $orden->receptor->name ?? '-' }}
            @if ($orden->recibida_at) el {{ $orden->recibida_at->format('d-m-Y H:i') }} @endif.
            @if ($orden->observacion_recepcion)
                <div class="small mt-1">Observación: {{ $orden->observacion_recepcion }}</div>
            @endif
        </div>
    @endif

    {{-- Avance --}}
    @unless ($esManual)
        <div class="ds-card p-3 p-md-4 mb-3">
            <div class="d-flex justify-content-between">
                @foreach ($pasos as $clave => $texto)
                    @php
                        $i = $loop->index;
                        $rechazado = $orden->estado === 'rechazada' && $i === 1;
                        $hecho = $i < $indiceActual || ($orden->estado === 'recibida' && $i === $indiceActual);
                        $actual = $i === $indiceActual;
                        $colorPaso = $rechazado ? '#DC2626' : ($hecho ? '#16A34A' : ($actual ? '#3B82F6' : '#CBD5E1'));
                    @endphp
                    <div class="text-center flex-fill">
                        <div class="rounded-circle d-inline-flex align-items-center justify-content-center text-white fw-bold"
                             style="width:34px;height:34px;background:{{ $colorPaso }};">
                            @if ($rechazado)
                                <i class="bi bi-x-lg"></i>
                            @elseif ($hecho)
                                <i class="bi bi-check-lg"></i>
                            @else
                                {{ $i + 1 }}
                            @endif
                        </div>
                        <div class="small mt-1 {{ $actual ? 'fw-bold' : 'text-muted' }}">
                            {{ $rechazado ? 'Rechazada' : $texto }}
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endunless

    <div class="row g-3 mb-3">
        {{-- Productos --}}
        <div class="col-lg-8">
            <div class="ds-card p-0 overflow-hidden h-100">
                <div class="p-3 border-bottom">
                    <h5 class="fw-bold mb-0">Productos de la orden</h5>
                </div>

                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead>
                            <tr class="text-muted small">
                                <th class="ps-3 fw-normal">Producto</th>
                                <th class="fw-normal text-end">Cantidad</th>
                                @if ($muestraRecibido)<th class="fw-normal text-end">Recibido</th>@endif
                                <th class="fw-normal text-end">Precio unitario</th>
                                <th class="fw-normal text-end pe-3">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($orden->items as $item)
                                <tr>
                                    <td class="ps-3">
                                        <div class="fw-semibold">{{ $item->producto->nombre ?? 'Producto eliminado' }}</div>
                                        <div class="text-muted small">{{ $item->producto->unidad_medida ?? '' }}</div>
                                    </td>
                                    <td class="text-end">{{ $item->cantidad }}</td>
                                    @if ($muestraRecibido)
                                        <td class="text-end {{ $item->recibido < $item->cantidad ? 'text-warning fw-semibold' : '' }}">{{ $item->recibido }}</td>
                                    @endif
                                    <td class="text-end">
                                        {{ $item->precio_unitario !== null ? '$' . number_format($item->precio_unitario, 0, ',', '.') : '-' }}
                                    </td>
                                    <td class="text-end pe-3">
                                        {{ $item->precio_unitario !== null ? '$' . number_format($item->precio_unitario * $item->cantidad, 0, ',', '.') : '-' }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                        @if ($hayPrecios)
                            <tfoot>
                                <tr>
                                    <th colspan="{{ $muestraRecibido ? 4 : 3 }}" class="text-end">Total</th>
                                    <th class="text-end pe-3" style="color:#3B82F6;">{{ '$' . number_format($orden->total, 0, ',', '.') }}</th>
                                </tr>
                            </tfoot>
                        @endif
                    </table>
                </div>
            </div>
        </div>

        {{-- Información --}}
        <div class="col-lg-4">
            <div class="ds-card p-3 p-md-4 h-100">
                <h5 class="fw-bold mb-3">Información</h5>

                <div class="mb-3">
                    <div class="text-muted small">Proveedor</div>
                    <div class="fw-semibold">{{ $orden->proveedor->nombre ?? 'Sin proveedor' }}</div>
                    @if ($orden->proveedor?->rut)<div class="small text-muted">RUT {{ $orden->proveedor->rut }}</div>@endif
                    @if ($orden->proveedor?->email)<div class="small text-muted">{{ $orden->proveedor->email }}</div>@endif
                    @if ($orden->proveedor?->telefono)<div class="small text-muted">{{ $orden->proveedor->telefono }}</div>@endif
                </div>

                <div class="mb-3">
                    <div class="text-muted small">Fecha de la orden</div>
                    <div class="fw-semibold">{{ \Carbon\Carbon::parse($orden->fecha)->format('d-m-Y') }}</div>
                </div>

                @unless ($esManual)
                    <div class="mb-3">
                        <div class="text-muted small">Revisión</div>
                        @if ($orden->revisor)
                            <div class="fw-semibold">{{ $orden->revisor->name }}</div>
                            <div class="small text-muted">{{ $orden->revisada_at?->format('d-m-Y H:i') }}</div>
                        @else
                            <div class="text-muted">Pendiente</div>
                        @endif
                    </div>
                @endunless

                <div class="mb-3">
                    <div class="text-muted small">Recepción</div>
                    @if ($orden->receptor)
                        <div class="fw-semibold">{{ $orden->receptor->name }}</div>
                        <div class="small text-muted">{{ $orden->recibida_at?->format('d-m-Y H:i') }}</div>
                    @else
                        <div class="text-muted">Pendiente</div>
                    @endif
                </div>

                <div>
                    <div class="text-muted small">Notas</div>
                    <div>{{ $orden->notas ?: 'Sin notas' }}</div>
                </div>
            </div>
        </div>
    </div>

    {{-- Lotes recibidos --}}
    @if ($orden->lotes->isNotEmpty())
        <div class="ds-card p-0 overflow-hidden">
            <div class="p-3 border-bottom d-flex justify-content-between align-items-center">
                <div>
                    <div class="fw-bold">Lotes de esta orden</div>
                    <div class="text-muted small">Mercadería que ya ingresó al inventario.</div>
                </div>
                <a href="{{ route('movimientos.index', ['recepcion' => $orden->id]) }}" class="btn btn-sm btn-outline-secondary">
                    <i class="bi bi-clipboard-data"></i> Ver movimientos
                </a>
            </div>

            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead>
                        <tr class="text-muted small">
                            <th class="ps-3 fw-normal">Producto</th>
                            <th class="fw-normal">N° de lote</th>
                            <th class="fw-normal text-end">Ingresó</th>
                            <th class="fw-normal text-end">Stock actual</th>
                            <th class="fw-normal">Vencimiento</th>
                            <th class="fw-normal pe-3">Observación</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($orden->lotes as $lote)
                            <tr>
                                <td class="ps-3 fw-semibold">{{ $lote->producto->nombre ?? '-' }}</td>
                                <td class="text-muted">{{ $lote->numero_lote ?? '-' }}</td>
                                <td class="text-end">{{ $lote->cantidad_inicial }}</td>
                                <td class="text-end">{{ $lote->cantidad }}</td>
                                <td class="text-muted text-nowrap">{{ $lote->fecha_vencimiento ? \Carbon\Carbon::parse($lote->fecha_vencimiento)->format('d-m-Y') : 'No vence' }}</td>
                                <td class="text-muted small pe-3">{{ $lote->observacion ?: '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    {{-- Modal: rechazar --}}
    @if ($esAdmin && $orden->estado === 'en_revision')
        <div class="modal fade" id="modalRechazar" tabindex="-1" aria-labelledby="tituloRechazar" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content border-0 shadow">
                    <form action="{{ route('ordenes-compra.rechazar', $orden) }}" method="POST">
                        @csrf

                        <div class="modal-header">
                            <h5 class="modal-title fw-bold" id="tituloRechazar">
                                <i class="bi bi-x-circle text-danger me-2"></i>
                                Rechazar orden {{ $orden->codigo }}
                            </h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                        </div>

                        <div class="modal-body">
                            <p class="text-muted small">
                                La orden vuelve al comprador para que la corrija. Indica qué debe cambiar.
                            </p>

                            <label for="motivo_rechazo" class="form-label fw-semibold">
                                Motivo del rechazo <span class="text-danger">*</span>
                            </label>
                            <textarea name="motivo_rechazo" id="motivo_rechazo" rows="4" maxlength="500"
                                      class="form-control @error('motivo_rechazo') is-invalid @enderror"
                                      placeholder="Ej.: La cantidad de guantes excede el consumo mensual."
                                      required>{{ old('motivo_rechazo') }}</textarea>

                            @error('motivo_rechazo')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="modal-footer bg-light">
                            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                            <button type="submit" class="btn btn-danger">Rechazar orden</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <script>
            document.addEventListener('DOMContentLoaded', function () {
                @if ($errors->has('motivo_rechazo'))
                    bootstrap.Modal.getOrCreateInstance(document.getElementById('modalRechazar')).show();
                @endif
            });
        </script>
    @endif
</x-app-layout>