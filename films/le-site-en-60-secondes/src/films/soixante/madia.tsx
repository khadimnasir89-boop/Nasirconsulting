// Madia : même glissement que les téléphones, un nouveau fond ; les écrans du logiciel s'empilent comme des dossiers.
import React from 'react';
import { AbsoluteFill, Img, staticFile } from 'remotion';
import { approach, clamp, mix, settle } from '../../kit/motion';
import { Enseigne, Relais, Site } from '../main/page';
import { M } from './mesures';
import { S, T } from './temps';

const media = (n: string) => staticFile(`medias/${n}.webp`);
/** Chaque écran se pose plus bas que le précédent : on garde le titre de ceux d'avant. */
const ECR = [
  { src: 'madia-tableau-de-bord', l: 860, h: 577, y: 640, at: T.madia, t: 'La gestion commerciale en FCFA' },
  { src: 'madia-facture', l: 860, h: 533, y: 776, at: T.facture, t: 'Une facture claire' },
  { src: 'madia-creances', l: 860, h: 434, y: 904, at: T.creances, t: 'Qui vous doit quoi' },
  { src: 'madia-partage-whatsapp', l: 540, h: 583, y: 966, at: T.relance, t: 'Une relance en un geste' },
];
export const Madia: React.FC<{ f: number }> = ({ f }) => {
  const x = 1160 * (1 - settle(f, T.madia, 4.6));
  const grand = settle(f, T.agence, 4.4);
  const tel = 620 * (1 - approach(f, T.madia + 14, 4.6)) + 1100 * Math.pow(clamp((f - T.facture + 7) / 13), 2.2);
  return (
    <AbsoluteFill style={{ transform: `translateX(${x}px) rotate(0.01deg)`, background: '#0F2E45', overflow: 'hidden' }}>
      <Site y={232} style={{ transform: `translate(-40px, 232px) scale(${S})` }}>
        <div style={{ position: 'absolute', left: 70, top: 0, width: 350, color: '#fff' }}><Enseigne html={M.ens.madia} f={f} at={T.madia + 6} /></div>
      </Site>
      <div style={{ position: 'absolute', left: 0, top: 516, width: 1040, font: '700 50px/64px Manrope', letterSpacing: '-0.018em', color: '#fff' }}>
        <Relais f={f} h={64} demi={2.6} style={{ justifyItems: 'center' }} etats={ECR.map((e, i) => ({ at: i ? e.at + 1 : 0, t: e.t }))} />
      </div>
      {ECR.map((e, i) => {
        if (f < e.at) return null;
        const p = i ? settle(f, e.at, 4) : 1;
        const apres = ECR.slice(i + 1).reduce((s, q) => s + settle(f, q.at, 4), 0);
        const d = i === 3 ? grand : 0;
        const l = mix(d, e.l, 1400); const h = mix(d, e.h, 2400);
        const cy = mix(d, e.y + e.h / 2, 960);
        const k = Math.pow(0.955, apres) * (1 + 0.0007 * Math.min(60, f - e.at));
        return (
          <React.Fragment key={e.src}>
            <div style={{ position: 'absolute', left: 0, top: 0, width: l, height: h, overflow: 'hidden', borderRadius: 22 * (1 - d), background: '#fff', transformOrigin: '50% 0', transform: `translate(${mix(d, 520, 540) - l / 2}px, ${cy - h / 2 + 1200 * (1 - p)}px) scale(${k}) rotate(${(1 - p) * 4}deg)`, boxShadow: '0 36px 80px rgba(2,12,22,.45)' }}>
              <Img src={media(e.src)} style={{ position: 'absolute', left: (l - e.l) / 2, top: (h - e.h) / 2, width: e.l, height: e.h, clipPath: `inset(0 0 ${100 * Math.min(1, d * 1.7)}% 0)` }} />
              <div style={{ position: 'absolute', inset: 0, background: '#0F2E45', opacity: Math.min(0.5, 0.2 * apres) }} />
            </div>
            {i === 0 && f < T.facture + 10 && <div style={{ position: 'absolute', left: 560, top: 1010, width: 350, height: 444, borderRadius: 40, overflow: 'hidden', boxShadow: '0 0 0 11px #061826, 0 34px 70px rgba(2,12,22,.55)', transform: `translateY(${tel}px)` }}><Img src={media('madia-telephone')} style={{ width: '100%' }} /></div>}
          </React.Fragment>
        );
      })}
    </AbsoluteFill>
  );
};
