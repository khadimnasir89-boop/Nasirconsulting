/* Film Nasir Resto : chaque image est une fonction pure du temps. */
(function(){
const Q=new URLSearchParams(location.search),W=+Q.get('w')||1920,H=+Q.get('h')||1080,V=H>W;
const $=(h,p)=>{const d=document.createElement('div');d.innerHTML=h.trim();const e=d.firstChild;(p||stage).appendChild(e);return e;};
const stage=document.getElementById('stage');stage.style.width=W+'px';stage.style.height=H+'px';
const cl=(x,a=0,b=1)=>Math.max(a,Math.min(b,x)),mix=(a,b,t)=>a+(b-a)*t;
const out=(x,p=3)=>1-Math.pow(1-cl(x),p),inn=(x,p=3)=>Math.pow(cl(x),p),io=(x,p=3)=>{x=cl(x);return x<.5?.5*Math.pow(2*x,p):1-.5*Math.pow(2-2*x,p);};
const seg=(f,a,b)=>cl((f-a)/(b-a)),key=(f,k,e)=>{// suite de poses [image, valeur, courbe]
  if(f<=k[0][0])return k[0][1];for(let i=1;i<k.length;i++)if(f<k[i][0]){const u=(k[i][2]||e||io)((f-k[i-1][0])/(k[i][0]-k[i-1][0]));return Array.isArray(k[i][1])?k[i][1].map((v,j)=>mix(k[i-1][1][j],v,u)):mix(k[i-1][1],k[i][1],u);}return k[k.length-1][1];};
const hex=h=>[1,3,5].map(i=>parseInt(h.slice(i,i+2),16)),col=(a,b,t)=>'rgb('+hex(a).map((v,i)=>Math.round(mix(v,hex(b)[i],t)))+')';
const C={new:'#2d3a8c',kitchen:'#cf3329',ready:'#ffc21a',served:'#13774c',ink:'#161a33',mist:'#f2f4f9'};const ST=['new','kitchen','ready','served'];
const rnd=s=>{let x=Math.sin(s*127.1+311.7)*43758.5453;return x-Math.floor(x);};
const show=(e,b)=>{e.style.visibility=b?'visible':'hidden';};
const money=n=>String(Math.round(n)).replace(/\B(?=(\d{3})+$)/g,'\u00a0')+'\u00a0FCFA';
const FS=V?80:80,LX=V?72:124,LY=V?H-400:H-86,G={size:V?96:100,y:V?LY:H/2+36,color:'#161a33'}; // le texte se lit toujours au même endroit
function line(parent,text,o={}){const e=$('<div class=line>'+text.split(' ').map(w=>'<span>'+w+'</span>').join('<span> </span>')+'</div>',parent);e.style.cssText+=`left:${o.x??LX}px;top:${(o.y??LY)-(o.size||FS)*.8}px;font-size:${o.size||FS}px;color:${o.color||'#fff'};${o.css||''}`;
  const s=[...e.children].filter((_,i)=>i%2===0);return (f,a,z)=>{show(e,f>=a&&f<z);if(f<a||f>=z)return;if(V&&!e.ok){e.ok=1;const w=e.offsetWidth,m=W-LX-120;if(w>m)e.style.fontSize=parseFloat(e.style.fontSize)*m/w+'px';}s.forEach((w,i)=>{const u=out((f-a-i*1.6)/9,3.4);w.style.opacity=u;w.style.transform=`translateX(${(1-u)*46}px)`;w.style.filter=u<.98?`blur(${(1-u)*7}px)`:'none';});const q=seg(f,z-5,z);e.style.opacity=o.hold?1:1-q;e.style.transform=o.hold?'none':`translateX(${-26*q*q}px)`;};}
const shadowCss=k=>window.CSS_[k].replace(/:root/g,':host').replace(/(^|\n)html \{[^}]*\}/g,'').replace(/(^|\n)body \{/g,'$1.corps {').replace(/@font-face \{[^}]*\}/,'')+'*{animation:none!important;transition:none!important}:host{display:block}.corps{position:relative;width:100%;height:100%;border-radius:inherit}.basket{position:absolute!important}';
function ui(parent,css,html,w,h){const e=$(`<div class=ecran style="width:${w}px;height:${h}px"></div>`,parent),r=e.attachShadow({mode:'open'});r.innerHTML='<style>'+shadowCss(css)+'</style><div class="corps '+((html.match(/<body class="([^"]*)"/)||[])[1]||'')+'">'+html.replace(/<\/?body[^>]*>/g,'')+'</div>';return{e,r,q:s=>r.querySelector(s),a:s=>[...r.querySelectorAll(s)]};}
const img=(src,p,css='')=>{const i=new Image();i.src=src;i.style.cssText='position:absolute;left:0;top:0;'+css;p.appendChild(i);return i;};
const scenes=[];const scene=(a,z,bg,build)=>{const e=$('<div class=scene></div>');if(bg)e.style.background=bg;scenes.push({a,z,e,run:build(e)});};
const flood=(el,box,c,u,r=20)=>{const k=io(u,2.4),L=mix(box.left,-60,k),T=mix(box.top,-60,k),R=mix(box.right,W+60,k),B=mix(box.bottom,H+60,k);el.style.cssText+=`visibility:${u>0?'visible':'hidden'};left:${L}px;top:${T}px;width:${R-L}px;height:${B-T}px;background:${c};border-radius:${mix(r,0,k)}px`;};
const tag=(parent)=>{const d=$('<div class=line style="visibility:hidden"></div>',parent);return(btn,v,s)=>{const o=1-cl(v/.42);if(v<=0||o<=0){d.style.visibility='hidden';return;}const c=getComputedStyle(btn),b=btn.getBoundingClientRect();d.textContent=btn.textContent;d.style.cssText=`visibility:visible;font-size:${parseFloat(c.fontSize)*s}px;font-weight:${c.fontWeight};font-stretch:${c.fontStretch};letter-spacing:${c.letterSpacing};color:${c.color};opacity:${o};left:${(b.left+b.right)/2}px;top:${(b.top+b.bottom)/2}px;transform:translate(-50%,-50%)`;};};
// en vertical, l'écran se fond dans la couleur de la scène pour laisser la place au texte
const voile=(parent,c)=>{const d=$('<div class=abs></div>',parent);d.style.cssText=`left:0;top:${H-660}px;width:${W}px;height:660px;background:linear-gradient(${c}00,${c} 26%)`;return o=>{d.style.opacity=V?o:0;};};
const rect=e=>{const b=e.getBoundingClientRect();return{left:b.left,top:b.top,right:b.right,bottom:b.bottom};};

/* ---------- plans filmés en 3D ---------- */
let plateImg=null;const plates=[];
function filmed(a,z,name,build){scene(a,z,'#000',e=>{const i=new Image();i.className='plate';e.appendChild(i);const extra=build?build(e):()=>{};return f=>{const n=Math.floor(f+1e-6)-a,src='../'+(V?'pv':'p')+'/'+name+String(n).padStart(4,'0')+'.jpg';if(i.dataset.s!==src){i.dataset.s=src;i.src=src;plateImg=i;}extra(f);};});}
const shade='text-shadow:0 2px 30px rgba(5,6,16,.55),0 0 90px rgba(5,6,16,.5);';
filmed(0,138,'A',e=>{const l=line(e,'Ce soir, la table 5 a faim.',{css:shade});return f=>l(f,34,130);});
filmed(138,277,'B',e=>{const l=line(e,'Elle scanne.',{css:shade});return f=>l(f,158,246);});

/* ---------- le QR code éclate et laisse place au nom ---------- */
scene(277,329,'#ece8e1',e=>{
  const n=QR.n,cells=[];for(let y=0;y<n;y++)for(let x=0;x<n;x++)if(QR.m[y][x]){const s=y*n+x;cells.push({x:x-n/2+.5,y:y-n/2+.5,k:.62+rnd(s)*1.5,c:ST[Math.floor(rnd(s+.5)*4)],r:rnd(s+.2)});}
  const name=$('<div class=line style="left:0;width:100%;text-align:center;font-weight:820;font-stretch:116%;letter-spacing:-.03em">Nasir Resto</div>',e),sub=$('<div class=line style="left:0;width:100%;text-align:center;font-weight:560">La commande à table, en direct</div>',e);
  const fs=V?138:196,ss=V?50:58;name.style.fontSize=fs+'px';name.style.top=H/2-fs*.72+'px';sub.style.fontSize=ss+'px';sub.style.top=H/2+fs*.42+'px';
  const cv=$('<canvas></canvas>',e);cv.width=W;cv.height=H;const g=cv.getContext('2d');
  return f=>{const t=f-277;e.style.background=col('#ece8e1','#ffffff',out(t/10));
    const zi=out((t+3)/16,3),bye=inn(seg(f,319,329),3.4);const s=mix(.62,1,zi)*(1+.0006*t);
    for(const [d,i] of [[name,0],[sub,1]]){const u=i?out((t-9)/9):cl((t+1)/5);d.style.opacity=u*(1-.0*bye);d.style.transform=`translateX(${-W*.62*bye}px) scale(${s})`;d.style.transformOrigin='50% '+(i?-fs*.4:fs*.72)+'px';d.style.filter=`blur(${(1-zi)*16+(i?(1-u)*8:0)}px)`;}
    g.clearRect(0,0,W,H);const w0=V?1113:1330;// largeur du QR à la coupe
    cells.map(c=>{const z=Math.exp(-.150*c.k*Math.max(0,t)*(1+.05*t));return{c,z};}).sort((a,b)=>b.z-a.z).forEach(({c,z})=>{if(z<.02)return;const u=w0/n/z,sp=1+.16*Math.max(0,t)*(.5+c.r),x=W/2+c.x*u*sp,y=H/2+c.y*u*sp;if(Math.abs(x-W/2)>W/2+u||Math.abs(y-H/2)>H/2+u)return;const q=u*Math.max(.2,1-t*.035);g.globalAlpha=cl((z-.02)/.05);g.fillStyle=col('#0d1024',C[c.c],cl((t-1)/7));g.fillRect(x-q/2,y-q/2,q+.6,q+.6);});g.globalAlpha=1;
  };});

/* ---------- le téléphone : choisir puis commander ---------- */
function phone(parent){const p=$('<div class=p3 style="width:390px;height:844px"></div>',parent);
  $('<div class=abs style="left:-11px;top:-11px;width:412px;height:866px;border-radius:58px;background:#0b0d18;box-shadow:0 0 0 2px #3a3f57,0 0 0 3px #11131f,26px 60px 110px rgba(22,26,51,.34),8px 18px 34px rgba(22,26,51,.24)"></div>',p);return p;}
scene(329,484,C.mist,e=>{
  const persp=$('<div class=persp></div>',e);persp.style.perspective='2600px';persp.style.perspectiveOrigin='50% 50%';const p=phone(persp);
  const m=ui(p,'client',UI.menu0,390,844);m.e.style.borderRadius='47px';
  const dish=n=>m.a('.dish').find(d=>d.textContent.includes(n)),yassa=dish('Yassa'),dibi=dish('Dibi');
  const basket=m.q('.basket');basket.classList.add('on');const bn=m.q('#basket-n'),bs=m.q('#basket-sum'),bb=m.q('#open-basket');
  const veil=$('<div class=abs style="width:390px;height:844px;background:#161a33;border-radius:47px"></div>',p);
  const sheetHtml=UI.panier.slice(UI.panier.indexOf('<dialog'),UI.panier.indexOf('</dialog>')).replace(/<dialog[^>]*>/,'<div class="feuille">')+'</div>';
  const sh=ui(p,'client',sheetHtml,390,692);sh.e.style.cssText+='border-radius:18px 18px 47px 47px;top:152px;left:0';const si=sh.a('input');si[0].value='Sans piment';si[1].value='Aïssatou';const send=sh.q('#send');
  const touch=$('<div class=touch></div>',p),voi=voile(e,C.mist),fl=$('<div class=flood></div>',e);
  const big=$('<div class=line style="font-weight:850;font-stretch:116%;letter-spacing:-.03em;color:#fff">Reçue</div>',e);big.style.fontSize=(V?230:300)+'px';big.style.left=(V?LX-8:LX-14)+'px';big.style.top=H/2-(V?230:300)*.55+'px';
  const l1=line(e,'Elle choisit.',G),l2=line(e,'Elle commande.',G);
  const setQty=(d,n,open)=>{const q=d.querySelector('.qty');q.dataset.n=n;const a=q.querySelector('.less'),o=q.querySelector('output');if(open>0){a.style.display='block';o.style.display='block';a.style.width=44*open+'px';a.style.opacity=o.style.opacity=open;o.style.minWidth=o.style.width=24*open+'px';a.style.overflow=o.style.overflow='hidden';}else{a.style.display=o.style.display='none';}o.textContent=n;};
  const T1=346,T2=363,T3=398,T4=415,T5=450,tg=tag(e);
  return f=>{
    // caméra : le haut du menu, puis descente vers les plats, puis recul quand la feuille monte
    voi(1-io(seg(f,415,428),2));const S0=2.15,S1=V?1.54:1.30;const s=key(f,[[329,S0*.97],[T4-1,S0*1.0,x=>x],[432,S1,x=>io(x,2.6)],[484,S1*1.03,x=>x]]);
    const uiY=key(f,V?[[329,230],[340,292,x=>out(x,2)],[T2+3,400],[T3-6,566],[T4-2,580],[432,470,x=>io(x,2.6)],[484,470]]:[[329,250],[340,318,x=>out(x,2)],[T2+3,430],[T3-6,592],[T4-2,606],[432,438,x=>io(x,2.6)],[484,438]]);// point de l'écran au centre
    const ry=key(f,[[329,-27],[352,-13,x=>out(x,3)],[T4,-9],[434,-4],[484,-3]]),rx=key(f,[[329,7],[352,4,x=>out(x,3)],[434,2]]);
    const enter=1-out((f-329+4)/17,4);const cx=(V?W/2:1300)+enter*W*.85,cy=V?H*.415:H/2;
    p.style.transform=`translate3d(${cx-195}px,${cy-422}px,0) rotateX(${rx}deg) rotateY(${ry}deg) rotateZ(${ry*-.06}deg) scale(${s}) translateY(${(422-uiY)}px)`;
    // gestes
    const n1=f>=T2?2:f>=T1?1:0,n2=f>=T3?1:0;setQty(yassa,n1,out((f-T1)/6));setQty(dibi,n2,out((f-T3)/6));
    const pr=(t,d=9)=>f>=t-2&&f<t+d?1-.10*Math.sin(Math.PI*cl((f-t+2)/(d+2))):1;yassa.querySelector('.qty').style.transform=`scale(${Math.min(pr(T1),pr(T2))})`;dibi.querySelector('.qty').style.transform=`scale(${pr(T3)})`;yassa.querySelector('.qty').style.transformOrigin=dibi.querySelector('.qty').style.transformOrigin='100% 50%';
    basket.style.transform=`translateY(${110*(1-out((f-T1)/11))}%)`;bn.textContent=n1+n2;bs.textContent=money(key(f,[[T1,0],[T1+5,3000],[T2,3000],[T2+5,6000],[T3,6000],[T3+7,10500]],x=>out(x,2)));bb.style.transform=`scale(${pr(T4)})`;
    bn.style.transform=`scale(${1+.35*Math.max(...[T1,T2,T3].map(t=>f>=t&&f<t+9?Math.sin(Math.PI*(f-t)/9):0))})`;
    const up=out((f-T4)/13,3.6);veil.style.opacity=.6*up;show(veil,up>0&&f<484);sh.e.style.transform=`translateY(${(1-up)*700}px)`;sh.e.style.clipPath='inset(0 round 18px 18px 47px 47px)';m.e.style.visibility='inherit';show(sh.e,up>0&&f<484);if(f>=484||f<329){show(sh.e,false);}
    // le doigt
    const pos=key(f,[[334,[470,640]],[T1-1,[352,413],x=>out(x,2.4)],[T2+4,[352,413]],[T3-4,[352,668],x=>io(x,2.4)],[T3+3,[352,668]],[T4-2,[200,802],x=>io(x,2.2)],[T4+4,[200,802]],[T5-6,[215,751],x=>io(x,2.2)],[T5+20,[215,751]]]);const tp=Math.max(...[T1,T2,T3,T4,T5].map(t=>f>=t-4&&f<t+6?Math.sin(Math.PI*(f-t+4)/10):0));
    touch.style.left=pos[0]+'px';touch.style.top=pos[1]+'px';touch.style.transform=`scale(${1.12-.30*tp})`;touch.style.opacity=out((f-334)/6)*(1-out((f-T5-2)/4));
    // l'envoi : le bouton bleu grandit jusqu'à remplir l'image
    send.style.transform=`scale(${1-.06*Math.sin(Math.PI*cl((f-T5+3)/7))})`;const u=(f-T5-1)/11;if(u>0)flood(fl,rect(send),C.new,u,22);else fl.style.visibility='hidden';tg(send,u,s);
    const w=out((f-T5-7)/9,3.2);show(big,f>=T5+7&&f<484);big.style.opacity=w;big.style.transform=`translateX(${(1-w)*160}px)`;
    l1(f,333,413);l2(f,418,T5+4);
  };});

/* ---------- le tableau du gérant ---------- */
const board=UI.tableau;
function buildBoard(persp){const p=$('<div class=p3 style="width:1366px;height:854px"></div>',persp);$('<div class=abs style="left:-20px;top:-20px;width:1406px;height:894px;border-radius:44px;background:#0b0d18;box-shadow:0 0 0 2px #3a3f57,30px 70px 130px rgba(22,26,51,.32)"></div>',p);
  const b=ui(p,'espace',board,1366,854);b.e.style.borderRadius='25px';b.p=p;const cols=b.a('.col'),lists=cols.map(c=>c.querySelector('.tickets')),nums=cols.map(c=>c.querySelector('h2 .num'));
  const t5=b.a('.ticket').find(t=>/Table 5/.test(t.textContent));b.a('.ticket').filter(t=>/Table [23]</.test(t.innerHTML)).forEach(t=>t.remove());b.a('.age').find(a=>t5.contains(a)).textContent='0 min';const go=t5.querySelector('.go');
  const age=t5.querySelector('.age'),foot=t5.querySelector('footer .danger');
  const base=[0,1,1,1],lab=['Envoyer en cuisine','Commande prête','Servie à table'],ages=['0 min','14 min','16 min'];
  b.set=(k,there)=>{const L=lists[k];if(t5.parentNode!==L||L.firstChild!==t5)L.insertBefore(t5,L.firstChild);go.textContent=lab[k];go.style.setProperty('--to','var(--'+ST[k+1]+')');go.style.setProperty('--on-to','var(--on-'+ST[k+1]+')');age.textContent=ages[k];foot.textContent=k?'Annuler':'Refuser';nums.forEach((n,i)=>n.textContent=base[i]+(i===k&&there?1:0));b.q('#nav-new').textContent=k===0&&there?1:0;b.q('#nav-new').hidden=!(k===0&&there);b.q('#nav-kitchen').textContent=k===1?2:1;};
  b.t5=t5;b.go=go;b.h=cols.map(c=>c.querySelector('h2'));b.cols=cols;return b;}
// centre d'un élément dans le repère du tableau
const local=(b,el)=>{let x=0,y=0,n=el;while(n&&n!==b.e){x+=n.offsetLeft;y+=n.offsetTop;n=n.offsetParent;if(!n)break;}return[x+el.offsetWidth/2,y+el.offsetHeight/2];};
scene(484,571,C.new,e=>{const persp=$('<div class=persp></div>',e);persp.style.perspective='2800px';const b=buildBoard(persp),voi=voile(e,C.new),fr=$('<div class=flood></div>',e),touch=$('<div class=touch style="width:84px;height:84px;margin:-42px 0 0 -42px"></div>',e);
  const word=$('<div class=line style="font-weight:850;font-stretch:116%;letter-spacing:-.03em;color:#fff">Reçue</div>',e);word.style.cssText+=`font-size:${V?230:300}px;left:${V?LX-8:LX-14}px;top:${H/2-(V?230:300)*.55}px`;
  const l=line(e,'Vous recevez.',{...G,color:'#fff'});const L0=502,PR=561,tg=tag(e);
  return f=>{const there=f>=L0;b.set(0,there);b.t5.style.visibility=there?'inherit':'hidden';
    const [gx,gy]=local(b,b.go),z=io(seg(f,533,556),3.2);voi(1-io(seg(f,533,544),2));const s0=V?2.05:1.42,s1=V?3.2:4.3;const s=Math.exp(mix(Math.log(s0),Math.log(s1),z))*(1+.00*f);
    const cx=mix(V?-0:0,0,z);const fx=mix(V?338:0,gx,z),fy=mix(V?205:300,gy-(V?0:28),z),sx=mix(V?W/2:0,W/2,z),sy=mix(V?H*.33:470,V?H*.45:H/2,z);
    const X=V?sx-fx*s:mix(800,W/2-gx*s1,z)+(z>0&&z<1?0:0),Y=sy-fy*s;const en=1-out((f-484+3)/19,3.4),BX=V?96:944,Xs=(z<=0?BX:mix(BX+gx*s0,W/2,z)-gx*s)+en*W*(V?1.1:.72);
    persp.style.perspective=z>=1?'none':'2800px';b.p.style.transformOrigin='0 0';b.p.style.transform=z>=1?`translate(${Xs}px,${Y}px) scale(${s})`:`translate3d(${Xs}px,${Y}px,0) rotateX(${mix(5,0,z)}deg) rotateY(${mix(V?0:-9,0,z)}deg) scale(${s})`;
    const d=out((f-L0)/9,3.4);b.t5.style.transform=there?`translateY(${-120*(1-d)}px) scale(${1+.05*(1-d)})`:'none';b.t5.style.background=there?col('#aab4f0','#ffffff',out((f-L0-3)/16,2)):'#fff';b.t5.style.boxShadow=there?`0 ${26*(1-d)+2}px ${50*(1-d)+4}px rgba(22,26,51,${.30*(1-d)+.05})`:'none';b.h[0].style.transform=`scale(${1+.045*(f>=L0&&f<L0+9?Math.sin(Math.PI*(f-L0)/9):0)})`;
    const wo=inn((f-484+4)/13,2.2);show(word,wo<1&&f>=484);word.style.transform=`translateX(${-W*.95*wo}px)`;
    b.go.style.transform=`scale(${1-.05*Math.sin(Math.PI*cl((f-PR+3)/7))})`;const v=(f-PR-1)/8;if(v>0)flood(fr,rect(b.go),C.kitchen,v,40);else fr.style.visibility='hidden';tg(b.go,v,s);
    const tu=out((f-548)/9,2.6);touch.style.opacity=f<548?0:tu*(1-seg(f,PR+2,PR+5));touch.style.left=mix(W*.78,W*.60,tu)+'px';touch.style.top=mix(H*1.05,(V?H*.45:H*.55),tu)+'px';touch.style.transform=`scale(${1.7-.45*Math.sin(Math.PI*cl((f-PR+4)/9))})`;
    l(f,495,541);
  };});
function press(a,z,k,c){scene(a,z,C.mist,e=>{const persp=$('<div class=persp></div>',e),b=buildBoard(persp),fl=$('<div class=flood></div>',e),touch=$('<div class=touch style="width:84px;height:84px;margin:-42px 0 0 -42px"></div>',e);const PR=a+8,tg=tag(e);
  return f=>{b.set(k,true);const [gx,gy]=local(b,b.go),s=V?3.2:4.3,en=1-out((f-a+3)/11,3.6);b.p.style.transformOrigin='0 0';b.p.style.transform=`translate(${W/2-gx*s+en*W*.75}px,${(V?H*.45:H/2)-(gy-(V?0:28))*s}px) scale(${s})`;
    b.go.style.transform=`scale(${1-.05*Math.sin(Math.PI*cl((f-PR+3)/7))})`;const v=(f-PR-1)/(z-PR-2);if(v>0)flood(fl,rect(b.go),c,v,40);else fl.style.visibility='hidden';tg(b.go,v,s);
    const tu=out((f-a-1)/6,2.6);touch.style.opacity=tu*(1-seg(f,PR+2,PR+5));touch.style.left=mix(W*.80,W*.60,tu)+'px';touch.style.top=(V?H*.45:H*.55)+'px';touch.style.transform=`scale(${1.7-.45*Math.sin(Math.PI*cl((f-PR+4)/9))})`;};});}
filmed(571,623,'CK',e=>{const l=line(e,'Elle suit tout,',{css:shade,hold:1});return f=>l(f,580,623);});
press(623,640,1,C.ready);
filmed(640,692,'CR',e=>{const l=line(e,'en direct.',{css:shade,hold:1});return f=>l(f,646,692);});
press(692,710,2,C.served);
filmed(710,848,'CS');

/* ---------- payer ---------- */
scene(848,969,'#0b0d1c',e=>{const bg=new Image();bg.className='plate';e.appendChild(bg);const persp=$('<div class=persp></div>',e);persp.style.perspective='2400px';const p=$('<div class=p3 style="width:358px;height:400px"></div>',persp);
  const a=UI.payer,i=a.indexOf('<section class="block" id="pay">'),h=a.slice(i,a.indexOf('</section>',i)+10).replace(' (Free Money)','');const c=ui(p,'client',h,358,400);c.e.style.cssText+='background:none;overflow:visible';c.q('.corps').style.background='none';const blk=c.q('.block');blk.style.overflow='hidden';const rows=c.a('.pay-list button');
  const a2=UI.paye,i2=a2.indexOf('<section class="block" id="pay">'),d=ui(p,'client',a2.slice(i2,a2.indexOf('</section>',i2)+10),358,120);d.e.style.cssText+='background:none;overflow:visible;top:120px';d.q('.corps').style.background='none';const tick=d.q('svg path'),disc=d.q('svg circle');tick.setAttribute('pathLength','1');tick.style.strokeDasharray='1 1';
  const touch=$('<div class=touch style="background:rgba(22,26,51,.18)"></div>',p);const l=line(e,'Elle paie comme elle veut.',{css:shade});const PR=916,DN=934;
  return f=>{const nb=Math.min(11,Math.floor(f-848+1e-6)),sb='../'+(V?'pv':'p')+'/fond'+String(nb).padStart(2,'0')+'.jpg';if(bg.dataset.s!==sb){bg.dataset.s=sb;bg.src=sb;plateImg=bg;}bg.style.transform=`scale(${1+.0005*(f-848)})`;const en=out((f-852)/20,3.6),k=io(seg(f,PR+3,DN),2.6),s=V?2.35:2.05;
    p.style.transform=`translate3d(${(V?W/2:1290)-179+(1-en)*W*.42}px,${(V?H*.40:H*.42)-(200)}px,0) rotateX(${mix(16,3,en)}deg) rotateY(${mix(-26,V?-4:-10,en)+.03*(f-880)}deg) translateY(${(1-en)*90+(V?0:70)*k}px) scale(${s*mix(1,V?1:1.34,io(seg(f,DN-7,DN+9),2.4))})`;
    c.e.style.opacity=f<852||f>=DN+2?0:cl((f-852)/3);const inner=1-seg(f,DN-8,DN-3);c.a('h2,.hint').forEach(x=>x.style.opacity=1-seg(f,PR+2,PR+8));blk.style.boxShadow='0 30px 70px rgba(4,5,14,.5)';
    blk.style.clipPath=k>0?`inset(${(155-34)*k}px 0 ${(blk.offsetHeight-155-34)*k}px 0 round 14px)`:'none';
    rows.forEach((r,j)=>{const t0=[865,871,877,883][j],u=out((f-t0)/11,3.2);r.style.opacity=u*(j?1-seg(f,PR+2,PR+8):inner);r.style.transform=`translate(${(1-u)*70}px,${j?0:k*(155-r.offsetTop-r.offsetHeight/2)}px)`;const on=!j&&f>=PR-2;r.style.boxShadow=on?'inset 0 0 0 3px #161a33':'';if(!j)r.style.transform+=` scale(${1-.04*Math.sin(Math.PI*cl((f-PR+3)/8))})`;});
    const q=out((f-DN+3)/11,3.4);show(d.e,f>=DN-3&&f<969);d.q('.paid p').style.opacity=out((f-DN)/7);d.q('.paid p').style.transform=`translateX(${18*(1-out((f-DN)/9))}px)`;d.e.style.opacity=seg(f,DN-3,DN);d.e.style.transform=`scale(${mix(1,1.12,q)})`;d.e.style.transformOrigin='50% 35px';d.q('.block').style.boxShadow='0 30px 70px rgba(4,5,14,.5)';disc.setAttribute('r',16*out((f-DN)/8,3));tick.style.opacity=f>DN+5?1:0;tick.style.strokeDashoffset=1-out((f-DN-4)/8,2.4);
    const tu=out((f-898)/14,2.6);touch.style.opacity=f<898?0:tu*(1-seg(f,PR+3,PR+8));touch.style.left=mix(330,250,tu)+'px';touch.style.top=mix(330,109,tu)+'px';touch.style.transform=`scale(${1-.25*Math.sin(Math.PI*cl((f-PR+4)/9))})`;
    l(f,862,950);
  };});
filmed(969,1108,'D',e=>{ // en vertical, une lampe passe derrière la phrase : un voile doux garde le blanc lisible
  const v=$('<div class=abs></div>',e);v.style.cssText=`left:0;top:${LY-330}px;width:${W}px;height:560px;background:linear-gradient(#0b0d1800,#0b0d18a6 38%,#0b0d18a6 66%,#0b0d1800)`;
  const l=line(e,'Et toute la salle avec elle.',{css:shade});return f=>{v.style.opacity=V?Math.min(io(seg(f,1006,1022),2),1-io(seg(f,1052,1066),2)):0;l(f,976,1062);};});

/* ---------- les tables deviennent un QR code ---------- */
const tableColor=(()=>{const K=window.TABLES;return(ix,iy)=>K[ix+','+iy]||ST[Math.floor(rnd(ix*3.1+iy*7.7+90)*4)];})();
const cardW=420,cardH=592,qrW=292,qrTop=191;
function card(parent,name){const d=$(`<div class=abs style="width:${cardW}px;height:${cardH}px;border-radius:16px;overflow:hidden;background:#fff;text-align:center;color:${C.ink};box-shadow:0 24px 60px rgba(22,26,51,.16),0 3px 10px rgba(22,26,51,.10)"><div style="height:84px;display:grid;place-items:center;background:#2d3a8c;color:#fff;font-weight:700;font-size:24px">Chez Awa</div><div style="padding-top:20px;font-size:52px;font-weight:850;font-stretch:118%;line-height:1">${name}</div><svg class=q viewBox="0 0 ${QR.n} ${QR.n}" shape-rendering="crispEdges" style="position:absolute;left:${(cardW-qrW)/2}px;top:${qrTop}px;width:${qrW}px"></svg><div style="position:absolute;left:0;right:0;bottom:24px;font-size:15.5px;line-height:1.35"><b style="display:block;font-size:22px;font-weight:750">Scannez pour commander</b>Suivez votre plat et payez depuis votre téléphone.</div></div>`,parent);return d;}
const qrPath=(seed)=>{let d='';for(let y=0;y<QR.n;y++)for(let x=0;x<QR.n;x++){const fixed=(x<8&&y<8)||(x>=QR.n-8&&y<8)||(x<8&&y>=QR.n-8)||x===6||y===6||(x>=16&&x<=20&&y>=16&&y<=20);const on=seed&&!fixed?rnd(seed*97+y*31+x)>.5:QR.m[y][x];if(on)d+=`M${x} ${y}h1v1h-1z`;}return`<path fill="#0d1024" d="${d}"/>`;};
scene(1108,1160,'#0b0a10',e=>{const open=$('<div class=abs></div>',e);open.style.background=C.mist;
  const row=$('<div class=abs></div>',e),S=V?1.62:1.30,gap=cardW*S+(V?60:64);const cards=['Table 5','Table 6','Table 7','Table 8','Table 9'].map((n,i)=>{const c=card(row,n);c.style.transformOrigin='0 0';if(i)c.querySelector('.q').innerHTML=qrPath(i);return c;});
  const cv=$('<canvas></canvas>',e);cv.width=W;cv.height=H;const g=cv.getContext('2d');const l=line(e,'Un QR code par table.',{color:C.ink,size:100,y:V?LY:H-104});
  const n=QR.n,K=V?H/12.0:1920*35/36/12.2,PXM=V?145.16:window.PXM,pitch=1.62*PXM,size=.784*PXM;const mods=[];for(let y=0;y<n;y++)for(let x=0;x<n;x++)if(QR.m[y][x])mods.push({x,y,mx:x-(n-1)/2,my:y-(n-1)/2});
  // chaque carré part d'une table et rejoint sa place dans le code
  mods.sort((a,b)=>Math.hypot(a.mx,a.my)-Math.hypot(b.mx,b.my));const spots=[];for(let iy=-12;iy<=12;iy++)for(let ix=-12;ix<=12;ix++)spots.push({ix,iy,d:Math.hypot(ix,iy*1.0)});spots.sort((a,b)=>a.d-b.d);
  const used=new Set();mods.forEach(m=>{let best=null,bd=1e9;for(const s of spots){const k=s.ix+','+s.iy;if(used.has(k))continue;const d=Math.hypot(s.ix-m.mx,s.iy-m.my);if(d<bd){bd=d;best=s;}}used.add(best.ix+','+best.iy);m.s=best;});
  const extra=spots.filter(s=>!used.has(s.ix+','+s.iy)&&Math.abs(s.ix)<5&&Math.abs(s.iy)<(V?9:4));
  return f=>{const t=f-1108,u=io((t+1.5)/16,2.6),q=qrW*S/n;const cx=V?W/2:W/2,cy=V?H*.42:H*.47;const ok=io((t-1)/11,2.4)*Math.max(W,H)*1.02;open.style.cssText+=`left:${W/2-ok/2}px;top:${H/2-ok/2}px;width:${ok}px;height:${ok}px`;
    // la rangée de cartes glisse vers la gauche
    const go=io((t-17)/17,2.6),bye=inn(seg(f,1151,1160),3),rowX=cx-cardW*S/2-go*(V?gap*1:gap*1.0)-bye*W*.9-Math.max(0,t-34)*2.2,cy0=cy-(qrTop+qrW/2)*S+ (V?0:0);
    cards.forEach((c,i)=>{const pop=out((t-6)/10,3);c.style.opacity=i?1:cl((t-6)/3);const k=i?1:mix(.55,1,pop);c.style.transform=`translate(${rowX+i*gap+(1-k)*cardW*S/2}px,${cy0+(1-k)*(qrTop+qrW/2)*S}px) scale(${S*k})`;show(c,f>=1108&&f<1160&&(i===0||t>=10));});
    g.clearRect(0,0,W,H);const X0=rowX+cardW*S/2;
    const sq=(x,y,s,c)=>{g.fillStyle=c;g.fillRect(x-s/2,y-s/2,s,s);};
    if(u<1)extra.forEach(s=>{const k=1-out(t/8,2);if(k>0)sq(W/2+s.ix*pitch*(1-.25*u),H/2+s.iy*pitch*(1-.25*u),size*k,C[tableColor(s.ix,-s.iy)]);});
    mods.forEach(m=>{const dl=.0;const x0=W/2+m.s.ix*pitch,y0=H/2+m.s.iy*pitch,x1=X0+m.mx*q,y1=cy+m.my*q;sq(mix(x0,x1,u),mix(y0,y1,u),mix(size,q+.8,u),col(C[tableColor(m.s.ix,-m.s.iy)],'#0d1024',io((t-8)/12,2)));});
    l(f,1118,1158);
  };});

/* ---------- vos plats, vos prix, vous gérez tout ---------- */
scene(1160,1246,C.new,e=>{const persp=$('<div class=persp></div>',e);const w=$('<div class=p3></div>',persp);w.style.transformOrigin='0 0';const TW=V?700:1366,TH=V?1010:854,voisins=$('<div class=abs></div>',w); // tablettes debout en vertical
  const frame=(x,y)=>$(`<div class=abs style="left:${x-20}px;top:${y-20}px;width:${TW+40}px;height:${TH+40}px;border-radius:44px;background:#0b0d18;box-shadow:0 0 0 3px #3a3f57,30px 60px 120px rgba(22,26,51,.26)"></div>`,voisins);
  const GX=TW+120,GY=TH+120;const own=$(`<div class=abs style="left:-20px;top:-20px;width:${TW+40}px;height:${TH+40}px;border-radius:44px;border:20px solid #0b0d18"></div>`,w);const pos=[[0,0],[GX,0],[0,GY],[GX,GY],[-GX,0],[-GX,GY],...(V?[[0,-GY],[GX,-GY],[-GX,-GY],[0,2*GY],[GX,2*GY],[-GX,2*GY]]:[])];pos.slice(1).forEach(p=>frame(...p));
  const b=ui(w,'espace',UI['gerant-menu'],TW,TH);b.e.style.borderRadius='25px';
  [['tableau',1],['gerant-caisse',2],['gerant-tables',3],['gerant-tables',4],['tableau',5],...(V?[['gerant-tables',6],['gerant-caisse',7],['tableau',8],['tableau',9],['gerant-tables',10],['gerant-caisse',11]]:[])].forEach(([n,i])=>img('../ui/'+n+'.png',voisins,`left:${pos[i][0]}px;top:${pos[i][1]}px;width:${TW}px;height:${TH}px;border-radius:25px;object-fit:cover;object-position:0 0`));
  const rows=b.a('.dish-row'),r=n=>rows.find(x=>x.textContent.includes(n));b.a('.pic').forEach(x=>x.style.visibility='hidden');const mafe=r('Mafé'),yassa=r('Yassa'),sw=mafe.querySelector('.switch'),knob=mafe.querySelector('.switch i'),st=mafe.querySelector('.switch span'),pr=yassa.querySelector('.num'),ys=yassa.querySelector('strong');
  const touch=$('<div class=touch style="width:84px;height:84px;margin:-42px 0 0 -42px"></div>',e),l1=line(e,'Vos plats.',{color:'#fff',size:100,y:V?LY:H-104}),l2=line(e,'Vos prix.',{color:'#fff',size:100,y:V?LY:H-104}),veil=$('<div class=abs style="inset:0;background:#2d3a8c"></div>',e),l3=line(e,'Vous gérez tout.',{color:'#fff',size:V?118:168,y:H/2+(V?40:58),css:'font-weight:760;font-stretch:114%;letter-spacing:-.025em;'});const white=$('<div class=abs style="inset:0;background:#fff"></div>',e);
  const dig=document.createElement('style');dig.textContent='.roul{display:inline-block;height:1.5em;overflow:hidden;vertical-align:bottom}.roul i{display:block;font-style:normal;height:1.5em}.dish-row.off strong{color:#565b78}';b.r.appendChild(dig);
  pr.innerHTML='3\u00a0<span class=roul><i>000</i><i>500</i></span>\u00a0FCFA';const ro=b.a('.roul i');
  const TG=1176,PX=1196;
  return f=>{const off=f>=TG;const k=out((f-TG)/6,2.6);knob.style.background=col('#13774c','#8b90a8',k);sw.setAttribute('aria-checked','true');knob.style.setProperty('--x',k);sty.textContent=`.dish-row .sw5 i::after{transform:translateX(${18*(1-k)}px)!important}`;st.textContent=k>.4?'Épuisé':'Disponible';mafe.classList.toggle('off',k>.4);
    const ru=io((f-PX)/9,2.8);ro.forEach(i=>i.style.transform=`translateY(${-100*ru}%)`);pr.style.color=col('#565b78',C.new,out((f-PX+2)/6)*(1-.0));pr.style.fontWeight=650;
        const lc=(el)=>{let x=0,y=0,n=el;while(n&&n!==b.e){x+=n.offsetLeft;y+=n.offsetTop;n=n.offsetParent;}return[x+el.offsetWidth/2,y+el.offsetHeight/2];};
    const pan=mafe.closest('.panel'),pl=pan.offsetLeft,top=yassa.getBoundingClientRect?lc(yassa)[1]-yassa.offsetHeight/2:0,rh=yassa.offsetHeight,bot=top+rh*3;
    const op=io(seg(f,1206,1222),2.4);own.style.opacity=voisins.style.opacity=V?cl((f-1207)/5):f<1207?0:1;b.e.style.clipPath=`inset(${(1-op)*(top-3)}px ${(1-op)*(TW-pl-pan.offsetWidth)}px ${(1-op)*(TH-bot-3)}px ${(1-op)*pl}px round ${mix(9,25,op)}px)`;
    // cadrages : [x source, y source] vus au point [X, Y] de l'image
    const zA=V?2.2:1.85,zB=V?3.1:3.0,midA=(top+bot)/2;const A1=V?[pl,midA,60,H*.40]:[pl+pan.offsetWidth/2,midA,W/2,H*.40],B1=[pl,midA,V?72:124,V?H*.42:H*.40],C1=[TW/2,TH/2+GY/2,W/2,H*.46];
    const kf=(i)=>key(f,[[1160,A1[i]],[1184,A1[i]],[1195,B1[i],x=>io(x,3)],[1207,B1[i]],[1228,C1[i],x=>io(x,3.2)],[1246,C1[i]]]);
    const z=Math.exp(key(f,[[1160,Math.log(zA*.985)],[1184,Math.log(zA),x=>x],[1195,Math.log(zB),x=>io(x,3)],[1207,Math.log(zB*1.012),x=>x],[1228,Math.log(V?.50:.60),x=>io(x,3.2)],[1246,Math.log(V?.47:.572),x=>out(x,1.5)]]));
    const en=1-out((f-1160+3)/13,3.8),tl=io(seg(f,1207,1228),3);w.style.transform=`translate(${kf(2)-kf(0)*z+en*W*.8}px,${kf(3)-kf(1)*z}px) scale(${z})`;
    veil.style.opacity=.80*io(seg(f,1209,1221),2);
    persp.style.transform=`rotate(${-5*tl}deg)`;
    const tu=out((f-1165)/9,2.6),sb=rect(sw);touch.style.opacity=f<1165||f>1190?0:tu*(1-seg(f,TG+3,TG+8));touch.style.left=mix(W*.95,(sb.left+sb.right)/2-60,tu)+'px';touch.style.top=mix(H*.95,(sb.top+sb.bottom)/2,tu)+'px';touch.style.transform=`scale(${1.1-.3*Math.sin(Math.PI*cl((f-TG+4)/9))})`;
    white.style.opacity=.0;show(white,false);
    l1(f,1164,1186);l2(f,1190,1210);l3(f,1217,1246);
  };});
let sty;{const b=scenes[scenes.length-1].e.querySelector('.ecran').shadowRoot;sty=document.createElement('style');b.appendChild(sty);[...b.querySelectorAll('.dish-row')].find(x=>x.textContent.includes('Mafé')).querySelector('.switch').classList.add('sw5');}

/* ---------- fin ---------- */
scene(1246,1396,'#fff',e=>{
  const n=QR.n,cv=$('<canvas></canvas>',e);cv.width=W;cv.height=H;const g=cv.getContext('2d'),q=V?19:18,QX=V?W/2:166+n*q/2,QY=V?932:H/2-27;const cells=[];for(let y=0;y<n;y++)for(let x=0;x<n;x++)if(QR.m[y][x]){const s=y*n+x;cells.push({x:x-n/2,y:y-n/2,k:rnd(s+3),c:ST[Math.floor(rnd(s+.5)*4)]});}
  const tx=V?0:760,al=V?'width:100%;text-align:center;':'';const T=(txt,y,s,css)=>{const d=$(`<div class=line style="left:${tx}px;top:${y}px;font-size:${s}px;${al}${css}">${txt}</div>`,e);return d;};
  const name=T('Nasir Resto',V?412:262,V?140:158,'font-weight:820;font-stretch:116%;letter-spacing:-.03em;'+(V?'':'margin-left:-9px;')),sub=T('La commande à table, en direct',V?574:446,V?54:58,'font-weight:560;'),
  cta=T('Demandez votre démonstration',V?1290:0,V?52:40,'font-weight:640;'),tel=T('+221 77 592 43 33',V?1358:0,V?72:52,'font-weight:760;font-variant-numeric:tabular-nums;'),mail=T('partners@nasirconsulting.com',V?1452:0,V?42:32,'font-weight:480;color:#3f4566;'),site=T('nasirconsulting.com',V?932+25*19/2+24:H/2-27+n*q/2+30,V?40:33,'font-weight:640;'+(V?'':`left:${166}px;width:${n*q}px;text-align:center;`));
  const lg=img('../tex/logo.png',e,V?'width:290px;left:395px;top:214px':'width:262px;left:760px;top:636px');if(!V){cta.style.cssText+='left:1082px;top:628px';tel.style.cssText+='left:1080px;top:684px';mail.style.cssText+='left:1082px;top:754px';}
  return f=>{const t=f-1246;g.clearRect(0,0,W,H);
    cells.forEach(c=>{const u=out((t+3.2-c.k*4)/15,3.4),z=mix(.16+.25*c.k,1,u),u1=q/z,x=QX+(c.x*u1),y=QY+(c.y*u1);const cx=mix(W/2,QX,u)-QX,cy=mix(H/2,QY,u)-QY;g.fillStyle=col(C[c.c],'#161a33',io((t-7-c.k*5)/9,2));g.fillRect(x+cx,y+cy,u1+.5,u1+.5);});
    const a=(d,t0,dx=70)=>{const u=out((t-t0)/13,3.8);d.style.opacity=u;d.style.transform=`translateX(${(V?0:dx)*(1-u)}px) translateY(${V?26*(1-u):0}px)`;d.style.filter=u<.985?`blur(${8*(1-u)}px)`:'none';};
    a(name,1,130);a(sub,9);a(lg,20,50);a(cta,22,50);a(tel,25,50);a(mail,28,50);a(site,24,0);
  };});

window.seek=async t=>{const f=t*30+1e-4;plateImg=null;for(const s of scenes){const on=f>=s.a&&f<s.z;s.e.style.visibility=on?'visible':'hidden';s.e.style.display=on?'block':'none';if(on)s.run(f);}if(plateImg){await plateImg.decode().catch(()=>{throw new Error('image absente : '+plateImg.src);});}};
window.ready=Promise.all([document.fonts.load('640 40px Archivo'),document.fonts.ready,...[...document.images].filter(i=>i.src).map(i=>i.decode().catch(()=>{}))]);
window.CUTS=scenes.map(s=>[s.a,s.z]);
})();
