# Musique originale du film, ré mineur, 120 BPM : kora, balafon, sabar, basse, nappes. Tout est synthétisé ici.
import numpy as np, soundfile as sf, sys, os
sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
from scipy.signal import butter, sosfilt, fftconvolve, lfilter
SR = 48000; BT = .5; N = int(49.0*SR); R = np.random.default_rng(12)
bus = {k: np.zeros((N+SR*6, 2)) for k in ('kora', 'bala', 'drum', 'bass', 'pad', 'fx')}
def flt(x, kind, fc, o=2): return sosfilt(butter(o, np.array(fc)/(SR/2), kind, output='sos'), x, axis=0)
def hz(m): return 440*2**((m-69)/12)
def put(b, x, t, g=1., p=0.):
    if x.ndim == 1: a = (p+1)*np.pi/4; x = np.stack([x*np.cos(a), x*np.sin(a)], 1)*1.3
    i = int(t*SR); bus[b][i:i+len(x)] += x*g
_k = {}
def kora(m, v=1., d=2.2):
    key = (m, round(v, 1), d)
    if key not in _k:
        f = hz(m); n = int(d*SR); L = SR/f; P = int(L); fr = L-P; ex = np.zeros(n); b = R.uniform(-1, 1, P+1); b = np.convolve(b, np.ones(3)/3, 'same') if v < .8 else b
        pos = max(2, int(P*.13)); e = np.concatenate([b, np.zeros(P+1)]); e[pos:pos+P+1] -= b*.8; ex[:len(e)] = e
        g = .9965 if f < 400 else .994; a = np.zeros(P+3); a[0] = 1; w = .5
        # filtre en peigne amorti : retard fractionnaire et passe-bas dans la boucle
        c = np.convolve([1-w*.62, w*.62], [1-fr, fr])*g; a = np.zeros(P+len(c)); a[0] = 1; a[P:P+len(c)] -= c
        y = lfilter([1], a, ex); body = sum(np.exp(-np.arange(int(.12*SR))/SR/dd)*np.sin(2*np.pi*ff*np.arange(int(.12*SR))/SR)*gg for ff, dd, gg in ((182, .03, .5), (410, .018, .35), (790, .01, .2)))
        y = y+fftconvolve(y, body)[:n]*.035; y = flt(y, 'highpass', 90); y *= np.minimum(1, (n-np.arange(n))/(.08*SR)); _k[key] = y/np.abs(y).max()
    return _k[key]*v
def bala(m, v=1.):
    t = np.arange(int(.9*SR))/SR; f = hz(m); y = sum(g*np.sin(2*np.pi*f*r*t)*np.exp(-t/d) for r, g, d in ((1, 1, .20), (3.93, .32, .06), (9.1, .12, .02))); y += .10*np.sign(np.sin(2*np.pi*f*t))*np.exp(-t/.09)*.6
    k = flt(R.standard_normal(len(t)), 'bandpass', (900, 3800))*np.exp(-t/.006)*.7; return (y+k)*np.minimum(1, t/.001)*v*.6
def drum(kind, v=1.):
    t = np.arange(int(.7*SR))/SR; nz = R.standard_normal(len(t))
    if kind == 'kick': y = np.sin(2*np.pi*(47*t+ (150-47)*.028*(1-np.exp(-t/.028))))*np.exp(-t/.20); y = np.tanh(y*1.9)+flt(nz, 'bandpass', (2000, 6000))*np.exp(-t/.003)*.35
    if kind == 'gin': f = 92; y = np.sin(2*np.pi*(f*t+f*.7*.02*(1-np.exp(-t/.02))))*np.exp(-t/.16)+flt(nz, 'bandpass', (400, 1600))*np.exp(-t/.012)*.7
    if kind == 'tan': f = 285; y = (np.sin(2*np.pi*(f*t+f*.25*.01*(1-np.exp(-t/.01))))+.5*np.sin(2*np.pi*f*1.59*t)+.35*np.sin(2*np.pi*f*2.14*t))*np.exp(-t/.055)+flt(nz, 'bandpass', (1500, 5200))*np.exp(-t/.014)*1.3
    if kind == 'slap': f = 520; y = (np.sin(2*np.pi*f*t)+.6*np.sin(2*np.pi*f*1.72*t))*np.exp(-t/.028)+flt(nz, 'bandpass', (2400, 9000))*np.exp(-t/.020)*1.9
    if kind == 'clap': y = flt(nz, 'bandpass', (900, 4200))*(sum(np.where(t > d, np.exp(-(t-d)/.007), 0) for d in (0, .011, .021))+np.where(t > .03, np.exp(-(t-.03)/.075), 0)*.8)*1.6
    if kind == 'shk': y = flt(nz, 'highpass', 5500)*np.minimum(1, t/.018)*np.exp(-np.maximum(0, t-.018)/.028)*.6
    return y*v*(1+R.uniform(-.06, .06))
def bass(m, d, v=1.):
    t = np.arange(int((d+.12)*SR))/SR; f = hz(m); y = np.sin(2*np.pi*f*t)+.45*np.sin(4*np.pi*f*t+.4)+.22*np.tanh(3*np.sin(2*np.pi*f*t)); e = np.minimum(1, t/.006)*np.where(t < d, .55+.45*np.exp(-t/.14), 0); e = flt(e, 'lowpass', 60, 1); return np.tanh(y*e*1.2)*v
def pad(ms, d, v=1., c0=400, c1=1800, a=.8):
    t = np.arange(int((d+1.2)*SR))/SR; out = np.zeros((len(t), 2))
    for m in ms:
        for i, dt in enumerate((-.09, -.03, .04, .10)): f = hz(m+dt); ph = R.random(); s = 2*((f*t+ph) % 1)-1; p = (-.8, .5, -.4, .8)[i]; out += np.stack([s*(1-p), s*(1+p)], 1)*.25
    n = 24; o = np.zeros_like(out); L = len(t)//n+1; w = lambda c: flt(out, 'lowpass', c, 2)
    lo, hi_ = w(c0), w(c1); k = np.clip(t/d, 0, 1)[:, None]; y = lo*(1-k)+hi_*k; e = np.minimum(1, t/a)*np.clip((d+1.1-t)/1.1, 0, 1); return y*e[:, None]*v
def riser(d, v=1.):
    t = np.arange(int(d*SR))/SR; x = np.stack([R.standard_normal(len(t)) for _ in '12'], 1); a, b, c = flt(x, 'bandpass', (300, 900)), flt(x, 'bandpass', (1200, 3600)), flt(x, 'highpass', 5000); k = (t/d)[:, None]; return (a*(1-k)+b*k+c*k**3)*k**2.4*v
def hit(v=1.):
    t = np.arange(int(2.6*SR))/SR; y = np.tanh(2.2*np.sin(2*np.pi*(36.7*t+60*.05*(1-np.exp(-t/.05))))*np.exp(-t/.7)); z = np.stack([R.standard_normal(len(t)) for _ in '12'], 1); z = flt(z, 'lowpass', 2600)*np.exp(-t/.22)[:, None]*.55; return (y[:, None]+z)*v
B = lambda f: f/30   # images -> secondes
# accords (basse, notes de kora, nappe)
CH = {'Dm': (38, [62, 65, 69, 72, 74, 77, 81]), 'Bb': (34, [62, 65, 70, 74, 77, 82, 86]), 'F': (41, [60, 65, 69, 72, 77, 81, 84]), 'C': (36, [60, 64, 67, 72, 76, 79, 84]), 'Gm': (43, [62, 67, 70, 74, 79, 82, 86]), 'Am': (45, [60, 64, 69, 72, 76, 81, 84]), 'D': (38, [62, 66, 69, 74, 78, 81, 86])}
def groove(f0, beats, ch, lvl=1., dr=1., ko=1., ba=0., bs=1., pd=.5, clap=True, sh=1.):
    root, no = CH[ch]; t0 = B(f0)
    for s in range(beats*4):
        t = t0+s*BT/4+(.012 if s % 2 else 0); q = s % 16
        if dr:
            if q in (0, 6, 10): put('drum', drum('kick', .95 if q == 0 else .75), t, dr*lvl)
            if q in (3, 11, 14): put('drum', drum('gin', .55), t, dr*lvl, -.25)
            if q in (2, 5, 9, 15): put('drum', drum('tan', .34 if q != 5 else .46), t, dr*lvl, .35)
            if q in (7, 13): put('drum', drum('slap', .24), t, dr*lvl, .55)
            if clap and s % 8 == 4: put('drum', drum('clap', .42), t, dr*lvl, -.05)
        if sh: put('drum', drum('shk', (.20, .08, .14, .08)[s % 4]), t, sh*lvl, -.5)
        if ko:
            pat = [0, None, 3, 2, None, 4, None, 3, 5, None, 4, 3, None, 2, 4, None][q]
            if pat is not None: put('kora', kora(no[pat], .9 if s % 4 == 0 else .62), t, ko*lvl*.62, .30 if s % 3 else -.30)
            if s % 8 == 0: put('kora', kora(no[0]-12, .8, 2.6), t, ko*lvl*.5, -.1)
        if ba and q in (0, 3, 6, 8, 11, 14): put('bala', bala(no[[4, 5, 4, 6, 5, 3][(0, 3, 6, 8, 11, 14).index(q)]], .8), t, ba*lvl*.34, -.45)
    if bs:
        for s in range(beats*2):
            if s % 8 in (0, 3, 5, 6): put('bass', bass(root if s % 8 != 6 else root+7, .21 if s % 8 else .36), t0+s*BT/2, bs*lvl*.62)
    if pd: put('pad', pad([no[0], no[2], no[3], no[4]], beats*BT, 1, 500, 1700, .08), t0, pd*.13)
# 0-180 : pénombre, une kora seule, un choc sourd à chaque plat
put('pad', pad([38, 50, 57, 62, 65], 5.8, 1, 260, 1500, 1.6), 0, .15); put('fx', riser(1.1), .3, .10)
for b, m, v in ((1, 74, .7), (1.5, 72, .55), (2, 69, .7), (2.75, 65, .5), (3, 67, .6), (4, 62, .9), (4.5, 69, .6), (5, 74, .7), (5.5, 77, .8), (6.25, 76, .55), (7, 72, .9), (7.5, 69, .6), (8, 74, .7), (8.75, 77, .7), (9.25, 79, .7), (10, 81, .95), (10.5, 79, .7), (11, 77, .7), (11.25, 74, .6), (11.5, 72, .7), (11.75, 69, .7)): put('kora', kora(m, v, 2.8), b*BT, .72, .25*(-1)**int(b*4))
for f in (0, 60, 105, 150): put('fx', hit(.55 if f else .30), B(f), .42)
for f in (60, 75, 90, 105, 120, 135, 150, 165): put('drum', drum('gin', .5), B(f), .6, -.2)
put('fx', riser(1.0), B(150), .22)
for i in range(4): put('drum', drum('tan', .3+.1*i), B(165)+i*.0625*2, .8, .3)
# 180 : le thème
put('fx', hit(1), B(180), .5); groove(180, 4, 'Dm', pd=.7, ba=.0); groove(240, 4, 'Bb', pd=.7, ba=.7)
groove(300, 4, 'F', .92, pd=.45, ba=.6); groove(360, 4, 'C', .92, pd=.45, ba=.0); groove(420, 4, 'Dm', .95, pd=.5, ba=.8)
put('fx', riser(1.0), B(450), .20)
# 480-840 : quatre salles, quatre accords, six temps chacune
for f, c in ((480, 'Dm'), (570, 'Bb'), (660, 'F'), (750, 'C')):
    put('fx', hit(.9), B(f), .42); groove(f, 6 if f != 750 else 4, c, 1.05, ba=1., pd=.75)
for i, m in enumerate((74, 77, 81, 79, 77, 74)): put('bala', bala(m), B(480+i*15), .42, -.3)
for i, m in enumerate((74, 77, 82, 81, 77, 74)): put('bala', bala(m), B(570+i*15), .42, -.3)
for i, m in enumerate((72, 77, 81, 84, 81, 77)): put('bala', bala(m), B(660+i*15), .42, -.3)
for i, m in enumerate((72, 76, 79, 84)): put('bala', bala(m), B(750+i*15), .42, -.3)
put('pad', pad([60, 64, 67, 72, 79], 1.0, 1, 600, 5200, .02), B(810), .16); put('fx', riser(.92), B(811), .26)
# 840 : l'assiette, moitié moins vite
put('fx', hit(1), B(840), .55); put('pad', pad([50, 57, 62, 66, 69, 74], 1.5, 1, 2200, 700, .01), B(840), .22)
for i, m in enumerate((62, 66, 69, 74, 78, 81, 86)): put('kora', kora(m, .9, 3.0), B(840)+i*.045, .62, -.4+.13*i)
for i, m in enumerate((81, 78, 74, 76)): put('kora', kora(m, .7), B(862)+i*.125, .5, .2)
groove(885, 5, 'Gm', .85, clap=False, pd=.6, ba=.5); put('fx', riser(.6), B(942), .16)
# 960 : côté restaurant, plus sombre
put('fx', hit(1), B(960), .5)
for f, n, c in ((960, 5, 'Dm'), (1035, 6, 'Bb'), (1125, 5, 'Gm')):
    if f > 960: put('fx', hit(.8), B(f), .40)
    groove(f, n, c, .92, dr=.95, ko=.35, ba=.0, pd=.85, clap=f > 960)
    for s in range(n*4): put('pad', pad([CH[c][1][0]-12, CH[c][1][2]-12], .07, 1, 900, 700, .004)[:int(.16*SR)]*np.linspace(1, 0, int(.16*SR))[:, None], B(f)+s*BT/4, .10*(1 if s % 4 else 1.5))
# 1200 : traversée, puis l'arrêt sur les cartes
groove(1200, 4, 'Dm', 1.05, ba=1., pd=.8); put('fx', riser(1.95), B(1201), .26)
for i in range(8): put('drum', drum('tan' if i % 2 else 'slap', .25+.05*i), B(1230)+i*.125, .8, .3-.08*i)
put('fx', hit(1), B(1260), .5); groove(1260, 4, 'Bb', .9, clap=False, ba=.0, pd=.8); put('fx', riser(.6), B(1302), .18)
# 1320 : signature, on finit en majeur
put('fx', hit(1), B(1320), .55); put('pad', pad([50, 57, 62, 66, 69, 74], 3.4, 1, 1600, 500, .02), B(1320), .20)
for i, m in enumerate((50, 57, 62, 66, 69, 74, 78, 81, 86)): put('kora', kora(m, .9, 3.6), B(1320)+i*.04, .62, -.5+.12*i)
for b, m, v in ((2, 81, .7), (2.5, 78, .6), (3, 74, .8), (4, 76, .6), (4.5, 78, .7), (5, 74, .9), (6, 69, .6), (6.5, 74, .8)): put('kora', kora(m, v, 3.6), B(1320)+b*BT, .60, .2); 
for b in (0, 2, 3.5, 4): put('drum', drum('kick', .8), B(1320)+b*BT, .7); 
for b in (1.5, 3, 3.25): put('drum', drum('gin', .5), B(1320)+b*BT, .6, -.2)
put('bass', bass(38, 1.7), B(1320), .55); put('bass', bass(38, 1.2), B(1380), .45)
# mixage : la nappe et la basse s'effacent sous la grosse caisse ; pièce chaude
k = np.abs(flt(bus['drum'].mean(1), 'lowpass', 90)); k = flt(k, 'lowpass', 9, 1); k = np.clip(k/ (np.percentile(k, 98)+1e-9), 0, 1)[:, None]
bus['pad'] *= 1-.55*k; bus['bass'] *= 1-.35*k
t = np.arange(int(2.2*SR))/SR; ir = np.stack([R.standard_normal(len(t)) for _ in '12'], 1)*np.exp(-t/.42)[:, None]; ir = flt(flt(ir, 'lowpass', 5200, 1), 'highpass', 260, 1); ir[:int(.012*SR)] = 0; ir /= np.sqrt((ir**2).sum(0))
send = bus['kora']*.34+bus['bala']*.30+bus['drum']*.10+bus['fx']*.12+bus['pad']*.2; wet = np.stack([fftconvolve(send[:, c], ir[:, c])[:len(send)] for c in (0, 1)], 1)
G = {'kora': 1.9, 'bala': 1.5, 'drum': .62, 'bass': .72, 'pad': 1.0, 'fx': .8}
mx = sum(bus[k]*g for k, g in G.items())+wet*.9; mx = flt(mx, 'highpass', 28); mx = np.tanh(mx*.9/np.percentile(np.abs(mx), 99.7)*.8)
sf.write('/root/v/a/musique.wav', mx[:N].astype(np.float32), SR, subtype='FLOAT')
for k in bus: print(k, round(20*np.log10(np.sqrt((bus[k][:N]**2).mean())*G[k]+1e-9), 1))
