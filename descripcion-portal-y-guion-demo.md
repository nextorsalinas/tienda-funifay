# Textos de Entrega y Guiones Demo — `pey.build` (Hackatón México 2026)

> **Fecha límite oficial:** 15 de diciembre de 2026, 23:59 (CDMX). **Nota:** el formulario de `pey.build` no permite editar después de enviar; verificar URLs y videos públicos antes de presionar Enviar.

---

## Entrega 1 — CobraVoz (Proyecto Principal · Inclusión Financiera por Voz)

- **Título:** `CobraVoz — Cobros y Citas por Voz Serverless en AWS`
- **URL del producto:** https://ijvd64bzfc.execute-api.us-east-2.amazonaws.com
- **Repositorio:** https://github.com/nextorsalinas/micobravoz

### Descripción corta (para el portal, ≤ 600 caracteres — 418 caracteres)
CobraVoz permite a negocios de mostrador agendar citas y generar cobros QR reales de CoDi (vía API de Pey) usando solo la voz. Con Gemini Live y una arquitectura serverless en AWS (CDK, API Gateway, Lambda Python y DynamoDB), cada pago confirmado por webhook firmado actualiza el tablero en vivo y se anuncia por voz sin tocar la pantalla, impulsando la inclusión financiera diaria.

### Instrucciones de prueba
1. Abre https://ijvd64bzfc.execute-api.us-east-2.amazonaws.com en navegador con micrófono (o usa la caja de texto si prefieres probar sin audio).
2. Toca **Hablar** y dicta o escribe una cita con apartado (`"Agenda a María el sábado a las 10 por tinte con $100 de adelanto"`) o un cobro directo (`"Cóbrale $0.01 a Ana por prueba"`).
3. CobraVoz crea el QR de CoDi mediante la API de Pey y lo muestra en pantalla diciendo *"Listo, el QR ya está en pantalla"*.
4. Paga el QR desde la app de tu banco participante con CoDi activado; el webhook firmado (`/webhooks/pey`) marca el cobro pagado en DynamoDB, actualiza **Ingresos / Conceptos / Pendientes** y confirma el pago por voz.

### Guion corto del demo (~90 s)
1. **0–15 s:** Problema en negocios de mostrador: manos ocupadas y miedo a equivocarse tecleando montos o validando transferencias.
2. **15–35 s:** Cita + apartado por voz con Gemini Live → aparece al instante en **Citas** y **Pendientes**.
3. **35–60 s:** Cobro de prueba real (`$0.01`) → QR en pantalla generado vía API de Pey.
4. **60–80 s:** Pago real desde app bancaria → webhook firmado confirma en DynamoDB, suma al tablero y CobraVoz lo anuncia por voz.
5. **80–90 s:** Arquitectura AWS (`AWS CDK`, `API Gateway`, `Lambda Python`, `DynamoDB`).

---

## Entrega 2 — Tienda Funifay (WordPress Bounty · WooCommerce + AWS)

- **Título:** `Bounty WordPress — Tienda Funifay con CobraVoz Pagos QR para WooCommerce`
- **URL del producto:** https://tienda.funifay.com
- **Prueba directa 1 clic (`$0.01`):** https://tienda.funifay.com/?wc-ajax=cobravoz_demo_checkout
- **Repositorio WordPress / Plugin:** https://github.com/nextorsalinas/tienda-funifay
- **Repositorio Backend AWS:** https://github.com/nextorsalinas/micobravoz

### Descripción corta (para el portal, ≤ 600 caracteres — 439 caracteres)
Bounty WordPress: tienda WooCommerce en vivo (https://tienda.funifay.com) integrada con el plugin open source `cobravoz-codi` (compatible con Checkout Blocks y HPOS). Conecta cada pedido con CoDi mediante la API de Pey sobre arquitectura serverless AWS (AWS CDK, Amazon API Gateway, AWS Lambda en Python 3.12 y tabla aislada en Amazon DynamoDB) para generar QRs reales y confirmar órdenes automáticamente por sondeo AJAX y webhook.

### Instrucciones de prueba
1. Entra a https://tienda.funifay.com y haz clic en **`Prueba CoDi $0.01`** (te lleva directo al checkout `/finalizar-compra/` con datos de prueba en español y **`Pagar con CoDi`** seleccionado).
2. Pulsa **`Realizar pedido`**. El plugin llama a `POST /cobros` en AWS Lambda, registra el pedido en la tabla dedicada `TiendaCobrosTable` de DynamoDB y muestra el QR de `$0.01`.
3. Escanea y paga el QR desde un banco participante con CoDi activado; en ~3 segundos la página muestra **`¡Pago CoDi confirmado!`** y la orden queda marcada como pagada en WooCommerce.

### Guion corto del demo (~90 s)
1. **0–15 s:** Presentación de `tienda.funifay.com` (WordPress + WooCommerce 11.3 + Checkout Blocks + HPOS) y botón **`Prueba CoDi $0.01`**.
2. **15–35 s:** Flujo directo al checkout en español ya prellenado; clic en **`Realizar pedido`**.
3. **35–60 s:** Arquitectura en la nube: `AWS CDK` + `API Gateway` + `Lambda Python` + `DynamoDB` (`TiendaCobrosTable` aislada) + `API de Pey`.
4. **60–90 s:** Pago real de `$0.01` desde app bancaria → confirmación automática en la página de gracias y orden pagada en **WooCommerce > Pedidos**.

---

## Declaración de Componentes de IA y Terceros (para ambos envíos)

- **Infraestructura AWS (`us-east-2`):** AWS CDK (`CobraVozStack`), Amazon API Gateway (HTTP API), AWS Lambda (Python 3.12 + FastAPI + Mangum), Amazon DynamoDB (`CobrosTable`, `CitasTable` y `TiendaCobrosTable` en modo `PAY_PER_REQUEST`).
- **Pagos:** CoDi integrado mediante la API oficial de Pey y verificación criptográfica Standard Webhooks (`whsec_`). *Proyectos independientes no afiliados ni respaldados oficialmente por Banco de México o Pey.*
- **IA Generativa:** Google Gemini Live (tokens efímeros para voz en tiempo real en CobraVoz) y asistencia de IA en desarrollo e imágenes demostrativas del catálogo de juguetes artesanales.
- **Seguridad:** cero secretos, llaves o tokens en los repositorios; variables sensibles gestionadas únicamente en entorno local/AWS Lambda.
