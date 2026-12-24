const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');
const root=path.join(__dirname,'../overlay');
const art=path.join(root,'public/pandoki');
class Image {complete=true;naturalWidth=1000;naturalHeight=1000;}
const window={};
vm.runInNewContext(fs.readFileSync(path.join(art,'icons.js'),'utf8'),{window,Image,URL,document:{currentScript:{src:'https://test.invalid/pandoki/icons.js'}}});
const {resolve,decorate,draw}=window.PandokiIcons;
const css=fs.readFileSync(path.join(art,'icons.css'),'utf8');
const symbols=new Set();
for(const name of fs.readdirSync(path.join(root,'config')).filter(x=>x.endsWith('.php'))){
 const source=fs.readFileSync(path.join(root,'config',name),'utf8');
 for(const m of source.matchAll(/['"]icon['"]\s*=>\s*['"]([^'"]+)['"]/g)) symbols.add(m[1]);
}
const errors=[];
for(const symbol of symbols){const key=resolve(symbol);if(!key||!css.includes('data-pdk-icon="'+key+'"'))errors.push(symbol);}
assert.deepEqual(errors,[],'All configured icon values must have artwork');
assert.equal(new Set(['coin','moon','flower','star'].map(resolve)).size,4,'minigame symbols must be distinct');
for(const k of ['map','quest','wardrobe','shop','home','pet','social','emotes','games','life','chat','smile','quick','send','gear','OWNER','ADMIN','GM','BETA','CLUB'])assert.ok(resolve(k),k);
assert.equal(resolve('random input'),null);
const node={className:'item-icon',textContent:'🐟',attributes:{},setAttribute(k,v){this.attributes[k]=v;}};
decorate(node,'🐟');assert.equal(node.attributes['data-pdk-icon'],'fish');assert.equal(node.attributes['aria-hidden'],'true');assert.equal(node.textContent,'');
let call;assert.equal(draw({drawImage(...args){call=args;}},'fish',50,50,24),true);assert.deepEqual(call.slice(1),[400,0,200,200,38,38,24,24]);
for(const name of ['ui-icons.webp','world-icons.webp','game-icons.png'])assert.ok(fs.statSync(path.join(art,'art',name)).size>50000);
console.log('PASS: '+symbols.size+' configuration icon values, nine menu illustrations, rank aliases, distinct puzzle icons, DOM decoration and canvas cropping.');
