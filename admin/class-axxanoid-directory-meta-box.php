<?php
/**
 * Handles the meta boxes for the Directory Listing editor.
 *
 * @package Axxanoid_Directory
 */

if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Class Axxanoid_Directory_Meta_Box
 *
 */
class Axxanoid_Directory_Meta_Box {

	/**
	 * Constructor. Hooks into WordPress actions.
	 */
	public function __construct() {
		add_action( 'add_meta_boxes_axx_dir_listing', array( $this, 'add_directory_meta_box' ) );
		add_action( 'save_post_axx_dir_listing', array( $this, 'save_directory_meta_data' ) );
		add_action( 'add_meta_boxes_axx_dir_ticket', array( $this, 'add_ticket_meta_box' ) );
		add_action( 'save_post_axx_dir_ticket', array( $this, 'save_ticket_meta_data' ) );
	}

	/**
	 * Adds the meta box to the 'axxanoid_directory_listing' editor screen.
	 */
	public function add_directory_meta_box() {
		add_meta_box(
			'axxanoid_directory_data',
			__( 'Directory Details & Subscription Data', 'axxanoid-directory' ),
			array( $this, 'render_meta_box' ),
			'axx_dir_listing',
			'normal',
			'high'
		);
	}

	/**
	 * Renders the HTML for the meta box.
	 *
	 * @param WP_Post $post The current post object.
	 */
	public function render_meta_box( $post ) {
		wp_nonce_field( 'axxanoid_directory_save_meta', 'axxanoid_directory_nonce' );

		// Retrieve current values
		$status     = get_post_meta( $post->ID, 'listing_status', true ) ?: 'Free';
		$exp_date   = get_post_meta( $post->ID, 'premium_expiration_date', true );
		$lock_price = get_post_meta( $post->ID, 'locked_in_price', true );
		$lock_id    = get_post_meta( $post->ID, 'locked_in_product_id', true );
		$views      = get_post_meta( $post->ID, 'listing_views', true ) ?: 0;
		$clicks     = get_post_meta( $post->ID, 'outbound_clicks', true ) ?: 0;
		$street_address  = get_post_meta( $post->ID, 'street_address', true );
		$website_url     = get_post_meta( $post->ID, 'website_url', true );
		$google_rating   = get_post_meta( $post->ID, 'google_rating', true );
		$google_place_id  = get_post_meta( $post->ID, 'google_place_id', true );
		$google_image_url = get_post_meta( $post->ID, 'google_image_url', true );
		$contact_email   = get_post_meta( $post->ID, 'contact_email', true );	
		$email_sent_date = get_post_meta( $post->ID, 'email_sent_date', true );
		$claimant_email  = get_post_meta( $post->ID, 'claimant_email', true );
		$claimant_id     = get_post_meta( $post->ID, 'claimant_id', true );
		$order_id        = get_post_meta( $post->ID, 'order_id', true );
		?>

		<style>
			.axx-dir-meta-row { margin-bottom: 15px; display: flex; align-items: center; }
			.axx-dir-meta-row label { font-weight: bold; width: 180px; display: inline-block; }
			.axx-dir-meta-row input[type="text"], .axx-dir-meta-row input[type="email"], .axx-dir-meta-row input[type="number"], .axx-dir-meta-row select { width: 60%; max-width: 400px; }
			.axx-dir-premium-highlight { background: #f0f8ff; padding: 15px; border-left: 4px solid #2271b1; margin-bottom: 15px; }
			.axx-dir-analytics { background: #f8fafc; padding: 15px; border: 1px solid #e2e8f0; margin-bottom: 15px; display: flex; gap: 20px;}
			.axx-dir-analytics div { flex: 1; text-align: center; border-right: 1px solid #cbd5e1; }
			.axx-dir-analytics div:last-child { border-right: none; }
			.axx-dir-analytics span { display: block; font-size: 24px; font-weight: bold; color: #10b981; }
		</style>

		<div class="axx-dir-analytics">
			<div><strong>Profile Views:</strong> <span><?php echo esc_html( $views ); ?></span></div>
			<div><strong>Outbound Clicks:</strong> <span><?php echo esc_html( $clicks ); ?></span></div>
		</div>

		<div class="axx-dir-premium-highlight">
			<div class="axx-dir-meta-row">
				<label for="listing_status">Listing Status</label>
				<select name="listing_status" id="listing_status">
					<option value="Free" <?php selected( $status, 'Free' ); ?>>Free (Standard)</option>
					<option value="Premium" <?php selected( $status, 'Premium' ); ?>>Premium</option>
				</select>
			</div>
			<p class="description"><em>Change to 'Premium' when the client pays the subscription fee. This will prioritize them in the frontend sorting.</em></p>
			<div class="axx-dir-meta-row">
				<label for="premium_expiration_date">Expiration Date</label>
				<input type="text" name="premium_expiration_date" id="premium_expiration_date" value="<?php echo esc_attr( $exp_date ); ?>" placeholder="YYYY-MM-DD" />
			</div>
			<div class="axx-dir-meta-row">
				<label for="locked_in_price">Locked-In Price ($)</label>
				<input type="text" name="locked_in_price" id="locked_in_price" value="<?php echo esc_attr( $lock_price ); ?>" />
			</div>
			<div class="axx-dir-meta-row">
				<label for="locked_in_product_id">WooCommerce Product ID</label>
				<input type="text" name="locked_in_product_id" id="locked_in_product_id" value="<?php echo esc_attr( $lock_id ); ?>" />
			</div>
			<hr style="border-top: 1px dashed #cbd5e1; margin: 15px 0;">
			<div class="axx-dir-meta-row">
				<label for="claimant_email">Claimant/Billing Email</label>
				<input type="email" name="claimant_email" id="claimant_email" value="<?php echo esc_attr( $claimant_email ); ?>" />
			</div>
			<div class="axx-dir-meta-row">
				<label for="claimant_id">Woo Customer ID</label>
				<input type="text" name="claimant_id" id="claimant_id" value="<?php echo esc_attr( $claimant_id ); ?>" placeholder="0 for Guest" />
			</div>
			<div class="axx-dir-meta-row">
				<label for="order_id">Latest Order ID</label>
				<input type="text" name="order_id" id="order_id" value="<?php echo esc_attr( $order_id ); ?>" />
			</div>
		</div>

		<div class="axx-dir-meta-row">
			<label for="email_sent_date">Verification Request Date (YYYY-MM-DD)</label>
			<input type="text" name="email_sent_date" id="email_sent_date" value="<?php echo esc_attr( $email_sent_date ); ?>" placeholder="e.g. 2026-05-18" />
		</div>

		<div class="axx-dir-meta-row">
			<label for="contact_email">Target Email</label>
			<input type="email" name="contact_email" id="contact_email" value="<?php echo esc_attr( $contact_email ); ?>" />
		</div>
		<div class="axx-dir-meta-row">
			<label for="street_address">Street Address</label>
			<input type="text" name="street_address" id="street_address" value="<?php echo esc_attr( $street_address ); ?>" />
		</div>
		<div class="axx-dir-meta-row">
			<label for="website_url">Website URL</label>
			<input type="url" name="website_url" id="website_url" value="<?php echo esc_url( $website_url ); ?>" />
		</div>
		<div class="axx-dir-meta-row">
			<label for="google_rating">Scraped Rating</label>
			<input type="number" step="0.1" min="0" max="5" name="google_rating" id="google_rating" value="<?php echo esc_attr( $google_rating ); ?>" />
		</div>
		<div class="axx-dir-meta-row">
			<label for="google_place_id">Google Place ID</label>
			<input type="text" name="google_place_id" id="google_place_id" value="<?php echo esc_attr( $google_place_id ); ?>" />
		</div>
		<div class="axx-dir-meta-row">
			<label for="google_image_url">Google Image URL</label>
			<input type="url" name="google_image_url" id="google_image_url" value="<?php echo esc_url( $google_image_url ); ?>" />
		</div>
		<?php
	}

	/**
	 * Saves the custom meta data.
	 */
	public function save_directory_meta_data( $post_id ) {
		if ( ! isset( $_POST['axxanoid_directory_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['axxanoid_directory_nonce'] ), 'axxanoid_directory_save_meta' ) ) {
			return;
		}
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		$fields = array(
			'street_address'  	=> 'sanitize_text_field',
			'website_url'     	=> 'esc_url_raw',
			'google_rating'  	=> 'floatval',
			'google_place_id' 	=> 'sanitize_text_field',
			'google_image_url'	=> 'esc_url_raw',
			'contact_email'   	=> 'sanitize_email',
			'listing_status'  	=> 'sanitize_text_field',
			'email_sent_date' 	=> 'sanitize_text_field',
			'premium_expiration_date' => 'sanitize_text_field',
			'locked_in_price'         => 'sanitize_text_field',
			'locked_in_product_id'    => 'sanitize_text_field',
			'claimant_email'          => 'sanitize_email',
			'claimant_id'             => 'sanitize_text_field',
			'order_id'                => 'sanitize_text_field',
		);

		foreach ( $fields as $field => $sanitizer ) {
			if ( isset( $_POST[ $field ] ) ) {
				update_post_meta( $post_id, $field, call_user_func( $sanitizer, wp_unslash( $_POST[ $field ] ) ) );
			}
		}
	}

	/**
	 * Adds the meta box to the 'axx_dir_ticket' editor screen.
	 */
	public function add_ticket_meta_box() {
		add_meta_box(
			'axxanoid_ticket_data',
			__( 'Concierge Resolution Controls', 'axxanoid-directory' ),
			array( $this, 'render_ticket_meta_box' ),
			'axx_dir_ticket',
			'normal',
			'high'
		);
	}

	/**
	 * Renders the HTML for the ticket meta box.
	 */
	public function render_ticket_meta_box( $post ) {
		wp_nonce_field( 'axxanoid_ticket_save_meta', 'axxanoid_ticket_nonce' );

		$status     = get_post_meta( $post->ID, 'ticket_status', true ) ?: 'open';
		$hold       = get_post_meta( $post->ID, 'ticket_hold', true );
		$resolution = get_post_meta( $post->ID, 'ticket_resolution', true );
		$message    = get_post_meta( $post->ID, 'ticket_message', true );
		$send_msg   = get_post_meta( $post->ID, 'send_ticket_message', true );
		?>
		<style>
			.axx-ticket-meta-row { margin-bottom: 15px; }
			.axx-ticket-meta-row label { font-weight: bold; display: block; margin-bottom: 5px; }
			.axx-ticket-meta-row select, .axx-ticket-meta-row textarea { width: 100%; max-width: 600px; }
		</style>
		<div class="axx-ticket-meta-row">
			<label for="ticket_status">Workflow Status</label>
			<select name="ticket_status" id="ticket_status">
				<option value="open" <?php selected( $status, 'open' ); ?>>Open</option>
				<option value="holding" <?php selected( $status, 'holding' ); ?>>Holding (Need More Info)</option>
				<option value="resolved" <?php selected( $status, 'resolved' ); ?>>Resolved</option>
				<option value="no action" <?php selected( $status, 'no action' ); ?>>No Action Taken</option>
			</select>
		</div>
		<div class="axx-ticket-meta-row">
			<label for="ticket_resolution">Internal Resolution Notes (e.g., Added photo, updated hours)</label>
			<textarea name="ticket_resolution" id="ticket_resolution" rows="2"><?php echo esc_textarea( $resolution ); ?></textarea>
		</div>
		<div class="axx-ticket-meta-row">
			<label for="ticket_hold">Hold Reason (If status is 'Holding')</label>
			<textarea name="ticket_hold" id="ticket_hold" rows="2"><?php echo esc_textarea( $hold ); ?></textarea>
		</div>
		<div class="axx-ticket-meta-row">
			<label for="ticket_message">Message to Client (Will be injected into the response template)</label>
			<textarea name="ticket_message" id="ticket_message" rows="4"><?php echo esc_textarea( $message ); ?></textarea>
		</div>
		<div class="axx-ticket-meta-row" style="background:#f0f8ff; padding:15px; border-left:4px solid #2271b1; max-width: 570px;">
			<label style="display:inline-block; margin:0;">
				<input type="checkbox" name="send_ticket_message" value="1" <?php checked( $send_msg, '1' ); ?> />
				<strong>Flag for Email Dispatch</strong>
			</label>
			<p class="description" style="margin-top:5px;">Check this box if the automated Python script should email the client with the message and status update on its next pass.</p>
		</div>
		<?php
	}

	/**
	 * Saves the ticket meta data.
	 */
	public function save_ticket_meta_data( $post_id ) {
		if ( ! isset( $_POST['axxanoid_ticket_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['axxanoid_ticket_nonce'] ), 'axxanoid_ticket_save_meta' ) ) return;
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) return;
		if ( ! current_user_can( 'edit_post', $post_id ) ) return;

		$fields = array(
			'ticket_status'     => 'sanitize_text_field',
			'ticket_hold'       => 'sanitize_textarea_field',
			'ticket_resolution' => 'sanitize_textarea_field',
			'ticket_message'    => 'sanitize_textarea_field',
		);

		foreach ( $fields as $field => $sanitizer ) {
			if ( isset( $_POST[ $field ] ) ) {
				update_post_meta( $post_id, $field, call_user_func( $sanitizer, wp_unslash( $_POST[ $field ] ) ) );
			}
		}

		$send_msg = isset( $_POST['send_ticket_message'] ) ? '1' : '0';
		update_post_meta( $post_id, 'send_ticket_message', $send_msg );
	}
}