(() => {
  const form=document.querySelector('#gift-draw-form');
  if(!form)return;
  const person=form.querySelector('[name=event]'),code=form.querySelector('[name=code]'),send=form.querySelector('[data-send-gift-code]'),spin=form.querySelector('[data-spin-gift]'),status=form.querySelector('[data-gift-status]'),result=form.querySelector('[data-gift-result]'),wheel=document.querySelector('[data-gift-wheel]');
  let busy=false,rotation=0,cooldownUntil=0,cooldownTimer;
  function buttons(){
    const remaining=Math.max(0,Math.ceil((cooldownUntil-Date.now())/1000));
    send.disabled=busy||remaining>0;
    send.textContent=remaining?'Gửi lại mã sau '+remaining+' giây':'Gửi mã bí mật qua email';
    spin.disabled=busy;person.disabled=busy;code.disabled=busy;
  }
  async function request(action,payload){
    const response=await fetch(form.dataset.codeUrl+'/'+encodeURIComponent(person.value)+'/gift/'+action,{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':form.dataset.csrf},body:JSON.stringify(payload)});
    const data=await response.json().catch(()=>({}));
    if(!response.ok)throw Error(Object.values(data.errors||{}).flat()[0]||data.message||(response.status===429?'Bạn thao tác quá nhanh. Vui lòng đợi một phút rồi thử lại.':'Chưa thực hiện được. Vui lòng tải lại trang và thử lại.'));
    return data;
  }
  send.addEventListener('click',async()=>{
    if(busy||Date.now()<cooldownUntil)return;
    busy=true;buttons();status.textContent='Đang gửi mã qua email…';
    try{const data=await request('code',{});status.textContent=data.message;cooldownUntil=Date.now()+60000;clearInterval(cooldownTimer);cooldownTimer=setInterval(()=>{buttons();if(Date.now()>=cooldownUntil)clearInterval(cooldownTimer);},1000);}
    catch(error){status.textContent=error.message;}
    finally{busy=false;buttons();}
  });
  form.addEventListener('submit',async event=>{
    event.preventDefault();if(busy||!form.reportValidity())return;
    const enteredCode=code.value;
    busy=true;buttons();status.textContent='Đang xác thực mã…';result.hidden=true;
    try{
      const data=await request('draw',{code:enteredCode});
      const prizes=['Gậy đấm lưng','Móc khóa','Bộ bình chiết du lịch'];
      const index=prizes.indexOf(data.prize);
      if(index<0)throw Error('Không đọc được kết quả. Vui lòng tải lại trang và nhập lại mã để xem quà đã lưu.');
      const duration=matchMedia('(prefers-reduced-motion: reduce)').matches||data.already_drawn?0:3600;
      status.textContent=data.already_drawn?'Bạn đã quay rồi, đang hiển thị lại quà đã lưu.':'Đang quay quà…';
      // The server has already saved the prize. Animation only illustrates that result.
      const target=(360-(index*120+60))%360;
      rotation+=1800+((target-rotation%360+360)%360);
      wheel.style.transitionDuration=duration+'ms';wheel.style.transform='rotate('+rotation+'deg)';
      await new Promise(resolve=>setTimeout(resolve,duration));
      result.textContent='🎉 Quà của bạn: '+data.prize;result.hidden=false;status.textContent=data.message;
      if(!data.already_drawn)document.dispatchEvent(new Event('party:fireworks'));
    }catch(error){status.textContent=error.message;}
    finally{busy=false;buttons();}
  });
  person.addEventListener('change',()=>{code.value='';result.hidden=true;status.textContent='';cooldownUntil=0;buttons();});
})();
