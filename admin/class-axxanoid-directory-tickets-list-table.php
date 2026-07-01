<?php
/**
 * Creates the WP_List_Table for Axxanoid Directory Listings Update Request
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
 * Class Axxanoid_Directory_Tickets_List_Table
 *
 * Renders the list table for directory listings update request
 */
class Axxanoid_Directory_Tickets_List_Table extends WP_List_Table {

	/**
	 * Constructor.
	 */
	public function __construct() {
		parent::__construct(
			array(
				'singular' => __( 'Directory Update Request', 'axxanoid-directory' ),
				'plural'   => __( 'Directory Update Requests', 'axxanoid-directory' ),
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
			'status' 	=> __( 'Request Status', 'axxanoid_directory' ),
			'id'     	=> __( 'Request ID', 'axxanoid-directory' ), // post ID is unique and sortable
			'listing'	=> __( 'Listing ID', 'axxanoid-directory'), 
			'intake'   	=> __( 'Date Added', 'axxanoid-directory' ),
			'update'   	=> __( 'Last Action', 'axxanoid-directory' ),
			'cb'     	=> '<input type="checkbox" />',
		);
	}

	/**
	 * Define which columns are sortable.
	 *
	 * @return array
	 */
	public function get_sortable_columns() {
		return array(
			'status' => array( 'status', true ),
			'id'  => array( 'id', true ),
			'listing' => array( 'listing', true ),
			'intake'   => array( 'intake', true ),
			'update' => array( 'update', true ),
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
			'post_type'      => 'axx_dir_ticket',
			'post_status'    => array( 'publish', 'draft', 'pending', 'future', 'private' ),
			'posts_per_page' => $per_page,
			'paged'          => $current_page,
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
	 * Render the status column.
	 *
	 * @param WP_Post $item The current item.
	 * @return string
	 */
	public function column_status( $item ) {
		$display_color = '';
		$ticket_status = get_post_meta( $item->ID, 'ticket_status', true );

		if ( ! empty( $ticket_status ) ) {
			if ($ticket_status == 'open') {
				$display_color = 'SkyBlue';
			} elseif ($ticket_status == 'resolved') {
				$display_color = 'SpringGreen';
			}elseif ($ticket_status == 'no action') {
				$display_color = 'Moccasin';
			}elseif ($ticket_status == 'holding') {
				$display_color = 'Coral';
			}
        }

		return sprintf('<span class="ticket-status" style="background-color:%s">%s</span>', $display_color, esc_html( $ticket_status ));
	}

	/**
	 * Render the title column with row actions.
	 *
	 * @param WP_Post $item The current item.
	 * @return string
	 */
	public function column_id( $item ) {
		$edit_link   = get_edit_post_link( $item->ID );
		$delete_link = get_delete_post_link( $item->ID );
		$title       = $item->ID;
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
	 * Render the listing id column with link.
	 *
	 * @param WP_Post $item The current item.
	 * @return string
	 */
	public function column_listing( $item ) {
		$listing_id = get_post_meta( $item->ID, 'listing_id', true );
		$listing_link   = get_edit_post_link( $listing_id );
		return sprintf( '<strong><a class="row-listing" href="%s">%s</a></strong>', esc_url( $listing_link ), esc_html( $listing_id ) );
	}

	/**
	 * Render the request intake date column.
	 *
	 * @param WP_Post $item The current item.
	 * @return string
	 */
	public function column_intake( $item ) {
		return get_the_date( '', $item );
	}

	/**
	 * Render the request intake date column.
	 *
	 * @param WP_Post $item The current item.
	 * @return string
	 */
	public function column_update( $item ) {
		return get_the_modified_date( '', $item );
	}

	/**
	 * Render the checkbox column.
	 *
	 * @param WP_Post $item The current item.
	 * @return string
	 */
	public function column_cb( $item ) {
		return sprintf( '<input type="checkbox" name="directory_tiecket[]" value="%s" />', $item->ID );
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
			default:
				return print_r( $item, true ); // Show the whole array for troubleshooting.
		}
	}
}