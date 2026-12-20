<?php
/**
 * Title: Footer: brand, links, newsletter and legal links
 * Slug: rest-base/footer
 * Inserter: no
 *
 * @package Grepic\RestBase
 */

$rest_name  = get_bloginfo( 'name' );
$rest_kind  = '';
$rest_place = $rest_name;
?>
<!-- wp:group {"tagName":"footer","className":"k-footer","layout":{"type":"default"}} -->
<footer class="wp-block-group k-footer"><!-- wp:html -->
<div class="k-wrap k-footer-grid"><div><a class="k-brand" href="<?php echo esc_url( home_url( '/' ) ); ?>"><span class="k-emblem" aria-hidden="true"><?php echo esc_html( mb_substr( (string) preg_replace( '/^the\s+/i', '', $rest_place ), 0, 1 ) ); ?></span><span>
<?php
if ( $rest_kind ) :
	?>
	<small><?php echo esc_html( $rest_kind ); ?></small><?php endif; ?><strong><?php echo esc_html( $rest_place ); ?></strong></span></a></div>
<nav aria-labelledby="f-visit"><h2 id="f-visit"><?php esc_html_e( 'Visit us', 'rest-base' ); ?></h2><ul>
<li><a href="<?php echo esc_url( home_url( '/menu/' ) ); ?>"><?php esc_html_e( 'Menu', 'rest-base' ); ?></a></li>
<li><a href="<?php echo esc_url( home_url( '/#events' ) ); ?>"><?php esc_html_e( 'Events', 'rest-base' ); ?></a></li>
<li><a href="<?php echo esc_url( home_url( '/#vouchers' ) ); ?>"><?php esc_html_e( 'Gift cards', 'rest-base' ); ?></a></li>
<li><a href="<?php echo esc_url( home_url( '/#rest-request' ) ); ?>"><?php esc_html_e( 'Book a table', 'rest-base' ); ?></a></li>
</ul></nav>
<nav aria-labelledby="f-site"><h2 id="f-site"><?php esc_html_e( 'This site', 'rest-base' ); ?></h2><ul>
<li><a href="<?php echo esc_url( home_url( '/accessibility/' ) ); ?>"><?php esc_html_e( 'Accessibility', 'rest-base' ); ?></a></li>
<li><a href="<?php echo esc_url( home_url( '/privacy-policy/' ) ); ?>"><?php esc_html_e( 'Privacy', 'rest-base' ); ?></a></li>
<li><a href="<?php echo esc_url( home_url( '/contact/' ) ); ?>"><?php esc_html_e( 'Contact', 'rest-base' ); ?></a></li>
</ul></nav></div>
<!-- /wp:html -->
<!-- wp:group {"className":"k-wrap k-footer-extras","layout":{"type":"default"}} -->
<div class="wp-block-group k-wrap k-footer-extras"><!-- wp:pattern {"slug":"rest-base/footer-extras"} /--></div>
<!-- /wp:group -->
<!-- wp:html -->
<div class="k-footer-bottom"><div class="k-wrap"><p>&copy; <?php echo esc_html( wp_date( 'Y' ) . ' ' . $rest_name ); ?></p></div></div>
<!-- /wp:html --></footer>
<!-- /wp:group -->
