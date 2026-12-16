---
slug: sabora-lite-piso-cocina
verified_at: 2026-12-16
---

# Testing Report

| Verificador | Comando | Resultado | Notas |
|---|---|---|---|
| Tests | `vendor/bin/phpunit` | PASS | 41 tests, 203 aserciones |
| Tests (MySQL 8) | `DB_CONNECTION=mysql … vendor/bin/phpunit` | PASS | 41 tests, 203 aserciones |
| Concurrencia real | `tests/Concurrency/run.sh 8` | PASS | 1 pedido por mesa, 1 comanda y 1 pago con 8 procesos |
| Estilo PHP | `vendor/bin/pint --test` (archivos modificados) | PASS | 68 archivos |

> No hay verificador de lint ni typecheck frontend: ver «Deuda declarada» en `SPECBOOT.md`.
> Precondición de `/verify` no cumplida al pie de la letra: rama `feature/sabora-lite` (no `feature/<slug>`) y estado `proposed` (no `applied`); se ejecutó igualmente por pedido del usuario antes del commit.

## Cobertura de AC

- [x] AC1 — `OrderTypesTest::test_takeaway_and_delivery_orders_do_not_need_a_table_or_registered_customer`, `test_required_data_per_type_is_validated`
- [x] AC2 — `OrderTypesTest::test_many_orders_without_table_coexist_but_a_table_keeps_a_single_active_order`
- [x] AC3 — `OrderTypesTest::test_delivery_total_includes_fee_and_payment_matches_it`
- [x] AC4 — `KitchenTest::test_send_creates_a_ticket_with_only_unsent_items_and_cannot_be_repeated`
- [x] AC5 — `KitchenTest::test_ticket_status_flow_is_ordered_idempotent_and_independent_of_payment`, `RolesAccessTest::test_kitchen_cannot_create_orders_or_charge...`
- [x] AC6 — `KitchenTest::...independent_of_payment`, `OrderTypesTest::test_delivery_status_flow_is_independent...`
- [x] AC7 — `OrderTypesTest::test_cancelled_item_keeps_trace_and_is_excluded_from_total`, `KitchenTest::test_cancelled_item_appears_struck_in_kitchen_feed`
- [x] AC8 — `RolesAccessTest::test_kitchen_cannot_create_orders_or_charge_and_waiter_cannot_change_kitchen_state`
- [x] AC9 — `KitchenTest::test_feed_only_returns_open_tickets...`, `RolesAccessTest::test_kitchen_feed_endpoint_is_tenant_scoped_and_returns_unchanged_marker`
- [~] AC10 — solo marcadores en HTML (`test_pwa_manifest_and_kitchen_screen_expose_the_expected_features`); el comportamiento del JS (sonido, cronómetro, reconexión) NO tiene prueba automatizada
- [x] AC11 — mismo test (manifest `standalone`)
- [x] AC12 — `RolesAccessTest::test_each_role_lands_on_its_own_screen...`

## No verificado
- Comportamiento visual y del JS en navegador real (iMac/portátil antiguos, celular): requiere prueba manual (README).
