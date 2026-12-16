---
slug: sabora-lite-seguridad
proposed_at: 2026-12-16
---

# Proposal — Plan técnico

> Registro retroactivo: la implementación ya existe en `feature/sabora-lite` (sin commit). Este plan documenta lo construido y sirve de referencia para `/verify` y `/code_review`.

## Resumen

Se cierran los riesgos P0 del plan Sabora Lite: autenticación verificable (Sanctum en API, sesión en web), tenancy que falla cerrado, y integridad de pedidos/pagos garantizada por transacciones con bloqueo **y** restricciones únicas en base de datos. Se añaden auditoría ampliada, seeder demo restringido, comando de propietario y una suite de regresión (4 → 23 pruebas).

## Cambios propuestos

**Autenticación y acceso**
- `composer.json` / `config/sanctum.php` / migración `personal_access_tokens` — dependencia Sanctum.
- `app/Http/Middleware/ResolveApiUser.php` — eliminado (era la suplantación vía `X-User-Id`).
- `app/Models/User.php` — `HasApiTokens`; se quita `BelongsToTenant` (el scope impedía resolver al usuario autenticado y no aplica a usuarios globales).
- `app/Http/Controllers/AuthController.php` — emite token; nuevo `logout`.
- `routes/api.php`, `routes/web.php` — `auth:sanctum`, `throttle:5,1` en logins.
- `bootstrap/app.php` — quita alias; `SetTenantContext` antes de `SubstituteBindings` (el tenant debe estar fijado antes del route model binding).

**Tenancy**
- `app/Support/Tenancy/TenantContext.php` — modo estricto.
- `app/Support/Tenancy/BelongsToTenant.php` — sin tenant en modo estricto ⇒ `1 = 0`.
- `app/Http/Middleware/SetTenantContext.php` — solo SuperAdmin elige tenant; tenant inactivo ⇒ 403.
- `app/Http/Controllers/Controller.php` — `ensureTenantAccess` compara contra el tenant activo.
- `app/Support/Tenancy/TenantRules.php` (nuevo) — `exists` limitado al tenant; usado en 9 FormRequests/controladores.
- `app/Support/Tenancy/BranchContext.php` (nuevo) — sucursal operativa única; reemplaza `Branch::query()->value('id')` en 5 controladores web.

**Integridad**
- `database/migrations/2026_12_16_140000_harden_orders_payments_and_audit.php` — `orders.active_table_key` UNIQUE, `payments.active_order_key` UNIQUE, columnas de contexto en `audit_logs`, backfill con aviso de duplicados.
- `app/Domain/Order/OrderService.php` — apertura bajo bloqueo de mesa, validación de cliente/sucursal, captura de violación UNIQUE; ítems bajo bloqueo del pedido; `close()` libera la llave.
- `app/Domain/Payment/PaymentService.php` — bloqueo del pedido, total recalculado, monto = total, llave única de pago, método validado por enum.
- `app/Models/{Order,Payment,AuditLog}.php` — `fillable`/casts.
- `app/Support/Audit/AuditLogger.php` — tenant desde contexto, sucursal, IP, user agent, antes/después.
- `app/Http/Requests/ChargeOrderRequest.php`, `StoreTableRequest.php`, `Web/TableController.php`, `Web/OrderController.php` — `Rule::enum` en lugar de listas duplicadas (DRY).

**Operación / repo**
- `database/seeders/{DatabaseSeeder,RolesAndPermissionsSeeder,DemoSeeder}.php` — demo solo en local/testing; bloqueado en producción.
- `app/Console/Commands/CreateOwnerCommand.php` (nuevo) — alta de propietario sin demo.
- `config/app.php`, `config/sabora.php`, `.env.example` — `America/Bogota`, `APP_DEBUG=false`, banderas de demo y corte de día.
- `.gitignore` — ignora `database/*.sqlite`; `database/database.sqlite` retirado del índice.
- Eliminadas vistas huérfanas (Breeze, billing, projects, tasks, timer…) y `reference/`.
- `phpunit.xml`, `tests/Unit/` — `APP_KEY` de pruebas y suite Unit presente.
- `README.md`, `ARCHITECTURE.md`, `CHANGELOG.md`, `.ia/context/project-context.md` — documentación.

## Contratos afectados

- `/api/*`: antes `X-User-Id`; después `Authorization: Bearer <token>` (**breaking**).
- `POST /api/login`: añade `token`/`token_type`; elimina `note`. Throttle 5/min (429).
- `POST /api/logout`: nuevo.
- `POST /api/orders`: `branch_id` pasa a opcional (se deriva de la mesa; si se envía debe pertenecer al tenant y a la mesa); `table_id`, `customer_id` validados por tenant (422 si ajenos).
- `POST /api/orders/{id}/charge`: `amount`, si se envía, debe igualar el total (422 si no); `method` validado por `PaymentMethod`.
- `X-Tenant-Id`: solo SuperAdmin.
- Web: sin cambios de rutas; login con throttle.
- Eventos/Jobs: sin cambios de firma (los jobs ya fijaban `TenantContext` explícitamente).

## Alternativas descartadas

- **Solo sesión web y retirar la API**: descartada; el usuario eligió Sanctum para conservar la API existente.
- **Fallo cerrado global en el scope (también en consola/jobs)**: descartada porque jobs, seeders y comandos operan sin contexto HTTP; el modo estricto se activa por petición.
- **Restricción única parcial/columna generada**: descartada por diferencias SQLite/MySQL; se usa columna mantenida por el servicio + UNIQUE, portable.
- **Idempotency-Key en cobros**: descartada para este hito; bloqueo + UNIQUE ya impiden el segundo efecto y el 422 es suficiente para el MVP.
- **Mantener `BelongsToTenant` en `User`**: descartada; rompe la resolución del usuario autenticado y el login.
- **Dejar el código muerto y `reference/`**: descartada por superficie de ataque y ruido; el usuario autorizó borrar.

## Plan de tests

- **Feature** `tests/Feature/SecurityRegressionTest.php`: AC1 (X-User-Id ⇒ 401), AC2, AC3 (429), AC4, AC5, AC6, AC11 (auditoría), AC12 (seeder en producción), AC13.
- **Feature** `tests/Feature/OrderIntegrityTest.php`: AC7 (código y UNIQUE), AC8 (código y UNIQUE), AC9, AC10, método de pago inválido.
- **Feature** `tests/Feature/CreateOwnerCommandTest.php`: AC12 (creación y contraseña corta).
- **Existentes migrados** a Sanctum/sesión: `OrderPaymentFlowTest`, `PermissionPolicyTest`, `TenantIsolationTest`, `WebOrdersLatestActiveOrderTest` (este último reescrito: ya no crea dos pedidos activos).
- **AC14**: `git ls-files database/` no contiene `.sqlite` (verificación en `/verify`).
- **AC15**: `vendor/bin/phpunit` en checkout limpio.
- **Manual / staging**: concurrencia real en MySQL (dos cobros simultáneos); resolución de duplicados históricos si existieran.

## Impacto operativo

- **Migraciones**: aditivas y reversibles (`down()` elimina columnas e índices). Rollback: `php artisan migrate:rollback --step=2` (hardening + tokens). Código: revertir la rama.
- **Feature flags**: ninguno; `SABORA_ALLOW_DEMO_SEED` controla solo el seeder.
- **Datos existentes**: backfill de llaves; pedidos/pagos duplicados históricos quedan sin llave y se loguean. Timestamps previos asumidos sin conversión (supuesto confirmado: sin datos reales).
- **Tenants**: global. Clientes de API deben pasar a token Bearer.
- **Git**: `database.sqlite` queda fuera del índice; la reescritura de historial requiere force-push y es una acción posterior, con confirmación explícita del remoto y momento.
- **Documentación**: `README.md`, `ARCHITECTURE.md`, `CHANGELOG.md` y `.ia/context/` ya actualizados. FAQs públicas: no existen en este repo; no aplica.

## Estimación

- **Complejidad**: media.
- **Tiempo estimado LLM**: ya ejecutado (~4 h agénticas); revisión y verificación pendientes ~1 h.
- **Riesgo de regresión**: medio — flujos de pedidos, cobro y login; el modo estricto de tenancy afecta cualquier consulta HTTP sin tenant; SQLite no prueba carreras reales.

## Cambios respecto al plan original

- Plan §5 P0.7 incluía `Idempotency-Key`: se difiere (ver alternativas).
- Plan §3 D3 (separar estado de cocina vs. cuenta) y P0.5 como `BelongsToBranch` global: diferidos a Hito 2 / innecesarios con una sola sucursal (`BranchContext` cubre el MVP).
- Se añadió, sin estar en el plan: retiro de `ResolveApiUser`, `TenantRules` y prioridad de middleware para el route binding.
