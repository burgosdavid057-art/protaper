@extends('layouts.protaper')
@section('title', 'Hoja de vida recibida — ' . $convocatoria->agencia)
@section('content')
<div style="max-width:560px; margin:2rem auto; text-align:center;">
    <div class="card">
        <p class="section-title" style="justify-content:center;">Hoja de vida recibida</p>
        <h1 style="font-size:1.35rem; font-weight:900; letter-spacing:-0.02em; margin:0 0 0.6rem;">¡Gracias!</h1>
        <p style="font-size:0.92rem; line-height:1.6; margin:0;">
            Tu hoja de vida para <strong>{{ $convocatoria->agencia }}</strong> quedó registrada.
            La coordinación de prácticas revisará las postulaciones y se comunicará contigo si pasas a la siguiente etapa.
        </p>
        <p style="font-size:0.8rem; color:var(--texto-2); margin:1rem 0 0;">Ya puedes cerrar esta página.</p>
    </div>
</div>
@endsection
