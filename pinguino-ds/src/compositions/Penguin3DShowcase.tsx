import React from "react";
import { AbsoluteFill, useCurrentFrame } from "remotion";
import "../design/fonts";
import { brand, channel, fonts } from "../design/tokens";
import { Penguin3D, PenguinAnimationName } from "../components/Penguin3D";

const PANEL_STYLE: React.CSSProperties = {
  background: "radial-gradient(circle at 50% 45%, #2C4159 0%, #17222F 75%)",
  borderRadius: 24,
  border: `2px solid rgba(34,228,255,0.35)`,
  display: "flex",
  flexDirection: "column",
  alignItems: "center",
  justifyContent: "space-between",
  padding: "18px 16px 14px",
  overflow: "hidden",
  position: "relative",
};

const LABEL_STYLE: React.CSSProperties = {
  fontFamily: fonts.mono,
  fontSize: 18,
  fontWeight: 700,
  color: brand.cyan,
  letterSpacing: 1.2,
  textTransform: "uppercase",
};

/**
 * 4-angle studio turnaround sheet for visual inspection and brand documentation.
 */
export const Penguin3DTurnaround: React.FC = () => {
  return (
    <AbsoluteFill
      style={{
        background: `linear-gradient(145deg, ${brand.navyDeep} 0%, ${brand.navy} 60%, #152130 100%)`,
        padding: 36,
        display: "flex",
        flexDirection: "column",
        gap: 24,
      }}
    >
      <div style={{ display: "flex", justifyContent: "space-between", alignItems: "center" }}>
        <div>
          <div style={{ fontFamily: fonts.display, fontWeight: 800, fontSize: 34, color: "#FFFFFF", letterSpacing: 0.5 }}>
            {channel.name.toUpperCase()} · MODELO 3D
          </div>
          <div style={{ fontFamily: fonts.mono, fontSize: 18, color: "#A9C4DC", marginTop: 4 }}>
            pinguino-con-sombrero.glb · glTF 2.0 · 6 animaciones embebidas
          </div>
        </div>
        <div
          style={{
            background: brand.red,
            color: "#FFFFFF",
            fontFamily: fonts.display,
            fontWeight: 800,
            fontSize: 20,
            padding: "8px 20px",
            borderRadius: 999,
          }}
        >
          TURNAROUND 360°
        </div>
      </div>

      <div style={{ display: "grid", gridTemplateColumns: "1fr 1fr 1fr 1fr", gap: 20, flex: 1 }}>
        <div style={PANEL_STYLE}>
          <Penguin3D width={350} height={620} animation="Idle" showRing showTablet yaw={0} pitch={4} zoom={1.06} />
          <div style={LABEL_STYLE}>Frente + Anillo</div>
        </div>
        <div style={PANEL_STYLE}>
          <Penguin3D width={350} height={620} animation="Wave" timeOffset={1.1} showRing={false} showTablet yaw={-28} pitch={8} zoom={1.02} />
          <div style={LABEL_STYLE}>3/4 · Wave</div>
        </div>
        <div style={PANEL_STYLE}>
          <Penguin3D width={350} height={620} animation="Type" timeOffset={0.6} showRing={false} showTablet yaw={78} pitch={5} zoom={1.0} />
          <div style={LABEL_STYLE}>Perfil · Type</div>
        </div>
        <div style={PANEL_STYLE}>
          <Penguin3D width={350} height={620} animation="Idle" showRing={false} showTablet yaw={180} pitch={6} zoom={1.0} />
          <div style={LABEL_STYLE}>Espalda</div>
        </div>
      </div>
    </AbsoluteFill>
  );
};

interface StageClip {
  label: string;
  animation: PenguinAnimationName;
  showRing: boolean;
  yaw: number;
  startFrame: number;
  endFrame: number;
}

const SHOWCASE_STAGES: StageClip[] = [
  { label: "IDLE · ANILLO NEÓN", animation: "Idle", showRing: true, yaw: 0, startFrame: 0, endFrame: 60 },
  { label: "WAVE · SALUDO", animation: "Wave", showRing: false, yaw: -20, startFrame: 60, endFrame: 120 },
  { label: "TYPE · CODEANDO", animation: "Type", showRing: false, yaw: 20, startFrame: 120, endFrame: 180 },
  { label: "TALK · EXPLICANDO", animation: "Talk", showRing: false, yaw: -12, startFrame: 180, endFrame: 240 },
  { label: "CELEBRATE · LOGRO", animation: "Celebrate", showRing: false, yaw: 8, startFrame: 240, endFrame: 300 },
  { label: "TURNAROUND · 360°", animation: "Turnaround", showRing: true, yaw: 0, startFrame: 300, endFrame: 420 },
];

/**
 * Animated 1:1 showcase loop demonstrating all embedded animations of the 3D Penguin.
 */
export const Penguin3DShowcase: React.FC = () => {
  const frame = useCurrentFrame();
  const stage =
    SHOWCASE_STAGES.find((s) => frame >= s.startFrame && frame < s.endFrame) ??
    SHOWCASE_STAGES[SHOWCASE_STAGES.length - 1];
  const localTimeOffset = -(stage.startFrame / 30);

  return (
    <AbsoluteFill
      style={{
        background: `radial-gradient(circle at 50% 44%, #2B4058 0%, ${brand.navy} 45%, ${brand.navyDeep} 100%)`,
        display: "flex",
        flexDirection: "column",
        alignItems: "center",
        justifyContent: "space-between",
        padding: "56px 48px",
      }}
    >
      <div style={{ textAlign: "center" }}>
        <div
          style={{
            display: "inline-block",
            background: brand.red,
            color: "#FFFFFF",
            fontFamily: fonts.display,
            fontWeight: 800,
            fontSize: 22,
            padding: "8px 22px",
            borderRadius: 999,
            letterSpacing: 1.5,
            marginBottom: 14,
          }}
        >
          {stage.label}
        </div>
        <div style={{ fontFamily: fonts.display, fontWeight: 800, fontSize: 44, color: "#FFFFFF", letterSpacing: 1 }}>
          {channel.name.toUpperCase()}
        </div>
      </div>

      <div style={{ display: "flex", alignItems: "center", justifyContent: "center", flex: 1 }}>
        <Penguin3D
          width={860}
          height={760}
          animation={stage.animation}
          timeOffset={localTimeOffset}
          showRing={stage.showRing}
          showTablet
          yaw={stage.yaw}
          pitch={6}
          zoom={1.08}
        />
      </div>

      <div style={{ textAlign: "center" }}>
        <div style={{ fontFamily: fonts.display, fontWeight: 800, fontSize: 30, color: "#FFFFFF", letterSpacing: 3 }}>
          {channel.sub}
        </div>
        <div style={{ fontFamily: fonts.mono, fontSize: 20, color: brand.cyan, marginTop: 6, letterSpacing: 2 }}>
          {channel.tagline} · {channel.handle}
        </div>
      </div>
    </AbsoluteFill>
  );
};
