(() => {
  const reduced=matchMedia('(prefers-reduced-motion: reduce)');
  const grid=document.querySelector('.greeting-grid');
  const tools=document.querySelector('[data-selected-tools]');
  let selected=null,returnFocus=null;
  function select(card,open,push=true) {
    if(!grid||!grid.contains(card))return;
    selected=card;returnFocus=open;
    for(const sibling of grid.children)sibling.hidden=sibling!==card;
    grid.classList.add('is-focused');card.classList.add('is-selected');document.body.classList.add('single-card-mode');
    if(tools){tools.hidden=false;tools.querySelector('[data-selected-name]').textContent=card.querySelector('.back-title h2').textContent;}
    if(push)history.pushState({birthdayCard:card.dataset.event},'',open.href);
    window.scrollTo({top:0,behavior:reduced.matches?'instant':'smooth'});
  }
  function restore() {
    if(!selected)return;
    selected.dispatchEvent(new Event('card:reset'));
    selected.classList.remove('is-selected');
    for(const sibling of grid.children)sibling.hidden=false;
    grid.classList.remove('is-focused');document.body.classList.remove('single-card-mode');if(tools)tools.hidden=true;
    selected=null;returnFocus?.focus({preventScroll:true});
  }
  document.querySelector('[data-return-cards]')?.addEventListener('click',()=>{history.back();});
  addEventListener('popstate',()=>{
    const id=history.state?.birthdayCard;
    if(!id){restore();return;}
    const card=[...document.querySelectorAll('.flip-card')].find(item=>item.dataset.event===id);
    if(card&&card!==selected){restore();card.dispatchEvent(new Event('card:resume'));}
  });
  document.querySelectorAll('[data-personal-heart]').forEach(button=>button.addEventListener('click',()=>{
    const card=selected||document.querySelector('.flip-detail');if(!card)return;
    for(let i=0;i<9;i++){const heart=document.createElement('span');heart.className='personal-heart-burst';heart.textContent='♡';heart.setAttribute('aria-hidden','true');heart.style.setProperty('--heart-x',`${(Math.random()-.5)*260}px`);heart.style.setProperty('--heart-delay',`${i*.06}s`);card.append(heart);setTimeout(()=>heart.remove(),2000);}
  }));
  document.querySelectorAll('.flip-card').forEach(card=>{
    const front=card.querySelector('.card-front'),back=card.querySelector('.card-back');
    const open=card.querySelector('[data-open-card]'),close=card.querySelector('[data-close-card]');
    let focusTimer, openingTimer;
    function flip(show) {
      clearTimeout(focusTimer);
      card.classList.toggle('is-flipped',show);
      open.setAttribute('aria-expanded',String(show));
      front.inert=show;back.inert=!show;
      front.setAttribute('aria-hidden',String(show));back.setAttribute('aria-hidden',String(!show));
      if(show) document.dispatchEvent(new Event('card:opened'));
      focusTimer=setTimeout(()=>{(show?close:open).focus({preventScroll:true});},reduced.matches?0:700);
    }
    function reveal() {
      if(card.classList.contains('is-opening')||card.classList.contains('is-flipped'))return;
      if(!selected)select(card,open);
      card.classList.add('is-opening');
      openingTimer=setTimeout(()=>{flip(true);setTimeout(()=>card.classList.remove('is-opening'),950);},reduced.matches?0:650);
    }
    open.addEventListener('click',event=>{event.preventDefault();reveal();});
    close.addEventListener('click',()=>flip(false));
    card.addEventListener('card:reset',()=>{clearTimeout(openingTimer);clearTimeout(focusTimer);card.classList.remove('is-opening');flip(false);});
    card.addEventListener('card:resume',()=>{select(card,open,false);reveal();});
    front.querySelector('.toon-scene')?.addEventListener('click',reveal);
    card.addEventListener('keydown',event=>{if(event.key==='Escape'&&card.classList.contains('is-flipped')){event.preventDefault();flip(false);}});
    if(card.classList.contains('flip-detail')&&new URLSearchParams(location.search).has('open'))setTimeout(reveal,150);
  });
})();
