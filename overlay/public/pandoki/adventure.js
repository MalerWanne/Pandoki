(() => {
  'use strict';
  const base = new URL('.', document.currentScript.src);
  const W=960,H=600,signs=window.PandokiIcons;
  // Alpha-bound crops measured from the original, unmodified 1241×1267 sheet.
  // Align every pose by its soles instead of the nominal grid to remove sprite jitter.
  const FRAMES=[
    [[95,26,175,255],[390,26,173,257],[682,27,173,256],[973,27,172,249]],
    [[90,342,178,258],[381,344,172,255],[670,344,171,256],[963,344,169,255]],
    [[92,661,169,259],[392,661,165,256],[684,661,169,260],[980,661,167,257]],
    [[90,980,176,258],[387,981,172,256],[682,981,172,259],[974,980,172,253]]
  ];
  const IDLE_FRAMES=[[149,39,346,532],[742,49,342,520],[151,654,341,524],[733,655,349,526]];
  const TONES={classic:null,mint:162,sunset:12,night:263,scarf_amber:28,scarf_ocean:185,scarf_rose:340,scarf_fest:48};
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
  const canvas=document.getElementById('pandoki-adventure');
  if(!canvas)return;
  const $=id=>document.getElementById(id), ctx=canvas.getContext('2d'), catalog=JSON.parse($('adventure-catalog').textContent);
  const {regions,landmarks,items,pets,emotes,games,interactions={},npcs={},story_quests:storyQuests={},treasure_sites:treasureSites={}}=catalog, uid=Number(canvas.dataset.userId);
  const dialog=$('adventure-dialog'), content=$('panel-content'), csrf=document.querySelector('meta[name=csrf-token]').content;
  const nextCfg=$('next-catalog')?JSON.parse($('next-catalog').textContent):{};const fieldCfg=$('field-catalog')?JSON.parse($('field-catalog').textContent):{};const lifeCfg=catalog.life||{};const horizonCfg=$('horizon-catalog')?JSON.parse($('horizon-catalog').textContent):{};let clubHatSheet=null,extraPetSheet=null,horizonPetSheet=null,dokiTrick=null,placementRotation=0;
  const state={tutorialTarget:null,fieldTarget:null,living:{},resourceTarget:null,me:{id:uid,x:480,y:440,region:'glade',room_owner:0,coins:0,level:1,style:canvas.dataset.style},players:[],claimed:new Set(),home:{},panel:null,path:[],target:null,claim:null,interaction:null,completed:new Set(),furnitureTarget:null,npcTarget:null,treasureTarget:null,story:{}};
  const visuals=new Map(), images=new Map(), loading=new Map();let skins=null,idleSkins=null,petSheet=null,furnitureSheet=null,clothesSheet=null,hatSheet=null,activePanel=null,pending=0,queue=Promise.resolve(),lastRefresh=0,stopped=false,placing=null,game=null,race=null,gameTimer=null,guideIndex=0,dialogueAction=null,sound=false,audio=null,soundTimer=null,jumpUntil=0,regionVersion=0,frameLast=performance.now(),placementPreview=null;
  let statusTimer=null;
  const status=s=>{const n=$('game-status');n.textContent=s;n.classList.remove('quiet');clearTimeout(statusTimer);statusTimer=setTimeout(()=>n.classList.add('quiet'),4500);};
  // The painted 960×600 scene always covers the window; the camera follows the own panda.
  const stage=$('adventure-stage'),gameWindow=$('game-window'),cam={k:1,x:0,y:0,w:0,h:0,rs:1,pad:0,ready:false};
  function fitStage(){
    cam.w=gameWindow.clientWidth||W;cam.h=gameWindow.clientHeight||H;cam.k=Math.max(cam.w/W,cam.h/H);cam.ready=false;
    stage.style.width=Math.ceil(W*cam.k)+'px';stage.style.height=Math.ceil(H*cam.k)+'px';
    const rs=clamp(cam.k*(window.devicePixelRatio||1),1,2.5);if(rs!==cam.rs||canvas.width!==Math.round(W*rs)){cam.rs=rs;canvas.width=Math.round(W*rs);canvas.height=Math.round(H*rs);}
    fitChrome();
  }
  function fitChrome(){const low=$('first-steps')?.hidden===false?$('first-steps'):$('game-bottom')?.querySelector('.game-command-bar');const covered=low?cam.h-(low.getBoundingClientRect().top-gameWindow.getBoundingClientRect().top):0;cam.pad=Math.max(0,Math.round(covered-(H-(low===$('first-steps')?505:540))*cam.k));}
  function moveCamera(dt){
    const me=visuals.get(uid)||state.me,x=clamp(cam.w/2-me.x*cam.k,cam.w-W*cam.k,0),y=clamp(cam.h/2-(me.y-45)*cam.k,cam.h-H*cam.k-cam.pad,0),t=cam.ready?Math.min(1,dt*4.5):1;
    cam.x+=(x-cam.x)*t;cam.y+=(y-cam.y)*t;cam.ready=true;stage.style.left=Math.round(cam.x)+'px';stage.style.top=Math.round(cam.y)+'px';
  }
  const flash=s=>{$('panel-message').hidden=!s;$('panel-message').textContent=s||'';};
  const h=(tag,cls,text)=>{const n=document.createElement(tag);if(cls)n.className=cls;if(text!==undefined)signs?signs.put(n,text):n.textContent=text;return n;};
  function button(label,fn,cls='menu-btn',disabled=false){const n=h('button',cls,label);n.type='button';n.disabled=disabled;n.addEventListener('click',async()=>{if(n.disabled)return;n.disabled=true;try{await fn();}catch(e){status(e.message);flash(e.message);}finally{n.disabled=disabled;}});return n;}
  function serial(fn){pending++;const result=queue.then(fn);queue=result.catch(()=>{});return result.finally(()=>{pending--});}
  async function api(endpoint,data={}){
    const res=await fetch(endpoint,{method:'POST',credentials:'same-origin',cache:'no-store',headers:{'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':csrf},body:JSON.stringify(data)});
    const json=await res.json().catch(()=>({}));if(!res.ok){if([401,419].includes(res.status)){stopped=true;throw Error('Sitzung abgelaufen. Lade die Seite neu.');}if(res.status>=500)throw Error('Der Inselserver ist gerade beschäftigt. Versuche es gleich noch einmal.');throw Error(Object.values(json.errors||{})[0]?.[0]||json.message||'Die Aktion konnte nicht ausgeführt werden.');}return json;
  }
  async function art(name){
    if(images.has(name))return images.get(name);
    if(!loading.has(name))loading.set(name,loadImage('art/'+name).then(im=>{images.set(name,im);return im;}).finally(()=>loading.delete(name)));
    return loading.get(name);
  }
  // ---- Cinematic feedback ----
  const quiet=typeof matchMedia==='function'&&matchMedia('(prefers-reduced-motion: reduce)').matches;
  const fx=window.PandokiEffects?.({W,H,calm:quiet,tone:(...a)=>tone(...a)});
  const things=window.PandokiObjects?.({base,calm:quiet,fx});let propLayers=[],spotKey='',spots=new Map();
  function spotOf(key,o){
    const room=state.me.region+'|'+(state.me.home_room||'')+'|'+uid;
    if(things&&spotKey!==room){spotKey=room;const list=localObjects().map(([k,v])=>({key:k,x:v.x,y:v.y,lock:v.hitX!=null}));list.push(...localResources().map(([k,n])=>({key:'r_'+k,x:n.x,y:n.y+4})));spots=things.arrange(list,[...localNpcs(),...fieldPoints().map(p=>({x:p.xy[0],y:p.xy[1]}))]);}
    return spots.get(key)||o;
  }
  try{if(fx&&localStorage.getItem('pandoki-effects')==='0')fx.rich=false;}catch{}
  const fxInfo=()=>({hour:state.living.hour??12,weather:state.living.weather,me:visuals.get(uid)||state.me});
  let earned=null,titleTimer=0;
  function showSceneTitle(){
    const el=$('scene-title');if(!el||state.me.region==='tutorial')return;const r=regions[state.me.region];
    el.replaceChildren(h('strong','',$('world-name').textContent||r.name),h('span','',r.description||''));el.hidden=false;el.classList.remove('play');stage.classList.remove('scene-in');void el.offsetWidth;el.classList.add('play');stage.classList.add('scene-in');
    clearTimeout(titleTimer);titleTimer=setTimeout(()=>{el.hidden=true;stage.classList.remove('scene-in');},2900);
  }
  function pandaSpot(){const v=visuals.get(uid)||state.me;return [cam.x+v.x*cam.k,cam.y+(v.y-60)*cam.k];}
  function floatReward(text,cls,delay=0){const [x,y]=pandaSpot(),n=h('span','fx-reward '+cls,text);n.style.left=x+'px';n.style.top=y+'px';n.style.animationDelay=delay+'ms';$('fx-layer').append(n);setTimeout(()=>n.remove(),1900+delay);}
  function flyCoins(amount){
    if(quiet)return;const [x,y]=pandaSpot(),box=gameWindow.getBoundingClientRect(),to=$('coins').getBoundingClientRect();
    for(let i=0;i<clamp(Math.ceil(amount/3),4,12);i++){const n=h('i','fx-coin');n.style.left=x+'px';n.style.top=y+'px';$('fx-layer').append(n);const mx=(Math.random()-.5)*150,my=-40-Math.random()*90;
      const a=n.animate([{transform:'translate(-50%,-50%) scale(.4)'},{transform:`translate(calc(-50% + ${mx}px),calc(-50% + ${my}px)) scale(1.1)`,offset:.35,easing:'ease-in'},{transform:`translate(calc(-50% + ${to.left-box.left+to.width/2-x}px),calc(-50% + ${to.top-box.top+to.height/2-y}px)) scale(.6)`}],{duration:950+i*55,easing:'ease-out',fill:'both'});a.finished.catch(()=>{}).then(()=>{n.remove();$('coins').parentElement.classList.add('fx-pulse');setTimeout(()=>$('coins').parentElement.classList.remove('fx-pulse'),260);});}
  }
  function celebrate(level){
    const el=$('level-up');if(!el)return;el.replaceChildren(h('i','fx-rays'),h('div','fx-medal',String(level)),h('strong','','Level '+level+'!'),h('span','','Neue Abenteuer warten auf dich'));
    if(!quiet)for(let i=0;i<46;i++){const c=h('i','fx-confetti');c.style.cssText=`left:${Math.random()*100}%;background:hsl(${Math.random()*360} 85% 62%);animation-delay:${Math.random()*.7}s;animation-duration:${1.9+Math.random()*1.5}s;--drift:${(Math.random()-.5)*160}px`;el.append(c);}
    el.hidden=false;[523,659,784,1047].forEach((f,i)=>setTimeout(()=>tone(f,.4),i*130));clearTimeout(celebrate.timer);celebrate.timer=setTimeout(()=>{el.hidden=true;},3600);
  }
  function rewards(){
    const now={coins:Number(state.me.coins),level:Number(state.me.level),xp:Number(state.me.experience)},old=earned;if(!Object.values(now).every(Number.isFinite))return;earned=now;if(!old||!$('fx-layer'))return;
    if(now.coins>old.coins){floatReward('+'+(now.coins-old.coins)+' Credits','coins');flyCoins(now.coins-old.coins);}
    if(now.xp>old.xp){floatReward('+'+(now.xp-old.xp)+' XP','xp',now.coins>old.coins?260:0);fx?.sparkle(state.me.x,state.me.y-50,'160,240,130',18);}
    if(now.level>old.level)celebrate(now.level);
  }
  function hud(){
    if(state.players.length||earned)rewards();
    $('coins').textContent=String(state.me.coins);$('level').textContent=String(state.me.level);if($('xp-fill')&&state.me.experience!=null)$('xp-fill').style.width=(state.me.experience%25)*4+'%';
    $('online-count').textContent=state.players.length+' sichtbar';
    if($('my-ranks')){$('my-ranks').replaceChildren(...rankNodes(state.me.tags||[]));}
    if($('my-name')){const tags=state.me.tags||[];$('my-name').textContent=rankPrefix(tags)+(state.me.name||canvas.dataset.name);$('my-name').className=tags.includes('CLUB')?'club-player-name':tags.includes('BETA')?'beta-player-name':'';}
    const info=$('next-hud'),notice=$('next-notice'),exit=$('spectate-exit');if(info){const n=state.living.next||{};signs.put(info,(n.night?'☾ Nacht':'☀ Tag')+' · '+(n.market_open?'Markt offen':'Markt geschlossen')+(state.me.region==='home'?' · '+(nextCfg.rooms?.[state.me.home_room||'hall']?.name||''):''));}if(notice){notice.hidden=!(state.living.next?.announcement||state.living.next?.warning);notice.textContent=state.living.next?.warning?'Team-Verwarnung: '+({spam:'Spam',harassment:'Belästigung',rule_violation:'Regelverstoß',support:'Support',other:'Sonstiges'}[state.living.next.warning]||'Bitte beachte die Inselregeln.'):state.living.next?.announcement||'';}if(exit)exit.hidden=!state.me.spectating;
    renderTutorial();updateFieldHud();const ev=$('horizon-event'),e=state.living.horizon?.event;if(ev){ev.hidden=!e;signs.put(ev,e?e.icon+' '+e.name:'');}
  }
  function sceneSpec(){const r=regions[state.me.region]||regions.glade;if(state.me.region==='home'&&nextCfg.rooms)return nextCfg.rooms[state.me.home_room||'hall']||r;if(state.me.region==='festival'&&state.living.next?.season?.tile)return {...r,tile:state.living.next.season.tile};return r;}
  function regionInfo(){
    const region=regions[state.me.region]||regions.glade;
    $('world-name').textContent=state.me.region==='home'?(nextCfg.rooms?.[state.me.home_room||'hall']?.name||region.name):region.name;$('region-title').textContent=region.name;
    $('region-desc').textContent=state.me.region==='home'?(state.me.room_owner===uid?'Dein eigenes Zuhause':'Zu Besuch bei einem Freund'):region.description;
    const a=$('region-actions');a.replaceChildren();
    if(state.me.region==='town')a.append(button('Zur Boutique',()=>travel('boutique'),'area-button'));
    if(state.me.region==='boutique')a.append(button('Zur Stadt',()=>travel('town'),'area-button'),button('Einkaufen',()=>openPanel('shop'),'area-button'));
    if(state.me.region==='village')a.append(button('Mein Baumhaus',()=>travel('home',uid),'area-button'));
    if(state.me.region==='home')a.append(button('Zimmer',()=>openPanel('rooms'),'area-button'),button('Einrichten',()=>openPanel('home'),'area-button'),button('Ausgang',()=>travel('village'),'area-button'));
    if(region.game)a.append(button('▶ '+games[region.game].name,()=>openPanel('games'),'area-button gold-button'));
    if(state.me.region==='harbor')a.append(button('Festbelohnung',()=>openPanel('quest'),'area-button'));
    if(state.me.region!=='home'){if(nextCfg.rooms)a.append(button('Insel entdecken',()=>openPanel('islandlife'),'area-button'));a.append(button('Inselwerkstatt',()=>openPanel('fieldbook'),'area-button'));}
    if($('chat-room'))$('chat-room').textContent=region.name;
    renderNearby();renderTutorial();
  }
  async function changeScene(){
    const id=++regionVersion;state.path=[];state.tutorialTarget=null;state.fieldTarget=null;state.claim=null;state.interaction=null;state.furnitureTarget=null;state.npcTarget=null;state.treasureTarget=null;state.resourceTarget=null;state.target=null;state.players=[];hideDialogue();treasure=null;closePopovers();if($('world-tooltip'))$('world-tooltip').hidden=true;worldEffects.length=0;updateChat({messages:[],free_text:false,muted:false});state.home={};placing=null;race=null;renderFieldGame();visuals.clear();cam.ready=false;
    regionInfo();$('room-loading').hidden=false;$('room-loading').textContent='Gebiet wird geladen …';
    try{await art(sceneSpec().art);if(id===regionVersion){$('room-loading').hidden=true;fx?.enter(state.me.region,images.get(sceneSpec().art),sceneSpec().tile);showSceneTitle();tone(523,.12);}}
    catch(e){if(id===regionVersion)$('room-loading').textContent=e.message;throw e;}
  }
  async function applyMe(me){
    const changed=me.region!==state.me.region||Number(me.room_owner)!==Number(state.me.room_owner)||(me.home_room||'hall')!==(state.me.home_room||'hall');state.me={...state.me,...me};hud();
    if(changed)await changeScene();
  }
  async function refresh(){
    const data=await api(canvas.dataset.state);state.living=data.living||state.living;await applyMe(data.me);
    state.players=data.players||[];state.claimed=new Set(data.claimed||[]);state.home=data.home||{};state.completed=new Set(data.completed_interactions||[]);if(data.story)updateStory(data.story);if($('discover-panel')&&!$('discover-panel').hidden)renderNearby();state.event=data.event||state.event;if(bubbleContext?.kind==='npc'){const n=localNpcs().find(p=>p.key===bubbleContext.key);if(n&&Math.hypot(state.me.x-n.x,state.me.y-n.y)<=85)placeBubble(n.x,n.y);else closeWorldBubble();}lastRefresh=Date.now();hud();updateChat(data.chat||{messages:[],free_text:false,muted:false});
  }
  async function act(action,fields={},options={}){
    return serial(async()=>{
      const data=await api(canvas.dataset.action,{action,...fields});state.living=data.living||state.living;await applyMe(data.me);
      state.panel=data.panel;if(data.doki_trick)dokiTrick={key:data.doki_trick,start:performance.now()};if(data.panel?.story)updateStory(data.panel.story);if(action!=='panel'){status(data.message);flash(data.message);}
      if(action==='home_style'||action==='pet_train'||action==='home_upgrade'||action==='next_home_room'||action==='next_room_color'||action==='next_spectate_exit')await refresh();
      if(action==='travel'||action==='join_friend'){
        state.path=[];state.claim=null;state.target=null;placing=null;await refresh();if(dialog.open)dialog.close();
      }else if(activePanel&&dialog.open&&!options.noRender)renderPanel(activePanel);
      return data;
    });
  }
  async function travel(region,owner){
    const data={region};if(owner)data.owner=owner;await act('travel',data);
  }
  function ellipse(x,y,rx,ry,c){ctx.beginPath();ctx.ellipse(x,y,rx,ry,0,0,Math.PI*2);ctx.fillStyle=c;ctx.fill();}
  function rr(x,y,w,h,r,c){ctx.beginPath();ctx.roundRect(x,y,w,h,r);ctx.fillStyle=c;ctx.fill();}
  function txt(s,x,y,size,color='#29412d',weight=700){ctx.font=Math.min(700,weight)+' '+size+'px Fredoka,system-ui,sans-serif';ctx.textAlign='center';ctx.textBaseline='middle';ctx.fillStyle=color;ctx.fillText(String(s),x,y);}
  // World labels are collected per frame; when two overlap, the more important or nearer one wins.
  let labelQueue=null,hoverPoint=null;const talkQueue=[];
  function paintLabel(s,x,y,color){ctx.font='600 13px Fredoka,system-ui,sans-serif';const w=Math.min(210,ctx.measureText(s).width+20);x=clamp(x,w/2+4,W-w/2-4);rr(x-w/2-1.5,y-11.5,w+3,24,12,'#4a2b12cc');rr(x-w/2,y-10,w,21,10.5,'#fff6d8f5');txt(s,x,y+.5,13,color,600);}
  function label(s,x,y,color='#4a2b12',rank=0){if(labelQueue)labelQueue.push({s,x,y,color,rank});else paintLabel(s,x,y,color);}
  function flushLabels(){
    const queue=labelQueue||[],taken=[];labelQueue=null;const me=state.me;
    for(const l of queue){ctx.font='600 13px Fredoka,system-ui,sans-serif';l.w=Math.min(210,ctx.measureText(l.s).width+20);l.d=Math.hypot(l.x-me.x,l.y-me.y)-l.rank*1000;}
    for(const l of queue.sort((a,b)=>a.d-b.d)){if(!l.draw&&taken.some(t=>Math.abs(t.x-l.x)<(t.w+l.w)/2+3&&Math.abs(t.y-l.y)<25))continue;taken.push(l);if(l.draw)l.draw();else paintLabel(l.s,l.x,l.y,l.color);}for(const say of talkQueue.splice(0))chatBubble(...say);
  }
  function crop(im,tile,x,y,w,height){if(!im)return;if(!tile){ctx.drawImage(im,x,y,w,height);return;}const iw=(im.naturalWidth||im.width)/2,ih=(im.naturalHeight||im.height)/2;ctx.drawImage(im,tile[0]*iw,tile[1]*ih,iw,ih,x,y,w,height);}
  function prop(im,tile,x,y,w,height){if(!im||!tile)return;const iw=im.naturalWidth/3,ih=im.naturalHeight/2;ctx.drawImage(im,tile[0]*iw,tile[1]*ih,iw,ih,x,y,w,height);}
  // The atlas uses custom, alpha-bounded source rectangles. Keep native object proportions.
  const FURNITURE_RECTS={rug:[18,112,515,383],plant:[550,4,451,486],lamp:[1135,0,320,507],cushion:[25,574,480,375],chest:[520,540,505,456],stool:[1070,530,430,465]};
  const HAT_RECTS=[
    [[38,81,300,256],[378,80,321,254],[739,81,329,253]],
    [[30,416,304,269],[375,415,325,263],[730,415,338,267]],
    [[35,752,307,275],[370,750,330,268],[731,748,330,267]],
    [[41,1107,290,262],[377,1108,318,258],[732,1108,320,262]]
  ];
  function furnitureGeometry(key,p){
    key=items[key]?.art_key||key;const src=FURNITURE_RECTS[key];if(!src||!p)return null;
    const scale=.86+clamp((Number(p.y)-310)/215,0,1)*.24;
    const want={rug:167,plant:104,lamp:102,cushion:88,chest:96,stool:63}[key]*scale;
    let w=want,h=want*src[3]/src[2];if(['plant','lamp','stool'].includes(key)){h=want;w=h*src[2]/src[3];}
    return {src,w,h,x:Number(p.x)-w/2,y:Number(p.y)-(key==='rug'?h*.5:h)+3};
  }
  function fittedHat(key,row,x,y,height){
    const hat=items[key];if(!hat)return;
    if(hat.atlas&&clubHatSheet){const rects=[[12,88,489,350],[555,6,420,526],[1020,87,510,365],[3,537,504,389],[510,570,503,435],[1020,541,511,391]];const src=rects[hat.tile[1]*3+hat.tile[0]];if(!src)return;const w=height*.64,h=Math.min(height*.47,w*src[3]/src[2]);ctx.save();if(hat.hat_shift!=null)ctx.filter='hue-rotate('+hat.hat_shift+'deg)';ctx.drawImage(clubHatSheet,...src,x-w/2,y-height+height*.18-h,w,h);ctx.restore();return;}
    const src=HAT_RECTS[row]?.[hat.tile?.[0]];if(!hatSheet||!src)return;
    let w=height*.55,h=w*src[3]/src[2];if(h>height*.41){h=height*.41;w=h*src[2]/src[3];}
    const shift=row===1?-height*.025:row===2?height*.025:0;
    ctx.drawImage(hatSheet,...src,x+shift-w/2,y-height+height*.19-h,w,h);
  }
  function furniture(key,p){
    const item=items[key];if(!item||!p)return;const x=Number(p.x),y=Number(p.y);
    const g=furnitureGeometry(key,p);if(!g||!furnitureSheet)return;
    const floor=p.lit!==false,original=key;key=item.art_key||key;
    if(key!=='rug')ellipse(x,y+1,g.w*.42,Math.max(4,g.w*.07),'#47362132');
    if(key==='lamp'&&floor){const glow=ctx.createRadialGradient(x,g.y+g.h*.39,4,x,g.y+g.h*.39,g.h*.68);glow.addColorStop(0,'#ffd98955');glow.addColorStop(1,'#ffd98900');ellipse(x,g.y+g.h*.39,g.h*.68,g.h*.68,glow);}
    ctx.save();const shift={rug_lotus:36,plant_blossom:280,lamp_sky:165,stool_forest:110,rug_royal:245,lamp_royal:15,chest_royal:150,next_bed:240,next_table:35,next_stove:20,next_screen:65,next_pond:90,next_petbed:320}[original]||0;ctx.filter='hue-rotate('+shift+'deg)'+(key==='lamp'&&!floor?' brightness(.62)':'');ctx.translate(x,y);
    if(key==='rug')ctx.rotate((p.rotation||0)*Math.PI/2);else if((p.rotation||0)%2)ctx.scale(-1,1);
    ctx.drawImage(furnitureSheet,...g.src,g.x-x,g.y-y,g.w,g.h);ctx.restore();
  }
  function drawPet(p,x,y,now){
    if(!p.pet||!pets[p.pet]||!petSheet)return;const sheet=pets[p.pet].atlas==='next-doki.png'?images.get('next-doki.png'):pets[p.pet].atlas==='living-doki.png'?images.get('living-doki.png'):pets[p.pet].atlas==='horizon-doki.png'?horizonPetSheet:pets[p.pet].atlas?extraPetSheet:petSheet;if(!sheet)return;const stage=1+Math.floor((p.pet_xp||0)/20),size=64+Math.min(stage,5)*3;
    let jitter=p.v?.moving?Math.sin(now/280+p.id)*2:0;let dx=0;const t=p.id===uid&&dokiTrick?(now-dokiTrick.start)/1300:2;if(t<1){if(dokiTrick.key==='bounce')jitter-=Math.sin(t*Math.PI)*29;else if(dokiTrick.key==='wave')dx=Math.sin(t*20)*6;else for(let i=0;i<7;i++)ellipse(x-43+Math.cos(i)*31*t,y-28+Math.sin(i)*28*t,3,3,'#ffec8c');}ellipse(x-43,y+1,14,5,'#28382a35');const tile=petTile(p.pet,p.pet_xp||0),grid=pets[p.pet].grid;if(grid){const sw=sheet.naturalWidth/grid[0],sh=sheet.naturalHeight/grid[1];ctx.drawImage(sheet,tile[0]*sw,tile[1]*sh,sw,sh,x-43-size/2+dx,y-size+jitter,size,size);}else crop(sheet,tile,x-43-size/2+dx,y-size+jitter,size,size);if(p.petgear&&items[p.petgear])drawNextPiece(items[p.petgear],x-43+dx,y-size*.72+jitter,size*.48,size*.35);if(p.pet_xp>=80&&pets[p.pet].hatch_minutes)txt('✦',x-60,y-size-7,13,'#fff0a1');
  }
  // Clean the white/grey studio backdrop independently in each atlas tile.
  // Flood only connected neutral pixels, leaving the golden/coloured assets intact.
  let gearAtlas=null,gearAtlasURL=null;
  function cleanGearAtlas(im){
    const c=document.createElement('canvas');c.width=im.naturalWidth;c.height=im.naturalHeight;
    const g=c.getContext('2d',{willReadFrequently:true});g.drawImage(im,0,0);
    const pixels=g.getImageData(0,0,c.width,c.height),d=pixels.data,w=c.width,ht=c.height,tw=w/4,th=ht/3;
    for(let cy=0;cy<3;cy++)for(let cx=0;cx<4;cx++){
      const left=Math.round(cx*tw),right=Math.round((cx+1)*tw),top=Math.round(cy*th),bottom=Math.round((cy+1)*th),ww=right-left,hh=bottom-top;
      const seen=new Uint8Array(ww*hh),queue=new Int32Array(ww*hh);let tail=0,head=0;
      const push=(x,y)=>{if(x<0||y<0||x>=ww||y>=hh)return;const j=y*ww+x;if(seen[j])return;seen[j]=1;
        const i=((top+y)*w+left+x)*4,r=d[i],gg=d[i+1],b=d[i+2],min=Math.min(r,gg,b),max=Math.max(r,gg,b);
        if(d[i+3]<25||(min>=172&&max-min<=25)){d[i+3]=0;queue[tail++]=j;}};
      for(let x=0;x<ww;x++){push(x,0);push(x,hh-1);}for(let y=0;y<hh;y++){push(0,y);push(ww-1,y);}
      while(head<tail){const k=queue[head++],x=k%ww,y=Math.floor(k/ww);push(x-1,y);push(x+1,y);push(x,y-1);push(x,y+1);}
    }
    g.putImageData(pixels,0,0);return c;
  }
  function drawNextPiece(it,x,y,w,height,g=ctx){if(!it||it.atlas!=='next-clothes.png')return;const im=gearAtlas||images.get(it.atlas);if(!im)return;const grid=it.grid||[4,3],sw=(im.naturalWidth||im.width)/grid[0],sh=(im.naturalHeight||im.height)/grid[1];g.save();const shift=it.hue_shift??it.hat_shift;if(shift!=null)g.filter='hue-rotate('+shift+'deg)';g.drawImage(im,it.tile[0]*sw,it.tile[1]*sh,sw,sh,x-w/2,y,w,height);g.restore();}
  function drawNextGear(eq,row,x,y,height,back,g=ctx){const parts=back?[['wings',.95,.68,.83],['bag',.43,.47,.62]]:[['top',.52,.38,.59],['bottom',.46,.23,.27],['shoes',.45,.15,.15],['glasses',.45,.18,.77]];if(!back&&row===1)parts.push(['bag',.43,.47,.62]);for(const [slot,w,h,top] of parts){if(slot==='glasses'&&row===1)continue;if(back&&slot==='bag'&&row===1)continue;drawNextPiece(items[eq[slot]],x,y-height*top,height*w,height*h,g);}}
  function drawPlayer(p,now){
    let x=p.x,y=p.y;const v=p.v;let baseH=75+clamp((y-180)/355,0,1)*18;let bob=0;
    const own=p.id===uid;
    if((own&&now<jumpUntil)||p.emote_key==='jump')bob-=Math.abs(Math.sin(now/150))*22;
    if(!v.moving){
      if(['dance','star_dance'].includes(p.emote_key))x+=Math.sin(now/90)*6;
      if(['sit','sleep'].includes(p.emote_key)){baseH*=.78;if(p.emote_key==='sleep')txt('z Z',x+24,y-baseH-13,15,'#fff8df');}
      if(p.emote_key==='swing'){x+=Math.sin(now/400)*12;bob-=Math.abs(Math.sin(now/400))*9;}
      if(p.emote_key==='swim'){baseH*=.72;ellipse(x,y-7,29,8,'#9bdef0bb');}
      if(p.emote_key==='star_dance')for(let i=0;i<5;i++)txt('✦',x+Math.cos(now/500+i*1.25)*36,y-48+Math.sin(now/500+i*1.25)*22,12,'#ffec9f');
    }
    drawPet(p,x,y,now);ellipse(x,y+2,21,7,'#253a3150');
    if(own){ctx.beginPath();ctx.ellipse(x,y+2,26,10,0,0,Math.PI*2);ctx.strokeStyle='#ffefd5aa';ctx.lineWidth=2;ctx.stroke();}
    const eq=p.equipped||{};if(items[eq.scarf]?.hue!=null&&!skins[eq.scarf]){skins[eq.scarf]=palette(skins.classic,items[eq.scarf].hue);idleSkins[eq.scarf]=palette(idleSkins.classic,items[eq.scarf].hue,IDLE_FRAMES.map(f=>[f]));}const style=skins[eq.scarf]?eq.scarf:p.style;
    drawNextGear(eq,v.row,x,y+bob,baseH,true);if(v.moving)sprite(ctx,skins,style,v.row,v.frame,x,y+bob,baseH);else drawIdle(ctx,idleSkins,style,v.row,x,y+bob,baseH);
    drawNextGear(eq,v.row,x,y+bob,baseH,false);if(eq.hat)fittedHat(eq.hat,v.row,x,y+bob,baseH);
    if(labelQueue)labelQueue.push({s:rankPrefix(p.tags||[])+(p.name||''),x,y:y+20,rank:9,draw:()=>rankLabel(p,x,y+20,own)});else rankLabel(p,x,y+20,own);if(own&&state.living.title&&lifeCfg.titles?.[state.living.title])label(lifeCfg.titles[state.living.title].name,x,y+43,'#78613c');
    const msg=chatState.messages.filter(m=>Number(m.sender_id)===Number(p.id)&&m.age+(Date.now()-chatAt)/1000<6).at(-1);
    if(msg)chatBubble(msg.body,x,y-baseH-24+bob);else if(p.emote)label(p.emote,x,y-baseH-16+bob,'#526c3d');
  }
  function visual(p,dt,now){
    let v=visuals.get(p.id);if(!v){v={x:p.x,y:p.y,row:0,phase:0,seen:now};visuals.set(p.id,v);}
    v.seen=now;let dx=p.x-v.x,dy=p.y-v.y,d=Math.hypot(dx,dy);v.moving=d>1.3;
    if(v.moving){
      // Eight directional movement vectors; four hand-drawn pose rows are shared by diagonals.
      v.direction=(Math.round(Math.atan2(dy,dx)/(Math.PI/4))+8)%8;v.row=[2,2,0,1,1,1,3,2][v.direction];
      let step=Math.min(d,dt*230);v.x+=dx/d*step;v.y+=dy/d*step;v.phase+=dt*8.6;
    }else{v.x=p.x;v.y=p.y;v.phase=0;}
    const foot=Math.floor(v.phase)%4;if(v.moving&&foot!==v.frame&&foot%2===0)fx?.dust(v.x,v.y,2);v.frame=foot;return {...p,x:v.x,y:v.y,v};
  }
  function localNpcs(){if(state.me.region==='tutorial'&&state.living.tutorial?.guide)return [{...state.living.tutorial.guide,key:'tutorial_lumo',id:-999,pet:null,equipped:{hat:state.living.tutorial.guide.hat},tags:[]}];return Object.entries(npcs).filter(([,n])=>n.region===state.me.region).map(([key,n])=>({...n,...(state.living.npcs?.[key]||{}),key,id:-1-Object.keys(npcs).indexOf(key),pet:null,equipped:{hat:n.hat},tags:[]}));}
  function npcAt(x,y){return localNpcs().filter(n=>Math.abs(n.x-x)<38&&y>n.y-145&&y<n.y+23).sort((a,b)=>Math.hypot(a.x-x,a.y-y)-Math.hypot(b.x-x,b.y-y))[0]?.key;}
  function aimNpc(key){const n=localNpcs().find(v=>v.key===key);if(key==='tutorial_lumo'){guideTutorial();return;}if(n?.region===state.me.region&&aim(n.x,n.y)){hideDialogue();state.npcTarget=key;closePopovers();if(dialog.open)dialog.close();}}
  function npcMark(n){if(n.key==='tutorial_lumo')return [state.living.tutorial?.step===1?'!':'·','#d7a645'];const own=Object.entries(storyQuests).filter(([,q])=>q.npc===n.key).map(([key])=>storyStatus(key).status);
    if(own.includes('ready'))return ['?', '#68a65d'];if(own.includes('available'))return ['!', '#e6ab41'];if(own.includes('active'))return ['…','#629e9b'];return ['·','#72876b'];}
  function drawNpcMark(n){const now=performance.now(), [glyph,col]=npcMark(n),y=n.y-125,sign={'!':'questmark','?':'gift','…':'quick','★':'star'}[glyph];if(sign&&things?.isReady()){fx?.halo(ctx,n.x,y,34,'255,226,120',.5);things.stamp(ctx,sign,n.x,y+(quiet?0:Math.sin(now/420)*3),glyph==='…'?34:42);}else if(fx)fx.badge(ctx,n.x,y,glyph==='·'?8:15,glyph,col,now,{active:['!','?','★'].includes(glyph),dim:glyph==='·'});else{ellipse(n.x,y,13,13,col);txt(glyph,n.x,y,20,'#fff8df',700);}}
  function scene(now){
    const dt=Math.min(.07,(now-frameLast)/1000);frameLast=now;
    const reg=regions[state.me.region],spec=sceneSpec(),im=images.get(spec.art);if(!im||!skins){requestAnimationFrame(scene);return;}
    moveCamera(dt);gameWindow.classList.toggle('placing-item',!!placing);ctx.setTransform(cam.rs,0,0,cam.rs,0,0);ctx.imageSmoothingQuality='high';if(bubbleSpot&&!worldBubble.hidden)placeBubble(...bubbleSpot);
    ctx.clearRect(0,0,W,H);crop(im,spec.tile,0,0,W,H);labelQueue=[];if(state.me.region==='tutorial')drawTutorial(now);else drawLiving(now);fx?.back(ctx,now,fxInfo());drawStoryAtmosphere(now);drawChangedObjects(now);drawExpeditionDecor(now);drawHorizonWorld(now);
    // Light particles drift around the scene; no interaction or blocking overlay.
    if(['forest','glade','harbor','cave'].includes(state.me.region))for(let i=0;i<18;i++){const a=now/1700+i*1.72;ellipse(170+i*36%630+Math.sin(a)*17,110+i*23%280+Math.cos(a*.7)*12,1.3,1.3,'rgba(255,244,183,'+(.2+.3*(Math.sin(a)+1)/2)+')');}
    if(state.me.region==='home')for(const [k,p] of Object.entries(state.home))if((items[k]?.art_key||k)==='rug')furniture(k,p);
    for(const key of reg.landmarks){
      const s=landmarks[key],x=s.walkX??s.x,y=s.walkY??s.y,done=state.claimed.has(key);if(s.album&&!done){ellipse(x,y-8,5+Math.sin(now/290)*2,4,'#ffe9a8bc');if(Math.hypot(state.me.x-x,state.me.y-y)<110)label('✦ Geheimnis',x,y+18,'#8a682e');continue;}const close=Math.hypot(state.me.x-x,state.me.y-y)<120||(hoverPoint&&Math.hypot(hoverPoint.x-x,hoverPoint.y-y)<46);if(!done){const pulse=quiet?.5:(now/1600+x%7/7)%1;ctx.save();ctx.globalAlpha=1-pulse;ctx.strokeStyle='#fff0a8';ctx.lineWidth=2.5;ctx.beginPath();ctx.ellipse(x,y,14+pulse*18,6+pulse*8,0,0,Math.PI*2);ctx.stroke();ctx.restore();}if(things?.isReady()&&!done)propLayers.push({y,draw:()=>things.draw(ctx,'l_'+key,'star',x,y,now,{hover:close,small:true})});else if(fx)fx.badge(ctx,x,y-12,close?11:9,done?'✓':'✦',done?'#b9d79a':'#ffe08a',now,{active:close&&!done,dim:done});else ellipse(x,y,18,8,done?'#dceac280':'#fff3b585');if(close)label((done?'✓ ':'✦ ')+s.label,x,y+18,done?'#477347':'#775921',1);
    }
    drawWorldObjects(now);drawResources(now);drawTreasure(now);drawFieldWorld(now);
    if(race&&Date.now()>race.deadline){race=null;status('Deine Rennzeit ist abgelaufen.');renderFieldGame();}if(treasure&&Date.now()>treasure.deadline){treasure=null;status('Die Waldsuche ist abgelaufen.');renderFieldGame();}
    if(race){const point=games.race.checkpoints[race.index];if(point){ellipse(point[0],point[1],32,12,'#ffec8799');label('★ '+(race.index+1)+' / 3',point[0],point[1]+18,'#8a6625');}}
    if(state.me.region==='harbor'&&state.event?.name?.includes('Winter'))for(let i=0;i<32;i++){const x=(i*93+Math.sin(now/1500+i)*16)%W,y=(i*61+now*.026)%H;ellipse(x,y,1.8,1.8,'#fff7e2bb');}
    if(state.target){ctx.beginPath();ctx.ellipse(state.target.x,state.target.y,12,6,0,0,Math.PI*2);ctx.strokeStyle='#fff0c1';ctx.lineWidth=2;ctx.stroke();}
    let pp=state.players.filter(p=>p.id!==uid);const own=state.players.find(p=>p.id===uid)||{};pp.push({...own,...state.me,name:state.me.name||canvas.dataset.name});const guides=localNpcs();pp.push(...guides);
    const layers=pp.map(p=>{const v=visual(p,dt,now);return {y:v.y,draw:()=>drawPlayer(v,now)};});
    if(state.me.region==='home')for(const [key,p] of Object.entries(state.home)){if((items[key]?.art_key||key)!=='rug')layers.push({y:Number(p.y),draw:()=>furniture(key,p)});}
    layers.push(...propLayers);propLayers=[];
    layers.sort((a,b)=>a.y-b.y).forEach(layer=>layer.draw());guides.forEach(drawNpcMark);drawNpcGreeting(guides);if(placing&&placementPreview){ctx.save();ctx.globalAlpha=.55;furniture(placing,{...placementPreview,rotation:placementRotation});ctx.restore();}fx?.front(ctx,now,dt,fxInfo());flushLabels();renderGameClock();
    for(const [id,v] of visuals)if(now-v.seen>20000)visuals.delete(id);
    requestAnimationFrame(scene);
  }
  function aim(x,y,key=null){
    if(!skins||stopped||!$('room-loading').hidden)return;
    closeWorldBubble();state.tutorialTarget=null;state.fieldTarget=null;state.interaction=null;state.furnitureTarget=null;state.npcTarget=null;state.treasureTarget=null;state.resourceTarget=null;state.claim=null;state.target=null;const p=state.me;
    if(p.region==='glade')state.path=pathfind(p,{x,y});
    else{const lower=p.region==='beach'?400:345;state.path=[{x:Math.round(clamp(x,120,840)),y:Math.round(clamp(y,lower,535))}];}
    if(!state.path.length){status('Diesen Weg erreichst du nicht direkt.');return;}
    state.target=state.path[state.path.length-1];state.claim=key;status('Unterwegs …');return true;
  }
  function aimSite(key){const s=landmarks[key];if(s&&s.region===state.me.region){aim(s.walkX??s.x,s.walkY??s.y,key);if(dialog.open)dialog.close();}}
  function kickObject(key){const o=interactions[key];if(o&&things)things.kick(key,o.hitX??spotOf(key,o).x,(o.hitY??(o.y-34)),things.nameFor(key,o));}
  function aimInteraction(key){const o=interactions[key];kickObject(key);if(o&&o.region===state.me.region&&aim(o.x,o.y)){state.interaction=key;closePopovers();if(dialog.open)dialog.close();}}
  async function tick(){
    if(stopped||pending||document.hidden)return;
    await serial(async()=>{
      if(Date.now()-lastRefresh>2200)await refresh();
      while(state.path.length&&Math.hypot(state.path[0].x-state.me.x,state.path[0].y-state.me.y)<5)state.path.shift();
      if(state.path.length){
        const q=state.path[0],res=await api(canvas.dataset.move,{x:Math.round(q.x),y:Math.round(q.y)});
        state.me.x=res.x;state.me.y=res.y;
      }else if(state.target){
        if(state.me.region==='tutorial'){
          const training=state.living.tutorial, requested=state.tutorialTarget;state.tutorialTarget=null;state.target=null;
          const target=training?.task?.target;
          if(training&&target&&(requested===training.step||training.step===0)&&Math.hypot(state.me.x-target[0],state.me.y-target[1])<=36){await submitTutorial(training.step);}
          else status('Du bist angekommen. Tippe auf das leuchtende Ziel.');
          return;
        }
        const field=state.fieldTarget;state.fieldTarget=null;const key=state.claim,obj=state.interaction,fur=state.furnitureTarget,npcKey=state.npcTarget,treasureKey=state.treasureTarget,resourceKey=state.resourceTarget;state.claim=null;state.interaction=null;state.furnitureTarget=null;state.npcTarget=null;state.treasureTarget=null;state.resourceTarget=null;state.target=null;
        if(field){await arriveField(field);
        }else if(npcKey){
          const q=await api(canvas.dataset.action,{action:'npc_talk',npc:npcKey});state.living=q.living||state.living;await applyMe(q.me);state.panel=q.panel;if(q.panel?.story)updateStory(q.panel.story);selectedNpc=npcKey;showNpcBubble(npcKey);
        }else if(treasureKey&&treasure){
          const q=await api(canvas.dataset.action,{action:'game_step',token:treasure.token,turn:treasure.turn,target:treasureKey});await applyMe(q.me);state.panel=q.panel;if(q.panel?.story)updateStory(q.panel.story);status(q.message);Object.assign(treasure,q);
          if(q.correct){worldEffects.push({...treasureSites[treasureKey],effect:'spark',rewarded:false,start:performance.now()});tone(660,.25);}
          if(q.finished){treasure=null;showGameResult(q);}renderFieldGame();
        }else if(resourceKey){const q=await api(canvas.dataset.action,{action:'gather',node:resourceKey});state.living=q.living||state.living;state.panel=q.panel;await applyMe(q.me);status(q.message);if(q.interaction)worldEffects.push({...q.interaction,start:performance.now()});tone(660,.2);
        }else if(obj||fur){
          showObjectBubble(obj,fur);
        }else if(key&&!state.claimed.has(key)){
          const r=await api(canvas.dataset.claim,{landmark:key});state.me.coins=r.coins;state.me.level=r.level;state.me.experience=r.experience;state.claimed.add(key);hud();status(r.awarded?(landmarks[key]?.coins?'Entdeckt! Credits und XP erhalten.':'Clubfund im Album gespeichert!'):'Schon entdeckt.');tone(660,.2);
        }else if(race){
          const q=games.race.checkpoints[race.index];if(q&&Math.hypot(state.me.x-q[0],state.me.y-q[1])<=45){
            const r=await api(canvas.dataset.action,{action:'race_checkpoint',token:race.token});await applyMe(r.me);state.panel=r.panel;if(r.panel?.story)updateStory(r.panel.story);status(r.message);if(r.finished){race=null;tone(660,.25);showGameResult(r);}else race.index=r.checkpoint;renderFieldGame();
          }else status('Laufe zu der leuchtenden Wegmarke.');
        }else status('Du bist angekommen.');
      }
    }).catch(e=>status(e.message));
  }
  function canvasPoint(e){const rect=canvas.getBoundingClientRect();return {x:(e.clientX-rect.left)*W/rect.width,y:(e.clientY-rect.top)*H/rect.height};}
  canvas.addEventListener('pointerdown',e=>{
    if(stopped||!skins||dialog.open||$('chat-report-dialog')?.open)return;closePopovers();const {x,y}=canvasPoint(e);
    if(!placing){const own=visuals.get(uid)||state.me;if(Math.abs(own.x-x)<26&&y>own.y-85&&y<own.y+6&&!npcAt(x,y)&&!worldObjectAt(x,y)&&!resourceAt(x,y)&&!treasure&&!race){jump();fx?.sparkle(own.x,own.y-55,'255,170,185',12);return;}fx?.touch(x,y);}
    if(state.me.region==='tutorial'){
      const t=state.living.tutorial,target=t?.task?.target;
      if(target&&Math.abs(x-target[0])<52&&y>=target[1]-125&&y<=target[1]+35){guideTutorial();return;}
      aim(x,y);return;
    }
    if(placing){
      const item=placing;placing=null;placementPreview=null;
      act('decorate',{item,x:Math.round(clamp(x,100,850)),y:Math.round(clamp(y,310,525)),rotation:placementRotation}).then(()=>refreshHome()).catch(err=>status(err.message));return;
    }
    if(treasure){const k=treasureAt(x,y);if(k){if(aim(treasureSites[k].x,treasureSites[k].y))state.treasureTarget=k;return;}}
    if(race){const q=games.race.checkpoints[race.index];if(q&&Math.hypot(q[0]-x,q[1]-y)<52){aim(q[0],q[1]);return;}}
    const n=npcAt(x,y);if(n){aimNpc(n);return;}
    const directObject=worldObjectAt(x,y),field=fieldAt(x,y);if(field&&(!directObject||field.kind==='step'||field.kind==='garden')){aimField(field);return;}
    const resource=resourceAt(x,y);if(resource){const n=lifeCfg.nodes[resource];things?.kick('r_'+resource,spotOf('r_'+resource,n).x,n.y-24,things.resource(n));aimResource(resource);return;}
    const object=worldObjectAt(x,y);if(object){aimInteraction(object);return;}
    if(state.me.region==='home'){const f=furnitureAt(x,y);if(f){aimFurniture(f);return;}}
    const player=state.players.find(p=>p.id!==uid&&Math.abs(p.x-x)<35&&y>p.y-95&&y<p.y+12);
    if(player){openPanel('social',player).catch(e=>status(e.message));return;}
    if(race){const q=games.race.checkpoints[race.index];if(q&&Math.hypot(q[0]-x,q[1]-y)<52){aim(q[0],q[1]);return;}}
    const site=regions[state.me.region].landmarks.find(k=>{const s=landmarks[k];return Math.hypot((s.walkX??s.x)-x,(s.walkY??s.y)-y)<46||Math.hypot(s.x-x,s.y-y)<44;});
    if(site)aimSite(site);else aim(x,y);
  });
  const held=new Set();
  canvas.addEventListener('keydown',e=>{
    if(placing&&e.key.toLowerCase()==='r'){placementRotation=(placementRotation+1)%4;return;}
    if(e.code==='Space'){e.preventDefault();jump();return;}
    if(!['ArrowUp','ArrowDown','ArrowLeft','ArrowRight'].includes(e.key))return;e.preventDefault();held.add(e.key);
    const dx=(held.has('ArrowRight')?1:0)-(held.has('ArrowLeft')?1:0),dy=(held.has('ArrowDown')?1:0)-(held.has('ArrowUp')?1:0);
    if(dx||dy)aim(state.me.x+dx*75,state.me.y+dy*75);
  });canvas.addEventListener('keyup',e=>held.delete(e.key));canvas.addEventListener('blur',()=>held.clear());
  canvas.addEventListener('dblclick',e=>{e.preventDefault();jump();});
  function jump(){jumpUntil=performance.now()+800;tone(460,.08);fx?.dust(state.me.x,state.me.y,8);setTimeout(()=>fx?.dust(state.me.x,state.me.y,8),790);}
  async function refreshHome(){await serial(refresh);}
  async function sendEmote(key){await serial(async()=>{await api(canvas.dataset.emote,{emote:key});status('Emote: '+emotes[key]);await refresh();});if(dialog.open)dialog.close();}
  function showDialogue(name,text,next=null,label='Weiter ▶'){
    $('dialogue-name').textContent=name;$('dialogue-text').textContent=text;$('game-dialogue').hidden=false;$('dialogue-next').textContent=label;$('dialogue-next').hidden=!next;dialogueAction=next;
  }
  let tutorialBusy=false;
  function renderTutorial(){
    const pane=$('first-steps');if(!pane)return;
    const t=state.me.region==='tutorial'?state.living.tutorial:null,win=$('game-window');pane.hidden=!t;if(win&&win.classList.contains('training-mode')!==!!t){win.classList.toggle('training-mode',!!t);fitChrome();}
    if(!t)return;
    $('first-steps-title').textContent=t.task.name;$('first-steps-text').textContent=t.task.description;$('first-steps-progress').max=t.total;$('first-steps-progress').value=t.step;$('first-steps-count').textContent=(t.step+1)+' / '+t.total;
    $('first-steps-action').textContent=t.task.button;$('first-steps-action').disabled=tutorialBusy;
    if(!$('first-steps-feedback').textContent)$('first-steps-feedback').textContent='25 Credits + 10 XP zum Abschluss.';
    if($('story-tracker'))$('story-tracker').hidden=true;
  }
  function drawTutorial(now){
    const t=state.living.tutorial;if(!t)return;
    const task=t.task,target=task.target;
    // Props sit in the open training plaza; completed targets stay visible.
    const all=[{x:150,y:480,icon:'➜',step:0},{x:585,y:480,icon:'✦',step:2},{x:805,y:480,icon:'◆',step:3},{x:405,y:345,icon:'➜',step:5}];
    for(const o of all){
      const on=o.step===t.step,done=o.step<t.step;
      ellipse(o.x,o.y,22,10,done?'#d8ecc690':on?'#ffe9a8d0':'#e5e9d47a');
      if(done){if(!things?.stamp(ctx,'check',o.x,o.y-18,26))txt('✓',o.x,o.y-18,18,'#3c7041');continue;}
      if(o.step===2){rr(o.x-10,o.y-46,20,34,5,'#855a39');rr(o.x-7,o.y-40,14,23,4,'#e5bc66');}
      if(o.step===3){ellipse(o.x,o.y-20,13,13,'#537844');txt('◆',o.x,o.y-20,17,'#e9df9e');}
      if(!on&&!things?.stamp(ctx,signs.nameOf(o.icon),o.x,o.y-10,24))txt(o.icon,o.x,o.y-4,14,'#5d6d42');
    }
    if(!target)return;const [x,y]=target;
    const f=.5+.5*Math.sin(now/220);ctx.save();ctx.strokeStyle='#ffef9f';ctx.lineWidth=3;ctx.beginPath();ctx.ellipse(x,y,25+f*7,12+f*2,0,0,Math.PI*2);ctx.stroke();ctx.restore();
    const by=y-(t.step===1?132:63)-f*6;ellipse(x,by,19,19,'#34563b');ellipse(x,by,16,16,'#f3d16b');if(!things?.stamp(ctx,signs.nameOf(task.icon),x,by,30))txt(task.icon,x,by,22,'#34563b',800);
  }
  async function submitTutorial(step){
    if(tutorialBusy||state.me.region!=='tutorial'||state.living.tutorial?.step!==step)return;
    tutorialBusy=true;renderTutorial();
    try{
      const data=await api(canvas.dataset.action,{action:'tutorial_progress',step});state.living=data.living||state.living;state.panel=data.panel||state.panel;await applyMe(data.me);
      if($('first-steps-feedback'))$('first-steps-feedback').textContent=data.message;
      status(data.message);tone(660,.18);
      if(data.tutorial_effect==='talk'){showDialogue('Lumo · Inselbegleiter',data.message);}
      if(data.tutorial_effect==='lantern'||data.tutorial_effect==='collect'){
        const target=data.tutorial_effect==='lantern'?[585,480]:[805,480];worldEffects.push({effect:'spark',x:target[0],y:target[1],start:performance.now()});
      }
      if(data.tutorial_finished){await refresh();try{localStorage.setItem('pandoki-adventure-guide-'+uid,'1');}catch{}showDialogue('Lumo · Inselbegleiter','Geschafft! +25 Credits und +10 XP. Deine Reise beginnt hier auf der Bambuslichtung. Sprich als Nächstes mit Miko.');}
    }catch(e){status(e.message);if($('first-steps-feedback'))$('first-steps-feedback').textContent=e.message;}finally{tutorialBusy=false;renderTutorial();}
  }
  function guideTutorial(){
    if(tutorialBusy)return;const t=state.living.tutorial;if(!t||state.me.region!=='tutorial')return;
    closePopovers();hideDialogue();
    const target=t.task.target;
    if(!target||Math.hypot(state.me.x-target[0],state.me.y-target[1])<=32){serial(()=>submitTutorial(t.step));return;}
    if(aim(target[0],target[1]))state.tutorialTarget=t.step;
  }
  $('first-steps-action')?.addEventListener('click',guideTutorial);
  function tutorial(){if(state.me.region==='tutorial')return;const steps=['Willkommen auf Pandoki! Klicke auf freie Wege und entdecke leuchtende Fundorte.','Sprich mit Quest-Pandas: Das goldene Ausrufezeichen bedeutet, dass eine neue Aufgabe wartet.','Dein Baumhaus kannst du mit Möbeln einrichten. Adoptiere einen Doki und begrüße andere Pandas mit vorgefertigten Emotes.'];
    showDialogue('Miko · Inselbegleiter',steps[guideIndex],()=>{guideIndex++;if(guideIndex<steps.length)tutorial();else{$('game-dialogue').hidden=true;try{localStorage.setItem('pandoki-adventure-guide-'+uid,'1');}catch{}}},guideIndex===steps.length-1?'Los geht’s!':'Weiter ▶');
  }
  function hideDialogue(){$('game-dialogue').hidden=true;dialogueAction=null;closeWorldBubble();}
  $('dialogue-close').addEventListener('click',hideDialogue);$('dialogue-next').addEventListener('click',()=>{if(dialogueAction)dialogueAction()});$('help-button').addEventListener('click',()=>{guideIndex=0;tutorial();});
  function tone(freq,duration=.18){if(!sound||!audio)return;try{const osc=audio.createOscillator(),gain=audio.createGain();osc.type='sine';osc.frequency.value=freq;gain.gain.setValueAtTime(.0001,audio.currentTime);gain.gain.exponentialRampToValueAtTime(.035,audio.currentTime+.03);gain.gain.exponentialRampToValueAtTime(.0001,audio.currentTime+duration);osc.connect(gain);gain.connect(audio.destination);osc.start();osc.stop(audio.currentTime+duration+.01);}catch{}}
  $('sound-toggle').addEventListener('click',async()=>{
    if(!sound){try{audio=audio||new (window.AudioContext||window.webkitAudioContext)();await audio.resume();sound=true;let n=0;const melodies={forest:[261.63,329.63,392,440,523.25,392,329.63,293.66],sea:[220,293.66,349.23,440,349.23,293.66],stars:[329.63,493.88,587.33,659.25,523.25,392]};const notes=()=>melodies[state.me.region==='home'?state.living.horizon?.music: ['beach','harbor','coral'].includes(state.me.region)?'sea':['sky','moon_temple','cloud_palace'].includes(state.me.region)?'stars':'forest']||melodies.forest;tone(notes()[0],1.3);soundTimer=setInterval(()=>tone(notes()[++n%notes().length],1.3),2200);}catch{status('Audiowiedergabe ist nicht verfügbar.');}}
    else{sound=false;clearInterval(soundTimer);audio?.suspend();}
    $('sound-toggle').setAttribute('aria-pressed',String(sound));$('sound-toggle').textContent=sound?'Musik ausschalten':'Musik aktivieren';
  });
  let selectedPlayer=null,selectedNpc=null,trackedQuest=null;
  const panelNames={islandlife:['Aktivitäten & neue Systeme','Inselleben'],jobs:['Aufträge und Verkauf','Inselberufe'],season:['Saisonale Sammelfunde','Inselfeste'],show:['Wöchentliche Präsentation','Insel-Schau'],rooms:['Räume und Besucher','Mein Baumhaus'],outfits:['Gespeicherte Kombinationen','Outfits'],gifts:['Freundschaften stärken','Geschenke'],dokicare:['Bedürfnisse und Zubehör','Doki-Pflege'],fieldbook:['Rätsel und Gebietszeichen','Inselwerkstatt'],horizon:['Fische, Tagesschätze und Insel-Events','Inselpass'],garden:['Pflanzen und Hausmusik','Mein Garten'],relay:['Ein Abenteuer zu zweit','Laternenstaffel'],support:['Private Anfragen ans Team','Inselhilfe'],expedition:['Missionen, Funde und Gebietsabzeichen','Abenteueralbum'],mail:['Postkarten & Freundschaft','Wolkenpost'],life:['Berufe, Sammlung & Werkstatt','Inselleben'],trade:['Materialien gegen Credits','Tauschmarkt'],community:['Gemeinsam entdecken','Inselgemeinschaft'],club:['Optionale Mitgliedschaft','Pandoki Club'],npc:['Quest-Panda','Gespräch'],map:['Reisen','Inselkarte'],quest:['Aufgaben & Erfolge','Questbuch'],wardrobe:['Dein Panda','Garderobe'],shop:['Bambusboutique','Inselmarkt'],home:['Einrichten & besuchen','Baumhaus'],pet:['Dein Begleiter','Doki-Garten'],social:['Community','Freunde'],emotes:['Sag Hallo','Emotes'],games:['Mini-Abenteuer','Spielwiese'],team:['Moderation','Teamzentrale']};
  const imageURL=name=>new URL('art/'+name,base).href;
  function subheading(title,desc){const wrap=h('div','panel-intro');wrap.append(h('h3','',title));if(desc)wrap.append(h('p','',desc));content.append(wrap);}
  function menuGrid(cls='adventure-grid'){const n=h('div',cls);content.append(n);return n;}
  function card(title,desc,icon){const n=h('article','adventure-card');if(icon)n.append(h('div','item-icon',icon));n.append(h('h3','',title));if(desc)n.append(h('p','',desc));return n;}
  function row(title,desc){const n=h('div','adventure-row'),copy=h('div','row-copy');copy.append(h('strong','',title));if(desc)copy.append(h('small','',desc));n.append(copy);return n;}
  function bar(value,max){const p=document.createElement('progress');p.max=max;p.value=Math.min(value,max);p.className='quest-progress';p.setAttribute('aria-label',value+' von '+max);return p;}
  function itemPicture(key){const v=items[key],n=h('div','item-picture');if(window.PandokiInventoryIcons?.apply(n,'item',key))return n;if(v.atlas){n.style.backgroundImage='url("'+(v.atlas==='next-clothes.png'&&gearAtlasURL?gearAtlasURL:imageURL(v.atlas))+'")';const grid=v.grid||[3,2];n.style.backgroundPosition=(v.tile[0]*100/(grid[0]-1))+'% '+(v.tile[1]*100/(grid[1]-1))+'%';n.style.backgroundSize=(grid[0]*100)+'% '+(grid[1]*100)+'%';if((v.hue_shift??v.hat_shift)!=null)n.style.filter='hue-rotate('+(v.hue_shift??v.hat_shift)+'deg)';return n;}const art=items[v.art_key]||v;n.style.backgroundImage='url("'+imageURL(v.type==='furniture'?'furniture-fitted.png':v.type==='hat'?'hats-fitted.png':'clothes.png')+'")';n.style.backgroundPosition=(art.tile[0]*50)+'% '+(v.type==='hat'?0:art.tile[1]*100)+'%';if(v.type==='hat')n.style.backgroundSize='300% 400%';if(v.hue!=null)n.style.filter='hue-rotate('+(v.hue-30)+'deg)';if(v.art_key)n.style.filter='hue-rotate('+({rug_lotus:36,plant_blossom:280,lamp_sky:165,stool_forest:110,rug_royal:245,lamp_royal:15,chest_royal:150,next_bed:240,next_table:35,next_stove:20,next_screen:65,next_pond:90,next_petbed:320}[key]||0)+'deg)';return n;}
  function resourcePicture(key,cls='item-icon'){const n=h('span',cls);if(!window.PandokiInventoryIcons?.apply(n,'resource',key))return h('span',cls,lifeCfg.resources[key]?.icon||'✦');return n;}
  function owned(item){return state.panel?.owned?.includes(item)||false;}
  function pill(text){return h('span','item-badge',text);}
  function petTile(key,xp=0){return key==='starfox'?(xp>=50?[0,1]:xp>=20?[1,0]:[0,0]):pets[key].tile;}
  function petPicture(key,xp=0){const n=h('div','pet-picture'),p=pets[key];if(window.PandokiInventoryIcons?.apply(n,'pet',key))return n;if(p){const tile=petTile(key,xp);n.style.backgroundImage='url("'+imageURL(p.atlas||'pets.png')+'")';const grid=p.grid||[2,2];n.style.backgroundSize=(grid[0]*100)+'% '+(grid[1]*100)+'%';n.style.backgroundPosition=(tile[0]*100/(grid[0]-1))+'% '+(tile[1]*100/(grid[1]-1))+'%';}return n;}
  function accessLocked(v){return (v.team_only&&!(state.me.tags||[]).some(t=>['OWNER','ADMIN','GM'].includes(t)))||(v.club_only&&!clubActive())||(v.beta_only&&!(state.me.tags||[]).includes('BETA'));}
  function clubActive(){return !!(state.living.club?.active??state.panel?.life?.club?.active);}
  function canVisit(r){return !r.tutorial_only&&(!r.night_only||!!state.living.next?.night)&&(!r.club_only||clubActive())&&(!r.story_unlock||storyStatus(r.story_unlock).status==='done');}
  function localResources(){return Object.entries(lifeCfg.nodes||{}).filter(([,n])=>n.region===state.me.region);}
  function resourceAt(x,y){return localResources().find(([k,n])=>things?.isReady()?Math.abs(spotOf('r_'+k,n).x-x)<24&&y>n.y-50&&y<n.y+10:Math.hypot(n.x-x,n.y-18-y)<17)?.[0];}
  function aimResource(key){const n=lifeCfg.nodes[key];if(n&&aim(n.x,n.y)){state.resourceTarget=key;closePopovers();if(dialog.open)dialog.close();}}
  function drawResources(now){for(const [k,n] of localResources()){const ready=(state.living.cooldowns?.[k]||0)<=(state.living.server_time||Date.now()/1000);const nx=things?spotOf('r_'+k,n).x:n.x,over=hoverPoint&&Math.abs(hoverPoint.x-nx)<24&&hoverPoint.y>n.y-50&&hoverPoint.y<n.y+10;if(things?.isReady()){const spot={...n,x:spotOf('r_'+k,n).x};propLayers.push({y:n.y,draw:()=>things.draw(ctx,'r_'+k,things.resource(spot),spot.x,spot.y+4,now,{hover:over,dim:!ready})});}else if(fx)fx.badge(ctx,n.x,n.y-18,12,ready?lifeCfg.resources[n.resource].icon:'·',ready?'#cfe59a':'#abb3a1',now,{active:over,dim:!ready});else{ellipse(n.x,n.y-18,12,12,'#dceab2');txt(ready?lifeCfg.resources[n.resource].icon:'·',n.x,n.y-18,16,'#304d32');}if(over)label(ready?n.name:n.name+' · wächst nach',nx,n.y+20,'#4a2b12',3);}}
  function drawLiving(now){
    const hour=state.living.hour??12,weather=state.living.weather;
    if(state.me.region==='home'){const roomColor=state.living.next?.room_color;const style=nextCfg.palette?.[roomColor]||lifeCfg.house_styles?.[state.living.house_style];if(style&&(roomColor?roomColor!=='classic':state.living.house_style!=='classic')){ctx.save();ctx.globalAlpha=.16;ctx.fillStyle=style.wall;ctx.fillRect(0,0,W,310);ctx.fillStyle=style.floor;ctx.fillRect(0,310,W,H-310);ctx.restore();}}
    if(weather==='indoor')return;
    if(hour<6||hour>=20){ctx.fillStyle='#182a6344';ctx.fillRect(0,0,W,H);}else if(hour>=17||hour<8){ctx.fillStyle='#cd8b4222';ctx.fillRect(0,0,W,H);}
    if(weather==='mist'){ctx.fillStyle='#e7e8d92b';ctx.fillRect(0,0,W,H);}
    if(weather==='storm'||weather==='rain'||weather==='snow'){ctx.save();ctx.strokeStyle='#d5efff65';ctx.lineWidth=1.5;for(let i=0;i<42;i++){let x=(i*89+now*(weather==='rain'?.045:.009))%W,y=(i*73+now*(weather==='rain'?.25:.035))%H;if(weather==='snow')ellipse(x,y,2,2,'#fff8edb0');else{ctx.beginPath();ctx.moveTo(x,y);ctx.lineTo(x-6,y+14);ctx.stroke();}}ctx.restore();}
    if(weather==='breeze')for(let i=0;i<12;i++){const x=(i*97+now*.026)%W,y=110+i*37%380+Math.sin(now/600+i)*10;ellipse(x,y,3,1.7,'#ebdf9f9c');}
  }
  function lifeNav(type){const n=menuGrid('region-list');if(nextCfg.rooms)n.append(button('[[isle]]Inselaktivitäten',()=>openPanel('islandlife'),'region-choice'));for(const [k,name] of [['life','Werkstatt'],['trade','Handel'],['community','Gemeinschaft'],['expedition','Album'],['mail','Wolkenpost'],['club','Club'],['horizon','Inselpass'],['fieldbook','Inselwerkstatt'],['garden','Garten'],['relay','Staffel'],['support','Hilfe']])n.append(button('[['+NAV_ART[k]+']]'+name,()=>openPanel(k),'region-choice'+(k===type?' selected':'')));}
  function renderExpeditionPanel(type){
    const p=state.panel,e=p?.expeditions,cfg=catalog.expeditions;if(!e||!cfg){content.append(h('p','','Die Daten werden geladen.'));return;}lifeNav(type);
    const friends=(p.friends||[]).filter(f=>f.status==='accepted');
    if(type==='mail'){
      subheading('Wolkenpost','Sende eine von fünf freundlichen Postkarten pro Tag an bestätigte Freunde. Keine Freitexte.');
      const form=h('div','adventure-card'),who=h('select','life-field'),kind=h('select','life-field'),frame=h('select','life-field');
      for(const f of friends){const o=h('option','',f.name);o.value=f.id;o.disabled=e.sent_today.includes(Number(f.id));who.append(o);}for(const [k,v] of Object.entries(cfg.postcards)){const o=h('option','',typeof v==='string'?v:v.name);o.value=k;kind.append(o);}for(const [k,v] of Object.entries(cfg.frames)){const o=h('option','',(v.club_only?'♛ ':'')+v.name);o.value=k;o.disabled=v.club_only&&!clubActive();frame.append(o);}
      form.append(h('label','','Empfänger'),who,h('label','','Gruß'),kind,h('label','','Rahmen'),frame,button('Postkarte versenden',()=>act('postcard_send',{target:Number(who.value),kind:kind.value,frame:frame.value}),'menu-btn',!friends.length||e.sent_today.length>=5||friends.every(f=>e.sent_today.includes(Number(f.id)))));content.append(form);
      subheading('Posteingang',e.unread+' ungelesene Karten · Neueste 40');for(const v of e.postcards){const kind=cfg.postcards[v.kind],c=card(v.name+' · '+v.day,typeof kind==='string'?kind:kind?.name,'✉');c.className+=' mail-card';c.append(pill(cfg.frames[v.frame]?.name||'Postkarte'));if(!v.read_at)c.append(button('Als gelesen markieren',()=>act('postcard_read',{card:v.id})));content.append(c);}if(!e.postcards.length)content.append(h('p','empty-message','Dein Postfach ist noch leer.'));return;
    }
    const hero=h('div','expedition-hero');hero.append(h('h3','','Inselpass'),h('p','',e.found+' / '+Object.values(landmarks).filter(v=>v.album&&!v.club_only).length+' Geheimnisse entdeckt · '+e.mastered.length+' Gebiete gemeistert'));content.append(hero);
    for(const [scope,title] of [['daily','Tägliche Missionen'],['weekly','Wochenabenteuer']]){subheading(title,scope==='daily'?'Drei wechselnde Aufgaben · täglich neu':'Montags beginnt eine neue Woche.');for(const [key,m] of Object.entries(e.missions[scope]||{})){const r=row(m.label||m.name,m.progress+' / '+m.target+' · '+m.coins+' Credits · '+m.xp+' XP');r.append(bar(m.progress,m.target),button(m.claimed?'Abgeholt':'Abholen',()=>act('mission_claim',{scope,mission:key}),'menu-btn',m.claimed||m.progress<m.target));content.append(r);}}
    subheading('Freundschaftsexpedition','Jeder von euch braucht '+e.friend_week.goal+' Wochenbeiträge. Deine: '+e.friend_week.mine);for(const f of e.friend_week.friends){const r=row(friends.find(x=>Number(x.id)===Number(f.id))?.name||'Freund',f.progress+' / '+e.friend_week.goal);r.append(button(e.friend_week.claimed?'Abgeholt':'Gemeinsam abschließen',()=>act('friend_expedition',{target:f.id}),'menu-btn',e.friend_week.claimed||!f.ready));content.append(r);}
    subheading('Deine Fundstücke','Gehe auf Spurensuche. Kleine Lichtfunken verraten versteckte Fundorte.');const album=menuGrid('album-grid');for(const [key,v] of Object.entries(landmarks)){if(!v.album)continue;const found=state.claimed.has(key),r=card(found?'✓ '+v.label:v.club_only?'♛ Verborgener Clubfund':'Verborgener Fund',found?regions[v.region].name:v.clue,'✦');r.className+=' album-card';if(v.club_only)r.append(pill('CLUB'));r.append(button(regions[v.region].name,()=>travel(v.region),'region-choice',state.me.region===v.region||!canVisit(regions[v.region])));album.append(r);}
    subheading('Album-Belohnungen');for(const [key,m] of Object.entries(e.album)){const r=row(m.label||m.name,m.progress+' / '+m.target+' · '+items[m.item]?.name);r.append(bar(m.progress,m.target),button(m.claimed?'Abgeholt':'Abholen',()=>act('album_claim',{milestone:key}),'menu-btn',m.claimed||m.progress<m.target||(m.club_only&&!clubActive())));content.append(r);}
    subheading('Gebietsabzeichen','Erkunde beide besonderen Weltaktionen eines Ortes.');for(const [k,v] of Object.entries(cfg.mastery)){const progress=v.objects.filter(x=>e.explored.includes(x)).length,done=e.mastered.includes(k),r=row((v.club_only?'♛ ':'')+regions[k].name,progress+' / '+v.objects.length+' Entdeckungen');r.append(bar(progress,v.objects.length),button(done?'✓ Gemeistert':progress===v.objects.length?'Abholen':'Besuchen',()=>progress===v.objects.length?act('mastery_claim',{region:k}):travel(k),'menu-btn',done||!canVisit(regions[k])||(progress<v.objects.length&&k===state.me.region)));content.append(r);}
  }
  function renderLifePanel(type){
    const p=state.panel,l=p?.life;if(!l){content.append(h('p','','Inselleben wird geladen …'));return;}
    lifeNav(type);
    const resources=lifeCfg.resources||{},jobs=lifeCfg.jobs||{};
    if(type==='life'){
      const today=row('Tagesgeschenk','10 Credits & 5 XP · '+l.streak+' aktive Tage in Folge');today.append(button(l.daily===l.today?'Heute abgeholt':'Abholen',()=>act('daily_claim'),'menu-btn',l.daily===l.today));content.append(today);
      subheading('Dein Materialbeutel','Sammelpunkte sind auf der Welt und unter Entdecken sichtbar.');const bag=menuGrid('life-bag');for(const [k,r] of Object.entries(resources)){const c=card(r.name,String(l.resources[k]||0)+' Stück');c.prepend(resourcePicture(k));bag.append(c);}
      subheading('Deine Berufe','Sammeln und Herstellen bringen Berufserfahrung.');const jobGrid=menuGrid('life-bag');for(const [k,j] of Object.entries(jobs)){const xp=l.jobs[k]||0;const c=card(j.name,'Stufe '+(1+Math.floor(xp/20))+' · '+xp+' XP',j.icon);c.append(bar(xp%20,20));jobGrid.append(c);}
      subheading('Werkstatt','Stelle Snacks, Stoffe, Kleidung und Möbel her.');const recipes=menuGrid();for(const [k,r] of Object.entries(lifeCfg.recipes)){const cost=Object.entries(r.ingredients).map(([m,q])=>q+' '+resources[m].name+' ('+(l.resources[m]||0)+')').join(' · ');const c=card(r.name,cost+' · '+jobs[r.job].name+' '+r.requires+' XP');if(r.item)c.prepend(itemPicture(r.item));else if(r.output){const key=Object.keys(r.output)[0];if(resources[key])c.prepend(resourcePicture(key));}const can=(l.jobs[r.job]||0)>=r.requires&&Object.entries(r.ingredients).every(([m,q])=>(l.resources[m]||0)>=q)&&!(r.item&&owned(r.item));c.append(button(r.item&&owned(r.item)?'Im Besitz':'Herstellen',()=>act('craft',{recipe:k}),'menu-btn',!can));recipes.append(c);}
      subheading('Entdeckersammlung',Object.keys(l.collection||{}).length+' / '+Object.keys(lifeCfg.nodes).length+' Sammelstellen entdeckt');const collection=menuGrid('region-list');for(const [k,n] of Object.entries(lifeCfg.nodes))collection.append(button((l.collection[k]?'✓ ':'')+n.name,async()=>{if(state.me.region!==n.region)await travel(n.region);aimResource(k);},'region-choice',!canVisit(regions[n.region])));
      subheading('Erfolge & Titel');for(const [k,t] of Object.entries(lifeCfg.titles)){const progress=l.metrics[t.metric]||0,rr=row(t.name,progress+' / '+t.target);rr.append(bar(progress,t.target),button(l.title===k?'Aktiv':l.titles[k]?'Auswählen':'Freischalten',()=>act('title_claim',{title:k}),'menu-btn',l.title===k||progress<t.target));content.append(rr);}if(l.title)content.append(button('Titel ablegen',()=>act('title_clear')));return;
    }
    if(type==='trade'){
      subheading('Materialmarkt','Nur erspielte Materialien und Credits. Angebote reservieren die Ware bis zum Kauf oder Abbruch.');
      const form=h('div','adventure-card'),select=h('select','life-field'),qty=h('input','life-field'),price=h('input','life-field');select.setAttribute('aria-label','Material');for(const [k,v] of Object.entries(resources)){const o=h('option','',v.name+' · '+(l.resources[k]||0));o.value=k;select.append(o);}qty.type='number';qty.min='1';qty.max='25';qty.value='1';qty.setAttribute('aria-label','Menge');price.type='number';price.min='1';price.max='200';price.value='5';price.setAttribute('aria-label','Gesamtpreis in Credits');form.append(h('h3','','Neues Angebot'),h('label','','Material'),select,h('label','','Menge'),qty,h('label','','Gesamtpreis in Credits'),price,button('Anbieten',()=>act('trade_offer',{resource:select.value,amount:Number(qty.value),price:Number(price.value)})));content.append(form);
      subheading('Offene Angebote');for(const o of l.trades||[]){const ownOffer=Number(o.seller_id)===uid,c=row(resources[o.resource]?.name+' × '+o.amount,o.name+' · '+o.price+' Credits');c.prepend(resourcePicture(o.resource,'trade-material-icon'));c.append(button(ownOffer?'Zurückziehen':'Kaufen',()=>act(ownOffer?'trade_cancel':'trade_buy',{offer:o.id}),'menu-btn',!ownOffer&&p.coins<o.price));content.append(c);}if(!l.trades?.length)content.append(h('p','empty-message','Zurzeit gibt es keine Angebote.'));return;
    }
    if(type==='community'){
      subheading('Inselgemeinschaften','Alle Pandas können kostenlos mitmachen. Erledige Weltaufgaben, sammle Materialien und spiele Minispiele.');const teamGrid=menuGrid();for(const [k,t] of Object.entries(lifeCfg.teams)){const c=card(t.name,l.team===k?'Deine Gemeinschaft':'Gemeinsam Ziele erreichen',t.icon);c.append(button(l.team===k?'Mitglied':'Beitreten',()=>act('team_join',{team:k}),'menu-btn',l.team===k||l.team_day===l.today));teamGrid.append(c);}
      for(const [scope,title,c] of [['island','Inselfest · Gemeinschaftsziel',l.event],['team','Tagesziel deiner Gemeinschaft',l.group]]){if(!c)continue;const r=card(title,c.progress+' / '+c.target+' Beiträge · '+c.participants+' / '+c.minimum_players+' Pandas');r.append(bar(c.progress,c.target),h('p','','Dein Beitrag: '+c.mine+' · Belohnung: '+c.reward+' Credits'),button(c.claimed?'Abgeholt':'Belohnung abholen',()=>act('community_claim',{scope}),'menu-btn',!c.ready||c.claimed));content.append(r);}
      subheading('Heutige Inselhelfer','Beiträge aus unterschiedlichen Aktivitäten.');for(const [i,v] of (l.leaders||[]).entries())content.append(row((i+1)+'. '+v.name,v.points+' Beiträge'));return;
    }
    if(type==='club'){
      const c=l.club||{},hero=h('div','club-hero');hero.append(h('div','club-mark','♛'),h('h3','','Pandoki Club'),h('p','',c.active?(c.lifetime?'Mitgliedschaft lebenslang aktiv':'Aktiv bis '+(c.expires_at||'').slice(0,10)):'Mehr Möglichkeiten für deinen individuellen Panda.'));content.append(hero);
      const features=menuGrid();features.append(card('Club-Kleidung','Drei besondere Kopfbedeckungen und drei Schals im Inselshop.','♛'),card('Club-Lodge','Eine gemütliche zusätzliche Insel-Lounge.','🏡'),card('Club-Zuhause','Exklusive Möbelvarianten und Nachtgold-Stil.','✦'),card('CLUB-Tag','Ein goldener Namenszusatz, auch im Chat.','★'));
      if(c.active)content.append(button('Club-Lodge besuchen',()=>travel('clubhouse'),'menu-btn gold-button'));
      features.append(card('Sternengarten','Zweiter Club-Ort mit eigenen Weltaktionen und zwei exklusiven Aufträgen.','✧'),card('Goldgreif','Ein exklusiver Doki, besondere Albumfunde und Wolkenpost-Rahmen.','♛'));
      if(c.active)content.append(button('Sternengarten betreten',()=>travel('club_garden'),'menu-btn gold-button'),button('Club-Aufträge im Questbuch',()=>openPanel('quest')));
      subheading('Mitgliedschaft','Die Hauptgeschichte, normale Gebiete, viele Dokis, Aufträge und Spiele bleiben kostenlos. Club-Abenteuer bringen kosmetische Extras statt Spielvorteile.');
      const plans=menuGrid();for(const plan of Object.values(c.plans||{})){const price=(plan.amount/100).toLocaleString('de-DE',{style:'currency',currency:'EUR'});const x=card(plan.name,plan.months?(plan.months===1?'Monatlich':'Alle '+plan.months+' Monate')+' · automatische Verlängerung':'Einmalzahlung · kein Abo');x.append(h('strong','club-price',price));plans.append(x);}
      const b=h('a','menu-btn club-link',c.checkout_enabled?'Test-Checkout / Mitgliedschaft verwalten':'Mitgliedschaft ansehen · Zahlungen deaktiviert');b.href='/club';content.append(b);return;
    }
  }
  function drawHorizonWorld(now){
    const live=state.living.horizon;if(!live)return;const r=state.me.region;
    if(['moon_temple','sanctuary','cloud_palace','sky'].includes(r))for(let i=0;i<18;i++)ellipse(45+(i*83%870)+Math.sin(now/1200+i)*10,90+(i*37%360),1.7,1.7,'#fff0a8aa');
    if(live.season==='winter'&&['town','glade','village'].includes(r))for(let i=0;i<22;i++)ellipse((i*93+Math.sin(now/1200+i)*16)%W,(i*61+now*.026)%H,1.4,1.4,'#fff9e4aa');
    if(live.event?.region===r){ellipse(480,440,33+Math.sin(now/300)*4,12,'#ffe493a0');if(!things?.stamp(ctx,signs.nameOf(live.event.icon),480,404+Math.sin(now/600)*4,58))txt(live.event.icon,480,408,26,'#fff4ac');label(live.event.name,480,459,'#6e5327');}
  }
  $('horizon-event')?.addEventListener('click',()=>openPanel('horizon'));
  function renderHorizonPanel(type){
    const p=state.panel,z=p?.horizon;if(!z){content.append(h('p','','Die Inseldaten werden geladen.'));return;}
    lifeNav(type);
    const cfg=horizonCfg,live=z.live||{},atHome=state.me.region==='home'&&Number(state.me.room_owner)===uid;
    if(type==='horizon'){
      const hint=interactions[live.treasure_clue];
      subheading('Tägliche Entdeckungen','Fische fangen, geheime Verstecke besuchen und gemeinsame Feste erleben.');
      if(hint){const c=card('Tagesschatz','Hinweis: '+regions[hint.region].name+' · '+hint.name+' · '+z.treasures+' Schätze gefunden','[[chest]]');c.append(button('Zum Gebiet',()=>travel(hint.region),'menu-btn',!canVisit(regions[hint.region])));if(state.me.region===hint.region)c.append(button('Zum Versteck',()=>{aimInteraction(live.treasure_clue);}));content.append(c);}
      if(live.event){const e=live.event,r=card(e.name,e.message,e.icon);r.append(button('Zum Event',()=>travel(e.region)),button('Belohnung am Eventpunkt',()=>act('horizon_event_claim'),'menu-btn gold-button',e.claimed||state.me.region!==e.region||Math.hypot(state.me.x-480,state.me.y-440)>80));content.append(r);}
      subheading('Fischalbum',Object.keys(z.fish||{}).length+' / '+Object.keys(cfg.fish||{}).length+' Arten entdeckt');
      const n=menuGrid();for(const [k,f] of Object.entries(cfg.fish||{})){const count=z.fish?.[k]||0,c=card(count?f.name:'Unentdeckter Fisch',count?'Gefangen: '+count:'Halte an Gewässern Ausschau.','🐟');n.append(c);}
      if(clubActive()){subheading('Club-Wochenabenteuer','Entzünde die Palastlaternen und verdiene einen exklusiven Schal.');content.append(button(z.club_week_claimed?'Wochenbelohnung erhalten':'Palast-Sternenseide abholen',()=>act('horizon_club_week'),'menu-btn gold-button',z.club_week_claimed));}
      return;
    }
    if(type==='garden'){
      subheading('Deine drei Beete','Pflanze Bambus oder Mondblumen. Die Ernte wächst auch während deiner Pause.');
      if(!atHome)content.append(button('Zu meinem Baumhaus',()=>travel('home',uid),'menu-btn gold-button'));
      const n=menuGrid();for(let plot=1;plot<=3;plot++){const g=(z.garden||[]).find(x=>x.plot===plot),c=card('Beet '+plot,g?(cfg.crops?.[g.crop]?.name||g.crop):'Freies Beet',g?.ready?'🌼':'🌱');if(g){c.append(h('p','',g.ready?'Erntebereit':Math.max(1,Math.ceil((g.ready_at-z.server_time)/60))+' Min. bis zur Ernte'),button('Ernten',()=>act('garden_harvest',{plot}),'menu-btn',!atHome||!g.ready));}else for(const [crop,v] of Object.entries(cfg.crops||{}))c.append(button(v.name+' · '+v.cost+' Credits',()=>act('garden_plant',{plot,crop}),'menu-btn',!atHome||p.coins<v.cost));n.append(c);}
      subheading('Hausmusik','Wähle die Melodie für dein Baumhaus. Musik lässt sich in den Spieleinstellungen aktivieren.');
      const m=menuGrid('region-list');for(const [music,name] of Object.entries(cfg.music||{}))m.append(button(name,()=>act('home_music',{music}),'region-choice'+(z.music===music?' selected':''),!atHome));content.append(button('Aktualisieren',()=>openPanel('garden'),'menu-btn light-btn'));return;
    }
    if(type==='relay'){
      subheading('Laternenstaffel','Sechs abwechselnde Züge mit einem bestätigten Freund. Fünf richtige Symbole ergeben eine gemeinsame Wochenbelohnung.');
      const friends=(p.friends||[]).filter(f=>f.status==='accepted'),runs=z.relay||[],symbols=cfg.symbols||['☀','☾','✿','✦'];
      for(const f of friends){const g=runs.find(x=>x.other===f.id),c=card(f.name,g?g.correct+' richtig · '+g.turn+'/6 Züge':'Noch keine Wochenrunde','🏮');
        if(!g)c.append(button('Einladen',()=>act('relay_invite',{target:f.id})));
        else if(g.status==='pending'){if(g.inviter!==uid)c.append(button('Annehmen',()=>act('relay_accept',{run:g.id})),button('Ablehnen',()=>act('relay_decline',{run:g.id}),'menu-btn light-btn'));else c.append(h('p','','Einladung wartet.'));}
        else if(g.status==='active'){c.append(h('p','',g.my_turn?'Dein Symbol: '+symbols[g.symbol]:'Dein Freund ist an der Reihe.'));if(g.my_turn)for(const [symbol,label] of symbols.entries())c.append(button(label,()=>act('relay_step',{run:g.id,turn:g.turn,symbol}),'region-choice'));}
        else if(g.status==='done')c.append(button('Wochenbelohnung abholen',()=>act('relay_claim',{run:g.id}),'menu-btn gold-button',g.correct<5||z.relay_claimed));else c.append(h('p','','Einladung abgelehnt.'));
        content.append(c);}
      if(!friends.length)content.append(h('p','','Finde zuerst einen Freund.'),button('Zu den Freunden',()=>openPanel('social')));content.append(button('Aktualisieren',()=>openPanel('relay'),'menu-btn light-btn'));return;
    }
    subheading('Private Team-Anfrage','Fragen, Bugs oder Sicherheitsprobleme. Bitte keine Passwörter oder privaten Kontaktdaten eingeben.');
    const sel=h('select','report-reason'),body=h('textarea','horizon-textarea');sel.setAttribute('aria-label','Kategorie');body.setAttribute('aria-label','Dein Anliegen');body.maxLength=500;body.placeholder='Beschreibe dein Anliegen (10–500 Zeichen)';for(const [k,name] of Object.entries(cfg.ticket_categories||{})){const o=h('option','',name);o.value=k;sel.append(o);}content.append(sel,body,button('Ticket absenden',()=>act('ticket_create',{category:sel.value,body:body.value})));
    for(const t of z.tickets||[]){const c=card('#'+t.id+' · '+(cfg.ticket_categories?.[t.category]||t.category),t.status==='open'?'Offen':'Abgeschlossen');c.append(h('p','',t.body));if(t.reply)c.append(h('p','','Team: '+t.reply));content.append(c);}
  }
  let fashionFilter={shop:{slot:'all',access:'all',page:0},wardrobe:{slot:'all',access:'all',page:0}};
  function nextSelect(entries,label){const n=h('select','life-field');n.setAttribute('aria-label',label);for(const [key,name] of entries){const o=h('option','',name);o.value=key;n.append(o);}return n;}
  function lookPreview(eq,style){const c=h('canvas','look-preview');c.width=180;c.height=200;c.setAttribute('aria-label','Vorschau der Kleidung');const g=c.getContext('2d');if(!g||!idleSkins)return c;drawNextGear(eq||{},0,90,175,145,true,g);drawIdle(g,idleSkins,style||'classic',0,90,175,145);drawNextGear(eq||{},0,90,175,145,false,g);return c;}
  function renderFashion(type){
    const p=state.panel,f=fashionFilter[type],ward=type==='wardrobe',slots={all:'Alle',...nextCfg.slots,furniture:'Möbel',petgear:'Doki-Zubehör'};
    if(ward){const lead=card('Dein Look','Ausrüstung wird dauerhaft gespeichert. Kopf und Schal erscheinen vollständig in der Welt.');lead.prepend(lookPreview(p.equipped,state.me.style));lead.append(button('Gespeicherte Outfits',()=>openPanel('outfits')),button('Zum Shop',()=>openPanel('shop')));const worn=h('div','worn-items');for(const k of Object.values(p.equipped||{}))if(items[k]){const n=itemPicture(k);n.title=items[k].name;n.setAttribute('role','img');n.setAttribute('aria-label',items[k].name);n.setAttribute('aria-hidden','false');worn.append(n);}lead.append(worn);content.append(lead);const styles=menuGrid('region-list');for(const [key,name] of [['classic','Wald'],['mint','Minze'],['sunset','Sonne'],['night','Stern']])styles.append(button(name,()=>act('style',{style:key}),'region-choice',state.me.style===key));}
    else subheading('Inselboutique',p.coins+' Credits · Kleidung, Accessoires und Einrichtung');
    const filters=h('div','fashion-filters'),cat=nextSelect(Object.entries(slots).filter(([k])=>!ward||!['furniture','petgear'].includes(k)),'Kategorie'),access=nextSelect([['all','Alle Freischaltungen'],['free','Standard'],['club','Club'],['beta','Beta'],['team','Team']],'Freischaltung');cat.value=f.slot;access.value=f.access;cat.addEventListener('change',()=>{f.slot=cat.value;f.page=0;renderPanel(type);});access.addEventListener('change',()=>{f.access=access.value;f.page=0;renderPanel(type);});filters.append(cat,access);content.append(filters);
    const list=Object.entries(items).filter(([k,v])=>(!ward||owned(k)&&!['furniture','petgear'].includes(v.type))&&(f.slot==='all'||v.type===f.slot)&&(f.access==='all'||(f.access==='club'?v.club_only:f.access==='beta'?v.beta_only:f.access==='team'?v.team_only:!v.club_only&&!v.beta_only&&!v.team_only)));
    const pages=Math.max(1,Math.ceil(list.length/24));f.page=Math.min(f.page,pages-1);const grid=menuGrid('adventure-grid fashion-grid');
    for(const [k,v] of list.slice(f.page*24,f.page*24+24)){const c=card(v.name,slots[v.type]||v.type);c.prepend(itemPicture(k));if(v.club_only)c.append(pill('♛ CLUB'));if(v.beta_only)c.append(pill('✦ BETA'));if(v.team_only)c.append(pill('TEAM'));if(v.rarity)c.append(pill(nextCfg.rarities[v.rarity]||v.rarity));const eq=p.equipped?.[v.type]===k,source=v.event_only?'Festbelohnung':v.album_only?'Album':v.quest_only?'Quest':v.craft_only?'Werkstatt':null;
      if(ward)c.append(button(eq?'Ablegen':'Anziehen',()=>act('equip',{slot:v.type,item:eq?null:k}),'menu-btn',!eq&&accessLocked(v)));else c.append(pill(source||v.price+' Credits'),button(owned(k)?'Im Besitz':source||'Kaufen',()=>act('buy',{item:k}),'menu-btn',owned(k)||!!source||p.coins<v.price||accessLocked(v)));grid.append(c);}
    if(!list.length)grid.append(h('p','','In dieser Kategorie ist noch nichts vorhanden.'));const nav=menuGrid('region-list');nav.append(button('‹ Zurück',()=>{f.page--;renderPanel(type);},'region-choice',f.page===0),pill((f.page+1)+' / '+pages+' · '+list.length+' Artikel'),button('Weiter ›',()=>{f.page++;renderPanel(type);},'region-choice',f.page>=pages-1));
  }
  async function goSpot(k){const o=interactions[k];if(!o)return;if(state.me.region!==o.region)await travel(o.region);if(o.region==='home'){const room=k==='home_prepare'?'kitchen':['home_window','home_finish'].includes(k)?'hall':null;if(room&&state.me.home_room!==room)await act('next_home_room',{room});}aimInteraction(k);}
  function nearSpot(k){const o=interactions[k];return !!o&&state.me.region===o.region&&Math.hypot(state.me.x-o.x,state.me.y-o.y)<=60;}
  function renderNextPanel(type){
    const p=state.panel,n=p?.next;if(!n){content.append(h('p','','Daten werden geladen …'));return;}
    const tabs=menuGrid('region-list');for(const [k,name] of [['islandlife','Übersicht'],['jobs','Aufträge'],['season','Feste'],['show','Schau'],['rooms','Zimmer'],['outfits','Outfits'],['gifts','Geschenke'],['dokicare','Dokis']])tabs.append(button(name,()=>openPanel(k),'region-choice'+(type===k?' selected':'')));
    if(type==='islandlife'){if(clubActive())content.append(button(n.club_month_claimed?'Monatsgeschenk abgeholt':'Club-Monatsgeschenk abholen',()=>act('next_club_month'),'menu-btn gold-button',n.club_month_claimed));const grid=menuGrid();for(const [k,name,desc,icon] of [['jobs','Berufe & Lieferaufträge','Material sammeln und Aufträge abschließen.','✉'],['season','Festwiese','Fünf saisonale Funde und wechselnde Aktivitäten.','✦'],['show','Insel-Schau','Präsentiere dein Outfit oder deinen Doki.','★'],['rooms','Baumhaus','Räume, Farben, Besuch und Party.','⌂'],['outfits','Garderobe','Speichere deine Lieblingslooks.','♢'],['gifts','Freundschaften','Verschicke Materialien an Freunde.','♥'],['dokicare','Doki-Schule','Pflege und trainiere deinen Begleiter.','✿']]){const c=card(name,desc,icon);c.append(button('Öffnen',()=>openPanel(k)));grid.append(c);}content.append(button('Nachtwald besuchen',()=>travel('night_grove'),'menu-btn',!state.living.next?.night),button('Zu den Inselspielen',()=>openPanel('games')));return;}
    if(type==='jobs'){subheading('Zeitaufträge','10 Minuten pro Auftrag. Abholung und Abgabe erfolgen vor Ort.');for(const [k,j] of Object.entries(nextCfg.jobs)){const active=n.job?.key===k&&n.job.expires>n.now,c=row(j.name,active?'Noch '+Math.ceil((n.job.expires-n.now)/60)+' Minuten':Object.entries(j.requirements).map(([m,q])=>q+' '+(lifeCfg.resources[m]?.name||m)).join(', ')||'Keine Materialien nötig');c.append(button(active?'Zur Abgabe':'Auftrag abholen',()=>goSpot(active?j.finish:j.start)));content.append(c);}if(n.job)content.append(button('Auftrag abbrechen',()=>act('next_job_cancel')));
      subheading('Händlerankauf',n.market_open?'Geöffnet: 06–23 Uhr (Berlin) · maximal 25 Materialien täglich.':'Der Händler hat geschlossen.');const c=card('Verkaufen');const resource=nextSelect(Object.entries(nextCfg.sell).map(([k,v])=>[k,(lifeCfg.resources[k]?.name||k)+' · '+v+' Credits · '+(p.life.resources[k]||0)+' im Beutel']),'Material'),amount=h('input','life-field');amount.type='number';amount.min='1';amount.max='10';amount.value='1';amount.setAttribute('aria-label','Menge');c.append(resource,amount,button(nearSpot('market_sell')?'Verkaufen':'Zum Händler gehen',()=>nearSpot('market_sell')?act('next_sell',{resource:resource.value,amount:Number(amount.value)}):goSpot('market_sell'),'menu-btn',!n.market_open));content.append(c);return;}
    if(type==='season'){subheading(n.season.name,'Sammle fünf Festmarken für einen exklusiven saisonalen Schal.');content.append(bar(n.marks.length,5));for(let i=0;i<5;i++){const k='seasonal_mark'+i;content.append(button((n.marks.includes(i)?'✓ ':'✦ ')+'Festfund '+(i+1),()=>goSpot(k)));}content.append(button('Zur Festwiese',()=>travel('festival')),button('Inselaufgabe',()=>goSpot('pulse_station')),button('Musik spielen',()=>goSpot('music_festival')));return;}
    if(type==='rooms'){const mine=state.me.region==='home'&&Number(state.me.room_owner)===uid;if(state.me.region!=='home')content.append(button('Mein Baumhaus betreten',()=>travel('home',uid)));else{const grid=menuGrid('region-list');for(const [k,r] of Object.entries(n.rooms))grid.append(button((r.club_only?'♛ ':'')+r.name+(!r.allowed?' · Hausstufe '+r.level:''),()=>act('next_home_room',{room:k}),'region-choice',!r.allowed||state.me.home_room===k));}if(mine){subheading('Raumgestaltung');content.append(button('Möbel platzieren',()=>openPanel('home')));const grid=menuGrid('region-list');for(const [k,v] of Object.entries(nextCfg.palette))grid.append(button(v.name,()=>act('next_room_color',{color:k}),'region-choice',v.club_only&&!clubActive()));content.append(button(n.party_until>n.now?'Party beenden':'Party für 30 Min. starten',()=>act('next_party')));}subheading('Besuchseinstellungen','Nur bestätigte Freunde oder niemand. Dein Baumhaus-Chat gilt für alle Zimmer.');content.append(button(n.visitors==='friends'?'Besuche sperren':'Freunde zulassen',()=>act('next_visitors',{mode:n.visitors==='friends'?'closed':'friends'})));return;}
    if(type==='outfits'){subheading('Lieblingslooks',n.outfit_limit+' Speicherplätze verfügbar.');const g=menuGrid();for(let i=1;i<=n.outfit_limit;i++){const o=n.outfits[i],c=card('Outfit '+i,o?'Gespeichert':'Freier Platz');if(o)c.prepend(lookPreview(o.equipment,o.style));c.append(button(o?'Überschreiben':'Aktuellen Look speichern',()=>act('next_outfit_save',{slot:i})));if(o)c.append(button('Anziehen',()=>act('next_outfit_load',{slot:i})),button('Löschen',()=>act('next_outfit_remove',{slot:i})));g.append(c);}return;}
    if(type==='gifts'){subheading('Freundschaftspost','Drei Materialgeschenke pro Tag. Jedes Geschenk stärkt eure Freundschaft.');const f=(p.friends||[]).filter(f=>f.status==='accepted');for(const friend of f){const c=card(friend.name,(n.friend_points[friend.id]||0)+' Freundschaftspunkte'),select=nextSelect(Object.entries(lifeCfg.resources).filter(([k])=>(p.life.resources[k]||0)>0).map(([k,r])=>[k,r.name]),'Geschenk');c.append(select,button('Schenken',()=>act('next_gift',{target:friend.id,resource:select.value}),'menu-btn',!Object.values(p.life.resources).some(x=>x>0)));content.append(c);}subheading('Erhaltene Geschenke');for(const g of n.gifts||[]){const c=row(g.name,(lifeCfg.resources[g.resource]?.name||g.resource)+' × '+g.amount);c.prepend(resourcePicture(g.resource,'trade-material-icon'));content.append(c);}return;}
    if(type==='show'){subheading('Die Schauen der Woche','Teilnahme nur vor Ort. Bis zu fünf Stimmen pro Tag, keine Stimme für dich selbst.');for(const [kind,k,name] of [['fashion','fashion_stage','Modeschau'],['pet','pet_show','Doki-Schau']])content.append(button(nearSpot(k)?name+': teilnehmen':'Zur '+name,()=>nearSpot(k)?act('next_show_enter',{kind}):goSpot(k)));const grid=menuGrid();for(const a of n.shows||[]){const c=card(a.name,(a.kind==='pet'?'Doki-Schau':'Modeschau')+' · '+a.votes+' Stimmen');if(a.kind==='pet'&&a.snapshot.pet)c.prepend(petPicture(a.snapshot.pet));else if(a.kind==='fashion')c.prepend(lookPreview(a.snapshot.equipment,a.snapshot.style));c.append(button(a.voted?'Abgestimmt':'Stimme geben',()=>act('next_show_vote',{show:a.id}),'menu-btn',a.voted||a.user_id===uid));grid.append(c);}return;}
    if(type==='dokicare'){subheading('Dein Doki','Füttern, spielen, trainieren und ausruhen.');if(p.pet.key){const c=card(pets[p.pet.key]?.name||'Doki','Entwicklungsstufe '+(n.needs?.stage||1));c.prepend(petPicture(p.pet.key,p.pet.xp));for(const [k,label] of [['hunger','Sättigung'],['energy','Energie'],['joy','Laune']])if(n.needs?.[k]!=null)c.append(h('p','',label),bar(n.needs[k],100));const gear=h('div','worn-items');for(const [k,v] of Object.entries(items).filter(([k,v])=>v.type==='petgear'&&owned(k))){const b=button(v.name,()=>act('next_petgear',{item:k}),'menu-btn',accessLocked(v));b.prepend(itemPicture(k));gear.append(b);}c.append(gear,button('Zubehör ablegen',()=>act('next_petgear',{item:null})),button('Doki-Sammlung',()=>openPanel('pet')));content.append(c);}content.append(button('Doki-Schule betreten',()=>travel('pet_school')),button('Zum Zubehör-Shop',()=>openPanel('shop')));return;}
  }
  function renderPanel(type){
    if(!panelNames[type])return;activePanel=type;
    $('panel-subtitle').textContent=panelNames[type][0];$('panel-title').textContent=panelNames[type][1];
    dialog.classList.toggle('team-panel',type==='team');dialog.classList.toggle('map-panel',type==='map');syncDock();
    const p=state.panel;content.replaceChildren();
    if(type==='npc'){renderNpc();return;}
    if(type==='team'){const link=$('team-toggle');if(!link)return;const frame=h('iframe','team-frame');frame.src=link.dataset.teamUrl;frame.title='Pandoki Teamzentrale';content.append(frame);return;}
    if(!p&&type!=='map'&&type!=='emotes'){content.append(h('p','panel-intro','Deine Daten werden geladen …'));return;}
    if(nextCfg.rooms&&['islandlife','jobs','season','show','rooms','outfits','gifts','dokicare'].includes(type)){renderNextPanel(type);return;}if(nextCfg.rooms&&['shop','wardrobe'].includes(type)){renderFashion(type);return;}if(type==='fieldbook'){renderFieldBook();return;}
    if(['horizon','garden','relay','support'].includes(type)){renderHorizonPanel(type);return;}
    if(['expedition','mail'].includes(type)){renderExpeditionPanel(type);return;}
    if(['life','trade','community','club'].includes(type)){renderLifePanel(type);return;}
    if(type==='map'){renderMap();return;}
    if(type==='quest'){
      const quick=menuGrid('region-list');quick.append(button('[[books]]Abenteueralbum',()=>openPanel('expedition'),'region-choice'),button('[[letter]]Wolkenpost',()=>openPanel('mail'),'region-choice'));renderStoryBook();subheading('Insel-Erfolge','Zusätzliche tägliche Aufgaben und langfristige Erfolge.');
      const top=row('Level '+p.level+' · '+p.experience+' XP','Erfahrung bis zum nächsten Level');top.append(bar(p.experience%25,25),pill(String(p.coins)+' Münzen'));content.append(top);
      const n=menuGrid('quest-list');Object.entries(p.quests||{}).forEach(([key,q])=>{const r=row(q.name,q.description);const prog=h('div','quest-tracker');prog.append(bar(q.progress,q.target),h('small','',Math.min(q.progress,q.target)+' / '+q.target+' · '+q.coins+' Münzen / '+q.xp+' XP'));r.append(prog,button(q.claimed?'✓ Abgeschlossen':q.progress>=q.target?'Abholen':'Offen',()=>act('quest',{quest:key}),'menu-btn',q.claimed||q.progress<q.target));n.append(r);});
      const earned=Object.entries(p.quests||{}).filter(([k,q])=>q.claimed&&!q.daily);if(earned.length){subheading('Deine Abzeichen','Für einmalig abgeschlossene Aufgaben.');const trophies=menuGrid('region-list');earned.forEach(([k,q])=>trophies.append(pill('★ '+q.name)));}subheading('Aktuelles Fest',p.event.name+' · tägliche Belohnung am Laternenhafen.');
      content.append(button(p.event.claimed?'✓ Heute abgeholt':state.me.region==='harbor'?'Festbelohnung abholen':'Zum Laternenhafen',()=>state.me.region==='harbor'?act('event'):travel('harbor'),'menu-btn gold-button',p.event.claimed));return;
    }
    if(type==='wardrobe'){
      subheading('Fell- und Schalfarbe','Wähle jederzeit deinen Grundlook.');const n=menuGrid();
      [['classic','Waldpanda','#4c7044'],['mint','Minzblatt','#50a797'],['sunset','Sonnenfell','#bc6c4b'],['night','Sternennacht','#7860ae']].forEach(([key,name,color])=>{const c=card(name,'Grundlook','[[m_panda]]');c.querySelector('.item-icon').style.background=color;c.append(button(state.me.style===key?'Aktiv':'Anziehen',()=>act('style',{style:key}),'menu-btn',state.me.style===key));n.append(c);});
      subheading('Dein Inventar','Besessene Kleidung erscheint hier.');const inv=menuGrid();
      Object.entries(items).filter(([key,v])=>owned(key)&&v.type!=='furniture').forEach(([key,v])=>{const c=card(v.name,v.type==='hat'?'Kopfbedeckung':'Schal');c.prepend(itemPicture(key));const eq=p.equipped?.[v.type]===key;if(v.beta_only)c.append(pill('✦ BETA'));else if(v.club_only)c.append(pill('CLUB'));c.append(button(eq?'Ablegen':accessLocked(v)?'Exklusiv gesperrt':'Anziehen',()=>act('equip',{slot:v.type,item:eq?null:key}),'menu-btn',!eq&&accessLocked(v)));inv.append(c);});
      if(!inv.children.length)inv.append(h('p','empty-message','Du hast noch keine Kleidung gekauft.'));
      content.append(button('Zur Garderobe im Shop',()=>openPanel('shop')));return;
    }
    if(type==='shop'){
      subheading('Marktplatz',p.coins+' Münzen verfügbar · Alle Einkäufe werden gespeichert.');
      const n=menuGrid();
      for(const [key,v] of Object.entries(items)){const c=card(v.name,v.type==='furniture'?'Möbelstück':v.type==='hat'?'Kopfbedeckung':'Schal');c.prepend(itemPicture(key));if(v.beta_only)c.append(pill('✦ BETA'));else if(v.club_only)c.append(pill('CLUB'));else c.append(pill('Für alle'));const source=v.event_only?'Festbelohnung':v.album_only?'Album-Belohnung':v.quest_only?'Questbelohnung':v.craft_only?'Werkstatt':null;c.append(pill(source||v.price+' Münzen'),button(owned(key)?'✓ Im Besitz':source||'Kaufen',()=>act('buy',{item:key}),'menu-btn',owned(key)||!!source||p.coins<v.price||accessLocked(v)));n.append(c);}
      return;
    }
    if(type==='home'){
      if(nextCfg.rooms)content.append(button('Zimmer, Farben & Besucher',()=>openPanel('rooms'),'menu-btn gold-button'));content.append(button('Garten & Hausmusik',()=>openPanel('garden'),'menu-btn gold-button'));
      const mine=state.me.region==='home'&&state.me.room_owner===uid;
      subheading('Dein Baumhaus',mine?'Wähle ein Möbelstück und klicke anschließend auf den Boden, um es zu platzieren.':'Dein Zuhause ist nur für dich und bestätigte Freunde zugänglich.');
      if(!mine){
        content.append(button('Mein Baumhaus betreten',()=>travel('home',uid),'menu-btn gold-button'));
        if(state.me.region==='home')content.append(button('Für dieses Baumhaus abstimmen',()=>act('house_vote')));
      }else{
        const l=p.life;if(l){const top=row('Baumhaus-Stufe '+l.home_level,'Plätze: '+Object.keys(p.home).length+' / '+[0,6,10,16][l.home_level]);if(l.home_level<3)top.append(button('Ausbauen · '+(l.home_level*80)+' Credits',()=>act('home_upgrade'),'menu-btn',p.coins<l.home_level*80));content.append(top);const styles=menuGrid('region-list');for(const [k,v] of Object.entries(lifeCfg.house_styles))styles.append(button((v.club_only?'♛ ':'')+v.name,()=>act('home_style',{style:k}),'region-choice'+(l.house_style===k?' selected':''),v.club_only&&!clubActive()));}
        const n=menuGrid();
        Object.entries(items).filter(([key,v])=>v.type==='furniture'&&owned(key)).forEach(([key,v])=>{
          const c=card(v.name,p.home[key]?'Platziert':'Im Inventar');c.prepend(itemPicture(key));
          c.append(button(p.home[key]?'Umstellen':'Platzieren',()=>{placing=key;placementRotation=p.home[key]?.rotation||0;dialog.close();canvas.focus?.();status('Klicke auf einen Platz für '+v.name+' · R zum Drehen.');},'menu-btn',v.club_only&&!clubActive()));
          if(p.home[key])c.append(button('Drehen',()=>act('decorate',{item:key,x:p.home[key].x,y:p.home[key].y,rotation:((p.home[key].rotation||0)+1)%4}).then(refreshHome),'menu-btn light-btn',v.club_only&&!clubActive()));
          if(p.home[key])c.append(button('Einpacken',()=>act('undecorate',{item:key}).then(refreshHome),'menu-btn light-btn'));n.append(c);
        });
        if(!n.children.length)n.append(h('p','empty-message','Dein Baumhaus ist noch leer. Im Shop findest du Möbel.'));
        content.append(button('Möbel kaufen',()=>openPanel('shop')));
      }
      if(p.contest){
        subheading('Baumhaus des Monats','Freiwilliger Wettbewerb · '+p.contest.month+' · Freunde können beim Besuch ihre Stimme abgeben.');
        content.append(button(p.contest.opted_in?'Teilnahme beenden':'Am Wettbewerb teilnehmen',()=>act('showcase',{enabled:!p.contest.opted_in})));
        if(p.contest.leaders.length)p.contest.leaders.forEach((v,i)=>{const r=row((i+1)+'. '+v.name,v.votes+' Stimmen');content.append(r);});
        else content.append(h('p','empty-message','Diesen Monat gibt es noch keine Stimmen.'));
      }
      return;
    }
    if(type==='pet'){
      if(nextCfg.rooms)content.append(button('Pflege, Doki-Schule & Zubehör',()=>openPanel('dokicare'),'menu-btn gold-button'));const current=p.pet.key,ownedPets=p.expeditions?.doki||{};
      if(current&&pets[current]){
        const c=card(pets[current].name,'Doki-Level '+p.pet.level+' · '+p.pet.xp+' XP');c.prepend(petPicture(current,p.pet.xp));c.append(bar(p.pet.xp%20,20));
        const actions=h('div','panel-actions');actions.append(button('Füttern · 2 Münzen',()=>act('feed')),button('Spielen',()=>act('petplay')),button('Tricktraining · 1 Snack',()=>act('pet_train'),'menu-btn',!(p.life?.resources?.snack>0)));if(p.horizon?.care){const care=p.horizon.care;c.append(h('p','','Bindung: '+care.bond+' / 100'),bar(care.bond,100));actions.append(button('Doki pflegen',()=>act('horizon_care'),'menu-btn',care.next>p.horizon.server_time));}
        c.append(actions);content.append(c);
        subheading('Tricks','Mit mehr Doki-XP werden neue Tricks freigeschaltet.');const tricks=menuGrid('region-list');for(const [k,t] of Object.entries(catalog.expeditions?.tricks||{}))tricks.append(button(t.name+' · '+t.xp+' XP',async()=>{await act('doki_trick',{trick:k});dialog.close();},'region-choice',p.pet.xp<t.xp));
      }
      subheading('Deine Doki-Sammlung','Adoptiere mehrere Dokis und wechsle jederzeit. Alle bisherigen XP bleiben erhalten.');const n=menuGrid('pet-grid');
      for(const [key,v] of Object.entries(pets)){const o=ownedPets[key]||(current===key?p.pet:null),locked=accessLocked(v),c=card(v.name,o?'Level '+o.level+' · '+o.xp+' XP':v.egg_only?'Geheimnisvolles Ei':v.price+' Credits');c.prepend(petPicture(key,o?.xp||0));if(v.beta_only)c.append(pill('✦ BETA'));else if(v.club_only)c.append(pill('♛ CLUB'));if(v.hatch_minutes&&!o){const end=p.next?.eggs?.[key],wait=Math.max(0,Math.ceil((end-(p.next?.now||0))/60));c.append(pill(nextCfg.rarities?.[v.rarity]||'Ei'),h('p','',end?(wait?'Noch '+wait+' Min.':'Bereit zum Schlüpfen'):v.hatch_minutes+' Min. Brutzeit'),button(end?(wait?'Wächst …':'Schlüpfen lassen'):'Ei kaufen · '+v.price+' Credits',()=>act(end?'next_egg_hatch':'next_egg_start',{pet:key}),'menu-btn gold-button',locked||!!(end&&wait)||(!end&&p.coins<v.price)));}else if(v.egg_only&&!o){const ready=p.horizon?.eggs?.[key]?.ready;c.append(h('p','',key==='starfox'?'Drei Fischarten entdecken oder Wächterabenteuer beenden.':'Palastabenteuer mit aktiver Clubmitgliedschaft beenden.'));c.append(button(ready?'Ei schlüpfen lassen':'Ei noch gesperrt',()=>act('horizon_egg',{pet:key}),'menu-btn gold-button',locked||!ready));}else c.append(button(locked?'Exklusiv gesperrt':current===key?'Begleitet dich':o?'Auswählen':'Adoptieren',()=>act(o?'doki_select':'adopt',{pet:key}),'menu-btn gold-button',locked||current===key||(!o&&p.coins<v.price)));n.append(c);}
      return;
    }
    if(type==='social'){
      if(nextCfg.rooms)content.append(button('Geschenke & Freundschaftspunkte',()=>openPanel('gifts'),'menu-btn gold-button'));content.append(button('Laternenstaffel mit Freunden',()=>openPanel('relay'),'menu-btn gold-button'));
      content.append(button('Wolkenpost · '+(p.expeditions?.unread||0)+' ungelesen',()=>openPanel('mail'),'menu-btn gold-button'));
      subheading('Freunde finden','Suche nach dem genauen öffentlichen Spielernamen. Keine freien Nachrichten.');
      const form=h('form','friend-search');const input=h('input');input.placeholder='Spielername';input.maxLength=20;input.required=true;input.setAttribute('aria-label','Spielername');const submit=h('button','menu-btn','Suchen');submit.type='submit';form.append(input,submit);form.addEventListener('submit',async e=>{e.preventDefault();try{const r=await act('find_friend',{name:input.value},{noRender:true});selectedPlayer=r.found;renderPanel('social');}catch(err){flash(err.message);}});content.append(form);
      if(selectedPlayer&&selectedPlayer.id!==uid){
        const c=card(selectedPlayer.name,'Spielerinteraktion');const actions=h('div','panel-actions');const t=selectedPlayer.id;
        actions.append(button('Freundschaft anfragen',()=>act('friend_request',{target:t})),button('Blockieren',async()=>{await act('block',{target:t});selectedPlayer=null;renderPanel('social');},'menu-btn light-btn'));
        const select=h('select','report-reason');select.setAttribute('aria-label','Meldegrund');for(const [v,label] of [['name','Unpassender Name'],['harassment','Belästigung'],['spam','Spam'],['other','Sonstiges']]){const opt=h('option','',label);opt.value=v;select.append(opt);}
        actions.append(select,button('Melden',()=>act('report',{target:t,reason:select.value}),'menu-btn warning-btn'));c.append(actions);content.append(c);
      }
      subheading('Deine Liste','Bestätigte Freunde können einander besuchen.');
      const n=menuGrid('quest-list');for(const f of p.friends||[]){const r=row(f.name,(f.status==='accepted'?(f.online?'Online':'Offline'):(f.incoming?'Anfrage erhalten':'Anfrage gesendet')));const a=h('div','panel-actions');
        if(f.status==='pending'&&f.incoming)a.append(button('Annehmen',()=>act('friend_accept',{target:f.id})));
        if(f.status==='accepted'){if(f.online&&f.region)a.append(button('Hingehen',()=>act('join_friend',{target:f.id})));a.append(button('Baumhaus',()=>travel('home',f.id)));}
        a.append(button('Entfernen',()=>act('friend_remove',{target:f.id}),'menu-btn light-btn'));r.append(a);n.append(r);}
      if(!n.children.length)n.append(h('p','empty-message','Noch keine Freundschaften.'));
      if(p.blocks?.length){subheading('Blockierte Pandas');p.blocks.forEach(b=>{const r=row(b.name,'Blockiert');r.append(button('Freigeben',()=>act('unblock',{target:b.id})));content.append(r);});}
      return;
    }
    if(type==='emotes'){
      subheading('Freundliche Grüße','Die vorgegebenen Nachrichten erscheinen kurz über deinem Panda.');const n=menuGrid('emote-grid');
      Object.entries(emotes).forEach(([key,label])=>n.append(button('[['+(EMOTE_ART[key]||'m_smile')+']]'+label,()=>sendEmote(key),'emote-choice',key==='star_dance'&&!clubActive())));return;
    }
    if(type==='games'){
      if(game){renderChallenge();return;}
      subheading('Insel-Minispiele','Bis zu fünf gewonnene Runden werden pro Tag mit Münzen und XP belohnt.');
      const n=menuGrid();for(const [key,g] of Object.entries(games)){const c=card(g.name,regions[g.region].name+' · '+g.reward+' Münzen pro belohnter Runde','[['+(GAME_ART[key]||'m_games')+']]');c.append(h('p','',g.instruction),button(state.me.region===g.region?'Spielen ▶':'Zum Spielort',()=>state.me.region===g.region?startGame(key):travel(g.region),'menu-btn gold-button'));n.append(c);}return;
    }
  }
  /* ---------- Interactive island map ---------- */
  // Junctions of the painted paths, in percent of island.png.
  const MAP_NODES={n1:[53,19],n2:[48,27],n3:[36,31],n4:[36,43],n5:[34,50],n6:[42,53],n7:[51,56],n8:[62,53],n9:[68,49],n10:[65,41],n11:[67,31],n12:[73,24],n13:[25,54],n14:[17,55],n15:[24,64],n16:[50,64],n17:[64,66],n18:[78,47],n19:[50,51]};
  const MAP_ROADS=['n1-n2','n2-n3','n3-n4','n4-n5','n5-n6','n6-n7','n7-n8','n8-n9','n9-n10','n10-n11','n11-n12','n5-n13','n13-n14','n14-n15','n7-n16','n8-n17','n9-n18','n7-n19'].map(v=>v.split('-'));
  const EMOTE_ART={sit:'bench',sleep:'moon',swim:'bubbles',star_dance:'star',swing:'chime',wave:'m_smile',heart:'heart',happy:'sun',thanks:'bloom',bye:'cloud',dance:'note',jump:'ball',follow:'paw',game:'m_games',help:'bubble'};
  const NAV_ART={life:'tools',trade:'stall',community:'m_friends',expedition:'books',mail:'letter',club:'crown',horizon:'ticket',fieldbook:'compass',garden:'sprout',relay:'redlamp',support:'bubble'};
  const GAME_ART={fishing:'rod',memory:'redlamp',fair_lights:'carousel',runes:'rune',starpath:'star',post_sort:'letter',treasure:'chest',race:'flag'};
  const MAP_ICONS={festival:'[[garland]]',night_grove:'[[moon]]',pet_school:'[[paw]]',moon_temple:'[[orb]]',cloud_palace:'[[palace]]',cafe:'[[tea]]',sanctuary:'[[shield]]',archive:'[[books]]',observatory:'[[telescope]]',waterfall:'[[fountain]]',poststation:'[[letter]]',club_garden:'[[moonflower]]',glade:'[[bamboo]]',town:'[[redlamp]]',beach:'[[umbrella]]',forest:'[[mushroom]]',mountain:'[[mountain]]',harbor:'[[anchor]]',village:'[[m_home]]',cave:'[[amethyst]]',coral:'[[shell]]',temple:'[[rune]]',frost:'[[ice]]',sky:'[[cloud]]',fair:'[[ferris]]',market:'[[stall]]',clubhouse:'[[crown]]',grotto:'[[emerald]]'};
  const mapView={z:1,x:0,y:0,pick:null,quests:true,finds:true,games:true,friends:true};let mapUI=null;
  const calm=typeof matchMedia==='function'&&matchMedia('(prefers-reduced-motion: reduce)').matches;
  const mapParent=key=>({home:'village',boutique:'town'}[key]||key);
  const mapRegion=()=>mapParent(state.me.region);
  const mapKeys=()=>Object.keys(regions).filter(k=>regions[k].pin);
  const mapSpot=key=>[regions[key].pin[0]/100*W,regions[key].pin[1]/100*H];
  const pct=(n,x,y)=>{n.style.left=x/W*100+'%';n.style.top=y/H*100+'%';return n;};
  function mapPath(from,to){
    const at=k=>[MAP_NODES[k][0]/100*W,MAP_NODES[k][1]/100*H],near=p=>Object.keys(MAP_NODES).map(k=>[k,Math.hypot(at(k)[0]-p[0],at(k)[1]-p[1])]).sort((a,b)=>a[1]-b[1])[0][0];
    const a=mapSpot(from),b=mapSpot(to),start=near(a),goal=near(b),cost={[start]:0},prev={},open=[start];
    while(open.length){open.sort((u,v)=>cost[u]-cost[v]);const k=open.shift();if(k===goal)break;for(const road of MAP_ROADS){if(!road.includes(k))continue;const n=road[0]===k?road[1]:road[0],c=cost[k]+Math.hypot(at(k)[0]-at(n)[0],at(k)[1]-at(n)[1]);if(c<(cost[n]??Infinity)){cost[n]=c;prev[n]=k;open.push(n);}}}
    const road=[];for(let k=goal;k;k=prev[k])road.unshift(at(k));const direct=Math.hypot(a[0]-b[0],a[1]-b[1]);
    return start===goal||cost[goal]>direct*2.2?[a,b]:[a,...road,b];
  }
  /** Why a region is closed, or an empty string. The server checks the same rules again. */
  function mapLock(key){
    const r=regions[key];if(canVisit(r))return '';
    if(r.club_only&&!clubActive())return 'Nur für Club-Mitglieder.';
    if(r.night_only&&!state.living.next?.night)return 'Öffnet nachts von 20 bis 6 Uhr.';
    if(r.story_unlock)return 'Schließe zuerst „'+(storyQuests[r.story_unlock]?.name||'die Inselgeschichte')+'“ ab.';
    return 'Noch nicht freigeschaltet.';
  }
  function mapQuests(key){return Object.keys(storyQuests).filter(k=>{const s=storyStatus(k);if(!['ready','available','active'].includes(s.status)||(storyQuests[k].club_only&&!clubActive()))return false;const d=stepDestination(storyQuests[k],s);return d&&mapParent(d.region)===key;});}
  const mapFriends=key=>(state.panel?.friends||[]).filter(f=>f.status==='accepted'&&f.online&&f.region&&mapParent(f.region)===key);
  function mapApply(){
    const u=mapUI;if(!u)return;const w=u.box.clientWidth,hh=u.box.clientHeight,k=w/W;if(!w)return;
    mapView.z=clamp(mapView.z,Math.max(1,hh/k/H),4);const vw=W/mapView.z,vh=hh/k/mapView.z;mapView.x=clamp(mapView.x,0,W-vw);mapView.y=clamp(mapView.y,0,Math.max(0,H-vh));
    u.world.style.transform='translate('+-mapView.x*k*mapView.z+'px,'+-mapView.y*k*mapView.z+'px) scale('+mapView.z+')';u.world.style.setProperty('--iz',String(Math.pow(mapView.z,-.75)*u.small));
    u.world.classList.toggle('near',mapView.z*w>1500);
  }
  function mapZoom(factor,cx,cy){
    const u=mapUI,k=u.box.clientWidth/W;cx??=u.box.clientWidth/2;cy??=u.box.clientHeight/2;const wx=mapView.x+cx/k/mapView.z,wy=mapView.y+cy/k/mapView.z;
    mapView.z=clamp(mapView.z*factor,Math.max(1,u.box.clientHeight/k/H),4);mapView.x=wx-cx/k/mapView.z;mapView.y=wy-cy/k/mapView.z;mapApply();
  }
  function mapGlide(on){mapUI.world.classList.toggle('glide',on);}
  function mapSelect(key){
    const u=mapUI;if(!u||u.trip)return;mapView.pick=key;mapGlide(true);
    const k=u.box.clientWidth/W,[x,y]=mapSpot(key);mapView.z=Math.max(mapView.z,u.small<1?2.1:1.6);const east=x>W*.6,side=u.box.clientWidth>620?(east?-310:260)/k/mapView.z:0;u.card.classList.toggle('west',east);mapView.x=x-(W/mapView.z-side)/2;mapView.y=y-u.box.clientHeight/k/mapView.z/2;mapApply();
    mapUpdate();tone(520,.1);if(innerWidth<=760)content.scrollTo({top:content.scrollHeight,behavior:calm?'auto':'smooth'});
  }
  /** The little panda walks along the road first, then the real journey starts. */
  async function voyage(key,start=()=>travel(key)){
    const u=mapUI;if(!u||u.trip)return;const lock=mapLock(key);if(lock){flash(lock);return;}
    const from=mapRegion();
    if(from!==key&&!calm){
      const pts=mapPath(from,key);let total=0;const at=[0];for(let i=1;i<pts.length;i++)at.push(total+=Math.hypot(pts[i][0]-pts[i-1][0],pts[i][1]-pts[i-1][1]));
      u.box.classList.add('travelling');mapGlide(true);mapView.z=1;mapApply();
      await new Promise(done=>{u.trip={pts,at,total,begin:performance.now(),time:clamp(total*3,800,1900),done};});
      u.box.classList.remove('travelling');if(!u.box.isConnected)return;
    }
    try{await start();}catch(e){flash(e.message);status(e.message);}finally{if(mapUI)mapUI.trip=null;}
  }
  function mapFrame(now){
    const u=mapUI;if(!u||!u.box.isConnected){if(u){clearInterval(u.timer);u.resize.disconnect();u.trip?.done();}mapUI=null;return;}
    requestAnimationFrame(mapFrame);let [x,y]=mapSpot(regions[mapRegion()]?.pin?mapRegion():'glade'),row=0,moving=false;y-=15;const t=u.trip;
    if(t){const d=clamp((now-t.begin)/t.time,0,1)*t.total;let i=1;while(i<t.at.length-1&&t.at[i]<d)i++;const a=t.pts[i-1],b=t.pts[i]||a,q=clamp((d-t.at[i-1])/((t.at[i]-t.at[i-1])||1),0,1);x=a[0]+(b[0]-a[0])*q;y=a[1]+(b[1]-a[1])*q;row=Math.abs(b[0]-a[0])>Math.abs(b[1]-a[1])*.8?(b[0]<a[0]?1:2):b[1]<a[1]?3:0;moving=d<t.total;if(!moving&&!t.ended){t.ended=true;t.done();}}
    pct(u.me,x,y);const c=u.me.getContext('2d'),eq=state.players.find(p=>p.id===uid)?.equipped||state.panel?.equipped||{},look=skins[eq.scarf]?eq.scarf:state.me.style;c.clearRect(0,0,120,150);
    drawNextGear(eq,row,60,144,108,true,c);if(moving)sprite(c,skins,look,row,Math.floor(now/110)%4,60,144,108);else drawIdle(c,idleSkins,look,row,60,144,108);drawNextGear(eq,row,60,144,108,false,c);
    if(!calm)u.clouds.forEach((n,i)=>{n.style.left=((now/(620+i*140)+i*41)%130)-15+'%';});
  }
  function mapThumb(r){
    const n=h('div','map-photo'),tile=r.tile;n.style.backgroundImage='url("'+imageURL(r.art)+'")';if(tile){n.style.backgroundSize='200% auto';n.style.backgroundPosition=tile[0]*100+'% '+(tile[1]?92:28)+'%';}return n;
  }
  function mapCard(key){
    const r=regions[key],p=state.panel,here=mapRegion()===key,lock=mapLock(key),n=h('div','map-card');
    const pic=mapThumb(r),close=button('[[close]]',()=>{mapView.pick=null;mapUpdate();},'g-close');close.setAttribute('aria-label','Infokarte schließen');pic.append(h('h3','',r.name),close);n.append(pic);
    const body=h('div','map-info');n.append(body);body.append(h('p','',r.description));
    if(lock){body.append(h('p','map-lock','🔒 '+lock));if(r.club_only&&!clubActive())body.append(button('Mehr zum Club',()=>openPanel('club'),'map-link'));else if(r.story_unlock&&['available','active','ready'].includes(storyStatus(r.story_unlock).status))body.append(button('➜ Auftrag verfolgen',()=>guideStory(r.story_unlock),'map-link'));return n;}
    const count=p?.map?.players?.[key]||0,mastery=catalog.expeditions?.mastery?.[key],seen=state.living.explored||[];
    const facts=h('div','map-facts');facts.append(h('span','',count===0?'Gerade niemand hier':count===1?'1 Panda hier':count+' Pandas hier'));if(mastery)facts.append(h('span','','Gebietsabzeichen: '+mastery.objects.filter(k=>seen.includes(k)).length+' von '+mastery.objects.length));body.append(facts);
    for(const k of mapQuests(key)){const s=storyStatus(k).status;body.append(button((s==='ready'?'[[gift]] ':s==='available'?'[[questmark]] ':'➜ ')+storyQuests[k].name,()=>voyage(key,()=>guideStory(k)),'map-link map-quest'));}
    for(const f of mapFriends(key))body.append(button('🐼 Zu '+f.name+' gehen',()=>voyage(key,()=>act('join_friend',{target:f.id})),'map-link'));
    for(const k of r.landmarks||[]){const v=landmarks[k],done=state.claimed.has(k);
      if(v.album&&!done){body.append(h('small','map-clue','Verborgener Fund: '+v.clue));continue;}
      body.append(button((done?'✓ ':'✦ ')+v.label+(done?' entdeckt':' suchen'),()=>mapSite(k),'map-link',done));}
    if(r.game)body.append(button('🎮 '+games[r.game].name+' spielen',()=>mapGame(key),'map-link'));
    if(key==='village')body.append(button('🏠 In mein Baumhaus',()=>voyage(key,()=>travel('home',uid)),'map-link'));
    if(key==='town')body.append(button('🛍️ In die Boutique',()=>voyage(key,()=>travel('boutique')),'map-link'));
    n.append(here&&state.me.region===key?button('Du bist hier · zurück ins Spiel',()=>dialog.close(),'menu-btn light-btn'):button('Hierhin reisen',()=>voyage(key),'menu-btn gold-button'));return n;
  }
  const mapSite=key=>voyage(landmarks[key].region,async()=>{if(state.me.region!==landmarks[key].region)await travel(landmarks[key].region);aimSite(key);});
  const mapGame=key=>voyage(key,async()=>{if(state.me.region!==key)await travel(key);await openPanel('games');});
  function mapUpdate(){
    const u=mapUI;if(!u)return;const p=state.panel,visited=p?.map?.visited,all=mapKeys(),open=all.filter(k=>!mapLock(k));
    for(const [key,n] of Object.entries(u.pins)){
      const count=p?.map?.players?.[key]||0,lock=mapLock(key),b=n.querySelector('b'),tag=n.querySelector('em');b.textContent=count||'';b.hidden=!count;
      const quests=mapView.quests&&!lock?mapQuests(key):[],ready=quests.some(k=>storyStatus(k).status==='ready'),fresh=quests.some(k=>storyStatus(k).status==='available');
      const extra=quests.length?(ready?'?':fresh?'!':'➜'):mapView.friends&&mapFriends(key).length?'🐼':mapView.games&&regions[key].game&&!lock?'🎮':mapView.finds&&(regions[key].landmarks||[]).some(k=>!landmarks[k].album&&!state.claimed.has(k))&&!lock?'✦':'';
      signs.put(tag,lock?'🔒':extra);tag.className=quests.length&&!lock?(ready?'q-ready':'q-new'):'';tag.hidden=!lock&&!extra;
      n.classList.toggle('current',mapRegion()===key);n.classList.toggle('locked',!!lock);n.classList.toggle('unknown',!lock&&!!visited&&!visited.includes(key));n.setAttribute('aria-pressed',String(mapView.pick===key));
      n.setAttribute('aria-label',regions[key].name+(mapRegion()===key?', du bist hier':'')+(lock?', gesperrt':'')+(count?', '+count+(count===1?' Panda':' Pandas')+' hier':'')+(quests.length?', Auftrag':''));
    }
    u.sum.textContent=visited?'Besucht: '+all.filter(k=>visited.includes(k)).length+' von '+all.length+' Gebieten · '+open.length+' offen':'Karte wird geladen …';
    const focus=u.card.contains(document.activeElement),top=u.card.querySelector('.map-info')?.scrollTop||0;u.card.replaceChildren(...(mapView.pick?[mapCard(mapView.pick)]:[]));if(focus)(u.card.querySelector('.menu-btn')||u.pins[mapView.pick])?.focus({preventScroll:true});const info=u.card.querySelector('.map-info');if(info)info.scrollTop=top;
  }
  /** Fresh head counts without disturbing the status line or the open card. */
  async function mapLoad(u){await serial(async()=>{const d=await api(canvas.dataset.action,{action:'panel'});state.panel=d.panel;state.living=d.living||state.living;if(d.panel?.story)updateStory(d.panel.story);});if(mapUI===u&&!u.trip)mapUpdate();}
  function renderMap(){
    const box=h('div','map-box'),world=h('div','map-world'),img=h('img');img.src=imageURL('island.png');img.alt='Karte der Pandoki-Insel';img.draggable=false;world.append(img);box.append(world);
    const u=mapUI={box,world,pins:{},card:h('div','map-side'),sum:h('span','map-sum'),me:h('canvas','map-me'),clouds:[],small:1,trip:null,water:null};
    img.addEventListener('load',()=>{const c=h('canvas');c.width=192;c.height=120;const g=c.getContext('2d',{willReadFrequently:true});g.drawImage(img,0,0,192,120);u.water=g;});
    for(const key of mapKeys()){const r=regions[key],b=pct(button('',()=>mapSelect(key),'map-pin'),...mapSpot(key));b.append(h('i','',MAP_ICONS[key]||'✦'),h('span','',r.name),h('b',''),h('em',''));b.addEventListener('dblclick',()=>voyage(key));world.append(b);u.pins[key]=b;}
    u.me.width=120;u.me.height=150;u.me.setAttribute('aria-hidden','true');world.append(u.me);
    [[2],[13],[86]].forEach(([y],i)=>{const c=h('span','map-cloud');c.setAttribute('aria-hidden','true');c.style.top=y+'%';c.style.left=i*41+'%';world.append(c);u.clouds.push(c);});
    const tools=h('div','map-tools'),tool=(label,title,fn)=>{const b=button(label,fn,'g-round');b.title=title;b.setAttribute('aria-label',title);tools.append(b);};
    tool('+','Vergrößern',()=>{mapGlide(true);mapZoom(1.45);});tool('−','Verkleinern',()=>{mapGlide(true);mapZoom(1/1.45);});tool('◎','Zu mir',()=>mapSelect(mapRegion()));
    const chips=h('div','map-chips');for(const [k,label] of [['quests','[[questmark]]Aufträge'],['friends','🐼 Freunde'],['games','🎮 Minispiele'],['finds','✦ Fundorte']]){const b=button(label,()=>{mapView[k]=!mapView[k];b.setAttribute('aria-pressed',String(mapView[k]));mapUpdate();},'');b.setAttribute('aria-pressed',String(mapView[k]));chips.append(b);}
    const head=h('div','map-bar');head.append(chips,u.sum);box.append(tools);const wrap=h('div','map-wrap');wrap.append(box,u.card);content.append(head,wrap);
    // Drag, wheel and pinch
    const touch=new Map();let moved=0,gap=0;
    const local=e=>{const r=box.getBoundingClientRect();return [e.clientX-r.left,e.clientY-r.top];};
    box.addEventListener('pointerdown',e=>{if(u.trip||e.target.closest('.map-tools'))return;if(!touch.size)moved=0;touch.set(e.pointerId,local(e));gap=0;});
    box.addEventListener('pointermove',e=>{
      const old=touch.get(e.pointerId);if(!old)return;const now=local(e);touch.set(e.pointerId,now);const dx=now[0]-old[0],dy=now[1]-old[1];
      if(touch.size===2){const [a,b]=[...touch.values()],d=Math.hypot(a[0]-b[0],a[1]-b[1]);mapGlide(false);if(gap)mapZoom(d/gap,(a[0]+b[0])/2,(a[1]+b[1])/2);gap=d;moved=99;return;}
      moved+=Math.hypot(dx,dy);if(moved<6)return;mapGlide(false);if(!box.hasPointerCapture(e.pointerId))box.setPointerCapture(e.pointerId);const k=box.clientWidth/W*mapView.z;mapView.x-=dx/k;mapView.y-=dy/k;mapApply();
    });
    const up=e=>{touch.delete(e.pointerId);gap=0;};box.addEventListener('pointerup',up);box.addEventListener('pointercancel',up);box.addEventListener('pointerleave',e=>{if(!box.hasPointerCapture(e.pointerId))up(e);});
    box.addEventListener('click',e=>{
      if(moved>=6){e.stopPropagation();e.preventDefault();moved=0;return;}
      if(e.target!==img||!u.water)return;const r=box.getBoundingClientRect(),k=r.width/W*mapView.z,x=mapView.x+(e.clientX-r.left)/k,y=mapView.y+(e.clientY-r.top)/k;
      const [cr,cg,cb]=u.water.getImageData(clamp(Math.round(x/5),0,191),clamp(Math.round(y/5),0,119),1,1).data;if(cb>cr+45&&cg>cr+30){const n=pct(h('span','map-ripple'),x,y);world.append(n);setTimeout(()=>n.remove(),1300);tone(620,.15);}
    },true);
    box.addEventListener('wheel',e=>{e.preventDefault();mapGlide(false);const [x,y]=local(e);mapZoom(Math.exp(-clamp(e.deltaY,-120,120)*.0022),x,y);},{passive:false});
    box.addEventListener('scroll',()=>{box.scrollLeft=box.scrollTop=0;});
    u.resize=new ResizeObserver(()=>{u.small=clamp(box.clientWidth/900,.6,1);mapApply();});u.resize.observe(box);
    u.timer=setInterval(()=>{if(!document.hidden&&!u.trip&&!stopped)mapLoad(u).catch(()=>{});},8000);
    mapView.pick=null;mapView.z=1;const [px,py]=mapSpot(regions[mapRegion()]?.pin?mapRegion():'glade');mapView.x=px-W/2;mapView.y=py-H/2;
    mapUpdate();mapApply();requestAnimationFrame(mapFrame);mapLoad(u).catch(e=>flash(e.message));
  }
  function syncDock(){for(const n of document.querySelectorAll('.command-tools [data-panel]'))n.setAttribute('aria-pressed',String(dialog.open&&n.dataset.panel===activePanel));}
  async function openPanel(type,player=null){closeWorldBubble();if(state.me.region==='tutorial'){status('Schließe zuerst deine Ausbildung in der Laternenakademie ab.');return;}
    if(!panelNames[type]||(type==='team'&&!$('team-toggle')))return;if(type!=='games'&&game){clearTimeout(gameTimer);game=null;}
    if(player)selectedPlayer=player;else if(type==='social')selectedPlayer=null;
    activePanel=type;flash('');closePopovers();if(!dialog.open)showInline(dialog);renderPanel(type);
    if(type!=='map'&&type!=='emotes'&&type!=='team')try{await act('panel',{}, {noRender:true});if(dialog.open&&activePanel===type){flash('');renderPanel(type);}}catch(e){flash(e.message);}
  }
  function storyStatus(key){return state.story[key]||{step:0,status:storyQuests[key]?.after||(storyQuests[key]?.club_only&&!clubActive())?'locked':'available'};}
  function updateStory(data){state.story=data;renderTracker();}
  function stepDestination(q,s){
    if(s.status==='ready'||s.status==='available')return {region:npcs[q.npc].region,npc:q.npc,text:s.status==='ready'?'Kehre zu '+npcs[q.npc].name+' zurück.':'Sprich mit '+npcs[q.npc].name+'.'};
    const next=q.steps[s.step];if(!next)return null;
    if(next.event==='npc')return {region:npcs[next.target].region,npc:next.target,text:next.text};
    if(next.event==='interact')return {region:interactions[next.target].region,object:next.target,text:next.text};
    if(next.event==='field'||next.event==='shared')return {region:next.target,field:next.event==='field'?'start':'shared',text:next.text};
    const gameObjects={fishing:'fish_dock',treasure:'forest_game',race:'race_gate',memory:'harbor_memory',runes:'temple_gate',fair_lights:'fair_ticket',starpath:'observatory_prepare',post_sort:'poststation_prepare'};
    return {region:games[next.target].region,object:gameObjects[next.target],text:next.text};
  }
  async function guideStory(key){
    const q=storyQuests[key],s=storyStatus(key),target=stepDestination(q,s);if(!target)return;
    trackedQuest=key;renderTracker();if(dialog.open)dialog.close();if(state.me.region!==target.region)await travel(target.region);
    const next=q.steps[s.step];if(next?.event==='game'&&['runes','fair_lights','starpath','post_sort'].includes(next.target)){await openPanel('games');return;}if(target.npc)aimNpc(target.npc);else if(target.field){const p=fieldPoints().find(v=>v.kind===target.field);if(p)aimField(p);}else if(target.object)await goSpot(target.object);
  }
  function renderTracker(){
    const node=$('story-tracker');if(!node)return;if(state.me.region==='tutorial'){node.hidden=true;return;}
    if(!trackedQuest||!['active','ready'].includes(storyStatus(trackedQuest).status))trackedQuest=Object.keys(storyQuests).find(k=>['active','ready'].includes(storyStatus(k).status))||null;
    node.hidden=!trackedQuest;if(!trackedQuest)return;
    const q=storyQuests[trackedQuest],s=storyStatus(trackedQuest),dest=stepDestination(q,s);
    $('tracked-title').textContent=q.name+' · '+s.step+'/'+q.steps.length;
    $('tracked-text').textContent=dest?.text||'';
    $('tracked-location').textContent=dest?regions[dest.region].name:'';
  }
  $('story-guide')?.addEventListener('click',()=>trackedQuest&&guideStory(trackedQuest).catch(e=>status(e.message)));
  $('story-book')?.addEventListener('click',()=>openPanel('quest'));
  function storyCard(key,showNpc){
    const q=storyQuests[key],s=storyStatus(key),n=npcs[q.npc],dest=stepDestination(q,s);
    const c=h('article','story-card '+s.status),head=h('div','story-card-head');
    head.append(h('span','quest-state-symbol',s.status==='ready'?'[[gift]]':s.status==='done'?'✓':s.status==='available'?'[[questmark]]':s.status==='locked'?'🔒':'[[quick]]'),h('h3','',q.name));c.append(head);
    c.append(h('small','story-source',(q.chapter?'Kapitel '+q.chapter+' · ':'Nebenabenteuer · ')+n.name+' · '+regions[n.region].name));
    if(q.club_only)c.append(pill('♛ Club-Abenteuer'));if(s.status==='locked'){c.append(h('p','',q.club_only&&!clubActive()?'Für diesen Auftrag benötigst du die Clubmitgliedschaft.':'Dieser Auftrag wird später freigeschaltet.'));if(q.after)c.append(h('small','story-source','Zuerst abschließen: '+storyQuests[q.after]?.name));return c;}
    c.append(h('p','',s.status==='done'?q.finish:q.description));
    const steps=h('ol','story-steps');q.steps.forEach((v,i)=>{const li=h('li',i<s.step?'done':i===s.step&&s.status==='active'?'current':'');li.append(h('span','story-check',i<s.step?'✓':String(i+1)),h('span','',v.text));steps.append(li)});c.append(steps);
    c.append(bar(s.step,q.steps.length),h('small','story-reward','Belohnung: '+(q.item?items[q.item]?.name:q.coins+' Credits · '+q.xp+' XP')));
    if(s.status==='locked')c.append(h('small','story-source','Zuerst abschließen: '+storyQuests[q.after].name));
    else if(s.status==='done')c.append(h('span','story-completed','Abgeschlossen'));
    else if(showNpc&&s.status==='available')c.append(button('Auftrag annehmen',async()=>{trackedQuest=key;await act('story_accept',{quest:key});renderTracker();},'menu-btn gold-button'));
    else if(showNpc&&s.status==='ready')c.append(button('Belohnung abholen',()=>act('story_claim',{quest:key}),'menu-btn gold-button'));
    else if(dest)c.append(button(s.status==='available'?'Quest-Panda besuchen':s.status==='ready'?'Zurück zu '+n.name:'Zum nächsten Ziel',()=>guideStory(key),'menu-btn'));
    return c;
  }
  const worldBubble=$('world-bubble'),bubbleTitle=$('world-bubble-title'),bubbleBody=$('world-bubble-body');
  let bubbleContext=null,hoverObject=null;
  function localObjects(){
    const room=state.me.home_room||'hall';
    return Object.entries(interactions).filter(([k,o])=>o.region===state.me.region&&
      (o.region!=='home'||(k==='home_window'||k==='home_finish'?room==='hall':k==='home_prepare'?room==='kitchen':k!=='home_design')));
  }
  function closeWorldBubble(){if(worldBubble)worldBubble.hidden=true;bubbleContext=null;}
  function npcOfferKeys(key){const order={ready:0,available:1,active:2,locked:3,done:4};return Object.keys(storyQuests).filter(k=>storyQuests[k].npc===key).sort((a,b)=>(order[storyStatus(a).status]??5)-(order[storyStatus(b).status]??5));}
  function drawNpcGreeting(guides){
    if(bubbleContext||dialog.open||state.target)return;
    if(state.me.region==='tutorial'){const n=guides[0];if(n&&state.living.tutorial?.step===1)chatBubble('Hallo! Komm zu mir.',n.x,n.y-151);return;}
    const n=guides.filter(p=>Math.hypot(p.x-state.me.x,p.y-state.me.y)<120).sort((a,b)=>Math.hypot(a.x-state.me.x,a.y-state.me.y)-Math.hypot(b.x-state.me.x,b.y-state.me.y))[0];
    if(!n)return;const k=npcOfferKeys(n.key)[0],st=k?storyStatus(k).status:'';
    chatBubble(st==='available'?'Hallo! Ich habe einen Auftrag.':st==='ready'?'Komm, deine Belohnung wartet!':st==='active'?'Wie läuft dein Auftrag?':'Hallo, Panda!',n.x,n.y-151);
  }
  let bubbleSpot=null;
  function placeBubble(x,y){
    if(!worldBubble)return;bubbleSpot=[x,y];const bw=worldBubble.offsetWidth||310,bh=worldBubble.offsetHeight||160,px=cam.x+x*cam.k,py=cam.y+(y-70)*cam.k,left=px>cam.w/2,reach=34*cam.k,floor=cam.h-8;
    const top=clamp(py-bh*.42,Math.min(74,Math.max(8,floor-bh)),Math.max(8,floor-bh));worldBubble.style.setProperty('--bubble-x',clamp(left?px-reach-bw:px+reach,8,Math.max(8,cam.w-bw-8))+'px');worldBubble.style.setProperty('--bubble-y',top+'px');worldBubble.style.setProperty('--bubble-tail',clamp(py-top,24,Math.max(24,bh-18))+'px');
    worldBubble.classList.toggle('bubble-left',left);
  }
  function beginBubble(title,kind,x,y){
    if(!worldBubble)return false;worldBubble.dataset.kind=kind;worldBubble.hidden=false;bubbleTitle.textContent=title;bubbleBody.replaceChildren();placeBubble(x,y);return true;
  }
  function bubbleButton(label,fn,primary=false,disabled=false){
    const b=h('button',primary?'wb-primary':'wb-secondary',label);b.type='button';b.disabled=disabled;
    b.addEventListener('click',async()=>{if(b.disabled)return;b.disabled=true;const c=bubbleContext;try{await fn();}catch(e){if(c===bubbleContext){const f=$('world-bubble-feedback');if(f)f.textContent=e.message;}status(e.message);}finally{b.disabled=disabled;}});return b;
  }
  function bubbleFooter(){const f=h('div','wb-footer');const p=h('p','wb-feedback','');p.id='world-bubble-feedback';bubbleBody.append(p,f);return f;}
  function showNpcBubble(key,chosen=null,notice=''){
    const n=localNpcs().find(v=>v.key===key);if(!n||!beginBubble(n.name+' · '+n.role,'npc',n.x,n.y))return;
    const keys=npcOfferKeys(key),k=chosen&&keys.includes(chosen)?chosen:keys[0];bubbleContext={kind:'npc',key,quest:k};
    if(!k){bubbleBody.append(h('p','wb-speech',n.greeting));return;}
    const q=storyQuests[k],st=storyStatus(k),states={available:'! Neuer Auftrag',ready:'? Belohnung wartet',active:'• In Arbeit',locked:'Gesperrt',done:'✓ Abgeschlossen'};
    bubbleBody.append(h('span','wb-state '+st.status,states[st.status]),h('h3','wb-quest',q.name));
    const speech=notice|| (st.status==='ready'?q.finish:st.status==='active'?(q.steps[st.step]?.text||q.description):st.status==='done'?q.finish:st.status==='locked'?(q.club_only&&!clubActive()?'Dieses Abenteuer ist Club-Mitgliedern vorbehalten.':'Schließe zuerst '+(storyQuests[q.after]?.name||'die vorherige Aufgabe')+' ab.'):q.description);
    bubbleBody.append(h('p','wb-speech',speech));
    if(st.status!=='locked'){
      const goals=h('ol','wb-goals');q.steps.forEach((v,i)=>{const li=h('li',i<st.step?'done':i===st.step&&st.status==='active'?'current':'');li.append(h('span','wb-check',i<st.step?'✓':String(i+1)),h('span','',v.text));goals.append(li);});bubbleBody.append(goals,h('div','wb-reward','✦ '+q.coins+' Credits · '+q.xp+' XP'+(q.item?' · '+(items[q.item]?.name||'Gegenstand'):'')));
    }
    const f=bubbleFooter();
    if(st.status==='available')f.append(bubbleButton('Auftrag annehmen',async()=>{trackedQuest=k;await act('story_accept',{quest:k},{noRender:true});renderTracker();if(bubbleContext?.key===key)showNpcBubble(key,k,'Super, ich zähle auf dich!');},true));
    if(st.status==='ready')f.append(bubbleButton('Belohnung abholen',async()=>{const r=await act('story_claim',{quest:k},{noRender:true});if(bubbleContext?.key===key)showNpcBubble(key,k,r.message);},true));
    if(st.status==='active')f.append(bubbleButton('Zum Questziel',async()=>{closeWorldBubble();await guideStory(k);},true));
    if(keys.length>1)f.append(bubbleButton('Weiterer Auftrag ('+(keys.indexOf(k)+1)+'/'+keys.length+')',()=>showNpcBubble(key,keys[(keys.indexOf(k)+1)%keys.length])));
    f.append(bubbleButton('Questbuch',()=>openPanel('quest')));placeBubble(n.x,n.y);
  }
  function showObjectBubble(obj,fur){
    const o=obj?interactions[obj]:items[fur],xy=obj?o:state.home[fur];if(!o||!xy||!beginBubble(o.name,'object',xy.x,xy.y))return;
    bubbleContext={kind:'object',key:obj||fur};
    const missing=(o.requires||[]).filter(k=>!state.completed.has(k)),done=obj&&state.completed.has(obj);
    bubbleBody.append(h('p','wb-speech',o.description||'Benutze dieses Möbelstück.'),h('div','wb-reward',missing.length?'Zuerst: '+missing.map(k=>interactions[k]?.name||k).join(', '):done?'✓ Heute bereits erledigt':o.kind==='activity'?'✦ '+o.credits+' Credits · '+o.xp+' XP':o.kind==='travel'?'Reise zum nächsten Ort':''));
    const f=bubbleFooter();const actionText=o.kind==='travel'?'Betreten':o.kind==='panel'?'Öffnen':o.kind==='activity'||o.kind==='next'||o.kind==='horizon'?(o.name||'Ausführen'):'Ausprobieren';
    f.append(bubbleButton(actionText,async()=>{const context=bubbleContext;const q=await serial(async()=>{const r=await api(canvas.dataset.action,obj?{action:'interact',object:obj}:{action:'furniture_interact',item:fur});state.living=r.living||state.living;await applyMe(r.me);state.panel=r.panel;if(r.panel?.story)updateStory(r.panel.story);status(r.message);const effect=r.interaction||{};if(effect.completed)state.completed=new Set(effect.completed);if(fur||effect.travel)await refresh();return r;});
      const effect=q.interaction||{};if(effect.travel){closeWorldBubble();return;}if(effect.panel){closeWorldBubble();activePanel=effect.panel;showInline(dialog);renderPanel(effect.panel);return;}
      if(effect.effect){worldEffects.push({...effect,start:performance.now()});tone(effect.effect==='bell'?784:660,.35);}if(context===bubbleContext){bubbleBody.replaceChildren(h('p','wb-speech',q.message));const f=bubbleFooter();f.append(bubbleButton('Weiter',closeWorldBubble,true));}
    },true,missing.length>0));
    if(missing.length&&interactions[missing[0]])f.append(bubbleButton('Zum ersten Schritt',()=>{closeWorldBubble();return goSpot(missing[0]);}));placeBubble(xy.x,xy.y);
  }
  $('world-bubble-close')?.addEventListener('click',closeWorldBubble);
  function renderNpc(){
    const n=npcs[selectedNpc];if(!n)return;
    $('panel-title').textContent=n.name+' · '+n.role;
    const hero=h('div','npc-conversation');const offered=Object.entries(storyQuests).filter(([,q])=>q.npc===selectedNpc);const dialogue=offered.find(([k])=>storyStatus(k).status==='ready')?.[1].finish||offered.find(([k])=>['active','available'].includes(storyStatus(k).status))?.[1].description||n.greeting;hero.append(h('div','npc-portrait '+n.style),h('div','npc-greeting',dialogue));content.append(hero);
    const list=h('div','story-grid');
    Object.entries(storyQuests).filter(([,q])=>q.npc===selectedNpc).forEach(([key])=>list.append(storyCard(key,true)));content.append(list);
  }
  function renderStoryBook(){
    const keys=Object.keys(storyQuests),main=keys.filter(k=>storyQuests[k].chapter>0),done=main.filter(k=>storyStatus(k).status==='done');
    const chapter=main.filter(k=>storyStatus(k).status!=='locked'&&storyStatus(k).status!=='done').map(k=>storyQuests[k].chapter).sort((a,b)=>a-b)[0]||4;
    const book=h('div','campaign-banner');book.append(h('small','','PANDOKI · HAUPTGESCHICHTE'),h('h3','',catalog.story_title||'Inselgeschichten'),h('p','',done.length===main.length?'Das Inselfest ist gerettet!':('Kapitel '+chapter+' · '+catalog.chapters[chapter])),bar(done.length,main.length),h('small','',done.length+' von '+main.length+' Story-Aufträgen abgeschlossen'));content.append(book);
    const active=keys.filter(k=>['active','ready'].includes(storyStatus(k).status));
    if(active.length){subheading('Deine aktiven Aufträge');const a=menuGrid('story-grid');active.forEach(k=>a.append(storyCard(k,false)));}
    for(const ch of [1,2,3,4,0]){
      const group=keys.filter(k=>storyQuests[k].chapter===ch&&!storyQuests[k].club_only&&!active.includes(k));if(!group.length)continue;
      subheading(ch?'Kapitel '+ch+' – '+catalog.chapters[ch]:'Nebenabenteuer');
      const list=menuGrid('story-grid');for(const k of group)list.append(storyCard(k,false));
    }
    const special=keys.filter(k=>storyQuests[k].club_only&&!active.includes(k));if(special.length){subheading('♛ Club-Abenteuer','Eigene kleine Geschichten mit besonderen kosmetischen Belohnungen.');const list=menuGrid('story-grid');for(const k of special)list.append(storyCard(k,false));}
  }
  let treasure=null;
  function showGameResult(r){showDialogue('Insel-Minispiel',r.message||'Runde abgeschlossen!',()=>{hideDialogue();openPanel('games')},'Weitere Spiele');}
  function treasureAt(x,y){return Object.entries(treasureSites).map(([k,p])=>[k,Math.hypot(p.x-x,p.y-y)]).filter(([,d])=>d<30).sort((a,b)=>a[1]-b[1])[0]?.[0];}
  function drawTreasure(now){
    if(!treasure)return;
    for(const [key,p] of Object.entries(treasureSites)){
      const radius=13+Math.sin(now/350)*2;if(things?.isReady()){propLayers.push({y:p.y,draw:()=>things.draw(ctx,'t_'+key,'chest',p.x,p.y+4,now,{goal:true})});continue;}ellipse(p.x,p.y,25,11,'#eada9560');ellipse(p.x,p.y-10,radius,radius,'#253f36f0');ellipse(p.x,p.y-10,10,10,'#b68b46');txt('?',p.x,p.y-10,15,'#fff8dd',700);
    }
  }
  function renderFieldGame(){
    const el=$('field-game');if(!el)return;el.replaceChildren();el.hidden=!(race||treasure);if(el.hidden)return;
    const g=race||treasure;const heading=h('div','field-game-head');heading.append(h('strong','',race?'Wolkengipfel-Rennen':'Waldschatzsuche'),h('span','field-clock',''));el.append(heading);el.append(h('p','',race?'Wegmarke '+(race.index+1)+' von '+games.race.checkpoints.length:'Schatz '+(treasure.index+1)+' von 3: '+treasure.clue));
    if(race){const p=games.race.checkpoints[race.index];if(p)el.append(button('Zur Wegmarke',()=>aim(p[0],p[1]),'mini-action'));}
    else{const targets=h('div','treasure-targets');for(const [key,p] of Object.entries(treasureSites))targets.append(button(p.name,()=>{if(aim(p.x,p.y))state.treasureTarget=key;},'treasure-choice'));el.append(targets);}
    el.append(button('Abbrechen',()=>{race=null;treasure=null;state.treasureTarget=null;renderFieldGame();status('Spiel beendet.');},'quiet-action'));renderGameClock();
  }
  function renderGameClock(){
    const f=$('field-game')?.querySelector('.field-clock');if(f&&(race||treasure)){const t=Math.max(0,Math.ceil(((race||treasure).deadline-Date.now())/1000))+' s';if(f.textContent!==t)f.textContent=t;}
    if(!game||game.game!=='fishing'||!dialog.open||activePanel!=='games')return;
    const pond=$('fishing-pond'),tip=$('fishing-prompt'),reel=$('fishing-reel');if(!pond||!tip||!reel)return;
    const now=performance.now(),bite=now>=game.biteAt&&now<=game.biteAt+game.window_ms,late=now>game.biteAt+game.window_ms;
    pond.classList.toggle('fish-biting',bite);pond.classList.toggle('fish-missed',late);
    const hint=game.busy?'Die Schnur wird eingeholt …':bite?'JETZT EINHOLEN!':late?'Der Fisch ist entwischt. Hole die Angel ein.':'Warte auf ein Zucken der Pose …';if(tip.textContent!==hint)tip.textContent=hint;
    reel.classList.toggle('bite-ready',bite);
  }
  async function startGame(key){
    const r=await act('game_start',{game:key},{noRender:true});race=null;treasure=null;
    const challenge=r.challenge,deadline=Date.now()+challenge.expires_seconds*1000;
    if(key==='race'){race={token:challenge.token,index:0,deadline};dialog.close();status('Rennen gestartet – klicke auf die erste leuchtende Wegmarke!');renderFieldGame();return;}
    if(key==='treasure'){treasure={...challenge,deadline};dialog.close();renderFieldGame();status('Lies den Hinweis und suche das passende Versteck.');return;}
    game={...challenge,deadline,busy:false,faces:{},revealed:new Set(),biteAt:performance.now()+(challenge.bite_ms||0)};if(key==='runes')previewRunes(game);
    renderFieldGame();renderChallenge();
  }
  async function fishingReel(){
    const current=game;if(!current||current.busy)return;current.busy=true;renderChallenge();
    try{
      const r=await act('game_step',{token:current.token,turn:current.turn},{noRender:true});
      if(game!==current)return;Object.assign(current,r);current.busy=false;tone(r.hit?660:220,.2);
      if(r.finished){game=null;renderPanel('games');flash(r.message);return;}
      current.biteAt=performance.now()+r.bite_ms;renderChallenge();flash(r.message);
    }catch(e){if(game===current){current.busy=false;renderChallenge();flash(e.message);}}
  }
  async function revealLantern(index){
    const current=game;if(!current||current.busy||current.revealed.has(index)||current.matched.includes(index))return;current.busy=true;renderChallenge();
    try{
      const r=await act('game_step',{token:current.token,turn:current.turn,index},{noRender:true});
      if(game!==current)return;const {revealed,...result}=r;Object.assign(current,result);for(const v of revealed){current.faces[v.index]=v.face;current.revealed.add(v.index);}
      if(r.finished){renderChallenge();gameTimer=setTimeout(()=>{if(game===current){game=null;renderPanel('games');flash(r.message);}},950);return;}
      if(r.pair_checked){renderChallenge();flash(r.message);gameTimer=setTimeout(()=>{if(game===current){current.revealed.clear();current.busy=false;renderChallenge();}},950);}
      else{gameTimer=setTimeout(()=>{if(game===current){current.busy=false;renderChallenge();flash(r.message);}},300);}
    }catch(e){if(game===current){current.busy=false;renderChallenge();flash(e.message);}}
  }
  function previewRunes(current){current.showPattern=true;current.size=current.pattern.length;gameTimer=setTimeout(()=>{if(game===current){current.showPattern=false;renderChallenge();}},current.preview_ms||2200);}
  async function runeStep(index){const current=game;if(!current||current.busy||current.showPattern)return;current.busy=true;renderChallenge();try{const r=await act('game_step',{token:current.token,turn:current.turn,index},{noRender:true});if(game!==current)return;Object.assign(current,r);current.busy=false;if(r.finished){game=null;renderPanel('games');flash(r.message);return;}if(r.pattern)previewRunes(current);renderChallenge();flash(r.message);}catch(e){if(game===current){current.busy=false;renderChallenge();flash(e.message);}}}
  async function expeditionStep(index){const current=game;if(!current||current.busy)return;current.busy=true;renderChallenge();try{const r=await act('game_step',{token:current.token,turn:current.turn,index},{noRender:true});if(game!==current)return;Object.assign(current,r);if(r.finished){game=null;renderPanel('games');flash(r.message);return;}gameTimer=setTimeout(()=>{if(game===current){current.busy=false;renderChallenge();flash(r.message);}},280);}catch(e){if(game===current){current.busy=false;renderChallenge();flash(e.message);}}}
  function renderChallenge(){
    if(!game)return;const g=games[game.game];content.replaceChildren();
    if(Date.now()>game.deadline){game=null;renderPanel('games');flash('Die Zeit ist abgelaufen.');return;}
    if(game.game==='fishing'){
      subheading(g.name,'Fang mindestens zwei Fische. Reagiere, sobald die Angelpose abtaucht.');
      const pond=h('div','fishing-pond');pond.id='fishing-pond';pond.style.backgroundImage='url("'+imageURL(regions.beach.art)+'")';
      const water=h('div','fish-water');water.append(h('span','fishing-line'),h('span','fishing-bobber'),h('span','fishing-ripple'));pond.append(water);content.append(pond);
      const counters=h('div','fishing-score');counters.append(pill('Wurf '+game.round+' / 3'),pill('Gefangen '+game.caught+' / 2'));content.append(counters);
      const guide=h('p','fishing-prompt','Warte auf die Pose …');guide.id='fishing-prompt';content.append(guide);
      const reel=button('Angel einholen',fishingReel,'menu-btn reel-button',game.busy);reel.id='fishing-reel';content.append(reel);renderGameClock();
    }else if(game.game==='starpath'){
      subheading(g.name,'Verbinde freie Nachbarfelder bis zum goldenen Stern. Züge '+game.moves+' / 12');const grid=h('div','stellar-grid');for(let i=0;i<16;i++){const blocked=game.blocked.includes(i),active=i===game.position,near=Math.abs(Math.floor(i/4)-Math.floor(game.position/4))+Math.abs(i%4-game.position%4)===1;const b=button(blocked?'◆':active?'●':i===15?'★':'·',()=>expeditionStep(i),'stellar-tile'+(blocked?' blocked':active?' active':i===15?' goal':''),game.busy||blocked||!near);b.setAttribute('aria-label','Feld '+(i+1)+(blocked?' blockiert':active?' aktuelle Position':i===15?' Ziel':''));grid.append(b);}content.append(grid);
    }else if(game.game==='post_sort'){
      const symbols=['☀','☾','✿','✦'],names=['Sonne','Mond','Blüte','Stern'];subheading(g.name,'Sortiere acht Pakete. Mindestens sechs müssen richtig sein. '+game.round+' / 8');content.append(h('div','parcel-symbol',symbols[game.symbol]),bar(game.correct,6));const grid=h('div','stellar-grid');symbols.forEach((v,i)=>grid.append(button(v+' '+names[i],()=>expeditionStep(i),'stellar-tile',game.busy)));content.append(grid);
    }else if(game.game==='runes'){
      const symbols=['☀','☾','✿','✦'];subheading(g.name,'Präge dir die Reihenfolge ein und wiederhole sie. Runde '+game.round+' / 3.');
      const pattern=h('div','rune-pattern',game.showPattern?game.pattern.map(x=>symbols[x]).join('  '):Array(game.size||game.pattern.length).fill('·').join('  '));content.append(pattern,bar(game.index||0,game.size||game.pattern.length));
      const grid=h('div','lantern-game');symbols.forEach((v,i)=>grid.append(button(v,()=>runeStep(i),'lantern-card rune-button',game.busy||game.showPattern)));[...grid.children].forEach((b,i)=>b.setAttribute('aria-label',['Sonne','Mond','Blüte','Stern'][i]));content.append(grid);
    }else if(['memory','fair_lights'].includes(game.game)){
      subheading(g.name,'Finde die vier Paare. Du hast höchstens zwölf Versuche.');
      const counters=h('div','fishing-score');counters.append(pill('Paare '+game.matched.length/2+' / 4'),pill('Versuche '+game.pairs+' / 12'));content.append(counters);
      const grid=h('div','lantern-game');const symbols=['☀','☾','✿','✦'],classes=['sun','moon','bloom','star'];
      for(let i=0;i<game.size;i++){
        const matched=game.matched.includes(i),visible=matched||game.revealed.has(i),face=game.faces[i],b=button(visible?symbols[face]:game.game==='fair_lights'?'🎠':'🏮',()=>revealLantern(i),'lantern-card '+(visible?classes[face]:'covered')+(matched?' matched':''),game.busy||visible);
        b.setAttribute('aria-label',visible?'Laterne '+['Sonne','Mond','Blüte','Stern'][face]:'Verdeckte Laterne '+(i+1));grid.append(b);
      }content.append(grid);
    }
    content.append(button('Abbrechen',()=>{clearTimeout(gameTimer);game=null;renderPanel('games');},'menu-btn light-btn'));
  }
  $('spectate-exit')?.addEventListener('click',()=>act('next_spectate_exit').catch(e=>status(e.message)));
  $('touch-jump')?.addEventListener('click',()=>{jumpUntil=performance.now()+700;});
  $('touch-rotate')?.addEventListener('click',()=>{if(placing){placementRotation=(placementRotation+1)%4;status('Möbel gedreht. Tippe auf den Boden.');}else status('Wähle zuerst ein Möbelstück.');});
  $('touch-cancel')?.addEventListener('click',()=>{placing=null;placementPreview=null;status('Platzierung beendet.');});
  for(const n of document.querySelectorAll('[data-step]'))n.addEventListener('click',()=>{const [dx,dy]=n.dataset.step.split(',').map(Number);aim(state.me.x+dx,state.me.y+dy);});
  for(const n of document.querySelectorAll('[data-panel]'))n.addEventListener('click',()=>openPanel(n.dataset.panel).catch(e=>status(e.message)));
  $('panel-close').addEventListener('click',()=>dialog.close());dialog.addEventListener('close',()=>{if(dialog.open)return;activePanel=null;flash('');content.replaceChildren();syncShade();syncDock();if(game){clearTimeout(gameTimer);game=null;}});
  dialog.addEventListener('click',e=>{if(e.target===dialog){const r=dialog.getBoundingClientRect();if(e.clientX<r.left||e.clientX>r.right||e.clientY<r.top||e.clientY>r.bottom)dialog.close();}});


  const popoverPairs=[['discover-toggle','discover-panel'],['settings-toggle','settings-panel']];
  let lastPanelFocus=null;
  function closePopovers(){for(const [toggle,pane] of popoverPairs){if($(pane))$(pane).hidden=true;$(toggle)?.setAttribute('aria-expanded','false');}closePicker();}
  function togglePopover(toggle,pane){const el=$(pane);if(!el)return;const wasOpen=!el.hidden;closePopovers();if(!wasOpen){el.hidden=false;$(toggle).setAttribute('aria-expanded','true');if(pane==='discover-panel')renderNearby();}}
  for(const [toggle,pane] of popoverPairs)$(toggle)?.addEventListener('click',()=>togglePopover(toggle,pane));
  
  let chatOpen=innerWidth>1000&&innerHeight>560,chatSeen=null;try{const v=localStorage.getItem('pandoki-chat-open');if(v&&innerWidth>1000)chatOpen=v==='1';}catch{}
  function showChat(open,save=true){chatOpen=open;$('room-chat').hidden=!open;$('chat-toggle').hidden=open;$('chat-toggle').setAttribute('aria-expanded',String(open));if(open){$('chat-unread').hidden=true;$('chat-log').scrollTop=$('chat-log').scrollHeight;}else closePicker();if(save)try{localStorage.setItem('pandoki-chat-open',open?'1':'0');}catch{}}
  $('chat-close').addEventListener('click',()=>{showChat(false);$('chat-toggle').focus();});$('chat-toggle').addEventListener('click',()=>{showChat(true);($('chat-input').disabled?$('chat-presets'):$('chat-input')).focus();});
  $('discover-close')?.addEventListener('click',closePopovers);
  $('team-toggle')?.addEventListener('click',()=>openPanel('team').catch(e=>status(e.message)));
  function syncShade(){const s=$('panel-shade');if(s)s.hidden=!(dialog.open||$('chat-report-dialog')?.open);}
  function showInline(el){if(el.open)return;closeWorldBubble();const other=el===dialog?$('chat-report-dialog'):dialog;if(other?.open)other.close();lastPanelFocus=document.activeElement;el.show();syncShade();}
  function closeInWorld(){if($('chat-report-dialog')?.open)$('chat-report-dialog').close();else if(dialog.open)dialog.close();else closePopovers();}
  $('panel-shade')?.addEventListener('click',closeInWorld);
  $('chat-report-dialog')?.addEventListener('close',()=>{syncShade();lastPanelFocus?.focus?.();});
  dialog.addEventListener('close',()=>lastPanelFocus?.focus?.());
  document.addEventListener?.('keydown',e=>{if(e.key==='Escape'){if(dialog.open||$('chat-report-dialog')?.open){e.preventDefault();closeInWorld();}else{closeWorldBubble();closePopovers();}}});
  function worldObjectAt(x,y){return localObjects().map(([k,o])=>{const tall=o.hitX==null&&things?.isReady(),hx=o.hitX??spotOf(k,o).x,hy=o.hitY??(o.y-34),hit=tall?Math.abs(hx-x)<34&&y>o.y-80&&y<o.y+10:Math.hypot(hx-x,hy-y)<29;return [k,hit?Math.hypot(hx-x,hy-y):999];}).filter(([,d])=>d<999).sort((a,b)=>a[1]-b[1])[0]?.[0];}
  function furnitureAt(x,y){if(state.me.region!=='home')return null;return Object.keys(state.home).sort((a,b)=>a==='rug'?1:b==='rug'?-1:state.home[b].y-state.home[a].y).find(k=>{const p=state.home[k],g=furnitureGeometry(k,p);return g&&x>=g.x&&x<=g.x+g.w&&y>=g.y&&y<=g.y+g.h;});}
  function aimFurniture(key){const p=state.home[key];if(p&&aim(p.x,p.y)){state.furnitureTarget=key;closePopovers();}}
  function renderNearby(){const list=$('world-interaction-list');if(!list)return;list.replaceChildren();for(const p of fieldPoints())list.append(button('✦ '+p.name,()=>aimField(p),'world-interaction'));const mastery=catalog.expeditions?.mastery?.[state.me.region],seen=state.living.explored||[];if(mastery){const progress=mastery.objects.filter(k=>seen.includes(k)).length;list.append(button('✦ Gebietsabzeichen · '+progress+' / '+mastery.objects.length,()=>openPanel('expedition'),'world-interaction'));}
    for(const [k,n] of localResources()){const b=button('',()=>aimResource(k),'world-interaction'),copy=h('span','interaction-copy');copy.append(h('strong','',n.name),h('small','','Sammeln · '+lifeCfg.jobs[n.job].name));b.append(resourcePicture(n.resource,'interaction-icon'),copy,h('span','interaction-arrow','›'));list.append(b);}
    for(const n of localNpcs()){const [mark]=npcMark(n),b=button('',()=>aimNpc(n.key),'world-interaction quest-npc-row');const copy=h('span','interaction-copy');copy.append(h('strong','',n.name+' · '+n.role),h('small','',npcOfferKeys(n.key)[0]?storyQuests[npcOfferKeys(n.key)[0]].name:mark==='?'?'Belohnung abholen':'Mit Panda sprechen'));b.append(h('span','interaction-icon',mark),copy,h('span','interaction-arrow','›'));list.append(b);}
    for(const [key,o] of localObjects()){
      const done=state.completed.has(key)||(o.activity==='seasonal'&&(state.living.next?.marks||[]).includes(o.mark)),missing=(o.requires||[]).filter(k=>!state.completed.has(k));
      const b=button('',()=>{if(missing.length){status('Zuerst: '+missing.map(k=>interactions[k].name).join(', '));return;}aimInteraction(key);},'world-interaction'+(done?' interaction-complete':missing.length?' interaction-locked':''));
      const icon=h('span','interaction-icon',things?'[['+things.nameFor(key,o)+']]':o.icon),copy=h('span','interaction-copy');const detail=missing.length?'Zuerst: '+missing.map(k=>interactions[k].name).join(', '):done?'Heute erledigt · erneut ansehen':o.kind==='activity'?'+'+o.credits+' Credits · '+o.xp+' XP':o.kind==='travel'?'Betreten':o.kind==='ambient'?'Ausprobieren':'Menü öffnen';copy.append(h('strong','',o.name),h('small','',detail));b.append(icon,copy,h('span','interaction-arrow',done?'✓':'›'));list.append(b);
    }
    if(state.me.region==='home')for(const key of Object.keys(state.home)){
      if(!items[key])continue;const b=button('',()=>aimFurniture(key),'world-interaction'),copy=h('span','interaction-copy');copy.append(h('strong','',items[key].name),h('small','','Benutzen'));const furnitureIcon=h('span','interaction-icon');b.append(window.PandokiInventoryIcons?.apply(furnitureIcon,'item',key)?furnitureIcon:h('span','interaction-icon',items[key].icon),copy,h('span','interaction-arrow','›'));list.append(b);
    }
  }
  canvas.addEventListener('pointermove',e=>{const tip=$('world-tooltip');if(!tip)return;const {x,y}=canvasPoint(e),obj=worldObjectAt(x,y),fur=furnitureAt(x,y);hoverObject=obj;hoverPoint={x,y};fx?.point(e.pointerType==='mouse'?hoverPoint:null);if(placing){placementPreview={x:Math.round(clamp(x,100,850)),y:Math.round(clamp(y,310,525))};tip.hidden=true;return;}const npcKey=npcAt(x,y),tk=treasure?treasureAt(x,y):null;const rk=resourceAt(x,y);const name=rk?lifeCfg.nodes[rk].name:npcKey?(localNpcs().find(v=>v.key===npcKey)?.name||'Quest-Panda')+' · '+(localNpcs().find(v=>v.key===npcKey)?.role||''):tk?treasureSites[tk].name:obj?interactions[obj].name:fur?items[fur]?.name:null;tip.hidden=!name||!!(things?.isReady()&&(obj||rk)&&!npcKey);canvas.style.cursor=name?'pointer':'crosshair';if(name){tip.textContent=name;tip.style.left=clamp(x/W*100,10,90)+'%';tip.style.top=clamp(y/H*100,9,92)+'%';}});
  canvas.addEventListener('pointerleave',()=>{placementPreview=null;hoverObject=null;hoverPoint=null;fx?.point(null);if($('world-tooltip'))$('world-tooltip').hidden=true;});
  const worldEffects=[],rankColors={CLUB:'#9b7332',OWNER:'#9c640e',ADMIN:'#a53542',DEV:'#295c9d',GM:'#6941ad',GA:'#187974',HELP:'#397345',BETA:'#7045ab',PREM:'#a04975'};
  function rankPrefix(tags){return (tags.includes('CLUB')?'♛ ':'')+(tags.includes('BETA')?'✦ ':'');}
  function rankNodes(tags){return tags.filter(t=>Object.hasOwn(rankColors,t)).map(t=>h('span','rank-tag rank-'+t.toLowerCase(),({OWNER:'[[medal]]',CLUB:'[[medal]]',PREM:'[[medal]]',ADMIN:'[[shield]]',GM:'[[shield]]',GA:'[[shield]]',DEV:'[[gear]]',HELP:'[[heart]]',BETA:'[[star]]'}[t]||'')+t));}
  function rankLabel(p,x,y,own){const tags=(p.tags||[]).filter(t=>Object.hasOwn(rankColors,t));ctx.font='600 13px Fredoka,system-ui,sans-serif';const club=tags.includes('CLUB'),beta=tags.includes('BETA'),name=rankPrefix(tags)+String(p.name||'').slice(0,20),nw=ctx.measureText(name).width+16;const widths=tags.map(t=>t.length*6+11+(t==='BETA'?10:0)),total=nw+widths.reduce((a,b)=>a+b+3,0);let px=x-total/2;
    rr(px,y-10,nw,21,8,club?'#35443df5':beta?'#38235aee':'#fff9e6ef');txt(name,px+nw/2,y,13,club?'#ffe3a0':beta?'#eedcff':own?'#376840':'#29412d');px+=nw+3;tags.forEach((t,i)=>{rr(px,y-9,widths[i],19,6,rankColors[t]);txt(t==='BETA'?'✦ BETA':t,px+widths[i]/2,y,10,'#fff',800);px+=widths[i]+3;});}
  function chatBubble(body,x,y){if(labelQueue){talkQueue.push([body,x,y]);return;}const lines=[''];for(let word of String(body).split(/\s+/)){while(word){const now=lines.at(-1),room=Array.from(now).length+Array.from(word).length+(now?1:0);if(room<=25){lines[lines.length-1]+=(now?' ':'')+word;word='';}else if(now)lines.push('');else{const c=Array.from(word);lines[lines.length-1]=c.splice(0,25).join('');word=c.join('');}}}if(lines.length>2){lines.length=2;lines[1]+=' …';}ctx.font='700 13px Fredoka,system-ui,sans-serif';const width=Math.min(220,Math.max(52,...lines.map(s=>ctx.measureText(s).width+20)));x=clamp(x,width/2+6,W-width/2-6);const height=lines.length*18+12;rr(x-width/2,y-height+10,width,height,10,'#fffdf4f7');lines.forEach((s,i)=>txt(s,x,y-height+25+i*18,13,'#273b31',600));}
  function drawStoryAtmosphere(now){
    const mystery=['harbor_party','forest_secret','peak_challenge','crystal_gift'].some(k=>['active','ready'].includes(storyStatus(k).status));
    if(mystery&&['harbor','forest','cave','mountain'].includes(state.me.region)){
      ctx.fillStyle='#21395013';ctx.fillRect(0,0,W,H);
      for(let i=0;i<7;i++){const x=210+i*105+Math.sin(now/2200+i)*16,y=120+i*47%230+Math.cos(now/1600+i)*9;ellipse(x,y,2,2,'#b4e7fc99');}
    }
    if(storyStatus('glade_lights').status==='done'&&['glade','town','harbor'].includes(state.me.region)){
      for(let i=0;i<17;i++){const x=70+i*51+Math.sin(now/1800+i)*10,y=60+i*31%145;ellipse(x,y,2.4,2.4,'#fff0a5cc');}
    }
  }
  function drawExpeditionDecor(now){const key=state.me.region+'_finish',o=interactions[key];if(!o||!state.completed.has(key))return;const x=o.x,y=o.y-46;for(let i=0;i<10;i++){const a=now/1400+i*.76;ellipse(x+Math.cos(a)*31,y-18+Math.sin(a*.8)*16,2+Math.sin(a)**2,2,'#ffec99ac');}}
  function drawChangedObjects(now){
    for(const key of ['harbor_light','forest_shrine','winter_lantern','frost_lights','cave_crystal']){
      const o=interactions[key];if(!o||o.region!==state.me.region||!state.completed.has(key))continue;
      const x=o.hitX??o.x,y=o.hitY??(o.y-45),r=30+Math.sin(now/600)*3;
      const glow=ctx.createRadialGradient(x,y,1,x,y,r);glow.addColorStop(0,'#fff5bdaa');glow.addColorStop(.4,'#ecd18e44');glow.addColorStop(1,'#ecd18e00');ctx.fillStyle=glow;ctx.fillRect(x-r,y-r,r*2,r*2);
    }
    if(state.me.region==='beach'&&state.completed.has('sandcastle')){
      const x=400,y=480;ellipse(x,y+3,32,8,'#84552c38');
      rr(x-30,y-27,60,30,4,'#d7ad69');rr(x-24,y-41,15,38,3,'#e1ba7a');rr(x+9,y-41,15,38,3,'#e1ba7a');rr(x-9,y-48,18,48,3,'#eac58b');
      for(const dx of [-24,-13,9,20])rr(x+dx,y-45,6,9,1,'#c59b5e');
      rr(x-5,y-17,10,19,4,'#986d3c');ctx.fillStyle='#fff0b5';ctx.fillRect(x-1,y-60,1,13);ctx.beginPath();ctx.moveTo(x,y-60);ctx.lineTo(x+14,y-55);ctx.lineTo(x,y-50);ctx.fillStyle='#d77955';ctx.fill();
    }
    if(state.me.region==='glade'&&state.completed.has('plant_seed')&&!state.completed.has('harvest_bamboo')){
      const xp=690,yp=440;for(let i=0;i<4;i++){const x=xp+i*13-20,y=yp+i%2*4;ctx.strokeStyle='#4b793f';ctx.lineWidth=3;ctx.beginPath();ctx.moveTo(x,y);ctx.lineTo(x,y-(state.completed.has('water_garden')?23:10));ctx.stroke();ellipse(x-5,y-12,7,3,'#83ba59');ellipse(x+5,y-19,7,3,'#639c47');}
    }
  }
  function drawWorldObjects(now){
    const quest=trackedQuest?stepDestination(storyQuests[trackedQuest],storyStatus(trackedQuest)):null;
    for(const [key,o] of localObjects()){
      const x=o.hitX??o.x,y=o.hitY??(o.y-34),done=state.completed.has(key),locked=(o.requires||[]).some(k=>!state.completed.has(k));
      const goal=quest?.object===key,near=Math.hypot(o.x-state.me.x,o.y-state.me.y)<135,hover=hoverObject===key;
      if(state.me.region==='home'&&!goal&&!near&&!hover)continue;
      if(done&&!goal&&!near&&!hover&&!things?.isReady())continue;
      const col=goal?'#e7b55c':done?'#557957':locked?'#867b5d':o.kind==='travel'?'#477b73':'#e7dfb3';
      if(goal){ctx.save();ctx.strokeStyle='#ffec9a';ctx.lineWidth=3;ctx.beginPath();ctx.ellipse(x,(o.hitX!=null?y+20:o.y),36+Math.sin(now/260)*4,13+Math.sin(now/260)*2,0,0,Math.PI*2);ctx.stroke();ctx.restore();}
      const glyph=locked?'·':done?'✓':o.kind==='travel'?'➜':o.icon||'✦',painted=o.hitX!=null;
      if(things?.isReady()){
        // Things already painted into the scenery get a small hovering hint, all others stand in the world.
        const gx=painted?x:spotOf(key,o).x,gy=painted?y+20:o.y;propLayers.push({y:gy,draw:()=>things.draw(ctx,key,things.nameFor(key,o),gx,gy,now,{near,hover,goal,done,dim:locked,small:painted})});
        if(done&&(near||hover))label('✓ '+o.name,gx,gy+16,'#477347',hover?3:0);else if(goal||near||hover)label(o.name,gx,gy+16,goal?'#9a5a10':'#4a2b12',hover?3:goal?2:0);continue;
      }
      if(fx)fx.badge(ctx,x,y,goal||near||hover?13:10,glyph,col,now,{active:goal||hover,dim:done||locked});
      if(goal||near||hover)label(o.name,x,y+27,goal?'#9a5a10':'#4a2b12',hover?3:goal?2:0);
    }
    for(let i=worldEffects.length-1;i>=0;i--){const f=worldEffects[i],t=(now-f.start)/1400;if(t>1){worldEffects.splice(i,1);continue;}for(let j=0;j<12;j++){const a=j*Math.PI/6;ellipse(f.x+Math.cos(a)*t*54,f.y-26+Math.sin(a)*t*40-t*32,3*(1-t)+1,3*(1-t)+1,f.effect==='water'?'rgba(130,223,255,'+(1-t)+')':f.effect==='leaf'?'rgba(160,226,104,'+(1-t)+')':f.effect==='heart'?'rgba(250,132,147,'+(1-t)+')':f.effect==='rest'?'rgba(245,248,255,'+(1-t)+')':'rgba(255,230,129,'+(1-t)+')');}if(f.rewarded)txt('+ Credits',f.x,f.y-65-t*24,15,'#fff6be',800);}}
  const chatCatalog=$('chat-catalog')?JSON.parse($('chat-catalog').textContent):{presets:[],emoji:[]};
  let chatState={messages:[],free_text:false,muted:false},chatAt=Date.now(),chatKey='',reportId=null,pickerMode=null;
  function chatFeedback(message){if($('chat-feedback'))$('chat-feedback').textContent=message;}
  function updateChat(data){chatState=data;chatAt=Date.now();const log=$('chat-log');if(!log)return;
    $('chat-input').disabled=!data.free_text||data.muted;$('chat-send').disabled=!data.free_text||data.muted;$('chat-emoji').disabled=data.muted;$('chat-presets').disabled=data.muted;
    $('chat-input').placeholder=data.muted?'Chat gesperrt':data.free_text?'Nachricht schreiben …':'Schnellchat nutzen';
    if(data.muted){chatFeedback('Dein Chat ist vorübergehend gesperrt.');closePicker();}else if($('chat-feedback').textContent==='Lade den Raumchat …'||$('chat-feedback').textContent==='Dein Chat ist vorübergehend gesperrt.')chatFeedback(data.free_text?'Freitext · Emojis · Schnellchat':'Schnellchat und Emojis');
    const key=JSON.stringify(data.messages.map(m=>[m.id,m.name,m.tags,m.body]));if(chatKey===key)return;const nearBottom=log.scrollHeight-log.scrollTop-log.clientHeight<60;chatKey=key;log.replaceChildren();
    const newest=Math.max(0,...data.messages.map(m=>Number(m.id)||0));if(chatSeen===null||chatOpen)chatSeen=Math.max(chatSeen||0,newest);const unread=data.messages.filter(m=>Number(m.id)>chatSeen&&Number(m.sender_id)!==uid).length;$('chat-unread').hidden=!unread;$('chat-unread').textContent=String(unread);
    if(!data.messages.length)log.append(h('p','chat-empty','Noch keine Nachrichten. Sag Hallo!'));
    for(const m of data.messages){const own=Number(m.sender_id)===uid,row=h('article','chat-message'+(own?' own-message':'')),head=h('div','chat-message-head'),name=h('strong',m.tags?.includes('CLUB')?'club-player-name':m.tags?.includes('BETA')?'beta-player-name':'',rankPrefix(m.tags||[])+m.name),tags=h('span','rank-tags');tags.append(...rankNodes(m.tags||[]));head.append(name,tags,h('time','',m.time));row.append(head,Object.assign(h('p','chat-body'),{textContent:m.body}));
      if(!own){const b=button('Melden',()=>{reportId=m.id;$('chat-report-feedback').textContent='';closePopovers();showInline($('chat-report-dialog'));},'chat-report-link');row.append(b);}log.append(row);}
    if(nearBottom||Number(data.messages.at(-1)?.sender_id)===uid)log.scrollTop=log.scrollHeight;
  }
  async function sendChat(kind,body){if(chatState.muted||!body)return;try{const result=await serial(()=>api(canvas.dataset.chat,{kind,body}));updateChat(result.chat);chatFeedback('Gesendet.');}catch(e){chatFeedback(e.message);}}
  function closePicker(){pickerMode=null;if($('chat-picker')){$('chat-picker').hidden=true;$('chat-emoji').setAttribute('aria-expanded','false');$('chat-presets').setAttribute('aria-expanded','false');}}
  function picker(mode){if(chatState.muted)return;if(pickerMode===mode){closePicker();return;}closePopovers();pickerMode=mode;const pane=$('chat-picker');pane.hidden=false;pane.replaceChildren();pane.className='chat-picker inworld-popover '+(mode==='emoji'?'emoji-grid':'preset-grid');$('chat-emoji').setAttribute('aria-expanded',String(mode==='emoji'));$('chat-presets').setAttribute('aria-expanded',String(mode==='preset'));
    const values=mode==='emoji'?chatCatalog.emoji:chatCatalog.presets;for(const value of values)pane.append(button(value,async()=>{if(mode==='emoji'&&chatState.free_text){const i=$('chat-input');i.value=(i.value+value).slice(0,140);closePicker();i.focus();}else{closePicker();await sendChat(mode,value);}},'chat-choice'));}
  if($('chat-form')){
    $('chat-form').addEventListener('submit',async e=>{e.preventDefault();const i=$('chat-input'),body=i.value.trim();if(body&&chatState.free_text&&!chatState.muted){await sendChat('text',body);if(i.value.trim()===body&&$('chat-feedback').textContent==='Gesendet.')i.value='';}});
    $('chat-emoji').addEventListener('click',()=>picker('emoji'));$('chat-presets').addEventListener('click',()=>picker('preset'));
    $('report-close').addEventListener('click',()=>$('chat-report-dialog').close());
    $('chat-report-form').addEventListener('submit',async e=>{e.preventDefault();if(!reportId)return;try{const r=await serial(()=>api(canvas.dataset.chatReport,{message_id:reportId,reason:$('chat-report-reason').value}));$('chat-report-dialog').close();chatFeedback(r.message);}catch(err){$('chat-report-feedback').textContent=err.message;}});
  }
  function settingSwitch(id,key,initial,apply,text){const n=$(id);if(!n)return;let on=initial;try{const v=localStorage.getItem(key);if(v)on=v==='1';}catch{}const show=()=>{n.setAttribute('aria-pressed',String(on));n.textContent=text+(on?': an':': aus');apply(on);};n.addEventListener('click',()=>{on=!on;try{localStorage.setItem(key,on?'1':'0');}catch{}show();});show();}
  settingSwitch('effects-toggle','pandoki-effects',true,on=>{if(fx)fx.rich=on;},'Lebendige Welt');
  settingSwitch('arrows-toggle','pandoki-arrows',false,on=>gameWindow.classList.toggle('show-arrows',on),'Pfeiltasten');
  $('fullscreen-toggle')?.addEventListener('click',async()=>{try{if(document.fullscreenElement)await document.exitFullscreen();else await $('game-window').requestFullscreen();}catch{status('Vollbild ist in diesem Browser nicht verfügbar.');}});
  // Physical, server-authoritative field challenges. Every action follows a walk to the prop.
  function fieldPoints(){
    const region=state.me.region,cfg=fieldCfg.stations?.[region],live=state.living.field||{},a=live.active,points=[];
    if(cfg){
      points.push({kind:'start',xy:cfg.start,name:cfg.name,tile:0});
      if(a)cfg.nodes.forEach((xy,i)=>points.push({kind:'step',index:i,xy,name:'Rune '+(i+1),tile:2,lit:a.mode==='switch'?!!(a.mask&(1<<i)):a.mode==='trail'?a.next===i:false}));
    }
    const shared=fieldCfg.shared?.[region];if(shared)points.push({kind:'shared',xy:shared.point,name:shared.name,tile:1,lit:live.shared_until>live.server_time});
    if(region==='home'&&(state.me.home_room||'hall')==='garden')fieldCfg.garden?.forEach((xy,i)=>{const crop=live.garden?.[i+1];points.push({kind:'garden',index:i,xy,name:crop?(crop.ready?'Ernten':'Wächst'):'Beet '+(i+1),tile:crop?.ready?(crop.crop==='bamboo'?4:5):3,lit:!!crop?.ready});});
    return points;
  }
  function fieldAt(x,y){return fieldPoints().filter(p=>Math.abs(p.xy[0]-x)<37&&y>=p.xy[1]-65&&y<=p.xy[1]+13).sort((a,b)=>Math.hypot(a.xy[0]-x,a.xy[1]-32-y)-Math.hypot(b.xy[0]-x,b.xy[1]-32-y))[0];}
  function aimField(p){
    if(aim(...p.xy)){state.fieldTarget=p;closePopovers();if(dialog.open)dialog.close();}
  }
  async function arriveField(p){
    const live=state.living.field||{},a=live.active;let fields;
    if(p.kind==='garden'){
      if(Number(state.me.room_owner)!==uid){status('Dieses Beet gehört deinem Freund.');return;}
      fields=live.garden?.[p.index+1]?.ready?{action:'garden_harvest',plot:p.index+1}:{action:'panel'};
    }else if(p.kind==='step'){
      if(!a){status('Beginne zuerst an der Rätselstation.');return;}
      fields={action:'field_step',node:p.index,token:a.token,turn:a.turn};
    }else fields={action:p.kind==='shared'?'field_shared':'field_start'};
    const q=await api(canvas.dataset.action,fields);state.living=q.living||state.living;state.panel=q.panel;
    await applyMe(q.me);if(q.panel?.story)updateStory(q.panel.story);status(q.message);flash(q.message);
    if(q.interaction){worldEffects.push({...q.interaction,start:performance.now()});tone(p.kind==='shared'?784:660,.25);}
    if(p.kind==='garden'&&fields.action==='panel'){activePanel='garden';if(!dialog.open)showInline(dialog);renderPanel('garden');}
  }
  function drawFieldWorld(now){
    const im=images.get('living-props.png');
    for(const p of fieldPoints()){
      const [x,y]=p.xy,small=p.kind==='step',w=small?58:76,ht=small?41:76;const quest=trackedQuest?stepDestination(storyQuests[trackedQuest],storyStatus(trackedQuest)):null,goal=quest?.region===state.me.region&&quest?.field===p.kind;if(goal){ctx.save();ctx.strokeStyle='#ffec9a';ctx.lineWidth=3;ctx.beginPath();ctx.ellipse(x,y,36+Math.sin(now/260)*4,12,0,0,Math.PI*2);ctx.stroke();ctx.restore();}
      ellipse(x,y,small?25:32,8,p.lit?'#f7e190bc':'#203d2d55');
      if(p.lit){ellipse(x,y-12,31+Math.sin(now/260)*3,20,'#f9ed9266');}
      if(im){const sw=im.naturalWidth/3,sh=im.naturalHeight/2;ctx.drawImage(im,(p.tile%3)*sw,Math.floor(p.tile/3)*sh,sw,sh,x-w/2,y-ht,w,ht);}
      else{rr(x-w/3,y-ht/2,w*2/3,ht/2,8,p.lit?'#edca72':'#537e68');txt(p.kind==='step'?'✦':'◆',x,y-ht/4,18,'#fff2c7');}
      label(p.kind==='step'?(p.lit?'✦ ':'')+(p.index+1):p.name,x,y+12,p.lit?'#99651c':'#345847');
    }
  }
  function updateFieldHud(){
    const el=$('field-station-hud');if(!el)return;
    const cfg=fieldCfg.stations?.[state.me.region],a=state.living.field?.active,live=state.living.field||{};
    const sig=JSON.stringify([state.me.region,cfg?.name,a,live.done_today,!!race,!!treasure]);
    if(el.dataset.signature===sig)return;el.dataset.signature=sig;el.replaceChildren();el.hidden=!cfg||!a||!!race||!!treasure;if(el.hidden)return;
    el.append(h('strong','',cfg.name));
    const message=a.mode==='trail'?'Wegmarke '+(a.turn+1)+' von 4':a.mode==='pattern'?(a.preview?'Merke dir: '+a.preview.map(i=>i+1).join(' → '):'Berühre die Runen · '+a.turn+'/4'):'Alle vier Runen einschalten · '+[0,1,2,3].filter(i=>a.mask&(1<<i)).length+'/4';
    el.append(h('p','',message));const row=h('div','field-runes');
    for(let i=0;i<4;i++){const p=fieldPoints().find(v=>v.kind==='step'&&v.index===i);row.append(button(String(i+1),()=>aimField(p),'field-rune'+(p?.lit?' lit':''),!p||!!a.preview));}
    el.append(row,button('Abbrechen',()=>act('field_cancel'),'area-button'));
  }
  function renderFieldBook(){
    lifeNav('fieldbook');const done=new Set(state.panel?.field?.badges||[]);
    subheading('Inselwerkstatt',done.size+' / '+Object.keys(fieldCfg.stations||{}).length+' Gebietszeichen · Laufwege, Gedächtnis und Schalterrätsel.');
    const n=menuGrid('region-list');
    for(const [key,cfg] of Object.entries(fieldCfg.stations||{})){
      const reg=regions[key],allowed=canVisit(reg);
      n.append(button((done.has(key)?'✓ ':cfg.club_only?'♛ ':'✦ ')+cfg.name+' · '+reg.name,async()=>{
        if(state.me.region!==key)await travel(key);
        const p=fieldPoints().find(v=>v.kind==='start');if(p)aimField(p);
      },'region-choice',!allowed));
    }
  }

  async function boot(){
    if(nextCfg.rooms){const [clothing]=await Promise.all([art('next-clothes.png'),art('next-doki.png')]);gearAtlas=cleanGearAtlas(clothing);gearAtlasURL=typeof window!=='undefined'&&typeof gearAtlas.toBlob==='function'&&typeof URL.createObjectURL==='function'?await new Promise(resolve=>{gearAtlas.toBlob(b=>{try{resolve(URL.createObjectURL(b));}catch{resolve(gearAtlas.toDataURL('image/png'));}},'image/png');}):gearAtlas.toDataURL('image/png');}if(fieldCfg.stations)await art('living-props.png').catch(()=>{});if(pets.doki16_0)await art('living-doki.png');
    const sheet=await art('panda-walk.png');if(sheet.naturalWidth!==1241||sheet.naturalHeight!==1267)throw Error('Das Panda-Spriteblatt ist beschädigt.');
    skins={classic:sheet};for(const key of Object.keys(TONES).filter(k=>k!=='classic'))skins[key]=palette(sheet,TONES[key]);
    const idle=await art('panda-idle.png');idleSkins={classic:idle};for(const key of Object.keys(TONES).filter(k=>k!=='classic'))idleSkins[key]=palette(idle,TONES[key],IDLE_FRAMES.map(f=>[f]));
    [petSheet,furnitureSheet,clothesSheet,hatSheet]=await Promise.all([art('pets.png'),art('furniture-fitted.png'),art('clothes.png'),art('hats-fitted.png')]);if(lifeCfg.resources){const hat=await art('club-hats.png');const layer=document.createElement('canvas');layer.width=hat.naturalWidth;layer.height=hat.naturalHeight;const g=layer.getContext('2d');g.drawImage(hat,0,0);const data=g.getImageData(0,0,layer.width,layer.height);for(let i=0;i<data.data.length;i+=4){const a=data.data;const lo=Math.min(a[i],a[i+1],a[i+2]),hi=Math.max(a[i],a[i+1],a[i+2]);a[i+3]=lo>227&&hi-lo<22?Math.round(clamp((247-lo)/20,0,1)*90):255;}g.putImageData(data,0,0);clubHatSheet=layer;}
    if(catalog.expeditions)extraPetSheet=await art('expedition-pets.png');
    if(pets.starfox)horizonPetSheet=await art('horizon-doki.png');
    fitStage();showChat(chatOpen,false);new ResizeObserver(fitStage).observe(gameWindow);
    await art(regions.glade.art);
    await refresh();await art(sceneSpec().art);regionInfo();$('room-loading').hidden=true;
    for(const n of document.querySelectorAll('[data-panel]'))n.disabled=false;
    fx?.enter(state.me.region,images.get(sceneSpec().art),sceneSpec().tile);requestAnimationFrame(scene);setInterval(tick,290);showSceneTitle();status('Verbunden. Willkommen auf Pandoki!');
    if(state.me.region==='tutorial'){renderTutorial();}else{try{if(!localStorage.getItem('pandoki-adventure-guide-'+uid))tutorial();}catch{tutorial();}}
  }
  boot().catch(err=>{$('room-loading').textContent=err.message;status(err.message);});
})();
