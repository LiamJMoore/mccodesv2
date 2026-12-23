/**
 * LMCodes: the city behind the front door: login.php, register.php and the messages between them.
 *
 * One avenue at night, drawn with WebGL 2 and nothing else: towers, wet road, traffic, the monorail, and the game's
 * name in bulbs across the street. The page works without it: when it cannot run, the drawn skyline stays (css/v4.css).
 * It holds still for people who ask for less movement, lowers its own resolution on slow machines, and stops when
 * nobody is looking.
 *
 * <canvas id='scene' data-name='Harrow Cross' data-sky='rain' data-dark='0'></canvas>
 */
(function () {
    'use strict';
    var cv = document.getElementById('scene');
    if (!cv) { return; }
    var gl = cv.getContext('webgl2', { antialias: false, alpha: false, powerPreference: 'high-performance' });
    if (!gl) { return; }
    var still = matchMedia('(prefers-reduced-motion: reduce)').matches, SKY = cv.dataset.sky || 'clear', DARK = cv.dataset.dark === '1';
    var WET = SKY === 'rain' || SKY === 'storm', FOG = SKY === 'fog' ? 5.5 : SKY === 'snow' ? 1.7 : WET ? 1.35 : 1;

    // ---- small sums
    var seed = 7;
    function rnd() { seed = (seed * 16807) % 2147483647; return seed / 2147483647; }
    function ease(x) { x = Math.max(0, Math.min(1, x)); return x * x * x * (x * (x * 6 - 15) + 10); }
    function mix(a, b, k) { return a + (b - a) * k; }
    function mul(a, b) {
        var o = new Float32Array(16);
        for (var c = 0; c < 4; c++) { for (var r = 0; r < 4; r++) { o[c * 4 + r] = a[r] * b[c * 4] + a[4 + r] * b[c * 4 + 1] + a[8 + r] * b[c * 4 + 2] + a[12 + r] * b[c * 4 + 3]; } }
        return o;
    }

    // ---- shaders
    var HEAD = '#version 300 es\nprecision highp float;\n';
    var COMMON = 'uniform mat4 uVP;uniform vec3 uCam;uniform float uT,uFog,uDark,uFlash;\n'
        + 'float h1(float n){return fract(sin(n)*43758.5453);}\nfloat h2(vec2 p){p=fract(p*vec2(123.34,456.21));p+=dot(p,p+45.32);return fract(p.x*p.y);}\n'
        + 'float vn(vec2 p){vec2 i=floor(p),f=fract(p);f=f*f*(3.-2.*f);return mix(mix(h2(i),h2(i+vec2(1,0)),f.x),mix(h2(i+vec2(0,1)),h2(i+vec2(1,1)),f.x),f.y);}\n'
        + 'float fbm(vec2 p){return vn(p)*.5+vn(p*2.03+7.1)*.25+vn(p*4.1+3.3)*.125+vn(p*8.2+1.7)*.0625;}\n'
        // the air between: cold high up, warm where the avenue runs out
        + 'vec3 air(vec3 w){vec3 d=w-uCam;float s=exp(-abs(d.x)/max(20.,-d.z*.5));return mix(vec3(.022,.026,.052),mix(vec3(.13,.082,.075),vec3(.03,.03,.04),uDark),s*exp(-max(w.y,0.)/70.))+uFlash*vec3(.25,.28,.4)+max(uFog-3.,0.)*vec3(.028,.024,.022)*exp(-max(w.y,0.)/45.);}\n'
        + 'float haze(vec3 w){return 1.-exp(-pow(length(w-uCam)*.0042*uFog,1.25));}\n';

    var BOX_V = HEAD + COMMON + 'layout(location=0) in vec3 aP;layout(location=1) in vec3 aN;layout(location=2) in vec4 iPos;layout(location=3) in vec4 iSize;\n'
        + 'out vec3 vW,vN,vL;flat out float vS,vK;void main(){vec3 w=iPos.xyz+aP*iSize.xyz;vW=w;vN=aN;vL=aP*iSize.xyz;vS=iPos.w;vK=iSize.w;gl_Position=uVP*vec4(w,1);}';
    // vK: 0 a tower, 1 a building with shops at its foot, 2 plain steel, 3 a car, 4 the train
    var BOX_F = HEAD + COMMON + 'in vec3 vW,vN,vL;flat in float vS,vK;out vec4 o;\n'
        + 'void main(){vec3 c=vec3(.012,.013,.021);float g=0.;float side=abs(vN.x)>.5?vW.z:vW.x;\n'
        + ' if(vK<1.5&&abs(vN.y)<.5){float big=2.6+floor(h1(vS)*3.)*.5;vec2 cell=vec2(big,3.5+h1(vS+3.)*.7),p=vec2(side+vS*17.,vW.y)/cell,id=floor(p),f=fract(p),fw=fwidth(p);\n'
        + '  float tone=h1(vS+9.);c=mix(vec3(.013,.015,.028),vec3(.03,.021,.022),tone);c*=.75+.5*step(.5,fract(p.x*.5))*.4;\n'
        + '  float want=mix(.12,.42,h1(vS+5.));float r=h2(id+vS*3.7);float fl=h2(vec2(id.y,vS*7.));float lit=step(r,want)+step(fl,.07)*step(r,.85);lit=min(lit,1.);\n'
        + '  float beat=h2(id*1.7+floor(uT*.07+r*9.));lit*=step(.06,beat);\n'                                       // now and then somebody goes to bed
        + '  vec2 e=smoothstep(vec2(.16,.2)-fw,vec2(.16,.2)+fw,f)*(1.-smoothstep(vec2(.84,.78)-fw,vec2(.84,.78)+fw,f));float w=e.x*e.y;\n'
        + '  float far=smoothstep(.35,1.1,max(fw.x,fw.y));float v=mix(w*lit,want*.33,far);\n'
        + '  vec3 lamp=mix(vec3(1.,.67,.27),vec3(1.,.84,.55),h2(id+5.));lamp=mix(lamp,vec3(.55,.8,1.),step(.93,h2(id+11.)));lamp=mix(lamp,vec3(1.,.3,.22),step(.985,h2(id+17.)));\n'
        + '  float inside=mix(.45,1.15,h2(id+2.))*(.72+.4*f.y);v*=1.-uDark*.97;c+=lamp*v*inside*.92;c+=vec3(.02,.026,.045)*w*(1.-lit)*(1.-far);g=v*.34*inside;\n'
        + '  if(vK>.5&&vW.y<5.2){float shop=floor(side/7.5+vS*3.),sf=fract(side/7.5+vS*3.);float on=step(.28,h1(shop+vS*13.))*(1.-uDark);vec3 sc=h1(shop*3.1+vS)<.5?vec3(1.,.72,.36):h1(shop*5.7+vS)<.5?vec3(1.,.27,.2):vec3(.3,.85,.8);\n'
        + '   float glass=smoothstep(.05,.07,sf)*(1.-smoothstep(.93,.95,sf))*smoothstep(.5,.6,vW.y)*(1.-smoothstep(3.3,3.4,vW.y));float band=smoothstep(3.7,3.75,vW.y)*(1.-smoothstep(4.6,4.65,vW.y))*step(.08,sf)*step(sf,.92);\n'
        + '   float bars=.72+.28*step(.12,fract(side*.8));c=mix(vec3(.02,.017,.02),c,.2)+sc*on*(glass*bars*(.5+.35*vn(vec2(side*1.3,vW.y*2.)))+band*1.05);g=on*(glass*.3+band*.95);}\n'
        + '  c+=vec3(.24,.125,.05)*exp(-vW.y/9.)*.36*(1.-uDark);\n'
        + ' }else if(vK>3.5){c=vec3(.05,.052,.06);if(abs(vN.z)>.5){float x=fract(vL.x/2.1);float w=smoothstep(.12,.16,x)*(1.-smoothstep(.84,.88,x))*step(-.35,vL.y)*step(vL.y,.95);c+=vec3(1.,.86,.6)*w*1.05;c+=vec3(.89,.71,.23)*step(-1.1,vL.y)*step(vL.y,-.85)*.8;g=w*.55;}}\n'
        + ' else if(vK>2.5){c=vec3(.016,.016,.02);c+=vec3(.12,.07,.04)*smoothstep(.4,.7,vL.y)*step(.5,abs(vN.y));}\n'
        + ' else if(vK>1.5){c=vec3(.021,.021,.028)+vec3(.2,.11,.05)*.25*exp(-vW.y/12.);}\n'
        + ' if(vN.y>.5&&vK<1.5)c=vec3(.017,.018,.027);\n'
        + ' float k=haze(vW);c=mix(c,air(vW),k*.92);c+=uFlash*.05;o=vec4(c,g*(1.-k*.55));}';

    var SKY_V = HEAD + 'layout(location=0) in vec2 aP;void main(){gl_Position=vec4(aP,.99999,1);}';
    var SKY_F = HEAD + COMMON + 'uniform vec4 uView;uniform vec2 uLook;uniform float uFlip,uClear;out vec4 o;\n'
        + 'void main(){vec2 d=(gl_FragCoord.xy-uView.xy)/uView.z;d.y*=uFlip;d+=uLook;float y=max(d.y,0.);\n'
        + ' vec3 c=mix(vec3(.105,.066,.07),vec3(.03,.032,.062),smoothstep(0.,.32,y));c=mix(c,vec3(.008,.009,.02),smoothstep(.22,.95,y));c+=vec3(.3,.13,.05)*exp(-y*7.)*exp(-d.x*d.x*3.5)*(1.-uDark*.9);\n'
        + ' float star=step(.9975,h2(floor(d*260.)))*h2(floor(d*260.)+3.);c+=star*smoothstep(.2,.5,y)*uClear*(.6+.4*sin(uT*2.+d.x*900.))*.8;\n'
        + ' vec2 m=d-vec2(uView.w,.575);float r=length(m);float moon=1.-smoothstep(.104,.1065,r);float sea=fbm(m*22.+4.);vec3 mc=vec3(.98,.9,.72)*(.72+.38*smoothstep(.25,.6,sea));\n'
        + ' float cl=fbm(vec2(d.x*1.7+uT*.006,d.y*4.2)+vec2(0,uT*.002));float cover=mix(smoothstep(.36,.72,cl),smoothstep(.52,.8,cl)*.8,uClear);\n'
        + ' c+=moon*mc*(1.-cover*.86);c+=vec3(.42,.34,.24)*(exp(-r*7.5)*.42+exp(-r*24.)*.32)*(1.-cover*.45);\n'
        + ' vec3 cc=mix(vec3(.03,.032,.055),vec3(.16,.09,.075),exp(-y*4.))+vec3(.22,.18,.13)*exp(-r*5.)*.6;c=mix(c,cc,cover*.62*smoothstep(.02,.2,y));c+=uFlash*vec3(.5,.55,.8)*(.3+cover);\n'
        + ' o=vec4(c,moon*(1.-cover)*.3);}';

    var ROAD_V = HEAD + COMMON + 'layout(location=0) in vec2 aP;out vec3 vW;void main(){vW=vec3(aP.x*260.,0.,mix(uCam.z+4.,-520.,aP.y*.5+.5));gl_Position=uVP*vec4(vW,1);}';
    var ROAD_F = HEAD + COMMON + 'uniform sampler2D uRef;uniform vec2 uRes;uniform float uWet;in vec3 vW;out vec4 o;\n'
        + 'void main(){vec2 uv=gl_FragCoord.xy/uRes;float d=length(vW-uCam);float n=fbm(vW.xz*vec2(.55,.34)),pud=smoothstep(.40,.56,fbm(vW.xz*vec2(.17,.075)+3.));\n'
        + ' vec2 rip=vec2(vn(vW.xz*2.6+uT*.5)-.5,vn(vW.xz*3.1-uT*.4)-.5);float rough=mix(1.,.16,pud);\n'
        + ' if(uWet>.5&&d<60.){vec2 q=vW.xz*1.5,i=floor(q),f=fract(q)-.5;float a=fract(uT*1.7+h2(i));f+=(vec2(h2(i+3.),h2(i+8.))-.5)*.5;float ring=smoothstep(.05,0.,abs(length(f)-a*.42))*(1.-a);rip+=normalize(f+.001)*ring*1.5;}\n'
        + ' float sp=(.012+.05*rough)*clamp(18./d,.12,1.6);vec4 s=vec4(0);for(int k=0;k<7;k++){float t=(float(k)-3.)/3.;s+=texture(uRef,uv+vec2(rip.x*.012*clamp(14./d,.1,1.5),t*sp+rip.y*.016*clamp(14./d,.1,1.5)))*(1.-.22*abs(t));}s/=6.1;\n'
        + ' float fres=mix(.42,.95,pow(1.-clamp(uCam.y/d,0.,1.),3.));float ax=abs(vW.x);float walk=smoothstep(12.,12.15,ax);\n'
        + ' vec3 c=vec3(.016,.017,.024)*(.6+n);c=mix(c,vec3(.027,.026,.031)*(.6+n)*(.75+.25*step(.04,fract(vW.z/3.)*step(.03,fract(vW.x/3.)))),walk);\n'
        + ' float ln=smoothstep(.2,.14,abs(ax-6.))*step(.45,fract(vW.z/9.))+smoothstep(.12,.07,abs(ax-.32))+smoothstep(.16,.1,abs(ax-11.4));c+=vec3(.28,.2,.08)*ln*(.35+.65*n)*(1.-pud*.75)*exp(-d/120.);\n'
        + ' c+=vec3(.10,.055,.024)*exp(-pow((ax-13.)/6.,2.))*(.4+.8*pow(abs(cos(vW.z*3.14159/26.)),8.))*(1.-uDark);\n'
        + ' vec3 r=s.rgb*fres*mix(.62,1.12,pud)*mix(1.,.45,walk);c+=r;float k=haze(vW);c=mix(c,air(vW),k*.85);o=vec4(c,s.a*fres*.5*(1.-walk*.5));}';

    // lamps, headlights, steam: soft round lights that add to what is there
    var DOT_V = HEAD + COMMON + 'uniform float uPx;layout(location=0) in vec4 aP;layout(location=1) in vec4 aC;out vec4 vC;flat out float vSoft;\n'
        + 'void main(){gl_Position=uVP*vec4(aP.xyz,1);float s=aP.w;vSoft=step(s,0.);s=abs(s);float fade=exp(-pow(gl_Position.w*.0036*uFog,1.2));gl_PointSize=clamp(s*uPx/gl_Position.w,1.5,vSoft>.5?900.:420.);vC=vec4(aC.rgb*fade,aC.a);if(gl_Position.w<1.2)gl_PointSize=0.;}';
    var DOT_F = HEAD + 'in vec4 vC;flat in float vSoft;out vec4 o;void main(){vec2 p=gl_PointCoord*2.-1.;float r=dot(p,p);if(r>1.)discard;float a=vSoft>.5?pow(1.-r,2.)*.5:pow(1.-r,3.)*.42+smoothstep(.06,.0,r);o=vec4(vC.rgb*a,a*vC.a);}';

    // flat things with a picture on them: the sign, its frame, the signs on the walls, the man
    var PIC_V = HEAD + COMMON + 'layout(location=0) in vec2 aP;uniform vec3 uAt;uniform vec2 uSize;uniform vec4 uUV;out vec2 vUV;out vec3 vW;\n'
        + 'void main(){vec2 q=aP*.5+.5;vUV=vec2(mix(uUV.x,uUV.z,q.x),mix(uUV.w,uUV.y,q.y));vW=uAt+vec3(aP*uSize*.5,0.);gl_Position=uVP*vec4(vW,1);}';
    var PIC_F = HEAD + COMMON + 'uniform sampler2D uPic;uniform float uKind,uOn,uBulb;uniform vec2 uSize;in vec2 vUV;in vec3 vW;out vec4 o;\n'
        + 'void main(){vec4 t=texture(uPic,vUV);float k=haze(vW);\n'
        + ' if(uKind<.5){if(t.r<.4)discard;o=vec4(mix(vec3(.05,.02,.014)*(1.+uOn),air(vW),k*.6),.0);return;}\n'               // the depth of the letters
        + ' if(uKind<1.5){if(t.r<.4)discard;float id=floor(t.b*255./6.+.5);float at=uOn*4.2-h1(id*7.3)*1.6-.25;\n'
        + '  float on=at<=0.?0.:at<1.1?step(.45,h1(floor(at*17.)+id*3.)):1.;on*=1.-.75*step(.985,h1(floor(uT*9.)+id*31.))*step(.8,h1(floor(uT*.35)+id));if(uDark>.5)on*=step(.6,vn(vec2(uT*7.,id)));\n'
        + '  vec2 b=fract(vUV*uSize/uBulb)-.5;float bulb=smoothstep(.34,.2,length(b))*smoothstep(.45,.75,t.r);float edge=1.-smoothstep(.0,.55,t.g);float run=.86+.14*sin(vUV.x*18.-uT*3.);\n'
        + '  vec3 off=vec3(.075,.045,.03)+bulb*.05;vec3 lit=vec3(.93,.44,.09)*.62+vec3(1.,.86,.5)*bulb*1.0*run+vec3(1.,.62,.2)*edge*.55;vec3 c=mix(off,lit,on);o=vec4(mix(c,air(vW),k*.28*(1.-on)),on*(.3+bulb*.45));return;}\n'
        + ' if(uKind<2.5){if(t.a<.35)discard;o=vec4(mix(vec3(.03,.028,.034)+vec3(.16,.08,.02)*uOn,air(vW),k),0.);return;}\n'
        + ' if(uKind<3.5){if(t.a<.05)discard;float on=(1.-uDark)*(1.-.8*step(.97,h1(floor(uT*8.)+uOn))*step(.6,h1(floor(uT*.4)+uOn)));vec3 c=mix(vec3(.02),t.rgb,on);if(t.a<.5)discard;float l=max(max(t.r,t.g),t.b);o=vec4(mix(c,air(vW),k*.5),l*on*.85);return;}\n'
        // the man: a dark shape with the street's light along his edges
        + ' vec2 px=vec2(1./512.,1./1024.);float sway=sin(uT*1.1+vUV.y*5.)*.012*smoothstep(.55,.82,vUV.y)*(1.-smoothstep(.8,.84,vUV.y));vec2 u=vUV+vec2(sway,0);float a=texture(uPic,u).a;if(a<.5)discard;\n'
        + ' float up=texture(uPic,u-px*vec2(0,13.)).a,lf=texture(uPic,u-px*vec2(10.,3.)).a,rt=texture(uPic,u+px*vec2(10.,-3.)).a;float rim=(1.-up)*1.1+(1.-lf)*.7+(1.-rt)*.7;\n'
        + ' vec3 c=vec3(.011,.011,.016)+texture(uPic,u).rgb*.05+mix(vec3(.12,.14,.2),vec3(1.,.6,.22),uOn)*rim*.5;o=vec4(c+uFlash*.05,rim*.12*uOn);}';

    var RAIN_V = HEAD + COMMON + 'layout(location=0) in vec2 aP;uniform float uSnow;out float vA;out vec2 vQ;\n'
        + 'void main(){float n=float(gl_InstanceID);vec3 r=vec3(h1(n*1.13),h1(n*2.71+5.),h1(n*3.97+9.));vec3 box=vec3(44.,26.,46.);float sp=mix(27.+r.x*9.,1.6+r.x*1.5,uSnow);\n'
        + ' vec3 p;p.y=mod(r.y*box.y-uT*sp,box.y);p.x=uCam.x+(r.x-.5)*box.x+(uSnow>.5?sin(uT*.8+n)*.8:p.y*.09);p.z=uCam.z-1.6-r.z*box.z;\n'
        + ' vec4 a=uVP*vec4(p,1),b=uVP*vec4(p+vec3(.09,1.,0.)*(uSnow>.5?.0:.85),1);if(uSnow>.5){float s=.055;a=uVP*vec4(p+vec3(aP.x*s,aP.y*s,0.),1);gl_Position=a;}else{vec4 c=mix(a,b,aP.y*.5+.5);c.x+=aP.x*.016*uVP[0][0]*.75;gl_Position=c;}vQ=aP;vA=(1.-r.z*.65);}';
    var RAIN_F = HEAD + 'uniform float uSnow;in float vA;in vec2 vQ;out vec4 o;void main(){if(uSnow>.5){float d=dot(vQ,vQ);if(d>1.)discard;o=vec4(vec3(.62,.66,.75)*(1.-d)*vA,.05);}else o=vec4(vec3(.42,.46,.56)*vA*.62*(1.-abs(vQ.x))*(.35+.65*(vQ.y*.5+.5)),0.);}';
    var BEAM_V = HEAD + COMMON + 'layout(location=0) in vec2 aP;uniform vec3 uAt;uniform float uLean;out vec2 vQ;void main(){float y=aP.y*.5+.5;float l=270.;vec3 p=uAt+vec3(sin(uLean)*l*y+aP.x*mix(1.1,19.,y)*cos(uLean),cos(uLean)*l*y,0.);vQ=vec2(aP.x,y);gl_Position=uVP*vec4(p,1);}';
    var BEAM_F = HEAD + 'uniform float uFog;in vec2 vQ;out vec4 o;void main(){float a=pow(1.-abs(vQ.x),1.8)*pow(1.-vQ.y,1.5)*.17;o=vec4(vec3(.8,.84,1.)*a,a*.12);}';

    var FULL_V = HEAD + 'layout(location=0) in vec2 aP;out vec2 vUV;void main(){vUV=aP*.5+.5;gl_Position=vec4(aP,0,1);}';
    var PICK_F = HEAD + 'uniform sampler2D uA;uniform vec2 uPx;in vec2 vUV;out vec4 o;void main(){vec4 c=vec4(0);for(int i=0;i<4;i++){vec4 s=texture(uA,vUV+(vec2(i&1,i>>1)-.5)*uPx*2.);c.rgb+=s.rgb*s.a*1.5+max(s.rgb-.75,0.)*.5;}o=vec4(c.rgb*.25,1);}';
    var BLUR_F = HEAD + 'uniform sampler2D uA;uniform vec2 uPx;in vec2 vUV;out vec4 o;void main(){vec3 c=texture(uA,vUV).rgb*.227;c+=(texture(uA,vUV+uPx*1.385).rgb+texture(uA,vUV-uPx*1.385).rgb)*.316;c+=(texture(uA,vUV+uPx*3.231).rgb+texture(uA,vUV-uPx*3.231).rgb)*.0703;o=vec4(c,1);}';
    var LAST_F = HEAD + 'uniform sampler2D uA,uB,uC;uniform float uT,uRush,uFade;uniform vec2 uMid,uRes;in vec2 vUV;out vec4 o;\n'
        + 'float h(vec2 p){p=fract(p*vec2(123.34,456.21));p+=dot(p,p+45.32);return fract(p.x*p.y);}\n'
        + 'void main(){vec3 c;vec2 d=vUV-uMid;if(uRush>.001){c=vec3(0);float j=h(gl_FragCoord.xy);for(int i=0;i<12;i++){float s=1.-(float(i)+j)/12.*uRush*.32;c+=texture(uA,uMid+d*s).rgb;}c/=12.;}else c=texture(uA,vUV).rgb;\n'
        + ' c+=texture(uB,vUV).rgb*.7+texture(uC,vUV).rgb*1.15;c=1.-exp(-c*1.72);c=pow(c,vec3(1.04,1.03,.98));vec2 v=vUV-.5;c*=1.-dot(v,v)*.72;c+=(h(gl_FragCoord.xy+fract(uT)*91.)-.5)*.022;o=vec4(c*uFade,1);}';

    function program(v, f) {
        var p = gl.createProgram();
        [[gl.VERTEX_SHADER, v], [gl.FRAGMENT_SHADER, f]].forEach(function (x) {
            var s = gl.createShader(x[0]);
            gl.shaderSource(s, x[1]); gl.compileShader(s);
            if (!gl.getShaderParameter(s, gl.COMPILE_STATUS) && !gl.isContextLost()) { throw new Error(gl.getShaderInfoLog(s)); }
            gl.attachShader(p, s);
        });
        gl.linkProgram(p);
        if (!gl.getProgramParameter(p, gl.LINK_STATUS)) { throw new Error(gl.getProgramInfoLog(p)); }
        var u = {}, n = gl.getProgramParameter(p, gl.ACTIVE_UNIFORMS);
        for (var i = 0; i < n; i++) { var a = gl.getActiveUniform(p, i); u[a.name] = gl.getUniformLocation(p, a.name); }
        return { p: p, u: u };
    }
    var P;
    try {
        P = { box: program(BOX_V, BOX_F), sky: program(SKY_V, SKY_F), road: program(ROAD_V, ROAD_F), dot: program(DOT_V, DOT_F), pic: program(PIC_V, PIC_F), rain: program(RAIN_V, RAIN_F),
            beam: program(BEAM_V, BEAM_F), pick: program(FULL_V, PICK_F), blur: program(FULL_V, BLUR_F), last: program(FULL_V, LAST_F) };
    } catch (e) { if (window.console) { console.warn('scene: ' + e.message); } return; }

    // ---- shapes
    function buffer(data, how) { var b = gl.createBuffer(); gl.bindBuffer(gl.ARRAY_BUFFER, b); gl.bufferData(gl.ARRAY_BUFFER, data, how || gl.STATIC_DRAW); return b; }
    var quad = gl.createVertexArray();
    gl.bindVertexArray(quad); buffer(new Float32Array([-1, -1, 1, -1, -1, 1, 1, 1])); gl.enableVertexAttribArray(0); gl.vertexAttribPointer(0, 2, gl.FLOAT, false, 0, 0);
    var cube = [];
    [[1, 0, 0], [-1, 0, 0], [0, 1, 0], [0, 0, 1], [0, 0, -1]].forEach(function (n) {
        var a = n[0] ? [0, 1, 0] : [1, 0, 0], b = n[2] ? [0, 1, 0] : [0, 0, 1];
        [[-1, -1], [1, -1], [1, 1], [-1, -1], [1, 1], [-1, 1]].forEach(function (q) { for (var i = 0; i < 3; i++) { cube.push((n[i] + a[i] * q[0] + b[i] * q[1]) / 2); } cube.push(n[0], n[1], n[2]); });
    });
    var cubeB = buffer(new Float32Array(cube));
    function boxes(list, moving) {
        var v = gl.createVertexArray(), b;
        gl.bindVertexArray(v); gl.bindBuffer(gl.ARRAY_BUFFER, cubeB);
        gl.enableVertexAttribArray(0); gl.vertexAttribPointer(0, 3, gl.FLOAT, false, 24, 0); gl.enableVertexAttribArray(1); gl.vertexAttribPointer(1, 3, gl.FLOAT, false, 24, 12);
        b = buffer(new Float32Array(list), moving ? gl.DYNAMIC_DRAW : gl.STATIC_DRAW);
        [2, 3].forEach(function (i) { gl.enableVertexAttribArray(i); gl.vertexAttribPointer(i, 4, gl.FLOAT, false, 32, (i - 2) * 16); gl.vertexAttribDivisor(i, 1); });
        return { v: v, b: b, n: list.length / 8 };
    }
    var solid = [], SIGN_Z = -42;
    function box(x, y0, z, w, h, d, kind, s) { solid.push(x, y0 + h / 2, z, s === undefined ? Math.floor(rnd() * 900) / 10 : s, w, h, d, kind); }
    [-1, 1].forEach(function (side) {
        for (var row = 0; row < 5; row++) {
            var z = 34 - row * 5, x = 17 + row * 25;
            while (z > -430) {
                var d = 15 + rnd() * 13, w = 21 + rnd() * 3, mid = z - d / 2, s = Math.floor(rnd() * 900) / 10, h = row === 0 ? 26 + rnd() * 34 : 38 + rnd() * 70 + row * 6;
                if (row === 0 && mid < -14 && mid > -66) { h = 11 + rnd() * 7; }                  // low where the sign stands, so it can be read
                if (row === 1 && mid < -14 && mid > -66) { h = Math.min(h, 34 + rnd() * 14); }
                if (row < 2 && mid < -150) { h += rnd() * 46; }
                box(side * (x + w / 2), 0, mid, w, h, d, row === 0 ? 1 : 0, s);
                if (h > 34 && rnd() < .75) { var h2 = 6 + rnd() * 16; box(side * (x + w / 2), h, mid, w * (.45 + rnd() * .3), h2, d * .62, 0, s); if (rnd() < .5) { box(side * (x + w / 2), h + h2, mid, .35, 9 + rnd() * 10, .35, 2); } }
                if (row === 0 && h < 34 && rnd() < .6) { box(side * (x + 6 + rnd() * 8), h, mid, 2.6, 2.2, 2.6, 2); }
                z -= d + (rnd() < .2 ? 13 : 1.2);
            }
        }
        for (var l = 12; l > -300; l -= 26) { box(side * 12.6, 0, l, .16, 7.4, .16, 2); box(side * 11.6, 7.3, l, 2.1, .12, .16, 2); }
        box(side * 15.2, 0, -104, 1.8, 17, 1.8, 2);
    });
    box(0, 16.6, -104, 460, 1.7, 1.5, 2);                                                        // the monorail's beam
    var town = boxes(solid);
    var CARS = [], n;
    for (n = 0; n < 34; n++) { var away = n % 2 === 0; CARS.push({ x: (away ? 1 : -1) * (n % 4 < 2 ? 3.4 : 8.6), z: rnd() * 420, v: (away ? -1 : 1) * (11 + rnd() * 5 + (n % 4 < 2 ? 3 : 0)), away: away, s: rnd() }); }
    var moving = boxes(new Array((CARS.length * 2 + 6) * 8).fill(0), true), moveData = new Float32Array((CARS.length * 2 + 6) * 8);
    var LAMPS = [];
    [-1, 1].forEach(function (side) { for (var l = 12; l > -300; l -= 26) { LAMPS.push([side * 10.7, 7.1, l]); } });
    var MAXDOT = 260, dotV = gl.createVertexArray(), dotData = new Float32Array(MAXDOT * 8), dotB;
    gl.bindVertexArray(dotV); dotB = buffer(dotData, gl.DYNAMIC_DRAW);
    gl.enableVertexAttribArray(0); gl.vertexAttribPointer(0, 4, gl.FLOAT, false, 32, 0); gl.enableVertexAttribArray(1); gl.vertexAttribPointer(1, 4, gl.FLOAT, false, 32, 16);

    // ---- pictures drawn once
    function canvas(w, h, draw) { var c = document.createElement('canvas'); c.width = w; c.height = h; draw(c.getContext('2d')); return c; }
    function texture(c) {
        var t = gl.createTexture();
        gl.bindTexture(gl.TEXTURE_2D, t); gl.texImage2D(gl.TEXTURE_2D, 0, gl.RGBA, gl.RGBA, gl.UNSIGNED_BYTE, c); gl.generateMipmap(gl.TEXTURE_2D);
        gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MIN_FILTER, gl.LINEAR_MIPMAP_LINEAR);
        gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_S, gl.CLAMP_TO_EDGE); gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_T, gl.CLAMP_TO_EDGE);
        return t;
    }
    var FACE = '900 SIZEpx "Big Shoulders", Impact, "Arial Narrow", sans-serif';
    /** The name in one to three lines, whichever fills the frame best. Red: the letter. Green: how far in from its edge. Blue: which letter. */
    function signPicture(name) {
        var words = name.toUpperCase().split(/[\s_]+/).filter(Boolean), m = document.createElement('canvas').getContext('2d'), best = null, W = 1600, pad = 40;
        m.font = FACE.replace('SIZE', 200);
        for (var lines = 1; lines <= Math.min(3, words.length); lines++) {
            var rows = [], left = words.slice();
            for (var i = lines; i > 0; i--) {
                var row = left.shift(), aim = (row + ' ' + left.join(' ')).length / i;
                while (left.length >= i && (row + ' ' + left[0]).length <= aim + 2) { row += ' ' + left.shift(); }
                if (i === 1 && left.length) { row += ' ' + left.join(' '); }
                rows.push(row);
            }
            var size = rows.map(function (r) { return Math.min(620, 200 * (W - pad * 2) / m.measureText(r).width); });
            var lead = size.map(function (s) { return s * .78; }), H = lead.reduce(function (a, b) { return a + b; }, 0) + pad * 2 + (rows.length - 1) * 34, off = Math.abs(H / W - .5);
            if (!best || off < best.off) { best = { off: off, rows: rows, size: size, lead: lead, H: Math.min(1500, Math.ceil(H)) }; }
        }
        var c = canvas(W, best.H, function (g) {
            g.fillStyle = '#000'; g.fillRect(0, 0, W, best.H); g.textBaseline = 'alphabetic'; g.lineJoin = 'round';
            var y = pad, id = 1;
            best.rows.forEach(function (r, i) {
                var s = best.size[i]; g.font = FACE.replace('SIZE', s);
                var x = (W - g.measureText(r).width) / 2; y += best.lead[i];
                r.split('').forEach(function (ch) {
                    var b = (id++ % 40) * 6;
                    g.fillStyle = 'rgb(255,255,' + b + ')'; g.fillText(ch, x, y);
                    g.save(); g.beginPath(); g.globalCompositeOperation = 'source-atop'; g.strokeStyle = 'rgb(255,0,' + b + ')'; g.lineWidth = Math.max(9, s * .035); g.strokeText(ch, x, y); g.restore();
                    x += g.measureText(ch).width;
                });
                y += 34;
            });
            // the stroke also ran outside the letters: put the night back there
            var full = g.getImageData(0, 0, W, best.H), d = full.data, mask = canvas(W, best.H, function (k) {
                var yy = pad;
                best.rows.forEach(function (r, i) { k.font = FACE.replace('SIZE', best.size[i]); yy += best.lead[i]; k.fillStyle = '#fff'; var x = (W - k.measureText(r).width) / 2; r.split('').forEach(function (ch) { k.fillText(ch, x, yy); x += k.measureText(ch).width; }); yy += 34; });
            }).getContext('2d').getImageData(0, 0, W, best.H).data;
            for (var p = 0; p < d.length; p += 4) { d[p] = mask[p + 3]; }
            g.putImageData(full, 0, 0);
        });
        return { c: c, ratio: best.H / W };
    }
    function framePicture(ratio) {
        return canvas(1024, Math.round(1024 * (ratio + .3)), function (g) {
            var W = 1024, H = g.canvas.height; g.strokeStyle = '#000'; g.lineWidth = 6;
            for (var x = 60; x < W; x += 113) { g.beginPath(); g.moveTo(x, 10); g.lineTo(x, H); g.stroke(); }
            for (var y = 30; y < H; y += 96) { g.beginPath(); g.moveTo(30, y); g.lineTo(W - 30, y); g.stroke(); }
            g.lineWidth = 3;
            for (x = 60; x < W - 113; x += 113) { for (y = 30; y < H; y += 96) { g.beginPath(); g.moveTo(x, y); g.lineTo(x + 113, y + 96); if ((x + y) % 2) { g.moveTo(x + 113, y); g.lineTo(x, y + 96); } g.stroke(); } }
        });
    }
    var WALL = [['HOTEL', '#FF5A3C'], ['LANTERN', '#FFC24A'], ['PAWN', '#4FE0C8'], ['CASINO', '#FF3F62'], ['BOXING', '#FFB03A'], ['LOANS', '#66D0FF'], ['BAR', '#FF6A9A'], ['GYM', '#B6F05A']];
    var wallC = canvas(1024, 1024, function (g) {
        WALL.forEach(function (w, i) {
            var x = i * 128, l = w[0].length, step = 940 / l, s = Math.min(150, step * 1.12);
            g.fillStyle = '#120E12'; g.fillRect(x + 6, 6, 116, 1012); g.strokeStyle = w[1]; g.lineWidth = 7; g.strokeRect(x + 15, 15, 98, 994);
            g.fillStyle = w[1]; g.textAlign = 'center'; g.textBaseline = 'middle'; g.font = FACE.replace('SIZE', s);
            w[0].split('').forEach(function (ch, k) { g.fillText(ch, x + 64, 42 + step * (k + .5) + s * .04, 84); });
        });
    });
    var manC = canvas(512, 1024, function (g) {
        function shape(d, f) { g.fillStyle = f; g.fill(new Path2D(d)); }
        shape('M158 780 L176 962 Q150 972 140 1000 L226 1000 L240 780Z M354 780 L336 962 Q362 972 372 1000 L286 1000 L272 780Z', '#101014');
        shape('M196 204 C142 216 116 246 108 326 L86 520 C82 566 100 598 134 604 L112 812 Q186 842 246 814 L256 660 L266 814 Q326 842 400 812 L378 604 C412 598 430 566 426 520 L404 326 C396 246 370 216 316 204Z', '#1E1C22');
        shape('M250 330 L262 330 L264 816 L248 816Z M160 470 L352 470 L352 492 L160 492Z', '#0A0A0D');
        shape('M190 224 L206 142 Q256 128 306 142 L322 224 Q256 250 190 224Z', '#26232A');
        shape('M206 122 C198 62 222 34 256 46 C290 34 314 62 306 122Z', '#1B191F');
        shape('M160 128 Q256 92 352 128 Q356 138 344 140 Q256 158 168 140 Q156 138 160 128Z', '#141217');
        shape('M208 104 Q256 116 304 104 L306 122 Q256 134 206 122Z', '#4A2A18');
    });
    var T, SIGN;
    function pictures(name) {
        var s = signPicture(name || cv.dataset.name || 'The City'), tall = SIGN ? SIGN.tall : 47 * s.ratio, w = Math.min(47, tall / s.ratio);
        if (T) { [T.sign, T.frame, T.wall].forEach(function (t) { gl.deleteTexture(t); }); }
        T = { sign: texture(s.c), frame: texture(framePicture(s.ratio)), wall: texture(wallC), man: T ? T.man : texture(manC) };
        SIGN = { w: w, h: w * s.ratio, ratio: s.ratio, tall: tall }; SIGN.y = 20.5 + SIGN.h / 2;              // no taller than the first one, which the view was set up for
    }
    var SIGNS = [];
    for (n = 0; n < 14; n++) { SIGNS.push({ x: (n % 2 ? 1 : -1) * 15.6, y: 9.5 + rnd() * 5, z: 6 - n * 14 - rnd() * 5, h: 8.5 + rnd() * 2, i: (n * 3 + 1) % 8 }); }

    // ---- where things land on the screen
    var W = 0, H = 0, q = 1, cap = Math.min(window.devicePixelRatio || 1, 1.75), F = {}, V = {}, max = still ? 3.2e6 : 2.1e6;
    function target(w, h, depth, samples) {
        var f = gl.createFramebuffer(), t = null, r = null, d = null;
        gl.bindFramebuffer(gl.FRAMEBUFFER, f);
        if (samples) { r = gl.createRenderbuffer(); gl.bindRenderbuffer(gl.RENDERBUFFER, r); gl.renderbufferStorageMultisample(gl.RENDERBUFFER, samples, gl.RGBA8, w, h); gl.framebufferRenderbuffer(gl.FRAMEBUFFER, gl.COLOR_ATTACHMENT0, gl.RENDERBUFFER, r); }
        else {
            t = gl.createTexture(); gl.bindTexture(gl.TEXTURE_2D, t); gl.texImage2D(gl.TEXTURE_2D, 0, gl.RGBA8, w, h, 0, gl.RGBA, gl.UNSIGNED_BYTE, null);
            [gl.TEXTURE_MIN_FILTER, gl.TEXTURE_MAG_FILTER].forEach(function (k) { gl.texParameteri(gl.TEXTURE_2D, k, gl.LINEAR); }); [gl.TEXTURE_WRAP_S, gl.TEXTURE_WRAP_T].forEach(function (k) { gl.texParameteri(gl.TEXTURE_2D, k, gl.CLAMP_TO_EDGE); });
            gl.framebufferTexture2D(gl.FRAMEBUFFER, gl.COLOR_ATTACHMENT0, gl.TEXTURE_2D, t, 0);
        }
        if (depth) { d = gl.createRenderbuffer(); gl.bindRenderbuffer(gl.RENDERBUFFER, d); gl.renderbufferStorageMultisample(gl.RENDERBUFFER, samples || 0, gl.DEPTH_COMPONENT24, w, h); gl.framebufferRenderbuffer(gl.FRAMEBUFFER, gl.DEPTH_ATTACHMENT, gl.RENDERBUFFER, d); }
        return { f: f, t: t, w: w, h: h, free: function () { gl.deleteFramebuffer(f); if (t) { gl.deleteTexture(t); } if (r) { gl.deleteRenderbuffer(r); } if (d) { gl.deleteRenderbuffer(d); } } };
    }
    function size() {
        var cw = cv.clientWidth, ch = cv.clientHeight, s = Math.min(cap, Math.sqrt(max / Math.max(1, cw * ch))) * q, w = Math.max(2, Math.round(cw * s)), h = Math.max(2, Math.round(ch * s));
        if (w === W && h === H) { return; }
        W = cv.width = w; H = cv.height = h;
        Object.keys(F).forEach(function (k) { F[k].free(); });
        var a = w >> 2 || 1, b = h >> 2 || 1, c = w >> 4 || 1, d = h >> 4 || 1;
        F = { ms: target(w, h, true, Math.min(4, gl.getParameter(gl.MAX_SAMPLES))), all: target(w, h), ref: target(w >> 1 || 1, h >> 1 || 1, true), b1: target(a, b), b2: target(a, b), c1: target(c, d), c2: target(c, d) };
        // the sign keeps to its side of the page, and the horizon follows from it
        var wide = cw > 900, across = wide ? Math.min(cw * .5, ch * .82) : Math.min(cw * .9, ch * .5), m = across / SIGN.w, top = wide ? Math.max(70, ch * .09) : Math.max(24, ch * .035);
        m = Math.min(m, (ch * (wide ? .735 : .405) - top) / (SIGN.y + SIGN.h / 2 - 1.3));
        V = { f: m * 68, cx: wide ? cw * .315 : cw / 2, hy: top + (SIGN.y + SIGN.h / 2 - 1.3) * m, cw: cw, ch: ch, wide: wide };
    }
    var look = { x: 0, y: 0, tx: 0, ty: 0 }, rushAt = 0, lit = 1.9, t = 0;
    function camera(flip) {
        var fall = still ? 1 : ease((t - .1) / 3.3), go = rushAt ? Math.min(1, (t - rushAt) / 1.15) : 0, r = go * go * go;
        var p = [mix(-26, 0, fall) + look.x * .75 + Math.sin(t * .21) * .18 + ease(go * 1.6) * 1.5, mix(104, 1.32, fall) + look.y * .22 + Math.sin(t * .33) * .03 + r * 2.4, mix(120, 26, fall) - r * 190];
        var yaw = mix(-.2, 0, fall) + look.x * -.014, pitch = mix(-.42, 0, fall) + look.y * .008, c = Math.cos(yaw), s = Math.sin(yaw), a = Math.cos(pitch), b = Math.sin(pitch), k = W / V.cw;
        var view = mul(new Float32Array([1, 0, 0, 0, 0, a, -b, 0, 0, b, a, 0, 0, 0, 0, 1]), mul(new Float32Array([c, 0, s, 0, 0, 1, 0, 0, -s, 0, c, 0, 0, 0, 0, 1]), new Float32Array([1, 0, 0, 0, 0, 1, 0, 0, 0, 0, 1, 0, -p[0], -p[1], -p[2], 1])));
        var zoom = 1 - r * .35, f = V.f * zoom, sx = 2 * V.cx / V.cw - 1, sy = 1 - 2 * V.hy / V.ch, near = .3, far = 900;
        var proj = new Float32Array([2 * f / V.cw, 0, 0, 0, 0, 2 * f / V.ch, 0, 0, -sx, -sy, (far + near) / (near - far), -1, 0, 0, 2 * far * near / (near - far), 0]);
        var vp = mul(proj, view);
        if (flip) { vp = mul(vp, new Float32Array([1, 0, 0, 0, 0, -1, 0, 0, 0, 0, 1, 0, 0, 0, 0, 1])); }
        return { vp: vp, p: p, f: f * k, mid: [V.cx / V.cw, 1 - V.hy / V.ch], look: [yaw * -1, pitch], rush: r, go: go };
    }

    // ---- one picture of it
    var flash = 0, nextFlash = 4, C;
    function use(p, cam) {
        gl.useProgram(p.p);
        var u = p.u;
        if (u.uVP) { gl.uniformMatrix4fv(u.uVP, false, cam.vp); }
        if (u.uCam) { gl.uniform3fv(u.uCam, cam.p); }
        if (u.uT) { gl.uniform1f(u.uT, t); }
        if (u.uFog) { gl.uniform1f(u.uFog, FOG); }
        if (u.uDark) { gl.uniform1f(u.uDark, DARK ? 1 : 0); }
        if (u.uFlash) { gl.uniform1f(u.uFlash, flash); }
        return u;
    }
    function move() {
        var i, o = 0, d = 0, c, z;
        function put(x, y, zz, w, h, l, k) { moveData.set([x, y, zz, 1, w, h, l, k], o); o += 8; }
        function dot(x, y, zz, s, r, g, b, a) { if (d < MAXDOT * 8) { dotData.set([x, y, zz, s, r, g, b, a], d); d += 8; } }
        for (i = 0; i < CARS.length; i++) {
            c = CARS[i]; z = 40 - ((((-c.v * t + c.z) % 420) + 420) % 420);
            put(c.x, .62, z, 1.86, .72, 4.5, 3); put(c.x, 1.2, z + (c.away ? .3 : -.3), 1.6, .52, 2.3, 3);
            if (c.away) { dot(c.x - .7, .72, z + 2.35, .85, .95, .09, .05, .8); dot(c.x + .7, .72, z + 2.35, .85, .95, .09, .05, .8); }
            else { dot(c.x - .68, .66, z + 2.35, 1.7, 1, .87, .64, .8); dot(c.x + .68, .66, z + 2.35, 1.7, 1, .87, .64, .8); }
        }
        var tr = -150 + ((t * 26 + 96) % 420);
        for (i = 0; i < 5; i++) { put(tr - i * 17, 20, -104, 16.2, 3.2, 2.8, 4); }
        put(0, -50, 0, .1, .1, .1, 2);
        if (!DARK) { LAMPS.forEach(function (l) { dot(l[0], l[1], l[2], 3.1, 1, .66, .3, .6); }); }
        for (i = 0; i < 12; i++) { var life = (t * .11 + i / 12) % 1, zz = 4 - (i % 4) * 27; dot([-7, 10.6, -11, 6.4][i % 4] + Math.sin(t * .4 + i) * .5 + life * 1.6, .4 + life * 5.5, zz, -(2 + life * 7), .085 * (1 - life) * Math.min(1, life * 6), .07 * (1 - life) * Math.min(1, life * 6), .068 * (1 - life) * Math.min(1, life * 6), .02); }
        if (Math.sin(t * 2.6) > .2) { for (i = 0; i < 6; i++) { dot([-31, 33, -58, 60, -84, 82][i], 66 + i * 9, -170 - i * 22, 2.4, .9, .06, .05, .7); } }
        gl.bindBuffer(gl.ARRAY_BUFFER, moving.b); gl.bufferSubData(gl.ARRAY_BUFFER, 0, moveData);
        gl.bindBuffer(gl.ARRAY_BUFFER, dotB); gl.bufferSubData(gl.ARRAY_BUFFER, 0, dotData, 0, d);
        return d / 8;
    }
    function pic(u, tex, kind, x, y, z, w, h, uv, on) {
        gl.bindTexture(gl.TEXTURE_2D, tex); gl.uniform1f(u.uKind, kind); gl.uniform3f(u.uAt, x, y, z); gl.uniform2f(u.uSize, w, h); gl.uniform4fv(u.uUV, uv || [0, 0, 1, 1]); gl.uniform1f(u.uOn, on);
        gl.drawArrays(gl.TRIANGLE_STRIP, 0, 4);
    }
    function world(cam, flip, dots, glow) {
        var u;
        gl.clearColor(0, 0, 0, 0); gl.clear(gl.COLOR_BUFFER_BIT | gl.DEPTH_BUFFER_BIT); gl.enable(gl.DEPTH_TEST); gl.depthFunc(gl.LEQUAL); gl.depthMask(true); gl.disable(gl.BLEND);
        u = use(P.box, cam); [town, moving].forEach(function (b) { gl.bindVertexArray(b.v); gl.drawArraysInstanced(gl.TRIANGLES, 0, 30, b.n); });
        gl.bindVertexArray(quad); u = use(P.pic, cam); gl.activeTexture(gl.TEXTURE0); gl.uniform1i(u.uPic, 0); gl.uniform1f(u.uBulb, .62);
        for (var i = flip ? 0 : 5; i >= 0 && !flip; i--) { pic(u, T.sign, 0, .12 * i, SIGN.y - .1 * i, SIGN_Z - .3 * i - .1, SIGN.w, SIGN.h, null, glow); }
        pic(u, T.sign, 1, 0, SIGN.y, SIGN_Z, SIGN.w, SIGN.h, null, glow);
        pic(u, T.frame, 2, 0, SIGN.y - SIGN.w * .12, SIGN_Z - 2.4, SIGN.w * .98, SIGN.w * (SIGN.ratio + .3), null, glow);
        SIGNS.forEach(function (s, k) { pic(u, T.wall, 3, s.x, s.y, s.z, s.h * .127, s.h, [s.i / 8, 0, (s.i + 1) / 8, 1], k * 7 + 1); });
        if (cam.go < .55) { pic(u, T.man, 4, 0, .98, 19.2, .98, 1.96, null, Math.min(1, glow * 1.2)); }
        u = use(P.sky, cam);
        gl.uniform4f(u.uView, cam.mid[0] * (flip ? F.ref.w : W), cam.mid[1] * (flip ? F.ref.h : H), cam.f * (flip ? F.ref.w / W : 1), V.wide ? .43 : .24); gl.uniform2fv(u.uLook, cam.look); gl.uniform1f(u.uFlip, flip ? -1 : 1); gl.uniform1f(u.uClear, SKY === 'clear' || SKY === 'heat' ? 1 : 0);
        gl.drawArrays(gl.TRIANGLE_STRIP, 0, 4);
        if (!flip) {
            u = use(P.road, cam); gl.bindTexture(gl.TEXTURE_2D, F.ref.t); gl.uniform1i(u.uRef, 0); gl.uniform2f(u.uRes, W, H); gl.uniform1f(u.uWet, WET ? 1 : 0);
            gl.drawArrays(gl.TRIANGLE_STRIP, 0, 4);
        }
        gl.enable(gl.BLEND); gl.blendFunc(gl.ONE, gl.ONE); gl.depthMask(false);
        if (!DARK) { u = use(P.beam, cam); [[-62, 58, -210, .5], [74, 66, -240, -.42]].forEach(function (b, k) { gl.uniform3f(u.uAt, b[0], b[1], b[2]); gl.uniform1f(u.uLean, b[3] * .6 + Math.sin(t * .17 + k * 2.4) * .5); gl.drawArrays(gl.TRIANGLE_STRIP, 0, 4); }); }
        u = use(P.dot, cam); gl.uniform1f(u.uPx, 2 * cam.f * (flip ? F.ref.w / W : 1)); gl.bindVertexArray(dotV); gl.drawArrays(gl.POINTS, 0, dots); gl.bindVertexArray(quad);
        if (!flip && (WET || SKY === 'snow')) { u = use(P.rain, cam); gl.uniform1f(u.uSnow, SKY === 'snow' ? 1 : 0); gl.drawArraysInstanced(gl.TRIANGLE_STRIP, 0, 4, SKY === 'storm' ? 2600 : 1700); }
        gl.disable(gl.BLEND); gl.depthMask(true);
    }
    function pass(p, to, from, x, y) {
        gl.bindFramebuffer(gl.FRAMEBUFFER, to.f); gl.viewport(0, 0, to.w, to.h); gl.useProgram(p.p); gl.activeTexture(gl.TEXTURE0); gl.bindTexture(gl.TEXTURE_2D, from.t); gl.uniform1i(p.u.uA, 0); gl.uniform2f(p.u.uPx, x, y); gl.drawArrays(gl.TRIANGLE_STRIP, 0, 4);
    }
    function draw() {
        size();
        var glow = still ? 1.5 : Math.min(1.5, Math.max(0, (t - lit) / 2.2)), dots = move(), cam = C = camera(false);
        gl.bindFramebuffer(gl.FRAMEBUFFER, F.ref.f); gl.viewport(0, 0, F.ref.w, F.ref.h); world(Object.assign({}, cam, { vp: camera(true).vp }), true, dots, glow);
        gl.bindFramebuffer(gl.FRAMEBUFFER, F.ms.f); gl.viewport(0, 0, W, H); world(cam, false, dots, glow);
        gl.bindFramebuffer(gl.READ_FRAMEBUFFER, F.ms.f); gl.bindFramebuffer(gl.DRAW_FRAMEBUFFER, F.all.f); gl.blitFramebuffer(0, 0, W, H, 0, 0, W, H, gl.COLOR_BUFFER_BIT, gl.NEAREST);
        gl.disable(gl.DEPTH_TEST); gl.bindVertexArray(quad);
        pass(P.pick, F.b1, F.all, 1 / W, 1 / H); pass(P.blur, F.b2, F.b1, 1 / F.b1.w, 0); pass(P.blur, F.b1, F.b2, 0, 1 / F.b1.h);
        pass(P.blur, F.c1, F.b1, 1 / F.c1.w, 0); pass(P.blur, F.c2, F.c1, 0, 1 / F.c1.h); pass(P.blur, F.c1, F.c2, 1.8 / F.c1.w, 0); pass(P.blur, F.c2, F.c1, 0, 1.8 / F.c1.h);
        gl.bindFramebuffer(gl.FRAMEBUFFER, null); gl.viewport(0, 0, W, H); gl.useProgram(P.last.p);
        [F.all, F.b1, F.c2].forEach(function (x, i) { gl.activeTexture(gl.TEXTURE0 + i); gl.bindTexture(gl.TEXTURE_2D, x.t); });
        var u = P.last.u; gl.uniform1i(u.uA, 0); gl.uniform1i(u.uB, 1); gl.uniform1i(u.uC, 2); gl.uniform1f(u.uT, t); gl.uniform1f(u.uRush, cam.rush); gl.uniform2fv(u.uMid, cam.mid); gl.uniform2f(u.uRes, W, H);
        gl.uniform1f(u.uFade, (still ? 1 : Math.min(1, t / .7)) * (1 - ease((cam.go - .55) / .45))); gl.drawArrays(gl.TRIANGLE_STRIP, 0, 4);
    }

    // ---- keeping it going, and knowing when not to
    var timer = 0, last = 0, seen = true, spent = 0, frames = 0, stopped = false;
    function frame(now) {
        timer = 0;
        if (stopped || !seen || document.hidden) { last = 0; return; }
        var dt = last ? Math.min(.1, (now - last) / 1000) : 1 / 60;
        if (last) { spent += now - last; frames++; }
        last = now; t += dt;
        look.x += (look.tx - look.x) * Math.min(1, dt * 2.6); look.y += (look.ty - look.y) * Math.min(1, dt * 2.6);
        flash = Math.max(0, flash - dt * 3.4);
        if (SKY === 'storm' && t > nextFlash) { flash = .5 + Math.random() * .4; nextFlash = t + (Math.random() < .35 ? .16 : 7 + Math.random() * 9); }
        draw();
        if (frames === 30) {
            var each = spent / frames; spent = frames = 0;
            if (each > 26 && q > .5) { q = Math.max(.5, q * .8); }
            else if (each > 60 && !rushAt) { stopped = still = true; t = Math.max(t, 12); draw(); return; }                 // too much for this machine: a still picture of it
        }
        timer = requestAnimationFrame(frame);
    }
    function wake() { if (!T) { return; } if (still) { draw(); } else if (!timer && !stopped) { timer = requestAnimationFrame(frame); } }
    function begin() {
        pictures();
        if (still) { t = 12; } else if (document.querySelector('[role=alert]')) { t = 3.4; }          // sent back with something to put right: no second flight
        if (named) { names(); }
        size(); draw(); document.body.classList.add('in3d'); wake();
    }
    cv.addEventListener('webglcontextlost', function (e) { e.preventDefault(); stopped = true; document.body.classList.remove('in3d'); });
    addEventListener('resize', wake);
    document.addEventListener('visibilitychange', wake);
    new IntersectionObserver(function (x) { seen = x[x.length - 1].isIntersecting; if (seen && T) { wake(); } }).observe(document.querySelector('.auth-wrap') || cv);
    addEventListener('pointermove', function (e) { if (e.pointerType !== 'touch') { look.tx = e.clientX / innerWidth * 2 - 1; look.ty = 1 - e.clientY / innerHeight * 2; } }, { passive: true });
    addEventListener('pageshow', function (e) { if (e.persisted) { rushAt = 0; wake(); } });

    // logging in: down the avenue and into the city. The form is sent after it, whatever becomes of the picture
    var form = document.querySelector('form[name=login],form[name=register]');
    if (form) {
        form.addEventListener('submit', function (e) {
            if (e.defaultPrevented || still || stopped || !timer || rushAt) { return; }
            e.preventDefault(); rushAt = t; document.body.classList.add('going');
            setTimeout(function () { form.submit(); }, 950);
        });
    }
    // signing up: the sign over the street spells the name as it is typed
    var named = document.querySelector('form[name=register] [name=username]'), shown = '', wait = 0;
    function names() {
        var n = named.value.replace(/\s+/g, ' ').trim();
        if (n === shown) { return; }
        lit = Math.max(1.9, t - (n.length > 1 && shown ? .55 : .1)); shown = n; pictures(n); wake();
    }
    if (named) { named.addEventListener('input', function () { clearTimeout(wait); wait = setTimeout(function () { if (T) { names(); } }, 140); }); }
    var ready = document.fonts && document.fonts.load ? Promise.race([document.fonts.load('900 200px "Big Shoulders"'), new Promise(function (r) { setTimeout(r, 1500); })]) : Promise.resolve();
    ready.then(begin, begin);
}());
