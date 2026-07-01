<?php
/**
 * Handles frontend AJAX requests for the Directory.
 *
 * @package Axxanoid_Directory
 */

if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Axxanoid_Directory_Ajax
 *
 */
class Axxanoid_Directory_Ajax {

    public function __construct() {
		// Hooks for logged-in and logged-out users
		add_action( 'wp_ajax_axx_submit_rating', array( $this, 'handle_rating_submission' ) );
		add_action( 'wp_ajax_nopriv_axx_submit_rating', array( $this, 'handle_rating_submission' ) );

        // Filtering Hooks
		add_action( 'wp_ajax_axx_filter_directory', array( $this, 'handle_directory_filter' ) );
		add_action( 'wp_ajax_nopriv_axx_filter_directory', array( $this, 'handle_directory_filter' ) );

		// Tracking Hooks
		add_action( 'wp_ajax_axx_track_interaction', array( $this, 'handle_tracking' ) );
		add_action( 'wp_ajax_nopriv_axx_track_interaction', array( $this, 'handle_tracking' ) );

		// Claim Session Hooks
		add_action( 'wp_ajax_axx_set_claim_session', array( $this, 'handle_claim_session' ) );
		add_action( 'wp_ajax_nopriv_axx_set_claim_session', array( $this, 'handle_claim_session' ) );

		// SaaS Cart Clearing Hook
		add_action( 'wp_ajax_axx_empty_cart_for_saas', array( $this, 'handle_empty_cart_for_saas' ) );
		add_action( 'wp_ajax_nopriv_axx_empty_cart_for_saas', array( $this, 'handle_empty_cart_for_saas' ) );

		// Frontend Form Submission Hook
		add_action( 'wp_ajax_axx_process_business_submission', array( $this, 'handle_business_submission' ) );
		add_action( 'wp_ajax_nopriv_axx_process_business_submission', array( $this, 'handle_business_submission' ) );

		// Profile Update Request Hook
		add_action( 'wp_ajax_axx_request_profile_update', array( $this, 'handle_profile_update_request' ) );
		add_action( 'wp_ajax_nopriv_axx_request_profile_update', array( $this, 'handle_profile_update_request' ) );
	}

    public function handle_rating_submission() {
        // Verify the Nonce for Security
		if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['nonce'] ), 'axx_dir_vote_nonce' ) ) {
			wp_send_json_error( 'Security check failed.' );
		}

        // Sanitize Inputs
		$post_id = isset( $_POST['post_id'] ) ? intval( $_POST['post_id'] ) : 0;
		$rating  = isset( $_POST['rating'] ) ? intval( $_POST['rating'] ) : 0;

		if ( ! $post_id || $rating < 1 || $rating > 5 ) {
			wp_send_json_error( 'Invalid data submitted.' );
		}

        // Get Current Meta
		$current_total = (float) get_post_meta( $post_id, 'as_rating_total', true );
		$current_count = (int) get_post_meta( $post_id, 'as_rating_count', true );

        // Calculate New Values
		$new_total = $current_total + $rating;
		$new_count = $current_count + 1;

        // Save to Database
		update_post_meta( $post_id, 'as_rating_total', $new_total );
		update_post_meta( $post_id, 'as_rating_count', $new_count );

        // Return Success and the new raw average for the UI
		$new_average = $new_total / $new_count;

        wp_send_json_success( array(
			'new_average' => number_format( $new_average, 1 ),
			'message'     => 'Thanks for rating!'
		) );
    }

    /**
	 * Handles the dynamic filtering of the directory grid.
	 */
	public function handle_directory_filter() {
        // Verify Nonce
		if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['nonce'] ), 'axx_dir_vote_nonce' ) ) {
			wp_send_json_error( 'Security check failed.' );
		}

        // Sanitize Inputs
        $search   = isset( $_POST['search'] ) ? sanitize_text_field( wp_unslash( $_POST['search'] ) ) : '';
		$location = isset( $_POST['location'] ) ? sanitize_text_field( wp_unslash( $_POST['location'] ) ) : '';
		$category = isset( $_POST['category'] ) ? sanitize_text_field( wp_unslash( $_POST['category'] ) ) : '';
		$paged    = isset( $_POST['page'] ) ? intval( $_POST['page'] ) : 1;

        // Base query arguments (The Status Sort is enforced here)
		$args = array(
			'post_type'      => 'axx_dir_listing',
			'post_status'    => 'publish',
			'posts_per_page' => 50,
			'paged'          => $paged,
			's'              => $search,
			'meta_query'     => array(
				'relation' => 'AND',
				'status_clause' => array( 'key' => 'listing_status', 'compare' => 'EXISTS' ),
				'rating_clause' => array( 'key' => 'google_rating', 'type' => 'NUMERIC', 'compare' => 'EXISTS' ),
			),
			'orderby' => array(
				'status_clause' => 'DESC', 
				'rating_clause' => 'DESC',
				'title'         => 'ASC'
			),
		);

        // Build Taxonomy Query if filters are selected
		$tax_query = array();
		if ( ! empty( $location ) ) {
			$tax_query[] = array( 'taxonomy' => 'directory_location', 'field' => 'slug', 'terms' => $location );
		}
		if ( ! empty( $category ) ) {
			$tax_query[] = array( 'taxonomy' => 'directory_category', 'field' => 'slug', 'terms' => $category );
		}
		if ( ! empty( $tax_query ) ) {
			$tax_query['relation'] = 'AND';
			$args['tax_query']     = $tax_query;
		}

        $query = new WP_Query( $args );

        ob_start();
        // Bring in the cards partial to render the HTML buffer
		include AXX_DIR_PLUGIN_DIR . 'public/templates/template-parts/loop-cards.php';
        $html = ob_get_clean();

		// Check if there is another page of results
		$has_more = $query->max_num_pages > $paged;
		wp_send_json_success( array( 'html' => $html, 'has_more' => $has_more ) );
    }

	// NEW: The Tracking Method (Add this at the bottom of the class)
	public function handle_tracking() {
		if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['nonce'] ), 'axx_dir_vote_nonce' ) ) {
			wp_send_json_error();
		}

		$post_id = isset( $_POST['post_id'] ) ? intval( $_POST['post_id'] ) : 0;
		$type    = isset( $_POST['type'] ) ? sanitize_text_field( wp_unslash( $_POST['type'] ) ) : '';

		if ( ! $post_id || ! in_array( $type, array( 'view', 'click' ) ) ) {
			wp_send_json_error();
		}

		$meta_key = ( 'view' === $type ) ? 'listing_views' : 'outbound_clicks';
		$current  = (int) get_post_meta( $post_id, $meta_key, true );
		
		update_post_meta( $post_id, $meta_key, $current + 1 );

		wp_send_json_success();
	}

	/**
	 * Stores the Listing ID into the WooCommerce Session before redirecting to the landing page.
	 */
	public function handle_claim_session() {
		if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['nonce'] ), 'axx_dir_vote_nonce' ) ) {
			wp_send_json_error();
		}

		$listing_id = isset( $_POST['listing_id'] ) ? intval( $_POST['listing_id'] ) : 0;
		
		if ( ! $listing_id ) {
			wp_send_json_error();
		}

		// check for inbound from pormotional link 
		$passed_token = isset( $_POST['token'] ) ? isset( $_POST['token'] ) : 0;
		$token = sanitize_text_field( wp_unslash( $passed_token ) );
		$show_free_trial = false;

		if ( $passed_token && $token ) {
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
				// Token is valid! Check if belongs to listing
				while ( have_posts() ) : the_post();
					$post_id = get_the_ID();
					if ($post_id === $listing_id) {
						$show_free_trial = true;
					}
				endwhile;
			}
		}

		// Ensure WooCommerce is active and the session class exists
		if ( class_exists( 'WooCommerce' ) && isset( WC()->session ) ) {
			
			// If a guest user doesn't have a session cookie yet, force WooCommerce to create one
			if ( ! WC()->session->has_session() ) {
				WC()->session->set_customer_session_cookie( true );
			}

			// Store the ID securely in the Woo Session
			WC()->session->set( 'axx_claiming_listing_id', $listing_id );

			//Unlock the free trial flag in their session
			if ($show_free_trial) {
				WC()->session->set( 'axx_free_trial_unlocked', true );
			}

			wp_send_json_success();
			
		} else {
			// Fallback: If Woo isn't ready for some reason, use a standard browser cookie (expires in 2 hours)
			setcookie( 'axx_claiming_listing_id', $listing_id, time() + 7200, COOKIEPATH, COOKIE_DOMAIN );
			wp_send_json_success();
		}
	}

	/**
	 * Empties the WooCommerce cart and pushes selected product via AJAX before redirecting to a SaaS checkout.
	 */
	public function handle_empty_cart_for_saas() {
		if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['nonce'] ), 'axx_dir_vote_nonce' ) ) {
			wp_send_json_error( array( 'debug_msg' => 'Nonce verification failed.' ) );
		}

		$product_id = isset( $_POST['product_id'] ) ? intval( $_POST['product_id'] ) : 0;

		if ( ! $product_id ) {
			wp_send_json_error( array( 'debug_msg' => 'Product ID is missing or 0.' ) );
		}

		if ( class_exists( 'WooCommerce' ) ) {
			error_log( '--- SAAS AJAX TRIGGERED FOR PRODUCT: ' . $product_id . ' ---' );
			if ( is_null( WC()->cart ) ) {
				error_log( 'Cart is null. Firing wc_load_cart().' );
				wc_load_cart();
			}

			if ( isset( WC()->cart ) ) {
				error_log( 'Cart loaded successfully. Emptying and adding item.' );
				WC()->cart->empty_cart();
				WC()->cart->add_to_cart( $product_id, 1 );
				wp_send_json_success( array( 'debug_msg' => 'Cart loaded and item added.' ) );
			} else {
				error_log( 'CRITICAL: Cart is STILL null after wc_load_cart().' );
			}
		} else {
			wp_send_json_error( array( 'debug_msg' => 'WooCommerce class does not exist.' ) );
		}
		wp_send_json_error( array( 'debug_msg' => 'end function fail' ) );
	}

	/**
	 * Processes the frontend submission form and pushes it to "Pending" status.
	 */
	public function handle_business_submission() {
		if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['nonce'] ), 'axx_dir_vote_nonce' ) ) {
			wp_send_json_error( 'Security check failed. Please refresh the page.' );
		}

		// Sanitize standard fields
		$title   = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '';
		$address = isset( $_POST['address'] ) ? sanitize_text_field( wp_unslash( $_POST['address'] ) ) : '';
		$email   = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
		
		if ( empty( $title ) || empty( $address ) || empty( $email ) ) {
			wp_send_json_error( 'Please fill out all required fields.' );
		}

		// Insert Post as 'pending'
		$post_id = wp_insert_post( array(
			'post_type'    => 'axx_dir_listing',
			'post_title'   => $title,
			'post_content' => isset( $_POST['desc'] ) ? sanitize_textarea_field( wp_unslash( $_POST['desc'] ) ) : '',
			'post_status'  => 'pending',
		) );

		if ( is_wp_error( $post_id ) ) {
			wp_send_json_error( 'Could not create listing. Please try again later.' );
		}

		// Save Custom Meta
		update_post_meta( $post_id, 'street_address', $address );
		update_post_meta( $post_id, 'contact_email', $email );
		update_post_meta( $post_id, 'listing_status', 'Free' );

		if ( ! empty( $_POST['phone'] ) ) {
			update_post_meta( $post_id, 'phone_number', sanitize_text_field( wp_unslash( $_POST['phone'] ) ) );
		}
		if ( ! empty( $_POST['website'] ) ) {
			update_post_meta( $post_id, 'website_url', esc_url_raw( wp_unslash( $_POST['website'] ) ) );
		}

		// Assign Category Taxonomy
		$category_id = isset( $_POST['category'] ) ? intval( $_POST['category'] ) : 0;
		if ( $category_id ) {
			wp_set_object_terms( $post_id, $category_id, 'directory_category', false );
		}

		wp_send_json_success( 'Your business has been submitted and is pending review!' );
	}

	/**
	 * Validates the email against the listing and sends an update request to admin.
	 */
	public function handle_profile_update_request() {
		if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['nonce'] ), 'axx_dir_vote_nonce' ) ) {
			wp_send_json_error( 'Security check failed.' );
		}

		$post_id   = isset( $_POST['post_id'] ) ? intval( $_POST['post_id'] ) : 0;
		$email     = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
		$changes   = isset( $_POST['changes'] ) ? sanitize_textarea_field( wp_unslash( $_POST['changes'] ) ) : '';
		$image_url = isset( $_POST['image_url'] ) ? esc_url_raw( wp_unslash( $_POST['image_url'] ) ) : '';

		if ( ! $post_id || empty( $email ) || empty( $changes ) ) {
			wp_send_json_error( 'Please provide your authorized email and requested changes.' );
		}

		// Security Check: Does this email own the listing?
		$claimant_email = get_post_meta( $post_id, 'claimant_email', true );
		$contact_email  = get_post_meta( $post_id, 'contact_email', true );

		$is_authorized = false;
		if ( ! empty( $claimant_email ) && strtolower( $email ) === strtolower( $claimant_email ) ) {
			$is_authorized = true;
		} elseif ( ! empty( $contact_email ) && strtolower( $email ) === strtolower( $contact_email ) ) {
			$is_authorized = true;
		}

		if ( ! $is_authorized ) {
			wp_send_json_error( 'Unauthorized. The email provided does not match the registered owner of this listing.' );
		}

		// --- Self-Contained Update Tickets ---
		$title = get_the_title( $post_id );
		
		$ticket_content = "<strong>Authorized Email:</strong> {$email}\n\n";
		$ticket_content .= "<strong>Requested Changes:</strong>\n{$changes}\n\n";
		if ( $image_url ) {
			$ticket_content .= "<strong>Provided Image Link:</strong> {$image_url}\n";
		}

		$ticket_id = wp_insert_post( array(
			'post_title'   => "Update Request: " . $title,
			'post_content' => wp_kses_post( nl2br( $ticket_content ) ),
			'post_type'    => 'axx_dir_ticket',
			'post_status'  => 'publish',
		) );
		
		if ( ! is_wp_error( $ticket_id ) ) {
			update_post_meta( $ticket_id, 'ticket_status', 'open' );
			update_post_meta( $ticket_id, 'listing_id', $post_id );
			update_post_meta( $ticket_id, 'contact_email', $email );
			
			wp_send_json_success( 'Your request has been securely submitted to our concierge team!' );
		} else {
			wp_send_json_error( 'Server error. Please try again later.' );
		}
	}
}