# Cobravoz CoDi para WooCommerce

Plugin de pasarela de pago para WooCommerce que cobra con **CoDi** usando la API de Cobravoz (AWS API Gateway + Lambda en Python + API de Pey).

En el checkout aparece **"Pagar con CoDi"**. Al confirmar la compra, el plugin le pide un QR a tu API, la tienda lo muestra en la página de gracias, el cliente lo escanea con la app de su banco y la orden se marca **pagada** sola, por sondeo de estado y/o por webhook.

Proyecto para el bounty de WordPress del Hackatón México 2026 de Pey. El mismo motor de cobro de Cobravoz (citas y cobros por voz para negocios de servicios), con una segunda puerta de entrada: tiendas WooCommerce.

## Instalación rápida

1. WordPress > Plugins > Añadir nuevo > Subir plugin > elige `cobravoz-codi.zip` > Instalar > Activar.
2. WooCommerce > Ajustes > Pagos > **Cobravoz CoDi**: actívalo y pega la URL base de tu API de AWS.
3. Haz una compra de prueba y paga el QR.

Guía completa paso a paso: ver `GUIA-INSTALACION.md` (junto a este plugin, en la carpeta de entrega).

## Contrato de la API que tu Lambda debe cumplir

Todo es configurable en los ajustes del plugin (URL base, rutas y token), por si tu API ya usa otros nombres.

### 1. Crear cobro

```
POST {api_url}/cobros
Content-Type: application/json
Authorization: Bearer <token>        (solo si configuraste token)

{
  "monto": 250.00,
  "concepto": "Pedido #12",
  "referencia": "WC-12-ABC123"
}
```

Respuesta (200):

```json
{ "qr_url": "https://.../qr.png" }
```

o bien:

```json
{ "qr_payload": "cadena CoDi que se convierte en QR" }
```

Notas:

- `referencia` la genera el plugin y es única por orden. Guárdala en tu Lambda/DynamoDB junto al cobro de Pey: es la llave para conciliar el pago después.
- También se acepta la respuesta anidada en `data` (`{"data": {"qr_url": ...}}`) y el campo `qr` como URL o como payload, por si tu Lambda ya responde así.
- Si devuelves `qr_payload`, el plugin genera la imagen del QR con un servicio público (api.qrserver.com). Puedes cambiarlo con el filtro `cobravoz_qr_image_url`. Si prefieres no depender de terceros, devuelve `qr_url` con la imagen generada por tu propio backend.

### 2. Consultar estado (sondeo)

```
GET {api_url}/cobros/{referencia}/estado
Authorization: Bearer <token>        (solo si configuraste token)
```

Respuesta (200):

```json
{ "estado": "pagado" }
```

o

```json
{ "estado": "pendiente" }
```

La página de gracias pregunta cada 5 segundos (hasta 10 minutos). En cuanto respondas `"pagado"`, la orden pasa a pagada con `payment_complete()`. También se aceptan `paid`, `completado`, `completed` y `success` como sinónimos de pagado.

### 3. Webhook hacia la tienda (opcional, recomendado)

Cuando Pey te avise por su webhook que el pago entró, tu Lambda puede avisarle a la tienda directamente, sin esperar al sondeo:

```
POST https://tienda.funifay.com/wp-json/cobravoz/v1/webhook
Content-Type: application/json
X-Cobravoz-Secret: <el secreto que pongas en los ajustes del plugin>

{
  "referencia": "WC-12-ABC123",
  "estado": "pagado"
}
```

Respuesta: `{ "ok": true, "order_id": 12, "estado": "processing" }`.

Si configuras un secreto en el plugin, el webhook sin ese encabezado se rechaza. Si lo dejas vacío, se acepta sin validar (cómodo para pruebas, no ideal en producción).

## Cómo fluye todo

1. Cliente compra en WooCommerce y elige **Pagar con CoDi**.
2. Plugin → `POST /cobros` a tu API en AWS → tu Lambda crea el QR con la API de Pey.
3. La orden queda **en espera** (`on-hold`) con la referencia y el QR guardados en metadatos (`_cobravoz_referencia`, `_cobravoz_qr_url` / `_cobravoz_qr_payload`).
4. Página de gracias muestra el QR y sondea `GET /cobros/{referencia}/estado` cada 5 s.
5. Cliente paga desde su banco; Pey avisa a tu Lambda por webhook.
6. La tienda se entera por el sondeo o por tu webhook a `/wp-json/cobravoz/v1/webhook`, y la orden se marca pagada.

## Requisitos

- WordPress 6.0+, WooCommerce 7.0+, PHP 7.4+.
- Tu API de AWS pública por HTTPS (API Gateway + Lambda en Python, desplegado con CDK para el bounty).
- Cuenta de Pey con API key en variables de entorno de tu Lambda. **Nunca** pongas la API key de Pey en el plugin ni en el repo: el plugin solo habla con tu API, y tu API habla con Pey.

## Seguridad básica incluida

- Nonce + llave de orden en la consulta AJAX de estado (nadie puede consultar órdenes ajenas).
- Secreto opcional compartido para el webhook entrante.
- Sanitización de entradas y escape de salidas en todo el plugin.
- Sin credenciales reales en el código: URL, rutas, token y secreto viven en los ajustes de WooCommerce.
