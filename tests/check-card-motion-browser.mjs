import fs from 'node:fs';
const targets=await(await fetch('http://127.0.0.1:9224/json/list')).json();
const ws=new WebSocket(targets.find(t=>t.type==='page').webSocketDebuggerUrl);
await new Promise(resolve=>ws.onopen=resolve);
let id=0;const pending=new Map();
ws.onmessage=event=>{const data=JSON.parse(event.data);if(pending.has(data.id)){pending.get(data.id)(data.result);pending.delete(data.id);}};
const send=(method,params={})=>new Promise(resolve=>{pending.set(++id,resolve);ws.send(JSON.stringify({id,method,params}));});
const run=async expression=>{const r=await send('Runtime.evaluate',{expression,returnByValue:true,awaitPromise:true,userGesture:true});if(r.exceptionDetails)throw Error(JSON.stringify(r.exceptionDetails));return r.result.value;};
const pause=ms=>new Promise(resolve=>setTimeout(resolve,ms));
const check=(ok,label)=>{if(!ok)throw Error(label);console.log('PASS '+label);};
async function navigate(path='/'){await send('Page.navigate',{url:'http://localhost:8000'+path+(path.includes('?')?'&':'?')+'motion_review='+Date.now()});await pause(1200);await run('document.fonts.ready.then(()=>true)');}
async function open(){return run(`(async()=>{
 const frames=[];let last=performance.now(),done=false;const start=last;
 function sample(now){frames.push(now-last);last=now;if(!done)requestAnimationFrame(sample);}requestAnimationFrame(sample);
 const complete=new Promise(resolve=>document.addEventListener('card:opened',()=>{done=true;const sorted=frames.slice(2).sort((a,b)=>a-b);resolve({elapsed:performance.now()-start,frames:frames.length,p95:sorted[Math.floor(sorted.length*.95)]||0,max:Math.max(...sorted,0)});},{once:true}));
 document.querySelector('[data-open-card]').click();
 return Promise.race([complete,new Promise((_,reject)=>setTimeout(()=>reject(Error('Card did not finish opening')),1600))]);
})()`);}
async function screenshot(name){const clip=await run(`(()=>{const card=document.querySelector('.flip-card'),r=card.closest('section.reference-section')?.getBoundingClientRect()||card.getBoundingClientRect();return {x:r.left+scrollX,y:r.top+scrollY,width:r.width,height:r.height,scale:1}})()`);const r=await send('Page.captureScreenshot',{format:'png',captureBeyondViewport:true,clip});fs.writeFileSync('data/'+name,Buffer.from(r.data,'base64'));}
try {
 await send('Emulation.setDeviceMetricsOverride',{width:1440,height:1050,deviceScaleFactor:1,mobile:false});
 await send('Emulation.setCPUThrottlingRate',{rate:4});await navigate();
 const detailUrl=await run(`document.querySelector('[data-open-card]').getAttribute('href')`);
 const metrics=await open();console.log('Desktop animation at 4x CPU slowdown',metrics);
 check(metrics.elapsed<1000,'card opens without the old staged delay');
 check(await run(`document.querySelector('.is-selected').classList.contains('is-flipped')&&!document.querySelector('.is-selected').classList.contains('is-turning')`),'turn settles cleanly');
 check(await run(`document.querySelector('#celebration').hidden`),'full-screen particles pause while reading');
 check(await run(`document.activeElement.matches('[data-close-card]')&&document.querySelector('.card-front').inert&&!document.querySelector('.card-back').inert`),'keyboard focus and hidden-face accessibility');
 await pause(1000);check(await run(`!document.querySelector('.party-dialog')?.open`),'no popup interrupts the card');
 await screenshot('redesign-card-motion-desktop.png');
 await run(`document.querySelector('[data-close-card]').click()`);await pause(600);
 check(await run(`!document.querySelector('.flip-card').classList.contains('is-flipped')&&document.querySelector('.card-back').inert`),'close returns to envelope');
 await run(`document.querySelector('[data-open-card]').click();document.querySelector('.flip-card').dispatchEvent(new KeyboardEvent('keydown',{key:'Escape',bubbles:true}));`);await pause(650);
 check(await run(`!document.querySelector('.flip-card').classList.contains('is-flipped')&&!document.querySelector('.flip-card').classList.contains('is-turning')`),'Escape cancels an opening before the next frame');
 await run(`document.querySelector('[data-open-card]').click();history.back()`);await pause(750);
 check(await run(`!document.querySelector('.is-selected')&&!document.querySelector('.is-flipped')&&!document.querySelector('#celebration').hidden&&document.querySelector('[data-selected-tools]').hidden`),'Back cancels pending effects and restores the grid');
 await run('history.forward()');await pause(800);
 check(await run(`!!document.querySelector('.is-selected.is-flipped')`),'Forward reopens the correct card');
 await send('Emulation.setDeviceMetricsOverride',{width:390,height:844,deviceScaleFactor:1,mobile:true});await navigate();
 const mobile=await open();console.log('Mobile animation at 4x CPU slowdown',mobile);
 check(mobile.elapsed<1000,'mobile card opens promptly');
 check(await run('document.documentElement.scrollWidth<=innerWidth'),'mobile open card fits without horizontal overflow');
 check(await run(`document.querySelector('.card-back input[name=sender]').getBoundingClientRect().width>200`),'mobile wish form remains usable');
 await screenshot('redesign-card-motion-mobile.png');
 await send('Emulation.setCPUThrottlingRate',{rate:1});
 await send('Emulation.setEmulatedMedia',{features:[{name:'prefers-reduced-motion',value:'reduce'}]});await navigate();
 const accessible=await open();check(accessible.elapsed<350,'reduced motion opens immediately');
 await navigate(new URL(detailUrl,'http://localhost:8000').pathname+'?open=1');await pause(200);
 check(await run(`document.querySelector('.flip-detail').classList.contains('is-flipped')&&document.querySelector('#celebration').hidden`),'direct card link opens correctly');
} finally {await send('Emulation.setCPUThrottlingRate',{rate:1});await send('Emulation.setEmulatedMedia',{features:[]});ws.close();}
