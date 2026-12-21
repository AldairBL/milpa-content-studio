---
name: pinguino-design-system
description: >-
  Sistema de diseño principal de @elpinguinoconsombrero (pinguino-ds) para crear
  Reels 9:16 e imágenes/carruseles 4:5 en Remotion con marca de agua de perfil
  siempre visible. Úsalo siempre que se redacte, diseñe o renderice contenido IG.
---

# Sistema de Diseño Principal: `pinguino-ds`

Todo el contenido visual del estudio usa **`pinguino-ds/`** ([DESIGN_SYSTEM.md](../../../pinguino-ds/DESIGN_SYSTEM.md)) como sistema de diseño principal.

## Reglas invariantes
1. **Identidad y marca de agua:**
   - Colores base: marino `#243447`, cian neón `#22E4FF`, rojo sombrero `#E3262B`, naranja `#F6A81C`, blanco (`pinguino-ds/src/design/tokens.ts`).
   - Handle: `@elpinguinoconsombrero`.
   - **Fondo de Reels:** siempre escritorio **`gnome2005`** (barras superior/inferior GNOME, iconos de escritorio y ventanas Clearlooks simulando una pantalla de PC).
   - **Intro del Reel:** muestra una vista visual acorde al tema/categoría (o imagen en `pinguino-ds/public/covers/<slug>.png|jpg`) + título y gancho en grande aprovechando todo el espacio (nunca la tarjeta de foto de perfil).
   - **Foto de perfil siempre visible:** `<Watermark />` en `pinguino-ds/src/compositions/Reel.tsx` se renderiza sobre todo el Reel, y `<LogoBadge />` en `pinguino-ds/src/compositions/Post.tsx` en el footer de todas las imágenes.
   - Zonas seguras IG Reels: `top: 220`, `bottom: 380`, `side: 64`.
2. **Temas (`theme`):** `gnome2005`, `neon`, `ide`, `flat`, o `auto` (determinista por `seed` = `topic.slug`).
3. **Voz:** `scripts/generate_voice.py` guarda `.mp3` y `.vtt` en `pinguino-ds/public/audio/`, y `Reel` sincroniza la duración de escenas con `audioDurationSec`.

## Apoyo visual obligatorio por categoría (`category` en Milpa)
Al proponer un tema (`topics:propose`), asigna `category` (`tips` | `roadmap` | `noticias` | `devops`). Milpa persiste esta regla y `TopicService` aplica el apoyo visual correspondiente dentro de `pinguino-ds`:
- **`tips`:** Terminal (`Reel`: `terminal` | `Post`: `tip`)
- **`roadmap`:** Pipeline visual de etapas conectadas (`Reel`: `pipeline` | `Post`: `pipeline`)
- **`noticias`:** Navegador con ventana de noticia y URL (`Reel`: `news` con `layout: "browser"` | `Post`: `news`)
- **`devops`:** Terminal (`Reel`: `terminal` | `Post`: `tip`)

## Regla de Voz y Pronunciación (`script_30s` para `edge-tts`)
- En `script_30s`, **todo término, acrónimo o tecnicismo en inglés debe escribirse con su transcripción fonética al español** para que la voz `es-MX-JorgeNeural` lo pronuncie de forma natural y entendible.
- Ejemplos: `Kubernetes` → `kubernétis`, `Docker` → `dóker`, `graceful shutdown` → `gréisful shátdaun`, `SIGTERM` → `sigtérm`, `pod` → `pód`, `deploy` → `diplói`, `request` → `ricuest`, `endpoint` → `éndpoint`, `pipeline` → `páip-lain`, `timeout` → `taimaut`, `zero downtime` → `síro dáuntaim`, `health check` → `jélth chek`, `build` → `bíld`, `cache` → `caché`, `JWT` → `jota doble u te`, `JSON` → `yéison`.
- **Solo en `script_30s`:** en `title`, `hook`, `ig_caption` y `scenes` (texto visual) conserva la ortografía técnica original en inglés.

## Copy y Hashtags de Instagram (obligatorio en cada tema)
Cada vez que se genere contenido para un tema (`content:draft`), se debe definir:
1. **`ig_caption`:** descripción lista para copiar y pegar en Instagram (gancho inicial, resumen claro con viñetas/emojis, pregunta o CTA para comentarios, y al final el bloque de hashtags populares).
2. **`ig_hashtags`:** lista con los **hashtags de mayor popularidad y alcance** para el nicho tech/dev combinados con los específicos del tema (ej. `#programming`, `#coding`, `#softwareengineering`, `#developer`, `#devops`, `#linux`, `#tech`, `#programacion`, más 2-4 hashtags de nicho exacto y `#elpinguinoconsombrero`).

## Esquemas al llamar `content:draft`
- **Para Reels (`reel-30s`):** lista de escenas `pinguino-ds`:
  - `{"type": "intro", "durationSec": 2.5}`
  - `{"type": "tip", "data": {"kicker": "...", "title": "...", "filename": "...", "code": "...", "caption": "..."}}`
  - `{"type": "news", "data": {"tag": "...", "headline": "...", "bullets": ["..."], "source": "..."}}`
  - `{"type": "terminal", "data": {"kicker": "...", "title": "...", "lines": [{"cmd": "...", "out": ["..."]}]}}`
  - `{"type": "outro", "durationSec": 3.0, "data": {"cta": "Sígueme para más tips de código"}}`
- **Para Post/Carrusel (`post-ig`):** lista de slides `pinguino-ds`:
  - `{"kind": "cover"|"tip"|"news"|"list", "title": "...", "kicker": "...", "subtitle": "...", "code": "...", "filename": "...", "items": ["..."], "source": "..."}`

## Renderizado gobernado
- Voz: `php bin/coa reel:voice --id=<id>`
- Video Reel: `php bin/coa reel:render --id=<id> --sign` (renderiza `pinguino-ds` composición `Reel`)
- Carrusel/Imagen: `php bin/coa post:render --id=<id> --sign` (renderiza `pinguino-ds` composición `Post`)
