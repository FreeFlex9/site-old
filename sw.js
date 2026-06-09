// Service Worker Básico para PWA FreeFlex
const CACHE_NAME = 'freeflex-static-v1';

self.addEventListener('install', (evt) => {
  // O Service Worker foi instalado.
  // Aqui poderíamos cachear arquivos estáticos para funcionamento offline.
  self.skipWaiting();
});

self.addEventListener('activate', (evt) => {
  // O Service Worker foi ativado.
  evt.waitUntil(self.clients.claim());
});

self.addEventListener('fetch', (evt) => {
  // Intercepta requisições. Por enquanto, apenas repassa para a rede.
  // Isso é necessário para cumprir os requisitos de instalação do PWA.
  evt.respondWith(fetch(evt.request));
});