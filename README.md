# Tienda Funifay — Integración WooCommerce + Cobravoz CoDi

Tienda en línea de juguetes típicos mexicanos desplegada en **https://tienda.funifay.com**, integrada con el plugin de pagos **Cobravoz CoDi** conectado a un backend serverless en AWS.

## Stack Tecnológico

- **Frontend / E-commerce:** WordPress + WooCommerce (MXN) + tema Astra con diseño retail responsivo.
- **Plugin de Pagos (`cobravoz-codi/`):** PHP (`WC_Payment_Gateway`) que genera cobros CoDi, muestra el QR en la página de confirmación, realiza sondeo de estado cada 5 segundos y expone un endpoint REST (`/wp-json/cobravoz/v1/webhook`) para confirmación instantánea.
- **Backend (AWS):** API Gateway + AWS Lambda (Python) + Amazon DynamoDB + integración con CoDi (Pey).

## Estructura del Repositorio

- `cobravoz-codi/` — Código fuente del plugin WooCommerce (`cobravoz-codi.php` y `README.md`).
- `cobravoz-codi.zip` — Paquete listo para instalar desde WordPress (*Plugins > Subir plugin*).
- `GUIA-INSTALACION.md` — Guía paso a paso de instalación, configuración y contrato de API con AWS Lambda.
- `descripcion-portal-y-guion-demo.md` — Descripción del proyecto y guion de demostración.
