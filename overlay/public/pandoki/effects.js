/* Pandoki world effects: living water and leaves, lantern light, critters and touch reactions.
   Purely visual. It never talks to the server and never changes game state. */
window.PandokiEffects=options=>{
  'use strict';
  const {W,H,calm,tone}=options;
  const GW=192,GH=120,CELL=W/GW,TAU=Math.PI*2;
  const INDOOR=['home','boutique','cafe','archive','clubhouse','pet_school','poststation'];
  const SNOW=['frost','mountain','festival'],STARS=['observatory','moon_temple','sky','cloud_palace','club_garden'],CAVES=['cave','grotto'],SEA=['coral'];
  const LEAVES=['forest','waterfall','temple','sanctuary'];
  const canvas=(w,h)=>{const c=document.createElement('canvas');c.width=w;c.height=h;return c;};
  const rand=(a,b)=>a+Math.random()*(b-a),pick=a=>a[Math.floor(Math.random()*a.length)];
  const cache=new Map(),sprites=new Map();
  let world=null,region='',bits=[],rings=[],critters=[],flares=[],pointer=null,nextFish=0,nextStar=0,star=null;
  let rich=true,slow=0,last=0;
  const layer=canvas(W*1.5,H*1.5),lc=layer.getContext('2d');

  function glow(color){
    if(!sprites.has(color)){const c=canvas(128,128),g=c.getContext('2d'),r=g.createRadialGradient(64,64,0,64,64,64);r.addColorStop(0,'rgba('+color+',.95)');r.addColorStop(.22,'rgba('+color+',.5)');r.addColorStop(.55,'rgba('+color+',.14)');r.addColorStop(1,'rgba('+color+',0)');g.fillStyle=r;g.fillRect(0,0,128,128);sprites.set(color,c);}
    return sprites.get(color);
  }
  // Sunbeam with soft sides, built from two gradients.
  function beam(color){
    const id='beam'+color;if(!sprites.has(id)){const c=canvas(96,256),g=c.getContext('2d'),a=g.createLinearGradient(0,0,96,0);for(const [t,v] of [[0,0],[.25,.18],[.5,.62],[.75,.18],[1,0]])a.addColorStop(t,'rgba('+color+','+v+')');g.fillStyle=a;g.fillRect(0,0,96,256);g.globalCompositeOperation='destination-in';const b=g.createLinearGradient(0,0,0,256);b.addColorStop(0,'#000');b.addColorStop(.35,'#000b');b.addColorStop(1,'#0000');g.fillStyle=b;g.fillRect(0,0,96,256);sprites.set(id,c);}
    return sprites.get(id);
  }
  function light(ctx,x,y,r,color,a){if(a<=0)return;ctx.globalAlpha=Math.min(1,a);ctx.drawImage(glow(color),x-r,y-r,r*2,r*2);}

  // Read the painted background once: where is water, foliage, blossom, crystal and lantern light?
  function analyse(im,tile){
    const c=canvas(GW,GH),g=c.getContext('2d',{willReadFrequently:true}),iw=im.naturalWidth||im.width,ih=im.naturalHeight||im.height;
    const src=tile?[tile[0]*iw/2,tile[1]*ih/2,iw/2,ih/2]:[0,0,iw,ih];
    g.drawImage(im,...src,0,0,GW,GH);
    const d=g.getImageData(0,0,GW,GH).data,kind=new Uint8Array(GW*GH),lum=new Float32Array(GW*GH),water=[],lamps=[];
    const mask=(test)=>{const m=canvas(GW,GH),q=m.getContext('2d'),o=q.createImageData(GW,GH);let n=0;for(let i=0;i<kind.length;i++)if(test(i)){o.data[i*4+3]=255;n++;}q.putImageData(o,0,0);const s=canvas(GW,GH),t=s.getContext('2d');t.filter='blur(1.4px)';t.drawImage(m,0,0);return {canvas:s,count:n};};
    for(let i=0;i<kind.length;i++){
      const r=d[i*4],gr=d[i*4+1],b=d[i*4+2],y=Math.floor(i/GW);lum[i]=(r+gr+b)/3;
      if(b>r+(SNOW.includes(region)?72:38)&&gr>r+26&&y>24)kind[i]=1;
      else if(r>gr+48&&r>120&&b>gr-12)kind[i]=3;
      else if(b>gr+32&&r>gr+4)kind[i]=4;
      else if(gr>r+9&&gr>b+22)kind[i]=2;
      else if(r>238&&gr>178&&b<178&&r-b>78)kind[i]=5;
      else if(r>185&&gr>150&&r>b+45)kind[i]=6;
      else if(SNOW.includes(region)&&lum[i]>185)kind[i]=7;
    }
    // Blue that hangs together with the top edge is sky, not water.
    const sky=[];for(let x=0;x<GW;x++)for(let y=0;y<28;y++){const i=y*GW+x;if(d[i*4+2]>d[i*4]+18){kind[i]=0;if(y===27)sky.push(i+GW);}}
    while(sky.length){const i=sky.pop();if(i<0||i>=GW*Math.floor(GH*.36)||kind[i]!==1)continue;kind[i]=0;sky.push(i+GW,i-1,i+1);}
    for(let i=0;i<kind.length;i++)if(kind[i]===1)water.push(i);
    // Isolated bright warm spots are lanterns; broad bright areas such as sand are not.
    const spots=[];
    for(let y=3;y<GH*.6;y++)for(let x=3;x<GW-3;x++){const i=y*GW+x;if(kind[i]!==5)continue;let sum=0,n=0,wide=0;for(let a=0;a<12;a++){const X=Math.round(x+Math.cos(a/12*TAU)*9),Y=Math.round(y+Math.sin(a/12*TAU)*9);if(X>=0&&Y>=0&&X<GW&&Y<GH){sum+=lum[Y*GW+X];n++;if(kind[Y*GW+X]>4)wide++;}}const contrast=lum[i]-sum/n;if(contrast>52&&wide<5)spots.push([contrast,x,y]);}
    spots.sort((a,b)=>b[0]-a[0]);
    for(const [,x,y] of spots){if(lamps.length>=18)break;if(lamps.every(l=>Math.hypot(l.x/CELL-x,l.y/CELL-y)>11))lamps.push({x:x*CELL,y:y*CELL,seed:Math.random()*9});}
    return {im,src,kind,water,lamps,wet:mask(i=>kind[i]===1),leaf:mask(i=>kind[i]===2&&(i/GW<GH*.44||i%GW<GW*.1||i%GW>GW*.9))};
  }
  function kindAt(x,y){
    if(!world)return 0;const cx=Math.round(x/CELL),cy=Math.round(y/CELL),count=[0,0,0,0,0,0,0,0];
    for(let a=-2;a<=2;a++)for(let b=-2;b<=2;b++){const X=cx+a,Y=cy+b;if(X>=0&&Y>=0&&X<GW&&Y<GH)count[world.kind[Y*GW+X]]++;}
    let best=0;for(let i=1;i<8;i++)if(count[i]>count[best]||best===0&&count[i]>7)best=i;return best;
  }
  function enter(key,im,tile){
    const id=key+(tile||'');region=key;bits=[];rings=[];flares=[];star=null;
    if(!cache.has(id)){let w=null;try{w=analyse(im,tile);}catch{/* The scene still works without reading the picture. */}if(cache.size>5)cache.delete(cache.keys().next().value);cache.set(id,w);}
    world=cache.get(id);critters=[];nextFish=0;
    if(!INDOOR.includes(key)&&!SNOW.includes(key)&&key!=='tutorial')for(let i=0;i<7;i++)critters.push({x:rand(90,W-90),y:rand(150,460),tx:rand(90,W-90),ty:rand(150,460),hue:pick(CAVES.includes(key)||SEA.includes(key)?[185,265,300]:[42,18,205,320]),seed:rand(0,99),scare:0});
  }
  function bit(o){if(bits.length>420)bits.shift();bits.push({vx:0,vy:0,g:0,life:1,age:0,size:3,spin:rand(-4,4),rot:rand(0,TAU),shape:'dot',color:'255,236,160',...o});}
  const burst=(x,y,n,make)=>{for(let i=0;i<n;i++)bit({x,y,...make(i/n*TAU)});};
  function sparkle(x,y,color='255,232,140',n=16){burst(x,y,n,a=>({vx:Math.cos(a)*rand(20,90),vy:Math.sin(a)*rand(20,80)-30,g:60,life:rand(.5,1.1),size:rand(2,5),shape:'star',color}));}
  function petals(x,y,colors,n=14,shape='petal'){burst(x,y,n,()=>({vx:rand(-60,60),vy:rand(-90,-10),g:70,life:rand(1.2,2.4),size:rand(3,6),shape,sway:rand(1,3),color:pick(colors)}));}
  function ripple(x,y,strong=false){for(let i=0;i<3;i++)rings.push({x,y,age:-i*.18,life:1.2,size:strong?46:30});burst(x,y,strong?14:7,()=>({vx:rand(-45,45),vy:rand(-120,-50),g:260,life:.6,size:rand(1.5,3),color:'205,246,255'}));}
  function fish(x,y){const dir=Math.random()<.5?-1:1;bit({x:x-dir*20,y,vx:dir*46,vy:-135,g:300,life:.92,size:11,shape:'fish',color:pick(['255,150,74','255,205,92','236,108,96']),dir});ripple(x-dir*20,y);setTimeout(()=>{if(world)ripple(x+dir*22,y+3);},880);}

  /** The player touched the scenery. Returns a short description when something reacted. */
  function touch(x,y){
    const c=critters.find(v=>Math.hypot(v.x-x,v.y-y)<26);
    if(c){sparkle(c.x,c.y,'255,240,170',14);Object.assign(c,{tx:rand(90,W-90),ty:rand(110,300),scare:2.4});tone(988,.2);return 'critter';}
    if(star&&Math.hypot(star.x-x,star.y-y)<60){sparkle(star.x,star.y,'205,228,255',34);star=null;tone(1175,.6);return 'star';}
    const lamp=world?.lamps.find(l=>Math.hypot(l.x-x,l.y-y)<30);
    if(lamp){flares.push({x:lamp.x,y:lamp.y,age:0});sparkle(lamp.x,lamp.y,'255,214,110',18);tone(784,.35);return 'lamp';}
    const k=kindAt(x,y);
    if(k===1){if(Math.random()<.55)fish(x,y);else ripple(x,y,true);tone(620,.2);return 'water';}
    if(k===3){petals(x,y,['255,176,196','255,214,224','250,128,150']);tone(880,.2);return 'blossom';}
    if(k===4){sparkle(x,y,'206,164,255',22);rings.push({x,y,age:0,life:.9,size:34,color:'214,180,255'});tone(1047,.5);return 'crystal';}
    if(k===2){petals(x,y,['150,205,88','108,168,62','198,226,120'],y<290?14:6,'leaf');tone(392,.1);return 'leaf';}
    if(k===7){petals(x,y,['255,255,255','225,241,255'],12,'dot');return 'snow';}
    if(y>330)dust(x,y,5);return '';
  }
  function dust(x,y,n=2){if(calm)return;const wet=kindAt(x,y);for(let i=0;i<n;i++)bit({x:x+rand(-8,8),y:y+rand(-2,2),vx:rand(-16,16),vy:rand(-22,-6),g:18,life:rand(.35,.7),size:rand(2,4.5),color:wet===1?'205,246,255':wet===2?'188,214,130':wet===7?'255,255,255':'232,208,160',alpha:.55});}

  function sway(ctx,mask,amp,speed,freq,now,from,to){
    const k=layer.width/W,[sx,sy,sw,sh]=world.src,band=6;
    lc.globalCompositeOperation='copy';lc.globalAlpha=1;lc.drawImage(mask,0,0,layer.width,layer.height);lc.globalCompositeOperation='source-in';
    // Clip once to the mask, then shift narrow bands of the original painting.
    const paint=canvasBands;paint.clearRect(0,0,bands.width,bands.height);
    for(let y=from;y<to;y+=band){const off=Math.sin(now*speed+y*freq)*amp+Math.sin(now*speed*.6+y*freq*2.3)*amp*.5;paint.drawImage(world.im,sx,sy+y/H*sh,sw,(band+.7)/H*sh,off*k,y*k,layer.width,(band+.7)*k);}
    lc.drawImage(bands,0,0);lc.globalCompositeOperation='source-over';ctx.globalAlpha=1;ctx.drawImage(layer,0,0,W,H);
  }
  const bands=canvas(layer.width,layer.height),canvasBands=bands.getContext('2d');

  function back(ctx,now,{hour=12,weather='',me}){
    if(!world)return;const night=hour<6||hour>=20,dusk=!night&&(hour>=17||hour<8),indoor=INDOOR.includes(region);
    // Slow computers automatically get the lighter version.
    const gap=now-last;last=now;if(gap<400&&rich){slow=slow*.97+(gap>42?.03:0);if(slow>.6)rich=false;}
    ctx.save();
    if(rich&&!calm){
      if(world.wet.count>260)sway(ctx,world.wet.canvas,2.6,.0021,.11,now,110,H);
      if(!indoor&&world.leaf.count>400)sway(ctx,world.leaf.canvas,1.15,.0012,.018,now,0,H);
    }
    if(!calm&&world.water.length>260){
      ctx.globalCompositeOperation='lighter';
      for(let i=0;i<34;i++){const cycle=Math.floor(now/1500+i*.37),t=(now/1500+i*.37)%1,at=world.water[(i*7919+cycle*6151)%world.water.length],a=Math.sin(t*Math.PI);ctx.globalAlpha=a*(night?.45:.75);ctx.fillStyle=night?'#bfe0ff':'#ffffff';const x=at%GW*CELL,y=Math.floor(at/GW)*CELL,s=1+a*3.4;ctx.beginPath();ctx.moveTo(x-s*2,y);ctx.lineTo(x,y-s*.5);ctx.lineTo(x+s*2,y);ctx.lineTo(x,y+s*.5);ctx.fill();}
      if(now>nextFish){if(nextFish&&Math.random()<.7){const at=pick(world.water);if(Math.floor(at/GW)*CELL>190)fish(at%GW*CELL,Math.floor(at/GW)*CELL);}nextFish=now+rand(5000,10000);}
    }
    ctx.globalCompositeOperation='lighter';
    if(!indoor&&!CAVES.includes(region)&&!night&&!['rain','storm','mist'].includes(weather)){
      for(let i=0;i<5;i++){const a=(.05+.045*Math.sin(now/2600+i*1.9))*(dusk?1.5:1),x=70+i*205+Math.sin(now/5200+i)*24;if(a<=0)continue;ctx.save();ctx.translate(x,-20);ctx.rotate(.27);ctx.globalAlpha=Math.min(1,a*3.4);ctx.drawImage(beam(dusk?'255,190,110':'255,246,205'),-65-i%2*25,0,130+i%2*50,560);ctx.restore();}
    }
    const power=night?1:dusk||indoor||CAVES.includes(region)?.6:.3;
    for(const l of world.lamps){const f=calm?1:.86+Math.sin(now/310+l.seed*7)*.08+Math.sin(now/97+l.seed*3)*.05;light(ctx,l.x,l.y,(night?78:54)*f,'255,190,92',power*.62*f);light(ctx,l.x,l.y,20*f,'255,240,190',power*.7);if(night&&l.y>150)light(ctx,l.x,l.y+90,95,'255,176,84',.13);}
    if(CAVES.includes(region)||SEA.includes(region)||STARS.includes(region))for(let i=0;i<5;i++)light(ctx,130+i*178,190+Math.sin(now/1900+i*2)*34,130,i%2?'150,120,255':'90,220,235',.14+.05*Math.sin(now/1300+i));
    if(night&&me&&!indoor)light(ctx,me.x,me.y-34,120,'255,214,150',.2);
    ctx.restore();
  }

  function wings(ctx,c,now){
    const flap=Math.abs(Math.sin(now/85+c.seed)),dir=c.tx<c.x?-1:1;ctx.save();ctx.translate(c.x,c.y);ctx.rotate(dir*.25);ctx.globalAlpha=.95;
    for(const s of [-1,1]){ctx.save();ctx.scale(s*(.25+flap*.75),1);ctx.fillStyle='hsl('+c.hue+' 92% 66%)';ctx.beginPath();ctx.ellipse(5.4,-3.4,5.6,4.6,-.6,0,TAU);ctx.fill();ctx.fillStyle='hsl('+(c.hue+18)+' 88% 52%)';ctx.beginPath();ctx.ellipse(4,3,3.8,3.2,.6,0,TAU);ctx.fill();ctx.fillStyle='#fff9e0cc';ctx.beginPath();ctx.arc(6.6,-4,1.3,0,TAU);ctx.fill();ctx.restore();}
    ctx.fillStyle='#432d1c';ctx.beginPath();ctx.ellipse(0,0,1.2,5,0,0,TAU);ctx.fill();ctx.restore();
  }
  function shape(ctx,b){
    ctx.fillStyle='rgb('+b.color+')';const s=b.size;
    if(b.shape==='dot'){ctx.beginPath();ctx.arc(0,0,s,0,TAU);ctx.fill();return;}
    if(b.shape==='star'){ctx.beginPath();for(let i=0;i<8;i++){const r=i%2?s*.34:s,a=i/8*TAU;ctx.lineTo(Math.cos(a)*r,Math.sin(a)*r);}ctx.fill();return;}
    if(b.shape==='fish'){ctx.rotate(-b.rot);ctx.scale(b.dir,1);ctx.rotate(Math.atan2(b.vy,46)*.8);ctx.beginPath();ctx.ellipse(0,0,s,s*.46,0,0,TAU);ctx.fill();ctx.beginPath();ctx.moveTo(-s*.7,0);ctx.lineTo(-s*1.5,-s*.5);ctx.lineTo(-s*1.5,s*.5);ctx.fill();ctx.fillStyle='#fff6';ctx.beginPath();ctx.ellipse(0,s*.18,s*.7,s*.16,0,0,TAU);ctx.fill();ctx.fillStyle='#2b2018';ctx.beginPath();ctx.arc(s*.55,-s*.1,1.3,0,TAU);ctx.fill();return;}
    ctx.scale(1,.4+.6*Math.abs(Math.sin(b.age*4+b.spin)));ctx.beginPath();ctx.moveTo(-s,0);ctx.quadraticCurveTo(0,-s*.9,s,0);ctx.quadraticCurveTo(0,s*.9,-s,0);ctx.fill();
  }
  function front(ctx,now,dt,{hour=12,weather='',me}){
    const night=hour<6||hour>=20,indoor=INDOOR.includes(region);ctx.save();
    if(!calm){
      for(const c of critters){
        const near=[me,pointer].filter(Boolean).find(p=>Math.hypot(p.x-c.x,(p.y-(p===me?40:0))-c.y)<42);if(near&&c.scare<=0){c.scare=1.3;c.tx=Math.max(60,Math.min(W-60,c.x+(c.x-near.x)*5+rand(-50,50)));c.ty=Math.max(110,Math.min(470,c.y-rand(40,130)));}
        c.scare=Math.max(0,c.scare-dt);const dx=c.tx-c.x,dy=c.ty-c.y,d=Math.hypot(dx,dy)||1,v=c.scare?125:26;if(d<14){c.tx=rand(80,W-80);c.ty=rand(140,470);}
        c.x+=dx/d*v*dt+Math.sin(now/420+c.seed)*.35;c.y+=dy/d*v*dt+Math.cos(now/330+c.seed)*.45;
        if(night||CAVES.includes(region)||SEA.includes(region)){ctx.globalCompositeOperation='lighter';const f=.55+.45*Math.sin(now/480+c.seed*3),col=night&&!CAVES.includes(region)?'214,255,130':'140,226,255';light(ctx,c.x,c.y,26,col,f*.8);light(ctx,c.x,c.y,7,'255,255,225',f);ctx.globalCompositeOperation='source-over';}else{ctx.globalAlpha=1;wings(ctx,c,now);}
      }
      // Drifting weather of each area.
      const theme=SNOW.includes(region)?'snow':SEA.includes(region)?'bubble':LEAVES.includes(region)?'leaf':CAVES.includes(region)||indoor||STARS.includes(region)?'mote':'petal',count=theme==='snow'?46:theme==='mote'?26:14;
      for(let i=0;i<count;i++){
        const s=(i*37%10)/10,sp=theme==='snow'?.03:theme==='bubble'?-.028:theme==='mote'?-.004:.016,x=((i*137+now*(theme==='mote'?.002:.011)*(1+s)+Math.sin(now/1500+i)*26)%(W+40)+W+40)%(W+40)-20,y=((i*83+now*sp*(1+s))%(H+40)+H+40)%(H+40)-20;
        ctx.save();ctx.translate(x,y);
        if(theme==='snow'){ctx.globalAlpha=.55+.4*s;ctx.fillStyle='#fff';ctx.beginPath();ctx.arc(0,0,1.3+s*2.6,0,TAU);ctx.fill();}
        else if(theme==='bubble'){ctx.globalAlpha=.55;ctx.strokeStyle='#d9fbff';ctx.lineWidth=1.2;ctx.beginPath();ctx.arc(0,0,3+s*5,0,TAU);ctx.stroke();ctx.fillStyle='#fff';ctx.beginPath();ctx.arc(-1-s,-1-s*2,1.1,0,TAU);ctx.fill();}
        else if(theme==='mote'){ctx.globalCompositeOperation='lighter';light(ctx,0,0,5+s*7,STARS.includes(region)?'190,214,255':CAVES.includes(region)?'206,170,255':'255,226,150',.35+.35*Math.sin(now/700+i));}
        else{ctx.globalAlpha=.85;ctx.rotate(now/900+i);shape(ctx,{shape:'petal',size:4+s*3,age:now/1000+i,spin:i,color:theme==='leaf'?(i%2?'176,206,92':'226,176,72'):(i%2?'255,196,210':'255,226,232')});}
        ctx.restore();
      }
      if(night&&!indoor&&!CAVES.includes(region)&&!SEA.includes(region)){if(!star&&now>nextStar){if(nextStar)star={x:rand(200,W-60),y:rand(10,60),age:0};nextStar=now+rand(9000,17000);}}
      if(star){star.age+=dt;star.x-=250*dt;star.y+=85*dt;ctx.globalCompositeOperation='lighter';const a=Math.max(0,1-star.age/1.6),g=ctx.createLinearGradient(star.x,star.y,star.x+110,star.y-38);g.addColorStop(0,'rgba(235,245,255,'+a+')');g.addColorStop(1,'rgba(200,225,255,0)');ctx.globalAlpha=1;ctx.strokeStyle=g;ctx.lineWidth=2.6;ctx.beginPath();ctx.moveTo(star.x,star.y);ctx.lineTo(star.x+110,star.y-38);ctx.stroke();light(ctx,star.x,star.y,20,'235,245,255',a);if(a<=0)star=null;ctx.globalCompositeOperation='source-over';}
    }
    for(let i=rings.length-1;i>=0;i--){const r=rings[i];r.age+=dt;if(r.age>r.life){rings.splice(i,1);continue;}if(r.age<0)continue;const t=r.age/r.life;ctx.globalAlpha=(1-t)*.85;ctx.strokeStyle='rgb('+(r.color||'228,252,255')+')';ctx.lineWidth=2.4*(1-t)+.4;ctx.beginPath();ctx.ellipse(r.x,r.y,r.size*t,r.size*t*.42,0,0,TAU);ctx.stroke();}
    ctx.globalCompositeOperation='lighter';
    for(let i=flares.length-1;i>=0;i--){const f=flares[i];f.age+=dt;const t=f.age/1.6;if(t>1){flares.splice(i,1);continue;}light(ctx,f.x,f.y,70+t*110,'255,206,110',(1-t)*.9);}
    ctx.globalCompositeOperation='source-over';
    for(let i=bits.length-1;i>=0;i--){const b=bits[i];b.age+=dt;if(b.age>b.life){bits.splice(i,1);continue;}b.vy+=b.g*dt;b.x+=b.vx*dt+(b.sway?Math.sin(b.age*5+b.spin)*b.sway*.4:0);b.y+=b.vy*dt;b.rot+=b.spin*dt;ctx.save();ctx.translate(b.x,b.y);ctx.rotate(b.rot);ctx.globalAlpha=Math.min(1,(1-b.age/b.life)*1.8)*(b.alpha||1);shape(ctx,b);ctx.restore();}
    ctx.restore();
  }
  // Round, softly glowing marker for things the panda can use.
  function badge(ctx,x,y,r,icon,color,now,{active=false,dim=false}={}){
    ctx.save();const by=calm?0:Math.sin(now/520+x)*2.2;y+=by;if(active)r*=1.18;
    if(!dim){ctx.globalCompositeOperation='lighter';light(ctx,x,y,r*(active?3.1:2.3),'255,226,140',active?.75:.38);ctx.globalCompositeOperation='source-over';}
    ctx.globalAlpha=dim?.72:1;ctx.fillStyle='#4a2b12';ctx.beginPath();ctx.arc(x,y+1.5,r+2.4,0,TAU);ctx.fill();ctx.fillStyle='#f4c85d';ctx.beginPath();ctx.arc(x,y,r+1,0,TAU);ctx.fill();
    const g=ctx.createRadialGradient(x-r*.35,y-r*.45,1,x,y,r);g.addColorStop(0,'#fffdf0');g.addColorStop(1,color);ctx.fillStyle=g;ctx.beginPath();ctx.arc(x,y,r-1,0,TAU);ctx.fill();
    ctx.globalAlpha=1;ctx.font='700 '+Math.round(r*1.12)+'px Fredoka,system-ui,sans-serif';ctx.textAlign='center';ctx.textBaseline='middle';ctx.fillStyle='#4a2b12';ctx.fillText(icon,x,y+.5);ctx.restore();
  }
  function halo(ctx,x,y,r,color,a){ctx.save();ctx.globalCompositeOperation='lighter';light(ctx,x,y,r,color,a);ctx.restore();}
  function ember(x,y){bit({x,y,vx:rand(-10,10),vy:rand(-50,-25),g:-8,life:rand(.8,1.6),size:rand(1,2.4),color:'255,190,90'});}
  return {halo,ember,enter,back,front,touch,sparkle,dust,badge,point:p=>{pointer=p;},get rich(){return rich;},set rich(v){rich=v;slow=0;},lamps:()=>world?.lamps||[],kindAt};
};
