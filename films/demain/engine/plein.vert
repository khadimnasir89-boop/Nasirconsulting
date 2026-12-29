#version 450
in vec2 p; out vec2 u; void main(){u=p*.5+.5;gl_Position=vec4(p,0,1);}
