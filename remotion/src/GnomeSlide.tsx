import React from 'react';
import { AbsoluteFill } from 'remotion';
import { BottomPanel } from './components/BottomPanel';
import { DesktopBackground } from './components/DesktopBackground';
import { SceneIllustration } from './components/SceneIllustration';
import { TopPanel } from './components/TopPanel';
import { WindowFrame } from './components/WindowFrame';
import { TopicScene } from './types';
import './styles/gnome2.css';

export interface GnomeSlideProps {
  title: string;
  pillarLabel: string;
  hook: string;
  brandHandle: string;
  slideIndex: number;
  totalSlides: number;
  scene: TopicScene;
}

export const GnomeSlide: React.FC<GnomeSlideProps> = ({
  title,
  pillarLabel,
  hook,
  brandHandle,
  slideIndex,
  totalSlides,
  scene,
}) => {
  return (
    <AbsoluteFill>
      <DesktopBackground brandHandle={brandHandle} showIcons={false} />
      <TopPanel pillarLabel={pillarLabel} />

      <div
        style={{
          position: 'absolute',
          inset: 0,
          display: 'flex',
          flexDirection: 'column',
          alignItems: 'center',
          justifyContent: 'center',
          gap: 20,
          padding: '72px 44px',
        }}
      >
        {/* Cabecera del tema en slide 1 */}
        {slideIndex === 0 && (
          <div
            className="gtk-outset font-ui-retro"
            style={{
              width: 960,
              padding: '16px 22px',
              borderRadius: 6,
              borderLeft: '8px solid #f57900',
              display: 'flex',
              justifyContent: 'space-between',
              alignItems: 'center',
              gap: 14,
            }}
          >
            <div>
              <div style={{ fontSize: 16, fontWeight: 700, color: '#ce5c00' }}>{title}</div>
              <div style={{ fontSize: 25, fontWeight: 800, color: '#1e272e' }}>{hook}</div>
            </div>
            <span
              className="font-mono-retro"
              style={{
                background: '#3465a4',
                color: '#ffffff',
                padding: '6px 12px',
                borderRadius: 4,
                fontSize: 16,
                fontWeight: 700,
                whiteSpace: 'nowrap',
              }}
            >
              {slideIndex + 1}/{totalSlides}
            </span>
          </div>
        )}

        <WindowFrame title={`${scene.title} (${slideIndex + 1}/${totalSlides})`} width={960} staticMode>
          <div style={{ display: 'flex', gap: 10, marginBottom: 14 }}>
            <div
              className="gtk-inset"
              style={{
                padding: '6px 16px',
                borderTop: '4px solid #729fcf',
                fontWeight: 700,
                fontSize: 18,
                color: '#204a87',
              }}
            >
              {scene.badge}
            </div>
            {scene.highlight && (
              <div
                style={{
                  padding: '6px 16px',
                  background: '#fce94f',
                  border: '1px solid #ce5c00',
                  borderRadius: 4,
                  fontWeight: 800,
                  fontSize: 18,
                  color: '#1e272e',
                }}
              >
                {scene.highlight}
              </div>
            )}
          </div>

          {scene.visualType !== 'terminal' && (
            <SceneIllustration
              visualType={scene.visualType ?? 'flow'}
              nodes={scene.visualNodes ?? []}
              sceneDuration={90}
              staticMode
            />
          )}

          <div
            className="font-mono-retro"
            style={{
              background: '#0c1014',
              color: '#8ae234',
              padding: 22,
              borderRadius: 6,
              border: '2px solid #2e3436',
              display: 'flex',
              flexDirection: 'column',
              gap: 12,
              fontSize: 22,
              lineHeight: 1.4,
            }}
          >
            {scene.terminalLines.map((line, idx) => (
              <div key={idx} style={{ color: idx === 0 ? '#729fcf' : '#8ae234' }}>
                {line}
              </div>
            ))}
          </div>

          {scene.metricLabel && (
            <div
              className="gtk-inset"
              style={{
                marginTop: 16,
                padding: '12px 18px',
                borderRadius: 4,
                display: 'flex',
                justifyContent: 'space-between',
                alignItems: 'center',
                fontSize: 20,
                fontWeight: 700,
                color: '#1e272e',
              }}
            >
              <span>{scene.metricLabel}</span>
              <span className="font-mono-retro" style={{ color: '#4e9a06', fontSize: 22 }}>
                {scene.metricValue ?? 'OK'}
              </span>
            </div>
          )}
        </WindowFrame>
      </div>

      <BottomPanel activeTitle={`${brandHandle} — Slide ${slideIndex + 1}/${totalSlides}`} activeWorkspace={slideIndex % 4} />
    </AbsoluteFill>
  );
};
