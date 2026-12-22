"""Logo vectorisé depuis le visuel fourni + demi-grain (fente) + polices."""
import cv2, numpy as np, glob, os
from fontTools.ttLib import TTFont
from common import WORK
OUT = f"{WORK}/assets"; os.makedirs(OUT, exist_ok=True)
im = cv2.imread("/root/.claude/uploads/6431b683-f9aa-5f30-b42c-fc8e8e70ba2f/757d5d93-image.png").astype(np.float32)
L = im[355:560, 225:680].max(axis=2)
bg = cv2.GaussianBlur(cv2.dilate(L, np.ones((41, 41))), (0, 0), 15)
a = L / bg; k = 6
a = cv2.resize(a, None, fx=k, fy=k, interpolation=cv2.INTER_CUBIC); a = cv2.GaussianBlur(a, (0, 0), k * .55)
m = np.clip((.60 - a) / .05 + .5, 0, 1)
n, lab, st, ce = cv2.connectedComponentsWithStats((m > .5).astype(np.uint8))
keep = np.zeros_like(m); parts = []
for i in range(1, n):
    if st[i, 4] > 500: keep[cv2.dilate((lab == i).astype(np.uint8), np.ones((7, 7))) > 0] = 1; parts.append((int(st[i, 4]), *map(int, st[i, :4]), *np.round(ce[i]).astype(int)))
m *= keep; print(m.shape); [print(p) for p in sorted(parts, reverse=True)]
cv2.imwrite(f"{OUT}/logo.png", (m * 255).astype(np.uint8))
for fam, w in [("montserrat", 500), ("montserrat", 600), ("montserrat", 700), ("montserrat", 800), ("montserrat", 900), ("jost", 500), ("jost", 600), ("jost", 700), ("jost", 800), ("jost", 900), ("outfit", 600), ("outfit", 700), ("great-vibes", 400), ("alex-brush", 400), ("anton", 400)]:
    f = glob.glob(f"{WORK}/fonts/{fam}/package/files/{fam}-latin-{w}-normal.woff2")
    if f: t = TTFont(f[0]); t.flavor = None; t.save(f"{OUT}/{fam}-{w}.ttf")
print(sorted(os.listdir(OUT)))
