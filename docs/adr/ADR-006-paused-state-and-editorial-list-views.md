# ADR-006 — Estado `paused` con retorno exacto y vistas operativas en `topics:list`

- **Estado:** Aceptada
- **Fecha:** 2026-12-16
- **Amplía:** [ADR-002](ADR-002-editorial-state-machine-fail-closed-guards.md) y [ADR-001](ADR-001-command-as-atom-milpa-operations.md)
- **Relacionada con:** [SDD-001](../sdd/SDD-001-persistencia-estados-y-publicacion-ig.md)

## Contexto y lo que probamos
La máquina de estados editorial solo contemplaba `discarded` (terminal) sin forma de pausar un tema temporalmente, y `topics:list` solo filtraba por un único `status` exacto. Hoy probamos que agregar `TopicStatus::Paused`, las transiciones `pause` y `resume` con conservación de `pausedFrom`, y el parámetro `view` (`published`, `pending`, `ready`, `paused`, `all`) en `topics:list` permite gestionar y consultar todo el pipeline editorial sobre SQLite sin perder el progreso previo al pausar.

## Decisión (en pasado)
1. Agregamos `TopicStatus::Paused` en [TopicStatus.php](../../src/Plugins/PinguinoContentPlugin/Domain/TopicStatus.php#L15) y los campos `pausedFrom` y `pauseReason` en [Topic.php](../../src/Plugins/PinguinoContentPlugin/Domain/Topic.php).
2. Definimos `pause` (desde cualquier estado activo hacia `paused`) y `resume` (desde `paused` validando que `pausedFrom` sea un estado válido, restaurándolo en `TopicService::resume()`) en [TopicStateMachine.php](../../src/Plugins/PinguinoContentPlugin/Domain/TopicStateMachine.php) y [TopicService.php](../../src/Plugins/PinguinoContentPlugin/Service/TopicService.php).
3. Expusimos `topics:pause`, `topics:resume` y el filtro `view` (`published | pending | ready | paused | all`) en [ContentOperations.php](../../src/Plugins/PinguinoContentPlugin/Operations/ContentOperations.php).

## Evidencia citada
- `PinguinoContentPluginTest::testPauseResumeAndOperationalListViews` y `testOperationsAreFullyClassified` (`12` operaciones) en [PinguinoContentPluginTest.php](../../tests/Plugins/PinguinoContentPluginTest.php) (`./vendor/bin/phpunit`: `OK (5 tests, 48 assertions)`).
- `./vendor/bin/phpstan analyse`: `[OK] No errors` sobre 24 archivos.
- `php bin/coa topics:list --view=ready --json` (`count: 4`), `--view=pending --json` (`count: 0`), `--view=paused --json` (`count: 0`), `--view=published --json` (`count: 0`).

## Límites intactos (lo que NO probó)
- La vista `ready` agrupa exclusivamente temas en estado `rendered`; un `post-ig` en `scripted` sin imágenes renderizadas permanece en `pending`.
- `topics:publish` sigue marcando estado terminal local sin integración externa con Instagram (diferida para Slice 3).

## Condición de refutación (Cómo muere este ADR)
Esta decisión queda refutada si `resume` falla al restaurar un estado cuya guarda posterior haya cambiado de esquema, o si los agentes/operadores requieren que un `post-ig` sin imágenes renderizadas aparezca en `ready` en lugar de `pending`.
