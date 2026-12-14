<?php
/**
 * Centralized Permission Engine
 *
 * @package CodeCaste\RoleAccessManager\Core
 */

namespace CodeCaste\RoleAccessManager\Core;

use CodeCaste\RoleAccessManager\Admin\AdminAccess;
use CodeCaste\RoleAccessManager\Admin\MenuPermissions;
use CodeCaste\RoleAccessManager\Content\ContentOwnership;
use CodeCaste\RoleAccessManager\Plugins\PluginManagement;
use CodeCaste\RoleAccessManager\Security\AccessValidator;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * PermissionEngine class.
 */
class PermissionEngine {

	/**
	 * Rules option key.
	 */
	const RULES_OPTION = 'durmac_rules';

	/**
	 * Incremented on every save so per-request caches can be invalidated across all instances.
	 *
	 * @var int
	 */
	private static $rules_version = 0;

	/**
	 * Per-request rules cache (this instance only).
	 *
	 * @var array|null
	 */
	private $rules_cache = null;

	/**
	 * Rules version the cache was built from.
	 *
	 * @var int
	 */
	private $rules_cache_version = -1;

	/**
	 * @var Settings
	 */
	private $settings;

	/**
	 * @var MenuPermissions
	 */
	private $menu_permissions;

	/**
	 * @var AdminAccess
	 */
	private $admin_access;

	/**
	 * @var ContentOwnership
	 */
	private $content_ownership;

	/**
	 * @var PluginManagement
	 */
	private $plugin_management;

	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->settings          = new Settings();
		$this->menu_permissions  = new MenuPermissions( $this );
		$this->admin_access      = new AdminAccess( $this );
		$this->content_ownership = new ContentOwnership( $this );
		$this->plugin_management = new PluginManagement( $this );

		add_action( 'update_option_' . self::RULES_OPTION, array( __CLASS__, 'invalidate_cache' ) );
	}

	/**
	 * Invalidate rules cache.
	 */
	public static function invalidate_cache() {
		self::$rules_version++;
	}

	/**
	 * Register all core permission and authorization hooks.
	 */
	public function register() {
		// Menu filtering & screen protection
		add_action( 'admin_menu', array( $this->menu_permissions, 'filter_admin_menus' ), 9999 );
		add_action( 'admin_init', array( $this->admin_access, 'enforce_screen_access' ), 1 );

		// Content object authorization & ownership
		add_filter( 'map_meta_cap', array( $this->content_ownership, 'map_meta_cap' ), 20, 4 );
		add_filter( 'user_has_cap', array( $this->content_ownership, 'filter_user_has_cap' ), 20, 4 );
		add_filter( 'wp_insert_post_data', array( $this->content_ownership, 'enforce_publish' ), 99, 2 );
		add_filter( 'pre_insert_term', array( $this->content_ownership, 'enforce_term_creation' ), 10, 2 );
		add_action( 'load-post-new.php', array( $this->content_ownership, 'enforce_create_screen' ) );
		add_action( 'load-edit-tags.php', array( $this->content_ownership, 'enforce_terms_screen' ) );
		add_action( 'load-term.php', array( $this->content_ownership, 'enforce_terms_screen' ) );

		// Plugin management protection
		$this->plugin_management->register_hooks();
	}

	/**
	 * @return PluginManagement
	 */
	public function plugin_management() {
		return $this->plugin_management;
	}

	/**
	 * @return int
	 */
	public static function get_rules_version() {
		return self::$rules_version;
	}

	/**
	 * Retrieve all stored rules.
	 *
	 * @return array
	 */
	public function get_rules() {
		// resolve() runs hundreds of times per request (menu filtering, meta
		// caps, plugin guards); rules are needed on essentially every request
		// they are read, so the option is autoloaded. Serve a per-request
		// cache on top — invalidate_cache() bumps the version on every write.
		if ( null !== $this->rules_cache && self::$rules_version === $this->rules_cache_version ) {
			return $this->rules_cache;
		}

		$rules = get_option( self::RULES_OPTION, array() );
		if ( ! is_array( $rules ) ) {
			$rules = array();
		}
		$this->rules_cache          = array_merge(
			array(
				'roles'   => array(),
				'content' => array(),
				'menus'   => array(),
				'plugins' => array(),
			),
			$rules
		);
		$this->rules_cache_version = self::$rules_version;
		return $this->rules_cache;
	}

	/**
	 * Save updated rules.
	 *
	 * @param array $rules
	 * @return bool
	 */
	public function save_rules( array $rules ) {
		self::invalidate_cache();
		// Autoloaded: rules are consulted on nearly every request.
		return update_option( self::RULES_OPTION, $rules, true );
	}

	/**
	 * Whether any of the user's roles has at least one stored rule in a domain.
	 * Lets hot paths (map_meta_cap) skip all work for users without rules.
	 *
	 * @param string        $domain 'content', 'menu' or 'plugin'
	 * @param \WP_User|null $user
	 * @return bool
	 */
	public function has_rules( $domain, $user = null ) {
		$user = $user ? $user : wp_get_current_user();
		if ( ! $user || ! $user->exists() ) {
			return false;
		}
		$rules = $this->get_rules();
		$key   = 'content' === $domain ? 'content' : ( 'menu' === $domain ? 'menus' : 'plugins' );
		foreach ( (array) $user->roles as $role ) {
			if ( ! empty( $rules[ $key ][ $role ] ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Resolve permission for a given user, domain, identifier, and action.
	 *
	 * @param string          $domain         'content', 'menu', or 'plugin'
	 * @param string          $identifier     Post type, taxonomy, menu slug, or plugin file
	 * @param string          $action         Permission action (e.g., 'edit', 'access', 'delete')
	 * @param bool|null       $native_allowed Default native capability result
	 * @param \WP_User|null   $user           Target user (defaults to current user)
	 * @return bool True if permitted, false if denied.
	 */
	public function resolve( $domain, $identifier, $action, $native_allowed = null, $user = null ) {
		if ( ! $user ) {
			$user = wp_get_current_user();
		}

		// Non-logged-in users
		if ( ! $user || ! $user->exists() ) {
			return null === $native_allowed ? false : (bool) $native_allowed;
		}

		// Administrators and Super Admins retain full access
		if ( AccessValidator::is_administrator( $user ) ) {
			return true;
		}

		return $this->resolve_for_roles( $domain, $identifier, $action, (array) $user->roles, $native_allowed );
	}

	/**
	 * Shared internal resolver for one or more roles.
	 *
	 * @param string    $domain         'content', 'menu', or 'plugin'.
	 * @param string    $identifier     Target identifier.
	 * @param string    $action         Permission action.
	 * @param string[]  $roles          Role slugs.
	 * @param bool|null $native_allowed Default native capability result.
	 * @return bool
	 */
	private function resolve_for_roles( $domain, $identifier, $action, array $roles, $native_allowed = null ) {
		$rules           = $this->get_rules();
		$deny_precedence = (bool) $this->settings->get( 'deny_overrides_allow', true );

		$has_explicit_deny  = false;
		$has_explicit_allow = false;

		$domain_key = 'content' === $domain ? 'content' : ( 'menu' === $domain ? 'menus' : 'plugins' );

		foreach ( $roles as $role ) {
			if ( ! isset( $rules[ $domain_key ][ $role ][ $identifier ][ $action ] ) ) {
				continue;
			}

			$val = $rules[ $domain_key ][ $role ][ $identifier ][ $action ];

			if ( 'deny' === $val ) {
				$has_explicit_deny = true;
			} elseif ( 'allow' === $val ) {
				$has_explicit_allow = true;
			}
		}

		// 1. Explicit Deny rule check
		if ( $has_explicit_deny ) {
			if ( $deny_precedence || ! $has_explicit_allow ) {
				return false;
			}
		}

		// 2. Explicit Allow rule check
		if ( $has_explicit_allow ) {
			return true;
		}

		// 3. Fallback to native capabilities
		return null === $native_allowed ? true : (bool) $native_allowed;
	}
}
