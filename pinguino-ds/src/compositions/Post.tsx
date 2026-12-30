import React from "react";
import { AbsoluteFill, useVideoConfig } from "remotion";
import "../design/fonts";
import { resolveThemeWithPlan, THEME_IDS, ThemeId, VisualPlan } from "../design/themes";
import { makeRng, pick, POST_LAYOUTS } from "../design/variety";
import { brand, channel, fonts, FORMATS, FormatId } from "../design/tokens";
import { LogoBadge } from "../components/Brand";
import { Window } from "../components/Window";
import { BrowserWindow } from "../components/BrowserWindow";
import { CodeBlock } from "../components/CodeBlock";
import {
  AppIconId,
  DistroAppGrid,
  DistroDock,
  DistroTopBar,
  DistroWallpaper,
  isDistroChrome,
} from "../components/DistroChrome";

export type PostSpec = {
  kind: "cover" | "tip" | "news" | "list" | "pipeline";
  format?: FormatId | "story";
  theme?: ThemeId | "auto";
  layout?: "poster" | "card" | "split";
  seed?: string;
  avoidTheme?: ThemeId;
  visualPlan?: VisualPlan;
  kicker?: string;
  title: string;
  subtitle?: string;
  code?: string;
  filename?: string;
  items?: string[];
  steps?: { label: string; detail?: string; status?: "done" | "active" | "next" }[];
  source?: string;
  url?: string;
  page?: string; // "1/5" en carruseles
};

export const POST_SIZE = { ...FORMATS, story: { width: 1080, height: 1920 } } as const;

const titleSize = (t: string, compact: boolean) => {
  if (compact) {
    return t.length <= 24 ? 74 : t.length <= 42 ? 62 : t.length <= 68 ? 52 : 44;
  }
  return t.length <= 28 ? 104 : t.length <= 48 ? 84 : t.length <= 80 ? 68 : 56;
};

const fitCodeFontSize = (code: string, innerWidth: number, maxHeight: number, max = 32, min = 18): number => {
  const lines = code.split("\n");
  for (let fs = max; fs >= min; fs -= 1) {
    const charsPerLine = Math.max(12, Math.floor(innerWidth / (fs * 0.62)));
    const wrappedLines = lines.reduce(
      (acc, line) => acc + Math.max(1, Math.ceil(Math.max(1, line.length) / charsPerLine)),
      0,
    );
    if (wrappedLines * fs * 1.5 <= maxHeight) {
      return fs;
    }
  }
  return min;
};

export const Post: React.FC<{ spec: PostSpec }> = ({ spec }) => {
  const { width, height } = useVideoConfig();
  const rng = makeRng(spec.seed ?? spec.title);
  const theme = resolveThemeWithPlan(spec.theme, spec.visualPlan, () => pick(rng, THEME_IDS, spec.avoidTheme));
  if (spec.visualPlan?.composition !== undefined && !POST_LAYOUTS.includes(spec.visualPlan.composition as (typeof POST_LAYOUTS)[number])) {
    throw new Error(`Invalid visualPlan.composition: "${spec.visualPlan.composition}" (expected one of: ${POST_LAYOUTS.join(", ")})`);
  }
  const plannedLayout = POST_LAYOUTS.find((item) => item === spec.visualPlan?.composition);
  const specLayout = POST_LAYOUTS.find((item) => item === spec.layout);
  const layout = plannedLayout ?? specLayout ?? pick(rng, POST_LAYOUTS);
  const flat = theme.chrome === "flat";
  const distro = isDistroChrome(theme.chrome) ? theme.chrome : null;
  const ink = brand.ink;

  const listCount = spec.items?.length ?? 0;
  const stepCount = spec.steps?.length ?? listCount;
  const hasHeavyContent =
    (spec.kind === "tip" && Boolean(spec.code)) ||
    (spec.kind === "list" && listCount >= 3) ||
    (spec.kind === "pipeline" && stepCount >= 3) ||
    (spec.kind === "news" && listCount >= 3) ||
    (distro !== null && spec.kind === "cover");
  const compact = height <= 1120 || (height <= 1360 && (hasHeavyContent || distro !== null));

  const pageParts = spec.page?.split("/").map((p) => parseInt(p.trim(), 10));
  const showSwipeArrow =
    pageParts !== undefined &&
    pageParts.length === 2 &&
    Number.isFinite(pageParts[0]) &&
    Number.isFinite(pageParts[1]) &&
    pageParts[0] < pageParts[1];

  const activeDistroApp: AppIconId =
    spec.kind === "tip" ? "terminal" : spec.kind === "list" ? "code" : spec.kind === "pipeline" ? "monitor" : spec.kind === "news" ? "web" : "files";

  // Formas decorativas (estilo Canva), posiciones según la semilla
  const shapes = [0, 1, 2].map((i) => ({
    x: Math.round(rng() * 900 - 100), y: Math.round(rng() * 1200 - 100), s: Math.round(220 + rng() * 380), round: rng() > 0.45, c: [theme.accent, theme.accent2, brand.yellow][i],
  }));

  const title = (
    <div
      style={{
        fontFamily: fonts.display,
        fontWeight: 800,
        fontSize: titleSize(spec.title, compact),
        lineHeight: 1.06,
        letterSpacing: -1,
        color: !distro && layout === "split" ? theme.onAccent : theme.text,
        textShadow: distro ? "0 2px 12px rgba(0,0,0,.35)" : "none",
      }}
    >
      {spec.title}
    </div>
  );
  const kicker = spec.kicker && (
    <div
      style={{
        alignSelf: "flex-start",
        fontFamily: fonts.display,
        fontWeight: 700,
        fontSize: compact ? 24 : 30,
        padding: compact ? "7px 20px" : "10px 28px",
        borderRadius: flat ? 14 : 999,
        background: !distro && layout === "split" ? ink : theme.accent,
        color: !distro && layout === "split" ? "#fff" : theme.onAccent,
        border: flat ? `4px solid ${ink}` : "none",
      }}
    >
      {spec.kicker}
    </div>
  );
  const sub = spec.subtitle && (
    <div
      style={{
        fontFamily: fonts.display,
        fontWeight: 500,
        fontSize: compact ? 30 : 38,
        lineHeight: 1.28,
        color: !distro && layout === "split" ? theme.onAccent : theme.muted,
      }}
    >
      {spec.subtitle}
    </div>
  );

  const padLeft = distro === "ubuntu" ? 96 : compact ? 50 : 68;
  const padRight = compact ? 50 : 68;
  const padTop =
    distro === "fedora" || distro === "ubuntu" || distro === "pop_os"
      ? 72
      : distro === "omarchy"
        ? 66
        : distro === "mint"
          ? 44
          : compact
            ? 46
            : 64;
  const padBottom =
    distro === "fedora" || distro === "pop_os"
      ? 114
      : distro === "mint"
        ? 72
        : distro === "omarchy"
          ? 68
          : 42;
  const cardPadX = compact ? 38 : 52;
  const windowPad = compact ? 24 : 32;
  const useCardWrap = layout === "card" && !distro;
  const codeInnerWidth = width - padLeft - padRight - (useCardWrap ? cardPadX * 2 : 0) - windowPad * 2 - 16;
  const codeMaxHeight = Math.max(220, height - (distro ? 840 : layout === "split" ? 760 : 820));

  const content = (() => {
    if (distro && spec.kind === "cover") {
      return <DistroAppGrid distro={distro} />;
    }
    if (spec.kind === "tip" && spec.code) {
      const codeFs = fitCodeFontSize(spec.code, codeInnerWidth, codeMaxHeight, compact ? 30 : 36, 18);
      return (
        <Window theme={theme} title={spec.filename ?? "ejemplo.php"} pad={windowPad}>
          <CodeBlock code={spec.code} theme={theme} fontSize={codeFs} instant width={codeInnerWidth} />
        </Window>
      );
    }
    if (spec.kind === "pipeline") {
      const steps: NonNullable<PostSpec["steps"]> = spec.steps ?? (spec.items ?? []).map((label, i) => ({ label, status: i === 0 ? "done" as const : i === 1 ? "active" as const : "next" as const }));
      const dense = compact || steps.length >= 4;
      return (
        <div style={{ display: "flex", flexDirection: "column", gap: dense ? 6 : 10 }}>
          {steps.map((st, i) => {
            const isActive = st.status === "active" || (st.status === undefined && i === 1);
            const isDone = st.status === "done" || (st.status === undefined && i === 0);
            return (
              <div key={i} style={{ display: "flex", flexDirection: "column" }}>
                <div style={{ display: "flex", alignItems: "center", gap: dense ? 16 : 20, padding: dense ? "13px 20px" : "18px 24px", borderRadius: theme.radius, background: flat ? "#fff" : isActive ? "rgba(34,228,255,.12)" : "rgba(18,22,30,.78)", border: flat ? `4px solid ${ink}` : `2px solid ${isActive ? theme.accent : "rgba(255,255,255,.16)"}`, boxShadow: flat ? `6px 6px 0 ${ink}` : "none" }}>
                  <div style={{ minWidth: dense ? 46 : 54, height: dense ? 46 : 54, borderRadius: flat ? 12 : "50%", background: isActive ? theme.accent : isDone ? theme.accent2 : flat ? "#EFE7D6" : "rgba(255,255,255,.1)", color: isActive ? theme.onAccent : isDone ? ink : theme.text, display: "flex", alignItems: "center", justifyContent: "center", fontFamily: fonts.mono, fontWeight: 800, fontSize: dense ? 22 : 26, border: flat ? `3px solid ${ink}` : "none" }}>{isDone ? "✓" : i + 1}</div>
                  <div>
                    <div style={{ fontFamily: fonts.display, fontWeight: 800, fontSize: dense ? 28 : 34, color: theme.text }}>{st.label}</div>
                    {st.detail && <div style={{ fontFamily: fonts.mono, fontSize: dense ? 20 : 24, color: theme.muted, marginTop: 3 }}>{st.detail}</div>}
                  </div>
                </div>
                {i < steps.length - 1 && <div style={{ textAlign: "center", fontFamily: fonts.mono, fontSize: dense ? 20 : 26, fontWeight: 800, color: theme.accent, lineHeight: 1.05 }}>↓</div>}
              </div>
            );
          })}
        </div>
      );
    }
    if (spec.kind === "news") {
      const urlText = spec.url ?? (spec.source ? `https://${spec.source.toLowerCase().replace(/[^a-z0-9.-]+/g, "")}` : "https://noticias.dev/ultima-hora");
      return (
        <BrowserWindow theme={theme} url={urlText} tabTitle={spec.source ?? "Noticias"}>
          <div style={{ display: "flex", flexDirection: "column", gap: compact ? 13 : 18 }}>
            {(spec.items ?? []).map((it, i) => (
              <div key={i} style={{ display: "flex", gap: 14, alignItems: "flex-start", padding: compact ? "11px 16px" : "14px 18px", borderRadius: 10, background: "#F8FAFC", borderLeft: `6px solid ${brand.red}`, fontFamily: fonts.display, fontWeight: 600, fontSize: compact ? 27 : 32, color: ink, lineHeight: 1.24 }}>
                <span style={{ color: brand.red, fontWeight: 800 }}>▸</span>
                <span>{it}</span>
              </div>
            ))}
            {spec.source && <div style={{ fontFamily: fonts.mono, fontSize: compact ? 21 : 24, color: "#64748B", marginTop: 4 }}>fuente: {spec.source}</div>}
          </div>
        </BrowserWindow>
      );
    }
    if (spec.kind === "list") {
      const dense = compact || listCount >= 4;
      const listInner = (
        <div style={{ display: "flex", flexDirection: "column", gap: dense ? 16 : 24 }}>
          {(spec.items ?? []).map((it, i) => (
            <div key={i} style={{ display: "flex", gap: dense ? 16 : 24, alignItems: "center", fontFamily: fonts.display, fontWeight: 600, fontSize: dense ? 30 : 40, color: theme.text, lineHeight: 1.24 }}>
              <div style={{ minWidth: dense ? 52 : 68, height: dense ? 52 : 68, borderRadius: flat ? 16 : 34, background: i % 2 ? theme.accent2 : theme.accent, color: i % 2 ? ink : theme.onAccent, display: "flex", alignItems: "center", justifyContent: "center", fontWeight: 800, fontSize: dense ? 24 : 32, border: flat ? `4px solid ${ink}` : "none" }}>{i + 1}</div>
              <span>{it}</span>
            </div>
          ))}
          {spec.source && <div style={{ fontFamily: fonts.mono, fontSize: dense ? 22 : 28, color: theme.muted }}>fuente: {spec.source}</div>}
        </div>
      );
      if (distro) {
        return (
          <Window theme={theme} title={spec.kicker ?? "Checklist"} pad={compact ? 26 : 32}>
            {listInner}
          </Window>
        );
      }
      if (flat && !useCardWrap) {
        return (
          <div
            style={{
              background: "#fff",
              borderRadius: theme.radius + 10,
              padding: compact ? "26px 30px" : "34px 38px",
              border: `5px solid ${ink}`,
              boxShadow: `10px 10px 0 ${ink}`,
            }}
          >
            {listInner}
          </div>
        );
      }
      return listInner;
    }
    return null;
  })();

  const footer = (
    <div style={{ display: "flex", alignItems: "center", gap: 20, flexShrink: 0, paddingTop: 6 }}>
      <LogoBadge size={compact ? 74 : 88} />
      <div style={{ fontFamily: fonts.display, color: theme.text }}>
        <div style={{ fontWeight: 800, fontSize: compact ? 26 : 30, lineHeight: 1.15 }}>{channel.name}</div>
        <div style={{ fontWeight: 500, fontSize: compact ? 20 : 24, color: theme.muted, lineHeight: 1.2 }}>{channel.handle}</div>
      </div>
      <div style={{ marginLeft: "auto", display: "flex", alignItems: "center", gap: 14 }}>
        {spec.page && <div style={{ fontFamily: fonts.mono, fontWeight: 700, fontSize: compact ? 26 : 30, color: theme.muted }}>{spec.page}</div>}
        {distro && showSwipeArrow && (
          <div
            style={{
              width: 44,
              height: 44,
              borderRadius: "50%",
              background: theme.accent,
              color: theme.onAccent,
              display: "flex",
              alignItems: "center",
              justifyContent: "center",
              fontSize: 24,
              fontWeight: 900,
              boxShadow: "0 6px 18px rgba(0,0,0,.35)",
            }}
          >
            →
          </div>
        )}
      </div>
    </div>
  );

  // Diseño dedicado de escritorio por distro (Fedora Workstation / Ubuntu Yaru / Linux Mint Cinnamon)
  if (distro) {
    const distroClock = "jue 17 dic 15:42";
    return (
      <AbsoluteFill style={{ overflow: "hidden" }}>
        <DistroWallpaper distro={distro} />
        <DistroTopBar distro={distro} clock={distroClock} compact />
        <DistroDock distro={distro} activeApp={activeDistroApp} clock="15:42" compact />

        <AbsoluteFill
          style={{
            padding: `${padTop}px ${padRight}px ${padBottom}px ${padLeft}px`,
            display: "flex",
            flexDirection: "column",
            gap: 20,
          }}
        >
          <div style={{ flex: 1, minHeight: 0, overflow: "hidden", display: "flex", flexDirection: "column", gap: 22, justifyContent: layout === "card" ? "center" : "space-between" }}>
            <div style={{ flexShrink: 0, display: "flex", flexDirection: "column", gap: 16 }}>
              {kicker}
              {title}
              {sub}
            </div>
            <div style={{ flex: 1, minHeight: 0, overflow: "hidden", display: "flex", flexDirection: "column", justifyContent: "center" }}>
              {content}
            </div>
          </div>
          {footer}
        </AbsoluteFill>
      </AbsoluteFill>
    );
  }

  return (
    <AbsoluteFill style={{ background: theme.bg, overflow: "hidden" }}>
      {shapes.map((s, i) => (
        <div key={i} style={{ position: "absolute", left: s.x, top: s.y, width: s.s, height: s.s, borderRadius: s.round ? "50%" : 48, background: flat ? s.c : "transparent", border: flat ? `6px solid ${ink}` : `6px solid ${s.c}`, opacity: flat ? 1 : 0.18, transform: `rotate(${i * 23}deg)` }} />
      ))}

      <AbsoluteFill
        style={{
          padding: `${padTop}px ${padRight}px ${padBottom}px ${padLeft}px`,
          display: "flex",
          flexDirection: "column",
          gap: compact ? 22 : 30,
        }}
      >
        {layout === "split" ? (
          <div style={{ flex: 1, minHeight: 0, overflow: "hidden", display: "flex", flexDirection: "column", gap: compact ? 24 : 36 }}>
            <div style={{ flexShrink: 0, background: theme.accent, borderRadius: theme.radius + 12, padding: compact ? "32px 40px" : "48px 52px", display: "flex", flexDirection: "column", gap: compact ? 16 : 24, border: flat ? `6px solid ${ink}` : "none", boxShadow: flat ? `14px 14px 0 ${ink}` : "0 24px 60px rgba(0,0,0,.35)" }}>
              {kicker}{title}{sub}
            </div>
            <div style={{ flex: 1, minHeight: 0, overflow: "hidden", display: "flex", flexDirection: "column", justifyContent: "center" }}>{content}</div>
          </div>
        ) : layout === "card" ? (
          <div style={{ flex: 1, minHeight: 0, overflow: "hidden", display: "flex", flexDirection: "column", justifyContent: "center" }}>
            <div style={{ maxHeight: "100%", overflow: "hidden", background: flat ? "#fff" : "rgba(10,18,28,.72)", borderRadius: theme.radius + 18, padding: compact ? `36px ${cardPadX}px` : `54px ${cardPadX}px`, display: "flex", flexDirection: "column", gap: compact ? 22 : 30, border: flat ? `6px solid ${ink}` : `2px solid ${theme.accent}`, boxShadow: flat ? `16px 16px 0 ${ink}` : "0 30px 80px rgba(0,0,0,.45)" }}>
              {kicker}{title}{sub}{content}
            </div>
          </div>
        ) : (
          <div style={{ flex: 1, minHeight: 0, overflow: "hidden", display: "flex", flexDirection: "column", gap: compact ? 22 : 34, justifyContent: "space-between" }}>
            <div style={{ flexShrink: 0, display: "flex", flexDirection: "column", gap: compact ? 18 : 26, paddingTop: compact ? 4 : 16 }}>{kicker}{title}{sub}</div>
            <div style={{ flex: 1, minHeight: 0, overflow: "hidden", display: "flex", flexDirection: "column", justifyContent: "center" }}>{content}</div>
          </div>
        )}
        {footer}
      </AbsoluteFill>
    </AbsoluteFill>
  );
};
