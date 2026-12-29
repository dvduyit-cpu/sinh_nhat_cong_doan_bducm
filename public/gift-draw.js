(() => {
  const form=document.querySelector('#gift-draw-form');
  if(!form)return;
  const person=form.querySelector('[name=event]'),code=form.querySelector('[name=code]'),send=form.querySelector('[data-send-gift-code]'),spin=form.querySelector('[data-spin-gift]'),status=form.querySelector('[data-gift-status]'),result=form.querySelector('[data-gift-result]'),wheel=document.querySelector('[data-gift-wheel]');
  const scene=document.querySelector('[data-wheel-scene]');
  let busy=false,spinning=false,completed=false,rotation=0,cooldownUntil=0,cooldownTimer;
  function feedback(message,tone='info'){status.textContent=message;status.dataset.tone=tone;}
  function buttons(){
    const remaining=Math.max(0,Math.ceil((cooldownUntil-Date.now())/1000));
    send.disabled=busy||remaining>0||completed;
    send.textContent=remaining?'Gửi lại mã sau '+remaining+' giây':'Gửi mã bí mật qua email';
    spin.disabled=busy||completed;person.disabled=busy;code.disabled=busy||completed;
    spin.textContent=completed?'✓ Bạn đã nhận quà sinh nhật':spinning?'✧ Đang quay…':busy?'Đang xử lý…':'✦ Quay ngay · Đón quà xinh';
    form.setAttribute('aria-busy',String(busy));
  }
  async function request(action,payload){
    const response=await fetch(form.dataset.codeUrl+'/'+encodeURIComponent(person.value)+'/gift/'+action,{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':form.dataset.csrf},body:JSON.stringify(payload)});
    const data=await response.json().catch(()=>({}));
    if(!response.ok)throw Error(Object.values(data.errors||{}).flat()[0]||data.message||(response.status===429?'Bạn thao tác quá nhanh. Vui lòng đợi một phút rồi thử lại.':'Chưa thực hiện được. Vui lòng tải lại trang và thử lại.'));
    return data;
  }
  send.addEventListener('click',async()=>{
    if(busy||Date.now()<cooldownUntil)return;
    busy=true;buttons();feedback('Đang gửi mã qua email…');
    try{const data=await request('code',{});feedback(data.message,'success');cooldownUntil=Date.now()+60000;clearInterval(cooldownTimer);cooldownTimer=setInterval(()=>{buttons();if(Date.now()>=cooldownUntil)clearInterval(cooldownTimer);},1000);code.focus();}
    catch(error){feedback(error.message,'error');}
    finally{busy=false;buttons();if(status.dataset.tone==='success')code.focus();}
  });
  form.addEventListener('submit',async event=>{
    event.preventDefault();if(busy||completed||!form.reportValidity())return;
    const enteredCode=code.value;
    busy=true;buttons();feedback('Đang xác thực mã…');result.hidden=true;
    try{
      const data=await request('draw',{code:enteredCode});
      const prizes=['Gậy đấm lưng','Móc khóa','Bộ bình chiết du lịch'];
      const index=prizes.indexOf(data.prize);
      if(index<0)throw Error('Không đọc được kết quả. Vui lòng tải lại trang và nhập lại mã để xem quà đã lưu.');
      const duration=matchMedia('(prefers-reduced-motion: reduce)').matches||data.already_drawn?0:4600;
      feedback(data.already_drawn?'Bạn đã quay rồi, đang hiển thị lại quà đã lưu.':'May mắn đang đến… Món quà nào sẽ thuộc về bạn?');
      scene?.classList.remove('is-winner');
      scene?.classList.toggle('is-spinning',duration>0);
      spinning=duration>0;
      spin.textContent=duration?'✧ Đang quay…':'Đang mở lại món quà…';
      // The server has already saved the prize. Animation only illustrates that result.
      const target=(360-(index*120+60))%360;
      rotation+=1800+((target-rotation%360+360)%360);
      wheel.style.setProperty('--spin-duration',duration+'ms');
      wheel.style.setProperty('--counter-rotation',-rotation+'deg');
      wheel.style.transform='rotate('+rotation+'deg)';
      await new Promise(resolve=>setTimeout(resolve,duration));
      scene?.classList.remove('is-spinning');scene?.classList.add('is-winner');
      const icon=document.createElement('span');icon.textContent=['🎀','🔑','🧴'][index];icon.setAttribute('aria-hidden','true');
      const caption=document.createElement('small');caption.textContent='MÓN QUÀ DÀNH RIÊNG CHO BẠN';
      const name=document.createElement('strong');name.textContent=data.prize;
      const note=document.createElement('p');note.textContent='Một món quà nhỏ, thật nhiều yêu thương. Chúc mừng sinh nhật!';
      result.replaceChildren(icon,caption,name,note);result.hidden=false;completed=true;feedback(data.message,'success');
      if(!data.already_drawn)document.dispatchEvent(new Event('party:fireworks'));
    }catch(error){feedback(error.message,'error');}
    finally{scene?.classList.remove('is-spinning');spinning=false;busy=false;buttons();}
  });
  person.addEventListener('change',()=>{code.value='';result.hidden=true;feedback('');cooldownUntil=0;completed=false;scene?.classList.remove('is-winner');buttons();});
})();
