## SPECBOOT — Ciclo SDLC agéntico

Este repositorio adopta SPECBOOT (cortesía LIDR, adaptado) como su ciclo de desarrollo asistido por LLM. Toda feature **no trivial** debe pasar por este ciclo antes de llegar a `main`.

## Flujo

```
USER STORY
  → /enrich_us   → REFINED USER STORY   (specs/active/<slug>/02-refined.md)
  → /propose     → PROPOSAL ARTIFACTS   (specs/active/<slug>/03-proposal.md)
  → /apply       → crea worktree + rama + tests + docs + código base + testing report
     ↺ /verify + /code_review → implement changes  (loop hasta pasar)
  → FEATURE READY
  → /archive + /commit → FEATURE FOR PR → PUBLISHED
```

Cada comando valida el estado previo y avanza el `status` del feature (frontmatter en `01-user-story.md`):

`raw → refined → proposed → applied → ready → archived`

## Cuándo NO aplica (fastpath)

`/fastpath` permite saltarse SPECBOOT solo si **TODAS** estas condiciones son ciertas:

- **<50 líneas** cambiadas
- **Sin cambios de contrato o API pública** (firmas de servicios, endpoints, API Resources, eventos, jobs)
- **Sin nueva dependencia** (`composer.json` y `package.json` intactos)
- **Sin nueva UI visible** (excepción: cambios de copy de ≤1 línea)
- **Sin migración** (`database/migrations/` intacto)

Si cualquiera se cruza → SPECBOOT completo, sin excepciones.

Casos típicos:
- Fix de typo, ajuste de log, mejora de mensaje de error → `/fastpath`
- Bump patch de dependencia → `/fastpath`
- Añadir columna, campo nuevo en formulario, nueva ruta, nuevo evento → **SPECBOOT**
- Refactor de más de 50 líneas → **SPECBOOT** (aunque "no cambie comportamiento")

## Verificadores del repo (usados por `/verify`)

`/verify` corre estos comandos en el orden indicado y solo reporta `PASS` si todos pasan. **Esta lista es el contrato: solo se declara aquí lo que el repo realmente implementa.** Si un verificador no existe, va en «Deuda declarada» abajo, no en la lista.

1. **Tests**: `vendor/bin/phpunit` (opcional contra MySQL: `DB_CONNECTION=mysql DB_PORT=3308 DB_DATABASE=sabora_test … vendor/bin/phpunit`) (o `vendor/bin/phpunit --filter=<slug>` si el spec declara filtro). Requisito: `composer install`; `phpunit.xml` ya define `APP_KEY` y SQLite en memoria.
2. **Estilo PHP**: `vendor/bin/pint --test` sobre los archivos modificados (Laravel Pint está en `require-dev`).

Un feature no sale del loop `/verify + /code_review → implement changes` hasta que pasen los verificadores y `/code_review` no arroje observaciones bloqueantes.

### Deuda declarada

- **Frontend (lint / typecheck / build) — NO existe.** La UI es Blade + CSS propio + Alpine; no hay TypeScript ni eslint. `/verify` no reporta esos pasos (ni `PASS` ni `N/A` silencioso).
- **Concurrencia real**: SQLite en memoria no reproduce carreras. Las pruebas validan restricciones únicas de BD e idempotencia; las carreras reales se verifican con `tests/Concurrency/run.sh` contra MySQL (manual, destructivo: hace `migrate:fresh`). Verificado el 2026-12-16 con 8 procesos simultáneos: 1 pedido por mesa, 1 comanda y 1 pago.
- **Pint**: el código existente no se ha pasado completo por Pint; hasta sanearlo, `/verify` solo exige que los archivos tocados por el feature pasen.

## Convenciones

- **Un worktree por feature**. `/apply` crea `git worktree add <ruta-del-worktree> -b feature/<slug>` desde `origin/main` (en Orca, el worktree lo crea Orca).
- **Nombres de rama**: `feature/<slug>` o `fix/<slug>`. Slug en kebab-case, coincidente con el nombre de la carpeta bajo `specs/active/`.
- **Artefactos versionados**: `specs/active/` y `specs/done/` se commitean con el código. Son el changelog conceptual del repo.
- **PR referencia SPEC**: el cuerpo del PR incluye el link a `specs/done/<slug>/03-proposal.md`.
- **Actualizar proposal durante `/apply`**: si la realidad diverge del plan, editar `03-proposal.md` con una sección `## Cambios respecto al plan original`. No descartar el proposal.
- **Testing report obligatorio**: `04-testing-report.md` documenta qué se probó, resultados de cada verificador y decisiones sobre fallos.

## Estructura de artefactos

```
specs/
├── _templates/            ← plantillas base (no editar en features)
│   ├── 01-user-story.md
│   ├── 02-refined.md
│   ├── 03-proposal.md
│   └── 04-testing-report.md
├── active/<slug>/         ← features en vuelo
│   ├── 01-user-story.md   (status: raw|refined|proposed|applied|ready)
│   ├── 02-refined.md
│   ├── 03-proposal.md
│   └── 04-testing-report.md
└── done/<slug>/           ← features publicadas (post /archive)
```

## Interacción con reglas ya vigentes del repo

- **`AGENTS.md`**: SPECBOOT no reemplaza las reglas de DRY, tenant-by-default, permisos explícitos, trazabilidad en `CHANGELOG.md` y seguridad. Las complementa; los AC del `02-refined.md` deben considerarlas.
- **Documentación**: toda feature actualiza `README.md`, `ARCHITECTURE.md` y `CHANGELOG.md` cuando aplique.
- **Publicaciones a `main`**: `/commit` prepara commit + cuerpo de PR; no hace push ni despliega sin autorización explícita.
- **Plan vigente**: Sabora Lite se desarrolla según `.ia/reports/sabora-lite-implementation-plan.md`; cada hito del plan puede ser un slug SPECBOOT.

## Comandos disponibles

Disponibles como skills de esta sesión (`/enrich_us`, `/propose`, `/apply`, `/verify`, `/code_review`, `/archive`, `/commit`, `/fastpath`):

| Comando | Rol |
|---|---|
| `/enrich_us` | US cruda → refined (AC, no-func, riesgos, supuestos) |
| `/propose` | Refined → proposal técnico (plan, alternativas, impacto, tests) |
| `/apply` | Crea worktree + rama, scaffolding, inicializa testing report |
| `/verify` | Corre verificadores del repo, valida contra AC |
| `/code_review` | Auto-review estructurado o dispara `/ultrareview` |
| `/archive` | Mueve `specs/active/<slug>/` → `specs/done/<slug>/` |
| `/commit` | Redacta commit + body de PR con referencia al SPEC |
| `/fastpath` | Escape valve para cambios triviales — salta a `/commit` |
