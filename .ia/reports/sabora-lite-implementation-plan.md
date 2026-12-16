# Sabora Lite — Auditoría y plan de implementación

- Fecha: 2026-12-16
- Rama auditada: `myseocompany/ropefish` (base `9b8f008`)
- Estado: **PLAN PENDIENTE DE APROBACIÓN. No se ha modificado código.**
- Fuentes leídas: `AGENTS.md`, `ARCHITECTURE.md`, `README.md`, `CHANGELOG.md`, `.ia/context/`, migraciones, modelos, servicios, controladores, middleware, rutas, seeders, tests y vistas `sabora/*`.

---

## 1. Estado actual del proyecto

### 1.1 Stack real (difiere de la documentación)

| Documentado | Real |
|---|---|
| Filament + Livewire | **No instalados.** UI en Blade + CSS inline propio (`sabora/layout.blade.php`, 973 líneas) |
| Autenticación con permisos | Web: sesión Laravel. API: header `X-User-Id` sin verificación |
| Laravel 12 / PHP 8.2+ | Correcto (PHP 8.4 local) |
| Tailwind | Instalado, pero las vistas `sabora/*` usan CSS propio |
| MySQL/MariaDB | `.env.example` usa SQLite |

`ARCHITECTURE.md` describe Filament como capa de presentación; hay que corregirlo en la fase de documentación.

### 1.2 Resultado de las pruebas existentes

| Comando | Resultado |
|---|---|
| `vendor/bin/phpunit` | **Falla**: `tests/Unit` no existe y `phpunit.xml` lo declara. El comando del README no corre |
| `vendor/bin/phpunit --testsuite Feature` (sin `.env`) | 3 OK, **1 error**: `WebOrdersLatestActiveOrderTest` lanza excepción de cifrado por falta de `APP_KEY` |
| Igual, con `APP_KEY` en el entorno | **4 tests, 15 aserciones, OK** |

Hay 4 tests: flujo pedido→pago→KPI, permiso de cobro, aislamiento de tenant (solo 1 recurso: `customers`) y pedido activo más reciente.

Observación: `WebOrdersLatestActiveOrderTest` **crea dos pedidos activos en la misma mesa** y lo da por válido. Hoy el sistema tolera ese estado; el P0 lo prohíbe, así que ese test hay que reescribirlo.

### 1.3 Inventario funcional (qué existe de verdad)

| Capacidad | Estado | Evidencia / comentario |
|---|---|---|
| Multi-tenant (`tenant_id`, scope global) | Parcial | Trait `BelongsToTenant`; el scope **se desactiva en silencio si no hay tenant en contexto** |
| Roles/permisos | Parcial | 3 roles fijos (`super_admin`, `tenant_admin`, `team_member`), 9 permisos. Sin mesero/cocina/cajero |
| Auth web | Funcional | `Auth::attempt` + `regenerate()`; sin throttle |
| Auth API | **Insegura** | `X-User-Id` |
| Mesas | Funcional | CRUD + estados. Cambio de estado manual sin reglas |
| Productos | Funcional básico | CRUD, toggle activo, categorías (migración 3). Sin importación, sin SKU, sin edición de precio en UI web |
| Pedidos | Funcional básico | 1 pedido por mesa, items con snapshot de precio. **Sin notas por ítem, sin cancelación de ítem, sin envío a cocina, sin "para llevar"** (`orders.table_id` es NOT NULL) |
| Pagos | Funcional mínimo | 1 pago por pedido, solo `efectivo`/`nequi`. Sin cambio, sin anulación, sin pagos parciales/mixtos |
| Cocina / KDS | **No existe** | `OrderStatus` mezcla estado de cocina y de cuenta en un solo campo |
| Gastos | **No existe** | |
| Sesiones de caja | **No existe** | |
| Dashboard | Parcial | Totales históricos, sin rango real, sin gastos, sin ventas por producto/categoría/medio, sin exportación |
| CRM, reservas, waitlist, campañas, NPS, WhatsApp | Existe | Reservas/campañas/consentimientos solo vía API (sin UI web). Se conservan |
| Importación CSV/Excel | **No existe** | |
| Móvil | Parcial | Hay `viewport` y 3 breakpoints, pero cada acción es un POST + recarga completa de página |
| Auditoría | Parcial | `AuditLogger` registra pocas acciones, sin IP, sin antes/después |
| Zona horaria | **Incorrecta** | `config/app.php`: `UTC`. Filtros diarios con `whereDate(created_at)` en UTC |

### 1.4 Componentes reutilizables

- `OrderService`, `PaymentService`, `TableService`, `ProductCatalogService`: son el punto de extensión correcto; el plan los endurece, no los reemplaza.
- `AuditLogger`: se extiende (IP, before/after, branch).
- `BelongsToTenant` + `TenantContext`: se conserva y se endurece.
- Enums `PaymentMethod`, `OrderStatus`, `TableStatus`: se extienden.
- `EnsureUserHasPermission` (`permission:` middleware): se reutiliza tal cual para los nuevos permisos.
- `sabora/layout.blade.php`: identidad visual y sidebar; se le agrega un modo Lite.
- `KpiQuery`: patrón de query object a replicar para finanzas (`SalesReportQuery`).
- Mecanismo de toasts `flash` del layout para feedback inmediato.

---

## 2. Problemas críticos

Ordenados por severidad. Todos verificados leyendo el código.

### C1 — Suplantación de identidad en la API (`ResolveApiUser`)
`POST /api/login` devuelve `user_id` y cualquier petición con `X-User-Id: 1` queda autenticada como ese usuario, sin token ni contraseña. El id 1 es el SuperAdmin en el seeder. Con `X-Tenant-Id` además se escoge cualquier tenant. **Cualquiera que alcance la API controla todo el sistema.**

### C2 — Base de datos con datos reales en Git
`database/database.sqlite` (400 KB) está **versionada**: contiene 3 usuarios con hash de la contraseña `password`, 9 pedidos y 7 pagos. Hay que sacarla del índice, ignorarla, y tratar como comprometidas esas credenciales (el historial de Git conserva el archivo; si el repo es público o se comparte, rotar y valorar reescritura de historial, decisión del propietario).

### C3 — Credenciales demo en cualquier entorno
`DatabaseSeeder` crea `superadmin@sabora.test` / `password` sin comprobar `APP_ENV`. Un `db:seed` en producción deja un SuperAdmin con contraseña conocida.

### C4 — El aislamiento por tenant falla abierto
`BelongsToTenant` retorna sin filtrar cuando `TenantContext` está vacío. Consecuencias:
- Un SuperAdmin sin tenant elegido consulta datos de todos los tenants.
- Jobs y comandos sin contexto leen/escriben globalmente.
- `ensureTenantAccess()` deja pasar a un SuperAdmin si no envía `X-Tenant-Id`.
- Validaciones como `exists:tables,id`, `exists:customers,id`, `exists:branches,id` **no filtran por tenant**: `POST /api/orders` acepta un `customer_id` o `branch_id` de otro tenant (solo la mesa se verifica).
- No hay aislamiento por **sucursal**: web usa `auth()->user()->branch_id ?? Branch::query()->value('id')` (primera sucursal que aparezca) y las consultas solo filtran por tenant.

### C5 — Pedidos activos duplicados por mesa
`createOrder` hace `exists()` y luego `create()` sin bloqueo ni restricción única. Dos toques simultáneos crean dos pedidos. Además la UI usa `unique('table_id')` para esconder el problema.

### C6 — Cobro duplicado e inconsistente
- `payments()->exists()` ocurre **fuera** de la transacción y sin `lockForUpdate`; no hay `UNIQUE` sobre `payments.order_id`. Dos peticiones simultáneas cobran dos veces.
- El monto cobrado puede ser distinto al total (`amount` opcional libre, solo `min:0.01`), y aun así el pedido se cierra. No hay invariante `suma(pagos) = total`.
- `charge()` usa `$order->total` ya cargado antes de la transacción: si entra un ítem concurrente, se cobra un total obsoleto.
- `addItem` recalcula el total sin bloquear el pedido; dos adiciones simultáneas pueden dejar `orders.total` desfasado.

### C7 — Zona horaria y jornadas
`APP_TIMEZONE` es UTC. En Bogotá (UTC-5) las ventas después de las 7:00 p. m. caen en el día siguiente en dashboard, `whereDate` y cualquier cierre. Un cierre diario construido sobre esto sería incorrecto desde el primer día.

### C8 — Aritmética monetaria con `float`
`round((float) $price * $qty, 2)` y `(float) sum()`. COP no usa decimales; el riesgo es bajo hoy pero crece con cambio, descuentos y cuadre de caja. Se propone convertir a enteros COP (ver D2).

### Hallazgos de severidad media

| # | Hallazgo |
|---|---|
| M1 | Sin `throttle` en login web ni API |
| M2 | Valores de enum duplicados como strings (`'in:efectivo,nequi'`, `'in:libre,reservada,ocupada,limpieza'`) en controladores y `ChargeOrderRequest`; viola DRY |
| M3 | Auditoría: `tenant_id` se toma de `Auth::user()` (nulo para SuperAdmin), no registra IP, antes/después, ni sucursal. No audita cambios de precio, estado de mesa ni creación de usuarios |
| M4 | `Schema::hasTable()` / `hasColumn()` en un controlador en tiempo de petición (resto de la migración 3) |
| M5 | `Role.slug` único global y permisos globales: no hay roles por tenant. Aceptable para 1 tenant; documentado como límite |
| M6 | `users.email` único global (correcto) pero `UserController` solo permite 2 roles |
| M7 | `APP_DEBUG=true` por defecto en `.env.example` |
| M8 | Código muerto de otro proyecto: vistas `billing`, `projects`, `tasks`, `timer`, `project_logins`, `reports`, `roles`, `users`, `config`, `modules`, `dashboard`, `welcome`, Breeze `auth/*` y `profile/*` (~4 500 líneas), sin rutas |
| M9 | `reference/` (4.3 MB de capturas HTML de Replit con JS de terceros) versionado dentro de la app |
| M10 | `customers.phone` es NOT NULL: bloquea "tomar pedido sin cliente" **solo si se quisiera crear cliente**; el pedido ya admite `customer_id` nulo (correcto) |
| M11 | `tests/Unit` ausente rompe `phpunit`; falta `APP_KEY` en `phpunit.xml` |

---

## 3. Decisiones de diseño propuestas

Estas decisiones condicionan el resto; confirmarlas al aprobar el plan.

### D1 — Autenticación
- **Web Lite (todas las pantallas nuevas): sesión Laravel + CSRF**, mismo origen. Las acciones rápidas del móvil usan `fetch` JSON sobre rutas `web` (con cookie de sesión), no sobre `/api`.
- **API existente `/api/*`: se elimina `X-User-Id`** y se protege con **Laravel Sanctum** (tokens personales). `POST /api/login` emite token; `X-Tenant-Id` solo se honra para SuperAdmin.
- Sanctum no está instalado: se agrega `laravel/sanctum` (dependencia oficial, sin infraestructura extra).
- Los 3 tests que usan `X-User-Id` se migran a `Sanctum::actingAs`.

### D2 — Dinero
Mantener `DECIMAL(12,2)` en columnas existentes (migración no destructiva) pero **operar siempre con enteros COP** mediante un value object `Support\Money` (formato `$ 12.500`). Evita reescribir columnas y elimina `float`.

### D3 — Estado de cocina vs. estado financiero (separación obligatoria)
- `orders.status` pasa a significar **solo el ciclo de cuenta**: `abierto → por_cobrar → pagado | anulado`. Los valores antiguos (`nuevo`, `en_preparacion`, `servido`, `cerrado`) se mapean por migración de datos y se mantienen en el enum como `@deprecated` para lectura.
- El estado de cocina vive en **`kitchen_tickets`** (la comanda) y sus ítems en **`order_items.kitchen_status`**.

### D4 — Comandas (cómo se evita reenviar lo ya enviado)
Nueva entidad `kitchen_tickets` (una por "Enviar a cocina"). Al enviar, el sistema toma los `order_items` con `kitchen_ticket_id IS NULL`, crea un ticket y los vincula, todo dentro de una transacción con `lockForUpdate` sobre el pedido. Un segundo envío sin ítems nuevos devuelve error claro. Esto da "cocina recibe únicamente lo adicional" y evita doble envío por pulsación repetida.

### D5 — Para llevar
`orders.table_id` pasa a nullable (cambio no destructivo) y se agrega `orders.type` (`mesa` | `llevar`). Restricción de pedido activo único por mesa solo aplica a `mesa`.

### D6 — Unicidad a nivel de base de datos
Columna generada/indexada `active_table_key` (= `table_id` mientras el pedido esté abierto, `NULL` al cerrar) con índice `UNIQUE`; funciona en MySQL y SQLite (ambos permiten múltiples `NULL`). Igual para pagos: `payments.order_id` único para pagos *vigentes* (columna `active_order_key`, `NULL` al anular). Así la integridad no depende solo del código.

### D7 — Pagos
Se mantiene 1 pago completo por pedido en el MVP (pago mixto/dividido queda fuera). El monto **debe** ser igual al total del pedido recalculado dentro del bloqueo. `PaymentMethod` se amplía y se centraliza (etiquetas, "es efectivo", "es digital"). Bold se registra como `canal` (`channel`) del pago, no como método.

### D8 — Jornada y zona horaria
`APP_TIMEZONE=America/Bogota`, columnas siguen en `timestamp`. Los reportes **no usan fecha calendario**: usan la **sesión de caja** (`cash_sessions.opened_at … closed_at`) como "jornada operativa". Una jornada que cruza medianoche queda en una sola sesión. Para dashboards por día se usa "día operativo" (corte configurable por tenant, por defecto 04:00).

### D9 — Modo Sabora Lite y roles
- Nuevo campo `tenants.settings` (JSON): `{ "mode": "lite", "modules": { "crm": false, ... } }`. Las rutas y el menú CRM se ocultan por configuración; no se elimina nada.
- Roles nuevos (seeder idempotente, no destructivo): `mesero`, `cocina`, `cajero`; `tenant_admin` = Propietario.
- Permisos nuevos: `take_orders`, `send_to_kitchen`, `view_kitchen`, `update_kitchen_status`, `void_order_item`, `charge_orders` (se conserva `can_charge_order` como alias), `void_payment`, `manage_cash_session`, `manage_expenses`, `view_reports`, `export_reports`, `import_products`.

| Rol | Ve |
|---|---|
| Mesero | Mesas y pedidos |
| Cocina | KDS |
| Cajero | Mesas (solo cobrar), Caja, Gastos |
| Propietario | Todo + Resultados + administración |

### D10 — Interactividad móvil
Se usa Alpine.js (ya está en `package.json`) + `fetch` para agregar/quitar ítems sin recargar. Sin Livewire, sin WebSockets. KDS con **polling** cada 5 s sobre un endpoint JSON liviano con `If-None-Match`/`since` para evitar trabajo innecesario.

### D11 — Importación Excel
CSV con la librería nativa (`SplFileObject`/`fgetcsv`). Para `.xlsx` se propone `openspout/openspout` (ligero, streaming, sin dependencia de GD). Alternativa: solo CSV en la primera entrega y xlsx después. **Decisión pendiente (ver §8).**

---

## 4. Modelo de datos: tablas a crear o modificar

Todas las migraciones son **aditivas** (nuevas tablas y columnas nullable/con default). No se elimina ni renombra nada existente.

### 4.1 Tablas existentes que se modifican

| Tabla | Cambio |
|---|---|
| `tenants` | `+settings` JSON, `+timezone` (default `America/Bogota`), `+business_day_cutoff` (time) |
| `users` | `+is_active` bool |
| `products` | `+sku` (nullable, único por `tenant_id`+`branch_id`), `+import_hash` opcional. Índice `(tenant_id, branch_id, name)` |
| `categories` | índice único `(tenant_id, name)` si no existe |
| `orders` | `table_id` nullable, `+type`, `+code` (consecutivo por sucursal), `+waiter_id`, `+active_table_key` (único), `+sent_total`, `+paid_at`, `+version` (optimistic lock), `+cancelled_at`, `+cancel_reason`. Backfill de estados (D3) |
| `order_items` | `+note`, `+kitchen_ticket_id`, `+kitchen_status`, `+cancelled_at`, `+cancelled_by`, `+cancel_reason`, `+created_by`. **Los ítems nunca se borran**: se marcan cancelados y `orders.total` solo suma los vigentes |
| `payments` | `+channel` (`bold`, `datafono`, …), `+received_amount`, `+change_amount`, `+received_by`, `+status` (`confirmado`/`anulado`), `+voided_at/by/reason`, `+active_order_key` (único), `+cash_session_id`, `+reference` |
| `audit_logs` | `+branch_id`, `+ip`, `+user_agent`, `+before` JSON, `+after` JSON; índice `(tenant_id, action, created_at)` |
| `customers` | sin cambios (se permite pedido sin cliente) |

### 4.2 Tablas nuevas

| Tabla | Propósito | Campos clave |
|---|---|---|
| `kitchen_tickets` | Comanda enviada a cocina | `tenant_id, branch_id, order_id, number, status (pendiente/en_preparacion/listo/entregado/cancelado), sent_by, sent_at, started_at, ready_at, delivered_at` |
| `expense_categories` | Categorías de gasto por tenant | `tenant_id, name, kind` |
| `expenses` | Egresos | `tenant_id, branch_id, cash_session_id, occurred_at, concept, amount, expense_category_id, kind, payment_method, notes, receipt_path, created_by, voided_at` |
| `cash_sessions` | Apertura/cierre de caja | `tenant_id, branch_id, opened_by, opened_at, opening_cash, closed_by, closed_at, expected_cash, counted_cash, difference, notes, status`. Único: una sesión `abierta` por sucursal |
| `cash_movements` | Entradas extra / retiros | `cash_session_id, type (entrada/retiro_personal/pago_obligacion/traslado), amount, reason, created_by` |
| `product_imports` | Lote de importación (vista previa y reporte) | `tenant_id, branch_id, user_id, filename, status, summary JSON, rows JSON` |

`expenses.kind` distingue: `operativo` · `retiro_personal` · `pago_deuda` · `traslado_entre_cuentas`. Solo `operativo` entra en "Gastos operativos"; el resto se muestra por separado, como pide el requerimiento.

---

## 5. Backlog priorizado con estimación

Horas = desarrollo + pruebas de ese ítem. Estimación de una persona con conocimiento del repo; no incluye revisión del cliente ni QA con el restaurante.

### Fase 0 — Preparación (4 h)
| ID | Tarea | Horas | Dependencias |
|---|---|---|---|
| 0.1 | Rama `feature/sabora-lite`; `phpunit.xml` con `APP_KEY` y `tests/Unit` vacío; `vendor/bin/phpunit` verde | 1 | — |
| 0.2 | Retirar vistas/Breeze huérfanas y `reference/` del árbol de la app (mover a `docs/` o eliminar con aprobación) | 2 | Aprobación |
| 0.3 | Factories y `TestCase` helpers (tenant, sucursal, roles, usuario por rol) | 1 | — |

### P0 — Seguridad e integridad (≈ 42 h)
| ID | Tarea | Horas | Dependencias |
|---|---|---|---|
| P0.1 | Sacar `database.sqlite` del índice + `.gitignore`; documentar rotación/limpieza de historial | 1 | — |
| P0.2 | Sanctum: instalar, emitir token en `/api/login`, quitar `ResolveApiUser`/`X-User-Id`, throttle de login (web y API) | 5 | 0.1 |
| P0.3 | Seeder: demo solo si `APP_ENV` ∈ {local, testing}; en producción, comando `sabora:create-owner` interactivo | 3 | — |
| P0.4 | Tenancy fail-closed: sin tenant ⇒ no devuelve filas (excepto SuperAdmin explícito); regla `ExistsInTenant` reutilizable; validar `branch_id/customer_id/table_id/product_id` en todos los FormRequests | 8 | 0.3 |
| P0.5 | Aislamiento por sucursal: scope `BelongsToBranch` + sucursal obligatoria del usuario (adiós `Branch::query()->value('id')`) | 5 | P0.4 |
| P0.6 | Migración de integridad: `active_table_key`, `payments.active_order_key`, `orders.version`, backfill y estados (D3, D6) | 4 | 0.3 |
| P0.7 | `OrderService`/`PaymentService` transaccionales: `lockForUpdate`, total recalculado bajo bloqueo, monto = total, idempotencia (`Idempotency-Key`) | 8 | P0.6 |
| P0.8 | `AuditLogger` ampliado (IP, before/after, branch) y auditoría en acciones sensibles (cobro, anulación, cambio de precio, usuarios, cierre de caja) | 4 | — |
| P0.9 | `Money` value object + zona horaria `America/Bogota` + helper "día operativo" | 3 | — |
| P0.10 | Suite de seguridad/regresión (ver §7) | incluido en cada ítem; +3 h de consolidación | todo P0 |

### P1 — Funcionalidad Sabora Lite (≈ 112 h)
| ID | Tarea | Horas | Dependencias |
|---|---|---|---|
| L.1 | Roles/permisos nuevos + `tenants.settings` + menú **Sabora Lite** (5 secciones) y ocultar CRM por configuración | 8 | P0.4 |
| M.1 | Pedidos móvil: `type` mesa/llevar, ítems con `note`, +/−/eliminar vía `fetch`, búsqueda y categorías, total en vivo, pedido sin cliente | 16 | P0.7, L.1 |
| M.2 | Agregar ítems a mesa con pedido abierto; cancelar ítem con trazabilidad (`void_order_item`) | 6 | M.1 |
| K.1 | `kitchen_tickets` + "Enviar a cocina" idempotente (solo ítems nuevos) | 10 | M.1 |
| K.2 | KDS: pantalla, polling 5 s, tarjetas con tiempo transcurrido, transiciones pendiente→preparación→listo→entregado→cancelado, permisos de cocina | 12 | K.1 |
| C.1 | Pagos: métodos ampliados + canal Bold, cambio en efectivo, confirmación, historial | 8 | P0.7 |
| C.2 | Anulación de pago autorizada y auditada | 4 | C.1 |
| C.3 | Comprobante interno de consumo (vista imprimible, rotulado "No es factura electrónica") | 4 | C.1 |
| G.1 | Gastos: CRUD, categorías iniciales, `kind`, formulario de 4 campos, foto del comprobante (`storage` privado, validación de MIME/tamaño, URL firmada) | 10 | P0.4 |
| X.1 | Sesiones de caja: apertura, movimientos, cierre con diferencia, una sesión abierta por sucursal | 12 | C.1, G.1 |
| X.2 | Resumen de cierre: ventas por medio, entradas, gastos operativos, pagos de obligaciones, retiros personales, flujo neto (rotulado "no es utilidad") | 6 | X.1 |
| I.1 | Importación CSV/Excel: plantilla, carga, vista previa, validación por fila, detección de duplicados (SKU o nombre+categoría normalizados), modo "solo crear / actualizar controlado", informe de errores descargable | 14 | P0.4 |
| R.1 | `SalesReportQuery` y dashboard financiero: día/semana/mes, pedidos, ticket promedio, por producto/categoría/medio, evolución diaria, categorías de gasto | 12 | X.1, G.1 |
| R.2 | Exportación CSV (y xlsx si se aprueba) con permiso `export_reports` | 4 | R.1 |
| U.1 | Pulido móvil: botones ≥ 44 px, antidoble-clic (deshabilitar + idempotency key), toasts de error/éxito, prueba en 360 px | 6 | M.1 |

### Documentación y cierre (≈ 8 h)
README, ARCHITECTURE (corregir Filament, nuevos bounded contexts), CHANGELOG, `.ia/context/`, guía de despliegue y checklist de producción: **8 h**.

### Totales

| Bloque | Horas |
|---|---|
| Fase 0 | 4 |
| P0 | 42 |
| P1 | 112 |
| Documentación y cierre | 8 |
| **Subtotal** | **166** |
| Contingencia 20 % (integración, correcciones de QA) | 33 |
| **Total estimado** | **≈ 200 h** |

Orden sugerido de entrega (cada hito es demostrable y deja las pruebas en verde):
1. **Hito 1 — Seguro** (Fase 0 + P0): ≈ 46 h.
2. **Hito 2 — Piso**: L.1, M.1, M.2, K.1, K.2, U.1 ≈ 58 h.
3. **Hito 3 — Caja y dinero**: C.1–C.3, G.1, X.1, X.2 ≈ 44 h.
4. **Hito 4 — Catálogo y resultados**: I.1, R.1, R.2 + documentación ≈ 42 h.

Nota: el flujo de aceptación completo (12 pasos) solo es demostrable al terminar el Hito 4; el administrador puede cargar el menú a mano mientras tanto.

---

## 6. Archivos que se modificarán o crearán

### Modificar
- `bootstrap/app.php` (alias de middleware, throttle, excepciones JSON)
- `config/app.php` (timezone), `.env.example`, `phpunit.xml`, `.gitignore`, `composer.json`
- `routes/api.php`, `routes/web.php`
- `app/Http/Middleware/SetTenantContext.php`, `ResolveApiUser.php` (**se elimina**)
- `app/Support/Tenancy/BelongsToTenant.php`, `app/Support/Audit/AuditLogger.php`
- `app/Domain/Order/OrderService.php`, `app/Domain/Payment/PaymentService.php`, `app/Domain/Table/TableService.php`, `app/Domain/Product/ProductCatalogService.php`, `app/Domain/Analytics/*`
- `app/Enums/OrderStatus.php`, `PaymentMethod.php`, `RoleSlug.php`
- Modelos: `Order`, `OrderItem`, `Payment`, `Product`, `Tenant`, `User`, `AuditLog`
- Controladores web: `OrderController`, `ProductController`, `TableController`, `UserController`, `DashboardController`; API: `OrderController`, `AuthController`, `Controller` (`ensureTenantAccess`)
- FormRequests existentes (`CreateOrderRequest`, `ChargeOrderRequest`, `AddOrderItemRequest`, …)
- `database/seeders/DatabaseSeeder.php`
- Vistas: `sabora/layout`, `sabora/orders` (se divide: 1 320 líneas), `sabora/dashboard`, `sabora/products`
- Tests existentes (migrar a Sanctum / sesión; reescribir `WebOrdersLatestActiveOrderTest`)

### Crear
- Migraciones (aditivas): `…_harden_orders_and_payments`, `…_add_kitchen_tickets`, `…_add_expenses`, `…_add_cash_sessions`, `…_add_product_imports_and_sku`, `…_extend_audit_logs`, `…_add_tenant_settings`
- Dominio: `app/Domain/Kitchen/KitchenService.php`, `app/Domain/Expense/ExpenseService.php`, `app/Domain/Cash/CashSessionService.php`, `app/Domain/Product/ProductImportService.php`, `app/Domain/Analytics/Queries/SalesReportQuery.php`, `ExpenseReportQuery.php`
- `app/Support/Money.php`, `app/Support/Tenancy/BelongsToBranch.php`, `app/Rules/ExistsInTenant.php`
- Enums: `KitchenStatus`, `OrderType`, `ExpenseKind`, `CashMovementType`, `PaymentChannel`
- Modelos: `KitchenTicket`, `Expense`, `ExpenseCategory`, `CashSession`, `CashMovement`, `ProductImport`
- Controladores web (finos): `KitchenController`, `CashController`, `ExpenseController`, `ProductImportController`, `ReportController`
- Vistas: `sabora/kitchen`, `sabora/cash`, `sabora/expenses`, `sabora/reports`, `sabora/products-import`, `sabora/receipt`
- Comando `sabora:create-owner`
- Tests (ver §7)

---

## 7. Estrategia de pruebas

Se ejecuta `vendor/bin/phpunit` tras cada módulo y debe estar verde antes de continuar.

| Área | Casos mínimos |
|---|---|
| Autenticación | `X-User-Id` ya no autentica; token Sanctum válido/ inválido/ revocado; throttle de login |
| Tenant/sucursal | Por cada recurso (cliente, producto, mesa, pedido, pago, gasto, caja, comanda): usuario de otro tenant ⇒ 404; `customer_id`/`branch_id`/`product_id` ajenos ⇒ 422; SuperAdmin sin tenant ⇒ no ve datos |
| Concurrencia | Dos `createOrder` simultáneos ⇒ 1 pedido; dos `charge` ⇒ 1 pago; `charge` + `addItem` concurrentes ⇒ monto = total final; dos "enviar a cocina" ⇒ 1 comanda |
| Invariantes | `suma(pagos vigentes) = total` de pedido pagado; pedido pagado no admite ítems; anulación conserva fila y auditoría |
| Comandas | 2.º envío solo contiene ítems nuevos; ítem cancelado conserva trazabilidad |
| Caja | Una sesión abierta por sucursal; esperado = apertura + efectivo + entradas − gastos en efectivo − retiros; jornada que cruza medianoche |
| Importación | Fila válida/ inválida, duplicado por SKU, actualización controlada, archivo con BOM/`;` como separador |
| Permisos | Matriz rol × ruta (mesero, cocina, cajero, propietario) |
| Móvil/UI | Pruebas de feature sobre respuestas JSON de las acciones rápidas; verificación manual en 360 px documentada en el reporte |

Nota técnica: SQLite en memoria no reproduce carreras reales. Las pruebas de concurrencia se harán a nivel de **restricciones de BD** (un `UNIQUE` que rechaza el segundo insert) y de **idempotencia**, y se verificarán además contra MySQL en un entorno de staging antes de producción.

---

## 8. Riesgos y puntos abiertos

| # | Riesgo / decisión | Impacto | Mitigación / pregunta |
|---|---|---|---|
| R1 | La BD en Git ya está expuesta en el historial | Alto | ¿Es un repo privado? Si no, rotar contraseñas y evaluar reescritura de historial (decisión suya; **no la ejecutaré sin autorización**) |
| R2 | Cambiar `orders.status` rompe vistas y dashboard actuales | Medio | Backfill + enum de compatibilidad + pruebas antes/después |
| R3 | `active_table_key` requiere columna generada o mantenida por código; SQLite y MySQL difieren | Medio | Columna normal mantenida por el servicio + `UNIQUE`; pruebas en ambos motores |
| R4 | Pedidos existentes con 2 activos en la misma mesa harían fallar el `UNIQUE` | Medio | Script previo que detecte y reporte duplicados; resolución manual antes de migrar |
| R5 | `.xlsx` añade una dependencia | Bajo | Recomiendo CSV primero; xlsx con `openspout` si lo aprueba |
| R6 | Fotos de comprobantes: datos sensibles y almacenamiento | Medio | Disco privado, URL firmada, límite 5 MB, solo JPG/PNG/WebP, sin ejecución |
| R7 | Polling de KDS con varios dispositivos | Bajo | Respuesta de ~1 KB, índice `(tenant_id, branch_id, status)`, intervalo configurable |
| R8 | Comprobante interno confundido con factura | Alto (legal) | Texto fijo "Comprobante interno de consumo — no es factura electrónica"; no usar la palabra "factura" en UI |
| R9 | Personal con poco tiempo para aprender | Alto (adopción) | Sabora Lite con 5 pestañas, datos demo opcionales, prueba piloto de 1 jornada con el restaurante antes de retirar comandas físicas |
| R10 | Un solo servidor/disco para sesiones, cola y caché en `database` | Bajo | Aceptable para 1 restaurante; documentar |
| R11 | Alcance: ≈ 200 h es un sprint largo | Medio | Entregar por hitos (§5); el Hito 1 es independiente y desplegable |

### Decisiones que necesito de usted para empezar

1. **Autenticación API**: ¿Sanctum (recomendado) o se retira la API y todo va por sesión web?
2. **Excel**: ¿CSV solamente en la primera entrega, o CSV + `.xlsx` con `openspout`?
3. **Limpieza**: ¿puedo eliminar del árbol las vistas huérfanas (≈ 4 500 líneas de otro proyecto) y mover `reference/` fuera de la app?
4. **Historial de Git**: ¿el repositorio es privado? ¿Autoriza reescribir historial para eliminar `database.sqlite`, o solo dejarlo de versionar?
5. **Corte del día operativo**: ¿a qué hora considera que termina la jornada? (propongo 04:00 como valor por defecto)
6. **Sucursales**: ¿el restaurante tiene una sola sucursal? Si es así, simplifico la UI y dejo el aislamiento por sucursal solo en backend.

---

## 9. Qué NO se hará (confirmación de alcance)

ERP, partida doble, inventario avanzado, costeo de recetas, facturación electrónica DIAN, integración bancaria o API de Bold, conciliación automática, apps nativas, IA, marketing nuevo, microservicios, fidelización avanzada, pagos divididos/mixtos, WebSockets. Todo el CRM existente se conserva y se oculta según configuración del tenant.

---

**Siguiente paso:** espero su aprobación (y respuestas a las 6 decisiones de §8) antes de crear la rama `feature/sabora-lite` y escribir código.


---

## Estado de avance (actualizado 2026-12-16)

> **Plan detenido el 2026-12-16**: el POS se porta a `velo_wa`; los Hitos 3 y 4 no se implementan en Sabora. Ver `.ia/reports/handover-velo-wa.md`.

| Bloque | Estado |
|---|---|
| Fase 0 + P0 (seguridad) — spec `sabora-lite-seguridad` | **Implementado** (23 pruebas) |
| L.1 Roles mesero/cocina/cajero y navegacion por rol | **Implementado** (menu Lite de 5 pestanas: parcial, faltan Gastos y Resultados) |
| M.1 Pedidos movil: tipos mesa/llevar/domicilio, notas, pedido sin cliente | **Implementado** (acciones con recarga de pagina; sin `fetch`/Alpine aun) |
| M.2 Agregar a pedido abierto, cancelar item con trazabilidad | **Implementado** |
| K.1 Comandas, envio idempotente solo de items nuevos | **Implementado** |
| K.2 KDS (polling, sonido, cronometro, conexion, pantalla completa) | **Implementado** |
| PWA opcional | **Implementado** (solo manifest) |
| C.1 Pagos: Nequi/efectivo | Existente; **pendiente**: Daviplata, transferencia, tarjetas, Bold, cambio de efectivo |
| C.2 Anulacion de pago, C.3 comprobante interno | **Pendiente** |
| G.1 Gastos, X.1/X.2 Caja y cierre | **Pendiente** (Hito 3) |
| I.1 Importacion CSV | **Pendiente** (Hito 4) |
| R.1/R.2 Dashboard financiero y exportacion | **Pendiente** (Hito 4) |
| U.1 Pulido movil (interaccion sin recarga) | **Pendiente**: mejora para v2 del flujo de pedido |
| Impresion termica | Fuera de alcance (opcional futuro) |

Hecho: historial Git reescrito (sin `database.sqlite`), pruebas y concurrencia real verificadas en MySQL 8 (OrbStack, contenedor `sabora-mysql`, puerto 3308). Pendientes operativos: `composer audit` (128 avisos), prueba manual en navegadores de cocina/caja/celular, menu de Botanazo por cargar (`database/data/botanazo-menu.csv`).
