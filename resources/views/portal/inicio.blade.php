@extends('portal.layout')

@section('title', 'Relevamiento Vecinal - Banda del Río Salí')

@section('content')
<section class="home-hero">
    <div class="container home-hero-inner">
        <div class="row align-items-center g-5">
            <div class="col-lg-5">
                <span class="home-eyebrow"><span class="home-eyebrow-dot"></span>Banda del Río Salí · Tucumán</span>
                <h1 class="home-title mt-3">Tu barrio tiene mucho <span>que pedir.</span></h1>
                <p class="home-lead mt-3">Contanos qué necesita tu zona. Tu participación ayuda a hacer visibles las ideas y necesidades de nuestra ciudad.</p>
                <div class="d-flex flex-wrap gap-3 mt-4">
                    <a href="{{ route('participar') }}" class="btn btn-primary btn-lg home-primary-button">Quiero participar <span aria-hidden="true">→</span></a>
                    <a href="{{ route('como-funciona') }}" class="btn btn-outline-primary btn-lg home-secondary-button">Cómo funciona</a>
                </div>
                <p class="home-caption mt-3 mb-0"><span aria-hidden="true">✓</span> Participación abierta, voluntaria y sin registrarte.</p>
            </div>
            <div class="col-lg-7">
                <figure class="home-hero-image-wrap mb-0">
                    <img
                        class="home-hero-image"
                        src="{{ asset('images/inicio.webp') }}"
                        alt="Ilustración de una ciudad donde vecinos reportan necesidades y mejoras para su barrio."
                        width="1800"
                        height="1013"
                        fetchpriority="high"
                    >
                </figure>
            </div>
        </div>
    </div>
</section>
@endsection
