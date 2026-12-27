// Ce qui se passe dans la page du site : le vrai code, à l'échelle du film, et les petits gestes d'écran.
import React from 'react';
import { approach, clamp, settle } from '../../kit/motion';
import { S } from './temps';

/** Un morceau du site. (x, y) : son coin à l'écran ; z : zoom de caméra autour de (cx, cy). */
export const Site: React.FC<{ y: number; x?: number; children?: React.ReactNode; html?: string; style?: React.CSSProperties; classe?: string }> = ({ y, x = -40, children, html, style, classe }) => (
  <div className="site" style={{ background: 'none', position: 'absolute', left: 0, top: 0, transformOrigin: '0 0', transform: `translate(${x}px, ${y}px) rotate(0.012deg) scale(${S})`, ...style }}>
    {html !== undefined ? <div className={classe} dangerouslySetInnerHTML={{ __html: html }} /> : <div className={classe}>{children}</div>}
  </div>
);

/** Un texte qui en remplace un autre derrière un masque : l'ancien monte, le nouveau arrive d'en dessous. */
export const Relais: React.FC<{ f: number; etats: readonly { at: number; t: string }[]; h: number; demi?: number; style?: React.CSSProperties }> = ({ f, etats, h, demi = 2.6, style }) => {
  let i = 0;
  while (i < etats.length - 1 && f >= etats[i + 1].at) i++;
  const p = i === 0 ? 1 : approach(f, etats[i].at - 0.5, demi);
  return (
    <i style={{ fontStyle: 'normal', display: 'grid', overflow: 'hidden', height: h, ...style }}>
      {p < 0.995 && <i style={{ fontStyle: 'normal', gridArea: '1/1', transform: `translateY(${-1.16 * h * p}px)` }}>{etats[i - 1].t}</i>}
      <i style={{ fontStyle: 'normal', gridArea: '1/1', transform: `translateY(${h * (1 - p)}px)` }}>{etats[i].t}</i>
    </i>
  );
};

export type Etape = { at: number; x: number; y: number };
/** Le doigt : un disque doux qui voyage, appuie, relâche. `entre` et `sort` : d'où il vient et où il part. */
export const Doigt: React.FC<{ f: number; entre: Etape; appuis: readonly Etape[]; sort: Etape; clair?: boolean }> = ({ f, entre, appuis, sort, clair }) => {
  if (f < entre.at || f > sort.at + 16) return null;
  const pts = [entre, ...appuis, sort];
  let x = entre.x;
  let y = entre.y;
  for (let i = 1; i < pts.length; i++) {
    const dep = i === 1 ? entre.at : i === pts.length - 1 ? sort.at : pts[i - 1].at + 5;
    const duree = i === pts.length - 1 ? 14 : pts[i].at - dep;
    const p = settle(f, dep, Math.max(1.2, duree / 4.6));
    const arc = i === pts.length - 1 ? 0 : 26 * Math.sin(Math.PI * clamp(p));
    x += (pts[i].x - pts[i - 1].x) * p;
    y += (pts[i].y - pts[i - 1].y) * p - arc;
  }
  const appui = appuis.reduce((s, a) => Math.max(s, f < a.at - 4 ? 0 : f < a.at + 1 ? approach(f, a.at - 4, 1.1) : 1 - approach(f, a.at + 1, 2.4)), 0);
  const c = clair ? '255,255,255' : '27,34,71';
  return (
    <div style={{ position: 'absolute', left: -56, top: -56, width: 112, height: 112, borderRadius: 112, transform: `translate(${x}px, ${y}px) scale(${1 - 0.2 * appui})`, background: `rgba(${c},${(clair ? 0.26 : 0.15) + 0.2 * appui})`, boxShadow: `inset 0 0 0 5px rgba(${clair ? c : '255,255,255'},.85), 0 10px 26px rgba(10,14,50,${0.26 - 0.12 * appui})` }} />
  );
};

/** Un titre du site, avec ses vraies largeurs de lettres. Chaque ligne se lève derrière son masque à partir de `at`. */
export const Enseigne: React.FC<{ html: string; f: number; at?: number; sort?: number; style?: React.CSSProperties }> = ({ html, f, at = -99, sort = 1e9, style }) => {
  const r = html.match(/--rf:([\d.]+)/)?.[1];
  const lignes = [...html.matchAll(/<span class="n360-ens__f([^"]*)" style="([^"]+)">([^<]+)<\/span>/g)].map((m) => ({ a: m[1].includes('--a'), v: Object.fromEntries(m[2].split(';').filter(Boolean).map((x) => x.split(':'))), t: m[3].replace(/&amp;/g, '&') }));
  return (
    <div className="n360-ens" style={{ ['--rf' as string]: r, ['--r' as string]: r, ...style }}>
      {lignes.map((l, i) => {
        const p = approach(f, at + i * 4, 4);
        const q = f < sort + i * 2 ? 0 : 1 - Math.pow(2, -10 * clamp((f - sort - i * 2) / 14)) ;
        if (f < at + i * 4) return null;
        return (
          <span key={i} style={{ display: 'block', marginTop: i ? '2.6cqi' : 0, clipPath: 'inset(-1.2cqi -4cqi -1.6cqi -4cqi)' }}>
            <span className={`n360-ens__f${l.a ? ' n360-ens__f--a' : ''}`} style={{ ...(l.v as React.CSSProperties), marginTop: 0, transform: `translateY(${125 * (1 - p) - 125 * q}%)` }}>{l.t}</span>
          </span>
        );
      })}
    </div>
  );
};
