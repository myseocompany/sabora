---
slug: sabora-lite-seguridad
title: Sabora Lite Hito 1 — Seguridad e integridad (P0)
status: proposed
created: 2026-12-16
author: myseocompany
---

# User Story (raw)

Como propietario de un restaurante pequeño, quiero que Sabora sea seguro y no permita cobros ni pedidos duplicados ni acceso a datos de otros restaurantes, para poder confiarle la operación diaria real.

## Contexto crudo

(Registro retroactivo: el código ya está implementado en `feature/sabora-lite` y se pasa por SPECBOOT para trazabilidad.) Texto original del requerimiento P0:

- Sustituir la autenticación insegura mediante X-User-Id por autenticación verificable, utilizando sesiones web o Laravel Sanctum según corresponda.
- Garantizar aislamiento por tenant y sucursal.
- Validar pertenencia de productos, mesas, pedidos y clientes al tenant correspondiente.
- Evitar pedidos activos duplicados por mesa.
- Evitar cobros duplicados mediante transacciones, bloqueos y restricciones de base de datos.
- Garantizar consistencia entre el total del pedido y los pagos registrados.
- Revisar condiciones de concurrencia.
- Mantener auditoría de operaciones sensibles.
- Deshabilitar credenciales de demostración en producción.
- Revisar exposición de datos y archivos sensibles en Git.
- Agregar pruebas de seguridad y regresión.

Decisiones del usuario (2026-12-16): Sanctum; solo CSV; borrar vistas huérfanas; autoriza reescribir historial Git; jornada 17:00–22:00 Colombia; una sola sucursal.

## Enlaces

- Plan: `.ia/reports/sabora-lite-implementation-plan.md` (§5, bloque P0 + Fase 0)
- Personas involucradas: propietario del restaurante (Colombia), equipo MySEO
