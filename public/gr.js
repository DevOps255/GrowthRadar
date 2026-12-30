(() => {
  const s = document.currentScript, key = s.dataset.key, api = new URL('collect', s.src).href;
  const source = new URLSearchParams(location.search).get('utm_source') ||
    (document.referrer ? new URL(document.referrer).hostname : 'direct');
  const send = type => navigator.sendBeacon(api, JSON.stringify({ key, type, source, page: location.pathname }));
  send('visit');
  addEventListener('click', e => e.target.closest('button, .btn, [data-gr]') && send('click'), true);
  addEventListener('submit', () => send('form'), true);
})();
