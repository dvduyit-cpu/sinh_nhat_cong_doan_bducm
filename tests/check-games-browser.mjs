import fs from 'node:fs';
const targets=await(await fetch('http://127.0.0.1:9222/json/list')).json();const ws=new WebSocket(targets.find(t=>t.type==='page').webSocketDebuggerUrl);await new Promise(r=>ws.onopen=r);let id=0;const pending=new Map();ws.onmessage=e=>{const d=JSON.parse(e.data);if(pending.has(d.id)){pending.get(d.id)(d.result);pending.delete(d.id);}};const send=(method,params={})=>new Promise(r=>{pending.set(++id,r);ws.send(JSON.stringify({id,method,params}));});const run=async expression=>{const r=await send('Runtime.evaluate',{expression,returnByValue:true,awaitPromise:true,userGesture:true});if(r.exceptionDetails)throw Error(JSON.stringify(r.exceptionDetails));return r.result.value;};const check=(ok,label)=>{if(!ok)throw Error(label);console.log('PASS '+label);};
try{
await send('Page.navigate',{url:'http://localhost:8000'});await new Promise(r=>setTimeout(r,1800));
await send('Emulation.setDeviceMetricsOverride',{width:1440,height:1100,deviceScaleFactor:1,mobile:false});
check(await run(`BirthdayMusic.tracks.length===10&&document.querySelector('.music-playlist').options.length===10`),'10 music arrangements and selector');
console.log(await run(`(async()=>{const mixes=[];for(let s=0;s<10;s++){const c=new OfflineAudioContext(1,44100*2,44100),p=new BirthdayMusic(c);for(let i=0;i<8;i++)p.scheduleStep(s*128+i,i*60/BirthdayMusic.bpm/2);const b=await c.startRendering();let peak=0,sum=0;for(const v of b.getChannelData(0)){peak=Math.max(peak,Math.abs(v));sum+=v*v;}if(peak>=.99||sum===0)throw Error('Audio mix '+s);mixes.push(peak.toFixed(3));p.destroy();}return {audioPeaks:mixes};})()`));
check(await run(`(async()=>{document.querySelector('.music-toggle').click();await new Promise(r=>setTimeout(r,200));const list=document.querySelector('.music-playlist');list.value='9';list.dispatchEvent(new Event('change'));await new Promise(r=>setTimeout(r,100));const ok=document.querySelector('.music-toggle').title.includes('Finale');document.querySelector('.music-toggle').click();return ok;})()`),'playback selects final remix');
check(await run(`(()=>{document.querySelector('[data-open-gift]').click();document.querySelector('.mystery-gift').click();return document.querySelector('.party-dialog').open&&!!document.querySelector('.gift-reveal')})()`),'gift box opens a reward');
await run(`document.querySelector('.party-dialog').close();document.querySelector('[data-party-game="memory"]').click();`);
// Reveal all cards, then pair them using the visible symbols.
check(await run(`(async()=>{const buttons=[...document.querySelectorAll('.memory-game button')];const groups=new Map();buttons.forEach(b=>{const s=b.dataset.symbol;if(!groups.has(s))groups.set(s,[]);groups.get(s).push(b);});for(const pair of groups.values()){for(const b of pair)b.click();}return buttons.every(b=>b.disabled)&&document.querySelector('.party-game-status').textContent.includes('Tuyệt vời');})()`),'memory game can be completed');
check(await run(`(()=>{document.querySelector('.party-dialog').close();document.querySelector('[data-party-game="candles"]').click();document.querySelectorAll('.wish-candles button').forEach(b=>b.click());return document.querySelectorAll('.is-out').length===3&&document.querySelector('.party-game-status').textContent.includes('Điều ước')})()`),'all three candles produce wish');
await run(`document.querySelector('.party-dialog').close();document.querySelector('[data-open-card]').click();`);await new Promise(r=>setTimeout(r,2400));
check(await run(`document.querySelector('.party-dialog').open&&document.querySelector('#party-dialog-title').textContent.includes('nhân vật chính')`),'opening card shows personalized surprise');
await run(`document.querySelector('.party-dialog').close();history.back()`);await new Promise(r=>setTimeout(r,700));
check(await run(`(()=>{document.querySelector('[data-rain-toggle]').click();document.querySelector('#celebrate-button').click();return !!window.BirthdayParty})()`),'rain toggle and fireworks available');
await send('Emulation.setDeviceMetricsOverride',{width:390,height:844,deviceScaleFactor:1,mobile:true});
check(await run('document.documentElement.scrollWidth<=innerWidth'),'mobile no overflow');
await run(`document.querySelector('[data-party-game="gifts"]').click()`);
check(await run(`(()=>{const r=document.querySelector('.party-dialog').getBoundingClientRect();return r.left>=0&&r.right<=innerWidth})()`),'game dialog fits mobile');
const shot=await send('Page.captureScreenshot',{format:'png'});fs.writeFileSync('data/preview-games-mobile.png',Buffer.from(shot.data,'base64'));
await send('Emulation.setEmulatedMedia',{features:[{name:'prefers-reduced-motion',value:'reduce'}]});
check(await run(`(()=>{document.querySelector('.party-dialog').close();document.querySelector('#celebrate-button').click();return document.querySelector('[data-party-saved]').textContent.includes('Ngàn niềm vui')})()`),'reduced motion gets static celebration');
await send('Emulation.setEmulatedMedia',{features:[]});
}finally{ws.close()}
