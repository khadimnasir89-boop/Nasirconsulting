// La page Tarifs, derrière le menu qui se lève : deux lignes cochées, et le total qui suit en bas.
import React from 'react';
import { staticFile } from 'remotion';
import { approach, follow, mix, settle } from '../../kit/motion';
import { Doigt, Enseigne, Site } from '../main/page';
import { ecrans } from '../main/site/code';
import { S, T } from './temps';

const dom = (h: string) => new DOMParser().parseFromString(h, 'text/html').body.firstElementChild as HTMLElement;
type Morceaux = Record<'h1' | 'boutique' | 'refonte' | 'logo' | 'identite' | 'affiche' | 'essentiel' | 'croissance' | 'ensIdent' | 'ensForf' | 'gWeb' | 'gIdent' | 'gForf', string>;
let m: Morceaux | null = null;
const morceaux = (): Morceaux => {
  if (m) return m;
  const [tete, web, ident, forf] = ecrans.tarifs.map(dom);
  const li = (r: HTMLElement, k: string) => ((r.querySelector(`input[value="${k}"]`) as HTMLElement).closest('li') as HTMLElement).innerHTML;
  const h = (r: HTMLElement, s: string) => (r.querySelector(s) as HTMLElement).outerHTML;
  m = {
    h1: h(tete, 'h1'), boutique: li(web, 'boutique'), refonte: li(web, 'refonte'), logo: li(ident, 'logo'), identite: li(ident, 'identite-visuelle'), affiche: li(ident, 'affiche'),
    essentiel: li(forf, 'reseaux-essentiel'), croissance: li(forf, 'reseaux-croissance'), ensIdent: h(ident, '.n360-ens'), ensForf: h(forf, '.n360-ens'),
    gWeb: h(web, '.n360-groupe__tete'), gIdent: h(ident, '.n360-groupe__tete'), gForf: h(forf, '.n360-groupe__tete'),
  };
  return m;
};

/** Le haut de la page à l'écran : trois arrêts, un par ligne cochée. */
export const yTarifs = (f: number) => 100 + follow(f, [[0, 0], [T.coche[1] - 34, -3182]], 5.3) - 12 * settle(f, T.coche[1] + 6, 20) - 2160 * settle(f, T.contact, 5);
/** Le centre des trois cases, dans la page (px du site). */
const CASES = [{ x: 85, y: 344 }, { x: 385, y: 1700 }];
const ecran = (k: number, f: number) => ({ x: -40 + CASES[k].x * S, y: yTarifs(f) + CASES[k].y * S });

const Ligne: React.FC<{ html: string; f: number; k?: number; classe?: string }> = ({ html, f, k, classe = 'n360-prix' }) => {
  const t = k === undefined ? 1e9 : T.coche[k];
  const c = f >= t;
  const p = approach(f, t, 3.4);
  const pop = c ? 1 + 0.5 * (1 - approach(f, t, 2.2)) : 1;
  const carte = classe === 'n360-formule';
  const style = { ['--pop' as string]: pop, ...(c ? (carte ? { boxShadow: `inset 0 0 0 ${5 * p}px #cf3129` } : { background: 'none', boxShadow: 'none', zIndex: 0 }) : {}) };
  const fond = c && !carte ? `<i style="position:absolute;inset:0 -11px -1px;z-index:-1;background:#c9d1f4;clip-path:circle(${620 * p}px at 26px 33px)"></i>` : '';
  return <li className={classe} style={style} dangerouslySetInnerHTML={{ __html: fond + (c ? html.replace('type="checkbox"', 'type="checkbox" checked=""') : html) }} />;
};
const Bloc: React.FC<{ y: number; h: number; fond: string; children?: React.ReactNode }> = ({ y, h, fond, children }) => (
  <div className="n360-tarifs" style={{ position: 'absolute', left: 0, top: y, width: 490, height: h, background: fond, ['--ligne' as string]: fond === '#fff' ? '#dbe0f3' : '#c5cfef' }}>{children}</div>
);
const En: React.FC<{ y: number; html?: string; children?: React.ReactNode }> = ({ y, html, children }) =>
  html !== undefined ? <div style={{ position: 'absolute', left: 70, top: y, width: 350 }} dangerouslySetInnerHTML={{ __html: html }} /> : <div style={{ position: 'absolute', left: 70, top: y, width: 350 }}>{children}</div>;

/** Un nombre à la française, et sa montée : des chiffres toujours nets. */
export const nombre = (n: number) => String(Math.round(n)).replace(/\B(?=(\d{3})+(?!\d))/g, '\u00a0');
const monte = (f: number, at: number, de: number, a: number) => {
  const v = mix(approach(f, at + 2, 2.1), de, a);
  return Math.abs(v - a) < Math.abs(a - de) * 0.012 ? a : Math.round(v / 5000) * 5000;
};
export const yTicket = (f: number) => follow(f, [[0, 1960], [T.coche[0], 1240]], 4.4) + follow(f, [[0, 0], [T.coche[1], -48]], 4) + 900 * settle(f, T.contact, 5);
export const Ticket: React.FC<{ f: number }> = ({ f }) => {
  const [a, c] = T.coche;
  const n = f < c ? 1 : 2;
  const appui = 0;
  const mois = f >= c;
  return (
    <div className="n360-tarifs">
      <div className="n360-ticket" data-pret="">
        <div className="n360-cadre">
          <div className="n360-ticket__bas">
            <button className="n360-ticket__ouvrir"><span>{n === 1 ? '1 prestation' : `${n} prestations`}</span></button>
            <p className="n360-ticket__total" style={{ fontVariantNumeric: 'tabular-nums' }}>
              <strong>{nombre(monte(f, a, 0, 750000))}{'\u00a0'}FCFA</strong>
              {mois && <><span>, puis </span><strong>{nombre(monte(f, c, 0, 100000))}{'\u00a0'}FCFA</strong><br /><span>par{'\u00a0'}mois</span></>}
            </p>
            <div className="n360-actions">
              <a className="n360-bouton n360-bouton--trait">WhatsApp</a>
              <button className="n360-bouton" style={{ transform: `scale(${1 - 0.05 * appui})`, background: appui > 0.02 ? '#b92a23' : undefined }}>Recevoir mon devis</button>
            </div>
          </div>
        </div>
      </div>
    </div>
  );
};

export const Tarifs: React.FC<{ f: number }> = ({ f }) => {
  const x = morceaux();
  const y = yTarifs(f);
  const v = Math.abs(yTarifs(f + 0.5) - yTarifs(f - 0.5));
  const flou = (Math.max(0, v - 22) * 0.5) / 3.1 / S;
  const ty = yTicket(f);
  const p2 = { at: T.coche[0], x: ecran(0, T.coche[0]).x + 30, y: ecran(0, T.coche[0]).y + 36 };
  const p3 = { at: T.coche[1], x: ecran(1, T.coche[1]).x + 26, y: ecran(1, T.coche[1]).y + 36 };
  return (
    <>
      <svg width="0" height="0" style={{ position: 'absolute' }}><filter id="defile60" x="0" y="-2%" width="100%" height="104%" colorInterpolationFilters="sRGB"><feGaussianBlur stdDeviation={`0 ${flou}`} edgeMode="duplicate" /></filter></svg>
      <Site y={y} style={{ willChange: 'transform' }}>
        <div style={{ position: 'relative', width: 490, height: 2600, filter: flou > 0.05 ? 'url(#defile60)' : undefined }}>
          <div className="n360-tarifs-tete" style={{ position: 'absolute', left: 0, top: -46, width: 490, height: 246 }}>
            <i style={{ position: 'absolute', left: 40, top: -4, width: 450, height: 262, background: `url(${staticFile('site/ruban.png')}) 0 0/100% 100%`, opacity: 0.9 }} />
          </div>
          <div className="n360-tarifs-tete" style={{ position: 'absolute', left: 70, top: 56, width: 350, background: 'none', overflow: 'visible' }}><Enseigne html={x.h1} f={f} at={T.tarifs + 6} /></div>
          <Bloc y={200} h={440} fond="#fff">
            <En y={36} html={x.gWeb} />
            <En y={110}><ul className="n360-prix-liste"><Ligne html={x.boutique} f={f} k={0} /><Ligne html={x.refonte} f={f} /></ul></En>
          </Bloc>
          <Bloc y={640} h={750} fond="#edf0fa">
            <div className="n360-rubrique" style={{ position: 'absolute', left: 70, top: 60, width: 350, padding: 0 }}><Enseigne html={x.ensIdent} f={f} /></div>
            <En y={171} html={x.gIdent} />
            <En y={271.4}><ul className="n360-prix-liste"><Ligne html={x.logo} f={f} /><Ligne html={x.identite} f={f} /><Ligne html={x.affiche} f={f} /></ul></En>
          </Bloc>
          <Bloc y={1390} h={1210} fond="#fff">
            <div className="n360-rubrique" style={{ position: 'absolute', left: 70, top: 60, width: 350, padding: 0 }}><Enseigne html={x.ensForf} f={f} /></div>
            <En y={197} html={x.gForf} />
            <En y={271}><ul className="n360-formules"><Ligne html={x.essentiel} f={f} k={1} classe="n360-formule" /><Ligne html={x.croissance} f={f} classe="n360-formule" /></ul></En>
          </Bloc>
        </div>
      </Site>
      {f >= T.coche[0] && f < T.contact + 30 && (
        <>
          <div style={{ position: 'absolute', left: 0, top: 0, width: 1080, height: 900, transform: `translateY(${ty}px)`, background: '#10183F', boxShadow: '0 -18px 50px rgba(16,24,63,.22)' }} />
          <Site y={ty}><Ticket f={f} /></Site>
        </>
      )}
<Doigt f={f} entre={{ at: T.coche[0] - 22, x: 1180, y: 1200 }} appuis={[p2, p3]} sort={{ at: T.coche[1] + 9, x: 1240, y: 1200 }} />
    </>
  );
};
