<?php
/**
 * Intercepts templates and hijacks Storefront hooks for the Directory.
 *
 * @package Axxanoid_Directory
 */

if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Axxanoid_Directory_Layout
 *
 */
class Axxanoid_Directory_Layout {

	public function __construct() {
		// Intercept the template loading
		add_filter( 'template_include', array( $this, 'load_custom_templates' ) );

		// Enqueue our public styles
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_directory_assets' ) );
	}

	/**
	 * Forces WordPress to load our plugin templates instead of the theme templates.
	 */
	public function load_custom_templates( $template ) {
		// Check if we are on the Directory Archive, Location Archive, or Category Archive
		if ( is_post_type_archive( 'axx_dir_listing' ) || is_tax( 'directory_location' ) || is_tax( 'directory_category' ) ) {
			$plugin_template = AXX_DIR_PLUGIN_DIR . 'public/templates/archive-axxanoid_directory_listing.php';
			if ( file_exists( $plugin_template ) ) {
				return $plugin_template;
			}
		} 
		// Check if we are on a Single Directory Listing
		elseif ( is_singular( 'axx_dir_listing' ) ) {
			$plugin_template = AXX_DIR_PLUGIN_DIR . 'public/templates/single-axxanoid_directory_listing.php';
			if ( file_exists( $plugin_template ) ) {
				return $plugin_template;
			}
		}
		// Check if we are on the Directory Page Archive
		elseif ( is_post_type_archive( 'axx_dir_page' ) ) {
			$plugin_template = AXX_DIR_PLUGIN_DIR . 'public/templates/archive-axxanoid_directory_page.php';
			if ( file_exists( $plugin_template ) ) {
				return $plugin_template;
			}
		} 
		// Check if we are on a Single Directory Listing
		elseif ( is_singular( 'axx_dir_page' ) ) {
			$plugin_template = AXX_DIR_PLUGIN_DIR . 'public/templates/single-axxanoid_directory_page.php';
			if ( file_exists( $plugin_template ) ) {
				return $plugin_template;
			}
		}
		return $template;
	}

	/**
	 * Enqueues CSS and JS exclusively for directory pages and the Claim Landing Page.
	 */
	public function enqueue_directory_assets() {
		$options       = get_option( 'axxanoid_directory_settings', array() );
		$claim_link = $options['listing_claim_link'] ?? '/listing-verification';
		$renew_link = $options['renewal_landing_page_link'] ?? '/listing-renew';

		$current_uri = $_SERVER['REQUEST_URI'] ?? '';
	
		// Check: Are we on any directory page, or does the URI contain the claim/renew links?
		if ( is_post_type_archive( 'axx_dir_listing' ) || is_tax( 'directory_location' ) || is_tax( 'directory_category' ) || is_singular( 'axx_dir_listing' ) || is_post_type_archive( 'axx_dir_page' ) || is_singular( 'axx_dir_page' ) || ( $claim_link && strpos( $current_uri, $claim_link ) !== false ) || ( $renew_link && strpos( $current_uri, $renew_link ) !== false ) ) {
			wp_enqueue_style(
				'axxanoid-directory-public-css',
				AXX_DIR_PLUGIN_URL . 'public/assets/css/directory-public.css',
				array(),
				AXX_DIR_VERSION
			);
			
			wp_enqueue_script(
				'axxanoid-directory-public-js',
				AXX_DIR_PLUGIN_URL . 'public/assets/js/directory-public.js',
				array( 'jquery' ),
				AXX_DIR_VERSION,
				true // Load in footer
			);

			// Check Woo Session for active renewals
			$locked_in_active  = false;
			$locked_price      = '';
			$locked_product_id = '';
			$locked_term       = '';
			$trial_unlocked    = false;

			if ( class_exists( 'WooCommerce' ) && isset( WC()->session ) ) {
				// Check for Free Trial
				if ( WC()->session->get( 'axx_free_trial_unlocked' ) ) {
					$trial_unlocked = true;
				}

				$listing_id = WC()->session->get( 'axx_claiming_listing_id' );
				if ( $listing_id ) {
					$status = get_post_meta( $listing_id, 'listing_status', true );
					$exp_date_string = get_post_meta( $listing_id, 'premium_expiration_date', true );

					// Only expose the 3rd option if they are Premium and haven't expired yet
					if ( $status === 'Premium' && ! empty( $exp_date_string ) ) {
						$exp_date = strtotime( $exp_date_string );
						if ( $exp_date > time() ) {
							$locked_product_id = get_post_meta( $listing_id, 'locked_in_product_id', true );
							if ( ! empty( $locked_product_id ) ) {
								$locked_in_active = true;
								$locked_price     = get_post_meta( $listing_id, 'locked_in_price', true );

								// Determine the term for display
								$locked_term = '/ term'; // Safe fallback
								if ( class_exists('WC_Product') ) {
									$product = wc_get_product( $locked_product_id );
									if ( $product ) {
										$name = strtolower( $product->get_name() );
										if ( strpos( $name, 'quarterly' ) !== false ) $locked_term = '/ quarter';
										elseif ( strpos( $name, 'annual' ) !== false ) $locked_term = '/ year';
									}
								}
							}
						}
					}
				}
			}

			// Pass security nonce, Ajax URL, and dynamic checkout data to JS
			wp_localize_script( 'axxanoid-directory-public-js', 'axxDirAjax', array(
				'ajax_url' => admin_url( 'admin-ajax.php' ),
				'nonce'    => wp_create_nonce( 'axx_dir_vote_nonce' ),
				'locked_in_active'  => $locked_in_active,
				'locked_price'      => $locked_price,
				'locked_product_id' => $locked_product_id,
				'locked_term'       => $locked_term,
				'trial_unlocked'    => $trial_unlocked
			) );
		}
	}
}