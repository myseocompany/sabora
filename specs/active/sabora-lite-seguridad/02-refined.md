---
slug: sabora-lite-seguridad
refined_at: 2026-12-16
---

# Refined User Story

## Actor
- Ejecutan: mesero, cajero, propietario y SuperAdmin de la plataforma, vía web (sesión) o API (token).
- Se benefician: el propietario (dinero y datos protegidos) y el restaurante (sin cobros/pedidos duplicados); la plataforma (aislamiento entre restaurantes).

## Valor
Hoy cualquiera con acceso a la API controla todo con `X-User-Id: 1`; un doble toque puede cobrar dos veces o abrir dos pedidos en una mesa; el seeder deja un SuperAdmin con contraseña conocida y la base SQLite con hashes está en Git. Sin esto, registrar la operación real del restaurante en Sabora es un riesgo financiero y de privacidad.

## Criterios de aceptación

- **AC1** — Given una petición a `/api/*` con `X-User-Id` válido y sin token, When se invoca cualquier endpoint protegido, Then responde 401.
- **AC2** — Given credenciales válidas, When `POST /api/login`, Then devuelve un token Bearer que autentica `/api/me`; con credenciales inválidas responde 401.
- **AC3** — Given 5 intentos de login fallidos en un minuto, When ocurre un sexto, Then responde 429 (API y web).
- **AC4** — Given un usuario del tenant A, When referencia mesa, cliente, producto o sucursal del tenant B (crear pedido, agregar ítem), Then recibe 422; When consulta/agrega/cobra un pedido del tenant B, Then recibe 404.
- **AC5** — Given un usuario no SuperAdmin, When envía `X-Tenant-Id` de otro tenant, Then se ignora y solo ve datos de su tenant.
- **AC6** — Given un SuperAdmin sin tenant seleccionado, When lista datos de negocio, Then obtiene resultados vacíos; con `X-Tenant-Id` ve solo ese tenant.
- **AC7** — Given una mesa con pedido abierto, When se intenta abrir otro, Then responde 422 y existe un solo pedido; además la base de datos rechaza (UNIQUE) un segundo pedido activo aunque el código se omita.
- **AC8** — Given un pedido pagado, When se cobra de nuevo, Then responde 422 y existe un solo pago; la base de datos rechaza un segundo pago vigente del mismo pedido.
- **AC9** — Given un pedido con ítems, When se cobra, Then el monto del pago es igual al total recalculado de los ítems; un monto distinto responde 422; un `orders.total` desfasado se corrige al cobrar.
- **AC10** — Given un pedido pagado o un producto inactivo, When se agrega un ítem, Then responde 422.
- **AC11** — Given un cobro exitoso, When se consulta `audit_logs`, Then existe `payment.charged` con tenant, usuario, sucursal y monto.
- **AC12** — Given entorno `production`, When se ejecuta `DatabaseSeeder`, Then no se crean usuarios demo (los roles sí existen); `sabora:create-owner` crea tenant, sucursal y propietario con contraseña ≥12 caracteres.
- **AC13** — Given la configuración, When se lee `app.timezone`, Then es `America/Bogota`.
- **AC14** — Given el repositorio, When se listan archivos versionados, Then `database/database.sqlite` no está y está ignorado.
- **AC15** — Given `vendor/bin/phpunit`, When corre en un checkout limpio con solo `composer install`, Then pasa completo.

## Requisitos no funcionales

- **Performance**: sin cambio perceptible; bloqueos de fila de corta duración.
- **Seguridad**: Sanctum para API, sesión para web, throttle de login, fallo cerrado ante ausencia de tenant, `APP_DEBUG=false` por defecto, sin credenciales demo en producción.
- **Multi-tenancy**: `tenant_id` filtrado por scope global y por reglas de validación; modo estricto por petición.
- **Tenant y permisos**: se conserva `permission:` por ruta; ninguna autorización se asume por rol sin permiso.
- **Observabilidad**: `audit_logs` con tenant, sucursal, usuario, IP, user agent y antes/después; warnings en migración para datos duplicados históricos.
- **i18n / accesibilidad**: mensajes de error en español.
- **Compatibilidad**: SQLite y MySQL/MariaDB; migraciones aditivas y reversibles.

## Supuestos

- [CONFIRMAR] No hay datos reales en producción; los timestamps existentes en UTC no requieren conversión al pasar a `America/Bogota`.
- [CONFIRMAR] Los clientes de la API (si existen) pueden migrar de `X-User-Id` a token Bearer; no hay integraciones externas activas que dependan del header.
- [CONFIRMAR] El repositorio puede compartirse con terceros: el historial conserva `database.sqlite` hasta reescribirlo; se requiere confirmar remoto y momento del force-push.
- [CONFIRMAR] Un cobro completo por pedido (sin pagos divididos) es suficiente para el MVP.
- [CONFIRMAR] Una sola sucursal por tenant; el aislamiento por sucursal en backend se limita a validar sucursal del recurso.
- [CONFIRMAR] Las 128 vulnerabilidades reportadas por `composer audit` se tratan en un feature aparte.

## Riesgos

- **Blast radius**: autenticación, pedidos y cobros: son el núcleo operativo; un error bloquearía la operación.
- **Reversibilidad**: código revertible por Git; migraciones con `down()`. La reescritura de historial Git NO es reversible para quienes ya clonaron.
- **Dependencias externas**: `laravel/sanctum` (nueva dependencia); decisión de force-push a un remoto compartido.
- **Impacto en tenants activos**: clientes de API con `X-User-Id` dejan de funcionar; pedidos activos duplicados preexistentes quedan sin llave única y requieren resolución manual (aviso en logs).
- **Pruebas**: SQLite no reproduce carreras reales; la concurrencia solo se valida por restricciones únicas.

## Fuera de alcance

- Roles mesero/cocina/cajero, comandas, KDS, caja, gastos, importación y dashboard (Hitos 2–4).
- Separación de estado de cocina vs. cuenta de `orders.status`.
- Pagos mixtos/divididos, anulaciones, cambio en efectivo.
- Actualización de dependencias por avisos de seguridad.
- Aislamiento por sucursal multi-sucursal con scopes globales.
