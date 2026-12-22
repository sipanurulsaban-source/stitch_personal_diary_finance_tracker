var CRAFT_CACHE = "craft-pwa-v1";
var CRAFT_SW_SETTINGS = "craft-reminder-settings";
var APP_BASE = "/stitch_personal_diary_finance_tracker";
var APP_SHELL = [
  APP_BASE + "/",
  APP_BASE + "/index.php",
  APP_BASE + "/rekap.php",
  APP_BASE + "/rekap-aktivitas.php",
  APP_BASE + "/pengaturan.php",
  APP_BASE + "/masuk.php",
  APP_BASE + "/daftar.php",
  APP_BASE + "/manifest.json",
  APP_BASE + "/aset/css/craft-layout.css",
  APP_BASE + "/aset/css/tailwind.css",
  APP_BASE + "/aset/logo.svg",
  APP_BASE + "/aset/logo.png",
  APP_BASE + "/aset/logo-192.png",
  APP_BASE + "/aset/logo-512.png"
];

function localToday() {
  var parts = new Intl.DateTimeFormat("en-CA", {
    timeZone: "Asia/Jakarta",
    year: "numeric",
    month: "2-digit",
    day: "2-digit"
  }).formatToParts(new Date());
  var values = {};
  parts.forEach(function (part) { values[part.type] = part.value; });
  return values.year + "-" + values.month + "-" + values.day;
}

self.addEventListener("install", function (event) {
  event.waitUntil(
    caches.open(CRAFT_CACHE).then(function (cache) {
      return cache.addAll(APP_SHELL);
    }).then(function () {
      return self.skipWaiting();
    })
  );
});

self.addEventListener("activate", function (event) {
  event.waitUntil(
    caches.keys().then(function (keys) {
      return Promise.all(keys.filter(function (key) {
        return key !== CRAFT_CACHE && key !== CRAFT_SW_SETTINGS;
      }).map(function (key) {
        return caches.delete(key);
      }));
    }).then(function () {
      return self.clients.claim();
    })
  );
});

self.addEventListener("fetch", function (event) {
  if (event.request.method !== "GET") return;

  if (event.request.mode === "navigate") {
    event.respondWith(
      fetch(event.request).then(function (response) {
        var copy = response.clone();
        caches.open(CRAFT_CACHE).then(function (cache) {
          cache.put(event.request, copy);
        });
        return response;
      }).catch(function () {
        return caches.match(event.request).then(function (cached) {
          return cached || caches.match(APP_BASE + "/index.php");
        });
      })
    );
    return;
  }

  event.respondWith(
    caches.match(event.request).then(function (cached) {
      if (cached) return cached;
      return fetch(event.request).then(function (response) {
        if (response && response.status === 200) {
          var copy = response.clone();
          caches.open(CRAFT_CACHE).then(function (cache) {
            cache.put(event.request, copy);
          });
        }
        return response;
      });
    })
  );
});

self.addEventListener("message", function (event) {
  if (!event.data) return;
  if (event.data.type === "CRAFT_REMINDER_SETTINGS") {
    event.waitUntil(
      caches.open(CRAFT_SW_SETTINGS).then(function (cache) {
        return cache.put(
          "/craft-reminder-settings.json",
          new Response(JSON.stringify(event.data.settings), {
            headers: { "Content-Type": "application/json" }
          })
        );
      })
    );
  }
  if (event.data.type === "CRAFT_CHECK_REMINDER") {
    event.waitUntil(checkReminder());
  }
});

async function getSettings() {
  var cache = await caches.open(CRAFT_SW_SETTINGS);
  var response = await cache.match("/craft-reminder-settings.json");
  if (!response) {
    return { aktif: 1, jam: "21:00", bunyi: "lonceng lembut", pesan: "Waktunya mengisi diary Craft hari ini!" };
  }
  return response.json();
}

async function checkReminder() {
  var settings = await getSettings();
  if (!settings.aktif) return;

  var now = new Date();
  var parts = new Intl.DateTimeFormat("en-GB", {
    timeZone: "Asia/Jakarta",
    hour: "2-digit",
    minute: "2-digit",
    hour12: false
  }).formatToParts(now);
  var values = {};
  parts.forEach(function (part) { values[part.type] = part.value; });
  if (values.hour + ":" + values.minute !== settings.jam) return;

  var cache = await caches.open(CRAFT_SW_SETTINGS);
  var fired = await cache.match("/craft-reminder-fired.txt");
  var today = localToday();
  if (fired && (await fired.text()) === today) return;
  await cache.put("/craft-reminder-fired.txt", new Response(today));

  await self.registration.showNotification("Pengingat Craft", {
    body: settings.pesan,
    icon: APP_BASE + "/aset/logo-192.png",
    badge: APP_BASE + "/aset/logo-192.png",
    tag: "craft-daily-reminder",
    renotify: true
  });
}

self.addEventListener("periodicsync", function (event) {
  if (event.tag === "craft-daily-reminder") {
    event.waitUntil(checkReminder());
  }
});
