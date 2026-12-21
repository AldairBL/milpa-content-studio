import React from "react";
import { interpolate, spring, useCurrentFrame, useVideoConfig } from "remotion";
import { Theme } from "../design/themes";
import { brand, fonts } from "../design/tokens";

export type TerminalLineInput = { cmd: string; out?: string[] };

const extractPath = (text: string): string | null => {
  const m = text.match(/https?:\/\/[^/\s]+(\/[^\s"']+)/i) ?? text.match(/(\/[a-z0-9_/-]{3,})/i);
  if (!m) return null;
  const p = m[1];
  return p.length > 22 ? p.slice(0, 21) + "…" : p;
};

const isDangerText = (text: string): boolean =>
  /\[fuga\]|fuga|idor|vulnerable|502|500|401|error|fail|crash|leak|timeout|❌/i.test(text);

const isSuccessText = (text: string): boolean =>
  /seguro|protegido|403|404|✓|ok\b|ready|hit|200|healthy|zero.?downtime|✅/i.test(text);

const detectDomain = (corpus: string): "api" | "devops" | "generic" => {
  if (/curl|http|api|tenant|token|idor|auth|invoice|endpoint|request|payment|webhook|403|200|502/i.test(corpus)) {
    return "api";
  }
  if (/docker|kubectl|k8s|pod|deploy|container|build|image|sigterm|nginx|redis|cluster|helm/i.test(corpus)) {
    return "devops";
  }
  return "generic";
};

const NodeIcon: React.FC<{ kind: "user" | "api" | "db" | "box" | "rocket" | "shield" | "alert"; color: string }> = ({ kind, color }) => {
  if (kind === "user") {
    return (
      <svg width="42" height="42" viewBox="0 0 24 24" fill="none" stroke={color} strokeWidth="2.2" strokeLinecap="round" strokeLinejoin="round">
        <circle cx="12" cy="8" r="4" />
        <path d="M4 20c0-4 3.6-7 8-7s8 3 8 7" />
      </svg>
    );
  }
  if (kind === "api") {
    return (
      <svg width="42" height="42" viewBox="0 0 24 24" fill="none" stroke={color} strokeWidth="2.2" strokeLinecap="round" strokeLinejoin="round">
        <rect x="3" y="4" width="18" height="6" rx="2" />
        <rect x="3" y="14" width="18" height="6" rx="2" />
        <circle cx="7" cy="7" r="1" fill={color} />
        <circle cx="7" cy="17" r="1" fill={color} />
      </svg>
    );
  }
  if (kind === "db") {
    return (
      <svg width="42" height="42" viewBox="0 0 24 24" fill="none" stroke={color} strokeWidth="2.2" strokeLinecap="round" strokeLinejoin="round">
        <ellipse cx="12" cy="5" rx="8" ry="3" />
        <path d="M4 5v14c0 1.7 3.6 3 8 3s8-1.3 8-3V5" />
        <path d="M4 12c0 1.7 3.6 3 8 3s8-1.3 8-3" />
      </svg>
    );
  }
  if (kind === "box") {
    return (
      <svg width="42" height="42" viewBox="0 0 24 24" fill="none" stroke={color} strokeWidth="2.2" strokeLinecap="round" strokeLinejoin="round">
        <path d="M12 2l9 5v10l-9 5-9-5V7l9-5z" />
        <path d="M12 22V12" />
        <path d="M21 7l-9 5-9-5" />
      </svg>
    );
  }
  if (kind === "rocket") {
    return (
      <svg width="42" height="42" viewBox="0 0 24 24" fill="none" stroke={color} strokeWidth="2.2" strokeLinecap="round" strokeLinejoin="round">
        <path d="M4.5 16.5c-1.5 1.26-2 5-2 5s3.74-.5 5-2c.71-.84.7-2.13-.09-2.91a2.18 2.18 0 0 0-2.91-.09z" />
        <path d="M12 15l-3-3a22 22 0 0 1 2-3.95A12.88 12.88 0 0 1 22 2c0 2.72-.78 7.5-6 11a22.35 22.35 0 0 1-4 2z" />
      </svg>
    );
  }
  if (kind === "alert") {
    return (
      <svg width="42" height="42" viewBox="0 0 24 24" fill="none" stroke={color} strokeWidth="2.3" strokeLinecap="round" strokeLinejoin="round">
        <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z" />
        <line x1="12" y1="9" x2="12" y2="13" />
        <line x1="12" y1="17" x2="12.01" y2="17" />
      </svg>
    );
  }
  return (
    <svg width="42" height="42" viewBox="0 0 24 24" fill="none" stroke={color} strokeWidth="2.3" strokeLinecap="round" strokeLinejoin="round">
      <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z" />
      <path d="M9 12l2 2 4-4" />
    </svg>
  );
};

/**
 * Ilustración SVG procedural animada incrustada dentro de la ventana de terminal.
 * Reacciona al comando activo: muestra el viaje del paquete entre nodos y cambia
 * de color (verde/acento -> rojo pulsante) al detectar fugas o errores.
 */
export const TerminalVisualDiagram: React.FC<{
  theme: Theme;
  title?: string;
  lines: TerminalLineInput[];
  activeIdx: number;
  activeHasOutput: boolean;
}> = ({ theme, title, lines, activeIdx, activeHasOutput }) => {
  const frame = useCurrentFrame();
  const { fps } = useVideoConfig();

  const currentLine = lines[Math.min(Math.max(0, activeIdx), Math.max(0, lines.length - 1))];
  const allText = `${title ?? ""} ${lines.map((l) => `${l.cmd} ${(l.out ?? []).join(" ")}`).join(" ")}`;
  const activeText = currentLine ? `${currentLine.cmd} ${(currentLine.out ?? []).join(" ")}` : allText;
  const domain = detectDomain(allText);
  const danger = activeHasOutput && isDangerText(activeText);
  const ok = activeHasOutput && !danger && isSuccessText(activeText);

  const packetColor = danger ? brand.red : ok ? brand.green : theme.accent;
  const pulse = danger ? 0.85 + 0.15 * Math.sin((frame / fps) * Math.PI * 6) : 1;
  const travel = ((frame * 2.2) % 100) / 100;
  const seg1X = interpolate(travel, [0, 0.5], [176, 354], { extrapolateLeft: "clamp", extrapolateRight: "clamp" });
  const seg2X = interpolate(travel, [0.5, 1], [506, 684], { extrapolateLeft: "clamp", extrapolateRight: "clamp" });

  const endpointPath = extractPath(currentLine?.cmd ?? allText);

  const nodes =
    domain === "api"
      ? [
          { icon: "user" as const, label: "Cliente", sub: /org_a|token/i.test(activeText) ? "Token Org A" : "Sesión", color: theme.accent2 },
          { icon: "api" as const, label: "API", sub: endpointPath ?? "Endpoint", color: theme.accent },
          {
            icon: danger ? ("alert" as const) : ("db" as const),
            label: danger ? "FUGA DATOS" : "Base Datos",
            sub: danger ? "Org B expuesta" : /org_a/i.test(activeText) ? "Org A · OK" : "Registro",
            color: danger ? brand.red : ok ? brand.green : theme.accent2,
          },
        ]
      : domain === "devops"
        ? [
            { icon: "box" as const, label: "Código", sub: "Build", color: theme.accent2 },
            { icon: "api" as const, label: "Contenedor", sub: "Runtime", color: theme.accent },
            {
              icon: danger ? ("alert" as const) : ("rocket" as const),
              label: danger ? "Alerta" : "Producción",
              sub: danger ? "Error" : "Saludable",
              color: danger ? brand.red : brand.green,
            },
          ]
        : [
            { icon: "user" as const, label: "Input", sub: "Comando", color: theme.accent2 },
            { icon: "api" as const, label: "Motor", sub: "Proceso", color: theme.accent },
            {
              icon: danger ? ("alert" as const) : ("shield" as const),
              label: danger ? "Alerta" : "Salida",
              sub: danger ? "Revisar" : "Listo",
              color: danger ? brand.red : brand.green,
            },
          ];

  const badgePop = spring({ frame: Math.max(0, frame - 6), fps, config: { damping: 14, stiffness: 200 } });

  return (
    <div
      style={{
        background: "linear-gradient(135deg, rgba(16, 26, 40, 0.96) 0%, rgba(9, 15, 24, 0.98) 100%)",
        border: `2px solid ${danger ? brand.red : `${theme.accent}66`}`,
        borderRadius: 16,
        padding: "18px 20px",
        marginBottom: 20,
        boxShadow: danger ? `0 0 28px ${brand.red}44` : `0 10px 28px rgba(0,0,0,.35)`,
        transform: `scale(${0.97 + 0.03 * badgePop})`,
      }}
    >
      {/* Cabecera de estado visual vivo */}
      <div style={{ display: "flex", alignItems: "center", justifyContent: "space-between", marginBottom: 12 }}>
        <div style={{ display: "flex", alignItems: "center", gap: 10, fontFamily: fonts.mono, fontSize: 22, color: "#94A3B8", fontWeight: 700 }}>
          <span style={{ width: 12, height: 12, borderRadius: "50%", background: packetColor, boxShadow: `0 0 12px ${packetColor}` }} />
          <span>{domain === "api" ? "FLUJO HTTP EN VIVO" : domain === "devops" ? "PIPELINE DE INFRA" : "FLUJO DE EJECUCIÓN"}</span>
        </div>
        <div
          style={{
            padding: "5px 16px",
            borderRadius: 999,
            background: danger ? brand.red : ok ? "rgba(74, 222, 128, 0.18)" : `${theme.accent}24`,
            border: `2px solid ${packetColor}`,
            color: danger ? "#FFFFFF" : packetColor,
            fontFamily: fonts.mono,
            fontWeight: 800,
            fontSize: 20,
            transform: `scale(${pulse})`,
          }}
        >
          {danger ? "🚨 ALERTA · FUGA" : ok ? "✓ 200 OK" : "⚡ EJECUTANDO"}
        </div>
      </div>

      {/* Diagrama SVG con 3 nodos y paquete animado viajando */}
      <svg viewBox="0 0 860 154" style={{ width: "100%", height: 148, display: "block" }}>
        {/* Líneas de conexión */}
        <line x1="176" y1="72" x2="354" y2="72" stroke="rgba(255,255,255,0.2)" strokeWidth="4" strokeDasharray="8 8" />
        <line x1="506" y1="72" x2="684" y2="72" stroke={danger ? `${brand.red}99` : "rgba(255,255,255,0.2)"} strokeWidth="4" strokeDasharray="8 8" />

        {/* Flechas */}
        <polygon points="348,63 362,72 348,81" fill={theme.accent} />
        <polygon points="678,63 692,72 678,81" fill={packetColor} />

        {/* Paquete viajando en tiempo real */}
        {travel <= 0.5 ? (
          <g>
            <circle cx={seg1X} cy="72" r="11" fill={theme.accent} opacity="0.28" />
            <circle cx={seg1X} cy="72" r="6" fill={theme.accent} />
          </g>
        ) : (
          <g>
            <circle cx={seg2X} cy="72" r="13" fill={packetColor} opacity="0.32" />
            <circle cx={seg2X} cy="72" r="7" fill={packetColor} />
          </g>
        )}

        {/* Etiqueta de ruta sobre la conexión */}
        {endpointPath && (
          <g>
            <rect x="200" y="20" width="134" height="32" rx="8" fill="#0f172a" stroke={`${theme.accent}66`} strokeWidth="1.5" />
            <text x="267" y="41" textAnchor="middle" fill={theme.accent} fontFamily={fonts.mono} fontSize="15" fontWeight="700">
              {endpointPath.length > 14 ? endpointPath.slice(0, 13) + "…" : endpointPath}
            </text>
          </g>
        )}

        {/* 3 Nodos vectoriales */}
        {nodes.map((node, idx) => {
          const x = idx === 0 ? 18 : idx === 1 ? 356 : 692;
          const isAlertNode = idx === 2 && danger;
          return (
            <g key={idx}>
              <rect
                x={x}
                y="14"
                width="156"
                height="124"
                rx="16"
                fill={isAlertNode ? "rgba(227, 38, 43, 0.2)" : "rgba(30, 41, 59, 0.85)"}
                stroke={node.color}
                strokeWidth={isAlertNode ? "3.5" : "2.5"}
              />
              <foreignObject x={x + 56} y="24" width="44" height="44">
                <NodeIcon kind={node.icon} color={node.color} />
              </foreignObject>
              <text x={x + 78} y="96" textAnchor="middle" fill="#FFFFFF" fontFamily={fonts.display} fontSize="20" fontWeight="800">
                {node.label}
              </text>
              <text x={x + 78} y="122" textAnchor="middle" fill={node.color} fontFamily={fonts.mono} fontSize="15" fontWeight="700">
                {node.sub}
              </text>
            </g>
          );
        })}
      </svg>
    </div>
  );
};

/**
 * Ilustración visual para TipScene:
 * Si detecta patrón Antes (❌) vs Después (✅), dibuja una comparativa visual animada;
 * si no, dibuja una tarjeta visual de concepto clave con icono SVG.
 */
export const TipVisualBanner: React.FC<{ theme: Theme; code: string; title: string }> = ({ theme, code, title }) => {
  const frame = useCurrentFrame();
  const { fps } = useVideoConfig();
  const hasCompare = /(❌|vulnerable|antes|mal\b)/i.test(code) && /(✅|seguro|despu[eé]s|bien\b)/i.test(code);

  const leftPop = spring({ frame: Math.max(0, frame - 6), fps, config: { damping: 16, stiffness: 180 } });
  const rightPop = spring({ frame: Math.max(0, frame - 22), fps, config: { damping: 16, stiffness: 180 } });

  if (hasCompare) {
    return (
      <div style={{ display: "flex", alignItems: "center", gap: 16 }}>
        <div
          style={{
            flex: 1,
            background: "rgba(227, 38, 43, 0.16)",
            border: `2.5px solid ${brand.red}`,
            borderRadius: 16,
            padding: "16px 20px",
            display: "flex",
            alignItems: "center",
            gap: 14,
            opacity: leftPop,
            transform: `translateX(${(1 - leftPop) * -24}px)`,
          }}
        >
          <NodeIcon kind="alert" color={brand.red} />
          <div>
            <div style={{ fontFamily: fonts.mono, fontSize: 18, fontWeight: 800, color: brand.red }}>❌ VULNERABLE</div>
            <div style={{ fontFamily: fonts.display, fontSize: 24, fontWeight: 700, color: "#FFFFFF" }}>Solo busca por ID</div>
          </div>
        </div>

        <div style={{ fontFamily: fonts.mono, fontSize: 32, fontWeight: 800, color: theme.accent, opacity: rightPop }}>➜</div>

        <div
          style={{
            flex: 1,
            background: "rgba(74, 222, 128, 0.14)",
            border: `2.5px solid ${brand.green}`,
            borderRadius: 16,
            padding: "16px 20px",
            display: "flex",
            alignItems: "center",
            gap: 14,
            opacity: rightPop,
            transform: `translateX(${(1 - rightPop) * 24}px)`,
          }}
        >
          <NodeIcon kind="shield" color={brand.green} />
          <div>
            <div style={{ fontFamily: fonts.mono, fontSize: 18, fontWeight: 800, color: brand.green }}>✅ SEGURO</div>
            <div style={{ fontFamily: fonts.display, fontSize: 24, fontWeight: 700, color: "#FFFFFF" }}>Valida dueño / sesión</div>
          </div>
        </div>
      </div>
    );
  }

  return (
    <div
      style={{
        background: "rgba(15, 23, 42, 0.82)",
        border: `2px solid ${theme.accent}`,
        borderRadius: 16,
        padding: "14px 20px",
        display: "flex",
        alignItems: "center",
        gap: 16,
        opacity: leftPop,
      }}
    >
      <NodeIcon kind="shield" color={theme.accent} />
      <div style={{ fontFamily: fonts.display, fontSize: 26, fontWeight: 700, color: "#FFFFFF" }}>
        {title.length > 52 ? title.slice(0, 51) + "…" : title}
      </div>
    </div>
  );
};
