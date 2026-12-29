#version 450
in vec2 u; out vec4 o; uniform sampler2D s,b,tx; uniform float bloom,expo,sat,contr,vign,grain,img,aberr,blanc; uniform vec3 omb,lum_; uniform vec2 res; uniform int texte;
float h(vec2 p,float k){vec3 q=fract(vec3(p.xyx)*.1031+k*.0137);q+=dot(q,q.yzx+33.33);return fract((q.x+q.y)*q.z);}
vec3 agxc(vec3 x){vec3 a=x*x,b=a*a;return 15.5*b*a-40.14*b*x+31.96*b-6.868*a*x+.4298*a+.1191*x-.00232;}
vec3 agx(vec3 v){const mat3 m=mat3(.842479062253094,.0423282422610123,.0423756549057051,.0784335999999992,.878468636469772,.0784336,.0792237451477643,.0791661274605434,.879142973793104);
 v=m*v;v=clamp(log2(max(v,1e-10)),-12.47393,4.026069);v=(v+12.47393)/16.5;return agxc(v);}
vec3 agxi(vec3 v){const mat3 m=mat3(1.19687900512017,-.0528968517574562,-.0529716355144438,-.0980208811401368,1.15190312990417,-.0980434501171241,-.0990297440797205,-.0989611768448433,1.15107367264116);return m*v;}
void main(){vec2 c=u-.5;vec3 k;if(aberr>0.){vec2 d=c*dot(c,c)*aberr;k=vec3(texture(s,u+d).r,texture(s,u).g,texture(s,u-d).b);}else k=texture(s,u).rgb;
 k=k*(1.-bloom)+texture(b,u).rgb*bloom*.6;k*=expo;vec2 v=c*vec2(res.x/res.y,1.)*1.0;k*=mix(1.,1./pow(1.+dot(v,v)*2.2,2.),vign);
 k=agx(k);float l=dot(k,vec3(.2126,.7152,.0722));k=l+(k-l)*sat;k=pow(max(k,0.),vec3(contr));k=mix(k,k*k*(3.-2.*k),.35);k=k*mix(omb,lum_,smoothstep(0.,1.,l));k=agxi(k);k=clamp(k,0.,1.);
 k=mix(k,vec3(1),blanc);
 if(texte==1){vec4 t=texture(tx,vec2(u.x,1.-u.y));k=k*(1.-t.a)+t.rgb;}
 float g=h(gl_FragCoord.xy,img)+h(gl_FragCoord.xy+17.3,img+3.)-1.;k+=g*grain*(1.-abs(2.*l-1.)*.6)*(1.-blanc);k+=(h(gl_FragCoord.xy+5.,img+9.)-.5)/255.;
 o=vec4(k,1);}
