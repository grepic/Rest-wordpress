<?php
/**
 * Title: Venue page sections
 * Slug: rest-base/venue-sections
 * Description: The same headings, in the same order, on every venue page.
 * Inserter: no
 *
 * @package Grepic\RestBase
 */

$rest_sections = array(
	array( 'info', __( 'Visit us', 'rest-base' ), '[rest_today][rest_venue_info][rest_order]' ),
	array( 'menu', __( 'Today’s menu', 'rest-base' ), '[rest_menus kind="daily" show="full"]' ),
	array( 'menus', __( 'Menus', 'rest-base' ), '[rest_menus]' ),
	array( 'book', '', '[rest_reservation title="' . esc_attr__( 'Book a table', 'rest-base' ) . '"]' ),
	array( 'events', '', '[rest_events venue="current" title="' . esc_attr__( 'Coming up', 'rest-base' ) . '"]' ),
	array( 'vouchers', '', '[rest_vouchers venue="current" title="' . esc_attr__( 'Gift cards', 'rest-base' ) . '"]' ),
	array( 'catering', '', '[rest_catering venue="current" title="' . esc_attr__( 'Catering', 'rest-base' ) . '"]' ),
	array( 'spaces', '', '[rest_spaces venue="current" title="' . esc_attr__( 'Private dining & events', 'rest-base' ) . '"]' ),
	array( 'reviews', '', '[rest_reviews venue="current" title="' . esc_attr__( 'What guests say', 'rest-base' ) . '"]' ),
	array( 'rewards', '', '[rest_loyalty]' ),
	array( 'apartments', '', '[rest_apartments title="' . esc_attr__( 'Stay with us', 'rest-base' ) . '"]' ),
	array( 'more', '', '[rest_other_venues title="' . esc_attr__( 'Discover our other venues', 'rest-base' ) . '"]' ),
);
foreach ( $rest_sections as $rest_s ) :
	?>
<!-- wp:group {"className":"rest-section rest-section-<?php echo esc_attr( $rest_s[0] ); ?>","style":{"spacing":{"padding":{"top":"2.5rem","bottom":"2.5rem"}}},"layout":{"type":"constrained"}} -->
<div class="wp-block-group rest-section rest-section-<?php echo esc_attr( $rest_s[0] ); ?>" id="<?php echo esc_attr( $rest_s[0] ); ?>" style="padding-top:2.5rem;padding-bottom:2.5rem">
	<?php if ( $rest_s[1] ) : ?>
<!-- wp:heading -->
<h2 class="wp-block-heading"><?php echo esc_html( $rest_s[1] ); ?></h2>
<!-- /wp:heading -->
	<?php endif; ?>
<!-- wp:shortcode --><?php echo $rest_s[2]; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static shortcode text. ?><!-- /wp:shortcode -->
</div>
<!-- /wp:group -->
	<?php
endforeach;
