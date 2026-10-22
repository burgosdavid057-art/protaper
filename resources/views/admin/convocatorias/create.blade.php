@extends('layouts.protaper')
@section('title', 'Nueva convocatoria — ' . config('portal.modulo'))
@section('content')

<div style="margin-bottom:1.5rem;">
    <a href="{{ route('admin.convocatorias.index') }}" style="font-size:0.8rem; color:var(--texto-2); text-decoration:none;">Convocatorias</a>
    <span style="color:var(--texto-3); margin:0 0.4rem;">/</span>
    <span style="font-size:0.8rem; color:var(--texto); font-weight:600;">Nueva</span>
    <h1 style="font-size:1.4rem; font-weight:900; letter-spacing:-0.02em; margin:0.25rem 0 0;">Nueva convocatoria</h1>
</div>

<div class="card" style="max-width:820px;">
    <form method="POST" action="{{ route('admin.convocatorias.store') }}">
        @csrf
        @include('admin.convocatorias._form')
        <div style="display:flex; gap:0.75rem; margin-top:1.5rem;">
            <button type="submit" class="btn-primary">Crear convocatoria</button>
            <a href="{{ route('admin.convocatorias.index') }}" class="btn-secondary" style="text-decoration:none;">Cancelar</a>
        </div>
    </form>
</div>
@endsection
