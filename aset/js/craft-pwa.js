(function () {
  var serviceWorkerUrl = "sw.js";

  if ("serviceWorker" in navigator) {
    window.addEventListener("load", function () {
      navigator.serviceWorker.register(serviceWorkerUrl)
        .then(function (registration) {
          if ("periodicSync" in registration) {
            registration.periodicSync.register("craft-daily-reminder", {
              minInterval: 30 * 1000
            }).catch(function () {});
          }
        })
        .catch(function (error) {
          console.warn("Service Worker Craft gagal didaftarkan.", error);
        });
    });
  }
})();
