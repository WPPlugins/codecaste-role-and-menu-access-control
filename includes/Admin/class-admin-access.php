<?php
/**
 * Server-Side Admin Screen Access Enforcement
 *
 * @package CodeCaste\RoleAccessManager\Admin
 */

namespace CodeCaste\RoleAccessManager\Admin;

use CodeCaste\RoleAccessManager\Core\PermissionEngine;
use CodeCaste\RoleAccessManager\Security\AccessValidator;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
// phpcs:disable WordPress.Security.NonceVerification.Recommended

/**
 * AdminAccess class.
 */
class AdminAccess {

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
	 * Enforce server-side URL access restrictions on admin requests.
	 */
	public function enforce_screen_access() {
		// Do not block AJAX or non-admin requests
		if ( wp_doing_ajax() || ! is_admin() ) {
			return;
		}

		$user = wp_get_current_user();
		if ( ! $user || AccessValidator::is_administrator( $user ) ) {
			return;
		}

		global $pagenow;

		// 1. Identify requested menu slug
		$candidates = array();

		// Custom plugin / menu page slug via ?page=
		$page_slug = '';
		if ( ! empty( $_GET['page'] ) ) {
			$page_slug    = sanitize_text_field( wp_unslash( $_GET['page'] ) );
			$candidates[] = $page_slug;
			$candidates[] = 'admin.php?page=' . $page_slug;
			if ( $pagenow && 'admin.php' !== $pagenow ) {
				$candidates[] = $pagenow . '?page=' . $page_slug;
			}
		}

		$post_type = ! empty( $_GET['post_type'] ) ? sanitize_key( wp_unslash( $_GET['post_type'] ) ) : '';
		$taxonomy  = ! empty( $_GET['taxonomy'] ) ? sanitize_key( wp_unslash( $_GET['taxonomy'] ) ) : '';

		// Post type context (e.g. edit.php?post_type=page). The default "post" type uses the bare file name.
		if ( '' !== $post_type && 'post' !== $post_type && $pagenow && post_type_exists( $post_type ) ) {
			$candidates[] = $pagenow . '?post_type=' . $post_type;
		}

		// Taxonomy context (e.g. edit-tags.php?taxonomy=category).
		if ( '' !== $taxonomy && $pagenow && taxonomy_exists( $taxonomy ) ) {
			$candidates[] = $pagenow . '?taxonomy=' . $taxonomy;
			if ( '' !== $post_type && post_type_exists( $post_type ) ) {
				$candidates[] = $pagenow . '?taxonomy=' . $taxonomy . '&post_type=' . $post_type;
			}
		}

		// Always include $pagenow unless it is a generic router (`admin.php?page=...`)
		// or a valid CPT/taxonomy screen whose sibling screen is a different menu item.
		$skip_pagenow = (
			( 'admin.php' === $pagenow && '' !== $page_slug ) ||
			( in_array( $pagenow, array( 'edit.php', 'post-new.php' ), true ) && '' !== $post_type && 'post' !== $post_type && post_type_exists( $post_type ) ) ||
			( in_array( $pagenow, array( 'edit-tags.php', 'term.php' ), true ) && '' !== $taxonomy && taxonomy_exists( $taxonomy ) )
		);
		if ( $pagenow && ! $skip_pagenow ) {
			$candidates[] = $pagenow;
		}

		// 2. Check each candidate slug against resolved menu access
		foreach ( $candidates as $slug ) {
			if ( false === $this->engine->resolve( 'menu', $slug, 'access', null, $user ) ) {
				$this->deny_access();
			}
		}

		// A denied parent also protects its own registered child screens, but
		// does not affect neighboring sections or their menus.
		$menus = ( new MenuDiscovery() )->get();
		foreach ( $menus as $parent_slug => $parent ) {
			if ( false !== $this->engine->resolve( 'menu', $parent_slug, 'access', null, $user ) ) {
				continue;
			}
			$children = isset( $parent['children'] ) ? $parent['children'] : array();
			foreach ( array_keys( $children ) as $child_slug ) {
				if ( in_array( $child_slug, $candidates, true ) ) {
					// If the child screen itself is explicitly allowed, do not block it via the parent.
					if ( $child_slug !== $parent_slug && true === $this->engine->resolve( 'menu', $child_slug, 'access', false, $user ) ) {
						continue;
					}
					$this->deny_access();
				}
			}
		}
	}

	/**
	 * Safe 403 access-denied termination.
	 */
	private function deny_access() {
		wp_die(
			esc_html__( 'You do not have permission to access this screen.', 'codecaste-role-and-menu-access-control' ),
			esc_html__( 'Access Denied', 'codecaste-role-and-menu-access-control' ),
			array(
				'response'  => 403,
				'back_link' => true,
			)
		);
	}
}
