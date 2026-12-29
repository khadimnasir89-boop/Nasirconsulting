"""python montage.py <dossier d'images> planche <sortie.png> <liste d'images> | video <sortie.mp4>   -> assemble plans, textes, logo, grain"""
import sys, os, subprocess, numpy as np, cv2; from textes import *
PL = [('A', 0, 120), ('B', 120, 210), ('C', 210, 300), ('D', 300, 420), ('E', 420, 510), ('F', 510, 600), ('G', 600, 690), ('H', 690, 780), ('I', 780, 900)]
def lire(d, p, i, al=False):
    im = cv2.imread(f'{d}/{p}{i:04d}.png', cv2.IMREAD_UNCHANGED if al else cv2.IMREAD_COLOR)
    if im is None: raise SystemExit(f'image absente : {p}{i:04d}')
    im = im.astype('f4') / 255
    if im.shape[0] != H: im = cv2.resize(im, (W, H), interpolation=cv2.INTER_CUBIC)
    return np.clip(im[..., [2, 1, 0] + ([3] if al else [])], 0, 1)
YG, XG = np.mgrid[0:H, 0:W].astype('f4'); BL = np.ones((H, W, 3), 'f4') - (np.clip(np.hypot((XG - 540) / 900, (YG - 940) / 1250) - .35, 0, 1) ** 1.5)[..., None] * np.array([.075, .062, .035], 'f4')
VO = np.clip(1 - YG / 760, 0, 1)[..., None] ** 1.4
def voile(f):
    """leger assombrissement du haut de l'image quand un texte s'y trouve"""
    for a, b, k in ((126, 210, .10), (219, 298, .16), (307, 416, .30), (427, 486, .0), (517, 598, .26), (607, 779, .0), (788, 830, .22)):
        if a <= f < b: return k * min(1, (f - a) / 8, (b - f) / 8)
    return 0.
XCAR = lambda j: 540 + ((-13.6 * .5 - 4.2 + (13.6 + 8.4) * np.clip(j / 24 / 1.75, 0, 1.2) ** 1.12) - 3.15) * 79.41
def image(d, f):
    if f < 900:
        p, a, b = next(q for q in PL if q[1] <= f < q[2]); i = f - a + (8 if p == 'F' else 0); im = lire(d, p, i)
        if 502 <= f < 510: k = lis((f - 501.5) / 8.5); im = im * (1 - k) + lire(d, 'F', f - 502) * k
        v = voile(f)
        if v: im = im * (1 - v * VO)
        T = calque(f)
        if f >= 876: w = float(np.clip((f - 878) / 19, 0, 1)) ** 2; im = 1 - (1 - np.clip(im, 0, 1)) ** (1 + 7 * w); im = im * (1 - w * w) + BL * w * w
        if f >= 891: carton(T, f - 900)
        g = .014 if f < 885 else .014 * (900 - f) / 15
    else:
        T = Toile(); j = f - 900; im = BL.copy(); carton(T, j); trait_fin(T, j, XCAR(j - 38) if j >= 38 else -99); g = 0.
    im = im * (1 - T.a[..., 3:]) + T.a[..., :3]
    if f >= 900 and 38 <= j < 84:
        c = lire(d, 'J', j - 38, True); dy = int(YT - 1015 + 6); z = np.zeros_like(c); z[dy:] = c[:H - dy]; im = im * (1 - z[..., 3:]) + z[..., :3] * z[..., 3:]
    if g > 0:                                                         # grain fin, plus present dans les tons moyens
        r = np.random.default_rng(f); n = cv2.GaussianBlur(r.standard_normal((H, W), 'f4'), (0, 0), .7) * 1.7; L = im.mean(-1); im = im + (n * g * (.35 + .65 * (1 - np.abs(2 * L - 1))))[..., None]
    r = np.random.default_rng(f + 5000); return (np.clip(im + (r.random((H, W, 1), 'f4') - .5) / 255, 0, 1) * 255 + .5).astype('u1')
def bout(d, a, b, o):
    P = subprocess.Popen(['ffmpeg', '-nostdin', '-v', 'error', '-y', '-f', 'rawvideo', '-pix_fmt', 'rgb24', '-s', f'{W}x{H}', '-r', '24', '-i', '-', '-c:v', 'libx264rgb', '-qp', '0', '-preset', 'ultrafast', o], stdin=subprocess.PIPE)
    for f in range(a, b): P.stdin.write(image(d, f).tobytes())
    P.stdin.close(); return P.wait()
if __name__ == '__main__':
    d, m, o = sys.argv[1:4]
    if m == 'planche':
        F = [int(x) for x in sys.argv[4].split(',')]; c = int(os.environ.get('COL', 8)); e = float(os.environ.get('ECH', .25)); w, h = int(W * e), int(H * e); S = np.zeros((h * -(-len(F) // c), w * c, 3), 'u1')
        for k, f in enumerate(F): im = cv2.resize(image(d, f), (w, h), interpolation=cv2.INTER_AREA); cv2.putText(im, str(f), (6, h - 8), 0, .45, (255, 255, 255), 2); cv2.putText(im, str(f), (6, h - 8), 0, .45, (0, 0, 0), 1); S[h * (k // c):h * (k // c + 1), w * (k % c):w * (k % c + 1)] = im
        cv2.imwrite(o, S[..., ::-1])
    else:
        from multiprocessing import Process
        n0, n1 = int(os.environ.get('DE', 0)), int(os.environ.get('A', 1080)); q = np.linspace(n0, n1, 5).astype(int); L = [Process(target=bout, args=(d, q[k], q[k + 1], f'{o}.{k}.mkv')) for k in range(4)]; [p.start() for p in L]; [p.join() for p in L]
        if any(p.exitcode for p in L): raise SystemExit('un bout a echoue')
        open(o + '.txt', 'w').write(''.join(f"file '{os.path.abspath(o)}.{k}.mkv'\n" for k in range(4))); subprocess.run(['ffmpeg', '-nostdin', '-v', 'error', '-y', '-f', 'concat', '-safe', '0', '-i', o + '.txt', '-c', 'copy', o], check=True); [os.remove(f'{o}.{k}.mkv') for k in range(4)]
