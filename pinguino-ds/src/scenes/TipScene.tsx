import React from "react";
import { Theme } from "../design/themes";
import { brand, fonts } from "../design/tokens";
import { Desktop } from "../components/Desktop";
import { Window } from "../components/Window";
import { CodeBlock } from "../components/CodeBlock";
import { TipVisualBanner } from "../components/VisualIllustration";
import { Enter } from "../design/anim";
import { Heading, Safe } from "./shared";

export type TipData = { kicker?: string; title: string; code: string; filename?: string; caption?: string };

export const TipScene: React.FC<{ theme: Theme; layout: string; data: TipData }> = ({ theme, layout, data }) => {
  const file = data.filename ?? "ejemplo.php";
  const codeWindow = (
    <Window theme={theme} title={file} pad={28} style={{ flex: 1 }}>
      <CodeBlock code={data.code} theme={theme} width={860} />
    </Window>
  );

  const caption = data.caption && (
    <Enter
      delay={30}
      style={{
        background: "rgba(10, 18, 28, 0.82)",
        borderLeft: `6px solid ${theme.accent}`,
        borderRadius: 14,
        padding: "16px 22px",
        fontFamily: fonts.display,
        fontSize: 30,
        fontWeight: 600,
        color: "#F1F5F9",
        lineHeight: 1.3,
      }}
    >
      {data.caption}
    </Enter>
  );

  return (
    <Desktop theme={theme} taskbar={file}>
      {layout === "split" ? (
        <Safe justify="flex-start" gap={24}>
          <Enter style={{ background: theme.accent, color: theme.onAccent, borderRadius: theme.radius + 8, padding: "28px 34px", border: theme.chrome === "flat" ? `6px solid ${brand.ink}` : "none", boxShadow: theme.chrome === "flat" ? `12px 12px 0 ${brand.ink}` : "0 20px 50px rgba(0,0,0,.35)" }}>
            {data.kicker && <div style={{ fontFamily: fonts.display, fontSize: 26, fontWeight: 800, opacity: 0.85, marginBottom: 8 }}>{data.kicker}</div>}
            <div style={{ fontFamily: fonts.display, fontSize: 52, fontWeight: 800, lineHeight: 1.08 }}>{data.title}</div>
          </Enter>
          <TipVisualBanner theme={theme} code={data.code} title={data.title} />
          <Enter delay={10} style={{ flex: 1, display: "flex", flexDirection: "column" }}>{codeWindow}</Enter>
          {caption}
        </Safe>
      ) : (
        <Safe justify="flex-start" gap={24}>
          <Heading theme={theme} kicker={data.kicker} title={data.title} size={56} />
          <TipVisualBanner theme={theme} code={data.code} title={data.title} />
          <Enter delay={8} style={{ flex: 1, display: "flex", flexDirection: "column" }}>{codeWindow}</Enter>
          {caption}
        </Safe>
      )}
    </Desktop>
  );
};
