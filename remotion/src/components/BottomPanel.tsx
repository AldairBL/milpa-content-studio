import React from 'react';
import { Monitor } from 'lucide-react';

export const BottomPanel: React.FC<{ activeTitle: string; activeWorkspace: number }> = ({
  activeTitle,
  activeWorkspace,
}) => {
  return (
    <div
      className="font-ui-retro"
      style={{
        position: 'absolute',
        bottom: 0,
        left: 0,
        right: 0,
        height: 52,
        background: 'linear-gradient(180deg, #edeae3 0%, #ded9ce 100%)',
        borderTop: '2px solid #ffffff',
        boxShadow: '0 -1px 0 #7d786d',
        display: 'flex',
        alignItems: 'center',
        justifyContent: 'space-between',
        padding: '0 20px',
        zIndex: 20,
        color: '#1e272e',
      }}
    >
      <div style={{ display: 'flex', alignItems: 'center', gap: 12 }}>
        <div
          className="gtk-button"
          style={{
            padding: '5px 12px',
            display: 'flex',
            alignItems: 'center',
            gap: 8,
            fontSize: 17,
            fontWeight: 600,
          }}
        >
          <Monitor size={18} />
          <span>Escritorio</span>
        </div>

        <div
          className="gtk-button-active"
          style={{
            padding: '5px 16px',
            borderRadius: 4,
            fontSize: 18,
            fontWeight: 700,
            maxWidth: 620,
            overflow: 'hidden',
            textOverflow: 'ellipsis',
            whiteSpace: 'nowrap',
            borderTop: '3px solid #729fcf',
          }}
        >
          {activeTitle}
        </div>
      </div>

      {/* Selector de 4 áreas de trabajo */}
      <div
        style={{
          display: 'grid',
          gridTemplateColumns: '1fr 1fr',
          gap: 3,
          padding: 4,
          background: '#c9c4b8',
          border: '1px solid #7d7971',
          borderRadius: 3,
        }}
      >
        {[0, 1, 2, 3].map((ws) => (
          <div
            key={ws}
            style={{
              width: 24,
              height: 15,
              background: ws === activeWorkspace ? '#3465a4' : '#ede9e3',
              border: '1px solid #5c6873',
            }}
          />
        ))}
      </div>
    </div>
  );
};
