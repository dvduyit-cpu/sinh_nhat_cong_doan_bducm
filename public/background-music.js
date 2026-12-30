(() => {
  if (document.querySelector('[data-personal-page]')?.dataset.unlocked !== '1') return;
  if (document.body.dataset.musicSrc) {
    const track = new window.Audio(document.body.dataset.musicSrc);
    track.loop = true;
    track.volume = Math.min(100, Math.max(0, Number(document.body.dataset.musicVolume ?? 27))) / 100;
    const positionKey = 'birthday-uploaded-music:' + document.body.dataset.musicSrc;
    let leaving = false;
    track.addEventListener('loadedmetadata', () => {
      try {
        const position = Number(sessionStorage.getItem(positionKey));
        if (Number.isFinite(position) && position > 0 && position < track.duration) track.currentTime = position;
      } catch {}
    });
    function playUploaded() {
      if (leaving || document.hidden || !track.paused) return;
      track.play().then(() => { document.body.dataset.backgroundMusic = 'playing'; })
        .catch(() => { document.body.dataset.backgroundMusic = 'waiting'; });
    }
    for (const event of ['pointerdown', 'keydown', 'touchstart']) document.addEventListener(event, playUploaded, {capture:true, passive:true});
    document.addEventListener('visibilitychange', () => { if (document.hidden) track.pause(); else playUploaded(); });
    track.addEventListener('error', () => { document.body.dataset.backgroundMusic = 'unavailable'; });
    addEventListener('pagehide', () => {
      leaving = true; track.pause();
      try { sessionStorage.setItem(positionKey, String(track.currentTime)); } catch {}
    });
    addEventListener('pageshow', () => { leaving = false; playUploaded(); });
    playUploaded();
    return;
  }
  const Audio = window.AudioContext || window.webkitAudioContext;
  if (!Audio || !window.BirthdayMusic) return;
  let context, player, disposed = false;
  const gestures = ['pointerdown', 'keydown', 'touchstart'];
  function startPlayer() {
    if (disposed || document.hidden || context?.state !== 'running') return;
    if (!player) {
      player = new window.BirthdayMusic(context);
      const configuredVolume = Number(document.body.dataset.musicVolume ?? 27);
      player.master.gain.value = Math.min(100, Math.max(0, configuredVolume)) / 100 * .48;
      try {
        const step = Number(sessionStorage.getItem('birthday-music-step'));
        if (Number.isSafeInteger(step) && step >= 0) player.step = step;
      } catch {}
    }
    player.start();
    document.body.dataset.backgroundMusic = 'playing';
  }
  function attempt() {
    if (disposed || document.hidden) return;
    try {
      if (!context) {
        context = new Audio();
        context.addEventListener('statechange', startPlayer);
      }
      if (context.state === 'running') startPlayer();
      else {
        document.body.dataset.backgroundMusic = 'waiting';
        // A browser may leave this promise pending until a user gesture.
        context.resume().then(startPlayer).catch(() => {});
      }
    } catch { document.body.dataset.backgroundMusic = 'unavailable'; }
  }
  for (const event of gestures) document.addEventListener(event, attempt, {capture: true, passive: true});
  document.addEventListener('visibilitychange', () => {
    if (document.hidden) {
      player?.pause(); player?.silence();
      context?.suspend().catch(() => {});
    } else attempt();
  });
  addEventListener('pagehide', () => {
    disposed = true;
    try { if (player) sessionStorage.setItem('birthday-music-step', String(player.step)); } catch {}
    player?.destroy(); player = null;
    context?.close().catch(() => {}); context = null;
  });
  addEventListener('pageshow', () => { disposed = false; attempt(); });
  attempt();
})();
