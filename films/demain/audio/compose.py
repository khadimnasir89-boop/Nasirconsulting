"""Musique originale et bruitages de « Demain » (Nasir Consulting). 96 a la minute, fa majeur / re mineur, 72 temps = 45 s.
Idee : une phrase de kora de huit temps. Seule au debut, elle gagne un instrument a chaque service, eclate a l'aube, puis revient seule sur le logo.
Kora, tama, tambours, nappes, basse : synthetises ici. Cordes, choeur, cor, flute, marimba : banque FluidR3 GM (MIT).
Mer, grillons, vent, clavier, porte, declics : earshot (MIT). Usage : python compose.py <musique.wav> <bruits.wav> <mix.wav>"""
import sys, functools, pathlib, numpy as np, fluidsynth, soundfile as sf, pyloudnorm as pyln
from scipy.signal import lfilter, butter, sosfilt, resample_poly
from scipy.ndimage import minimum_filter1d, uniform_filter1d
from pedalboard import Pedalboard, Reverb, Compressor, HighpassFilter, LowpassFilter, HighShelfFilter, LowShelfFilter, PeakFilter, Delay, Distortion, Chorus
SR = 48000; B = .625; END = 45.; N = int((END + .3) * SR); FPS = 24; D = B / 4; SRC = pathlib.Path(__file__).parent / 'src'; rng = np.random.default_rng(11)
NN = {n: i for i, n in enumerate(['C', 'Db', 'D', 'Eb', 'E', 'F', 'Gb', 'G', 'Ab', 'A', 'Bb', 'B'])}; m = lambda s: s if not isinstance(s, str) else NN[s[:-1]] + 12 * (int(s[-1]) + 1); hz = lambda n: 440 * 2 ** ((m(n) - 69) / 12); db = lambda x: 10 ** (x / 20)
P = {k: np.zeros((N, 2), np.float32) for k in ('kora', 'tama', 'tamb', 'gros', 'hat', 'sub', 'nappe', 'arp', 'cuivre', 'gm_cordes', 'gm_basses', 'gm_choeur', 'gm_cor', 'gm_flute', 'gm_mar', 'gm_harpe', 'gm_timb')}
def pose(p, t, y, pan=0., g=1.):
    k = int(round(t * SR)); y = np.asarray(y, np.float32)
    if k < 0: y, k = y[-k:], 0
    y = y[:max(0, N - k)]
    if y.ndim == 1: y = np.stack([y * np.cos((pan + 1) * np.pi / 4), y * np.sin((pan + 1) * np.pi / 4)], 1) * 1.414
    P[p][k:k + len(y)] += y * g
filtre = lambda y, f, t='low', o=2: sosfilt(butter(o, np.array(f) / SR * 2, t, output='sos'), y)
T_ = lambda d: np.arange(int(d * SR)) / SR; fin = lambda t, r=.02: np.clip((t[-1] - t) / r, 0, 1)
@functools.lru_cache(None)
def corde(n, dur=2.0, brille=.5):
    f = hz(n); T = SR / f; L = int(dur * SR); Q = int(T - .5 - 1e-6); fr = T - .5 - Q; r = np.random.default_rng(m(n) * 7 + int(brille * 10)); x = np.zeros(L); e = filtre(r.uniform(-1, 1, Q + 2), min(.95 * SR / 2, 1400 + 7000 * brille)); q = max(1, int(Q * .17)); e = e - .9 * np.concatenate([np.zeros(q), e[:-q]]); x[:len(e)] = e
    g = 10 ** (-3 / (f * (1.35 + 300 / f))); h = np.convolve([.5, .5], [1 - fr, fr]) * g; a = np.zeros(Q + 3); a[0] = 1; a[Q:Q + 3] -= h; y = lfilter([1.], a, x); t = np.arange(L) / SR; y += .12 * np.sin(2 * np.pi * 190 * t) * np.exp(-t / .03) * np.abs(e).max(); y = filtre(y, 3400 + 2600 * brille) * np.minimum(1, t / .0012) * fin(t, .08); return (y / np.abs(y).max()).astype(np.float32)
def tama(f0, f1, dur=.42, v=1.):                                    # tambour d'aisselle : la note glisse
    t = T_(dur); f = f1 + (f0 - f1) * np.exp(-t / .055); ph = 2 * np.pi * np.cumsum(f) / SR; y = np.sin(ph) * np.exp(-t / (.13)) + .35 * np.sin(1.59 * ph) * np.exp(-t / .06) + .5 * filtre(rng.normal(0, 1, len(t)), (900, 4200), 'band') * np.exp(-t / .006); return np.tanh(1.5 * y) * fin(t) * v
def peau(f, d, cl, v=1., dur=.5):                                   # tambour a main : corps, claque
    t = T_(dur); y = sum(a * np.sin(2 * np.pi * f * r * t * (1 + .10 * np.exp(-t / .015))) * np.exp(-t / (d / r ** .8)) for r, a in ((1, 1), (1.59, .45), (2.14, .30), (2.65, .16))) + cl * filtre(rng.normal(0, 1, len(t)), (1400, 7000), 'band') * np.exp(-t / .012); return np.tanh(1.3 * y) * fin(t) * v
def grave(v=1., f=44, dur=1.5, bruit=.35):                         # grand tambour de cinema
    t = T_(dur); ph = 2 * np.pi * np.cumsum(f + 95 * np.exp(-t / .028)) / SR; y = np.tanh(1.9 * np.sin(ph)) * np.exp(-t / .42) + bruit * filtre(rng.normal(0, 1, len(t)), 900) * np.exp(-t / .06) * 2.2 + .3 * np.sin(2 * np.pi * 132 * t) * np.exp(-t / .09); return y * fin(t, .2) * v
def grain(v=1., d=.03, f=(5200, 12000)): t = T_(.11); return filtre(rng.normal(0, 1, len(t)), f, 'band') * np.minimum(1, t / .003) * np.exp(-t / d) * v
def nappe(notes, dur, v, f0, f1, att=.4, rel=1.2, det=8):
    t = T_(dur + rel); L = len(t); o = np.zeros((L, 2))
    for n in notes:
        for k, c in enumerate((-det, -det * .4, det * .35, det * .9)): f = hz(n) * 2 ** (c / 1200); o[:, k % 2] += 2 * ((f * t + rng.random()) % 1) - 1
    K = 60; y = np.zeros_like(o); zi = [np.zeros((1, 2)) for _ in range(2)]
    for i in range(K):
        a, z = i * L // K, (i + 1) * L // K; sos = butter(2, f0 * (f1 / f0) ** min(1, (i + .5) / K * (dur + rel) / dur) / SR * 2, output='sos')
        for c in range(2): y[a:z, c], zi[c] = sosfilt(sos, o[a:z, c], zi=zi[c])
    e = np.minimum(1, t / att) ** 1.4 * np.clip((dur + rel - t) / rel, 0, 1) ** 1.4; return y * e[:, None] * v / len(notes)
def pince(n, v=1., f=2600, d=.16):                                  # note breve de synthetiseur
    t = T_(.5); s = 2 * ((hz(n) * t) % 1) - 1 + .6 * (2 * ((hz(n) * 1.004 * t) % 1) - 1); y = filtre(s, f); z = filtre(s, f * .3); e = np.exp(-t / d); return (y * e ** 2 + z * e) * np.minimum(1, t / .002) * fin(t) * v * .5
def cuivre(n, dur, v=1.):                                           # souffle grave de cuivres
    t = T_(dur); s = sum(2 * ((hz(n) * r * t + rng.random()) % 1) - 1 for r in (1, 1.004, .996, .5, 2.003)); e = np.minimum(1, t / .06) * np.exp(-t / (dur * .45)) * fin(t, .3); y = np.zeros_like(s); zi = np.zeros((1, 2)); K = 30; L = len(t)
    for i in range(K): a, z = i * L // K, (i + 1) * L // K; y[a:z], zi = sosfilt(butter(2, (160 + 1500 * np.exp(-(i / K) * 3.2)) / SR * 2, output='sos'), s[a:z], zi=zi)
    return np.tanh(1.6 * y * e) * v * .5
class GM:
    def __init__(s, prog, nom, pan=0., vib=True): s.e, s.prog, s.nom, s.pan, s.x = [], prog, nom, pan, []
    def n(s, beat, notes, v=80, dur=1.):
        for x in (notes if isinstance(notes, (list, tuple)) else [notes]): t = max(0, beat * B + rng.uniform(-1, 1) * .003); s.e += [(t, 1, m(x), int(np.clip(v + rng.uniform(-3, 3), 1, 127))), (t + dur * B, 0, m(x), 0)]
    def ex(s, beat, v): s.x.append((beat * B, 2, 0, int(np.clip(v, 0, 127))))
    def souffle(s, a, b, v0, v1, k=24): [s.ex(a + (b - a) * i / k, v0 + (v1 - v0) * i / k) for i in range(k + 1)]
    def rend(s):
        fs = fluidsynth.Synth(samplerate=float(SR), gain=.6); fs.setting('synth.reverb.active', 0); fs.setting('synth.chorus.active', 0); i = fs.sfload('/usr/share/sounds/sf2/FluidR3_GM.sf2'); fs.program_select(0, i, 0, s.prog); out, pos = [], 0
        for t, on, x, v in sorted(s.e + s.x, key=lambda q: (q[0], q[1] if q[1] != 2 else -1)):
            k = min(N, int(t * SR))
            if k > pos: out.append(fs.get_samples(k - pos)); pos = k
            fs.cc(0, 11, v) if on == 2 else fs.noteon(0, x, v) if on else fs.noteoff(0, x)
        if N > pos: out.append(fs.get_samples(N - pos))
        a = np.concatenate(out).astype(np.float32).reshape(-1, 2)[:N] / 32768; fs.delete(); P[s.nom] += a * np.array([np.cos((s.pan + 1) * np.pi / 4), np.sin((s.pan + 1) * np.pi / 4)], np.float32) * 1.414
cor_, bas_, cho, cor, flu, mar, har, tim = GM(48, 'gm_cordes', .1), GM(43, 'gm_basses', -.1), GM(52, 'gm_choeur'), GM(60, 'gm_cor', -.25), GM(73, 'gm_flute', .2), GM(12, 'gm_mar', .2), GM(46, 'gm_harpe', -.3), GM(47, 'gm_timb')
AC = {'Dm': ('D1', ['D3', 'A3', 'E4', 'F4'], ['D4', 'A4', 'F4', 'C5', 'A4', 'E5']), 'Bb': ('Bb0', ['F3', 'Bb3', 'D4', 'A4'], ['D4', 'Bb4', 'F4', 'D5', 'A4', 'F5']), 'Gm': ('G1', ['G3', 'Bb3', 'D4', 'A4'], ['D4', 'G4', 'Bb4', 'D5', 'A4', 'F5']), 'Am': ('A1', ['E3', 'A3', 'C4', 'G4'], ['E4', 'A4', 'C5', 'E5', 'G4', 'C5']),
      'C': ('C1', ['E3', 'G3', 'D4', 'G4'], ['E4', 'G4', 'C5', 'E5', 'D5', 'G5']), 'F': ('F1', ['F3', 'A3', 'C4', 'G4'], ['F4', 'A4', 'C5', 'F5', 'G4', 'A5']), 'CE': ('E1', ['E3', 'G3', 'C4', 'G4'], ['E4', 'G4', 'C5', 'E5', 'G5', 'C5']), 'Cs': ('C1', ['F3', 'G3', 'C4', 'Bb4'], ['F4', 'G4', 'C5', 'F5', 'Bb4', 'G5'])}
THEME = [(0, 'C5', 1), (1, 'F5', .5), (1.5, 'G5', .5), (2, 'E5', 1.5), (3.5, 'C5', .5), (4, 'D5', 1), (5, 'F5', .5), (5.5, 'A5', .5), (6, 'G5', 1), (7, 'F5', 1)]
def theme(x, joue, a=0, z=8, h=0, lent=1.):
    for o, n, d in THEME:
        if a <= o < z: joue(x + (o - a) * lent, m(n) + h, d * lent)
kora_ = lambda v, pan=-.15, br=.5: (lambda b, n, d: pose('kora', b * B + rng.uniform(-.002, .002), corde(n, 2.2, br), pan, v))
def vagues(x, c, n=16, v=.5, ordre=(0, 1, 2, 3, 4, 5), pas=1, br=.35):       # les cordes de la kora qui roulent
    for i in range(0, n, pas): k = ordre[(i // pas) % len(ordre)]; pose('kora', (x + i / 4) * B + (D * .10 if i % 2 else 0) + rng.uniform(-.002, .002), corde(m(AC[c][2][k]), 2., br), (-.6, .45, -.3, .6, .1, -.45)[k], v * (1 if i % 4 == 0 else .72))
def tapis(x, c, dur, v=.5, f0=400, f1=1200, **k): pose('nappe', x * B, nappe(AC[c][1], dur * B, v, f0, f1, **k))
def cordes(x, c, dur, v=70, h=0, bas=True): cor_.n(x, [m(q) + h for q in AC[c][1]], v, dur * .98); bas_.n(x, m(AC[c][0]) + 12, v + 6, dur * .98) if bas else None
def sousb(x, c, dur, v=.7): t = T_(dur * B); n = m(AC[c][0]); f = hz(n + (12 if n < 28 else 0)); y = np.tanh(1.3 * (np.sin(2 * np.pi * f * t) + .25 * np.sin(4 * np.pi * f * t))) * np.minimum(1, t / .03) * fin(t, .06); pose('sub', x * B, y, 0, v)
def basse(x, c, motif, v=1.):
    n = m(AC[c][0]); n += 12 if n < 28 else 0
    for i, o, g, d in motif: t = T_(d * D); f = hz(n + o); y = np.tanh(1.6 * (np.sin(2 * np.pi * f * t * (1 + .3 * np.exp(-t / .008))) + .3 * np.sin(4 * np.pi * f * t))) * np.minimum(1, t / .004) * np.exp(-t / (d * D * .8)) * fin(t, .02); pose('sub', (x + i / 4) * B, y, 0, g * v)
M1 = ((0, 0, 1, 3), (3, 0, .7, 2), (6, 12, .6, 2), (8, 0, .9, 3), (11, 7, .6, 2), (14, 12, .6, 2))
def tambours(x, n=16, v=1., gros=(0, 10), claque=(4, 12), tam=(3, 6, 7, 11, 14), hat=1., tm=()):
    for i in range(n):
        t = (x + i / 4) * B + (D * .10 if i % 2 else 0); j = i % 16
        if j in gros: pose('gros', t, grave(v * (1. if j == gros[0] else .7), 46, .9), 0)
        if j in claque: pose('tamb', t, peau(330, .07, 1.1, v * .8), .12); pose('tamb', t + .011, peau(246, .09, .8, v * .5), -.2)
        if j in tam: pose('tamb', t, peau((196, 220, 174, 262, 196)[i % 5], .12, .25, v * (.62 if i % 2 else .75)), (-.35, .3, -.1, .4, -.25)[i % 5])
        if j in tm: pose('tama', t, tama(*((300, 190), (210, 330), (360, 240))[i % 3]), .35, v * .7)
        if hat: pose('hat', t, grain(hat * (.9 if i % 4 == 2 else .42 if i % 2 else .6), .045 if i % 4 == 2 else .022), .25)
def arpege(x, c, n=16, v=.5, f0=900, f1=2600):
    for i in range(n): k = i % 6; pose('arp', (x + i / 4) * B, pince(m(AC[c][2][(0, 2, 1, 3, 2, 5)[k]]) + (12 if i % 8 > 5 else 0), v * (1 if i % 4 == 0 else .7), f0 * (f1 / f0) ** (i / n)), (-.5, .5)[i % 2] * .7)
# A. la baie (0-8) : bourdon, vagues de kora, premiere note du theme quand le mot arrive
tapis(0, 'Dm', 4, .62, 180, 700, att=.9); tapis(4, 'Bb', 4, .66, 300, 1100, att=.6); sousb(0, 'Dm', 4, .42); sousb(4, 'Bb', 3.6, .5); cor_.souffle(0, 7.5, 30, 92); cordes(0, 'Dm', 4, 58); cordes(4, 'Bb', 4, 66); vagues(1, 'Dm', 12, .34, pas=2); vagues(4, 'Bb', 14, .42, pas=1)
pose('gros', 3 * B, grave(.9, 40, 2.2, .2)); cor.souffle(2.8, 7, 60, 100); cor.n(3, ['D3', 'A3'], 78, 1); cor.n(4, ['F3', 'D4'], 82, 3); har.n(3, ['D3', 'A3', 'E4', 'A4'], 72, 3); [har.n(6.5 + i * .16, n, 62 + 4 * i, 1.4) for i, n in enumerate(['F4', 'A4', 'C5', 'D5', 'F5', 'A5'])]
# B. anonyme (8-14) : presque rien, une kora qui cherche
tapis(8, 'Gm', 3, .42, 260, 420, att=.05, rel=.5); tapis(11, 'Am', 3, .42, 260, 600, att=.2, rel=.4); sousb(8, 'Gm', 2.8, .5); sousb(11, 'Am', 2.6, .5); cor_.ex(8, 74); cor_.n(8, ['G3', 'D4'], 58, 2.9); cor_.n(11, ['A3', 'E4'], 58, 2.9)
for o, n in ((0, 'D5'), (.75, 'Bb4'), (1.5, 'G4'), (3, 'E5'), (3.75, 'C5'), (4.5, 'A4')): pose('kora', (8 + o) * B, corde(n, 2.4, .3), -.1, .55)
for i in range(22): pose('hat', (8 + i / 4) * B, grain(.35 if i % 4 == 2 else .18, .02), .3)
for o in (0, 1.5, 3, 4.5): pose('tamb', (8 + o) * B, peau(98, .16, .05, .7), -.1)
# C. strategie (14-20) : le trait arrive, tout se cale sur lui
tapis(14, 'Bb', 1.7, .5, 300, 2600, att=.5, rel=.04); cor_.souffle(14, 15.7, 40, 118); cor_.n(14, ['F3', 'Bb3', 'D4', 'F4', 'A4'], 74, 1.7); [pose('hat', (14 + i / 4) * B, grain(.2 + .07 * i, .02), .3) for i in range(7)]; [tim.n(14.75 + i / 8, 'Bb2', 50 + 7 * i, .12) for i in range(8)]
H1 = 15.75
pose('gros', H1 * B, grave(1.25, 40, 2.4, .5)); pose('cuivre', H1 * B, cuivre('Bb1', 2.6, 1.)); cor_.ex(H1, 112); cordes(H1, 'Bb', 1.25, 92); cordes(17, 'C', 1.5, 92); cordes(18.5, 'Dm', 1.5, 96); cor.ex(H1, 112); cor.n(H1, ['Bb3', 'F4'], 98, 1.2); cor.n(17, ['C4', 'G4'], 98, 1.4); cor.n(18.5, ['D4', 'A4'], 102, 1.5)
for x, c, n in ((16, 'Bb', 4), (17, 'C', 6), (18.5, 'Dm', 6)): arpege(x, c, n, .55, 900, 2400); basse(x, c, [q for q in M1 if q[0] < n], .95)
tambours(16, 14, .95, gros=(0, 6, 8), claque=(4, 12), tam=(2, 3, 5, 7, 10, 11, 13), tm=(6, 13)); pose('sub', H1 * B, np.sin(2 * np.pi * np.cumsum(hz('Bb1') * np.ones(int(.5 * B * SR))) / SR), 0, .8); [pose('tamb', (19.5 + i / 8) * B, peau(200 + 30 * i, .08, .5, .6 + .12 * i), -.3 + .2 * i) for i in range(4)]
# D. branding (20-28) : le theme, au large
for x, c in ((20, 'F'), (22, 'CE'), (24, 'Dm'), (26, 'Bb')): tapis(x, c, 2, .55, 900, 1700, att=.08, rel=.4); cordes(x, c, 2, 82); vagues(x, c, 8, .36); basse(x, c, [q for q in M1 if q[0] < 8], .95); arpege(x, c, 8, .26, 1200, 1800)
cor_.ex(20, 98); theme(20, kora_(1., -.1, .6)); flu.ex(20, 100); theme(20, lambda b, n, d: flu.n(b, n, 86, d)); tambours(20, 32, .85, gros=(0, 10), claque=(8,), tam=(3, 6, 11, 14), tm=(5, 13)); pose('gros', 20 * B, grave(1.1, 40, 2.2, .4))
pose('gros', 25 * B, grave(.8, 44, 1.6, .3)); cho.ex(25, 104); cho.n(25, ['F4', 'A4', 'D5'], 84, 2.8); har.n(25, ['D5', 'F5', 'A5', 'D6'], 88, 2)
# E. le site (28-34) : la ville s'eteint, une lumiere reste
tapis(28, 'Gm', 3, .55, 1500, 320, att=.05, rel=.3); tapis(31, 'Bb', 3, .5, 320, 1500, att=.5, rel=.1); sousb(28, 'Gm', 2.9, .62); sousb(31, 'Bb', 2.8, .55); cor_.souffle(28, 31, 84, 50); cordes(28, 'Gm', 3, 66, bas=False); cor_.souffle(31, 34, 54, 108); cordes(31, 'Bb', 2.9, 70, bas=False)
for o, n in ((0, 'D5'), (.5, 'G5'), (1, 'A5'), (2, 'F5'), (3, 'D5'), (3.5, 'F5'), (4, 'A5'), (5, 'C6')): pose('kora', (28 + o) * B, corde(n, 2.6, .45), .15, .6); mar.n(28 + o, m(n) - 12, 58, .6)
for i in range(24): pose('hat', (28 + i / 4) * B, grain((.5 if i % 4 == 2 else .22) * (1 if i < 6 else .55), .02), .3)
tambours(28, 6, .7, gros=(0,), claque=(), tam=(3,), hat=0); [pose('hat', (33 + i / 8) * B, grain(.25 + .07 * i, .02), .2) for i in range(8)]
# F. l'experience (34-40) : tout pres, trois notes pour trois marches
tapis(34, 'F', 3, .42, 500, 900, att=.15, rel=.5); tapis(37, 'Bb', 3, .50, 600, 1900, att=.4, rel=.1); cor_.ex(34, 74); cordes(34, 'F', 3, 60); cor_.souffle(37, 40, 74, 112); cordes(37, 'Bb', 2.9, 72); flu.ex(34, 92); theme(34, lambda b, n, d: flu.n(b, n - 12 + 0, 74, d), 0, 4); vagues(34, 'F', 24, .34, pas=2)
for f, n in ((539.5, 'F5'), (543, 'A5'), (546.5, 'C6')): mar.n(f / 15, [n, m(n) - 12], 98, 1.2); pose('kora', f / 24, corde(n, 2.4, .6), .2, .7)
mar.n(566 / 15, ['F4', 'A4', 'D5'], 84, 1.4); [pose('tamb', (34 + o) * B, peau(150, .13, .12, .55), -.25) for o in (0, .75, 1.5, 2, 2.75, 3.5, 4, 4.75, 5.5)]; [pose('tama', (34 + o) * B, tama(*q), .3, .42) for o, q in ((1.75, (300, 200)), (3.25, (220, 320)), (5.25, (240, 380)))]
# G. les reseaux (40-46) : ca part dans toutes les directions
pose('gros', 40 * B, grave(1., 38, 2.6, .25)); cho.ex(40, 92)
for x, c, n in ((40, 'Dm', 2), (42, 'Bb', 2), (44, 'C', 2)): tapis(x, c, n, .6, 800 + 200 * (x - 40), 1700 + 350 * (x - 40), att=.06, rel=.2); arpege(x, c, 8, .42 + .06 * (x - 40), 1100, 3400); cordes(x, c, n, 80 + 3 * (x - 40)); cho.n(x, [m(q) + 12 for q in AC[c][1][1:]], 70 + 4 * (x - 40), n); basse(x, c, [q for q in M1 if q[0] < 8], .85)
cor_.souffle(40, 46, 78, 118); tambours(41, 20, .8, gros=(0, 8), claque=(), tam=(1, 2, 3, 5, 6, 7, 9, 10, 11, 13, 14, 15), tm=(3, 11)); [mar.n(40 + i / 2, AC[('Dm', 'Bb', 'C')[i // 4]][2][(i * 2) % 6], 74 + 2 * i, .4) for i in range(12)]
# H. la recherche (46-52) : on retient son souffle, puis on trouve
tapis(46, 'Gm', 2, .45, 1700, 420, att=.02, rel=.3); sousb(46, 'Gm', 2.2, .55); cor_.ex(46, 60); cordes(46, 'Gm', 2.2, 60, bas=False); [pose('hat', (46 + i / 4) * B, grain(.42 if i % 4 == 2 else .2, .02), .3) for i in range(9)]; [pose('kora', (46 + o) * B, corde(n, 1.8, .35), -.2, .5) for o, n in ((0, 'D5'), (.75, 'F5'), (1.5, 'A5'))]
H2 = 724.5 / 15
pose('gros', H2 * B, grave(.95, 42, 1.8, .4)); 
for x, c, n in ((48.25, 'Am', 1.25), (49.5, 'Bb', 1.25), (50.75, 'Cs', 1.2)): tapis(x, c, n, .55, 700 + 300 * (x - 48), 1500 + 600 * (x - 48), att=.05, rel=.04); cordes(x, c, n, 82 + 4 * (x - 48)); basse(x, c, [q for q in M1 if q[0] < 5], .9); arpege(x, c, 5, .45, 1200, 3600)
cor_.souffle(48.2, 51.8, 80, 122); [pose('tamb', (49.5 + i / 4) * B, peau(170 + 14 * i, .09, .4 + .05 * i, .5 + .06 * i), (-1) ** i * .3) for i in range(9)]; [tim.n(50.5 + i / 8, 'C3', 54 + 5 * i, .12) for i in range(10)]; [pose('hat', (50 + i / 8) * B, grain(.2 + .035 * i, .02), .2) for i in range(14)]
# I. l'aube (52-60) : le theme, tout l'orchestre
pose('gros', 52 * B, grave(1.4, 38, 2.8, .5)); pose('cuivre', 52 * B, cuivre('F1', 3., 1.1))
for x, c, n in ((52, 'F', 2), (54, 'CE', 2), (56, 'Dm', 2), (58, 'Bb', 1), (59, 'C', .8)): tapis(x, c, n, .72, 1400, 2800, att=.04, rel=.25 if x < 59 else .03); cordes(x, c, n, 100); cho.n(x, [m(q) + 12 for q in AC[c][1]], 92, n); basse(x, c, [q for q in M1 if q[0] < n * 4], 1.); arpege(x, c, int(n * 4), .42, 1800, 3200); vagues(x, c, int(n * 4), .30)
cor_.ex(52, 118); cho.ex(52, 112); cor.ex(52, 116); theme(52, kora_(.95, -.1, .65)); theme(52, lambda b, n, d: cor.n(b, n - 12, 104, d)); theme(52, lambda b, n, d: cor_.n(b, n, 104, d)); flu.ex(52, 112); theme(52, lambda b, n, d: flu.n(b, n + 12, 92, d)); tambours(52, 30, 1.05, gros=(0, 6, 10), claque=(4, 12), tam=(2, 3, 5, 7, 9, 11, 13, 14, 15), tm=(7, 15), hat=1.1); [tim.n(59 + i / 8, 'C3', 70 + 6 * i, .12) for i in range(6)]
# J. la marque (60-72) : l'accord, puis la kora seule
pose('gros', 60 * B, grave(1.3, 41, 3.2, .4)); tapis(60, 'F', 4, .60, 2400, 700, att=.01, rel=2.4); tapis(64, 'Bb', 3, .40, 700, 900, att=.6, rel=1.4); tapis(67, 'F', 3.2, .44, 900, 380, att=.5, rel=1.6); sousb(60, 'F', 4, .6); cor_.ex(60, 112); cor_.souffle(60.5, 70, 104, 26, 40); cordes(60, 'F', 4, 92); cordes(64, 'Bb', 3, 74); cordes(67, 'F', 3.6, 70); cho.ex(60, 100); cho.souffle(60.5, 64, 96, 20); cho.n(60, ['F4', 'A4', 'C5', 'F5'], 84, 3.8); har.n(60, ['F3', 'C4', 'F4', 'A4', 'C5', 'F5'], 92, 4)
theme(61, kora_(.95, -.05, .5), 0, 8, 0, .72); [pose('kora', (67 + i * .25) * B, corde(n, 3., .5), -.3 + .15 * i, .75 - .06 * i) for i, n in enumerate(['F4', 'C5', 'F5', 'A5', 'C6'])]; mar.n(996 / 15, ['F4', 'A4', 'C5'], 86, 2); [pose('tamb', (62 + o) * B, peau(150, .13, .1, .42), -.2) for o in (0, .75, 1.5, 2, 2.75, 3.5)]
[x.rend() for x in (cor_, bas_, cho, cor, flu, mar, har, tim)]
# ---------------------------------------------------------------- bruits
FX = {k: np.zeros((N, 2), np.float32) for k in ('fond', 'net')}
def met(f, y, g, pan=0., bus='net', brut=False):
    """f : image du film ; g : niveau de crete en dB ; pan : nombre ou (depart, arrivee)"""
    y = np.asarray(y, np.float64); y = y / (np.abs(y).max() + 1e-9) * db(g) if not brut else y * db(g); k = int(round(f / FPS * SR)); y = y[max(0, -k):]; k = max(k, 0); y = y[:max(0, N - k)]; pa = np.linspace(*pan, len(y)) if isinstance(pan, tuple) else pan
    if y.ndim == 1: y = np.stack([y * np.cos((pa + 1) * np.pi / 4), y * np.sin((pa + 1) * np.pi / 4)], 1) * 1.2
    FX[bus][k:k + len(y)] += y
def lit(n): y, sr = sf.read(SRC / f'{n}.wav', always_2d=True); y = resample_poly(y, SR, sr, axis=0) if sr != SR else y; return y if y.shape[1] == 2 else np.repeat(y, 2, 1)
def lieu(n, f0, f1, g, fi=.6, fo=.6, dep=0.):
    y = lit(n); L = int((f1 - f0) / FPS * SR); k = int(dep * SR); y = np.concatenate([y] * (2 + (L + k) // len(y)))[k:k + L]; t = np.arange(L) / SR; met(f0, y / np.sqrt((y ** 2).mean()) * (np.clip(t / fi, 0, 1) * np.clip((t[-1] - t) / fo, 0, 1))[:, None], g, bus='fond', brut=True)
def souffle(dur, a, b, c=None, pic=.6, larg=1.6, forme=2.2):         # passage d'air : la hauteur suit a -> b -> c, le volume culmine a pic
    L = int(dur * SR); x = rng.normal(0, 1, L); y = np.zeros(L); K = 48; zi = np.zeros((1, 4)) if False else None; u = np.linspace(0, 1, K); c = c or b; f = np.where(u < pic, a * (b / a) ** (u / pic), b * (c / b) ** ((u - pic) / (1 - pic)))
    w = np.hanning(2 * L // K + 2)
    for i in range(K):
        s, e = max(0, (i - 1) * L // K), min(L, (i + 1) * L // K); q = x[max(0, s - 400):e]; z = filtre(q, (f[i] / larg, min(f[i] * larg, 20000)), 'band')[-(e - s):]; y[s:e] += z * np.interp(np.arange(e - s), [0, (e - s) / 2, e - s], [0, 1, 0])
    t = np.linspace(0, 1, L); return y * np.where(t < pic, (t / pic) ** forme, ((1 - t) / (1 - pic)) ** (forme * .8))
def moteur(dur, f0, f1, k=.5, v=1.):                                 # ronron des anneaux, avec effet de passage
    t = T_(dur); s = 1 / (1 + np.exp((t - dur * k) * 14 / dur)); f = f1 + (f0 - f1) * s; ph = 2 * np.pi * np.cumsum(f) / SR; y = (np.sin(ph) + .6 * np.sin(2.01 * ph) + .35 * np.sin(3.02 * ph + np.sin(ph * .05)) + .2 * np.sin(5 * ph)) * (1 + .25 * np.sin(2 * np.pi * 23 * t)); d = np.abs(t - dur * k) / dur; return y * 1 / (1 + (d * 7) ** 2) * np.minimum(1, t / .08) * fin(t, .1) * v
def eclat(f=2400, dur=1.2, n=9):                                     # etincelle claire
    t = T_(dur); return sum(np.sin(2 * np.pi * f * r * t + rng.random() * 6) * np.exp(-t / (.28 / r ** .7)) * a for r, a in zip(1 + np.sort(rng.random(n)) * 2.2, rng.uniform(.3, 1, n))) * np.minimum(1, t / .002)
def zap(dur, a, b): t = T_(dur); f = a * (b / a) ** (t / dur); y = np.sin(2 * np.pi * np.cumsum(f) / SR + 1.5 * np.sin(2 * np.pi * np.cumsum(f * 1.5) / SR)); return y * np.minimum(1, t / .01) * np.exp(-t / (dur * .5)) * fin(t)
lieu('mer', 0, 124, -34, .2, .5); lieu('mer', 420, 512, -36, .3, .4, 6); lieu('mer', 780, 900, -37, .3, .8, 11); lieu('grillons', 508, 600, -40, .4, .2); lieu('vent', 300, 420, -37, .2, .3); lieu('vent', 250, 300, -33, 1.6, .06, 5)
met(-2, moteur(2.6, 118, 74, .28), -15, (-.7, .5)); met(-3, souffle(1.9, 300, 1500, 500, .32), -12, (-.7, .6)); met(38, souffle(.5, 400, 2600, 900, .55), -24)
for f, p, g in ((140, (.2, .9), -12), (151, (-.2, -.9), -13), (170, (-.2, -.9), -12), (184, (.2, .9), -13), (199, (.1, .8), -13)): met(f - 13, souffle(.95, 350, 1900, 420, .55), g, p); met(f - 14, moteur(1.05, 190, 118, .55), g - 5, p)
met(210, moteur(1.2, 58, 56, .5) , -24); met(219, souffle(.72, 500, 5200, 7000, .96, 1.5, 2.6), -13, (.1, 0)); met(220, zap(.68, 240, 2100)[::-1], -24, (.3, 0)); met(236, eclat(1500), -17); met(236, zap(.35, 1900, 120), -17); t = T_(2.6); met(238, np.sin(2 * np.pi * np.cumsum(62 + 150 * (t / 2.6) ** 1.7) / SR) * (.4 + .6 * t / 2.6) * fin(t, .05) + .4 * np.sin(4.02 * np.pi * np.cumsum(62 + 150 * (t / 2.6) ** 1.7) / SR) * (t / 2.6), -17); met(262, souffle(1.55, 260, 1800, 2600, .97, 2., 1.6), -10); met(272, souffle(.8, 500, 2200, 700, .5), -17, (.9, -.9))
for k in range(3): met(303 + 19 * k, souffle(1.1, 900, 4200, 1600, .5, 1.5), -19, ((-.9, .9), (.9, -.9), (-.8, .8))[k])
for k in range(26): met(308 + k * 2.3 + rng.uniform(-.8, .8), eclat(rng.uniform(1800, 4200), .35, 4), rng.uniform(-38, -31), rng.uniform(-.8, .8))
met(374.5, eclat(2093, 1.8, 12), -19); met(374.5, lit('declic'), -24)
for k in range(8): met(421 + k * 1.75, eclat(700 + 130 * k, .16, 3), -33, -.5 + .14 * k)
for k in range(11): met(431 + k * 1.35, lit(f'pop_{k % 6 + 1}'), rng.uniform(-31, -26), rng.uniform(-.5, .5))
for k in range(7): met(448 + k * 3.2, lit(f'coupure_{k % 3 + 1}'), -20 - k * 1.1, (-1) ** k * .6)
t = T_(1.1); met(447, np.sin(2 * np.pi * np.cumsum(210 * np.exp(-t * 1.9) + 28) / SR) * np.exp(-t / .6) * np.minimum(1, t / .02), -15); met(473.5, lit('declic'), -20); met(478, souffle(1.25, 260, 2400, 900, .72), -13)
met(516, souffle(.7, 700, 2000, 1200, .5), -31); met(525, eclat(1700, .7, 5), -30, (-.3, .2)); [met(f, lit(f'pop_{k + 1}'), -21, .1 * k) for k, f in enumerate((539.5, 543, 546.5))]; met(546, lit('porte'), -15, .15); met(566, peau(120, .08, .1), -22, .15)
t = T_(3.7); met(600, (np.sin(2 * np.pi * 41 * t) + .5 * np.sin(2 * np.pi * 61.7 * t)) * np.minimum(1, t / .3) * fin(t, .5), -21, bus='fond')
for k in range(15): met(610 + k * 2.6 + rng.uniform(-1, 1), zap(rng.uniform(.3, .5), rng.uniform(300, 600), rng.uniform(1400, 2600)), rng.uniform(-33, -26), rng.uniform(-.9, .9))
met(616, souffle(1.7, 240, 2100, 500, .45), -13)
for k, f in enumerate((640, 645, 648, 650, 653, 655, 657, 659, 660, 662, 664, 666, 667, 670)): met(f, lit(f'pop_{k % 6 + 1}'), -22 - (k > 6) * 2, (-.5, .6, .2, .7, -.2, .5, .3)[k % 7])
y = lit('clavier'); met(701, y[:int(.82 * SR)] * np.clip((int(.82 * SR) - np.arange(int(.82 * SR))) / 900, 0, 1)[:, None], -19); met(724, lit('declic'), -17); met(724, souffle(.55, 900, 3600, 1500, .6, 1.5), -19, (-.7, .7)); met(724.5, eclat(1300, 1.0, 7), -21); met(733, souffle(1.35, 300, 2600, 800, .62), -13); met(752, eclat(1046, 2., 10), -26)
met(813, moteur(1.3, 150, 82, .5), -13, (.2, -.6)); met(812, souffle(1.25, 320, 2300, 500, .52), -10, (.2, -.6))
t = T_(2.05); g = 300 * 2 ** (1.55 * t / 2.05); met(837, (np.sin(2 * np.pi * np.cumsum(g) / SR) * .4 + filtre(rng.normal(0, 1, len(t)), (2500, 7000), 'band') * .25) * np.minimum(1, t / .3) * fin(t, .1), -30, (-.6, .5)); met(870, souffle(1.25, 400, 5200, 8000, .985, 1.6, 3.), -11)
met(900, eclat(1396, 2.4, 12), -20); met(909, souffle(.6, 500, 1500, 700, .5), -27); met(936, moteur(1.9, 124, 92, .5), -20, (-.9, .9)); met(937, souffle(1.8, 300, 1300, 420, .5), -20, (-.9, .9))
def klaxon(n, d): t = T_(d); return sum(np.tanh(2.2 * np.sin(2 * np.pi * hz(n) * r * t)) for r in (1, 1.26)) * np.minimum(1, t / .008) * fin(t, .03)
met(955, filtre(klaxon('C5', .11), 3200), -25, -.05); met(959, filtre(klaxon('F5', .20), 3200), -24, .1); met(983, souffle(.5, 700, 2200, 1100, .6), -29); met(996, lit('pop_2'), -17)
# ---------------------------------------------------------------- mixage
env = np.abs(P['gros']).max(1); a = np.exp(-1 / (.16 * SR)); duck = 1 - .45 * np.clip(lfilter([1 - a], [1, -a], (env > .25).astype(float) * 4), 0, 1)[:, None]
fx = lambda p, *c: Pedalboard(list(c))(P[p].T, SR).T; salle = lambda s=.72, w=.26, d=.45: Reverb(room_size=s, damping=d, wet_level=w, dry_level=.85, width=1.)
S_ = {'kora': fx('kora', HighpassFilter(130), PeakFilter(320, 1.5, .8), HighShelfFilter(3500, -2), Delay(delay_seconds=3 * D, feedback=.28, mix=.16), salle(.6, .24)) * .78, 'tama': fx('tama', HighpassFilter(110), salle(.4, .18)) * .55, 'tamb': fx('tamb', HighpassFilter(70), HighShelfFilter(5000, -3), Compressor(-16, 2.5, 6, 90), salle(.5, .20)) * .66,
      'gros': fx('gros', HighpassFilter(28), LowpassFilter(4200), LowShelfFilter(55, -3), PeakFilter(110, 3, .9), salle(.8, .16)) * .40, 'hat': fx('hat', HighpassFilter(4500), HighShelfFilter(9000, -3)) * .46, 'sub': fx('sub', HighpassFilter(32), Distortion(9), LowpassFilter(900), LowShelfFilter(58, -4), Compressor(-14, 3, 5, 90)) * .27, 'nappe': fx('nappe', HighpassFilter(150), HighShelfFilter(5000, -3), Chorus(rate_hz=.4, depth=.2, mix=.3), salle(.85, .35)) * .50 * duck,
      'arp': fx('arp', HighpassFilter(220), Delay(delay_seconds=3 * D, feedback=.36, mix=.25), salle(.7, .22)) * .46 * duck, 'cuivre': fx('cuivre', HighpassFilter(38), salle(.8, .22)) * .60, 'gm_cordes': fx('gm_cordes', HighpassFilter(120), HighShelfFilter(4500, -1), salle(.85, .34)) * 1.05 * (.4 + .6 * duck), 'gm_basses': fx('gm_basses', LowpassFilter(1800), salle(.7, .15)) * .95 * duck, 'gm_choeur': fx('gm_choeur', HighpassFilter(200), salle(.9, .42)) * .85,
      'gm_cor': fx('gm_cor', HighpassFilter(90), salle(.85, .34)) * .80, 'gm_flute': fx('gm_flute', HighpassFilter(250), HighShelfFilter(5000, -2), salle(.8, .32)) * .80, 'gm_mar': fx('gm_mar', HighpassFilter(150), salle(.6, .24)) * 1.05, 'gm_harpe': fx('gm_harpe', HighpassFilter(110), salle(.8, .32)) * .85, 'gm_timb': fx('gm_timb', HighpassFilter(40), salle(.7, .2)) * .75}
mus = sum(S_.values())
rel = [(0, -2.), (3, -.6), (7.6, 0), (8, -3.4), (13.8, -3.), (15.6, .4), (15.75, .8), (20, .2), (27.8, .2), (28.2, -2.2), (31, -3.4), (33.9, -.6), (34.1, -2.6), (38, -1.8), (39.9, 0), (40, -.4), (45.8, 1.), (46.1, -3.6), (48.2, -1.), (51.8, .8), (52, 1.8), (59.8, 2.), (60, 1.), (64, -1.), (72, -2.)]
mus *= db(np.interp(np.arange(N) / SR / B, [a for a, _ in rel], [b for _, b in rel]))[:, None]
for b, d in ((15.75, .10), (52, .12), (60, .09)):                     # un court silence avant les grands impacts
    s1 = int(b * B * SR); s0 = s1 - int(d * SR); q = int(.02 * SR); g = np.ones(s1 - s0) * .10; g[:q] = np.linspace(1, .10, q); mus[s0:s1] *= g[:, None]
k = int(69.2 * B * SR); mus[k:] *= (np.clip(1 - np.arange(N - k) / (END * SR - k), 0, 1) ** 1.5)[:, None]
mus = Pedalboard([HighpassFilter(26), Compressor(-18, 1.7, 18, 180), PeakFilter(280, -1.2, .8), PeakFilter(2600, -.6, .8), HighShelfFilter(4200, 2.2, .6)])(mus.astype(np.float32).T, SR).T
bruit = Pedalboard([HighpassFilter(32)])(FX['fond'].T, SR).T + Pedalboard([HighpassFilter(32), HighShelfFilter(9000, -2), Reverb(room_size=.65, damping=.5, wet_level=.20, dry_level=.9, width=1.)])(FX['net'].T, SR).T
mt = pyln.Meter(SR)
def limite(y, pl):
    w = int(.004 * SR); c = np.abs(resample_poly(y, 4, 1, axis=0)).max(1)[:4 * len(y)].reshape(-1, 4).max(1); g = np.minimum(1, db(pl) / np.maximum(c, 1e-9)); g = uniform_filter1d(minimum_filter1d(g, 2 * w + 1), w); a = np.exp(-1 / (.09 * SR)); return y * np.minimum(g, 1 - lfilter([1 - a], [1, -a], 1 - g))[:, None]
def niveau(y, c, pl=-1.6):
    for _ in range(5): y = limite(y * db(c - mt.integrated_loudness(y)), pl)
    return y
mus = niveau(mus, -15., -2.); mix = niveau(mus + bruit * db(1.5), -14.); L = int(round(END * SR)); out = []
for y in (mus, bruit, mix): y = y[:L].copy(); y[-int(.06 * SR):] *= np.linspace(1, 0, int(.06 * SR))[:, None]; out.append(y)
for f, y in zip(sys.argv[1:4], out): sf.write(f, y, SR, 'PCM_24')
mix = out[2]; pk = 20 * np.log10(np.abs(resample_poly(mix, 4, 1, axis=0)).max()); print('volume', round(mt.integrated_loudness(mix), 2), 'crete vraie', round(pk, 2), 'duree', len(mix) / SR); q = int(B * SR)
print('par temps, musique', ' '.join(f'{20*np.log10(np.sqrt((out[0][i:i+q]**2).mean())+1e-6):.0f}' for i in range(0, L - q + 1, q))); print('par temps, bruits ', ' '.join(f'{20*np.log10(np.sqrt((out[1][i:i+q]**2).mean())+1e-6):.0f}' for i in range(0, L - q + 1, q))); print('  '.join(f'{n} {20*np.log10(np.sqrt((y**2).mean())+1e-9):.0f}' for n, y in S_.items()))
