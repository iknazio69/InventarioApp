
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Clínica Dental Maró</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700,800&display=swap" rel="stylesheet" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <style>
        body {
            font-family: 'Figtree', sans-serif;
            background-color: #fff;
            overflow-x: hidden;
        }

        .login-wrapper {
            min-height: 100vh;
            display: flex;
            flex-wrap: wrap;
        }

        /* Panel izquierdo */
        .login-left {
            position: relative;
            width: 50%;
            height: 100vh;
            background-color: #000;
            display: none;
            overflow: hidden;
        }

        @media (min-width: 992px) {
            .login-left {
                display: block;
            }
        }

        /* Carrusel */
        #carouselLogin,
        #carouselLogin .carousel-inner,
        #carouselLogin .carousel-item {
            width: 100%;
            height: 100%;
        }

        #carouselLogin .carousel-item img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            object-position: center;
        }

        /* Panel derecho */
        .login-right {
            width: 100%;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            padding: 2rem;
            background-color: #fff;
        }

        @media (min-width: 992px) {
            .login-right {
                width: 50%;
                height: 100vh;
                overflow-y: auto;
            }
        }

        .login-form-container {
            width: 100%;
            max-width: 420px;
        }

        /* Inputs */
        .form-label {
            font-weight: 600;
            color: #333;
            font-size: 0.9rem;
        }

        .form-control {
            border: 1px solid #dee2e6;
            padding: 0.8rem 1rem;
            font-size: 0.95rem;
            border-radius: 8px;
            background-color: #fcfcfc;
        }

        .form-control:focus {
            border-color: #0ea5e9;
            box-shadow: 0 0 0 4px rgba(14, 165, 233, 0.1);
            background-color: #fff;
        }

        .input-group-text {
            background-color: #fcfcfc;
            border-right: none;
            color: #adb5bd;
        }

        .input-group .form-control {
            border-left: none;
        }

        .input-group:focus-within .input-group-text {
            border-color: #0ea5e9;
            background-color: #fff;
        }

        /* Botón */
        .btn-primary-custom {
            background-color: #0ea5e9;
            border-color: #0ea5e9;
            color: white;
            font-weight: 700;
            padding: 0.8rem;
            border-radius: 8px;
            transition: all 0.3s ease;
        }

        .btn-primary-custom:hover {
            background-color: #0284c7;
            border-color: #0284c7;
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(14, 165, 233, 0.3);
        }

        .text-link {
            color: #0284c7;
            text-decoration: none;
            font-size: 0.85rem;
            font-weight: 500;
        }

        .text-link:hover {
            text-decoration: underline;
        }

        .welcome-text {
            color: #0ea5e9;
            font-weight: 700;
            font-size: 0.8rem;
            letter-spacing: 1px;
            text-transform: uppercase;
        }
    </style>
</head>

<body>
    <div class="login-wrapper">

        <!-- Panel izquierdo: Carrusel -->
        <div class="login-left">
            <div id="carouselLogin" class="carousel slide carousel-fade"
                 data-bs-ride="carousel"
                 data-bs-interval="4000"
                 data-bs-pause="false">

                <div class="carousel-inner">

                    <div class="carousel-item active">
                        <img src="{{ asset('images/Login 1.jpg') }}"
                             class="d-block w-100"
                             alt="Clínica Maró 1">
                    </div>

                    <div class="carousel-item">
                        <img src="{{ asset('images/Login 2.jpg') }}"
                             class="d-block w-100"
                             alt="Clínica Maró 2">
                    </div>

                    <div class="carousel-item">
                        <img src="{{ asset('images/Login 3.jpg') }}"
                             class="d-block w-100"
                             alt="Clínica Maró 3">
                    </div>

                </div>
            </div>
        </div>

        <!-- Panel derecho: Formulario -->
        <div class="login-right">
            <div class="login-form-container">

                <div class="mb-4">
                    <span class="welcome-text">Bienvenido de nuevo</span>
                    <h1 class="fw-bold mt-2 mb-2" style="font-size: 2.2rem;">
                        Iniciar sesión
                    </h1>
                    <p class="text-muted">
                        Ingresa tus credenciales para acceder a tu cuenta.
                    </p>
                </div>

                @if ($errors->any())
                    <div class="alert alert-danger py-2 small">
                        @foreach ($errors->all() as $error)
                            <div>{{ $error }}</div>
                        @endforeach
                    </div>
                @endif

                @if (session('status'))
                    <div class="alert alert-success py-2 small">
                        {{ session('status') }}
                    </div>
                @endif

                <form method="POST" action="{{ route('login') }}">
                    @csrf

                    <div class="mb-3">
                        <label for="email" class="form-label">
                            Correo electrónico
                        </label>

                        <div class="input-group">
                            <span class="input-group-text">
                                <i class="bi bi-envelope"></i>
                            </span>

                            <input id="email"
                                   type="email"
                                   name="email"
                                   value="{{ old('email') }}"
                                   class="form-control"
                                   placeholder="nombre@correo.com"
                                   required
                                   autofocus
                                   autocomplete="username">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="password" class="form-label">
                            Contraseña
                        </label>

                        <div class="input-group">
                            <span class="input-group-text">
                                <i class="bi bi-lock"></i>
                            </span>

                            <input id="password"
                                   type="password"
                                   name="password"
                                   class="form-control"
                                   placeholder="Ingresa tu contraseña"
                                   required
                                   autocomplete="current-password">

                            <span class="input-group-text"
                                  style="cursor: pointer;"
                                  onclick="togglePassword()">
                                <i class="bi bi-eye" id="toggleIcon"></i>
                            </span>
                        </div>
                    </div>

                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <div class="form-check">
                            <input class="form-check-input"
                                   type="checkbox"
                                   name="remember"
                                   id="remember">

                            <label class="form-check-label text-muted small"
                                   for="remember">
                                Recordarme
                            </label>
                        </div>

                    </div>

                    <button type="submit" class="btn btn-primary-custom w-100">
                        Ingresar
                        <i class="bi bi-chevron-right ms-2"
                           style="font-size: 0.8rem;"></i>
                    </button>
                </form>

            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        // Mostrar u ocultar contraseña
        function togglePassword() {
            const passwordInput = document.getElementById('password');
            const icon = document.getElementById('toggleIcon');

            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                icon.classList.remove('bi-eye');
                icon.classList.add('bi-eye-slash');
            } else {
                passwordInput.type = 'password';
                icon.classList.remove('bi-eye-slash');
                icon.classList.add('bi-eye');
            }
        }
    </script>
</body>
</html>
