---
slug: sabora-lite-piso-cocina
proposed_at: 2026-12-16
---

# Proposal — Plan técnico

## Resumen
Se extiende `OrderService` con modalidades (`mesa|llevar|domicilio`), se agregan comandas (`kitchen_tickets`) con `KitchenService`, estados separados (preparación en comanda; entrega y pago en el pedido), roles mesero/cocina/cajero, y una pantalla KDS ligera (Blade + JS sin dependencias) con polling por versión. Se reutilizan `AuditLogger`, `TenantRules`, `BranchContext` y `permission:` del Hito 1.

## Cambios propuestos
- Migración `…_add_order_types_and_kitchen_tickets`: `orders` (`table_id` nullable, `type`, datos de cliente/entrega, `delivery_fee`, `delivery_status`, `payment_status`), `order_items` (`note`, `kitchen_ticket_id`, campos de cancelación), tabla `kitchen_tickets`.
- Enums `OrderType`, `KitchenStatus`, `DeliveryStatus`, `PaymentStatus`; `RoleSlug` +3 roles.
- `OrderService`: apertura genérica, `recalculateTotal` único (DRY, usado también por `PaymentService`), `cancelItem`, `updateItemNote`, `setDeliveryStatus`.
- `KitchenService` (nuevo): `send`, `transition`, `feed`.
- `PaymentService`: total vía `recalculateTotal`; marca `payment_status`.
- Controladores web `KitchenController` (nuevo) y `OrderController`; rutas bajo `permission:`.
- Vistas: `sabora/kitchen` (layout propio), cambios acotados en `sabora/orders` y `sabora/layout` (nav, manifest).
- `public/manifest.webmanifest` (PWA opcional, sin service worker).
- Seeder de roles/permisos; `UserController` con roles asignables.
- Tests: `OrderTypesTest`, `KitchenTest`, `RolesAccessTest`.

## Contratos afectados
- `POST /api/orders`: acepta `type`, datos de entrega; `table_id` solo obligatorio para `mesa`.
- Web: nuevas rutas `kitchen`, `kitchen/feed`, `kitchen/tickets/{id}/status`, `orders/{id}/send-to-kitchen`, `orders/quick`, `orders/{id}/delivery`, `orders/{id}/items/{item}/cancel|note`.
- `orders.status` legado sin cambio de valores.

## Alternativas descartadas
- **WebSockets/SSE**: el proyecto no tiene infraestructura y la carga es mínima; polling con versión basta.
- **Un solo `status` extendido**: mezcla preparación, entrega y cobro; se separan.
- **Tabla `order_deliveries`**: sobredimensionado para el piloto; columnas en `orders`.
- **Service worker offline**: aumenta complejidad; fuera de alcance.
- **Crear `Customer` por domicilio**: obliga a captura; los datos viven en el pedido.

## Plan de tests
- `OrderTypesTest`: AC1, AC2, AC3, AC7.
- `KitchenTest`: AC4, AC5, AC6, AC9.
- `RolesAccessTest`: AC8, AC10 (marcadores en HTML), AC11, AC12.
- Manual: celular / cocina / caja (ver README).

## Impacto operativo
- Migración aditiva; rollback `migrate:rollback --step=1`.
- Datos existentes: pedidos de mesa quedan `type=mesa`, `payment_status` derivado del cierre.
- Documentación: README, ARCHITECTURE, CHANGELOG, plan de implementación.

## Estimación
- Complejidad: media-alta. Riesgo de regresión: medio (pantalla de pedidos y cobro).

## Cambios respecto al plan original
*(se rellena durante `/apply`)*
