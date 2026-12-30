import React from "react";
import { Img, spring, staticFile, useCurrentFrame, useVideoConfig } from "remotion";
import { Theme } from "../design/themes";
import { brand, channel, fonts } from "../design/tokens";
import { Desktop } from "../components/Desktop";
import { Window } from "../components/Window";
import { Penguin3D } from "../components/Penguin3D";
import { Enter, useTyped } from "../design/anim";
import { Safe } from "./shared";

export type BrandData = {
  cta?: string;
  title?: string;
  hook?: string;
  category?: string;
  coverImage?: string;
};

const TopicVisual: React.FC<{ category?: string; title: string }> = ({ category, title }) => {
  const cat = (category ?? "devops").toLowerCase();

  if (cat === "noticias") {
    return (
      <div style={{ background: "#FFFFFF", borderRadius: 12, padding: 26, border: "2px solid #cbd5e1", display: "flex", flexDirection: "column", gap: 16 }}>
        <div style={{ display: "flex", alignItems: "center", gap: 10, borderBottom: "2px solid #e2e8f0", paddingBottom: 12 }}>
          <span style={{ background: brand.red, color: "#fff", fontFamily: fonts.display, fontWeight: 800, fontSize: 20, padding: "5px 14px", borderRadius: 6 }}>
            ÚLTIMA HORA
          </span>
          <span style={{ fontFamily: fonts.mono, fontSize: 20, color: "#475569" }}>noticias.dev · hoy</span>
        </div>
        <div style={{ display: "flex", gap: 18, alignItems: "center" }}>
          <div style={{ width: 96, height: 96, borderRadius: 16, background: "#0f172a", display: "flex", alignItems: "center", justifyContent: "center", fontSize: 52, flexShrink: 0 }}>
            🌐
          </div>
          <div style={{ fontFamily: fonts.display, fontWeight: 800, fontSize: 30, color: brand.ink, lineHeight: 1.2 }}>
            {title}
          </div>
        </div>
      </div>
    );
  }

  if (cat === "roadmap") {
    return (
      <div style={{ background: "#0c1117", borderRadius: 12, padding: 26, border: `2px solid ${brand.cyan}`, display: "flex", alignItems: "center", justifyContent: "space-between", gap: 12 }}>
        {["1. Bases", "2. Práctica", "3. Prod"].map((step, i) => (
          <React.Fragment key={step}>
            <div style={{ flex: 1, background: i === 1 ? brand.cyan : "#1e293b", color: i === 1 ? brand.ink : "#fff", padding: "18px 12px", borderRadius: 10, textAlign: "center", fontFamily: fonts.mono, fontWeight: 800, fontSize: 24 }}>
              {step}
            </div>
            {i < 2 && <span style={{ color: brand.yellow, fontFamily: fonts.mono, fontWeight: 800, fontSize: 30 }}>→</span>}
          </React.Fragment>
        ))}
      </div>
    );
  }

  return (
    <div style={{ background: "#0c1117", borderRadius: 12, padding: 24, border: "1px solid #334155", fontFamily: fonts.mono, fontSize: 26, lineHeight: 1.5, color: "#E6EDF3" }}>
      <div><span style={{ color: brand.green }}>root@desktop</span>:~# ./run-topic.sh</div>
      <div style={{ color: brand.yellow, fontWeight: 700, marginTop: 6 }}>▶ {title}</div>
      <div style={{ color: brand.cyan, marginTop: 4 }}>[OK] listo para producción</div>
    </div>
  );
};

export const BrandScene: React.FC<{ theme: Theme; layout: string; kind: "intro" | "outro"; data?: BrandData }> = ({ theme, layout, kind, data }) => {
  const frame = useCurrentFrame();
  const { fps } = useVideoConfig();
  const s = spring({ frame, fps, config: { damping: 14 } });
  const cta = data?.cta ?? "Sígueme para más tips de código";

  if (kind === "intro") {
    const titleText = data?.title ?? channel.name;
    const hookText = data?.hook ?? channel.tagline;
    const catLabel = (data?.category ?? "dev").toUpperCase();
    const titleSize = titleText.length <= 36 ? 64 : titleText.length <= 58 ? 54 : 46;
    const floatY = Math.sin(frame / 12) * 8;

    return (
      <Desktop theme={theme} taskbar={titleText}>
        <Safe justify="space-between" gap={22}>
          <Enter style={{ alignSelf: "flex-start" }}>
            <div style={{ background: brand.red, color: "#FFFFFF", fontFamily: fonts.display, fontWeight: 800, fontSize: 28, padding: "10px 24px", borderRadius: 8, letterSpacing: 1 }}>
              {catLabel} · {channel.name.toUpperCase()}
            </div>
          </Enter>

          {data?.coverImage ? (
            <Enter delay={4}>
              <Window theme={theme} title="visor-imagenes — portada">
                <Img src={staticFile(data.coverImage)} style={{ width: "100%", height: 340, objectFit: "cover", borderRadius: 8 }} />
              </Window>
            </Enter>
          ) : (
            <div
              style={{
                alignSelf: "center",
                transform: `translateY(${floatY}px) scale(${0.86 + 0.14 * s})`,
                opacity: s,
                marginTop: -12,
                marginBottom: -12,
                filter: "drop-shadow(0 18px 30px rgba(0,0,0,0.45))",
              }}
            >
              <Penguin3D
                width={540}
                height={540}
                animation="Wave"
                showRing
                showTablet
                yaw={-14}
                pitch={6}
                zoom={1.06}
              />
            </div>
          )}

          <Enter delay={8} style={{ background: "rgba(14,22,33,.84)", border: `2px solid ${theme.accent}`, borderRadius: theme.radius + 8, padding: "30px 34px", display: "flex", flexDirection: "column", gap: 16 }}>
            <div style={{ fontFamily: fonts.display, fontWeight: 800, fontSize: titleSize, lineHeight: 1.08, color: "#FFFFFF" }}>
              {titleText}
            </div>
            <div style={{ fontFamily: fonts.display, fontWeight: 500, fontSize: 32, lineHeight: 1.3, color: "#CFE0F5" }}>
              {hookText}
            </div>
          </Enter>
        </Safe>
      </Desktop>
    );
  }

  const { durationInFrames } = useVideoConfig();
  const t1 = 3;
  const t2 = Math.max(10, Math.round(durationInFrames * 0.13));
  const t3 = Math.max(20, Math.round(durationInFrames * 0.27));
  const t4 = Math.max(32, Math.round(durationInFrames * 0.42));
  const followCmd = "$ follow " + channel.handle;
  const l1 = useTyped("$ whoami", t1, Math.max(26, Math.ceil(8 / Math.max(0.2, (t2 - t1) / fps))));
  const l2 = useTyped(channel.name, t2, Math.max(36, Math.ceil(channel.name.length / Math.max(0.25, (t3 - t2) / fps))));
  const l3 = useTyped(followCmd, t3, Math.max(36, Math.ceil(followCmd.length / Math.max(0.25, (t4 - t3) / fps))));
  const l4BudgetSec = Math.max(0.35, (durationInFrames * 0.72 - t4) / fps);
  const l4 = useTyped(cta, t4, Math.max(38, Math.ceil(cta.length / l4BudgetSec)));
  const switchToSpinFrame = Math.round(durationInFrames * 0.55);
  const spinOutro = frame >= switchToSpinFrame;

  if (layout === "boot")
    return (
      <Desktop theme={theme} taskbar={channel.name}>
        <Safe justify="space-between" gap={26}>
          <div style={{ alignSelf: "center", transform: `scale(${0.84 + 0.16 * s})`, opacity: s, filter: "drop-shadow(0 16px 26px rgba(0,0,0,0.45))" }}>
            <Penguin3D
              width={430}
              height={430}
              animation="Celebrate"
              showRing
              showTablet
              yaw={8}
              pitch={6}
              zoom={1.05}
            />
          </div>
          <Window theme={theme} title={`${channel.sub.toLowerCase()} — bash`}>
            <div style={{ fontFamily: fonts.mono, fontSize: 34, lineHeight: 1.55, minHeight: 340, width: "100%", overflowWrap: "break-word", wordBreak: "break-word" }}>
              <div style={{ color: theme.accent2 }}>{l1}</div>
              <div style={{ color: theme.accent, fontWeight: 700, fontSize: 44 }}>{l2}</div>
              <div style={{ color: theme.accent2 }}>{l3}</div>
              <div style={{ whiteSpace: "pre-wrap", overflowWrap: "break-word", marginTop: 8 }}>{l4}</div>
            </div>
          </Window>
        </Safe>
      </Desktop>
    );

  return (
    <Desktop theme={theme} taskbar={channel.name} icons={false}>
      <Safe justify="space-between" gap={24}>
        <Enter style={{ alignSelf: "center" }}>
          <div style={{ background: brand.red, color: "#FFFFFF", fontFamily: fonts.display, fontWeight: 800, fontSize: 26, padding: "10px 26px", borderRadius: 999, letterSpacing: 1.5 }}>
            {channel.sub} · {channel.tagline}
          </div>
        </Enter>
        <div style={{ transform: `scale(${0.78 + 0.22 * s})`, opacity: s, alignSelf: "center", filter: "drop-shadow(0 20px 34px rgba(0,0,0,0.48))" }}>
          <Penguin3D
            width={580}
            height={580}
            animation={spinOutro ? "Turnaround" : "Celebrate"}
            timeOffset={spinOutro ? -(switchToSpinFrame / fps) : 0}
            showRing
            showTablet
            yaw={spinOutro ? 0 : 8}
            pitch={6}
            zoom={1.06}
          />
        </div>
        <Enter
          delay={12}
          style={{
            background: "rgba(14,22,33,.86)",
            border: `2px solid ${theme.accent}`,
            borderRadius: theme.radius + 8,
            padding: "28px 32px",
            textAlign: "center",
            fontFamily: fonts.display,
            fontWeight: 800,
            fontSize: 46,
            color: "#FFFFFF",
            lineHeight: 1.18,
          }}
        >
          {cta}
          <div style={{ fontFamily: fonts.mono, fontSize: 38, fontWeight: 700, color: theme.accent, marginTop: 14 }}>
            {channel.handle}
          </div>
        </Enter>
      </Safe>
    </Desktop>
  );
};
