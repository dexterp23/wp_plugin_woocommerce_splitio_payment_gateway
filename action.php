<?php
if (!@include_once ("../../../../wp-config.php")) {
	if (!@include_once ("../../../wp-config.php")) {
		if (!@include_once ("../../wp-config.php")) {
			if (!@include_once ("../wp-config.php")) {
				if (!@include_once ("wp-config.php")) {
					
				}
			}
		}
	}
}


//get page
$page = $_REQUEST['page'];


switch ($page) {
	
	
	
	//order_cancel_chk
	case "order_cancel_chk": 
		
		$access_token = $_SERVER['PHP_AUTH_PW'];
		$order_id = $_POST['order_id'];
		$array = array();
		
		if ($order_id > 0 && $access_token == get_option( 'wcsplitio_access_token' )) {
			
			$order = wc_get_order( $order_id );

			$array = array("chk" => "ok", "order_status" => $order->get_status());
			
		} else {
			
			$array = array("chk" => "error");
			
		}
		
		echo json_encode ($array);

	break;
	//order_cancel_chk end	
	
	
	
	//get_shipping
	case "get_shipping": 
		
		$access_token = $_SERVER['PHP_AUTH_PW'];
		$products_array = json_decode (stripslashes ($_POST['products']), true);
		$shipping_array = json_decode (stripslashes ($_POST['shipping']), true);
		$currency = get_woocommerce_currency();
		$array = array();
		
		if (is_array ($products_array) && is_array ($shipping_array) && $access_token == get_option( 'wcsplitio_access_token' )) {
			
			
			foreach ($products_array as $k => $v) {
				
				$product_id = $v['product_id'];
				$quantity = $v['quantity'];
				$the_product = wc_get_product ($product_id);
				
				$cart_item_key = WC()->cart->add_to_cart( $product_id, $quantity );
				
			}
			
			WC()->customer->set_shipping_country( $shipping_array['s_country'] );
			WC()->customer->set_shipping_state( $shipping_array['s_state'] );
			WC()->customer->set_shipping_postcode( $shipping_array['s_postcode'] );

			if ( ! defined('WOOCOMMERCE_CART') ) define( 'WOOCOMMERCE_CART', true );
			WC()->cart->calculate_totals();
			
			//taxes
			$taxes = 0;
			foreach ( WC()->cart->get_tax_totals() as $code => $tax ) {
			
				$taxes += $tax->amount;
			
			}
			
			//shipping
			$packages = WC()->shipping->get_packages();
			$shipping = array();
			foreach ( $packages[0]['rates'] as $k => $v ) {
				
				$shipping[] = array ('id' => $v->id, 'label' => $v->label, 'cost' => $v->cost, 'currency' => $currency);
				
			}
			
			$array = array("chk" => "ok", "shipping" => $shipping, "taxes" => $taxes, 'currency' => $currency);
			
		} else {
			
			$array = array("chk" => "error");
			
		}
		
		echo json_encode ($array);

	break;
	//get_shipping end	
	
	
	
	//sub_order_completed
	case "sub_order_completed": 
		
		$access_token = $_SERVER['PHP_AUTH_PW'];
		$order_id = $_POST['order_id'];
		$array = array();
		
		if ($order_id > 0 && $access_token == get_option( 'wcsplitio_access_token' )) {
			
			$order = wc_get_order( $order_id );
			
			if ($order && $order->get_status() != "cancelled") {
				
				$order->update_status('completed', __( 'Order is fully paid.', 'woocommerce' ));
				$array = array("chk" => "ok");
				
			} else {
				
				$array = array("chk" => "error");
				
			}
			
		} else {
			
			$array = array("chk" => "error");
			
		}
		
		echo json_encode ($array);

	break;
	//sub_order_completed end	
	
	
	
	//sync_sub_order
	case "sync_sub_order": 
		
		$access_token = $_SERVER['PHP_AUTH_PW'];
		$order_id = $_POST['order_id'];
		$array = array();
		
		if ($order_id > 0 && $access_token == get_option( 'wcsplitio_access_token' )) {
			
			$order = wc_get_order( $order_id );

			$array = array("chk" => "ok", "order_status" => $order->get_status());
			
		} else {
			
			$array = array("chk" => "error");
			
		}
		
		echo json_encode ($array);

	break;
	//sync_sub_order end	
	
	
	
	
	//sub_order_cancel
	case "sub_order_cancel": 
		
		$access_token = $_SERVER['PHP_AUTH_PW'];
		$order_id = $_POST['order_id'];
		$array = array();
		
		if ($order_id > 0 && $access_token == get_option( 'wcsplitio_access_token' )) {
			
			$order = wc_get_order( $order_id );
			$payment_method = get_post_meta( $order->id, '_payment_method', true );
			
			if ($order && $order->get_status() != "cancelled") {
				
				if ($payment_method == "WC_Splitio_Payment_Gateway") $order->update_status('cancelled', __( 'Order is cancelled by Splitio. No refund needed.', 'woocommerce' ));
				$array = array("chk" => "ok", "payment_method" => $payment_method);
				
			} else {
				
				$array = array("chk" => "error");
				
			}
			
		} else {
			
			$array = array("chk" => "error");
			
		}
		
		echo json_encode ($array);

	break;
	//sub_order_cancel end	




	//suborder_create
	case "suborder_create": 
		
		$access_token = $_SERVER['PHP_AUTH_PW'];
		$array = array();
		
		if ($access_token == get_option( 'wcsplitio_access_token' )) {

			$data = array();

			$product_array = explode ("|", $_POST['product_array']);
			foreach ($product_array as $k => $v) {
				
				$product_shop_id = $_POST['product_shop_'.$v];
				$product_id = $_POST['product_id_original_'.$v];
				$quantity = $_POST['product_qty_'.$v];
				$the_product = wc_get_product ($product_id);
				
				if ($the_product->manage_stock == "yes") {
					
					if ( ($the_product->get_total_stock() < $quantity && $the_product->backorders == "no") || $the_product->stock_status == "outofstock" ) {
						$data[] = array ('message_define' => 'lang_error_out_of_stock', 'argg' => array ($the_product->post->post_title));
					}
					
				}
				
				if ($the_product->sold_individually == "yes") {
					if ($quantity > 1) $data[] = array ('message_define' => 'lang_error_sold_individually', 'argg' => array ($the_product->post->post_title));
				}
				
				
				$cart_item_key = WC()->cart->add_to_cart( $product_id, $quantity );
				
				if (!$cart_item_key) {
					if ($quantity > 1) $data[] = array ('message_define' => 'lang_error_cannot_make_order', 'argg' => array ($the_product->post->post_title));
				}
				
			}
			
			//print_r (WC()->cart->get_cart());
			
			if (count($data) == 0) {
				
				$_POST['payment_method'] = 'WC_Splitio_Payment_Gateway';
				WC()->checkout->posted['payment_method'] = $_POST['payment_method'];
				$_POST['_wpnonce'] = wp_create_nonce( 'woocommerce-process_checkout' );
				WC()->checkout->posted['_wpnonce'] = $_POST['_wpnonce'];
				$_POST['order_comments'] = htmlspecialchars_decode ($_POST['order_notes']);
				WC()->checkout->posted['order_comments'] = $_POST['order_comments'];
				
				$_POST['billing_first_name'] = htmlspecialchars_decode ($_POST['bill_first_name']);
				$_POST['billing_last_name'] = htmlspecialchars_decode ($_POST['bill_last_name']);
				$_POST['billing_company'] = htmlspecialchars_decode ($_POST['bill_company']);
				$_POST['billing_country'] = htmlspecialchars_decode ($_POST['bill_country']);
				$_POST['billing_address_1'] = htmlspecialchars_decode ($_POST['bill_address1']);
				$_POST['billing_address_2'] = htmlspecialchars_decode ($_POST['bill_address2']);
				$_POST['billing_city'] = htmlspecialchars_decode ($_POST['bill_city']);
				$_POST['billing_state'] = htmlspecialchars_decode ($_POST['bill_state']);
				$_POST['billing_postcode'] = htmlspecialchars_decode ($_POST['bill_zip']);
				$_POST['billing_email'] = htmlspecialchars_decode ($_POST['email']);
				$_POST['billing_phone'] = htmlspecialchars_decode ($_POST['phone_number']);
				
				$_POST['shipping_first_name'] = htmlspecialchars_decode ($_POST['first_name']);
				$_POST['shipping_last_name'] = htmlspecialchars_decode ($_POST['last_name']);
				$_POST['shipping_company'] = htmlspecialchars_decode ($_POST['company']);
				$_POST['shipping_country'] = htmlspecialchars_decode ($_POST['country']);
				$_POST['shipping_address_1'] = htmlspecialchars_decode ($_POST['address1']);
				$_POST['shipping_address_2'] = htmlspecialchars_decode ($_POST['address2']);
				$_POST['shipping_city'] = htmlspecialchars_decode ($_POST['city']);
				$_POST['shipping_state'] = htmlspecialchars_decode ($_POST['state']);
				$_POST['shipping_postcode'] = htmlspecialchars_decode ($_POST['zip']);
				
				WC()->checkout->posted['billing_first_name'] = $_POST['billing_first_name'];
				WC()->checkout->posted['billing_last_name'] = $_POST['billing_last_name'];
				WC()->checkout->posted['billing_company'] = $_POST['billing_company'];
				WC()->checkout->posted['billing_country'] = $_POST['billing_country'];
				WC()->checkout->posted['billing_address_1'] = $_POST['billing_address_1'];
				WC()->checkout->posted['billing_address_2'] = $_POST['billing_address_2'];
				WC()->checkout->posted['billing_city'] = $_POST['billing_city'];
				WC()->checkout->posted['billing_state'] = $_POST['billing_state'];
				WC()->checkout->posted['billing_postcode'] = $_POST['billing_postcode'];
				WC()->checkout->posted['billing_email'] = $_POST['billing_email'];
				WC()->checkout->posted['billing_phone'] = $_POST['billing_phone'];
				
				WC()->checkout->posted['shipping_first_name'] = $_POST['shipping_first_name'];
				WC()->checkout->posted['shipping_last_name'] = $_POST['shipping_last_name'];
				WC()->checkout->posted['shipping_company'] = $_POST['shipping_company'];
				WC()->checkout->posted['shipping_country'] = $_POST['shipping_country'];
				WC()->checkout->posted['shipping_address_1'] = $_POST['shipping_address_1'];
				WC()->checkout->posted['shipping_address_2'] = $_POST['shipping_address_2'];
				WC()->checkout->posted['shipping_city'] = $_POST['shipping_city'];
				WC()->checkout->posted['shipping_state'] = $_POST['shipping_state'];
				WC()->checkout->posted['shipping_postcode'] = $_POST['shipping_postcode'];
				
				//add shipping
				$shipping_array = json_decode (stripslashes ($_POST['shipping_array']), true);
				$chosen_shipping_methods[ 0 ] = wc_clean( $shipping_array[$product_shop_id]['id'] );
				$_POST['shipping_method'] = $chosen_shipping_methods;
				WC()->checkout->posted['shipping_method'] = $chosen_shipping_methods;
				
				WC()->customer->set_shipping_country( $_POST['shipping_country'] );
				WC()->customer->set_shipping_state( $_POST['shipping_state'] );
				WC()->customer->set_shipping_postcode( $_POST['shipping_postcode'] );
				if ( ! defined('WOOCOMMERCE_CART') ) define( 'WOOCOMMERCE_CART', true );
				WC()->cart->calculate_totals();
				$packages = WC()->shipping->get_packages();
				$shipping_method_counts[ 0 ] = wc_clean( sizeof ($packages[0]['rates']) );
				WC()->session->set( 'shipping_method_counts', $shipping_method_counts );

				if ( ! defined( 'SPLITIO_OUR_SHOP_CHECKOUT' ) ) define( 'SPLITIO_OUR_SHOP_CHECKOUT', true );
				WC()->checkout()->process_checkout();
				
			} else { //if (count($data) == 0)
			
				$array = array("chk" => "error", 'data' => $data);	
				
			}
			
		} else { //if ($access_token == get_option( 'wcsplitio_access_token' ))
			
			$array = array("chk" => "error");
			
		}
		
		echo json_encode ($array);

	break;
	//suborder_create end	
	
	
	
	//sync_products
	case "sync_products": 
		
		$access_token = $_SERVER['PHP_AUTH_PW'];
		$pagging_start = $_POST['pagging_start'];
		$pagging_end = $_POST['pagging_end'];
		$pagging = $_POST['pagging'];
		$array = array();
		$data = array();
		$store_settings = array();
		
		if ($access_token == get_option( 'wcsplitio_access_token' )) {
			
			//categories
			$args_cat = array(
				'type'                     => 'post',
				'child_of'                 => 0,
				'parent'                   => '',
				'orderby'                  => 'name',
				'order'                    => 'ASC',
				'hide_empty'               => 0,
				'hierarchical'             => 1,
				'exclude'                  => '',
				'include'                  => '',
				'number'                   => '',
				'taxonomy'                 => 'product_cat',
				'pad_counts'               => false 
			
			); 
			
			$categories = get_categories( $args_cat );
			$category_array = array();
			
			foreach ($categories as $k => $v) {
				
				$parent_array = get_term_by('id', $v->parent, 'product_cat');
				$parent_name = $parent_array->name;
				$v->parent_name = $parent_name;
				$category_array[] = $v;
				
			}

			//products
			$products_count = get_posts( array( 'post_type' => 'product', 'post_status' => 'any') );
			$PageSize = $pagging_end - $pagging_start;
			$posts = get_posts( array( 'post_type' => 'product', 'post_status' => 'any', 'posts_per_page' => $PageSize, 'offset' => $pagging_start) );
			$currency = get_woocommerce_currency();
			
			foreach ($posts as $k => $v) {
				
				$the_product = wc_get_product ($v);
				
				$terms = get_the_terms( $v->ID, 'product_tag');
				$tag_array = array();
				if (is_array ($terms)) {
					foreach ($terms as $k_terms => $v_terms) {
						$tag_array[] = array ('name' => $v_terms->name, 'slug' => $v_terms->slug);
					}
				}
				
				$cats = get_the_terms( $v->ID, 'product_cat' );
				$cat_array = array();
				if (is_array ($cats)) {
					foreach ($cats as $k_cats => $v_cats) {
						$cat_array[] = array ('name' => $v_cats->name, 'slug' => $v_cats->slug);
					}
				}
				
				$gallery = $the_product->get_gallery_attachment_ids();
				$gallery_array = array();
				if (is_array ($gallery)) {
					foreach( $gallery as $k_gallery => $v_gallery ) {
						$gallery_array[] = array ('photo' => wp_get_attachment_url($v_gallery));
					}
				}
				
				/*
				//atributes
				$args = array(
					'post_type'      => 'product_variation',
					'post_status'    => array( 'private', 'publish' ),
					'posts_per_page' => 1000,
					'paged'          => 0,
					'orderby'        => array( 'menu_order' => 'ASC', 'ID' => 'DESC' ),
					'post_parent'    => $v->ID
				);
				$variations = get_posts( $args );
				
				foreach ( $variations as $variation ) {
				
					$variation_id = absint( $variation->ID );
					$variation_meta = get_post_meta( $variation_id );
					print_r ($variation_meta);
					
				}
				*/
				
				
				$data[] = array (	
									//info
									'product_id' => $v->ID,
									'product_title' => $v->post_title,
									//'product_url_title' => $v->post_name,
									'product_status' => $v->post_status, //publish, draft
									'product_short_desc' => $v->post_excerpt,
									'product_full_desc' => $v->post_content,
									//'product_visibility' => $the_product->visibility,
									'product_type' => $the_product->product_type, //simple, grouped, external, variable
									'product_virtual' => $the_product->virtual, //yes, no
									'product_downloadable' => $the_product->downloadable, //yes, no
									
									//general
									'product_sku' => $the_product->sku,
									'product_currency' => $currency,
									'product_price' => $the_product->get_price(), //cena koje se trenutno vidi
									'product_regular_price' => $the_product->get_regular_price(), //redovna cena
									'product_sale_price' => $the_product->get_sale_price(), //sales cena
									'product_sale_price_date_from' => get_post_meta( $v->ID, '_sale_price_dates_from', true ),
									'product_sale_price_date_to' => get_post_meta( $v->ID, '_sale_price_dates_to', true ),
									
									//inventory
									'product_manage_stock' => $the_product->manage_stock, //yes, no
									'product_in_stock_count' => $the_product->get_total_stock(), //kolicina na lageru
									'product_in_stock_below' => $the_product->backorders, //yes, no, notify
									'product_in_stock' => $the_product->stock_status, //instock, outofstock
									'product_in_stock_only_one' => $the_product->sold_individually, //yes, no
									
									//shipping
									'product_weight' => $the_product->weight, 
									'product_length' => $the_product->length, 
									'product_width' => $the_product->width, 
									'product_height' => $the_product->height, 
									
									//advanced
									'product_purchase_note' => $the_product->purchase_note,
									
									//categories
									'product_categories' => $cat_array,
									
									//tags
									'product_tags' => $tag_array,
									
									//photo
									'product_thumb' => wcsplitio_get_the_post_thumbnail_src ($the_product->get_image( 'full' )),
									'product_gallery' => $gallery_array,
									
				);
				
			}
			
			//print_r ($data);
			
			$array = array("chk" => "ok", "data" => $data, "categories" => $category_array, "store_settings" => $store_settings, "products_count" => count ($products_count));
			
		} else {
			
			$array = array("chk" => "error");
			
		}
		
		echo json_encode ($array);

	break;
	//sync_products end	
	
	
	
	//order_completed
	case "order_completed": 
		
		$access_token = $_SERVER['PHP_AUTH_PW'];
		$order_id = $_POST['order_id'];
		$array = array();
		
		if ($order_id > 0 && $access_token == get_option( 'wcsplitio_access_token' )) {
			
			$order = wc_get_order( $order_id );
			
			if ($order && $order->get_status() != "cancelled") {
				
				$order->update_status('completed', __( 'Order is fully paid.', 'woocommerce' ));
				$array = array("chk" => "ok");
				
			} else {
				
				$array = array("chk" => "error");
				
			}
			
		} else {
			
			$array = array("chk" => "error");
			
		}
		
		echo json_encode ($array);

	break;
	//order_completed end	
	
	
	
	//order_cancel
	case "order_cancel": 
		
		$access_token = $_SERVER['PHP_AUTH_PW'];
		$order_id = $_POST['order_id'];
		$array = array();
		
		if ($order_id > 0 && $access_token == get_option( 'wcsplitio_access_token' )) {
			
			$order = wc_get_order( $order_id );
			$payment_method = get_post_meta( $order->id, '_payment_method', true );
			
			if ($order && $order->get_status() != "cancelled") {
				
				if ($payment_method == "WC_Splitio_Payment_Gateway") $order->update_status('cancelled', __( 'Order is cancelled by Splitio. No refund needed.', 'woocommerce' ));
				$array = array("chk" => "ok", "payment_method" => $payment_method);
				
			} else {
				
				$array = array("chk" => "error");
				
			}
			
		} else {
			
			$array = array("chk" => "error");
			
		}
		
		echo json_encode ($array);

	break;
	//order_cancel end	
	
	
	
	//order_create
	case "order_create": 
		
		$access_token = $_SERVER['PHP_AUTH_PW'];
		$order_id = $_POST['order_id'];
		$array = array();
		
		if ($order_id > 0 && $access_token == get_option( 'wcsplitio_access_token' )) {
			
			$order = wc_get_order( $order_id );
			$payment_method = get_post_meta( $order->id, '_payment_method', true );

			if ($order && $order->get_status() != "cancelled") {
				
				if ($payment_method == "WC_Splitio_Payment_Gateway") {
					
					$order->update_status('processing', __( 'Your order wont be shipped until the funds have cleared in our account.', 'woocommerce' ));
			
					// Reduce stock levels
					$wcSplitio_settings = get_option( 'woocommerce_wcSplitio_settings' );
					if ($wcSplitio_settings['wcsplitio_stock_restore'] == "yes") $order->reduce_order_stock();
			
					// Remove cart
					//$woocommerce->cart->empty_cart();
					
				}
				
				$array = array("chk" => "ok", "payment_method" => $payment_method);
				
			} else {
				
				$array = array("chk" => "error");
				
			}
			
		} else {
			
			$array = array("chk" => "error");
			
		}
		
		echo json_encode ($array);

	break;
	//order_create end	
	
	
	default:
		
		echo date_i18n("Y-m-d") . '@' . date_i18n("G:i:s") . '<br />';
		echo wcsplitio_plugin_path;
		echo '<br />';
		echo wcsplitio_blog_path;
		
	break;
	
	
}
	
?>