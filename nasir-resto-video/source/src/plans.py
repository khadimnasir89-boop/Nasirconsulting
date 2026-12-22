# Mouvements de caméra et jeu des objets, plan par plan (30 images par seconde).
import math, os
from mathutils import Vector, Euler, Quaternion
import os as _os; F = _os.path.dirname(_os.path.dirname(_os.path.abspath(__file__)))
BLUR = {'B': True}
VERT = False  # cadrage 9:16, fixé par scene.py
T = .75
def io(x, p=3): x = max(0, min(1, x)); return .5*(2*x)**p if x < .5 else 1-.5*(2-2*x)**p
def out(x, p=3): x = max(0, min(1, x)); return 1-(1-x)**p
def V(*a): return Vector(a)

# A : la table 5 attend. Travelling latéral lent, la caméra se redresse vers les guirlandes.
def on(f, f0, n=3.0): return 0 if f < f0 else 1-math.exp(-(f-f0+1)/n)
def strength(m, v): [x for x in m.node_tree.nodes if x.type == 'EMISSION'][0].inputs[1].default_value = v
def a_set(G): pass
def a(G, f):
    # la lampe puis les guirlandes s'allument sur les notes de kora
    L = on(f, 10, 2.2); G['key'].data.energy = 12*L; strength(G['M']['abat'], .015+5.5*L); far = on(f, 19, 5)
    for hero, l in G['LAMPS']: l.data.energy = 2.6*L if hero else 2.0*far
    strength(G['M']['abat2'], .02+5.5*far); G['dos'].data.energy = 1.1*L; G['rim'].data.energy = 3.2+1.2*L
    for k, f0 in enumerate((27, 35, 45, 53)): strength(G['BULBS'][k], .05+26*on(f, f0, 2.5))
    for o in G['sc'].objects:
        if o.name.startswith('applique'): o.data.energy = 90*(.10+.90*on(f, 45, 8))
    e = out(f/138, 1.7)
    pos = V(-.30, -.66, .872).lerp(V(-.06, -.55, .865), e); tgt = V(-.085, .10, .868).lerp(V(-.012, .10, .866), e)
    if VERT:
        pos = V(-.13, -.84, .905).lerp(V(.01, -.66, .890), e); tgt = V(-.030, .14, .900).lerp(V(-.010, .14, .896), e); return G['look'](pos, tgt, 76, 2.8, (.10, .115, .83))
    G['look'](pos, tgt, 44, 1.8, (.10, .115, .83))

# B : le téléphone entre, vise le QR code, puis la caméra plonge dans l'écran.
QR_W = .62   # largeur du QR dans le viseur, en fraction de l'écran
def b_dist(f):  # distance caméra -> écran
    d0 = .37-.012*out(f/112)
    if f <= 108: return d0
    u = (f-108)/30.5; return d0*math.exp(-(1.42 if VERT else 1.62)*u**2.6)
def b_set(G):
    G['key'].data.energy = 9; G['phone'], G['scr'], G['tex'] = G['make_phone'](F+'/tex/viseur/0000.png', 1.0)
def b(G, f):
    look, phone = G['look'], G['phone']
    e = out(f/138, 1.5); axe = V(.055, -.70, .985).lerp(V(.085, -.68, .960), e); tgt = V(.055, .115, .845)
    dirv = (tgt-axe).normalized(); right = dirv.cross(V(0, 0, 1)).normalized(); up = right.cross(dirv)
    d = b_dist(f); centre = axe+dirv*.37
    pos = centre-dirv*d
    # entrée depuis la droite, en tournant, puis pose nette
    k = 1-out((f-4)/40, 3.2); s = (1-out((f-8)/64, 2))*.012*math.sin(f*.21)
    p = centre+right*(.30*k+.0*s)+up*(-.10*k+s*.5)
    q = (-dirv).to_track_quat('Z', 'Y'); q = q @ Euler((-.42*k+s*2.2, .95*k-s*2.4, -.26*k+s*1.5)).to_quaternion()
    # le viseur est centré sur le QR : léger décalage vertical de l'écran
    phone.location = p; phone.rotation_mode = 'XYZ'; phone.rotation_euler = q.to_euler()
    look(pos, pos+dirv, 72 if VERT else 40, (1.7 if VERT else 1)*2.6*(4/2.6)**(lambda x: x*x*(3-2*x))(max(0, min(1, (f-92)/20))), p)
    im = f'{F}/tex/viseur/{max(0,min(138,f)):04d}.png'
    if os.path.exists(im): G['screen'](im)

# C : le téléphone posé sur la table prend la couleur de l'étape et éclaire la table.
def c_common(G, img):
    G['phone'], G['scr'], G['tex'] = G['make_phone'](img, 1.05); ph = G['phone']
    G['jet'] = G['light']('jet', 'AREA', (.02, -.25, .87), 1.5, (1, 1, 1), .10, (-.02, -.60, .70)); G['jet'].visible_camera = False; G['jet'].data.use_shadow = True
    a = math.radians(90-20); ph.rotation_euler = Euler((a, 0, math.radians(-9)), 'XYZ')
    h = .1491/2; base = V(.045, -.150, T+.0006); q = ph.rotation_euler.to_quaternion(); ph.location = base+q @ V(0, h, .0079*0)
    G['glass'].location = V(.062, -.066, T); G['glass'].rotation_euler.z = 2.2
    G['key'].data.energy = 2.2; G['rim'].data.energy = 4; G['dos'].data.energy = .5; G['dos'].location = (.22, .16, .86)
    G['support'].location = V(.215, .06, T); G['support'].rotation_euler.z = -.30
def jet(G, k0, k1, f):
    t = io(f/18, 2); a, b = G['lin'](G['STATES'][k0]), G['lin'](G['STATES'][k1]); G['jet'].data.color = [(x*(1-t)+y*t)/max(max(a)*(1-t)+max(b)*t, .05) for x, y in zip(a, b)]
def c_shot(img0, imgdir, cam, k0, k1):
    def st(G): c_common(G, img0)
    def fr(G, f):
        im = f'{imgdir}/{min(f,24):04d}.png'
        if os.path.exists(im): G['screen'](im)
        jet(G, k0, k1, f); cam(G, f)
    return st, fr
def cam_k(G, f):
    e = f/52
    if VERT: return G['look'](V(-.105, -.52, .905).lerp(V(-.075, -.48, .898), e), V(.040, -.125, .806), 84, 3.6, (.045, -.128, .82))
    pos = V(-.115, -.50, .905).lerp(V(-.085, -.46, .898), e); G['look'](pos, V(-.036, -.10, .8515), 50, 2.4, (.045, -.128, .82))
def cam_r(G, f):
    e = f/52
    if VERT: return G['look'](V(.215, -.48, .872).lerp(V(.185, -.45, .868), e), V(.046, -.125, .806), 80, 3.6, (.045, -.128, .82))
    pos = V(.225, -.46, .868).lerp(V(.195, -.43, .865), e); G['look'](pos, V(.004, -.10, .8500), 50, 2.4, (.045, -.128, .82))
def s_set(G):
    c_common(G, F+'/tex/nuit-ready.png'); G['plat'] = G['make_plate'](); G['key'].data.energy = 14; G['rim'].data.energy = 1.2; G['jet'].data.energy = .8; G['light']('table', 'AREA', (-.36, .16, 1.0), 4.2, (1, .74, .46), .20, (-.14, -.1, .77)).visible_camera = False
    if VERT:  # l'assiette passe devant le téléphone
        G['phone'].location.y += .075; G['glass'].location = V(.066, .012, T); G['jet'].location.y += .06; G['jet'].data.energy = .08; o = [x for x in G['D'].objects if x.type == 'LIGHT' and x.name.startswith('table')][0]; o.location = (-.36, .02, 1.02); o.rotation_euler = (V(0, -.22, .77)-o.location).to_track_quat('-Z', 'Y').to_euler()
def cam_s(G, f):
    jet(G, 'ready', 'served', f)
    im = f'{F}/tex/ds/{min(f,24):04d}.png'
    if os.path.exists(im): G['screen'](im)
    if VERT:
        e = io(f/150, 1.6); G['look'](V(-.085, -.655, 1.045).lerp(V(-.115, -.64, 1.075), e), V(.026, -.130, .812).lerp(V(.014, -.140, .804), e), 70, 7, V(.04, -.055, .82).lerp(V(0, -.235, .785), io((f-45)/50)))
        k = max(0, out((f-6)/16, 2.6)); G['plat'].location = V(-.012, -.262, T+.0005)+V(-.42, .06, .11)*(1-k); G['plat'].rotation_euler.z = .5+.5*(1-k); return
    e = io(f/150, 1.6); pos = V(-.22, -.62, .955).lerp(V(-.30, -.60, 1.00), e); G['look'](pos, V(-.045, -.085, .800).lerp(V(-.070, -.080, .790), e), 46, 2.8, V(.03, -.128, .80).lerp(V(-.12, -.09, .78), io((f-45)/50)))
    k = out((f-6)/16, 2.6); k = max(0, k); G['plat'].location = V(-.145, -.115, T+.0005)+V(-.42, .10, .11)*(1-k); G['plat'].rotation_euler.z = .5+.5*(1-k)

# D : la caméra s'éloigne et monte ; toutes les tables vivent en même temps.
ORDER = ['new', 'kitchen', 'ready', 'served']
def d_state(ix, iy, f):
    import random
    r = math.hypot(ix, iy); R = random.Random(ix*31+iy*977+5); s0 = R.randrange(4); beat = 17.3; n = 0
    for b in range(1, 8):
        if R.random() < .42 and f >= b*beat+r*.9: n += 1
    return ORDER[(s0+n) % 4] if (ix or iy) else 'served'
def d_set(G):
    D = G['D']; G['key'].data.energy = 6; G['rim'].data.energy = 9; G['dos'].data.energy = .3
    for x in (-3.2, 0, 3.2): G['light']('lune', 'AREA', (x, 2.5, 5.2), 34, (.42, .52, 1), 2.6, (x*.6, 0, 0)).visible_camera = False
    if VERT:
        for y in (-4.5, 6.5): G['light']('lune', 'AREA', (0, y, 5.2), 34, (.42, .52, 1), 2.6, (0, y*.8, 0)).visible_camera = False
    G['pools'] = {k: G['pool_mat'](k) for k in ORDER}; G['phones'] = {}
    ims = {k: F+f'/tex/nuit-{k}.png' for k in ORDER}; ph, _, _ = G['make_phone'](ims['served'], 1.05); mats = {}
    for k in ORDER: mats[k], _ = G['image_mat']('e-'+k, ims[k], .07, 1.6)
    G['emats'] = mats; ph.rotation_euler = Euler((math.radians(70), 0, math.radians(-9))); h = .1491/2; q = ph.rotation_euler.to_quaternion(); off = V(.045, -.150, T+.0006)+q @ V(0, h, 0)
    for ix, iy, o in G['TABLES']:
        p = ph if (ix, iy) == (0, 0) else G['clone'](ph); p.location = o+off; scr = [c for c in p.children if c.name.startswith('ecran')][0]; scr.data = scr.data.copy()
        pl = G['obj']('halo', [(-.392, -.392, 0), (.392, -.392, 0), (.392, .392, 0), (-.392, .392, 0)], [(0, 1, 2, 3)], G['pools']['new'][0]); pl.location = o+V(0, 0, T+.0009)
        G['phones'][(ix, iy)] = (scr, pl)
    G['glass'].location = V(.062, -.066, T); G['plat'] = G['make_plate'](); G['plat'].location = V(-.145, -.115, T+.0005)
    G['support'].location = V(.215, .06, T); G['support'].rotation_euler.z = -.30
def d(G, f):
    for (ix, iy), (scr, pl) in G['phones'].items():
        k = d_state(ix, iy, f); scr.data.materials[0] = G['emats'][k]; pl.data.materials[0] = G['pools'][k][0]
    u = f/138; g = io(u, 2.2)
    for k in ORDER: G['pools'][k][1].inputs[1].default_value = (.10+1.05*g)*(1 if k != 'ready' else .8)
    d0, d1 = (1.22, 9.3) if VERT else (.95, 12.2); dist = d0*math.exp(math.log(d1/d0)*io(u, 1.7)); el = math.radians(18+72*io((u-.12)/.88, 2.0))
    c = V(0, -.08, .83).lerp(V(0, 0, T), io(u, 2)); pos = c+V(-.10*(1-g)*dist*.6, -math.cos(el)*dist, math.sin(el)*dist)
    cam, cd = G['cam'], G['cd']; dirv = (c-pos).normalized(); up = V(0, 1, 0) if el > 1.2 else V(0, 0, 1)
    z = -dirv; upv = V(0, math.sin(el), math.cos(el)); x = upv.cross(z).normalized(); y = z.cross(x)
    from mathutils import Matrix
    cam.location = pos; cam.rotation_euler = Matrix((x, y, z)).transposed().to_euler(); cd.lens = 45 if VERT else 35; cd.dof.aperture_fstop = 2.8+10*g; cd.dof.focus_distance = dist
def v_set(G):
    G['key'].data.energy = 9; G['glass'].location = (.24, .05, T)
def v(G, f):
    c = V(.10, .124, T+.012+.074*math.sin(math.radians(82))); c = G['support'].matrix_world @ V(0, .004, .012+.074*math.sin(math.radians(82))); n = Euler((math.radians(82), 0, -.10)).to_quaternion() @ V(0, 0, 1)
    q = Euler((math.radians(82), 0, -.10)).to_quaternion(); up = q @ V(0, 1, 0); c = c+n*.0015-up*(-.0)
    cam, cd = G['cam'], G['cd']; dist = .36; cam.location = c+n*dist; cam.rotation_euler = q.to_euler(); cd.sensor_fit = 'HORIZONTAL'; cd.lens = 36*dist/.30; cd.dof.aperture_fstop = 1.6; cd.dof.focus_distance = dist
PLANS = {'V': (v_set, v, 0), 'A': (a_set, a, 138), 'B': (b_set, b, 138), 'CK': (*c_shot(F+'/tex/nuit-kitchen.png', F+'/tex/ck', cam_k, 'new', 'kitchen'), 52), 'CR': (*c_shot(F+'/tex/nuit-ready.png', F+'/tex/cr', cam_r, 'kitchen', 'ready'), 52), 'CS': (s_set, cam_s, 139), 'D': (d_set, d, 138)}
