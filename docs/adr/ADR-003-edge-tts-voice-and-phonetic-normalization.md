# ADR-003: Generación de voz y subtítulos con `edge-tts` y normalización fonética

- **Estado:** Decidido (con evidencia)
- **Fecha:** 2026-12-16 (cristalizado del slice del 2026-12-15)

## 1. La decisión

> *Hoy probamos que invocar `scripts/generate_voice.py` desde `TopicService::generateVoice` usando `edge-tts` (`es-MX-JorgeNeural`) y el diccionario `TECH_PHONETICS` produce un archivo `.mp3` y `.vtt` con duración medida, por lo tanto delegamos la síntesis de voz de Reels a este subproceso Python.*

## 2. La evidencia (citada y reproducible)

- **Script de síntesis y diccionario fonético:** [generate_voice.py](../../scripts/generate_voice.py#L18-L114) normaliza tecnicismos en inglés mediante `TECH_PHONETICS` (`idempotency-key`, `request`, `docker`, `kubernetes`, `redis`, etc.), sintetiza audio con `edge_tts.Communicate`, genera subtítulos con `edge_tts.SubMaker` y mide duración con `ffprobe` (o fallback `.vtt`).
- **Integración PHP:** [TopicService.php](../../src/Plugins/PinguinoContentPlugin/Service/TopicService.php#L169-L235) ejecuta `python3 scripts/generate_voice.py` mediante `Symfony\Component\Process\Process` con timeout de 120s y decodifica `duration_sec` por stdout.
- **Artefactos verificados en disco (2026-12-16):**
  - `remotion/public/audio/idempotency-keys-en-apis-de-pago-evita-cobros-du.mp3` (`181K`, modificado 2026-12-15 16:08).
  - `remotion/public/audio/idempotency-keys-en-apis-de-pago-evita-cobros-du.vtt` (`669B`, modificado 2026-12-15 16:08).
  - `remotion/public/audio/smoke-test.mp3` (`55K`) y `smoke-test.vtt` (`173B`).
  - [topics.json](../../storage/data/topics.json#L68-L69) registra `audioPath` y `audioDurationSec: 30.77` para el tema `#1`.

## 3. Límites (qué NO probó)

- No probó funcionamiento sin conexión a internet (requiere el servicio remoto de Microsoft Edge TTS).
- No probó la calidad de pronunciación en tecnicismos fuera de los 33 patrones definidos actualmente en `TECH_PHONETICS`.
- No probó que el archivo `.vtt` generado sea consumido o renderizado visualmente por Remotion (`GnomeReel`).

## 4. Qué cierra

- Mueve la elección de motor TTS inicial (local offline vs `edge-tts` vía Python) de **diferido** a **decidido** para la generación actual de Reels.

## 5. Cómo muere (condición de refutación)

> **¿Qué observación invalidaría este ADR?**
> Si el endpoint de `edge-tts` bloquea o limita peticiones en el flujo habitual, si una actualización rompe `SubMaker`, o si más del 10% de los tecnicismos en guiones nuevos requieren re-grabación manual pese a agregarse a `TECH_PHONETICS`.

## 6. Qué NO decide

- No decide el renderizado visual de subtítulos `.vtt` dentro de `GnomeReel` (permanece diferido en [decisions.md](../decisions.md)).
- No decide la migración a un motor TTS 100% local (p. ej. Piper/Kokoro) si `edge-tts` falla en el futuro.
