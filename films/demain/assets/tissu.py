"""Grand boubou : un vrai rectangle de tissu pose sur un corps, simule par Blender, bras droit qui se leve."""
import sys, pathlib; R = pathlib.Path(__file__).parent.parent; sys.path.insert(0, str(R / 'bpylib'))
import bpy, bmesh, math, numpy as np, time
from mathutils import Vector, Matrix
t0 = time.time(); bpy.ops.wm.read_factory_settings(use_empty=True); sc = bpy.context.scene; sc.render.fps = 24; NF = 150; sc.frame_start, sc.frame_end = 1, NF
def lisse(x): x = min(1, max(0, x)); return x * x * (3 - 2 * x)
# corps : capsules en maillage unique, anime par cles de forme (positions recalculees image par image)
def pose(f):
    """articulations a l'image f. z vers le haut, la figure regarde vers -y. Le geste commence a l'image 70."""
    k = lisse((f - 74) / 20); r = .02 * math.sin(f * .09); e = lisse((f - 70) / 26)
    ep = Vector((-.185, .0 + .01 * r, 1.36)); ed = Vector((.185, .0, 1.36))
    a = math.radians(-66 + 118 * k); b = math.radians(-50 + 128 * k)
    cd = ep + Vector((-math.cos(a) * .28, -.05 - .10 * k, math.sin(a) * .28)); md = cd + Vector((-math.cos(b) * .25 * (1 - .25 * k), -.05 - .06 * k, math.sin(b) * .25))
    cg = ed + Vector((.13, .01, -.25)); mg = cg + Vector((.02, -.09, -.23))
    return dict(cou=Vector((0, .0, 1.47)), tete=Vector((.012 * e * -1, -.015, 1.62)), ep=ep, ed=ed, cd=cd, md=md, cg=cg, mg=mg, bas=Vector((r, 0, .92)), poi=Vector((r * .5, -.02, 1.22)))
SEG = [('bas', 'poi', .150, .150), ('poi', 'cou', .150, .055), ('ep', 'ed', .070, .070), ('cou', 'tete', .055, .050), ('ep', 'cd', .056, .044), ('cd', 'md', .044, .032), ('ed', 'cg', .056, .044), ('cg', 'mg', .044, .032)]
def capsule(a, b, ra, rb, n=14, m=5):
    d = (b - a); L = d.length; d = d.normalized(); u = d.orthogonal().normalized(); w = d.cross(u); V = []
    for i in range(m + 1): t = -math.pi / 2 + math.pi / 2 * i / m; V.append((a + d * math.sin(t) * ra, math.cos(t) * ra))
    for i in range(m + 1): t = math.pi / 2 * i / m; V.append((b + d * math.sin(t) * rb, math.cos(t) * rb))
    return [c + (u * math.cos(2 * math.pi * k / n) + w * math.sin(2 * math.pi * k / n)) * r for c, r in V for k in range(n)], [(i * n + k, i * n + (k + 1) % n, (i + 1) * n + (k + 1) % n, (i + 1) * n + k) for i in range(len(V) - 1) for k in range(n)]
def corps(f):
    P = pose(f); V, F = [], []
    for a, b, ra, rb in SEG: v, q = capsule(P[a], P[b], ra, rb); F += [tuple(x + len(V) for x in y) for y in q]; V += v
    v, q = capsule(P['bas'] + Vector((0, 0, -.05)), Vector((P['bas'].x, 0, .10)), .165, .20); F += [tuple(x + len(V) for x in y) for y in q]; V += v; return V, F
V, F = corps(1); me = bpy.data.meshes.new('corps'); me.from_pydata(V, [], F); ob = bpy.data.objects.new('corps', me); sc.collection.objects.link(ob)
ob.shape_key_add(name='b'); 
for f in range(1, NF + 1, 3):
    k = ob.shape_key_add(name=f'k{f}'); v, _ = corps(f)
    for i, q in enumerate(v): k.data[i].co = q
    for ff, val in ((f - 3, 0.), (f, 1.), (f + 3, 0.)): k.value = val; k.keyframe_insert('value', frame=ff)
ad = ob.data.shape_keys.animation_data; act = ad.action
try: cur = act.fcurves
except AttributeError: cur = [c for l in act.layers for s in l.strips for cb in s.channelbags for c in cb.fcurves]
for c in cur:
    for p in c.keyframe_points: p.interpolation = 'LINEAR'
ob.modifiers.new('c', 'COLLISION'); ob.collision.thickness_outer = .012; ob.collision.cloth_friction = 12
# tissu : rectangle 1,50 m d'envergure x 2,72 m, encolure au centre, plie sur les epaules
nx, ny = 76, 130; W, L = 1.50, 2.74; bm = bmesh.new(); G = {}
for j in range(ny + 1):
    for i in range(nx + 1):
        x = (i / nx - .5) * W; s = (j / ny - .5) * L; e = (x / .115) ** 2 + ((s + .035) / .135) ** 2
        if e < 1: continue
        ab = abs(s); arc = .16; zc = 1.475 - .16 * max(0, abs(x) - .06) ** 1.0 * .55
        if ab < arc * math.pi / 2: y, z = math.sin(ab / arc) * arc, zc + (math.cos(ab / arc) - 1) * arc
        else: y, z = arc, zc - arc - (ab - arc * math.pi / 2)
        G[i, j] = bm.verts.new((x, math.copysign(y, s), z))
for j in range(ny):
    for i in range(nx):
        q = [G.get(k) for k in ((i, j), (i + 1, j), (i + 1, j + 1), (i, j + 1))]
        if all(q): bm.faces.new(q)
        elif sum(1 for a in q if a) == 3: bm.faces.new([a for a in q if a])
uvl = bm.loops.layers.uv.new('u'); 
for (i, j), v in G.items():
    for l in v.link_loops: l[uvl].uv = (i / nx, j / ny)
# coutures : cotes cousus sous les bras (aretes sans face, tirees l'une vers l'autre)
for j in range(0, 44):
    for i in (0, nx):
        a, b = G[i, j], G[i, ny - j]; bm.edges.new((a, b))
tm = bpy.data.meshes.new('tissu'); bm.to_mesh(tm); to = bpy.data.objects.new('tissu', tm); sc.collection.objects.link(to)
g = to.vertex_groups.new(name='col'); 
for (i, j), v in G.items():
    x = (i / nx - .5) * W; s = (j / ny - .5) * L; e = (x / .115) ** 2 + ((s + .035) / .135) ** 2
    if e < 1.55: g.add([v.index], 1., 'REPLACE')
c = to.modifiers.new('t', 'CLOTH'); st = c.settings; st.quality = 7; st.mass = .32; st.tension_stiffness = 26; st.compression_stiffness = 26; st.shear_stiffness = 9; st.bending_stiffness = 1.1; st.air_damping = 1.6; st.vertex_group_mass = 'col'; st.use_sewing_springs = True; st.sewing_force_max = 6
c.collision_settings.collision_quality = 3; c.collision_settings.distance_min = .010; c.collision_settings.use_self_collision = False; c.point_cache.frame_start, c.point_cache.frame_end = 1, NF
w = bpy.data.objects.new('vent', None); sc.collection.objects.link(w); w.location = (2.5, 1.5, 1.); w.rotation_euler = (math.radians(90), 0, math.radians(118))
bpy.context.view_layer.objects.active = w; w.select_set(True); bpy.ops.object.forcefield_toggle(); w.field.type = 'WIND'; w.field.noise = 1.2; w.field.flow = .4; w.field.strength = 0
for f in range(1, NF + 1, 6): w.field.strength = (26 + 22 * math.sin(f * .11) + 14 * math.sin(f * .31)) * lisse((f - 20) / 20); w.field.keyframe_insert('strength', frame=f)
bv = np.array([v.index for v in to.data.vertices]); out, crp = [], []
for f in range(1, NF + 1):
    sc.frame_set(f); dg = bpy.context.evaluated_depsgraph_get(); m = to.evaluated_get(dg).to_mesh(); a = np.empty(len(m.vertices) * 3, 'f4'); m.vertices.foreach_get('co', a)
    if f >= 60: out.append(a.reshape(-1, 3).copy()); P = pose(f); crp.append([list(P[k]) for k in ('cou', 'tete', 'md', 'cd', 'mg', 'cg')])
    if f % 15 == 0: print(f, round(time.time() - t0, 1), a.reshape(-1, 3)[:, 2].min().round(2), flush=True)
to.data.calc_loop_triangles(); tri = np.array([t.vertices[:] for t in to.data.loop_triangles], 'i4'); uv = np.zeros((len(to.data.vertices), 2), 'f4')
for l, u in zip(to.data.loops, to.data.uv_layers[0].data): uv[l.vertex_index] = u.uv
np.savez(R / 'out/boubou.npz', v=np.array(out), f=tri, uv=uv, corps=np.array(crp, 'f4')); print('fini', round(time.time() - t0, 1), np.array(out).shape)
