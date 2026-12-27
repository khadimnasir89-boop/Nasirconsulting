// La section de l'accueil : la roue des six métiers, le compteur en degrés, le panier de services.
import React from 'react';
import { approach, clamp, follow, settle } from '../../kit/motion';
import { Doigt, Enseigne, Relais, Site } from './page';
import { ecrans } from './site/code';
import { HAUT, ROUE, S, T } from './temps';

const html = ecrans.tour[0];
const titre = html.slice(html.indexOf('<h2'), html.indexOf('</h2>') + 5);
const parts = [...html.matchAll(/<g class="n360-part"[^>]*><path d="([^"]+)"><\/path><path class="n360-part__coche" d="([^"]+)"><\/path><text x="([\d.]+)" y="([\d.]+)"[^>]*>([^<]+)<\/text><\/g>/g)].map((m) => ({ d: m[1], coche: m[2], x: +m[3], y: +m[4], nom: m[5] }));
const CHOIX = ['Branding', 'Site web', 'Réseaux'];
/** Où le doigt se pose, à l'écran. */
const POINTS = [{ x: 852, y: 968 }, { x: 722, y: 1196 }, { x: 194, y: 968 }];
export const ZOOM = (f: number) => 1 + 0.016 * settle(f, T.pose, 14) + 0.007 * T.touches.reduce((s, t) => s + settle(f, t - 6, 6), 0) + 0.03 * settle(f, T.touches[2] + 12, 13);
export const PAN = (f: number) => ({
  x: follow(f, [[0, 0], [T.touches[0] - 10, -8], [T.touches[1] - 10, -4], [T.touches[2] - 10, 14], [T.touches[2] + 22, 0]], 7),
  y: follow(f, [[0, 0], [T.touches[1] - 10, -26], [T.touches[2] - 10, -8], [T.touches[2] + 16, -34], [T.plonge - 12, 0]], 8),
});

const Roue: React.FC<{ f: number }> = ({ f }) => (
  <svg viewBox="0 0 640 640">
    <defs>
      {CHOIX.map((n, k) => (
        <clipPath key={n} id={`rouge${k}`}>
          <circle cx={(POINTS[k].x - ROUE.x) / 1.25 + 320} cy={(POINTS[k].y - ROUE.y) / 1.25 + 320} r={360 * approach(f, T.touches[k], 3.2)} />
        </clipPath>
      ))}
    </defs>
    {parts.map((p) => {
      const k = CHOIX.indexOf(p.nom);
      const t = T.touches[k] ?? 1e9;
      const appui = f < t - 3 ? 0 : f < t + 1 ? approach(f, t - 3, 1) : 1 - approach(f, t + 1, 3);
      const c = clamp((f - t - 2) / 7);
      return (
        <g key={p.nom} className="n360-part" transform={`translate(${p.x} ${p.y}) scale(${1 - 0.035 * appui}) translate(${-p.x} ${-p.y})`}>
          <path d={p.d} />
          {k >= 0 && f >= t && <path d={p.d} clipPath={`url(#rouge${k})`} style={{ fill: '#cf3129' }} />}
          {k >= 0 && c > 0 && <path className="n360-part__coche" d={p.coche} style={{ opacity: 1, strokeDasharray: 40, strokeDashoffset: 40 * (1 - c * (2 - c)) }} />}
          <text x={p.x} y={p.y} dy=".35em" textAnchor="middle">{p.nom}</text>
        </g>
      );
    })}
  </svg>
);

/** Les places des pastilles dans la vraie page, selon leur nombre. */
const PLACES = [[[176.45, 0]], [[114.28, 0], [241.88, 0]], [[114.28, 0], [241.88, 0], [178.03, 52]]];
const Panier: React.FC<{ f: number }> = ({ f }) => {
  const [a, b, c] = T.touches;
  const n = (k: number, i: number) => PLACES[k][i][0] - 61.25;
  return (
    <div className="n360-panier" style={{ position: 'relative' }}>
      <p className="n360-panier__compte">
        <Relais f={f} h={28.8} style={{ justifyItems: 'center' }} etats={[{ at: 0, t: 'Aucun service sélectionné' }, { at: a, t: '1 service sélectionné' }, { at: b, t: '2 services sélectionnés' }, { at: c, t: '3 services sélectionnés' }]} />
      </p>
      <div className="n360-panier__liste" style={{ display: 'block', height: 96, marginTop: 12 }}>
        {CHOIX.map((nom, i) => {
          const t = T.touches[i];
          if (f < t) return null;
          const p = approach(f, t, 3);
          const x = i === 0 ? n(0, 0) + (n(1, 0) - n(0, 0)) * settle(f, b - 2, 3) : n(i, i);
          return <button key={nom} style={{ position: 'absolute', left: 0, top: 40.8 + PLACES[2][i][1], transform: `translate(${x}px, ${22 * (1 - p)}px) scale(${0.6 + 0.4 * p})`, clipPath: `inset(0 ${50 * (1 - p)}% 0 ${50 * (1 - p)}%)` }}>{nom}</button>;
        })}
      </div>
      <div className="n360-panier__actions">
        <a className="n360-bouton n360-bouton--blanc" style={{ width: 350, minHeight: 72.8 }}>{f < c ? 'Demander un devis' : 'Demander un devis pour ces 3 services'}</a>
      </div>
    </div>
  );
};

export const Tour: React.FC<{ f: number; y: number; roue: boolean }> = ({ f, y, roue }) => {
  const [a, b, c] = T.touches;
  return (
    <>
      <div style={{ position: 'absolute', left: 0, top: 0, width: 1080, height: 3000, transform: `translateY(${y - 420}px)`, background: '#2D3A8C' }} />
      <Site y={y}>
        <section className="n360-tour" style={{ background: 'none' }}>
          <div className="n360-cadre">
            <div className="n360-tour__tete"><Enseigne html={titre} f={f} at={T.page + 17} /></div>
            <div className="n360-tour__corps">
              <div className="n360-tour__anneau">
                <div className="n360-anneau" style={{ height: 350 }}>
                  {roue && <Roue f={f} />}
                  {roue && (
                    <p className="n360-anneau__centre">
                      <strong><Relais f={f} h={45.67} style={{ justifyItems: 'center' }} etats={[{ at: 0, t: '360°' }, { at: a, t: '60°' }, { at: b, t: '120°' }, { at: c, t: '180°' }]} /></strong>
                      <span style={{ maxWidth: 'none' }}><Relais f={f} h={17.5} style={{ justifyItems: 'center' }} etats={[{ at: 0, t: '6 pôles au choix' }, { at: a, t: '1 pôle choisi' }, { at: b, t: '2 pôles choisis' }, { at: c, t: '3 pôles choisis' }]} /></span>
                    </p>
                  )}
                </div>
                <Panier f={f} />
              </div>
            </div>
          </div>
        </section>
      </Site>
      <Doigt f={f} clair entre={{ at: T.touches[0] - 20, x: 1180, y: 1560 }} appuis={T.touches.map((at, k) => ({ at, ...POINTS[k] }))} sort={{ at: T.touches[2] + 9, x: -120, y: 1500 }} />
    </>
  );
};
export const yPage = (f: number) => HAUT + (1920 + 420 - HAUT) * (f >= T.pose ? 0 : 1 - settle(f, T.page, 6.6));
export { S };
