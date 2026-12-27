// La page Contact : le titre, les trois façons de joindre l'agence, le début du formulaire. On touche « Appeler ».
import React from 'react';
import { approach, settle } from '../../kit/motion';
import { Doigt, Enseigne, Site } from '../main/page';
import { Bande } from './accueil';
import { M } from './mesures';
import { S, T } from './temps';

const Y0 = 232 - 143.6 * S;
export const yContact = (f: number) => Y0 + 2160 * (1 - settle(f, T.contact, 5)) - 34 * settle(f, T.contact + 26, 24);
const BLOCS = [342.19, 422.98, 503.78];
export const Contact: React.FC<{ f: number }> = ({ f }) => {
  const y = yContact(f);
  const a = f < T.appel - 3 ? 0 : f < T.appel + 1 ? approach(f, T.appel - 3, 1) : 1 - approach(f, T.appel + 1, 3);
  return (
    <>
      <div style={{ position: 'absolute', left: -300, top: 0, width: 1680, height: 4000, transform: `translateY(${y - 100}px)`, background: f < T.recul ? '#fff' : 'none' }} />
      <Site y={y} style={{ willChange: 'transform' }}>
        <div style={{ position: 'absolute', left: 70, top: 143.6, width: 350, color: '#2d3a8c' }}><Enseigne html={M.ens.contact} f={f} at={T.contact + 4} /></div>
        <Bande src="contact" y={240} h={70} />
        {BLOCS.map((by, i) => {
          const at = T.contact + 8 + i * 3;
          const p = approach(f, at, 3.2);
          if (f < at) return null;
          return <div key={i} style={{ position: 'absolute', left: 70, top: by, width: 350, height: 70.8, overflow: 'hidden', clipPath: `inset(0 ${100 * (1 - p)}% 0 0)`, transform: `translateX(${-30 * (1 - p)}px) scale(${i === 0 ? 1 - 0.035 * a : 1})`, filter: i === 0 && a > 0.02 ? `brightness(${1 - 0.09 * a})` : undefined }}><Bande src="contact" x={70} l={350} y={by} h={70.8} haut={0} style={{ left: 0 }} /></div>;
        })}
        <Bande src="contact" y={600} h={900} />
      </Site>
      <Doigt f={f} entre={{ at: T.appel - 22, x: 1200, y: 1400 }} appuis={[{ at: T.appel, x: 690, y: y + 384 * S }]} sort={{ at: T.appel + 6, x: 1240, y: 1300 }} />
    </>
  );
};
