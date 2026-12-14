<?php
/**
 * Role Cloner
 *
 * @package CodeCaste\RoleAccessManager\Roles
 */

namespace CodeCaste\RoleAccessManager\Roles;

use CodeCaste\RoleAccessManager\Security\InputValidator;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * RoleCloner class.
 */
class RoleCloner {

	/**
	 * Clone an existing role into a new custom role.
	 *
	 * @param string $source_slug
	 * @param string $target_slug
	 * @param string $target_name
	 * @param string $description
	 * @return string|\WP_Error Target slug on success, WP_Error on failure.
	 */
	public function clone_role( $source_slug, $target_slug, $target_name, $description = '' ) {
		$source_slug = sanitize_key( $source_slug );
		$raw_target  = trim( (string) $target_slug );
		$target_name = InputValidator::sanitize_role_name( $target_name );
		$description = InputValidator::sanitize_description( $description );

		if ( ! InputValidator::is_valid_role_slug( $raw_target ) ) {
			return new \WP_Error(
				'invalid_target_slug',
				__( 'The internal ID can only use lowercase letters, numbers, dashes and underscores (2 to 50 characters).', 'codecaste-role-and-menu-access-control' )
			);
		}

		$target_slug = InputValidator::sanitize_role_slug( $raw_target );

		if ( empty( $target_name ) ) {
			return new \WP_Error(
				'invalid_target_name',
				__( 'Please provide a valid role name.', 'codecaste-role-and-menu-access-control' )
			);
		}

		if ( get_role( $target_slug ) ) {
			return new \WP_Error(
				'role_exists',
				sprintf(
					/* translators: %s: The duplicate internal ID. */
					__( 'A user type with the internal ID "%s" already exists.', 'codecaste-role-and-menu-access-control' ),
					esc_html( $target_slug )
				)
			);
		}

		$source_role = get_role( $source_slug );
		if ( ! $source_role ) {
			return new \WP_Error(
				'source_role_not_found',
				__( 'Source role for cloning was not found.', 'codecaste-role-and-menu-access-control' )
			);
		}

		// Copy source capabilities independently without referencing or altering the source role.
		$capabilities = is_array( $source_role->capabilities ) ? $source_role->capabilities : array();

		// Ensure basic read cap is granted.
		$capabilities['read'] = true;

		$created = add_role( $target_slug, $target_name, $capabilities );
		if ( ! $created ) {
			return new \WP_Error(
				'clone_failed',
				__( 'Failed to create cloned role in WordPress.', 'codecaste-role-and-menu-access-control' )
			);
		}

		// Track as custom role.
		$custom_roles = get_option( 'durmac_custom_roles', array() );
		if ( ! is_array( $custom_roles ) ) {
			$custom_roles = array();
		}
		if ( ! in_array( $target_slug, $custom_roles, true ) ) {
			$custom_roles[] = $target_slug;
			update_option( 'durmac_custom_roles', $custom_roles, false );
		}

		// Save description.
		if ( ! empty( $description ) ) {
			$descriptions = get_option( 'durmac_role_descriptions', array() );
			if ( ! is_array( $descriptions ) ) {
				$descriptions = array();
			}
			$descriptions[ $target_slug ] = $description;
			update_option( 'durmac_role_descriptions', $descriptions, false );
		}

		// Clone plugin-managed rules from source if available.
		$rules = get_option( 'durmac_rules', array() );
		if ( is_array( $rules ) ) {
			$updated = false;
			foreach ( array( 'content', 'menus', 'plugins' ) as $domain ) {
				if ( isset( $rules[ $domain ][ $source_slug ] ) ) {
					$rules[ $domain ][ $target_slug ] = $rules[ $domain ][ $source_slug ];
					$updated = true;
				}
			}
			if ( $updated ) {
				update_option( 'durmac_rules', $rules, false );
			}
		}

		return $target_slug;
	}
}
