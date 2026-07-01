<?php
/**
 * Creates the WP_List_Table for Axxanoid Directory Listings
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
 * Class Axxanoid_Directory_Pages_List_Table
 *
 * Renders the list table for directory pages
 */
class Axxanoid_Directory_Pages_List_Table extends WP_List_Table {

	/**
	 * Constructor.
	 */
	public function __construct() {
		parent::__construct(
			array(
				'singular' => __( 'Directory Page', 'axxanoid-directory' ),
				'plural'   => __( 'Directory Pages', 'axxanoid-directory' ),
				'ajax'     => false,
			)
		);
	}

	/**
	 * Define the columns for the list table.
	 *
	 * @return array
	 */
	public function get_columns() {
		return array(
			'cb'     => '<input type="checkbox" />',
			'title'  => __( 'Page Title', 'axxanoid-directory' ),
			'location' => __( 'Location', 'axxanoid_directory' ),
			'category' => __( 'Best Of', 'axxanoid_directory' ),
			'date'   => __( 'Date Created', 'axxanoid-directory' ),
		);
	}

	/**
	 * Define which columns are sortable.
	 *
	 * @return array
	 */
	public function get_sortable_columns() {
		return array(
			'title'  => array( 'title', true ),
			'location' => array( 'location', true ),
			'category' => array( 'category', true ),
			'date'   => array( 'date', true ),
		);
	}

	/**
	 * Prepare the items for the table to process.
	 */
	public function prepare_items() {
		$this->_column_headers = array( $this->get_columns(), array(), $this->get_sortable_columns() );

		$per_page     = 20;
		$current_page = $this->get_pagenum();

		$query_args = array(
			'post_type'      => 'axx_dir_page',
			'posts_per_page' => $per_page,
			'paged'          => $current_page,
			'post_status'    => array( 'publish', 'draft', 'pending', 'future', 'private' ),
			'orderby'        => isset( $_REQUEST['orderby'] ) ? sanitize_key( $_REQUEST['orderby'] ) : 'date',
			'order'          => isset( $_REQUEST['order'] ) ? sanitize_key( $_REQUEST['order'] ) : 'DESC',
		);

		$query = new WP_Query( $query_args );

		$this->items = $query->posts;

		$this->set_pagination_args(
			array(
				'total_items' => $query->found_posts,
				'per_page'    => $per_page,
				'total_pages' => $query->max_num_pages,
			)
		);
	}

	/**
	 * Render the checkbox column.
	 *
	 * @param WP_Post $item The current item.
	 * @return string
	 */
	public function column_cb( $item ) {
		return sprintf( '<input type="checkbox" name="directory_page[]" value="%s" />', $item->ID );
	}

	/**
	 * Render the title column with row actions.
	 *
	 * @param WP_Post $item The current item.
	 * @return string
	 */
	public function column_title( $item ) {
		$edit_link   = get_edit_post_link( $item->ID );
		// TO-DO quick edit to unpublish 
		$delete_link = get_delete_post_link( $item->ID );
		$title       = get_the_title( $item->ID );
		$post_status = get_post_status_object( get_post_status( $item->ID ) );

		if ( $post_status && 'publish' !== $post_status->name ) {
			$title .= ' &mdash; <span class="post-state">' . esc_html( $post_status->label ) . '</span>';
		}

		$actions = array(
			'edit'  => sprintf( '<a href="%s">Edit</a>', esc_url( $edit_link ) ),
			'trash' => sprintf( '<a href="%s" class="submitdelete">Trash</a>', esc_url( $delete_link ) ),
		);

		return sprintf( '<strong><a class="row-title" href="%s">%s</a></strong>%s', esc_url( $edit_link ), esc_html( $title ), $this->row_actions( $actions ) );
	}

	/**
	 * Render the location column
	 *
	 * @param WP_Post $item The current item.
	 * @return string
	 */
	public function column_location( $item ) {
		$directory_location = get_post_meta( $item->ID, 'directory_location', true );
		// TO-DO deal with hiarchy
		return esc_url( $directory_location );
	}

	/**
	 * Render the category column
	 *
	 * @param WP_Post $item The current item.
	 * @return string
	 */
	public function column_category( $item ) {
		$directory_category = get_post_meta( $item->ID, 'directory_category', true );
		return esc_url( $directory_category  );
	}   

	/**
	 * Default column rendering.
	 *
	 * @param object $item
	 * @param string $column_name
	 * @return mixed
	 */
	public function column_default( $item, $column_name ) {
		switch ( $column_name ) {
			case 'date':
				return get_the_date( '', $item );
			default:
				return print_r( $item, true ); // Show the whole array for troubleshooting.
		}
	}
}