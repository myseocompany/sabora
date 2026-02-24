# Prompt para Replit Agent (MVP minimo)

Quiero que construyas una app web llamada "Sabora" para un restaurante pequeno.
Debe ser un MVP minimo para operar mesas, tomar pedidos y cobrar.

Stack objetivo:

- Frontend: Next.js (App Router) + TypeScript + Tailwind.
- Backend: API routes de Next.js.
- DB: Postgres + Prisma ORM.
- Auth: login simple con email/password y sesiones.

Alcance funcional obligatorio:

1. Usuarios y roles:
   - Roles: `Admin` y `TeamMember`.
   - Solo `Admin` puede gestionar usuarios.
2. Mesas:
   - CRUD de mesas.
   - Estado de mesa: `libre`, `ocupada`.
3. Productos:
   - Tabla `products` con: `id`, `name`, `price`, `is_active`, timestamps.
   - Solo productos activos aparecen para agregar al pedido.
4. Customers basico:
   - Tabla `customers` con: `id`, `name`, `phone`, timestamps.
   - Asociacion opcional de cliente en pedido.
5. POS basico:
   - Crear pedido por mesa.
   - Agregar multiples items.
   - Estado pedido: `nuevo`, `cerrado`.
   - Al cerrar: ya no permite editar items.
6. Pagos:
   - Metodos: `efectivo`, `nequi`.
   - Al registrar pago: cerrar pedido y liberar mesa.
7. Dashboard minimo:
   - Ventas del dia.
   - Ticket promedio del dia.

Modelo de datos minimo:

- `users` (`id`, `name`, `email`, `password_hash`, `role`, timestamps)
- `tables` (`id`, `name`, `status`, timestamps)
- `products` (`id`, `name`, `price`, `is_active`, timestamps)
- `customers` (`id`, `name`, `phone`, timestamps)
- `orders` (`id`, `table_id`, `customer_id` nullable, `status`, `total`, `closed_at` nullable, timestamps)
- `order_items` (`id`, `order_id`, `product_id`, `product_name`, `unit_price`, `qty`, `line_total`, timestamps)
- `payments` (`id`, `order_id`, `method`, `amount`, `paid_at`, timestamps)

Reglas tecnicas:

- Validaciones en backend y frontend.
- Guardar snapshot en `order_items` (`product_name`, `unit_price`) para historico.
- UI responsive (desktop/mobile).
- Errores de API claros (status code + mensaje).
- Sin funcionalidades fuera de este alcance.

Seeds requeridos:

- 1 usuario admin demo.
- 2 usuarios team member demo.
- 5 mesas.
- 10 productos activos.
- 10 customers.

Entregables esperados:

1. App funcional corriendo en Replit.
2. Prisma schema + migraciones.
3. Script de seed.
4. README con pasos de ejecucion y credenciales demo.
5. Checklist de pruebas manuales para:
   - abrir mesa y crear pedido,
   - agregar items,
   - cerrar y pagar,
   - validar dashboard.
