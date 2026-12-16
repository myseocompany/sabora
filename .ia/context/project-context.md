# Project Context

## Producto

Sabora es un SaaS para restaurantes pequenos que conecta CRM, operacion y POS, con engagement por WhatsApp.

## Fuente de verdad

- Arquitectura funcional y tecnica: `ARCHITECTURE.md`.

## Reglas base

1. DRY en reglas y calculos.
2. Multi-tenant por defecto (`tenant_id`).
3. Permisos explicitos por rol/accion.
4. Auditoria y trazabilidad en eventos criticos.

## Decisiones activas (2026-12-16, Sabora Lite)

- Autenticacion API: Sanctum. Importacion de productos: solo CSV. Un solo restaurante y una sola sucursal.
- Jornada: 17:00-22:00 (Colombia); el cierre se basa en sesion de caja, corte de dia operativo 04:00.
- Plan completo: `.ia/reports/sabora-lite-implementation-plan.md`. Hito 1 (seguridad) implementado en `feature/sabora-lite`.
- Hitos 1 y 2 implementados en `feature/sabora-lite` (PR #1). Historial Git reescrito sin `database/database.sqlite`. Pendiente: `composer audit` (128 avisos en 16 paquetes).
- **Sabora queda congelado como prototipo de referencia (2026-12-16)**: el POS se porta a `velo_wa` (AriCRM) detras de un flag por tenant. No se implementan aqui los Hitos 3 y 4. Ver `.ia/reports/handover-velo-wa.md` y `.ia/reports/velo-wa-port-audit.md`.
