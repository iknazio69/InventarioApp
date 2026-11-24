<?php

namespace App\Http\Controllers;

use App\Models\Lote;
use App\Models\Movimiento;
use App\Models\OrdenCompra;
use Carbon\Carbon;
use Illuminate\Http\Request;

class AuditoriaController extends Controller
{
    public function index(Request $request)
    {
        [$dias, $desde] = $this->periodo($request);
        $hoy = Carbon::today();

        // ---- Movimientos del período ----
        $totalMov = Movimiento::where('created_at', '>=', $desde)->count();

        $porTipo = Movimiento::where('created_at', '>=', $desde)
            ->selectRaw('tipo, COUNT(*) as total')
            ->groupBy('tipo')
            ->pluck('total', 'tipo');

        // Movimientos con observaciones: salida sin lote, ajuste o sin motivo
        $observados = Movimiento::where('created_at', '>=', $desde)->where(function ($q) {
            $q->where(fn ($s) => $s->where('tipo', 'salida')->whereNull('lote_id'))
              ->orWhere('tipo', 'ajuste')
              ->orWhereNull('motivo')
              ->orWhere('motivo', '');
        });

        $totalObservados = (clone $observados)->count();
        $sinObservaciones = $totalMov > 0
            ? round((($totalMov - $totalObservados) / $totalMov) * 100, 1)
            : null;

        // ---- Hallazgos ----
        $hallazgosMov = (clone $observados)->with(['producto', 'user'])->latest()->limit(100)->get()->map(function ($m) {
            $conceptos = [];
            $riesgo = 'Baja';

            if ($m->tipo === 'salida' && ! $m->lote_id) {
                $conceptos[] = 'Salida sin lote asociado';
                $riesgo = 'Alta';
            }
            if ($m->tipo === 'ajuste') {
                $conceptos[] = 'Ajuste manual de inventario';
                if ($riesgo !== 'Alta') {
                    $riesgo = 'Media';
                }
            }
            if (blank($m->motivo)) {
                $conceptos[] = 'Sin motivo registrado';
            }

            return [
                'ref' => 'MOV-' . str_pad($m->id, 5, '0', STR_PAD_LEFT),
                'fecha' => $m->created_at,
                'fecha_texto' => $m->created_at->format('d-m-Y H:i'),
                'concepto' => implode(' · ', $conceptos),
                'detalle' => $m->producto->nombre ?? '-',
                'usuario' => $m->user->name ?? '-',
                'riesgo' => $riesgo,
                'url' => route('movimientos.index', [
                    'buscar' => $m->producto->nombre ?? null,
                    'desde' => $m->created_at->format('Y-m-d'),
                    'hasta' => $m->created_at->format('Y-m-d'),
                ]),
            ];
        });

        $lotesVencidosQuery = Lote::where('cantidad', '>', 0)->where('fecha_vencimiento', '<', $hoy);
        $totalLotesVencidos = (clone $lotesVencidosQuery)->count();

        $hallazgosLotes = (clone $lotesVencidosQuery)->with('producto')->orderBy('fecha_vencimiento')->limit(50)->get()->map(function ($l) {
            $vence = Carbon::parse($l->fecha_vencimiento);

            return [
                'ref' => $l->numero_lote ?? 'LOTE #' . $l->id,
                'fecha' => $vence,
                'fecha_texto' => 'Venció ' . $vence->format('d-m-Y'),
                'concepto' => 'Lote vencido con stock disponible',
                'detalle' => ($l->producto->nombre ?? '-') . ' · ' . $l->cantidad . ' unidades',
                'usuario' => 'Sistema',
                'riesgo' => 'Alta',
                'url' => route('lotes.index', ['buscar' => $l->numero_lote ?? ($l->producto->nombre ?? null)]),
            ];
        });

        $ordenesAtrasadas = OrdenCompra::with(['proveedor', 'user'])
            ->where('estado', 'enviada')
            ->where('fecha', '<', $hoy->copy()->subDays(15))
            ->get();

        $hallazgosOrdenes = $ordenesAtrasadas->map(function ($o) {
            $fecha = Carbon::parse($o->fecha);

            return [
                'ref' => 'OC-' . str_pad($o->id, 4, '0', STR_PAD_LEFT),
                'fecha' => $fecha,
                'fecha_texto' => 'Orden del ' . $fecha->format('d-m-Y'),
                'concepto' => 'Orden enviada sin recepción (más de 15 días)',
                'detalle' => $o->proveedor->nombre ?? '-',
                'usuario' => $o->user->name ?? '-',
                'riesgo' => 'Media',
                'url' => route('ordenes-compra.show', $o),
            ];
        });

        $prioridad = ['Alta' => 3, 'Media' => 2, 'Baja' => 1];

        $todos = $hallazgosMov->concat($hallazgosLotes)->concat($hallazgosOrdenes)
            ->sort(fn ($a, $b) => [$prioridad[$b['riesgo']], $b['fecha']->timestamp] <=> [$prioridad[$a['riesgo']], $a['fecha']->timestamp])
            ->values();

        $mostrandoTodos = $request->boolean('todos');
        $visibles = $todos->take($mostrandoTodos ? 50 : 8);

        $altaMov = Movimiento::where('created_at', '>=', $desde)->where('tipo', 'salida')->whereNull('lote_id')->count();
        $totalAlta = $altaMov + $totalLotesVencidos;
        $totalHallazgos = $totalObservados + $totalLotesVencidos + $ordenesAtrasadas->count();

        // ---- Órdenes de compra ----
        $ordenesEnviadas = OrdenCompra::where('estado', 'enviada')->count();
        $ordenesBorrador = OrdenCompra::where('estado', 'borrador')->count();

        // ---- Gráfico: unidades que entran y salen por día ----
        $porDia = Movimiento::where('created_at', '>=', $desde)
            ->whereIn('tipo', ['entrada', 'salida'])
            ->selectRaw('DATE(created_at) as dia, tipo, SUM(cantidad) as total')
            ->groupByRaw('DATE(created_at), tipo')
            ->get()
            ->mapWithKeys(fn ($r) => [$r->dia . '|' . $r->tipo => (int) $r->total]);

        $etiquetas = [];
        $entradas = [];
        $salidas = [];

        for ($i = 0; $i < $dias; $i++) {
            $fecha = $desde->copy()->addDays($i);
            $clave = $fecha->format('Y-m-d');
            $etiquetas[] = $fecha->format('d-m');
            $entradas[] = $porDia->get($clave . '|entrada', 0);
            $salidas[] = $porDia->get($clave . '|salida', 0);
        }

        // ---- Gráfico de dona: estado de los lotes ----
        $limiteVencer = $hoy->copy()->addDays(30);

        $distribucion = [
            ['label' => 'Vigentes', 'color' => '#16A34A', 'total' => Lote::where('cantidad', '>', 0)->where('fecha_vencimiento', '>', $limiteVencer)->count()],
            ['label' => 'Por vencer', 'color' => '#D97706', 'total' => Lote::where('cantidad', '>', 0)->whereBetween('fecha_vencimiento', [$hoy, $limiteVencer])->count()],
            ['label' => 'Vencidos', 'color' => '#DC2626', 'total' => $totalLotesVencidos],
            ['label' => 'Agotados', 'color' => '#64748B', 'total' => Lote::where('cantidad', '<=', 0)->count()],
        ];
        $totalLotes = array_sum(array_column($distribucion, 'total'));

        return view('auditoria.index', compact(
            'dias', 'hoy', 'totalMov', 'porTipo', 'totalObservados', 'sinObservaciones',
            'visibles', 'totalHallazgos', 'totalAlta', 'mostrandoTodos',
            'ordenesEnviadas', 'ordenesBorrador',
            'etiquetas', 'entradas', 'salidas', 'distribucion', 'totalLotes'
        ));
    }

    public function exportar(Request $request)
    {
        [, $desde] = $this->periodo($request);

        $nombre = 'auditoria_movimientos_' . Carbon::today()->format('Y-m-d') . '.csv';

        return response()->streamDownload(function () use ($desde) {
            $salida = fopen('php://output', 'w');
            fwrite($salida, "\xEF\xBB\xBF"); 

            fputcsv($salida, ['Código', 'Fecha', 'Hora', 'Producto', 'Categoría', 'Lote', 'Tipo', 'Cantidad', 'Usuario', 'Rol', 'Motivo'], ';');

            Movimiento::with(['producto.categoria', 'lote', 'user.roles'])
                ->where('created_at', '>=', $desde)
                ->orderBy('id')
                ->chunk(500, function ($movimientos) use ($salida) {
                    foreach ($movimientos as $m) {
                        fputcsv($salida, [
                            'MOV-' . str_pad($m->id, 5, '0', STR_PAD_LEFT),
                            $m->created_at->format('d-m-Y'),
                            $m->created_at->format('H:i'),
                            $m->producto->nombre ?? '',
                            $m->producto->categoria->nombre ?? '',
                            $m->lote->numero_lote ?? '',
                            ucfirst($m->tipo),
                            $m->cantidad,
                            $m->user->name ?? '',
                            $m->user?->getRoleNames()->first() ?? '',
                            $m->motivo ?? '',
                        ], ';');
                    }
                });

            fclose($salida);
        }, $nombre, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function periodo(Request $request): array
    {
        $dias = (int) $request->input('dias', 30);

        if (! in_array($dias, [7, 30, 90])) {
            $dias = 30;
        }

        return [$dias, Carbon::today()->subDays($dias - 1)];
    }
}