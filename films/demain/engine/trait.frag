#version 450
in vec4 k; in vec3 wp; out vec4 o; uniform vec3 cT; uniform float tete; uniform float queue; uniform float coeur;
//INCLUDE commun
void main(){float v=abs(k.x);float s=k.y;if(s>tete||s<queue)discard;float a=smoothstep(queue,queue+4.,s);float ht=exp(-(tete-s)*.55);
 float c=exp(-v*v*coeur*coeur);float g=exp(-v*3.6)*(1.-v)*(1.-v);float fl=.82+.18*sin(s*1.7-T*22.);vec3 col=(mix(cT,vec3(1.,.62,.48),.30+.5*ht)*c*(4.2+14.*ht)+cT*g*(.75+2.6*ht))*fl*k.w*a*min(1.,k.z*1.3);
 float d=length(wp-cam);o=vec4(col*exp(-fogP.x*d*.6),0);}
