<?php
/**
 * Partial template for the Directory Single Listing.
 * Expects $post_id to be available from the parent loop.
 * @package Axxanoid_Directory
 */

$options = get_option('axxanoid_directory_settings', array());
$claim_link = $options['listing_claim_link'] ?? '#';
?>
					
<div class="axx-dir-claim-banner">
    <div class="axx-dir-claim-content">
        <h3>Is this your business?</h3>
        <p>Claim your profile to rank at the top of local searches, unlock "The Connect" badge, and manage your reputation.</p>
    </div>
    <a href="<?php echo esc_url( $claim_link ); ?>" class="axx-dir-btn axx-claim-btn" data-listing-id="<?php echo esc_attr( $post_id ); ?>" style="background-color: #f59e0b; color: #fff !important; white-space: nowrap;">Claim & Upgrade</a>
</div>