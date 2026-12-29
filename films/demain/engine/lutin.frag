#version 450
in vec2 u; flat in vec4 c; in vec3 wp; out vec4 o;
//INCLUDE commun
void main(){float r=length(u);if(r>1.)discard;float k=c.w<.5?exp(-r*r*5.)*(1.-r*r):c.w<1.5?pow(1.-r,3.):smoothstep(1.,.7,r);
 vec3 rr=wp-cam;float d=length(rr);float tr=exp(-fogP.x*d*.8);o=vec4(c.rgb*k*tr,0);}
