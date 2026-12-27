// Acte 1 : les questions sont lancées sur la table, puis s'emboîtent, tournent, se retournent et se posent dans la page.
import * as THREE from 'three';
import { approach, clamp, follow, mix, settle } from '../../kit/motion';
import { mat, QUARTIERS, RC, type Pose } from './roue3d';
import { ROUE, T } from './temps';

/** Sur la table : place, angle, et d'où vient la pièce. L'ordre est celui de l'arrivée. */
const TABLE = [
  { i: 5, x: -1.74, y: 2.36, r: 15, z: 0, dx: -5, dy: 6, dr: 80 },
  { i: 0, x: 1.94, y: 1.98, r: -16, z: 0, dx: 8, dy: 3.5, dr: -80 },
  { i: 1, x: -2.0, y: -1.72, r: 13, z: 0, dx: -8, dy: -2.5, dr: 70 },
  { i: 2, x: 1.98, y: -2.02, r: -10, z: 0, dx: 8, dy: -4.5, dr: -90 },
  { i: 4, x: 0.5, y: 4.02, r: -5, z: 0.02, dx: 2.5, dy: 9, dr: 60 },
  { i: 3, x: 0.02, y: -0.12, r: 5, z: 0.36, dx: -1.5, dy: -11, dr: -50 },
];
const proche = (a: number, b: number) => a + 360 * Math.round((b - a) / 360);
/** L'angle de la roue : un tour complet, du repos au repos. */
const tour = (f: number) => 360 * (1 - settle(f, T.emboite - 9, 9));

export const poseOuverture = (f: number): Pose => {
  const q: Pose['q'] = new Array(6);
  const souffle = settle(f, T.emboite - 18, 4.2);
  const pris = settle(f, T.emboite - 11, 4.6);
  const haut = 0.6;
  // les pages s'écartent : chaque pièce accélère vers l'extérieur
  const ecart = (k: number) => 11 * Math.pow(clamp((f - T.part - k * 1.2) / 17), 2.4);
  TABLE.forEach((t, k) => {
    const L = T.chutes[k];
    const p = approach(f, L - 9, 2.7);
    // chaque arrivée pousse un peu celles qui sont déjà là ; la première laisse sa place au-dessus du disque
    const pousse = T.chutes.reduce((s, l, j) => s + (j > k ? 0.1 * settle(f, l - 3, 2) * Math.pow(2, -Math.max(0, f - l) / 9) : 0), 0);
    const serre = k === 0 ? 1 - settle(f, T.chutes[1] - 6, 4.5) : 0;
    const x0 = mix(serre, t.x, -0.12);
    const y0 = mix(serre, t.y, 2.62);
    const n = Math.max(1, Math.hypot(x0, y0));
    const mx = x0 * (1 + pousse / n - 0.05 * souffle) + t.dx * (1 - p);
    const my = y0 * (1 + pousse / n - 0.05 * souffle) + t.dy * (1 - p);
    const mz = 0.15 + t.z + 2.6 * (1 - p) + (0.55 + 0.12 * k) * souffle;
    const mr = mix(serre, t.r, 3) + t.dr * (1 - p) + 0.7 * Math.sin(f / 19 + k * 1.7);
    const base = QUARTIERS[t.i].angle - 360;
    const a = QUARTIERS[t.i].angle - tour(f);
    const ang = proche((Math.atan2(mx, my) * 180) / Math.PI, base);
    const A = (mix(pris, ang, a) * Math.PI) / 180;
    const R = mix(pris, Math.hypot(mx, my), RC) + ecart(k);
    const fl = settle(f, T.retourne + k * 4.2, 4.4);
    const z = mix(pris, mz, haut) + 1.75 * Math.sin(Math.PI * fl);
    const inc = (1 - pris) * (26 * (1 - p) + 3.5 * souffle * Math.sin(k * 2.4 + 1));
    const grand = 1 + (k === 5 ? 0.24 : 0) * p * (1 - pris);
    q[t.i] = { m: mat(R * Math.sin(A), R * Math.cos(A), z, mix(pris, proche(mr, -base), -a), -inc, 180 * fl + inc * 0.7).scale(new THREE.Vector3(grand, grand, grand)), ret: fl };
  });
  const fd = settle(f, T.retourne + 5, 4.8);
  const d = mat(0, 0, mix(pris, 0.15 + 0.35 * souffle, haut) + 1.7 * Math.sin(Math.PI * fd), -9 * (1 - approach(f, -10, 9)) + 0.8 * Math.sin(f / 23) * (1 - pris), 2.5 * (1 - pris) * Math.sin(f / 17), 180 * fd);
  const droit = settle(f, T.part - 22, 7);
  const fond = settle(f, T.part + 2, 4);
  return {
    q, d: { m: d, face: 'marque', dos: f < T.hero - 0.5 ? 'degres' : 'vide', ret: fd }, ombre: 1 - fond, plat: fond,
    cam: {
      sx: mix(pris, follow(f, [[0, ROUE.x], [T.chutes[1] - 4, 499]], 8), ROUE.x),
      sy: mix(pris, follow(f, [[0, 1010], [T.chutes[1] - 6, 960], [T.chutes[4] - 6, 985], [T.chutes[5], 930]], 9), ROUE.y + (26 + 62 * settle(f, T.retourne - 6, 7)) * (1 - 0 * droit)),
      u: Math.exp(follow(f, [[-14, 5.7], [-12, 5.6], [T.chutes[1] - 8, 5.12], [T.chutes[2] - 6, 5.0], [T.chutes[4] - 8, 4.94], [T.chutes[5] - 6, 4.985], [T.emboite - 12, 4.86], [T.emboite + 6, 4.91], [T.part - 30, 4.86]], 7)),
      pitch: mix(droit, follow(f, [[-20, 9], [0, 17], [T.emboite - 8, 31], [T.retourne + 20, 25]], 13), 0),
      yaw: mix(droit, follow(f, [[-20, -7], [-10, 4], [60, -3], [T.emboite, 6], [T.retourne + 16, -3]], 16), 0),
      tx: 0, ty: mix(pris, follow(f, [[0, 0.9], [T.chutes[1], 0.5], [T.chutes[4] - 8, 0.8], [T.chutes[5] - 4, 0.3]], 8), 0), tz: mix(pris, 0.15, haut + 0.15),
    },
  };
};
/** Le nombre d'instants par image : plus quand ça va vite. */
export const instants = (f: number) => ((f > T.emboite - 9 && f < T.emboite + 26) || f > T.part + 4 ? 12 : f < 10 ? 14 : f < 112 || (f > T.retourne && f < T.retourne + 44) ? 8 : 5);
