import React from "react";
import { Composition, Still, CalculateMetadataFunction } from "remotion";
import { FORMATS, FPS } from "./design/tokens";
import { ReelSpec, totalFrames } from "./design/variety";
import { Reel } from "./compositions/Reel";
import { Post, PostSpec, POST_SIZE } from "./compositions/Post";
import reelTip from "../specs/reel-tip.json";
import postTip from "../specs/post-tip.json";

const base = (postTip as unknown as { spec: PostSpec }).spec;
const meta: CalculateMetadataFunction<{ spec: ReelSpec }> = ({ props }) => ({ durationInFrames: totalFrames(props.spec) });

export const RemotionRoot: React.FC = () => (
  <>
    <Composition id="Reel" component={Reel} width={FORMATS.reel.width} height={FORMATS.reel.height} fps={FPS} durationInFrames={300} defaultProps={reelTip as unknown as { spec: ReelSpec }} calculateMetadata={meta} />
    <Still id="Post" component={Post} width={POST_SIZE.post.width} height={POST_SIZE.post.height} defaultProps={postTip as unknown as { spec: PostSpec }} />
    <Still id="PostSquare" component={Post} width={POST_SIZE.square.width} height={POST_SIZE.square.height} defaultProps={{ spec: { ...base, format: "square" } }} />
    <Still id="Story" component={Post} width={POST_SIZE.story.width} height={POST_SIZE.story.height} defaultProps={{ spec: { ...base, format: "story" } }} />
  </>
);
