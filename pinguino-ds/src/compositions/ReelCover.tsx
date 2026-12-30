import React from "react";
import { AbsoluteFill } from "remotion";
import "../design/fonts";
import { brand, channel, fonts } from "../design/tokens";
import { resolveThemeWithPlan, ThemeId, VisualPlan } from "../design/themes";
import { LogoBadge } from "../components/Brand";
import { Penguin3D } from "../components/Penguin3D";
import { DistroWallpaper, isDistroChrome } from "../components/DistroChrome";

export type ReelCoverStatusLine = {
  kind: "error" | "ok";
  label: string;
  detail?: string;
};

export type ReelCoverSpec = {
  theme?: ThemeId | "auto";
  visualPlan?: VisualPlan;
  windowTitle?: string;
  badge: string;
  cornerTag?: string;
  titleTop?: string;
  titleAccent: string;
  titleBottom?: string;
  subtitle?: string;
  statusLines?: ReelCoverStatusLine[];
};

export const DEFAULT_REEL_COVER_SPEC: ReelCoverSpec = {
  theme: "fedora",
  windowTitle: "mcp-server.ts — Terminal",
  badge: "MCP · ERROR COMÚN",
  titleTop: "UN SOLO",
  titleAccent: "console.log()",
  titleBottom: "ROMPE TU MCP",
  subtitle: "USA stderr · NUNCA stdout",
  statusLines: [
    { kind: "error", label: "stdout → JSON-RPC", detail: "ParseError (-32000)" },
    { kind: "ok", label: "stderr → console.error()", detail: "isError: true · sin crash" },
  ],
};

export const ReelCover: React.FC<{ spec?: ReelCoverSpec }> = ({ spec = DEFAULT_REEL_COVER_SPEC }) => {
  const theme = resolveThemeWithPlan(spec.theme ?? "fedora", spec.visualPlan, () => "fedora");
  const distro = isDistroChrome(theme.chrome) ? theme.chrome : null;
  const accent = theme.accent || brand.cyan;
  const statusLines = spec.statusLines ?? [];

  return (
    <AbsoluteFill style={{ background: "#0B1628", overflow: "hidden" }}>
      {/* Fondo atmosférico Fedora / Marca extendido a todo el 9:16 */}
      {distro ? (
        <DistroWallpaper distro={distro} />
      ) : (
        <AbsoluteFill style={{ background: theme.bg }} />
      )}

      {/* Trama sutil tipo grid + trazas PCB en zonas superior e inferior (decorativas) */}
      <svg
        viewBox="0 0 1080 1920"
        style={{ position: "absolute", inset: 0, width: "100%", height: "100%", pointerEvents: "none" }}
      >
        <defs>
          <pattern id="cover-grid" width="48" height="48" patternUnits="userSpaceOnUse">
            <path d="M 48 0 L 0 0 0 48" fill="none" stroke={accent} strokeWidth="1" opacity="0.09" />
          </pattern>
        </defs>
        <rect width="1080" height="1920" fill="url(#cover-grid)" />

        {/* Trazas PCB esquina superior derecha */}
        <g stroke={accent} strokeWidth="2.5" fill="none" opacity="0.22">
          <path d="M 620 0 L 620 120 L 720 220 L 920 220 L 980 280 L 1080 280" />
          <path d="M 740 0 L 740 90 L 820 170 L 1080 170" />
          <path d="M 860 0 L 860 65 L 920 125 L 1080 125" />
          <circle cx="720" cy="220" r="6" fill={accent} />
          <circle cx="820" cy="170" r="5" fill={accent} />
          <circle cx="980" cy="280" r="5" fill={accent} />
        </g>

        {/* Trazas PCB esquina inferior izquierda */}
        <g stroke={accent} strokeWidth="2.5" fill="none" opacity="0.22">
          <path d="M 0 1640 L 110 1640 L 190 1720 L 190 1920" />
          <path d="M 0 1740 L 170 1740 L 270 1840 L 270 1920" />
          <path d="M 0 1560 L 80 1560 L 160 1640 L 340 1640 L 410 1710 L 410 1920" />
          <circle cx="190" cy="1720" r="6" fill={accent} />
          <circle cx="340" cy="1640" r="5" fill={accent} />
          <circle cx="270" cy="1840" r="5" fill={accent} />
        </g>

        {/* Viñeta suave para máximo contraste en el centro */}
        <radialGradient id="center-glow" cx="50%" cy="50%" r="55%">
          <stop offset="0%" stopColor={accent} stopOpacity="0.16" />
          <stop offset="100%" stopColor="#050B16" stopOpacity="0.45" />
        </radialGradient>
        <rect width="1080" height="1920" fill="url(#center-glow)" />
      </svg>

      {/* ZONA SEGURA CENTRAL 1:1 / 4:5 (y: 410..1510) — nunca se corta en el grid de Instagram */}
      <AbsoluteFill
        style={{
          justifyContent: "center",
          alignItems: "center",
          padding: "0 52px",
        }}
      >
        <div
          style={{
            width: "100%",
            maxWidth: 976,
            borderRadius: 24,
            overflow: "hidden",
            background: "rgba(11, 19, 32, 0.94)",
            border: `2.5px solid ${accent}`,
            boxShadow: `0 32px 84px rgba(0, 0, 0, 0.65), 0 0 42px rgba(34, 228, 255, 0.16)`,
            display: "flex",
            flexDirection: "column",
          }}
        >
          {/* Barra de título estilo Fedora GNOME Adwaita Dark */}
          <div
            style={{
              height: 58,
              background: "#1C2432",
              borderBottom: "1px solid rgba(255, 255, 255, 0.1)",
              padding: "0 22px",
              display: "flex",
              alignItems: "center",
              justifyContent: "space-between",
            }}
          >
            <div style={{ display: "flex", alignItems: "center", gap: 10 }}>
              <span style={{ width: 12, height: 12, borderRadius: "50%", background: brand.cyan, display: "inline-block" }} />
              <span style={{ fontFamily: fonts.mono, fontWeight: 700, fontSize: 21, color: "#CBD5E1" }}>
                {spec.windowTitle ?? "terminal — bash"}
              </span>
            </div>
            <div style={{ display: "flex", alignItems: "center", gap: 10 }}>
              {["—", "▢", "×"].map((sym, idx) => (
                <div
                  key={sym}
                  style={{
                    width: 28,
                    height: 28,
                    borderRadius: "50%",
                    background: idx === 2 ? "rgba(227, 38, 43, 0.85)" : "rgba(255, 255, 255, 0.12)",
                    color: "#FFFFFF",
                    display: "flex",
                    alignItems: "center",
                    justifyContent: "center",
                    fontFamily: fonts.mono,
                    fontWeight: 700,
                    fontSize: 16,
                  }}
                >
                  {sym}
                </div>
              ))}
            </div>
          </div>

          {/* Cuerpo principal dentro de la zona segura */}
          <div
            style={{
              padding: "36px 40px 28px 40px",
              display: "flex",
              flexDirection: "column",
              gap: 24,
            }}
          >
            {/* Badge superior rojo sombrero */}
            <div style={{ display: "flex", alignItems: "center", justifyContent: "space-between" }}>
              <div
                style={{
                  background: brand.red,
                  color: "#FFFFFF",
                  fontFamily: fonts.display,
                  fontWeight: 800,
                  fontSize: 24,
                  letterSpacing: 1.8,
                  padding: "10px 24px",
                  borderRadius: 999,
                  boxShadow: "0 8px 22px rgba(227, 38, 43, 0.35)",
                }}
              >
                {spec.badge}
              </div>
              <div
                style={{
                  fontFamily: fonts.mono,
                  fontWeight: 700,
                  fontSize: 21,
                  color: "#94A3B8",
                  letterSpacing: 1,
                }}
              >
                {spec.cornerTag ?? "REEL · 30s"}
              </div>
            </div>

            {/* Titular de alto impacto legible incluso en miniatura */}
            <div style={{ display: "flex", flexDirection: "column", gap: 6 }}>
              {spec.titleTop && (
                <div
                  style={{
                    fontFamily: fonts.display,
                    fontWeight: 800,
                    fontSize: 66,
                    lineHeight: 1.02,
                    letterSpacing: -1.5,
                    color: "#FFFFFF",
                  }}
                >
                  {spec.titleTop}
                </div>
              )}
              <div
                style={{
                  fontFamily: fonts.mono,
                  fontWeight: 800,
                  fontSize: spec.titleAccent.length <= 15 ? 82 : 68,
                  lineHeight: 1.08,
                  letterSpacing: -2,
                  color: accent,
                  textShadow: "0 0 28px rgba(34, 228, 255, 0.35)",
                }}
              >
                {spec.titleAccent}
              </div>
              {spec.titleBottom && (
                <div
                  style={{
                    fontFamily: fonts.display,
                    fontWeight: 800,
                    fontSize: 68,
                    lineHeight: 1.02,
                    letterSpacing: -1.5,
                    color: "#FFFFFF",
                  }}
                >
                  {spec.titleBottom}
                </div>
              )}
            </div>

            {/* Sub-barra de acento dorado/sombrero */}
            {spec.subtitle && (
              <div
                style={{
                  alignSelf: "flex-start",
                  background: "rgba(246, 168, 28, 0.14)",
                  border: `2px solid ${brand.yellow}`,
                  borderRadius: 12,
                  padding: "12px 22px",
                  fontFamily: fonts.mono,
                  fontWeight: 800,
                  fontSize: 27,
                  color: "#FDE68A",
                  letterSpacing: 0.6,
                }}
              >
                {spec.subtitle}
              </div>
            )}

            {/* Zona inferior 2 columnas: mini terminal + Pingüino 3D oficial */}
            <div style={{ display: "flex", alignItems: "center", gap: 22, marginTop: 4 }}>
              <div
                style={{
                  flex: 1,
                  minWidth: 0,
                  background: "#070D17",
                  border: "1.5px solid rgba(148, 163, 184, 0.25)",
                  borderRadius: 18,
                  padding: "24px 24px",
                  display: "flex",
                  flexDirection: "column",
                  gap: 18,
                }}
              >
                {statusLines.map((line, i) => {
                  const isErr = line.kind === "error";
                  return (
                    <div
                      key={i}
                      style={{
                        display: "flex",
                        alignItems: "flex-start",
                        gap: 14,
                        paddingBottom: i < statusLines.length - 1 ? 16 : 0,
                        borderBottom: i < statusLines.length - 1 ? "1px solid rgba(255,255,255,0.09)" : "none",
                      }}
                    >
                      <div
                        style={{
                          width: 38,
                          height: 38,
                          borderRadius: 10,
                          background: isErr ? "rgba(227, 38, 43, 0.2)" : "rgba(34, 228, 255, 0.16)",
                          border: `2px solid ${isErr ? brand.red : brand.green}`,
                          color: isErr ? "#FF6B6B" : brand.green,
                          fontFamily: fonts.mono,
                          fontWeight: 800,
                          fontSize: 24,
                          display: "flex",
                          alignItems: "center",
                          justifyContent: "center",
                          flexShrink: 0,
                          marginTop: 2,
                        }}
                      >
                        {isErr ? "✗" : "✓"}
                      </div>
                      <div style={{ display: "flex", flexDirection: "column", gap: 4, minWidth: 0 }}>
                        <div
                          style={{
                            fontFamily: fonts.mono,
                            fontWeight: 800,
                            fontSize: 25,
                            color: "#F8FAFC",
                            lineHeight: 1.2,
                          }}
                        >
                          {line.label}
                        </div>
                        {line.detail && (
                          <div
                            style={{
                              fontFamily: fonts.mono,
                              fontWeight: 600,
                              fontSize: 20,
                              color: isErr ? "#FCA5A5" : "#7DD3FC",
                              lineHeight: 1.2,
                            }}
                          >
                            {line.detail}
                          </div>
                        )}
                      </div>
                    </div>
                  );
                })}
              </div>

              {/* Mascota 3D oficial con sombrero rojo y tablet holográfica */}
              <div
                style={{
                  width: 326,
                  height: 326,
                  flexShrink: 0,
                  display: "flex",
                  alignItems: "center",
                  justifyContent: "center",
                  filter: "drop-shadow(0 16px 28px rgba(0, 0, 0, 0.55))",
                  marginRight: -10,
                }}
              >
                <Penguin3D
                  width={346}
                  height={346}
                  animation="Wave"
                  timeOffset={0.45}
                  showRing
                  showTablet
                  yaw={-16}
                  pitch={6}
                  zoom={1.08}
                />
              </div>
            </div>
          </div>

          {/* Barra inferior de marca dentro de la ventana */}
          <div
            style={{
              background: "#131C2B",
              borderTop: "1px solid rgba(255, 255, 255, 0.1)",
              padding: "16px 34px",
              display: "flex",
              alignItems: "center",
              justifyContent: "space-between",
            }}
          >
            <div style={{ display: "flex", alignItems: "center", gap: 14 }}>
              <LogoBadge size={48} />
              <span
                style={{
                  fontFamily: fonts.mono,
                  fontWeight: 700,
                  fontSize: 25,
                  color: "#E2E8F0",
                }}
              >
                {channel.handle}
              </span>
            </div>
            <span
              style={{
                fontFamily: fonts.display,
                fontWeight: 800,
                fontSize: 20,
                letterSpacing: 2,
                color: accent,
              }}
            >
              {channel.sub}
            </span>
          </div>
        </div>
      </AbsoluteFill>
    </AbsoluteFill>
  );
};
