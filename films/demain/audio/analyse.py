import sys, numpy as np, soundfile as sf; from PIL import Image, ImageDraw
from scipy.signal import welch
def bandes(x, sr): f, p = welch(x.mean(1), sr, nperseg=16384); B = [(30, 60), (60, 120), (120, 250), (250, 500), (500, 1000), (1000, 2000), (2000, 4000), (4000, 8000), (8000, 16000)]; return [10 * np.log10(p[(f >= a) & (f < b)].sum() + 1e-12) for a, b in B]
I = []
for n in sys.argv[2:]:
    x, sr = sf.read(n); b = bandes(x, sr); print(n.split('/')[-1], 'bandes 30-60 .. 8-16k :', ' '.join(f'{v - max(b):.0f}' for v in b), '| largeur', round(float(np.std(x[:, 0] - x[:, 1]) / np.std(x[:, 0] + x[:, 1])), 2))
    w = 4096; h = len(x) // 1800; m = x.mean(1); F = np.array([np.abs(np.fft.rfft(m[i:i + w] * np.hanning(w))) for i in range(0, len(m) - w, h)]).T; fr = np.geomspace(30, 16000, 260); k = np.clip((fr / sr * w).astype(int), 1, w // 2 - 1); g = np.clip((20 * np.log10(F[k] + 1e-6) + 50) / 95, 0, 1); im = Image.fromarray((g[::-1] * 255).astype('u1')).convert('RGB'); d = ImageDraw.Draw(im)
    for f in (0, 120, 210, 300, 420, 510, 600, 690, 780, 900): X = f / 1080 * im.width; d.line((X, 0, X, 260), fill=(255, 80, 60))
    I.append(im)
W = Image.new('RGB', (max(i.width for i in I), sum(i.height + 6 for i in I))); y = 0
for i in I: W.paste(i, (0, y)); y += i.height + 6
W.save(sys.argv[1])
