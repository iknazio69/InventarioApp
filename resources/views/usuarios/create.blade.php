
<x-app-layout>
    <x-slot name="header">
        Usuarios
    </x-slot>

    <div class="py-4">

        {{-- Encabezado --}}
        <div class="mb-4">

            <div class="small fw-bold text-primary text-uppercase mt-3 mb-2">
                Gestión de usuarios
            </div>

            <h3 class="fw-bold mb-1">Nuevo usuario</h3>

            <p class="text-muted mb-0">
                Registra un usuario y asigna el rol correspondiente dentro del sistema.
            </p>
        </div>

        {{-- Errores de validación --}}
        @if ($errors->any())
            <div class="alert alert-danger alert-dismissible fade show">
                <div class="fw-semibold mb-1">
                    <i class="bi bi-exclamation-circle me-2"></i>
                    No se pudo registrar el usuario.
                </div>

                <ul class="mb-0">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>

                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        <form action="{{ route('usuarios.store') }}" method="POST">
            @csrf

            <div class="row g-4">

                {{-- Formulario --}}
                <div class="col-12 col-lg-8">
                    <div class="ds-card p-3 p-md-4">

                        <div class="d-flex align-items-center gap-3 mb-4">
                            <div class="rounded-3 d-flex align-items-center justify-content-center"
                                 style="width:46px;height:46px;background:#DBEAFE;color:#2563EB;">
                                <i class="bi bi-person-plus fs-4"></i>
                            </div>

                            <div>
                                <h5 class="fw-bold mb-1">Información del usuario</h5>
                                <p class="text-muted small mb-0">
                                    Completa los datos de acceso y asigna un rol.
                                </p>
                            </div>
                        </div>

                        {{-- Nombre --}}
                        <div class="mb-3">
                            <label for="name" class="form-label fw-semibold">
                                Nombre completo <span class="text-danger">*</span>
                            </label>

                            <input type="text"
                                   id="name"
                                   name="name"
                                   class="form-control @error('name') is-invalid @enderror"
                                   value="{{ old('name') }}"
                                   placeholder="Ingresa el nombre completo"
                                   maxlength="255"
                                   autocomplete="name"
                                   required
                                   autofocus>

                            @error('name')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        {{-- Email --}}
                        <div class="mb-3">
                            <label for="email" class="form-label fw-semibold">
                                Correo electrónico <span class="text-danger">*</span>
                            </label>

                            <input type="email"
                                   id="email"
                                   name="email"
                                   class="form-control @error('email') is-invalid @enderror"
                                   value="{{ old('email') }}"
                                   placeholder="usuario@clinica.cl"
                                   maxlength="255"
                                   autocomplete="email"
                                   required>

                            @error('email')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror

                            <div class="form-text">
                                El correo se utilizará para iniciar sesión.
                            </div>
                        </div>

                        <hr class="my-4">

                        {{-- Contraseñas --}}
                        <div class="d-flex align-items-center gap-2 mb-3">
                            <i class="bi bi-shield-lock fs-5 text-primary"></i>
                            <h6 class="fw-bold mb-0">Seguridad de la cuenta</h6>
                        </div>

                        <div class="row g-3">
                            <div class="col-12 col-md-6">
                                <label for="password" class="form-label fw-semibold">
                                    Contraseña <span class="text-danger">*</span>
                                </label>

                                <input type="password"
                                       id="password"
                                       name="password"
                                       class="form-control @error('password') is-invalid @enderror"
                                       autocomplete="new-password"
                                       required>

                                @error('password')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-12 col-md-6">
                                <label for="password_confirmation" class="form-label fw-semibold">
                                    Confirmar contraseña <span class="text-danger">*</span>
                                </label>

                                <input type="password"
                                       id="password_confirmation"
                                       name="password_confirmation"
                                       class="form-control"
                                       autocomplete="new-password"
                                       required>

                                <div id="errorConfirmacion" class="text-danger small mt-1 d-none">
                                    Las contraseñas no coinciden.
                                </div>
                            </div>
                        </div>

                        <div class="form-text mt-2">
                            Utiliza una contraseña segura que no compartas con otros usuarios.
                        </div>

                        <hr class="my-4">

                        {{-- Rol --}}
                        <div class="mb-2">
                            <label for="role" class="form-label fw-semibold">
                                Rol del usuario <span class="text-danger">*</span>
                            </label>

                            <select name="role"
                                    id="role"
                                    class="form-select @error('role') is-invalid @enderror"
                                    required>
                                <option value="">Selecciona un rol</option>

                                @foreach ($roles as $role)
                                    <option value="{{ $role->name }}"
                                        @selected(old('role') == $role->name)>
                                        {{ ucfirst($role->name) }}
                                    </option>
                                @endforeach
                            </select>

                            @error('role')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror

                            <div class="form-text">
                                Los permisos del usuario dependerán del rol asignado.
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Panel informativo --}}
                <div class="col-12 col-lg-4">

                    <div class="ds-card p-3 p-md-4 mb-3">
                        <div class="rounded-3 d-flex align-items-center justify-content-center mb-3"
                             style="width:48px;height:48px;background:#DCFCE7;color:#16A34A;">
                            <i class="bi bi-person-check fs-4"></i>
                        </div>

                        <h6 class="fw-bold">Registro de usuario</h6>

                        <p class="text-muted small mb-3">
                            Antes de guardar, verifica la información ingresada.
                        </p>

                        <div class="d-flex gap-2 align-items-start mb-3">
                            <i class="bi bi-check-circle text-success mt-1"></i>
                            <span class="small">Comprueba que el nombre sea correcto.</span>
                        </div>

                        <div class="d-flex gap-2 align-items-start mb-3">
                            <i class="bi bi-check-circle text-success mt-1"></i>
                            <span class="small">Utiliza un correo válido y único.</span>
                        </div>

                        <div class="d-flex gap-2 align-items-start">
                            <i class="bi bi-check-circle text-success mt-1"></i>
                            <span class="small">Asigna el rol según las funciones que realizará.</span>
                        </div>
                    </div>


                </div>
            </div>

            {{-- Botones --}}
            <div class="d-flex flex-column-reverse flex-sm-row justify-content-end gap-2 mt-4">
                <a href="{{ route('usuarios.index') }}"
                   class="btn btn-outline-secondary px-4">
                    Cancelar
                </a>

                <button type="submit"
                        id="btnGuardarUsuario"
                        class="btn btn-ds-primary text-white px-4">
                    <i class="bi bi-check-lg me-1"></i>
                    Guardar usuario
                </button>
            </div>
        </form>
    </div>

    {{-- Validación visual de contraseñas --}}
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const password = document.getElementById('password');
            const confirmacion = document.getElementById('password_confirmation');
            const error = document.getElementById('errorConfirmacion');
            const formulario = document.querySelector('form[action="{{ route('usuarios.store') }}"]');

            function validarConfirmacion() {
                if (!confirmacion.value) {
                    confirmacion.classList.remove('is-invalid', 'is-valid');
                    error.classList.add('d-none');
                    return true;
                }

                const coincide = password.value === confirmacion.value;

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
