import React from 'react';
import { Composition, Still } from 'remotion';
import { GnomeReel } from './GnomeReel';
import { GnomeSlide, GnomeSlideProps } from './GnomeSlide';
import { GnomeReelProps } from './types';

const defaultProps: GnomeReelProps = {
  slug: 'demo-command-as-atom',
  title: 'Una operación, 3 superficies: CLI, HTTP y MCP',
  pillar: 'hacks-arquitectura',
  pillarLabel: 'Hacks de programación y arquitectura',
  hook: 'Deja de duplicar controladores en PHP',
  audioFile: '',
  durationInFrames: 900,
  fps: 30,
  brandHandle: '@elpinguinoconsombrero',
  scenes: [
    {
      title: '1. El problema: lógica duplicada',
      badge: 'ANTIPATRÓN',
      terminalLines: [
        '$ git diff --stat',
        'src/Controller/ApiController.php  | 120 +',
        'src/Command/CliCommand.php        | 115 +',
        'src/Mcp/AgentTool.php             | 110 +',
      ],
      metricLabel: 'Código duplicado',
      metricValue: '3x mantenimiento',
      highlight: 'Propenso a drift',
    },
    {
      title: '2. La solución: Command-as-Atom',
      badge: 'MILPA',
      terminalLines: [
        '$ php bin/coa topics:propose --title="..."',
        '✓ CLI, HTTP y MCP proyectados desde 1 Operation',
        '✓ Máquina de estados + guardas fail-closed',
      ],
      metricLabel: 'Superficies generadas',
      metricValue: '100% sincronizado',
      highlight: 'Cero magia',
    },
  ],
};

export const RemotionRoot: React.FC = () => {
  return (
    <>
      <Composition
        id="GnomeReel"
        component={GnomeReel}
        durationInFrames={defaultProps.durationInFrames}
        fps={defaultProps.fps}
        width={1080}
        height={1920}
        defaultProps={defaultProps}
        calculateMetadata={({ props }) => ({
          durationInFrames: props.durationInFrames || 900,
          fps: props.fps || 30,
        })}
      />
      <Still
        id="GnomeCover"
        component={GnomeReel}
        width={1080}
        height={1920}
        defaultProps={defaultProps}
      />
      <Still
        id="GnomeSlide"
        component={GnomeSlide}
        width={1080}
        height={1350}
        defaultProps={{
          title: defaultProps.title,
          pillarLabel: defaultProps.pillarLabel,
          hook: defaultProps.hook,
          brandHandle: defaultProps.brandHandle,
          slideIndex: 0,
          totalSlides: defaultProps.scenes.length,
          scene: defaultProps.scenes[0],
        } satisfies GnomeSlideProps}
      />
    </>
  );
};
