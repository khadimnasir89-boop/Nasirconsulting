'use strict';
/* Deterministic film: every visible property is a pure function of t (seconds). 120 BPM grid, beat = 0.5 s. */
const DUR=37, $=s=>document.querySelector(s), $$=s=>[...document.querySelectorAll(s)];
const cl=(x,a=0,b=1)=>Math.min(b,Math.max(a,x)), lerp=(a,b,p)=>a+(b-a)*p;
const E={lin:x=>x,out3:x=>1-(1-x)**3,out4:x=>1-(1-x)**4,out5:x=>1-(1-x)**5,expo:x=>x>=1?1:1-2**(-10*x),in3:x=>x**3,in2:x=>x*x,
 io:x=>x<.5?4*x**3:1-(-2*x+2)**3/2, io5:x=>x<.5?16*x**5:1-(-2*x+2)**5/2, back:x=>{const c=1.55;return 1+(c+1)*(x-1)**3+c*(x-1)**2}};
const P=(t,a,d,e=E.out4)=>e(cl((t-a)/d));
/* keyframes: [[t,v],[t,v,ease],...] */
const K=(t,ks)=>{if(t<=ks[0][0])return ks[0][1];for(let i=1;i<ks.length;i++)if(t<ks[i][0]){const a=ks[i-1],b=ks[i];return lerp(a[1],b[1],(b[2]||E.io)((t-a[0])/(b[0]-a[0])))}return ks[ks.length-1][1]};
const hex=h=>[1,3,5].map(i=>parseInt(h.slice(i,i+2),16)), mix=(a,b,p)=>{a=hex(a);b=hex(b);return a.map((v,i)=>Math.round(lerp(v,b[i],p)))};
const show=(el,o)=>{el.style.opacity=o;el.style.visibility=o<=.002?'hidden':'visible'};
const tf=(el,x=0,y=0,s=1,r=0,extra='')=>{el.style.transform=`translate(${x.toFixed(2)}px,${y.toFixed(2)}px) ${extra} rotate(${r.toFixed(3)}deg) scale(${s.toFixed(4)})`};
const blur=(el,b)=>{el.style.filter=b>.15?`blur(${b.toFixed(2)}px)`:'none'};

/* ---------- headlines ---------- */
const HEADS=[];
/* lines: array of arrays of [word, italic?, tIn]; */
function head(parent,{top,size,color,acc,lines,out,od=.26}){
  const d=document.createElement('div');d.className='head';d.style.cssText=`top:${top}px;font-size:${size}px;${color?`color:${color};`:''}${acc?`--acc:${acc};`:''}`;
  const ws=[];lines.forEach(l=>{const s=document.createElement('span');s.className='ln';l.forEach(([w,it,ti,sp],i)=>{const e=document.createElement('span');e.className='w'+(it?' it':'');e.textContent=w+(i<l.length-1?'\u00A0':'');s.appendChild(e);ws.push({e,ti})});d.appendChild(s)});
  parent.appendChild(d);const h={d,ws,out,od};HEADS.push(h);return h}
const seq=(txt,it,t0,st=.085)=>txt.split(' ').map((w,i)=>[w,it,t0+i*st]);
const MANGO='#C65A00',BERRY='#BE1E45',GREEN='#166A37';
const H=$('#heads');
const hk=head(H,{top:520,size:118,lines:[seq('Agrohouse',0,-.42),seq('voulait',0,-.27)],out:3.1});
const sw=[['un site.',MANGO,.42,1.27],['une boutique.',BERRY,1.42,2.27],['des commandes.',GREEN,2.42,3.1]].map(([w,c,a,b])=>{
  const h=head(H,{top:784,size:122,acc:c,lines:[[[w.replace(' ','\u00A0'),1,a]]],out:b,od:c===GREEN?.26:.16});return h});
head(H,{top:1108,size:78,acc:MANGO,lines:[[...seq('Un site conçu',0,4.72),...seq('sur mesure.',1,4.98)]],out:6.0});
head(H,{top:262,size:98,acc:MANGO,lines:[[...seq('Un nouveau',0,6.5),...seq('site.',1,6.72)]],out:10.3});
head(H,{top:212,size:88,acc:BERRY,lines:[seq('Le client compose',0,10.5),seq('son smoothie.',1,10.76)],out:15.3});
head(H,{top:212,size:88,acc:MANGO,lines:[seq('Il choisit',0,15.5),seq('son quartier.',1,15.7)],out:18.72});
head(H,{top:246,size:92,acc:GREEN,lines:[seq('La commande part',0,19.0),seq('sur WhatsApp.',1,19.26)],out:22.84});
head(H,{top:232,size:92,acc:MANGO,lines:[seq('Le Pack 12,',0,23.12),seq('à partager.',1,23.36)],out:27.76});
head(H,{top:266,size:100,acc:GREEN,lines:[seq('De l’envie',0,28.05),seq('à la livraison.',1,28.25)],out:31.35});
const EH=$('#endhead');
head(EH,{top:1040,size:66,color:'#fff',lines:[seq('Chaque marque a sa saveur.',0,33.0,.1)],out:99});
head(EH,{top:1136,size:92,acc:'#FFD84A',lines:[seq('On la met en ligne.',1,33.62,.09)],out:99});
function heads(t){for(const h of HEADS){const x=P(t,h.out,h.od,E.in2);const vis=t>h.ws[0].ti-.05&&x<1;h.d.style.visibility=vis?'visible':'hidden';if(!vis)continue;
  for(const w of h.ws){const p=P(t,w.ti,.5,E.out4),q=cl((t-w.ti)/.3);w.e.style.opacity=q*(1-x);w.e.style.transform=`translateY(${((1-p)*34-x*20).toFixed(2)}px)`;blur(w.e,(1-p)*16+x*14)}}}

/* ---------- background: each scene is a flavour ---------- */
const bg=$('#bg');const B=[0,1,2].map(()=>{const b=document.createElement('div');b.className='blob';b.style.width=b.style.height='1500px';bg.appendChild(b);return b});
/* t, colorA, colorB, colorC, xA,yA, xB,yB, xC,yC (centres) */
const F=[[0,'#FFC93A','#A9D08A','#FFE08A',470,700,300,1290,980,1150],[1.42,'#FF9DA6','#FFD27A','#FFB9A0',560,640,240,1250,960,1260],[2.42,'#B9DD86','#FFE070','#CFE8A6',700,620,260,1330,1000,1120],
[3.6,'#FFD24D','#A9D08A','#FFE59A',820,760,240,1420,520,300],[6.2,'#FFC93A','#B4D99A','#FFD98A',800,520,180,1380,960,1500],[10.5,'#FF9DA6','#FFD98A','#FFC7B0',640,560,200,1420,1000,1300],
[15.5,'#FFBE55','#BFE0A0','#FFE19A',280,560,900,1320,160,1500],[19,'#BFE3A0','#FFE27A','#A7D6A4',760,560,200,1300,980,1500],[23,'#FFD52E','#FFAE6B','#FFE57A',560,820,150,1500,1000,380],[28,'#D6E98F','#FFDF6B','#A9D9A0',420,520,900,1240,180,1560],[31.5,'#FFD52E','#A9D08A','#FFE59A',540,700,300,1300,900,1300]];
function back(t){let i=0;while(i<F.length-1&&t>=F[i+1][0])i++;const a=F[Math.max(0,i-1)],b=F[i];const p=i?E.io(cl((t-b[0]+.25)/1.25)):1;
  [0,1,2].forEach(k=>{const c=mix(a[1+k],b[1+k],p);const wob=[[60,.42,0],[70,.35,2],[80,.3,4]][k];
   const x=lerp(a[4+k*2],b[4+k*2],p)+Math.sin(t*wob[1]+wob[2])*wob[0],y=lerp(a[5+k*2],b[5+k*2],p)+Math.cos(t*wob[1]*.9+wob[2])*wob[0];
   B[k].style.background=`radial-gradient(closest-side,rgba(${c},.80) 0%,rgba(${c},.62) 28%,rgba(${c},.30) 56%,rgba(${c},.09) 80%,rgba(${c},0) 100%)`;
   const s=[.98,.92,.72][k];B[k].style.transform=`translate(${(x-750).toFixed(1)}px,${(y-750).toFixed(1)}px) scale(${s})`})}

/* ---------- fruits ---------- */
const mk=(host,name,size)=>{const d=document.createElement('div');d.className='fruit';d.style.width=d.style.height=size+'px';d.style.margin=`${-size/2}px 0 0 ${-size/2}px`;d.innerHTML=`<svg viewBox="0 0 24 24">${AG_ICONS[name]}</svg>`;$(host).appendChild(d);return d};
/* hook: fruits pop on each word swap: [name,size,x,y,rot,tIn] */
const HF=[['mangue',250,196,386,-14,.42],['ananas',210,900,1080,16,.52],['fraise',220,886,372,14,1.42],['fruits rouges',190,190,1130,-10,1.52],['kiwi',230,214,1150,12,2.42],['avocat',200,878,400,14,2.52]].map(a=>({a,d:mk('#fruitsBack',a[0],a[1])}));
const hout=[1.36,1.36,2.36,2.36,3.1,3.1];
/* compose: fruit leaps out of the tapped label */
const CF=[['mangue',250,402,768,92,930,-16,11.5],['fraise',236,640,1226,992,1080,14,12.0],['ananas',260,640,1330,96,1400,-10,12.5]].map(a=>({a,d:mk('#fruitsFront',a[0],a[1])}));
function fruits(t){
  HF.forEach(({a,d},i)=>{const p=P(t,a[5],.55,E.back),o=P(t,hout[i],.24,E.in2);show(d,t<a[5]?0:cl((t-a[5])/.08)*(1-o));d.style.left=a[2]+'px';d.style.top=a[3]+'px';tf(d,0,(1-p)*60-o*30-(t-a[5])*10,.35+.65*p-o*.3,a[4]*(2-p)+(t-a[5])*5)});
  CF.forEach(({a,d})=>{const p=P(t,a[7],.62,E.out4),pb=P(t,a[7],.55,E.back),o=P(t,14.95,.3,E.in2);show(d,t<a[7]?0:cl((t-a[7])/.07)*(1-o));
    const x=lerp(a[2],a[4],p),y=lerp(a[3],a[5],p)-Math.sin(Math.PI*cl((t-a[7])/.62))*120;d.style.left=x+'px';d.style.top=y+'px';tf(d,0,-(t-a[7])*7+o*60,.22+.78*pb-o*.4,a[6]*3*(1-p)+a[6]+(t-a[7])*3)})}

/* ---------- S1 selection box ---------- */
let SB=null;function sel(t){const s=$('#sel');if(!SB){const w=sw[2].ws[0].e;const c=w.cloneNode(true);c.style.cssText='transform:none;filter:none;opacity:0';w.parentNode.appendChild(c);w.style.display='none';const r=c.getBoundingClientRect();w.style.display='';c.remove();SB=[r.left-20,r.top-2,r.width+44,r.height+14]}
  const p=P(t,2.62,.4),x=P(t,3.1,.26,E.in2);show(s,cl((t-2.62)/.15)*(1-x));s.style.setProperty('--acc',GREEN);
  const w=SB[2]*p,h=SB[3];s.style.left=SB[0]+'px';s.style.top=SB[1]+'px';s.style.width=Math.max(20,w)+'px';s.style.height=h+'px'}

/* ---------- S2 logos ---------- */
const draw=(root,a,b)=>{root.querySelectorAll('.dn').forEach(e=>{e.style.strokeDasharray='1 2';e.style.strokeDashoffset=1-a});root.querySelectorAll('.dc').forEach(e=>{e.style.strokeDasharray='1 2';e.style.strokeDashoffset=1-b})};
function logos(t){const L=$('#logos'),x=P(t,6.0,.26,E.in2);const on=t>3.2&&x<1;L.style.visibility=on?'visible':'hidden';['#nc1','#ncw1','#ex','#agro','#tags'].forEach(s=>{if(!on)$(s).style.visibility='hidden'});if(!on)return;
  $('#nc1').style.visibility='visible';draw($('#nc1'),P(t,3.35,.75,E.io),P(t,3.85,.45,E.out3));$('#nc1').style.opacity=1-x;blur($('#nc1'),x*14);
  const pop=(s,a,y=30)=>{const e=$(s),p=P(t,a,.5);show(e,cl((t-a)/.25)*(1-x));tf(e,0,(1-p)*y-x*16);blur(e,(1-p)*16+x*14)};
  pop('#ncw1',4.0);pop('#tags',5.3,16);
  const e=$('#ex'),q=P(t,4.22,.4,E.back);show(e,cl((t-4.22)/.12)*(1-x));tf(e,0,0,q,(1-q)*-90);
  const g=$('#agro'),p=P(t,4.42,.6,E.back),b=P(t,4.42,.45);show(g,cl((t-4.42)/.2)*(1-x));tf(g,0,(1-p)*50-x*16,.7+.3*p,(1-p)*-7);blur(g,(1-b)*18+x*14)}

/* ---------- phone ---------- */
const U=500/390;                          /* css px of the captured page -> phone px */
const TAPS=[[8.5,195,1788,'home'],[11.5,110,468,'comp'],[12.0,281,719,'comp'],[12.5,281,776,'comp'],[13.75,281,1216,'comp'],[15.0,195,1852,'comp'],[16.3,195,452,'chk'],[16.95,150,0,'pop'],[18.5,195,1016,'chk']];
const scr={home:t=>K(t,[[7.05,0],[7.65,560],[7.8,560],[8.3,1350]]),menu:t=>K(t,[[9.05,250],[9.75,1010,E.io],[9.8,1010],[10.45,1690,E.io]]),
 comp:t=>K(t,[[10.95,0],[11.4,318],[12.85,318],[13.45,905],[13.95,905],[14.5,1410]]),chk:t=>K(t,[[16.0,0],[17.25,0],[17.85,625]])};
function phone(t){const ph=$('#phone');const on=t>5.9&&t<19.2;ph.style.visibility=on?'visible':'hidden';if(!on)return hideP();
  const r=P(t,6.05,1.05,E.out5),o=P(t,18.68,.5,E.in3);
  const z=K(t,[[10.45,1.1],[11.25,1.42,E.io],[15.35,1.42],[15.36,1.42]]);
  const push=1+.012*cl((t-6.6)/4)+.02*cl((t-11.3)/7.5);
  ph.style.transform=`perspective(2600px) translate3d(0,${((1-r)*1560+o*1700).toFixed(2)}px,0) rotateX(${((1-r)*16).toFixed(3)}deg) rotateY(${((1-r)*-22+K(t,[[6.05,0],[7.2,-4],[10.4,4],[11.2,0]])).toFixed(3)}deg) rotateZ(${((1-r)*9-o*7).toFixed(3)}deg) scale(${(z*push).toFixed(4)})`;
  /* page slides */
  const s1=P(t,8.62,.5,E.io5),s2=P(t,10.45,.55,E.io5),s3=P(t,15.12,.55,E.io5);
  const set=(id,x,v)=>{const e=$(id);e.style.visibility=v?'visible':'hidden';e.style.transform=`translateX(${x.toFixed(2)}px)`;return e};
  set('#pgHome',-s1*170,s1<1);set('#pgMenu',(1-s1)*500-s2*170,s1>0&&s2<1);set('#pgComp',(1-s2)*500-s3*170,s2>0&&s3<1);set('#pgChk',(1-s3)*500,s3>0);
  const im=(sel,y)=>$$(sel).forEach(i=>i.style.transform=`translateY(${(-y*U).toFixed(2)}px)`);
  im('#pgHome img',scr.home(t));im('#pgMenu img',scr.menu(t));im('#pgComp img',scr.comp(t));im('#pgChk img',scr.chk(t));
  const at=[11.56,12.06,12.56,13.81];$$('#pgComp img').forEach((i,k)=>{i.style.opacity=k?cl((t-at[k-1])/.08):1;i.style.visibility=k&&t<at[k-1]?'hidden':'inherit'});
  $$('#pgChk img')[0].style.visibility='inherit';const k1=$$('#pgChk img')[1];k1.style.opacity=cl((t-17.02)/.1);k1.style.visibility=t<17.02?'hidden':'inherit';
  /* popover */
  const pp=$('#pop'),po=P(t,16.36,.32,E.back),pc=P(t,17.04,.18,E.in2);pp.style.visibility=t>16.36&&pc<1?'visible':'hidden';pp.style.opacity=cl((t-16.36)/.1)*(1-pc);pp.style.top=((484-scr.chk(t))*U)+'px';pp.style.transform=`scale(${(.85+.15*po)}, ${(.6+.4*po)*(1-.1*pc)})`;
  $('#pop .hl').style.transform=`translateY(${K(t,[[16.6,0],[16.72,56],[16.76,56],[16.9,112]])}px)`;$('#pop .hl').style.opacity=cl((t-16.55)/.1);$('#pop .ck').style.opacity=cl((t-16.95)/.05);
  /* touches */
  const T=$('#touch'),R=$('#ring');let sh=0,rg=0;
  for(const [a,x,y,pgx] of TAPS){if(t<a-.32||t>a+.45)continue;let px=x*U,py;if(pgx==='pop'){py=60+(484-scr.chk(t))*U+2.5*56}else py=60+(y-scr[pgx](t))*U;
    const i=P(t,a-.32,.26),dn=Math.sin(Math.PI*cl((t-a+.1)/.22)),ou=P(t,a+.12,.2);sh=i*(1-ou);T.style.left=px+'px';T.style.top=py+'px';T.style.transform=`translateY(${(1-i)*46}px) scale(${1.25-.25*i-.24*dn})`;
    if(t>=a){const q=P(t,a,.42,E.out3);rg=1-q;R.style.left=px+'px';R.style.top=py+'px';R.style.transform=`scale(${1+q*1.7})`}}
  show(T,sh);show(R,rg);
  const pl=(e,a,b)=>{const p=P(t,a,.45),x=P(t,b,.22,E.in2);show(e,cl((t-a)/.2)*(1-x));tf(e,0,(1-p)*26+x*14,.94+.06*p)};
  pl($('#pill1'),6.95,8.62);pl($('#pill2'),8.85,10.35)}
const hideP=()=>{['#touch','#ring','#pop','#pill1','#pill2','#pgHome','#pgMenu','#pgComp','#pgChk'].forEach(s=>$(s).style.visibility='hidden');$$('#pgComp img,#pgChk img').forEach(i=>i.style.visibility='hidden')};

/* ---------- chat ---------- */
function chat(t){const c=$('#chat'),p=P(t,19.05,.8,E.out5),x=P(t,22.8,.28,E.in2),on=t>19.0&&x<1;c.style.visibility=on?'visible':'hidden';['#b1','#b2','#b3','#ty'].forEach(s=>{if(!on)$(s).style.visibility='hidden'});if(!on)return;
  c.style.opacity=1-x;blur(c,x*12);tf(c,0,(1-p)*1450-x*24,(.9+.1*p)*(1+.02*cl((t-19.8)/3)),(1-p)*4);
  const pop=(s,a,o=99)=>{const e=$(s),q=P(t,a,.42,E.back),z=P(t,o,.12);show(e,t<a?0:cl((t-a)/.1)*(1-z));tf(e,0,(1-q)*22,.72+.28*q)};
  pop('#b1',19.75);pop('#ty',20.5,21.2);pop('#b2',21.25);pop('#b3',22.0);
  $$('#ty i').forEach((d,i)=>{const w=Math.max(0,Math.sin((t-20.5)*11-i*.9));d.style.transform=`translateY(${-w*9}px)`;d.style.opacity=.55+.45*w})}

/* ---------- pack ---------- */
const CUPS=[[158,690,-9],[930,850,8],[142,1130,7],[942,1290,-8]],BT=[24.0,24.5,25.0,25.5];
function pack(t){const c=$('#pack'),p=P(t,23.1,.85,E.out5),x=P(t,27.75,.28,E.in2),on=t>23.05&&x<1;c.style.visibility=on?'visible':'hidden';
  const li=$$('#pack .li');if(!on){[...li,$('#okm')].forEach(e=>e.style.visibility='hidden')}
  $$('.cup').forEach((e,i)=>{const a=BT[i],q=P(t,a,.55,E.back);show(e,t<a||!on?0:cl((t-a)/.08)*(1-P(t,27.7,.2,E.lin)));e.style.left=CUPS[i][0]+'px';e.style.top=CUPS[i][1]+'px';tf(e,(1-q)*(i%2?-190:190),-(t-a)*5-x*20,.4+.6*q,CUPS[i][2]*(2.4-1.4*q))});
  const T=$('#toast'),tp=P(t,27.0,.5,E.back);show(T,t<27||!on?0:cl((t-27)/.12)*(1-x));tf(T,0,(1-tp)*40-x*16,.8+.2*tp);
  const C=$('#cursor');const cp=P(t,25.9,.72,E.io),co=P(t,27.3,.55,E.in2);show(C,t<25.9||!on?0:(1-cl((t-27.75)/.1)));
  const dn=Math.sin(Math.PI*cl((t-26.66)/.2));tf(C,lerp(1010,646,cp)+co*230,lerp(1790,1330,cp)-Math.sin(Math.PI*cp)*50+co*210,1-.17*dn,0);
  if(!on)return;
  const hit=BT.reduce((s,a)=>s+Math.sin(Math.PI*cl((t-a)/.26)),0);
  c.style.opacity=1-x;blur(c,x*12);tf(c,0,(1-p)*1300-x*24,(1+.014*hit)*(1+.012*cl((t-23.9)/4)),(1-p)*-6);
  const n=BT.filter(a=>t>=a).length;let cnt=0;BT.forEach(a=>{cnt+=Math.min(3,Math.max(0,Math.floor((t-a)/.055)+1))*(t>=a?1:0)});$('#cnt').textContent=cnt;
  $('#barI').style.transform=`scaleX(${BT.reduce((s,a)=>s+.25*P(t,a,.4),0)})`;
  li.forEach((e,i)=>{const q=P(t,BT[i],.45);show(e,cl((t-BT[i])/.15));tf(e,(1-q)*-40,0);blur(e,(1-q)*8)});
  const ok=$('#okm'),oq=P(t,25.72,.45,E.back);show(ok,cl((t-25.72)/.12));tf(ok,0,(1-oq)*18,.93+.07*oq);
  const b=$('#pbtn');const pr=Math.sin(Math.PI*cl((t-26.66)/.24));const done=t>26.78;b.style.transform=`scale(${1-.05*pr})`;b.style.background=done?'#fff':'';b.firstChild.textContent=done?'WhatsApp s’ouvre…':'Commander sur WhatsApp ↗'}

/* ---------- recap ---------- */
const RT=[28.5,29.0,29.5,30.0];
function recap(t){const x=P(t,31.3,.28,E.in2),on=t>28.3&&x<1;const st=$$('.step');
  const l=$('#line');l.style.visibility=on?'visible':'hidden';l.style.opacity=(1-x)*(1-cl((t-31.28)/.12));l.style.transform=`scaleY(${K(t,[[28.7,0],[29.02,.333,E.io],[29.2,.333],[29.52,.667,E.io],[29.7,.667],[30.02,1,E.io]])})`;
  st.forEach((e,i)=>{const a=RT[i],p=P(t,a,.45,E.back),q=P(t,a+.06,.45);e.style.visibility=on&&t>=a?'visible':'hidden';e.style.opacity=1-x;e.style.transform=`translateY(${-x*20}px)`;blur(e,x*12);
    e.children[0].style.transform=`scale(${Math.max(0,p)})`;[1,2].forEach(k=>{const w=e.children[k];w.style.opacity=cl((t-a-.06*k)/.2);w.style.transform=`translateX(${(1-q)*(24+k*10)}px)`;blur(w,(1-q)*12)})});
  const o=$('#one'),q=P(t,30.5,.5);show(o,on?cl((t-30.5)/.2)*(1-x):0);o.style.letterSpacing=lerp(.9,.42,q)+'em'}

/* ---------- end card ---------- */
function end(t){const d=$('#dark');const p=P(t,31.45,.42,E.io);d.style.visibility=t>31.4?'visible':'hidden';['#ektop','#ncw2','#url','#ctc','#nc2'].forEach(s=>$(s).style.visibility=t>31.4?'visible':'hidden');if(t<=31.4)return;
  d.style.clipPath=p<1?`circle(${(p*1620).toFixed(1)}px at 540px 1488px)`:'none';
  const g=(e,x,y,c,s)=>{e.style.width=e.style.height='1400px';e.style.background=`radial-gradient(closest-side,rgba(${c},.55),rgba(${c},.2) 50%,rgba(${c},0))`;e.style.transform=`translate(${x-700}px,${y-700}px) scale(${s})`};
  g($('#glow1'),250+Math.sin(t*.4)*60,520+Math.cos(t*.35)*50,'45,58,140',1.05);g($('#glow2'),900+Math.cos(t*.4)*60,1560,'234,67,67',.62);$('#glow2').style.opacity=.42;
  const pop=(s,a,y=26)=>{const e=$(s),q=P(t,a,.55);show(e,cl((t-a)/.28));tf(e,0,(1-q)*y);blur(e,(1-q)*14)};
  pop('#ektop',31.85,12);draw($('#nc2'),P(t,31.95,.85,E.io),P(t,32.5,.5,E.out3));pop('#ncw2',32.65);
  const u=$('#url'),q=P(t,34.5,.55,E.back);show(u,cl((t-34.5)/.12));tf(u,0,(1-q)*30,.8+.2*q);pop('#ctc',34.95,18)}

function seek(t){heads(t);back(t);fruits(t);sel(t);logos(t);phone(t);chat(t);pack(t);recap(t);end(t);
  const w=$('#wm');show(w,.62*cl((t-.5)/.5)*(1-cl((t-3.05)/.2)+cl((t-6.6)/.4))*(1-cl((t-31.3)/.2)));
  $('#grain').style.backgroundPosition=`${(Math.floor(t*30)*73)%256}px ${(Math.floor(t*30)*131)%256}px`}
window.seek=seek;window.DUR=DUR;window.ready=document.fonts.ready.then(()=>Promise.all(['600 40px Figtree','italic 560 40px Bodoni','500 20px PlexMono','700 20px Inter','700 20px Fredoka'].map(f=>document.fonts.load(f,'Àé')))).then(()=>Promise.all([...document.images].map(i=>i.decode().catch(()=>console.error('img',i.src))))).then(()=>{seek(0);return true});
