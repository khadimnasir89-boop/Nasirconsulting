# Bruitages du film, calés sur l'image exacte de chaque contact. Tout est synthétisé.
import sys, os; sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
from outils_son import *
from traj import *
D5, A5 = 587.33, 880.0
def wh(f, d=.8, g=-14, p0=-.7, p1=.7, f0=240, f1=1900, peak=.55, r=.2): put(travel(swept(d, f0, f1, peak, 1.0), p0, p1), fr(f)-d*peak, g, r=r)
def gresille(d, n, g, t0, lo=2500, hi=9000):  # poêle, vapeur
    put(grains(d, n, lo, hi, 0, .8, False), t0, g, r=.1); x = np.stack([filt(R.standard_normal(int(d*SR)), 'bandpass', (3500, 11000)) for _ in '12'], 1); u = np.linspace(0, 1, len(x)); put(x*(np.minimum(1, u/.2)*np.minimum(1, (1-u)/.3))[:, None], t0, g-20)
# lumière qui balaie le plat, puis les plats
put(travel(swept(1.7, 180, 2600, .62, .9), -.8, .8), fr(4), -20, r=.5); gresille(2.1, 90, -22, fr(14)); gresille(1.4, 60, -23, fr(62))
for f in (60, 105, 150, 840): wh(f, .5, -19, .5, -.5, 400, 3000, .5)
for i, (t, n) in enumerate(((107, 3150), (111, 3720), (118, 2870), (133, 3400))): put(bell(n, .10, ((1, 1, 1), (1.53, .5, .7), (2.71, .3, .4)), .0006), fr(t), -21-i, .2*(-1)**i, .5); put(knock(900, .012, .5, 4200), fr(t), -26, 0, .2)
# recul de la caméra et photos qui s'écartent
wh(188, 1.3, -11, -.2, .2, 160, 1500, .22, .3)
for i in range(8): put(knock(260+37*i, .02, .35, 2200), fr(184+i*2.2), -25, -.7+.2*i, .4)
wh(300, .55, -15, .6, -.3)
# le menu : défilement, trois gestes, la commande part
put(filt(grains(1.3, 26, 700, 1800, 0, .3), 'lowpass', 4000), fr(318), -27)
for k, n in (('plus1', D5), ('plus2', 698.46), ('panier', A5)): put(tap(1+.05*(n > 600)), fr(TAPS[k]), -9, .25, .12); put(bell(n, .28), fr(TAPS[k])+.01, -21, .25, .5)
for k in ('plus1', 'plus2'): wh(TAPS[k]+6, .55, -18, .4, -.5, 350, 2200, .4)
wh(TAPS['panier']+5, .5, -20, .3, .3, 300, 1200)
put(tap(1.1), fr(TAPS['envoyer']), -7, .25, .15); put(travel(swept(.75, 420, 4200, .7, 1.1), .1, -.6), fr(452), -13, r=.4)
for i, n in enumerate((D5, A5, 1174.66)): put(bell(n, .4), fr(451+i*3), -19, 0, .6)
# les quatre salles : l'air passe avec la caméra, chaque cloison coupe le son
wh(484, .7, -14, .8, -.2, 200, 1500, .35)
for b in BEATS: wh(b, 1.15, -8.5, .9, -.9, 170, 1500, .5, .15); put(sub(52, .16, 1.6), fr(b)-.05, -17)
for i in range(8):  # imprimante : moteur par à-coups
    t = T(.2); f = 330+12*(i % 3); x = (np.sign(np.sin(2*np.pi*f*t))*.35+filt(R.standard_normal(len(t)), 'bandpass', (1800, 5200))*.8)*np.minimum(1, t/.01)*np.clip((.19-t)/.02, 0, 1); put(filt(x, 'bandpass', (350, 6000)), fr(490+7.5*i), -23, -.35, .15); put(click(2400+90*i, .004), fr(490+7.5*i), -21, -.35, .2)
hopT = .42
for q in range(1, 6):  # couvercle qui saute et retombe, tomates
    t0 = 570+q*15; put(knock(620, .03, .5, 3200), fr(t0), -21, -.3, .2)
    c = bell(710+23*(q % 3), .16, ((1, 1, 1), (1.71, .7, .8), (2.63, .5, .5), (3.94, .3, .3)), .0008); put(c, fr(t0)+hopT, -15-(q % 2)*1.5, -.3, .3); put(knock(240, .03, .5, 2100), fr(t0)+hopT, -18, -.3, .2)
bub = filt(R.standard_normal(int(2.6*SR)), 'bandpass', (180, 700)); u = np.arange(len(bub))/SR; put(bub*(.5+.5*np.sin(2*np.pi*(7*u+1.5*np.sin(5*u))))*np.minimum(1, u/.3)*np.clip((2.6-u)/.3, 0, 1), fr(577), -22, -.3, .1)
for q in (.5, .75):  # sonnette de service
    f = 660+30*q; put(click(3800, .003), fr(f)-.004, -12, -.3, .1); put(bell(2217.5, 1.1, ((1, 1, 1), (1.004, .6, .9), (2.41, .5, .5), (3.86, .28, .3), (5.5, .15, .15)), .0008), fr(f), -10.5 if q < .6 else -12, -.3, .5)
x = filt(R.standard_normal(int(.5*SR)), 'bandpass', (2200, 7000)); u = np.arange(len(x))/SR; put(x*np.minimum(1, u/.05)*np.exp(-u/.14), fr(779), -24, -.3, .3)
put(bell(1480, 1.6, ((1, .8, 1), (1.505, .5, .9), (2.74, .5, .6), (4.1, .2, .4)), .02), fr(780), -19, -.3, .7)
for i, n in enumerate((1174.66, 1479.98, 1760, 2349.3, 2960)): put(bell(n, .8, a=.05), fr(790+i*9), -27+i*1.2, -.5+.25*i, .9)
put(sub(41, .8, 1.5), fr(840), -8); gresille(1.3, 50, -23, fr(846))
# paiement
wh(885, .5, -16, .5, -.4); put(tap(1.0), fr(921), -8, .3, .12)
for i, n in enumerate((1174.66, 1760)): put(bell(n, .55), fr(930)+i*.09, -13, .2, .5)
for i in range(11): put(bell(R.uniform(3600, 5600), .07, ((1, 1, 1), (1.47, .7, .8), (2.09, .5, .5)), .0005), fr(931)+.02+R.uniform(0, .75)**1.3, -22-R.uniform(0, 5), R.uniform(-.8, .8), .4)
# côté restaurant : la vraie alerte de l'application
put(sub(44, .5, 1.6), fr(960), -10); wh(961, .6, -17, -.5, .5); put(carillon([784, 988, 1175, 988, 1175]), fr(988), -15, .3, .5)
for f in (1035, 1125): wh(f, .6, -12, .7, -.7, 220, 1800); put(sub(46, .3, 1.6), fr(f), -13)
for i in range(3): put(click(1900, .006), fr(1050+i*10), -27, .3, .3)
# traversée des salles, arrêt net sur la carte
put(travel(swept(2.1, 150, 2100, .62, .9), -.6, .3), fr(1199), -9, r=.2)
s0 = [f for k in range(4) for f in range(1200, 1262) if card_s(f) < k+.5 <= card_s(f+1)]
for f in s0: wh(f, .28, -11, .9, -.9, 500, 2600, .5, .1)
put(knock(95, .06, .8, 900), fr(1261), -6, 0, .3); put(sub(45, .4, 1.5), fr(1261), -9)
for i, f in enumerate((1266, 1270)): wh(f-2, .3, -19, .9*(1-2*i), .4*(1-2*i), 700, 2600); put(knock(170+25*i, .035, .7, 1500), fr(f+5), -13, .5*(1-2*i), .2)
# signature
wh(1321, .75, -12, 0, 0, 220, 1700, .5, .3)
for i, n in enumerate((D5, 739.99, A5, 1174.66)): put(bell(n, .45), fr(1342+5*i), -17, -.45+.3*i, .6); put(knock(300, .015, .3, 2600), fr(1342+5*i), -25, -.45+.3*i, .3)
# petite salle pour tout réunir
t = T(1.3); ir = np.stack([R.standard_normal(len(t)) for _ in '12'], 1)*np.exp(-t/.26)[:, None]; ir = filt(filt(ir, 'lowpass', 6500, 1), 'highpass', 220, 1); ir[:int(.009*SR)] = 0; ir /= np.sqrt((ir**2).sum(0))
wet = np.stack([fftconvolve(rev[:, c], ir[:, c])[:len(sec)] for c in (0, 1)], 1); y = filt((sec+wet)[:N], 'highpass', 32); sf.write('/root/v/a/sons.wav', y.astype(np.float32), SR, subtype='FLOAT'); print('crête', np.abs(y).max())
