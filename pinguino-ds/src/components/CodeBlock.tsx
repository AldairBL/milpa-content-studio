import React from "react";
import { useCurrentFrame, useVideoConfig } from "remotion";
import { Theme } from "../design/themes";
import { fonts } from "../design/tokens";
import { useTyped } from "../design/anim";

const RE =
  /(\/\/.*|#.*|--.*)|("[^"]*"?|'[^']*'?|`[^`]*`?)|(\b\d+(?:\.\d+)?\b)|\b(const|let|var|function|return|if|else|foreach|for|while|class|new|use|namespace|public|private|protected|static|fn|def|import|from|export|default|async|await|echo|sudo|git|docker|npm|dnf|apt|cd|ls|cat|true|false|null|extends|implements|match|as|type|interface)\b|([A-Za-z_]\w*)(?=\()|(\$\w+)/g;

const highlight = (line: string, t: Theme) => {
  const out: React.ReactNode[] = [];
  let last = 0;
  let m: RegExpExecArray | null;
  const re = new RegExp(RE.source, "g");
  while ((m = re.exec(line))) {
    if (m[0].length === 0) break;
    if (m.index > last) out.push(line.slice(last, m.index));
    const c = m[1] ? t.syntax.comment : m[2] ? t.syntax.string : m[3] ? t.syntax.num : m[4] ? t.syntax.keyword : m[5] ? t.syntax.fn : t.syntax.variable;
    out.push(<span key={m.index} style={{ color: c }}>{m[0]}</span>);
    last = m.index + m[0].length;
  }
  if (last < line.length) out.push(line.slice(last));
  return out;
};

export const autoFontSize = (code: string, width = 900, max = 44, min = 26) => {
  const longest = Math.max(...code.split("\n").map((l) => l.length), 1);
  return Math.max(min, Math.min(max, Math.floor(width / (0.6 * longest))));
};

type Props = { code: string; theme: Theme; fontSize?: number; start?: number; cps?: number; instant?: boolean; width?: number };

export const CodeBlock: React.FC<Props> = ({ code, theme, fontSize, start = 10, cps = 38, instant, width }) => {
  const frame = useCurrentFrame();
  const { fps, durationInFrames } = useVideoConfig();
  const safeCode = code ?? "";
  const availableSec = Math.max(0.45, (durationInFrames * 0.65 - start) / fps);
  const effectiveCps = Math.max(cps, Math.ceil(safeCode.length / availableSec));
  const typed = useTyped(safeCode, start, effectiveCps);
  const shown = instant ? safeCode : typed;
  const fs = fontSize ?? autoFontSize(safeCode, width);
  const cursorOn = !instant && Math.floor(frame / 15) % 2 === 0;
  return (
    <div style={{ fontFamily: fonts.mono, fontSize: fs, lineHeight: 1.5, color: theme.codeText, width: "100%", overflowWrap: "anywhere", wordBreak: "break-word" }}>
      {shown.split("\n").map((l, i, arr) => (
        <div key={i} style={{ whiteSpace: "pre-wrap", overflowWrap: "anywhere", wordBreak: "break-word", minHeight: fs * 1.5 }}>
          {highlight(l, theme)}
          {i === arr.length - 1 && cursorOn && <span style={{ background: theme.accent2, color: "transparent" }}>▌</span>}
        </div>
      ))}
    </div>
  );
};
