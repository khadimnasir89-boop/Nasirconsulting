"""Pirogue volante, navette, phare, arche, ponton, silhouettes simples."""
import sys, pathlib, pickle, numpy as np; sys.path.insert(0, str(pathlib.Path(__file__).parent))
from geo import *; from sdf import maille, ellipsoide
def personne(m, p, coul, rng, yaw=0., assis=True, h=1.):
    """petite figure en boubou : cloche de tissu, tete, coiffe. coul : index du tissu (uv.x)"""
    p = np.array(p, float); t = np.linspace(0, 2 * np.pi, 11); pr = [(0, .30), (.10, .33), (.34, .27), (.52, .235), (.62, .13), (.66, .055)] if assis else [(0, .30), (.25, .27), (.75, .22), (1.12, .22), (1.27, .20), (1.36, .10), (1.42, .055)]
    P = np.stack([np.stack([r * (1 + .10 * np.sin(t * 4 + y * 5)) * np.cos(t) * 1.12, np.full(11, y), r * np.sin(t) * .86], 1) for y, r in pr]) * h; c, s = np.cos(yaw), np.sin(yaw); R = np.array([[c, 0, s], [0, 1, 0], [-s, 0, c]]); N = np.stack([np.cos(t), 0 * t + .25, np.sin(t)], 1); N /= np.linalg.norm(N, axis=1, keepdims=True)
    m.grid(P @ R.T + p, (N @ R.T)[None], np.full((len(pr), 11, 2), [coul, 0.]), 22, np.linspace(.45, 1, len(pr))[:, None]); top = pr[-1][0] * h; v, f = ico(1); m.add(v * [.098, .125, .11] * h + p + [0, top + .10 * h, 0], v, np.zeros((1, 2)), 23, .9, f)
    if rng.random() < .65: m.add(v * [.128, .085, .135] * h + p + [0, top + .175 * h, .012], v, np.array([[(coul + 2) % 6, 0]]), 22, 1, f)
def pirogue(seed=1, abri=False, gens=5):
    g = np.random.default_rng(seed); m = Mesh(); L, W = 6.6, .98; s = np.linspace(-1, 1, 49); w = W * np.clip(1 - np.abs(s) ** 2.6, 0, 1) ** .78 + .035; q = -.05 + 1.05 * np.abs(s) ** 3.2; h = .98 + 1.25 * np.abs(s) ** 2.7; z = s * L * (1 + .05 * np.abs(s))
    k = np.linspace(0, 1, 13); a = k * np.pi / 2; X = np.sin(a) ** .75; Y = 1 - np.cos(a) ** 1.15
    for sg in (-1, 1):
        for c, md, ep in ((1., 20, 0.), (-1., 21, .05)):
            P = np.stack([np.stack([sg * (w[j] - ep) * X, q[j] + ep + (h[j] - q[j] - ep) * Y, np.full(13, z[j])], 1) for j in range(49)]); dk, ds = np.gradient(P, axis=1), np.gradient(P, axis=0); N = np.cross(ds, dk) * sg * -c; N /= np.maximum(np.linalg.norm(N, axis=-1, keepdims=True), 1e-9)
            if (N[24, 8, 0] * sg * c) < 0: N = -N
            m.grid(P, N, np.stack(np.broadcast_arrays(z[:, None], k[None]), -1), md, (.6 + .4 * k)[None] if c > 0 else (.3 + .5 * k)[None])
        r = np.stack([np.stack([sg * (w - .05), h, z], 1), np.stack([sg * (w + .03), h + .015, z], 1), np.stack([sg * (w + .03), h - .07, z], 1)]); m.grid(r, np.array([sg * .4, .9, 0]), np.stack([np.stack([z, z * 0 + 2.], 1)] * 3), 20, 1.)
    for zz in (-3.6, -1.9, -.2, 1.5, 3.2): boite(m, (0, .55, zz), (1.55 * (1 - (abs(zz) / 6.6) ** 2.6) ** .78, .06, .30), 21, .8)
    for j in range(gens): zz = [-3.6, -1.9, -.2, 1.5, 3.2][j % 5]; personne(m, (g.uniform(-.35, .35), .58, zz), int(g.integers(6)), g, g.uniform(-.5, .5) + np.pi)
    if abri:
        P = np.stack([np.stack([np.cos(t) * .98, 1.15 + 1.25 * np.sin(t) ** .8, zz], -1) for zz in (np.full(11, -2.4), np.full(11, 2.6)) for t in [np.linspace(.02, np.pi - .02, 11)]]); n = P * [1, 1, 0] - [0, 1.2, 0]; n /= np.linalg.norm(n, axis=-1, keepdims=True); m.grid(P, n, np.full((2, 11, 2), [2., 0]), 22, 1.)
    for zz in (-3.4, 3.4): v, f = ico(2); m.add(v * [.42, .13, .75] + [0, -.02 + .1, zz], v, np.zeros((1, 2)), 24, 1., f)
    cyl(m, (0, 2.1, -6.9), (0, 3.1, -7.0), .03, .02, 5, 21); v, f = ico(1); m.add(v * .10 + [0, 3.15, -7.0], v, np.zeros((1, 2)), 27, 1., f); return m
def navette():
    f = lambda p: ellipsoide([p[0], p[1] * (1 + .25 * (p[1] < 0)), p[2]], (0, 0, 0), (1.05, .80, 2.7)); v, t, n = maille(f, (-1.2, -1, -2.9), (1.2, 1, 2.9), .10, .5); m = Mesh(); vit = (v[:, 1] > .16) & (np.abs(v[:, 2] + .25) < 1.75); bande = np.abs(v[:, 1] - .02) < .055; m.add(v, n, v[:, [2, 1]], np.where(bande, 27, np.where(vit, 28, 29)), .9, t); return m
def phare():
    m = Mesh(); t = np.linspace(0, 2 * np.pi, 33); K = np.stack([np.cos(t), 0 * t, np.sin(t)], 1); H = 40.
    pr = [(0, 5.2), (3, 4.7), (12, 4.0), (24, 3.35), (34, 2.95), (H, 2.85)]; m.grid(np.stack([K * r + [0, y, 0] for y, r in pr]), K[None], np.stack(np.broadcast_arrays(t[None] * 4, np.array([[y] for y, _ in pr])), -1), 25, .95)
    c = np.stack([np.cos(t), np.sin(t)], 1)
    for y, r, h in ((12, 4.35, .5), (H + .3, 4.4, .9), (H + 5.6, 2.9, .5)): dalle(m, c * r, c, y, h, mat=25, creux=c * r * .5)
    m.grid(np.stack([K * 2.3 + [0, H, 0], K * 2.3 + [0, H + 5.2, 0]]), K[None], np.stack(np.broadcast_arrays(t[None] * 2.3, np.array([[0.], [5.2]])), -1), 30, 1.)
    m.grid(np.stack([K * 2.8 * np.cos(a) + [0, H + 5.6 + 2.4 * np.sin(a), 0] for a in np.linspace(0, np.pi / 2, 7)]), np.stack([K * np.cos(a) + [0, np.sin(a), 0] for a in np.linspace(0, np.pi / 2, 7)]), np.zeros((7, 33, 2)), 31, 1.); cyl(m, (0, H + 8, 0), (0, H + 11, 0), .15, .03, 6, 31)
    for k in range(14): a = 2 * np.pi * k / 14; cyl(m, (4.2 * np.cos(a), H + .3, 4.2 * np.sin(a)), (4.2 * np.cos(a), H + 1.5, 4.2 * np.sin(a)), .06, .06, 4, 31)
    boite(m, (9, 2.4, 2), (11, 5.4, 8), 25); boite(m, (9, 5.4, 2), (12, .6, 9), 31)
    v, f = ico(5); g = lambda p: sum(np.sin(p @ np.random.default_rng(k).normal(size=3) * (1.6 + 1.5 * k) + k) / (1.3 + 1.4 * k) for k in range(7)); d = 1 + .16 * g(v) + .05 * np.abs(g(v * 3)); P = v * d[:, None] * [44, 23, 36]; P[:, 1] = np.where(P[:, 1] > 19, 19 + (P[:, 1] - 19) * .12, P[:, 1]); n = np.zeros_like(P); fn = np.cross(P[f[:, 1]] - P[f[:, 0]], P[f[:, 2]] - P[f[:, 0]]); [np.add.at(n, f[:, k], fn) for k in range(3)]; n /= np.maximum(np.linalg.norm(n, axis=1, keepdims=True), 1e-9); n *= np.sign((n * v).sum(1, keepdims=True).mean()); r = Mesh(); r.add(P - [0, 19.6, 0], n, P[:, [0, 1]], 26, .9, f); m.merge(r); o = Mesh(); a = m.arr(); a[0][:, 1] += 20.; return a
def tout():
    return {'pir0': pirogue(1, False, 5).arr(), 'pir1': pirogue(2, True, 4).arr(), 'pir2': pirogue(3, False, 3).arr(), 'navette': navette().arr(), 'phare': phare()}
if __name__ == '__main__':
    o = tout(); pickle.dump(o, open(pathlib.Path(__file__).parent.parent / 'out/objets.pkl', 'wb')); print({k: len(b) for k, (a, b) in o.items()})
