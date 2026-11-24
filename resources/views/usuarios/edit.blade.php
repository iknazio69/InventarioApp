
<x-app-layout>
    <x-slot name="header">
        Usuarios
    </x-slot>

    <div class="py-4">
        <div class="mb-4">

            <div class="small fw-bold text-primary text-uppercase mt-3 mb-2">
                Administración del sistema
            </div>

            <h3 class="fw-bold mb-1">Editar usuario</h3>
            <p class="text-muted mb-0">
                Modifica los datos de la cuenta y administra su rol de acceso.
            </p>
        </div>

        @if ($errors->any())
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <div class="fw-semibold mb-1">
                    <i class="bi bi-exclamation-circle-fill me-2"></i>
                    No se pudieron guardar los cambios.
                </div>

                <ul class="mb-0">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>

                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
            </div>
        @endif

        <form action="{{ route('usuarios.update', $user) }}" method="POST" id="formEditarUsuario">
            @csrf
            @method('PUT')

            <div class="row g-4">
                <div class="col-12 col-lg-8">
                    <div class="ds-card p-3 p-md-4">
                        <div class="d-flex align-items-center gap-3 mb-4">
                            <div class="rounded-3 bg-primary bg-opacity-10 text-primary p-3">
                                <i class="bi bi-person-gear fs-4"></i>
                            </div>
                            <div>
                                <h5 class="fw-bold mb-1">Información de la cuenta</h5>
                                <p class="text-muted small mb-0">
                                    Actualiza los datos del usuario seleccionado.
                                </p>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="name" class="form-label fw-semibold">Nombre completo</label>
                            <input
                                type="text"
                                id="name"
                                name="name"
                                class="form-control @error('name') is-invalid @enderror"
                                value="{{ old('name', $user->name) }}"
                                placeholder="Ej. Juan Pérez"
                                maxlength="255"
                                autocomplete="name"
                                required
                            >
                            @error('name')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label for="email" class="form-label fw-semibold">Correo electrónico</label>
                            <input
                                type="email"
                                id="email"
                                name="email"
                                class="form-control @error('email') is-invalid @enderror"
                                value="{{ old('email', $user->email) }}"
                                placeholder="usuario@clinica.com"
                                maxlength="255"
                                autocomplete="email"
                                required
                            >
                            @error('email')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            <div class="form-text">
                                El correo se utiliza para identificar al usuario al iniciar sesión.
                            </div>
                        </div>

                        <hr class="my-4">

                        <div class="d-flex align-items-center gap-2 mb-3">
                            <i class="bi bi-shield-lock text-primary fs-5"></i>
                            <h6 class="fw-bold mb-0">Cambiar contraseña</h6>
                        </div>

                        <div class="alert alert-light border small">
                            <i class="bi bi-info-circle me-2 text-primary"></i>
                            Si no deseas cambiar la contraseña actual, deja ambos campos vacíos.
                        </div>

                        <div class="row g-3">
                            <div class="col-12 col-md-6">
                                <label for="password" class="form-label fw-semibold">Nueva contraseña</label>
                                <input
                                    type="password"
                                    id="password"
                                    name="password"
                                    class="form-control @error('password') is-invalid @enderror"
                                    autocomplete="new-password"
                                    placeholder="Nueva contraseña"
                                >
                                @error('password')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-12 col-md-6">
                                <label for="password_confirmation" class="form-label fw-semibold">
                                    Confirmar contraseña
                                </label>
                                <input
                                    type="password"
                                    id="password_confirmation"
                                    name="password_confirmation"
                                    class="form-control"
                                    autocomplete="new-password"
                                    placeholder="Repite la contraseña"
                                >
                                <div id="errorConfirmacion" class="text-danger small mt-1 d-none">
                                    Las contraseñas no coinciden.
                                </div>
                            </div>
                        </div>

                        <hr class="my-4">

                        <div class="d-flex align-items-center gap-2 mb-3">
                            <i class="bi bi-person-badge text-primary fs-5"></i>
                            <h6 class="fw-bold mb-0">Permisos de acceso</h6>
                        </div>

                        <div class="mb-2">
                            <label for="role" class="form-label fw-semibold">Rol del usuario</label>
                            <select
                                name="role"
                                id="role"
                                class="form-select @error('role') is-invalid @enderror"
                                required
                            >
                                <option value="">Selecciona un rol</option>
                                @foreach ($roles as $role)
                                    <option
                                        value="{{ $role->name }}"
                                        {{ old('role', $user->getRoleNames()->first()) === $role->name ? 'selected' : '' }}
                                    >
                                        {{ ucfirst($role->name) }}
                                    </option>
                                @endforeach
                            </select>
                            @error('role')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            <div class="form-text">
                                El rol determina las funciones y secciones a las que podrá acceder.
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-12 col-lg-4">
                    <div class="ds-card p-3 p-md-4 mb-3">
                        <div class="d-flex align-items-center gap-2 mb-3">
                            <i class="bi bi-person-vcard fs-5 text-primary"></i>
                            <h6 class="fw-bold mb-0">Usuario seleccionado</h6>
                        </div>

                        <div class="text-center py-3">
                            <div
                                class="rounded-circle bg-primary bg-opacity-10 text-primary d-flex align-items-center justify-content-center fw-bold mx-auto mb-3"
                                style="width: 76px; height: 76px; font-size: 1.8rem;"
                            >
                                {{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}
                            </div>

                            <h6 class="fw-bold mb-1">{{ $user->name }}</h6>
                            <p class="text-muted small text-break mb-2">{{ $user->email }}</p>

                            @if ($user->id === auth()->id())
                                <span class="badge bg-info bg-opacity-10 text-info border border-info-subtle">
                                    <i class="bi bi-person-check me-1"></i>
                                    Tu cuenta
                                </span>
                            @else
                                <span class="badge bg-light text-dark border">
                                    ID: {{ $user->id }}
                                </span>
                            @endif
                        </div>

                        <hr>

                        <div class="small text-muted">
                            <div class="d-flex justify-content-between gap-2 mb-2">
                                <span>Rol actual</span>
                                <span class="fw-semibold text-dark text-end">
                                    {{ $user->getRoleNames()->map(fn($role) => ucfirst($role))->join(', ') ?: 'Sin rol' }}
                                </span>
                            </div>

                            <div class="d-flex justify-content-between gap-2">
                                <span>Estado</span>
                                <span class="text-success fw-semibold">
                                    <i class="bi bi-check-circle me-1"></i>
                                    Registrado
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="d-flex flex-column-reverse flex-sm-row justify-content-end gap-2 mt-4">
                <a href="{{ route('usuarios.index') }}" class="btn btn-outline-secondary px-4">
                    <i class="bi bi-x-lg me-1"></i>
                    Cancelar
                </a>

                <button type="submit" id="btnActualizarUsuario" class="btn btn-ds-primary text-white px-4">
                    <i class="bi bi-check-lg me-1"></i>
                    Guardar cambios
                </button>
            </div>
        </form>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const password = document.getElementById('password');
            const confirmacion = document.getElementById('password_confirmation');
            const error = document.getElementById('errorConfirmacion');
            const formulario = document.getElementById('formEditarUsuario');

            function validarConfirmacion() {
                if (!password.value && !confirmacion.value) {
                    confirmacion.classList.remove('is-invalid', 'is-valid');
                    error.classList.add('d-none');
                    return true;
                }

                const coincide = password.value === confirmacion.value && password.value.length > 0;

                confirmacion.classList.toggle('is-invalid', !coincide);
                confirmacion.classList.toggle('is-valid', coincide);
                error.classList.toggle('d-none', coincide);

                return coincide;
            }

            password.addEventListener('input', validarConfirmacion);
            confirmacion.addEventListener('input', validarConfirmacion);

            formulario.addEventListener('submit', function (event) {
                if (!validarConfirmacion()) {
                    event.preventDefault();
                    confirmacion.focus();
                }
            });
        });
    </script>
</x-app-layout>
