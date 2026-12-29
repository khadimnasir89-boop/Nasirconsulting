"""ecarts entre images voisines d'un plan : reperer un saut, une image noire ou figee"""
import sys, cv2, numpy as np
p, n = sys.argv[1], int(sys.argv[2]); a = None; D = []
for i in range(n):
    im = cv2.imread(f'out/final/{p}{i:04d}.png'); 
    if im is None: D.append(np.nan); a = None; continue
    im = cv2.resize(im, (270, 480), interpolation=cv2.INTER_AREA).astype('f4'); D.append(np.nan if a is None else np.abs(im - a).mean()); a = im
D = np.array(D); m = np.nanmedian(D); print(p, 'mediane', round(float(m), 2), 'max', round(float(np.nanmax(D)), 2), 'a', int(np.nanargmax(D)), '| fige :', [int(k) for k in np.where(D < .02)[0]]); r = D[1:] / np.maximum(D[:-1], .05); print('  sauts isoles :', [(int(k + 1), round(float(D[k + 1]), 1)) for k in range(1, len(r) - 1) if D[k + 1] > 2.2 * max(D[k], D[k + 2]) and D[k + 1] > 1.5]); print('  courbe', ' '.join(f'{x:.0f}' for x in D[::4]))
