(function () {
  if (!window.wc || !window.wc.wcBlocksRegistry || !window.wc.wcSettings || !window.wp) {
    return;
  }

  var registerPaymentMethod = window.wc.wcBlocksRegistry.registerPaymentMethod;
  var getSetting = window.wc.wcSettings.getSetting;
  var createElement = window.wp.element.createElement;
  var decodeEntities = window.wp.htmlEntities.decodeEntities;

  var settings = getSetting("cobravoz_codi_data", {});
  var title = decodeEntities(settings.title || "Pagar con CoDi");
  var description = decodeEntities(
    settings.description || "Escanea el QR con la app de tu banco y paga al instante, sin teclear datos."
  );

  var Label = function (props) {
    var PaymentMethodLabel = props.components.PaymentMethodLabel;
    return createElement(PaymentMethodLabel, { text: title });
  };

  var Content = function () {
    return createElement("p", null, description);
  };

  registerPaymentMethod({
    name: "cobravoz_codi",
    label: createElement(Label, null),
    content: createElement(Content, null),
    edit: createElement(Content, null),
    canMakePayment: function () {
      return true;
    },
    ariaLabel: title,
    supports: {
      features: settings.supports || ["products"],
    },
  });
})();
