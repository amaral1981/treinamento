/*
 * Service worker seguro:
 * - respondWith() NUNCA recebe uma promessa rejeitada (sempre .catch → Response).
 * - Em dev (127.0.0.1 / localhost) não intercepta fetch — deixa o PHP responder direto.
 */
const CACHE = "brothers-app-v8";

const ASSETS = [
  "./",
  "./index.php",
  "./css/style.css",
  "./js/app.js",
  "./manifest.webmanifest",
  "./images/icon-192.png",
  "./images/icon-512.png",
];

function isLocalDev(hostname) {
  return (
    hostname === "127.0.0.1" ||
    hostname === "localhost" ||
    hostname === "[::1]"
  );
}

/** Nunca use `cached || fetch(req)` aqui: sem cache, só o fetch roda e pode rejeitar → respondWith quebra. */
function offlinePassthroughResponse() {
  return new Response("", {
    status: 503,
    statusText: "Offline",
  });
}

function apiOfflineJson() {
  return new Response(
    JSON.stringify({
      ok: false,
      networkError: true,
      error: "Rede indisponível (offline)",
    }),
    {
      status: 503,
      headers: { "Content-Type": "application/json; charset=UTF-8" },
    }
  );
}

self.addEventListener("install", function (event) {
  event.waitUntil(
    caches
      .open(CACHE)
      .then(function (cache) {
        return cache.addAll(ASSETS).catch(function () {
          /* Instalação continua mesmo se algum asset falhar (rede, etc.) */
        });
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

  var u;
  try {
    u = new URL(event.request.url);
  } catch (e) {
    return;
  }

  /* Sem interceptação no dev = sem FetchEvent / promise rejected no SW */
  if (isLocalDev(u.hostname)) {
    return;
  }

  if (u.pathname.indexOf("/api/") !== -1) {
    event.respondWith(
      fetch(event.request, { cache: "no-store" }).catch(function () {
        return apiOfflineJson();
      })
    );
    return;
  }

  event.respondWith(
    caches.match(event.request).then(function (cached) {
      if (cached) {
        return cached;
      }
      return fetch(event.request).catch(function () {
        return offlinePassthroughResponse();
      });
    }).catch(function () {
      return fetch(event.request).catch(function () {
        return offlinePassthroughResponse();
      });
    })
  );
});
