<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', config('app.name'))</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-light">
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary shadow-sm">
        <div class="container">
            <a class="navbar-brand fw-bold" href="{{ route('inicio') }}">Relevamiento Vecinal</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menuPrincipal" aria-label="Abrir menú">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="menuPrincipal">
                <ul class="navbar-nav ms-auto mb-2 mb-lg-0">
                    <li class="nav-item"><a class="nav-link" href="{{ route('proyecto') }}">Proyecto</a></li>
                    <li class="nav-item"><a class="nav-link" href="{{ route('participar') }}">Participar</a></li>
                    <li class="nav-item"><a class="nav-link" href="{{ route('estadisticas') }}">Estadísticas</a></li>
                    <li class="nav-item"><a class="nav-link" href="{{ route('como-funciona') }}">Cómo funciona</a></li>
                    <li class="nav-item"><a class="nav-link" href="{{ route('faq') }}">Preguntas frecuentes</a></li>
                </ul>
            </div>
            @auth
                <a class="btn btn-light btn-sm ms-2" href="{{ route('admin.participaciones.index') }}">Panel administrativo</a>
            @else
                <a class="btn btn-outline-light btn-sm ms-2" href="{{ route('login') }}">Acceso administrativo</a>
            @endauth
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
