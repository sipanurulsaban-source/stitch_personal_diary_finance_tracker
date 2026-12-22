(function () {
  var base = "/stitch_personal_diary_finance_tracker";

  function rupiah(value) {
    return "Rp " + Math.round(Number(value || 0)).toLocaleString("id-ID");
  }

  function formatDate(value) {
    var date = new Date(value + "T00:00:00");
    return date.toLocaleDateString("id-ID", { day: "numeric", month: "short", year: "numeric" });
  }

  function monthLabel(monthValue) {
    var parts = monthValue.split("-");
    var date = new Date(Number(parts[0]), Number(parts[1]) - 1, 1);
    return date.toLocaleDateString("id-ID", { month: "long", year: "numeric" });
  }

  function renderWeekly(transactions, monthValue) {
    var container = document.getElementById("weekly-cashflow-list");
    if (!container) return;
    var parts = monthValue.split("-");
    var year = Number(parts[0]);
    var month = Number(parts[1]) - 1;
    var daysInMonth = new Date(year, month + 1, 0).getDate();
    var ranges = [];
    for (var start = 1; start <= daysInMonth; start += 7) {
      ranges.push({ start: start, end: Math.min(start + 6, daysInMonth) });
    }

    container.innerHTML = "";
    ranges.forEach(function (range, index) {
      var income = 0;
      var expense = 0;
      transactions.forEach(function (tx) {
        var date = new Date(tx.tanggal + "T00:00:00");
        var day = date.getDate();
        if (day >= range.start && day <= range.end) {
          if (tx.jenis === "income") income += Number(tx.nominal);
          if (tx.jenis === "expense") expense += Number(tx.nominal);
        }
      });

      var item = document.createElement("div");
      item.className = "flex flex-col gap-1.5";
      var monthName = monthLabel(monthValue).split(" ")[0].slice(0, 3);
      var total = income + expense;
      if (!total) {
        item.innerHTML =
          '<div class="flex justify-between font-mono text-mono-sm tabular-nums">' +
          '<span class="font-body text-label-sm text-light-on-surface-variant">Minggu ' + (index + 1) + ' (' + range.start + '–' + range.end + ' ' + monthName + ')</span>' +
          '<span class="text-light-on-surface-variant">Belum ada transaksi</span></div>' +
          '<div class="w-full h-3 rounded-full bg-light-surface-container-high"></div>';
      } else {
        var incomeWidth = income > 0 ? Math.round(income / total * 100) : 0;
        var expenseWidth = expense > 0 ? 100 - incomeWidth : 0;
        item.innerHTML =
          '<div class="flex justify-between gap-2 font-mono text-mono-sm tabular-nums">' +
          '<span class="font-body text-label-sm text-light-on-surface">Minggu ' + (index + 1) + ' (' + range.start + '–' + range.end + ' ' + monthName + ')</span>' +
          '<span><span class="text-income">+' + rupiah(income) + '</span> / <span class="text-expense">-' + rupiah(expense) + '</span></span></div>' +
          '<div class="w-full h-3 rounded-full bg-light-surface-container-high overflow-hidden flex">' +
          '<div class="bg-income h-full" style="width:' + incomeWidth + '%"></div>' +
          '<div class="bg-expense h-full" style="width:' + expenseWidth + '%"></div></div>';
      }
      container.appendChild(item);
    });
  }

  function loadRecap(monthValue) {
    fetch(base + "/api/transaksi.php?bulan=" + encodeURIComponent(monthValue))
      .then(function (response) { return response.json(); })
      .then(function (result) {
      if (!result.success) throw new Error(result.message || "Data transaksi gagal dimuat.");
      var transactions = result.data || [];
      var income = 0;
      var expense = 0;
      var incomeCount = 0;
      var expenseCount = 0;

      transactions.forEach(function (tx) {
        if (tx.jenis === "income") {
          income += Number(tx.nominal);
          incomeCount++;
        } else {
          expense += Number(tx.nominal);
          expenseCount++;
        }
      });

      var balance = income - expense;
      var percent = income > 0 ? Math.round(balance / income * 100) : 0;

      var values = {
        "recap-income": rupiah(income),
        "recap-expense": rupiah(expense),
        "recap-balance": rupiah(balance),
        "m-recap-income": rupiah(income),
        "m-recap-expense": rupiah(expense),
        "m-recap-balance": rupiah(balance)
      };
      Object.keys(values).forEach(function (id) {
        var element = document.getElementById(id);
        if (element) element.textContent = values[id];
      });

      var incomeCountElement = document.getElementById("recap-income-count");
      var expenseCountElement = document.getElementById("recap-expense-count");
      var balancePercentElement = document.getElementById("recap-balance-percent");
      if (incomeCountElement) incomeCountElement.textContent = incomeCount + " transaksi masuk";
      if (expenseCountElement) expenseCountElement.textContent = expenseCount + " transaksi keluar";
      if (balancePercentElement) balancePercentElement.textContent = percent + "% dari pemasukan tersimpan";

      renderWeekly(transactions, monthValue);

      var desktopList = document.getElementById("finance-recap-list");
      var mobileList = document.querySelector(".template-mobile-recap-list");
      if (desktopList) {
        desktopList.innerHTML = "";
        transactions.forEach(function (tx) {
          var li = document.createElement("li");
          li.className = "fin-row py-3 flex items-center justify-between gap-3";
          li.setAttribute("data-type", tx.jenis);
          var sign = tx.jenis === "income" ? "+" : "-";
          var color = tx.jenis === "income" ? "text-income" : "text-expense";
          li.innerHTML =
            '<div class="flex flex-col"><span class="font-body text-body-md text-light-on-surface">' +
            escapeHtml(tx.keterangan) + '</span><span class="font-mono text-mono-sm text-light-on-surface-variant tabular-nums">' +
            formatDate(tx.tanggal) + '</span></div><span class="font-mono text-mono-md ' + color +
            ' tabular-nums">' + sign + " " + rupiah(tx.nominal) + '</span>';
          desktopList.appendChild(li);
        });
        if (!transactions.length) {
          desktopList.innerHTML = '<li class="py-3 text-body-md text-light-on-surface-variant">Belum ada transaksi.</li>';
        }
      }

      if (mobileList) {
        mobileList.innerHTML = "";
        transactions.forEach(function (tx) {
          var li = document.createElement("li");
          li.className = "py-2.5 flex items-center justify-between gap-2";
          var sign = tx.jenis === "income" ? "+" : "-";
          var color = tx.jenis === "income" ? "text-income" : "text-expense";
          li.innerHTML =
            '<div class="flex flex-col"><span class="font-body text-body-md text-light-on-surface">' +
            escapeHtml(tx.keterangan) + '</span><span class="font-mono text-mono-sm text-light-on-surface-variant tabular-nums">' +
            formatDate(tx.tanggal) + '</span></div><span class="font-mono text-mono-md ' + color +
            ' tabular-nums shrink-0">' + sign + " " + rupiah(tx.nominal) + '</span>';
          mobileList.appendChild(li);
        });
      }
      })
      .catch(function (error) { alert(error.message); });
  }

  var monthSelect = document.getElementById("recap-month-select");
  var initialMonth = monthSelect ? monthSelect.value : new Intl.DateTimeFormat("en-CA", {
    timeZone: "Asia/Jakarta",
    year: "numeric",
    month: "2-digit"
  }).format(new Date()).slice(0, 7);
  if (monthSelect) {
    monthSelect.addEventListener("change", function () {
      loadRecap(monthSelect.value);
    });
  }
  loadRecap(initialMonth);

  function escapeHtml(value) {
    var element = document.createElement("div");
    element.textContent = value == null ? "" : String(value);
    return element.innerHTML;
  }

  document.querySelectorAll(".fin-filter-btn").forEach(function (button) {
    button.addEventListener("click", function () {
      var filter = button.getAttribute("data-fin-filter");
      document.querySelectorAll(".fin-filter-btn").forEach(function (item) {
        item.className = item === button
          ? "fin-filter-btn px-3 py-1 rounded-full bg-light-primary-container text-light-on-primary-container font-body text-label-sm"
          : "fin-filter-btn px-3 py-1 rounded-full bg-light-surface-container-lowest border border-light-outline-variant text-light-on-surface font-body text-label-sm";
      });
      document.querySelectorAll(".fin-row").forEach(function (row) {
        row.style.display = filter === "all" || row.getAttribute("data-type") === filter ? "" : "none";
      });
    });
  });
})();
