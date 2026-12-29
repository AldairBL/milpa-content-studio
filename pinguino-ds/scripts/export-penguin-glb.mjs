#!/usr/bin/env node
/**
 * Exports the sculpted, animated 3D Penguin mascot to a portable glTF 2.0 binary (.glb)
 * with embedded PNG tablet screen texture and 6 embedded AnimationClips.
 *
 * Usage:
 *   node scripts/export-penguin-glb.mjs
 */
import fs from "node:fs";
import path from "node:path";
import { fileURLToPath } from "node:url";
import { build as esbuild } from "esbuild";
import * as THREE from "three";
import { GLTFExporter } from "three/examples/jsm/exporters/GLTFExporter.js";

const __dirname = path.dirname(fileURLToPath(import.meta.url));
const projectRoot = path.resolve(__dirname, "..");

// ── Minimal Node.js DOM shims required by Three.js GLTFExporter ──────────────
class NodeOffscreenCanvas {
  constructor(width = 1, height = 1, pngBuffer = null) {
    this.width = width;
    this.height = height;
    this._pngBuffer = pngBuffer;
  }
  getContext() {
    const self = this;
    return {
      translate() {},
      scale() {},
      drawImage(img) {
        if (img && img._pngBuffer) {
          self._pngBuffer = img._pngBuffer;
        }
      },
      putImageData() {},
    };
  }
  async convertToBlob({ type = "image/png" } = {}) {
    if (!this._pngBuffer) {
      throw new Error("NodeOffscreenCanvas: no PNG buffer attached.");
    }
    return new Blob([this._pngBuffer], { type });
  }
}

class NodeFileReader {
  readAsArrayBuffer(blob) {
    blob.arrayBuffer().then((buf) => {
      this.result = buf;
      if (typeof this.onloadend === "function") this.onloadend();
      if (typeof this.onload === "function") this.onload();
    });
  }
  readAsDataURL(blob) {
    blob.arrayBuffer().then((buf) => {
      const b64 = Buffer.from(buf).toString("base64");
      this.result = `data:${blob.type || "application/octet-stream"};base64,${b64}`;
      if (typeof this.onloadend === "function") this.onloadend();
      if (typeof this.onload === "function") this.onload();
    });
  }
}

globalThis.OffscreenCanvas = NodeOffscreenCanvas;
globalThis.FileReader = NodeFileReader;

// ── Transpile penguinBuilder.ts on the fly with esbuild ──────────────────────
const tmpBundle = path.join(projectRoot, ".penguin-builder-tmp.mjs");
await esbuild({
  entryPoints: [path.join(projectRoot, "src/three/penguinBuilder.ts")],
  bundle: true,
  format: "esm",
  platform: "node",
  external: ["three"],
  outfile: tmpBundle,
});

try {
  const { buildPenguinModel } = await import(tmpBundle);

  // Load crisp pre-generated tablet code screen PNG
  const texPath = path.join(projectRoot, "public/textures/tablet-code.png");
  const pngBuffer = fs.readFileSync(texPath);
  const texImage = new NodeOffscreenCanvas(1024, 680, pngBuffer);
  const tabletTexture = new THREE.Texture(texImage);
  tabletTexture.flipY = false;
  tabletTexture.colorSpace = THREE.SRGBColorSpace;
  tabletTexture.needsUpdate = true;

  // Build model (with circuit ring included in hierarchy so consumers can toggle it!)
  const { root, animations } = buildPenguinModel({
    tabletTexture,
    includeRing: true,
  });

  // Export binary GLB with embedded texture & all 6 AnimationClips
  const exporter = new GLTFExporter();
  const glbBuffer = await exporter.parseAsync(root, {
    binary: true,
    animations,
    onlyVisible: false,
    embedImages: true,
  });

  const outDir = path.join(projectRoot, "public/models");
  fs.mkdirSync(outDir, { recursive: true });
  const outPath = path.join(outDir, "pinguino-con-sombrero.glb");
  fs.writeFileSync(outPath, Buffer.from(glbBuffer));

  const sizeKB = (fs.statSync(outPath).size / 1024).toFixed(1);
  console.log(`Exported GLB: ${outPath} (${sizeKB} KB)`);
  console.log(`Animations (${animations.length}): ${animations.map((a) => `${a.name} (${a.duration}s)`).join(", ")}`);
} finally {
  if (fs.existsSync(tmpBundle)) fs.unlinkSync(tmpBundle);
}
