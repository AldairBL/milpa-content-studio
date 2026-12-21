# ADR-004: Renderizado dual en Remotion GNOME 2.12 (`GnomeReel` 9:16 y `GnomeSlide` 4:5)

- **Estado:** Decidido (con evidencia)
- **Fecha:** 2026-12-16 (cristalizado del slice del 2026-12-15)

## 1. La decisión

> *Hoy probamos que una misma base de componentes React/GNOME 2.12 en Remotion (`WindowFrame`, `SceneIllustration`, `DesktopBackground`, `TopPanel`, `BottomPanel`) renderiza tanto Reels 9:16 en video MP4 (`GnomeReel`) como carruseles 4:5 en PNG estático (`GnomeSlide`), por lo tanto mantenemos ambos formatos sobre esa base compartida.*

## 2. La evidencia (citada y reproducible)

- **Composiciones registradas:** [Root.tsx](../../remotion/src/Root.tsx#L49-L83) define `GnomeReel` (`1080x1920`, `30fps`), `GnomeCover` (`1080x1920` Still) y `GnomeSlide` (`1080x1350` Still) usando [GnomeSlide.tsx](../../remotion/src/GnomeSlide.tsx#L21-L120) en `staticMode`.
- **Orquestación desde PHP:** [TopicService.php](../../src/Plugins/PinguinoContentPlugin/Service/TopicService.php#L240-L397) escribe props JSON en `storage/remotion-props/` y ejecuta `npx remotion render GnomeReel ...` (timeout 300s) o `npx remotion still GnomeSlide ...` por cada escena (timeout 180s).
- **Verificación reproducible sobre artefactos en disco (ejecutada el 2026-12-16):**
  - `ffprobe` sobre `storage/renders/idempotency-keys-en-apis-de-pago-evita-cobros-du.mp4`:
    `codec_name=h264`, `width=1080`, `height=1920`, `codec_name=aac`, `duration=30.805000` (`3.4M`).
  - `file` sobre `storage/renders/multi-stage-builds-en-docker-reduce-im-genes-de-/slide-{1,2,3}.png`:
    `PNG image data, 1080 x 1350, 8-bit/color RGB, non-interlaced` (`686K`, `760K`, `751K`).

## 3. Límites (qué NO probó)

- No probó `GnomeCover` (está declarado en `Root.tsx:62-68` pero no hay artefacto renderizado en `storage/renders/`).
- No probó desbordamiento visual con más de 3 escenas, títulos largos o más de 5 líneas en `terminalLines`.
- No probó tiempos de renderizado para carruseles de >3 slides ni Reels >31s (el timeout por slide está en 180s y para video en 300s).

## 4. Qué cierra

- Mueve la decisión de compartir componentes visuales GNOME 2.12 entre video 9:16 y carrusel 4:5 (en lugar de mantener dos proyectos o pipelines de diseño separados) de **diferido** a **decidido**.

## 5. Cómo muere (condición de refutación)

> **¿Qué observación invalidaría este ADR?**
> Si `npx remotion render` o `npx remotion still` supera los timeouts configurados (300s / 180s) en temas típicos, o si los ajustes de responsividad/legibilidad entre `1080x1920` y `1080x1350` obligan a duplicar los componentes de escena en árboles separados.

## 6. Qué NO decide

- No decide el diseño ni la generación de portadas (`GnomeCover`), que permanece diferida en [decisions.md](../decisions.md).
- No decide la paralelización del renderizado de slides en `renderPost()` (actualmente secuencial en `foreach`).
