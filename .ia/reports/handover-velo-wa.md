# Handover: portar el POS de Sabora a `velo_wa` (AriCRM)

- Fecha: 2026-12-16
- Origen: worktree `/Users/nicolasnavarrorincon/orca/workspaces/sabora/ropefish` (rama `feature/sabora-lite`, PR #1 de `myseocompany/sabora`)
- Destino: `/Volumes/ExternoMS/projects/velo_wa`
- Para: la sesión que continúe el trabajo en `velo_wa`

## Decisión tomada

Sabora es la versión para restaurantes del CRM y `velo_wa` ya tiene menú, precios, domicilios, WhatsApp, lealtad y reservas. El POS se construye **en `velo_wa`**, detrás de un flag por tenant. La fecha del piloto **no es restricción**.

**Sabora queda congelado** como prototipo de referencia: no se le agregan funciones (ni Hito 3 ni Hito 4). Sus reglas y pruebas son la especificación de lo que se porta.

## Qué leer primero

1. `.ia/reports/velo-wa-port-audit.md` (en este worktree): qué existe en `velo_wa`, qué falta, fases V0–V7 y estimación (≈ 215 h, ±30 %).
2. `specs/active/sabora-lite-seguridad/02-refined.md` y `specs/active/sabora-lite-piso-cocina/02-refined.md`: criterios de aceptación ya probados.
3. Código de referencia en este worktree:
   - `app/Domain/Order/OrderService.php`: abrir pedido por modalidad, agregar y cancelar ítems, total recalculado bajo bloqueo.
   - `app/Domain/Payment/PaymentService.php`: un pago por pedido, monto = total.
   - `app/Domain/Kitchen/KitchenService.php`: comandas incrementales, envío idempotente, transiciones, feed con versión.
   - `database/migrations/2026_12_16_140000_*` y `2026_12_16_150000_*`: llaves únicas (`active_table_key`, `active_order_key`) y tabla `kitchen_tickets`.
   - `resources/views/sabora/kitchen.blade.php`: diseño de la pantalla de cocina (alto contraste, cronómetro, sonido, reconexión).
   - `tests/Feature/` (41 pruebas) y `tests/Concurrency/run.sh` (carreras reales con procesos simultáneos).
4. En `velo_wa`: su `CLAUDE.md`, `AGENTS.md` y `SPECBOOT.md`; luego `app/Services/Orders/OrderCreator.php`, `OrderStateMachine.php`, `app/Services/Pricing/`, el tablero `resources/js/Pages/Orders/` y `app/Enums/UserRole.php`.

## Qué se lleva y qué no

| Se porta (como Actions/Services, en Pest, con UUID) | No se porta |
|---|---|
| Un pedido activo por mesa y un pago por pedido (restricción única + bloqueo de fila) | Vistas Blade |
| Total recalculado bajo bloqueo; monto cobrado = total | Migraciones (enteros, MySQL) |
| Modalidades mesa / domicilio / para llevar | Login por token Sanctum de Sabora |
| Estados separados: preparación (por comanda), entrega y pago | Seeder de roles y permisos |
| Comandas incrementales e idempotentes | Catálogo de productos (se usa `MenuItem` + `MenuItemPriceTier`) |
| Cancelación de ítems con trazabilidad | |
| Roles operativos: mesero, cocina, cajero | |

## Brechas principales en `velo_wa`

- `orders.contact_id` es NOT NULL y `OrderCreator::create` exige una conversación: no hay pedido de mesa ni de mostrador.
- No hay tipo de pedido, ni mesa (candidato: `BookableUnit`), ni forma de agregar líneas a un pedido abierto.
- No hay tabla de pagos; el medio de pago va como texto en notas.
- No hay comandas ni pantalla de cocina (el tablero es un kanban para agentes).
- Roles: solo `owner`, `admin`, `agent`.
- No hay gastos, caja ni cierre diario.

## Riesgos a cuidar

- `velo_wa` está en producción con otros clientes: todo el POS detrás de un flag por tenant (precedente: `daily_menu_enabled`, `public_order_page_enabled`).
- Abrir el modelo de pedidos a "pedidos en local" toca lo que usan el agente de IA, la página pública y las automatizaciones. Es el paso de mayor riesgo de regresión.
- La estimación se hizo sin correr la suite de `velo_wa` ni leer las pantallas React a fondo: afinarla en V0.

## Estado del repo `velo_wa` (visto el 2026-12-16)

- Rama local `feature/rd-station-integration-ui`, 118 commits por delante de `origin`, con cambios sin commitear en 4 archivos.
- **No tocar esa rama ni esos cambios.** Trabajar en un worktree nuevo.
- **Pendiente del usuario**: desde qué rama se parte (¿`origin/main` ya incluye menú, `order_lines` y tarifas de domicilio?).

## Primer cliente: Botanazo

- Gastronomía mexicana, Cl. 10 Nte. #14-65, B/Providencia, Armenia (Quindío). Una sucursal.
- Horario 5 p. m.–10 p. m. (Colombia); la web dice cerrado los miércoles. Día operativo propuesto con corte a las 04:00.
- Mesas, domicilio y para llevar. Tres estaciones: celular (mesero), cocina (portátil o iMac de 4–5 años, navegador), caja. Sin impresora térmica ni hardware nuevo.
- Menú: `database/data/botanazo-menu.csv` (133 filas, 11 categorías, COP), extraído de `botanazo.co/menu.html`. En `velo_wa` las variantes (x3/x5/x10, tamaños, solita/acompañada) deben ir como `MenuItemPriceTier`, no como productos sueltos.
- **Por confirmar con el restaurante**: número y nombres de mesas; costo de domicilio por barrio; medios de pago; si los chilaquiles de "Especiales" y de "Almuerzo" son productos distintos; "Burro" vs "Burro especial"; tildes y descripciones (fueron parafraseadas).

## Fases (detalle en la auditoría)

| Fase | Contenido | Horas |
|---|---|---|
| V0 | Spec SPECBOOT, lectura a fondo, decisión de modelo | 10 |
| V1 | Modelo de datos y flag `pos_enabled` | 18 |
| V2 | Dominio: pedido en local, líneas, cocina, cobro | 26 |
| V3 | Roles mesero, cocina, cajero | 12 |
| V4 | UI React: toma de pedidos, KDS, cobro | 50 |
| V5 | Gastos, caja y cierre diario | 30 |
| V6 | Resultados y exportación | 16 |
| V7 | Pruebas, concurrencia en Postgres, FAQ y docs | 18 |

## Siguiente paso

Fase V0 en `velo_wa`: `/enrich_us` y `/propose` del feature, y **detenerse en el proposal** para aprobación antes de escribir código.

## Prompt para abrir la sesión en `velo_wa`

```
Vamos a portar el POS de restaurante de Sabora a este repo, detrás de un flag por tenant.
Lee /Users/nicolasnavarrorincon/orca/workspaces/sabora/ropefish/.ia/reports/handover-velo-wa.md
y sigue su sección "Qué leer primero". Sabora no se modifica.
Trabaja en un worktree nuevo, sin tocar la rama actual ni sus cambios sin commitear.
Tarea: fase V0. Pasa el feature por SPECBOOT (/enrich_us y /propose), afina la estimación
y detente en el proposal para que lo apruebe.
```

## Cabos sueltos en Sabora

- PR #1 abierto (`feature/sabora-lite` → `main`), sin mergear: decidir si se mergea para conservar el prototipo y luego se archiva el repo.
- Contenedor local `sabora-mysql` (OrbStack, `127.0.0.1:3308`, bases `sabora` y `sabora_test`): se puede detener o borrar cuando ya no haga falta.
- `composer audit` con 128 avisos: sin tratar.
- La pantalla de cocina nunca se probó en un navegador real.
- Historial de Git reescrito (sin `database/database.sqlite`): otros clones deben volver a clonar o hacer `git fetch && git reset --hard origin/main`.
