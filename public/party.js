(() => {
  document.querySelectorAll('[data-recipient]').forEach(link => link.addEventListener('click', () => {
    const select=document.querySelector('select[name="event"]');
    if(select) select.value=link.dataset.recipient;
  }));
  for(const feed of document.querySelectorAll('[data-feed-url]')) {
    const scope=feed.closest('[data-feed-scope]')||feed.parentElement;
    const flip=feed.closest('.flip-card');
    let busy=false;
    async function refresh() {
      if(document.hidden||busy||(flip&&(!flip.classList.contains('is-flipped')||flip.classList.contains('is-turning')))) return;
      busy=true;
      try {
        const response=await fetch(feed.dataset.feedUrl,{headers:{Accept:'application/json'},cache:'no-store'});
        if(!response.ok) throw new Error('feed');
        const data=await response.json();
        const template=document.createElement('template'); template.innerHTML=data.html;
        const incoming=[...template.content.querySelectorAll('[data-wish-id]')];
        if(incoming.length) {
          feed.querySelector('.wish-empty')?.remove();
          const existing=new Map([...feed.querySelectorAll('[data-wish-id]')].map(node=>[node.dataset.wishId,node]));
          const wanted=new Set(incoming.map(node=>node.dataset.wishId));
          for(const [id,node] of existing) if(!wanted.has(id)) node.remove();
          let previous=null;
          for(const item of incoming) {
            let node=existing.get(item.dataset.wishId);
            if(!node) node=item;
            else if(node.innerHTML!==item.innerHTML) node.replaceChildren(...item.childNodes);
            const position=previous?previous.nextElementSibling:feed.firstElementChild;
            if(position!==node) feed.insertBefore(node,position);
            previous=node;
          }
        } else if(!feed.querySelector('.wish-empty')) feed.replaceChildren(template.content);
        const count=scope.querySelector('.wall-count,.card-wish-count'); if(count) count.textContent=data.count;
        const frontCount=flip?.querySelector('[data-front-wish-count]');if(frontCount)frontCount.textContent=data.count;
        scope.querySelector('.feed-status').textContent='';
      } catch { scope.querySelector('.feed-status').textContent='Đang kết nối lại để cập nhật lời chúc…'; }
      finally { busy=false; }
    }
    setInterval(refresh,12000);
    document.addEventListener('wishes:refresh',refresh);
    document.addEventListener('card:opened',refresh);
    document.addEventListener('visibilitychange',()=>{if(!document.hidden) refresh();});
  }

  document.querySelectorAll('.public-wish-form').forEach(form=>{
  form.addEventListener('submit',async(event)=>{
    event.preventDefault();
    const button=form.querySelector('[type="submit"]');
    if(button.disabled) return;
    let feedback=form.querySelector('.send-feedback');
    if(!feedback) { feedback=document.createElement('p'); feedback.className='send-feedback';feedback.setAttribute('role','status');form.append(feedback); }
    const label=button.textContent;button.disabled=true;button.textContent='Đang gửi…';feedback.textContent='';
    try {
      const response=await fetch(form.action,{method:'POST',body:new FormData(form),headers:{Accept:'application/json','X-Requested-With':'XMLHttpRequest'}});
      const data=await response.json().catch(()=>({}));
      if(!response.ok) {
        const message=response.status===419?'Phiên đã hết hạn. Vui lòng tải lại trang trước khi gửi.':Object.values(data.errors||{}).flat()[0]||data.message||'Chưa gửi được lời chúc. Bạn thử lại nhé.';
        throw new Error(message);
      }
      form.querySelector('[name="message"]').value='';form.querySelector('[name="message"]').dispatchEvent(new Event('input'));
      feedback.classList.remove('send-error');feedback.textContent=data.message;const card=form.closest('.flip-card');if(card){card.classList.add('is-loved');setTimeout(()=>card.classList.remove('is-loved'),2000);}document.dispatchEvent(new Event('wishes:refresh'));
    } catch(error) { feedback.classList.add('send-error');feedback.textContent=error.message==='Failed to fetch'?'Kết nối bị gián đoạn. Lời chúc vẫn được giữ để bạn thử lại.':error.message; }
    finally { button.disabled=false;button.textContent=label; }
  });

  });

  const button=document.querySelector('.music-toggle');
  if(!button) return;
  const next=document.createElement('button');next.type='button';next.className='music-next';next.textContent='⏭';next.title='Đổi giai điệu';next.setAttribute('aria-label',next.title);next.hidden=true;button.after(next);
  let audio, player, playing=false, busy=false;
  const playlist=document.createElement('select');playlist.className='music-playlist';playlist.setAttribute('aria-label','Chọn bản nhạc sinh nhật');
  for(const [index,name] of (window.BirthdayMusic?.tracks||[]).entries()){const option=document.createElement('option');option.value=index;option.textContent=name;playlist.append(option);}
  next.after(playlist);
  const volume=document.createElement('input');volume.type='range';volume.min='0';volume.max='100';volume.value=String(Math.min(100,Math.max(0,Number(document.body.dataset.musicVolume??27))));volume.className='music-volume';volume.setAttribute('aria-label','Âm lượng nhạc');playlist.after(volume);
  volume.addEventListener('input',()=>{if(player)player.master.gain.setTargetAtTime(Number(volume.value)/100*.48,audio.currentTime,.05);});
  playlist.addEventListener('change',()=>{if(player)player.select(Number(playlist.value));else button.click();});
  button.addEventListener('click',async()=>{
    if(busy)return;busy=true;
    try {
      if(playing) {
        playing=false;player.destroy();await audio.close();audio=null;player=null;
        button.textContent='♫ Bật nhạc sinh nhật';button.setAttribute('aria-pressed','false');next.hidden=true;
      } else {
        const Audio=window.AudioContext||window.webkitAudioContext;
        if(!Audio||!window.BirthdayMusic)throw new Error('unsupported');
        audio=new Audio();await audio.resume();
        const selectedTrack=Number(playlist.value);
        player=new window.BirthdayMusic(audio,(name,index)=>{button.title=name;next.title='Đổi giai điệu · '+name;playlist.value=String(index);});
        player.master.gain.value=Number(volume.value)/100*.48;
        player.step=selectedTrack*128;
        playing=true;player.start();button.textContent='❚❚ Tắt nhạc sinh nhật';button.setAttribute('aria-pressed','true');next.hidden=false;
      }
    } catch {
      playing=false;player?.destroy();if(audio&&audio.state!=='closed')await audio.close();
      button.textContent='Không bật được nhạc · Thử lại';button.setAttribute('aria-pressed','false');next.hidden=true;
    } finally {busy=false;}
  });
  next.addEventListener('click',()=>player?.next());
  document.addEventListener('visibilitychange',async()=>{
    if(!playing||!audio)return;
    try {
      if(document.hidden){player.pause();await audio.suspend();}
      else{await audio.resume();if(playing)player.start();}
    }catch{}
  });
})();
