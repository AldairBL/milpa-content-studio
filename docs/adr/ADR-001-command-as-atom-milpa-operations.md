# ADR-001: Proyección única Command-as-Atom en Milpa (`ContentOperations`)

- **Estado:** Decidido (con evidencia)
- **Fecha:** 2026-12-16 (cristalizado del slice del 2026-12-15)

## 1. La decisión

> *Hoy probamos que definir las 10 operaciones editoriales en un único `CommandProvider` (`ContentOperations`) con `EffectProfile` completo permite proyectarlas sin duplicación hacia CLI (`php bin/coa`) y servidor MCP (`php bin/coa mcp`), por lo tanto centralizamos todas las capacidades del dominio en `ContentOperations`.*

## 2. La evidencia (citada y reproducible)

- **Definición única:** [ContentOperations.php](../../src/Plugins/PinguinoContentPlugin/Operations/ContentOperations.php#L27-L325) implementa `Milpa\Command\CommandProvider` y declara 10 objetos `Operation` (`topics:list`, `topics:propose`, `topics:prioritize`, `topics:approve`, `topics:discard`, `content:draft`, `reel:voice`, `reel:render`, `post:render`, `topics:publish`).
- **Registro en el plugin:** [PinguinoContentPlugin.php](../../src/Plugins/PinguinoContentPlugin/PinguinoContentPlugin.php#L64-L71) expone `operations()` delegando a `ContentOperations`.
- **Proyección MCP:** `mcp.example.json` (y `.mcp.json` local no versionado) configura `"command": "php"`, `"args": ["<APP_ROOT>/bin/coa", "mcp"]`.
- **Verificación reproducible (ejecutada el 2026-12-16):**
  - `./vendor/bin/phpunit tests/Plugins/PinguinoContentPluginTest.php` → `OK (3 tests, 23 assertions)`, incluyendo `testOperationsAreFullyClassified()` ([PinguinoContentPluginTest.php](../../tests/Plugins/PinguinoContentPluginTest.php#L94-L105)) que verifica `count === 10` y `$op->effects->isFullyClassified()`.
  - `php bin/coa topics:list` → devuelve `ok: yes`, `count: 3` con los 3 temas de `storage/data/topics.json`.

## 3. Límites (qué NO probó)

- No probó la proyección HTTP (no hay rutas HTTP configuradas ni probadas en este slice).
- No probó comportamiento bajo concurrencia simultánea de clientes CLI y MCP escribiendo sobre `storage/data/topics.json`.
- No probó el rendimiento con más de 3 temas en `topics.json`.

## 4. Qué cierra

- Mueve la elección del patrón de exposición de comandos (controladores separados vs `CommandProvider` único de Milpa) de **diferido** a **decidido**.
- No reemplaza ningún ADR previo (es el primer ADR del proyecto).

## 5. Cómo muere (condición de refutación)

> **¿Qué observación invalidaría este ADR?**
> Si al agregar una nueva superficie (por ejemplo HTTP) o una operación interactiva se requiere duplicar lógica de validación o handlers fuera de `ContentOperations`, o si el esquema proyectado en MCP diverge del comportamiento ejecutado por `php bin/coa` en cualquiera de las operaciones.

## 6. Qué NO decide

- No decide el motor de persistencia (`FileRepository` JSON vs base de datos relacional), que permanece diferido en [decisions.md](../decisions.md).
- No decide el esquema de autorización de efectos privilegiados (`Authority::Privileged`) a nivel de red/HTTP.
