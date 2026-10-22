<!DOCTYPE html>
{{--
  layouts/guest — Pantallas de autenticación (login, registro, recuperar clave…).

  Antes era el layout de Breeze tal cual: Tailwind por defecto, fondo gris,
  fuente Figtree desde un CDN y el LOGO DE LARAVEL. Es la primera pantalla que
  ve cualquiera, así que quedaba fuera de todo: del sistema de diseño y del tema
  del portal.

  Aquí no se replica el sistema de diseño completo (esas 250 líneas viven en
  `protaper.blade.php` y estos 7 formularios no las necesitan). Se usa
  `_portal-skin` para los tokens `--pp-*` y todo el estilo de abajo está escrito
  con esos tokens: **el tema se voltea solo**, sin reglas duplicadas por tema.

  PUENTE CON BREEZE: las vistas de auth usan componentes que escupen clases de
  Tailwind (x-text-input, x-primary-button…). No se tocan; se sobrescriben por
  selector de elemento dentro de `.auth-card`, que gana en especificidad y va
  después de app.css en el <head>.
--}}
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="{{ ($temaPortal ?? null) === 'dark' ? 'pp-dark' : '' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('portal.marca') }} · {{ config('portal.modulo') }}</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    @include('layouts._portal-skin')
</head>
<body class="auth-shell">
    <div class="auth-tema">
        <button id="ppToggle" type="button" aria-pressed="false" aria-label="Cambiar tema" title="Cambiar tema">
                <svg class="pp-moon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg>
                <svg class="pp-sun" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg>
            </button>
    </div>

    <a href="/" class="auth-marca" style="text-decoration:none;">
        @if ($logoGrande = \App\Support\Portal::imagen('logo_grande'))
            @if (\App\Support\Portal::logoHorizontal())
                <img class="auth-escudo auth-escudo--horizontal" src="{{ $logoGrande }}" alt="{{ config('portal.institucion') }}"
                     onerror="this.style.display='none'">
            @else
                <img class="auth-escudo" src="{{ $logoGrande }}" alt="{{ config('portal.institucion') }}"
                     width="96" height="96" onerror="this.style.display='none'">
            @endif
        @endif
        @include('layouts._logo')
        <small>Plataforma administrativa</small>
    </a>

    <div class="auth-card">
        {{ $slot }}
    </div>

    {{-- Crédito del equipo que lo construye, como el pie del portal. Solo si la
         instancia lo configura. --}}
    @if ($credito = \App\Support\Portal::imagen('credito'))
    <footer class="pp-by">
        <span>By</span>
        <img src="{{ $credito }}" alt="CAPE" width="52" height="17">
    </footer>
    @endif
</body>
</html>
