"""Afia Café · Foire de Dakar — moteur du film (1080x1920, 30 i/s, 34 s, 120 BPM : 1 temps = 15 images)."""
import os, sys, subprocess, cv2, numpy as np
from PIL import Image, ImageDraw, ImageFont
from common import WORK, TRACK, CACHE, W, H, FPS
cv2.setNumThreads(1)
N = 1020; A = f"{WORK}/assets"
CREAM = np.array([246, 230, 204.]); COFFEE = np.array([30, 15, 9.]); BURG = np.array([58, 24, 26.])

# ---------- outils ----------
def clamp(x, a=0., b=1.): return a if x < a else b if x > b else x
def seg(f, a, b): return clamp((f - a) / (b - a))
def sm(x): x = clamp(x); return x * x * x * (x * (6 * x - 15) + 10)
def out3(x): return 1 - (1 - clamp(x)) ** 3
def out5(x): return 1 - (1 - clamp(x)) ** 5
def in3(x): return clamp(x) ** 3
def back(x, s=1.4): x = clamp(x) - 1; return 1 + (s + 1) * x ** 3 + s * x * x
def lerp(a, b, t): return a + (b - a) * t
def T(x, y): return np.array([[1, 0, x], [0, 1, y], [0, 0, 1.]])
def Sc(s): return np.diag([s, s, 1.])
def Ro(d): a = np.radians(d); c, s = np.cos(a), np.sin(a); return np.array([[c, -s, 0], [s, c, 0], [0, 0, 1.]])
def pose(src, dst, s, rot=0): return T(*dst) @ Ro(rot) @ Sc(s) @ T(-src[0], -src[1])
def app(M, p): q = M @ np.array([p[0], p[1], 1.]); return q[:2] / q[2]
def warp(img, M, border=cv2.BORDER_REFLECT_101, size=(W, H), interp=cv2.INTER_CUBIC, val=0):
    return cv2.warpPerspective(img, M, size, flags=interp, borderMode=border, borderValue=val)
def hblur(img, r): return img if r < 2 else cv2.blur(img, (int(r) | 1, 1), borderType=cv2.BORDER_REFLECT_101)
def zblur(img, amt, c, n=7):    # flou de zoom
    if amt < .01: return img
    acc = np.zeros(img.shape, np.float32)
    for k in range(n): acc += warp(img, pose(c, c, 1 + amt * k / (n - 1)), interp=cv2.INTER_LINEAR)
    return acc / n
def over(base, col, a): a = a[..., None]; return base * (1 - a) + (col if np.ndim(col) == 3 else np.asarray(col, np.float32)) * a
def F(img): return img.astype(np.float32)

class Clip:
    def __init__(s, name, start):
        s.n0 = start; s.d = np.memmap(f"{CACHE}/{name}_{start}.rgb", np.uint8, "r").reshape(-1, H, W, 3)
    def at(s, i): return np.asarray(s.d[int(np.clip(round(i) - s.n0, 0, len(s.d) - 1))])
    def flow(s, x):             # ralenti : interpolation par flot optique
        i = int(np.floor(x)); t = x - i
        if t < .06: return s.at(i)
        if t > .94: return s.at(i + 1)
        a, b = s.at(i), s.at(i + 1); q = .5
        ga, gb = (cv2.resize(cv2.cvtColor(v, cv2.COLOR_RGB2GRAY), None, fx=q, fy=q, interpolation=cv2.INTER_AREA) for v in (a, b))
        dis = cv2.DISOpticalFlow_create(cv2.DISOPTICAL_FLOW_PRESET_MEDIUM)
        fl = cv2.resize(cv2.GaussianBlur((dis.calc(ga, gb, None) - dis.calc(gb, ga, None)) / 2, (0, 0), 3), (W, H)) / q
        yy, xx = np.mgrid[0:H, 0:W].astype(np.float32)
        wa = cv2.remap(a, xx - fl[..., 0] * t, yy - fl[..., 1] * t, cv2.INTER_CUBIC, borderMode=cv2.BORDER_REPLICATE)
        wb = cv2.remap(b, xx + fl[..., 0] * (1 - t), yy + fl[..., 1] * (1 - t), cv2.INTER_CUBIC, borderMode=cv2.BORDER_REPLICATE)
        return cv2.addWeighted(wa, 1 - t, wb, t, 0)
C15, H15 = Clip("9015", 80), Clip("9015", 185); C20, K20 = Clip("9020", 180), Clip("9020", 365)
C16, C17, C18 = Clip("9016", 92), Clip("9017", 115), Clip("9018", 90); C19, K19 = Clip("9019", 50), Clip("9019", 215)
C21, C22, C23 = Clip("9021", 40), Clip("9022", 8), Clip("9023", 0)

def gsm(a, s): 
    r = int(4 * s); k = np.exp(-.5 * (np.arange(-r, r + 1) / s) ** 2); k /= k.sum()
    return np.stack([np.convolve(np.pad(c, r, mode="reflect", reflect_type="odd"), k, "valid") for c in np.atleast_2d(a.T)], 1)
def stabil(clip, sigma):
    c = np.cumsum(np.load(f"{TRACK}/path_{clip}.npy"), 0); d = gsm(c, sigma) - c
    return [T(*q[:2]) @ pose((W / 2, H / 2), (W / 2, H / 2), np.exp(q[2]), np.degrees(q[3])) for q in d]
S15, S19, S21, S22 = stabil("9015", 14), stabil("9019", 14), stabil("9021", 14), stabil("9022", 10)
st = lambda S, i: S[int(np.clip(round(i), 0, len(S) - 1))]

# ---------- logo (relevé sur le comptoir) ----------
LP = np.load(f"{A}/logo_parts.npz"); lab, stt, lmask = LP["lab"], LP["st"], LP["mask"]
def comp(sel):
    m = np.isin(lab, sel).astype(np.uint8); return lmask * cv2.dilate(m, np.ones((5, 5)))
def find(x, y): return int(np.argmin([abs(s[0] + s[2] / 2 - x) + abs(s[1] + s[3] / 2 - y) if s[4] > 300 else 1e9 for s in stt]))
UP, LOW = 9, 12
tag_ids = [i for i in range(1, len(stt)) if stt[i][4] > 250 and stt[i][1] > 878 and stt[i][0] > 100 and stt[i][0] + stt[i][2] < 1790 and stt[i][1] + stt[i][3] < 1200]
logo_ids = [i for i in range(1, len(stt)) if stt[i][4] > 300 and 60 < stt[i][1] < 800 and stt[i][0] > 200 and stt[i][0] + stt[i][2] < 1915 and i not in tag_ids]
bean_ids = [i for i in logo_ids if stt[i][0] > 1380 and stt[i][1] < 660]
M_LOGO, M_BEAN, M_TAG = comp(logo_ids), comp(bean_ids), comp(tag_ids)
MB = cv2.GaussianBlur(M_LOGO, (0, 0), 3.2)
def logo_at(M):          # bords nets et lisses même à très fort grossissement
    z = np.hypot(M[0, 0], M[1, 0])
    if z <= 1: return warp(M_LOGO, M, cv2.BORDER_CONSTANT, interp=cv2.INTER_AREA)
    return np.clip((warp(MB, M, cv2.BORDER_CONSTANT, interp=cv2.INTER_CUBIC) - .5) * 5 * z + .5, 0, 1)
LH = np.load(f"{TRACK}/logoH.npy")
# fente : ligne médiane entre les deux demi-grains, prolongée par ses tangentes
d1 = cv2.distanceTransform((lab != UP).astype(np.uint8), cv2.DIST_L2, 5); d2 = cv2.distanceTransform((lab != LOW).astype(np.uint8), cv2.DIST_L2, 5)
ys, xs = np.where((np.abs(d1 - d2) < 1.2) & (d1 < 24) & (np.arange(lab.shape[1])[None] > 1380) & (np.arange(lab.shape[1])[None] < 1760) & (np.arange(lab.shape[0])[:, None] > 340) & (np.arange(lab.shape[0])[:, None] < 640))
P0 = np.array([xs.mean(), ys.mean()]); _, _, Vt = np.linalg.svd(np.c_[xs, ys] - P0, full_matrices=False); U = Vt[0] * np.sign(Vt[0][0]); V = np.array([-U[1], U[0]])
uu = (np.c_[xs, ys] - P0) @ U; vv = (np.c_[xs, ys] - P0) @ V; pf = np.polyfit(uu, vv, 5); u0, u1 = np.percentile(uu, [3, 97])
gu = np.linspace(u0, u1, 160); gv = np.polyval(pf, gu); k0, k1 = (gv[6] - gv[0]) / (gu[6] - gu[0]), (gv[-1] - gv[-7]) / (gu[-1] - gu[-7])
GU = np.r_[u0 - 6000, u0 - 120, gu, u1 + 120, u1 + 6000]; GV = np.r_[gv[0] - 120 * k0, gv[0] - 120 * k0, gv, gv[-1] + 120 * k1, gv[-1] + 120 * k1]
SLIT_DEG = np.degrees(np.arctan2(U[1], U[0]))
YY, XX = np.mgrid[0:H, 0:W].astype(np.float32)

def side(M):            # distance signée (px image) à la fente, >0 : demi-grain du bas
    I = np.linalg.inv(M); x = I[0, 0] * XX + I[0, 1] * YY + I[0, 2] - P0[0]; y = I[1, 0] * XX + I[1, 1] * YY + I[1, 2] - P0[1]
    return ((x * V[0] + y * V[1]) - np.interp(x * U[0] + y * U[1], GU, GV)).astype(np.float32) * np.hypot(M[0, 0], M[1, 0])
def shade(M):          # en gros plan les demi-grains prennent du volume ; à taille de logo ils restent plats
    k = clamp((np.hypot(M[0, 0], M[1, 0]) - .8) / 2.2); r = np.hypot((XX - 760) / 1250, (YY - 420) / 1500); q = (k * (.04 + .80 * np.clip(r, 0, 1) ** 1.4))[..., None]; return (CREAM * (1 - q) + np.array([176, 112, 62.]) * q).astype(np.float32)
def slit(plate, scene, M, gap):
    """Écarte la plaque de `gap` px de part et d'autre de la fente et découvre la scène."""
    if gap <= .3: return plate
    n = np.array([M[0, 0] * V[0] + M[0, 1] * V[1], M[1, 0] * V[0] + M[1, 1] * V[1]]); n /= np.linalg.norm(n); o = F(scene)
    dA = None; thick = min(60, 8 + gap * .14)
    for sg in (-1, 1):
        t = np.float32([[1, 0, sg * n[0] * gap], [0, 1, sg * n[1] * gap]])
        s = side(T(sg * n[0] * gap, sg * n[1] * gap) @ M) * sg; p = cv2.warpAffine(plate, t, (W, H), borderMode=cv2.BORDER_REPLICATE)
        o *= (1 - .55 * np.exp(-np.clip(-s, 0, None) / (40 + gap * .25)))[..., None]              # ombre portée
        ed = cv2.warpAffine(plate, np.float32([[1, 0, sg * n[0] * (gap - thick)], [0, 1, sg * n[1] * (gap - thick)]]), (W, H), borderMode=cv2.BORDER_REPLICATE)
        o = over(o, ed * (.30 + .25 * np.clip((s + thick) / thick, 0, 1))[..., None], np.clip(s + thick + .5, 0, 1))   # tranche
        lit = 1 + .16 * np.exp(-np.clip(s, 0, None) / (10 + gap * .05))
        o = over(o, p * lit[..., None], np.clip(s + .5, 0, 1))
    return o

# ---------- texte ----------
FONTS = {}
def font(n, s):
    if (n, s) not in FONTS: FONTS[n, s] = ImageFont.truetype(f"{A}/{n}.ttf", s)
    return FONTS[n, s]
def ink(txt, f, track=0, pad=30):
    x = [0]; [x.append(x[-1] + f.getlength(txt[i:i + 2]) - f.getlength(txt[i + 1:i + 2]) + track) for i in range(len(txt))]
    asc, desc = f.getmetrics(); im = Image.new("L", (int(x[-1]) + 2 * pad, asc + desc + 2 * pad)); d = ImageDraw.Draw(im)
    for c, q in zip(txt, x): d.text((pad + q, pad), c, 255, f)
    return np.asarray(im, np.float32) / 255, pad + asc
CACHET = {}
def label(txt, fnt="jost-700", size=120, track=0):
    k = (txt, fnt, size, track)
    if k not in CACHET: CACHET[k] = ink(txt, font(fnt, size), track)
    return CACHET[k]
def put(img, m, x, y, col=CREAM, a=1., blur=0, shadow=.55, scale=1.):
    """Pose un masque, coin haut-gauche (x, y), sous-pixel."""
    if a <= .003: return img
    M = np.float32([[scale, 0, x], [0, scale, y]]); c = cv2.warpAffine(m, M, (W, H), flags=cv2.INTER_AREA if scale < 1 else cv2.INTER_LINEAR)
    if blur > .3: c = cv2.GaussianBlur(c, (0, 0), blur)
    if shadow: q = cv2.resize(c, (W // 8, H // 8), interpolation=cv2.INTER_AREA); s = cv2.resize(cv2.GaussianBlur(q, (0, 0), 3.2), (W, H)); img = img * (1 - np.clip(s * shadow * a * 1.5, 0, .8))[..., None]
    return over(img, col, c * a)

def counter(img, f):
    """« n goût(s) » : le mot reste fixe, seul le chiffre roule."""
    hits = [246, 285, 315, 348, 378]; end = 416
    if f < hits[0] - 2 or f > end: return img
    y = 1572; gd = np.clip((YY[:, 0] - 1270) / 330, 0, 1); img = img * (1 - .70 * sm(seg(f, 238, 252)) * (1 - seg(f, 410, 416)) * (gd * gd * (3 - 2 * gd)))[:, None, None]
    size = 168; mg, bg = label("goût", "jost-700", size, -2); ms, bs = label("s", "jost-700", size); wd = font("jost-700", size).getlength
    ws, wg, wsx = wd(" ") * 1.0, wd("goût") - 8, wd("s"); wn = wd("5"); tot = wn + ws + wg + wsx; x0 = (W - tot) / 2
    ain = out3(seg(f, hits[0] - 2, hits[0] + 6)); aout = 1 - seg(f, end - 5, end); a = ain * aout; bl = 9 * (1 - ain); dx = 36 * (1 - ain)
    img = put(img, mg, x0 + wn + ws - 30 + dx, y - bg, a=a, blur=bl)
    pl = out3(seg(f, hits[1] - 1, hits[1] + 6)); img = put(img, ms, x0 + wn + ws + wg - 30 - 14 * (1 - pl), y - bs, a=a * pl, blur=6 * (1 - pl))
    idx = sum(f >= h - 3 for h in hits) ; k = max(idx, 1); p = back(seg(f, hits[k - 1] - 3, hits[k - 1] + 7), 1.2) if k > 1 else 1.
    dg = np.zeros((230, int(wn) + 80), np.float32); step = 205          # tambour
    for q, off in ((k, (1 - p) * step), (k - 1, -p * step)):
        if q < 1: continue
        m, b = label(str(q), "jost-700", size); cx = 40 + (wn - wd(str(q))) / 2 - 30
        dg = np.maximum(dg, cv2.warpAffine(m, np.float32([[1, 0, cx], [0, 1, 170 - b + off]]), (dg.shape[1], dg.shape[0])))
    e = np.clip(np.minimum(np.arange(230) - 14, 216 - np.arange(230)) / 26., 0, 1)[:, None]; sp = abs(1 - p) * 26
    if sp > 2: dg = cv2.blur(dg, (1, int(sp) | 1))
    return put(img, dg * (e if k > 1 and p < .999 else 1), x0 - 40 + dx, y - 170, col=np.array([255, 196, 92.]), a=a, blur=bl)

TAGC = [i for i in tag_ids]; TX0, TX1 = min(stt[i][0] for i in TAGC), max(stt[i][0] + stt[i][2] for i in TAGC); TSPLIT = 1086
def tagline(img, f):
    """Le slogan, dans le lettrage de la marque, écrit de gauche à droite."""
    if f < 424 or f > 512: return img
    k = 1 - seg(f, 506, 511); dim = sm(seg(f, 420, 436)) * k; img = img * (1 - .60 * dim)
    xs = np.arange(M_TAG.shape[1])[None].astype(np.float32)
    for x0, x1, t0, t1, cx, y in ((TX0 - 6, TSPLIT, 426, 446, W / 2, 770), (TSPLIT, TX1 + 8, 465, 482, W / 2 + 10, 1010)):
        if f < t0: continue
        s = 980 / (TSPLIT - TX0); front = lerp(x0 - 40, x1 + 60, sm(seg(f, t0, t1)) * .55 + .45 * seg(f, t0, t1))
        m = M_TAG * ((xs >= x0) & (xs < x1)) * np.clip((front - xs) / 40, 0, 1); m = m[860:1230]
        img = put(img, m, cx - (x0 + x1) / 2 * s, y - 180 * s, a=k, shadow=.7, scale=s)
    return img

# ---------- texte café au sol ----------
CAM = np.load(f"{TRACK}/cam.npz"); CK, CR, CT, ASP = CAM["K"], gsm(CAM["R"], 1.2), gsm(CAM["T"], 1.2), float(CAM["asp"])
D = 760; FW, FH = int(ASP * D), int(1.45 * D); TXL, TXW = .29, 1.14
def floor_art():
    m = np.zeros((FH, FW), np.float32)
    for txt, y0, y1 in (("FOIRE DE", .11, .42), ("DAKAR", .50, 1.01)):
        t, _ = ink(txt, font("jost-800", 400), 6, 0); yy, xx = np.where(t > .5); t = t[yy.min():yy.max() + 1, xx.min():xx.max() + 1]
        wd, hd = int(TXW * D), int((y1 - y0) * D); m[int(y0 * D):int(y0 * D) + hd, int(TXL * D):int(TXL * D) + wd] = cv2.resize(t, (wd, hd), interpolation=cv2.INTER_AREA)
    m = np.clip((cv2.GaussianBlur(m, (0, 0), 5) - .5) * 6 + .5, 0, 1)         # bords arrondis : tension de surface
    b = (m > .5).astype(np.uint8); sdf = cv2.distanceTransform(b, cv2.DIST_L2, 5) - cv2.distanceTransform(1 - b, cv2.DIST_L2, 5)
    rng = np.random.default_rng(7); nz = sum(cv2.resize(cv2.GaussianBlur(rng.standard_normal((FH // 4, FW // 4)).astype(np.float32), (0, 0), s), (FW, FH)) * s * a for s, a in ((3, .7), (8, 1.), (20, 1.1)))
    yy, xx = np.mgrid[0:FH, 0:FW]; order = np.hypot((xx - (TXL + TXW / 2) * D) / FW * 1.25, (yy - FH * .40) / FH * .9); order = order / order.max() + .055 * nz
    return cv2.GaussianBlur(sdf, (0, 0), 1.5), (order - order.min()) / (order.max() - order.min())
SDF, ORDER = floor_art()
def floor_text(img, i, Tout, p, fade=1.):
    """Café liquide répandu au sol, en perspective vraie, avec le reflet du comptoir."""
    if p <= 0 or fade <= 0: return img
    i = int(np.clip(round(i), 0, len(CR) - 1)); R = cv2.Rodrigues(CR[i])[0]; t = CT[i]
    M = Tout @ CK @ np.c_[R[:, 0], R[:, 1], t]; Hf = Tout @ CK @ np.c_[R[:, 0], -R[:, 2], 1.18 * R[:, 1] + t] @ np.diag([1 / D, 1 / D, 1])
    phi = np.minimum(SDF, (p * 1.12 - ORDER) * 420); cov = np.clip(phi * .8 + .5, 0, 1); hgt = np.clip(phi / 13, 0, 1); hgt = np.sqrt(np.clip(1 - (1 - hgt) ** 2, 0, 1))
    hgt = cv2.GaussianBlur(hgt.astype(np.float32), (0, 0), 1.5); gx = cv2.Sobel(hgt, cv2.CV_32F, 1, 0, ksize=3); gy = cv2.Sobel(hgt, cv2.CV_32F, 0, 1, ksize=3)
    halo = np.clip(1 - np.abs(np.minimum(phi, 0)) / 16, 0, 1) * (phi < 6)
    w = lambda a: cv2.warpPerspective(a.astype(np.float32), Hf, (W, H), flags=cv2.INTER_AREA)
    c, hx, hy, ha = w(cov), w(gx), w(gy), w(halo)
    Rf = M @ np.array([[1, 0, 0], [0, -1, 2.36], [0, 0, 1]]) @ np.linalg.inv(M)       # miroir du plan du comptoir
    q = np.linalg.inv(Rf); z = q[2, 0] * XX + q[2, 1] * YY + q[2, 2]; mx = (q[0, 0] * XX + q[0, 1] * YY + q[0, 2]) / z; my = (q[1, 0] * XX + q[1, 1] * YY + q[1, 2]) / z
    refl = cv2.remap(cv2.GaussianBlur(img, (0, 0), 2), (mx + hx * 70).astype(np.float32), (my + hy * 70).astype(np.float32), cv2.INTER_LINEAR, borderMode=cv2.BORDER_REFLECT_101)
    spec = np.clip(-hy * 2.6 + hx * 1.0, 0, 1) ** 1.5; rim = np.clip(hy * 2.0, 0, 1)
    liquid = np.array([26, 11, 5.]) + refl * .26 * np.array([1., .84, .66]) + (spec * 150)[..., None] * np.array([1, .86, .64]) + (rim * 24)[..., None] * np.array([1, .52, .22])
    img = img * (1 - .30 * ha * fade)[..., None]
    return over(img, liquid.astype(np.float32), c * .97 * fade)

# ---------- grains 3D ----------
BR = 150; gy_, gx_ = np.mgrid[-BR:BR + 1, -BR:BR + 1].astype(np.float32) / (BR * .93)
def bean(rv):
    """Grain torréfié : ellipsoïde ombré, fente en S creusée dans la face plate."""
    R = cv2.Rodrigues(np.float32(rv))[0].T; ax = np.array([1., .70, .48]); o = np.stack([gx_, gy_, np.full_like(gx_, -3)], -1) @ R.T / ax; d = R @ np.array([0, 0, 1.]) / ax
    a = d @ d; b = o @ d; c = (o * o).sum(-1) - 1; disc = b * b - a * c; hit = disc > 0; t = (-b - np.sqrt(np.maximum(disc, 0))) / a; p = o + t[..., None] * d; n = p / ax
    x, y, z = p[..., 0], p[..., 1] * .70, p[..., 2]; top = np.clip(z * 3, 0, 1); sx = .085 * np.sin(x * 2.6); g = np.exp(-((y - sx) / .055) ** 2) * top * np.clip((1.02 - np.abs(x)) * 6, 0, 1)
    n = n / np.linalg.norm(n, axis=-1, keepdims=True); n[..., 1] += np.sign(y - sx) * g * -.9; n = n @ R; n /= np.linalg.norm(n, axis=-1, keepdims=True)
    L = np.array([.55, -.62, -.56]); L /= np.linalg.norm(L); dif = np.clip(n @ L, 0, 1); h = L + np.array([0, 0, -1.]); h /= np.linalg.norm(h); sp = np.clip(n @ h, 0, 1) ** 26; rim = (1 - np.clip(-n[..., 2], 0, 1)) ** 3
    col = np.array([112, 54, 27.]) * (.16 + 1.15 * dif)[..., None] + sp[..., None] * np.array([255, 214, 168]) * .55 + rim[..., None] * np.array([190, 104, 44]) * .5; col *= (1 - .82 * g)[..., None]
    al = np.clip(disc * 40, 0, 1) * hit; return np.clip(col, 0, 255).astype(np.float32), al.astype(np.float32)
def beans(img, f, t0, seed, n=16, c=(540, 960), power=1., life=60, near=True):
    """Gerbe de grains projetés vers l'objectif à partir de l'image t0."""
    a = (f - t0) / FPS
    if a < 0 or a > life / FPS: return img
    r = np.random.default_rng(seed); P = []
    for k in range(n):
        th = r.uniform(0, 2 * np.pi); v = r.uniform(500, 1500) * power; z0, vz = r.uniform(1.0, 1.9), r.uniform(-1.4, .1) if near else r.uniform(-.2, .3)
        P.append((th, v, z0, vz, r.uniform(-3, 3, 3), r.uniform(-7, 7, 3), r.uniform(.75, 1.15), r.uniform(20, 200)))
    items = []
    for th, v, z0, vz, r0, w, sz, st0 in P:
        def pos(a):
            z = z0 + vz * a * .8; e = (1 - np.exp(-2.3 * a)) / 2.3; X = np.cos(th) * (v * e * 1.5 + st0); Y = np.sin(th) * (v * e * 1.7 + st0) - 240 * a + 900 * a * a; return c[0] + X / z, c[1] + Y / z, z
        x, y, z = pos(a)
        if z < .28: continue
        items.append((z, x, y, pos(a - .008), pos(a + .008), r0 + w * a, sz))
    for z, x, y, p0, p1, rv, sz in sorted(items, key=lambda i: -i[0]):
        s = .46 * sz / z; rad = BR * s
        if x < -rad * 1.6 or x > W + rad * 1.6 or y < -rad * 1.6 or y > H + rad * 1.6: continue
        col, al = bean(rv); al = al * clamp((z - .28) / .12)
        dof = abs(1 / z - .85) * 7; col = col * al[..., None]; k = int(2 * max(1, dof * 2)) + 4; pm = cv2.copyMakeBorder(np.dstack([col, al]), k, k, k, k, cv2.BORDER_CONSTANT, value=(0, 0, 0, 0)); half = (pm.shape[0] - 1) / 2
        q = max(3, int(2 * rad + 4 * dof + 12)); L = int(np.hypot(p1[0] - p0[0], p1[1] - p0[1])) + 1; size = q + L + 8; acc = 0
        x0, y0 = int(x - size / 2), int(y - size / 2); ns = 1 if L < 5 else 5
        for j in range(ns):
            g = 0 if ns == 1 else j / (ns - 1) - .5; cx, cy = x + (p1[0] - p0[0]) * g - x0, y + (p1[1] - p0[1]) * g - y0
            acc = acc + cv2.warpAffine(pm, np.float32([[s, 0, cx - half * s], [0, s, cy - half * s]]), (size, size), flags=cv2.INTER_AREA)
        acc = acc / ns
        if dof > .5: acc = cv2.GaussianBlur(acc, (0, 0), dof)
        X0, Y0, X1, Y1 = max(x0, 0), max(y0, 0), min(x0 + size, W), min(y0 + size, H)
        if X1 <= X0 or Y1 <= Y0: continue
        s_ = acc[Y0 - y0:Y1 - y0, X0 - x0:X1 - x0]; img[Y0:Y1, X0:X1] = img[Y0:Y1, X0:X1] * (1 - s_[..., 3:]) + s_[..., :3]
    return img

# ---------- lumière ----------
_r = np.random.default_rng(3)
NOISE = cv2.GaussianBlur(np.pad(_r.standard_normal((512, 512)).astype(np.float32), 0), (0, 0), 14, borderType=cv2.BORDER_WRAP if False else cv2.BORDER_REFLECT); NOISE = (NOISE - NOISE.min()) / np.ptp(NOISE)
def beam(f, x=1010, w=1.):
    """Rayon chaud venu du haut à droite, celui du visuel produit."""
    a = np.radians(128); dx, dy = XX[::4, ::4] - (W + 90), YY[::4, ::4] + 160; lo = dx * np.cos(a) + dy * np.sin(a); la = -dx * np.sin(a) + dy * np.cos(a)
    ang = la / np.maximum(lo + 260, 60); s = f * .004; b = np.exp(-(ang / (.17 * w)) ** 2) * (.72 + .28 * np.sin(ang * 34 + s * 3) * np.sin(ang * 13 - s * 2)) * np.exp(-np.clip(lo, 0, None) / 1500)
    return cv2.resize(np.clip(b, 0, None).astype(np.float32), (W, H), interpolation=cv2.INTER_LINEAR)
DUST = _r.uniform(0, 1, (70, 5))
def dust(img, f, b, amt=1.):
    g = np.zeros((H // 2, W // 2), np.float32)
    for x, y, s, p, v in DUST:
        X = (x * W + 26 * np.sin(f * .012 * (1 + v) + p * 6) + f * .35 * (v - .4)) % W; Y = (y * H - f * (.35 + .5 * v)) % H; r = 1.2 + 3.2 * s * s
        cv2.circle(g, (int(X * 4), int(Y * 4)), int(r * 4), float(.35 + .65 * p), -1, cv2.LINE_AA, 3)
    g = cv2.resize(cv2.GaussianBlur(g, (0, 0), 1.0), (W, H)); return img + (g * (b * 1.5 + .04) * 200 * amt)[..., None] * np.array([1, .80, .50], np.float32)

# ---------- plans ----------
def shotA(f):       # la main sur le rayon
    i = 14 + f; return warp(C22.at(i), pose((470, 840), (540, 900), 1.32 + .10 * out3(f / 30) + .0012 * f) @ st(S22, i))
def shotB(f):
    k = f - 30; i = 42 + k; return warp(C21.at(i), pose((650, 720), (540, 880), 1.62 - .10 * out3(k / 30), -2 + 1.5 * k / 30) @ st(S21, i))
def camC(f):
    k = f - 60; i = int(np.clip(88 + k, 88, 147)); LM = LH[i - 80]; S_ = st(S15, i); base = S_ @ LM; p = app(base, P0); z = 1.05 * np.exp(2.75 * (sm(k / 74) * .55 + .45 * in3(k / 60)) + .0014 * k)
    e = sm(k / 58); rot = 74 * in3(sm(k / 62)) ; c = lerp(p + (p - np.array([W / 2, H / 2])) * .05, np.array([540., 930.]), e)
    return i, S_, pose(p, c, z, rot), base, z
def shotC(f, scene=None):
    i, S_, Z, base, z = camC(f); p = F(warp(C15.at(i), Z @ S_)); M = Z @ base; v = seg(z, 1.5, 2.8)
    if v > 0:                                                               # calque net du logo dès que l'on s'approche
        p = lerp(p, cv2.GaussianBlur(p, (0, 0), 2 + 6 * v) * .35 + BURG.astype(np.float32) * .65, v * .9) ; m = logo_at(M)
        sh = shade(M); p = over(p, sh, m * v)
    gap = 26 * sm(seg(f, 103, 119)) + 1700 * in3(seg(f, 118.5, 134)) ** .8
    return p if scene is None or gap <= .3 else slit(p, scene, np.vstack([(M / M[2, 2])[:2], [0, 0, 1]]), gap)
BC = np.array([np.mean([app(CK @ np.c_[cv2.Rodrigues(CR[i])[0][:, :2], CT[i]], (x, y)) for x in (.4, ASP - .4) for y in (0, 1)], 0) for i in range(len(CR))]); BS = gsm(BC, 9)
def srcD(f): 
    if f < 118: return 180 + (f - 98) * .15
    return 183 + 43 * (1.62 * seg(f, 118, 150) - .62 * seg(f, 118, 150) ** 2) if f < 150 else 226 + (f - 150)
CAFE0 = np.array([261., 763.])      # logo du bac « Café » dans le plan large (images 290 à 314)
def camD(f):
    i = srcD(f); j = int(np.clip(round(i), 0, len(BC) - 1)); S_ = T(*(BS[j] - BC[j])); z = 1.075 + .05 * sm(seg(f, 118, 230)); base = pose((W / 2, H * .56), (W / 2 - 14, H * .56), z) @ S_
    k = in3(seg(f, 227, 240)); 
    if k > 0: t = app(base, CAFE0); base = pose(t, lerp(t, np.array([574., 596.]), k ** .7), np.exp(1.55 * k)) @ base
    return i, base, k
def shotD(f):
    i, base, k = camD(f); img = F(warp(C20.at(i), base)); p = .10 * seg(f, 122, 128) + .90 * out3(seg(f, 125, 158))
    img = floor_text(img, i, base, p if f > 121 else 0, 1 - seg(f, 236, 239)); return zblur(img, .16 * seg(f, 230, 240), (574, 596)) if k > .02 else img
GEO = np.load(f"{TRACK}/geo.npz"); D2 = np.diag([2, 2, 1.])
def simil(Hs, ext):      # homographies d'étiquette -> similitudes autour du logo, trous comblés, lissées
    o = []
    for h in Hs:
        if np.isnan(h[0, 0]): o.append([np.nan] * 4); continue
        M = D2 @ h @ np.linalg.inv(D2) @ ext; a, b = app(M, (440, 584)), app(M, (776, 584)); c = app(M, (608, 584)); d = b - a; o.append([*c, np.log(np.hypot(*d) / 336), np.arctan2(d[1], d[0])])
    o = np.array(o); g = ~np.isnan(o[:, 0]); g &= np.abs(o[:, 2] - np.nanmedian(o[:, 2])) < .12; x = np.arange(len(o)); o = np.stack([np.interp(x, x[g], o[g, k]) for k in range(4)], 1); return gsm(o, .8)
L16 = simil(np.load(f"{TRACK}/logo9016.npz")["H"], GEO["logo17_9016"]); L17 = simil(np.load(f"{TRACK}/logo9017.npz")["H"], np.eye(3)); L18 = simil(np.load(f"{TRACK}/logo9018.npz")["H"], GEO["logo17_9018"])
def pinned(clip, L, i, f):   # le logo reste épinglé à l'écran, le monde change autour
    x, y, s, r = L[i]; k = seg(f, 240, 345); z = 1.17 + .09 * k + .10 * (1 - out5(seg(f, 240, 256))); return warp(clip.at(i), pose((x, y), (574, 596), z / np.exp(s), 1.6 - 1.8 * k - np.degrees(r)))
def shotE(f): i = int(round(103 + (f - 240))); return pinned(C16, L16, i, f)
def shotF(f): i = int(round(130 + (f - 285))); return pinned(C17, L17, i, f)
def shotG(f): i = int(round(100 + (f - 315))); return pinned(C18, L18, i, f)
def srcH(f): return 208 + (f - 345) * 1.05 if f < 363 else 208 + 18.9 + lerp(0, 88, sm(seg(f, 363, 383)) * .8 + .2 * seg(f, 363, 383)) + max(0, f - 383) * .55
def shotH(f): i = srcH(f); e = sm(seg(f, 360, 388)); v = (srcH(f + .5) - srcH(f - .5)); return hblur(warp(H15.at(i), pose(lerp(np.array([700., 0]), np.array([600., 1010]), e), lerp(np.array([600., 0]), np.array([555., 850]), e), lerp(1.30, 1.22, e) + .0010 * (f - 345)) @ st(S15, i)), max(0, v - 1.15) * 15)
def shotI(f): i = 55 + (f - 420) * .95; return warp(C19.at(i), pose((540, 760), (540, 860), 1.12 + .0012 * (f - 420)) @ st(S19, i))
def shotJ(f): i = 64 + (f - 465); return warp(C22.at(i), pose((520, 860), (540, 900), 1.10 + .10 * (1 - out3(seg(f, 465, 477))) + .0010 * (f - 465)) @ st(S22, i))
def punch(f, a, z=.14): return 1 + z * (1 - out5(seg(f, a, a + 12)))
def shotK(f):
    if f < 525: i = 62 + (f - 510); return warp(C21.at(i), pose((560, 640), (540, 880), 1.9 * punch(f, 510), -4 + .06 * (f - 510)) @ st(S21, i))
    if f < 540: i = 380 + (f - 525); return warp(K20.at(i), pose((640, 950), (540, 960), 1.28 * punch(f, 525), 3))
    if f < 555: i = int(118 + (f - 540)); x, y, s, r = L18[i]; return warp(C18.at(i), pose((x + 6, y + 330), (540, 960), 1.52 * punch(f, 540) / np.exp(s), -np.degrees(r) - 3))
    i = int(134 + (f - 555)); x, y, s, r = L17[i]; return warp(C17.at(i), pose((x, y + 330), (540, 960), 1.75 * punch(f, 555) / np.exp(s), -np.degrees(r)))
# sachet tenu -> visuel
PK = np.load(f"{TRACK}/pack2.npz")["H"]; PKF = np.array([D2 @ h @ np.linalg.inv(D2) for h in PK[:66]]); QH = np.float32([[130, 80], [778, 84], [768, 1245], [130, 1252]]); PM = GEO["hero2pack40"]
PQ = np.array([[app(h @ PM, q) for q in QH] for h in PKF]).reshape(66, -1); PQ = gsm(PQ, 1.5).reshape(66, 4, 2)
HO = np.load(f"{A}/hero.npz"); HBG, HFG, HAL, HOFF = HO["bg"], HO["fg"], HO["a"], HO["off"]
def camM(f): k = f - 660; z = .955 + .040 * out3(k / 90) + .0004 * k + .035 * (1 - out5(k / 14)); return z, 10 * np.sin(k / 90 * 2.2) - 6
def heroM(f, par=0.): z, dx = camM(f); return pose((520, 700), (527 + dx * (1 + par), 1000), z * (1 - par * .0))
def shotL(f):
    k = f - 570; x = 58 * (k / 90); src = C23.flow(x); i0 = int(x); q = lerp(PQ[i0], PQ[min(i0 + 1, 65)], x - i0); tgt = np.array([app(heroM(660), p) for p in QH])
    e = sm(seg(f, 588, 657)); c0 = q.mean(0); nat = (q - c0) * (1.10 + .0012 * k) + lerp(c0, np.array([500., 1000.]), .35 + .2 * e)
    qd = lerp(nat, tgt, e); a = 16 * e * (1 - e) ; M = cv2.getPerspectiveTransform(np.float32(q), np.float32(qd)); img = F(warp(src, M, cv2.BORDER_REPLICATE))
    d = sm(seg(f, 603, 657))
    if d > 0:                                              # la lumière se resserre sur le sachet et la main, le décor s'éteint
        hand = np.float32([[[40, 1080], [150, 1090], [330, 1300], [440, 1560], [560, 1640], [420, 1919], [0, 1919], [0, 1180]]]) + np.float32(q.mean(0) - PQ[40].mean(0)); hp = cv2.perspectiveTransform(hand, M)[0]
        m = np.zeros((H // 4, W // 4), np.float32); cc = qd.mean(0); cv2.fillPoly(m, [np.int32(((qd - cc) * 1.03 + cc) / 4)], 1.); cv2.fillPoly(m, [np.int32(hp / 4)], 1.); m = cv2.resize(cv2.GaussianBlur(m, (0, 0), 9), (W, H))
        pool = np.exp(-(((XX - 480) / 620) ** 2 + ((YY - 960) / 860) ** 2) ** 1.5); bg = cv2.GaussianBlur(cv2.resize(img, (W // 4, H // 4), interpolation=cv2.INTER_AREA), (0, 0), 1 + 6 * d); lb = bg.mean(-1, keepdims=True); bg = lerp(bg, lb * np.array([1.12, .80, .55], np.float32), .75 * d)
        bg = cv2.resize(bg.astype(np.float32), (W, H)) * lerp(np.ones_like(pool), pool * .42, d)[..., None]
        k_ = lerp(np.ones(3), np.array([1.03, .94, .885]), d); pk = 255 * np.clip(img / 255, 0, 1) ** lerp(1., 1.30, d) * k_ * lerp(np.ones_like(pool), np.clip(pool * 1.15, 0, 1), d)[..., None]
        img = lerp(bg, pk.astype(np.float32), np.clip(m * 1.2, 0, 1)[..., None])
    return img
STEAM = None
def steam(f, cx, cy, h, w, amt):
    y0 = int(cy - h); u = (XX[y0:int(cy):2, ::2] - cx) / w; v = (cy - YY[y0:int(cy):2, ::2]) / h; o = np.zeros((H, W), np.float32)
    s = u + .42 * v * np.sin(v * 5.2 - f * .055) + .16 * np.sin(v * 11 - f * .09 + 1) * v; n = cv2.remap(NOISE, ((s * 90 + 200) % 511).astype(np.float32), ((v * 260 + f * 2.1) % 511).astype(np.float32), cv2.INTER_LINEAR)
    d = np.exp(-(s / (.10 + .30 * v)) ** 2) * np.clip(v * 7, 0, 1) * np.clip(1 - v, 0, 1) ** 1.4 * np.clip((n - .34) * 2.6, 0, 1); r = cv2.resize(d.astype(np.float32), (W, int(cy) - y0)); o[y0:int(cy)] = r; return o * amt
def shotM(f):
    k = f - 660; Mf = heroM(f) @ T(-HOFF[0], -HOFF[1]); z, dx = camM(f); Mb = pose((520, 1250), (527 + dx * .35, app(heroM(f), (520, 1250))[1]), z * .5 + .485) @ T(-HOFF[0], -HOFF[1])
    b = F(warp(HBG, Mb, interp=cv2.INTER_LINEAR)); a = warp(HAL, Mf, cv2.BORDER_CONSTANT, interp=cv2.INTER_AREA).astype(np.float32) / 255; fg = F(warp(HFG, Mf))
    bm = beam(f, w=1.5); b += (bm * 95 * out3(k / 20))[..., None] * np.array([1, .62, .28], np.float32)
    sw = lerp(-.4, 1.5, seg(f, 676, 716)); bd = np.exp(-(((XX - .42 * (YY - 960)) / W - sw) / .085) ** 2) * (1 if 676 < f < 716 else 0); fg = fg * (1 + .30 * bd)[..., None] + (bd * 22)[..., None]
    img = over(b, fg, a); c = app(heroM(f), (905, 1035)); img += (steam(f, c[0], c[1], 560, 120, .55))[..., None] * np.array([235, 205, 175], np.float32)
    return dust(img, f, bm, 1.)

# plaque de fin : le même logo, sur fond café
EZ = 900 / 1640.; EC = np.array([1078., 497.])        # cadrage final du logo + slogan
def plate(M, f, glow=0.):
    r = np.hypot((XX - 540) / 900, (YY - 760) / 1150); p = (COFFEE * .55)[None, None] + np.clip(1 - r, 0, 1)[..., None] ** 1.5 * np.array([62, 27, 13.]); p = p.astype(np.float32)
    sh = shade(M); it = cv2.INTER_AREA if M[0, 0] ** 2 + M[1, 0] ** 2 < 1 else cv2.INTER_LINEAR
    p = over(p, sh, logo_at(M)); t = seg(f, 793, 806)
    if t > 0:
        xs = np.arange(M_TAG.shape[1])[None].astype(np.float32); fr = lerp(TX0 - 50, TX1 + 80, sm(t) * .5 + t * .5); ts = 800 / (TX1 - TX0); p = put(p, (M_TAG * np.clip((fr - xs) / 60, 0, 1))[860:1230], 540 - (TX0 + TX1) / 2 * ts, 872, col=np.array([232, 176, 98.]), shadow=0, scale=ts)
    return p
def camEnd(f):
    e = sm(seg(f, 774, 800)); s = np.exp(lerp(np.log(6.6), np.log(EZ), e)); return pose(lerp(P0, EC, e), lerp(np.array([540., 930.]), np.array([540., 610.]), e), s, lerp(74., 0., sm(seg(f, 772, 797))))
MEMO = {}
def memo(fn, f):
    k = (fn.__name__, int(round(f)))
    if k not in MEMO: MEMO.clear(); MEMO[k] = fn(int(round(f)))
    return MEMO[k]
def shotEnd(f):
    M = camEnd(f); p = plate(M, f); gap = 1500 * (1 - sm(seg(f, 744, 770)) ** .8) + 0
    if gap > .5: return slit(p, memo(shotM, f), M, gap)
    k = seg(f, 770, 776); p *= 1 + .14 * (1 - k) * (f < 777)
    if f > 802:
        a = out3(seg(f, 804, 818)); m, b = label("À la Foire de Dakar", "jost-600", 84, 0); p = put(p, m, 540 - m.shape[1] / 2, 1190 - b + 26 * (1 - a), a=a, blur=7 * (1 - a), shadow=0)
        ln = out5(seg(f, 800, 822)); w = 330 * ln; p[1078:1081, int(540 - w):int(540 + w)] = np.array([196, 132, 62.])
        t = out3(seg(f, 826, 840)); m, b = label("77 276 53 52", "jost-700", 112, 2); wd = m.shape[1] - 60; p = put(p, m, 540 - m.shape[1] / 2, 1392 - b + 26 * (1 - t), col=np.array([255, 206, 118.]), a=t, blur=7 * (1 - t), shadow=0)
        if t > .02:
            box = Image.new("L", (W * 2, 420)); hw = wd / 2 + 54; ImageDraw.Draw(box).rounded_rectangle([(540 - hw) * 2, 40, (540 + hw) * 2, 380], 36, outline=255, width=6); bx = cv2.resize(np.asarray(box, np.float32) / 255, (W, 210), interpolation=cv2.INTER_AREA)
            rv = np.clip((lerp(-60, W + 60, out3(seg(f, 828, 846))) - XX[:210]) / 60, 0, 1); p[1246:1456] = over(p[1246:1456], np.array([196, 132, 62.], np.float32), bx * rv)
    b = beam(f, w=1.3); g = seg(f, 780, 815); hit = np.exp(-max(0, f - 840) / 14) * (f >= 839)
    p = p + (b * (26 * g + 46 * hit))[..., None] * np.array([1, .60, .26], np.float32); return dust(p, f, b * g, .8 * g)

# ---------- montage ----------
def strips(a, b, f, t0, d=13):   # trois rayons d'étagère glissent en sens contraires
    cuts = [0, 760, 1290, H]; o = a.copy()
    for r, lag in enumerate((0, 3, 1.5)):
        p = out5(seg(f, t0 + lag, t0 + lag + d)); q = out5(seg(f + .5, t0 + lag, t0 + lag + d)) - out5(seg(f - .5, t0 + lag, t0 + lag + d)); sg = 1 if r % 2 == 0 else -1; x = int(round(sg * W * (1 - p))); y0, y1 = cuts[r], cuts[r + 1]
        s = np.concatenate([a[y0:y1], b[y0:y1]] if sg > 0 else [b[y0:y1], a[y0:y1]], 1); s = s[:, W - x:2 * W - x] if sg > 0 else s[:, -x:W - x]; o[y0:y1] = hblur(s, q * W * .5)
    return o
def whip(a, b, f, t0, t1):
    p = sm(seg(f, t0, t1)); v = (sm(seg(f + .5, t0, t1)) - sm(seg(f - .5, t0, t1))) * W; x = int(round(p * W)); return hblur(np.concatenate([a, b], 1)[:, x:x + W], v * .6)
def scene(f):
    if f < 30: return F(shotA(f))
    if f < 60: return F(shotB(f))
    if f < 98: return F(shotC(f))
    if f < 135: return shotC(f, memo(shotD, f))
    if f < 240: return shotD(f)
    if f < 285: return F(shotE(f))
    if f < 315: return F(shotF(f))
    if f < 340: return F(shotG(f))
    if f < 351: return F(whip(shotG(f), shotH(max(f, 345)), f, 340, 351))
    if f < 414: return F(shotH(f))
    if f < 431: return F(strips(shotH(f), shotI(max(f, 420)), f, 413))
    if f < 465: return F(shotI(f))
    if f < 510: return F(shotJ(f))
    if f < 570: return F(shotK(f))
    if f < 660: return shotL(f)
    if f < 744: return shotM(f)
    return shotEnd(f)
#        flou d'obturateur (échantillons) là où ça bouge vite
def samples(f): return 15 if 775 <= f < 799 else 9 if 84 <= f < 135 or 745 <= f < 775 else 6 if 228 <= f < 240 else 3 if 240 <= f < 246 or 660 <= f < 668 else 1
CUTS = {30: .10, 60: .08, 120: .16, 285: .09, 315: .09, 465: .08, 510: .11, 525: .11, 540: .11, 555: .11, 570: .10, 660: .42}
GR = [cv2.GaussianBlur(np.random.default_rng(50 + k).standard_normal((H, W)).astype(np.float32), (0, 0), .7) * 1.9 for k in range(6)]
VIG = 1 - .46 * np.clip(np.hypot((XX - W / 2) / (W * .80), (YY - H * .48) / (H * .66)) - .42, 0, 1) ** 1.4
def finish(img, f):
    ex = 1.; [ex := ex + a * np.exp(-(f - c) / 4.5) for c, a in CUTS.items() if 0 <= f - c < 24]; img = img * ex if ex > 1.002 else img
    end = f >= 660
    if not end: b = beam(f, w=1.25); img = img + (b * 24)[..., None] * np.array([1, .66, .34], np.float32)
    q = cv2.resize(img, (W // 4, H // 4), interpolation=cv2.INTER_AREA); hi = np.clip(q - 212, 0, 60); g = cv2.GaussianBlur(hi, (0, 0), 6) * .30 + cv2.GaussianBlur(hi, (0, 0), 26) * .34
    img = img + cv2.resize(g, (W, H)) * np.array([1.12, .80, .52], np.float32); img = img * (VIG if f < 744 else VIG ** .6)[..., None]
    if f < 4: img = img * out3((f + 2) / 6)
    lum = img.mean(-1) / 255; n = GR[f % 6] * (1 if f % 2 else -1); img = img + (n * (3.4 - 2.0 * np.clip(lum, 0, 1)))[..., None]
    return np.clip(img + .5, 0, 255).astype(np.uint8)
def frame(f):
    n = samples(f); acc = 0
    for k in range(n): acc = acc + scene(f + (0 if n == 1 else (k / (n - 1) - .5) * .55))
    img = (acc / n).astype(np.float32)
    img = beans(img, f, 119, 11, 18, (540, 930), 1.0, 40); img = beans(img, f, 660, 23, 20, (520, 1000), 1.05, 56)
    img = counter(img, f); img = tagline(img, f); return sign(finish(img, f), f)
def sign(img, f):          # mention d'ouverture et carton « réalisée par » (SIGNATURE=0 : version sans signature)
    if 60 <= f < 886 or os.environ.get("SIGNATURE") == "0": return img
    sys.modules.setdefault("film", sys.modules[__name__]); import signature; return signature.badge(img, f) if f < 60 else signature.card(img, f)
if __name__ == "__main__":
    if sys.argv[1] == "stills":
        fs = [int(x) for x in sys.argv[3].split(",")]; s = float(sys.argv[4]) if len(sys.argv) > 4 else .3
        row = [cv2.putText(cv2.resize(frame(f), None, fx=s, fy=s, interpolation=cv2.INTER_AREA).copy(), str(f), (8, 24), 0, .7, (255, 255, 0), 2) for f in fs]; cv2.imwrite(sys.argv[2], np.hstack(row)[..., ::-1])
    else:                       # film.py part <a> <b> <sortie>
        a, b, o = int(sys.argv[2]), int(sys.argv[3]), sys.argv[4]
        p = subprocess.Popen(["ffmpeg", "-v", "error", "-y", "-f", "rawvideo", "-pix_fmt", "rgb24", "-s", f"{W}x{H}", "-r", str(FPS), "-i", "-", "-c:v", "libx264rgb", "-qp", "0", "-preset", "ultrafast", "-threads", "1", o], stdin=subprocess.PIPE)
        for f in range(a, b): p.stdin.write(frame(f).tobytes())
        p.stdin.close(); p.wait()
