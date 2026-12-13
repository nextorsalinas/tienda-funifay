# VozCoDi — descripción para el portal y guion del demo

Borrador listo para pegar/ajustar. No es la entrega final: faltan los enlaces reales del repo y del demo.
Cierre único confirmado por el portal (revisado 8 dic 2026): postulación y entrega cierran el mismo día, 15 de diciembre de 2026, 23:59, hora de Ciudad de México. Ganadores: 19 de diciembre de 2026. Las fechas 10 y 12 dic de la prensa original quedaron desactualizadas.

## Descripción corta para el portal (máx. 600 caracteres — esta tiene 451)

VozCoDi: citas y cobros por voz para negocios de servicios —estéticas, barberías, salones y más—. Con un solo micrófono, la dueña agenda y cobra sin tocar la pantalla: dice 'agenda a María el sábado a las 10 por tinte' o 'cóbrale $250', y la app genera el QR de CoDi con la API de Pey, lo manda por WhatsApp y confirma el pago por webhook. Apartados, pendientes y total del día en un tablero. Inclusión financiera para quien batalla con la tecnología.

## Descripción propuesta para el portal

**VozCoDi — citas y cobros por voz con CoDi para negocios de servicios**

Un solo micrófono para toda la jornada del negocio: la dueña agenda y cobra sin tocar la pantalla. Dice “agenda a María el sábado a las 10 por tinte” y la cita queda creada; dice “cóbrale $250” y VozCoDi genera el QR de CoDi con la API de Pey, se lo manda a la clienta por WhatsApp y confirma el pago con un webhook, sin que nadie tenga que teclear montos ni confirmar transferencias a mano.

También sirve para apartados: “cóbrale $100 de apartado a María para el sábado” — la cita queda con su depósito.

Al cierre del día, la dueña ve en un tablero cuánto entró, qué quedó pagado y qué sigue pendiente, y en la pestaña de Citas quién viene mañana.

**Finalidad:** inclusión financiera para personas a las que la tecnología se les dificulta. El caso real detrás del demo: mi esposa siempre quiere que yo le haga los cobros a su cuenta; con VozCoDi ella solo dicta el cobro y el dinero cae a la cuenta vinculada en Pey, con las manos ocupadas y sin buscar opciones en menús.

**Recorrido completo**
1. Voz (5–15 s): “agenda a María el sábado a las 10 por tinte” — la cita queda creada.
2. Voz: “cóbrale $100 de apartado a María para el sábado” — el depósito queda ligado a la cita.
3. Voz: “cóbrale $250 a María por el tinte” — transcripción y extracción de monto, cliente y concepto.
4. QR de CoDi generado con la API de Pey.
5. QR enviado a la clienta por WhatsApp.
6. Pago desde la app de su banco (banco participante con CoDi activado; no todas las apps leen QR de CoDi).
7. Webhook de Pey confirma el pago y el cobro queda marcado como pagado.
8. Tablero: cobros del día, pagados, pendientes y total; pestaña Citas: quién viene mañana y con qué apartado.

**Stack:** Python + FastAPI, voz con Gemini Live, Supabase (tabla de cobros), API de Pey, WhatsApp y despliegue en Cloud Run.

**Enlaces (llenar al entregar)**
- Repo: [PENDIENTE]
- Demo (video): [PENDIENTE]

## Guion corto del demo (video, ~90 s)

1. **0–10 s — El problema.** En un negocio de servicios, la agenda y los cobros se llevan a mano o en mil apps. Texto en pantalla: “Agendar y cobrar sin teclear”.
2. **10–25 s — Una cita por voz.** Dicta: “agenda a María el sábado a las 10 por tinte”. Se ve la cita creada en la pestaña de Citas.
3. **25–45 s — Un cobro por voz.** Dicta: “cóbrale $250 a María por el tinte”. Se ve la transcripción y los datos extraídos, se genera el QR de CoDi con Pey y llega al WhatsApp de la clienta.
4. **45–65 s — Pago confirmado.** La clienta paga desde su banco; entra el webhook y el cobro cambia a “pagado”.
5. **65–90 s — Cierre del día.** Tablero con total del día y pendientes, y la agenda de mañana. Cierre hablado: “Para quien atiende todos los días y no vive en el teléfono: dictas la cita, dictas el cobro y queda confirmado solo”.

**Nota honesta para el demo:** la clienta necesita cuenta en un banco participante, la app de su banco y CoDi activado. El QR por WhatsApp le pone el pago enfrente, sin buscar la opción en el menú.

## Lo que falta, en orden (actualizado 9 dic 22:30)

1. [ ] Ensayo completo del flujo por voz en la app: agendar cita → apartado → cobro → QR → pago → webhook → pagado. (Pestaña de Citas ya verificada en la demo pública el 10 dic: Cobrar/CobraVoz, Citas, Ingresos, Conceptos y Pendientes, sin Apartados y con la fecha correcta; falta solo el ensayo completo de voz a pagado, programado para el sábado 12 dic en la estética.)
2. [ ] Grabar el video del demo (guion de ~90 s listo, máx. 4 min) y subirlo como público.
3. [ ] Confirmar el proyecto creado en pey.build (Equipo Personal, Título VozCodi, descripción nueva de 451 caracteres).
4. [ ] Repo público o .zip con el código; pegar su enlace y el del demo en el portal.
5. [ ] Instrucciones de prueba + declaración de IA y componentes externos + lista final del equipo en el portal.
6. [ ] Solicitar ambiente productivo a Pey si aún no está pedido (atienden por orden de llegada, sin garantía antes del cierre).
7. [ ] Revisión final de todo en el portal antes del 15 dic 23:59 CDMX.

**Ya hecho**
- [x] Micrófono/voz funcionando (verificado por él y en registros 9 dic noche; error 404 desaparecido).
- [x] API de Pey verificada (9 dic noche).
- [x] Demo pública desplegada: https://cobravoz-5xu652u6ya-uc.a.run.app/ (disponible hasta el 31 ene 2027).
- [x] Descripción del portal reescrita (451 caracteres) y guion del demo actualizado (citas + cobros por voz).

**Notas**
- API key de Pey solo en variables de entorno; nunca en el repo, en prompts ni en la descripción.
- RFC: NO es requisito para competir. Solo podrían pedirlo después para verificar y entregar premios (15 días para entregarlo).

## Calendario acordado (8–15 dic)

- 8 dic: API key de Pey + prueba de $0.01 + repo.
- 9 dic: backend (QR + webhook) y voz.
- 10 dic: pausa — Supabase x Claude Build Day (VoicePharma).
- 11 dic: WhatsApp + Supabase + tablero.
- 12 dic: prueba completa con la estética.
- 13 dic: grabar el demo.
- 14 dic: pulir y descripción (este texto ya está borrador).
- 15 dic: entrega en el portal antes de las 23:59 (hora CDMX).

## Instrucciones de prueba (para pegar en el portal)

1. Abre la demo pública: https://cobravoz-5xu652u6ya-uc.a.run.app/ (disponible hasta el 31 ene 2027).
2. En la pestaña **Cobrar**, toca "Activar micrófono de CobraVoz" y acepta el permiso de micrófono.
3. Dicta una cita: "agenda a María el sábado a las 10 por tinte". La cita aparece en la pestaña **Citas**.
4. Dicta un apartado: "cóbrale $100 de apartado a María para el sábado". El depósito queda ligado a la cita.
5. Dicta un cobro: "cóbrale $250 a María por el tinte". La app genera el QR de CoDi con la API de Pey.
6. Paga el QR desde la app de un banco participante con CoDi activado (monto de prueba $0.01 si se usa el modo de prueba de Pey). El webhook confirma y el cobro pasa a "pagado".
7. Revisa el total del día en **Cobrar/Ingresos** y los pendientes en **Pendientes**.

Nota para el evaluador: el pago real requiere cuenta en banco participante con CoDi; si solo quieres ver el flujo, los pasos 1–5 muestran cita, apartado y generación del QR sin pagar.

## Declaración de componentes de IA y externos

- **Voz en vivo:** Google Gemini Live (transcripción y extracción de intención: cita, apartado o cobro). La clave va solo en variables de entorno del servicio.
- **Pagos CoDi:** API de Pey (generación del QR y webhook de confirmación). La API key va solo en variables de entorno; nunca en el repo.
- **Datos:** Supabase (tabla de cobros/citas; datos de demostración).
- **Mensajería:** envío del QR por WhatsApp (enlace de pago/compartir; sin credenciales en el código).
- **Despliegue:** Python + FastAPI en Cloud Run.
- **Desarrollo:** código construido con apoyo de asistentes de IA (Muse Spark) bajo dirección del autor; el posicionamiento, los textos y las pruebas son del autor. Sin datos reales de clientes: el caso del demo usa datos ficticios (María, servicios de estética con precios de ejemplo).

## Lista del equipo (para el portal)

- Equipo: Personal
- Integrante: Nestor Alonso Salinas Salazar — desarrollo, voz, integración Pey/Supabase y demo.

## Plan 13-15 dic (acordado 12 dic noche)

Contexto verificado el 12 dic en el portal: el proyecto se llama **Cobravoz** (Personal, "Sin enviar"), con la descripción corta original. El formulario de envío solo pide URL del producto, URL del demo o video e instrucciones opcionales; no hay selector de categoría/bounty, así que el bounty se declara en título, descripción e instrucciones. **Ojo:** el formulario de envío dice "Una vez enviado, ya no podrás editar el proyecto", así que no se envía nada hasta tener todo listo. El backend ya está clonado a AWS (API Gateway) y la app carga; Gemini Live en el clon aún no se prueba desde el teléfono. El plugin de WooCommerce ya quedó construido en `plugin-woocommerce/` (zip listo para subir + guía de instalación).

- [ ] **Domingo 13 dic** (puesto 10:00–18:00; antes o en la noche): pulir Cobravoz, actualizar la descripción del portal con el texto nuevo de 451 caracteres, grabar el video de Cobravoz con el guion de ~90 s y subirlo a YouTube como público. **Sin enviar todavía** (el envío puede ser definitivo).
- [ ] **Lunes 14 dic**: montar tienda.funifay.com en Hostinger (WordPress + WooCommerce), instalar el plugin `cobravoz-codi.zip`, configurarlo con la URL de la API de AWS, compra de prueba pagando el QR por $0.01, grabar el segundo video (flujo de la tienda) y crear el segundo proyecto en el portal para el bounty, declarando "Bounty WordPress" y el stack (AWS CDK + Lambda Python + API Gateway + DynamoDB) en título, descripción e instrucciones.
- [ ] **Martes 15 dic**: revisión final de ambos proyectos y enviarlos con margen, antes de las 23:59 CDMX. No dejarlo a última hora.
