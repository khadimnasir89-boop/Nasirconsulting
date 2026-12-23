// node render.js <film.html> <outDir> stills t1,t2,...   |  node render.js <film.html> <outDir> range f0 f1
const {chromium}=require('playwright');const [,,html,out,mode,a,b]=process.argv;const fs=require('fs');fs.mkdirSync(out,{recursive:true});
(async()=>{const br=await chromium.launch();const fr=mode==='stills'?a.split(',').map(Number):Array.from({length:b-a},(_,i)=>+a+i);
const N=mode==='stills'?4:1;await Promise.all(Array.from({length:N},async(_,w)=>{const p=await br.newPage({viewport:{width:1080,height:1920}});p.on('console',m=>m.type()==='error'&&console.log('ERR',m.text()));p.on('pageerror',e=>console.log('PAGEERR',e.message));
await p.goto('file://'+html);await p.evaluate(()=>window.ready);
for(let i=w;i<fr.length;i+=N){const t=mode==='stills'?fr[i]:fr[i]/30;await p.evaluate(t=>{seek(t);return new Promise(r=>requestAnimationFrame(()=>r()))},t);
await p.screenshot({path:mode==='stills'?`${out}/${String(i).padStart(3,'0')}.jpg`:`${out}/${String(fr[i]).padStart(5,'0')}.jpg`,type:'jpeg',quality:mode==='stills'?85:97})}}));await br.close()})()
