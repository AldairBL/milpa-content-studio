import React from 'react';
import { interpolate, spring, useCurrentFrame, useVideoConfig } from 'remotion';
import { AlertTriangle, CheckCircle2, Cpu, Database, Layers, Server } from 'lucide-react';
import { SceneVisualType } from '../types';

interface SceneIllustrationProps {
  visualType: SceneVisualType;
  nodes: string[];
  sceneDuration: number;
  staticMode?: boolean;
}

export const SceneIllustration: React.FC<SceneIllustrationProps> = ({
  visualType,
  nodes,
  sceneDuration,
  staticMode = false,
}) => {
  const rawFrame = useCurrentFrame();
  const frame = staticMode ? Math.floor(sceneDuration * 0.55) : rawFrame;
  const { fps } = useVideoConfig();

  const labels = nodes.length >= 2 ? nodes : ['Cliente', 'API Gateway', 'Caché / DB'];

  if (visualType === 'comparison') {
    const leftLabel = labels[0] ?? 'Sin control (Riesgo)';
    const rightLabel = labels[1] ?? 'Con solución (Seguro)';
    const pop = staticMode ? 1 : spring({ frame, fps, config: { damping: 14, stiffness: 120 } });

    return (
      <div
        className="gtk-inset"
        style={{
          padding: 18,
          borderRadius: 6,
          display: 'grid',
          gridTemplateColumns: '1fr 1fr',
          gap: 16,
          marginBottom: 18,
          transform: `scale(${0.95 + 0.05 * pop})`,
        }}
      >
        <div
          style={{
            background: '#fbe9e7',
            border: '2px solid #d46b64',
            borderRadius: 6,
            padding: 16,
            display: 'flex',
            alignItems: 'center',
            gap: 14,
          }}
        >
          <AlertTriangle size={38} color="#a40000" />
          <div>
            <div className="font-mono-retro" style={{ fontSize: 15, color: '#a40000', fontWeight: 800 }}>
              ANTES / RIESGO
            </div>
            <div style={{ fontSize: 21, fontWeight: 700, color: '#1e272e' }}>{leftLabel}</div>
          </div>
        </div>

        <div
          style={{
            background: '#edf7e1',
            border: '2px solid #73d216',
            borderRadius: 6,
            padding: 16,
            display: 'flex',
            alignItems: 'center',
            gap: 14,
          }}
        >
          <CheckCircle2 size={38} color="#4e9a06" />
          <div>
            <div className="font-mono-retro" style={{ fontSize: 15, color: '#4e9a06', fontWeight: 800 }}>
              DESPUÉS / SOLUCIÓN
            </div>
            <div style={{ fontSize: 21, fontWeight: 700, color: '#1e272e' }}>{rightLabel}</div>
          </div>
        </div>
      </div>
    );
  }

  if (visualType === 'architecture') {
    const shown = labels.slice(0, 3);
    const icons = [Server, Cpu, Database];

    return (
      <div
        className="gtk-inset"
        style={{
          padding: 18,
          borderRadius: 6,
          marginBottom: 18,
          display: 'flex',
          flexDirection: 'column',
          gap: 10,
        }}
      >
        {shown.map((label, idx) => {
          const Icon = icons[idx % icons.length] ?? Layers;
          const active = Math.floor(frame / 18) % shown.length === idx;

          return (
            <div
              key={idx}
              style={{
                display: 'flex',
                alignItems: 'center',
                justifyContent: 'space-between',
                padding: '10px 16px',
                borderRadius: 4,
                background: active ? '#d8e4f2' : '#ffffff',
                border: active ? '2px solid #3465a4' : '1px solid #8c887e',
              }}
            >
              <div style={{ display: 'flex', alignItems: 'center', gap: 12 }}>
                <Icon size={26} color={active ? '#204a87' : '#5c6873'} />
                <span style={{ fontSize: 20, fontWeight: 700, color: '#1e272e' }}>{label}</span>
              </div>
              <span
                className="font-mono-retro"
                style={{
                  fontSize: 15,
                  padding: '3px 8px',
                  borderRadius: 3,
                  background: active ? '#73d216' : '#e6e3dc',
                  color: '#0c1014',
                  fontWeight: 700,
                }}
              >
                CAPA {idx + 1}
              </span>
            </div>
          );
        })}
      </div>
    );
  }

  // Default: 'flow' (diagrama animado de nodos + paquete viajando)
  const shown = labels.slice(0, 3);
  const packetX = interpolate(frame, [4, Math.max(20, sceneDuration - 12)], [8, 92], {
    extrapolateLeft: 'clamp',
    extrapolateRight: 'clamp',
  });

  return (
    <div
      className="gtk-inset"
      style={{
        padding: '20px 18px',
        borderRadius: 6,
        marginBottom: 18,
        position: 'relative',
      }}
    >
      {/* Línea de conexión + paquete animado */}
      <div
        style={{
          position: 'relative',
          height: 8,
          background: '#c9c4b8',
          borderRadius: 4,
          margin: '0 40px 16px 40px',
        }}
      >
        <div
          style={{
            position: 'absolute',
            top: -6,
            left: `${packetX}%`,
            width: 20,
            height: 20,
            borderRadius: '50%',
            background: '#73d216',
            border: '2px solid #204a87',
            boxShadow: '0 0 12px rgba(115, 210, 22, 0.85)',
          }}
        />
      </div>

      <div style={{ display: 'grid', gridTemplateColumns: `repeat(${shown.length}, 1fr)`, gap: 12 }}>
        {shown.map((label, idx) => (
          <div
            key={idx}
            className="gtk-button"
            style={{
              padding: '12px 10px',
              textAlign: 'center',
              fontSize: 19,
              fontWeight: 700,
              borderTop: '3px solid #729fcf',
            }}
          >
            {label}
          </div>
        ))}
      </div>
    </div>
  );
};
