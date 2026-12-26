// Le studio : un seul moteur WebGL, les tubes construits à chaque image, leurs ombres douces sur le mur, et un vrai flou
// de mouvement (plusieurs sous-images quand quelque chose va vite).
import React, { useLayoutEffect, useRef } from 'react';
import { AbsoluteFill } from 'remotion';
import * as THREE from 'three';
import { RoomEnvironment } from 'three/examples/jsm/environments/RoomEnvironment.js';
import { COL, D0, FOV, sceneAt, type Cam, type SceneState } from './scene';
import { N } from './trait';

const W = 1080;
const H = 1920;
const RAD = Math.PI / 180;
const RING = 40;
const CAPSEG = 12;
const MAXV = 420000;

type World = { r: THREE.WebGLRenderer; scene: THREE.Scene; cam: THREE.PerspectiveCamera; geo: THREE.BufferGeometry; pos: Float32Array; nor: Float32Array; col: Float32Array; idx: Uint32Array; mat: THREE.MeshPhysicalMaterial };
let world: World | null = null;

const make = (): World => {
  const r = new THREE.WebGLRenderer({ antialias: true, alpha: true, preserveDrawingBuffer: true });
  r.setClearColor(0x000000, 0);
  r.outputColorSpace = THREE.SRGBColorSpace;
  r.toneMapping = THREE.NeutralToneMapping;
  r.toneMappingExposure = 1;
  const scene = new THREE.Scene();
  const pm = new THREE.PMREMGenerator(r);
  scene.environment = pm.fromScene(new RoomEnvironment(), 0.05).texture;
  scene.environmentIntensity = 0.5;
  pm.dispose();
  const key = new THREE.DirectionalLight(0xffffff, 2.15);
  key.position.set(-3, 5, 5);
  scene.add(key);
  const rim = new THREE.DirectionalLight(0xbfc8ff, 0.5);
  rim.position.set(4, -2, 2);
  scene.add(rim);
  const pos = new Float32Array(MAXV * 3);
  const nor = new Float32Array(MAXV * 3);
  const col = new Float32Array(MAXV * 3);
  const idx = new Uint32Array(MAXV * 6);
  const geo = new THREE.BufferGeometry();
  geo.setAttribute('position', new THREE.BufferAttribute(pos, 3).setUsage(THREE.DynamicDrawUsage));
  geo.setAttribute('normal', new THREE.BufferAttribute(nor, 3).setUsage(THREE.DynamicDrawUsage));
  geo.setAttribute('color', new THREE.BufferAttribute(col, 3).setUsage(THREE.DynamicDrawUsage));
  geo.setIndex(new THREE.BufferAttribute(idx, 1).setUsage(THREE.DynamicDrawUsage));
  const mat = new THREE.MeshPhysicalMaterial({ vertexColors: true, roughness: 0.46, metalness: 0, clearcoat: 0.45, clearcoatRoughness: 0.32 });
  const mesh = new THREE.Mesh(geo, mat);
  mesh.frustumCulled = false;
  scene.add(mesh);
  const cam = new THREE.PerspectiveCamera(FOV, W / H, 20, 120000);
  return { r, scene, cam, geo, pos, nor, col, idx, mat };
};

const poseCam = (cam: THREE.PerspectiveCamera, c: Cam) => {
  const y = c.yaw * RAD;
  const p = c.pitch * RAD;
  cam.position.set(c.x + c.dist * Math.sin(y) * Math.cos(p), c.y + c.dist * Math.sin(p), c.dist * Math.cos(y) * Math.cos(p));
  cam.up.set(0, 1, 0);
  cam.lookAt(c.x, c.y, 0);
  cam.rotateZ(c.roll * RAD);
  cam.updateMatrixWorld();
  cam.updateProjectionMatrix();
};

const lin = (v: number) => (v <= 0.04045 ? v / 12.92 : Math.pow((v + 0.055) / 1.055, 2.4));

/** Écrit un tube (points x, y, z, rayons r) dans les tampons ; renvoie les nouveaux compteurs. */
const tube = (w: World, n: number, X: ArrayLike<number>, Y: ArrayLike<number>, Z: ArrayLike<number>, R: ArrayLike<number>, capA: number, capB: number, c: [number, number, number], ringN: number, vi: number, ii: number): [number, number] => {
  const { pos, nor, col, idx } = w;
  const cr = lin(c[0]);
  const cg = lin(c[1]);
  const cb = lin(c[2]);
  if (vi > MAXV - 14000) return [vi, ii];
  const v0 = vi;
  let rows = 0;
  const put = (cx: number, cy: number, cz: number, tx: number, ty: number, tz: number, rad: number, tn: number) => {
    // repère stable : n = t x z, b = n x t
    let nx = ty;
    let ny = -tx;
    let nz = 0;
    const l = Math.hypot(nx, ny) || 1;
    nx /= l;
    ny /= l;
    const bx = ny * tz - nz * ty;
    const by = nz * tx - nx * tz;
    const bz = nx * ty - ny * tx;
    const k = Math.sqrt(Math.max(0, 1 - tn * tn));
    for (let j = 0; j <= ringN; j++) {
      const a = (j / ringN) * 2 * Math.PI;
      const ca = Math.cos(a);
      const sa = Math.sin(a);
      const ox = nx * ca + bx * sa;
      const oy = ny * ca + by * sa;
      const oz = nz * ca + bz * sa;
      const q = vi * 3;
      pos[q] = cx + ox * rad;
      pos[q + 1] = cy + oy * rad;
      pos[q + 2] = cz + oz * rad;
      nor[q] = ox * k + tx * tn;
      nor[q + 1] = oy * k + ty * tn;
      nor[q + 2] = oz * k + tz * tn;
      col[q] = cr;
      col[q + 1] = cg;
      col[q + 2] = cb;
      vi++;
    }
    rows++;
  };
  const dir = (i: number): [number, number, number] => {
    const x = X[i + 1] - X[i];
    const y = Y[i + 1] - Y[i];
    const z = Z[i + 1] - Z[i];
    const l = Math.hypot(x, y, z) || 1;
    return [x / l, y / l, z / l];
  };
  const tan = (i: number): [number, number, number] => {
    const a = Math.max(0, i - 1);
    const b = Math.min(n - 1, i + 1);
    const x = X[b] - X[a];
    const y = Y[b] - Y[a];
    const z = Z[b] - Z[a];
    const l = Math.hypot(x, y, z) || 1;
    return [x / l, y / l, z / l];
  };
  const t0 = tan(0);
  const t1 = tan(n - 1);
  // un point (trait presque sans longueur) garde l'ombrage d'une bille : pas de pente de rayon
  let total = 0;
  for (let i = 1; i < n; i++) total += Math.hypot(X[i] - X[i - 1], Y[i] - Y[i - 1], Z[i] - Z[i - 1]);
  const soft = Math.min(1, Math.max(0, total / (3 * R[n >> 1]) - 0.5));
  for (let k = 0; k < CAPSEG; k++) {
    const a = (k / CAPSEG) * (Math.PI / 2);
    const e = Math.cos(a) * R[0] * capA;
    put(X[0] - t0[0] * e, Y[0] - t0[1] * e, Z[0] - t0[2] * e, t0[0], t0[1], t0[2], Math.max(0.01, Math.sin(a) * R[0]), -Math.cos(a));
  }
  for (let i = 0; i < n; i++) {
    const t = tan(i);
    const s = i > 0 && i < n - 1 ? (soft * (R[i + 1] - R[i - 1])) / (Math.hypot(X[i + 1] - X[i - 1], Y[i + 1] - Y[i - 1], Z[i + 1] - Z[i - 1]) || 1) : 0;
    if (total > 2 * R[n >> 1] && i > 0 && i < n - 1) {
      // un angle serré : on tourne par petits pas, l'articulation devient une bille
      const a = dir(i - 1);
      const b = dir(i);
      const an = Math.acos(Math.max(-1, Math.min(1, a[0] * b[0] + a[1] * b[1] + a[2] * b[2])));
      if (an > 0.16 && an < 3) {
        const k = Math.ceil(an / 0.13);
        for (let q = 0; q <= k; q++) {
          const w1 = Math.sin((1 - q / k) * an) / Math.sin(an);
          const w2 = Math.sin((q / k) * an) / Math.sin(an);
          put(X[i], Y[i], Z[i], a[0] * w1 + b[0] * w2, a[1] * w1 + b[1] * w2, a[2] * w1 + b[2] * w2, R[i], 0);
        }
        continue;
      }
    }
    put(X[i], Y[i], Z[i], t[0], t[1], t[2], R[i], -Math.max(-0.9, Math.min(0.9, s / Math.sqrt(1 + s * s))));
  }
  for (let k = CAPSEG - 1; k >= 0; k--) {
    const a = (k / CAPSEG) * (Math.PI / 2);
    const m = n - 1;
    const e = Math.cos(a) * R[m] * capB;
    put(X[m] + t1[0] * e, Y[m] + t1[1] * e, Z[m] + t1[2] * e, t1[0], t1[1], t1[2], Math.max(0.01, Math.sin(a) * R[m]), Math.cos(a));
  }
  const s = ringN + 1;
  for (let i = 0; i < rows - 1; i++)
    for (let j = 0; j < ringN; j++) {
      const a = v0 + i * s + j;
      const b = a + s;
      idx[ii++] = a;
      idx[ii++] = b;
      idx[ii++] = a + 1;
      idx[ii++] = b;
      idx[ii++] = b + 1;
      idx[ii++] = a + 1;
    }
  return [vi, ii];
};

const render = (w: World, st: SceneState) => {
  let v = 0;
  let i = 0;
  for (const s of st.strokes) [v, i] = tube(w, N, s.p.x, s.p.y, s.p.z, s.p.r, s.p.capA, s.p.capB, s.c, RING, v, i);
  for (const c of st.caps) [v, i] = tube(w, 2, [c.x0, c.x1], [c.y0, c.y1], [c.z0, c.z1], [c.r, c.r], 1, 1, c.c, 12, v, i);
  for (const a of ['position', 'normal', 'color']) {
    const b = w.geo.getAttribute(a) as THREE.BufferAttribute;
    b.clearUpdateRanges();
    b.addUpdateRange(0, v * 3);
    b.needsUpdate = true;
  }
  const ix = w.geo.getIndex() as THREE.BufferAttribute;
  ix.clearUpdateRanges();
  ix.addUpdateRange(0, i);
  ix.needsUpdate = true;
  w.geo.setDrawRange(0, i);
  poseCam(w.cam, st.cam);
  w.r.render(w.scene, w.cam);
};

const tmp = new THREE.Vector3();
const proj = (cam: THREE.Camera, x: number, y: number, z: number): [number, number, number] => {
  tmp.set(x, y, z).project(cam);
  return [((tmp.x + 1) / 2) * W, ((1 - tmp.y) / 2) * H, tmp.z];
};
/** Le plus grand déplacement à l'écran en une demi-image (px) : règle le nombre de sous-images. */
const speed = (a: SceneState, b: SceneState, cam: THREE.PerspectiveCamera) => {
  const pick = (s: SceneState) => {
    poseCam(cam, s.cam);
    const o: [number, number][] = [];
    for (const k of s.strokes) for (let i = 0; i < N; i += 24) o.push(proj(cam, k.p.x[i], k.p.y[i], k.p.z[i]).slice(0, 2) as [number, number]);
    return o;
  };
  const p = pick(a);
  const q = pick(b);
  if (p.length !== q.length) return 6;
  let m = 0;
  p.forEach(([x, y], i) => {
    if (x < -300 || x > W + 300 || y < -300 || y > H + 300) return;
    m = Math.max(m, Math.hypot(q[i][0] - x, q[i][1] - y));
  });
  return m;
};

export const Stage: React.FC<{ frame: number }> = ({ frame }) => {
  const ref = useRef<HTMLCanvasElement>(null);
  useLayoutEffect(() => {
    const w = world ?? (world = make());
    const c = ref.current;
    if (!c) return;
    const dpr = Math.max(0.2, window.devicePixelRatio || 1);
    const pw = Math.round(W * dpr);
    const ph = Math.round(H * dpr);
    c.width = pw;
    c.height = ph;
    w.r.setSize(pw, ph, false);
    const g = c.getContext('2d') as CanvasRenderingContext2D;
    const st = sceneAt(frame);
    const sp = Math.max(st.fast ?? 0, speed(st, sceneAt(frame + 0.5), w.cam));
    const n = Math.min(11, Math.max(1, Math.ceil(sp / 4)));
    // un monde : son sol, ses ombres sur le mur (lumière en haut à gauche), ses tubes
    const layer = (s0: SceneState, n: number, pick: (f: number) => SceneState) => {
      g.save();
      g.setTransform(dpr, 0, 0, dpr, s0.ox * dpr, s0.oy * dpr);
      poseCam(w.cam, s0.cam);
      const o = s0.ground === COL.day ? 1 - s0.flat : 0;
      const shadow = (lift: number, blur: number, color: string, grow: number) => {
        g.save();
        const k0 = D0 / s0.cam.dist;
        g.filter = `blur(${Math.max(0.5, blur * dpr * Math.min(1.2, k0))}px)`;
        g.lineCap = 'round';
        g.lineJoin = 'round';
        g.strokeStyle = color;
        for (const s of s0.strokes) {
          const e = proj(w.cam, s.p.x[0], s.p.y[0], s0.wall);
          const e2 = proj(w.cam, s.p.x[0] + 100, s.p.y[0], s0.wall);
          g.lineWidth = Math.max(1, 2 * s.p.r[N >> 1] * (Math.hypot(e2[0] - e[0], e2[1] - e[1]) / 100) * grow);
          g.beginPath();
          for (let i = 0; i < N; i += 4) {
            const h = s.p.z[i] - s0.wall;
            const [x, y] = proj(w.cam, s.p.x[i] + h * 0.3 * lift, s.p.y[i] - h * 0.42 * lift, s0.wall);
            if (i) g.lineTo(x, y);
            else g.moveTo(x, y);
          }
          g.stroke();
        }
        g.restore();
      };
      if (o > 0.01) {
        shadow(1, 34, `rgba(40,52,130,${0.2 * o})`, 1);
        shadow(0.62, 15, `rgba(40,52,130,${0.13 * o})`, 0.92);
      }
      g.restore();
      const dx = s0.ox * dpr;
      const dy = s0.oy * dpr;
      if (n === 1) {
        render(w, s0);
        g.drawImage(w.r.domElement, dx, dy, pw, ph);
        return;
      }
      const off = document.createElement('canvas');
      off.width = pw;
      off.height = ph;
      const c2 = off.getContext('2d') as CanvasRenderingContext2D;
      c2.globalCompositeOperation = 'lighter';
      c2.globalAlpha = 1 / n;
      for (let k = 0; k < n; k++) {
        render(w, pick(frame + (0.5 * k) / n));
        c2.drawImage(w.r.domElement, 0, 0, pw, ph);
      }
      g.drawImage(off, dx, dy);
    };
    g.setTransform(1, 0, 0, 1, 0, 0);
    g.fillStyle = st.ground;
    g.fillRect(0, 0, pw, ph);
    if (st.door > 0 && st.inner) {
      // la porte du jour, dans le 0 : on voit l'autre monde à travers
      poseCam(w.cam, st.cam);
      const b = st.strokes[1].p;
      let cx = 0;
      let cy = 0;
      for (let i = 0; i < N; i++) {
        cx += b.x[i] / N;
        cy += b.y[i] / N;
      }
      g.save();
      g.beginPath();
      for (let i = 0; i < N; i++) {
        const [x, y] = proj(w.cam, cx + (b.x[i] - cx) * st.door, cy + (b.y[i] - cy) * st.door, b.z[i]);
        if (i) g.lineTo(x * dpr, y * dpr);
        else g.moveTo(x * dpr, y * dpr);
      }
      g.closePath();
      g.clip();
      g.fillStyle = COL.day;
      g.fillRect(0, 0, pw, ph);
      layer(st.inner, 1, (q) => sceneAt(q).inner as SceneState);
      g.restore();
    }
    layer(st, n, (q) => {
      const v = sceneAt(q);
      return v.ground === st.ground ? v : st;
    });
  }, [frame]);
  return (
    <AbsoluteFill>
      <canvas ref={ref} style={{ width: W, height: H }} />
    </AbsoluteFill>
  );
};
