"""La passagere : boubou simule, tete et coiffe modelees, avant-bras et mains."""
import sys, pathlib, pickle, numpy as np; R_ = pathlib.Path(__file__).parent; sys.path[:0] = [str(R_ / 'assets'), str(R_ / 'engine')]
from moteur import *; import sdf as sd
def tete_():
    p_ = lambda p: sd.U(sd.U(sd.U(sd.ellipsoide(p, (0, .022, -.012), (.077, .098, .096)), sd.ellipsoide(p, (0, -.052, .022), (.054, .062, .064)), .05), sd.capsc(p, (0, -.06, -.018), (0, -.21, -.035), .046, .056), .035), np.minimum(sd.capsc(p, (0, .008, .083), (0, -.026, .102), .008, .013), sd.ellipsoide([np.abs(p[0]), p[1], p[2]], (.079, -.008, -.012), (.012, .030, .020))), .014)
    def coiffe(p):
        x, y, z = p; a = np.arctan2(x, z + .03); yy = y - .18 * (z + .02); d = sd.ellipsoide([x, yy, z], (0, .070, -.026), (.104, .078, .122)); d = d + .0052 * np.sin(yy * 145 + 1.6 * np.sin(a * 2.)) ; d = sd.X(d, -(yy - .012 - .012 * np.cos(a)), .012)
        n1 = sd.ellipsoide([x * .94 + y * .34 - .055, -.34 * x + y * .94 - .125, z + .075], (0, 0, 0), (.088, .052, .058)); n2 = sd.ellipsoide([x * .90 - y * .42 + .070, .42 * x + y * .90 - .118, z + .085], (0, 0, 0), (.095, .044, .055)); n3 = sd.ellipsoide(p, (0, .100, -.120), (.040, .040, .038))
        n = np.minimum(n1, n2) + .0045 * np.sin((x * 1.3 + y) * 120); return sd.U(sd.U(d, n, .018), n3, .010)
    O = []
    for f, lo, hi, m, g in ((p_, (-.12, -.24, -.14), (.12, .14, .14), 23, .35), (coiffe, (-.20, -.02, -.20), (.20, .25, .14), 39, .35)): v, t, n = sd.maille(f, lo, hi, .0045, g); O.append((np.concatenate([v, n, v[:, :2], np.full((len(v), 1), m), np.ones((len(v), 1))], 1), t))
    b = lambda p: sd.L2(sd.L2(p[1] + .062, p[2] + .012) - .024, np.abs(p[0]) - .088) - .0035; v, t, n = sd.maille(b, (-.10, -.10, -.05), (.10, -.03, .03), .0022, .5); O.append((np.concatenate([v, n, v[:, :2], np.full((len(v), 1), 40), np.ones((len(v), 1))], 1), t)); return O
def bras(m, S, E, W):
    """bras d'un seul tenant : epaule S, coude E, poignet W ; coude arrondi, repere transporte le long de la courbe (aucune vrille)"""
    u, v = (E - S) / np.linalg.norm(E - S), (W - E) / np.linalg.norm(W - E); a, b = E - u * .055, E + v * .055; q = np.linspace(0, 1, 9)[:, None]; P = np.concatenate([S + (a - S) * np.linspace(0, 1, 9, endpoint=False)[:, None], (1 - q) ** 2 * a + 2 * q * (1 - q) * E + q ** 2 * b, b + (W - b) * np.linspace(0, 1, 10)[1:, None]])
    s = np.concatenate([[0], np.cumsum(np.linalg.norm(np.diff(P, axis=0), axis=1))]); s /= s[-1]; r = np.interp(s, [0, .20, .42, .52, .64, .82, 1.], [.052, .051, .044, .0415, .0425, .034, .026]); T = np.gradient(P, axis=0); T /= np.linalg.norm(T, axis=1, keepdims=True)
    n = np.cross(T[0], [0, 0, 1.]); n /= np.linalg.norm(n); t = np.linspace(0, 2 * np.pi, 19); G, N = [], []
    for k in range(len(P)):
        n = n - T[k] * (n @ T[k]); n /= np.linalg.norm(n); w = np.cross(T[k], n); K = np.cos(t)[:, None] * n + np.sin(t)[:, None] * w; G.append(P[k] + K * r[k]); N.append(K)
    m.grid(np.stack(G), np.stack(N), np.zeros((1, 1, 2)), 23, .95); from geo import ico; f = ico(2); m.add(f[0] * .052 + S, f[0], np.zeros((1, 2)), 23, .9, f[1])
class Passagere:
    def __init__(s, E):
        z = np.load(R_ / 'out/boubou.npz'); c = lambda a: np.stack([a[..., 0], a[..., 2], -a[..., 1]], -1); s.V = c(z['v']); s.f = z['f'].astype('i4'); s.uv = z['uv']; s.K = c(z['corps']); s.E = E; n = len(s.uv)
        v = np.zeros((n, 10), 'f4'); v[:, 6:8] = s.uv; v[:, 8] = 38; v[:, 9] = 1; s.v = v; s.tissu = Geo(E, v, s.f, ('objet',), ombre=True); f = R_ / 'out/tete.pkl'
        if not f.exists(): pickle.dump(tete_(), open(f, 'wb'))
        O = pickle.load(open(f, 'rb')); o = 0; a, b = [], []
        for x, t in O: a.append(x); b.append(t + o); o += len(x)
        s.tete = Geo(E, np.concatenate(a), np.concatenate(b), ('objet',), ombre=True); s.main = None
    def pose(s, M, k, tourne=0., hoche=0.):
        """k : image de la simulation (0-90), M : matrice 3x4, tourne : rotation de la tete"""
        k = float(np.clip(k, 0, len(s.V) - 1.001)); i = int(k); q = k - i; P = s.V[i] * (1 - q) + s.V[i + 1] * q; J = s.K[i] * (1 - q) + s.K[i + 1] * q; a, b, c = P[s.f[:, 0]], P[s.f[:, 1]], P[s.f[:, 2]]; fn = np.cross(b - a, c - a); N = np.stack([sum(np.bincount(s.f[:, j], fn[:, d], len(P)) for j in range(3)) for d in range(3)], 1); N /= np.maximum(np.linalg.norm(N, axis=1, keepdims=True), 1e-9)
        s.v[:, :3] = P; s.v[:, 3:6] = N; s.v[:, 9] = np.clip(.55 + .45 * P[:, 1] / 1.4, 0, 1); s.tissu.vb.write(s.v.tobytes()); M = np.asarray(M, float); s.tissu.inst(I(M, (0, 1, 0, 0), (1, 1, 1, 0)))
        cou, te, md, cd, mg, cg = J; L = mat34(te + [0, .015, 0], tourne, 1.06, hoche); L4 = np.eye(4); L4[:3] = L; M4 = np.eye(4); M4[:3] = M; s.tete.inst(I((M4 @ L4)[:3], (0, 1, 0, 0), (1, 1, 1, 0)))
        from geo import Mesh, cyl, ico; m = Mesh()
        epd = np.array([-.185, 1.36, -.0002 * np.sin((60 + k) * .09)]); epg = np.array([.185, 1.36, 0.])      # epaules : memes points que dans la simulation du tissu
        for ep, a, b in ((epd, cd, md), (epg, cg, mg)):
            bras(m, ep, a, b)
            d = (b - a) / np.linalg.norm(b - a); v, f = ico(2); h = b + d * .052; u = np.cross(d, [0, 0, 1.]); u /= np.linalg.norm(u); w = np.cross(d, u); B = np.stack([u * .036, w * .018, d * .062], 1); m.add(v @ B.T + h, v, np.zeros((1, 2)), 23, 1, f)
            for j in range(4): e = h + u * (.025 * (j - 1.5) / 1.5) + d * .045; cyl(m, e, e + d * (.062 - .008 * abs(j - 1.3)) + u * .008 * (j - 1.5), .0088, .0065, 6, 23, 1., True)
            cyl(m, h + u * .034 - d * .02, h + u * .068 + d * .030, .010, .007, 6, 23, 1., True)
            for r in (.0, .016): c = b - d * (.02 + r); cyl(m, c - d * .004, c + d * .004, .034, .034, 14, 40)
        for x in (-.085, .085):                                   # pieds et sandales
            v, f = ico(2); m.add(v * [.040, .030, .118] + [x, .042, .055], v, np.zeros((1, 2)), 23, 1, f); cyl(m, (x, .03, 0), (x, .30, 0), .036, .046, 10, 23); m.add(v * [.050, .012, .135] + [x, .012, .05], v, np.zeros((1, 2)), 21, 1, f)
        v, f = m.arr()
        if s.main is None: s.main = Geo(s.E, v, f, ('objet',), ombre=True)
        else: s.main.vb.write(np.ascontiguousarray(v, 'f4').tobytes())
        s.main.inst(I(M, (0, 1, 0, 0), (1, 1, 1, 0)))
    @property
    def geos(s): return [s.tissu, s.tete, s.main]
