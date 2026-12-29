"""Circulation : pirogues, navettes et petits cars, en files dans le canal ; positions calculees pour tout instant."""
import pickle, pathlib; from moteur import *; R = pathlib.Path(__file__).parent
TEINTES = [(.95, .115, .065), (1., .62, .15), (.12, .35, 1.), (.1, .8, .5), (1., .9, .75)]
class Trafic:
    def __init__(s, E, voies, zone=(260., -1100.), seed=2):
        """voies : (x, y, vitesse signee selon -z, ecart moyen, part de pirogues)"""
        s.E = E; O = pickle.load(open(R / 'out/objets.pkl', 'rb')); s.G = {k: Geo(E, *v, ('objet',)) for k, v in O.items()}; g = np.random.default_rng(seed); s.L = []; s.z0, s.z1 = zone; Lz = s.z0 - s.z1
        for x, y, v, ec, pp in voies:
            n = int(Lz / ec); q = (np.arange(n) + g.uniform(-.3, .3, n)) * ec
            for k in range(n): s.L.append((x + g.uniform(-1.2, 1.2), y + g.uniform(-1.3, 1.3), q[k], v * 1., ['pir0', 'pir1', 'pir2'][g.integers(3)] if g.random() < pp else 'navette', g.random(), g.integers(5), g.uniform(0, 6)))
        s.fixe = {}
    def pose(s, t, extra=(), portee=700., oeil=None, lum=1.):
        """extra : (modele, matrice, graine, teinte)"""
        D = {k: [] for k in s.G}; S = []; Lz = s.z0 - s.z1
        for x, y, q, v, m, sd, c, ph in s.L:
            z = s.z0 - (q + v * t) % Lz
            if oeil is not None and (abs(z - oeil[2]) > portee): continue
            yy = y + .35 * np.sin(t * .9 + ph); M = mat34((x + .3 * np.sin(t * .6 + ph), yy, z), 0. if v > 0 else np.pi, 1., .02 * np.sin(t * .9 + ph + 1), .05 * np.sin(t * .7 + ph)); D[m].append(I(M, (sd, lum, 0, 0), (*TEINTES[c], 0))); s.lueurs(S, M, m, c, lum)
        for m, M, sd, c in extra: D[m].append(I(M, (sd, lum, 0, 0), (*TEINTES[c], 0))); s.lueurs(S, M, m, c, lum)
        for k, g in s.G.items(): g.inst(np.stack(D[k]) if D[k] else np.zeros((0, 20)))
        return S
    @staticmethod
    def lueurs(S, M, m, c, lum=1.):
        M = np.asarray(M); f = lambda p: M[:, :3] @ np.array(p, float) + M[:, 3]
        if m[:3] == 'pir':
            for z in (-3.4, 3.4): S.append([*f((0, -.1, z)), 1.3, *(np.array([.40, .60, 1.]) * .30 * lum), 0])
            S.append([*f((0, 3.15, -7.)), .7, *(np.array(TEINTES[c]) * 1.6 * lum), 0]); S.append([*f((0, 1.9, 7.)), .45, *(np.array([1., .08, .04]) * 1.2 * lum), 0])
        elif m == 'navette':
            for x in (-.55, .55): S.append([*f((x, .02, -2.6)), .55, *(np.array([1., .86, .66]) * 2.2 * lum), 0]); S.append([*f((x, .05, 2.6)), .40, *(np.array([1., .07, .04]) * 1.6 * lum), 0])
    @property
    def geos(s): return list(s.G.values())
