import fs from 'node:fs';
const targets=await(await fetch('http://127.0.0.1:9222/json/list')).json();
const target=targets.find(t=>t.type==='page');const ws=new WebSocket(target.webSocketDebuggerUrl);await new Promise(r=>ws.onopen=r);let id=0;const pending=new Map();ws.onmessage=e=>{const d=JSON.parse(e.data);if(pending.has(d.id)){pending.get(d.id)(d.result);pending.delete(d.id);}};
const send=(method,params={})=>new Promise(r=>{pending.set(++id,r);ws.send(JSON.stringify({id,method,params}));});
const run=async expression=>{const r=await send('Runtime.evaluate',{expression,returnByValue:true,awaitPromise:true,userGesture:true});if(r.exceptionDetails)throw Error(JSON.stringify(r.exceptionDetails));return r.result.value;};
function check(ok,label){if(!ok)throw Error(label);console.log('PASS '+label);}
try{
await send('Page.navigate',{url:'http://localhost:8000'});await new Promise(r=>setTimeout(r,2000));
await send('Emulation.setDeviceMetricsOverride',{width:1440,height:1100,deviceScaleFactor:1,mobile:false});await run('document.fonts.ready.then(()=>true)');
console.log(await run(`({title:document.title,cards:document.querySelectorAll('.flip-card').length,width:innerWidth,scroll:document.documentElement.scrollWidth})`));
check(await run(`document.querySelectorAll('.flip-card').length>=3`),'three birthday cards');
check(await run(`document.querySelectorAll('.sidebar-panel').length===5`),'five sidebar sections');
check(await run(`(()=>{document.querySelector('[data-wish-text]').click();return document.querySelector('.wish-lounge textarea').value===document.querySelector('[data-wish-text]').dataset.wishText})()`),'quick wish fills form');
check(await run(`(()=>{document.querySelector('[data-open-gift]').click();return !document.querySelector('.gift-result').hidden})()`),'gift opens');
await run('scrollTo(0,0)');const shot=await send('Page.captureScreenshot',{format:'png',captureBeyondViewport:true});fs.writeFileSync('data/preview-reference-desktop.png',Buffer.from(shot.data,'base64'));
check(await run(`(async()=>{document.querySelector('[data-open-card]').click();await new Promise(r=>setTimeout(r,1800));return document.querySelector('.flip-card').classList.contains('is-flipped')})()`),'card opens');
await run('history.back()');await new Promise(r=>setTimeout(r,1000));
await send('Emulation.setDeviceMetricsOverride',{width:390,height:844,deviceScaleFactor:1,mobile:true});await run('scrollTo(0,0)');await new Promise(r=>setTimeout(r,500));
console.log(await run(`({width:innerWidth,scroll:document.documentElement.scrollWidth})`));check(await run('document.documentElement.scrollWidth<=innerWidth'),'mobile has no horizontal overflow');
const mobile=await send('Page.captureScreenshot',{format:'png',captureBeyondViewport:true});fs.writeFileSync('data/preview-reference-mobile.png',Buffer.from(mobile.data,'base64'));
}finally{ws.close()}
