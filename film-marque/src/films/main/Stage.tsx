// Le plateau : lumière, profondeur de champ (arrière-plan et amorce flous), ombres. Un seul moteur WebGL.
import React, { useLayoutEffect, useRef, useState } from 'react';
import { AbsoluteFill, continueRender, delayRender, staticFile } from 'remotion';
import * as THREE from 'three';
import { RoundedBoxGeometry } from 'three/examples/jsm/geometries/RoundedBoxGeometry.js';
import { RoomEnvironment } from 'three/examples/jsm/environments/RoomEnvironment.js';
import '@fontsource/poppins/500.css';
import '@fontsource/poppins/600.css';
import { clamp, lerp, rnd, type V3 } from './maths';
import { makeBottle, makeCounter, makeCurtain, makeFlower, makePaper, makePerso, makeShelves, makeWall, PAL, PAPER } from './objets';
import { bloom, BX, RED, stateAt, T, type State } from './scene';

export const W = 1080;
export const H = 1920;
const BG = 1;
const FG = 2;

type World = ReturnType<typeof build>;
let world: World | null = null;
let loading: Promise<World> | null = null;

const setLayer = (o: THREE.Object3D, l: number) => o.traverse((q) => q.layers.set(l));

const build = (logo: HTMLImageElement) => {
  const r = new THREE.WebGLRenderer({ antialias: true, alpha: true, preserveDrawingBuffer: true });
  r.setClearColor(0x000000, 0);
  r.outputColorSpace = THREE.SRGBColorSpace;
  r.toneMapping = THREE.NeutralToneMapping;
  r.shadowMap.enabled = true;
  r.shadowMap.type = THREE.PCFSoftShadowMap;
  r.localClippingEnabled = true;
  const scene = new THREE.Scene();
  const pm = new THREE.PMREMGenerator(r);
  scene.environment = pm.fromScene(new RoomEnvironment(), 0.05).texture;
  pm.dispose();
  const cam = new THREE.PerspectiveCamera(32, W / H, 0.3, 80);

  const key = new THREE.DirectionalLight('#fff1df', 2.6);
  key.castShadow = true;
  key.shadow.mapSize.set(2048, 2048);
  key.shadow.radius = 7;
  key.shadow.bias = -0.0006;
  key.shadow.normalBias = 0.03;
  Object.assign(key.shadow.camera, { left: -6, right: 6, top: 7, bottom: -5, near: 1, far: 40 });
  const rim = new THREE.DirectionalLight('#ffd2b8', 1.5);
  const fill = new THREE.DirectionalLight('#c9d4ff', 0.5);
  for (const l of [key, rim, fill]) {
    l.layers.enableAll();
    scene.add(l, l.target);
  }

  const vend = makePerso('vendeuse');
  const cli = makePerso('client');
  const cliFg = makePerso('client');
  setLayer(cliFg.root, FG);
  const bottle = makeBottle(72);
  const counter = makeCounter();
  const curtain = makeCurtain();
  curtain.root.position.set(0, 2, -7);
  setLayer(curtain.root, BG);
  const wall = makeWall();
  wall.position.set(0, 2.4, 8.6);
  wall.rotation.y = Math.PI;
  setLayer(wall, BG);
  const shelves = makeShelves();
  shelves.position.set(0, 1.6, -9.2);
  setLayer(shelves, BG);
  const paper = makePaper();
  scene.add(vend.root, cli.root, cliFg.root, bottle.root, counter, curtain.root, wall, shelves, paper.root);

  // le logo officiel imprimé sur le papier, révélé quand le rouleau descend
  const lt = new THREE.Texture(logo);
  lt.colorSpace = THREE.SRGBColorSpace;
  lt.anisotropy = 8;
  lt.needsUpdate = true;
  const clip = new THREE.Plane(new THREE.Vector3(0, 1, 0), 0);
  const logoM = new THREE.Mesh(new THREE.PlaneGeometry(2.25, (2.25 * 1127) / 2021), new THREE.MeshBasicMaterial({ map: lt, transparent: true, toneMapped: false, clippingPlanes: [clip], blending: THREE.MultiplyBlending, premultipliedAlpha: true }));
  scene.add(logoM);

  // le soleil du dimanche
  const sun = new THREE.Mesh(new THREE.CylinderGeometry(1, 1, 0.12, 96), new THREE.MeshPhysicalMaterial({ color: PAL.corail, roughness: 0.75 }));
  sun.rotation.x = Math.PI / 2;
  sun.castShadow = sun.receiveShadow = true;
  scene.add(sun);
  const fl = Array.from({ length: 7 }, () => makeFlower());
  fl.forEach((q) => scene.add(q.root));

  // une photo de la bouteille, pour l'écran du téléphone
  const shot = (() => {
    const s2 = new THREE.Scene();
    s2.environment = scene.environment;
    s2.environmentIntensity = 0.6;
    const l = new THREE.DirectionalLight('#fff1df', 2.6);
    l.position.set(-3, 5, 6);
    s2.add(l);
    const b = makeBottle(72);
    b.set({ label: 1, cloth: 1 });
    s2.add(b.root);
    const c2 = new THREE.PerspectiveCamera(20, 0.8, 0.1, 50);
    c2.position.set(0, 1.7, 9);
    c2.lookAt(0, 1.2, 0);
    r.setPixelRatio(1);
    r.setSize(640, 800, false);
    r.render(s2, c2);
    const o = document.createElement('canvas');
    o.width = 640;
    o.height = 800;
    (o.getContext('2d') as CanvasRenderingContext2D).drawImage(r.domElement, 0, 0);
    return o;
  })();
  const phone = new THREE.Group();
  const heart = (() => {
    const s = new THREE.Shape();
    s.moveTo(0, -0.55);
    s.bezierCurveTo(-0.95, 0.12, -0.55, 0.85, 0, 0.36);
    s.bezierCurveTo(0.55, 0.85, 0.95, 0.12, 0, -0.55);
    return new THREE.ExtrudeGeometry(s, { depth: 0.16, bevelEnabled: true, bevelSize: 0.1, bevelThickness: 0.1, bevelSegments: 6, curveSegments: 24 });
  })();
  heart.center();
  const heartM = new THREE.MeshPhysicalMaterial({ color: PAL.corail, roughness: 0.35, clearcoat: 0.6 });
  const hearts = Array.from({ length: 9 }, () => {
    const q = new THREE.Mesh(heart, heartM);
    q.castShadow = true;
    scene.add(q);
    return q;
  });
  {
    const PW = 1.25;
    const PH = 2.6;
    const body = new THREE.Mesh(new RoundedBoxGeometry(PW, PH, 0.13, 6, 0.06), new THREE.MeshPhysicalMaterial({ color: '#1B1E2C', roughness: 0.3, clearcoat: 1 }));
    body.castShadow = true;
    const c = document.createElement('canvas');
    c.width = 720;
    c.height = 1540;
    const g = c.getContext('2d') as CanvasRenderingContext2D;
    g.fillStyle = '#ffffff';
    g.beginPath();
    g.roundRect(0, 0, 720, 1540, 62);
    g.fill();
    g.clip();
    g.fillStyle = PAL.corail;
    g.beginPath();
    g.arc(86, 176, 46, 0, 7);
    g.fill();
    g.fillStyle = '#fff';
    g.beginPath();
    g.arc(86, 190, 22, Math.PI, 0);
    g.fill();
    g.fillStyle = PAL.nuit;
    g.font = '600 46px Poppins';
    g.fillText('Dimanche', 156, 170);
    g.font = '500 32px Poppins';
    g.fillStyle = '#6B7196';
    g.fillText('bissap de famille', 156, 214);
    g.fillStyle = '#F9D9CF';
    g.fillRect(0, 262, 720, 800);
    g.fillStyle = PAL.corail;
    g.beginPath();
    g.arc(360, 700, 262, 0, 7);
    g.fill();
    g.drawImage(shot, 40, 262, 640, 800);
    const hs = new Path2D('M0 30C-46 -6 -28 -44 0 -20C28 -44 46 -6 0 30Z');
    g.save();
    g.translate(84, 1132);
    g.scale(1.25, 1.25);
    g.fillStyle = PAL.corail;
    g.fill(hs);
    g.restore();
    g.strokeStyle = PAL.nuit;
    g.lineWidth = 7;
    g.lineCap = g.lineJoin = 'round';
    g.beginPath();
    g.arc(186, 1126, 34, 0.75 * Math.PI, 2.6 * Math.PI);
    g.lineTo(158, 1162);
    g.stroke();
    g.beginPath();
    g.moveTo(250, 1100);
    g.lineTo(320, 1092);
    g.lineTo(284, 1160);
    g.lineTo(274, 1122);
    g.closePath();
    g.stroke();
    g.fillStyle = PAL.nuit;
    g.font = '600 38px Poppins';
    g.fillText('Dimanche', 44, 1236);
    g.font = '500 38px Poppins';
    g.fillText('Le goût des dimanches', 44, 1294);
    g.fillText('chez grand-mère.', 44, 1346);
    const tx = new THREE.CanvasTexture(c);
    tx.colorSpace = THREE.SRGBColorSpace;
    tx.anisotropy = 8;
    const scr = new THREE.Mesh(new THREE.PlaneGeometry(PW - 0.1, PH - 0.12), new THREE.MeshBasicMaterial({ map: tx, transparent: true, toneMapped: false }));
    scr.position.z = 0.0665;
    phone.add(body, scr);
    scene.add(phone);
  }
  // la scène de la fin : une grande fleur sur le rouge du bissap, des pétales qui montent
  const fin = new THREE.Scene();
  fin.environment = scene.environment;
  fin.environmentIntensity = 0.55;
  const fk = new THREE.DirectionalLight('#fff0e4', 2.4);
  fk.position.set(-3, 5, 7);
  fin.add(fk);
  const big = makeFlower();
  fin.add(big.root);
  const small = Array.from({ length: 12 }, () => {
    const q = makeFlower();
    fin.add(q.root);
    return q;
  });
  const fcam = new THREE.PerspectiveCamera(30, W / H, 0.1, 60);
  fcam.position.set(0, 0, 12);
  return { fin, big, small, fcam, r, scene, cam, key, rim, fill, vend, cli, cliFg, bottle, counter, curtain, wall, shelves, paper, logoM, clip, sun, fl, phone, hearts };
};

const load = () =>
  (loading ??= (async () => {
    const img = new Image();
    img.src = staticFile('brand/logo.png');
    await Promise.all([img.decode(), document.fonts.load('600 100px Poppins', 'Dimanche'), document.fonts.load('500 46px Poppins', 'bissap é')]);
    world = build(img);
    return world;
  })());

const aim = (w: World, s: State) => {
  w.cam.fov = s.fov;
  w.cam.position.set(...s.cam);
  w.cam.up.set(0, 1, 0);
  w.cam.lookAt(...s.aim);
  w.cam.updateProjectionMatrix();
  w.cam.updateMatrixWorld();
};
const FLOWERS: [number, number, number, number][] = [[-1.45, 0.62, -0.4, 0.6], [1.42, 0.52, -0.3, 0.58], [-1.12, 1.7, -1.0, 0.5], [1.25, 1.85, -1.0, 0.52], [-1.12, 0.3, 0.55, 0.36], [1.16, 0.26, 0.6, 0.33], [-0.35, 2.55, -1.1, 0.42]];

const pose = (w: World, s: State, f: number) => {
  const st = s.side === 'studio' ? 1 : s.side === 'B' ? 0 : clamp((s.paper - 0.1) / 0.6);
  const back = s.side === 'B';
  aim(w, s);
  // la lumière suit le côté de la caméra, comme sur un plateau
  const d = back ? -1 : 1;
  w.key.position.set(-4.5 * d, 9, 7 * d);
  w.key.target.position.set(0, 1, back ? 1.4 : -0.6);
  w.rim.position.set(5 * d, 5.5, -7 * d);
  w.rim.target.position.set(0, 2.5, 0);
  w.fill.position.set(7 * d, 1.5, 6 * d);
  w.key.intensity = lerp(2.5, 1.75, st);
  w.rim.intensity = lerp(1.6, 0.4, st);
  w.scene.environmentIntensity = lerp(0.5, 0.62, st);
  w.key.color.set('#fff1df').lerp(new THREE.Color('#ffffff'), st);
  w.vend.root.visible = s.showV;
  if (s.showV) w.vend.set(s.V);
  w.cli.root.visible = s.showC && back;
  if (w.cli.root.visible) w.cli.set(s.C);
  w.cliFg.root.visible = s.showC && !back;
  if (w.cliFg.root.visible) w.cliFg.set(s.C);
  const b = s.bottle;
  w.bottle.root.position.set(b.x, b.y, b.z);
  w.bottle.root.rotation.set(0, b.rot, b.tilt);
  w.bottle.root.scale.set(1 - b.sq * 0.5, 1 + b.sq, 1 - b.sq * 0.5);
  w.bottle.set({ label: b.label, cloth: b.cloth });
  w.wall.visible = back;
  w.curtain.root.visible = !back;
  w.curtain.set(s.curtain);
  w.shelves.visible = s.shelves && !back;
  w.paper.set(s.paper);
  const tip = w.paper.at(s.paper * w.paper.len);
  w.logoM.visible = s.paper > 0.01 && s.logoY < 8;
  w.logoM.position.set(BX, s.logoY, PAPER.z + 0.03);
  w.clip.constant = -(s.paper >= 0.62 ? -20 : tip[1] + 0.2);
  w.sun.visible = s.sun > 0.004;
  w.sun.position.set(BX, lerp(0.1, 1.62, s.sun), PAPER.z + 0.16);
  w.sun.scale.set(1.28 * Math.max(0.001, s.sun), 1, 1.28 * Math.max(0.001, s.sun));
  w.fl.forEach((q, i) => {
    const [x, y, z, k] = FLOWERS[i];
    const o = Math.max(0, s.flowers[i]);
    q.root.visible = o > 0.01;
    q.set(o);
    q.root.scale.multiplyScalar(k);
    q.root.position.set(BX + x, y, z);
    q.root.rotation.set(-0.25 + 0.05 * Math.sin(f / 21 + i), -x * 0.22, i * 1.3 + (1 - o) * 1.6 + 0.04 * Math.sin(f / 17 + i * 2));
  });
  w.phone.visible = s.phone > 0.004;
  w.phone.position.set(BX + lerp(3.6, 1.3, s.phone), 1.42 + 0.03 * Math.sin(f / 14), 0.95);
  w.phone.rotation.set(-0.05, -0.34 + (1 - s.phone) * -1.0, 0.05);
  w.hearts.forEach((q, i) => {
    const t = s.hearts - i * 5.5;
    const life = 44;
    q.visible = s.phone > 0.3 && t > 0 && t < life;
    if (!q.visible) return;
    const u = t / life;
    const k = 0.17 * Math.min(1, t / 7) * (1 - Math.pow(u, 4)) * (0.75 + 0.5 * rnd(i)) * s.phone;
    q.scale.setScalar(Math.max(0.001, k));
    q.position.set(BX + 1.25 + (rnd(i + 3) - 0.5) * 0.9 + Math.sin(t / 8 + i) * 0.14, 2.2 + 2.1 * (1 - Math.pow(1 - u, 1.7)), 1.15 + rnd(i + 7) * 0.4);
    q.rotation.set(0, Math.sin(t / 9 + i) * 0.5, Math.sin(t / 11 + i * 2) * 0.25);
  });
};

const shoot = (g: CanvasRenderingContext2D, w: World, f: number, pw: number, ph: number, dpr: number) => {
  g.setTransform(1, 0, 0, 1, 0, 0);
  g.filter = 'none';
  g.globalAlpha = 1;
  if (f >= T.claim) {
    const u = clamp((f - T.claim) / 16);
    g.fillStyle = `rgb(${[0x94, 0x04, 0x31].map((c, i) => Math.round(lerp(c, [0x7a, 0x0a, 0x2c][i], u))).join(',')})`;
    g.fillRect(0, 0, pw, ph);
    if (f > T.lockup + 4) return;
    const o = bloom(f);
    w.big.set(Math.max(0, o));
    w.big.root.visible = o > 0.01;
    w.big.root.scale.multiplyScalar(1.55);
    w.big.root.position.set(0, 0.95, 0);
    w.big.root.rotation.set(-0.3 + 0.05 * Math.sin(f / 18), 0.18 * Math.sin(f / 23), (f - T.claim) * 0.004 + (1 - clamp(o)) * 1.4);
    w.small.forEach((q, i) => {
      const k = clamp((f - T.claim + 8) / 14) * (1 - clamp((f - T.lockup + 12) / 9));
      q.set(1);
      q.root.scale.setScalar(Math.max(0.001, k * (0.22 + 0.2 * rnd(i + 2))));
      // six en haut (elles s'effacent devant la grande fleur), six en bas : jamais derrière le texte
      const top = i < 6;
      if (top) q.root.scale.multiplyScalar(Math.max(0.001, 1 - clamp((f - T.claim - 34) / 10)));
      const c = i % 6;
      q.root.position.set(-1.75 + c * 0.7 + (rnd(i) - 0.5) * 0.3, (top ? 1.55 + rnd(i + 11) * 1.7 : -2.75 - rnd(i + 11) * 0.95) + (f - T.claim) * 0.0035 * (0.6 + rnd(i)), -1.6 - rnd(i + 5) * 1.4);
      q.root.rotation.set(0.5 * Math.sin(f / 30 + i), 0.6 * Math.sin(f / 26 + i * 2), i + f * 0.01);
    });
    w.r.setSize(pw, ph, false);
    w.fcam.layers.enableAll();
    w.r.render(w.fin, w.fcam);
    g.drawImage(w.r.domElement, 0, 0, pw, ph);
    return;
  }
  g.fillStyle = '#160A10';
  g.fillRect(0, 0, pw, ph);
  const s = stateAt(f);
  pose(w, s, f);
  const pass = (layer: number, blur: number, k = 1) => {
    w.r.setSize(Math.round(pw * k), Math.round(ph * k), false);
    w.cam.layers.set(layer);
    w.r.render(w.scene, w.cam);
    g.save();
    if (blur > 0.3) g.filter = `blur(${blur * dpr}px)`;
    const m = blur * dpr * 2;
    g.drawImage(w.r.domElement, -m, -m, pw + m * 2, ph + m * 2);
    g.restore();
  };
  const bgBlur = s.shelves ? lerp(5, 1.2, clamp((f - T.rideau) / 24)) : s.blurBg;
  if (s.paper < 0.995) pass(BG, bgBlur, 0.6);
  pass(0, 0);
  if (w.cliFg.root.visible) pass(FG, 11, 0.5);
};
/** Les moments rapides reçoivent un vrai flou de mouvement : plusieurs sous-images moyennées. */
const samples = (f: number) => {
  if (f > T.plonge - 6 && f < T.claim) return 7;
  if ((f > T.papier - 6 && f < T.papier + 24) || (f > T.retour - 8 && f < T.retour + 18)) return 5;
  if (f > T.rideau && f < T.rideau + 16) return 3;
  return 1;
};
let buf: HTMLCanvasElement | null = null;
/** Dessine l'image `f`. */
export const drawFrame = (c: HTMLCanvasElement, f: number, dpr: number) => {
  const w = world as World;
  const pw = Math.round(W * dpr);
  const ph = Math.round(H * dpr);
  if (c.width !== pw) c.width = pw;
  if (c.height !== ph) c.height = ph;
  const g = c.getContext('2d') as CanvasRenderingContext2D;
  const n = samples(f);
  if (n === 1) return shoot(g, w, f, pw, ph, dpr);
  buf ??= document.createElement('canvas');
  buf.width = pw;
  buf.height = ph;
  const b = buf.getContext('2d') as CanvasRenderingContext2D;
  g.setTransform(1, 0, 0, 1, 0, 0);
  g.filter = 'none';
  for (let k = 0; k < n; k++) {
    const q = Math.min(f + (0.5 * k) / n, f < T.claim ? T.claim - 0.01 : 1e9);
    shoot(b, w, q, pw, ph, dpr);
    g.globalAlpha = 1 / (k + 1);
    g.drawImage(buf, 0, 0);
  }
  g.globalAlpha = 1;
};

export const Stage: React.FC<{ frame: number }> = ({ frame }) => {
  const ref = useRef<HTMLCanvasElement>(null);
  const [ready, setReady] = useState(!!world);
  const [handle] = useState(() => (world ? null : delayRender('plateau 3D')));
  useLayoutEffect(() => {
    if (ready) return;
    load().then(() => setReady(true));
  }, [ready]);
  useLayoutEffect(() => {
    if (!ready || !ref.current) return;
    drawFrame(ref.current, frame, Math.max(0.2, window.devicePixelRatio || 1));
    if (handle !== null) continueRender(handle);
  }, [frame, ready, handle]);
  return (
    <AbsoluteFill>
      <canvas ref={ref} style={{ width: W, height: H }} />
    </AbsoluteFill>
  );
};
export const preload = load;
