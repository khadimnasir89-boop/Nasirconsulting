#version 450
in vec2 q; in vec4 a; in vec4 b; // a : centre, rayon   b : couleur, forme
uniform mat4 VP; uniform vec3 camR,camU; uniform float pxm; uniform vec3 cam; uniform float clipY; out vec2 u; flat out vec4 c; out vec3 wp;
void main(){float d=length(a.xyz-cam);float mn=pxm*d;float r=max(a.w,mn);float k=a.w/r;c=vec4(b.rgb*k*k,b.w);u=q;wp=a.xyz+(camR*q.x+camU*q.y)*r;gl_Position=VP*vec4(wp,1);gl_ClipDistance[0]=clipY==0.?1.:wp.y*clipY;}
