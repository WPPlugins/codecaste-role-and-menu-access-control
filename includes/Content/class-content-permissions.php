<?php
/**
 * Content Permissions Definition & Mapping
 *
 * @package CodeCaste\RoleAccessManager\Content
 */

namespace CodeCaste\RoleAccessManager\Content;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * ContentPermissions class.
 */
class ContentPermissions {

	/**
	 * Map a content action to all associated primitive capability names for a post type.
	 *
	 * @param \WP_Post_Type $post_type
	 * @param string        $action
	 * @return string[] Array of primitive capability names.
	 */
	public static function map_action_to_caps( $post_type, $action ) {
		if ( ! is_object( $post_type ) || ! isset( $post_type->cap ) ) {
			return array();
		}

		$cap  = $post_type->cap;
		$caps = array();

		switch ( $action ) {
			case 'view':
				$caps[] = isset( $cap->read ) ? $cap->read : 'read';
				break;
			case 'create':
				$caps[] = isset( $cap->create_posts ) ? $cap->create_posts : $cap->edit_posts;
				break;
			case 'edit':
				$caps[] = isset( $cap->edit_posts ) ? $cap->edit_posts : 'edit_posts';
				break;
			case 'delete':
				$caps[] = isset( $cap->delete_posts ) ? $cap->delete_posts : 'delete_posts';
				break;
			case 'publish':
				$caps[] = isset( $cap->publish_posts ) ? $cap->publish_posts : 'publish_posts';
				if ( ! empty( $cap->edit_published_posts ) ) {
					$caps[] = $cap->edit_published_posts;
				}
				if ( ! empty( $cap->delete_published_posts ) ) {
					$caps[] = $cap->delete_published_posts;
				}
				break;
			case 'edit_others':
				$caps[] = isset( $cap->edit_others_posts ) ? $cap->edit_others_posts : 'edit_others_posts';
				break;
			case 'delete_others':
				$caps[] = isset( $cap->delete_others_posts ) ? $cap->delete_others_posts : 'delete_others_posts';
				break;
			case 'private':
				$caps[] = isset( $cap->read_private_posts ) ? $cap->read_private_posts : 'read_private_posts';
				if ( ! empty( $cap->edit_private_posts ) ) {
					$caps[] = $cap->edit_private_posts;
				}
				if ( ! empty( $cap->delete_private_posts ) ) {
					$caps[] = $cap->delete_private_posts;
				}
				break;
		}

		return array_values( array_filter( array_unique( $caps ) ) );
	}

	/**
	 * Map a content action to a post type's primary capability name.
	 *
	 * @param \WP_Post_Type $post_type
	 * @param string        $action
	 * @return string Capability name
	 */
	public static function map_action_to_cap( $post_type, $action ) {
		$caps = self::map_action_to_caps( $post_type, $action );
		return ! empty( $caps ) ? $caps[0] : '';
	}
}
