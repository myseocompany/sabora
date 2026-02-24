@extends('sabora.layout')

@section('content')
<style>
    .dashboard-shell {
        display: grid;
        gap: 0.95rem;
    }

    .dashboard-toolbar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.7rem;
        flex-wrap: wrap;
    }

    .dashboard-search {
        position: relative;
        width: min(480px, 100%);
    }

    .dashboard-search svg {
        position: absolute;
        left: 0.75rem;
        top: 50%;
        width: 0.95rem;
        height: 0.95rem;
        color: hsl(var(--muted-foreground));
        transform: translateY(-50%);
    }

    .dashboard-search input {
        min-height: 2.7rem;
        padding-left: 2.25rem;
        border-radius: 0.8rem;
        background: hsl(var(--card));
    }

    .dashboard-toolbar-right {
        display: flex;
        align-items: center;
        gap: 0.45rem;
    }

    .dashboard-period {
        min-height: 2.7rem;
        min-width: 120px;
        border-radius: 0.8rem;
        background: hsl(var(--card));
    }

    .dashboard-icon-btn {
        width: 2.7rem;
        height: 2.7rem;
        border-radius: 0.8rem;
        border: 1px solid hsl(var(--border));
        background: hsl(var(--card));
        color: hsl(var(--foreground));
        display: grid;
        place-items: center;
        cursor: pointer;
    }

    .dashboard-icon-btn svg {
        width: 1rem;
        height: 1rem;
    }

    .dashboard-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.8rem;
        flex-wrap: wrap;
    }

    .dashboard-head h1 {
        font-size: clamp(1.9rem, 2.3vw, 2.7rem);
        line-height: 1.04;
    }

    .dashboard-head p {
        margin-top: 0.22rem;
        color: hsl(var(--muted-foreground));
        font-size: 0.95rem;
    }

    .dashboard-add-btn {
        min-height: 2.9rem;
        border-radius: 999px;
        padding-inline: 1rem;
        font-size: 0.93rem;
    }

    .dashboard-stats {
        display: grid;
        grid-template-columns: repeat(12, minmax(0, 1fr));
        gap: 0.7rem;
    }

    .dashboard-stat {
        grid-column: span 3;
        border: 1px solid hsl(var(--border));
        border-radius: 0.95rem;
        background: hsl(var(--card));
        padding: 0.85rem;
        display: grid;
        gap: 0.25rem;
    }

    .dashboard-stat-title {
        color: hsl(var(--muted-foreground));
        font-size: 0.78rem;
    }

    .dashboard-stat-value {
        font-size: 2.15rem;
        line-height: 1;
        font-family: var(--font-display);
        font-weight: 700;
    }

    .dashboard-stat-meta {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.35rem;
    }

    .dashboard-trend {
        font-size: 0.76rem;
        font-weight: 700;
    }

    .dashboard-trend.up {
        color: #1c8752;
    }

    .dashboard-trend.down {
        color: #be3e3f;
    }

    .dashboard-spark {
        width: 86px;
        height: 26px;
    }

    .dashboard-spark path {
        fill: none;
        stroke-width: 2.3;
        stroke-linecap: round;
    }

    .dashboard-board {
        border: 1px solid hsl(var(--border));
        border-radius: 1rem;
        background: hsl(var(--card));
        padding: 0.85rem;
        display: grid;
        gap: 0.75rem;
    }

    .dashboard-board-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.6rem;
        flex-wrap: wrap;
    }

    .dashboard-board-head h2 {
        font-size: 1.8rem;
        line-height: 1;
    }

    .live-label {
        color: #d62b2b;
    }

    .today-summary {
        color: hsl(var(--muted-foreground));
        font-size: 0.82rem;
        display: inline-flex;
        align-items: center;
        gap: 0.42rem;
    }

    .today-pill {
        border-radius: 999px;
        background: hsl(var(--secondary));
        color: hsl(var(--foreground));
        padding: 0.18rem 0.52rem;
        font-weight: 700;
        font-size: 0.73rem;
    }

    .dashboard-table-wrap {
        overflow: auto;
    }

    .dashboard-table {
        width: 100%;
        border-collapse: separate;
        border-spacing: 0;
        min-width: 910px;
    }

    .dashboard-table thead th {
        text-align: left;
        font-size: 0.77rem;
        color: hsl(var(--muted-foreground));
        font-weight: 700;
        padding: 0.58rem 0.52rem;
        border-bottom: 1px solid hsl(var(--border));
        white-space: nowrap;
    }

    .dashboard-table tbody td {
        padding: 0.68rem 0.52rem;
        border-bottom: 1px solid hsl(var(--border));
        font-size: 0.86rem;
        white-space: nowrap;
    }

    .dashboard-table tbody tr:hover {
        background: hsl(var(--background));
    }

    .order-link {
        color: hsl(var(--foreground));
        text-decoration: none;
        font-weight: 700;
    }

    .order-link:hover {
        color: hsl(var(--primary));
    }

    .dash-badge {
        display: inline-flex;
        align-items: center;
        border-radius: 999px;
        padding: 0.15rem 0.55rem;
        font-size: 0.72rem;
        font-weight: 700;
        border: 1px solid transparent;
    }

    .dash-status-pending {
        background: #fef4dc;
        color: #8f6a00;
        border-color: #f3d88f;
    }

    .dash-status-cooking {
        background: #dfe7ff;
        color: #2553c4;
        border-color: #b7c7f7;
    }

    .dash-status-ready {
        background: #daf8e3;
        color: #1c8752;
        border-color: #99dfb3;
    }

    .dash-status-delivered {
        background: #eadcf8;
        color: #6a2fa0;
        border-color: #ccb0ea;
    }

    .dash-type {
        background: hsl(var(--secondary));
        color: hsl(var(--foreground));
        border-color: hsl(var(--border));
    }

    .dash-priority-urgent {
        background: #fee8d6;
        color: #b0681d;
        border-color: #f2c79f;
    }

    .dash-priority-normal {
        background: #f1f3f5;
        color: #6b7280;
        border-color: #d9dde2;
    }

    .dash-alert {
        color: #ba8a00;
        font-weight: 700;
        font-size: 0.78rem;
    }

    .dash-empty {
        border: 1px dashed hsl(var(--border));
        border-radius: 0.9rem;
        padding: 1.2rem;
        text-align: center;
        color: hsl(var(--muted-foreground));
        font-size: 0.92rem;
    }

    @media (max-width: 1080px) {
        .dashboard-stat {
            grid-column: span 6;
        }
    }

    @media (max-width: 760px) {
        .dashboard-stat {
            grid-column: span 12;
        }

        .dashboard-add-btn {
            width: 100%;
            justify-content: center;
        }
    }
</style>

<section class="dashboard-shell">
    <form method="GET" class="dashboard-toolbar">
        <div class="dashboard-search">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"></circle><path d="m21 21-4.3-4.3"></path></svg>
            <input type="text" name="search" value="{{ $dashboardFilters['search'] }}" placeholder="Buscar pedido, mesa o cliente...">
        </div>

        <div class="dashboard-toolbar-right">
            <select name="period" class="dashboard-period">
                <option value="today" @selected($dashboardFilters['period'] === 'today')>Hoy</option>
                <option value="week" @selected($dashboardFilters['period'] === 'week')>Esta semana</option>
                <option value="all" @selected($dashboardFilters['period'] === 'all')>Todo</option>
            </select>
            <button type="submit" class="dashboard-icon-btn" aria-label="Buscar">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"></circle><path d="m21 21-4.3-4.3"></path></svg>
            </button>
        </div>
    </form>

    <div class="dashboard-head">
        <div>
            <h1>Gestión de Pedidos</h1>
            <p>Tablero operativo en vivo para pedidos del restaurante.</p>
        </div>
        <a href="{{ route('web.orders.index') }}" class="btn btn-primary dashboard-add-btn">+ Nuevo Pedido</a>
    </div>

    <div class="dashboard-stats">
        @php
            $sparkPalette = ['#3aa0e4', '#2fbf71', '#3a89e8', '#e26060'];
            $sparkPaths = [
                'M2 18 C8 6, 12 15, 18 8 C22 4, 26 13, 30 7',
                'M2 16 C7 12, 11 9, 15 13 C19 18, 24 4, 30 10',
                'M2 17 C6 9, 11 16, 16 8 C21 2, 25 14, 30 6',
                'M2 8 C7 14, 11 11, 16 17 C21 22, 25 9, 30 15',
            ];
        @endphp
        @foreach($dashboardCards as $index => $card)
            <article class="dashboard-stat">
                <div class="dashboard-stat-title">{{ $card['title'] }}</div>
                <div class="dashboard-stat-value">{{ $card['value'] }}</div>
                <div class="dashboard-stat-meta">
                    @php
                        $trend = $card['trend'];
                        $isUp = (bool) $trend['is_positive'];
                        $trendValue = number_format(abs((float) $trend['value']), 1);
                    @endphp
                    <span class="dashboard-trend {{ $isUp ? 'up' : 'down' }}">{{ $isUp ? '↗' : '↘' }} {{ $trendValue }}% vs ayer</span>
                    <svg class="dashboard-spark" viewBox="0 0 32 24" aria-hidden="true">
                        <path d="{{ $sparkPaths[$index % count($sparkPaths)] }}" style="stroke: {{ $sparkPalette[$index % count($sparkPalette)] }};"></path>
                    </svg>
                </div>
            </article>
        @endforeach
    </div>

    <section class="dashboard-board">
        <div class="dashboard-board-head">
            <h2><span class="live-label">Seguimiento</span> de Pedidos</h2>
            <div class="today-summary">
                <span class="today-pill">Hoy</span>
                <span>{{ $todayOrderStats['complete'] }}/{{ $todayOrderStats['total'] }} completados · {{ $todayOrderStats['percent'] }}%</span>
            </div>
        </div>

        @if($trackingOrders->isEmpty())
            <div class="dash-empty">No se encontraron pedidos con los filtros seleccionados.</div>
        @else
            <div class="dashboard-table-wrap">
                <table class="dashboard-table">
                    <thead>
                        <tr>
                            <th>Pedido</th>
                            <th>Hora</th>
                            <th>Estado</th>
                            <th>Tipo</th>
                            <th>Prioridad</th>
                            <th>Alerta</th>
                            <th>Detalle</th>
                            <th>Acción</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($trackingOrders as $order)
                            @php
                                $statusRaw = (string) ($order->status?->value ?? $order->status);
                                $statusMeta = match ($statusRaw) {
                                    'en_preparacion' => ['label' => 'En preparación', 'class' => 'dash-status-cooking'],
                                    'servido' => ['label' => 'Listo', 'class' => 'dash-status-ready'],
                                    'cerrado' => ['label' => 'Entregado', 'class' => 'dash-status-delivered'],
                                    default => ['label' => 'Pendiente', 'class' => 'dash-status-pending'],
                                };

                                $orderTime = $order->opened_at ? \Illuminate\Support\Carbon::parse($order->opened_at) : \Illuminate\Support\Carbon::parse($order->created_at);
                                $elapsedMinutes = max(0, now()->diffInMinutes($orderTime));
                                $priorityMeta = $elapsedMinutes >= 30 && $statusRaw !== 'cerrado'
                                    ? ['label' => 'Urgente', 'class' => 'dash-priority-urgent']
                                    : ['label' => 'Normal', 'class' => 'dash-priority-normal'];
                                $orderType = $order->customer_id ? 'Para llevar' : 'En mesa';
                                $alertLabel = $elapsedMinutes >= 20 && $statusRaw !== 'cerrado' ? 'Alerta ⚠' : 'OK 🙂';
                            @endphp
                            <tr>
                                <td><a class="order-link" href="{{ route('web.orders.index', ['table' => $order->table_id]) }}">Pedido #{{ str_pad((string) $order->id, 4, '0', STR_PAD_LEFT) }}</a></td>
                                <td>{{ $orderTime->format('H:i') }}</td>
                                <td><span class="dash-badge {{ $statusMeta['class'] }}">{{ $statusMeta['label'] }}</span></td>
                                <td><span class="dash-badge dash-type">{{ $orderType }}</span></td>
                                <td><span class="dash-badge {{ $priorityMeta['class'] }}">{{ $priorityMeta['label'] }}</span></td>
                                <td><span class="dash-alert">{{ $alertLabel }}</span></td>
                                <td><a class="order-link" href="{{ route('web.orders.index', ['table' => $order->table_id]) }}">Ver</a></td>
                                <td>...</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
</section>
@endsection
