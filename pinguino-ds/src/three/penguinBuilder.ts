import * as THREE from "three";

export const PENGUIN_ANIMATIONS = [
  "Idle",
  "Wave",
  "Talk",
  "Type",
  "Celebrate",
  "Turnaround",
] as const;

export type PenguinAnimationName = (typeof PENGUIN_ANIMATIONS)[number];

export interface PenguinParts {
  root: THREE.Group;
  bodyGroup: THREE.Group;
  headGroup: THREE.Group;
  hatGroup: THREE.Group;
  eyesGroup: THREE.Group;
  leftEyelid: THREE.Mesh;
  rightEyelid: THREE.Mesh;
  beakGroup: THREE.Group;
  beakLowerPivot: THREE.Group;
  leftFlipperPivot: THREE.Group;
  rightFlipperPivot: THREE.Group;
  leftFootPivot: THREE.Group;
  rightFootPivot: THREE.Group;
  tabletGroup: THREE.Group;
  holoPixels: THREE.Mesh[];
  circuitRingGroup: THREE.Group;
}

export interface PenguinBuildResult {
  root: THREE.Group;
  animations: THREE.AnimationClip[];
  parts: PenguinParts;
}

export interface PenguinBuildOptions {
  tabletTexture?: THREE.Texture | null;
  includeRing?: boolean;
}

// ─────────────────────────────────────────────────────────────────────────────
// Torso profile helper (shared between Torso & conforming Belly to guarantee
// zero gap and zero z-fighting from every angle).
// ─────────────────────────────────────────────────────────────────────────────
const TORSO_Y_MIN = 0.06;
const TORSO_Y_MAX = 1.45;
const TORSO_Z_SCALE = 0.88;

const torsoProfileCurve = new THREE.SplineCurve([
  new THREE.Vector2(0.0, 0.06),
  new THREE.Vector2(0.36, 0.075),
  new THREE.Vector2(0.58, 0.16),
  new THREE.Vector2(0.71, 0.32),
  new THREE.Vector2(0.76, 0.54),
  new THREE.Vector2(0.71, 0.80),
  new THREE.Vector2(0.60, 1.04),
  new THREE.Vector2(0.485, 1.24),
  new THREE.Vector2(0.40, 1.38),
  new THREE.Vector2(0.0, 1.45),
]);

const TORSO_SAMPLES = torsoProfileCurve.getPoints(160);

function torsoRadiusAt(y: number): number {
  if (y <= TORSO_Y_MIN) return 0;
  if (y >= TORSO_Y_MAX) return 0;
  for (let i = 0; i < TORSO_SAMPLES.length - 1; i++) {
    const a = TORSO_SAMPLES[i];
    const b = TORSO_SAMPLES[i + 1];
    if (y >= a.y && y <= b.y) {
      const t = b.y === a.y ? 0 : (y - a.y) / (b.y - a.y);
      return THREE.MathUtils.lerp(a.x, b.x, t);
    }
  }
  return 0;
}

function torsoSurfacePoint(
  y: number,
  theta: number, // 0 = front (+Z), +PI/2 = +X, -PI/2 = -X, PI = back (-Z)
  radialOffset = 0,
): THREE.Vector3 {
  const r = Math.max(0, torsoRadiusAt(y) + radialOffset);
  const sinT = Math.sin(theta);
  const cosT = Math.cos(theta);
  const x = r * sinT;
  let z = r * cosT * TORSO_Z_SCALE;

  // Subtle plush tummy swell on the front half
  if (cosT > 0) {
    const ty = THREE.MathUtils.clamp((y - 0.12) / 1.12, 0, 1);
    const swell = 0.058 * Math.sin(ty * Math.PI) * Math.pow(cosT, 1.3);
    z += swell;
  }
  return new THREE.Vector3(x, y, z);
}

function createTorsoGeometry(): THREE.BufferGeometry {
  const segU = 64;
  const segV = 48;
  const positions: number[] = [];
  const uvs: number[] = [];
  const indices: number[] = [];

  for (let iv = 0; iv <= segV; iv++) {
    const v = iv / segV;
    const y = THREE.MathUtils.lerp(TORSO_Y_MIN, TORSO_Y_MAX, v);
    for (let iu = 0; iu <= segU; iu++) {
      const u = iu / segU;
      const theta = u * Math.PI * 2;
      const p = torsoSurfacePoint(y, theta, 0);
      positions.push(p.x, p.y, p.z);
      uvs.push(u, v);
    }
  }

  for (let iv = 0; iv < segV; iv++) {
    for (let iu = 0; iu < segU; iu++) {
      const a = iv * (segU + 1) + iu;
      const b = a + 1;
      const c = a + (segU + 1);
      const d = c + 1;
      indices.push(a, b, d);
      indices.push(a, d, c);
    }
  }

  const geo = new THREE.BufferGeometry();
  geo.setAttribute("position", new THREE.Float32BufferAttribute(positions, 3));
  geo.setAttribute("uv", new THREE.Float32BufferAttribute(uvs, 2));
  geo.setIndex(indices);
  geo.computeVertexNormals();
  return geo;
}

function createBellyGeometry(): THREE.BufferGeometry {
  const segU = 48;
  const segV = 44;
  const yMin = 0.13;
  const yMax = 1.24;

  const positions: number[] = [];
  const uvs: number[] = [];
  const indices: number[] = [];

  for (let iv = 0; iv <= segV; iv++) {
    const v = iv / segV;
    const y = THREE.MathUtils.lerp(yMin, yMax, v);
    const sinV = Math.sin(v * Math.PI);
    // Pear-shaped white belly: generous lower tummy, smoothly tapering to rounded arch under beak
    const taper = 0.44 + 0.62 * Math.pow(1 - v, 0.85);
    const thetaMax = 1.06 * Math.pow(Math.max(0, sinV), 0.42) * taper;

    for (let iu = 0; iu <= segU; iu++) {
      const uNorm = iu / segU;
      const u = uNorm * 2 - 1; // -1..1
      const theta = u * thetaMax;

      const interior = Math.max(0, 1 - u * u) * Math.max(0, sinV);
      // Perimeter tucks -0.011 cleanly inside torso; interior pillows softly +0.017
      const offset = -0.011 + 0.028 * Math.pow(interior, 0.34);

      const p = torsoSurfacePoint(y, theta, offset);
      positions.push(p.x, p.y, p.z);
      uvs.push(uNorm, v);
    }
  }

  for (let iv = 0; iv < segV; iv++) {
    for (let iu = 0; iu < segU; iu++) {
      const a = iv * (segU + 1) + iu;
      const b = a + 1;
      const c = a + (segU + 1);
      const d = c + 1;
      indices.push(a, b, d);
      indices.push(a, d, c);
    }
  }

  const geo = new THREE.BufferGeometry();
  geo.setAttribute("position", new THREE.Float32BufferAttribute(positions, 3));
  geo.setAttribute("uv", new THREE.Float32BufferAttribute(uvs, 2));
  geo.setIndex(indices);
  geo.computeVertexNormals();
  return geo;
}

function createHeadGeometry(): THREE.BufferGeometry {
  const curve = new THREE.SplineCurve([
    new THREE.Vector2(0.0, -0.14),
    new THREE.Vector2(0.38, -0.10),
    new THREE.Vector2(0.49, 0.02),
    new THREE.Vector2(0.50, 0.14),
    new THREE.Vector2(0.465, 0.28),
    new THREE.Vector2(0.38, 0.42),
    new THREE.Vector2(0.22, 0.505),
    new THREE.Vector2(0.0, 0.535),
  ]);
  const pts = curve.getPoints(36);
  const geo = new THREE.LatheGeometry(pts, 56);
  const pos = geo.attributes.position;
  for (let i = 0; i < pos.count; i++) {
    const x = pos.getX(i);
    const y = pos.getY(i);
    const z = pos.getZ(i) * 0.94;
    // Slight soft cheek roundness
    const cheek = Math.exp(-Math.pow((y - 0.1) / 0.18, 2));
    pos.setXYZ(i, x * (1 + 0.03 * cheek), y, z);
  }
  geo.computeVertexNormals();
  return geo;
}

function createBeakUpperGeometry(): THREE.BufferGeometry {
  // Sculpted Tux upper beak: rounded spade silhouette, peaked bridge between eyes,
  // warm smiling cheek corners, soft rounded front tip.
  const segU = 36;
  const segV = 24;
  const positions: number[] = [];
  const uvs: number[] = [];
  const indices: number[] = [];

  for (let iv = 0; iv <= segV; iv++) {
    const v = iv / segV; // 0 = base inside face, 1 = front tip
    const z = THREE.MathUtils.lerp(-0.04, 0.345, v);
    // Smooth wide-to-rounded-tip profile
    const widthProfile = Math.pow(Math.max(0, 1 - Math.pow(v, 1.85)), 0.46);
    const halfW = 0.272 * widthProfile;

    // Arch height peaks smoothly at back-center bridge, slopes cleanly to tip
    const topPeak =
      0.145 * Math.pow(1 - v, 0.78) +
      0.038 * Math.sin(v * Math.PI) -
      0.015 * Math.pow(v, 2.2);

    // Smile line (lower rim of upper beak): dips softly in front center, smiles UP at cheeks
    const smileBase = -0.022 + 0.036 * Math.pow(1 - v, 1.4);

    for (let iu = 0; iu <= segU; iu++) {
      const uNorm = iu / segU;
      const u = uNorm * 2 - 1; // -1..1 across left..right (0 = top center ridge)
      // Wrap around top dome (angle from -PI/2 to +PI/2) and slightly tucked underside
      const angle = u * Math.PI * 0.62;
      const x = halfW * Math.sin(angle);
      const dome = Math.max(-0.22, Math.cos(angle));
      // Smile curves up near |u| -> 1 at back/mid beak
      const cheekSmileLift = 0.028 * u * u * (1 - 0.55 * v);
      const y =
        smileBase +
        cheekSmileLift +
        (topPeak - smileBase) * Math.max(0, dome) -
        (dome < 0 ? -dome * 0.025 : 0);

      positions.push(x, y, z);
      uvs.push(uNorm, v);
    }
  }

  for (let iv = 0; iv < segV; iv++) {
    for (let iu = 0; iu < segU; iu++) {
      const a = iv * (segU + 1) + iu;
      const b = a + 1;
      const c = a + (segU + 1);
      const d = c + 1;
      indices.push(a, c, d);
      indices.push(a, d, b);
    }
  }

  const geo = new THREE.BufferGeometry();
  geo.setAttribute("position", new THREE.Float32BufferAttribute(positions, 3));
  geo.setAttribute("uv", new THREE.Float32BufferAttribute(uvs, 2));
  geo.setIndex(indices);
  geo.computeVertexNormals();
  return geo;
}

function createBeakLowerGeometry(): THREE.BufferGeometry {
  // Sculpted friendly lower beak tucked cleanly under the smiling upper beak
  const segU = 30;
  const segV = 18;
  const positions: number[] = [];
  const uvs: number[] = [];
  const indices: number[] = [];

  for (let iv = 0; iv <= segV; iv++) {
    const v = iv / segV; // 0 = jaw hinge, 1 = front tip
    const z = THREE.MathUtils.lerp(-0.02, 0.285, v);
    const widthProfile = Math.pow(Math.max(0, 1 - Math.pow(v, 1.85)), 0.50);
    const halfW = 0.212 * widthProfile;

    const rimY = -0.014 + 0.028 * Math.pow(1 - v, 1.4);
    const chinDepth = 0.088 * Math.pow(Math.max(0, 1 - v * 0.88), 0.55) * Math.sin(Math.min(1, v * 1.15 + 0.15) * Math.PI * 0.85);

    for (let iu = 0; iu <= segU; iu++) {
      const uNorm = iu / segU;
      const u = uNorm * 2 - 1;
      const angle = u * Math.PI * 0.55;
      const x = halfW * Math.sin(angle);
      const bowl = Math.max(0, Math.cos(angle));
      const cheekSmileLift = 0.026 * u * u * (1 - 0.5 * v);
      const y = rimY + cheekSmileLift - chinDepth * bowl;

      positions.push(x, y, z);
      uvs.push(uNorm, v);
    }
  }

  for (let iv = 0; iv < segV; iv++) {
    for (let iu = 0; iu < segU; iu++) {
      const a = iv * (segU + 1) + iu;
      const b = a + 1;
      const c = a + (segU + 1);
      const d = c + 1;
      // Flip winding so normals point outward (downward)
      indices.push(a, d, c);
      indices.push(a, b, d);
    }
  }

  const geo = new THREE.BufferGeometry();
  geo.setAttribute("position", new THREE.Float32BufferAttribute(positions, 3));
  geo.setAttribute("uv", new THREE.Float32BufferAttribute(uvs, 2));
  geo.setIndex(indices);
  geo.computeVertexNormals();
  return geo;
}

function createFedoraBrimGeometry(): THREE.BufferGeometry {
  // Seamless water-tight curved fedora brim with real thickness & rounded outer edge
  const segAngle = 72;
  const segLoop = 28; // Closed cross-section loop: inner-top -> outer rim -> inner-bottom
  const positions: number[] = [];
  const uvs: number[] = [];
  const indices: number[] = [];

  for (let ia = 0; ia <= segAngle; ia++) {
    const u = ia / segAngle;
    const angle = u * Math.PI * 2;
    const sinA = Math.sin(angle);
    const cosA = Math.cos(angle); // +1 = front (+Z)

    const rxInner = 0.42;
    const rzInner = 0.43;
    const rxOuter = 0.86;
    const rzOuter = 0.72;

    for (let il = 0; il <= segLoop; il++) {
      const v = il / segLoop;
      // Cross-section parameter phi around flattened ellipse (0 = outer rim, PI = inner edge)
      const phi = v * Math.PI * 2;
      const t = 0.5 + 0.5 * Math.cos(phi); // 1 at outer rim, 0 at inner edge
      const halfThick = 0.0175 * (0.72 + 0.28 * Math.sin(t * Math.PI));
      const yOffset = Math.sin(phi) * halfThick;

      const rx = THREE.MathUtils.lerp(rxInner, rxOuter, t);
      const rz = THREE.MathUtils.lerp(rzInner, rzOuter, t);

      // Characteristic red fedora brim arch from fotoPerfil.jpg:
      // Gently arches downward toward the outer edges, dipping slightly on the sides
      // while staying gracefully raised over the forehead so the eyes stay open and bright.
      const droop = -0.095 * Math.pow(t, 1.45);
      const sideDip = -0.036 * (sinA * sinA) * t;
      const frontLift = 0.022 * Math.max(0, cosA) * t;
      const backDip = -0.018 * Math.max(0, -cosA) * t;

      const x = rx * sinA;
      const z = rz * cosA;
      const y = droop + sideDip + frontLift + backDip + yOffset;

      positions.push(x, y, z);
      uvs.push(u, v);
    }
  }

  for (let ia = 0; ia < segAngle; ia++) {
    for (let il = 0; il < segLoop; il++) {
      const a = ia * (segLoop + 1) + il;
      const b = a + 1;
      const c = a + (segLoop + 1);
      const d = c + 1;
      indices.push(a, c, d);
      indices.push(a, d, b);
    }
  }

  const geo = new THREE.BufferGeometry();
  geo.setAttribute("position", new THREE.Float32BufferAttribute(positions, 3));
  geo.setAttribute("uv", new THREE.Float32BufferAttribute(uvs, 2));
  geo.setIndex(indices);
  geo.computeVertexNormals();
  return geo;
}

function crownRadiusAt(v: number, angle: number): { rx: number; rz: number } {
  // v in [0, 1] from base to top cap
  // Smooth tapered fedora crown wall rounding over the top
  const sinA = Math.sin(angle);
  const cosA = Math.cos(angle);

  let wallFactor: number;
  if (v < 0.78) {
    const tv = v / 0.78;
    wallFactor = THREE.MathUtils.lerp(1.0, 0.77, Math.pow(tv, 1.15));
  } else {
    const tv = (v - 0.78) / 0.22;
    wallFactor = 0.77 * Math.cos(tv * Math.PI * 0.5);
  }

  // Subtle squircle softening (slightly boxy-rounded fedora silhouette)
  const squircle = 1 + 0.035 * Math.pow(Math.sin(2 * angle), 2);
  let rx = 0.448 * wallFactor * squircle;
  let rz = 0.46 * wallFactor * squircle;

  // Classic front-side fedora pinches (gentle dimples on front-left & front-right upper wall)
  const pinchHeight = Math.exp(-Math.pow((v - 0.56) / 0.22, 2));
  const pinchFront = Math.max(0, cosA);
  const pinchSide = Math.exp(-Math.pow((Math.abs(sinA) - 0.68) / 0.26, 2));
  const pinch = 0.052 * pinchHeight * pinchFront * pinchSide;
  rx = Math.max(0, rx - pinch);
  rz = Math.max(0, rz - pinch * 0.5);

  return { rx, rz };
}

function createFedoraCrownGeometry(): THREE.BufferGeometry {
  const segAngle = 72;
  const segV = 36;
  const positions: number[] = [];
  const uvs: number[] = [];
  const indices: number[] = [];

  for (let iv = 0; iv <= segV; iv++) {
    const v = iv / segV;
    let baseY: number;
    if (v < 0.78) {
      baseY = THREE.MathUtils.lerp(-0.02, 0.40, v / 0.78);
    } else {
      const tv = (v - 0.78) / 0.22;
      baseY = 0.40 + 0.085 * Math.sin(tv * Math.PI * 0.5);
    }

    for (let ia = 0; ia <= segAngle; ia++) {
      const u = ia / segAngle;
      const angle = u * Math.PI * 2;
      const { rx, rz } = crownRadiusAt(v, angle);
      const x = rx * Math.sin(angle);
      const z = rz * Math.cos(angle);

      // Classic longitudinal top center crease (dent running front-to-back)
      const topWeight = THREE.MathUtils.smoothstep(v, 0.70, 0.94);
      const centerDent = -0.058 * Math.exp(-Math.pow(x / 0.145, 2)) * topWeight;
      const y = baseY + centerDent;

      positions.push(x, y, z);
      uvs.push(u, v);
    }
  }

  for (let iv = 0; iv < segV; iv++) {
    for (let ia = 0; ia < segAngle; ia++) {
      const a = iv * (segAngle + 1) + ia;
      const b = a + 1;
      const c = a + (segAngle + 1);
      const d = c + 1;
      indices.push(a, b, d);
      indices.push(a, d, c);
    }
  }

  const geo = new THREE.BufferGeometry();
  geo.setAttribute("position", new THREE.Float32BufferAttribute(positions, 3));
  geo.setAttribute("uv", new THREE.Float32BufferAttribute(uvs, 2));
  geo.setIndex(indices);
  geo.computeVertexNormals();
  return geo;
}

function createFedoraBandGeometry(): THREE.BufferGeometry {
  // Crisp black ribbon wrapping cleanly around the base of the fedora crown
  const segAngle = 72;
  const segV = 12;
  const vMin = 0.03;
  const vMax = 0.27;
  const positions: number[] = [];
  const uvs: number[] = [];
  const indices: number[] = [];

  for (let iv = 0; iv <= segV; iv++) {
    const t = iv / segV;
    const v = THREE.MathUtils.lerp(vMin, vMax, t);
    const y = THREE.MathUtils.lerp(-0.02, 0.40, v / 0.78);
    // Softly beveled lip at top & bottom of ribbon
    const lip = Math.sin(t * Math.PI);
    const offset = 0.004 + 0.011 * Math.pow(Math.max(0, lip), 0.35);

    for (let ia = 0; ia <= segAngle; ia++) {
      const u = ia / segAngle;
      const angle = u * Math.PI * 2;
      const { rx, rz } = crownRadiusAt(v, angle);
      const x = (rx + offset) * Math.sin(angle);
      const z = (rz + offset) * Math.cos(angle);
      positions.push(x, y, z);
      uvs.push(u, t);
    }
  }

  for (let iv = 0; iv < segV; iv++) {
    for (let ia = 0; ia < segAngle; ia++) {
      const a = iv * (segAngle + 1) + ia;
      const b = a + 1;
      const c = a + (segAngle + 1);
      const d = c + 1;
      indices.push(a, b, d);
      indices.push(a, d, c);
    }
  }

  const geo = new THREE.BufferGeometry();
  geo.setAttribute("position", new THREE.Float32BufferAttribute(positions, 3));
  geo.setAttribute("uv", new THREE.Float32BufferAttribute(uvs, 2));
  geo.setIndex(indices);
  geo.computeVertexNormals();
  return geo;
}

function createFlipperGeometry(side: -1 | 1): THREE.BufferGeometry {
  // Organic smooth teardrop penguin wing starting at shoulder pivot (0,0,0),
  // curving downward, forward (+Z), and gently inward to hold the tablet.
  const segLen = 28;
  const segRing = 28;
  const positions: number[] = [];
  const uvs: number[] = [];
  const indices: number[] = [];

  // Spine curve in local shoulder space: smoothly arcs down, slightly out, and forward to hold the tablet edges
  const spine = new THREE.CatmullRomCurve3([
    new THREE.Vector3(0, 0, 0),
    new THREE.Vector3(side * 0.13, -0.14, 0.14),
    new THREE.Vector3(side * 0.10, -0.25, 0.36),
    new THREE.Vector3(-side * 0.04, -0.27, 0.58),
    new THREE.Vector3(-side * 0.17, -0.25, 0.69),
  ]);

  const frames = spine.computeFrenetFrames(segLen, false);

  for (let i = 0; i <= segLen; i++) {
    const t = i / segLen;
    const center = spine.getPoint(t);
    const tangent = frames.tangents[i];
    const normal = frames.normals[i];
    const binormal = frames.binormals[i];

    // Smooth teardrop cross-section: chunky at shoulder, wide flat paddle in mid, softly rounded tip
    const endCap = Math.sin(Math.pow(t, 0.72) * Math.PI);
    const shoulderBlend = Math.sqrt(Math.min(1, t * 7 + 0.04));
    const widthA = 0.155 * (0.45 + 0.55 * endCap) * shoulderBlend * (1 - 0.18 * t);
    const thickB = 0.088 * (0.35 + 0.65 * endCap) * shoulderBlend * (1 - 0.25 * t);

    // Build stable orthonormal basis with "up" roughly aligned to world Y so flipper stays naturally flattened
    const worldUp = new THREE.Vector3(0, 1, 0);
    const sideVec = new THREE.Vector3().crossVectors(tangent, worldUp);
    if (sideVec.lengthSq() < 1e-4) sideVec.copy(normal);
    else sideVec.normalize();
    const upVec = new THREE.Vector3().crossVectors(sideVec, tangent).normalize();
    void binormal;

    for (let j = 0; j <= segRing; j++) {
      const u = j / segRing;
      const phi = u * Math.PI * 2;
      const localUp = Math.cos(phi) * widthA;
      const localSide = Math.sin(phi) * thickB;

      const px = center.x + upVec.x * localUp + sideVec.x * localSide;
      const py = center.y + upVec.y * localUp + sideVec.y * localSide;
      const pz = center.z + upVec.z * localUp + sideVec.z * localSide;

      positions.push(px, py, pz);
      uvs.push(u, t);
    }
  }

  for (let i = 0; i < segLen; i++) {
    for (let j = 0; j < segRing; j++) {
      const a = i * (segRing + 1) + j;
      const b = a + 1;
      const c = a + (segRing + 1);
      const d = c + 1;
      // Outward-facing normals (counter-clockwise from outside the flipper)
      indices.push(a, d, c);
      indices.push(a, b, d);
    }
  }

  const geo = new THREE.BufferGeometry();
  geo.setAttribute("position", new THREE.Float32BufferAttribute(positions, 3));
  geo.setAttribute("uv", new THREE.Float32BufferAttribute(uvs, 2));
  geo.setIndex(indices);
  geo.computeVertexNormals();
  return geo;
}

function createWebbedFootGeometry(): THREE.BufferGeometry {
  // Chunky, expressive 3-toed webbed Tux foot with smooth organic bevels and top dome!
  // Shape lies in XY (x = width, y = heel-to-toes forward), then rotated so +Y maps to +Z.
  const s = new THREE.Shape();
  // Start at heel center
  s.moveTo(0, -0.10);
  // Right outer edge up to right toe
  s.bezierCurveTo(0.14, -0.10, 0.22, 0.06, 0.24, 0.24);
  // Right toe tip
  s.bezierCurveTo(0.25, 0.34, 0.16, 0.39, 0.10, 0.35);
  // Webbing valley between right & middle toe
  s.bezierCurveTo(0.08, 0.32, 0.07, 0.34, 0.06, 0.39);
  // Middle toe tip (longest, plumpest)
  s.bezierCurveTo(0.05, 0.46, -0.05, 0.46, -0.06, 0.39);
  // Webbing valley between middle & left toe
  s.bezierCurveTo(-0.07, 0.34, -0.08, 0.32, -0.10, 0.35);
  // Left toe tip
  s.bezierCurveTo(-0.16, 0.39, -0.25, 0.34, -0.24, 0.24);
  // Left outer edge back to heel
  s.bezierCurveTo(-0.22, 0.06, -0.14, -0.10, 0, -0.10);

  const geo = new THREE.ExtrudeGeometry(s, {
    depth: 0.06,
    bevelEnabled: true,
    bevelThickness: 0.048,
    bevelSize: 0.038,
    bevelSegments: 8,
    curveSegments: 24,
  });

  // Rotate so foot lies flat in XZ (toes pointing +Z, thickness along +Y)
  geo.rotateX(Math.PI / 2);

  // Softly puff top instep & keep sole smoothly rounded
  const pos = geo.attributes.position;
  for (let i = 0; i < pos.count; i++) {
    const x = pos.getX(i);
    let y = pos.getY(i);
    const z = pos.getZ(i);
    // Arch instep near the ankle/mid-foot on top vertices
    if (y > -0.03) {
      const arch = Math.exp(-Math.pow((z - 0.10) / 0.20, 2) - Math.pow(x / 0.22, 2));
      y += 0.042 * arch;
    }
    pos.setXYZ(i, x, y + 0.055, z);
  }
  geo.computeVertexNormals();
  return geo;
}

function createRoundedRectShape(w: number, h: number, r: number): THREE.Shape {
  const hw = w / 2;
  const hh = h / 2;
  const shape = new THREE.Shape();
  shape.moveTo(-hw + r, -hh);
  shape.lineTo(hw - r, -hh);
  shape.quadraticCurveTo(hw, -hh, hw, -hh + r);
  shape.lineTo(hw, hh - r);
  shape.quadraticCurveTo(hw, hh, hw - r, hh);
  shape.lineTo(-hw + r, hh);
  shape.quadraticCurveTo(-hw, hh, -hw, hh - r);
  shape.lineTo(-hw, -hh + r);
  shape.quadraticCurveTo(-hw, -hh, -hw + r, -hh);
  return shape;
}

function createCircuitRingGroup(
  matCyanGlow: THREE.Material,
  matCyanSoft: THREE.Material,
): THREE.Group {
  const group = new THREE.Group();
  group.name = "CircuitRingGroup";
  group.position.set(0, 1.08, -0.14);

  // Main bright neon cyan outer ring
  const mainRing = new THREE.Mesh(new THREE.TorusGeometry(1.48, 0.032, 20, 96), matCyanGlow);
  mainRing.name = "CircuitRingMain";
  group.add(mainRing);

  // Inner subtle concentric halo ring
  const innerRing = new THREE.Mesh(new THREE.TorusGeometry(1.37, 0.012, 14, 96), matCyanSoft);
  innerRing.name = "CircuitRingInner";
  group.add(innerRing);

  // Stylized PCB circuit traces and circular nodes branching inward along left/right/top/bottom
  const traceSpecs: Array<{ angle: number; len: number; bendDir: number; bendLen: number }> = [
    { angle: 0.28, len: 0.22, bendDir: 1, bendLen: 0.16 },
    { angle: 0.72, len: 0.18, bendDir: -1, bendLen: 0.14 },
    { angle: 1.24, len: 0.24, bendDir: 1, bendLen: 0.12 },
    { angle: 1.88, len: 0.20, bendDir: -1, bendLen: 0.15 },
    { angle: 2.38, len: 0.22, bendDir: 1, bendLen: 0.16 },
    { angle: 2.84, len: 0.18, bendDir: -1, bendLen: 0.13 },
    { angle: 3.42, len: 0.23, bendDir: 1, bendLen: 0.16 },
    { angle: 3.92, len: 0.18, bendDir: -1, bendLen: 0.14 },
    { angle: 4.52, len: 0.22, bendDir: 1, bendLen: 0.14 },
    { angle: 5.10, len: 0.20, bendDir: -1, bendLen: 0.16 },
    { angle: 5.65, len: 0.24, bendDir: 1, bendLen: 0.15 },
    { angle: 6.02, len: 0.17, bendDir: -1, bendLen: 0.12 },
  ];

  const nodeGeo = new THREE.SphereGeometry(0.026, 12, 12);

  traceSpecs.forEach((spec, idx) => {
    const r0 = 1.37;
    const p0 = new THREE.Vector3(Math.cos(spec.angle) * r0, Math.sin(spec.angle) * r0, 0);
    const r1 = r0 - spec.len;
    const p1 = new THREE.Vector3(Math.cos(spec.angle) * r1, Math.sin(spec.angle) * r1, 0);
    const tangentAngle = spec.angle + spec.bendDir * 0.48;
    const p2 = p1.clone().add(
      new THREE.Vector3(
        -Math.sin(tangentAngle) * spec.bendLen * spec.bendDir,
        Math.cos(tangentAngle) * spec.bendLen * spec.bendDir,
        0,
      ),
    );

    const path = new THREE.CurvePath<THREE.Vector3>();
    path.add(new THREE.LineCurve3(p0, p1));
    path.add(new THREE.LineCurve3(p1, p2));

    const traceMesh = new THREE.Mesh(
      new THREE.TubeGeometry(path, 12, 0.0085, 8, false),
      matCyanSoft,
    );
    traceMesh.name = `CircuitTrace_${idx}`;
    group.add(traceMesh);

    const pad = new THREE.Mesh(nodeGeo, matCyanGlow);
    pad.position.copy(p2);
    pad.name = `CircuitNode_${idx}`;
    group.add(pad);
  });

  return group;
}

// ─────────────────────────────────────────────────────────────────────────────
// Keyframe Animation Clip Builders (smooth looping glTF-compatible clips!)
// ─────────────────────────────────────────────────────────────────────────────
function eulerTrack(
  nodeName: string,
  times: number[],
  eulers: Array<[number, number, number]>,
): THREE.QuaternionKeyframeTrack {
  const values: number[] = [];
  const q = new THREE.Quaternion();
  const e = new THREE.Euler(0, 0, 0, "XYZ");
  for (const [rx, ry, rz] of eulers) {
    e.set(rx, ry, rz, "XYZ");
    q.setFromEuler(e);
    values.push(q.x, q.y, q.z, q.w);
  }
  return new THREE.QuaternionKeyframeTrack(`${nodeName}.quaternion`, times, values);
}

function vectorTrack(
  nodeName: string,
  prop: "position" | "scale",
  times: number[],
  vecs: Array<[number, number, number]>,
): THREE.VectorKeyframeTrack {
  const values: number[] = [];
  for (const [x, y, z] of vecs) {
    values.push(x, y, z);
  }
  return new THREE.VectorKeyframeTrack(`${nodeName}.${prop}`, times, values);
}

function sampleClip(
  duration: number,
  fps: number,
  fn: (t: number, phase: number) => void,
): { times: number[]; phases: number[] } {
  const steps = Math.round(duration * fps);
  const times: number[] = [];
  const phases: number[] = [];
  for (let i = 0; i <= steps; i++) {
    const t = (i / steps) * duration;
    const phase = (i / steps) * Math.PI * 2;
    times.push(t);
    phases.push(phase);
    fn(t, phase);
  }
  return { times, phases };
}

function blinkScaleY(t: number, blinkAt: number): number {
  const dt = Math.abs(t - blinkAt);
  if (dt > 0.14) return 0.01; // open (tucked invisibly at top of eye)
  const k = Math.cos((dt / 0.14) * Math.PI * 0.5);
  return 0.01 + 1.04 * k * k; // closes smoothly down across eye
}

function buildAnimations(parts: PenguinParts): THREE.AnimationClip[] {
  const clips: THREE.AnimationClip[] = [];
  const baseBodyY = parts.bodyGroup.position.y;
  const baseHeadPos = parts.headGroup.position.clone();
  const baseHatPos = parts.hatGroup.position.clone();
  const baseTabletPos = parts.tabletGroup.position.clone();
  const baseTabletRotX = parts.tabletGroup.rotation.x;
  const leftFootBaseRot = parts.leftFootPivot.rotation.clone();
  const rightFootBaseRot = parts.rightFootPivot.rotation.clone();
  const pixelBasePositions = parts.holoPixels.map((m) => m.position.clone());

  // ── 1. IDLE (4.0s seamless loop) ──────────────────────────────────────────
  {
    const dur = 4.0;
    const fps = 30;
    const bodyPos: Array<[number, number, number]> = [];
    const bodyScale: Array<[number, number, number]> = [];
    const headRot: Array<[number, number, number]> = [];
    const hatRot: Array<[number, number, number]> = [];
    const lFlipRot: Array<[number, number, number]> = [];
    const rFlipRot: Array<[number, number, number]> = [];
    const lLidScale: Array<[number, number, number]> = [];
    const rLidScale: Array<[number, number, number]> = [];
    const tabPos: Array<[number, number, number]> = [];
    const ringRot: Array<[number, number, number]> = [];
    const pixPos: Array<Array<[number, number, number]>> = parts.holoPixels.map(() => []);

    const { times } = sampleClip(dur, fps, (t, p) => {
      const breath = Math.sin(p);
      const sway = Math.sin(p * 0.5);
      bodyPos.push([0, baseBodyY + 0.018 * breath, 0]);
      bodyScale.push([1 - 0.012 * breath, 1 + 0.018 * breath, 1 - 0.01 * breath]);
      headRot.push([0.04 * Math.sin(p - 0.5), 0.11 * Math.sin(p), 0.045 * Math.cos(p)]);
      hatRot.push([0.02 * Math.sin(p - 0.8), 0, -0.04 + 0.03 * Math.cos(p - 0.5)]);
      lFlipRot.push([0.04 * Math.sin(p), 0, 0.03 * Math.sin(p)]);
      rFlipRot.push([0.04 * Math.sin(p + 0.4), 0, -0.03 * Math.sin(p + 0.4)]);
      const b = blinkScaleY(t, 2.2);
      lLidScale.push([1, b, 1]);
      rLidScale.push([1, b, 1]);
      tabPos.push([baseTabletPos.x, baseTabletPos.y + 0.02 * Math.sin(p + 0.6), baseTabletPos.z]);
      ringRot.push([0, 0, 0.08 * sway]);
      parts.holoPixels.forEach((_, idx) => {
        const bp = pixelBasePositions[idx];
        const phase = p + idx * 0.9;
        pixPos[idx].push([bp.x, bp.y + 0.04 * Math.sin(phase), bp.z]);
      });
    });

    const tracks: THREE.KeyframeTrack[] = [
      vectorTrack("BodyGroup", "position", times, bodyPos),
      vectorTrack("BodyGroup", "scale", times, bodyScale),
      eulerTrack("HeadGroup", times, headRot),
      eulerTrack("HatGroup", times, hatRot),
      eulerTrack("LeftFlipperPivot", times, lFlipRot),
      eulerTrack("RightFlipperPivot", times, rFlipRot),
      vectorTrack("LeftEyelid", "scale", times, lLidScale),
      vectorTrack("RightEyelid", "scale", times, rLidScale),
      vectorTrack("TabletGroup", "position", times, tabPos),
      eulerTrack("CircuitRingGroup", times, ringRot),
      ...parts.holoPixels.map((m, idx) => vectorTrack(m.name, "position", times, pixPos[idx])),
    ];
    clips.push(new THREE.AnimationClip("Idle", dur, tracks));
  }

  // ── 2. WAVE (3.0s cheerful greeting loop) ─────────────────────────────────
  {
    const dur = 3.0;
    const fps = 30;
    const bodyPos: Array<[number, number, number]> = [];
    const bodyRot: Array<[number, number, number]> = [];
    const headRot: Array<[number, number, number]> = [];
    const hatPos: Array<[number, number, number]> = [];
    const hatRot: Array<[number, number, number]> = [];
    const rFlipRot: Array<[number, number, number]> = [];
    const lFlipRot: Array<[number, number, number]> = [];
    const lLidScale: Array<[number, number, number]> = [];
    const rLidScale: Array<[number, number, number]> = [];
    const beakRot: Array<[number, number, number]> = [];

    const { times } = sampleClip(dur, fps, (t, p) => {
      // Smooth envelope to raise right flipper, wave 3 times, then lower smoothly
      const env = Math.pow(Math.sin(p * 0.5), 0.7);
      const waveOsc = Math.sin(p * 4) * env;

      bodyPos.push([0, baseBodyY + 0.03 * Math.sin(p * 2), 0]);
      bodyRot.push([0, -0.08 * env, -0.05 * env]);
      headRot.push([-0.06 * env, 0.14 * env, 0.11 * env + 0.04 * waveOsc]);
      hatPos.push([baseHatPos.x, baseHatPos.y + 0.03 * Math.abs(Math.sin(p * 2)) * env, baseHatPos.z]);
      hatRot.push([-0.04 * env, 0, -0.08 * env + 0.05 * waveOsc]);

      // Right flipper raises high out and up, waving enthusiastically
      rFlipRot.push([-1.05 * env, -0.25 * env, 1.85 * env + 0.36 * waveOsc]);
      // Left flipper steadies the tablet
      lFlipRot.push([0.08 * env, 0, 0.05 * env]);

      // Happy open smile while waving
      beakRot.push([0.16 * env, 0, 0]);
      const b = blinkScaleY(t, 1.5);
      lLidScale.push([1, b, 1]);
      rLidScale.push([1, b, 1]);
    });

    clips.push(
      new THREE.AnimationClip("Wave", dur, [
        vectorTrack("BodyGroup", "position", times, bodyPos),
        eulerTrack("BodyGroup", times, bodyRot),
        eulerTrack("HeadGroup", times, headRot),
        vectorTrack("HatGroup", "position", times, hatPos),
        eulerTrack("HatGroup", times, hatRot),
        eulerTrack("RightFlipperPivot", times, rFlipRot),
        eulerTrack("LeftFlipperPivot", times, lFlipRot),
        eulerTrack("BeakLowerPivot", times, beakRot),
        vectorTrack("LeftEyelid", "scale", times, lLidScale),
        vectorTrack("RightEyelid", "scale", times, rLidScale),
      ]),
    );
  }

  // ── 3. TALK (3.0s expressive explainer narration loop) ────────────────────
  {
    const dur = 3.0;
    const fps = 30;
    const bodyPos: Array<[number, number, number]> = [];
    const headRot: Array<[number, number, number]> = [];
    const hatRot: Array<[number, number, number]> = [];
    const beakRot: Array<[number, number, number]> = [];
    const lFlipRot: Array<[number, number, number]> = [];
    const rFlipRot: Array<[number, number, number]> = [];
    const lLidScale: Array<[number, number, number]> = [];
    const rLidScale: Array<[number, number, number]> = [];

    const { times } = sampleClip(dur, fps, (t, p) => {
      // Natural multi-syllable speech cadence
      const speechRaw =
        0.5 +
        0.35 * Math.sin(p * 6) +
        0.25 * Math.sin(p * 11 + 0.8) -
        0.2 * Math.cos(p * 3);
      const jawOpen = THREE.MathUtils.clamp(speechRaw, 0, 1) * 0.34;

      bodyPos.push([0, baseBodyY + 0.022 * Math.sin(p * 2), 0]);
      headRot.push([
        0.06 * Math.sin(p * 2) - 0.04 * jawOpen,
        0.14 * Math.sin(p),
        0.07 * Math.sin(p * 2 + 0.6),
      ]);
      hatRot.push([0.04 * Math.sin(p * 2 - 0.4), 0, -0.04 + 0.04 * Math.sin(p * 2)]);
      beakRot.push([jawOpen, 0, 0]);
      lFlipRot.push([-0.14 * Math.max(0, Math.sin(p * 2)), 0, -0.18 * Math.max(0, Math.sin(p * 2))]);
      rFlipRot.push([-0.16 * Math.max(0, Math.sin(p * 2 + 1.2)), 0, 0.22 * Math.max(0, Math.sin(p * 2 + 1.2))]);
      const b = blinkScaleY(t, 1.9);
      lLidScale.push([1, b, 1]);
      rLidScale.push([1, b, 1]);
    });

    clips.push(
      new THREE.AnimationClip("Talk", dur, [
        vectorTrack("BodyGroup", "position", times, bodyPos),
        eulerTrack("HeadGroup", times, headRot),
        eulerTrack("HatGroup", times, hatRot),
        eulerTrack("BeakLowerPivot", times, beakRot),
        eulerTrack("LeftFlipperPivot", times, lFlipRot),
        eulerTrack("RightFlipperPivot", times, rFlipRot),
        vectorTrack("LeftEyelid", "scale", times, lLidScale),
        vectorTrack("RightEyelid", "scale", times, rLidScale),
      ]),
    );
  }

  // ── 4. TYPE (3.0s focused coding on holographic tablet) ───────────────────
  {
    const dur = 3.0;
    const fps = 30;
    const bodyPos: Array<[number, number, number]> = [];
    const headRot: Array<[number, number, number]> = [];
    const lFlipRot: Array<[number, number, number]> = [];
    const rFlipRot: Array<[number, number, number]> = [];
    const tabRot: Array<[number, number, number]> = [];
    const pixPos: Array<Array<[number, number, number]>> = parts.holoPixels.map(() => []);
    const lLidScale: Array<[number, number, number]> = [];
    const rLidScale: Array<[number, number, number]> = [];

    const { times } = sampleClip(dur, fps, (t, p) => {
      bodyPos.push([0, baseBodyY + 0.012 * Math.sin(p * 2), 0]);
      // Looks down focused at tablet, scanning lines of code left-to-right
      headRot.push([0.16 + 0.03 * Math.sin(p * 4), 0.10 * Math.sin(p * 2), 0.03 * Math.cos(p * 2)]);
      // Alternating flipper taps on the holographic tablet
      const tapL = Math.max(0, Math.sin(p * 8)) * 0.16;
      const tapR = Math.max(0, Math.sin(p * 8 + Math.PI)) * 0.16;
      lFlipRot.push([-0.10 + tapL, 0.08, -0.05]);
      rFlipRot.push([-0.10 + tapR, -0.08, 0.05]);
      tabRot.push([baseTabletRotX + 0.025 * Math.sin(p * 8), 0, 0.015 * Math.sin(p * 4)]);
      parts.holoPixels.forEach((_, idx) => {
        const bp = pixelBasePositions[idx];
        const lift = ((t / dur + idx * 0.17) % 1) * 0.14;
        pixPos[idx].push([bp.x, bp.y + Math.sin(lift * Math.PI * 5) * 0.04 + 0.04 * Math.sin(p * 2 + idx), bp.z]);
      });
      const b = blinkScaleY(t, 2.4);
      lLidScale.push([1, b, 1]);
      rLidScale.push([1, b, 1]);
    });

    clips.push(
      new THREE.AnimationClip("Type", dur, [
        vectorTrack("BodyGroup", "position", times, bodyPos),
        eulerTrack("HeadGroup", times, headRot),
        eulerTrack("LeftFlipperPivot", times, lFlipRot),
        eulerTrack("RightFlipperPivot", times, rFlipRot),
        eulerTrack("TabletGroup", times, tabRot),
        vectorTrack("LeftEyelid", "scale", times, lLidScale),
        vectorTrack("RightEyelid", "scale", times, rLidScale),
        ...parts.holoPixels.map((m, idx) => vectorTrack(m.name, "position", times, pixPos[idx])),
      ]),
    );
  }

  // ── 5. CELEBRATE (2.4s joyful hop + hat pop + flippers up!) ───────────────
  {
    const dur = 2.4;
    const fps = 30;
    const bodyPos: Array<[number, number, number]> = [];
    const bodyScale: Array<[number, number, number]> = [];
    const headPos: Array<[number, number, number]> = [];
    const headRot: Array<[number, number, number]> = [];
    const hatPos: Array<[number, number, number]> = [];
    const hatRot: Array<[number, number, number]> = [];
    const lFlipRot: Array<[number, number, number]> = [];
    const rFlipRot: Array<[number, number, number]> = [];
    const lFootRot: Array<[number, number, number]> = [];
    const rFootRot: Array<[number, number, number]> = [];
    const beakRot: Array<[number, number, number]> = [];

    const { times } = sampleClip(dur, fps, (_t, p) => {
      // Two bouncy hops per cycle
      const hop = Math.max(0, Math.sin(p * 2));
      const hopHeight = 0.24 * Math.pow(hop, 0.85);
      const squash = hop > 0.05 ? 1 + 0.07 * hop : 1 - 0.06 * Math.abs(Math.sin(p * 2));

      bodyPos.push([0, baseBodyY + hopHeight, 0]);
      bodyScale.push([1 / Math.sqrt(squash), squash, 1 / Math.sqrt(squash)]);
      headPos.push([baseHeadPos.x, baseHeadPos.y, baseHeadPos.z]);
      headRot.push([-0.10 * hop, 0.12 * Math.sin(p), 0.09 * Math.sin(p * 2)]);
      // Hat pops slightly higher with secondary inertia lag!
      const hatLag = Math.max(0, Math.sin(p * 2 - 0.35));
      hatPos.push([baseHatPos.x, baseHatPos.y + 0.14 * hatLag, baseHatPos.z]);
      hatRot.push([-0.08 * hatLag, 0, -0.04 + 0.14 * Math.sin(p * 2 - 0.3)]);

      // Both flippers cheer upward
      lFlipRot.push([-0.45 * hop, 0.25 * hop, -1.35 * hop - 0.25]);
      rFlipRot.push([-0.45 * hop, -0.25 * hop, 1.35 * hop + 0.25]);

      // Happy feet wiggle
      lFootRot.push([leftFootBaseRot.x + 0.22 * Math.sin(p * 4), leftFootBaseRot.y, leftFootBaseRot.z]);
      rFootRot.push([rightFootBaseRot.x - 0.22 * Math.sin(p * 4), rightFootBaseRot.y, rightFootBaseRot.z]);
      beakRot.push([0.24 * hop, 0, 0]);
    });

    clips.push(
      new THREE.AnimationClip("Celebrate", dur, [
        vectorTrack("BodyGroup", "position", times, bodyPos),
        vectorTrack("BodyGroup", "scale", times, bodyScale),
        vectorTrack("HeadGroup", "position", times, headPos),
        eulerTrack("HeadGroup", times, headRot),
        vectorTrack("HatGroup", "position", times, hatPos),
        eulerTrack("HatGroup", times, hatRot),
        eulerTrack("LeftFlipperPivot", times, lFlipRot),
        eulerTrack("RightFlipperPivot", times, rFlipRot),
        eulerTrack("LeftFootPivot", times, lFootRot),
        eulerTrack("RightFootPivot", times, rFootRot),
        eulerTrack("BeakLowerPivot", times, beakRot),
      ]),
    );
  }

  // ── 6. TURNAROUND (6.0s smooth 360° studio showcase) ──────────────────────
  {
    const dur = 6.0;
    const fps = 30;
    const rootRot: Array<[number, number, number]> = [];
    const bodyPos: Array<[number, number, number]> = [];
    const headRot: Array<[number, number, number]> = [];

    const { times } = sampleClip(dur, fps, (_t, p) => {
      rootRot.push([0, p, 0]);
      bodyPos.push([0, baseBodyY + 0.02 * Math.sin(p * 2), 0]);
      headRot.push([0.03 * Math.sin(p * 2), 0, 0.03 * Math.cos(p * 2)]);
    });

    clips.push(
      new THREE.AnimationClip("Turnaround", dur, [
        eulerTrack("PenguinRoot", times, rootRot),
        vectorTrack("BodyGroup", "position", times, bodyPos),
        eulerTrack("HeadGroup", times, headRot),
      ]),
    );
  }

  return clips;
}

// ─────────────────────────────────────────────────────────────────────────────
// Main Builder
// ─────────────────────────────────────────────────────────────────────────────
export function buildPenguinModel(options: PenguinBuildOptions = {}): PenguinBuildResult {
  const { tabletTexture = null, includeRing = true } = options;

  const root = new THREE.Group();
  root.name = "PenguinRoot";

  // Brand-accurate PBR Materials (matching tokens.ts & fotoPerfil.jpg)
  const matBodyBlack = new THREE.MeshStandardMaterial({
    name: "PenguinBlack",
    color: new THREE.Color("#23272F"),
    roughness: 0.60,
    metalness: 0.03,
  });

  const matBellyWhite = new THREE.MeshStandardMaterial({
    name: "PenguinBellyWhite",
    color: new THREE.Color("#F5F7FA"),
    roughness: 0.56,
    metalness: 0.01,
  });

  const matEyeWhite = new THREE.MeshStandardMaterial({
    name: "EyeWhite",
    color: new THREE.Color("#FFFFFF"),
    roughness: 0.16,
    metalness: 0.0,
  });

  const matPupilBlack = new THREE.MeshStandardMaterial({
    name: "PupilBlack",
    color: new THREE.Color("#0B0E13"),
    roughness: 0.06,
    metalness: 0.05,
  });

  const matCatchlight = new THREE.MeshStandardMaterial({
    name: "EyeCatchlight",
    color: new THREE.Color("#FFFFFF"),
    emissive: new THREE.Color("#FFFFFF"),
    emissiveIntensity: 0.85,
    roughness: 0.0,
  });

  const matOrange = new THREE.MeshStandardMaterial({
    name: "TuxOrange",
    color: new THREE.Color("#F48F0C"),
    roughness: 0.42,
    metalness: 0.02,
  });

  const matOrangeLower = new THREE.MeshStandardMaterial({
    name: "TuxOrangeLower",
    color: new THREE.Color("#DA7406"),
    roughness: 0.46,
    metalness: 0.02,
  });

  const matMouthInner = new THREE.MeshStandardMaterial({
    name: "MouthInner",
    color: new THREE.Color("#4A1E08"),
    roughness: 0.85,
  });

  const matHatRed = new THREE.MeshStandardMaterial({
    name: "FedoraRed",
    color: new THREE.Color("#DF1F26"),
    roughness: 0.54,
    metalness: 0.03,
  });

  const matHatBand = new THREE.MeshStandardMaterial({
    name: "FedoraBand",
    color: new THREE.Color("#1D2128"),
    roughness: 0.62,
    metalness: 0.04,
  });

  const matTabletFrame = new THREE.MeshStandardMaterial({
    name: "TabletFrame",
    color: new THREE.Color("#BCCBD7"),
    roughness: 0.28,
    metalness: 0.48,
  });

  const matTabletBack = new THREE.MeshStandardMaterial({
    name: "TabletBack",
    color: new THREE.Color("#2A3848"),
    roughness: 0.40,
    metalness: 0.42,
  });

  const matTabletScreen = new THREE.MeshStandardMaterial({
    name: "TabletScreen",
    color: tabletTexture ? new THREE.Color("#88DCFF") : new THREE.Color("#0FB8F5"),
    map: tabletTexture ?? null,
    emissive: new THREE.Color("#10C2FF"),
    emissiveMap: tabletTexture ?? null,
    emissiveIntensity: tabletTexture ? 0.34 : 0.5,
    roughness: 0.28,
    metalness: 0.04,
  });

  const matCyanGlow = new THREE.MeshStandardMaterial({
    name: "NeonCyanGlow",
    color: new THREE.Color("#14D8FF"),
    emissive: new THREE.Color("#0ACFFF"),
    emissiveIntensity: 0.95,
    roughness: 0.18,
    metalness: 0.08,
  });

  const matCyanHolo = new THREE.MeshStandardMaterial({
    name: "HoloCyan",
    color: new THREE.Color("#2AE2FF"),
    emissive: new THREE.Color("#10D2FF"),
    emissiveIntensity: 0.85,
    transparent: true,
    opacity: 0.72,
    roughness: 0.12,
  });

  // ── BodyGroup (carries torso, belly, head, flippers, feet, tablet) ────────
  const bodyGroup = new THREE.Group();
  bodyGroup.name = "BodyGroup";
  root.add(bodyGroup);

  // 1. Torso
  const torso = new THREE.Mesh(createTorsoGeometry(), matBodyBlack);
  torso.name = "Torso";
  torso.castShadow = true;
  torso.receiveShadow = true;
  bodyGroup.add(torso);

  // 2. Conforming Plush White Belly
  const belly = new THREE.Mesh(createBellyGeometry(), matBellyWhite);
  belly.name = "Belly";
  belly.castShadow = true;
  belly.receiveShadow = true;
  bodyGroup.add(belly);

  // 3. Cute Softly-Rounded Stubby Penguin Tail
  const tailGeo = new THREE.SphereGeometry(0.16, 20, 16);
  tailGeo.scale(1.15, 0.72, 1.45);
  const tail = new THREE.Mesh(tailGeo, matBodyBlack);
  tail.name = "Tail";
  tail.position.set(0, 0.25, -0.58);
  tail.rotation.x = 0.28;
  tail.castShadow = true;
  bodyGroup.add(tail);

  // ── HeadGroup (pivoted smoothly at neck y = 1.25) ─────────────────────────
  const headGroup = new THREE.Group();
  headGroup.name = "HeadGroup";
  headGroup.position.set(0, 1.25, 0.01);
  bodyGroup.add(headGroup);

  const head = new THREE.Mesh(createHeadGeometry(), matBodyBlack);
  head.name = "Head";
  head.castShadow = true;
  head.receiveShadow = true;
  headGroup.add(head);

  // ── EyesGroup (iconic expressive vertical Tux eyes) ───────────────────────
  const eyesGroup = new THREE.Group();
  eyesGroup.name = "EyesGroup";
  headGroup.add(eyesGroup);

  const eyeWhiteGeo = new THREE.SphereGeometry(1, 28, 24);
  const pupilGeo = new THREE.SphereGeometry(1, 22, 20);
  const catchGeo = new THREE.SphereGeometry(1, 12, 12);
  // Pre-bake sclera dimensions & top-pivot into eyelid geometry so scale=[1, b, 1] animates cleanly!
  const eyelidGeo = new THREE.SphereGeometry(1.045, 24, 16, 0, Math.PI * 2, 0, Math.PI);
  eyelidGeo.scale(0.118, 0.166, 0.080);
  eyelidGeo.translate(0, -0.166, 0);

  const makeEye = (side: -1 | 1, label: "Left" | "Right"): THREE.Mesh => {
    const eyeContainer = new THREE.Group();
    eyeContainer.name = `${label}Eye`;
    eyeContainer.position.set(side * 0.132, 0.245, 0.382);
    eyeContainer.rotation.y = side * 0.22;
    eyeContainer.rotation.x = -0.05;
    eyesGroup.add(eyeContainer);

    // Tall white oval sclera
    const sclera = new THREE.Mesh(eyeWhiteGeo, matEyeWhite);
    sclera.name = `${label}Sclera`;
    sclera.scale.set(0.114, 0.162, 0.072);
    eyeContainer.add(sclera);

    // Large glossy black pupil (looking slightly inward & forward toward viewer/tablet)
    const pupil = new THREE.Mesh(pupilGeo, matPupilBlack);
    pupil.name = `${label}Pupil`;
    pupil.scale.set(0.066, 0.094, 0.048);
    pupil.position.set(-side * 0.012, -0.016, 0.036);
    eyeContainer.add(pupil);

    // Primary specular catchlight
    const catch1 = new THREE.Mesh(catchGeo, matCatchlight);
    catch1.name = `${label}CatchlightMain`;
    catch1.scale.set(0.023, 0.027, 0.016);
    catch1.position.set(-side * 0.012 + 0.022, 0.024, 0.074);
    eyeContainer.add(catch1);

    // Secondary tiny sparkle
    const catch2 = new THREE.Mesh(catchGeo, matCatchlight);
    catch2.name = `${label}CatchlightSub`;
    catch2.scale.set(0.011, 0.011, 0.010);
    catch2.position.set(-side * 0.012 - 0.022, -0.036, 0.076);
    eyeContainer.add(catch2);

    // Eyelid anchored at top of sclera (scale.y = 0.01 open -> 1.05 closed!)
    const eyelid = new THREE.Mesh(eyelidGeo, matBodyBlack);
    eyelid.name = `${label}Eyelid`;
    eyelid.position.set(0, 0.166, 0.002);
    eyelid.scale.set(1, 0.01, 1);
    eyeContainer.add(eyelid);

    return eyelid;
  };

  const leftEyelid = makeEye(-1, "Left");
  const rightEyelid = makeEye(1, "Right");

  // ── BeakGroup (Upper + articulated Lower jaw for talking!) ────────────────
  const beakGroup = new THREE.Group();
  beakGroup.name = "BeakGroup";
  beakGroup.position.set(0, 0.065, 0.39);
  headGroup.add(beakGroup);

  const beakUpper = new THREE.Mesh(createBeakUpperGeometry(), matOrange);
  beakUpper.name = "BeakUpper";
  beakUpper.castShadow = true;
  beakGroup.add(beakUpper);

  // Subtle inner mouth dark backing so talking opens cleanly
  const mouthInner = new THREE.Mesh(new THREE.SphereGeometry(0.15, 16, 12), matMouthInner);
  mouthInner.name = "MouthInner";
  mouthInner.scale.set(1.05, 0.36, 0.85);
  mouthInner.position.set(0, -0.008, 0.07);
  beakGroup.add(mouthInner);

  const beakLowerPivot = new THREE.Group();
  beakLowerPivot.name = "BeakLowerPivot";
  beakLowerPivot.position.set(0, -0.014, 0.0);
  beakGroup.add(beakLowerPivot);

  const beakLower = new THREE.Mesh(createBeakLowerGeometry(), matOrangeLower);
  beakLower.name = "BeakLower";
  beakLower.castShadow = true;
  beakLowerPivot.add(beakLower);

  // ── HatGroup (Iconic Red Fedora with Black Ribbon Band!) ──────────────────
  const hatGroup = new THREE.Group();
  hatGroup.name = "HatGroup";
  hatGroup.position.set(0, 0.45, -0.01);
  hatGroup.rotation.z = -0.04; // subtle stylish tilt matching fotoPerfil.jpg
  headGroup.add(hatGroup);

  const hatBrim = new THREE.Mesh(createFedoraBrimGeometry(), matHatRed);
  hatBrim.name = "HatBrim";
  hatBrim.castShadow = true;
  hatBrim.receiveShadow = true;
  hatGroup.add(hatBrim);

  const hatCrown = new THREE.Mesh(createFedoraCrownGeometry(), matHatRed);
  hatCrown.name = "HatCrown";
  hatCrown.castShadow = true;
  hatCrown.receiveShadow = true;
  hatGroup.add(hatCrown);

  const hatBand = new THREE.Mesh(createFedoraBandGeometry(), matHatBand);
  hatBand.name = "HatBand";
  hatBand.castShadow = true;
  hatGroup.add(hatBand);

  // ── Flippers (articulated at shoulders to hold tablet / wave / type!) ─────
  const leftFlipperPivot = new THREE.Group();
  leftFlipperPivot.name = "LeftFlipperPivot";
  leftFlipperPivot.position.set(-0.62, 0.90, 0.04);
  bodyGroup.add(leftFlipperPivot);

  const leftFlipper = new THREE.Mesh(createFlipperGeometry(-1), matBodyBlack);
  leftFlipper.name = "LeftFlipper";
  leftFlipper.castShadow = true;
  leftFlipper.receiveShadow = true;
  leftFlipperPivot.add(leftFlipper);

  const rightFlipperPivot = new THREE.Group();
  rightFlipperPivot.name = "RightFlipperPivot";
  rightFlipperPivot.position.set(0.62, 0.90, 0.04);
  bodyGroup.add(rightFlipperPivot);

  const rightFlipper = new THREE.Mesh(createFlipperGeometry(1), matBodyBlack);
  rightFlipper.name = "RightFlipper";
  rightFlipper.castShadow = true;
  rightFlipper.receiveShadow = true;
  rightFlipperPivot.add(rightFlipper);

  // ── Chunky Webbed Orange Feet (bold iconic Tux feet splayed while seated!) ─
  const footGeo = createWebbedFootGeometry();
  footGeo.scale(1.28, 1.24, 1.30);

  const leftFootPivot = new THREE.Group();
  leftFootPivot.name = "LeftFootPivot";
  leftFootPivot.position.set(-0.40, 0.16, 0.26);
  leftFootPivot.rotation.set(-0.70, -0.58, 0.14);
  bodyGroup.add(leftFootPivot);

  const leftFoot = new THREE.Mesh(footGeo, matOrange);
  leftFoot.name = "LeftFoot";
  leftFoot.castShadow = true;
  leftFoot.receiveShadow = true;
  leftFootPivot.add(leftFoot);

  const rightFootPivot = new THREE.Group();
  rightFootPivot.name = "RightFootPivot";
  rightFootPivot.position.set(0.40, 0.16, 0.26);
  rightFootPivot.rotation.set(-0.70, 0.58, -0.14);
  bodyGroup.add(rightFootPivot);

  const rightFoot = new THREE.Mesh(footGeo, matOrange);
  rightFoot.name = "RightFoot";
  rightFoot.castShadow = true;
  rightFoot.receiveShadow = true;
  rightFootPivot.add(rightFoot);

  // ── Glowing Holographic Code Tablet ───────────────────────────────────────
  const tabletGroup = new THREE.Group();
  tabletGroup.name = "TabletGroup";
  tabletGroup.position.set(0, 0.65, 0.72);
  tabletGroup.rotation.set(-0.22, 0.04, 0.02);
  bodyGroup.add(tabletGroup);

  // Silver metallic chassis with smooth rounded bevel
  const frameShape = createRoundedRectShape(0.76, 0.50, 0.048);
  const frameGeo = new THREE.ExtrudeGeometry(frameShape, {
    depth: 0.028,
    bevelEnabled: true,
    bevelThickness: 0.010,
    bevelSize: 0.010,
    bevelSegments: 4,
    curveSegments: 16,
  });
  frameGeo.translate(0, 0, -0.014);
  const tabletFrame = new THREE.Mesh(frameGeo, matTabletFrame);
  tabletFrame.name = "TabletFrame";
  tabletFrame.castShadow = true;
  tabletGroup.add(tabletFrame);

  // Dark brushed aluminum back plate inset
  const backPlate = new THREE.Mesh(new THREE.PlaneGeometry(0.68, 0.42), matTabletBack);
  backPlate.name = "TabletBackPlate";
  backPlate.position.set(0, 0, -0.025);
  backPlate.rotation.y = Math.PI;
  tabletGroup.add(backPlate);

  // Glowing code display screen (native glTF top-left UV origin so flipY=false works everywhere)
  const screenGeo = new THREE.PlaneGeometry(0.68, 0.43);
  const screenUv = screenGeo.attributes.uv;
  for (let i = 0; i < screenUv.count; i++) {
    screenUv.setY(i, 1 - screenUv.getY(i));
  }
  const tabletScreen = new THREE.Mesh(screenGeo, matTabletScreen);
  tabletScreen.name = "TabletScreen";
  tabletScreen.position.set(0, 0, 0.026);
  tabletGroup.add(tabletScreen);

  // Holographic cyan projection frame hovering slightly in front of tablet
  const holoFrameGroup = new THREE.Group();
  holoFrameGroup.name = "HoloFrame";
  holoFrameGroup.position.set(0, 0, 0.056);
  const barThick = 0.008;
  const hw = 0.41;
  const hh = 0.28;
  const topBar = new THREE.Mesh(new THREE.BoxGeometry(hw * 2, barThick, barThick), matCyanHolo);
  topBar.position.y = hh;
  const botBar = new THREE.Mesh(new THREE.BoxGeometry(hw * 2, barThick, barThick), matCyanHolo);
  botBar.position.y = -hh;
  const leftBar = new THREE.Mesh(new THREE.BoxGeometry(barThick, hh * 2, barThick), matCyanHolo);
  leftBar.position.x = -hw;
  const rightBar = new THREE.Mesh(new THREE.BoxGeometry(barThick, hh * 2, barThick), matCyanHolo);
  rightBar.position.x = hw;
  holoFrameGroup.add(topBar, botBar, leftBar, rightBar);
  tabletGroup.add(holoFrameGroup);

  // Floating holographic digital pixels rising above the tablet (matching fotoPerfil.jpg!)
  const holoPixelsGroup = new THREE.Group();
  holoPixelsGroup.name = "HoloParticles";
  tabletGroup.add(holoPixelsGroup);

  const pixelSpecs: Array<[number, number, number, number, number]> = [
    [-0.36, 0.34, 0.05, 0.042, 0.024],
    [-0.24, 0.42, 0.08, 0.028, 0.028],
    [-0.14, 0.32, 0.06, 0.036, 0.020],
    [-0.04, 0.46, 0.04, 0.026, 0.026],
    [0.08, 0.36, 0.07, 0.044, 0.024],
    [0.19, 0.45, 0.05, 0.024, 0.024],
    [0.29, 0.34, 0.06, 0.034, 0.022],
    [-0.31, 0.27, 0.09, 0.022, 0.022],
    [-0.08, 0.28, 0.09, 0.030, 0.018],
    [0.14, 0.29, 0.08, 0.026, 0.018],
    [-0.44, 0.22, 0.06, 0.022, 0.022],
    [0.37, 0.25, 0.07, 0.020, 0.020],
  ];

  const holoPixels: THREE.Mesh[] = pixelSpecs.map(([x, y, z, w, h], idx) => {
    const m = new THREE.Mesh(new THREE.BoxGeometry(w, h, 0.018), matCyanHolo);
    m.name = `HoloPixel_${idx}`;
    m.position.set(x, y, z);
    holoPixelsGroup.add(m);
    return m;
  });

  // ── Neon Cyan Circuit Ring (optional / toggleable) ────────────────────────
  const circuitRingGroup = createCircuitRingGroup(matCyanGlow, matCyanHolo);
  circuitRingGroup.visible = includeRing;
  root.add(circuitRingGroup);

  const parts: PenguinParts = {
    root,
    bodyGroup,
    headGroup,
    hatGroup,
    eyesGroup,
    leftEyelid,
    rightEyelid,
    beakGroup,
    beakLowerPivot,
    leftFlipperPivot,
    rightFlipperPivot,
    leftFootPivot,
    rightFootPivot,
    tabletGroup,
    holoPixels,
    circuitRingGroup,
  };

  const animations = buildAnimations(parts);

  return { root, animations, parts };
}
