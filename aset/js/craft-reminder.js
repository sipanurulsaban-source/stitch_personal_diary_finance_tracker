(function () {
  var base = "/stitch_personal_diary_finance_tracker";
  var storageKey = "craftReminderSettings";
  var firedKey = "craftReminderFired";
  var settings = {
    aktif: 1,
    jam: "21:00",
    bunyi: "lonceng lembut",
    pesan: "Waktunya mengisi diary Craft hari ini!"
  };

  function playBell() {
    if (settings.bunyi === "senyap") return;
    try {
      var AudioContext = window.AudioContext || window.webkitAudioContext;
      if (!AudioContext) return;
      var context = new AudioContext();
      var gain = context.createGain();
      gain.gain.setValueAtTime(0.0001, context.currentTime);
      gain.gain.exponentialRampToValueAtTime(0.18, context.currentTime + 0.02);
      gain.gain.exponentialRampToValueAtTime(0.0001, context.currentTime + 1.2);
      gain.connect(context.destination);

      [523.25, 659.25, 783.99].forEach(function (frequency, index) {
        var oscillator = context.createOscillator();
        oscillator.type = "sine";
        oscillator.frequency.value = frequency;
        oscillator.connect(gain);
        oscillator.start(context.currentTime + index * 0.12);
        oscillator.stop(context.currentTime + 1.2);
      });
    } catch (error) {
      console.warn("Suara pengingat tidak dapat diputar.", error);
    }
  }

  function showNotification() {
    if (!("Notification" in window) || Notification.permission !== "granted") return;
    new Notification("Pengingat Craft", {
      body: settings.pesan,
      icon: base + "/aset/logo.svg"
    });
  }

  function checkReminder() {
    if (!settings.aktif) return;
    var now = new Date();
    var hour = String(now.getHours()).padStart(2, "0");
    var minute = String(now.getMinutes()).padStart(2, "0");
    var today = now.getFullYear() + "-" + String(now.getMonth() + 1).padStart(2, "0") + "-" + String(now.getDate()).padStart(2, "0");
    if (hour + ":" + minute !== settings.jam) return;

    var lastFired = localStorage.getItem(firedKey);
    if (lastFired === today) return;
    localStorage.setItem(firedKey, today);
    showNotification();
    playBell();
  }

  async function loadSettings() {
    var cached = null;
    try {
      cached = JSON.parse(localStorage.getItem(storageKey));
    } catch (error) {
      cached = null;
    }
    if (cached) settings = Object.assign(settings, cached);

    try {
      var response = await fetch(base + "/api/pengaturan.php");
      var result = await response.json();
      if (response.ok && result.success) {
        settings = {
          aktif: Number(result.data.aktif),
          jam: result.data.jam,
          bunyi: result.data.bunyi,
          pesan: result.data.pesan
        };
        localStorage.setItem(storageKey, JSON.stringify(settings));
      }
    } catch (error) {
      console.warn("Pengaturan pengingat memakai cache lokal.", error);
    }
  }

  function syncServiceWorker(value) {
    if (!("serviceWorker" in navigator)) return;
    navigator.serviceWorker.ready.then(function (registration) {
      if (registration.active) {
        registration.active.postMessage({
          type: "CRAFT_REMINDER_SETTINGS",
          settings: value
        });
      }
    });
  }

  function registerServiceWorker() {
    if (!("serviceWorker" in navigator)) return;
    navigator.serviceWorker.register(base + "/sw.js").then(function (registration) {
      if ("periodicSync" in registration) {
        registration.periodicSync.register("craft-daily-reminder", {
          minInterval: 30 * 1000
        }).catch(function (error) {
          console.warn("Periodic Background Sync tidak tersedia.", error);
        });
      }
      syncServiceWorker(settings);
    }).catch(function (error) {
      console.warn("Service Worker Craft gagal didaftarkan.", error);
    });
  }

  window.CraftReminder = {
    getSettings: function () { return Object.assign({}, settings); },
    setSettings: function (value) {
      settings = Object.assign(settings, value);
      localStorage.setItem(storageKey, JSON.stringify(settings));
      syncServiceWorker(settings);
    },
    playBell: playBell,
    showNotification: showNotification
  };

  loadSettings().then(function () {
    checkReminder();
    setInterval(checkReminder, 30000);
  });
})();
