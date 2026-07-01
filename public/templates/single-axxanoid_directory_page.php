<?php
/**
 * The template for displaying a Single Directory Page (State Hubs or City Polls).
 *
 * @package Axxanoid_Directory
 */

$options = get_option('axxanoid_directory_settings', array());
$base_slug = $options['directory_base_slug'] ?? 'directory';
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
	<head>
		<meta charset="<?php bloginfo( 'charset' ); ?>">
		<meta name="viewport" content="width=device-width, initial-scale=1">
		<?php wp_head(); ?>
	</head>
	<body <?php body_class(); ?>>
		<?php wp_body_open(); ?>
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
				<a href="<?php echo esc_url( home_url( '/' . $base_slug . '/hubs/' ) ); ?>" class="axx-dir-btn-secondary">View All States</a>
			</div>
		</header>
		<main id="primary" class="site-main" style="max-width: 1200px; margin: 40px auto; padding: 0 20px;">
			
			<?php 
			// CRITICAL FIX: The WP Loop guarantees data is loaded before we query it
			while ( have_posts() ) : the_post(); 
				
				// Safely check if this is a Parent (State) or Child (Poll)
				$is_state_hub = ( wp_get_post_parent_id( get_the_ID() ) == 0 );
			?>
			
			<header class="axx-dir-header" style="text-align: center; margin-bottom: 50px;">
				<h1 style="font-size: 2.5rem; color: #0f172a; margin-bottom: 15px;"><?php the_title(); ?></h1>
				<p style="color: #64748b; font-size: 1.1rem;">Explore the top-rated local spots chosen by the Average Stoner community.</p>
			</header>

			<?php if ( $is_state_hub ) : ?>
				<div class="axx-dir-state-content" style="font-size: 1.1rem; line-height: 1.6; color: #334155; margin-bottom: 40px;">
					<?php the_content(); ?>
				</div>

				<h3 style="border-bottom: 2px solid #e2e8f0; padding-bottom: 10px; margin-bottom: 30px;">Local Community Polls</h3>
				<div class="axx-dir-grid" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 20px;">
					<?php
					// Query all child polls of this State Hub
					$child_args = array(
						'post_type'      => 'axx_dir_page',
						'post_parent'    => get_the_ID(),
						'post_status'    => 'publish',
						'posts_per_page' => -1,
					);
					$child_query = new WP_Query( $child_args );

					if ( $child_query->have_posts() ) :
						while ( $child_query->have_posts() ) : $child_query->the_post(); ?>
							<a href="<?php the_permalink(); ?>" style="display: block; background: #fff; border: 1px solid #cbd5e1; padding: 20px; border-radius: 8px; text-decoration: none; color: inherit; transition: transform 0.2s, box-shadow 0.2s; box-shadow: 0 1px 3px rgba(0,0,0,0.1);">
								<h4 style="margin: 0 0 10px 0; color: #0f172a; font-size: 1.2rem;"><?php the_title(); ?></h4>
								<span style="color: #3b82f6; font-weight: bold; font-size: 0.9rem;">View Rankings & Vote &rarr;</span>
							</a>
						<?php endwhile;
						wp_reset_postdata();
					else :
						echo '<p>Check back soon! We are actively compiling data for local spots in this state.</p>';
					endif;
					?>
				</div>
			<?php else : 
				// Grab the taxonomies attached to this page to build the dynamic query
				$locations  = wp_get_post_terms( get_the_ID(), 'directory_location', array( 'fields' => 'ids' ) );
				$categories = wp_get_post_terms( get_the_ID(), 'directory_category', array( 'fields' => 'ids' ) );

				// Only render if we successfully grabbed both required targets
				if ( ! empty( $locations ) && ! empty( $categories ) ) {
					
					// Re-use your exact archive loop engine to pull the cards and the voting mechanisms!
					$args = array(
						'post_type'      => 'axx_dir_listing',
						'post_status'    => 'publish',
						'posts_per_page' => -1, // Show them all for the poll
						'tax_query'      => array(
							'relation' => 'AND',
							array(
								'taxonomy' => 'directory_location',
								'field'    => 'term_id',
								'terms'    => $locations,
							),
							array(
								'taxonomy' => 'directory_category',
								'field'    => 'term_id',
								'terms'    => $categories,
							)
						),
						'meta_query' => array(
							'relation' => 'OR',
							'as_rating_clause' => array(
								'key'     => 'as_rating_total',
								'type'    => 'NUMERIC',
								'compare' => 'EXISTS',
							),
							'g_rating_clause' => array(
								'key'     => 'google_rating',
								'type'    => 'NUMERIC',
								'compare' => 'EXISTS',
							)
						),
						'orderby' => array(
							'as_rating_clause' => 'DESC', // Highest rating first
							'g_rating_clause' => 'DESC', // Highest rating first
						),
					);

					$query = new WP_Query( $args );

					if ( $query->have_posts() ) {
						echo '<div class="axx-dir-grid" id="axx-directory-results">';
						// Include your existing partial. It relies on $query being set.
						include AXX_DIR_PLUGIN_DIR . 'public/templates/template-parts/loop-cards.php';
						echo '</div>';
					} else {
						echo '<p>No listings currently active for this poll.</p>';
					}
				} else {
					echo '<p>Error loading poll data. Missing location or category assignments.</p>';
				}
			endif; 
			?>
			
			<?php endwhile; ?>
		</main>
		
		<?php wp_footer(); // Added missing footer hook for analytics ?>
	</body>
</html>