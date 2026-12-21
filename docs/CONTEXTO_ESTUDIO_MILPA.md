# Contexto del proyecto `pinguino-content` para estudio de Milpa

> Documento de traspaso para la sesión de estudio en `/estudio`. El desarrollo técnico de contenido IG (Remotion, voz y operaciones) continúa en la sesión de `pinguino-content`.

## 1. Qué es el proyecto
- **Proyecto:** `milpa-content-studio` (creado originalmente como `pinguino-content`)
- **Propósito:** App en **Milpa Framework (`0.55.4`)** para orquestar de forma gobernada la creación de contenido técnico para Instagram (`@elpinguinoconsombrero`):
  - **Reels 9:16 (`1080×1920`)**: guion → voz con Python (`edge-tts`) → render MP4 con Remotion (`GnomeReel`).
  - **Carruseles 4:5 (`1080×1350`)**: copy/slides → render PNG con Remotion (`GnomeSlide`).

## 2. Piezas de Milpa activas en el proyecto
- **Capabilities instaladas (`php bin/coa capabilities`):**
  - `milpa/core`, `milpa/command` (CLI + MCP desde `ContentOperations`), `milpa/auth` (identidad y firmas GPG), `milpa/data` (persistencia JSON en `storage/data/topics.json`), `milpa/filtered-queries`, `milpa/state-machine` (`TopicStateMachine`), `milpa/mcp-server`, `milpa/phpstan-rules`, `milpa/testing`, `milpa/tool-runtime` y `milpa/admin` (`AdminPlugin` en `/milpa/admin`).
- **Plugins activos (`config/plugins.php`):**
  - `PluginManagementPlugin`
  - `HelloPlugin`
  - `PinguinoContentPlugin` (10 operaciones en `ContentOperations`: `topics:list`, `topics:propose`, `topics:prioritize`, `topics:approve`, `content:draft`, `reel:voice`, `reel:render`, `post:render`, `topics:publish`, `topics:discard`)
  - `OperationsHttpPlugin`
  - `PasskeyPlugin` (WebAuthn en `/webauthn/*`)
  - `AdminPlugin` (panel web en `/milpa/admin`, protegido con `PasskeyGateMiddleware` y `origins` en `config/app.php` incluyendo `http://localhost:8080`)
- **Máquina de estados (`src/Plugins/PinguinoContentPlugin/Domain/TopicStateMachine.php`):**
  - Estados activos: `idea` → `prioritized` → `approved` → `scripted` → `audio_ready` → `rendered`
  - Estados terminales: `published`, `discarded`
  - Guardas fail-closed: `approve` exige `approvedBy`; `reel-30s` exige `audio_ready` antes de `render_video` y `rendered` antes de `publish`; `post-ig` usa `render_post` directo desde `scripted`.

## 3. Documentación y ADRs existentes
- `docs/decisions.md` — Decision Log (decisiones aceptadas y diferidas)
- `docs/adr/ADR-001-command-as-atom-milpa-operations.md`
- `docs/adr/ADR-002-editorial-state-machine-fail-closed-guards.md`
- `docs/adr/ADR-003-edge-tts-voice-and-phonetic-normalization.md`
- `docs/adr/ADR-004-remotion-gnome2-dual-target-rendering.md`

## 4. Temas / dudas de Milpa que surgieron hoy
- Diferencia entre **"greenhouse"** (repositorio interno de decisiones/evidencia de `getmilpa`) y el **panel web de la app** (`milpa/admin` en `/milpa/admin`).
- Qué significa **fundar la app** (`foundation:found` → `.milpa/foundation.json` y `.milpa/decisions/0001-fundacion.md`).
- Cómo funciona el **modelo de identidad y ceremonias** en Milpa: firmas GPG (`--sign`), invitaciones de un solo uso (`identity:invite --sign`), passkeys (`PasskeyPlugin` + `PasskeyGateMiddleware` + `passkey.origins`) y el contraste entre `gate: loopback` vs `gate: passkey`.
- Cómo se conectan **operaciones, máquina de estados y panel admin** (por qué `PinguinoContentPlugin` aparece en `/milpa/admin/s/plugins` pero no tiene sección propia en el menú lateral hasta declarar una `AdminSection`).
