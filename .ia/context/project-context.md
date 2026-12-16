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
- Pendiente: reescritura de historial Git para quitar `database/database.sqlite` (autorizada, sin ejecutar aun), `composer audit` (128 avisos en 16 paquetes).
