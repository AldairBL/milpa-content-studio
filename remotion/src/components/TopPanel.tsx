import React from 'react';
import { useCurrentFrame } from 'remotion';
import { Bell, Power, Volume2, Wifi } from 'lucide-react';

export const TopPanel: React.FC<{ pillarLabel: string }> = ({ pillarLabel }) => {
  const frame = useCurrentFrame();
  const pulse = 0.65 + 0.35 * Math.sin(frame * 0.18);

  return (
    <div
      className="font-ui-retro"
      style={{
        position: 'absolute',
        top: 0,
        left: 0,
        right: 0,
        height: 52,
        background: 'linear-gradient(180deg, #edeae3 0%, #ded9ce 100%)',
        borderBottom: '2px solid #7d786d',
        display: 'flex',
        alignItems: 'center',
        justifyContent: 'space-between',
        padding: '0 22px',
        zIndex: 20,
        color: '#1e272e',
        fontSize: 21,
        fontWeight: 600,
      }}
    >
      <div style={{ display: 'flex', alignItems: 'center', gap: 22 }}>
        <span style={{ display: 'flex', alignItems: 'center', gap: 8, fontWeight: 700 }}>
          <span
            style={{
              display: 'inline-block',
              width: 14,
              height: 14,
              borderRadius: '50%',
              background: '#3465a4',
            }}
          />
          Aplicaciones
        </span>
        <span>Lugares</span>
        <span>Sistema</span>
      </div>

      <div style={{ display: 'flex', alignItems: 'center', gap: 16 }}>
        <span
          style={{
            fontSize: 16,
            color: '#204a87',
            background: '#d8e4f2',
            padding: '4px 10px',
            borderRadius: 4,
            border: '1px solid #729fcf',
          }}
        >
          {pillarLabel.split(':')[0]}
        </span>
        <Bell size={20} color="#ce5c00" style={{ opacity: pulse }} />
        <Wifi size={20} color="#2e3436" />
        <Volume2 size={20} color="#2e3436" />
        <div style={{ width: 2, height: 24, background: '#8c887e' }} />
        <span className="font-mono-retro" style={{ fontSize: 18 }}>
          GNOME 2.12
        </span>
        <Power size={20} color="#a40000" />
      </div>
    </div>
  );
};
