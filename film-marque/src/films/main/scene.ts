// Le découpage : la même scène jouée deux fois, avant et après la marque. Tout se lit ici, image par image.
import { clamp, follow, lerp, rnd, settle, smooth, spring, type V3 } from './maths';
import type { Pose } from './objets';

export const FPS = 30;
export const B = 20; // un temps à 90 BPM
export const T = {
  // hier
  combien1: 0, bissap: 40, partout: 90, seule: 140,
  // l'agence
  papier: 180, histoire: 240, nom: 290, visage: 340, voix: 390, retour: 450,
  // aujourd'hui
  combien2: 480, recette: 520, ahoui: 590, dimanche: 620, chezNous: 710, dernier: 760, une: 820, trois: 850, caisse: 880, prix: 920, peu: 960, emballe: 1000,
  rideau: 1040, plonge: 1140, claim: 1150, lockup: 1240, end: 1380,
} as const;

export type Who = 'client' | 'vendeuse';
export type Cap = { a: number; b: number; t: string; who: Who };
export const CAPS: Cap[] = [
  { a: 1, b: 38, t: 'Combien ?', who: 'client' },
  { a: 44, b: 88, t: "C'est du bissap.", who: 'vendeuse' },
  { a: 94, b: 136, t: 'Ah. Comme partout.', who: 'client' },
  { a: 483, b: 518, t: 'Combien ?', who: 'client' },
  { a: 524, b: 553, t: "C'est la recette", who: 'vendeuse' },
  { a: 553, b: 588, t: 'de ma grand-mère.', who: 'vendeuse' },
  { a: 593, b: 618, t: 'Ah oui ?', who: 'client' },
  { a: 624, b: 648, t: 'Le dimanche,', who: 'vendeuse' },
  { a: 648, b: 675, t: 'toute la maison', who: 'vendeuse' },
  { a: 675, b: 708, t: "sentait l'hibiscus.", who: 'vendeuse' },
  { a: 716, b: 757, t: 'Chez nous aussi…', who: 'client' },
  { a: 763, b: 788, t: 'On se battait', who: 'vendeuse' },
  { a: 788, b: 818, t: 'pour le dernier verre.', who: 'vendeuse' },
  { a: 823, b: 849, t: "J'en prends une.", who: 'client' },
  { a: 852, b: 879, t: 'Non. Trois.', who: 'client' },
  { a: 882, b: 918, t: 'Toute la caisse !', who: 'client' },
  { a: 923, b: 958, t: 'Et pour le prix…', who: 'vendeuse' },
  { a: 964, b: 998, t: 'Peu importe !', who: 'client' },
  { a: 1004, b: 1039, t: 'Je vous les emballe.', who: 'vendeuse' },
];

export type Shot = { cam: V3; aim: V3; fov: number; roll: number; side: 'A' | 'B' | 'studio'; fg: boolean; blurBg: number };
export type State = Shot & {
  V: Pose; C: Pose; showV: boolean; showC: boolean;
  bottle: { x: number; y: number; z: number; rot: number; tilt: number; sq: number; label: number; cloth: number };
  paper: number; logoY: number; sun: number; flowers: number[]; phone: number; hearts: number;
  curtain: number; shelves: boolean; extra: number; red: number;
};

/** Combien la bouche est ouverte : des syllabes, tant que la réplique se dit. */
const talk = (f: number, who: Who) => {
  for (const c of CAPS) {
    if (c.who !== who) continue;
    const n = c.t.replace(/[^a-zàâéèêîôùûç]/gi, '').length;
    const d = Math.min(c.b - c.a - 4, 6 + n * 1.75);
    const t = f - c.a;
    if (t < 0 || t > d) continue;
    const syl = Math.abs(Math.sin(t * 0.52 + rnd(c.a) * 2));
    const amp = 0.45 + 0.55 * rnd(Math.floor(t / 6) + c.a);
    return { open: clamp(syl * amp * clamp(t / 2) * clamp((d - t) / 4)) * 0.95, round: rnd(Math.floor(t / 6) * 3.3 + c.a) * 0.9 };
  }
  return { open: 0, round: 0 };
};
const blinkAt = (f: number, ts: number[]) => Math.max(0, ...ts.map((t) => Math.exp(-((f - t) ** 2) / 5)));
const blinks = (seed: number, avoid = 0) => Array.from({ length: 24 }, (_, i) => 22 + i * 64 + rnd(seed + i) * 38 + avoid);
const VB = blinks(3);
const CB = blinks(40, 11);

const HY = 3.55;
const down: V3 = [1.25, -4.6, 0.7];
const mir = (p: V3): V3 => [-p[0], p[1], p[2]];

/** Vendeuse. */
const poseV = (f: number): Pose => {
  const k = talk(f, 'vendeuse');
  const nod = k.open * 0.05;
  const act2 = f < T.papier + 40;
  const sigh = settle(f, T.seule + 6, 9) * (act2 ? 1 : 0);
  const hands = act2 ? 1 - settle(f, T.seule + 16, 5) : settle(f, T.retour - 40, 6);
  const heart = settle(f, T.dimanche + 4, 7) * (1 - settle(f, T.chezNous - 4, 8));
  const arms = follow(f, [[0, 0], [T.dernier + 2, 1, 6], [T.une - 6, 0, 8]]);
  const point = settle(f, T.recette + 2, 7) * (1 - settle(f, T.ahoui, 8));
  const base: V3 = [0.95, -HY + 0.17, 1.62];
  const hR: V3 = [
    lerp(lerp(base[0], 0.42, heart), 1.5, arms) + point * 0.12,
    lerp(lerp(down[1], base[1], hands), -1.78, heart) + arms * 1.25 + point * 0.5,
    lerp(lerp(down[2], base[2], hands), 1.32, heart) + arms * 0.2,
  ];
  const hL: V3 = [
    lerp(-base[0], -1.5, arms),
    lerp(down[1], base[1], hands) + arms * 1.35,
    lerp(down[2], base[2], hands) + arms * 0.2,
  ];
  return {
    x: -0.35, y: HY - 0.12 * sigh, z: -2.65, turn: 0.1, lean: follow(f, [[0, 0.02], [T.recette, 0.05, 9], [T.dimanche, 0.0, 10], [T.dernier, 0.07, 7], [T.prix, 0.03, 8], [T.emballe, 0.08, 6]]),
    yaw: follow(f, [[-20, -0.12], [T.bissap - 4, 0.06, 6], [T.partout - 6, 0.02], [T.seule + 6, 0.28, 10], [T.papier + 60, 0.02], [T.recette, 0.1, 7], [T.recette + 40, 0.0, 9], [T.dimanche + 4, -0.2, 11], [T.dimanche + 62, 0.0, 10], [T.dernier, -0.08, 7], [T.dernier + 34, 0.1, 7], [T.prix, -0.1, 7], [T.emballe, 0.04, 6], [T.rideau + 8, 0.5, 9]]),
    pitch: follow(f, [[-20, 0.2], [T.bissap - 6, 0.0, 5], [T.seule + 4, 0.3, 10], [T.papier + 60, 0.02], [T.recette + 2, 0.12, 7], [T.recette + 36, -0.02, 8], [T.dimanche + 4, -0.13, 11], [T.dimanche + 62, 0.02, 10], [T.dernier, -0.03], [T.prix, 0.1, 7], [T.emballe, -0.02, 6]]) + nod,
    roll: follow(f, [[0, 0.03], [T.bissap, -0.04], [T.seule + 6, 0.06, 10], [T.papier + 60, 0], [T.recette + 34, 0.07, 9], [T.dimanche + 6, -0.06, 12], [T.dernier, 0.08, 8], [T.prix, -0.07, 7], [T.emballe, 0.1, 6]]) + Math.sin(f / 26) * 0.012,
    blink: Math.max(blinkAt(f, VB), 1.0 * settle(f, T.dimanche + 44, 5) * (1 - settle(f, T.chezNous - 2, 5)), 0.35 * sigh),
    wink: Math.max(0, Math.exp(-((f - (T.emballe + 30)) ** 2) / 26)),
    lookX: follow(f, [[0, 0.1], [T.seule, 0.45, 6], [T.papier + 60, 0], [T.recette, 0.5, 4], [T.recette + 34, 0, 5], [T.rideau + 6, 0.7, 6]]),
    lookY: follow(f, [[-10, -0.5], [T.bissap - 8, 0.05, 4], [T.seule, -0.6, 6], [T.papier + 60, 0], [T.recette, -0.5, 4], [T.recette + 34, 0.08, 5], [T.dimanche + 6, 0.5, 9], [T.dimanche + 60, 0, 6]]),
    browL: follow(f, [[0, 0.2], [T.bissap, 0.5, 5], [T.partout, 0.1], [T.seule, 0.2], [T.papier + 60, 0.4], [T.recette, 0.8, 6], [T.dimanche, 1.0, 9], [T.dernier, 1.0], [T.prix, 1.1, 6], [T.emballe, 0.8, 6]]),
    browR: follow(f, [[0, 0.2], [T.bissap, 0.5, 5], [T.partout, 0.1], [T.papier + 60, 0.4], [T.recette, 0.8, 6], [T.dimanche, 1.0, 9], [T.dernier, 1.0], [T.prix, 0.5, 6], [T.emballe, 0.3, 6]]),
    browTilt: follow(f, [[0, 0], [T.seule - 10, 0.75, 8], [T.papier + 60, 0.1], [T.dimanche, 0.45, 9], [T.dernier, 0.05], [T.prix, 0]]),
    smile: follow(f, [[0, 0.5], [T.partout + 14, -0.25, 7], [T.seule + 6, -0.55, 8], [T.papier + 60, 0.7], [T.recette, 0.7], [T.dimanche, 0.75, 9], [T.dernier, 1.0], [T.prix, 0.85], [T.emballe, 1.05]]),
    ...k, hL, hR, breath: Math.sin(f / 17) + sigh * -1.6, up: arms * 0.75, upL: arms * 0.75, count: 4,
  };
};
/** Client. `B` vaut 1 quand la caméra est de son côté : il est alors au centre. */
const poseC = (f: number, front: boolean): Pose => {
  const k = talk(f, 'client');
  const leave = f < T.papier + 40 ? settle(f, T.partout + 32, 8) : 0;
  const lean = follow(f, [[0, 0.1], [T.partout, -0.04, 7], [T.papier + 60, 0.08], [T.ahoui, 0.1, 6], [T.dimanche, 0.06], [T.chezNous, 0.0, 9], [T.une - 4, 0.13, 6], [T.trois - 3, 0.17, 5], [T.caisse - 3, 0.05, 5], [T.peu - 2, 0.1, 5]]);
  const heart = settle(f, T.chezNous + 2, 7) * (1 - settle(f, T.dernier, 8));
  const one = settle(f, T.une - 1, 4.5) * (1 - settle(f, T.caisse - 6, 4));
  const all = front ? settle(f, T.caisse - 2, 4.5) * (1 - settle(f, T.prix + 4, 7)) : 0;
  const wave = settle(f, T.peu, 4.5) * (1 - settle(f, T.emballe + 10, 8));
  const base: V3 = [0.95, -HY + 0.12, 1.55];
  const mixV = (a: V3, b: V3, p: number): V3 => [lerp(a[0], b[0], p), lerp(a[1], b[1], p), lerp(a[2], b[2], p)];
  let hR = base;
  let hL = mir(base);
  hR = mixV(hR, [0.4, -1.8, 1.42], heart);
  hR = mixV(hR, [1.02, -1.62 + 0.04 * Math.sin(f / 3.5), 1.75], one);
  hR = mixV(hR, [1.32, -1.55, 1.5], all);
  hL = mixV(hL, [-1.32, -1.5, 1.5], all);
  hR = mixV(hR, [1.2 + 0.26 * Math.sin((f - T.peu) / 3.4) * (1 - settle(f, T.peu + 24, 6)), -1.62, 1.65], wave);
  return {
    x: (front ? 0.2 : -3.42) - leave * 5.2, y: HY + (front ? 0.12 : -0.35) + 0.05 * all * Math.abs(Math.sin(f / 5)), z: front ? 2.75 : 3.6, turn: Math.PI - (front ? 0.06 : -0.1) - leave * 0.9, lean,
    yaw: follow(f, [[0, 0.05], [T.partout, -0.05, 6], [T.partout + 26, -0.75, 6], [T.papier + 60, 0.05], [T.ahoui - 2, -0.08, 6], [T.chezNous, 0.16, 9], [T.une - 4, 0.0, 6], [T.trois - 2, 0.12, 4], [T.caisse - 2, -0.05, 4], [T.peu, 0.1, 5]]),
    pitch: follow(f, [[-8, 0.24], [10, 0.05, 6], [T.partout - 2, 0.18, 5], [T.partout + 18, -0.06, 6], [T.papier + 60, 0.24], [T.combien2 + 8, 0.03, 6], [T.ahoui - 2, 0.0], [T.chezNous, -0.1, 10], [T.une - 4, 0.12, 6], [T.une + 14, 0.0, 6], [T.trois, 0.04, 5], [T.caisse, -0.1, 5], [T.peu, 0.03]]) + k.open * 0.05,
    roll: follow(f, [[0, 0.05], [T.partout, 0.13, 6], [T.papier + 60, 0.05], [T.ahoui - 2, -0.14, 6], [T.chezNous, 0.12, 10], [T.une, -0.03, 6], [T.trois, 0.06, 5], [T.peu, -0.1, 5]]) + Math.sin(f / 23 + 1) * 0.012,
    blink: blinkAt(f, CB), wink: 0,
    lookX: follow(f, [[0, 0.15], [T.partout, 0.15], [T.partout + 22, -0.8, 5], [T.papier + 60, 0.15], [T.chezNous, 0.3, 8], [T.une - 4, 0.1]]),
    lookY: follow(f, [[-6, -0.7], [12, 0, 4], [T.partout - 2, -0.6, 4], [T.partout + 20, 0.05, 5], [T.papier + 60, -0.7], [T.combien2 + 10, 0.0, 4], [T.chezNous, 0.45, 8], [T.une - 6, -0.6, 5], [T.une + 14, 0, 4], [T.trois, -0.3, 4], [T.caisse, 0.05, 4]]),
    browL: follow(f, [[0, 0.7], [T.partout, 0.1, 5], [T.papier + 60, 0.7], [T.ahoui - 2, 1.3, 4.5], [T.chezNous, 0.9, 8], [T.une - 4, 0.8], [T.trois, 1.1, 4], [T.caisse, 1.5, 4], [T.peu, 1.0]]),
    browR: follow(f, [[0, 0.7], [T.partout, 0.9, 5], [T.papier + 60, 0.7], [T.ahoui - 2, 0.7, 4.5], [T.chezNous, 0.9, 8], [T.une - 4, 0.8], [T.trois, 1.1, 4], [T.caisse, 1.5, 4], [T.peu, 1.0]]),
    browTilt: follow(f, [[0, 0], [T.partout, -0.35, 6], [T.papier + 60, 0], [T.chezNous, 0.7, 8], [T.une, 0.1], [T.caisse, 0.15]]),
    smile: follow(f, [[0, 0.15], [T.partout, -0.45, 6], [T.papier + 60, 0.15], [T.ahoui, 0.4, 6], [T.chezNous, 0.65, 9], [T.une, 0.75], [T.caisse, 1.05, 5], [T.peu, 1.0]]),
    ...k, hL, hR, breath: Math.sin(f / 15 + 2), up: Math.max(one, all, wave), upL: all, count: f < T.trois - 4 ? 1 : f < T.caisse - 3 ? 3 : 4,
  };
};

type S = { a: number; side: 'A' | 'B'; cam: V3; aim: V3; to?: [V3, V3]; fg?: boolean; serre?: boolean };
const A1: [V3, V3] = [[1.5, 3.4, 15.6], [0.08, 1.62, 0]];
const B1: [V3, V3] = [[-1.0, 3.4, -15.0], [0.22, 1.62, 0]];
/** Les plans du dialogue, dans l'ordre ; chacun avance doucement de `cam` vers `to`. */
const SHOTS: S[] = [
  { a: T.combien1, side: 'B', cam: B1[0], aim: B1[1], to: [[-0.8, 3.4, -14.2], [0.22, 1.66, 0]] },
  { a: T.bissap, side: 'A', cam: A1[0], aim: A1[1], to: [[1.25, 3.4, 14.9], [0.08, 1.66, 0]], fg: true },
  { a: T.partout, side: 'B', cam: [-0.8, 3.4, -15.2], aim: [0.22, 1.66, 0], to: [[-0.7, 3.4, -14.9], [0.3, 1.68, 0]] },
  { a: T.seule, side: 'A', cam: [0.9, 3.2, 15.4], aim: [0.12, 1.62, 0] },
  { a: T.combien2, side: 'B', cam: B1[0], aim: B1[1], to: [[-0.8, 3.4, -14.2], [0.22, 1.66, 0]] },
  { a: T.recette, side: 'A', cam: A1[0], aim: A1[1], to: [[1.15, 3.4, 14.4], [0.06, 1.7, 0]], fg: true },
  { a: T.ahoui, side: 'B', cam: [-0.8, 3.4, -14.9], aim: [0.22, 1.72, 0], to: [[-0.7, 3.4, -14.5], [0.22, 1.76, 0]] },
  { a: T.dimanche, side: 'A', serre: true, cam: [0.9, 3.5, 9.6], aim: [-0.34, 2.05, -2], to: [[0.35, 3.5, 7.7], [-0.34, 2.36, -2]] },
  { a: T.chezNous, side: 'B', serre: true, cam: [-1.2, 3.6, -9.4], aim: [0.2, 2.2, 2], to: [[-0.7, 3.6, -8.4], [0.2, 2.36, 2]] },
  { a: T.dernier, side: 'A', cam: [0.6, 3.3, 14.9], aim: [0.04, 1.66, 0], to: [[0.4, 3.3, 14.5], [0.02, 1.7, 0]] },
  { a: T.une, side: 'B', cam: [-0.8, 3.4, -15.2], aim: [0.2, 1.7, 0], to: [[-0.75, 3.4, -15.0], [0.2, 1.72, 0]] },
  { a: T.trois, side: 'B', cam: [-0.5, 3.4, -14.5], aim: [0.2, 1.95, 0.6], to: [[-0.46, 3.4, -14.3], [0.2, 1.98, 0.6]] },
  { a: T.caisse, side: 'B', serre: true, cam: [-0.2, 3.5, -9.4], aim: [0.2, 2.2, 1.4], to: [[-0.16, 3.5, -9.0], [0.2, 2.24, 1.4]] },
  { a: T.prix, side: 'A', cam: [1.2, 3.4, 14.6], aim: [0.02, 1.72, 0], to: [[1.0, 3.4, 14.2], [0.0, 1.76, 0]], fg: true },
  { a: T.peu, side: 'B', cam: [-0.7, 3.4, -14.7], aim: [0.2, 1.82, 0.4], to: [[-0.6, 3.4, -14.4], [0.2, 1.86, 0.4]] },
  { a: T.emballe, side: 'A', cam: [0.6, 3.4, 13.9], aim: [-0.1, 1.9, -1.4], to: [[0.45, 3.4, 13.5], [-0.22, 1.96, -1.4]] },
];
const v = (a: V3, b: V3, p: number): V3 => [lerp(a[0], b[0], p), lerp(a[1], b[1], p), lerp(a[2], b[2], p)];
export const BX = 0.78;
const EDGE = 1392; // hauteur, en px, du bord avant du comptoir
/** La visée verticale qui place le bord du comptoir à EDGE. */
const level = (cam: V3, aim: V3, fov: number): V3 => {
  const z = Math.sign(cam[2]) * 1.65;
  const h = Math.hypot(aim[0] - cam[0], aim[2] - cam[2]);
  const edge = Math.atan2(-0.34 - cam[1], Math.abs(cam[2] - z));
  const off = Math.atan((1 - (2 * EDGE) / 1920) * Math.tan((fov * Math.PI) / 360));
  return [aim[0], cam[1] + h * Math.tan(edge - off), aim[2]];
};

/** La fleur de la fin : éclosion sur « Vendez une émotion », puis elle se referme. */
export const bloom = (f: number) => spring(f, T.claim + 42, 0.2, 0.13) * (1 - settle(f, T.lockup - 9, 3));
export const RED = '#7A0A2C';

export const stateAt = (f: number): State => {
  let i = 0;
  while (i < SHOTS.length - 1 && f >= SHOTS[i + 1].a) i++;
  const s = SHOTS[i];
  const end = i < SHOTS.length - 1 ? SHOTS[i + 1].a : T.rideau;
  const p = clamp((f - s.a) / (end - s.a));
  let cam = s.to ? v(s.cam, s.to[0], 1 - (1 - p) ** 1.7) : s.cam;
  let aim = s.to ? v(s.aim, s.to[1], 1 - (1 - p) ** 1.7) : s.aim;
  let side: State['side'] = s.side;
  const fov = 32;
  if (!s.serre) aim = level(cam, aim, fov);
  // l'agence : on approche de la bouteille, puis on revient à la même place
  if (s.a === T.seule) {
    const g = settle(f, T.seule + 20, 10);
    const back = settle(f, T.retour - 6, 6.5);
    const near = follow(f, [[0, 0], [T.histoire - 8, 0.3, 9], [T.nom - 2, 0.95, 8], [T.visage - 4, 0.42, 8], [T.voix - 6, 0, 8]]);
    const sideX = follow(f, [[0, 0], [T.histoire, -0.9, 14], [T.nom, 0.35, 12], [T.visage, -0.5, 12], [T.voix, 0.35, 12]]);
    const avance = 0.75 * clamp((f - T.papier - 8) / 56) * (1 - settle(f, T.histoire + 6, 10)); // devant le logo, on approche encore
    const c2: V3 = [BX + sideX, lerp(2.7, 1.9, near), lerp(11.4, 7.4, near) - avance];
    const a2: V3 = [BX + follow(f, [[0, 0], [T.voix - 6, 0.58, 8]]), follow(f, [[0, 1.55], [T.histoire - 8, 0.78, 7], [T.nom - 6, 0.42, 8], [T.visage - 4, 0.8, 8], [T.voix - 6, 0.84, 8]]), 0.2];
    cam = v(v(s.cam, c2, g), A1[0], back);
    aim = v(v(aim, a2, g), level(A1[0], A1[1], fov), back);
    if (f > T.papier + 26 && f < T.retour - 5) side = 'studio';
  }
  const open = settle(f, T.rideau, 11);
  if (f >= T.rideau) {
    const q = settle(f, T.rideau - 2, 15);
    cam = v([0.45, 3.4, 13.5], [0.3, 3.2, 18.5], q);
    const c0: V3 = [0.45, 3.4, 13.5];
    const c1: V3 = [0.3, 3.2, 18.5];
    aim = v(level(c0, [-0.1, 0, -1.4], fov), level(c1, [0.3, 0, -2], fov), q);
    const d = clamp((f - T.plonge + 18) / 27);
    const e = d ** 1.9;
    // on plonge dans le bissap : la distance diminue toujours du même rapport, jusqu'à ne voir que le rouge
    const P: V3 = [BX, 1.5, 0.74];
    const D = Math.hypot(cam[0] - P[0], cam[1] - P[1], cam[2] - P[2]);
    const k = Math.exp(Math.log(0.34 / D) * e);
    aim = v(aim, P, smooth(clamp(d * 1.5)));
    cam = [P[0] + (cam[0] - P[0]) * k, P[1] + (cam[1] - P[1]) * k, P[2] + (cam[2] - P[2]) * k];
  }
  const hop = (t0: number, h: number) => {
    const t = (f - t0) / 13;
    return t > 0 && t < 1 ? 4 * h * t * (1 - t) : 0;
  };
  const ease = (q: number) => { const c = clamp(q); return c < 0.5 ? 4 * c ** 3 : 1 - (-2 * c + 2) ** 3 / 2; };
  const paper = f < T.papier - 6 ? 0 : clamp(ease((f - T.papier + 6) / 34) - ease((f - T.retour + 8) / 30));
  const land = (t0: number) => {
    const t = f - t0;
    return t < 0 ? 0 : Math.exp(-t / 4) * Math.cos(t / 2.4);
  };
  const jump = hop(T.papier + 5, 0.5) + hop(T.visage + 9, 0.16);
  const sq = -0.07 * land(T.papier + 18) - 0.06 * land(T.visage + 9);
  const rot = follow(f, [[0, 0], [T.nom - 6, Math.PI * 2 + 0.06, 8.5], [T.retour - 6, Math.PI * 2, 6]]) + (f > T.histoire && f < T.nom ? 0 : 0);
  return {
    cam, aim, fov, side, roll: 0, fg: !!s.fg && f < T.rideau, blurBg: s.side === 'A' ? 5 : 6,
    V: poseV(f), C: poseC(f, side === 'B'),
    showV: side !== 'B' && paper < 0.45, showC: f < T.rideau && !(f >= T.seule && f < T.retour - 2) && (side === 'B' || !!s.fg),
    bottle: { x: BX + (s.a === T.dimanche || s.a === T.chezNous || s.a === T.caisse ? (side === 'B' ? 2.6 : 1.6) : 0), y: jump, z: 0.25, rot, tilt: 0, sq, label: smooth(clamp((f - T.nom) / 28)), cloth: spring(f, T.visage + 2, 0.34, 0.2) },
    paper, logoY: 3.52 + settle(f, T.histoire - 8, 7) * 5,
    sun: settle(f, T.histoire - 2, 9) * (1 - settle(f, T.retour - 10, 5)),
    flowers: Array.from({ length: 7 }, (_, j) => spring(f, T.histoire + 6 + j * 3.2, 0.26, 0.17) * (1 - settle(f, (j % 2 ? T.voix - 8 : T.retour - 12) + j * 0.4, 3.5))),
    phone: settle(f, T.voix - 4, 6.5) * (1 - settle(f, T.retour - 12, 4.5)), hearts: f - T.voix - 14,
    curtain: open, shelves: f >= T.rideau - 1, extra: settle(f, T.rideau, 10), red: clamp((f - T.plonge - 10) / 6),
  };
};
