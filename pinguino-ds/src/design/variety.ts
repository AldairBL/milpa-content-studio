import { resolveThemeWithPlan, Theme, THEME_IDS, ThemeId, VisualPlan } from "./themes";
import { FPS } from "./tokens";

// ── RNG con semilla: misma semilla = mismo resultado (reproducible) ──
export const makeRng = (seed: string) => {
  let h = 1779033703 ^ seed.length;
  for (let i = 0; i < seed.length; i++) {
    h = Math.imul(h ^ seed.charCodeAt(i), 3432918353);
    h = (h << 13) | (h >>> 19);
  }
  let a = h >>> 0;
  return () => {
    a |= 0; a = (a + 0x6d2b79f5) | 0;
    let t = Math.imul(a ^ (a >>> 15), 1 | a);
    t = (t + Math.imul(t ^ (t >>> 7), 61 | t)) ^ t;
    return ((t ^ (t >>> 14)) >>> 0) / 4294967296;
  };
};
export const pick = <T,>(rng: () => number, arr: readonly T[], avoid?: T): T => {
  const pool = arr.filter((x) => x !== avoid);
  const list = pool.length ? pool : arr;
  return list[Math.floor(rng() * list.length)];
};

// ── Layouts disponibles por tipo de escena ──
export const LAYOUTS = {
  intro: ["badge", "boot"],
  tip: ["center", "split", "fullcode"],
  news: ["browser", "notification", "headline", "ticker"],
  terminal: ["window", "visual"],
  pipeline: ["vertical", "cards"],
  outro: ["badge", "boot"],
} as const;
export type SceneType = keyof typeof LAYOUTS;
export const POST_LAYOUTS = ["poster", "card", "split"] as const;

const DEFAULT_SECONDS: Record<SceneType, number> = { intro: 2.5, tip: 8, news: 7, terminal: 8, pipeline: 8, outro: 3 };

// ── Especificación del reel (esto es lo que se escribe en el JSON) ──
export type SceneSpec = {
  type: SceneType;
  durationSec?: number;
  layout?: string;
  data?: Record<string, any>;
};
export type ReelSpec = {
  theme?: ThemeId | "auto";
  seed?: string;
  avoidTheme?: ThemeId; // pon aquí el tema del reel anterior para no repetir
  visualPlan?: VisualPlan;
  music?: string; // archivo dentro de /public
  audioFile?: string; // voz generada en /public (ej. audio/mi-reel.mp3)
  audioDurationSec?: number; // duración exacta del audio para sincronizar escenas
  clock?: string; // fecha/hora del panel GNOME al momento de generar el video
  scenes: SceneSpec[];
};
export type ResolvedScene = SceneSpec & { layout: string; frames: number };

export const resolveReel = (spec: ReelSpec): { theme: Theme; scenes: ResolvedScene[] } => {
  const seed = spec.seed ?? JSON.stringify(spec.scenes).slice(0, 200);
  const rng = makeRng(seed);
  const theme = resolveThemeWithPlan(spec.theme, spec.visualPlan, () => pick(rng, THEME_IDS, spec.avoidTheme));
  const lastLayout: Partial<Record<SceneType, string>> = {};
  const rawScenes = spec.scenes.map((s) => {
    const layout = s.layout ?? pick(rng, LAYOUTS[s.type], lastLayout[s.type]);
    lastLayout[s.type] = layout;
    return { ...s, layout, frames: Math.max(1, Math.round((s.durationSec ?? DEFAULT_SECONDS[s.type]) * FPS)) };
  });

  if (spec.audioDurationSec && spec.audioDurationSec > 0 && rawScenes.length > 0) {
    const targetFrames = Math.ceil(spec.audioDurationSec * FPS);
    const currentFrames = rawScenes.reduce((n, s) => n + s.frames, 0);
    if (currentFrames > 0 && currentFrames !== targetFrames) {
      let assigned = 0;
      const scaled = rawScenes.map((s, idx) => {
        if (idx === rawScenes.length - 1) {
          return { ...s, frames: Math.max(1, targetFrames - assigned) };
        }
        const f = Math.max(1, Math.round((s.frames / currentFrames) * targetFrames));
        assigned += f;
        return { ...s, frames: f };
      });
      return { theme, scenes: scaled };
    }
  }

  return { theme, scenes: rawScenes };
};

export const totalFrames = (spec: ReelSpec) => resolveReel(spec).scenes.reduce((n, s) => n + s.frames, 0);
