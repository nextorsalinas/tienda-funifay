# Memorify — Proyecto `tienda.funifay.com` (Cobravoz CoDi + WooCommerce)

Última actualización: 2026-12-13

---

## 1. Resumen del estado actual
- **Estado:** Tienda en línea **en vivo y pública** (`HTTP 200`, modo *Próximamente* desactivado).
- **Pasos completados de `GUIA-INSTALACION.md`:** Pasos 1, 2, 3, 4 y 6 (parcial/mejorado con tienda real de juguetes mexicanos + producto demo `$0.01`).
- **Pendiente principal:**
  1. **Paso 5:** Configurar la pasarela **Cobravoz CoDi** en `WooCommerce > Ajustes > Pagos` con la URL de API Gateway (AWS), rutas y secreto del webhook.
  2. **Paso 7:** Hacer compra de prueba real en ventana de incógnito con el producto de `$0.01 MXN` (`Juguete Demo CoDi`), pagar el QR con app bancaria y confirmar que la orden pase de **En espera** a **Procesando**.
  3. Mantener el sitio activo hasta el **31 de enero de 2027** (requisito del bounty).

---

## 2. Datos de Hostinger y WordPress
- **Dominio / Tienda:** `https://tienda.funifay.com`
- **Hostinger:**
  - `order_id`: `1008974200`
  - `username`: `u793097002`
  - `root_directory`: `/home/u793097002/domains/tienda.funifay.com/public_html`
  - **API Hostinger:** Se usa con Bearer Token en `https://developers.hostinger.com/api/hosting/v1/...` (por seguridad, no se guarda el token en este archivo).
  - **Nota MCP:** `hostinger` (`https://mcp.hostinger.com`) está en `~/.gemini/config/mcp_config.json`, pero si no carga en CLI se puede operar directo vía REST API de Hostinger + TUS upload (`POST /api/hosting/v1/files/upload-urls`).
- **WordPress (`es_MX`):**
  - **ID de instalación (software):** `32044933`
  - **Admin URL:** `https://tienda.funifay.com/wp-admin`
  - **Usuario:** `admin`
  - **Contraseña:** *(guardada fuera del repo por seguridad; puedes restablecerla en WordPress o pedirla en tu historial local)*
  - **Correo:** `admin@funifay.com`
- **Tema activo:** `astra` (gratuito, con diseño retail moderno estilo Walmart Online y paleta típica mexicana **Azul `#0F4C81` + Morado `#5B21B6` + Amarillo `#FFC220`** verificada con contraste WCAG AA/AAA, manteniendo 100% los mismos productos y textos en español).
- **Plugins activos relevantes:**
  - `woocommerce` (`11.3.2`)
  - `cobravoz-codi` (`1.0.0`, subido desde `cobravoz-codi.zip`)

---

## 3. Configuración de Tienda y Páginas
- **Nombre del sitio:** `Juguetería Mexicana Funifay`
- **Moneda y país:** `MXN` (`$`, `MX:CMX`)
- **Páginas en español:**
  - Portada (`Inicio`): `https://tienda.funifay.com/`
  - Carrito: `https://tienda.funifay.com/carrito/`
  - Finalizar compra: `https://tienda.funifay.com/finalizar-compra/`
  - Mi cuenta: `https://tienda.funifay.com/mi-cuenta/`
- **Menú principal:** `Inicio`, `Tienda`, `Carrito`, `Finalizar compra`

---

## 4. Catálogo actual (Virtuales en MXN, sin envío)

| ID | SKU | Nombre | Precio (MXN) | Categoría | Imagen (Nano Banana) |
|---:|---|---|---:|---|---|
| 26 | `FUNI-BAL-001` | Balero de Madera Artesanal | `$149.00` | `juguetes-tradicionales` | `/wp-content/uploads/nano-toys/balero.jpg` |
| 28 | `FUNI-TRO-002` | Trompo Tradicional de Madera con Cuerda | `$99.00` | `juguetes-tradicionales` | `/wp-content/uploads/nano-toys/trompo.jpg` |
| 30 | `FUNI-LOT-003` | Lotería Mexicana Clásica (10 Tablas y 54 Cartas) | `$189.00` | `juguetes-tradicionales` | `/wp-content/uploads/nano-toys/loteria.jpg` |
| 32 | `FUNI-LEL-004` | Muñeca Lele Otomí Artesanal (25 cm) | `$279.00` | `juguetes-tradicionales` | `/wp-content/uploads/nano-toys/muneca-lele.jpg` |
| 34 | `FUNI-YOY-005` | Yoyo Mexicano de Madera Pintado a Mano | `$119.00` | `juguetes-tradicionales` | `/wp-content/uploads/nano-toys/yoyo.jpg` |
| 24 | `FUNI-DEMO-001` | Juguete Demo CoDi (Prueba $0.01) | `$0.01` | `demo-codi` | PNG generado (`FUNI-DEMO-001`) |

URL directa del producto de prueba `$0.01`:
`https://tienda.funifay.com/product/juguete-demo-codi-prueba-0-01/`

---

## 5. Contrato AWS Lambda ↔ Plugin `cobravoz-codi` (Recordatorio)
- **Crear cobro:** `POST {tu-api}/cobros` → `{ "monto": 0.01, "concepto": "Pedido #12", "referencia": "WC-..." }` → responde `{ "qr_url": "..." }` o `{ "qr_payload": "..." }`.
- **Consultar estado:** `GET {tu-api}/cobros/{referencia}/estado` → responde `{ "estado": "pagado" }` o `{ "estado": "pendiente" }`.
- **Webhook opcional a la tienda:** `POST https://tienda.funifay.com/wp-json/cobravoz/v1/webhook` con header `X-Cobravoz-Secret: <secreto>` y body `{ "referencia": "WC-...", "estado": "pagado" }`.

---

## 6. Archivos locales en esta carpeta
- `GUIA-INSTALACION.md` — Guía completa de instalación y troubleshooting.
- `cobravoz-codi.zip` — Plugin WooCommerce de Cobravoz CoDi.
- `descripcion-portal-y-guion-demo.md` — Descripción del portal y guion de demo.
- `memorify.md` — Este archivo de memoria del proyecto.
