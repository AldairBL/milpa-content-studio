import React from "react";
import { Img, staticFile } from "remotion";

// Recorte circular del logo (anillo + pingüino). Si el recorte no queda
// centrado con tu archivo, ajusta SOLO estas 3 constantes.
const CROP = { cx: 663, cy: 362, r: 235, w: 1240 };

export const LogoBadge: React.FC<{ size: number; style?: React.CSSProperties }> = ({ size, style }) => {
  const k = size / (CROP.r * 2);
  return (
    <div
      style={{
        width: size,
        height: size,
        borderRadius: "50%",
        backgroundImage: `url(${staticFile("logo.jpg")})`,
        backgroundSize: `${CROP.w * k}px auto`,
        backgroundPosition: `${size / 2 - CROP.cx * k}px ${size / 2 - CROP.cy * k}px`,
        backgroundRepeat: "no-repeat",
        boxShadow: "0 0 0 4px rgba(34,228,255,.9), 0 0 40px rgba(34,228,255,.55)",
        ...style,
      }}
    />
  );
};

/** Logo completo (con textos) en rectángulo redondeado */
export const LogoFull: React.FC<{ width: number; style?: React.CSSProperties }> = ({ width, style }) => (
  <Img src={staticFile("logo.jpg")} style={{ width, borderRadius: 36, ...style }} />
);

export const Watermark: React.FC = () => <LogoBadge size={112} style={{ position: "absolute", top: 96, right: 48, opacity: 0.95 }} />;
