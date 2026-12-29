#version 450
in vec2 u; in vec3 wp; out vec4 o; uniform sampler2D pg,pn; uniform vec2 dim; uniform float cadre,page,nu,force,rayon,appui; uniform vec4 bouton; uniform vec3 cT;
//INCLUDE commun
void main(){vec2 p=(u-.5)*dim;float d=sdR(p,dim*.5-rayon*.14,rayon);if(d>rayon*.12)discard;
 // cadre trace par le trait : abscisse le long du contour
 vec2 h=dim*.5;float s=abs(p.x)*h.y>abs(p.y)*h.x?(p.x>0.?h.x+h.y-p.y:3.*h.x+3.*h.y+p.y+0.):(p.y>0.?(p.x>-0.?p.x:dim.x*2.+dim.y*2.+p.x):2.*h.y+3.*h.x-p.x-h.x+h.x);float per=2.*(dim.x+dim.y);s=mod(s,per)/per;
 float b=smoothstep(rayon*.10,rayon*.02,abs(d+rayon*.02))*step(s,cadre);vec3 c=mix(cT,vec3(1.,.62,.48),.35)*b*5.*force;
 if(d<-rayon*.03){vec2 t=vec2(u.x,1.-u.y);vec2 gr=vec2(6.,11.);vec2 id=floor(t*gr);float r=h2(id+3.)*.35+(id.y/gr.y)*.65;float k=smoothstep(r,r+.16,page*1.2);vec3 a=texture(pg,t).rgb,n=texture(pn,t).rgb;vec3 x=mix(a,n,nu);x*=x;x=x/(1.06-.80*x)*.95;
  float bt=sdR(t-bouton.xy,bouton.zw,min(bouton.z,bouton.w)*.9);x+=cT*exp(-max(bt,0.)*60.)*appui*.9*(1.-nu);
  vec2 f=fract(t*vec2(300.,520.));float gl=(smoothstep(.0,.18,f.x)*smoothstep(1.,.82,f.x)*smoothstep(0.,.18,f.y)*smoothstep(1.,.82,f.y));float fw=clamp(fwidth(t.x)*300.*1.4,0.,1.);x*=mix(1.55*gl,1.,mix(fw,1.,nu));
  c+=x*k*force+cT*(k*(1.-k))*3.*force+vec3(.004,.006,.012)*(1.-k);}
 float dd=length(wp-cam);o=vec4(mix(fog(c,wp),c,.55),1);}
