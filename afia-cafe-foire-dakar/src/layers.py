"""Plans du visuel produit : sujet détouré, décor reconstruit, toile prolongée en 9:16."""
import cv2, numpy as np
from common import WORK
im = cv2.imread("/root/.claude/uploads/6431b683-f9aa-5f30-b42c-fc8e8e70ba2f/757d5d93-image.png")[..., ::-1].copy(); h, w = im.shape[:2]
poly = np.int32([[128, 118], [136, 92], [160, 76], [740, 80], [770, 92], [781, 122], [781, 170], [776, 700], [764, 1200], [1000, 1010], [1080, 1050], [1100, 1110], [1060, 1170], [1096, 1225], [1040, 1280], [900, 1302], [760, 1275], [720, 1250], [150, 1256], [132, 1240], [116, 1190], [118, 500]])
gc = np.full((h, w), cv2.GC_BGD, np.uint8)
sub = np.zeros((h, w), np.uint8); cv2.fillPoly(sub, [np.int32([[128, 118], [136, 92], [160, 76], [740, 80], [770, 92], [781, 122], [778, 700], [768, 1240], [720, 1252], [150, 1256], [132, 1240], [116, 1190], [118, 500]])], 1)
cup = np.zeros((h, w), np.uint8); cv2.fillPoly(cup, [np.int32([[778, 1030], [830, 1010], [900, 1005], [1000, 1015], [1026, 1050], [1060, 1062], [1104, 1090], [1098, 1160], [1050, 1200], [1100, 1228], [1080, 1262], [980, 1296], [900, 1304], [800, 1290], [730, 1262], [714, 1230], [760, 1195], [806, 1190]])], 1)
u = cv2.dilate(sub | cup, np.ones((9, 9))); gc[u > 0] = cv2.GC_PR_FGD; gc[cv2.erode(sub, np.ones((25, 25))) > 0] = cv2.GC_FGD; gc[cv2.erode(cup, np.ones((41, 41))) > 0] = cv2.GC_FGD
cv2.grabCut(im[..., ::-1].copy(), gc, None, np.zeros((1, 65)), np.zeros((1, 65)), 4, cv2.GC_INIT_WITH_MASK)
m = ((gc == 1) | (gc == 3)).astype(np.uint8); m |= cv2.erode(sub, np.ones((5, 5)))
m = cv2.morphologyEx(m, cv2.MORPH_OPEN, np.ones((5, 5))); m = cv2.morphologyEx(m, cv2.MORPH_CLOSE, np.ones((7, 7)))
n, lab, st, _ = cv2.connectedComponentsWithStats(m); m = (lab == 1 + np.argmax(st[1:, 4])).astype(np.uint8)
a = np.clip(cv2.GaussianBlur(cv2.erode(m, np.ones((3, 3))).astype(np.float32), (0, 0), 1.3), 0, 1)
bg = cv2.inpaint(cv2.resize(im, None, fx=.25, fy=.25, interpolation=cv2.INTER_AREA), cv2.resize(cv2.dilate(m, np.ones((21, 21))), (w // 4, h // 4), interpolation=cv2.INTER_NEAREST), 9, cv2.INPAINT_TELEA)
bg = cv2.resize(cv2.GaussianBlur(bg, (0, 0), 1.5), (w, h), interpolation=cv2.INTER_CUBIC); mm = cv2.GaussianBlur(cv2.dilate(m, np.ones((9, 9))).astype(np.float32), (0, 0), 3)[..., None]
bg = im * (1 - mm) + bg * mm
T, B, X = 520, 420, 90        # marges
def extend(img, alpha=False):
    img = img.astype(np.float32)
    if alpha: return cv2.copyMakeBorder(img, T, B, X, X, cv2.BORDER_CONSTANT, value=0)
    e = cv2.copyMakeBorder(cv2.copyMakeBorder(img, 0, 0, X, X, cv2.BORDER_REFLECT_101), T, B, 0, 0, cv2.BORDER_REFLECT_101); row = cv2.GaussianBlur(e[T:T + 24].mean(0)[None], (0, 0), 14, borderType=cv2.BORDER_REPLICATE)[0]; W2 = e.shape[1]
    for k in range(1, T + 1):        # le rayon de lumière se prolonge dans son axe
        xs = np.clip(np.arange(W2) - k * .80, 0, W2 - 1).astype(np.float32); r = np.stack([np.interp(xs, np.arange(W2), row[:, c]) for c in range(3)], 1); e[T - k] = r * (1 - .45 * min(1, k / T))
    blend = np.clip(np.arange(60) / 60, 0, 1)[:, None, None]; top = e[T:T + 60].copy(); e[T:T + 60] = top * blend + (row[None] * (1 - blend))
    bl = cv2.GaussianBlur(e, (0, 0), 16); y = np.arange(e.shape[0])[:, None, None]; s = np.clip((y - (T + h - 150)) / 220., 0, 1); e = e * (1 - s) + bl * s; e *= 1 - .75 * np.clip((y - (T + h - 60)) / 330., 0, 1)
    return e
np.savez(f"{WORK}/assets/hero.npz", bg=extend(bg).astype(np.uint8), fg=cv2.copyMakeBorder(im, T, B, X, X, cv2.BORDER_REPLICATE), a=(extend(a, True) * 255).astype(np.uint8), off=np.array([X, T]))
d = np.load(f"{WORK}/assets/hero.npz"); al = d["a"][..., None] / 255.; cp = d["bg"] * (1 - al) + d["fg"] * al
cv2.imwrite(f"{WORK}/sheets/hero_layers.jpg", cv2.resize(np.hstack([d["bg"], np.repeat(d["a"][..., None], 3, 2), cp.astype(np.uint8)])[..., ::-1], None, fx=.42, fy=.42, interpolation=cv2.INTER_AREA))
