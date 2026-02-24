@extends('sabora.layout')

@section('content')
@php
    $showModal = $errors->hasAny(['name', 'price', 'is_active']);
@endphp

<style>
    .products-head {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 1rem;
        margin-bottom: 1.1rem;
    }

    .products-head h1 {
        font-size: clamp(2rem, 2.4vw, 2.9rem);
        line-height: 1.05;
    }

    .products-head p {
        margin-top: 0.35rem;
        color: hsl(var(--muted-foreground));
        font-size: 1rem;
    }

    .add-item-btn {
        min-height: 3rem;
        min-width: 165px;
        border-radius: 0.9rem;
        font-size: 1.25rem;
        line-height: 1;
        gap: 0.5rem;
        padding-inline: 1rem;
        font-family: var(--font-display);
    }

    .add-item-btn span {
        font-size: 1.25rem;
        line-height: 1;
    }

    .products-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(260px, 1fr));
        gap: 0.95rem;
    }

    .product-row {
        border: 1px solid #1f1f1f;
        border-radius: 1.2rem;
        background: hsl(var(--card));
        min-height: 108px;
        padding: 0.9rem;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.7rem;
    }

    .product-main {
        display: flex;
        align-items: center;
        gap: 0.8rem;
        min-width: 0;
    }

    .product-icon {
        width: 3rem;
        height: 3rem;
        border-radius: 0.9rem;
        background: hsl(var(--secondary));
        color: hsl(var(--foreground));
        display: grid;
        place-items: center;
        flex-shrink: 0;
    }

    .product-icon svg {
        width: 1.45rem;
        height: 1.45rem;
    }

    .product-info {
        min-width: 0;
    }

    .product-name {
        font-size: 1.08rem;
        font-weight: 700;
        line-height: 1.2;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .product-price {
        margin-top: 0.28rem;
        color: hsl(var(--primary));
        font-family: var(--font-display);
        font-size: 1.85rem;
        line-height: 1;
        font-weight: 700;
    }

    .product-meta {
        display: grid;
        gap: 0.4rem;
        text-align: right;
    }

    .product-status {
        font-size: 0.76rem;
        letter-spacing: 0.08em;
        text-transform: uppercase;
        color: hsl(var(--muted-foreground));
        font-weight: 700;
    }

    .product-status.off {
        color: hsl(var(--destructive));
    }

    .product-toggle {
        min-height: 2rem;
        min-width: 92px;
        border-radius: 999px;
        font-size: 0.76rem;
        padding: 0.3rem 0.58rem;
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

    .modal-card {
        width: min(490px, 100%);
        border-radius: 0.95rem;
        border: 1px solid hsl(var(--border));
        background: hsl(var(--card));
        box-shadow: 0 28px 38px rgba(0, 0, 0, 0.35);
        padding: 1.15rem;
    }

    .modal-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.6rem;
        margin-bottom: 0.95rem;
    }

    .modal-head h2 {
        font-size: 2.1rem;
        line-height: 1;
    }

    .modal-close {
        border: 0;
        background: transparent;
        color: hsl(var(--muted-foreground));
        font-size: 1.8rem;
        line-height: 1;
        cursor: pointer;
        padding: 0;
    }

    .modal-close:hover {
        color: hsl(var(--foreground));
    }

    .modal-form {
        display: grid;
        gap: 0.75rem;
    }

    .modal-form label {
        margin-bottom: 0.22rem;
        font-size: 0.88rem;
        text-transform: none;
        letter-spacing: 0;
        font-weight: 600;
        color: hsl(var(--foreground));
    }

    .modal-form input {
        min-height: 3rem;
        border-radius: 0.9rem;
        font-size: 1.2rem;
    }

    .modal-switch {
        border: 1px solid hsl(var(--border));
        border-radius: 0.85rem;
        padding: 0.78rem 0.92rem;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.8rem;
    }

    .modal-switch span {
        font-size: 1.5rem;
        line-height: 1;
        font-family: var(--font-display);
        font-weight: 600;
    }

    .switch-ui {
        position: relative;
        width: 44px;
        height: 26px;
        display: inline-block;
    }

    .switch-ui input {
        appearance: none;
        position: absolute;
        inset: 0;
        margin: 0;
        cursor: pointer;
        border: 0;
        background: transparent;
        min-height: 0;
    }

    .switch-track {
        width: 44px;
        height: 26px;
        border-radius: 999px;
        background: hsl(var(--border));
        transition: background-color 0.2s ease;
    }

    .switch-thumb {
        position: absolute;
        top: 3px;
        left: 3px;
        width: 20px;
        height: 20px;
        border-radius: 999px;
        background: hsl(var(--card));
        box-shadow: 0 1px 2px rgba(0, 0, 0, 0.2);
        transition: transform 0.2s ease;
    }

    .switch-ui input:checked + .switch-track {
        background: hsl(var(--primary));
    }

    .switch-ui input:checked + .switch-track + .switch-thumb {
        transform: translateX(18px);
    }

    .save-btn {
        min-height: 3.1rem;
        border-radius: 0.9rem;
        font-size: 1.7rem;
        font-family: var(--font-display);
    }

    @media (max-width: 840px) {
        .products-head {
            flex-wrap: wrap;
        }

        .add-item-btn {
            width: 100%;
        }

        .products-grid {
            grid-template-columns: 1fr;
        }

        .product-row {
            min-height: 98px;
        }
    }
</style>

<section>
    <div class="products-head">
        <div>
            <h1>Menú y Productos</h1>
            <p>Administra los productos disponibles en el POS.</p>
        </div>
        <button type="button" class="btn btn-primary add-item-btn" data-open-product-modal>
            <span>+</span> Agregar Producto
        </button>
    </div>

    @if($products->isEmpty())
        <div class="surface-card" style="max-width: 540px;">
            <p class="muted">Sin productos registrados.</p>
        </div>
    @else
        <div class="products-grid">
            @foreach($products as $product)
                <article class="product-row">
                    <div class="product-main">
                        <div class="product-icon" aria-hidden="true">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 21.73a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73z"></path><path d="M12 22V12"></path><path d="m3.3 7 7.703 4.734a2 2 0 0 0 1.994 0L20.7 7"></path><path d="m7.5 4.27 9 5.15"></path></svg>
                        </div>
                        <div class="product-info">
                            <div class="product-name">{{ $product->name }}</div>
                            <div class="product-price">${{ number_format((float) $product->price, 2) }}</div>
                        </div>
                    </div>

                    <div class="product-meta">
                        <div class="product-status {{ $product->is_active ? '' : 'off' }}">{{ $product->is_active ? 'activo' : 'inactivo' }}</div>
                        <form method="POST" action="{{ route('web.products.toggle', $product->id) }}">
                            @csrf
                            <button type="submit" class="btn {{ $product->is_active ? 'btn-muted' : 'btn-primary' }} product-toggle">
                                {{ $product->is_active ? 'Desactivar' : 'Activar' }}
                            </button>
                        </form>
                    </div>
                </article>
            @endforeach
        </div>
    @endif

    <div class="pagination">{{ $products->links('pagination::default') }}</div>
</section>

<div class="modal-backdrop {{ $showModal ? '' : 'hidden' }}" data-product-modal>
    <div class="modal-card" role="dialog" aria-modal="true" aria-labelledby="product-modal-title" onclick="event.stopPropagation()">
        <div class="modal-head">
            <h2 id="product-modal-title">Nuevo Producto</h2>
            <button type="button" class="modal-close" aria-label="Cerrar" data-close-product-modal>&times;</button>
        </div>

        <form method="POST" action="{{ route('web.products.store') }}" class="modal-form">
            @csrf
            <div>
                <label for="name">Nombre del Producto</label>
                <input id="name" type="text" name="name" value="{{ old('name') }}" placeholder="Ej.: Hamburguesa clásica" required>
            </div>

            <div>
                <label for="price">Precio</label>
                <input id="price" type="number" name="price" value="{{ old('price') }}" step="0.01" min="0" placeholder="$ 15.00" required>
            </div>

            <div class="modal-switch">
                <span>Activo en Menú</span>
                <label class="switch-ui" for="is_active">
                    <input id="is_active" type="checkbox" name="is_active" value="1" @checked(old('is_active', true))>
                    <span class="switch-track"></span>
                    <span class="switch-thumb"></span>
                </label>
            </div>

            <button type="submit" class="btn btn-primary save-btn">Guardar Producto</button>
        </form>
    </div>
</div>

<script>
    (function () {
        const modal = document.querySelector('[data-product-modal]');
        const openBtn = document.querySelector('[data-open-product-modal]');
        const closeBtn = document.querySelector('[data-close-product-modal]');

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
