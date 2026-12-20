<?php
/**
 * Title: Home page sections
 * Slug: rest-base/front-sections
 * Inserter: no
 *
 * @package Grepic\RestBase
 */

?>
<?php
// Shortcodes in a pattern are not run by the template, so run them here, on the page being shown.
ob_start();
?>
<!-- wp:shortcode -->[rest_other_venues exclude="" title="<?php echo esc_attr__( 'Our venues', 'rest-base' ); ?>"]<!-- /wp:shortcode -->
<!-- wp:group {"className":"rest-section","style":{"spacing":{"padding":{"top":"2.5rem","bottom":"2.5rem"}}},"layout":{"type":"grid","minimumColumnWidth":"20rem"}} -->
<div class="wp-block-group rest-section" style="padding-top:2.5rem;padding-bottom:2.5rem">
<!-- wp:shortcode -->[rest_reservation venue="" title="<?php echo esc_attr__( 'Book a table', 'rest-base' ); ?>"]<!-- /wp:shortcode -->
<!-- wp:shortcode -->[rest_vouchers title="<?php echo esc_attr__( 'Gift cards', 'rest-base' ); ?>"]<!-- /wp:shortcode -->
</div>
<!-- /wp:group -->
<!-- wp:shortcode -->[rest_events title="<?php echo esc_attr__( 'Coming up', 'rest-base' ); ?>"]<!-- /wp:shortcode -->
<!-- wp:shortcode -->[rest_spaces title="<?php echo esc_attr__( 'Private dining & events', 'rest-base' ); ?>"]<!-- /wp:shortcode -->
<!-- wp:shortcode -->[rest_apartments title="<?php echo esc_attr__( 'Stay with us', 'rest-base' ); ?>"]<!-- /wp:shortcode -->
<!-- wp:shortcode -->[rest_catering title="<?php echo esc_attr__( 'Catering', 'rest-base' ); ?>"]<!-- /wp:shortcode -->
<!-- wp:shortcode -->[rest_loyalty]<!-- /wp:shortcode -->
<!-- wp:shortcode -->[rest_newsletter]<!-- /wp:shortcode -->
<?php
echo do_shortcode( (string) ob_get_clean() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- each shortcode escapes its output.
