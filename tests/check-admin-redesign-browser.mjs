import fs from 'node:fs';
const targets=await(await fetch('http://127.0.0.1:9224/json/list')).json();
const target=targets.find(t=>t.type==='page');
const ws=new WebSocket(target.webSocketDebuggerUrl);
await new Promise(resolve=>ws.onopen=resolve);
let id=0;const pending=new Map();
ws.onmessage=event=>{const data=JSON.parse(event.data);if(pending.has(data.id)){pending.get(data.id)(data.result);pending.delete(data.id);}};
const send=(method,params={})=>new Promise(resolve=>{pending.set(++id,resolve);ws.send(JSON.stringify({id,method,params}));});
const run=async expression=>{const result=await send('Runtime.evaluate',{expression,returnByValue:true,awaitPromise:true,userGesture:true});if(result.exceptionDetails)throw Error(JSON.stringify(result.exceptionDetails));return result.result.value;};
const pause=ms=>new Promise(resolve=>setTimeout(resolve,ms));
const navigate=async path=>{await send('Page.navigate',{url:'http://localhost:8000'+path});await pause(1300);await run('document.fonts.ready.then(()=>true)');};
const check=(ok,label)=>{if(!ok)throw Error(label);console.log('PASS '+label);};
const screenshot=async name=>{const result=await send('Page.captureScreenshot',{format:'png',captureBeyondViewport:true});fs.writeFileSync('data/'+name,Buffer.from(result.data,'base64'));};
try {
  await send('Emulation.setDeviceMetricsOverride',{width:1440,height:1050,deviceScaleFactor:1,mobile:false});
  await navigate('/');
  check(await run('document.documentElement.scrollWidth<=innerWidth'),'public desktop has no horizontal overflow');
  check(await run(`document.fonts.check('400 14px "Be Vietnam Pro"','Chúc mừng sinh nhật Nguyễn Đặng')`),'Vietnamese font loaded');
  console.log('Public fonts',await run(`({heading:getComputedStyle(document.querySelector('.birthday-hero h1')).fontFamily,body:getComputedStyle(document.body).fontFamily,style:getComputedStyle(document.querySelector('.birthday-hero h1')).fontStyle})`));
  await screenshot('redesign-home-desktop.png');
  await navigate('/admin');
  if(!await run(`!!document.querySelector('.admin-sidebar')`)) {
    await screenshot('redesign-login.png');
    if(!process.env.GKN_REVIEW_PASSWORD)throw Error('GKN_REVIEW_PASSWORD must be provided for the local review');
    await run(`document.querySelector('input[name=password]').value=${JSON.stringify(process.env.GKN_REVIEW_PASSWORD)};document.querySelector('.admin-login form').requestSubmit();`);
    await pause(1500);
  }
  check(await run(`!!document.querySelector('.admin-sidebar')`),'admin login and sidebar');
  check(await run(`document.querySelectorAll('.stat-card').length===4`),'four dashboard summary cards');
  check(await run('document.documentElement.scrollWidth<=innerWidth'),'admin desktop no overflow');
  await screenshot('redesign-admin-desktop.png');
  await navigate('/admin?section=members');
  await run(`document.querySelector('[data-dialog-open="add-member"]').click()`);
  check(await run(`document.querySelector('#add-member').open&&document.activeElement.closest('dialog')?.id==='add-member'`),'add member opens accessible dialog');
  await run(`document.querySelector('#add-member [data-dialog-close]').click()`);
  check(await run(`!document.querySelector('#add-member').open`),'dialog cancel closes');
  if(await run(`!!document.querySelector('[data-dialog-open^="edit-"]')`)){
    await run(`document.querySelector('[data-dialog-open^="edit-"]').click()`);
    check(await run(`!!document.querySelector('dialog[open] input[name=email]')`),'edit dialog includes recipient email');
    await run(`document.querySelector('dialog[open] [data-dialog-close]').click()`);
  }
  await navigate('/admin?section=members&q=NoSuchPerson999999');
  check(await run(`document.querySelector('.admin-empty').textContent.includes('Không tìm thấy')`),'member search applies on server');
  await navigate('/admin?section=gifts');
  check(await run(`document.querySelector('.admin-page-heading h1').textContent==='Kết quả quà tặng'`),'gift management section');
  await navigate('/admin/email');
  check(await run(`!!document.querySelector('input[name=app_password]')&&!!document.querySelector('.admin-sidebar')`),'Gmail settings shares admin navigation');
  await send('Emulation.setDeviceMetricsOverride',{width:390,height:844,deviceScaleFactor:1,mobile:true});
  await navigate('/admin?section=members');
  check(await run('document.documentElement.scrollWidth<=innerWidth'),'admin mobile no overflow');
  check(await run(`[...document.querySelectorAll('.admin-table .table-action')].every(button=>{const r=button.getBoundingClientRect();return r.left>=0&&r.right<=innerWidth})`),'mobile edit and delete actions visible without horizontal scrolling');
  await run(`document.querySelector('.admin-menu-toggle').click()`);
  check(await run(`document.body.classList.contains('admin-menu-open')&&document.querySelector('.admin-menu-toggle').getAttribute('aria-expanded')==='true'`),'mobile sidebar opens');
  await run(`document.querySelector('.admin-sidebar-backdrop').click()`);
  await screenshot('redesign-admin-mobile.png');
  await navigate('/');
  check(await run('document.documentElement.scrollWidth<=innerWidth'),'public mobile no overflow');
  await screenshot('redesign-home-mobile.png');
} finally { ws.close(); }
