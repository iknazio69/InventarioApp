<x-app-layout>
    <x-slot name="header">Auditoría</x-slot>

    @php
        $diasEs = ['domingo', 'lunes', 'martes', 'miércoles', 'jueves', 'viernes', 'sábado'];
        $mesesEs = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
        $riesgoEstilo = [
            'Alta'  => ['bg' => '#FEE2E2', 'fg' => '#DC2626'],
            'Media' => ['bg' => '#FEF3C7', 'fg' => '#B45309'],
            'Baja'  => ['bg' => '#DBEAFE', 'fg' => '#2563EB'],
        ];
    @endphp

    {{-- Encabezado --}}
    @include('auditoria._pestanas', ['activa' => 'resumen'])
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end gap-3 mb-4">
        <div>
            <div class="small fw-bold text-primary mb-1">
                {{ ucfirst($diasEs[$hoy->dayOfWeek]) }}, {{ $hoy->day }} de {{ $mesesEs[$hoy->month - 1] }}
            </div>
            <h3 class="fw-bold mb-1">Panel de auditoría</h3>
            <p class="text-muted mb-0">
                Supervisa la integridad del inventario, revisa las excepciones y da seguimiento a los controles.
            </p>
        </div>

        <div class="d-flex flex-wrap gap-2">
            <form method="GET" action="{{ route('auditoria.index') }}">
                <div class="input-group">
                    <span class="input-group-text bg-white"><i class="bi bi-calendar3 text-muted"></i></span>
                    <select name="dias" class="form-select" onchange="this.form.submit()">
                        @foreach ([7 => 'Últimos 7 días', 30 => 'Últimos 30 días', 90 => 'Últimos 90 días'] as $valor => $texto)
                            <option value="{{ $valor }}" @selected($dias === $valor)>{{ $texto }}</option>
                        @endforeach
                    </select>
                </div>
            </form>

            <a href="{{ route('auditoria.exportar', ['dias' => $dias]) }}" class="btn btn-ds-primary text-white">
                <i class="bi bi-download me-1"></i> Exportar movimientos
            </a>
        </div>
    </div>

    {{-- Aviso de riesgo alto --}}
    @if ($totalAlta > 0)
        <div class="alert alert-warning alert-dismissible fade show d-flex align-items-start gap-2" role="alert">
            <i class="bi bi-exclamation-triangle-fill mt-1"></i>
            <div>
                <strong>
                    {{ $totalAlta }}
                    {{ $totalAlta == 1 ? 'hallazgo de riesgo alto requiere' : 'hallazgos de riesgo alto requieren' }} atención
                </strong>
                <div class="small">Incluye salidas sin lote asociado y lotes vencidos con stock disponible.</div>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
        </div>
    @endif

    {{-- Tarjetas de resumen --}}
    <div class="row g-3 mb-4">
        <div class="col-6 col-xl-3">
            <div class="ds-card h-100 p-3 p-md-4">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="text-muted small fw-semibold">Movimientos del período</div>
                        <div class="fs-3 fw-bold mt-2">{{ number_format($totalMov, 0, ',', '.') }}</div>
                        <div class="text-muted small mt-1">
                            {{ $porTipo->get('entrada', 0) }} entradas · {{ $porTipo->get('salida', 0) }} salidas · {{ $porTipo->get('ajuste', 0) }} ajustes
                        </div>
                    </div>
                    <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0" style="width:42px;height:42px;background:#DBEAFE;color:#2563EB;">
                        <i class="bi bi-arrow-left-right fs-5"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-6 col-xl-3">
            <div class="ds-card h-100 p-3 p-md-4">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="text-muted small fw-semibold">Hallazgos abiertos</div>
                        <div class="fs-3 fw-bold mt-2" style="color:#DC2626;">{{ number_format($totalHallazgos, 0, ',', '.') }}</div>
                        <div class="text-muted small mt-1">{{ $totalAlta }} de riesgo alto</div>
                    </div>
                    <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0" style="width:42px;height:42px;background:#FEE2E2;color:#DC2626;">
                        <i class="bi bi-exclamation-circle fs-5"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-6 col-xl-3">
            <div class="ds-card h-100 p-3 p-md-4">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="text-muted small fw-semibold">Órdenes por recibir</div>
                        <div class="fs-3 fw-bold mt-2" style="color:#D97706;">{{ $ordenesEnviadas }}</div>
                        <div class="text-muted small mt-1">{{ $ordenesBorrador }} en borrador</div>
                    </div>
                    <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0" style="width:42px;height:42px;background:#FEF3C7;color:#D97706;">
                        <i class="bi bi-cart-check fs-5"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-6 col-xl-3">
            <div class="ds-card h-100 p-3 p-md-4">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="text-muted small fw-semibold">Movimientos sin observaciones</div>
                        <div class="fs-3 fw-bold mt-2" style="color:#16A34A;">
                            {{ $sinObservaciones !== null ? number_format($sinObservaciones, 1, ',', '.') . '%' : '—' }}
                        </div>
                        <div class="text-muted small mt-1">
                            @if ($totalMov > 0)
                                {{ $totalMov - $totalObservados }} de {{ $totalMov }} movimientos
                            @else
                                Sin movimientos en el período
                            @endif
                        </div>
                    </div>
                    <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0" style="width:42px;height:42px;background:#DCFCE7;color:#16A34A;">
                        <i class="bi bi-shield-check fs-5"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Gráficos --}}
    <div class="row g-3 mb-4">
        <div class="col-xl-8">
            <div class="ds-card h-100 p-3 p-md-4">
                <div class="fw-bold">Flujo de inventario</div>
                <div class="text-muted small mb-3">Unidades que entran y salen por día (los ajustes no se incluyen)</div>
                <div style="height:260px;">
                    <canvas id="graficoFlujo"></canvas>
                </div>
            </div>
        </div>

        <div class="col-xl-4">
            <div class="ds-card h-100 p-3 p-md-4">
                <div class="fw-bold">Estado de los lotes</div>
                <div class="text-muted small mb-3">Situación actual del inventario</div>

                <div class="position-relative mx-auto mb-3" style="height:170px;max-width:170px;">
                    <canvas id="graficoLotes"></canvas>
                    <div class="position-absolute top-50 start-50 translate-middle text-center">
                        <div class="fs-3 fw-bold lh-1">{{ $totalLotes }}</div>
                        <div class="text-muted small">lotes</div>
                    </div>
                </div>

                @foreach ($distribucion as $d)
                    <div class="d-flex align-items-center gap-2 py-1 small">
                        <span class="rounded-circle d-inline-block" style="width:9px;height:9px;background:{{ $d['color'] }};"></span>
                        <span class="flex-grow-1 text-muted">{{ $d['label'] }}</span>
                        <span class="fw-bold">{{ $d['total'] }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    {{-- Hallazgos recientes --}}
    <div class="ds-card p-0 overflow-hidden mb-4">
        <div class="p-3 p-md-4 border-bottom d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2">
            <div>
                <div class="fw-bold">Hallazgos recientes</div>
                <div class="text-muted small">Excepciones detectadas por las reglas de control</div>
            </div>
            <span class="badge rounded-pill px-3 py-2" style="background:#F1F5F9;color:#475569;">
                {{ $totalHallazgos }} {{ $totalHallazgos == 1 ? 'hallazgo' : 'hallazgos' }}
            </span>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr class="text-muted small" style="background:#F8FAFC;">
                        <th class="ps-3 ps-md-4 py-3 fw-semibold">Referencia</th>
                        <th class="py-3 fw-semibold">Hallazgo / detalle</th>
                        <th class="py-3 fw-semibold">Registrado por</th>
                        <th class="py-3 fw-semibold">Riesgo</th>
                        <th class="py-3 pe-3 pe-md-4 fw-semibold text-end">Acción</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($visibles as $h)
                        @php $e = $riesgoEstilo[$h['riesgo']]; @endphp
                        <tr>
                            <td class="ps-3 ps-md-4 py-3">
                                <div class="fw-semibold text-nowrap" style="color:#3B82F6;">{{ $h['ref'] }}</div>
                                <div class="text-muted small text-nowrap">{{ $h['fecha_texto'] }}</div>
                            </td>
                            <td class="py-3">
                                <div class="fw-semibold">{{ $h['concepto'] }}</div>
                                <div class="text-muted small">{{ $h['detalle'] }}</div>
                            </td>
                            <td class="py-3 text-muted">{{ $h['usuario'] }}</td>
                            <td class="py-3">
                                <span class="badge rounded-pill px-3 py-2" style="background:{{ $e['bg'] }};color:{{ $e['fg'] }};">
                                    <i class="bi bi-circle-fill" style="font-size:.45rem;"></i> {{ $h['riesgo'] }}
                                </span>
                            </td>
                            <td class="py-3 pe-3 pe-md-4 text-end">
                                <a href="{{ $h['url'] }}" class="btn btn-sm btn-outline-secondary">
                                    <i class="bi bi-search me-1"></i> Revisar
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center py-5">
                                <i class="bi bi-shield-check fs-1 d-block mb-2" style="color:#16A34A;"></i>
                                <div class="fw-semibold">Sin hallazgos</div>
                                <div class="text-muted small mt-1">No se detectaron excepciones en el período seleccionado.</div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="p-3 p-md-4 border-top">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2">
                <span class="text-muted small">Mostrando {{ $visibles->count() }} de {{ $totalHallazgos }} hallazgos</span>

                @if ($mostrandoTodos)
                    <a href="{{ route('auditoria.index', ['dias' => $dias]) }}" class="small text-decoration-none">Ver menos</a>
                @elseif ($totalHallazgos > $visibles->count())
                    <a href="{{ route('auditoria.index', ['dias' => $dias, 'todos' => 1]) }}" class="small text-decoration-none">Ver todos</a>
                @endif
            </div>
            <div class="text-muted mt-2" style="font-size:.72rem;">
                Reglas de control: salida sin lote (alto) · lote vencido con stock (alto) · ajuste manual (medio) ·
                orden enviada sin recibir por más de 15 días (medio) · movimiento sin motivo (bajo).
            </div>
        </div>
    </div>

    {{-- Accesos --}}
    <div class="row g-3">
        @foreach ([
            ['route' => 'movimientos.index', 'icono' => 'bi-clipboard-data', 'titulo' => 'Historial de movimientos', 'detalle' => 'Revisa quién registró cada entrada, salida y ajuste, con fecha, lote y motivo.'],
            ['route' => 'lotes.index', 'icono' => 'bi-layers', 'titulo' => 'Estado de los lotes', 'detalle' => 'Consulta vencimientos, cantidades y el contenido de cada lote.'],
            ['route' => 'ordenes-compra.index', 'icono' => 'bi-cart-check', 'titulo' => 'Órdenes de compra', 'detalle' => 'Verifica proveedores, estados y productos solicitados.'],
        ] as $acceso)
            <div class="col-md-4">
                <a href="{{ route($acceso['route']) }}" class="ds-card p-3 d-flex align-items-center gap-3 text-decoration-none text-reset h-100">
                    <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0" style="width:42px;height:42px;background:#DBEAFE;color:#3B82F6;">
                        <i class="bi {{ $acceso['icono'] }} fs-5"></i>
                    </div>
                    <div class="flex-grow-1">
                        <div class="fw-semibold small">{{ $acceso['titulo'] }}</div>
                        <div class="text-muted" style="font-size:.75rem;">{{ $acceso['detalle'] }}</div>
                    </div>
                    <i class="bi bi-chevron-right text-muted"></i>
                </a>
            </div>
        @endforeach
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            Chart.defaults.font.family = 'Figtree';

            new Chart(document.getElementById('graficoFlujo'), {
                type: 'bar',
                data: {
                    labels: @json($etiquetas),
                    datasets: [
                        { label: 'Entradas', data: @json($entradas), backgroundColor: '#16A34A', borderRadius: 4 },
                        { label: 'Salidas', data: @json($salidas), backgroundColor: '#2563EB', borderRadius: 4 },
                    ]
                },
                options: {
                    maintainAspectRatio: false,
                    plugins: { legend: { position: 'bottom', labels: { boxWidth: 10, padding: 15 } } },
                    scales: {
                        y: { beginAtZero: true, grid: { color: '#F1F5F9' } },
                        x: { grid: { display: false } }
                    }
                }
            });

            const distribucion = @json($distribucion);

            new Chart(document.getElementById('graficoLotes'), {
                type: 'doughnut',
                data: {
                    labels: distribucion.map(d => d.label),
                    datasets: [{
                        data: distribucion.map(d => d.total),
                        backgroundColor: distribucion.map(d => d.color),
                        borderWidth: 0,
                    }]
                },
                options: {
                    maintainAspectRatio: false,
                    cutout: '68%',
                    plugins: { legend: { display: false } }
                }
            });
        });
    </script>
</x-app-layout>