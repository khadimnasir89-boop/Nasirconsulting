"""Musique originale de « Dimanche » (Nasir Consulting). 90 BPM, 1 temps = 20 images.
Contrebasse, pizzicati, guitare, balafon, flûte, balais. Les silences et les accents tombent sur les répliques de scene.ts.
Usage : python compose.py <sortie.wav>   (banque FluidR3_GM.sf2, licence MIT)"""
import sys, os, random, subprocess
import numpy as np
import fluidsynth, soundfile as sf, pyloudnorm as pyln
from scipy.signal import butter, sosfilt
from pedalboard import Pedalboard, Reverb, Compressor, HighpassFilter, LowpassFilter, HighShelfFilter, LowShelfFilter, PeakFilter, Chorus
SR = 48000; FB = 20; B = FB / 30; END = 1404 / 30
SF2 = '/usr/share/sounds/sf2/FluidR3_GM.sf2'
random.seed(11); rng = np.random.default_rng(11)
NN = {n: i for i, n in enumerate(['C', 'Db', 'D', 'Eb', 'E', 'F', 'Gb', 'G', 'Ab', 'A', 'Bb', 'B'])}
m = lambda s: NN[s[:-1]] + 12 * (int(s[-1]) + 1)
db = lambda x: 10 ** (x / 20)
T = dict(combien1=0, bissap=40, partout=90, seule=140, papier=180, histoire=240, nom=290, visage=340, voix=390, retour=450, combien2=480, recette=520, ahoui=590,
         dimanche=620, chezNous=710, dernier=760, une=820, trois=850, caisse=880, prix=920, peu=960, emballe=1000, rideau=1040, plonge=1140, claim=1150, lockup=1240)
b = {k: v / FB for k, v in T.items()}
class P:
    def __init__(s, prog, pan=0., drums=False, human=.005): s.e, s.prog, s.pan, s.d, s.h = [], prog, pan, drums, human
    def n(s, beat, note, vel=80, dur=.5, h=None):
        for x in (note if isinstance(note, (list, tuple)) else [note]):
            x = m(x) if isinstance(x, str) else x
            t = max(0, beat * B + random.uniform(-1, 1) * (s.h if h is None else h)); v = int(np.clip(vel + random.uniform(-4, 4), 1, 127))
            s.e += [(t, 1, x, v), (t + dur * B, 0, x, 0)]
    def r(s):
        fs = fluidsynth.Synth(samplerate=float(SR), gain=.6); fs.setting('synth.reverb.active', 0); fs.setting('synth.chorus.active', 0)
        i = fs.sfload(SF2); ch = 9 if s.d else 0; fs.program_select(ch, i, 128 if s.d else 0, s.prog)
        out, pos, tot = [], 0, int((END + .5) * SR)
        for t, on, x, v in sorted(s.e, key=lambda q: (q[0], q[1])):
            k = min(tot, int(t * SR))
            if k > pos: out.append(fs.get_samples(k - pos)); pos = k
            fs.noteon(ch, x, v) if on else fs.noteoff(ch, x)
        if tot > pos: out.append(fs.get_samples(tot - pos))
        a = np.concatenate(out).astype(np.float32).reshape(-1, 2) / 32768; fs.delete()
        return a * np.array([np.cos((s.pan + 1) * np.pi / 4), np.sin((s.pan + 1) * np.pi / 4)], np.float32) * 1.414
bass, pizz, gtr, bala, flute, pad, choir, bsn, brush, perc, shk, hit = (P(32), P(45, -.25), P(24, -.18), P(12, .3), P(73, .15, human=.01), P(48, 0), P(52, 0), P(70, .1),
    P(40, .1, True), P(0, -.1, True), P(0, .35, True), P(47))
CH = {'Dm': ('D2', 'A2', ['F3', 'A3', 'D4']), 'Gm': ('G2', 'D3', ['G3', 'Bb3', 'D4']), 'A7': ('A2', 'E2', ['G3', 'A3', 'Db4']), 'F': ('F2', 'C3', ['F3', 'A3', 'C4']),
      'Bb': ('Bb2', 'F2', ['F3', 'Bb3', 'D4']), 'C': ('C3', 'G2', ['E3', 'G3', 'C4']), 'Am': ('A2', 'E2', ['E3', 'A3', 'C4']), 'D7': ('D2', 'A2', ['Gb3', 'A3', 'C4']), 'C7': ('C3', 'G2', ['E3', 'Bb3', 'C4'])}
def tip(x, c, v=70, beats=2):                       # à pas de loup : contrebasse et pizzicati en contretemps
    lo, hi, tr = CH[c]
    for i in range(beats):
        bass.n(x + i, lo if i % 2 == 0 else hi, v + 14, .45); pizz.n(x + i + .5, tr, v - 6, .2)
def swing(x, c, v=70, beats=2, busy=True):          # guitare en arpège + contrebasse
    lo, hi, tr = CH[c]
    for i in range(beats):
        bass.n(x + i, lo if i % 2 == 0 else hi, v + 14, .7)
        for o, k in ((0, 0), (.25, 1), (.5, 2), (.75, 1)): 
            if busy or o in (0, .5): gtr.n(x + i + o, tr[k], v * (1 if o == 0 else .78), .9)
def bed(x, c, beats, v=44, part=None): (part or pad).n(x, CH[c][2] + [CH[c][2][0][:-1] + '4' if CH[c][2][0][:-1] + '4' not in CH[c][2] else CH[c][2][1]], v, beats * 1.02, 0)
def drum(x, beats, v=56, kick=True):
    for i in range(int(beats)):
        y = x + i
        if kick: brush.n(y, 36, v + (10 if i % 2 == 0 else -6), .2)
        if i % 2: brush.n(y, 38, v + 6, .2)
        for o, k in ((0, .7), (.5, 1), (.75, .5)): shk.n(y + o, 82, v * k * .9, .1)
def conga(x, beats, v=62):
    for i in range(int(beats)):
        for o, n, k in ((0, 64, .9), (.5, 62, .55), (.75, 63, .85)) if i % 2 == 0 else ((.25, 62, .5), (.5, 63, .9), (.75, 63, .7)): perc.n(x + i + o, n, v * k, .2)
def stab(x, notes, v=96): pizz.n(x, notes, v, .25, 0); hit.n(x, notes[0][:-1] + '2', v - 18, .5, 0); perc.n(x, 62, v - 26, .1, 0)

# --- hier : on marche sur la pointe des pieds
tip(0, 'Dm', 66); tip(2, 'Gm', 68, 2); tip(4, 'A7', 66, 1)
pizz.n(b['partout'] + .2, ['A3', 'Db4', 'G4'], 78, .2); bsn.n(5.25, 'E3', 78, .4); bsn.n(5.75, 'Eb3', 76, .4); bsn.n(6.25, 'D3', 80, 1.1)
for i, n in enumerate(['A4', 'F4', 'D4', 'A3']): pizz.n(b['seule'] + .4 + i * .42, n, 58 - i * 5, .3)
# --- l'agence : la lumière s'ouvre
run = ['F4', 'G4', 'A4', 'C5', 'D5', 'F5', 'G5', 'A5']
for i, n in enumerate(run): bala.n(b['papier'] - .28 + i * .11, n, 58 + i * 5, .4, .002)
gtr.n(b['papier'] + .7, ['F3', 'C4', 'F4', 'A4'], 84, 2.4, .012); bass.n(b['papier'] + .7, 'F2', 92, 2.2); bed(b['papier'] + .7, 'F', 2.4, 46)
for i, (x, c) in enumerate(((12, 'F'), (14, 'Bb'), (16, 'C'), (18, 'Am'), (20, 'Bb'))):
    swing(x, c, 66 + i * 2, 2); bed(x, c, 2, 40 + i * 2)
swing(22, 'C7', 72, 1)
bass.n(14, 'Bb2', 60, .3)
drum(14.5, 2.5, 40, False); drum(17, 5.4, 52); conga(19.5, 3, 56)
for x, ns in ((12, [(0, 'A4'), (.5, 'C5'), (1, 'F5')]), (14.5, [(0, 'D5'), (.5, 'F5'), (1, 'Bb5')]), (17, [(0, 'E5'), (.5, 'G5'), (1, 'C6')]), (19.5, [(0, 'C5'), (.25, 'D5'), (.5, 'F5'), (1, 'A5'), (1.5, 'G5'), (2, 'F5')])):
    for o, n in ns: bala.n(x + o, n, 84, .6); bala.n(x + o, m(n) - 12, 58, .6)
for i, n in enumerate(reversed(run)): bala.n(b['retour'] - .25 + i * .1, n, 80 - i * 4, .3, .002)
# --- aujourd'hui : la même scène, en majeur
tip(24, 'F', 66, 2)
swing(26, 'F', 58, 2, False); swing(28, 'C', 58, 1, False); pizz.n(29.5, ['G4', 'C5'], 74, .2); pizz.n(30, ['Bb4', 'E5'], 78, .3)
for x, c, n in ((31, 'Bb', 2), (33, 'F', 1), (34, 'D7', 1.5), (35.5, 'Gm', 1.5), (37, 'C7', 1)):   # le souvenir : guitare, flûte, cordes
    lo, hi, tr = CH[c]; bass.n(x, lo, 66, n * .95); gtr.n(x, tr, 60, n, .014)
    for i in range(int(n * 2)): gtr.n(x + i * .5 + .25, tr[(i + 1) % 3], 50, .8)
    bed(x, c, n, 48)
for o, n, d, v in ((31, 'D5', .5, 66), (31.5, 'F5', .5, 68), (32, 'Bb5', 1, 74), (33, 'A5', .75, 72), (33.75, 'G5', .25, 64), (34, 'Gb5', .8, 70), (34.8, 'A5', .7, 70), (35.5, 'Bb5', .9, 74), (36.4, 'A5', .3, 66), (36.7, 'G5', .3, 64), (37, 'E5', 1, 66)): flute.n(o, n, v, d)
for i, c in enumerate(('F', 'Bb', 'C7')): swing(38 + i, c, 64, 1)
drum(38, 3, 46); bala.n(38, 'A4', 74, .4); bala.n(38.5, 'C5', 76, .4); bala.n(39, 'D5', 78, .4); bala.n(39.5, 'F5', 80, .4); bala.n(40, 'G5', 80, .4)
# l'enchère monte d'un cran à chaque réplique
stab(41, ['F3', 'A3', 'C4'], 86); stab(41.75, ['F3', 'A3', 'C4'], 62)
stab(42.5, ['G3', 'Bb3', 'D4'], 94); stab(43.25, ['G3', 'Bb3', 'D4'], 66)
stab(44, ['A3', 'Db4', 'E4', 'A4'], 106); hit.n(44, 'A1', 92, 1.5, 0)
for i in range(6): brush.n(44.9 + i * .125, 38, 44 + i * 6, .1, .002)
bsn.n(46.15, 'C3', 70, .3); bsn.n(46.55, 'E3', 72, .3); bsn.n(46.95, 'G3', 74, .5)                    # « Et pour le prix… » : suspendu
stab(48, ['Bb3', 'D4', 'F4', 'Bb4'], 104); hit.n(48, 'Bb1', 88, 1, 0)
tip(48.75, 'Bb', 60, 1)
for i, n in enumerate(['C5', 'D5', 'E5', 'G5']): bala.n(50.1 + i * .28, n, 72 + i * 4, .4)
for i, n in enumerate(['C4', 'E4', 'G4', 'Bb4', 'C5', 'E5', 'G5', 'Bb5']): gtr.n(51.05 + i * .11, n, 62 + i * 4, .8, .002)
# le rideau s'ouvre : tout l'orchestre
for x, c, n in ((52, 'F', 2), (54, 'Bb', 2), (56, 'C', 1)):
    swing(x, c, 84, n); bed(x, c, n, 62); bed(x, c, n, 54, choir)
hit.n(52, 'F1', 112, 2, 0); brush.n(52, 57, 60, 3); drum(52, 5, 70); conga(52, 5, 74)
for i in range(5):
    if i % 2: brush.n(52 + i, 39, 66, .1)
TH = [(0, 'A4'), (.5, 'C5'), (1, 'F5'), (1.75, 'E5'), (2, 'D5'), (2.5, 'F5'), (3, 'Bb5'), (3.5, 'A5'), (4, 'G5'), (4.5, 'E5')]
for o, n in TH: bala.n(52 + o, n, 98, .6); bala.n(52 + o, m(n) - 12, 72, .6); flute.n(52 + o, n, 60, .45)
# la conclusion : tout se retire, puis la fleur
bass.n(b['claim'], 'D2', 84, 2); bed(b['claim'], 'Dm', 2, 52); gtr.n(b['claim'], ['D3', 'A3', 'D4', 'F4'], 62, 2, .02)
gtr.n(b['claim'] + 1, ['Bb2', 'F3', 'D4'], 56, 1, .02)
x = b['claim'] + 2.25
bass.n(x, 'Bb2', 92, 1.3); bed(x, 'Bb', 1.3, 64); bed(x, 'Bb', 1.3, 58, choir); hit.n(x, 'Bb1', 84, 1.4, 0)
for i, n in enumerate(['D4', 'F4', 'Bb4', 'D5', 'F5', 'Bb5']): gtr.n(x + i * .09, n, 70 + i * 3, 1.6, .002)
flute.n(x + .1, 'F5', 72, .6); flute.n(x + .7, 'G5', 72, .5)
x = 61.2; bass.n(x, 'C3', 86, .75); bed(x, 'C7', .8, 60)
# le logo : retour à la maison
x = b['lockup']; bass.n(x, 'F2', 94, 3.4); bed(x, 'F', 4, 56); bed(x, 'F', 3.4, 46, choir); hit.n(x, 'F1', 92, 2, 0); gtr.n(x, ['F3', 'C4', 'F4', 'A4'], 84, 3, .014)
for o, n, v in ((.5, 'A4', 78), (1, 'C5', 80), (1.5, 'F5', 86), (2.3, 'C5', 66), (2.9, 'D5', 64), (3.5, 'F5', 70), (4.6, 'A5', 52)): bala.n(x + o, n, v, 1); gtr.n(x + o, m(n) - 12, v - 22, 1.4)
shk.n(x + 1, 82, 30, .1); shk.n(x + 2, 82, 26, .1)

# --- bruitages secs, faits de bruit filtré
fx = np.zeros((int((END + .5) * SR), 2), np.float32)
def noise(frame, dur, f0, f1, gain, att=.02, pan=0., shape=1.6):
    n = int(dur * SR); x = rng.normal(0, 1, n); y = np.zeros(n); K = 24
    for i in range(K):                                              # bande qui glisse de f0 à f1
        a, z = i * n // K, (i + 1) * n // K; fc = f0 * (f1 / f0) ** (i / K)
        y[a:z] = sosfilt(butter(2, [fc * .7 / SR * 2, min(.95, fc * 1.4 / SR * 2)], 'band', output='sos'), x)[a:z]
    t = np.linspace(0, 1, n); e = np.minimum(1, t * dur / att) * (1 - t) ** shape; y = y * e
    y = np.convolve(y, np.ones(3) / 3, 'same'); k = max(0, int(frame / 30 * SR)); y = (y / (np.abs(y).max() + 1e-9) * db(gain))[:len(fx) - k]
    fx[k:k + len(y), 0] += y * np.cos((pan + 1) * np.pi / 4); fx[k:k + len(y), 1] += y * np.sin((pan + 1) * np.pi / 4)
def tap(frame, f, gain, d=.07, pan=0.):
    n = int(.25 * SR); t = np.arange(n) / SR; y = np.sin(2 * np.pi * f * t * (1 + .25 * np.exp(-t / .01))) * np.exp(-t / d) + .35 * rng.normal(0, 1, n) * np.exp(-t / .004)
    y = sosfilt(butter(2, 3800 / SR * 2, output='sos'), y); k = int(frame / 30 * SR); y = y / np.abs(y).max() * db(gain)
    fx[k:k + n, 0] += y * np.cos((pan + 1) * np.pi / 4); fx[k:k + n, 1] += y * np.sin((pan + 1) * np.pi / 4)
noise(T['papier'] - 3, .95, 700, 2600, -19, .25); tap(T['papier'] + 18, 150, -12)            # le papier se déroule, la bouteille se repose
noise(T['nom'] - 3, .8, 2400, 1300, -23, .15)                                                # l'étiquette s'enroule
noise(T['visage'] + 2, .22, 900, 500, -19, .01); tap(T['visage'] + 9, 210, -15, .04)         # la coiffe
noise(T['voix'] - 4, .3, 1200, 700, -23, .05, .3)                                            # le téléphone arrive
noise(T['retour'] - 6, .8, 2400, 800, -19, .12)                                              # le papier remonte
noise(T['rideau'] - 1, 1.1, 500, 1500, -17, .12)                                             # le rideau
noise(T['plonge'] - 2, .42, 500, 1100, -22, .3, 0, .6)
for f in (T['une'] + 2, T['trois'] + 2): noise(f, .12, 800, 600, -26, .01)

FX = lambda a, *p: Pedalboard(list(p))(a.T.astype(np.float32), SR).T
def level(a, target):
    w = int(.3 * SR); e = np.array([np.sqrt((a[i:i + w] ** 2).mean()) for i in range(0, len(a) - w, w)]); on = e[e > e.max() * .15]
    return a * db(target) / (np.sqrt((on ** 2).mean()) + 1e-9)
S = {
    'basse': level(FX(bass.r(), LowpassFilter(2600), LowShelfFilter(100, 3), Compressor(-22, 3, 10, 120)), -22.5),
    'pizz': level(FX(pizz.r(), HighpassFilter(130), PeakFilter(2200, 4, .8), HighShelfFilter(6000, 4)), -23),
    'guitare': level(FX(gtr.r(), HighpassFilter(90), PeakFilter(260, -3, .9), HighShelfFilter(4500, 4), Compressor(-22, 2.4, 6, 110)), -24),
    'balafon': level(FX(bala.r(), HighpassFilter(150), HighShelfFilter(5000, 3), Compressor(-20, 2.4, 5, 90)), -24.5),
    'flute': level(FX(flute.r(), HighpassFilter(250), LowpassFilter(8500), Chorus(.6, .12, 8, 0, .25)), -27),
    'cordes': level(FX(pad.r(), HighpassFilter(200), LowpassFilter(6000)), -32), 'choeur': level(FX(choir.r(), HighpassFilter(250), LowpassFilter(6500)), -33),
    'basson': level(FX(bsn.r(), HighpassFilter(80), LowpassFilter(5000)), -24), 'balais': level(FX(brush.r(), HighpassFilter(45), Compressor(-22, 3, 4, 90)), -25.5),
    'percu': level(FX(perc.r(), HighpassFilter(70), Compressor(-24, 3, 3, 90)), -28), 'shaker': level(FX(shk.r(), HighpassFilter(2500)), -31.5), 'timbale': level(FX(hit.r(), HighpassFilter(35)), -24)}
send = dict(basse=.03, pizz=.3, guitare=.24, balafon=.28, flute=.45, cordes=.35, choeur=.5, basson=.3, balais=.16, percu=.18, shaker=.1, timbale=.25)
wet = FX(sum(S[k] * v for k, v in send.items()), HighpassFilter(240), Reverb(room_size=.5, damping=.5, wet_level=1, dry_level=0, width=1), LowpassFilter(9500))
n = int(END * SR); mix = (sum(S.values()) + wet * .85)[:n] + 0
t = np.arange(n) / SR
for fr, L in ((T['partout'] + 14, .12), (T['prix'] - 0, .1), (T['rideau'], .16)):   # souffles avant l'accent
    z = fr / 30; g = np.ones(n); g[(t >= z - L) & (t < z - .006)] = .05; mix *= np.convolve(g, np.ones(300) / 300, 'same')[:, None]
mix = FX(mix, HighpassFilter(32), LowShelfFilter(120, 1.5), PeakFilter(520, -2, .7), PeakFilter(3000, 4.5, .7), HighShelfFilter(5000, 6), Compressor(-14, 1.7, 20, 160))
mix = mix / np.sqrt((mix ** 2).mean()) * db(-18) + fx[:n] * db(2)
mix *= (np.clip((END - .15 - t) / 1.4, 0, 1) ** 1.3)[:, None]
mix = mix * db(-14.8 - pyln.Meter(SR).integrated_loudness(mix)); tmp = sys.argv[1] + '.t.wav'; sf.write(tmp, mix, SR, subtype='FLOAT')
subprocess.run(['ffmpeg', '-nostdin', '-v', 'error', '-y', '-i', tmp, '-af', 'aresample=192000,alimiter=limit=0.74:attack=2:release=80:level=false,aresample=48000', '-c:a', 'pcm_s24le', sys.argv[1]], check=True); os.remove(tmp)
if __name__ == '__main__':
    a, _ = sf.read(sys.argv[1]); ks = list(T)
    for i, k in enumerate(ks):
        q = a[int(T[k] / 30 * SR):int((T[ks[i + 1]] if i + 1 < len(ks) else 1404) / 30 * SR)]; print(k.ljust(9), round(20 * np.log10(np.sqrt((q ** 2).mean()) + 1e-9), 1), end=' | ')
