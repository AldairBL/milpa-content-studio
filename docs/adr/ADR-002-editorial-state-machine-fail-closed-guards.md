# ADR-002: Máquina de estados editorial con guardas fail-closed (`TopicStateMachine`)

- **Estado:** Decidido (con evidencia)
- **Fecha:** 2026-12-16 (cristalizado del slice del 2026-12-15)

## 1. La decisión

> *Hoy probamos que `TopicStateMachine` bloquea de forma fail-closed la redacción sin aprobación previa y la publicación de Reels sin renderizado previo, por lo tanto el ciclo de vida editorial se gobierna exclusivamente mediante transiciones declarativas con guardas.*

## 2. La evidencia (citada y reproducible)

- **Definición de estados y guardas:** [TopicStateMachine.php](../../src/Plugins/PinguinoContentPlugin/Domain/TopicStateMachine.php#L16-L168) define 6 estados activos (`idea`, `prioritized`, `approved`, `scripted`, `audio_ready`, `rendered`) y 2 terminales (`published`, `discarded`).
- **Guardas verificadas:**
  - `approve` exige `approvedBy` no vacío ([TopicStateMachine.php](../../src/Plugins/PinguinoContentPlugin/Domain/TopicStateMachine.php#L46-L53)).
  - `draft` exige estado `approved` (o re-edición desde `scripted`/`audio_ready`/`rendered`), `igCaption` no vacío y, para `reel-30s`, `script30s` + mínimo 2 `scenes` ([TopicStateMachine.php](../../src/Plugins/PinguinoContentPlugin/Domain/TopicStateMachine.php#L56-L85)).
  - `publish` exige estado `rendered` cuando el formato es `reel-30s` ([TopicStateMachine.php](../../src/Plugins/PinguinoContentPlugin/Domain/TopicStateMachine.php#L142-L154)).
- **Verificación reproducible (ejecutada el 2026-12-16):**
  - `./vendor/bin/phpunit tests/Plugins/PinguinoContentPluginTest.php` → `testStateMachineGuardsEnforceHumanApprovalAndOrder()` ([PinguinoContentPluginTest.php](../../tests/Plugins/PinguinoContentPluginTest.php#L26-L79)) comprueba el rechazo de `draft` antes de `approve`, rechazo de `approve` con `approvedBy: ''`, y rechazo de `publish` en `reel-30s` antes de `rendered`.
  - [topics.json](../../storage/data/topics.json#L8-L153) muestra los temas `#1` (`reel-30s`) y `#2` (`post-ig`) en estado `rendered` con `approvedBy: "aldair"`.

## 3. Límites (qué NO probó)

- No probó autenticación real de quién ejecuta `approve`: cualquier string no vacío pasa la guarda de `approvedBy` (`TopicStateMachine.php:47-50`).
- No tiene pruebas automatizadas en PHPUnit para las transiciones `prioritize`, `discard`, `generate_voice`, `render_video`, `render_post` ni para `publish` en formato `post-ig`.

## 4. Qué cierra

- Mueve la decisión de modelar el flujo editorial como máquina de estados declarativa (en lugar de validaciones dispersas en servicios) de **diferido** a **decidido**.

## 5. Cómo muere (condición de refutación)

> **¿Qué observación invalidaría este ADR?**
> Si un agente o llamador logra publicar o redactar contenido saltándose una guarda sin autorización externa real, o si incorporar nuevos formatos de contenido (p. ej. hilos o carruseles con audio) genera una explosión combinatoria de estados/transiciones que duplique guardas entre formatos.

## 6. Qué NO decide

- No decide cómo se autentica o firma la identidad humana en `approvedBy` (permanece diferido en [decisions.md](../decisions.md)).
- No decide las transiciones necesarias para publicación externa automática en Instagram.
