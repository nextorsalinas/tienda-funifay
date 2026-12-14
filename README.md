# Tienda Funifay — CobraVoz Pagos QR para WooCommerce (`WordPress Bounty · pey.build`)

> **Pagos digitales reales con CoDi (vía API de Pey) en WooCommerce en 1 clic**: sin comisiones de tarjeta, sin teclear CLABEs, con QR en pantalla, checkout en español listo para probar por **$0.01 MXN** y confirmación automática respaldada por infraestructura serverless en **AWS**.

- **Tienda en vivo:** https://tienda.funifay.com
- **Prueba directa en 1 clic (`$0.01 MXN`):** https://tienda.funifay.com/?wc-ajax=cobravoz_demo_checkout
- **Backend AWS (CDK + Lambda + DynamoDB):** https://github.com/nextorsalinas/micobravoz

---

## Arquitectura End-to-End

```mermaid
flowchart LR
    C["Cliente / WooCommerce Blocks (v1.2.6)"] -->|"1. POST /cobros"| APIGW["Amazon API Gateway (HTTP API)"]
    APIGW --> L["AWS Lambda (Python 3.12 · FastAPI + Mangum)"]
    L -->|"2. Genera QR CoDi"| PEY["API de Pey (CoDi)"]
    L -->|"3. Persiste orden"| DDB["Amazon DynamoDB (TiendaCobrosTable aislada)"]
    L -->|"4. Sirve /cobros/{ref}/qr.png"| C
    PEY -->|"5. Webhook firmado (Standard Webhooks)"| APIGW
    L -->|"6a. Relay REST /wp-json/cobravoz/v1/webhook"| WP["WordPress / WooCommerce HPOS"]
    C -->|"6b. Sondeo AJAX cada 3s + check inicial"| WP
```

---

## Stack Tecnológico

| Capa | Tecnología | Rol en la arquitectura |
|---|---|---|
| **E-commerce / CMS** | WordPress + WooCommerce `11.3` (`Checkout Blocks` + `HPOS`) | Tienda retail mexicana y pasarela nativa `WC_Gateway_Cobravoz_Codi` (`v1.2.6`) |
| **Infraestructura como Código** | **AWS CDK** (`infra/cobravoz_stack.py`, `us-east-2`) | Despliegue reproducible de API, Lambda, permisos IAM y tablas |
| **API Serverless** | **Amazon API Gateway (HTTP API)** + **AWS Lambda (Python 3.12 · FastAPI + Mangum)** | Crea cobros, genera/sirve el QR como PNG HTTPS real (`image/png`) y expone estado |
| **Base de Datos** | **Amazon DynamoDB** (`PAY_PER_REQUEST`, `TiendaCobrosTable`) | Tabla dedicada con GSIs `codi_qr_id-index` y `external_ref-index`, físicamente aislada del salón CobraVoz |
| **Pagos y Conciliación** | **CoDi vía API de Pey** + **Standard Webhooks (`whsec_`)** | Cobro bancario instantáneo y verificación criptográfica `webhook-id` / `webhook-timestamp` / `v1` |

---

## Qué hace especial al plugin `cobravoz-codi` (`v1.2.6`)

- **Compatible con WooCommerce moderno:** integración oficial con **Checkout Blocks** (`assets/blocks.js`) y **HPOS** (`custom_order_tables`).
- **Demo sin fricción en 1 clic (`assets/demo-direct.js`):** cualquier botón demo agrega el producto de `$0.01 MXN` (`FUNI-DEMO-001`) sin caché vía `wc-ajax=cobravoz_demo_checkout` y lleva directo a `/finalizar-compra/`.
- **Checkout 100% en español y prellenado (`assets/checkout-es.js`):** traduce bloques en tiempo real, expande automáticamente la dirección de facturación y prellena datos de México (`Estado = Ciudad de México`).
- **Confirmación infalible en la página de gracias:** hooks registrados a nivel raíz (`admin-ajax.php` cada `3s` + verificación inicial al cargar + endpoint REST `/wp-json/cobravoz/v1/webhook`), marcando el pedido en `processing` automáticamente.
- **QR servido directo desde Lambda:** `GET /cobros/{referencia}/qr.png` entrega binario PNG válido para evitar bloqueo de `data:image` en `esc_url_raw()`.

---

## Cómo probarlo en vivo (`$0.01 MXN`)

1. Abre **https://tienda.funifay.com** y pulsa **`Prueba CoDi $0.01`** (o **`Demo CoDi $0.01 →`**).
2. Aterrizas directo en **`/finalizar-compra/`** con la dirección desplegada en español y **`Pagar con CoDi`** seleccionado; pulsa **`Realizar pedido`**.
3. Escanea el QR de `$0.01 MXN` desde la app de tu banco con CoDi activado: en ~2–3 segundos verás **`"¡Pago CoDi confirmado!"`** en pantalla y el pedido pasará a pagado en WooCommerce.

---

## Contrato API del Plugin con AWS Lambda

- `POST {api_url}/cobros` — Recibe `{ monto, concepto, referencia }` y devuelve `{ id, referencia, codi_qr_id, num_ref, estado, qr_url, qr_payload }`.
- `GET {api_url}/cobros/{referencia}/qr.png` — Devuelve imagen `image/png` real del QR CoDi.
- `GET {api_url}/cobros/{referencia}/estado` — Devuelve `{ referencia, estado, codi_qr_id, transaction_id, paid_at }`.
- `POST https://tienda.funifay.com/wp-json/cobravoz/v1/webhook` — Notificación push opcional (`X-Cobravoz-Secret`).

---

## Estructura del Repositorio

- [`cobravoz-codi/`](cobravoz-codi/) — Código fuente del plugin WooCommerce `v1.2.6` (`cobravoz-codi.php`, `assets/blocks.js`, `assets/checkout-es.js`, `assets/demo-direct.js`, `README.md`).
- [`cobravoz-codi.zip`](cobravoz-codi.zip) — Paquete listo para subir e instalar en WordPress (*Plugins > Subir plugin*).
- [`GUIA-INSTALACION.md`](GUIA-INSTALACION.md) — Guía paso a paso de configuración y pruebas.
- [`descripcion-portal-y-guion-demo.md`](descripcion-portal-y-guion-demo.md) — Textos de entrega y guion demo para `pey.build`.

---

> *Proyecto independiente desarrollado para el Hackatón México 2026 (`pey.build` — WordPress Bounty) que utiliza pagos con CoDi integrados mediante la API de Pey. No es un producto oficial de Banco de México ni de Pey.*
