# CobraVoz Pagos QR para WooCommerce (v1.2.10)

Pasarela de pago CoDi vía Pey para WooCommerce impulsada por el backend de **CobraVoz en AWS** (AWS CDK + API Gateway + Lambda Python + DynamoDB).

En el checkout (tanto **WooCommerce Checkout Blocks** moderno como checkout clásico y **HPOS**) aparece **"Pagar con CoDi"**, traduce al español los textos del bloque de checkout y prellena datos de prueba en México (`demo@funifay.com`, `Ana García`, `Av. Reforma 222`, `CDMX 06600`) para que la tienda quede lista para pagar con un clic.

## Instalación rápida

1. WordPress > Plugins > Añadir nuevo > Subir plugin > elige `cobravoz-codi.zip` > Instalar > Activar.
2. WooCommerce > Ajustes > Pagos > **CobraVoz (CoDi vía Pey)**: actívalo y pega la URL base de tu API de AWS (`https://ijvd64bzfc.execute-api.us-east-2.amazonaws.com`).
3. Haz una compra de prueba (`$0.01`) y paga el QR desde tu app bancaria.

Guía completa paso a paso: ver `GUIA-INSTALACION.md`.

## Contrato con la API de AWS Lambda

### 1. Crear cobro

```
POST {api_url}/cobros
Content-Type: application/json
Authorization: Bearer <token>        (opcional si WOOCOMMERCE_API_TOKEN está configurado)

{
  "monto": 250.00,
  "concepto": "Pedido #12",
  "referencia": "WC-12-ABC123"
}
```

Respuesta (`200`):

```json
{
  "id": "...",
  "referencia": "WC-12-ABC123",
  "codi_qr_id": "...",
  "num_ref": "12345",
  "estado": "pendiente",
  "qr_url": "https://ijvd64bzfc.execute-api.us-east-2.amazonaws.com/cobros/WC-12-ABC123/qr.png",
  "qr_payload": "{...}"
}
```

### 2. Consultar estado (sondeo)

```
GET {api_url}/cobros/{referencia}/estado
```

### 3. Webhook hacia la tienda (opcional, recomendado)

```
POST https://tienda.funifay.com/wp-json/cobravoz/v1/webhook
Content-Type: application/json
X-Cobravoz-Secret: <WOOCOMMERCE_WEBHOOK_SECRET>

{
  "referencia": "WC-12-ABC123",
  "estado": "pagado"
}
```
