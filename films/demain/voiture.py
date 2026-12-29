"""Le car dans la scene : maillage, peintures, etats."""
import pickle, numpy as np, pathlib; from PIL import Image, ImageDraw, ImageFont; from moteur import *
R = pathlib.Path(__file__).parent; Image.MAX_IMAGE_PIXELS = None
def atlas():
    f = R / 'out/atlas.npz'
    if f.exists(): z = np.load(f); return z['a'], z['b']
    a = np.zeros((5732, 4096, 3), 'u1'); b = np.zeros((5732, 4096, 4), 'u1')
    for n, y, x in (('droite', 0, 0), ('gauche', 1430, 0), ('toit', 2860, 0), ('avant', 4204, 0), ('arriere', 4204, 1344)):
        i = np.asarray(Image.open(R / f'art/{n}_fond.png').convert('RGB')); j = np.asarray(Image.open(R / f'art/{n}_final.png').convert('RGB')); k = np.asarray(Image.open(R / f'art/{n}_ordre.png').convert('RGB'))[..., 0]; h, w = i.shape[:2]; a[y:y + h, x:x + w] = i; b[y:y + h, x:x + w, :3] = j; b[y:y + h, x:x + w, 3] = k
    np.savez(f, a=a, b=b); return a, b
def bandeau(t='VOTRE MARQUE'):
    W, H = 1024, 160; im = Image.new('L', (W, H)); d = ImageDraw.Draw(im); f = ImageFont.truetype(str(R / 'fonts/LilitaOne-Regular.ttf'), 118); b = d.textbbox((0, 0), t, font=f); d.text(((W - b[2] - b[0]) / 2, (H - b[3] - b[1]) / 2), t, fill=255, font=f); return im
class Car:
    def __init__(s, E):
        s.E = E; O = pickle.load(open(R / 'out/car.pkl', 'rb')); v, i, n = [], [], 0
        for k, (a, b) in O.items():
            if k in ('porte', 'poignee'): continue
            v.append(a); i.append(b + n); n += len(a)
        s.corps = Geo(E, np.concatenate(v), np.concatenate(i), ('car',)); a, b = O['porte'], O['poignee']; s.porte = Geo(E, np.concatenate([a[0], b[0]]), np.concatenate([a[1], b[1] + len(a[0])]), ('car',))
        f = R / 'out/car_ombre.npz'
        if not f.exists():
            import fast_simplification as fs; vv = np.concatenate(v)[:, :3]; ii = np.concatenate(i); q, w = fs.simplify(vv.astype('f4'), ii.astype('i8'), .92, agg=7); np.savez(f, v=np.concatenate([q, np.zeros((len(q), 7), 'f4')], 1).astype('f4'), i=w.astype('i4'))
        z = np.load(f); s.omb = Geo(E, z['v'], z['i'], (), ombre=True); A, B = atlas(); T = []
        for q, c in ((A, 3), (B, 4)): t = E.ctx.texture((4096, 5732), c, q.tobytes(), alignment=1); t.build_mipmaps(); t.filter = (moderngl.LINEAR_MIPMAP_LINEAR, moderngl.LINEAR); T.append(t)
        b = bandeau(); t = E.ctx.texture(b.size, 1, b.tobytes(), alignment=1); t.build_mipmaps(); t.filter = (moderngl.LINEAR_MIPMAP_LINEAR, moderngl.LINEAR); t.repeat_x = t.repeat_y = False; T.append(t); s.T = T
        for k, t in enumerate(T): t.use(5 + k)
        E.set('car', atF=5, atM=6, bandT=7, lodb=-.6, envT=4, envK=1.)
    def place(s, L):
        """L : liste (matrice 3x4, peinture, cabine, phares, ouverture de porte, force des anneaux)"""
        c = lambda M, q: I(M, (q[1], q[2], q[3], .37), (.95, .115, .065, q[5])); s.corps.inst(np.stack([c(q[0], q) for q in L])); s.omb.inst(np.stack([c(q[0], q) for q in L]))
        D = []
        for q in L: M = np.array(q[0]); k = q[4]; o = np.array([.075 * min(1, k * 5), 0, .93 * k]); M2 = M.copy(); M2[:, 3] = M[:, :3] @ o + M[:, 3]; D.append(c(M2, q))
        s.porte.inst(np.stack(D))
    @property
    def geos(s): return [s.corps, s.porte]
    @staticmethod
    def lueurs(M, phares, anneaux, frein=1.):
        """halos des phares, des feux et des anneaux"""
        M = np.array(M); f = lambda p: M[:, :3] @ np.array(p, float) + M[:, 3]; L = []
        for x in (-1, 1):
            L.append([*f((x * .665, .70, -3.35)), .62, *(np.array([1., .82, .58]) * 1.6 * phares), 0]); L.append([*f((x * .80, .62, 3.12)), .30, *(np.array([1., .06, .03]) * .8 * phares * frein), 0])
            for z in (-1.98, 1.90): L.append([*f((x * .95, -.05, z)), .75, *(np.array([.55, .72, 1.]) * .30 * anneaux), 0])
        return L
