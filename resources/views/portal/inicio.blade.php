@extends('portal.layout')

@section('title', 'Relevamiento Vecinal - Banda del Río Salí')

@section('content')
<section class="home-hero py-5 border-bottom">
    <div class="container py-4">
        <div class="row align-items-center g-4">
            <div class="col-lg-8">
                <span class="home-eyebrow">Banda del Río Salí · Tucumán</span>
                <h1 class="display-4 fw-bold mt-3">Tu barrio tiene mucho para decir.</h1>
                <p class="lead text-secondary mt-3">Compartí lo que pasa, señalá lo que hace falta y ayudá a construir una mirada colectiva de cada zona.</p>
                <div class="d-flex flex-wrap gap-2">
                    <a href="{{ route('participar') }}" class="btn btn-primary btn-lg px-4">Quiero participar <span aria-hidden="true">→</span></a>
                    <a href="{{ route('como-funciona') }}" class="btn btn-outline-primary btn-lg">Cómo funciona</a>
                </div>
                <p class="small text-secondary mt-3 mb-0">Participación abierta, voluntaria y sin necesidad de registrarte.</p>
            </div>
            <div class="col-lg-4">
                <div class="home-hero-card shadow-lg">
                    <div class="home-hero-mark" aria-hidden="true">+</div>
                    <p class="text-uppercase small fw-bold text-primary mb-2">Una idea, cuatro formas</p>
                    <h2 class="h3 fw-bold">Informá. Necesitá. Proponé.</h2>
                    <p class="text-secondary mb-4">Podés contar un problema, expresar una necesidad o sumar una propuesta para tu zona.</p>
                    <div class="d-flex flex-wrap gap-2">
                        <span class="home-pill">Problemáticas</span>
                        <span class="home-pill">Necesidades</span>
                        <span class="home-pill">Propuestas</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="py-5 bg-white">
    <div class="container">
        <div class="text-center mb-4">
            <span class="home-eyebrow">Participar es simple</span>
            <h2 class="display-6 fw-bold mt-2">Una conversación que empieza en tu barrio</h2>
            <p class="text-secondary">Tu aporte se organiza para ayudar a reconocer temas comunes y propuestas locales.</p>
        </div>
        <div class="row g-4">
            <div class="col-md-4"><article class="home-step-card h-100"><span class="home-step-number">01</span><h3 class="h5 fw-bold mt-3">Contanos qué pasa</h3><p class="text-secondary mb-0">Describí una situación o necesidad y ubicála en una localidad y barrio.</p></article></div>
            <div class="col-md-4"><article class="home-step-card h-100"><span class="home-step-number">02</span><h3 class="h5 fw-bold mt-3">Sumá tu propuesta</h3><p class="text-secondary mb-0">Compartí una solución posible y la prioridad que debería tener.</p></article></div>
            <div class="col-md-4"><article class="home-step-card h-100"><span class="home-step-number">03</span><h3 class="h5 fw-bold mt-3">Construyamos información</h3><p class="text-secondary mb-0">Las participaciones ayudan a ordenar temas para el análisis vecinal.</p></article></div>
        </div>
    </div>
</section>

<section class="py-5">
    <div class="container">
        <div class="home-privacy-card p-4 p-lg-5">
            <div class="row align-items-center g-3">
                <div class="col-lg-8">
                    <span class="home-eyebrow">Cuidado y transparencia</span>
                    <h2 class="h3 fw-bold mt-2">Tu voz suma. Tus datos personales son opcionales.</h2>
                    <p class="text-secondary mb-0">Las estadísticas públicas no incluyen datos personales y representan participaciones voluntarias, no a toda la población.</p>
                </div>
                <div class="col-lg-4 text-lg-end"><a href="{{ route('proyecto') }}" class="btn btn-outline-primary">Conocé el proyecto</a></div>
            </div>
        </div>
    </div>
</section>
@endsection
