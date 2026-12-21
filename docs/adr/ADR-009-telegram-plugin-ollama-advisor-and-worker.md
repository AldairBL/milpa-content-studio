# ADR-009 — `TelegramPlugin` (polling local, webhook fail-closed y asesor local con Ollama) sobre el Kernel de Milpa

- **Estado:** Aceptada
- **Fecha:** 2026-12-17
- **Amplía:** [ADR-001](ADR-001-command-as-atom-milpa-operations.md) y [ADR-008](ADR-008-user-script-telegram-traceability-and-visual-approval.md)
- **Relacionada con:** [SDD-002](../sdd/SDD-002-telegram-bot-y-publicacion-muse-ig.md) (Slice C)

## Contexto y lo que probamos
La creación y revisión de contenido dependía exclusivamente de la terminal o de una sesión de agente MCP. Hoy probamos que `TelegramPlugin` —registrado como plugin nativo `Mixed` de Milpa (`PluginInterface`, `CommandProvider`, `RouteProviderInterface`) con secretos en `.milpa/secrets.json` (`SecretOverlay`), lista blanca `allowedChatIds`, cliente HTTP cURL sin dependencias externas, worker de long polling (`bin/telegram-worker.php`) y `OllamaContentAdvisor` apuntando a `agent.baseUrl`/`agent.model`— permite pedir sugerencias de temas (`/ideas` o lenguaje natural), enviar guiones propios (`/guion`), renderizar en segundo plano y recibir en Telegram el video o carrusel real con botones inline de aprobación, pausa y descarte.

## Decisión (en pasado)
1. Implementamos [TelegramPlugin.php](../../src/Plugins/TelegramPlugin/TelegramPlugin.php) registrado en [config/plugins.php](../../config/plugins.php), leyendo configuración no secreta desde [config/app.php](../../config/app.php) y secretos (`telegram.botToken`, `telegram.webhookSecret`) desde `.milpa/secrets.json` vía `SecretOverlay`.
2. Desacoplamos las dependencias externas tras tres puertos: [TelegramClientInterface.php](../../src/Plugins/TelegramPlugin/Contract/TelegramClientInterface.php) (`CurlTelegramClient` con `parse_mode: 'HTML'`), [ProductionDispatcherInterface.php](../../src/Plugins/TelegramPlugin/Contract/ProductionDispatcherInterface.php) (`DetachedCliProductionDispatcher` sobre [bin/telegram-worker.php](../../bin/telegram-worker.php)) y [ContentAdvisorInterface.php](../../src/Plugins/TelegramPlugin/Contract/ContentAdvisorInterface.php) (`OllamaContentAdvisor` usando `agent.baseUrl = 'http://127.0.0.1:11434'` y `agent.model = 'qwen2.5-coder:14b'`).
3. Expusimos la ruta fail-closed `POST /telegram/webhook` en [TelegramWebhookController.php](../../src/Plugins/TelegramPlugin/Controllers/TelegramWebhookController.php) (exige `X-Telegram-Bot-Api-Secret-Token` mediante `hash_equals`), las operaciones `telegram:send-preview`, `telegram:produce`, `telegram:poll` y `telegram:set-webhook` en [TelegramOperations.php](../../src/Plugins/TelegramPlugin/Operations/TelegramOperations.php), y el servicio [TelegramBotService.php](../../src/Plugins/TelegramPlugin/Service/TelegramBotService.php) con autorización estricta por `allowedChatIds` y mensajes estilizados sin exponer detalles técnicos ni modelos al usuario.

## Evidencia citada
- `./vendor/bin/phpunit tests/Plugins/TelegramPluginTest.php` (parte de `OK (52 tests, 282 assertions)`): probó rechazo fail-closed de chats no autorizados, `/tema`, `/guion`, `/ideas` + lenguaje natural, callback `idea_pick`, envío de video y carrusel, callbacks `pub_approve`/`pub_pause`, validación `403`/`400`/`200` en `TelegramWebhookController`, no fuga de detalles internos (`ollama`, `pinguino-ds`, `telegram:<id>`) y clasificación completa de las `4` operaciones.
- `./vendor/bin/phpstan analyse --memory-limit=512M`: `[OK] No errors` sobre 36 archivos.
- Prueba HTTP viva contra el servidor Milpa (`http://127.0.0.1:8080/telegram/webhook`): `HTTP/1.1 403 Forbidden` sin secreto configurado.
- Prueba viva contra Ollama local (`qwen2.5-coder:14b` en RTX 3060 12 GB): `elapsed=16.25s ok=yes count=3` devolviendo 3 propuestas válidas en JSON.
- Pruebas reales de extremo a extremo en Telegram (bot configurado vía `@BotFather`): entrega de carrusel `#6` (5 slides PNG + botones inline) y Reel `#9` (`format: reel-30s`, `messageId: 31`, render en `19s`).

## Límites intactos (lo que NO probó)
- El webhook `POST /telegram/webhook` no se probó expuesto públicamente por HTTPS contra servidores reales de Telegram (la operación en vivo se validó por long polling vía `bin/telegram-worker.php` y por `curl` local contra `:8080`).
- `DetachedCliProductionDispatcher` lanza un proceso PHP desacoplado (`nohup`) sin cola durable, reintentos automáticos ni dead-letter queue (`milpa/jobs` aún no está habilitado).
- `OllamaContentAdvisor` solo se probó con `qwen2.5-coder:14b` en Ollama local; el consumo de API keys remotas (OpenAI/Gemini/Anthropic) desde Telegram requiere un adaptador adicional de `ContentAdvisorInterface` o `milpa/ai-gateway`.

## Condición de refutación (Cómo muere este ADR)
Esta decisión queda refutada si `DetachedCliProductionDispatcher` pierde trabajos, satura CPU/GPU o produce errores `SQLITE_BUSY` al recibir múltiples pedidos concurrentes desde Telegram (obligando a migrar a `milpa/jobs`), o si `OllamaContentAdvisor` supera un 20% de respuestas inválidas/incompletas en producción con el modelo configurado.

## Qué NO decide
- No decide el despliegue en producción (hosting HTTPS, túnel o systemd/Docker para el worker) ni el adaptador final de publicación en Instagram (Slice A / Slice D de SDD-002).
