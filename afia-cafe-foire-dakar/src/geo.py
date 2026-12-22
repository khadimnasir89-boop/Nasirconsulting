"""Géométrie des raccords : logo commun aux trois étiquettes, sachet tenu -> visuel produit."""
import cv2, numpy as np
from common import read, TRACK, WORK
sift = cv2.SIFT_create(6000, contrastThreshold=.02); m = cv2.BFMatcher()
G = lambda c, i: cv2.cvtColor(next(read(c, i, 1)), cv2.COLOR_RGB2GRAY)
def pts(a, ma, b, mb, r=.78):
    ka, da = sift.detectAndCompute(a, ma); kb, db = sift.detectAndCompute(b, mb)
    g = [x for x, y in m.knnMatch(da, db, k=2) if x.distance < r * y.distance]
    return np.float32([ka[q.queryIdx].pt for q in g]), np.float32([kb[q.trainIdx].pt for q in g])
def box(s, x0, y0, x1, y1): k = np.zeros(s, np.uint8); k[y0:y1, x0:x1] = 255; return k
out = {}
A = G("9017", 60)
for c, fr, bx in (("9016", 150, (380, 680, 800, 900)), ("9018", 180, (340, 560, 800, 760))):
    B = G(c, fr); a, b = pts(A, box(A.shape, 380, 470, 830, 700), B, box(B.shape, *bx))
    M, i = cv2.estimateAffinePartial2D(a, b, method=cv2.RANSAC, ransacReprojThreshold=4)
    print(c, len(a), int(i.sum()), "échelle %.3f rot %.2f" % (np.hypot(M[0, 0], M[1, 0]), np.degrees(np.arctan2(M[1, 0], M[0, 0]))), "centre", (M @ [608, 584, 1]).round())
    out["logo17_" + c] = np.vstack([M, [0, 0, 1]])
hero = cv2.imread("/root/.claude/uploads/6431b683-f9aa-5f30-b42c-fc8e8e70ba2f/757d5d93-image.png"); hg = cv2.cvtColor(hero, cv2.COLOR_BGR2GRAY)
acc = []
p2 = np.load(f"{TRACK}/pack2.npz")["H"]; D = np.diag([2, 2, 1.]); full = lambda h: D @ h @ np.linalg.inv(D)
for fr in (4, 16, 28, 40, 46, 52, 58):    # cumule les correspondances de plusieurs images, ramenées à l'image 40
    B = G("9023", fr); q = full(p2[fr])
    poly = cv2.perspectiveTransform(np.float32([[[90, 650], [520, 690], [725, 1470], [340, 1570]]]), q.astype(np.float32))
    mb = np.zeros_like(B); cv2.fillPoly(mb, [np.int32(poly)], 255)
    a, b = pts(hg, box(hg.shape, 130, 80, 775, 1240), B, mb, .82)
    b = cv2.perspectiveTransform(b[None], np.linalg.inv(q))[0]; acc.append((a, b)); print(fr, len(a))
a = np.concatenate([x[0] for x in acc]); b = np.concatenate([x[1] for x in acc])
M, i = cv2.findHomography(a, b, cv2.USAC_MAGSAC, 6.0, maxIters=20000, confidence=.9999); print("visuel->sachet : inliers", int(i.sum()), "/", len(a))
# le sachet réel est vu de biais : points relevés (visuel, aperçu redressé, échelle .6) puis ajustement global
man = np.float32([[232, 47, 150, 55], [318, 203, 213, 205], [141, 275, 95, 270], [400, 258, 297, 258], [162, 404, 155, 412], [383, 404, 320, 415],
                  [230, 330, 172, 325], [328, 318, 252, 320], [210, 600, 212, 610], [330, 725, 290, 730], [462, 660, 385, 640], [90, 740, 90, 720]]) / .6
mb = cv2.perspectiveTransform(man[None, :, 2:].copy(), M.astype(np.float32))[0]
M2, _ = cv2.findHomography(man[:, :2].copy(), mb, 0)
e = np.linalg.norm(cv2.perspectiveTransform(a[None], M2)[0] - b, axis=1); ok = e < 30
rep = np.repeat(np.arange(len(man)), 12); M, _ = cv2.findHomography(np.concatenate([a[ok], man[rep, :2]]), np.concatenate([b[ok], mb[rep]]), 0)
e = np.linalg.norm(cv2.perspectiveTransform(a[ok][None], M)[0] - b[ok], axis=1); print("ajustement global", ok.sum(), "résidu médian px", np.median(e))
out["hero2pack40"] = M; np.savez(f"{TRACK}/geo.npz", **out)
f = next(read("9023", 40, 1)); w = cv2.warpPerspective(f, M, (1122, 1402), flags=cv2.INTER_LINEAR | cv2.WARP_INVERSE_MAP)
cv2.imwrite(f"{WORK}/sheets/packmatch.jpg", cv2.resize(np.hstack([hero, w[..., ::-1], cv2.addWeighted(hero, .5, w[..., ::-1], .5, 0)]), None, fx=.6, fy=.6))
