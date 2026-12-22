// Prépare les images posées sur les objets 3D : cartes de table, écrans du téléphone.
const {chromium}=require('playwright'),fs=require('fs');const F=process.argv[2];
const qr=(()=>{const q=require(F+'/../npm/qrcode-generator/package/dist/qrcode.js');return q.default||q;})();
const code=(t)=>{const c=qr(0,'L');c.addData(t);c.make();const n=c.getModuleCount();let d='';for(let y=0;y<n;y++)for(let x=0;x<n;x++)if(c.isDark(y,x))d+=`M${x} ${y}h1v1h-1z`;return{n,d,m:[...Array(n)].map((_,y)=>[...Array(n)].map((_,x)=>c.isDark(y,x)?1:0))};};
(async()=>{
 const Q=code('https://nasirconsulting.com');fs.writeFileSync(F+'/tex/qr.json',JSON.stringify({n:Q.n,m:Q.m}));
 const b=await chromium.launch();
 const carte=(t)=>`<!doctype html><link rel=stylesheet href="../src/base.css"><style>body{width:420px;height:592px;background:#fff;display:grid;grid-template-rows:auto auto 1fr auto;justify-items:center;text-align:center;overflow:hidden}header{width:100%;height:84px;display:grid;place-items:center;background:#2d3a8c;color:#fff;font-weight:700;font-size:24px}h2{padding-top:20px;font-size:52px;font-weight:850;font-stretch:118%;line-height:1}svg{width:292px;align-self:center}p{padding:0 24px 24px;font-size:15.5px;line-height:1.35}strong{display:block;font-size:22px;font-weight:750}</style><header>Chez Awa</header><h2>${t}</h2><svg viewBox="0 0 ${Q.n} ${Q.n}" shape-rendering="crispEdges"><path fill="#0d1024" d="${Q.d}"/></svg><p><strong>Scannez pour commander</strong>Suivez votre plat et payez depuis votre téléphone.</p>`;
 const c=await(await b.newContext({viewport:{width:420,height:592},deviceScaleFactor:4})).newPage();
 fs.writeFileSync(F+'/tex/_c.html',carte('Table 5'));await c.goto('file://'+F+'/tex/_c.html');await c.evaluate(()=>document.fonts.ready);await c.screenshot({path:F+'/tex/carte5.png'});
 // écrans de suivi, avec des heures du soir
 const p=await(await b.newContext({viewport:{width:390,height:844},deviceScaleFactor:3})).newPage();
 const H=['20:12','20:14','20:26','20:28'];
 for(const k of ['suivi-new','suivi-kitchen','suivi-ready','suivi-served','payer','paye','menu0','menu1']){
  fs.writeFileSync(F+'/tex/_p.html','<!doctype html><meta charset=utf-8><link rel=stylesheet href="../src/client.css"><style>*{animation:none!important;transition:none!important}</style>'+fs.readFileSync(F+'/ui/'+k+'.html','utf8'));
  await p.goto('file://'+F+'/tex/_p.html');await p.evaluate(()=>document.fonts.ready);
  await p.evaluate(H=>{document.querySelectorAll('.steps small').forEach((s,i)=>s.textContent=H[i]);const t=document.getElementById('state-text');if(t&&/se prépare/.test(t.textContent))t.textContent='Votre commande n° 7 se prépare depuis 4 min.';if(t)t.textContent=t.textContent.replace(/n°\s1\b/,'n°\u00a07');},H);
  if(k==='payer'||k==='paye')await p.evaluate(()=>{const r=document.getElementById('pay').getBoundingClientRect();scrollTo(0,scrollY+r.top-90);});
  await p.screenshot({path:F+'/tex/'+k+'.png'});
 }
 await b.close();
})();
