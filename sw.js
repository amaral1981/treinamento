/* Service worker — cache leve do shell; APIs sempre pela rede. */
const CACHE = "brothers-app-v3";
const ASSETS = [
  "./",
  "./index.php",
  "./css/style.css",
  "./js/app.js",
  "./manifest.webmanifest",
  "./images/icon-192.png",
  "./images/icon-512.png",
];

self.addEventListener("install", function (event) {
  event.waitUntil(
    caches
      .open(CACHE)
      .then(function (cache) {
        return cache.addAll(ASSETS);
      })
      .then(function () {
        return self.skipWaiting();
      })
  );
});

self.addEventListener("activate", function (event) {
  event.waitUntil(
    caches
      .keys()
      .then(function (keys) {
        return Promise.all(
          keys
            .filter(function (k) {
              return k !== CACHE;
            })
            .map(function (k) {
              return caches.delete(k);
            })
        );
      })
      .then(function () {
        return self.clients.claim();
      })
  );
});

self.addEventListener("fetch", function (event) {
  if (event.request.method !== "GET") {
    return;
  }
  try {
    var u = new URL(event.request.url);
    if (u.pathname.indexOf("/api/") !== -1) {
      event.respondWith(fetch(event.request));
      return;
    }
  } catch (e) {}
  event.respondWith(
    caches.match(event.request).then(function (cached) {
      return cached || fetch(event.request);
    })
  );
});
