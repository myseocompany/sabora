# Arquitectura DRY - CRM + POS SaaS para Restaurantes Pequeños

## 1) Objetivo del sistema
Construir un SaaS multi-tenant para restaurantes casuales pequeños que aumente ventas y retención, conectando:

- CRM (clientes, segmentación, campañas, automatizaciones).
- Operación (reservas, lista de espera, mesas).
- POS básico (maestro de productos, toma de pedidos, cierre de cuenta, pago).
- Analítica (retención, CLTV, gasto promedio, tiempo de mesa, tiempo a primera respuesta en WhatsApp).

## 2) Principios de arquitectura (DRY-first)

### Principios base
- **DRY (Don’t Repeat Yourself):** una sola fuente de verdad para reglas, catálogos, validaciones y cálculos.
- **Modularidad:** separar dominios por contexto de negocio.
- **Tenant-by-default:** toda operación se filtra por `tenant_id`.
- **Permisos explícitos:** control granular por rol y acción.
- **Auditabilidad:** cambios y eventos críticos trazables.

### Reglas DRY obligatorias
- Catálogos centrales (estados, métodos de pago, tipos de evento) en `Enums`.
- Cálculos compartidos en servicios de dominio (no duplicar en controladores/Livewire/Jobs).
- Validaciones reutilizables con `FormRequests` y reglas custom.
- Automatizaciones y campañas con plantillas reusables.
- Métricas derivadas desde una capa de consultas/reportes única.

## 3) Alcance funcional

### MVP (entrega inmediata)
- Arquitectura **SaaS-ready multi-tenant** con roles (aislamiento por `tenant_id`):
  - `SuperAdmin`
  - `TenantAdmin`
  - `TeamMember`
- Operación inicial MVP: **1 tenant activo** (restaurante inicial con sus sucursales).
- Gestión de clientes:
  - Nombre, teléfono, WhatsApp, gustos, alergias, cumpleaños, historial.
  - Atribución: `first_touch`, `last_touch`.
- Reservas y lista de espera.
- Gestión de mesas (estado y capacidad).
- Maestro de productos:
  - Productos por sucursal (sin tabla puente en MVP).
  - Precio único por producto.
  - Estado activo/inactivo.
- Toma de pedidos por mesa.
- Cierre de cuenta y pagos (`efectivo`, `nequi`).
- Automatizaciones WhatsApp:
  - Cumpleaños.
  - Reactivación.
  - Post-visita (NPS).
- Segmentación:
  - Frecuencia.
  - CLTV.
  - Favoritos.
  - Zona geográfica.
- Dashboard KPI:
  - Retención.
  - Gasto promedio.
  - Tiempo promedio de mesa.
  - Tiempo a primera respuesta WhatsApp.

### Fuera de MVP (Fase 2)
- Integración nativa Meta Ads y Google Ads.
- Facturación electrónica.
- Split bill.
- Impuestos/propina configurable.
- Loyalty avanzado por niveles.

## 4) Arquitectura por capas

### 4.1 Capa de presentación
- **Blade + CSS propio** (`resources/views/sabora/*`); Filament/Livewire no estan instalados (decision vigente: mantener Blade + Alpine). Backoffice:
  - Gestión de tenants, sucursales, usuarios, clientes, mesas, productos, reservas, pedidos, pagos, campañas.
- **Tailwind CSS** para UI consistente.
- Enfoque SSR con Alpine.js para interacciones puntuales.

### 4.2 Capa de aplicación
- `Controllers / Livewire / Filament Resources` delegan toda lógica de negocio a servicios.
- `FormRequest` para validación centralizada.
- `Policies` + `Gates` para autorización por rol/permisos.

### 4.3 Capa de dominio
Servicios de dominio desacoplados por contexto:

- `CustomerService`
- `ReservationService`
- `TableService`
- `ProductCatalogService`
- `OrderService`
- `PaymentService`
- `LoyaltyService`
- `CampaignService`
- `KpiService`
- `ConsentService`

Cada servicio expone casos de uso claros y reutilizables.

### 4.4 Capa de infraestructura
- Persistencia en MySQL/MariaDB.
- Jobs/colas para automatizaciones y mensajes.
- Integración WhatsApp Cloud API (adaptador dedicado).
- Scheduler de Laravel para procesos recurrentes.

## 5) Bounded Contexts (DDD-lite)

### 5.1 IAM / Tenancy
- Tenants, sucursales, usuarios, roles, permisos.
- Scope de datos por tenant y sucursal.

### 5.2 CRM
- Perfil de cliente, historial, preferencias, fuentes de adquisición.
- Segmentación y audiencias.

### 5.3 Operación de salón
- Reservas, lista de espera, mesas, tiempos de ocupación.
- Estados de mesa: `libre`, `reservada`, `ocupada`, `limpieza`.

### 5.4 POS básico
- Maestro de productos, pedidos, ítems, cierre de cuenta, pagos.

### 5.5 Engagement
- Plantillas, campañas, automatizaciones, NPS.

### 5.6 Analytics
- KPIs operativos y comerciales.
- Reportes por tenant/sucursal/rango de fechas.

## 6) Modelo de datos (fuente única de verdad)

### Entidades principales
- `tenants`
- `branches`
- `users`
- `roles`
- `permissions`
- `role_permission`
- `user_role`
- `customers`
- `customer_preferences`
- `consents`
- `visits`
- `reservations`
- `waitlist_entries`
- `tables`
- `products`
- `orders`
- `order_items`
- `payments`
- `conversations`
- `messages`
- `campaigns`
- `campaign_events`
- `segments`
- `segment_members`
- `loyalty_accounts`
- `points_ledger`
- `rewards`
- `nps_surveys`
- `nps_responses`
- `audit_logs`

### Reglas transversales de datos
- Todas las tablas de negocio incluyen `tenant_id`.
- Índices compuestos por uso: `(tenant_id, created_at)`, `(tenant_id, branch_id)`.
- En MVP simplificado, `products` incluye `branch_id` y `price` directo.
- Soft deletes en entidades críticas de negocio.
- UUID opcional externo + autoincrement interno para rendimiento.

## 7) Reglas de negocio críticas

### Pedidos y pagos
- Un pedido pasa por: `nuevo -> en_preparacion -> servido -> cerrado`.
- Solo roles con permiso `can_charge_order` cierran cuenta.
- Métodos de pago MVP: `efectivo`, `nequi`.
- Al cerrar cuenta:
  - Se registra pago.
  - Se actualiza historial de visita.
  - Se recalcula CLTV.

### Maestro de productos y mesas
- Solo productos `activos` pueden agregarse a pedidos nuevos.
- El precio aplicado al `order_item` se congela al momento de agregar el producto.
- Precio efectivo del producto: `products.price` (producto definido por sucursal).
- Una mesa solo puede tener una visita/pedido activo a la vez.
- Al cerrar cuenta, la mesa transiciona a `limpieza` y luego a `libre`.

### Reservas
- Reserva puede convertirse en visita activa.
- Lista de espera con prioridad temporal.

### WhatsApp
- Se registra timestamp de primer mensaje entrante y primera respuesta saliente.
- KPI `first_response_time` calculado por conversación.

### NPS
- Post-visita se dispara por job programado.
- Respuesta NPS enlazada a visita/cliente/sucursal.

## 8) Integraciones

### WhatsApp (MVP)
- Adaptador `WhatsAppGateway` con métodos:
  - `sendTemplate()`
  - `sendText()`
  - `parseWebhook()`
- Webhook con validación de firma.
- Reintentos en cola con backoff.

### Ads (Fase 2)
- Ingesta de UTM + conectores Meta/Google.
- Atribución asistida con reglas configurables.

## 9) Seguridad y cumplimiento (Habeas Data Colombia)
- Consentimiento explícito por canal/finalidad.
- Registro de revocatoria y supresión.
- Exportación de datos del titular.
- Minimización de datos y retención definida.
- Cifrado en tránsito (TLS) y secreto en repositorio prohibido.
- Auditoría de accesos a datos sensibles.

## 10) Observabilidad y operación
- Logs estructurados por contexto (`tenant_id`, `branch_id`, `request_id`).
- Métricas de jobs: encolado, éxito, fallo, reintento.
- Alertas mínimas:
  - Fallos de envío WhatsApp.
  - Jobs críticos caídos.
  - Latencia alta en dashboard KPI.

## 11) Estrategia DRY de código (Laravel + Filament)

### Estructura sugerida
```text
app/
  Domain/
    Customer/
    Reservation/
    Table/
    Product/
    Order/
    Payment/
    Loyalty/
    Campaign/
    Analytics/
  Services/
  Enums/
  Policies/
  Actions/
  DTOs/
  Support/
    Tenancy/
    Money/
    Metrics/
```

### Convenciones DRY
- `Enums` para estados y tipos (evitar strings repetidos).
- `Actions` para casos de uso atómicos (reusables en HTTP, Jobs y Commands).
- `DTOs` para contratos internos estables.
- `Query Objects` para KPIs (evitar SQL duplicado).
- `Traits` solo para comportamiento realmente transversal.
- `Config` central para umbrales (ej: días de reactivación).

## 12) Flujos clave (resumen)

### Flujo 1: Cliente + visita + CLTV
1. Mesero registra cliente.
2. Crea pedido y cierra cuenta.
3. Sistema persiste pago y visita.
4. `LoyaltyService` y `KpiService` actualizan métricas.

### Flujo 2: NPS post-visita
1. Scheduler detecta visitas cerradas elegibles.
2. Job envía encuesta por WhatsApp.
3. Cliente responde.
4. Dashboard actualiza NPS y segmentación.

### Flujo 3: Reactivación
1. Segmentador identifica inactivos (X días).
2. Campaign job envía plantilla WhatsApp.
3. Conversión se atribuye a campaña.

## 13) Rendimiento y escalabilidad inicial
- Cache de consultas de dashboard por tenant/rango corto.
- Paginación obligatoria en listados grandes.
- Jobs asíncronos para tareas de mensajería y campañas.
- Prepared indexes para tablas de eventos (`messages`, `campaign_events`, `visits`).

## 14) Plan técnico por fases

### Fase MVP (24 horas)
- Esquema base de tenancy + IAM.
- CRUD esencial de clientes, reservas, pedidos, pagos.
- Automatizaciones mínimas (cumpleaños/reactivación/NPS).
- Dashboard con 4 KPIs clave.
- Un solo tenant operando en producción (sin self-service SaaS).

### Fase 1 (1-2 semanas)
- Hardening de seguridad y auditoría.
- Mejoras de segmentación y loyalty.
- Mejoras UX de operación.
- Habilitar onboarding de múltiples tenants (si aplica negocio).

### Fase 2
- Integraciones Ads completas.
- Facturación y capacidades POS avanzadas.

## 15) Criterios de calidad
- Tests mínimos:
  - Unit: servicios de dominio y reglas de cálculo.
  - Feature: flujos completos (pedido->pago->KPI).
  - Policy: permisos por rol.
- Definition of Done:
  - Caso de uso funcional + test + logging + autorización + documentación.

## 16) Checklist DRY antes de merge
- ¿Existe lógica repetida en controladores/recursos/jobs?
- ¿Los estados/métodos están centralizados en enums?
- ¿Las validaciones viven en requests/reglas comunes?
- ¿Los KPIs usan query objects reutilizables?
- ¿Se evita duplicar SQL y reglas de negocio?

---

## Decisiones explícitas del proyecto (actual)
- Stack: Laravel + Filament + Tailwind.
- Estrategia MVP: **single-tenant operativo** con arquitectura **SaaS-ready**.
- Canal principal de comunicación: WhatsApp.
- Web only.
- Pagos MVP: efectivo y nequi.
- Sin split bill, sin impuestos/propina, sin facturación electrónica en MVP.
- Permiso de cobro configurable por rol.
- Fuera de MVP SaaS: billing, planes, autosignup, onboarding automático y subdominios por tenant.

## Seguridad e integridad (vigente desde Sabora Lite Hito 1)
- API: Sanctum (Bearer). Web: sesion. Ningun header identifica usuarios.
- Tenancy fail-closed: `SetTenantContext` activa modo estricto; `BelongsToTenant` devuelve vacio si no hay tenant. Jobs/comandos fijan el tenant explicitamente.
- Unicidad en BD: `orders.active_table_key` (un pedido abierto por mesa) y `payments.active_order_key` (un pago vigente por pedido); los servicios ademas bloquean filas (`lockForUpdate`) dentro de transacciones.
- Zona horaria de negocio: `America/Bogota`; fechas se almacenan en la zona de la aplicacion.

## Pedidos, comandas y cocina (Sabora Lite Hito 2)
- `orders.type`: `mesa | domicilio | llevar`. Solo `mesa` exige mesa y esta limitada a un pedido activo (`active_table_key`).
- Tres estados independientes: preparacion (`kitchen_tickets.status`), entrega (`orders.delivery_status`, solo no-mesa) y pago (`orders.payment_status`). `orders.status` es legado (cierre/mesa).
- `OrderService` es el unico lugar donde se calcula el total (`recalculateTotal`: items vigentes + envio). `KitchenService` crea comandas solo con items sin enviar y valida transiciones (`KitchenStatus::next`).
- KDS: `GET /app/kitchen/feed?v=<version>` devuelve `changed:false` si nada cambio; el cliente hace polling (5 s) y no usa WebSockets.
- Roles: `mesero`, `cocina`, `cajero` (ver `RolesAndPermissionsSeeder`, unica fuente de roles/permisos).
