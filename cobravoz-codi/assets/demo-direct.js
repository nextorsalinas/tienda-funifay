(function () {
  var cfg = window.cobravozDemoDirect || {};
  var triggerUrl = cfg.triggerUrl || "/?wc-ajax=cobravoz_demo_checkout";
  var demoId = String(cfg.demoProductId || "24");
  var demoSlug = cfg.demoSlug || "juguete-demo-codi-prueba-0-01";

  function isDemoTarget(el) {
    if (!el || el.tagName !== "A") return false;
    if (
      el.classList.contains("wm-pill-gold") ||
      el.classList.contains("wm-demo-chip") ||
      el.classList.contains("wm-btn-outline-white") ||
      el.classList.contains("wm-link-arrow")
    ) {
      return true;
    }
    var pid = el.getAttribute("data-product_id") || "";
    if (pid === demoId || pid === "24") return true;
    var href = el.getAttribute("href") || "";
    if (
      href.indexOf(demoSlug) !== -1 ||
      href.indexOf("add-to-cart=" + demoId) !== -1 ||
      href.indexOf("add-to-cart=24") !== -1
    ) {
      return true;
    }
    return false;
  }

  function rewriteLinks(root) {
    var scope = root || document;
    var links = scope.querySelectorAll("a");
    for (var i = 0; i < links.length; i++) {
      var el = links[i];
      if (!isDemoTarget(el)) continue;
      el.setAttribute("href", triggerUrl);
      el.classList.remove("ajax_add_to_cart", "add_to_cart_button");
      el.removeAttribute("data-product_id");
    }
  }

  document.addEventListener(
    "click",
    function (e) {
      if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) {
        return;
      }
      var target = e.target && e.target.closest ? e.target.closest("a") : null;
      if (!target) return;
      if (target.getAttribute("href") === triggerUrl || isDemoTarget(target)) {
        e.preventDefault();
        if (typeof e.stopImmediatePropagation === "function") {
          e.stopImmediatePropagation();
        }
        window.location.href = triggerUrl;
      }
    },
    true
  );

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", function () {
      rewriteLinks(document);
    });
  } else {
    rewriteLinks(document);
  }
})();
