# ADR-005 — Persistencia de entidades `Topic` en SQLite vía `RepositoryFactory`

- **Estado:** Aceptada
- **Fecha:** 2026-12-16
- **Reemplaza:** Persistencia fija en `FileRepository` (`storage/data/topics.json`) de [PinguinoContentPlugin.php](../../src/Plugins/PinguinoContentPlugin/PinguinoContentPlugin.php)
- **Relacionada con:** [SDD-001](../sdd/SDD-001-persistencia-estados-y-publicacion-ig.md)

## Contexto y lo que probamos
`PinguinoContentPlugin::boot()` instanciaba `FileRepository` de forma fija, ignorando la configuración `storage` de `config/app.php`. Hoy probamos que conectar `PinguinoContentPlugin::boot()` a `Milpa\Data\RepositoryFactory::fromConfig()` permite operar `TopicService` y `EntityQuery` sobre `SqliteRepository` (`var/app.sqlite`), migrando de forma idempotente los registros existentes de `storage/data/topics.json` sin alterar las operaciones CLI/MCP.

## Decisión (en pasado)
Configuramos `storage.driver = 'sqlite'` (`var/app.sqlite`) en [config/app.php](../../config/app.php#L116-L119), delegamos la creación del repositorio en [PinguinoContentPlugin.php](../../src/Plugins/PinguinoContentPlugin/PinguinoContentPlugin.php#L36-L49) a `RepositoryFactory::fromConfig()` (con fallback a `FileRepository` si no existe bloque `storage`) y ejecutamos `TopicService::migrateFromJsonIfEmpty()` en el arranque para importar `topics.json` una única vez cuando el repositorio está vacío.

## Evidencia citada
- `PinguinoContentPluginTest::testSqliteRepositoryPersistsQueriesAndMigratesFromJson` en [PinguinoContentPluginTest.php](../../tests/Plugins/PinguinoContentPluginTest.php) (`./vendor/bin/phpunit`: `OK (4 tests, 30 assertions)`): probó migración idempotente (`2` filas importadas la primera vez, `0` la segunda), consulta vía `EntityQuery` y persistencia real en disco tras reabrir `SqliteRepository`.
- `./vendor/bin/phpstan analyse`: `[OK] No errors` sobre 24 archivos.
- `php bin/coa topics:list --limit=10`: `ok: yes`, `count: 5`, con `var/app.sqlite` creado en disco (`40K`).

## Límites intactos (lo que NO probó)
- No se ejecutaron pruebas de integración contra un servidor **MySQL** vivo (`MysqlRepository`); solo se verificó `SqliteRepository` en disco y `InMemoryRepository` en tests.
- No se realizó prueba de estrés con múltiples escrituras concurrentes simultáneas.
- `storage/data/topics.json` se mantiene en disco como respaldo histórico de solo lectura; nuevas escrituras van exclusivamente a `var/app.sqlite`.

## Condición de refutación (Cómo muere este ADR)
Esta decisión queda refutada si `SqliteRepository` presenta errores de bloqueo (`SQLITE_BUSY`) bajo uso concurrente de CLI + MCP + panel web, o si las consultas de `EntityQuery` sobre el documento JSON en `SqliteRepository` degradan la latencia por encima de 200 ms con <1,000 temas, obligando a pasar a tablas SQL normalizadas (`milpa/sql`) o a `MysqlRepository`.
