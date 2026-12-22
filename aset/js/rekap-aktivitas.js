(function () {
  var base = "/stitch_personal_diary_finance_tracker";

  function api(path, options) {
    return fetch(base + path, options).then(function (response) {
      return response.json().then(function (result) {
        if (!response.ok || result.success === false) throw new Error(result.message || "Data gagal dimuat.");
        return result;
      });
    });
  }

  function formatDate(value) {
    var date = new Date(value + "T00:00:00");
    return date.toLocaleDateString("id-ID", { day: "numeric", month: "short", year: "numeric" });
  }

  function renderMonthDots(container, month, completedDates) {
    var dateParts = month.split("-");
    var year = Number(dateParts[0]);
    var monthIndex = Number(dateParts[1]) - 1;
    var days = new Date(year, monthIndex + 1, 0).getDate();
    var completed = {};
    completedDates.forEach(function (date) { completed[date] = true; });
    container.innerHTML = "";
    container.className = "";
    container.setAttribute(
      "style",
      "display:flex !important;flex-wrap:wrap !important;gap:6px;margin-top:12px;"
    );
    for (var day = 1; day <= days; day++) {
      var dateValue = year + "-" + String(monthIndex + 1).padStart(2, "0") + "-" + String(day).padStart(2, "0");
      var dot = document.createElement("span");
      var date = new Date(year, monthIndex, day);
      var fullDate = date.toLocaleDateString("id-ID", {
        weekday: "long",
        day: "numeric",
        month: "long",
        year: "numeric",
        timeZone: "Asia/Jakarta"
      });
      dot.title = fullDate + " — " + (completed[dateValue] ? "Selesai" : "Belum dilakukan");
      if (completed[dateValue]) {
        dot.textContent = "🔥";
        dot.setAttribute(
          "style",
          "width:30px;height:30px;display:inline-flex;align-items:center;justify-content:center;border-radius:8px;background:#F5D3C8;border:1px solid #DDA3B2;color:#463F3A;font-weight:600;font-size:12px;"
        );
        dot.setAttribute("aria-label", day + " — Selesai");
      } else {
        dot.textContent = String(day);
        dot.setAttribute(
          "style",
          "width:30px;height:30px;display:inline-flex;align-items:center;justify-content:center;border-radius:8px;background:#FFF9F6;border:1px solid #E5D5CE;color:#786C66;font-size:11px;"
        );
      }
      container.appendChild(dot);
    }
  }

  function formatCompletedDates(completedDates) {
    if (!completedDates.length) return "Belum ada tanggal tercatat.";
    var shortDates = completedDates.map(function (dateValue) {
      var date = new Date(dateValue + "T00:00:00");
      return date.toLocaleDateString("id-ID", {
        day: "numeric",
        month: "short",
        year: "numeric",
        timeZone: "Asia/Jakarta"
      });
    });
    return "Tercatat pada: " + shortDates.join(", ");
  }

  function monthPeriodLabel(month) {
    var parts = month.split("-");
    var year = Number(parts[0]);
    var monthIndex = Number(parts[1]) - 1;
    var days = new Date(year, monthIndex + 1, 0).getDate();
    var monthName = new Date(year, monthIndex, 1).toLocaleDateString("id-ID", {
      month: "long",
      year: "numeric",
      timeZone: "Asia/Jakarta"
    });
    var shortMonth = new Date(year, monthIndex, 1).toLocaleDateString("id-ID", {
      month: "short",
      timeZone: "Asia/Jakarta"
    });
    return "Progres harian bulan " + monthName + " (Tanggal 1 – " + days + " " + shortMonth + " " + year + ")";
  }

  function loadReport(month) {
    api("/api/rekap-aktivitas.php?bulan=" + encodeURIComponent(month)).then(function (result) {
      var summary = result.summary;
      var periodLabel = document.getElementById("activity-period-label");
      if (periodLabel) periodLabel.textContent = monthPeriodLabel(month);
      document.getElementById("activity-active-habits").textContent = summary.active_habits;
      document.getElementById("activity-highest-streak").textContent = summary.highest_streak + " hari";
      document.getElementById("activity-consistency").textContent = summary.consistency + "%";
      document.getElementById("activity-todo-completed").textContent = summary.todo_completed;

      var habitList = document.getElementById("activity-habit-list");
      habitList.innerHTML = "";
      if (!result.habits.length) {
        habitList.innerHTML = '<p class="text-body-md text-light-on-surface-variant">Belum ada habit.</p>';
      }
      result.habits.forEach(function (habit) {
        var card = document.createElement("article");
        card.className = "rounded-md border border-light-outline-variant p-3 flex flex-col gap-2";
        card.innerHTML =
          '<div class="flex items-start justify-between gap-3">' +
          '<div><h3 class="font-headline text-title-md text-light-on-surface"></h3>' +
          '<p class="font-body text-label-sm text-light-on-surface-variant">' + habit.completed_count + ' kali selesai &middot; streak sekarang ' + habit.streak_current + ' hari</p></div>' +
          '<span class="font-mono text-mono-sm text-light-on-surface-variant shrink-0">' + habit.streak_highest + ' hari tertinggi</span></div>' +
          '<div data-habit-dots></div>' +
          '<p class="font-body text-label-sm text-light-on-surface-variant" data-completed-dates></p>';
        habitList.appendChild(card);
        card.querySelector("h3").textContent = habit.nama;
        renderMonthDots(card.querySelector("[data-habit-dots]"), month, habit.dates);
        card.querySelector("[data-completed-dates]").textContent = formatCompletedDates(habit.dates);
      });

      var todoList = document.getElementById("activity-todo-list");
      todoList.innerHTML = "";
      if (!result.todos.length) {
        todoList.innerHTML = '<li class="py-3 text-body-md text-light-on-surface-variant">Belum ada tugas pada bulan ini.</li>';
      }
      result.todos.forEach(function (todo) {
        var item = document.createElement("li");
        item.className = "py-3 flex items-start justify-between gap-3";
        item.innerHTML =
          '<div class="flex items-start gap-2"><span class="material-symbols-outlined mt-0.5 text-[18px] ' + (Number(todo.status) === 1 ? 'text-income' : 'text-light-on-surface-variant') + '" aria-hidden="true">' +
          (Number(todo.status) === 1 ? 'check_circle' : 'radio_button_unchecked') + '</span>' +
          '<div><p class="text-body-md ' + (Number(todo.status) === 1 ? 'text-light-on-surface line-through opacity-60' : 'text-light-on-surface') + '">' +
          todo.tugas.replace(/[&<>"']/g, "") + '</p><span class="font-mono text-mono-sm text-light-on-surface-variant">' + formatDate(todo.tanggal) + '</span></div></div>' +
          '<span class="font-mono text-mono-sm shrink-0 ' + (Number(todo.status) === 1 ? 'text-income' : 'text-expense') + '">' +
          (Number(todo.status) === 1 ? 'Selesai' : 'Belum') + '</span>';
        todoList.appendChild(item);
      });
    }).catch(function (error) { alert(error.message); });
  }

  var select = document.getElementById("activity-month-select");
  var initial = select ? select.value : new Intl.DateTimeFormat("en-CA", {
    timeZone: "Asia/Jakarta",
    year: "numeric",
    month: "2-digit"
  }).format(new Date()).slice(0, 7);
  if (select) {
    select.addEventListener("change", function () { loadReport(select.value); });
  }
  var habitForm = document.getElementById("activity-habit-form");
  if (habitForm) {
    habitForm.addEventListener("submit", function (event) {
      event.preventDefault();
      var input = document.getElementById("activity-habit-name");
      api("/api/habits.php", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ nama: input.value.trim() })
      }).then(function () {
        input.value = "";
        loadReport(select ? select.value : initial);
      }).catch(function (error) {
        alert(error.message);
      });
    });
  }
  loadReport(initial);
})();
