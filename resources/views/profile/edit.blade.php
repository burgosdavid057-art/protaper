@extends('layouts.protaper')
@section('title', 'Mi cuenta — ' . config('portal.modulo'))
@section('content')
{{--
  Mi cuenta: nombre, correo y contraseña. Antes usaba el layout suelto de
  Breeze (sin la cabecera de la app ni la marca de la instancia).
  "Eliminar cuenta" no se ofrece a un administrador: si borra la única cuenta
  de su instancia, queda por fuera del panel.
--}}
<div style="margin-bottom:1.5rem;">
    <h1 style="font-size:1.4rem; font-weight:900; letter-spacing:-0.02em; margin:0;">Mi cuenta</h1>
    <p style="font-size:0.88rem; color:var(--texto-2); margin:0.3rem 0 0;">Tus datos de acceso al panel.</p>
</div>

<div class="card" style="max-width:640px; margin-bottom:1.25rem;">
    @include('profile.partials.update-profile-information-form')
</div>

<div class="card" style="max-width:640px; margin-bottom:1.25rem;">
    @include('profile.partials.update-password-form')
</div>

@unless (auth()->user()->isAdmin())
<div class="card" style="max-width:640px;">
    @include('profile.partials.delete-user-form')
</div>
@endunless
@endsection
