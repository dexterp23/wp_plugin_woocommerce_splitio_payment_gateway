<?php
/**
 * WC wcSplitio Gateway Class.
 * Built the wcSplitio method.
 */
if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly
class WC_Splitio_Payment_Gateway extends WC_Payment_Gateway {

    /**
     * Constructor for the gateway.
     *
     * @return void
     */
    public function __construct() {
        global $woocommerce;

        $this->id             = 'WC_Splitio_Payment_Gateway';
        $this->icon           = apply_filters( 'woocommerce_wcSplitio_icon', '' );
		$this->order_button_text  = __( 'Proceed to Splitio', 'woocommerce' );
        $this->has_fields     = false;
        $this->method_title   = __( 'Splitio', 'wcwcSplitio' );

        // Load the form fields.
        $this->init_form_fields();

        // Load the settings.
        $this->init_settings();

        // Define user set variables.
		$this->wcsplitio_access_token          = $this->settings['wcsplitio_access_token'];
		$this->title          = $this->settings['title'];
		$this->description    = $this->settings['description'];
		$this->wcsplitio_stock_restore    = $this->settings['wcsplitio_stock_restore'];
		$this->enable_for_methods = $this->get_option( 'enable_for_methods', array() );
		
		$access_token = $_REQUEST[$this->plugin_id.$this->id.'_wcsplitio_access_token'];
		$access_token_old = get_option( 'wcsplitio_access_token' );
		
		if ($access_token) {
			
			if (!$access_token_old) {
				
				if(function_exists('curl_version')) {
					
					$fields = array(
							'url' => urlencode(wcsplitio_blog_path),
							'url_plugin' => urlencode(wcsplitio_plugin_path),
							'type' => urlencode("woocommerce"),
							'page' => urlencode("plugin_setup")
					);
					
					//url-ify the data for the POST
					foreach($fields as $key=>$value) { $fields_string .= $key.'='.$value.'&'; }
					rtrim($fields_string, '&');

					$curl = curl_init();
					curl_setopt_array($curl, array(
						CURLOPT_RETURNTRANSFER => true,
						CURLOPT_FOLLOWLOCATION => true,
						CURLOPT_SSL_VERIFYPEER => 0, 
						CURLOPT_USERPWD => 'ShopPlugin:'.$access_token,
						CURLOPT_USERAGENT => $_SERVER['HTTP_USER_AGENT'],
						CURLOPT_URL => wcsplitio_main_url.'action.php',
						CURLOPT_POST => count($fields),
						CURLOPT_POSTFIELDS => $fields_string
					));
					$resp = curl_exec($curl);
					curl_close($curl);
					
					$respond = json_decode ($resp, true);
					
					if ($respond['chk'] == "ok") {
						
						update_option ( 'wcsplitio_access_token', $access_token );
						
					} else {
						
						$errors[] = $respond['message'];
							
					}
					
				} else { //if(function_exists('curl_version'))
					
					$errors[] = 'curl_error';
						
				}
				
			} //if (!$access_token_old)
			
		}

		
		if ( !empty( $errors ) ) $_SESSION['admin_message'] = $errors;
		
        // Actions.
        if ( version_compare( WOOCOMMERCE_VERSION, '2.0.0', '>=' ) )
            add_action( 'woocommerce_update_options_payment_gateways_' . $this->id, array( &$this, 'process_admin_options' ) );
        else
            add_action( 'woocommerce_update_options_payment_gateways', array( &$this, 'process_admin_options' ) );
			
			
    }

		
	public function get_icon() {
		$icon_html = '<img src="'.wcsplitio_main_url.'images/plugin_ico.png" />';
		$icon_html .= '<a href="'.wcsplitio_main_url.'popup-what-is" style=" float: right; line-height: 52px; font-size: .83em;" onclick="javascript:window.open(\''.wcsplitio_main_url.'popup-what-is\',\'WCSplitio\',\'toolbar=no, location=no, directories=no, status=no, menubar=no, scrollbars=yes, resizable=yes, width=970, height=700\'); return false;" title="' . esc_attr__( 'What is Splitio?', 'woocommerce' ) . '">' . esc_attr__( 'What is Splitio?', 'woocommerce' ) . '</a>';
		return apply_filters( 'woocommerce_gateway_icon', $icon_html, $this->id );
	}
	
	
    /* Admin Panel Options.*/
	function admin_options() {
		?>
        <?php
		if ($this->settings['wcsplitio_access_token'] != get_option( 'wcsplitio_access_token' )) $_SESSION['admin_message'] = array ('access_token_wrong');
		wcsplitio_display_messages_admin ($_SESSION['admin_message']);
		unset ($_SESSION['admin_message']);
		?>
		<h3><?php _e('Splitio','wcwcSplitio'); ?></h3>
    	<table class="form-table">
    		<?php $this->generate_settings_html(); ?>
		</table> 
		<?php if (!get_option( 'wcsplitio_access_token' )) { ?><span class="dashicons dashicons-warning"></span> <a href="<?php echo wcsplitio_main_url_ssl; ?>index.php?plugin-shop-setup=1" target="_blank">If you do not have access token click here and get it from Splitio</a><?php } ?>
		<?php
    }

    /* Initialise Gateway Settings Form Fields. */
    public function init_form_fields() {
    	global $woocommerce;

    	$shipping_methods = array();

    	if ( is_admin() ) {
			
			if (!get_option( 'wcsplitio_access_token' )) {
				
				$this->form_fields = array(
					'wcsplitio_access_token' => array(
						'title' => __( 'Access Token', 'wcwcSplitio' ),
						'type' => 'text',
						'description' => __( 'Paste access token from Splitio.', 'wcwcSplitio' )
					)
				);

			} else {
			
				$this->form_fields = array(
					'enabled' => array(
						'title' => __( 'Enable/Disable', 'wcwcSplitio' ),
						'type' => 'checkbox',
						'label' => __( 'Enable Splitio', 'wcwcSplitio' ),
						'default' => 'no'
					),
					'wcsplitio_stock_restore' => array(
						'title' => __( 'Stock Restore', 'wcwcSplitio' ),
						'type' => 'checkbox',
						'label' => __( 'I want Splitio.com to do my stock restore', 'wcwcSplitio' ),
						'default' => 'no'
					),
					'wcsplitio_access_token' => array(
						'title' => __( 'Access Token', 'wcwcSplitio' ),
						'type' => 'text',
						'description' => __( 'Paste access token from Splitio.', 'wcwcSplitio' )
					),
					'title' => array(
						'title' => __( 'Title', 'wcwcSplitio' ),
						'type' => 'text',
						'default' => __( 'Splitio', 'wcwcSplitio' )
					),
					'description' => array(
						'title' => __( 'Description', 'wcwcSplitio' ),
						'type' => 'textarea',
						'description' => __( 'This controls the description which the user sees during checkout.', 'wcwcSplitio' ),
						'default' => __( 'Desctiptions for Splitio.', 'wcwcSplitio' )
					)
				);
				
			}
			
		}

    }

	
	
	function process_payment ($order_id) {
		
		global $woocommerce;
		
		$order = new WC_Order( $order_id );
		
		if(function_exists('curl_version')) {
			
			$fields_1 = array(
					'page' => wcsplitio_postPrepare("plugin_order"),
					'order_id' => wcsplitio_postPrepare($order_id),
					'first_name' => wcsplitio_postPrepare($order->shipping_first_name),
					'last_name' => wcsplitio_postPrepare($order->shipping_last_name),
					'company' => wcsplitio_postPrepare($order->shipping_company),
					'address1' => wcsplitio_postPrepare($order->shipping_address_1),
					'address2' => wcsplitio_postPrepare($order->shipping_address_2),
					'city' => wcsplitio_postPrepare($order->shipping_city),
					'state' => wcsplitio_postPrepare($order->shipping_state),
					'country' => wcsplitio_postPrepare($order->shipping_country),
					'zip' => wcsplitio_postPrepare($order->shipping_postcode),
					'email' => wcsplitio_postPrepare($order->billing_email),
					'phone_number' => wcsplitio_postPrepare($order->billing_phone),
					'currency_code' => wcsplitio_postPrepare(get_woocommerce_currency()),
					'product_count' => wcsplitio_postPrepare (count ($order->get_items())),
					'total' => wcsplitio_postPrepare ($order->get_total()),
					'subtotal' => wcsplitio_postPrepare ($order->get_subtotal()),
					'total_discount' => wcsplitio_postPrepare ($order->get_total_discount()),
					'total_shipping' => wcsplitio_postPrepare ($order->get_total_shipping()),
					'total_tax' => wcsplitio_postPrepare ($order->get_total_tax()),
					'order_url'  => wcsplitio_postPrepare ($order->get_view_order_url()),
					'shop_return'  => wcsplitio_postPrepare ($woocommerce->cart->get_checkout_url()),
					'shop_lang'  => wcsplitio_postPrepare ("en")
			);
			
			//products
			$br = 1;
			foreach ( $order->get_items() as $k => $v ) {
				
				$_product = $order->get_product_from_item($v);
				$product_id = $_product->id;
				
				$fields_2['product_id_' . $br] = wcsplitio_postPrepare ($product_id);
				$fields_2['product_title_' . $br] = wcsplitio_postPrepare ($v['name']);
				$fields_2['product_qty_' . $br] = wcsplitio_postPrepare ($v['qty']);
				$fields_2['product_price_' . $br] = wcsplitio_postPrepare ($order->get_item_subtotal( $v, false ));
				$fields_2['product_photo_' . $br] = wcsplitio_postPrepare (wcsplitio_get_the_post_thumbnail_src ($_product->get_image( 'full' )));
				$fields_2['product_url_' . $br] = wcsplitio_postPrepare (get_permalink( $product_id ));
				$br++;
				
			}
			
			
			$fields = array_merge($fields_1, $fields_2);
			
			//url-ify the data for the POST
			foreach($fields as $key=>$value) { $fields_string .= $key.'='.$value.'&'; }
			rtrim($fields_string, '&');

			$curl = curl_init();
			curl_setopt_array($curl, array(
				CURLOPT_RETURNTRANSFER => true,
				CURLOPT_FOLLOWLOCATION => true,
				CURLOPT_SSL_VERIFYPEER => 0, 
				CURLOPT_USERPWD => 'ShopPlugin:'.get_option( 'wcsplitio_access_token' ),
				CURLOPT_USERAGENT => $_SERVER['HTTP_USER_AGENT'],
				CURLOPT_URL => wcsplitio_main_url.'action.php',
				CURLOPT_POST => count($fields),
				CURLOPT_POSTFIELDS => $fields_string
			));
			$resp = curl_exec($curl);
			curl_close($curl);
			
			$respond = json_decode ($resp, true);
			//print_r ($resp);
			
			if ($respond['chk'] == "ok") {

				// Return thankyou redirect
				return array(
					'result' 	=> 'success',
					'redirect'	=> wcsplitio_main_url_ssl.'plugin-cart/'.$respond['uniq']
				);
				
			} else {
				
				return array(
					'result' 	=> 'failure'
				);
				
			}

		} //if(function_exists('curl_version'))
		
	} //function process_payment ($order_id)
	

}
