# Écrans du téléphone pour les plans de nuit : partie blanche assombrie, puis changement de couleur de gauche à droite.
import os, sys
import numpy as np
from PIL import Image
F = sys.argv[1] + '/tex/'
io = lambda x, p=2.6: .5 * (2 * x) ** p if x < .5 else 1 - .5 * (2 - 2 * x) ** p
for k in ('new', 'kitchen', 'ready', 'served'):
    im = np.asarray(Image.open(F + f'suivi-{k}.png').convert('RGB')).astype(float)
    h = im.shape[0]; y0 = int(h * .66) + 2; y = np.arange(h)
    g = np.where(y < y0, 1, .30 - .10 * np.clip((y - y0) / (h - y0), 0, 1))
    Image.fromarray((im * g[:, None, None]).astype('uint8')).save(F + f'nuit-{k}.png')
for d, a, b in (('ck', 'new', 'kitchen'), ('cr', 'kitchen', 'ready'), ('ds', 'ready', 'served')):
    os.makedirs(F + d, exist_ok=True); A = Image.open(F + f'nuit-{a}.png'); B = Image.open(F + f'nuit-{b}.png')
    for f in range(25):
        w = int(A.width * io(min(1, max(0, (f - 2) / 20)))); im = A.copy()
        if w: im.paste(B.crop((0, 0, w, B.height)), (0, 0))
        im.save(F + f'{d}/{f:04d}.png', compress_level=1)
