import React from 'react';
import { AbsoluteFill, Audio, Sequence, staticFile, useCurrentFrame, useVideoConfig } from 'remotion';
import { BottomPanel } from './components/BottomPanel';
import { ClosingModal } from './components/ClosingModal';
import { DesktopBackground } from './components/DesktopBackground';
import { DynamicScene } from './components/DynamicScene';
import { TopPanel } from './components/TopPanel';
import { GnomeReelProps } from './types';
import './styles/gnome2.css';

export const GnomeReel: React.FC<GnomeReelProps> = ({
  title,
  pillarLabel,
  hook,
  audioFile,
  brandHandle,
  scenes,
}) => {
  const frame = useCurrentFrame();
  const { durationInFrames } = useVideoConfig();

  const closingFrames = Math.min(120, Math.floor(durationInFrames * 0.16));
  const bodyFrames = Math.max(60, durationInFrames - closingFrames);
  const sceneCount = Math.max(1, scenes.length);
  const perScene = Math.floor(bodyFrames / sceneCount);

  let activeTitle = title;
  let activeWorkspace = 0;

  if (frame >= bodyFrames) {
    activeTitle = 'Cierre — ' + brandHandle;
    activeWorkspace = 3;
  } else {
    const idx = Math.min(sceneCount - 1, Math.floor(frame / perScene));
    activeTitle = scenes[idx]?.title ?? title;
    activeWorkspace = idx % 4;
  }

  return (
    <AbsoluteFill>
      <DesktopBackground brandHandle={brandHandle} />
      <TopPanel pillarLabel={pillarLabel} />

      {audioFile ? <Audio src={staticFile(audioFile)} /> : null}

      {scenes.map((scene, idx) => {
        const from = idx * perScene;
        const duration = idx === sceneCount - 1 ? bodyFrames - from : perScene;

        return (
          <Sequence key={idx} from={from} durationInFrames={Math.max(1, duration)}>
            <DynamicScene
              scene={scene}
              sceneIndex={idx}
              sceneDuration={Math.max(1, duration)}
              hook={hook}
            />
          </Sequence>
        );
      })}

      <Sequence from={bodyFrames} durationInFrames={Math.max(1, durationInFrames - bodyFrames)}>
        <ClosingModal
          title={title}
          brandHandle={brandHandle}
          durationFrames={Math.max(1, durationInFrames - bodyFrames)}
        />
      </Sequence>

      <BottomPanel activeTitle={activeTitle} activeWorkspace={activeWorkspace} />
    </AbsoluteFill>
  );
};
