// Essai rapide de la 3D sans Remotion : node outils/essai.mjs <sortie.png> <échelle> <colonnes> <image> <image> ...
import { build } from 'esbuild';
import { createRequire } from 'node:module';
import http from 'node:http'; import fs from 'node:fs'; import path from 'node:path';
const require = createRequire('/opt/node22/lib/node_modules/'); const { chromium } = require('playwright');
const [out, sc, cols, ...fr] = process.argv.slice(2);
await build({ stdin: { contents: `import {drawFrame,preload} from './src/films/main/Stage'; window.staticFile=1; window.go=async(frames,k,cols)=>{await preload(); const W=Math.round(1080*k),H=Math.round(1920*k); const o=document.createElement('canvas'); o.width=W*Math.min(cols,frames.length); o.height=H*Math.ceil(frames.length/cols); const g=o.getContext('2d'); const c=document.createElement('canvas'); const t0=performance.now(); frames.forEach((f,i)=>{drawFrame(c,f,k); const x=(i%cols)*W,y=Math.floor(i/cols)*H; g.drawImage(c,x,y); g.fillStyle='#fd0'; g.font='bold '+Math.max(14,Math.round(40*k))+'px sans-serif'; g.fillText(f,x+8,y+Math.max(16,44*k));}); document.title=((performance.now()-t0)/frames.length).toFixed(0); return o.toDataURL('image/png');};`, resolveDir: process.cwd(), loader: 'tsx' }, bundle: true, outfile: 'out/essai/essai.js', loader: { '.woff2': 'file', '.woff': 'file' }, define: { 'process.env.NODE_ENV': '"production"' }, logLevel: 'error', jsx: 'automatic' });
fs.writeFileSync('out/essai/index.html', '<!doctype html><meta charset=utf8><link rel=stylesheet href=essai.css><script>window.remotion_staticBase="/public"</script><script src=essai.js></script>');
const types = { '.js': 'text/javascript', '.css': 'text/css', '.html': 'text/html', '.png': 'image/png', '.woff2': 'font/woff2', '.woff': 'font/woff' };
const srv = http.createServer((q, r) => { const u = decodeURIComponent(q.url.split('?')[0]); const p = u.startsWith('/public/') ? '.' + u : 'out/essai' + (u === '/' ? '/index.html' : u); fs.readFile(p, (e, d) => { r.writeHead(e ? 404 : 200, { 'content-type': types[path.extname(p)] || 'application/octet-stream' }); r.end(d); }); }).listen(0);
const b = await chromium.launch({ args: ['--use-gl=angle', '--use-angle=swiftshader', '--enable-unsafe-swiftshader', '--ignore-gpu-blocklist'] });
const pg = await b.newPage(); pg.on('console', (m) => m.type() === 'error' && console.log(m.text())); pg.on('pageerror', (e) => console.log('ERR', e.message));
await pg.goto(`http://127.0.0.1:${srv.address().port}/`);
const d = await pg.evaluate(([f, k, c]) => window.go(f, k, c), [fr.map(Number), +sc, +cols]);
fs.writeFileSync(out, Buffer.from(d.split(',')[1], 'base64')); console.log('ms/image', await pg.title()); await b.close(); srv.close();
