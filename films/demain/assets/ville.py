"""Les tours de Dakar demain : inspiration soudano-sahelienne (nervures, pinacles, poutres), calebasses, tours torsadees, tour Baobab."""
import numpy as np
from geo import *
def tour_banco(seed, H, a, b, loin=False):
    g = np.random.default_rng(seed); m = Mesh(); y = 0.; s = 1.; n = int(g.integers(2, 4)); h = np.array([.52, .30, .18][:n]) ; h = h / h.sum() * H
    for k in range(n):
        A, B = a * s, b * s; r = min(A, B) * .22; pas = 6.4
        sec, rib = section(A, B, r, pas, 1.25, 1.0, 4 if loin else 5, 3 if loin else 5, nerv=not loin); t = .93; y1 = y + h[k]
        extrude(m, sec, [(y, 1, 0), (y + h[k] * .5, 1 - (1 - t) * .45, 0), (y1, t, 0)]); P, N = contour(A * t, B * t, r * t, 3 if loin else 6, .5)
        dalle(m, P, N, y1 + .9, 1.6, led=True)
        if not loin:
            for (c, nn) in rib:
                c2 = c * t; hh = g.uniform(5, 9) * (1.3 if k == n - 1 else 1); cyl(m, (c2[0], y1, c2[1]), (c2[0] * .995, y1 + hh * .6, c2[1] * .995), .62, .5, 6, 1); cyl(m, (c2[0] * .995, y1 + hh * .6, c2[1] * .995), (c2[0] * .99, y1 + hh, c2[1] * .99), .5, .05, 6, 1)
                for yy in np.arange(y + 14, y1 - 6, 14.4):          # poutres en bois
                    f = 1 - (1 - t) * (yy - y) / h[k]; q = c * f
                    cyl(m, (q[0], yy, q[1]), (q[0] + nn[0] * 1.9, yy, q[1] + nn[1] * 1.9), .2, .2, 5, 6, .9)
            P2, _ = contour(A * t, B * t, r * t, 6, -1.6)
            if k < n - 1:
                for q in P2[::2]: buisson(m, (q[0], y1 + 1.6, q[1]), g.uniform(1.0, 1.9), g, 1)
        y, s = y1, s * g.uniform(.66, .78)
    if not loin: cyl(m, (0, H, 0), (0, H + H * .10, 0), .5, .08, 6, 1)
    return m
def tour_torse(seed, H, a, b, loin=False):
    g = np.random.default_rng(seed); m = Mesh(); e = 3.8; n = int(H / e); tw = g.uniform(.5, 1.1) * g.choice([-1, 1]); st = 5 if loin else 1
    f = lambda t: 1 - .32 * t ** 1.6 + .10 * np.sin(t * np.pi); r = min(a, b) * .55; P, N = contour(a, b, r, 3 if loin else 7, 1.1); Q, M_ = contour(a, b, r, 3 if loin else 7, 0)
    for k in range(0, n, st):
        t = k / n; s, w = f(t), tw * t; u = np.concatenate([[0], np.cumsum(np.linalg.norm(np.diff(Q, axis=0), axis=1))]); jardin = (k % 9 == 4) and not loin
        extrude(m, [dict(p=Q * (.86 if jardin else 1), n=M_, u=u, ao=np.full(len(Q), .8), mat=3)], [(k * e, s, w), ((k + st) * e, s, w)])
        dalle(m, P, N, k * e + .25, .55, w, s, led=(k % 3 == 0), creux=Q * .8 if not loin else None)
        if jardin:
            for q in (contour(a, b, r, 7, -.2)[0] * s @ rot(w).T)[::2]: buisson(m, (q[0], k * e + 1.3, q[1]), g.uniform(1., 1.7), g, 1)
    dalle(m, P, N, n * e + .4, .9, tw, f(1), led=True); return m
def tour_calebasse(seed, H, a, b, loin=False):
    g = np.random.default_rng(seed); m = Mesh(); e = 4.2; n = int(H / e); st = 4 if loin else 1; k0 = g.uniform(.25, .4)
    f = lambda t: .62 + .52 * np.exp(-((t - k0) / .24) ** 2) - .34 * np.exp(-((t - .74) / .13) ** 2) + .10 * np.exp(-((t - .93) / .07) ** 2)
    ns = 14 if loin else 40; t0 = np.linspace(0, 2 * np.pi, ns + 1); N = np.stack([np.cos(t0), np.sin(t0)], 1); P = N * np.array([a, a]); u = t0 * a
    for k in range(0, n, st):
        s, s1 = f(k / n), f(min(1, (k + st) / n))
        extrude(m, [dict(p=P * .93, n=N, u=u, ao=np.full(len(P), .78), mat=3)], [(k * e, s, 0), ((k + st) * e, s1, 0)]); dalle(m, P, N, k * e + .35, .75, 0, s, led=(k % 2 == 0), creux=P * .8 if not loin else None)
        if not loin and k % 4 == 2:
            for q in range(0, ns, 2): buisson(m, (P[q, 0] * s * .97, k * e + 1.2, P[q, 1] * s * .97), g.uniform(.9, 1.6), g, 1)
    dalle(m, P, N, n * e + .5, 1., 0, f(1), led=True); cyl(m, (0, n * e, 0), (0, n * e + H * .16, 0), a * .10, .1, 8, 1); return m
def tour_lame(seed, H, a, b, loin=False):
    g = np.random.default_rng(seed); m = Mesh(); sec, rib = section(a, b * .8, min(a, b) * .12, 12.8, 1.6, 1.4, 5, 4, nerv=not loin); extrude(m, sec, [(0, 1, 0), (H * .8, .97, 0), (H, .90, 0)])
    P, N = contour(a * .9, b * .72, min(a, b) * .12, 5, .6); dalle(m, P, N, H + 1.2, 2.2, led=True)
    for y in np.arange(28, H - 12, 43.2):
        P, N = contour(a, b * .8, min(a, b) * .12, 5, 1.9); dalle(m, P, N, y, .8, led=True, s=1 - .03 * y / H)
        if not loin:
            for q in contour(a, b * .8, 2, 6, 1.1)[0][::2]: buisson(m, (q[0] * .98, y + .8, q[1] * .98), g.uniform(.8, 1.4), g, 1)
    return m
def tube(m, pts, rad, n=14, mat=1, ao=1., u0=0.):
    pts = np.asarray(pts, float); T = np.gradient(pts, axis=0); T /= np.linalg.norm(T, axis=1, keepdims=True); up = np.array([0, 0, 1.]) if abs(T[0, 1]) > .8 else np.array([0, 1., 0]); U = np.cross(T, up); U /= np.linalg.norm(U, axis=1, keepdims=True); W = np.cross(T, U)
    t = np.linspace(0, 2 * np.pi, n + 1); K = np.cos(t)[None, :, None] * U[:, None] + np.sin(t)[None, :, None] * W[:, None]; r = np.asarray(rad, float); r = r[:, None, None] if r.ndim == 1 else r[..., None]
    L = np.concatenate([[0], np.cumsum(np.linalg.norm(np.diff(pts, axis=0), axis=1))]); m.grid(pts[:, None] + K * r, K, np.stack(np.broadcast_arrays(t[None] * np.max(rad) + u0, L[:, None]), -1), mat, ao)
def tour_baobab(seed=5, H=300.):
    """Le repere de la ville : un tronc habite, des branches, des jardins en plateaux."""
    g = np.random.default_rng(seed); m = Mesh(); n = 72; t = np.linspace(0, 2 * np.pi, n + 1); hs = np.linspace(0, .56 * H, 30)
    R = lambda y: 30 * (1 + .75 * np.exp(-y / 16) + .20 * np.sin(np.clip(y / (.56 * H), 0, 1) * np.pi) - .30 * np.clip(y / (.56 * H), 0, 1)); cot = 1 + .075 * np.sin(t * 9 + .4) + .05 * np.sin(t * 5 + 1.3)
    P = np.stack([np.stack([R(y) * cot * np.cos(t), np.full(n + 1, y), R(y) * cot * np.sin(t)], 1) for y in hs]); N = np.stack([np.cos(t), 0 * t, np.sin(t)], 1); N = N + np.stack([np.sin(t), 0 * t, -np.cos(t)], 1) * (np.gradient(cot, t) / cot)[:, None]; N /= np.linalg.norm(N, axis=1, keepdims=True)
    m.grid(P, N[None], np.stack(np.broadcast_arrays(t[None] * 30, hs[:, None]), -1), 0, .72 + .28 * (cot - cot.min()) / np.ptp(cot))
    for y in np.arange(30, .5 * H, 34): c = np.stack([np.cos(t), np.sin(t)], 1); dalle(m, c * (R(y) * cot)[:, None] * 1.05, c, y, 1.2, led=True, creux=c * (R(y) * cot)[:, None] * .97)
    nb = 11; top = .54 * H
    for k in range(nb):
        an = 2 * np.pi * k / nb + g.uniform(-.12, .12); lo = g.uniform(62, 104); up = g.uniform(.24, .40) * H; s = np.linspace(0, 1, 14); d = np.array([np.cos(an), 0, np.sin(an)]); lat = np.array([-np.sin(an), 0, np.cos(an)]) * g.uniform(-12, 12)
        q = np.array([0, top - 14, 0]) + d * (8 + lo * s ** 1.05)[:, None] + np.array([0, 1, 0]) * (up * (s ** .72))[:, None] + lat * (s ** 2)[:, None]; tube(m, q, 9.5 * (1 - .72 * s ** .8), 12, 1, .95)
        for f, rr in ((1., g.uniform(20, 30)), (.66, g.uniform(13, 18))):
            e = q[int(round(f * 13))]; c = np.stack([np.cos(t[::3]), np.sin(t[::3])], 1); w = rr * (1 + .12 * np.sin(t[::3] * 3 + k))
            for z, sc in ((0, 1.), (7, .72), (13, .42)):
                pp = c * w[:, None] * sc + e[[0, 2]]; dalle(m, pp, c, e[1] + 2 + z, 1.1, led=True)
                extrude(m, [dict(p=c * w[:, None] * sc * .55, n=c, u=t[::3] * w * sc * .55, ao=np.full(len(c), .8), mat=3)], [(0, 1, 0), (6, 1, 0)]); v = m.v[-1]; v[:, 0] += e[0]; v[:, 2] += e[2]; v[:, 1] += e[1] + 2 + z
                for j in range(int(15 * sc) + 3):
                    a2 = g.uniform(0, 2 * np.pi); rj = rr * sc * g.uniform(.70, 1.0); buisson(m, (e[0] + np.cos(a2) * rj, e[1] + 4 + z, e[2] + np.sin(a2) * rj), g.uniform(2.6, 5.2), g, 1, ap=.8)
    return m
def baobab(seed):
    g = np.random.default_rng(seed); m = Mesh(); s = np.linspace(0, 1, 9); q = np.stack([.25 * np.sin(s * 2), s * 7.2, 0 * s], 1); tube(m, q, 1.55 * (1 + .5 * np.exp(-s * 9) + .12 * np.sin(s * 3)) * (1 - .30 * s), 12, 6, .9)
    for k in range(9):
        an = 2 * np.pi * k / 9 + g.uniform(-.3, .3); L = g.uniform(3.2, 5.2); d = np.array([np.cos(an), 0, np.sin(an)]); p = np.array([0, 6.6, 0]) + d * (L * s)[:, None] + np.array([0, 1, 0]) * (g.uniform(2.2, 4.2) * s ** .7)[:, None]; tube(m, p, .5 * (1 - .75 * s), 6, 6, .9)
        for j in range(3): buisson(m, p[-1 - 2 * j] + g.uniform(-.5, .5, 3) + [0, .5, 0], g.uniform(.9, 1.6), g, 1, ap=.6)
    return m
def pont(L=46., w=5.):
    m = Mesh(); s = np.linspace(0, 1, 25); x = (s - .5) * L; y = 4 * (1 - (2 * s - 1) ** 2)
    prof = [((-w / 2, 0), (-w / 2, 1.1), (-1, 0, 0)), ((w / 2, 0), (w / 2, 1.1), (1, 0, 0)), ((-w / 2, 0), (w / 2, 0), (0, -1, 0)), ((-w / 2, .15), (w / 2, .15), (0, 1, 0))]
    for a, b, n in prof: P = np.stack([np.stack([x, y + a[1], np.full(25, a[0])], 1), np.stack([x, y + b[1], np.full(25, b[0])], 1)]); m.grid(P, np.array([0, n[1], n[0]]), np.zeros((2, 25, 2)), 2, .8)
    for z in (-w / 2 - .06, w / 2 + .06): P = np.stack([np.stack([x, y - .25, np.full(25, z)], 1), np.stack([x, y + .05, np.full(25, z)], 1)]); m.grid(P, np.array([0, 0, np.sign(z)]), np.zeros((2, 25, 2)), 4, 1)
    g = np.random.default_rng(3)
    for xx in np.linspace(-L / 2 + 3, L / 2 - 3, 12):
        for z in (-1.9, 1.9): buisson(m, (xx, 4 * (1 - (2 * xx / L) ** 2) + .9, z), g.uniform(.5, .9), g, 1)
    return m
def bas(seed, a, b, H):
    """socle : arcades eclairees au bord de l'eau"""
    m = Mesh(); sec, _ = section(a, b, 1.2, 6.4, 1.2, .6, 4, 4); extrude(m, sec, [(0, 1.02, 0), (H, 1, 0)]); P, N = contour(a, b, 1.2, 4, 1.3); dalle(m, P, N, H + .6, 1., led=True); g = np.random.default_rng(seed)
    for _ in range(int((a + b) * .9)): buisson(m, (g.uniform(-a, a) * .92, H + 1.4, g.uniform(-b, b) * .92), g.uniform(.9, 2.2), g, 1)
    return m
