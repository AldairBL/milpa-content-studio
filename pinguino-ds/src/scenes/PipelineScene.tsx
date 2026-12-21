import React from "react";
import { useCurrentFrame, useVideoConfig } from "remotion";
import { Theme } from "../design/themes";
import { brand, fonts } from "../design/tokens";
import { Desktop } from "../components/Desktop";
import { Window } from "../components/Window";
import { Enter } from "../design/anim";
import { Heading, Safe } from "./shared";

export type PipelineStep = {
  label: string;
  detail?: string;
  status?: "done" | "active" | "next";
};

export type PipelineData = {
  kicker?: string;
  title: string;
  steps: PipelineStep[];
  caption?: string;
};

export const PipelineScene: React.FC<{ theme: Theme; layout: string; data: PipelineData }> = ({ theme, layout, data }) => {
  const frame = useCurrentFrame();
  const { durationInFrames } = useVideoConfig();
  const flat = theme.chrome === "flat";
  const steps = data.steps ?? [];
  const stepFrames = Math.max(18, Math.floor((durationInFrames * 0.68) / Math.max(1, steps.length)));
  const activeIdx = Math.min(Math.max(0, steps.length - 1), Math.floor(frame / stepFrames));

  const nodes = (
    <div style={{ display: "flex", flexDirection: "column", gap: 14, flex: 1, justifyContent: "center" }}>
      {steps.map((step, i) => {
        const isActive = i === activeIdx || (step.status === "active" && frame < stepFrames);
        const isDone = i < activeIdx || step.status === "done";
        const badgeBg = isActive ? theme.accent : isDone ? theme.accent2 : flat ? "#EFE7D6" : "rgba(255,255,255,.10)";
        const badgeFg = isActive ? theme.onAccent : isDone ? brand.ink : theme.text;

        return (
          <Enter key={i} delay={i * stepFrames} style={{ display: "flex", flexDirection: "column", alignItems: "stretch" }}>
            <div
              style={{
                display: "flex",
                alignItems: "center",
                gap: 22,
                padding: "20px 26px",
                borderRadius: theme.radius,
                background: flat ? "#fff" : isActive ? "rgba(34,228,255,.12)" : "rgba(0,0,0,.32)",
                border: flat ? `4px solid ${brand.ink}` : `2px solid ${isActive ? theme.accent : "rgba(255,255,255,.14)"}`,
                boxShadow: flat ? `8px 8px 0 ${brand.ink}` : isActive ? `0 0 28px rgba(34,228,255,.22)` : "none",
              }}
            >
              <div
                style={{
                  minWidth: 58,
                  height: 58,
                  borderRadius: flat ? 14 : "50%",
                  background: badgeBg,
                  color: badgeFg,
                  display: "flex",
                  alignItems: "center",
                  justifyContent: "center",
                  fontFamily: fonts.mono,
                  fontWeight: 800,
                  fontSize: 28,
                  border: flat ? `3px solid ${brand.ink}` : "none",
                }}
              >
                {isDone ? "✓" : i + 1}
              </div>
              <div style={{ flex: 1 }}>
                <div style={{ fontFamily: fonts.display, fontWeight: 800, fontSize: 36, color: theme.text, lineHeight: 1.15 }}>
                  {step.label}
                </div>
                {step.detail && (
                  <div style={{ fontFamily: fonts.mono, fontSize: 26, color: theme.muted, marginTop: 6 }}>
                    {step.detail}
                  </div>
                )}
              </div>
            </div>
            {i < steps.length - 1 && (
              <div style={{ display: "flex", justifyContent: "center", padding: "4px 0" }}>
                <div style={{ fontFamily: fonts.mono, fontSize: 30, fontWeight: 800, color: theme.accent, lineHeight: 1 }}>↓</div>
              </div>
            )}
          </Enter>
        );
      })}
    </div>
  );

  return (
    <Desktop theme={theme} taskbar="Roadmap · Pipeline">
      <Safe justify="flex-start" gap={38}>
        <Heading theme={theme} kicker={data.kicker ?? "Roadmap"} title={data.title} size={68} />
        {layout === "cards" ? (
          nodes
        ) : (
          <Enter delay={4} style={{ flex: 1, display: "flex", flexDirection: "column" }}>
            <Window theme={theme} title="roadmap — pipeline" style={{ flex: 1 }}>
              {nodes}
            </Window>
          </Enter>
        )}
        {data.caption && (
          <Enter delay={36} style={{ fontFamily: fonts.display, fontSize: 34, fontWeight: 500, color: theme.muted, lineHeight: 1.3 }}>
            {data.caption}
          </Enter>
        )}
      </Safe>
    </Desktop>
  );
};
