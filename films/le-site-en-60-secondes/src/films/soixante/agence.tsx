// L'agence : l'équipe passe dans ses arches, puis les partenaires ; ensuite le menu du site s'ouvre et l'on touche « Tarifs ».
import React from 'react';
import { AbsoluteFill, Img, staticFile } from 'remotion';
import { approach, clamp, mix, settle } from '../../kit/motion';
import { Doigt, Enseigne, Site } from '../main/page';
import { Bande } from './accueil';
import { M } from './mesures';
import { T } from './temps';

const GENS = [
  ['el-hadji-cheikh-nasir-toure', 'El Hadji Cheikh Nasir Touré', 'Fondateur & CEO'],
  ['eric-gilles-sagna', 'Eric Gilles Sagna', 'Responsable stratégie produit & architecture digitale'],
  ['ndeye-teguy-diop', 'Ndeye Teguy Diop', 'Responsable cloud & cybersécurité'],
  ['assane-faye', 'Assane Faye', 'Responsable communication digitale & stratégie de contenu'],
  ['ousmane-ndiaye', 'Ousmane Ndiaye', 'Graphiste designer'],
];
const PAS = 218;
/** Les logos de la page (deux colonnes), rangés ici sur trois colonnes. */
const LOGOS = Array.from({ length: 13 }, (_, i) => ({ x: i % 2 ? 254 : 70, y: 153.5 + 96 * Math.floor(i / 2) }));
/** La rangée arrive vite, puis glisse d'un pas régulier, et s'arrête en douceur. */
const x0 = (f: number) => {
  const p = clamp((f - T.agence - 12) / 96);
  return 500 * (1 - approach(f, T.agence + 5, 5.5)) - 722 * (0.15 * p + 0.85 * p * p * (3 - 2 * p));
};
const DEF = 1560;
const yAg = (f: number) => -DEF * settle(f, T.logos, 5);

export const Agence: React.FC<{ f: number }> = ({ f }) => {
  const y = yAg(f);
  return (
    <AbsoluteFill style={{ background: f < T.agence + 14 ? undefined : '#fff', overflow: 'hidden' }}>
      <div style={{ position: 'absolute', left: 0, top: 0, width: 1080, height: 3700, transform: `translateY(${y}px)` }}>
        <Site y={232}>
          <div style={{ position: 'absolute', left: 70, top: 0, width: 350, color: '#2d3a8c' }}><Enseigne html={M.ens.equipe} f={f} at={T.agence + 6} /></div>
        </Site>
        <Site y={612}>
          {GENS.map(([src, nom, role], i) => {
            const at = T.agence + 8 + i * 3;
            const p = approach(f, at, 4.4);
            if (f < at) return null;
            return (
              <div key={src} style={{ position: 'absolute', left: 0, top: 0, width: 200, transform: `translate(${70 + i * PAS + x0(f)}px, ${130 * (1 - p)}px)`, clipPath: `inset(0 0 ${100 * (1 - p)}% 0)` }}>
                <div style={{ width: 200, height: 250, overflow: 'hidden', background: '#c9d1f4', borderRadius: i % 2 ? '0 0 50% 50% / 0 0 40% 40%' : '50% 50% 0 0 / 40% 40% 0 0' }}><Img src={staticFile(`medias/portrait-${src}.webp`)} style={{ width: 200, height: 250, objectFit: 'cover', objectPosition: '50% 100%', display: 'block' }} /></div>
                <div style={{ marginTop: 18, font: '700 23px/1.12 Manrope', letterSpacing: '-0.018em', color: '#1b2247' }}>{nom}</div>
                <div style={{ marginTop: 6, font: '600 17px/1.32 Manrope', color: '#2d3a8c' }}>{role}</div>
              </div>
            );
          })}
        </Site>
        <Site y={DEF + 232}>
          <div style={{ position: 'absolute', left: 70, top: 0, width: 350, color: '#2d3a8c' }}><Enseigne html={M.ens.logos} f={f} at={T.logos + 6} /></div>
          {LOGOS.map((l, i) => {
            const at = T.logos + 7 + i * 1.1;
            const p = approach(f, at, 2.8);
            if (f < at) return null;
            return <div key={i} style={{ position: 'absolute', left: 70 + (i % 3) * 117 - 25, top: 106 + Math.floor(i / 3) * 84 - 11.5, width: 166, height: 76, transform: `scale(${0.7 * (0.7 + 0.3 * p)})`, clipPath: `inset(${50 * (1 - p)}% 0 ${50 * (1 - p)}% 0)` }}><Bande src="logos" x={l.x} l={166} y={l.y} h={76} haut={0} style={{ left: 0 }} /></div>;
          })}
          {f > T.logos + 22 && <div style={{ position: 'absolute', left: 212, top: 106 + 4 * 84 + 2, height: 50, overflow: 'hidden' }}><span style={{ display: 'block', font: '700 34px/1.2 Manrope', letterSpacing: '-0.02em', color: '#cf3129', borderBottom: '3px solid #cf3129', whiteSpace: 'nowrap', transform: `translateY(${58 * (1 - approach(f, T.logos + 22, 3.6))}px)` }}>Et vous ?</span></div>}
        </Site>
      </div>
    </AbsoluteFill>
  );
};

const LIGNES = 8;
export const Menu: React.FC<{ f: number }> = ({ f }) => {
  if (f < T.entete || f > T.tarifs + 26) return null;
  const e = approach(f, T.entete, 3.4);
  const o = settle(f, T.menu, 4.6);
  const s = settle(f, T.tarifs, 4.6);
  const ouvert = f >= T.menu;
  const c = f >= T.choix;
  const k = approach(f, T.choix, 3);
  const h = mix(o, 0, 1960 - 174) ;
  return (
    <AbsoluteFill style={{ transform: `translateY(${-2100 * s}px)` }}>
      <div style={{ position: 'absolute', left: 0, top: 174, width: 1080, height: h, background: '#2D3A8C', overflow: 'hidden' }}>
        <Site y={-174}>
          {Array.from({ length: LIGNES }, (_, i) => {
            const at = T.menu + 3 + i * 1.5;
            const p = approach(f, at, 3.4);
            if (f < at) return null;
            const y = 98 + i * 61.97;
            return (
              <div key={i} style={{ position: 'absolute', left: 40, top: y, width: 450, height: 61.97, overflow: 'hidden' }}>
                {i === 3 && c && <div style={{ position: 'absolute', left: 14, top: 4, width: 366, height: 54, background: '#cf3129', clipPath: `inset(0 ${100 * (1 - k)}% 0 0)` }} />}
                <div style={{ position: 'absolute', inset: 0, transform: `translateY(${70 * (1 - p)}px)` }}>
                  {i === 3 ? <span style={{ position: 'absolute', left: 30, top: 11, font: '700 33.32px/39.984px Manrope', letterSpacing: '-0.833px', color: '#fff' }}>Tarifs</span> : <Bande src="menu" x={40} l={450} y={y} h={61.97} haut={0} style={{ left: 0 }} />}
                </div>
              </div>
            );
          })}
          <div style={{ position: 'absolute', left: 0, top: 0, transform: `translateY(${-150 + 40 * (1 - approach(f, T.menu + 16, 4))}px)` }}>
            <Bande src="menu" x={0} l={490} y={900} h={80} haut={770} />
          </div>
        </Site>
      </div>
      <Site y={-190 * (1 - e)}><Bande src={ouvert ? 'menu' : 'entete'} y={0} h={76} style={{ boxShadow: '0 8px 30px rgba(16,24,63,.12)' }} /></Site>
      <Doigt f={f} clair={f > T.menu + 6} entre={{ at: T.entete, x: 1200, y: 700 }} appuis={[{ at: T.menu, x: 838, y: 104 }, { at: T.choix, x: 420, y: 730 }]} sort={{ at: T.choix + 3, x: 1240, y: 1100 }} />
    </AbsoluteFill>
  );
};
