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
