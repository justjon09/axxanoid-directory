<?php
/**
 * Handles WooCommerce integration for Directory Claims.
 *
 * @package Axxanoid_Directory
 */

if ( ! defined( 'WPINC' ) ) {
	die;
}

class Axxanoid_Directory_WooCommerce {

	public function __construct() {
		// Catch incoming encoded links to set the free trial and/or renewal session
		add_action( 'template_redirect', array( $this, 'catch_free_trial_token' ) );
		add_action( 'template_redirect', array( $this, 'catch_renewal_token' ) );
		// Hook into successful payment completion
		add_action( 'woocommerce_payment_complete', array( $this, 'process_listing_claim' ) );
        // Also hook into order status changed to processing/completed (covers manual admin approvals)
        add_action( 'woocommerce_order_status_completed', array( $this, 'process_listing_claim' ) );
        add_action( 'woocommerce_order_status_processing', array( $this, 'process_listing_claim' ) );
		add_action( 'woocommerce_checkout_update_order_meta', array( $this, 'stamp_order_with_listing_id' ) );
	}

	/**
	 * Intercepts ?axx_ft=TOKEN on the listing page, verifies it, and unlocks the trial in the session.
	 */
	public function catch_free_trial_token() {
		if ( isset( $_GET['axx_ft'] ) && ! empty( $_GET['axx_ft'] ) ) {
			$token = sanitize_text_field( wp_unslash( $_GET['axx_ft'] ) );
			
			// Verify the token belongs to a real listing
			$args = array(
				'post_type'      => 'axx_dir_listing',
				'meta_key'       => '_axx_free_trial_token',
				'meta_value'     => $token,
				'fields'         => 'ids',
				'posts_per_page' => 1
			);
			$query = new WP_Query( $args );

			if ( ! empty( $query->posts ) ) {
				// Token is valid! Unlock the free trial flag in their session
				if ( class_exists( 'WooCommerce' ) && isset( WC()->session ) ) {
					if ( ! WC()->session->has_session() ) {
						WC()->session->set_customer_session_cookie( true );
					}
					WC()->session->set( 'axx_free_trial_unlocked', true );
				}
			}
		}
	}

	/**
	 * Intercepts ?axx_rn=TOKEN on the renewal page and locks the listing ID into the checkout session.
	 */
	public function catch_renewal_token() {
		if ( isset( $_GET['axx_rn'] ) && ! empty( $_GET['axx_rn'] ) ) {
			$token = sanitize_text_field( wp_unslash( $_GET['axx_rn'] ) );
			
			$args = array(
				'post_type'      => 'axx_dir_listing',
				'meta_key'       => '_axx_renewal_token',
				'meta_value'     => $token,
				'fields'         => 'ids',
				'posts_per_page' => 1
			);
			$query = new WP_Query( $args );

			if ( ! empty( $query->posts ) ) {
				$listing_id = $query->posts[0];
				
				if ( class_exists( 'WooCommerce' ) && isset( WC()->session ) ) {
					if ( ! WC()->session->has_session() ) {
						WC()->session->set_customer_session_cookie( true );
					}
					// We reuse the exact same session variable! 
					// This guarantees the process_listing_claim() hook will automatically catch payment.
					WC()->session->set( 'axx_claiming_listing_id', $listing_id );
				}
			}
		}
	}

	public function process_listing_claim( $order_id ) {
		// Check if the WooCommerce session exists and has our listing ID
		if ( ! isset( WC()->session ) ) return;
		
		$listing_id = WC()->session->get( 'axx_claiming_listing_id' );
		
		// If there's no listing ID in the session, this was a normal store purchase
		if ( ! $listing_id ) return;

		// Prevent duplicate processing if hook fires multiple times
		$already_processed = get_post_meta( $order_id, '_axx_claim_processed', true );
		if ( $already_processed ) return;

		// Get the Order details
		$order = wc_get_order( $order_id );
		if ( ! $order ) return;

		// Determine Subscription Length & Variation ID
		$expiration_modifier = '+368 days'; // Default fallback
		$locked_product_id   = 0;
		$locked_price        = 0;
		$is_trial			 = false;

		// Loop through the items in the cart/order
		foreach ( $order->get_items() as $item ) {
			$product = $item->get_product();
			if ( ! $product ) continue;

			// Grab the Variation ID if it's a variable product, otherwise grab standard Product ID
			$locked_product_id = $item->get_variation_id() ? $item->get_variation_id() : $item->get_product_id();

			// Grab the actual catalog price of the product variation, ignoring coupons
			$locked_price = $product->get_price();

			// We concatenate the item name and all its meta attributes into a single lowercase string
			// This makes it bulletproof whether the attribute is custom, global, or just in the title.
			$item_data_string = strtolower( $item->get_name() );
			foreach ( $item->get_meta_data() as $meta ) {
				if ( is_string( $meta->value ) ) {
					$item_data_string .= ' ' . strtolower( $meta->value );
				}
			}

			// Scan the string for our keywords
			if ( strpos( $item_data_string, 'quarterly' ) !== false ) {
				$expiration_modifier = '+92 days'; // longest possible quarter
				break; // Found the sub, exit loop
			} elseif ( strpos( $item_data_string, 'annual' ) !== false ) {
				$expiration_modifier = '+368 days';  // longest possible quarter * 4
				break; // Found the sub, exit loop
			} elseif ( strpos( $item_data_string, 'trial' ) !== false ) {
				$expiration_modifier = '+30 days';
				$is_trial = true;
				break; // Found the sub, exit loop
			}
		}

		// Update the Directory Listing
		update_post_meta( $listing_id, 'listing_status', 'Premium' );
		update_post_meta( $listing_id, 'claimant_email', $order->get_billing_email() );
		update_post_meta( $listing_id, 'claimant_id', $order->get_customer_id() ); // 0 if guest checkout
		update_post_meta( $listing_id, 'order_id', $order_id );
		// Save the locked-in price based on the product, not the discounted order total
		if ( $locked_price && !$is_trial ) {
			update_post_meta( $listing_id, 'locked_in_price', $locked_price );
		}

		// Save the exact Variation ID so the cron job link auto-adds the correct tier to their cart later
		if ( $locked_product_id && !$is_trial ) {
			update_post_meta( $listing_id, 'locked_in_product_id', $locked_product_id );
		}

		// Query Listing for existing experation date
		$existing_expiration = get_post_meta( $listing_id, 'premium_expiration_date', true );
		$base_time = time(); // Default baseline is right now
		if ( ! empty( $existing_expiration ) ) {
			$existing_timestamp = strtotime( $existing_expiration );
			
			// If they are renewing BEFORE they expire, stack the new time on top of their remaining days
			// If they already expired, $base_time remains time() (today) so they don't get shortchanged.
			if ( $existing_timestamp > $base_time ) {
				$base_time = $existing_timestamp;
			}
		}

		// Set expiration date dynamically based on the variation they chose and their current remaining time
		$expiration_date = gmdate( 'Y-m-d', strtotime( $expiration_modifier, $base_time ) );
		update_post_meta( $listing_id, 'premium_expiration_date', $expiration_date );

		// Mark order as processed and clear the session
		update_post_meta( $order_id, '_axx_claim_processed', true );
		WC()->session->__unset( 'axx_claiming_listing_id' );
	}

	/**
	 * Stamps the WooCommerce order with the Directory Listing ID if they came from an inbound email.
	 */
	public function stamp_order_with_listing_id( $order_id ) {
		if ( isset( WC()->session ) ) {
			$listing_id = WC()->session->get( 'axx_claiming_listing_id' );
			if ( $listing_id ) {
				update_post_meta( $order_id, '_inbound_listing_id', $listing_id );
                // Optional: You can also add an Order Note so it's highly visible in the Woo Admin
                $order = wc_get_order( $order_id );
                if ( $order ) {
                    $order->add_order_note( 'Directory Inbound: Customer originated from Listing ID ' . $listing_id );
                }
			}
		}
	}
}