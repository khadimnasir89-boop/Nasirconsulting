#version 450
in vec2 u; out vec4 o; uniform sampler2D s; uniform vec2 px; uniform float prem;
void main(){vec3 c=vec3(0);vec2 d=px;float wt=0.;
 for(int y=-2;y<=2;y++)for(int x=-2;x<=2;x++){float w=(3.-abs(x))*(3.-abs(y));vec3 k=max(textureLod(s,u+vec2(x,y)*d*.75,0.).rgb,0.);if(prem>0.){w/=(1.+max(k.r,max(k.g,k.b))*.25);}c+=k*w;wt+=w;}
 o=vec4(c/wt,1);}
