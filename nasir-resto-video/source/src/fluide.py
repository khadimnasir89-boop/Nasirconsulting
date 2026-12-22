# Régularité du mouvement : écart entre images voisines comparé à la tendance locale. fluide.py DOSSIER debut fin nom
import cv2, sys, numpy as np
D, a, z, n = sys.argv[1], int(sys.argv[2]), int(sys.argv[3]), sys.argv[4]
g = lambda f: cv2.resize(cv2.imread(f'{D}/{f:05d}.png'), (270, 480), interpolation=cv2.INTER_AREA).astype(float).mean(-1)
p = g(a); d = []
for f in range(a+1, z): q = g(f); d.append(np.abs(q-p).mean()); p = q
d = np.array(d); r = d/np.convolve(np.pad(d, 2, mode='edge'), np.ones(5)/5, 'valid'); i = np.argsort(-np.abs(r-1))[:4]
print(n, 'moy %.2f' % d.mean(), 'pire', [(int(a+1+k), round(float(r[k]), 2)) for k in i], flush=True)
