"""Mixage avec la voix d'Elhadji : chaque phrase est posee sur son plan, la musique passe en fond.
Usage : python voix.py <voix.wav> <musique.wav> <bruits.wav> <sortie.wav>"""
import sys, numpy as np, soundfile as sf, pyloudnorm as pyln
from scipy.signal import resample_poly, lfilter; from scipy.ndimage import minimum_filter1d, uniform_filter1d
from pedalboard import Pedalboard, Compressor, HighpassFilter, HighShelfFilter, PeakFilter, Reverb
SR = 48000; db = lambda x: 10 ** (x / 20); lire = lambda f: sf.read(f, always_2d=True)[0]; mt = pyln.Meter(SR)
# (debut et fin dans l'enregistrement, instant de la premiere syllabe dans le film) ; la syllabe commence .06 s apres le debut de l'extrait
PHRASES = [(1.91, 2.98, 1.85, 'Demain,'), (3.13, 4.15, 5.28, 'tout brille.'), (5.01, 6.85, 6.98, 'Et vous, qui vous remarque ?'), (7.79, 10.00, 10.12, 'Nasir Consulting vous donne un cap,'), (11.53, 13.45, 14.35, "une identite qu'on reconnait,"), (14.68, 16.65, 18.75, 'un site ouvert jour et nuit,'), (17.70, 19.15, 22.55, 'des gestes simples,'),
           (20.32, 22.05, 26.60, 'des gens qui parlent de vous.'), (23.15, 24.19, 29.55, 'Et quand on vous cherche,'), (24.22, 25.35, 30.95, 'on vous trouve.'), (26.30, 28.02, 32.98, 'La strategie donne le cap,'), (28.84, 31.15, 34.85, 'la creativite fait la difference.'), (31.96, 33.02, 38.45, 'Nasir Consulting,'), (33.12, 34.75, 41.45, 'demarrez votre projet.')]
v = lire(sys.argv[1]).mean(1); mus, br = lire(sys.argv[2]), lire(sys.argv[3]); N = len(mus); voix = np.zeros(N); act = np.zeros(N)
eq = Pedalboard([HighpassFilter(82), PeakFilter(210, -3., .9), PeakFilter(420, -1.5, .9), PeakFilter(3000, 4.5, .7), HighShelfFilter(7000, 4.5)])
v = eq(v.astype(np.float32)[None], SR)[0]
for a, b, t, txt in PHRASES:
    y = v[int(a * SR):int(b * SR)].copy(); n = len(y); e = np.sqrt(uniform_filter1d(y ** 2, int(.03 * SR))); fort = e > e.max() * .12; y *= db(-21) / np.sqrt((y[fort] ** 2).mean())          # meme force pour chaque phrase
    q, r = int(.012 * SR), int(.14 * SR); y[:q] *= np.linspace(0, 1, q); y[-r:] *= np.linspace(1, 0, r) ** 1.5; k = int((t - .06) * SR); voix[k:k + n] += y; d = np.where(fort)[0]; act[k + d[0]:k + d[-1] + int(.20 * SR)] = 1
voix = Pedalboard([Compressor(-24, 3., 5, 80), Compressor(-16, 2., 20, 200)])(voix.astype(np.float32)[None], SR)[0]
st = Pedalboard([Reverb(room_size=.22, damping=.7, wet_level=.055, dry_level=1., width=1.)])(np.stack([voix, voix]).astype(np.float32), SR).T
# la musique s'efface avant chaque phrase et revient doucement apres
i = np.where(np.diff(np.concatenate([[0], act, [0]])))[0].reshape(-1, 2); J = [list(i[0])]
for a, b in i[1:]:
    if a - J[-1][1] < 1.25 * SR: J[-1][1] = b
    else: J.append([a, b])
g = np.zeros(N); t = np.arange(N) / SR; liss = lambda x: (lambda u: u * u * (3 - 2 * u))(np.clip(x, 0, 1))
r0 = lambda x, k: 20 * np.log10(np.sqrt((x[k] ** 2).mean()) + 1e-9); st = st * db(-15.5 - mt.integrated_loudness(st)); prof = np.zeros(N)
for a, b in J:                                                       # plus la musique est forte a cet endroit, plus elle s'efface : 13 dB d'ecart au moins
    pire = min(r0(st, slice(*q)) - r0(mus * db(-12.) + br * db(-8.), slice(*q)) for q in i if a <= q[0] < b); x = -8.5 - max(0., 13. - pire); a, b = a / SR, b / SR; e = liss((t - (a - .26)) / .24) * (1 - liss((t - (b + .08)) / .75)); prof = np.where(e > g, x, prof); g = np.maximum(g, e)
doux = Pedalboard([PeakFilter(2400, -4.5, .6), PeakFilter(500, -1.5, .7)])(mus.astype(np.float32).T, SR).T; fond = (mus * (1 - g)[:, None] + doux * g[:, None]) * db(-3.5 + prof * g)[:, None]; fx = br * db(-1.5 + (prof + 2.) * g)[:, None]
def limite(y, pl):
    w = int(.004 * SR); c = np.abs(resample_poly(y, 4, 1, axis=0)).max(1)[:4 * len(y)].reshape(-1, 4).max(1); k = np.minimum(1, db(pl) / np.maximum(c, 1e-9)); k = uniform_filter1d(minimum_filter1d(k, 2 * w + 1), w); a = np.exp(-1 / (.09 * SR)); return y * np.minimum(k, 1 - lfilter([1 - a], [1, -a], 1 - k))[:, None]
m = st + fond + fx
for _ in range(5): m = limite(m * db(-14. - mt.integrated_loudness(m)), -1.8)
m[-int(.06 * SR):] *= np.linspace(1, 0, int(.06 * SR))[:, None]; sf.write(sys.argv[4], m, SR, 'PCM_24'); r = lambda x, k: 20 * np.log10(np.sqrt((x[k] ** 2).mean()) + 1e-9); on = act > 0
print('volume', round(mt.integrated_loudness(m), 2), 'crete', round(20 * np.log10(np.abs(resample_poly(m, 4, 1, axis=0)).max()), 2), '| voix', round(r(st, on), 1), 'fond sous la voix', round(r(fond + fx, on), 1), 'fond seul', round(r(fond + fx, ~on), 1))
for (a, b), (_, _, tt, txt) in zip(i, PHRASES): k = slice(a, b); print(f'{a/SR:6.2f} -> {b/SR:6.2f}  voix/fond {r(st, k) - r(fond + fx, k):5.1f} dB  {txt}')
