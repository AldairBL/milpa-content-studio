# ADR-007 — `pinguino-ds` como sistema de diseño principal y apoyos visuales por categoría

- **Estado:** Aceptada
- **Fecha:** 2026-12-16
- **Reemplaza:** Renderizado inicial en `remotion/` ([ADR-004](ADR-004-remotion-gnome2-dual-target-rendering.md) en cuanto al proyecto Remotion activo)

## Contexto y lo que probamos
El primer prototipo en `remotion/` carecía de variedad visual por categoría editorial, fondos consistentes de escritorio y marca de agua unificada. Hoy probamos que `pinguino-ds/` (`Reel` 9:16 y `Post` 4:5) conectado desde `TopicService` y tipado por `ContentCategory` (`tips`, `roadmap`, `noticias`, `devops`) unifica la identidad de `@elpinguinoconsombrero`, mantiene el escritorio GNOME 2005 con fondos alternados y dock en Reels, y elimina tiempos muertos al escalonar animaciones a lo largo de `durationInFrames`.

## Decisión (en pasado)
1. Establecimos `pinguino-ds/` como proyecto Remotion principal en [TopicService.php](../../src/Plugins/PinguinoContentPlugin/Service/TopicService.php) (`generateVoice()` escribe en `pinguino-ds/public/audio/`, `renderVideo()` renderiza `Reel` con tema fijo `gnome2005`, `renderPost()` renderiza `Post` 4:5).
2. Introdujimos [ContentCategory.php](../../src/Plugins/PinguinoContentPlugin/Domain/ContentCategory.php) para persistir en cada `Topic` su apoyo visual obligatorio: `tips`/`devops` → terminal, `roadmap` → [PipelineScene.tsx](../../pinguino-ds/src/scenes/PipelineScene.tsx), `noticias` → [BrowserWindow.tsx](../../pinguino-ds/src/components/BrowserWindow.tsx).
3. Fijamos marca de agua permanente (`<Watermark />` en [Reel.tsx](../../pinguino-ds/src/compositions/Reel.tsx) y `LogoBadge` en [Post.tsx](../../pinguino-ds/src/compositions/Post.tsx)), wallpapers deterministas por `seed` + dock de aplicaciones en [Desktop.tsx](../../pinguino-ds/src/components/Desktop.tsx), y persistimos las reglas (incluyendo transcripción fonética en `script_30s` y copy con hashtags populares) en [config/app.php](../../config/app.php#L121-L123) y [SKILL.md](../../.gemini/skills/pinguino-design-system/SKILL.md).

## Evidencia citada
- `pinguino-ds` `npm run typecheck` (`tsc --noEmit`): 0 errores tras incorporar `PipelineScene`, `BrowserWindow`, `WallpaperProvider` y dock.
- Renderizado real de carrusel `#2` vía MCP `post_render`: `slide-1.png` a `slide-4.png` verificados con `file` (`PNG image data, 1080 x 1350`).
- `./vendor/bin/phpunit tests/Plugins/PinguinoContentPluginTest.php` (`OK (5 tests, 48 assertions)`) y `./vendor/bin/phpstan analyse` (`[OK] No errors`).

## Límites intactos (lo que NO probó)
- La intro con imagen externa personalizada (`pinguino-ds/public/covers/<slug>.png|jpg`) tiene soporte implementado en `TopicService::findCoverImage()` y `BrandScene`, pero no se probó con un archivo de imagen externo en disco (se usó `TopicVisual` SVG/HTML).

## Condición de refutación (Cómo muere este ADR)
Esta decisión queda refutada si las escenas de `pinguino-ds` producen desbordamiento visual en alguna categoría o si la sincronización proporcional por `audioDurationSec` desajusta narración y cambio de escena en Reels >40s.
