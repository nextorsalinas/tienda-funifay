# Guía de instalación — CobraVoz Pagos QR en WordPress (bounty)

En corto: vas a crear la tienda **tienda.funifay.com** en tu Hostinger, instalar WordPress + WooCommerce, subir el plugin `cobravoz-codi.zip`, conectarlo a tu API de AWS y hacer una compra de prueba pagando el QR por **$0.01**.

Tiempo estimado: 30–45 minutos si todo sale a la primera. Costo extra: $0, entra en tu plan de alojamiento actual.

---

## Paso 1. Crear el subdominio tienda.funifay.com en Hostinger

1. Entra a hPanel de Hostinger.
2. Ve a **Sitios web** (o **Dominios > Subdominios**, según te aparezca).
3. Crea el subdominio **tienda** sobre **funifay.com**. Queda: `tienda.funifay.com`.
4. Espera unos minutos a que se active. Ya usas un subdominio (payasusfiestas.funifay.com), así que tu plan sí los permite.

## Paso 2. Instalar WordPress

1. En hPanel, entra a tu nuevo sitio tienda.funifay.com y busca **Instalador automático** (Auto Installer).
2. Elige **WordPress**, pon un usuario y contraseña de administrador que recuerdes, y tu correo.
3. Instala. Al terminar, entra a `https://tienda.funifay.com/wp-admin` con ese usuario.
4. Revisa que el sitio abra con **https** (candado). Hostinger suele activar el certificado SSL solo; si no, actívalo en hPanel > SSL. Sin https, WooCommerce y los pagos se quejan.

## Paso 3. Instalar WooCommerce

1. En WordPress: **Plugins > Añadir nuevo**, busca **WooCommerce**, instala y activa.
2. Corre el asistente de configuración: país México, moneda **MXN**, y salta lo que no necesites (envíos, impuestos) — para el demo no hacen falta.
3. En **WooCommerce > Ajustes > General**, confirma moneda MXN.

## Paso 4. Subir y activar el plugin CobraVoz Pagos QR

1. **Plugins > Añadir nuevo > Subir plugin**.
2. Elige el archivo **`cobravoz-codi.zip`** y dale **Instalar ahora**.
3. **Activar plugin**.

## Paso 5. Configurar la pasarela con tu API de AWS

1. Ve a **WooCommerce > Ajustes > Pagos**.
2. Busca **CobraVoz (CoDi vía Pey)** y dale **Configurar** (o clic en el nombre).
3. Llena:
   - **Activar**: sí, palomeado.
   - **Título**: `Pagar con CoDi` (ya viene así).
   - **URL base de tu API (AWS)**: tu URL de API Gateway, por ejemplo `https://ijvd64bzfc.execute-api.us-east-2.amazonaws.com` — sin diagonal al final.
   - **Ruta para crear cobro**: `/cobros` (déjala así si tu Lambda cumple el contrato de abajo; si tu ruta es otra, pon la tuya).
   - **Ruta para consultar estado**: `/cobros/{referencia}/estado` (igual: ajústala si tu Lambda usa otra).
   - **Token**: solo si tu Lambda pide uno. Si no, vacío.
   - **Secreto del webhook**: inventa una clave larga y guárdala; tu Lambda la mandará en el encabezado `X-Cobravoz-Secret` cuando avise un pago. Si lo dejas vacío también funciona para pruebas, pero mejor con secreto.
4. **Guardar cambios**.

## Paso 6. Crear un producto de prueba

1. **Productos > Añadir nuevo**.
2. Nombre: algo simple, por ejemplo **"Tinte de prueba"** o **"Producto demo CoDi"**.
3. Precio: para la prueba de pago real pon **0.01** (un centavo). Ojo: algunos bancos o Pey pueden tener monto mínimo; si $0.01 rebota, prueba con $1.00.
4. **Publicar**.
5. Opcional: crea también 2–3 productos con precios normales (corte $200, tinte $250) para que la tienda se vea real en el video. El de $0.01 es el que pagas tú en la prueba.

## Paso 7. Compra de prueba pagando el QR

1. Abre `https://tienda.funifay.com` en una ventana de incógnito (así ves la tienda como cliente, no como admin).
2. Agrega el producto de prueba al carrito y ve a **Finalizar compra**.
3. Llena nombre y correo de prueba, elige **Pagar con CoDi** y dale **Realizar pedido**.
4. Debes llegar a la página de gracias con el **QR de CoDi**, el monto y la referencia (algo como `WC-12-ABC123`).
5. Escanea el QR con la app de tu banco (banco participante con CoDi activado) y paga.
6. La página dice "Esperando tu pago…" y se actualiza sola cada 5 segundos. Al confirmarse, se recarga y muestra **"¡Pago CoDi confirmado!"**.
7. En WordPress > **WooCommerce > Pedidos**, la orden debe pasar de **En espera** a **Procesando** (pagada). Ahí queda la nota con la referencia.

Si eso pasa, ya tienes el bounty funcionando: tienda WooCommerce cobrando con CoDi vía tu backend en AWS.

---

## El contrato que tu Lambda debe cumplir

El plugin habla con tu API así. Si tu Lambda ya responde distinto, tienes dos opciones: ajustar las rutas en los ajustes del plugin, o adaptar tu Lambda a esto (es lo más simple).

### Crear cobro

```
POST {tu-api}/cobros
Content-Type: application/json

{ "monto": 0.01, "concepto": "Pedido #12", "referencia": "WC-12-ABC123" }
```

Tu Lambda crea el QR con la API de Pey usando ese monto y esa referencia (guarda la referencia en DynamoDB junto al cobro, es tu llave para conciliar), y responde:

```json
{ "qr_url": "https://.../qr.png" }
```

o

```json
{ "qr_payload": "cadena CoDi" }
```

### Consultar estado

```
GET {tu-api}/cobros/WC-12-ABC123/estado
```

Respuesta:

```json
{ "estado": "pagado" }
```

o `{ "estado": "pendiente" }` mientras Pey no confirme. Tu Lambda sabe que se pagó porque Pey le avisa por su webhook; guarda ese estado en DynamoDB y respóndelo aquí.

### Avisar a la tienda (opcional, recomendado)

Cuando Pey confirme, tu Lambda puede avisar directo a la tienda, sin esperar el sondeo:

```
POST https://tienda.funifay.com/wp-json/cobravoz/v1/webhook
Content-Type: application/json
X-Cobravoz-Secret: <el secreto de los ajustes>

{ "referencia": "WC-12-ABC123", "estado": "pagado" }
```

Con eso la orden se marca pagada al instante, aunque el cliente ya haya cerrado la página.

### Reglas de oro

- La **API key de Pey** vive solo en variables de entorno de tu Lambda. Nunca en el plugin, nunca en el repo, nunca en la descripción del portal.
- Para el bounty, el despliegue debe ser con **AWS CDK**, Lambdas en **Python** detrás de API Gateway y **DynamoDB** si guardas datos. Ten el repo listo para enseñarlo.
- El enlace de la tienda debe seguir vivo hasta el **31 de enero de 2027**.

---

## Si algo falla, revisa esto primero

| Síntoma | Qué revisar |
|---|---|
| No aparece "Pagar con CoDi" en el checkout | Plugin activado y pasarela activada en WooCommerce > Ajustes > Pagos. Que el producto tenga precio. |
| Al pagar dice "no pudimos conectar" | La URL base de la API está mal escrita o tu API Gateway no responde. Ábrela en el navegador: debe responder algo, no error de DNS. |
| Dice "no pudo generar tu QR" | Tu Lambda respondió error o sin `qr_url`/`qr_payload`. Revisa los logs de la Lambda en CloudWatch y que la ruta `/cobros` exista en API Gateway (método POST). |
| El QR se ve pero el banco no lo lee | El monto o la referencia que mandas a Pey. Prueba primero el mismo QR desde Cobravoz; si ahí sí lee, compara qué manda tu Lambda en cada caso. |
| Pagaste y la orden sigue "En espera" | Tu endpoint de estado sigue diciendo `pendiente`: revisa que el webhook de Pey llegue a tu Lambda y que guardes el estado en DynamoDB. La nota de la orden en WooCommerce te dice qué ha pasado. |
| La página de gracias no muestra QR | La orden se creó pero sin QR guardado: revisa la nota de la orden; ahí el plugin deja escrito el error exacto. |
| Error de certificado / sitio no seguro | Activa SSL en hPanel para tienda.funifay.com y espera a que propague. |
| WordPress pide datos de FTP al subir el plugin | Es permiso de carpetas en Hostinger; casi nunca pasa con el instalador automático. Si pasa, sube el zip desde hPanel > Administrador de archivos a `wp-content/plugins/` y descomprímelo ahí. |

Truco de diagnóstico rápido: en **WooCommerce > Pedidos**, abre la orden de prueba. El plugin deja notas con la referencia y cualquier error de la API. Ahí casi siempre está la respuesta.
