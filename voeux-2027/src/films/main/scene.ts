// La scène, image par image : quatre traits (A, B, C bleu marine ou blancs, K corail) qui deviennent tout le reste.
import { approach, arc, clamp, digit, follow, lerp, N, place, poly, pose, rnd, settle, shape, track, type Pose, type Shape, type Track, type V2 } from './trait';

export const FPS = 30;
export const BPM = 100;
export const beat = (n: number) => Math.round((n * 60 * FPS) / BPM);

export const T = {
  three: beat(2),
  two: beat(4),
  one: beat(6),
  turn: beat(8), // minuit : 2027
  door: beat(11.5), // le jour se lève dans le 0
  dive: beat(12), // la caméra passe dans le 0
  day: beat(13.5),
  swap: beat(13.5) - 5, // le 0 est passé : on est de l'autre côté
  hello: beat(14),
  cap: beat(17.5),
  marque: beat(22),
  site: beat(26),
  commu: beat(30),
  result: beat(34),
  launch: beat(38), // la flèche part
  claim: beat(42), // la rafale, puis 2027
  lockup: beat(47), // 2027 redevient le logo
  end: beat(47) + 96,
} as const;

export const COL = { night: '#141B4D', day: '#F7F8FC', navy: '#2A3680', logoNavy: '#252F60', coral: '#E9443F', white: '#EEF1FF', mid: '#3E4DAE' };

export type Stroke = { p: Pose; c: [number, number, number]; closed?: boolean; a?: number };
export type Cap = { x0: number; y0: number; z0: number; x1: number; y1: number; z1: number; r: number; c: [number, number, number] };
export type Cam = { x: number; y: number; dist: number; yaw: number; pitch: number; roll: number };
export type SceneState = { strokes: Stroke[]; caps: Cap[]; cam: Cam; ground: string; door: number; flat: number; wall: number; ox: number; oy: number; fast?: number; inner?: SceneState };

export const FOV = 30;
export const D0 = 960 / Math.tan((FOV / 2) * (Math.PI / 180));

const hex = (h: string): [number, number, number] => [1, 3, 5].map((i) => parseInt(h.slice(i, i + 2), 16) / 255) as [number, number, number];
const mixC = (a: [number, number, number], b: [number, number, number], p: number) => a.map((v, i) => lerp(v, b[i], p)) as [number, number, number];
const C = Object.fromEntries(Object.entries(COL).map(([k, v]) => [k, hex(v)])) as Record<keyof typeof COL, [number, number, number]>;

// ---- positions des chiffres ----
const GX = 236; // demi-écart entre colonnes
const GY = 330; // demi-écart entre lignes
const tl = (s: Shape, z = 0) => place(s, -GX, GY, 1, z);
const tr = (s: Shape, z = 0) => place(s, GX, GY, 1, z);
const bl = (s: Shape, z = 0) => place(s, -GX, -GY, 1, z);
const br = (s: Shape, z = 0) => place(s, GX, -GY, 1, z);

// ---- le logo : la ligne de centre du « nc » (repère du fichier, y vers le bas) ----
export const LOGO_K = 0.42; // px à l'écran par px du fichier
export const LOGO_Y = 40; // hauteur du centre du signe
const LCX = 955.5;
const LCY = 411.5;
const L = (x: number, y: number): V2 => [(x - LCX) * LOGO_K, (LCY - y) * LOGO_K + LOGO_Y];
const nPath: V2[] = [
  L(440.5, 719),
  L(440.5, 312),
  ...arc(664, -312, 223.5, 180, 0).map(([x, y]) => L(x, -y)),
  L(887.5, 435),
  ...arc(1186, -435, 298.5, 180, 338).map(([x, y]) => L(x, -y)),
];
const cPath: V2[] = arc(1186, -387, 299.5, 18.5, 127.5).map(([x, y]) => L(x, -y));
const slice = (p: V2[], a: number, b: number): V2[] => {
  const acc = [0];
  for (let i = 1; i < p.length; i++) acc.push(acc[i - 1] + Math.hypot(p[i][0] - p[i - 1][0], p[i][1] - p[i - 1][1]));
  const len = acc[acc.length - 1];
  return Array.from({ length: 120 }, (_, k) => {
    const s = len * lerp(a, b, k / 119);
    let j = 1;
    while (j < p.length - 1 && acc[j] < s) j++;
    const t = (s - acc[j - 1]) / (acc[j] - acc[j - 1] || 1);
    return [lerp(p[j - 1][0], p[j][0], t), lerp(p[j - 1][1], p[j][1], t)] as V2;
  });
};
const LR = 88 * LOGO_K;

// ---- formes des vœux ----
const OY = 130; // centre des objets (le texte est dessous)
const dot = (x: number, y: number, r: number, z = 0) => shape([[x - 1, y], [x + 1, y]], { r, z });
const ring = (x: number, y: number, R: number, r: number, z = 0, a0 = 90) => shape(arc(x, y, R, a0, a0 + 360), { r, z });
const seg = (x0: number, y0: number, x1: number, y1: number, r: number, z = 0) => shape([[x0, y0], [x1, y1]], { r, z });
const heart = (x: number, y: number, k: number, r: number, z = 0) => {
  // de la pointe basse, par la droite, jusqu'à la pointe basse
  const h: V2[] = [];
  for (let i = 0; i <= 120; i++) {
    const t = Math.PI + (2 * Math.PI * i) / 120;
    h.push([x - k * 16 * Math.sin(t) ** 3, y + k * (13 * Math.cos(t) - 5 * Math.cos(2 * t) - 2 * Math.cos(3 * t) - Math.cos(4 * t) + 2.5)]);
  }
  return shape(h, { r, z });
};
const needleR = (s: number) => 7 + 45 * Math.pow(1 - Math.abs(2 * s - 1), 0.85);
const bubble = (x: number, y: number, w: number, h: number, r: number) =>
  shape(
    poly(
      [
        [x + 30, y - h / 2],
        [x - w / 2 + 214, y - h / 2, 16],
        [x - w / 2 + 92, y - h / 2 - 92, 15],
        [x - w / 2 + 92, y - h / 2, 16],
        [x - w / 2, y - h / 2, 96],
        [x - w / 2, y + h / 2, 96],
        [x + w / 2, y + h / 2, 96],
        [x + w / 2, y - h / 2, 96],
      ],
      true,
    ),
    { r },
  );
const frame = (x: number, y: number, w: number, h: number, r: number) =>
  shape(poly([[x, y - h / 2], [x - w / 2, y - h / 2, 62], [x - w / 2, y + h / 2, 62], [x + w / 2, y + h / 2, 62], [x + w / 2, y - h / 2, 62]], true), { r });
const shoulders = (x: number, y: number, k = 1) => shape(arc(x, y, 78 * k, 180, 0, 104 * k), { r: 27 * k });
const lid = (up: 1 | -1, open = 1) => shape(arc(0, OY - up * 330 * open + up * 10, 500, up > 0 ? 134 : 226, up > 0 ? 46 : 314), { r: 34, z: 30 });

const W = { x: 0, y: OY, w: 760, h: 560 };
const PEOPLE = [-250, 0, 250];
const PY = OY - 346;
const BUB = { x: 30, y: OY + 180, w: 570, h: 370 };
const BASE = OY - 300;

const FX = [-354, -118, 118, 354]; // 2 0 2 7 sur une ligne
const FY = 34;
const FK = 0.575;
const line = (d: 0 | 2 | 7, i: number) => place(digit(d, 64), FX[i], FY, FK);

// ---- la vie des quatre traits ----
const nightA: Track = track([
  { t: -40, s: tl(digit(2)) },
  { t: T.three - 14, s: place(digit(2), -1080, 1000, 1.1, -300), hl: 7, bulge: 60 },
  { t: T.turn - 9, s: tl(digit(2)), hl: 4.6, wave: 3, bulge: 60 },
]);
const A: Track = track([
  { t: -40, s: shape(arc(0, OY + 400, 62, 242, -62), { r: 26 }) }, // l'anneau de la boussole
  { t: T.marque - 12, s: lid(1) },
  { t: T.site - 12, s: frame(W.x, W.y, W.w, W.h, 27) },
  { t: T.commu - 12, s: bubble(BUB.x, BUB.y, BUB.w, BUB.h, 32) },
  { t: T.result - 12, s: seg(245, BASE + 40, 245, BASE + 520, 62) },
  { t: T.launch - 2, s: seg(245, -1900, 245, -1300, 60), hl: 5.5, wave: 0, bulge: 0 },
  { t: T.launch + 26, s: seg(-420, -2000, -420, -1500, 40), hl: 3, wave: 0, bulge: 0 },
  { t: T.claim - 16, s: line(2, 0), hl: 5.2, wave: 4, bulge: 60 },
  { t: T.lockup - 6, s: shape(slice(nPath, 0, 0.352), { r: LR }), hl: 6.5, wave: 5, bulge: 90 },
]);
const nightB: Track = track([
  { t: -40, s: tr(digit(0)) },
  { t: T.three - 12, s: place(digit(0), 1080, 960, 1.1, -300), hl: 7, bulge: 60 },
  { t: T.turn - 7, s: tr(digit(0)), hl: 4.6, wave: 3, bulge: 60 },
]);
const B: Track = track([
  { t: -40, s: ring(0, OY, 292, 50) },
  { t: T.marque - 13, s: ring(0, OY, 128, 44, 0) },
  { t: T.site - 11, s: ring(-205, OY - 62, 84, 25, 0) },
  { t: T.commu - 11, s: dot(PEOPLE[0], PY + 178, 55) },
  { t: T.result - 10, s: seg(0, BASE + 40, 0, BASE + 330, 62) },
  { t: T.launch, s: seg(0, -1900, 0, -1300, 60), hl: 5.5, wave: 0, bulge: 0 },
  { t: T.launch + 26, s: seg(-140, -2000, -140, -1500, 40), hl: 3, wave: 0, bulge: 0 },
  { t: T.claim - 14, s: line(0, 1), hl: 5.2, wave: 4, bulge: 60 },
  { t: T.lockup - 5, s: shape(slice(nPath, 0.345, 0.625), { r: LR }), hl: 6.5, wave: 5, bulge: 90 },
]);
const nightC: Track = track([
  { t: -40, s: bl(digit(2)) },
  { t: T.three - 10, s: place(digit(2), -1080, -1000, 1.1, -300), hl: 7, bulge: 60 },
  { t: T.turn - 5, s: bl(digit(2)), hl: 4.6, wave: 3, bulge: 60 },
]);
const Cc: Track = track([
  { t: -40, s: dot(0, OY, 34, 84) }, // le pivot
  { t: T.marque - 11, s: lid(-1) },
  { t: T.site - 10, s: seg(-W.w / 2, W.y + 158, W.w / 2, W.y + 158, 22) },
  { t: T.commu - 10, s: shoulders(PEOPLE[0], PY) },
  { t: T.result - 11, s: seg(-245, BASE + 40, -245, BASE + 170, 62) },
  { t: T.launch - 1, s: seg(-245, -1900, -245, -1300, 60), hl: 5.5, wave: 0, bulge: 0 },
  { t: T.launch + 26, s: seg(130, -2000, 130, -1500, 40), hl: 3, wave: 0, bulge: 0 },
  { t: T.claim - 12, s: line(2, 2), hl: 5.2, wave: 4, bulge: 60 },
  { t: T.lockup - 4, s: shape(slice(nPath, 0.618, 1), { r: LR, capB: 0.02 }), hl: 6.5, wave: 5, bulge: 90 },
]);
const big = (d: 1 | 2 | 3) => place(digit(d), 0, 0, 1.92);
const arrowPath = () => {
  // une montée qui accélère
  const p: V2[] = [];
  for (let i = 0; i <= 50; i++) {
    const u = i / 50;
    p.push([lerp(-372, 330, u), OY - 40 + 420 * Math.pow(u, 1.7)]);
  }
  return shape(p, { r: 36, z: 130 });
};
const nightK: Track = track([
  { t: -40, s: br(digit(6)) },
  { t: T.three - 11, s: big(3), hl: 5.5, wave: 5 },
  { t: T.two - 11, s: big(2), hl: 5.5, wave: 5 },
  { t: T.one - 11, s: big(1), hl: 5.5, wave: 5 },
  { t: T.turn - 9, s: br(digit(7)), hl: 4.6, wave: 4, bulge: 200 },
]);
const K: Track = track([
  { t: -40, s: shape([[-12, OY - 186], [12, OY + 186]], { r: needleR, z: 44 }) },
  { t: T.marque - 12, s: dot(0, OY, 60, 26) },
  { t: T.site - 12, s: seg(-W.w / 2 + 30, W.y + 158, -W.w / 2 + 40, W.y + 158, 23, 22), hl: 5 },
  { t: T.site + 2, s: seg(-W.w / 2 + 30, W.y + 158, W.w / 2 - 34, W.y + 158, 23, 22), hl: 7, wave: 0, bulge: 0 },
  { t: T.site + 24, s: seg(46, W.y - 166, 226, W.y - 166, 42, 20), hl: 6, bulge: 90 },
  { t: T.commu - 12, s: heart(BUB.x, BUB.y, 7.6, 34, 30) },
  { t: T.result - 12, s: arrowPath() },
  { t: T.launch - 4, s: shape([[0, OY - 260], [0, OY + 330]], { r: 40, z: 60 }), hl: 7, wave: 3 },
  { t: T.claim - 11, s: line(7, 3), hl: 6, wave: 5 },
  { t: T.lockup - 6, s: shape(cPath, { r: LR, capA: 0.02, capB: 0.02 }), hl: 6.5, wave: 5, bulge: 90 },
]);

/** Un trait de passage : il pousse depuis son milieu, puis se rétracte. */
const extra = (sh: Shape, f: number, a: number, b: number, hl = 5): Pose | null => {
  const g = approach(f, a, hl) * (1 - settle(f, b, 4));
  if (g < 0.01) return null;
  return pose([{ t: 0, s: { ...sh, len: Math.max(0.5, sh.len * g), r: sh.r.map((v) => v * Math.min(1, g * 1.15)) } }], 0);
};

const move = (p: Pose, dx: number, dy: number, dz = 0): Pose => ({ ...p, x: p.x.map((v) => v + dx), y: p.y.map((v) => v + dy), z: p.z.map((v) => v + dz) });
const rotate = (p: Pose, cx: number, cy: number, deg: number): Pose => {
  const a = (deg * Math.PI) / 180;
  const c = Math.cos(a);
  const n = Math.sin(a);
  const x = new Float32Array(N);
  const y = new Float32Array(N);
  for (let i = 0; i < N; i++) {
    x[i] = cx + (p.x[i] - cx) * c - (p.y[i] - cy) * n;
    y[i] = cy + (p.x[i] - cx) * n + (p.y[i] - cy) * c;
  }
  return { ...p, x, y };
};
const scaleP = (p: Pose, cx: number, cy: number, kx: number, ky = kx, kr = 1): Pose => ({ ...p, x: p.x.map((v) => cx + (v - cx) * kx), y: p.y.map((v) => cy + (v - cy) * ky), r: p.r.map((v) => v * kr) });

/** Un feu d'artifice fait du même trait : des bâtonnets qui filent, ralentissent et s'éteignent. */
const burst = (f: number, t0: number, cx: number, cy: number, cz: number, n: number, R: number, r: number, cols: [number, number, number][], seed: number, life = 54, fall = 0, keep?: (x: number, y: number) => boolean): Cap[] => {
  const t = f - t0;
  if (t <= 0 || t > life) return [];
  const out: Cap[] = [];
  for (let i = 0; i < n; i++) {
    const inner = i % 3 === 2;
    const a = (i / n) * 2 * Math.PI + rnd(seed + i) * 0.16;
    const k = (inner ? 0.56 : 1) * (0.86 + 0.28 * rnd(seed + i * 3.1));
    const zz = (rnd(seed + i * 7.7) - 0.5) * R * 0.9;
    const h = R * k * (1 - Math.exp(-t / 7.5));
    const q = R * k * (1 - Math.exp(-Math.max(0, t - 5) / 9.5));
    const lf = keep && !keep(cx + Math.cos(a) * R * k, cy + Math.sin(a) * R * k) ? 17 : life;
    const end = clamp((t - lf * 0.45) / (lf * 0.55));
    const g = -fall * Math.pow(Math.max(0, t - 6), 1.7) * 0.05;
    const rr = r * (inner ? 0.8 : 1) * (1 - end * end);
    if (rr < 0.4) continue;
    out.push({ x0: cx + Math.cos(a) * q, y0: cy + Math.sin(a) * q + g, z0: cz + (zz * q) / R, x1: cx + Math.cos(a) * h, y1: cy + Math.sin(a) * h + g, z1: cz + (zz * h) / R, r: rr, c: cols[i % cols.length] });
  }
  return out;
};

/** Le zoom de la caméra qui passe dans le 0 ; il continue au-delà, pour que le nouveau monde grandisse du même élan. */
const zoomIn = (f: number) => {
  const p = f < T.dive - 6 ? 0 : Math.min(1, (f - (T.dive - 6)) / (T.day - T.dive + 7));
  const e = p * p * (3 - 2 * p);
  return Math.exp(Math.log(15) * (Math.pow(p, 1.5) * 0.6 + e * 0.4)) * Math.exp(Math.max(0, f - T.day - 1) / 5);
};
export const sceneAt = (f: number): SceneState => {
  if (f >= T.swap) return world(f, false);
  const n = world(f, true);
  if (f > T.door - 5) n.inner = world(f, false);
  return n;
};
const world = (f: number, night: boolean): SceneState => {
  const caps: Cap[] = [];
  const strokes: Stroke[] = [];
  const navy = mixC(C.navy, C.logoNavy, settle(f, T.lockup, 6));
  const base = night ? C.white : navy;
  let a = pose(night ? nightA : A, f);
  let b = pose(night ? nightB : B, f);
  let c = pose(night ? nightC : Cc, f);
  let k = pose(night ? nightK : K, f);

  // ---- la nuit : des traits flottants, poussés à chaque battement ----
  if (night) {
    let push = 0;
    for (const t of [T.three, T.two, T.one, T.turn]) push += approach(f, t - 2, 9) * (t === T.turn ? 260 : 110);
    for (let i = 0; i < 64; i++) {
      const a0 = rnd(i + 1) * Math.PI * 2;
      const d0 = 420 + rnd(i + 21) * 900;
      const z = -900 + rnd(i + 51) * 1300;
      const d = d0 + push * (0.5 + rnd(i + 5)) + f * 0.9;
      const x = Math.cos(a0) * d * 0.8;
      const y = Math.sin(a0) * d * 1.25;
      const l = 16 + rnd(i + 90) * 40;
      const w = 7 + rnd(i + 33) * 9;
      const col = i % 9 === 0 ? C.coral : i % 5 === 0 ? C.white : C.mid;
      caps.push({ x0: x, y0: y, z0: z, x1: x + Math.cos(a0) * l, y1: y + Math.sin(a0) * l, z1: z, r: w, c: col });
    }
    const wc = [C.white, C.coral, C.mid];
    caps.push(...burst(f, T.turn + 1, 0, 0, -260, 34, 1080, 17, wc, 3, 60));
    caps.push(...burst(f, T.turn + 16, -330, 640, -420, 22, 470, 12, [C.coral, C.white], 40, 50, 1));
    caps.push(...burst(f, T.turn + 27, 360, -690, -420, 22, 460, 12, [C.white, C.mid], 80, 50, 1));
    caps.push(...burst(f, T.turn + 38, 330, 760, -520, 20, 400, 11, [C.coral, C.white], 120, 46, 1));
    caps.push(...burst(f, T.turn + 47, -360, -760, -520, 20, 400, 11, [C.white, C.coral], 160, 46, 1));
  }

  // ---- cap clair : l'aiguille cherche, puis trouve ----
  if (!night && f < T.site) {
    const g = settle(f, T.day + 4, 10);
    const t = Math.max(0, f - T.cap + 12);
    const search = -28 * Math.sin((f - T.day) / 7) * Math.exp(-Math.max(0, f - T.cap) / 40);
    const ang = (200 - (f - T.day) * 4.2) * (1 - settle(f, T.day + 2, 14)) + (search * (1 - settle(f, T.cap + 4, 10)) - 34 * settle(f, T.cap - 8, 6)) * g + (t > 0 ? 9 * Math.exp(-t / 15) * Math.sin(t / 4.2) : 0);
    const away = 1 - settle(f, T.marque - 14, 6);
    // posée, elle tremble encore un peu, comme une vraie aiguille
    const tremble = settle(f, T.cap + 14, 8) * (2.6 * Math.sin((f - T.cap) / 6.2) + 1.1 * Math.sin((f - T.cap) / 3.7));
    k = rotate(k, 0, OY, (ang + tremble) * away);
  }
  // ---- marque remarquée : l'œil cligne et regarde ----
  if (f > T.marque - 10 && f < T.site + 10) {
    const on = settle(f, T.marque, 5) * (1 - settle(f, T.site - 13, 5));
    const look = follow(f, [[0, 0], [T.marque + 12, -72, 4], [T.marque + 27, 70, 4.5], [T.marque + 46, 0, 5]]) * on;
    const drop = follow(f, [[0, 0], [T.marque + 12, 18, 4], [T.marque + 27, -26, 4.5], [T.marque + 46, 0, 5]]) * on;
    b = move(b, look * 0.9, drop);
    k = move(k, look * 1.16, drop * 1.1);
    const tb = f - (T.marque + 22);
    const blink = 1 - 0.93 * Math.exp(-(tb * tb) / 9) * on;
    a = scaleP(a, 0, OY - 10, 1, blink);
    c = scaleP(c, 0, OY + 10, 1, blink);
    b = scaleP(b, 0, OY, 1, Math.max(0.1, blink), Math.max(0.3, blink));
    k = scaleP(k, k.x[N >> 1], OY, 1, 1, Math.max(0.02, blink));
  }
  // ---- le site : on presse le bouton ----
  if (f > T.site + 30 && f < T.commu + 8) {
    const t = f - (T.site + 46);
    const dip = Math.exp(-(t * t) / 10);
    k = scaleP(move(k, 0, 0, -26 * dip), 136, W.y - 166, 1 - 0.1 * dip, 1 - 0.1 * dip, 1 - 0.1 * dip);
    // l'image de la page répond : elle fait un tour
  }
  // ---- le cœur bat ----
  if (f > T.commu && f < T.result) {
    const q = (f - T.commu - 14) / 18;
    const ph = q - Math.floor(q);
    const beatK = q > 0 ? 0.1 * (Math.exp(-((ph - 0.08) ** 2) / 0.006) + 0.6 * Math.exp(-((ph - 0.32) ** 2) / 0.008)) : 0;
    const on = 1 - settle(f, T.result - 14, 4);
    k = scaleP(k, BUB.x, BUB.y, 1 + beatK * on);
  }

  // ---- la flèche en vol : elle penche et prend de l'élan ----
  if (!night && f > T.launch && f < T.claim + 6) {
    const on = settle(f, T.launch + 6, 6) * (1 - settle(f, T.claim - 12, 5));
    const t = f - T.launch;
    k = rotate(move(k, Math.sin(t / 6.5) * 16 * on, (Math.sin(t / 9 + 1) * 14 + t * 0.9) * on), 0, OY, Math.sin(t / 6.5 + 0.9) * 3.4 * on);
  }

  strokes.push({ p: a, c: base }, { p: b, c: base }, { p: c, c: base });

  // ---- traits de passage ----
  const add = (sh: Shape, t0: number, t1: number, col = base, hl = 5) => {
    const e = extra(sh, f, t0, t1, hl);
    if (e) strokes.push({ p: e, c: col });
  };
  if (!night) {
    // les graduations de la boussole
    for (let i = 0; i < 12; i++) {
      if (i % 3 === 0) {
        const q = (i * 30 * Math.PI) / 180;
        const r0 = 212;
        add(seg(Math.sin(q) * r0, OY + Math.cos(q) * r0, Math.sin(q) * (r0 - 8), OY + Math.cos(q) * (r0 - 8), 15, 0), -40, T.marque - 14 + i * 0.3);
      }
    }
    // la page : trois points, deux lignes de texte
    for (let i = 0; i < 3; i++) add(dot(-306 + i * 58, W.y + 219, 15), T.site + 4 + i * 3, T.commu - 13);
    add(seg(-34, W.y + 38, 292, W.y + 38, 19), T.site + 15, T.commu - 12, C.mid);
    add(seg(-34, W.y - 38, 214, W.y - 38, 19), T.site + 20, T.commu - 11, C.mid);
    // la communauté : deux personnes, puis l'arrière-plan
    [1, 2].forEach((i) => {
      add(dot(PEOPLE[i], PY + 178, 55), T.commu + 10 + i * 9, T.result - 13, navy, 4.5);
      add(shoulders(PEOPLE[i], PY), T.commu + 8 + i * 9, T.result - 12, navy, 4.5);
    });
    // la pointe de la flèche
    const hOn = approach(f, T.result + 8, 4) * (1 - settle(f, T.claim - 13, 3));
    if (hOn > 0.02) {
      const m = N - 1;
      const dx = k.x[m] - k.x[m - 12];
      const dy = k.y[m] - k.y[m - 12];
      const an = (Math.atan2(dy, dx) * 180) / Math.PI;
      const l = 150 * hOn;
      const pt = (deg: number): V2 => [k.x[m] + l * Math.cos(((an + deg) * Math.PI) / 180), k.y[m] + l * Math.sin(((an + deg) * Math.PI) / 180)];
      const head = shape([pt(180 - 42), [k.x[m], k.y[m]], pt(180 + 42)], { r: k.r[m] * Math.min(1, hOn * 1.2), z: k.z[m] });
      strokes.push({ p: pose([{ t: 0, s: head }], 0), c: C.coral });
    }
  }
  strokes.push({ p: k, c: C.coral });

  // ---- le départ : la flèche monte, tout le reste file vers le bas ----
  if (f > T.launch - 6 && f < T.end) {
    // un flux continu : chaque trait retombe, puis revient par le haut tant que la montée dure
    const run = (q: number) => {
      const t = Math.max(0, q - T.launch + 4);
      return 82 * (t - 7 * (1 - Math.exp(-t / 7)));
    };
    const sp = clamp((run(f + 0.5) - run(f - 0.5)) / 82);
    const last = run(T.claim - 20);
    for (let i = 0; i < 40; i++) {
      const lane = (i % 2 ? 1 : -1) * (365 + rnd(i + 400) * 430);
      const z = -700 + rnd(i + 430) * 1000;
      const P = 3700;
      const u = run(f) * (0.75 + 0.5 * rnd(i + 470)) - rnd(i + 460) * P;
      const cycle = Math.floor(u / P);
      const start = (cycle * P + rnd(i + 460) * P) / (0.75 + 0.5 * rnd(i + 470));
      if (u < 0 || start > last) continue;
      const y = 1750 - (u - cycle * P);
      const len = 24 + 250 * sp;
      caps.push({ x0: lane, y0: y, z0: z, x1: lane, y1: y + len, z1: z, r: 7 + rnd(i + 480) * 9, c: i % 4 === 0 ? C.coral : i % 3 === 0 ? C.mid : navy });
    }
    // la rafale de la nouvelle année
    const cols = [C.coral, navy, C.mid];
    caps.push(...burst(f, T.claim - 1, 0, FY, -240, 40, 1000, 16, cols, 220, 74, 0.6, (x, y) => Math.abs(x) > 620 || y < 60 || y > 760));
    caps.push(...burst(f, T.claim + 18, -290, -540, -300, 22, 400, 13, [C.coral, navy], 260, 50, 0.8));
    caps.push(...burst(f, T.claim + 33, 300, -650, -300, 22, 400, 13, [navy, C.coral, C.mid], 300, 50, 0.8));
    caps.push(...burst(f, T.claim + 45, 0, 990, -300, 24, 290, 12, [C.coral, C.mid], 340, 44, 0));
  }

  // ---- caméra ----
  const cam: Cam = {
    x: follow(f, [[0, 0]]),
    y: 0,
    dist: D0 * follow(f, [[0, 1.02], [T.three - 10, 0.97, 9], [T.turn - 6, 1.05, 5], [T.turn + 12, 0.98, 22]]),
    yaw: follow(f, [[-30, -16], [-20, -3, 16], [T.three - 6, 9, 11], [T.two - 6, -9, 11], [T.one - 6, 7, 11], [T.turn - 8, -5, 9], [T.turn + 20, 3, 18], [T.dive - 4, 0, 8]]),
    pitch: follow(f, [[-30, 9], [-20, 3, 16], [T.three - 6, -4, 11], [T.two - 6, 4, 11], [T.one - 6, -3, 11], [T.turn - 8, 3, 9], [T.dive - 4, 0, 8]]),
    roll: 0,
  };
  let ox = 0;
  let oy = 0;
  const lead = 1 - Math.pow(1 - clamp((f - (T.dive - 6)) / (T.day - T.dive + 7)), 3);
  if (night) {
    cam.dist /= zoomIn(f);
    cam.x = lerp(cam.x, GX, lead);
    cam.y = lerp(cam.y, GY, lead);
  } else {
    // le nouveau monde est d'abord tout petit, au fond du 0, puis il prend sa place
    const goal = 1 / follow(f, [[0, 1.12], [T.cap - 12, 0.86, 12], [T.marque - 10, 0.87, 10], [T.site - 10, 0.96, 10], [T.site + 34, 0.9, 16], [T.commu - 10, 1.0, 10], [T.commu + 26, 0.94, 18], [T.result - 10, 1.02, 10], [T.result + 24, 0.95, 18], [T.launch - 2, 1.16, 9], [T.claim - 4, 1.0, 9], [T.claim + 14, 0.96, 30], [T.lockup - 6, 1, 8]]);
    const hole = 0.142 * zoomIn(f);
    const sc = f < T.cap ? Math.pow(Math.pow(goal, -3) + Math.pow(hole, -3), -1 / 3) : goal;
    cam.dist = D0 / sc;
    if (f < T.cap) {
      const u = clamp((f - (T.swap - 18)) / 34);
      const w = 1 - u * u * (3 - 2 * u);
      const z = zoomIn(f) / 0.98;
      const hx = (GX - lerp(0, GX, lead)) * z;
      const hy = (GY - lerp(0, GY, lead)) * z;
      ox = hx * w;
      oy = (OY * sc - hy) * w;
    }
    cam.yaw = follow(f, [[0, 7], [T.day + 10, -10, 22], [T.marque - 10, 12, 14], [T.marque + 30, 5, 16], [T.site - 10, -14, 13], [T.site + 28, -5, 18], [T.commu - 10, 12, 13], [T.commu + 28, 4, 18], [T.result - 10, -13, 13], [T.result + 28, -5, 16], [T.launch - 4, 0, 8], [T.launch + 20, -7, 14], [T.claim - 8, 11, 7], [T.claim + 8, -5, 18], [T.lockup - 8, 0, 7]]);
    cam.pitch = follow(f, [[0, -3], [T.day + 10, 5, 22], [T.marque - 10, -4, 14], [T.site - 10, 5, 13], [T.commu - 10, 4, 13], [T.result - 10, 6, 13], [T.launch - 4, -9, 10], [T.claim - 8, 4, 9], [T.claim + 10, 2, 16], [T.lockup - 8, 0, 7]]);
  }

  const door = night ? settle(f, T.door - 4, 7) : 0;
  const flat = clamp((f - (T.lockup + 18)) / 18);
  return { ox, oy, fast: !night && f > T.launch - 2 && f < T.claim + 4 ? 30 : 0, strokes: flat >= 1 ? [] : strokes, caps, cam, ground: night ? COL.night : COL.day, door, flat, wall: night ? -420 : -190 };
};
