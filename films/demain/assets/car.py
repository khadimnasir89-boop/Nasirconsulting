"""Le car rapide volant. Avant : -z. Unites : metres. Plancher y=0, toit y=2.25."""
import sys, numpy as np, pathlib; sys.path.insert(0, str(pathlib.Path(__file__).parent))
from sdf import *
FEN = [(-.98, .33), (-.20, .33), (1.42, .33), (2.22, .33)]          # vitres laterales (centre z, demi-largeur) ; la porte coulissante porte la sienne
PORTE = (.62, .43)                                                  # porte coulissante : centre z, demi-largeur
ROUES = (-1.98, 1.90)
AV0, AV1 = np.array([1.10, -3.02]), np.array([2.20, -2.52])          # pare-brise : (y, z) bas et haut
nav = np.array([AV1[1] - AV0[1], -(AV1[0] - AV0[0])]); nav = nav / np.linalg.norm(nav) # normale (y, z) vers l'avant... corrigee ci-dessous
nav = np.array([(AV1[1] - AV0[1]), -(AV1[0] - AV0[0])]) / np.hypot(*(AV1 - AV0))
def coque0(p):
    x, y, z = p; ax = np.abs(x); lean = .075 * np.clip((y - 1.15) / 1.05, 0, 1.2) ** 2; q = [ax + lean, y + .085 * (x / 1.02) ** 2 * np.clip((y - 1.6) / .6, 0, 1), z]
    d = boite(q, (0, 1.125, 0), (1.02, 1.125, 3.03), .20); pl = (y - AV0[0]) * nav[0] + (z - AV0[1]) * nav[1]; d = X(d, pl, .16)
    nez = boite(p, (0, .70, -2.86), (.93, .40, .36), .15); d = U(d, nez, .10); d = X(d, .06 - y, .05); return d
def vitre_lat(y, z):
    d = np.full(np.broadcast(y, z).shape, 9., f4)
    for c, w in FEN: d = np.minimum(d, rect(z, y, c, 1.62, w, .315, .085))
    cab = np.maximum(rect(z, y, -1.86, 1.60, .42, .335, .085), (-(z + 2.42) + (y - 1.27) * .42) * .92); return np.minimum(d, cab)
def pb_uv(p): return p[0], (p[1] - AV0[0]) * nav[1] * -1 + (p[2] - AV0[1]) * nav[0]
def carrosserie(p, porte=False):
    x, y, z = p; ax = np.abs(x); d = coque0(p)
    for y0, r in ((1.165, .022), (.44, .016), (2.045, .016)): d = U(d, np.maximum(coque0(p) - r * 1.0, np.abs(y - y0) - r), .015)      # joncs
    lat = X(vitre_lat(y, z), .80 - ax); d = S(d, X(lat, -(coque0(p) + .032)), .008)                                               # vitres en creux
    v = rect(z, y, PORTE[0], 1.62, PORTE[1] - .10, .315, .085); d = S(d, X(X(v, .8 - x), -(coque0(p) + .032)), .008)
    u, w = pb_uv(p); pb = rect(np.abs(u), w, .455, .565, .405, .335, .09); d = S(d, X(X(pb, z + 2.2), -(coque0(p) + .026)), .008)       # pare-brise en deux
    ar = rect(ax, y, .44, 1.58, .33, .33, .08); d = S(d, X(X(ar, 2.6 - z), -(coque0(p) + .03)), .008)                               # vitres arriere
    for zc in ROUES: d = S(d, X(cylx(p, (0, .06, zc), .50, 3.), .62 - ax), .035)                                                  # passages des anneaux
    cal = rect(x, y, 0, .70, .40, .155, .05); d = S(d, X(X(cal, z + 2.9), -(coque0(p) + .05)), .012)                                 # calandre
    fente = lambda q, l=.007: np.abs(q) - l
    cab = rect(z, y, -1.72, 1.10, .60, .90, .10); d = S(d, X(X(fente(cab), .8 - ax), -(coque0(p) + .016)), .004)                      # porte de la cabine
    par = X(fente(ax, .006), X(2.6 - z, np.abs(y - 1.1) - .9)); d = S(d, X(par, -(coque0(p) + .016)), .004)
    pr = rect(z, y, PORTE[0], 1.08, PORTE[1], .93, .09); ouv = X(pr - .007, .70 - x)
    if porte: return X(X(d, X(pr + .004, .5 - x)), -(coque0(p) + .055), .006)
    return S(d, ouv, .004)
def interieur(p): x, y, z = p; c = boite(p, (0, 1.10, .35), (.93, .97, 2.55), .12); return X(-c, boite(p, (0, 1.1, .35), (.965, 1.0, 2.6), .12))
def metal(p):
    x, y, z = p; ax = np.abs(x); q = [ax, y, z]
    d = boite(p, (0, .20, -3.27), (.99, .085, .055), .05); d = U(d, boite(q, (.55, .20, -3.18), (.05, .04, .12), .02)); d = U(d, boite(p, (0, .16, 3.17), (.95, .07, .05), .04)); d = U(d, boite(p, (0, .10, 3.26), (.46, .02, .20), .015))
    for k in range(5): d = U(d, boite(p, (0, .585 + .058 * k, -3.195), (.385, .013, .014), .01))                                   # calandre
    lun = lambda c, r0, r1, h: np.abs(cylz(p, c, r0, h, .012)) - .001
    for c, r in (((.665, .70), .172), ((.665, .415), .062)):
        rr = L2(ax - c[0], y - c[1]); d = U(d, L2(np.maximum(np.abs(rr - r) - .010, 0), np.maximum(np.abs(z + 3.235) - .022, 0)) - .012)
    # galerie de toit
    for yy, xx in ((2.36, .84), (2.47, .84)): d = U(d, L2(rect(x, z, 0, .55, xx, 2.05, .16), y - yy) - .016)
    for zc in np.linspace(-1.35, 2.45, 7): d = U(d, capsule(q, (.84, 2.12, zc), (.84, 2.47, zc), .013))
    for zc in np.linspace(-1.2, 2.3, 9): d = U(d, L2(np.maximum(ax - .84, 0), y - 2.31, z - zc) - .012)
    # retroviseurs, echelle, poignees
    d = U(d, capsule(q, (1.0, 1.42, -2.45), (1.20, 1.50, -2.62), .013)); d = U(d, capsule(q, (1.0, 1.75, -2.40), (1.20, 1.66, -2.62), .013)); d = U(d, boite(q, (1.215, 1.58, -2.63), (.075, .15, .022), .02))
    for xx in (.56, .86): d = U(d, capsule(p, (xx, .35, 3.10), (xx, 2.40, 3.08), .014))
    for yy in np.arange(.5, 2.3, .28): d = U(d, capsule(p, (.56, yy, 3.10), (.86, yy, 3.10), .011))
    d = U(d, boite(q, (1.035, 1.03, -1.28), (.014, .014, .07), .012)); return d
def poignee(p): return boite(p, (1.04, 1.03, .30), (.014, .07, .014), .012)
def anneaux(p):
    x, y, z = p; ax = np.abs(x); d = 9.
    for zc in ROUES: d = np.minimum(d, L2(np.maximum(np.abs(L2(y - .03, z - zc) - .37) - .045, 0), np.maximum(np.abs(ax - .87) - .085, 0)) - .03); d = np.minimum(d, cylx([ax, y, z], (.84, .03, zc), .12, .07, .02)); 
    return d
def disques(p):
    x, y, z = p; ax = np.abs(x); d = 9.
    for zc in ROUES: d = np.minimum(d, cylx([ax, y, z], (.86, .03, zc), .335, .02, .008))
    return d
def phares(p): ax = np.abs(p[0]); return np.minimum(ellipsoide([ax, p[1], p[2]], (.665, .70, -3.205), (.165, .165, .062)), ellipsoide([ax, p[1], p[2]], (.665, .415, -3.225), (.055, .055, .03)))
def feux(p): ax = np.abs(p[0]); return boite([ax, p[1], p[2]], (.80, .62, 3.035), (.07, .15, .03), .02)
def bandeau(p): return boite([p[0], p[1], p[2]], (0, 2.24, -2.50), (.80, .135, .055), .035)
BAG = [((-.42, 2.55, -.75), (.34, .21, .36), 0), ((.36, 2.52, -.55), (.32, .18, .44), 1), ((-.10, 2.86, -.62), (.36, .12, .30), 2), ((-.35, 2.53, .45), (.38, .19, .55), 3), ((.42, 2.60, .60), (.27, .27, .27), 4), ((.30, 2.52, 1.65), (.42, .18, .55), 5), ((-.45, 2.57, 1.75), (.30, .23, .40), 1), ((-.12, 2.84, .52), (.44, .11, .42), 0)]
def bagage(k):
    c, h, _ = BAG[k]
    if k == 4: return lambda p: U(cyly(p, c, .25 , .27, .03), S(cyly(p, (c[0], c[1] + .27, c[2]), .27, .05, .02), cyly(p, (c[0], c[1] + .33, c[2]), .23, .05)), .02)
    return lambda p: boite([p[0], p[1] + .03 * np.sin(p[2] * 9 + k), p[2]], c, h, min(h) * .75) + .010 * np.sin(p[0] * 17 + k) * np.sin(p[2] * 13)
def construire():
    T = []; lo, hi = (-1.3, -.45, -3.45), (1.3, 3.1, 3.55); V = []
    def m(nom, fn, lo, hi, pas, g, mat, uv=None): v, f, n = maille(fn, lo, hi, pas, g); T.append([nom, v, f, n, mat, np.zeros((len(v), 2)) if uv is None else np.broadcast_to(uv, (len(v), 2))]); print(nom, len(f))
    m('coque', carrosserie, (-1.12, 0, -3.35), (1.12, 2.35, 3.15), .0125, .16, 0); m('porte', lambda p: carrosserie(p, True), (.85, .08, .12), (1.12, 2.1, 1.12), .008, .22, 0)
    m('metal', metal, (-1.35, 0, -3.4), (1.35, 2.55, 3.55), .010, .30, 1); m('poignee', poignee, (.98, .9, .2), (1.1, 1.15, .4), .006, .5, 1); m('anneaux', anneaux, (-1.05, -.5, -2.6), (1.05, .6, 2.6), .012, .25, 1); m('disques', disques, (-.95, -.4, -2.4), (.95, .45, 2.35), .012, .10, 4)
    m('phares', phares, (-.86, .33, -3.3), (.86, .9, -3.1), .008, .4, 3); m('feux', feux, (-.9, .4, 2.98), (.9, .8, 3.1), .008, .3, 7); m('bandeau', bandeau, (-.9, 2.05, -2.6), (.9, 2.42, -2.4), .008, .15, 6); m('interieur', interieur, (-1., .05, -2.4), (1., 2.15, 3.05), .02, .10, 9)
    for k in range(len(BAG)): c, h, col = BAG[k]; m(f'bagage{k}', bagage(k), np.array(c) - h - .06, np.array(c) + h + .1, .018, .35, 5, (col, 0))
    # bancs et barre dans la cabine
    banc = lambda p: np.minimum.reduce([U(boite([np.abs(p[0]), p[1], p[2]], (.55, .55, z), (.33, .05, .20), .04), boite([np.abs(p[0]), p[1], p[2]], (.55, .82, z + .22), (.33, .28, .035), .03)) for z in (-.75, 1.75, 2.45)] + [capsule(p, (.55, .1, 1.12), (.55, 2.0, 1.12), .02)])
    m('bancs', banc, (-.95, .1, -1.1), (.95, 2.05, 2.8), .018, .25, 8)
    vt = np.concatenate([t[1] for t in T]); o = np.cumsum([0] + [len(t[1]) for t in T]); ft = np.concatenate([t[2] + o[k] for k, t in enumerate(T)]); out = {}
    for nom, v, f, n, mat, uv in T: ao = occlusion(v, n, vt, ft, 48); out[nom] = (np.concatenate([v, n, uv, np.full((len(v), 1), mat), ao[:, None]], 1).astype('f4'), f.astype('i4'))
    return out
if __name__ == '__main__':
    import time, pickle; t = time.time(); o = construire(); pickle.dump(o, open(pathlib.Path(__file__).parent.parent / 'out/car.pkl', 'wb')); print('total', sum(len(f) for _, f in o.values()), 'triangles', round(time.time() - t, 1), 's')
