"""Mise en scene des dix plans. Chaque plan : __init__(E) prepare, image(f, N) rend l'image f (comptee depuis le debut du plan)."""
from lieux import *; from trafic import *; from voiture import *; from passagere import *; from scipy.interpolate import PchipInterpolator, CubicSpline
FPS = 24.; CORAIL = (.95, .115, .065)
PLANS = dict(A=(0, 120), B=(120, 210), C=(210, 300), D=(300, 420), E=(420, 510), F=(510, 600), G=(600, 690), H=(690, 780), I=(780, 900))
lis = lambda a, b, x: (lambda t: t * t * (3 - 2 * t))(np.clip((x - a) / (b - a), 0, 1))
sort = lambda a, b, x, p=3: 1 - (1 - np.clip((x - a) / (b - a), 0, 1)) ** p
def cles(T, V, dur=False): V = np.array(V, float); return (PchipInterpolator if dur else CubicSpline)(T, V, axis=0, **({} if dur else dict(bc_type='clamped')))
def main_levee(t, a=1., g=0): return a * np.array([np.sin(t * 1.9 + g) * .6 + np.sin(t * 4.3 + 1 + g) * .25, np.sin(t * 2.3 + 2 + g) * .6 + np.sin(t * 5.1 + g) * .2, np.sin(t * 1.4 + 4 + g) * .5])
VOIES = [(-9.5, 34, 26, 38, .6), (9.5, 37, 30, 44, .5), (-15, 50, 34, 40, .4), (15.5, 27, -28, 42, .5), (-16, 22, -24, 46, .6), (3, 64, 30, 55, .5), (12, 78, -30, 60, .4), (-6, 92, 34, 70, .4)]
class Plan:
    N = 12; eau = True; expo = 2.6; obt = .5; post = {}
    def __init__(s, E): s.E = E; E.traits = []; E.faisceaux([]); E.omb = None; E.mode_fond = 'ciel'; E.lumieres([]); E.lutins(np.zeros((0, 8))); E.tous(omK=0.); s.prep(); hasattr(s, 'v') and s.v.fixe(s.cam, s.duree)
    duree = 3.75
    def sous(s, f): return s.N
    def image(s, f, N=None): t = f / FPS; E = s.E; s.avant(t); return E.image(s.cam, s.geos(), N=N or s.sous(f), obt=s.obt, maj=s.maj, eau=s.eau, expo=s.expo_(t), t=t, dt=1 / FPS, post=s.post_(t))
    def avant(s, t): pass
    def expo_(s, t): return s.expo
    def post_(s, t): return dict(grain=0., **s.post)
    def sonde_ville(s, P, r=700):
        v = s.v
        for n, (p, A, _) in v.par.items(): v.G[n][0].inst(A[:0]); v.G[n][1].inst(A[np.linalg.norm(p - P, axis=1) < r])
        s.E.sonde(P, v.geos)
class A(Plan):
    """Demain : la cite sur l'eau, une pirogue passe au-dessus de nous et vole."""
    expo = 2.4; post = dict(contr=1.42); duree = 5.
    def sous(s, f): return 22 if f < 16 else 12
    def prep(s):
        E = s.E; s.v = Ville(E); s.tr = Trafic(E, VOIES + [(-60, 60, -30, 60, .5), (-90, 38, -26, 70, .7), (70, 45, -30, 64, .6)]); heure(E, 'bleu', az=172, el=1.6, houle=.55, horS=(.62, .185, .050), nuS=(.70, .22, .11), zen=(.008, .024, .085), mid=(.030, .060, .165), fogP=(.00050, 70., .00004, 5.), ambSun=(.13, .045, .02)); s.tr.G['phare'].inst(I(mat34((64, 0, -1492), .4), (0, 1, 0, 0)))
        s.e = cles([0, 5.2], [(-60, 19, -1748), (-44, 30, -1676)], True); s.c = cles([0, 2.5, 5.2], [(-88, 104, -960), (-104, 118, -960), (-112, 128, -960)]); g = np.random.default_rng(8); s.q = cles([0, .55, 1.25, 2.3, 3.8, 5.3], [(6.8, 8.6, 3.5), (2.4, 5.6, 14.5), (-3.6, 4.6, 30), (-7.4, 7., 62), (-3., 14., 128), (4., 19, 205)])
        s.vol = [(g.uniform(-190, 150), g.uniform(24, 120), g.uniform(-1500, -1080), g.uniform(14, 26) * g.choice([-1, 1]), ['pir0', 'pir1', 'pir2'][k % 3], g.random(), int(g.integers(5))) for k in range(16)]
    def cam(s, t): return s.e(t) + main_levee(t, .10), s.c(t) + main_levee(t, .5, 3), 47 - 4 * lis(0, 5, t), .012 * np.sin(t * .8)
    def maj(s, t):
        Q = lambda t: s.e(t) + s.q(min(max(t + .26, 0), 5.3)); x, y, z = Q(t); vx, vy, vz = Q(t + .06) - Q(t); H = [('pir0', mat34((x, y, z), np.pi + np.arctan2(-vx, vz) * 1.25, 1., np.arctan2(vy, np.hypot(vx, vz)) * .6 + .03 * np.sin(t * 2), .20 * lis(.2, 1., t) - .32 * lis(1.1, 2.0, t) + .14 * lis(2.6, 4., t)), .9, 0)]
        H += [('pir1', mat34((-78 + 5 * t, 22 + .5 * np.sin(t), -1702 + 30 * t), np.pi - .15, 1., -.02, .04), .35, 1), ('pir2', mat34((-34 - 2 * t, 45 + np.sin(t * .8), -1668 + 34 * t), np.pi + .08, 1., -.03, -.05), .72, 2)]
        for x0, y0, z0, v, m, sd, c in s.vol: H.append((m, mat34((x0 + v * t, y0 + .6 * np.sin(t + sd * 9), z0), -np.pi / 2 if v > 0 else np.pi / 2, 1., 0, .05 * np.sin(t + sd * 5)), sd, c))
        S = s.tr.pose(t, H, portee=1500, oeil=(0, 0, -900)); a = np.radians(118 + 62 * t * 1.0); L = np.array([64, 63.2, -1492.]); s.E.lutins(S + [[*L, 9., 3.2, 2.4, 1.5, 1]]); dd = [np.array([np.cos(a + k * np.pi), -.030, np.sin(a + k * np.pi)]) for k in (0, 1)]; s.E.faisceaux([(L, 1.6, d, .022, (.075, .058, .038), 420.) for d in dd]); s.E.lumieres([((x + 9, y + 5, z - 9), 2., (150, 120, 88), 42.), ((x, y + 1.6, z), .4, (3.2, 2., 1.), 7.)]); s.v.trie(*s.E.cadre)
    def geos(s): return s.tr.geos + s.v.geos
class B(Plan):
    """Anonyme : un car gris, bandeau vide, que tout le monde double."""
    def prep(s): E = s.E; s.v = Ville(E); s.car = Car(E); s.tr = Trafic(E, VOIES, seed=5); heure(E, 'bleu', az=-4, el=1.5); s.off = cles([0, 3.9], [(3.9, 1.75, -15.2), (3.0, 1.25, -11.6)], True)
    def P(s, t): return np.array([.5 * np.sin(t * .7), 37 + .18 * np.sin(t * 1.7), -52 - 6.5 * t])
    def M(s, t): return mat34(s.P(t), .03 * np.sin(t * .7 + 1), 1., .008 * np.sin(t * 1.7 + 1), .022 * np.sin(t * 1.3))
    def cam(s, t): P = s.P(t); return P + s.off(t) + main_levee(t, .06), P + np.array([-.15, 1.55, 0]) + main_levee(t, .05, 2), 44, 0.
    def avant(s, t): s.sonde_ville(s.P(t) + [0, 1.2, 0])
    def maj(s, t):
        P = s.P(t); H = []
        for m, x, y, t0, v, sd, c in (('pir0', 4.6, 2.3, .42, 33, .05, 0), ('navette', -4.8, 1.4, .95, 38, .2, 1), ('pir1', -5.4, 4.2, 1.72, 34, .62, 2), ('navette', 4.9, -.6, 2.35, 40, .8, 3), ('pir2', 3.6, 4.9, 2.95, 34, .9, 0)): H.append((m, mat34(P + [x + .3 * np.sin(t * 2 + sd * 9), y, -(t - t0) * v], .05 * (-1 if x > 0 else 1), 1., .02, .07 * np.sin(t * 1.5 + sd * 7)), sd, c))
        S = s.tr.pose(t + 7.3, H, oeil=P, portee=620); M = s.M(t); s.car.place([(M, 0., .34, .10, 0., .45)]); s.E.lutins(S + Car.lueurs(M, .10, .45)); q = [(*np.array(h[1])[:, 3],) for h in H if abs(np.array(h[1])[2, 3] - P[2]) < 26]; s.E.lumieres([(a, .8, (9., 6.2, 3.6), 13.) for a in q] + [(P + [0, -1.2, z], .4, (.9, 1.2, 1.8), 8.) for z in (-2, 2)]); s.v.trie(*s.E.cadre)
    def geos(s): return s.car.geos + s.tr.geos + s.v.geos
class C(Plan):
    """Strategie : le phare envoie un trait, le car trouve son cap et file vers le large."""
    def sous(s, f): return 12 if f < 66 else 20
    def prep(s):
        E = s.E; s.v = Ville(E, O=[o for o in plan() if not (o[0] == 'pont' and o[3] == -700)] + [('pont', 0, 62, -745, 0, (1.12, 1.12, 1.12), (0, 0, 0, 0), (.5, .42, .34, 0))]); s.car = Car(E); s.tr = Trafic(E, [(x * 1.05, y, v, e, p) for x, y, v, e, p in VOIES if abs(x) > 5], seed=9); heure(E, 'bleu', 'nuit', .42, az=-2, el=1.8, houle=.5, horS=(.62, .20, .065))
        s.tr.G['phare'].inst(I(mat34((40, 0, -1540), .4), (0, 1, 0, 0))); T = np.linspace(0, 4.2, 400); V = 6.5 + 178 * lis(1.15, 4.0, T) ** 1.35; Z = -618 - np.concatenate([[0], np.cumsum((V[1:] + V[:-1]) / 2 * np.diff(T))]); s.z = lambda t: np.interp(t, T, Z); s.v_ = lambda t: np.interp(t, T, V)
        z = np.linspace(-560, -1535, 700); s.X = lambda z: 5.2 * np.sin((-618 - z) * .0145) * lis(-622, -680, z) + 40 * lis(-1000, -1530, z); s.Y = lambda z: 37 + 3.2 * np.sin((-618 - z) * .019) * lis(-622, -690, z) + 26 * lis(-1100, -1535, z); s.tz = z
    def P(s, t): z = s.z(t); return np.array([s.X(z), s.Y(z) + .15 * np.sin(t * 1.7), z])
    def cam(s, t):
        r = t - .16 * lis(1.2, 2.2, t); P = s.P(r); a = lis(1.2, 3.75, t); sec = .05 * lis(1.6, 3.4, t); e = P + np.array([2.6 - 1.6 * a, 3.0 - .8 * a, 12.4 + 1.6 * a]); q = s.P(t); return e + main_levee(t * 3, .04 + sec, 1), np.array([q[0] - 3.1 + 2.6 * a, q[1] + 4.4 - 2.2 * a, q[2] - 34]), 48 + 17 * a, -.03 * np.sin((-618 - q[2]) * .0145) * a
    def avant(s, t): s.sonde_ville(s.P(t) + [0, 1.2, 0])
    def maj(s, t):
        P = s.P(t); dz = 1.5; g = np.arctan2(s.X(P[2] - dz) - P[0], dz) * -1; M = mat34(P, g, 1., .02 - .10 * lis(1.15, 1.6, t) * (1 - lis(1.7, 3., t)), .25 * g * 3); al = lis(1.02, 1.22, t); ec = 1 + 1.6 * np.exp(-((t - 1.2) / .16) ** 2); s.car.place([(M, 0., .34 + .5 * al, .10 + .9 * al, 0., .45 + .9 * al * ec)]); S = s.tr.pose(t + 3.1, oeil=P, portee=1400)
        z = np.linspace(-1535, P[2] - 3.4, 420); K = np.stack([s.X(z), s.Y(z) + .72, z], 1); L = np.linalg.norm(np.diff(K, axis=0), axis=1).sum(); tete = L * lis(.42, 1.08, t) if t < 1.08 else 1e9
        for k in range(3): ph = K[:, 2] * .16 + k * 2.094 + t * 3; r = .42 * np.minimum(1, (P[2] - 3.4 - K[:, 2]) / 14)[:, None]; s.E.trait(f'cap{k}', K + (np.stack([np.cos(ph), np.sin(ph), 0 * ph], 1) * r if k else 0), .85 if k == 0 else .20, tete=tete, force=1.5 if k == 0 else 1.1, coeur=8.)
        a = np.array([40, 63.2, -1540.]); w = np.array([-.35 + .9 * (t - .55), -.026, 1.]); s.E.faisceaux([(a, 1.8, w, .026, (.085, .064, .042), 700.), (a, 1.8, -w, .026, (.085, .064, .042), 400.)] + [(P + np.array([x, .7, -3.4]), .15, (0, -.03, -1), .15, tuple(np.array([.16, .13, .085]) * al), 13.) for x in (-.66, .66)])
        fl = np.exp(-((t - 1.10) / .07) ** 2); s.E.lutins(S + Car.lueurs(M, .10 + .9 * al, .45 + .9 * al * ec) + [[*a, 10., 4.5, 3.4, 2.1, 1], [*(P + [0, .8, -4.2]), 3.0 + 3 * fl, *(np.array([5., 1.2, .7]) * fl), 0]]); s.E.lumieres([(P + [0, .6, -5.5], .5, tuple(np.array([26., 3.6, 2.]) * (al + 2 * fl)), 18.)] + [(P + [0, -1.2, z], .4, (1.6 * al + .7, 2 * al + .9, 3 * al + 1.2), 9.) for z in (-2, 2)]); s.v.trie(*s.E.cadre)
    def geos(s): return s.car.geos + s.tr.geos + s.v.geos
class D(Plan):
    """Branding : au-dessus des dunes, le trait s'enroule et la peinture se pose."""
    eau = False; expo = 1.05; N = 14
    def prep(s):
        E = s.E; s.l = Desert(E); s.car = Car(E); az, el = 229, 10; heure(E, 'or', az=az, el=el, zen=(.045, .145, .42), mid=(.30, .37, .50), horF=(.62, .46, .40)); E.omb = dict(geos=[s.car.omb], centre=lambda t: s.P(t) + [0, -3.2, 0], rayon=12.)
        s.o = cles([0, 1.25, 2.35, 3.55, 5.05], [(-4.9, 1.75, -8.2), (-6.0, 1.45, -2.6), (-6.7, 1.35, .9), (-7.4, 1.75, -7.4), (-5.0, 1.35, -11.6)]); s.c = cles([0, 1.25, 2.35, 3.55, 5.05], [(.1, 1.75, -2.2), (-.2, 2.02, -1.2), (-.2, 2.02, .15), (.1, 2.05, -.9), (.05, 2.25, -.3)])
    def P(s, t): return np.array([.6 * np.sin(t * .6), 8.6 + .30 * np.sin(t * 1.25), 40 - 27 * t])
    def M(s, t): return mat34(s.P(t), -.03 * np.cos(t * .6), 1., .012 * np.cos(t * 1.25), .035 * np.sin(t * .9))
    def cam(s, t): P = s.P(t); return P + s.o(t) + main_levee(t, .035), P + s.c(t), 43 - 2 * lis(2.4, 3.6, t), 0.
    def avant(s, t): s.E.sonde(s.P(t) + [0, 1.2, 0], s.l.geos)
    def maj(s, t):
        P, M = s.P(t), s.M(t); p = np.interp(t, [.30, 2.30, 3.05], [0, .74, 1.]); s.car.place([(M, p, .45, 1., 0., .7)]); fz = -3.4 + 6.8 * np.clip(p * 1.95, 0, 1.0); fin = lis(2.5, 3.3, t); z = np.linspace(-46, 3.6, 520); S = []
        for k in range(3):
            a = z * (.95 - .06 * k) + k * 2.094 - t * 5.2; r = np.where(z < -3.6, 2.0 * lis(-46, -5, z) + .15, 2.02) + .10 * np.sin(z * 2 + k); K = np.stack([np.cos(a) * r, 1.15 + np.sin(a) * r * .92, z], 1) @ M[:, :3].T + M[:, 3]; L = np.linalg.norm(np.diff(K, axis=0), axis=1); s_ = np.concatenate([[0], np.cumsum(L)]); i = np.searchsorted(z, min(fz + .5, 3.6)) - 1; q = np.interp(z[0] + (z[-1] - z[0]) * lis(2.05, 3.0, t), z, s_)
            s.E.trait(f'v{k}', K, .048 * np.clip((s_[i] - s_) / 1.6, .08, 1), tete=s_[i], queue=q - 6, force=1.25 * (1 - fin), coeur=2.6); 
            if fin < 1: S.append([*K[i], .42, *(np.array([5., 1.3, .7]) * (1 - fin)), 0])
        g = np.random.default_rng(4); n = 260; u = g.random(n); tn = .35 + 2.7 * u; ag = t - tn; ok = (ag > 0) & (ag < 1.1); zz = np.interp(tn, [.30, 2.30, 3.05], [-3.4, 3.4, 3.4]) + g.normal(0, .2, n); an = g.uniform(0, 6.28, n); rr = 1.25 + 1.5 * ag * g.uniform(.4, 1, n); W = s.P(0)
        for j in np.where(ok)[0]: q = M[:, :3] @ np.array([np.cos(an[j]) * rr[j], 1.15 + np.sin(an[j]) * rr[j] + .2 * ag[j], zz[j] + 5.5 * ag[j]]) + M[:, 3]; c = [np.array([4., .55, .3]), np.array([3.6, 1.9, .3]), np.array([.5, .9, 3.6])][j % 3]; S.append([*q, .028 + .03 * g.random(), *(c * (1 - ag[j] / 1.1) ** 1.5), 0])
        ecl = np.exp(-((t - 3.08) / .10) ** 2); S += Car.lueurs(M, .55, .4); s.E.lutins(S + [[*(M[:, :3] @ np.array([-1.1, 1.25, -3.0]) + M[:, 3]), 1.6, *(np.array([3., 2.2, 1.4]) * ecl), 1]]); F = lambda q: M[:, :3] @ np.array(q, float) + M[:, 3]
        s.E.lumieres([(F((-7, 5, -6)), 3., (62, 66, 74), 40.), (F((-2.4, 1.2, min(fz, 3.4))), .35, tuple(np.array([6., .8, .45]) * (1 - fin)), 6.), (F((2.4, 1.2, min(fz, 3.4))), .35, tuple(np.array([6., .8, .45]) * (1 - fin)), 6.)])
    def geos(s): return s.car.geos + s.l.geos
class E_(Plan):
    """Site internet : la nuit tombe, les tours s'eteignent, la page reste allumee."""
    N = 12
    def prep(s):
        E = s.E; O = [o for o in plan(7) if not (o[0] == 'geant')]; s.v = Ville(E, O=O + [('geant', 210, 0, -330, 2., 1.15, (.37, .55, .5, 0), (.44, .29, .19, 0))]); s.car = Car(E); heure(E, 'bleu', 'nuit', .55, az=150, el=1., houle=.55); im = Image.open(R / 'out/page.png').convert('RGB'); nu = Image.open(R / 'out/page_nue.png').convert('RGB'); s.H = 150.; s.W = s.H * im.width / im.height; s.pn = Panneau(E, im, nu, (s.W, s.H), 7.); s.C = np.array([-6., 96., 470.]); s.MP = mat34(s.C, 0.); s.b = tuple(json.load(open(R / 'out/bouton.json')))
        # cadre final : la photo de la page remplit l'ecran
        q = json.load(open(R / 'out/photo.json')); s.ph = np.array([(q[0] - .5) * s.W, (.5 - q[1]) * s.H, 0]) + s.C; s.hp = q[2] * s.H; s.fy = 40.; s.dz = s.hp / 2 / np.tan(np.radians(s.fy / 2))
        s.e = cles([0, 2.55, 3.72, 5], [(9, 21, 836), (6, 27, 800), (s.ph[0], s.ph[1], s.C[2] + s.dz), (s.ph[0], s.ph[1], s.C[2] + s.dz)], True); s.c = cles([0, 2.55, 3.72, 5], [(-2, 99, 470), (-4, 105, 470), tuple(s.ph), tuple(s.ph)], True)
    def P(s, t): return np.array([2.4 + .3 * np.sin(t), 19.1 + .16 * np.sin(t * 1.7), 818 - 20 * t])
    def cam(s, t): k = 1 - lis(2.6, 3.4, t); return s.e(t) + main_levee(t, .05 * k), s.c(t) + main_levee(t, .3 * k, 2), 46 - 6 * lis(2.4, 3.6, t), 0.
    def avant(s, t):
        k = lis(1.15, 2.1, t); U = dict(allume=1 - .985 * k); s.E.tous(**U); s.E.U.update(U); h = heure
        if not hasattr(s, 'n0') or abs(k - s.n0) > 1e-4: s.n0 = k; heure(s.E, 'bleu', 'nuit', .55 + .45 * k, az=150, el=1., houle=.55, allume=1 - .985 * k)
        s.sonde_ville(s.P(t) + [0, 1.2, 0], 500)
    def maj(s, t):
        M = mat34(s.P(t), .02, 1., .01, .02 * np.sin(t)); s.car.place([(M, 1., .6, 1., 0., .7)]); pg = lis(.42, 1.12, t); s.pn.regle(s.MP, cadre=float(sort(.05, .62, t, 2)), page=float(pg), nu=float(lis(2.75, 3.35, t)), force=float(.62 + .30 * lis(2.9, 3.5, t)), appui=float(np.exp(-((t - 2.25) / .16) ** 2)), bouton=s.b); S = Car.lueurs(M, .9, .6)
        P = s.P(t); K = np.stack([np.linspace(P[0], s.C[0], 200), 18 + (s.C[1] - s.H / 2 - 18) * np.linspace(0, 1, 200) ** 3, np.linspace(P[2] - 3.6, s.C[2] + .5, 200)], 1); s.E.trait('fil', K, .5, tete=1e9 if t > .1 else 340 * t / .1, force=.8 * (1 - lis(2.4, 3., t))); s.E.lutins(S); g = np.array([20., 16., 11.]) * pg; s.E.lumieres([((s.C[0], 60, s.C[2] + 60), 30., tuple(g * 330), 700.), (P + [0, -1.2, 0], .4, (1.6, 2., 3.), 9.)]); s.v.trie(*s.E.cadre)
    def geos(s): return s.car.geos + [s.pn] + s.v.geos
class F(Plan):
    """UX : elle leve la main, la marche se deplie, la porte glisse."""
    N = 12; expo = 2.35
    def image(s, f, N=None): return super().image(f - 8, N)   # huit images d'avance pour le fondu avec le plan E
    def prep(s):
        E = s.E; s.l = Savane(E); s.car = Car(E); s.pa = Passagere(E); s.pa.pose(mat34((-.75, .955, .3)), 0); heure(E, 'soir', az=-24, el=1.2, houle=.16); E.omb = dict(geos=[s.car.omb] + s.pa.geos[:2] + [s.l.g[2]], centre=(0, 1.5, -2), rayon=9., force=.9); s.e = cles([-.4, 3.9], [(-1.95, 2.35, 6.7), (-1.25, 2.05, 4.9)], True); s.c = cles([-.4, 3.9], [(.10, 2.35, -4), (.42, 2.10, -4)], True)
    def M(s, t): a = lis(1.0, 2.0, t); return mat34((1.35, 1.36 + .035 * np.sin(t * 1.8), -5.95), -np.pi / 2 + .20, 1., 0, -.012 * a)
    def cam(s, t): return s.e(t) + main_levee(t, .012), s.c(t) + main_levee(t, .02, 2), 42, 0.
    def avant(s, t): s.E.sonde((1.3, 2.4, -5.9), s.l.geos)
    def maj(s, t):
        M = s.M(t); op = sort(1.52, 2.35, t, 3); s.car.place([(M, 1., .95, .8, float(op), .8)]); L, S = [], []
        for k in range(3):
            a = sort(.98 + .15 * k, 1.42 + .15 * k, t, 3); y = 1.02 + .135 * k; L.append(I(mat34((.56 + .03 * k, y - .55 * (1 - a), -3.95 - .53 * k), 0, (max(a, .001),) * 3), (0, 1, 0, 0), (*np.array(CORAIL) * (.55 + 1.5 * np.exp(-((t - 1.25 - .15 * k) / .12) ** 2)), 0)))
        s.l.marche.inst(np.stack(L)); s.pa.pose(mat34((-.78, .955, .3), np.pi - .10 - .10 * lis(1.4, 2.4, t)), 9 + max(t, 0) * 26, .16 + .22 * lis(1.4, 2.3, t), -.04 * lis(.1, .6, t))
        q = np.linspace(0, 1, 160); a = np.array([-1.05, 2.55, .15]); b = np.array([.58, 1.06, -3.70]); K = a + (b - a) * q[:, None] + np.stack([.35 * np.sin(q * np.pi), .55 * np.sin(q * np.pi), 0 * q], 1); Lk = np.linalg.norm(np.diff(K, axis=0), axis=1).sum(); s.E.trait('geste', K, .055, tete=Lk * lis(.62, 1.05, t), queue=-4 + (Lk + 5) * lis(1.0, 1.6, t), force=1.1)
        s.E.lutins(s.l.lucioles(t + 2.) + Car.lueurs(M, .8, .7)); s.E.lumieres([((.9, 2.75, -4.7), .4, tuple(np.array([6.5, 4.0, 2.0]) * (.12 + .88 * op)), 12.), ((-2.55, 3.6, -2.9), .3, (2.6, 1.25, .38), 9.), ((-2.55, 3.6, 1.2), .3, (3.4, 1.65, .5), 9.), ((.6, 1.15, -4.3), .3, tuple(np.array([2.2, .32, .18]) * lis(1., 1.5, t)), 5.), ((1.6, 3.2, 3.2), 1.2, (1.4, 1.25, 1.5), 9.)])
    def geos(s): return s.pa.geos + s.car.geos + s.l.geos
class Orbite(Plan):
    eau = False; expo = 1.5; N = 16
    def prep(s):
        E = s.E; s.G = Globe(E, (-2, 11)); s.car = Car(E); E.mode_fond = 'halo'; E.U = {}; s.soleil(0.); E.tous(fogP=(0., 1., 0., 0.), ambUp=(.10, .13, .24), ambDn=(.10, .10, .14), ambSun=(.05, .05, .05), fogGlow=(0., 0., 0.), expoCity=1.); s.ph0 = s.G.f * 113.; s.haut = s.G.f; s.est = np.cross([0, 1, 0], s.haut); s.est /= np.linalg.norm(s.est); s.nord = np.cross(s.haut, s.est); s.sc = .55; g = np.random.default_rng(3); s.K = []
        for b in s.G.B: a = np.arccos(np.clip(s.G.f @ b, -1, 1)); m = s.G.f + b; m = m / np.linalg.norm(m) * (113 + 20 * a); q = np.linspace(0, 1, 90)[:, None]; s.K.append((1 - q) ** 2 * s.ph0 + 2 * q * (1 - q) * m + q ** 2 * b * 100.1)
        s.lon = [np.linalg.norm(np.diff(a, axis=0), axis=1).sum() for a in s.K]; s.ret = g.uniform(0, .5, len(s.K))
    def soleil(s, k): d = ll(121 - 13 * k, 9); s.E.U['sunDir'] = tuple(d); s.E.tous(sunDir=tuple(d), sunCol=(5. + 3 * k, 3.7 + 1.2 * k, 2.6))
    def halos(s, M, a, b): return [[*q[:3], q[3] * s.sc * .8, *q[4:]] for q in Car.lueurs(M, a, b)]
    def base(s, yaw, pitch=0., roll=0.):
        """repere du car : son haut est la verticale locale ; yaw autour de cette verticale (0 = nez vers le nord)"""
        B = np.stack([s.est, s.haut, -s.nord], 1); m = np.zeros((3, 4)); m[:, :3] = B @ mat34((0, 0, 0), yaw, 1., pitch, roll)[:, :3] * s.sc; return m
    def liens(s, k, retour=0., force=1.):
        S = []
        for i, (a, L, d) in enumerate(zip(s.K, s.lon, s.ret)):
            h = np.clip((k - d) / .8, 0, 1); h = 1 - (1 - h) ** 2.4; rr = lis(0, 1, np.clip(retour * 1.5 - d, 0, 1)); q = L * h * (1 - rr); f = force * (1 - .6 * rr)
            s.E.trait(f'arc{i}', a, .13, tete=q if q > .01 else -1., force=f * .8, coeur=5.)
            if q <= .01: continue
            j = q / L * 89; j0 = int(min(j, 88)); p = a[j0] + (a[j0 + 1] - a[j0]) * (j - j0); S.append([*p, .8, 2.6 * f, .55 * f, .32 * f, 0])
            if h >= 1 and rr <= 0: w = np.clip((k - d - .8) * 2.2, 0, 1); S.append([*s.G.B[i] * 100.2, .5 + 2.4 * w, *(np.array([1.5, .32, .18]) * (1 - w) * f), 1])
        return S
    def geos(s): return s.car.geos + s.G.geos
class G(Orbite):
    """Reseaux sociaux : du car partent des liens vers les villes du monde."""
    def sous(s, f): return 24 if 18 <= f < 62 else 12
    def prep(s): super().prep(); s.r = cles([0, .9, 2.0, 3.75, 4.2], [8.4, 9.2, 35, 118, 126], True); s.az = cles([0, 3.75, 4.2], [-52, -10, -8], True); s.el = cles([0, 1.2, 3.75, 4.2], [24, 32, 58, 59], True); s.cb = cles([0, 1., 2.2, 3.75, 4.2], [0, 0, .42, .72, .74], True); s.hz = 1.1
    def P(s, t): return s.ph0 + s.haut * (.08 * np.sin(t * 1.5))
    def cam(s, t):
        a, l, r = np.radians(s.az(t)), np.radians(s.el(t)), s.r(t); P = s.P(t); d = s.est * np.sin(a) * np.cos(l) - s.nord * np.cos(a) * np.cos(l) + s.haut * np.sin(l); k = float(s.cb(t)); up = s.haut * (1 - lis(0, .6, k)) + s.nord * lis(0, .6, k); return P + d * r + s.haut * .6 * s.sc, P * (1 - k) + (s.haut * 60 + s.nord * 26 + s.est * 14) * k + s.haut * s.hz * s.sc * (1 - k), 42, 0., up
    def avant(s, t): s.G.branche(1., 0.); s.E.sonde(s.P(t), s.G.geos)
    def maj(s, t):
        M = s.base(np.pi - .91 + .62 + .05 * t, .03, .05 * np.sin(t)); M[:, 3] = s.P(t); s.car.place([(M, 1., .7, 1., 0., .8)]); S = s.liens(lis(.35, 3.6, t) * 1.45); c = M[:, 3] + s.haut * .6; f = lis(.6, 2.2, t); s.E.lutins(S + s.halos(M, .6, .3) + [[*c, .6 + 2.6 * f, *(np.array([4., 1.0, .6]) * f), 0], [*c, 1.2 + 5. * f, *(np.array([.55, .09, .05]) * f), 0]]); e = np.array(s.cam(t)[0]); s.E.lumieres([(M[:, 3] + (e - M[:, 3]) / np.linalg.norm(e - M[:, 3]) * 4 + s.haut * 2.4 - s.est * 1.5, .5, (13., 13.6, 15.), 16.)])
class H(Orbite):
    """SEO : la recherche s'ecrit, les liens reviennent, la lumiere trouve le car."""
    def sous(s, f): return 24 if 34 <= f < 74 else 12
    def prep(s): super().prep(); s.r = cles([-.1, 1.35, 3.0, 4.], [118, 108, 7.6, 6.9], True); s.az = cles([-.1, 1.4, 3.1, 4.], [-10, -14, -70, -74], True); s.el = cles([-.1, 1.4, 3.1, 4.], [58, 55, 21, 20], True); s.cb = cles([-.1, 1.35, 2.7, 4.], [.72, .70, 0, 0], True); s.hz = 1.5
    P = G.P; cam = G.cam
    def avant(s, t): s.soleil(lis(1.6, 3.7, t)); s.G.branche(1. + .4 * lis(0, 1, t), 0.); s.E.sonde(s.P(t), s.G.geos)
    def maj(s, t):
        M = s.base(np.pi - 1.25 - .50 + .03 * t, .02, .03 * np.sin(t)); M[:, 3] = s.P(t); s.car.place([(M, 1., .7, 1., 0., .8)]); S = s.liens(1.45, retour=lis(1.35, 2.5, t) * 1.0); c = M[:, 3] + s.haut * .6; f = 1 - lis(1.9, 2.9, t); fl = np.exp(-((t - 1.62) / .14) ** 2)
        e, cb, fy, _, up = s.cam(t); w = (np.array(e) - c); dd = np.linalg.norm(w); w /= dd; r_ = np.cross(up, w); r_ /= np.linalg.norm(r_); u_ = np.cross(w, r_); an = np.linspace(-np.pi / 2, 1.5 * np.pi, 160); rr = dd * .118 * (1 + .55 * (1 - sort(1.45, 1.95, t))); K = c + w * .3 + (np.cos(an)[:, None] * r_ + np.sin(an)[:, None] * u_) * rr; L = 2 * np.pi * rr; s.E.trait('cible', K, dd * .010, tete=L * lis(1.42, 1.85, t), force=1.1 * (1 - lis(2.55, 3.05, t)), coeur=4.)
        s.E.lutins(S + s.halos(M, .6, .3) + [[*c, .6 + 2.6 * f, *(np.array([4., 1.0, .6]) * (f + 2 * fl)), 0], [*c, 1.2 + 5. * f, *(np.array([.55, .09, .05]) * f), 0]]); s.E.lumieres([(M[:, 3] + w * 4 + s.haut * 2.2 - s.est * 1.2, .5, (13., 13.6, 15.), 16.)])
def bulles():
    """projection des villes du plan G, image par image (pixels 1080 x 1920)"""
    from moteur import vue, persp
    class V: pass
    v = V(); g = G.__new__(G); g.G = V(); g.G.f = ll(-2, 11); g.G.B = [ll(*q) for q in Globe.VILLES]; g.ph0 = g.G.f * 113.; g.haut = g.G.f; g.est = np.cross([0, 1, 0], g.haut); g.est /= np.linalg.norm(g.est); g.nord = np.cross(g.haut, g.est); g.sc = .55; g.r = cles([0, .9, 2.0, 3.75, 4.2], [8.4, 9.2, 35, 118, 126], True); g.az = cles([0, 3.75, 4.2], [-52, -10, -8], True); g.el = cles([0, 1.2, 3.75, 4.2], [24, 32, 58, 59], True); g.cb = cles([0, 1., 2.2, 3.75, 4.2], [0, 0, .42, .72, .74], True); g.hz = 1.1; O = []
    for f in range(90):
        e, c, fy, ro, up = g.cam(f / FPS); M, *_ = vue(e, c, ro, up); W = persp(np.radians(fy), 1080 / 1920) @ M; L = []
        for b in g.G.B: p = b * 100.2; q = W @ np.append(p, 1); vis = b @ (np.array(e) / np.linalg.norm(e)) > 100 / np.linalg.norm(e) + .03; L.append([float((q[0] / q[3] * .5 + .5) * 1080), float((.5 - q[1] / q[3] * .5) * 1920), bool(vis and q[3] > 0)])
        O.append(L)
    json.dump(O, open(R / 'out/bulles.json', 'w'))
from marque import chemin_marque
class I_(Plan):
    """Aube : la flotte suit, puis la trainee du car dessine la marque dans le ciel."""
    N = 16; expo = 2.0
    def sous(s, f): return 48 if 38 <= f < 54 else 14
    def prep(s):
        E = s.E; s.car = Car(E); s.tr = Trafic(E, []); heure(E, 'aurore', az=189, el=2.3, houle=.6, horS=(1.05, .34, .105), nuS=(1.25, .40, .17), fogP=(.00026, 90., .00003, 5.)); g = np.random.default_rng(5); s.F = []
        for k, q in enumerate([(4.4, 2.4, 11), (-4.0, 3.6, 14), (6.6, 6.2, 22), (-6.4, 7.0, 25), (1.6, 8.4, 28), (-2.8, -2.8, 15), (5.2, -2.6, 20), (-8.0, .8, 30), (9.2, 1.6, 33), (.2, 12.5, 40), (-6.0, 13., 46), (6.6, 14.5, 50), (-1.5, 3.8, 36), (3.4, -5.2, 40), (11.5, 9.5, 48), (-11., 9.2, 50)]): s.F.append((['pir0', 'pir1', 'pir2', 'navette'][k % 4], np.array(q, float), g.random(), int(g.integers(5)), g.uniform(0, 6)))
        s.o = cles([0, 1.6, 2.3, 5.2], [(-3.4, .9, -13.5), (-2.6, .4, -11.2), (-2.4, .5, -11.5), (-2.4, .5, -11.5)], True); s.K, s.W, s.S = chemin_marque(420)
    def P(s, t): return np.array([.5 * np.sin(t * .7), 21 + .3 * np.sin(t * 1.3), -30 * t])
    def cam(s, t): P = s.P(t); k = lis(1.75, 2.75, t); return P + s.o(t) + main_levee(t, .05 * (1 - k)), P + np.array([.1, 2.1, 0]) * (1 - k) + (s.o(t) + np.array([0, 60., 100.])) * k, 44, 0.
    def plan_ciel(s, t, q):
        """point q (en pixels 1080 x 1920) place a 120 m devant la camera"""
        e, c, fy, _ = s.cam(t); f = np.array(c) - e; f /= np.linalg.norm(f); r = np.cross(f, [0, 1, 0]); r /= np.linalg.norm(r); u = np.cross(r, f); k = 120 * np.tan(np.radians(fy / 2)) / 960; q = np.atleast_2d(q); return e + f * 120 + ((q[:, :1] - 540) * r + (960 - q[:, 1:2]) * u) * k, k
    def avant(s, t): s.E.sonde(s.P(t) + [0, 1.2, 0], [])
    def maj(s, t):
        P = s.P(t); d = lis(1.55, 2.5, t); d = np.clip((t - 1.45) / 1.0, 0, 2.2); M = mat34(P + np.array([-1.3 * d, 9.5 * d ** 1.6, -27 * d ** 2.1]), 0., 1., .30 * min(d, 1), .03 * np.sin(t)); B = [(M, 1., .5, .9, 0., .8)]; L = Car.lueurs(M, .7, .4); H = [(m, mat34(P + o + [.4 * np.sin(t + p), .4 * np.sin(t * 1.3 + p), .8 * np.sin(t * .7 + p)], 0, 1., .02, .05 * np.sin(t + p)), sd, c) for m, o, sd, c, p in s.F]; S = s.tr.pose(t, H, lum=1.)
        q = lis(2.35, 4.35, t); n = len(s.K); i = q * (n - 1)
        if q > 0:
            K, k = s.plan_ciel(t, s.K); lar = 7. + (s.W - 7.) * sort(3.9, 4.8, t, 2) * 0; tete = s.S[-1] * k * q; s.E.trait('marque', K, lar * k * 2.2, tete=tete, c=CORAIL, force=1.3, coeur=3.2); h = K[int(i)]; S += [[*h, 34 * k, 7., 3.2, 2., 0], [*h, 120 * k, 1.2, .5, .3, 0]]
        s.car.place(B); s.E.lutins(S + L); w = s.cam(t)[0]; s.E.lumieres([(M[:, 3] + np.array([-3.5, 3.5, -8]), 2.5, (34, 31, 32), 40.)])
    def geos(s): return s.car.geos + s.tr.geos
class J(Plan):
    """Le petit car traverse le carton de fin en tirant le trait. Rendu detoure (couleur + alpha)."""
    eau = False; N = 16; expo = 1.0; obt = .14
    def prep(s): E = s.E; s.car = Car(E); heure(E, 'or', az=230, el=38, zen=(.55, .62, .78), mid=(.95, .95, .98), horF=(1.1, 1.05, 1.), horS=(1.5, 1.35, 1.2), nuages=0., soleil=(0., 0., .01, 0.), sunCol=(3.2, 2.9, 2.5), ambUp=(.75, .80, .92), ambDn=(.55, .52, .50), ambSun=(.2, .18, .15), fogP=(0., 50., 0., 5.), fogGlow=(0., 0., 0.)); E.sonde((0, 0, 0), []); E.mode_fond = 'rien'; s.E.lumieres([((-6, 5, -9), 2., (60, 58, 56), 40.)])
    LARG = 13.6                                                       # largeur de la vue en metres pour 1080 px
    def X(s, t): return -s.LARG * .5 - 4.2 + (s.LARG + 8.4) * np.clip(t / 1.75, 0, 1.2) ** 1.12
    def cam(s, t): d = 60.; fy = 2 * np.degrees(np.arctan(s.LARG * 960 / 1080 / 2 / d * 2)); return np.array([0, 5.5, -d]) * -1 * np.array([1, -1, 1]), np.array([0, 1.0, 0]), fy / 2 * 2, 0.
    def maj(s, t): v = .06 * np.sin(t * 3.); s.car.place([(mat34((s.X(t), v, 0), -np.pi / 2 - .16, 1., .015 * np.sin(t * 4), 0.), 1., .35, 1., 0., .7)])
    def geos(s): return s.car.geos
    def image(s, f, N=None):
        t = f / FPS; E = s.E; E.image(s.cam, s.geos(), N=N or s.N, obt=s.obt, maj=s.maj, eau=False, t=t, dt=1 / FPS, sortie=False); a = np.frombuffer(E.fa.read(components=4, dtype='f4'), 'f4').reshape(E.H, E.W, 4).copy(); al = np.clip(a[..., 3:], 0, 1); a[..., :3] /= np.maximum(al, 1e-3); a[..., 3] = 1; E.acc.write(a.astype('f4').tobytes()); im = E.finir(s.expo, dict(bloom=0., vign=0., grain=0., aberr=0.), None); return np.dstack([im, (al[::-1, :, 0] * 255).astype('u1')])
CL = dict(J=J, A=A, B=B, C=C, D=D, E=E_, F=F, G=G, H=H, I=I_)
