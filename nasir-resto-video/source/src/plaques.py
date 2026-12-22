# Développe les plans 3D, crée les images intermédiaires et le flou de mouvement par flot optique, met à la taille du film.
# plaques.py DOSSIER source sortie largeur hauteur [part parts]
import sys, os, re, numpy as np, cv2, hashlib
F, SRC, OUT, W, H = sys.argv[1], sys.argv[2], sys.argv[3], int(sys.argv[4]), int(sys.argv[5]); part, parts = (int(sys.argv[6]), int(sys.argv[7])) if len(sys.argv) > 7 else (0, 1)
sys.path.insert(0, F+'/src'); from develop import lire, develop
cv2.setNumThreads(1); os.makedirs(F+'/'+OUT, exist_ok=True)
LEN = {'A': 138, 'B': 139, 'CK': 52, 'CR': 52, 'CS': 139, 'D': 139}; EXPO = {'A': 1.22, 'B': 1.06, 'CK': 1.08, 'CR': 1.08, 'CS': 1.12, 'D': 1.10}
FLOU = {'D': .5, 'CK': .4, 'CR': .4, 'CS': .4}
dis = cv2.DISOpticalFlow_create(cv2.DISOPTICAL_FLOW_PRESET_MEDIUM); yy, xx = np.mgrid[0:H, 0:W].astype(np.float32)
gris = lambda im: cv2.cvtColor((np.clip(im, 0, 1)*255).astype(np.uint8), cv2.COLOR_BGR2GRAY)
warp = lambda im, fl, k: cv2.remap(im, xx+fl[..., 0]*k, yy+fl[..., 1]*k, cv2.INTER_LINEAR, borderMode=cv2.BORDER_REPLICATE)
def charge(n, f):
    im = develop(lire(f'{F}/{SRC}/{n}{f:04d}.exr'), EXPO[n])[..., ::-1].astype(np.float32)
    im = cv2.resize(im, (W, H), interpolation=cv2.INTER_LANCZOS4); b = cv2.GaussianBlur(im, (0, 0), 1.3); return np.clip(im+(im-b)*.45, 0, 1)
def milieu(a, b, t):
    ga, gb = gris(a), gris(b); ab = dis.calc(ga, gb, None); ba = dis.calc(gb, ga, None)
    if np.percentile(np.hypot(ab[..., 0], ab[..., 1]), 99) > 160: return a if t < .5 else b
    # ab : déplacement a vers b. Une lumière qui s'allume trompe le flot : on mélange alors simplement les deux images.
    x, y = warp(a, ab, -t), warp(b, ba, -(1-t))
    m = a*(1-t)+b*t if np.abs(cv2.GaussianBlur(x-y, (0, 0), 12)).mean() > .006 else x*(1-t)+y*t
    return np.clip(m+(m-cv2.GaussianBlur(m, (0, 0), 1.0))*.32, 0, 1)
# --- vapeur au-dessus du plat (plan CS) : deux nappes de bruit qui montent, placées avec la caméra du plan
T0 = .75; io = lambda x, p: (lambda x: .5*(2*x)**p if x < .5 else 1-.5*(2-2*x)**p)(max(0, min(1, x)))
def nappe(seed, n=1024):
    r = np.random.default_rng(seed); z = np.zeros((n, n), np.float32)
    for k, a in ((150, 1.), (70, .6), (32, .3), (14, .13)):
        g = r.standard_normal((n, n)).astype(np.float32); G = np.fft.rfft2(g); fy = np.fft.fftfreq(n)[:, None]; fx = np.fft.rfftfreq(n)[None]; b = np.fft.irfft2(G*np.exp(-2*(np.pi*k/2.5)**2*(fx**2+(fy*.55)**2)), (n, n)); z += (b/b.std()*a).astype(np.float32)
    return z/z.std()
NAP = None
def vapeur(im, f):
    global NAP
    if NAP is None: NAP = (nappe(3), nappe(8))
    e = io(f/150, 1.6); L = lambda a, b, t: np.array(a)*(1-t)+np.array(b)*t
    VERT = H > W; foc = 70/36*W if VERT else 46/36*W; plat = (-.012, -.262, T0+.03) if VERT else (-.145, -.115, T0+.03); av = (-.42, .06, .11) if VERT else (-.42, .10, .11)
    pos, tgt = (L((-.085, -.655, 1.045), (-.115, -.64, 1.075), e), L((.026, -.130, .812), (.014, -.140, .804), e)) if VERT else (L((-.22, -.62, .955), (-.30, -.60, 1.0), e), L((-.045, -.085, .8), (-.07, -.08, .79), e)); z = tgt-pos; z /= np.linalg.norm(z); x = np.cross(z, (0, 0, 1)); x /= np.linalg.norm(x); y = np.cross(x, z)
    k = 1-(1-max(0, min(1, (f-6)/16)))**2.6; pl = np.array(plat)+np.array(av)*(1-k)
    def pr(p): d = p-pos; return W/2+foc*(d@x)/(d@z), H/2-foc*(d@y)/(d@z)
    cx, cy = pr(pl); tx, ty = pr(pl+np.array((.015, 0, .20))); hh = cy-ty; v = (cy-yy)/hh; t = f/30
    r = foc*.052/np.linalg.norm(pl-pos)*(1+.9*np.clip(v, 0, 1.4)); u = (xx-cx-(tx-cx)*np.clip(v, 0, 2)-np.sin(v*3.1-t*1.3)*.16*r*np.clip(v, 0, 1))/r
    q = 210/hh; mx = lambda a: np.mod(a, 1023).astype(np.float32); wrp = cv2.remap(NAP[1], mx(xx*q*.5+90), mx(yy*q*.5+t*60), cv2.INTER_LINEAR)*26
    a = cv2.remap(NAP[0], mx(xx*q+wrp), mx(yy*q+t*150), cv2.INTER_LINEAR); b = cv2.remap(NAP[1], mx(xx*q*1.3-wrp+300), mx(yy*q*1.1+t*205), cv2.INTER_LINEAR)
    d = np.clip(a*.55+b*.55+.75, 0, 2.4)**1.25*np.exp(-(u**2)*1.3)*np.clip((v+.12)/.3, 0, 1)*np.clip((1.2-v)/.95, 0, 1)**1.4*k*np.clip((f-14)/40, 0, 1)
    d = cv2.GaussianBlur(d.astype(np.float32), (0, 0), 3.5*max(W, H)/1920)*.115; c = np.array([.72, .86, 1.], np.float32); return 1-(1-im)*(1-np.clip(d, 0, .55)[..., None]*c)
for n in LEN:
    fs = sorted(int(m.group(1)) for x in os.listdir(F+'/'+SRC) if (m := re.fullmatch(n+r'(\d{4})\.exr', x)) and os.path.getsize(F+'/'+SRC+'/'+x) > 1000)
    if not fs: continue
    lo, hi = fs[0]+(LEN[n]*part)//parts, fs[0]+(LEN[n]*(part+1))//parts; cache = {}
    def brut(f):
        f = min(f, fs[-1])
        if f not in cache:
            if len(cache) > 6: cache.pop(next(iter(cache)))
            if f in fs: cache[f] = charge(n, f)
            else:
                a = max(x for x in fs if x < f); b = min(x for x in fs if x > f); cache[f] = milieu(brut(a), brut(b), (f-a)/(b-a))
        return cache[f]
    for f in range(lo, hi):
        o = f'{F}/{OUT}/{n}{f:04d}.jpg'
        if os.path.exists(o) or f > fs[-1]+1: continue
        im = brut(f); k = FLOU.get(n, 0)
        if k and f < fs[-1]:
            g = brut(f+1); fl = dis.calc(gris(im), gris(g), None)
            if np.percentile(np.hypot(fl[..., 0], fl[..., 1]), 98) > 2.5: im = np.sqrt(sum(warp(im, fl, -j/7*k)**2 for j in range(8))/8)
        if n == 'CS': im = vapeur(im, f)
        cv2.imwrite(o+'.tmp.jpg', (np.clip(im, 0, 1)*255+.5).astype(np.uint8), [cv2.IMWRITE_JPEG_QUALITY, 97, cv2.IMWRITE_JPEG_SAMPLING_FACTOR, 0x111111]); os.rename(o+'.tmp.jpg', o)
    print(n, 'ok', flush=True)
