"""Modelage par distance signee : on ecrit la forme, on en tire un maillage lisse avec ses normales."""
import numpy as np, fast_simplification
from skimage.measure import marching_cubes
f4 = np.float32
def L2(*a): return np.sqrt(sum(x * x for x in a))
def boite(p, c, h, r=0.):
    q = [np.abs(p[k] - c[k]) - (h[k] - r) for k in range(3)]; m = np.maximum(np.maximum(q[0], q[1]), q[2]); return L2(*[np.maximum(x, 0) for x in q]) + np.minimum(m, 0) - r
def rect(x, y, cx, cy, hx, hy, r): q0, q1 = np.abs(x - cx) - hx + r, np.abs(y - cy) - hy + r; return L2(np.maximum(q0, 0), np.maximum(q1, 0)) + np.minimum(np.maximum(q0, q1), 0) - r
def U(a, b, k=0.):
    if k <= 0: return np.minimum(a, b)
    h = np.maximum(k - np.abs(a - b), 0) / k; return np.minimum(a, b) - h * h * k * .25
def X(a, b, k=0.): return -U(-a, -b, k)
def S(a, b, k=0.): return X(a, -b, k)
def capsule(p, a, b, r):
    a, b = np.array(a, float), np.array(b, float); d = b - a; pa = [p[k] - a[k] for k in range(3)]; t = np.clip(sum(pa[k] * d[k] for k in range(3)) / (d @ d), 0, 1); return L2(*[pa[k] - d[k] * t for k in range(3)]) - r
def capsc(p, a, b, ra, rb):
    a, b = np.array(a, float), np.array(b, float); d = b - a; pa = [p[k] - a[k] for k in range(3)]; t = np.clip(sum(pa[k] * d[k] for k in range(3)) / (d @ d), 0, 1); return L2(*[pa[k] - d[k] * t for k in range(3)]) - (ra + (rb - ra) * t)
def cylx(p, c, r, h, e=0.):  # axe x
    q0, q1 = L2(p[1] - c[1], p[2] - c[2]) - r + e, np.abs(p[0] - c[0]) - h + e; return L2(np.maximum(q0, 0), np.maximum(q1, 0)) + np.minimum(np.maximum(q0, q1), 0) - e
def cyly(p, c, r, h, e=0.):
    q0, q1 = L2(p[0] - c[0], p[2] - c[2]) - r + e, np.abs(p[1] - c[1]) - h + e; return L2(np.maximum(q0, 0), np.maximum(q1, 0)) + np.minimum(np.maximum(q0, q1), 0) - e
def cylz(p, c, r, h, e=0.):
    q0, q1 = L2(p[0] - c[0], p[1] - c[1]) - r + e, np.abs(p[2] - c[2]) - h + e; return L2(np.maximum(q0, 0), np.maximum(q1, 0)) + np.minimum(np.maximum(q0, q1), 0) - e
def ellipsoide(p, c, r): k0 = L2(*[(p[i] - c[i]) / r[i] for i in range(3)]); k1 = L2(*[(p[i] - c[i]) / r[i] ** 2 for i in range(3)]); return k0 * (k0 - 1) / np.maximum(k1, 1e-6)
def torey(p, c, R, r): q = L2(p[0] - c[0], p[2] - c[2]) - R; return L2(q, p[1] - c[1]) - r
def maille(fn, lo, hi, pas, garde=.25, err=None):
    lo, hi = np.array(lo, float), np.array(hi, float); n = np.ceil((hi - lo) / pas).astype(int) + 1; ax = [(lo[k] + pas * np.arange(n[k])).astype(f4) for k in range(3)]; D = np.empty(n, f4); B = 48
    for i in range(0, n[0], B):
        g = np.meshgrid(ax[0][i:i + B], ax[1], ax[2], indexing='ij'); D[i:i + B] = fn(g)
    v, f, _, _ = marching_cubes(D, 0.); v = v * pas + lo; f = f[:, ::-1]
    if garde < 1: v, f = fast_simplification.simplify(v.astype(f4), f.astype(np.int64), 1 - garde, agg=3)
    e = pas * .6; N = np.stack([fn([v[:, j] + (e if j == k else 0) for j in range(3)]) - fn([v[:, j] - (e if j == k else 0) for j in range(3)]) for k in range(3)], 1); N /= np.maximum(np.linalg.norm(N, axis=1, keepdims=True), 1e-9); return v, f, N
def occlusion(v, n, vt, ft, k=64, dmax=1.2, eps=.012):
    """part de ciel visible depuis chaque sommet (rayons sur le maillage complet)"""
    import trimesh; from trimesh.ray.ray_pyembree import RayMeshIntersector
    R = RayMeshIntersector(trimesh.Trimesh(vt, ft, process=False)); g = np.random.default_rng(1); out = np.zeros(len(v)); a = np.abs(n[:, 0:1]) > .8; t = np.cross(n, np.where(a, [0, 1., 0], [1., 0, 0])); t /= np.linalg.norm(t, axis=1, keepdims=True); b = np.cross(n, t)
    for i in range(k):
        r = np.sqrt((i + .5) / k); p = i * 2.399963; d = t * r * np.cos(p) + b * r * np.sin(p) + n * np.sqrt(1 - r * r); h = R.intersects_first(v + n * eps, d); loc = h >= 0
        if loc.any(): idx = np.where(loc)[0]; tri = vt[ft[h[idx]]]; nn = np.cross(tri[:, 1] - tri[:, 0], tri[:, 2] - tri[:, 0]); tt = np.einsum('ij,ij->i', tri[:, 0] - v[idx], nn) / np.where(np.abs(q := np.einsum('ij,ij->i', d[idx], nn)) < 1e-9, 1e-9, q); out[idx] += np.clip(1 - np.abs(tt) / dmax, 0, 1)
    return 1 - out / k
