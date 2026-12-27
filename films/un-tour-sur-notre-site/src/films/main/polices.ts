// Les deux polices du site, et les images que la 3D dessine : tout est chargé avant la première image.
import { staticFile } from 'remotion';

export const MAN = 'Manrope, sans-serif';
export const ARC = 'Archivo, sans-serif';
export const images = new Map<string, HTMLImageElement>();

const img = async (n: string) => {
  const i = new Image();
  i.src = staticFile(n);
  await i.decode();
  images.set(n, i);
};
let p: Promise<unknown> | null = null;
export const pret = (noms: string[]) =>
  (p ??= Promise.all([
    ...[
      new FontFace('Manrope', `url(${staticFile('manrope.woff2')}) format('woff2')`, { weight: '200 800' }),
      new FontFace('Archivo', `url(${staticFile('archivo.woff2')}) format('woff2')`, { weight: '800', stretch: '62% 125%' }),
    ].map(async (f) => {
      await f.load();
      (document.fonts as unknown as Set<FontFace>).add(f);
    }),
    ...noms.map(img),
  ]));
