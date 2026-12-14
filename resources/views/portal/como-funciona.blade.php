@extends('portal.layout')
@section('title', 'Cómo funciona | Relevamiento Vecinal')
@section('content')
<section class="how-it-works-hero py-5">
    <div class="container py-lg-4">
        <span class="home-eyebrow">Una herramienta para escucharnos</span>
        <h1 class="home-section-title display-5 mt-2">¿Cómo funciona?</h1>
        <p class="home-lead">Compartir una necesidad es sencillo. El equipo la revisa y podés consultar su estado con tu código privado.</p>
    </div>
</section>

<section class="home-steps-section py-5">
    <div class="container">
        <div class="row g-4">
            <div class="col-md-4">
                <article class="home-step-card h-100">
                    <figure class="home-step-illustration home-step-illustration--report">
                        <img src="{{ asset('images/steps/identifica-y-reporta.webp') }}" alt="" loading="lazy" decoding="async">
                    </figure>
                    <div class="home-step-content">
                        <span class="home-step-number home-step-one">01</span>
                        <h2 class="h5 fw-bold mt-3">Identificá y reportá</h2>
                        <p class="text-secondary mb-0">Elegí una categoría, contanos qué necesita tu barrio y, si querés, agregá una foto o una ubicación aproximada.</p>
                    </div>
                </article>
            </div>
            <div class="col-md-4">
                <article class="home-step-card h-100">
                    <figure class="home-step-illustration home-step-illustration--review">
                        <img src="{{ asset('images/steps/el-equipo-analiza.webp') }}" alt="" loading="lazy" decoding="async">
                    </figure>
                    <div class="home-step-content">
                        <span class="home-step-number home-step-two">02</span>
                        <h2 class="h5 fw-bold mt-3">El equipo la analiza</h2>
                        <p class="text-secondary mb-0">La participación queda registrada para su revisión y seguimiento administrativo.</p>
                    </div>
                </article>
            </div>
            <div class="col-md-4">
                <article class="home-step-card h-100">
                    <figure class="home-step-illustration home-step-illustration--tracking">
                        <img src="{{ asset('images/steps/segui-tu-estado.webp') }}" alt="" loading="lazy" decoding="async">
                    </figure>
                    <div class="home-step-content">
                        <span class="home-step-number home-step-three">03</span>
                        <h2 class="h5 fw-bold mt-3">Seguí su estado</h2>
                        <p class="text-secondary mb-0">Guardá el código que recibís al enviar el formulario y consultá las actualizaciones cuando quieras.</p>
                    </div>
                </article>
            </div>
        </div>

        <div class="home-privacy-card p-4 p-lg-5 mt-5">
            <div class="row align-items-center g-3">
                <div class="col-lg-8">
                    <span class="home-eyebrow">Cuidado y transparencia</span>
                    <h2 class="h3 fw-bold mt-2">Tu voz suma. Tus datos personales son opcionales.</h2>
                    <p class="text-secondary mb-0">Los datos de contacto se mantienen separados y no aparecen en estadísticas públicas. Los resultados reflejan participaciones voluntarias, no a toda la población del municipio.</p>
                </div>
                <div class="col-lg-4 text-lg-end">
                    <a href="{{ route('proyecto') }}" class="btn btn-outline-primary home-secondary-button">Conocé el proyecto</a>
                </div>
            </div>
        </div>

        <div class="text-center mt-5">
            <a href="{{ route('participar') }}" class="btn btn-primary btn-lg home-primary-button">Compartir una idea <span aria-hidden="true">→</span></a>
        </div>
    </div>
</section>
@endsection
