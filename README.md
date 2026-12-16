# Sabora MVP

MVP SaaS-ready multi-tenant para restaurantes pequenos, implementado en Laravel 12 con enfoque DRY y `tenant_id` por defecto.

## Incluye en esta version

- Tenancy + IAM: `SuperAdmin`, `TenantAdmin`, `TeamMember` con permisos explicitos.
- CRM: clientes con campos MVP (`first_touch`, `last_touch`, gustos, alergias, cumpleanos, zona y CLTV).
- Operacion: reservas, lista de espera, mesas con estados (`libre`, `reservada`, `ocupada`, `limpieza`).
- POS: productos por sucursal, pedidos por mesa, items con snapshot de precio, cierre y pagos (`efectivo`, `nequi`), con restricciones de BD que impiden pedidos activos duplicados por mesa y cobros duplicados.
- Engagement: campañas y jobs MVP (cumpleanos, reactivacion, post-visita NPS).
- Analytics: endpoint KPI con retencion, gasto promedio, tiempo promedio de mesa y first response time.

## Setup local

```bash
cp .env.example .env
composer dump-autoload
php artisan key:generate
php artisan migrate:fresh --seed
php artisan serve
```

Abrir UI en: `http://127.0.0.1:8000/login`

## Credenciales demo (solo local/testing)

`php artisan db:seed` crea datos y usuarios demo **solo** si `APP_ENV` es `local`/`testing` (o `SABORA_ALLOW_DEMO_SEED=true`, nunca en produccion):

- `superadmin@sabora.test` / `password`
- `admin@sabora.test` / `password`
- `team@sabora.test` / `password`

En produccion, los roles se crean con `php artisan db:seed --force` y el propietario con:

```bash
php artisan sabora:create-owner
```

## Autenticacion

- **Web**: sesion Laravel (`/login`), con limite de 5 intentos por minuto.
- **API** (`/api/*`): Laravel Sanctum. `POST /api/login` devuelve un `token` Bearer; enviarlo como `Authorization: Bearer {token}`. `POST /api/logout` lo revoca.
- `X-Tenant-Id` solo es valido para `super_admin`; los demas usuarios quedan fijados a su tenant.
- Las peticiones HTTP sin tenant activo no devuelven datos (falla cerrado).

## UI incluida

- Login web por sesion (`/login`).
- Dashboard operativo (`/app`).
- Modulos web para POS, mesas, productos y clientes (`/app/*`).
- Navegacion condicionada por permisos del usuario.

## Base de datos local con MySQL (OrbStack / Docker)

SQLite sirve para empezar, pero las carreras reales (doble cobro, doble pedido) solo se prueban con MySQL:

```bash
docker run -d --name sabora-mysql --restart unless-stopped \
  -e MYSQL_ROOT_PASSWORD=<elige-una-clave> -p 127.0.0.1:3308:3306 \
  -v sabora-mysql-data:/var/lib/mysql mysql:8.0
# crear las bases `sabora` y `sabora_test` (utf8mb4_unicode_ci) y en .env:
# DB_CONNECTION=mysql DB_HOST=127.0.0.1 DB_PORT=3308 DB_DATABASE=sabora DB_USERNAME=root DB_PASSWORD=<la-clave>
```

- Pruebas contra MySQL: `DB_CONNECTION=mysql DB_HOST=127.0.0.1 DB_PORT=3308 DB_DATABASE=sabora_test DB_USERNAME=root DB_PASSWORD=<clave> vendor/bin/phpunit`.
- Concurrencia real (destructivo, usa `migrate:fresh`): `DB_HOST=127.0.0.1 DB_PORT=3308 DB_DATABASE=sabora DB_USERNAME=root DB_PASSWORD=<clave> tests/Concurrency/run.sh 8`.

## Operacion por estaciones (piloto)

Todo funciona desde el navegador; no se instala nada. Cada estacion inicia sesion con su propio usuario:

| Estacion | Dispositivo | Usuario (rol) | Pantalla |
|---|---|---|---|
| Pedidos | Celular del restaurante | `mesero` | `/app/orders` |
| Cocina | Portatil/iMac | `cocina` | `/app/kitchen` |
| Caja | Portatil/iMac | `cajero` | `/app/orders` (cobro) |

Opcional: "Agregar a pantalla de inicio" instala Sabora como PWA (manifest incluido).

### Probar en local (celular, cocina y caja)

1. `php artisan migrate:fresh --seed` y `php artisan serve --host=0.0.0.0` (el celular debe estar en la misma red: `http://<IP-del-equipo>:8000`).
2. **Celular** — entrar como `mesero@sabora.test` / `password`: abrir una mesa, o crear un *Domicilio* / *Para llevar*, agregar productos, escribir una observacion en un producto y tocar **Enviar a cocina**.
3. **Cocina** — en otro navegador entrar como `cocina@sabora.test`: aparece la comanda (con sonido si se toco **Activar sonido**); avanzar **Iniciar → Listo → Entregado**. Probar **Pantalla completa** y cortar la red para ver el aviso de conexion.
4. **Celular** — agregar un producto mas y volver a enviar: cocina recibe una comanda *ADICIONAL* solo con lo nuevo.
5. **Caja** — entrar como `cajero@sabora.test`, abrir el pedido y **Cobrar**; en domicilios marcar *Despachado/Entregado*.

(Gastos y cierre de caja llegan con el Hito 3.)

## Pruebas

```bash
vendor/bin/phpunit
```

La zona horaria de la aplicacion es `America/Bogota` (`APP_TIMEZONE`).

## Plan Sabora Lite

Ver `.ia/reports/sabora-lite-implementation-plan.md`.

## Documentacion principal

- `ARCHITECTURE.md`: arquitectura funcional y tecnica.
- `AGENTS.md`: reglas operativas para agentes IA.
- `CHANGELOG.md`: historial de cambios.
- `.ia/context/project-context.md`: contexto activo del proyecto.
