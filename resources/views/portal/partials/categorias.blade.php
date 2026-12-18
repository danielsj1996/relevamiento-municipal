<section class="participation-categories mb-5" aria-labelledby="participation-categories-title">
    <div class="d-flex flex-column flex-md-row align-items-md-end justify-content-between gap-2 mb-3">
        <div>
            <span class="home-eyebrow">Elegí un tema</span>
            <h2 id="participation-categories-title" class="home-section-title h3 mt-2 mb-1">¿Qué querés mejorar en tu barrio?</h2>
            <p class="text-secondary mb-0">Seleccioná una tarjeta para abrir el formulario correspondiente.</p>
        </div>
    </div>

    <div class="row g-3">
        @forelse($categorias as $indice => $categoria)
            @php
                $nombre = mb_strtolower($categoria->nombre);
                $icono = match (true) {
                    str_contains($nombre, 'alumbrado') => '💡',
                    str_contains($nombre, 'calle'), str_contains($nombre, 'bache'), str_contains($nombre, 'paviment') => '🚧',
                    str_contains($nombre, 'residuo'), str_contains($nombre, 'limpieza') => '♻️',
                    str_contains($nombre, 'agua'), str_contains($nombre, 'saneamiento'), str_contains($nombre, 'cloaca'), str_contains($nombre, 'inundac'), str_contains($nombre, 'desagüe') => '💧',
                    str_contains($nombre, 'transporte') => '🚌',
                    str_contains($nombre, 'seguridad') => '🛡️',
                    str_contains($nombre, 'salud') => '✚',
                    str_contains($nombre, 'educación') => '📚',
                    str_contains($nombre, 'verde'), str_contains($nombre, 'arbolado') => '🌳',
                    str_contains($nombre, 'obra') => '🏗️',
                    str_contains($nombre, 'empleo') => '💼',
                    default => '💬',
                };
                $arte = match (true) {
                    str_contains($nombre, 'alumbrado') => 'alumbrado-publico',
                    str_contains($nombre, 'bache') => 'baches-y-pavimentacion',
                    str_contains($nombre, 'recolección'), str_contains($nombre, 'residuo') => 'recoleccion-de-residuos',
                    str_contains($nombre, 'limpieza') => 'limpieza-urbana',
                    str_contains($nombre, 'saneamiento'), str_contains($nombre, 'cloaca') => 'saneamiento',
                    str_contains($nombre, 'agua') => 'agua-potable',
                    str_contains($nombre, 'inundac'), str_contains($nombre, 'desagüe') => 'inundaciones-y-desagues',
                    str_contains($nombre, 'transporte') => 'transporte-publico',
                    str_contains($nombre, 'seguridad') => 'seguridad-y-prevencion',
                    str_contains($nombre, 'salud') => 'salud',
                    str_contains($nombre, 'educación') => 'educacion',
                    str_contains($nombre, 'verde') => 'espacios-verdes',
                    str_contains($nombre, 'arbolado') => 'arbolado-publico',
                    str_contains($nombre, 'obra') => 'obras-publicas',
                    str_contains($nombre, 'empleo') => 'empleo',
                    str_contains($nombre, 'otro') => 'otros',
                    default => null,
                };
                $tono = ['coral', 'azul', 'verde', 'turquesa', 'violeta', 'ambar'][$indice % 6];
            @endphp
            <div class="col-6 col-md-4 col-xl-3">
                <a
                    class="home-category-card home-category-{{ $tono }} {{ $arte ? 'home-category-card--image' : 'home-category-card--fallback' }}"
                    href="{{ route('participar', ['categoria_id' => $categoria->id]) }}#formulario-participacion"
                    @if((string) $categoriaSeleccionada === (string) $categoria->id) aria-current="true" @endif
                >
                    @if ($arte)
                        <img
                            class="home-category-image"
                            src="{{ asset('images/categories/'.$arte.'.webp') }}"
                            alt="{{ $categoria->nombre }}"
                            loading="lazy"
                            decoding="async"
                        >
                    @else
                        <span class="home-category-icon" aria-hidden="true">{{ $icono }}</span>
                        <span class="home-category-name">{{ $categoria->nombre }}</span>
                        <span class="home-category-arrow" aria-hidden="true">→</span>
                    @endif
                </a>
            </div>
        @empty
            <div class="col-12">
                <p class="alert alert-light border mb-0">No hay categorías habilitadas en este momento.</p>
            </div>
        @endforelse
    </div>
</section>
