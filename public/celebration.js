(() => {
  const canvas=document.querySelector('#celebration'),ctx=canvas?.getContext('2d');
  if(!ctx)return;
  canvas.style.cssText='position:fixed;inset:0;width:100%;height:100%;pointer-events:none;z-index:9999';
  const reduced=matchMedia('(prefers-reduced-motion: reduce)');
  const colors=['#ff375f','#ffbb23','#00c9a7','#258bff','#bd69ff','#ff71c6','#fff5aa'];
  let sparks=[],frame=null,last=0,elapsed=0,rain=document.body.dataset.celebrating==='1',launches=[],cardFocused=false;
  function resize(){const dpr=Math.min(devicePixelRatio||1,2);canvas.width=innerWidth*dpr;canvas.height=innerHeight*dpr;ctx.setTransform(dpr,0,0,dpr,0,0);}
  resize();addEventListener('resize',resize);
  function explode(x,y){
    const count=innerWidth<600?75:120,color=colors[Math.floor(Math.random()*colors.length)];
    for(let i=0;i<count;i++){const angle=Math.PI*2*i/count,speed=65+Math.random()*220;sparks.push({x,y,vx:Math.cos(angle)*speed,vy:Math.sin(angle)*speed,life:1.3+Math.random(),max:2.3,color:Math.random()>.45?color:colors[i%colors.length],size:1.4+Math.random()*2,kind:'spark'});}
  }
  function start(){if(frame||document.hidden||reduced.matches||cardFocused)return;last=0;frame=requestAnimationFrame(draw);}
  function fire(){
    if(cardFocused)return;
    if(reduced.matches){document.dispatchEvent(new CustomEvent('party:notice',{detail:'🎆 Chúc mừng sinh nhật! Ngàn niềm vui rực rỡ dành cho bạn.'}));return;}
    for(let i=0;i<7;i++)launches.push({at:elapsed+i*.25,x:innerWidth*(.15+Math.random()*.7),y:innerHeight*(.12+Math.random()*.4)});
    launches=launches.slice(-21);start();
  }
  function welcome(){
    if(!rain||reduced.matches)return;
    // Fill the first screen immediately, then keep the welcome bursting for six seconds.
    for(let i=0;i<(innerWidth<600?40:70);i++)sparks.push({x:Math.random()*innerWidth,y:Math.random()*innerHeight,vx:Math.random()*26-13,vy:30+Math.random()*26,life:innerHeight/30+2,color:colors[i%colors.length],size:7+Math.random()*6,angle:Math.random()*6,kind:'rain'});
    for(let i=0;i<24;i++)launches.push({at:elapsed+i*.24,x:innerWidth*(.06+Math.random()*.88),y:innerHeight*(.08+Math.random()*.65)});
    start();
  }
  function draw(time){
    frame=null;if(document.hidden||reduced.matches||cardFocused)return;
    const dt=last?Math.min((time-last)/1000,.04):.016;last=time;elapsed+=dt;ctx.clearRect(0,0,innerWidth,innerHeight);
    launches=launches.filter(item=>{if(item.at<=elapsed){explode(item.x,item.y);return false;}return true;});
    if(rain&&sparks.filter(p=>p.kind==='rain').length<(innerWidth<600?40:70)&&Math.random()<.45){sparks.push({x:Math.random()*innerWidth,y:-16,vx:Math.random()*26-13,vy:30+Math.random()*26,life:innerHeight/30+2,max:99,color:colors[Math.floor(Math.random()*colors.length)],size:7+Math.random()*6,angle:Math.random()*6,kind:'rain'});}
    for(const p of sparks){p.life-=dt;p.x+=p.vx*dt;p.y+=p.vy*dt;if(p.kind==='spark'){p.vy+=65*dt;p.vx*=.99;ctx.globalAlpha=Math.max(0,Math.min(1,p.life/.7));ctx.fillStyle=p.color;ctx.beginPath();ctx.arc(p.x,p.y,p.size,0,Math.PI*2);ctx.fill();}else{p.angle+=dt;ctx.save();ctx.globalAlpha=.72;ctx.translate(p.x,p.y);ctx.rotate(p.angle);ctx.fillStyle=p.color;ctx.fillRect(-p.size/2,0,p.size,p.size*.6);ctx.restore();}}
    ctx.globalAlpha=1;sparks=sparks.filter(p=>p.life>0&&p.y<innerHeight+20).slice(-1500);
    if(rain||sparks.length||launches.length)frame=requestAnimationFrame(draw);
  }
  // Replace the previous decorative confetti handler with real radial fireworks.
  const old=document.querySelector('#celebrate-button');
  if(old){const button=old.cloneNode(true);old.replaceWith(button);button.textContent='🎆 Tung niềm vui';button.addEventListener('click',fire);}
  window.BirthdayParty={fireworks:fire};
  document.addEventListener('party:fireworks',fire);
  document.addEventListener('party:rain',e=>{rain=!!e.detail;if(!rain)sparks=sparks.filter(p=>p.kind!=='rain');start();});
  document.addEventListener('card:focus',event=>{
    cardFocused=!!event.detail?.active;canvas.hidden=cardFocused;
    if(cardFocused){cancelAnimationFrame(frame);frame=null;last=0;sparks=[];launches=[];ctx.clearRect(0,0,innerWidth,innerHeight);}
    else start();
  });
  document.addEventListener('visibilitychange',()=>{if(document.hidden){cancelAnimationFrame(frame);frame=null;sparks=[];launches=[];}else start();});
  reduced.addEventListener('change',()=>{cancelAnimationFrame(frame);frame=null;sparks=[];launches=[];ctx.clearRect(0,0,innerWidth,innerHeight);start();});
  welcome();start();
})();
