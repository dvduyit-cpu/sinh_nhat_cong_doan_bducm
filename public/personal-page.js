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
      status.textContent = data.message; gift.dataset.completed = '1';
      if (!data.already_drawn) document.dispatchEvent(new Event('party:fireworks'));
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
