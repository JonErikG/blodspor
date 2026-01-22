self.addEventListener('push', function(event) {
  let title = 'Blodspor';
  let options = {
    body: 'Sporalarmen er klar – tiden er inne! 🐾',
    icon: '/favicon.ico',
    badge: '/favicon.ico',
    data: {}
  };
  if (event.data) {
    try {
      const payload = event.data.json();
      title = payload.title || title;
      options.body = payload.body || options.body;
      options.data = payload.data || options.data;
    } catch(e) {
      // ignore parse errors; show default
    }
  }
  event.waitUntil(self.registration.showNotification(title, options));
});

self.addEventListener('notificationclick', function(event) {
  event.notification.close();
  const urlToOpen = event.notification.data && event.notification.data.url ? event.notification.data.url : '/';
  event.waitUntil(clients.matchAll({ type: 'window', includeUncontrolled: true }).then(windowClients => {
    for (let client of windowClients) {
      if (client.url === urlToOpen && 'focus' in client) {
        return client.focus();
      }
    }
    if (clients.openWindow) {
      return clients.openWindow(urlToOpen);
    }
  }));
});
