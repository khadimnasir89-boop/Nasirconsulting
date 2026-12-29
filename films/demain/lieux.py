"""Les lieux du voyage, hors de la ville."""
import json; from scene import *; from trafic import TEINTES
O_ = None
def terrains():
    global O_
    if O_ is None: O_ = pickle.load(open(R / 'out/terrains.pkl', 'rb'))
    return O_
UN = lambda *p, c=(1, 1, 1, 0): I(mat34((0, 0, 0)), p or (0, 1, 0, 0), c)
class Desert:
    def __init__(s, E):
        o = terrains(); s.E = E; s.g = [Geo(E, *o['dune'], ('objet',)), Geo(E, *o['dunes'], ('objet',))]; [g.inst(UN()) for g in s.g]; L = modeles(); g = np.random.default_rng(6); s.v = []
        # une cite lointaine et des tours solaires isolees
        P = {}
        for n, x, z, sc in [('t0', -250, -760, .9), ('t2', -205, -790, .85), ('t5', -290, -800, .9), ('t1', -330, -745, .8), ('t2', -165, -740, .6), ('t6', -240, -860, .95), ('t2', 330, -1150, 1.), ('t0', 380, -1190, 1.1), ('t5', 290, -1230, .9), ('t6', -640, 560, 1.), ('t0', -700, 610, 1.), ('t2', -590, 640, .9), ('t1', -660, 700, 1.), ('t5', 560, 420, 1.), ('t0', 610, 470, 1.), ('t2', 520, 520, .8)]: P.setdefault(n, []).append(I(mat34((x, 4, z), g.uniform(0, 3), sc), (g.uniform(), .5, .4, g.choice([0, 2])), (*np.array([.62, .40, .24]) * g.uniform(.85, 1.1), 0)))
        P['geant'] = [I(mat34((-430, 0, -1500), .8, .9), (.37, .5, .5, 0), (.56, .37, .23, 0))]
        for n, A in P.items(): q = Geo(E, *L[n][0], ('ville',)); q.inst(np.stack(A)); s.v.append(q)
    @property
    def geos(s): return s.g + s.v
class Savane:
    def __init__(s, E):
        from terrains import etang; o = terrains(); s.E = E; s.g = [Geo(E, *o['rive'], ('objet',)), Geo(E, *o['rives'], ('objet',)), Geo(E, *o['ponton'], ('objet',), ombre=True)]; [g.inst(UN(c=(.95, .36, .13, 0)) if k == 2 else UN()) for k, g in enumerate(s.g)]; s.g[2].inst(I(mat34((0, 0, 0)), (0, .24, 0, 0), (1., .42, .16, 0))); g = np.random.default_rng(12); s.B = []
        A = [(-9.5, 6.5, 1.15, 0), (13.5, -1.5, 1.0, 1), (-64, -62, 1.5, 2), (-38, -104, 1.35, 1), (24, -112, 1.6, 0), (58, -84, 1.5, 2), (70, -40, 1.3, 1), (-78, -20, 1.4, 0), (4, -150, 1.7, 2), (-20, -175, 1.6, 0), (48, -160, 1.7, 1), (-100, -130, 1.8, 1), (105, -120, 1.8, 0), (-140, -60, 1.7, 2), (-60, -210, 1.9, 2), (85, -230, 1.9, 0), (10, -250, 2., 1)]
        for k in range(3): L = [I(mat34((x, float(etang(np.array([x * 1.]), np.array([z * 1.]))[0]) - .15, z), g.uniform(0, 6), sc), (0, 0, 0, 0), (1, 1, 1, 0)) for x, z, sc, j in A if j == k]; q = Geo(E, *o[f'bao{k}'], ('ville',)); q.inst(np.stack(L)); s.B.append(q)
        n = 26000; x = g.uniform(-60, 60, n); z = g.uniform(-100, 26, n); h = etang(x, z); d = np.hypot(x, z - 3); ok = (h > .22) & ~((np.abs(x) < 3.0) & (z > -3.6) & (z < 4.8)) & (g.random(n) < np.clip(1.15 - d / 75, .12, 1)); x, z, h = x[ok], z[ok], h[ok]; s.H = []; r = g.integers(3, size=len(x))
        for k in range(3): m = r == k; L = [I(mat34((a, b - .05, c), g.uniform(0, 6), g.uniform(.65, 1.35) * (1 + .010 * np.hypot(a, c))), (g.random(), 0, 0, 0), (1, 1, 1, 0)) for a, b, c in zip(x[m], h[m], z[m])]; q = Geo(E, *o[f'touffe{k}'], ('objet',)); q.inst(np.stack(L)); s.H.append(q)
        # marches de lumiere : trois dalles entre le ponton et la porte
        from geo import Mesh, boite; m = Mesh(); boite(m, (0, 0, 0), (1.15, .07, .42), 21); boite(m, (0, .0, -.225), (1.17, .075, .025), 27); boite(m, (0, .0, .225), (1.17, .075, .025), 27); s.marche = Geo(E, *m.arr(), ('objet',), ombre=True); s.luc = np.stack([g.uniform(-16, 14, 90), g.uniform(.5, 4.5, 90), g.uniform(-24, 6, 90), g.uniform(0, 6, 90)], 1)
    def lucioles(s, t, k=1.):
        p = s.luc; q = p[:, :3] + np.stack([np.sin(t * .5 + p[:, 3]) * .8, np.sin(t * .8 + p[:, 3] * 2) * .35, np.cos(t * .4 + p[:, 3] * 3) * .8], 1); f = np.clip(np.sin(t * 1.9 + p[:, 3] * 5), 0, 1) ** 2 * k; L = [[*a, .075, 4.2 * b, 2.5 * b, .55 * b, 0] for a, b in zip(q, f) if b > .02]
        return L + [[-2.55, 3.62, z, 1.5, .75 * k, .36 * k, .11 * k, 0] for z in (-2.9, 1.2)]
    @property
    def geos(s): return ([s.marche] if s.marche.n else []) + [s.g[2], s.g[0]] + s.H + s.B + [s.g[1]]
ll = lambda lo, la: np.array([np.cos(np.radians(la)) * np.sin(np.radians(lo)), np.sin(np.radians(la)), np.cos(np.radians(la)) * np.cos(np.radians(lo))])
class Globe:
    R = 100.
    VILLES = [(-4.0, 5.3), (3.4, 6.5), (36.8, -1.3), (28.0, -26.2), (31.2, 30.0), (-7.6, 33.6), (2.35, 48.86), (-3.7, 40.4), (12.5, 41.9), (28.98, 41.0), (55.3, 25.2), (46.7, 24.7), (72.9, 19.1), (9.45, .4), (15.3, -4.3), (13.2, -8.8), (38.7, 9.0), (32.6, .3), (18.4, -33.9), (47.5, -18.9), (-.1, 51.5), (13.4, 52.5), (-46.6, -23.5), (-73.6, 45.5), (-74, 40.7), (-61, 14.6), (3.0, 36.7), (10.2, 36.8), (-8.0, 12.65), (2.1, 13.5), (-1.5, 12.4), (15.0, 12.1), (32.5, 15.6), (39.3, -6.8), (32.6, -25.9), (28.3, -15.4), (-13.7, 9.5), (11.5, 3.85), (4.9, 52.4), (77.2, 28.6)]
    def __init__(s, E, foyer=(-9.5, 14.2)):
        s.E = E; z = np.load(R / 'out/terre.npz'); s.T = []
        for a in (z['m'], z['l']): t = E.ctx.texture((4096, 2048), 1, np.ascontiguousarray(a).tobytes(), alignment=1); t.build_mipmaps(); t.filter = (moderngl.LINEAR_MIPMAP_LINEAR, moderngl.LINEAR); t.repeat_y = False; s.T.append(t)
        from geo import Mesh; lo, la = np.linspace(-np.pi, np.pi, 361), np.linspace(-np.pi / 2, np.pi / 2, 181); N = np.stack([np.cos(la)[:, None] * np.sin(lo), np.repeat(np.sin(la)[:, None], 361, 1), np.cos(la)[:, None] * np.cos(lo)], -1); m = Mesh(); m.grid(N, N, np.zeros((1, 1, 2)), 0, 1.); s.g = Geo(E, *m.arr(), ('terre',)); s.g.inst(I(mat34((0, 0, 0), 0, s.R), (0, 0, 0, 0), (1, 1, 1, 0))); s.f = ll(*foyer); s.B = [ll(*v) for v in s.VILLES]; g = np.random.default_rng(3); s.ret = g.uniform(0, .45, len(s.B)); s.arc = []
        for b in s.B: a = np.arccos(np.clip(s.f @ b, -1, 1)); q = np.linspace(0, 1, 90)[:, None]; p = (np.sin((1 - q) * a) * s.f + np.sin(q * a) * b) / np.sin(a); s.arc.append(p * (s.R * (1.0006 + (.055 + .13 * a) * a * .55 * np.sin(np.pi * q) ** .9)))
        s.lon = [np.linalg.norm(np.diff(a, axis=0), axis=1).sum() for a in s.arc]
    def branche(s, reveil=1., onde=0., etoile=1.): s.T[0].use(9); s.T[1].use(10); s.E.set('terre', masque=9, villes=10, centre=(0., 0., 0.), R=s.R, reveil=reveil, foyer=tuple(s.f), onde=onde); s.E.set('halo', centre=(0., 0., 0.), R=s.R, etoile=etoile)
    def liens(s, k, r=.16, force=1., retour=0.):
        """k : avancee des arcs (0-1.45) ; retour : les arcs se replient vers le foyer"""
        S = []
        for i, (a, L, d) in enumerate(zip(s.arc, s.lon, s.ret)):
            h = np.clip((k - d) / .8, 0, 1); h = 1 - (1 - h) ** 2.2; rr = np.clip(retour * 1.5 - d, 0, 1); q = L * h * (1 - rr ** 1.6)
            if q <= .01: continue
            s.E.trait(f'arc{i}', a, r, tete=q, force=force, coeur=5.); j = q / L * 89; j0 = int(min(j, 88)); p = a[j0] + (a[j0 + 1] - a[j0]) * (j - j0); S.append([*p, .85, 3.2 * force, .9 * force, .55 * force, 0])
            if h >= 1 and rr <= 0: w = np.clip((k - d - .8) * 2.2, 0, 1); S.append([*s.B[i] * s.R * 1.002, .5 + 2.6 * w, *(np.array([1.6, .45, .25]) * (1 - w) * force), 1])
        return S
    @property
    def geos(s): return [s.g]
