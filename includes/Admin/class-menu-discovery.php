<?php
/**
 * Admin Menu Discovery
 *
 * @package CodeCaste\RoleAccessManager\Admin
 */

namespace CodeCaste\RoleAccessManager\Admin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * MenuDiscovery class.
 */
class MenuDiscovery {

	/**
	 * Cache key.
	 */
	const TRANSIENT_KEY = 'durmac_menus';

	/**
	 * Per-request copy of the discovered menu tree.
	 *
	 * MenuPermissions calls get( true ) on admin_menu — before access rules
	 * remove denied parents — so this snapshot still contains every registered
	 * parent/child pair for the current user. AdminAccess runs later on
	 * admin_init, after $menu has been filtered; without this snapshot a cold
	 * transient would rebuild from the filtered menu and a denied parent would
	 * no longer protect its child screens.
	 *
	 * @var array|null
	 */
	private static $request_cache = null;

	/**
	 * Discover registered WordPress admin menus and submenus.
	 *
	 * @param bool $force_refresh
	 * @return array Hierarchical array of menus and their submenus.
	 */
	public function get( $force_refresh = false ) {
		if ( ! $force_refresh ) {
			if ( null !== self::$request_cache ) {
				return self::$request_cache;
			}
			$cached = get_transient( self::TRANSIENT_KEY );
			if ( is_array( $cached ) && ! empty( $cached ) ) {
				self::$request_cache = $cached;
				return $cached;
			}
		}

		global $menu, $submenu;

		$discovered = array();

		if ( ! is_array( $menu ) ) {
			return $discovered;
		}

		// Sort preserving menu positions
		$menu_sorted = $menu;
		ksort( $menu_sorted );

		foreach ( $menu_sorted as $position => $item ) {
			if ( empty( $item[2] ) ) {
				continue;
			}

			// Clean menu title (strip notification bubbles like "<span class="awaiting-mod">3</span>").
			// Non-greedy so text between two spans is not swallowed.
			$raw_title = isset( $item[0] ) ? $item[0] : '';
			$clean_title = trim( wp_strip_all_tags( preg_replace( '/<span\b[^>]*>.*?<\/span>/is', '', $raw_title ) ) );
			if ( empty( $clean_title ) ) {
				$clean_title = $item[2];
			}

			$parent_slug = $item[2];
			$required_cap = isset( $item[1] ) ? $item[1] : '';

			$discovered[ $parent_slug ] = array(
				'title'        => $clean_title,
				'slug'         => $parent_slug,
				'position'     => $position,
				'required_cap' => $required_cap,
				'children'     => array(),
			);

			// Submenus
			if ( isset( $submenu[ $parent_slug ] ) && is_array( $submenu[ $parent_slug ] ) ) {
				$sub_sorted = $submenu[ $parent_slug ];
				ksort( $sub_sorted );

				foreach ( $sub_sorted as $sub_pos => $sub_item ) {
					if ( empty( $sub_item[2] ) ) {
						continue;
					}

					$raw_sub_title = isset( $sub_item[0] ) ? $sub_item[0] : '';
					$clean_sub_title = trim( wp_strip_all_tags( preg_replace( '/<span\b[^>]*>.*?<\/span>/is', '', $raw_sub_title ) ) );
					if ( empty( $clean_sub_title ) ) {
						$clean_sub_title = $sub_item[2];
					}

					$sub_slug = $sub_item[2];

					$discovered[ $parent_slug ]['children'][ $sub_slug ] = array(
						'title'        => $clean_sub_title,
						'slug'         => $sub_slug,
						'position'     => $sub_pos,
						'required_cap' => isset( $sub_item[1] ) ? $sub_item[1] : '',
						'parent'       => $parent_slug,
					);
				}
			}
		}

		// Cache for 15 minutes — but only for a user who sees the complete menu.
		// WordPress only registers menu items the current user natively can
		// access, so a filtered $menu cached site-wide would hide menus from
		// administrators and make rule saves silently drop valid slugs.
		// Plugin managers are always administrators (can_manage() enforces
		// that), but per-user restrictions can still strip capabilities and
		// therefore menu items — so a restricted user must not write the cache.
		$can_see_full_menu = \CodeCaste\RoleAccessManager\Security\AccessValidator::can_manage()
			&& empty( get_user_meta( get_current_user_id(), \CodeCaste\RoleAccessManager\Roles\UserRestrictions::META_KEY, true ) );
		if ( ! empty( $discovered ) && $can_see_full_menu ) {
			set_transient( self::TRANSIENT_KEY, $discovered, 15 * MINUTE_IN_SECONDS );
		}

		self::$request_cache = $discovered;
		return $discovered;
	}

	/**
	 * Invalidate cache and rediscover.
	 *
	 * @return array
	 */
	public function refresh() {
		delete_transient( self::TRANSIENT_KEY );
		self::$request_cache = null;
		return $this->get( true );
	}
}
