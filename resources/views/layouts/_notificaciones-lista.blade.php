@forelse ($notificaciones as $n)
    @php
        $d = $n->data;
        $color = $d['color'] ?? '#3B82F6';
        $f = $n->created_at;
        $cuando = $f->isToday() ? 'Hoy ' . $f->format('H:i') : ($f->isYesterday() ? 'Ayer ' . $f->format('H:i') : $f->format('d-m-Y H:i'));
    @endphp
    <a href="{{ route('notificaciones.abrir', $n->id) }}"
       class="ds-notif d-flex gap-2 px-3 py-2 text-decoration-none text-reset border-bottom {{ $n->read_at ? '' : 'ds-notif-nueva' }}">
        <div class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0"
             style="width:36px;height:36px;background:{{ $color }}1A;color:{{ $color }};">
            <i class="bi {{ $d['icono'] ?? 'bi-bell' }}"></i>
        </div>
        <div class="flex-grow-1" style="min-width:0;">
            <div class="small fw-semibold">{{ $d['titulo'] ?? 'Aviso' }}</div>
            <div class="text-muted" style="font-size:.76rem;">{{ $d['mensaje'] ?? '' }}</div>
            <div class="text-muted" style="font-size:.68rem;">{{ $cuando }}</div>
        </div>
        @unless ($n->read_at)
            <span class="rounded-circle flex-shrink-0 mt-2" style="width:8px;height:8px;background:#3B82F6;"></span>
        @endunless
    </a>
@empty
    <div class="text-center text-muted py-4 small">
        <i class="bi bi-bell-slash fs-3 d-block mb-1"></i>
        No tienes notificaciones.
    </div>
@endforelse