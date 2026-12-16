---
slug: sabora-lite-piso-cocina
refined_at: 2026-12-16
---

# Refined User Story

## Actor
Mesero/operador del celular (pedidos), cocinero (KDS), cajero (cobro), propietario (todo).

## Valor
Eliminar la comanda en papel y la doble captura; la cocina ve solo lo nuevo; domicilios y para llevar entran sin mesa. ~12 pedidos/jornada ⇒ carga baja: prima simplicidad sobre infraestructura.

## Criterios de aceptación
- **AC1** — Given tenant activo, When se crea pedido `llevar` con nombre o `domicilio` con nombre, teléfono y dirección, Then se crea sin mesa; si faltan datos obligatorios ⇒ 422.
- **AC2** — Given pedidos sin mesa, When se crean varios, Then no hay límite de uno por mesa; la mesa sigue limitada a un pedido activo.
- **AC3** — Given domicilio con costo de envío, When se cobra, Then total = ítems vigentes + envío y el pago iguala ese total.
- **AC4** — Given ítems sin enviar, When se envía a cocina, Then se crea una comanda solo con ellos; un segundo envío sin ítems nuevos ⇒ 422; tras agregar ítems, la nueva comanda contiene solo los nuevos.
- **AC5** — Given una comanda, When cocina cambia estado, Then solo avanza pendiente→en_preparación→listo→entregado (o cancelado); repetir el mismo estado es idempotente; saltos inválidos ⇒ 422.
- **AC6** — Given estado de preparación, entrega y pago, When cambia uno, Then los otros no cambian (preparación en comanda, entrega y pago en pedido).
- **AC7** — Given un ítem cancelado, When se consulta, Then conserva fila, motivo, usuario y fecha, no suma al total y la cocina lo ve tachado.
- **AC8** — Given roles, When un usuario sin permiso intenta, Then 403: cocina no crea ni cobra; mesero no cambia estados de cocina; solo `void_order_item` cancela ítems.
- **AC9** — Given KDS, When se consulta el feed con la versión vigente, Then responde "sin cambios" sin reenviar comandas; solo devuelve comandas del tenant y sucursal.
- **AC10** — Given pantalla KDS, Then incluye sonido tras activación manual, alerta visual de nuevas, cronómetro, indicador y recuperación de conexión, pantalla completa y botones grandes.
- **AC11** — Given cualquier estación, Then funciona desde navegador sin instalación; existe manifest PWA opcional.
- **AC12** — Given roles mesero/cocina/cajero, Then cada uno aterriza en su pantalla y ve solo su navegación.

## Requisitos no funcionales
- **Performance**: polling 5 s (15 s en pestaña oculta), respuesta mínima si no hay cambios; sin WebSockets.
- **Seguridad/tenancy**: todas las consultas por tenant (scope) y sucursal; permisos explícitos por ruta; operaciones de comanda bajo bloqueo de fila.
- **Observabilidad**: auditoría de envío, transiciones y cancelación de ítems.
- **i18n**: español, COP.
- **Compatibilidad**: navegadores de ~2020–2021 (iMac/portátil 4–5 años); JS sin dependencias ni build.

## Supuestos
- [CONFIRMAR] Domicilio y llevar se cobran con el módulo de pagos existente (efectivo/nequi); medios adicionales y Bold llegan con Caja (Hito 3).
- [CONFIRMAR] Una sola sucursal; la cocina ve todas las comandas del tenant.
- [CONFIRMAR] Sin Cliente obligatorio: datos del domicilio viven en el pedido, no crean `Customer`.
- [CONFIRMAR] El estado legado `orders.status` se mantiene para compatibilidad; los nuevos estados separados viven en comanda, `delivery_status` y `payment_status`.

## Riesgos
- **Blast radius**: pedidos y cobro (núcleo); `orders.table_id` pasa a nullable.
- **Reversibilidad**: migración aditiva con `down()`.
- **Dependencias**: ninguna nueva; audio vía Web Audio (requiere gesto del usuario).
- **Impacto en tenants**: vistas de pedidos reutilizadas; pedidos de mesa sin cambio de comportamiento.

## Fuera de alcance
- Impresión térmica, facturación electrónica, logística avanzada (repartidores, rutas, zonas).
- Gastos, sesiones y cierre de caja, dashboard financiero, importación CSV (Hitos 3–4); Bold/otros medios de pago.
- Service worker/modo offline.
