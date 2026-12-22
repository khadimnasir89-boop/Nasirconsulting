// Tourne le film : chaque image est la moyenne de plusieurs instants (obturateur ouvert 180 degrés).
// tourner.js DOSSIER sortie largeur hauteur debut fin part parts
const {chromium}=require('playwright'),{spawn}=require('child_process'),fs=require('fs');const [F,O,w,h,a,z,k,n]=process.argv.slice(2);const out=F+'/'+O;fs.mkdirSync(out,{recursive:true});
(async()=>{const b=await chromium.launch();const p=await(await b.newContext({viewport:{width:+w,height:+h},deviceScaleFactor:1})).newPage();p.on('pageerror',e=>{console.log('ERREUR',e.message);process.exitCode=1;});
 await p.goto('file://'+F+'/src/film.html?w='+w+'&h='+h);await p.evaluate(()=>window.ready);const c=await p.context().newCDPSession(p);
 const m=spawn(F+'/venv/bin/python',[F+'/src/moyenne.py',out],{stdio:['pipe','inherit','inherit']});const send=x=>new Promise(r=>m.stdin.write(x)?r():m.stdin.once('drain',r));
 const shot=async t=>{await p.evaluate(t=>window.seek(t),t);return Buffer.from((await c.send('Page.captureScreenshot',{format:'png',optimizeForSpeed:true})).data,'base64');};
 // passages rapides : davantage d'instants par image
 const VITE=[[277,285],[325,335],[418,426],[453,462],[484,493],[540,552],[562,571],[623,627],[632,640],[692,696],[701,710],[1109,1126],[1128,1136],[1152,1166],[1187,1194],[1210,1227],[1246,1260]];
 let N=0;for(let f=+a;f<+z;f++){if(Math.floor((f-a)/6)%n!=k)continue;if(fs.existsSync(out+'/'+String(f).padStart(5,'0')+'.png'))continue;
  // l'obturateur reste dans l'image : jamais à cheval sur une coupe
  const A=await shot(f/30),B=await shot((f+.5)/30);let L=[A];if(!A.equals(B)){const C=VITE.some(([a,z])=>f>=a&&f<z)?26:10;L=[A];for(let i=1;i<C-1;i++)L.push(await shot((f+.5*i/(C-1))/30));L.push(B);}
  const hd=Buffer.alloc(8);hd.writeUInt32LE(f,0);hd.writeUInt32LE(L.length,4);await send(hd);for(const x of L){const l=Buffer.alloc(4);l.writeUInt32LE(x.length,0);await send(l);await send(x);}N++;}
 m.stdin.end();await new Promise(r=>m.on('close',r));await b.close();console.log('part '+k+' : '+N+' images');})();
