// Nasir Resto : le QR code du film devient la carte du restaurant, module par module. Puis en cuisine, puis à payer.
import React from 'react';
import { AbsoluteFill, Img, staticFile } from 'remotion';
import { approach, clamp, follow, mix, settle } from '../../kit/motion';
import { Enseigne, Relais, Site } from '../main/page';
import { Clip } from './accueil';
import { M } from './mesures';
import { S, T } from './temps';

const media = (n: string) => staticFile(`medias/${n}.webp`);
/** L'écran du téléphone, et la carte du film quand le film s'arrête (relevée sur sa dernière image). */
const TEL = { x: 220, y: 724, l: 600, h: 1077 };
const PAS = 760;
const CARTE = { x: 122, y: 292, l: 836, h: 1084 };
const QR = { x: 249 - 122, y: 679 - 292, l: 581 };
const n = 25;
const ECRANS = ['nasir-resto-menu-client', 'nasir-resto-suivi-commande', 'nasir-resto-paiement'];

export const glisse = (f: number) => follow(f, [[0, 0], [T.suit - 6, 1], [T.paie - 6, 2], [T.madia, 3]], 4.6);

const Modules: React.FC<{ f: number; l: number; h: number }> = ({ f, l, h }) => {
  // chaque module grandit et découvre le menu, en onde depuis le doigt
  const k = l / CARTE.l;
  const c = (QR.l / n) * k;
  const x0 = QR.x * k; const y0 = QR.y * (h / CARTE.h);
  const out: React.ReactNode[] = [];
  const cols = Math.ceil(l / c); const i0 = -Math.ceil(x0 / c); const j0 = -Math.ceil(y0 / c); const rows = Math.ceil(h / c) + 1;
  for (let j = j0; j < j0 + rows; j++) for (let i = i0; i < i0 + cols + 1; i++) {
    const d = Math.hypot(i - 12, j - 12);
    const p = approach(f, T.menuResto + d * 0.44, 2);
    if (p < 0.01) continue;
    const s = Math.min(1 + 2.4 / c, 1.18 * p); const x = x0 + i * c; const y = y0 + j * c;
    out.push(<div key={`${i},${j}`} style={{ position: 'absolute', left: x + (c * (1 - s)) / 2, top: y + (c * (1 - s)) / 2, width: c * s, height: c * s, backgroundImage: `url(${media(ECRANS[0])})`, backgroundSize: `${l}px ${h}px`, backgroundPosition: `${-(x + (c * (1 - s)) / 2)}px ${-(y + (c * (1 - s)) / 2)}px` }} />);
  }
  return <>{out}</>;
};

export const Resto: React.FC<{ f: number }> = ({ f }) => {
  const p = settle(f, T.menuResto + 4, 5.6);
  const o = settle(f, T.menuResto + 3, 4);
  const g = glisse(f);
  const b = { x: mix(p, CARTE.x, TEL.x), y: mix(p, CARTE.y, TEL.y), l: mix(p, CARTE.l, TEL.l), h: mix(p, CARTE.h, TEL.h) };
  const fini = f > T.menuResto + 34;
  const doigt = f < T.menuResto - 5 ? 0 : approach(f, T.menuResto - 5, 1.4) * (1 - approach(f, T.menuResto + 5, 2));
  const kq = b.l / CARTE.l;
  const lib = [{ at: 0, t: 'Il choisit' }, { at: T.suit - 2, t: 'Il suit' }, { at: T.paie - 2, t: 'Il paie comme il veut' }];
  const sort = settle(f, T.madia, 4.6);
  return (
    <AbsoluteFill style={{ background: '#10183F', overflow: 'hidden' }}>
      {f < T.menuResto + 40 && <Clip nom="resto" n={63} i={62} style={{ position: 'absolute', left: 0, top: 0, width: 1080, height: 1920 }} />}
      {/* le fond de la page s'ouvre derrière la carte */}
      <div style={{ position: 'absolute', left: 0, top: 0, width: mix(o, CARTE.l, 1280), height: mix(o, CARTE.h, 2120), transform: `translate(${mix(o, CARTE.x, -100)}px, ${mix(o, CARTE.y, -100)}px)`, background: '#10183F' }} />
      <Site y={232} style={{ transform: `translate(${-40 - 1200 * sort}px, 226px) scale(${S})` }}>
        <div style={{ position: 'absolute', left: 70, top: 0, width: 350, color: '#fff' }}><Enseigne html={M.ens.resto} f={f} at={T.menuResto + 14} /></div>
      </Site>
      {/* les téléphones suivants, déjà dans la rangée */}
      {[1, 2].map((k) => {
        const x = TEL.x + (k - g) * PAS + 700 * (1 - p);
        if (x > 1160 || x < -700) return null;
        return <Tel key={k} x={x} src={media(ECRANS[k])} />;
      })}
      <div style={{ position: 'absolute', left: 0, top: 0, width: b.l, height: b.h, transform: `translate(${b.x - PAS * g}px, ${b.y}px)`, borderRadius: 62 * p, boxShadow: `0 0 0 ${16 * p}px #060a1f, 0 40px 90px rgba(0,0,0,${0.5 * p})`, overflow: 'visible' }}>
        <div style={{ position: 'absolute', inset: 0, borderRadius: 62 * p, overflow: 'hidden', background: '#f3f1ec', filter: f < T.qr + 9 ? `blur(${2.6 * (1 - approach(f, T.qr - 1, 2.4))}px)` : undefined }}>
          {!fini && (
            <div style={{ position: 'absolute', left: 0, top: 0, width: CARTE.l, height: CARTE.h, transformOrigin: '0 0', transform: `scale(${kq}, ${b.h / CARTE.h})` }}>
              <div style={{ position: 'absolute', left: 0, top: 0, width: '100%', height: 164, background: '#2b2f86', display: 'grid', placeItems: 'center', color: '#fff', font: '700 46px/1 Manrope' }}>Chez Awa</div>
              <p style={{ position: 'absolute', left: 0, top: 218, width: '100%', margin: 0, textAlign: 'center', font: '800 88px/1 Archivo', fontStretch: '125%', color: '#1a1b2e' }}>Table 5</p>
              <svg viewBox="0 0 25 25" width={QR.l} height={QR.l} style={{ position: 'absolute', left: QR.x, top: QR.y }} shapeRendering="crispEdges">
                <path fill="#1a1b2e" d={M.qr.map((l, j) => [...l].map((c, i) => (c === '1' ? `M${i} ${j}h1.02v1.02h-1.02z` : '')).join('')).join('')} />
              </svg>
              <p style={{ position: 'absolute', left: 0, top: 1016, width: '100%', margin: 0, textAlign: 'center', font: '600 41px/1.2 Manrope', color: '#1a1b2e' }}>Scannez pour commander</p>
            </div>
          )}
          {fini ? <Img src={media(ECRANS[0])} style={{ width: '100%', height: '100%' }} /> : <Modules f={f} l={b.l} h={b.h} />}
        </div>
      </div>
      {doigt > 0.02 && <div style={{ position: 'absolute', left: 540 - 56, top: 968 - 56, width: 112, height: 112, borderRadius: 112, transform: `scale(${1.5 - 0.7 * doigt})`, opacity: clamp(doigt * 1.4), background: 'rgba(27,34,71,.24)', boxShadow: 'inset 0 0 0 5px rgba(255,255,255,.9), 0 10px 26px rgba(10,14,50,.2)' }} />}
      {f > T.menuResto + 16 && (
        <div style={{ position: 'absolute', left: 0, top: 596, width: 1040, transform: `translate(${-1200 * sort}px, ${60 * (1 - approach(f, T.menuResto + 18, 4))}px)`, font: '700 50px/64px Manrope', letterSpacing: '-0.018em', color: '#fff' }}>
          <Relais f={f} h={64} demi={2.6} style={{ justifyItems: 'center' }} etats={lib} />
        </div>
      )}
    </AbsoluteFill>
  );
};
export const Tel: React.FC<{ x: number; y?: number; l?: number; h?: number; src: string; style?: React.CSSProperties }> = ({ x, y = TEL.y, l = TEL.l, h = TEL.h, src, style }) => (
  <div style={{ position: 'absolute', left: 0, top: 0, width: l, height: h, transform: `translate(${x}px, ${y}px)`, borderRadius: 62, boxShadow: '0 0 0 16px #060a1f, 0 40px 90px rgba(0,0,0,.5)', overflow: 'hidden', ...style }}>
    <Img src={src} style={{ width: '100%', height: '100%', objectFit: 'cover', objectPosition: '0 0' }} />
  </div>
);
