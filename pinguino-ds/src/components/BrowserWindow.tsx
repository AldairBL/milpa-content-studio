import React from "react";
import { interpolate, useCurrentFrame, useVideoConfig } from "remotion";
import { Theme } from "../design/themes";
import { brand, fonts } from "../design/tokens";

type Props = {
  theme: Theme;
  url: string;
  tabTitle: string;
  children: React.ReactNode;
  style?: React.CSSProperties;
};

/**
 * Ventana de navegador estilo GNOME 2005 (Firefox / Epiphany clásico)
 * con cuerpo web claro de alto contraste y barra de progreso de lectura.
 */
export const BrowserWindow: React.FC<Props> = ({ theme, url, tabTitle, children, style }) => {
  const frame = useCurrentFrame();
  const { durationInFrames } = useVideoConfig();
  const readProgress = interpolate(frame, [0, Math.max(1, durationInFrames - 1)], [0, 100], {
    extrapolateRight: "clamp",
  });

  return (
    <div
      style={{
        display: "flex",
        flexDirection: "column",
        borderRadius: theme.radius + 4,
        overflow: "hidden",
        border: "2px solid #5c5952",
        boxShadow: "0 24px 60px rgba(0,0,0,.55)",
        background: "#ECEAE4",
        ...style,
      }}
    >
      {/* Barra de título Clearlooks */}
      <div
        style={{
          height: 52,
          background: "linear-gradient(#6b9cd4, #3b6ea5)",
          padding: "0 18px",
          display: "flex",
          alignItems: "center",
          gap: 12,
          color: "#FFFFFF",
          fontFamily: fonts.ui,
          fontSize: 22,
          fontWeight: 700,
        }}
      >
        <span>🌐</span>
        <span style={{ overflow: "hidden", textOverflow: "ellipsis", whiteSpace: "nowrap", flex: 1 }}>
          {tabTitle} — Mozilla Firefox
        </span>
        <div style={{ display: "flex", gap: 8 }}>
          {["_", "□", "×"].map((btn) => (
            <div
              key={btn}
              style={{
                width: 28,
                height: 28,
                borderRadius: 4,
                background: btn === "×" ? "#d9534f" : "rgba(255,255,255,.22)",
                border: "1px solid rgba(0,0,0,.25)",
                display: "flex",
                alignItems: "center",
                justifyContent: "center",
                fontSize: 16,
                lineHeight: 1,
              }}
            >
              {btn}
            </div>
          ))}
        </div>
      </div>

      {/* Pestañas */}
      <div
        style={{
          background: "#D8D4CB",
          padding: "8px 14px 0",
          display: "flex",
          alignItems: "flex-end",
          gap: 8,
          borderBottom: "1px solid #9c988e",
        }}
      >
        <div
          style={{
            background: "#F5F4F0",
            padding: "8px 18px",
            borderTopLeftRadius: 8,
            borderTopRightRadius: 8,
            border: "1px solid #9c988e",
            borderBottom: "none",
            fontFamily: fonts.ui,
            fontSize: 20,
            fontWeight: 700,
            color: "#1F2937",
            maxWidth: 520,
            overflow: "hidden",
            textOverflow: "ellipsis",
            whiteSpace: "nowrap",
          }}
        >
          📰 {tabTitle}
        </div>
        <div
          style={{
            padding: "6px 14px",
            fontFamily: fonts.ui,
            fontSize: 20,
            color: "#555",
          }}
        >
          +
        </div>
      </div>

      {/* Barra de navegación y URL */}
      <div
        style={{
          background: "#F5F4F0",
          padding: "10px 16px",
          display: "flex",
          alignItems: "center",
          gap: 12,
          borderBottom: "2px solid #C8C4BA",
        }}
      >
        <div style={{ display: "flex", gap: 6, fontFamily: fonts.ui, fontSize: 20, color: "#374151" }}>
          {["◀", "▶", "⟳"].map((nav) => (
            <div
              key={nav}
              style={{
                width: 34,
                height: 34,
                borderRadius: 6,
                background: "#E5E2DA",
                border: "1px solid #B5B0A4",
                display: "flex",
                alignItems: "center",
                justifyContent: "center",
              }}
            >
              {nav}
            </div>
          ))}
        </div>
        <div
          style={{
            flex: 1,
            background: "#FFFFFF",
            border: "2px solid #9CA3AF",
            borderRadius: 8,
            padding: "7px 14px",
            display: "flex",
            alignItems: "center",
            gap: 10,
            overflow: "hidden",
          }}
        >
          <span style={{ fontSize: 20 }}>🔒</span>
          <span
            style={{
              fontFamily: fonts.mono,
              fontSize: 21,
              color: "#111827",
              overflow: "hidden",
              textOverflow: "ellipsis",
              whiteSpace: "nowrap",
            }}
          >
            {url}
          </span>
        </div>
      </div>

      {/* Barra de progreso de lectura */}
      <div style={{ height: 5, background: "#E5E7EB", width: "100%" }}>
        <div style={{ height: "100%", width: `${readProgress}%`, background: brand.red }} />
      </div>

      {/* Contenido de la página web (fondo claro de alto contraste) */}
      <div
        style={{
          flex: 1,
          background: "#FFFFFF",
          color: brand.ink,
          padding: "32px 34px",
          display: "flex",
          flexDirection: "column",
        }}
      >
        {children}
      </div>
    </div>
  );
};
