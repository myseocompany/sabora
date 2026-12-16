<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#1a1a1a">
    <link rel="manifest" href="/manifest.webmanifest">
    <link rel="apple-touch-icon" href="/favicon.png">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <title>Sabora MVP</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:ital,opsz,wght@0,9..40,300;0,9..40,400;0,9..40,500;0,9..40,700;1,9..40,400&family=Outfit:wght@500;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --font-sans: 'DM Sans', sans-serif;
            --font-display: 'Outfit', sans-serif;
            --background: 0 0% 10%;
            --foreground: 0 0% 96%;
            --card: 0 0% 11%;
            --card-foreground: 0 0% 96%;
            --popover: 0 0% 11%;
            --popover-foreground: 0 0% 96%;
            --primary: 43 99% 48%;
            --primary-foreground: 0 0% 10%;
            --secondary: 0 0% 15%;
            --secondary-foreground: 0 0% 67%;
            --muted: 0 0% 15%;
            --muted-foreground: 0 0% 67%;
            --accent: 0 0% 15%;
            --accent-foreground: 0 0% 96%;
            --destructive: 359 50% 49%;
            --destructive-foreground: 0 0% 100%;
            --info: 213 98% 40%;
            --success: 136 98% 40%;
            --border: 0 0% 24%;
            --input: 0 0% 24%;
            --ring: 43 99% 48%;
            --radius: .75rem;
            --sidebar-background: 0 0% 11%;
            --sidebar-foreground: 0 0% 96%;
            --sidebar-accent: 0 0% 15%;
            --sidebar-accent-foreground: 0 0% 96%;
            --sidebar-border: 0 0% 20%;
            --card-border: 0 0% 24%;
            --primary-border: hsl(var(--primary) / 0.4);
            --secondary-border: hsl(var(--border));
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: var(--font-sans);
            color: hsl(var(--foreground));
            background: hsl(var(--background));
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
        }

        h1,
        h2,
        h3,
        h4,
        h5,
        h6 {
            margin: 0;
            font-family: var(--font-display);
            letter-spacing: -0.02em;
        }

        p {
            margin: 0;
        }

        .shell {
            min-height: 100svh;
            width: 100%;
            display: flex;
        }

        .sidebar-shell {
            width: 17rem;
            border-right: 1px solid hsl(var(--sidebar-border));
            flex-shrink: 0;
        }

        .sidebar {
            position: sticky;
            top: 0;
            height: 100svh;
            background: hsl(var(--sidebar-background));
            display: flex;
            flex-direction: column;
            overflow: hidden;
        }

        .sidebar-scroll {
            min-height: 0;
            flex: 1;
            overflow: auto;
            padding: 1.35rem 1rem 0.9rem;
            display: flex;
            flex-direction: column;
            gap: 0.9rem;
        }

        .brand {
            padding: 0.2rem 0.4rem 0.4rem;
        }

        .brand-title {
            display: flex;
            align-items: center;
            gap: 0.62rem;
            color: hsl(var(--primary));
            font-size: 1.95rem;
            font-weight: 800;
            line-height: 1;
        }

        .brand-title svg {
            width: 1.9rem;
            height: 1.9rem;
        }

        .brand-subtitle {
            margin-top: 0.2rem;
            color: hsl(var(--muted-foreground));
            font-size: 0.86rem;
            font-weight: 500;
        }

        .sidebar-group {
            padding: 0;
            background: transparent;
        }

        .sidebar-group.push-bottom {
            margin-top: auto;
            padding-top: 0.45rem;
        }

        .sidebar-label {
            padding: 0.22rem 0.36rem 0.35rem;
            color: hsl(var(--muted-foreground));
            font-size: 0.76rem;
            font-weight: 700;
            letter-spacing: 0.08em;
            text-transform: uppercase;
        }

        .nav {
            display: grid;
            gap: 0.26rem;
        }

        .nav-link {
            display: flex;
            align-items: center;
            gap: 0.66rem;
            border-radius: 0.5rem;
            border: 1px solid transparent;
            padding: 0.56rem;
            text-decoration: none;
            color: hsl(var(--sidebar-foreground));
            font-size: 0.97rem;
            font-weight: 600;
            transition: all 0.2s ease;
        }

        .nav-link svg {
            width: 1.04rem;
            height: 1.04rem;
            opacity: 0.95;
        }

        .nav-link:hover {
            background: hsl(var(--sidebar-accent));
            border-color: transparent;
        }

        .nav-link.active {
            background: hsl(var(--sidebar-accent));
            border-color: transparent;
            color: hsl(var(--foreground));
        }

        .sidebar-footer {
            border-top: 1px solid hsl(var(--sidebar-border));
            padding: 0.95rem 1rem;
        }

        .sidebar-footer-main {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.72rem;
        }

        .sidebar-user-name {
            font-size: 1.22rem;
            font-weight: 700;
            line-height: 1.1;
        }

        .sidebar-user-email {
            color: hsl(var(--muted-foreground));
            font-size: 0.92rem;
            margin-top: 0.08rem;
        }

        .sidebar-logout-icon {
            width: 2.25rem;
            height: 2.25rem;
            border-radius: 0.62rem;
            border: 1px solid hsl(var(--border));
            background: transparent;
            color: hsl(var(--muted-foreground));
            display: grid;
            place-items: center;
            cursor: pointer;
            transition: all 0.2s ease;
            flex-shrink: 0;
        }

        .sidebar-logout-icon:hover {
            color: hsl(var(--foreground));
            border-color: hsl(var(--primary));
            background: hsl(var(--primary) / 0.08);
        }

        .sidebar-logout-icon svg {
            width: 1.08rem;
            height: 1.08rem;
        }

        .main {
            min-width: 0;
            flex: 1;
            display: flex;
            flex-direction: column;
            overflow: hidden;
        }

        .mobile-top {
            display: none;
            align-items: center;
            justify-content: space-between;
            padding: 0.8rem 1rem;
            position: sticky;
            top: 0;
            z-index: 30;
            background: hsl(var(--background) / 0.92);
            backdrop-filter: blur(8px);
            border-bottom: 1px solid hsl(var(--border));
        }

        .mobile-brand {
            display: inline-flex;
            align-items: center;
            gap: 0.44rem;
            color: hsl(var(--primary));
            font-family: var(--font-display);
            font-weight: 800;
            font-size: 1.2rem;
        }

        .mobile-brand svg {
            width: 1.12rem;
            height: 1.12rem;
        }

        .mobile-nav {
            display: none;
            gap: 0.46rem;
            overflow: auto;
            padding: 0.55rem 1rem 0.82rem;
            background: hsl(var(--card));
            border-bottom: 1px solid hsl(var(--border));
        }

        .mobile-nav a {
            white-space: nowrap;
            border: 1px solid hsl(var(--border));
            border-radius: 999px;
            padding: 0.36rem 0.72rem;
            text-decoration: none;
            color: hsl(var(--foreground));
            font-size: 0.82rem;
            font-weight: 700;
        }

        .mobile-nav a.active {
            border-color: hsl(var(--primary));
            color: hsl(var(--primary));
            background: hsl(var(--primary) / 0.09);
        }

        .main-scroll {
            flex: 1;
            overflow-y: auto;
        }

        .container {
            width: min(80rem, calc(100% - 3rem));
            margin: 2rem auto 2.8rem;
        }

        .container-wide {
            width: 100%;
            max-width: none;
            margin: 0;
        }

        .flash-stack {
            position: fixed;
            top: 0.9rem;
            right: 1rem;
            z-index: 80;
            width: min(560px, calc(100vw - 2rem));
            display: grid;
            gap: 0.55rem;
            pointer-events: none;
        }

        .flash {
            border-radius: 0.9rem;
            border: 1px solid;
            padding: 0.8rem 0.88rem;
            font-size: 0.92rem;
            font-weight: 500;
            box-shadow: 0 10px 24px rgba(0, 0, 0, 0.14);
            pointer-events: auto;
            max-height: min(42vh, 260px);
            overflow: auto;
        }

        .flash-ok {
            background: #ecfaf1;
            border-color: #b2dec1;
            color: #1d6b41;
        }

        .flash-error {
            background: #feeaec;
            border-color: #f4b5bc;
            color: #9a2232;
        }

        .page-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.9rem;
            flex-wrap: wrap;
            margin-bottom: 1.1rem;
        }

        .page-head h1 {
            font-size: clamp(1.8rem, 2.2vw, 2.5rem);
            line-height: 1.04;
        }

        .page-head p {
            margin-top: 0.22rem;
            color: hsl(var(--muted-foreground));
            font-size: 0.93rem;
        }

        .surface-card {
            border: 1px solid hsl(var(--card-border));
            background: hsl(var(--card));
            color: hsl(var(--card-foreground));
            border-radius: 1rem;
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.05);
            padding: 1rem;
        }

        .surface-card + .surface-card {
            margin-top: 1rem;
        }

        .surface-card h2 {
            font-size: 1.2rem;
            margin-bottom: 0.72rem;
        }

        .soft-border {
            border: 1px dashed hsl(var(--border));
            border-radius: 1rem;
        }

        .grid {
            display: grid;
            gap: 1rem;
            grid-template-columns: repeat(12, minmax(0, 1fr));
        }

        .col-12 { grid-column: span 12; }
        .col-8 { grid-column: span 8; }
        .col-6 { grid-column: span 6; }
        .col-4 { grid-column: span 4; }
        .col-3 { grid-column: span 3; }

        .stats-grid {
            display: grid;
            gap: 1rem;
            grid-template-columns: repeat(12, minmax(0, 1fr));
        }

        .metric-card {
            grid-column: span 3;
            border: 1px solid hsl(var(--card-border));
            border-radius: 0.92rem;
            background: linear-gradient(135deg, hsl(var(--background)) 0%, hsl(var(--primary) / 0.05) 100%);
            padding: 0.92rem;
            transition: all 0.22s ease;
        }

        .metric-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(15, 23, 42, 0.08);
            border-color: hsl(var(--primary) / 0.25);
        }

        .metric-label {
            color: hsl(var(--muted-foreground));
            font-size: 0.82rem;
            font-weight: 500;
            margin-bottom: 0.34rem;
        }

        .metric-value {
            font-size: 1.9rem;
            line-height: 1;
            font-family: var(--font-display);
            font-weight: 700;
        }

        .cards-grid {
            display: grid;
            gap: 1rem;
            grid-template-columns: repeat(auto-fit, minmax(230px, 1fr));
        }

        .cards-grid.compact {
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
        }

        .entity-card {
            border: 1px solid hsl(var(--card-border));
            background: hsl(var(--card));
            border-radius: 1rem;
            padding: 0.94rem;
            display: grid;
            gap: 0.65rem;
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
            transition: all 0.2s ease;
        }

        .entity-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 12px 20px rgba(15, 23, 42, 0.08);
            border-color: hsl(var(--primary) / 0.28);
        }

        .entity-head {
            display: flex;
            gap: 0.66rem;
            align-items: center;
            min-width: 0;
        }

        .entity-icon {
            width: 2.7rem;
            height: 2.7rem;
            flex-shrink: 0;
            border-radius: 0.9rem;
            background: hsl(var(--secondary));
            color: hsl(var(--secondary-foreground));
            display: grid;
            place-items: center;
        }

        .entity-icon svg {
            width: 1.25rem;
            height: 1.25rem;
        }

        .entity-title {
            font-size: 1rem;
            font-weight: 700;
            line-height: 1.2;
        }

        .entity-subtitle {
            margin-top: 0.12rem;
            color: hsl(var(--muted-foreground));
            font-size: 0.86rem;
            line-height: 1.35;
        }

        .entity-meta {
            display: flex;
            justify-content: space-between;
            gap: 0.6rem;
            align-items: center;
            flex-wrap: wrap;
        }

        .price {
            color: hsl(var(--primary));
            font-weight: 700;
            font-size: 0.98rem;
        }

        .status-pill {
            display: inline-flex;
            align-items: center;
            border-radius: 999px;
            border: 1px solid transparent;
            padding: 0.22rem 0.58rem;
            font-size: 0.74rem;
            font-weight: 700;
            letter-spacing: 0.03em;
            text-transform: uppercase;
            white-space: nowrap;
        }

        .status-libre,
        .status-activo,
        .status-cerrado {
            background: #e8f9ef;
            color: #1d6b41;
            border-color: #a9dbbe;
        }

        .status-reservada,
        .status-servido,
        .status-en_preparacion {
            background: #fdf1dc;
            color: #9c6210;
            border-color: #efcb8f;
        }

        .status-ocupada,
        .status-inactivo,
        .status-nuevo {
            background: #fee8e4;
            color: #a73528;
            border-color: #f3b2a9;
        }

        .status-limpieza {
            background: #e8f0fb;
            color: #285b8a;
            border-color: #abc4e8;
        }

        .actions {
            display: flex;
            gap: 0.5rem;
            flex-wrap: wrap;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.45rem;
            border: 1px solid transparent;
            border-radius: 0.8rem;
            min-height: 2.45rem;
            padding: 0.55rem 0.88rem;
            font: inherit;
            font-weight: 700;
            font-size: 0.92rem;
            text-decoration: none;
            cursor: pointer;
            transition: all 0.2s ease;
            white-space: nowrap;
        }

        .btn svg {
            width: 1rem;
            height: 1rem;
        }

        .btn:hover {
            transform: translateY(-1px);
        }

        .btn-primary {
            background: hsl(var(--primary));
            color: hsl(var(--primary-foreground));
            border-color: var(--primary-border);
            box-shadow: 0 10px 18px hsl(var(--primary) / 0.22);
        }

        .btn-muted {
            background: hsl(var(--secondary));
            color: hsl(var(--secondary-foreground));
            border-color: var(--secondary-border);
        }

        .btn-dark {
            background: hsl(var(--secondary));
            color: hsl(var(--foreground));
            border-color: hsl(var(--border));
        }

        .btn-danger {
            background: hsl(var(--destructive));
            color: hsl(var(--destructive-foreground));
        }

        form {
            margin: 0;
        }

        label {
            display: block;
            margin-bottom: 0.32rem;
            color: hsl(var(--muted-foreground));
            font-size: 0.79rem;
            letter-spacing: 0.05em;
            text-transform: uppercase;
            font-weight: 700;
        }

        input,
        select,
        textarea {
            width: 100%;
            min-height: 2.5rem;
            border: 1px solid hsl(var(--input));
            border-radius: 0.8rem;
            background: hsl(var(--background));
            color: hsl(var(--foreground));
            padding: 0.6rem 0.74rem;
            font: inherit;
            outline: none;
        }

        input:focus,
        select:focus,
        textarea:focus {
            border-color: hsl(var(--ring));
            box-shadow: 0 0 0 3px hsl(var(--ring) / 0.18);
        }

        .form-grid {
            display: grid;
            gap: 0.72rem;
            grid-template-columns: repeat(12, minmax(0, 1fr));
            align-items: end;
        }

        .f-12 { grid-column: span 12; }
        .f-6 { grid-column: span 6; }
        .f-4 { grid-column: span 4; }
        .f-3 { grid-column: span 3; }

        .inline-form {
            display: inline-flex;
            gap: 0.45rem;
            align-items: center;
            flex-wrap: wrap;
        }

        .muted {
            color: hsl(var(--muted-foreground));
            font-size: 0.88rem;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th,
        td {
            padding: 0.68rem 0.6rem;
            border-bottom: 1px solid hsl(var(--border));
            text-align: left;
            font-size: 0.9rem;
        }

        th {
            font-size: 0.76rem;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: hsl(var(--muted-foreground));
            font-weight: 700;
        }

        .pagination {
            margin-top: 0.95rem;
        }

        .pagination nav {
            display: block;
        }

        .pagination ul {
            list-style: none;
            margin: 0;
            padding: 0;
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 0.45rem;
        }

        .pagination li {
            margin: 0;
            display: inline-flex;
        }

        .pagination a,
        .pagination span {
            text-decoration: none;
            border: 1px solid hsl(var(--border));
            border-radius: 0.64rem;
            padding: 0.36rem 0.56rem;
            color: hsl(var(--foreground));
            background: hsl(var(--card));
            font-size: 0.82rem;
        }

        .pagination li.active span {
            border-color: hsl(var(--primary));
            color: hsl(var(--primary));
            background: hsl(var(--primary) / 0.12);
        }

        .pagination li.disabled span {
            opacity: 0.55;
            cursor: not-allowed;
        }

        @media (max-width: 1140px) {
            .metric-card {
                grid-column: span 6;
            }

            .col-8,
            .col-6,
            .col-4,
            .col-3 {
                grid-column: span 12;
            }
        }

        @media (max-width: 1024px) {
            .sidebar-shell {
                display: none;
            }

            .mobile-top,
            .mobile-nav {
                display: flex;
            }

            .container {
                width: min(80rem, calc(100% - 1.5rem));
                margin-top: 1rem;
            }

            .flash-stack {
                top: 0.65rem;
                right: 0.75rem;
                width: min(560px, calc(100vw - 1.5rem));
            }
        }

        @media (max-width: 760px) {
            .metric-card,
            .f-6,
            .f-4,
            .f-3 {
                grid-column: span 12;
            }

            .stats-grid {
                gap: 0.75rem;
            }

            .metric-value {
                font-size: 1.62rem;
            }

            .flash-stack {
                right: 0.5rem;
                width: calc(100vw - 1rem);
            }
        }
    </style>
</head>
<body>
@php
    $u = auth()->user();
    $sidebarRole = null;

    if ($u?->hasRole(\App\Enums\RoleSlug::SuperAdmin->value) || $u?->hasRole(\App\Enums\RoleSlug::TenantAdmin->value)) {
        $sidebarRole = 'Administrador';
    } elseif ($u?->hasRole(\App\Enums\RoleSlug::TeamMember->value)) {
        $sidebarRole = 'Miembro';
    }
@endphp
<div class="shell">
    <aside class="sidebar-shell">
        <div class="sidebar">
            <div class="sidebar-scroll">
                <div class="brand">
                    <div class="brand-title">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="m16 2-2.3 2.3a3 3 0 0 0 0 4.2l1.8 1.8a3 3 0 0 0 4.2 0L22 8"></path>
                            <path d="M15 15 3.3 3.3a4.2 4.2 0 0 0 0 6l7.3 7.3c.7.7 2 .7 2.8 0L15 15Zm0 0 7 7"></path>
                            <path d="m2.1 21.8 6.4-6.3"></path>
                            <path d="m19 5-7 7"></path>
                        </svg>
                        <span>Sabora</span>
                    </div>
                    <p class="brand-subtitle">POS y Gestión</p>
                </div>

                <section class="sidebar-group">
                    <p class="sidebar-label">Aplicación</p>
                    <nav class="nav">
                        @if($u?->hasPermission('view_dashboard'))
                            <a href="{{ route('web.dashboard') }}" class="nav-link {{ request()->routeIs('web.dashboard') ? 'active' : '' }}">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="7" height="9" x="3" y="3" rx="1"></rect><rect width="7" height="5" x="14" y="3" rx="1"></rect><rect width="7" height="9" x="14" y="12" rx="1"></rect><rect width="7" height="5" x="3" y="16" rx="1"></rect></svg>
                                <span>Tablero</span>
                            </a>
                        @endif
                        @if($u?->hasPermission('create_orders'))
                            <a href="{{ route('web.orders.index') }}" class="nav-link {{ request()->routeIs('web.orders.*') ? 'active' : '' }}">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5.5 20H8"></path><path d="M17 9h.01"></path><rect width="10" height="16" x="12" y="4" rx="2"></rect><path d="M8 6H4a2 2 0 0 0-2 2v6a2 2 0 0 0 2 2h4"></path><circle cx="17" cy="15" r="1"></circle></svg>
                                <span>Terminal POS</span>
                            </a>
                        @endif
                        @if($u?->hasPermission('view_kitchen'))
                            <a href="{{ route('web.kitchen.index') }}" class="nav-link {{ request()->routeIs('web.kitchen.*') ? 'active' : '' }}">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 13.87A4 4 0 0 1 7.41 6a5.11 5.11 0 0 1 1.05-1.54 5 5 0 0 1 7.08 0A5.11 5.11 0 0 1 16.59 6 4 4 0 0 1 18 13.87V21H6Z"></path><line x1="6" x2="18" y1="17" y2="17"></line></svg>
                                <span>Cocina</span>
                            </a>
                        @endif
                        @if($u?->hasPermission('manage_tables'))
                            <a href="{{ route('web.tables.index') }}" class="nav-link {{ request()->routeIs('web.tables.*') ? 'active' : '' }}">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m16 2-2.3 2.3a3 3 0 0 0 0 4.2l1.8 1.8a3 3 0 0 0 4.2 0L22 8"></path><path d="M15 15 3.3 3.3a4.2 4.2 0 0 0 0 6l7.3 7.3c.7.7 2 .7 2.8 0L15 15Zm0 0 7 7"></path><path d="m2.1 21.8 6.4-6.3"></path><path d="m19 5-7 7"></path></svg>
                                <span>Mesas</span>
                            </a>
                        @endif
                        @if($u?->hasPermission('manage_products'))
                            <a href="{{ route('web.products.index') }}" class="nav-link {{ request()->routeIs('web.products.*') ? 'active' : '' }}">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 21.73a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73z"></path><path d="M12 22V12"></path><path d="m3.3 7 7.703 4.734a2 2 0 0 0 1.994 0L20.7 7"></path><path d="m7.5 4.27 9 5.15"></path></svg>
                                <span>Productos</span>
                            </a>
                        @endif
                        @if($u?->hasPermission('manage_customers'))
                            <a href="{{ route('web.customers.index') }}" class="nav-link {{ request()->routeIs('web.customers.*') ? 'active' : '' }}">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M22 21v-2a4 4 0 0 0-3-3.87"></path><path d="M16 3.13a4 4 0 0 1 0 7.75"></path></svg>
                                <span>Clientes</span>
                            </a>
                        @endif
                    </nav>
                </section>

                @if($u?->hasPermission('manage_users'))
                    <section class="sidebar-group push-bottom">
                        <p class="sidebar-label">Administración</p>
                        <nav class="nav">
                            <a href="{{ route('web.users.index') }}" class="nav-link {{ request()->routeIs('web.users.*') ? 'active' : '' }}">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3 5 6v6c0 4.55 2.91 8.8 7 10 4.09-1.2 7-5.45 7-10V6l-7-3z"></path><path d="m9 12 2 2 4-4"></path></svg>
                                <span>Usuarios</span>
                            </a>
                        </nav>
                    </section>
                @endif

                @if($u?->isSuperAdmin())
                    <section class="sidebar-group">
                        <p class="sidebar-label">Empresa</p>
                        <form method="POST" action="{{ route('web.tenant.switch') }}">
                            @csrf
                            <div class="inline-form" style="display:flex;">
                                <select name="tenant_id" style="min-width: 0; flex: 1;">
                                    @foreach(\App\Models\Tenant::query()->where('is_active', true)->orderBy('name')->get() as $tenant)
                                        <option value="{{ $tenant->id }}" @selected(session('tenant_id') == $tenant->id)>{{ $tenant->name }}</option>
                                    @endforeach
                                </select>
                                <button class="btn btn-muted" type="submit">Cambiar</button>
                            </div>
                        </form>
                    </section>
                @endif
            </div>

            <footer class="sidebar-footer">
                <div class="sidebar-footer-main">
                    <div>
                        <div class="sidebar-user-name">{{ $u?->name }}</div>
                        <div class="sidebar-user-email">{{ $sidebarRole ?? $u?->email }}</div>
                    </div>
                    <form method="POST" action="{{ route('web.logout') }}">
                        @csrf
                        <button class="sidebar-logout-icon" type="submit" aria-label="Salir">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path><polyline points="16 17 21 12 16 7"></polyline><line x1="21" x2="9" y1="12" y2="12"></line></svg>
                        </button>
                    </form>
                </div>
            </footer>
        </div>
    </aside>

    <section class="main">
        <header class="mobile-top">
            <div class="mobile-brand">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="m16 2-2.3 2.3a3 3 0 0 0 0 4.2l1.8 1.8a3 3 0 0 0 4.2 0L22 8"></path>
                    <path d="M15 15 3.3 3.3a4.2 4.2 0 0 0 0 6l7.3 7.3c.7.7 2 .7 2.8 0L15 15Zm0 0 7 7"></path>
                    <path d="m2.1 21.8 6.4-6.3"></path>
                    <path d="m19 5-7 7"></path>
                </svg>
                <span>Sabora</span>
            </div>
            <form method="POST" action="{{ route('web.logout') }}">
                @csrf
                <button class="btn btn-muted" type="submit">Salir</button>
            </form>
        </header>

        <nav class="mobile-nav">
            @if($u?->hasPermission('view_dashboard'))
                <a class="{{ request()->routeIs('web.dashboard') ? 'active' : '' }}" href="{{ route('web.dashboard') }}">Tablero</a>
            @endif
            @if($u?->hasPermission('create_orders'))
                <a class="{{ request()->routeIs('web.orders.*') ? 'active' : '' }}" href="{{ route('web.orders.index') }}">POS</a>
            @endif
            @if($u?->hasPermission('view_kitchen'))
                <a class="{{ request()->routeIs('web.kitchen.*') ? 'active' : '' }}" href="{{ route('web.kitchen.index') }}">Cocina</a>
            @endif
            @if($u?->hasPermission('manage_tables'))
                <a class="{{ request()->routeIs('web.tables.*') ? 'active' : '' }}" href="{{ route('web.tables.index') }}">Mesas</a>
            @endif
            @if($u?->hasPermission('manage_products'))
                <a class="{{ request()->routeIs('web.products.*') ? 'active' : '' }}" href="{{ route('web.products.index') }}">Productos</a>
            @endif
            @if($u?->hasPermission('manage_customers'))
                <a class="{{ request()->routeIs('web.customers.*') ? 'active' : '' }}" href="{{ route('web.customers.index') }}">Clientes</a>
            @endif
            @if($u?->hasPermission('manage_users'))
                <a class="{{ request()->routeIs('web.users.*') ? 'active' : '' }}" href="{{ route('web.users.index') }}">Usuarios</a>
            @endif
        </nav>

        <div class="main-scroll">
            <main class="container @yield('container_class')">
                @if(session('status') || (isset($errors) && $errors->any()))
                    <div class="flash-stack" role="status" aria-live="polite">
                        @if(session('status'))
                            <div class="flash flash-ok">{{ session('status') }}</div>
                        @endif

                        @if(isset($errors) && $errors->any())
                            <div class="flash flash-error">
                                @foreach($errors->all() as $error)
                                    <div>{{ $error }}</div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @endif

                @yield('content')
            </main>
        </div>
    </section>
</div>
</body>
</html>
