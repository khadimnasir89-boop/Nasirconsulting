#version 450
in vec3 wp; in vec3 lp; out vec4 o; uniform sampler2D masque,villes; uniform vec3 centre; uniform float R; uniform float reveil; uniform vec3 foyer; uniform float onde;
//INCLUDE commun
void main(){vec3 n=normalize(lp);vec3 N=normalize(wp-centre);vec3 V=normalize(cam-wp);vec2 uv=vec2(atan(n.x,n.z)/(2.*PI)+.5,.5-asin(clamp(n.y,-1.,1.))/PI);
 vec2 dx=dFdx(uv),dy=dFdy(uv);if(abs(dx.x)>.5)dx.x=0.;if(abs(dy.x)>.5)dy.x=0.;float m=textureGrad(masque,uv,dx,dy).r;float v=textureGrad(villes,uv,dx,dy).r;v*=v;
 float nl=dot(N,sunDir);float j=smoothstep(-.12,.25,nl);float nv=max(dot(N,V),0.);
 float rel=fbm(uv*vec2(260.,130.),5);vec3 terre=mix(vec3(.030,.034,.040),vec3(.060,.052,.045),rel);float lat=abs(n.y);terre=mix(terre,vec3(.050,.042,.036),smoothstep(.62,.5,rel+lat)*smoothstep(.10,.34,lat)*(1.-smoothstep(.42,.58,lat)));
 vec3 mer=vec3(.0035,.0085,.022);vec3 c=mix(mer,terre*.62,smoothstep(.35,.65,m));float cote=smoothstep(.5,.0,abs(m-.5));c+=vec3(.012,.022,.045)*cote;
 vec3 jour=mix(vec3(.01,.035,.10),vec3(.22,.16,.09),m);c+=jour*max(nl,0.)*sunCol*.35;c+=sunCol*vec3(1.,.35,.12)*exp(-pow((nl-.02)*9.,2.))*.030*(.4+m);
 vec3 H=normalize(V+sunDir);c+=sunCol*(1.-m)*pow(max(dot(N,H),0.),90.)*.25*step(0.,nl);
 float dF=acos(clamp(dot(n,foyer),-1.,1.));float on=smoothstep(onde,onde-.10,dF);float vague=exp(-pow((dF-onde)*26.,2.))*step(.001,onde)*smoothstep(2.4,1.2,onde);
 c+=(vec3(1.,.62,.28)*v*3.4*(reveil+on*1.25)+vec3(1.,.20,.12)*vague*(.05+.35*m+v*4.))*(1.-j);
 vec3 q=n*5.5;float cl=fbm(uv*vec2(34.,17.)+vec2(fbm(uv*vec2(20.,10.)+3.,4)*2.2,T*.004),6);cl=smoothstep(.52,.80,cl)*.75;c=mix(c,vec3(.030,.040,.062)+sunCol*.10*max(nl+.05,0.),cl*.75);
 float F=pow(1.-nv,3.2);float s=smoothstep(-.42,.30,nl);c=mix(c,vec3(.05,.13,.38)*(.30+3.2*s)+sunCol*vec3(1.,.42,.16)*.14*smoothstep(-.20,.12,nl)*smoothstep(.5,.0,nl),clamp(F*.85,0.,1.));
 o=vec4(c,1);}
