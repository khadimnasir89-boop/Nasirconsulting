const {chromium}=require('playwright');const fs=require('fs');const O='/root/v/ui/';const T='http://127.0.0.1:8080/table/a3q9yajw5eghaaf6/';const TZ={timezoneId:'Africa/Dakar',locale:'fr-FR'};
const io=(x,p=3)=>{x=Math.max(0,Math.min(1,x));return x<.5?.5*(2*x)**p:1-.5*(2-2*x)**p};
(async()=>{const b=await chromium.launch({args:['--lang=fr-FR'],env:{...process.env,LANGUAGE:'fr',LANG:'fr_FR.UTF-8'}});const log={taps:{}};
const r=await (await b.newContext({...TZ,viewport:{width:1366,height:900},deviceScaleFactor:2})).newPage();
await r.goto('http://127.0.0.1:8080/espace-restaurant/');await r.fill('[name=log]','awa@example.test');await r.fill('[name=pwd]','awa');await r.click('[name=nresto_login]');await r.waitForSelector('.ticket');
const hush=p=>p.evaluate(()=>{const s=document.getElementById('sound');if(s)s.style.display='none';document.querySelectorAll('#toast').forEach(x=>x.style.display='none')});
const shot=async n=>{await hush(r);await r.screenshot({path:O+n+'.png'})};
await r.waitForTimeout(1200);await shot('t-avant');
const tel=await (await b.newContext({...TZ,viewport:{width:390,height:844},deviceScaleFactor:3,storageState:await r.context().storageState()})).newPage();
const G=async(n,h)=>{await tel.goto('http://127.0.0.1:8080/espace-restaurant/#'+h);await tel.reload();await tel.waitForTimeout(1500);await hush(tel);await tel.screenshot({path:O+'g-'+n+'.png'})};await G('avant','commandes');
const c=await b.newContext({...TZ,viewport:{width:390,height:844},deviceScaleFactor:3,hasTouch:true});const g=await c.newPage();g.on('pageerror',e=>console.log('JS',e.message));
await g.goto(T);await g.waitForTimeout(1200);await g.evaluate(async()=>{for(let y=0;y<3000;y+=300){scrollTo({top:y,behavior:'instant'});await new Promise(r=>setTimeout(r,80))}scrollTo({top:0,behavior:'instant'})});await g.reload();await g.waitForTimeout(1500);
const Y=await g.evaluate(()=>{const h=[...document.querySelectorAll('main h2,#menu h2')].find(x=>/^Plats/.test(x.textContent));return h.getBoundingClientRect().top+scrollY-84});
const at=async s=>{const x=await g.locator(s).first().boundingBox();return[x.x+x.width/2,x.y+x.height/2]};
let marks=[];// animations pilotées image par image
const step=async(f)=>g.evaluate(f=>{window.__a=window.__a||new Map();for(const a of document.getAnimations()){if(!__a.has(a)){__a.set(a,f)}a.pause();try{a.currentTime=(f-__a.get(a))*1000/30}catch(e){}if(a.effect){const t=a.effect.getComputedTiming();if(t.endTime!==Infinity&&(f-__a.get(a))*1000/30>=t.endTime)try{a.finish()}catch(e){}}}},f);
const P='.dish:has-text("Thiéboudienne") .more',Q='.dish:has-text("Yassa poulet") .more';
const N=180;for(let f=0;f<N;f++){
 const y=Y*io((f-16)/42,3);if(f<62)await g.evaluate(y=>scrollTo({top:y,behavior:'instant'}),y);
 const tap=async(k,s)=>{log.taps[k]=[f,...await at(s)];await g.locator(s).first().click()};
 if(f===70){await tap('plus1','#menu '+P+', main '+P)} if(f===92){await tap('plus2','#menu '+Q+', main '+Q)}
 if(f===118){await tap('panier','#open-basket')} if(f===150)log.taps.envoyer=[f,...await at('#send')];
 if([70,92,118].includes(f))await g.waitForTimeout(60);
 if(f===124)await g.fill('#customer','Fatou').catch(()=>{});
 await step(f);await g.screenshot({path:O+'m/'+String(f).padStart(4,'0')+'.jpg',type:'jpeg',quality:93});}
fs.writeFileSync(O+'taps.json',JSON.stringify(log));console.log(JSON.stringify(log));
await g.evaluate(()=>{for(const a of document.getAnimations())a.play()});await g.click('#send');await g.waitForURL(/suivi/);await g.waitForTimeout(1500);
const num=(await g.textContent('#detail h2')).match(/\d+/)[0];await r.waitForTimeout(1500);await shot('t-apres');await G('apres','commandes');console.log('NUM',num);
const ps=n=>g.screenshot({path:O+'s-'+n+'.png'});await g.evaluate(()=>scrollTo(0,0));await ps('new');
const tk=r.locator('.ticket',{hasText:'Commande '+num});
for(const [btn,w,n] of [['Envoyer en cuisine','En cuisine','kitchen'],['Commande prête','Prête','ready'],['Servie à table','Servie','served']]){await tk.locator('button',{hasText:btn}).click();await g.waitForFunction(w=>document.getElementById('state-word').textContent.trim()===w,w);await g.waitForTimeout(1300);await g.evaluate(()=>scrollTo(0,0));await ps(n);if(n==='kitchen'){await r.evaluate(()=>{location.hash='cuisine'});await r.waitForTimeout(1500);await shot('t-cuisine');await r.evaluate(()=>{location.hash='commandes'});await r.waitForTimeout(1200)}}
await g.evaluate(()=>{const p=document.getElementById('pay');scrollTo(0,p.getBoundingClientRect().top+scrollY-24)});await g.waitForTimeout(400);await ps('payer');log.wave=await at('[data-op=wave]');
await g.click('[data-op=wave]');await g.waitForTimeout(400);await g.fill('#pay input','TX123');await g.click('text=J’ai payé >> nth=-1');await g.waitForTimeout(1200);
const pend=r.locator('li[data-op=wave]',{hasText:'Table 4'});await pend.waitFor();await pend.locator('button').last().click();await g.waitForFunction(()=>/Payé/.test(document.getElementById('pay').textContent));await g.waitForTimeout(1000);await g.evaluate(()=>{const p=document.getElementById('pay');scrollTo(0,p.getBoundingClientRect().top+scrollY-24)});await ps('paye');
for(const n of ['commandes','cuisine','caisse']){await tel.goto('http://127.0.0.1:8080/espace-restaurant/#'+n);await tel.reload();await tel.waitForTimeout(1500);await hush(tel);await tel.screenshot({path:O+'g-'+n+'.png'})}
for(const h of ['caisse','menu']){await r.evaluate(x=>{location.hash=x},h);await r.waitForTimeout(1500);await shot('t-'+h)}
await b.close()})().catch(e=>{console.error(e.message);process.exit(1)})
