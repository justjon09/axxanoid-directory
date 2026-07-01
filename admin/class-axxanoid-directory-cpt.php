<?php
/**
 * Registers the Custom Post Types, Taxonomies, and Meta for the Axxanoid Directory plugin.
 *
 * @package Axxanoid_Directory
 */

if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Class Axxanoid_Directory_CPT
 *
 */
class Axxanoid_Directory_CPT {

	/**
	 * Constructor. Hooks the registration methods into WordPress.
	 */
	public function __construct() {
		// Registers the 'axxanoid_directory_listing' custom post type
		add_action( 'init', array( $this, 'register_directory_listing_cpt' ) );
		// Registers custom taxonomies for 'axxanoid_directory_listing'.
		add_action( 'init', array( $this, 'register_directory_taxonomies' ) );
		// Registers 'axxanoid_directory_listing' meta fields and exposes them to the REST API.
		add_action( 'init', array( $this, 'register_directory_meta' ) );
		// Registers the 'axxanoid_directory_page' custom post type
		add_action( 'init', array( $this, 'register_directory_page_cpt' ) );
		// Registers the 'axxanoid_directory_ticket' custom post type
		add_action( 'init', array( $this, 'register_directory_ticket_cpt' ) );
		// Registers 'axxanoid_directory_listing' meta fields and exposes them to the REST API.
		add_action( 'init', array( $this, 'register_directory_ticket_meta' ) );
		// Intercept listing URLs to inject State and City
		add_filter( 'post_type_link', array( $this, 'filter_listing_permalink' ), 10, 2 );
		// Catch old listing URL and redirect
		add_action( 'template_redirect', array( $this, 'fallback_old_listing_urls' ) );
		// Register rewrite tags for native URL parsing
		add_action( 'init', array( $this, 'register_directory_rewrite_tags' ) );
		// Register the custom REST route for the Python scraper
		add_action( 'rest_api_init', array( $this, 'register_axxanoid_directory_api_endpoints' ) );
		// Hook the custom REST API queries for Python
		add_filter( 'rest_axx_dir_listing_query', array( $this, 'custom_rest_api_filters' ), 10, 2 );
		// Block Jetpack from auto-sharing the directory page CPT by default
		add_filter( 'publicize_should_publicize_published_post', array( $this, 'restrict_cpt_auto_share' ), 10, 2 );
		add_filter( 'publicize_should_publicize_published_post', array( $this, 'share_only_best_of_page_cpt' ), 10, 2 );
		// Hook the custom REST query for the Ticket Dispatcher
		add_filter( 'rest_axx_dir_ticket_query', array( $this, 'ticket_rest_api_filters' ), 10, 2 );
	}

	/**
	 * Retrieves the dynamic base slug from settings.
	 */
	private function get_base_slug() {
		$options = get_option( 'axxanoid_directory_settings', array() );
		if ( ! is_array( $options ) ) { $options = array(); }
		return ! empty( $options['directory_base_slug'] ) ? $options['directory_base_slug'] : 'directory';
	}

	/**
	 * Registers the 'axxanoid_directory_listing' custom post type.
	 */
	public function register_directory_listing_cpt() {
		$base_slug = $this->get_base_slug();

		$labels = array(
			'name'               => _x( 'Directory Listings', 'post type general name', 'axxanoid-directory' ),
			'singular_name'      => _x( 'Directory Listing', 'post type singular name', 'axxanoid-directory' ),
			'menu_name'          => _x( 'Directory Listings', 'admin menu', 'axxanoid-directory' ),
			'name_admin_bar'     => _x( 'Directory Listing', 'add new on admin bar', 'axxanoid-directory' ),
			'add_new'            => _x( 'Add New', 'directory listing', 'axxanoid-directory' ),
			'add_new_item'       => __( 'Add New Directory Listing', 'axxanoid-directory' ),
			'new_item'           => __( 'New Directory Listing', 'axxanoid-directory' ),
			'edit_item'          => __( 'Edit Directory Listing', 'axxanoid-directory' ),
			'view_item'          => __( 'View Directory Listing', 'axxanoid-directory' ),
			'all_items'          => __( 'All Directory Listings', 'axxanoid-directory' ),
			'search_items'       => __( 'Search Directory Listings', 'axxanoid-directory' ),
			'not_found'          => __( 'No Directory Listings found.', 'axxanoid-directory' ),
			'not_found_in_trash' => __( 'No Directory Listings found in Trash.', 'axxanoid-directory' ),
		);

		$args = array(
			'labels'				=> $labels,
			'public'             	=> true,
			'publicly_queryable'	=> true,
			'show_ui'            	=> true,
			'show_in_menu'      	=> false, // Managed under the 'Axxanoid > Directory' hub
			'query_var'          	=> true,
			'rewrite'            	=> array( 'slug' => $base_slug . '/local/%dir_state%/%dir_city%' ),
			'capability_type'    	=> 'post',
			'has_archive'        	=> $base_slug, // This powers the main /directory/ index
			'hierarchical'       	=> false,
			'supports'           	=> array( 'title', 'editor', 'thumbnail', 'revisions', 'custom-fields' ),
			'taxonomies' 		 	=> array( 'directory_location', 'directory_category', 'directory_tag' ),
			'show_in_rest'       	=> true, // CRITICAL: Exposes CPT to REST API
		);

		register_post_type( 'axx_dir_listing', $args );
	}

	/**
	 * Registers custom taxonomies for filtering directory listings.
	 */
	public function register_directory_taxonomies() {
		$base_slug = $this->get_base_slug();


		// Hierarchical Location Taxonomy (Replaces City/State)
		register_taxonomy( 'directory_location', array( 'axx_dir_listing' ), array(
			'hierarchical'      => true,
			'labels'            => array(
				'name'          => __( 'Locations', 'axxanoid-directory' ),
				'singular_name' => __( 'Location', 'axxanoid-directory' ),
			),
			'show_ui'           => true,
			'show_admin_column' => true,
			'query_var'         => true,
			'rewrite'           => array( 'slug' => $base_slug . '/location' ),
			'show_in_rest'      => true,
		) );

		// Category Taxonomy
		register_taxonomy( 'directory_category', array( 'axx_dir_listing' ), array(
			'hierarchical'      => true,
			'labels'            => array(
				'name'          => __( 'Categories', 'axxanoid-directory' ),
				'singular_name' => __( 'Category', 'axxanoid-directory' ),
			),
			'show_ui'           => true,
			'show_admin_column' => true,
			'query_var'         => true,
			'rewrite'           => array( 'slug' => $base_slug . '/category' ),
			'show_in_rest'      => true,
		) );

		// Raw Tag Taxonomy (To hold Google 'types' array)
		register_taxonomy( 'directory_tag', array( 'axx_dir_listing' ), array(
			'hierarchical'      => false,
			'labels'            => array(
				'name'          => __( 'Tags (Raw Data)', 'axxanoid-directory' ),
				'singular_name' => __( 'Tag', 'axxanoid-directory' ),
			),
			'show_ui'           => true,
			'show_admin_column' => true,
			'query_var'         => true,
			'rewrite'           => array( 'slug' => $base_slug . '/tag' ),
			'show_in_rest'      => true, // CRITICAL: Exposes to REST API for Python feed
		) );
	}

	/**
	 * Registers post meta fields and exposes them to the REST API.
	 */
	public function register_directory_meta() {
		$meta_fields = array(
			// Public Fields
			'street_address' 	=> array( 'type' => 'string', 'default' => '' ),
			'website_url'    	=> array( 'type' => 'string', 'default' => '' ),
			'google_rating'  	=> array( 'type' => 'number', 'default' => 0 ),
			'google_place_id'  	=> array( 'type' => 'string', 'default' => '' ),
			'google_image_url'	=> array( 'type' => 'string', 'default' => '' ),

			// Catch raw tags and specific data from Python scraper
			'google_tags'      => array( 'type' => 'string', 'default' => '' ),
			'phone_number'     => array( 'type' => 'string', 'default' => '' ),
			'google_city'      => array( 'type' => 'string', 'default' => '' ),
			'google_state'     => array( 'type' => 'string', 'default' => '' ),
			
			// Internal Use Fields
			'contact_email'   => array( 'type' => 'string', 'default' => '' ),
			'listing_status'  => array( 'type' => 'string', 'default' => 'Free' ), // 'Free' or 'Premium'
			'email_sent_date' => array( 'type' => 'string', 'default' => '' ),
			'email_scrape_attempted' => array( 'type' => 'boolean', 'default' => false ),

			// Follow-up Tracking & Tokens
			'email_5day_sent'  => array( 'type' => 'boolean', 'default' => false ),
			'email_30day_sent'  => array( 'type' => 'boolean', 'default' => false ),
			'_axx_free_trial_token'   => array( 'type' => 'string', 'default' => '' ),

			// Average Stoner Ratings
			'as_rating_total' => array( 'type' => 'number', 'default' => 0 ),
			'as_rating_count' => array( 'type' => 'integer', 'default' => 0 ),

			// Renewal & Grandfathering System
			'premium_expiration_date' => array( 'type' => 'string', 'default' => '' ), // e.g., '2027-05-18'
			'locked_in_price'         => array( 'type' => 'string', 'default' => '' ), // e.g., '42.00'
			'locked_in_product_id'    => array( 'type' => 'string', 'default' => '' ), // The specific Woo product ID they renew with
			'renewal_10day_sent'      => array( 'type' => 'boolean', 'default' => false ),
			'renewal_2day_sent'       => array( 'type' => 'boolean', 'default' => false ),

			// Proof of Concept Analytics
			'listing_views'   => array( 'type' => 'integer', 'default' => 0 ),
			'outbound_clicks' => array( 'type' => 'integer', 'default' => 0 ),

			// Claimant fields
			'claimant_email'	=> array( 'type' => 'string', 'default' => '' ),
			'claimant_id'		=> array( 'type' => 'string', 'default' => '' ),  // The Woo customer ID
			'order_id'			=>	array( 'type' => 'string', 'default' => '' ),  // The most recent Woo order ID
		);

		foreach ( $meta_fields as $meta_key => $args ) {
			register_post_meta( 'axx_dir_listing', $meta_key, array(
				'show_in_rest'  => true, // CRITICAL: Exposes field to REST API payload
				'single'        => true,
				'type'          => $args['type'],
				'default'       => $args['default'],
				'auth_callback' => function() {
					return current_user_can( 'edit_posts' );
				}
			) );
		}
	}

	/**
	 * Registers the 'axxanoid_directory_page' custom post type.
	 */
	public function register_directory_page_cpt() {
		$base_slug = $this->get_base_slug();

		$labels = array(
			'name'               => _x( 'Directory Pages', 'post type general name', 'axxanoid-directory' ),
			'singular_name'      => _x( 'Directory Page', 'post type singular name', 'axxanoid-directory' ),
			'menu_name'          => _x( 'Directory Pages', 'admin menu', 'axxanoid-directory' ),
			'name_admin_bar'     => _x( 'Directory Page', 'add new on admin bar', 'axxanoid-directory' ),
			'add_new'            => _x( 'Add New', 'directory Page', 'axxanoid-directory' ),
			'add_new_item'       => __( 'Add New Directory Page', 'axxanoid-directory' ),
			'new_item'           => __( 'New Directory Page', 'axxanoid-directory' ),
			'edit_item'          => __( 'Edit Directory Page', 'axxanoid-directory' ),
			'view_item'          => __( 'View Directory Page', 'axxanoid-directory' ),
			'all_items'          => __( 'All Directory Pages', 'axxanoid-directory' ),
			'search_items'       => __( 'Search Directory Pages', 'axxanoid-directory' ),
			'not_found'          => __( 'No Directory Pages found.', 'axxanoid-directory' ),
			'not_found_in_trash' => __( 'No Directory Pages found in Trash.', 'axxanoid-directory' ),
		);

		$args = array(
			'labels'				=> $labels,
			'public'             	=> true,
			'publicly_queryable'	=> true,
			'show_ui'            	=> true,
			'show_in_menu'      	=> false,
			'query_var'          	=> true,
			'rewrite'            	=> array( 'slug' => $base_slug . '/hubs' ),
			'capability_type'    	=> 'post',
			'has_archive'        	=> $base_slug . '/hubs',
			'hierarchical'       	=> true,
			'supports'           	=> array( 'title', 'revisions', 'custom-fields', 'page-attributes', 'publicize' ),
			'taxonomies' 		 	=> array( 'directory_location', 'directory_category'),
			'show_in_rest'       	=> true, // CRITICAL: Exposes CPT to REST API
		);

		register_post_type( 'axx_dir_page', $args );
	}

	/**
	 * Registers the 'axxanoid_directory_ticket' custom post type.
	 */
	public function register_directory_ticket_cpt() {
		$labels = array(
			'name'               => _x( 'Directory Update Requests', 'post type general name', 'axxanoid-directory' ),
			'singular_name'      => _x( 'Directory Update Request', 'post type singular name', 'axxanoid-directory' ),
			'menu_name'          => _x( 'Directory Update Requests', 'admin menu', 'axxanoid-directory' ),
			'name_admin_bar'     => _x( 'Directory Update Request', 'add new on admin bar', 'axxanoid-directory' ),
			'add_new'            => _x( 'Add New', 'directory update request', 'axxanoid-directory' ),
			'add_new_item'       => __( 'Add New Directory Update Request', 'axxanoid-directory' ),
			'new_item'           => __( 'New Directory Update Request', 'axxanoid-directory' ),
			'edit_item'          => __( 'Edit Directory Update Request', 'axxanoid-directory' ),
			'view_item'          => __( 'View Directory Update Request', 'axxanoid-directory' ),
			'all_items'          => __( 'All Directory Update Requests', 'axxanoid-directory' ),
			'search_items'       => __( 'Search Directory Update Requests', 'axxanoid-directory' ),
			'not_found'          => __( 'No Directory Update Requests found.', 'axxanoid-directory' ),
			'not_found_in_trash' => __( 'No Directory Update Requests found in Trash.', 'axxanoid-directory' ),
		);

		$args = array(
			'labels'				=> $labels,
			'public'             	=> false,
			'show_ui'            	=> true,
			'show_in_menu'      	=> false, // Managed under the 'Axxanoid > Directory' hub
			'capability_type'    	=> 'post',
			'supports'           	=> array( 'title', 'editor', 'custom-fields', 'comments'),
			'show_in_rest'       	=> true, // CRITICAL: Exposes CPT to REST API
		);

		register_post_type( 'axx_dir_ticket', $args );
	}

	/**
	 * Registers post meta fields and exposes them to the REST API.
	 */
	public function register_directory_ticket_meta() {
		$meta_fields = array(
			'contact_email'  		=> array( 'type' => 'string', 'default' => '' ),
			'listing_id'			=> array( 'type' => 'string', 'default' => '' ),
			'ticket_status'  		=> array( 'type' => 'string', 'default' => 'open' ), // 'open', 'no action', 'resolved', 'holding'
			'ticket_hold'   		=> array( 'type' => 'string', 'default' => '' ), // why holding
			'ticket_resolution'   	=> array( 'type' => 'string', 'default' => '' ), // i.e. added photo
			'ticket_message'   		=> array( 'type' => 'string', 'default' => '' ), // to be inserted to template -- not resolution -- when / if more info needed
			'send_ticket_message'   => array( 'type' => 'boolean', 'default' => false ), // if resolved and send message: send resolution template else send holding template
		);

		foreach ( $meta_fields as $meta_key => $args ) {
			register_post_meta( 'axx_dir_ticket', $meta_key, array(
				'show_in_rest'  => true,
				'single'        => true,
				'type'          => $args['type'],
				'default'       => $args['default'],
				'auth_callback' => function() {
					return current_user_can( 'edit_posts' );
				}
			) );
		}
	}

	/**
	 * Injects the meta query into the REST API call if 'google_place_id' is in the URL.
	 */
	public function custom_rest_api_filters( $args, $request ) {
		// The Fethc Drone: Finds listing based on google place ID - Duplicate Listing Check
		$place_id = $request->get_param( 'google_place_id' );
		if ( ! empty( $place_id ) ) {
			$args['meta_key']   = 'google_place_id';
			$args['meta_value'] = sanitize_text_field( $place_id );
			$args['post_status'] = array( 'publish', 'draft' );
		}

		// The Scraper Drone: Finds Listings that have URL, dont have EMAIL, scrape attempt not completed
		$needs_email = $request->get_param( 'needs_email' );
		if ( ! empty( $needs_email ) && 'true' === $needs_email ) {
			$args['meta_query'] = array(
				'relation' => 'AND',
				array(
					'key'     => 'website_url',
					'value'   => 'http',
					'compare' => 'LIKE', // CRITICAL: Ensures it's an actual URL scheme, not just a blank space
				),
				array(
					'relation' => 'OR',
					array(
						'key'     => 'contact_email',
						'value'   => '',
						'compare' => '=', // Email is blank
					),
					array(
						'key'     => 'contact_email',
						'compare' => 'NOT EXISTS', // Or the meta key hasn't been created at all
					),
				),
				array(// Ensure scrape not already attempted
					'relation' => 'OR',
					array(
						'key'     => 'email_scrape_attempted',
						'value'   => '1',
						'compare' => '!=', 
					),
					array(
						'key'     => 'email_scrape_attempted',
						'compare' => 'NOT EXISTS',
					),
				),
			);
		}

		// The Pitch Drone: Finds listings that HAVE an email, but HAVEN'T been pitched
		$needs_pitch = $request->get_param( 'needs_pitch' );
		if ( ! empty( $needs_pitch ) && 'true' === $needs_pitch ) {
			$args['meta_query'] = array(
				'relation' => 'AND',
				array(
					'key'     => 'contact_email',
					'value'   => '@',
					'compare' => 'LIKE', // CRITICAL: Forces WP to only return records with an actual email string
				),
				array(
					'relation' => 'OR',
					array(
						'key'     => 'email_sent_date',
						'value'   => '',
						'compare' => '=', // Pitch has not been sent yet
					),
					array(
						'key'     => 'email_sent_date',
						'compare' => 'NOT EXISTS',
					),
				),
			);
		}

		// The Follow-up Drone: Finds listings that WERE pitched, but haven't received the 5-day followup
		$needs_5day = $request->get_param( 'needs_5day_pitch' );
		if ( ! empty( $needs_5day ) && 'true' === $needs_5day ) {
			$args['meta_query'] = array(
				'relation' => 'AND',
				array( 'key' => 'listing_status', 'value' => 'Free' ), // Must still be Free
				array( 'key' => 'contact_email', 'value' => '@', 'compare' => 'LIKE' ), // Must have an email
				array( 'key' => 'email_sent_date', 'value' => '', 'compare' => '!=' ), // MUST have been pitched already
				array(
					'relation' => 'OR',
					array( 'key' => 'email_5day_sent', 'value' => '1', 'compare' => '!=' ),
					array( 'key' => 'email_5day_sent', 'compare' => 'NOT EXISTS' ), // 5-day pitch not sent yet
				),
			);
		}

		// The Follow-up Drone: Finds listings that WERE pitched, but haven't received the 5-day followup
		$needs_30day = $request->get_param( 'needs_30day_pitch' );
		if ( ! empty( $needs_30day ) && 'true' === $needs_30day ) {
			$args['meta_query'] = array(
				'relation' => 'AND',
				array( 'key' => 'listing_status', 'value' => 'Free' ), // Must still be Free
				array( 'key' => 'contact_email', 'value' => '@', 'compare' => 'LIKE' ), // Must have an email
				array( 'key' => 'email_5day_sent', 'value' => '', 'compare' => '!=' ), // MUST have been pitched already
				array(
					'relation' => 'OR',
					array( 'key' => 'email_30day_sent', 'value' => '1', 'compare' => '!=' ),
					array( 'key' => 'email_30day_sent', 'compare' => 'NOT EXISTS' ), // 5-day pitch not sent yet
				),
			);
		}

		return $args;
	}

	/**
	 * Injects the meta query into the REST API call to find queued ticket emails.
	 */
	public function ticket_rest_api_filters( $args, $request ) {
		$needs_dispatch = $request->get_param( 'needs_dispatch' );
		if ( ! empty( $needs_dispatch ) && 'true' === $needs_dispatch ) {
			$args['meta_query'] = array(
				array( 
					'key'   => 'send_ticket_message', 
					'value' => '1' 
				)
			);
		}
		return $args;
	}

	/**
	 * Registers the custom REST route for the Python Scraper Drone.
	 */
	public function register_axxanoid_directory_api_endpoints() {
		// Scraper Route
		register_rest_route( 'axx/v1', '/next-scrape-target', array(
			'methods'             => 'GET',
			'callback'            => array( $this, 'get_next_scrape_target' ),
			'permission_callback' => function() { return current_user_can( 'edit_posts' ); }
		) );

		// Renewal Drone Route
		register_rest_route( 'axx/v1', '/pending-renewals', array(
			'methods'             => 'GET',
			'callback'            => array( $this, 'get_pending_renewals' ),
			'permission_callback' => function() { return current_user_can( 'edit_posts' ); }
		) );

		// Renewal Drone Route
		register_rest_route( 'axx/v1', '/update-renewals', array(
			'methods'             => 'POST',
			'callback'            => array( $this, 'update_pending_renewals' ),
			'permission_callback' => function() { return current_user_can( 'edit_posts' ); },
			'args'                => array(
				'data' => array(
					'required'	=> true,
					'type'      => 'array',
					'items'     => array(
						'type'      => 'object', // Defines each item inside the array as key-value pairs
						'properties' => array(    // Declare the expected keys inside the object
							'listing_id' => array(
								'required'          => true,
								'type'              => 'integer',
								'sanitize_callback' => 'absint',
							),
							'type' => array(
								'required'          => true,
								'type'              => 'string',
								'sanitize_callback' => 'sanitize_text_field',
							),
						),
					),
				),
			),
		) );

		// Ticket Alert Drone Route
		register_rest_route( 'axx/v1', '/open-tickets', array(
			'methods'             => 'GET',
			'callback'            => array( $this, 'get_open_tickets' ),
			'permission_callback' => function() { return current_user_can( 'edit_posts' ); }
		) );
	}

	/**
	 * Calculates the oldest keyword/location combo and returns it.
	 */
	public function get_next_scrape_target( $request ) {
		$options = get_option( 'axxanoid_directory_settings', array() );
		$keywords_string = isset( $options['scrape_keywords'] ) ? $options['scrape_keywords'] : 'smoke shop, vape shop';
		$keywords = array_filter( array_map( 'trim', explode( ',', $keywords_string ) ) );
		// Check if US limit is active (default is '1' / true)
		$limit_us_only = isset( $options['limit_scrape_us_only'] ) ? $options['limit_scrape_us_only'] : '1';
		$us_states = array(
			'Alabama', 'Alaska', 'Arizona', 'Arkansas', 'California', 'Colorado', 'Connecticut', 
			'Delaware', 'Florida', 'Georgia', 'Hawaii', 'Idaho', 'Illinois', 'Indiana', 'Iowa', 
			'Kansas', 'Kentucky', 'Louisiana', 'Maine', 'Maryland', 'Massachusetts', 'Michigan', 
			'Minnesota', 'Mississippi', 'Missouri', 'Montana', 'Nebraska', 'Nevada', 'New Hampshire', 
			'New Jersey', 'New Mexico', 'New York', 'North Carolina', 'North Dakota', 'Ohio', 
			'Oklahoma', 'Oregon', 'Pennsylvania', 'Rhode Island', 'South Carolina', 'South Dakota', 
			'Tennessee', 'Texas', 'Utah', 'Vermont', 'Virginia', 'Washington', 'West Virginia', 
			'Wisconsin', 'Wyoming'
		);

		// Get all defined locations
		$locations = get_terms( array( 'taxonomy' => 'directory_location', 'hide_empty' => false ) );
		$location_names = array();

		// Hierarchical Mapping Logic ----- 
		$term_dictionary = array();
		$parent_ids      = array();

		// Build a dictionary of IDs to Names, and flag all Parents (States)
		foreach ( $locations as $loc ) {
			$term_dictionary[ $loc->term_id ] = $loc->name;
			if ( $loc->parent > 0 ) {
				$parent_ids[] = $loc->parent;
			}
		}

		// Format the targets correctly
		foreach ( $locations as $loc ) {
			if ( $loc->parent > 0 ) {
				// It's a Child (City). Append the Parent (State). -> e.g., "Tacoma, WA"
				$parent_name = isset( $term_dictionary[ $loc->parent ] ) ? $term_dictionary[ $loc->parent ] : '';

				// Filter if US only setting is turned on
				if ( $limit_us_only === '1' && ! in_array( $parent_name, $us_states ) ) {
					continue;
				}

				$location_names[] = $loc->name . ', ' . $parent_name;
			} else {
				// It's a Top-Level term. Only include it if it has NO children 
				// (This prevents searching broadly for "WA", but allows flat "Seattle, WA" manual entries)
				if ( ! in_array( $loc->term_id, $parent_ids ) ) {
					// Filter if US only setting is turned on
					if ( $limit_us_only === '1' && ! in_array( $loc->name, $us_states ) ) {
						continue;
					}
					$location_names[] = $loc->name;
				}
			}
		}
		// END Hierarchical Mapping Logic ------

		if ( empty( $keywords ) || empty( $location_names ) ) {
			return new WP_REST_Response( array( 'error' => 'Please add keywords in settings and locations in the locations tab.' ), 400 );
		}

		// Fetch the tracking log (JSON map of hashed combos to timestamps)
		// Bypass object caching to guarantee a fresh read from the DB
		wp_cache_delete( 'axx_dir_scrape_log', 'options' );
		$scrape_log = get_option( 'axx_dir_scrape_log', array() );
		if ( ! is_array( $scrape_log ) ) {
			$scrape_log = array();
		}
		
		$oldest_target = '';
		$oldest_time = time() + 3600; // Default to future so 0 wins
		$selected_keyword = '';
		$selected_location = '';

		function getShuffledArray(array $items): array {
			shuffle($items); // Modifies the array in place
			return $items;   // Returns the newly randomized array
		}

		$shuffled_locations = getShuffledArray($location_names);

		// Matrix calculation
		foreach ( $shuffled_locations as $loc ) {
			foreach ( $keywords as $kw ) {
				$key = md5( $loc . '_' . $kw );
				$last_scraped = isset( $scrape_log[ $key ] ) ? $scrape_log[ $key ] : 0;
				
				if ( $last_scraped < $oldest_time ) {
					$oldest_time = $last_scraped;
					$oldest_target = $kw . ' in ' . $loc;
					$selected_keyword = $kw;
					$selected_location = $loc;
				}
			}
		}

		// Immediately mark this combination as recently scraped
		$selected_key = md5( $selected_location . '_' . $selected_keyword );
		$scrape_log[ $selected_key ] = time();

		// Save and explicitly disable autoload so it doesn't crash memory caches over time
		update_option( 'axx_dir_scrape_log', $scrape_log, false );

		$response = new WP_REST_Response( array( 
			'query'    => $oldest_target,
			'keyword'  => $selected_keyword,
			'location' => $selected_location
		), 200 );

		// Force headers to bypass edge caching
		$response->header( 'Cache-Control', 'no-cache, must-revalidate, max-age=0' );
		return $response;
	}

	/**
	 * Calculates which listings need 10-day or 2-day renewal emails.
	 */
	public function get_pending_renewals( $request ) {
		$options = get_option( 'axxanoid_directory_settings', array() );
		$today = new DateTime();
		$pending_emails = array();
		
		// Query for all Premium listings that have an expiration date
		$args = array(
			'post_type'      => 'axx_dir_listing',
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'meta_query'     => array(
				'relation' => 'AND',
				array( 'key' => 'listing_status', 'value' => 'Premium' ),
				array( 'key' => 'premium_expiration_date', 'compare' => 'EXISTS' ),
			),
		);

		$query = new WP_Query( $args );

		if ( $query->have_posts() ) {
			while ( $query->have_posts() ) {
				$query->the_post();
				$post_id = get_the_ID();

				$exp_date_string = get_post_meta( $post_id, 'premium_expiration_date', true );
				if ( empty( $exp_date_string ) ) continue;

				$exp_date = new DateTime( $exp_date_string );
				$interval = $today->diff( $exp_date );
				$days_left = (int) $interval->format('%R%a'); // e.g., +10 or -2

				$email_type = '';
				$sent_10 = get_post_meta( $post_id, 'renewal_10day_sent', true );
				$sent_2  = get_post_meta( $post_id, 'renewal_2day_sent', true );

				// Logic to prevent spamming
				if ( $days_left <= 10 && $days_left > 2 && ! $sent_10 ) {
					$email_type = '10day';
				} elseif ( $days_left <= 2 && ! $sent_2 ) {
					$email_type = '2day';
				} elseif ( $days_left <= 0 ) { // Negative or Zero days = The subscription expired. Auto-Downgrade.
					update_post_meta( $post_id, 'listing_status', 'Free' );
					delete_post_meta( $post_id, 'locked_in_price' );
					delete_post_meta( $post_id, 'locked_in_product_id' );
					// Clear the email flags so they can be pitched again next year if needed
					delete_post_meta( $post_id, 'renewal_10day_sent' );
					delete_post_meta( $post_id, 'renewal_2day_sent' );
					continue;
				}

				if (! empty( $email_type ) ) {
					// Grab Data
					$claimant_email = get_post_meta( $post_id, 'claimant_email', true );
					$contact_email  = get_post_meta( $post_id, 'contact_email', true );
					// Fallback Logic: Use Claimant first, Contact second
					$email	= ! empty( $claimant_email ) ? $claimant_email : $contact_email;
					if ( empty( $email ) ) {
						return; // Can't send if missing targets
					}

					$lock_price  = get_post_meta( $post_id, 'locked_in_price', true );
					// Determine if they are coming off a Free Trial (no locked-in price)
					$is_trial = empty( $lock_price );
					// Determine which template to use from Settings
					$prefix = $is_trial ? 'email_trial_' : 'email_';

					// Generate a secure token for the renewal landing page
					$token = wp_generate_password( 20, false, false );
					update_post_meta( $post_id, '_axx_renewal_token', $token );
					$renewal_base_url = $options['renewal_landing_page_link'] ?? home_url( '/listing-renew/' );
					$checkout_url     = add_query_arg( 'axx_rn', $token, $renewal_base_url );

					// Get Templates
					$subject_template = $options[ $prefix . $email_type . '_subject' ] ?? 'Renewal Notice';
					$body_template    = $options[ $prefix . $email_type . '_body' ] ?? 'Please renew your directory listing!';

					$pending_emails[] = array(
						'id'             => $post_id,
						'email'          => $email,
						'type'           => $email_type,
						'subject'        => $subject_template,
						'body'           => $body_template,
						'replacements'   => array(
							'[business_name]'        => get_the_title( $post_id ),
							'[expiration_date]'      => $exp_date_string,
							'[locked_price]'         => $lock_price,
							'[current_market_price]' => $options['current_market_price'] ?? '199.00',
							'[checkout_url]'         => $checkout_url,
							'[views]'                => get_post_meta( $post_id, 'listing_views', true ) ?: 0,
							'[clicks]'               => get_post_meta( $post_id, 'outbound_clicks', true ) ?: 0,
						)
					);
				}
			}
			wp_reset_postdata();
		}
		return new WP_REST_Response( $pending_emails, 200 );
	}

	/**
	 *  Marks listing renewal email sent
	 */
	public function update_pending_renewals( $request ) {
		// WordPress automatically extracts and structures this into a PHP associative array
		$data_array = $request->get_param( 'data' );

		// Mark as sent so we don't spam them tomorrow
		foreach ( $data_array as $pair ) {
			// $pair is now a clean associative array
			$post_id 	= $pair['listing_id'];
			$email_type = $pair['type'];
			update_post_meta( $post_id, 'renewal_' . $email_type . '_sent', true );
		}
		return new WP_REST_Response( array( 'success' => true), 200 );
	}

	/**
	 * Returns the count and oldest date of open update requests.
	 */
	public function get_open_tickets( $request ) {
		$args = array(
			'post_type'      => 'axx_dir_ticket',
			'post_status'    => 'publish',
			'posts_per_page' => 1,
			'orderby'        => 'date',
			'order'          => 'ASC',
			'meta_query'     => array(
				array( 'key' => 'ticket_status', 'value' => 'open' )
			)
		);
		$query = new WP_Query( $args );
		
		$response = array( 'count' => $query->found_posts, 'oldest_date' => 'N/A' );
		if ( $query->have_posts() ) {
			$response['oldest_date'] = get_the_date( 'Y-m-d H:i:s', $query->posts[0]->ID );
		}
		return new WP_REST_Response( $response, 200 );
	}

	/**
	 * Dynamically replaces %dir_state% and %dir_city% in listing permalinks.
	 */
	public function filter_listing_permalink( $post_link, $post ) {
		if ( 'axx_dir_listing' !== $post->post_type ) {
			return $post_link;
		}

		$terms = wp_get_post_terms( $post->ID, 'directory_location' );
		$state_slug = 'state'; // Fallback
		$city_slug  = 'city';  // Fallback

		if ( ! empty( $terms ) && ! is_wp_error( $terms ) ) {
			foreach ( $terms as $term ) {
				if ( $term->parent == 0 ) {
					$state_slug = $term->slug;
				} else {
					$city_slug = $term->slug;
					// Grab the parent state if not already set
					if ( $state_slug === 'state' ) {
						$parent = get_term( $term->parent, 'directory_location' );
						if ( ! is_wp_error( $parent ) ) { $state_slug = $parent->slug; }
					}
				}
			}
		}

		$post_link = str_replace( '%dir_state%', $state_slug, $post_link );
		$post_link = str_replace( '%dir_city%', $city_slug, $post_link );

		return $post_link;
	}

	/**
	 * Catches 404s from old outbound emails and 301 redirects to the new hierarchical URL.
	 */
	public function fallback_old_listing_urls() {
		if ( is_404() ) {
			global $wp;
			$path = $wp->request; // e.g., 'directory/bobs-smoke-shop'
			$base = $this->get_base_slug();

			// Catch Truncated Local URLs (e.g., /directory/local/<state>/ or /directory/local/<state>/<city>/)
			if ( preg_match( '#^' . $base . '/local/([^/]+)/?([^/]+)?/?$#', $path, $matches ) ) {
				$state_slug = $matches[1];
				$city_slug  = isset( $matches[2] ) ? $matches[2] : '';

				if ( empty( $city_slug ) ) {
					// Only state provided -> Redirect to the State Hub
					wp_redirect( home_url( '/' . $base . '/hubs/' . $state_slug . '/' ), 301 );
					exit;
				} else {
					// State and City provided -> Redirect to Main Directory filtered by City
					wp_redirect( home_url( '/' . $base . '/?location=' . $city_slug ), 301 );
					exit;
				}
			}
			
			// If it looks like an old directory link
			if ( strpos( $path, $base . '/' ) === 0 ) {
				$parts = explode( '/', $path );
				$potential_slug = end( $parts );

				// Search for a listing with this slug
				$args = array(
					'name'           => $potential_slug,
					'post_type'      => 'axx_dir_listing',
					'post_status'    => 'publish',
					'posts_per_page' => 1
				);
				$posts = get_posts( $args );
				
				if ( ! empty( $posts ) ) {
					// We found it! 301 Redirect to the new URL structure
					wp_redirect( get_permalink( $posts[0]->ID ), 301 );
					exit;
				}
			}
		}
	}

	/**
	 * Registers custom rewrite tags so WP natively parses the state and city.
	 */
	public function register_directory_rewrite_tags() {
		add_rewrite_tag( '%dir_state%', '([^/]+)' );
		add_rewrite_tag( '%dir_city%', '([^/]+)' );
	}

	/**
	 * Block Jetpack from auto-sharing the CPT by default
	 */
	public function restrict_cpt_auto_share( $should_publicize, $post ) {
		if ( 'axx_dir_page' === $post->post_type ) {
			return false; // Blocks Jetpack from broadcasting automatically
		}
		return $should_publicize;
	}

	public function share_only_best_of_page_cpt( $should_publicize, $post ) {
		if ( 'axx_dir_page' === $post->post_type ) {
			if ( isset( $post->post_parent ) && $post->post_parent > 0 ) {
				return true; // Let the broadcast trigger!
			}
			return false; // Block it for all other terms
		}
		return $should_publicize;
	}
}