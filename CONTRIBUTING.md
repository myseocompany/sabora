# Contributing

Gracias por contribuir a Sabora.

## Flujo de trabajo

1. Crear rama desde `main` con prefijo `codex/` (ejemplo: `codex/crm-filters`).
2. Hacer cambios pequenos y enfocados.
3. Ejecutar pruebas y checks aplicables.
4. Actualizar documentacion afectada.
5. Abrir PR con contexto, alcance y riesgos.

## Convenciones

- Preferir commits con estilo Conventional Commits.
- Evitar mezclar refactor + feature + fix en un solo PR.
- Mantener el enfoque DRY y multi-tenant por defecto.

## Checklist antes de PR

- [ ] No hay secretos en el codigo.
- [ ] Se cubren permisos/roles cuando cambia autorizacion.
- [ ] Se actualizo `CHANGELOG.md` si el cambio impacta funcionalidad.
- [ ] Se valido impacto en tenant/sucursal.
