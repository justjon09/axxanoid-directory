
<?php
/**
 * Partial template for the Directory Listing "Submit a Business" Form.
 * * Expects $query object to be defined before inclusion.
 * @package Axxanoid_Directory
 */

 $categories = get_terms( array( 'taxonomy' => 'directory_category', 'hide_empty' => false ) );
 ?>
		
<div id="axx-dir-submit-wrapper" class="axx-dir-submit-wrapper" style="display:none;">
    <div class="axx-dir-actions">
        <a href="#close" class="axx-dir-btn axx-dir-add-toggle">X</a>
    </div>
    <form id="axx-submit-business-form" class="axx-dir-form">
        <div id="axx-submit-message" style="display:none; padding:15px; margin-bottom:20px; border-radius:4px;"></div>
        
        <div class="axx-form-group">
            <label for="axx_biz_name">Business Name *</label>
            <input type="text" id="axx_biz_name" name="axx_biz_name" required>
        </div>
        
        <div class="axx-form-group">
            <label for="axx_biz_address">Street Address (City, State, Zip) *</label>
            <input type="text" id="axx_biz_address" name="axx_biz_address" required>
        </div>
        
        <div class="axx-form-row">
            <div class="axx-form-group">
                <label for="axx_biz_email">Contact Email *</label>
                <input type="email" id="axx_biz_email" name="axx_biz_email" required>
            </div>
            <div class="axx-form-group">
                <label for="axx_biz_phone">Phone Number</label>
                <input type="text" id="axx_biz_phone" name="axx_biz_phone">
            </div>
        </div>

        <div class="axx-form-row">
            <div class="axx-form-group">
                <label for="axx_biz_website">Website URL</label>
                <input type="url" id="axx_biz_website" name="axx_biz_website" placeholder="https://">
            </div>
            <div class="axx-form-group">
                <label for="axx_biz_category">Primary Category *</label>
                <select id="axx_biz_category" name="axx_biz_category" required>
                    <option value="">Select a Category...</option>
                    <?php foreach ( $categories as $cat ) : ?>
                        <option value="<?php echo esc_attr( $cat->term_id ); ?>"><?php echo esc_html( $cat->name ); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="axx-form-group">
            <label for="axx_biz_desc">Short Description</label>
            <textarea id="axx_biz_desc" name="axx_biz_desc" rows="4"></textarea>
        </div>

        <button type="submit" class="axx-dir-btn" style="width:100%; padding:15px; font-size:1.1rem;">Submit for Review</button>
    </form>
</div>