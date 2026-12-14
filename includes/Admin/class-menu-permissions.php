<?php
/**
 * Admin Menu Permissions & Hierarchy Filter
 *
 * @package CodeCaste\RoleAccessManager\Admin
 */

namespace CodeCaste\RoleAccessManager\Admin;

use CodeCaste\RoleAccessManager\Core\PermissionEngine;
use CodeCaste\RoleAccessManager\Security\AccessValidator;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * MenuPermissions class.
 */
class MenuPermissions {

	/**
	 * @var PermissionEngine
	 */
	private $engine;

	/**
	 * Constructor.
	 *
	 * @param PermissionEngine $engine
	 */
	public function __construct( PermissionEngine $engine ) {
		$this->engine = $engine;
	}

	/**
	 * Filter admin menu and submenus based on visibility rules.
	 */
	public function filter_admin_menus() {
		$user = wp_get_current_user();
		if ( ! $user || AccessValidator::is_administrator( $user ) ) {
			return;
		}

		global $menu, $submenu;

		if ( ! is_array( $menu ) ) {
			return;
		}

		// Save the registered hierarchy before access rules remove parent menus.
		( new MenuDiscovery() )->get( true );

		foreach ( $menu as $menu_key => $item ) {
			if ( empty( $item[2] ) ) {
				continue;
			}

			$parent_slug = $item[2];

			// 1. Check parent explicit visibility and access rules
			$parent_allowed_view   = $this->engine->resolve( 'menu', $parent_slug, 'visibility', null, $user );
			$parent_allowed_access = $this->engine->resolve( 'menu', $parent_slug, 'access', null, $user );
			$parent_denied         = ( false === $parent_allowed_view || false === $parent_allowed_access );

			// Check if any distinct child submenu is explicitly allowed when parent is denied.
			$first_allowed_child = '';
			if ( $parent_denied && isset( $submenu[ $parent_slug ] ) && is_array( $submenu[ $parent_slug ] ) ) {
				foreach ( $submenu[ $parent_slug ] as $sub_item ) {
					if ( empty( $sub_item[2] ) || $sub_item[2] === $parent_slug ) {
						continue;
					}
					$c_slug = $sub_item[2];
					$c_view = $this->engine->resolve( 'menu', $c_slug, 'visibility', false, $user );
					$c_acc  = $this->engine->resolve( 'menu', $c_slug, 'access', null, $user );
					if ( true === $c_view && false !== $c_acc ) {
						$first_allowed_child = $c_slug;
						break;
					}
				}
			}

			// If parent is denied and has no explicitly allowed child, remove the whole parent menu.
			if ( $parent_denied && '' === $first_allowed_child ) {
				remove_menu_page( $parent_slug );
				continue;
			}

			// 2. Filter submenus
			$has_accessible_child = false;
			$total_children       = 0;

			if ( isset( $submenu[ $parent_slug ] ) && is_array( $submenu[ $parent_slug ] ) ) {
				$total_children = count( $submenu[ $parent_slug ] );

				foreach ( $submenu[ $parent_slug ] as $sub_item ) {
					if ( empty( $sub_item[2] ) ) {
						continue;
					}

					$child_slug = $sub_item[2];

					$child_allowed_view   = $this->engine->resolve( 'menu', $child_slug, 'visibility', null, $user );
					$child_allowed_access = $this->engine->resolve( 'menu', $child_slug, 'access', null, $user );

					if ( false === $child_allowed_view || false === $child_allowed_access ) {
						remove_submenu_page( $parent_slug, $child_slug );
					} else {
						$has_accessible_child = true;
					}
				}
			}

			// If parent itself was denied, point the top-level link to the first allowed child.
			if ( $parent_denied && '' !== $first_allowed_child ) {
				$menu[ $menu_key ][2] = $first_allowed_child;
				if ( isset( $submenu[ $parent_slug ] ) ) {
					$submenu[ $first_allowed_child ] = $submenu[ $parent_slug ];
					unset( $submenu[ $parent_slug ] );
				}
				continue;
			}

			// 3. Section 5.4: If all submenus are restricted/hidden, hide parent automatically unless explicitly allowed
			if ( $total_children > 0 && ! $has_accessible_child ) {
				$parent_explicit_allow = $this->engine->resolve( 'menu', $parent_slug, 'visibility', false, $user );
				if ( true !== $parent_explicit_allow ) {
					remove_menu_page( $parent_slug );
				}
			}
		}
	}
}
