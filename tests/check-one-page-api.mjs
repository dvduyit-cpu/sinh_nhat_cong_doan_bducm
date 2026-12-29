import assert from 'node:assert/strict';
import {readFileSync} from 'node:fs';
import vm from 'node:vm';

const script=readFileSync(new URL('../public/one-page.js',import.meta.url),'utf8');
function fixture(base,response){
  const status={textContent:''},send={},submit={},close={},name={},calls=[],redirects=[];
  const form={dataset:{csrf:'test-csrf'},elements:{code:{value:'123456'}},reset(){},querySelector(selector){return {'[data-unlock-status]':status,'[data-card-code]':send,'[type=submit]':submit,'.unlock-close':close,'[data-unlock-name]':name}[selector];}};
  const dialog={querySelector:()=>form,addEventListener(){},showModal(){},close(){}};
  const card={dataset:{event:'birthday-2026'},querySelector(selector){return selector==='[data-open-card]'?{href:base+'/events/birthday-2026?open=1#card'}:{textContent:'Sample recipient'};}};
  const trigger={closest:()=>card,focus(){}};
  const events={};
  const document={querySelector:selector=>selector==='#card-unlock'?dialog:null,addEventListener:(name,handler)=>{events[name]=handler;}};
  vm.runInNewContext(script,{document,URL,location:{href:base+'/',hash:'',assign:url=>redirects.push(url)},sessionStorage:{setItem(){}},fetch:async(url,options)=>{calls.push({url,options});return response;}});
  events.click({target:{closest:()=>trigger},preventDefault(){},stopImmediatePropagation(){}});
  return {send,submit,form,status,calls,redirects};
}

for(const base of ['https://example.test','http://103.124.95.145/~nhconvrx/public']){
  const f=fixture(base,new Response(JSON.stringify({message:'Email queued'}),{headers:{'Content-Type':'application/json'}}));
  await f.send.onclick();
  assert.equal(f.calls[0].url,base+'/events/birthday-2026/card/code');
  assert.equal(f.calls[0].options.credentials,'same-origin');
  assert.equal(f.calls[0].options.headers['X-CSRF-TOKEN'],'test-csrf');
  assert.equal(f.status.textContent,'Email queued');
}
for(const code of [200,404,419]){
  const f=fixture('http://example.test/subdir',new Response('<!DOCTYPE html><html>Hosting error</html>',{status:code,headers:{'Content-Type':'text/html'}}));
  await f.send.onclick();
  assert.ok(f.status.textContent.length>0);
  assert.ok(!f.status.textContent.includes('Unexpected token'));
  assert.ok(!f.status.textContent.includes('<!DOCTYPE'));
  assert.equal(f.send.disabled,false);
  if(code===419)assert.match(f.status.textContent,/Phiên/);
  if(code===404)assert.match(f.status.textContent,/Không tìm thấy/);
}
{
  const f=fixture('https://example.test/app',new Response(JSON.stringify({errors:{code:['Mã không đúng.']}}),{status:422}));
  await f.send.onclick();
  assert.equal(f.status.textContent,'Mã không đúng.');
}
{
  const url='https://example.test/app/events/birthday-2026';
  const f=fixture('https://example.test/app',new Response(JSON.stringify({url})));
  await f.form.onsubmit({preventDefault(){}});
  assert.equal(f.calls[0].url,url+'/card/unlock');
  assert.deepEqual(f.redirects,[url]);
}
{
  const f=fixture('https://example.test/app',new Response('{}'));
  await f.form.onsubmit({preventDefault(){}});
  assert.equal(f.redirects.length,0);
  assert.match(f.status.textContent,/địa chỉ thiệp/);
}
console.log('PASS API paths at domain root and hosting subdirectory, HTML errors, session expiry, validation and unlock redirects');
