# Écrans de l'application pour chaque image : basse définition pour la 3D (uit/), pleine définition à la volée pour le montage
import os, sys, numpy as np, cv2
from functools import lru_cache
sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
from traj import *
U = '/root/v/ui/'; ST = ['s-new', 's-kitchen', 's-ready', 's-served']
@lru_cache(24)
def im(n): return cv2.imread(U+(n if '.' in n else n+'.png'))
def tap(a, f, t0, x, y):  # rond d'appui, en pixels CSS du téléphone
    d = f-t0
    if not -9 < d < 14: return a
    a = a.copy(); s = 3; o = a.copy(); r = 25*s*(mix(1.5, .84, out((d+9)/9)) if d < 0 else mix(.84, 1.15, out(d/6)))
    al = .55*cl((d+9)/5) if d < 0 else .55*(1-cl((d-4)/9)); c = (int(x*s*16), int(y*s*16))
    cv2.circle(o, c, int(r*16), (40, 28, 18), -1, cv2.LINE_AA, 4); a = cv2.addWeighted(o, al*.75, a, 1-al*.75, 0)
    if d >= 0: o = a.copy(); cv2.circle(o, c, int((r+60*out(d/14))*16), (255, 255, 255), 7, cv2.LINE_AA, 4); q = .9*(1-cl(d/14)); a = cv2.addWeighted(o, q, a, 1-q, 0)
    return a
def wipe(a, b, x):  # b arrive par la droite, bord en x (0 à 1)
    if x >= 1: return a
    if x <= 0: return b
    k = int(round(x*a.shape[1])); c = a.copy(); c[:, k:] = b[:, k:]; c[:, max(0, k-5):k+5] = 255; return c
def ui(shot, V, f, key='', brut=False):
    if shot == 'studio':
        i = max(0, min(179, f-MENU0)) if f >= 300 else 0; a = im(f'm/{i:04d}.jpg')
        for t, (x, y) in zip(TAPS.values(), ((158.2, 272.5), (344, 272.5), (195, 800), (195, 744))): a = tap(a, f, t, x, y)
        return a
    if shot == 'rooms':
        s = room_s(f)+.5; w = RW[V]; CD, L = 8.6, (35 if not V else 50)
        px, pd, pw = (1.02, 3.2, .665) if not V else (.47, 4.75, .665)
        k = round(s-.5); b = im(ST[min(3, max(0, k))])
        # la cloison passe derrière le téléphone : le nouvel état suit son bord (cloison à 5,4 de la caméra)
        for j in range(3):
            xw = ((j+.5)*w-room_s(f)*w)*pd/(CD-3.2)   # position de la cloison ramenée au plan du téléphone
            u = (xw-(px-pw/2))/pw
            if 0 < u < 1: return wipe(im(ST[j]), im(ST[j+1]), u)
            if u >= 1 and k == j+1: b = im(ST[j])
            if u <= 0 and k == j: b = im(ST[j+1])
        return b
    if shot == 'pay':
        a = tap(im('s-payer'), f, 921, *PAYTAP); return a if f < PAID else im('s-paye')
    if shot == 'tabs':
        n = (['t-avant', 't-cuisine', 't-caisse'] if not V else ['g-avant', 'g-cuisine', 'g-caisse'])[int(key)]
        if key == '0' and f >= NEWORDER: n = 't-apres' if not V else 'g-apres'
        if brut and not V: n = 'ancien-'+n  # écran présent dans le rendu 3D, avant le logo TerangaScan
        a = im(n).copy()
        if V and not brut: a[2252:2462] = a[2322:].copy(); a[2462:] = a[2461, 4]  # marge du bas, comme sur un vrai téléphone
        return a
PAYTAP = (113, 300)
if __name__ == '__main__':
    for shot, keys in (('studio', ['']), ('rooms', ['']), ('pay', ['']), ('tabs', '012')):
        for V in (0, 1):
            for k in keys:
                d = f'/root/v/uit/{shot}{V}{k}'; os.makedirs(d, exist_ok=True); last = None; a, b = SHOTS[shot]
                for f in range(a, b):
                    x = ui(shot, V, f, k); g = x
                    s = 844/2532 if x.shape[0] > x.shape[1] else .4
                    cv2.imwrite(f'{d}/{f:04d}.jpg', cv2.resize(x, None, fx=s, fy=s, interpolation=cv2.INTER_AREA), [1, 94])
                    if shot == 'studio' and f < 299 or shot == 'tabs' and f not in (a, NEWORDER-1): 
                        pass
