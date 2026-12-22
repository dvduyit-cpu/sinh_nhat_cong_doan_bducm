// Optional browser QA: connect to a local Edge instance started with --remote-debugging-port=9222.
import fs from 'node:fs';
const targets=await (await fetch('http://127.0.0.1:9222/json/list')).json();
const target=targets.find(target=>target.type==='page'&&target.url.includes('localhost:8000'));
if(!target) throw new Error('No local birthday page available');
const ws=new WebSocket(target.webSocketDebuggerUrl);
await new Promise((resolve,reject)=>{ws.onopen=resolve;ws.onerror=reject;});
let sequence=0; const pending=new Map();
ws.onmessage=event=>{const data=JSON.parse(event.data);const callbacks=pending.get(data.id);if(callbacks){pending.delete(data.id);if(data.error)callbacks.reject(data.error);else callbacks.resolve(data.result);}};
function send(method,params={}){const id=++sequence;return new Promise((resolve,reject)=>{pending.set(id,{resolve,reject});ws.send(JSON.stringify({id,method,params}));});}
async function evaluate(expression){const result=await send('Runtime.evaluate',{expression,awaitPromise:true,returnByValue:true,userGesture:true});if(result.exceptionDetails)throw new Error(result.exceptionDetails.text);return result.result.value;}
function check(condition,label){if(!condition)throw new Error(label);console.log('PASS: '+label);}
try {
  await send('Emulation.setDeviceMetricsOverride',{width:1440,height:1150,deviceScaleFactor:1,mobile:false});
  await evaluate(`document.fonts.ready.then(()=>new Promise(resolve=>setTimeout(resolve,1400)))`);
  const desktop=await send('Page.captureScreenshot',{format:'png',captureBeyondViewport:false});
  fs.writeFileSync('data/preview-atelier-desktop.png',Buffer.from(desktop.data,'base64'));
  check(await evaluate(`!document.querySelector('.home-hero') && document.querySelectorAll('.greeting-card').length >= 3`),'Cards appear before the wish form without old hero');
  check(await evaluate(`document.querySelectorAll('.envelope-open').length>=3&&!![...document.styleSheets].find(sheet=>sheet.href?.includes('envelopes.css'))`),'Reference-inspired envelopes and their new stylesheet are loaded');
  const audio=await evaluate(`(async()=>{const Original=window.AudioContext;window.AudioContext=class extends Original{constructor(...args){super(...args);window.__qaAudio=this;}};document.querySelector('.music-toggle').click();await new Promise(r=>setTimeout(r,300));return {state:window.__qaAudio.state,pressed:document.querySelector('.music-toggle').getAttribute('aria-pressed')};})()`);
  check(audio.state==='running'&&audio.pressed==='true','Birthday music starts after user interaction');
  check(await evaluate(`window.BirthdayMusic.tracks.length===4&&window.BirthdayMusic.duration>130`),'Four music arrangements run for more than two minutes');
  check(await evaluate(`(async()=>{const titles=[];for(let i=0;i<4;i++){titles.push(document.querySelector('.music-toggle').title);document.querySelector('.music-next').click();await new Promise(r=>setTimeout(r,70));}return new Set(titles).size===4&&window.__qaAudio.state==='running';})()`),'Every arrangement can be selected without interrupting playback');
  const mixes=await evaluate(`(async()=>{const results=[];for(let section=0;section<4;section++){const context=new OfflineAudioContext(1,44100*2,44100);const player=new window.BirthdayMusic(context);for(let step=0;step<8;step++)player.scheduleStep(section*128+step,step*60/118/2);const rendered=await context.startRendering();const samples=rendered.getChannelData(0);let sum=0,peak=0;for(const value of samples){sum+=value*value;peak=Math.max(peak,Math.abs(value));}results.push({rms:Math.sqrt(sum/samples.length),peak});player.destroy();}return results;})()`);
  check(mixes.every(mix=>mix.rms>.005&&mix.peak<.99),'All four mixes produce audio without sample clipping');
  check(await evaluate(`(async()=>{document.querySelector('.music-toggle').click();await new Promise(r=>setTimeout(r,150));return window.__qaAudio.state==='closed'&&document.querySelector('.music-toggle').getAttribute('aria-pressed')==='false';})()`),'Birthday music stops cleanly');
  check(await evaluate(`!document.querySelector('.wish-lounge')&&!document.querySelector('select[name="event"]')`),'Shared wish form and mixed wish wall are removed');
  check(await evaluate(`(async()=>{const card=document.querySelector('.flip-card');card.querySelector('[data-open-card]').click();await new Promise(r=>setTimeout(r,1650));return card.classList.contains('is-flipped')&&card.querySelector('.card-front').inert&&!card.querySelector('.card-back').inert&&document.activeElement===card.querySelector('[data-close-card]');})()`),'Card flips with correct focus and accessible faces');
  check(await evaluate(`[...document.querySelectorAll('.flip-card')].filter(card=>!card.hidden).length===1&&document.querySelector('.greeting-grid').classList.contains('is-focused')`),'Only the selected card is shown');
  check(await evaluate(`(()=>{const card=document.querySelector('.flip-card');return new URL(card.querySelector('.personal-feed').dataset.feedUrl).searchParams.get('event')===card.dataset.event&&card.querySelector('form').action.includes('/events/'+card.dataset.event+'/wishes');})()`),'Backside reads and sends wishes for its own recipient');
  const flippedScreenshot=await send('Page.captureScreenshot',{format:'png',captureBeyondViewport:false});fs.writeFileSync('data/preview-flip-desktop.png',Buffer.from(flippedScreenshot.data,'base64'));
  check(await evaluate(`(async()=>{await document.fonts.ready;return document.fonts.check('400 18px "Noto Serif"')&&document.fonts.check('400 14px "Be Vietnam Pro"')&&document.querySelectorAll('.birthday-toon').length>=3;})()`),'Local Vietnamese fonts and animated characters are ready');
  check(await evaluate(`(async()=>{const node=document.querySelector('.is-flipped .personal-feed [data-wish-id]');document.dispatchEvent(new Event('wishes:refresh'));await new Promise(r=>setTimeout(r,700));return !node||node.isConnected;})()`),'Wish refresh preserves existing cards without flicker');
  check(await evaluate(`(async()=>{document.querySelector('.music-toggle').click();await new Promise(r=>setTimeout(r,150));const form=document.querySelector('.is-flipped .personal-wish-form');form.dispatchEvent(new Event('submit',{cancelable:true,bubbles:true}));for(let i=0;i<80&&form.querySelector('[type=submit]').disabled;i++)await new Promise(r=>setTimeout(r,100));return !!form.querySelector('.send-feedback.send-error')&&window.__qaAudio.state==='running';})()`),'Sending feedback on the backside preserves music without navigation');
  await send('Emulation.setDeviceMetricsOverride',{width:390,height:844,deviceScaleFactor:1,mobile:true});
  await evaluate(`scrollTo(0,0)`);
  const layout=await evaluate(`({width:innerWidth,scroll:document.documentElement.scrollWidth})`);
  check(layout.scroll<=layout.width,'Mobile layout has no horizontal overflow');
  const screenshot=await send('Page.captureScreenshot',{format:'png',captureBeyondViewport:false});
  fs.writeFileSync('data/preview-party-mobile.png',Buffer.from(screenshot.data,'base64'));
  check(await evaluate(`(async()=>{const card=document.querySelector('.is-flipped');card.querySelector('[data-close-card]').click();await new Promise(r=>setTimeout(r,1000));return !card.classList.contains('is-flipped')&&!card.querySelector('.card-front').inert&&card.querySelector('.card-back').inert;})()`),'Card closes and restores its front');
  check(await evaluate(`(async()=>{document.querySelector('[data-return-cards]').click();await new Promise(r=>setTimeout(r,500));return [...document.querySelectorAll('.flip-card')].filter(card=>!card.hidden).length>=3&&location.pathname==='/';})()`),'Returning restores the card collection without reloading music');
} finally { await send('Browser.close').catch(()=>{}); ws.close(); }
