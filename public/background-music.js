(() => {
  const Audio = window.AudioContext || window.webkitAudioContext;
  if (!Audio || !window.BirthdayMusic) return;
  let context, player, disposed = false;
  const gestures = ['pointerdown', 'keydown', 'touchstart'];
  function startPlayer() {
    if (disposed || document.hidden || context?.state !== 'running') return;
    if (!player) {
      player = new window.BirthdayMusic(context);
      player.master.gain.value = .13;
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
