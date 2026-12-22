// Aperçu : images choisies du film. image.js DOSSIER sortie largeur hauteur echelle images...
const {chromium}=require('playwright');const [F,O,w,h,z,...fr]=process.argv.slice(2);
(async()=>{const b=await chromium.launch();const p=await(await b.newContext({viewport:{width:+w,height:+h},deviceScaleFactor:+z})).newPage();p.on('pageerror',e=>console.log('ERREUR',e.message,(e.stack||'').split('\n')[1]));p.on('console',m=>m.type()==='error'&&!/ERR_FILE/.test(m.text())&&console.log(m.text()));await p.goto('file://'+F+'/src/film.html?w='+w+'&h='+h);await p.evaluate(()=>window.ready);
for(const f of fr){await p.evaluate(t=>window.seek(t),+f/30);await p.screenshot({path:O+'/'+String(f).padStart(4,'0')+'.png'});}await b.close();})();
