import React from "react";
import { spring, useCurrentFrame, useVideoConfig } from "remotion";
import { Theme } from "../design/themes";
import { brand, fonts } from "../design/tokens";
import { Desktop } from "../components/Desktop";
import { Window } from "../components/Window";
import { TerminalVisualDiagram } from "../components/VisualIllustration";
import { Enter } from "../design/anim";
import { Heading, Safe } from "./shared";

export type TerminalData = { kicker?: string; title?: string; lines: { cmd: string; out?: string[] }[] };

const toolBadge = (cmd: string): string => {
  const first = cmd.trim().split(/\s+/)[0]?.toUpperCase() ?? "SH";
  return first.length > 8 ? first.slice(0, 8) : first;
};

const isDangerOutput = (out: string): boolean =>
  /\[fuga\]|fuga|error|fail|502|500|401|crash|timeout|❌/i.test(out);

const isOkOutput = (out: string): boolean =>
  /200|✓|ok\b|ready|hit|healthy|seguro|403|404|✅/i.test(out);

export const TerminalScene: React.FC<{ theme: Theme; layout: string; data: TerminalData }> = ({ theme, data }) => {
  const frame = useCurrentFrame();
  const { fps, durationInFrames } = useVideoConfig();
  const safeLines = (data.lines ?? []).filter((l) => typeof l?.cmd === "string" && l.cmd.trim() !== "");
  const slot = Math.max(24, Math.floor((durationInFrames * 0.72) / Math.max(1, safeLines.length)));

  const rows = safeLines.map((l, idx) => {
    const start = 8 + idx * slot;
    const typeBudgetFrames = Math.max(10, Math.floor(slot * 0.45));
    const rowCps = Math.max(36, Math.ceil(l.cmd.length / (typeBudgetFrames / fps)));
    const typeFrames = Math.ceil((l.cmd.length / rowCps) * fps);
    return { ...l, start, rowCps, outStart: start + Math.min(typeFrames + 4, typeBudgetFrames + 4) };
  });

  let activeIdx = 0;
  let activeHasOutput = false;
  rows.forEach((r, idx) => {
    if (frame >= r.start) {
      activeIdx = idx;
      activeHasOutput = frame >= r.outStart;
    }
  });

  const compact = rows.length >= 3;

  const term = (
    <Window theme={theme} title="Terminal — root@desktop: ~" pad={24} style={{ flex: 1 }}>
      {/* Ilustración animada integrada dentro de la terminal */}
      <TerminalVisualDiagram
        theme={theme}
        title={data.title}
        lines={safeLines}
        activeIdx={activeIdx}
        activeHasOutput={activeHasOutput}
      />

      {/* Tarjetas de comandos y salidas con badges visuales */}
      <div style={{ display: "flex", flexDirection: "column", gap: compact ? 12 : 16 }}>
        {rows.map((r, i) => {
          if (frame < r.start) return null;
          const appear = spring({ frame: Math.max(0, frame - r.start), fps, config: { damping: 16, stiffness: 200 } });
          const n = Math.floor(((frame - r.start) / fps) * r.rowCps);
          const typed = r.cmd.slice(0, n);
          const typing = n < r.cmd.length;
          const isCurrent = i === activeIdx;

          return (
            <div
              key={i}
              style={{
                background: isCurrent ? "rgba(30, 41, 59, 0.78)" : "rgba(15, 23, 42, 0.55)",
                border: `2px solid ${isCurrent ? `${theme.accent}99` : "rgba(255,255,255,0.12)"}`,
                borderRadius: 14,
                padding: compact ? "12px 16px" : "14px 18px",
                opacity: appear,
                transform: `translateY(${(1 - appear) * 18}px)`,
              }}
            >
              {/* Línea de comando con pill de herramienta */}
              <div style={{ display: "flex", alignItems: "flex-start", gap: 12 }}>
                <span
                  style={{
                    flexShrink: 0,
                    padding: "3px 10px",
                    borderRadius: 6,
                    background: `${theme.accent}28`,
                    border: `1.5px solid ${theme.accent}`,
                    color: theme.accent,
                    fontFamily: fonts.mono,
                    fontWeight: 800,
                    fontSize: 20,
                    marginTop: 4,
                  }}
                >
                  {toolBadge(r.cmd)}
                </span>
                <div
                  style={{
                    fontFamily: fonts.mono,
                    fontSize: compact ? 24 : 26,
                    lineHeight: 1.38,
                    color: "#F1F5F9",
                    whiteSpace: "pre-wrap",
                    overflowWrap: "anywhere",
                    wordBreak: "break-word",
                    flex: 1,
                  }}
                >
                  <span>{typed}</span>
                  {typing && Math.floor(frame / 12) % 2 === 0 && <span style={{ background: theme.accent2 }}>&nbsp;</span>}
                </div>
              </div>

              {/* Salidas convertidas en tarjetas visuales de estado */}
              {r.out?.map((o, j) => {
                if (frame < r.outStart + j * 6) return null;
                const danger = isDangerOutput(o);
                const ok = !danger && isOkOutput(o);
                const outPop = spring({ frame: Math.max(0, frame - (r.outStart + j * 6)), fps, config: { damping: 14, stiffness: 220 } });
                const accentCol = danger ? brand.red : ok ? brand.green : theme.accent2;
                return (
                  <div
                    key={j}
                    style={{
                      marginTop: 10,
                      padding: "10px 14px",
                      borderRadius: 10,
                      background: danger ? "rgba(227, 38, 43, 0.22)" : ok ? "rgba(74, 222, 128, 0.14)" : "rgba(34, 228, 255, 0.10)",
                      borderLeft: `5px solid ${accentCol}`,
                      display: "flex",
                      alignItems: "flex-start",
                      gap: 10,
                      fontFamily: fonts.mono,
                      fontSize: compact ? 22 : 24,
                      lineHeight: 1.35,
                      color: danger ? "#FECACA" : ok ? "#DCFCE7" : theme.codeText,
                      fontWeight: danger ? 700 : 500,
                      whiteSpace: "pre-wrap",
                      overflowWrap: "anywhere",
                      wordBreak: "break-word",
                      opacity: outPop,
                      transform: `translateX(${(1 - outPop) * 16}px)`,
                    }}
                  >
                    <span style={{ flexShrink: 0 }}>{danger ? "🚨" : ok ? "✅" : "▸"}</span>
                    <span>{o}</span>
                  </div>
                );
              })}
            </div>
          );
        })}
      </div>
    </Window>
  );

  return (
    <Desktop theme={theme} taskbar="Terminal: root@desktop">
      <Safe justify="flex-start" gap={26}>
        {data.title && <Heading theme={theme} kicker={data.kicker} title={data.title} size={56} />}
        <Enter delay={6} style={{ flex: 1, display: "flex", flexDirection: "column" }}>{term}</Enter>
      </Safe>
    </Desktop>
  );
};
