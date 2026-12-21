# ADR-010 — Blindaje de texto, velocidad dinámica de tipeo y saneamiento TTS en `pinguino-ds` y `generate_voice.py`

- **Estado:** Aceptada
- **Fecha:** 2026-12-17
- **Amplía:** [ADR-003](ADR-003-edge-tts-voice-and-phonetic-normalization.md) y [ADR-007](ADR-007-pinguino-ds-principal-and-category-visuals.md)
- **Relacionada con:** [SDD-002](../sdd/SDD-002-telegram-bot-y-publicacion-muse-ig.md)

## Contexto y lo que probamos
Al renderizar Reels generados automáticamente vía Telegram + Ollama (`#9`), detectamos tres fallos reales de calidad: (1) escenas con `data` mal estructurado provocaban `TypeError: Cannot read properties of undefined (reading 'slice')` en Remotion; (2) `CodeBlock` (`whiteSpace: "pre"`) recortaba líneas largas contra el borde de la ventana y el outro de `BrandScene` empezaba su línea 4 en el frame `70/90` cortando el CTA a mitad de frase; y (3) hashtags `#`, arrobas `@` y escritura fonética (`Diplói`) se colaban en `ig_caption` o eran leídos literalmente por `edge-tts`. Hoy probamos que blindar el esquema de escenas en PHP, escalar dinámicamente la velocidad de tipeo y el salto de línea en `pinguino-ds`, y centralizar el saneamiento + fonética TTS exclusivamente en `scripts/generate_voice.py` corrige los tres fallos para todo video futuro.

## Decisión (en pasado)
1. Ajustamos [CodeBlock.tsx](../../pinguino-ds/src/components/CodeBlock.tsx), [TerminalScene.tsx](../../pinguino-ds/src/scenes/TerminalScene.tsx) y [BrandScene.tsx](../../pinguino-ds/src/scenes/BrandScene.tsx) para aplicar `whiteSpace: "pre-wrap"` + `overflowWrap: "anywhere"` y calcular dinámicamente `cps` a partir de `durationInFrames`, además de proteger `useTyped()` contra `undefined` en [anim.tsx](../../pinguino-ds/src/design/anim.tsx).
2. Añadimos validación estricta por tipo de escena y saneamiento de escritura fonética y símbolos de habla en [OllamaContentAdvisor.php](../../src/Plugins/TelegramPlugin/Client/OllamaContentAdvisor.php), `code` garantizado en [ScriptSceneBuilder.php](../../src/Plugins/PinguinoContentPlugin/Domain/ScriptSceneBuilder.php) y normalización defensiva de props en `TopicService::buildReelScenes()` ([TopicService.php](../../src/Plugins/PinguinoContentPlugin/Service/TopicService.php)).
3. Extendimos `normalize_for_tts()` en [generate_voice.py](../../scripts/generate_voice.py) para eliminar `#hashtags`, URLs, markdown y emojis y expandir `@elpinguinoconsombrero` a `"El Pingüino con Sombrero"` antes de aplicar `TECH_PHONETICS` en `edge-tts`, manteniendo limpios los textos visibles en Telegram e Instagram.

## Evidencia citada
- `(cd pinguino-ds && npm run typecheck)` (`tsc --noEmit`): `0` errores tras los cambios en `CodeBlock`, `TerminalScene`, `BrandScene` y `anim`.
- Prueba en Python de `normalize_for_tts("Hola, somos @elpinguinoconsombrero. Hoy Docker y Kubernetes! 🚀 #devops #microservicios")`: devolvió `"Hola, somos El Pingüino con Sombrero. Hoy dóker y kubernétis!"` (`assert "#" not in out and "@" not in out and "🚀" not in out`).
- Re-render real del tema `#9` (`Migrando a Microservicios: Guía paso a paso`) con voz regenerada (`32s`, `messageId: 30`) y visual re-renderizado (`19s`, `messageId: 31`) sin errores de Remotion, sin lectura de `#`/`@`, con ajuste de línea en ventana y CTA completo en el outro.
- `./vendor/bin/phpunit tests/Plugins/` (`OK (52 tests, 282 assertions)`, incluyendo `testScriptSceneBuilderAlwaysEmitsSchemaSafePinguinoDsScenes`) y `./vendor/bin/phpstan analyse --memory-limit=512M` (`[OK] No errors`).

## Límites intactos (lo que NO probó)
- No se probó desbordamiento **vertical** en escenas `tip` o `terminal` con bloques extensos (>20 líneas o >300 caracteres en una sola ventana).
- Los subtítulos `.vtt` generados por `generate_voice.py` continúan sin renderizarse sobre el video en `Reel.tsx`.

## Condición de refutación (Cómo muere este ADR)
Esta decisión queda refutada si textos largos dentro de una escena `tip`/`terminal` se recortan verticalmente dentro de `Window` (`overflow: hidden`) o si el escalado dinámico de `cps` supera ~90 caracteres por segundo haciendo ilegible la animación en pantalla, obligando a dividir automáticamente una escena larga en múltiples sub-escenas.

## Qué NO decide
- No decide subtítulos animados quemados desde `.vtt` ni portadas generadas automáticamente en `covers/`.
