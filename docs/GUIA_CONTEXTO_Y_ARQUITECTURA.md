# Guía de Contexto y Arquitectura — `pinguino-content` (`@elpinguinoconsombrero`)

Este documento explica cómo funciona el estudio editorial **`pinguino-content`** de principio a fin: cómo se crea y gobierna el contenido, qué categorías existen, cómo el sistema elige automáticamente las plantillas del sistema de diseño **`pinguino-ds`**, y cómo se separa la operación por **MCP** frente al **Bot de Telegram**.

---

## 1. ¿Qué es este proyecto y qué problema resuelve?

`pinguino-content` es una aplicación construida sobre **Milpa Framework** (PHP `>= 8.3`, SQLite) que convierte ideas o guiones técnicos en piezas listas para publicar en Instagram:

- **Reels verticales 9:16 (`1080×1920` MP4)** con narración neural en español (`edge-tts`) y animación en React/Remotion.
- **Carruseles 4:5 (`1080×1350` PNG)** de múltiples slides con identidad visual consistente.

### Principio arquitectónico central

Todo el proyecto gira alrededor de **un único núcleo editorial** (`PinguinoContentPlugin`) al que acceden **múltiples canales de entrada** (CLI, MCP y Telegram). Ningún canal escribe directo en la base de datos ni ejecuta scripts de voz o render por su cuenta: todo pasa por las mismas reglas de dominio y la misma máquina de estados.

```text
┌───────────────────────────┐   ┌──────────────────────────┐   ┌─────────────────────────┐
│     Agente externo MCP    │   │     Bot de Telegram      │   │     Terminal humana     │
│   (AGY / IDE / Claude)    │   │   (TelegramPlugin)       │   │     (php bin/coa)       │
│  Auth: MILPA_TOKEN        │   │  Auth: allowedChatIds +  │   │  Auth: --sign           │
│  LLM: externo al proyecto │   │        SecretOverlay     │   │                         │
└─────────────┬─────────────┘   │  LLM: Ollama local o     │   └────────────┬────────────┘
              │                 │       guion del usuario  │                │
              │                 └─────────────┬────────────┘                │
              └───────────────────────────────┼─────────────────────────────┘
                                              ▼
                     ┌────────────────────────────────────────────────┐
                     │       PinguinoContentPlugin (Núcleo Único)     │
                     │  • Entidad inmutable: Topic (var/app.sqlite)   │
                     │  • Máquina de estados: TopicStateMachine       │
                     │  • Orquestador: TopicService                   │
                     └───────────────┬────────────────┬───────────────┘
                                     │                │
                                     ▼                ▼
                 ┌────────────────────────┐   ┌───────────────────────────┐
                 │ scripts/generate_voice │   │ pinguino-ds/ (Remotion)   │
                 │ edge-tts + limpieza    │   │ Reel 9:16 + Post 4:5      │
                 │ #/@/emojis + fonética  │   │ GNOME 2005 / temas / seed │
                 └───────────┬────────────┘   └─────────────┬─────────────┘
                             └──────────────┬───────────────┘
                                            ▼
                               storage/renders/* (.mp4 / .png)
                                            │
                                            ▼
                     Preview visual + botones de aprobación en Telegram
```

---

## 2. Ciclo de vida editorial (`TopicStateMachine`)

Cada pieza de contenido es una entidad inmutable [`Topic`](../src/Plugins/PinguinoContentPlugin/Domain/Topic.php) almacenada en `var/app.sqlite` y gobernada por [`TopicStateMachine`](../src/Plugins/PinguinoContentPlugin/Domain/TopicStateMachine.php) en modo **fail-closed** (si una guarda falla, el estado no cambia).

### Estados definidos (`TopicStatus`)

| Estado | Significado | Operación que lo produce |
| :--- | :--- | :--- |
| `idea` | Tema recién propuesto (aún no autorizado para producir). | `topics:propose` |
| `prioritized` | Tema con prioridad ajustada (`score` 1–100). | `topics:prioritize` |
| `approved` | Autorizado explícitamente por un humano (`approvedBy`). | `topics:approve` |
| `scripted` | Tiene copy IG (`igCaption`), `hook`, `script30s` y escenas (`scenes >= 2`). | `content:draft` o `content:from-script` |
| `audio_ready` | *(Solo `reel-30s`)* Audio `.mp3` generado con duración real (`> 0s`). | `reel:voice` |
| `rendered` | Video `.mp4` o slides `.png` generados en `storage/renders/`. | `reel:render` / `post:render` |
| `paused` | Pausado temporalmente; recuerda `pausedFrom` para volver exacto. | `topics:pause` / `topics:resume` |
| `published` *(terminal)* | Marcado como publicado. | `topics:publish` |
| `discarded` *(terminal)* | Descartado con motivo explícito. | `topics:discard` |

> **Regla de aprobación visual sin `published` falso ([ADR-008](adr/ADR-008-user-script-telegram-traceability-and-visual-approval.md)):**
> Cuando el usuario aprueba un video o carrusel desde Telegram (`topics:approve-publish`), el tema **permanece en `rendered`** y guarda `publishApprovedBy` + `publishApprovedAt`. No pasa a `published` hasta que exista una publicación externa real confirmada.

### Caminos por formato

- **Reel (`reel-30s`):** `idea → approved → scripted → audio_ready → rendered → (aprobación visual) → published`
- **Carrusel (`post-ig`):** `idea → approved → scripted → rendered → (aprobación visual) → published`

### Vistas operativas (`topics:list --view=...`)

- `pending`: `idea`, `prioritized`, `approved`, `scripted`, `audio_ready`
- `ready`: `rendered`
- `approved_to_publish`: temas `rendered` que ya cuentan con `publishApprovedBy`
- `paused`: `paused`
- `published`: `published`
- `all`: todos los estados (incluyendo `discarded`)

---

## 3. Formatos, pilares y categorías de cada contenido

### Formatos ([`ContentFormat.php`](../src/Plugins/PinguinoContentPlugin/Domain/ContentFormat.php))
- **`reel-30s`**: Video vertical 9:16 (`1080×1920`, H.264/AAC) con voz neural `es-MX-JorgeNeural` y duración sincronizada al audio.
- **`post-ig`**: Carrusel de imágenes 4:5 (`1080×1350`, PNGs `slide-1.png..slide-N.png`).

### Pilares editoriales ([`Pillar.php`](../src/Plugins/PinguinoContentPlugin/Domain/Pillar.php))
- **`mundo-dev`** — *Mundo Dev: Tips, Noticias y Roadmap* → categoría por defecto: `noticias`
- **`hacks-arquitectura`** — *Hacks de programación y arquitectura* → categoría por defecto: `tips`
- **`backend-devops-fullstack`** — *Backend • DevOps • Full Stack* → categoría por defecto: `devops`

### Categorías visuales ([`ContentCategory.php`](../src/Plugins/PinguinoContentPlugin/Domain/ContentCategory.php))

La categoría es el eje que dicta **qué metáfora visual obligatoria** usa el sistema de diseño `pinguino-ds`:

| Categoría | Tipo de contenido | Escena principal en Reel | Slide principal en Post | Componente visual en `pinguino-ds` |
| :--- | :--- | :--- | :--- | :--- |
| **`tips`** | Consejos de programación, patrones, arquitectura | `terminal` / `tip` | `tip` / `list` | Ventana de código con resaltado (`CodeBlock`) o terminal |
| **`devops`** | Docker, Kubernetes, Linux, CI/CD, infra | `terminal` / `tip` | `tip` / `list` | Terminal animada (`TerminalScene`) o tarjeta de código |
| **`roadmap`** | Guías paso a paso, rutas de aprendizaje | `pipeline` | `pipeline` | Diagrama de etapas con estados `done`, `active`, `next` (`PipelineScene`) |
| **`noticias`** | Releases, novedades y noticias tech | `news` (`layout: "browser"`) | `news` | Ventana de navegador Firefox GNOME con titular y bullets (`BrowserWindow` / `NewsScene`) |

---

## 4. ¿Cómo deciden MCP o Telegram qué plantilla de `pinguino-ds` usar?

La selección de plantilla ocurre en **4 capas ordenadas y deterministas**, compartidas por ambos canales:

### Capa 1 — Clasificación del tema (`format` + `category`)
Al registrar un tema (`topics:propose`, `content:from-script`, `/ideas`, `/tema` o `/guion`), se persisten su `format` y su `category`. Si no se envía `category`, `ContentCategory::defaultFromPillar($pillar)` asigna una automáticamente.

### Capa 2 — Definición de escenas (`scenes`) según el origen
1. **Desde MCP (AGY u otro agente externo):**
   - El agente lee las instrucciones editoriales declaradas en `config/app.php` (`agent.instructions`) y el esquema de `content:draft`.
   - El agente arma y envía explícitamente el arreglo `scenes`:
     - En **Reels**: `type` en `intro | tip | terminal | pipeline | news | outro` con su objeto `data`.
     - En **Posts**: `kind` en `cover | tip | news | list | pipeline` con sus propiedades (`title`, `kicker`, `subtitle`, `code`, `items`, etc.).
2. **Desde Bot de Telegram con IA (`/ideas` → botón `idea_pick`):**
   - [`OllamaContentAdvisor::draftTopic()`](../src/Plugins/TelegramPlugin/Client/OllamaContentAdvisor.php) envía al modelo local el esquema exacto de escenas para el `format` y `category` del tema.
   - Valida estrictamente cada escena (`filterValidScenes()`: que `tip` tenga `data.code`, `terminal` tenga `data.lines[].cmd`, `pipeline` tenga `data.steps[].label`, `news` tenga `data.headline`). Si el modelo devuelve escenas inválidas o insuficientes, cae automáticamente a `ScriptSceneBuilder`.
3. **Desde Bot de Telegram con guion propio (`/guion`):**
   - [`ScriptSceneBuilder::build()`](../src/Plugins/PinguinoContentPlugin/Domain/ScriptSceneBuilder.php) no necesita IA: divide el guion en bloques y genera determinísticamente las escenas/slides exactas según `format` y `category` (incluyendo `terminal` si detecta comandos como `docker`, `kubectl`, `git`, `php` o `$`).

### Capa 3 — Normalización y armado de props en `TopicService`
Antes de invocar a Remotion, [`TopicService`](../src/Plugins/PinguinoContentPlugin/Service/TopicService.php) escribe el JSON de entrada en `storage/remotion-props/`:
- **En `renderVideo()` (Reels):**
  - Fija `theme: "gnome2005"` (escritorio GNOME 2 clásico con barra superior, reloj en vivo, iconos de escritorio y dock).
  - Fija `seed: $topic->slug` y pasa `audioDurationSec` (duración real medida con `ffprobe`).
  - Ejecuta `buildReelScenes()`: fuerza `layout: "browser"` para escenas `news` en categoría `noticias`, inyecta datos de portada en `intro` y normaliza defensivamente cualquier escena incompleta para evitar errores en Remotion.
- **En `renderPost()` (Carruseles):**
  - Pasa `theme: "auto"`, `seed: $topic->slug` y calcula la paginación `page: "1/N"` en cada slide.

### Capa 4 — Variedad determinista dentro de `pinguino-ds` ([`variety.ts`](../pinguino-ds/src/design/variety.ts))
Dentro de Remotion, `makeRng(seed)` usa el `slug` del tema como semilla reproducible (**mismo `slug` = mismo diseño**):
- **Temas disponibles (`themes.ts`):** `gnome2005`, `neon`, `ide`, `flat`.
  - En Reels se mantiene `gnome2005` con fondos de pantalla variados determinísticamente por `seed`.
  - En Posts (`theme: "auto"`), `variety.ts` escoge uno de los 4 temas a partir del `seed` y lo mantiene coherente en todos los slides del mismo carrusel.
- **Layouts disponibles (`LAYOUTS` en `variety.ts`):** para cualquier escena sin `layout` fijo, `resolveReel()` elige uno automáticamente evitando repetir el mismo layout en dos escenas consecutivas del mismo tipo:
  - `intro` / `outro`: `badge` · `boot`
  - `tip`: `center` · `split` · `fullcode`
  - `news`: `browser` · `notification` · `headline` · `ticker`
  - `terminal`: `window` · `fullscreen`
  - `pipeline`: `vertical` · `cards`
  - `Post` (slides): `poster` · `card` · `split`
- **Garantías visuales fijas ([ADR-010](adr/ADR-010-pinguino-ds-text-wrapping-timing-and-tts-sanitization.md)):**
  - Marca de agua circular (`logo.jpg`), paleta de marca, tipografías (Montserrat / JetBrains Mono / Ubuntu) y zonas seguras de Instagram (`220px` arriba, `380px` abajo, `64px` laterales).
  - Ajuste automático de líneas (`pre-wrap` + `overflowWrap: anywhere`) en código y terminal.
  - Velocidad de tipeo calculada dinámicamente respecto a `durationInFrames` para que ningún comando ni el CTA del outro se corten al cambiar de escena.

---

## 5. Separación entre uso por MCP y uso por Bot de Telegram

Ambos canales viven como **plugins separados** registrados en [`config/plugins.php`](../config/plugins.php) (`PinguinoContentPlugin` y `TelegramPlugin`) y comparten el mismo `Kernel` de Milpa y la misma instancia de `TopicService`, pero tienen responsabilidades y fronteras claramente separadas:

| Aspecto | Canal **MCP** (AGY / IDE / Agentes) | Canal **Bot de Telegram** (`TelegramPlugin`) |
| :--- | :--- | :--- |
| **Entrada y transporte** | `php bin/coa mcp` (JSON-RPC sobre `stdio`). | Worker de long polling ([`bin/telegram-worker.php`](../bin/telegram-worker.php)) o webhook HTTP `POST /telegram/webhook`. |
| **Autenticación y seguridad** | Compuerta de gobernanza de Milpa: requiere `MILPA_TOKEN` emitido con `php bin/coa token:new --sign` (actor auditable, ej. `agy-content`). Sin token, toda escritura se bloquea con `UNSIGNED_LASTING_CHANGE`. | Lista blanca fail-closed `telegram.allowedChatIds` en `config/app.php`, secretos (`telegram.botToken`, `telegram.webhookSecret`) en `.milpa/secrets.json` (`SecretOverlay`), y header `X-Telegram-Bot-Api-Secret-Token` (`403` si falla) en el webhook. |
| **Quién razona / redacta** | **El modelo del cliente MCP** (AGY, Claude, etc.) decide los temas, escribe el guion/escenas y llama herramienta por herramienta. | **El propio backend** detrás de [`ContentAdvisorInterface`](../src/Plugins/TelegramPlugin/Contract/ContentAdvisorInterface.php) (actualmente [`OllamaContentAdvisor`](../src/Plugins/TelegramPlugin/Client/OllamaContentAdvisor.php) local con `qwen2.5-coder:14b`), **o el humano directo** sin IA usando `/guion`. |
| **Ejecución de voz y render** | Síncrona paso a paso controlada por el agente (`reel_voice` → `reel_render` / `post_render`). | Asíncrona en segundo plano mediante [`DetachedCliProductionDispatcher`](../src/Plugins/TelegramPlugin/Service/DetachedCliProductionDispatcher.php) (`bin/telegram-worker.php --produce-id=...`) para responder al instante en Telegram y enviar el resultado al terminar. |
| **Interacción con el usuario** | Conversación técnica en terminal/IDE; control fino de JSON, código y edición de escenas. | Chat móvil con mensajes HTML limpios (sin exponer detalles técnicos ni modelos), entrega directa del `.mp4`/carrusel y botones inline (`Producir`, `✅ Aprobar publicación IG`, `⏸ Pausar`, `❌ Descartar`). |
| **Trazabilidad en `Topic`** | `approvedBy: "aldair"`, `scriptSource: null/'ai'`. | `approvedBy: "telegram:<chatId>:@<user>"`, `telegramChatId`, `telegramMessageId`, `scriptSource: 'user'|'ai'`, `publishApprovedBy`. |

### Interoperabilidad (modo híbrido)

Porque ambos canales operan sobre la misma base `var/app.sqlite` y el mismo `TopicService`, pueden combinarse sin fricción:
- **MCP → Telegram:** un agente en AGY puede proponer, redactar y renderizar un Reel complejo por MCP y al final invocar la herramienta MCP `telegram_send-preview` para que el video llegue directo a tu Telegram con botones de aprobación.
- **Telegram → MCP / CLI:** puedes proponer una idea rápida desde el celular con `/tema` o `/ideas` y después inspeccionarla o ajustar sus escenas finamente desde AGY por MCP o con `php bin/coa`.

---

## 6. Flujos típicos paso a paso

### Flujo A — Creación completa por MCP (AGY)
1. El cliente MCP arranca `php bin/coa mcp` con `MILPA_TOKEN` en su entorno (autenticado como `agy-content`).
2. Llama a `topics_propose` (con `title`, `pillar`, `category`, `format`, `score`).
3. Llama a `topics_approve` (`approved_by: "aldair"`).
4. Llama a `content_draft` con `ig_caption`, `ig_hashtags`, `hook`, `script_30s` y `scenes`.
5. Si es Reel: llama a `reel_voice` (`scripts/generate_voice.py`) y luego a `reel_render` (`pinguino-ds`). Si es carrusel: llama a `post_render`.
6. *(Opcional)* Llama a `telegram_send-preview` para enviar el resultado al celular y aprobarlo con un botón.

### Flujo B — Creación desde Telegram pidiendo sugerencias (`/ideas`)
1. Escribes en Telegram `/ideas 3 devops` (o en lenguaje natural: *"dame 3 ideas de tips en IA"*).
2. `TelegramBotService` consulta a `OllamaContentAdvisor` (evitando repetir temas ya guardados en SQLite), registra las 3 opciones en estado `idea` y responde con tarjetas ordenadas + botones inline.
3. Tocas una opción (`idea_pick:<id>`): el bot aprueba el tema con tu identidad de Telegram y lanza el worker en segundo plano.
4. El worker ejecuta `draftTopic()` (Ollama) → `TopicService::draft()` → `generateVoice()` + `renderVideo()` (o `renderPost()`) → `sendPreview()`.
5. Recibes el `.mp4` o el carrusel `.png` + copy en Telegram y pulsas **✅ Aprobar publicación IG**, **⏸ Pausar** o **❌ Descartar**.

### Flujo C — Creación desde Telegram pasando tu propio guion (`/guion`)
1. Envías por Telegram:
   ```text
   /guion reel devops
   Healthchecks en Docker
   ---
   Si tu contenedor corre pero tu API se congeló, Docker no lo reinicia.
   Agrega HEALTHCHECK en tu Dockerfile para detectar fallos a tiempo.
   ```
2. `TelegramBotService` llama a `TopicService::submitUserScript()` (`idea → approved → scripted`), marcando `scriptSource = 'user'` y generando escenas automáticamente con `ScriptSceneBuilder` (sin LLM).
3. El worker genera voz y video/carrusel y te devuelve el preview con botones de aprobación.

---

## 7. Mapa rápido de archivos clave y documentación

- **Configuración y registro de plugins:** [`config/app.php`](../config/app.php), [`config/plugins.php`](../config/plugins.php), `.milpa/secrets.json` *(no versionado)*.
- **Dominio y núcleo editorial:** [`src/Plugins/PinguinoContentPlugin/`](../src/Plugins/PinguinoContentPlugin/) (`Topic`, `TopicStateMachine`, `ContentCategory`, `Pillar`, `ContentFormat`, `ScriptSceneBuilder`, `TopicService`, `ContentOperations`).
- **Bot de Telegram e IA local:** [`src/Plugins/TelegramPlugin/`](../src/Plugins/TelegramPlugin/) (`TelegramPlugin`, `TelegramBotService`, `TelegramWebhookController`, `CurlTelegramClient`, `OllamaContentAdvisor`, `DetachedCliProductionDispatcher`, `TelegramOperations`) y [`bin/telegram-worker.php`](../bin/telegram-worker.php).
- **Voz y sistema de diseño:** [`scripts/generate_voice.py`](../scripts/generate_voice.py), [`pinguino-ds/DESIGN_SYSTEM.md`](../pinguino-ds/DESIGN_SYSTEM.md), [`pinguino-ds/src/design/variety.ts`](../pinguino-ds/src/design/variety.ts).
- **Decisiones y diseños arquitectónicos (D³):**
  - [`docs/decisions.md`](decisions.md) (ADR-001 a ADR-010 y decisiones diferidas)
  - [`docs/sdd/SDD-001-persistencia-estados-y-publicacion-ig.md`](sdd/SDD-001-persistencia-estados-y-publicacion-ig.md)
  - [`docs/sdd/SDD-002-telegram-bot-y-publicacion-muse-ig.md`](sdd/SDD-002-telegram-bot-y-publicacion-muse-ig.md)
  - [`docs/sdd/SDD-003-visual-storytelling-uniqueness.md`](sdd/SDD-003-visual-storytelling-uniqueness.md)
