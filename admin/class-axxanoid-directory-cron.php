<?php
/**
 * Handles the automated daily dunning and renewal emails.
 *
 * @package Axxanoid_Directory
 */

if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Axxanoid_Directory_Cron
 *
 */
class Axxanoid_Directory_Cron {
    public function __construct() {
		add_action( 'axxanoid_directory_social_cron', array( $this, 'generate_community_poll' ) );
		add_action( 'axxanoid_directory_category_cron', array( $this, 'retroactive_category_mapping' ) );
		add_action( 'axxanoid_directory_state_cron', array( $this, 'normalize_state_terms' ) );
	}

	/**
	 * Twice a week, finds a Category/City intersection with 3+ shops and publishes a poll as an axx_dir_page.
	 */
	public function generate_community_poll() {
		// Only run on Tuesdays and Fridays
		$today = current_time( 'w' ); // 0 = Sunday, 2 = Tuesday, 5 = Friday
		if ( $today != 2 && $today != 5 ) {
			return;
		}

		// Check if we already posted a poll today to prevent duplicates
		$last_poll_date = get_option( 'axx_dir_last_poll_date' );
		if ( $last_poll_date === current_time( 'Y-m-d' ) ) {
			return;
		}

		// Fetch and randomize all categories and locations
		$categories = get_terms( array( 'taxonomy' => 'directory_category', 'hide_empty' => true ) );
		$locations  = get_terms( array( 'taxonomy' => 'directory_location', 'hide_empty' => true ) );
		shuffle( $categories );
		shuffle( $locations );

		$target_city = null;
		$target_cat   = null;
		$target_shops = array();

		// Matrix Search: Find the first City + Category combo that yields 3+ listings
		foreach ( $categories as $cat ) {
			foreach ( $locations as $loc ) {
				if ( $loc->parent > 0 ) { // Ensure it's a City, not a State
					$args = array(
						'post_type'      => 'axx_dir_listing',
						'post_status'    => 'publish',
						'posts_per_page' => 5,
						'tax_query'      => array(
							'relation' => 'AND',
							array(
								'taxonomy' => 'directory_location',
								'field'    => 'term_id',
								'terms'    => $loc->term_id,
							),
							array(
								'taxonomy' => 'directory_category',
								'field'    => 'term_id',
								'terms'    => $cat->term_id,
							)
						)
					);
					$query = new WP_Query( $args );
					
					if ( $query->found_posts >= 3 ) {
						$target_city = $loc;
						$target_cat  = $cat;
						foreach ( $query->posts as $shop ) {
							$target_shops[] = $shop->post_title;
						}
						break 2; // Break out of both loops
					}
				}
			}
		}

		if ( ! $target_city || empty( $target_shops ) ) return;

		// Get the State Term Object
		$target_state = get_term( $target_city->parent, 'directory_location' );
		$state_name   = ! is_wp_error( $target_state ) ? $target_state->name : '';
		$state_slug   = ! is_wp_error( $target_state ) ? $target_state->slug : '';

		// Get or Create the Parent State Page
		$state_query = new WP_Query( array(
			'post_type'      => 'axx_dir_page',
			'name'           => $state_slug,
			'post_parent'    => 0,
			'posts_per_page' => 1,
			'post_status'    => 'publish'
		) );
		$state_page_id = 0;

		if ( ! $state_query->have_posts() ) {
			// Generate the State Hub Page
			$state_page_id = wp_insert_post( array(
				'post_type'    => 'axx_dir_page',
				'post_title'   => "Directory: " . $state_name,
				'post_name'    => $state_slug,
				'post_status'  => 'publish',
				'post_author'  => 1
			) );
			// Tag it with the state taxonomy so the template knows what to render
			wp_set_object_terms( $state_page_id, $target_state->term_id, 'directory_location' );
		} else {
			$state_page_id = $state_query->posts[0]->ID;
		}

		// Generate the Child Poll Page
		$cat_slug   = ! is_wp_error( $target_cat ) ? $target_cat->slug : '';
		$city_slug  = ! is_wp_error( $target_city ) ? $target_city->slug : '';
		
		$post_name  = "best-{$cat_slug}-in-{$city_slug}";
		$post_title = "Community Poll: The Best {$target_cat->name} in {$target_city->name}, {$state_name}";

		$post_content = "We are updating the official Average Stoner directory for {$target_city->name}, and we need the community's vote. Which of these {$target_cat->name} spots actually has the best selection and vibe?\n\n";
		foreach ( $target_shops as $shop_name ) {
			$post_content .= "🔥 {$shop_name}\n";
		}
		$post_content .= "\n#BestOf{$target_city->name}, #AverageStoner, #{$target_cat->name}\n";
		$post_content .= "\nDrop your vote in the comments below, or shout out a spot we missed so we can get them added to the directory! 👇";

		// Publish as a Directory Page (Child)
		$post_id = wp_insert_post( array(
			'post_type'    => 'axx_dir_page',
			'post_parent'  => $state_page_id,
			'post_title'   => $post_title,
			'post_name'    => $post_name,
			'post_content' => $post_content,
			'post_status'  => 'draft', // Safe staging mode
			'post_author'  => 1
		) );

		if ( ! is_wp_error( $post_id ) ) {
			// Safely apply the social message to page
			$custom_social_message = "🚀 {$post_title}\n";
			$custom_social_message .= $post_content;
			update_post_meta( $post_id, '_wpas_mess', $custom_social_message );
			// Attach an Image ID as the Featured Image
			$media_attachment_id = 23612;
			update_post_meta( $post_id, '_thumbnail_id', $media_attachment_id );
			// Natively assign the taxonomy terms to the new page
			wp_set_object_terms( $post_id, $target_city->term_id, 'directory_location' );
			wp_set_object_terms( $post_id, $target_cat->term_id, 'directory_category' );
			// Change status to publish. Jetpack fires and catches custom payload!
			wp_update_post( array(
				'ID'          => $post_id,
				'post_status' => 'publish'
			) );
			update_option( 'axx_dir_last_poll_date', current_time( 'Y-m-d' ) );
		}
	}

	/**
	 * Scans existing listings to apply Tag-to-Category and Name-to-Category mappings.
	 */
	public function retroactive_category_mapping() {
		$mappings = Axxanoid_Directory_Settings::get_category_tag_mappings();
		if ( empty( $mappings ) ) {
			if ($this->should_log()) {
				error_log( 'AXX DIR: Category mapping skipped - No mappings defined in settings.' );
			} 
			return;
		}

		$args = array(
			'post_type'      => 'axx_dir_listing',
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'fields'         => 'ids'
		);
		$listings = get_posts( $args );

		if ($this->should_log()) {
			error_log( 'AXX DIR: Starting retroactive mapping for ' . count( $listings ) . ' listings.' );
		}

		$updated_count = 0;

		foreach ( $listings as $post_id ) {
			$categories_to_assign = array();
			$title = strtolower( get_the_title( $post_id ) );

			// Name-to-Category Mapping
			// Check if the business name contains the actual Category Name
			foreach ( array_keys( $mappings ) as $category_id ) {
				$cat_term = get_term( $category_id, 'directory_category' );
				if ( ! is_wp_error( $cat_term ) && $cat_term ) {
					if ( strpos( $title, strtolower( $cat_term->name ) ) !== false ) {
						$categories_to_assign[] = (int) $category_id;
					}
				}
			}

			// Tag-to-Category Mapping
			$current_tags = wp_get_post_terms( $post_id, 'directory_tag', array( 'fields' => 'names' ) );
			if ( ! empty( $current_tags ) && ! is_wp_error( $current_tags ) ) {
				foreach ( $current_tags as $tag_name ) {
					$tag_lower = strtolower( trim( $tag_name ) );
					foreach ( $mappings as $category_id => $mapped_tags ) {
						$mapped_tags_lower = array_map( 'strtolower', $mapped_tags );
						if ( in_array( $tag_lower, $mapped_tags_lower, true ) ) {
							$categories_to_assign[] = (int) $category_id;
						}
					}
				}
			}

			// Assign any found categories without overwriting existing ones
			if ( ! empty( $categories_to_assign ) ) {
				$existing_cats = wp_get_post_terms( $post_id, 'directory_category', array( 'fields' => 'ids' ) );
				$final_cats    = array_unique( array_merge( $existing_cats, $categories_to_assign ) );
				wp_set_object_terms( $post_id, $final_cats, 'directory_category', false );

				// Only update if there's an actual change to prevent unnecessary DB writes
				if ( count( $final_cats ) !== count( $existing_cats ) ) {
					wp_set_object_terms( $post_id, $final_cats, 'directory_category', false );
					if ($this->should_log()) {
						$updated_count++;
					}
				}
			}
		}

		if ($this->should_log()) {
			error_log( 'AXX DIR: Retroactive mapping complete. Updated ' . $updated_count . ' listings.' );
		}
	}

	/**
	 * Scans top-level location terms and expands 2-letter abbreviations to full State names.
	 */
	public function normalize_state_terms() {
		$states = array(
			'AL'=>'Alabama', 'AK'=>'Alaska', 'AZ'=>'Alaska', 'AR'=>'Arkansas', 'CA'=>'California', 
			'CO'=>'Colorado', 'CT'=>'Connecticut', 'DE'=>'Delaware', 'FL'=>'Florida', 'GA'=>'Georgia', 
			'HI'=>'Hawaii', 'ID'=>'Idaho', 'IL'=>'Illinois', 'IN'=>'Indiana', 'IA'=>'Iowa', 
			'KS'=>'Kansas', 'KY'=>'Kentucky', 'LA'=>'Louisiana', 'ME'=>'Maine', 'MD'=>'Maryland', 
			'MA'=>'Massachusetts', 'MI'=>'Michigan', 'MN'=>'Minnesota', 'MS'=>'Mississippi', 'MO'=>'Missouri', 
			'MT'=>'Montana', 'NE'=>'Nebraska', 'NV'=>'Nevada', 'NH'=>'New Hampshire', 'NJ'=>'New Jersey', 
			'NM'=>'New Mexico', 'NY'=>'New York', 'NC'=>'North Carolina', 'ND'=>'North Dakota', 'OH'=>'Ohio', 
			'OK'=>'Oklahoma', 'OR'=>'Oregon', 'PA'=>'Pennsylvania', 'RI'=>'Rhode Island', 'SC'=>'South Carolina', 
			'SD'=>'South Dakota', 'TN'=>'Tennessee', 'TX'=>'Texas', 'UT'=>'Utah', 'VT'=>'Vermont', 
			'VA'=>'Virginia', 'WA'=>'Washington', 'WV'=>'West Virginia', 'WI'=>'Wisconsin', 'WY'=>'Wyoming'
		);

		// Get all top-level locations (Parents = States)
		$terms = get_terms( array(
			'taxonomy'   => 'directory_location',
			'parent'     => 0,
			'hide_empty' => false
		) );

		if ( is_wp_error( $terms ) || empty( $terms ) ) return;

		foreach ( $terms as $term ) {
			$term_name_upper = strtoupper( trim( $term->name ) );
			
			// If the term name is exactly 2 letters and exists in our map
			if ( strlen( $term_name_upper ) === 2 && isset( $states[ $term_name_upper ] ) ) {
				$full_name = $states[ $term_name_upper ];
				
				// Update the term name and let WP auto-generate the new full slug
				wp_update_term( $term->term_id, 'directory_location', array(
					'name' => $full_name,
					'slug' => sanitize_title( $full_name )
				) );
				
				error_log( "AXXANOID CRON: Normalized State '{$term_name_upper}' to '{$full_name}'" );
			}
		}
	}
}