import React, { useEffect, useLayoutEffect, useRef, useState } from "react";
import { continueRender, delayRender, staticFile, useCurrentFrame, useVideoConfig } from "remotion";
import * as THREE from "three";
import { GLTFLoader } from "three/examples/jsm/loaders/GLTFLoader.js";
import type { GLTF } from "three/examples/jsm/loaders/GLTFLoader.js";
import type { PenguinAnimationName } from "../three/penguinBuilder";

export type { PenguinAnimationName };

export interface Penguin3DProps {
  /** Canvas width in CSS pixels (rendered at 1:1 pixel ratio in Remotion). */
  width?: number;
  /** Canvas height in CSS pixels. */
  height?: number;
  /** Embedded GLB animation clip to play. */
  animation?: PenguinAnimationName;
  /** Playback speed multiplier (default 1). */
  speed?: number;
  /** Start time offset in seconds (default 0). */
  timeOffset?: number;
  /** Show the neon cyan circuit ring around the penguin (default false). */
  showRing?: boolean;
  /** Show the holographic code tablet and floating pixels (default true). */
  showTablet?: boolean;
  /** Horizontal model rotation in degrees: 0=front, 32=3/4, 90=side, 180=back. */
  yaw?: number;
  /** Camera elevation tilt in degrees (default 5). */
  pitch?: number;
  /** Camera zoom multiplier (default 1). */
  zoom?: number;
  /** Optional background CSS color or "transparent" (default "transparent"). */
  background?: string;
  /** Override model URL (defaults to public/models/pinguino-con-sombrero.glb). */
  modelSrc?: string;
  style?: React.CSSProperties;
}

interface EngineState {
  renderer: THREE.WebGLRenderer;
  scene: THREE.Scene;
  camera: THREE.PerspectiveCamera;
  modelRoot: THREE.Object3D;
  pivot: THREE.Group;
  mixer: THREE.AnimationMixer;
  actions: Record<string, THREE.AnimationAction>;
  ringNode: THREE.Object3D | null;
  tabletNode: THREE.Object3D | null;
  tabletLight: THREE.PointLight;
}

// Cache the parsed GLB buffer so multiple <Penguin3D /> panels don't re-fetch
const glbBufferCache = new Map<string, Promise<ArrayBuffer>>();

function fetchGlbArrayBuffer(url: string): Promise<ArrayBuffer> {
  let p = glbBufferCache.get(url);
  if (!p) {
    p = fetch(url).then((res) => {
      if (!res.ok) throw new Error(`Failed to load 3D model ${url}: HTTP ${res.status}`);
      return res.arrayBuffer();
    });
    glbBufferCache.set(url, p);
  }
  return p;
}

/**
 * Reusable, frame-accurate 3D animated Penguin mascot component for Remotion.
 * Loads `public/models/pinguino-con-sombrero.glb` and plays its embedded glTF animations
 * synchronized strictly to Remotion's `useCurrentFrame()`.
 */
export const Penguin3D: React.FC<Penguin3DProps> = ({
  width = 640,
  height = 640,
  animation = "Idle",
  speed = 1,
  timeOffset = 0,
  showRing = false,
  showTablet = true,
  yaw = 0,
  pitch = 5,
  zoom = 1,
  background = "transparent",
  modelSrc,
  style,
}) => {
  const frame = useCurrentFrame();
  const { fps } = useVideoConfig();
  const canvasRef = useRef<HTMLCanvasElement | null>(null);
  const engineRef = useRef<EngineState | null>(null);
  const [ready, setReady] = useState(false);

  const resolvedUrl = modelSrc ?? staticFile("models/pinguino-con-sombrero.glb");

  const renderParamsRef = useRef({
    frame,
    fps,
    animation,
    speed,
    timeOffset,
    showRing,
    showTablet,
    yaw,
    pitch,
    zoom,
    background,
    width,
    height,
  });
  renderParamsRef.current = {
    frame,
    fps,
    animation,
    speed,
    timeOffset,
    showRing,
    showTablet,
    yaw,
    pitch,
    zoom,
    background,
    width,
    height,
  };

  const drawNow = (eng: EngineState) => {
    const p = renderParamsRef.current;
    const { renderer, scene, camera, pivot, mixer, actions, ringNode, tabletNode, tabletLight } = eng;

    if (ringNode) ringNode.visible = p.showRing;
    if (tabletNode) tabletNode.visible = p.showTablet;
    tabletLight.visible = p.showTablet;

    // Frame camera cleanly around penguin center (y ≈ 1.08), auto-adapting for portrait aspect ratios
    const aspect = p.width / p.height;
    const subjectRadius = p.showRing ? 1.66 : 1.32;
    const vFovRad = THREE.MathUtils.degToRad(camera.fov);
    const hFovRad = 2 * Math.atan(Math.tan(vFovRad / 2) * aspect);
    const distV = subjectRadius / Math.sin(vFovRad / 2);
    const distH = subjectRadius / Math.sin(hFovRad / 2);
    const baseDist = Math.max(distV, distH) / Math.max(0.25, p.zoom);
    const pitchRad = THREE.MathUtils.degToRad(p.pitch);
    const targetY = p.showRing ? 1.08 : 1.06;
    camera.aspect = aspect;
    camera.position.set(0, targetY + Math.sin(pitchRad) * baseDist, Math.cos(pitchRad) * baseDist);
    camera.lookAt(0, targetY, 0);
    camera.updateProjectionMatrix();

    pivot.rotation.set(0, THREE.MathUtils.degToRad(p.yaw), 0);

    // Activate requested animation clip & seek strictly to current Remotion frame time
    mixer.stopAllAction();
    const action = actions[p.animation] ?? actions["Idle"];
    if (action) {
      action.reset();
      action.play();
      const clipDur = action.getClip().duration || 1;
      const rawTime = (p.frame / p.fps) * p.speed + p.timeOffset;
      const loopTime = ((rawTime % clipDur) + clipDur) % clipDur;
      mixer.setTime(loopTime);
    }

    if (p.background === "transparent") {
      renderer.setClearColor(0x000000, 0);
    } else {
      renderer.setClearColor(new THREE.Color(p.background), 1);
    }

    renderer.render(scene, camera);
  };

  useEffect(() => {
    const canvas = canvasRef.current;
    if (!canvas) return;

    const handle = delayRender(`Penguin3D:${resolvedUrl}`);
    let disposed = false;

    const renderer = new THREE.WebGLRenderer({
      canvas,
      alpha: true,
      antialias: true,
      preserveDrawingBuffer: true,
      powerPreference: "high-performance",
    });
    renderer.setPixelRatio(1);
    renderer.setSize(width, height, false);
    renderer.outputColorSpace = THREE.SRGBColorSpace;
    renderer.toneMapping = THREE.ACESFilmicToneMapping;
    renderer.toneMappingExposure = 1.04;
    renderer.shadowMap.enabled = true;
    renderer.shadowMap.type = THREE.PCFShadowMap;

    const scene = new THREE.Scene();
    const camera = new THREE.PerspectiveCamera(32, width / height, 0.1, 50);

    // ── Studio 3-point + Cyan Brand Rim Lighting ────────────────────────────
    const hemi = new THREE.HemisphereLight("#E8F6FF", "#203044", 1.15);
    scene.add(hemi);

    // Warm crisp key light (front-left-top)
    const keyLight = new THREE.DirectionalLight("#FFF8EE", 1.95);
    keyLight.position.set(2.8, 4.4, 4.2);
    keyLight.castShadow = true;
    keyLight.shadow.mapSize.set(1024, 1024);
    keyLight.shadow.bias = -0.0005;
    keyLight.shadow.normalBias = 0.035;
    scene.add(keyLight);

    // Soft cool fill light (right-front)
    const fillLight = new THREE.DirectionalLight("#B4DCFF", 0.90);
    fillLight.position.set(-3.2, 2.2, 2.6);
    scene.add(fillLight);

    // Iconic neon cyan rim light positioned at a grazing back-side angle for clean silhouette separation
    const rimCyan = new THREE.DirectionalLight("#22E4FF", 1.10);
    rimCyan.position.set(-3.8, 3.0, -2.0);
    scene.add(rimCyan);

    const rimWarm = new THREE.DirectionalLight("#FFB090", 0.45);
    rimWarm.position.set(3.4, 2.0, -2.2);
    scene.add(rimWarm);

    // Subtle soft cyan glow cast by the glowing tablet onto the white belly (kept below beak)
    const tabletLight = new THREE.PointLight("#22E4FF", 0.44, 1.45, 2.0);
    tabletLight.position.set(0, 0.60, 1.02);
    scene.add(tabletLight);

    const pivot = new THREE.Group();
    scene.add(pivot);

    const loader = new GLTFLoader();
    fetchGlbArrayBuffer(resolvedUrl)
      .then(
        (arrayBuffer) =>
          new Promise<GLTF>((resolve, reject) => {
            loader.parse(arrayBuffer, "", resolve, reject);
          }),
      )
      .then((gltf) => {
        if (disposed) return;
        const modelRoot = gltf.scene;
        modelRoot.traverse((obj) => {
          if (obj instanceof THREE.Mesh) {
            obj.castShadow = true;
            obj.receiveShadow = true;
          }
        });
        pivot.add(modelRoot);

        const mixer = new THREE.AnimationMixer(modelRoot);
        const actions: Record<string, THREE.AnimationAction> = {};
        for (const clip of gltf.animations) {
          actions[clip.name] = mixer.clipAction(clip);
        }

        const ringNode = modelRoot.getObjectByName("CircuitRingGroup") ?? null;
        const tabletNode = modelRoot.getObjectByName("TabletGroup") ?? null;

        const eng: EngineState = {
          renderer,
          scene,
          camera,
          modelRoot,
          pivot,
          mixer,
          actions,
          ringNode,
          tabletNode,
          tabletLight,
        };
        engineRef.current = eng;
        // Paint the first frame synchronously before releasing Remotion's delayRender!
        drawNow(eng);
        setReady(true);
        continueRender(handle);
      })
      .catch((err) => {
        console.error("Penguin3D failed to load GLB:", err);
        continueRender(handle);
      });

    return () => {
      disposed = true;
      engineRef.current = null;
      renderer.dispose();
    };
  }, [resolvedUrl, width, height]);

  // Deterministic frame-by-frame update & render
  useLayoutEffect(() => {
    const eng = engineRef.current;
    if (!eng || !ready) return;
    drawNow(eng);
  }, [ready, frame, fps, animation, speed, timeOffset, showRing, showTablet, yaw, pitch, zoom, background, width, height]);

  return (
    <canvas
      ref={canvasRef}
      width={width}
      height={height}
      style={{
        width,
        height,
        display: "block",
        ...style,
      }}
    />
  );
};
