<?php
/**
 * Title: Header: utility bar, brand, menu, search and the main task
 * Slug: rest-base/header
 * Inserter: no
 *
 * @package Grepic\RestBase
 */

$rest_name  = get_bloginfo( 'name' );
$rest_kind  = '';
$rest_place = $rest_name;
?>
<!-- wp:group {"className":"k-util","layout":{"type":"default"}} -->
<div class="wp-block-group k-util"><!-- wp:group {"className":"k-wrap","layout":{"type":"default"}} -->
<div class="wp-block-group k-wrap"><!-- wp:paragraph -->
<p><?php echo esc_html( get_bloginfo( 'description' ) ); ?></p>
<!-- /wp:paragraph -->
<!-- wp:pattern {"slug":"rest-base/languages"} /--></div>
<!-- /wp:group --></div>
<!-- /wp:group -->
<!-- wp:group {"tagName":"header","className":"k-header","layout":{"type":"default"}} -->
<header class="wp-block-group k-header"><!-- wp:group {"className":"k-wrap","layout":{"type":"default"}} -->
<div class="wp-block-group k-wrap"><!-- wp:html -->
<a class="k-brand" href="<?php echo esc_url( home_url( '/' ) ); ?>"><span class="k-emblem" aria-hidden="true"><?php echo esc_html( mb_substr( (string) preg_replace( '/^the\s+/i', '', $rest_place ), 0, 1 ) ); ?></span><span>
<?php
if ( $rest_kind ) :
	?>
	<small><?php echo esc_html( $rest_kind ); ?></small><?php endif; ?><strong><?php echo esc_html( $rest_place ); ?></strong></span></a>
<!-- /wp:html -->
<!-- wp:navigation {"ariaLabel":"Main","overlayMenu":"mobile","className":"k-nav"} /-->
<!-- wp:search {"label":"<?php esc_attr_e( 'Search this site', 'rest-base' ); ?>","showLabel":false,"buttonText":"<?php esc_attr_e( 'Search', 'rest-base' ); ?>","buttonPosition":"button-only","buttonUseIcon":true,"className":"k-search-mini"} /-->
<!-- wp:html -->
<a class="k-btn" href="<?php echo esc_url( home_url( '/#rest-request' ) ); ?>"><?php esc_html_e( 'Book a table', 'rest-base' ); ?></a>
<!-- /wp:html --></div>
<!-- /wp:group --></header>
<!-- /wp:group -->
