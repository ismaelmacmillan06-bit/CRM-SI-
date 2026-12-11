<!DOCTYPE html>
<html lang="es">
<head>
    <script>
        try { if (localStorage.getItem('sic-sidebar-mini') === '1') document.documentElement.classList.add('sidebar-mini'); } catch (e) {}
    </script>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>MacmillanSI CRM</title>
    {{-- PWA --}}
    <meta name="theme-color" content="#E2231A">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="MacmillanSI">
    <link rel="manifest" href="{{ asset('manifest.json') }}">
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}?v=3">
    <link rel="shortcut icon" type="image/png" href="{{ asset('favicon.png') }}?v=3">
    <link rel="apple-touch-icon" href="{{ asset('icons/apple-touch-icon.png') }}?v=3">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,500;12..96,600;12..96,700&family=Inter:wght@400;500;600&display=swap">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        :root {
            --primary:    #181311;
            --secondary:  #221A17;
            --accent:     #E2231A;
            --accent2:    #B31810;
            --surface:    #FBFAF7;
            --surface2:   #F2EFE9;
            --text:       #181311;
            --text-muted: #6F6A64;
            --border:     #E4E0D8;
            --success:    #10b981;
            --warning:    #f59e0b;
            --danger:     #ef4444;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'Inter', sans-serif;
            background: var(--surface2);
            color: var(--text);
            min-height: 100vh;
        }

        /* SIDEBAR */
        .sidebar {
            position: fixed;
            left: 0; top: 0;
            width: 260px;
            height: 100vh;
            background: var(--primary);
            display: flex;
            flex-direction: column;
            z-index: 100;
            padding: 0;
            transition: transform 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .sidebar-brand {
            padding: 16px 20px;
            border-bottom: 1px solid rgba(255,255,255,0.08);
            text-align: center;
        }

        .sidebar-brand h1 {
            font-family: 'Bricolage Grotesque', sans-serif;
            font-size: 16px;
            font-weight: 700;
            color: #fff;
            letter-spacing: -0.5px;
        }

        .sidebar-brand span {
            color: var(--accent);
        }

        .sidebar-brand p {
            font-size: 10px;
            color: rgba(255,255,255,0.4);
            margin-top: 1px;
        }

        .sidebar-nav {
            flex: 1;
            padding: 12px 12px;
            overflow-y: auto;
            scrollbar-width: thin;
            scrollbar-color: rgba(255,255,255,0.22) transparent;
        }

        .sidebar-nav::-webkit-scrollbar { width: 6px; }
        .sidebar-nav::-webkit-scrollbar-track { background: transparent; }
        .sidebar-nav::-webkit-scrollbar-thumb { background: rgba(255,255,255,0.2); border-radius: 10px; }
        .sidebar-nav::-webkit-scrollbar-thumb:hover { background: rgba(255,255,255,0.35); }
        .sidebar-nav::-webkit-scrollbar-button { display: none; height: 0; width: 0; }

        .nav-label {
            font-size: 9.5px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 1.5px;
            color: rgba(255,255,255,0.3);
            padding: 0 10px;
            margin: 10px 0 5px;
        }

        .nav-label:first-child { margin-top: 2px; }

        .nav-item {
            display: flex;
            align-items: center;
            gap: 9px;
            padding: 7px 10px;
            border-radius: 7px;
            color: rgba(255,255,255,0.6);
            text-decoration: none;
            font-size: 13px;
            font-weight: 400;
            transition: all 0.2s;
            margin-bottom: 1px;
        }

        .nav-item:hover, .nav-item.active {
            background: rgba(255,255,255,0.08);
            color: #fff;
        }

        .nav-item.active {
            background: var(--accent);
            color: #fff;
        }

        .nav-icon { font-size: 14px; width: 18px; text-align: center; }

        /* Menú desplegable (ej. Seguimiento) */
        .nav-group-toggle {
            display: flex;
            align-items: center;
            gap: 9px;
            padding: 7px 10px;
            border-radius: 7px;
            color: rgba(255,255,255,0.6);
            font-size: 13px;
            cursor: pointer;
            list-style: none;
            transition: all 0.2s;
            margin-bottom: 1px;
            user-select: none;
        }
        .nav-group-toggle::-webkit-details-marker { display: none; }
        .nav-group-toggle:hover { background: rgba(255,255,255,0.08); color: #fff; }
        .nav-group[open] > .nav-group-toggle { color: #fff; }
        .nav-group-arrow { margin-left: auto; font-size: 11px; transition: transform 0.6s cubic-bezier(.22,1,.36,1); }
        .nav-group-items { overflow: hidden; }
        .nav-section-toggle {
            display: flex; align-items: center; gap: 6px;
            cursor: pointer; list-style: none; user-select: none;
            padding: 6px 10px; border-radius: 6px; transition: color 0.2s;
        }
        .nav-section-toggle::-webkit-details-marker { display: none; }
        .nav-section-toggle:hover, .nav-section[open] > .nav-section-toggle { color: rgba(255,255,255,0.6); }
        .nav-section-dot { display: none; margin-left: 2px; }
        .nav-section:not([open]) .nav-section-dot { display: inline-block; }
        .nav-section.closing .nav-section-dot { display: none; }
        .nav-group.closing > summary .nav-group-arrow,
        .nav-section.closing > summary .nav-group-arrow { transform: rotate(0deg) !important; }
        .nav-group[open] > summary .nav-group-arrow,
        .nav-section[open] > summary .nav-group-arrow { transform: rotate(180deg); }
        .nav-item.nav-subitem { padding-left: 28px; }

        .nav-dot {
            display: inline-block;
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background: #ef4444;
            margin-left: 6px;
            box-shadow: 0 0 0 2px rgba(239,68,68,0.25);
            flex-shrink: 0;
        }

        .sidebar-footer {
            padding: 10px 12px;
            border-top: 1px solid rgba(255,255,255,0.08);
        }

        .user-info {
            display: flex;
            flex-direction: row;
            align-items: center;
            gap: 10px;
            padding: 8px 10px;
            border-radius: 8px;
            background: rgba(255,255,255,0.05);
            text-align: left;
        }

        .user-avatar {
            width: 34px; height: 34px;
            border-radius: 50%;
            background: var(--accent);
            display: flex; align-items: center; justify-content: center;
            font-size: 14px; font-weight: 600; color: #fff;
            flex-shrink: 0;
        }

        .user-name { font-size: 12.5px; color: #fff; font-weight: 500; line-height: 1.3; }
        .user-role { font-size: 10.5px; color: rgba(255,255,255,0.4); margin-top: 1px; }

        .logout-btn {
            display: block;
            text-align: center;
            margin-top: 4px;
            padding: 5px;
            border-radius: 8px;
            color: rgba(255,255,255,0.4);
            text-decoration: none;
            font-size: 11px;
            transition: all 0.2s;
        }

        .logout-btn:hover { color: var(--accent); background: rgba(226,35,26,0.1); }

        /* SIDEBAR CONTRAÍDA (solo emojis) — solo escritorio, la elige el usuario */
        .sidebar-collapse-btn {
            position: absolute; top: 22px; right: -12px; z-index: 101;
            width: 24px; height: 24px; border-radius: 50%;
            border: 2px solid var(--surface2); background: var(--accent); color: #fff;
            font-size: 12px; line-height: 1; cursor: pointer;
            display: flex; align-items: center; justify-content: center;
            box-shadow: 0 2px 8px rgba(0,0,0,0.25);
            transition: transform 0.2s, background 0.2s;
        }
        .sidebar-collapse-btn:hover { background: var(--accent2); transform: scale(1.1); }
        .sidebar-collapse-btn .icono-abrir { display: none; }

        @media (min-width: 901px) {
            .sidebar { transition: width 0.35s cubic-bezier(.22,1,.36,1), transform 0.3s cubic-bezier(0.4, 0, 0.2, 1); }
            .main { transition: margin-left 0.35s cubic-bezier(.22,1,.36,1); }

            .sidebar-mini .sidebar { width: 68px; }
            .sidebar-mini .main { margin-left: 68px; }
            .sidebar-mini .sidebar-collapse-btn .icono-abrir { display: inline; }
            .sidebar-mini .sidebar-collapse-btn .icono-cerrar { display: none; }

            .sidebar-mini .sidebar-brand { padding: 16px 4px; }
            .sidebar-mini .sidebar-brand h1 { font-size: 0; }
            .sidebar-mini .sidebar-brand h1 span { font-size: 16px; }
            .sidebar-mini .sidebar-brand p { display: none; }

            .sidebar-mini .sidebar-nav { padding: 12px 8px; overflow-x: hidden; }
            .sidebar-mini .nav-section-toggle { display: none; }
            .sidebar-mini .nav-section + .nav-section,
            .sidebar-mini .nav-section + details,
            .sidebar-mini details + .nav-section { border-top: 1px solid rgba(255,255,255,0.1); margin-top: 6px; padding-top: 6px; }

            .sidebar-mini .nav-item,
            .sidebar-mini .nav-group-toggle {
                font-size: 0; justify-content: center; padding: 9px 0; position: relative; gap: 0;
            }
            .sidebar-mini .nav-item.nav-subitem { padding-left: 0; }
            .sidebar-mini .nav-icon { font-size: 16px; width: auto; }
            .sidebar-mini .nav-group-arrow { display: none; }
            .sidebar-mini .nav-dot { position: absolute; top: 6px; right: 12px; margin: 0; }

            .sidebar-mini .sidebar-footer { padding: 10px 8px; }
            .sidebar-mini .user-info { justify-content: center; padding: 6px 0; background: none; }
            .sidebar-mini .user-info > div:last-child { display: none; }
            .sidebar-mini .logout-btn { font-size: 0; width: 100%; }
            .sidebar-mini .logout-btn::before { content: '⏻'; font-size: 15px; }
        }
        @media (max-width: 900px) {
            .sidebar-collapse-btn { display: none; }
        }

        /* MAIN */
        .main {
            margin-left: 260px;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        .topbar {
            background: var(--surface);
            border-bottom: 1px solid var(--border);
            padding: 16px 32px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .page-title {
            font-family: 'Bricolage Grotesque', sans-serif;
            font-size: 20px;
            font-weight: 600;
            color: var(--text);
        }

        .content {
            padding: 32px;
            flex: 1;
        }

        /* CARDS */
        .card {
            background: var(--surface);
            border-radius: 12px;
            border: 1px solid var(--border);
            overflow: hidden;
        }

        .card-header {
            padding: 20px 24px;
            border-bottom: 1px solid var(--border);
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .card-title {
            font-family: 'Bricolage Grotesque', sans-serif;
            font-size: 16px;
            font-weight: 600;
        }

        .card-body { padding: 24px; }

        /* BUTTONS */
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 9px 18px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 500;
            cursor: pointer;
            border: none;
            text-decoration: none;
            transition: all 0.2s;
        }

        .btn-primary { background: var(--accent); color: #fff; }
        .btn-primary:hover { background: var(--accent2); color: #fff; }
        .btn-secondary { background: var(--surface2); color: var(--text); border: 1px solid var(--border); }
        .btn-secondary:hover { background: var(--border); }
        .btn-danger { background: #fef2f2; color: var(--danger); border: 1px solid #fecaca; }
        .btn-danger:hover { background: var(--danger); color: #fff; }
        .btn-sm { padding: 6px 12px; font-size: 12px; }

        /* TABLE */
        .table { width: 100%; border-collapse: collapse; }
        .table th {
            padding: 12px 16px;
            text-align: left;
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            color: var(--text-muted);
            border-bottom: 1px solid var(--border);
            background: var(--surface2);
        }
        .table td {
            padding: 14px 16px;
            font-size: 14px;
            border-bottom: 1px solid var(--border);
            vertical-align: middle;
        }
        .table tr:last-child td { border-bottom: none; }
        .table tr:hover td { background: var(--surface2); }

        /* BADGES */
        .badge {
            display: inline-flex;
            align-items: center;
            padding: 3px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 500;
        }
        .badge-success { background: #d1fae5; color: #065f46; }
        .badge-warning { background: #fef3c7; color: #92400e; }
        .badge-danger  { background: #fee2e2; color: #991b1b; }
        .badge-info    { background: #dbeafe; color: #1e40af; }
        .badge-gray    { background: #f3f4f6; color: #374151; }

        /* FORMS */
        .form-group { margin-bottom: 20px; }
        .form-label {
            display: block;
            font-size: 13px;
            font-weight: 500;
            margin-bottom: 6px;
            color: var(--text);
        }
        .form-control {
            width: 100%;
            padding: 10px 14px;
            border: 1px solid var(--border);
            border-radius: 8px;
            font-size: 14px;
            font-family: 'Inter', sans-serif;
            color: var(--text);
            background: var(--surface);
            transition: border-color 0.2s;
            outline: none;
        }
        .form-control:focus { border-color: var(--accent); }

        /* ALERTS */
        .alert {
            padding: 12px 16px;
            border-radius: 8px;
            font-size: 14px;
            margin-bottom: 20px;
            transition: opacity 0.5s ease, max-height 0.5s ease, margin 0.5s ease, padding 0.5s ease;
            overflow: hidden;
        }
        .alert-success { background: #d1fae5; color: #065f46; border: 1px solid #a7f3d0; }
        .alert-danger  { background: #fee2e2; color: #991b1b; border: 1px solid #fecaca; }
        .alert-warning { background: #fef3c7; color: #92400e; border: 1px solid #fde68a; }

        /* GRID */
        .grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
        .grid-3 { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 20px; }

        /* ── HAMBURGER ── */
        .hamburger {
            display: none;
            flex-direction: column;
            justify-content: center;
            gap: 5px;
            width: 36px; height: 36px;
            cursor: pointer;
            border: none;
            background: none;
            padding: 5px;
            border-radius: 6px;
            flex-shrink: 0;
        }
        .hamburger span {
            display: block;
            width: 20px; height: 2px;
            background: var(--text);
            border-radius: 2px;
            transition: all 0.25s;
        }
        .hamburger.is-open span:nth-child(1) { transform: translateY(7px) rotate(45deg); }
        .hamburger.is-open span:nth-child(2) { opacity: 0; transform: scaleX(0); }
        .hamburger.is-open span:nth-child(3) { transform: translateY(-7px) rotate(-45deg); }

        /* ── SIDEBAR OVERLAY ── */
        .sidebar-overlay {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(0,0,0,0.55);
            z-index: 99;
            backdrop-filter: blur(2px);
            -webkit-backdrop-filter: blur(2px);
        }

        /* ── TABLE SCROLL WRAPPER ── */
        .table-scroll {
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }

        /* ════════════════════════════════
           RESPONSIVE — TABLET / MOBILE
           ════════════════════════════════ */
        @media (max-width: 900px) {
            html, body { overflow-x: hidden; }

            .hamburger { display: flex; }

            .sidebar {
                transform: translateX(-260px);
                z-index: 200;
            }
            .sidebar.sidebar-open {
                transform: translateX(0);
                box-shadow: 6px 0 32px rgba(0,0,0,0.35);
            }
            .sidebar-overlay.sidebar-open { display: block; }

            .main { margin-left: 0 !important; overflow-x: hidden; }

            .topbar {
                padding: 12px 16px;
                position: sticky;
                top: 0;
                z-index: 50;
                background: var(--surface);
            }

            .content { padding: 16px; }

            /* Grids de 2 columnas → 1 columna */
            .grid-2, .grid-3 { grid-template-columns: 1fr !important; }

            /* Grids inline con 2 columnas fijas */
            [style*="grid-template-columns:1fr 1fr"],
            [style*="grid-template-columns: 1fr 1fr"] {
                grid-template-columns: 1fr !important;
            }

            /* Cards de colegios (3 columnas → 1) */
            [style*="grid-template-columns:repeat(3,1fr)"],
            [style*="grid-template-columns: repeat(3, 1fr)"] {
                grid-template-columns: 1fr !important;
            }

            /* Card header wrap */
            .card-header { flex-wrap: wrap; gap: 8px; padding: 14px 16px; }
            .card-body   { padding: 16px; }

            /* Botones más compactos */
            .btn    { font-size: 12px; padding: 8px 14px; }
            .btn-sm { padding: 5px 10px; font-size: 11px; }

            .page-title { font-size: 16px; }

            .table th { font-size: 10px; padding: 10px 10px; }
            .table td { font-size: 13px; padding: 10px 10px; }
        }
        @media (max-width: 560px) {
            .sic-topbar-date { display: none; }
        }

        /* ─ MÓVIL PEQUEÑO ─ */
        @media (max-width: 480px) {
            /* Alumnos SI: de auto-fit → 2 columnas fijas */
            [style*="minmax(160px, 1fr)"] {
                grid-template-columns: repeat(2, 1fr) !important;
            }
            /* Stats principales: 2 columnas */
            [style*="minmax(190px, 1fr)"] {
                grid-template-columns: repeat(2, 1fr) !important;
            }
            .content { padding: 12px; }
        }

        /* ─ LANDSCAPE MÓVIL ─ */
        @media (max-width: 900px) and (orientation: landscape) {
            .sidebar { width: 220px; transform: translateX(-220px); }
            .sidebar.sidebar-open { transform: translateX(0); }
            .sidebar-nav { padding: 12px; }
            .nav-item { padding: 8px 10px; font-size: 13px; }
        }

        /* ── NOVEDADES DISCRETAS EN PRIMERA VISITA ── */
        .sic-novedad-chip {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 5px 11px;
            border-radius: 999px;
            background: #fff5f4;
            border: 1px solid rgba(226, 35, 26, 0.28);
            color: var(--accent2);
            font-size: 12px;
            font-weight: 600;
            margin-bottom: 14px;
            max-width: 100%;
        }
        .sic-novedad-chip-sep { opacity: 0.45; }
        .sic-novedad-chip-txt {
            font-weight: 500;
            color: var(--text-muted);
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        .sic-novedad-chip-close {
            border: none;
            background: none;
            color: var(--accent2);
            opacity: 0.65;
            cursor: pointer;
            font-size: 11px;
            line-height: 1;
            padding: 2px 3px;
            border-radius: 4px;
        }
        .sic-novedad-chip-close:hover { opacity: 1; background: rgba(226, 35, 26, 0.1); }
        .sic-nuevo-pill {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 2px 8px;
            border-radius: 999px;
            background: var(--accent);
            color: #fff;
            font-size: 10.5px;
            font-weight: 700;
            letter-spacing: 0.2px;
            vertical-align: middle;
            flex-shrink: 0;
            box-shadow: 0 2px 8px rgba(226, 35, 26, 0.25);
        }
        .sic-novedad-card {
            border: 1.5px solid rgba(226, 35, 26, 0.48) !important;
            background: linear-gradient(180deg, #fff7f6 0%, #ffffff 100%) !important;
            box-shadow: 0 6px 18px rgba(226, 35, 26, 0.11) !important;
        }
        tr.sic-novedad-row td {
            background: #fff5f4 !important;
        }
        tr.sic-novedad-row td:first-child {
            box-shadow: inset 4px 0 0 var(--accent);
        }
        /* Selector de país SIC 3.0 (solo admin; COL y TRAD aún en construcción) */
        .pais-switch {
            display: grid; grid-template-columns: repeat(3, 1fr); gap: 4px;
            margin-top: 12px; padding: 4px; background: rgba(255,255,255,0.06); border-radius: 10px;
        }
        .pais-btn {
            border: none; background: transparent; color: rgba(255,255,255,0.55);
            font: 600 11.5px 'Inter', sans-serif; letter-spacing: .5px;
            padding: 7px 0; border-radius: 7px; cursor: pointer; transition: all .2s;
            display: flex; flex-direction: column; align-items: center; gap: 1px;
        }
        .pais-btn small { font-size: 8.5px; font-weight: 500; letter-spacing: 0; opacity: .7; }
        .pais-btn:hover { color: #fff; background: rgba(255,255,255,0.08); }
        .pais-btn.active { background: var(--accent); color: #fff; box-shadow: 0 2px 8px rgba(0,0,0,.3); cursor: default; }
        .sidebar-mini .pais-switch { display: none; }
    </style>
</head>
<body>

<div class="sidebar-overlay" id="sidebar-overlay"></div>

<div class="sidebar" id="sidebar">
    <button type="button" class="sidebar-collapse-btn" id="sidebar-collapse-btn" aria-label="Ocultar menú" title="Ocultar menú">
        <span class="icono-cerrar">«</span><span class="icono-abrir">»</span>
    </button>
    <div class="sidebar-brand">
        <h1><span>SI</span>Central</h1>
        <p>CRM de Colegios</p>
        @hasrole('admin')
        <div class="pais-switch" role="group" aria-label="País">
            <button type="button" class="pais-btn active" aria-pressed="true">MX<small>México</small></button>
            <button type="button" class="pais-btn" aria-pressed="false" onclick="abrirSicEnConstruccion('Colombia')">COL<small>Colombia</small></button>
            <button type="button" class="pais-btn" aria-pressed="false" onclick="abrirSicEnConstruccion('Tradicional')">TRAD<small>Tradicional</small></button>
        </div>
        @endhasrole
    </div>
    <nav class="sidebar-nav">
        <details class="nav-section" data-menu="principal" open>
            <summary class="nav-label nav-section-toggle">
                Principal
                @if(($hayTareaNueva ?? false) || ($hayComunicadoNuevo ?? false))<span class="nav-dot nav-section-dot" title="Hay algo nuevo"></span>@endif
                <span class="nav-group-arrow">▾</span>
            </summary>
            <div class="nav-group-items">
        <a href="{{ route('dashboard') }}" class="nav-item {{ request()->routeIs('dashboard') ? 'active' : '' }}">
            <span class="nav-icon">📊</span> Dashboard
        </a>
        @unlessrole('consul_ged')
        <a href="{{ route('tareas.index') }}" class="nav-item {{ request()->routeIs('tareas.*') ? 'active' : '' }}">
            <span class="nav-icon">✅</span> Tareas SI
            @if($hayTareaNueva ?? false)<span class="nav-dot" title="Hay una tarea nueva"></span>@endif
        </a>
        <a href="{{ route('tablero.index') }}" class="nav-item {{ request()->routeIs('tablero.*') ? 'active' : '' }}">
            <span class="nav-icon">📌</span> Tablero SI
            @if($hayComunicadoNuevo ?? false)<span class="nav-dot" title="Hay un comunicado nuevo"></span>@endif
        </a>
        @endunlessrole
        @unlessrole('consultor_eca|consultor_elt|representante_ventas|coordinador|consul_ged')
        <a href="{{ route('bitacora.index') }}" class="nav-item {{ request()->routeIs('bitacora.*') ? 'active' : '' }}">
            <span class="nav-icon">📋</span> Bitácora
        </a>
        @endunlessrole
        <a href="{{ route('avance-colegios.index') }}" class="nav-item {{ request()->routeIs('avance-colegios.*') ? 'active' : '' }}">
            <span class="nav-icon">🚀</span> Avance Colegios
        </a>
        @hasanyrole('admin|consultor_digital|coordinador|consul_ged')
        <a href="{{ route('reporte-semanal.index') }}" class="nav-item {{ request()->routeIs('reporte-semanal.*') ? 'active' : '' }}">
            <span class="nav-icon">🗓️</span> Reporte Semanal
        </a>
        @endhasanyrole
            </div>
        </details>
        @hasanyrole('admin|consultor_digital|consultor_eca|consultor_elt|representante_ventas|coordinador|consul_ged')
        <details class="nav-section" data-menu="plataformas" open>
            <summary class="nav-label nav-section-toggle">
                Gestión Plataformas
                @if($haySeguimientoNuevo ?? false)<span class="nav-dot nav-section-dot" title="Hay novedades en Seguimiento"></span>@endif
                <span class="nav-group-arrow">▾</span>
            </summary>
            <div class="nav-group-items">
        <details class="nav-group" data-menu="seguimiento" {{ request()->routeIs('seguimiento.*') ? 'open data-forzar-abierto' : '' }}>
            <summary class="nav-group-toggle">
                <span class="nav-icon">🧭</span> Seguimiento
                @if($haySeguimientoNuevo ?? false)<span class="nav-dot" title="Hay novedades en Seguimiento"></span>@endif
                <span class="nav-group-arrow">▾</span>
            </summary>
            <div class="nav-group-items">
            @foreach(\App\Http\Controllers\SeguimientoController::PLATAFORMAS as $slugSeg => $plataformaSeg)
                <a href="{{ route('seguimiento.show', $slugSeg) }}"
                   class="nav-item nav-subitem {{ request()->routeIs('seguimiento.*') && request()->route('plataforma') === $slugSeg ? 'active' : '' }}">
                    <span class="nav-icon">{{ $plataformaSeg['icono'] }}</span> {{ $plataformaSeg['nombre'] }}
                    @if(!empty($novedadesSeguimiento[$slugSeg]))<span class="nav-dot" style="margin-left:auto" title="Hay novedades en {{ $plataformaSeg['nombre'] }}"></span>@endif
                </a>
            @endforeach
            </div>
        </details>
            </div>
        </details>
        @endhasanyrole
        <details class="nav-section" data-menu="gestion" open>
            <summary class="nav-label nav-section-toggle">
                Gestión
                @if($hayHerramientaNueva ?? false)<span class="nav-dot nav-section-dot" title="Hay novedades en Gestión"></span>@endif
                <span class="nav-group-arrow">▾</span>
            </summary>
            <div class="nav-group-items">
        <a href="{{ route('schools.index') }}" class="nav-item {{ request()->routeIs('schools.*') ? 'active' : '' }}">
            <span class="nav-icon">🏫</span> Colegios
        </a>
        @unlessrole('consul_ged')
        <a href="{{ route('alumnos-docentes.index') }}" class="nav-item {{ request()->routeIs('alumnos-docentes.*') ? 'active' : '' }}">
            <span class="nav-icon">🎓</span> Alumnos Docentes
        </a>
        @endunlessrole
        @hasanyrole('admin|consultor_digital|consultor_eca|consultor_elt|representante_ventas|coordinador')
        <a href="{{ route('ssa.index') }}" class="nav-item {{ request()->routeIs('ssa.*') ? 'active' : '' }}">
            <span class="nav-icon">📅</span> Calendario SSA
        </a>
        @endhasanyrole
        @unlessrole('consultor_eca|consultor_elt')
        <a href="{{ route('consultants.index') }}" class="nav-item {{ request()->routeIs('consultants.*') ? 'active' : '' }}">
            <span class="nav-icon">👥</span> Equipo SI
        </a>
        <a href="{{ route('bundles.index') }}" class="nav-item {{ request()->routeIs('bundles.*') ? 'active' : '' }}">
            <span class="nav-icon">📚</span> Bundles SI
        </a>
        @endunlessrole
        {{-- Lo que sigue ya filtra por rol cada liga (Producción sí la ven ECA y ELT) --}}
        @hasanyrole('admin|consultor_digital|consul_ged')
        <a href="{{ route('herramientas.index') }}" class="nav-item {{ request()->routeIs('herramientas.*') ? 'active' : '' }}">
            <span class="nav-icon">🛠️</span> Herramientas SI
            @if($hayHerramientaNueva ?? false)<span class="nav-dot" title="Nuevo recurso en Herramientas SI"></span>@endif
        </a>
        @endhasanyrole
        @hasanyrole('admin|consultor_digital|coordinador|consultor_eca|consultor_elt|representante_ventas|consul_ged')
        <a href="{{ route('produccion.index') }}" class="nav-item {{ request()->routeIs('produccion.*') ? 'active' : '' }}">
            <span class="nav-icon">📦</span> Producción
        </a>
        @endhasanyrole
        @hasanyrole('admin|consultor_digital|consul_ged')
        <a href="{{ route('seguimiento-sic.index') }}" class="nav-item {{ request()->routeIs('seguimiento-sic.*') ? 'active' : '' }}">
            <span class="nav-icon">📈</span> Seguimiento SIC
        </a>
        @endhasanyrole
        @hasrole('admin')
        <a href="{{ route('configuracion.servicios.index') }}" class="nav-item {{ request()->routeIs('configuracion.*') ? 'active' : '' }}">
            <span class="nav-icon">⚙️</span> Configuración
        </a>
        @endhasrole
        <a href="{{ route('notes.index') }}" class="nav-item {{ request()->routeIs('notes.*') ? 'active' : '' }}">
            <span class="nav-icon">📝</span> Mis Notas SI
        </a>
            </div>
        </details>
    </nav>
    <script>
        // Restaura qué secciones dejó abiertas o cerradas el usuario (antes de pintar, sin saltos)
        try {
            const estado = JSON.parse(localStorage.getItem('sic-menu-estado') || '{}');
            document.querySelectorAll('#sidebar details[data-menu]').forEach(function (d) {
                if (d.hasAttribute('data-forzar-abierto')) return;   // la sección de la página actual se queda abierta
                if (d.dataset.menu in estado) d.open = estado[d.dataset.menu] === 1;
            });
        } catch (e) {}
    </script>
    <div class="sidebar-footer">
        <div class="user-info">
            
@php
    $authConsultant = auth()->user()->consultant;
    $consultantPhoto = ($authConsultant && $authConsultant->photo)
        ? asset('storage/' . $authConsultant->photo)
        : null;
@endphp

@if($consultantPhoto)
    <img src="{{ $consultantPhoto }}"
         style="width:34px; height:34px; border-radius:50%; object-fit:cover; border:2px solid rgba(255,255,255,0.2); flex-shrink:0">
@else
    <div class="user-avatar">{{ substr(auth()->user()->name, 0, 1) }}</div>
@endif

            <div style="min-width:0; overflow:hidden">
                <div class="user-name" style="white-space:nowrap; overflow:hidden; text-overflow:ellipsis">{{ auth()->user()->name }}</div>
                <div class="user-role">{{ auth()->user()->getRoleNames()->first() }}</div>
            </div>
        </div>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="logout-btn">← Cerrar sesión</button>
        </form>
    </div>
</div>

<div class="main">
    <div class="topbar">
        <div style="display:flex; align-items:center; gap:10px">
            <button class="hamburger" id="hamburger-btn" aria-label="Abrir menú">
                <span></span><span></span><span></span>
            </button>
            <div class="page-title">@yield('title', 'Dashboard')</div>
        </div>
        <div class="sic-topbar-date" style="font-size:13px; color: var(--text-muted);">{{ now()->format('d M Y') }}</div>
    </div>
    <div class="content">
        @if(session('success'))
            <div class="alert alert-success">✅ {{ session('success') }}</div>
        @endif
        @if(session('error'))
            <div class="alert alert-danger">❌ {{ session('error') }}</div>
        @endif
        @if(session('error_acceso'))
            <div class="alert alert-danger">🔒 {{ session('error_acceso') }}</div>
        @endif
        @if(!empty($sectionNovedades['count']))
            <div class="sic-novedad-chip" id="sic-novedad-chip" role="status">
                <span>✨ {{ $sectionNovedades['count'] }} {{ $sectionNovedades['count'] === 1 ? 'novedad' : 'novedades' }}</span>
                @if(!empty($sectionNovedades['summary']))
                    <span class="sic-novedad-chip-sep">·</span>
                    <span class="sic-novedad-chip-txt">{{ $sectionNovedades['summary'] }}</span>
                @endif
                <button type="button" class="sic-novedad-chip-close" onclick="document.getElementById('sic-novedad-chip')?.remove()" aria-label="Cerrar">✕</button>
            </div>
        @endif
        @yield('content')
    </div>
</div>

<script>
(function () {
    // ── Sidebar toggle ──
    const btn     = document.getElementById('hamburger-btn');
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('sidebar-overlay');

    function openSidebar() {
        sidebar.classList.add('sidebar-open');
        overlay.classList.add('sidebar-open');
        btn.classList.add('is-open');
        document.body.style.overflow = 'hidden';
    }

    function closeSidebar() {
        sidebar.classList.remove('sidebar-open');
        overlay.classList.remove('sidebar-open');
        btn.classList.remove('is-open');
        document.body.style.overflow = '';
    }

    btn?.addEventListener('click', () =>
        sidebar.classList.contains('sidebar-open') ? closeSidebar() : openSidebar()
    );
    overlay?.addEventListener('click', closeSidebar);

    // Cerrar al navegar en móvil
    document.querySelectorAll('.nav-item').forEach(item =>
        item.addEventListener('click', () => { if (window.innerWidth <= 900) closeSidebar(); })
    );

    // Cerrar al rotar a landscape si ya está abierto
    window.addEventListener('resize', () => {
        if (window.innerWidth > 900) closeSidebar();
    });

    // ── Tablas scrolleables en móvil ──
    document.querySelectorAll('.table').forEach(table => {
        if (!table.parentElement.classList.contains('table-scroll')) {
            const wrapper = document.createElement('div');
            wrapper.className = 'table-scroll';
            table.parentNode.insertBefore(wrapper, table);
            wrapper.appendChild(table);
        }
    });

    // ── Service Worker (PWA) ──
    if ('serviceWorker' in navigator) {
        navigator.serviceWorker.register(@json(asset('sw.js'))).catch(() => {});
    }

    // ── Ocultar menú (solo emojis): la preferencia se guarda en este navegador ──
    const raiz = document.documentElement;
    const btnMini = document.getElementById('sidebar-collapse-btn');
    const desplegables = () => document.querySelectorAll('#sidebar details.nav-section, #sidebar details.nav-group');
    const esMini = () => raiz.classList.contains('sidebar-mini') && window.innerWidth > 900;

    function aplicarMini(mini) {
        desplegables().forEach(function (d) {
            if (mini) {
                if (d.dataset.abiertoAntes === undefined) d.dataset.abiertoAntes = d.open ? '1' : '0';
                d.open = true;   // en modo emojis se ven todas las opciones
            } else if (d.dataset.abiertoAntes !== undefined) {
                d.open = d.dataset.abiertoAntes === '1';
                delete d.dataset.abiertoAntes;
            }
        });
        // al pasar el mouse se ve el nombre de cada opción
        document.querySelectorAll('#sidebar .nav-item, #sidebar .nav-group-toggle').forEach(function (el) {
            if (mini) el.title = el.textContent.replace(/\s+/g, ' ').trim();
            else el.removeAttribute('title');
        });
        if (btnMini) {
            const txt = mini ? 'Mostrar menú' : 'Ocultar menú';
            btnMini.title = txt;
            btnMini.setAttribute('aria-label', txt);
        }
    }

    if (raiz.classList.contains('sidebar-mini')) aplicarMini(true);
    btnMini?.addEventListener('click', function () {
        const mini = !raiz.classList.contains('sidebar-mini');
        raiz.classList.toggle('sidebar-mini', mini);
        try { localStorage.setItem('sic-sidebar-mini', mini ? '1' : '0'); } catch (e) {}
        aplicarMini(mini);
    });

    // Recuerda en este navegador qué secciones abre o cierra el usuario
    function guardarEstadoMenu(d, abierto) {
        if (!d.dataset.menu) return;
        try {
            const estado = JSON.parse(localStorage.getItem('sic-menu-estado') || '{}');
            estado[d.dataset.menu] = abierto ? 1 : 0;
            localStorage.setItem('sic-menu-estado', JSON.stringify(estado));
        } catch (e) {}
    }

    // ── Secciones y menús desplegables del sidebar: abrir suave en 1.5 s ──
    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    document.querySelectorAll('details.nav-group, details.nav-section').forEach(function (group) {
        const summary = group.querySelector(':scope > summary');
        const items = group.querySelector(':scope > .nav-group-items');
        const hijos = () => items.querySelectorAll(':scope > .nav-item, :scope > details > summary');
        if (!summary || !items || reduceMotion || !items.animate) return;
        let animacion = null;

        summary.addEventListener('click', function (e) {
            e.preventDefault();
            if (esMini()) return;
            const abierto = group.open && !group.classList.contains('closing');
            const altoInicial = items.offsetHeight;
            animacion?.cancel();
            hijos().forEach(a => a.getAnimations().forEach(x => x.cancel()));

            if (!abierto) {
                group.classList.remove('closing');
                group.open = true;
                guardarEstadoMenu(group, true);
                const altoFinal = items.scrollHeight;
                animacion = items.animate(
                    [{ height: altoInicial + 'px', opacity: 0.3 }, { height: altoFinal + 'px', opacity: 1 }],
                    { duration: 1500, easing: 'cubic-bezier(.22,1,.36,1)' }
                );
                const lista = hijos();
                const paso = Math.min(180, 700 / Math.max(lista.length, 1));
                lista.forEach(function (a, i) {
                    a.animate(
                        [{ opacity: 0, transform: 'translateX(-14px)' }, { opacity: 1, transform: 'translateX(0)' }],
                        { duration: 900, delay: 150 + i * paso, easing: 'cubic-bezier(.22,1,.36,1)', fill: 'backwards' }
                    );
                });
            } else {
                group.classList.add('closing');
                const esta = animacion = items.animate(
                    [{ height: altoInicial + 'px', opacity: 1 }, { height: '0px', opacity: 0 }],
                    { duration: 600, easing: 'cubic-bezier(.4,0,.2,1)', fill: 'forwards' }
                );
                const terminarCierre = function () {
                    if (animacion !== esta || !group.classList.contains('closing')) return; // ya se reabrió
                    group.open = false;
                    group.classList.remove('closing');
                    esta.cancel();
                    guardarEstadoMenu(group, false);
                };
                esta.onfinish = terminarCierre;
                setTimeout(terminarCierre, 650); // respaldo por si el navegador no avisa al terminar
            }
        });
    });

    // ── Auto-dismiss flash messages ──
    document.querySelectorAll('.alert:not([data-persistent])').forEach(function(el) {
        setTimeout(function() {
            el.style.opacity = '0';
            el.style.maxHeight = '0';
            el.style.marginBottom = '0';
            el.style.padding = '0';
        }, 4000);
    });
})();
</script>

{{-- Modal global SIC de confirmación de eliminación --}}
<div id="modal-confirmar-eliminar" style="display:none; position:fixed; inset:0; background:rgba(24,19,17,.62); backdrop-filter:blur(6px); -webkit-backdrop-filter:blur(6px); z-index:2950; align-items:center; justify-content:center; padding:18px;">
    <div style="background:var(--surface, #FBFAF7); border:1px solid var(--border, #E4E0D8); border-radius:16px; width:100%; max-width:450px; box-shadow:0 24px 64px rgba(24,19,17,.36); overflow:hidden;">
        <div style="background:linear-gradient(120deg, var(--primary, #181311) 0%, var(--secondary, #221A17) 100%); color:#fff; padding:16px 20px; border-bottom:2px solid var(--accent, #E2231A); display:flex; align-items:center; justify-content:space-between; gap:10px;">
            <h3 id="modal-eliminar-titulo" style="margin:0; font-family:'Bricolage Grotesque',sans-serif; font-size:17px; font-weight:700; color:#fff;"></h3>
            <button type="button" onclick="cerrarModalEliminar()" aria-label="Cerrar"
                    style="width:30px; height:30px; border-radius:7px; border:1px solid rgba(255,255,255,.2); background:rgba(255,255,255,.1); color:#fff; cursor:pointer; font-size:13px; font-weight:700;">✕</button>
        </div>
        <div style="padding:22px 22px 18px;">
            <p id="modal-eliminar-mensaje" style="color:var(--text-muted, #6F6A64); font-size:14px; margin:0 0 22px; line-height:1.55;"></p>
            <div style="display:flex; gap:10px; justify-content:flex-end; flex-wrap:wrap;">
                <button type="button" onclick="cerrarModalEliminar()" class="btn btn-secondary">
                    Cancelar
                </button>
                <button id="modal-eliminar-btn" type="button" class="btn btn-primary">
                    Sí, eliminar
                </button>
            </div>
        </div>
    </div>
</div>

<script>
function confirmarEliminar(titulo, mensaje, targetOrCallback) {
    document.getElementById('modal-eliminar-titulo').textContent = titulo;
    document.getElementById('modal-eliminar-mensaje').textContent = mensaje;
    document.getElementById('modal-eliminar-btn').onclick = function () {
        cerrarModalEliminar();
        if (typeof targetOrCallback === 'function') {
            targetOrCallback();
        } else if (targetOrCallback) {
            const form = document.getElementById(targetOrCallback);
            if (form) form.submit();
        }
    };
    document.getElementById('modal-confirmar-eliminar').style.display = 'flex';
}
function cerrarModalEliminar() {
    document.getElementById('modal-confirmar-eliminar').style.display = 'none';
}
document.getElementById('modal-confirmar-eliminar').addEventListener('click', function(e) {
    if (e.target === this) cerrarModalEliminar();
});
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        const m = document.getElementById('modal-confirmar-eliminar');
        if (m && m.style.display === 'flex') cerrarModalEliminar();
    }
});
</script>

@hasrole('admin')
{{-- Aviso de SIC 3.0: Colombia / Tradicional en construcción --}}
<div id="modal-sic-construccion" style="display:none; position:fixed; inset:0; background:rgba(24,19,17,.62); backdrop-filter:blur(6px); -webkit-backdrop-filter:blur(6px); z-index:2950; align-items:center; justify-content:center; padding:18px;">
    <div role="dialog" aria-modal="true" aria-labelledby="sic-construccion-titulo" style="background:var(--surface, #FBFAF7); border:1px solid var(--border, #E4E0D8); border-radius:16px; width:100%; max-width:430px; box-shadow:0 24px 64px rgba(24,19,17,.36); overflow:hidden; text-align:center;">
        <div style="background:linear-gradient(120deg, var(--primary, #181311) 0%, var(--secondary, #221A17) 100%); padding:26px 20px 20px; border-bottom:2px solid var(--accent, #E2231A);">
            <div style="font-size:42px; line-height:1;">🚧</div>
            <h3 id="sic-construccion-titulo" style="margin:12px 0 0; font-family:'Bricolage Grotesque',sans-serif; font-size:19px; font-weight:700; color:#fff;">Sitio en construcción</h3>
        </div>
        <div style="padding:22px 24px 20px;">
            <p style="color:var(--text, #181311); font-size:14.5px; margin:0 0 8px; line-height:1.55;">
                <strong>SICentral <span id="sic-construccion-pais">Colombia</span></strong> ya está en camino.
            </p>
            <p style="color:var(--text-muted, #6F6A64); font-size:13.5px; margin:0 0 20px; line-height:1.55;">
                Estamos trabajando en esta sección con sus propios colegios, procesos y herramientas. Muy pronto estará disponible aquí mismo.
            </p>
            <button type="button" class="btn btn-primary" onclick="cerrarSicEnConstruccion()">Entendido</button>
        </div>
    </div>
</div>
<script>
function abrirSicEnConstruccion(pais) {
    document.getElementById('sic-construccion-pais').textContent = pais;
    document.getElementById('modal-sic-construccion').style.display = 'flex';
}
function cerrarSicEnConstruccion() {
    document.getElementById('modal-sic-construccion').style.display = 'none';
}
document.getElementById('modal-sic-construccion').addEventListener('click', function (e) {
    if (e.target === this) cerrarSicEnConstruccion();
});
document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') cerrarSicEnConstruccion();
});
</script>
@endhasrole

@hasrole('admin')
    @include('partials.arranque-config-hub')
@endhasrole

</body>
</html>