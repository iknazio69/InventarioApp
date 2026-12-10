
<div class="ds-sidebar text-white">
    <div class="ds-brand">
        <div class="ds-brand-icon">
            <img src="{{ asset('images/clinica.jpg') }}" alt="Logo Clínica Dental Maró">
        </div>
        <div class="ds-brand-text">Clinica Dental<span>Maró</span></div>
    </div>

    <div class="py-2">
        <a href="{{ route('dashboard') }}" class="ds-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
            <i class="bi bi-house-door-fill"></i> Inicio
        </a>

        @role('asistente')
            <a href="{{ route('insumos.index') }}" class="ds-link {{ request()->routeIs('insumos.*') ? 'active' : '' }}">
                <i class="bi bi-box-seam"></i> Insumos disponibles
            </a>
            <a href="{{ route('solicitudes.index') }}" class="ds-link {{ request()->routeIs('solicitudes.*') ? 'active' : '' }}">
                <i class="bi bi-bag"></i> Mis solicitudes
            </a>
        @endrole

        @hasanyrole('admin|bodega|auditor')
            @php
                $pendientesSolicitudes = auth()->user()->hasAnyRole(['admin', 'bodega'])
                    ? \App\Models\Solicitud::where('estado', 'pendiente')->count()
                    : 0;
            @endphp
            <a href="{{ route('solicitudes.index') }}" class="ds-link {{ request()->routeIs('solicitudes.*') ? 'active' : '' }}">
                <i class="bi bi-bag"></i> Solicitudes
                @if ($pendientesSolicitudes > 0)
                    <span class="badge rounded-pill bg-danger ms-auto">{{ $pendientesSolicitudes }}</span>
                @endif
            </a>
        @endhasanyrole

        {{-- Auditoría: admin y auditor --}}
        @hasanyrole('admin|auditor')
            <a href="{{ route('auditoria.index') }}"
               class="ds-link {{ request()->routeIs('auditoria.index', 'auditoria.exportar') ? 'active' : '' }}">
                <i class="bi bi-shield-check"></i> Auditoría
            </a>

            <a href="{{ route('auditoria.accesos') }}"
               class="ds-link {{ request()->routeIs('auditoria.accesos*') ? 'active' : '' }}">
                <i class="bi bi-door-open"></i> Accesos
            </a>

            <a href="{{ route('auditoria.actividad') }}"
               class="ds-link {{ request()->routeIs('auditoria.actividad*') ? 'active' : '' }}">
                <i class="bi bi-clock-history"></i> Actividad
            </a>
        @endhasanyrole

        @hasanyrole('admin|bodega|comprador|auditor')
            <a href="{{ route('productos.index') }}" class="ds-link {{ request()->routeIs('productos.*') ? 'active' : '' }}">
                <i class="bi bi-box-seam-fill"></i> Productos
            </a>

            <a href="{{ route('lotes.index') }}" class="ds-link {{ request()->routeIs('lotes.*') ? 'active' : '' }}">
                <i class="bi bi-layers-fill"></i> Lotes
            </a>

            <a href="{{ route('movimientos.index') }}" class="ds-link {{ request()->routeIs('movimientos.*') ? 'active' : '' }}">
                <i class="bi bi-arrow-left-right"></i> Movimientos
            </a>

            <a href="{{ route('proveedores.index') }}" class="ds-link {{ request()->routeIs('proveedores.*') ? 'active' : '' }}">
                <i class="bi bi-truck"></i> Proveedores
            </a>

            @php
                $avisoOrdenes = 0;

                if (auth()->user()->hasRole('admin')) {
                    $avisoOrdenes = \App\Models\OrdenCompra::where('estado', 'en_revision')->count();
                } elseif (auth()->user()->hasRole('comprador')) {
                    $avisoOrdenes = \App\Models\OrdenCompra::where('estado', 'rechazada')
                        ->where('user_id', auth()->id())
                        ->count();
                }
            @endphp

            <a href="{{ route('ordenes-compra.index') }}" class="ds-link {{ request()->routeIs('ordenes-compra.*') ? 'active' : '' }}">
                <i class="bi bi-cart-check-fill"></i> Órdenes de compra

                @if ($avisoOrdenes > 0)
                    <span class="badge rounded-pill bg-danger ms-auto">{{ $avisoOrdenes }}</span>
                @endif
            </a>
        @endhasanyrole

        @role('admin')
            <a href="{{ route('usuarios.index') }}" class="ds-link {{ request()->routeIs('usuarios.*') ? 'active' : '' }}">
                <i class="bi bi-people-fill"></i> Usuarios
            </a>
        @endrole
    </div>
</div>
