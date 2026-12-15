<?php
/**
 * Plugin Name:       CobraVoz Pagos QR para WooCommerce
 * Plugin URI:        https://github.com/nextorsalinas/tienda-funifay
 * Description:       Pasarela de pago CoDi vía Pey para WooCommerce. Al pagar, la tienda solicita un QR a tu API (AWS CDK + Lambda Python + DynamoDB), el cliente lo escanea con su app bancaria y la orden se marca pagada automáticamente. Compatible con Checkout Blocks y HPOS, con checkout en español y prellenado demo.
 * Version:           1.2.14
 * Author:            Nestor Alonso Salinas Salazar
 * License:           GPL-2.0-or-later
 * Text Domain:       cobravoz-codi
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * WC requires at least: 7.0
 *
 * Contrato con tu API (configurable en WooCommerce > Ajustes > Pagos > CobraVoz):
 *   Crear cobro:      POST {api_url}/cobros
 *                     JSON entrada:   { "monto": 250.00, "concepto": "Pedido #12", "referencia": "WC-12-ABC123" }
 *                     JSON respuesta: { "qr_url": "https://.../qr.png", "qr_payload": "..." }
 *   Consultar estado: GET {api_url}/cobros/{referencia}/estado
 *                     JSON respuesta: { "estado": "pagado" }  o  { "estado": "pendiente" }
 *   Webhook hacia tienda (Lambda avisa a WordPress):
 *                     POST {tienda}/wp-json/cobravoz/v1/webhook
 *                     JSON: { "referencia": "WC-12-ABC123", "estado": "pagado" }
 *                     Encabezado: X-Cobravoz-Secret: <el secreto configurado en ajustes>
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Acceso directo prohibido.
}

define( 'COBRAVOZ_CODI_VERSION', '1.2.14' );
define( 'COBRAVOZ_CODI_DEFAULT_API_URL', 'https://ijvd64bzfc.execute-api.us-east-2.amazonaws.com' );

/**
 * Auto-configura la pasarela y purga cachés al actualizar/activar la versión 1.2.1.
 */
add_action( 'init', 'cobravoz_codi_auto_bootstrap_settings', 20 );

/**
 * Evita que los navegadores cacheen el HTML durante 7 días (Hostinger max-age=604800).
 */
add_filter( 'wp_headers', 'cobravoz_codi_html_revalidate_headers', 99 );
function cobravoz_codi_html_revalidate_headers( $headers ) {
	if ( is_admin() || wp_doing_ajax() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
		return $headers;
	}
	$headers['Cache-Control'] = 'public, max-age=0, must-revalidate';
	return $headers;
}
function cobravoz_codi_auto_bootstrap_settings() {
	if ( COBRAVOZ_CODI_VERSION === get_option( 'cobravoz_codi_db_version', '' ) ) {
		return;
	}

	$opts = get_option( 'woocommerce_cobravoz_codi_settings', array() );
	if ( ! is_array( $opts ) ) {
		$opts = array();
	}

	if ( empty( $opts['api_url'] ) ) {
		$opts['enabled']      = 'yes';
		$opts['demo_prefill'] = 'yes';
		$opts['title']        = ! empty( $opts['title'] ) ? $opts['title'] : 'Pagar con CoDi';
		$opts['description']  = ! empty( $opts['description'] )
			? $opts['description']
			: 'Escanea el QR con la app de tu banco y paga al instante, sin teclear datos.';
		$opts['api_url']      = COBRAVOZ_CODI_DEFAULT_API_URL;
		$opts['ruta_crear']   = ! empty( $opts['ruta_crear'] ) ? $opts['ruta_crear'] : '/cobros';
		$opts['ruta_estado']  = ! empty( $opts['ruta_estado'] ) ? $opts['ruta_estado'] : '/cobros/{referencia}/estado';
		update_option( 'woocommerce_cobravoz_codi_settings', $opts );
	}

	update_option( 'cobravoz_codi_db_version', COBRAVOZ_CODI_VERSION );
	cobravoz_codi_seed_extra_toys();

	if ( function_exists( 'do_action' ) ) {
		do_action( 'litespeed_purge_all' );
	}
	if ( function_exists( 'wp_cache_flush' ) ) {
		wp_cache_flush();
	}
}

/**
 * Crea los 5 juguetes tradicionales adicionales con sus imágenes generadas en wp-content/uploads/nano-toys/.
 */
function cobravoz_codi_seed_extra_toys() {
	if ( '1' === get_option( 'cobravoz_codi_catalog_v2_seeded', '' ) ) {
		return;
	}
	if ( ! class_exists( 'WC_Product_Simple' ) || ! function_exists( 'wc_get_product_id_by_sku' ) ) {
		return;
	}

	$upload_dir = wp_upload_dir();
	$toys_dir   = trailingslashit( $upload_dir['basedir'] ) . 'nano-toys/';
	if ( ! is_dir( $toys_dir ) ) {
		return;
	}

	$cat_term = get_term_by( 'name', 'Juguetes Tradicionales', 'product_cat' );
	if ( ! $cat_term || is_wp_error( $cat_term ) ) {
		$inserted = wp_insert_term( 'Juguetes Tradicionales', 'product_cat' );
		$cat_id   = ( ! is_wp_error( $inserted ) && isset( $inserted['term_id'] ) ) ? (int) $inserted['term_id'] : 0;
	} else {
		$cat_id = (int) $cat_term->term_id;
	}

	$items = array(
		array(
			'sku'   => 'FUNI-PIR-006',
			'name'  => 'Pirinola Mexicana de Madera ("Toma Todo")',
			'price' => '89.00',
			'file'  => 'pirinola.jpg',
			'short' => 'Pirinola artesanal de madera pintada a mano con caras grabadas en español.',
			'desc'  => 'Clásica pirinola mexicana de seis caras tallada en madera y decorada con franjas artesanales. Ideal para jugar en familia con sus inscripciones tradicionales: Toma Todo, Pon 1, Toma 2 y Todos Ponen.',
		),
		array(
			'sku'   => 'FUNI-MAT-007',
			'name'  => 'Matraca Tradicional de Madera Pintada a Mano',
			'price' => '139.00',
			'file'  => 'matraca.jpg',
			'short' => 'Matraca mexicana de madera de pino con franjas artesanales de colores.',
			'desc'  => 'Matraca tradicional mexicana fabricada en madera de pino con mecanismo sonoro de engrane y decoración pintada a mano en tonos azul cobalto, amarillo, magenta y verde esmeralda.',
		),
		array(
			'sku'   => 'FUNI-MAR-008',
			'name'  => 'Marimba Infantil de Madera Artesanal',
			'price' => '349.00',
			'file'  => 'marimba.jpg',
			'short' => 'Marimba infantil de madera natural con teclas de colores y baquetas incluidas.',
			'desc'  => 'Marimba artesanal de madera para niños con teclas afinadas pintadas en colores alegres y dos baquetas de madera. Fomenta la coordinación y el gusto musical desde pequeños.',
		),
		array(
			'sku'   => 'FUNI-CAR-009',
			'name'  => 'Carrito de Madera Artesanal Pintado a Mano',
			'price' => '229.00',
			'file'  => 'carrito-madera.jpg',
			'short' => 'Camioncito tradicional de madera hecho a mano con motivos folclóricos.',
			'desc'  => 'Carrito artesanal mexicano elaborado en madera maciza con ruedas móviles, acabado suave para niños y detalles pintados a mano con motivos tradicionales.',
		),
		array(
			'sku'   => 'FUNI-CAN-010',
			'name'  => 'Canicas Mexicanas Artesanales en Bolsa de Manta',
			'price' => '79.00',
			'file'  => 'canicas.jpg',
			'short' => 'Bolsa de manta con canicas de vidrio artesanales de colores vibrantes.',
			'desc'  => 'Juego clásico de canicas mexicanas de vidrio tipo agüita con espirales multicolor, empacadas en una práctica bolsa de manta natural con jareta.',
		),
	);

	if ( ! function_exists( 'wp_generate_attachment_metadata' ) ) {
		require_once ABSPATH . 'wp-admin/includes/image.php';
	}

	$all_ready = true;
	foreach ( $items as $item ) {
		$img_path = $toys_dir . $item['file'];
		if ( ! file_exists( $img_path ) ) {
			$all_ready = false;
			continue;
		}
		$existing_id = (int) wc_get_product_id_by_sku( $item['sku'] );
		if ( $existing_id > 0 ) {
			continue;
		}

		$product = new WC_Product_Simple();
		$product->set_name( $item['name'] );
		$product->set_sku( $item['sku'] );
		$product->set_regular_price( $item['price'] );
		$product->set_price( $item['price'] );
		$product->set_short_description( $item['short'] );
		$product->set_description( $item['desc'] );
		$product->set_status( 'publish' );
		$product->set_catalog_visibility( 'visible' );
		if ( $cat_id > 0 ) {
			$product->set_category_ids( array( $cat_id ) );
		}

		$filetype   = wp_check_filetype( $item['file'], null );
		$attach_url = trailingslashit( $upload_dir['baseurl'] ) . 'nano-toys/' . $item['file'];
		$attach_id  = wp_insert_attachment(
			array(
				'guid'           => $attach_url,
				'post_mime_type' => $filetype['type'] ? $filetype['type'] : 'image/jpeg',
				'post_title'     => $item['name'],
				'post_content'   => '',
				'post_status'    => 'inherit',
			),
			$img_path
		);
		if ( ! is_wp_error( $attach_id ) && $attach_id > 0 ) {
			$attach_data = wp_generate_attachment_metadata( $attach_id, $img_path );
			wp_update_attachment_metadata( $attach_id, $attach_data );
			$product->set_image_id( $attach_id );
		}

		$product->save();
	}

	if ( $all_ready ) {
		update_option( 'cobravoz_codi_catalog_v2_seeded', '1' );
	}
}

/**
 * Datos de demostración mexicanos para prellenar el checkout listo para pagar.
 *
 * @return array<string, string>
 */
function cobravoz_codi_datos_demo() {
	$state_code = 'DF';
	if ( function_exists( 'WC' ) && WC()->countries ) {
		$mx_states = WC()->countries->get_states( 'MX' );
		if ( is_array( $mx_states ) && isset( $mx_states['CMX'] ) && ! isset( $mx_states['DF'] ) ) {
			$state_code = 'CMX';
		}
	}

	return array(
		'email'      => 'demo@funifay.com',
		'first_name' => 'Ana',
		'last_name'  => 'García',
		'country'    => 'MX',
		'address_1'  => 'Av. Reforma 222',
		'city'       => 'Ciudad de México',
		'state'      => $state_code,
		'postcode'   => '06600',
		'phone'      => '5512345678',
	);
}

/**
 * Indica si el modo de prellenado demo está activo en los ajustes de la pasarela.
 *
 * @return bool
 */
function cobravoz_codi_demo_prefill_activo() {
	$ajustes = get_option( 'woocommerce_cobravoz_codi_settings', array() );
	if ( ! is_array( $ajustes ) || ! isset( $ajustes['demo_prefill'] ) ) {
		return true;
	}
	return 'yes' === $ajustes['demo_prefill'];
}

/**
 * Declara compatibilidad con HPOS (tablas de pedidos) y Checkout Blocks.
 */
add_action(
	'before_woocommerce_init',
	function () {
		if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', __FILE__, true );
		}
	}
);

/**
 * Aplica los datos demo en WC()->customer para cualquier campo vacío o estado inválido.
 */
function cobravoz_codi_aplicar_datos_demo_en_cliente() {
	if ( is_admin() || ( defined( 'DOING_CRON' ) && DOING_CRON ) ) {
		return;
	}
	if ( ! cobravoz_codi_demo_prefill_activo() || ! function_exists( 'WC' ) || ! WC()->customer ) {
		return;
	}

	$demo      = cobravoz_codi_datos_demo();
	$customer  = WC()->customer;
	$dirty     = false;
	$mx_states = WC()->countries ? WC()->countries->get_states( 'MX' ) : array();

	$pares = array(
		'email'      => array( 'get_billing_email', 'set_billing_email', null ),
		'first_name' => array( 'get_billing_first_name', 'set_billing_first_name', 'set_shipping_first_name' ),
		'last_name'  => array( 'get_billing_last_name', 'set_billing_last_name', 'set_shipping_last_name' ),
		'country'    => array( 'get_billing_country', 'set_billing_country', 'set_shipping_country' ),
		'address_1'  => array( 'get_billing_address_1', 'set_billing_address_1', 'set_shipping_address_1' ),
		'city'       => array( 'get_billing_city', 'set_billing_city', 'set_shipping_city' ),
		'state'      => array( 'get_billing_state', 'set_billing_state', 'set_shipping_state' ),
		'postcode'   => array( 'get_billing_postcode', 'set_billing_postcode', 'set_shipping_postcode' ),
		'phone'      => array( 'get_billing_phone', 'set_billing_phone', 'set_shipping_phone' ),
	);

	foreach ( $pares as $campo => $metodos ) {
		list( $getter, $setter_billing, $setter_shipping ) = $metodos;
		$actual        = trim( (string) $customer->$getter() );
		$estado_inval  = ( 'state' === $campo && is_array( $mx_states ) && ! empty( $mx_states ) && '' !== $actual && ! isset( $mx_states[ $actual ] ) );
		if ( '' === $actual || $estado_inval ) {
			$customer->$setter_billing( $demo[ $campo ] );
			$dirty = true;
		}
		if ( $setter_shipping ) {
			$getter_shipping    = str_replace( 'set_', 'get_', $setter_shipping );
			$actual_ship        = trim( (string) $customer->$getter_shipping() );
			$estado_ship_inval  = ( 'state' === $campo && is_array( $mx_states ) && ! empty( $mx_states ) && '' !== $actual_ship && ! isset( $mx_states[ $actual_ship ] ) );
			if ( '' === $actual_ship || $estado_ship_inval ) {
				$customer->$setter_shipping( $demo[ $campo ] );
				$dirty = true;
			}
		}
	}

	if ( $dirty ) {
		$customer->save();
	}
}

/**
 * Prellena WC()->customer en /finalizar-compra/ y al hidratar sesión/Store API.
 */
add_action( 'template_redirect', 'cobravoz_codi_prellenar_cliente_checkout' );
function cobravoz_codi_prellenar_cliente_checkout() {
	if ( is_admin() || ! function_exists( 'is_checkout' ) || ! is_checkout() ) {
		return;
	}
	if ( function_exists( 'is_wc_endpoint_url' ) && is_wc_endpoint_url( 'order-received' ) ) {
		return;
	}
	cobravoz_codi_aplicar_datos_demo_en_cliente();
}

add_action( 'woocommerce_cart_loaded_from_session', 'cobravoz_codi_aplicar_datos_demo_en_cliente', 20 );

/**
 * Resuelve el ID del producto demo $0.01 (SKU FUNI-DEMO-001, fallback 24).
 *
 * @return int
 */
function cobravoz_codi_demo_product_id() {
	if ( function_exists( 'wc_get_product_id_by_sku' ) ) {
		$id = (int) wc_get_product_id_by_sku( 'FUNI-DEMO-001' );
		if ( $id > 0 ) {
			return $id;
		}
	}
	return 24;
}

/**
 * Agrega el producto demo al carrito sin caché, prellena al cliente y redirige directo a /finalizar-compra/.
 */
function cobravoz_codi_handle_demo_checkout() {
	if ( function_exists( 'wc_maybe_define_constant' ) ) {
		wc_maybe_define_constant( 'DONOTCACHEPAGE', true );
	}
	if ( function_exists( 'nocache_headers' ) ) {
		nocache_headers();
	}

	if ( function_exists( 'WC' ) ) {
		if ( WC()->session && method_exists( WC()->session, 'set_customer_session_cookie' ) ) {
			WC()->session->set_customer_session_cookie( true );
		}
		if ( ( ! WC()->cart || ! WC()->session ) && function_exists( 'wc_load_cart' ) ) {
			wc_load_cart();
		}
		if ( WC()->session && method_exists( WC()->session, 'set_customer_session_cookie' ) ) {
			WC()->session->set_customer_session_cookie( true );
		}

		$demo_id = cobravoz_codi_demo_product_id();
		if ( $demo_id > 0 && WC()->cart ) {
			$cart_id = WC()->cart->generate_cart_id( $demo_id );
			if ( ! WC()->cart->find_product_in_cart( $cart_id ) ) {
				WC()->cart->add_to_cart( $demo_id, 1 );
			}
			cobravoz_codi_aplicar_datos_demo_en_cliente();
			WC()->cart->calculate_totals();
			WC()->cart->set_session();
		}
	}

	$checkout_url = function_exists( 'wc_get_checkout_url' ) ? wc_get_checkout_url() : home_url( '/finalizar-compra/' );
	wp_safe_redirect( $checkout_url );
	exit;
}

add_action( 'wc_ajax_cobravoz_demo_checkout', 'cobravoz_codi_handle_demo_checkout' );
add_action( 'wc_ajax_nopriv_cobravoz_demo_checkout', 'cobravoz_codi_handle_demo_checkout' );

add_action( 'template_redirect', 'cobravoz_codi_maybe_demo_checkout_fallback', 1 );
function cobravoz_codi_maybe_demo_checkout_fallback() {
	if ( is_admin() || empty( $_GET['cobravoz_demo_checkout'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return;
	}
	cobravoz_codi_handle_demo_checkout();
}

/**
 * Si alguien agrega el producto demo por URL clásica (?add-to-cart=24), redirige directo al checkout.
 */
add_filter( 'woocommerce_add_to_cart_redirect', 'cobravoz_codi_redirect_demo_add_to_cart', 20, 2 );
function cobravoz_codi_redirect_demo_add_to_cart( $url, $adding_to_cart = null ) {
	if ( ! cobravoz_codi_demo_prefill_activo() ) {
		return $url;
	}
	$demo_id  = cobravoz_codi_demo_product_id();
	$added_id = 0;
	if ( $adding_to_cart && is_object( $adding_to_cart ) && method_exists( $adding_to_cart, 'get_id' ) ) {
		$added_id = (int) $adding_to_cart->get_id();
	} elseif ( isset( $_REQUEST['add-to-cart'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$added_id = absint( wp_unslash( $_REQUEST['add-to-cart'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	}
	if ( ( $added_id > 0 && $added_id === $demo_id ) || ! empty( $_REQUEST['cobravoz_direct'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return function_exists( 'wc_get_checkout_url' ) ? wc_get_checkout_url() : $url;
	}
	return $url;
}

/**
 * Amplía el límite del shortcode [products] en el catálogo principal para mostrar todos los juguetes.
 */
add_filter( 'shortcode_atts_products', 'cobravoz_codi_expand_products_shortcode_limit', 10, 4 );
function cobravoz_codi_expand_products_shortcode_limit( $out, $pairs, $atts, $shortcode ) {
	if ( isset( $out['limit'] ) && (int) $out['limit'] > 1 && (int) $out['limit'] < 20 ) {
		$out['limit'] = 24;
	}
	return $out;
}

/**
 * Encola el interceptor de botones CoDi Demo en portada/catálogo para ir directo a /finalizar-compra/.
 */
add_action( 'wp_enqueue_scripts', 'cobravoz_codi_enqueue_demo_direct' );
function cobravoz_codi_enqueue_demo_direct() {
	if ( is_admin() || ( function_exists( 'is_checkout' ) && is_checkout() ) ) {
		return;
	}
	if ( ! cobravoz_codi_demo_prefill_activo() ) {
		return;
	}

	wp_enqueue_script(
		'cobravoz-codi-demo-direct',
		plugins_url( 'assets/demo-direct.js', __FILE__ ),
		array(),
		COBRAVOZ_CODI_VERSION,
		true
	);
	wp_localize_script(
		'cobravoz-codi-demo-direct',
		'cobravozDemoDirect',
		array(
			'triggerUrl'    => add_query_arg( 'wc-ajax', 'cobravoz_demo_checkout', home_url( '/' ) ),
			'demoProductId' => (string) cobravoz_codi_demo_product_id(),
			'demoSlug'      => 'juguete-demo-codi-prueba-0-01',
		)
	);
}

add_filter( 'woocommerce_product_add_to_cart_text', 'cobravoz_codi_spanish_add_to_cart_text', 20, 2 );
add_filter( 'woocommerce_product_single_add_to_cart_text', 'cobravoz_codi_spanish_add_to_cart_text', 20, 2 );
function cobravoz_codi_spanish_add_to_cart_text( $text, $product = null ) {
	if ( $product && is_object( $product ) && method_exists( $product, 'is_type' ) && ! $product->is_type( 'simple' ) ) {
		return $text;
	}
	return __( 'Agregar', 'cobravoz-codi' );
}

/**
 * Encola mejoras visuales del escaparate (lupa y carrito en header, sin barras extra, cards cuadradas).
 */
add_action( 'wp_enqueue_scripts', 'cobravoz_codi_enqueue_storefront' );
function cobravoz_codi_enqueue_storefront() {
	if ( is_admin() ) {
		return;
	}
	wp_enqueue_style(
		'cobravoz-codi-storefront',
		plugins_url( 'assets/storefront.css', __FILE__ ),
		array(),
		COBRAVOZ_CODI_VERSION
	);
	wp_enqueue_script(
		'cobravoz-codi-storefront',
		plugins_url( 'assets/storefront.js', __FILE__ ),
		array(),
		COBRAVOZ_CODI_VERSION,
		true
	);
	$cart_count = ( function_exists( 'WC' ) && WC()->cart ) ? (int) WC()->cart->get_cart_contents_count() : 0;
	$cart_url   = function_exists( 'wc_get_cart_url' ) ? wc_get_cart_url() : home_url( '/carrito/' );
	wp_localize_script(
		'cobravoz-codi-storefront',
		'cobravozStorefront',
		array(
			'searchUrl' => home_url( '/' ),
			'cartUrl'   => $cart_url,
			'cartCount' => $cart_count,
		)
	);
}

/**
 * Fallback de prellenado para checkout clásico si un campo llega vacío.
 */
add_filter( 'woocommerce_checkout_get_value', 'cobravoz_codi_checkout_default_value', 10, 2 );
function cobravoz_codi_checkout_default_value( $value, $input ) {
	if ( '' !== (string) $value || ! cobravoz_codi_demo_prefill_activo() ) {
		return $value;
	}
	$demo = cobravoz_codi_datos_demo();
	foreach ( array( 'billing_', 'shipping_' ) as $prefijo ) {
		if ( 0 === strpos( $input, $prefijo ) ) {
			$clave = substr( $input, strlen( $prefijo ) );
			if ( isset( $demo[ $clave ] ) ) {
				return $demo[ $clave ];
			}
		}
	}
	return $value;
}

/**
 * Textos en español para botones de producto y pestañas en WooCommerce.
 */
add_filter( 'woocommerce_product_single_add_to_cart_text', 'cobravoz_codi_es_single_add_to_cart' );
function cobravoz_codi_es_single_add_to_cart() {
	return 'Agregar al carrito';
}

add_filter( 'woocommerce_product_tabs', 'cobravoz_codi_es_product_tabs', 98 );
function cobravoz_codi_es_product_tabs( $tabs ) {
	if ( isset( $tabs['description'] ) ) {
		$tabs['description']['title'] = 'Descripción';
	}
	if ( isset( $tabs['reviews'] ) ) {
		$tabs['reviews']['title'] = preg_replace( '/^Reviews/', 'Reseñas', (string) $tabs['reviews']['title'] );
	}
	return $tabs;
}

/**
 * Mensaje en español en la página de confirmación / QR (order-received).
 */
add_filter( 'woocommerce_thankyou_order_received_text', 'cobravoz_codi_es_thankyou_text', 20, 2 );
function cobravoz_codi_es_thankyou_text( $text, $order = null ) {
	if ( $order && is_object( $order ) && method_exists( $order, 'is_paid' ) && $order->is_paid() ) {
		return '¡Pago confirmado! Tu pedido llegará mañana a tu domicilio.';
	}
	return 'Paga ahora y tu pedido llegará mañana a tu domicilio.';
}

/**
 * Encola el traductor a español en todo el storefront y el prellenado demo en /finalizar-compra/.
 */
add_action( 'wp_enqueue_scripts', 'cobravoz_codi_enqueue_checkout_es' );
function cobravoz_codi_enqueue_checkout_es() {
	if ( is_admin() ) {
		return;
	}

	$is_order_received = function_exists( 'is_wc_endpoint_url' ) && is_wc_endpoint_url( 'order-received' );
	$is_checkout       = ( function_exists( 'is_checkout' ) && is_checkout() ) && ! $is_order_received;

	wp_enqueue_script(
		'cobravoz-codi-checkout-es',
		plugins_url( 'assets/checkout-es.js', __FILE__ ),
		array(),
		COBRAVOZ_CODI_VERSION,
		true
	);
	wp_localize_script(
		'cobravoz-codi-checkout-es',
		'cobravozCheckoutDemo',
		array(
			'isCheckout' => $is_checkout,
			'prefill'    => $is_checkout && cobravoz_codi_demo_prefill_activo(),
			'address'    => cobravoz_codi_datos_demo(),
		)
	);
}

/**
 * Registra la pasarela en WooCommerce clásico.
 */
add_filter( 'woocommerce_payment_gateways', 'cobravoz_codi_registrar_pasarela' );
function cobravoz_codi_registrar_pasarela( $pasarelas ) {
	$pasarelas[] = 'WC_Gateway_Cobravoz_Codi';
	return $pasarelas;
}

/**
 * Registra soporte nativo para WooCommerce Checkout Blocks.
 */
add_action( 'woocommerce_blocks_loaded', 'cobravoz_codi_registrar_blocks' );
function cobravoz_codi_registrar_blocks() {
	if ( ! class_exists( '\Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType' ) ) {
		return;
	}

	if ( ! class_exists( 'WC_Gateway_Cobravoz_Codi_Blocks' ) ) {
		class WC_Gateway_Cobravoz_Codi_Blocks extends \Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType {
			protected $name = 'cobravoz_codi';

			public function initialize() {
				$this->settings = get_option( 'woocommerce_cobravoz_codi_settings', array() );
			}

			public function is_active() {
				if ( ! is_array( $this->settings ) || ! isset( $this->settings['enabled'] ) ) {
					return true;
				}
				return 'yes' === $this->settings['enabled'];
			}

			public function get_payment_method_script_handles() {
				wp_register_script(
					'cobravoz-codi-blocks',
					plugins_url( 'assets/blocks.js', __FILE__ ),
					array( 'wc-blocks-registry', 'wc-settings', 'wp-element', 'wp-html-entities' ),
					COBRAVOZ_CODI_VERSION,
					true
				);
				return array( 'cobravoz-codi-blocks' );
			}

			public function get_payment_method_data() {
				return array(
					'title'       => isset( $this->settings['title'] ) && '' !== $this->settings['title']
						? $this->settings['title']
						: __( 'Pagar con CoDi', 'cobravoz-codi' ),
					'description' => isset( $this->settings['description'] ) && '' !== $this->settings['description']
						? $this->settings['description']
						: __( 'Escanea el QR con la app de tu banco y paga al instante, sin teclear datos.', 'cobravoz-codi' ),
					'supports'    => array( 'products' ),
				);
			}
		}
	}

	add_action(
		'woocommerce_blocks_payment_method_type_registration',
		function ( \Automattic\WooCommerce\Blocks\Payments\PaymentMethodRegistry $payment_method_registry ) {
			$payment_method_registry->register( new WC_Gateway_Cobravoz_Codi_Blocks() );
		}
	);
}

/**
 * Obtiene la instancia de la pasarela incluso fuera del checkout (admin-ajax / REST API).
 *
 * @return WC_Gateway_Cobravoz_Codi|null
 */
function cobravoz_codi_get_gateway() {
	if ( ! class_exists( 'WC_Gateway_Cobravoz_Codi' ) && function_exists( 'cobravoz_codi_iniciar' ) ) {
		cobravoz_codi_iniciar();
	}
	if ( ! class_exists( 'WC_Gateway_Cobravoz_Codi' ) ) {
		return null;
	}
	if ( function_exists( 'WC' ) && WC()->payment_gateways() ) {
		$gateways = WC()->payment_gateways()->payment_gateways();
		if ( isset( $gateways['cobravoz_codi'] ) && $gateways['cobravoz_codi'] instanceof WC_Gateway_Cobravoz_Codi ) {
			return $gateways['cobravoz_codi'];
		}
	}
	return new WC_Gateway_Cobravoz_Codi();
}

add_action( 'wp_ajax_cobravoz_estado', 'cobravoz_codi_dispatch_ajax_estado' );
add_action( 'wp_ajax_nopriv_cobravoz_estado', 'cobravoz_codi_dispatch_ajax_estado' );
function cobravoz_codi_dispatch_ajax_estado() {
	$gateway = cobravoz_codi_get_gateway();
	if ( ! $gateway ) {
		wp_send_json_error( array( 'estado' => 'error' ), 500 );
	}
	$gateway->ajax_estado();
}

add_action( 'rest_api_init', 'cobravoz_codi_register_rest_webhook' );
function cobravoz_codi_register_rest_webhook() {
	$gateway = cobravoz_codi_get_gateway();
	if ( $gateway ) {
		$gateway->registrar_webhook();
	}
}

add_action( 'admin_notices', 'cobravoz_codi_admin_notice_webhook_secret' );
function cobravoz_codi_admin_notice_webhook_secret() {
	if ( ! current_user_can( 'manage_woocommerce' ) ) {
		return;
	}
	$opts = get_option( 'woocommerce_cobravoz_codi_settings', array() );
	if ( ! is_array( $opts ) ) {
		return;
	}
	$enabled = ! isset( $opts['enabled'] ) || 'yes' === $opts['enabled'];
	$secret  = isset( $opts['webhook_secret'] ) ? trim( (string) $opts['webhook_secret'] ) : '';
	if ( ! $enabled || '' !== $secret ) {
		return;
	}
	$settings_url = admin_url( 'admin.php?page=wc-settings&tab=checkout&section=cobravoz_codi' );
	echo '<div class="notice notice-warning is-dismissible"><p>';
	echo wp_kses_post(
		sprintf(
			/* translators: %s: enlace a ajustes de la pasarela */
			__( '<strong>CobraVoz Pagos QR:</strong> El webhook REST (<code>/wp-json/cobravoz/v1/webhook</code>) está deshabilitado por seguridad (fail-closed) hasta que configures un <strong>Secreto del webhook</strong> en <a href="%s">Ajustes de CobraVoz</a>. El sondeo automático de estado sigue funcionando normalmente.', 'cobravoz-codi' ),
			esc_url( $settings_url )
		)
	);
	echo '</p></div>';
}

/**
 * Define la pasarela cuando WooCommerce ya cargó.
 */
add_action( 'plugins_loaded', 'cobravoz_codi_iniciar', 11 );
function cobravoz_codi_iniciar() {

	if ( ! class_exists( 'WC_Payment_Gateway' ) ) {
		return;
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
			$this->method_title       = __( 'CobraVoz (CoDi vía Pey)', 'cobravoz-codi' );
			$this->method_description = __( 'Cobra con QR de CoDi usando tu API de CobraVoz (AWS + Pey). El cliente escanea el QR con la app de su banco y la orden se marca pagada sola.', 'cobravoz-codi' );
			$this->supports           = array( 'products' );

			$this->init_form_fields();
			$this->init_settings();

			$this->title          = $this->get_option( 'title', __( 'Pagar con CoDi', 'cobravoz-codi' ) );
			$this->description    = $this->get_option( 'description', '' );
			$this->enabled        = $this->get_option( 'enabled', 'yes' );
			$this->api_url        = rtrim( trim( (string) $this->get_option( 'api_url', COBRAVOZ_CODI_DEFAULT_API_URL ) ), '/' );
			$this->ruta_crear     = '/' . ltrim( trim( (string) $this->get_option( 'ruta_crear', '/cobros' ) ), '/' );
			$this->ruta_estado    = '/' . ltrim( trim( (string) $this->get_option( 'ruta_estado', '/cobros/{referencia}/estado' ) ), '/' );
			$this->api_token      = trim( (string) $this->get_option( 'api_token', '' ) );
			$this->webhook_secret = trim( (string) $this->get_option( 'webhook_secret', '' ) );

			add_action( 'woocommerce_update_options_payment_gateways_' . $this->id, array( $this, 'process_admin_options' ) );
			add_action( 'woocommerce_thankyou_' . $this->id, array( $this, 'mostrar_qr_en_gracias' ) );
		}

		/**
		 * Campos de ajustes en WooCommerce > Ajustes > Pagos > CobraVoz.
		 */
		public function init_form_fields() {
			$this->form_fields = array(
				'enabled' => array(
					'title'   => __( 'Activar / desactivar', 'cobravoz-codi' ),
					'type'    => 'checkbox',
					'label'   => __( 'Activar Pagar con CoDi', 'cobravoz-codi' ),
					'default' => 'yes',
				),
				'demo_prefill' => array(
					'title'       => __( 'Prellenado demo', 'cobravoz-codi' ),
					'type'        => 'checkbox',
					'label'       => __( 'Prellenar datos de checkout en español (modo demo listo para pagar)', 'cobravoz-codi' ),
					'description' => __( 'Rellena automáticamente correo, nombre y dirección de México en /finalizar-compra/ si están vacíos.', 'cobravoz-codi' ),
					'default'     => 'yes',
					'desc_tip'    => true,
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
					'default'     => COBRAVOZ_CODI_DEFAULT_API_URL,
					'desc_tip'    => true,
					'placeholder' => COBRAVOZ_CODI_DEFAULT_API_URL,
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
					'description' => __( 'Si tu Lambda lo pide (WOOCOMMERCE_API_TOKEN), se manda como Authorization: Bearer. Déjalo vacío si no lo usas.', 'cobravoz-codi' ),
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
		 * Extrae un fragmento corto y legible de error desde la respuesta HTTP.
		 */
		private function extraer_error_api( $datos, $cuerpo_raw ) {
			$msg = '';
			if ( is_array( $datos ) ) {
				if ( isset( $datos['detail'] ) && is_array( $datos['detail'] ) && ! empty( $datos['detail']['message'] ) ) {
					$msg = (string) $datos['detail']['message'];
				} elseif ( isset( $datos['detail'] ) && is_string( $datos['detail'] ) ) {
					$msg = $datos['detail'];
				} elseif ( ! empty( $datos['message'] ) ) {
					$msg = (string) $datos['message'];
				}
			}
			if ( '' === $msg && is_string( $cuerpo_raw ) ) {
				$msg = $cuerpo_raw;
			}
			$msg = sanitize_text_field( wp_strip_all_tags( $msg ) );
			if ( strlen( $msg ) > 180 ) {
				$msg = substr( $msg, 0, 180 ) . '...';
			}
			return $msg;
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

			$token_ref = function_exists( 'random_bytes' )
				? strtoupper( bin2hex( random_bytes( 8 ) ) )
				: strtoupper( wp_generate_password( 16, false, false ) );
			$referencia = 'WC-' . $order->get_id() . '-' . $token_ref;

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
				$order->add_order_note( 'CobraVoz: error de conexión con la API: ' . $respuesta->get_error_message() );
				wc_add_notice( __( 'No pudimos conectar con el servicio de cobro CoDi. Inténtalo de nuevo en un momento.', 'cobravoz-codi' ), 'error' );
				return array( 'result' => 'failure' );
			}

			$codigo     = (int) wp_remote_retrieve_response_code( $respuesta );
			$cuerpo_raw = wp_remote_retrieve_body( $respuesta );
			$datos      = json_decode( $cuerpo_raw, true );

			if ( $codigo < 200 || $codigo >= 300 || ! is_array( $datos ) ) {
				$detalle = $this->extraer_error_api( $datos, $cuerpo_raw );
				$nota    = 'CobraVoz: la API respondió HTTP ' . $codigo . ( '' !== $detalle ? ' (' . $detalle . ')' : '.' );
				$order->add_order_note( $nota );
				wc_add_notice( __( 'El servicio de cobro CoDi no pudo generar tu QR. Inténtalo de nuevo.', 'cobravoz-codi' ), 'error' );
				return array( 'result' => 'failure' );
			}

			$qr_url     = '';
			$qr_payload = '';
			$fuente     = isset( $datos['data'] ) && is_array( $datos['data'] ) ? $datos['data'] : $datos;

			if ( ! empty( $fuente['qr_url'] ) ) {
				$qr_url = esc_url_raw( $fuente['qr_url'] );
			}
			if ( ! empty( $fuente['qr_payload'] ) ) {
				$qr_payload = sanitize_text_field( $fuente['qr_payload'] );
			} elseif ( ! empty( $fuente['qr'] ) && is_string( $fuente['qr'] ) ) {
				if ( 0 === strpos( $fuente['qr'], 'http' ) ) {
					$qr_url = esc_url_raw( $fuente['qr'] );
				} else {
					$qr_payload = sanitize_text_field( $fuente['qr'] );
				}
			}

			if ( '' === $qr_url && '' === $qr_payload ) {
				$order->add_order_note( 'CobraVoz: la API no devolvió qr_url ni qr_payload.' );
				wc_add_notice( __( 'El servicio de cobro CoDi no devolvió un QR válido. Inténtalo de nuevo.', 'cobravoz-codi' ), 'error' );
				return array( 'result' => 'failure' );
			}

			$order->update_meta_data( '_cobravoz_referencia', $referencia );
			if ( '' !== $qr_url ) {
				$order->update_meta_data( '_cobravoz_qr_url', $qr_url );
			}
			if ( '' !== $qr_payload ) {
				$order->update_meta_data( '_cobravoz_qr_payload', $qr_payload );
			}
			$order->save();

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
			return apply_filters( 'cobravoz_qr_image_url', $url, $qr_payload, $order );
		}

		/**
		 * Muestra el QR y el estado en la página de gracias, con sondeo AJAX.
		 */
		public function mostrar_qr_en_gracias( $order_id ) {
			$order = wc_get_order( $order_id );
			if ( ! $order ) {
				return;
			}

			$referencia = (string) $order->get_meta( '_cobravoz_referencia' );
			if ( ! $order->is_paid() && '' !== $referencia ) {
				$consulta = $this->consultar_estado_api( $referencia );
				if ( 'pagado' === $consulta['estado'] && $this->monto_coincide( $order, $consulta['monto'] ) ) {
					$this->marcar_pagada( $order, $referencia, 'verificación automática' );
				}
			}

			$cliente = trim( (string) $order->get_formatted_billing_full_name() );
			if ( '' === $cliente ) {
				$cliente = trim( (string) $order->get_billing_email() );
			}
			if ( '' === $cliente ) {
				$cliente = 'Cliente Funifay';
			}

			if ( $order->is_paid() ) {
				echo '<div class="cobravoz-codi-box cobravoz-codi-paid" data-customer="' . esc_attr( $cliente ) . '" style="text-align:center;padding:16px;border:2px solid #16a34a;background:#f0fdf4;color:#14532d;border-radius:12px;margin:10px auto;max-width:520px;">';
				echo '<h2 style="margin:0 0 6px;color:#15803d;font-size:1.25rem;">' . esc_html__( '¡Pago CoDi confirmado!', 'cobravoz-codi' ) . '</h2>';
				echo '<p style="margin:0;"><strong>' . esc_html__( '¡Pago confirmado! Tu pedido llegará mañana a tu domicilio.', 'cobravoz-codi' ) . '</strong></p>';
				echo '<p style="margin:6px 0 0;font-size:0.92em;">' . esc_html__( 'Cliente:', 'cobravoz-codi' ) . ' <strong>' . esc_html( $cliente ) . '</strong></p>';
				echo '</div>';
				return;
			}

			$imagen_qr = $this->url_imagen_qr( $order );

			echo '<div class="cobravoz-codi-box" id="cobravoz-codi-box" data-customer="' . esc_attr( $cliente ) . '" style="text-align:center;padding:12px 16px;border:1px solid #cbd5e1;background:#ffffff;border-radius:12px;margin:8px auto;max-width:520px;">';
			echo '<h2 style="margin:0 0 4px;font-size:1.25rem;">' . esc_html__( 'Paga con CoDi', 'cobravoz-codi' ) . '</h2>';
			echo '<p style="margin:0 0 8px;font-size:0.92rem;color:#334155;">' . esc_html__( 'Escanea el QR con la app de tu banco. Paga ahora y tu pedido llegará mañana a tu domicilio.', 'cobravoz-codi' ) . '</p>';

			if ( '' !== $imagen_qr ) {
				echo '<p style="margin:0 0 8px;"><img src="' . esc_url( $imagen_qr ) . '" alt="' . esc_attr__( 'Código QR de CoDi', 'cobravoz-codi' ) . '" width="200" height="200" style="display:block;margin:0 auto;" /></p>';
			}

			echo '<p style="margin:0 0 4px;font-size:0.92rem;">' . esc_html__( 'Monto:', 'cobravoz-codi' ) . ' <strong>' . wp_kses_post( $order->get_formatted_order_total() ) . '</strong>';
			echo ' &middot; ' . esc_html__( 'Cliente:', 'cobravoz-codi' ) . ' <strong>' . esc_html( $cliente ) . '</strong>';
			echo '</p>';
			echo '<p id="cobravoz-estado" style="margin:0;font-size:0.85rem;color:#475569;">' . esc_html__( 'Esperando tu pago… esta página se actualiza sola.', 'cobravoz-codi' ) . '</p>';
			echo '</div>';

			$nonce = wp_create_nonce( 'cobravoz_estado_' . $order->get_id() );
			?>
			<script>
			(function () {
				var intentos = 0;
				var maxIntentos = 200;
				function mostrarConfirmado() {
					var box = document.getElementById('cobravoz-codi-box') || document.querySelector('.cobravoz-codi-box');
					if (box) {
						box.style.border = '2px solid #16a34a';
						box.style.background = '#f0fdf4';
						box.style.color = '#14532d';
						box.innerHTML = '<h2 style="margin:0 0 8px;color:#15803d;"><?php echo esc_js( __( '¡Pago CoDi confirmado!', 'cobravoz-codi' ) ); ?></h2><p style="margin:0;"><strong><?php echo esc_js( __( '¡Pago confirmado! Actualizando tu pedido…', 'cobravoz-codi' ) ); ?></strong></p>';
					}
					setTimeout(function () {
						try {
							var u = new URL(window.location.href);
							if (!u.searchParams.has('paid')) {
								u.searchParams.set('paid', String(Date.now()));
								window.location.replace(u.toString());
								return;
							}
						} catch (_) {}
						window.location.reload();
					}, 1200);
				}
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
							mostrarConfirmado();
							return;
						}
						if (intentos < maxIntentos) {
							setTimeout(consultar, 3000);
						}
					})
					.catch(function () {
						if (intentos < maxIntentos) {
							setTimeout(consultar, 3000);
						}
					});
				}
				setTimeout(consultar, 2000);
			})();
			</script>
			<?php
		}

		/**
		 * Verifica que el monto pagado coincida con el total de la orden (tolerancia < $0.01).
		 *
		 * @param WC_Order   $order Orden de WooCommerce.
		 * @param float|null $monto Monto reportado por la API o webhook.
		 * @return bool
		 */
		private function monto_coincide( $order, $monto ) {
			if ( null === $monto ) {
				return true;
			}
			return abs( (float) $monto - (float) $order->get_total() ) < 0.01;
		}

		/**
		 * Pregunta a tu API si la referencia ya se pagó y devuelve estado + monto.
		 *
		 * @param string $referencia Referencia interna de cobro.
		 * @return array{estado: string, monto: float|null}
		 */
		private function consultar_estado_api( $referencia ) {
			$vacio = array(
				'estado' => '',
				'monto'  => null,
			);
			if ( '' === $this->api_url || '' === $referencia ) {
				return $vacio;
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
				return $vacio;
			}

			$datos = json_decode( wp_remote_retrieve_body( $respuesta ), true );
			if ( ! is_array( $datos ) ) {
				return $vacio;
			}

			$fuente = isset( $datos['data'] ) && is_array( $datos['data'] ) ? $datos['data'] : $datos;
			$estado = isset( $fuente['estado'] ) ? strtolower( sanitize_text_field( $fuente['estado'] ) ) : '';
			$monto  = null;
			if ( isset( $fuente['monto'] ) && is_numeric( $fuente['monto'] ) ) {
				$monto = (float) $fuente['monto'];
			} elseif ( isset( $fuente['amount'] ) && is_numeric( $fuente['amount'] ) ) {
				$monto = (float) $fuente['amount'];
			}

			if ( in_array( $estado, array( 'pagado', 'paid', 'completado', 'completed', 'success' ), true ) ) {
				return array(
					'estado' => 'pagado',
					'monto'  => $monto,
				);
			}
			if ( in_array( $estado, array( 'pendiente', 'pending', 'esperando', 'waiting' ), true ) ) {
				return array(
					'estado' => 'pendiente',
					'monto'  => $monto,
				);
			}
			return $vacio;
		}

		/**
		 * Marca la orden como pagada una sola vez e invalida la referencia activa para evitar reutilización.
		 */
		private function marcar_pagada( $order, $referencia, $origen ) {
			if ( $order->is_paid() || 'yes' === (string) $order->get_meta( '_cobravoz_referencia_usada' ) ) {
				return;
			}
			$order->payment_complete( $referencia );
			$order->update_meta_data( '_cobravoz_referencia_pagada', $referencia );
			$order->update_meta_data( '_cobravoz_referencia_usada', 'yes' );
			$order->delete_meta_data( '_cobravoz_referencia' );
			$order->save();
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
			$consulta   = $this->consultar_estado_api( $referencia );

			if ( 'pagado' === $consulta['estado'] && $this->monto_coincide( $order, $consulta['monto'] ) ) {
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
		 * Valida el secreto del webhook (fail-closed: rechaza si está vacío o no coincide).
		 */
		public function validar_webhook( $request ) {
			if ( '' === $this->webhook_secret ) {
				return new WP_Error(
					'cobravoz_webhook_disabled',
					__( 'Webhook deshabilitado: configura el secreto del webhook en los ajustes de CobraVoz.', 'cobravoz-codi' ),
					array( 'status' => 403 )
				);
			}
			$recibido = (string) $request->get_header( 'x-cobravoz-secret' );
			if ( '' === $recibido || ! hash_equals( $this->webhook_secret, $recibido ) ) {
				return new WP_Error(
					'cobravoz_webhook_unauthorized',
					__( 'Firma de webhook inválida.', 'cobravoz-codi' ),
					array( 'status' => 403 )
				);
			}
			return true;
		}

		/**
		 * Recibe el aviso de pago de tu Lambda, valida monto y estado contra AWS y marca la orden pagada (compatible con HPOS).
		 */
		public function recibir_webhook( $request ) {
			$referencia = sanitize_text_field( (string) $request->get_param( 'referencia' ) );
			$estado     = strtolower( sanitize_text_field( (string) $request->get_param( 'estado' ) ) );
			$monto_raw  = $request->get_param( 'monto' );
			if ( null === $monto_raw ) {
				$monto_raw = $request->get_param( 'amount' );
			}
			$monto_req = is_numeric( $monto_raw ) ? (float) $monto_raw : null;

			if ( '' === $referencia ) {
				return new WP_REST_Response( array( 'ok' => false, 'error' => 'Falta la referencia.' ), 400 );
			}

			$ordenes = wc_get_orders(
				array(
					'limit'      => 1,
					'meta_query' => array( // phpcs:ignore WordPress.DB.SlowDBQuery
						array(
							'key'     => '_cobravoz_referencia',
							'value'   => $referencia,
							'compare' => '=',
						),
					),
				)
			);

			if ( empty( $ordenes ) ) {
				return new WP_REST_Response( array( 'ok' => false, 'error' => 'Orden no encontrada para esa referencia.' ), 404 );
			}

			$order = $ordenes[0];

			if ( ! $this->monto_coincide( $order, $monto_req ) ) {
				$order->add_order_note( 'CobraVoz: webhook rechazado por diferencia de monto.' );
				return new WP_REST_Response( array( 'ok' => false, 'error' => 'Monto no coincide con el total de la orden.' ), 400 );
			}

			if ( in_array( $estado, array( 'pagado', 'paid', 'completado', 'completed', 'success' ), true ) ) {
				$verificacion = $this->consultar_estado_api( $referencia );
				if ( 'pagado' !== $verificacion['estado'] || ! $this->monto_coincide( $order, $verificacion['monto'] ) ) {
					$order->add_order_note( 'CobraVoz: webhook no verificado contra la API de AWS.' );
					return new WP_REST_Response( array( 'ok' => false, 'error' => 'Pago no verificado con la API.' ), 409 );
				}
				$this->marcar_pagada( $order, $referencia, 'webhook' );
			} else {
				$order->add_order_note( 'CobraVoz: webhook recibido con estado "' . $estado . '".' );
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
