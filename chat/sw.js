// MDW Chat — Service Worker v1.0
var CACHE_NAME = 'mdw-chat-v1';
var ASSETS = [
  '/chat/dashboard.php',
  'https://fonts.googleapis.com/css2?family=Space+Mono:wght@400;700&family=DM+Sans:ital,wght@0,300;0,400;0,500;0,600;1,400&display=swap',
  'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css'
];

// ── INSTALL ──
self.addEventListener('install', function(e) {
  e.waitUntil(
    caches.open(CACHE_NAME).then(function(cache) {
      return cache.addAll(ASSETS).catch(function() {
        // Silently fail if some assets don't cache
      });
    })
  );
  self.skipWaiting();
});

// ── ACTIVATE ──
self.addEventListener('activate', function(e) {
  e.waitUntil(
    caches.keys().then(function(keys) {
      return Promise.all(
        keys.filter(function(k) { return k !== CACHE_NAME; })
            .map(function(k)   { return caches.delete(k); })
      );
    })
  );
  self.clients.claim();
});

// ── FETCH — Network first, fallback to cache ──
self.addEventListener('fetch', function(e) {
  // Skip non-GET and API calls
  if (e.request.method !== 'GET') return;
  if (e.request.url.includes('hostingersite.com')) return;

  e.respondWith(
    fetch(e.request)
      .then(function(response) {
        var clone = response.clone();
        caches.open(CACHE_NAME).then(function(cache) {
          cache.put(e.request, clone);
        });
        return response;
      })
      .catch(function() {
        return caches.match(e.request);
      })
  );
});

// ── PUSH NOTIFICATIONS ──
self.addEventListener('push', function(e) {
  var data = {};
  try { data = e.data.json(); } catch(err) { data = { title: 'MDW Chat', body: e.data ? e.data.text() : 'New message' }; }

  var options = {
    body:    data.body    || 'You have a new message',
    icon:    data.icon    || 'icon-192.png',
    badge:   data.badge   || 'icon-72.png',
    tag:     data.tag     || 'mdw-chat',
    vibrate: [200, 100, 200],
    data:    { url: data.url || '/chat/dashboard.php' },
    actions: [
      { action: 'open',    title: 'Open Chat' },
      { action: 'dismiss', title: 'Dismiss'   }
    ]
  };

  e.waitUntil(
    self.registration.showNotification(data.title || 'MDW Chat', options)
  );
});

// ── NOTIFICATION CLICK ──
self.addEventListener('notificationclick', function(e) {
  e.notification.close();
  if (e.action === 'dismiss') return;

  var url = (e.notification.data && e.notification.data.url) || '/chat/dashboard.php';
  e.waitUntil(
    clients.matchAll({ type: 'window', includeUncontrolled: true }).then(function(list) {
      for (var i = 0; i < list.length; i++) {
        if (list[i].url.includes('dashboard') && 'focus' in list[i]) {
          return list[i].focus();
        }
      }
      if (clients.openWindow) return clients.openWindow(url);
    })
  );
});