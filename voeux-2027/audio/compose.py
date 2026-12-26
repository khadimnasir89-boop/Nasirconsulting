"""Musique originale du film « Vœux 2027 » : kora, balafon, basse, percussions, choeur.
100 BPM, fa majeur. Les temps forts tombent sur les images de scene.ts (1 temps = 18 images).
Usage : python compose.py <sortie.wav> [stems/]   (FluidR3_GM.sf2, licence MIT)"""
import sys, os, random
import numpy as np
import fluidsynth
import soundfile as sf
from scipy.signal import butter, sosfilt
from pedalboard import Pedalboard, Reverb, Compressor, HighpassFilter, LowpassFilter, HighShelfFilter, LowShelfFilter, PeakFilter, Limiter, Gain, Delay, Chorus

SR = 48000
B = 0.6                       # un temps
END = 942 / 30                # durée du film
SF2 = '/usr/share/sounds/sf2/FluidR3_GM.sf2'
random.seed(2027)
N = {n: i for i, n in enumerate(['C', 'Db', 'D', 'Eb', 'E', 'F', 'Gb', 'G', 'Ab', 'A', 'Bb', 'B'])}
def m(s):  # 'F4' -> note midi
    return N[s[:-1]] + 12 * (int(s[-1]) + 1)

class Part:
    def __init__(s, prog, bank=0, gain=1.0, pan=0.0, human=0.006, drums=False):
        s.ev, s.prog, s.bank, s.gain, s.pan, s.human, s.drums = [], prog, bank, gain, pan, human, drums
    def note(s, beat, note, vel=80, dur=1.0, h=None):
        note = m(note) if isinstance(note, str) else note
        t = beat * B + random.uniform(-1, 1) * (s.human if h is None else h)
        v = int(np.clip(vel + random.uniform(-5, 5), 1, 127))
        t = max(0.0, t)
        s.ev += [(t, 1, note, v), (t + dur * B, 0, note, 0)]
    def render(s):
        fs = fluidsynth.Synth(samplerate=float(SR), gain=0.6)
        fs.setting('synth.reverb.active', 0); fs.setting('synth.chorus.active', 0); fs.setting('synth.polyphony', 256)
        sid = fs.sfload(SF2)
        ch = 9 if s.drums else 0
        fs.program_select(ch, sid, 128 if s.drums else s.bank, s.prog)
        out, pos = [], 0
        total = int((END + 0.5) * SR)
        for t, on, n, v in sorted(s.ev, key=lambda e: (e[0], e[1])):
            k = min(total, int(t * SR))
            if k > pos: out.append(fs.get_samples(k - pos)); pos = k
            fs.noteon(ch, n, v) if on else fs.noteoff(ch, n)
        if total > pos: out.append(fs.get_samples(total - pos))
        a = np.concatenate(out).astype(np.float32).reshape(-1, 2) / 32768
        fs.delete()
        l, r = np.cos((s.pan + 1) * np.pi / 4) * 1.414, np.sin((s.pan + 1) * np.pi / 4) * 1.414
        return a * np.array([l, r], dtype=np.float32) * s.gain

# --- corde pincée (Karplus-Strong) : l'attaque nylon de la kora ---
def pluck(f, dur, vel, bright=0.5):
    n = int(dur * SR); p = SR / f; L = int(p); frac = p - L
    rng = np.random.default_rng(int(f * 10) + int(vel))
    ex = rng.uniform(-1, 1, L)
    sos = butter(1, min(0.45, (1800 + 5200 * bright * vel / 127) / SR * 2) , output='sos'); ex = sosfilt(sos, ex)
    k = int(L * 0.18); ex = ex - np.roll(ex, k)                 # point d'attaque près du chevalet
    y = np.zeros(n + L + 2); y[:L] = ex
    g = 0.5 ** (1 / (f * (0.55 + 260 / f)))                      # décroissance
    # boucle par blocs d'une période
    i = L
    while i < n + L:
        e = min(i + L - 1, n + L)
        a = y[i - L:e - L]; b = np.concatenate([[y[i - L - 1] if i - L - 1 >= 0 else 0.0], a[:-1]])
        y[i:e] = g * ((1 - 0.5 * 0.62) * a + 0.5 * 0.62 * b)
        i = e
    # accord juste : la boucle a une période de L + 0,31 échantillon, on rééchantillonne vers la vraie période
    y = np.interp(np.arange(n) * (L + 0.31) / p, np.arange(len(y)), y)
    y /= np.max(np.abs(y)) + 1e-9
    y[-200:] *= np.linspace(1, 0, 200)
    return y * (vel / 127) ** 1.4
def kora_ks(events, pan_spread=0.5):
    out = np.zeros((int((END + 0.5) * SR) + SR, 2), np.float32)
    for t, on, n, v in events:
        if not on: continue
        f = 440 * 2 ** ((n - 69) / 12)
        y = pluck(f, 1.6, v)
        # corps de calebasse : deux résonances larges
        for fc, q, g in ((210, 120, 0.8), (430, 180, 0.4)):
            y = y + g * sosfilt(butter(1, [(fc - q / 2) / SR * 2, (fc + q / 2) / SR * 2], 'band', output='sos'), y)
        p = np.clip((n - 66) / 24, -1, 1) * pan_spread
        k = int(t * SR); y = y[:len(out) - k]
        out[k:k + len(y), 0] += y * np.cos((p + 1) * np.pi / 4)
        out[k:k + len(y), 1] += y * np.sin((p + 1) * np.pi / 4)
    return out[:int((END + 0.5) * SR)]

kora, bala, bass, pad, choir, tom, perc, shk, clap = (Part(46, gain=1.0, pan=-0.12), Part(12, gain=1.0, pan=0.28), Part(33, gain=1.0),
    Part(89, gain=0.8), Part(52, gain=0.7), Part(116, gain=1.0), Part(0, drums=True, gain=1.0, pan=-0.2), Part(0, drums=True, gain=1.0, pan=0.35), Part(0, drums=True, gain=1.0, pan=0.1))

CH = {  # basse, pouce droit, index (kumbengo)
    'F':  (['F2', 'C3'], ['F3', 'A3', 'C4'], ['F4', 'A4', 'C5', 'D5']),
    'C':  (['C2', 'G2'], ['E3', 'G3', 'C4'], ['E4', 'G4', 'C5', 'D5']),
    'Dm': (['D2', 'A2'], ['F3', 'A3', 'D4'], ['F4', 'A4', 'C5', 'D5']),
    'Bb': (['Bb1', 'F2'], ['F3', 'Bb3', 'D4'], ['F4', 'Bb4', 'C5', 'D5']),
    'Gm': (['G2', 'D3'], ['G3', 'Bb3', 'D4'], ['G4', 'Bb4', 'C5', 'D5']),
    'C7': (['C2', 'G2'], ['E3', 'Bb3', 'C4'], ['E4', 'G4', 'Bb4', 'C5']),
}
def kumbengo(b0, ch, beats=2, v=70, dense=1.0):
    lo, mid, hi = CH[ch]
    pat = [(0, lo[0], 1.0), (0.5, mid[1], .75), (0.75, hi[1], .8), (1.0, mid[2], .8), (1.25, hi[2], .7), (1.5, lo[1], .85), (1.75, hi[3], .82)]
    if dense > 0.8: pat += [(0.25, hi[0], .62)]
    for r in range(int(np.ceil(beats / 2))):
        for o, n, k in pat:
            b = r * 2 + o
            if b < beats: kora.note(b0 + b, n, v * k, 1.6)
def run(b0, notes, step=0.125, v0=58, v1=86, part=None):
    for i, n in enumerate(notes): (part or kora).note(b0 + i * step, n, v0 + (v1 - v0) * i / max(1, len(notes) - 1), 1.4, 0.003)
def chordpad(b0, ch, beats, v=50, part=None):
    lo, mid, hi = CH[ch]
    for n in mid + hi[:2]: (part or pad).note(b0, n, v, beats * 1.02, 0.0)
def bassline(b0, ch, v=84, beats=2, busy=True):
    lo = CH[ch][0]
    bass.note(b0, lo[0], v, 0.7)
    if busy: bass.note(b0 + 0.75, lo[0], v * .7, 0.2); bass.note(b0 + 1.0, lo[1], v * .82, 0.45); bass.note(b0 + 1.5, lo[0], v * .85, 0.4)
# percussions : 36 grosse caisse, 62 conga étouffée, 63 ouverte, 64 grave, 70 maracas, 82 shaker, 39 clap, 37 cerclage, 54 tambourin
def groove(b0, beats, v=70, kick=True):
    for b in range(int(beats)):
        x = b0 + b
        if kick and b % 2 == 0: perc.note(x, 36, v * 1.05, .3); perc.note(x + 0.75, 36, v * .62, .3)
        for o, n, k in ((0, 64, .8), (0.25, 62, .42), (0.5, 63, .72), (0.75, 62, .5)) if b % 2 == 0 else ((0, 62, .5), (0.25, 63, .62), (0.5, 63, .8), (0.75, 64, .74)):
            perc.note(x + o, n, v * k, .3)
def shaker(b0, beats, v=50):
    for i in range(int(beats * 4)): shk.note(b0 + i / 4, 82, v * (1.0 if i % 4 == 2 else .55 if i % 2 else .74), .2)
def claps(b0, beats, v=70):
    for b in range(int(beats)):
        if b % 2 == 1: clap.note(b0 + b, 39, v, .3)

# ===== 1. la nuit : 2026, 3, 2, 1 =====
tom.note(0, 'F2', 84, 2); tom.note(0, 'C3', 60, 2)
for i, b in enumerate((2, 4, 6)):                      # chaque chiffre tombe
    tom.note(b, 'F2', 92 + i * 8, 1.8); tom.note(b, 'C3', 70 + i * 8, 1.8)
    perc.note(b, 64, 78 + i * 10, .4); perc.note(b, 37, 58 + i * 6, .2)
    kora.note(b, ['C5', 'D5', 'E5'][i], 84 + i * 6, 2, .002); kora.note(b, ['C4', 'D4', 'E4'][i], 74 + i * 6, 2, .002)
for b in range(8):                                     # le temps qui passe
    kora.note(b + .5, 'C4', 48 + b * 3, 1); kora.note(b + .75, 'G4', 40 + b * 3, 1)
    if b % 2: kora.note(b, 'C3', 54 + b * 3, 1)
chordpad(0, 'C7', 7.6, 40)
for i in range(16): shk.note(4 + i / 4, 82, 24 + i * 2.6, .2)
for i, x in enumerate(np.concatenate([np.arange(6.5, 7, .25), np.arange(7, 7.75, .125)])): perc.note(x, 63 if i % 2 else 62, 44 + i * 6, .15, .002)
run(7.0, ['C4', 'E4', 'G4', 'Bb4', 'C5', 'E5'], .125, 56, 92)
# ===== 2. minuit : 2027 =====
tom.note(8, 'F2', 122, 3); tom.note(8, 'F1', 110, 3); clap.note(8, 57, 62, 4)
for c, b in (('F', 8), ('Bb', 10)):
    kumbengo(b, c, 2, 90); chordpad(b, c, 2, 62); chordpad(b, c, 2, 52, choir); bassline(b, c, 100)
kumbengo(12, 'C', 1, 72); chordpad(12, 'C', 1.4, 46)
groove(8, 4, 88); shaker(8, 4.5, 62); claps(8, 4, 84)
TH = [(0, 'A4'), (.5, 'C5'), (1, 'D5'), (1.75, 'C5'), (2, 'D5'), (2.5, 'F5'), (3, 'D5'), (3.5, 'C5')]
for o, n in TH: bala.note(8 + o, n, 96, .8); bala.note(8 + o, m(n) - 12, 70, .8)
run(12.25, ['F5', 'D5', 'C5', 'A4', 'G4', 'F4', 'D4', 'C4'], .125, 78, 44)   # on passe dans le 0
# ===== 3. le jour : les vœux =====
seq = [(14, 'Dm'), (16, 'Bb'), (18, 'F'), (20, 'C'), (22, 'Dm'), (24, 'Bb'), (26, 'F'), (28, 'C'), (30, 'Dm'), (32, 'Bb'), (34, 'Gm')]
for i, (b, c) in enumerate(seq):
    kumbengo(b, c, 2, 64 + i * 2.0, .5 if b < 18 else 1); chordpad(b, c, 2, 38 + i * 1.4)
    if b >= 18: bassline(b, c, 74 + i * 1.6, busy=b >= 22)
    if b >= 30: chordpad(b, c, 2, 38 + i, choir)
shaker(18, 19.5, 40); groove(22, 8, 50, False); groove(26, 4, 34); groove(30, 6, 66); claps(30, 6, 56)
# le chant du balafon, une réponse par vœu, sur l'image
for b, ns in ((18, [(1.25, 'C5'), (1.5, 'D5'), (2, 'F5'), (3, 'C5')]), (22, [(0, 'D5'), (.5, 'C5'), (1.25, 'A4'), (2.5, 'F4'), (3, 'G4')]),
              (26, [(.5, 'A4'), (1, 'C5'), (1.5, 'D5'), (2.5, 'C5'), (3, 'G4')]), (30, [(0, 'D5'), (.5, 'F5'), (1, 'G5'), (2, 'F5'), (2.5, 'D5'), (3, 'C5')])):
    for o, n in ns: bala.note(b + o, n, 70 + (b - 18) * 1.2, .9)
perc.note(18.0, 37, 40, .2)                                      # l'aiguille se pose
perc.note(28.55, 37, 58, .2)                                     # le bouton est pressé
for x, n in ((31.05, 62), (31.55, 63)): perc.note(x, n, 74, .2)    # les gens arrivent
# les barres montent
for i, (b, n) in enumerate(((34, 'G4'), (34.5, 'Bb4'), (35, 'D5'), (35.5, 'F5'))): bala.note(b, n, 78 + i * 6, .8); bala.note(b, m(n) - 12, 62 + i * 6, .8)
kumbengo(36, 'C', 2, 82); chordpad(36, 'C', 2, 54); chordpad(36, 'C', 2, 50, choir); bassline(36, 'C', 92)
groove(36, 2, 74); claps(36, 2, 60)
# ===== 4. la flèche part =====
chordpad(38, 'Bb', 2, 50); chordpad(38, 'Bb', 2, 46, choir); chordpad(40, 'C7', 1.7, 58); chordpad(40, 'C7', 1.7, 54, choir)
for i, x in enumerate(np.arange(38, 41.62, .25)): perc.note(x, 63 if i % 2 else 62, 44 + i * 3.2, .15, .002); shk.note(x, 82, 40 + i * 4, .2)
for i, x in enumerate(np.arange(40, 41.62, .125)): perc.note(x, 64 if i % 3 == 0 else 62, 50 + i * 4.2, .12, .002)
for i, x in enumerate((38, 39, 40, 40.5, 41, 41.25, 41.5)): tom.note(x, 'F2', 62 + i * 8, .8)
run(38, ['Bb3', 'D4', 'F4', 'D4', 'F4', 'Bb4', 'F4', 'Bb4', 'C5', 'Bb4', 'C5', 'D5', 'C5', 'D5', 'F5', 'D5'], .125, 58, 78)
run(40, ['E4', 'G4', 'Bb4', 'C5', 'E5', 'G5', 'Bb5', 'C6', 'D6', 'E6', 'G6', 'Bb6', 'C7'], .125, 74, 104)
bass.note(38, 'Bb1', 84, 1.9); bass.note(40, 'C2', 92, 1.6)
# ===== 5. bonne et heureuse année =====
tom.note(42, 'F2', 124, 3); tom.note(42, 'F1', 114, 3); clap.note(42, 57, 72, 5)
for b, c in ((42, 'F'), (44, 'Bb'), (46, 'C')):
    L = 1 if c == 'C' else 2
    kumbengo(b, c, L, 92); chordpad(b, c, L, 64); chordpad(b, c, L, 58, choir); bassline(b, c, 104, busy=L == 2)
groove(42, 5, 92); shaker(42, 5, 66); claps(42, 5, 88)
for o, n in TH + [(4, 'E5'), (4.5, 'G5')]: bala.note(42 + o, n, 100, .8); bala.note(42 + o, m(n) - 12, 76, .8)
# ===== 6. le logo : tout se pose =====
tom.note(47, 'F2', 104, 3); clap.note(47, 57, 44, 5)
for n, v in (('F2', 88), ('C3', 74), ('F3', 74), ('A3', 72), ('C4', 72), ('F4', 80), ('A4', 82), ('F5', 88)): kora.note(47, n, v, 5, .012)
chordpad(47, 'F', 3.6, 54); chordpad(47, 'F', 3.0, 44, choir); bass.note(47, 'F2', 92, 3.0)
bala.note(47, 'F5', 88, 1); bala.note(47, 'F4', 70, 1)
for o, n, v in ((1, 'C5', 62), (1.5, 'D5', 60), (2, 'F5', 64), (3, 'A5', 50)): kora.note(47 + o, n, v, 3)
shaker(47, 1.5, 34)

# ===== mixage =====
def fx(a, *p): return Pedalboard(list(p))(a.T.astype(np.float32), SR).T
db = lambda x: 10 ** (x / 20)
S = {}
harp, ks = kora.render(), kora_ks(kora.ev)
S['kora'] = fx(harp * db(-3) + ks[:len(harp)] * db(-9.5), HighpassFilter(70), PeakFilter(320, -2.5, .8), PeakFilter(2600, 2.5, .8), HighShelfFilter(8000, 2), Compressor(-20, 2.2, 8, 120))
S['balafon'] = fx(bala.render(), HighpassFilter(160), PeakFilter(900, 1.5, .8), HighShelfFilter(5000, 2.5), Compressor(-20, 2.5, 6, 100)) * db(-1)
S['basse'] = fx(bass.render(), LowpassFilter(1800), LowShelfFilter(90, 3), Compressor(-22, 3.5, 12, 120)) * db(-1)
S['nappe'] = fx(pad.render(), HighpassFilter(180), LowpassFilter(5200), Chorus(.4, .2, 9, 0, .35)) * db(-9)
S['choeur'] = fx(choir.render(), HighpassFilter(240), LowpassFilter(6500), Chorus(.5, .2, 8, 0, .3)) * db(-8)
S['tambour'] = fx(tom.render(), HighpassFilter(34), PeakFilter(70, 2, .8), Compressor(-18, 2.5, 15, 160)) * db(-1)
S['percu'] = fx(perc.render(), HighpassFilter(45), PeakFilter(350, -2, .9), HighShelfFilter(5000, 1), Compressor(-26, 4, 2, 80)) * db(-3)
S['shaker'] = fx(shk.render(), HighpassFilter(2200)) * db(-7)
S['clap'] = fx(clap.render(), HighpassFilter(500), HighShelfFilter(7000, -2)) * db(-11)
# équilibre : niveau moyen de chaque piste, mesuré là où elle joue
def level(a, target):
    w = int(.4 * SR); e = np.array([np.sqrt((a[i:i + w] ** 2).mean()) for i in range(0, len(a) - w, w)])
    on = e[e > e.max() * .12]
    return a * db(target) / (np.sqrt((on ** 2).mean()) + 1e-9)
for k, t in {'kora': -23.5, 'balafon': -26, 'basse': -22.5, 'nappe': -32, 'choeur': -32.5, 'tambour': -21.5, 'percu': -25, 'shaker': -35.5, 'clap': -33}.items(): S[k] = level(S[k], t)
send = {'kora': .30, 'balafon': .28, 'basse': .02, 'nappe': .3, 'choeur': .5, 'tambour': .22, 'percu': .16, 'shaker': .12, 'clap': .3}
wet = fx(sum(S[k] * v for k, v in send.items()), HighpassFilter(220), Reverb(room_size=.62, damping=.45, wet_level=1, dry_level=0, width=1), LowpassFilter(9000))
dry = sum(S.values())
if len(sys.argv) > 2:
    os.makedirs(sys.argv[2], exist_ok=True)
    for k, a in S.items(): sf.write(f'{sys.argv[2]}/{k}.wav', a, SR); print(f'{k:9s} rms {20*np.log10(np.sqrt((a**2).mean())+1e-9):6.1f}  crête {20*np.log10(np.abs(a).max()+1e-9):6.1f}')
mix = dry + wet * .9
n = int(END * SR); mix = mix[:n]
# un souffle avant minuit et avant la rafale : la musique s'arrête, puis revient
t = np.arange(n) / SR
for b, L in ((8, .10), (42, .17)):
    a, z = b * B - L, b * B - 0.006
    g = np.ones(n); k = (t >= a) & (t < z); g[k] = .06; g = np.convolve(g, np.ones(240) / 240, 'same'); mix = mix * g[:, None]
fade = np.clip((END - .12 - t) / 1.5, 0, 1) ** 1.4; mix = mix * fade[:, None]
mix = mix / np.abs(mix).max() * db(-3)
mix = fx(mix, HighpassFilter(30), LowShelfFilter(120, 2.5), PeakFilter(560, -3, .7), HighShelfFilter(5500, 4), Compressor(-14, 1.6, 25, 180))
import pyloudnorm as pyln
import subprocess
mix = mix * db(-14.6 - pyln.Meter(SR).integrated_loudness(mix))
sf.write(sys.argv[1] + '.tmp.wav', mix, SR, subtype='FLOAT')
subprocess.run(['ffmpeg', '-nostdin', '-v', 'error', '-y', '-i', sys.argv[1] + '.tmp.wav', '-af', 'aresample=192000,alimiter=limit=0.74:attack=2:release=80:level=false,aresample=48000', '-c:a', 'pcm_s24le', sys.argv[1]], check=True)
os.remove(sys.argv[1] + '.tmp.wav'); mix, _ = sf.read(sys.argv[1])
seg = {'nuit': (0, 8), '2027': (8, 12), 'passage': (12, 14), 'voeux 1': (14, 22), 'voeux 2': (22, 30), 'voeux 3': (30, 38), 'depart': (38, 42), 'annee': (42, 47), 'logo': (47, 52)}
for k, (x, y) in seg.items():
    q = mix[int(x * B * SR):int(y * B * SR)]; print(f'{k:9s} {20 * np.log10(np.sqrt((q ** 2).mean()) + 1e-9):6.1f} dB')
