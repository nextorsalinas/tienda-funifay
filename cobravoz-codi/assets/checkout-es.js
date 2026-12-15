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
    "Delivery": "Envío",
    "PRODUCT": "PRODUCTO",
    "Product": "Producto",
    "CART TOTALS": "TOTAL DEL CARRITO",
    "Cart totals": "Total del carrito",
    "Subtotal": "Subtotal",
    "Estimated total": "Total estimado",
    "Proceed to Checkout": "Finalizar compra",
    "Your cart is currently empty!": "¡Tu carrito está vacío!",
    "Browse store": "Explorar tienda",
    "New in store": "Novedades en la tienda",
    "Home": "Inicio",
    "Add to cart": "Agregar al carrito",
    "Category:": "Categoría:",
    "Categories:": "Categorías:",
    "Description": "Descripción",
    "There are no reviews yet.": "Todavía no hay reseñas.",
    "Your rating": "Tu calificación",
    "Your review": "Tu reseña",
    "Name": "Nombre",
    "Email": "Correo electrónico",
    "Submit": "Enviar",
    "Related products": "Productos relacionados",
    "Quantity": "Cantidad",
    "Remove item": "Eliminar producto",
    "Remove": "Eliminar",
    "Powered by": "Impulsado por",
    "Astra WordPress Theme": "Juguetería Mexicana Funifay",
    "Thank you. Your order has been received.": "Paga ahora y tu pedido llegará mañana a tu domicilio.",
    "ORDER NUMBER:": "CLIENTE:",
    "Order number:": "Cliente:",
    "DATE:": "FECHA:",
    "Date:": "Fecha:",
    "TOTAL:": "TOTAL:",
    "Total:": "Total:",
    "PAYMENT METHOD:": "MÉTODO DE PAGO:",
    "Payment method:": "Método de pago:",
    "Order details": "Detalles del pedido",
    "Subtotal:": "Subtotal:",
    "Shipping:": "Envío:"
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
        continue;
      }
      if (/^Reviews \((\d+)\)$/.test(trimmed)) {
        node.nodeValue = raw.replace(/Reviews \((\d+)\)/, "Reseñas ($1)");
        continue;
      }
      if (trimmed.indexOf("Be the first to review ") === 0) {
        node.nodeValue = raw.replace("Be the first to review ", "Sé el primero en opinar sobre ");
        continue;
      }
      if (trimmed.indexOf("Your rating") === 0) {
        node.nodeValue = raw.replace("Your rating", "Tu calificación");
        continue;
      }
      if (trimmed.indexOf("Your review") === 0) {
        node.nodeValue = raw.replace("Your review", "Tu reseña");
        continue;
      }
      if (trimmed.indexOf("Powered by") !== -1) {
        node.nodeValue = raw.replace("Powered by", "Impulsado por");
      }
    }

    var orderCustomerEl = document.querySelector(".cobravoz-codi-box[data-customer]");
    if (orderCustomerEl) {
      var customerName = orderCustomerEl.getAttribute("data-customer") || "";
      var orderStrong = document.querySelector("li.woocommerce-order-overview__order strong");
      if (customerName && orderStrong && orderStrong.textContent.trim() !== customerName) {
        orderStrong.textContent = customerName;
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

    var withAria = root.querySelectorAll("[aria-label]");
    for (var k = 0; k < withAria.length; k++) {
      var al = withAria[k].getAttribute("aria-label") || "";
      if (al.indexOf("Reduce quantity of ") === 0) {
        withAria[k].setAttribute("aria-label", al.replace("Reduce quantity of ", "Reducir cantidad de "));
      } else if (al.indexOf("Increase quantity of ") === 0) {
        withAria[k].setAttribute("aria-label", al.replace("Increase quantity of ", "Aumentar cantidad de "));
      } else if (al.indexOf("Remove ") === 0 && al.indexOf(" from cart") !== -1) {
        withAria[k].setAttribute(
          "aria-label",
          al.replace("Remove ", "Eliminar ").replace(" from cart", " del carrito")
        );
      } else if (al === "View full-screen image gallery") {
        withAria[k].setAttribute("aria-label", "Ver galería en pantalla completa");
      } else if (al === "Product quantity") {
        withAria[k].setAttribute("aria-label", "Cantidad del producto");
      } else if (al.indexOf("Add to cart:") === 0) {
        withAria[k].setAttribute("aria-label", al.replace("Add to cart:", "Agregar al carrito:"));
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
    var cfg = window.cobravozCheckoutDemo || {};
    var isCheckout = !!cfg.isCheckout || !!document.querySelector(".wp-block-woocommerce-checkout");
    var container = document.querySelector(".wp-block-woocommerce-checkout, .wp-block-woocommerce-cart") || document.body;

    function tick() {
      if (isCheckout) {
        expandBillingAddress();
      }
      translateNode(container);
      if (container !== document.body) {
        translateNode(document.querySelector("footer") || document.body);
      }
      if (isCheckout) {
        applyDemoPrefill();
      }
    }

    tick();

    var observer = new MutationObserver(tick);
    observer.observe(container, { childList: true, subtree: true });

    [250, 700, 1400, 2200].forEach(function (delay) {
      setTimeout(tick, delay);
    });
  }

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", boot);
  } else {
    boot();
  }
})();
