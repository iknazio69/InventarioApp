<x-app-layout>
    <x-slot name="header">Mi perfil</x-slot>

    @php
        $rol = $user->getRoleNames()->first();
        $inicial = strtoupper(mb_substr($user->name, 0, 1));

        $coloresRol = [
            'admin' => ['#EDE9FE', '#6D28D9'],
            'bodega' => ['#DBEAFE', '#1D4ED8'],
            'comprador' => ['#CCFBF1', '#0F766E'],
            'auditor' => ['#FEF3C7', '#B45309'],
            'asistente' => ['#FCE7F3', '#BE185D'],
        ];
        [$bgRol, $fgRol] = $coloresRol[$rol] ?? ['#F1F5F9', '#475569'];

        $permisos = [
            'admin' => [
                'Gestiona usuarios y roles',
                'Aprueba o rechaza órdenes de compra',
                'Atiende solicitudes de insumos',
                'Accede a todos los módulos y a la auditoría',
            ],
            'bodega' => [
                'Recibe órdenes de compra y registra lotes',
                'Registra salidas y ajustes de stock',
                'Atiende las solicitudes de insumos',
                'Gestiona productos y categorías',
            ],
            'comprador' => [
                'Crea y edita órdenes de compra',
                'Envía las órdenes a revisión y al proveedor',
                'Gestiona proveedores',
            ],
            'auditor' => [
                'Consulta todos los módulos en modo lectura',
                'Revisa accesos y actividad del sistema',
                'Exporta registros de auditoría',
            ],
            'asistente' => [
                'Consulta los insumos disponibles',
                'Pide insumos a bodega, por formulario o chat',
                'Sigue el estado de sus solicitudes',
            ],
        ];

        $actual = $accesos->first();
        $anterior = $accesos->get(1);
    @endphp

    <div class="mb-4">
        <h4 class="fw-bold mb-1">Mi perfil</h4>
        <p class="text-muted small mb-0">Administra tus datos personales y tu contraseña.</p>
    </div>

    @if (session('status') === 'profile-updated')
        <div class="alert alert-success alert-dismissible fade show">
            <i class="bi bi-check-circle me-1"></i> Tus datos se guardaron correctamente.
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if (session('status') === 'password-updated')
        <div class="alert alert-success alert-dismissible fade show">
            <i class="bi bi-shield-check me-1"></i> Tu contraseña se actualizó correctamente.
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="row g-3">

        {{-- Resumen --}}
        <div class="col-lg-4">
            <div class="ds-card p-0 overflow-hidden mb-3">
                <div style="height:92px;background:linear-gradient(120deg,#2563EB,#0EA5A4);"></div>

                <div class="px-4 pb-4 text-center">
                    <div class="rounded-circle d-flex align-items-center justify-content-center text-white fw-bold mx-auto"
                         style="width:88px;height:88px;margin-top:-44px;border:4px solid #fff;font-size:2rem;background:linear-gradient(135deg,#3B82F6,#14B8A6);">
                        {{ $inicial }}
                    </div>

                    <h5 class="fw-bold mt-3 mb-1">{{ $user->name }}</h5>
                    <div class="text-muted small mb-2" style="overflow-wrap:anywhere;">{{ $user->email }}</div>

                    @if ($rol)
                        <span class="badge rounded-pill px-3 py-2" style="background:{{ $bgRol }};color:{{ $fgRol }};font-weight:600;">
                            {{ ucfirst($rol) }}
                        </span>
                    @endif

                    <hr>

                    <div class="d-flex justify-content-between small mb-2">
                        <span class="text-muted">Miembro desde</span>
                        <span class="fw-semibold">{{ $user->created_at?->format('d-m-Y') ?? '-' }}</span>
                    </div>

                    <div class="d-flex justify-content-between small mb-2">
                        <span class="text-muted">Sesión iniciada</span>
                        <span class="fw-semibold">{{ $actual ? $actual->created_at->format('d-m-Y H:i') : '-' }}</span>
                    </div>

                    <div class="d-flex justify-content-between small">
                        <span class="text-muted">Acceso anterior</span>
                        <span class="fw-semibold">{{ $anterior ? $anterior->created_at->format('d-m-Y H:i') : '-' }}</span>
                    </div>
                </div>
            </div>

            @if ($rol && isset($permisos[$rol]))
                <div class="ds-card p-3 p-md-4">
                    <div class="fw-bold mb-1">Qué puedes hacer</div>
                    <div class="text-muted small mb-3">Según tu rol de {{ $rol }}</div>

                    @foreach ($permisos[$rol] as $permiso)
                        <div class="d-flex gap-2 mb-2 small">
                            <i class="bi bi-check-circle-fill mt-1" style="color:#16A34A;"></i>
                            <span>{{ $permiso }}</span>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="col-lg-8">

            {{-- Datos personales --}}
            <div class="ds-card p-0 mb-3">
                <form method="post" action="{{ route('profile.update') }}">
                    @csrf
                    @method('patch')

                    <div class="p-3 border-bottom d-flex align-items-center gap-3">
                        <div class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0"
                             style="width:44px;height:44px;background:#DBEAFE;color:#3B82F6;">
                            <i class="bi bi-person fs-5"></i>
                        </div>
                        <div>
                            <h5 class="fw-bold mb-1">Datos personales</h5>
                            <p class="text-muted small mb-0">Tu nombre y el correo con el que inicias sesión.</p>
                        </div>
                    </div>

                    <div class="p-3 p-md-4">
                        <div class="row g-3">
                            <div class="col-12 col-md-6">
                                <label for="name" class="form-label fw-semibold">Nombre *</label>
                                <input type="text" id="name" name="name" autocomplete="name"
                                       class="form-control @error('name') is-invalid @enderror"
                                       value="{{ old('name', $user->name) }}" maxlength="255" required>
                                @error('name')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-12 col-md-6">
                                <label for="email" class="form-label fw-semibold">Correo electrónico *</label>
                                <input type="email" id="email" name="email" autocomplete="username"
                                       data-formato="correo" autocapitalize="none" autocorrect="off" spellcheck="false"
                                       class="form-control @error('email') is-invalid @enderror"
                                       value="{{ old('email', $user->email) }}" maxlength="255" required>
                                @error('email')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                                <div class="form-text">Debe escribirse en minúsculas.</div>
                            </div>
                        </div>
                    </div>

                    <div class="border-top p-3 d-flex justify-content-end">
                        <button type="submit" class="btn btn-ds-primary text-white">
                            <i class="bi bi-check-lg me-1"></i> Guardar cambios
                        </button>
                    </div>
                </form>
            </div>

            {{-- Contraseña --}}
            <div class="ds-card p-0 mb-3" id="seguridad">
                <form method="post" action="{{ route('password.update') }}">
                    @csrf
                    @method('put')

                    <div class="p-3 border-bottom d-flex align-items-center gap-3">
                        <div class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0"
                             style="width:44px;height:44px;background:#CCFBF1;color:#0F766E;">
                            <i class="bi bi-shield-lock fs-5"></i>
                        </div>
                        <div>
                            <h5 class="fw-bold mb-1">Cambiar contraseña</h5>
                            <p class="text-muted small mb-0">Usa una contraseña larga y que no repitas en otros sitios.</p>
                        </div>
                    </div>

                    <div class="p-3 p-md-4">
                        @if ($errors->updatePassword->any())
                            <div class="alert alert-danger">
                                <ul class="mb-0 ps-3">
                                    @foreach ($errors->updatePassword->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        <div class="row g-3">
                            <div class="col-12 col-md-6">
                                <label for="current_password" class="form-label fw-semibold">Contraseña actual *</label>
                                <div class="input-group">
                                    <input type="password" id="current_password" name="current_password" autocomplete="current-password"
                                           class="form-control @error('current_password', 'updatePassword') is-invalid @enderror" required>
                                    <button type="button" class="btn btn-outline-secondary btn-ver-clave" data-destino="current_password" aria-label="Mostrar u ocultar">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                </div>
                            </div>

                            <div class="col-12 d-none d-md-block"></div>

                            <div class="col-12 col-md-6">
                                <label for="password" class="form-label fw-semibold">Contraseña nueva *</label>
                                <div class="input-group">
                                    <input type="password" id="password" name="password" autocomplete="new-password"
                                           class="form-control @error('password', 'updatePassword') is-invalid @enderror" required>
                                    <button type="button" class="btn btn-outline-secondary btn-ver-clave" data-destino="password" aria-label="Mostrar u ocultar">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                </div>
                                <div class="form-text">Al menos 8 caracteres.</div>
                            </div>

                            <div class="col-12 col-md-6">
                                <label for="password_confirmation" class="form-label fw-semibold">Repite la contraseña nueva *</label>
                                <div class="input-group">
                                    <input type="password" id="password_confirmation" name="password_confirmation" autocomplete="new-password"
                                           class="form-control @error('password_confirmation', 'updatePassword') is-invalid @enderror" required>
                                    <button type="button" class="btn btn-outline-secondary btn-ver-clave" data-destino="password_confirmation" aria-label="Mostrar u ocultar">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="border-top p-3 d-flex justify-content-end">
                        <button type="submit" class="btn btn-ds-primary text-white">
                            <i class="bi bi-shield-check me-1"></i> Actualizar contraseña
                        </button>
                    </div>
                </form>
            </div>

            {{-- Últimos accesos --}}
            <div class="ds-card p-0 overflow-hidden">
                <div class="p-3 border-bottom d-flex align-items-center gap-3">
                    <div class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0"
                         style="width:44px;height:44px;background:#EDE9FE;color:#6D28D9;">
                        <i class="bi bi-clock-history fs-5"></i>
                    </div>
                    <div>
                        <h5 class="fw-bold mb-1">Tus últimos accesos</h5>
                        <p class="text-muted small mb-0">Si ves alguno que no reconoces, cambia tu contraseña y avisa al administrador.</p>
                    </div>
                </div>

                @forelse ($accesos as $a)
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 px-3 py-2 border-bottom">
                        <div class="d-flex align-items-center gap-2">
                            <i class="bi bi-box-arrow-in-right" style="color:#16A34A;"></i>
                            <div>
                                <div class="small fw-semibold">{{ $a->created_at->format('d-m-Y H:i') }}</div>
                                <div class="text-muted" style="font-size:.75rem;">{{ $a->dispositivo }}</div>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="text-center text-muted py-4 small">Aún no hay accesos registrados.</div>
                @endforelse
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            document.querySelectorAll('.btn-ver-clave').forEach(function (boton) {
                boton.addEventListener('click', function () {
                    var campo = document.getElementById(boton.dataset.destino);
                    var mostrar = campo.type === 'password';

                    campo.type = mostrar ? 'text' : 'password';
                    boton.querySelector('i').className = mostrar ? 'bi bi-eye-slash' : 'bi bi-eye';
                });
            });

            @if ($errors->updatePassword->any())
                document.getElementById('seguridad').scrollIntoView({ behavior: 'smooth', block: 'center' });
            @endif
        });
    </script>
</x-app-layout>