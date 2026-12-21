# SDD-002 — Interacción por Telegram, Guion Provisto por Usuario y Evaluación de Publicación vía Meta Muse / Instagram

**Estado:** Discovery / SDD (D³ Station 1 `governed-scout` + Station 2 `governed-sdd`)  
**Alcance:** `pinguino-content` (`PinguinoContentPlugin`, nuevo `TelegramPlugin` / `OperationsHttpPlugin`, `milpa/jobs`, puerto `InstagramPublisherInterface` / MCP para `@elpinguinoconsombrero`)  
**Relación:** Extiende el pipeline editorial de [SDD-001](SDD-001-persistencia-estados-y-publicacion-ig.md) (dejando pendiente el Slice 3 de publicación directa hasta resolver la evaluación de Muse vs. Graph API).

---

## 1. Hallazgos de base (`governed-scout`)

> **Sent to answer:** "¿Qué existe hoy en `pinguino-content` y Milpa para recibir pedidos y guiones por Telegram, enviar renders para aprobación humana y delegar la publicación en `@elpinguinoconsombrero` a Meta Muse, y dónde están los huecos o contradicciones?"

### Hallazgos citados
- `FINDING` La fundación de la app impone tres fronteras obligatorias: nunca aprobar ni publicar sin `approvedBy` humano explícito, nunca mutar `topics.json` fuera de `TopicService`/`TopicStateMachine`, y nunca renderizar o sintetizar voz saltándose las guardas de la máquina de estados.  
  `SOURCE` `php bin/coa house:context` (`foundation.boundaries`).
- `FINDING` `PinguinoContentPlugin` ya expone 12 operaciones (`topics:list`, `topics:propose`, `topics:prioritize`, `topics:approve`, `topics:discard`, `content:draft`, `reel:voice`, `reel:render`, `post:render`, `topics:pause`, `topics:resume`, `topics:publish`) proyectadas a CLI (`bin/coa`) y MCP (`bin/mcp-server.php`), sobre SQLite (`var/app.sqlite`).  
  `SOURCE` [ContentOperations.php](../../src/Plugins/PinguinoContentPlugin/Operations/ContentOperations.php#L23-L63), `php bin/coa house:context`.
- `FINDING` `OperationsHttpPlugin` ya está instalado y habilitado junto con `AdminPlugin` y `PasskeyPlugin` (26 rutas HTTP activas), y el runtime corre en `http://127.0.0.1:8080/` con `public/router.php`.  
  `SOURCE` `php bin/coa plugins:list`, `php bin/coa house:context` (`routes.count: 26`).
- `FINDING` `milpa/jobs` (cola durable con `JobEnvelope`, idempotencia, reintentos/backoff y workers), `milpa/agent` y `milpa/ai-gateway` están disponibles para habilitarse con `php bin/coa capabilities:enable <pkg> --sign`, pero **no están instalados** aún.  
  `SOURCE` `php bin/coa capabilities` (`available`).
- `FINDING` Actualmente no existe ningún plugin ni ruta de Telegram, ni soporte para que un webhook HTTP reciba mensajes o `callback_query` de Telegram.  
  `SOURCE` `php bin/coa plugins:list`, `php bin/coa house:context` (`routes.paths`).
- `FINDING` `content:draft` exige `igCaption` (y para `reel-30s`, `script30s` + al menos 2 `scenes`), pero el esquema actual exige pasar por `topics:propose` → `topics:prioritize` → `topics:approve` → `content:draft` antes de generar voz/render.  
  `SOURCE` [TopicStateMachine.php](../../src/Plugins/PinguinoContentPlugin/Domain/TopicStateMachine.php#L43-L141), [ContentOperations.php](../../src/Plugins/PinguinoContentPlugin/Operations/ContentOperations.php#L107-L170).
- `FINDING` **Meta Muse (evaluación externa):** Muse es el agente personal de Meta (modelos Muse Spark) disponible en app móvil/web, DMs de Instagram y Muse Code (CLI). Soporta conectarse a herramientas externas vía **MCP (`streamable_http` / Remote MCP)** y **Custom Connectors**, y solicita aprobación humana antes de acciones externas; **no cuenta con una API REST headless documentada** para que un servidor externo (como Milpa) le haga *push* desatendido de un `.mp4`/`.png` y dispare una publicación en Instagram sin sesión interactiva. Además, toda publicación programática en Instagram sigue sujeta a los requisitos de cuenta **Professional (Business o Creator)** y flujo de contenedores/permisos (`instagram_content_publish`).  
  `SOURCE` Búsqueda web técnica sobre Meta Muse, MCP Connectors e Instagram Graph API (`meta.com`, `cdata.com`, `outstand.so`).

### Incógnitas (Unknowns)
- **U1 (Capacidades reales de Muse con `@elpinguinoconsombrero`):** No está verificado si tu instancia/versión de Meta Muse puede publicar un Reel `.mp4` o carrusel `.png` en `@elpinguinoconsombrero` leyendo un servidor **MCP remoto de Milpa** (modelo *pull* desde Muse), ni si `@elpinguinoconsombrero` ya es cuenta **Business/Creator** vinculada. *Qué lo resuelve:* Prueba empírica conectando un endpoint MCP de prueba o pidiendo a Muse que publique un borrador desde una URL HTTPS pública.
- **U2 (Modo de recepción de Telegram en desarrollo vs. producción):** No está definido si el bot de Telegram correrá detrás de un túnel/dominio HTTPS (Webhook `POST`) o mediante *long polling* (`getUpdates` en CLI) mientras se desarrolla en local. *Qué lo resuelve:* Decisión de operación / disponibilidad de URL HTTPS pública.
- **U3 (Conversión de guion libre a `scenes` de `pinguino-ds`):** Cuando el usuario envía por Telegram solo tema + guion en texto plano, no está definido quién estructura ese guion en `scenes` JSON (reglas deterministas vs. `milpa/ai-gateway` / agente) ni quién genera `igCaption` + `igHashtags` y la transcripción fonética para `edge-tts`. *Qué lo resuelve:* Definir el contrato de entrada de guion provisto por el usuario.

### Contradicciones detectadas
- **Creencia del usuario vs. arquitectura documentada de Meta Muse:** El usuario indica *"el propio agente de meta Muse me dice que si puede publicar... una vez que el usuario apruebe desde telegram se debería enviar a muse para que lo publique"*. Sin embargo, la evidencia disponible muestra que Muse actúa como **agente interactivo / cliente MCP** (iniciado por el usuario o vía conector MCP), no como un endpoint webhook *push* al que Milpa pueda enviarle archivos para publicar de forma 100% desatendida en segundo plano. **No se resuelve aquí; se convierte en la pregunta arquitectónica #1 del SDD.**

---

## 2. Filtro de preguntas (`governed-sdd` — Reorder Test)

> **Regla:** Una pregunta solo es arquitectónica si su respuesta **cambia el orden de construcción**.

### Preguntas que SOBREVIVEN (reordenan la construcción)

- **Q1 (Dirección de integración con Meta Muse vs. publicación directa):**  
  ¿La publicación en `@elpinguinoconsombrero` tras la aprobación en Telegram será **Push headless desde Milpa** (Instagram Graph API / puente webhook como `n8n` o `Postiz`) o **Pull interactivo desde Meta Muse** (Milpa expone el tema `rendered` con URL HTTPS pública vía MCP para que Muse lo publique)?
  - *Mapa de reordenamiento:*
    - Si es **Pull desde Muse (MCP)**: primero debemos exponer `bin/mcp-server.php` / MCP HTTP autenticado con URLs públicas HTTPS de `storage/renders/*` y un estado intermedio `ready_for_muse` / `publish_requested`.
    - Si es **Push headless (Graph API / puente)**: Muse queda fuera del camino crítico de publicación automática y se construye el adaptador `InstagramPublisherInterface` directamente después de la aprobación en Telegram.

- **Q2 (Ejecución síncrona vs. asíncrona del pipeline desde Telegram):**  
  ¿El bot de Telegram ejecutará `reel:voice` + `reel:render` / `post:render` (que tardan decenas de segundos) de forma asíncrona sobre `milpa/jobs` o síncrona?
  - *Mapa de reordenamiento:*
    - Telegram exige respuesta rápida (`< 5s` en webhooks para evitar reintentos duplicados). Si es **asíncrono con `milpa/jobs`**, debemos habilitar `milpa/jobs` (`capabilities:enable milpa/jobs --sign`) e idempotencia **antes** de conectar el webhook de Telegram a `TopicService`.
    - Si comienza por **long polling CLI** (`telegram:poll`), puede probarse el flujo sin webhook HTTPS antes de introducir workers.

- **Q3 (Identidad y autorización de Telegram frente a las guardas de `TopicStateMachine`):**  
  ¿Un mensaje/botón desde un `chat_id` autorizado en Telegram cuenta como `approvedBy` humano válido tanto para aprobar el tema (`topics:approve`) como para aprobar el render final (`topics:publish`), y el guion provisto por el usuario salta `idea`/`prioritized` o solo rellena `content:draft`?
  - *Mapa de reordenamiento:*
    - Cambia el modelo de `Topic` (campo `telegramChatId`, `telegramMessageId`, origen de guion `user` vs `ai`), la lista blanca de `chat_id` permitidos en `config/app.php` y las guardas de `TopicStateMachine` **antes** de implementar los handlers del bot.

### Preguntas CORTADAS (no cambian el orden de construcción)

- *¿Qué librería PHP usamos para llamar a la API de Telegram (Guzzle, Symfony HttpClient o `curl`/PSR-18)?* → **Cortada.** Va detrás de un puerto `TelegramClientInterface`; cambiar el cliente HTTP no altera el orden entre dominio, cola, bot y publicador.
- *¿Los botones de aprobación en Telegram dirán "Aprobar y Publicar" o "✅ Publicar"?* → **Cortada.** Es copy de presentación en el adaptador de Telegram; no reordena ninguna dependencia.
- *¿Guardamos los videos enviados a Telegram por `file_id` para no re-subirlos?* → **Cortada.** Es una optimización de caché en el adaptador, no altera los seams ni el orden de slices.

---

## 3. Forma del sistema (Seams, Invariantes y Huecos Abiertos)

### Seams (costuras donde el sistema debe poder cambiar)
1. **Seam de Canal Conversacional (`TelegramPlugin` + `TelegramClientInterface`):**
   - Traduce comandos/mensajes de Telegram y `callback_query` en operaciones gobernadas de `PinguinoContentPlugin` (nunca accede directo a SQLite ni ejecuta scripts de Python/Remotion saltándose `TopicService`).
   - Soporta dos modos de entrada detrás del mismo dispatcher: `POST /telegram/webhook` (producción, validando `X-Telegram-Bot-Api-Secret-Token` y `chat_id` permitido) y `coa telegram:poll` (desarrollo local sin HTTPS).
2. **Seam de Entrada de Guion (`UserScriptInput` → `TopicService`):**
   - Permite recibir `title` + `script` provisto por el usuario desde Telegram.
   - Conserva la estructura de `TopicStateMachine` (trazabilidad `approvedBy = "telegram:<username|chat_id>"`) y separa la **generación de escenas/copy** (cuando el usuario no envía `scenes` ni `ig_caption`) de la **síntesis de voz y render** (`reel:voice`, `reel:render`, `post:render`).
3. **Seam de Despacho Asíncrono (`RenderDispatcherInterface` → `milpa/jobs`):**
   - Desacopla la recepción del mensaje de Telegram del render pesado en `edge-tts` / `pinguino-ds`, notificando de vuelta al `chat_id` cuando el `.mp4` o los `.png` quedan en `rendered` para revisión visual en Telegram.
4. **Seam de Publicación (`InstagramPublisherInterface` / Exposición MCP para Muse):**
   - Mantiene la frontera limpia entre **Aprobación visual en Telegram** y **Ejecución de publicación en `@elpinguinoconsombrero`**:
     - *Opción A (Muse vía MCP):* Milpa expone los temas `approved_for_publish` con URL HTTPS pública de sus renders y caption vía MCP (`streamable_http` / `bin/mcp-server.php`) para que Muse publique y luego confirme (`topics:publish` con evidencia).
     - *Opción B (Push directo):* Adaptador `GraphApiInstagramPublisher` (o puente webhook `n8n`/`Postiz`) ejecutado automáticamente al confirmar en Telegram.

### Invariantes (siempre verdaderas, sin importar cómo se resuelvan Q1–Q3)
- **I1 (Frontera de `foundation`):** Ningún tema se aprueba ni se publica sin `approvedBy` verificable. En Telegram, solo `chat_id`s explícitamente autorizados en configuración (`provider:declare` / `config/app.php`) pueden disparar `approve` o `publish`.
- **I2 (Máquina de estados única):** Telegram, `milpa/jobs` y MCP operan exclusivamente a través de `TopicService` y `TopicStateMachine`; ningún render ni síntesis de voz se ejecuta fuera de sus guardas.
- **I3 (Revisión visual obligatoria):** Todo contenido generado (con guion de IA o guion del usuario) debe enviar el artefacto visual real (`.mp4` o grupo de `.png`) + `ig_caption` a Telegram y esperar confirmación explícita antes de pasar a publicación.
- **I4 (Falla cerrada en publicación):** Si Muse o la API de Instagram no confirman publicación exitosa (o no hay URL HTTPS pública para el media), el tema **no** pasa a `published`.

### Huecos abiertos (Answer-shaped holes)
- Token del Bot de Telegram y lista blanca de `allowed_chat_ids` (`provider:declare`).
- Resultado de la prueba de integración real con **Meta Muse** (¿acepta MCP remoto de Milpa y publica en `@elpinguinoconsombrero`?) y verificación de que `@elpinguinoconsombrero` sea cuenta **Business/Creator**.
- Estrategia de hosting HTTPS público para `storage/renders/*` (requerida tanto por Instagram Graph API como por cualquier conector remoto de Muse).

---

## 4. Decisiones diferidas a propósito

- **Publicación automática 100% desatendida vía Meta Muse:** Diferida hasta comprobar si Muse ofrece un disparador programático *push* o si su integración viable es únicamente *pull* vía MCP (donde Muse actúa como cliente tras aprobación humana).
- **Edición conversacional multi-turno de escenas desde Telegram (ej. "cambia el color de la escena 2"):** Diferida hasta que el flujo base (*pedido/guion → render → envío a Telegram → aprobación/rechazo*) funcione de extremo a extremo.
- **Conversión automática con LLM dentro de Milpa (`milpa/ai-gateway`) para guiones sin `scenes`:** Diferida si en el primer slice el bot invoca un parser estructurado o delega la estructuración al agente Milpa; se definirá según el costo/latencia observado.

---

## 5. Orden de construcción sugerido (por radio de impacto, para `governed-plan`)

1. **Slice A — Validación empírica de Meta Muse + cuenta `@elpinguinoconsombrero` (Spike de refutación de Q1):**
   - *Objetivo:* Probar si Muse puede conectarse a un MCP de Milpa (o publicar un render desde URL HTTPS pública en `@elpinguinoconsombrero`). Si no soporta *push* ni publicación autónoma confiable, se descarta Muse como publicador *headless* y se retoma el Slice 3 de SDD-001 (Graph API / puente).
2. **Slice B — Contrato de entrada de guion del usuario y trazabilidad Telegram en `Topic` / `TopicStateMachine` (Q3):**
   - *Objetivo:* Soportar creación/borrador rápido cuando el usuario provee tema + guion, agregando campos de origen/notificación (`telegramChatId`, `telegramMessageId`) e identidad de aprobación por `chat_id`.
3. **Slice C — `TelegramPlugin` (polling local + webhook HTTP) con envío de media y botones de confirmación (Q2):**
   - *Objetivo:* Recibir pedidos y guiones por Telegram, encolar/ejecutar `reel:voice` + `reel:render` / `post:render` (habilitando `milpa/jobs` si se usa webhook), enviar el `.mp4`/`.png` + `ig_caption` al chat y capturar la confirmación/rechazo vía `callback_query`.
4. **Slice D — Conexión final de publicación (`Muse MCP` o `InstagramPublisherInterface`):**
   - *Objetivo:* Ejecutar la opción ganadora de Slice A tras la confirmación del botón en Telegram y persistir `published` con evidencia real.
