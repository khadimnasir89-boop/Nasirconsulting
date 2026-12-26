// Tout ce qui se voit : les deux personnages, la bouteille, la boutique, le papier du studio. Construit une seule fois.
import * as THREE from 'three';
import { RoundedBoxGeometry } from 'three/examples/jsm/geometries/RoundedBoxGeometry.js';
import { clamp, lerp, rnd, type V3 } from './maths';

export const PAL = {
  navy: '#26327C', nuit: '#1B2460', corail: '#E8453C', creme: '#F6EAD6', papier: '#FFFFFF', or: '#D9A441', bissap: '#7C0F2C', bois: '#B4703F', boisFonce: '#7A4527',
  peau1: '#6A3D2A', peau2: '#54301F', cheveux: '#1A1413',
};
const phys = (color: string, o: THREE.MeshPhysicalMaterialParameters = {}) => new THREE.MeshPhysicalMaterial({ color, roughness: 0.6, metalness: 0, ...o });
const mesh = (g: THREE.BufferGeometry, m: THREE.Material, p: V3 = [0, 0, 0], s: V3 | number = 1) => {
  const o = new THREE.Mesh(g, m);
  o.position.set(...p);
  if (typeof s === 'number') o.scale.setScalar(s);
  else o.scale.set(...s);
  o.castShadow = true;
  o.receiveShadow = true;
  return o;
};
const sph = (w = 40, h = 28) => new THREE.SphereGeometry(1, w, h);
const v3 = (p: V3) => new THREE.Vector3(...p);
export const tubeGeo = (pts: V3[], r: number, seg = 40, rad = 16) => new THREE.TubeGeometry(new THREE.CatmullRomCurve3(pts.map(v3)), seg, r, rad);

// ---------------------------------------------------------------- étoffes (motifs dessinés sur un canvas)
const cv = (w: number, h: number, draw: (g: CanvasRenderingContext2D) => void, repeat?: [number, number]) => {
  const c = document.createElement('canvas');
  c.width = w;
  c.height = h;
  draw(c.getContext('2d') as CanvasRenderingContext2D);
  const t = new THREE.CanvasTexture(c);
  t.colorSpace = THREE.SRGBColorSpace;
  t.anisotropy = 8;
  if (repeat) {
    t.wrapS = t.wrapT = THREE.RepeatWrapping;
    t.repeat.set(...repeat);
  }
  return t;
};
const wax = (base: string, a: string, b: string) =>
  cv(256, 256, (g) => {
    g.fillStyle = base;
    g.fillRect(0, 0, 256, 256);
    const flower = (x: number, y: number, r: number) => {
      for (let i = 0; i < 6; i++) {
        g.save();
        g.translate(x, y);
        g.rotate((i * Math.PI) / 3);
        g.fillStyle = a;
        g.beginPath();
        g.ellipse(0, -r * 0.62, r * 0.28, r * 0.42, 0, 0, 7);
        g.fill();
        g.restore();
      }
      g.fillStyle = b;
      g.beginPath();
      g.arc(x, y, r * 0.24, 0, 7);
      g.fill();
    };
    for (const [x, y] of [[64, 64], [192, 192]]) flower(x, y, 52);
    g.fillStyle = b;
    for (const [x, y] of [[192, 64], [64, 192]]) {
      g.beginPath();
      g.arc(x, y, 13, 0, 7);
      g.fill();
      g.lineWidth = 5;
      g.strokeStyle = a;
      g.beginPath();
      g.arc(x, y, 26, 0, 7);
      g.stroke();
    }
  });

// ---------------------------------------------------------------- personnages
const headGeo = () => {
  const g = new THREE.SphereGeometry(1, 72, 56);
  const p = g.getAttribute('position') as THREE.BufferAttribute;
  for (let i = 0; i < p.count; i++) p.setXYZ(i, ...deform([p.getX(i), p.getY(i), p.getZ(i)]));
  g.computeVertexNormals();
  return g;
};
/** La forme du crâne : menton plus étroit, joues pleines, nuque ronde. */
const deform = ([x, y, z]: V3): V3 => {
  const t = clamp(-y);
  const jaw = 1 - 0.2 * t * t;
  const cheek = 1 + 0.045 * Math.exp(-((y + 0.25) ** 2) / 0.05) * (z > 0 ? 1 : 0.2);
  return [x * jaw * cheek * 0.97, y * 1.13 - 0.02, z * (1 - 0.05 * t) * cheek * 0.98];
};
const onFace = (x: number, y: number, out = 0): V3 => {
  // un point posé sur le visage, en partant de l'avant
  let z = 1;
  for (let i = 0; i < 30; i++) {
    const n = Math.hypot(x, y, z);
    const d = deform([x / n, y / n, z / n]);
    z += d[2] * (n / Math.max(0.2, 1)) * 0 + (Math.sqrt(Math.max(0.01, 1 - (x / 0.97) ** 2 - ((y + 0.02) / 1.13) ** 2)) - z) * 0.5;
  }
  return [x, y, z + out];
};

export type Pose = {
  x: number; y: number; z: number; turn: number; lean: number;
  yaw: number; pitch: number; roll: number;
  blink: number; wink: number; lookX: number; lookY: number;
  browL: number; browR: number; browTilt: number; smile: number; open: number; round: number;
  hL: V3; hR: V3; breath: number; up: number; upL: number; count: number;
};
export type Perso = { root: THREE.Group; set: (p: Pose) => void };

export const makePerso = (kind: 'vendeuse' | 'client'): Perso => {
  const F = kind === 'vendeuse';
  const root = new THREE.Group();
  const skinC = F ? PAL.peau1 : PAL.peau2;
  const skin = phys(skinC, { roughness: 0.5, clearcoat: 0.12, clearcoatRoughness: 0.6, sheen: 0.5, sheenRoughness: 0.5, sheenColor: new THREE.Color('#C9764F') });
  const cloth = F
    ? phys('#ffffff', { roughness: 0.82, map: wax(PAL.creme, '#F0CDB6', '#E5BE7C'), sheen: 0.6, sheenRoughness: 0.6, sheenColor: new THREE.Color('#fff0dd') })
    : phys('#DCE3FA', { roughness: 0.85, sheen: 0.7, sheenRoughness: 0.5, sheenColor: new THREE.Color('#ffffff') });
  if (F && cloth.map) {
    cloth.map.wrapS = cloth.map.wrapT = THREE.RepeatWrapping;
    cloth.map.repeat.set(9, 5);
  }
  const sleeveM = cloth.clone();
  if (F && cloth.map) {
    sleeveM.map = cloth.map.clone();
    sleeveM.map.repeat.set(2.6, 2);
    cloth.map.repeat.set(10, 6.5);
  }
  const accent = phys(F ? PAL.corail : PAL.navy, { roughness: 0.7, sheen: 0.8, sheenRoughness: 0.45, sheenColor: new THREE.Color(F ? '#ff9d8c' : '#7f8ce6') });
  const gold = phys(PAL.or, { metalness: 0.85, roughness: 0.28 });
  const dark = phys(PAL.cheveux, { roughness: 0.9 });
  const ink = phys('#140B0A', { roughness: 0.18, clearcoat: 1, clearcoatRoughness: 0.05 });

  // corps : une forme tournée, épaules tombantes
  const prof: [number, number][] = [[0.42, -1.18], [0.5, -1.42], [0.86, -1.62], [1.36, -1.86], [1.62, -2.3], [1.7, -3.0], [1.82, -4.4], [2.05, -7.5]];
  const curve = new THREE.SplineCurve(prof.map(([a, b]) => new THREE.Vector2(a, b)));
  const body = new THREE.Group();
  const torso = mesh(new THREE.LatheGeometry(curve.getPoints(60).reverse(), 64), cloth);
  torso.scale.z = 0.66;
  body.add(torso);
  body.add(mesh(new THREE.CylinderGeometry(0.4, 0.46, 0.9, 32), skin, [0, -1.18, 0.02]));
  // broderie du col
  const col = mesh(new THREE.TorusGeometry(0.56, 0.075, 14, 60), F ? accent : gold, [0, -1.5, 0.06], [1, 0.86, 1]);
  col.rotation.x = Math.PI / 2 - 0.3;
  body.add(col);
  if (F) {
    for (let i = 0; i < 9; i++) {
      const a = -0.95 + (1.9 * i) / 8;
      body.add(mesh(sph(14, 10), gold, [Math.sin(a) * 0.86, -1.95 - Math.cos(a) * 0.13, 0.62 + 0.24 * Math.cos(a)], 0.07));
    }
  } else {
    for (const dx of [-0.2, 0.2]) body.add(mesh(tubeGeo([[dx, -1.62, 0.6], [dx * 1.05, -2.1, 0.98], [dx * 0.9, -2.9, 1.14]], 0.03, 30, 10), gold));
    for (let i = 0; i < 4; i++) body.add(mesh(sph(16, 12), gold, [0, -1.86 - i * 0.3, 0.86 + 0.17 * Math.sqrt(i)], 0.05));
  }
  root.add(body);

  // bras : une manche large, puis la main
  const arm = (side: 1 | -1) => {
    const sleeve = mesh(new THREE.BufferGeometry(), sleeveM);
    const shoulder = mesh(sph(32, 24), sleeveM);
    const cuff = mesh(new THREE.TorusGeometry(0.4, 0.06, 12, 40), F ? accent : gold);
    const fore = mesh(new THREE.BufferGeometry(), skin);
    const hand = new THREE.Group();
    hand.add(mesh(sph(24, 18), skin, [0, 0, 0], [0.3, 0.17, 0.34]));
    const fingers = Array.from({ length: 4 }, (_, i) => {
      const g = new THREE.Group();
      g.position.set((-0.2 + i * 0.133) * side, 0, 0.2);
      const m = mesh(new THREE.CapsuleGeometry(0.075, 0.3, 6, 12), skin, [0, 0, 0.17 - Math.abs(i - 1.3) * 0.035]);
      m.rotation.x = Math.PI / 2;
      g.add(m);
      g.rotation.x = 0.2;
      hand.add(g);
      return g;
    });
    hand.add(mesh(new THREE.CapsuleGeometry(0.08, 0.2, 6, 12), skin, [-0.32 * side, 0.03, 0.12]).rotateY(-0.7 * side).rotateX(Math.PI / 2));
    if (F) hand.add(mesh(new THREE.TorusGeometry(0.2, 0.035, 10, 30), gold, [0, 0.0, -0.34]));
    root.add(sleeve, shoulder, cuff, fore, hand);
    return (h: V3, turn: number, up: number, count: number) => {
      const sh: V3 = [1.16 * side, -2.18, 0.06];
      shoulder.position.set(...sh);
      shoulder.scale.set(0.5, 0.5, 0.48);
      const el: V3 = [lerp(sh[0], h[0], 0.45) + 0.62 * side, lerp(sh[1], h[1], 0.62) - 0.42, lerp(sh[2], h[2], 0.42)];
      const c = new THREE.CatmullRomCurve3([v3(sh), v3(el), v3(h)]);
      const cut = 0.72;
      const pts = Array.from({ length: 24 }, (_, i) => c.getPoint((i / 23) * cut));
      sleeve.geometry.dispose();
      const g = new THREE.TubeGeometry(new THREE.CatmullRomCurve3(pts), 34, 0.4, 22);
      const pos = g.getAttribute('position') as THREE.BufferAttribute;
      for (let i = 0; i <= 34; i++) {
        const k = lerp(1.18, 1.0, Math.min(1, i / 14));
        const o = new THREE.CatmullRomCurve3(pts).getPointAt(i / 34);
        for (let j = 0; j <= 22; j++) {
          const q = i * 23 + j;
          pos.setXYZ(q, o.x + (pos.getX(q) - o.x) * k, o.y + (pos.getY(q) - o.y) * k, o.z + (pos.getZ(q) - o.z) * k);
        }
      }
      g.computeVertexNormals();
      sleeve.geometry = g;
      const e = c.getPoint(cut);
      const t = c.getTangent(cut);
      cuff.position.copy(e);
      cuff.quaternion.setFromUnitVectors(new THREE.Vector3(0, 0, 1), t);
      fore.geometry.dispose();
      fore.geometry = new THREE.TubeGeometry(new THREE.CatmullRomCurve3(Array.from({ length: 8 }, (_, i) => c.getPoint(lerp(cut - 0.14, 1, i / 7)))), 16, 0.17, 16);
      hand.position.set(...h);
      hand.rotation.set(lerp(0.1, -1.45, up), turn * (1 - up), 0, 'YXZ');
      fingers.forEach((q, i) => {
        const folded = clamp(i + 1 - count) * up; // les doigts pliés se referment dans la paume
        q.rotation.x = 0.2 * (1 - up) + folded * 2.35;
        q.rotation.y = up * (1 - folded) * (i - 1.2) * -0.13 * side;
        q.scale.setScalar(1 + 0.18 * up * (1 - folded));
      });
    };
  };
  const armL = arm(-1);
  const armR = arm(1);

  // tête
  const head = new THREE.Group();
  head.add(mesh(headGeo(), skin));
  const nose = mesh(sph(24, 18), skin, onFace(0, -0.14, 0.03), F ? [0.13, 0.11, 0.13] : [0.17, 0.13, 0.15]);
  head.add(nose);
  for (const s of [-1, 1]) head.add(mesh(sph(20, 16), skin, [0.96 * s, -0.06, -0.05], [0.12, 0.23, 0.17]));
  const cheeks: THREE.Mesh[] = [];
  const blush = new THREE.MeshBasicMaterial({ color: '#C2543F', transparent: true, opacity: 0.16, depthWrite: false });
  for (const s of [-1, 1]) {
    const c = mesh(sph(20, 14), blush, onFace(0.52 * s, -0.27, -0.055), [0.17, 0.11, 0.07]);
    c.castShadow = c.receiveShadow = false;
    cheeks.push(c);
    head.add(c);
  }
  // yeux
  const white = phys('#FFFBF4', { roughness: 0.25, clearcoat: 0.8 });
  const iris = phys('#2A1510', { roughness: 0.15, clearcoat: 1 });
  const glint = new THREE.MeshBasicMaterial({ color: '#ffffff' });
  const eyes = [-1, 1].map((s) => {
    const g = new THREE.Group();
    g.position.set(...onFace(0.36 * s, 0.1, -0.09));
    g.scale.set(0.205, 0.235, 0.16);
    g.rotation.y = 0.3 * s;
    g.add(mesh(sph(30, 22), white));
    const ball = new THREE.Group();
    const cap = mesh(new THREE.SphereGeometry(1.03, 28, 14, 0, Math.PI * 2, 0, 0.72), iris);
    cap.rotation.x = Math.PI / 2;
    ball.add(cap);
    const gl = mesh(sph(12, 8), glint, [-0.24, 0.32, 0.93], [0.13, 0.12, 0.07]);
    gl.castShadow = false;
    const gl2 = mesh(sph(12, 8), glint, [0.2, -0.22, 0.97], [0.06, 0.055, 0.05]);
    gl2.castShadow = false;
    ball.add(gl, gl2);
    g.add(ball);
    const lid = mesh(new THREE.SphereGeometry(1.1, 30, 16, 0, Math.PI * 2, 0, Math.PI / 2), skin);
    const low = mesh(new THREE.SphereGeometry(1.08, 30, 16, 0, Math.PI * 2, 0, Math.PI / 2), skin);
    lid.castShadow = low.castShadow = false;
    g.add(lid, low);
    // cils : un trait sombre au bord de la paupière
    const lash = mesh(new THREE.TorusGeometry(1.1, F ? 0.085 : 0.05, 8, 30, Math.PI), ink);
    lash.rotation.x = Math.PI / 2;
    lid.add(lash);
    head.add(g);
    return { ball, lid, low, s };
  });
  const brows = [-1, 1].map((s) => {
    const b = mesh(tubeGeo([[-0.17 * s, 0.0, 0.0], [0.02 * s, 0.055, 0.015], [0.2 * s, -0.01, -0.07]], F ? 0.032 : 0.05, 24, 10), dark);
    head.add(b);
    return b;
  });
  // bouche
  const lipM = phys(F ? '#A93A3B' : '#6E382B', { roughness: 0.4, clearcoat: 0.4 });
  const lip = mesh(new THREE.BufferGeometry(), lipM);
  const mouth = mesh(sph(30, 20), phys('#2B0A0C', { roughness: 0.6 }));
  const lipRing = mesh(new THREE.TorusGeometry(1, 0.12, 12, 40), lipM);
  const teeth = mesh(sph(24, 14), phys('#FFF8EE', { roughness: 0.3 }));
  const tongue = mesh(sph(20, 14), phys('#C0473F', { roughness: 0.5 }));
  for (const o of [lip, mouth, lipRing, teeth, tongue]) o.castShadow = false;
  head.add(lip, mouth, lipRing, teeth, tongue);

  if (F) {
    // foulard noué
    head.add(mesh(new THREE.SphereGeometry(1.1, 60, 40, 0, Math.PI * 2, 0, 1.16), accent, [0, 0.1, -0.1], [1, 1.12, 1.03]).rotateX(-0.28));
    for (const [y, r, t, tilt] of [[0.52, 0.92, 0.15, -0.3], [0.74, 0.84, 0.17, -0.2], [0.98, 0.7, 0.19, -0.1]] as const) {
      const o = mesh(new THREE.TorusGeometry(r, t, 18, 64), accent, [0, y, -0.08 - (y - 0.5) * 0.1]);
      o.rotation.x = Math.PI / 2 + tilt;
      o.scale.set(1.04, 1.02, 1.1);
      head.add(o);
    }
    const knot = new THREE.Group();
    knot.position.set(0.3, 1.16, 0.62);
    knot.add(mesh(sph(24, 18), accent, [0, 0, 0], [0.24, 0.21, 0.2]));
    knot.add(mesh(sph(24, 18), accent, [-0.34, 0.2, -0.05], [0.34, 0.17, 0.13]).rotateZ(-0.5));
    knot.add(mesh(sph(24, 18), accent, [0.34, 0.24, -0.05], [0.36, 0.17, 0.13]).rotateZ(0.6));
    head.add(knot);
    // lunettes rondes et créoles
    for (const s of [-1, 1]) {
      const g = mesh(new THREE.TorusGeometry(0.31, 0.022, 12, 60), gold, onFace(0.375 * s, 0.08, 0.11));
      g.rotation.y = 0.26 * s;
      head.add(g);
      const [gx, gy, gz] = onFace(0.375 * s, 0.08, 0.11);
      head.add(mesh(tubeGeo([[gx + 0.29 * s, gy + 0.05, gz - 0.09], [0.93 * s, 0.12, 0.35], [0.99 * s, 0.08, -0.02]], 0.018, 20, 8), gold));
      const h = mesh(new THREE.TorusGeometry(0.2, 0.034, 12, 40), gold, [1.0 * s, -0.46, 0]);
      h.rotation.y = 0.5 * s;
      head.add(h);
    }
    const br = onFace(0, 0.12, 0.12);
    head.add(mesh(tubeGeo([[-0.075, br[1], br[2]], [0, br[1] + 0.025, br[2] + 0.02], [0.075, br[1], br[2]]], 0.02, 12, 8), gold));
  } else {
    // cheveux courts, bonnet, barbe
    head.add(mesh(new THREE.SphereGeometry(1.035, 60, 40, 0, Math.PI * 2, 0, 1.42), dark, [0, 0.03, -0.09], [0.99, 1.12, 1]).rotateX(-0.42));
    const kufi = new THREE.LatheGeometry(new THREE.SplineCurve([[0.0, 0.62], [0.55, 0.6], [0.82, 0.5], [0.93, 0.3], [0.99, 0.0]].map(([a, b]) => new THREE.Vector2(a, b))).getPoints(40).reverse(), 64);
    const k = mesh(kufi, accent, [0, 0.62, -0.1]);
    k.rotation.x = -0.16;
    head.add(k);
    const band = mesh(new THREE.TorusGeometry(0.985, 0.045, 12, 70), gold, [0, 0.64, -0.1]);
    band.rotation.x = Math.PI / 2 - 0.16;
    head.add(band);
    for (let i = 0; i < 18; i++) {
      const a = (i / 18) * Math.PI * 2;
      const q = new THREE.Vector3(Math.sin(a) * 0.96, 0.17, Math.cos(a) * 0.96).applyAxisAngle(new THREE.Vector3(1, 0, 0), -0.16);
      head.add(mesh(sph(12, 8), gold, [q.x, q.y + 0.62, q.z - 0.1], 0.05));
    }
    // barbe : une coque qui suit la mâchoire
    const bg = new THREE.SphereGeometry(1, 72, 56);
    const p = bg.getAttribute('position') as THREE.BufferAttribute;
    for (let i = 0; i < p.count; i++) {
      const x = p.getX(i);
      const y = p.getY(i);
      const z = p.getZ(i);
      const line = -0.3 - 0.36 * Math.exp(-(x * x) / 0.12) * (z > 0 ? 1 : 0) + 0.5 * clamp(Math.abs(x) - 0.72) * 2;
      const e = clamp((line - y) / 0.1);
      const back = clamp((z + 0.1) / 0.2);
      const d = deform([x, y, z]);
      const k2 = 0.94 + 0.1 * Math.sqrt(e * back);
      p.setXYZ(i, d[0] * k2, d[1] * k2, d[2] * k2);
    }
    bg.computeVertexNormals();
    head.add(mesh(bg, dark));
  }
  root.add(head);

  const set = (p: Pose) => {
    root.position.set(p.x, p.y, p.z);
    root.rotation.set(p.lean, p.turn, 0, 'YXZ');
    body.scale.set(1 + 0.008 * p.breath, 1 + 0.006 * p.breath, 1 + 0.012 * p.breath);
    head.position.set(0, 0.02 * p.breath, 0);
    head.rotation.set(p.pitch, p.yaw, p.roll, 'YXZ');
    armL(p.hL, 0.35, p.upL, 4);
    armR(p.hR, -0.35, p.up, p.count);
    for (const e of eyes) {
      const closed = clamp(Math.max(p.blink, e.s > 0 ? p.wink : 0));
      e.ball.rotation.set(-p.lookY * 0.45, p.lookX * 0.5 - 0.22 * e.s, 0);
      // paupière du haut : relevée vers l'arrière quand l'œil est ouvert
      e.lid.rotation.x = lerp(-0.62 + 0.2 * clamp(-p.lookY) - 0.12 * p.browL, 0.72, closed);
      e.low.rotation.x = Math.PI + lerp(0.78 - 0.26 * clamp(p.smile), 0.1, closed * 0.5 + clamp(p.smile - 0.75) * 0.4);
    }
    brows.forEach((b, i) => {
      const s = i ? 1 : -1;
      const up = i ? p.browR : p.browL;
      b.position.set(...onFace(0.36 * s, 0.45 + 0.1 * up, 0.035));
      b.rotation.set(0, 0.32 * s, -p.browTilt * 0.42 * s);
    });
    const w = lerp(0.23, 0.33, clamp(p.smile)) * (1 - 0.38 * p.round);
    const c = 0.15 * p.smile;
    const my = -0.5;
    const o = clamp(p.open);
    lip.visible = o < 0.06;
    mouth.visible = lipRing.visible = teeth.visible = tongue.visible = !lip.visible;
    if (lip.visible) {
      lip.geometry.dispose();
      const P = (x: number, y: number): V3 => onFace(x, y, 0.025);
      lip.geometry = tubeGeo([P(-w, my + c), P(-w * 0.55, my - c * 0.28), P(0, my - c * 0.55), P(w * 0.55, my - c * 0.28), P(w, my + c)], F ? 0.046 : 0.04, 30, 12);
    } else {
      const h = 0.04 + 0.15 * o;
      const [, , z] = onFace(0, my - 0.02, -0.03);
      const ww = w * (0.72 + 0.12 * clamp(p.smile));
      mouth.position.set(0, my - 0.02, z);
      mouth.scale.set(ww, h, 0.075);
      lipRing.position.set(0, my - 0.02, z + 0.015);
      lipRing.scale.set(ww * 0.98, h * 0.98, 0.42);
      lipRing.rotation.x = -0.12;
      teeth.position.set(0, my - 0.02 + h * 0.62, z + 0.028);
      teeth.scale.set(ww * 0.66, h * 0.3, 0.05);
      tongue.position.set(0, my - 0.02 - h * 0.62, z + 0.03);
      tongue.scale.set(ww * 0.55, h * 0.34, 0.045);
    }
    cheeks.forEach((k, i) => k.position.setY(-0.27 + 0.05 * p.smile * (i ? 1 : 1)));
  };
  return { root, set };
};

// ---------------------------------------------------------------- la bouteille
const BP: [number, number][] = [[0, 0], [0.46, 0], [0.55, 0.05], [0.58, 0.16], [0.58, 1.18], [0.54, 1.4], [0.36, 1.66], [0.25, 1.86], [0.235, 2.12]];
export const LABEL = { y0: 0.24, y1: 1.12, r: 0.592 };
export const labelTexture = () =>
  cv(2048, 484, (g) => {
    // deux faces identiques, pour être lue des deux côtés du comptoir
    g.fillStyle = '#FFF6E6';
    g.fillRect(0, 0, 2048, 484);
    g.fillStyle = PAL.corail;
    g.fillRect(0, 0, 2048, 16);
    g.fillRect(0, 468, 2048, 16);
    for (const cx of [0, 1024, 2048]) {
      // le soleil du dimanche derrière la maison
      g.save();
      g.beginPath();
      g.rect(cx - 330, 40, 660, 196);
      g.clip();
      g.fillStyle = PAL.corail;
      g.beginPath();
      g.arc(cx, 236, 122, 0, 7);
      g.fill();
      g.strokeStyle = PAL.corail;
      g.lineWidth = 11;
      g.lineCap = 'round';
      for (let i = 0; i <= 8; i++) {
        const a = Math.PI + (i * Math.PI) / 8;
        g.beginPath();
        g.moveTo(cx + Math.cos(a) * 146, 236 + Math.sin(a) * 146);
        g.lineTo(cx + Math.cos(a) * 178, 236 + Math.sin(a) * 178);
        g.stroke();
      }
      g.restore();
      g.fillStyle = PAL.nuit;
      g.beginPath();
      g.moveTo(cx - 70, 236);
      g.lineTo(cx - 70, 186);
      g.lineTo(cx, 138);
      g.lineTo(cx + 70, 186);
      g.lineTo(cx + 70, 236);
      g.fill();
      g.fillStyle = '#FFF6E6';
      g.beginPath();
      g.arc(cx, 206, 14, Math.PI, 0);
      g.lineTo(cx + 14, 236);
      g.lineTo(cx - 14, 236);
      g.fill();
      g.fillStyle = PAL.nuit;
      g.textAlign = 'center';
      g.font = '600 118px Poppins';
      g.fillText('Dimanche', cx, 356);
      g.font = '500 46px Poppins';
      g.fillText('bissap de famille', cx, 424);
    }
  });
const deco = (() => {
  let t: THREE.CanvasTexture | null = null;
  return () => (t ??= labelTexture());
})();

export type Bottle = { root: THREE.Group; set: (o: { label: number; cloth: number; flat?: number }) => void };
export const makeBottle = (detail = 64): Bottle => {
  const root = new THREE.Group();
  const curve = new THREE.SplineCurve(BP.map(([a, b]) => new THREE.Vector2(a, b))).getPoints(70);
  const liquid = phys(PAL.bissap, { roughness: 0.12, clearcoat: 1, clearcoatRoughness: 0.03, emissive: new THREE.Color('#5A0418'), emissiveIntensity: 0.55 });
  root.add(mesh(new THREE.LatheGeometry(curve, detail), liquid));
  const glass = phys('#F3C9CF', { roughness: 0.05, clearcoat: 1, transparent: true, opacity: 0.35 });
  const neck = mesh(new THREE.CylinderGeometry(0.238, 0.262, 0.32, detail), glass, [0, 2.0, 0]);
  neck.castShadow = false;
  root.add(neck);
  const plain = mesh(new THREE.CylinderGeometry(0.262, 0.262, 0.22, 40), phys('#ECECF2', { roughness: 0.5 }), [0, 2.2, 0]);
  root.add(plain);
  // coiffe en tissu, serrée par une ficelle
  const cloth = new THREE.Group();
  const cp: THREE.Vector2[] = [[0, 2.42], [0.2, 2.41], [0.29, 2.33], [0.285, 2.12], [0.27, 2.04], [0.34, 1.94], [0.45, 1.86]].map(([a, b]) => new THREE.Vector2(a, b));
  const cg = new THREE.LatheGeometry(new THREE.SplineCurve(cp).getPoints(40).reverse(), 60);
  const q = cg.getAttribute('position') as THREE.BufferAttribute;
  for (let i = 0; i < q.count; i++) {
    const x = q.getX(i);
    const y = q.getY(i);
    const z = q.getZ(i);
    const a = Math.atan2(z, x);
    const k = 1 + clamp((2.08 - y) / 0.2) * 0.11 * Math.sin(a * 11);
    q.setXYZ(i, x * k, y, z * k);
  }
  cg.computeVertexNormals();
  cloth.add(mesh(cg, phys(PAL.corail, { roughness: 0.85, side: THREE.DoubleSide, sheen: 0.6, sheenRoughness: 0.5, sheenColor: new THREE.Color('#ffb0a0') })));
  const tie = mesh(new THREE.TorusGeometry(0.285, 0.026, 10, 40), phys('#F1E2C2', { roughness: 0.9 }), [0, 2.055, 0]);
  tie.rotation.x = Math.PI / 2;
  cloth.add(tie);
  root.add(cloth);
  // l'étiquette s'enroule : une part sur le verre, le reste encore droit
  const lm = phys('#ffffff', { map: deco(), roughness: 0.62, side: THREE.DoubleSide });
  const lab = mesh(new THREE.BufferGeometry(), lm);
  root.add(lab);
  let last = -1;
  const set = ({ label, cloth: c, flat = 0 }: { label: number; cloth: number; flat?: number }) => {
    cloth.visible = c > 0.01;
    cloth.position.y = (1 - c) * 1.6;
    cloth.scale.setScalar(lerp(1.25, 1, c));
    plain.visible = c < 0.9;
    lab.visible = label > 0.002;
    const key = label + flat * 7;
    if (lab.visible && key !== last) {
      last = key;
      const nx = 120;
      const seen = Math.min(1, label + 0.2 * Math.min(1, label * 8) * Math.min(1, (1 - label) * 5)); // seul un court pan reste à poser
      const pos: number[] = [];
      const uv: number[] = [];
      const idx: number[] = [];
      const C = Math.PI * 2 * LABEL.r;
      for (let i = 0; i <= nx; i++) {
        const u = (i / nx) * seen;
        const on = Math.min(u, label);
        const a = Math.PI + on * Math.PI * 2; // la couture est derrière
        let x = Math.sin(a) * LABEL.r;
        let z = Math.cos(a) * LABEL.r;
        if (u > label) {
          const d = (u - label) * C;
          x += Math.cos(a) * d;
          z -= Math.sin(a) * d;
        }
        for (const y of [LABEL.y0, LABEL.y1]) pos.push(x, y, z);
        uv.push(u, 0, u, 1);
        if (i < nx) {
          const b = i * 2;
          idx.push(b, b + 2, b + 1, b + 1, b + 2, b + 3);
        }
      }
      const g = new THREE.BufferGeometry();
      g.setAttribute('position', new THREE.Float32BufferAttribute(pos, 3));
      g.setAttribute('uv', new THREE.Float32BufferAttribute(uv, 2));
      g.setIndex(idx);
      g.computeVertexNormals();
      lab.geometry.dispose();
      lab.geometry = g;
    }
  };
  set({ label: 0, cloth: 0 });
  return { root, set };
};

// ---------------------------------------------------------------- la boutique
export const makeCounter = () => {
  const g = new THREE.Group();
  const top = phys(PAL.bois, { roughness: 0.62, clearcoat: 0.12, clearcoatRoughness: 0.5, map: cv(1024, 256, (c) => {
    c.fillStyle = '#ffffff';
    c.fillRect(0, 0, 1024, 256);
    for (let i = 0; i < 90; i++) {
      c.strokeStyle = `rgba(90,40,15,${0.05 + 0.12 * rnd(i)})`;
      c.lineWidth = 1 + 3 * rnd(i + 5);
      c.beginPath();
      const y = rnd(i + 9) * 256;
      c.moveTo(0, y);
      c.bezierCurveTo(300, y + 26 * (rnd(i + 2) - 0.5), 700, y + 26 * (rnd(i + 3) - 0.5), 1024, y + 10 * (rnd(i + 4) - 0.5));
      c.stroke();
    }
  }) });
  g.add(mesh(new RoundedBoxGeometry(16, 0.34, 3.3, 5, 0.12), top, [0, -0.17, 0]));
  const front = phys(PAL.nuit, { roughness: 0.6 });
  g.add(mesh(new THREE.BoxGeometry(15.6, 9, 2.8), front, [0, -4.8, 0]));
  return g;
};
export const makeCurtain = () => {
  const g = new THREE.Group();
  const mat = phys('#222D72', { roughness: 0.66, sheen: 0.7, sheenRoughness: 0.42, sheenColor: new THREE.Color('#5D6DD6'), side: THREE.DoubleSide });
  const W = 9;
  const mk = (side: 1 | -1) => {
    const o = mesh(new THREE.PlaneGeometry(W, 22, 260, 1), mat);
    o.receiveShadow = false;
    o.castShadow = false;
    g.add(o);
    let last = -1;
    return (open: number) => {
      if (open === last) return;
      last = open;
      const p = o.geometry.getAttribute('position') as THREE.BufferAttribute;
      const w = lerp(W, 1.7, open); // le rideau se tasse
      for (let i = 0; i < p.count; i++) {
        const c = i % 261;
        const u = c / 260;
        const s = u * 30;
        const fold = Math.sin(s * 2.1) * 0.5 + Math.sin(s * 3.7 + 1.3) * 0.22 + Math.sin(s * 0.9 + 0.5) * 0.3;
        p.setX(i, side * (u * w + (W - w)) );
        p.setZ(i, fold * lerp(0.42, 0.9, open));
      }
      p.needsUpdate = true;
      o.geometry.computeVertexNormals();
    };
  };
  const l = mk(-1);
  const r = mk(1);
  return { root: g, set: (open: number) => { l(open); r(open); } };
};
export const makeWall = () => {
  const g = new THREE.Group();
  const wall = mesh(new THREE.PlaneGeometry(40, 26), phys(PAL.corail, { roughness: 0.92 }));
  wall.castShadow = false;
  g.add(wall);
  // vans tressés, comme sur les murs des boutiques de Dakar
  const tray = (x: number, y: number, r: number, a: string, b: string, c: string) => {
    const t = cv(512, 512, (k) => {
      for (let i = 0; i < 26; i++) {
        const rr = 256 * (1 - i / 26);
        k.fillStyle = [a, a, b, a, c, a, a, b][i % 8];
        k.beginPath();
        k.arc(256, 256, rr, 0, 7);
        k.fill();
        k.strokeStyle = 'rgba(60,25,10,.35)';
        k.lineWidth = 2.4;
        k.stroke();
        for (let j = 0; j < 90; j++) {
          const q = (j / 90) * Math.PI * 2 + i * 0.2;
          k.beginPath();
          k.moveTo(256 + Math.cos(q) * rr, 256 + Math.sin(q) * rr);
          k.lineTo(256 + Math.cos(q + 0.03) * (rr - 9.5), 256 + Math.sin(q + 0.03) * (rr - 9.5));
          k.strokeStyle = 'rgba(60,25,10,.16)';
          k.stroke();
        }
      }
    });
    const m = phys('#ffffff', { map: t, roughness: 0.85 });
    const prof2 = [[0, 0], [0.55, 0.02], [0.85, 0.12], [1, 0.3], [1.03, 0.3], [0.98, 0.1]].map(([p, q]) => new THREE.Vector2(p, q));
    const geo = new THREE.LatheGeometry(new THREE.SplineCurve(prof2).getPoints(40), 64);
    const P = geo.getAttribute('position') as THREE.BufferAttribute;
    const uv: number[] = [];
    for (let i = 0; i < P.count; i++) uv.push(0.5 + P.getX(i) * 0.48, 0.5 + P.getZ(i) * 0.48);
    geo.setAttribute('uv', new THREE.Float32BufferAttribute(uv, 2));
    m.side = THREE.DoubleSide;
    const o = mesh(geo, m, [x, y, 0.06], r);
    o.rotation.x = Math.PI / 2;
    g.add(o);
  };
  tray(-3.3, 2.6, 1.25, '#EBCB93', PAL.navy, PAL.corail);
  tray(3.1, 3.7, 1.55, '#EBCB93', '#8E2030', PAL.navy);
  tray(3.9, 0.2, 0.95, '#EBCB93', PAL.navy, '#8E2030');
  tray(-4.5, -0.9, 1.05, '#EBCB93', '#8E2030', PAL.navy);
  return g;
};
/** Le mur de bouteilles derrière le rideau. */
export const makeShelves = () => {
  const g = new THREE.Group();
  const wood = phys(PAL.boisFonce, { roughness: 0.6 });
  const back = mesh(new THREE.PlaneGeometry(30, 26), phys('#2A1210', { roughness: 0.95 }), [0, 0, -1.2]);
  back.castShadow = false;
  g.add(back);
  const b = makeBottle(28);
  b.set({ label: 1, cloth: 1 });
  const slots: V3[] = [];
  for (let r = 0; r < 6; r++) {
    const y = -5.4 + r * 3.0;
    g.add(mesh(new THREE.BoxGeometry(26, 0.22, 2), wood, [0, y - 0.11, 0]));
    for (let c = 0; c < 13; c++) slots.push([(c - 6) * 1.52, y, 0.15]);
  }
  b.root.updateMatrixWorld(true);
  const m4 = new THREE.Matrix4();
  b.root.traverse((o) => {
    const q = o as THREE.Mesh;
    if (!q.isMesh || !q.visible || (q.parent && !q.parent.visible)) return;
    const inst = new THREE.InstancedMesh(q.geometry, q.material as THREE.Material, slots.length);
    slots.forEach((s, i) => {
      m4.makeTranslation(...s).multiply(new THREE.Matrix4().makeRotationY((rnd(i) - 0.5) * 0.3)).multiply(q.matrixWorld);
      inst.setMatrixAt(i, m4);
    });
    inst.castShadow = false;
    g.add(inst);
  });
  return g;
};

// ---------------------------------------------------------------- le studio : un rouleau de papier blanc
export const PAPER = { z: -1.45, top: 9, r: 1.0 };
const paperPath = () => {
  // du haut, derrière la bouteille, puis sur le comptoir, puis devant
  const p: V3[] = [];
  for (let i = 0; i <= 40; i++) p.push([0, lerp(PAPER.top, PAPER.r + 0.02, i / 40), PAPER.z]);
  for (let i = 1; i <= 24; i++) {
    const a = (i / 24) * (Math.PI / 2);
    p.push([0, PAPER.r + 0.02 - PAPER.r * Math.sin(a), PAPER.z + PAPER.r - PAPER.r * Math.cos(a)]);
  }
  for (let i = 1; i <= 20; i++) p.push([0, 0.02, lerp(PAPER.z + PAPER.r, 1.72, i / 20)]);
  for (let i = 1; i <= 8; i++) {
    const a = (i / 8) * (Math.PI / 2);
    p.push([0, 0.02 - 0.14 * (1 - Math.cos(a)), 1.72 + 0.14 * Math.sin(a)]);
  }
  for (let i = 1; i <= 20; i++) p.push([0, lerp(-0.12, -9, i / 20), 1.86]);
  return p;
};
export const makePaper = () => {
  const g = new THREE.Group();
  const path = paperPath();
  const acc = [0];
  for (let i = 1; i < path.length; i++) acc.push(acc[i - 1] + Math.hypot(path[i][1] - path[i - 1][1], path[i][2] - path[i - 1][2]));
  const len = acc[acc.length - 1];
  const at = (s: number): V3 => {
    let j = 1;
    while (j < path.length - 1 && acc[j] < s) j++;
    const t = clamp((s - acc[j - 1]) / (acc[j] - acc[j - 1]));
    return [0, lerp(path[j - 1][1], path[j][1], t), lerp(path[j - 1][2], path[j][2], t)];
  };
  const mat = phys('#ffffff', { roughness: 0.95, side: THREE.DoubleSide, emissive: new THREE.Color('#ffffff'), emissiveIntensity: 0.42 });
  const sheet = mesh(new THREE.BufferGeometry(), mat);
  sheet.castShadow = false;
  const roll = mesh(new THREE.CylinderGeometry(1, 1, 15, 48), phys('#ffffff', { roughness: 0.9 }));
  roll.rotation.z = Math.PI / 2;
  g.add(sheet, roll);
  return {
    root: g,
    len,
    at,
    /** p : 0 rien, 1 tout déroulé. */
    set: (p: number) => {
      g.visible = p > 0.001;
      if (!g.visible) return;
      const L = p * len;
      const n = 150;
      const pos: number[] = [];
      const idx: number[] = [];
      for (let i = 0; i <= n; i++) {
        const q = at((L * i) / n);
        pos.push(-7.5, q[1], q[2], 7.5, q[1], q[2]);
        if (i < n) idx.push(i * 2, i * 2 + 1, i * 2 + 2, i * 2 + 1, i * 2 + 3, i * 2 + 2);
      }
      const geo = new THREE.BufferGeometry();
      geo.setAttribute('position', new THREE.Float32BufferAttribute(pos, 3));
      geo.setIndex(idx);
      geo.computeVertexNormals();
      sheet.geometry.dispose();
      sheet.geometry = geo;
      const e = at(L);
      const e0 = at(Math.max(0, L - 0.05));
      const R = lerp(0.62, 0.12, p);
      // le rouleau est du côté visible du papier
      const ty = e[1] - e0[1];
      const tz = e[2] - e0[2];
      const l = Math.hypot(ty, tz) || 1;
      roll.position.set(0, e[1] + (-tz / l) * -R, e[2] + (ty / l) * -R);
      roll.scale.set(R, 1, R);
      roll.visible = p < 0.995;
    },
  };
};

// ---------------------------------------------------------------- hibiscus
export const makeFlower = () => {
  const g = new THREE.Group();
  const petal = new THREE.SphereGeometry(1, 28, 18);
  const p = petal.getAttribute('position') as THREE.BufferAttribute;
  for (let i = 0; i < p.count; i++) {
    const x = p.getX(i);
    const y = p.getY(i);
    const z = p.getZ(i);
    const v = (y + 1) / 2;
    const w = 0.12 + 0.62 * Math.pow(v, 0.7) * (1 - 0.18 * v);
    p.setXYZ(i, x * w + 0.05 * Math.sin(v * 6) * v, v * 1.15, z * 0.06 + 0.34 * v * v + 0.07 * Math.sin(x * 7) * v);
  }
  petal.computeVertexNormals();
  const m = phys(PAL.corail, { roughness: 0.6, sheen: 0.8, sheenRoughness: 0.4, sheenColor: new THREE.Color('#ffb3a6'), side: THREE.DoubleSide });
  const petals: THREE.Mesh[] = [];
  for (let i = 0; i < 5; i++) {
    const o = mesh(petal, m);
    const h = new THREE.Group();
    h.rotation.z = (i / 5) * Math.PI * 2;
    h.add(o);
    petals.push(o);
    g.add(h);
  }
  g.add(mesh(sph(20, 14), phys('#7C0F2C', { roughness: 0.6 }), [0, 0, 0.1], [0.22, 0.22, 0.14]));
  const st = mesh(tubeGeo([[0, 0, 0.1], [0.02, 0.06, 0.5], [0.05, 0.16, 0.86]], 0.045, 20, 10), phys('#F2C14B', { roughness: 0.6 }));
  g.add(st);
  for (let i = 0; i < 12; i++) g.add(mesh(sph(10, 8), phys('#F2C14B', { roughness: 0.6 }), [0.03 + Math.cos(i * 2.4) * 0.09, 0.09 + (i % 4) * 0.02 + Math.sin(i * 2.4) * 0.09, 0.55 + i * 0.03], 0.035));
  return { root: g, set: (open: number) => { petals.forEach((q) => (q.rotation.x = lerp(1.25, 0.12, open))); g.scale.setScalar(Math.max(0.001, open)); } };
};
