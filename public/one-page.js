(() => {
  const dialog=document.querySelector('#card-unlock'), form=dialog?.querySelector('form');
  if(!form)return;
  let card, opener, busy=false;
  const status=form.querySelector('[data-unlock-status]'), send=form.querySelector('[data-card-code]');
  async function request(path,payload={}){
    // Laravel generates the card URL with the hosting subdirectory included.
    const endpoint=new URL(card.querySelector('[data-open-card]').href,location.href);
    endpoint.pathname=endpoint.pathname.replace(/\/$/,'')+path;
    endpoint.search='';endpoint.hash='';
    const response=await fetch(endpoint.href,{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/json',Accept:'application/json','X-CSRF-TOKEN':form.dataset.csrf},body:JSON.stringify(payload)});
    const fallback=response.status===419?'Phiên đã hết hạn. Vui lòng tải lại trang rồi thử lại.':response.status===404?'Không tìm thấy chức năng mở thiệp. Vui lòng tải lại trang hoặc kiểm tra bản cập nhật trên host.':response.status===429?'Bạn thao tác quá nhanh. Vui lòng đợi một phút rồi thử lại.':'Host chưa trả về phản hồi hợp lệ. Vui lòng thử lại sau hoặc kiểm tra nhật ký lỗi trên host.';
    let data;
    try{data=await response.json();}catch{throw Error(fallback);}
    if(!data||typeof data!=='object')throw Error(fallback);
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
      if(typeof data.url!=='string'||!data.url)throw Error('Host chưa trả về địa chỉ thiệp. Vui lòng tải lại trang và thử lại.');
      sessionStorage.setItem('birthday-opened', new URL(data.url).pathname);
      location.assign(data.url);
    }catch(error){status.textContent=error.message;}
    finally{busy=false;button.disabled=false;}
  };
  document.querySelector('[data-print-wishes]')?.addEventListener('click',()=>window.print());
  const id=decodeURIComponent(location.hash.slice(1));
  if(id.startsWith('card-'))document.querySelector(`[data-event="${CSS.escape(id.slice(5))}"] [data-open-card]`)?.click();
})();
