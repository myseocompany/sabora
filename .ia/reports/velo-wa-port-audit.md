# Auditoría de `velo_wa` (AriCRM) para portar el POS de Sabora

- Fecha: 2026-12-16
- Alcance: **solo lectura** de `/Volumes/ExternoMS/projects/velo_wa`. No se modificó nada en ese repo.
- Profundidad: esquema, modelos, enums, servicios de pedidos, rutas y estructura de pruebas. **No** se ejecutó su suite ni se leyeron a fondo las pantallas React. Las estimaciones tienen un margen de ±30 %.

## 1. Qué es `velo_wa` hoy

| Aspecto | Estado |
|---|---|
| Stack | Laravel 12 / PHP 8.4, React + Inertia + TypeScript, Tailwind + Shadcn |
| Datos | PostgreSQL 18 + pgvector, UUID en todas las tablas, Redis + Horizon |
| Tiempo real | Laravel Reverb (WebSockets) ya en producción |
| Madurez | 1.386 commits, 529 archivos de prueba, SPECBOOT, convenciones estrictas (`strict_types`, Actions, Policies, API Resources) |
| Tenancy | `tenant_id` + scope global `BelongsToTenant`, middleware `EnsureTenantContext`, planes y flags por tenant (`daily_menu_enabled`, `public_order_page_enabled`, `canUse()`) |
| Roles | Solo `owner`, `admin`, `agent` (middleware `role:`); sin permisos granulares |
| Estado local | Rama `feature/rd-station-integration-ui`, 118 commits por delante de `origin` y con cambios sin commitear: cualquier trabajo debe hacerse en un worktree nuevo desde `origin/main` |

## 2. Lo que ya existe para restaurantes (reutilizable tal cual)

- **Menú**: `MenuCategory`, `MenuItem`, `MenuItemPriceTier` (niveles de precio: resuelve x3/x5/x10 y tamaños), `MenuItemIngredient`, estrategia de precios, SKU de catálogo WhatsApp, menú del día.
- **Precios**: `OrderPricingService` cotiza en servidor y rechaza precios que no coinciden (`PriceMismatchException`).
- **Pedidos**: `Order` con `code`, `idempotency_key`, `branch_id`, datos de entrega (`delivery_barrio`, `delivery_address`, `delivery_fee`), `OrderLine` (snapshot normalizado, pensado "para cocina"), `OrderStatusTransition` (bitácora con actor bot/usuario/sistema) y `OrderStateMachine` con transiciones válidas.
- **Tablero de pedidos**: `Orders/Index.tsx` (kanban por estado), ficha del pedido, API `/orders/board`, `/orders/{order}/transition`.
- **Domicilios**: `DeliveryTariff` por barrio, alias de barrios, `DeliveryTariffResolver`.
- **Canales**: página pública de pedidos con checkout, pedidos creados por el agente de IA y por WhatsApp, automatizaciones al crear pedido.
- **Otros**: sucursales, reservas y `BookableUnit` (tipo, capacidad, sucursal: sirve para modelar mesas), lealtad (`AwardLoyaltyPointsForOrder`).

## 3. Lo que falta para ser el POS del restaurante

| Necesidad | Estado en `velo_wa` | Trabajo |
|---|---|---|
| Pedido sin conversación ni contacto (mesa, mostrador) | `orders.contact_id` es NOT NULL; `OrderCreator::create` exige `conversationId`; el duplicado se controla por conversación | Nueva vía de creación "en local" |
| Modalidad mesa / llevar / domicilio | No hay tipo de pedido; se asume entrega | Columna + reglas |
| Mesa y "un pedido activo por mesa" | No existe; `BookableUnit` puede servir de mesa | Vínculo + unicidad |
| Agregar productos a un pedido abierto | Las líneas son snapshot al crear | Flujo incremental |
| Comandas incrementales (solo lo nuevo) | No existe | Portar `KitchenService` |
| Estados separados de preparación, entrega y pago | Un solo `status` (new → … → delivered) | Añadir pago; preparación por comanda |
| Cobro | No hay tabla de pagos; el medio de pago va como texto en notas. `Services/Payments` clasifica comprobantes, no cobra | Portar `PaymentService` |
| Pantalla de cocina | El tablero es un kanban para agentes, no un KDS | Pantalla nueva (puede usar Reverb) |
| Roles mesero / cocina / cajero | Solo owner/admin/agent | Roles o permisos nuevos |
| Gastos, caja y cierre diario | No existe | Construir |
| Dashboard financiero | No existe para restaurante | Construir |

## 4. Qué se lleva de Sabora

- **Reglas probadas** (se portan como Actions/Services): un pedido activo por mesa y un pago por pedido con restricción única + bloqueo de fila; total recalculado bajo bloqueo; monto cobrado = total; envío a cocina idempotente; transiciones de comanda; cancelación de ítems con trazabilidad.
- **Criterios de aceptación y 41 pruebas** como especificación ejecutable (se reescriben en Pest con UUID).
- **Script de concurrencia real** (`tests/Concurrency/run.sh`), adaptable a Postgres.
- **Pantalla de cocina**: el diseño (alto contraste, cronómetro, sonido, reconexión) se reescribe en React.
- **Menú de Botanazo** (`database/data/botanazo-menu.csv`); en `velo_wa` las variantes pasan a `MenuItemPriceTier` en vez de 133 productos sueltos.

No se lleva: las vistas Blade, las migraciones (enteros/MySQL), el login Sanctum por token y el seeder de roles.

## 5. Plan de portado y estimación

| Fase | Contenido | Horas |
|---|---|---|
| V0 | Spec SPECBOOT en `velo_wa`, lectura a fondo de `OrderCreator`, tablero y roles, decisión de modelo | 10 |
| V1 | Modelo: tipo de pedido, mesa (`BookableUnit`), contacto opcional o "cliente de mostrador", pagos + `payment_status`, comandas sobre `order_lines`, flag `pos_enabled` por tenant | 18 |
| V2 | Dominio: crear pedido en local, agregar/cancelar líneas, enviar a cocina, cobrar con bloqueos; convivencia con `OrderStateMachine` y pedidos de WhatsApp | 26 |
| V3 | Roles/permisos mesero, cocina, cajero | 12 |
| V4 | UI React: toma de pedidos móvil (24), KDS con Reverb y respaldo por polling (16), cobro (10) | 50 |
| V5 | Gastos, sesiones de caja y cierre diario | 30 |
| V6 | Resultados: ventas, gastos, flujo de caja, exportación | 16 |
| V7 | Pruebas (Pest), concurrencia en Postgres, copy neutral multi-tenant, FAQ y documentación | 18 |
| | **Subtotal** | **180** |
| | Contingencia 20 % | 36 |
| | **Total** | **≈ 215 h** |

Para comparar: terminar el piloto en Sabora (gastos, caja, cierre, más medios de pago y cargador de menú) son **≈ 45–55 h**; el plan completo restante de Sabora (Hitos 3 y 4) son ≈ 90 h.

## 6. Riesgos

- `velo_wa` está en producción con otros clientes: el POS debe ir detrás de un flag por tenant y no tocar el flujo de pedidos por WhatsApp.
- El modelo de pedidos está centrado en la conversación; abrirlo a pedidos "en local" es el cambio de mayor riesgo de regresión (agente de IA, página pública, automatizaciones dependen de él).
- Roles: pasar de 3 roles fijos a perfiles operativos afecta políticas y middleware existentes.
- El POS exige disponibilidad en horario de servicio; un despliegue del CRM a media jornada afectaría la operación del restaurante.
- Estimación sin haber corrido la suite de `velo_wa` ni leído las pantallas a fondo.

## 7. Recomendación

El destino correcto es `velo_wa`: ahí están menú, precios, domicilios, WhatsApp y lealtad, y no tiene sentido mantener dos CRM de restaurantes. Pero el portado son ≈ 215 h y el piloto arranca pronto.

**Dos carriles:**
1. **Piloto en Sabora** (≈ 45–55 h): gastos, caja y cierre diario, medios de pago y carga del menú. Ya tiene seguridad, concurrencia verificada en MySQL, comandas y cocina. Sabora se congela después: sin funciones nuevas.
2. **Producto en `velo_wa`**: empezar por V0–V2 en paralelo o al cerrar el piloto, usando lo aprendido en la operación real como especificación.

Costo de esta ruta: lo que se construya de gastos y caja en Sabora (≈ 30 h) se reescribe luego; sus reglas y pruebas se portan.

Alternativa: ir directo a `velo_wa` y no tocar más Sabora. Evita esas ≈ 30 h duplicadas, pero el piloto espera a V0–V5 (≈ 135 h más contingencia).
