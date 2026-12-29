"""Textes, barre de recherche, bulles, logo et carton de fin. calque(f) rend une image RGBA premultipliee (flottants), f = image du film."""
import numpy as np, cv2, json, pathlib, functools; from PIL import Image, ImageDraw, ImageFont; import marque
R = pathlib.Path(__file__).parent; W, H = 1080, 1920; MARINE, ENCRE, CORAIL, ROUGE, BLANC = [np.array([int(c[i:i + 2], 16) for i in (1, 3, 5)]) / 255 for c in ('#2D3A8C', '#1b2247', '#E8453C', '#CF3129', '#FFFFFF')]
eo = lambda x, p=4: 1 - (1 - np.clip(x, 0, 1)) ** p; ei = lambda x, p=3: np.clip(x, 0, 1) ** p; lis = lambda x: (lambda t: t * t * (3 - 2 * t))(np.clip(x, 0, 1))
def police(n, t, ax): f = ImageFont.truetype(str(R / f'fonts/{n}.ttf'), t); f.set_variation_by_axes([ax]); return f
@functools.lru_cache(None)
def mot(txt, n, t, ax, esp=0.):
    """masque d'un mot (0-1), avec ligne de base a 1.0*t du haut ; rend (masque, avance)"""
    f = police(n, t, ax); L = f.getlength(txt) + esp * max(0, len(txt) - 1); im = Image.new('L', (int(L) + 2 * t // 3 + 4, int(t * 1.45))); d = ImageDraw.Draw(im); x = t // 3
    if esp: 
        for k, c in enumerate(txt): d.text((x + f.getlength(txt[:k]) + esp * k, t), c, fill=255, font=f, anchor='ls')
    else: d.text((x, t), txt, fill=255, font=f, anchor='ls')
    return np.asarray(im, 'f4') / 255, L
class Toile:
    def __init__(s): s.a = np.zeros((H, W, 4), 'f4')
    def colle(s, m, x, y, coul, al=1.):
        """masque m pose en (x, y), coordonnees flottantes"""
        if al <= 0: return
        xi, yi = int(np.floor(x)), int(np.floor(y)); fx, fy = x - xi, y - yi
        if fx > .01 or fy > .01: m = cv2.warpAffine(m, np.float32([[1, 0, fx], [0, 1, fy]]), (m.shape[1] + 1, m.shape[0] + 1))
        h, w = m.shape; x0, y0, x1, y1 = max(xi, 0), max(yi, 0), min(xi + w, W), min(yi + h, H)
        if x1 <= x0 or y1 <= y0: return
        q = (m[y0 - yi:y1 - yi, x0 - xi:x1 - xi] * al)[..., None]; z = s.a[y0:y1, x0:x1]; z *= 1 - q; z[..., :3] += q * np.asarray(coul, 'f4'); z[..., 3:] += q
    def ombre(s, sig=(5, 22), f=(.35, .42)):
        """ombre douce sous tout ce qui est deja pose"""
        A = s.a[..., 3]; o = np.zeros_like(A); ys, xs = np.where(A > .01)
        if len(ys) == 0: return
        y0, y1, x0, x1 = max(ys.min() - 90, 0), min(ys.max() + 90, H), max(xs.min() - 90, 0), min(xs.max() + 90, W); z = A[y0:y1, x0:x1]; b = 1 - np.prod([1 - k * cv2.GaussianBlur(z, (0, 0), g) for g, k in zip(sig, f)], axis=0); s.a[y0:y1, x0:x1, 3] = z + b * (1 - z)
    def rond(s, x0, y0, x1, y1, r, coul, al=1.):
        """rectangle arrondi antialiase"""
        a, b, c, d = int(np.floor(x0)) - 1, int(np.floor(y0)) - 1, int(np.ceil(x1)) + 1, int(np.ceil(y1)) + 1
        if c - a < 3 or d - b < 3 or x1 - x0 < .5: return
        X, Y = np.meshgrid(np.arange(a, c) + .5, np.arange(b, d) + .5); r = min(r, (x1 - x0) / 2, (y1 - y0) / 2); qx = np.abs(X - (x0 + x1) / 2) - (x1 - x0) / 2 + r; qy = np.abs(Y - (y0 + y1) / 2) - (y1 - y0) / 2 + r; D = np.hypot(np.maximum(qx, 0), np.maximum(qy, 0)) + np.minimum(np.maximum(qx, qy), 0) - r; s.colle(np.clip(.5 - D, 0, 1).astype('f4'), a, b, coul, al)
def ligne(T, txt, x, y, f, f0, f1, n='archivo', t=100, ax=106, coul=BLANC, pas=2.2, dur=11, centre=False, esp=0.):
    """mots qui montent derriere une ligne, l'un apres l'autre ; sortie en fondu vers le haut"""
    if f < f0 or f >= f1: return
    e = police(n, t, ax).getlength(' ') + esp; mots = txt.split(' '); M = [mot(m, n, t, ax, esp) for m in mots]; L = sum(m[1] for m in M) + e * (len(M) - 1); x = x - L / 2 if centre else x; s = ei((f - (f1 - 6)) / 6, 2)
    for k, (m, a) in enumerate(M):
        p = eo((f - f0 - k * pas) / dur, 4); dy = (1 - p) * t * 1.18; mm = m
        if p < 1: h = int(t * 1.30); mm = np.zeros_like(m); d = int(round(dy)); mm[d:h] = m[:h - d] if d < h else 0; mm *= min(1, p * 3)
        T.colle(mm, x - t // 3, y - t - 12 * s, coul, 1 - s); x += a + e
def barre(T, f, f0, f1, x=84, y=236, l=92, h=9):
    a = eo((f - f0) / 8, 3); b = ei((f - (f1 - 8)) / 8, 2)
    if f0 <= f < f1 and a > b: T.rond(x + l * b, y, x + l * a, y + h, h / 2, CORAIL)
def titre(T, f, f0, f1, t1, s1, fs, y=236):
    """titre de service : barre corail, nom, promesse courte. t1 et s1 : listes de lignes"""
    if not f0 <= f < f1: return
    barre(T, f, f0, f1, y=y); ligne(T, 'Nasir Consulting', 196, y + 16, f, f0 + 3, f1, n='manrope', t=38, ax=700, pas=1.); yy = y + 118
    for k, a in enumerate(t1): ligne(T, a, 84, yy, f, f0 + 2 + 3 * k, f1, t=96, ax=102); yy += 100
    yy += 0 if len(t1) > 1 else -4; yy = yy - 100 + 78
    for k, a in enumerate(s1): ligne(T, a, 86, yy, f, fs[k] if isinstance(fs, (list, tuple)) else fs + 3 * k, f1, n='manrope', t=57, ax=700, pas=1.6); yy += 70
def icone(k, t=132):
    """pastille : coeur, bulle, partage"""
    q = 4; im = Image.new('RGBA', (t * q, t * q)); d = ImageDraw.Draw(im); c = t * q / 2; r = t * q * .46; co = tuple(int(v * 255) for v in CORAIL); d.ellipse((c - r, c - r, c + r, c + r), fill=(255, 255, 255, 255)); u = r * .52
    if k == 0:
        a = np.linspace(0, 2 * np.pi, 80); X = 16 * np.sin(a) ** 3; Y = -(13 * np.cos(a) - 5 * np.cos(2 * a) - 2 * np.cos(3 * a) - np.cos(4 * a)); d.polygon([(c + x * u / 15, c + (y + 1) * u / 15) for x, y in zip(X, Y)], fill=co)
    elif k == 1:
        d.rounded_rectangle((c - u, c - u * .82, c + u, c + u * .48), u * .36, fill=co); d.polygon([(c - u * .5, c + u * .3), (c - u * .55, c + u * .98), (c + u * .1, c + u * .4)], fill=co); [d.ellipse((c + dx * u - u * .12, c - u * .17 - u * .12, c + dx * u + u * .12, c - u * .17 + u * .12), fill='white') for dx in (-.48, 0, .48)]
    else:
        P = [(c + u * .62, c - u * .68), (c - u * .70, c), (c + u * .62, c + u * .68)]; d.line([P[0], P[1], P[2]], fill=co, width=int(u * .22), joint='curve'); [d.ellipse((x - u * .30, y - u * .30, x + u * .30, y + u * .30), fill=co) for x, y in P]
    return np.asarray(im.resize((t, t), Image.LANCZOS), 'f4') / 255
IC = [icone(k) for k in range(3)]; BU = json.load(open(R / 'out/bulles.json')) if (R / 'out/bulles.json').exists() else None
CHOIX = [(0, 40, 0), (1, 45, 1), (28, 48, 2), (35, 50, 0), (13, 53, 1), (12, 57, 0), (14, 60, 2), (15, 64, 1), (2, 62, 0), (16, 67, 1), (3, 70, 0), (32, 66, 2), (31, 59, 0), (29, 55, 1)]
def bulles(T, f):
    if BU is None or not 0 <= f < 90: return
    for v, n, k in CHOIX:
        x, y, vis = BU[int(f)][v]
        if f < n or not vis: continue
        al = float(lis((y - 660) / 50) * lis((x - 60) / 50) * lis((1020 - x) / 50))
        if al <= 0: continue
        p = (f - n) / 9; s = eo(p, 3) * (1 + .22 * np.sin(np.clip(p, 0, 1) * np.pi)); s *= 1 - ei((f - 84) / 6, 2); t = int(round(96 * s * al))
        if t < 6: continue
        m = cv2.resize(IC[k], (t, t), interpolation=cv2.INTER_AREA); yy = y - 62 - 10 * np.sin((f - n) * .09); T.colle(m[..., 3], x - t / 2, yy - t / 2, BLANC); z = 1 - m[..., 1] / np.maximum(m[..., 3], .01); T.colle(np.clip(z * 1.5, 0, 1).astype('f4') * m[..., 3], x - t / 2, yy - t / 2, CORAIL)
def recherche(T, f):
    """barre de recherche : elle s'ouvre, la demande s'ecrit, la loupe est touchee"""
    if not 6 <= f < 48: return
    a = eo((f - 6) / 9, 4) * (1 - ei((f - 40) / 8, 3)); l = 440 * a; cx, cy, h = 540, 1310, 66 * min(1, a * 1.6)
    if l < 12: return
    T.rond(cx - l - 4, cy - h + 12, cx + l + 4, cy + h + 16, h, np.zeros(3), .20); T.rond(cx - l, cy - h, cx + l, cy + h, h, BLANC, .97); q = 'votre métier, votre ville'; n = int(np.clip((f - 12) / 19 * len(q), 0, len(q))); al = np.clip((l - 330) / 90, 0, 1)
    if al > 0:
        m, L = mot(q[:n], 'manrope', 50, 600) if n else (None, 0); x = cx - 440 + 58
        if n: T.colle(m, x - 50 // 3, cy + 17 - 50, ENCRE, al)
        if f < 34 and (f // 6) % 2 == 0 or n < len(q): T.rond(x + L + 5, cy - 27, x + L + 9, cy + 27, 2, CORAIL, al)
    ap = np.exp(-((f - 34.5) / 1.6) ** 2); r = (h - 13) * (1 - .10 * ap); bx = cx + l - h; T.rond(bx - r, cy - r, bx + r, cy + r, r, CORAIL * (1 - .12 * ap)); X, Y = np.meshgrid(np.arange(-40, 41), np.arange(-40, 41)); k = r / 53; D = np.minimum(np.abs(np.hypot(X + 4 * k, Y + 4 * k) - 15 * k) - 3.2 * k, np.hypot(X - np.clip((X + Y) / 2, 7 * k, 19 * k), Y - np.clip((X + Y) / 2, 7 * k, 19 * k)) - 3.6 * k); T.colle(np.clip(.5 - D, 0, 1).astype('f4'), bx - 40, cy - 40, BLANC, np.clip(a * 2 - 1, 0, 1))
# --- le logo officiel, tire du fichier SVG du site
def logo():
    f = R / 'out/logo.npz'
    if not f.exists(): raise SystemExit('lancer logo_masques.js puis logo_npz')
    return np.load(f)
LG = logo() if (R / 'out/logo.npz').exists() else None
LX, LY, LL = 106., 600., 868.                                        # logo du carton : coin et largeur
def carton(T, f):
    """f compte depuis l'image 0 du plan J ; negatif : la marque se forme dans le ciel"""
    if LG is None or f < -9: return
    m = LG; k0 = marque.ECH; kf = LL / 1693 * .4432; p = lis((f - 9) / 15); k = k0 * (kf / k0) ** p; x0, y0 = marque.OX, marque.OY; x1, y1 = LX, LY; x, y = x0 + (x1 - x0) * p, y0 + (y1 - y0) * p; g = eo((f + 9) / 12, 3); s = k * 1000 / 1000
    for cle, c, d in (('marine', np.array([37, 47, 96]) / 255, 'dm'), ('rouge', np.array([233, 68, 66]) / 255, 'dr')):
        A = m[cle].astype('f4') / 255; Q = m['axe'].astype('f4'); z = np.clip((g * 92 - Q) / 3 + .5, 0, 1) if g < 1 else 1.; A = A * z; h, w = A.shape; kk = s * 1000 / w; o = cv2.resize(A, (max(1, int(round(w * kk))), max(1, int(round(h * kk)))), interpolation=cv2.INTER_AREA if kk < 1 else cv2.INTER_CUBIC); T.colle(np.clip(o, 0, 1), x, y, c * p + (1 - p) * (c * lis((f + 6) / 8) + np.array(CORAIL if cle == 'rouge' else MARINE) * (1 - lis((f + 6) / 8))), 1)
    # le nom : il sort de derriere la marque
    q = lis((f - 21) / 14)
    if q > 0:
        for cle, c in (('nom1', np.array([37, 47, 96]) / 255), ('nom2', np.array([233, 68, 66]) / 255)):
            A = m[cle].astype('f4') / 255; w = LL; h = A.shape[0] * w / A.shape[1]; o = cv2.resize(A, (int(round(w)), int(round(h))), interpolation=cv2.INTER_AREA); X = np.arange(o.shape[1]) / o.shape[1]; b = .285 + .80 * q; o = o * np.clip((b - X) / .04, 0, 1)[None]; T.colle(o.astype('f4'), LX - 18 * (1 - q), LY, c)
    ligne(T, 'Agence de communication 360°', 540, 850, f, 34, 999, n='manrope', t=50, ax=600, coul=ENCRE, centre=True, pas=1.5)
    ligne(T, 'nasirconsulting.com', 540, 1052, f, 46, 999, t=82, ax=100, coul=MARINE, centre=True); ligne(T, '+221 77 592 43 33', 540, 1138, f, 64, 999, n='manrope', t=52, ax=700, coul=ENCRE, centre=True, pas=1.2)
YT = 1350.                                                           # hauteur du trait tire par le car
def trait_fin(T, f, xcar):
    """le trait suit le car, puis se resserre et devient le bouton"""
    if f < 44: return
    x1 = np.clip(xcar, 0, W + 40); r = lis((f - 82) / 13); a, b = 0 + 176 * r, x1 - (x1 - 904) * r if f >= 82 else x1; e = lis((f - 90) / 10); h = 5 + 57 * e
    for d0 in (118, 150):                                             # le bouton respire : une onde douce part de lui
        w = (f - d0) / 22
        if 0 < w < 1: g = 4 + 34 * eo(w, 2); T.rond(a - g, YT - h - g, b + g, YT + h + g, h + g, CORAIL, .30 * (1 - w) ** 1.5)
    pu = sum(np.exp(-((f - d0) / 4.) ** 2) for d0 in (118, 150)) * 3.5
    if b > a: T.rond(a - (1 - r) * 12 - pu, YT - h - pu * .6, b + pu, YT + h + pu * .6, h + pu, CORAIL * (1 - e) + ROUGE * e)
    ligne(T, 'Démarrez votre projet', 540, YT + 17, f, 95, 999, n='manrope', t=52, ax=700, centre=True, pas=1.4, dur=9)
def calque(f, xcar=None):
    T = Toile()
    ligne(T, 'Demain.', 78, 410, f, 40, 114, t=182, ax=112, dur=16)
    ligne(T, 'Tout brille.', 84, 330, f, 126, 164, t=118, ax=106); ligne(T, 'Et vous,', 84, 330, f, 166, 210, t=100, ax=104); ligne(T, 'qui vous remarque ?', 84, 428, f, 171, 210, t=84, ax=98)
    titre(T, f, 219, 298, ['Stratégie'], ['Un cap clair.'], 237); titre(T, f, 307, 416, ['Branding'], ['Une identité', 'qu’on reconnaît.'], 345); titre(T, f, 427, 486, ['Sites internet'], ['Ouvert jour et nuit.'], 451)
    titre(T, f, 517, 598, ['UX & design'], ['Chaque geste', 'devient simple.'], 543); titre(T, f, 607, 688, ['Réseaux sociaux'], ['On parle de vous.'], 640); titre(T, f, 696, 779, ['Web marketing', '& SEO'], ['On vous cherche,', 'on vous trouve.'], [712, 742])
    ligne(T, 'La stratégie', 84, 330, f, 788, 830, t=100, ax=104); ligne(T, 'donne le cap.', 84, 432, f, 793, 830, t=100, ax=104); ligne(T, 'La créativité', 84, 1130, f, 836, 893, t=92, ax=104); ligne(T, 'fait la différence.', 84, 1226, f, 841, 893, t=92, ax=104)
    if f < 893: T.ombre()
    bulles(T, f - 600); recherche(T, f - 690)
    return T
if __name__ == '__main__':
    for t, a in (('Web marketing', 104), ('Réseaux sociaux', 104), ('Sites internet', 104), ('qui vous remarque ?', 98), ('fait la différence.', 104)): print(t, round(police('archivo', 100, a).getlength(t)))
