<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'ProTaper Evaluaciones')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        :root {
            --pt-black: #0D0D0D;
            --pt-yellow: #FFE000;
            --pt-gray: #F5F5F5;
        }
        body { background: var(--pt-gray); font-family: 'Inter', sans-serif; }
        .pt-btn-primary {
            background: var(--pt-yellow);
            color: var(--pt-black);
            font-weight: 700;
            padding: 0.65rem 1.5rem;
            border-radius: 6px;
            border: none;
            cursor: pointer;
            transition: opacity 0.15s;
        }
        .pt-btn-primary:hover { opacity: 0.85; }
        .pt-btn-secondary {
            background: var(--pt-black);
            color: var(--pt-yellow);
            font-weight: 700;
            padding: 0.65rem 1.5rem;
            border-radius: 6px;
            border: none;
            cursor: pointer;
        }
        .pt-card {
            background: #fff;
            border-radius: 12px;
            padding: 2rem;
            box-shadow: 0 2px 12px rgba(0,0,0,.06);
        }
        .pt-badge {
            display: inline-block;
            padding: 0.25rem 0.75rem;
            border-radius: 999px;
            font-size: 0.78rem;
            font-weight: 700;
        }
        .pt-badge-yellow { background: var(--pt-yellow); color: var(--pt-black); }
        .pt-badge-black  { background: var(--pt-black);  color: #fff; }
        .pt-badge-green  { background: #16a34a;           color: #fff; }
        .pt-badge-red    { background: #dc2626;            color: #fff; }
    </style>
    @stack('styles')
</head>
<body>
    <!-- Nav -->
    <nav style="background:var(--pt-black); padding: 0.85rem 2rem; display:flex; align-items:center; justify-content:space-between;">
        <div style="display:flex; align-items:center; gap:1rem;">
            <span style="color:var(--pt-yellow); font-size:1.3rem; font-weight:900; letter-spacing:-1px;">PRO<span style="color:#fff;">TAPER</span></span>
            <span style="color:#555; font-size:1.2rem;">|</span>
            <span style="color:#aaa; font-size:0.85rem;">Plataforma de Evaluaciones</span>
        </div>
        @auth
        <div style="display:flex; align-items:center; gap:1.5rem;">
            <span style="color:#aaa; font-size:0.85rem;">{{ auth()->user()->name }}</span>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" style="color:var(--pt-yellow); background:none; border:none; cursor:pointer; font-size:0.85rem;">Cerrar sesión</button>
            </form>
        </div>
        @endauth
    </nav>

    <main style="max-width:960px; margin:2.5rem auto; padding:0 1.5rem;">
        @if(session('success'))
            <div style="background:#f0fdf4; border:1px solid #16a34a; color:#15803d; padding:1rem; border-radius:8px; margin-bottom:1.5rem;">
                {{ session('success') }}
            </div>
        @endif
        @if(session('error'))
            <div style="background:#fef2f2; border:1px solid #dc2626; color:#dc2626; padding:1rem; border-radius:8px; margin-bottom:1.5rem;">
                {{ session('error') }}
            </div>
        @endif

        @yield('content')
    </main>

    @stack('scripts')
</body>
</html>
