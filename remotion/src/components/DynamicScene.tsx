import React from 'react';
import { interpolate, useCurrentFrame } from 'remotion';
import { TopicScene } from '../types';
import { SceneIllustration } from './SceneIllustration';
import { WindowFrame } from './WindowFrame';

interface DynamicSceneProps {
  scene: TopicScene;
  sceneIndex: number;
  sceneDuration: number;
  hook: string;
}

export const DynamicScene: React.FC<DynamicSceneProps> = ({
  scene,
  sceneIndex,
  sceneDuration,
  hook,
}) => {
  const frame = useCurrentFrame();

  const progressPct = interpolate(frame, [5, Math.max(15, sceneDuration - 10)], [12, 96], {
    extrapolateLeft: 'clamp',
    extrapolateRight: 'clamp',
  });

  const oscValue = Math.round(62 + 24 * Math.sin(frame * 0.16));

  return (
    <div
      style={{
        position: 'absolute',
        inset: 0,
        display: 'flex',
        flexDirection: 'column',
        alignItems: 'center',
        justifyContent: 'center',
        gap: 28,
        padding: '80px 40px',
      }}
    >
      {/* Banner superior de Hook en la primera escena */}
      {sceneIndex === 0 && (
        <div
          className="gtk-outset font-ui-retro"
          style={{
            width: 940,
            padding: '18px 24px',
            borderRadius: 6,
            display: 'flex',
            alignItems: 'center',
            justifyContent: 'space-between',
            borderLeft: '8px solid #f57900',
          }}
        >
          <span style={{ fontSize: 28, fontWeight: 800, color: '#1e272e' }}>{hook}</span>
          <span
            className="font-mono-retro"
            style={{
              background: '#f57900',
              color: '#ffffff',
              padding: '6px 12px',
              borderRadius: 4,
              fontSize: 18,
              fontWeight: 700,
            }}
          >
            {scene.badge}
          </span>
        </div>
      )}

      <WindowFrame title={scene.title} width={940}>
        {/* Pestaña GTK2 */}
        <div style={{ display: 'flex', gap: 10, marginBottom: 18 }}>
          <div
            className="gtk-inset"
            style={{
              padding: '8px 18px',
              borderTop: '4px solid #729fcf',
              fontWeight: 700,
              fontSize: 20,
              color: '#204a87',
            }}
          >
            {scene.badge}
          </div>
          {scene.highlight && (
            <div
              style={{
                padding: '8px 18px',
                background: '#fce94f',
                border: '1px solid #ce5c00',
                borderRadius: 4,
                fontWeight: 800,
                fontSize: 20,
                color: '#1e272e',
              }}
            >
              {scene.highlight}
            </div>
          )}
        </div>

        {/* Ilustración dinámica en Remotion según visualType */}
        {scene.visualType !== 'terminal' && (
          <SceneIllustration
            visualType={scene.visualType ?? 'flow'}
            nodes={scene.visualNodes ?? []}
            sceneDuration={sceneDuration}
          />
        )}

        {/* Consola / Terminal oscura */}
        <div
          className="font-mono-retro"
          style={{
            background: '#0c1014',
            color: '#8ae234',
            padding: 24,
            borderRadius: 6,
            border: '2px solid #2e3436',
            minHeight: scene.visualType === 'terminal' ? 360 : 220,
            display: 'flex',
            flexDirection: 'column',
            gap: 16,
            fontSize: 25,
            lineHeight: 1.45,
          }}
        >
          {scene.terminalLines.map((line, idx) => {
            const start = idx * 14;
            const visibleChars = Math.floor(
              interpolate(frame, [start, start + 22], [0, line.length], {
                extrapolateLeft: 'clamp',
                extrapolateRight: 'clamp',
              }),
            );

            return (
              <div key={idx} style={{ color: idx === 0 ? '#729fcf' : '#8ae234' }}>
                {line.slice(0, visibleChars)}
                {visibleChars < line.length && frame >= start ? '▌' : ''}
              </div>
            );
          })}
        </div>

        {/* Métrica + Barra de progreso GTK2 */}
        <div
          className="gtk-inset"
          style={{
            marginTop: 22,
            padding: 20,
            borderRadius: 4,
            display: 'flex',
            flexDirection: 'column',
            gap: 14,
          }}
        >
          <div
            style={{
              display: 'flex',
              justifyContent: 'space-between',
              alignItems: 'center',
              fontSize: 22,
              fontWeight: 700,
              color: '#1e272e',
            }}
          >
            <span>{scene.metricLabel ?? 'Rendimiento del Sistema'}</span>
            <span className="font-mono-retro" style={{ color: '#4e9a06', fontSize: 26 }}>
              {scene.metricValue ?? `${oscValue}%`}
            </span>
          </div>

          <div className="gtk-progress-trough" style={{ height: 26, width: '100%' }}>
            <div className="gtk-progress-chunk" style={{ width: `${progressPct}%` }} />
          </div>
        </div>
      </WindowFrame>
    </div>
  );
};
