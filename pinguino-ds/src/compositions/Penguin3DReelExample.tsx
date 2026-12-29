import React from "react";
import { AbsoluteFill, Audio, Series, interpolate, spring, staticFile, useCurrentFrame, useVideoConfig } from "remotion";
import "../design/fonts";
import { THEMES } from "../design/themes";
import { brand, channel, fonts, SAFE } from "../design/tokens";
import { Enter, MotionProvider, useTyped } from "../design/anim";
import { Desktop, SceneStageProvider, WallpaperProvider } from "../components/Desktop";
import { Window } from "../components/Window";
import { Watermark } from "../components/Brand";
import { Penguin3D } from "../components/Penguin3D";

const theme = THEMES.neon;

type CaptionCue = {
  fromSec: number;
  toSec: number;
  text: string;
};

const CAPTIONS: CaptionCue[] = [
  { fromSec: 0.0, toSec: 1.4, text: "¡Hola dev!" },
  { fromSec: 1.4, toSec: 4.5, text: "Hoy estrenamos al Pingüino con Sombrero en 3D" },
  { fromSec: 4.5, toSec: 7.8, text: "y te enseño un truco de git que te ahorra horas." },
  { fromSec: 7.8, toSec: 11.6, text: "¿Rompiste producción y no sabes qué commit fue el culpable?" },
  { fromSec: 11.6, toSec: 14.6, text: "Deja de revisar el historial uno por uno." },
  { fromSec: 14.6, toSec: 18.2, text: "Usa git bisect: dale un commit bueno y uno malo..." },
  { fromSec: 18.2, toSec: 21.9, text: "y con búsqueda binaria halla al culpable en segundos." },
  { fromSec: 21.9, toSec: 24.9, text: "Fácil, rápido y hecho con código." },
  { fromSec: 24.9, toSec: 29.5, text: "Sígueme en @elpinguinoconsombrero para más tips." },
];

const SubtitleOverlay: React.FC = () => {
  const frame = useCurrentFrame();
  const { fps } = useVideoConfig();
  const sec = frame / fps;
  const active = CAPTIONS.find((c) => sec >= c.fromSec && sec < c.toSec);
  if (!active) return null;

  const localFrame = Math.max(0, (sec - active.fromSec) * fps);
  const pop = spring({ frame: localFrame, fps, config: { damping: 18, stiffness: 260 } });

  return (
    <div
      style={{
        position: "absolute",
        left: SAFE.side,
        right: SAFE.side,
        bottom: SAFE.bottom - 10,
        display: "flex",
        justifyContent: "center",
        pointerEvents: "none",
      }}
    >
      <div
        style={{
          background: "rgba(11, 19, 30, 0.88)",
          border: `2px solid rgba(34, 228, 255, 0.55)`,
          boxShadow: "0 12px 32px rgba(0,0,0,0.45)",
          borderRadius: 18,
          padding: "16px 26px",
          fontFamily: fonts.display,
          fontWeight: 800,
          fontSize: 32,
          lineHeight: 1.25,
          color: "#FFFFFF",
          textAlign: "center",
          transform: `translateY(${(1 - pop) * 14}px) scale(${0.96 + 0.04 * pop})`,
          opacity: pop,
        }}
      >
        {active.text}
      </div>
    </div>
  );
};

// ── Scene 1: Hook + 3D Penguin waving inside Neon Ring (0.0s - 7.8s) ──────────
const Intro3DScene: React.FC = () => {
  const frame = useCurrentFrame();
  const { fps } = useVideoConfig();
  const entry = spring({ frame, fps, config: { damping: 14, stiffness: 120 } });
  const floatY = Math.sin(frame / 14) * 10;

  return (
    <Desktop theme={theme} taskbar="pinguino-3d — estreno">
      <div
        style={{
          position: "absolute",
          top: SAFE.top,
          left: SAFE.side,
          right: SAFE.side,
          bottom: SAFE.bottom + 110,
          display: "flex",
          flexDirection: "column",
          alignItems: "center",
          justifyContent: "space-between",
        }}
      >
        <Enter style={{ alignSelf: "flex-start" }}>
          <div
            style={{
              background: brand.red,
              color: "#FFFFFF",
              fontFamily: fonts.display,
              fontWeight: 800,
              fontSize: 26,
              padding: "10px 24px",
              borderRadius: 999,
              letterSpacing: 1.2,
              boxShadow: "0 8px 24px rgba(227,38,43,0.45)",
            }}
          >
            ESTRENO 3D · TIP GIT
          </div>
        </Enter>

        <div
          style={{
            transform: `translateY(${floatY}px) scale(${0.86 + 0.14 * entry})`,
            opacity: entry,
            marginTop: -12,
            marginBottom: -12,
          }}
        >
          <Penguin3D
            width={680}
            height={680}
            animation="Wave"
            showRing
            showTablet
            yaw={-14}
            pitch={6}
            zoom={1.06}
          />
        </div>

        <Enter
          delay={6}
          style={{
            width: "100%",
            background: "rgba(14,22,33,0.84)",
            border: `2px solid ${brand.cyan}`,
            borderRadius: 24,
            padding: "28px 32px",
            textAlign: "center",
            boxShadow: "0 0 36px rgba(34,228,255,0.22)",
          }}
        >
          <div style={{ fontFamily: fonts.display, fontWeight: 800, fontSize: 54, lineHeight: 1.08, color: "#FFFFFF" }}>
            ¡El Pingüino ahora es 3D!
          </div>
          <div style={{ fontFamily: fonts.display, fontWeight: 500, fontSize: 30, color: "#BCE7FF", marginTop: 12 }}>
            Y trae un truco de <span style={{ color: brand.orange, fontWeight: 800 }}>git</span> que te ahorra horas
          </div>
        </Enter>
      </div>
    </Desktop>
  );
};

// ── Scene 2: Problem + 3D Penguin coding (Type) (7.8s - 14.6s) ────────────────
const ProblemScene: React.FC = () => {
  const frame = useCurrentFrame();
  const commits = [
    { hash: "a91c4e0", msg: "chore: update dependencies", bad: false },
    { hash: "7d30b12", msg: "feat: cache redis headers", bad: false },
    { hash: "8f3a1c2", msg: "fix: payment timeout retry", bad: true },
    { hash: "4c19f88", msg: "refactor: auth middleware", bad: false },
    { hash: "2b01a7d", msg: "feat: checkout webhook v2", bad: false },
  ];
  const scanIdx = Math.floor(frame / 18) % commits.length;

  return (
    <Desktop theme={theme} taskbar="terminal — git log">
      <div
        style={{
          position: "absolute",
          top: SAFE.top,
          left: SAFE.side,
          right: SAFE.side,
          bottom: SAFE.bottom + 110,
          display: "flex",
          flexDirection: "column",
          justifyContent: "space-between",
          gap: 20,
        }}
      >
        <Enter>
          <div style={{ display: "flex", alignItems: "center", gap: 14, marginBottom: 14 }}>
            <span
              style={{
                background: brand.red,
                color: "#FFFFFF",
                fontFamily: fonts.mono,
                fontWeight: 800,
                fontSize: 24,
                padding: "8px 18px",
                borderRadius: 10,
              }}
            >
              ALERTA PROD
            </span>
            <span style={{ fontFamily: fonts.mono, fontSize: 24, color: brand.cyan }}>128 commits atrás...</span>
          </div>
          <div style={{ fontFamily: fonts.display, fontWeight: 800, fontSize: 48, lineHeight: 1.12, color: "#FFFFFF" }}>
            ¿Qué commit rompió producción?
          </div>
        </Enter>

        <Enter delay={5}>
          <Window theme={theme} title="bash — git log --oneline">
            <div style={{ fontFamily: fonts.mono, fontSize: 25, lineHeight: 1.65 }}>
              <div style={{ color: brand.green, marginBottom: 8 }}>$ git log --oneline -n 5</div>
              {commits.map((c, idx) => {
                const active = idx === scanIdx;
                return (
                  <div
                    key={c.hash}
                    style={{
                      display: "flex",
                      gap: 14,
                      padding: "6px 12px",
                      borderRadius: 8,
                      background: active ? "rgba(227, 38, 43, 0.28)" : "transparent",
                      border: active ? `1px solid ${brand.red}` : "1px solid transparent",
                    }}
                  >
                    <span style={{ color: brand.orange, fontWeight: 700 }}>{c.hash}</span>
                    <span style={{ color: active ? "#FFFFFF" : "#C5D7EA" }}>{c.msg}</span>
                  </div>
                );
              })}
            </div>
          </Window>
        </Enter>

        <div style={{ display: "flex", alignItems: "center", justifyContent: "space-between", gap: 16 }}>
          <div
            style={{
              flex: 1,
              background: "rgba(14, 22, 33, 0.78)",
              borderLeft: `6px solid ${brand.red}`,
              borderRadius: 16,
              padding: "22px 24px",
              fontFamily: fonts.display,
              fontSize: 30,
              fontWeight: 700,
              color: "#E8F3FF",
              lineHeight: 1.3,
            }}
          >
            Revisar uno por uno toma <span style={{ color: brand.red }}>horas</span>.
          </div>
          <div style={{ flexShrink: 0, marginRight: -20, marginBottom: -18 }}>
            <Penguin3D
              width={430}
              height={430}
              animation="Type"
              showRing={false}
              showTablet
              yaw={22}
              pitch={8}
              zoom={1.08}
            />
          </div>
        </div>
      </div>
    </Desktop>
  );
};

// ── Scene 3: Solution — git bisect + 3D Penguin explaining (Talk) (14.6s - 21.9s) ─
const SolutionScene: React.FC = () => {
  const frame = useCurrentFrame();
  const cmd1 = useTyped("$ git bisect start", 4, 42);
  const cmd2 = useTyped("$ git bisect bad HEAD", 28, 42);
  const cmd3 = useTyped("$ git bisect good v1.4.0", 54, 42);
  const showSteps = frame >= 88;
  const showFound = frame >= 126;

  // Binary search narrowing bar: 128 -> 1 commit
  const progress = interpolate(frame, [70, 145], [0, 1], { extrapolateLeft: "clamp", extrapolateRight: "clamp" });
  const remaining = Math.max(1, Math.round(128 * Math.pow(1 - progress, 2.4)));

  return (
    <Desktop theme={theme} taskbar="terminal — git bisect">
      <div
        style={{
          position: "absolute",
          top: SAFE.top,
          left: SAFE.side,
          right: SAFE.side,
          bottom: SAFE.bottom + 110,
          display: "flex",
          flexDirection: "column",
          justifyContent: "space-between",
          gap: 18,
        }}
      >
        <Enter>
          <div style={{ fontFamily: fonts.mono, fontSize: 24, fontWeight: 700, color: brand.cyan, letterSpacing: 1.5 }}>
            BÚSQUEDA BINARIA EN GIT
          </div>
          <div style={{ fontFamily: fonts.display, fontWeight: 800, fontSize: 50, color: "#FFFFFF", lineHeight: 1.1, marginTop: 6 }}>
            Usa <span style={{ color: brand.cyan }}>git bisect</span>
          </div>
        </Enter>

        <Enter delay={4}>
          <Window theme={theme} title="bash — búsqueda binaria">
            <div style={{ fontFamily: fonts.mono, fontSize: 26, lineHeight: 1.65, minHeight: 295 }}>
              <div style={{ color: brand.green }}>{cmd1}</div>
              <div style={{ color: "#FF8B92" }}>{cmd2}</div>
              <div style={{ color: brand.cyan }}>{cmd3}</div>
              {showSteps && (
                <div style={{ color: brand.yellow, marginTop: 10 }}>
                  Bisecting: {remaining} commits restantes (O(log n))
                </div>
              )}
              {showFound && (
                <div
                  style={{
                    marginTop: 12,
                    padding: "10px 14px",
                    borderRadius: 10,
                    background: "rgba(124, 227, 139, 0.18)",
                    border: `1.5px solid ${brand.green}`,
                    color: brand.green,
                    fontWeight: 800,
                  }}
                >
                  ✓ CULPABLE: 8f3a1c2 fix: payment timeout
                </div>
              )}
            </div>
          </Window>
        </Enter>

        <div style={{ display: "flex", alignItems: "center", justifyContent: "space-between", gap: 14 }}>
          <div style={{ flexShrink: 0, marginLeft: -24, marginBottom: -18 }}>
            <Penguin3D
              width={440}
              height={440}
              animation="Talk"
              showRing={false}
              showTablet
              yaw={-18}
              pitch={7}
              zoom={1.08}
            />
          </div>
          <div
            style={{
              flex: 1,
              background: "rgba(14, 22, 33, 0.84)",
              border: `2px solid rgba(34,228,255,0.45)`,
              borderRadius: 18,
              padding: "20px 22px",
            }}
          >
            <div style={{ fontFamily: fonts.mono, fontSize: 22, color: brand.cyan, fontWeight: 700 }}>
              128 commits → 7 pasos
            </div>
            <div style={{ height: 14, background: "#1B2A3C", borderRadius: 99, overflow: "hidden", marginTop: 14 }}>
              <div
                style={{
                  width: `${Math.max(8, (1 - progress) * 100)}%`,
                  height: "100%",
                  background: showFound ? brand.green : `linear-gradient(90deg, ${brand.cyan}, ${brand.orange})`,
                  borderRadius: 99,
                }}
              />
            </div>
            <div style={{ fontFamily: fonts.display, fontSize: 25, fontWeight: 700, color: "#FFFFFF", marginTop: 14, lineHeight: 1.25 }}>
              Encuentra el bug exacto en <span style={{ color: brand.green }}>segundos</span>.
            </div>
          </div>
        </div>
      </div>
    </Desktop>
  );
};

// ── Scene 4: Outro — Celebrate + 360° Neon Ring CTA (21.9s - 29.7s) ───────────
const Outro3DScene: React.FC = () => {
  const frame = useCurrentFrame();
  const isTurnaround = frame >= 92;

  return (
    <Desktop theme={theme} taskbar={channel.name} icons={false}>
      <div
        style={{
          position: "absolute",
          top: SAFE.top,
          left: SAFE.side,
          right: SAFE.side,
          bottom: SAFE.bottom + 110,
          display: "flex",
          flexDirection: "column",
          alignItems: "center",
          justifyContent: "space-between",
        }}
      >
        <Enter>
          <div
            style={{
              background: brand.red,
              color: "#FFFFFF",
              fontFamily: fonts.display,
              fontWeight: 800,
              fontSize: 26,
              padding: "10px 26px",
              borderRadius: 999,
              letterSpacing: 1.5,
            }}
          >
            HECHO CON CÓDIGO · 3D
          </div>
        </Enter>

        <Penguin3D
          width={700}
          height={700}
          animation={isTurnaround ? "Turnaround" : "Celebrate"}
          timeOffset={isTurnaround ? -(92 / 30) : 0}
          showRing
          showTablet
          yaw={isTurnaround ? 0 : 8}
          pitch={6}
          zoom={1.06}
        />

        <Enter
          delay={10}
          style={{
            width: "100%",
            background: "rgba(14,22,33,0.88)",
            border: `2px solid ${brand.cyan}`,
            borderRadius: 24,
            padding: "28px 30px",
            textAlign: "center",
            boxShadow: "0 0 40px rgba(34,228,255,0.25)",
          }}
        >
          <div style={{ fontFamily: fonts.display, fontWeight: 800, fontSize: 44, color: "#FFFFFF", lineHeight: 1.15 }}>
            Guarda este tip y sígueme
          </div>
          <div style={{ fontFamily: fonts.mono, fontWeight: 700, fontSize: 34, color: brand.cyan, marginTop: 12 }}>
            {channel.handle}
          </div>
          <div style={{ fontFamily: fonts.display, fontWeight: 600, fontSize: 22, color: "#A9C4DC", marginTop: 8, letterSpacing: 2 }}>
            {channel.sub} · {channel.tagline}
          </div>
        </Enter>
      </div>
    </Desktop>
  );
};

export const PENGUIN_3D_REEL_FRAMES = 890; // ~29.7s @ 30fps matching audio duration (28.94s)

export const Penguin3DReelExample: React.FC = () => {
  return (
    <MotionProvider motion="flow">
      <WallpaperProvider seed="ejemplo-pinguino-3d-2026" clock="13:10" pattern="orbit" forceGnomeDesktop>
        <AbsoluteFill style={{ background: theme.bg }}>
          <Series>
            <Series.Sequence durationInFrames={234}>
              <SceneStageProvider sceneIndex={0} totalScenes={4} activeApp="terminal">
                <Intro3DScene />
              </SceneStageProvider>
            </Series.Sequence>
            <Series.Sequence durationInFrames={204}>
              <SceneStageProvider sceneIndex={1} totalScenes={4} activeApp="code">
                <ProblemScene />
              </SceneStageProvider>
            </Series.Sequence>
            <Series.Sequence durationInFrames={219}>
              <SceneStageProvider sceneIndex={2} totalScenes={4} activeApp="terminal">
                <SolutionScene />
              </SceneStageProvider>
            </Series.Sequence>
            <Series.Sequence durationInFrames={233}>
              <SceneStageProvider sceneIndex={3} totalScenes={4} activeApp="terminal">
                <Outro3DScene />
              </SceneStageProvider>
            </Series.Sequence>
          </Series>

          <SubtitleOverlay />
          <Watermark />
          <Audio src={staticFile("audio/ejemplo-pinguino-3d.mp3")} volume={1} />
        </AbsoluteFill>
      </WallpaperProvider>
    </MotionProvider>
  );
};
