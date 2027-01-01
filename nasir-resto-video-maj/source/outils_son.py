# Boîte à outils : bruitages synthétisés (reprise du premier film)
import numpy as np, soundfile as sf, sys
from scipy.signal import butter, sosfilt, sosfiltfilt, fftconvolve
SR = 48000; DUR = 49.0; N = int(DUR*SR); fr = lambda f: f/30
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
