export type V3 = [number, number, number];
export const clamp = (v: number, a = 0, b = 1) => Math.min(b, Math.max(a, v));
export const lerp = (a: number, b: number, p: number) => a + (b - a) * p;
export const smooth = (p: number) => p * p * (3 - 2 * p);
/** 0..1 depuis le repos, sans dépassement ; à mi-course après `hl` images. */
export const settle = (f: number, t0: number, hl = 7) => {
  const t = f - t0;
  if (t <= 0) return 0;
  const k = 1.67835 / hl;
  return 1 - (1 + k * t) * Math.exp(-k * t);
};
export const approach = (f: number, t0: number, hl = 6) => (f <= t0 ? 0 : 1 - Math.pow(2, -(f - t0) / hl));
/** Une valeur qui poursuit des cibles successives ; la vitesse ne casse jamais. [image, valeur, demi-vie] */
export const follow = (f: number, ks: [number, number, number?][], hl = 8) => {
  let v = ks[0][1];
  for (let i = 1; i < ks.length; i++) v = lerp(v, ks[i][1], settle(f, ks[i][0], ks[i][2] ?? hl));
  return v;
};
export const rnd = (s: number) => {
  const x = Math.sin(s * 127.1 + 311.7) * 43758.5453;
  return x - Math.floor(x);
};
/** Rebond amorti : 0, dépasse un peu, se pose à 1. */
export const spring = (f: number, t0: number, freq = 0.32, damp = 0.17) => {
  const t = f - t0;
  return t <= 0 ? 0 : 1 - Math.exp(-damp * t) * (Math.cos(freq * t) + (damp / freq) * Math.sin(freq * t));
};
