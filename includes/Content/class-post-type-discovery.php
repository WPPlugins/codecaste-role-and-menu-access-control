<?php
/**
 * Post Type Discovery
 *
 * @package CodeCaste\RoleAccessManager\Content
 */

namespace CodeCaste\RoleAccessManager\Content;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * PostTypeDiscovery class.
 */
class PostTypeDiscovery {

	/**
	 * Internal post types that should not be managed directly by administrators.
	 */
	const EXCLUDED_POST_TYPES = array(
		'revision',
		'nav_menu_item',
		'custom_css',
		'customize_changeset',
		'oembed_cache',
		'user_request',
		'wp_block',
		'wp_template',
		'wp_template_part',
		'wp_navigation',
		'action_monitor',
	);

	/**
	 * Get manageable post types.
	 *
	 * @param bool $force_refresh
	 * @return array Array of \WP_Post_Type objects keyed by post type name.
	 */
	public function get( $force_refresh = false ) {
		$all_types = get_post_types( array(), 'objects' );
		$filtered = array();

		foreach ( $all_types as $slug => $post_type ) {
			// Skip internal post types
			if ( in_array( $slug, self::EXCLUDED_POST_TYPES, true ) ) {
				continue;
			}

			// Include if show_ui is true, or if it is standard public type
			if ( ! empty( $post_type->show_ui ) || ! empty( $post_type->public ) || in_array( $slug, array( 'post', 'page' ), true ) ) {
				$filtered[ $slug ] = $post_type;
			}
		}

		return $filtered;
	}

}
