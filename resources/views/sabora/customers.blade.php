@extends('sabora.layout')

@section('content')
@php
    $showModal = isset($errors) && $errors->hasAny(['name', 'phone']);
@endphp

<style>
    .customers-head {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 1rem;
        margin-bottom: 1.1rem;
    }

    .customers-head h1 {
        font-size: clamp(2rem, 2.45vw, 2.95rem);
        line-height: 1.05;
    }

    .customers-head p {
        margin-top: 0.35rem;
        color: hsl(var(--muted-foreground));
        font-size: 1rem;
    }

    .add-customer-btn {
        min-height: 3rem;
        min-width: 185px;
        border-radius: 0.9rem;
        font-size: 1.2rem;
        line-height: 1;
        gap: 0.5rem;
        padding-inline: 1rem;
        font-family: var(--font-display);
        box-shadow: 0 10px 18px hsl(var(--primary) / 0.2);
    }

    .add-customer-btn span {
        font-size: 1.25rem;
        line-height: 1;
    }

    .customers-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
        gap: 0.9rem;
    }

    .customer-row {
        border: 1px solid hsl(var(--border));
        border-radius: 1rem;
        background: hsl(var(--card));
        min-height: 92px;
        padding: 0.88rem 1rem;
        display: flex;
        align-items: center;
        gap: 0.82rem;
    }

    .customer-icon {
        width: 2.85rem;
        height: 2.85rem;
        border-radius: 999px;
        background: hsl(var(--secondary));
        color: hsl(var(--primary));
        display: grid;
        place-items: center;
        flex-shrink: 0;
    }

    .customer-icon svg {
        width: 1.35rem;
        height: 1.35rem;
    }

    .customer-main {
        min-width: 0;
    }

    .customer-name {
        font-size: 1.08rem;
        font-weight: 700;
        line-height: 1.2;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .customer-phone {
        margin-top: 0.22rem;
        color: hsl(var(--muted-foreground));
        font-size: 0.95rem;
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

    .customer-modal-card {
        width: min(560px, 100%);
        border-radius: 0.95rem;
        border: 1px solid hsl(var(--border));
        background: hsl(var(--card));
        box-shadow: 0 28px 38px rgba(0, 0, 0, 0.35);
        padding: 1.15rem;
    }

    .customer-modal-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.6rem;
        margin-bottom: 0.9rem;
    }

    .customer-modal-head h2 {
        font-size: 2rem;
        line-height: 1;
    }

    .customer-modal-close {
        border: 0;
        background: transparent;
        color: hsl(var(--muted-foreground));
        font-size: 1.8rem;
        line-height: 1;
        cursor: pointer;
        padding: 0;
    }

    .customer-modal-close:hover {
        color: hsl(var(--foreground));
    }

    .customer-modal-form {
        display: grid;
        gap: 0.75rem;
    }

    .customer-modal-form label {
        margin-bottom: 0.24rem;
        font-size: 0.9rem;
        text-transform: none;
        letter-spacing: 0;
        font-weight: 600;
        color: hsl(var(--foreground));
    }

    .customer-modal-form input {
        min-height: 3rem;
        border-radius: 0.9rem;
        font-size: 1.1rem;
    }

    .customer-save-btn {
        min-height: 3.1rem;
        border-radius: 0.9rem;
        font-size: 1.65rem;
        font-family: var(--font-display);
    }

    @media (max-width: 900px) {
        .customers-head {
            flex-wrap: wrap;
        }

        .add-customer-btn {
            width: 100%;
        }

        .customers-grid {
            grid-template-columns: 1fr;
        }
    }
</style>

<section>
    <div class="customers-head">
        <div>
            <h1>Clientes</h1>
            <p>Administra la base de datos de clientes.</p>
        </div>
        <button type="button" class="btn btn-primary add-customer-btn" data-open-customer-modal>
            <span>+</span> Agregar Cliente
        </button>
    </div>

    @if($customers->isEmpty())
        <div class="surface-card" style="max-width: 540px;">
            <p class="muted">Aún no hay clientes registrados.</p>
        </div>
    @else
        <div class="customers-grid">
            @foreach($customers as $customer)
                <article class="customer-row">
                    <div class="customer-icon" aria-hidden="true">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M22 21v-2a4 4 0 0 0-3-3.87"></path><path d="M16 3.13a4 4 0 0 1 0 7.75"></path></svg>
                    </div>
                    <div class="customer-main">
                        <div class="customer-name">{{ $customer->name }}</div>
                        <div class="customer-phone">{{ $customer->phone ?: 'Sin teléfono' }}</div>
                    </div>
                </article>
            @endforeach
        </div>

        <div class="pagination">{{ $customers->links('pagination::default') }}</div>
    @endif
</section>

<div class="modal-backdrop {{ $showModal ? '' : 'hidden' }}" data-customer-modal>
    <div class="customer-modal-card" role="dialog" aria-modal="true" aria-labelledby="customer-modal-title" onclick="event.stopPropagation()">
        <div class="customer-modal-head">
            <h2 id="customer-modal-title">Nuevo Cliente</h2>
            <button type="button" class="customer-modal-close" aria-label="Cerrar" data-close-customer-modal>&times;</button>
        </div>

        <form method="POST" action="{{ route('web.customers.store') }}" class="customer-modal-form">
            @csrf
            <div>
                <label for="name">Nombre</label>
                <input id="name" type="text" name="name" value="{{ old('name') }}" required>
            </div>

            <div>
                <label for="phone">Teléfono (Opcional)</label>
                <input id="phone" type="text" name="phone" value="{{ old('phone') }}">
            </div>

            <button type="submit" class="btn btn-primary customer-save-btn">Guardar Cliente</button>
        </form>
    </div>
</div>

<script>
    (function () {
        const modal = document.querySelector('[data-customer-modal]');
        const openBtn = document.querySelector('[data-open-customer-modal]');
        const closeBtn = document.querySelector('[data-close-customer-modal]');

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
