<?php
/**
 * Rating Math
 * @package Axxanoid_Directory
 */

// Fetch the dynamic weight from settings
$options = get_option('axxanoid_directory_settings', array());
$weight  = isset($options['as_rating_weight']) ? (int) $options['as_rating_weight'] : 420;

$as_total = (float) get_post_meta( $post_id, 'as_rating_total', true );
$as_count = (int) get_post_meta( $post_id, 'as_rating_count', true );

$as_rating = null; // Default to null/undefined
if ( $g_rating ) {
    if ( $as_count > 0 ) {
        // AS votes carry 420x the weight of the Google rating
        $as_average = $as_total / $as_count;
        $as_rating  = ( ( $weight * $as_average ) + $g_rating ) / ( $weight + 1 );
    } else {
        // No AS votes yet, fallback to Google rating
        $as_rating = $g_rating;
    }
} elseif ( $as_count > 0 ) {
    // No Google rating, but we have AS votes
    $as_rating = $as_total / $as_count;
}