<?php
/**
 * Intercepts saving/updating of directory listings to process tag-to-category mapping and locations.
 *
 * @package Axxanoid_Directory
 */

if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Class Axxanoid_Directory_Interceptor
 *
 */
class Axxanoid_Directory_Interceptor {

	public function __construct() {
        // Hook for manual WP Admin saves
		add_action( 'save_post_axx_dir_listing', array( $this, 'process_manual_save' ), 20, 2 );
        
        // Hook explicitly for REST API payloads (The Horus Scraper)
        add_action( 'rest_after_insert_axx_dir_listing', array( $this, 'process_api_payload' ), 10, 3 );
	}
	
	/**
     * Catches Python REST payload processes taxonomies.
     */
	public function process_api_payload( $post, $request, $creating ) {
		$meta = $request->get_param('meta');
		if ( empty( $meta ) ) return;

		// Process Google Tags -> WP Tags & Categories
        if ( isset( $meta['google_tags'] ) && ! empty( $meta['google_tags'] ) ) {
            $tag_array = array_map( 'trim', explode( ',', $meta['google_tags'] ) );
            
            // Assign Raw Tags
            wp_set_object_terms( $post->ID, $tag_array, 'directory_tag', false );
            
            // Map to Categories
            $this->apply_category_mapping( $post->ID, $tag_array );
            
            // Clean up the DB if WP accidentally saved the raw string
            delete_post_meta( $post->ID, 'google_tags' );
        }

		// Process Address -> Location Taxonomy from Python Payload
        $city  = isset( $meta['google_city'] ) ? $meta['google_city'] : '';
        $state = isset( $meta['google_state'] ) ? $meta['google_state'] : '';
        
        if ( ! empty( $city ) && ! empty( $state ) ) {
            // Send City and State to mapping function
            $this->apply_location_mapping( $post->ID, $city, $state );
            
            // Clean up DB
            delete_post_meta( $post->ID, 'google_city' );
            delete_post_meta( $post->ID, 'google_state' );
        }
	}

	/**
     * Catches manual updates made inside the WordPress Admin Dashboard.
     */
    public function process_manual_save( $post_id, $post ) {
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) return;
		if ( $post->post_status === 'auto-draft' || wp_is_post_revision( $post_id ) ) return;

        $current_tags = wp_get_post_terms( $post_id, 'directory_tag', array( 'fields' => 'names' ) );
        if ( ! empty( $current_tags ) && ! is_wp_error( $current_tags ) ) {
            $this->apply_category_mapping( $post_id, $current_tags );
        }
    }

	/**
     * Core logic: Maps 'directory_tag' names to 'directory_category' IDs based on Settings UI.
     */
    private function apply_category_mapping( $post_id, $current_tags ) {
        // Fetch the mapping dictionary
		$mappings = Axxanoid_Directory_Settings::get_category_tag_mappings();
		if ( empty( $mappings ) ) return;

        $categories_to_assign = array();

		// Translate: Check each tag against the mapping rules
		foreach ( $current_tags as $tag_name ) {
			$tag_lower = strtolower( trim( $tag_name ) );

			foreach ( $mappings as $category_id => $mapped_tags ) {
				// Convert mapped tags to lowercase for safe comparison
				$mapped_tags_lower = array_map( 'strtolower', $mapped_tags );
				
				if ( in_array( $tag_lower, $mapped_tags_lower, true ) ) {
					$categories_to_assign[] = (int) $category_id;
				}
			}
		}

		// Name-to-Category: Check if business name contains the Category Name itself
		$title_lower = strtolower( get_the_title( $post_id ) );
		foreach ( array_keys( $mappings ) as $category_id ) {
			$cat_term = get_term( $category_id, 'directory_category' );
			if ( ! is_wp_error( $cat_term ) && $cat_term ) {
				if ( strpos( $title_lower, strtolower( $cat_term->name ) ) !== false ) {
					$categories_to_assign[] = (int) $category_id;
				}
			}
		}

		// Assign resulting categories to the listing
		if ( ! empty( $categories_to_assign ) ) {
			// Get existing categories ensure append, not overwrite
			$existing_cats = wp_get_post_terms( $post_id, 'directory_category', array( 'fields' => 'ids' ) );
			$final_cats    = array_unique( array_merge( $existing_cats, $categories_to_assign ) );

			wp_set_object_terms( $post_id, $final_cats, 'directory_category', false );
		}        
    }

	/**
     * Core logic: Maps city state to 'directory_location' hierarchical state -> city
	 * @param string $post_id
	 * @param string $city
	 * @param string $state
     */
    private function apply_location_mapping($post_id, $city, $state) {

		// Normalize the state abbreviation BEFORE it becomes a taxonomy term
		$states = array(
			'AL'=>'Alabama', 'AK'=>'Alaska', 'AZ'=>'Arizona', 'AR'=>'Arkansas', 'CA'=>'California', 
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

		$state_upper = strtoupper( trim( $state ) );
		if ( strlen( $state_upper ) === 2 && isset( $states[ $state_upper ] ) ) {
			$state = $states[ $state_upper ]; // e.g., changes "MN" to "Minnesota"
		}

		// --- PARENT: Get or Create the STATE ---
		$state_id = 0;
		$state_term = term_exists( $state, 'directory_location' );
		
		if ( ! $state_term ) {
			$inserted_state = wp_insert_term( $state, 'directory_location' );
			if ( ! is_wp_error( $inserted_state ) ) {
				$state_id = (int) $inserted_state['term_id'];
			}
		} else {
			$state_id = is_array( $state_term ) ? (int) $state_term['term_id'] : (int) $state_term;
		}

		// --- CHILD: Get or Create the CITY ---
		if ( $state_id ) {
			$city_id = 0;
			// Check if city exists specifically under THIS state
			$city_term = term_exists( $city, 'directory_location', $state_id );
			
			if ( ! $city_term ) {
				// Create city and assign state as parent
				$inserted_city = wp_insert_term( $city, 'directory_location', array( 'parent' => $state_id ) );
				if ( ! is_wp_error( $inserted_city ) ) {
					$city_id = (int) $inserted_city['term_id'];
				}
			} else {
				$city_id = is_array( $city_term ) ? (int) $city_term['term_id'] : (int) $city_term;
			}

			// --- ASSIGN TO POST ---
			if ( $city_id ) {
				// Assigning the array ensures both the parent (WA) and child (Tacoma) are checked
				wp_set_object_terms( $post_id, array( $city_id, $state_id ), 'directory_location', false );
			}
		}     
    }
}