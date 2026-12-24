const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');
const root=path.join(__dirname,'../overlay'),art=path.join(root,'public/pandoki');
const window={};
vm.runInNewContext(fs.readFileSync(path.join(art,'icons.js'),'utf8'),{window,document:{querySelectorAll:()=>[]}});
const {NAMES,resolve}=window.PandokiIcons,css=fs.readFileSync(path.join(art,'icons.css'),'utf8');
const symbols=new Set(),missing=[];
for(const name of fs.readdirSync(path.join(root,'config')).filter(x=>x.endsWith('.php')))
 for(const m of fs.readFileSync(path.join(root,'config',name),'utf8').matchAll(/['"]icon['"]\s*=>\s*['"]([^'"]+)['"]/g)) symbols.add(m[1]);
for(const s of symbols)if(!NAMES.includes(resolve(s)))missing.push(s);
assert.deepEqual(missing,[],'All configured icon values must have artwork');
assert.equal(new Set(['☀','☾','✿','✦'].map(resolve)).size,4,'minigame symbols must be distinct');
assert.equal(new Set(NAMES).size,NAMES.length);assert.equal(resolve('random input'),null);
for(const file of fs.readdirSync(path.join(root,'resources/views')))
 for(const m of fs.readFileSync(path.join(root,'resources/views',file),'utf8').matchAll(/data-pdk-icon="([A-Za-z]+)"/g))assert.ok(css.includes('data-pdk-icon="'+m[1]+'"'),file+': '+m[1]);
for(const name of ['objects.webp','ui-icons.webp','world-icons.webp','game-icons.png'])assert.ok(fs.statSync(path.join(art,'art',name)).size>50000);
console.log('PASS: '+symbols.size+' configuration icon values, '+NAMES.length+' pictures, portal icons and distinct puzzle icons.');
