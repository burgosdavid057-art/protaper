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
    <title>{{ config('portal.marca', 'Promesas') }} · {{ config('portal.modulo', 'Evaluación de Talento') }}</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    @include('layouts._portal-skin')

    <style>
    /* Lienzo: el mismo degradado del portal. Los tokens ya cambian con el tema,
       así que esto sirve para claro y oscuro sin duplicar nada. */
    body.auth-shell{
        margin:0; min-height:100vh;
        display:flex; flex-direction:column; align-items:center; justify-content:center;
        gap:1.25rem; padding:2.5rem 1.25rem;
        font-family:var(--f-txt);
        font-size:15px; line-height:1.5; color:var(--pp-text);
        background:
            radial-gradient(700px 500px at 100% 0%, var(--a-10), transparent 60%),
            radial-gradient(600px 460px at 0% 100%, var(--a-05), transparent 60%),
            var(--pp-bg) fixed;
    }
    html.pp-dark body.auth-shell{
        background:
            radial-gradient(700px 500px at 100% 0%, var(--a-16), transparent 60%),
            radial-gradient(600px 460px at 0% 100%, var(--a-05), transparent 60%),
            var(--pp-bg) fixed;
    }

    /* Marca: el wordmark del Club, con el mismo tratamiento que en la cabecera
       de las apps (punto en rojo). Aquí no hay barra, así que va suelto. */
    .auth-marca{ text-align:center; }
    .auth-escudo{ display:block; width:96px; height:96px; margin:0 auto .9rem; object-fit:contain; }
    .auth-marca .app-logo{
        justify-content:center; border:none; padding:0; margin:0; font-size:26px; color:var(--pp-text);
    }
    /* El escudo grande va arriba; el chico de la cabecera sobra aquí. */
    .auth-marca .app-escudo{ display:none; }
    .auth-marca .app-logo .punto{ color:var(--pp-red); }
    .auth-marca .app-logo .logo-full{ color:var(--pp-soft); font-weight:600; }
    .auth-shell .pp-by{ padding:0; }
    .auth-marca small{
        display:block; margin-top:.3rem; color:var(--pp-soft); font-size:.75rem;
        letter-spacing:.06em; text-transform:uppercase; font-weight:700;
    }

    .auth-card{
        width:100%; max-width:420px; padding:1.75rem;
        background:var(--pp-card); border:1px solid var(--pp-border);
        border-radius:var(--pp-r-lg); box-shadow:var(--pp-shadow);
    }
    html.pp-dark .auth-card{ box-shadow:0 12px 30px rgba(0,0,0,.45); }

    /* ── Puente con los componentes de Breeze ─────────────────────────────── */
    .auth-card label{
        display:block; font-size:.82rem; font-weight:600;
        color:var(--pp-soft); margin-bottom:.4rem;
    }
    .auth-card input[type=email],
    .auth-card input[type=password],
    .auth-card input[type=text]{
        width:100%; font-family:inherit; font-size:.93rem;
        color:var(--pp-text); background:var(--pp-surface);
        border:1px solid var(--ctl-border); border-radius:var(--pp-r);
        padding:.6rem .8rem; box-shadow:none;
        transition:border-color .15s, box-shadow .15s;
    }
    .auth-card input:focus{
        outline:none; border-color:var(--pp-foco);
        box-shadow:0 0 0 3px color-mix(in srgb,var(--pp-foco) 25%,transparent);
    }
    .auth-card input::placeholder{ color:var(--pp-soft); }

    /* Botón principal = `.btn-p` del portal: rojo sólido, texto blanco.
       `!important` porque el componente de Breeze trae sus propias utilidades
       de Tailwind y no se quitan sin editarlo. */
    .auth-card button[type=submit]{
        display:inline-flex; align-items:center; justify-content:center; gap:.45rem;
        width:100%; margin-top:.25rem;
        font-family:inherit; font-size:.9rem; font-weight:700; line-height:1;
        text-transform:none !important; letter-spacing:normal !important;
        min-height:44px; padding:0 1.15rem !important; border-radius:var(--pp-r) !important;
        background:var(--pp-red-solido) !important; color:#fff !important;
        border:none !important; cursor:pointer; transition:background .15s;
    }
    .auth-card button[type=submit]:hover{ background:#bf3434 !important; }

    .auth-card a{ color:var(--pp-red-txt); font-size:.85rem; font-weight:600; text-decoration:none; }
    .auth-card a:hover{ text-decoration:underline; }

    /* Errores / estado de sesión (Breeze los pinta con clases de Tailwind) */
    .auth-card [class*="text-red"]{ color:var(--pp-red-txt) !important; font-size:.8rem; }
    .auth-card [class*="text-green"]{ color:var(--pp-green) !important; font-size:.85rem; }

    .auth-card input[type=checkbox]{
        width:16px; height:16px; accent-color:var(--pp-red-solido);
        border-radius:4px; vertical-align:middle;
    }
    .auth-card input[type=checkbox] + span{ color:var(--pp-soft); font-size:.85rem; }

    /* El toggle: aquí no hay barra donde ponerlo */
    .auth-tema{ position:fixed; top:1rem; right:1rem; z-index:10; }
    .auth-tema #ppToggle{ margin:0; background:var(--pp-card); color:var(--pp-soft); border-color:var(--ctl-border); }
    .auth-tema #ppToggle:hover{ color:var(--pp-text); background:var(--pp-surface); }

    @media (max-width:480px){ .auth-card{ padding:1.35rem; } }
    </style>
</head>
<body class="auth-shell">
    <div class="auth-tema">
        <button id="ppToggle" type="button" aria-pressed="false" aria-label="Cambiar tema" title="Cambiar tema">
                <svg class="pp-moon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg>
                <svg class="pp-sun" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg>
            </button>
    </div>

    <a href="/" class="auth-marca" style="text-decoration:none;">
        <img class="auth-escudo" src="{{ asset('img/promesas/escudo-160.png') }}" alt="Club Promesas Antioquia"
             width="96" height="96" onerror="this.style.display='none'">
        @include('layouts._logo')
        <small>Plataforma administrativa</small>
    </a>

    <div class="auth-card">
        {{ $slot }}
    </div>

    {{-- Crédito del equipo que lo construye, como el pie del portal. --}}
    <footer class="pp-by">
        <span>By</span>
        <img src="{{ asset('img/promesas/cape.png') }}" alt="CAPE" width="52" height="17">
    </footer>
</body>
</html>
