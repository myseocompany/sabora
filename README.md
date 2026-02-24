# Sabora MVP

MVP SaaS-ready multi-tenant para restaurantes pequenos, implementado en Laravel 12 con enfoque DRY y `tenant_id` por defecto.

## Incluye en esta version

- Tenancy + IAM: `SuperAdmin`, `TenantAdmin`, `TeamMember` con permisos explicitos.
- CRM: clientes con campos MVP (`first_touch`, `last_touch`, gustos, alergias, cumpleanos, zona y CLTV).
- Operacion: reservas, lista de espera, mesas con estados (`libre`, `reservada`, `ocupada`, `limpieza`).
- POS: productos por sucursal, pedidos por mesa, items con snapshot de precio, cierre y pagos (`efectivo`, `nequi`).
- Engagement: campañas y jobs MVP (cumpleanos, reactivacion, post-visita NPS).
- Analytics: endpoint KPI con retencion, gasto promedio, tiempo promedio de mesa y first response time.

## Setup local

```bash
cp .env.example .env
composer dump-autoload
php artisan key:generate
php artisan migrate:fresh --seed
php artisan serve
```

Abrir UI en: `http://127.0.0.1:8000/login`

## Credenciales demo

- `superadmin@sabora.test` / `password`
- `admin@sabora.test` / `password`
- `team@sabora.test` / `password`

## Autenticacion MVP

1. `POST /api/login` con email/password.
2. Tomar `user_id` de la respuesta.
3. Enviar `X-User-Id: {user_id}` en llamadas API.
4. Si usas `superadmin`, puedes scopear tenant con `X-Tenant-Id`.

## UI incluida

- Login web por sesion (`/login`).
- Dashboard operativo (`/app`).
- Modulos web para POS, mesas, productos y clientes (`/app/*`).
- Navegacion condicionada por permisos del usuario.

## Pruebas

```bash
vendor/bin/phpunit
```

## Documentacion principal

- `ARCHITECTURE.md`: arquitectura funcional y tecnica.
- `AGENTS.md`: reglas operativas para agentes IA.
- `CHANGELOG.md`: historial de cambios.
- `.ia/context/project-context.md`: contexto activo del proyecto.
