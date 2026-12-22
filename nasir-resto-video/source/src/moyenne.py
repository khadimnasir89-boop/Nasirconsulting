# Reçoit les sous-images d'une image du film, les moyenne en lumière linéaire (flou de mouvement), ajoute le grain des plans filmés.
import sys, struct, numpy as np, cv2
cv2.setNumThreads(1); out = sys.argv[1]; I = sys.stdin.buffer
FILM = ((0, 277), (571, 623), (640, 692), (710, 848), (969, 1108))
while True:
    h = I.read(8)
    if len(h) < 8: break
    f, n = struct.unpack('<II', h); acc = None
    for _ in range(n):
        L, = struct.unpack('<I', I.read(4)); im = cv2.imdecode(np.frombuffer(I.read(L), np.uint8), cv2.IMREAD_COLOR)
        if n > 1: x = im.astype(np.float32); x *= x; acc = x if acc is None else acc+x
    if n > 1: im = np.sqrt(acc/n)
    if any(a <= f < b for a, b in FILM):
        r = np.random.default_rng(f); g = cv2.GaussianBlur(r.standard_normal(im.shape[:2]).astype(np.float32), (0, 0), .7); g /= g.std(); x = im.astype(np.float32); l = x.mean(-1)/255; im = x+(g*(1.0+2.3*np.sqrt(np.clip(l*(1-l), 0, 1))))[..., None]
    else:  # trame très légère contre les paliers dans les ombres
        r = np.random.default_rng(min(f, 1290)); im = im.astype(np.float32)+(r.standard_normal(im.shape[:2]).astype(np.float32)*.75)[..., None]
    cv2.imwrite(f'{out}/{f:05d}.png', np.clip(im+.5, 0, 255).astype(np.uint8), [cv2.IMWRITE_PNG_COMPRESSION, 1])
