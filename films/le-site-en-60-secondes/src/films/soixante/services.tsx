// Les six métiers : le doigt fait le tour de la roue du site, les six quartiers s'allument, « Tour complet ».
import React from 'react';
import { approach, clamp, follow, settle } from '../../kit/motion';
import { Enseigne, Relais, Site } from '../main/page';
import { ecrans } from '../main/site/code';
import { M } from './mesures';
import { ROUE, T } from './temps';

const html = ecrans.tour[0];
const titre = html.slice(html.indexOf('<h2'), html.indexOf('</h2>') + 5);
const parts = [...html.matchAll(/<g class="n360-part"[^>]*><path d="([^"]+)"><\/path><path class="n360-part__coche" d="([^"]+)"><\/path><text x="([\d.]+)" y="([\d.]+)"[^>]*>([^<]+)<\/text><\/g>/g)].map((m) => ({ d: m[1], coche: m[2], x: +m[3], y: +m[4], nom: m[5] }));
const t6 = T.touches;
/** L'angle du doigt sur la roue (degrés, depuis le haut) : il glisse d'un quartier au suivant. */
const angle = (f: number) => follow(f, [[0, 34], ...t6.slice(1).map((t, i) => [t - 11, 34 + 60 * (i + 1)] as const)], 2.7);
const point = (a: number, r = 286) => ({ x: 320 + r * Math.sin((a * Math.PI) / 180), y: 320 - r * Math.cos((a * Math.PI) / 180) });

const Roue: React.FC<{ f: number }> = ({ f }) => (
  <svg viewBox="0 0 640 640">
    <defs>
      {t6.map((t, k) => { const p = point(34 + 60 * k); return <clipPath key={k} id={`r60${k}`}><circle cx={p.x} cy={p.y} r={380 * approach(f, t, 2.7)} /></clipPath>; })}
    </defs>
    {parts.map((p, k) => {
      const t = t6[k];
      const appui = f < t - 3 ? 0 : f < t + 1 ? approach(f, t - 3, 1) : 1 - approach(f, t + 1, 3);
      const c = clamp((f - t - 2) / 6);
      return (
        <g key={p.nom} className="n360-part" transform={`translate(${p.x} ${p.y}) scale(${1 - 0.035 * appui}) translate(${-p.x} ${-p.y})`}>
          <path d={p.d} />
          {f >= t && <path d={p.d} clipPath={`url(#r60${k})`} style={{ fill: '#cf3129' }} />}
          {c > 0 && <path className="n360-part__coche" d={p.coche} style={{ opacity: 1, strokeDasharray: 40, strokeDashoffset: 40 * (1 - c * (2 - c)) }} />}
          <text x={p.x} y={p.y} dy=".35em" textAnchor="middle">{p.nom}</text>
        </g>
      );
    })}
  </svg>
);
const etats = (a: string, g: (n: number) => string) => [{ at: 0, t: a }, ...t6.map((at, i) => ({ at, t: g(i + 1) }))];
const Panier: React.FC<{ f: number }> = ({ f }) => (
  <div className="n360-panier" style={{ position: 'relative' }}>
    <p className="n360-panier__compte"><Relais f={f} h={28.8} demi={2} style={{ justifyItems: 'center' }} etats={etats('Aucun service sélectionné', (n) => (n === 1 ? '1 service sélectionné' : `${n} services sélectionnés`))} /></p>
    <div className="n360-panier__liste" style={{ display: 'block', height: 148, marginTop: 12 }}>
      {parts.map((p, i) => {
        if (f < t6[i]) return null;
        const q = approach(f, t6[i], 2.4);
        const places = M.puces.slice(i).map((l) => l[i]);
        const x = follow(f, [[0, places[0][0]], ...places.slice(1).map((v, k) => [t6[i + k + 1] - 1, v[0]] as const)], 2.4);
        return <button key={p.nom} style={{ position: 'absolute', left: 0, top: 40.8 + places[0][1], transform: `translate(${x}px, ${18 * (1 - q)}px) scale(${0.6 + 0.4 * q})` }}>{p.nom}</button>;
      })}
    </div>
  </div>
);
const Main: React.FC<{ f: number }> = ({ f }) => {
  const entre = settle(f, t6[0] - 17, 4);
  const sort = settle(f, t6[5] + 7, 4.5);
  const p = point(angle(f));
  const x = ROUE.x + (p.x - 320) * 1.25 + 700 * (1 - entre) - 900 * sort;
  const y = ROUE.y + (p.y - 320) * 1.25 + 500 * (1 - entre) + 60 * sort;
  const appui = t6.reduce((s, t) => Math.max(s, f < t - 3 ? 0 : f < t + 1 ? approach(f, t - 3, 1) : 1 - approach(f, t + 1, 2)), 0);
  if (f < t6[0] - 17 || sort > 0.98) return null;
  return <div style={{ position: 'absolute', left: -56, top: -56, width: 112, height: 112, borderRadius: 112, transform: `translate(${x}px, ${y}px) scale(${1 - 0.2 * appui})`, background: `rgba(255,255,255,${0.26 + 0.2 * appui})`, boxShadow: `inset 0 0 0 5px rgba(255,255,255,.85), 0 10px 26px rgba(10,14,50,${0.26 - 0.12 * appui})` }} />;
};

export const Tour: React.FC<{ f: number; y: number; roue: boolean }> = ({ f, y }) => (
  <>
    <div style={{ position: 'absolute', left: -200, top: 0, width: 1480, height: 3000, transform: `translateY(${y - 140}px)`, background: '#2D3A8C' }} />
    <Site y={y}>
      <section className="n360-tour" style={{ background: 'none' }}>
        <div className="n360-cadre">
          <div className="n360-tour__tete"><Enseigne html={titre} f={f} /></div>
          <div className="n360-tour__corps"><div className="n360-tour__anneau">
            <div className="n360-anneau" style={{ height: 350 }}>
              <Roue f={f} />
              <p className="n360-anneau__centre">
                <strong><Relais f={f} h={45.67} demi={2} style={{ justifyItems: 'center' }} etats={etats('360°', (n) => `${60 * n}°`)} /></strong>
                <span style={{ maxWidth: 'none' }}><Relais f={f} h={17.5} demi={2} style={{ justifyItems: 'center' }} etats={etats('6 pôles au choix', (n) => (n === 1 ? '1 pôle choisi' : n === 6 ? 'Tour complet' : `${n} pôles choisis`))} /></span>
              </p>
            </div>
            <Panier f={f} />
          </div></div>
        </div>
      </section>
    </Site>
    {f > T.rentre + 10 && <Main f={f} />}
  </>
);
export const zoomTour = (f: number) => 1 + 0.012 * settle(f, t6[0] - 1, 14) + 0.035 * settle(f, t6[5] + 8, 13);
