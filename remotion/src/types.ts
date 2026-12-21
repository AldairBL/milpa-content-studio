export type SceneVisualType = 'terminal' | 'flow' | 'comparison' | 'architecture';

export interface TopicScene {
  title: string;
  badge: string;
  visualType?: SceneVisualType;
  visualNodes?: string[];
  terminalLines: string[];
  metricLabel?: string;
  metricValue?: string;
  highlight?: string;
}

export interface GnomeReelProps {
  slug: string;
  title: string;
  pillar: string;
  pillarLabel: string;
  hook: string;
  audioFile: string;
  durationInFrames: number;
  fps: number;
  brandHandle: string;
  scenes: TopicScene[];
}
