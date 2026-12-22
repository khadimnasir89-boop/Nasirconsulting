"""Pose caméra par image à partir du plan du comptoir (homographies) : focale + proportions du comptoir."""
import numpy as np, cv2
from scipy.optimize import minimize
from common import TRACK
d = np.load(f"{TRACK}/stand.npz"); H = d["H"]; SC = .5
A = np.diag([1/SC, 1/SC, 1.]); Hf = np.array([A @ h for h in H])   # ref demi-résolution -> image pleine
# coins du comptoir imprimé dans l'image de réf (pleine résolution), relevés à l'oeil
TL, TR, BR, BL = map(np.array, ([18., 872.], [997., 837.], [987., 1218.], [62., 1254.]))
def corners(i, u):   # u : décalage du coin bas-gauche, caché derrière le poteau, le long du bord bas
    C = np.array([TL, TR, BR, BL + u * (BL - BR)]) * SC
    q = (H[i] @ np.c_[C, np.ones(4)].T).T; return q[:, :2] / q[:, 2:] / SC
idx = range(0, len(H), 7)
def err(p):
    f, asp, u = np.exp(p[0]), np.exp(p[1]), p[2]; K = np.array([[f, 0, 540], [0, f, 960], [0, 0, 1.]])
    obj = np.float32([[0, 0], [asp, 0], [asp, 1], [0, 1]]); e = 0
    for q in (corners(i, u) for i in idx):
        M = cv2.getPerspectiveTransform(obj, np.float32(q)); B = np.linalg.inv(K) @ M; B /= np.linalg.norm(B[:, 0])
        e += (B[:, 0] @ B[:, 1] / np.linalg.norm(B[:, 1]))**2 + np.log(np.linalg.norm(B[:, 1]))**2
    return e / len(idx)
r = min((minimize(err, [np.log(f), np.log(a), 0.], method="Nelder-Mead") for f in (1300, 1700) for a in (2.2, 3)), key=lambda r: r.fun)
f, asp, u = np.exp(r.x[0]), np.exp(r.x[1]), r.x[2]; print("focale %.0f px, proportions %.2f, u %.3f, résidu %.2e" % (f, asp, u, r.fun))
K = np.array([[f, 0, 540], [0, f, 960], [0, 0, 1.]])
R, T = [], []
for i in range(len(H)):
    obj = np.float32([[0, 0, 0], [asp, 0, 0], [asp, 1, 0], [0, 1, 0]])
    ok, rv, tv = cv2.solvePnP(obj, np.float32(corners(i, u)), K, None, flags=cv2.SOLVEPNP_IPPE)
    R.append(rv.ravel()); T.append(tv.ravel())
R, T = np.array(R), np.array(T); np.savez(f"{TRACK}/cam.npz", K=K, asp=asp, R=R, T=T)
print("saut max rotation (deg)", np.degrees(np.abs(np.diff(R, axis=0)).max()), "translation", np.abs(np.diff(T, axis=0)).max())
