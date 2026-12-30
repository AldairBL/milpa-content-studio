import React, { createContext, useContext } from "react";
import { AbsoluteFill, useCurrentFrame, useVideoConfig } from "remotion";
import { Theme } from "../design/themes";
import { brand, fonts } from "../design/tokens";
import {
  AppIconId,
  DistroDesktopIcons,
  DistroDock,
  DistroTopBar,
  DistroWallpaper,
  DistroWindowStage,
  isDistroChrome,
} from "./DistroChrome";

type Props = { theme: Theme; children: React.ReactNode; clock?: string; taskbar?: string; icons?: boolean };

const GNOME_WALLPAPERS = [
  // 0: Clásico Azul GNOME 2.12
  "radial-gradient(ellipse at 50% 20%, #4a82c4 0%, #2a5a9c 45%, #16396b 100%)",
  // 1: Cálido Terracota / Ubuntu clásico
  "radial-gradient(ellipse at 65% 25%, #8c4a27 0%, #582c16 48%, #2b1309 100%)",
  // 2: Deep Teal / Ocean
  "radial-gradient(ellipse at 35% 20%, #24787a 0%, #144d54 48%, #09272d 100%)",
  // 3: Fedora Indigo
  "radial-gradient(ellipse at 50% 25%, #4674b9 0%, #274880 48%, #132547 100%)",
  // 4: Slate Green / Mint clásico
  "radial-gradient(ellipse at 40% 25%, #3d7558 0%, #234d39 48%, #10281d 100%)",
  // 5: Nocturno Dev Studio (#243447)
  `radial-gradient(ellipse at 50% 20%, #324a66 0%, ${brand.navy} 48%, ${brand.navyDeep} 100%)`,
] as const;

const hashSeed = (seed: string): number => {
  let h = 2166136261;
  for (let i = 0; i < seed.length; i++) {
    h ^= seed.charCodeAt(i);
    h = Math.imul(h, 16777619);
  }
  return h >>> 0;
};

type DesktopContextValue = {
  seed?: string;
  clock?: string;
  pattern?: string;
  forceGnomeDesktop?: boolean;
  dockLeftInset?: number;
};

type SceneStageContextValue = {
  sceneIndex: number;
  totalScenes: number;
  activeApp: AppIconId;
};

const DesktopContext = createContext<DesktopContextValue>({});
const SceneStageContext = createContext<SceneStageContextValue>({
  sceneIndex: 0,
  totalScenes: 1,
  activeApp: "terminal",
});

export const useIsGnomeDesktop = (): boolean => {
  const ctx = useContext(DesktopContext);
  return ctx.forceGnomeDesktop ?? false;
};

export const useDesktopLeftInset = (): number => {
  const ctx = useContext(DesktopContext);
  return ctx.dockLeftInset ?? 0;
};

export const WallpaperProvider: React.FC<{
  seed?: string;
  clock?: string;
  pattern?: string;
  forceGnomeDesktop?: boolean;
  dockLeftInset?: number;
  children: React.ReactNode;
}> = ({ seed, clock, pattern, forceGnomeDesktop = true, dockLeftInset = 0, children }) => (
  <DesktopContext.Provider value={{ seed, clock, pattern, forceGnomeDesktop, dockLeftInset }}>{children}</DesktopContext.Provider>
);

export const SceneStageProvider: React.FC<{
  sceneIndex: number;
  totalScenes: number;
  activeApp: AppIconId;
  children: React.ReactNode;
}> = ({ sceneIndex, totalScenes, activeApp, children }) => (
  <SceneStageContext.Provider value={{ sceneIndex, totalScenes, activeApp }}>{children}</SceneStageContext.Provider>
);

const formatCurrentClock = (): string => {
  const now = new Date();
  const months = ["Ene", "Feb", "Mar", "Abr", "May", "Jun", "Jul", "Ago", "Sep", "Oct", "Nov", "Dic"];
  const hh = String(now.getHours()).padStart(2, "0");
  const mm = String(now.getMinutes()).padStart(2, "0");
  return `${now.getDate()} ${months[now.getMonth()]}, ${hh}:${mm}`;
};

const DOCK_APPS = [
  { icon: "🖥️", label: "Terminal", match: "terminal" },
  { icon: "🌐", label: "Firefox", match: "firefox" },
  { icon: "📁", label: "Archivos", match: "archivos" },
  { icon: "📝", label: "Editor", match: "roadmap" },
  { icon: "⚙️", label: "Sistema", match: "sistema" },
] as const;

const PatternOverlay: React.FC<{ pattern?: string; accent: string; accent2: string }> = ({ pattern, accent, accent2 }) => {
  if (pattern === "orbit") {
    return (
      <svg viewBox="0 0 1080 1920" style={{ position: "absolute", inset: 0, width: "100%", height: "100%", opacity: 0.22, pointerEvents: "none" }}>
        <circle cx="860" cy="360" r="320" fill="none" stroke={accent} strokeWidth="2.5" strokeDasharray="10 14" />
        <circle cx="860" cy="360" r="480" fill="none" stroke={accent2} strokeWidth="2" strokeDasharray="4 16" />
        <circle cx="180" cy="1480" r="360" fill="none" stroke={accent} strokeWidth="2.5" strokeDasharray="12 12" />
        <circle cx="180" cy="1480" r="210" fill="none" stroke="#FFFFFF" strokeWidth="1.5" opacity="0.45" />
      </svg>
    );
  }
  if (pattern === "blueprint") {
    return (
      <svg viewBox="0 0 1080 1920" style={{ position: "absolute", inset: 0, width: "100%", height: "100%", opacity: 0.16, pointerEvents: "none" }}>
        <defs>
          <pattern id="bp-grid" width="90" height="90" patternUnits="userSpaceOnUse">
            <path d="M 90 0 L 0 0 0 90" fill="none" stroke={accent2} strokeWidth="1.2" />
            <path d="M 45 39 L 45 51 M 39 45 L 51 45" stroke={accent} strokeWidth="1.5" opacity="0.8" />
          </pattern>
        </defs>
        <rect width="1080" height="1920" fill="url(#bp-grid)" />
      </svg>
    );
  }
  return (
    <AbsoluteFill
      style={{
        backgroundImage: `radial-gradient(${accent}33 2.5px, transparent 3px)`,
        backgroundSize: "44px 44px",
        pointerEvents: "none",
      }}
    />
  );
};

export const Desktop: React.FC<Props> = ({ theme, children, clock, taskbar = "Terminal: root@desktop", icons = true }) => {
  const c = theme.chrome;
  const ctx = useContext(DesktopContext);
  const stage = useContext(SceneStageContext);
  const frame = useCurrentFrame();
  const { durationInFrames } = useVideoConfig();
  const seed = ctx.seed;
  const resolvedClock = clock ?? ctx.clock ?? formatCurrentClock();

  // Escritorios modernos por distro (Fedora / Ubuntu / Mint / Pop!_OS COSMIC / Omarchy Hyprland)
  if (isDistroChrome(c)) {
    const transFrames = Math.min(16, Math.max(8, Math.floor(durationInFrames / 5)));
    const activitiesActive =
      (c === "fedora" || c === "pop_os") &&
      ((stage.sceneIndex > 0 && frame < transFrames) ||
        (stage.sceneIndex < stage.totalScenes - 1 && frame > durationInFrames - transFrames));

    return (
      <AbsoluteFill style={{ fontFamily: fonts.display, color: "#FFFFFF" }}>
        <DistroWallpaper distro={c} />
        <PatternOverlay pattern={ctx.pattern} accent={theme.accent} accent2={theme.accent2} />
        {icons && <DistroDesktopIcons distro={c} />}
        <DistroTopBar distro={c} clock={resolvedClock} activitiesActive={activitiesActive} activeWorkspace={stage.sceneIndex + 1} />
        <DistroDock distro={c} activeApp={stage.activeApp} clock={resolvedClock} />
        <DistroWindowStage theme={theme} sceneIndex={stage.sceneIndex} totalScenes={stage.totalScenes}>
          {children}
        </DistroWindowStage>
      </AbsoluteFill>
    );
  }

  const showGnomeShell = ctx.forceGnomeDesktop ?? c === "gnome";
  const bg =
    showGnomeShell && seed
      ? GNOME_WALLPAPERS[hashSeed(seed) % GNOME_WALLPAPERS.length]
      : c === "gnome" && seed
        ? GNOME_WALLPAPERS[hashSeed(seed) % GNOME_WALLPAPERS.length]
        : theme.bg;
  const activeLower = taskbar.toLowerCase();

  return (
    <AbsoluteFill style={{ background: bg, fontFamily: fonts.display, color: showGnomeShell ? "#FFFFFF" : theme.text }}>
      {/* Patrón de fondo procedural gobernado por visualPlan.pattern */}
      <PatternOverlay pattern={ctx.pattern} accent={theme.accent} accent2={theme.accent2} />

      {/* Acento sutil del sombrero rojo en la esquina superior izquierda (identidad constante) */}
      <div
        style={{
          position: "absolute",
          top: 60,
          left: 0,
          right: 0,
          height: 4,
          background: `linear-gradient(90deg, ${brand.red} 0%, ${theme.accent} 55%, ${theme.accent2} 100%)`,
          zIndex: 6,
        }}
      />

      {showGnomeShell && icons && (
        <div style={{ position: "absolute", left: 36, top: 82, display: "flex", flexDirection: "row", gap: 22, fontFamily: fonts.ui, fontSize: 18, color: "#fff", textShadow: "0 1px 3px #000", opacity: 0.55 }}>
          {[["🖥️", "Equipo"], ["📁", "Proyectos"], ["🗑️", "Papelera"]].map(([i, l]) => (
            <div key={l} style={{ display: "flex", flexDirection: "column", alignItems: "center", width: 92 }}>
              <div style={{ fontSize: 40 }}>{i}</div>
              <div style={{ textAlign: "center" }}>{l}</div>
            </div>
          ))}
        </div>
      )}

      {showGnomeShell && (
        <>
          {/* Panel superior GNOME 2.12 */}
          <div style={{ position: "absolute", top: 0, left: 0, right: 0, height: 60, background: "linear-gradient(#e9e7e2,#c9c6bf)", borderBottom: "2px solid #8f8c85", display: "flex", alignItems: "center", padding: "0 20px", gap: 34, fontFamily: fonts.ui, fontSize: 26, color: "#222", zIndex: 5 }}>
            <span style={{ fontWeight: 700 }}>Aplicaciones</span>
            <span>Lugares</span>
            <span>Sistema</span>
            <span style={{ marginLeft: "auto", fontWeight: 600 }}>{resolvedClock}</span>
          </div>

          {/* Dock de aplicaciones GNOME */}
          <div style={{ position: "absolute", bottom: 86, left: 0, right: 0, display: "flex", justifyContent: "center", zIndex: 5 }}>
            <div style={{ display: "flex", alignItems: "center", gap: 22, padding: "12px 28px", borderRadius: 22, background: "rgba(235, 232, 225, 0.88)", border: "2px solid #8f8c85", boxShadow: "0 12px 30px rgba(0,0,0,.45)" }}>
              {DOCK_APPS.map((app, idx) => {
                const isActive = activeLower.includes(app.match) || (idx === 0 && !activeLower.includes("firefox") && !activeLower.includes("roadmap"));
                return (
                  <div key={app.label} style={{ display: "flex", flexDirection: "column", alignItems: "center", gap: 5 }}>
                    <div style={{ width: 64, height: 64, borderRadius: 14, background: isActive ? "rgba(255,255,255,.96)" : "rgba(255,255,255,.45)", border: isActive ? `3px solid ${theme.accent}` : "1px solid rgba(0,0,0,.15)", display: "flex", alignItems: "center", justifyContent: "center", fontSize: 38, boxShadow: isActive ? `0 4px 14px ${theme.accent}66` : "none" }}>
                      {app.icon}
                    </div>
                    <div style={{ width: 10, height: 10, borderRadius: "50%", background: isActive ? brand.red : "transparent" }} />
                  </div>
                );
              })}
            </div>
          </div>

          {/* Panel inferior GNOME 2.12 */}
          <div style={{ position: "absolute", bottom: 0, left: 0, right: 0, height: 70, background: "linear-gradient(#d9d6cf,#b9b5ac)", borderTop: "2px solid #8f8c85", display: "flex", alignItems: "center", padding: "0 16px", fontFamily: fonts.ui, fontSize: 24, color: "#222", zIndex: 5 }}>
            <div style={{ padding: "8px 22px", background: "#f4f2ee", border: "2px solid #8f8c85", borderRadius: 8, maxWidth: 680, whiteSpace: "nowrap", overflow: "hidden", textOverflow: "ellipsis" }}>▣ {taskbar}</div>
          </div>
        </>
      )}

      <DistroWindowStage theme={theme} sceneIndex={stage.sceneIndex} totalScenes={stage.totalScenes}>
        {children}
      </DistroWindowStage>
    </AbsoluteFill>
  );
};
