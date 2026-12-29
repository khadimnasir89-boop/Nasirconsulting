"""python rendu.py <plan> <images : 0,12,30 ou 0-90[:pas]> <largeur> <sous-images> <dossier>"""
import sys, time, os, cv2, numpy as np
from plans import *
def liste(s):
    L = []
    for q in s.split(','):
        if '-' in q[1:]: a, b = q.split(':')[0].split('-'); L += range(int(a), int(b), int(q.split(':')[1]) if ':' in q else 1)
        else: L.append(int(q))
    return L
if __name__ == '__main__':
    p, L, W, N, d = sys.argv[1], liste(sys.argv[2]), int(sys.argv[3]), int(sys.argv[4]), sys.argv[5]; os.makedirs(d, exist_ok=True); H = W * 16 // 9
    L = [f for f in L if not os.path.exists(f'{d}/{p}{f:04d}.png') or os.environ.get('REFAIRE')]
    if L:
        t = time.time(); E = Moteur(W, H); E.pxmin = 1.15 * W / 1080 + .35; P = CL[p](E); t1 = time.time()
        for f in L: im = P.image(f, N or None); o = f'{d}/{p}{f:04d}'; cv2.imwrite(o + '.tmp.png', im[..., ::-1] if im.shape[2] == 3 else im[..., [2, 1, 0, 3]], [cv2.IMWRITE_PNG_COMPRESSION, 1]); os.replace(o + '.tmp.png', o + '.png')
        print(p, len(L), 'images', round((time.time() - t1) / len(L), 2), 's/image, preparation', round(t1 - t, 1), flush=True)
