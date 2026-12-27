"""Musique originale de « Le site en 60 secondes » (Nasir Consulting). 112,5 à la minute, fa majeur, 28 mesures.
L'idée : une boucle de six notes, comme les six quartiers de la roue, qui tourne sur une mesure à quatre temps.
Cordes pincées (façon kora), basse percussive, tambours, marimba. Tout est synthétisé ici, sauf marimba, congas et piano
électrique (banque FluidR3_GM, licence MIT). Usage : python compose60.py <musique.wav> <bruits.wav> <mix.wav>"""
import sys, functools
import numpy as np
import fluidsynth, soundfile as sf, pyloudnorm as pyln
from scipy.signal import lfilter, butter, sosfilt, resample_poly
from scipy.ndimage import minimum_filter1d, uniform_filter1d
from pedalboard import Pedalboard, Reverb, Compressor, HighpassFilter, LowpassFilter, HighShelfFilter, LowShelfFilter, PeakFilter, Delay

SR = 48000; IPT = 16; B = IPT / 30; END = 1800 / 30; N = int((END + .2) * SR); D = B / 4            # D : une double croche
rng = np.random.default_rng(7)
NN = {n: i for i, n in enumerate(['C', 'Db', 'D', 'Eb', 'E', 'F', 'Gb', 'G', 'Ab', 'A', 'Bb', 'B'])}
m = lambda s: NN[s[:-1]] + 12 * (int(s[-1]) + 1)
hz = lambda n: 440 * 2 ** (((m(n) if isinstance(n, str) else n) - 69) / 12)
db = lambda x: 10 ** (x / 20)
piste = {k: np.zeros((N, 2), np.float32) for k in ('kora', 'log', 'kick', 'clap', 'hat', 'pad', 'gm_mar', 'gm_perc', 'gm_ep', 'fx')}
def pose(p, t, y, pan=0., g=1.):
    k = int(round(t * SR))
    if k < 0: y, k = y[-k:], 0
    y = y[:max(0, N - k)]
    piste[p][k:k + len(y), 0] += y * g * np.cos((pan + 1) * np.pi / 4) * 1.414
    piste[p][k:k + len(y), 1] += y * g * np.sin((pan + 1) * np.pi / 4) * 1.414
filtre = lambda y, f, t='low', o=2: sosfilt(butter(o, np.array(f) / SR * 2, t, output='sos'), y)

# --- les instruments
@functools.lru_cache(None)
def corde(n, dur=1.7, brille=.5):                                   # corde pincée : bruit bref dans une boucle qui s'éteint
    f = hz(n); T = SR / f; L = int(dur * SR); P = int(T - .5 - 1e-6); fr = T - .5 - P
    r = np.random.default_rng(n * 7 + int(brille * 10)); x = np.zeros(L); e = r.uniform(-1, 1, P + 2)
    e = filtre(e, min(.95 * SR / 2, 1400 + 7000 * brille)); q = max(1, int(P * .17)); e = e - .9 * np.concatenate([np.zeros(q), e[:-q]])
    x[:len(e)] = e; g = 10 ** (-3 / (f * (1.15 + 260 / f)))
    h = np.convolve([.5, .5], [1 - fr, fr]) * g; a = np.zeros(P + 3); a[0] = 1; a[P:P + 3] -= h
    y = lfilter([1.], a, x); t = np.arange(L) / SR
    y += .12 * np.sin(2 * np.pi * 190 * t) * np.exp(-t / .03) * np.abs(e).max()                  # la caisse
    y = filtre(y, 3400 + 2600 * brille) * np.minimum(1, t / .0012) * np.minimum(1, (L - np.arange(L)) / (.06 * SR)); return (y / np.abs(y).max()).astype(np.float32)
def bois(f, dur=.42, v=1.):                                         # basse percussive (log drum)
    L = int(dur * SR); t = np.arange(L) / SR; ff = f * (1 + .55 * np.exp(-t / .012) + .05 * np.exp(-t / .06)); ph = 2 * np.pi * np.cumsum(ff) / SR
    y = np.sin(ph) + .32 * np.sin(2 * ph + .4) * np.exp(-t / .09) + .16 * np.sin(3 * ph) * np.exp(-t / .05)
    y = np.tanh(2.3 * v * y) * np.exp(-t / (dur * .42)) * np.minimum(1, (L - np.arange(L)) / (.02 * SR)); return filtre(y, 1500).astype(np.float32)
def grosse(v=1.):
    L = int(.3 * SR); t = np.arange(L) / SR; ph = 2 * np.pi * np.cumsum(47 + 120 * np.exp(-t / .018)) / SR
    return (np.tanh(1.7 * np.sin(ph)) * np.exp(-t / .1) + .25 * rng.normal(0, 1, L) * np.exp(-t / .0025)).astype(np.float32) * v
def claque(v=1.):
    L = int(.22 * SR); t = np.arange(L) / SR; y = rng.normal(0, 1, L); e = sum(np.exp(-np.maximum(0, t - o) / .008) * (t >= o) for o in (0, .011, .021)) + .9 * np.exp(-np.maximum(0, t - .026) / .055) * (t >= .026)
    return (filtre(y * e, (900, 5200), 'band') * v * .8).astype(np.float32)
def grain(v=1., d=.028, f=(5200, 11500)):
    L = int(.09 * SR); t = np.arange(L) / SR; return (filtre(rng.normal(0, 1, L), f, 'band') * np.minimum(1, t / .004) * np.exp(-t / d) * v).astype(np.float32)
def baguette(v=1.):
    L = int(.08 * SR); t = np.arange(L) / SR; return ((np.sin(2 * np.pi * 820 * t) + .6 * np.sin(2 * np.pi * 1730 * t)) * np.exp(-t / .012) * v).astype(np.float32)
def nappe(notes, dur, v, f0, f1, att=.12, rel=.35):                 # accords doux, dents de scie désaccordées, filtre qui s'ouvre
    L = int((dur + rel) * SR); t = np.arange(L) / SR; o = np.zeros((L, 2))
    for n in notes:
        for k, c in enumerate((-9, -4, 3, 8)):
            f = hz(n) * 2 ** (c / 1200); s = 2 * ((f * t + rng.random()) % 1) - 1; o[:, k % 2] += s
    K = 40; y = np.zeros_like(o); zi = [np.zeros((1, 2)) for _ in range(2)]
    for i in range(K):
        a, z = i * L // K, (i + 1) * L // K; fc = f0 * (f1 / f0) ** min(1, (i + .5) / K * (dur + rel) / dur); sos = butter(2, fc / SR * 2, output='sos')
        for c in range(2): y[a:z, c], zi[c] = sosfilt(sos, o[a:z, c], zi=zi[c])
    e = np.minimum(1, t / att) * np.clip((dur + rel - t) / rel, 0, 1); return (y * e[:, None] * v / len(notes)).astype(np.float32)
def pose2(p, t, y, g=1.): k = int(t * SR); y = y[:N - k]; piste[p][k:k + len(y)] += y * g

class GM:                                                           # marimba, congas, piano électrique
    def __init__(s, prog, nom, pan=0., tambour=False): s.e, s.prog, s.nom, s.pan, s.d = [], prog, nom, pan, tambour
    def n(s, beat, notes, v=80, dur=.5):
        for x in (notes if isinstance(notes, (list, tuple)) else [notes]):
            x = m(x) if isinstance(x, str) else x; t = max(0, beat * B + rng.uniform(-1, 1) * .003)
            s.e += [(t, 1, x, int(np.clip(v + rng.uniform(-4, 4), 1, 127))), (t + dur * B, 0, x, 0)]
    def rend(s):
        fs = fluidsynth.Synth(samplerate=float(SR), gain=.6); fs.setting('synth.reverb.active', 0); fs.setting('synth.chorus.active', 0)
        i = fs.sfload('/usr/share/sounds/sf2/FluidR3_GM.sf2'); ch = 9 if s.d else 0; fs.program_select(ch, i, 128 if s.d else 0, s.prog); out, pos = [], 0
        for t, on, x, v in sorted(s.e, key=lambda q: (q[0], q[1])):
            k = min(N, int(t * SR))
            if k > pos: out.append(fs.get_samples(k - pos)); pos = k
            fs.noteon(ch, x, v) if on else fs.noteoff(ch, x)
        if N > pos: out.append(fs.get_samples(N - pos))
        a = np.concatenate(out).astype(np.float32).reshape(-1, 2)[:N] / 32768; fs.delete()
        piste[s.nom] += a * np.array([np.cos((s.pan + 1) * np.pi / 4), np.sin((s.pan + 1) * np.pi / 4)], np.float32) * 1.414
mar, per, ep = GM(12, 'gm_mar', .18), GM(0, 'gm_perc', -.2, True), GM(4, 'gm_ep', -.12)

# --- l'harmonie : (basse, notes de la nappe, les six notes de la roue)
AC = {
    'F':  ('F1', ['F3', 'A3', 'C4', 'G4'], ['F4', 'A4', 'C5', 'F5', 'C5', 'G4']),
    'Dm': ('D1', ['F3', 'A3', 'C4', 'E4'], ['D4', 'A4', 'C5', 'F5', 'C5', 'A4']),
    'Bb': ('Bb0', ['F3', 'A3', 'D4', 'F4'], ['D4', 'F4', 'Bb4', 'D5', 'C5', 'F4']),
    'C':  ('C1', ['E3', 'G3', 'D4', 'G4'], ['E4', 'G4', 'C5', 'E5', 'D5', 'G4']),
    'Gm': ('G1', ['F3', 'Bb3', 'D4', 'F4'], ['D4', 'G4', 'Bb4', 'F5', 'D5', 'Bb4']),
    'Cs': ('C1', ['F3', 'G3', 'Bb3', 'D4'], ['F4', 'G4', 'Bb4', 'D5', 'C5', 'G4']),
}
swing = lambda i: D * (.12 if i % 2 else 0)
cran = [0]
def roue(x, c, n=16, v=.8, pas=1):                                  # les six notes tournent sans jamais s'aligner sur la mesure
    for i in range(0, n, pas):
        k = cran[0] % 6; cran[0] += 1; no = m(AC[c][2][k]); acc = 1.15 if k == 0 else .72 + .1 * (k == 3)
        pose('kora', (x + i / 4) * B + swing(i) + rng.uniform(-.002, .002), corde(no, brille=.55 if k == 0 else .35), (-.55, .1, -.2, .5, -.4, .3)[k], v * acc * rng.uniform(.93, 1.05))
def basse(x, c, v=1., motif=((0, 0, .95), (3, 0, .7), (6, 12, .8), (7, 7, .55), (10, 0, .95), (11, 0, .5), (13, 7, .75), (14, 12, .7)), n=16):
    f = m(AC[c][0]) + (12 if m(AC[c][0]) < 29 else 0)
    for i, o, g in motif:
        if i < n: pose('log', (x + i / 4) * B + swing(i), bois(hz(f + o), .5 if i in (0, 10) else .3), 0, v * g)
def rythme(x, n=16, k=1., cl=1., h=1., cg=1.):
    for i in range(n):
        t = (x + i / 4) * B + swing(i)
        if k and i % 4 == 0: pose('kick', t, grosse(k * (1 if i % 8 == 0 else .82)))
        if cl and i % 16 in (4, 12): pose('clap', t, claque(cl), .05)
        if cl and i % 16 in (3, 6, 10): pose('clap', t, baguette(.34 * cl), -.3)
        if h: pose('hat', t, grain(h * (.95 if i % 4 == 2 else .5 if i % 2 else .62), .042 if i % 4 == 2 else .02), .28)
        if cg and i % 16 in (2, 5, 7, 11, 14, 15): per.n(x + i / 4, {2: 62, 5: 64, 7: 63, 11: 64, 14: 63, 15: 62}[i % 16], 74 * cg, .2)
def accord(x, c, dur, v=.5, f0=500, f1=1500, **k): pose2('pad', x * B, nappe(AC[c][1], dur * B, v, f0, f1, **k))

# --- 1. les questions (temps 0 à 8) : une note par pièce qui tombe, le filtre s'ouvre, puis un souffle
CH = [1, 28, 47, 64, 80, 96]
for f, n, q in zip(CH, ['C3', 'D3', 'E3', 'G3', 'A3', 'Bb3'], range(6)):
    t = f / 30; pose('log', t, bois(hz(m(n) - 12), .34), 0, .62 + .05 * q); mar.n(f / IPT, [n, m(n) + 12], 78 + 4 * q, .8)
    pose('kora', t + .004, corde(m(n) + 12, brille=.55), (-1) ** q * .3, .55)
pose2('pad', .0, nappe(AC['Cs'][1], 7.45 * B, .55, 170, 1900, att=.5, rel=.05))
for i in range(8, 30): pose('hat', i * D + swing(i), grain((.18 + .024 * (i - 8)) * (1 if i % 2 == 0 else .6), .02), .25)
for i in range(16, 30, 2): per.n(i / 4, 64 if i % 4 else 63, 44 + 2 * (i - 16), .2)
for i, g in ((24, .5), (26, .62), (28, .75), (29, .85)): pose('kick', i * D, grosse(g * .7))

# --- 2. la roue tourne, l'accueil s'assemble, le téléphone et l'ordinateur (8 à 22,5)
for c, x in (('F', 8), ('Dm', 12), ('Bb', 16), ('C', 20)):
    n = 16 if x < 20 else 10
    accord(x, c, 4 if x < 20 else 3, .5, 700, 1500); roue(x, c, n); basse(x, c, n=n); rythme(x, n, cl=0 if x == 8 else 1., cg=1. if x < 16 else .8)
mar.n(8, ['F3', 'C4', 'F4', 'A4'], 96, 1.4)
for i, n in enumerate(['A4', 'C5', 'D5', 'F5', 'A5']): mar.n(13 + i * .25, n, 74 + 5 * i, .4)
mar.n(14.25, ['F4', 'A4', 'D5'], 96, 1.); ep.n(14.25, ['F3', 'A3', 'D4'], 72, 1.2)
for o, no in ((18, ['D4', 'F4', 'Bb4']), (18.75, ['D4', 'F4', 'A4']), (19.5, ['C4', 'E4', 'G4']), (21, ['E4', 'G4', 'C5'])): ep.n(o, no, 78, .35); mar.n(o, no[-1], 80, .4)

# --- 3. les six métiers : six touches qui montent (23 à 32)
accord(23, 'Bb', 5, .42, 420, 1300); accord(28, 'Cs', 3.5, .62, 700, 3200, rel=.05)
for k, no in enumerate((['C4', 'E4', 'G4'], ['D4', 'F4', 'A4'], ['D4', 'F4', 'Bb4'], ['F4', 'Bb4', 'C5'], ['F4', 'Bb4', 'D5'], ['G4', 'C5', 'F5'])):
    mar.n(23 + k, no, 88 + 3 * k, .8); ep.n(23 + k, no, 76 + 3 * k, .6); pose('kick', (23 + k) * B, grosse(.8)); pose('log', (23 + k) * B, bois(hz(m(['C2', 'Bb1', 'Bb1', 'D2', 'F2', 'C2'][k])), .4), 0, .85)
    for i in (2, 3): pose('kora', (23 + k + i / 4) * B, corde(m(no[i - 2]) + 12, brille=.4), (-.4, .4)[i - 2], .45)
for i in range(20): pose('hat', (23 + i / 4) * B + swing(i), grain((.4 if i % 4 == 2 else .2), .02), .28); per.n(23 + i / 4, (63, 64, 62, 64)[i % 4], 50 + i, .2) if i % 4 != 1 else None
roue(28, 'Cs', 14, .75); basse(28, 'Cs', .8, n=13)
for i in range(13): pose('hat', (28 + i / 4) * B + swing(i), grain(.34 + .04 * i, .022), .28); pose('clap', (28 + i / 4) * B, claque(.08 + .045 * i), .05)
for i in range(2, 14, 2): pose('kick', (28 + i / 4) * B, grosse(.5 + .03 * i))

# --- 4. la galerie : tout l'orchestre et l'air (32 à 38)
AIR = [(0, 'C5', .7), (.75, 'A4', .4), (1.25, 'F4', .4), (1.75, 'G4', .4), (2.25, 'A4', .9), (3.25, 'C5', .4), (3.75, 'D5', .4), (4.25, 'F5', .9), (5.25, 'E5', .4), (5.75, 'C5', .4), (6.25, 'D5', .9), (7.25, 'A4', .5)]
def air(x, a=0, z=8, v=98, h=0):
    for o, n, d in AIR:
        if a <= o < z: mar.n(x + o - a, [m(n) + h, m(n) - 12 + h], v, d); ep.n(x + o - a, m(n) + h, .67 * v, d)
for c, x, n in (('F', 32, 16), ('Dm', 36, 8)):
    accord(x, c, n / 4, .66, 1100, 2600); roue(x, c, n, .75); basse(x, c, 1.05, n=n); rythme(x, n, cg=1.1, h=1.1)
air(32, 0, 6)

# --- 5. une étude de cas : plus calme, la roue ralentit (38 à 46)
for c, x in (('Bb', 38), ('Cs', 42)):
    accord(x, c, 4 if x == 38 else 3.6, .55, 420, 1000 if x == 38 else 2400); roue(x, c, v=.7, pas=2); basse(x, c, .72, ((0, 0, .9), (6, 7, .5), (8, 12, .6), (14, 7, .45)))
    for i in range(16): pose('hat', (x + i / 4) * B + swing(i), grain(.36 if i % 4 == 2 else .18, .02), .28)
for o, no in ((38, ['F3', 'A3', 'D4']), (39.5, ['F3', 'Bb3', 'D4']), (41.75, ['G3', 'Bb3', 'D4']), (43.5, ['F3', 'G3', 'C4'])): ep.n(o, no, 72, 1.2)
for i, n in enumerate(['D5', 'F5', 'Bb5']): mar.n(42 + i * .25, n, 70 + 6 * i, .4)
for i in range(8): pose('clap', (44 + i / 4) * B, claque(.08 + .05 * i), .05); per.n(44 + i / 4, 64 if i % 2 else 63, 56 + 5 * i, .2)

# --- 6. les films : plus large, plus grave, à mi-temps (46 à 54), puis la terrasse, presque seule (54 à 57)
def large(x, n=16):
    for i in range(n):
        t = (x + i / 4) * B + swing(i)
        if i % 16 in (0, 6, 10): pose('kick', t, grosse(1.05 if i % 16 == 0 else .7))
        if i % 16 == 8: pose('clap', t, claque(1.05), .05)
        pose('hat', t, grain(.62 if i % 4 == 2 else .3, .045 if i % 4 == 2 else .02), .28)
        if i % 16 in (3, 7, 11, 14): per.n(x + i / 4, (62, 64, 63, 64)[(3, 7, 11, 14).index(i % 16)], 62, .2)
for c, x in (('Dm', 46), ('Bb', 50)):
    accord(x, c, 4, .78, 380, 1900); large(x); basse(x, c, 1.05, ((0, 0, 1.), (3, 0, .5), (6, 0, .8), (10, 7, .7), (14, 12, .5)))
    for i in range(0, 16, 3): pose('kora', (x + i / 4) * B, corde(m(AC[c][2][(i // 3) % 6]), brille=.3), (-1) ** i * .4, .5)
for o, n, d in ((0, 'D4', 1.4), (1.5, 'E4', .4), (2, 'F4', 1.4), (3, 'A4', .9), (4, 'G4', .6), (4.75, 'F4', .6), (5.5, 'D4', 1.), (6.75, 'F4', 1.)): ep.n(46 + o, [n, m(n) - 12], 88, d); mar.n(46 + o, [n, m(n) - 12], 72, d)
mar.n(49.25, ['D4', 'A4', 'D5'], 100, 1.)
for k, n in enumerate(('Bb1', 'D2', 'F2')): pose('log', (51.75 + k * .3125) * B, bois(hz(n), .4), (-.3, .3, 0)[k], 1.); mar.n(51.75 + k * .3125, m(n) + 24, 90 + 4 * k, .5)
accord(54, 'Gm', 3.4, .62, 300, 1100, att=.25)
for i, n in enumerate(['G3', 'D4', 'F4', 'Bb4', 'A4', 'F4']): ep.n(54 + i * .5, n, 72, 1.4)
for i in range(13): pose('hat', (54 + i / 4) * B + swing(i), grain(.3 if i % 4 == 2 else .15, .02), .28)
pose('log', 54 * B, bois(hz('G1'), .9), 0, .9); pose('log', 56 * B, bois(hz('D2'), .6), 0, .6)
for i, n in enumerate(['C4', 'E4', 'G4', 'C5', 'D5', 'E5', 'G5', 'C6', 'D6']): pose('kora', (57.25 + i * .11) * B, corde(m(n), .8, .55), -.5 + .12 * i, .45 + .05 * i)

# --- 7. le restaurant : les tambours et le marimba (58,5 à 64)
RIFF = {'Bb': ['D5', 'F4', 'Bb4', 'D5', 'C5'], 'F': ['C5', 'F4', 'A4', 'C5', 'D5'], 'C': ['E5', 'G4', 'C5', 'E5', 'D5']}
for c, x in (('Bb', 58), ('F', 60), ('C', 62)):
    accord(x, c, 2, .34, 500, 1000); basse(x, c, 1., ((0, 0, .95), (3, 0, .7), (5, 7, .6), (6, 12, .8)), n=8); rythme(x, 8, cl=.9, cg=1.35, h=.9)
    for o, n in zip((0, .5, .75, 1.25, 1.5), RIFF[c]): mar.n(x + o, n, 96 if o == 0 else 82, .3)
for i in range(6): per.n(63 + i / 6, 63 if i % 2 else 62, 70 + 6 * i, .15)

# --- 8. le logiciel : piano électrique à contretemps, un accent par écran (64 à 72)
for c, x in (('Dm', 64), ('Gm', 68)):
    accord(x, c, 4, .4, 520, 1200); basse(x, c, .9, ((0, 0, .95), (3, 0, .55), (6, 7, .7), (10, 0, .8), (13, 12, .6))); rythme(x, 16, k=.85, cl=.65, cg=.6, h=.9); roue(x, c, v=.42)
    for o in (.5, 1.25, 1.75, 2.5, 3.25): ep.n(x + o, AC[c][1][1:], 70, .2)
for f, no in ((1032, ['F4', 'A4', 'D5']), (1084, ['F4', 'Bb4', 'D5']), (1108, ['G4', 'Bb4', 'E5']), (1132, ['G4', 'C5', 'F5'])): mar.n(f / IPT, no, 94, .6)
for i in range(8): pose('clap', (70 + i / 4) * B, claque(.08 + .06 * i), .05)

# --- 9. l'équipe et les partenaires : l'air revient, chaleureux (72 à 80)
for c, x in (('F', 72), ('Bb', 76)):
    accord(x, c, 4, .7, 900, 2300); roue(x, c, v=.72); basse(x, c, 1.); rythme(x, cg=1., h=1.)
air(72, 0, 6.5, 92)
for i, n in enumerate(['F4', 'A4', 'Bb4', 'C5', 'D5', 'F5', 'A5', 'Bb5', 'C6', 'D6', 'C6', 'Bb5', 'A5']): pose('kora', (79 + i * .07) * B, corde(m(n), .7, .5), -.5 + .08 * i, .42)

# --- 10. le menu (80 à 84), les tarifs : un accent par coche (84 à 92)
accord(80, 'C', 3.9, .4, 380, 900); basse(80, 'C', .9, ((0, 0, .95), (3, 0, .55), (6, 7, .7), (8, 0, .85), (11, 0, .5), (14, 12, .7)))
for i in range(16): pose('hat', (80 + i / 4) * B + swing(i), grain(.5 if i % 4 == 2 else .24, .025), .28); pose('clap', (80 + i / 4) * B, baguette(.34), -.3) if i % 16 in (3, 6, 10, 12) else None
mar.n(81.125, ['G4', 'C5'], 92, .5); mar.n(83.125, ['G4', 'C5', 'E5'], 98, .6)
for i, n in enumerate(['C4', 'D4', 'E4', 'G4', 'C5', 'D5', 'E5', 'G5']): pose('kora', (81.4 + i * .1) * B, corde(m(n), .7, .4), -.4 + .1 * i, .4)
for c, x in (('Bb', 84), ('Gm', 88)):
    accord(x, c, 4, .44, 600, 1200); roue(x, c, v=.6); basse(x, c, .97); rythme(x, cl=.8, cg=.9)
    for o in (.5, 1.5, 2.5, 3.5): ep.n(x + o, AC[c][1][1:], 60, .22)
for f, no in ((1376, ['F4', 'Bb4', 'D5']), (1424, ['G4', 'Bb4', 'F5'])): mar.n(f / IPT, no, 100, .7); pose('kick', f / 30, grosse(.5))

# --- 11. le contact : on respire (92 à 96), puis tout remonte (96 à 98)
accord(92, 'Dm', 4, .58, 420, 1100); roue(92, 'Dm', v=.7, pas=2); basse(92, 'Dm', .75, ((0, 0, .9), (6, 7, .5), (8, 12, .6), (14, 7, .45)))
for i in range(16): pose('hat', (92 + i / 4) * B + swing(i), grain(.42 if i % 4 == 2 else .22, .02), .28)
for o, no in ((92.5, ['F3', 'A3', 'C4']), (94, ['F3', 'A3', 'D4'])): ep.n(o, no, 72, 1.3)
accord(96, 'Cs', 1.55, .66, 600, 3000, att=.04, rel=.05); roue(96, 'Cs', 6, .8); mar.n(96.25, ['G4', 'C5', 'F5'], 92, .8)
for i in range(6): pose('hat', (96 + i / 4) * B + swing(i), grain(.4 + .06 * i, .022), .28); pose('clap', (96 + i / 4) * B, claque(.15 + .08 * i), .05); pose('kick', (96 + i / 4) * B, grosse(.4 + .06 * i)) if i % 2 == 0 else None

# --- 12. la fin : la roue, le logo, l'invitation (98 à 108), puis le dernier accord sonne
for c, x, n in (('F', 98, 16), ('Bb', 102, 16), ('Cs', 106, 7)):
    accord(x, c, n / 4, .68, 1200, 2600); roue(x, c, n, .8); basse(x, c, 1.05, n=n); rythme(x, n, cg=1.1)
air(98, 0, 4.2, 100)
for o, n, d in ((4.25, 'F5', .9), (5.25, 'E5', .4), (5.75, 'C5', .4), (6.25, 'D5', .9), (7.25, 'F5', .5), (8, 'G5', .6), (8.75, 'F5', .4), (9.25, 'E5', .5)): mar.n(98 + o, [n, m(n) - 12], 98, d); ep.n(98 + o, n, 66, d)
Z = 108
pose2('pad', Z * B, nappe(['F3', 'C4', 'A4', 'F4'], 2.6 * B, .7, 2200, 500, att=.02, rel=1.3 * B)); mar.n(Z, ['F3', 'C4', 'F4', 'F5'], 104, 3); ep.n(Z, ['F3', 'A3', 'C4'], 70, 3)
pose('kick', Z * B, grosse(1.)); pose('log', Z * B, bois(hz('F1'), 1.1), 0, 1.)
for i, n in enumerate(['F4', 'A4', 'C5', 'F5', 'A5', 'C6']): pose('kora', (Z + i * .25) * B, corde(m(n), 2.2, .5), -.3 + .12 * i, .85 - .07 * i)
for p in (mar, per, ep): p.rend()

# --- les bruits du film : courts, mats, posés sur l'image
bruit = np.zeros((N, 2), np.float32)
def met(f, y, g, pan=0.):
    k = int(f / 30 * SR); y = (y / (np.abs(y).max() + 1e-9) * db(g))[:N - k]
    bruit[k:k + len(y), 0] += y * np.cos((pan + 1) * np.pi / 4) * 1.414; bruit[k:k + len(y), 1] += y * np.sin((pan + 1) * np.pi / 4) * 1.414
def ceram(f0, d=.05, dur=.2):                                       # une pièce de céramique mate posée sur une table
    L = int(dur * SR); t = np.arange(L) / SR
    y = sum(a * np.sin(2 * np.pi * f0 * r * t + rng.random() * 6) * np.exp(-t / (d / r ** .7)) for r, a in ((1, 1), (1.83, .5), (2.91, .28), (4.2, .12))) + .5 * filtre(rng.normal(0, 1, L), 2600) * np.exp(-t / .006)
    return filtre(y, 4200)
def frotte(dur, a, b, forme=1.6, att=.15):                          # un glissement doux
    L = int(dur * SR); x = rng.normal(0, 1, L); y = np.zeros(L); K = 24
    for i in range(K):
        u, z = i * L // K, (i + 1) * L // K; fc = a * (b / a) ** (i / K); y[u:z] = filtre(x, (fc * .7, fc * 1.4), 'band')[u:z]
    t = np.linspace(0, 1, L); return y * np.minimum(1, t / att) * (1 - t) ** forme
def doigt(): L = int(.12 * SR); t = np.arange(L) / SR; return np.sin(2 * np.pi * 175 * t * (1 + .3 * np.exp(-t / .008))) * np.exp(-t / .022) + .3 * filtre(rng.normal(0, 1, L), 1800) * np.exp(-t / .005)
def touche(): L = int(.05 * SR); t = np.arange(L) / SR; return filtre(rng.normal(0, 1, L), (1100, 3600), 'band') * np.exp(-t / .007) + .4 * np.sin(2 * np.pi * rng.uniform(260, 330) * t) * np.exp(-t / .009)
for f, h, p in zip(CH, (300, 270, 330, 285, 350, 235), (-.3, .35, -.4, .4, .1, 0)): met(f, ceram(h), -13 if f != 96 else -11, p)
for i in range(6): met(126 + i * 1.1, ceram(300 + 22 * i, .04), -15 + (i == 5) * 2, -.4 + .16 * i)
for i in range(6): met(152 + i * 4.2, ceram(400 + 26 * i, .03, .12), -23, .4 - .15 * i)
met(222, ceram(190, .06), -18); met(300, ceram(210, .06), -20, .3)
for k in range(6): met(368 + 16 * k, doigt(), -15, (.25, .4, .25, -.25, -.4, -.25)[k])
met(596, ceram(240, .05), -18); met(784, ceram(200, .06), -20)
for f, p in ((828, -.4), (833, .4), (838, -.2)): met(f, ceram(260, .04), -20, p)
met(912, doigt(), -14)
for i in range(26): met(914 + i * .8 + rng.uniform(-.2, .2), touche(), rng.uniform(-30, -25), rng.uniform(-.4, .4))
for f, p in ((1084, .1), (1108, -.1), (1132, 0)): met(f, ceram(230, .05), -19, p)
for f, p in ((1298, .35), (1330, -.1), (1376, -.35), (1424, .3), (1540, .15)): met(f, doigt(), -15, p)
for f in (1376, 1424): met(f, ceram(330, .035), -19, -.2)

# --- le mixage
duck = np.ones(N)                                                   # les nappes et la kora respirent avec la grosse caisse
env = np.abs(piste['kick']).max(1); env = np.maximum.accumulate(env.reshape(-1, 1)[:, 0] * 0) + env
a = np.exp(-1 / (.11 * SR)); e = lfilter([1 - a], [1, -a], (env > .12).astype(float) * 5); duck = 1 - .5 * np.clip(e, 0, 1)
def fx(p, *c): return Pedalboard(list(c))(piste[p].T, SR).T
salle = Reverb(room_size=.32, damping=.6, wet_level=.16, dry_level=.9, width=.9)
S_ = {
    'kora': fx('kora', HighpassFilter(140), PeakFilter(320, 2, .8), HighShelfFilter(3000, -3), Delay(delay_seconds=3 * D, feedback=.22, mix=.13), salle) * .56 * (.55 + .45 * duck[:, None]),
    'log': fx('log', HighpassFilter(34), LowShelfFilter(80, 1.5), PeakFilter(700, 2, .8), Compressor(-16, 3, 4, 90)) * .92,
    'kick': fx('kick', HighpassFilter(32), LowpassFilter(5200)) * .5,
    'clap': fx('clap', HighpassFilter(350), HighShelfFilter(4500, -5), Reverb(room_size=.2, damping=.7, wet_level=.16, dry_level=.9)) * .42,
    'hat': fx('hat', HighpassFilter(4200), HighShelfFilter(8000, -5)) * .44,
    'pad': fx('pad', HighpassFilter(170), HighShelfFilter(5000, -3), Reverb(room_size=.6, damping=.5, wet_level=.3, dry_level=.8)) * .36 * duck[:, None],
    'gm_mar': fx('gm_mar', HighpassFilter(120), HighShelfFilter(3000, -2), salle) * 1.15,
    'gm_perc': fx('gm_perc', HighpassFilter(180), HighShelfFilter(4000, -2), salle) * 2.6,
    'gm_ep': fx('gm_ep', HighpassFilter(180), HighShelfFilter(3000, -1), salle) * 1.4,
}
mus = sum(S_.values()); k = int(108.9 * B * SR); mus[k:] *= (np.clip(1 - np.linspace(0, 1, N - k) * (N - k) / SR / (END - 108.9 * B), 0, 1) ** 1.6)[:, None]
s0, s1 = int(7.5 * B * SR), int(8 * B * SR) - int(.012 * SR); r = int(.03 * SR)               # le souffle avant l'emboîtement
for s0, s1 in ((s0, s1), (int(31.55 * B * SR), int(32 * B * SR) - int(.012 * SR)), (int(97.55 * B * SR), int(98 * B * SR) - int(.012 * SR))):
    q = int(.012 * SR); g = np.ones(s1 + q - s0) * .06; g[:r] = np.linspace(1, .06, r); g[-q:] = np.linspace(.06, 1, q); mus[s0:s1 + q] *= g[:, None]
# le relief : chaque scène a son volume (en temps, en dB)
rel = [(0, -1), (7.9, 0), (8, .4), (14, 0), (20, -.6), (23, -1.6), (28, -.4), (31.5, .4), (32, 1.2), (37.8, 1), (38.2, -2.4), (45.5, -1.2), (46, .8), (53.8, .6), (54.2, -2.8), (57.5, -1.4), (58, .2), (64, -.4), (71.5, -.2), (72, 1), (79.8, .8), (80.2, -2.2), (83.8, -1.2), (84.2, -.8), (91.8, -.8), (92.2, -2.8), (96, -1.4), (97.5, .2), (98, 1.4), (112.5, 1)]
mus *= db(np.interp(np.arange(N) / SR / B, [a for a, _ in rel], [b for _, b in rel]))[:, None]
mus = Pedalboard([Compressor(-17, 1.7, 14, 160), PeakFilter(260, -1, .8), PeakFilter(1250, -2.5, .9), HighShelfFilter(2600, -2, .6)])(mus.astype(np.float32).T, SR).T
met_ = pyln.Meter(SR)
def limite(y, plafond):                                              # retient les crêtes sans les écraser : regarde 4 ms en avant, crêtes vraies (x 4)
    w = int(.004 * SR); fin = np.abs(resample_poly(y, 4, 1, axis=0)).max(1)[:4 * len(y)].reshape(-1, 4).max(1)
    g = np.minimum(1, db(plafond) / np.maximum(fin, 1e-9))
    g = uniform_filter1d(minimum_filter1d(g, 2 * w + 1), w); a = np.exp(-1 / (.09 * SR)); r = lfilter([1 - a], [1, -a], 1 - g)
    return y * np.minimum(g, 1 - r)[:, None]
def niveau(y, cible, plafond=-3.1):
    for _ in range(5): y = limite(y * db(cible - met_.integrated_loudness(y)), plafond)
    return y
mus = niveau(mus, -14.5); mix = niveau(mus * db(-1) + bruit * db(3.5), -14.)
L = int(round(END * SR)); mix = mix[:L]; mix[-int(.05 * SR):] *= np.linspace(1, 0, int(.05 * SR))[:, None]
sf.write(sys.argv[1], mus[:L], SR, 'PCM_24'); sf.write(sys.argv[2], bruit[:L], SR, 'PCM_24'); sf.write(sys.argv[3], mix, SR, 'PCM_24')
print('volume', round(met_.integrated_loudness(mix), 2), 'crête', round(20 * np.log10(np.abs(mix).max()), 2), 'durée', len(mix) / SR)
for n_, y in S_.items(): print(n_, round(20 * np.log10(np.sqrt((y ** 2).mean()) + 1e-9), 1), end='  ')

if len(sys.argv) > 4:                                               # une image pour contrôler : volume par temps, spectre
    from PIL import Image
    q = int(B * SR); v = [20 * np.log10(np.sqrt((mix[i:i + q] ** 2).mean()) + 1e-6) for i in range(0, L - q, q)]; print('\nvolume par temps', ' '.join(f'{x:.0f}' for x in v))
    w = 4096; h = L // 1600; x = mix.mean(1); f = np.array([np.abs(np.fft.rfft(x[i:i + w] * np.hanning(w))) for i in range(0, len(x) - w, h)]).T
    fr = np.geomspace(35, 16000, 420); idx = np.clip((fr / SR * w).astype(int), 1, w // 2 - 1); g = np.clip((20 * np.log10(f[idx] + 1e-6) + 45) / 95, 0, 1)
    Image.fromarray((g[::-1] * 255).astype('uint8')).save(sys.argv[4])
