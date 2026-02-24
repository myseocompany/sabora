# Prompt base para Lovable (MVP minimo)

Construye una app web llamada "Sabora" para un restaurante pequeno.
Esta version debe ser el minimo funcional para operar mesas, tomar pedidos y cobrar.

Alcance minimo obligatorio:

1. Usuarios y roles:
   - Roles minimos: `Admin` y `TeamMember`.
2. Mesas:
   - Gestion de mesas con estado (`libre`, `ocupada`).
3. Maestro de productos simplificado:
   - Una sola tabla `products`.
   - Campos minimos: `name`, `price`, `is_active`.
4. Customers basico:
   - Tabla `customers` con campos minimos: `name`, `phone`.
   - Permitir asociar un cliente al pedido (opcional).
5. POS basico:
   - Crear pedido por mesa.
   - Agregar items desde productos activos.
   - Flujo de pedido: `nuevo -> cerrado`.
6. Pago:
   - Metodos MVP: `efectivo`, `nequi`.
   - Al pagar: registrar pago, cerrar pedido y liberar mesa.
7. Dashboard minimo:
   - Ventas del dia.
   - Ticket promedio.

Entidades minimas:

- `users`
- `tables`
- `products`
- `customers`
- `orders`, `order_items`
- `payments`

Reglas tecnicas minimas:

- Guardar snapshot en `order_items` (`product_name`, `unit_price`) para historico.
- `orders` debe aceptar `customer_id` nullable.
- UI responsive (desktop y mobile).
- Datos seed: 1 admin demo, 5 mesas, 10 productos, 10 customers.

Fuera de alcance en esta version:

- CRM avanzado.
- Reservas y lista de espera.
- WhatsApp y automatizaciones.
- NPS, segmentacion y loyalty.
