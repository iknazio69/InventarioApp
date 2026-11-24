
<x-app-layout>
    <x-slot name="header">
        Usuarios
    </x-slot>

    <div class="py-4">
        <div class="mb-4">
            <div class="small fw-bold text-primary text-uppercase mb-2">
                Administración del sistema
            </div>
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
                <div>
                    <h3 class="fw-bold mb-1">Usuarios del sistema</h3>
                    <p class="text-muted mb-0">
                        Administra las cuentas, los roles y los permisos de acceso.
                    </p>
                </div>

                <a href="{{ route('usuarios.create') }}" class="btn btn-ds-primary text-white px-4">
                    <i class="bi bi-person-plus me-2"></i>
                    Nuevo usuario
                </a>
            </div>
        </div>

        @if (session('success'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="bi bi-check-circle-fill me-2"></i>
                {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
            </div>
        @endif

        @if (session('error'))
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="bi bi-exclamation-circle-fill me-2"></i>
                {{ session('error') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
            </div>
        @endif

        <div class="row g-3 mb-4">
            <div class="col-12 col-md-4">
                <div class="ds-card p-3 h-100">
                    <div class="d-flex align-items-center gap-3">
                        <div class="rounded-3 bg-primary bg-opacity-10 text-primary p-3">
                            <i class="bi bi-people fs-4"></i>
                        </div>
                        <div>
                            <div class="text-muted small">Usuarios registrados</div>
                            <div class="fs-4 fw-bold">{{ $users->total() }}</div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-12 col-md-4">
                <div class="ds-card p-3 h-100">
                    <div class="d-flex align-items-center gap-3">
                        <div class="rounded-3 bg-success bg-opacity-10 text-success p-3">
                            <i class="bi bi-shield-check fs-4"></i>
                        </div>
                        <div>
                            <div class="text-muted small">Roles asignados</div>
                            <div class="fs-4 fw-bold">
                                {{ $users->getCollection()->filter(fn($user) => $user->roles->isNotEmpty())->count() }}
                            </div>
                            <div class="text-muted small">En esta página</div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-12 col-md-4">
                <div class="ds-card p-3 h-100">
                    <div class="d-flex align-items-center gap-3">
                        <div class="rounded-3 bg-warning bg-opacity-10 text-warning p-3">
                            <i class="bi bi-person-gear fs-4"></i>
                        </div>
                        <div>
                            <div class="text-muted small">Tu cuenta</div>
                            <div class="fs-6 fw-bold">Sesión actual</div>
                            <div class="text-muted small">{{ auth()->user()->name }}</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="ds-card p-3 p-md-4">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-3">
                <div>
                    <h5 class="fw-bold mb-1">Listado de usuarios</h5>
                    <p class="text-muted small mb-0">
                        Consulta los datos y administra las cuentas registradas.
                    </p>
                </div>

                <span class="badge rounded-pill bg-light text-dark border align-self-start">
                    {{ $users->firstItem() ?? 0 }}–{{ $users->lastItem() ?? 0 }}
                    de {{ $users->total() }} usuarios
                </span>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="py-3">Usuario</th>
                            <th class="py-3">Correo electrónico</th>
                            <th class="py-3">Rol asignado</th>
                            <th class="py-3 text-end">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($users as $user)
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-3">
                                        <div class="rounded-circle bg-primary bg-opacity-10 text-primary d-flex align-items-center justify-content-center fw-bold"
                                             style="width: 42px; height: 42px; min-width: 42px;">
                                            {{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}
                                        </div>
                                        <div>
                                            <div class="fw-semibold">{{ $user->name }}</div>
                                            @if ($user->id === auth()->id())
                                                <span class="badge bg-info bg-opacity-10 text-info border border-info-subtle">
                                                    Tu cuenta
                                                </span>
                                            @endif
                                        </div>
                                    </div>
                                </td>

                                <td>
                                    <span class="text-break">{{ $user->email }}</span>
                                </td>

                                <td>
                                    @forelse ($user->roles as $role)
                                        <span class="badge rounded-pill bg-primary bg-opacity-10 text-primary border border-primary-subtle me-1 mb-1">
                                            <i class="bi bi-shield-check me-1"></i>
                                            {{ ucfirst($role->name) }}
                                        </span>
                                    @empty
                                        <span class="badge rounded-pill bg-secondary bg-opacity-10 text-secondary border">
                                            Sin rol asignado
                                        </span>
                                    @endforelse
                                </td>

                                <td class="text-end">
                                    <div class="d-inline-flex flex-wrap justify-content-end gap-2">
                                        <a href="{{ route('usuarios.edit', $user) }}"
                                           class="btn btn-sm btn-outline-secondary"
                                           title="Editar usuario">
                                            <i class="bi bi-pencil-square me-1"></i>
                                            Editar
                                        </a>

                                        @if ($user->id !== auth()->id())
                                            <form action="{{ route('usuarios.destroy', $user) }}"
                                                  method="POST"
                                                  class="d-inline"
                                                  onsubmit="return confirm('¿Estás seguro de que deseas eliminar al usuario {{ addslashes($user->name) }}? Esta acción no se puede deshacer.')">
                                                @csrf
                                                @method('DELETE')

                                                <button type="submit" class="btn btn-sm btn-outline-danger">
                                                    <i class="bi bi-trash me-1"></i>
                                                    Eliminar
                                                </button>
                                            </form>
                                        @else
                                            <button type="button"
                                                    class="btn btn-sm btn-outline-secondary"
                                                    disabled
                                                    title="No puedes eliminar tu propia cuenta">
                                                <i class="bi bi-lock me-1"></i>
                                                Eliminar
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="text-center py-5">
                                    <i class="bi bi-people fs-1 text-muted d-block mb-3"></i>
                                    <h6 class="fw-bold">No hay usuarios registrados</h6>
                                    <p class="text-muted small mb-3">
                                        Puedes comenzar creando una nueva cuenta para el sistema.
                                    </p>
                                    <a href="{{ route('usuarios.create') }}" class="btn btn-ds-primary text-white">
                                        <i class="bi bi-person-plus me-2"></i>
                                        Crear usuario
                                    </a>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($users->hasPages())
                <div class="border-top mt-3 pt-3">
                    {{ $users->links() }}
                </div>
            @endif
        </div>

    </div>
</x-app-layout>
