<?php
/**
 * Plugin Name:       Axxanoid Directory
 * Plugin URI:        https://www.axxanoid.com
 * Description:       
 * Version:           1.1.0
 * Author:            Axxanoid Studios LLC
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       axxanoid-directory
 * Domain Path:       /languages
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Define plugin constants.
 */
define( 'AXX_DIR_VERSION', '1.1.0' );
define( 'AXX_DIR_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'AXX_DIR_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

/**
 * The core plugin class that initializes everything.
 */
final class Axxanoid_Directory_Init {
    /**
	 * Initialize the plugin. Loads dependencies and instantiates classes.
	 */
	public static function init() {
        add_action( 'init', array( __CLASS__, 'load_textdomain' ) );

	    // Global Classes / CPTs must be registered on all requests (admin, public, and REST API).
		require_once AXX_DIR_PLUGIN_DIR . 'admin/class-axxanoid-directory-cpt.php';
		new Axxanoid_Directory_CPT();

		// Load AJAX globally so wp-admin/admin-ajax.php requests can find it
		require_once AXX_DIR_PLUGIN_DIR . 'public/class-axxanoid-directory-ajax.php';
		new Axxanoid_Directory_Ajax();

		// Load WooCommerce globally so webhooks and payment gateways can trigger it
		require_once AXX_DIR_PLUGIN_DIR . 'public/class-axxanoid-directory-woocommerce.php';
		new Axxanoid_Directory_WooCommerce();

		// Load Layout globally (it uses template_include which only fires on front end anyway)
		require_once AXX_DIR_PLUGIN_DIR . 'public/class-axxanoid-directory-layout.php';
		new Axxanoid_Directory_Layout();

		// Load the settings page handler.
		require_once AXX_DIR_PLUGIN_DIR . 'admin/class-axxanoid-directory-settings.php';
		new Axxanoid_Directory_Settings();

		// Load the Tag-to-Category Interceptor (Rest is not Admin)
		require_once AXX_DIR_PLUGIN_DIR . 'admin/class-axxanoid-directory-interceptor.php';
		new Axxanoid_Directory_Interceptor();

		// Load the Cron Job handler
		require_once AXX_DIR_PLUGIN_DIR . 'admin/class-axxanoid-directory-cron.php';
		new Axxanoid_Directory_Cron();

        // Load admin-facing functionality only in the admin area
		if ( is_admin() ) {
			// Load the main admin page class.
			require_once AXX_DIR_PLUGIN_DIR . 'admin/class-axxanoid-directory-admin.php';
			new Axxanoid_Directory_Admin();

            // Load the meta box handler for the Directory editor.
			require_once AXX_DIR_PLUGIN_DIR . 'admin/class-axxanoid-directory-meta-box.php';
			new Axxanoid_Directory_Meta_Box();

			// Register this plugin with the Axxanoid dashboard tab system.
			add_filter( 'axxanoid_register_plugin_tab', array( __CLASS__, 'register_plugin_tab' ) );
		}
    }

    /**
	 * Loads the plugin text domain for translation.
	 */
	public static function load_textdomain() {
		load_plugin_textdomain( 'axxanoid-directory', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
	}

    /**
	 * Runs on plugin activation.
	 */
	public static function plugin_activation() {
		// Must register the CPT before flushing rules
		require_once AXX_DIR_PLUGIN_DIR . 'admin/class-axxanoid-directory-cpt.php';
		$cpt = new Axxanoid_Directory_CPT();
		$cpt->register_directory_listing_cpt();
		$cpt->register_directory_taxonomies();

		if ( ! wp_next_scheduled( 'axxanoid_directory_daily_cron' ) ) {
			wp_schedule_event( time(), 'daily', 'axxanoid_directory_daily_cron' );
		}
		if ( ! wp_next_scheduled( 'axxanoid_directory_social_cron' ) ) {
			wp_schedule_event( time(), 'daily', 'axxanoid_directory_social_cron' );
		}
		if ( ! wp_next_scheduled( 'axxanoid_directory_category_cron' ) ) {
			wp_schedule_event( time(), 'daily', 'axxanoid_directory_category_cron' );
		}
		if ( ! wp_next_scheduled( 'axxanoid_directory_state_cron' ) ) {
			wp_schedule_event( time(), 'daily', 'axxanoid_directory_state_cron' );
		}

		flush_rewrite_rules();
	}

    /**
	 * Runs on plugin deactivation.
	 */
	public static function plugin_deactivation() {
		wp_clear_scheduled_hook( 'axxanoid_directory_daily_cron' );
		wp_clear_scheduled_hook( 'axxanoid_directory_social_cron' );
		wp_clear_scheduled_hook( 'axxanoid_directory_category_cron' );
		wp_clear_scheduled_hook( 'axxanoid_directory_state_cron' );

		flush_rewrite_rules();
	}

    /**
	 * Registers this plugin's information for the central Axxanoid dashboard.
	 *
	 * @param array $plugins Array of existing registered plugins.
	 * @return array Modified array of plugins.
	 */
	public static function register_plugin_tab( $plugins ) {
		$plugin_dir = plugin_dir_path( __FILE__ );

		$read_file = function( $path ) {
			return file_exists( $path ) ? file_get_contents( $path ) : '';
		};

		$plugins['dir'] = [
			'name'             => __( 'Directory', 'axxanoid-directory' ),
			'template_content' => $read_file( $plugin_dir . 'axxanoid-directory-admin-info.html' ),
			'replacements'     => [
				'%%DOCUMENTATION_HTML%%' => $read_file( $plugin_dir . 'documentation.html' ),
				'%%README_MD%%'          => $read_file( $plugin_dir . 'readme.md' ),
			],
		];
		return $plugins;
	}
}

// Register hooks that must run on plugin activation/deactivation.
// These must be in the global scope to be seen by WordPress during the activation process.
register_activation_hook( __FILE__, array( 'Axxanoid_Directory_Init', 'plugin_activation' ) );
register_deactivation_hook( __FILE__, array( 'Axxanoid_Directory_Init', 'plugin_deactivation' ) );

// Begins execution of the plugin on the 'plugins_loaded' hook.
add_action( 'plugins_loaded', array( 'Axxanoid_Directory_Init', 'init' ) );