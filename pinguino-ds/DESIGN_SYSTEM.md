# Sistema de diseño · El Pingüino con Sombrero — Dev Studio

Un solo sistema para reels (Remotion) e imágenes (stills de Remotion, estilo Canva).
Lo que se repite siempre es la **marca**; lo que cambia es el **tema** y el **layout**.

## 1. Lo que NUNCA cambia (identidad)
- Colores base: marino `#243447`, cian neón `#22E4FF`, rojo sombrero `#E3262B`, naranja `#F6A81C`, blanco.
- Tipografías: Montserrat (títulos, como el logo) · JetBrains Mono (código/terminal) · Ubuntu (ventanas GNOME).
- Insignia circular del pingüino (arriba a la derecha en reels, abajo en imágenes).
- Mascota 3D animada (`<Penguin3D />` desde `public/models/pinguino-con-sombrero.glb`): protagonista en `intro` (`Wave` con anillo neón) y `outro` (`Celebrate`/`Turnaround`), y presentador animado en esquina inferior (`Type`/`Talk`) en todas las escenas de contenido de `Reel`.
- Intro y cierre con el pingüino 3D, y tu @ al final.
- Zonas seguras de Instagram: 220 px arriba, 380 px abajo, 64 px a los lados (`SAFE` en `tokens.ts`).
- Todo está en `src/design/tokens.ts`.

## 2. Lo que SÍ cambia (variedad)
### Temas (`src/design/themes.ts`)
| id | Look | Úsalo para |
|---|---|---|
| `gnome2005` | Escritorio GNOME 2: paneles, ventana azul, iconos | Noticias Linux, nostalgia (tu estilo clásico) |
| `neon` | Marino + anillo cian, ventanas con brillo | Contenido de marca, arquitectura |
| `ide` | Editor oscuro con pestañas | Tips de código |
| `flat` | Crema, bordes gruesos, sombra dura (Canva) | Portadas, listas, carruseles |
| `fedora` | Fedora Workstation · GNOME Adwaita Dark, dock flotante inferior, ondas azules y transición *Vista Actividades* | Reels y carruseles de Linux, servidores y arquitectura |
| `ubuntu` | Ubuntu · Yaru, wallpaper aubergine/naranja, dock vertical izquierdo, botón cerrar naranja y transición *Alt+Tab* | Reels y carruseles de terminal, DevOps y productividad |
| `mint` | Linux Mint · Cinnamon, franjas verdes diagonales, barra inferior con menú `lm` + pestañas y transición *Minimizar/Restaurar* | Reels y carruseles de herramientas, guías y checklists |
| `pop_os` | Pop!_OS · COSMIC, wallpaper espacial turquesa/ámbar, barra superior Workspaces + indicador `TILE`, dock flotante con launcher `P!` y transición *COSMIC Launcher + Auto-Tiling* | Reels y carruseles de productividad, arquitectura y flujos modernos |
| `omarchy` | Omarchy · Arch + Hyprland (Tokyo Night), barra Waybar con workspaces `1..5`, ventanas tiling con borde luminoso azul/violeta, sin íconos de escritorio y transición *Hyprland Workspace Slide* | Reels y carruseles de terminal, Neovim, dev tools y sistemas minimalistas |

### Paletas (`src/design/themes.ts → PALETTES`)
`sombrero`, `aurora`, `terminal`, `solar`, `fedora`, `yaru`, `cinnamon`, `cosmic`, `tokyonight`.

### Layouts por escena (`src/design/variety.ts → LAYOUTS`)
- `intro` / `outro`: `badge`, `boot`
- `tip`: `center`, `split`, `fullcode`
- `news`: `notification`, `headline`, `ticker`
- `terminal`: `window`, `fullscreen`
- Imágenes: `poster`, `card`, `split`

### Cómo se elige
El núcleo editorial asigna y persiste en cada tema un `visualPlan` con `theme`, `palette`, `pattern`, `composition`, `motion`, `signature` y `assignedAt`, compartido entre MCP, Telegram y guiones manuales. Una re-renderización reutiliza el plan; el asignador evita repetir cualquier huella (`signature`) del historial y evita repetir la pareja `theme + palette` dentro de las cinco asignaciones recientes (en modo fail-closed ante planes inválidos).

**Estado actual de aplicación visual:**
- `theme` y `palette` se aplican en `Reel` y `Post` (en `Reel` el escritorio GNOME + dock se conserva siempre visible y el tema/paleta estiliza ventanas, acentos y fondo).
- `pattern` (`grid` | `orbit` | `blueprint`) y `motion` (`snap` | `flow` | `build`) se aplican activamente en `Reel` (trama procedural del escritorio y curva de movimiento en `anim.tsx`).
- `composition` (`poster` | `card` | `split`) se aplica hoy en `Post` (prevaleciendo sobre `spec.layout` cuando existe `visualPlan`); en `Reel` aún no gobierna layouts.

`seed` mantiene reproducibles los recursos derivados. Para pruebas o specs independientes sin `visualPlan`, `theme: "auto"` sigue eligiendo con semilla y `avoidTheme` sigue disponible como fallback.

## 3. Cómo crear un reel
1. Copia `specs/reel-tip.json` y cambia el contenido.
2. Previsualiza: `npm run studio`.
3. Renderiza: `npx remotion render src/index.ts Reel out/mi-reel.mp4 --props=./specs/mi-reel.json`

Escenas disponibles y sus `data`:
- `tip`: `kicker`, `title`, `code`, `filename`, `caption`
- `news`: `tag`, `headline`, `bullets[]`, `source`, `icon`
- `terminal`: `kicker`, `title`, `lines[{cmd, out[]}]`
- `intro` / `outro`: `cta`

## 4. Cómo crear una imagen / carrusel
`kind`: `cover` | `tip` | `news` | `list`. Formatos: `Post` (4:5), `PostSquare` (1:1), `Story` (9:16).
`npx remotion still src/index.ts Post out/slide-1.png --props=./specs/post-cover.json`
Para carruseles, una spec por slide con el mismo `seed` y `theme` fijo, y `page: "1/5"`.

## 5. Cómo ampliar
- **Nuevo tema**: añade una entrada en `THEMES` y su `chrome` en `Window.tsx`, `Desktop.tsx` y `Toast.tsx`.
- **Nuevo layout**: añade el nombre en `LAYOUTS` y una rama en la escena correspondiente.
- **Nueva escena**: crea `scenes/XScene.tsx`, regístrala en `Reel.tsx` y en `LAYOUTS`.

## 6. Pendientes antes del primer render
- Cambia `channel.handle` en `tokens.ts` por tu @ real.
- Si la insignia circular no queda centrada, ajusta `CROP` en `components/Brand.tsx`.
- Música opcional: pon el mp3 en `public/` y agrega `"music": "archivo.mp3"` a la spec.
