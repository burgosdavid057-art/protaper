@extends('layouts.protaper')
@section('title', config('portal.marca') . ' · ' . config('portal.modulo'))
@section('content')
<div style="text-align:center; padding:4rem 0;">
    <div style="font-size:3rem; font-weight:900; letter-spacing:-2px; margin-bottom:1rem;">
        PRO<span style="color:#FFE000;">TAPER</span>
    </div>
    <p style="color:var(--texto-2); font-size:1.1rem; margin-bottom:2rem;">
        Plataforma de Evaluaciones Psicométricas
    </p>
    <a href="{{ route('login') }}" class="pt-btn-primary" style="text-decoration:none; font-size:1rem;">
        Iniciar sesión
    </a>
</div>
@endsection
