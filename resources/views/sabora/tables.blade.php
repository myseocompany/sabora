@extends('sabora.layout')

@section('content')
@php
    $showModal = isset($errors) && $errors->hasAny(['name', 'capacity']);
@endphp

<style>
    .tables-shell {
        display: grid;
        gap: 1rem;
    }

    .tables-head {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 1rem;
        flex-wrap: wrap;
    }

    .tables-head h1 {
        font-size: clamp(2rem, 2.5vw, 3rem);
        line-height: 1.05;
    }

    .tables-head p {
        margin-top: 0.35rem;
        color: hsl(var(--muted-foreground));
        font-size: 1rem;
    }

    .add-table-btn {
        min-height: 3rem;
        min-width: 170px;
        border-radius: 0.9rem;
        font-size: 1.15rem;
        line-height: 1;
        gap: 0.55rem;
        padding-inline: 1rem;
        font-family: var(--font-display);
    }

    .add-table-btn span {
        font-size: 1.25rem;
        line-height: 1;
    }

    .tables-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
        gap: 1rem;
    }

    .table-card {
        border: 1px solid hsl(var(--border));
        border-radius: 1.6rem;
        background: hsl(var(--card));
        min-height: 230px;
        padding: 1rem;
        display: grid;
        align-content: space-between;
        gap: 0.9rem;
        position: relative;
        transition: border-color 0.2s ease, box-shadow 0.2s ease, transform 0.2s ease;
    }

    .table-card:hover {
        transform: translateY(-1px);
        box-shadow: 0 10px 20px rgba(0, 0, 0, 0.06);
    }

    .table-card.is-busy {
        border-color: hsl(var(--primary));
    }

    .table-card.is-cleaning {
        border-color: hsl(var(--info));
    }

    .table-card-main {
        display: grid;
        justify-items: center;
        gap: 0.8rem;
        align-content: center;
        text-align: center;
    }

    .table-icon {
        width: 4.35rem;
        height: 4.35rem;
        border-radius: 999px;
        background: hsl(var(--secondary));
        color: hsl(var(--foreground));
        display: grid;
        place-items: center;
    }

    .table-icon svg {
        width: 2rem;
        height: 2rem;
        stroke-width: 1.8;
    }

    .table-card.is-busy .table-icon {
        background: hsl(var(--primary));
        color: hsl(var(--primary-foreground));
    }

    .table-card.is-cleaning .table-icon {
        background: hsl(var(--info) / 0.12);
        color: hsl(var(--info));
    }

    .table-name {
        font-size: 2rem;
        line-height: 1;
    }

    .table-status {
        font-size: 0.78rem;
        letter-spacing: 0.09em;
        text-transform: uppercase;
        color: hsl(var(--muted-foreground));
        font-weight: 700;
    }

    .table-card.is-busy .table-status {
        color: hsl(var(--primary));
    }

    .table-card.is-cleaning .table-status {
        color: hsl(var(--info));
    }

    .table-foot {
        display: flex;
        gap: 0.5rem;
        align-items: center;
        opacity: 0;
        transform: translateY(6px);
        pointer-events: none;
        transition: opacity 0.2s ease, transform 0.2s ease;
    }

    .table-card:hover .table-foot,
    .table-card:focus-within .table-foot {
        opacity: 1;
        transform: translateY(0);
        pointer-events: auto;
    }

    .table-foot select {
        flex: 1;
        min-width: 0;
        min-height: 2.4rem;
        border-radius: 0.7rem;
        font-size: 0.86rem;
        text-transform: capitalize;
    }

    .table-save-btn {
        min-height: 2.4rem;
        padding-inline: 0.75rem;
        border-radius: 0.7rem;
        font-size: 0.82rem;
    }

    .tables-empty {
        border: 1px dashed hsl(var(--border));
        border-radius: 1rem;
        background: hsl(var(--card));
        padding: 2rem;
        text-align: center;
        color: hsl(var(--muted-foreground));
    }

    .modal-backdrop {
        position: fixed;
        inset: 0;
        background: rgba(14, 14, 14, 0.62);
        z-index: 55;
        display: grid;
        place-items: center;
        padding: 1rem;
    }

    .modal-backdrop.hidden {
        display: none;
    }

    .table-modal-card {
        width: min(560px, 100%);
        border-radius: 0.95rem;
        border: 1px solid hsl(var(--border));
        background: hsl(var(--card));
        box-shadow: 0 28px 38px rgba(0, 0, 0, 0.35);
        padding: 1.15rem;
    }

    .table-modal-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.6rem;
        margin-bottom: 0.9rem;
    }

    .table-modal-head h2 {
        font-size: 2rem;
        line-height: 1;
    }

    .table-modal-close {
        border: 0;
        background: transparent;
        color: hsl(var(--muted-foreground));
        font-size: 1.8rem;
        line-height: 1;
        cursor: pointer;
        padding: 0;
    }

    .table-modal-close:hover {
        color: hsl(var(--foreground));
    }

    .table-modal-form {
        display: grid;
        gap: 0.75rem;
    }

    .table-modal-form label {
        margin-bottom: 0.24rem;
        font-size: 0.9rem;
        text-transform: none;
        letter-spacing: 0;
        font-weight: 600;
        color: hsl(var(--foreground));
    }

    .table-modal-form input {
        min-height: 3rem;
        border-radius: 0.9rem;
        font-size: 1.1rem;
    }

    .table-save-modal-btn {
        min-height: 3.1rem;
        border-radius: 0.9rem;
        font-size: 1.65rem;
        font-family: var(--font-display);
    }

    @media (max-width: 900px) {
        .add-table-btn {
            width: 100%;
        }

        .tables-grid {
            grid-template-columns: repeat(auto-fill, minmax(170px, 1fr));
        }

        .table-card {
            min-height: 188px;
        }

        .table-foot {
            opacity: 1;
            transform: none;
            pointer-events: auto;
        }
    }
</style>

<section class="tables-shell">
    <div class="tables-head">
        <div>
            <h1>Mapa de Mesas</h1>
            <p>Administra la distribución y disponibilidad de mesas.</p>
        </div>

        <button type="button" class="btn btn-primary add-table-btn" data-open-table-modal>
            <span>+</span> Agregar Mesa
        </button>
    </div>

    @if($tables->isEmpty())
        <div class="tables-empty">Sin mesas registradas.</div>
    @else
        <div class="tables-grid">
            @foreach($tables as $table)
                @php
                    $statusValue = (string) ($table->status?->value ?? $table->status);
                    $statusLabel = ucfirst($statusValue);
                    $isBusy = in_array($statusValue, ['ocupada', 'reservada'], true);
                    $isCleaning = $statusValue === 'limpieza';
                    $cardClass = $isCleaning ? 'is-cleaning' : ($isBusy ? 'is-busy' : '');
                @endphp

                <article class="table-card {{ $cardClass }}">
                    <div class="table-card-main">
                        <div class="table-icon" aria-hidden="true">
                            @if($isBusy)
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M18 21a8 8 0 0 0-12 0"></path><circle cx="12" cy="7" r="4"></circle></svg>
                            @elseif($isCleaning)
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18"></path><path d="M8 6V4a2 2 0 1 1 4 0v2"></path><path d="M6 6v11a2 2 0 0 0 2 2h8a2 2 0 0 0 2-2V6"></path><path d="m10 11 4 4"></path><path d="m14 11-4 4"></path></svg>
                            @else
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M10 2v2"></path><path d="M14 2v2"></path><path d="M16 8a1 1 0 0 1 1 1v8a4 4 0 0 1-4 4H7a4 4 0 0 1-4-4V9a1 1 0 0 1 1-1h14a4 4 0 1 1 0 8h-1"></path><path d="M6 2v2"></path></svg>
                            @endif
                        </div>
                        <h3 class="table-name">{{ $table->name }}</h3>
                        <span class="table-status">{{ $statusLabel }}</span>
                    </div>

                    <form method="POST" action="{{ route('web.tables.status', $table->id) }}" class="table-foot">
                        @csrf
                        <select name="status" aria-label="Estado de {{ $table->name }}">
                            @foreach($statuses as $status)
                                <option value="{{ $status->value }}" @selected($statusValue === $status->value)>{{ ucfirst($status->value) }}</option>
                            @endforeach
                        </select>
                        <button type="submit" class="btn btn-muted table-save-btn">Guardar</button>
                    </form>
                </article>
            @endforeach
        </div>
    @endif
</section>

<div class="modal-backdrop {{ $showModal ? '' : 'hidden' }}" data-table-modal>
    <div class="table-modal-card" role="dialog" aria-modal="true" aria-labelledby="table-modal-title" onclick="event.stopPropagation()">
        <div class="table-modal-head">
            <h2 id="table-modal-title">Nueva Mesa</h2>
            <button type="button" class="table-modal-close" aria-label="Cerrar" data-close-table-modal>&times;</button>
        </div>

        <form method="POST" action="{{ route('web.tables.store') }}" class="table-modal-form">
            @csrf
            <div>
                <label for="table-name">Nombre / Número de Mesa</label>
                <input id="table-name" type="text" name="name" value="{{ old('name') }}" placeholder="Ej.: Mesa 1, Terraza A" required>
            </div>

            <input type="hidden" name="capacity" value="{{ old('capacity', 2) }}">

            <button type="submit" class="btn btn-primary table-save-modal-btn">Guardar Mesa</button>
        </form>
    </div>
</div>

<script>
    (function () {
        const modal = document.querySelector('[data-table-modal]');
        const openBtn = document.querySelector('[data-open-table-modal]');
        const closeBtn = document.querySelector('[data-close-table-modal]');

        if (!modal || !openBtn || !closeBtn) {
            return;
        }

        const open = function () {
            modal.classList.remove('hidden');
        };

        const close = function () {
            modal.classList.add('hidden');
        };

        openBtn.addEventListener('click', open);
        closeBtn.addEventListener('click', close);
        modal.addEventListener('click', close);

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') {
                close();
            }
        });
    })();
</script>
@endsection
