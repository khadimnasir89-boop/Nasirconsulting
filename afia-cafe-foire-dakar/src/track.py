"""Suivi de mouvement : homographies vers une référence + trajectoire de stabilisation."""
import sys, cv2, numpy as np
from common import read, TRACK, W, H
cv2.setNumThreads(1)
SC = .5
def gray(f): return cv2.cvtColor(f, cv2.COLOR_RGB2GRAY)
S2 = np.diag([1/SC, 1/SC, 1.])

def to_ref(clip, ref_gray, mask, out, chain=False, minin=25):
    """Homographie pleine résolution ref->image pour chaque image du clip (NaN si échec)."""
    sift = cv2.SIFT_create(4000); m = cv2.BFMatcher()
    k0, d0 = sift.detectAndCompute(ref_gray, mask)
    Hs, inl = [], []
    for f in read(clip, scale=SC):
        k, d = sift.detectAndCompute(gray(f), None)
        good = [a for a, b in m.knnMatch(d0, d, k=2) if a.distance < .75 * b.distance]
        M = None; n = 0
        if len(good) > minin:
            a = np.float32([k0[g.queryIdx].pt for g in good]); b = np.float32([k[g.trainIdx].pt for g in good])
            M, i = cv2.findHomography(a, b, cv2.USAC_MAGSAC, 2.0, maxIters=5000, confidence=.999)
            n = int(i.sum()) if i is not None else 0
        Hs.append(M if M is not None and n >= minin else np.full((3, 3), np.nan)); inl.append(n)
    Hs = np.array(Hs)
    np.savez(f"{TRACK}/{out}.npz", H=Hs, inl=inl)
    print(out, len(Hs), "fail", int(np.isnan(Hs[:, 0, 0]).sum()), "inliers min/med", min(inl), int(np.median(inl)))

def path(clip):
    """Similitude image à image (dx, dy, log-échelle, angle) pour lisser la caméra."""
    prev = None; out = [[0, 0, 0, 0]]
    for f in read(clip, scale=SC):
        g = gray(f)
        if prev is not None:
            p = cv2.goodFeaturesToTrack(prev, 600, .01, 12)
            q, st, _ = cv2.calcOpticalFlowPyrLK(prev, g, p, None, winSize=(25, 25), maxLevel=4)
            ok = st[:, 0] == 1
            M, _ = cv2.estimateAffinePartial2D(p[ok], q[ok], method=cv2.RANSAC, ransacReprojThreshold=1.5)
            c = np.array([W * SC / 2, H * SC / 2]); d = M[:, :2] @ c + M[:, 2] - c
            out.append([d[0] / SC, d[1] / SC, np.log(np.hypot(M[0, 0], M[1, 0])), np.arctan2(M[1, 0], M[0, 0])])
        prev = g
    np.save(f"{TRACK}/path_{clip}.npy", np.array(out)); print("path", clip, len(out))

def frame(clip, i): return gray(next(read(clip, i, 1, SC)))

job = sys.argv[1]
if job == "stand":      # comptoir du plan large 9020
    r = frame("9020", 200); mk = np.zeros_like(r); mk[405:720, 0:] = 255
    to_ref("9020", r, mk, "stand")
elif job.startswith("logo"):   # étiquettes 9016/9017/9018 -> référence dans le même clip
    c = job[4:]; fr = {"9016": 150, "9017": 60, "9018": 180}[c]
    r = frame(c, fr); mk = np.zeros_like(r); y0, y1, x0, x1 = {"9016": (340, 660, 110, 480), "9017": (225, 620, 130, 440), "9018": (300, 660, 100, 460)}[c]
    mk[y0:y1, x0:x1] = 255; to_ref(c, r, mk, "logo" + c)
elif job == "pack":     # visuel produit fourni -> sachet tenu en main (9023)
    im = cv2.imread("/root/.claude/uploads/6431b683-f9aa-5f30-b42c-fc8e8e70ba2f/757d5d93-image.png")
    g = cv2.cvtColor(im, cv2.COLOR_BGR2GRAY); g = cv2.resize(g, None, fx=SC, fy=SC, interpolation=cv2.INTER_AREA)
    mk = np.zeros_like(g); mk[60:620, 70:385] = 255; to_ref("9023", g, mk, "pack", minin=12)
elif job == "pack2":    # sachet tenu : référence dans le clip (plus robuste)
    r = frame("9023", 40); mk = np.zeros_like(r)
    cv2.fillPoly(mk, [np.int32([(45, 330), (262, 350), (370, 735), (225, 780)])], 255); cv2.imwrite(f"{TRACK}/packref.png", r)
    to_ref("9023", r, mk, "pack2", minin=20)
elif job == "path": 
    for c in sys.argv[2:]: path(c)
