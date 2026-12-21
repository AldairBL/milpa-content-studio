# ADR-008 — Entrada de guion del usuario (`content:from-script`), trazabilidad Telegram y aprobación visual sin `published` falso

- **Estado:** Aceptada
- **Fecha:** 2026-12-17
- **Amplía:** [ADR-002](ADR-002-editorial-state-machine-fail-closed-guards.md) y [ADR-006](ADR-006-paused-state-and-editorial-list-views.md)
- **Relacionada con:** [SDD-002](../sdd/SDD-002-telegram-bot-y-publicacion-muse-ig.md) (Slice B)

## Contexto y lo que probamos
El pipeline editorial exigía ejecutar cuatro pasos manuales (`propose → prioritize → approve → draft`) y no distinguía si un guion provenía de IA o del usuario, ni registraba confirmación visual sobre un render sin marcarlo prematuramente como `published`. Hoy probamos que extender la entidad inmutable `Topic` con trazabilidad de origen/Telegram y aprobación visual, agregar `ScriptSceneBuilder` y exponer las operaciones `content:from-script` y `topics:approve-publish` permite recibir tema + guion del usuario y registrar aprobación visual en SQLite pasando íntegra la máquina de estados en modo fail-closed.

## Decisión (en pasado)
1. Extendimos [Topic.php](../../src/Plugins/PinguinoContentPlugin/Domain/Topic.php) con los campos retrocompatibles `scriptSource`, `telegramChatId`, `telegramMessageId`, `publishApprovedBy` y `publishApprovedAt`.
2. Creamos [ScriptSceneBuilder.php](../../src/Plugins/PinguinoContentPlugin/Domain/ScriptSceneBuilder.php) para transformar determinísticamente un guion del usuario en `hook`, `igCaption`, `igHashtags` y escenas nativas schema-safe para `pinguino-ds` según `ContentCategory` y `ContentFormat`.
3. Agregamos `TopicService::submitUserScript()`, `TopicService::attachTelegramMessage()`, `TopicService::approvePublish()` y la vista `approved_to_publish` en [TopicService.php](../../src/Plugins/PinguinoContentPlugin/Service/TopicService.php), expuestos como `content:from-script` y `topics:approve-publish` en [ContentOperations.php](../../src/Plugins/PinguinoContentPlugin/Operations/ContentOperations.php).

## Evidencia citada
- `./vendor/bin/phpunit tests/Plugins/PinguinoContentPluginTest.php` (`testUserScriptSubmissionTelegramTraceabilityAndPublishApproval`, `testApprovePublishRecordsHumanConfirmationWithoutMarkingPublished`, `testScriptSceneBuilderAlwaysEmitsSchemaSafePinguinoDsScenes`, `testOperationsAreFullyClassified` sobre `14` operaciones): `OK (52 tests, 282 assertions)` en la suite completa de plugins.
- `./vendor/bin/phpstan analyse --memory-limit=512M`: `[OK] No errors` sobre 36 archivos.
- `php bin/coa operation:contract content:from-script`: `ok: yes`, `fully_classified: yes`.
- `php bin/coa topics:list --view=approved_to_publish --json`: `ok: true`, `view: "approved_to_publish"`.

## Límites intactos (lo que NO probó)
- `topics:approve-publish` registra la confirmación humana sobre el visual en SQLite manteniendo el estado `rendered`, pero **no** ejecuta ninguna subida externa a Instagram ni a Meta Muse (diferido para Slice A / Slice D de SDD-002).
- La validación de `approvedBy` en `TopicService` fuera del canal de Telegram sigue verificando presencia no vacía, no firma criptográfica propia del dominio (la firma y tokens residen en la compuerta de Milpa).

## Condición de refutación (Cómo muere este ADR)
Esta decisión queda refutada si los operadores necesitan separar `approved_to_publish` como un estado explícito de `TopicStatus` en `TopicStateMachine` (por ejemplo, para impedir re-renders sobre un tema ya aprobado visualmente) o si `ScriptSceneBuilder` produce escenas que requieran intervención manual frecuente antes de renderizar.

## Qué NO decide
- No decide el mecanismo final de publicación automática en Instagram (Meta Muse vía MCP vs. Instagram Graph API directa), que permanece diferido en [decisions.md](../decisions.md).
