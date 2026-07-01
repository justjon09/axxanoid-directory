<?php
/**
 * Creates the WP_List_Table for Axxanoid Directory Locations
 *
 * @package Axxanoid_Directory
 */

if ( ! defined( 'WPINC' ) ) {
	die;
}

if ( ! class_exists( 'WP_List_Table' ) ) {
	require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

/**
 * Class Axxanoid_Directory_Locations_List_Table
 *
 * Renders the list table for directory locations
 */
class Axxanoid_Directory_Locations_List_Table extends WP_List_Table {

	private $active_categories;

	/**
	 * Constructor.
	 */
	public function __construct() {
		parent::__construct(
			array(
				'singular' => __( 'Directory Location', 'axxanoid-directory' ),
				'plural'   => __( 'Directory Locations', 'axxanoid-directory' ),
				'ajax'     => false,
			)
		);
		// Fetch categories once to build dynamic columns
		$this->active_categories = get_terms( array( 'taxonomy' => 'directory_category', 'hide_empty' => false ) );
	}

	/**
	 * Define the columns for the list table.
	 *
	 * @return array
	 */
	public function get_columns() {
		$columns = array(
			'cb'       => '<input type="checkbox" />',
			'location' => __( 'City, State', 'axxanoid-directory' ),
		);

		// Dynamically append Category Columns
		if ( ! is_wp_error( $this->active_categories ) ) {
			foreach ( $this->active_categories as $cat ) {
				$columns[ 'cat_' . $cat->term_id ] = $cat->name;
			}
		}

		$columns['total'] = __( 'Total Listings', 'axxanoid-directory' );
		return $columns;
	}

	/**
	 * Define which columns are sortable.
	 *
	 * @return array
	 */
	public function get_sortable_columns() {
		$sortable = array(
			'location' => array( 'location', true ),
			'total'    => array( 'total', false ),
		);

		// Make all Category Columns sortable
		if ( ! is_wp_error( $this->active_categories ) ) {
			foreach ( $this->active_categories as $cat ) {
				$sortable[ 'cat_' . $cat->term_id ] = array( 'cat_' . $cat->term_id, false );
			}
		}
		return $sortable;
	}

	/**
	 * Prepare the items for the table to process.
	 */
	public function prepare_items() {
		global $wpdb;

		$this->_column_headers = array( $this->get_columns(), array(), $this->get_sortable_columns() );

		// The Matrix SQL Query: Gets accurate overlaps of Locations AND Categories
		$query = "
			SELECT t_loc.term_id as loc_id, t_cat.term_id as cat_id, COUNT(DISTINCT p.ID) as post_count
			FROM {$wpdb->posts} p
			INNER JOIN {$wpdb->term_relationships} tr_loc ON p.ID = tr_loc.object_id
			INNER JOIN {$wpdb->term_taxonomy} t_loc ON tr_loc.term_taxonomy_id = t_loc.term_taxonomy_id
			INNER JOIN {$wpdb->term_relationships} tr_cat ON p.ID = tr_cat.object_id
			INNER JOIN {$wpdb->term_taxonomy} t_cat ON tr_cat.term_taxonomy_id = t_cat.term_taxonomy_id
			WHERE p.post_type = 'axx_dir_listing' AND p.post_status IN ('publish', 'pending', 'draft')
			AND t_loc.taxonomy = 'directory_location'
			AND t_cat.taxonomy = 'directory_category'
			GROUP BY t_loc.term_id, t_cat.term_id
		";

		$matrix_results = $wpdb->get_results( $query );

		// Map results: $matrix[LocationID][CategoryID] = Count
		$matrix = array();
		foreach ( $matrix_results as $row ) {
			$matrix[ $row->loc_id ][ $row->cat_id ] = (int) $row->post_count;
		}

		// Fetch Hierarchy and Build Array Data
		$locations = get_terms( array( 'taxonomy' => 'directory_location', 'hide_empty' => false ) );
		$term_dict = array();
		foreach ( $locations as $loc ) {
			$term_dict[ $loc->term_id ] = $loc->name;
		}

		$data = array();
		foreach ( $locations as $loc ) {
			if ( $loc->parent > 0 ) {
				// It's a city. Build "City, State"
				$parent_name = isset( $term_dict[ $loc->parent ] ) ? $term_dict[ $loc->parent ] : '';
				$loc_name    = $loc->name . ', ' . $parent_name;
				
				$row = array(
					'ID'       => $loc->term_id,
					'location' => $loc_name,
					'total'    => (int) $loc->count,
				);
				
				// Inject dynamic category counts into the row
				foreach ( $this->active_categories as $cat ) {
					$row[ 'cat_' . $cat->term_id ] = isset( $matrix[ $loc->term_id ][ $cat->term_id ] ) ? $matrix[ $loc->term_id ][ $cat->term_id ] : 0;
				}
				$data[] = $row;
			}
		}

		// Process PHP Sorting
		usort( $data, function( $a, $b ) {
			$orderby = isset( $_REQUEST['orderby'] ) ? sanitize_key( $_REQUEST['orderby'] ) : 'location';
			$order   = isset( $_REQUEST['order'] ) ? sanitize_key( $_REQUEST['order'] ) : 'asc';

			if ( ! isset( $a[ $orderby ] ) ) return 0;

			if ( is_numeric( $a[ $orderby ] ) && is_numeric( $b[ $orderby ] ) ) {
				$result = ( $a[ $orderby ] < $b[ $orderby ] ) ? -1 : ( ( $a[ $orderby ] > $b[ $orderby ] ) ? 1 : 0 );
			} else {
				$result = strcmp( $a[ $orderby ], $b[ $orderby ] );
			}
			return ( 'asc' === $order ) ? $result : -$result;
		} );

		// Pagination
		$per_page     = 20;
		$current_page = $this->get_pagenum();
		$total_items  = count( $data );
		$total_pages = ceil($total_items / $per_page);
		$offset = ($current_page - 1) * $per_page;
		$data         = array_slice( $data, $offset, $per_page );

		$this->items = $data;
		$this->set_pagination_args( array(
			'total_items' => $total_items,
			'per_page'    => $per_page,
			'total_pages' => $total_pages,
		) );
	}

	/**
	 * Render the checkbox column.
	 *
	 */
	public function column_cb( $item ) {
		return sprintf( '<input type="checkbox" name="directory_location[]" value="%s" />', esc_attr( $item['ID'] ) );
	}

	/**
	 * Render the location column with row delete action.
	 */
	public function column_location( $item ) {
		// Native taxonomy deletion link
		$delete_url  = admin_url( "edit-tags.php?action=delete&taxonomy=directory_location&tag_ID={$item['ID']}" );
		$delete_link = wp_nonce_url( $delete_url, "delete-tag_{$item['ID']}" );

		$actions = array(
			'delete' => sprintf( '<a href="%s" class="submitdelete" onclick="return confirm(\'Are you sure you want to delete this location?\');">Delete Location</a>', esc_url( $delete_link ) ),
		);

		return sprintf( '<strong>%s</strong>%s', esc_html( $item['location'] ), $this->row_actions( $actions ) );
	}

	/**
	 * Default column rendering.
	 *
	 */
	public function column_default( $item, $column_name ) {
		if ( isset( $item[ $column_name ] ) ) {
			// If it's a number (count) and it's 0, make it light grey. If > 0, make it bold green.
			if ( is_numeric( $item[ $column_name ] ) && $column_name !== 'location' ) {
				if ( $item[ $column_name ] > 0 ) {
					return '<span style="color:#10b981; font-weight:bold;">' . esc_html( $item[ $column_name ] ) . '</span>';
				}
				return '<span style="color:#cbd5e1;">0</span>';
			}
			return esc_html( $item[ $column_name ] );
		}
		return print_r( $item, true );
	}
}