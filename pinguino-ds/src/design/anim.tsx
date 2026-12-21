import React, { createContext, useContext } from "react";
import { interpolate, spring, useCurrentFrame, useVideoConfig } from "remotion";

export type MotionPreset = "snap" | "flow" | "build";

const MotionContext = createContext<MotionPreset>("flow");

export const MotionProvider: React.FC<{ motion?: string; children: React.ReactNode }> = ({ motion, children }) => {
  const preset: MotionPreset = motion === "snap" || motion === "build" || motion === "flow" ? motion : "flow";
  return <MotionContext.Provider value={preset}>{children}</MotionContext.Provider>;
};

export const useMotionPreset = (): MotionPreset => useContext(MotionContext);

export const useEnter = (delay = 0) => {
  const frame = useCurrentFrame();
  const { fps } = useVideoConfig();
  const preset = useMotionPreset();
  const config =
    preset === "snap"
      ? { damping: 18, stiffness: 240, mass: 0.7 }
      : preset === "build"
        ? { damping: 14, stiffness: 130, mass: 1.0 }
        : { damping: 24, stiffness: 120, mass: 0.9 };
  const p = spring({ frame: Math.max(0, frame - delay), fps, config });
  const offset = preset === "snap" ? 26 : preset === "build" ? 48 : 34;
  const scale = preset === "snap" ? 0.96 + 0.04 * p : 1;
  return {
    opacity: p,
    transform: `translateY(${(1 - p) * offset}px) scale(${scale})`,
  } as React.CSSProperties;
};

export const Enter: React.FC<{ delay?: number; style?: React.CSSProperties; children: React.ReactNode }> = ({ delay = 0, style, children }) => (
  <div style={{ ...useEnter(delay), ...style }}>{children}</div>
);

export const useTyped = (text: string | undefined, start = 0, cps = 30) => {
  const frame = useCurrentFrame();
  const { fps } = useVideoConfig();
  const n = Math.max(0, Math.floor(((frame - start) / fps) * cps));
  return (text ?? "").slice(0, n);
};

/** Fade de entrada/salida de cada escena */
export const SceneFrame: React.FC<{ children: React.ReactNode }> = ({ children }) => {
  const frame = useCurrentFrame();
  const { durationInFrames } = useVideoConfig();
  const opacity = interpolate(frame, [0, 8, durationInFrames - 8, durationInFrames], [0, 1, 1, 0], {
    extrapolateLeft: "clamp",
    extrapolateRight: "clamp",
  });
  return <div style={{ position: "absolute", inset: 0, opacity }}>{children}</div>;
};
