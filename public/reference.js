(() => {
  if(!document.body.classList.contains('reference-page')) return;
  const youtubeButton=document.querySelector('[data-youtube-toggle]');
  const youtubePlayer=document.querySelector('[data-youtube-player]');
  const youtubeContainer=document.querySelector('#birthday-youtube');
  function stopYoutube(){
    if(!youtubePlayer)return;
    youtubePlayer.removeAttribute('src');youtubeContainer.hidden=true;
    youtubeButton.textContent='▶ Phát nhạc bạn chọn';youtubeButton.setAttribute('aria-expanded','false');
    document.querySelector('[data-youtube-status]').textContent='';
  }
  youtubeButton?.addEventListener('click',()=>{
    if(youtubePlayer.hasAttribute('src')){stopYoutube();return;}
    const remix=document.querySelector('.music-toggle');
    if(remix?.getAttribute('aria-pressed')==='true')remix.click();
    youtubeContainer.hidden=false;
    youtubePlayer.src='https://www.youtube-nocookie.com/embed/jfK9_teTx5I?autoplay=1&loop=1&playlist=jfK9_teTx5I&playsinline=1';
    youtubeButton.textContent='■ Dừng nhạc YouTube';youtubeButton.setAttribute('aria-expanded','true');
    document.querySelector('[data-youtube-status]').textContent='Nếu nhạc chưa phát, bấm ▶ trong video. Nếu video không cho nhúng, dùng liên kết YouTube bên dưới.';
  });
  document.querySelector('.music-toggle')?.addEventListener('click',()=>{
    if(youtubePlayer?.hasAttribute('src'))stopYoutube();
  });
  const choices=[...document.querySelectorAll('[data-wish-text]')].map(el=>el.dataset.wishText);
  const form=document.querySelector('.wish-lounge form');
  document.querySelectorAll('[data-wish-text]').forEach(button=>button.addEventListener('click',()=>{
    if(!form)return;
    const input=form.querySelector('[name="message"]');input.value=button.dataset.wishText;input.dispatchEvent(new Event('input'));form.scrollIntoView({behavior:matchMedia('(prefers-reduced-motion: reduce)').matches?'instant':'smooth',block:'center'});input.focus({preventScroll:true});
  }));
  let wishIndex=0;
  document.querySelector('[data-cake-wish]')?.addEventListener('click',()=>{
    wishIndex=(wishIndex+1)%choices.length;
    document.querySelector('[data-floating-wish]').textContent=choices[wishIndex];
    document.querySelector('.cake-feedback').textContent=choices[wishIndex];
  });
  document.querySelector('[data-open-gift]')?.addEventListener('click',event=>{
    const result=document.querySelector('.gift-result');result.hidden=false;
    result.textContent='Một món quà tinh thần dành cho bạn: hôm nay, hãy dành thời gian cho điều khiến mình mỉm cười. Chúc bạn một tuổi mới thật rực rỡ! 💙';
    document.querySelector('.gift-box').textContent='💝';event.currentTarget.textContent='♥ Gửi bạn thật nhiều yêu thương';
    document.querySelector('#celebrate-button')?.click();
  });
  const recipient=form?.querySelector('select[name="event"]');
  const recipientName=()=>recipient?.selectedOptions[0]?.textContent||'Bạn thân mến';
  const updateName=()=>{const name=document.querySelector('[data-keepsake-name]');if(name)name.textContent='Dành tặng '+recipientName();};
  recipient?.addEventListener('change',updateName);updateName();
  document.querySelector('[data-download-wishes]')?.addEventListener('click',async()=>{
    await document.fonts.ready;
    const canvas=document.createElement('canvas');canvas.width=1200;canvas.height=1500;
    const ctx=canvas.getContext('2d');const gradient=ctx.createLinearGradient(0,0,1200,1500);gradient.addColorStop(0,'#edf4ff');gradient.addColorStop(.5,'#fffaf2');gradient.addColorStop(1,'#ffe9ef');ctx.fillStyle=gradient;ctx.fillRect(0,0,1200,1500);
    ctx.strokeStyle='#d7b35d';ctx.lineWidth=5;ctx.beginPath();ctx.roundRect(55,55,1090,1390,45);ctx.stroke();
    const wrap=(text,x,y,max,line)=>{let current='';for(const word of text.split(' ')){const next=current?current+' '+word:word;if(ctx.measureText(next).width>max&&current){ctx.fillText(current,x,y);y+=line;current=word;}else current=next;}if(current)ctx.fillText(current,x,y);return y+line;};
    ctx.textAlign='center';ctx.fillStyle='#0756b3';ctx.font='bold 30px "Be Vietnam Pro"';ctx.fillText('CÔNG ĐOÀN PHÂN HIỆU',600,160);ctx.font='italic 68px "Noto Serif"';ctx.fillText('Chúc mừng sinh nhật',600,290);
    ctx.font='bold 38px "Be Vietnam Pro"';let y=wrap(recipientName(),600,405,930,56)+65;
    ctx.font='30px "Be Vietnam Pro"';for(const text of choices){ctx.fillStyle='#0756b3';y=wrap(text,600,y,870,52)+75;}
    ctx.font='italic 28px "Noto Serif"';ctx.fillText('Gắn kết đồng nghiệp · Lan tỏa niềm vui',600,1280);
    ctx.font='26px "Be Vietnam Pro"';ctx.fillText(document.querySelector('.hero-eyebrow').textContent.split('·').pop().trim(),600,1365);
    canvas.toBlob(blob=>{if(!blob)return;const url=URL.createObjectURL(blob);const link=document.createElement('a');link.href=url;link.download='khung-loi-chuc-sinh-nhat.png';link.click();setTimeout(()=>URL.revokeObjectURL(url),1000);},'image/png');
  });
})();
