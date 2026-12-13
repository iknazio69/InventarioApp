<x-app-layout>
    <x-slot name="header">Inicio</x-slot>

    @php
        $diasEs = ['domingo', 'lunes', 'martes', 'miércoles', 'jueves', 'viernes', 'sábado'];
        $mesesEs = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
        $nombre = \Illuminate\Support\Str::of(auth()->user()->name)->before(' ');

        $kpis = [
            ['Productos activos', $productos->count(), 'bi-box-seam', '#1D4ED8', '#3B82F6', route('productos.index'),
                'En ' . $porCategoria->count() . ($porCategoria->count() == 1 ? ' categoría' : ' categorías')],
            ['Unidades en stock', number_format($unidadesTotales, 0, ',', '.'), 'bi-boxes', '#0F766E', '#14B8A6', route('lotes.index'),
                $lotesConStock . ($lotesConStock == 1 ? ' lote con stock' : ' lotes con stock')],
            ['Bajo el mínimo', $bajoMinimo->count(), 'bi-exclamation-triangle', '#B45309', '#D97706', route('productos.index'),
                $sinStock . ' sin stock'],
            ['Lotes por vencer', $lotesPorVencer->count(), 'bi-clock-history', '#C2410C', '#EA580C', route('lotes.index'),
                'En los próximos 30 días'],
            ['Lotes vencidos', $lotesVencidos->count(), 'bi-x-octagon', '#B91C1C', '#DC2626', route('lotes.index'),
                'Con stock disponible'],
            ['Movimientos hoy', $movHoy, 'bi-arrow-left-right', '#6D28D9', '#8B5CF6', route('movimientos.index'),
                'Ayer: ' . $movAyer],
        ];

        $paleta = ['#3B82F6', '#14B8A6', '#8B5CF6', '#F59E0B', '#EC4899', '#22C55E', '#94A3B8'];
    @endphp

    <style>
        .dash-hero {
            position: relative; overflow: hidden; color: #fff; border-radius: 20px; padding: 1.5rem 1.75rem;
            background: linear-gradient(120deg, #2563EB 0%, #0EA5A4 100%);
            box-shadow: 0 14px 32px -18px #2563EB;
        }
        .dash-hero::before, .dash-hero::after {
            content: ''; position: absolute; border-radius: 50%; background: rgba(255, 255, 255, .09); pointer-events: none;
        }
        .dash-hero::before { width: 260px; height: 260px; right: -60px; top: -110px; }
        .dash-hero::after { width: 160px; height: 160px; right: 150px; bottom: -90px; }

        .dash-kpi {
            display: block; position: relative; overflow: hidden; height: 100%; padding: 1rem 1.1rem;
            border-radius: 16px; color: #fff; text-decoration: none;
            background: linear-gradient(135deg, var(--c1), var(--c2));
            box-shadow: 0 10px 22px -14px var(--c1);
            transition: transform .15s ease, box-shadow .15s ease;
        }
        .dash-kpi:hover { color: #fff; transform: translateY(-2px); box-shadow: 0 14px 26px -12px var(--c1); }
        .dash-kpi-fondo { position: absolute; right: -6px; bottom: -14px; font-size: 4.6rem; opacity: .16; }
        .dash-kpi-titulo { font-size: .78rem; font-weight: 600; opacity: .92; }
        .dash-kpi-valor { font-size: 2rem; font-weight: 700; line-height: 1.15; margin: .15rem 0; }
        .dash-kpi-pie { font-size: .72rem; opacity: .88; }

        .dash-icono { width: 36px; height: 36px; border-radius: 10px; display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0; }
        .dash-rango .btn { --bs-btn-padding-y: .2rem; --bs-btn-padding-x: .65rem; font-size: .75rem; }
    </style>

    {{-- Portada --}}
    <div class="dash-hero mb-4">
        <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3 position-relative" style="z-index:1;">
            <div>
                <div class="small fw-semibold" style="opacity:.85;">
                    {{ ucfirst($diasEs[$hoy->dayOfWeek]) }}, {{ $hoy->day }} de {{ $mesesEs[$hoy->month - 1] }}
                </div>
                <h3 class="fw-bold mb-1">{{ $saludo }}, {{ $nombre }}</h3>
                <p class="mb-0" style="opacity:.92;">
                    @if ($alertas === 0)
                        <i class="bi bi-check-circle me-1"></i> Todo en orden: no hay productos bajo el mínimo ni lotes por vencer.
                    @else
                        <i class="bi bi-bell me-1"></i>
                        Hay <strong>{{ $alertas }}</strong> {{ $alertas == 1 ? 'alerta' : 'alertas' }} del inventario que requieren tu atención.
                    @endif
                </p>
            </div>

            <div class="d-flex flex-wrap gap-2">
                @hasanyrole('admin|bodega')
                    <a href="{{ route('movimientos.index') }}" class="btn btn-light">
                        <i class="bi bi-arrow-left-right me-1"></i> Movimientos
                    </a>
                    <a href="{{ route('lotes.create') }}" class="btn btn-outline-light">
                        <i class="bi bi-plus-lg me-1"></i> Nuevo lote manual
                    </a>
                @endhasanyrole

                @hasanyrole('admin|comprador')
                    <a href="{{ route('ordenes-compra.index') }}" class="btn btn-outline-light">
                        <i class="bi bi-cart-check me-1"></i> Órdenes de compra
                    </a>
                @endhasanyrole
            </div>
        </div>
    </div>

    {{-- Indicadores --}}
    <div class="row g-3 mb-4">
        @foreach ($kpis as [$titulo, $valor, $icono, $c1, $c2, $url, $pie])
            <div class="col-6 col-md-4 col-xl-2">
                <a href="{{ $url }}" class="dash-kpi" style="--c1:{{ $c1 }};--c2:{{ $c2 }};">
                    <i class="bi {{ $icono }} dash-kpi-fondo"></i>
                    <div class="dash-kpi-titulo">{{ $titulo }}</div>
                    <div class="dash-kpi-valor">{{ $valor }}</div>
                    <div class="dash-kpi-pie">{{ $pie }}</div>
                </a>
            </div>
        @endforeach
    </div>

    {{-- Flujo y estado de lotes --}}
    <div class="row g-3 mb-3">
        <div class="col-xl-8">
            <div class="ds-card h-100 p-3 p-md-4">
                <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
                    <div>
                        <div class="fw-bold">Flujo de inventario</div>
                        <div class="text-muted small">Unidades que entran y salen por día (sin ajustes)</div>
                    </div>

                    <div class="btn-group dash-rango" role="group" aria-label="Rango de días">
                        <button type="button" class="btn btn-outline-secondary" data-rango="7">7 días</button>
                        <button type="button" class="btn btn-outline-secondary active" data-rango="14">14 días</button>
                        <button type="button" class="btn btn-outline-secondary" data-rango="30">30 días</button>
                    </div>
                </div>

                <div style="height:290px;">
                    <canvas id="graficoFlujo" role="img" aria-label="Entradas y salidas por día"></canvas>
                </div>
            </div>
        </div>

        <div class="col-xl-4">
            <div class="ds-card h-100 p-3 p-md-4">
                <div class="fw-bold">Estado de los lotes</div>
                <div class="text-muted small mb-3">Situación actual del inventario</div>

                <div class="position-relative mx-auto mb-3" style="height:190px;max-width:190px;">
                    <canvas id="graficoLotes" role="img" aria-label="Distribución de lotes por estado"></canvas>
                    <div class="position-absolute top-50 start-50 translate-middle text-center">
                        <div class="fs-2 fw-bold lh-1">{{ $totalLotes }}</div>
                        <div class="text-muted small">lotes</div>
                    </div>
                </div>

                @foreach ($distribucion as $d)
                    <div class="d-flex align-items-center gap-2 py-1 small">
                        <span class="rounded-circle d-inline-block" style="width:10px;height:10px;background:{{ $d['color'] }};"></span>
                        <span class="flex-grow-1 text-muted">{{ $d['label'] }}</span>
                        <span class="fw-bold">{{ $d['total'] }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    {{-- Top salidas y stock por categoría --}}
    <div class="row g-3 mb-4">
        <div class="col-lg-6">
            <div class="ds-card h-100 p-3 p-md-4">
                <div class="fw-bold">Productos con más salidas</div>
                <div class="text-muted small mb-3">Unidades retiradas en los últimos 30 días</div>

                @if ($topSalidas->isEmpty())
                    <div class="text-center text-muted py-5">
                        <i class="bi bi-graph-down fs-1 d-block mb-2"></i>
                        Aún no hay salidas en este período.
                    </div>
                @else
                    <div style="height:250px;">
                        <canvas id="graficoTop" role="img" aria-label="Productos con más salidas"></canvas>
                    </div>
                @endif
            </div>
        </div>

        <div class="col-lg-6">
            <div class="ds-card h-100 p-3 p-md-4">
                <div class="fw-bold">Stock por categoría</div>
                <div class="text-muted small mb-3">Unidades disponibles en cada categoría</div>

                @if (array_sum($catValores) === 0)
                    <div class="text-center text-muted py-5">
                        <i class="bi bi-boxes fs-1 d-block mb-2"></i>
                        No hay stock registrado.
                    </div>
                @else
                    <div style="height:250px;">
                        <canvas id="graficoCategorias" role="img" aria-label="Stock por categoría"></canvas>
                    </div>
                @endif
            </div>
        </div>
    </div>

    {{-- Requiere atención --}}
    <div class="d-flex align-items-center gap-2 mb-3">
        <i class="bi bi-bell-fill" style="color:#D97706;"></i>
        <h5 class="fw-bold mb-0">Requiere atención</h5>
    </div>

    <div class="row g-3 mb-4">
        {{-- Bajo el mínimo --}}
        <div class="col-lg-4">
            <div class="ds-card p-0 h-100 overflow-hidden d-flex flex-column">
                <div class="p-3 border-bottom d-flex justify-content-between align-items-center">
                    <div class="d-flex align-items-center gap-2">
                        <span class="dash-icono" style="background:#FEF3C7;color:#B45309;"><i class="bi bi-exclamation-triangle"></i></span>
                        <span class="fw-bold">Bajo el mínimo</span>
                    </div>
                    <span class="badge rounded-pill" style="background:#FEF3C7;color:#B45309;">{{ $bajoMinimo->count() }}</span>
                </div>

                <div class="p-3 flex-grow-1">
                    @forelse ($bajoMinimo->take(6) as $p)
                        @php
                            $s = (int) ($p->lotes_sum_cantidad ?? 0);
                            $pct = $p->stock_minimo > 0 ? min(100, (int) round($s / $p->stock_minimo * 100)) : 0;
                            $col = $s === 0 ? '#DC2626' : '#D97706';
                        @endphp
                        <div class="mb-3">
                            <div class="d-flex justify-content-between small">
                                <span class="fw-semibold text-truncate pe-2">{{ $p->nombre }}</span>
                                <span class="text-muted text-nowrap">{{ $s }} / {{ $p->stock_minimo }}</span>
                            </div>
                            <div class="progress" style="height:7px;">
                                <div class="progress-bar" style="width:{{ max($pct, 3) }}%;background:{{ $col }};"></div>
                            </div>
                        </div>
                    @empty
                        <div class="text-center text-muted py-4">
                            <i class="bi bi-check-circle fs-1 d-block mb-2" style="color:#16A34A;"></i>
                            Todos los productos están sobre su mínimo.
                        </div>
                    @endforelse
                </div>

                <a href="{{ route('productos.index') }}" class="d-block text-center small py-2 text-decoration-none border-top">Ver productos</a>
            </div>
        </div>

        {{-- Por vencer --}}
        <div class="col-lg-4">
            <div class="ds-card p-0 h-100 overflow-hidden d-flex flex-column">
                <div class="p-3 border-bottom d-flex justify-content-between align-items-center">
                    <div class="d-flex align-items-center gap-2">
                        <span class="dash-icono" style="background:#FFEDD5;color:#C2410C;"><i class="bi bi-clock-history"></i></span>
                        <span class="fw-bold">Por vencer (30 días)</span>
                    </div>
                    <span class="badge rounded-pill" style="background:#FFEDD5;color:#C2410C;">{{ $lotesPorVencer->count() }}</span>
                </div>

                <div class="flex-grow-1">
                    @forelse ($lotesPorVencer->take(6) as $l)
                        @php
                            $dias = (int) $hoy->diffInDays(\Carbon\Carbon::parse($l->fecha_vencimiento));
                            $col = $dias <= 7 ? '#DC2626' : '#D97706';
                        @endphp
                        <div class="d-flex justify-content-between align-items-center px-3 py-2 border-bottom">
                            <div style="min-width:0;">
                                <div class="small fw-semibold text-truncate">{{ $l->producto->nombre ?? '-' }}</div>
                                <div class="text-muted" style="font-size:.72rem;">
                                    Lote {{ $l->numero_lote ?? '#' . $l->id }} · {{ $l->cantidad }} u.
                                </div>
                            </div>
                            <span class="badge rounded-pill ms-2 flex-shrink-0" style="background:{{ $col }}1A;color:{{ $col }};">
                                {{ $dias }} {{ $dias == 1 ? 'día' : 'días' }}
                            </span>
                        </div>
                    @empty
                        <div class="text-center text-muted py-4 px-3">
                            <i class="bi bi-check-circle fs-1 d-block mb-2" style="color:#16A34A;"></i>
                            Ningún lote vence en los próximos 30 días.
                        </div>
                    @endforelse
                </div>

                <a href="{{ route('lotes.index') }}" class="d-block text-center small py-2 text-decoration-none border-top">Ver lotes</a>
            </div>
        </div>

        {{-- Vencidos --}}
        <div class="col-lg-4">
            <div class="ds-card p-0 h-100 overflow-hidden d-flex flex-column">
                <div class="p-3 border-bottom d-flex justify-content-between align-items-center">
                    <div class="d-flex align-items-center gap-2">
                        <span class="dash-icono" style="background:#FEE2E2;color:#B91C1C;"><i class="bi bi-x-octagon"></i></span>
                        <span class="fw-bold">Lotes vencidos</span>
                    </div>
                    <span class="badge rounded-pill" style="background:#FEE2E2;color:#B91C1C;">{{ $lotesVencidos->count() }}</span>
                </div>

                <div class="flex-grow-1">
                    @forelse ($lotesVencidos->take(6) as $l)
                        @php $atraso = (int) \Carbon\Carbon::parse($l->fecha_vencimiento)->diffInDays($hoy); @endphp
                        <div class="d-flex justify-content-between align-items-center px-3 py-2 border-bottom">
                            <div style="min-width:0;">
                                <div class="small fw-semibold text-truncate">{{ $l->producto->nombre ?? '-' }}</div>
                                <div class="text-muted" style="font-size:.72rem;">
                                    Lote {{ $l->numero_lote ?? '#' . $l->id }} · {{ $l->cantidad }} u.
                                </div>
                            </div>
                            <span class="badge rounded-pill ms-2 flex-shrink-0" style="background:#FEE2E2;color:#B91C1C;">
                                hace {{ $atraso }} {{ $atraso == 1 ? 'día' : 'días' }}
                            </span>
                        </div>
                    @empty
                        <div class="text-center text-muted py-4 px-3">
                            <i class="bi bi-check-circle fs-1 d-block mb-2" style="color:#16A34A;"></i>
                            No hay lotes vencidos con stock.
                        </div>
                    @endforelse
                </div>

                <a href="{{ route('lotes.index') }}" class="d-block text-center small py-2 text-decoration-none border-top">Ver lotes</a>
            </div>
        </div>
    </div>

    {{-- Actividad reciente y pendientes --}}
    <div class="row g-3">
        <div class="col-lg-{{ count($pendientes) ? 7 : 12 }}">
            <div class="ds-card p-0 overflow-hidden h-100">
                <div class="p-3 border-bottom d-flex justify-content-between align-items-center">
                    <div>
                        <div class="fw-bold">Actividad reciente</div>
                        <div class="text-muted small">Últimos movimientos de inventario</div>
                    </div>
                    <a href="{{ route('movimientos.index') }}" class="small text-decoration-none">Ver todos</a>
                </div>

                @forelse ($recientes as $m)
                    @php
                        $cfg = [
                            'entrada' => ['#16A34A', '#DCFCE7', 'bi-arrow-down-circle', 'Entrada de'],
                            'salida' => ['#2563EB', '#DBEAFE', 'bi-arrow-up-circle', 'Salida de'],
                            'ajuste' => ['#B45309', '#FEF3C7', 'bi-sliders', 'Ajuste a'],
                        ][$m->tipo] ?? ['#475569', '#F1F5F9', 'bi-circle', ucfirst($m->tipo)];
                    @endphp
                    <div class="d-flex align-items-center gap-3 px-3 py-2 border-bottom">
                        <span class="dash-icono" style="background:{{ $cfg[1] }};color:{{ $cfg[0] }};">
                            <i class="bi {{ $cfg[2] }}"></i>
                        </span>
                        <div class="flex-grow-1" style="min-width:0;">
                            <div class="small fw-semibold text-truncate">
                                {{ $cfg[3] }} {{ $m->cantidad }} · {{ $m->producto->nombre ?? 'Producto eliminado' }}
                            </div>
                            <div class="text-muted" style="font-size:.72rem;">
                                {{ $m->user->name ?? 'Usuario eliminado' }} · {{ $m->created_at->format('d-m-Y H:i') }}
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="text-center text-muted py-5">
                        <i class="bi bi-clock-history fs-1 d-block mb-2"></i>
                        Aún no hay movimientos registrados.
                    </div>
                @endforelse
            </div>
        </div>

        @if (count($pendientes))
            <div class="col-lg-5">
                <div class="ds-card p-3 p-md-4 h-100">
                    <div class="fw-bold">Tus pendientes</div>
                    <div class="text-muted small mb-3">Lo que está esperando acción</div>

                    <div class="d-flex flex-column gap-2">
                        @foreach ($pendientes as $p)
                            <a href="{{ $p['url'] }}" class="d-flex align-items-center gap-3 p-2 rounded-3 text-decoration-none text-reset border">
                                <span class="dash-icono" style="background:{{ $p['color'] }}1A;color:{{ $p['color'] }};">
                                    <i class="bi {{ $p['icono'] }}"></i>
                                </span>
                                <span class="flex-grow-1 small fw-semibold">{{ $p['titulo'] }}</span>
                                <span class="fs-5 fw-bold" style="color:{{ $p['valor'] > 0 ? $p['color'] : '#94A3B8' }};">{{ $p['valor'] }}</span>
                                <i class="bi bi-chevron-right text-muted"></i>
                            </a>
                        @endforeach
                    </div>
                </div>
            </div>
        @endif
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            // Si el layout no carga Chart.js, se carga aquí
            function conChart(llamar) {
                if (window.Chart) return llamar();
                var s = document.createElement('script');
                s.src = 'https://cdn.jsdelivr.net/npm/chart.js@4';
                s.onload = llamar;
                document.head.appendChild(s);
            }

            conChart(function () {
                Chart.defaults.font.family = 'Figtree, system-ui, sans-serif';
                Chart.defaults.color = '#64748B';
                Chart.defaults.plugins.legend.labels.usePointStyle = true;
                Chart.defaults.plugins.legend.labels.boxWidth = 8;
                Chart.defaults.plugins.tooltip.backgroundColor = '#0F172A';
                Chart.defaults.plugins.tooltip.padding = 10;
                Chart.defaults.plugins.tooltip.cornerRadius = 8;

                var rejilla = { color: '#F1F5F9' };

                // ---- Flujo de inventario (con selector de días) ----
                var etiquetas = @json($etiquetas);
                var entradas = @json($entradas);
                var salidas = @json($salidas);

                var ctx = document.getElementById('graficoFlujo').getContext('2d');

                function degradado(color) {
                    var g = ctx.createLinearGradient(0, 0, 0, 290);
                    g.addColorStop(0, color + '55');
                    g.addColorStop(1, color + '00');
                    return g;
                }

                var flujo = new Chart(ctx, {
                    type: 'line',
                    data: {
                        labels: [],
                        datasets: [
                            { label: 'Entradas', data: [], borderColor: '#16A34A', backgroundColor: degradado('#16A34A'), fill: true, tension: .4, pointRadius: 0, pointHoverRadius: 5, borderWidth: 2.5 },
                            { label: 'Salidas', data: [], borderColor: '#2563EB', backgroundColor: degradado('#2563EB'), fill: true, tension: .4, pointRadius: 0, pointHoverRadius: 5, borderWidth: 2.5 }
                        ]
                    },
                    options: {
                        maintainAspectRatio: false,
                        interaction: { mode: 'index', intersect: false },
                        plugins: { legend: { position: 'bottom' } },
                        scales: {
                            y: { beginAtZero: true, grid: rejilla, border: { display: false }, ticks: { precision: 0 } },
                            x: { grid: { display: false }, ticks: { maxRotation: 0, autoSkip: true } }
                        }
                    }
                });

                function rango(n) {
                    flujo.data.labels = etiquetas.slice(-n);
                    flujo.data.datasets[0].data = entradas.slice(-n);
                    flujo.data.datasets[1].data = salidas.slice(-n);
                    flujo.update();
                }

                document.querySelectorAll('[data-rango]').forEach(function (b) {
                    b.addEventListener('click', function () {
                        document.querySelectorAll('[data-rango]').forEach(function (x) { x.classList.remove('active'); });
                        b.classList.add('active');
                        rango(Number(b.dataset.rango));
                    });
                });

                rango(14);

                // ---- Estado de los lotes ----
                var distribucion = @json($distribucion);

                new Chart(document.getElementById('graficoLotes'), {
                    type: 'doughnut',
                    data: {
                        labels: distribucion.map(function (d) { return d.label; }),
                        datasets: [{
                            data: distribucion.map(function (d) { return d.total; }),
                            backgroundColor: distribucion.map(function (d) { return d.color; }),
                            borderWidth: 3, borderColor: '#fff', hoverOffset: 6
                        }]
                    },
                    options: { maintainAspectRatio: false, cutout: '70%', plugins: { legend: { display: false } } }
                });

                // ---- Productos con más salidas ----
                var elTop = document.getElementById('graficoTop');

                if (elTop) {
                    new Chart(elTop, {
                        type: 'bar',
                        data: {
                            labels: @json($topSalidas->map(fn ($t) => $t->producto->nombre ?? 'Producto eliminado')->values()),
                            datasets: [{
                                label: 'Unidades',
                                data: @json($topSalidas->map(fn ($t) => (int) $t->unidades)->values()),
                                backgroundColor: ['#2563EB', '#3B82F6', '#60A5FA', '#93C5FD', '#BFDBFE'],
                                borderRadius: 8, borderSkipped: false, barThickness: 22
                            }]
                        },
                        options: {
                            indexAxis: 'y',
                            maintainAspectRatio: false,
                            plugins: { legend: { display: false } },
                            scales: {
                                x: { beginAtZero: true, grid: rejilla, border: { display: false }, ticks: { precision: 0 } },
                                y: { grid: { display: false } }
                            }
                        }
                    });
                }

                // ---- Stock por categoría ----
                var elCat = document.getElementById('graficoCategorias');

                if (elCat) {
                    var paleta = @json($paleta);
                    var valoresCat = @json($catValores);

                    new Chart(elCat, {
                        type: 'bar',
                        data: {
                            labels: @json($catEtiquetas),
                            datasets: [{
                                label: 'Unidades en stock',
                                data: valoresCat,
                                backgroundColor: valoresCat.map(function (_, i) { return paleta[i % paleta.length]; }),
                                borderRadius: 8, borderSkipped: false, maxBarThickness: 46
                            }]
                        },
                        options: {
                            maintainAspectRatio: false,
                            plugins: { legend: { display: false } },
                            scales: {
                                y: { beginAtZero: true, grid: rejilla, border: { display: false }, ticks: { precision: 0 } },
                                x: { grid: { display: false } }
                            }
                        }
                    });
                }
            });
        });
    </script>
</x-app-layout>