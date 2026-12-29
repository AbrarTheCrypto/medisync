/*
  1. Opens the app from the home screen without internet. Only files that are the same for everyone are kept.
     Pages with health records are never stored on the phone. The offline page holds all first aid topics.
  2. Shows a reminder when our server wakes the phone (js/remind.js).
*/
const STORE = 'app-6-' + location.search;      // sw.js?bn or sw.js?en: with the language the kept pages change too
const FILES = ['/offline', '/css/app.css', '/js/app.js', '/js/remind.js', '/js/theme.js', '/icons.svg', '/doodles.svg', '/img/icon.svg',
  '/fonts/anek-bengali.woff2', '/fonts/anek-latin.woff2', '/fonts/baloo-bengali-700.woff2', '/fonts/baloo-latin-700.woff2'];

self.addEventListener('install', event => {
  event.waitUntil(caches.open(STORE).then(store => store.addAll(FILES)).then(() => self.skipWaiting()));
});

self.addEventListener('activate', event => {
  event.waitUntil(caches.keys().then(names => Promise.all(names.filter(name => name !== STORE).map(name => caches.delete(name)))).then(() => self.clients.claim()));
});

self.addEventListener('fetch', event => {
  const { request } = event, { origin, pathname } = new URL(request.url);
  if (origin === location.origin && pathname === '/logout') event.waitUntil(forget());
  if (request.method !== 'GET' || origin !== location.origin) return;

  // Pages come from the server. Without internet show the offline page.
  if (request.mode === 'navigate') {
    event.respondWith(fetch(request).catch(() => caches.match('/offline')));
    return;
  }

  // Styles, scripts, fonts: from the server, or the kept copy when there is no internet.
  if (/^\/(css|js|fonts|img)\/|^\/icons\.svg$/.test(pathname)) {
    event.respondWith(fetch(request).catch(() => caches.match(request, { ignoreSearch: true })));
  }
});

/* The server only knocks. What is due comes from our own site, with the login of this phone. */
self.addEventListener('push', event => {
  event.waitUntil((async () => {
    const answer = await fetch('/reminders/due', { headers: { Accept: 'application/json' } }).catch(() => null);
    if (answer?.status === 401) return forget();
    const due = answer?.ok ? await answer.json() : [];
    if (!due.length) due.push({ title: 'ওষুধ বা মাপের সময় হয়েছে', text: 'অ্যাপ খুলে দেখুন।', url: '/app' });
    await Promise.all(due.map(({ title, text, url }) => self.registration.showNotification(title, {
      body: text, tag: url + title, data: url, icon: '/img/icon-192.png', badge: '/img/icon-192.png', vibrate: [300, 150, 300], requireInteraction: true,
      renotify: true,                                                 // ring also when the same message of yesterday is still there
    })));
  })());
});

/* Nobody is logged in on this phone any more: the messages go away and no new ones come. The next person may be somebody else. */
async function forget() {
  (await self.registration.getNotifications()).forEach(message => message.close());
  await (await self.registration.pushManager.getSubscription())?.unsubscribe();
}

self.addEventListener('notificationclick', event => {
  event.notification.close();
  event.waitUntil(self.clients.openWindow(event.notification.data));
});
