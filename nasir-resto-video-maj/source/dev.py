# Développement : lumière linéaire vers image finale (halo, épaule douce, vignette)
import os; os.environ['OPENCV_IO_ENABLE_OPENEXR'] = '1'
import numpy as np, cv2, OpenEXR
def lire(p):
    with OpenEXR.File(p) as f: return np.nan_to_num(f.channels()['RGB'].pixels.astype(np.float32), posinf=50)[..., ::-1]  # BGR
def srgb(x): x = np.clip(x, 0, 1); return np.where(x <= .0031308, x*12.92, 1.055*np.power(x, 1/2.4, dtype=np.float32)-.055).astype(np.float32)
LUT = np.array([(((i/255)+.055)/1.055)**2.4 if i > 10 else i/255/12.92 for i in range(256)], np.float32)
def lin(a): return LUT[a]
def tone(x):
    m = x.max(-1, keepdims=True); y = np.where(m < .72, m, .72+.28*(1-np.exp(-(m-.72)/.45))); c = x*(y/np.maximum(m, 1e-6)); d = np.clip((m-1.2)/9, 0, .75); return c*(1-d)+y*d
_v = {}
def develop(x, expo=1., halo=.10, vig=.26):
    h, w = x.shape[:2]; s = max(w, h)/1920; x = np.maximum(x*expo, 0)
    hi = np.maximum(np.minimum(x, 9)-.78, 0)*np.array([.85, .92, 1], np.float32); sm = cv2.resize(hi, (w//8, h//8), interpolation=cv2.INTER_AREA)
    b = sum(cv2.GaussianBlur(sm, (0, 0), k*s/8)*a for k, a in ((12, .45), (40, .32), (120, .23))); x = x+cv2.resize(b, (w, h), interpolation=cv2.INTER_LINEAR)*halo*3
    if (h, w, vig) not in _v:
        yy, xx = np.mgrid[0:h, 0:w].astype(np.float32); r = np.sqrt((xx/w-.5)**2+(yy/h-.5)**2)/.72; _v[h, w, vig] = (1-vig*np.clip(r, 0, 1.2)**2.4)[..., None]
    y = srgb(tone(x*_v[h, w, vig])); l = y.mean(-1, keepdims=True); return np.clip(y+(y-.5)*.05*(1-abs(2*l-1)), 0, 1)
if __name__ == '__main__':
    import sys
    L = [develop(lire(p)) for p in sys.argv[2:]]; H = min(720, max(i.shape[0] for i in L)); cv2.imwrite(sys.argv[1], cv2.hconcat([cv2.resize(i, (int(i.shape[1]*H/i.shape[0]), H)) for i in L])*255)
