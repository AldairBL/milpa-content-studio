# Milpa Content Studio

Estudio editorial automatizado y gobernado construido sobre **[Milpa Framework](https://github.com/getmilpa/framework)** (PHP `>= 8.3`, SQLite/MySQL) para convertir decisiones técnicas de tus proyectos, ideas o guiones en piezas listas para publicar en redes sociales:

- **Reels verticales 9:16 (`1080×1920` MP4)** con narración neural (`edge-tts`) y animaciones procedurales en React/Remotion (`pinguino-ds`).
- **Carruseles 4:5 (`1080×1350` PNG)** multi-slide con identidad visual única y no repetitiva por pieza.

---

## Por qué nació este proyecto

Este proyecto nació originalmente para operar la cuenta técnica **`@elpinguinoconsombrero`** y resolver tres problemas reales que enfrentamos quienes desarrollamos software y creamos contenido técnico:

1. **Las mejores ideas nacen mientras programas otro proyecto — y se pierden.** Al construir un SaaS, resolver un incidente de producción o escribir un ADR, tomas decisiones valiosas que nunca llegan a convertirse en contenido porque cambiar de contexto rompe el flujo. Con **MCP (`topics:mine-project` y `topics:capture-from-project`)**, desde cualquier otro repositorio puedes pedirle a tu agente que analice ADRs, commits y arquitectura y envíe las mejores ideas (con título, ángulo, guion borrador, proyecto origen y el porqué) directamente al backlog del estudio.
2. **Automatizar sin perder el control editorial.** La mayoría de pipelines con IA publican o renderizan a ciegas. Aquí todo pasa por una **máquina de estados *fail-closed*** (`TopicStateMachine`) respaldada por la constitución de Milpa (`.milpa/foundation.json`): **ningún tema se aprueba, sintetiza voz, renderiza ni se marca publicado sin aprobación humana explícita**.
3. **Consistencia visual sin repetir plantillas manualmente.** En lugar de diseñar slide por slide en herramientas externas, el contenido se describe como datos semánticos y un sistema de diseño programático en **Remotion** (`pinguino-ds`) asigna huellas visuales deterministas (evitando repetir estilo/paleta en las últimas 5 piezas) con zonas seguras, tipografía y cierre consistentes.

Aunque incluye la identidad base de `@elpinguinoconsombrero` como ejemplo funcional de extremo a extremo, está diseñado para que **cualquier creador, equipo devrel o estudio lo clone y lo adapte a su propia marca, idioma, voz y nicho**.

---

## Cómo funciona la arquitectura

Todo el estudio gira alrededor de **un único núcleo editorial** (`PinguinoContentPlugin`) expuesto simultáneamente en **tres superficies** sobre la misma base de datos y máquina de estados:

```text
  [Usuario en Telegram]       [Agente MCP en cualquier repo]   [Terminal php bin/coa]
            │                               │                             │
            ▼                               ▼                             ▼
     TelegramPlugin                    bin/coa mcp                 Operaciones CLI
   (polling / webhook)           (auth vía MILPA_TOKEN)          (firma con --sign)
            │                               │                             │
            └───────────────────────────────┴─────────────────────────────┘
                                            │
                                            ▼
                           PinguinoContentPlugin (TopicService)
                          ┌──────────────────────────────────────┐
                          │  TopicStateMachine (fail-closed)     │
                          │  VisualIdentityPlanner (no-repeat)   │
                          │  SQLite / MySQL / JSON (milpa/data)  │
                          └────────────┬────────────┬────────────┘
                                       │            │
                                       ▼            ▼
                     scripts/generate_voice.py   pinguino-ds/ (Remotion)
                     (edge-tts + fonética TTS)   (Reel 1080×1920 / Post 1080×1350)
                                       │            │
                                       └─────┬──────┘
                                             ▼
                               storage/renders/* (.mp4 / .png)
                                             │
                                             ▼
                      Preview visual + botones de aprobación en Telegram
```

### Máquina de estados editorial (`TopicStateMachine`)

```text
idea ─▶ prioritized ─▶ approved (humano) ─▶ scripted ─▶ audio_ready ─▶ rendered ─▶ published
  │          │               │                 │             │            │
  └──────────┴───────────────┴─────────────────┴─────────────┴────────────┴──▶ paused (con retorno exacto)
  └──────────┴───────────────┴─────────────────┴─────────────┴────────────┴──▶ discarded (terminal)
```

- **`reel-30s`:** `idea → approved → scripted → audio_ready (edge-tts) → rendered (MP4) → aprobación visual → published`.
- **`post-ig`:** `idea → approved → scripted → rendered (carrusel PNG) → aprobación visual → published`.
- **Vistas operativas (`topics:list --view=...`):** `all`, `pending`, `ready`, `approved_to_publish`, `paused`, `published` (y filtro `--source_project=<nombre>`).
- **Categorías visuales (`pinguino-ds`):** `tips` / `devops` → terminal o tarjeta de código; `roadmap` → pipeline visual; `noticias` → ventana de navegador.

---

## Layout

```
bin/                                            Entradas CLI (`coa`, `mcp-server.php`, `telegram-worker.php`)
config/                                         Configuración declarativa (`app.php`, `plugins.php`, `http.php`, `boot.php`)
docs/                                           Decision Log (`decisions.md`), guías, ADRs (`docs/adr/`, exclusivo) y SDDs (`docs/sdd/`)
pinguino-ds/                                    Sistema de diseño principal en Remotion (Reels 9:16 y Posts 4:5)
public/                                         Front controller HTTP (`index.php`, `router.php`, `worker.php`)
scripts/                                        Voz Python (`generate_voice.py`) y gates de verificación (`scripts/gates/`)
src/Plugins/PinguinoContentPlugin/              Dominio `Topic`, máquina de estados, minería de proyectos, `TopicService` y `ContentOperations`
src/Plugins/TelegramPlugin/                     Bot de Telegram, webhook fail-closed, cliente cURL y `OllamaContentAdvisor`
src/Plugins/OperationsHttpPlugin/               Proyector HTTP explícito de operaciones
storage/                                        Estado y artefactos generados en runtime (ignorado en Git)
tests/                                          Suite PHPUnit (dominio, plugins, Telegram, docs layout y contratos Milpa)
var/                                            Base SQLite (`app.sqlite`), logs y estado local (ignorado en Git)
```

---

## Requisitos e instalación rápida

- **PHP `>= 8.3`** con extensiones `pdo_sqlite`, `curl`, `openssl`, `mbstring`
- **Composer**
- **Node.js `>= 20`** y `npm` (para `pinguino-ds` / Remotion)
- **Python `>= 3.10`** con `edge-tts` y `ffmpeg` / `ffprobe` en el `PATH`
- **Ollama** *(opcional)* para generar ideas y borradores localmente desde Telegram sin costos de API

```bash
# 1. Clonar e instalar dependencias PHP
git clone https://github.com/AldairBL/milpa-content-studio.git
cd milpa-content-studio
composer install

# 2. Instalar dependencias del sistema de diseño Remotion
cd pinguino-ds && npm install && cd ..

# 3. Instalar síntesis de voz neural (edge-tts)
pip install edge-tts

# 4. Levantar servidor local de Milpa (puerto 8080)
php bin/coa serve --port=8080
```

> **Seguridad por diseño:** Ninguna credencial, token ni base de datos local se versiona en Git. Los secretos viven en `.milpa/secrets.json` (gestionado con `provider:declare`) y el token MCP en `.mcp.json` (ambos en `.gitignore`).

---

## Modo 1: Operación por MCP (y minería desde otros proyectos)

Todas las operaciones de `PinguinoContentPlugin` y `TelegramPlugin` se proyectan automáticamente como herramientas MCP desde `php bin/coa mcp`.

### 1. Emitir un token MCP auditable

Si tu instalación tiene identidad enrolada (`storage/identity/enrollments.json`), Milpa exige autorización explícita para escrituras persistentes sobre MCP:

```bash
php bin/coa token:new --actor=mcp-studio --scopes='*' --sign
```

*(Revocable en cualquier momento con `php bin/coa token:revoke --id=<id> --sign`).*

### 2. Conectar tu cliente MCP (IDE, AGY, Claude, Cursor)

Usa [mcp.example.json](mcp.example.json) como plantilla en tu configuración MCP global o local (**nunca subas el token a Git**):

```json
{
  "mcpServers": {
    "milpa-content-studio": {
      "command": "php",
      "args": [
        "/RUTA/ABSOLUTA/A/milpa-content-studio/bin/coa",
        "mcp"
      ],
      "env": {
        "MILPA_TOKEN": "PEGA_AQUI_EL_TOKEN"
      }
    }
  }
}
```

### 3. Capturar ideas técnicas desde otro proyecto (*Proyecto A* → estudio)

Mientras desarrollas cualquier otro repositorio, puedes pedirle a tu agente que invoque el MCP de `milpa-content-studio`:

1. **`topics_mine-project`** *(solo lectura)*: recibe `project_path` (y opcionalmente `project_name`, `max_commits`, `focus`). Inspecciona ADRs, SDDs, RFCs, `decisions.md`, `CHANGELOG.md`, `README.md`, stack y commits recientes **omitiendo `.env*`, llaves y redactando posibles secretos**, y devuelve los temas ya existentes para no duplicar ideas.
2. **`topics_capture-from-project`** *(escritura)*: guarda cada decisión o aprendizaje **en estado `idea`** (sin auto-aprobar) con:
   - `title`: título del Reel o carrusel.
   - `idea_summary`: ángulo técnico concreto a abordar.
   - `script_30s`: guion borrador.
   - `source_project`: nombre del proyecto origen (ej. `mi-saas`).
   - `source_reason`: por qué se eligió esta idea y qué decisión o bug la originó.
   - `source_ref` *(opcional)*: ADR, archivo o commit exacto.
3. Consulta y gestiona lo capturado por proyecto:
   ```bash
   php bin/coa topics:list --source_project=mi-saas
   ```

Operaciones disponibles por CLI y MCP:
- **Backlog y minería:** `topics:list`, `topics:mine-project`, `topics:capture-from-project`, `topics:propose`, `topics:prioritize`, `topics:approve`, `topics:pause`, `topics:resume`, `topics:discard`
- **Redacción y producción:** `content:draft`, `content:from-script`, `reel:voice`, `reel:render`, `post:render`
- **Aprobación y publicación:** `topics:approve-publish`, `topics:publish`
- **Telegram:** `telegram:send-preview`, `telegram:produce`, `telegram:poll`, `telegram:set-webhook`

---

## Modo 2: Bot de Telegram + IA local (Ollama) o remota

Controla todo el estudio desde tu celular: pide ideas, manda tu propio guion, cambia el estilo visual (`/estilo`), recibe el MP4 o carrusel PNG y aprueba o pausa con botones inline.

### 1. Declarar credenciales fuera de Git

1. Crea tu bot con `@BotFather` (`/newbot`) y obtén tu `chat_id` personal (por ejemplo con `@userinfobot`).
2. Declara el token, el secreto del webhook y tu lista blanca de `chat_id`s en `.milpa/secrets.json` (ignorado por Git):
   ```bash
   php bin/coa provider:declare --key=telegram.botToken --value="<TU_BOT_TOKEN>" --sign
   php bin/coa provider:declare --key=telegram.webhookSecret --value="$(openssl rand -hex 24)" --sign
   php bin/coa provider:declare --key=telegram.allowedChatIds --value="<TU_CHAT_ID>" --sign
   ```
   *(También puedes pasar `TELEGRAM_ALLOWED_CHAT_IDS=123456789` como variable de entorno. Si queda vacío, el bot rechaza todos los chats en modo fail-closed).*

### 2. Encender el bot

- **Desarrollo local (long polling, sin HTTPS ni túnel):**
  ```bash
  php bin/telegram-worker.php
  ```
- **Producción (Webhook HTTPS):** expón `php bin/coa serve --port=8080` detrás de HTTPS y registra el webhook:
  ```bash
  php bin/coa telegram:set-webhook --url="https://tu-dominio.com/telegram/webhook" --sign
  ```

### 3. Comandos en Telegram

- `/reel <título>\n<tu guion>` — crea y produce un Reel con tu propio guion en un solo mensaje.
- `/post <título>\n<tus puntos>` — crea y produce un carrusel 4:5 en un solo mensaje.
- `/estilo` — cambia el tema visual activo (Fedora, Ubuntu, Mint, Flat/Canva, IDE, Neon, GNOME 2005).
- `/ideas 3 devops` *(o lenguaje natural)* — sugiere 3 temas con botones para elegir y producir.
- `/guion`, `/tema`, `/preview <id>`, `/list`, `/help`.

---

## Cómo adaptar este proyecto a tu propia marca o nicho

Si clonas `milpa-content-studio` para tu propia cuenta, empresa o equipo técnico, estos son los puntos exactos que debes personalizar:

### 1. Identidad visual, logo y colores (`pinguino-ds/`)
- **Logo / avatar:** reemplaza `pinguino-ds/public/logo.jpg` por tu propio logo o foto de perfil.
- **Nombre de marca, handle y paleta:** edita `pinguino-ds/src/design/tokens.ts` (colores de marca, handle `@tu_cuenta`, tipografías) y `pinguino-ds/src/design/themes.ts` (temas y paletas).
- **Reglas de unicidad visual:** ajusta los temas, paletas y ventana de no-repetición (`PAIR_WINDOW = 5`) en `src/Plugins/PinguinoContentPlugin/Domain/VisualIdentityPlanner.php`.
- **Escenas y componentes:** revisa `pinguino-ds/DESIGN_SYSTEM.md` y previsualiza tus cambios en vivo con:
  ```bash
  cd pinguino-ds && npm run studio
  ```

### 2. Pilares editoriales, categorías e instrucciones de marca
- **Pilares de contenido:** edita `src/Plugins/PinguinoContentPlugin/Domain/Pillar.php` para definir los ejes de tu cuenta (ej. `frontend`, `ia-aplicada`, `producto`, `finanzas-tech`).
- **Categorías visuales:** ajusta `src/Plugins/PinguinoContentPlugin/Domain/ContentCategory.php` para mapear cada categoría al componente visual que mejor explique tus temas.
- **Tono y reglas editoriales:** actualiza `agent.instructions` en `config/app.php` con tu handle, tono de voz, estructura de CTA y reglas de hashtags.

### 3. Idioma, voz neural y pronunciación (`scripts/generate_voice.py`)
- Cambia la voz por defecto (`es-MX-JorgeNeural` → cualquier voz de `edge-tts --list-voices`, por ejemplo `es-ES-AlvaroNeural`, `es-CO-GonzaloNeural`, `en-US-AndrewNeural`) y la velocidad (`+5%`) en `scripts/generate_voice.py` y `src/Plugins/PinguinoContentPlugin/Operations/ContentOperations.php`.
- Ajusta el diccionario `TECH_PHONETICS` en `scripts/generate_voice.py` y el reemplazo de tu `@handle` dentro de `normalize_for_tts()`.

### 4. Proveedor de IA (Ollama local vs. OpenAI / Gemini / Anthropic)
- **Ollama local (por defecto):** cambia `agent.baseUrl` y `agent.model` en `config/app.php` (por ejemplo `qwen2.5-coder:14b`, `llama3.1:8b`, etc.).
- **API externa con API Key:** declara tu clave fuera de Git:
  ```bash
  php bin/coa provider:declare --key=agent.apiKey --value="<TU_API_KEY>" --sign
  ```
  Luego implementa `App\Plugins\TelegramPlugin\Contract\ContentAdvisorInterface` leyendo `agent.apiKey` y regístralo en `TelegramPlugin::boot()` (o habilita `milpa/ai-gateway` con `php bin/coa capabilities:enable milpa/ai-gateway --sign`).

### 5. Motor de persistencia (`file`, `sqlite` o `mysql`)
Gracias a `milpa/data` (`RepositoryFactory`), cambiar de almacenamiento es un único bloque en `config/app.php`:

```php
'storage' => [
    'driver' => 'sqlite', // o 'file' | 'mysql'
    'path' => __DIR__ . '/../var/app.sqlite',
    // Para MySQL: 'dsn' => 'mysql:host=127.0.0.1;dbname=studio', 'user' => '...', 'password' => '...'
],
```

### 6. Constitución y reglas de gobernanza (`.milpa/foundation.json`)
Si quieres redefinir el propósito y límites de tu instancia, sigue la guía de Milpa en [GUIDE.md](GUIDE.md) y documenta tus decisiones en `docs/adr/` (exclusivo para `ADR-NNN-*.md`) y diseños en `docs/sdd/` (`SDD-NNN-*.md`).

---

## Calidad, pruebas y documentación de arquitectura

```bash
# Suite PHPUnit (dominio, SQLite, Telegram y estructura de docs)
./vendor/bin/phpunit tests/Plugins/ tests/Framework/DocsLayoutTest.php

# Análisis estático PHPStan nivel 6
./vendor/bin/phpstan analyse --memory-limit=512M

# Typecheck del sistema de diseño Remotion
(cd pinguino-ds && npm run typecheck)

# Gates de seguridad, privacidad y estructura de documentación
php scripts/gates/verify-docs-layout.php
php scripts/gates/verify-staged-secrets-and-privacy.php --public-repo
```

### Documentación de arquitectura (D³)

- [docs/decisions.md](docs/decisions.md) — Registro de decisiones probadas (ADR-001 a ADR-010 en `docs/adr/`, exclusivo para ADRs) y decisiones diferidas.
- [docs/GUIA_CONTEXTO_Y_ARQUITECTURA.md](docs/GUIA_CONTEXTO_Y_ARQUITECTURA.md) — Guía completa del flujo editorial, plantillas y separación MCP vs. Telegram.
- [docs/sdd/SDD-001-persistencia-estados-y-publicacion-ig.md](docs/sdd/SDD-001-persistencia-estados-y-publicacion-ig.md) — Persistencia SQLite, estado `paused` y publicación IG.
- [docs/sdd/SDD-002-telegram-bot-y-publicacion-muse-ig.md](docs/sdd/SDD-002-telegram-bot-y-publicacion-muse-ig.md) — Bot de Telegram, guion del usuario y evaluación de publicación externa.
- [docs/sdd/SDD-003-visual-storytelling-uniqueness.md](docs/sdd/SDD-003-visual-storytelling-uniqueness.md) — Unicidad visual y narración por pieza.
- [docs/sdd/SDD-004-mcp-cross-project-topic-mining.md](docs/sdd/SDD-004-mcp-cross-project-topic-mining.md) — Minería y captura de ideas técnicas vía MCP desde proyectos externos.
- [GUIDE.md](GUIDE.md) — Guía general de conceptos de Milpa Framework.

## Licencia

Apache-2.0 — consulta [LICENSE](LICENSE) y [NOTICE](NOTICE).
