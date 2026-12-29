"""Desert, savane au bord de l'eau, Terre vue de nuit."""
import sys, pathlib, pickle, json, numpy as np; R = pathlib.Path(__file__).parent.parent; sys.path[:0] = [str(R / 'assets')]
from geo import *; from scipy.ndimage import map_coordinates, gaussian_filter
def bruit(x, z, graine, o=5):
    g = np.random.default_rng(graine); T = g.random((257, 257)); s, a = 0, .5
    for k in range(o): s = s + a * map_coordinates(T, [np.mod(x * 2 ** k + 13.1 * k, 256), np.mod(z * 2 ** k + 7.7 * k, 256)], order=1, mode='grid-wrap'); a *= .5
    return s
lis = lambda a, b, x: (lambda t: t * t * (3 - 2 * t))(np.clip((x - a) / (b - a), 0, 1))
def dunes(x, z):
    def rang(L, ang, gr, w):
        u = (x * np.cos(ang) + z * np.sin(ang) + w * (bruit(x / 190, z / 190, gr) - .5)) / L; i = np.floor(u); s = u - i; p = np.where(s < .70, lis(0, 1, s / .70) ** .92, lis(0, 1, (1 - s) / .30) ** 1.25); return p
    val = .10 + .90 * lis(9, 95, np.abs(x + 14 * np.sin(z * .011)))
    h = 30 * rang(250, .55, 3, 260) * (.35 + .9 * bruit(x / 420, z / 420, 5)) * val + 7.5 * rang(74, .30, 8, 95) * (.25 + .75 * val) + 1.3 * rang(17, .42, 9, 26); return h - 5.
def maillage(fn, x0, x1, z0, z1, pas, mat, soleil=None, trou=None, amax=500.):
    x = np.arange(x0, x1 + .01, pas); z = np.arange(z0, z1 + .01, pas); X, Z = np.meshgrid(x, z, indexing='ij'); H = fn(X, Z); e = pas; gx = np.gradient(H, pas, axis=0); gz = np.gradient(H, pas, axis=1); N = np.stack([-gx, np.ones_like(H), -gz], -1); N /= np.linalg.norm(N, axis=-1, keepdims=True); om = np.ones_like(H)
    if soleil is not None:
        d = np.array(soleil, float); hz = np.hypot(d[0], d[2]); tg = d[1] / hz; dx, dz = d[0] / hz, d[2] / hz; D = 2.; m = np.full_like(H, 9.)
        while D < amax: m = np.minimum(m, (H + D * tg - fn(X + dx * D, Z + dz * D)) / (D * .035 + .25)); D *= 1.13; D += pas * .5
        om = np.clip(.5 + m * .5, 0, 1); om = om * om * (3 - 2 * om)
    ao = np.clip(.78 + (H - gaussian_filter(H, 9 / pas)) * .10, .35, 1.); m = Mesh(); m.grid(np.stack([X, H, Z], -1), N, np.stack([om, H], -1), mat, ao); v, i = m.arr()
    if trou: c = v[i, :3].mean(1); i = i[~((c[:, 0] > trou[0]) & (c[:, 0] < trou[1]) & (c[:, 2] > trou[2]) & (c[:, 2] < trou[3]))]
    return v, i
def etang(x, z):
    r = np.hypot(x / 1.25, z + 44); b = 46 + 16 * (bruit(np.arctan2(z + 44, x) * 1.1 + 5, 0 * x + 2, 4, 3) - .5); return -1.6 + 2.35 * lis(-9, 7, r - b) + 2.6 * lis(20, 160, r - b) * bruit(x / 40, z / 40, 6) + .35 * bruit(x / 6, z / 6, 7) * lis(-2, 8, r - b) + 16 * lis(120, 420, r) * bruit(x / 160, z / 160, 11)
def touffe(seed):
    g = np.random.default_rng(seed); m = Mesh()
    for _ in range(16):
        a, h, w = g.uniform(0, 6.28), g.uniform(.35, 1.05), g.uniform(.010, .020); c = g.normal(0, .16, 2); d = np.array([np.cos(a), np.sin(a)]); pl = g.uniform(.10, .50) * h; t = np.linspace(0, 1, 5); q = np.stack([c[0] + d[0] * pl * t ** 2, h * t * (1 - .12 * t), c[1] + d[1] * pl * t ** 2], 1); s = np.array([-d[1], 0, d[0]]); W = (w * (1 - t) ** .7 + .001)[:, None]
        m.grid(np.stack([q - s * W, q + s * W], 1), np.array([d[0] * .5, .8, d[1] * .5]), np.stack([np.stack([t * 0, t], 1), np.stack([t * 0 + 1, t], 1)], 1), 34, (.25 + .75 * t)[:, None])
    return m.arr()
def grand_baobab(seed=1):
    g = np.random.default_rng(seed); m = Mesh(); s = np.linspace(0, 1, 16); n = 28; t = np.linspace(0, 2 * np.pi, n + 1); H = 8.6; r = 1.75 * (1 + .75 * np.exp(-s * 11) + .20 * np.sin(s * 3.0)) * (1 - .36 * s ** 1.6); cot = 1 + .07 * np.sin(t * 7 + 1) + .045 * np.sin(t * 11)
    P = np.stack([np.stack([rr * cot * np.cos(t) + .3 * np.sin(y * 2), np.full(n + 1, y * H), rr * cot * np.sin(t)], 1) for y, rr in zip(s, r)]); N = np.stack([np.cos(t), 0 * t, np.sin(t)], 1); m.grid(P, N[None], np.stack(np.broadcast_arrays(t[None] * 2, s[:, None] * H), -1), 6, np.broadcast_to(.75 + .25 * (cot[None] - .9) / .2, (16, n + 1)))
    def br(p, d, L, r, k):
        q = np.linspace(0, 1, 7); c = g.normal(0, .22, 3) * L; pts = p + d * (L * q)[:, None] + np.array([0, .28 * L, 0]) * (q ** 1.7)[:, None] + c * np.sin(q * np.pi)[:, None] * .5; tube(m, pts, r * (1 - .60 * q), 9 if k > 1 else 6, 6, .85); e = pts[-1]
        if k == 0:
            for _ in range(4): buisson(m, e + g.normal(0, .55, 3) * [1, .4, 1] + [0, .15, 0], g.uniform(.45, .95), g, 1, ap=.55)
            return
        for j in range(3 if k > 1 else 2 + (g.random() < .6)):
            a = g.uniform(0, 6.28); dd = d + .75 * np.array([np.cos(a), g.uniform(.05, .55), np.sin(a)]); br(pts[-1 - (j % 2)], dd / np.linalg.norm(dd), L * g.uniform(.60, .78), r * .50, k - 1)
    from ville import tube
    for k in range(8): a = 2 * np.pi * k / 8 + g.uniform(-.3, .3); d = np.array([np.cos(a), g.uniform(.35, .85), np.sin(a)]); br(np.array([.3 * np.sin(2) + np.cos(a) * .55, H - .7, np.sin(a) * .55]), d / np.linalg.norm(d), g.uniform(2.6, 3.7), .62, 2)
    return m.arr()
def ponton():
    m = Mesh()
    for k in range(26): boite(m, (0, .92 + .004 * (k % 2), -3.2 + k * .30), (5.6, .07, .275), 35, .95)
    for x in (-2.86, 2.86): boite(m, (x, .90, .55), (.10, .16, 7.9), 27, 1.)
    boite(m, (0, .90, -3.42), (5.8, .16, .10), 27, 1.)
    for x in (-2.5, 2.5):
        for z in (-3., 0, 3.): cyl(m, (x, -1.6, z), (x, .9, z), .12, .12, 8, 21)
    for x, z in ((-2.55, -2.9), (-2.55, 1.2)):
        cyl(m, (x, .95, z), (x, 3.35, z), .045, .035, 8, 31); v, f = ico(3); m.add(v * [.27, .36, .27] + [x, 3.62, z], v, v[:, :2], 36, 1., f)          # calebasses lumineuses
    boite(m, (-2.1, 1.38, 2.0), (.50, .07, 1.9), 21); [boite(m, (-2.1, 1.15, z), (.40, .42, .08), 21) for z in (1.3, 2.7)]; return m.arr()
def terre():
    from PIL import Image, ImageDraw
    W, H = 8192, 4096; im = Image.new('L', (W, H)); d = ImageDraw.Draw(im); X = lambda c: [((x + 180) / 360 * W, (90 - y) / 180 * H) for x, y in c]
    for fic, v in (('ne_50m_land', 255), ('ne_50m_lakes', 0)):
        for f in json.load(open(R / f'data/{fic}.geojson'))['features']:
            g = f['geometry']; P = g['coordinates'] if g['type'] == 'MultiPolygon' else [g['coordinates']]
            for p in P: d.polygon(X(p[0]), fill=v); [d.polygon(X(h), fill=0 if v else 255) for h in p[1:]]
    masque = np.asarray(im.resize((4096, 2048), Image.LANCZOS)); V = []
    for f in json.load(open(R / 'data/ne_10m_populated_places_simple.geojson'))['features']: p = f['properties']; V.append((p['longitude'], p['latitude'], max(p['pop_max'], 1000), p['name']))
    g = np.random.default_rng(1); L = np.zeros((2048, 4096), 'f4')                                 # lumieres : villes et semis autour
    for lo, la, pop, _ in V:
        n = int(3 + (pop / 1e4) ** .72); r = .10 + .22 * (pop / 1e6) ** .42; q = g.normal(0, 1, (n, 2)) * r * (1 + 1.4 * g.random((n, 1)) ** 4); x = ((lo + q[:, 0] / max(.3, np.cos(np.radians(la))) + 180) / 360 * 4096) % 4096; y = np.clip((90 - la - q[:, 1]) / 180 * 2048, 0, 2047); np.add.at(L, (y.astype(int), x.astype(int)), g.uniform(.2, 1., n))
    L *= masque > 90; L = np.minimum(L, 6) ; L = L + gaussian_filter(L, 1.2) * 1.6 + gaussian_filter(L, 6) * 1.2; L8 = np.clip(np.sqrt(L / 6) * 255, 0, 255).astype('u1'); np.savez_compressed(R / 'out/terre.npz', m=masque, l=L8); gros = sorted(V, key=lambda a: -a[2])[:900]; json.dump(gros, open(R / 'out/villes.json', 'w')); return masque.mean(), len(V)
if __name__ == '__main__':
    from multiprocessing import Pool; s = np.array([np.sin(np.radians(229)) * np.cos(np.radians(10)), np.sin(np.radians(10)), -np.cos(np.radians(229)) * np.cos(np.radians(10))])
    with Pool(4) as p:
        a = p.apply_async(maillage, (dunes, -150, 150, -480, 170, 1.0, 33, s)); b = p.apply_async(maillage, (dunes, -2100, 2100, -2300, 1500, 14, 33, s, (-146, 146, -476, 166), 1200.)); c = p.apply_async(maillage, (etang, -110, 110, -150, 60, .9, 37)); d = p.apply_async(maillage, (etang, -900, 900, -900, 500, 12, 37, None, (-106, 106, -146, 56))); e = p.apply_async(terre); f = [p.apply_async(grand_baobab, (k,)) for k in (1, 2, 3)]
        O = dict(dune=a.get(), dunes=b.get(), rive=c.get(), rives=d.get(), ponton=ponton(), **{f'touffe{k}': touffe(k) for k in range(3)}, **{f'bao{k}': x.get() for k, x in enumerate(f)}); print(e.get())
    pickle.dump(O, open(R / 'out/terrains.pkl', 'wb')); print({k: len(b) for k, (a, b) in O.items()}); np.save(R / 'out/soleil_desert.npy', s)
