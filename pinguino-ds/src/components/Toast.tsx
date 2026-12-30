import React from "react";
import { Theme } from "../design/themes";
import { brand, fonts } from "../design/tokens";

/** Notificación estilo escritorio (la del video: "¡Linus Torvalds presentó Linux 7.3!") */
export const Toast: React.FC<{ theme: Theme; title: string; body?: string; icon?: string; style?: React.CSSProperties }> = ({ theme, title, body, icon = "🐧", style }) => {
  const base: React.CSSProperties = { display: "flex", gap: 22, alignItems: "center", padding: "24px 28px", ...style };
  const iconBox = (bg: string) => <div style={{ width: 84, height: 84, borderRadius: 16, background: bg, display: "flex", alignItems: "center", justifyContent: "center", fontSize: 50, flexShrink: 0 }}>{icon}</div>;
  const text = (tc: string, bc: string, f: string) => (
    <div style={{ fontFamily: f }}>
      <div style={{ fontSize: 34, fontWeight: 700, color: tc, lineHeight: 1.2 }}>{title}</div>
      {body && <div style={{ fontSize: 26, color: bc, marginTop: 6 }}>{body}</div>}
    </div>
  );
  if (theme.chrome === "gnome")
    return <div style={{ ...base, background: "rgba(24,28,34,.94)", border: "2px solid #0a0d11", borderRadius: 14, boxShadow: "0 14px 40px rgba(0,0,0,.5)" }}>{iconBox("#d8571b")}{text("#FFE27A", "#d5dbe3", fonts.ui)}</div>;
  if (theme.chrome === "neon")
    return <div style={{ ...base, background: "rgba(10,18,28,.9)", border: `3px solid ${brand.cyan}`, borderRadius: 28, boxShadow: "0 0 40px rgba(34,228,255,.5)" }}>{iconBox("rgba(34,228,255,.15)")}{text("#fff", "#9FB3C8", fonts.display)}</div>;
  if (theme.chrome === "ide")
    return <div style={{ ...base, background: "#11111b", borderLeft: `10px solid ${theme.accent}`, borderRadius: 16, boxShadow: "0 20px 50px rgba(0,0,0,.5)" }}>{iconBox("#1e1e2e")}{text("#fff", "#9A9AB5", fonts.ui)}</div>;
  if (theme.chrome === "pop_os")
    return <div style={{ ...base, background: "rgba(27,31,35,.95)", border: `2px solid ${theme.accent}`, borderRadius: 16, boxShadow: "0 20px 50px rgba(0,0,0,.55)" }}>{iconBox("rgba(72,185,199,.18)")}{text("#EEF4F6", "#BCE6EC", fonts.ui)}</div>;
  if (theme.chrome === "omarchy")
    return <div style={{ ...base, background: "rgba(22,22,30,.96)", border: `2px solid ${theme.accent}`, borderRadius: 10, boxShadow: "0 18px 46px rgba(0,0,0,.6), 0 0 24px rgba(122,162,247,.25)" }}>{iconBox("rgba(122,162,247,.16)")}{text("#C0CAF5", "#9AA5CE", fonts.mono)}</div>;
  return <div style={{ ...base, background: "#fff", border: `6px solid ${brand.ink}`, borderRadius: 22, boxShadow: `10px 10px 0 ${brand.ink}` }}>{iconBox(brand.yellow)}{text(brand.ink, "#55606D", fonts.display)}</div>;
};
