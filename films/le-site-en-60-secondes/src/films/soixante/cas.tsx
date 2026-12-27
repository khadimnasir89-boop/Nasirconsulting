// Une étude de cas : la tuile DECOM SAS s'ouvre et devient sa page, puis les livrables, puis le haut de la page des films.
import React from 'react';
import { AbsoluteFill, Img, staticFile } from 'remotion';
import { approach, follow, mix, settle } from '../../kit/motion';
import { Enseigne, Site } from '../main/page';
import { CARTE } from './galerie';
import { M } from './mesures';
import { S, T } from './temps';

const media = (n: string) => staticFile(`medias/${n}.webp`);
/** Défilement vertical de toute la suite (cas, livrables, films), en px d'écran. */
export const SUITE = { livrables: 1780, films: 1780 + 1920 };
export const yCas = (f: number) => follow(f, [[0, 0], [T.livrables, -SUITE.livrables], [T.films, -SUITE.films]], 5.4);
export const flouV = (v: number) => (Math.max(0, v - 22) * 0.5) / 3.1;
export const FiltreV: React.FC<{ id: string; v: number }> = ({ id, v }) => (
  <svg width="0" height="0" style={{ position: 'absolute' }}><filter id={id} x="0" y="-2%" width="100%" height="104%" colorInterpolationFilters="sRGB"><feGaussianBlur stdDeviation={`0 ${flouV(v)}`} edgeMode="duplicate" /></filter></svg>
);

const Piece: React.FC<{ f: number; at: number; x: number; y: number; l: number; h: number; src: string; pos?: string; fond?: string; ajuste?: 'cover' | 'contain' }> = ({ f, at, x, y, l, h, src, pos = '50% 0', fond = '#fff', ajuste = 'cover' }) => {
  const p = approach(f, at, 4.4);
  if (f < at) return null;
  return (
    <div style={{ position: 'absolute', left: x, top: y, width: l, height: h, overflow: 'hidden', background: fond, clipPath: `inset(${100 * (1 - p)}% 0 0 0)`, transform: `translateY(${70 * (1 - p)}px)` }}>
      <Img src={src} style={{ position: 'absolute', left: 0, top: 0, width: '100%', height: '100%', objectFit: ajuste, objectPosition: pos, transformOrigin: '50% 0', transform: ajuste === 'cover' ? `scale(${1.05 - 0.05 * settle(f, at + 6, 22)})` : undefined }} />
    </div>
  );
};

export const Cas: React.FC<{ f: number }> = ({ f }) => {
  const y = yCas(f);
  const v = Math.abs(yCas(f + 0.5) - yCas(f - 0.5));
  const p = settle(f, T.cas, 5);
  const t0 = { x: CARTE.x - CARTE.l / 2, y: CARTE.y - CARTE.h / 2 };
  // le fond de la tuile grandit jusqu'aux bords ; l'image va prendre sa place dans la page
  const fx = mix(p, t0.x, 0); const fy = mix(p, t0.y, 0); const fl = mix(p, CARTE.l, 1080); const fh = mix(p, CARTE.h, 1920);
  const im = { x: mix(p, t0.x + 49, 120), y: mix(p, t0.y + 49, 868), l: mix(p, 751, 800), h: mix(p, 423, 448) };
  const g = settle(f, T.cas + 14, 40);
  const s = SUITE.livrables; // les livrables commencent sous le premier écran
  return (
    <AbsoluteFill style={{ overflow: 'hidden' }}>
      <FiltreV id="casv" v={v} />
      <AbsoluteFill style={{ transform: `translateY(${y}px) rotate(0.01deg)`, filter: flouV(v) > 0.1 ? 'url(#casv)' : undefined, height: 5700 }}>
        <div style={{ position: 'absolute', left: 0, top: 0, width: fl, height: fh, transform: `translate(${fx}px, ${fy}px)`, background: '#161616' }} />
        <div style={{ position: 'absolute', left: 0, top: 0, width: im.l, height: im.h, transform: `translate(${im.x}px, ${im.y}px)`, overflow: 'hidden' }}>
          <Img src={media('decom-sas-site-accueil')} style={{ position: 'absolute', left: 0, top: 0, width: '100%', height: '100%', objectFit: 'cover', objectPosition: '0 0', transformOrigin: '30% 45%', transform: `scale(${1 + 0.05 * g})` }} />
        </div>
        <div style={{ position: 'absolute', left: 0, top: 0, clipPath: `inset(0 0 0 0)`, transform: `translate(${im.x - 13}px, ${im.y + im.h + 30}px)`, opacity: f < T.cas + 3 ? 1 : 0 }}>
          <p style={{ margin: 0, font: '700 53px/1.25 Manrope', letterSpacing: '-0.018em', color: '#fff' }}>DECOM SAS</p>
          <p style={{ margin: 0, font: '400 39px/1.5 Manrope', color: '#fff' }}>Logo et site internet</p>
        </div>
        <Site y={-100}>
          <div style={{ position: 'relative', width: 490, height: 640 }}>
            <div style={{ position: 'absolute', left: 70, top: 144.4, width: 350, color: '#fff' }}><Enseigne html={M.ens.decom} f={f} at={T.cas + 6} /></div>
            {f >= T.cas + 10 && (() => { const q = approach(f, T.cas + 10, 4.2); return (
              <div style={{ position: 'absolute', left: 0, top: 196, width: 490, height: 196, overflow: 'hidden', clipPath: `inset(0 0 ${100 * (1 - q)}% 0)`, transform: `translateY(${26 * (1 - q)}px)` }}>
                <Img src={staticFile('tour/decom.png')} style={{ position: 'absolute', left: 0, top: -196, width: 490 }} />
              </div>
            ); })()}
          </div>
        </Site>
        {f >= T.livrables - 6 && (
          <>
            <div style={{ position: 'absolute', left: 0, top: 1920, width: 1080, height: 2000, background: '#edf0fa' }} />
            <p style={{ position: 'absolute', left: 120, top: s + 236, margin: 0, font: '700 57px/1.22 Manrope', letterSpacing: '-0.018em', color: '#2d3a8c' }}>Les livrables</p>
            <Piece f={f} at={T.livrables + 7} x={120} y={s + 340} l={436} h={880} src={media('decom-sas-site-telephone')} />
            <Piece f={f} at={T.livrables + 11} x={584} y={s + 340} l={336} h={400} src={media('logo-decom-sas')} ajuste="contain" />
            <Piece f={f} at={T.livrables + 15} x={584} y={s + 768} l={336} h={452} src={media('decom-sas-site-metiers')} pos="0 0" />
          </>
        )}
      </AbsoluteFill>
    </AbsoluteFill>
  );
};
