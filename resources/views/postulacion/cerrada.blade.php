@extends('layouts.protaper')
@section('title', 'Convocatoria cerrada — ' . $convocatoria->agencia)
@section('content')
<div style="max-width:560px; margin:2rem auto; text-align:center;">
    <div class="card">
        <p class="section-title" style="justify-content:center;">Convocatoria cerrada</p>
        <h1 style="font-size:1.3rem; font-weight:900; letter-spacing:-0.02em; margin:0 0 0.6rem;">{{ $convocatoria->agencia }}</h1>
        <p style="font-size:0.92rem; line-height:1.6; margin:0;">
            Esta convocatoria ya no recibe hojas de vida. Si crees que es un error, escríbele a la coordinación de prácticas.
        </p>
    </div>
</div>
@endsection
