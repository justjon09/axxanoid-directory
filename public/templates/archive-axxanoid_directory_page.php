<?php
/**
 * The template for displaying the Directory Page Archive (State Hubs).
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
				<span class="axx-dir-subtitle">State Hubs</span>
			</div>
			<div class="axx-dir-actions">
				<a href="<?php echo esc_url( home_url( '/' . $base_slug . '/' ) ); ?>" class="axx-dir-btn-secondary">Back to Directory</a>
			</div>
		</header>

		<main id="primary" class="site-main" style="max-width: 1200px; margin: 40px auto; padding: 0 20px;">
			<header style="text-align: center; margin-bottom: 50px;">
				<h1 style="font-size: 2.5rem; color: #0f172a; margin-bottom: 15px;">The Average Stoner Local Directory</h1>
				<p style="color: #64748b; font-size: 1.1rem; max-width: 600px; margin: 0 auto;">Select your state to explore local smoke shops, dispensaries, and gear reviews vetted by our community.</p>
			</header>

			<div class="axx-dir-grid">
				<?php
				$args = array(
					'post_type'      => 'axx_dir_page',
					'post_parent'    => 0, // Only parent states
					'post_status'    => 'publish',
					'posts_per_page' => -1,
					'orderby'        => 'title',
					'order'          => 'ASC'
				);
				$query = new WP_Query( $args );

				if ( $query->have_posts() ) :
					while ( $query->have_posts() ) : $query->the_post(); ?>
						<a href="<?php the_permalink(); ?>" style="display: flex; align-items: center; justify-content: center; height: 120px; background: #0f172a; color: #fff; border-radius: 8px; text-decoration: none; font-size: 1.5rem; font-weight: bold; transition: transform 0.2s, background 0.2s;">
							<?php echo esc_html( str_replace( 'Directory: ', '', get_the_title() ) ); ?>
						</a>
					<?php endwhile;
					wp_reset_postdata();
				else :
					echo '<p style="grid-column: 1 / -1; text-align: center; color: #64748b;">The directory is currently expanding. Check back soon for new locations.</p>';
				endif;
				?>
			</div>
		</main>
		<?php wp_footer(); ?>
	</body>
</html>