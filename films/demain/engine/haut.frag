#version 450
in vec2 u; out vec4 o; uniform sampler2D s,t; uniform vec2 px; uniform float k;
void main(){vec3 c=vec3(0);for(int y=-1;y<=1;y++)for(int x=-1;x<=1;x++)c+=texture(s,u+vec2(x,y)*px).rgb*(2.-abs(x))*(2.-abs(y));o=vec4(c/16.*k+texture(t,u).rgb,1);}
