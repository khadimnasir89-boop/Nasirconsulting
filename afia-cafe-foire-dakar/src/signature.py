"""Carton de fin Nasir Consulting : volet marine / corail / blanc, puis logo dessiné le long de son tracé."""
import os, cv2, numpy as np
from film import W, H, XX, YY, seg, sm, out3, out5, lerp, over, ink, font, FONTS, A
from PIL import ImageFont
NAVY = np.array([37, 47, 96.]); CORAL = np.array([232, 69, 60.]); PAPER = np.array([250, 250, 253.])
T0 = 886                                 # début du volet ; le coup final tombe à l'image 900
im = cv2.imread(os.path.join(os.path.dirname(os.path.abspath(__file__)), "..", "..", "logo.png"))[..., ::-1].astype(np.float32); LHh, LWw = im.shape[:2]
LW = 760; K = LW / LWw; LX, LY = 540 - LW / 2, 690
isred = im[..., 0] > im[..., 2] + 40; ink_a = np.clip((255 - im.min(-1)) / 60., 0, 1); mark = np.arange(LHh)[:, None] < 890
# abscisse le long du tracé du « n » (axe relevé sur le logo)
arc = lambda cx, cy, r, a, b, n: [(cx + r * np.cos(np.radians(t)), cy - r * np.sin(np.radians(t))) for t in np.linspace(a, b, n)]
path = np.array([(440, y) for y in np.linspace(806, 310, 40)] + arc(664, 310, 224, 180, 0, 60) + [(887, y) for y in np.linspace(310, 440, 12)] + arc(1187, 435, 300, 180, 334, 70)); s_ = np.r_[0, np.cumsum(np.linalg.norm(np.diff(path, axis=0), axis=1))]; s_ /= s_[-1]
q = 6; gy, gx = np.mgrid[0:LHh:q, 0:LWw:q]; d = np.hypot(gx[..., None] - path[:, 0], gy[..., None] - path[:, 1]); ORD = cv2.resize(s_[d.argmin(-1)].astype(np.float32), (LWw, LHh), interpolation=cv2.INTER_LINEAR)
yy, xx = np.mgrid[0:LHh, 0:LWw].astype(np.float32); ang = np.degrees(np.arctan2(420 - yy, xx - 1187)); ORDR = np.clip((150 - ang) / 135, 0, 1)
def place(rgb, a, dy=0.):
    M = np.float32([[K, 0, LX], [0, K, LY + dy]]); return cv2.warpAffine(rgb, M, (W, H), flags=cv2.INTER_AREA, borderValue=(255, 255, 255)), cv2.warpAffine(a.astype(np.float32), M, (W, H), flags=cv2.INTER_AREA)
def text(img, t, size, y, f, a, b, col, w="montserrat-600", track=0):
    p = out3(seg(f, a, b)); 
    if p <= 0: return img
    m, base = ink(t, font(w, size), track); c = cv2.warpAffine(m, np.float32([[1, 0, 540 - (m.shape[1] - track) / 2], [0, 1, y - base + 24 * (1 - p)]]), (W, H)); c = cv2.GaussianBlur(c, (0, 0), 6 * (1 - p)) if p < .97 else c
    return over(img, col, c * p)
def card(img, f):
    if f < T0: return img
    o = img.astype(np.float32); arch = ((XX - 540) / 540) ** 2
    for col, lag in ((NAVY, 0), (CORAL, 2.2), (PAPER, 3.4)):     # chaque nappe monte avec un bord bombé, flouté selon sa vitesse
        pos = lambda t: H + 260 - (H + 560) * sm(seg(t, T0 + lag, T0 + lag + 14)); y, v = pos(f), abs(pos(f + .25) - pos(f - .25))
        o = over(o, col.astype(np.float32), np.clip((YY - (y + 210 * arch * np.sin(np.pi * seg(f, T0 + lag, T0 + lag + 14)))) / (1.5 + v) + .5, 0, 1).astype(np.float32))
    if f >= 898:
        r = sm(seg(f, 897, 917)) * 1.06; a = np.where(isred, np.clip((out3(seg(f, 911, 923)) * 1.08 - ORDR) / .05, 0, 1), np.clip((r - ORD) / .02, 0, 1)) * mark
        rgb, al = place(im, a * ink_a); o = o * (1 - al[..., None]) + np.minimum(rgb, 255) * al[..., None]
        w = out3(seg(f, 914, 926)); x0 = lerp(-120, LWw + 120, w)
        if w > 0: rgb, al = place(im, ink_a * ~mark * np.clip((x0 - xx) / 120, 0, 1)); o = o * (1 - al[..., None]) + rgb * al[..., None]
    o = text(o, "Vidéo réalisée par", 58, 590, f, 902, 914, NAVY, "montserrat-600")
    o = text(o, "nasirconsulting.com", 66, 1300, f, 922, 934, NAVY, "montserrat-700"); u = out5(seg(f, 928, 944))
    if u > 0: hw = 350 * u; e = np.clip(np.minimum(XX[1330:1346] - (540 - hw), (540 + hw) - XX[1330:1346]) + .5, 0, 1) * np.clip(np.minimum(YY[1330:1346] - 1334, 1341 - YY[1330:1346]) + .5, 0, 1); o[1330:1346] = over(o[1330:1346], CORAL.astype(np.float32), e)
    return np.clip(o + .5, 0, 255).astype(np.uint8)
def _badge():            # pastille : symbole « nc » + deux lignes, dessinée une fois en 2x
    from PIL import Image, ImageDraw
    h, pad, ih = 148, 34, 78; f1, f2 = ImageFont.truetype(f"{A}/montserrat-600.ttf", 66), ImageFont.truetype(f"{A}/montserrat-700.ttf", 88)
    c = slice(0, 826), slice(348, 1564); iw = int(ih * 1216 / 826); tw = int(max(f1.getlength("Réalisation"), f2.getlength("Nasir Consulting")) / 2); w = pad + iw + 28 + tw + pad + 8
    box = Image.new("L", (w * 2, h * 2)); ImageDraw.Draw(box).rounded_rectangle([0, 0, w * 2 - 1, h * 2 - 1], 60, fill=255); a = cv2.resize(np.asarray(box, np.float32) / 255, (w, h), interpolation=cv2.INTER_AREA)
    t = Image.new("RGB", (w * 2, h * 2), tuple(int(v) for v in PAPER)); d = ImageDraw.Draw(t); x = (pad + iw + 28) * 2
    d.text((x, 96), "Réalisation", tuple(int(v) for v in CORAL), f1, anchor="ls"); d.text((x, 200), "Nasir Consulting", tuple(int(v) for v in NAVY), f2, anchor="ls")
    rgb = cv2.resize(np.asarray(t, np.float32), (w, h), interpolation=cv2.INTER_AREA); m, k = cv2.resize(im[c], (iw, ih), interpolation=cv2.INTER_AREA), cv2.resize(ink_a[c], (iw, ih), interpolation=cv2.INTER_AREA)[..., None]
    y = (h - ih) // 2; rgb[y:y + ih, pad:pad + iw] = rgb[y:y + ih, pad:pad + iw] * (1 - k) + m * k; return rgb, a
BADGE = None
def badge(img, f, a=5, b=52):
    """Mention discrète dans les deux premières secondes."""
    global BADGE
    if not a <= f < b + 7: return img
    if BADGE is None: BADGE = _badge()
    rgb, al = BADGE; p = out3(seg(f, a, a + 9)) * (1 - sm(seg(f, b, b + 7))); dy = 46 * (1 - out3(seg(f, a, a + 11))) + 30 * sm(seg(f, b, b + 7)); M = np.float32([[1, 0, 540 - al.shape[1] / 2], [0, 1, 1384 + dy]])
    c = cv2.warpAffine(al, M, (W, H)); r = cv2.warpAffine(rgb, M, (W, H), borderMode=cv2.BORDER_REPLICATE); sh = cv2.GaussianBlur(cv2.warpAffine(al, np.float32([[1, 0, M[0, 2]], [0, 1, M[1, 2] + 14]]), (W, H)), (0, 0), 20)
    o = img.astype(np.float32) * (1 - .42 * sh * p)[..., None]; return np.clip(over(o, r, c * p) + .5, 0, 255).astype(np.uint8)
