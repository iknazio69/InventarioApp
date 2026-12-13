<x-app-layout>
    <x-slot name="header">Órdenes de compra</x-slot>

    @php
        $datosItems = $orden->items->mapWithKeys(fn ($i) => [$i->id => [
            'producto' => $i->producto->nombre ?? '-',
            'unidad' => $i->producto->unidad_medida ?? '',
            'ordenado' => (int) $i->cantidad,
            'recibido' => $i->recibido,
            'vence' => (bool) ($i->producto->requiere_vencimiento ?? true),
        ]]);
        $totalItems = $orden->items->count();
        $conLote = $orden->items->filter(fn ($i) => $i->lotes->isNotEmpty())->count();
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

    <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-start gap-3 mb-3">
        <div>
            <div class="small fw-bold text-primary text-uppercase mb-1" style="letter-spacing:.08em;">Recepción de mercadería</div>
            <h4 class="fw-bold mb-1">Orden {{ $orden->codigo }}</h4>
            <p class="text-muted small mb-0">
                Proveedor: <strong>{{ $orden->proveedor->nombre ?? 'Sin proveedor' }}</strong>.
                Registra un lote por cada producto que llegó y luego finaliza la recepción.
            </p>
        </div>

        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('ordenes-compra.show', $orden) }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i> Volver a la orden
            </a>
            <button type="button" class="btn btn-success" data-bs-toggle="modal" data-bs-target="#modalFinalizar" @disabled($lotesRegistrados === 0)>
                <i class="bi bi-check2-circle me-1"></i> Finalizar recepción
            </button>
        </div>
    </div>

    {{-- Avance --}}
    <div class="row g-3 mb-3">
        @foreach ([
            ['Productos con lote registrado', $conLote . ' de ' . $totalItems, '#16A34A', '#DCFCE7', 'bi-check-circle'],
            ['Lotes registrados', $lotesRegistrados, '#2563EB', '#DBEAFE', 'bi-box-seam'],
        ] as [$titulo, $valor, $color, $bg, $icono])
            <div class="col-12 col-md-6">
                <div class="ds-card p-3 d-flex justify-content-between align-items-center h-100">
                    <div>
                        <div class="text-muted small">{{ $titulo }}</div>
                        <div class="fs-3 fw-bold" style="color:{{ $color }};">{{ $valor }}</div>
                    </div>
                    <div class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0" style="width:44px;height:44px;background:{{ $bg }};color:{{ $color }};">
                        <i class="bi {{ $icono }} fs-5"></i>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    {{-- Productos de la orden --}}
    <div class="ds-card p-0 overflow-hidden">
        <div class="p-3 border-bottom">
            <div class="fw-bold">Productos de la orden</div>
            <div class="text-muted small">Si un producto llegó con vencimientos distintos, registra un lote por cada uno.</div>
        </div>

        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr class="text-muted small">
                        <th class="ps-3 fw-normal">Producto</th>
                        <th class="fw-normal text-end">Ordenado</th>
                        <th class="fw-normal text-end">Recibido</th>
                        <th class="fw-normal text-end pe-3">Acción</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($orden->items as $item)
                        @php
                            $r = $item->recibido;
                            $o = (int) $item->cantidad;
                            $colorRecibido = $r == 0 ? '#94A3B8' : ($r < $o ? '#B45309' : ($r > $o ? '#2563EB' : '#16A34A'));
                        @endphp
                        <tr>
                            <td class="ps-3">
                                <div class="fw-semibold">{{ $item->producto->nombre ?? 'Producto eliminado' }}</div>
                                <div class="text-muted small">
                                    {{ $item->producto->unidad_medida ?? '' }}
                                    @unless ($item->producto->requiere_vencimiento ?? true) · No vence @endunless
                                </div>
                                @foreach ($item->lotes as $lote)
                                    <span class="badge rounded-pill mt-1 me-1" style="background:#F1F5F9;color:#475569;font-weight:500;"
                                          @if ($lote->observacion) title="{{ $lote->observacion }}" @endif>
                                        {{ $lote->numero_lote }} · {{ $lote->cantidad_inicial }}
                                        @if ($lote->fecha_vencimiento) · vence {{ \Carbon\Carbon::parse($lote->fecha_vencimiento)->format('d-m-Y') }} @endif
                                        @if ($lote->observacion) <i class="bi bi-chat-left-text ms-1"></i> @endif
                                    </span>
                                @endforeach
                            </td>
                            <td class="text-end">{{ $o }}</td>
                            <td class="text-end fw-semibold" style="color:{{ $colorRecibido }};">{{ $r }}</td>
                            <td class="text-end pe-3">
                                <button type="button" class="btn btn-sm btn-ds-primary text-white btn-registrar-lote" data-item="{{ $item->id }}">
                                    <i class="bi bi-plus-lg"></i> {{ $item->lotes->isEmpty() ? 'Registrar lote' : 'Otro lote' }}
                                </button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    {{-- Panel lateral: registrar lote --}}
    <div class="offcanvas offcanvas-end" tabindex="-1" id="panelLote" aria-labelledby="tituloPanelLote"
         style="--bs-offcanvas-width: min(480px, 100vw);">

        <form action="{{ route('ordenes-compra.recepcion.lotes', $orden) }}" method="POST" class="d-flex flex-column h-100">
            @csrf
            <input type="hidden" name="orden_compra_item_id" id="rec-item" value="{{ old('orden_compra_item_id') }}">

            <div class="offcanvas-header border-bottom align-items-start p-4" style="background:#F8FAFC;">
                <div>
                    <div class="small fw-bold text-primary text-uppercase mb-1" style="letter-spacing:.08em;">Recepción {{ $orden->codigo }}</div>
                    <h4 class="fw-bold mb-1" id="tituloPanelLote">Registrar lote</h4>
                    <p class="text-muted small mb-0" id="rec-resumen">Cantidad pedida del producto.</p>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Cerrar"></button>
            </div>

            <div class="offcanvas-body p-4" style="min-height:0;">
                @if ($errors->hasAny(['orden_compra_item_id', 'cantidad', 'numero_lote', 'fecha_vencimiento', 'observacion']))
                    <div class="alert alert-danger">
                        <ul class="mb-0 ps-3">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="row g-3 mb-3">
                    <div class="col-6">
                        <label class="form-label small text-muted">Orden de compra</label>
                        <input type="text" class="form-control" value="{{ $orden->codigo }}" readonly>
                    </div>
                    <div class="col-6">
                        <label class="form-label small text-muted">Proveedor</label>
                        <input type="text" class="form-control" value="{{ $orden->proveedor->nombre ?? 'Sin proveedor' }}" readonly>
                    </div>
                    <div class="col-12">
                        <label class="form-label small text-muted">Producto</label>
                        <input type="text" class="form-control" id="rec-producto" readonly>
                    </div>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-6">
                        <label for="rec-cantidad" class="form-label fw-semibold">Cantidad recibida <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <input type="number" id="rec-cantidad" name="cantidad" class="form-control" min="1" step="1"
                                   value="{{ old('cantidad') }}" required>
                            <span class="input-group-text bg-white text-muted small" id="rec-unidad">unidades</span>
                        </div>
                    </div>
                    <div class="col-6">
                        <label for="rec-numero" class="form-label fw-semibold">N° de lote <span class="text-danger">*</span></label>
                        <input type="text" id="rec-numero" name="numero_lote" class="form-control" maxlength="255"
                               value="{{ old('numero_lote') }}" required>
                    </div>
                </div>

                <div class="mb-3">
                    <div id="rec-bloque-vence">
                        <label for="rec-vence" class="form-label fw-semibold">Fecha de vencimiento <span class="text-danger">*</span></label>
                        <input type="date" id="rec-vence" name="fecha_vencimiento" class="form-control"
                               min="{{ date('Y-m-d') }}" value="{{ old('fecha_vencimiento') }}">
                    </div>
                    <div id="rec-sin-vence" class="text-muted small d-none">
                        <i class="bi bi-info-circle me-1"></i> Este producto no tiene fecha de vencimiento.
                    </div>
                </div>

                <div class="mb-2">
                    <label for="rec-obs" class="form-label fw-semibold">
                        Observación <span class="text-danger d-none" id="rec-obs-ast">*</span>
                    </label>
                    <textarea id="rec-obs" name="observacion" rows="3" maxlength="500" class="form-control"
                              placeholder="Estado del producto, diferencias con lo pedido, etc.">{{ old('observacion') }}</textarea>
                    <div class="form-text text-warning-emphasis d-none" id="rec-obs-aviso">
                        <i class="bi bi-exclamation-triangle me-1"></i>
                        <span id="rec-obs-aviso-texto"></span>
                    </div>
                </div>
            </div>

            <div class="p-3 border-top bg-light d-flex gap-2">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="offcanvas">Cancelar</button>
                <button type="submit" class="btn btn-ds-primary text-white flex-grow-1 py-2">
                    <i class="bi bi-check-lg me-1"></i> Guardar lote
                </button>
            </div>
        </form>
    </div>

    {{-- Modal: finalizar recepción --}}
    <div class="modal fade" id="modalFinalizar" tabindex="-1" aria-labelledby="tituloFinalizar" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <form action="{{ route('ordenes-compra.recepcion.finalizar', $orden) }}" method="POST">
                    @csrf

                    <div class="modal-header">
                        <h5 class="modal-title fw-bold" id="tituloFinalizar">
                            <i class="bi bi-check2-circle text-success me-2"></i> Finalizar recepción
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                    </div>

                    <div class="modal-body">
                        <p>La orden <strong>{{ $orden->codigo }}</strong> pasará a <strong>Recibida</strong> y ya no podrás registrar más lotes en ella.</p>

                        @if ($sinLote->isNotEmpty())
                            <div class="alert alert-warning small">
                                <div class="fw-semibold mb-1">Estos productos no tienen ningún lote registrado:</div>
                                <ul class="mb-1 ps-3">
                                    @foreach ($sinLote as $p)
                                        <li>{{ $p->producto->nombre ?? '-' }} (pedidos: {{ $p->cantidad }})</li>
                                    @endforeach
                                </ul>
                                Sin lote no se podrán registrar entradas por movimiento: Si llegan después, tendrán que ingresar como lote manual.
                            </div>
                        @endif

                        <div class="alert alert-info small">
                            <i class="bi bi-info-circle me-1"></i>
                            Una vez finalizada, no se pueden agregar más lotes a esta orden. Si después llega más mercadería, regístrala como
                            <strong>lote manual</strong> e indica el código de la orden en el detalle.
                        </div>

                        <label for="observacion_recepcion" class="form-label fw-semibold">
                            Observación de cierre
                            @if ($sinLote->isNotEmpty()) <span class="text-danger">*</span> @else <span class="text-muted fw-normal">(opcional)</span> @endif
                        </label>
                        <textarea name="observacion_recepcion" id="observacion_recepcion" rows="3" maxlength="500"
                                  class="form-control @error('observacion_recepcion') is-invalid @enderror"
                                  @required($sinLote->isNotEmpty())
                                  placeholder="Ej.: recepción conforme.">{{ old('observacion_recepcion') }}</textarea>
                        @error('observacion_recepcion')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="modal-footer bg-light">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-success">Finalizar recepción</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const items = @json($datosItems);
            const panel = bootstrap.Offcanvas.getOrCreateInstance(document.getElementById('panelLote'));

            const c = {
                item: document.getElementById('rec-item'),
                producto: document.getElementById('rec-producto'),
                resumen: document.getElementById('rec-resumen'),
                unidad: document.getElementById('rec-unidad'),
                cantidad: document.getElementById('rec-cantidad'),
                numero: document.getElementById('rec-numero'),
                vence: document.getElementById('rec-vence'),
                bloqueVence: document.getElementById('rec-bloque-vence'),
                sinVence: document.getElementById('rec-sin-vence'),
                obs: document.getElementById('rec-obs'),
                obsAst: document.getElementById('rec-obs-ast'),
                obsAviso: document.getElementById('rec-obs-aviso'),
            };

            function actualizarObservacion() {
                const d = items[c.item.value];
                if (!d) return;

                const hayCantidad = c.cantidad.value !== '';
                const total = d.recibido + (hayCantidad ? Number(c.cantidad.value) : 0);
                const difiere = hayCantidad && total !== d.ordenado;

                c.obs.required = difiere;
                c.obsAst.classList.toggle('d-none', !difiere);
                c.obsAviso.classList.toggle('d-none', !difiere);

                if (difiere) {
                    document.getElementById('rec-obs-aviso-texto').textContent = total > d.ordenado
                        ? 'Con este lote el total recibido (' + total + ') supera lo pedido (' + d.ordenado + '): explica el motivo.'
                        : 'Con este lote el total recibido es ' + total + ' de ' + d.ordenado + ': explica la diferencia (por ejemplo, si el resto llega en otro lote por vencimiento).';
                }
            }

            function configurar(id, conservarValores) {
                const d = items[id];
                if (!d) return;

                c.item.value = id;
                c.producto.value = d.producto;
                c.unidad.textContent = d.unidad || 'unidades';
                c.resumen.textContent = 'Pedido: ' + d.ordenado + ' · Recibido hasta ahora: ' + d.recibido;

                c.vence.required = d.vence;
                c.bloqueVence.classList.toggle('d-none', !d.vence);
                c.sinVence.classList.toggle('d-none', d.vence);

                if (!conservarValores) {
                    // El primer lote viene con la cantidad pedida; los siguientes los escribe bodega
                    c.cantidad.value = d.recibido === 0 ? d.ordenado : '';
                    c.numero.value = '';
                    c.vence.value = '';
                    c.obs.value = '';
                }

                actualizarObservacion();
            }

            document.querySelectorAll('.btn-registrar-lote').forEach(function (boton) {
                boton.addEventListener('click', function () {
                    configurar(boton.dataset.item, false);
                    panel.show();
                });
            });

            c.cantidad.addEventListener('input', actualizarObservacion);

            @if ($errors->hasAny(['orden_compra_item_id', 'cantidad', 'numero_lote', 'fecha_vencimiento', 'observacion']) && old('orden_compra_item_id'))
                configurar(@json((string) old('orden_compra_item_id')), true);
                panel.show();
            @endif

            @if ($errors->has('observacion_recepcion'))
                bootstrap.Modal.getOrCreateInstance(document.getElementById('modalFinalizar')).show();
            @endif
        });
    </script>
</x-app-layout>