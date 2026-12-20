<?php
/**
 * Title: Home page: hero, tasks, news, events and figures
 * Slug: rest-base/home
 * Inserter: no
 *
 * @package Grepic\RestBase
 */

?>
<!-- wp:group {"tagName":"section","className":"k-hero","layout":{"type":"default"}} -->
<section class="wp-block-group k-hero"><!-- wp:html -->
<div class="k-hero-art" aria-hidden="true"></div>
<!-- /wp:html -->
<!-- wp:group {"className":"k-wrap k-hero-inner","layout":{"type":"default"}} -->
<div class="wp-block-group k-wrap k-hero-inner"><!-- wp:group {"className":"k-hero-text","layout":{"type":"default"}} -->
<div class="wp-block-group k-hero-text"><!-- wp:paragraph {"className":"k-eyebrow"} -->
<p class="k-eyebrow"><?php echo esc_html( get_bloginfo( 'name' ) ); ?></p>
<!-- /wp:paragraph -->
<!-- wp:heading {"level":1} -->
<h1 class="wp-block-heading"><?php echo esc_html( get_bloginfo( 'name' ) ); ?></h1>
<!-- /wp:heading -->
<!-- wp:paragraph {"className":"k-lead"} -->
<p class="k-lead"><?php echo esc_html( get_bloginfo( 'description' ) ); ?></p>
<!-- /wp:paragraph -->
<!-- wp:html -->
<p class="k-actions"><a class="k-btn" href="<?php echo esc_url( home_url( '/#rest-request' ) ); ?>"><?php esc_html_e( 'Book a table', 'rest-base' ); ?></a><a class="k-btn k-btn-ghost" href="<?php echo esc_url( home_url( '/menu/' ) ); ?>"><?php esc_html_e( 'See the menu', 'rest-base' ); ?></a></p>
<!-- /wp:html --></div>
<!-- /wp:group --></div>
<!-- /wp:group --></section>
<!-- /wp:group -->
