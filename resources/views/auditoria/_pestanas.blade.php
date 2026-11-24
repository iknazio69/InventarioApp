<div class="d-inline-flex flex-wrap p-1 mb-3 gap-1 rounded-3" style="background:#E2E8F0;">
    @foreach ([
        'resumen' => ['Resumen', 'bi-speedometer2', 'auditoria.index'],
        'accesos' => ['Accesos', 'bi-door-open', 'auditoria.accesos'],
        'actividad' => ['Actividad', 'bi-clock-history', 'auditoria.actividad'],
    ] as $clave => [$texto, $icono, $ruta])
        <a href="{{ route($ruta) }}" class="btn btn-sm {{ $activa === $clave ? 'btn-light shadow-sm fw-semibold' : 'text-muted' }}">
            <i class="bi {{ $icono }}"></i> {{ $texto }}
        </a>
    @endforeach
</div>