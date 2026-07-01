<?php
/**
 * The template for displaying the Directory Archive.
 *
 * This "Canvas" template bypasses the theme to provide a clean, standalone 
 * B2B interface while maintaining full WordPress SEO and tracking compatibility.
 */

$options = get_option('axxanoid_directory_settings', array());
$base_slug = $options['directory_base_slug'] ?? 'directory';

// The Initial Query (Premium sorted first)
$args = array(
	'post_type'      => 'axx_dir_listing',
	'post_status'    => 'publish',
	'posts_per_page' => 50,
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
// Build Taxonomy Query if filters are passed
$tax_query = array();
if ( ! empty( $_GET['location'] ) ) {
	$tax_query[] = array( 'taxonomy' => 'directory_location', 'field' => 'slug', 'terms' => $_GET['location'] );
}
if ( ! empty( $_GET['category'] )) {
	$tax_query[] = array( 'taxonomy' => 'directory_category', 'field' => 'slug', 'terms' => $_GET['category'] );
}
if ( ! empty( $tax_query ) ) {
	$tax_query['relation'] = 'AND';
	$args['tax_query']     = $tax_query;
}
$query = new WP_Query( $args );
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
	<head>
		<meta charset="<?php bloginfo( 'charset' ); ?>">
		<meta name="viewport" content="width=device-width, initial-scale=1">
		<link rel="profile" href="https://gmpg.org/xfn/11">

		<?php wp_head(); // CRITICAL: Standard WP hook for post-body injection ?>
	</head>

	<body <?php body_class(); ?>>
		<?php wp_body_open(); // CRITICAL: Standard WP hook for post-body injection ?>
		<header class="axx-directory-nav-wrapper">
			<div class="axx-dir-branding">
				<h2>
					<a href="<?php echo esc_url( home_url( '/' . $base_slug . '/' ) ); ?>">
						Average Stoner <span class="highlight">Directory</span>
					</a>
				</h2>
				<span class="axx-dir-subtitle">Verified Session Supporters</span>
			</div>
			<div class="axx-dir-actions">
				<a href="#submit" class="axx-dir-btn axx-dir-add-toggle">Submit a Business</a>
			</div>
		</header>

		<main id="primary" class="site-main">
			<?php
				// TO-DO -- these filters seem to reset and/or reset raher than stack (category in location)

				// Build the State -> City JSON Map
				$locations = get_terms( array( 'taxonomy' => 'directory_location', 'hide_empty' => true ) );
				$states = array();
				$state_city_map = array();

				foreach ( $locations as $loc ) {
					if ( $loc->parent == 0 ) {
						$states[] = $loc;
						if ( ! isset( $state_city_map[ $loc->slug ] ) ) {
							$state_city_map[ $loc->slug ] = array();
						}
					}
				}

				foreach ( $locations as $loc ) {
					if ( $loc->parent != 0 ) {
						$parent = get_term( $loc->parent, 'directory_location' );
						if ( ! is_wp_error( $parent ) && $parent ) {
							$state_city_map[ $parent->slug ][] = array(
								'slug' => $loc->slug,
								'name' => $loc->name
							);
						}
					}
				}
			?>
			<script>
				var axxLocationMap = <?php echo json_encode( $state_city_map ); ?>;
			</script>
			<div class="axx-dir-filters-wrapper">
				<div class="axx-filter-group">
					<label>Search Business</label>
					<input type="text" id="axx-search-input" placeholder="Name or keyword...">
				</div>

				<div class="axx-filter-group">
					<label>State</label>
					<select id="axx-state-filter">
						<option value="">All States</option>
						<?php foreach ( $states as $state ) {
							echo '<option value="' . esc_attr( $state->slug ) . '">' . esc_html( $state->name ) . '</option>';
						} ?>
					</select>
				</div>

				<div class="axx-filter-group">
					<label>City</label>
					<select id="axx-city-filter" disabled>
						<option value="">Select State First...</option>
					</select>
				</div>

				<div class="axx-filter-group">
					<label>Category</label>
					<select id="axx-category-filter">
						<option value="">All Categories</option>
						<?php foreach ( get_terms( array( 'taxonomy' => 'directory_category', 'hide_empty' => true ) ) as $cat ) {
							echo '<option value="' . esc_attr( $cat->slug ) . '">' . esc_html( $cat->name ) . '</option>';
						} ?>
					</select>
				</div>
			</div>

			<?php 
			// Bring in the form
			include AXX_DIR_PLUGIN_DIR . 'public/templates/template-parts/directory-submit.php'; 
			?>

			<div class="axx-dir-grid" id="axx-directory-results">
				<?php 
				// Bring in the cards partial. $query is already defined above this.
				include AXX_DIR_PLUGIN_DIR . 'public/templates/template-parts/loop-cards.php'; 
				?>
			</div>
			<!-- The Load More Button -->
			<div id="axx-load-more-wrapper" style="text-align: center; margin: 40px auto; <?php echo ( $query->max_num_pages > 1 ) ? '' : 'display:none;'; ?>">
				<button id="axx-load-more" class="axx-dir-btn-secondary" style="padding: 12px 30px; font-size: 1.1rem; cursor: pointer;">Load More Listings</button>
			</div>

		</main>
		<?php wp_footer(); // CRITICAL: Loads footer scripts and closing tracking codes ?>
	</body>
</html>