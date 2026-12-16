@extends('sabora.layout')

@section('container_class', 'container-wide')

@section('content')
<style>
    .orders-overview {
        display: grid;
        gap: 1rem;
    }

    .orders-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.8rem;
        flex-wrap: wrap;
    }

    .orders-title {
        font-size: clamp(2rem, 2.4vw, 2.9rem);
        line-height: 1.03;
    }

    .orders-subtitle {
        margin-top: 0.2rem;
        color: hsl(var(--muted-foreground));
        font-size: 0.96rem;
    }

    .orders-add-btn {
        min-height: 2.9rem;
        border-radius: 999px;
        padding-inline: 1rem;
        font-size: 0.95rem;
    }

    .orders-kpi-grid {
        display: grid;
        grid-template-columns: repeat(12, minmax(0, 1fr));
        gap: 0.75rem;
    }

    .orders-kpi-card {
        grid-column: span 3;
        border-radius: 1rem;
        border: 1px solid hsl(var(--border));
        background: hsl(var(--card));
        padding: 1rem;
        display: grid;
        gap: 0.35rem;
    }

    .orders-kpi-value {
        font-size: 2.35rem;
        line-height: 1;
        font-family: var(--font-display);
        font-weight: 700;
    }

    .orders-kpi-label {
        color: hsl(var(--muted-foreground));
        font-size: 0.84rem;
    }

    .orders-progress-card {
        grid-column: span 3;
        border-radius: 1rem;
        border: 1px solid hsl(var(--border));
        background: hsl(var(--card));
        padding: 1rem;
        display: grid;
        gap: 0.72rem;
    }

    .orders-progress-head {
        display: flex;
        align-items: baseline;
        justify-content: space-between;
        gap: 0.65rem;
    }

    .orders-progress-title {
        font-size: 1.02rem;
        font-weight: 700;
    }

    .orders-progress-value {
        font-family: var(--font-display);
        font-size: 1.25rem;
        font-weight: 700;
    }

    .orders-progress-value span {
        color: hsl(var(--muted-foreground));
        font-size: 0.96rem;
        font-weight: 500;
    }

    .orders-progress-track {
        height: 0.9rem;
        border-radius: 999px;
        background: hsl(var(--secondary));
        overflow: hidden;
    }

    .orders-progress-fill {
        height: 100%;
        border-radius: inherit;
        background: linear-gradient(90deg, #f6b100 0%, #f4ce52 60%, #f8e7ad 100%);
    }

    .orders-board {
        border-radius: 1.05rem;
        border: 1px solid hsl(var(--border));
        background: hsl(var(--card));
        padding: 0.9rem;
        display: grid;
        gap: 0.9rem;
    }

    .orders-board-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.6rem;
    }

    .orders-board-title {
        font-size: 2rem;
        line-height: 1;
    }

    .active-order-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 0.8rem;
    }

    .active-order-card {
        border: 1px solid hsl(var(--border));
        border-radius: 1rem;
        background: hsl(var(--background));
        padding: 0.85rem;
        display: grid;
        gap: 0.62rem;
    }

    .active-order-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.5rem;
    }

    .active-order-id {
        font-size: 1.05rem;
        font-weight: 700;
    }

    .order-status-badge {
        border-radius: 999px;
        padding: 0.18rem 0.55rem;
        font-size: 0.74rem;
        font-weight: 700;
    }

    .order-status-badge.pending {
        background: #fee8d6;
        color: #b0681d;
    }

    .order-status-badge.preparing {
        background: #fff2c2;
        color: #8f6a00;
    }

    .order-status-badge.ready {
        background: #daf8e3;
        color: #1c8752;
    }

    .active-order-meta {
        color: hsl(var(--muted-foreground));
        font-size: 0.84rem;
        display: flex;
        gap: 0.7rem;
        flex-wrap: wrap;
    }

    .active-order-ring-wrap {
        display: flex;
        justify-content: center;
    }

    .active-order-ring {
        width: 88px;
        aspect-ratio: 1 / 1;
        border-radius: 999px;
        display: grid;
        place-items: center;
        background: conic-gradient(var(--ring-color, #f6b100) calc(var(--progress, 0) * 1%), #e7ebf1 0);
        position: relative;
    }

    .active-order-ring::after {
        content: '';
        position: absolute;
        inset: 7px;
        border-radius: inherit;
        background: hsl(var(--card));
    }

    .active-order-ring-text {
        position: relative;
        z-index: 1;
        text-align: center;
    }

    .active-order-ring-time {
        font-family: var(--font-display);
        font-size: 1.1rem;
        line-height: 1;
        font-weight: 700;
    }

    .active-order-ring-label {
        color: hsl(var(--muted-foreground));
        font-size: 0.7rem;
    }

    .active-order-items {
        border-top: 1px solid hsl(var(--border));
        border-bottom: 1px solid hsl(var(--border));
        padding-block: 0.42rem;
        display: grid;
        gap: 0.35rem;
    }

    .active-order-item-row {
        display: flex;
        justify-content: space-between;
        gap: 0.45rem;
        font-size: 0.84rem;
    }

    .active-order-total {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.45rem;
        font-weight: 700;
    }

    .active-order-actions {
        display: flex;
        align-items: center;
        gap: 0.45rem;
    }

    .active-order-main-btn {
        min-height: 2.35rem;
        border-radius: 999px;
        padding-inline: 0.95rem;
        font-size: 0.82rem;
    }

    .active-order-main-btn.pending {
        background: #f18f41;
        border-color: #f18f41;
    }

    .active-order-main-btn.preparing {
        background: #eec53d;
        border-color: #eec53d;
        color: #312404;
    }

    .active-order-main-btn.ready {
        background: #0f1113;
        border-color: #0f1113;
        color: #fff;
    }

    .active-order-link {
        font-size: 0.8rem;
        color: hsl(var(--foreground));
        text-decoration: none;
        font-weight: 600;
        margin-left: auto;
    }

    .active-order-link:hover {
        color: hsl(var(--primary));
    }

    .orders-quick-start {
        border-radius: 1rem;
        border: 1px solid hsl(var(--border));
        background: hsl(var(--card));
        padding: 0.9rem;
        display: grid;
        gap: 0.75rem;
    }

    .orders-quick-start h3 {
        font-size: 1.35rem;
    }

    .quick-forms { display: grid; gap: 12px; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); }
    .quick-form { background: hsl(var(--card)); border: 1px solid hsl(var(--border, 0 0% 25%)); border-radius: 12px; padding: 12px 14px; }
    .quick-form summary { cursor: pointer; font-weight: 700; min-height: 44px; display: flex; align-items: center; }
    .quick-fields { display: grid; gap: 10px; margin-top: 8px; }
    .quick-fields input { width: 100%; min-height: 46px; padding: 10px 12px; border-radius: 10px; border: 1px solid #3a3a3a; background: #1c1c1c; color: inherit; font: inherit; }
    .quick-fields .btn { min-height: 48px; }
    .cart-note { font-size: .85rem; color: #f6b100; }
    .cart-item.cancelled .cart-item-top { text-decoration: line-through; opacity: .55; }
    .cart-item-tools { display: flex; gap: 6px; margin-top: 6px; flex-wrap: wrap; }
    .cart-item-tools input { flex: 1; min-width: 120px; min-height: 40px; padding: 6px 10px; border-radius: 8px; border: 1px solid #3a3a3a; background: #1c1c1c; color: inherit; font: inherit; }
    .cart-item-tools button { min-height: 40px; padding: 0 12px; border-radius: 8px; border: 1px solid #3a3a3a; background: #262626; color: inherit; cursor: pointer; font: inherit; }
    .sent-tag { font-size: .75rem; padding: 1px 8px; border-radius: 6px; background: #14532d; color: #bbf7d0; }
    .unsent-tag { font-size: .75rem; padding: 1px 8px; border-radius: 6px; background: #78350f; color: #fde68a; }
    .delivery-box { border: 1px solid #3a3a3a; border-radius: 12px; padding: 10px 12px; font-size: .9rem; display: grid; gap: 6px; margin-bottom: 10px; }
    .delivery-actions { display: flex; gap: 6px; flex-wrap: wrap; }
    .delivery-actions button { min-height: 44px; flex: 1; border-radius: 10px; border: 1px solid #3a3a3a; background: #262626; color: inherit; cursor: pointer; font: inherit; }
    .delivery-actions button.on { background: #f6b100; color: #1a1a1a; border-color: #f6b100; }
    .btn-kitchen { width: 100%; min-height: 52px; margin-bottom: 10px; }
    .quick-table-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(125px, 1fr));
        gap: 0.6rem;
    }

    .quick-table-grid form {
        margin: 0;
    }

    .quick-table-card {
        width: 100%;
        border: 1px solid hsl(var(--border));
        border-radius: 0.8rem;
        min-height: 76px;
        background: hsl(var(--background));
        color: hsl(var(--foreground));
        text-decoration: none;
        display: grid;
        place-content: center;
        text-align: center;
        gap: 0.12rem;
        cursor: pointer;
        font: inherit;
    }

    .quick-table-card strong {
        font-size: 0.95rem;
    }

    .quick-table-card small {
        font-size: 0.73rem;
        color: hsl(var(--muted-foreground));
    }

    .quick-table-card.occupied {
        border-color: hsl(var(--primary));
    }

    .pos-shell {
        display: grid;
        grid-template-columns: minmax(0, 1fr) 340px;
        background: #101418;
        border: 1px solid #1f252d;
        border-radius: 1rem;
        overflow: hidden;
        height: calc(100svh - 0.5rem);
        min-height: 0;
    }

    .pos-main {
        min-width: 0;
        display: flex;
        flex-direction: column;
        background: #11161d;
    }

    .pos-toolbar {
        border-bottom: 1px solid #1f252d;
        padding: 0.95rem 1.05rem;
        display: flex;
        align-items: center;
        gap: 0.85rem;
    }

    .pos-back {
        text-decoration: none;
        color: #dce3ea;
        font-weight: 700;
        font-size: 0.95rem;
        white-space: nowrap;
    }

    .pos-back:hover {
        color: #ffffff;
    }

    .pos-search {
        flex: 1;
        min-width: 0;
    }

    .pos-search-wrap {
        position: relative;
        max-width: 320px;
    }

    .pos-search-wrap svg {
        position: absolute;
        left: 0.8rem;
        top: 50%;
        width: 1rem;
        height: 1rem;
        color: #8793a0;
        transform: translateY(-50%);
    }

    .pos-search-wrap input {
        padding-left: 2.35rem;
        min-height: 2.6rem;
        background: #1c222a;
        border: 1px solid #2a313a;
        color: #e8eef5;
        border-radius: 0.6rem;
    }

    .pos-menu-wrap {
        padding: 0.95rem;
        overflow: auto;
        min-height: 0;
        display: grid;
        gap: 0.9rem;
    }

    .menu-category-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
        gap: 0.7rem;
    }

    .menu-category-card {
        border-radius: 0.8rem;
        padding: 0.8rem;
        border: 1px solid rgba(255, 255, 255, 0.08);
        min-height: 88px;
        display: grid;
        align-content: center;
        gap: 0.25rem;
        text-decoration: none;
        color: inherit;
        transition: transform 0.18s ease, box-shadow 0.18s ease, outline-color 0.18s ease;
        outline: 2px solid transparent;
    }

    .menu-category-card:hover {
        transform: translateY(-1px);
        box-shadow: 0 10px 22px rgba(0, 0, 0, 0.2);
    }

    .menu-category-card.active {
        outline-color: #f6b100;
        box-shadow: 0 0 0 1px rgba(16, 20, 24, 0.6) inset;
    }

    .menu-category-card:nth-child(6n+1) { background: #c6dde7; color: #17232f; }
    .menu-category-card:nth-child(6n+2) { background: #dfc5e8; color: #2a2034; }
    .menu-category-card:nth-child(6n+3) { background: #b8cde6; color: #122230; }
    .menu-category-card:nth-child(6n+4) { background: #c6c8ed; color: #1c2140; }
    .menu-category-card:nth-child(6n+5) { background: #eabed3; color: #3a1c2c; }
    .menu-category-card:nth-child(6n+6) { background: #bde3d8; color: #12312a; }

    .menu-category-name {
        font-size: 1.05rem;
        font-weight: 700;
        line-height: 1.1;
    }

    .menu-category-count {
        font-size: 0.83rem;
        opacity: 0.75;
    }

    .menu-stage-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.7rem;
        margin-top: 0.1rem;
    }

    .menu-stage-title {
        color: #e9f0f8;
        font-size: 1rem;
        font-weight: 700;
    }

    .menu-back-categories {
        color: #9fb0c2;
        text-decoration: none;
        font-size: 0.86rem;
        font-weight: 600;
    }

    .menu-back-categories:hover {
        color: #ffffff;
    }

    .menu-category-empty {
        border: 1px dashed #2f3945;
        border-radius: 0.8rem;
        color: #9aacbf;
        background: #171d25;
        min-height: 108px;
        display: grid;
        place-content: center;
        text-align: center;
        padding: 0.8rem;
        font-size: 0.92rem;
    }

    .table-switch-board {
        border: 1px solid #2a313a;
        border-radius: 0.95rem;
        background: #141a22;
        padding: 0.75rem;
        display: grid;
        gap: 0.65rem;
    }

    .table-switch-title {
        color: #eef4fb;
        font-size: 1.05rem;
        font-weight: 700;
    }

    .table-switch-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(145px, 1fr));
        gap: 0.55rem;
    }

    .table-switch-card {
        min-height: 78px;
        border: 1px solid #313a46;
        border-radius: 0.8rem;
        background: #111821;
        color: #e6edf6;
        text-decoration: none;
        display: grid;
        place-content: center;
        text-align: center;
        gap: 0.1rem;
        padding: 0.4rem 0.45rem;
        transition: transform 0.16s ease, border-color 0.16s ease;
    }

    .table-switch-card:hover {
        transform: translateY(-1px);
    }

    .table-switch-card strong {
        font-size: 1rem;
        line-height: 1.1;
    }

    .table-switch-card small {
        font-size: 0.84rem;
        color: #a4b1c2;
    }

    .table-switch-card.current {
        border-color: #dce6f2;
        background: #1c2633;
    }

    .table-switch-card.occupied {
        border-color: #f6b100;
    }

    .menu-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(190px, 1fr));
        gap: 0.72rem;
    }

    .menu-card {
        border: 1px solid #2a313a;
        border-radius: 0.8rem;
        background: #1a2028;
        color: #edf3fa;
        padding: 0.8rem;
        min-height: 120px;
        display: grid;
        gap: 0.48rem;
    }

    .menu-title {
        font-size: 1.05rem;
        font-weight: 700;
        line-height: 1.2;
    }

    .menu-price {
        color: #d7e2ee;
        font-size: 1.1rem;
        line-height: 1;
        font-weight: 700;
        margin-top: 0.15rem;
    }

    .menu-actions {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-top: auto;
    }

    .menu-qty {
        color: #9da9b8;
        font-size: 0.92rem;
        font-weight: 600;
    }

    .menu-plus {
        width: 2.05rem;
        height: 2.05rem;
        border-radius: 0.45rem;
        border: 1px solid #3a424d;
        background: #222a34;
        color: #e7edf6;
        display: grid;
        place-items: center;
        font-size: 1.1rem;
        font-weight: 700;
        cursor: pointer;
        line-height: 1;
    }

    .menu-plus:hover {
        background: #2a3340;
    }

    .menu-plus[disabled] {
        cursor: not-allowed;
        opacity: 0.45;
    }

    .pos-cart {
        border-left: 1px solid #1f252d;
        display: flex;
        flex-direction: column;
        min-height: 0;
        background: #171c24;
    }

    .pos-cart-head {
        color: #e8eff7;
        padding: 1rem 0.95rem 0.8rem;
        display: grid;
        gap: 0.2rem;
        border-bottom: 1px solid #1f252d;
    }

    .pos-cart-title-wrap {
        display: flex;
        align-items: center;
        justify-content: space-between;
        min-width: 0;
    }

    .pos-cart-title-wrap svg {
        width: 0.95rem;
        height: 0.95rem;
        opacity: 0.8;
        flex-shrink: 0;
    }

    .pos-cart-title {
        font-size: 1.8rem;
        line-height: 1;
        font-weight: 700;
    }

    .pos-cart-chip {
        border-radius: 999px;
        background: #232a34;
        color: #b5c1d0;
        padding: 0.24rem 0.58rem;
        font-size: 0.8rem;
        font-weight: 700;
        white-space: nowrap;
    }

    .pos-cart-body {
        flex: 1;
        min-height: 0;
        overflow: auto;
        padding: 0.9rem;
    }

    .cart-items {
        display: grid;
        gap: 1rem;
    }

    .cart-item {
        padding: 0.75rem 0.7rem;
        background: #202833;
        border-radius: 0.6rem;
        border: 1px solid #2a313a;
        display: grid;
        gap: 0.2rem;
    }

    .cart-item-top {
        display: flex;
        justify-content: space-between;
        gap: 0.6rem;
        font-weight: 700;
        font-size: 0.95rem;
        color: #eef4fb;
    }

    .cart-item-meta {
        font-size: 0.82rem;
        color: #9ca8b7;
    }

    .cart-empty {
        height: 100%;
        min-height: 260px;
        display: grid;
        place-content: center;
        text-align: center;
        color: #97a5b5;
        gap: 0.35rem;
    }

    .cart-empty svg {
        width: 4.2rem;
        height: 4.2rem;
        margin: 0 auto 0.1rem;
        opacity: 0.55;
    }

    .pos-cart-foot {
        border-top: 1px solid #1f252d;
        padding: 0.95rem;
        display: grid;
        gap: 0.72rem;
        margin-top: auto;
        background: #171c24;
    }

    .cart-total {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 0.6rem;
    }

    .cart-total-label {
        color: #c2cedd;
        font-size: 1.05rem;
        font-weight: 600;
    }

    .cart-total-value {
        color: #f2f6fc;
        font-size: 2.4rem;
        line-height: 1;
        font-weight: 700;
    }

    .charge-form {
        display: grid;
        gap: 0.5rem;
    }

    .charge-form .btn {
        min-height: 2.95rem;
        border-radius: 999px;
        font-size: 1.25rem;
        font-weight: 700;
    }

    .summary-lines {
        display: grid;
        gap: 0.3rem;
        padding-top: 0.1rem;
    }

    .summary-line {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.5rem;
        color: #c4cfdd;
        font-size: 0.92rem;
    }

    .summary-divider {
        border-top: 1px dashed #364151;
        margin: 0.25rem 0 0.1rem;
    }

    .summary-line.total {
        color: #f3f7fd;
        font-size: 1.05rem;
        font-weight: 700;
    }

    .payment-method-title {
        color: #c4cfdd;
        font-size: 0.92rem;
        font-weight: 600;
    }

    .payment-method-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 0.45rem;
    }

    .payment-method-btn {
        min-height: 3rem;
        border-radius: 0.65rem;
        border: 1px solid #313a46;
        background: #202833;
        color: #d4deeb;
        font: inherit;
        font-size: 0.84rem;
        font-weight: 700;
        cursor: pointer;
        transition: all 0.16s ease;
    }

    .payment-method-btn:hover {
        border-color: #4a586b;
    }

    .payment-method-btn.active {
        border-color: #dce6f2;
        background: #f5f8fc;
        color: #11161d;
    }

    .payment-method-btn[disabled] {
        opacity: 0.45;
        cursor: not-allowed;
    }

    @media (max-width: 1240px) {
        .orders-kpi-card,
        .orders-progress-card {
            grid-column: span 6;
        }

        .active-order-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .pos-shell {
            grid-template-columns: minmax(0, 1fr);
            height: auto;
        }

        .pos-cart {
            border-left: 0;
            border-top: 1px solid #1f252d;
        }

        .pos-cart-body {
            max-height: 340px;
        }
    }

    @media (max-width: 760px) {
        .orders-kpi-card,
        .orders-progress-card {
            grid-column: span 12;
        }

        .active-order-grid {
            grid-template-columns: 1fr;
        }

        .orders-add-btn {
            width: 100%;
            justify-content: center;
        }

        .pos-toolbar {
            flex-wrap: wrap;
        }

        .pos-search {
            width: 100%;
            flex-basis: 100%;
        }

        .menu-grid {
            grid-template-columns: 1fr;
        }

        .quick-table-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

</style>

@if(!$selectedTable && !$selectedOrder)
    @php
        $overviewOrders = $activeOrders->take(18);
        $todayTotal = max(1, (int) ($orderStats['today_total'] ?? 0));
        $todayClosed = (int) ($orderStats['today_closed'] ?? 0);
        $todayPercent = (int) ($orderStats['today_percent'] ?? 0);
    @endphp
    <section class="orders-overview">
        <div class="orders-head">
            <div>
                <h1 class="orders-title">Gestión de Pedidos</h1>
                <p class="orders-subtitle">Monitorea pedidos activos y el flujo de cocina.</p>
            </div>
            <a href="#orders-quick-start" class="btn btn-primary orders-add-btn">+ Nuevo Pedido</a>
        </div>

        <div class="orders-kpi-grid">
            <article class="orders-kpi-card">
                <div class="orders-kpi-value">{{ $orderStats['pending'] ?? 0 }}</div>
                <div class="orders-kpi-label">Pedidos pendientes</div>
            </article>
            <article class="orders-kpi-card">
                <div class="orders-kpi-value">{{ $orderStats['preparing'] ?? 0 }}</div>
                <div class="orders-kpi-label">Pedidos en preparación</div>
            </article>
            <article class="orders-kpi-card">
                <div class="orders-kpi-value">{{ $orderStats['ready'] ?? 0 }}</div>
                <div class="orders-kpi-label">Listos para servir</div>
            </article>
            <article class="orders-progress-card">
                <div class="orders-progress-head">
                    <div class="orders-progress-title">Pedidos completados hoy</div>
                    <div class="orders-progress-value">{{ $todayClosed }}<span>/{{ $todayTotal }}</span></div>
                </div>
                <div class="orders-progress-track">
                    <div class="orders-progress-fill" style="width: {{ $todayPercent }}%;"></div>
                </div>
            </article>
        </div>

        <section class="orders-board">
            <div class="orders-board-head">
                <h2 class="orders-board-title">Pedidos Activos</h2>
                <span class="muted">{{ $overviewOrders->count() }} activos</span>
            </div>

            @if($overviewOrders->isEmpty())
                <div class="surface-card soft-border" style="text-align: center;">
                    <p class="muted">No hay órdenes activas en este momento.</p>
                </div>
            @else
                <div class="active-order-grid">
                    @foreach($overviewOrders as $order)
                        @php
                            $statusValue = (string) ($order->status?->value ?? $order->status);
                            $statusMeta = match ($statusValue) {
                                'en_preparacion' => ['label' => 'En preparación', 'badge' => 'preparing', 'action' => 'Marcar listo', 'button' => 'preparing', 'ring' => '#f6b100'],
                                'servido' => ['label' => 'Listo', 'badge' => 'ready', 'action' => 'Marcar completado', 'button' => 'ready', 'ring' => '#22c55e'],
                                default => ['label' => 'Pendiente', 'badge' => 'pending', 'action' => 'Aceptar', 'button' => 'pending', 'ring' => '#f18f41'],
                            };

                            $openedAt = $order->opened_at ? \Illuminate\Support\Carbon::parse($order->opened_at) : now();
                            $openedAtEpoch = $openedAt->timestamp;
                            $elapsedSeconds = max(0, now()->timestamp - $openedAtEpoch);
                            $ringProgress = min(100, (int) round(($elapsedSeconds / 2700) * 100));
                            $ringTime = sprintf('%02d:%02d', intdiv($elapsedSeconds, 60), $elapsedSeconds % 60);
                            $itemLines = $order->items->take(2);
                        @endphp
                        <article class="active-order-card">
                            <div class="active-order-top">
                                <div class="active-order-id">Pedido {{ str_pad((string) $order->id, 3, '0', STR_PAD_LEFT) }}</div>
                                <span class="order-status-badge {{ $statusMeta['badge'] }}">{{ $statusMeta['label'] }}</span>
                            </div>

                            @php
                                $orderLinkParams = $order->table_id ? ['table' => $order->table_id] : ['order' => $order->id];
                                $unsentCount = $order->items->whereNull('cancelled_at')->whereNull('kitchen_ticket_id')->count();
                            @endphp
                            <div class="active-order-meta">
                                <span>{{ $order->label() }}</span>
                                @if($order->table_id)
                                    <span>Personas {{ $order->table?->capacity ?? 0 }}</span>
                                @else
                                    <span>Entrega: {{ $order->delivery_status?->label() ?? '—' }}</span>
                                @endif
                                <span>{{ $order->payment_status?->label() ?? 'Por cobrar' }}</span>
                                <span>{{ $openedAt->format('H:i') }}</span>
                                @if($unsentCount > 0)
                                    <span style="color:#f6b100;">{{ $unsentCount }} sin enviar a cocina</span>
                                @endif
                            </div>

                            <div class="active-order-ring-wrap">
                                <div
                                    class="active-order-ring"
                                    data-order-timer
                                    data-start-epoch="{{ $openedAtEpoch }}"
                                    style="--progress: {{ $ringProgress }}; --ring-color: {{ $statusMeta['ring'] }};"
                                >
                                    <div class="active-order-ring-text">
                                        <div class="active-order-ring-time" data-order-timer-text>{{ $ringTime }}</div>
                                        <div class="active-order-ring-label">Tiempo</div>
                                    </div>
                                </div>
                            </div>

                            <div class="active-order-items">
                                @forelse($itemLines as $item)
                                    <div class="active-order-item-row">
                                        <span>{{ $item->product_name }} x{{ $item->qty }}</span>
                                        <strong>${{ number_format((float) $item->line_total, 2) }}</strong>
                                    </div>
                                @empty
                                    <div class="active-order-item-row">
                                        <span class="muted">Sin items</span>
                                        <span></span>
                                    </div>
                                @endforelse
                            </div>

                            <div class="active-order-total">
                                <span>Total</span>
                                <span>${{ number_format((float) $order->total, 2) }}</span>
                            </div>

                            <div class="active-order-actions">
                                <a href="{{ route('web.orders.index', $orderLinkParams) }}" class="btn btn-primary active-order-main-btn {{ $statusMeta['button'] }}">
                                    Abrir pedido
                                </a>
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        </section>

        <section class="orders-quick-start">
            <h3>Domicilio o Para llevar</h3>
            @if($errors->has('order') || $errors->any())
                <p style="color:#f87171;">{{ $errors->first() }}</p>
            @endif
            <div class="quick-forms">
                <details class="quick-form" {{ old('type') === 'llevar' ? 'open' : '' }}>
                    <summary>+ Pedido para llevar</summary>
                    <form method="POST" action="{{ route('web.orders.quick') }}" class="quick-fields">
                        @csrf
                        <input type="hidden" name="type" value="llevar">
                        <input type="text" name="customer_name" value="{{ old('type') === 'llevar' ? old('customer_name') : '' }}" placeholder="Nombre o identificador" maxlength="120" required>
                        <input type="text" name="delivery_notes" placeholder="Observaciones (opcional)" maxlength="500">
                        <button type="submit" class="btn btn-primary" data-once>Crear pedido</button>
                    </form>
                </details>
                <details class="quick-form" {{ old('type') === 'domicilio' ? 'open' : '' }}>
                    <summary>+ Domicilio</summary>
                    <form method="POST" action="{{ route('web.orders.quick') }}" class="quick-fields">
                        @csrf
                        <input type="hidden" name="type" value="domicilio">
                        <input type="text" name="customer_name" value="{{ old('type') === 'domicilio' ? old('customer_name') : '' }}" placeholder="Nombre del cliente" maxlength="120" required>
                        <input type="tel" name="customer_phone" value="{{ old('customer_phone') }}" placeholder="Teléfono" maxlength="30" required>
                        <input type="text" name="delivery_address" value="{{ old('delivery_address') }}" placeholder="Dirección de entrega" maxlength="255" required>
                        <input type="text" name="delivery_notes" value="{{ old('delivery_notes') }}" placeholder="Observaciones (opcional)" maxlength="500">
                        <input type="number" name="delivery_fee" value="{{ old('delivery_fee', 0) }}" placeholder="Costo del domicilio" min="0" step="500" inputmode="numeric">
                        <button type="submit" class="btn btn-primary" data-once>Crear domicilio</button>
                    </form>
                </details>
            </div>
        </section>

        <section class="orders-quick-start" id="orders-quick-start">
            <h3>Iniciar Nuevo Pedido por Mesa</h3>
            @if($tables->isEmpty())
                <p class="muted">No hay mesas registradas.</p>
            @else
                <div class="quick-table-grid">
                    @foreach($tables as $table)
                        @php
                            $activeOrder = $activeOrdersByTable->get($table->id);
                            $isOccupied = (bool) $activeOrder || (($table->status?->value ?? $table->status) === 'ocupada');
                        @endphp
                        @if($isOccupied)
                            <a href="{{ route('web.orders.index', ['table' => $table->id]) }}" class="quick-table-card occupied">
                                <strong>{{ $table->name }}</strong>
                                <small>Ocupada</small>
                            </a>
                        @else
                            <form method="POST" action="{{ route('web.orders.store') }}">
                                @csrf
                                <input type="hidden" name="table_id" value="{{ $table->id }}">
                                <button type="submit" class="quick-table-card">
                                    <strong>{{ $table->name }}</strong>
                                    <small>Libre</small>
                                </button>
                            </form>
                        @endif
                    @endforeach
                </div>
            @endif
        </section>
    </section>

    @if($overviewOrders->isNotEmpty())
        <script>
            (function () {
                const timerNodes = document.querySelectorAll('[data-order-timer]');
                if (!timerNodes.length) {
                    return;
                }

                const formatTime = function (seconds) {
                    const safeSeconds = Math.max(0, seconds);
                    const minutes = Math.floor(safeSeconds / 60);
                    const remainder = safeSeconds % 60;
                    return String(minutes).padStart(2, '0') + ':' + String(remainder).padStart(2, '0');
                };

                const updateTimers = function () {
                    const nowSeconds = Math.floor(Date.now() / 1000);

                    timerNodes.forEach(function (timerNode) {
                        const startEpoch = Number(timerNode.dataset.startEpoch || 0);
                        const elapsedSeconds = Math.max(0, nowSeconds - startEpoch);
                        const progress = Math.min(100, (elapsedSeconds / 2700) * 100);
                        const textNode = timerNode.querySelector('[data-order-timer-text]');

                        if (textNode) {
                            textNode.textContent = formatTime(elapsedSeconds);
                        }

                        timerNode.style.setProperty('--progress', progress.toFixed(2));
                    });
                };

                updateTimers();
                setInterval(updateTimers, 1000);
            })();
        </script>
    @endif
@else
    @php
        $routeKey = $selectedTable ? ['table' => $selectedTable->id] : ['order' => $selectedOrder->id];
        $selectedOrderItems = $selectedOrder?->items ?? collect();
        $unsentItems = $selectedOrderItems->filter(fn ($i) => ! $i->isCancelled() && $i->kitchen_ticket_id === null);
        $deliveryFee = (float) ($selectedOrder?->delivery_fee ?? 0);
        $canVoid = auth()->user()->hasPermission('void_order_item');
        $qtyByProductId = $selectedOrderItems
            ->reject(fn ($i) => $i->isCancelled())
            ->groupBy('product_id')
            ->map(fn ($items) => (int) $items->sum('qty'));
        $defaultPaymentMethod = old('method', 'efectivo');
        $subtotalAmount = (float) ($selectedOrder?->total ?? 0) - $deliveryFee;
        $taxAmount = 0.00;
        $totalAmount = $subtotalAmount + $deliveryFee;
    @endphp
    <section class="pos-shell">
        <div class="pos-main">
            <div class="pos-toolbar">
                <a href="{{ route('web.orders.index') }}" class="pos-back">← Volver</a>
                <form method="GET" class="pos-search">
                    <input type="hidden" name="{{ array_key_first($routeKey) }}" value="{{ reset($routeKey) }}">
                    @if($selectedCategoryId !== null)
                        <input type="hidden" name="category" value="{{ $selectedCategoryId }}">
                    @endif
                    <div class="pos-search-wrap">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"></circle><path d="m21 21-4.3-4.3"></path></svg>
                        <input type="text" name="search" value="{{ $menuSearch }}" placeholder="Buscar en menú...">
                    </div>
                </form>
            </div>

            <div class="pos-menu-wrap">
                @if($menuCategories->isNotEmpty())
                    <div class="menu-category-grid">
                        @foreach($menuCategories as $menuCategory)
                            @php
                                $categoryRouteParams = $routeKey + ['category' => $menuCategory['id']];
                                if ($menuSearch !== '') {
                                    $categoryRouteParams['search'] = $menuSearch;
                                }
                                $isActiveCategory = (int) ($selectedCategoryId ?? -1) === (int) $menuCategory['id'];
                            @endphp
                            <a href="{{ route('web.orders.index', $categoryRouteParams) }}" class="menu-category-card {{ $isActiveCategory ? 'active' : '' }}">
                                <div class="menu-category-name">{{ $menuCategory['name'] }}</div>
                                <div class="menu-category-count">{{ $menuCategory['items_count'] }} items</div>
                            </a>
                        @endforeach
                    </div>
                @endif

                @if($menuCategories->isNotEmpty() && $selectedCategoryId === null)
                    <div class="menu-category-empty">Selecciona una categoría para ver los productos.</div>
                @elseif($products->isEmpty())
                    <div class="surface-card">
                        <p class="muted">No hay productos activos para mostrar.</p>
                    </div>
                @else
                    @if($selectedCategoryName)
                        @php
                            $backToCategoriesParams = $routeKey;
                            if ($menuSearch !== '') {
                                $backToCategoriesParams['search'] = $menuSearch;
                            }
                        @endphp
                        <div class="menu-stage-head">
                            <div class="menu-stage-title">{{ $selectedCategoryName }}</div>
                            <a href="{{ route('web.orders.index', $backToCategoriesParams) }}" class="menu-back-categories">← Categorías</a>
                        </div>
                    @endif
                    <div class="menu-grid">
                        @foreach($products as $product)
                            @php $qtyInOrder = (int) ($qtyByProductId->get($product->id) ?? 0); @endphp
                            <article class="menu-card">
                                <div class="menu-title">{{ $product->name }}</div>
                                <div class="menu-price">${{ number_format((float) $product->price, 2) }}</div>
                                <div class="menu-actions">
                                    <span class="menu-qty">{{ $qtyInOrder }} en pedido</span>
                                    @if($selectedOrder)
                                        <form method="POST" action="{{ route('web.orders.items', $selectedOrder->id) }}">
                                            @csrf
                                            <input type="hidden" name="product_id" value="{{ $product->id }}">
                                            <input type="hidden" name="qty" value="1">
                                            <button type="submit" class="menu-plus" title="Agregar item">+</button>
                                        </form>
                                    @else
                                        <button type="button" class="menu-plus" disabled title="Abre el pedido para agregar items">+</button>
                                    @endif
                                </div>
                            </article>
                        @endforeach
                    </div>
                @endif

                @if($selectedTable)
                <section class="table-switch-board">
                    <div class="table-switch-title">Cambiar de Mesa</div>
                    <div class="table-switch-grid">
                        @foreach($tables as $table)
                            @php
                                $tableActiveOrder = $activeOrdersByTable->get($table->id);
                                $isOccupied = (bool) $tableActiveOrder || in_array(($table->status?->value ?? $table->status), ['ocupada', 'reservada'], true);
                                $isCurrentTable = $table->id === $selectedTable->id;
                                $switchRouteParams = ['table' => $table->id];
                                if ($menuSearch !== '') {
                                    $switchRouteParams['search'] = $menuSearch;
                                }
                                if ($selectedCategoryId !== null) {
                                    $switchRouteParams['category'] = $selectedCategoryId;
                                }
                            @endphp
                            <a
                                href="{{ route('web.orders.index', $switchRouteParams) }}"
                                class="table-switch-card {{ $isOccupied ? 'occupied' : '' }} {{ $isCurrentTable ? 'current' : '' }}"
                            >
                                <strong>{{ $table->name }}</strong>
                                <small>{{ $isOccupied ? 'Ocupada' : 'Libre' }}</small>
                            </a>
                        @endforeach
                    </div>
                </section>
                @endif
            </div>
        </div>

        <aside class="pos-cart">
            <div class="pos-cart-head">
                <div class="pos-cart-title-wrap">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M8 2h8"></path><path d="M8 6h8"></path><path d="M8 10h8"></path><rect x="3" y="4" width="18" height="16" rx="2"></rect><path d="M9 14h6"></path><path d="M9 18h6"></path></svg>
                    <div class="pos-cart-title">{{ $selectedOrder?->label() ?? $selectedTable?->name }}</div>
                </div>
                <div class="pos-cart-chip">{{ $selectedOrder ? 'Pedido #'.$selectedOrder->id : 'Sin pedido' }}</div>
                <div class="cart-item-meta">{{ auth()->user()->name }}</div>
            </div>

            <div class="pos-cart-body">
                @if($selectedOrder && $selectedOrder->items->isNotEmpty())
                    <div class="cart-items">
                        @foreach($selectedOrder->items as $item)
                            <article class="cart-item {{ $item->isCancelled() ? 'cancelled' : '' }}">
                                <div class="cart-item-top">
                                    <span>{{ $loop->iteration }}. {{ $item->product_name }} x{{ $item->qty }}</span>
                                    <span>${{ number_format((float) $item->line_total, 0, ',', '.') }}</span>
                                </div>
                                <div class="cart-item-meta">
                                    ${{ number_format((float) $item->unit_price, 0, ',', '.') }} c/u
                                    @if($item->isCancelled())
                                        · <strong>Cancelado:</strong> {{ $item->cancel_reason }}
                                    @elseif($item->kitchen_ticket_id)
                                        <span class="sent-tag">En cocina</span>
                                    @else
                                        <span class="unsent-tag">Sin enviar</span>
                                    @endif
                                </div>
                                @if($item->note)
                                    <div class="cart-note">⚠ {{ $item->note }}</div>
                                @endif
                                @if(! $item->isCancelled())
                                    <div class="cart-item-tools">
                                        <form method="POST" action="{{ route('web.orders.items.note', [$selectedOrder->id, $item->id]) }}" style="display:flex;gap:6px;flex:1;">
                                            @csrf
                                            <input type="text" name="note" value="{{ $item->note }}" placeholder="Observación (sin cebolla…)" maxlength="255">
                                            <button type="submit">Guardar</button>
                                        </form>
                                        @if($canVoid)
                                            <form method="POST" action="{{ route('web.orders.items.cancel', [$selectedOrder->id, $item->id]) }}" onsubmit="var r=prompt('Motivo de la cancelación'); if(!r){return false;} this.reason.value=r; return true;">
                                                @csrf
                                                <input type="hidden" name="reason" value="">
                                                <button type="submit">Cancelar</button>
                                            </form>
                                        @endif
                                    </div>
                                @endif
                            </article>
                        @endforeach
                    </div>
                @else
                    <div class="cart-empty">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10 2v2"></path><path d="M14 2v2"></path><path d="M16 8a1 1 0 0 1 1 1v8a4 4 0 0 1-4 4H7a4 4 0 0 1-4-4V9a1 1 0 0 1 1-1h14a4 4 0 1 1 0 8h-1"></path><path d="M6 2v2"></path></svg>
                        <div style="font-size: 1.5rem; font-weight: 600;">El pedido está vacío</div>
                        <div>Toca productos para agregarlos</div>
                    </div>
                @endif
            </div>

            <div class="pos-cart-foot">
                @if(!$selectedOrder)
                    <form method="POST" action="{{ route('web.orders.store') }}" class="charge-form">
                        @csrf
                        <input type="hidden" name="table_id" value="{{ $selectedTable->id }}">
                        <input type="hidden" name="search" value="{{ $menuSearch }}">
                        @if($selectedCategoryId !== null)
                            <input type="hidden" name="category" value="{{ $selectedCategoryId }}">
                        @endif
                        <button type="submit" class="btn btn-primary" style="width: 100%;">Abrir Pedido</button>
                    </form>
                @else
                    @if($errors->has('order'))
                        <p style="color:#f87171;margin:0 0 8px;">{{ $errors->first('order') }}</p>
                    @endif

                    @if($selectedOrder->type !== \App\Enums\OrderType::Table)
                        <div class="delivery-box">
                            <div><strong>{{ $selectedOrder->customer_name }}</strong> @if($selectedOrder->customer_phone) · {{ $selectedOrder->customer_phone }} @endif</div>
                            @if($selectedOrder->delivery_address)<div>📍 {{ $selectedOrder->delivery_address }}</div>@endif
                            @if($selectedOrder->delivery_notes)<div class="cart-note">{{ $selectedOrder->delivery_notes }}</div>@endif
                            <div class="delivery-actions">
                                @foreach($deliveryStatuses as $deliveryStatus)
                                    @continue($deliveryStatus === \App\Enums\DeliveryStatus::Dispatched && $selectedOrder->type === \App\Enums\OrderType::Takeaway)
                                    <form method="POST" action="{{ route('web.orders.delivery', $selectedOrder->id) }}" style="display:contents;">
                                        @csrf
                                        <input type="hidden" name="status" value="{{ $deliveryStatus->value }}">
                                        <button type="submit" class="{{ $selectedOrder->delivery_status === $deliveryStatus ? 'on' : '' }}" data-once>{{ $deliveryStatus->label() }}</button>
                                    </form>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    @if(auth()->user()->hasPermission('send_to_kitchen'))
                        <form method="POST" action="{{ route('web.orders.send', $selectedOrder->id) }}">
                            @csrf
                            <button type="submit" class="btn btn-primary btn-kitchen" data-once {{ $unsentItems->isEmpty() ? 'disabled' : '' }}>
                                {{ $unsentItems->isEmpty() ? 'Todo enviado a cocina' : 'Enviar a cocina ('.$unsentItems->sum('qty').')' }}
                            </button>
                        </form>
                    @endif

                    <div class="summary-lines">
                        <div class="summary-line">
                            <span>Productos</span>
                            <strong>${{ number_format($subtotalAmount, 0, ',', '.') }}</strong>
                        </div>
                        @if($deliveryFee > 0)
                            <div class="summary-line">
                                <span>Domicilio</span>
                                <strong>${{ number_format($deliveryFee, 0, ',', '.') }}</strong>
                            </div>
                        @endif
                        <div class="summary-divider"></div>
                        <div class="summary-line total">
                            <span>Total</span>
                            <span>${{ number_format($totalAmount, 0, ',', '.') }}</span>
                        </div>
                    </div>

                    @if(auth()->user()->hasPermission('can_charge_order'))
                        <div class="payment-method-title">Método de Pago</div>
                        <div class="payment-method-grid">
                            <button type="button" class="payment-method-btn {{ $defaultPaymentMethod === 'efectivo' ? 'active' : '' }}" data-pay-method="efectivo">Efectivo</button>
                            <button type="button" class="payment-method-btn {{ $defaultPaymentMethod === 'nequi' ? 'active' : '' }}" data-pay-method="nequi">Nequi</button>
                            <button type="button" class="payment-method-btn" disabled>Billetera</button>
                        </div>

                        <div class="charge-form">
                            <form method="POST" action="{{ route('web.orders.charge', $selectedOrder->id) }}" data-charge-form>
                                @csrf
                                <input type="hidden" name="method" value="{{ $defaultPaymentMethod }}" data-charge-method-input>
                                <button type="submit" class="btn btn-primary" style="width: 100%;">Cobrar Pedido</button>
                            </form>
                        </div>
                    @else
                        <p class="muted">No tienes permiso para cobrar pedidos.</p>
                    @endif
                @endif
            </div>
        </aside>
    </section>

    @if($selectedOrder && auth()->user()->hasPermission('can_charge_order'))
        <script>
            (function () {
                const methodButtons = document.querySelectorAll('[data-pay-method]');
                const methodInput = document.querySelector('[data-charge-method-input]');

                if (!methodButtons.length || !methodInput) {
                    return;
                }

                methodButtons.forEach(function (button) {
                    button.addEventListener('click', function () {
                        methodInput.value = button.dataset.payMethod;
                        methodButtons.forEach(function (item) {
                            item.classList.remove('active');
                        });
                        button.classList.add('active');
                    });
                });
            })();
        </script>
    @endif
@endif
<script>
    // Evita envios dobles por pulsaciones repetidas.
    document.addEventListener('submit', function (e) {
        var btn = e.target.querySelector('[data-once], button[type=submit]');
        if (e.defaultPrevented) { return; }
        if (e.target.dataset.sent) { e.preventDefault(); return; }
        e.target.dataset.sent = '1';
        if (btn) { setTimeout(function () { btn.disabled = true; }, 0); }
    });
</script>
@endsection
