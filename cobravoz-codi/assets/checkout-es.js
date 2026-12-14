(function () {
  var EXACT_MAP = {
    "Contact information": "Información de contacto",
    "Billing address": "Dirección de facturación",
    "Shipping address": "Dirección de envío",
    "Payment options": "Método de pago",
    "Order summary": "Resumen del pedido",
    "Email address": "Correo electrónico",
    "First name": "Nombre",
    "Last name": "Apellido",
    "Country / Region": "País / Región",
    "Country/Region": "País / Región",
    "Street address": "Calle y número",
    "Town / City": "Ciudad",
    "State / County": "Estado",
    "Select a state / county": "Selecciona un estado",
    "Select a country / region": "Selecciona un país",
    "Postcode / ZIP": "Código postal",
    "Phone (optional)": "Teléfono (opcional)",
    "Phone": "Teléfono",
    "+ Add apartment, suite, unit, etc.": "+ Agregar interior, departamento o referencia",
    "Add a note to your order": "Agregar una nota a tu pedido",
    "Add coupons": "Agregar cupón",
    "Place Order": "Realizar pedido",
    "You are currently checking out as a guest.": "Estás comprando como invitado.",
    "Mexico": "México",
    "Return to Cart": "Volver al carrito",
    "Shipping": "Envío",
    "Notes about your order, e.g. special notes for delivery.": "Notas sobre tu pedido (opcional).",
    "Enter code": "Ingresa tu código",
    "Apply": "Aplicar",
    "Free": "Gratis",
    "Edit": "Editar",
    "Use same address for billing": "Usar la misma dirección para facturación",
    "Shipping options": "Opciones de envío",
    "Delivery": "Envío"
  };

  function translateNode(root) {
    if (!root) return;
    var walker = document.createTreeWalker(root, NodeFilter.SHOW_TEXT, null);
    var node;
    while ((node = walker.nextNode())) {
      var raw = node.nodeValue;
      if (!raw) continue;
      var trimmed = raw.trim();
      if (!trimmed) continue;

      if (trimmed.indexOf(", Mexico") !== -1) {
        node.nodeValue = raw.replace(", Mexico", ", México");
        continue;
      }
      if (EXACT_MAP[trimmed]) {
        node.nodeValue = raw.replace(trimmed, EXACT_MAP[trimmed]);
        continue;
      }
      if (trimmed.indexOf("There are no payment methods available") !== -1) {
        node.nodeValue = "No hay métodos de pago activos todavía. Activa CobraVoz en WooCommerce > Ajustes > Pagos.";
        continue;
      }
      if (trimmed.indexOf("By proceeding with your purchase you agree to our") !== -1) {
        node.nodeValue = raw
          .replace("By proceeding with your purchase you agree to our", "Al continuar con tu compra aceptas nuestros")
          .replace("Terms and Conditions", "Términos y Condiciones")
          .replace("Privacy Policy", "Política de Privacidad")
          .replace(" and ", " y ");
        continue;
      }
      if (trimmed === "Terms and Conditions") {
        node.nodeValue = "Términos y Condiciones";
        continue;
      }
      if (trimmed === "and") {
        node.nodeValue = "y";
        continue;
      }
      if (trimmed === "Privacy Policy") {
        node.nodeValue = "Política de Privacidad";
      }
    }

    var btns = root.querySelectorAll("button, input[type='submit']");
    for (var i = 0; i < btns.length; i++) {
      var el = btns[i];
      if (el.tagName === "INPUT" && el.value && EXACT_MAP[el.value.trim()]) {
        el.value = EXACT_MAP[el.value.trim()];
      }
    }

    var withPh = root.querySelectorAll("input[placeholder], textarea[placeholder]");
    for (var j = 0; j < withPh.length; j++) {
      var ph = (withPh[j].getAttribute("placeholder") || "").trim();
      if (EXACT_MAP[ph]) {
        withPh[j].setAttribute("placeholder", EXACT_MAP[ph]);
      }
    }
  }

  var basePrefillApplied = false;
  var stateRetries = 0;
  var expandAttempts = 0;

  function expandBillingAddress() {
    var firstNameEl = document.getElementById("billing-first_name");
    var stateEl = document.getElementById("billing-state");
    var editBtn =
      document.querySelector('.wc-block-components-address-card__edit[aria-controls="billing"]') ||
      document.querySelector("#billing-fields .wc-block-components-address-card__edit") ||
      document.querySelector(".wc-block-checkout__billing-fields .wc-block-components-address-card__edit");

    var fieldsVisible =
      !!(firstNameEl && firstNameEl.offsetParent !== null && stateEl && stateEl.offsetParent !== null);
    var cardVisible = !!(editBtn && editBtn.offsetParent !== null);

    if (fieldsVisible && (!cardVisible || editBtn.getAttribute("aria-expanded") === "true")) {
      expandAttempts = 99;
      return;
    }
    if (expandAttempts >= 12) return;

    if (editBtn && editBtn.getAttribute("aria-expanded") !== "true") {
      expandAttempts += 1;
      editBtn.click();
    }
  }

  function resolveStateCode(demo, stateEl) {
    var targetState = demo.state || "DF";
    if (stateEl && stateEl.options) {
      for (var s = 0; s < stateEl.options.length; s++) {
        var opt = stateEl.options[s];
        if (opt.value === targetState || (opt.textContent || "").indexOf("Ciudad de México") !== -1) {
          return opt.value;
        }
      }
    }
    return targetState;
  }

  function applyDemoPrefill() {
    var cfg = window.cobravozCheckoutDemo;
    if (!cfg || !cfg.prefill || !cfg.address) return;
    if (!window.wp || !window.wp.data || !window.wp.data.dispatch) return;

    var dispatch = window.wp.data.dispatch("wc/store/cart");
    if (!dispatch || typeof dispatch.setBillingAddress !== "function") return;

    var currentBilling = {};
    var currentShipping = {};
    try {
      var select = window.wp.data.select("wc/store/cart");
      if (select && typeof select.getCustomerData === "function") {
        var customerData = select.getCustomerData() || {};
        currentBilling = customerData.billingAddress || {};
        currentShipping = customerData.shippingAddress || {};
      }
    } catch (_) {}

    var demo = cfg.address;
    var billingPatch = {};
    var shippingPatch = {};

    if (!basePrefillApplied) {
      var fields = ["first_name", "last_name", "country", "address_1", "city", "postcode", "phone"];
      if (!currentBilling.email) {
        billingPatch.email = demo.email;
      }
      for (var i = 0; i < fields.length; i++) {
        var k = fields[i];
        if (!currentBilling[k]) billingPatch[k] = demo[k];
        if (!currentShipping[k]) shippingPatch[k] = demo[k];
      }
      basePrefillApplied = true;
    }

    var stateEl = document.getElementById("billing-state");
    var domStateVal = stateEl ? stateEl.value : "";
    var needState = (stateEl && !domStateVal) || (!stateEl && !currentBilling.state);
    if (needState && stateRetries < 15) {
      stateRetries += 1;
      var targetState = resolveStateCode(demo, stateEl);
      billingPatch.country = currentBilling.country || demo.country || "MX";
      billingPatch.state = targetState;
      shippingPatch.country = currentShipping.country || demo.country || "MX";
      shippingPatch.state = targetState;
    }

    try {
      if (Object.keys(billingPatch).length > 0) {
        dispatch.setBillingAddress(billingPatch);
      }
      if (Object.keys(shippingPatch).length > 0 && typeof dispatch.setShippingAddress === "function") {
        dispatch.setShippingAddress(shippingPatch);
      }
    } catch (_) {}
  }

  function boot() {
    var container = document.querySelector(".wp-block-woocommerce-checkout") || document.body;
    expandBillingAddress();
    translateNode(container);
    applyDemoPrefill();

    var observer = new MutationObserver(function () {
      expandBillingAddress();
      translateNode(container);
      applyDemoPrefill();
    });
    observer.observe(container, { childList: true, subtree: true });

    [250, 700, 1400, 2200].forEach(function (delay) {
      setTimeout(function () {
        expandBillingAddress();
        translateNode(container);
        applyDemoPrefill();
      }, delay);
    });
  }

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", boot);
  } else {
    boot();
  }
})();
