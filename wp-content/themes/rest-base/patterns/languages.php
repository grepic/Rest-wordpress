<?php
/**
 * Title: Language switcher
 * Slug: rest-base/languages
 * Inserter: no
 *
 * @package Grepic\RestBase
 */

if ( function_exists( 'rest_multilingual_switcher' ) ) {
	echo '<!-- wp:html -->' . rest_multilingual_switcher() . '<!-- /wp:html -->'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the function.
}
