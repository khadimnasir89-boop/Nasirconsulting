# Montage : assemble plans 3D, écrans réels, photos en relief, textes, étalonnage. monter.py V debut fin sortie.mp4 [liste] 
import sys, os, json, math, subprocess
sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
from traj import *; from dev import *; import ui as UI
from functools import lru_cache
from PIL import Image, ImageDraw, ImageFont
cv2.setNumThreads(int(os.environ.get('TH', 2)))
V = int(sys.argv[1]); W, H = (1080, 1920) if V else (1920, 1080); R = '/root/v'; S = 1.0
RD = os.environ.get('RENDUS', R+'/r')
def shot_of(f):
    for n, (a, b) in SHOTS.items():
        if a <= f < b: return n
@lru_cache(12)
def poses(n): return json.load(open(f'{R}/poses/{n}{V}.json'))
# ---------- images 3D ----------
def exr(n, f): return f'{RD}/{n}{V}/{f:04d}.exr'
def up(x):
    y = cv2.resize(x, (W, H), interpolation=cv2.INTER_CUBIC); return np.maximum(y+.35*(y-cv2.GaussianBlur(y, (0, 0), 1.6)), 0)
@lru_cache(6)
def raw(n, f): return np.minimum(lire(exr(n, f)), 40)
def flux(a, b):
    g = [(srgb(tone(x)).mean(-1)*255).astype(np.uint8) for x in (a, b)]; d = cv2.DISOpticalFlow_create(cv2.DISOPTICAL_FLOW_PRESET_MEDIUM); return d.calc(g[0], g[1], None)
def base(n, f):
    if f == int(f) and os.path.exists(exr(n, int(f))): return raw(n, int(f))
    f0 = math.floor(f)
    while not os.path.exists(exr(n, f0)): f0 -= 1
    f1 = math.floor(f)+1
    while not os.path.exists(exr(n, f1)):
        f1 += 1
        if f1 > f+6: raise SystemExit(f'image absente : {n} {f}')
    t = (f-f0)/(f1-f0); a, b = raw(n, f0), raw(n, f1); h, w = a.shape[:2]; y_, x_ = np.mgrid[0:h, 0:w].astype(np.float32); o = 0
    for p, q, d, k in ((a, b, t, 1-t), (b, a, 1-t, t)): fl = flux(p, q); o = o+cv2.remap(p, x_-fl[..., 0]*d, y_-fl[..., 1]*d, cv2.INTER_LINEAR, borderMode=cv2.BORDER_REPLICATE)*k
    return o
def source(f):
    """image calculée -> image du film : les tablettes changent sur les temps de la musique"""
    if 960 <= f < 1035: return f+2
    if 1035 <= f < 1125: return 1040+(f-1035)*79/89
    if 1125 <= f < 1200: return f-3
    return f
CUR = [0]
def quad(n, f, k):
    if n == 'studio': f = max(f, 300) if CUR[0] >= 300 else min(f, 299)  # changement de cadre à 300
    a, b = SHOTS[n]; f0 = max(a, min(b-1, math.floor(f))); f1 = max(a, min(b-1, f0+1)); 
    if n == 'tabs':
        for c in TAB_CUTS:
            if f0 < c <= f1: f1 = f0
    P = poses(n); p, q = P[str(f0)].get(k), P[str(f1)].get(k)
    if p is None: return None
    q = q or p; return (np.array(p)*(1-(f-f0))+np.array(q)*(f-f0))*[W, H]
def rr(w, h, r):
    m = np.zeros((h, w), np.float32); r = int(r); cv2.rectangle(m, (r, 0), (w-r-1, h-1), 1, -1); cv2.rectangle(m, (0, r), (w-1, h-r-1), 1, -1)
    for x, y in ((r, r), (w-r-1, r), (r, h-r-1), (w-r-1, h-r-1)): cv2.circle(m, (x, y), r, 1, -1)
    return m
def poser(img, n, f, k, src, rad, mode, bord=0, calc=None):
    """remplace la face k par sa version nette ; garde reflets et lumière calculés en 3D"""
    CUR[0] = f; Q = quad(n, f, k)
    if Q is None: return img
    lo, hi = np.floor(Q.min(0)-26).astype(int), np.ceil(Q.max(0)+26).astype(int); lo = np.maximum(lo, 0); hi = np.minimum(hi, [W, H])
    if (hi-lo).min() < 8: return img
    size = max(np.linalg.norm(Q[3]-Q[0]), np.linalg.norm(Q[1]-Q[0])*src.shape[0]/src.shape[1]); s = min(1, size*1.5/src.shape[0]); t = cv2.resize(src, None, fx=s, fy=s, interpolation=cv2.INTER_AREA); h, w = t.shape[:2]
    a = np.dstack([lin(t), rr(w, h, rad*w)]); a[..., :3] *= a[..., 3:]; out_ = 0; sub = (-.2, 0, .2)
    mv = np.abs(quad(n, f+.2, k)-quad(n, f-.2, k)).max() if quad(n, f+.2, k) is not None and quad(n, f-.2, k) is not None else 0
    if mv < .7: sub = (0,)
    elif mv > 5: sub = tuple(np.linspace(-.25, .25, min(56, int(mv*.9)+2)))
    sz = (int(hi[0]-lo[0]), int(hi[1]-lo[1])); ring = 0; e = bord*w
    for d in sub:
        q = quad(n, f+d, k); q = Q if q is None else q; M = cv2.getPerspectiveTransform(np.float32([[0, 0], [w, 0], [w, h], [0, h]]), np.float32(q-lo))
        big = np.diag([2., 2., 1.])@M; o = cv2.warpPerspective(a, big, (sz[0]*2, sz[1]*2), flags=cv2.INTER_LINEAR); out_ = out_+cv2.resize(o, sz, interpolation=cv2.INTER_AREA)/len(sub)
        if bord:
            e_ = int(e); m = rr(w+2*e_, h+2*e_, rad*w+e); T_ = np.float32([[1, 0, -e_], [0, 1, -e_], [0, 0, 1]]); o = cv2.warpPerspective(m, big@T_, (sz[0]*2, sz[1]*2), flags=cv2.INTER_LINEAR); ring = ring+cv2.resize(o, sz, interpolation=cv2.INTER_AREA)/len(sub)
    c0 = out_[..., :3]
    if calc is not None: M = cv2.getPerspectiveTransform(np.float32([[0, 0], [w, 0], [w, h], [0, h]]), np.float32(Q-lo)); c0 = cv2.warpPerspective(lin(cv2.resize(calc, (w, h), interpolation=cv2.INTER_AREA)), M, sz)
    r = img[lo[1]:hi[1], lo[0]:hi[0]]; c, m = out_[..., :3], out_[..., 3:]; core = (m > .99).astype(np.float32); sg = 9*max(W, H)/1920
    bl = lambda x: cv2.GaussianBlur(x, (0, 0), sg)
    nz = np.maximum(bl(core), 1e-3); nz = nz[..., None] if nz.ndim == 2 else nz
    if mode == 'emission': dif = np.clip(bl((r-c0)*core)/nz, -.002, .35)*np.minimum(1, nz*3); net = np.maximum(c+dif*m, 0)
    else: sh = np.clip(bl(r*core)/np.maximum(bl(c*core), 1e-3), 0, 2.5); sh = np.where(nz > .02, sh, 1); net = c*sh
    if bord: ring = ring[..., None]; r = r*(1-ring*.92)+np.minimum(r, .012)*ring*.92
    img[lo[1]:hi[1], lo[0]:hi[0]] = r*(1-m)+net; return img
@lru_cache(12)
def tuile(n): return cv2.imread(f'{R}/tuiles/{n}') 
@lru_cache(4)
def hi(n): return cv2.imread(f'{R}/hi/{n}.png'), np.load(f'{R}/hi/{n}_d.npy')
def plan3d(f):
    n = shot_of(f); f = source(f); img = up(base(n, f)); keys = poses(n)[str(int(f))]
    for k in keys:
        if k in ('m', '0', '1', '2'):
            if n == 'tabs' and abs(int(k)-(0 if f < TAB_CUTS[0] else 1 if f < TAB_CUTS[1] else 2)) > 0: continue
            tab = n == 'tabs' and not V; img = poser(img, n, f, k, UI.ui(n, V, int(f), '' if k == 'm' else k), .0188 if tab else .138, 'emission', .024 if tab else .030, UI.ui(n, V, int(f), k, brut=True) if n == 'tabs' else None)
        elif k.startswith('carte'): img = poser(img, n, f, k, tuile(k+'.png'), .0406, 'papier')
        elif f >= 300 and f-TAPS['plus1' if k == 'thieb' else 'plus2'] > (6 if k == 'yassa' else 4): img = poser(img, n, f, k, tuile(k+'.jpg')[:, :], .102, 'papier')
    return develop(img, 1.06, .10 if n != 'tabs' else .16, .22 if n in ('cards',) and f > 1258 else .28)
# ---------- photos en relief ----------
yy, xx = np.mgrid[0:H, 0:W].astype(np.float32)
def bruit(s, seed):
    g = np.random.default_rng(seed).random((16, 16), np.float32); return cv2.resize(np.tile(g, (2, 2)), (s, s), interpolation=cv2.INTER_CUBIC)
N1, N2 = bruit(1024, 1), bruit(1024, 2)
def vapeur(f, cx, cy, sc, a):
    X, Y = (xx-cx)/sc, (cy-yy)/sc; t = f/30
    s = lambda N, u, v: cv2.remap(N, np.mod(u, 510).astype(np.float32), np.mod(v, 510).astype(np.float32), cv2.INTER_LINEAR)
    wx = (s(N1, X*70+90, Y*60-t*58+100)-.5)*.5*np.clip(Y+.15, 0, 1.4); d = s(N2, (X+wx)*150+200, Y*62-t*85)*.6+s(N1, (X+wx)*260+40, Y*130-t*120)*.4
    e = np.exp(-((X+wx*.6)/(.34+.30*np.clip(Y, 0, 2)))**2)*np.clip((Y+.12)/.35, 0, 1)*np.clip((1.5-Y)/1.2, 0, 1); return (np.clip((d-.46)*2.6, 0, 1)**1.5*e*a)[..., None]
#  image, début, fin, centre visé début -> fin (0 à 1), largeur visible début -> fin, déplacement latéral, mise au point, lumière
F_ = {0: ('thieb', 0, 60, (.40, .60), (.50, .53), (.50, .70), (.05, -.02), .8),
      1: ('yassa', 60, 105, (.72, .46), (.62, .52), (.56, .66), (-.05, -.015), .75),
      2: ('bissap', 105, 150, (.50, .24), (.50, .30), (.62, .72), (.045, -.02), .85),
      3: ('cover', 150, 180, (.52, .58), (.50, .52), (.86, .70), (-.04, .0), .8),
      4: ('thieb', 840, 885, (.55, .46), (.49, .52), (.42, .60), (-.05, -.02), .85)}
def photo(f):
    i = [k for k, v in F_.items() if v[1] <= f < v[2]][0]; n, a, b, c0, c1, w0, dx, foc = F_[i]; img, dep = hi(n); ih, iw = img.shape[:2]; u = (f-a)/(b-a)
    e = out(u, 2.1)*.8+u*.2; cx, cy = mix(c0[0], c1[0], e), mix(c0[1], c1[1], e); w = mix(*w0, e)
    if V: w *= .72 if n != 'cover' else .47
    else: w = min(w*1.32, 1)
    w = min(w, 1 if W/H*ih/iw >= 1 else ih*W/H/iw); hw = w*iw*H/W/ih
    cx, cy = [min(max(p, q/2+.022), 1-q/2-.022) if q < .95 else .5 for p, q in ((cx, w), (cy, hw))]
    sh = np.array(dx)*(e-.5)*(1 if i != 4 else 1); U0 = cx+(xx/W-.5)*w; V0 = cy+(yy/H-.5)*hw; u_, v_ = U0, V0; dh, dw = dep.shape; kz = .10*(e-.5)
    for _ in range(4):
        d = cv2.remap(dep, (u_*dw).astype(np.float32), (v_*dh).astype(np.float32), cv2.INTER_LINEAR, borderMode=cv2.BORDER_REPLICATE)-foc; u_ = U0+sh[0]*d+(U0-cx)*kz*d*-1.6; v_ = V0+sh[1]*d+(V0-cy)*kz*d*-1.6
    x = cv2.remap(lin8(n), (u_*iw).astype(np.float32), (v_*ih).astype(np.float32), cv2.INTER_LINEAR if w*iw/W < 1.3 else cv2.INTER_AREA, borderMode=cv2.BORDER_REFLECT); d = d+foc
    flou = np.clip((foc-.12-d)*2.2, 0, 1)[..., None]; s = W/1920 if not V else 1; hl = x*(1+3*np.clip(x-.6, 0, 1)); fl2 = np.clip((foc-.06-d)*5, 0, 1)[..., None]; fond = cv2.GaussianBlur(hl*fl2, (0, 0), 13*s)/np.maximum(cv2.GaussianBlur(fl2, (0, 0), 13*s), .02)[..., None]; x = x*(1-flou)+fond*flou
    # lumière : fenêtre à gauche, balayage au départ
    X = xx/W; Y = yy/H
    if i == 0: k = .27+.73*out((f-1)/48, 2.2); L = np.clip((k*1.75-X*.95-(1-Y)*.25)*2.4, 0, 1)**1.6; x = x*(L*(1.02))[..., None]+x*x*.9*(np.exp(-((k*1.75-.32-X*.95-(1-Y)*.25)/.12)**2))[..., None]*(1-k)
    if i == 4: q = math.exp(-(f-840)/4.2); x = x*(1+1.6*q)+q*np.array([.38, .68, 1.0], np.float32)*1.5
    x = x*np.array([.96, 1.0, 1.05], np.float32)*1.08; x = x*(.72+.42*np.clip(d*1.5, 0, 1))[..., None]
    if n in ('thieb', 'yassa'): st = vapeur(f+i*37, W*(.5+(.50-cx)/w), H*(.5+(.47-cy)/hw), H*(.46 if not V else .24)*(.6/w if not V else .45/w), .34); x = x+st*np.array([1., .95, .9], np.float32)*(1 if i else out((f-14)/30))
    g = out((f-(30 if i < 4 else 844))/16)*(1-inn((f-(166 if i < 4 else 878))/8)); zz = np.exp(-((X-.18)/(.52 if not V else .8))**2-((Y-(.86 if not V else .74))/(.20 if not V else .13))**2); x = x*(1-.62*g*zz)[..., None]
    return develop(x, 1.0, .10, .42)
@lru_cache(3)
def lin8(n): return lin(hi(n)[0])
# ---------- textes ----------
FN = {'g': R+'/gros.ttf', 't': R+'/texte.ttf'}
@lru_cache(64)
def mots(txt, size, font):
    ft = ImageFont.truetype(FN[font], size); asc, desc = ft.getmetrics(); o = []; x = 0; sp = ft.getlength(' ')*.92
    for m in txt.split(' '):
        w = ft.getlength(m); im = Image.new('L', (int(w)+24, asc+desc+8)); ImageDraw.Draw(im).text((12, 4), m, font=ft, fill=255); o.append((np.asarray(im, np.float32)/255, x-12)); x += w+sp
    return o, x-sp, asc, desc
def texte(img, txt, x, y, size, f, t0, t1, col=(1, 1, 1), font='g', pas=3, al=1., ombre=0, centre=False):
    """x, ligne de base y ; chaque mot monte derrière un bord invisible, puis repart vers le haut"""
    if f < t0 or f >= t1+10: return img
    L, w, asc, desc = mots(txt, size, font); x = x-w/2 if centre else x
    for i, (m, dx) in enumerate(L):
        e = out((f-t0-i*pas)/16, 4); s = inn((f-t1-i*1.0)/8, 2.4) if f >= t1 else 0
        if e <= 0 or s >= 1: continue
        h, w_ = m.shape; dy = (1-e)*h*1.02-s*h*1.02; px, py = x+dx, y-asc-4; ix, iy = int(math.floor(px)), int(math.floor(py)); M = np.float32([[1, 0, px-ix], [0, 1, py-iy+dy]])
        a = cv2.warpAffine(m, M, (w_+1, h+1), flags=cv2.INTER_LINEAR)*al; x0, y0, x1, y1 = max(ix, 0), max(iy, 0), min(ix+w_+1, W), min(iy+h+1, H)
        if x1 <= x0 or y1 <= y0: continue
        a = a[y0-iy:y1-iy, x0-ix:x1-ix, None]
        if ombre:
            p = 40; q = np.pad(a[..., 0], p); q = cv2.GaussianBlur(q, (0, 0), 16)*ombre*(1-s)*e; X0, Y0, X1, Y1 = max(x0-p, 0), max(y0-p, 0), min(x1+p, W), min(y1+p, H); q = q[Y0-y0+p:Y1-y0+p, X0-x0+p:X1-x0+p, None]; img[Y0:Y1, X0:X1] *= 1-q
        img[y0:y1, x0:x1] = img[y0:y1, x0:x1]*(1-a)+np.array(col, np.float32)[::-1]*a
    return img
def rgb(h): return tuple(int(h[i:i+2], 16)/255 for i in (1, 3, 5))
# ---------- logo TerangaScan : la forme, le nom, puis le rond (l'invité) qui prend sa place ----------
MQ = json.load(open(R+'/marque/marque.json'))
@lru_cache(8)
def calque(s, n, w): a = cv2.imread(f'{R}/marque/{s}-{n}.png', -1); return cv2.resize(a, (w, round(w*MQ['vb'][3]/MQ['vb'][2])), interpolation=cv2.INTER_AREA).astype(np.float32)/255
def marque(img, x, y, w, f, t0, t1, s='couleur', rond=12):
    """x, y : coin haut gauche ; w : largeur ; entrée derrière un bord bas, sortie derrière le bord haut"""
    if f < t0 or f >= t1+10: return img
    u = w/MQ['vb'][2]; q = inn((f-t1)/8, 2.4) if f >= t1 else 0
    if q >= 1: return img
    for n, t in (('forme', t0), ('nom', t0+4)):
        e = out((f-t)/16, 4)
        if e <= 0: continue
        c = calque(s, n, w); h = c.shape[0]; dy = (1-e)*h*1.04-q*h*1.04; a = cv2.warpAffine(c[..., 3], np.float32([[1, 0, 0], [0, 1, dy]]), (w, h), flags=cv2.INTER_LINEAR)[..., None]
        k = np.median(c[c[..., 3] > .99][:, :3], 0); img[y:y+h, x:x+w] = img[y:y+h, x:x+w]*(1-a)+k*a
    d = f-t0-rond; h = round(w*MQ['vb'][3]/MQ['vb'][2])
    if d > 0:
        e = 1-math.exp(-d/3.1)*math.cos(d*.26); dy = (1-e)*h*1.9-q*h*1.04; z = min(1, d/3); cx, cy, r = x+MQ['cx']*u, y+MQ['cy']*u+dy, MQ['r']*u*z
        m = np.zeros(img.shape[:2], np.uint8); cv2.circle(m, (int(cx*16), int(cy*16)), int(r*16), 255, -1, cv2.LINE_AA, 4); a = m.astype(np.float32)/255
        if q: a[:y] = 0
        a = a[..., None]; img = img*(1-a)+np.array(rgb(MQ['col'])[::-1], np.float32)*a
    return img
def gestes(img, x, y, f, t0, t1):  # trois points qui s'allument à chaque geste
    if not t0 <= f < t1+8: return img
    r = 13 if not V else 14; G = [TAPS['plus1'], TAPS['panier'], TAPS['envoyer']]; al = out((f-t0)/12)*(1-inn((f-t1)/8))
    for i, g in enumerate(G):
        k = spring((f-g)/30, 2.4, 7); c = (int((x+r+i*r*3.6)*16), int(y*16)); o = img.copy(); cv2.circle(o, c, int(r*16), (1, 1, 1), 3, cv2.LINE_AA, 4)
        if k > 0: cv2.circle(o, c, int(max(0, r*k*1.12)*16), (1, 1, 1), -1, cv2.LINE_AA, 4)
        X0, X1, Y0, Y1 = int(x-20), int(x+r*12), int(y-40), int(y+40); img[Y0:Y1, X0:X1] = img[Y0:Y1, X0:X1]*(1-al)+o[Y0:Y1, X0:X1]*al
    return img
INK = (.071, .086, .227); BLEU = (.176, .227, .549); BL = (1, 1, 1)
def voile(img):  # les photos du fond s'effacent derrière le titre vertical
    m = (.72*(1-np.clip((yy[..., None]-415)/90, 0, 1)**2)).astype(np.float32); c = np.median(img[150:200, 300:780].reshape(-1, 3), 0); return img*(1-m)+c*m
def textes(img, f):
    X = 80 if V else 120
    T = lambda *a, **k: texte(img, *a, **k)
    if f < 180:
        if V: img = T('On mange', X, 1290, 112, f, 34, 164, ombre=.55); img = T('d’abord avec', X, 1398, 112, f, 40, 164, ombre=.55); img = T('les yeux.', X, 1506, 112, f, 74, 164, ombre=.55)
        else: img = T('On mange d’abord', X, 850, 112, f, 34, 164, ombre=.55); img = T('avec les yeux.', X, 966, 112, f, 68, 164, ombre=.55)
    elif f < 300:
        if V: img = marque(img, X, 250, 860, f, 196, 286, 'fond-sombre'); img = T('La commande à table', X, 446, 68, f, 220, 286, font='t')
        else: img = marque(img, X, 440, 880, f, 196, 286, 'fond-sombre'); img = T('La commande à table', X, 648, 66, f, 220, 286, font='t')
    elif f < 480:
        if V: img = voile(img); img = T('Le menu,', X, 320, 94, f, 304, 352); img = T('en photos.', X, 418, 94, f, 308, 352); img = T('Commandé', X, 320, 94, f, 362, 466); img = T('en trois gestes.', X, 418, 94, f, 368, 466); 
        else: img = T('Le menu,', X, 250, 104, f, 304, 352); img = T('en photos.', X, 356, 104, f, 308, 352); img = T('Commandé', X, 250, 104, f, 362, 466); img = T('en trois gestes.', X, 356, 104, f, 368, 466)
        img = gestes(img, X, 430 if not V else 474, f, 368, 466)
    elif 840 <= f < 885:
        img = T('Bon appétit.', X, 966 if not V else 1500, 132 if not V else 116, f, 846, 878, ombre=.55)
    elif 885 <= f < 960:
        a = (430, 540, 650) if not V else (250, 356, 0)
        if V: img = T('Payez comme', X, 330, 100, f, 889, 950); img = T('vous voulez.', X, 434, 100, f, 894, 950)
        else: img = T('Payez comme', X, 520, 104, f, 889, 950); img = T('vous voulez.', X, 630, 104, f, 894, 950)
    elif f < 1200 and f >= 960:
        L = [(964, 1022, 'En salle,', ('vous voyez', 'tout.')), (1039, 1112, 'En cuisine,', ('l’essentiel.',)), (1129, 1188, 'À la caisse,', ('tout est', 'compté.'))]
        for a, b, l1, l2 in L:
            if V: img = T(l1, X, 320, 88, f, a, b); img = T(' '.join(l2), X, 414, 88, f, a+8, b)
            else:
                img = T(l1, X, 472, 74, f, a, b)
                for i, l in enumerate(l2): img = T(l, X, 554+82*i, 74, f, a+8+4*i, b)
    elif 1200 <= f < 1330:
        # le titre passe du blanc à l'encre là où le mur blanc arrive
        a_ = ('Tout part d’ici.', X, 380, 98, f, 1204, 1248) if V else ('Tout part d’ici.', X, 225, 124, f, 1204, 1248)
        k = np.clip((cv2.GaussianBlur(img.min(2), (0, 0), 6)-.45)/.25, 0, 1)[..., None] if f > 1236 else 0
        k = k*(yy[..., None] < 440) if f > 1236 else 0
        o_ = texte(img.copy(), *a_, BL, ombre=.35); img = o_ if f <= 1236 else o_*(1-k)+texte(img.copy(), *a_, INK)*k
        if V: img = T('Un QR code', X, 340, 104, f, 1262, 1312, INK); img = T('par table.', X, 446, 104, f, 1268, 1312, BLEU)
        else: img = T('Un QR code par table.', W/2, 205, 112, f, 1262, 1312, INK, centre=True)
    return img
# ---------- fin ----------
LOGO = cv2.imread(R+'/logo_nc.png', -1); COUL = ['#2D3A8C', '#CF3329', '#FFC21A', '#13774C']
def rgb(h): return tuple(int(h[i:i+2], 16)/255 for i in (1, 3, 5))
def fin(f):
    img = np.ones((H, W, 3), np.float32)*np.array([.985, .975, .97], np.float32); t = f-1320; X = 80 if V else 190; y = 640 if V else 372; sz = 118 if V else 176
    lw = 860 if V else 1300; img = marque(img, X, y-(120 if V else 190), lw, f, 1322, 9999)
    img = texte(img, 'Scannez, commandez, payez.', X, y+(92 if V else 96), 50 if V else 60, f, 1344, 9999, BLEU, 't', 2)
    g = 16; w = (lw-3*g)/4; yb = y+(150 if V else 168)
    for i, c in enumerate(COUL):  # les quatre étapes de la commande
        e = out((f-1348-i*4)/14, 4); x0 = X+i*(w+g)
        if e > 0: cv2.line(img, (int((x0+5)*16), int(yb*16)), (int((x0+5+(w-10)*e)*16), int(yb*16)), rgb(c)[::-1], 11, cv2.LINE_AA, 4)
    y2 = yb+(210 if V else 190); lh = 190 if V else 200; e = out((f-1356)/18, 4); s = lh/LOGO.shape[0]; l = cv2.resize(LOGO, None, fx=s, fy=s, interpolation=cv2.INTER_AREA).astype(np.float32)/255
    ly = int(y2-54+(1-e)*30); lx = X if not V else X; a = l[..., 3:]*e; img[ly:ly+l.shape[0], lx:lx+l.shape[1]] = img[ly:ly+l.shape[0], lx:lx+l.shape[1]]*(1-a)+l[..., :3]*a
    tx = X+l.shape[1]+(70 if not V else 0); ty = y2+4 if not V else y2+lh+60
    if V: tx = X
    img = texte(img, 'Demandez votre démonstration', tx, ty, 50 if V else 50, f, 1364, 9999, INK, 't', 2); img = texte(img, '+221 77 592 43 33', tx, ty+(86 if V else 84), 78 if V else 76, f, 1370, 9999, INK, 'g', 2)
    img = texte(img, 'partners@nasirconsulting.com', tx, ty+(154 if V else 146), 42, f, 1376, 9999, INK, 't', 2); img = texte(img, 'nasirconsulting.com', tx, ty+(212 if V else 202), 42, f, 1380, 9999, INK, 't', 2)
    return img
# ---------- grain ----------
G_ = [cv2.GaussianBlur(np.random.default_rng(i).standard_normal((H, W, 1)).astype(np.float32), (0, 0), .7)[..., None]*1.7 for i in range(7)]
def image(f):
    if f < 180 or 840 <= f < 885: x = photo(f)
    elif f < 1320: x = plan3d(f)
    else: x = fin(f)
    if f < 1320: x = textes(x, f)
    if 1312 <= f < 1332:  # le décor blanc file vers le haut, la fin arrive derrière
        a = plan3d(min(f, 1319)) if f < 1320 else dernier(); a = textes(a, f) if f < 1320 else a; b = fin(f) if f >= 1320 else fin(1320); o = 0
        for d in np.linspace(-.25, .25, 31):
            k = int(round(H*io((f+d-1312)/19, 3))); o = o+(np.vstack([a[k:], b[:k]]) if k < H else b)/31
        x = o
    l = x.mean(-1, keepdims=True); return np.clip(x+G_[f*5 % 7]*(.004+.013*(1-abs(2*l-1)))*(1 if f < 1332 else .3), 0, 1)
@lru_cache(1)
def dernier(): return plan3d(1319) if os.path.exists(exr('cards', 1319)) else np.ones((H, W, 3), np.float32)*.9
if __name__ == '__main__':
    if len(sys.argv) > 5 or sys.argv[4].endswith('.jpg'):
        L = [int(x) for x in sys.argv[5].split(',')]; I = [cv2.resize(image(f), None, fx=.5, fy=.5, interpolation=cv2.INTER_AREA) if len(L) > 1 else image(f) for f in L]; n = 3 if not V else 6
        while len(I) % min(n, len(L)): I.append(np.zeros_like(I[0]))
        n = min(n, len(L)); cv2.imwrite(sys.argv[4], (np.vstack([np.hstack(I[i:i+n]) for i in range(0, len(I), n)])*255).astype(np.uint8), [1, 90]); sys.exit()
    a, b, o = int(sys.argv[2]), int(sys.argv[3]), sys.argv[4]
    P = subprocess.Popen(['ffmpeg', '-v', 'error', '-y', '-f', 'rawvideo', '-pix_fmt', 'bgr24', '-s', f'{W}x{H}', '-r', '30', '-i', '-', '-c:v', 'libx264', '-preset', 'veryfast', '-qp', '8', '-pix_fmt', 'yuv444p', o], stdin=subprocess.PIPE)
    dith = np.random.default_rng(9).random((H, W, 3), np.float32)
    for f in range(a, b): P.stdin.write(np.clip(image(f)*255+dith, 0, 255).astype(np.uint8).tobytes())
    P.stdin.close(); P.wait()
