"""Logo HD : super-résolution du logo imprimé sur le comptoir (rush 9015), redressé par la géométrie du comptoir."""
import cv2, numpy as np
from common import read, WORK, TRACK
PX = 3000; X0, Y0, CW, CH = -.02, .0, 2300, 1230    # fenêtre du plan (unités : hauteur du comptoir = 1)
cam = np.load(f"{TRACK}/cam.npz"); K = cam["K"]; Rm = cv2.Rodrigues(cam["R"][200])[0]; t = cam["T"][200]
plane = K @ np.c_[Rm[:, 0], Rm[:, 1], t]           # plan -> image de réf 9020/200
cv = np.array([[1/PX, 0, X0], [0, 1/PX, Y0], [0, 0, 1]])
g0 = cv2.cvtColor(next(read("9020", 200, 1)), cv2.COLOR_RGB2GRAY); mk = np.zeros_like(g0); mk[830:1260, 0:480] = 255
sift = cv2.SIFT_create(4000); m = cv2.BFMatcher()
def hom(k0, d0, k1, d1, th, r=.75):
    gd = [a for a, b in m.knnMatch(d0, d1, k=2) if a.distance < r * b.distance]
    h, i = cv2.findHomography(np.float32([k0[q.queryIdx].pt for q in gd]), np.float32([k1[q.trainIdx].pt for q in gd]), cv2.USAC_MAGSAC, th); return h, int(i.sum())
S, N = 90, 48; fr = [f.copy() for f in read("9015", S, N)]; ref = N // 2
kd = {}
for i in range(0, N, 2):
    g = cv2.cvtColor(fr[i], cv2.COLOR_RGB2GRAY); mm = np.zeros_like(g); mm[430:1100, 190:] = 255; kd[i] = sift.detectAndCompute(g, mm)
h0, n0 = hom(*sift.detectAndCompute(g0, mk), *kd[ref], 2.0); print("9020->9015 inliers", n0)
acc = 0
for i in kd:
    h, _ = hom(*kd[ref], *kd[i], 1.0, .7) if i != ref else (np.eye(3), 0)
    acc = acc + cv2.warpPerspective(fr[i].astype(np.float32), h @ h0 @ plane @ cv, (CW, CH), flags=cv2.INTER_CUBIC | cv2.WARP_INVERSE_MAP)
im = acc / len(kd); v = im[..., 1]
lo = cv2.GaussianBlur(cv2.erode(v, np.ones((41, 41))), (0, 0), 25); hi = 225.
a = cv2.GaussianBlur((v - lo) / (hi - lo), (0, 0), 2.5); mask = np.clip((a - .5) / .08 + .5, 0, 1)
nl, lab, st, _ = cv2.connectedComponentsWithStats((mask > .4).astype(np.uint8))
for i in range(1, nl): print(i, st[i].tolist()) if st[i, 4] > 300 else None
Hs = []
for f in read("9015", 80, 70):      # calque vectoriel -> chaque image du plan d'ouverture
    g = cv2.cvtColor(f, cv2.COLOR_RGB2GRAY); mm = np.zeros_like(g); mm[430:1100, 190:] = 255
    h, _ = hom(*kd[ref], *sift.detectAndCompute(g, mm), 1.0, .7); Hs.append(h @ h0 @ plane @ cv)
np.save(f"{TRACK}/logoH.npy", np.array(Hs))
np.savez(f"{WORK}/assets/logo_parts.npz", mask=mask.astype(np.float32), lab=lab, st=st)
prev = np.vstack([v, 255 - mask * 255]); cv2.imwrite(f"{WORK}/sheets/logo_hd.png", cv2.resize(prev, None, fx=.55, fy=.55, interpolation=cv2.INTER_AREA).astype(np.uint8))
