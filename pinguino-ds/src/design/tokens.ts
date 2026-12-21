// ─────────────────────────────────────────────────────────────
// TOKENS DE MARCA — "El Pingüino con Sombrero · Dev Studio"
// Todo lo que sea color base, tipografía y medidas vive aquí.
// ─────────────────────────────────────────────────────────────
export const FPS = 30;

export const FORMATS = {
  reel: { width: 1080, height: 1920 }, // 9:16
  post: { width: 1080, height: 1350 }, // 4:5 (feed / carrusel)
  square: { width: 1080, height: 1080 }, // 1:1
} as const;
export type FormatId = keyof typeof FORMATS;

export const brand = {
  navy: "#243447", // fondo del logo
  navyDeep: "#17222F",
  cyan: "#22E4FF", // anillo neón
  red: "#E3262B", // sombrero
  orange: "#F6A81C", // pico y patas de Tux
  white: "#FFFFFF",
  ink: "#0E1621",
  cream: "#F6F1E7",
  green: "#7CE38B", // salida OK de terminal
  yellow: "#FFD34D",
} as const;

export const channel = {
  name: "El Pingüino con Sombrero",
  sub: "DEV STUDIO",
  tagline: "CODE • ARCHITECTURE • TIPS",
  handle: "@elpinguinoconsombrero",
} as const;

export const fonts = {
  display: `"Montserrat", sans-serif`, // títulos (como el logo)
  mono: `"JetBrains Mono", monospace`, // código / terminal
  ui: `"Ubuntu", sans-serif`, // chrome de ventanas GNOME
} as const;

// Zonas seguras de Instagram Reels (1080x1920): la UI de IG tapa estas áreas.
export const SAFE = { top: 220, bottom: 380, side: 64 } as const;
