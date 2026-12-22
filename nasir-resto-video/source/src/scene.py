# Terrasse de restaurant, de nuit. Usage : scene.py PLAN debut fin pas largeur hauteur echantillons dossier
import bpy, math, random, sys, os, time, json
from mathutils import Vector, Matrix, Euler, noise
A = sys.argv[sys.argv.index('--')+1:] if '--' in sys.argv else sys.argv[1:]
SHOT, F0, F1, STEP, W, H, SPP, OUT = A[0], int(A[1]), int(A[2]), int(A[3]), int(A[4]), int(A[5]), int(A[6]), A[7]
import os as _os; F = _os.path.dirname(_os.path.dirname(_os.path.abspath(__file__)))
VERT = H > W
FPS = 30
random.seed(7)
bpy.ops.wm.read_factory_settings(use_empty=True)
sc = bpy.context.scene
D = bpy.data
STATES = {'new': '#2D3A8C', 'kitchen': '#CF3329', 'ready': '#FFC21A', 'served': '#13774C'}

def lin(h):
    h = h.lstrip('#'); c = [int(h[i:i+2], 16)/255 for i in (0, 2, 4)]
    return tuple(((x+.055)/1.055)**2.4 if x > .04045 else x/12.92 for x in c)
def smooth(x): x = max(0, min(1, x)); return x*x*(3-2*x)
def ease(x, p=3): x = max(0, min(1, x)); return 1-(1-x)**p
def easein(x, p=3): x = max(0, min(1, x)); return x**p
def io(x, p=3): x = max(0, min(1, x)); return .5*(2*x)**p if x < .5 else 1-.5*(2-2*x)**p
def mix(a, b, t): return a+(b-a)*t
def vmix(a, b, t): return Vector(a).lerp(Vector(b), t)

# ---------- matières ----------
def mat(name, col=(.8, .8, .8), rough=.5, metal=0, **k):
    m = D.materials.new(name); m.use_nodes = True; b = m.node_tree.nodes['Principled BSDF']
    b.inputs['Base Color'].default_value = (*col, 1); b.inputs['Roughness'].default_value = rough; b.inputs['Metallic'].default_value = metal
    for a, v in k.items(): b.inputs[a.replace('_', ' ')].default_value = v
    return m
def bsdf(m): return m.node_tree.nodes['Principled BSDF']
def emit(name, col, s):
    m = D.materials.new(name); m.use_nodes = True; n = m.node_tree; n.nodes.clear()
    e = n.nodes.new('ShaderNodeEmission'); o = n.nodes.new('ShaderNodeOutputMaterial'); e.inputs[0].default_value = (*col, 1); e.inputs[1].default_value = s
    n.links.new(e.outputs[0], o.inputs[0]); return m
def wood(name, c1, c2, c3, rough, scale=1.0, bump=.12):
    m = mat(name, c1, rough); n = m.node_tree; N = n.nodes; L = n.links; b = bsdf(m)
    tc = N.new('ShaderNodeTexCoord'); mp = N.new('ShaderNodeMapping'); mp.inputs['Scale'].default_value = (1.6*scale, 26*scale, 26*scale)
    L.new(tc.outputs['Object'], mp.inputs[0])
    a = N.new('ShaderNodeTexNoise'); a.inputs['Scale'].default_value = 2.2; a.inputs['Detail'].default_value = 7; a.inputs['Roughness'].default_value = .62; a.inputs['Distortion'].default_value = .5
    L.new(mp.outputs[0], a.inputs['Vector'])
    r = N.new('ShaderNodeValToRGB'); r.color_ramp.elements[0].position = .32; r.color_ramp.elements[0].color = (*c1, 1); r.color_ramp.elements[1].position = .72; r.color_ramp.elements[1].color = (*c3, 1)
    e = r.color_ramp.elements.new(.5); e.color = (*c2, 1)
    L.new(a.outputs[0], r.inputs[0]); L.new(r.outputs[0], b.inputs['Base Color'])
    bp = N.new('ShaderNodeBump'); bp.inputs['Strength'].default_value = bump; bp.inputs['Distance'].default_value = .0006; L.new(a.outputs[0], bp.inputs['Height']); L.new(bp.outputs[0], b.inputs['Normal'])
    mr = N.new('ShaderNodeMapRange'); mr.inputs['To Min'].default_value = rough-.09; mr.inputs['To Max'].default_value = rough+.14; L.new(a.outputs[0], mr.inputs[0]); L.new(mr.outputs[0], b.inputs['Roughness'])
    return m
def image_mat(name, path, rough, emission=0, coat=0):
    m = mat(name, (0, 0, 0), rough); n = m.node_tree; b = bsdf(m); t = n.nodes.new('ShaderNodeTexImage'); t.image = D.images.load(path); t.extension = 'EXTEND'; t.interpolation = 'Cubic'
    if emission: n.links.new(t.outputs[0], b.inputs['Emission Color']); b.inputs['Emission Strength'].default_value = emission
    else: n.links.new(t.outputs[0], b.inputs['Base Color'])
    b.inputs['Coat Weight'].default_value = coat; b.inputs['Coat Roughness'].default_value = .04
    return m, t

M = {}
M['table'] = wood('table', (.030, .013, .007), (.075, .034, .017), (.155, .078, .040), .34)
M['oak'] = wood('oak', (.22, .115, .052), (.34, .19, .095), (.45, .27, .15), .5, 6)
M['brass'] = mat('brass', (.72, .42, .17), .28, 1)
M['noir'] = mat('noir', (.012, .013, .018), .42, .6)
M['titane'] = mat('titane', (.05, .052, .06), .3, 1)
M['vitre'] = mat('vitre', (.004, .004, .006), .06, 0, Coat_Weight=1.0)
M['abat'] = emit('abat', (1, .56, .24), 5.5); M['abat2'] = emit('abat2', (1, .56, .24), 5.5); M['abat2'].cycles.emission_sampling = 'NONE'
M['sol'] = mat('sol', (.035, .028, .030), .38)
M['chaise'] = mat('chaise', (.05, .022, .012), .5)
M['mur'] = mat('mur', (.06, .035, .035), .85)
M['bulbe'] = emit('bulbe', (1, .58, .25), 26)
M['fil'] = mat('fil', (.01, .01, .01), .6)
for k in ('bulbe', 'abat'): M[k].cycles.emission_sampling = 'NONE'
# sol : dalles sombres
n = M['sol'].node_tree; b = bsdf(M['sol']); tc = n.nodes.new('ShaderNodeTexCoord'); br = n.nodes.new('ShaderNodeTexBrick')
br.offset = 0; br.inputs['Scale'].default_value = 1; br.inputs['Brick Width'].default_value = .4; br.inputs['Row Height'].default_value = .4; br.inputs['Mortar Size'].default_value = .006
br.inputs['Color1'].default_value = (.040, .030, .031, 1); br.inputs['Color2'].default_value = (.058, .042, .040, 1); br.inputs['Mortar'].default_value = (.012, .010, .011, 1)
n.links.new(tc.outputs['Object'], br.inputs['Vector']); n.links.new(br.outputs[0], b.inputs['Base Color'])
# verre et bissap : l'ombre laisse passer la couleur
def clear(name, col, ior, rough=0.0):
    m = D.materials.new(name); m.use_nodes = True; n = m.node_tree; N = n.nodes; L = n.links; N.clear()
    g = N.new('ShaderNodeBsdfGlass'); g.inputs['Color'].default_value = (*col, 1); g.inputs['IOR'].default_value = ior; g.inputs['Roughness'].default_value = rough
    t = N.new('ShaderNodeBsdfTransparent'); t.inputs[0].default_value = (*col, 1); lp = N.new('ShaderNodeLightPath'); mx = N.new('ShaderNodeMixShader'); o = N.new('ShaderNodeOutputMaterial')
    mt = N.new('ShaderNodeMath'); mt.operation = 'MAXIMUM'; L.new(lp.outputs['Is Shadow Ray'], mt.inputs[0]); L.new(lp.outputs['Is Diffuse Ray'], mt.inputs[1])
    L.new(mt.outputs[0], mx.inputs[0]); L.new(g.outputs[0], mx.inputs[1]); L.new(t.outputs[0], mx.inputs[2]); L.new(mx.outputs[0], o.inputs[0]); return m
M['verre'] = clear('verre', (.97, .98, .98), 1.45)
M['bissap'] = clear('bissap', (.80, .045, .11), 1.33)
_n = M['bissap'].node_tree; _o = [x for x in _n.nodes if x.type == 'OUTPUT_MATERIAL'][0]; _p = _o.inputs[0].links[0].from_node; _e = _n.nodes.new('ShaderNodeEmission'); _e.inputs[0].default_value = (.60, .010, .045, 1); _e.inputs[1].default_value = .10; _a = _n.nodes.new('ShaderNodeAddShader'); _n.links.new(_p.outputs[0], _a.inputs[0]); _n.links.new(_e.outputs[0], _a.inputs[1]); _n.links.new(_a.outputs[0], _o.inputs[0]); M['bissap'].cycles.emission_sampling = 'NONE'
M['glace'] = clear('glace', (.95, .80, .82), 1.25, .08)
M['menthe'] = mat('menthe', (.05, .22, .04), .45, 0, Subsurface_Weight=.2)
M['bambou'] = mat('bambou', (.50, .33, .14), .5)
M['ceram'] = mat('ceram', (.62, .60, .56), .22, 0, Coat_Weight=.6)
M['riz'] = mat('riz', (.93, .86, .70), .34, 0, Coat_Weight=.35)
M['oignon'] = mat('oignon', (.86, .47, .09), .2, 0, Transmission_Weight=.18, Coat_Weight=.7)
M['sauce'] = mat('sauce', (.50, .24, .045), .1, 0, Coat_Weight=1.0)
M['persil'] = mat('persil', (.09, .27, .03), .4)
M['carotte'] = mat('carotte', (.85, .24, .03), .28, 0, Coat_Weight=.5)
M['olive'] = mat('olive', (.10, .13, .03), .15, 0, Coat_Weight=.8)
M['poulet'] = mat('poulet', (.30, .105, .028), .3, 0, Coat_Weight=.5)
M['citron'] = mat('citron', (.80, .66, .10), .35)
n = M['poulet'].node_tree; ns = n.nodes.new('ShaderNodeTexNoise'); ns.inputs['Scale'].default_value = 42; ns.inputs['Detail'].default_value = 8; rp = n.nodes.new('ShaderNodeValToRGB')
rp.color_ramp.elements[0].position = .38; rp.color_ramp.elements[0].color = (.035, .012, .005, 1); rp.color_ramp.elements[1].position = .66; rp.color_ramp.elements[1].color = (.46, .19, .045, 1)
n.links.new(ns.outputs[0], rp.inputs[0]); n.links.new(rp.outputs[0], bsdf(M['poulet']).inputs['Base Color']); bp = n.nodes.new('ShaderNodeBump'); bp.inputs['Strength'].default_value = .5; bp.inputs['Distance'].default_value = .002; n.links.new(ns.outputs[0], bp.inputs['Height']); n.links.new(bp.outputs[0], bsdf(M['poulet']).inputs['Normal'])

# ---------- formes ----------
def obj(name, verts, faces, m=None, smoothf=False, uv=None):
    me = D.meshes.new(name); me.from_pydata(verts, [], faces); me.update()
    if smoothf:
        for p in me.polygons: p.use_smooth = True
    if uv:
        l = me.uv_layers.new(); 
        for lp in me.loops: l.data[lp.index].uv = uv[lp.vertex_index]
    o = D.objects.new(name, me); sc.collection.objects.link(o)
    if m: me.materials.append(m)
    return o
def bevel(o, w, seg=3):
    b = o.modifiers.new('b', 'BEVEL'); b.width = w; b.segments = seg; b.limit_method = 'ANGLE'; b.angle_limit = math.radians(40)
    for p in o.data.polygons: p.use_smooth = True
    return o
def box(name, sx, sy, sz, m, bev=0, seg=3):
    x, y, z = sx/2, sy/2, sz
    o = obj(name, [(-x, -y, 0), (x, -y, 0), (x, y, 0), (-x, y, 0), (-x, -y, z), (x, -y, z), (x, y, z), (-x, y, z)], [(3, 2, 1, 0), (4, 5, 6, 7), (0, 1, 5, 4), (1, 2, 6, 5), (2, 3, 7, 6), (3, 0, 4, 7)], m)
    return bevel(o, bev, seg) if bev else o
def lathe(name, prof, m, n=64):
    v = []; f = []
    for i in range(n):
        a = 2*math.pi*i/n
        for r, z in prof: v.append((r*math.cos(a), r*math.sin(a), z))
    k = len(prof)
    for i in range(n):
        for j in range(k-1): f.append((i*k+j, ((i+1) % n)*k+j, ((i+1) % n)*k+j+1, i*k+j+1))
    return obj(name, v, f, m, True)
def rrect(w, h, r, n=10):
    p = []
    for cx, cy, a0 in ((w/2-r, h/2-r, 0), (-w/2+r, h/2-r, 90), (-w/2+r, -h/2+r, 180), (w/2-r, -h/2+r, 270)):
        for i in range(n+1):
            a = math.radians(a0+90*i/n); p.append((cx+r*math.cos(a), cy+r*math.sin(a)))
    return p
def plate(name, w, h, r, z0, z1, m, bev=0, n=10):
    p = rrect(w, h, r, n); k = len(p); v = [(x, y, z0) for x, y in p]+[(x, y, z1) for x, y in p]
    f = [tuple(range(k-1, -1, -1)), tuple(range(k, 2*k))]+[(i, (i+1) % k, k+(i+1) % k, k+i) for i in range(k)]
    o = obj(name, v, f, m); return bevel(o, bev, 3) if bev else o
def group(name, parts):
    e = D.objects.new(name, None); sc.collection.objects.link(e)
    for p in parts: p.parent = e
    return e
def dup(o, name=None):
    c = o.copy(); sc.collection.objects.link(c); return c
def light(name, kind, loc, energy, col, size=.1, target=None):
    l = D.lights.new(name, kind); l.energy = energy; l.color = col
    if kind == 'AREA': l.size = size
    else: l.shadow_soft_size = size
    o = D.objects.new(name, l); sc.collection.objects.link(o); o.location = loc
    if target is not None: o.rotation_euler = (Vector(target)-Vector(loc)).to_track_quat('-Z', 'Y').to_euler()
    return o

T = .75  # hauteur du plateau
CARD_IMG = F+'/tex/carte5.png'
card_m, _ = image_mat('carte', CARD_IMG, .55)
def make_card():
    w, h = .105, .148
    p = plate('papier', w, h, .004, 0, .0014, mat('papier', (.86, .86, .85), .6))
    pts = rrect(w, h, .004); f = obj('face', [(x, y, .0015) for x, y in pts], [tuple(range(len(pts)))], card_m, uv=[(x/w+.5, y/h+.5) for x, y in pts])
    c = group('carteg', [p, f]); c.rotation_euler = (math.radians(82), 0, 0); c.location = (0, .004, .012+h/2*math.sin(math.radians(82)))
    s = box('socle', .125, .046, .024, M['oak'], .003)
    return group('support', [c, s])
def make_glass():
    g = lathe('verre', [(0, 0), (.0275, 0), (.029, .002), (.034, .12), (.0332, .1205), (.0318, .12), (.0272, .008), (0, .007)], M['verre'])
    l = lathe('jus', [(0, .0072), (.02705, .0082), (.0309, .0985), (.0302, .0992), (0, .0988)], M['bissap'])
    parts = [g, l]
    for i, (x, y, z, a) in enumerate(((-.009, .004, .088, .3), (.011, -.006, .090, 1.0), (.002, .013, .084, 2.1))):
        c = box('glacon', .019, .019, .019, M['glace'], .003); c.location = (x, y, z); c.rotation_euler = (.3+i*.4, .2*i, a); parts.append(c)
    s = lathe('paille', [(.0026, .012), (.0032, .012), (.0032, .185), (.0026, .185), (.0026, .012)], M['bambou'], 20); s.rotation_euler = (.0, .17, .5); s.location = (-.010, -.006, 0); parts.append(s)
    for i in range(5):
        a = i*1.35; v = []; f = []
        for j in range(9):
            t = j/8; w = .0085*math.sin(math.pi*min(1, t*.92+.06))**.8; z = .010*math.sin(t*2.2); x = t*.026
            v += [(x, -w, z+.0016), (x, 0, z), (x, w, z+.0016)]
        for j in range(8): f += [(j*3, j*3+3, j*3+4, j*3+1), (j*3+1, j*3+4, j*3+5, j*3+2)]
        lf = obj('feuille', v, f, M['menthe'], True); lf.location = (.010+.003*math.cos(a), .008+.003*math.sin(a), .102+.004*(i % 3)); lf.rotation_euler = (.2, -.55-.12*i, a); parts.append(lf)
    return group('bissap', parts)
def make_lamp():
    b = lathe('pied', [(0, 0), (.044, 0), (.046, .002), (.046, .008), (.043, .011), (.007, .013), (.0045, .02), (.0045, .235), (0, .236)], M['brass'])
    s = lathe('abatjour', [(.057, .205), (.058, .206), (.042, .272), (.041, .272), (.057, .205)], M['abat'])
    t = lathe('coiffe', [(0, .2735), (.0425, .2735), (.043, .272), (.043, .2705), (0, .2705)], M['brass'])
    return group('lampe', [b, s, t])
SCREEN_W, SCREEN_H = .0665, .1439
def make_phone(img, strength):
    w, h, t = SCREEN_W+.0052, SCREEN_H+.0052, .0079
    body = plate('coque', w, h, .0118, -t, -.0004, M['titane'], .0016)
    glass = plate('vitre', w-.0008, h-.0008, .0114, -.0005, 0, M['vitre'], .0002)
    m, tex = image_mat('ecran', img, .07, strength, 0)
    pts = rrect(SCREEN_W, SCREEN_H, .0092, 12); s = obj('ecran', [(x, y, .00012) for x, y in pts], [tuple(range(len(pts)))], m, uv=[(x/SCREEN_W+.5, y/SCREEN_H+.5) for x, y in pts])
    cam = lathe('objectif', [(0, .00014), (.0017, .00014), (.0017, .0001)], M['vitre'], 24); cam.location = (0, h/2-.0075, .0001)
    return group('telephone', [body, glass, s, cam]), m, tex
def make_plate():
    r = random.Random(3); p = lathe('assiette', [(0, .004), (.06, .004), (.066, 0), (.072, .001), (.098, .022), (.128, .028), (.131, .030), (.128, .0315), (.097, .026), (.070, .008), (0, .008)], M['ceram'], 96); parts = [p]
    g = obj('grain', *(lambda R: ([(R[0]*math.sin(a)*math.cos(q), R[0]*math.sin(a)*math.sin(q), R[1]*math.cos(a)) for a in (0.001, .6, 1.2, 1.94, 2.54, 3.14) for q in [k*math.pi/3 for k in range(6)]], [(i*6+j, i*6+(j+1) % 6, (i+1)*6+(j+1) % 6, (i+1)*6+j) for i in range(5) for j in range(6)]))((.00095, .0033)), M['riz'], True)
    dome = lambda x, y, cx, cy, R, hh: max(0, hh*(1-((x-cx)**2+(y-cy)**2)/R**2))
    under = obj('fondriz', [(0, 0, 0)], [], M['riz']); vs = []; fs = []; K = 26
    for i in range(K+1):
        for j in range(K+1): x = -.03+(.066*(2*i/K-1)); y = .066*(2*j/K-1); vs.append((x, y, .007+dome(x, y, -.03, 0, .064, .034)))
    for i in range(K):
        for j in range(K): fs.append((i*(K+1)+j, (i+1)*(K+1)+j, (i+1)*(K+1)+j+1, i*(K+1)+j+1))
    parts.append(obj('monticule', vs, fs, M['riz'], True)); D.objects.remove(under)
    for i in range(3400):
        a = r.uniform(0, 6.283); q = .066*math.sqrt(r.random()); x, y = -.03+q*math.cos(a), q*math.sin(a); c = dup(g); c.location = (x, y, .0075+dome(x, y, -.03, 0, .064, .034)+r.uniform(-.0008, .0014)); c.rotation_euler = (math.pi/2+r.uniform(-.5, .5), r.uniform(-.4, .4), r.uniform(0, 6.28)); parts.append(c)
    g.location = (0, 0, .004); parts.append(g)
    # poulet : haut de cuisse et pilon
    for (x, y, z, sx, sy, sz, rz) in ((.040, .012, .026, .036, .026, .019, .5), (.052, -.022, .022, .030, .017, .015, -.4), (.022, -.034, .020, .024, .018, .013, .9)):
        v = []; f = []; U, Vv = 28, 18
        for i in range(Vv+1):
            for j in range(U):
                a = math.pi*i/Vv; q = 2*math.pi*j/U; d = Vector((math.sin(a)*math.cos(q), math.sin(a)*math.sin(q), math.cos(a))); k = 1+.16*noise.noise(d*2.3+Vector((x*50, y*50, 0)))+.05*noise.noise(d*7); k *= 1-.25*max(0, d.x)**2; v.append((d.x*sx*k, d.y*sy*k, d.z*sz*k))
        for i in range(Vv):
            for j in range(U): f.append((i*U+j, i*U+(j+1) % U, (i+1)*U+(j+1) % U, (i+1)*U+j))
        o = obj('poulet', v, f, M['poulet'], True); o.location = (x, y, z); o.rotation_euler = (.1, .1, rz); parts.append(o)
    parts.append(lathe('sauce', [(0, .0135), (.030, .0132), (.044, .0112), (.049, .0088)], M['sauce'], 60)); parts[-1].location = (.036, -.006, 0); parts[-1].scale = (1.05, 1.15, 1)
    top = lambda x, y: max(.012, .012+.030*(1-((x-.040)**2/.0019+(y+.007)**2/.0024)))
    for i in range(150):
        L_ = r.uniform(.018, .040); q = r.uniform(0, 6.28); d = .052*math.sqrt(r.random()); cx, cy = .037+d*math.cos(q), -.006+d*1.0*math.sin(q); dirn = r.uniform(0, 6.28); curl = r.uniform(-55, 55); wd = r.uniform(.0011, .0021); th = .00045; v = []; f = []; K = 14; x, y = cx, cy; h0 = r.uniform(0, .006); ph = r.uniform(0, 6)
        for j in range(K+1):
            t = j/K; an = dirn+curl*(t*L_); x += math.cos(an)*L_/K; y += math.sin(an)*L_/K; nx, ny = -math.sin(an), math.cos(an); z = top(x, y)+h0+.0016*math.sin(ph+t*5); tw = .8*math.sin(ph+t*3)
            ux, uy, uz = nx*math.cos(tw), ny*math.cos(tw), math.sin(tw); w_ = wd*(.35+.65*math.sin(math.pi*min(1, max(0, t*.94+.03)))**.5)
            v += [(x-ux*w_, y-uy*w_, z-uz*w_-th), (x+ux*w_, y+uy*w_, z+uz*w_-th), (x+ux*w_, y+uy*w_, z+uz*w_+th), (x-ux*w_, y-uy*w_, z-uz*w_+th)]
        for j in range(K):
            for k in range(4): f.append((j*4+k, j*4+(k+1) % 4, j*4+4+(k+1) % 4, j*4+4+k))
        parts.append(obj('oignon', v, f, M['oignon'], True))
    for i in range(46):
        q = r.uniform(0, 6.28); d = .062*math.sqrt(r.random()); x, y = .022+d*math.cos(q), d*math.sin(q); c = box('persil', r.uniform(.0015, .004), r.uniform(.001, .0025), .0004, M['persil']); c.location = (x, y, max(top(x, y)+.006, .009+dome(x, y, -.03, 0, .064, .034))); c.rotation_euler = (r.uniform(-.6, .6), r.uniform(-.6, .6), q); parts.append(c)
    for i in range(7):
        q = r.uniform(-1.6, 1.8); d = r.uniform(.040, .056); x, y = .036+d*math.cos(q), -.006+d*math.sin(q); c = lathe('carotte', [(0, 0), (.0058, 0), (.0064, .0006), (.0064, .0030), (.0058, .0036), (0, .0036)], M['carotte'], 24); c.location = (x, y, .015); c.rotation_euler = (r.uniform(-.5, .5), r.uniform(-.5, .5), 0); parts.append(c)
    for i in range(5):
        q = r.uniform(0, 6.28); d = r.uniform(.015, .05); x, y = .036+d*math.cos(q), -.006+d*math.sin(q); c = lathe('olive', [(0, -.006), (.0042, -.0042), (.0056, 0), (.0042, .0042), (0, .006)], M['olive'], 20); c.location = (x, y, top(x, y)+.006); c.rotation_euler = (1.4, .3, q); parts.append(c)
    c = lathe('citron', [(0, 0), (.017, 0), (.0185, .001), (.0185, .003), (.017, .004), (0, .004)], M['citron'], 40); c.location = (-.052, -.052, .031); c.rotation_euler = (1.0, .1, .6); parts.append(c)
    return group('plat', parts)
def make_table():
    top = box('plateau', .80, .80, .034, M['table'], .004); top.location.z = T-.034
    leg = lathe('fut', [(.0, .0), (.22, 0), (.22, .012), (.03, .02), (.03, T-.034)], M['noir'], 32)
    return group('table', [top, leg])
def make_chair():
    p = []; s = box('assise', .42, .42, .03, M['chaise'], .008); s.location.z = .44; p.append(s)
    for x in (-.18, .18):
        for y in (-.18, .18): l = box('pied', .03, .03, .44 if y < 0 else .82, M['chaise'], .004); l.location = (x, y, 0); p.append(l)
    for z in (.60, .72): d = box('dossier', .40, .022, .07, M['chaise'], .006); d.location = (0, .18, z); p.append(d)
    return group('chaise', p)
def clone(e):
    c = D.objects.new(e.name, None); sc.collection.objects.link(c)
    for ch in e.children:
        k = clone(ch) if ch.type == 'EMPTY' else dup(ch); k.parent = c; k.location = ch.location; k.rotation_euler = ch.rotation_euler; k.scale = ch.scale
    return c

# ---------- décor ----------
floor = obj('sol', [(-30, -30, 0), (30, -30, 0), (30, 30, 0), (-30, 30, 0)], [(0, 1, 2, 3)], M['sol'])
PX, PY = 1.62, 1.62
wide = SHOT == 'D'
COLS, ROWS = ((range(-3, 4), range(-5, 6)) if VERT else (range(-4, 5), range(-3, 4))) if wide else (range(-2, 3), range(0, 4))
table = make_table(); chair = make_chair()
lamp = make_lamp(); glass = make_glass(); support = make_card()
TABLES = []; LAMPS = []
for iy in ROWS:
    for ix in COLS:
        hero = ix == 0 and iy == 0
        o = Vector((ix*PX, iy*PY, 0))
        t = table if hero else clone(table); t.location = o
        for sx, rz in ((-1, math.pi/2), (1, -math.pi/2)):
            c = clone(chair); c.location = o+Vector((sx*.60, .02, 0)); c.rotation_euler.z = rz
        l = lamp if hero else clone(lamp); l.location = o+Vector((-.15, .23, T) if VERT and hero and not wide else (-.24, .20, T))
        if not hero:
            for q in l.children:
                if q.name.startswith('abatjour'): q.material_slots[0].link = 'OBJECT'; q.material_slots[0].material = M['abat2']
        s = support if hero else clone(support); s.location = o+Vector((.10, .12, T)); s.rotation_euler.z = -.10
        if not hero:
            g = clone(glass); g.location = o+Vector((.24, -.12, T))
        TABLES.append((ix, iy, o))
        LAMPS.append((hero, light('lampe', 'POINT', o+Vector((-.15, .23, T+.195) if VERT and hero and not wide else (-.24, .20, T+.195)), (2.6 if hero else 2.0), (1, .56, .25), .035)))
D.objects.remove(chair) if False else setattr(chair, 'location', (0, -40, 0))
glass.location = (.215, -.03, T); glass.rotation_euler.z = .4
# guirlandes
BULBS = [emit('bulbe%d' % k, (1, .58, .25), 26) for k in range(6)]
for m in BULBS: m.cycles.emission_sampling = 'NONE'
for k in range(4 if not wide else 5):
    y = (3.0, 5.6, 9.4, 14.0)[k] if not wide else (-6.6+k*3.3); pts = []
    for i in range(45):
        x = -11+22*i/44; sag = .32*(1-(((x+11) % 5.5)/2.75-1)**2); pts.append((x, y+.25*math.sin(k), (2.42 if not wide else 2.75)-sag+.10*math.sin(k*2.1)))
    cu = D.curves.new('fil', 'CURVE'); cu.dimensions = '3D'; sp = cu.splines.new('POLY'); sp.points.add(len(pts)-1)
    for q, a in zip(sp.points, pts): q.co = (*a, 1)
    cu.bevel_depth = .004; cu.materials.append(M['fil']); D.objects.link if False else sc.collection.objects.link(D.objects.new('fil', cu))
    for i, a in enumerate(pts):
        if i % (2 if not wide else 2) == k % 2:
            b0 = D.objects.get('bulbe0') or lathe('bulbe0', [(0, -.066), (.018, -.060), (.030, -.040), (.024, -.016), (.010, -.004), (0, 0)], M['bulbe'], 14)
            c = dup(b0); c.location = (a[0]+.1*math.sin(i*7+k), a[1], a[2]); c.material_slots[0].link = 'OBJECT'; c.material_slots[0].material = BULBS[k]
D.objects['bulbe0'].location = (0, -40, 2)
wall = box('mur', 40, .2, 3.4, M['mur']); wall.location = (0, 18.4, 0)
for x in (-1, 0, 1): light('applique', 'AREA', (x*6, 17.6, .25), 90, (1, .42, .16), 2.5, (x*6, 18.4, 2))
w = D.worlds.new('nuit'); sc.world = w; w.use_nodes = True; n = w.node_tree; bg = n.nodes['Background']; bg.inputs[0].default_value = (.018, .026, .075, 1); bg.inputs[1].default_value = .55
# lumières de tournage
key = light('cle', 'AREA', (-.9, -.35, 2.0), 7, (1, .72, .45), .7, (0, .05, .8))
dos = light('dos', 'AREA', (.36, .30, .86), 1.1, (1, .60, .34), .16, (.215, -.03, .80)); dos.visible_camera = False
rim = light('contre', 'AREA', (.95, 1.1, 1.65), 8, (.45, .58, 1), .6, (.05, .05, .82))
# ---------- états des tables (plan large) ----------
def pool_mat(k):
    m = D.materials.new('halo-'+k); m.use_nodes = True; n = m.node_tree; N = n.nodes; L = n.links; N.clear()
    e = N.new('ShaderNodeEmission'); e.inputs[0].default_value = (*lin(STATES[k]), 1); e.inputs[1].default_value = 0; t = N.new('ShaderNodeBsdfTransparent'); a = N.new('ShaderNodeAddShader'); o = N.new('ShaderNodeOutputMaterial')
    L.new(e.outputs[0], a.inputs[0]); L.new(t.outputs[0], a.inputs[1]); L.new(a.outputs[0], o.inputs[0]); return m, e
# ---------- caméra ----------
cd = D.cameras.new('cam'); cam = D.objects.new('cam', cd); sc.collection.objects.link(cam); sc.camera = cam; cd.dof.use_dof = True; cd.sensor_width = 36; cd.sensor_fit = 'HORIZONTAL'; cd.clip_start = .005; cd.dof.aperture_blades = 0
def look(pos, tgt, lens, fstop, focus=None, roll=0):
    pos, tgt = Vector(pos), Vector(tgt); cam.location = pos; q = (tgt-pos).to_track_quat('-Z', 'Y'); cam.rotation_euler = (q @ Euler((0, 0, roll)).to_quaternion()).to_euler(); cd.lens = lens; cd.dof.aperture_fstop = fstop; cd.dof.focus_distance = ((Vector(focus) if focus is not None else tgt)-pos).length
phone = scr = tex = None
def screen(path):
    if tex.image.filepath != path:
        old = tex.image; tex.image = D.images.load(path, check_existing=True)

sys.path.insert(0, F+'/src'); import plans; plans.VERT = VERT
setup, frame, N_ = plans.PLANS[SHOT]
G = globals()
setup(G)

# ---------- rendu ----------
r = sc.render; r.engine = 'CYCLES'; r.resolution_x, r.resolution_y = W, H; r.fps = FPS; r.use_persistent_data = True; r.image_settings.file_format = 'OPEN_EXR'; r.image_settings.color_depth = '16'; r.image_settings.exr_codec = 'DWAA'; r.image_settings.color_mode = 'RGB'
c = sc.cycles; c.device = 'CPU'; c.samples = SPP; c.use_adaptive_sampling = True; c.adaptive_threshold = .03; c.use_denoising = True; c.denoiser = 'OPENIMAGEDENOISE'; c.denoising_input_passes = 'RGB_ALBEDO_NORMAL'; c.denoising_prefilter = 'FAST'
c.max_bounces = 7; c.diffuse_bounces = 2; c.glossy_bounces = 3; c.transmission_bounces = 7; c.transparent_max_bounces = 8; c.volume_bounces = 0; c.caustics_reflective = False; c.caustics_refractive = False; c.sample_clamp_indirect = 4; c.sample_clamp_direct = 0; c.use_light_tree = True; c.seed = 11
r.use_motion_blur = plans.BLUR.get(SHOT, False); r.motion_blur_shutter = .5
sc.view_settings.view_transform = 'Standard'
os.makedirs(OUT, exist_ok=True)
if r.use_motion_blur:
    for f in range(F0-1, F1+STEP+1): frame(G, f); [o.keyframe_insert(p, frame=f) for o in (cam, phone) if o for p in ('location', 'rotation_euler')]; cd.keyframe_insert('lens', frame=f); cd.dof.keyframe_insert('focus_distance', frame=f)
for f in range(F0, F1+1, STEP):
    p = f'{OUT}/{SHOT}{f:04d}.exr'
    if os.path.exists(p): continue
    t = time.time(); sc.frame_set(f); frame(G, f); bpy.context.view_layer.update()
    r.filepath = p; bpy.ops.render.render(write_still=True); print(f'IMAGE {SHOT} {f} {time.time()-t:.1f}s', flush=True)
