# Développe une image linéaire : halo, courbe filmique, étalonnage, vignette. Grain ajouté plus tard.
import OpenEXR, numpy as np, cv2, sys, os
def lire(p):
    with OpenEXR.File(p) as f: return np.nan_to_num(f.channels()['RGB'].pixels.astype(np.float32), posinf=50)
def tone(x):  # épaule douce qui garde la teinte des couleurs vives
    m = x.max(-1, keepdims=True); y = np.where(m < .72, m, .72+.28*(1-np.exp(-(m-.72)/.28/1.6*1.0))); k = y/np.maximum(m, 1e-6); c = x*k
    d = np.clip((m-1.2)/9, 0, .75); return c*(1-d)+y*d
def srgb(x): x = np.clip(x, 0, 1); return np.where(x <= .0031308, x*12.92, 1.055*x**(1/2.4)-.055)
def develop(x, expo=1.0, halo=.10, vig=.32):
    h, w = x.shape[:2]; x = x*expo; s = w/1920
    x = np.maximum(x, 0); g = x*np.minimum(1, 9/np.maximum(x.max(-1, keepdims=True), 1e-6)); hi = np.maximum(g-.75, 0)*np.array([1, .9, .8], np.float32)
    small = cv2.resize(hi, (w//4, h//4), interpolation=cv2.INTER_AREA); b = sum(cv2.GaussianBlur(small, (0, 0), k*s/4)*a for k, a in ((9, .45), (32, .32), (110, .23)))
    x = x+cv2.resize(b, (w, h), interpolation=cv2.INTER_CUBIC)*halo*3
    yy, xx = np.mgrid[0:h, 0:w].astype(np.float32); r = np.sqrt(((xx/w-.5)*1.05)**2+((yy/h-.5)*1.0)**2)/.72; x = x*(1-vig*np.clip(r, 0, 1.2)**2.4)[..., None]
    x = tone(np.maximum(x, 0)); y = srgb(x)
    l = y.mean(-1, keepdims=True); y = y+(1-l)**3*np.array([.004, .008, .026], np.float32)  # noirs bleutés
    y = y+(y-.5)*.06*(1-abs(2*l-1)); return np.clip(y, 0, 1)
if __name__ == '__main__':
    for p in sys.argv[2:]:
        im = develop(lire(p), float(sys.argv[1])); cv2.imwrite(p[:-4]+'.png', (im[..., ::-1]*255+.5).astype(np.uint8))
