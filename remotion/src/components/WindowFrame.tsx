import React from 'react';
import { spring, useCurrentFrame, useVideoConfig } from 'remotion';

interface WindowFrameProps {
  title: string;
  children: React.ReactNode;
  width?: number;
  isModal?: boolean;
  delayFrames?: number;
  staticMode?: boolean;
}

export const WindowFrame: React.FC<WindowFrameProps> = ({
  title,
  children,
  width = 940,
  isModal = false,
  delayFrames = 0,
  staticMode = false,
}) => {
  const frame = useCurrentFrame();
  const { fps } = useVideoConfig();

  const progress = staticMode
    ? 1
    : spring({
        frame: Math.max(0, frame - delayFrames),
        fps,
        config: { damping: 13, stiffness: 110 },
      });

  return (
    <div
      className="gtk-outset font-ui-retro"
      style={{
        width,
        borderRadius: '8px 8px 4px 4px',
        boxShadow: isModal
          ? '0 28px 65px rgba(0, 0, 0, 0.72)'
          : '0 20px 50px rgba(0, 0, 0, 0.55)',
        overflow: 'hidden',
        transform: `scale(${0.92 + 0.08 * progress}) translateY(${(1 - progress) * 28}px)`,
        opacity: Math.min(1, progress * 1.4),
      }}
    >
      {/* Barra de título Metacity */}
      <div
        style={{
          height: 52,
          background: 'linear-gradient(180deg, #9bb8d9 0%, #769abb 45%, #6085a8 85%, #55789a 100%)',
          borderBottom: '1px solid #204a87',
          display: 'flex',
          alignItems: 'center',
          justifyContent: 'space-between',
          padding: '0 16px',
        }}
      >
        <span
          style={{
            color: '#ffffff',
            fontWeight: 700,
            fontSize: 22,
            textShadow: '0 1px 2px rgba(0,0,0,0.45)',
            overflow: 'hidden',
            textOverflow: 'ellipsis',
            whiteSpace: 'nowrap',
          }}
        >
          {title}
        </span>

        <div style={{ display: 'flex', alignItems: 'center', gap: 10 }}>
          {['#9bb8d9', '#729fcf', '#d46b64'].map((bg, idx) => (
            <div
              key={idx}
              style={{
                width: 20,
                height: 20,
                borderRadius: '50%',
                background: bg,
                border: '1px solid rgba(0,0,0,0.45)',
                boxShadow: 'inset 0 1px 1px rgba(255,255,255,0.65)',
              }}
            />
          ))}
        </div>
      </div>

      {/* Contenido de la ventana */}
      <div style={{ padding: 24 }}>{children}</div>
    </div>
  );
};
