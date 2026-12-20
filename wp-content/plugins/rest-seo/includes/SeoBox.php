<?php
/**
 * "Search and sharing" box on every public content type: shows what was
 * filled in automatically and lets editors override title, description,
 * share image and indexing.
 *
 * @package Grepic\Rest
 */

namespace Grepic\Rest\Seo;

final class SeoBox {

	public static function boot(): void {
		add_action( 'add_meta_boxes', array( self::class, 'add' ) );
		add_action( 'save_post', array( self::class, 'save' ) );
	}

	public static function add(): void {
		foreach ( get_post_types( array( 'public' => true ) ) as $type ) {
			if ( 'attachment' === $type ) {
				continue;
			}
			add_meta_box( 'rest-seo', __( 'Search and sharing', 'rest-seo' ), array( self::class, 'render' ), $type, 'normal', 'low' );
		}
	}

	public static function render( \WP_Post $post ): void {
		wp_nonce_field( 'rest_seo_box', '_rest_seo_nonce' );
		$title = (string) get_post_meta( $post->ID, '_rest_seo_title', true );
		$desc  = (string) get_post_meta( $post->ID, '_rest_seo_description', true );
		$image = (int) get_post_meta( $post->ID, '_rest_seo_image', true );
		$auto  = 'auto-draft' === $post->post_status ? '' : Meta::description_for( $post );
		echo '<p class="description">' . esc_html__( 'Filled in automatically from the content. Type here only to change it.', 'rest-seo' ) . '</p>';
		printf( '<p><label for="rest-seo-title"><strong>%s</strong></label><br><input type="text" class="widefat" id="rest-seo-title" name="_rest_seo_title" value="%s" maxlength="70" placeholder="%s"></p>', esc_html__( 'Title in search results', 'rest-seo' ), esc_attr( $title ), esc_attr( get_the_title( $post ) ) );
		printf( '<p><label for="rest-seo-desc"><strong>%s</strong></label><br><textarea class="widefat" rows="2" id="rest-seo-desc" name="_rest_seo_description" maxlength="160" placeholder="%s">%s</textarea></p>', esc_html__( 'Description', 'rest-seo' ), esc_attr( $auto ), esc_textarea( $desc ) );
		printf( '<p><label for="rest-seo-image"><strong>%s</strong></label><br><input type="number" min="0" id="rest-seo-image" name="_rest_seo_image" value="%s"> <span class="description">%s</span></p>', esc_html__( 'Share image (media ID)', 'rest-seo' ), $image ? esc_attr( (string) $image ) : '', esc_html__( 'Empty: the featured image, the first image in the content, or a card made from the title.', 'rest-seo' ) );
		printf( '<p><label><input type="checkbox" name="_rest_seo_noindex" value="1" %s> %s</label></p>', checked( (bool) get_post_meta( $post->ID, '_rest_seo_noindex', true ), true, false ), esc_html__( 'Hide from search engines and the sitemap', 'rest-seo' ) );
	}

	public static function save( int $post_id ): void {
		if ( ! isset( $_POST['_rest_seo_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_rest_seo_nonce'] ) ), 'rest_seo_box' ) ) {
			return;
		}
		if ( wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		$values = array(
			'title'       => sanitize_text_field( wp_unslash( $_POST['_rest_seo_title'] ?? '' ) ),
			'description' => sanitize_textarea_field( wp_unslash( $_POST['_rest_seo_description'] ?? '' ) ),
			'image'       => absint( $_POST['_rest_seo_image'] ?? 0 ),
			'noindex'     => empty( $_POST['_rest_seo_noindex'] ) ? '' : '1',
		);
		foreach ( $values as $key => $value ) {
			if ( '' === $value || 0 === $value ) {
				delete_post_meta( $post_id, '_rest_seo_' . $key );
			} else {
				update_post_meta( $post_id, '_rest_seo_' . $key, $value );
			}
		}
	}
}
