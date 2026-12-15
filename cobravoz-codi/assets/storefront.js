(function () {
  var cfg = window.cobravozStorefront || {};
  var searchUrl = cfg.searchUrl || "/";
  var cartUrl = cfg.cartUrl || "/carrito/";
  var cartCount = Number(cfg.cartCount || 0);

  function buildActions() {
    var wrap = document.createElement("div");
    wrap.className = "cv-header-actions";

    var searchBtn = document.createElement("button");
    searchBtn.type = "button";
    searchBtn.className = "cv-icon-btn cv-search-toggle";
    searchBtn.setAttribute("aria-label", "Buscar productos");
    searchBtn.setAttribute("aria-expanded", "false");
    searchBtn.innerHTML =
      '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>';

    var popover = document.createElement("div");
    popover.className = "cv-search-popover";
    popover.innerHTML =
      '<form role="search" method="get" action="' +
      searchUrl.replace(/"/g, "&quot;") +
      '">' +
      '<input type="search" name="s" placeholder="Buscar juguetes…" aria-label="Buscar juguetes" required />' +
      '<input type="hidden" name="post_type" value="product" />' +
      '<button type="submit">Ir</button>' +
      "</form>";

    var cartLink = document.createElement("a");
    cartLink.href = cartUrl;
    cartLink.className = "cv-icon-btn cv-cart-link";
    cartLink.setAttribute("aria-label", "Ver carrito");
    cartLink.innerHTML =
      '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="8" cy="21" r="1"/><circle cx="19" cy="21" r="1"/><path d="M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-7.43H5.12"/></svg>' +
      '<span class="cv-cart-badge' +
      (cartCount > 0 ? "" : " is-empty") +
      '">' +
      cartCount +
      "</span>";

    searchBtn.addEventListener("click", function (e) {
      e.stopPropagation();
      var open = popover.classList.toggle("is-open");
      searchBtn.setAttribute("aria-expanded", String(open));
      if (open) {
        var inp = popover.querySelector('input[type="search"]');
        if (inp) setTimeout(function () { inp.focus(); }, 30);
      }
    });

    document.addEventListener("click", function (e) {
      if (!wrap.contains(e.target)) {
        popover.classList.remove("is-open");
        searchBtn.setAttribute("aria-expanded", "false");
      }
    });

    wrap.appendChild(searchBtn);
    wrap.appendChild(cartLink);
    wrap.appendChild(popover);
    return wrap;
  }

  function updateBadges(count) {
    cartCount = count;
    var badges = document.querySelectorAll(".cv-cart-badge");
    for (var i = 0; i < badges.length; i++) {
      badges[i].textContent = String(count);
      badges[i].classList.toggle("is-empty", count <= 0);
    }
  }

  function injectHeaderIcons() {
    var menuCartLinks = document.querySelectorAll('header#masthead .menu-item a[href*="/carrito"]');
    for (var m = 0; m < menuCartLinks.length; m++) {
      var li = menuCartLinks[m].closest("li.menu-item");
      if (li) li.style.display = "none";
    }

    var addBtns = document.querySelectorAll("ul.products li.product .add_to_cart_button");
    for (var b = 0; b < addBtns.length; b++) {
      var btnTxt = (addBtns[b].textContent || "").trim();
      if (/^add to cart$/i.test(btnTxt)) {
        addBtns[b].textContent = "Agregar";
      }
    }

    var targets = [
      document.querySelector("#ast-desktop-header .site-header-primary-section-right"),
      document.querySelector("#ast-mobile-header .site-header-primary-section-right"),
    ];
    for (var i = 0; i < targets.length; i++) {
      var target = targets[i];
      if (!target || target.querySelector(".cv-header-actions")) continue;
      target.appendChild(buildActions());
    }

    if (window.jQuery) {
      window.jQuery(document.body).on("added_to_cart", function () {
        updateBadges(cartCount + 1);
      });
      window.jQuery(document.body).on("wc_cart_emptied", function () {
        updateBadges(0);
      });
    }
  }

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", injectHeaderIcons);
  } else {
    injectHeaderIcons();
  }
})();
