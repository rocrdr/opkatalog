(function () {
  "use strict";

  // Eingabe-Transformationen (ersetzt Inline-onChange="javascript:...")
  document.addEventListener("change", function (event) {
    var target = event.target;
    if (!target || !target.dataset || !target.dataset.transform) {
      return;
    }
    var val = target.value;
    switch (target.dataset.transform) {
      case "uppercase":
        target.value = val.toUpperCase();
        break;
      case "lowercase":
        target.value = val.toLowerCase();
        break;
      case "capitalize":
        if (val.length > 0) {
          target.value = val.substring(0, 1).toUpperCase() + val.substring(1).toLowerCase();
        }
        break;
    }
  });

  // Bestätigungsdialoge für Links, Buttons und Formulare mit data-confirm
  document.addEventListener("submit", function (event) {
    var form = event.target;
    if (form && form.dataset && form.dataset.confirm) {
      if (!window.confirm(form.dataset.confirm)) {
        event.preventDefault();
      }
    }
  });

  document.addEventListener("click", function (event) {
    var el = event.target.closest("[data-confirm]");
    if (!el || el.tagName === "FORM") {
      return;
    }
    if (el.form && el.form.dataset && el.form.dataset.confirm === el.dataset.confirm) {
      return;
    }
    if (!window.confirm(el.dataset.confirm)) {
      event.preventDefault();
    }
  });

  // DSGVO-konforme 2-Klick-Lösung für Google Maps
  document.addEventListener("click", function (event) {
    var btn = event.target.closest("[data-load-map]");
    if (!btn) {
      return;
    }
    var containerId = btn.getAttribute("data-map-target");
    var mapSrc = btn.getAttribute("data-map-src");
    var container = containerId ? document.getElementById(containerId) : null;
    if (!container || !mapSrc) {
      return;
    }

    var iframe = document.createElement("iframe");
    iframe.src = mapSrc;
    iframe.width = "100%";
    iframe.height = "380";
    iframe.style.border = "0";
    iframe.loading = "lazy";
    iframe.setAttribute("allowfullscreen", "");
    iframe.setAttribute("referrerpolicy", "no-referrer-when-downgrade");
    iframe.title = "Standortkarte Hildesheim";

    container.innerHTML = "";
    container.appendChild(iframe);
  });
})();
