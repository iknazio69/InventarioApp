<x-app-layout>
    <x-slot name="header">Solicitudes</x-slot>

    @php
        $e = \App\Models\Solicitud::ESTADOS[$solicitud->estado];
        $usuario = auth()->user();
        $esAsistente = $usuario->hasRole('asistente');
        $puedeAtender = $usuario->hasAnyRole(['admin', 'bodega']);
        $atendiendo = $solicitud->estaPendiente() && $puedeAtender;
        $mostrarEntregado = $solicitud->estado === 'atendida';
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

    @if ($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-start gap-3 mb-3">
        <div>
            <div class="d-flex align-items-center flex-wrap gap-2 mb-1">
                <h4 class="fw-bold mb-0">Solicitud {{ $solicitud->codigo }}</h4>
                <span class="badge rounded-pill px-3 py-2" style="background:{{ $e['bg'] }};color:{{ $e['color'] }};font-weight:500;">
                    <i class="bi {{ $e['icono'] }} me-1"></i> {{ $e['texto'] }}
                </span>
                @if ($solicitud->origen === 'chat')
                    <span class="badge rounded-pill px-3 py-2" style="background:#F3E8FF;color:#7E22CE;font-weight:500;">
                        <i class="bi bi-chat-dots me-1"></i> Por chat
                    </span>
                @endif
            </div>
            <p class="text-muted small mb-0">
                Pedida por {{ $solicitud->user->name ?? '-' }} el {{ $solicitud->created_at->format('d-m-Y H:i') }}
            </p>
        </div>

        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('solicitudes.index') }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i> Volver
            </a>

            @if ($esAsistente && $solicitud->estaPendiente())
                <form action="{{ route('solicitudes.cancelar', $solicitud) }}" method="POST"
                      onsubmit="return confirm('¿Cancelar esta solicitud?')">
                    @csrf
                    <button type="submit" class="btn btn-outline-danger"><i class="bi bi-x-circle me-1"></i> Cancelar solicitud</button>
                </form>
            @endif
        </div>
    </div>

    @if ($solicitud->estado === 'rechazada')
        <div class="alert alert-danger">
            <div class="fw-bold mb-1"><i class="bi bi-x-circle me-1"></i> Solicitud rechazada</div>
            <div>{{ $solicitud->respuesta }}</div>
            <div class="small mt-1">Por {{ $solicitud->atendedor->name ?? '-' }} el {{ $solicitud->atendida_at?->format('d-m-Y H:i') }}</div>
        </div>
    @elseif ($solicitud->estado === 'atendida')
        <div class="alert alert-success">
            <i class="bi bi-bag-check me-1"></i>
            Atendida por {{ $solicitud->atendedor->name ?? '-' }} el {{ $solicitud->atendida_at?->format('d-m-Y H:i') }}.
            @if ($solicitud->respuesta)
                <div class="small mt-1">Observación: {{ $solicitud->respuesta }}</div>
            @endif
        </div>
    @elseif ($solicitud->estado === 'cancelada')
        <div class="alert alert-secondary"><i class="bi bi-slash-circle me-1"></i> Esta solicitud fue cancelada.</div>
    @elseif ($esAsistente)
        <div class="alert alert-info">
            <i class="bi bi-hourglass-split me-1"></i> Bodega ya fue avisada. Te notificaremos en la campana cuando la atiendan.
        </div>
    @endif

    <div class="row g-3">
        <div class="col-lg-8">
            @if ($atendiendo)
                <form id="form-atender" action="{{ route('solicitudes.atender', $solicitud) }}" method="POST">
                    @csrf
            @endif

            <div class="ds-card p-0 overflow-hidden mb-3">
                <div class="p-3 border-bottom"><h5 class="fw-bold mb-0">Insumos solicitados</h5></div>

                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead>
                            <tr class="text-muted small">
                                <th class="ps-3 fw-normal">Insumo</th>
                                <th class="fw-normal text-end">Solicitado</th>
                                @if ($atendiendo)
                                    <th class="fw-normal text-end">Disponible</th>
                                    <th class="fw-normal">Lotes sugeridos</th>
                                    <th class="fw-normal text-end pe-3">Entregar</th>
                                @elseif ($mostrarEntregado)
                                    <th class="fw-normal text-end pe-3">Entregado</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($solicitud->items as $item)
                                @php $sug = $sugerencias[$item->id] ?? null; @endphp
                                <tr>
                                    <td class="ps-3">
                                        <div class="fw-semibold">{{ $item->producto->nombre ?? 'Insumo eliminado' }}</div>
                                        <div class="text-muted small">{{ $item->producto->unidad_medida ?? '' }}</div>
                                    </td>
                                    <td class="text-end">{{ $item->cantidad_solicitada }}</td>

                                    @if ($atendiendo)
                                        <td class="text-end {{ $sug['disponible'] < $item->cantidad_solicitada ? 'text-danger fw-semibold' : '' }}">
                                            {{ $sug['disponible'] }}
                                        </td>
                                        <td class="small">
                                            @forelse ($sug['reparto'] as $r)
                                                <div>
                                                    {{ $r['lote']->numero_lote ?? '#' . $r['lote']->id }} × {{ $r['cantidad'] }}
                                                    <span class="text-muted">
                                                        · {{ $r['lote']->fecha_vencimiento ? 'vence ' . \Carbon\Carbon::parse($r['lote']->fecha_vencimiento)->format('d-m-Y') : 'no vence' }}
                                                    </span>
                                                </div>
                                            @empty
                                                <span class="text-danger">Sin stock vigente</span>
                                            @endforelse
                                        </td>
                                        <td class="text-end pe-3" style="width:120px;">
                                            <input type="number" name="entregas[{{ $item->id }}]"
                                                   class="form-control form-control-sm text-end input-entrega"
                                                   min="0" max="{{ $item->cantidad_solicitada }}"
                                                   value="{{ old('entregas.' . $item->id, $sug['entregar']) }}"
                                                   data-solicitado="{{ $item->cantidad_solicitada }}" required>
                                        </td>
                                    @elseif ($mostrarEntregado)
                                        <td class="text-end pe-3 {{ $item->cantidad_entregada < $item->cantidad_solicitada ? 'text-warning fw-semibold' : '' }}">
                                            {{ $item->cantidad_entregada }}
                                        </td>
                                    @endif
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($atendiendo)
                    <div class="p-3 border-top">
                        <label for="obs-entrega" class="form-label fw-semibold">
                            Observación <span class="text-danger d-none" id="obs-ast">*</span>
                        </label>
                        <textarea name="observacion" id="obs-entrega" rows="2" maxlength="500" class="form-control"
                                  placeholder="Opcional si entregas todo lo pedido">{{ old('observacion') }}</textarea>
                        <div class="form-text text-warning-emphasis d-none" id="obs-aviso">
                            <i class="bi bi-exclamation-triangle me-1"></i> Entregas menos de lo pedido: explica el motivo.
                        </div>
                    </div>

                    <div class="p-3 border-top bg-light d-flex flex-wrap gap-2 justify-content-end">
                        <button type="button" class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#modalRechazar">
                            <i class="bi bi-x-circle me-1"></i> Rechazar
                        </button>
                        <button type="submit" class="btn btn-success">
                            <i class="bi bi-check2-circle me-1"></i> Atender solicitud
                        </button>
                    </div>
                @endif
            </div>

            @if ($atendiendo)
                </form>
            @endif

            @if ($solicitud->movimientos->isNotEmpty())
                <div class="ds-card p-0 overflow-hidden">
                    <div class="p-3 border-bottom">
                        <div class="fw-bold">Salidas registradas</div>
                        <div class="text-muted small">Descontadas del stock al atender la solicitud.</div>
                    </div>
                    <div class="table-responsive">
                        <table class="table align-middle mb-0">
                            <thead>
                                <tr class="text-muted small">
                                    <th class="ps-3 fw-normal">Insumo</th>
                                    <th class="fw-normal">Lote</th>
                                    <th class="fw-normal text-end pe-3">Cantidad</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($solicitud->movimientos as $m)
                                    <tr>
                                        <td class="ps-3">{{ $m->producto->nombre ?? '-' }}</td>
                                        <td class="text-muted">{{ $m->lote->numero_lote ?? '-' }}</td>
                                        <td class="text-end pe-3 fw-semibold" style="color:#2563EB;">-{{ $m->cantidad }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif
        </div>

        <div class="col-lg-4">
            <div class="ds-card p-3 p-md-4">
                <h5 class="fw-bold mb-3">Información</h5>

                <div class="mb-3">
                    <div class="text-muted small">Solicitante</div>
                    <div class="fw-semibold">{{ $solicitud->user->name ?? '-' }}</div>
                </div>

                <div class="mb-3">
                    <div class="text-muted small">Para qué atención</div>
                    <div>{{ $solicitud->motivo }}</div>
                </div>

                <div class="mb-3">
                    <div class="text-muted small">Fecha</div>
                    <div class="fw-semibold">{{ $solicitud->created_at->format('d-m-Y H:i') }}</div>
                </div>

                <div>
                    <div class="text-muted small">Atención</div>
                    @if ($solicitud->atendedor)
                        <div class="fw-semibold">{{ $solicitud->atendedor->name }}</div>
                        <div class="small text-muted">{{ $solicitud->atendida_at?->format('d-m-Y H:i') }}</div>
                    @else
                        <div class="text-muted">Pendiente</div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    @if ($atendiendo)
        <div class="modal fade" id="modalRechazar" tabindex="-1" aria-labelledby="tituloRechazar" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content border-0 shadow">
                    <form action="{{ route('solicitudes.rechazar', $solicitud) }}" method="POST">
                        @csrf

                        <div class="modal-header">
                            <h5 class="modal-title fw-bold" id="tituloRechazar">
                                <i class="bi bi-x-circle text-danger me-2"></i> Rechazar {{ $solicitud->codigo }}
                            </h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                        </div>

                        <div class="modal-body">
                            <p class="text-muted small">El asistente verá el motivo. Indica por qué no se puede atender.</p>
                            <label for="motivo_rechazo" class="form-label fw-semibold">Motivo <span class="text-danger">*</span></label>
                            <textarea name="motivo_rechazo" id="motivo_rechazo" rows="3" maxlength="500" required
                                      class="form-control @error('motivo_rechazo') is-invalid @enderror"
                                      placeholder="Ej.: no hay stock vigente; se repone el lunes.">{{ old('motivo_rechazo') }}</textarea>
                            @error('motivo_rechazo')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="modal-footer bg-light">
                            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                            <button type="submit" class="btn btn-danger">Rechazar solicitud</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const entradas = document.querySelectorAll('.input-entrega');
                const obs = document.getElementById('obs-entrega');
                const ast = document.getElementById('obs-ast');
                const aviso = document.getElementById('obs-aviso');

                function revisar() {
                    let difiere = false;
                    entradas.forEach(function (i) {
                        if (Number(i.value) !== Number(i.dataset.solicitado)) difiere = true;
                    });

                    obs.required = difiere;
                    ast.classList.toggle('d-none', !difiere);
                    aviso.classList.toggle('d-none', !difiere);
                }

                entradas.forEach(i => i.addEventListener('input', revisar));
                revisar();

                @if ($errors->has('motivo_rechazo'))
                    bootstrap.Modal.getOrCreateInstance(document.getElementById('modalRechazar')).show();
                @endif
            });
        </script>
    @endif
</x-app-layout>