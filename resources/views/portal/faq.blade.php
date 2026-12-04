@extends('portal.layout')
@section('title', 'Preguntas frecuentes')
@section('content')
<div class="container py-5">
    <h1>Preguntas frecuentes</h1>
    <div class="accordion mt-4" id="faq">
        <div class="accordion-item">
            <h2 class="accordion-header"><button class="accordion-button" data-bs-toggle="collapse" data-bs-target="#faq1">¿Tengo que registrarme?</button></h2>
            <div id="faq1" class="accordion-collapse collapse show"><div class="accordion-body">No. El formulario público no requiere una cuenta.</div></div>
        </div>
        <div class="accordion-item">
            <h2 class="accordion-header"><button class="accordion-button collapsed" data-bs-toggle="collapse" data-bs-target="#faq2">¿Son obligatorios mis datos personales?</button></h2>
            <div id="faq2" class="accordion-collapse collapse"><div class="accordion-body">No. Los datos personales son opcionales y no aparecen en estadísticas públicas.</div></div>
        </div>
    </div>
</div>
@endsection
