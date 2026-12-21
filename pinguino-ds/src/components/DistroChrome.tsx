import React from "react";
import { AbsoluteFill, interpolate, spring, useCurrentFrame, useVideoConfig } from "remotion";
import { Theme } from "../design/themes";
import { fonts } from "../design/tokens";

export type DistroChromeId = "fedora" | "ubuntu" | "mint";

export const isDistroChrome = (chrome: Theme["chrome"]): chrome is DistroChromeId =>
  chrome === "fedora" || chrome === "ubuntu" || chrome === "mint";

export type AppIconId = "terminal" | "files" | "web" | "code" | "settings" | "database" | "monitor" | "notes";

const APP_META: Record<AppIconId, { label: string; bg: string; fg: string }> = {
  terminal: { label: "Terminal", bg: "linear-gradient(145deg, #3A3D4A, #1E2028)", fg: "#E2E8F0" },
  files: { label: "Archivos", bg: "linear-gradient(145deg, #FBBF24, #D97706)", fg: "#FFFFFF" },
  web: { label: "Web", bg: "linear-gradient(145deg, #FB923C, #EA580C)", fg: "#FFFFFF" },
  code: { label: "Código", bg: "linear-gradient(145deg, #60A5FA, #2563EB)", fg: "#FFFFFF" },
  settings: { label: "Ajustes", bg: "linear-gradient(145deg, #94A3B8, #475569)", fg: "#FFFFFF" },
  database: { label: "Datos", bg: "linear-gradient(145deg, #C084FC, #7E22CE)", fg: "#FFFFFF" },
  monitor: { label: "Monitor", bg: "linear-gradient(145deg, #4ADE80, #16A34A)", fg: "#FFFFFF" },
  notes: { label: "Notas", bg: "linear-gradient(145deg, #F87171, #DC2626)", fg: "#FFFFFF" },
};

export const AppIcon: React.FC<{ id: AppIconId; size?: number }> = ({ id, size = 56 }) => {
  const meta = APP_META[id];
  const r = Math.round(size * 0.24);
  return (
    <div
      style={{
        width: size,
        height: size,
        borderRadius: r,
        background: meta.bg,
        display: "flex",
        alignItems: "center",
        justifyContent: "center",
        boxShadow: "0 6px 16px rgba(0,0,0,.35), inset 0 1px 0 rgba(255,255,255,.25)",
        flexShrink: 0,
      }}
    >
      <svg width={size * 0.56} height={size * 0.56} viewBox="0 0 24 24" fill="none" stroke={meta.fg} strokeWidth="2.2" strokeLinecap="round" strokeLinejoin="round">
        {id === "terminal" && (
          <>
            <polyline points="4 17 10 11 4 5" />
            <line x1="12" y1="19" x2="20" y2="19" />
          </>
        )}
        {id === "files" && (
          <path d="M3 7a2 2 0 0 1 2-2h4l2 2h8a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z" />
        )}
        {id === "web" && (
          <>
            <circle cx="12" cy="12" r="9" />
            <line x1="3" y1="12" x2="21" y2="12" />
            <path d="M12 3a14 14 0 0 1 0 18M12 3a14 14 0 0 0 0 18" />
          </>
        )}
        {id === "code" && (
          <>
            <polyline points="8 6 2 12 8 18" />
            <polyline points="16 6 22 12 16 18" />
            <line x1="14" y1="4" x2="10" y2="20" />
          </>
        )}
        {id === "settings" && (
          <>
            <circle cx="12" cy="12" r="3.5" />
            <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09a1.65 1.65 0 0 0-1-1.51 1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09a1.65 1.65 0 0 0 1.51-1 1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33h.08a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82v.08a1.65 1.65 0 0 0 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z" />
          </>
        )}
        {id === "database" && (
          <>
            <ellipse cx="12" cy="5" rx="8" ry="3" />
            <path d="M4 5v14c0 1.66 3.58 3 8 3s8-1.34 8-3V5" />
            <path d="M4 12c0 1.66 3.58 3 8 3s8-1.34 8-3" />
          </>
        )}
        {id === "monitor" && (
          <polyline points="2 13 6 13 9 5 14 19 17 12 22 12" />
        )}
        {id === "notes" && (
          <>
            <path d="M6 3h9l5 5v13a1 1 0 0 1-1 1H6a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1z" />
            <line x1="9" y1="12" x2="15" y2="12" />
            <line x1="9" y1="16" x2="15" y2="16" />
          </>
        )}
      </svg>
    </div>
  );
};

/** Wallpapers fieles a Fedora Workstation, Ubuntu Yaru y Linux Mint Cinnamon */
export const DistroWallpaper: React.FC<{ distro: DistroChromeId }> = ({ distro }) => {
  if (distro === "fedora") {
    return (
      <AbsoluteFill style={{ background: "radial-gradient(ellipse at 22% 14%, #2d6fb8 0%, #1d4e89 48%, #0c1f3d 100%)", overflow: "hidden" }}>
        <svg viewBox="0 0 1080 1920" preserveAspectRatio="xMidYMid slice" style={{ position: "absolute", inset: 0, width: "100%", height: "100%", pointerEvents: "none" }}>
          {[220, 360, 500, 640, 780, 940].map((r, i) => (
            <circle key={r} cx="210" cy="240" r={r} fill="none" stroke="#93C5FD" strokeWidth="2.5" opacity={0.14 - i * 0.018} />
          ))}
          <path d="M -80 1320 Q 380 1080 1160 1280 L 1160 1920 L -80 1920 Z" fill="#09172E" opacity="0.45" />
          <path d="M -80 1520 Q 520 1340 1160 1560 L 1160 1920 L -80 1920 Z" fill="#3B82F6" opacity="0.14" />
        </svg>
      </AbsoluteFill>
    );
  }

  if (distro === "ubuntu") {
    return (
      <AbsoluteFill style={{ background: "radial-gradient(circle at 84% 84%, #E95420 0%, #9E2643 34%, #5E2750 62%, #2B0721 100%)", overflow: "hidden" }}>
        <svg viewBox="0 0 1080 1920" preserveAspectRatio="xMidYMid slice" style={{ position: "absolute", inset: 0, width: "100%", height: "100%", pointerEvents: "none" }}>
          {[140, 250, 360, 470, 590, 720, 860].map((r, i) => (
            <circle key={r} cx="900" cy="1560" r={r} fill="none" stroke="#FF9B6A" strokeWidth="2.5" opacity={0.22 - i * 0.025} />
          ))}
          <path d="M 0 0 L 1080 0 L 1080 620 Q 540 840 0 520 Z" fill="#2C001E" opacity="0.32" />
        </svg>
      </AbsoluteFill>
    );
  }

  // Linux Mint · Cinnamon: franjas diagonales verdes limpias
  return (
    <AbsoluteFill style={{ background: "linear-gradient(135deg, #1A4424 0%, #2E7D32 48%, #52A843 100%)", overflow: "hidden" }}>
      <svg viewBox="0 0 1080 1920" preserveAspectRatio="xMidYMid slice" style={{ position: "absolute", inset: 0, width: "100%", height: "100%", pointerEvents: "none" }}>
        <polygon points="-200,0 160,0 -180,1920 -540,1920" fill="#87CF3E" opacity="0.12" />
        <polygon points="240,0 560,0 220,1920 -100,1920" fill="#A5E86A" opacity="0.10" />
        <polygon points="680,0 980,0 640,1920 340,1920" fill="#FFFFFF" opacity="0.06" />
        <polygon points="940,0 1320,0 980,1920 600,1920" fill="#102C17" opacity="0.18" />
      </svg>
    </AbsoluteFill>
  );
};

/** Barra superior GNOME Shell (Fedora y Ubuntu) */
export const DistroTopBar: React.FC<{
  distro: DistroChromeId;
  clock: string;
  compact?: boolean;
  activitiesActive?: boolean;
}> = ({ distro, clock, compact = false, activitiesActive = false }) => {
  if (distro === "mint") {
    return null;
  }
  const h = compact ? 42 : 54;
  const fs = compact ? 18 : 22;
  return (
    <div
      style={{
        position: "absolute",
        top: 0,
        left: 0,
        right: 0,
        height: h,
        background: distro === "ubuntu" ? "rgba(22, 18, 22, 0.92)" : "rgba(14, 18, 28, 0.86)",
        borderBottom: "1px solid rgba(255,255,255,.1)",
        display: "flex",
        alignItems: "center",
        justifyContent: "space-between",
        padding: compact ? "0 18px" : "0 24px",
        fontFamily: fonts.ui,
        fontSize: fs,
        color: "#F1F5F9",
        zIndex: 20,
      }}
    >
      <div
        style={{
          padding: compact ? "3px 12px" : "5px 16px",
          borderRadius: 999,
          background: activitiesActive ? (distro === "ubuntu" ? "#E95420" : "#51A2DA") : "rgba(255,255,255,.14)",
          color: activitiesActive && distro === "fedora" ? "#0B192C" : "#FFFFFF",
          fontWeight: 700,
          fontSize: fs - 2,
        }}
      >
        Actividades
      </div>
      <div style={{ fontWeight: 600, letterSpacing: 0.3 }}>{clock}</div>
      <div style={{ display: "flex", alignItems: "center", gap: compact ? 10 : 14, opacity: 0.9 }}>
        <svg width={fs} height={fs} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.2" strokeLinecap="round">
          <path d="M5 12.55a11 11 0 0 1 14.08 0" />
          <path d="M8.53 16.11a6 6 0 0 1 6.95 0" />
          <circle cx="12" cy="19.5" r="1.2" fill="currentColor" />
        </svg>
        <svg width={fs} height={fs} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.2" strokeLinecap="round">
          <polygon points="11 5 6 9 2 9 2 15 6 15 11 19 11 5" />
          <path d="M15.54 8.46a5 5 0 0 1 0 7.07" />
        </svg>
        <svg width={fs + 4} height={fs} viewBox="0 0 28 20" fill="none" stroke="currentColor" strokeWidth="2">
          <rect x="2" y="4" width="20" height="12" rx="3" />
          <rect x="5" y="7" width="13" height="6" rx="1" fill="#4ADE80" stroke="none" />
          <line x1="25" y1="8" x2="25" y2="12" strokeWidth="2.5" strokeLinecap="round" />
        </svg>
      </div>
    </div>
  );
};

const DOCK_ITEMS: AppIconId[] = ["terminal", "files", "web", "code", "monitor", "notes"];

/** Dock / Barra de tareas auténtica por distro */
export const DistroDock: React.FC<{
  distro: DistroChromeId;
  activeApp?: AppIconId;
  clock?: string;
  compact?: boolean;
}> = ({ distro, activeApp = "terminal", clock = "15:42", compact = false }) => {
  if (distro === "fedora") {
    const iconSize = compact ? 48 : 60;
    return (
      <div
        style={{
          position: "absolute",
          bottom: compact ? 18 : 34,
          left: 0,
          right: 0,
          display: "flex",
          justifyContent: "center",
          zIndex: 20,
          pointerEvents: "none",
        }}
      >
        <div
          style={{
            display: "flex",
            alignItems: "center",
            gap: compact ? 14 : 18,
            padding: compact ? "10px 20px" : "14px 26px",
            borderRadius: compact ? 22 : 28,
            background: "rgba(18, 22, 32, 0.86)",
            border: "1px solid rgba(255,255,255,.16)",
            boxShadow: "0 16px 40px rgba(0,0,0,.5)",
          }}
        >
          {DOCK_ITEMS.map((id) => {
            const active = id === activeApp;
            return (
              <div key={id} style={{ display: "flex", flexDirection: "column", alignItems: "center", gap: 5 }}>
                <div style={{ transform: active ? "scale(1.08)" : "scale(1)" }}>
                  <AppIcon id={id} size={iconSize} />
                </div>
                <div style={{ width: active ? 16 : 6, height: 5, borderRadius: 99, background: active ? "#51A2DA" : "rgba(255,255,255,.25)" }} />
              </div>
            );
          })}
        </div>
      </div>
    );
  }

  if (distro === "ubuntu") {
    const dockW = compact ? 62 : 76;
    const topOffset = compact ? 42 : 54;
    const iconSize = compact ? 40 : 50;
    return (
      <div
        style={{
          position: "absolute",
          top: topOffset,
          left: 0,
          bottom: 0,
          width: dockW,
          background: "rgba(22, 10, 20, 0.86)",
          borderRight: "1px solid rgba(255,255,255,.1)",
          display: "flex",
          flexDirection: "column",
          alignItems: "center",
          padding: compact ? "14px 0 18px" : "22px 0 26px",
          gap: compact ? 14 : 18,
          zIndex: 20,
        }}
      >
        {DOCK_ITEMS.slice(0, 5).map((id) => {
          const active = id === activeApp;
          return (
            <div key={id} style={{ position: "relative", width: "100%", display: "flex", justifyContent: "center", alignItems: "center" }}>
              {active && (
                <div style={{ position: "absolute", left: 3, width: 5, height: compact ? 22 : 28, borderRadius: 4, background: "#E95420", boxShadow: "0 0 10px #E95420" }} />
              )}
              <AppIcon id={id} size={iconSize} />
            </div>
          );
        })}
        {/* Botón Mostrar Aplicaciones 3x3 al pie del dock Yaru */}
        <div
          style={{
            marginTop: "auto",
            width: iconSize,
            height: iconSize,
            borderRadius: 12,
            background: "rgba(255,255,255,.08)",
            display: "grid",
            gridTemplateColumns: "repeat(3, 6px)",
            gap: 5,
            alignContent: "center",
            justifyContent: "center",
          }}
        >
          {Array.from({ length: 9 }).map((_, idx) => (
            <div key={idx} style={{ width: 6, height: 6, borderRadius: 2, background: "#F5EDF2", opacity: 0.85 }} />
          ))}
        </div>
      </div>
    );
  }

  // Linux Mint · Cinnamon taskbar inferior clásico
  const barH = compact ? 52 : 64;
  const tabs: Array<{ id: AppIconId; label: string }> = [
    { id: "terminal", label: "Terminal" },
    { id: "code", label: "Editor" },
    { id: "monitor", label: "Monitor" },
  ];
  return (
    <div
      style={{
        position: "absolute",
        bottom: 0,
        left: 0,
        right: 0,
        height: barH,
        background: "linear-gradient(180deg, #222925 0%, #171C19 100%)",
        borderTop: "1px solid rgba(135,207,62,.35)",
        display: "flex",
        alignItems: "center",
        padding: compact ? "0 14px" : "0 20px",
        gap: compact ? 10 : 14,
        fontFamily: fonts.ui,
        color: "#E8F2EA",
        zIndex: 20,
      }}
    >
      {/* Botón Menú Mint */}
      <div
        style={{
          width: compact ? 36 : 44,
          height: compact ? 36 : 44,
          borderRadius: "50%",
          background: "linear-gradient(145deg, #9BE564, #5AA62C)",
          color: "#122616",
          fontWeight: 900,
          fontSize: compact ? 15 : 18,
          display: "flex",
          alignItems: "center",
          justifyContent: "center",
          boxShadow: "0 0 12px rgba(135,207,62,.45)",
          flexShrink: 0,
        }}
      >
        lm
      </div>
      <div style={{ display: "flex", gap: 8, paddingRight: 6, borderRight: "1px solid rgba(255,255,255,.14)" }}>
        <AppIcon id="files" size={compact ? 30 : 36} />
        <AppIcon id="web" size={compact ? 30 : 36} />
      </div>
      {/* Pestañas de ventanas activas */}
      <div style={{ display: "flex", gap: compact ? 8 : 10, flex: 1, overflow: "hidden" }}>
        {tabs.map((tab) => {
          const isActive = tab.id === activeApp || (activeApp !== "code" && activeApp !== "monitor" && tab.id === "terminal");
          return (
            <div
              key={tab.id}
              style={{
                display: "flex",
                alignItems: "center",
                gap: 8,
                padding: compact ? "6px 14px" : "8px 18px",
                borderRadius: 8,
                background: isActive ? "rgba(135,207,62,.18)" : "rgba(255,255,255,.06)",
                borderBottom: isActive ? "3px solid #87CF3E" : "3px solid transparent",
                fontSize: compact ? 16 : 20,
                fontWeight: isActive ? 700 : 500,
                color: isActive ? "#FFFFFF" : "#A9BCB0",
                whiteSpace: "nowrap",
              }}
            >
              <AppIcon id={tab.id} size={compact ? 20 : 24} />
              <span>{tab.label}</span>
            </div>
          );
        })}
      </div>
      <div style={{ fontSize: compact ? 17 : 21, fontWeight: 600, color: "#D5F2D7", whiteSpace: "nowrap" }}>{clock}</div>
    </div>
  );
};

/** Íconos de escritorio vectoriales para Reels (sin solaparse con los títulos ni ventanas) */
export const DistroDesktopIcons: React.FC<{ distro: DistroChromeId }> = ({ distro }) => {
  const items: Array<{ id: AppIconId; label: string }> = [
    { id: "files", label: "Carpeta" },
    { id: "terminal", label: "Terminal" },
    { id: "monitor", label: "Monitor" },
  ];

  if (distro === "ubuntu") {
    return (
      <div style={{ position: "absolute", left: 104, top: 76, display: "flex", flexDirection: "row", gap: 18, zIndex: 4, opacity: 0.78 }}>
        {items.map((it) => (
          <div key={it.label} style={{ display: "flex", flexDirection: "column", alignItems: "center", gap: 5, width: 78 }}>
            <AppIcon id={it.id} size={46} />
            <span style={{ fontFamily: fonts.ui, fontSize: 15, color: "#FFFFFF", textShadow: "0 1px 4px rgba(0,0,0,.75)" }}>{it.label}</span>
          </div>
        ))}
      </div>
    );
  }

  return (
    <div style={{ position: "absolute", left: 32, top: distro === "mint" ? 30 : 76, display: "flex", flexDirection: "row", gap: 20, zIndex: 4, opacity: 0.78 }}>
      {items.map((it) => (
        <div key={it.label} style={{ display: "flex", flexDirection: "column", alignItems: "center", gap: 5, width: 80 }}>
          <AppIcon id={it.id} size={46} />
          <span style={{ fontFamily: fonts.ui, fontSize: 15, color: "#FFFFFF", textShadow: "0 1px 4px rgba(0,0,0,.75)" }}>{it.label}</span>
        </div>
      ))}
    </div>
  );
};

/** Panel de aplicaciones estilo launcher (para portadas de carrusel Fedora/Ubuntu/Mint) */
export const DistroAppGrid: React.FC<{ distro: DistroChromeId }> = ({ distro }) => {
  const apps: AppIconId[] = ["terminal", "files", "web", "code", "settings", "database", "monitor", "notes"];
  const borderColor =
    distro === "ubuntu" ? "rgba(233,84,32,.35)" : distro === "mint" ? "rgba(135,207,62,.35)" : "rgba(81,162,218,.35)";
  return (
    <div
      style={{
        background: "rgba(18, 22, 30, 0.82)",
        border: `1.5px solid ${borderColor}`,
        borderRadius: 26,
        padding: "30px 32px",
        display: "grid",
        gridTemplateColumns: "repeat(4, 1fr)",
        gap: "24px 18px",
        boxShadow: "0 24px 60px rgba(0,0,0,.45)",
      }}
    >
      {apps.map((id) => (
        <div key={id} style={{ display: "flex", flexDirection: "column", alignItems: "center", gap: 10 }}>
          <AppIcon id={id} size={74} />
          <span style={{ fontFamily: fonts.ui, fontSize: 20, fontWeight: 600, color: "#E2E8F0" }}>{APP_META[id].label}</span>
        </div>
      ))}
    </div>
  );
};

/** Mini-dashboard Monitor del sistema (usado en Overview de Fedora o slides de rendimiento) */
export const DistroSystemMonitor: React.FC<{ distro: DistroChromeId; accent: string; compact?: boolean }> = ({ distro, accent, compact = false }) => {
  const barColor = distro === "ubuntu" ? "#E95420" : distro === "mint" ? "#87CF3E" : accent;
  const rows = [
    { label: "CPU", pct: 62, color: barColor },
    { label: "Memoria", pct: 48, color: "#EF4444" },
    { label: "Disco", pct: 81, color: "#FACC15" },
  ];
  return (
    <div
      style={{
        background: "rgba(22, 24, 30, 0.92)",
        borderRadius: 16,
        border: "1px solid rgba(255,255,255,.14)",
        padding: compact ? "16px 20px" : "24px 28px",
        display: "flex",
        flexDirection: "column",
        gap: compact ? 10 : 16,
        fontFamily: fonts.ui,
        color: "#E2E8F0",
      }}
    >
      <div style={{ fontSize: compact ? 15 : 22, fontWeight: 700, opacity: 0.9 }}>Monitor del sistema</div>
      {rows.map((r) => (
        <div key={r.label} style={{ display: "flex", flexDirection: "column", gap: 5 }}>
          <div style={{ display: "flex", justifyContent: "space-between", fontSize: compact ? 13 : 19, color: "#CBD5E1" }}>
            <span>{r.label}</span>
            <span style={{ fontFamily: fonts.mono }}>{r.pct}%</span>
          </div>
          <div style={{ height: compact ? 8 : 12, borderRadius: 99, background: "rgba(255,255,255,.12)", overflow: "hidden" }}>
            <div style={{ width: `${r.pct}%`, height: "100%", borderRadius: 99, background: r.color }} />
          </div>
        </div>
      ))}
      <svg viewBox="0 0 360 66" style={{ width: "100%", height: compact ? 42 : 66 }}>
        <polyline
          points="0,54 45,38 92,46 140,22 188,35 236,16 286,32 330,18 360,26"
          fill="none"
          stroke={barColor}
          strokeWidth="4"
          strokeLinecap="round"
          strokeLinejoin="round"
        />
      </svg>
    </div>
  );
};

/**
 * Animación de cambio entre ventanas en Remotion gobernada por el escritorio de la distro:
 * - fedora: Vista Actividades (zoom-out con mini-ventanas en paralelo + zoom-in).
 * - ubuntu: Selector Alt+Tab Yaru con foco naranja saltando de ícono + fundido.
 * - mint: Minimizar hacia la barra de tareas Cinnamon y restaurar desde ella.
 */
export const DistroWindowStage: React.FC<{
  theme: Theme;
  sceneIndex: number;
  totalScenes: number;
  children: React.ReactNode;
}> = ({ theme, sceneIndex, totalScenes, children }) => {
  const frame = useCurrentFrame();
  const { fps, durationInFrames } = useVideoConfig();
  const chrome = theme.chrome;

  const isFirst = sceneIndex === 0;
  const isLast = sceneIndex >= totalScenes - 1;
  const transFrames = Math.min(16, Math.max(8, Math.floor(durationInFrames / 5)));
  const exitStart = Math.max(transFrames, durationInFrames - transFrames);

  const enterP = isFirst
    ? spring({ frame, fps, config: { damping: 20, stiffness: 160, mass: 0.85 } })
    : spring({ frame, fps, config: { damping: 18, stiffness: 180, mass: 0.8 } });

  const exitP = isLast
    ? 0
    : interpolate(frame, [exitStart, durationInFrames], [0, 1], { extrapolateLeft: "clamp", extrapolateRight: "clamp" });

  // 1) FEDORA: Vista Actividades (zoom-out a miniatura + 2 ventanas hermanas)
  if (chrome === "fedora") {
    const overviewAmt = Math.max(isFirst ? 0 : 1 - enterP, exitP);
    const winScale = 1 - overviewAmt * 0.36;
    const winY = overviewAmt * 110;
    const winOpacity = interpolate(frame, [0, 6, durationInFrames - 6, durationInFrames], [0.2, 1, 1, 0.2], {
      extrapolateLeft: "clamp",
      extrapolateRight: "clamp",
    });

    return (
      <AbsoluteFill>
        {/* Ventanas hermanas visibles durante la vista Actividades */}
        {overviewAmt > 0.04 && (
          <div
            style={{
              position: "absolute",
              top: 230,
              left: 60,
              right: 60,
              display: "flex",
              gap: 28,
              opacity: overviewAmt * 0.92,
              transform: `scale(${0.86 + overviewAmt * 0.14}) translateY(${(1 - overviewAmt) * -40}px)`,
              pointerEvents: "none",
              zIndex: 2,
            }}
          >
            <div style={{ flex: 1, height: 280, borderRadius: 16, background: "#1E1E24", border: "1.5px solid rgba(255,255,255,.18)", padding: 18, boxShadow: "0 20px 44px rgba(0,0,0,.5)" }}>
              <div style={{ fontFamily: fonts.mono, fontSize: 15, color: "#51A2DA", marginBottom: 8 }}>dev@fedora:~$</div>
              <div style={{ fontFamily: fonts.mono, fontSize: 14, color: "#94A3B8", lineHeight: 1.5 }}>$ dnf upgrade --refresh{"\n"}$ journalctl -b -p err</div>
            </div>
            <div style={{ flex: 1 }}>
              <DistroSystemMonitor distro="fedora" accent={theme.accent} compact />
            </div>
          </div>
        )}
        <div
          style={{
            position: "absolute",
            inset: 0,
            opacity: winOpacity,
            transform: `translateY(${winY}px) scale(${winScale})`,
            transformOrigin: "50% 52%",
            zIndex: 3,
          }}
        >
          {children}
        </div>
      </AbsoluteFill>
    );
  }

  // 2) UBUNTU: Selector Alt+Tab con foco naranja #E95420 + fundido entre ventanas
  if (chrome === "ubuntu") {
    const switcherApps: AppIconId[] = ["terminal", "code", "monitor", "web"];
    const activeIdx = sceneIndex % switcherApps.length;
    const nextIdx = (sceneIndex + 1) % switcherApps.length;
    const hudExit = isLast ? 0 : interpolate(frame, [exitStart - 2, exitStart + 4, durationInFrames], [0, 1, 1], { extrapolateLeft: "clamp", extrapolateRight: "clamp" });
    const hudEnter = isFirst ? 0 : interpolate(frame, [0, 8, 13], [1, 0.7, 0], { extrapolateLeft: "clamp", extrapolateRight: "clamp" });
    const hudOpacity = Math.max(hudExit, hudEnter);
    const focusIdx = hudExit > hudEnter ? nextIdx : activeIdx;

    const winScale = 0.96 + 0.04 * enterP - 0.03 * exitP;
    const winOpacity = interpolate(frame, [0, 9, durationInFrames - 9, durationInFrames], [0, 1, 1, 0], {
      extrapolateLeft: "clamp",
      extrapolateRight: "clamp",
    });

    return (
      <AbsoluteFill>
        <div style={{ position: "absolute", inset: 0, opacity: winOpacity, transform: `scale(${winScale})`, zIndex: 2 }}>
          {children}
        </div>
        {hudOpacity > 0.03 && (
          <div
            style={{
              position: "absolute",
              inset: 0,
              display: "flex",
              alignItems: "center",
              justifyContent: "center",
              pointerEvents: "none",
              zIndex: 18,
              opacity: hudOpacity,
            }}
          >
            <div
              style={{
                display: "flex",
                alignItems: "center",
                gap: 22,
                padding: "22px 30px",
                borderRadius: 24,
                background: "rgba(28, 18, 26, 0.92)",
                border: "1.5px solid rgba(255,255,255,.18)",
                boxShadow: "0 24px 60px rgba(0,0,0,.65)",
                transform: `scale(${0.92 + hudOpacity * 0.08})`,
              }}
            >
              {switcherApps.map((id, idx) => {
                const focused = idx === focusIdx;
                return (
                  <div
                    key={id}
                    style={{
                      padding: 10,
                      borderRadius: 18,
                      background: focused ? "rgba(233,84,32,.24)" : "transparent",
                      border: focused ? "3px solid #E95420" : "3px solid transparent",
                      boxShadow: focused ? "0 0 24px rgba(233,84,32,.5)" : "none",
                    }}
                  >
                    <AppIcon id={id} size={64} />
                  </div>
                );
              })}
            </div>
          </div>
        )}
      </AbsoluteFill>
    );
  }

  // 3) LINUX MINT: Minimizar hacia la barra de tareas Cinnamon y restaurar desde ella
  if (chrome === "mint") {
    const enterScale = isFirst ? 0.92 + 0.08 * enterP : 0.28 + 0.72 * enterP;
    const enterY = isFirst ? (1 - enterP) * 40 : (1 - enterP) * 620;
    const exitScale = 1 - exitP * 0.72;
    const exitY = exitP * 650;
    const combinedScale = exitP > 0 ? exitScale : enterScale;
    const combinedY = exitP > 0 ? exitY : enterY;
    const opacity = interpolate(frame, [0, 5, durationInFrames - 5, durationInFrames], [0, 1, 1, 0], {
      extrapolateLeft: "clamp",
      extrapolateRight: "clamp",
    });

    return (
      <div
        style={{
          position: "absolute",
          inset: 0,
          opacity,
          transform: `translateY(${combinedY}px) scale(${combinedScale})`,
          transformOrigin: "50% 92%",
          zIndex: 3,
        }}
      >
        {children}
      </div>
    );
  }

  // Temas clásicos (gnome2005 / neon / ide / flat): deslizamiento suave + fade
  const opacity = interpolate(frame, [0, 8, durationInFrames - 8, durationInFrames], [0, 1, 1, 0], {
    extrapolateLeft: "clamp",
    extrapolateRight: "clamp",
  });
  const slideX = isFirst ? 0 : (1 - enterP) * 32;
  return (
    <div style={{ position: "absolute", inset: 0, opacity, transform: `translateX(${slideX}px)` }}>
      {children}
    </div>
  );
};
