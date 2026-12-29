"""La ville, placee une fois pour toutes. Axe du canal : -z vers la mer et le phare."""
import sys, numpy as np, pathlib, pickle
R = pathlib.Path(__file__).parent; sys.path[:0] = [str(R / 'engine'), str(R / 'assets')]
from moteur import *; import ville as V_
MUR = [(.46, .27, .16), (.52, .36, .22), (.40, .21, .13), (.58, .46, .33), (.33, .20, .14), (.50, .31, .19)]
def modeles():
    f = R / 'out/ville.pkl'
    if f.exists(): return pickle.loads(f.read_bytes())
    L = {}
    for k, (n, H, a, b) in enumerate([('banco', 170, 15, 17), ('banco', 235, 17, 15), ('banco', 120, 18, 20), ('torse', 190, 14, 16), ('torse', 260, 16, 15), ('calebasse', 150, 17, 17), ('calebasse', 210, 19, 19), ('lame', 200, 12, 21), ('lame', 150, 13, 24)]):
        fn = getattr(V_, 'tour_' + n); L[f't{k}'] = (fn(k + 11, H, a, b, False).arr(), fn(k + 11, H, a, b, True).arr(), n)
    L['geant'] = (V_.tour_baobab().arr(),) * 2 + ('geant',); L['arbre'] = (V_.baobab(2).arr(),) * 2 + ('arbre',); L['pont'] = (V_.pont().arr(),) * 2 + ('pont',)
    for k in range(3): L[f'bas{k}'] = (V_.bas(k, 21, 19, 11 + 3 * k).arr(),) * 2 + ('bas',)
    f.write_bytes(pickle.dumps(L)); return L
def plan(seed=4):
    """liste (modele, x, y, z, yaw, echelle, params, couleur)"""
    g = np.random.default_rng(seed); O = []
    def P(st): return (g.uniform(.05, 1), g.uniform(.22, .55), g.uniform(.05, .75), st)
    def C(led=None): c = np.array(MUR[g.integers(len(MUR))]) * g.uniform(.85, 1.12); return (*c, g.choice([0, 0, 0, 0, 1, 2]) if led is None else led)
    noms = [f't{k}' for k in range(9)]; der = None
    for cote in (-1, 1):
        z = 170 + 14 * cote
        while z > -905:
            pas = g.uniform(43, 50); n = g.choice([x for x in noms if x != der]); der = n; x = cote * g.uniform(45, 51); s = g.uniform(.86, 1.08)
            O.append((n, x, 9, z, g.integers(4) * np.pi / 2 + g.uniform(-.04, .04), s, P(g.choice([0, 0, 1, 2])), C())); O.append((f'bas{g.integers(3)}', cote * 47, 0, z, 0, (1, 1, pas / 40), P(0), C(0)))
            if g.random() < .85: O.append(('arbre', cote * g.uniform(25.5, 26.5), 14, z - pas * .5, g.uniform(0, 6), g.uniform(.9, 1.5), (0, 0, 0, 0), (1, 1, 1, 0)))
            z -= pas
        for rg, (x0, x1, pz, hs) in enumerate(((92, 112, 58, 1.18), (150, 185, 66, 1.32), (225, 300, 74, 1.42), (350, 520, 84, 1.5), (600, 900, 95, 1.55))):
            z = 210
            while z > -960 - 40 * rg: O.append((g.choice(noms), cote * g.uniform(x0, x1), 0, z, g.uniform(0, 3), hs * g.uniform(.72, 1.15), P(g.choice([0, 1, 2])), C())); z -= pz * g.uniform(.8, 1.35)
    for z, y in ((60, 58), (-120, 74), (-285, 52), (-520, 80), (-700, 60)): O.append(('pont', 0, y, z, 0, (1.12, 1.12, 1.12), (0, 0, 0, 0), (.5, .42, .34, 0)))
    O = [o for o in O if not (o[0][0] == 't' and np.hypot(o[1] + 190, o[3] + 960) < 165) and not (o[0][0] == 't' and o[1] < -60 and o[1] > -330 and o[3] < -930)]
    O.append(('geant', -190, 0, -960, .4, 1.28, (.37, .55, .5, 0), (.44, .29, .19, 0))); return O
class Ville:
    def __init__(s, E, prog=('ville',), O=None, pres=300.):
        s.E = E; L = modeles(); s.G = {}; s.O = O or plan(); s.pres = pres
        for n, (a, b, st) in L.items(): s.G[n] = (Geo(E, *a, prog), Geo(E, *b, prog), st)
        s.par = {}
        for o in s.O: n, x, y, z, yaw, sc, p, c = o; s.par.setdefault(n, []).append((np.array([x, y, z], float), I(mat34((x, y, z), yaw, sc), p, c), s.G[n][0].R * np.max(sc)))
        s.par = {n: (np.stack([a[0] for a in L_]), np.stack([a[1] for a in L_]), np.array([a[2] for a in L_])) for n, L_ in s.par.items()}
    def fixe(s, cam, duree, pres=360.):
        """detail choisi une fois pour tout le plan : aucune tour ne change de modele a l'image"""
        es = np.array([np.asarray(cam(t)[0], float) for t in np.linspace(0, duree, 40)]); s.near = {n: np.min(np.linalg.norm((p[:, None] - es[None]) * [1, 0, 1], axis=2), axis=1) < pres for n, (p, A, r) in s.par.items()}
    def trie(s, V, e, f):
        """garde ce qui est dans le champ ; detail complet pres de la camera"""
        for n, (p, A, r) in s.par.items():
            d = p - e; dist = np.linalg.norm(d * [1, 0, 1], axis=1); h = np.concatenate([p + [0, 0, 0], np.ones((len(p), 1))], 1); c = p.copy(); c[:, 1] += r * .5; q = np.concatenate([c, np.ones((len(p), 1))], 1) @ V.T; w = q[:, 3]; m = r * .75 * 2.6
            ok = (w > -m) & (np.abs(q[:, 0]) < np.maximum(w, 0) + m * 1.8) ; pr = ok & (s.near[n] if hasattr(s, 'near') else dist < s.pres); o1 = np.where(pr)[0]; o2 = np.where(ok & ~pr)[0]; s.G[n][0].inst(A[o1[np.argsort(dist[o1])]]); s.G[n][1].inst(A[o2[np.argsort(dist[o2])]])
    @property
    def geos(s): return [g for a in s.G.values() for g in a[:2]]
CIEL = {
 'bleu': dict(zen=(.010, .026, .080), mid=(.045, .085, .20), horF=(.10, .10, .20), horS=(.95, .30, .075), nuB=(.030, .042, .085), nuS=(.95, .33, .16), nuages=1., etoiles=.12, graine=2.3, soleil=(.35, 0., .01, 0.)),
 'nuit': dict(zen=(.004, .009, .030), mid=(.012, .026, .070), horF=(.035, .040, .085), horS=(.16, .10, .10), nuB=(.012, .017, .036), nuS=(.10, .07, .08), nuages=.8, etoiles=1.6, graine=2.3, soleil=(.0, 0., .01, 0.)),
 'aube': dict(zen=(.10, .19, .42), mid=(.42, .42, .55), horF=(.42, .36, .45), horS=(2.6, 1.25, .48), nuB=(.26, .24, .34), nuS=(2.6, 1.15, .55), nuages=1., etoiles=0., graine=5.1, soleil=(1., 30., .028, 0.))}
LUM = {
 'bleu': dict(sunCol=(.35, .13, .05), ambUp=(.040, .070, .165), ambDn=(.040, .026, .020), ambSun=(.22, .080, .030), fogP=(.00072, 80., .00008, 5.), fogGlow=(.004, .004, .007), expoCity=1., eauC=(.02, .06, .08)),
 'nuit': dict(sunCol=(.02, .02, .03), ambUp=(.020, .032, .075), ambDn=(.045, .032, .024), ambSun=(.03, .02, .02), fogP=(.0014, 95., .00010, 5.), fogGlow=(.018, .013, .011), expoCity=1., eauC=(.01, .03, .05)),
 'aube': dict(sunCol=(4.2, 2.1, .95), ambUp=(.34, .42, .62), ambDn=(.22, .17, .15), ambSun=(1.1, .55, .28), fogP=(.0011, 110., .00012, 5.), fogGlow=(.05, .035, .02), expoCity=.8, eauC=(.05, .13, .16))}
CIEL['or'] = dict(zen=(.085, .15, .33), mid=(.46, .37, .34), horF=(.60, .38, .30), horS=(3.0, 1.45, .46), nuB=(.36, .26, .26), nuS=(3.0, 1.35, .55), nuages=.75, etoiles=0., graine=8.4, soleil=(1., 60., .026, 0.))
LUM['or'] = dict(sunCol=(6.6, 3.5, 1.45), ambUp=(.30, .37, .56), ambDn=(.42, .21, .10), ambSun=(.75, .36, .15), fogP=(.00052, 70., .00010, 5.), fogGlow=(.03, .015, .006), expoCity=.6, eauC=(.05, .13, .16))
CIEL['soir'] = dict(zen=(.018, .030, .095), mid=(.10, .085, .20), horF=(.16, .11, .20), horS=(1.35, .42, .20), nuB=(.050, .040, .090), nuS=(1.1, .34, .24), nuages=.9, etoiles=.8, graine=11.7, soleil=(.45, 0., .01, 0.))
LUM['soir'] = dict(sunCol=(.55, .17, .08), ambUp=(.060, .070, .165), ambDn=(.040, .026, .030), ambSun=(.30, .10, .06), fogP=(.0016, 26., .00015, 5.), fogGlow=(.006, .004, .008), expoCity=1., eauC=(.02, .05, .08))
CIEL['aurore'] = dict(zen=(.012, .034, .115), mid=(.070, .080, .21), horF=(.13, .11, .22), horS=(1.55, .52, .16), nuB=(.040, .042, .095), nuS=(1.5, .50, .22), nuages=1., etoiles=.25, graine=5.1, soleil=(.55, 26., .020, 0.))
LUM['aurore'] = dict(sunCol=(2.6, 1.05, .38), ambUp=(.070, .095, .22), ambDn=(.050, .040, .055), ambSun=(.42, .16, .07), fogP=(.00034, 90., .00004, 5.), fogGlow=(.004, .003, .005), expoCity=1., eauC=(.02, .06, .09))
def mele(a, b, k):
    f = lambda x, y: tuple(np.asarray(x, float) * (1 - k) + np.asarray(y, float) * k) if np.ndim(x) else x * (1 - k) + y * k
    return {q: f(a[q], b[q]) for q in a}
def heure(E, a, b=None, k=0., az=0., el=2., **plus):
    d = np.array([np.sin(np.radians(az)) * np.cos(np.radians(el)), np.sin(np.radians(el)), -np.cos(np.radians(az)) * np.cos(np.radians(el))]); L = mele(LUM[a], LUM[b], k) if b else dict(LUM[a]); C = mele(CIEL[a], CIEL[b], k) if b else dict(CIEL[a]); L.update({q: v for q, v in plus.items() if q in L}); C.update({q: v for q, v in plus.items() if q in C})
    U = dict(L, sunDir=tuple(d), allume=plus.get('allume', 1.), ecrans=1., zoneEau=1., houle=plus.get('houle', .5)); E.U = U; E.tous(**U); E.ciel(**C)
