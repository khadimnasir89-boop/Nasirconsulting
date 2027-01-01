# Minutage commun à la 3D et au montage (images à 30 i/s, 120 BPM : 15 images par temps)
def cl(x): return max(0., min(1., x))
def io(x, p=3): x = cl(x); return .5*(2*x)**p if x < .5 else 1-.5*(2-2*x)**p
def out(x, p=3): return 1-(1-cl(x))**p
def inn(x, p=3): return cl(x)**p
def mix(a, b, t): return a+(b-a)*t
def spring(t, f=2.2, d=5.5):  # 0 vers 1, un léger dépassement ; t en secondes
    import math
    return 0. if t <= 0 else 1-math.exp(-d*t)*(math.cos(2*math.pi*f*t)+d/(2*math.pi*f)*math.sin(2*math.pi*f*t))
SHOTS = {'studio': (180, 480), 'rooms': (480, 840), 'pay': (885, 960), 'tabs': (960, 1200), 'cards': (1200, 1320)}
END = 1470
BEATS = (570, 660, 750)
def room_s(f):
    """position de la caméra, en nombre de salles"""
    return sum(io((f-(b-15))/30, 3.2) for b in BEATS)+.00075*(f-480)-.12-.55*(1-out((f-480)/20, 3))
def card_s(f): return -.35+4.35*io((f-1200)/62, 2.6)
RW = {0: 9.0, 1: 5.2}  # largeur d'une salle : horizontal, vertical
TAPS = {'plus1': 370, 'plus2': 392, 'panier': 418, 'envoyer': 450}
MENU0 = 300            # image du film où commence la séquence du menu
PAID = 930; NEWORDER = 990
TAB_CUTS = (1040, 1120)

def rendu(f):
    """images calculées ; dans les plans lents, une sur deux est reconstruite par flux optique au montage"""
    if 480 <= f < 840: return True
    if 180 <= f < 480: return f % 2 == 0 or f < 216 or 365 < f < 413 or 445 < f < 467 or f == 479
    if 885 <= f < 960: return f % 2 == 0 or f in (885, 959) or 927 < f < 946
    if 960 <= f < 1200: return f % 2 == 0 or f in (1039, 1119, 1199)
    return f % 2 == 0 or f < 1287 or f == 1319
