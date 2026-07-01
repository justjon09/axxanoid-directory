<?php
/**
 * The template for displaying a Single Directory Listing (The Ego Trap).
 *
 * @package Axxanoid_Directory
 */

$options = get_option('axxanoid_directory_settings', array());
$base_slug = $options['directory_base_slug'] ?? 'directory';
include AXX_DIR_PLUGIN_DIR . 'public/assets/svgs.php';

?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
	<head>
		<meta charset="<?php bloginfo( 'charset' ); ?>">
		<meta name="viewport" content="width=device-width, initial-scale=1">
		<link rel="profile" href="https://gmpg.org/xfn/11">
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
				<a href="<?php echo esc_url( home_url( '/' . $base_slug . '/' ) ); ?>" class="axx-dir-btn-secondary">Back to Directory</a>
			</div>
		</header>

		<main id="primary" class="site-main" style="max-width: 1000px; margin: 40px auto; padding: 0 15px;">
			<?php
			while ( have_posts() ) : the_post();
				$post_id = get_the_ID();
				$status  = get_post_meta( $post_id, 'listing_status', true );
				$g_rating  = get_post_meta( $post_id, 'google_rating', true );
				$address = get_post_meta( $post_id, 'street_address', true );
				$website = get_post_meta( $post_id, 'website_url', true );
				$phone   = get_post_meta( $post_id, 'phone_number', true );
				$image   = get_post_meta( $post_id, 'google_image_url', true );

				// FALLBACK: Check Primary Category for a Default Image
				if ( empty( $image ) ) {
					$cats = get_the_terms( get_the_ID(), 'directory_category' );
					if ( $cats && ! is_wp_error( $cats ) ) {
						// Use the first assigned category's fallback image
						$image = get_term_meta( $cats[0]->term_id, 'default_image_url', true );
					}
				}

				// The ranting Math
				include AXX_DIR_PLUGIN_DIR . 'public/templates/template-parts/rating-math.php';
				$is_premium = ( 'Premium' === $status );
				if ( ! $is_premium ) {
					// The claim banner
					include AXX_DIR_PLUGIN_DIR . 'public/templates/template-parts/claim-banner.php';
				}
				?>
				
				<article id="post-<?php the_ID(); ?>" <?php post_class( 'axx-dir-single-article' ); ?>>		
					<?php if ( $image ) : ?>
						<div class="axx-dir-single-hero" style="background-image: url('<?php echo esc_url( $image ); ?>');"></div>
					<?php endif; ?>			
					<div class="axx-dir-single-layout">
						<div class="axx-dir-single-header">
							<?php if ( $is_premium ) : ?>
								<span style="display: inline-block; background: #f59e0b; color: #fff; padding: 4px 12px; border-radius: 20px; font-size: 0.8rem; font-weight: bold; margin-bottom: 15px; letter-spacing: 1px;">THE CONNECT</span>
								<button id="axx-open-update-modal" style="display: inline-block; background: none; border: none; font-size: 0.8rem; color: #64748b; margin-left: 10px; text-decoration: underline; cursor: pointer; padding: 0;">Request Profile Update</button>
							<?php endif; ?>
											
							<h1><?php the_title(); ?></h1>
							
							<?php if ( $address ) : $map_url = 'https://www.google.com/maps/search/?api=1&query=' . urlencode( $address ); ?>
								<div class="axx-dir-address axx-flex-center">
									<?php echo $svg_pin; ?> 
									<a href="<?php echo esc_url( $map_url ); ?>" target="_blank" rel="noopener noreferrer">
										<?php echo esc_html( $address ); ?>
									</a>
								</div>
							<?php endif; ?>

							<?php if ( $phone ) : ?>
								<div class="axx-dir-website axx-flex-center" style="margin-bottom: 10px; color: #475569;">
									<?php echo $svg_phone; ?> 
									<a href="tel:<?php echo esc_attr( preg_replace('/[^0-9+]/', '', $phone) ); ?>">
										<?php echo esc_html( $phone ); ?>
									</a>
								</div>
							<?php endif; ?>

							<?php if ( $website ) : ?>
								<div class="axx-dir-website axx-flex-center">
									<?php echo $svg_link; ?> 
									<a href="<?php echo esc_url( $website ); ?>" target="_blank" rel="noopener noreferrer">
										Visit Website
									</a>
								</div>
							<?php endif; ?>
						</div>

						<div class="axx-dir-single-ratings">
							<h3>Community Reputation</h3>
							
							<?php if ( $g_rating ) : ?>
								<div class="axx-dir-rating-row google">
									<span class="label">Google says:</span> 
									<span class="score">
										<?php echo esc_html( number_format( (float) $g_rating, 1 ) ); ?> <?php echo $svg_star; ?>
									</span>
								</div>
							<?php endif; ?>
							
							<?php if ( $as_rating ) : ?>
								<div class="axx-dir-rating-row stoner">
									<span class="label">Average Stoners say:</span> 
									<span class="score">
										<?php echo esc_html( number_format( (float) $as_rating, 1 ) ); ?> <?php echo $svg_leaf; ?>
									</span>
								</div>
							<?php endif; ?>

							<div class="axx-dir-rating-prompt" style="text-align: center; border-top: 1px dashed #cbd5e1;">
								<span style="font-weight: bold; margin-bottom: 8px;">Your thoughts?</span>
								<div class="axx-rate-action" data-post-id="<?php echo esc_attr($post_id); ?>">
									<?php echo str_repeat($svg_leaf, 5); ?>
								</div>
							</div>
						</div>
					</div>
					<div class="axx-dir-single-content">
						<h2>About <?php the_title(); ?></h2>
						<?php // Output the AI-generated description from the Python scraper
						the_content(); 
						?>
					</div>
					<?php if ( $is_premium ) : ?>
						<div id="axx-update-modal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); z-index:9999; align-items:center; justify-content:center;">
							<div style="background:#fff; padding:30px; border-radius:8px; max-width:500px; width:90%; position:relative;">
								<button id="axx-close-update-modal" style="position:absolute; top:15px; right:15px; background:none; border:none; font-size:1.2rem; cursor:pointer;">&times;</button>
								<h3 style="margin-top:0;">Concierge Profile Update</h3>
								<p style="font-size:0.9rem; color:#64748b;">Enter the authorized email address associated with your subscription to submit priority changes.</p>
								
								<form id="axx-profile-update-form">
									<input type="hidden" id="axx_update_post_id" value="<?php the_ID(); ?>" />
									<div id="axx-update-msg" style="display:none; padding:10px; margin-bottom:15px; border-radius:4px; font-size:0.9rem;"></div>
									<div style="margin-bottom:15px;">
										<label style="display:block; font-weight:bold; margin-bottom:5px;">Authorized Email *</label>
										<input type="email" id="axx_update_email" required style="width:100%; padding:8px; border:1px solid #cbd5e1; border-radius:4px;">
									</div>
									<div style="margin-bottom:15px;">
										<label style="display:block; font-weight:bold; margin-bottom:5px;">Requested Changes *</label>
										<textarea id="axx_update_changes" rows="4" required placeholder="Add my website..." style="width:100%; padding:8px; border:1px solid #cbd5e1; border-radius:4px;"></textarea>
									</div>
									<div style="margin-bottom:20px;">
										<label style="display:block; font-weight:bold; margin-bottom:5px;">New Image Link (Optional)</label>
										<input type="url" id="axx_update_image" placeholder="Google Drive, Dropbox, or Imgur link" style="width:100%; padding:8px; border:1px solid #cbd5e1; border-radius:4px;">
									</div>
									<button type="submit" class="axx-dir-btn" style="width:100%;">Submit Priority Request</button>
								</form>
							</div>
						</div>
					<?php endif; ?>
				</article>
				<div class="axx-dir-ecosystem-links" style="display: flex; gap: 20px; margin-top: 50px; padding-top: 40px; border-top: 2px solid #e2e8f0; flex-wrap: wrap;">
					
					<div style="flex: 1; min-width: 250px; background: #0f172a; color: #f8fafc; padding: 30px; border-radius: 8px; text-align: center; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1);">
						<h3 style="color: #fff; margin-top: 0; font-size: 1.5rem;">Upgrading your setup?</h3>
						<p style="font-size: 0.95rem; color: #94a3b8; margin-bottom: 25px;">Read our brutally honest reviews of the latest glass, vapes, and gear before you buy.</p>
						<a href="<?php echo esc_url( home_url( '/gear-review/' ) ); ?>" class="axx-dir-btn" style="background: #3b82f6; border: none; width: 100%; display: block; padding: 12px; font-weight: bold; font-size: 1rem;">Browse Gear Reviews</a>
					</div>

					<div style="flex: 1; min-width: 250px; background: #f8fafc; border: 1px solid #cbd5e1; padding: 30px; border-radius: 8px; text-align: center; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05);">
						<h3 style="margin-top: 0; font-size: 1.5rem; color: #0f172a;">Confused by the jargon?</h3>
						<p style="font-size: 0.95rem; color: #475569; margin-bottom: 25px;">Terp slurper? Live Rosin? Search our definitive Knowledge Base to decode the dispensary menu.</p>
						<a href="<?php echo esc_url( home_url( '/knowledge-base/' ) ); ?>" class="axx-dir-btn-secondary" style="width: 100%; display: block; padding: 12px; font-weight: bold; font-size: 1rem;">Search the Glossary</a>
					</div>

				</div>
			<?php endwhile; ?>
			</main>
	<?php wp_footer(); ?>
	</body>
</html>
