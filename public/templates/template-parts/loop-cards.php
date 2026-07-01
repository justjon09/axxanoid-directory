<?php
/**
 * Partial template for the Directory Listing Grid Loop.
 * * Expects $query object to be defined before inclusion.
 * @package Axxanoid_Directory
 */


// Bring in the SVGs.
include AXX_DIR_PLUGIN_DIR . 'public/assets/svgs.php'; 

if ( $query->have_posts() ) :
    while ( $query->have_posts() ) : $query->the_post();
        $post_id = get_the_ID();
        $status  = get_post_meta( get_the_ID(), 'listing_status', true );
        $g_rating  = get_post_meta( get_the_ID(), 'google_rating', true );
        $address = get_post_meta( get_the_ID(), 'street_address', true );
        $phone   = get_post_meta( get_the_ID(), 'phone_number', true );
        $image   = get_post_meta( get_the_ID(), 'google_image_url', true );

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
        $card_class = $is_premium ? 'axx-dir-card is-premium' : 'axx-dir-card';
        
        ?>
        <div class="<?php echo esc_attr( $card_class ); ?>">
            <?php if ( $is_premium ) : ?>
                <div class="axx-dir-premium-badge">THE CONNECT</div>
            <?php endif; ?>

            <div class="axx-dir-card-img" <?php echo $image ? 'style="background-image: url('.esc_url($image).');"' : ''; ?>></div>

            <h3 class="axx-dir-title">
                <a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
            </h3>

            <?php if ( $address ) : $map_url = 'https://www.google.com/maps/search/?api=1&query=' . urlencode( $address ); ?>
                <div class="axx-dir-address axx-flex-center">
                    <?php echo $svg_pin; ?>
                    <a href="<?php echo esc_url( $map_url ); ?>" target="_blank" rel="noopener noreferrer">
                        <?php echo esc_html( $address ); ?>
                    </a>
                </div>
            <?php endif; ?>

            <?php if ( $phone ) : ?>
                <div class="axx-dir-address axx-flex-center" style="margin-top:5px;">
                    <?php echo $svg_phone; ?>
                    <a href="tel:<?php echo esc_attr( preg_replace('/[^0-9+]/', '', $phone) ); ?>">
                        <?php echo esc_html( $phone ); ?>
                    </a>
                </div>
            <?php endif; ?>

            <div class="axx-dir-ratings-wrapper">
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

                <div class="axx-dir-rating-prompt">
                    <span>Your thoughts?:</span>
                    <div class="axx-rate-action" data-post-id="<?php echo esc_attr($post_id); ?>">
                        <?php echo str_repeat($svg_leaf, 5); // Outputs 5 leaves to click ?>
                    </div>
                </div>
            </div>
            <a href="<?php the_permalink(); ?>" class="axx-dir-btn" style="margin-top: 15px; display: inline-block;">View Details</a>
        </div>
    <?php
    endwhile;
    wp_reset_postdata();
else :
    echo '<p style="text-align:center; width:100%;">No directory listings found.</p>';
endif;
?>