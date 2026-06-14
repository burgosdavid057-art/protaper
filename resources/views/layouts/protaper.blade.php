<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'ProTaper — Evaluaciones')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
    /* =================================================================
       PROTAPER — Sistema de diseno de alto contraste
       Negro #0D0D0D dominante + Amarillo #FFE000 de impacto.
       ================================================================= */
    :root{
      --negro:#0D0D0D; --negro-2:#1A1A1A; --negro-3:#242424;
      --amarillo:#FFE000; --amarillo-hover:#E6C900; --amarillo-dark:#C9B200;

      --blanco:#FFFFFF;
      --gris-bg:#E8E8E8; --gris-bg-2:#DEDEDE; --gris-superficie:#F4F4F4;

      --borde:#D2D2D2; --borde-fuerte:#1A1A1A; --borde-tabla:#DADADA;
      --gris-borde:#D2D2D2; /* alias de compatibilidad con vistas existentes */

      --texto:#0D0D0D; --texto-2:#3A3A3A; --texto-3:#5E5E5E; --texto-inv:#FFFFFF;
      --gris-texto:#3A3A3A;

      --verde:#1A7A3C; --verde-bg:#E4F3E9; --verde-dark:#0F4A24;
      --rojo:#CC2200; --rojo-bg:#FBE7E3; --rojo-dark:#7E1500;
      --azul:#1A4FB0; --azul-bg:#E6EEFB; --azul-dark:#102E66;
      --naranja:#C25E00; --ambar-bg:#FFF6D6; --ambar-dark:#5C2D00;

      --sh-1:0 1px 0 rgba(0,0,0,.04), 0 2px 6px rgba(0,0,0,.10);
      --sh-2:0 2px 0 rgba(0,0,0,.05), 0 6px 18px rgba(0,0,0,.14);
      --sh-hard:4px 4px 0 var(--negro);
      --sh-hard-amar:4px 4px 0 var(--amarillo);
      --foco:0 0 0 3px rgba(255,224,0,.65);

      --radio:6px; --radio-sm:4px; --radio-pill:999px;
      --font:'Inter','Segoe UI',system-ui,-apple-system,BlinkMacSystemFont,Roboto,Arial,sans-serif;
    }

    *,*::before,*::after{ box-sizing:border-box; }
    html{ -webkit-text-size-adjust:100%; }
    body{
      margin:0; font-family:var(--font); font-size:15px; line-height:1.5;
      color:var(--texto); background:var(--gris-bg);
      -webkit-font-smoothing:antialiased; text-rendering:optimizeLegibility;
    }
    a{ color:inherit; text-decoration:none; }
    img,svg{ display:block; max-width:100%; }
    button{ font-family:inherit; }
    strong,b{ font-weight:800; }
    ::selection{ background:var(--amarillo); color:var(--negro); }

    /* ---- NAV ---- */
    .nav{
      display:flex; align-items:center; justify-content:space-between; gap:1.5rem;
      background:var(--negro); border-bottom:4px solid var(--amarillo);
      padding:0 1.5rem; height:62px; position:sticky; top:0; z-index:100;
      box-shadow:0 4px 16px rgba(0,0,0,.35);
    }
    .nav-logo{ display:inline-flex; align-items:center; gap:.6rem; }
    .nav-logo svg{ height:26px; width:auto; }
    .nav-right{ display:flex; align-items:center; gap:1rem; }
    .nav-user{ color:#EDEDED; font-size:.85rem; font-weight:700; display:flex; align-items:center; gap:.5rem; }
    .nav-user::before{ content:""; width:24px; height:24px; background:var(--amarillo); border:2px solid var(--blanco); flex:0 0 auto; }
    .nav-logout{
      display:inline-flex; align-items:center; gap:.4rem;
      background:transparent; color:var(--amarillo);
      border:2px solid var(--amarillo); border-radius:var(--radio-sm);
      padding:.4rem .9rem; font-weight:800; font-size:.78rem;
      text-transform:uppercase; letter-spacing:.04em; cursor:pointer;
      transition:background .12s, color .12s;
    }
    .nav-logout:hover{ background:var(--amarillo); color:var(--negro); }

    /* ---- MAIN ---- */
    .main{ max-width:1180px; margin:0 auto; padding:2rem 1.5rem 3rem; }

    /* ---- TITULOS ---- */
    h1.page-title{
      font-size:2rem; font-weight:900; letter-spacing:-.03em; line-height:1.05;
      color:var(--negro); margin:0 0 .35rem; padding-left:.85rem;
      border-left:7px solid var(--amarillo);
    }
    .page-subtitle{ font-size:.95rem; font-weight:500; color:var(--texto-2); margin:0 0 1.6rem; }
    .section-title{
      display:flex; align-items:center; gap:.55rem;
      font-size:.8rem; font-weight:800; text-transform:uppercase; letter-spacing:.08em;
      color:var(--negro); margin:0 0 1rem; padding-bottom:.5rem;
      border-bottom:2px solid var(--negro);
    }
    .section-title::before{ content:""; width:10px; height:10px; background:var(--amarillo); display:inline-block; flex:0 0 auto; }
    .text-strong{ color:var(--negro); font-weight:700; }
    .text-muted{ color:var(--texto-3); }

    /* ---- CARDS ---- */
    .card{
      position:relative; background:var(--blanco);
      border:1.5px solid var(--borde); border-top:3px solid var(--negro);
      border-radius:var(--radio); padding:1.5rem; box-shadow:var(--sh-1); margin-bottom:1.25rem;
    }
    .card-tight{
      background:var(--blanco); border:1.5px solid var(--borde);
      border-radius:var(--radio); padding:1rem 1.1rem; box-shadow:var(--sh-1);
    }
    a.card, a.card-tight{ display:block; transition:transform .12s ease, box-shadow .12s ease; }
    a.card:hover, a.card-tight:hover{ transform:translate(-2px,-2px); box-shadow:var(--sh-hard); }

    /* ---- STAT / KPI ---- */
    .stat-card{
      position:relative; overflow:hidden; background:var(--negro);
      border:1.5px solid var(--negro); border-radius:var(--radio);
      padding:1.4rem 1.5rem; box-shadow:var(--sh-2);
    }
    .stat-card::before{ content:""; position:absolute; top:0; left:0; right:0; height:4px; background:var(--amarillo); }
    .stat-value{ display:block; font-size:2.6rem; font-weight:900; line-height:1; letter-spacing:-.04em; color:var(--amarillo); margin-bottom:.35rem; }
    .stat-label{ display:block; font-size:.72rem; font-weight:700; text-transform:uppercase; letter-spacing:.07em; color:#C9C9C9; }
    .stat-card.kpi-accent{ background:var(--amarillo); border-color:var(--amarillo); }
    .stat-card.kpi-accent::before{ background:var(--negro); }
    .stat-card.kpi-accent .stat-value{ color:var(--negro); }
    .stat-card.kpi-accent .stat-label{ color:#3A3300; }
    .stat-card.is-light{ background:var(--blanco); border-color:var(--borde-fuerte); }
    .stat-card.is-light::before{ background:var(--amarillo); }
    .stat-card.is-light .stat-value{ color:var(--negro); }
    .stat-card.is-light .stat-label{ color:var(--texto-2); }

    /* ---- BOTONES ---- */
    .btn-primary,.btn-secondary,.btn-ghost{
      display:inline-flex; align-items:center; justify-content:center; gap:.45rem;
      font-family:inherit; font-size:.92rem; font-weight:800; line-height:1;
      letter-spacing:.03em; text-transform:uppercase;
      padding:.7rem 1.4rem; border-radius:var(--radio-sm); cursor:pointer; white-space:nowrap;
      transition:transform .08s ease, box-shadow .12s ease, background .12s ease, color .12s ease;
    }
    .btn-primary{ background:var(--amarillo); color:var(--negro); border:2px solid var(--negro); box-shadow:var(--sh-hard); }
    .btn-primary:hover{ background:var(--amarillo-hover); transform:translate(-1px,-1px); box-shadow:5px 5px 0 var(--negro); }
    .btn-primary:active{ transform:translate(2px,2px); box-shadow:1px 1px 0 var(--negro); }
    .btn-secondary{ background:var(--negro); color:var(--texto-inv); border:2px solid var(--negro); box-shadow:var(--sh-hard-amar); }
    .btn-secondary:hover{ background:var(--negro-3); transform:translate(-1px,-1px); box-shadow:5px 5px 0 var(--amarillo); }
    .btn-secondary:active{ transform:translate(2px,2px); box-shadow:1px 1px 0 var(--amarillo); }
    .btn-ghost{ background:var(--blanco); color:var(--negro); border:1.5px solid var(--negro); box-shadow:none; }
    .btn-ghost:hover{ background:var(--negro); color:var(--amarillo); }
    .btn-primary:disabled,.btn-secondary:disabled,.btn-ghost:disabled,
    .btn-primary[disabled],.btn-secondary[disabled],.btn-ghost[disabled]{ opacity:.45; cursor:not-allowed; transform:none; box-shadow:none; }
    .btn-primary:focus-visible,.btn-secondary:focus-visible,.btn-ghost:focus-visible{ outline:none; box-shadow:var(--foco); }
    .btn-block{ width:100%; }

    /* ---- FORMULARIOS ---- */
    .form-group{ margin-bottom:1.15rem; }
    .form-label{ display:block; font-size:.8rem; font-weight:800; text-transform:uppercase; letter-spacing:.04em; color:var(--negro); margin-bottom:.45rem; }
    .form-input{
      width:100%; font-family:inherit; font-size:.95rem; color:var(--negro);
      background:var(--blanco); border:2px solid #C7C7C7; border-radius:var(--radio-sm);
      padding:.65rem .8rem; transition:border-color .12s, box-shadow .12s, background .12s;
    }
    .form-input::placeholder{ color:#8A8A8A; }
    .form-input:focus{ outline:none; border-color:var(--negro); box-shadow:var(--foco); }
    textarea.form-input{ min-height:110px; resize:vertical; }
    select.form-input{
      appearance:none;
      background-image:linear-gradient(45deg,transparent 50%,var(--negro) 50%),linear-gradient(135deg,var(--negro) 50%,transparent 50%);
      background-position:calc(100% - 18px) 55%, calc(100% - 12px) 55%;
      background-size:6px 6px, 6px 6px; background-repeat:no-repeat; padding-right:2.2rem;
    }
    .form-error{ display:block; margin-top:.4rem; font-size:.8rem; font-weight:700; color:var(--rojo); }
    .form-input.has-error{ border-color:var(--rojo); box-shadow:0 0 0 3px rgba(204,34,0,.18); }
    .file-upload-label{
      display:flex; flex-direction:column; align-items:center; justify-content:center;
      gap:.4rem; text-align:center; font-size:.85rem; font-weight:700; color:var(--negro);
      background:var(--gris-superficie); border:2px dashed var(--negro); border-radius:var(--radio);
      padding:1.4rem 1rem; cursor:pointer; transition:background .12s, border-color .12s;
    }
    .file-upload-label:hover{ background:var(--ambar-bg); border-color:var(--amarillo-dark); }
    .file-upload-label small{ color:var(--texto-3); font-weight:600; }

    /* ---- TABLA ---- */
    .table-wrap{ width:100%; overflow-x:auto; -webkit-overflow-scrolling:touch; border:1.5px solid var(--borde-fuerte); border-radius:var(--radio); }
    .tabla{ width:100%; border-collapse:separate; border-spacing:0; background:var(--blanco); font-size:.9rem; border-radius:var(--radio); overflow:hidden; }
    .tabla thead th{
      background:var(--negro); color:var(--amarillo);
      font-size:.72rem; font-weight:800; text-transform:uppercase; letter-spacing:.06em;
      text-align:left; padding:.85rem 1rem; white-space:nowrap; border-bottom:3px solid var(--amarillo);
    }
    .tabla tbody td{ padding:.8rem 1rem; color:var(--texto); vertical-align:middle; border-bottom:1px solid var(--borde-tabla); }
    .tabla tbody tr:last-child td{ border-bottom:none; }
    .tabla tbody tr:nth-child(even) td{ background:#FAFAFA; }
    .tabla tbody tr:hover td{ background:var(--ambar-bg); }

    /* ---- BADGES ---- */
    .badge{
      display:inline-flex; align-items:center; gap:.3rem; padding:.25rem .7rem;
      border-radius:var(--radio-sm); font-size:.72rem; font-weight:800;
      text-transform:uppercase; letter-spacing:.04em; line-height:1.3;
      border:1.5px solid transparent; white-space:nowrap;
    }
    .badge-amarillo{ background:var(--amarillo); color:var(--negro); border-color:var(--negro); }
    .badge-negro{ background:var(--negro); color:var(--amarillo); border-color:var(--negro); }
    .badge-verde{ background:var(--verde); color:var(--blanco); }
    .badge-rojo{ background:var(--rojo); color:var(--blanco); }
    .badge-gris{ background:#2B2B2B; color:var(--blanco); }
    .badge-azul{ background:var(--azul); color:var(--blanco); }

    /* ---- ALERTAS ---- */
    .alert{ border:1.5px solid; border-left-width:6px; border-radius:var(--radio-sm); padding:.9rem 1.1rem; font-size:.9rem; font-weight:600; margin-bottom:1.25rem; }
    .alert strong{ font-weight:800; }
    .alert-success{ background:var(--verde-bg); border-color:var(--verde); color:var(--verde-dark); }
    .alert-error{ background:var(--rojo-bg); border-color:var(--rojo); color:var(--rojo-dark); }
    .alert-warning{ background:var(--ambar-bg); border-color:var(--naranja); color:var(--ambar-dark); }
    .alert-info{ background:var(--azul-bg); border-color:var(--azul); color:var(--azul-dark); }

    /* ---- GRIDS ---- */
    .grid-2,.grid-3,.grid-4{ display:grid; gap:1.25rem; margin-bottom:1.25rem; }
    .grid-2{ grid-template-columns:repeat(2,1fr); }
    .grid-3{ grid-template-columns:repeat(3,1fr); }
    .grid-4{ grid-template-columns:repeat(4,1fr); }

    /* ---- SEPARADOR / MARGENES ---- */
    .separator{ height:0; border:none; border-top:2px solid var(--negro); margin:1.5rem 0; opacity:1; }
    .mt-1{ margin-top:.5rem; } .mt-2{ margin-top:1rem; } .mt-3{ margin-top:1.5rem; }
    .mb-1{ margin-bottom:.5rem; } .mb-2{ margin-bottom:1rem; } .mb-3{ margin-bottom:1.5rem; }

    /* ---- PROGRESO ---- */
    .progress-bar{ position:relative; width:100%; height:12px; background:var(--negro-2); border:1.5px solid var(--negro); border-radius:var(--radio-pill); overflow:hidden; }
    .progress-bar-fill{ display:block; height:100%; background:var(--amarillo); border-radius:var(--radio-pill); transition:width .3s ease; }
    .progress-bar-fill.is-low{ background:var(--rojo); }
    .progress-bar-fill.is-high{ background:var(--verde); }

    /* ---- TIMER ---- */
    .timer-pill{
      display:inline-flex; align-items:center; gap:.45rem;
      background:var(--negro); color:var(--amarillo);
      border:2px solid var(--amarillo); border-radius:var(--radio-pill);
      padding:.45rem 1rem; font-weight:900; font-size:1.1rem;
      font-variant-numeric:tabular-nums; letter-spacing:.02em;
    }
    .timer-pill.is-warning{ background:var(--amarillo); color:var(--negro); border-color:var(--negro); }
    .timer-pill.is-urgent{ background:var(--rojo); color:var(--blanco); border-color:var(--negro); animation:protaper-pulse 1s infinite; }
    @keyframes protaper-pulse{ 50%{ opacity:.55; } }

    /* ---- WIZARD ---- */
    .wizard-nav{ display:flex; align-items:center; justify-content:space-between; gap:.75rem; margin-top:1.5rem; }
    .wizard-dots{ display:flex; flex-wrap:wrap; gap:.4rem; }
    .wizard-dot{
      width:30px; height:30px; border-radius:50%; background:var(--blanco); color:var(--negro);
      border:2px solid var(--negro); font-weight:900; font-size:.8rem; flex:0 0 auto; cursor:pointer;
      display:inline-flex; align-items:center; justify-content:center; transition:all .12s;
    }
    .wizard-dot.is-active{ background:var(--amarillo); color:var(--negro); transform:scale(1.12); }
    .wizard-dot.is-done{ background:var(--negro); color:var(--amarillo); }
    .wizard-dot.is-skipped{ border-color:var(--rojo); color:var(--rojo); }

    /* ---- DOC CHIP ---- */
    .doc-chip{
      display:flex; align-items:center; gap:.6rem; max-width:100%;
      background:var(--blanco); border:1.5px solid var(--negro); border-radius:var(--radio-sm);
      padding:.45rem .65rem; font-size:.85rem; font-weight:700; color:var(--negro);
    }
    .doc-chip .doc-icon{ width:14px; height:18px; background:var(--amarillo); border:2px solid var(--negro); border-radius:1px; flex:0 0 auto; }
    .doc-chip .doc-name{ overflow:hidden; text-overflow:ellipsis; white-space:nowrap; flex:1 1 auto; min-width:0; }
    .doc-chip .doc-remove{
      flex:0 0 auto; background:var(--negro); color:var(--amarillo); border:none; border-radius:3px;
      width:22px; height:22px; cursor:pointer; font-weight:900; line-height:1; font-size:.95rem;
    }
    .doc-chip .doc-remove:hover{ background:var(--rojo); color:var(--blanco); }

    /* ---- RESPONSIVE ---- */
    @media (max-width:640px){
      body{ font-size:14px; }
      .nav{ flex-wrap:wrap; height:auto; padding:.6rem 1rem; gap:.6rem; }
      .nav-right{ width:100%; justify-content:space-between; gap:.6rem; }
      .main{ padding:1.25rem 1rem 2rem; }
      h1.page-title{ font-size:1.5rem; padding-left:.6rem; border-left-width:5px; }
      .grid-2,.grid-3,.grid-4{ grid-template-columns:1fr; gap:1rem; }
      .card{ padding:1.1rem; }
      .stat-card{ padding:1.1rem 1.2rem; }
      .stat-value{ font-size:2.1rem; }
    }
    @media (prefers-reduced-motion:reduce){ *{ transition:none !important; animation:none !important; } }
    </style>
    @stack('styles')
</head>
<body>
    <nav class="nav">
        <a href="{{ auth()->check() ? (auth()->user()->isAdmin() ? route('admin.dashboard') : route('evaluacion.inicio')) : '/' }}" class="nav-logo">
            {{-- Logo oficial ProTaper --}}
            <svg clip-rule="evenodd" fill-rule="evenodd" viewBox="-.01 0 3941.59 1021.67" xmlns="http://www.w3.org/2000/svg" style="height:26px; width:auto; fill:#FFE000;">
                <path d="m187.26 76.69h3379.79l15.35 2.47 33.77 9.9 39.91 22.26 18.42 17.32 21.49 34.63-6.14 2.47-18.42-7.42-36.84-9.9-52.19-4.95-233.3-2.47v9.9l-46.05 173.16-61.4 230.06-85.95 324.06 190.32 2.47 3.07-14.84 76.74-286.96 6.14-12.37h24.56l9.21 2.47 6.14 7.42v17.32l-3.07 12.37-82.88 324.06-6.14 14.84h-1562.5l-3.07-2.47 3.07-12.37 39.91-150.9 92.09-351.27 46.05-173.16h98.23v-9.9l27.63-101.42-386.79-2.47v7.42l-27.63 106.37h95.16v2.47l-82.88 314.17-92.09 351.27-9.21 22.26-1240.18.01-21.49-2.47-3.07-2.47 3.07-14.84 73.67-264.69 12.28-37.11 82.88-2.47 18.42-2.47 46.05-9.9 46.05-19.79 33.77-27.21 27.63-37.11 18.42-44.53 39.91-160.79 12.28-59.37v-29.69l-9.21-29.69-15.35-22.26-24.56-14.84-36.84-12.37-64.47-7.42-245.58-2.47-15.35 61.84-52.19 207.8-64.47 252.32-18.42 69.26-6.14-4.95-6.14-29.69-42.98-195.43-70.6-326.54v-27.21l9.21-24.74 15.35-19.79 27.63-17.32 39.91-9.9zm3382.86-76.69h-3389l-46.05 7.42-33.77 12.37-27.63 14.84-24.56 17.32-21.49 24.74-15.35 24.74-12.28 42.05v34.63l30.7 145.95 101.3 467.54 18.42 79.16 12.28 29.69 24.56 34.63 27.63 27.21 36.84 24.74 36.84 17.32 42.98 12.37 36.84 4.95h3392.07l42.98-7.42 36.84-12.37 30.7-17.32 30.7-24.74 24.56-34.63 12.28-32.16 3.07-19.79v-24.74l-21.49-106.37-110.51-509.6-18.42-81.63-15.35-34.63-21.49-29.69-33.77-29.69-30.7-22.26-52.19-22.26-42.98-9.9zm-101.3 430.44 46.05-173.16 3.07-7.42h21.49l15.35 4.95 3.07 2.47v19.79l-39.91 150.9-9.21 24.74-12.28 7.42h-33.77zm245.58-64.32 12.28-47 6.14 4.95 104.37 482.38 9.21 44.53v19.79l-9.21 24.74-15.35 19.79-27.63 19.79-39.91 9.9h-187.26l6.14-29.69 61.4-222.64 21.49-79.16v-44.53l-9.21-19.79-15.35-12.37-18.42-12.37 9.21-4.95 30.7-14.84 21.49-27.21 21.49-47zm-3180.26-113.79h33.77l12.28 12.37-6.14 32.16-42.98 170.69-12.28 37.11-15.35 12.37h-36.84l15.35-64.32 49.11-192.95 3.07-7.42z"/>
                <path d="m970.04 462.6h-18.42l-3.07-9.9 36.84-136.06 18.42-66.79h27.63l12.28 4.95 3.07 17.32-46.05 170.69-9.21 12.37zm233.3-94.01 21.49-91.53v-47l-3.07-14.84-9.21-19.79-18.42-19.79-24.56-14.84-36.84-12.37-64.46-7.42h-230.23l-3.07 4.95-24.56 91.53-104.37 390.86-61.4 232.53-3.07 19.79h190.32l6.14-14.84 79.81-296.85h27.63l6.14 2.47 6.14 9.9-3.07 19.79-64.47 252.32-6.14 29.69h184.18l12.28-39.58 64.47-227.59 3.07-34.63-9.21-27.21-9.21-9.9-27.63-22.26h6.14l18.42-7.42 21.49-17.32 18.42-24.74 18.42-42.05 18.42-61.84zm55.25-76.69-79.81 299.33-49.12 185.53v39.58l6.14 14.84 12.28 14.84 24.56 17.32 36.84 12.37 46.05 7.42h110.51l39.91-4.95 42.98-9.9 49.11-19.79 27.63-19.79 18.42-22.26 15.35-29.69 55.26-205.32 82.88-311.69 3.07-34.63-6.14-22.26-12.28-19.79-27.63-19.79-36.84-12.37-46.05-7.42h-119.72l-21.49 2.47-36.84 7.42-36.84 12.37-33.77 17.32-27.63 24.74-21.49 34.63-15.35 49.48zm153.49 128.64 39.91-150.9 9.21-12.37 12.28-4.95h24.56l9.21 7.42-3.07 27.21-122.79 460.12-9.21 14.84-12.28 7.42h-21.49l-15.35-9.9 15.35-61.84 73.67-277.06zm690.7-113.79-128.93 356.22-70.6 195.43-6.14 22.26h187.25l3.07-2.47 33.77-108.84 12.28-44.53h58.32l-18.42 123.69-3.07 32.16h368.37l3.07-7.42 39.91-136.06 33.77-111.32 82.88-2.47 21.49-2.47 42.98-9.9 36.84-14.84 24.56-17.32 27.63-24.74 18.42-27.21 18.42-39.58 18.42-71.74 33.77-141.01v-54.42l-6.14-19.79-15.35-19.79-15.35-12.37-24.56-12.37-36.84-9.9-55.26-4.95h-245.58l-3.07 7.42-39.91 148.43-76.74 286.96-49.11 188.01v-12.37l36.84-405.7 18.42-212.74h-264l-3.07 4.95-58.32 160.79zm70.6 284.48 67.53-220.16 3.07-4.95h3.07l-3.07 39.58-30.7 195.43-3.07 9.9h-39.91l3.07-19.79zm528-326.54 3.07-12.37h33.77l12.28 9.9-3.07 24.74-42.98 173.16-12.28 42.05-12.28 12.37-6.14 2.47h-33.77l6.14-32.16zm242.5 91.53-132 494.75-6.13 29.69h313.11l24.56-89.05 3.07-22.27-113.58-2.47 55.25-207.8 6.14-29.68h110.51l3.07-4.95 12.28-44.53 15.35-64.32h-110.51l3.07-4.94 24.56-91.53 15.34-64.32h116.65l3.08-4.95 27.62-108.84h-313.11l-3.07 7.42z"/>
            </svg>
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
