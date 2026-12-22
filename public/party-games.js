(() => {
  if(!document.body.classList.contains('reference-page'))return;
  const dialog=document.createElement('dialog');dialog.className='party-dialog';dialog.setAttribute('aria-labelledby','party-dialog-title');
  dialog.innerHTML='<div class="party-dialog-top"><span>✦ MỘT CHÚT NIỀM VUI ✦</span><button type="button" data-party-close aria-label="Đóng trò chơi">✕</button></div><h2 id="party-dialog-title"></h2><div class="party-dialog-body"></div><p class="party-game-status" role="status" aria-live="polite"></p><div class="party-dialog-bottom"><button type="button" data-party-replay>Chơi lại ↻</button><button type="button" data-party-close>Giữ lại niềm vui ♥</button></div>';
  document.body.append(dialog);
  const body=dialog.querySelector('.party-dialog-body'),title=dialog.querySelector('h2'),status=dialog.querySelector('.party-game-status'),replay=dialog.querySelector('[data-party-replay]');
  let current='',timer=null,previousFocus=null,openedCards=new Set(),round=0;
  const rewards=[['🌷','Một bó hoa yêu thương','Gửi một lời cảm ơn đến đồng nghiệp đã giúp bạn hôm nay.'],['☕','Hẹn một ly cà phê','Rủ một đồng nghiệp cùng nghỉ giải lao và kể một chuyện vui.'],['🌟','Ngôi sao của hôm nay','Kể một điều bạn tự hào nhất trong tuổi vừa qua.'],['📸','Một tấm ảnh kỷ niệm','Rủ mọi người chụp một tấm ảnh cùng nụ cười thật tươi.'],['💌','Lá thư may mắn','Viết một lời chúc thật riêng dành cho nhân vật chính.'],['🎵','Một giai điệu dành riêng','Chọn bản nhạc yêu thích và cùng ngân nga Happy Birthday!']];
  function fireworks(){document.dispatchEvent(new Event('party:fireworks'));}
  function save(text){try{localStorage.setItem('birthday-party-memory',JSON.stringify({date:new Date().toLocaleDateString('vi-VN'),text}));}catch{}const node=document.querySelector('[data-party-saved]');if(node)node.textContent='Kỷ niệm vừa lưu trên máy này: '+text;}
  try{const saved=JSON.parse(localStorage.getItem('birthday-party-memory'));if(saved)document.querySelector('[data-party-saved]').textContent='Kỷ niệm '+saved.date+': '+saved.text;}catch{}
  function clean(){clearTimeout(timer);timer=null;round++;}
  function reset(){clean();body.replaceChildren();status.textContent='';replay.hidden=false;}
  function open(game){previousFocus=document.activeElement;current=game;render(game);if(!dialog.open)dialog.showModal();}
  function render(game){reset();if(game==='gifts')gifts();if(game==='memory')memory();if(game==='candles')candles();}
  function gifts(){
    title.textContent='Chọn một hộp quà bí mật';
    const intro=document.createElement('p');intro.textContent='Chạm vào một hộp quà. Một điều dễ thương đang chờ bạn!';body.append(intro);
    const grid=document.createElement('div');grid.className='mystery-gifts';body.append(grid);
    const shuffled=shuffle(rewards);let picked=false;
    for(let i=0;i<6;i++){const b=document.createElement('button');b.type='button';b.className='mystery-gift';b.innerHTML='<span>🎁</span><small>Hộp quà '+(i+1)+'</small>';b.setAttribute('aria-label','Mở hộp quà '+(i+1));grid.append(b);b.addEventListener('click',()=>{if(picked)return;picked=true;for(const item of grid.children)item.disabled=true;b.classList.add('is-unwrapped');b.querySelector('span').textContent=shuffled[i][0];const result=document.createElement('div');result.className='gift-reveal';const h=document.createElement('h3');h.textContent=shuffled[i][0]+' '+shuffled[i][1];const p=document.createElement('p');p.textContent=shuffled[i][2];result.append(h,p);body.append(result);status.textContent='Mở thêm một vòng để khám phá món quà khác nhé.';save(shuffled[i][1]);fireworks();});}
  }
  function shuffle(items){const a=[...items];for(let i=a.length-1;i>0;i--){const j=Math.floor(Math.random()*(i+1));[a[i],a[j]]=[a[j],a[i]];}return a;}
  function memory(){
    title.textContent='Ghép đôi kỷ niệm';const intro=document.createElement('p');intro.textContent='Lật hai ô để tìm hình giống nhau. Hoàn thành 6 cặp để nhận lời chúc đặc biệt.';body.append(intro);
    const grid=document.createElement('div');grid.className='memory-game';body.append(grid);let first=null,locked=false,pairs=0,moves=0;const thisRound=round;
    const progress=()=>{status.textContent=pairs+'/6 cặp · '+moves+' lượt';};progress();
    for(const symbol of shuffle(['🎂','🎁','💐','🎈','💌','🌟'].flatMap(x=>[x,x]))){const b=document.createElement('button');b.type='button';b.dataset.symbol=symbol;b.textContent='?';b.setAttribute('aria-label','Lật ô bí mật');grid.append(b);b.addEventListener('click',()=>{if(locked||b.disabled||b===first?.button)return;b.textContent=symbol;b.classList.add('is-revealed');b.setAttribute('aria-label',symbol);if(!first){first={button:b,symbol};return;}if(b===first.button)return;moves++;if(first.symbol===symbol){b.disabled=true;first.button.disabled=true;b.classList.add('is-matched');first.button.classList.add('is-matched');first=null;pairs++;progress();if(pairs===6){status.textContent='Tuyệt vời! Bạn tìm đủ 6 cặp sau '+moves+' lượt. Chúc những điều tốt đẹp luôn tìm thấy nhau, như bạn và đại gia đình Phân hiệu!';save('Hoàn thành ghép đôi trong '+moves+' lượt');fireworks();}}else{locked=true;const previous=first.button;first=null;progress();timer=setTimeout(()=>{if(round!==thisRound)return;for(const item of [previous,b]){item.textContent='?';item.classList.remove('is-revealed');item.setAttribute('aria-label','Lật ô bí mật');}locked=false;},850);}});}
  }
  function candles(){
    title.textContent='Nhắm mắt và ước một điều';const intro=document.createElement('p');intro.textContent='Giữ một điều ước trong lòng, rồi chạm để tắt từng ngọn nến.';body.append(intro);
    const cake=document.createElement('div');cake.className='wish-cake';const candles=document.createElement('div');candles.className='wish-candles';cake.append(candles);const base=document.createElement('div');base.className='wish-cake-base';base.textContent='Happy Birthday';cake.append(base);body.append(cake);let count=0;
    for(let i=0;i<3;i++){const b=document.createElement('button');b.type='button';b.innerHTML='<span>🔥</span><i></i>';b.setAttribute('aria-label','Tắt ngọn nến '+(i+1));candles.append(b);b.addEventListener('click',()=>{b.disabled=true;b.classList.add('is-out');b.setAttribute('aria-label','Ngọn nến đã tắt');count++;status.textContent='Đã tắt '+count+'/3 ngọn nến';if(count===3){status.textContent='✨ Điều ước đã được gửi tới những vì sao. Mong tuổi mới của bạn luôn có sức khỏe, yêu thương và những cuộc gặp thật đẹp!';save('Đã gửi một điều ước sinh nhật tới những vì sao');fireworks();}});}
  }
  function surprise(card){
    clean();current='surprise';body.replaceChildren();status.textContent='';replay.hidden=true;previousFocus=document.activeElement;
    title.textContent='Hôm nay, bạn là nhân vật chính!';const icon=document.createElement('div');icon.className='surprise-icon';icon.textContent='🎉';const name=document.createElement('h3');name.textContent=card.querySelector('.back-title h2')?.textContent||'Chúc mừng sinh nhật';const p=document.createElement('p');p.textContent='Một tuổi mới, ngàn điều tốt đẹp. Đồng nghiệp đã gửi những lời yêu thương dành riêng cho bạn.';const action=document.createElement('button');action.type='button';action.className='surprise-continue';action.textContent='💌 Đọc những lời chúc của tôi';action.addEventListener('click',()=>dialog.close());body.append(icon,name,p,action);dialog.showModal();fireworks();
  }
  document.querySelectorAll('[data-party-game]').forEach(b=>b.addEventListener('click',()=>open(b.dataset.partyGame)));
  document.querySelectorAll('[data-open-gift]').forEach(b=>{const fresh=b.cloneNode(true);b.replaceWith(fresh);fresh.addEventListener('click',()=>open('gifts'));});
  document.querySelector('.gift-box')?.addEventListener('click',()=>open('gifts'));
  const box=document.querySelector('.gift-box');if(box){box.removeAttribute('aria-hidden');box.setAttribute('role','button');box.tabIndex=0;box.setAttribute('aria-label','Chơi mở hộp quà bí mật');box.addEventListener('keydown',e=>{if(e.key==='Enter'||e.key===' '){e.preventDefault();open('gifts');}});}
  document.querySelector('[data-rain-toggle]')?.addEventListener('change',e=>document.dispatchEvent(new CustomEvent('party:rain',{detail:e.target.checked})));
  dialog.querySelectorAll('[data-party-close]').forEach(b=>b.addEventListener('click',()=>dialog.close()));
  dialog.addEventListener('click',e=>{if(e.target===dialog){const r=dialog.getBoundingClientRect();if(e.clientX<r.left||e.clientX>r.right||e.clientY<r.top||e.clientY>r.bottom)dialog.close();}});
  dialog.addEventListener('close',()=>{clean();previousFocus?.focus({preventScroll:true});});replay.addEventListener('click',()=>render(current));
  document.addEventListener('card:opened',()=>{const card=document.querySelector('.is-flipped');if(!card||openedCards.has(card.dataset.event))return;openedCards.add(card.dataset.event);const thisRound=round;timer=setTimeout(()=>{if(round===thisRound&&!dialog.open&&card.classList.contains('is-flipped'))surprise(card);},850);});
  document.addEventListener('party:notice',e=>{const node=document.querySelector('[data-party-saved]');if(node)node.textContent=e.detail;});
})();
