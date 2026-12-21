import React from "react";
import { interpolate, useCurrentFrame, useVideoConfig } from "remotion";
import { Theme } from "../design/themes";
import { brand, fonts } from "../design/tokens";
import { Desktop } from "../components/Desktop";
import { Window } from "../components/Window";
import { BrowserWindow } from "../components/BrowserWindow";
import { Toast } from "../components/Toast";
import { Enter } from "../design/anim";
import { Chip, Heading, Safe } from "./shared";

export type NewsData = { tag?: string; headline: string; bullets?: string[]; source?: string; url?: string; icon?: string };

const Bullets: React.FC<{ theme: Theme; items: string[]; start?: number; color?: string; size?: number }> = ({ theme, items, start = 20, color, size = 42 }) => (
  <div style={{ display: "flex", flexDirection: "column", gap: 26 }}>
    {items.map((b, i) => (
      <Enter key={i} delay={start + i * 14} style={{ display: "flex", gap: 20, fontFamily: fonts.display, fontSize: size, fontWeight: 500, color: color ?? theme.text, lineHeight: 1.25 }}>
        <span style={{ color: theme.accent, fontWeight: 800 }}>▸</span><span>{b}</span>
      </Enter>
    ))}
  </div>
);

export const NewsScene: React.FC<{ theme: Theme; layout: string; data: NewsData }> = ({ theme, layout, data }) => {
  const frame = useCurrentFrame();
  const { durationInFrames } = useVideoConfig();
  const bullets = data.bullets ?? [];
  const tag = data.tag ?? "Noticia";

  if (layout === "browser") {
    const urlText = data.url ?? (data.source ? `https://${data.source.toLowerCase().replace(/[^a-z0-9.-]+/g, "")}` : "https://noticias.dev/ultima-hora");
    const stepFrames = Math.max(18, Math.floor((durationInFrames * 0.65) / Math.max(1, bullets.length)));
    const activeIdx = Math.min(bullets.length - 1, Math.floor(frame / stepFrames));

    return (
      <Desktop theme={theme} taskbar={`Firefox — ${data.source ?? tag}`}>
        <Safe justify="flex-start" gap={20}>
          <BrowserWindow theme={theme} url={urlText} tabTitle={data.source ?? tag} style={{ flex: 1 }}>
            <div style={{ display: "flex", alignItems: "center", justifyContent: "space-between", marginBottom: 18 }}>
              <span style={{ background: brand.red, color: "#FFFFFF", fontFamily: fonts.display, fontWeight: 800, fontSize: 24, padding: "8px 18px", borderRadius: 8 }}>
                {tag}
              </span>
              {data.source && (
                <span style={{ fontFamily: fonts.mono, fontSize: 22, color: "#475569", fontWeight: 700 }}>
                  {data.source}
                </span>
              )}
            </div>

            <div style={{ fontFamily: fonts.display, fontWeight: 800, fontSize: 54, lineHeight: 1.1, color: brand.ink, marginBottom: 26 }}>
              {data.headline}
            </div>

            <div style={{ display: "flex", flexDirection: "column", gap: 18, flex: 1, justifyContent: "center" }}>
              {bullets.map((b, i) => {
                const isActive = i === activeIdx;
                return (
                  <Enter
                    key={i}
                    delay={i * stepFrames}
                    style={{
                      display: "flex",
                      gap: 18,
                      alignItems: "flex-start",
                      padding: "20px 22px",
                      borderRadius: 12,
                      background: isActive ? "#EFF6FF" : "#F8FAFC",
                      borderLeft: `8px solid ${isActive ? brand.red : "#CBD5E1"}`,
                      borderTop: "1px solid #E2E8F0",
                      borderRight: "1px solid #E2E8F0",
                      borderBottom: "1px solid #E2E8F0",
                    }}
                  >
                    <span style={{ fontFamily: fonts.mono, fontWeight: 800, fontSize: 28, color: isActive ? brand.red : "#2563EB" }}>
                      {i + 1}.
                    </span>
                    <span style={{ fontFamily: fonts.display, fontWeight: isActive ? 700 : 600, fontSize: 33, color: brand.ink, lineHeight: 1.25 }}>
                      {b}
                    </span>
                  </Enter>
                );
              })}
            </div>

            <div style={{ marginTop: 20, paddingTop: 14, borderTop: "2px solid #E2E8F0", display: "flex", justifyContent: "space-between", fontFamily: fonts.mono, fontSize: 22, color: "#64748B" }}>
              <span>fuente: {data.source ?? "redacción"}</span>
              <span>@elpinguinoconsombrero</span>
            </div>
          </BrowserWindow>
        </Safe>
      </Desktop>
    );
  }

  if (layout === "notification")
    return (
      <Desktop theme={theme} taskbar="Noticias">
        <Safe justify="flex-start" gap={44}>
          <Enter><Toast theme={theme} title={data.headline} body={tag} icon={data.icon ?? "🐧"} /></Enter>
          <Enter delay={14}>
            <Window theme={theme} title="noticias — terminal">
              <div style={{ fontFamily: fonts.mono, fontSize: 36, color: theme.accent2, marginBottom: 24 }}>$ ./resumen.sh</div>
              <Bullets theme={theme} items={bullets} color={theme.codeText} size={38} start={30} />
              {data.source && <div style={{ fontFamily: fonts.mono, fontSize: 28, color: theme.muted, marginTop: 30 }}>fuente: {data.source}</div>}
            </Window>
          </Enter>
        </Safe>
      </Desktop>
    );

  if (layout === "ticker") {
    const text = bullets.join("   •   ") + "   •   ";
    const x = -((frame * 7) % (text.length * 24));
    return (
      <Desktop theme={theme} taskbar="Noticias">
        <Safe gap={50}>
          <Heading theme={theme} kicker={tag} title={data.headline} size={92} />
        </Safe>
        <div style={{ position: "absolute", left: 0, right: 0, bottom: 380, height: 96, background: theme.accent, color: theme.onAccent, overflow: "hidden", display: "flex", alignItems: "center", borderTop: theme.chrome === "flat" ? `6px solid ${brand.ink}` : "none", borderBottom: theme.chrome === "flat" ? `6px solid ${brand.ink}` : "none" }}>
          <div style={{ whiteSpace: "nowrap", transform: `translateX(${x}px)`, fontFamily: fonts.display, fontWeight: 700, fontSize: 40 }}>{text.repeat(4)}</div>
        </div>
      </Desktop>
    );
  }

  // headline
  return (
    <Desktop theme={theme} taskbar="Noticias">
      <Safe gap={44}>
        <Enter style={{ background: theme.chrome === "flat" ? "#fff" : "rgba(0,0,0,.28)", border: theme.chrome === "flat" ? `6px solid ${brand.ink}` : `2px solid ${theme.accent}`, borderRadius: theme.radius + 10, padding: "48px 48px 52px", boxShadow: theme.chrome === "flat" ? `14px 14px 0 ${brand.ink}` : "0 24px 60px rgba(0,0,0,.4)", display: "flex", flexDirection: "column", gap: 34 }}>
          <Chip theme={theme}>{tag}</Chip>
          <div style={{ fontFamily: fonts.display, fontWeight: 800, fontSize: 80, lineHeight: 1.08, color: theme.text }}>{data.headline}</div>
          <div style={{ height: 8, width: interpolate(frame, [10, 40], [0, 360], { extrapolateRight: "clamp" }), background: theme.accent, borderRadius: 4 }} />
          <Bullets theme={theme} items={bullets} />
          {data.source && <div style={{ fontFamily: fonts.mono, fontSize: 28, color: theme.muted }}>fuente: {data.source}</div>}
        </Enter>
      </Safe>
    </Desktop>
  );
};
