@extends('sabora.layout')

@section('content')
@php
    $showModal = isset($errors) && $errors->hasAny(['name', 'email', 'password', 'role', 'tenant']);
@endphp

<style>
    .team-head {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 1rem;
        margin-bottom: 1.05rem;
    }

    .team-head h1 {
        font-size: clamp(2rem, 2.45vw, 2.95rem);
        line-height: 1.05;
    }

    .team-head p {
        margin-top: 0.35rem;
        color: hsl(var(--muted-foreground));
        font-size: 1rem;
    }

    .add-member-btn {
        min-height: 3rem;
        min-width: 165px;
        border-radius: 0.9rem;
        font-size: 1.2rem;
        line-height: 1;
        gap: 0.5rem;
        padding-inline: 1rem;
        font-family: var(--font-display);
    }

    .add-member-btn span {
        font-size: 1.25rem;
        line-height: 1;
    }

    .member-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
        gap: 0.9rem;
    }

    .member-card {
        border: 1px solid hsl(var(--border));
        border-radius: 1rem;
        background: hsl(var(--card));
        min-height: 116px;
        padding: 0.95rem 1rem;
        display: flex;
        align-items: center;
        gap: 0.88rem;
    }

    .member-icon {
        width: 3.05rem;
        height: 3.05rem;
        border-radius: 999px;
        background: hsl(var(--secondary));
        color: hsl(var(--foreground));
        display: grid;
        place-items: center;
        flex-shrink: 0;
    }

    .member-icon.admin {
        background: hsl(var(--primary) / 0.14);
        color: hsl(var(--primary));
    }

    .member-icon svg {
        width: 1.38rem;
        height: 1.38rem;
    }

    .member-main {
        min-width: 0;
    }

    .member-name {
        font-size: 1.12rem;
        font-weight: 700;
        line-height: 1.2;
    }

    .member-email {
        margin-top: 0.18rem;
        color: hsl(var(--muted-foreground));
        font-size: 0.95rem;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .member-role {
        margin-top: 0.43rem;
        display: inline-flex;
        align-items: center;
        border-radius: 999px;
        background: hsl(var(--secondary));
        color: hsl(var(--foreground));
        padding: 0.16rem 0.54rem;
        font-size: 0.84rem;
        font-weight: 600;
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

    .member-modal-card {
        width: min(560px, 100%);
        border-radius: 0.95rem;
        border: 1px solid hsl(var(--border));
        background: hsl(var(--card));
        box-shadow: 0 28px 38px rgba(0, 0, 0, 0.35);
        padding: 1.15rem;
    }

    .member-modal-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.6rem;
        margin-bottom: 0.9rem;
    }

    .member-modal-head h2 {
        font-size: 2rem;
        line-height: 1;
    }

    .member-modal-close {
        border: 0;
        background: transparent;
        color: hsl(var(--muted-foreground));
        font-size: 1.8rem;
        line-height: 1;
        cursor: pointer;
        padding: 0;
    }

    .member-modal-close:hover {
        color: hsl(var(--foreground));
    }

    .member-modal-form {
        display: grid;
        gap: 0.72rem;
    }

    .member-modal-form label {
        margin-bottom: 0.24rem;
        font-size: 0.9rem;
        text-transform: none;
        letter-spacing: 0;
        font-weight: 600;
        color: hsl(var(--foreground));
    }

    .member-modal-form input,
    .member-modal-form select {
        min-height: 3rem;
        border-radius: 0.9rem;
        font-size: 1.1rem;
    }

    .member-save-btn {
        min-height: 3.1rem;
        border-radius: 0.9rem;
        font-size: 1.65rem;
        font-family: var(--font-display);
    }

    @media (max-width: 900px) {
        .team-head {
            flex-wrap: wrap;
        }

        .add-member-btn {
            width: 100%;
        }

        .member-grid {
            grid-template-columns: 1fr;
        }
    }
</style>

<section>
    <div class="team-head">
        <div>
            <h1>Miembros del Equipo</h1>
            <p>Administra los accesos en Sabora.</p>
        </div>
        <button type="button" class="btn btn-primary add-member-btn" data-open-member-modal>
            <span>+</span> Agregar Miembro
        </button>
    </div>

    @if($activeTenantId === null)
        <div class="surface-card" style="max-width: 620px;">
            <p class="muted">Selecciona una empresa activa para administrar usuarios.</p>
        </div>
    @elseif($users->isEmpty())
        <div class="surface-card" style="max-width: 540px;">
            <p class="muted">No hay usuarios registrados para esta empresa.</p>
        </div>
    @else
        <div class="member-grid">
            @foreach($users as $member)
                @php
                    $primaryRole = $member->roles->firstWhere('slug', \App\Enums\RoleSlug::TenantAdmin->value)
                        ?? $member->roles->firstWhere('slug', \App\Enums\RoleSlug::TeamMember->value)
                        ?? $member->roles->first();

                    $isAdmin = in_array($primaryRole?->slug, [\App\Enums\RoleSlug::TenantAdmin->value, \App\Enums\RoleSlug::SuperAdmin->value], true);

                    $roleLabel = match ($primaryRole?->slug) {
                        \App\Enums\RoleSlug::TenantAdmin->value, \App\Enums\RoleSlug::SuperAdmin->value => 'Administrador',
                        \App\Enums\RoleSlug::TeamMember->value => 'Miembro',
                        default => 'Usuario',
                    };
                @endphp

                <article class="member-card">
                    <div class="member-icon {{ $isAdmin ? 'admin' : '' }}" aria-hidden="true">
                        @if($isAdmin)
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3 5 6v6c0 4.55 2.91 8.8 7 10 4.09-1.2 7-5.45 7-10V6l-7-3z"></path><path d="m9 12 2 2 4-4"></path></svg>
                        @else
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 21a8 8 0 0 0-12 0"></path><circle cx="12" cy="7" r="4"></circle></svg>
                        @endif
                    </div>

                    <div class="member-main">
                        <div class="member-name">{{ $member->name }}</div>
                        <div class="member-email">{{ $member->email }}</div>
                        <div class="member-role">{{ $roleLabel }}</div>
                    </div>
                </article>
            @endforeach
        </div>
    @endif
</section>

<div class="modal-backdrop {{ $showModal ? '' : 'hidden' }}" data-member-modal>
    <div class="member-modal-card" role="dialog" aria-modal="true" aria-labelledby="member-modal-title" onclick="event.stopPropagation()">
        <div class="member-modal-head">
            <h2 id="member-modal-title">Nuevo Miembro</h2>
            <button type="button" class="member-modal-close" aria-label="Cerrar" data-close-member-modal>&times;</button>
        </div>

        <form method="POST" action="{{ route('web.users.store') }}" class="member-modal-form">
            @csrf
            <div>
                <label for="name">Nombre</label>
                <input id="name" type="text" name="name" value="{{ old('name') }}" required>
            </div>

            <div>
                <label for="email">Correo</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" required>
            </div>

            <div>
                <label for="password">Contraseña</label>
                <input id="password" type="password" name="password" required>
            </div>

            <div>
                <label for="role">Rol</label>
                <select id="role" name="role" required>
                    @foreach($roleOptions as $value => $label)
                        <option value="{{ $value }}" @selected(old('role', \App\Enums\RoleSlug::TeamMember->value) === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <button type="submit" class="btn btn-primary member-save-btn">Crear Usuario</button>
        </form>
    </div>
</div>

<script>
    (function () {
        const modal = document.querySelector('[data-member-modal]');
        const openBtn = document.querySelector('[data-open-member-modal]');
        const closeBtn = document.querySelector('[data-close-member-modal]');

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
