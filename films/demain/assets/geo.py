"""Construction de maillages : positions, normales, uv en metres, matiere, occlusion."""
import numpy as np
class Mesh:
    def __init__(s): s.v, s.i, s.n = [], [], 0
    def add(s, P, N, UV, mat, ao, idx):
        P = np.asarray(P, 'f4').reshape(-1, 3); k = len(P)
        N = np.broadcast_to(np.asarray(N, 'f4').reshape(-1, 3), (k, 3)); UV = np.broadcast_to(np.asarray(UV, 'f4').reshape(-1, 2), (k, 2))
        m = np.broadcast_to(np.asarray(mat, 'f4').reshape(-1, 1), (k, 1)); a = np.broadcast_to(np.asarray(ao, 'f4').reshape(-1, 1), (k, 1))
        s.v.append(np.concatenate([P, N, UV, m, a], 1)); s.i.append(np.asarray(idx, 'i4').reshape(-1, 3) + s.n); s.n += k
    def grid(s, P, N, UV, mat, ao):
        a, b = P.shape[:2]; q = np.arange(a * b).reshape(a, b); A, B, C, D = q[:-1, :-1].ravel(), q[:-1, 1:].ravel(), q[1:, 1:].ravel(), q[1:, :-1].ravel()
        ao = np.broadcast_to(np.asarray(ao, 'f4'), (a, b)).reshape(-1)
        s.add(P.reshape(-1, 3), np.broadcast_to(N, P.shape).reshape(-1, 3), np.broadcast_to(UV, (a, b, 2)).reshape(-1, 2), mat, ao, np.concatenate([np.stack([A, B, C], 1), np.stack([A, C, D], 1)]))
    def merge(s, o, M=None, t=(0, 0, 0), mat=None):
        v, i = o.arr(); v = v.copy()
        if M is not None: M = np.asarray(M, 'f4'); v[:, :3] = v[:, :3] @ M.T; n = v[:, 3:6] @ np.linalg.inv(M); v[:, 3:6] = n / np.maximum(np.linalg.norm(n, axis=1, keepdims=True), 1e-6)
        v[:, :3] += np.asarray(t, 'f4')
        if mat is not None: v[:, 8] = mat
        s.v.append(v); s.i.append(i + s.n); s.n += len(v)
    def arr(s): return np.concatenate(s.v).astype('f4'), np.concatenate(s.i).astype('i4')
    @property
    def tris(s): return sum(len(x) for x in s.i)

def ligne(p, n, u0=0., ao=1., mat=0):
    p = np.asarray(p, float); n = np.asarray(n, float); u = u0 + np.concatenate([[0], np.cumsum(np.linalg.norm(np.diff(p, axis=0), axis=1))])
    return dict(p=p, n=n, u=u, ao=np.broadcast_to(np.asarray(ao, float), (len(p),)), mat=mat)

def section(a, b, r, pas=6.4, lw=1.1, ld=.9, nr=5, coins=5, nerv=True, mat=0):
    """Plan rectangulaire a coins ronds, avec nervures. Sens : trigonometrique vu de dessus (x, z)."""
    out = []; rib = []; u = 0.
    cotes = [((a - r, -b), (a, 0)), ((a, b), (0, 0))]
    def cote(p0, p1, n):
        nonlocal u
        p0, p1, n = map(np.array, (p0, p1, n)); L = np.linalg.norm(p1 - p0); d = (p1 - p0) / max(L, 1e-6)
        if L < 1: return
        k = max(1, int(round(L / pas))) if nerv else 1; s = L / k
        for j in range(k):
            q0, q1 = p0 + d * s * j, p0 + d * s * (j + 1); w = lw / 2 if nerv else 0
            e0, e1 = q0 + d * (w if nerv else 0), q1 - d * (w if nerv else 0)
            m0, m1 = e0 + (e1 - e0) * .12, e1 - (e1 - e0) * .12
            out.append(ligne([e0, m0, m1, e1], [n] * 4, u + w, [.45, .92, .92, .45] if nerv else 1., mat)); u += s
        if nerv:
            for j in range(k + 1):
                c = p0 + d * s * j; t = np.linspace(np.pi, 0, nr); P = [c + d * np.cos(x) * lw / 2 + n * np.sin(x) * ld for x in t]; Nn = [d * np.cos(x) * ld + n * np.sin(x) * lw / 2 for x in t]
                Nn = [x / np.linalg.norm(x) for x in Nn]; out.append(ligne(P, Nn, 0, [.55] + [1] * (nr - 2) + [.55], 1)); rib.append((c + n * ld * .35, n))
    def coin(c, a0):
        nonlocal u
        t = np.linspace(a0, a0 + np.pi / 2, coins); n = np.stack([np.cos(t), np.sin(t)], 1); out.append(ligne(np.array(c) + n * r, n, u, .95, mat)); u += r * np.pi / 2
    A, B = a - r, b - r
    cote((-A, -b), (A, -b), (0, -1)); coin((A, -B), -np.pi / 2); cote((a, -B), (a, B), (1, 0)); coin((A, B), 0)
    cote((A, b), (-A, b), (0, 1)); coin((-A, B), np.pi / 2); cote((-a, B), (-a, -B), (-1, 0)); coin((-A, -B), np.pi)
    return out, rib

def contour(a, b, r, n=6, exc=0.):
    a, b, r = a + exc, b + exc, max(r + exc, .3); P, N = [], []
    for c, a0 in (((a - r, -(b - r)), -np.pi / 2), ((a - r, b - r), 0), ((-(a - r), b - r), np.pi / 2), ((-(a - r), -(b - r)), np.pi)):
        t = np.linspace(a0, a0 + np.pi / 2, n); k = np.stack([np.cos(t), np.sin(t)], 1); P.append(np.array(c) + k * r); N.append(k)
    P, N = np.concatenate(P), np.concatenate(N); return np.concatenate([P, P[:1]]), np.concatenate([N, N[:1]])

def rot(t): c, s = np.cos(t), np.sin(t); return np.array([[c, -s], [s, c]])
def extrude(m, sec, niv, mat=None):
    """niv : liste (y, echelle, torsion)."""
    y = np.array([q[0] for q in niv]); sc = np.array([q[1] for q in niv]); tw = np.array([q[2] for q in niv])
    for l in sec:
        P2 = np.stack([(l['p'] * s) @ rot(t).T for s, t in zip(sc, tw)]); N2 = np.stack([l['n'] @ rot(t).T for t in tw])
        ny = np.gradient(sc, y) if len(y) > 1 else 0 * y; ext = np.linalg.norm(l['p'], axis=1).mean()
        P = np.stack([P2[..., 0], np.broadcast_to(y[:, None], P2.shape[:2]), P2[..., 1]], -1); N = np.stack([N2[..., 0], np.broadcast_to((-ny * ext)[:, None], N2.shape[:2]), N2[..., 1]], -1); N /= np.linalg.norm(N, axis=-1, keepdims=True)
        UV = np.stack(np.broadcast_arrays(l['u'][None], y[:, None]), -1); m.grid(P, N, UV, l['mat'] if mat is None else mat, np.broadcast_to(l['ao'][None], P2.shape[:2]))
def dalle(m, P, N, y, h, tw=0., s=1., mat=2, led=None, creux=None):
    """dalle : tranche + dessus + dessous. creux : contour interieur (facultatif)."""
    R = rot(tw).T; p = (P * s) @ R; n = N @ R; c = (creux * s) @ R if creux is not None else p * 0 + p.mean(0)
    f = lambda q, yy: np.stack([q[:, 0], np.full(len(q), yy), q[:, 1]], 1); u = np.concatenate([[0], np.cumsum(np.linalg.norm(np.diff(p, axis=0), axis=1))])
    N3 = np.stack([n[:, 0], 0 * n[:, 0], n[:, 1]], 1); hh = h * .45 if led else h
    m.grid(np.stack([f(p, y - h), f(p, y - h + (h - hh))] if led else [f(p, y - h), f(p, y)]), N3[None], np.stack([np.stack([u, u * 0], 1)] * 2), mat, .8)
    if led: m.grid(np.stack([f(p, y - hh), f(p, y)]), N3[None], np.stack([np.stack([u, u * 0], 1)] * 2), 4, 1.)
    m.grid(np.stack([f(p, y), f(c, y)]), np.array([0, 1., 0]), np.stack([p, c]), mat, .95); m.grid(np.stack([f(p, y - h), f(c, y - h)]), np.array([0, -1., 0]), np.stack([p, c]), mat, .45)
def cyl(m, p0, p1, r0, r1, n=8, mat=1, ao=1., cap=False):
    p0, p1 = np.array(p0, float), np.array(p1, float); d = p1 - p0; L = np.linalg.norm(d); d /= max(L, 1e-9); a = np.array([0, 1., 0]) if abs(d[1]) < .9 else np.array([1., 0, 0]); u = np.cross(d, a); u /= np.linalg.norm(u); w = np.cross(d, u)
    t = np.linspace(0, 2 * np.pi, n + 1); k = np.cos(t)[:, None] * u + np.sin(t)[:, None] * w
    m.grid(np.stack([p0 + k * r0, p1 + k * r1]), k[None], np.stack(np.broadcast_arrays(t[None] * max(r0, r1), np.array([[0.], [L]])), -1), mat, ao)
    if cap: m.grid(np.stack([p1 + k * r1, p1 + k * 0]), d, np.zeros((2, n + 1, 2)), mat, ao)
def boite(m, c, s, mat=2, ao=1., yaw=0.):
    c, s = np.array(c, float), np.array(s, float) / 2; R = np.array([[np.cos(yaw), 0, np.sin(yaw)], [0, 1, 0], [-np.sin(yaw), 0, np.cos(yaw)]])
    for ax in range(3):
        for sg in (-1, 1):
            n = np.zeros(3); n[ax] = sg; a, b = [k for k in range(3) if k != ax]; q = np.zeros((2, 2, 3)); q[..., ax] = sg * s[ax]
            q[..., a] = np.array([[-1, 1], [-1, 1]]) * s[a]; q[..., b] = np.array([[-1, -1], [1, 1]]) * s[b]
            uv = np.stack([q[..., a] + s[a], q[..., b] + s[b]], -1) if ax != 0 else np.stack([q[..., 2] + s[2], q[..., 1] + s[1]], -1)
            m.grid(q @ R.T + c, (R @ n), uv, mat, ao)
def ico(n=1):
    t = (1 + 5 ** .5) / 2; v = np.array([[-1, t, 0], [1, t, 0], [-1, -t, 0], [1, -t, 0], [0, -1, t], [0, 1, t], [0, -1, -t], [0, 1, -t], [t, 0, -1], [t, 0, 1], [-t, 0, -1], [-t, 0, 1]], float); v /= np.linalg.norm(v[0])
    f = np.array([[0, 11, 5], [0, 5, 1], [0, 1, 7], [0, 7, 10], [0, 10, 11], [1, 5, 9], [5, 11, 4], [11, 10, 2], [10, 7, 6], [7, 1, 8], [3, 9, 4], [3, 4, 2], [3, 2, 6], [3, 6, 8], [3, 8, 9], [4, 9, 5], [2, 4, 11], [6, 2, 10], [8, 6, 7], [9, 8, 1]])
    for _ in range(n):
        d = {}; V = list(v); F = []
        def mid(a, b):
            k = (min(a, b), max(a, b))
            if k not in d: q = V[a] + V[b]; d[k] = len(V); V.append(q / np.linalg.norm(q))
            return d[k]
        for a, b, c in f: x, y, z = mid(a, b), mid(b, c), mid(c, a); F += [[a, x, z], [b, y, x], [c, z, y], [x, y, z]]
        v, f = np.array(V), np.array(F)
    return v, f
def buisson(m, c, r, rng, n=1, mat=5, ap=.75):
    v, f = ico(n); k = 1 + .35 * rng.uniform(-1, 1, len(v)); p = v * k[:, None] * np.array([r, r * ap, r]); m.add(p + np.array(c), v, v[:, :2], mat, .55 + .45 * np.clip(v[:, 1] * .5 + .5, 0, 1), f)
