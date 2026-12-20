<?php
/**
 * Title: Home page sections
 * Slug: rest-base/front-sections
 * Inserter: no
 *
 * @package Grepic\RestBase
 */

?>
<!-- wp:shortcode -->[rest_other_venues exclude="" title="<?php echo esc_attr__( 'Our venues', 'rest-base' ); ?>"]<!-- /wp:shortcode -->
<!-- wp:group {"className":"rest-section","style":{"spacing":{"padding":{"top":"2.5rem","bottom":"2.5rem"}}},"layout":{"type":"grid","minimumColumnWidth":"20rem"}} -->
<div class="wp-block-group rest-section" style="padding-top:2.5rem;padding-bottom:2.5rem">
<!-- wp:shortcode -->[rest_reservation venue="" title="<?php echo esc_attr__( 'Book a table', 'rest-base' ); ?>"]<!-- /wp:shortcode -->
<!-- wp:shortcode -->[rest_vouchers title="<?php echo esc_attr__( 'Gift vouchers', 'rest-base' ); ?>"]<!-- /wp:shortcode -->
</div>
<!-- /wp:group -->
<!-- wp:shortcode -->[rest_events title="<?php echo esc_attr__( 'Coming up', 'rest-base' ); ?>"]<!-- /wp:shortcode -->
<!-- wp:shortcode -->[rest_spaces title="<?php echo esc_attr__( 'Private events and venue hire', 'rest-base' ); ?>"]<!-- /wp:shortcode -->
<!-- wp:shortcode -->[rest_apartments title="<?php echo esc_attr__( 'Stay with us', 'rest-base' ); ?>"]<!-- /wp:shortcode -->
<!-- wp:shortcode -->[rest_newsletter]<!-- /wp:shortcode -->
