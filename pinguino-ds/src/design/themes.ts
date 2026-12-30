import { brand } from "./tokens";

export type ThemeId = "gnome2005" | "neon" | "ide" | "flat" | "fedora" | "ubuntu" | "mint" | "pop_os" | "omarchy";

export type Theme = {
  id: ThemeId;
  label: string;
  /** Tipo de ventana/crómo que dibuja <Window /> y <Desktop /> */
  chrome: "gnome" | "neon" | "ide" | "flat" | "fedora" | "ubuntu" | "mint" | "pop_os" | "omarchy";
  bg: string; // fondo CSS completo
  text: string; // texto sobre el fondo
  muted: string;
  accent: string;
  accent2: string;
  onAccent: string; // texto sobre accent
  codeBg: string;
  codeText: string;
  radius: number;
  syntax: { keyword: string; string: string; comment: string; fn: string; num: string; variable: string };
};

export const THEMES: Record<ThemeId, Theme> = {
  // El estilo de tus videos anteriores: escritorio GNOME 2 (~2005)
  gnome2005: {
    id: "gnome2005",
    label: "GNOME 2005",
    chrome: "gnome",
    bg: "radial-gradient(ellipse at 50% 20%, #4a82c4 0%, #2a5a9c 45%, #16396b 100%)",
    text: "#FFFFFF",
    muted: "#CFE0F5",
    accent: brand.yellow,
    accent2: brand.green,
    onAccent: "#1b2a3a",
    codeBg: "#0c1117",
    codeText: "#E6EDF3",
    radius: 6,
    syntax: { keyword: "#FF7B72", string: "#A5D6A7", comment: "#6E7F91", fn: "#79C0FF", num: "#FFD34D", variable: "#D2A8FF" },
  },
  // Identidad del logo: azul marino + anillo cian neón
  neon: {
    id: "neon",
    label: "Neón circuito",
    chrome: "neon",
    bg: `radial-gradient(circle at 50% 28%, #2f4660 0%, ${brand.navy} 45%, ${brand.navyDeep} 100%)`,
    text: "#FFFFFF",
    muted: "#9FB3C8",
    accent: brand.cyan,
    accent2: brand.orange,
    onAccent: brand.ink,
    codeBg: "rgba(10,18,28,.88)",
    codeText: "#E6F1FF",
    radius: 28,
    syntax: { keyword: brand.red, string: brand.green, comment: "#6C87A3", fn: brand.cyan, num: brand.orange, variable: "#C7A6FF" },
  },
  // Editor moderno oscuro
  ide: {
    id: "ide",
    label: "Editor IDE",
    chrome: "ide",
    bg: "linear-gradient(155deg, #1e1e2e 0%, #14141f 60%, #0d0d16 100%)",
    text: "#F2F2FA",
    muted: "#9A9AB5",
    accent: "#FF5C5C",
    accent2: "#89DCEB",
    onAccent: "#14141f",
    codeBg: "#181825",
    codeText: "#CDD6F4",
    radius: 20,
    syntax: { keyword: "#CBA6F7", string: "#A6E3A1", comment: "#6C7086", fn: "#89B4FA", num: "#FAB387", variable: "#F38BA8" },
  },
  // Estilo Canva: plano, colorido, bordes gruesos y sombra dura
  flat: {
    id: "flat",
    label: "Plano estilo Canva",
    chrome: "flat",
    bg: brand.cream,
    text: brand.ink,
    muted: "#55606D",
    accent: brand.red,
    accent2: brand.cyan,
    onAccent: "#FFFFFF",
    codeBg: brand.ink,
    codeText: "#F2F2F2",
    radius: 22,
    syntax: { keyword: "#FF7B72", string: "#8BE9A8", comment: "#7B8794", fn: brand.cyan, num: brand.yellow, variable: "#E0B0FF" },
  },
  // Fedora Workstation · GNOME Adwaita Dark
  fedora: {
    id: "fedora",
    label: "Fedora · Workstation",
    chrome: "fedora",
    bg: "radial-gradient(ellipse at 25% 15%, #2b6cb0 0%, #1d4e89 45%, #0e2444 100%)",
    text: "#FFFFFF",
    muted: "#C4D9F2",
    accent: "#51A2DA",
    accent2: "#38BDF8",
    onAccent: "#0B192C",
    codeBg: "#1E1E24",
    codeText: "#E8EEF5",
    radius: 18,
    syntax: { keyword: "#FF7B72", string: "#8BE9A8", comment: "#7B8FA6", fn: "#51A2DA", num: "#FFD34D", variable: "#D2A8FF" },
  },
  // Ubuntu · Yaru (aubergine + naranja característico)
  ubuntu: {
    id: "ubuntu",
    label: "Ubuntu · Yaru",
    chrome: "ubuntu",
    bg: "radial-gradient(circle at 82% 84%, #E95420 0%, #8E2544 36%, #5E2750 62%, #2C001E 100%)",
    text: "#FFFFFF",
    muted: "#E8C6DC",
    accent: "#E95420",
    accent2: "#F99B11",
    onAccent: "#FFFFFF",
    codeBg: "#2C001E",
    codeText: "#F5EDF2",
    radius: 16,
    syntax: { keyword: "#FF7A59", string: "#A6E3A1", comment: "#A47B96", fn: "#73D0FF", num: "#FFD166", variable: "#E2A8FF" },
  },
  // Linux Mint · Cinnamon (verde hoja + barra de tareas clásica)
  mint: {
    id: "mint",
    label: "Linux Mint · Cinnamon",
    chrome: "mint",
    bg: "linear-gradient(135deg, #1E4D2B 0%, #2E7D32 48%, #4CAF50 100%)",
    text: "#FFFFFF",
    muted: "#D5F2D7",
    accent: "#87CF3E",
    accent2: "#34D399",
    onAccent: "#122616",
    codeBg: "#242926",
    codeText: "#E8F2EA",
    radius: 14,
    syntax: { keyword: "#FF7B72", string: "#9BE564", comment: "#7D9382", fn: "#6ED3CF", num: "#FFD166", variable: "#D2A8FF" },
  },
  // Pop!_OS · COSMIC (turquesa espacial + ámbar cálido + auto-tiling)
  pop_os: {
    id: "pop_os",
    label: "Pop!_OS · COSMIC",
    chrome: "pop_os",
    bg: "radial-gradient(ellipse at 72% 22%, #1E535E 0%, #15313B 46%, #0F161D 100%)",
    text: "#FFFFFF",
    muted: "#BCE6EC",
    accent: "#48B9C7",
    accent2: "#FAA41A",
    onAccent: "#0C1B1E",
    codeBg: "#1B1F23",
    codeText: "#EEF4F6",
    radius: 16,
    syntax: { keyword: "#F97583", string: "#7EE787", comment: "#7D8B94", fn: "#48B9C7", num: "#FAA41A", variable: "#D2A8FF" },
  },
  // Omarchy · Arch + Hyprland (Tokyo Night, Waybar y ventanas tiling)
  omarchy: {
    id: "omarchy",
    label: "Omarchy · Hyprland",
    chrome: "omarchy",
    bg: "radial-gradient(ellipse at 28% 18%, #24283B 0%, #1A1B26 52%, #11121A 100%)",
    text: "#C0CAF5",
    muted: "#9AA5CE",
    accent: "#7AA2F7",
    accent2: "#BB9AF7",
    onAccent: "#15161E",
    codeBg: "#1A1B26",
    codeText: "#C0CAF5",
    radius: 10,
    syntax: { keyword: "#BB9AF7", string: "#9ECE6A", comment: "#565F89", fn: "#7AA2F7", num: "#FF9E64", variable: "#7DCFFF" },
  },
};

export const THEME_IDS = Object.keys(THEMES) as ThemeId[];

export type VisualPlan = {
  theme?: string;
  palette?: string;
  pattern?: string;
  composition?: string;
  motion?: string;
  signature?: string;
  assignedAt?: string;
};

const PALETTES: Record<string, { accent: string; accent2: string; onAccent: string }> = {
  sombrero: { accent: brand.red, accent2: brand.cyan, onAccent: "#FFFFFF" },
  aurora: { accent: "#9B5DE5", accent2: "#00F5D4", onAccent: "#10121A" },
  terminal: { accent: brand.orange, accent2: "#A3E635", onAccent: "#17202A" },
  solar: { accent: "#FFD166", accent2: "#118AB2", onAccent: "#17202A" },
  fedora: { accent: "#51A2DA", accent2: "#38BDF8", onAccent: "#0B192C" },
  yaru: { accent: "#E95420", accent2: "#F99B11", onAccent: "#FFFFFF" },
  cinnamon: { accent: "#87CF3E", accent2: "#34D399", onAccent: "#122616" },
  cosmic: { accent: "#48B9C7", accent2: "#FAA41A", onAccent: "#0C1B1E" },
  tokyonight: { accent: "#7AA2F7", accent2: "#BB9AF7", onAccent: "#15161E" },
};

export const PALETTE_IDS = Object.keys(PALETTES);

export const resolveThemeWithPlan = (
  fallbackTheme: string | undefined,
  plan: VisualPlan | undefined,
  pickFallback: () => ThemeId,
): Theme => {
  if (plan !== undefined) {
    const plannedTheme = THEME_IDS.find((id) => id === plan.theme);
    if (!plannedTheme) {
      throw new Error(`Invalid visualPlan.theme: "${String(plan.theme ?? "")}" (expected one of: ${THEME_IDS.join(", ")})`);
    }
    const palette = plan.palette ? PALETTES[plan.palette] : undefined;
    if (!palette) {
      throw new Error(`Invalid visualPlan.palette: "${String(plan.palette ?? "")}" (expected one of: ${PALETTE_IDS.join(", ")})`);
    }
    return { ...THEMES[plannedTheme], ...palette };
  }

  if (fallbackTheme && fallbackTheme !== "auto") {
    const validTheme = THEME_IDS.find((id) => id === fallbackTheme);
    if (!validTheme) {
      throw new Error(`Invalid theme: "${fallbackTheme}" (expected one of: ${THEME_IDS.join(", ")}, auto)`);
    }
    return THEMES[validTheme];
  }

  return THEMES[pickFallback()];
};

export const applyVisualPalette = (theme: Theme, plan?: VisualPlan): Theme => {
  if (!plan?.palette) {
    return theme;
  }
  const palette = PALETTES[plan.palette];
  if (!palette) {
    throw new Error(`Invalid visualPlan.palette: "${plan.palette}"`);
  }
  return { ...theme, ...palette };
};
