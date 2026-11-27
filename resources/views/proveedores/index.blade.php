
<x-app-layout>
    <x-slot name="header">
        Proveedores
    </x-slot>

    <div class="py-4">

        {{-- Mensajes --}}
        @if (session('success'))
            <div class="alert alert-success alert-dismissible fade show">
                <i class="bi bi-check-circle me-2"></i>
                {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        @if (session('error'))
            <div class="alert alert-danger alert-dismissible fade show">
                <i class="bi bi-exclamation-circle me-2"></i>
                {{ session('error') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        {{-- Encabezado --}}
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end gap-3 mb-4">
            <div>
                <div class="small fw-bold text-primary text-uppercase mb-2">
                    Gestión de proveedores
                </div>

                <h3 class="fw-bold mb-1">Proveedores</h3>

                <p class="text-muted mb-0">
                    Administra los proveedores de los insumos y materiales dentales.
                </p>
            </div>

            @hasanyrole('admin|comprador')
                <button type="button" class="btn btn-ds-primary text-white px-3 py-2"
                        data-bs-toggle="offcanvas" data-bs-target="#panelNuevoProveedor">
                    <i class="bi bi-plus-lg me-1"></i>
                    Nuevo proveedor
                </button>
            @endhasanyrole
        </div>

        {{-- Resumen --}}
        <div class="row g-3 mb-4">
            <div class="col-12 col-sm-6 col-xl-4">
                <div class="ds-card h-100 p-3 p-md-4">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <div class="text-muted small fw-semibold">Total de proveedores</div>
                            <div class="fs-3 fw-bold mt-2">{{ number_format($proveedores->total(), 0, ',', '.') }}</div>
                            <div class="text-muted small mt-1">Proveedores registrados</div>
                        </div>

                        <div class="rounded-3 d-flex align-items-center justify-content-center"
                             style="width:44px;height:44px;background:#DBEAFE;color:#2563EB;">
                            <i class="bi bi-truck fs-5"></i>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-12 col-sm-6 col-xl-4">
                <div class="ds-card h-100 p-3 p-md-4">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <div class="text-muted small fw-semibold">Contacto registrado</div>
                            <div class="fs-3 fw-bold mt-2">
                                {{ number_format($proveedores->getCollection()->filter(fn($p) => filled($p->telefono) || filled($p->email))->count(), 0, ',', '.') }}
                            </div>
                            <div class="text-muted small mt-1">En esta página</div>
                        </div>

                        <div class="rounded-3 d-flex align-items-center justify-content-center"
                             style="width:44px;height:44px;background:#DCFCE7;color:#16A34A;">
                            <i class="bi bi-person-lines-fill fs-5"></i>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-12 col-sm-6 col-xl-4">
                <div class="ds-card h-100 p-3 p-md-4">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <div class="text-muted small fw-semibold">Datos de contacto pendientes</div>
                            <div class="fs-3 fw-bold mt-2" style="color:#D97706;">
                                {{ number_format($proveedores->getCollection()->filter(fn($p) => blank($p->telefono) && blank($p->email))->count(), 0, ',', '.') }}
                            </div>
                            <div class="text-muted small mt-1">Sin teléfono ni correo</div>
                        </div>

                        <div class="rounded-3 d-flex align-items-center justify-content-center"
                             style="width:44px;height:44px;background:#FEF3C7;color:#D97706;">
                            <i class="bi bi-exclamation-triangle fs-5"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Tabla de proveedores --}}
        <div class="ds-card p-0 overflow-hidden">

            <div class="p-3 p-md-4 border-bottom">
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2">
                    <div>
                        <h5 class="fw-bold mb-1">Listado de proveedores</h5>
                        <p class="text-muted small mb-0">Consulta y administra la información de contacto.</p>
                    </div>

                    <span class="badge rounded-pill px-3 py-2" style="background:#F1F5F9;color:#475569;">
                        {{ number_format($proveedores->total(), 0, ',', '.') }} registros
                    </span>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr class="text-muted small" style="background:#F8FAFC;">
                            <th class="ps-3 ps-md-4 py-3 fw-semibold">Proveedor</th>
                            <th class="py-3 fw-semibold">RUT</th>
                            <th class="py-3 fw-semibold">Teléfono</th>
                            <th class="py-3 fw-semibold">Correo electrónico</th>
                            <th class="py-3 fw-semibold">Dirección</th>
                            <th class="py-3 pe-3 fw-semibold text-end">Acciones</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse ($proveedores as $proveedor)
                            <tr>
                                <td class="ps-3 ps-md-4 py-3">
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0"
                                             style="width:40px;height:40px;background:#DBEAFE;color:#2563EB;">
                                            <i class="bi bi-building fs-5"></i>
                                        </div>

                                        <div>
                                            <div class="fw-semibold">{{ $proveedor->nombre }}</div>
                                            <div class="text-muted small">Proveedor de insumos</div>
                                        </div>
                                    </div>
                                </td>

                                <td class="py-3">
                                    @if ($proveedor->rut)
                                        <span class="text-nowrap">{{ $proveedor->rut }}</span>
                                    @else
                                        <span class="text-muted">No registrado</span>
                                    @endif
                                </td>

                                <td class="py-3">
                                    @if ($proveedor->telefono)
                                        <span class="text-nowrap">
                                            <i class="bi bi-telephone me-1 text-muted"></i>
                                            {{ $proveedor->telefono }}
                                        </span>
                                    @else
                                        <span class="text-muted">No registrado</span>
                                    @endif
                                </td>

                                <td class="py-3">
                                    @if ($proveedor->email)
                                        <a href="mailto:{{ $proveedor->email }}" class="text-decoration-none">
                                            <i class="bi bi-envelope me-1 text-muted"></i>
                                            {{ $proveedor->email }}
                                        </a>
                                    @else
                                        <span class="text-muted">No registrado</span>
                                    @endif
                                </td>

                                <td class="py-3" style="min-width:150px;max-width:220px;">
                                    {{ $proveedor->direccion ?: 'No registrada' }}
                                </td>

                                <td class="py-3 pe-3 text-end text-nowrap">
                                    @hasanyrole('admin|comprador')
                                        <a href="{{ route('proveedores.edit', $proveedor) }}"
                                           class="btn btn-sm btn-outline-secondary"
                                           title="Editar proveedor" aria-label="Editar proveedor">
                                            <i class="bi bi-pencil"></i>
                                        </a>

                                        <form action="{{ route('proveedores.destroy', $proveedor) }}"
                                              method="POST" class="d-inline"
                                              onsubmit="return confirm('¿Estás seguro de que deseas eliminar este proveedor?')">
                                            @csrf
                                            @method('DELETE')

                                            <button type="submit" class="btn btn-sm btn-outline-danger"
                                                    title="Eliminar proveedor" aria-label="Eliminar proveedor">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    @else
                                        <span class="badge rounded-pill" style="background:#F1F5F9;color:#64748B;">
                                            <i class="bi bi-eye me-1"></i>
                                            Solo lectura
                                        </span>
                                    @endhasanyrole
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center py-5">
                                    <i class="bi bi-truck fs-1 text-muted d-block mb-3"></i>

                                    <div class="fw-semibold">No hay proveedores registrados</div>

                                    <p class="text-muted small mt-1 mb-3">
                                        Cuando registres un proveedor, aparecerá en este listado.
                                    </p>

                                    @hasanyrole('admin|comprador')
                                        <button type="button" class="btn btn-ds-primary text-white"
                                                data-bs-toggle="offcanvas" data-bs-target="#panelNuevoProveedor">
                                            <i class="bi bi-plus-lg me-1"></i>
                                            Registrar proveedor
                                        </button>
                                    @endhasanyrole
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($proveedores->hasPages())
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 p-3 p-md-4 border-top">
                    <span class="text-muted small">
                        Mostrando
                        <strong>{{ $proveedores->firstItem() ?? 0 }}</strong>
                        a <strong>{{ $proveedores->lastItem() ?? 0 }}</strong>
                        de <strong>{{ $proveedores->total() }}</strong> proveedores
                    </span>

                    <div>{{ $proveedores->links() }}</div>
                </div>
            @endif

        </div>
    </div>

    {{-- Panel lateral: Nuevo proveedor --}}
    @hasanyrole('admin|comprador')
        <div class="offcanvas offcanvas-end" tabindex="-1" id="panelNuevoProveedor"
             aria-labelledby="tituloPanelProveedor"
             style="--bs-offcanvas-width: min(480px, 100vw);">

            <form action="{{ route('proveedores.store') }}" method="POST" class="d-flex flex-column h-100">
                @csrf

                <div class="offcanvas-header border-bottom align-items-start p-4" style="background:#F8FAFC;">
                    <div>
                        <div class="small fw-bold text-primary text-uppercase mb-1" style="letter-spacing:.08em;">
                            Nuevo proveedor
                        </div>
                        <h4 class="fw-bold mb-1" id="tituloPanelProveedor">Registrar proveedor</h4>
                        <p class="text-muted small mb-0">
                            Datos de identificación y contacto del proveedor de insumos.
                        </p>
                    </div>

                    <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Cerrar"></button>
                </div>

                <div class="offcanvas-body p-4" style="min-height:0;">
                    @if ($errors->any())
                        <div class="alert alert-danger">
                            <div class="fw-semibold mb-1">
                                <i class="bi bi-exclamation-circle me-1"></i>
                                Revisa los siguientes campos:
                            </div>
                            <ul class="mb-0 ps-3">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <div class="mb-3">
                        <label for="prov-nombre" class="form-label fw-semibold">
                            Nombre del proveedor <span class="text-danger">*</span>
                        </label>
                        <input type="text" id="prov-nombre" name="nombre"
                               class="form-control @error('nombre') is-invalid @enderror"
                               value="{{ old('nombre') }}" placeholder="Ej.: Distribuidora Dental"
                               maxlength="255" required>
                        @error('nombre')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-6">
                            <label for="prov-rut" class="form-label fw-semibold">RUT</label>
                            <input type="text" id="prov-rut" name="rut" data-formato="rut"
                                   class="form-control @error('rut') is-invalid @enderror"
                                   value="{{ old('rut') }}" placeholder="12.345.678-5" maxlength="20">
                            @error('rut')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            <div class="form-text">Con dígito verificador, con o sin puntos.</div>
                        </div>

                        <div class="col-6">
                            <label for="prov-telefono" class="form-label fw-semibold">Teléfono</label>
                            <input type="text" id="prov-telefono" name="telefono" data-formato="telefono" inputmode="tel"
                                   class="form-control @error('telefono') is-invalid @enderror"
                                   value="{{ old('telefono') }}" placeholder="+56 9 1234 5678" maxlength="30">
                            @error('telefono')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            <div class="form-text">9 dígitos: celular o fijo con código de área.</div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="prov-email" class="form-label fw-semibold">Correo electrónico</label>
                        <input type="email" id="prov-email" name="email"
                               class="form-control @error('email') is-invalid @enderror"
                               value="{{ old('email') }}" placeholder="proveedor@empresa.cl" maxlength="255">
                        @error('email')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-2">
                        <label for="prov-direccion" class="form-label fw-semibold">Dirección</label>
                        <input type="text" id="prov-direccion" name="direccion"
                               class="form-control @error('direccion') is-invalid @enderror"
                               value="{{ old('direccion') }}" placeholder="Calle, número, comuna o ciudad" maxlength="255">
                        @error('direccion')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="text-muted small mt-3">
                        <i class="bi bi-info-circle me-1"></i>
                        Los campos marcados con <span class="text-danger">*</span> son obligatorios. Añade un teléfono o correo para facilitar el contacto.
                    </div>
                </div>

                <div class="p-3 border-top bg-light d-flex gap-2">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="offcanvas">
                        Cancelar
                    </button>
                    <button type="submit" class="btn btn-ds-primary text-white flex-grow-1 py-2">
                        <i class="bi bi-check-lg me-1"></i>
                        Guardar proveedor
                    </button>
                </div>
            </form>
        </div>
    @endhasanyrole

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const panel = document.getElementById('panelNuevoProveedor');

            @if ($errors->any())
                if (panel) bootstrap.Offcanvas.getOrCreateInstance(panel).show();
            @endif
        });
    </script>
</x-app-layout>
