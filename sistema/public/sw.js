// Guarda só estilos, letras e ícones. Páginas com dados de saúde nunca ficam no aparelho.
const C = 'fisio-v8', FORA = '/sem-internet.html';
self.addEventListener('install', e => { e.waitUntil(caches.open(C).then(c => c.addAll([FORA, '/fontes/archivo.woff2', '/icones/192.png']))); self.skipWaiting(); });
self.addEventListener('activate', e => e.waitUntil(caches.keys().then(k => Promise.all(k.filter(x => x !== C).map(x => caches.delete(x)))).then(() => clients.claim())));
self.addEventListener('fetch', e => {
  const u = new URL(e.request.url); if (e.request.method !== 'GET' || u.origin !== location.origin) return;
  if (/^\/(css|js|fontes|icones|3d|camera)\//.test(u.pathname)) return e.respondWith(caches.match(e.request).then(r => r || fetch(e.request).then(n => { if (n.ok) { const k = n.clone(); caches.open(C).then(c => c.put(e.request, k)); } return n; })));
  if (e.request.mode === 'navigate') e.respondWith(fetch(e.request).catch(() => caches.match(FORA)));
});
