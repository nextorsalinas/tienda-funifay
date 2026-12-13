<?php
/**
 * Plugin Name:       Cobravoz CoDi para WooCommerce
 * Plugin URI:        https://pey.build
 * Description:       Pasarela de pago CoDi para WooCommerce. Al pagar, la tienda le pide un QR de CoDi a tu API (AWS Lambda + Pey), el cliente lo escanea con la app de su banco y la orden se marca pagada automáticamente.
 * Version:           1.0.0
 * Author:            Nestor Alonso Salinas Salazar
 * License:           GPL-2.0-or-later
 * Text Domain:       cobravoz-codi
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * WC requires at least: 7.0
 *
 * Contrato con tu API (configurable en WooCommerce > Ajustes > Pagos > Cobravoz CoDi):
 *   Crear cobro:    POST {api_url}/cobros
 *                   JSON de entrada:  { "monto": 250.00, "concepto": "Pedido #12", "referencia": "WC-12-ABC123" }
 *                   JSON de respuesta: { "qr_url": "https://..." }  o  { "qr_payload": "cadena CoDi..." }
 *   Consultar estado: GET {api_url}/cobros/{referencia}/estado
 *                   JSON de respuesta: { "estado": "pagado" }  o  { "estado": "pendiente" }
 *   Webhook (opcional, tu Lambda avisa a la tienda):
 *                   POST {tienda}/wp-json/cobravoz/v1/webhook
 *                   JSON: { "referencia": "WC-12-ABC123", "estado": "pagado" }
 *                   Encabezado: X-Cobravoz-Secret: <el secreto que pongas en los ajustes>
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Acceso directo prohibido.
}

/**
 * Registra la pasarela en WooCommerce.
 */
add_filter( 'woocommerce_payment_gateways', 'cobravoz_codi_registrar_pasarela' );
function cobravoz_codi_registrar_pasarela( $pasarelas ) {
	$pasarelas[] = 'WC_Gateway_Cobravoz_Codi';
	return $pasarelas;
}

/**
 * La clase se define cuando WooCommerce ya cargó.
 */
add_action( 'plugins_loaded', 'cobravoz_codi_iniciar', 11 );
function cobravoz_codi_iniciar() {

	if ( ! class_exists( 'WC_Payment_Gateway' ) ) {
		return; // WooCommerce no está activo; no hacemos nada.
	}

	class WC_Gateway_Cobravoz_Codi extends WC_Payment_Gateway {

		/** @var string URL base de tu API en AWS, sin diagonal al final. */
		private $api_url;

		/** @var string Ruta para crear el cobro, ej. /cobros */
		private $ruta_crear;

		/** @var string Ruta para consultar estado; {referencia} se reemplaza. */
		private $ruta_estado;

		/** @var string Token opcional que se manda como Authorization: Bearer. */
		private $api_token;

		/** @var string Secreto opcional para validar el webhook entrante. */
		private $webhook_secret;

		public function __construct() {
			$this->id                 = 'cobravoz_codi';
			$this->icon               = '';
			$this->has_fields         = false;
			$this->method_title       = __( 'Cobravoz CoDi', 'cobravoz-codi' );
			$this->method_description = __( 'Cobra con QR de CoDi usando tu API de Cobravoz (AWS + Pey). El cliente escanea el QR con la app de su banco y la orden se marca pagada sola.', 'cobravoz-codi' );
			$this->supports           = array( 'products' );

			$this->init_form_fields();
			$this->init_settings();

			$this->title          = $this->get_option( 'title', __( 'Pagar con CoDi', 'cobravoz-codi' ) );
			$this->description    = $this->get_option( 'description', '' );
			$this->enabled        = $this->get_option( 'enabled', 'no' );
			$this->api_url        = rtrim( trim( (string) $this->get_option( 'api_url', '' ) ), '/' );
			$this->ruta_crear     = '/' . ltrim( trim( (string) $this->get_option( 'ruta_crear', '/cobros' ) ), '/' );
			$this->ruta_estado    = '/' . ltrim( trim( (string) $this->get_option( 'ruta_estado', '/cobros/{referencia}/estado' ) ), '/' );
			$this->api_token      = trim( (string) $this->get_option( 'api_token', '' ) );
			$this->webhook_secret = trim( (string) $this->get_option( 'webhook_secret', '' ) );

			// Guardar ajustes desde el panel de WooCommerce.
			add_action( 'woocommerce_update_options_payment_gateways_' . $this->id, array( $this, 'process_admin_options' ) );

			// Mostrar el QR en la página de gracias.
			add_action( 'woocommerce_thankyou_' . $this->id, array( $this, 'mostrar_qr_en_gracias' ) );

			// Consulta de estado por AJAX (cliente con sesión y sin sesión).
			add_action( 'wp_ajax_cobravoz_estado', array( $this, 'ajax_estado' ) );
			add_action( 'wp_ajax_nopriv_cobravoz_estado', array( $this, 'ajax_estado' ) );

			// Webhook REST para que tu Lambda avise el pago.
			add_action( 'rest_api_init', array( $this, 'registrar_webhook' ) );
		}

		/**
		 * Campos de ajustes en WooCommerce > Ajustes > Pagos > Cobravoz CoDi.
		 */
		public function init_form_fields() {
			$this->form_fields = array(
				'enabled' => array(
					'title'   => __( 'Activar / desactivar', 'cobravoz-codi' ),
					'type'    => 'checkbox',
					'label'   => __( 'Activar Pagar con CoDi', 'cobravoz-codi' ),
					'default' => 'no',
				),
				'title' => array(
					'title'       => __( 'Título en el checkout', 'cobravoz-codi' ),
					'type'        => 'text',
					'description' => __( 'Lo que ve el cliente al elegir cómo pagar.', 'cobravoz-codi' ),
					'default'     => __( 'Pagar con CoDi', 'cobravoz-codi' ),
					'desc_tip'    => true,
				),
				'description' => array(
					'title'       => __( 'Descripción en el checkout', 'cobravoz-codi' ),
					'type'        => 'textarea',
					'description' => __( 'Texto corto debajo del título.', 'cobravoz-codi' ),
					'default'     => __( 'Escanea el QR con la app de tu banco y paga al instante, sin teclear datos.', 'cobravoz-codi' ),
					'desc_tip'    => true,
				),
				'api_url' => array(
					'title'       => __( 'URL base de tu API (AWS)', 'cobravoz-codi' ),
					'type'        => 'text',
					'description' => __( 'Ejemplo: https://ijvd64bzfc.execute-api.us-east-2.amazonaws.com', 'cobravoz-codi' ),
					'default'     => '',
					'desc_tip'    => true,
					'placeholder' => 'https://tu-api.execute-api.us-east-2.amazonaws.com',
				),
				'ruta_crear' => array(
					'title'       => __( 'Ruta para crear cobro (POST)', 'cobravoz-codi' ),
					'type'        => 'text',
					'description' => __( 'Se le manda JSON {monto, concepto, referencia}. Debe responder {qr_url} o {qr_payload}.', 'cobravoz-codi' ),
					'default'     => '/cobros',
					'desc_tip'    => true,
				),
				'ruta_estado' => array(
					'title'       => __( 'Ruta para consultar estado (GET)', 'cobravoz-codi' ),
					'type'        => 'text',
					'description' => __( 'Usa {referencia} donde va la referencia. Debe responder {estado: "pagado"} o {estado: "pendiente"}.', 'cobravoz-codi' ),
					'default'     => '/cobros/{referencia}/estado',
					'desc_tip'    => true,
				),
				'api_token' => array(
					'title'       => __( 'Token de tu API (opcional)', 'cobravoz-codi' ),
					'type'        => 'password',
					'description' => __( 'Si tu Lambda lo pide, se manda como Authorization: Bearer. Déjalo vacío si no lo usas.', 'cobravoz-codi' ),
					'default'     => '',
					'desc_tip'    => true,
				),
				'webhook_secret' => array(
					'title'       => __( 'Secreto del webhook (opcional)', 'cobravoz-codi' ),
					'type'        => 'password',
					'description' => __( 'Tu Lambda debe mandar este valor en el encabezado X-Cobravoz-Secret al avisar un pago a /wp-json/cobravoz/v1/webhook.', 'cobravoz-codi' ),
					'default'     => '',
					'desc_tip'    => true,
				),
			);
		}

		/**
		 * Encabezados comunes para llamar a tu API.
		 */
		private function encabezados_api() {
			$encabezados = array( 'Content-Type' => 'application/json' );
			if ( '' !== $this->api_token ) {
				$encabezados['Authorization'] = 'Bearer ' . $this->api_token;
			}
			return $encabezados;
		}

		/**
		 * Procesa el pago: crea el cobro en tu API y deja la orden en espera.
		 *
		 * @param int $order_id ID de la orden.
		 * @return array Resultado para WooCommerce.
		 */
		public function process_payment( $order_id ) {
			$order = wc_get_order( $order_id );

			if ( ! $order ) {
				wc_add_notice( __( 'No se encontró la orden. Inténtalo de nuevo.', 'cobravoz-codi' ), 'error' );
				return array( 'result' => 'failure' );
			}

			if ( '' === $this->api_url ) {
				wc_add_notice( __( 'La pasarela CoDi no está configurada todavía (falta la URL de la API).', 'cobravoz-codi' ), 'error' );
				return array( 'result' => 'failure' );
			}

			// Referencia única que viaja a tu API y regresa en el webhook.
			$referencia = 'WC-' . $order->get_id() . '-' . strtoupper( wp_generate_password( 6, false, false ) );

			$cuerpo = array(
				'monto'      => (float) $order->get_total(),
				'concepto'   => sprintf(
					/* translators: %s: número de pedido */
					__( 'Pedido #%s', 'cobravoz-codi' ),
					$order->get_order_number()
				),
				'referencia' => $referencia,
			);

			$respuesta = wp_remote_post(
				$this->api_url . $this->ruta_crear,
				array(
					'timeout' => 20,
					'headers' => $this->encabezados_api(),
					'body'    => wp_json_encode( $cuerpo ),
				)
			);

			if ( is_wp_error( $respuesta ) ) {
				$order->add_order_note( 'Cobravoz CoDi: error de conexión con la API: ' . $respuesta->get_error_message() );
				wc_add_notice( __( 'No pudimos conectar con el servicio de cobro CoDi. Inténtalo de nuevo en un momento.', 'cobravoz-codi' ), 'error' );
				return array( 'result' => 'failure' );
			}

			$codigo = (int) wp_remote_retrieve_response_code( $respuesta );
			$datos  = json_decode( wp_remote_retrieve_body( $respuesta ), true );

			if ( $codigo < 200 || $codigo >= 300 || ! is_array( $datos ) ) {
				$order->add_order_note( 'Cobravoz CoDi: la API respondió con código ' . $codigo . '.' );
				wc_add_notice( __( 'El servicio de cobro CoDi no pudo generar tu QR. Inténtalo de nuevo.', 'cobravoz-codi' ), 'error' );
				return array( 'result' => 'failure' );
			}

			// Aceptamos varias formas de respuesta para que no tengas que
			// reescribir tu Lambda: qr_url, qr_payload, qr, o anidado en "data".
			$qr_url     = '';
			$qr_payload = '';
			$fuente     = isset( $datos['data'] ) && is_array( $datos['data'] ) ? $datos['data'] : $datos;

			if ( ! empty( $fuente['qr_url'] ) ) {
				$qr_url = esc_url_raw( $fuente['qr_url'] );
			}
			if ( ! empty( $fuente['qr_payload'] ) ) {
				$qr_payload = sanitize_text_field( $fuente['qr_payload'] );
			} elseif ( ! empty( $fuente['qr'] ) && is_string( $fuente['qr'] ) ) {
				// Si "qr" es una URL la tratamos como imagen; si no, como payload.
				if ( 0 === strpos( $fuente['qr'], 'http' ) ) {
					$qr_url = esc_url_raw( $fuente['qr'] );
				} else {
					$qr_payload = sanitize_text_field( $fuente['qr'] );
				}
			}

			if ( '' === $qr_url && '' === $qr_payload ) {
				$order->add_order_note( 'Cobravoz CoDi: la API no devolvió qr_url ni qr_payload.' );
				wc_add_notice( __( 'El servicio de cobro CoDi no devolvió un QR válido. Inténtalo de nuevo.', 'cobravoz-codi' ), 'error' );
				return array( 'result' => 'failure' );
			}

			// Guardamos referencia y QR en la orden para mostrarlos y conciliar.
			$order->update_meta_data( '_cobravoz_referencia', $referencia );
			if ( '' !== $qr_url ) {
				$order->update_meta_data( '_cobravoz_qr_url', $qr_url );
			}
			if ( '' !== $qr_payload ) {
				$order->update_meta_data( '_cobravoz_qr_payload', $qr_payload );
			}
			$order->save();

			// La orden queda en espera hasta que el pago se confirme.
			$order->update_status( 'on-hold', __( 'Esperando pago CoDi. Referencia: ', 'cobravoz-codi' ) . $referencia );

			if ( WC()->cart ) {
				WC()->cart->empty_cart();
			}

			return array(
				'result'   => 'success',
				'redirect' => $this->get_return_url( $order ),
			);
		}

		/**
		 * URL de la imagen del QR para mostrar en la página de gracias.
		 * Si tu API devuelve qr_url se usa tal cual. Si devuelve qr_payload,
		 * la imagen se genera con un servicio público de QR; puedes cambiarlo
		 * con el filtro "cobravoz_qr_image_url".
		 *
		 * @param WC_Order $order Orden.
		 * @return string
		 */
		private function url_imagen_qr( $order ) {
			$qr_url = (string) $order->get_meta( '_cobravoz_qr_url' );
			if ( '' !== $qr_url ) {
				return $qr_url;
			}

			$qr_payload = (string) $order->get_meta( '_cobravoz_qr_payload' );
			if ( '' === $qr_payload ) {
				return '';
			}

			$url = 'https://api.qrserver.com/v1/create-qr-code/?size=280x280&margin=10&data=' . rawurlencode( $qr_payload );

			/** Filtro para usar tu propio generador de QR. */
			return apply_filters( 'cobravoz_qr_image_url', $url, $qr_payload, $order );
		}

		/**
		 * Muestra el QR y el estado en la página de gracias, con sondeo AJAX.
		 *
		 * @param int $order_id ID de la orden.
		 */
		public function mostrar_qr_en_gracias( $order_id ) {
			$order = wc_get_order( $order_id );
			if ( ! $order ) {
				return;
			}

			if ( $order->is_paid() ) {
				echo '<div class="cobravoz-codi-box"><p><strong>' . esc_html__( '¡Pago CoDi confirmado! Gracias por tu compra.', 'cobravoz-codi' ) . '</strong></p></div>';
				return;
			}

			$imagen_qr  = $this->url_imagen_qr( $order );
			$referencia = (string) $order->get_meta( '_cobravoz_referencia' );

			echo '<div class="cobravoz-codi-box" style="text-align:center;padding:20px;border:1px solid #ddd;border-radius:8px;margin:20px 0;">';
			echo '<h2>' . esc_html__( 'Paga con CoDi', 'cobravoz-codi' ) . '</h2>';
			echo '<p>' . esc_html__( 'Abre la app de tu banco, elige CoDi y escanea este código:', 'cobravoz-codi' ) . '</p>';

			if ( '' !== $imagen_qr ) {
				echo '<p><img src="' . esc_url( $imagen_qr ) . '" alt="' . esc_attr__( 'Código QR de CoDi', 'cobravoz-codi' ) . '" width="280" height="280" /></p>';
			}

			echo '<p>' . esc_html__( 'Monto:', 'cobravoz-codi' ) . ' <strong>' . wp_kses_post( $order->get_formatted_order_total() ) . '</strong>';
			if ( '' !== $referencia ) {
				echo '<br />' . esc_html__( 'Referencia:', 'cobravoz-codi' ) . ' <strong>' . esc_html( $referencia ) . '</strong>';
			}
			echo '</p>';
			echo '<p id="cobravoz-estado">' . esc_html__( 'Esperando tu pago… esta página se actualiza sola.', 'cobravoz-codi' ) . '</p>';
			echo '</div>';

			// Sondeo cada 5 segundos hasta que la orden quede pagada.
			$nonce = wp_create_nonce( 'cobravoz_estado_' . $order->get_id() );
			?>
			<script>
			(function () {
				var intentos = 0;
				var maxIntentos = 120; // 10 minutos sondeando.
				function consultar() {
					intentos++;
					var datos = new FormData();
					datos.append('action', 'cobravoz_estado');
					datos.append('order_id', '<?php echo esc_js( (string) $order->get_id() ); ?>');
					datos.append('order_key', '<?php echo esc_js( $order->get_order_key() ); ?>');
					datos.append('_wpnonce', '<?php echo esc_js( $nonce ); ?>');

					fetch('<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>', {
						method: 'POST',
						credentials: 'same-origin',
						body: datos
					})
					.then(function (r) { return r.json(); })
					.then(function (resp) {
						if (resp && resp.success && resp.data && resp.data.estado === 'pagado') {
							var caja = document.getElementById('cobravoz-estado');
							if (caja) {
								caja.innerHTML = '<strong><?php echo esc_js( __( '¡Pago confirmado! Actualizando…', 'cobravoz-codi' ) ); ?></strong>';
							}
							setTimeout(function () { window.location.reload(); }, 1500);
							return;
						}
						if (intentos < maxIntentos) {
							setTimeout(consultar, 5000);
						}
					})
					.catch(function () {
						if (intentos < maxIntentos) {
							setTimeout(consultar, 5000);
						}
					});
				}
				setTimeout(consultar, 5000);
			})();
			</script>
			<?php
		}

		/**
		 * Pregunta a tu API si la referencia ya se pagó.
		 *
		 * @param string $referencia Referencia del cobro.
		 * @return string 'pagado', 'pendiente' o '' si no se pudo consultar.
		 */
		private function consultar_estado_api( $referencia ) {
			if ( '' === $this->api_url || '' === $referencia ) {
				return '';
			}

			$ruta = str_replace( '{referencia}', rawurlencode( $referencia ), $this->ruta_estado );

			$respuesta = wp_remote_get(
				$this->api_url . $ruta,
				array(
					'timeout' => 15,
					'headers' => $this->encabezados_api(),
				)
			);

			if ( is_wp_error( $respuesta ) ) {
				return '';
			}

			$datos = json_decode( wp_remote_retrieve_body( $respuesta ), true );
			if ( ! is_array( $datos ) ) {
				return '';
			}

			$fuente = isset( $datos['data'] ) && is_array( $datos['data'] ) ? $datos['data'] : $datos;
			$estado = isset( $fuente['estado'] ) ? strtolower( sanitize_text_field( $fuente['estado'] ) ) : '';

			// Aceptamos sinónimos comunes por si tu Lambda usa otro nombre.
			if ( in_array( $estado, array( 'pagado', 'paid', 'completado', 'completed', 'success' ), true ) ) {
				return 'pagado';
			}
			if ( in_array( $estado, array( 'pendiente', 'pending', 'esperando', 'waiting' ), true ) ) {
				return 'pendiente';
			}
			return '';
		}

		/**
		 * Marca la orden como pagada si aún no lo está.
		 *
		 * @param WC_Order $order      Orden.
		 * @param string   $referencia Referencia del cobro.
		 * @param string   $origen     De dónde vino la confirmación (sondeo o webhook).
		 */
		private function marcar_pagada( $order, $referencia, $origen ) {
			if ( $order->is_paid() ) {
				return;
			}
			$order->payment_complete( $referencia );
			$order->add_order_note(
				sprintf(
					/* translators: 1: origen de la confirmación, 2: referencia */
					__( 'Pago CoDi confirmado vía %1$s. Referencia: %2$s', 'cobravoz-codi' ),
					$origen,
					$referencia
				)
			);
		}

		/**
		 * AJAX: la página de gracias pregunta si ya se pagó.
		 * Se valida nonce + llave de la orden para que nadie consulte ajenas.
		 */
		public function ajax_estado() {
			$order_id  = isset( $_POST['order_id'] ) ? absint( wp_unslash( $_POST['order_id'] ) ) : 0;
			$order_key = isset( $_POST['order_key'] ) ? sanitize_text_field( wp_unslash( $_POST['order_key'] ) ) : '';

			if ( ! $order_id || ! isset( $_POST['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ), 'cobravoz_estado_' . $order_id ) ) {
				wp_send_json_error( array( 'estado' => 'error' ), 403 );
			}

			$order = wc_get_order( $order_id );
			if ( ! $order || ! hash_equals( $order->get_order_key(), $order_key ) ) {
				wp_send_json_error( array( 'estado' => 'error' ), 403 );
			}

			if ( $order->is_paid() ) {
				wp_send_json_success( array( 'estado' => 'pagado' ) );
			}

			$referencia = (string) $order->get_meta( '_cobravoz_referencia' );
			$estado     = $this->consultar_estado_api( $referencia );

			if ( 'pagado' === $estado ) {
				$this->marcar_pagada( $order, $referencia, 'sondeo de estado' );
				wp_send_json_success( array( 'estado' => 'pagado' ) );
			}

			wp_send_json_success( array( 'estado' => 'pendiente' ) );
		}

		/**
		 * Registra el webhook REST: POST /wp-json/cobravoz/v1/webhook
		 */
		public function registrar_webhook() {
			register_rest_route(
				'cobravoz/v1',
				'/webhook',
				array(
					'methods'             => 'POST',
					'callback'            => array( $this, 'recibir_webhook' ),
					'permission_callback' => array( $this, 'validar_webhook' ),
				)
			);
		}

		/**
		 * Valida el secreto del webhook si configuraste uno.
		 * Si no hay secreto, se acepta (útil para pruebas, no ideal en producción).
		 *
		 * @param WP_REST_Request $request Petición entrante.
		 * @return bool
		 */
		public function validar_webhook( $request ) {
			if ( '' === $this->webhook_secret ) {
				return true;
			}
			$recibido = (string) $request->get_header( 'x-cobravoz-secret' );
			return '' !== $recibido && hash_equals( $this->webhook_secret, $recibido );
		}

		/**
		 * Recibe el aviso de pago de tu Lambda y marca la orden pagada.
		 * Cuerpo esperado: { "referencia": "WC-12-ABC123", "estado": "pagado" }
		 *
		 * @param WP_REST_Request $request Petición entrante.
		 * @return WP_REST_Response
		 */
		public function recibir_webhook( $request ) {
			$referencia = sanitize_text_field( (string) $request->get_param( 'referencia' ) );
			$estado     = strtolower( sanitize_text_field( (string) $request->get_param( 'estado' ) ) );

			if ( '' === $referencia ) {
				return new WP_REST_Response( array( 'ok' => false, 'error' => 'Falta la referencia.' ), 400 );
			}

			// Buscar la orden por la referencia guardada en metadatos.
			$ordenes = wc_get_orders(
				array(
					'limit'      => 1,
					'meta_key'   => '_cobravoz_referencia', // phpcs:ignore WordPress.DB.SlowDBQuery -- búsqueda puntual por referencia.
					'meta_value' => $referencia, // phpcs:ignore WordPress.DB.SlowDBQuery
				)
			);

			if ( empty( $ordenes ) ) {
				return new WP_REST_Response( array( 'ok' => false, 'error' => 'Orden no encontrada para esa referencia.' ), 404 );
			}

			$order = $ordenes[0];

			if ( in_array( $estado, array( 'pagado', 'paid', 'completado', 'completed', 'success' ), true ) ) {
				$this->marcar_pagada( $order, $referencia, 'webhook' );
			} else {
				$order->add_order_note( 'Cobravoz CoDi: webhook recibido con estado "' . $estado . '". Referencia: ' . $referencia );
			}

			return new WP_REST_Response(
				array(
					'ok'       => true,
					'order_id' => $order->get_id(),
					'estado'   => $order->get_status(),
				),
				200
			);
		}
	}
}
