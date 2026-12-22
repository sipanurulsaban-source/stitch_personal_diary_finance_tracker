(function () {
  var base = "/stitch_personal_diary_finance_tracker";
  var id = Number(new URLSearchParams(window.location.search).get("id") || 0);
  var entry = null;

  function escapeHtml(value) {
    var element = document.createElement("div");
    element.textContent = value == null ? "" : String(value);
    return element.innerHTML;
  }

  if (!id) {
    alert("ID cerita tidak ditemukan.");
  } else {
    fetch(base + "/api/diary.php?id=" + id)
      .then(function (response) { return response.json(); })
      .then(function (result) {
        if (!result.success) throw new Error(result.message || "Cerita gagal dimuat.");
        entry = result.data;

        var desktopTitle = document.getElementById("edit-title");
        var desktopDate = document.getElementById("edit-date");
        var desktopContent = document.getElementById("edit-content");
        var desktopTags = document.getElementById("edit-tags-container");
        var mobileTitle = document.getElementById("m-edit-title");
        var mobileDate = document.getElementById("m-edit-date");
        var mobileContent = document.getElementById("m-edit-content");
        var mobileTags = document.getElementById("m-edit-tags");

        if (desktopTitle) desktopTitle.value = entry.judul;
        if (desktopDate) desktopDate.value = entry.tanggal;
        if (desktopContent) desktopContent.value = entry.isi;
        if (mobileTitle) mobileTitle.value = entry.judul;
        if (mobileDate) mobileDate.value = entry.tanggal;
        if (mobileContent) mobileContent.value = entry.isi;

        if (desktopTags) {
          var input = document.getElementById("new-tag-input");
          var tags = (entry.tags || "").split(/\s+/).filter(Boolean);
          tags.forEach(function (tag) {
            var chip = document.createElement("span");
            chip.className = "inline-flex items-center gap-1.5 pl-3 pr-2 py-1 rounded-full bg-light-secondary-container text-light-on-secondary-container font-mono text-mono-sm";
            chip.innerHTML = '<span>' + escapeHtml(tag) + '</span><button type="button" aria-label="Hapus tagar ' + escapeHtml(tag) + '" class="remove-tag-btn inline-flex items-center justify-center w-5 h-5 rounded-full hover:bg-light-primary-container"><span class="material-symbols-outlined text-[14px]" aria-hidden="true">close</span></button>';
            desktopTags.insertBefore(chip, input);
          });
        }
        if (mobileTags) {
          mobileTags.innerHTML = "";
          (entry.tags || "").split(/\s+/).filter(Boolean).forEach(function (tag) {
            var chip = document.createElement("span");
            chip.className = "inline-flex items-center gap-1 px-3 py-1 rounded-full bg-light-secondary-container text-light-on-secondary-container font-mono text-mono-sm";
            chip.textContent = tag;
            mobileTags.appendChild(chip);
          });
        }
      })
      .catch(function (error) { alert(error.message); });
  }

  var desktopTagsContainer = document.getElementById("edit-tags-container");
  var newTagInput = document.getElementById("new-tag-input");
  if (desktopTagsContainer) {
    desktopTagsContainer.addEventListener("click", function (event) {
      var button = event.target.closest(".remove-tag-btn");
      if (button && button.parentElement) button.parentElement.remove();
    });
  }
  if (newTagInput && desktopTagsContainer) {
    newTagInput.addEventListener("keydown", function (event) {
      if (event.key !== "Enter") return;
      event.preventDefault();
      var value = newTagInput.value.trim();
      if (!value) return;
      if (!value.startsWith("#")) value = "#" + value;
      var chip = document.createElement("span");
      chip.className = "inline-flex items-center gap-1.5 pl-3 pr-2 py-1 rounded-full bg-light-secondary-container text-light-on-secondary-container font-mono text-mono-sm";
      chip.innerHTML = '<span>' + escapeHtml(value) + '</span><button type="button" aria-label="Hapus tagar ' + escapeHtml(value) + '" class="remove-tag-btn inline-flex items-center justify-center w-5 h-5 rounded-full hover:bg-light-primary-container"><span class="material-symbols-outlined text-[14px]" aria-hidden="true">close</span></button>';
      desktopTagsContainer.insertBefore(chip, newTagInput);
      newTagInput.value = "";
    });
  }

  function getDesktopTags() {
    if (!desktopTagsContainer) return "";
    return Array.from(desktopTagsContainer.querySelectorAll(":scope > span"))
      .map(function (chip) { return chip.querySelector("span"); })
      .filter(Boolean)
      .map(function (span) { return span.textContent.trim(); })
      .filter(Boolean)
      .join(" ");
  }

  async function saveEntry(payload) {
    var response = await fetch(base + "/api/diary.php", {
      method: "PUT",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify(payload)
    });
    var result = await response.json();
    if (!response.ok || !result.success) throw new Error(result.message || "Cerita gagal disimpan.");
  }

  var desktopForm = document.getElementById("edit-diary-form");
  if (desktopForm) {
    desktopForm.addEventListener("submit", async function (event) {
      event.preventDefault();
      try {
        await saveEntry({
          id: id,
          judul: document.getElementById("edit-title").value.trim(),
          tanggal: document.getElementById("edit-date").value,
          isi: document.getElementById("edit-content").value.trim(),
          tags: getDesktopTags()
        });
        var feedback = document.getElementById("save-feedback");
        if (feedback) {
          feedback.classList.remove("hidden");
          setTimeout(function () { feedback.classList.add("hidden"); }, 2500);
        }
      } catch (error) { alert(error.message); }
    });
  }

  var mobileForm = document.getElementById("m-edit-form");
  if (mobileForm) {
    mobileForm.addEventListener("submit", async function (event) {
      event.preventDefault();
      try {
        await saveEntry({
          id: id,
          judul: document.getElementById("m-edit-title").value.trim(),
          tanggal: document.getElementById("m-edit-date").value,
          isi: document.getElementById("m-edit-content").value.trim(),
          tags: entry ? entry.tags : ""
        });
        alert("Perubahan berhasil disimpan.");
      } catch (error) { alert(error.message); }
    });
  }

  async function deleteEntry() {
    if (!id || !confirm("Hapus cerita ini dari database?")) return;
    var response = await fetch(base + "/api/diary.php", {
      method: "DELETE",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({ id: id })
    });
    var result = await response.json();
    if (!response.ok || !result.success) throw new Error(result.message || "Cerita gagal dihapus.");
    window.location.href = base + "/halaman/" + (document.getElementById("m-delete-entry") ? "mobile" : "desktop") + "/diary-keuangan.php";
  }

  var deleteDesktop = document.getElementById("btn-delete-entry");
  var deleteMobile = document.getElementById("m-delete-entry");
  if (deleteDesktop) deleteDesktop.addEventListener("click", function () { deleteEntry().catch(function (error) { alert(error.message); }); });
  if (deleteMobile) deleteMobile.addEventListener("click", function () { deleteEntry().catch(function (error) { alert(error.message); }); });
})();
