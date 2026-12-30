(() => {
  const page = document.querySelector('[data-personal-page]');
  if (!page) return;
  async function post(url, form) {
    const response = await fetch(url, {method: 'POST', credentials: 'same-origin', headers: {Accept: 'application/json'}, body: new FormData(form)});
    const fallback = response.status === 419 ? 'Phiên đã hết hạn. Vui lòng tải lại trang.' : response.status === 404 ? 'Không tìm thấy chức năng này trên host. Vui lòng tải lại trang hoặc kiểm tra bản cập nhật.' : 'Host chưa trả về phản hồi hợp lệ. Vui lòng thử lại sau hoặc kiểm tra nhật ký lỗi trên host.';
    let data;
    try { data = await response.json(); } catch { throw Error(fallback); }
    if (!data || typeof data !== 'object') throw Error(fallback);
    if (!response.ok) throw Error(Object.values(data.errors || {}).flat()[0] || (response.status === 419 ? 'Phiên đã hết hạn. Vui lòng tải lại trang.' : data.message || 'Chưa thực hiện được. Vui lòng thử lại sau.'));
    return data;
  }
  const unlock = page.querySelector('[data-personal-unlock]');
  if (unlock) {
    const send = unlock.querySelector('[data-send-code]'), submit = unlock.querySelector('[type=submit]'), status = unlock.querySelector('[data-unlock-status]');
    let busy = false, cooldown = 0;
    send.addEventListener('click', async () => {
      if (busy || Date.now() < cooldown) return;
      busy = true; send.disabled = true; submit.disabled = true; status.textContent = 'Đang gửi mã đến email cá nhân…';
      try {
        status.textContent = (await post(unlock.dataset.sendUrl, unlock)).message;
        cooldown = Date.now() + 60000;
        const timer = setInterval(() => {
          const left = Math.max(0, Math.ceil((cooldown - Date.now()) / 1000));
          send.textContent = left ? `Gửi lại mã sau ${left} giây` : 'Gửi lại mã qua email';
          send.disabled = busy || left > 0;
          if (!left) clearInterval(timer);
        }, 1000);
        unlock.elements.code.focus();
      } catch (error) { status.textContent = error.message; }
      finally { busy = false; submit.disabled = false; send.disabled = Date.now() < cooldown; }
    });
    unlock.addEventListener('submit', async event => {
      event.preventDefault(); if (busy) return;
      busy = true; submit.disabled = true; send.disabled = true; status.textContent = 'Đang mở những điều yêu thương…';
      try {
        const data = await post(unlock.action, unlock);
        if (typeof data.url !== 'string' || !data.url) throw Error('Host chưa trả về địa chỉ thiệp. Vui lòng tải lại trang và thử lại.');
        sessionStorage.setItem('birthday-opened', new URL(data.url).pathname);
        location.assign(data.url);
      } catch (error) { status.textContent = error.message; }
      finally { busy = false; submit.disabled = false; send.disabled = Date.now() < cooldown; }
    });
  }
  const gift = page.querySelector('#personal-gift-form');
  const prizeIcons = {'Gậy đấm lưng': '🎀', 'Móc khóa': '🔑', 'Bộ bình chiết du lịch': '🧴'};
  const popup = page.querySelector('[data-gift-popup]');
  let fireworksFrame;
  function popupFireworks() {
    const canvas = popup.querySelector('[data-gift-fireworks]'), ctx = canvas.getContext('2d');
    if (!ctx || matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    cancelAnimationFrame(fireworksFrame);
    const width = popup.clientWidth, height = popup.clientHeight;
    const ratio = Math.min(devicePixelRatio || 1, 2);
    canvas.width = width * ratio; canvas.height = height * ratio; ctx.scale(ratio, ratio);
    const colors = ['#f4b942', '#ed527c', '#3888ee', '#8f69d3', '#38bba0'];
    const particles = [];
    for (let burst = 0; burst < 5; burst++) {
      const originX = width * (0.15 + Math.random() * 0.7), originY = height * (0.12 + Math.random() * 0.4);
      for (let i = 0; i < 32; i++) {
        const angle = i * Math.PI * 2 / 32, speed = 65 + Math.random() * 120;
        particles.push({x:originX,y:originY,vx:Math.cos(angle)*speed,vy:Math.sin(angle)*speed,color:colors[i%colors.length],delay:burst*0.22});
      }
    }
    const start = performance.now();
    function frame(now) {
      const elapsed = (now - start) / 1000;
      ctx.clearRect(0, 0, width, height);
      for (const particle of particles) {
        const t = elapsed - particle.delay;
        if (t < 0 || t > 1.5) continue;
        ctx.globalAlpha = Math.max(0, 1 - t / 1.5); ctx.fillStyle = particle.color;
        ctx.beginPath(); ctx.arc(particle.x + particle.vx*t, particle.y + particle.vy*t + 45*t*t, 2.5, 0, Math.PI*2); ctx.fill();
      }
      ctx.globalAlpha = 1;
      if (elapsed < 2.5 && popup.open) fireworksFrame = requestAnimationFrame(frame);
      else ctx.clearRect(0, 0, width, height);
    }
    fireworksFrame = requestAnimationFrame(frame);
  }
  function showGiftPopup(data) {
    if (!popup) return;
    popup.querySelector('[data-popup-icon]').textContent = prizeIcons[data.prize] || '🎁';
    popup.querySelector('[data-popup-prize]').textContent = data.prize;
    popup.querySelector('[data-popup-message]').textContent = data.message;
    popup.querySelector('[data-popup-history]').replaceChildren(...[...page.querySelector('[data-gift-history]').children].map(item => item.cloneNode(true)));
    if (!popup.open) popup.showModal();
    if (!data.already_drawn) popupFireworks();
  }
  popup?.querySelectorAll('[data-close-gift-popup]').forEach(button => button.addEventListener('click', () => popup.close()));
  popup?.addEventListener('close', () => {
    cancelAnimationFrame(fireworksFrame);
    const canvas = popup.querySelector('canvas'); canvas.getContext('2d')?.clearRect(0, 0, canvas.width, canvas.height);
  });
  const updatePrizeIcon = () => {
    const icon = gift?.querySelector('[data-prize-icon]');
    if (icon) icon.textContent = prizeIcons[gift.querySelector('[data-prize-name]').textContent.trim()] || '🎁';
  };
  updatePrizeIcon();
  gift?.addEventListener('submit', async event => {
    event.preventDefault(); if (gift.dataset.completed === '1' || gift.dataset.busy === '1') return;
    gift.dataset.busy = '1';
    const button = gift.querySelector('button'), status = gift.querySelector('[data-gift-status]');
    button.disabled = true; button.setAttribute('aria-busy', 'true'); button.classList.add('is-unwrapping'); status.textContent = 'Đang mở món quà dành riêng cho bạn…';
    try {
      const data = await post(gift.action, gift);
      button.classList.add('is-open');
      if (!matchMedia('(prefers-reduced-motion: reduce)').matches) await new Promise(resolve => setTimeout(resolve, 1250));
      gift.querySelector('[data-prize-name]').textContent = data.prize;
      updatePrizeIcon();
      gift.querySelector('[data-present-result]').hidden = false;
      button.querySelector('.present-caption').textContent = 'Một bất ngờ đã trở thành kỷ niệm';
      const remaining = Number(data.remaining_spins || 0);
      status.textContent = data.message; gift.dataset.completed = remaining > 0 ? '0' : '1';
      gift.querySelector('[data-spins-remaining]').textContent = `Còn ${remaining} lượt nhận quà.`;
      if (!data.already_drawn) {
        const history = page.querySelector('[data-gift-history]');
        const exists = [...history.children].some(item => data.award_id && item.dataset.awardId === String(data.award_id));
        if (!exists) {
          const entry = document.createElement('li'); entry.textContent = data.prize + (data.drawn_at ? ' · ' + data.drawn_at : '');
          if (data.award_id) entry.dataset.awardId = data.award_id;
          history.prepend(entry);
        }
      }
      if (remaining > 0) {
        gift.elements.request_id.value = crypto.randomUUID ? crypto.randomUUID() : '10000000-1000-4000-8000-100000000000'.replace(/[018]/g,c=>(Number(c)^crypto.getRandomValues(new Uint8Array(1))[0]&15>>Number(c)/4).toString(16));
        button.disabled = false; button.classList.remove('is-open');
        button.querySelector('.present-caption').textContent = `Còn ${remaining} lượt · Chạm để mở quà tiếp`;
      }
      if (!data.already_drawn) document.dispatchEvent(new Event('party:fireworks'));
      showGiftPopup(data);
    } catch (error) { status.textContent = error.message; button.disabled = false; }
    finally { gift.dataset.busy = '0'; button.removeAttribute('aria-busy'); button.classList.remove('is-unwrapping'); }
  });
  const feed = page.querySelector('[data-keepsake-url]');
  if (feed) {
    let refreshing = false;
    async function refresh() {
      if (refreshing || document.hidden) return;
      refreshing = true;
      const status = page.querySelector('.feed-status');
      try {
        const response = await fetch(feed.dataset.keepsakeUrl, {headers: {Accept: 'application/json'}, cache: 'no-store'});
        if (!response.ok) {
          if (response.status === 403 || response.status === 404) { location.reload(); return; }
          throw Error('refresh');
        }
        const data = await response.json();
        if (feed.innerHTML !== data.html) {
          const top = feed.scrollTop;
          feed.innerHTML = data.html;
          feed.scrollTop = top;
        }
        page.querySelector('.card-wish-count').textContent = data.count;
        status.textContent = '';
      } catch { status.textContent = 'Đang kết nối lại để cập nhật những lời chúc mới…'; }
      finally { refreshing = false; }
    }
    setInterval(refresh, 12000);
    document.addEventListener('visibilitychange', refresh);
    document.addEventListener('wishes:refresh', refresh);
  }
  if (page.dataset.unlocked === '1' && sessionStorage.getItem('birthday-opened') === location.pathname) {
    sessionStorage.removeItem('birthday-opened');
    document.dispatchEvent(new Event('party:fireworks'));
  }
})();
