<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'ProTaper — Evaluaciones')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        :root {
            --negro: #0D0D0D;
            --amarillo: #FFE000;
            --amarillo-hover: #E6C900;
            --gris-bg: #F4F4F4;
            --gris-borde: #E0E0E0;
            --gris-texto: #555555;
            --blanco: #FFFFFF;
            --rojo: #CC2200;
            --verde: #1A7A3C;
            --fuente: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
        }

        body {
            background: var(--gris-bg);
            font-family: var(--fuente);
            font-size: 15px;
            color: var(--negro);
            line-height: 1.5;
        }

        /* ── Navegación ── */
        .nav {
            background: var(--negro);
            border-bottom: 3px solid var(--amarillo);
            padding: 0 2rem;
            height: 58px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            position: sticky;
            top: 0;
            z-index: 100;
        }

        .nav-logo {
            display: flex;
            align-items: center;
            gap: 12px;
            text-decoration: none;
        }

        .nav-logo svg { width: 36px; height: 36px; flex-shrink: 0; }

        .nav-logo-text {
            display: flex;
            flex-direction: column;
            line-height: 1;
        }

        .nav-logo-text .marca {
            font-size: 1.1rem;
            font-weight: 900;
            letter-spacing: 0.08em;
            color: var(--amarillo);
        }

        .nav-logo-text .submarca {
            font-size: 0.65rem;
            color: #888;
            letter-spacing: 0.12em;
            text-transform: uppercase;
            margin-top: 2px;
        }

        .nav-divider {
            width: 1px;
            height: 28px;
            background: #333;
        }

        .nav-right {
            display: flex;
            align-items: center;
            gap: 1.5rem;
        }

        .nav-user {
            font-size: 0.82rem;
            color: #999;
        }

        .nav-logout {
            font-size: 0.82rem;
            color: var(--amarillo);
            background: none;
            border: 1px solid #333;
            padding: 0.35rem 0.85rem;
            border-radius: 4px;
            cursor: pointer;
            font-family: var(--fuente);
            transition: border-color 0.15s;
        }
        .nav-logout:hover { border-color: var(--amarillo); }

        /* ── Contenido principal ── */
        .main {
            max-width: 1100px;
            margin: 0 auto;
            padding: 2rem 1.5rem 4rem;
        }

        /* ── Tarjetas ── */
        .card {
            background: var(--blanco);
            border: 1px solid var(--gris-borde);
            border-radius: 6px;
            padding: 1.75rem;
        }

        .card-tight { padding: 1.25rem 1.75rem; }

        /* ── Botones ── */
        .btn-primary {
            display: inline-block;
            background: var(--amarillo);
            color: var(--negro);
            font-weight: 700;
            font-size: 0.92rem;
            padding: 0.65rem 1.5rem;
            border-radius: 4px;
            border: none;
            cursor: pointer;
            font-family: var(--fuente);
            text-decoration: none;
            transition: background 0.15s;
            letter-spacing: 0.02em;
        }
        .btn-primary:hover { background: var(--amarillo-hover); }
        .btn-primary:disabled { opacity: 0.4; cursor: not-allowed; }

        .btn-secondary {
            display: inline-block;
            background: var(--negro);
            color: var(--blanco);
            font-weight: 600;
            font-size: 0.88rem;
            padding: 0.6rem 1.25rem;
            border-radius: 4px;
            border: none;
            cursor: pointer;
            font-family: var(--fuente);
            text-decoration: none;
        }
        .btn-secondary:hover { background: #222; }

        .btn-ghost {
            display: inline-block;
            background: none;
            color: var(--gris-texto);
            font-size: 0.85rem;
            padding: 0.5rem 0.75rem;
            border: 1px solid var(--gris-borde);
            border-radius: 4px;
            cursor: pointer;
            font-family: var(--fuente);
            text-decoration: none;
        }
        .btn-ghost:hover { border-color: #aaa; color: var(--negro); }

        /* ── Formularios ── */
        .form-group { margin-bottom: 1.1rem; }

        .form-label {
            display: block;
            font-size: 0.82rem;
            font-weight: 700;
            letter-spacing: 0.04em;
            color: #333;
            margin-bottom: 0.4rem;
            text-transform: uppercase;
        }

        .form-input {
            width: 100%;
            padding: 0.6rem 0.75rem;
            border: 1px solid var(--gris-borde);
            border-radius: 4px;
            font-family: var(--fuente);
            font-size: 0.92rem;
            color: var(--negro);
            background: #fafafa;
            transition: border-color 0.15s, background 0.15s;
        }
        .form-input:focus {
            outline: none;
            border-color: var(--negro);
            background: var(--blanco);
        }

        .form-error {
            font-size: 0.78rem;
            color: var(--rojo);
            margin-top: 0.3rem;
            font-weight: 500;
        }

        /* ── Tablas ── */
        .tabla { width: 100%; border-collapse: collapse; font-size: 0.88rem; }
        .tabla thead tr { border-bottom: 2px solid var(--negro); }
        .tabla th {
            text-align: left;
            padding: 0.65rem 1rem;
            font-size: 0.75rem;
            font-weight: 700;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: #555;
        }
        .tabla td {
            padding: 0.75rem 1rem;
            border-bottom: 1px solid #F0F0F0;
            vertical-align: middle;
        }
        .tabla tbody tr:hover { background: #FAFAFA; }
        .tabla tbody tr:last-child td { border-bottom: none; }

        /* ── Badges ── */
        .badge {
            display: inline-block;
            padding: 0.2rem 0.65rem;
            border-radius: 3px;
            font-size: 0.72rem;
            font-weight: 700;
            letter-spacing: 0.05em;
            text-transform: uppercase;
        }
        .badge-amarillo { background: var(--amarillo); color: var(--negro); }
        .badge-negro    { background: var(--negro);    color: var(--blanco); }
        .badge-verde    { background: #D4EDDA;         color: #1A5C2E;      }
        .badge-rojo     { background: #FCE8E8;         color: #9B1C1C;      }
        .badge-gris     { background: #E8E8E8;         color: #444;         }
        .badge-azul     { background: #E0ECFF;         color: #1A3D7A;      }

        /* ── Alertas ── */
        .alert {
            padding: 0.85rem 1.1rem;
            border-radius: 4px;
            font-size: 0.88rem;
            margin-bottom: 1.25rem;
            border-left: 4px solid;
        }
        .alert-success { background: #EFFAF3; border-color: var(--verde); color: #1A5C2E; }
        .alert-error   { background: #FEF2F2; border-color: var(--rojo);  color: #7F1D1D; }
        .alert-warning { background: #FFFBEB; border-color: #D97706;      color: #78350F; }
        .alert-info    { background: #EFF6FF; border-color: #2563EB;      color: #1E3A6E; }

        /* ── Utilidades ── */
        .grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; }
        .grid-3 { display: grid; grid-template-columns: repeat(3, 1fr); gap: 1rem; }
        .grid-4 { display: grid; grid-template-columns: repeat(4, 1fr); gap: 1rem; }
        .mt-1 { margin-top: 0.75rem; }
        .mt-2 { margin-top: 1.25rem; }
        .mt-3 { margin-top: 2rem; }
        .mb-1 { margin-bottom: 0.75rem; }
        .mb-2 { margin-bottom: 1.25rem; }
        .separator { border: none; border-top: 1px solid var(--gris-borde); margin: 1.5rem 0; }

        /* ── Títulos de sección ── */
        .section-title {
            font-size: 0.72rem;
            font-weight: 700;
            letter-spacing: 0.1em;
            text-transform: uppercase;
            color: #888;
            margin-bottom: 1rem;
            padding-bottom: 0.5rem;
            border-bottom: 1px solid var(--gris-borde);
        }

        h1.page-title {
            font-size: 1.5rem;
            font-weight: 900;
            letter-spacing: -0.03em;
            margin-bottom: 0.25rem;
        }

        .page-subtitle {
            font-size: 0.88rem;
            color: var(--gris-texto);
        }

        /* ── File upload ── */
        .file-upload-label {
            display: block;
            padding: 0.7rem 1rem;
            border: 1.5px dashed var(--gris-borde);
            border-radius: 4px;
            background: #fafafa;
            cursor: pointer;
            font-size: 0.85rem;
            color: var(--gris-texto);
            transition: border-color 0.15s;
            text-align: center;
        }
        .file-upload-label:hover { border-color: var(--negro); color: var(--negro); }
        .file-upload-label input[type=file] { display: none; }

        /* ── Stat cards ── */
        .stat-card {
            background: var(--blanco);
            border: 1px solid var(--gris-borde);
            border-radius: 6px;
            padding: 1.25rem 1.5rem;
        }
        .stat-card .stat-value {
            font-size: 2.25rem;
            font-weight: 900;
            line-height: 1;
            margin-bottom: 0.25rem;
        }
        .stat-card .stat-label {
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.07em;
            color: #777;
        }

        @media (max-width: 640px) {
            .grid-2, .grid-3, .grid-4 { grid-template-columns: 1fr; }
            .main { padding: 1rem 1rem 3rem; }
        }
    </style>
    @stack('styles')
</head>
<body>
    <nav class="nav">
        <a href="{{ auth()->check() ? (auth()->user()->isAdmin() ? route('admin.dashboard') : route('evaluacion.inicio')) : '/' }}" class="nav-logo">
            {{-- Logo SVG ProTaper --}}
            <svg viewBox="0 0 36 36" fill="none" xmlns="http://www.w3.org/2000/svg">
                <circle cx="18" cy="18" r="18" fill="#FFE000"/>
                <circle cx="18" cy="18" r="12" fill="#0D0D0D"/>
                <circle cx="18" cy="18" r="5" fill="#FFE000"/>
                <rect x="16.5" y="4" width="3" height="5" rx="1.5" fill="#0D0D0D"/>
                <rect x="16.5" y="27" width="3" height="5" rx="1.5" fill="#0D0D0D"/>
                <rect x="4" y="16.5" width="5" height="3" rx="1.5" fill="#0D0D0D"/>
                <rect x="27" y="16.5" width="5" height="3" rx="1.5" fill="#0D0D0D"/>
                <rect x="7.5" y="7.5" width="3" height="5" rx="1.5" fill="#0D0D0D" transform="rotate(45 7.5 7.5)"/>
                <rect x="25.5" y="7.5" width="3" height="5" rx="1.5" fill="#0D0D0D" transform="rotate(-45 25.5 7.5)"/>
                <rect x="7.5" y="28.5" width="3" height="5" rx="1.5" fill="#0D0D0D" transform="rotate(-45 7.5 28.5)"/>
                <rect x="25.5" y="28.5" width="3" height="5" rx="1.5" fill="#0D0D0D" transform="rotate(45 25.5 28.5)"/>
            </svg>
            <div class="nav-logo-text">
                <span class="marca">PROTAPER</span>
                <span class="submarca">Evaluaciones</span>
            </div>
        </a>

        @auth
        <div class="nav-right">
            <span class="nav-user">{{ auth()->user()->name }}</span>
            <form method="POST" action="{{ route('logout') }}" style="display:inline;">
                @csrf
                <button type="submit" class="nav-logout">Cerrar sesión</button>
            </form>
        </div>
        @endauth
    </nav>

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

    @stack('scripts')
</body>
</html>
