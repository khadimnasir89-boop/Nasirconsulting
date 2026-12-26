// Le trait : un tube 3D décrit par ses angles le long de sa longueur. Passer d'une forme à l'autre revient à plier un fil :
// on interpole l'angle, la longueur, le centre et le rayon, jamais les points. Tout est pur et accepte une image fractionnaire.
export type V2 = [number, number];
export const N = 220; // points par trait
const RAD = Math.PI / 180;

export type Shape = { th: Float32Array; len: number; cx: number; cy: number; z: number; r: Float32Array; capA: number; capB: number };
export type Opt = { r?: number | ((s: number) => number); z?: number; capA?: number; capB?: number };

export const clamp = (v: number, a = 0, b = 1) => Math.min(b, Math.max(a, v));
export const lerp = (a: number, b: number, p: number) => a + (b - a) * p;
/** 0..1 depuis le repos, sans dépassement, à mi-course après `hl` images. */
export const settle = (f: number, t0: number, hl = 7) => {
  const t = f - t0;
  if (t <= 0) return 0;
  const k = 1.67835 / hl;
  return 1 - (1 + k * t) * Math.exp(-k * t);
};
/** 0..1 déjà lancé, la moitié du reste toutes les `hl` images. */
export const approach = (f: number, t0: number, hl = 6) => (f <= t0 ? 0 : 1 - Math.pow(2, -(f - t0) / hl));
/** Une valeur qui poursuit des cibles successives, sans cassure de vitesse. */
export const follow = (f: number, ks: [number, number, number?][], hl = 9) => {
  let v = ks[0][1];
  for (let i = 1; i < ks.length; i++) v = lerp(v, ks[i][1], settle(f, ks[i][0], ks[i][2] ?? hl));
  return v;
};
export const rnd = (s: number) => {
  const x = Math.sin(s * 127.1 + 311.7) * 43758.5453;
  return x - Math.floor(x);
};

// ---- dessin des formes (y vers le haut) ----
export const arc = (cx: number, cy: number, r: number, a0: number, a1: number, ry = r): V2[] => {
  const n = Math.max(3, Math.ceil(Math.abs(a1 - a0) / 2));
  return Array.from({ length: n + 1 }, (_, i) => {
    const a = (a0 + ((a1 - a0) * i) / n) * RAD;
    return [cx + r * Math.cos(a), cy + ry * Math.sin(a)] as V2;
  });
};
export const bez = (a: V2, b: V2, c: V2, d: V2): V2[] =>
  Array.from({ length: 41 }, (_, i) => {
    const t = i / 40;
    const u = 1 - t;
    return [0, 1].map((k) => u * u * u * a[k] + 3 * u * u * t * b[k] + 3 * u * t * t * c[k] + t * t * t * d[k]) as V2;
  });
/** Une ligne brisée aux angles arrondis ; [x, y, rayon]. */
export const poly = (p: [number, number, number?][], closed = false): V2[] => {
  const out: V2[] = [];
  const n = p.length;
  for (let i = 0; i < n; i++) {
    const [x, y, r = 0] = p[i];
    if ((!closed && (i === 0 || i === n - 1)) || r === 0) {
      out.push([x, y]);
      continue;
    }
    const a = p[(i - 1 + n) % n];
    const b = p[(i + 1) % n];
    const la = Math.hypot(a[0] - x, a[1] - y);
    const lb = Math.hypot(b[0] - x, b[1] - y);
    const ua: V2 = [(a[0] - x) / la, (a[1] - y) / la];
    const ub: V2 = [(b[0] - x) / lb, (b[1] - y) / lb];
    const ang = Math.acos(clamp(ua[0] * ub[0] + ua[1] * ub[1], -1, 1));
    const d = Math.min(r / Math.tan(ang / 2), la * 0.5, lb * 0.5);
    const rr = d * Math.tan(ang / 2);
    const bx = ua[0] + ub[0];
    const by = ua[1] + ub[1];
    const bl = Math.hypot(bx, by) || 1;
    const h = Math.hypot(d, rr);
    const c: V2 = [x + (bx / bl) * h, y + (by / bl) * h];
    const s0 = Math.atan2(y + ua[1] * d - c[1], x + ua[0] * d - c[0]);
    let s1 = Math.atan2(y + ub[1] * d - c[1], x + ub[0] * d - c[0]);
    if (s1 - s0 > Math.PI) s1 -= 2 * Math.PI;
    if (s1 - s0 < -Math.PI) s1 += 2 * Math.PI;
    for (let k = 0; k <= 14; k++) {
      const t = s0 + ((s1 - s0) * k) / 14;
      out.push([c[0] + rr * Math.cos(t), c[1] + rr * Math.sin(t)]);
    }
  }
  if (closed) out.push(out[0]);
  return out;
};

export const shape = (raw: V2[], o: Opt = {}): Shape => {
  const p = raw.filter((q, i) => i === 0 || Math.hypot(q[0] - raw[i - 1][0], q[1] - raw[i - 1][1]) > 1e-4);
  const acc = [0];
  for (let i = 1; i < p.length; i++) acc.push(acc[i - 1] + Math.hypot(p[i][0] - p[i - 1][0], p[i][1] - p[i - 1][1]));
  const len = acc[acc.length - 1];
  const q: V2[] = [];
  let j = 1;
  for (let i = 0; i < N; i++) {
    const s = (len * i) / (N - 1);
    while (j < p.length - 1 && acc[j] < s) j++;
    const t = (s - acc[j - 1]) / (acc[j] - acc[j - 1] || 1);
    q.push([lerp(p[j - 1][0], p[j][0], t), lerp(p[j - 1][1], p[j][1], t)]);
  }
  const th = new Float32Array(N - 1);
  let cx = 0;
  let cy = 0;
  let L = 0;
  for (let i = 0; i < N - 1; i++) {
    let a = Math.atan2(q[i + 1][1] - q[i][1], q[i + 1][0] - q[i][0]);
    if (i > 0) while (a - th[i - 1] > Math.PI) a -= 2 * Math.PI;
    if (i > 0) while (a - th[i - 1] < -Math.PI) a += 2 * Math.PI;
    th[i] = a;
    L += Math.hypot(q[i + 1][0] - q[i][0], q[i + 1][1] - q[i][1]);
  }
  for (const [x, y] of q) {
    cx += x / N;
    cy += y / N;
  }
  const r = new Float32Array(N);
  for (let i = 0; i < N; i++) r[i] = typeof o.r === 'function' ? o.r(i / (N - 1)) : (o.r ?? 40);
  return { th, len: L, cx, cy, z: o.z ?? 0, r, capA: o.capA ?? 1, capB: o.capB ?? 1 };
};
/** Décale et agrandit une forme (le rayon suit l'échelle). */
export const place = (s: Shape, x: number, y: number, k = 1, z = s.z, rot = 0): Shape => {
  const c = Math.cos(rot * RAD);
  const n = Math.sin(rot * RAD);
  return {
    ...s,
    th: s.th.map((a) => a + rot * RAD),
    len: s.len * k,
    cx: x + (s.cx * c - s.cy * n) * k,
    cy: y + (s.cx * n + s.cy * c) * k,
    z,
    r: s.r.map((v) => v * k),
  };
};

const align = (a: Shape, b: Shape): Shape => {
  let d = 0;
  for (let i = 0; i < N - 1; i++) d += (a.th[i] - b.th[i]) / (N - 1);
  const k = Math.round(d / (2 * Math.PI)) * 2 * Math.PI;
  return k ? { ...b, th: b.th.map((v) => v + k) } : b;
};

/** Une étape de la vie d'un trait : à `t`, il se plie vers `s`. `wave` retarde la fin du trait, `bulge` le fait sortir du plan. */
export type Key = { t: number; s: Shape; hl?: number; wave?: number; bulge?: number };
export type Track = Key[];
export const track = (ks: Track): Track => {
  const out: Track = [ks[0]];
  for (let i = 1; i < ks.length; i++) out.push({ ...ks[i], s: align(out[i - 1].s, ks[i].s) });
  return out;
};
export type Pose = { x: Float32Array; y: Float32Array; z: Float32Array; r: Float32Array; capA: number; capB: number };

/** Le trait à l'image `f`. */
export const pose = (ks: Track, f: number): Pose => {
  const th = Float32Array.from(ks[0].s.th);
  const r = Float32Array.from(ks[0].s.r);
  let { len, cx, cy, z, capA, capB } = ks[0].s;
  const zz = new Float32Array(N);
  for (let k = 1; k < ks.length; k++) {
    const { t, s, hl = 6.5, wave = 7, bulge = 130 } = ks[k];
    if (f <= t) break;
    const g = settle(f, t + wave * 0.4, hl);
    len = Math.exp(lerp(Math.log(len), Math.log(s.len), g));
    cx = lerp(cx, s.cx, g);
    cy = lerp(cy, s.cy, g);
    z = lerp(z, s.z, g);
    capA = lerp(capA, s.capA, g);
    capB = lerp(capB, s.capB, g);
    for (let i = 0; i < N; i++) {
      const u = i / (N - 1);
      const p = settle(f, t + wave * u, hl);
      if (i < N - 1) th[i] = lerp(th[i], s.th[i], p);
      r[i] = lerp(r[i], s.r[i], p);
      zz[i] = lerp(zz[i], 0, p) + 4 * p * (1 - p) * bulge * Math.sin(Math.PI * (0.15 + 0.85 * u));
    }
  }
  const x = new Float32Array(N);
  const y = new Float32Array(N);
  const d = len / (N - 1);
  let mx = 0;
  let my = 0;
  for (let i = 1; i < N; i++) {
    x[i] = x[i - 1] + Math.cos(th[i - 1]) * d;
    y[i] = y[i - 1] + Math.sin(th[i - 1]) * d;
    mx += x[i] / N;
    my += y[i] / N;
  }
  for (let i = 0; i < N; i++) {
    x[i] += cx - mx;
    y[i] += cy - my;
    zz[i] += z;
  }
  return { x, y, z: zz, r, capA, capB };
};

// ---- les chiffres, dessinés avec les arcs du logo (boîte 270 x 470, lignes de centre) ----
export const DW = 270;
export const DH = 470;
const off = (p: V2[]): V2[] => p.map(([x, y]) => [x - DW / 2, y - DH / 2]);
const R2 = DW / 2;
const digit2 = () => {
  const P: V2 = [8, 0];
  const C: V2 = [R2, DH - R2];
  const d = Math.hypot(C[0] - P[0], C[1] - P[1]);
  const h = Math.atan2(C[1] - P[1], C[0] - P[0]) - Math.asin(R2 / d);
  const l = Math.sqrt(d * d - R2 * R2);
  const T: V2 = [P[0] + l * Math.cos(h), P[1] + l * Math.sin(h)];
  return off([...poly([[DW, 0], [P[0], P[1], 26], [T[0], T[1]]]), ...arc(C[0], C[1], R2, h / RAD - 90, 174)]);
};
const digit0 = () => off([[R2, DH], ...arc(R2, DH - R2, R2, 90, 180), ...arc(R2, R2, R2, 180, 360), ...arc(R2, DH - R2, R2, 0, 90)]);
const digit6 = () => off([...bez([222, DH + 2], [110, DH - 40], [0, 300], [0, R2]), ...arc(R2, R2, R2, 180, 540)]);
const digit3 = () => {
  const b = 126;
  const a = 104;
  return off([...arc(R2 - 4, b, b, -152, 90), ...arc(R2 - 4, 2 * b + 5, 5, 270, 90), ...arc(R2 - 4, 2 * b + 10 + a, a, -90, 152)]);
};
const digit1 = () => off(poly([[172, 0], [172, DH, 14], [48, DH - 118]]));
const digit7 = () => off(poly([[74, 0], [DW - 6, DH, 20], [0, DH]]));
export const digits = { 0: digit0, 1: digit1, 2: digit2, 3: digit3, 6: digit6, 7: digit7 } as const;
export const digit = (n: keyof typeof digits, r = 64) => shape(digits[n](), { r });
