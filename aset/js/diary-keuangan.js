(function () {
  var base = "/stitch_personal_diary_finance_tracker";
  var prompts = [];
  var userTags = [];

  function renderQuickTags() {
    var desktopContainer = document.getElementById("quick-tag-list");
    var mobileContainer = document.getElementById("m-quick-tag-list");
    [desktopContainer, mobileContainer].forEach(function (container) {
      if (!container) return;
      container.innerHTML = desktopContainer === container
        ? '<span class="font-body text-label-sm text-light-on-surface-variant">Saran cepat:</span>'
        : "";
      userTags.forEach(function (tagRow) {
        var tag = tagRow.nama_tag;
        var button = document.createElement("button");
        button.type = "button";
        button.className = "inline-flex items-center px-2.5 py-1 rounded-full bg-light-secondary-container text-light-on-secondary-container font-mono text-mono-sm hover:bg-light-primary-container transition-colors duration-state-change";
        button.textContent = tag;
        button.addEventListener("click", function () {
          var input = document.getElementById(desktopContainer === container ? "diary-tags" : "m-diary-tags");
          if (!input) return;
          input.value = normalizeTags(input.value + " " + tag);
        });
        container.appendChild(button);
      });
    });
  }

  function todayValue() {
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

  function monthLabelWib() {
    return new Intl.DateTimeFormat("id-ID", {
      timeZone: "Asia/Jakarta",
      month: "short",
      year: "numeric"
    }).format(new Date());
  }

  function formatRupiah(value) {
    var number = Math.round(Number(value || 0));
    return "Rp " + new Intl.NumberFormat("id-ID", {
      maximumFractionDigits: 0
    }).format(number);
  }

  function formatDate(value, options) {
    if (!value) return "";
    var date = new Date(value + "T00:00:00");
    return date.toLocaleDateString("id-ID", options || { day: "numeric", month: "short", year: "numeric" });
  }

  async function api(path, options) {
    var response = await fetch(base + path, options);
    var result = await response.json();
    if (!response.ok || result.success === false) {
      throw new Error(result.message || "Permintaan gagal.");
    }
    return result;
  }

  function normalizeTags(value) {
    return value
      .replace(/,/g, " ")
      .split(/\s+/)
      .map(function (tag) { return tag.trim(); })
      .filter(Boolean)
      .map(function (tag) { return tag.startsWith("#") ? tag : "#" + tag; })
      .filter(function (tag, index, tags) { return tags.indexOf(tag) === index; })
      .join(" ");
  }

  var entries = [];
  var transactions = [];
  var todos = [];
  var mobileTodos = [];
  var habits = [];

  function renderHabits() {
    var list = document.getElementById("habit-list");
    if (!list) return;
    list.innerHTML = "";
    if (!habits.length) {
      list.innerHTML = '<p class="text-body-md text-light-on-surface-variant">Belum ada habit harian.</p>';
      return;
    }
    habits.forEach(function (habit) {
      var row = document.createElement("div");
      row.className = "flex items-center gap-2 rounded-md border border-light-outline-variant px-3 py-2";

      var checkbox = document.createElement("input");
      checkbox.type = "checkbox";
      checkbox.checked = Number(habit.completed) === 1;
      checkbox.className = "h-4 w-4 shrink-0 rounded text-light-primary";
      checkbox.addEventListener("change", function () {
        api("/api/habits.php", {
          method: "POST",
          headers: { "Content-Type": "application/json" },
          body: JSON.stringify({
            habit_id: habit.id,
            tanggal: todayValue(),
            completed: checkbox.checked
          })
        }).catch(function (error) { alert(error.message); });
      });

      var name = document.createElement("span");
      name.className = "min-w-0 flex-1 text-body-md text-light-on-surface";
      name.textContent = habit.nama;

      var edit = document.createElement("button");
      edit.type = "button";
      edit.setAttribute("aria-label", "Edit habit " + habit.nama);
      edit.className = "inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-full text-light-primary hover:bg-light-primary-container";
      edit.innerHTML = '<span class="material-symbols-outlined text-[16px]" aria-hidden="true">edit</span>';
      edit.addEventListener("click", function () {
        var input = document.createElement("input");
        input.type = "text";
        input.value = habit.nama;
        input.maxLength = 100;
        input.className = "min-w-0 flex-1 rounded-md border border-light-outline-variant px-2 py-1 text-body-md";
        row.replaceChild(input, name);
        input.focus();
        input.select();
        input.addEventListener("keydown", async function (event) {
          if (event.key !== "Enter") return;
          event.preventDefault();
          try {
            await api("/api/habits.php", {
              method: "PUT",
              headers: { "Content-Type": "application/json" },
              body: JSON.stringify({ id: habit.id, nama: input.value.trim() })
            });
            habit.nama = input.value.trim();
            name.textContent = habit.nama;
            row.replaceChild(name, input);
          } catch (error) {
            alert(error.message);
          }
        });
        input.addEventListener("blur", function () {
          if (row.contains(input)) row.replaceChild(name, input);
        });
      });

      var remove = document.createElement("button");
      remove.type = "button";
      remove.setAttribute("aria-label", "Hapus habit " + habit.nama);
      remove.className = "inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-full text-expense hover:bg-expense-container";
      remove.innerHTML = '<span class="material-symbols-outlined text-[16px]" aria-hidden="true">delete</span>';
      remove.addEventListener("click", async function () {
        if (!window.confirm("Hapus habit ini?")) return;
        try {
          await api("/api/habits.php", {
            method: "DELETE",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify({ id: habit.id })
          });
          await loadData();
        } catch (error) {
          alert(error.message);
        }
      });

      row.appendChild(checkbox);
      row.appendChild(name);
      row.appendChild(edit);
      row.appendChild(remove);
      list.appendChild(row);
    });
  }

  function renderTodos(listId, progressId, todoItems) {
    var list = document.getElementById(listId);
    var progress = document.getElementById(progressId);
    if (!list) return;

    var completed = todoItems.filter(function (todo) {
      return Number(todo.status) === 1;
    }).length;
    if (progress) progress.textContent = completed + "/" + todoItems.length + " Selesai";

    list.innerHTML = "";
    if (!todoItems.length) {
      var empty = document.createElement("li");
      empty.className = "rounded-md border border-dashed border-[#D7C3AD] px-3 py-3 text-center font-body text-body-md text-[#8B7C72]";
      empty.textContent = "Belum ada tugas untuk tanggal ini.";
      list.appendChild(empty);
      return;
    }

    todoItems.forEach(function (todo) {
      var item = document.createElement("li");
      item.className = "flex items-center gap-2 rounded-md bg-[#FFF9F1] px-3 py-2.5";

      var checkbox = document.createElement("input");
      checkbox.type = "checkbox";
      checkbox.checked = Number(todo.status) === 1;
      checkbox.className = "h-4 w-4 shrink-0 rounded border-[#C6AF96] text-[#715954] focus:ring-[#F2DDD2]";
      checkbox.setAttribute("aria-label", "Tandai selesai: " + todo.tugas);

      var task = document.createElement("span");
      task.className = "min-w-0 flex-1 font-body text-body-md text-[#4A3F38]";
      task.textContent = todo.tugas;
      if (checkbox.checked) {
        task.className = "min-w-0 flex-1 font-body text-body-md text-[#8B7C72] line-through opacity-60";
      }

      checkbox.addEventListener("change", async function () {
        var nextStatus = checkbox.checked ? 1 : 0;
        todo.status = nextStatus;
        task.className = nextStatus === 1
          ? "min-w-0 flex-1 font-body text-body-md text-[#8B7C72] line-through opacity-60"
          : "min-w-0 flex-1 font-body text-body-md text-[#4A3F38]";
        try {
          var result = await api("/api/todos.php", {
            method: "PUT",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify({ id: Number(todo.id), status: nextStatus })
          });
          if (!result.success) throw new Error("Status tugas gagal disimpan.");
          todos.forEach(function (item) {
            if (Number(item.id) === Number(todo.id)) item.status = nextStatus;
          });
          mobileTodos.forEach(function (item) {
            if (Number(item.id) === Number(todo.id)) item.status = nextStatus;
          });
          renderTodos("todo-list", "todo-progress", todos);
          renderTodos("m-todo-list", "m-todo-progress", mobileTodos);
        } catch (error) {
          todo.status = nextStatus === 1 ? 0 : 1;
          todos.forEach(function (item) {
            if (Number(item.id) === Number(todo.id)) item.status = todo.status;
          });
          mobileTodos.forEach(function (item) {
            if (Number(item.id) === Number(todo.id)) item.status = todo.status;
          });
          checkbox.checked = todo.status === 1;
          task.className = todo.status === 1
            ? "min-w-0 flex-1 font-body text-body-md text-[#8B7C72] line-through opacity-60"
            : "min-w-0 flex-1 font-body text-body-md text-[#4A3F38]";
          renderTodos("todo-list", "todo-progress", todos);
          renderTodos("m-todo-list", "m-todo-progress", mobileTodos);
          alert(error.message);
        }
      });

      var remove = document.createElement("button");
      remove.type = "button";
      remove.setAttribute("aria-label", "Hapus tugas: " + todo.tugas);
      remove.className = "inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-full text-[#9A7468] hover:bg-[#F2DDD2] transition-colors";
      remove.innerHTML = '<span class="material-symbols-outlined text-[17px]" aria-hidden="true">delete</span>';
      remove.addEventListener("click", async function () {
        if (!window.confirm("Hapus tugas ini?")) return;
        try {
          await api("/api/todos.php", {
            method: "DELETE",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify({ id: todo.id })
          });
          await loadData();
        } catch (error) {
          alert(error.message);
        }
      });

      item.appendChild(checkbox);
      item.appendChild(task);
      item.appendChild(remove);
      list.appendChild(item);
    });
  }

  function renderDiary() {
    var desktopList = document.getElementById("diary-entries-list");
    var mobileList = document.getElementById("m-entries-list");
    var desktopSearch = (document.getElementById("search-tag-input") || {}).value || "";
    var mobileSearch = (document.getElementById("m-search-tag") || {}).value || "";
    var activeDesktopChip = document.querySelector(".filter-chip[aria-pressed='true']");
    var desktopFilter = activeDesktopChip ? activeDesktopChip.getAttribute("data-filter-tag") : "all";

    function filteredEntries(search, filter) {
      var searchText = search.trim().toLowerCase();
      return entries.filter(function (entry) {
        var tags = (entry.tags || "").toLowerCase();
        var matchesSearch = !searchText || tags.includes(searchText) || entry.judul.toLowerCase().includes(searchText);
        var matchesFilter = filter === "all" || tags.includes(filter.toLowerCase());
        return matchesSearch && matchesFilter;
      });
    }

    if (desktopList) {
      var desktopEntries = filteredEntries(desktopSearch, desktopFilter);
      desktopList.innerHTML = "";
      if (!desktopEntries.length) {
        desktopList.innerHTML = '<article class="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-6 text-body-md text-light-on-surface-variant">Belum ada cerita yang cocok.</article>';
      }
      desktopEntries.forEach(function (entry) {
        var article = document.createElement("article");
        article.className = "diary-entry bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-6 flex flex-col gap-3";
        article.setAttribute("data-tags", entry.tags || "");
        var tags = (entry.tags || "").split(/\s+/).filter(Boolean).map(function (tag) {
          var span = document.createElement("span");
          span.className = "px-3 py-1 rounded-full bg-light-secondary-container text-light-on-secondary-container font-mono text-mono-sm";
          span.textContent = tag;
          return span.outerHTML;
        }).join("");
        article.innerHTML =
          '<header class="flex items-baseline justify-between gap-4">' +
          '<h3 class="font-headline text-title-lg text-light-on-surface">' +
          '<a class="hover:underline" href="' + base + '/detail-diary.php?id=' + entry.id + '">' +
          escapeHtml(entry.judul) + '</a></h3>' +
          '<span class="font-mono text-mono-sm text-light-on-surface-variant tabular-nums shrink-0">' +
          formatDate(entry.tanggal) + '</span></header>' +
          '<p class="font-body text-body-md text-light-on-surface-variant text-pretty max-w-prose">' +
          escapeHtml(entry.isi) + '</p>' +
          '<div class="flex flex-wrap items-center gap-2 pt-1">' + tags + '</div>';
        desktopList.appendChild(article);
      });
    }

    if (mobileList) {
      var activeMobileFilter = document.querySelector(".m-filter-chip.bg-light-primary-container");
      var mobileFilter = activeMobileFilter ? activeMobileFilter.getAttribute("data-m-filter") : "all";
      var mobileEntries = filteredEntries(mobileSearch, mobileFilter);
      mobileList.innerHTML = "";
      if (!mobileEntries.length) {
        mobileList.innerHTML = '<article class="bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-4 text-body-md text-light-on-surface-variant">Belum ada cerita yang cocok.</article>';
      }
      mobileEntries.forEach(function (entry) {
        var article = document.createElement("article");
        article.className = "m-diary-entry bg-light-surface-container-lowest border border-light-outline-variant rounded-lg p-4 flex flex-col gap-2";
        article.setAttribute("data-tags", entry.tags || "");
        var tags = (entry.tags || "").split(/\s+/).filter(Boolean).map(function (tag) {
          return '<span class="px-2.5 py-0.5 rounded-full bg-light-secondary-container text-light-on-secondary-container font-mono text-mono-sm">' + escapeHtml(tag) + '</span>';
        }).join("");
        article.innerHTML =
          '<header class="flex items-baseline justify-between gap-2">' +
          '<h3 class="font-headline text-title-md text-light-on-surface">' +
          '<a class="hover:underline" href="' + base + '/detail-diary.php?id=' + entry.id + '">' +
          escapeHtml(entry.judul) + '</a></h3>' +
          '<span class="font-mono text-mono-sm text-light-on-surface-variant tabular-nums shrink-0">' +
          formatDate(entry.tanggal, { day: "numeric", month: "short" }) + '</span></header>' +
          '<p class="font-body text-body-md text-light-on-surface-variant text-pretty">' + escapeHtml(entry.isi) + '</p>' +
          '<div class="flex flex-wrap gap-1.5">' + tags + '</div>';
        mobileList.appendChild(article);
      });
    }
  }

  function escapeHtml(value) {
    var div = document.createElement("div");
    div.textContent = value == null ? "" : String(value);
    return div.innerHTML;
  }

  function renderTransactions(summary) {
    var income = summary ? Number(summary.income || 0) : 0;
    var expense = summary ? Number(summary.expense || 0) : 0;
    if (!summary) {
      transactions.forEach(function (tx) {
        if (tx.jenis === "income") income += Number(tx.nominal);
        if (tx.jenis === "expense") expense += Number(tx.nominal);
      });
    }

    [
      ["summary-income", income],
      ["m-summary-income", income],
      ["summary-expense", expense],
      ["m-summary-expense", expense],
      ["summary-balance", income - expense],
      ["m-summary-balance", income - expense]
    ].forEach(function (item) {
      var element = document.getElementById(item[0]);
      if (element) element.textContent = formatRupiah(item[1]);
    });

    var today = todayValue();
    var todayExpense = transactions
      .filter(function (tx) { return tx.jenis === "expense" && tx.tanggal === today; })
      .reduce(function (sum, tx) { return sum + Number(tx.nominal || 0); }, 0);
    var limitInput = document.getElementById("daily-expense-limit");
    var limit = limitInput ? Number(limitInput.value || 0) : 0;
    var existingLimitBar = document.getElementById("daily-expense-progress");
    if (!existingLimitBar && limitInput) {
      var limitWrap = document.createElement("div");
      limitWrap.id = "daily-expense-progress";
      limitWrap.className = "mt-2 flex flex-col gap-1";
      limitWrap.innerHTML = '<div class="flex justify-between font-mono text-mono-sm text-light-on-surface-variant"><span>Pengeluaran hari ini</span><span id="daily-expense-progress-label"></span></div><div class="h-2 overflow-hidden rounded-full bg-light-surface-container-high"><div id="daily-expense-progress-bar" class="h-full rounded-full bg-expense"></div></div>';
      limitInput.closest("article").appendChild(limitWrap);
    }
    var progressLabel = document.getElementById("daily-expense-progress-label");
    var progressBar = document.getElementById("daily-expense-progress-bar");
    if (progressLabel) progressLabel.textContent = formatRupiah(todayExpense) + (limit > 0 ? " / " + formatRupiah(limit) : "");
    if (progressBar) progressBar.style.width = limit > 0 ? Math.min(100, Math.round(todayExpense / limit * 100)) + "%" : "0%";

    var desktopList = document.getElementById("tx-list");
    var mobileList = document.getElementById("m-tx-list");
    [desktopList, mobileList].forEach(function (list) {
      if (!list) return;
      list.innerHTML = "";
      transactions.slice(0, 8).forEach(function (tx) {
        var li = document.createElement("li");
        li.className = list.id === "m-tx-list"
          ? "py-2.5 flex items-center justify-between gap-2"
          : "py-3 flex items-center justify-between gap-3";
        var sign = tx.jenis === "income" ? "+" : "-";
        var color = tx.jenis === "income" ? "text-income" : "text-expense";
        li.innerHTML =
          '<div class="flex flex-col"><span class="font-body text-body-md text-light-on-surface">' +
          escapeHtml(tx.keterangan) + '</span><span class="font-mono text-mono-sm text-light-on-surface-variant tabular-nums">' +
          formatDate(tx.tanggal) + '</span></div><span class="font-mono text-mono-md ' + color +
          ' tabular-nums shrink-0">' + sign + " " + formatRupiah(tx.nominal) + '</span>';
        list.appendChild(li);
      });
      if (!transactions.length) {
        list.innerHTML = '<li class="py-3 text-body-md text-light-on-surface-variant">Belum ada transaksi.</li>';
      }
    });
  }

  async function loadData() {
    try {
      await api("/api/setup.php");
      var diaryResult = await api("/api/diary.php");
      var txResult = await api("/api/transaksi.php");
      var collectionResult = await api("/api/koleksi.php");
      var todoDate = document.getElementById("todo-date");
      var mobileTodoDate = document.getElementById("m-todo-date");
      var selectedTodoDate = todoDate ? todoDate.value : todayValue();
      var selectedMobileTodoDate = mobileTodoDate ? mobileTodoDate.value : todayValue();
      var todoResult = await api("/api/todos.php?tanggal=" + encodeURIComponent(selectedTodoDate));
      var mobileTodoResult = await api("/api/todos.php?tanggal=" + encodeURIComponent(selectedMobileTodoDate));
      var habitResult = await api("/api/habits.php?tanggal=" + encodeURIComponent(todayValue()));
      entries = diaryResult.data || [];
      transactions = txResult.data || [];
      userTags = collectionResult.tags || [];
      prompts = (collectionResult.prompts || []).map(function (item) {
        return item.pertanyaan;
      });
      todos = todoResult.data || [];
      mobileTodos = mobileTodoResult.data || [];
      habits = habitResult.data || [];
      renderDiary();
      renderTransactions(txResult.summary);
      renderQuickTags();
      renderHabits();
      renderTodos("todo-list", "todo-progress", todos);
      renderTodos("m-todo-list", "m-todo-progress", mobileTodos);
    } catch (error) {
      alert(error.message);
    }
  }

  var diaryForm = document.getElementById("diary-form");
  var mobileDiaryForm = document.getElementById("m-diary-form");

  function bindTodoForm(form, dateId, taskId) {
    if (!form) return;
    var dateInput = document.getElementById(dateId);
    var taskInput = document.getElementById(taskId);
    if (dateInput && !dateInput.value) dateInput.value = todayValue();

    form.addEventListener("submit", async function (event) {
      event.preventDefault();
      try {
        await api("/api/todos.php", {
          method: "POST",
          headers: { "Content-Type": "application/json" },
          body: JSON.stringify({
            tugas: taskInput.value.trim(),
            tanggal: dateInput.value
          })
        });
        taskInput.value = "";
        await loadData();
      } catch (error) {
        alert(error.message);
      }
    });

    if (dateInput) {
      dateInput.addEventListener("change", function () {
        loadData();
      });
    }
  }

  bindTodoForm(document.getElementById("todo-form"), "todo-date", "todo-task");
  bindTodoForm(document.getElementById("m-todo-form"), "m-todo-date", "m-todo-task");

  var habitForm = document.getElementById("habit-form");
  if (habitForm) {
    habitForm.addEventListener("submit", async function (event) {
      event.preventDefault();
      var input = document.getElementById("habit-name");
      try {
        await api("/api/habits.php", {
          method: "POST",
          headers: { "Content-Type": "application/json" },
          body: JSON.stringify({ nama: input.value.trim() })
        });
        input.value = "";
        await loadData();
      } catch (error) {
        alert(error.message);
      }
    });
  }

  function bindDiaryForm(form, prefix) {
    if (!form) return;
    form.addEventListener("submit", async function (event) {
      event.preventDefault();
      var title = document.getElementById(prefix + "diary-title");
      var date = document.getElementById(prefix + "diary-date");
      var content = document.getElementById(prefix + "diary-content");
      var tags = document.getElementById(prefix + "diary-tags");
      var desktopPrompt = document.getElementById("daily-prompt-text");
      var mobilePrompt = document.getElementById("m-prompt-text");
      try {
        await api("/api/diary.php", {
          method: "POST",
          headers: { "Content-Type": "application/json" },
          body: JSON.stringify({
            judul: title.value.trim(),
            tanggal: date.value,
            isi: content.value.trim(),
            tags: normalizeTags(tags.value),
            pemantik: prefix === "m-" ? (mobilePrompt ? mobilePrompt.textContent : "") : (desktopPrompt ? desktopPrompt.textContent : "")
          })
        });
        form.reset();
        date.value = todayValue();
        await loadData();
        alert("Cerita berhasil disimpan.");
      } catch (error) {
        alert(error.message);
      }
    });
  }

  bindDiaryForm(diaryForm, "");
  bindDiaryForm(mobileDiaryForm, "m-");

  var txForm = document.getElementById("finance-form");
  var mobileTxForm = document.getElementById("m-finance-form");
  var desktopTxType = "expense";
  var mobileTxType = "expense";

  function setDesktopTxType(type) {
    desktopTxType = type === "income" ? "income" : "expense";
    document.querySelectorAll(".tx-type-btn").forEach(function (item) {
      var selected = item.getAttribute("data-tx-type") === desktopTxType;
      item.setAttribute("aria-pressed", selected ? "true" : "false");
      item.className = selected
        ? "tx-type-btn py-2 px-3 rounded-full bg-light-surface-container-lowest text-light-on-surface font-body text-label-lg shadow-sm transition-colors duration-state-change"
        : "tx-type-btn py-2 px-3 rounded-full text-label-lg font-body text-light-on-surface-variant transition-colors duration-state-change";
    });
  }

  function setMobileTxType(type) {
    mobileTxType = type === "income" ? "income" : "expense";
    document.querySelectorAll(".m-tx-btn").forEach(function (item) {
      var selected = item.getAttribute("data-m-tx") === mobileTxType;
      item.setAttribute("aria-pressed", selected ? "true" : "false");
      item.className = selected
        ? "m-tx-btn py-1.5 px-3 rounded-full bg-light-surface-container-lowest text-light-on-surface text-label-sm font-body shadow-sm"
        : "m-tx-btn py-1.5 px-3 rounded-full text-label-sm font-body text-light-on-surface-variant";
    });
  }

  document.querySelectorAll(".tx-type-btn").forEach(function (button) {
    button.addEventListener("click", function () {
      setDesktopTxType(button.getAttribute("data-tx-type"));
    });
  });

  document.querySelectorAll(".m-tx-btn").forEach(function (button) {
    button.addEventListener("click", function () {
      setMobileTxType(button.getAttribute("data-m-tx"));
    });
  });

  setDesktopTxType("expense");
  setMobileTxType("expense");

  function bindTransactionForm(form, prefix, getType) {
    if (!form) return;
    form.addEventListener("submit", async function (event) {
      event.preventDefault();
      var amount = document.getElementById(prefix + "tx-amount");
      var date = document.getElementById(prefix + "tx-date");
      var note = document.getElementById(prefix + "tx-note");
      try {
        await api("/api/transaksi.php", {
          method: "POST",
          headers: { "Content-Type": "application/json" },
          body: JSON.stringify({
            jenis: getType(),
            nominal: Number(amount.value),
            tanggal: date.value,
            keterangan: note.value.trim()
          })
        });
        form.reset();
        date.value = todayValue();
        await loadData();
        alert("Transaksi berhasil disimpan.");
      } catch (error) {
        alert(error.message);
      }
    });
  }

  bindTransactionForm(txForm, "", function () { return desktopTxType; });
  bindTransactionForm(mobileTxForm, "m-", function () { return mobileTxType; });

  document.querySelectorAll(".quick-tag-btn").forEach(function (button) {
    button.addEventListener("click", function () {
      var input = document.getElementById("diary-tags");
      var tags = normalizeTags(input.value + " " + button.getAttribute("data-quick-tag"));
      input.value = tags;
    });
  });

  var searchInput = document.getElementById("search-tag-input");
  var mobileSearchInput = document.getElementById("m-search-tag");
  if (searchInput) searchInput.addEventListener("input", renderDiary);
  if (mobileSearchInput) mobileSearchInput.addEventListener("input", renderDiary);

  document.querySelectorAll(".filter-chip").forEach(function (button) {
    button.addEventListener("click", function () {
      document.querySelectorAll(".filter-chip").forEach(function (item) {
        item.setAttribute("aria-pressed", "false");
        item.className = "filter-chip inline-flex items-center px-3.5 py-1.5 rounded-full bg-light-surface-container-lowest border border-light-outline-variant text-light-on-surface font-mono text-mono-sm hover:bg-light-surface-container transition-colors duration-state-change";
      });
      button.setAttribute("aria-pressed", "true");
      button.className = "filter-chip inline-flex items-center px-3.5 py-1.5 rounded-full bg-light-primary-container text-light-on-primary-container font-mono text-mono-sm transition-colors duration-state-change";
      renderDiary();
    });
  });

  document.querySelectorAll(".m-filter-chip").forEach(function (button) {
    button.addEventListener("click", function () {
      document.querySelectorAll(".m-filter-chip").forEach(function (item) {
        item.className = "m-filter-chip px-3 py-1 rounded-full bg-light-surface-container-lowest border border-light-outline-variant text-light-on-surface font-mono text-mono-sm";
      });
      button.className = "m-filter-chip px-3 py-1 rounded-full bg-light-primary-container text-light-on-primary-container font-mono text-mono-sm";
      renderDiary();
    });
  });

  var prompt = document.getElementById("daily-prompt-text");
  var promptButton = document.getElementById("btn-shuffle-prompt");
  if (promptButton) promptButton.addEventListener("click", function () {
    if (prompts.length) prompt.textContent = prompts[Math.floor(Math.random() * prompts.length)];
  });

  var mobilePrompt = document.getElementById("m-prompt-text");
  var mobilePromptButton = document.getElementById("m-btn-shuffle");
  if (mobilePromptButton) mobilePromptButton.addEventListener("click", function () {
    if (prompts.length) mobilePrompt.textContent = prompts[Math.floor(Math.random() * prompts.length)];
  });

  var tabDiary = document.getElementById("m-tab-diary");
  var tabFinance = document.getElementById("m-tab-finance");
  var panelDiary = document.getElementById("m-panel-diary");
  var panelFinance = document.getElementById("m-panel-finance");
  function switchTab(target) {
    if (!tabDiary || !tabFinance) return;
    var isDiary = target === "diary";
    tabDiary.setAttribute("aria-selected", isDiary ? "true" : "false");
    tabFinance.setAttribute("aria-selected", isDiary ? "false" : "true");
    tabDiary.className = isDiary
      ? "inline-flex items-center justify-center gap-2 py-2 px-3 rounded-full bg-light-surface-container-lowest text-light-on-surface shadow-sm font-body transition-colors duration-state-change"
      : "inline-flex items-center justify-center gap-2 py-2 px-3 rounded-full text-light-on-surface-variant font-body transition-colors duration-state-change";
    tabFinance.className = !isDiary
      ? "inline-flex items-center justify-center gap-2 py-2 px-3 rounded-full bg-light-surface-container-lowest text-light-on-surface shadow-sm font-body transition-colors duration-state-change"
      : "inline-flex items-center justify-center gap-2 py-2 px-3 rounded-full text-light-on-surface-variant font-body transition-colors duration-state-change";
    panelDiary.toggleAttribute("hidden", !isDiary);
    panelFinance.toggleAttribute("hidden", isDiary);
  }
  if (tabDiary) tabDiary.addEventListener("click", function () { switchTab("diary"); });
  if (tabFinance) tabFinance.addEventListener("click", function () { switchTab("finance"); });

  document.querySelectorAll('[id="diary-date"], [id="tx-date"], [id="todo-date"], [id="m-diary-date"], [id="m-tx-date"], [id="m-todo-date"]').forEach(function (input) {
    input.value = todayValue();
  });

  var financeMonthLabel = document.getElementById("finance-month-label");
  if (financeMonthLabel) financeMonthLabel.textContent = monthLabelWib();

  loadData();
})();
