# Bascule de mise au point : la dernière image du plat devient floue et s'assombrit, comme avec un objectif.
import sys, numpy as np, cv2
F, D = sys.argv[1], sys.argv[2]; im = cv2.imread(sorted(__import__('glob').glob(F+'/'+D+'/CS*.jpg'))[-1]).astype(np.float32)/255; h, w = im.shape[:2]; x = im**2.2
io = lambda t, p=2.2: .5*(2*t)**p if t < .5 else 1-.5*(2-2*t)**p
for i in range(12):
    u = io((i+1)/12); r = 46*u*max(w, h)/1920; s = .5 if r > 8 else 1; y = cv2.resize(x, None, fx=s, fy=s, interpolation=cv2.INTER_AREA); q = r*s
    k = int(np.ceil(q))*2+1; g = np.mgrid[-(k//2):k//2+1, -(k//2):k//2+1]; d = np.clip(q+.5-np.hypot(*g), 0, 1).astype(np.float32)
    y = cv2.filter2D(np.minimum(y*(1+.8*u*np.clip(y.max(-1, keepdims=True)-.55, 0, 1)), 3), -1, d/d.sum(), borderType=cv2.BORDER_REFLECT); y = cv2.resize(y, (w, h), interpolation=cv2.INTER_CUBIC)
    m = y.max(-1, keepdims=True); y = y/np.maximum(m, 1)  # garde la teinte des zones claires
    l = y.mean(-1, keepdims=True); y = np.clip(l+(y-l)*(1+.35*u), 0, 1)**(1/2.2)*(1-.62*u)*(1-u*np.array([.10, .03, 0], np.float32)); y += np.array([.022, .012, .012], np.float32)*u; cv2.imwrite(f'{F}/{D}/fond{i:02d}.jpg', (np.clip(y, 0, 1)*255+.5).astype(np.uint8), [cv2.IMWRITE_JPEG_QUALITY, 97])
