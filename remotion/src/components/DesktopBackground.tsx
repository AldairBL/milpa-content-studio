import React from 'react';
import { Folder, HardDrive, Trash2 } from 'lucide-react';

export const DesktopBackground: React.FC<{ brandHandle: string; showIcons?: boolean }> = ({
  brandHandle,
  showIcons = true,
}) => {
  return (
    <div
      style={{
        position: 'absolute',
        inset: 0,
        background:
          'radial-gradient(circle at 70% 30%, #3d6999 0%, #1c3c63 60%, #0d223c 100%)',
        overflow: 'hidden',
      }}
    >
      {/* Curvas SVG suaves Clearlooks */}
      <svg
        viewBox="0 0 1080 1920"
        style={{ position: 'absolute', inset: 0, width: '100%', height: '100%', opacity: 0.25 }}
      >
        <path
          d="M-100 420 Q 420 220 1180 560 L 1180 920 Q 520 620 -100 840 Z"
          fill="#729fcf"
          opacity="0.35"
        />
        <path
          d="M-100 980 Q 540 760 1180 1150 L 1180 1560 Q 480 1240 -100 1440 Z"
          fill="#87b6eb"
          opacity="0.22"
        />
        <path
          d="M-100 1480 Q 560 1320 1180 1680 L 1180 1980 L -100 1980 Z"
          fill="#4a7eb0"
          opacity="0.3"
        />
      </svg>

      {/* Iconos clásicos a la izquierda */}
      {showIcons && (
      <div
        style={{
          position: 'absolute',
          top: 92,
          left: 34,
          display: 'flex',
          flexDirection: 'column',
          gap: 34,
          alignItems: 'center',
          width: 110,
        }}
      >
        {[
          { label: 'Equipo', Icon: HardDrive },
          { label: 'Carpeta personal', Icon: Folder },
          { label: 'Papelera', Icon: Trash2 },
        ].map(({ label, Icon }) => (
          <div
            key={label}
            style={{
              display: 'flex',
              flexDirection: 'column',
              alignItems: 'center',
              gap: 8,
            }}
          >
            <div
              style={{
                width: 56,
                height: 56,
                borderRadius: 10,
                background: 'rgba(237, 233, 227, 0.14)',
                border: '1px solid rgba(255, 255, 255, 0.25)',
                display: 'flex',
                alignItems: 'center',
                justifyContent: 'center',
              }}
            >
              <Icon size={34} color="#ede9e3" />
            </div>
            <span
              className="font-ui-retro"
              style={{
                color: '#ffffff',
                fontSize: 18,
                textAlign: 'center',
                textShadow: '0 2px 4px rgba(0,0,0,0.85)',
              }}
            >
              {label}
            </span>
          </div>
        ))}
      </div>
      )}

      {/* Marca de agua sutil */}
      <div
        className="font-mono-retro"
        style={{
          position: 'absolute',
          bottom: 90,
          right: 42,
          color: '#ffffff',
          opacity: 0.25,
          fontSize: 26,
          fontWeight: 700,
          letterSpacing: 1,
        }}
      >
        {brandHandle}
      </div>
    </div>
  );
};
