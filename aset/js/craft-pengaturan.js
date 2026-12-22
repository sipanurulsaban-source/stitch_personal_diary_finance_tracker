(function () {
  var base = "/stitch_personal_diary_finance_tracker";

  function api(path, options) {
    return fetch(base + path, options).then(function (response) {
      return response.json().then(function (result) {
        if (!response.ok || result.success === false) {
          throw new Error(result.message || "Permintaan gagal.");
        }
        return result;
      });
    });
  }

  function setMessage(elementId, message, isError) {
    var element = document.getElementById(elementId);
    if (!element) return;
    element.textContent = message;
    element.className = "rounded-md border px-3 py-2 text-body-md " +
      (isError
        ? "border-[#E2B4BD] bg-[#FFF0F1] text-expense"
        : "border-[#BFD8C4] bg-[#EFF8EF] text-income");
  }

  function bindAccountForm(prefix) {
    var form = document.getElementById(prefix + "account-form");
    if (!form) return;
    var messageId = prefix + "account-message";

    api("/api/akun.php").then(function (result) {
      var user = result.data;
      var name = document.getElementById(prefix + "account-name");
      var username = document.getElementById(prefix + "account-username");
      var email = document.getElementById(prefix + "account-email");
      if (name) name.value = user.name || "";
      if (username) username.value = user.username || "";
      if (email) email.value = user.email || "";
    }).catch(function (error) {
      setMessage(messageId, error.message, true);
    });

    form.addEventListener("submit", function (event) {
      event.preventDefault();
      var payload = {
        name: document.getElementById(prefix + "account-name").value.trim(),
        username: document.getElementById(prefix + "account-username").value.trim(),
        email: document.getElementById(prefix + "account-email").value.trim(),
        old_password: document.getElementById(prefix + "account-old-password").value,
        new_password: document.getElementById(prefix + "account-new-password").value,
        confirm_password: document.getElementById(prefix + "account-confirm-password").value
      };
      api("/api/akun.php", {
        method: "PUT",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify(payload)
      }).then(function (result) {
        setMessage(messageId, result.message, false);
        ["account-old-password", "account-new-password", "account-confirm-password"].forEach(function (id) {
          var input = document.getElementById(prefix + id);
          if (input) input.value = "";
        });
      }).catch(function (error) {
        setMessage(messageId, error.message, true);
      });
    });
  }

  function bindReminderForm(prefix) {
    var form = document.getElementById(prefix + "reminder-form");
    if (!form) return;
    var active = document.getElementById(prefix + "reminder-active");
    var time = document.getElementById(prefix + "reminder-time");
    var sound = document.getElementById(prefix + "reminder-sound");
    var message = document.getElementById(prefix + "reminder-message");
    var feedback = document.getElementById(prefix + "reminder-feedback");
    var testButton = document.getElementById(prefix + "reminder-test");
    var timeLabel = document.getElementById(prefix + "reminder-time-label");

    function updateTimeLabel() {
      if (!time || !timeLabel) return;
      var match = /^([01]?\d|2[0-3]):([0-5]\d)$/.exec(time.value);
      if (!match) {
        timeLabel.textContent = "Format waktu tidak valid";
        return;
      }
      var hour = Number(match[1]);
      var minute = match[2];
      var period = hour >= 12 ? "PM" : "AM";
      var hour12 = hour % 12 || 12;
      var periodName = hour < 12 ? "Pagi" : (hour < 15 ? "Siang" : (hour < 18 ? "Sore" : "Malam"));
      timeLabel.textContent = String(hour).padStart(2, "0") + ":" + minute + " / " +
        String(hour12).padStart(2, "0") + ":" + minute + " " + period + " (" + periodName + ")";
    }
    if (time) {
      time.addEventListener("change", updateTimeLabel);
      time.addEventListener("input", updateTimeLabel);
      updateTimeLabel();
    }

    api("/api/pengaturan.php").then(function (result) {
      var settings = result.data;
      if (active) active.checked = Number(settings.aktif) === 1;
      if (time) time.value = settings.jam;
      if (sound) sound.value = settings.bunyi;
      if (message) message.value = settings.pesan;
      updateTimeLabel();
      if (window.CraftReminder) window.CraftReminder.setSettings(settings);
    }).catch(function (error) {
      if (feedback) setMessage(feedback.id, error.message, true);
    });

    if (testButton) {
      testButton.addEventListener("click", async function () {
        var permission = "granted";
        if ("Notification" in window && Notification.permission !== "granted") {
          permission = await Notification.requestPermission();
        }
        if (window.CraftReminder) {
          window.CraftReminder.setSettings({
            aktif: active ? active.checked : 1,
            jam: time ? time.value : "21:00",
            bunyi: sound ? sound.value : "lonceng lembut",
            pesan: message ? message.value : "Pengingat Craft"
          });
          window.CraftReminder.playBell();
          if (permission === "granted") window.CraftReminder.showNotification();
        }
        if (feedback) setMessage(feedback.id, permission === "granted" ? "Tes notifikasi berhasil dijalankan." : "Izin notifikasi belum diberikan.", permission !== "granted");
      });
    }

    form.addEventListener("submit", function (event) {
      event.preventDefault();
      var payload = {
        aktif: active ? active.checked : true,
        jam: time ? time.value : "21:00",
        bunyi: sound ? sound.value : "lonceng lembut",
        pesan: message ? message.value.trim() : ""
      };
      api("/api/pengaturan.php", {
        method: "PUT",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify(payload)
      }).then(function (result) {
        if (window.CraftReminder) window.CraftReminder.setSettings(result.data);
        if (feedback) setMessage(feedback.id, result.message, false);
      }).catch(function (error) {
        if (feedback) setMessage(feedback.id, error.message, true);
      });
    });
  }

  function bindCollection(prefix) {
    var tagForm = document.getElementById(prefix + "tag-form");
    var promptForm = document.getElementById(prefix + "prompt-form");
    if (!tagForm && !promptForm) return;

    function loadCollection() {
      api("/api/koleksi.php").then(function (result) {
        var tagList = document.getElementById(prefix + "tag-list");
        var promptList = document.getElementById(prefix + "prompt-list");
        var promptCount = document.getElementById(prefix + "prompt-count");

        if (tagList) {
          tagList.innerHTML = "";
          result.tags.forEach(function (tag) {
            var chip = document.createElement("span");
            chip.className = "inline-flex items-center gap-1.5 px-3 py-1 text-xs rounded-full bg-light-secondary-container text-light-on-secondary-container font-mono";
            var tagText = document.createElement("span");
            tagText.textContent = tag.nama_tag;
            chip.appendChild(tagText);
            var remove = document.createElement("button");
            remove.type = "button";
            remove.setAttribute("aria-label", "Hapus label " + tag.nama_tag);
            remove.className = "inline-flex shrink-0 items-center justify-center rounded-full text-current hover:opacity-70";
            remove.innerHTML = '<svg style="width:12px;height:12px;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>';
            remove.addEventListener("click", function () {
              api("/api/koleksi.php", {
                method: "DELETE",
                headers: { "Content-Type": "application/json" },
                body: JSON.stringify({ type: "tag", id: tag.id })
              }).then(loadCollection).catch(function (error) {
                setMessage(prefix + "tag-feedback", error.message, true);
              });
            });
            chip.appendChild(remove);
            tagList.appendChild(chip);
          });
        }

        if (promptList) {
          promptList.innerHTML = "";
          result.prompts.forEach(function (prompt) {
            var item = document.createElement("li");
            item.className = "flex items-start justify-between gap-2 py-2";
            var text = document.createElement("span");
            text.className = "min-w-0 flex-1";
            text.textContent = prompt.pertanyaan;
            item.appendChild(text);
            if (prompt.is_custom) {
              var remove = document.createElement("button");
              remove.type = "button";
              remove.setAttribute("aria-label", "Hapus pemantik ide");
              remove.className = "inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-full text-expense hover:bg-expense-container";
              remove.innerHTML = '<span class="material-symbols-outlined text-[16px]" aria-hidden="true">delete</span>';
              remove.addEventListener("click", function () {
                api("/api/koleksi.php", {
                  method: "DELETE",
                  headers: { "Content-Type": "application/json" },
                  body: JSON.stringify({ type: "prompt", id: prompt.id })
                }).then(loadCollection).catch(function (error) {
                  setMessage(prefix + "prompt-feedback", error.message, true);
                });
              });
              item.appendChild(remove);
            }
            promptList.appendChild(item);
          });
        }
        if (promptCount) promptCount.textContent = result.prompts.length + " pertanyaan";
      }).catch(function (error) {
        setMessage(prefix + "tag-feedback", error.message, true);
      });
    }

    if (tagForm) {
      tagForm.addEventListener("submit", function (event) {
        event.preventDefault();
        var input = document.getElementById(prefix + "tag-input");
        api("/api/koleksi.php", {
          method: "POST",
          headers: { "Content-Type": "application/json" },
          body: JSON.stringify({ type: "tag", nama_tag: input.value.trim() })
        }).then(function () {
          input.value = "";
          setMessage(prefix + "tag-feedback", "Label berhasil ditambahkan.", false);
          loadCollection();
        }).catch(function (error) {
          setMessage(prefix + "tag-feedback", error.message, true);
        });
      });
    }

    if (promptForm) {
      promptForm.addEventListener("submit", function (event) {
        event.preventDefault();
        var input = document.getElementById(prefix + "prompt-input");
        api("/api/koleksi.php", {
          method: "POST",
          headers: { "Content-Type": "application/json" },
          body: JSON.stringify({ type: "prompt", pertanyaan: input.value.trim() })
        }).then(function () {
          input.value = "";
          setMessage(prefix + "prompt-feedback", "Pemantik ide berhasil ditambahkan.", false);
          loadCollection();
        }).catch(function (error) {
          setMessage(prefix + "prompt-feedback", error.message, true);
        });
      });
    }

    loadCollection();
  }

  bindAccountForm("");
  bindAccountForm("m-");
  bindReminderForm("");
  bindReminderForm("m-");
  bindCollection("");
  bindCollection("m-");

  document.querySelectorAll(".settings-filter").forEach(function (button) {
    button.addEventListener("click", function () {
      var filter = button.getAttribute("data-settings-filter");
      document.querySelectorAll(".settings-filter").forEach(function (item) {
        var selected = item === button;
        item.setAttribute("aria-pressed", selected ? "true" : "false");
        item.className = selected
          ? "settings-filter px-4 py-2 rounded-full bg-light-primary text-light-on-primary font-body text-label-lg"
          : "settings-filter px-4 py-2 rounded-full border border-light-outline-variant bg-white text-light-on-surface font-body text-label-lg";
      });
      document.querySelectorAll("[data-settings-section]").forEach(function (card) {
        card.style.display = filter === "all" || card.getAttribute("data-settings-section") === filter ? "" : "none";
      });
    });
  });
})();
