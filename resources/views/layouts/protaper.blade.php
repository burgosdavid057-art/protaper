<!DOCTYPE html>
{{-- La clase del tema la resuelve el middleware TemaPortal en el servidor: así
     sobrevive al redirect a /login y no hay destello de tema equivocado. --}}
<html lang="es" class="{{ ($temaPortal ?? null) === "dark" ? "pp-dark" : "" }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', config('portal.marca') . ' · ' . config('portal.modulo'))</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    {{-- Capa de tema del Portal Promesas. Va DESPUÉS del sistema de diseño
         para poder remapear sus variables. Quitar este include devuelve
         ProTaper a su aspecto original sin tocar nada más. --}}
    @include('layouts._portal-skin')

    @stack('styles')
</head>
<body data-vista="{{ Route::currentRouteName() }}">
    {{-- Cabecera con la estructura de las apps del portal: wordmark + pestañas +
         borde inferior rojo. Referencia: portal/apps/camp-admin/index.html --}}
    <header class="app-header">
        <a href="{{ auth()->check() && auth()->user()->isAdmin() ? \App\Support\Portal::inicioAdmin() : '/' }}"
           style="text-decoration:none;">
            @include('layouts._logo')
        </a>

        @auth
        @if (auth()->user()->isAdmin())
            {{-- Las secciones del panel, que antes solo se alcanzaban por las
                 tarjetas del dashboard. `request()->routeIs()` marca la activa.
                 Solo las de los módulos activos en esta instancia. --}}
            @php
                $porModulo = [
                    'evaluacion' => [
                        ['admin.dashboard',      'admin.dashboard',     'Resumen'],
                        ['admin.invites',        'admin.invites*',      'Procesos'],
                        ['admin.cuestionarios',  'admin.cuestionarios*','Cuestionarios'],
                        ['admin.evaluados',      'admin.evaluados*',    'Evaluados'],
                        ['admin.compatibilidad', 'admin.compatibilidad','Compatibilidad'],
                    ],
                    'equipos'    => [
                        ['admin.equipos',        'admin.equipos*',      'Equipos'],
                    ],
                    'hojas_vida' => [
                        ['admin.convocatorias.index', 'admin.convocatorias*', 'Convocatorias'],
                    ],
                ];
                $secciones = [];
                foreach ($porModulo as $modulo => $items) {
                    if (\App\Support\Portal::tieneModulo($modulo)) {
                        $secciones = array_merge($secciones, $items);
                    }
                }
                // "Informes" del módulo de evaluación va al final, como siempre estuvo.
                if (\App\Support\Portal::tieneModulo('evaluacion')) {
                    $secciones[] = ['admin.reportes', 'admin.reportes*', 'Informes'];
                }
            @endphp
            <nav class="tabs">
                @foreach ($secciones as [$ruta, $patron, $etiqueta])
                    <a class="tab {{ request()->routeIs($patron) ? 'active' : '' }}"
                       href="{{ route($ruta) }}">{{ $etiqueta }}</a>
                @endforeach
            </nav>
        @endif
        @endauth

        <div class="hdr-right">
            @auth
                {{-- "‹ Portal" solo para el admin: el candidato externo no tiene nada
                     que hacer en el CRM del Club. Y solo si hay URL configurada, para
                     que ProTaper siga sirviendo como app suelta. --}}
                @if (config('portal.url') && auth()->user()->isAdmin())
                    <a class="pub-link" href="{{ config('portal.url') }}">‹ Portal</a>
                @endif
                <span class="hdr-user">{{ auth()->user()->name }}</span>
                @if (auth()->user()->isAdmin())
                    <a class="pub-link" href="{{ route('profile.edit') }}">Mi cuenta</a>
                @endif
                <form method="POST" action="{{ route('logout') }}" style="display:inline;">
                    @csrf
                    <button type="submit" class="pub-link">Cerrar sesión</button>
                </form>
            @endauth

            {{-- El toggle va al final, como en las apps. También para el candidato
                 sin sesión, que hace la prueba desde el celular. --}}
            <button id="ppToggle" type="button" aria-pressed="false" aria-label="Cambiar tema" title="Cambiar tema">
                <svg class="pp-moon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg>
                <svg class="pp-sun" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg>
            </button>
        </div>
    </header>

    <main class="main">
        @if(session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif
        @if(session('error'))
            <div class="alert alert-error">{{ session('error') }}</div>
        @endif
        @if(session('warning'))
            <div class="alert alert-warning">{{ session('warning') }}</div>
        @endif

        @yield('content')
    </main>

    {{-- Crédito del equipo que lo construye, como el pie del portal. Solo si la
         instancia lo configura: con otros clientes puede ir sin él. --}}
    @if ($credito = \App\Support\Portal::imagen('credito'))
    <footer class="pp-by">
        <span>By</span>
        <img src="{{ $credito }}" alt="CAPE" width="52" height="17">
    </footer>
    @endif

    @include('layouts._modulo')
    @stack('scripts')
</body>
</html>
