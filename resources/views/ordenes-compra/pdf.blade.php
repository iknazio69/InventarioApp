<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Orden de compra {{ $orden->codigo }}</title>
    <style>
        @page { margin: 30px 34px; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1E293B; }
        table { width: 100%; border-collapse: collapse; }
        .cabecera td { background: #1E3A8A; color: #FFFFFF; padding: 14px 16px; }
        .clinica { font-size: 17px; font-weight: bold; }
        .sub { font-size: 10px; color: #BFDBFE; margin-top: 3px; }
        .codigo { font-size: 17px; font-weight: bold; }
        .der { text-align: right; }
        .caja { border: 1px solid #E2E8F0; padding: 10px 12px; vertical-align: top; }
        .etiqueta { font-size: 9px; color: #64748B; text-transform: uppercase; margin-bottom: 4px; }
        .nombre { font-size: 12px; font-weight: bold; margin-bottom: 3px; }
        .items th { background: #F1F5F9; color: #475569; font-size: 10px; text-align: left; padding: 8px; border-bottom: 1px solid #CBD5E1; }
        .items td { padding: 8px; border-bottom: 1px solid #E2E8F0; }
        .num { text-align: right; }
        .total td { font-weight: bold; font-size: 13px; padding: 10px 8px; border-top: 2px solid #1E3A8A; }
        .notas { margin-top: 14px; border: 1px solid #E2E8F0; padding: 10px 12px; }
        .firma { padding-top: 46px; text-align: center; }
        .linea { border-top: 1px solid #94A3B8; padding-top: 5px; margin: 0 24px; }
    </style>
</head>
<body>

    <table class="cabecera">
        <tr>
            <td>
                <div class="clinica">Clínica Dental Maró</div>
                <div class="sub">Orden de compra de insumos</div>
            </td>
            <td class="der">
                <div class="codigo">{{ $orden->codigo }}</div>
                <div class="sub">Fecha: {{ \Carbon\Carbon::parse($orden->fecha)->format('d-m-Y') }}</div>
            </td>
        </tr>
    </table>

    <br>

    <table>
        <tr>
            <td class="caja" width="49%">
                <div class="etiqueta">Proveedor</div>
                <div class="nombre">{{ $orden->proveedor->nombre ?? 'Sin proveedor' }}</div>
                @if ($orden->proveedor?->rut) <div>RUT: {{ $orden->proveedor->rut }}</div> @endif
                @if ($orden->proveedor?->telefono) <div>Teléfono: {{ $orden->proveedor->telefono }}</div> @endif
                @if ($orden->proveedor?->email) <div>Correo: {{ $orden->proveedor->email }}</div> @endif
                @if ($orden->proveedor?->direccion) <div>Dirección: {{ $orden->proveedor->direccion }}</div> @endif
            </td>
            <td width="2%"></td>
            <td class="caja" width="49%">
                <div class="etiqueta">Datos de la orden</div>
                <div>Código: <strong>{{ $orden->codigo }}</strong></div>
                <div>Fecha: {{ \Carbon\Carbon::parse($orden->fecha)->format('d-m-Y') }}</div>
                <div>Elaborada por: {{ $orden->user->name ?? '-' }}</div>
                <div>Aprobada por: {{ $orden->revisor->name ?? '-' }}</div>
            </td>
        </tr>
    </table>

    <br>

    <table class="items">
        <thead>
            <tr>
                <th>Producto</th>
                <th>Unidad</th>
                <th class="num">Cantidad</th>
                <th class="num">Precio unitario</th>
                <th class="num">Subtotal</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($orden->items as $item)
                <tr>
                    <td>{{ $item->producto->nombre ?? 'Producto eliminado' }}</td>
                    <td>{{ $item->producto->unidad_medida ?? '' }}</td>
                    <td class="num">{{ $item->cantidad }}</td>
                    <td class="num">{{ $item->precio_unitario !== null ? '$' . number_format($item->precio_unitario, 0, ',', '.') : '-' }}</td>
                    <td class="num">{{ $item->precio_unitario !== null ? '$' . number_format($item->precio_unitario * $item->cantidad, 0, ',', '.') : '-' }}</td>
                </tr>
            @endforeach

            @if ($orden->items->contains(fn ($i) => $i->precio_unitario !== null))
                <tr class="total">
                    <td colspan="4" class="num">Total</td>
                    <td class="num">{{ '$' . number_format($orden->total, 0, ',', '.') }}</td>
                </tr>
            @endif
        </tbody>
    </table>

    @if ($orden->notas)
        <div class="notas">
            <div class="etiqueta">Notas</div>
            {{ $orden->notas }}
        </div>
    @endif

    <table>
        <tr>
            <td class="firma">
                <div class="linea">
                    <strong>{{ $orden->user->name ?? '-' }}</strong><br>
                    Elaborada por · {{ $orden->created_at->format('d-m-Y') }}
                </div>
            </td>
            <td class="firma">
                <div class="linea">
                    <strong>{{ $orden->revisor->name ?? '-' }}</strong><br>
                    Aprobada por · {{ $orden->revisada_at?->format('d-m-Y H:i') }}
                </div>
            </td>
        </tr>
    </table>

</body>
</html>