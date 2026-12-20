<?php
/**
 * Title: Header actions (vouchers and reservations)
 * Slug: rest-base/header-actions
 * Inserter: no
 *
 * @package Grepic\RestBase
 */

?>
<!-- wp:html -->
<nav class="rest-actions" aria-label="<?php esc_attr_e( 'Quick actions', 'rest-base' ); ?>">
	<a class="rest-button" href="<?php echo esc_url( home_url( '/#rest-request' ) ); ?>"><?php esc_html_e( 'Book a table', 'rest-base' ); ?></a>
	<a class="rest-button" style="background:var(--wp--preset--color--accent)" href="<?php echo esc_url( home_url( '/#vouchers' ) ); ?>"><?php esc_html_e( 'Gift vouchers', 'rest-base' ); ?></a>
</nav>
<!-- /wp:html -->
