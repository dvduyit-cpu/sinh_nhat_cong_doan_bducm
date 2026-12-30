import fs from 'node:fs';
const targets=await(await fetch('http://127.0.0.1:9224/json/list')).json();
const ws=new WebSocket(targets.find(t=>t.type==='page').webSocketDebuggerUrl);
await new Promise(resolve=>ws.onopen=resolve);
let id=0;const pending=new Map();ws.onmessage=event=>{const value=JSON.parse(event.data);if(pending.has(value.id)){pending.get(value.id)(value.result);pending.delete(value.id);}};
const send=(method,params={})=>new Promise(resolve=>{pending.set(++id,resolve);ws.send(JSON.stringify({id,method,params}));});
const run=async expression=>{const r=await send('Runtime.evaluate',{expression,returnByValue:true,awaitPromise:true});if(r.exceptionDetails)throw Error(JSON.stringify(r.exceptionDetails));return r.result.value;};
const pause=ms=>new Promise(resolve=>setTimeout(resolve,ms));
const check=(ok,label)=>{if(!ok)throw Error(label);console.log('PASS '+label);};
async function navigate(){await send('Page.navigate',{url:'http://localhost:8000/?wheel_review='+Date.now()+'#birthday-gifts'});await pause(1200);await run('document.fonts.ready.then(()=>true)');}
async function screenshot(name){const clip=await run(`(()=>{const r=document.querySelector('#birthday-gifts').getBoundingClientRect();return {x:r.left+scrollX,y:r.top+scrollY,width:r.width,height:r.height,scale:1};})()`);const r=await send('Page.captureScreenshot',{format:'png',captureBeyondViewport:true,clip});fs.writeFileSync('data/'+name,Buffer.from(r.data,'base64'));}
// Mock only gift responses in the isolated browser: never send email or consume real prizes.
async function mock(prize,already=false){await run(`window.__giftRequests=0;window.fetch=async(url)=>{if(!String(url).includes('/gift/'))throw Error('Unexpected request in UI preview');window.__giftRequests++;return new Response(JSON.stringify({prize:${JSON.stringify(prize)},already_drawn:${already},receipt_sent:true,message:'Thông tin quà tặng đã được gửi đến email của bạn. Vui lòng xuất trình email xác nhận tại Phòng Hành chính – Tổng hợp để nhận quà hiện vật nhé!'}),{status:200,headers:{'Content-Type':'application/json'}});};`);}
try {
 await send('Emulation.setDeviceMetricsOverride',{width:1440,height:1050,deviceScaleFactor:1,mobile:false});await navigate();
 check(await run(`document.querySelectorAll('.wheel-lights i').length===24`),'24 lights rendered');
 check(await run(`document.querySelectorAll('.wheel-prize svg').length===3`),'three illustrated gifts');
 check(await run('document.documentElement.scrollWidth<=innerWidth'),'desktop no horizontal overflow');
 await screenshot('redesign-wheel-desktop.png');
 await mock('Móc khóa');await run(`document.querySelector('#gift-code').value='123456';document.querySelector('#gift-draw-form').requestSubmit();document.querySelector('#gift-draw-form').requestSubmit();`);await pause(250);
 check(await run(`document.querySelector('[data-wheel-scene]').classList.contains('is-spinning')&&document.querySelector('[data-spin-gift]').disabled`),'wheel animates and locks controls');
 await pause(4700);
 check(await run(`document.querySelector('[data-gift-result] strong').textContent==='Móc khóa'&&window.__giftRequests===1`),'server prize shown without duplicate requests');
 check(await run(`parseFloat(document.querySelector('[data-gift-wheel]').style.transform.replace('rotate(',''))%360===180`),'pointer lands on keychain segment');
 check(await run(`document.querySelector('[data-spin-gift]').disabled&&document.querySelector('[data-send-gift-code]').disabled`),'completed draw disables additional attempts');
 await run(`document.querySelector('#gift-draw-form').requestSubmit()`);await pause(100);
 check(await run('window.__giftRequests===1'),'completed form does not send another draw request');
 await screenshot('redesign-wheel-result.png');
 for(const [prize,target] of [['Gậy đấm lưng',300],['Bộ bình chiết du lịch',60]]){
  await navigate();await mock(prize,true);await run(`document.querySelector('#gift-code').value='123456';document.querySelector('#gift-draw-form').requestSubmit()`);await pause(200);
  check(await run(`parseFloat(document.querySelector('[data-gift-wheel]').style.transform.replace('rotate(',''))%360===${target}&&document.querySelector('[data-gift-result] strong').textContent===${JSON.stringify(prize)}`),'saved prize points to '+prize);
 }
 await send('Emulation.setDeviceMetricsOverride',{width:390,height:844,deviceScaleFactor:1,mobile:true});await navigate();
 check(await run('document.documentElement.scrollWidth<=innerWidth'),'mobile no horizontal overflow');
 check(await run(`(()=>{const a=document.querySelector('.wheel-shell').getBoundingClientRect();return a.left>=0&&a.right<=innerWidth})()`),'mobile wheel fits viewport');
 await screenshot('redesign-wheel-mobile.png');
 await send('Emulation.setEmulatedMedia',{features:[{name:'prefers-reduced-motion',value:'reduce'}]});await mock('Móc khóa');
 await run(`document.querySelector('#gift-code').value='123456';document.querySelector('#gift-draw-form').requestSubmit()`);await pause(150);
 check(await run(`!document.querySelector('[data-gift-result]').hidden&&!document.querySelector('[data-wheel-scene]').classList.contains('is-spinning')`),'reduced motion shows result immediately');
}finally{await send('Emulation.setEmulatedMedia',{features:[]});ws.close();}
