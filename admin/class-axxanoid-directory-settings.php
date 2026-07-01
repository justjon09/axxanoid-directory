<?php
/**
 * Handles the settings page for the Axxanoid Directory plugin.
 *
 * @package Axxanoid_Directory
 */

if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Class Axxanoid_Directory_Settings
 * Manages the creation of the settings page and registration of settings.
 */
class Axxanoid_Directory_Settings {

	/**
	 * The option group for our settings.
	 */
	const OPTION_GROUP = 'axxanoid_directory_settings';

	/**
	 * The option name in the wp_options table.
	 */
	const OPTION_NAME  = 'axxanoid_directory_settings';

	const CATEGORY_TAG_MAP_OPTION = 'axx_dir_category_tag_map';

	/**
	 * Constructor. Hooks into WordPress.
	 */
	public function __construct() {
		add_action( 'admin_init', array( $this, 'register_settings' ) );
	}

	/**
	 * Registers the settings, section, and fields using the Settings API.
	 */
	public function register_settings() {
		register_setting( self::OPTION_GROUP, self::OPTION_NAME, array( 'sanitize_callback' => array( $this, 'sanitize_settings' ) ) );

		// SECTION: General Config
		add_settings_section( 
			'axxanoid_directory_url_section',
			__( 'General Configuration', 'axxanoid-directory' ), 
			null, 
			'axxanoid-directory-settings' 
		);
		
		add_settings_field( 
			'directory_base_slug', 
			'Directory Base Slug', 
			array( $this, 'render_text_field' ),
			'axxanoid-directory-settings', 
			'axxanoid_directory_url_section', 
			array( 
				'key' => 'directory_base_slug', 
				'default' => 'directory',
				'desc'    => 'The base URL for your directory (e.g., averagestoner.com/<strong>directory</strong>/). Changing this requires flushing rewrite rules (visit Settings > Permalinks). Note: If deploying to other sites, warn clients that altering this changes their SEO routing.'
			)
		);

		add_settings_field( 
			'scrape_keywords', 
			'Scraper Target Keywords', 
			array( $this, 'render_text_field' ), 
			'axxanoid-directory-settings', 
			'axxanoid_directory_url_section', 
			array( 
				'key' => 'scrape_keywords', 
				'default' => 'smoke shop, vape shop, dispensary, headshop',
				'desc'    => 'Comma-separated keywords. The scraper will matrix these against your locations.'
			)
		);

		add_settings_field( 
			'as_rating_weight', 
			'Community Rating Weight', 
			array( $this, 'render_number_field' ), 
			'axxanoid-directory-settings', 
			'axxanoid_directory_url_section', 
			array( 
				'key' => 'as_rating_weight', 
				'default' => 420,
				'desc'    => 'How much more weight should an "Average Stoner" vote carry compared to the Google rating? (Default: 420)'
			) 
		);

		add_settings_field( 
			'listing_claim_link', 
			'Listing Claim Link', 
			array( $this, 'render_text_field' ), 
			'axxanoid-directory-settings', 
			'axxanoid_directory_url_section', 
			array( 
				'key' => 'listing_claim_link', 
				'default' => '/listing-verification', 
				'desc' => 'Used in non-premimum listing banner.' 
			) 
		);

		add_settings_field( 
			'renewal_landing_page_link', 
			'Renewal Landing Page URL', 
			array( $this, 'render_text_field' ), 
			'axxanoid-directory-settings', 
			'axxanoid_directory_url_section', 
			array( 
				'key' => 'renewal_landing_page_link', 
				'default' => '/listing-renew', 
				'desc' => 'The URL of the landing page where users are sent to renew their listings.' 
			) 
		);
		
		add_settings_field( 
			'current_market_price', 
			'Current Market Price ($)', 
			array( $this, 'render_text_field' ), 
			'axxanoid-directory-settings', 
			'axxanoid_directory_url_section', 
			array( 
				'key' => 'current_market_price', 
				'default' => '199.00', 
				'desc' => 'Used in emails to show them the price they avoid by renewing early.' 
			) 
		);

		add_settings_field( 
			'limit_scrape_us_only', 
			'Limit Scrape to US Only', 
			array( $this, 'render_checkbox_field' ), 
			'axxanoid-directory-settings', 
			'axxanoid_directory_url_section', 
			array( 
				'key' => 'limit_scrape_us_only', 
				'default' => '1',
				'desc'    => 'If enabled, the scraper will only target locations within the 50 US states.'
			)
		);

		// SECTION Email Templates
		add_settings_section( 
			'axxanoid_directory_email_section',
			__( 'Automated Email Templates', 'axxanoid-directory' ), 
			array( $this, 'render_email_description' ), 
			'axxanoid-directory-settings' 
		);
		// 10-Day Warning Paid
		add_settings_field( 
			'email_10day_subject', 
			'10-Day Reminder Subject', 
			array( $this, 'render_text_field' ), 
			'axxanoid-directory-settings', 
			'axxanoid_directory_email_section', 
			array( 
				'key' => 'email_10day_subject', 
				'default' => 'Action Required: Your Directory Listing is Expiring' 
			) 
		);
		add_settings_field( 
			'email_10day_body', 
			'10-Day Reminder Body', 
			array( $this, 'render_textarea_field' ), 
			'axxanoid-directory-settings', 
			'axxanoid_directory_email_section', 
			array( 
				'key' => 'email_10day_body', 
				'default' => "Hi [business_name],\n\nYour 'The Connect' status expires on [expiration_date]. Since you are a founding member, your locked-in renewal rate is just $[locked_price] (the current market rate is $[current_market_price]).\n\nDon't lose your spot at the top of the search results. Use the link below to renew your grandfathered rate now:\n\n[checkout_url]" 
			) 
		);
		// 2-Day Warning Paid
		add_settings_field( 
			'email_2day_subject', 
			'2-Day Final Notice Subject', 
			array( $this, 'render_text_field' ), 
			'axxanoid-directory-settings', 
			'axxanoid_directory_email_section', 
			array( 
				'key' => 'email_2day_subject', 
				'default' => 'FINAL NOTICE: You are about to lose your grandfathered rate.' 
			)
		);
		add_settings_field( 
			'email_2day_body', 
			'2-Day Final Notice Body', 
			array( $this, 'render_textarea_field' ), 
			'axxanoid-directory-settings', 
			'axxanoid_directory_email_section', 
			array( 
				'key' => 'email_2day_body', 
				'default' => "Hi [business_name],\n\nThis is your final notice. Your listing expires in 48 hours on [expiration_date].\n\nIf your listing lapses to 'Free' status, you will permanently lose your $[locked_price] locked-in rate. To reinstate your 'The Connect' badge later, you will have to pay the current market rate of $[current_market_price].\n\nRenew now to secure your spot:\n[checkout_url]" 
			) 
		);
		// Free Trial Expiring Warnings
		add_settings_field( 
			'email_trial_10day_subject', 
			'Trial Expiring 10-Day Subject', 
			array( $this, 'render_text_field' ), 
			'axxanoid-directory-settings', 
			'axxanoid_directory_email_section', 
			array( 'key' => 'email_trial_10day_subject', 'default' => 'Your 30-Day Free Trial is ending soon.' ) 
		);
		add_settings_field( 
			'email_trial_10day_body', 
			'Trial Expiring 10-Day Body', 
			array( $this, 'render_textarea_field' ), 
			'axxanoid-directory-settings', 
			'axxanoid_directory_email_section', 
			array( 'key' => 'email_trial_10day_body', 'default' => "Hi [business_name],\n\nYour 30-Day Free Trial for 'The Connect' tier expires on [expiration_date].\n\nDon't lose your spot at the top of the search results! Secure your permanent ranking by locking in an official subscription today:\n\n[checkout_url]" ) 
		);
		add_settings_field( 
			'email_trial_2day_subject', 
			'Trial Expiring 2-Day Subject', 
			array( $this, 'render_text_field' ), 
			'axxanoid-directory-settings', 
			'axxanoid_directory_email_section', 
			array( 'key' => 'email_trial_2day_subject', 'default' => 'FINAL NOTICE: Your Free Trial expires in 48 hours.' ) 
		);
		add_settings_field( 
			'email_trial_2day_body', 
			'Trial Expiring 2-Day Body', 
			array( $this, 'render_textarea_field' ), 
			'axxanoid-directory-settings', 
			'axxanoid_directory_email_section', 
			array( 'key' => 'email_trial_2day_body', 'default' => "Hi [business_name],\n\nThis is your final notice. Your free trial expires in 48 hours.\n\nIf your listing lapses to 'Free' status, you will immediately lose your premium ranking and profile badge.\n\nRenew now to secure your spot:\n[checkout_url]" ) 
		);
	}

	public function render_email_description() {
		// TO-DO: add claimant info
		echo '<p>Configure the automated emails sent by the cron job. You can use the following dynamic variables:</p>';
		echo '<ul style="list-style: disc; margin-left: 20px; font-family: monospace;">';
		echo '<li><code>[business_name]</code> - The title of the listing</li>';
		echo '<li><code>[expiration_date]</code> - When their status expires</li>';
		echo '<li><code>[locked_price]</code> - Their specific grandfathered price</li>';
		echo '<li><code>[current_market_price]</code> - The current market rate defined above</li>';
		echo '<li><code>[checkout_url]</code> - The direct WooCommerce checkout link (generated from their locked_in_product_id)</li>';
		echo '<li><code>[views]</code> - Profile views</li>';
		echo '<li><code>[clicks]</code> - Outbound website clicks</li>';
		echo '</ul>';
	}

	public function render_text_field( $args ) {
		$options = get_option( self::OPTION_NAME, array() );
		$value   = isset( $options[ $args['key'] ] ) ? $options[ $args['key'] ] : $args['default'];

		printf(
			'<input type="text" name="%1$s[%2$s]" id="%2$s" value="%3$s" class="regular-text" />',
			esc_attr( self::OPTION_NAME ),
			esc_attr( $args['key'] ),
			esc_attr( $value )
		);
		if ( isset( $args['desc'] ) ) {
			echo '<p class="description">' . wp_kses_post( $args['desc'] ) . '</p>';
		}
	}

	public function render_number_field( $args ) {
		$options = get_option( self::OPTION_NAME, array() );
		$value   = isset( $options[ $args['key'] ] ) ? $options[ $args['key'] ] : $args['default'];

		printf( '<input type="number" step="1" name="%1$s[%2$s]" id="%2$s" value="%3$s" class="small-text" />', 
			esc_attr( self::OPTION_NAME ),
			esc_attr( $args['key'] ),
			esc_attr( $value )
		);
		if ( isset( $args['desc'] ) ) {
			echo '<p class="description">' . wp_kses_post( $args['desc'] ) . '</p>';
		}
	}

	public function render_textarea_field( $args ) {
		$options = get_option( self::OPTION_NAME, array() );
		$value   = isset( $options[ $args['key'] ] ) ? $options[ $args['key'] ] : $args['default'];
		printf( 
			'<textarea name="%1$s[%2$s]" id="%2$s" rows="6" style="width:100%%; max-width:600px;">%3$s</textarea>', 
			esc_attr( self::OPTION_NAME ), 
			esc_attr( $args['key'] ), 
			esc_textarea( $value ) 
		);
		if ( isset( $args['desc'] ) ) {
			echo '<p class="description">' . wp_kses_post( $args['desc'] ) . '</p>';
		}
	}

	public function render_checkbox_field( $args ) {
		$options = get_option( self::OPTION_NAME, array() );
		$value   = isset( $options[ $args['key'] ] ) ? $options[ $args['key'] ] : $args['default'];

		printf(
			'<input type="checkbox" name="%1$s[%2$s]" id="%2$s" value="1" %3$s />',
			esc_attr( self::OPTION_NAME ),
			esc_attr( $args['key'] ),
			checked( 1, $value, false )
		);
		if ( isset( $args['desc'] ) ) {
			echo '<p class="description">' . wp_kses_post( $args['desc'] ) . '</p>';
		}
	}

	/**
	 * Get the saved category to tag mappings.
	 * @return array The mapping of category IDs to arrays of tag names.
	 */
	public static function get_category_tag_mappings() {
		$mappings = get_option( self::CATEGORY_TAG_MAP_OPTION, array() );
		return is_array( $mappings ) ? $mappings : array();
	}

	/**
	 * Sanitizes the settings array before saving.
	 *
	 * @param array $input The input array from the form.
	 * @return array The sanitized array.
	 */
	public function sanitize_settings( $input ) {
		$sanitized_input = array();
		if ( isset( $input['directory_base_slug'] ) ) {
			 $sanitized_input['directory_base_slug'] = sanitize_key( $input['directory_base_slug'] );
		}
		if ( isset( $input['scrape_keywords'] ) ) {
			$sanitized_input['scrape_keywords'] = sanitize_text_field( $input['scrape_keywords'] );
		}
		if ( isset( $input['as_rating_weight'] ) ) {
			$sanitized_input['as_rating_weight'] = absint( $input['as_rating_weight'] );
		}
		if ( isset( $input['listing_claim_link'] ) ) {
			$sanitized_input['listing_claim_link'] = esc_url_raw( $input['listing_claim_link'] );
		}
		if ( isset( $input['renewal_landing_page_link'] ) ) {
			$sanitized_input['renewal_landing_page_link'] = esc_url_raw( $input['renewal_landing_page_link'] );
		}
		if ( isset( $input['current_market_price'] ) ) {
			$sanitized_input['current_market_price'] = sanitize_text_field( $input['current_market_price'] );
		}
		if ( isset( $input['email_10day_subject'] ) ) {
			$sanitized_input['email_10day_subject'] = sanitize_text_field( $input['email_10day_subject'] );
		}
		if ( isset( $input['email_10day_body'] ) ) {
			$sanitized_input['email_10day_body'] = wp_kses_post( $input['email_10day_body'] );
		}
		if ( isset( $input['email_2day_subject'] ) ){
			$sanitized_input['email_2day_subject'] = sanitize_text_field( $input['email_2day_subject'] );
		}
		if ( isset( $input['email_2day_body'] ) ) {
			$sanitized_input['email_2day_body'] = wp_kses_post( $input['email_2day_body'] );
		}
		if ( isset( $input['email_trial_10day_subject'] ) ) {
			$sanitized_input['email_trial_10day_subject'] = sanitize_text_field( $input['email_trial_10day_subject'] );
		}
		if ( isset( $input['email_trial_10day_body'] ) ) {
			$sanitized_input['email_trial_10day_body'] = wp_kses_post( $input['email_trial_10day_body'] );
		}
		if ( isset( $input['email_trial_2day_subject'] ) ){
			$sanitized_input['email_trial_2day_subject'] = sanitize_text_field( $input['email_trial_2day_subject'] );
		}
		if ( isset( $input['email_trial_2day_body'] ) ) {
			$sanitized_input['email_trial_2day_body'] = wp_kses_post( $input['email_trial_2day_body'] );
		}
		$sanitized_input['limit_scrape_us_only'] = isset( $input['limit_scrape_us_only'] ) ? '1' : '0';
				
		return $sanitized_input;
	}
}