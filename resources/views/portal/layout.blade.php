@php
    $tenant = app(\App\Support\TenantContext::class)->tenant();
    $tenantSettings = $tenant?->settings;
    $publicName = $tenantSettings?->public_name ?: config('app.name', 'Relevamiento Vecinal');
    $primaryColor = $tenantSettings?->primary_color ?: '#174b65';
    $secondaryColor = $tenantSettings?->secondary_color ?: '#28a6a6';
@endphp
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', $publicName)</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        :root {
            --bs-primary: {{ $primaryColor }};
            --tenant-secondary: {{ $secondaryColor }};
        }
        .portal-navbar.bg-primary {
            background-color: {{ $primaryColor }} !important;
        }
    </style>
</head>
<body class="bg-light">
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary shadow-sm portal-navbar">
        <div class="container">
            <a class="navbar-brand fw-bold" href="{{ route('inicio') }}">{{ $publicName }}</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menuPrincipal" aria-label="Abrir menú">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="menuPrincipal">
                <ul class="navbar-nav ms-auto mb-2 mb-lg-0">
                    <li class="nav-item"><a class="nav-link" href="{{ route('proyecto') }}">Proyecto</a></li>
                    <li class="nav-item"><a class="nav-link" href="{{ route('seguimiento.consultar') }}">Consultar seguimiento</a></li>
                    <li class="nav-item"><a class="nav-link" href="{{ route('estadisticas') }}">Estadísticas</a></li>
                    <li class="nav-item"><a class="nav-link" href="{{ route('como-funciona') }}">Cómo funciona</a></li>
                    <li class="nav-item"><a class="nav-link" href="{{ route('faq') }}">Preguntas frecuentes</a></li>
                </ul>
            </div>
            <div class="portal-navbar-actions d-flex align-items-center gap-2 ms-lg-2">
                <a class="btn btn-outline-light btn-sm" href="{{ route('inicio') }}">Inicio</a>
                <a class="btn btn-outline-light btn-sm" href="{{ route('participar') }}">Participar</a>
                @auth
                    <a class="btn btn-light btn-sm" href="{{ route('admin.participaciones.index') }}">Panel administrativo</a>
                @else
                    <a class="btn btn-outline-light btn-sm" href="{{ route('login') }}">Acceso administrativo</a>
                @endauth
            </div>
        </div>
    </nav>

    <main>
        @yield('content')
    </main>

    <footer class="bg-dark text-light py-4 mt-5">
        <div class="container small">
            Participación voluntaria vecinal. Las respuestas no representan a toda la población del municipio.
        </div>
    </footer>
    @stack('scripts')
</body>
</html>
