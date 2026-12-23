(() => {
  'use strict';
  const base = new URL('.', document.currentScript.src);
  const W=960,H=600;
  // Alpha-bound crops measured from the original, unmodified 1241×1267 sheet.
  // Align every pose by its soles instead of the nominal grid to remove sprite jitter.
  const FRAMES=[
    [[95,26,175,255],[390,26,173,257],[682,27,173,256],[973,27,172,249]],
    [[90,342,178,258],[381,344,172,255],[670,344,171,256],[963,344,169,255]],
    [[92,661,169,259],[392,661,165,256],[684,661,169,260],[980,661,167,257]],
    [[90,980,176,258],[387,981,172,256],[682,981,172,259],[974,980,172,253]]
  ];
  const IDLE_FRAMES=[[149,39,346,532],[742,49,342,520],[151,654,341,524],[733,655,349,526]];
  const TONES={classic:null,mint:162,sunset:12,night:263};
  const SITES=[
    {key:'spring',x:250,y:366,hitX:244,hitY:310,label:'Quellstein'},
    {key:'garden',x:720,y:440,hitX:726,hitY:366,label:'Saatgarten'},
    {key:'lantern',x:635,y:263,hitX:636,hitY:202,label:'Laternenhain'}
  ];
  // Artwork-aligned ground footprints. These are client-side navigation constraints,
  // not a server-side collision or anti-cheat system.
  const OBSTACLES=[
    {x:142,y:238,w:194,h:114}, {x:523,y:126,w:220,h:119},
    {x:615,y:283,w:234,h:131}, {x:85,y:180,w:51,h:40}
  ];
  const clamp=(n,min,max)=>Math.min(max,Math.max(min,n));
  function loadImage(path){
    return new Promise((resolve,reject)=>{
      const img=new Image();
      img.onload=()=>resolve(img);img.onerror=()=>reject(Error('Grafik konnte nicht geladen werden: '+path));
      img.src=new URL(path,base).href;
    });
  }
  function hue(r,g,b){
    r/=255;g/=255;b/=255;const max=Math.max(r,g,b),min=Math.min(r,g,b),d=max-min,l=(max+min)/2;
    if(d===0)return [0,0,l];
    let h=max===r?(g-b)/d+(g<b?6:0):max===g?(b-r)/d+2:(r-g)/d+4;
    return [h*60,d/(1-Math.abs(2*l-1)),l];
  }
  function rgb(h,s,l){
    const c=(1-Math.abs(2*l-1))*s,x=c*(1-Math.abs((h/60)%2-1)),m=l-c/2;
    const a=h<60?[c,x,0]:h<120?[x,c,0]:h<180?[0,c,x]:h<240?[0,x,c]:h<300?[x,0,c]:[c,0,x];
    return a.map(v=>Math.round((v+m)*255));
  }
  // Runtime palette swaps in the scarf band only; original PNG is not edited.
  function palette(sheet, target, frames=FRAMES){
    if(target===null)return sheet;
    const c=document.createElement('canvas');c.width=sheet.naturalWidth;c.height=sheet.naturalHeight;
    const x=c.getContext('2d',{willReadFrequently:true});x.drawImage(sheet,0,0);
    const im=x.getImageData(0,0,c.width,c.height),p=im.data;
    for(const row of frames)for(const [sx,sy,sw,sh] of row){
      for(let y=sy+Math.floor(sh*.43);y<sy+Math.floor(sh*.67);y++){
        for(let xx=sx;xx<sx+sw;xx++){
          const i=(y*c.width+xx)*4;if(p[i+3]<120)continue;
          const [h,s,l]=hue(p[i],p[i+1],p[i+2]);
          if(h<48||h>104||s<.19||l<.17||l>.78)continue;
          const [r,g,b]=rgb((target+(h-67)*.65+360)%360,Math.min(.62,s*.94),l);
          p[i]=r;p[i+1]=g;p[i+2]=b;
        }
      }
    }
    x.putImageData(im,0,0);return c;
  }
  function drawIdle(ctx,skins,style,row,x,y,height){
    const [sx,sy,sw,sh]=IDLE_FRAMES[row];const w=height*sw/sh;ctx.drawImage(skins[style]||skins.classic,sx,sy,sw,sh,x-w/2,y-height,w,height);
  }
  function sprite(ctx,skins,style,row,frame,x,y,height){
    const [sx,sy,sw,sh]=FRAMES[row][frame];
    const pad=4, aw=sw+pad*2,ah=sh+pad*2, w=height*aw/ah;
    ctx.drawImage(skins[style]||skins.classic,sx-pad,sy-pad,aw,ah,x-w/2,y-height,w,height);
  }
  const canvas=document.getElementById('pandoki-game') || document.getElementById('pandoki-preview');
  const portraits=Array.from(document.querySelectorAll('canvas[data-avatar-style]'));
  if(!canvas&&!portraits.length)return;
  const preview=canvas?.dataset.preview==='true';
  const status=s=>{const el=document.getElementById('game-status');if(el)el.textContent=s;};
  let assets;
  async function boot(){
    const sheet=await loadImage('art/panda-walk.png');
    if(sheet.naturalWidth!==1241||sheet.naturalHeight!==1267)throw Error('Das Spriteblatt hat nicht die erwartete Größe.');
    const skins={classic:sheet};
    for(const key of ['mint','sunset','night'])skins[key]=palette(sheet,TONES[key]);
    const idle=await loadImage('art/panda-idle.png'),idleSkins={classic:idle};for(const key of ['mint','sunset','night'])idleSkins[key]=palette(idle,TONES[key],IDLE_FRAMES.map(f=>[f]));
    for(const el of portraits){
      const ctx=el.getContext('2d');ctx.clearRect(0,0,el.width,el.height);
      ctx.beginPath();ctx.ellipse(el.width/2,el.height-14,42,9,0,0,Math.PI*2);ctx.fillStyle='#324a2924';ctx.fill();
      drawIdle(ctx,idleSkins,el.dataset.avatarStyle,0,el.width/2,el.height-13,el.height-14);
    }
    if(!canvas)return;
    const bg=await loadImage('art/bamboo-glade.png');assets={bg,skins,idleSkins};start();
  }

  function pointOK(p){
    return p.x>=85&&p.x<=875&&p.y>=180&&p.y<=535&&!OBSTACLES.some(o=>p.x>=o.x&&p.x<=o.x+o.w&&p.y>=o.y&&p.y<=o.y+o.h);
  }
  function lineOK(a,b){
    const n=Math.max(1,Math.ceil(Math.hypot(a.x-b.x,a.y-b.y)/7));
    for(let i=1;i<=n;i++){const t=i/n;if(!pointOK({x:a.x+(b.x-a.x)*t,y:a.y+(b.y-a.y)*t}))return false;}
    return true;
  }
  const STEP=19, MINX=90,MINY=182,COLS=42,ROWS=19;
  const nodes=Array.from({length:COLS*ROWS},(_,id)=>({id,x:MINX+(id%COLS)*STEP,y:MINY+Math.floor(id/COLS)*STEP})).filter(pointOK);
  const grid=new Map(nodes.map(n=>[n.id,n]));
  function nearest(p){
    return nodes.reduce((best,n)=>!best||Math.hypot(n.x-p.x,n.y-p.y)<Math.hypot(best.x-p.x,best.y-p.y)?n:best,null);
  }
  function pathfind(start,target){
    target={x:Math.round(clamp(target.x,85,875)),y:Math.round(clamp(target.y,180,535))};
    const goal=pointOK(target)?target:nearest(target);
    if(lineOK(start,goal))return [goal];
    const a=nearest(start),b=nearest(goal);if(!a||!b)return [];
    const open=[a.id],cost=new Map([[a.id,0]]),parent=new Map(),heur=id=>Math.hypot(grid.get(id).x-b.x,grid.get(id).y-b.y);
    const seen=new Set();
    while(open.length){
      open.sort((u,v)=>cost.get(u)+heur(u)-cost.get(v)-heur(v));
      const id=open.shift();if(seen.has(id))continue;seen.add(id);
      if(id===b.id){
        const result=[];let cur=id;
        while(cur!==a.id){result.unshift(grid.get(cur));cur=parent.get(cur);}
        if(Math.hypot(a.x-start.x,a.y-start.y)>6)result.unshift(a);
        if(Math.hypot(goal.x-b.x,goal.y-b.y)>3)result.push(goal);
        if(!result.length)return [goal];
        // Smooth grid paths by skipping waypoints with unobstructed line of sight.
        const smooth=[];let at=start,i=0;
        while(i<result.length){
          let far=i;for(let j=i+1;j<result.length;j++){if(lineOK(at,result[j]))far=j;else break;}
          smooth.push(result[far]);at=result[far];i=far+1;
        }
        return smooth;
      }
      const node=grid.get(id);
      for(const [dx,dy] of [[1,0],[-1,0],[0,1],[0,-1],[1,1],[1,-1],[-1,1],[-1,-1]]){
        const col=id%COLS+dx,row=Math.floor(id/COLS)+dy;
        if(col<0||col>=COLS||row<0||row>=ROWS)continue;
        const next=grid.get(row*COLS+col);
        if(!next||seen.has(next.id)||!lineOK(node,next))continue;
        const g=cost.get(id)+Math.hypot(dx,dy)*STEP;
        if(g<(cost.get(next.id)??Infinity)){cost.set(next.id,g);parent.set(next.id,id);open.push(next.id);}
      }
    }
    return [];
  }
  function start(){
    const ctx=canvas.getContext('2d');
    ctx.imageSmoothingEnabled=true;ctx.imageSmoothingQuality='high';
    const meId=Number(canvas.dataset.userId||0);
    const state={me:{id:meId,x:480,y:440,coins:0,level:1},players:[],claimed:new Set(),path:[],goal:null,claim:null};
    const viz=new Map();
    const el=id=>document.getElementById(id);
    let lastFrame=performance.now(),lastFetch=0,busy=false,stopped=false,lastEmote=0;
    function ellipse(x,y,rx,ry,c){ctx.beginPath();ctx.ellipse(x,y,rx,ry,0,0,Math.PI*2);ctx.fillStyle=c;ctx.fill();}
    function rr(x,y,w,h,r,c){ctx.beginPath();ctx.roundRect(x,y,w,h,r);ctx.fillStyle=c;ctx.fill();}
    function text(s,x,y,size,color='#29412d',weight=700){ctx.font=weight+' '+size+'px system-ui,sans-serif';ctx.textAlign='center';ctx.textBaseline='middle';ctx.fillStyle=color;ctx.fillText(String(s),x,y);}
    function width(s,size){ctx.font='700 '+size+'px system-ui,sans-serif';return ctx.measureText(String(s)).width;}
    function scene(now){
      ctx.drawImage(assets.bg,0,0,W,H);
      // Subtle animated ripples in the spring and tiny lantern sparks.
      for(let i=0;i<3;i++){
        const phase=(now/2200+i/3)%1;
        ctx.beginPath();ctx.ellipse(245,310,8+phase*23,2+phase*6,0,0,Math.PI*2);
        ctx.strokeStyle='rgba(232,255,244,'+(.34*(1-phase))+')';ctx.lineWidth=1.5;ctx.stroke();
      }
      for(let i=0;i<8;i++){
        const a=now/1400+i*1.73, x=625+Math.sin(a+i)*36, y=185+Math.cos(a*.81+i)*35;
        ellipse(x,y,1.3,1.3,'rgba(255,244,171,'+(.17+.37*(Math.sin(a)+1)/2)+')');
      }
      if(preview)return;
      SITES.forEach(s=>{
        const done=state.claimed.has(s.key),phase=(Math.sin(now/450+s.x)+1)/2;
        ctx.beginPath();ctx.ellipse(s.x,s.y,19+(done?0:phase*2),9,0,0,Math.PI*2);
        ctx.fillStyle=done?'#d7e8d677':'#fff3b977';ctx.fill();
        ctx.strokeStyle=done?'#52875b':'#f7e08f';ctx.lineWidth=2;ctx.stroke();
        const label=done?'✓ '+s.label:s.label,w=width(label,13)+19;
        rr(s.x-w/2,s.y+9,w,21,10,done?'#e6f0dcf2':'#fff9e2f2');
        text(label,s.x,s.y+20,13,done?'#467443':'#4d592c',700);
      });
      if(state.goal){
        ctx.beginPath();ctx.ellipse(state.goal.x,state.goal.y,11,6,0,0,Math.PI*2);
        ctx.strokeStyle='#f8edbe';ctx.lineWidth=2;ctx.stroke();
      }
    }
    function visual(p,dt,now){
      let v=viz.get(p.id);
      if(!v){v={x:p.x,y:p.y,dir:0,phase:0,ever:now};viz.set(p.id,v);}
      v.ever=now;
      let dx=p.x-v.x,dy=p.y-v.y,d=Math.hypot(dx,dy);
      const moving=d>1.7;
      if(moving){
        v.dir=Math.abs(dx)>Math.abs(dy)*.8?(dx<0?1:2):(dy<0?3:0);
        const step=Math.min(d,dt*(p.id===meId?225:255));v.x+=dx/d*step;v.y+=dy/d*step;
        v.phase+=dt*8.6;
      }else{v.x=p.x;v.y=p.y;v.phase=0;}
      return {...p,x:v.x,y:v.y,row:v.dir,frame:Math.floor(v.phase)%4,moving};
    }
    function drawPlayer(p,now){
      const x=p.x,y=p.y,baseH=76+clamp((y-180)/355,0,1)*18;
      
      ellipse(x,y+1,19+baseH*.035,7,'#253a3150');
      if(!preview&&p.id===meId){
        ctx.beginPath();ctx.ellipse(x,y+2,24,9,0,0,Math.PI*2);ctx.strokeStyle='#f5f2d5a0';ctx.lineWidth=1.8;ctx.stroke();
      }
      if(p.moving)sprite(ctx,assets.skins,p.style,p.row,p.frame,x,y,baseH);else drawIdle(ctx,assets.idleSkins,p.style,p.row,x,y,baseH);
      if(p.name&&!preview){
        const w=Math.min(170,width(p.name,13)+16);
        rr(x-w/2,y+12,w,21,10,'#fffef1e8');text(p.name,x,y+22,13,'#29412d',700);
      }
      if(p.emote){
        const w=Math.min(130,width(p.emote,13)+18);
        rr(x-w/2,y-baseH-28,w,23,9,'#fff8e4f5');text(p.emote,x,y-baseH-17,13,'#47724d',700);
      }
    }
    function frame(now){
      const dt=Math.min((now-lastFrame)/1000,.07);lastFrame=now;
      scene(now);
      const players=state.players.slice();
      if(!preview&&!players.some(p=>p.id===meId))players.push({id:meId,name:canvas.dataset.name,style:canvas.dataset.style,x:state.me.x,y:state.me.y});
      players.map(p=>visual(!preview&&p.id===meId?{...p,x:state.me.x,y:state.me.y}:p,dt,now))
        .sort((a,b)=>a.y-b.y).forEach(p=>drawPlayer(p,now));
      for(const [id,v] of viz)if(now-v.ever>25000)viz.delete(id);
      requestAnimationFrame(frame);
    }
    if(preview){
      state.players=[{id:1,x:444,y:417,style:'classic'},{id:2,x:565,y:465,style:'mint'},{id:3,x:366,y:330,style:'sunset'}];
      requestAnimationFrame(frame);return;
    }
    const token=document.querySelector('meta[name=csrf-token]').content;
    async function api(endpoint,data={}){
      const res=await fetch(endpoint,{method:'POST',credentials:'same-origin',cache:'no-store',headers:{'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':token},body:JSON.stringify(data)});
      if(!res.ok){
        if([401,419,403].includes(res.status)){stopped=true;throw Error('Sitzung oder Zugriff abgelaufen. Lade die Seite neu.');}
        if(res.status===429)throw Error('Einen Moment warten …');
        const body=await res.json().catch(()=>({}));throw Error(res.status===422?(body.message||'Aktion nicht möglich.'):'Verbindung fehlgeschlagen.');
      }
      return res.json();
    }
    function updateHUD(){
      el('coins').textContent=String(state.me.coins);el('level').textContent=String(state.me.level);
      el('online-count').textContent=state.players.length+' sichtbar';
      document.querySelectorAll('[data-quest-state]').forEach(n=>{
        const done=state.claimed.has(n.dataset.questState);n.textContent=done?'✓':'→';n.closest('button').disabled=done;
      });
    }
    async function refresh(){
      const data=await api(canvas.dataset.state);state.me=data.me;state.players=data.players;
      state.claimed=new Set(data.claimed);lastFetch=Date.now();updateHUD();
    }
    function aim(x,y,key=null){
      if(stopped)return;
      const path=pathfind(state.me,{x,y});
      if(!path.length){status('Diesen Ort kannst du nicht direkt erreichen.');return;}
      state.path=path;state.goal=path[path.length-1];state.claim=key;
      status('Dein Panda macht sich auf den Weg …');
    }
    async function tick(){
      if(busy||stopped||document.hidden)return;
      busy=true;
      try{
        if(Date.now()-lastFetch>1750)await refresh();
        while(state.path.length&&Math.hypot(state.path[0].x-state.me.x,state.path[0].y-state.me.y)<=4)state.path.shift();
        if(state.path.length){
          const q=state.path[0],p=await api(canvas.dataset.move,{x:Math.round(q.x),y:Math.round(q.y)});
          state.me.x=p.x;state.me.y=p.y;
        }else if(state.goal){
          const key=state.claim;state.claim=null;state.goal=null;
          if(key&&!state.claimed.has(key)){
            const r=await api(canvas.dataset.claim,{landmark:key});state.me.coins=r.coins;state.me.level=r.level;
            if(r.awarded){state.claimed.add(key);status('Entdeckt! Deine Belohnung wurde gespeichert.');}
            else status('Diesen Fund hast du bereits entdeckt.');
            updateHUD();await refresh();
          }else status('Du bist angekommen.');
        }else if(el('game-status').textContent.startsWith('Verbindung wird'))status('Verbunden. Willkommen auf der Lichtung!');
      }catch(e){status(e.message||'Verbindung fehlgeschlagen.');}
      finally{busy=false;}
    }
    canvas.addEventListener('pointerdown',e=>{
      const rect=canvas.getBoundingClientRect();const x=(e.clientX-rect.left)*W/rect.width,y=(e.clientY-rect.top)*H/rect.height;
      const site=SITES.find(s=>!state.claimed.has(s.key)&&(Math.hypot(s.x-x,s.y-y)<44||Math.hypot(s.hitX-x,s.hitY-y)<66));
      if(site)aim(site.x,site.y,site.key);else aim(x,y);
    });
    canvas.addEventListener('keydown',e=>{
      const dir={ArrowUp:[0,-55],ArrowDown:[0,55],ArrowLeft:[-55,0],ArrowRight:[55,0]}[e.key];if(!dir)return;
      e.preventDefault();aim(state.me.x+dir[0],state.me.y+dir[1]);
    });
    document.querySelectorAll('[data-site]').forEach(node=>node.addEventListener('click',()=>{
      const s=SITES.find(x=>x.key===node.dataset.site);if(s)aim(s.x,s.y,s.key);
    }));
    document.querySelectorAll('[data-emote]').forEach(node=>node.addEventListener('click',async()=>{
      if(stopped)return;if(Date.now()-lastEmote<1500||busy){status('Einen kleinen Moment warten, dann erneut versuchen.');return;}lastEmote=Date.now();busy=true;
      try{await api(canvas.dataset.emote,{emote:node.dataset.emote});await refresh();status('Emote gesendet.');}catch(e){status(e.message);}finally{busy=false;}
    }));
    document.querySelectorAll('[data-open-dialog]').forEach(node=>{node.disabled=false;});
    requestAnimationFrame(frame);tick();setInterval(tick,290);
  }
  boot().catch(err=>{
    status(err.message);if(canvas){const ctx=canvas.getContext('2d');ctx.fillStyle='#d5e0bb';ctx.fillRect(0,0,W,H);ctx.fillStyle='#385a3a';ctx.font='20px system-ui';ctx.textAlign='center';ctx.fillText('Die Lichtung konnte nicht geladen werden.',W/2,H/2);}
  });
})();
