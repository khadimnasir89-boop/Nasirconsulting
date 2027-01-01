# Décors 3D du film. scene.py PLAN debut fin pas largeur hauteur echantillons dossier
import bpy, math, sys, os, json, time, random
from mathutils import Vector, Matrix, Euler
sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
from traj import *
SHOT, F0, F1, STEP, W, H, SPP, OUT = sys.argv[1], *map(int, sys.argv[2:8]), sys.argv[8]
V = int(H > W); R = '/root/v'; ROOT = os.environ.get('RES', R)
UI = f'{ROOT}/uit/{SHOT}{V}'
random.seed(3)
bpy.ops.wm.read_factory_settings(use_empty=True)
sc = bpy.context.scene; D = bpy.data
def lin(h):
    h = h.lstrip('#'); c = [int(h[i:i+2], 16)/255 for i in (0, 2, 4)]
    return tuple(((x+.055)/1.055)**2.4 if x > .04045 else x/12.92 for x in c)
def mat(name, col, rough=.45, metal=0, coat=0, **k):
    m = D.materials.new(name); m.use_nodes = True; b = m.node_tree.nodes['Principled BSDF']
    b.inputs['Base Color'].default_value = (*col, 1); b.inputs['Roughness'].default_value = rough; b.inputs['Metallic'].default_value = metal
    b.inputs['Coat Weight'].default_value = coat; b.inputs['Coat Roughness'].default_value = .05
    for a, v in k.items(): b.inputs[a.replace('_', ' ')].default_value = v
    return m
def bsdf(m): return m.node_tree.nodes['Principled BSDF']
def emit(name, col, s):
    m = mat(name, (0, 0, 0)); b = bsdf(m); b.inputs['Emission Color'].default_value = (*col, 1); b.inputs['Emission Strength'].default_value = s; return m
def img_mat(name, path, rough=.3, em=0, coat=0):
    m = mat(name, (0, 0, 0), rough, 0, coat); n = m.node_tree; t = n.nodes.new('ShaderNodeTexImage'); t.image = D.images.load(path); t.extension = 'EXTEND'
    if em: n.links.new(t.outputs[0], bsdf(m).inputs['Emission Color']); bsdf(m).inputs['Emission Strength'].default_value = em
    else: n.links.new(t.outputs[0], bsdf(m).inputs['Base Color'])
    return m, t
def obj(name, v, f, m=None, smooth=False, uv=None):
    me = D.meshes.new(name); me.from_pydata(v, [], f); me.update()
    if smooth:
        for p in me.polygons: p.use_smooth = True
    if uv:
        l = me.uv_layers.new()
        for lp in me.loops: l.data[lp.index].uv = uv[lp.vertex_index]
    o = D.objects.new(name, me); sc.collection.objects.link(o)
    if m: me.materials.append(m)
    return o
def bevel(o, w, seg=3):
    b = o.modifiers.new('b', 'BEVEL'); b.width = w; b.segments = seg; b.limit_method = 'ANGLE'; b.angle_limit = math.radians(40)
    for p in o.data.polygons: p.use_smooth = True
    return o
def box(name, sx, sy, sz, m, bev=0, seg=4):
    x, y, z = sx/2, sy/2, sz
    o = obj(name, [(-x, -y, 0), (x, -y, 0), (x, y, 0), (-x, y, 0), (-x, -y, z), (x, -y, z), (x, y, z), (-x, y, z)], [(3, 2, 1, 0), (4, 5, 6, 7), (0, 1, 5, 4), (1, 2, 6, 5), (2, 3, 7, 6), (3, 0, 4, 7)], m)
    return bevel(o, bev, seg) if bev else o
def lathe(name, prof, m, n=96):
    v, f, k = [], [], len(prof)
    for i in range(n):
        a = 2*math.pi*i/n; v += [(r*math.cos(a), r*math.sin(a), z) for r, z in prof]
    for i in range(n):
        for j in range(k-1): f.append((i*k+j, ((i+1) % n)*k+j, ((i+1) % n)*k+j+1, i*k+j+1))
    return obj(name, v, f, m, True)
def arc(r, z0, h, a0=0, a1=90, n=24, sx=1.):  # profil elliptique
    return [(r*math.cos(math.radians(mix(a0, a1, i/n))), z0+h*math.sin(math.radians(mix(a0, a1, i/n)))) for i in range(n+1)]
def torus(name, R_, r, m, n=96, k=16, a0=0, a1=360):
    v, f = [], []; full = a1-a0 == 360; N = n if full else n+1
    for i in range(N):
        a = math.radians(a0+(a1-a0)*i/n)
        for j in range(k): b = 2*math.pi*j/k; v.append(((R_+r*math.cos(b))*math.cos(a), (R_+r*math.cos(b))*math.sin(a), r*math.sin(b)))
    for i in range(n):
        for j in range(k): f.append((i*k+j, ((i+1) % N)*k+j, ((i+1) % N)*k+(j+1) % k, i*k+(j+1) % k))
    return obj(name, v, f, m, True)
def rrect(w, h, r, n=10):
    p = []
    for cx, cy, a0 in ((w/2-r, h/2-r, 0), (-w/2+r, h/2-r, 90), (-w/2+r, -h/2+r, 180), (w/2-r, -h/2+r, 270)):
        for i in range(n+1): a = math.radians(a0+90*i/n); p.append((cx+r*math.cos(a), cy+r*math.sin(a)))
    return p
def plate(name, w, h, r, z0, z1, m, bev=0, n=12):
    p = rrect(w, h, r, n); k = len(p); v = [(x, y, z0) for x, y in p]+[(x, y, z1) for x, y in p]
    o = obj(name, v, [tuple(range(k-1, -1, -1)), tuple(range(k, 2*k))]+[(i, (i+1) % k, k+(i+1) % k, k+i) for i in range(k)], m)
    return bevel(o, bev, 3) if bev else o
def face(name, w, h, r, z, m, crop=(0, 0, 1, 1)):
    p = rrect(w, h, r, 12); a, b, c, d = crop
    return obj(name, [(x, y, z) for x, y in p], [tuple(range(len(p)))], m, uv=[(mix(a, c, x/w+.5), mix(b, d, y/h+.5)) for x, y in p])
def grp(name, parts, loc=(0, 0, 0), rot=(0, 0, 0)):
    e = D.objects.new(name, None); sc.collection.objects.link(e); e.location = loc; e.rotation_euler = [math.radians(a) for a in rot]
    for p in parts: p.parent = e
    return e
def area(loc, tgt, energy, size, col=(1, 1, 1), sy=None, cam=False, parent=None):
    l = D.lights.new('l', 'AREA'); l.energy = energy; l.color = col; l.size = size
    if sy: l.shape = 'RECTANGLE'; l.size_y = sy
    o = D.objects.new('l', l); sc.collection.objects.link(o); o.location = loc; o.rotation_euler = (Vector(tgt)-Vector(loc)).to_track_quat('-Z', 'Y').to_euler()
    o.visible_camera = cam
    if parent: o.parent = parent
    return o
FONT = D.fonts.load(R+'/gros.ttf')
def text3d(s, size, m, loc, ext=.12, align='LEFT'):
    c = D.curves.new('t', 'FONT'); c.body = s; c.font = FONT; c.size = size; c.extrude = ext; c.bevel_depth = .012; c.bevel_resolution = 2; c.align_x = align; c.space_character = .97; c.space_line = .92; c.resolution_u = 6
    o = D.objects.new('t', c); sc.collection.objects.link(o); c.materials.append(m); o.location = loc; o.rotation_euler = (math.radians(90), 0, 0); return o
# ---------- appareils : hauteur d'un téléphone = 1,5 unité ----------
M = {'titane': mat('titane', (.035, .037, .045), .28, 1), 'noir': mat('noir', (.006, .006, .008), .3), 'bord': mat('bord', (.12, .125, .14), .22, 1)}
SCREENS = []
def screen_face(w, h, r, key):
    p0 = sorted(os.listdir(f'{UI}{key}'))[0]
    m, t = img_mat('ecran'+key, f'{UI}{key}/{p0}', .5, 1.0, .55); bsdf(m).inputs['Coat Roughness'].default_value = .03; bsdf(m).inputs['Specular IOR Level'].default_value = 0
    m.cycles.emission_sampling = 'NONE'
    s = face('ecran'+key, w, h, r, .0006, m); SCREENS.append((s, w, h, t, key)); return s
def phone(key='', loc=(0, 0, 0), rot=(90, 0, 0)):
    w, h = .665, 1.4391; bw, bh = w+.052, h+.052
    parts = [plate('coque', bw, bh, .118, -.079, -.004, M['bord'], .016), plate('dalle', bw-.012, bh-.012, .112, -.02, 0, M['noir'], .003), screen_face(w, h, .092, key)]
    for z, l in ((.22, .16),): b = box('b', .014, l, .03, M['bord'], .005); b.location = (bw/2+.002, z, -.057); parts.append(b)
    return grp('tel'+key, parts, loc, rot)
def tablet(key='', loc=(0, 0, 0), rot=(90, 0, 0)):
    w, h = 2.732/1.8*1.75, 1.75; bw, bh = w+.15, h+.15
    parts = [plate('coque', bw, bh, .12, -.07, -.006, M['bord'], .018), plate('dalle', bw-.014, bh-.014, .114, -.02, 0, M['noir'], .003), screen_face(w, h, .05, key)]
    return grp('tab'+key, parts, loc, rot)
cam = D.objects.new('cam', D.cameras.new('cam')); sc.collection.objects.link(cam); sc.camera = cam
def look(pos, tgt, lens, fstop=None, focus=None, roll=0):
    cam.location = pos; q = (Vector(tgt)-Vector(pos)).to_track_quat('-Z', 'Y'); cam.rotation_euler = (q.to_matrix() @ Matrix.Rotation(math.radians(roll), 3, 'Z')).to_euler(); cam.data.lens = lens
    cam.data.dof.use_dof = fstop is not None
    if fstop: cam.data.dof.aperture_fstop = fstop; cam.data.dof.focus_distance = focus or (Vector(tgt)-Vector(pos)).length
cam.data.clip_start = .05
world = D.worlds.new('w'); sc.world = world; world.use_nodes = True
def ambient(col, s): world.node_tree.nodes['Background'].inputs[0].default_value = (*col, 1); world.node_tree.nodes['Background'].inputs[1].default_value = s
BLUR = False
INK = lin('#12163A')
def cyc(col, rough=.6, w=40, back=6, coat=0):
    p = [(0, -14), (0, back)]+[(4-4*math.cos(i/20*math.pi/2), back+4*math.sin(i/20*math.pi/2)) for i in range(1, 21)]+[(22, back+4)]
    v = [q for z, y in p for q in ((-w/2, y, z), (w/2, y, z))]
    return obj('cyc', v, [(2*i, 2*i+1, 2*i+3, 2*i+2) for i in range(len(p)-1)], mat('cyc', col, rough, 0, coat), True)
def photo_tile(name, w, h, i=0, crop=(0, 0, 1, 1)):
    m, _ = img_mat('ph'+name, f'{ROOT}/tuiles/{name}.jpg', .4, 0, .6); b = bsdf(m); b.inputs['Coat Roughness'].default_value = .08
    n = m.node_tree; t = [x for x in n.nodes if x.type == 'TEX_IMAGE'][0]; n.links.new(t.outputs[0], b.inputs['Emission Color']); b.inputs['Emission Strength'].default_value = .32; m.cycles.emission_sampling = 'NONE'
    return grp('tuile', [plate('dos', w, h, .1, -.05, 0, mat('dos', (.8, .8, .82), .4), .012), face('f', w-.006, h-.006, .097, .0012, m, crop)])

if SHOT in ('studio', 'pay'):
    blue = SHOT == 'studio'
    cyc(lin('#1B2467') if blue else lin('#0C4A30'), .5, back=5)
    ambient((.35, .42, 1) if blue else (.35, 1, .6), .10)
    P = phone(rot=(90, 0, 0)); P.location = (0, 0, 1.75)
    k1 = area((-4.2, -2.2, 5.2), (0, 0, 1.6), 260, 2.6); k2 = area((4.6, 1.2, 3.2), (0, 0, 1.6), 240, .7, (.85, .9, 1), 4); area((-3.4, 2.4, 2.5), (0, 0, 1.7), 160, .5, (1, .93, .86), 4)
    area((0, 4.2, 2.6), (0, 9, 3.6), 300 if blue else 240, 3.4, (.55, .65, 1) if blue else (.5, 1, .7), 2.2)
    tiles = []
    if blue:
        L = [('thieb', .95, 1.35, -.15, 1.05, -8), ('yassa', .85, 1.75, .5, 2.75, -12), ('bissap', .8, -1.95, 1.6, 3.35, 10), ('dibi', .8, 2.85, 1.0, 1.75, -14), ('mafe', .75, .75, 2.2, 3.55, -4), ('cover', .7, .55, 3.2, .95, -4), ('fataya', .8, -2.5, 1.5, .62, 12), ('thiakry', .8, 3.4, 2.6, 3.3, -12)]
        for i, (n, s, x, y, z, a) in enumerate(L):
            if not os.path.exists(f'{ROOT}/tuiles/{n}.jpg'): continue
            g = photo_tile(n, s*(1.5 if n == 'cover' else 1), s); tiles.append((g, x, y, z, a, i))
    else:
        coins = []
        gold = mat('or', lin('#FFC21A'), .22, .9)
        for i in range(16):
            c = lathe('piece', [(0, -.03), (.15, -.03), (.165, -.02), (.165, .02), (.15, .03), (.135, .03), (.13, .018), (0, .018)], gold, 48); coins.append((c, random.uniform(-1, 1), random.uniform(.6, 1.1), random.uniform(-.7, .6), random.uniform(0, 6)))
    def pose(f):
        if blue:
            for g, x, y, z, a, i in tiles:
                e = out((f-180-i*1.5)/34, 4) if f < 300 else 1
                far = 1 if f < 300 else 1.12
                if V: x, z, y = x*.60, 1.62+(z-2.05)*1.15, y+.5
                g.hide_render = f >= 300 and i > 1 and (i in (2, 5, 6) if not V else i != 3)
                drift = (f-180)/300
                g.location = (x*far*mix(.15, 1, e), y+mix(1.2, 0, e), z+.10*drift*(1 if i % 2 else -1)); g.rotation_euler = (math.radians(90+4*math.sin(i*2.1)), math.radians(2.5*math.sin(i*1.7)), math.radians(a+7*drift*(1 if i % 2 else -1)))
                if f >= 300 and i < 2:  # les plats choisis passent au premier plan
                    t0 = TAPS['plus1'] if i == 0 else TAPS['plus2']; k = spring((f-t0)/30, 1.5, 6)
                    if V: A, B = ((-.1, .5, 1.6), (-.45, -.12, 2.02)) if i == 0 else ((.1, .5, 1.6), (.45, -.12, 1.42))
                    else: A, B = ((0, .55, 1.6), (-.74, -.10, 1.47)) if i == 0 else ((0, .6, 1.6), (-1.47, .02, 1.40))
                    if f > TAPS['envoyer']+2: q = inn((f-TAPS['envoyer']-2)/11, 2); B = Vector(B).lerp(Vector((B[0], B[1]+.1, 5.2)), q)
                    g.location = Vector(A).lerp(Vector(B), k); g.scale = [max(.01, mix(.35, .72 if not V else .34, min(1, k)))]*3; g.rotation_euler = (math.radians(90), 0, math.radians(mix(40, 10 if i == 0 else 14, k)))
                else: g.scale = [1, 1, 1]
            if f < 300:
                u = (f-180)/120; k = out(u/.42, 4)
                z0 = 2.13  # milieu de la photo d'accueil
                pos0, pos1 = Vector((0, -.98 if not V else -.88, z0)), Vector((.35, -4.7, 1.85)) if not V else Vector((.45, -4.3, 1.9))
                p = pos0.lerp(pos1, k)+Vector((-1.5*u*(1 if not V else .55), .35*u, 0)); t = Vector((mix(0, -.78 if not V else 0, k), 0, mix(z0, 1.82 if not V else 2.12, k)))
                look(p, t, 38 if not V else 40, 1.4 if not V else 1.6, focus=(p-Vector((0, 0, 1.75))).length)
                P.rotation_euler = (math.radians(90), 0, math.radians(mix(0, -10, k)+16*u*k))
            else:
                u = (f-300)/180; q = io((f-352)/22); r = io((f-404)/20)
                if V: p = Vector((mix(-.45, .35, u), mix(-2.85, -2.7, u), 1.92)); t = Vector((0, 0, 1.90)); l = 40
                else: p = Vector((mix(-.95, -.05, u), mix(-3.5, -3.3, u), 1.9)); t = Vector((-.72, 0, mix(1.78, 1.72, r))); l = 45
                look(p, t, l, 2.4, focus=(p-Vector((0, 0, 1.75))).length)
                P.rotation_euler = (math.radians(90), 0, math.radians(mix(-14, 6, io(u, 1.6))))
        else:
            u = (f-885)/75; k = spring((f-PAID)/30, 1.8, 6)
            P.rotation_euler = (math.radians(90), 0, math.radians(mix(13, -7, out(u, 2)))); P.location = (0, -.10*k*math.exp(-max(0, f-PAID)/9), 1.75)
            for c, a, v, y, r in coins:  # pièces qui jaillissent au moment du paiement
                t = max(0, f-PAID)/30; c.hide_render = f < PAID
                c.location = (a*(.5+2.7*t), .45+y*.5+.2*t, 1.6+v*4.4*t-4.6*t*t); c.rotation_euler = (r+7*t*v, 5*t*a, r)
            if V: p = Vector((mix(.5, -.1, out(u, 2)), mix(-2.9, -2.6, u), 1.92)); t = Vector((0, 0, 1.90)); l = 40
            else: p = Vector((mix(.3, -.65, out(u, 2)), mix(-3.4, -3.05, u), 1.85)); t = Vector((-.72, 0, 1.76)); l = 45
            look(p, t, l, 2.4, focus=(p-Vector((0, 0, 1.75))).length)
        if blue and 180 <= f < 215: return True

if SHOT in ('rooms', 'cards'):
    w = RW[V]; COL = ['#2D3A8C', '#CF3329', '#FFC21A', '#13774C', '#F4F5FA']; NAMES = ['Reçue', 'En\ncuisine' if False else 'En cuisine', 'Prête', 'Servie']
    HT = 8; YB = 1.9; ambient((1, 1, 1), .28)
    WM = mat('blanc', (.9, .9, .92), .4); KM = mat('encre', lin('#0A0C26'), .7)
    n = 5
    for i in range(-1, n+(SHOT == 'cards')):
        j = min(max(i, 0), 4) if SHOT == 'cards' else min(max(i, 0), 3); c = lin(COL[j]) if j != 2 else (.95, .66, .045); m = mat(f'mur{i}', c, .55)
        fl = obj('sol', [(w*i-w/2, -12, 0), (w*i+w/2, -12, 0), (w*i+w/2, YB, 0), (w*i-w/2, YB, 0)], [(0, 1, 2, 3)], mat(f'sol{i}', c, .28, 0, .25))
        obj('fond', [(w*i-w/2, YB, 0), (w*i+w/2, YB, 0), (w*i+w/2, YB, HT), (w*i-w/2, YB, HT)], [(0, 1, 2, 3)], m)
        if j < 4 or i == 4:
            d = box('cloison', .05, YB+3.2, HT, m); d.location = (w*i-w/2+.026, (YB-3.2)/2, 0)
            d = box('cloison', .05, YB+3.2, HT, m); d.location = (w*i+w/2-.026, (YB-3.2)/2, 0)
            d = box('chant', .10, .05, HT, WM); d.location = (w*i+w/2, -3.22, 0)
        e = (430 if j != 4 else 260)*(.8 if V else 1)
        area((w*i-w*.12, -1.7, 7.4), (w*i, .3, 1.2), e*(1.25 if j in (0, 3) else 1), 2.6); area((w*i-min(w*.42, 3), -3.0, 3.6), (w*i, .4, 1.4), 60, 1.0)
        if SHOT == 'rooms' and 0 <= i < 4:
            mt = KM if j == 2 else WM
            if V: text3d(NAMES[j], .60 if j == 1 else .84, mt, (w*i, YB-.16, 4.05), .16, 'CENTER')
            else: text3d(NAMES[j], 1.10 if j == 1 else 1.62, mt, (w*i-3.95, YB-.2, 3.02), .2)
    ox = -.62 if V else -1.05; S = .8 if V else 1.0
    def paint(i, a=.0, rough=.22, coat=.6): c = lin(COL[i]); return mat('obj', tuple(min(1, x*(1+a)+max(0, a)*.02) for x in c), rough, 0, coat)
    G = []
    # 0 : imprimante de tickets
    a, b = paint(0, .35), paint(0, -.45)
    corps = box('corps', 1.7, 1.35, 1.0, a, .16, 6); capot = box('capot', 1.36, .5, .10, b, .045); capot.location = (0, -.12, .97)
    socle = box('pied', 1.5, 1.15, .1, b, .03); voyant = lathe('v', arc(.05, 0, .03), emit('v', lin('#8FF0B8'), 6), 24); voyant.rotation_euler = (math.radians(90), 0, 0); voyant.location = (.58, -.68, .34)
    corps.location = (0, 0, .06); bouton = plate('bt', .42, .14, .07, 0, .05, b, .015); bouton.rotation_euler = (math.radians(90), 0, 0); bouton.location = (-.42, -.66, .34)
    tk, _ = img_mat('ticket', R+'/ui/ticket.png', .7); tk.use_backface_culling = False
    NP = 40; paper = obj('papier', [(0, 0, 0)]*(2*(NP+1)), [(2*i, 2*i+1, 2*i+3, 2*i+2) for i in range(NP)], tk, True, [(0, 0)]*(2*(NP+1)))
    G.append(grp('imprimante', [corps, capot, socle, voyant, bouton, paper], (ox, 0, 0), (0, 0, 24)))
    # 1 : marmite
    a, b = paint(1, .10), paint(1, -.35); cr = mat('chrome', (.9, .55, .5), .12, 1)
    pot = lathe('pot', [(0, .02), (.72, .02), (.86, .06), (.94, .18), (.97, .4), (.97, 1.02), (1.0, 1.05), (1.0, 1.1), (.93, 1.1), (.92, .95), (.0, .9)], a)
    hs = []
    for s in (-1, 1): h_ = torus('anse', .22, .055, b, 40, 14, -90, 90); h_.location = (s*.95, 0, .82); h_.rotation_euler = (0, 0, 0 if s > 0 else math.pi); h_.scale = (1, 1.25, 1); hs.append(h_)
    lid = grp('couvercle', [lathe('lc', [(1.02, 0), (1.03, .03), (.98, .07)]+[(.98*math.cos(math.radians(q)), .07+.30*math.sin(math.radians(q))) for q in range(5, 88, 5)]+[(0, .37)], a), lathe('bout', [(0, .36), (.07, .36), (.06, .43), (.14, .47), (.16, .53), (.12, .59), (0, .605)], cr)])
    tom = paint(1, .25, .12, 1); vert = mat('tige', lin('#7d1c16'), .4); toms = []
    for i in range(5):
        s = .20+.03*(i % 3); t = lathe('tomate', [(0, -s*.82)]+[(s*(1.08*math.cos(math.radians(q))), s*.85*math.sin(math.radians(q))) for q in range(-80, 71, 10)]+[(s*.2, s*.80), (0, s*.70)], tom, 48); st = lathe('tige', [(0, s*.68), (s*.13, s*.72), (s*.08, s*1.02), (0, s*1.03)], vert, 16); toms.append(grp('tom', [t, st]))
    G.append(grp('marmite', [pot, *hs, lid, *toms], (ox, 0, 0), (0, 0, -18)))
    # 2 : sonnette de service
    a, b = paint(2, .05, .12, 1), mat('encre2', INK, .3, 0, .6); laiton = mat('laiton', lin('#FFC42E'), .14, .85)
    base = lathe('base', [(0, 0), (1.0, 0), (1.03, .04), (1.03, .12), (.98, .17), (0, .17)], b); dome = lathe('dome', [(.93, .22), (.95, .23)]+[(.95*math.cos(math.radians(q)), .25+.72*math.sin(math.radians(q))**.95) for q in range(2, 88, 4)]+[(0, .97)], laiton)
    btn = grp('btn', [lathe('tige', [(0, .9), (.06, .9), (.06, 1.12), (0, 1.12)], b, 32), lathe('tete', [(0, 1.08), (.15, 1.08), (.19, 1.12), (.19, 1.17), (.14, 1.22), (0, 1.235)], b, 48)])
    waves = []
    for i in range(3): t = torus('onde', 1.0, .03, emit('onde', (1, .95, .8), 1.1), 128, 12); t.location = (0, YB-.35, .75); t.rotation_euler = (math.radians(90), 0, 0); waves.append(t)
    bell = grp('sonnette', [base, dome, btn], (ox, 0, 0)); G.append(grp('sonnettes', [bell, *waves])); bell.parent = G[-1]
    for t in waves: t.location.x = ox
    # 3 : cloche et assiette
    a, b = paint(3, .35, .1, 1), paint(3, -.3); ch = mat('argent', (.62, .92, .76), .07, 1)
    assiette = lathe('assiette', [(0, .05), (.75, .05), (1.25, .14), (1.32, .17), (1.32, .2), (1.24, .19), (.78, .10), (0, .10)], WM)
    cloche = grp('cloche', [lathe('cl', [(1.06, .0), (1.09, .02), (1.06, .05)]+[(1.03*math.cos(math.radians(q)), .05+.92*math.sin(math.radians(q))) for q in range(3, 88, 4)]+[(0, .97), ], ch), lathe('poig', [(0, .95), (.10, .95), (.05, 1.02), (.05, 1.07), (.13, 1.12), (.15, 1.19), (.10, 1.26), (0, 1.28)], ch, 48)])
    lueur = area((0, 0, .16), (0, 0, 3), 0, 1.3, (1, .72, .38)); lueur.data.shape = 'DISK'
    disque = lathe('halo', [(0, .115), (.70, .115), (.72, .112)], emit('halo', (1, .62, .28), 0), 64)
    parts = [assiette, cloche, lueur, disque]
    fk = plate('manche', .10, 1.1, .05, 0, .04, a, .012); fk.location = (-1.62, -.35, .02); parts.append(fk); ft = plate('ftete', .27, .34, .1, 0, .04, a, .012); ft.location = (-1.62, .28, .02); parts.append(ft)
    for q in (-1, 0, 1): d = plate('dent', .06, .42, .029, 0, .04, a, .01); d.location = (-1.62+.1*q, .55, .02); parts.append(d)
    kn = plate('lame', .17, .95, .08, 0, .035, a, .01); kn.location = (1.62, .3, .02); parts.append(kn); km = plate('manche2', .11, .85, .05, 0, .05, a, .012); km.location = (1.62, -.5, .02); parts.append(km)
    G.append(grp('service', parts, (ox, 0, 0), (0, 0, 0)))
    for i, g in enumerate(G): g.location.x += w*i; g.scale = [S]*3; g.location.x -= 0 if i != 2 else 0
    G[2].location = (w*2+ox*(1-S), 0, 0)
    # objet collé à la caméra
    rig = D.objects.new('rig', None); sc.collection.objects.link(rig)
    if SHOT == 'rooms': P = phone(rot=(90, 0, 0)); held = [P]
    else:
        held = []
        for i in (4, 5, 6):
            m, _ = img_mat(f'c{i}', f'{ROOT}/tuiles/carte{i}.png', .5); held.append(grp('carte', [plate('dos', 1.04, 1.48, .045, -.035, 0, mat('dos', (.88, .88, .9), .5), .006), face('f', 1.034, 1.474, .042, .001, m)]))
    for h_ in held: h_.parent = rig
    area((-2.4, -1.2, 2.6), (.6, 3.2, 0), 34*(1 if SHOT == 'rooms' else 3.2), 1.6, parent=rig); area((2.6, 1.6, .6), (.9, 3.4, 0), 26, .35, (1, 1, 1), 2.6, parent=rig)
    CD, CZ, LENS = (8.6, 2.2, 35) if not V else (8.6, 2.62, 50)
    BLUR = True
    def ticket(L):
        L = max(.02, L); wd = .5
        for i in range(NP+1):
            s = L*i/NP  # distance depuis la fente ; le papier se courbe vers l'avant
            th = 1.05*(s/2.2)**1.5; k = 24; y = z = 0
            for q in range(k): t = 1.05*((s*(q+.5)/k)/2.2)**1.5; y -= math.sin(t)*s/k; z += math.cos(t)*s/k
            for q, x in ((0, -wd), (1, wd)):
                paper.data.vertices[2*i+q].co = (x, y-.12, z+1.02); uvs[2*i+q] = (q, 1-(L-s)/1.70)
        l = paper.data.uv_layers.active.data
        for lp in paper.data.loops: l[lp.index].uv = uvs[lp.vertex_index]
        paper.data.update()
    uvs = [(0, 0)]*(2*(NP+1))
    def rig_at(f):
        s = room_s(f) if SHOT == 'rooms' else card_s(f)
        x = s*w; rig.location = (x, -CD, CZ); look((x, -CD, CZ), (x, 0, CZ), LENS, 2.0 if not V else 1.8, 4.6 if not V else 6.0); return s
    def keyed(o, fn, f):  # deux clés pour le flou de mouvement
        for d in (-1, 0, 1): fn(f+d); [o.keyframe_insert(p, frame=f+d) for p in ('location', 'rotation_euler', 'scale')]
    def pose(f):
        for o in (rig, cam, lid, *toms, btn, bell, cloche, *waves, *held): o.animation_data_clear()
        for d in (-1, 1, 0):
            g = f+d; rig_at(g); v = (rig_at(g+1)-rig_at(g-1))*w/2; rig_at(g)
            if SHOT == 'rooms':
                P.location = (1.02, 3.2, -.02) if not V else (.47, 4.75, -.92); P.rotation_euler = (math.radians(90), math.radians(-3-v*7), math.radians(-13-v*16))
                b = 480; t = g-b  # impression par à-coups, un par demi-temps
                r = (g-570)/30; hop = lambda t0, h, T: h*4*((r-t0)/T)*(1-(r-t0)/T) if 0 < r-t0 < T else 0
                z = sum(hop(q*.5, .55-.05*(q % 2), .42) for q in range(0, 8)); lid.location = (0, 0, 1.08+z); lid.rotation_euler = (.35*z*math.sin(r*6), .30*z, r*.6)
                for i, tm in enumerate(toms):
                    t0 = [.0, .5, 1., 1.5, 2.][i]; q = (r-t0) % 2.0 if r > t0 else -1; T_ = 1.05; h_ = 1.35+.22*(i % 2)
                    a = i*2.4+.6; u = q/T_; tm.location = (.95*math.cos(a)*u*.75, .5*math.sin(a)*u, .85+h_*4*u*(1-u)) if 0 < u < 1 else (0, 0, .5); tm.rotation_euler = (3*u+i, 2*u, i); tm.scale = [1 if 0 < u < 1 else .3]*3
                r = (g-660)/30; pr = sum(math.exp(-((r-q)/.045)**2) for q in (.5, .75)); btn.location = (0, 0, -.13*pr)
                k = sum((math.exp(-(r-q)*7)*math.sin((r-q)*38) if r > q else 0) for q in (.5, .75)); bell.rotation_euler = (0, .035*k, 0); bell.location = (ox, 0, .02*abs(k))
                for i, wv in enumerate(waves): q = r-.5-.25*i; e = out(q/1.1, 2.4); s_ = mix(.3, 2.9+.2*i, e); wv.scale = (s_, s_, max(.01, 1.6*(1-cl(q/1.1)))) if q > 0 else (.01, .01, .01)
                r = (g-750)/30; e = io((r-.9)/1.7, 2.6); cloche.location = (.9*e, 0, .13+2.5*e); cloche.rotation_euler = (0, .55*e, 0)
                if d == 0: lueur.data.energy = 300*cl((r-1.0)/1.2); bsdf(disque.data.materials[0]).inputs['Emission Strength'].default_value = 7*cl((r-.95)/.6)
            else:
                k = out((g-1262)/20, 3)
                for i, c in enumerate(held):
                    X, Y, Z = (0, 4.35, -.30) if not V else (0, 4.9, -.35)
                    if i == 0: c.location = (X, Y, Z); c.rotation_euler = (math.radians(90), math.radians(-v*5), math.radians(-6-v*13+6*k))
                    else: s_ = 1 if i == 1 else -1; c.location = (X+s_*mix(3.4, 1.16 if not V else 1.13, out((g-1258-4*i)/18, 3)), Y+.12, Z); c.rotation_euler = (math.radians(90), 0, math.radians(-s_*mix(50, 6, out((g-1258-4*i)/22, 3))))
                lid.location = (0, 0, 1.08); btn.location = (0, 0, 0); cloche.location = (0, 0, .13)
                for wv in waves: wv.scale = (.01, .01, .01)
                for tm in toms: tm.scale = [.3]*3; tm.location = (0, 0, .5)
            for o in (rig, cam, lid, *toms, btn, bell, cloche, *waves, *held):
                for p in ('location', 'rotation_euler', 'scale'): o.keyframe_insert(p, frame=g)
        t = f-480
        if SHOT == 'rooms': steps = sum(io((t-10-7.5*q)/6) for q in range(8))/8; ticket(.12+1.5*steps)
        else: ticket(1.0)
        return True

if SHOT == 'tabs':
    fl = obj('sol', [(-30, -12, 0), (30, -12, 0), (30, 20, 0), (-30, 20, 0)], [(0, 1, 2, 3)], mat('sol', (.008, .009, .016), .16, 0, .5)); ambient((.3, .4, 1), .006)
    n = fl.data.materials[0].node_tree; ns = n.nodes.new('ShaderNodeTexNoise'); ns.inputs['Scale'].default_value = 1.3; ns.inputs['Detail'].default_value = 6; mr = n.nodes.new('ShaderNodeMapRange'); mr.inputs['To Min'].default_value = .10; mr.inputs['To Max'].default_value = .30; n.links.new(ns.outputs[0], mr.inputs[0]); n.links.new(mr.outputs[0], bsdf(fl.data.materials[0]).inputs['Roughness'])
    SP = 6.5; dev = []; HTC = ['#2D3A8C', '#CF3329', '#13774C']
    for i in range(3):
        d = (phone if V else tablet)(str(i)); d.location = (SP*i, 0, .99 if not V else .80); dev.append(d); c = lin(HTC[i])
        # néon derrière chaque écran, couleur de l'étape
        q = area((SP*i, 3.4, 2.2), (SP*i, 0, .9), 170, 3.4, tuple(mix(x, 1, .12) for x in c), 1.0); area((SP*i-2.4, .7, 2.8), (SP*i, 0, 1), 46, .35, (1, 1, 1), 2.4); area((SP*i+2.6, .9, 2.6), (SP*i, 0, 1), 46, .35, (.8, .87, 1), 2.4)
        L_ = area((SP*i, -.35, 1.0), (SP*i, -3, .2), 9, 1.4, (.85, .9, 1)); L_.visible_glossy = False
        if i == 0: obj('mur', [(-40, 7, 0), (50, 7, 0), (50, 7, 12), (-40, 7, 12)], [(0, 1, 2, 3)], mat('m', (.05, .05, .07), .8))
        area((SP*i, 5.4, .2), (SP*i, 7, 3.2), 240 if V else 900, 4.5, c, .4)
    BLUR = False
    def pose(f):
        i = 0 if f < TAB_CUTS[0] else 1 if f < TAB_CUTS[1] else 2; a = (960, *TAB_CUTS)[i]; b = (*TAB_CUTS, 1200)[i]; u = (f-a)/(b-a); x = SP*i; s = 1 if i != 1 else -1
        e = out((f-a)/16, 3)
        if V: p = Vector((x+s*mix(1.25, -.35, out(u, 1.8)), mix(-2.6, -3.0, u), mix(1.15, 1.05, u))); t = Vector((x, 0, mix(1.0, 1.02, u))); l = 40
        else: p = Vector((x-.75+s*mix(1.7, -.5, out(u, 1.8)), mix(-4.75, -5.0, u), mix(1.5, 1.3, u))); t = Vector((x-.74, 0, 1.02)); l = 38
        look(p, t, l, 2.8)
        for k, d in enumerate(dev): d.rotation_euler = (math.radians(82 if not V else 84), 0, math.radians((s if k == i else 0)*mix(9, -3, u)))

# ---------- rendu ----------
sc.render.engine = 'CYCLES'; cy = sc.cycles; cy.device = 'CPU'; cy.samples = SPP; cy.use_adaptive_sampling = False; cy.use_denoising = not os.environ.get('NODN'); cy.denoiser = 'OPENIMAGEDENOISE'; cy.denoising_input_passes = 'RGB_ALBEDO_NORMAL'; cy.denoising_prefilter = 'FAST'
cy.max_bounces = 5; cy.diffuse_bounces = 2; cy.glossy_bounces = 3; cy.transmission_bounces = 2; cy.sample_clamp_indirect = 4; cy.sample_clamp_direct = 20; cy.caustics_reflective = False; cy.caustics_refractive = False; cy.use_light_tree = False; cy.blur_glossy = .5
r = sc.render; r.resolution_x, r.resolution_y = W, H; r.film_transparent = False; r.use_persistent_data = True; r.threads_mode = 'FIXED'; r.threads = int(os.environ.get('TH', 4)); r.use_motion_blur = BLUR and not os.environ.get('NOMB'); r.motion_blur_shutter = .5
sc.view_settings.view_transform = 'Raw'; r.image_settings.file_format = 'OPEN_EXR'; r.image_settings.color_depth = '16'; r.image_settings.exr_codec = 'ZIP'; r.image_settings.color_mode = 'RGB'
from bpy_extras.object_utils import world_to_camera_view as w2c
os.makedirs(OUT, exist_ok=True)
exec(os.environ.get('X', ''))
if os.environ.get('POSES'):
    R_ = {}
    for f in range(F0, F1):
        pose(f); sc.frame_set(f); bpy.context.view_layer.update(); dg = bpy.context.evaluated_depsgraph_get(); q = {}
        L_ = [(k or 'm', s_, a, b) for s_, a, b, t, k in SCREENS]
        if SHOT == 'studio': L_ += [(n_, tiles[i][0].children[1], w_, w_) for i, n_, w_ in ((0, 'thieb', .95), (1, 'yassa', .85))]
        if SHOT == 'cards': L_ += [(f'carte{4+i}', held[i].children[1], 1.034, 1.474) for i in (2, 1, 0)]
        for n_, o, a, b in L_:
            m_ = o.evaluated_get(dg).matrix_world; c_ = [w2c(sc, cam, m_ @ Vector((x*a/2, y*b/2, .001))) for x, y in ((-1, 1), (1, 1), (1, -1), (-1, -1))]
            if min(c.z for c in c_) > .02: q[n_] = [[c.x, 1-c.y] for c in c_]
        R_[f] = q
    json.dump(R_, open(f'{OUT}.json', 'w')); sys.exit()
frames = [f for f in range(F0, F1, STEP) if os.environ.get('TOUT') or rendu(f)]
for f in frames:
    path = f'{OUT}/{f:04d}'
    if os.path.exists(path+'.json'): continue
    t0 = time.time(); pose(f); sc.frame_set(f)
    if SHOT in ('rooms', 'cards', 'tabs'):  # seules les lampes proches du champ comptent
        for o in D.objects:
            if o.type == 'LIGHT' and o.parent is None: o.hide_render = abs(o.location.x-cam.location.x) > ((RW[V]*1.2+.6) if SHOT != 'tabs' else 5.2)
    for s, w_, h_, t, key in SCREENS:
        p = f'{UI}{key}/{f:04d}.jpg'
        if not os.path.exists(p): p = f'{UI}{key}/{sorted(os.listdir(f"{UI}{key}"))[0]}'
        if t.image.filepath != p: t.image.filepath = p; t.image.reload()
    bpy.context.view_layer.update(); dg = bpy.context.evaluated_depsgraph_get(); Q = {}
    for s, w_, h_, t, key in SCREENS:
        Q[key or 'm'] = [[(lambda c: (c.x*W, (1-c.y)*H, c.z))(w2c(sc, cam, s.evaluated_get(dg).matrix_world @ Vector((x*w_/2, y*h_/2, .0006))))] for x, y in ((-1, 1), (1, 1), (1, -1), (-1, -1))]
    r.filepath = path+'.exr'; bpy.ops.render.render(write_still=True); json.dump(Q, open(path+'.json', 'w')); print('IMG', f, round(time.time()-t0, 2), flush=True)
