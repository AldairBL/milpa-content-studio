import React from "react";
import { Theme } from "../design/themes";
import { brand, fonts, SAFE } from "../design/tokens";
import { Enter } from "../design/anim";
import { useDesktopLeftInset, useIsGnomeDesktop } from "../components/Desktop";

export const Safe: React.FC<{ children: React.ReactNode; justify?: React.CSSProperties["justifyContent"]; gap?: number }> = ({ children, justify = "center", gap = 36 }) => {
  const leftInset = useDesktopLeftInset();
  return (
    <div style={{ position: "absolute", inset: 0, padding: `${SAFE.top}px ${SAFE.side}px ${SAFE.bottom}px ${SAFE.side + leftInset}px`, display: "flex", flexDirection: "column", justifyContent: justify, gap }}>{children}</div>
  );
};

export const Chip: React.FC<{ theme: Theme; children: React.ReactNode }> = ({ theme, children }) => (
  <div style={{ alignSelf: "flex-start", padding: "10px 26px", borderRadius: theme.chrome === "flat" ? 12 : 999, background: theme.accent, color: theme.onAccent, fontSize: 28, fontWeight: 800, fontFamily: fonts.display, border: theme.chrome === "flat" ? `4px solid ${brand.ink}` : "none", boxShadow: "0 6px 18px rgba(0,0,0,.28)" }}>{children}</div>
);

export const Heading: React.FC<{ theme: Theme; kicker?: string; title: string; size?: number; delay?: number }> = ({ theme, kicker, title, size = 66, delay = 0 }) => {
  const onGnome = useIsGnomeDesktop();
  const titleColor = onGnome ? "#FFFFFF" : theme.text;
  const adaptiveSize = title.length <= 32 ? size : title.length <= 52 ? Math.min(size, 56) : Math.min(size, 48);

  return (
    <Enter delay={delay} style={{ display: "flex", flexDirection: "column", gap: 18 }}>
      {kicker && <Chip theme={theme}>{kicker}</Chip>}
      <div style={{ fontFamily: fonts.display, fontWeight: 800, fontSize: adaptiveSize, lineHeight: 1.08, color: titleColor, textShadow: onGnome || theme.chrome === "gnome" ? "0 3px 12px rgba(0,0,0,.55)" : "none" }}>{title}</div>
    </Enter>
  );
};
