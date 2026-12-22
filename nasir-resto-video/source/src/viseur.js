// Images de l'écran du téléphone pendant la visée du QR code (plan B).
const {chromium}=require('playwright'),fs=require('fs');const F=process.argv[2],part=+process.argv[3]||0,parts=+process.argv[4]||1;
const html=`<!doctype html><meta charset=utf-8><link rel=stylesheet href="../src/base.css"><style>
html,body{margin:0;width:390px;height:844px;overflow:hidden;background:#05060c}
#m{position:absolute;left:0;top:0;width:720px;height:1560px;transform-origin:360px 804px}
#m>img.f{position:absolute;inset:0;width:720px;filter:brightness(1.35) saturate(1.05)}
#c{position:absolute;left:0;top:0;overflow:hidden}#c img{position:absolute;filter:brightness(.95) sepia(.10)}
svg{position:absolute;inset:0}#p{position:absolute;left:0;right:0;top:632px;margin:auto;width:max-content;padding:13px 22px;border-radius:30px;background:#ffc21a;color:#161a33;font-weight:700;font-size:18px}
</style><div id=m><img class=f src=V.png><div id=c><img src=carte5.png></div></div><svg viewBox="0 0 390 844"><g id=k fill=none stroke-width=5 stroke-linecap=round stroke-linejoin=round></g></svg><div id=p>Ouvrir le menu</div>`;
(async()=>{const b=await chromium.launch();fs.mkdirSync(F+'/tex/viseur',{recursive:true});fs.writeFileSync(F+'/tex/_v'+part+'.html',html);
 const qx0=+process.argv[5],qx1=+process.argv[6],qy0=+process.argv[7],qy1=+process.argv[8];
 for(const [dsf,a,z] of [[2.5,0,99],[5,100,138]]){const p=await(await b.newContext({viewport:{width:390,height:844},deviceScaleFactor:dsf})).newPage();await p.goto('file://'+F+'/tex/_v'+part+'.html');await p.evaluate(()=>Promise.all([document.fonts.ready,...[...document.images].map(i=>i.decode())]));
 for(let f=a;f<=z;f++){if(f%parts!==part)continue;await p.evaluate(({f,qx0,qx1,qy0,qy1})=>{
  const cl=x=>Math.max(0,Math.min(1,x)),out=(x,p)=>1-Math.pow(1-cl(x),p),u=out(f/87,2.2),S=1.3817;
  const hand=(1-out(f/92,1.6)),dx=26*(1-u)+7*hand*Math.sin(f*.17),dy=-58*(1-u)+6*hand*Math.sin(f*.13+1),z=S*(.80+.20*u),r=-5*(1-u)+1.1*hand*Math.sin(f*.11);
  const m=document.getElementById('m');m.style.transform='translate('+(195-360+dx)+'px,'+(422-804+dy)+'px) rotate('+r+'deg) scale('+z+')';
  // carte nette posée exactement sur la carte photographiée
  const im=document.querySelector('#c img'),k=175/((qx1-qx0+1)),W=1680*k,Hh=2368*k,cx=(qx0+qx1+1)/2*k,cy=(qy0+qy1+1)/2*k;const c=document.getElementById('c');im.style.width=W+'px';c.style.left=(360-cx)+'px';c.style.top=(804-cy)+'px';c.style.width=W+'px';c.style.height=Math.min(Hh,927-(804-cy))+'px';c.style.borderRadius='6px 6px 0 0';
  const lock=out((f-80)/8,3),fade=1-cl((f-116)/12),q=241.8/2+15+ (1-lock)*46+(f>=87?5*Math.exp(-(f-87)/3)*Math.cos((f-87)*.9):0),L=34;
  const col=f>=87?'#ffc21a':'#fff';let d='';for(const [sx,sy] of [[-1,-1],[1,-1],[1,1],[-1,1]]){const X=195+sx*q,Y=422+sy*q;d+='M'+(X-sx*L)+' '+Y+'H'+(X-sx*9)+'Q'+X+' '+Y+' '+X+' '+(Y-sy*9)+'V'+(Y-sy*L);}
  document.getElementById('k').innerHTML='<path d="'+d+'" stroke="#161a33" stroke-opacity=".5" stroke-width="9"/><path d="'+d+'" stroke="'+col+'"/>';document.querySelector('svg').style.opacity=fade;
  const pp=out((f-89)/9,3),P=document.getElementById('p');P.style.opacity=pp*fade;P.style.transform='translateY('+(18*(1-pp))+'px)';
 },{f,qx0,qx1,qy0,qy1});await p.screenshot({path:F+'/tex/viseur/'+String(f).padStart(4,'0')+'.png'});}}
 await b.close();})();
