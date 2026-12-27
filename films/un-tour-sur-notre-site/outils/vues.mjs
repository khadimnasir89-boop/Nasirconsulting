// vues.mjs <échelle> <préfixe> <image,image,...> : plusieurs images du film d'un coup (un seul assemblage, 3 pages à la fois)
import { bundle } from '@remotion/bundler';
import { openBrowser, renderStill, selectComposition } from '@remotion/renderer';
import path from 'node:path';
const [ech, pre, liste] = process.argv.slice(2);
const t0 = Date.now();
const exe = process.env.CINETIC_BROWSER;
const opt = { browserExecutable: exe, chromeMode: 'chrome-for-testing', chromiumOptions: { gl: 'swangle' }, timeoutInMilliseconds: 110000, logLevel: 'error' };
const serveUrl = await bundle({ entryPoint: path.resolve('src/index.ts') });
const frames = liste.split(',').map(Number);
const composition = await selectComposition({ serveUrl, id: 'main', ...opt });
await Promise.all([0, 1, 2].map(async (k) => {
  const mien = frames.filter((_, i) => i % 3 === k);
  if (!mien.length) return;
  const b = await openBrowser('chrome', { browserExecutable: exe, chromeMode: 'chrome-for-testing', chromiumOptions: { gl: 'swangle' }, logLevel: 'error' });
  for (const frame of mien) await renderStill({ serveUrl, composition, frame, scale: +ech, output: `out/${pre}${String(frame).padStart(4, '0')}.png`, puppeteerInstance: b, ...opt });
  await b.close({ silent: true });
}));
console.log(`${frames.length} images en ${((Date.now() - t0) / 1000).toFixed(1)} s`);
