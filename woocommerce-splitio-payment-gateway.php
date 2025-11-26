<?php 
/*
Plugin Name: WooCommerce Splitio Payment Gateway
Plugin URI: http://www.splitio.com
Description: Split the cost, share the fun
Author: splitio.com
Version: 1.0
Author URI: http://www.splitio.com
*/


// ### DEFINE ### //

	define("wcsplitio_current_date", date_i18n("Y-m-d"));
	define("wcsplitio_current_time", date_i18n("G:i:s"));
	define("wcsplitio_plugin_path", WP_PLUGIN_URL.'/'.str_replace(basename( __FILE__),"",plugin_basename(__FILE__)));
	define('wcsplitio_plugin_dir', trailingslashit( plugin_dir_path( __FILE__ ) ));
	define("wcsplitio_theme_path", get_bloginfo('template_url').'/');
	define("wcsplitio_theme_dir", get_theme_root().'/'.get_template().'/');
	define("wcsplitio_blog_path", get_bloginfo('url').'/');
	
	//uploads path
	$wcsplitio_wp_upload_dir = wp_upload_dir();
	define("wcsplitio_uploads_path", $wcsplitio_wp_upload_dir['baseurl'].'/');
	define("wcsplitio_uploads_dir", $wcsplitio_wp_upload_dir['basedir'].'/');
	
	//user
	define("wcsplitio_user_ip", $_SERVER["REMOTE_ADDR"]);
	define("wcsplitio_user_browser", $_SERVER["HTTP_USER_AGENT"]);
	define("wcsplitio_user_referrer", $_SERVER["HTTP_REFERER"]);
	
	//splitio
	define("wcsplitio_main_url", "https://www.splitio.com/");
	define("wcsplitio_main_url_ssl", "https://www.splitio.com/");
	
// ### DEFINE - END ### //



// ### GENERAL FUNCTIONS ### //

	//wp plugin installation
	function wcsplitio_install() {
		
		global $wpdb;
		
		$wcsplitio_inastall_chk = get_option( 'wcsplitio_version' );
		
		if (!$wcsplitio_inastall_chk) {
		
			update_option("wcsplitio_version", "1.0");
																																					
		}
		
	}
	
	
	//wp plugin uninstallation
	function wcsplitio_uninstall () {
		
		//
		
	}
	
	
	/* WooCommerce fallback notice. */
	function woocommerce_wcsplitio_fallback_notice() {
		echo '<div class="error"><p>' . sprintf( __( 'WooCommerce Splitio Payment Gateway depends on the last version of %s to work!', 'WC_Splitio_Payment_Gateway' ), '<a href="http://wordpress.org/extend/plugins/woocommerce/">WooCommerce</a>' ) . '</p></div>';
	}
	
	
	/* Load functions. */
	function wcsplitio_custom_payment_gateway_load() {
		if ( ! class_exists( 'WC_Payment_Gateway' ) ) {
			add_action( 'admin_notices', 'woocommerce_wcsplitio_fallback_notice' );
			return;
		}
	   
		function wc_Splitio_add_gateway( $methods ) {
			$methods[] = 'WC_Splitio_Payment_Gateway';
			return $methods;
		}
		add_filter( 'woocommerce_payment_gateways', 'wc_Splitio_add_gateway' );
		
		$wcSplitio_settings = get_option( 'woocommerce_wcSplitio_settings' );
		
		// Include the WooCommerce Custom Payment Gateways classes.
		require_once plugin_dir_path( __FILE__ ) . 'class-wc-splitio_payment_gateway.php';
		if ($wcSplitio_settings['wcsplitio_stock_restore'] == "yes") require_once plugin_dir_path( __FILE__ ) . 'class-wc_splitio_stock_restore.php';
	
	}
	
	add_action( 'plugins_loaded', 'wcsplitio_custom_payment_gateway_load', 0 );
	
	
	
	/* Adds custom settings url in plugins page. */
	function wcSplitio_action_links( $links ) {
		$settings = array(
			'settings' => sprintf(
			'<a href="%s">%s</a>',
			admin_url( 'admin.php?page=wc-settings&tab=checkout&section=wc_splitio_payment_gateway' ),
			__( 'Payment Gateways', 'WC_Splitio_Payment_Gateway' )
			)
		);
	
		return array_merge( $settings, $links );
	}
	add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), 'wcSplitio_action_links' );

	
	//display messages in admin
	function wcsplitio_display_messages_admin ($message) {
		
		if ($message) {
		
			if (in_array("add", $message)) echo '<div class="updated"><p><strong>successfully added</strong></p></div>';
			else if (in_array("edit", $message)) echo '<div class="updated"><p><strong>successfully updated</strong></p></div>';
			else if (in_array("delete", $message)) echo '<div class="updated"><p><strong>successfully deleted</strong></p></div>';
			else if (in_array("curl_error", $message)) echo '<div class="error"><p><strong>ERROR: cURL is NOT installed on this server</strong></p></div>';
			else if (in_array("access_token_error", $message)) echo '<div class="error"><p><strong>Please enter access token</strong></p></div>';
			else if (in_array("access_token_wrong", $message)) echo '<div class="error"><p><strong>Access Token that you enter is wrong</strong></p></div>';
			else echo '<div class="updated"><p><strong>'.$message[0].'</strong></p></div>';
	
		}
		
	}
	
	
	/* Process the payment and return the result. */
	function wcsplitio_postPrepare ($string) {
	
		return 	urlencode(trim(preg_replace('/\s+/', ' ', $string)));
		
	}
	
	
	//get photo url
	function wcsplitio_get_the_post_thumbnail_src($img) {
		
  		return (preg_match('~\bsrc="([^"]++)"~', $img, $matches)) ? $matches[1] : '';
		
	}
	
	
	//get order_id
	function wcsplitio_get_order_id ($order_id, $result) {
		
		if ( defined( 'SPLITIO_OUR_SHOP_CHECKOUT' ) ) {
			$order = wc_get_order( $order_id );
			$order->update_status('processing', __( 'Your order wont be shipped until the funds have cleared in our account.', 'woocommerce' ));
			$order->reduce_order_stock();
			$total = $order->get_total();
			$currency = get_woocommerce_currency();
					
			$array = array("chk" => "ok", "order_id" => $order_id, "total" => $total, "currency" => $currency);
			echo json_encode ($array);
			exit;
		}
		
	}
	
	
	//encode for json
	function wcsplitio_encodeFor_json ($text) {
		
		$convmap = array(0x80, 0xffff, 0, 0xffff);
		return mb_encode_numericentity($text, $convmap, 'UTF-8');
	
	}
	
	
	//strip before db inputs
	function wcsplitio_striphtml ($text) {
		$text = htmlspecialchars (@addslashes ($text));
		$text = trim ($text);
		return $text;
	}
	
	
	function wcsplitio_price_list_text () {
	
		global $product;
		
		echo '<div class="product-meta">Get 3 friends and pay only ' . wc_price ($product->price / 3) . '</div>';
		
	}
	
	
	function wcsplitio_price_text () {
		
		global $product;
		
		echo '<div class="product-meta">Get 3 friends and pay only ' . wc_price ($product->price / 3) . '</div>';
		
	}
	
// ### GENERAL FUNCTIONS - END ### //



// ### GENEREAL WP ACTIONS ### //
	
	//https://docs.woocommerce.com/wc-apidocs/hook-docs.html
	
	add_filter( 'woocommerce_checkout_order_processed', 'wcsplitio_get_order_id', 10, 2 );
	
	//da ispise text na listi proizvoda odmah ispod cene
	add_action('woocommerce_after_shop_loop_item','wcsplitio_price_list_text');
	
	//da ispise text na stranici proizvoda odmah ispod cene
	add_action('woocommerce_single_product_summary','wcsplitio_price_text', 15);
	
// ### GENEREAL WP ACTIONS - END ### //


























?>