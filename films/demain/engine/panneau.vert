#version 450
in vec2 q; uniform mat4 VP; uniform mat4 Mo; uniform vec2 dim; uniform float clipY; out vec2 u; out vec3 wp;
void main(){u=q*.5+.5;vec4 w=Mo*vec4(q*dim*.5,0,1);wp=w.xyz;gl_Position=VP*w;gl_ClipDistance[0]=clipY==0.?1.:wp.y*clipY;}
