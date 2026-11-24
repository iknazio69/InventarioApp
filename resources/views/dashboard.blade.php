<x-app-layout>
    <x-slot name="header">
        Dashboard
    </x-slot>

    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="ds-card p-3 d-flex justify-content-between align-items-center">
                <div>
                    <div class="text-muted small mb-1">Productos bajo stock mínimo</div>
                    <div class="fs-2 fw-bold" style="color:#DC2626">{{ $productosBajoStock->count() }}</div>
                </div>
                <div class="rounded-circle d-flex align-items-center justify-content-center" style="width:52px;height:52px;background:#FEE2E2;">
                    <i class="bi bi-exclamation-triangle-fill fs-4" style="color:#DC2626"></i>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="ds-card p-3 d-flex justify-content-between align-items-center">
                <div>
                    <div class="text-muted small mb-1">Lotes por vencer (30 días)</div>
                    <div class="fs-2 fw-bold" style="color:#D97706">{{ $lotesPorVencer->count() }}</div>
                </div>
                <div class="rounded-circle d-flex align-items-center justify-content-center" style="width:52px;height:52px;background:#FEF3C7;">
                    <i class="bi bi-clock-fill fs-4" style="color:#D97706"></i>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="ds-card p-3 d-flex justify-content-between align-items-center">
                <div>
                    <div class="text-muted small mb-1">Lotes vencidos</div>
                    <div class="fs-2 fw-bold" style="color:#334155">{{ $lotesVencidos->count() }}</div>
                </div>
                <div class="rounded-circle d-flex align-items-center justify-content-center" style="width:52px;height:52px;background:#E2E8F0;">
                    <i class="bi bi-x-octagon-fill fs-4" style="color:#334155"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-lg-8">
            <div class="ds-card p-3">
                <h6 class="fw-semibold mb-3">Movimientos de los últimos 7 días</h6>
                <canvas id="graficoMovimientos" height="85"></canvas>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="ds-card p-3">
                <h6 class="fw-semibold mb-3">Tipos de movimiento (30 días)</h6>
                <canvas id="graficoTipos" height="85"></canvas>
            </div>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-lg-6">
            <div class="ds-card p-3">
                <h6 class="fw-semibold mb-3">
                    <i class="bi bi-exclamation-triangle-fill text-danger me-1"></i>
                    Productos bajo stock mínimo
                </h6>
                @if ($productosBajoStock->isEmpty())
                    <p class="text-muted small mb-0">Todos los productos tienen stock suficiente.</p>
                @else
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0">
                            <thead>
                                <tr class="text-muted small">
                                    <th class="fw-normal">Producto</th>
                                    <th class="fw-normal text-end">Stock actual</th>
                                    <th class="fw-normal text-end">Mínimo</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($productosBajoStock as $producto)
                                    <tr>
                                        <td>{{ $producto->nombre }}</td>
                                        <td class="text-end">
                                            <span class="badge rounded-pill ds-badge-danger">{{ $producto->lotes_sum_cantidad ?? 0 }}</span>
                                        </td>
                                        <td class="text-end text-muted">{{ $producto->stock_minimo }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>

        <div class="col-lg-6">
            <div class="ds-card p-3">
                <h6 class="fw-semibold mb-3">
                    <i class="bi bi-clock-fill text-warning me-1"></i>
                    Lotes próximos a vencer
                </h6>
                @if ($lotesPorVencer->isEmpty())
                    <p class="text-muted small mb-0">No hay lotes por vencer en los próximos 30 días.</p>
                @else
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0">
                            <thead>
                                <tr class="text-muted small">
                                    <th class="fw-normal">Producto</th>
                                    <th class="fw-normal text-end">Vence</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($lotesPorVencer as $lote)
                                    <tr>
                                        <td>{{ $lote->producto->nombre }}</td>
                                        <td class="text-end">
                                            <span class="badge rounded-pill ds-badge-warn">{{ \Carbon\Carbon::parse($lote->fecha_vencimiento)->format('d-m-Y') }}</span>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>

        @if ($lotesVencidos->isNotEmpty())
        <div class="col-12">
            <div class="ds-card p-3">
                <h6 class="fw-semibold mb-3">
                    <i class="bi bi-x-octagon-fill text-dark me-1"></i>
                    Lotes vencidos
                </h6>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead>
                            <tr class="text-muted small">
                                <th class="fw-normal">Producto</th>
                                <th class="fw-normal">N° Lote</th>
                                <th class="fw-normal text-end">Cantidad</th>
                                <th class="fw-normal text-end">Venció</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($lotesVencidos as $lote)
                                <tr>
                                    <td>{{ $lote->producto->nombre }}</td>
                                    <td class="text-muted">{{ $lote->numero_lote ?? '-' }}</td>
                                    <td class="text-end">{{ $lote->cantidad }}</td>
                                    <td class="text-end">
                                        <span class="badge rounded-pill" style="background:#E2E8F0;color:#334155;">
                                            {{ \Carbon\Carbon::parse($lote->fecha_vencimiento)->format('d-m-Y') }}
                                        </span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        @endif
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            Chart.defaults.font.family = 'Figtree';

            new Chart(document.getElementById('graficoMovimientos'), {
                type: 'line',
                data: {
                    labels: @json($etiquetasDias),
                    datasets: [{
                        label: 'Movimientos',
                        data: @json($movimientosPorDia),
                        borderColor: '#3B82F6',
                        backgroundColor: 'rgba(59,130,246,0.12)',
                        fill: true,
                        tension: 0.35,
                        pointBackgroundColor: '#3B82F6',
                        pointRadius: 4,
                    }]
                },
                options: {
                    plugins: { legend: { display: false } },
                    scales: {
                        y: { beginAtZero: true, ticks: { stepSize: 1 }, grid: { color: '#F1F5F9' } },
                        x: { grid: { display: false } }
                    }
                }
            });

            const tipos = @json($tiposMovimiento);
            const labels = Object.keys(tipos).map(t => t.charAt(0).toUpperCase() + t.slice(1));
            const data = Object.values(tipos);

            new Chart(document.getElementById('graficoTipos'), {
                type: 'doughnut',
                data: {
                    labels: labels.length ? labels : ['Sin datos'],
                    datasets: [{
                        data: data.length ? data : [1],
                        backgroundColor: ['#3B82F6', '#14B8A6', '#F59E0B', '#EF4444'],
                        borderWidth: 0,
                    }]
                },
                options: {
                    cutout: '65%',
                    plugins: { legend: { position: 'bottom', labels: { boxWidth: 10, padding: 15 } } }
                }
            });
        });
    </script>
</x-app-layout>