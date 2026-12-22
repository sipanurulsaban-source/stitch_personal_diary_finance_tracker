(function () {
  function initDrawer() {
    var button = document.getElementById("mobile-menu-button");
    var drawer = document.getElementById("mobile-drawer");
    var backdrop = document.getElementById("mobile-drawer-backdrop");
    var closeButton = document.getElementById("mobile-drawer-close");
    if (!button || !drawer || !backdrop) return;

    function openDrawer() {
      backdrop.classList.add("craft-mobile-backdrop-open");
      drawer.classList.add("craft-mobile-drawer-open");
      drawer.setAttribute("aria-hidden", "false");
      button.setAttribute("aria-expanded", "true");
      document.body.style.overflow = "hidden";
    }

    function closeDrawer() {
      backdrop.classList.remove("craft-mobile-backdrop-open");
      drawer.classList.remove("craft-mobile-drawer-open");
      drawer.setAttribute("aria-hidden", "true");
      button.setAttribute("aria-expanded", "false");
      document.body.style.overflow = "";
    }

    button.addEventListener("click", openDrawer);
    backdrop.addEventListener("click", closeDrawer);
    if (closeButton) closeButton.addEventListener("click", closeDrawer);
    drawer.querySelectorAll("a").forEach(function (link) {
      link.addEventListener("click", closeDrawer);
    });
    document.addEventListener("keydown", function (event) {
      if (event.key === "Escape") closeDrawer();
    });
  }

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", initDrawer);
  } else {
    initDrawer();
  }
})();
