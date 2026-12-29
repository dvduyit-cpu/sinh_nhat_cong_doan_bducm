(() => {
  const dialog=document.querySelector('#card-unlock'), form=dialog?.querySelector('form');
  if(!form)return;
  let card, opener, busy=false;
  const status=form.querySelector('[data-unlock-status]'), send=form.querySelector('[data-card-code]');
  async function request(path,payload={}){
    const response=await fetch('/events/'+encodeURIComponent(card.dataset.event)+path,{method:'POST',headers:{'Content-Type':'application/json',Accept:'application/json','X-CSRF-TOKEN':form.dataset.csrf},body:JSON.stringify(payload)});
    const data=await response.json();
    if(!response.ok)throw Error(Object.values(data.errors||{}).flat()[0]||data.message||'Không thực hiện được. Vui lòng thử lại.');
    return data;
  }
  document.addEventListener('click',e=>{
    const trigger=e.target.closest('[data-open-card], .card-front .toon-scene');
    if(!trigger || e.ctrlKey || e.metaKey)return;
    const target=trigger.closest('.flip-card');if(!target || target.dataset.unlocked)return;
    e.preventDefault();e.stopImmediatePropagation();card=target;opener=trigger;
    form.reset();status.textContent='';send.disabled=false;
    form.querySelector('[data-unlock-name]').textContent=card.querySelector('.envelope-recipient strong').textContent;
    dialog.showModal();
  },true);
  form.querySelector('.unlock-close').onclick=()=>dialog.close();
  dialog.addEventListener('close',()=>opener?.focus());
  send.onclick=async()=>{
    if(busy)return;busy=true;send.disabled=true;status.textContent='Đang gửi mã…';
    try{status.textContent=(await request('/card/code')).message;}
    catch(error){status.textContent=error.message;}
    finally{busy=false;send.disabled=false;}
  };
  form.onsubmit=async e=>{
    e.preventDefault();if(busy)return;busy=true;const button=form.querySelector('[type=submit]');button.disabled=true;
    try{
      const code=form.elements.code.value, data=await request('/card/unlock',{code});
      sessionStorage.setItem('birthday-opened', new URL(data.url).pathname);
      location.assign(data.url);
    }catch(error){status.textContent=error.message;}
    finally{busy=false;button.disabled=false;}
  };
  document.querySelector('[data-print-wishes]')?.addEventListener('click',()=>window.print());
  const id=decodeURIComponent(location.hash.slice(1));
  if(id.startsWith('card-'))document.querySelector(`[data-event="${CSS.escape(id.slice(5))}"] [data-open-card]`)?.click();
})();
