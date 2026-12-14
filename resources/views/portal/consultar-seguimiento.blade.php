@extends('portal.layout')
@section('title', 'Consultar seguimiento')
@section('content')
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <h1 class="mb-3">Consultar seguimiento</h1>
            <p class="text-secondary">Ingresá el código privado que recibiste al registrar tu participación.</p>

            @if($errors->any())
                <div class="alert alert-danger">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>
            @endif

            <form method="POST" action="{{ route('seguimiento.buscar') }}" class="card">
                @csrf
                <div class="card-body">
                    <label class="form-label" for="codigo_seguimiento">Código de seguimiento</label>
                    <input class="form-control text-uppercase" id="codigo_seguimiento" name="codigo_seguimiento" maxlength="12" minlength="12" value="{{ old('codigo_seguimiento') }}" required>
                </div>
                <div class="card-footer">
                    <button class="btn btn-primary" type="submit">Consultar</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
