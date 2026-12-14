
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>Clínica Dental Maró — {{ config('app.name', 'Laravel') }}</title>

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700,800&display=swap" rel="stylesheet" />

        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" defer></script>
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
        <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js" defer></script>
        <script src="{{ asset('js/chile.js') }}" defer></script>
        <script src="{{ asset('js/formularios.js') }}?v=1" defer></script>

        @vite(['resources/css/app.css', 'resources/js/app.js'])

        <style>
            :root {
                --ds-blue: #3B82F6;
                --ds-teal: #14B8A6;
                --ds-bg: #F3F4F6;
                --ds-dark: #334155;
                --ds-sidebar-from: #0F1B33;
                --ds-sidebar-to: #1B2D50;
            }

            body {
                font-family: 'Figtree', sans-serif;
                background-color: var(--ds-bg);
                color: var(--ds-dark);
            }

            /* Sidebar */
            .ds-sidebar {
                width: 250px;
                min-height: 100vh;
                background: linear-gradient(180deg, var(--ds-sidebar-from) 0%, var(--ds-sidebar-to) 100%);
                position: fixed;
                left: 0;
                top: 0;
                z-index: 1030;
            }
            .ds-brand {
                display: flex;
                align-items: center;
                gap: .6rem;
                padding: 1.35rem 1.25rem;
                border-bottom: 1px solid rgba(255,255,255,0.08);
            }
            .ds-brand-icon {
                width: 34px; height: 34px;
                background: linear-gradient(135deg, var(--ds-blue), var(--ds-teal));
                border-radius: 9px;
                display: flex; align-items: center; justify-content: center;
                color: #fff; font-size: 1.1rem; flex-shrink: 0;
            }
            .ds-brand-text { color: #fff; font-weight: 800; font-size: 1.05rem; line-height: 1.1; }
            .ds-brand-text span { font-weight: 400; opacity: .85; }

            .ds-link {
                display: flex;
                align-items: center;
                gap: .7rem;
                padding: .65rem 1.25rem;
                margin: .15rem .6rem;
                border-radius: 8px;
                color: rgba(255,255,255,0.72);
                text-decoration: none;
                font-size: .9rem;
                font-weight: 500;
                transition: all .15s ease;
            }
            .ds-link i { font-size: 1.05rem; width: 20px; text-align: center; }
            .ds-link:hover { background: rgba(255,255,255,0.07); color: #fff; }
            .ds-link.active { background: var(--ds-blue); color: #fff; }

            .ds-content { margin-left: 250px; }

            .ds-topbar {
                background: #fff;
                border-bottom: 1px solid #e7e9f0;
                padding: .9rem 1.75rem;
            }

            /* Tarjetas y componentes reutilizables */
            .ds-card {
                background: #fff;
                border-radius: 14px;
                border: 1px solid #EEF0F4;
                box-shadow: 0 1px 3px rgba(15, 27, 51, 0.04);
            }

            .ds-badge-ok { background: #DCFCE7; color: #15803D; font-weight: 600; }
            .ds-badge-warn { background: #FEF3C7; color: #B45309; font-weight: 600; }
            .ds-badge-danger { background: #FEE2E2; color: #B91C1C; font-weight: 600; }

            .btn-ds-primary {
                background: var(--ds-blue);
                border-color: var(--ds-blue);
                color: #fff;
                font-weight: 600;
            }
            .btn-ds-primary:hover { background: #2563EB; border-color: #2563EB; color: #fff; }

            .ds-notif:hover { background: #F8FAFC; }
            .ds-notif-nueva { background: #F0F7FF; }

            @media (max-width: 768px) {
                .ds-sidebar { transform: translateX(-100%); transition: transform .2s ease; }
                .ds-sidebar.open { transform: translateX(0); }
                .ds-content { margin-left: 0; }
            }
        </style>
    </head>
    <body>
        <div class="d-flex">
            @include('layouts.navigation')

            <div class="ds-content flex-grow-1">
                <div class="ds-topbar d-flex justify-content-between align-items-center">
                    <button class="btn btn-sm btn-outline-secondary d-md-none" onclick="document.querySelector('.ds-sidebar').classList.toggle('open')">
                        <i class="bi bi-list"></i>
                    </button>

                    <div class="fw-semibold fs-5" style="color: var(--ds-dark)">
                        @isset($header){{ $header }}@endisset
                    </div>

                    <div class="d-flex align-items-center gap-3">
                        @php
                            $noLeidas = $noLeidas ?? 0;
                            $notificacionesRecientes = $notificacionesRecientes ?? collect();
                        @endphp
                        <div class="dropdown" id="dsCampana">
                            <button type="button" class="btn border-0 bg-transparent position-relative text-muted px-2"
                                    data-bs-toggle="dropdown" aria-expanded="false" aria-label="Notificaciones">
                                <i class="bi bi-bell fs-5"></i>
                                <span id="dsBadge"
                                      class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger {{ $noLeidas > 0 ? '' : 'd-none' }}"
                                      style="font-size:.62rem;">{{ $noLeidas > 99 ? '99+' : $noLeidas }}</span>
                            </button>

                            <div class="dropdown-menu dropdown-menu-end p-0 shadow" style="width:min(380px,92vw);">
                                <div class="d-flex justify-content-between align-items-center px-3 py-2 border-bottom">
                                    <span class="fw-semibold">Notificaciones</span>
                                    <form method="POST" action="{{ route('notificaciones.leer-todas') }}">
                                        @csrf
                                        <button type="submit" class="btn btn-link btn-sm p-0 text-decoration-none">Marcar todas como leídas</button>
                                    </form>
                                </div>

                                <div id="dsListaNotif" style="max-height:380px;overflow-y:auto;">
                                    @include('layouts._notificaciones-lista', ['notificaciones' => $notificacionesRecientes])
                                </div>

                                <a href="{{ route('notificaciones.index') }}" class="d-block text-center small py-2 text-decoration-none border-top">
                                    Ver todas
                                </a>
                            </div>
                        </div>
                        <div class="dropdown">
                            <button class="btn d-flex align-items-center gap-2 border-0 bg-transparent" data-bs-toggle="dropdown">
                                <div class="rounded-circle d-flex align-items-center justify-content-center text-white fw-bold" style="width:36px;height:36px;background:linear-gradient(135deg, var(--ds-blue), var(--ds-teal));">
                                    {{ strtoupper(substr(Auth::user()->name, 0, 1)) }}
                                </div>
                                <div class="text-start d-none d-sm-block">
                                    <div class="fw-semibold small" style="color: var(--ds-dark)">{{ Auth::user()->name }}</div>
                                    <div class="text-muted" style="font-size:.72rem">{{ Auth::user()->getRoleNames()->first() ? ucfirst(Auth::user()->getRoleNames()->first()) : '' }}</div>
                                </div>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <li><a class="dropdown-item" href="{{ route('profile.edit') }}"><i class="bi bi-gear me-2"></i>Perfil</a></li>
                                <li><hr class="dropdown-divider"></li>
                                <li>
                                    <form method="POST" action="{{ route('logout') }}">
                                        @csrf
                                        <button type="submit" class="dropdown-item text-danger">
                                            <i class="bi bi-box-arrow-right me-2"></i>Cerrar sesión
                                        </button>
                                    </form>
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>

                <main class="p-4">
                    {{ $slot }}
                </main>
            </div>
        </div>

        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const campana = document.getElementById('dsCampana');
                if (!campana) return;

                const badge = document.getElementById('dsBadge');
                const lista = document.getElementById('dsListaNotif');
                const url = @json(route('notificaciones.resumen', [], false));

                async function actualizar(conLista) {
                    try {
                        const r = await fetch(url + (conLista ? '?lista=1' : ''), {
                            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                            credentials: 'same-origin'
                        });
                        if (!r.ok) return;

                        const datos = await r.json();
                        badge.textContent = datos.total > 99 ? '99+' : datos.total;
                        badge.classList.toggle('d-none', datos.total === 0);
                        if (datos.html !== undefined) lista.innerHTML = datos.html;
                    } catch (e) { /* sin conexión o sesión vencida: se reintenta luego */ }
                }

                // La lista se refresca al abrir la campana; el contador, cada minuto
                campana.addEventListener('show.bs.dropdown', function () { actualizar(true); });
                setInterval(function () { if (!document.hidden) actualizar(false); }, 60000);
            });
        </script>

        @role('asistente')
            @include('layouts._chat-asistente')
        @endrole
    </body>
</html>
