/** Internal built-in adapter; receives the shared runtime, never reads consent storage. */
const web86CreateYandexAdapter = (runtime) => {
  const { script } = runtime;
  return {
    async start(s) {
      window.ym = window.ym || function () { (window.ym.a = window.ym.a || []).push(arguments); };
      window.ym.l = Date.now();
      const options = {
        webvisor: s.config.webvisor,
        clickmap: s.config.clickmap,
        trackLinks: s.config.trackLinks,
        accurateTrackBounce: s.config.accurateTrackBounce
      };
      if (s.config.ecommerce === true) {
        if (window.dataLayer === undefined) window.dataLayer = [];
        if (Array.isArray(window.dataLayer) && typeof window.dataLayer.push === 'function') {
          options.ecommerce = 'dataLayer';
        }
      }
      window.ym(Number(s.config.id), 'init', options);
      await script('https://mc.yandex.ru/metrika/tag.js');
    }
  };
};
