<?php
/**
 * Input Validator & Sanitizer
 *
 * @package CodeCaste\RoleAccessManager\Security
 */

namespace CodeCaste\RoleAccessManager\Security;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * InputValidator class.
 */
class InputValidator {

	/**
	 * Sanitize and validate role slug.
	 *
	 * @param string $slug
	 * @return string
	 */
	public static function sanitize_role_slug( $slug ) {
		$slug = strtolower( trim( (string) $slug ) );
		$slug = preg_replace( '/[^a-z0-9_-]/', '', $slug );
		return substr( $slug, 0, 50 );
	}

	/**
	 * Validate role slug pattern.
	 *
	 * @param string $slug
	 * @return bool
	 */
	public static function is_valid_role_slug( $slug ) {
		return (bool) preg_match( '/^[a-z0-9_-]{2,50}$/D', $slug );
	}

	/**
	 * Sanitize role display name.
	 *
	 * @param string $name
	 * @return string
	 */
	public static function sanitize_role_name( $name ) {
		return sanitize_text_field( trim( (string) $name ) );
	}

	/**
	 * Sanitize description text.
	 *
	 * @param string $description
	 * @return string
	 */
	public static function sanitize_description( $description ) {
		return sanitize_textarea_field( trim( (string) $description ) );
	}

	/**
	 * Validate a rule value: only 'allow', 'deny', or '' (inherit).
	 *
	 * @param string $value
	 * @return string
	 */
	public static function sanitize_rule_value( $value ) {
		$value = sanitize_key( $value );
		return in_array( $value, array( 'allow', 'deny' ), true ) ? $value : '';
	}

	/**
	 * Validate an array of role slugs.
	 *
	 * @param array $roles
	 * @return array
	 */
	public static function sanitize_role_slugs( $roles ) {
		if ( ! is_array( $roles ) ) {
			return array();
		}
		$clean = array();
		foreach ( $roles as $r ) {
			$slug = self::sanitize_role_slug( $r );
			if ( $slug && get_role( $slug ) ) {
				$clean[] = $slug;
			}
		}
		return array_unique( $clean );
	}
}
