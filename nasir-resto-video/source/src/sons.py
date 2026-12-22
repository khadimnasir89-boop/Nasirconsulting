# Bruitages du film, entièrement synthétisés, en la mineur comme la musique. Sortie : audio/sons.wav (48 kHz stéréo)
import numpy as np, soundfile as sf, sys
from scipy.signal import butter, sosfilt, sosfiltfilt, fftconvolve
F = sys.argv[1]; SR = 48000; DUR = 46.6; N = int(DUR*SR); fr = lambda f: f/30
sec = np.zeros((N+SR*4, 2)); rev = np.zeros_like(sec)
R = np.random.default_rng(5)
def filt(x, kind, fc, o=2): return sosfilt(butter(o, np.array(fc)/(SR/2), kind, output='sos'), x, axis=0)
def T(d): return np.arange(int(d*SR))/SR
def db(g): return 10**(g/20)
def pan(x, p):
    a = (np.clip(p, -1, 1)+1)*np.pi/4; return np.stack([x*np.cos(a), x*np.sin(a)], 1)*1.2
def put(x, t, g=0, p=0, r=0):
    if x.ndim == 1: x = pan(x, p)
    i = int(t*SR); j = max(0, -i); i = max(0, i); x = x[j:]; e = min(len(sec), i+len(x)); sec[i:e] += x[:e-i]*db(g); rev[i:e] += x[:e-i]*db(g)*r
def env(n, a, d):  # attaque a, décroissance d (secondes)
    t = np.arange(n)/SR; return np.minimum(1, t/max(a, 1e-4))*np.exp(-np.maximum(0, t-a)/d)
def swept(d, f0, f1, peak=.5, q=1.2, shape=2.2, hp=120):
    """souffle dont la bande passante glisse : passage d'un objet"""
    n = int(d*SR); x = R.standard_normal(n); t = np.linspace(0, 1, n); f = np.exp(np.interp(t, [0, peak, 1], np.log([f0, f1, f0*1.15]))); y = np.zeros(n); lp = bp = 0.
    g = 2*np.sin(np.pi*np.minimum(f, 9000)/SR); k = 1/q
    for i in range(n):
        hpv = x[i]-lp-k*bp; bp += g[i]*hpv; lp += g[i]*bp; y[i] = bp
    e = np.where(t < peak, (t/peak)**shape, ((1-t)/(1-peak))**(shape*.8)); y = filt(y*e, 'highpass', hp); return y/np.abs(y).max()
def travel(x, p0, p1): return pan(x, np.linspace(p0, p1, len(x)))
def bell(f, d=.9, parts=((1, 1, 1), (2.0, .35, .6), (2.99, .16, .35), (4.1, .07, .2)), a=.002):
    t = T(d*3); return sum(g*np.sin(2*np.pi*f*r*t)*np.exp(-t/(d*k)) for r, g, k in parts)*np.minimum(1, t/a)*.6
def knock(f=180, d=.05, n=.35, nf=2500):
    t = T(.3); x = np.sin(2*np.pi*(f*t+f*.25*.012*(1-np.exp(-t/.012))))*np.exp(-t/d); y = filt(R.standard_normal(len(t)), 'bandpass', (nf*.6, nf*1.6))*np.exp(-t/.006)*n; return x+y
def click(f=2600, d=.004):
    t = T(.06); return filt(R.standard_normal(len(t)), 'bandpass', (f*.6, min(f*1.7, 20000)))*np.exp(-t/d)*1.6+np.sin(2*np.pi*f*.42*t)*np.exp(-t/(d*2.2))*.4
def tap(p=1.):  # doigt sur l'écran : petit choc mat et note pincée
    x = knock(150*p, .028, .4, 1700); c = click(3400*p**.3, .0045)*.75; x[:len(c)] += c; return x
def sub(f=48, d=.55, drop=1.4):
    t = T(d*4); ph = 2*np.pi*(f*t+f*(drop-1)*.05*(1-np.exp(-t/.05))); return np.tanh(1.6*np.sin(ph)*np.exp(-t/d))*np.minimum(1, t/.004)
def grains(d, n, f0, f1, peak=0., spread=1., wood=True):
    out = np.zeros((int((d+.3)*SR), 2))
    for i in range(n):
        u = R.random(); t = (abs(R.normal(0, .33)) if peak == 0 else 1-abs(R.normal(0, .33))); t = min(max(t, 0), 1)*d; f = np.exp(R.uniform(np.log(f0), np.log(f1)))
        g = click(f, .0025+.004*R.random()) if not wood else knock(f*.35, .012+.012*R.random(), .5, f); g = pan(g*R.uniform(.25, 1), R.uniform(-spread, spread)); k = int(t*SR); out[k:k+len(g)] += g[:len(out)-k]
    return out/np.abs(out).max()

def carillon(notes):  # l'alerte réelle de l'application (triangle, 0,17 s entre les notes)
    out = np.zeros(int((.17*len(notes)+.5)*SR))
    for i, f in enumerate(notes):
        t = T(.5); g = np.where(t < .015, t/.015, np.exp(np.log(.002)*(t-.015)/.435)); k = int(i*.17*SR); out[k:k+len(t)] += 2/np.pi*np.arcsin(np.sin(2*np.pi*f*t))*g*.5
    return out
A3, C4, D4, E4, G4, A4, C5, D5, E5, G5, A5, C6, E6 = 220, 261.63, 293.66, 329.63, 392, 440, 523.25, 587.33, 659.26, 783.99, 880, 1046.5, 1318.5
# ---- nuit sur la terrasse
t = T(9.6); air = np.stack([filt(R.standard_normal(len(t)), 'lowpass', 420, 2), filt(R.standard_normal(len(t)), 'lowpass', 420, 2)], 1); air = filt(air, 'highpass', 70)
cr = np.zeros((len(t), 2))
for f, p, rate, off in ((4150, -.7, .62, .1), (3780, .75, .83, .4), (4480, .2, 1.27, .7)):
    k = ((t+off) % rate) < rate*.42; e = filt(k.astype(float), 'lowpass', 30, 1); cr += pan(np.sin(2*np.pi*f*t)*(.5+.5*np.sign(np.sin(2*np.pi*31*t)))*e, p)
cr = filt(cr, 'lowpass', 5200, 1); fade = np.minimum(1, t/.6)*np.clip((9.25-t)/.25, 0, 1)
put(air*fade[:, None], 0, -27); put(cr*fade[:, None], 0, -47, r=.5)
# ---- allumages : la lampe, puis les guirlandes
put(knock(210, .03, .9, 2100), fr(10), -10, -.6, .35); put(bell(A3, 1.2, ((1, .6, 1), (1.5, .25, .8), (2, .3, .7)), a=.05), fr(10), -25, -.5, .6)
put(knock(170, .03, .5, 1700), fr(19), -23, -.2, .5)
for f, p, n in ((27, -.6, E5), (35, .1, A5), (45, .6, C6), (53, -.2, E6)): put(click(3300, .004), fr(f), -26, p, .5); put(bell(n, .5), fr(f), -32, p, .9)
# ---- le téléphone arrive, vise, lit le code
put(travel(swept(1.5, 260, 950, .62, 1.0), .9, .05), fr(138+8), -17, r=.25)
for f in (62, 71): put(click(3000, .003), fr(138+f), -27, 0, .2)
put(bell(A5, .10, ((1, 1, 1), (2, .2, .5))), fr(138+87), -16, 0, .3); put(bell(E6, .16, ((1, 1, 1), (2, .2, .5))), fr(138+87)+.085, -15, 0, .4)
put(tap(1.2), fr(138+90), -20)
x = swept(1.12, 180, 3600, .97, .9, 2.0); put(np.stack([x, np.roll(x, 90)], 1), 9.235-1.09, -13, r=.3)
# ---- éclatement du code, nom du produit
put(sub(46, .5, 2.2), fr(277), -9); put(knock(95, .08, .9, 900), fr(277), -12, 0, .5); put(grains(.75, 90, 500, 3800), fr(277), -13, r=.5)
put(travel(swept(.75, 300, 1500, .55, .9), .35, -.9), fr(316), -17, r=.2)
# ---- choisir
for f, n, p in ((346, A4, .25), (363, C5, .25), (398, E5, .25)): put(tap(), fr(f), -10, p, .1); put(bell(n, .35, ((1, 1, 1), (2, .5, .8), (3, .25, .4))), fr(f), -13, p, .4)
put(tap(.9), fr(415), -7, .15, .1); put(travel(swept(.5, 260, 1100, .45, .9), .3, .1), fr(415), -21, r=.2)
# ---- commander
put(tap(.8), fr(450), -5, .1, .15); put(travel(swept(.62, 160, 2300, .62, .9), .5, -.3), fr(449), -14, r=.3); put(sub(55, .30, 1.8), fr(461), -13); put(knock(120, .06, .5, 900), fr(461), -17, 0, .4)
put(travel(swept(.7, 280, 1400, .5, .9), .8, -.8), fr(479), -18, r=.2)
# ---- le restaurant reçoit : le ticket tombe, l'alerte sonne
put(knock(150, .05, .8, 1200), fr(502)+.01, -13, .1, .25)
put(carillon((784, 988, 1175, 988, 1175)), fr(502)+.03, -17, .15, .5)
for f, g in ((574, -24), (643, -25), (713, -25)): put(carillon((523, 659, 784)), fr(f), g, -.15, .5)  # le téléphone prévient à chaque étape
put(swept(.8, 200, 900, .6, .9), fr(533), -21, r=.2)
# ---- les trois gestes du gérant
for f, n, k in ((561, C5, 1.), (631, D5, 1.12), (700, E5, 1.26)):
    put(tap(.8), fr(f), -7, .1, .1); put(bell(n, .4, ((1, 1, 1), (2, .3, .6), (3, .15, .3))), fr(f), -20, .1, .5)
    put(swept(.42, 180*k, 1900*k, .6, .9), fr(f)-.02, -15, r=.25); put(sub(52*k, .22, 1.6), fr(f+8), -15)
for f in (623, 692): put(travel(swept(.4, 300, 1300, .4, .9), .8, 0), fr(f)-.08, -21)
# la cuisine derrière « En cuisine »
t = T(1.9); s = R.standard_normal((len(t), 2)); s = filt(s, 'bandpass', (2600, 9500)); m = filt(np.abs(R.standard_normal(len(t))), 'lowpass', 18, 1); m = m/m.mean(); cr2 = np.zeros((len(t), 2))
for i in range(120): k = int(R.random()*(len(t)-4000)); g = pan(click(R.uniform(2500, 7000), .002)*R.uniform(.2, 1), R.uniform(-.7, .7)); cr2[k:k+len(g)] += g
e = np.minimum(1, t/.12)*np.clip((1.78-t)/.12, 0, 1); put((s*m[:, None]*.35+cr2*.8)*e[:, None], fr(571), -28, r=.2)
# la clochette du passe, « Prête »
for d in (0,): put(bell(1760, .8, ((1, 1, 1), (2.76, .5, .5), (5.4, .2, .25))), fr(649)+d, -23, -.3, .8)
# salle, puis l'assiette posée
t = T(4.7); h = np.zeros((len(t), 2))
for i in range(26):
    f0 = R.uniform(110, 230); p = R.uniform(-1, 1); a = filt(R.standard_normal(len(t)), 'lowpass', 3, 1); a = np.clip(a/a.std(), 0, None); v = filt(np.sign(np.sin(2*np.pi*f0*(1+.02*np.sin(2*np.pi*R.uniform(.3, 1)*t))*t))*a, 'bandpass', (R.uniform(300, 500), R.uniform(900, 1700))); h += pan(v, p)
h /= np.abs(h).max(); put(h*(np.minimum(1, t/.4)*np.clip((4.62-t)/.7, 0, 1))[:, None], fr(710), -31, r=.8)
put(travel(swept(.55, 240, 800, .7, .9), .7, .1), fr(710+4), -23)
put(knock(140, .06, .7, 900), fr(710+21), -11, .05, .3); put(bell(2093, .16, ((1, .6, 1), (1.52, .5, .7), (2.41, .35, .5), (3.7, .2, .3))), fr(710+21), -20, .1, .6); put(bell(1480, .10, ((1, .6, 1), (1.7, .4, .6), (2.9, .2, .3))), fr(710+23.5), -28, .2, .6)
# ---- payer
put(travel(swept(.8, 180, 700, .5, .9), .6, .15), fr(849), -21, r=.3)
for i, (f, n) in enumerate(((865, A4), (871, C5), (877, E5), (883, A5))): put(click(2300, .004), fr(f+2), -23, .3, .2); put(bell(n, .28, ((1, 1, 1), (3, .12, .3))), fr(f+2), -27, .3, .7)
put(tap(.85), fr(916), -10, .2, .1); put(swept(.55, 220, 900, .55, .9), fr(918), -23, .15)
for n, d, g in ((C5, 0, -17), (E5, .075, -16), (A5, .15, -14)): put(bell(n, .7), fr(935)+d, g, .15, .8)
put(sub(58, .25, 1.4), fr(935), -17)
# ---- la salle vue d'en haut
put(sub(46, .5, 2.0), fr(969), -10); x = swept(3.2, 150, 1100, .55, .8, 1.6); put(np.stack([x, np.roll(x, 400)], 1), fr(969), -17, r=.4)
put(grains(.62, 110, 400, 2600, peak=1), fr(1108)-.02, -15, r=.35); put(knock(130, .06, .7, 1100), fr(1125), -13, 0, .3); put(sub(52, .25, 1.6), fr(1125), -15)
put(travel(swept(.6, 260, 1200, .5, .9), .7, -.7), fr(1127), -19); put(travel(swept(.62, 300, 1500, .5, .9), .8, -.8), fr(1151), -17, r=.2)
# ---- tout gérer
put(click(2300, .007), fr(1176), -2, .3, .2); put(knock(300, .03, .5, 1700), fr(1176), -5, .3)
put(swept(.45, 260, 1200, .6, .9), fr(1184), -21)
for i in range(7): put(click(2700-120*i, .003), fr(1196+[0, 1.4, 2.6, 3.8, 5, 6.4, 8.4][i]), -20, -.4, .1)
put(bell(E5, .3), fr(1204), -23, -.3, .5)
put(swept(.95, 170, 1500, .6, .9), fr(1206), -16, r=.3); put(sub(50, .35, 1.8), fr(1217), -14); put(knock(100, .07, .5, 800), fr(1217), -16, 0, .4)
# ---- le code se referme
put(grains(.5, 120, 450, 3600, peak=1), fr(1246), -14, -.4, .4); put(sub(44, .7, 2.0), fr(1246), -9); put(knock(150, .07, .8, 1300), fr(1262), -13, -.4, .5)
for n, d in ((A4, 0), (E5, .02), (A5, .04)): put(bell(n, 1.3), fr(1262)+d, -24, -.2, 1)
put(click(2200, .004), fr(1272), -26, .3, .4)
# ---- réverbération courte et chaude
L = int(1.9*SR); ir = R.standard_normal((L, 2))*np.exp(-np.arange(L)/SR/.42)[:, None]; ir = filt(filt(ir, 'lowpass', 4200, 1), 'highpass', 220, 1); ir[:int(.012*SR)] = 0; ir /= np.sqrt((ir**2).sum(0))
wet = np.stack([fftconvolve(rev[:, c], ir[:, c])[:len(sec)] for c in (0, 1)], 1); out = (sec+wet*.5)[:N]; out = np.tanh(out/.55)*.55  # crêtes arrondies
sf.write(F+'/audio/sons.wav', out.astype(np.float32), SR, subtype='FLOAT'); print('pointe', np.abs(out).max())
