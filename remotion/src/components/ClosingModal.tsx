import React from 'react';
import { interpolate, useCurrentFrame } from 'remotion';
import { WindowFrame } from './WindowFrame';

export const ClosingModal: React.FC<{
  title: string;
  brandHandle: string;
  durationFrames: number;
}> = ({ title, brandHandle, durationFrames }) => {
  const frame = useCurrentFrame();

  const cursorX = interpolate(frame, [10, Math.max(25, durationFrames - 20)], [180, 480], {
    extrapolateLeft: 'clamp',
    extrapolateRight: 'clamp',
  });
  const cursorY = interpolate(frame, [10, Math.max(25, durationFrames - 20)], [260, 195], {
    extrapolateLeft: 'clamp',
    extrapolateRight: 'clamp',
  });

  return (
    <div
      style={{
        position: 'absolute',
        inset: 0,
        background: 'rgba(0, 0, 0, 0.4)',
        backdropFilter: 'blur(2px)',
        display: 'flex',
        flexDirection: 'column',
        alignItems: 'center',
        justifyContent: 'center',
        gap: 32,
        zIndex: 15,
      }}
    >
      <WindowFrame title="Alerta del Sistema — GNOME 2.12" width={860} isModal>
        <div style={{ position: 'relative', display: 'flex', flexDirection: 'column', gap: 22 }}>
          <p style={{ fontSize: 30, fontWeight: 800, color: '#1e272e', margin: 0 }}>{title}</p>
          <p style={{ fontSize: 23, color: '#2e3436', margin: 0 }}>
            Guarda este tip y síguenos para más arquitectura, Backend y DevOps.
          </p>

          <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginTop: 12 }}>
            <div
              className="font-mono-retro"
              style={{
                background: '#73d216',
                color: '#0c1014',
                padding: '12px 24px',
                borderRadius: 999,
                fontSize: 24,
                fontWeight: 800,
                boxShadow: '0 0 22px rgba(115, 210, 22, 0.65)',
              }}
            >
              {brandHandle}
            </div>

            <div
              className="gtk-button"
              style={{
                padding: '12px 28px',
                fontSize: 22,
                fontWeight: 700,
              }}
            >
              Seguir ahora →
            </div>
          </div>

          {/* Cursor retro X11 */}
          <svg
            width="28"
            height="28"
            viewBox="0 0 28 28"
            style={{
              position: 'absolute',
              left: cursorX,
              top: cursorY,
              pointerEvents: 'none',
            }}
          >
            <polygon
              points="2,2 2,24 8,18 14,26 18,24 12,16 20,16"
              fill="#ffffff"
              stroke="#000000"
              strokeWidth="2"
            />
          </svg>
        </div>
      </WindowFrame>
    </div>
  );
};
