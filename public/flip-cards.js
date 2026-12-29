(() => {
  const reduced=matchMedia('(prefers-reduced-motion: reduce)');
  const grid=document.querySelector('.greeting-grid');
  const tools=document.querySelector('[data-selected-tools]');
  let selected=null,returnFocus=null,returnScroll=0;
  const focusMode=active=>{
    document.body.classList.toggle('card-reading',active);
    document.dispatchEvent(new CustomEvent('card:focus',{detail:{active}}));
  };

  function select(card,open,push=true) {
    if(!grid?.contains(card)||selected===card)return;
    returnScroll=scrollY;selected=card;returnFocus=open;
    for(const sibling of grid.children)sibling.hidden=sibling!==card;
    grid.classList.add('is-focused');card.classList.add('is-selected');document.body.classList.add('single-card-mode');
    if(tools){tools.hidden=false;tools.querySelector('[data-selected-name]').textContent=card.querySelector('.back-title h2').textContent;}
    if(push)history.pushState({birthdayCard:card.dataset.event},'', '#card-'+card.dataset.event);
    focusMode(true);
    // Complete the layout once, before starting the compositor-only turn.
    const section=grid.closest('section');
    if(section){const top=section.getBoundingClientRect().top+scrollY-16;window.scrollTo({top:Math.max(0,top),behavior:'instant'});}
  }
  function restore() {
    if(!selected)return;
    selected.dispatchEvent(new Event('card:reset'));
    selected.classList.remove('is-selected');
    for(const sibling of grid.children)sibling.hidden=false;
    grid.classList.remove('is-focused');document.body.classList.remove('single-card-mode');if(tools)tools.hidden=true;
    selected=null;focusMode(false);
    window.scrollTo({top:returnScroll,behavior:'instant'});returnFocus?.focus({preventScroll:true});
  }
  document.querySelector('[data-return-cards]')?.addEventListener('click',()=>{if(history.state?.birthdayCard)history.back();else restore();});
  addEventListener('popstate',()=>{
    const id=history.state?.birthdayCard;
    if(!id){restore();return;}
    const card=[...document.querySelectorAll('.flip-card')].find(item=>item.dataset.event===id);
    if(card&&card!==selected){restore();card.dispatchEvent(new Event('card:resume'));}
  });
  document.querySelectorAll('[data-personal-heart]').forEach(button=>button.addEventListener('click',()=>{
    const card=selected||document.querySelector('.flip-detail');if(!card||reduced.matches)return;
    for(let i=0;i<6;i++){const heart=document.createElement('span');heart.className='personal-heart-burst';heart.textContent='♡';heart.setAttribute('aria-hidden','true');heart.style.setProperty('--heart-x',`${(Math.random()-.5)*200}px`);heart.style.setProperty('--heart-delay',`${i*.06}s`);card.append(heart);setTimeout(()=>heart.remove(),1800);}
  }));
  document.querySelectorAll('.flip-card').forEach(card=>{
    const front=card.querySelector('.card-front'),back=card.querySelector('.card-back'),inner=card.querySelector('.flip-card-inner');
    const open=card.querySelector('[data-open-card]'),close=card.querySelector('[data-close-card]');
    if(!front||!back||!inner||!open||!close)return;
    let showBack=false,timer=null,frame=null,nextFrame=null,pendingReveal=false;
    function cancel(){clearTimeout(timer);cancelAnimationFrame(frame);cancelAnimationFrame(nextFrame);pendingReveal=false;}
    function semantics(show){
      open.setAttribute('aria-expanded',String(show));front.inert=show;back.inert=!show;
      front.setAttribute('aria-hidden',String(show));back.setAttribute('aria-hidden',String(!show));
    }
    function settled(){
      clearTimeout(timer);card.classList.remove('is-turning');
      (showBack?close:open).focus({preventScroll:true});
      document.dispatchEvent(new CustomEvent(showBack?'card:opened':'card:closed',{detail:{card}}));
    }
    function flip(show,instant=false){
      cancel();showBack=show;
      if(instant){card.classList.remove('is-turning','is-flipped','is-opening');semantics(false);return;}
      card.classList.toggle('is-turning',!reduced.matches);
      card.classList.toggle('is-flipped',show);semantics(show);
      if(!grid?.contains(card))focusMode(show);
      if(reduced.matches)settled();else timer=setTimeout(settled,500);
    }
    inner.addEventListener('transitionend',event=>{if(event.target===inner&&event.propertyName==='transform'&&card.classList.contains('is-turning'))settled();});
    function reveal(push=true){
      if(showBack||pendingReveal)return;
      select(card,open,push);pendingReveal=true;
      // Two frames commit the expanded size before rotating, without the old 650 ms wait.
      frame=requestAnimationFrame(()=>{nextFrame=requestAnimationFrame(()=>flip(true));});
    }
    card.addEventListener('card:unlock',()=>{reveal();});
    open.addEventListener('click',event=>{if(event.metaKey||event.ctrlKey||event.shiftKey||event.altKey)return;event.preventDefault();reveal();});
    close.addEventListener('click',()=>flip(false));
    card.addEventListener('card:reset',()=>flip(false,true));
    card.addEventListener('card:resume',()=>reveal(false));
    front.querySelector('.toon-scene')?.addEventListener('click',()=>reveal());
    card.addEventListener('keydown',event=>{if(event.key==='Escape'&&(showBack||pendingReveal)){event.preventDefault();flip(false);}});
    if(card.classList.contains('flip-detail')&&new URLSearchParams(location.search).has('open'))reveal();
  });
})();
