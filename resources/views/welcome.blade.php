<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Clínica Dental Maró</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700,800&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <script src="{{ asset('js/chile.js') }}" defer></script>

    <style>
        :root {
            --sky-100: #e0f2fe;
            --sky-500: #0ea5e9;
            --sky-600: #0284c7;
            --sky-700: #0369a1;
            --navy: #3a4d85;      /* azul del logo */
            --slate: #334155;
            --surface: #f1f5f9;
        }

        * { box-sizing: border-box; }

        html, body { height: 100%; margin: 0; }

        body {
            font-family: 'Figtree', system-ui, sans-serif;
            background: #0f172a;
            color: var(--slate);
            overflow-x: hidden;
        }

        /* ---------- Fondo: fotos que cambian solas ---------- */
        .bg-slides {
            position: fixed;
            inset: 0;
            z-index: 0;
            overflow: hidden;
        }

        .bg-slide {
            position: absolute;
            inset: -3%;                       /* margen para el zoom suave */
            background-size: cover;
            background-position: center;
            opacity: 0;
            filter: blur(2px);                /* suaviza las fotos de baja resolución */
            animation: slideshow 18s infinite, zoom 18s infinite;
        }

        .bg-slide:nth-child(1) { animation-delay: 0s; }
        .bg-slide:nth-child(2) { animation-delay: 6s; }
        .bg-slide:nth-child(3) { animation-delay: 12s; }

        /* Cada foto dura 6 s y se cruza con la siguiente */
        @keyframes slideshow {
            0%   { opacity: 0; }
            6%   { opacity: 1; }
            33%  { opacity: 1; }
            39%  { opacity: 0; }
            100% { opacity: 0; }
        }

        @keyframes zoom {
            0%   { transform: scale(1); }
            39%  { transform: scale(1.06); }
            100% { transform: scale(1.06); }
        }

        .bg-overlay {
            position: absolute;
            inset: 0;
            background:
                linear-gradient(160deg, rgba(3, 105, 161, .55), rgba(15, 23, 42, .65));
        }

        @media (prefers-reduced-motion: reduce) {
            .bg-slide { animation: none; }
            .bg-slide:nth-child(1) { opacity: 1; }
        }

        /* ---------- Tarjeta ---------- */
        .page {
            position: relative;
            z-index: 1;
            min-height: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1.5rem;
        }

        .card-login {
            width: 100%;
            max-width: 380px;
            background: var(--surface);
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 25px 60px rgba(0, 0, 0, .35);
        }

        .card-top {
            position: relative;
            height: 150px;
            background: linear-gradient(135deg, var(--sky-500), var(--sky-700));
        }

        .deco {
            position: absolute;
            inset: 0;
            overflow: hidden;
        }

        /* Formas decorativas, como las dunas del ejemplo */
        .deco::before,
        .deco::after {
            content: '';
            position: absolute;
            border-radius: 50%;
            background: rgba(255, 255, 255, .14);
        }
        .deco::before { width: 220px; height: 220px; left: -70px; bottom: -130px; }
        .deco::after  { width: 160px; height: 160px; right: -40px; bottom: -90px; background: rgba(255, 255, 255, .22); }

        .logo-badge {
            position: absolute;
            left: 50%;
            bottom: -42px;
            transform: translateX(-50%);
            width: 190px;
            height: 86px;
            border-radius: 18px;
            background: #fff;
            border: 4px solid var(--surface);
            box-shadow: 0 8px 20px rgba(15, 23, 42, .2);
            overflow: hidden;
            z-index: 2;
        }
        .logo-badge img {
            width: 100%;
            height: 100%;
            object-fit: cover;               /* recorta la franja central del logo */
            object-position: center;
            display: block;
        }

        .card-body {
            padding: 4rem 2rem 1.75rem;
        }

        .eyebrow {
            display: block;
            text-align: center;
            color: var(--sky-500);
            font-size: .75rem;
            font-weight: 700;
            letter-spacing: 1px;
            text-transform: uppercase;
        }

        h1 {
            margin: .25rem 0 1.25rem;
            text-align: center;
            font-size: 1.7rem;
            font-weight: 800;
            color: var(--navy);
        }

        /* ---------- Campos tipo píldora ---------- */
        .field {
            position: relative;
            margin-bottom: .85rem;
        }

        .field > i.lead-icon {
            position: absolute;
            left: 16px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--sky-600);
            pointer-events: none;
        }

        .field input {
            width: 100%;
            border: 2px solid transparent;
            background: var(--sky-100);
            color: var(--slate);
            font: inherit;
            font-size: .95rem;
            padding: .8rem 2.8rem .8rem 2.7rem;
            border-radius: 999px;
            outline: none;
            transition: border-color .2s, background .2s, box-shadow .2s;
        }

        .field input::placeholder { color: #7aa7c4; }

        .field input:focus {
            background: #fff;
            border-color: var(--sky-500);
            box-shadow: 0 0 0 4px rgba(14, 165, 233, .15);
        }

        .toggle-eye {
            position: absolute;
            right: 8px;
            top: 50%;
            transform: translateY(-50%);
            border: 0;
            background: none;
            color: var(--sky-600);
            width: 36px;
            height: 36px;
            border-radius: 50%;
            cursor: pointer;
        }
        .toggle-eye:hover { background: rgba(2, 132, 199, .1); }

        /* ---------- Recordarme (interruptor) ---------- */
        .row-options {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin: 1rem .25rem 1.25rem;
            font-size: .8rem;
        }

        .switch {
            display: inline-flex;
            align-items: center;
            gap: .55rem;
            cursor: pointer;
            color: var(--slate);
        }
        .switch input { position: absolute; opacity: 0; pointer-events: none; }

        .switch .track {
            width: 38px;
            height: 22px;
            border-radius: 999px;
            background: #cbd5e1;
            position: relative;
            transition: background .2s;
        }
        .switch .track::after {
            content: '';
            position: absolute;
            top: 3px;
            left: 3px;
            width: 16px;
            height: 16px;
            border-radius: 50%;
            background: #fff;
            transition: transform .2s;
        }
        .switch input:checked + .track { background: var(--sky-600); }
        .switch input:checked + .track::after { transform: translateX(16px); }
        .switch input:focus-visible + .track { box-shadow: 0 0 0 3px rgba(14, 165, 233, .35); }

        .link {
            color: var(--sky-600);
            text-decoration: none;
            font-weight: 500;
        }
        .link:hover { text-decoration: underline; }

        /* ---------- Botón ---------- */
        .btn-login {
            width: 100%;
            border: 0;
            border-radius: 999px;
            background: var(--sky-600);
            color: #fff;
            font: inherit;
            font-weight: 700;
            letter-spacing: .3px;
            padding: .85rem;
            cursor: pointer;
            transition: background .2s, transform .2s, box-shadow .2s;
        }
        .btn-login:hover {
            background: var(--sky-700);
            transform: translateY(-1px);
            box-shadow: 0 6px 16px rgba(2, 132, 199, .35);
        }

        /* ---------- Mensajes ---------- */
        .msg {
            border-radius: 12px;
            padding: .6rem .85rem;
            font-size: .82rem;
            margin-bottom: 1rem;
        }
        .msg-error   { background: #fee2e2; color: #b91c1c; }
        .msg-success { background: #dcfce7; color: #166534; }

        .foot {
            text-align: center;
            font-size: .75rem;
            color: #64748b;
            margin-top: 1.25rem;
        }
    </style>
</head>

<body>
    <!-- Fondo con fotos que cambian automáticamente -->
    <div class="bg-slides" aria-hidden="true">
        <div class="bg-slide" style="background-image: url('{{ asset('images/Login 1.jpg') }}')"></div>
        <div class="bg-slide" style="background-image: url('{{ asset('images/Login 2.jpg') }}')"></div>
        <div class="bg-slide" style="background-image: url('{{ asset('images/Login 3.jpg') }}')"></div>
        <div class="bg-overlay"></div>
    </div>

    <main class="page">
        <div class="card-login">

            <div class="card-top">
                <div class="deco"></div>
                <div class="logo-badge">
                    <img src="{{ asset('images/clinica.jpg') }}" alt="Logo Clínica Dental Maró">
                </div>
            </div>

            <div class="card-body">
                <span class="eyebrow">Bienvenido de nuevo</span>
                <h1>Iniciar sesión</h1>

                @if ($errors->any())
                    <div class="msg msg-error">
                        @foreach ($errors->all() as $error)
                            <div>{{ $error }}</div>
                        @endforeach
                    </div>
                @endif

                @if (session('status'))
                    <div class="msg msg-success">{{ session('status') }}</div>
                @endif

                <form method="POST" action="{{ route('login') }}">
                    @csrf

                    <div class="field">
                        <i class="bi bi-envelope lead-icon"></i>
                        <input id="email" type="email" name="email" value="{{ old('email') }}" data-formato="correo"
                               class="form-control" required autofocus autocomplete="username"
                               autocapitalize="none" autocorrect="off" spellcheck="false" inputmode="email">
                    </div>

                    <div class="field">
                        <i class="bi bi-lock lead-icon"></i>
                        <input id="password" type="password" name="password"
                               placeholder="Contraseña" required
                               autocomplete="current-password" aria-label="Contraseña">
                        <button type="button" class="toggle-eye" onclick="togglePassword()"
                                aria-label="Mostrar u ocultar contraseña">
                            <i class="bi bi-eye" id="toggleIcon"></i>
                        </button>
                    </div>

                    <div class="row-options">
                        <label class="switch">
                            <input type="checkbox" name="remember" id="remember">
                            <span class="track"></span>
                            Recordarme
                        </label>

                        @if (Route::has('password.request'))
                            <a class="link" href="{{ route('password.request') }}">¿Olvidaste tu contraseña?</a>
                        @endif
                    </div>

                    <button type="submit" class="btn-login">Ingresar</button>
                </form>

                <p class="foot">Clínica Dental Maró · Sistema de inventario</p>
            </div>
        </div>
    </main>

    <script>
        function togglePassword() {
            const input = document.getElementById('password');
            const icon = document.getElementById('toggleIcon');
            const show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            icon.classList.toggle('bi-eye', !show);
            icon.classList.toggle('bi-eye-slash', show);
        }
    </script>
</body>
</html>