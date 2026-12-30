import React from "react";
import { AbsoluteFill, Audio, Series, staticFile } from "remotion";
import "../design/fonts";
import { ReelSpec, ResolvedScene, resolveReel, SceneType } from "../design/variety";
import { Theme } from "../design/themes";
import { MotionProvider } from "../design/anim";
import { Watermark } from "../components/Brand";
import { SceneStageProvider, WallpaperProvider } from "../components/Desktop";
import { AppIconId } from "../components/DistroChrome";
import { TipScene } from "../scenes/TipScene";
import { NewsScene } from "../scenes/NewsScene";
import { TerminalScene } from "../scenes/TerminalScene";
import { PipelineScene } from "../scenes/PipelineScene";
import { BrandScene } from "../scenes/BrandScene";
import { Penguin3D, PenguinAnimationName } from "../components/Penguin3D";

const presenterConfigForScene = (
  type: SceneType,
): { animation: PenguinAnimationName; yaw: number } | null => {
  switch (type) {
    case "tip":
      return { animation: "Type", yaw: 20 };
    case "terminal":
      return { animation: "Type", yaw: -18 };
    case "pipeline":
      return { animation: "Talk", yaw: -16 };
    case "news":
      return { animation: "Talk", yaw: 16 };
    case "intro":
    case "outro":
      return null; // BrandScene ya protagoniza al Pingüino 3D en tamaño hero
  }
};

const appForScene = (type: SceneType): AppIconId => {
  switch (type) {
    case "tip": return "code";
    case "news": return "web";
    case "pipeline": return "monitor";
    case "terminal":
    case "intro":
    case "outro":
      return "terminal";
  }
};

const renderScene = (s: ResolvedScene, theme: Theme) => {
  const d: any = s.data ?? {};
  switch (s.type) {
    case "tip": return <TipScene theme={theme} layout={s.layout} data={d} />;
    case "news": return <NewsScene theme={theme} layout={s.layout} data={d} />;
    case "terminal": return <TerminalScene theme={theme} layout={s.layout} data={d} />;
    case "pipeline": return <PipelineScene theme={theme} layout={s.layout} data={d} />;
    case "intro": return <BrandScene theme={theme} layout={s.layout} kind="intro" data={d} />;
    case "outro": return <BrandScene theme={theme} layout={s.layout} kind="outro" data={d} />;
  }
};

export const Reel: React.FC<{ spec: ReelSpec }> = ({ spec }) => {
  const { theme, scenes } = resolveReel(spec);
  const seed = spec.seed ?? JSON.stringify(spec.scenes).slice(0, 120);
  const dockLeftInset = theme.chrome === "ubuntu" ? 54 : 0;

  return (
    <MotionProvider motion={spec.visualPlan?.motion}>
      <WallpaperProvider seed={seed} clock={spec.clock} pattern={spec.visualPlan?.pattern} forceGnomeDesktop dockLeftInset={dockLeftInset}>
        <AbsoluteFill style={{ background: theme.bg }}>
          <Series>
            {scenes.map((s, i) => {
              const presenter = presenterConfigForScene(s.type);
              return (
                <Series.Sequence key={i} durationInFrames={s.frames}>
                  <SceneStageProvider sceneIndex={i} totalScenes={scenes.length} activeApp={appForScene(s.type)}>
                    {renderScene(s, theme)}
                    {presenter && (
                      <div
                        style={{
                          position: "absolute",
                          right: 26,
                          bottom: 132,
                          pointerEvents: "none",
                          filter: "drop-shadow(0 14px 24px rgba(0,0,0,0.52))",
                        }}
                      >
                        <Penguin3D
                          width={272}
                          height={272}
                          animation={presenter.animation}
                          showRing={false}
                          showTablet
                          yaw={presenter.yaw}
                          pitch={8}
                          zoom={1.1}
                        />
                      </div>
                    )}
                  </SceneStageProvider>
                </Series.Sequence>
              );
            })}
          </Series>
          <Watermark />
          {spec.audioFile && <Audio src={staticFile(spec.audioFile)} volume={1} />}
          {spec.music && <Audio src={staticFile(spec.music)} volume={0.25} />}
        </AbsoluteFill>
      </WallpaperProvider>
    </MotionProvider>
  );
};
