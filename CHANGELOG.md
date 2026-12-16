# Changelog

Este proyecto sigue un formato basado en Keep a Changelog y versionado semantico.

## [Unreleased]

### Notes

- Sabora queda congelado como prototipo de referencia: el POS se porta a `velo_wa` (AriCRM). Auditoria en `.ia/reports/velo-wa-port-audit.md` y handover en `.ia/reports/handover-velo-wa.md`.

### Added (Sabora Lite — Hito 2: modalidades, comandas y cocina)

- Modalidades de pedido: `mesa`, `domicilio` y `llevar`. Domicilio y para llevar no requieren mesa ni cliente registrado (`orders.table_id` nullable); domicilio guarda nombre, telefono, direccion, observaciones y costo de envio, que entra al total.
- Estados separados: preparacion (comanda), entrega (`delivery_status`) y pago (`payment_status`). `orders.status` queda como estado legado.
- Comandas (`kitchen_tickets`) con "Enviar a cocina" idempotente: solo se envian items nuevos (comandas adicionales), items con observacion, cancelacion de items con trazabilidad (no se borran ni suman al total).
- Pantalla de cocina `/app/kitchen`: polling por version (5 s, 15 s con pestana oculta), sonido tras activacion, alerta visual, cronometro, botones grandes, pantalla completa, indicador de conexion y recuperacion automatica. Sin dependencias ni WebSockets.
- Roles `mesero`, `cocina`, `cajero` con permisos explicitos (`send_to_kitchen`, `view_kitchen`, `update_kitchen_status`, `void_order_item`); cada rol aterriza en su pantalla.
- Manifest PWA opcional (`public/manifest.webmanifest`), sin service worker.
- `OrderService::recalculateTotal` como unica fuente del total (usada tambien por `PaymentService`).
- Proteccion contra doble envio de formularios en la pantalla de pedidos.
- Pruebas: 41 (antes 23); la suite tambien pasa contra MySQL 8. `tests/Concurrency/run.sh` verifica carreras reales con procesos simultaneos.
- `database/data/botanazo-menu.csv`: menu de Botanazo (133 productos, 11 categorias) listo para la importacion CSV (Hito 4); las variantes (x3, x5, tamanos) son productos separados.

### Security (Sabora Lite — Hito 1)

- Autenticacion API con Laravel Sanctum (token Bearer); se elimina el header inseguro `X-User-Id`. `X-Tenant-Id` solo aplica a `super_admin`.
- Limite de intentos (5/min) en login web y API.
- Aislamiento por tenant a prueba de fallos: sin tenant activo las consultas no devuelven filas; el tenant se fija antes del route model binding; `ensureTenantAccess` compara contra el tenant activo. Reglas `exists` de FormRequests y controladores limitadas al tenant (`TenantRules`). `User` deja de usar el scope global.
- Sucursal operativa centralizada en `BranchContext` (reemplaza `Branch::query()->value('id')`).
- Pedidos: apertura bajo bloqueo de mesa y restriccion UNIQUE `orders.active_table_key`; items bajo bloqueo del pedido y validacion de sucursal.
- Cobros: bloqueo del pedido, total recalculado dentro de la transaccion, monto obligatoriamente igual al total, restriccion UNIQUE `payments.active_order_key`.
- Auditoria ampliada (`branch_id`, IP, user agent, antes/despues) con tenant tomado del contexto.
- Seeder dividido: `RolesAndPermissionsSeeder` (siempre) y `DemoSeeder` (solo local/testing; bloqueado en produccion). Nuevo comando `sabora:create-owner`.
- Zona horaria `America/Bogota`; `APP_DEBUG=false` por defecto en `.env.example`.
- `PaymentMethod`/`TableStatus` centralizados en validaciones (`Rule::enum`).
- `database/database.sqlite` deja de versionarse (`.gitignore`).

### Changed

- Historial de Git reescrito para eliminar `database/database.sqlite` (hashes `main` y `feature/sabora-lite` nuevos).

### Removed

- Vistas huerfanas de otro proyecto (Breeze, billing, projects, tasks, timer, etc.) y capturas `reference/`.

### Tests

- 23 pruebas (antes 4): regresion de seguridad, aislamiento de tenant, integridad de pedidos/pagos y comando de propietario. `tests/Unit` y `APP_KEY` de pruebas agregados para que `vendor/bin/phpunit` corra.

### Added

- Base documental inicial en raiz (`README`, `AGENTS`, `CONTRIBUTING`, `SECURITY`, `CODE_OF_CONDUCT`, `LICENSE`).
- Estructura `.ia/` para prompts, playbooks, contexto, plantillas y reportes.
- Base Laravel 12 para Sabora MVP.
- Esquema de datos MVP multi-tenant con `tenant_id` en entidades de negocio e indices compuestos.
- IAM con roles `SuperAdmin`, `TenantAdmin`, `TeamMember` y permisos explicitos por accion.
- Servicios de dominio DRY (`CustomerService`, `ReservationService`, `TableService`, `ProductCatalogService`, `OrderService`, `PaymentService`, `LoyaltyService`, `CampaignService`, `KpiService`, `ConsentService`).
- Endpoints API MVP para clientes, reservas, waitlist, mesas, productos, pedidos, pagos, campañas, consentimientos, segmentacion y dashboard KPI.
- Adapter `WhatsAppGateway` y jobs programables para automatizaciones MVP (cumpleanos, reactivacion, post-visita NPS).
- Seeder demo con 1 tenant activo, usuarios de prueba, 5 mesas, 10 productos y 10 clientes.
- Pruebas feature para flujo `pedido -> pago -> KPI`, autorizacion de cobro y aislamiento por tenant.
- Migracion de `sessions` para soportar `SESSION_DRIVER=database` y evitar errores de tabla faltante en SQLite.
- UI web inicial del MVP con login por sesion, dashboard y modulos de clientes, mesas, productos y POS.
- Refactor visual de la UI web para alinear look & feel con referencias entregadas (`/reference`): sidebar operativo, tarjetas y login split-screen.
- Ajuste integral de interfaces Sabora para aproximar cada pantalla activa al set de layouts en `/reference` (dashboard, customers, products, tables, POS y login), conservando flujos existentes de creacion, actualizacion, cobro y filtros.
- Actualizacion de tema visual en UI Sabora a paleta dark operativa: base `#1A1A1A/#1C1C1C/#262626`, textos `#F5F5F5/#ABABAB`, primario `#F6B100` y estados `#025CCA/#02CA3A/#BE3E3F`.
- Reajuste de UI para priorizar layout de referencia en POS (selector de mesas y workspace de orden con panel lateral) manteniendo tema claro tipo mockup, sin forzar la paleta dark previa.
- Rediseño de `Menu & Products` para acercarlo al layout de referencia: listado de tarjetas horizontales, CTA superior `Add Item` y modal de creacion `New Product` con switch `Active on Menu`.
- Nuevo modulo web `Team Members` en `app/users` con layout de referencia: cards de usuarios, seccion `Administration` en sidebar, modal `New Team Member` y flujo real de creacion por tenant con asignacion de rol (`Admin`/`Team Member`) bajo permiso `manage_users`.
- Rediseño de `Customers` para alinearlo al layout de referencia: cards horizontales, CTA `Add Customer`, modal `New Customer` y captura minima (`Name` + `Phone optional`) manteniendo flujo de alta y tenant/branch.
- Rediseño del cobro en POS con modal `Complete Payment` sobre el workspace de orden, mostrando `Amount Due` y acciones directas por metodo (`Efectivo` y `Nequi`) conectadas al endpoint de cobro existente.
- Nuevo catalogo seed de menu por categorias: se crea tabla `categories`, se agrega `products.category_id` y `products.description`, y se incorpora `ProductCategorySeeder` con 50 productos distribuidos en 10 categorias (Burritos, Tacos, Quesadillas, Bebidas, etc.).
- Reorganizacion del layout interno de mesa en POS para acercarlo al reference tipo CosyPOS: grid de categorias, tablero de items con contador, panel derecho compacto con resumen de orden, selector de metodo de pago y CTA `Place Order`.
- Rediseño de `Orders` (vista general sin mesa seleccionada) con layout tipo `Order Management`: KPIs superiores, progreso diario, tablero de ordenes activas con tarjetas y acceso rapido para crear/abrir orden por mesa.
- Rediseño de `Dashboard` hacia layout operativo de referencia: buscador superior, tarjetas KPI con tendencia diaria y modulo `Live Order Tracking` con filtros (`today/week/all`), estado, prioridad, alertas y links a detalle de orden por mesa.
- Ajuste de `Tables Map` para reflejar el layout de referencia: boton superior `Add Table`, tarjetas de mesa por estado (libre/ocupada/limpieza) y modal centrado `New Table` con overlay.
- Ajuste del POS por mesa (`app/orders?table=`): primera vista por categorias (sin lista de productos), filtrado de productos al seleccionar categoria, eliminacion del bloque de mesas al final y panel derecho con CTA siempre visible sin scroll de pagina.
- Ajuste de notificaciones UI (`flash`) a formato toast flotante fijo para evitar que mensajes de estado/error empujen el layout de las pantallas operativas.
- Cambio de tema global a dark permanente en interfaz web (layout principal y login), usando tokens base oscuros para fondo/superficies/texto en todos los modulos.
- Correccion en seleccion de orden por mesa en POS web: al volver a una mesa se muestra la orden activa mas reciente (no una anterior), con prueba de regresion para ese escenario.
- Reincorporacion del bloque de mesas al final de la vista de orden por mesa para cambiar rapidamente entre mesas y consultar su estado (`Free`/`Occupied`).
- Activacion de timer en vivo para tarjetas de `Active Order`: tiempo de trabajo y anillo de progreso se actualizan cada segundo en cliente usando `opened_at`.
- Traduccion integral de la interfaz web al español (layout, dashboard, POS/ordenes, clientes, productos, mesas, usuarios y login), incluyendo etiquetas, botones, estados y textos de ayuda.

### Fixed

- Correccion de paginacion en modulos web Sabora (`Productos` y `Clientes`) para evitar controles descuadrados al usar el layout custom sin clases Tailwind utilitarias.
- Incorporacion de traducciones base de paginacion en `lang/es/pagination.php` y `lang/en/pagination.php` para evitar claves sin resolver (`pagination.previous` / `pagination.next`).

## [0.1.0] - 2026-02-24

### Added

- Documento de arquitectura inicial en `ARCHITECTURE.md`.
