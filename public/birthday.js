(() => {
  document.querySelector('.card-share')?.addEventListener('click', async (event) => {
    const button=event.currentTarget;
    try { await navigator.clipboard.writeText(location.href); button.textContent='Đã sao chép liên kết'; }
    catch { prompt('Sao chép liên kết thiệp:', location.href); }
  });
  document.addEventListener('visibilitychange', () => {
    if (!document.hidden && Date.now() >= Number(document.body.dataset.midnight)) location.reload();
  });
  // Reload at Vietnamese midnight, including a tab left open overnight.
  if (!location.pathname.startsWith('/admin') && !location.search.includes('admin')) setTimeout(() => location.reload(), Math.max(1000, Number(document.body.dataset.midnight)-Date.now()+1000));
  const templates = {
    joy: 'Chúc mừng sinh nhật! Chúc bạn một tuổi mới ngập tràn niềm vui, tiếng cười và những bất ngờ dễ thương! 🎉',
    success: 'Chúc tuổi mới rực rỡ, nhiều sức khỏe và vững bước trên hành trình chinh phục những ước mơ! 🌟',
    peace: 'Chúc bạn một sinh nhật ấm áp, một tuổi mới bình an, hạnh phúc và luôn được yêu thương! 🌷',
    team: 'Thật vui khi được đồng hành cùng bạn. Chúc bạn sinh nhật thật nhiều niềm vui, công việc thuận lợi và luôn giữ nụ cười rạng rỡ! 💙'
  };
  const input = document.querySelector('#msg');
  if (input) {
    const old = input.closest('form').querySelector('.inline');
    if (old) {
      const presets=document.createElement('div'); presets.className='wish-presets';
      for (const [key,label] of Object.entries({joy:'🎉 Niềm vui',success:'🌟 Thành công',peace:'🌷 Bình an',team:'💙 Đồng nghiệp'})) {
        const button=document.createElement('button'); button.type='button'; button.textContent=label;
        button.addEventListener('click',()=>{input.value=templates[key]; input.dispatchEvent(new Event('input')); input.focus();}); presets.append(button);
      }
      old.querySelector('[type="button"]')?.remove(); old.before(presets);
      const hint=document.createElement('p'); hint.className='form-hint'; hint.textContent='Gửi là hiện ngay · Mọi người đều có thể đọc lời chúc của bạn.'; old.after(hint);
      const counter=document.createElement('small'); counter.setAttribute('aria-live','polite'); old.prepend(counter);
      const update=()=>counter.textContent=`${input.value.length} / 1000 ký tự`; input.addEventListener('input',update); update();
    }
  }
})();
