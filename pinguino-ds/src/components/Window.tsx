import React from "react";
import { Theme } from "../design/themes";
import { brand, fonts } from "../design/tokens";

type Props = {
  theme: Theme;
  title: string;
  children: React.ReactNode;
  style?: React.CSSProperties;
  menu?: string[];
  pad?: number;
};

const GNOME_MENU = ["Archivo", "Editar", "Ver", "Terminal", "Pestañas", "Ayuda"];

export const Window: React.FC<Props> = ({ theme, title, children, style, menu, pad = 36 }) => {
  const body: React.CSSProperties = { flex: 1, background: theme.codeBg, color: theme.codeText, padding: pad, overflow: "hidden" };

  if (theme.chrome === "gnome") {
    const btn = (label: string, bg: string) => (
      <div key={label} style={{ width: 40, height: 36, marginLeft: 8, borderRadius: 7, background: bg, border: "2px solid rgba(255,255,255,.55)", color: "#fff", fontSize: 22, display: "flex", alignItems: "center", justifyContent: "center", fontWeight: 700 }}>{label}</div>
    );
    return (
      <div style={{ display: "flex", flexDirection: "column", border: "3px solid #1f3f6b", borderRadius: "16px 16px 4px 4px", overflow: "hidden", boxShadow: "0 28px 70px rgba(0,0,0,.55)", fontFamily: fonts.ui, ...style }}>
        <div style={{ height: 66, background: "linear-gradient(#7aa5d9,#4f7fbd 55%,#3e6aa6)", display: "flex", alignItems: "center", padding: "0 18px", color: "#fff", fontSize: 28, fontWeight: 500, textShadow: "0 1px 0 rgba(0,0,0,.45)" }}>
          <span style={{ flex: 1, whiteSpace: "nowrap", overflow: "hidden", textOverflow: "ellipsis" }}>{title}</span>
          {btn("–", "#5b86bd")}{btn("□", "#5b86bd")}{btn("✕", "#c9503d")}
        </div>
        <div style={{ height: 52, background: "#e8e6e1", color: "#222", display: "flex", gap: 30, alignItems: "center", padding: "0 22px", fontSize: 24, borderBottom: "2px solid #b9b6ae" }}>
          {(menu ?? GNOME_MENU).map((m) => <span key={m}>{m}</span>)}
        </div>
        <div style={body}>{children}</div>
      </div>
    );
  }

  if (theme.chrome === "neon") {
    return (
      <div style={{ display: "flex", flexDirection: "column", borderRadius: theme.radius, border: `3px solid ${theme.accent}`, boxShadow: `0 0 0 6px rgba(255,255,255,.06), 0 0 48px ${theme.accent}55`, overflow: "hidden", fontFamily: fonts.mono, ...style }}>
        <div style={{ height: 62, display: "flex", alignItems: "center", padding: "0 26px", gap: 14, color: theme.accent, fontSize: 24, borderBottom: `2px solid ${theme.accent}66`, background: `${theme.accent}18` }}>
          <span style={{ width: 16, height: 16, borderRadius: 8, background: theme.accent2, boxShadow: `0 0 14px ${theme.accent2}` }} />
          <span>{title}</span>
        </div>
        <div style={body}>{children}</div>
      </div>
    );
  }

  if (theme.chrome === "ide") {
    const dot = (c: string) => <span key={c} style={{ width: 22, height: 22, borderRadius: 11, background: c, marginRight: 12 }} />;
    return (
      <div style={{ display: "flex", flexDirection: "column", borderRadius: theme.radius, overflow: "hidden", boxShadow: "0 30px 80px rgba(0,0,0,.6)", border: "1px solid rgba(255,255,255,.08)", fontFamily: fonts.ui, ...style }}>
        <div style={{ height: 68, background: "#11111b", display: "flex", alignItems: "center", padding: "0 26px" }}>
          {dot("#ff5f57")}{dot("#febc2e")}{dot("#28c840")}
          <div style={{ marginLeft: 20, padding: "8px 22px", background: "#181825", borderRadius: "12px 12px 0 0", color: "#CDD6F4", fontSize: 24, borderTop: `3px solid ${theme.accent}` }}>{title}</div>
        </div>
        <div style={body}>{children}</div>
      </div>
    );
  }

  if (theme.chrome === "fedora") {
    return (
      <div
        style={{
          display: "flex",
          flexDirection: "column",
          borderRadius: theme.radius,
          overflow: "hidden",
          border: "1px solid rgba(255,255,255,.14)",
          boxShadow: "0 28px 72px rgba(0,0,0,.55)",
          fontFamily: fonts.ui,
          ...style,
        }}
      >
        <div
          style={{
            height: 58,
            background: "#2A2B32",
            borderBottom: "1px solid rgba(255,255,255,.08)",
            display: "flex",
            alignItems: "center",
            justifyContent: "space-between",
            padding: "0 18px",
            color: "#E8EEF5",
            fontSize: 22,
            fontWeight: 600,
          }}
        >
          <div style={{ width: 32, height: 32, borderRadius: 8, background: "rgba(255,255,255,.08)", display: "flex", alignItems: "center", justifyContent: "center", fontSize: 16, color: "#9FB3C8" }}>☰</div>
          <span style={{ whiteSpace: "nowrap", overflow: "hidden", textOverflow: "ellipsis", padding: "0 12px" }}>{title}</span>
          <div style={{ width: 32, height: 32, borderRadius: "50%", background: "rgba(255,255,255,.1)", display: "flex", alignItems: "center", justifyContent: "center", fontSize: 16, color: "#E8EEF5" }}>✕</div>
        </div>
        <div style={body}>{children}</div>
      </div>
    );
  }

  if (theme.chrome === "ubuntu") {
    const ctrl = (label: string, bg: string) => (
      <div key={label} style={{ width: 30, height: 30, marginLeft: 8, borderRadius: "50%", background: bg, color: "#FFFFFF", fontSize: 15, fontWeight: 700, display: "flex", alignItems: "center", justifyContent: "center" }}>{label}</div>
    );
    return (
      <div
        style={{
          display: "flex",
          flexDirection: "column",
          borderRadius: theme.radius,
          overflow: "hidden",
          border: "1px solid rgba(255,255,255,.14)",
          boxShadow: "0 28px 72px rgba(0,0,0,.58)",
          fontFamily: fonts.ui,
          ...style,
        }}
      >
        <div
          style={{
            height: 58,
            background: "linear-gradient(180deg, #383338 0%, #2C282C 100%)",
            borderBottom: "1px solid rgba(255,255,255,.09)",
            display: "flex",
            alignItems: "center",
            padding: "0 18px",
            color: "#F5EDF2",
            fontSize: 22,
            fontWeight: 600,
          }}
        >
          <span style={{ flex: 1, whiteSpace: "nowrap", overflow: "hidden", textOverflow: "ellipsis" }}>{title}</span>
          {ctrl("–", "rgba(255,255,255,.14)")}
          {ctrl("□", "rgba(255,255,255,.14)")}
          {ctrl("✕", "#E95420")}
        </div>
        <div style={body}>{children}</div>
      </div>
    );
  }

  if (theme.chrome === "mint") {
    const ctrl = (label: string, bg: string, fg: string) => (
      <div key={label} style={{ width: 28, height: 28, marginLeft: 8, borderRadius: "50%", background: bg, color: fg, fontSize: 15, fontWeight: 700, display: "flex", alignItems: "center", justifyContent: "center" }}>{label}</div>
    );
    return (
      <div
        style={{
          display: "flex",
          flexDirection: "column",
          borderRadius: theme.radius,
          overflow: "hidden",
          border: "2px solid rgba(20, 44, 24, .55)",
          boxShadow: "0 26px 68px rgba(0,0,0,.48)",
          fontFamily: fonts.ui,
          ...style,
        }}
      >
        <div
          style={{
            height: 56,
            background: "linear-gradient(180deg, #F3F5F4 0%, #DFE5E1 100%)",
            borderBottom: "1px solid #C2CCC5",
            display: "flex",
            alignItems: "center",
            padding: "0 18px",
            color: "#1F2922",
            fontSize: 22,
            fontWeight: 700,
          }}
        >
          <span style={{ width: 14, height: 14, borderRadius: "50%", background: "#87CF3E", marginRight: 12, boxShadow: "0 0 0 2px rgba(31,41,34,.18)" }} />
          <span style={{ flex: 1, whiteSpace: "nowrap", overflow: "hidden", textOverflow: "ellipsis" }}>{title}</span>
          {ctrl("–", "#CBD5CE", "#1F2922")}
          {ctrl("□", "#CBD5CE", "#1F2922")}
          {ctrl("✕", "#E06C5A", "#FFFFFF")}
        </div>
        <div style={body}>{children}</div>
      </div>
    );
  }

  if (theme.chrome === "pop_os") {
    const ctrl = (label: string, bg: string, fg: string) => (
      <div key={label} style={{ width: 30, height: 30, marginLeft: 8, borderRadius: "50%", background: bg, color: fg, fontSize: 15, fontWeight: 700, display: "flex", alignItems: "center", justifyContent: "center" }}>{label}</div>
    );
    return (
      <div
        style={{
          display: "flex",
          flexDirection: "column",
          borderRadius: theme.radius,
          overflow: "hidden",
          border: `2px solid ${theme.accent}`,
          boxShadow: `0 26px 68px rgba(0,0,0,.58), 0 0 28px ${theme.accent}33`,
          fontFamily: fonts.ui,
          ...style,
        }}
      >
        <div
          style={{
            height: 56,
            background: "linear-gradient(180deg, #2D3239 0%, #23272D 100%)",
            borderBottom: "1px solid rgba(72,185,199,.25)",
            display: "flex",
            alignItems: "center",
            padding: "0 18px",
            color: "#EEF4F6",
            fontSize: 22,
            fontWeight: 600,
          }}
        >
          <span style={{ padding: "3px 9px", borderRadius: 7, background: "rgba(72,185,199,.18)", color: "#48B9C7", fontFamily: fonts.mono, fontSize: 14, fontWeight: 800, marginRight: 12 }}>COSMIC</span>
          <span style={{ flex: 1, whiteSpace: "nowrap", overflow: "hidden", textOverflow: "ellipsis" }}>{title}</span>
          {ctrl("–", "rgba(255,255,255,.12)", "#EEF4F6")}
          {ctrl("□", "rgba(255,255,255,.12)", "#EEF4F6")}
          {ctrl("✕", "#FAA41A", "#0C1B1E")}
        </div>
        <div style={body}>{children}</div>
      </div>
    );
  }

  if (theme.chrome === "omarchy") {
    return (
      <div
        style={{
          display: "flex",
          flexDirection: "column",
          borderRadius: theme.radius,
          overflow: "hidden",
          border: `2.5px solid ${theme.accent}`,
          boxShadow: `0 0 0 1px ${theme.accent2}55, 0 26px 68px rgba(0,0,0,.66), 0 0 34px ${theme.accent}38`,
          fontFamily: fonts.mono,
          ...style,
        }}
      >
        <div
          style={{
            height: 46,
            background: "#16161E",
            borderBottom: `1px solid ${theme.accent}44`,
            display: "flex",
            alignItems: "center",
            justifyContent: "space-between",
            padding: "0 18px",
            color: "#C0CAF5",
            fontSize: 19,
            fontWeight: 700,
          }}
        >
          <div style={{ display: "flex", alignItems: "center", gap: 10, minWidth: 0 }}>
            <span style={{ width: 10, height: 10, borderRadius: 3, background: theme.accent2, boxShadow: `0 0 10px ${theme.accent2}`, flexShrink: 0 }} />
            <span style={{ whiteSpace: "nowrap", overflow: "hidden", textOverflow: "ellipsis" }}>{title}</span>
          </div>
          <span style={{ fontSize: 14, color: "#7DCFFF", letterSpacing: 0.6, opacity: 0.85, marginLeft: 12, flexShrink: 0 }}>HYPR · TILE</span>
        </div>
        <div style={body}>{children}</div>
      </div>
    );
  }

  // flat (estilo Canva / neo-brutalista)
  return (
    <div style={{ display: "flex", flexDirection: "column", borderRadius: theme.radius, border: `6px solid ${brand.ink}`, boxShadow: `14px 14px 0 ${brand.ink}`, overflow: "hidden", fontFamily: fonts.display, ...style }}>
      <div style={{ height: 66, background: theme.accent, borderBottom: `6px solid ${brand.ink}`, display: "flex", alignItems: "center", padding: "0 26px", fontSize: 26, fontWeight: 700, color: theme.onAccent }}>{title}</div>
      <div style={body}>{children}</div>
    </div>
  );
};
