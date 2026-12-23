/* Original Pandoki atlas artwork, shared by DOM and Canvas. */
(() => {
  'use strict';
  const base = new URL('art/', document.currentScript.src);
  const index = {"chat":["ui-icons.webp",5,0,0],"smile":["ui-icons.webp",5,1,0],"quick":["ui-icons.webp",5,2,0],"send":["ui-icons.webp",5,3,0],"gear":["ui-icons.webp",5,4,0],"coin":["ui-icons.webp",5,0,1],"medal":["ui-icons.webp",5,1,1],"compass":["ui-icons.webp",5,2,1],"questmark":["ui-icons.webp",5,3,1],"check":["ui-icons.webp",5,4,1],"lock":["ui-icons.webp",5,0,2],"door":["ui-icons.webp",5,1,2],"paw":["ui-icons.webp",5,2,2],"report":["ui-icons.webp",5,3,2],"shield":["ui-icons.webp",5,4,2],"gift":["ui-icons.webp",5,0,3],"heart":["ui-icons.webp",5,1,3],"scroll":["ui-icons.webp",5,2,3],"close":["ui-icons.webp",5,3,3],"search":["ui-icons.webp",5,4,3],"music":["ui-icons.webp",5,0,4],"fullscreen":["ui-icons.webp",5,1,4],"arrow":["ui-icons.webp",5,2,4],"eye":["ui-icons.webp",5,3,4],"moon":["ui-icons.webp",5,4,4],"bamboo":["world-icons.webp",5,0,0],"wood":["world-icons.webp",5,1,0],"fish":["world-icons.webp",5,2,0],"crystal":["world-icons.webp",5,3,0],"shell":["world-icons.webp",5,4,0],"water":["world-icons.webp",5,0,1],"flower":["world-icons.webp",5,1,1],"seed":["world-icons.webp",5,2,1],"mushroom":["world-icons.webp",5,3,1],"thread":["world-icons.webp",5,4,1],"feather":["world-icons.webp",5,0,2],"food":["world-icons.webp",5,1,2],"pickaxe":["world-icons.webp",5,2,2],"lantern":["world-icons.webp",5,3,2],"fire":["world-icons.webp",5,4,2],"key":["world-icons.webp",5,0,3],"snow":["world-icons.webp",5,1,3],"mail":["world-icons.webp",5,2,3],"star":["world-icons.webp",5,3,3],"flag":["world-icons.webp",5,4,3],"parcel":["world-icons.webp",5,0,4],"tea":["world-icons.webp",5,1,4],"plant":["world-icons.webp",5,2,4],"chair":["world-icons.webp",5,3,4],"telescope":["world-icons.webp",5,4,4],"map":["game-icons.png",3,0,0],"quest":["game-icons.png",3,1,0],"wardrobe":["game-icons.png",3,2,0],"shop":["game-icons.png",3,0,1],"home":["game-icons.png",3,1,1],"pet":["game-icons.png",3,2,1],"social":["game-icons.png",3,0,2],"emotes":["game-icons.png",3,1,2],"games":["game-icons.png",3,2,2]};
  const aliases = {"!":"questmark","?":"check","…":"quick","·":"chat","▣":"parcel","◆":"crystal","☀":"star","☁":"moon","★":"star","☕":"tea","☘":"plant","☺":"smile","☾":"moon","♛":"medal","♥":"heart","♪":"music","♫":"music","⛏":"pickaxe","✉":"mail","✦":"star","✧":"star","✨":"star","✿":"flower","❄":"snow","➜":"arrow","→":"arrow","›":"arrow","✓":"check","×":"close","⚙":"gear","⭐":"star","🌄":"compass","🌊":"water","🌙":"moon","🌱":"seed","🌸":"flower","🌼":"flower","🌾":"bamboo","🌿":"bamboo","🍃":"plant","🍄":"mushroom","🍪":"food","🍲":"food","🎁":"gift","🎋":"bamboo","🎐":"lantern","🎣":"fish","🏁":"flag","🏠":"home","🏡":"home","🏮":"lantern","🏰":"home","🐚":"shell","🐟":"fish","🐠":"fish","💎":"crystal","💧":"water","📜":"scroll","📦":"parcel","📬":"mail","🔔":"lantern","🔥":"fire","🔭":"telescope","🗝":"key","🚩":"report","🚪":"door","🛍":"shop","🛠":"pickaxe","🥐":"food","🧭":"compass","🧵":"thread","🪑":"chair","🪞":"eye","🪴":"plant","🪶":"feather","🫧":"water","◈":"fish","life":"bamboo","club":"medal","beta":"star","team":"shield","OWNER":"medal","ADMIN":"shield","DEV":"gear","GM":"shield","GA":"shield","HELP":"heart","BETA":"star","CLUB":"medal","PREM":"medal","♧":"wardrobe","♙":"social","⌂":"home","♡":"heart","⧉":"games","⌖":"map","❝":"quick","➤":"send","🔒":"lock","🌟":"star"};
  const resolve = value => {
    const key = String(value ?? '').replace(/\uFE0F/g, '');
    return Object.hasOwn(index,key) ? key : Object.hasOwn(aliases,key) ? aliases[key] : null;
  };
  const images = new Map();
  for (const [file] of Object.values(index)) if(!images.has(file)) {
    const image = new Image(); image.src = new URL(file,base).href; images.set(file,image);
  }
  function decorate(el,value) {
    const key=resolve(value);
    if(!key)return el;
    el.className += ' pdki';
    el.textContent = '';
    el.setAttribute('data-pdk-icon',key);
    el.setAttribute('aria-hidden','true');
    return el;
  }
  function draw(ctx,value,x,y,size) {
    const key=resolve(value); if(!key)return false;
    const [file,n,col,row]=index[key],image=images.get(file);
    if(!image.complete || !image.naturalWidth || !image.naturalHeight)return false;
    const w=image.naturalWidth/n,h=image.naturalHeight/n;
    ctx.drawImage(image,col*w,row*h,w,h,x-size/2,y-size/2,size,size);
    return true;
  }
  window.PandokiIcons=Object.freeze({resolve,decorate,draw});
})();
