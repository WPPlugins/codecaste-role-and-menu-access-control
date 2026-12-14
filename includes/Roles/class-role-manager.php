<?php
/**
 * Role Manager
 *
 * @package CodeCaste\RoleAccessManager\Roles
 */

namespace CodeCaste\RoleAccessManager\Roles;

use CodeCaste\RoleAccessManager\Security\AccessValidator;
use CodeCaste\RoleAccessManager\Security\InputValidator;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * RoleManager class.
 */
class RoleManager {

	/**
	 * Custom roles option key.
	 */
	const CUSTOM_ROLES_OPTION = 'durmac_custom_roles';

	/**
	 * Role descriptions option key.
	 */
	const DESCRIPTIONS_OPTION = 'durmac_role_descriptions';

	/**
	 * Standard WordPress built-in roles.
	 */
	const BUILTIN_ROLES = array( 'administrator', 'editor', 'author', 'contributor', 'subscriber' );

	/**
	 * @var RoleCloner
	 */
	private $cloner;

	/**
	 * @var UserRoleManager
	 */
	private $user_manager;

	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->cloner       = new RoleCloner();
		$this->user_manager = new UserRoleManager();
	}

	/**
	 * Get UserRoleManager instance.
	 *
	 * @return UserRoleManager
	 */
	public function user_manager() {
		return $this->user_manager;
	}

	/**
	 * Get RoleCloner instance.
	 *
	 * @return RoleCloner
	 */
	public function cloner() {
		return $this->cloner;
	}

	/**
	 * Retrieve all registered roles.
	 *
	 * @return array
	 */
	public function get_roles() {
		$wp_roles = wp_roles();
		return is_object( $wp_roles ) && isset( $wp_roles->roles ) ? $wp_roles->roles : array();
	}

	/**
	 * Retrieve a specific WP_Role.
	 *
	 * @param string $slug
	 * @return \WP_Role|null
	 */
	public function get_role( $slug ) {
		return get_role( sanitize_key( $slug ) );
	}

	/**
	 * Check if a role is a built-in WordPress core role.
	 *
	 * @param string $slug
	 * @return bool
	 */
	public function is_builtin( $slug ) {
		return in_array( sanitize_key( $slug ), self::BUILTIN_ROLES, true );
	}

	/**
	 * Check if a role is marked as custom.
	 *
	 * @param string $slug
	 * @return bool
	 */
	public function is_custom( $slug ) {
		$slug = sanitize_key( $slug );
		if ( $this->is_builtin( $slug ) ) {
			return false;
		}
		$custom = get_option( self::CUSTOM_ROLES_OPTION, array() );
		return is_array( $custom ) && in_array( $slug, $custom, true );
	}

	/**
	 * Mark a role as custom.
	 *
	 * @param string $slug
	 */
	public function mark_custom( $slug ) {
		$slug = sanitize_key( $slug );
		$custom = get_option( self::CUSTOM_ROLES_OPTION, array() );
		if ( ! is_array( $custom ) ) {
			$custom = array();
		}
		if ( ! in_array( $slug, $custom, true ) ) {
			$custom[] = $slug;
			update_option( self::CUSTOM_ROLES_OPTION, $custom, false );
		}
	}

	/**
	 * Unmark a custom role.
	 *
	 * @param string $slug
	 */
	public function unmark_custom( $slug ) {
		$slug = sanitize_key( $slug );
		$custom = get_option( self::CUSTOM_ROLES_OPTION, array() );
		if ( is_array( $custom ) ) {
			$custom = array_values( array_diff( $custom, array( $slug ) ) );
			update_option( self::CUSTOM_ROLES_OPTION, $custom, false );
		}
	}

	/**
	 * Get role description.
	 *
	 * @param string $slug
	 * @return string
	 */
	public function get_description( $slug ) {
		$descriptions = get_option( self::DESCRIPTIONS_OPTION, array() );
		return isset( $descriptions[ $slug ] ) ? $descriptions[ $slug ] : '';
	}

	/**
	 * Set role description.
	 *
	 * @param string $slug
	 * @param string $description
	 */
	public function set_description( $slug, $description ) {
		$slug = sanitize_key( $slug );
		$descriptions = get_option( self::DESCRIPTIONS_OPTION, array() );
		if ( ! is_array( $descriptions ) ) {
			$descriptions = array();
		}
		$descriptions[ $slug ] = InputValidator::sanitize_description( $description );
		update_option( self::DESCRIPTIONS_OPTION, $descriptions, false );
	}

	/**
	 * Create a new custom role.
	 *
	 * @param string $name
	 * @param string $slug
	 * @param string $description
	 * @param string $clone_from
	 * @return string|\WP_Error Slug on success or WP_Error.
	 */
	public function create( $name, $slug, $description = '', $clone_from = '' ) {
		$raw_slug    = trim( (string) $slug );
		$name        = InputValidator::sanitize_role_name( $name );
		$description = InputValidator::sanitize_description( $description );
		$clone_from  = sanitize_key( $clone_from );

		if ( empty( $name ) ) {
			return new \WP_Error( 'invalid_name', __( 'Please provide a valid role name.', 'codecaste-role-and-menu-access-control' ) );
		}

		if ( ! InputValidator::is_valid_role_slug( $raw_slug ) ) {
			return new \WP_Error(
				'invalid_slug',
				__( 'The internal ID can only use lowercase letters, numbers, dashes and underscores (2 to 50 characters).', 'codecaste-role-and-menu-access-control' )
			);
		}

		$slug = InputValidator::sanitize_role_slug( $raw_slug );

		if ( get_role( $slug ) ) {
			return new \WP_Error( 'role_exists', __( 'A user type with this internal ID already exists.', 'codecaste-role-and-menu-access-control' ) );
		}

		if ( ! empty( $clone_from ) ) {
			return $this->cloner->clone_role( $clone_from, $slug, $name, $description );
		}

		// Fresh custom role starts with basic read capability
		$caps = array( 'read' => true );
		$result = add_role( $slug, $name, $caps );
		if ( ! $result ) {
			return new \WP_Error( 'create_failed', __( 'Could not register role in WordPress.', 'codecaste-role-and-menu-access-control' ) );
		}

		$this->mark_custom( $slug );
		if ( ! empty( $description ) ) {
			$this->set_description( $slug, $description );
		}

		return $slug;
	}

	/**
	 * Update custom role name and description.
	 *
	 * @param string $slug
	 * @param string $name
	 * @param string $description
	 * @return bool|\WP_Error
	 */
	public function update( $slug, $name, $description = '' ) {
		$slug = sanitize_key( $slug );
		if ( ! get_role( $slug ) ) {
			return new \WP_Error( 'role_not_found', __( 'Role not found.', 'codecaste-role-and-menu-access-control' ) );
		}

		$name = InputValidator::sanitize_role_name( $name );
		if ( ! empty( $name ) && $this->is_custom( $slug ) ) {
			$wp_roles     = wp_roles();
			$current_name = isset( $wp_roles->roles[ $slug ]['name'] ) ? $wp_roles->roles[ $slug ]['name'] : '';
			if ( isset( $wp_roles->roles[ $slug ] ) && $current_name !== $name ) {
				$wp_roles->roles[ $slug ]['name'] = $name;
				$wp_roles->role_names[ $slug ]    = $name;
				update_option( $wp_roles->role_key, $wp_roles->roles );
			}
		}

		$this->set_description( $slug, $description );
		return true;
	}

	/**
	 * Copy base WordPress capabilities from another role onto an existing non-administrator role.
	 *
	 * @param string $target_slug Role to update.
	 * @param string $source_slug Role to copy capabilities from.
	 * @return bool
	 */
	public function copy_capabilities_from( $target_slug, $source_slug ) {
		$target_slug = sanitize_key( $target_slug );
		$source_slug = sanitize_key( $source_slug );
		if ( '' === $target_slug || '' === $source_slug || 'administrator' === $target_slug || $target_slug === $source_slug ) {
			return false;
		}

		$source_role = get_role( $source_slug );
		$target_role = get_role( $target_slug );
		if ( ! $source_role || ! $target_role ) {
			return false;
		}

		$new_caps = array( 'read' => true );
		foreach ( (array) $source_role->capabilities as $cap => $grant ) {
			if ( true === $grant ) {
				$new_caps[ sanitize_key( $cap ) ] = true;
			}
		}

		$wp_roles = wp_roles();
		if ( isset( $wp_roles->roles[ $target_slug ] ) ) {
			$wp_roles->roles[ $target_slug ]['capabilities'] = $new_caps;
			update_option( $wp_roles->role_key, $wp_roles->roles );
			$target_role->capabilities = $new_caps;
			return true;
		}

		return false;
	}

	/**
	 * Delete a custom role with safeguards.
	 *
	 * @param string $slug
	 * @param string $reassign_to
	 * @return bool|\WP_Error
	 */
	public function delete( $slug, $reassign_to = '' ) {
		$slug = sanitize_key( $slug );

		if ( $this->is_builtin( $slug ) ) {
			return new \WP_Error(
				'builtin_role_protected',
				__( 'Default user types cannot be deleted.', 'codecaste-role-and-menu-access-control' )
			);
		}

		if ( ! $this->is_custom( $slug ) ) {
			return new \WP_Error(
				'not_custom_role',
				__( 'Only custom roles can be deleted.', 'codecaste-role-and-menu-access-control' )
			);
		}

		if ( ! get_role( $slug ) ) {
			return new \WP_Error( 'role_not_found', __( 'Role does not exist.', 'codecaste-role-and-menu-access-control' ) );
		}

		if ( ! \CodeCaste\RoleAccessManager\Security\AccessValidator::can_manage_role( $slug ) ) {
			return new \WP_Error(
				'forbidden_role',
				__( 'You can only change user types that have the same or fewer powers than yours.', 'codecaste-role-and-menu-access-control' )
			);
		}

		$user_count = $this->user_manager->count_users( $slug );
		if ( $user_count > 0 ) {
			$reassign_to = sanitize_key( $reassign_to );
			if ( empty( $reassign_to ) || ! get_role( $reassign_to ) ) {
				return new \WP_Error(
					'reassign_required',
					sprintf(
						/* translators: %d: Number of users assigned to the user type. */
						__( 'This user type has %d user(s). Choose another user type to move them to before deleting.', 'codecaste-role-and-menu-access-control' ),
						$user_count
					)
				);
			}

			if ( $reassign_to === $slug ) {
				return new \WP_Error( 'invalid_reassign', __( 'Cannot reassign users to the role being deleted.', 'codecaste-role-and-menu-access-control' ) );
			}

			if ( ! \CodeCaste\RoleAccessManager\Security\AccessValidator::can_manage_role( $reassign_to ) ) {
				return new \WP_Error(
					'forbidden_reassign',
					__( 'You cannot move people to that user type because it has more powers than yours.', 'codecaste-role-and-menu-access-control' )
				);
			}

			// Safely reassign users
			$reassigned = $this->user_manager->reassign_users( $slug, $reassign_to );
			if ( is_wp_error( $reassigned ) ) {
				return $reassigned;
			}
		}

		// Remove the role
		remove_role( $slug );
		$this->unmark_custom( $slug );

		// Clean up stored descriptions
		$descriptions = get_option( self::DESCRIPTIONS_OPTION, array() );
		if ( isset( $descriptions[ $slug ] ) ) {
			unset( $descriptions[ $slug ] );
			update_option( self::DESCRIPTIONS_OPTION, $descriptions, false );
		}

		// Clean up rules for this role
		$rules = get_option( 'durmac_rules', array() );
		if ( is_array( $rules ) ) {
			foreach ( array( 'content', 'menus', 'plugins' ) as $domain ) {
				if ( isset( $rules[ $domain ][ $slug ] ) ) {
					unset( $rules[ $domain ][ $slug ] );
				}
			}
			update_option( 'durmac_rules', $rules, false );
		}

		// Clean up capability tracking for this role.
		foreach ( array( 'durmac_managed_capabilities', 'durmac_capability_baseline' ) as $opt ) {
			$tracked = get_option( $opt, array() );
			if ( is_array( $tracked ) && isset( $tracked[ $slug ] ) ) {
				unset( $tracked[ $slug ] );
				update_option( $opt, $tracked, false );
			}
		}

		// Clean up rule history for this role.
		$history = get_option( 'durmac_rule_history', array() );
		if ( is_array( $history ) && ! empty( $history ) ) {
			$history = array_values(
				array_filter(
					$history,
					function ( $entry ) use ( $slug ) {
						return ! isset( $entry['role'] ) || $entry['role'] !== $slug;
					}
				)
			);
			update_option( 'durmac_rule_history', $history, false );
		}

		return true;
	}
}
