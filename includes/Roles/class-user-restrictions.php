<?php
/**
 * Per-user restrictions.
 *
 * Reduce-only: a restriction can take capabilities away from one user but never grants any.
 *
 * @package CodeCaste\RoleAccessManager\Roles
 */

namespace CodeCaste\RoleAccessManager\Roles;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class UserRestrictions
 */
class UserRestrictions {

	const META_KEY = '_durmac_user_restrictions';

	/**
	 * Register hooks.
	 */
	public function register() {
		// Late priority so a restriction wins over any grant made by other filters.
		add_filter( 'user_has_cap', array( $this, 'filter_user_has_cap' ), 99, 4 );
	}

	/**
	 * Restriction groups: key => label, description, capabilities removed.
	 *
	 * @return array
	 */
	public function get_available_restrictions() {
		return array(
			'install_plugins'  => array(
				'label'       => __( 'Install Plugins', 'codecaste-role-and-menu-access-control' ),
				'description' => __( 'Prevent this user from installing new plugins.', 'codecaste-role-and-menu-access-control' ),
				'caps'        => array( 'install_plugins', 'upload_plugins' ),
			),
			'activate_plugins' => array(
				'label'       => __( 'Activate Plugins', 'codecaste-role-and-menu-access-control' ),
				'description' => __( 'Prevent this user from activating or deactivating plugins.', 'codecaste-role-and-menu-access-control' ),
				'caps'        => array( 'activate_plugins', 'activate_plugin', 'deactivate_plugins', 'deactivate_plugin' ),
			),
			'delete_plugins'   => array(
				'label'       => __( 'Delete Plugins', 'codecaste-role-and-menu-access-control' ),
				'description' => __( 'Prevent this user from deleting installed plugins.', 'codecaste-role-and-menu-access-control' ),
				'caps'        => array( 'delete_plugins' ),
			),
			'update_plugins'   => array(
				'label'       => __( 'Update Plugins', 'codecaste-role-and-menu-access-control' ),
				'description' => __( 'Prevent this user from updating plugins.', 'codecaste-role-and-menu-access-control' ),
				'caps'        => array( 'update_plugins' ),
			),
			'edit_themes'      => array(
				'label'       => __( 'Edit / Switch Themes', 'codecaste-role-and-menu-access-control' ),
				'description' => __( 'Prevent this user from switching, installing, editing or deleting themes.', 'codecaste-role-and-menu-access-control' ),
				'caps'        => array( 'switch_themes', 'edit_themes', 'install_themes', 'delete_themes' ),
			),
			'manage_users'     => array(
				'label'       => __( 'Manage Users', 'codecaste-role-and-menu-access-control' ),
				'description' => __( 'Prevent this user from creating, editing, deleting or changing the role of users.', 'codecaste-role-and-menu-access-control' ),
				'caps'        => array( 'create_users', 'edit_users', 'delete_users', 'promote_users', 'remove_users' ),
			),
		);
	}

	/**
	 * Saved restrictions of a user.
	 *
	 * @param int $user_id User ID.
	 * @return array key => true
	 */
	public function get_user_restrictions( $user_id ) {
		$saved = get_user_meta( absint( $user_id ), self::META_KEY, true );
		return is_array( $saved ) ? $saved : array();
	}

	/**
	 * Save restrictions (only known groups are kept; none selected removes the meta).
	 *
	 * @param int   $user_id User ID.
	 * @param array $input   Posted checkbox values.
	 */
	public function save_user_restrictions( $user_id, array $input ) {
		$user_id = absint( $user_id );
		$clean   = array();

		foreach ( array_keys( $this->get_available_restrictions() ) as $key ) {
			if ( ! empty( $input[ $key ] ) ) {
				$clean[ $key ] = true;
			}
		}

		if ( empty( $clean ) ) {
			delete_user_meta( $user_id, self::META_KEY );
		} else {
			update_user_meta( $user_id, self::META_KEY, $clean );
		}
	}

	/**
	 * Remove the restricted capabilities from a user.
	 *
	 * @param array    $allcaps All capabilities of the user.
	 * @param array    $caps    Required primitive capabilities.
	 * @param array    $args    Arguments.
	 * @param \WP_User $user    The user.
	 * @return array
	 */
	public function filter_user_has_cap( $allcaps, $caps, $args, $user ) {
		if ( ! $user instanceof \WP_User || empty( $user->ID ) ) {
			return $allcaps;
		}

		$restrictions = $this->get_user_restrictions( $user->ID );
		if ( empty( $restrictions ) ) {
			return $allcaps;
		}

		$available = $this->get_available_restrictions();
		foreach ( $restrictions as $key => $is_restricted ) {
			if ( ! $is_restricted || ! isset( $available[ $key ] ) ) {
				continue;
			}
			foreach ( $available[ $key ]['caps'] as $cap ) {
				$allcaps[ $cap ] = false;
			}
		}

		return $allcaps;
	}
}
