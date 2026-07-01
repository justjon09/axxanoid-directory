<?php
/**
 * Creates the central "Directory Listings" hub admin page.
 *
 * @package Axxanoid_Directory
 */

if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Class Axxanoid_Directory_Admin
 *
 */
class Axxanoid_Directory_Admin {

	const PAGE_SLUG = 'axxanoid-directory';
	const MAPPING_NONCE = 'axx_dir_mapping_nonce';
	const AJAX_SEARCH_NONCE = 'axx_dir_ajax_search_nonce';

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'admin_menu', array( $this, 'add_admin_page' ) );
		add_action( 'admin_head', array( $this, 'set_admin_menu_highlight' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_scripts' ) );
		
		// Mapping Form Handlers
		add_action( 'admin_post_axx_dir_save_mappings', array( $this, 'handle_category_mapping_form' ) );
		add_action( 'wp_ajax_axx_dir_search_tags', array( $this, 'ajax_search_tags' ) );

		// Category Default Image Hooks
		add_action( 'directory_category_add_form_fields', array( $this, 'add_category_image_field' ) );
		add_action( 'directory_category_edit_form_fields', array( $this, 'edit_category_image_field' ) );
		add_action( 'created_directory_category', array( $this, 'save_category_image_meta' ) );
		add_action( 'edited_directory_category', array( $this, 'save_category_image_meta' ) );

		// Location Management Handler
		add_action( 'admin_post_axx_dir_add_location', array( $this, 'handle_add_location' ) );
		
		// Best Of Page Generator Handler
		add_action( 'admin_post_axx_dir_gen_page', array( $this, 'handle_generate_bestof_page' ) );
	}

	/**
	 * Adds the "Directory" submenu page under the main "Axxanoid" menu.
	 * If Axxanoid Core is not active, it creates its own top-level menu.
	 */
	public function add_admin_page() {
		if ( class_exists( 'Axxanoid_Core_Init' ) ) {
			// Integrated mode: Add as a submenu to the Axxanoid Dashboard.
			add_submenu_page(
				Axxanoid_Plugin_Manager::TOP_LEVEL_SLUG,
				__( 'Directory', 'axxanoid-directory' ),
				__( 'Directory', 'axxanoid-directory' ),
				'manage_options',
				self::PAGE_SLUG,
				array( $this, 'render_admin_page' )
			);
		} else {
			// Standalone mode: Create its own top-level menu.
			add_menu_page(
				__( 'Axxanoid Directory', 'axxanoid-directory' ),
				__( 'Directory', 'axxanoid-directory' ),
				'manage_options',
				self::PAGE_SLUG,
				array( $this, 'render_admin_page' ),
				'dashicons-editor-help'
			);
		}
	}

	/**
	 * Highlights the correct Axxanoid menu item when on Directory Listing edit screens.
	 */
	public function set_admin_menu_highlight() {
		global $parent_file, $submenu_file;

		$screen = get_current_screen();
		if ( ! $screen ) {
			return;
		}

		// When editing a single Directory Listing, highlight our custom hub page menu.
		if ( $screen->post_type == 'axx_dir_listing' ) {
			if ( class_exists( 'Axxanoid_Core_Init' ) ) {
				// Integrated mode: Highlight under the main Axxanoid menu.
				$parent_file  = Axxanoid_Plugin_Manager::TOP_LEVEL_SLUG;
				$submenu_file = self::PAGE_SLUG;
			} else {
				// Standalone mode: Highlight our own top-level menu.
				$parent_file = self::PAGE_SLUG;
			}
		}
	}

	public function enqueue_admin_scripts( $hook_suffix ) {
		// Only load Vue on our specific admin page
		if ( strpos( $hook_suffix, self::PAGE_SLUG ) === false ) return;

		wp_enqueue_script( 'axx-vue-js', 'https://unpkg.com/vue@3/dist/vue.global.js', array(), '3', true );

		$category_mapping_data = $this->get_category_mapping_data_for_vue();

		wp_localize_script( 'jquery', 'axxDirMappingData', array(
			'categories'  => $category_mapping_data,
			'ajaxUrl'     => admin_url( 'admin-ajax.php' ),
			'searchNonce' => wp_create_nonce( self::AJAX_SEARCH_NONCE ),
		) );
	}

	public function ajax_search_tags() {
		check_ajax_referer( self::AJAX_SEARCH_NONCE, 'security' );
		if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error( array( 'message' => 'Permission denied.' ), 403 );

		$search_term = isset( $_GET['term'] ) ? sanitize_text_field( wp_unslash( $_GET['term'] ) ) : '';
		if ( empty( $search_term ) ) wp_send_json_success( array( 'results' => array() ) );

		$tags = get_terms( array(
			'taxonomy'   => 'directory_tag',
			'name__like' => $search_term,
			'hide_empty' => false,
			'number'     => 20,
		) );

		$results = array();
		if ( ! is_wp_error( $tags ) && ! empty( $tags ) ) {
			foreach ( $tags as $tag ) {
				$results[] = array( 'id' => $tag->name, 'text' => $tag->name );
			}
		}
		wp_send_json( array( 'results' => $results ) );
	}

	public function handle_category_mapping_form() {
		if ( ! isset( $_POST['axx_dir_mapping_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['axx_dir_mapping_nonce'] ), self::MAPPING_NONCE ) ) {
			wp_die( esc_html__( 'Security check failed.', 'axxanoid-directory' ) );
		}
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Permission denied.', 'axxanoid-directory' ) );
		}

		$submitted_mappings = isset( $_POST['axx_dir_mappings'] ) ? (array) $_POST['axx_dir_mappings'] : array();
		$sanitized_mappings = array();

		foreach ( $submitted_mappings as $category_id => $tags ) {
			$cat_id = absint( $category_id );
			if ( ! $cat_id ) continue;

			if ( is_array( $tags ) ) {
				$sanitized_tags = array_map( 'sanitize_text_field', $tags );
				$sanitized_tags = array_filter( $sanitized_tags );
				if ( ! empty( $sanitized_tags ) ) {
					$sanitized_mappings[ $cat_id ] = array_values( array_unique( $sanitized_tags ) );
				}
			}
		}

		update_option( Axxanoid_Directory_Settings::CATEGORY_TAG_MAP_OPTION, $sanitized_mappings );

		$redirect_url = add_query_arg( array( 'message' => 'mappings_saved', 'tab' => 'category' ), admin_url( 'admin.php?page=' . self::PAGE_SLUG ) );
		wp_safe_redirect( $redirect_url );
		exit;
	}

	public function get_category_mapping_data_for_vue() {
		$product_categories = get_terms( array(
			'taxonomy'   => 'directory_category',
			'hide_empty' => false,
			'orderby'    => 'name',
			'order'      => 'ASC',
		) );

		$saved_mappings = Axxanoid_Directory_Settings::get_category_tag_mappings();
		if ( is_wp_error( $product_categories ) || empty( $product_categories ) ) return array();

		$categories_by_id = array();
		foreach ( $product_categories as $category ) {
			$mapped_tags = isset( $saved_mappings[ $category->term_id ] ) ? $saved_mappings[ $category->term_id ] : array();
			$categories_by_id[ $category->term_id ] = array( 'id' => $category->term_id, 'name' => $category->name, 'parent' => $category->parent, 'mappedTags' => $mapped_tags, 'children' => array(), 'isExpanded' => false, 'breadcrumb' => '' );
		}

		$category_tree = array();
		foreach ( $categories_by_id as $id => &$category_node ) {
			$path = array();
			$current_cat = $category_node;
			while ( $current_cat['parent'] != 0 && isset( $categories_by_id[ $current_cat['parent'] ] ) ) {
				$parent_cat = $categories_by_id[ $current_cat['parent'] ];
				array_unshift( $path, $parent_cat['name'] );
				$current_cat = $parent_cat;
			}
			$category_node['breadcrumb'] = implode( ' › ', $path );

			if ( $category_node['parent'] ) {
				if ( isset( $categories_by_id[ $category_node['parent'] ] ) ) {
					$categories_by_id[ $category_node['parent'] ]['children'][] = &$category_node;
				}
			} else {
				$category_tree[] = &$category_node;
			}
		}
		return $category_tree;
	}

	// --- Category Default Image Logic ---
	public function add_category_image_field() {
		echo '<div class="form-field">
			<label for="default_image_url">Default Fallback Image URL</label>
			<input type="text" name="default_image_url" id="default_image_url" value="">
			<p class="description">Image used if a Google Place has no photos.</p>
		</div>';
	}

	public function edit_category_image_field( $term ) {
		$image = get_term_meta( $term->term_id, 'default_image_url', true );
		echo '<tr class="form-field">
			<th scope="row"><label for="default_image_url">Default Fallback Image URL</label></th>
			<td>
				<input type="text" name="default_image_url" id="default_image_url" value="' . esc_attr( $image ) . '">
				<p class="description">Image used if a Google Place has no photos.</p>
			</td>
		</tr>';
	}

	public function save_category_image_meta( $term_id ) {
		if ( isset( $_POST['default_image_url'] ) ) {
			update_term_meta( $term_id, 'default_image_url', esc_url_raw( $_POST['default_image_url'] ) );
		}
	}

	/**
	 * Processes the "City, State" input, creates the hierarchical terms, and redirects back.
	 */
	public function handle_add_location() {
		if ( ! isset( $_POST['axx_dir_location_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['axx_dir_location_nonce'] ), 'axx_dir_location_nonce' ) ) {
			wp_die( esc_html__( 'Security check failed.', 'axxanoid-directory' ) );
		}
		if ( ! current_user_can( 'manage_categories' ) ) {
			wp_die( esc_html__( 'Permission denied.', 'axxanoid-directory' ) );
		}

		$input = isset( $_POST['new_location'] ) ? sanitize_text_field( wp_unslash( $_POST['new_location'] ) ) : '';
		
		if ( ! empty( $input ) && strpos( $input, ',' ) !== false ) {
			list( $city, $state ) = explode( ',', $input, 2 );
			$city  = trim( $city );
			$state = trim( $state );

			// Get or Create State
			$state_term = term_exists( $state, 'directory_location' );
			if ( ! $state_term ) {
				$state_term = wp_insert_term( $state, 'directory_location' );
			}
			$state_id = is_array( $state_term ) ? (int) $state_term['term_id'] : (int) $state_term;

			// Get or Create City (assigned to State)
			if ( $state_id ) {
				if ( ! term_exists( $city, 'directory_location', $state_id ) ) {
					wp_insert_term( $city, 'directory_location', array( 'parent' => $state_id ) );
				}
			}
		}

		$redirect_url = add_query_arg( array( 'message' => 'location_added', 'tab' => 'locations' ), admin_url( 'admin.php?page=' . self::PAGE_SLUG ) );
		wp_safe_redirect( $redirect_url );
		exit;
	}

	/**
	 * Generates a localized "Best Of" community poll manually.
	 */
	public function handle_generate_bestof_page() {
		if ( ! isset( $_POST['axx_dir_gen_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['axx_dir_gen_nonce'] ), 'axx_dir_gen_page' ) ) {
			wp_die( esc_html__( 'Security check failed.', 'axxanoid-directory' ) );
		}
		if ( ! current_user_can( 'manage_categories' ) ) {
			wp_die( esc_html__( 'Permission denied.', 'axxanoid-directory' ) );
		}

		$loc_id = isset( $_POST['gen_location'] ) ? intval( $_POST['gen_location'] ) : 0;
		$cat_id = isset( $_POST['gen_category'] ) ? intval( $_POST['gen_category'] ) : 0;

		$target_city = get_term( $loc_id, 'directory_location' );
		$target_cat  = get_term( $cat_id, 'directory_category' );

		if ( is_wp_error( $target_city ) || is_wp_error( $target_cat ) || ! $target_city || ! $target_cat ) {
			wp_die( esc_html__( 'Invalid term selection.', 'axxanoid-directory' ) );
		}

		$target_state = get_term( $target_city->parent, 'directory_location' );
		$state_name   = ! is_wp_error( $target_state ) ? $target_state->name : '';
		$state_slug   = ! is_wp_error( $target_state ) ? $target_state->slug : '';

		// Get or Create State Page
		$state_query = new WP_Query( array(
			'post_type'      => 'axx_dir_page',
			'name'           => $state_slug,
			'post_parent'    => 0,
			'posts_per_page' => 1,
			'post_status'    => 'publish'
		) );

		if ( ! $state_query->have_posts() ) {
			$state_page_id = wp_insert_post( array(
				'post_type'   => 'axx_dir_page',
				'post_title'  => "Directory: " . $state_name,
				'post_name'   => $state_slug,
				'post_status' => 'publish',
				'post_author' => 1
			) );
			wp_set_object_terms( $state_page_id, $target_state->term_id, 'directory_location' );
		} else {
			$state_page_id = $state_query->posts[0]->ID;
		}

		// Fetch shops for this combo
		$args = array(
			'post_type'      => 'axx_dir_listing',
			'post_status'    => 'publish',
			'posts_per_page' => 10,
			'tax_query'      => array(
				'relation' => 'AND',
				array( 'taxonomy' => 'directory_location', 'field' => 'term_id', 'terms' => $loc_id ),
				array( 'taxonomy' => 'directory_category', 'field' => 'term_id', 'terms' => $cat_id )
			),
			'orderby'  => 'meta_value_num',
			'meta_key' => 'google_rating',
			'order'    => 'DESC'
		);
		$query = new WP_Query( $args );
		
		$shop_names = array();
		foreach( $query->posts as $p ) {
			$shop_names[] = $p->post_title;
		}

		$post_name  = "best-{$target_cat->slug}-in-{$target_city->slug}";
		$post_title = "Community Poll: The Best {$target_cat->name} in {$target_city->name}, {$state_name}";
		
		$post_content = "We are updating the official Average Stoner directory for {$target_city->name}, and we need the community's vote. Which of these {$target_cat->name} spots actually has the best selection and vibe?\n\n";
		foreach ( $shop_names as $shop_name ) {
			$post_content .= "🔥 {$shop_name}\n";
		}
		$post_content .= "\nDrop your vote in the comments below, or shout out a spot we missed so we can get them added to the directory! 👇";

		// Publish Child Page
		$post_id = wp_insert_post( array(
			'post_type'    => 'axx_dir_page',
			'post_parent'  => $state_page_id,
			'post_title'   => $post_title,
			'post_name'    => $post_name,
			'post_content' => $post_content,
			'post_status'  => 'publish',
			'post_author'  => 1
		) );

		wp_set_object_terms( $post_id, $target_city->term_id, 'directory_location' );
		wp_set_object_terms( $post_id, $target_cat->term_id, 'directory_category' );

		$redirect_url = add_query_arg( array( 'tab' => 'pages', 'message' => 'page_generated' ), admin_url( 'admin.php?page=' . self::PAGE_SLUG ) );
		wp_safe_redirect( $redirect_url );
		exit;
	}

	/**
	 * Renders the main admin page for managing Directory Listing.
	 */
	public function render_admin_page() {
		$admin_tabs = array( 'listings', 'settings', 'category', 'locations', 'pages', 'tickets' );
		$active_tab = isset( $_GET['tab'] ) && in_array( $_GET['tab'], $admin_tabs, true ) ? sanitize_key( $_GET['tab'] ) : 'listings';

		if ( isset( $_GET['message'] ) && $_GET['message'] === 'mappings_saved' ) {
			echo '<div class="notice notice-success is-dismissible"><p>Category mappings saved successfully.</p></div>';
		}

		if ( isset( $_GET['settings-updated'] ) && $_GET['settings-updated'] == 'true' ) {
			echo '<div class="notice notice-success is-dismissible"><p>Settings saved successfully.</p></div>';
		}

		if ( isset( $_GET['message'] ) && $_GET['message'] === 'location_added' ) {
			echo '<div class="notice notice-success is-dismissible"><p>Location matrix updated successfully.</p></div>';
		}
		if ( isset( $_GET['message'] ) && $_GET['message'] === 'page_generated' ) {
			echo '<div class="notice notice-success is-dismissible"><p>Best Of Page successfully generated!</p></div>';
		}
		?>
		<style>
			/* Vue App Styles */
			#axx-category-mapping-app { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; max-width: 1000px; }
			.category-list { border: 1px solid #c3c4c7; background-color: #fff; box-shadow: 0 1px 1px rgba(0,0,0,.04); }
			.category-item { border-top: 1px solid #e7e7e7; }
			.category-item:first-child { border-top: none; }
			.category-row { display: flex; align-items: flex-start; padding: 12px; }
			.category-info { flex: 1; }
			.category-name { font-weight: 600; }
			.category-breadcrumb { font-size: 11px; color: #646970; margin-top: 2px; }
			.category-tags { flex: 2; max-width: 600px; }
			.tag-pills-container { display: flex; flex-wrap: wrap; gap: 6px; align-items: center; }
			.tag-pill { display: inline-flex; align-items: center; background-color: #f0f0f1; border: 1px solid #c3c4c7; border-radius: 3px; padding: 4px 8px; font-size: 13px; color: #1d2327; }
			.tag-pill.is-new { background-color: #e0f2e4; border-color: #52ac65; }
			.tag-pill-remove { margin-left: 6px; background: none; border: none; cursor: pointer; padding: 0; font-size: 16px; color: #646970; opacity: 0.7; }
			.tag-pill-remove:hover { opacity: 1; color: #d63638; }
			.tag-input-wrapper { position: relative; flex-grow: 1; min-width: 150px; }
			.tag-input { width: 100%; padding: 5px; border: 1px solid #8c8f94; border-radius: 3px; }
			.search-results { position: absolute; top: 100%; left: 0; right: 0; background: #fff; border: 1px solid #8c8f94; box-shadow: 0 2px 4px rgba(0,0,0,0.1); z-index: 1000; max-height: 200px; overflow-y: auto; list-style: none; padding: 0; margin-top: 2px; }
			.search-result-item { padding: 8px 12px; cursor: pointer; border-bottom: 1px solid #f0f0f1; }
			.search-result-item.is-highlighted, .search-result-item:hover { background-color: #007cba; color: #fff; }
			.sticky-footer { position: sticky; bottom: 0; background: rgba(255,255,255,0.9); padding: 10px; border-top: 1px solid #c3c4c7; text-align: right; }
		</style>
		<div class="wrap">
			<h1><?php esc_html_e( 'Axxanoid Directory Listings', 'axxanoid-directory' ); ?></h1>
			<h2 class="nav-tab-wrapper">
				<a href="?page=<?php echo esc_attr( self::PAGE_SLUG ); ?>&tab=listings" class="nav-tab <?php echo 'listings' === $active_tab ? 'nav-tab-active' : ''; ?>">
					<?php esc_html_e( 'Directory Listings', 'axxanoid-directory' ); ?>
				</a>
				<a href="?page=<?php echo esc_attr( self::PAGE_SLUG ); ?>&tab=tickets" class="nav-tab <?php echo 'tickets' === $active_tab ? 'nav-tab-active' : ''; ?>">
					<?php esc_html_e( 'Update Requests', 'axxanoid-directory' ); ?>
				</a>
				<a href="?page=<?php echo esc_attr( self::PAGE_SLUG ); ?>&tab=category" class="nav-tab <?php echo 'category' === $active_tab ? 'nav-tab-active' : ''; ?>">
					<?php esc_html_e( 'Category Mapping', 'axxanoid-directory' ); ?>
				</a>
				<a href="?page=<?php echo esc_attr( self::PAGE_SLUG ); ?>&tab=locations" class="nav-tab <?php echo 'locations' === $active_tab ? 'nav-tab-active' : ''; ?>">
					<?php esc_html_e( 'Location Management', 'axxanoid-directory' ); ?>
				</a>
				<a href="?page=<?php echo esc_attr( self::PAGE_SLUG ); ?>&tab=pages" class="nav-tab <?php echo 'pages' === $active_tab ? 'nav-tab-active' : ''; ?>">
					<?php esc_html_e( 'Directory Pages', 'axxanoid-directory' ); ?>
				</a>
				<a href="?page=<?php echo esc_attr( self::PAGE_SLUG ); ?>&tab=settings" class="nav-tab <?php echo 'settings' === $active_tab ? 'nav-tab-active' : ''; ?>">
					<?php esc_html_e( 'Settings', 'axxanoid-directory' ); ?>
				</a>
			</h2>
			<?php
			if ( 'listings' === $active_tab ) {
				echo '<h2>' . esc_html__( 'All Directory Listings', 'axxanoid-directory' ) . ' <a href="' . esc_url( admin_url( 'post-new.php?post_type=axx_dir_listing' ) ) . '" class="page-title-action">' . esc_html__( 'Create New Directory Listings', 'axxanoid-directory' ) . '</a></h2>';
				echo '<p class="description">' . esc_html__( 'Directory listings are custom data sets used to manage and display the Directory.', 'axxanoid-directory' ) . '</p>';

				require_once plugin_dir_path( __FILE__ ) . 'class-axxanoid-directory-listings-list-table.php';
				$list_table = new Axxanoid_Directory_Listings_List_Table();
				$list_table->prepare_items();
				echo '<form method="get">';
					echo '<input type="hidden" name="page" value="'. esc_attr( self::PAGE_SLUG ).'">';
					echo '<input type="hidden" name="tab" value="'. esc_attr( $active_tab ).'">';
					$list_table->display();
				echo '</form>';
			} elseif ( 'settings' === $active_tab ) {
				echo '<form action="' . esc_url( admin_url( 'options.php' ) ) . '" method="post">';
					settings_fields( 'axxanoid_directory_settings' );
					do_settings_sections( 'axxanoid-directory-settings' );
					submit_button();
				echo '</form>';
			} elseif ( 'locations' === $active_tab ) {
				echo '<h2>' . esc_html__( 'Location Management', 'axxanoid-directory' ) . '</h2>';
				echo '<p class="description">Add focus locations for the automated scraper. The table below calculates your actual database coverage across all active categories.</p>';

				// The Input Form
				echo '<div style="background:#fff; padding:20px; border:1px solid #e2e8f0; border-radius:6px; margin-bottom:20px; max-width: 600px; display: flex; align-items: flex-end; gap: 15px;">';
					echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="display:flex; width: 100%; gap: 15px; align-items: flex-end;">';
						wp_nonce_field( 'axx_dir_location_nonce', 'axx_dir_location_nonce' );
						echo '<input type="hidden" name="action" value="axx_dir_add_location">';
						
						echo '<div style="flex:1;">';
							echo '<label for="new_location" style="display:block; font-weight:bold; margin-bottom:5px;">Add Target Location:</label>';
							echo '<input type="text" name="new_location" id="new_location" placeholder="City, State (e.g., Tacoma, WA)" required style="width: 100%;">';
						echo '</div>';
						
						submit_button( 'Add Location', 'primary', 'submit', false, array('style' => 'margin:0;') );
					echo '</form>';
				echo '</div>';

				// The Matrix Table
				require_once plugin_dir_path( __FILE__ ) . 'class-axxanoid-directory-locations-list-table.php';
				$list_table = new Axxanoid_Directory_Locations_List_Table();
				$list_table->prepare_items();
				
				echo '<form method="get">';
					echo '<input type="hidden" name="page" value="'. esc_attr( self::PAGE_SLUG ).'">';
					echo '<input type="hidden" name="tab" value="'. esc_attr( $active_tab ).'">';
					$list_table->display();
				echo '</form>';
			} elseif ( 'category' === $active_tab ) { 
				?>
				<h2>Category to Tag Mapping</h2>
				<p>Map Google Places 'types' (Tags) to your official Directory Categories. Incoming API feeds will automatically assign categories based on these rules.</p>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<?php wp_nonce_field( self::MAPPING_NONCE, 'axx_dir_mapping_nonce' ); ?>
					<input type="hidden" name="action" value="axx_dir_save_mappings">
					<div id="axx-category-mapping-app">
						<div v-for="category in flatCategories" :key="category.id" style="display: none;">
							<input v-for="tag in category.mappedTags" type="hidden" :name="'axx_dir_mappings[' + category.id + '][]'" :value="tag.text">
						</div>

						<div v-if="categories.length > 0" class="category-list">
							<category-item v-for="category in categories" :key="category.id" :category="category" :level="0" @remove-tag="removeTag" @add-tag="addTag"></category-item>
						</div>
						<div v-else><p>No product categories found to map. Please create some Directory Categories first.</p></div>

						<div class="sticky-footer">
							<?php submit_button( 'Save Mappings', 'primary', 'save_mappings_button', false ); ?>
						</div>
					</div>
				</form>

				<script type="text/x-template" id="category-item-template">
					<div class="category-item" :style="{ 'padding-left': (level * 20) + 'px' }">
						<div class="category-row">
							<div class="category-info">
								<div v-if="category.breadcrumb" class="category-breadcrumb">{{ category.breadcrumb }} ›</div>
								<div class="category-name">{{ category.name }}</div>
							</div>
							<div class="category-tags">
								<div class="tag-pills-container">
									<span v-for="tag in category.mappedTags" :key="tag.text" class="tag-pill" :class="{ 'is-new': tag.isNew }">
										{{ tag.text }}
										<button type="button" class="tag-pill-remove" @click="$emit('remove-tag', { category, tag })" title="Remove tag">&times;</button>
									</span>
									<tag-input @add-tag="(newTag) => $emit('add-tag', { category, tag: newTag })"></tag-input>
								</div>
							</div>
						</div>
						<div v-if="category.children.length > 0" class="children-container">
							<category-item v-for="child in category.children" :key="child.id" :category="child" :level="level + 1" @remove-tag="(payload) => $emit('remove-tag', payload)" @add-tag="(payload) => $emit('add-tag', payload)"></category-item>
						</div>
					</div>
				</script>

				<script type="text/x-template" id="tag-input-template">
					<div class="tag-input-wrapper">
						<input type="text" class="tag-input" placeholder="Type Google Type (e.g. smoke_shop)..." v-model="searchTerm" @input="onInput" @keydown.down.prevent="onArrowDown" @keydown.up.prevent="onArrowUp" @keydown.enter.prevent="onEnter" @focus="showResults = true" @blur="onBlur">
						<ul v-if="showResults && (searchTerm.length > 0 || searchResults.length > 0)" class="search-results">
							<li v-if="isLoading" class="search-result-item">Searching...</li>
							<li v-for="(result, index) in searchResults" :key="result.id" class="search-result-item" :class="{ 'is-highlighted': index === highlightedIndex }" @mousedown.prevent="selectTag(result.text)">{{ result.text }}</li>
							<li v-if="!isLoading && canCreateTag" class="search-result-item" :class="{ 'is-highlighted': highlightedIndex === searchResults.length }" @mousedown.prevent="selectTag(searchTerm)">Add raw tag: "<strong>{{ searchTerm }}</strong>"</li>
						</ul>
					</div>
				</script>
				
				<script>
					document.addEventListener('DOMContentLoaded', function() {
						if (typeof Vue !== 'undefined' && document.getElementById('axx-category-mapping-app')) {
							const TagInput = {
								template: '#tag-input-template',
								emits: ['add-tag'],
								setup(props, { emit }) {
									const ajaxUrl = Vue.inject('ajaxUrl');
									const nonce = Vue.inject('nonce');
									const searchTerm = Vue.ref('');
									const searchResults = Vue.ref([]);
									const showResults = Vue.ref(false);
									const highlightedIndex = Vue.ref(-1);
									const isLoading = Vue.ref(false);
									let debounceTimer = null;

									const canCreateTag = Vue.computed(() => {
										const term = searchTerm.value.trim();
										return term.length > 0 && !searchResults.value.some(r => r.text.toLowerCase() === term.toLowerCase());
									});

									function onInput() {
										clearTimeout(debounceTimer);
										highlightedIndex.value = -1;
										if (searchTerm.value.length === 0) { searchResults.value = []; return; }
										isLoading.value = true;
										debounceTimer = setTimeout(searchTags, 300);
									}

									async function searchTags() {
										const url = new URL(ajaxUrl);
										url.searchParams.append('action', 'axx_dir_search_tags');
										url.searchParams.append('security', nonce);
										url.searchParams.append('term', searchTerm.value);
										try {
											const response = await fetch(url);
											const data = await response.json();
											if (data.results) searchResults.value = data.results;
										} catch (error) { console.error(error); } finally { isLoading.value = false; }
									}

									function selectTag(tag) {
										if (tag && tag.trim().length > 0) emit('add-tag', tag.trim());
										searchTerm.value = ''; searchResults.value = []; showResults.value = false;
									}
									function onArrowDown() { if (highlightedIndex.value < searchResults.value.length + (canCreateTag.value ? 1 : 0) - 1) highlightedIndex.value++; }
									function onArrowUp() { if (highlightedIndex.value > 0) highlightedIndex.value--; }
									function onEnter() {
										if (highlightedIndex.value > -1) {
											if (highlightedIndex.value < searchResults.value.length) selectTag(searchResults.value[highlightedIndex.value].text);
											else selectTag(searchTerm.value);
										} else selectTag(searchTerm.value);
									}
									function onBlur() { setTimeout(() => { showResults.value = false; }, 200); }
									return { searchTerm, searchResults, showResults, highlightedIndex, isLoading, canCreateTag, onInput, onArrowDown, onArrowUp, onEnter, onBlur, selectTag };
								}
							};

							const CategoryItem = { template: '#category-item-template', props: ['category', 'level'], emits: ['remove-tag', 'add-tag'], name: 'category-item', components: { 'tag-input': TagInput } };

							const app = Vue.createApp({
								setup() {
									function transformCategories(categories) {
										return categories.map(cat => {
											const transformedCat = { ...cat };
											transformedCat.mappedTags = (cat.mappedTags || []).map(tag => ({ text: tag, isNew: false }));
											if (cat.children && cat.children.length > 0) transformedCat.children = transformCategories(cat.children);
											return transformedCat;
										});
									}
									const categories = Vue.ref(transformCategories(window.axxDirMappingData.categories || []));
									const flatCategories = Vue.computed(() => {
										const flattened = [];
										const flatten = (cats) => {
											for (const category of cats) { flattened.push(category); if (category.children) flatten(category.children); }
										};
										flatten(categories.value);
										return flattened;
									});

									function removeTag(payload) {
										const index = payload.category.mappedTags.findIndex(t => t.text === payload.tag.text);
										if (index > -1) payload.category.mappedTags.splice(index, 1);
									}
									function addTag(payload) {
										const tagTrimmed = payload.tag.trim();
										if (tagTrimmed.length > 0 && !payload.category.mappedTags.some(t => t.text === tagTrimmed)) {
											payload.category.mappedTags.push({ text: tagTrimmed, isNew: true });
										}
									}
									return { categories, flatCategories, removeTag, addTag };
								}
							});

							app.provide('ajaxUrl', window.axxDirMappingData.ajaxUrl);
							app.provide('nonce', window.axxDirMappingData.searchNonce);
							app.component('category-item', CategoryItem);
							app.mount('#axx-category-mapping-app');
						}
					});
				</script> <?php 
			} elseif ( 'pages' === $active_tab ) {
				echo '<h2>' . esc_html__( 'All Directory Pages', 'axxanoid-directory' ) . ' <a href="' . esc_url( admin_url( 'post-new.php?post_type=axx_dir_page' ) ) . '" class="page-title-action">' . esc_html__( 'Create New Directory Page', 'axxanoid-directory' ) . '</a></h2>';
				echo '<p class="description">' . esc_html__( 'Directory pages are a "best of" grouping of directory listings. Directory pages are generated based on selected location (city / state) and category. Directory pages use a full template therefre, the content is not etiable directly.', 'axxanoid-directory' ) . '</p>';

				// Build 'Add New' dropdowns
				$all_locs = get_terms( array( 'taxonomy' => 'directory_location', 'hide_empty' => false ) );
				$all_cats = get_terms( array( 'taxonomy' => 'directory_category', 'hide_empty' => false ) );

				$states = array();
				$state_city_map = array();

				if ( ! is_wp_error( $all_locs ) ) {
					// Grab all the states
					foreach ( $all_locs as $loc ) {
						if ( $loc->parent == 0 ) {
							$states[] = $loc;
							if ( ! isset( $state_city_map[ $loc->term_id ] ) ) {
								$state_city_map[ $loc->term_id ] = array();
							}
						}
					}
					// Assign cities to their parent state
					foreach ( $all_locs as $loc ) {
						if ( $loc->parent > 0 ) {
							$state_city_map[ $loc->parent ][] = array(
								'id'   => $loc->term_id,
								'name' => $loc->name
							);
						}
					}
				}

				// The Generator Form
				echo '<div style="background:#fff; padding:20px; border:1px solid #e2e8f0; border-radius:6px; margin-bottom:20px; max-width: 900px; display: flex; align-items: flex-end; gap: 15px;">';
					echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="display:flex; width: 100%; gap: 15px; align-items: flex-end; flex-wrap: wrap;">';
						wp_nonce_field( 'axx_dir_gen_page', 'axx_dir_gen_nonce' );
						echo '<input type="hidden" name="action" value="axx_dir_gen_page">';
						
						echo '<div style="flex:1; min-width: 200px;">';
							echo '<label style="display:block; font-weight:bold; margin-bottom:5px;">Target State:</label>';
							echo '<select id="gen_state" required style="width: 100%;">';
								echo '<option value="">Select a State...</option>';
								foreach ( $states as $s ) { echo '<option value="' . esc_attr( $s->term_id ) . '">' . esc_html( $s->name ) . '</option>'; }
							echo '</select>';
						echo '</div>';

						echo '<div style="flex:1; min-width: 200px;">';
							echo '<label style="display:block; font-weight:bold; margin-bottom:5px;">Target City:</label>';
							echo '<select name="gen_location" id="gen_city" required disabled style="width: 100%;">';
								echo '<option value="">Select State First...</option>';
							echo '</select>';
						echo '</div>';

						echo '<div style="flex:1; min-width: 200px;">';
							echo '<label style="display:block; font-weight:bold; margin-bottom:5px;">Target Category:</label>';
							echo '<select name="gen_category" required style="width: 100%;">';
								echo '<option value="">Select a Category...</option>';
								foreach ( $all_cats as $cat ) { echo '<option value="' . esc_attr( $cat->term_id ) . '">' . esc_html( $cat->name ) . '</option>'; }
							echo '</select>';
						echo '</div>';
						
						submit_button( 'Generate Page', 'primary', 'submit', false, array('style' => 'margin:0; flex-shrink:0;') );
					echo '</form>';
				echo '</div>';

				// The JS to handle the dropdown cascade
				echo '<script>
					document.addEventListener("DOMContentLoaded", function() {
						var stateMap = ' . wp_json_encode( $state_city_map ) . ';
						var stateSelect = document.getElementById("gen_state");
						var citySelect = document.getElementById("gen_city");
						
						if(stateSelect && citySelect) {
							stateSelect.addEventListener("change", function() {
								var stateId = this.value;
								citySelect.innerHTML = "";
								
								if(stateId && stateMap[stateId]) {
									citySelect.innerHTML = \'<option value="">Select a City...</option>\';
									var cities = stateMap[stateId];
									
									// Sort alphabetically
									cities.sort(function(a, b) { return a.name.localeCompare(b.name); });
									
									cities.forEach(function(city) {
										var opt = document.createElement("option");
										opt.value = city.id;
										opt.textContent = city.name;
										citySelect.appendChild(opt);
									});
									citySelect.disabled = false;
								} else {
									citySelect.innerHTML = \'<option value="">Select State First...</option>\';
									citySelect.disabled = true;
								}
							});
						}
					});
				</script>';

				require_once plugin_dir_path( __FILE__ ) . 'class-axxanoid-directory-pages-list-table.php';
				$list_table = new Axxanoid_Directory_Pages_List_Table();
				$list_table->prepare_items();
				echo '<form method="get">';
					echo '<input type="hidden" name="page" value="'. esc_attr( self::PAGE_SLUG ).'">';
					echo '<input type="hidden" name="tab" value="'. esc_attr( $active_tab ).'">';
					$list_table->display();
				echo '</form>';

			} elseif ( 'tickets' === $active_tab ) {
				echo '<h2>' . esc_html__( 'Concierge Update Requests', 'axxanoid-directory' ) . '</h2>';
				echo '<p class="description">' . esc_html__( 'Priority modification requests submitted securely by active premium members via their listing profiles.', 'axxanoid-directory' ) . '</p>';

				require_once plugin_dir_path( __FILE__ ) . 'class-axxanoid-directory-tickets-list-table.php';
				$list_table = new Axxanoid_Directory_Tickets_List_Table();
				$list_table->prepare_items();
				echo '<form method="get">';
					echo '<input type="hidden" name="page" value="'. esc_attr( self::PAGE_SLUG ).'">';
					echo '<input type="hidden" name="tab" value="'. esc_attr( $active_tab ).'">';
					$list_table->display();
				echo '</form>';
			}?>
		</div>
		<?php
	}
}