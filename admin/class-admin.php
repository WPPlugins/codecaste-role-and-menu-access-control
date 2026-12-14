<?php
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals,WordPress.Security.NonceVerification.Recommended,WordPress.Security.NonceVerification.Missing
/**
 * Admin Controller & Screen Dispatcher
 *
 * @package CodeCaste\RoleAccessManager\Admin
 */

namespace CodeCaste\RoleAccessManager\Admin;

use CodeCaste\RoleAccessManager\Core\PermissionEngine;
use CodeCaste\RoleAccessManager\Core\CapabilityManager;
use CodeCaste\RoleAccessManager\Core\DiscoveryManager;
use CodeCaste\RoleAccessManager\Core\Settings;
use CodeCaste\RoleAccessManager\Roles\RoleManager;
use CodeCaste\RoleAccessManager\Roles\UserRestrictions;
use CodeCaste\RoleAccessManager\Security\AccessValidator;
use CodeCaste\RoleAccessManager\Security\NonceManager;
use CodeCaste\RoleAccessManager\Security\InputValidator;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
// phpcs:disable WordPress.Security.NonceVerification.Missing,WordPress.Security.NonceVerification.Recommended,WordPress.Security.ValidatedSanitizedInput.MissingUnslash,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized

/**
 * Admin class.
 */
class Admin {

	/**
	 * @var PermissionEngine
	 */
	private $engine;

	/**
	 * @var RoleManager
	 */
	private $role_manager;

	/**
	 * @var DiscoveryManager
	 */
	private $discovery;

	/**
	 * @var CapabilityManager
	 */
	private $cap_manager;

	/**
	 * @var UserRestrictions
	 */
	private $user_restrictions;

	/**
	 * @var Settings
	 */
	private $settings;

	/**
	 * Constructor.
	 *
	 * @param PermissionEngine $engine
	 * @param RoleManager      $role_manager
	 * @param UserRestrictions $user_restrictions
	 */
	public function __construct( PermissionEngine $engine, RoleManager $role_manager, UserRestrictions $user_restrictions ) {
		$this->engine            = $engine;
		$this->role_manager      = $role_manager;
		$this->user_restrictions = $user_restrictions;
		$this->settings          = new Settings();
		$this->discovery    = new DiscoveryManager();
		$this->cap_manager  = new CapabilityManager();
	}

	/**
	 * Register admin hooks.
	 */
	public function register() {
		add_action( 'admin_menu', array( $this, 'add_menu_pages' ) );
		add_action( 'admin_menu', array( \CodeCaste\RoleAccessManager\Admin\MenuFolder::class, 'group_menus' ), 99999 );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'admin_init', array( $this, 'handle_form_submissions' ) );
		add_action( 'admin_init', array( $this, 'maybe_migrate_capabilities' ) );
		add_action( 'current_screen', array( $this, 'register_help_tabs' ) );
		add_action( 'admin_footer', array( $this, 'maybe_render_confirm_modal' ) );
		add_action( 'wp_ajax_durmac_prepare_uninstall', array( $this, 'prepare_uninstall' ) );
		add_action( 'wp_ajax_durmac_autosave_restrictions', array( $this, 'ajax_autosave_restrictions' ) );
		$this->discovery->register_hooks();
	}

	/**
	 * Register admin menu items.
	 */
	public function add_menu_pages() {
		// Hide the whole plugin from users who are not allowed to manage it.
		if ( ! AccessValidator::can_manage() ) {
			return;
		}
		$cap = AccessValidator::REQUIRED_CAP;

		add_menu_page(
			__( 'Role and Menu Access', 'codecaste-role-and-menu-access-control' ),
			__( 'Role and Menu Access', 'codecaste-role-and-menu-access-control' ),
			$cap,
			'durmac-overview',
			array( $this, 'render_roles' ),
			'dashicons-shield-alt',
			58
		);

		add_submenu_page(
			'durmac-overview',
			__( 'Roles', 'codecaste-role-and-menu-access-control' ),
			__( 'Roles', 'codecaste-role-and-menu-access-control' ),
			$cap,
			'durmac-roles',
			array( $this, 'render_roles' )
		);

		$permission_pages = array(
			'durmac-content' => array(
				'title'    => __( 'Content Access', 'codecaste-role-and-menu-access-control' ),
				'callback' => 'render_content',
			),
			'durmac-menus' => array(
				'title'    => __( 'Admin Menu Access', 'codecaste-role-and-menu-access-control' ),
				'callback' => 'render_menus',
			),
			'durmac-plugins' => array(
				'title'    => __( 'Plugin Access', 'codecaste-role-and-menu-access-control' ),
				'callback' => 'render_plugins',
			),
		);
		foreach ( $permission_pages as $permission_slug => $permission_page ) {
			add_submenu_page(
				null,
				$permission_page['title'],
				$permission_page['title'],
				$cap,
				$permission_slug,
				array( $this, $permission_page['callback'] )
			);
		}

		add_submenu_page(
			'durmac-overview',
			__( 'User Restrictions', 'codecaste-role-and-menu-access-control' ),
			__( 'User Restrictions', 'codecaste-role-and-menu-access-control' ),
			$cap,
			'durmac-restrictions',
			array( $this, 'render_restrictions' )
		);

		add_submenu_page(
			'durmac-overview',
			__( 'Settings', 'codecaste-role-and-menu-access-control' ),
			__( 'Settings', 'codecaste-role-and-menu-access-control' ),
			$cap,
			'durmac-settings',
			array( $this, 'render_settings' )
		);
	}

	/**
	 * Enqueue admin styles and scripts.
	 *
	 * @param string $hook
	 */
	public function enqueue_assets( $hook ) {
		// The main menu entry hides its submenu on every admin screen.
		wp_register_style( 'durmac-menu', false, array(), DURMAC_VERSION );
		wp_enqueue_style( 'durmac-menu' );
		wp_add_inline_style( 'durmac-menu', '#adminmenu #toplevel_page_durmac-overview .wp-submenu{display:none!important}' );

		$is_durmac_screen = false !== strpos( $hook, 'durmac-' );
		$is_plugins_screen = 'plugins.php' === $hook;
		if ( ! $is_durmac_screen && ! $is_plugins_screen ) {
			return;
		}
		$durmac_css_version = file_exists( DURMAC_PATH . 'assets/css/admin.css' ) ? filemtime( DURMAC_PATH . 'assets/css/admin.css' ) : DURMAC_VERSION;
		$durmac_js_version  = file_exists( DURMAC_PATH . 'assets/js/admin.js' ) ? filemtime( DURMAC_PATH . 'assets/js/admin.js' ) : DURMAC_VERSION;

		wp_enqueue_style(
			'durmac-admin',
			DURMAC_URL . 'assets/css/admin.css',
			array(),
			$durmac_css_version
		);

		wp_enqueue_script(
			'durmac-admin',
			DURMAC_URL . 'assets/js/admin.js',
			array( 'jquery' ),
			$durmac_js_version,
			false
		);
		wp_add_inline_script( 'durmac-admin', 'document.documentElement.classList.add("durmac-js");', 'before' );

		wp_localize_script(
			'durmac-admin',
			'durmacData',
			array(
				'uninstallPlugin'  => plugin_basename( DURMAC_FILE ),
				'uninstallNonce'   => wp_create_nonce( 'durmac_prepare_uninstall' ),
				'ajaxUrl'          => admin_url( 'admin-ajax.php' ),
				'savingLabel'      => __( 'Saving…', 'codecaste-role-and-menu-access-control' ),
				'savedLabel'       => __( 'Saved', 'codecaste-role-and-menu-access-control' ),
				'restrictionOn'    => __( 'Access removed. Turn off to restore access.', 'codecaste-role-and-menu-access-control' ),
				'restrictionOff'   => __( 'Access allowed. Turn on to remove access.', 'codecaste-role-and-menu-access-control' ),
				'restrictionOne'   => __( '1 restriction active', 'codecaste-role-and-menu-access-control' ),
				/* translators: %d: Number of active restrictions. */
				'restrictionMany'  => __( '%d restrictions active', 'codecaste-role-and-menu-access-control' ),
				'bulkLabel'         => __( 'Set all…', 'codecaste-role-and-menu-access-control' ),
				'saveFailed'        => __( 'Could not confirm whether your changes were saved. Check before trying again.', 'codecaste-role-and-menu-access-control' ),
				'adminPagePath'     => (string) wp_parse_url( admin_url( 'admin.php' ), PHP_URL_PATH ),
				'continueLabel'     => __( 'Continue?', 'codecaste-role-and-menu-access-control' ),
				/* translators: %s: comma-separated list of blocked item names. */
				'blockRoleWarning'  => __( 'You are about to block: %s. People with this user type will not be able to open them. Continue?', 'codecaste-role-and-menu-access-control' ),
				/* translators: %d: number of users assigned to the role being deleted. */
				'reassignNotice'    => __( '%d users assigned to this role must be reassigned.', 'codecaste-role-and-menu-access-control' ),
				'confirmTitle'      => __( 'Confirm Action', 'codecaste-role-and-menu-access-control' ),
				'confirmLabel'      => __( 'Confirm', 'codecaste-role-and-menu-access-control' ),
				'cancelLabel'       => __( 'Cancel', 'codecaste-role-and-menu-access-control' ),
				'uninstallTitle'    => __( 'Delete plugin?', 'codecaste-role-and-menu-access-control' ),
				'uninstallMessage'  => __( 'Delete CodeCaste Role and Menu Access Control? Choose whether to keep your roles, rules and settings or remove all of its data.', 'codecaste-role-and-menu-access-control' ),
				'uninstallKeep'     => __( 'Keep my rules & settings', 'codecaste-role-and-menu-access-control' ),
				'uninstallDelete'   => __( 'Delete everything', 'codecaste-role-and-menu-access-control' ),
			)
		);
	}

	/**
	 * Render the shared confirmation dialog on the core Plugins screen, where
	 * the plugin header (and its copy of the dialog) is not loaded. The
	 * uninstall prompt lives on that screen.
	 */
	public function maybe_render_confirm_modal() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( $screen && in_array( $screen->id, array( 'plugins', 'plugins-network' ), true ) ) {
			include DURMAC_PATH . 'admin/partials/confirmation-dialog.php';
		}
	}

	/**
	 * Save a user's restrictions automatically when a switch is toggled.
	 */
	public function ajax_autosave_restrictions() {
		check_ajax_referer( 'durmac_autosave_restrictions', 'nonce' );
		$user_id = isset( $_POST['user_id'] ) ? absint( $_POST['user_id'] ) : 0;
		$user    = $user_id ? get_userdata( $user_id ) : false;
		if ( ! $user || ! AccessValidator::can_manage() || get_current_user_id() === $user->ID || ! AccessValidator::can_manage_user( $user ) ) {
			wp_send_json_error( array( 'message' => __( 'You are not allowed to do this.', 'codecaste-role-and-menu-access-control' ) ), 403 );
		}
		$input = isset( $_POST['restrictions'] ) ? (array) wp_unslash( $_POST['restrictions'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Keys are matched against a fixed whitelist.
		$this->user_restrictions->save_user_restrictions( $user->ID, $input );
		wp_send_json_success( array( 'count' => count( array_filter( $this->user_restrictions->get_user_restrictions( $user->ID ) ) ) ) );
	}

	/**
	 * Store the user's uninstall choice immediately before WordPress removes the plugin.
	 */
	public function prepare_uninstall() {
		check_ajax_referer( 'durmac_prepare_uninstall', 'nonce' );
		if ( ! AccessValidator::can_manage() ) {
			wp_send_json_error( array( 'message' => __( 'You are not allowed to do this.', 'codecaste-role-and-menu-access-control' ) ), 403 );
		}
		$choice = isset( $_POST['choice'] ) ? sanitize_key( wp_unslash( $_POST['choice'] ) ) : 'purge';
		if ( ! in_array( $choice, array( 'preserve', 'purge' ), true ) ) {
			$choice = 'purge';
		}
		update_option( 'durmac_uninstall_choice', $choice, false );
		wp_send_json_success();
	}

	/**
	 * Process admin form submissions.
	 */
	public function handle_form_submissions() {
		if ( ! isset( $_POST['durmac_action'] ) ) {
			return;
		}

		AccessValidator::verify_admin();

		$action = sanitize_key( wp_unslash( $_POST['durmac_action'] ) );
		NonceManager::verify( $action );

		switch ( $action ) {
			case 'create_role':
				$this->handle_create_role();
				break;

			case 'delete_role':
				$this->handle_delete_role();
				break;

			case 'update_role':
				$this->handle_update_role();
				break;

			case 'undo_rule_change':
				$this->handle_undo_rule_change();
				break;

			case 'assign_roles':
				$this->handle_assign_roles();
				break;

			case 'unassign_role':
				$this->handle_unassign_role();
				break;

			case 'save_user_restrictions':
			case 'clear_user_restrictions':
				$this->handle_save_user_restrictions( 'clear_user_restrictions' === $action );
				break;

			case 'refresh_discovery':
				$this->handle_refresh_discovery();
				break;

			case 'toggle_codecaste_folder':
				$this->handle_toggle_codecaste_folder();
				break;

			case 'apply_plugin_policy':
				$files = array_keys( $this->discovery->plugins()->get( true ) );
				$added = $this->engine->plugin_management()->restrict_plugins( $files );
				/* translators: %d: number of rules added. */
				$this->set_notice( sprintf( __( 'Restricted installed plugins for non-administrators (%d rules added). Existing rules were not changed.', 'codecaste-role-and-menu-access-control' ), $added ), 'success' );
				$this->redirect( isset( $_POST['return_page'] ) && 'durmac-settings' === sanitize_key( wp_unslash( $_POST['return_page'] ) ) ? 'durmac-settings' : 'durmac-overview' );
				break;

			case 'restore_capabilities':
				$restored = $this->cap_manager->restore_all();
				/* translators: %d: number of user types restored. */
				$this->set_notice( sprintf( __( 'Restored %d WordPress user types to their original permissions. Your rules still apply.', 'codecaste-role-and-menu-access-control' ), $restored ), 'success' );
				$this->redirect( 'durmac-settings' );
				break;
		}
	}

	/**
	 * Handle create role action.
	 */
	private function handle_create_role() {
		$name        = isset( $_POST['role_name'] ) ? sanitize_text_field( wp_unslash( $_POST['role_name'] ) ) : '';
		$slug        = isset( $_POST['role_slug'] ) ? sanitize_text_field( wp_unslash( $_POST['role_slug'] ) ) : '';
		$description = isset( $_POST['role_description'] ) ? sanitize_textarea_field( wp_unslash( $_POST['role_description'] ) ) : '';
		$clone_from  = isset( $_POST['clone_role'] ) ? sanitize_key( wp_unslash( $_POST['clone_role'] ) ) : '';

		// Cloning copies the source role's capabilities and rules, so the source
		// must be a role the acting user is allowed to manage.
		if ( '' !== $clone_from && ! AccessValidator::can_manage_role( $clone_from ) ) {
			$this->set_notice( __( 'You can only copy user types that have the same or fewer powers than yours.', 'codecaste-role-and-menu-access-control' ), 'error' );
			$this->redirect( 'durmac-roles', array( 'action' => 'add' ) );
		}

		$result = $this->role_manager->create( $name, $slug, $description, $clone_from );

		if ( is_wp_error( $result ) ) {
			$this->set_notice( $result->get_error_message(), 'error' );
			$this->redirect( 'durmac-roles', array( 'action' => 'add' ) );
		} else {
			/* translators: %s: The name of the newly created role. */
			$this->set_notice( sprintf( __( 'User type "%s" created successfully.', 'codecaste-role-and-menu-access-control' ), $name ), 'success' );
			$this->redirect( 'durmac-roles', array( 'role' => $result ) );
		}
	}

	/**
	 * Handle delete role action.
	 */
	private function handle_delete_role() {
		$slug        = isset( $_POST['role_slug'] ) ? sanitize_key( wp_unslash( $_POST['role_slug'] ) ) : '';
		$reassign_to = isset( $_POST['reassign_role'] ) ? sanitize_key( wp_unslash( $_POST['reassign_role'] ) ) : '';

		$result = $this->role_manager->delete( $slug, $reassign_to );

		if ( is_wp_error( $result ) ) {
			$this->set_notice( $result->get_error_message(), 'error' );
			$this->redirect( 'durmac-roles', array( 'role' => $slug ) );
		} else {
			$this->set_notice( __( 'Role deleted successfully.', 'codecaste-role-and-menu-access-control' ), 'success' );
			$this->redirect( 'durmac-roles' );
		}
	}

	/**
	 * Handle update role action (General, Content, Menus, Plugins).
	 */
	private function handle_update_role() {
		$slug        = isset( $_POST['role_slug'] ) ? sanitize_key( wp_unslash( $_POST['role_slug'] ) ) : '';
		$name        = isset( $_POST['role_name'] ) ? sanitize_text_field( wp_unslash( $_POST['role_name'] ) ) : '';
		$description = isset( $_POST['role_description'] ) ? sanitize_textarea_field( wp_unslash( $_POST['role_description'] ) ) : '';
		$active_tab  = isset( $_POST['durmac_tab'] ) ? sanitize_key( wp_unslash( $_POST['durmac_tab'] ) ) : 'general';
		$redirect_page = isset( $_POST['durmac_redirect_page'] ) ? sanitize_key( wp_unslash( $_POST['durmac_redirect_page'] ) ) : 'durmac-roles';
		// Only ever redirect back to one of our own screens.
		if ( ! in_array( $redirect_page, array( 'durmac-roles', 'durmac-content', 'durmac-menus', 'durmac-plugins' ), true ) ) {
			$redirect_page = 'durmac-roles';
		}

		if ( ! get_role( $slug ) ) {
			$this->set_notice( __( 'Role not found.', 'codecaste-role-and-menu-access-control' ), 'error' );
			$this->redirect( $redirect_page );
		}

		$acting_user = wp_get_current_user();
		if ( ! AccessValidator::is_administrator( $acting_user ) && in_array( $slug, (array) $acting_user->roles, true ) ) {
			$this->set_notice( __( 'You cannot change the rules of your own user type.', 'codecaste-role-and-menu-access-control' ), 'error' );
			$this->redirect( $redirect_page, array( 'role' => $slug, 'tab' => $active_tab ) );
		}

		if ( ! AccessValidator::can_manage_role( $slug ) ) {
			$this->set_notice( __( 'You can only change user types that have the same or fewer powers than yours.', 'codecaste-role-and-menu-access-control' ), 'error' );
			$this->redirect( $redirect_page, array( 'role' => $slug, 'tab' => $active_tab ) );
		}

		// Update name & description only after authorization has passed.
		$this->role_manager->update( $slug, $name, $description );

		// Lockout guard: the administrator role always keeps full access, so no
		// rules or capability changes are ever stored for it.
		if ( 'administrator' === $slug ) {
			$this->set_notice( __( 'The Administrator role always has full access. Its description was saved; permission rules were not changed.', 'codecaste-role-and-menu-access-control' ), 'success' );
			$this->redirect( $redirect_page, array( 'role' => $slug, 'tab' => $active_tab ) );
		}

		$copy_caps_from = isset( $_POST['copy_caps_from'] ) ? sanitize_key( wp_unslash( $_POST['copy_caps_from'] ) ) : '';
		if ( '' !== $copy_caps_from && ( AccessValidator::is_administrator() || AccessValidator::can_manage_role( $copy_caps_from ) ) ) {
			$this->role_manager->copy_capabilities_from( $slug, $copy_caps_from );
		}

		// Update rules in durmac_rules
		$rules = $this->engine->get_rules();

		// B5: Snapshot previous rules for this role before saving.
		$prev_snapshot = array(
			'content' => isset( $rules['content'][ $slug ] ) ? $rules['content'][ $slug ] : array(),
			'menus'   => isset( $rules['menus'][ $slug ] ) ? $rules['menus'][ $slug ] : array(),
			'plugins' => isset( $rules['plugins'][ $slug ] ) ? $rules['plugins'][ $slug ] : array(),
		);

		$valid_content_actions = array( 'view', 'create', 'edit', 'delete', 'publish', 'edit_others', 'delete_others', 'private', 'assign' );
		$valid_plugin_actions  = array( 'view', 'access', 'activate', 'deactivate', 'update', 'delete' );

		$discovered_menus = $this->discovery->menus()->get();
		$valid_menu_slugs = array();
		foreach ( $discovered_menus as $m_slug => $m_data ) {
			$valid_menu_slugs[ $m_slug ] = true;
			if ( ! empty( $m_data['children'] ) && is_array( $m_data['children'] ) ) {
				foreach ( array_keys( $m_data['children'] ) as $sub_slug ) {
					$valid_menu_slugs[ $sub_slug ] = true;
				}
			}
		}
		$valid_plugins = $this->discovery->plugins()->get();

		// 1. Content rules
		if ( isset( $_POST['durmac_content'] ) && is_array( $_POST['durmac_content'] ) ) {
			foreach ( (array) wp_unslash( $_POST['durmac_content'] ) as $identifier => $actions ) {
				$identifier = sanitize_text_field( $identifier );
				if ( ! post_type_exists( $identifier ) && ! taxonomy_exists( $identifier ) ) {
					continue; // Unknown post type / taxonomy: never store or apply it.
				}
				foreach ( (array) $actions as $action => $value ) {
					$clean_action = sanitize_key( $action );
					if ( ! in_array( $clean_action, $valid_content_actions, true ) ) {
						continue;
					}
					$clean_value = InputValidator::sanitize_rule_value( $value );
					if ( ! empty( $clean_value ) ) {
						$rules['content'][ $slug ][ $identifier ][ $clean_action ] = $clean_value;
					} else {
						unset( $rules['content'][ $slug ][ $identifier ][ $clean_action ] );
					}
				}
			}
		}

		// 2. Menu rules (Visibility and Access)
		if ( isset( $_POST['durmac_menu'] ) && is_array( $_POST['durmac_menu'] ) ) {
			foreach ( (array) wp_unslash( $_POST['durmac_menu'] ) as $menu_slug => $settings ) {
				$menu_slug = sanitize_text_field( $menu_slug );
				if ( ! isset( $valid_menu_slugs[ $menu_slug ] ) && ! isset( $rules['menus'][ $slug ][ $menu_slug ] ) ) {
					continue;
				}
				foreach ( (array) $settings as $type => $value ) {
					$clean_type  = in_array( $type, array( 'visibility', 'access' ), true ) ? $type : '';
					$clean_value = InputValidator::sanitize_rule_value( $value );
					if ( $clean_type ) {
						if ( ! empty( $clean_value ) ) {
							$rules['menus'][ $slug ][ $menu_slug ][ $clean_type ] = $clean_value;
						} else {
							unset( $rules['menus'][ $slug ][ $menu_slug ][ $clean_type ] );
						}
					}
				}
			}
		}

		// 3. Plugin rules
		if ( isset( $_POST['durmac_plugin'] ) && is_array( $_POST['durmac_plugin'] ) ) {
			foreach ( (array) wp_unslash( $_POST['durmac_plugin'] ) as $plugin_file => $actions ) {
				$plugin_file = sanitize_text_field( $plugin_file );
				if ( ! isset( $valid_plugins[ $plugin_file ] ) && ! isset( $rules['plugins'][ $slug ][ $plugin_file ] ) ) {
					continue;
				}
				foreach ( (array) $actions as $action => $value ) {
					$clean_action = sanitize_key( $action );
					if ( ! in_array( $clean_action, $valid_plugin_actions, true ) ) {
						continue;
					}
					$clean_value = InputValidator::sanitize_rule_value( $value );
					if ( ! empty( $clean_value ) ) {
						$rules['plugins'][ $slug ][ $plugin_file ][ $clean_action ] = $clean_value;
					} else {
						unset( $rules['plugins'][ $slug ][ $plugin_file ][ $clean_action ] );
					}
				}
			}
		}

		$pruned = $this->prune_rules( $rules );
		$this->engine->save_rules( $pruned );

		$new_snapshot = array(
			'content' => isset( $pruned['content'][ $slug ] ) ? $pruned['content'][ $slug ] : array(),
			'menus'   => isset( $pruned['menus'][ $slug ] ) ? $pruned['menus'][ $slug ] : array(),
			'plugins' => isset( $pruned['plugins'][ $slug ] ) ? $pruned['plugins'][ $slug ] : array(),
		);
		$this->record_role_history( $slug, $prev_snapshot, $new_snapshot );

		$this->set_notice( __( 'Role configuration saved successfully.', 'codecaste-role-and-menu-access-control' ), 'success' );
		$this->redirect( $redirect_page, array( 'role' => $slug, 'tab' => $active_tab ) );
	}

	/**
	 * Record per-group rule changes with a readable summary into durmac_rule_history.
	 *
	 * @param string $slug           Role slug.
	 * @param array  $prev_by_group  Previous rules keyed by 'content', 'menus', 'plugins'.
	 * @param array  $new_by_group   New rules keyed by 'content', 'menus', 'plugins'.
	 * @param string $custom_summary Optional explicit summary string.
	 */
	private function record_role_history( $slug, array $prev_by_group, array $new_by_group, $custom_summary = '' ) {
		$changed_prev = array();
		$change_list  = array();
		$changes      = array();

		foreach ( array( 'content', 'menus', 'plugins' ) as $group ) {
			$old_g = isset( $prev_by_group[ $group ] ) && is_array( $prev_by_group[ $group ] ) ? $prev_by_group[ $group ] : array();
			$new_g = isset( $new_by_group[ $group ] ) && is_array( $new_by_group[ $group ] ) ? $new_by_group[ $group ] : array();
			if ( $old_g === $new_g ) {
				continue;
			}
			$changed_prev[ $group ] = $old_g;

			$all_targets = array_unique( array_merge( array_keys( $old_g ), array_keys( $new_g ) ) );
			foreach ( $all_targets as $target ) {
				$old_acts = isset( $old_g[ $target ] ) && is_array( $old_g[ $target ] ) ? $old_g[ $target ] : array();
				$new_acts = isset( $new_g[ $target ] ) && is_array( $new_g[ $target ] ) ? $new_g[ $target ] : array();
				$acts     = array_unique( array_merge( array_keys( $old_acts ), array_keys( $new_acts ) ) );
				foreach ( $acts as $act ) {
					$ov = isset( $old_acts[ $act ] ) ? $old_acts[ $act ] : '';
					$nv = isset( $new_acts[ $act ] ) ? $new_acts[ $act ] : '';
					if ( $ov === $nv ) {
						continue;
					}
					$change_list[] = array(
						'group'  => $group,
						'target' => $target,
						'action' => $act,
						'old'    => $ov,
						'new'    => $nv,
					);
					$verb      = 'deny' === $nv ? __( 'Blocked', 'codecaste-role-and-menu-access-control' ) : ( 'allow' === $nv ? __( 'Allowed', 'codecaste-role-and-menu-access-control' ) : __( 'Reset', 'codecaste-role-and-menu-access-control' ) );
					$changes[] = $verb . ': ' . $act . ' on ' . $target;
				}
			}
		}

		if ( empty( $changed_prev ) && '' === $custom_summary ) {
			return;
		}

		if ( '' === $custom_summary ) {
			$total_changes = count( $changes );
			$shown         = array_slice( $changes, 0, 5 );
			$custom_summary = implode( '; ', $shown );
			if ( $total_changes > 5 ) {
				/* translators: %d: Remaining change count. */
				$custom_summary .= sprintf( __( ' and %d more', 'codecaste-role-and-menu-access-control' ), $total_changes - 5 );
			}
		}

		$history = get_option( 'durmac_rule_history', array() );
		if ( ! is_array( $history ) ) {
			$history = array();
		}
		$actor = wp_get_current_user();
		array_unshift(
			$history,
			array(
				'id'       => wp_generate_uuid4(),
				'time'     => time(),
				'user'     => $actor && $actor->exists() ? $actor->display_name : '',
				'role'     => $slug,
				'summary'  => $custom_summary,
				'changes'  => $change_list,
				'previous' => $changed_prev,
			)
		);
		update_option( 'durmac_rule_history', array_slice( $history, 0, 100 ), false );
	}

	/**
	 * Handle undo rule change action (2.1 — per-item change list).
	 */
	private function handle_undo_rule_change() {
		$history_id = isset( $_POST['history_id'] ) ? sanitize_text_field( wp_unslash( $_POST['history_id'] ) ) : '';
		$slug       = isset( $_POST['role_slug'] ) ? sanitize_key( wp_unslash( $_POST['role_slug'] ) ) : '';

		if ( empty( $history_id ) || empty( $slug ) || 'administrator' === $slug ) {
			$this->set_notice( __( 'Could not restore this change.', 'codecaste-role-and-menu-access-control' ), 'error' );
			$this->redirect( 'durmac-roles', array( 'role' => $slug, 'tab' => 'history' ) );
		}

		$acting_user = wp_get_current_user();
		if ( ! AccessValidator::is_administrator( $acting_user ) && in_array( $slug, (array) $acting_user->roles, true ) ) {
			$this->set_notice( __( 'You cannot change the rules of your own user type.', 'codecaste-role-and-menu-access-control' ), 'error' );
			$this->redirect( 'durmac-roles', array( 'role' => $slug, 'tab' => 'history' ) );
		}

		if ( ! AccessValidator::can_manage_role( $slug ) ) {
			$this->set_notice( __( 'You can only change user types that have the same or fewer powers than yours.', 'codecaste-role-and-menu-access-control' ), 'error' );
			$this->redirect( 'durmac-roles', array( 'role' => $slug, 'tab' => 'history' ) );
		}

		$history = get_option( 'durmac_rule_history', array() );
		$found   = null;
		if ( is_array( $history ) ) {
			foreach ( $history as $entry ) {
				if ( isset( $entry['id'], $entry['role'] ) && $entry['id'] === $history_id && $entry['role'] === $slug ) {
					$found = $entry;
					break;
				}
			}
		}

		if ( ! $found ) {
			$this->set_notice( __( 'History entry not found.', 'codecaste-role-and-menu-access-control' ), 'error' );
			$this->redirect( 'durmac-roles', array( 'role' => $slug, 'tab' => 'history' ) );
		}

		$rules     = $this->engine->get_rules();
		$undo_prev = array();
		$undo_new  = array();
		$skipped   = array();

		if ( ! empty( $found['changes'] ) && is_array( $found['changes'] ) ) {
			foreach ( $found['changes'] as $item ) {
				$grp = isset( $item['group'] ) ? $item['group'] : '';
				$tgt = isset( $item['target'] ) ? $item['target'] : '';
				$act = isset( $item['action'] ) ? $item['action'] : '';
				$old = isset( $item['old'] ) ? $item['old'] : '';
				$new = isset( $item['new'] ) ? $item['new'] : '';
				if ( ! in_array( $grp, array( 'content', 'menus', 'plugins' ), true ) || '' === $tgt || '' === $act ) {
					continue;
				}
				$current = isset( $rules[ $grp ][ $slug ][ $tgt ][ $act ] ) ? $rules[ $grp ][ $slug ][ $tgt ][ $act ] : '';
				if ( $current !== $new ) {
					$skipped[] = $act . ' on ' . $tgt;
					continue;
				}
				$undo_prev[ $grp ][ $tgt ][ $act ] = $current;
				if ( '' !== $old ) {
					$rules[ $grp ][ $slug ][ $tgt ][ $act ] = $old;
					$undo_new[ $grp ][ $tgt ][ $act ]       = $old;
				} else {
					unset( $rules[ $grp ][ $slug ][ $tgt ][ $act ] );
					$undo_new[ $grp ][ $tgt ][ $act ] = '';
				}
			}
		} elseif ( isset( $found['previous'] ) && is_array( $found['previous'] ) ) {
			foreach ( $found['previous'] as $dom => $prev_group_rules ) {
				if ( ! in_array( $dom, array( 'content', 'menus', 'plugins' ), true ) ) {
					continue;
				}
				$undo_prev[ $dom ] = isset( $rules[ $dom ][ $slug ] ) ? $rules[ $dom ][ $slug ] : array();
				if ( ! empty( $prev_group_rules ) && is_array( $prev_group_rules ) ) {
					$rules[ $dom ][ $slug ] = $prev_group_rules;
					$undo_new[ $dom ]       = $prev_group_rules;
				} else {
					unset( $rules[ $dom ][ $slug ] );
					$undo_new[ $dom ] = array();
				}
			}
		}

		$this->engine->save_rules( $this->prune_rules( $rules ) );

		if ( ! empty( $undo_prev ) ) {
			/* translators: %s: Original summary being undone. */
			$this->record_role_history( $slug, $undo_prev, $undo_new, sprintf( __( 'Undid: %s', 'codecaste-role-and-menu-access-control' ), $found['summary'] ?? '' ) );
		}

		if ( ! empty( $skipped ) ) {
			$this->set_notice(
				sprintf(
					/* translators: %s: List of items that were changed again later. */
					__( 'Partial undo complete. These items were changed again later and were not undone: %s.', 'codecaste-role-and-menu-access-control' ),
					implode( ', ', array_slice( $skipped, 0, 5 ) )
				),
				'warning'
			);
		} else {
			$this->set_notice( __( 'Previous permissions restored.', 'codecaste-role-and-menu-access-control' ), 'success' );
		}
		$this->redirect( 'durmac-roles', array( 'role' => $slug, 'tab' => 'history' ) );
	}

	/**
	 * Remove empty rule branches so the stored option does not grow with dead entries.
	 *
	 * @param array $rules
	 * @return array
	 */
	private function prune_rules( array $rules ) {
		foreach ( $rules as $key => $value ) {
			if ( is_array( $value ) ) {
				$value = $this->prune_rules( $value );
				if ( empty( $value ) && ! in_array( $key, array( 'roles', 'content', 'menus', 'plugins' ), true ) ) {
					unset( $rules[ $key ] );
					continue;
				}
				$rules[ $key ] = $value;
			}
		}
		return $rules;
	}

	/**
	 * Handle assign roles to a user.
	 */
	private function handle_assign_roles() {
		$user_id         = isset( $_POST['user_id'] ) ? absint( $_POST['user_id'] ) : 0;
		$roles           = isset( $_POST['user_roles'] ) ? array_map( 'sanitize_key', (array) wp_unslash( $_POST['user_roles'] ) ) : array();
		$replace_primary = ! empty( $_POST['replace_primary'] );
		$return_role     = isset( $_POST['return_role'] ) ? sanitize_key( wp_unslash( $_POST['return_role'] ) ) : '';

		$result = $this->role_manager->user_manager()->assign_roles( $user_id, $roles, $replace_primary );

		if ( is_wp_error( $result ) ) {
			$this->set_notice( $result->get_error_message(), 'error' );
		} else {
			$this->set_notice( __( 'User role assignment updated successfully.', 'codecaste-role-and-menu-access-control' ), 'success' );
		}

		$redirect_args = array();
		if ( $return_role ) {
			$redirect_args['role'] = $return_role;
		}
		$this->redirect( 'durmac-roles', $redirect_args );
	}

	/**
	 * Handle unassign a single role from a user.
	 */
	private function handle_unassign_role() {
		$user_id   = isset( $_POST['user_id'] ) ? absint( $_POST['user_id'] ) : 0;
		$role_slug = isset( $_POST['role_slug'] ) ? sanitize_key( wp_unslash( $_POST['role_slug'] ) ) : '';

		$result = $this->role_manager->user_manager()->unassign_role( $user_id, $role_slug );

		if ( is_wp_error( $result ) ) {
			$this->set_notice( $result->get_error_message(), 'error' );
		} else {
			$this->set_notice( __( 'Role assignment removed.', 'codecaste-role-and-menu-access-control' ), 'success' );
		}

		$this->redirect( 'durmac-roles', array( 'role' => $role_slug ) );
	}

	/**
	 * One-time migration: older versions edited real role capabilities for every rule.
	 * Rules are now enforced by the plugin, so those edits are reverted once.
	 */
	public function maybe_migrate_capabilities() {
		if ( get_option( 'durmac_caps_migrated' ) || ! AccessValidator::can_manage() ) {
			return;
		}
		if ( $this->cap_manager->has_legacy_changes() ) {
			$this->cap_manager->restore_all();
		}
		update_option( 'durmac_caps_migrated', 1, false );
	}

	/**
	 * Find a user by login name or email address.
	 *
	 * @param string $identifier Login or email.
	 * @return \WP_User|false
	 */
	private function find_user( $identifier ) {
		$identifier = trim( (string) $identifier );
		if ( '' === $identifier ) {
			return false;
		}
		$user = get_user_by( 'login', $identifier );
		if ( ! $user && is_email( $identifier ) ) {
			$user = get_user_by( 'email', $identifier );
		}
		return $user;
	}

	/**
	 * Save (or clear) the restrictions of one user.
	 *
	 * @param bool $clear Remove all restrictions.
	 */
	private function handle_save_user_restrictions( $clear = false ) {
		$user_id = isset( $_POST['user_id'] ) ? absint( $_POST['user_id'] ) : 0;
		$user    = $user_id ? get_userdata( $user_id ) : false;

		if ( ! $user ) {
			$this->set_notice( __( 'User not found.', 'codecaste-role-and-menu-access-control' ), 'error' );
			$this->redirect( 'durmac-restrictions' );
		}
		if ( get_current_user_id() === $user->ID ) {
			$this->set_notice( __( 'You cannot restrict your own account.', 'codecaste-role-and-menu-access-control' ), 'error' );
			$this->redirect( 'durmac-restrictions' );
		}
		if ( ! AccessValidator::can_manage_user( $user ) ) {
			$this->set_notice( __( 'You can only restrict users whose user types you are allowed to manage.', 'codecaste-role-and-menu-access-control' ), 'error' );
			$this->redirect( 'durmac-restrictions' );
		}

		$input = ( ! $clear && isset( $_POST['restrictions'] ) ) ? (array) wp_unslash( $_POST['restrictions'] ) : array();
		$this->user_restrictions->save_user_restrictions( $user->ID, $input );

		$this->set_notice( $clear ? __( 'All restrictions removed for this user.', 'codecaste-role-and-menu-access-control' ) : __( 'User restrictions saved.', 'codecaste-role-and-menu-access-control' ), 'success' );
		$this->redirect( 'durmac-restrictions' );
	}

	/**
	 * Handle manual discovery refresh.
	 */
	private function handle_refresh_discovery() {
		$this->discovery->refresh_all();
		$this->set_notice( __( 'Menu and plugin list refreshed successfully.', 'codecaste-role-and-menu-access-control' ), 'success' );
		$return_page = isset( $_POST['return_page'] ) ? sanitize_key( wp_unslash( $_POST['return_page'] ) ) : 'durmac-roles';
		$allowed     = array( 'durmac-roles', 'durmac-restrictions', 'durmac-content', 'durmac-menus', 'durmac-plugins', 'durmac-settings', 'durmac-overview' );
		if ( ! in_array( $return_page, $allowed, true ) ) {
			$return_page = 'durmac-roles';
		}
		$this->redirect( $return_page );
	}

	/**
	 * Handle toggling the "CodeCaste" parent menu folder option.
	 */
	private function handle_toggle_codecaste_folder() {
		$return_page = isset( $_POST['return_page'] ) ? sanitize_key( wp_unslash( $_POST['return_page'] ) ) : 'durmac-roles';
		$allowed     = array( 'durmac-roles', 'durmac-restrictions', 'durmac-content', 'durmac-menus', 'durmac-plugins', 'durmac-settings', 'durmac-overview' );
		if ( ! in_array( $return_page, $allowed, true ) ) {
			$return_page = 'durmac-roles';
		}

		if ( ! \CodeCaste\RoleAccessManager\Admin\MenuFolder::has_multiple_plugins() ) {
			$this->settings->update( array( 'ungroup_codecaste_menus' => false ) );
			$this->set_notice( __( 'This option requires more than one active CodeCaste plugin.', 'codecaste-role-and-menu-access-control' ), 'error' );
			$this->redirect( $return_page );
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified in handle_form_submissions().
		$ungroup = ! empty( $_POST['ungroup_codecaste_menus'] );
		$this->settings->update( array( 'ungroup_codecaste_menus' => $ungroup ) );
		$this->set_notice(
			$ungroup
				? __( 'CodeCaste plugins are now shown in their normal menu locations.', 'codecaste-role-and-menu-access-control' )
				: __( 'CodeCaste plugins are now grouped under the CodeCaste menu.', 'codecaste-role-and-menu-access-control' ),
			'success'
		);
		$this->redirect( $return_page );
	}

	/**
	 * Store admin flash notice.
	 *
	 * @param string $message
	 * @param string $type
	 */
	public function set_notice( $message, $type = 'success' ) {
		$key = 'durmac_notice_' . get_current_user_id();
		set_transient( $key, array( 'message' => $message, 'type' => $type ), 30 );
	}

	/**
	 * Render flash notice if present.
	 */
	public function render_notice() {
		$key = 'durmac_notice_' . get_current_user_id();
		$notice = get_transient( $key );
		if ( $notice && is_array( $notice ) ) {
			delete_transient( $key );
			$type    = sanitize_key( $notice['type'] );
			$message = sanitize_text_field( $notice['message'] );
			printf( "<div class='notice notice-%s is-dismissible'><p>%s</p></div>", esc_attr( $type ), esc_html( $message ) );
		}
	}

	/**
	 * Safe redirect helper.
	 *
	 * @param string $page
	 * @param array  $args
	 */
	public function redirect( $page, array $args = array() ) {
		$url = \CodeCaste\RoleAccessManager\Helpers\durmac_admin_url( $page, $args );
		if ( isset( $_SERVER['HTTP_X_DURMAC_AJAX'] ) && '1' === sanitize_text_field( wp_unslash( $_SERVER['HTTP_X_DURMAC_AJAX'] ) ) ) {
			wp_send_json_success( array( 'redirect' => $url ) );
		}
		wp_safe_redirect( $url );
		exit;
	}

	/**
	 * Register WordPress contextual Help tabs on every plugin screen (C3).
	 *
	 * @param \WP_Screen $screen Current screen object.
	 */
	public function register_help_tabs( $screen ) {
		if ( ! $screen || false === strpos( (string) $screen->id, 'durmac-' ) ) {
			return;
		}
		$url = '\CodeCaste\RoleAccessManager\Helpers\durmac_admin_url';

		$screen->add_help_tab(
			array(
				'id'      => 'durmac_help_overview',
				'title'   => __( 'Overview', 'codecaste-role-and-menu-access-control' ),
				'content' => '<p>' . esc_html__( 'Role and Menu Access Control lets you decide what each user type can see and do in WordPress.', 'codecaste-role-and-menu-access-control' ) . '</p>'
					. '<p>' . esc_html__( 'Create a user type, choose which posts, menus, and plugins they can access, and assign people to it — without ever risking your own Administrator access.', 'codecaste-role-and-menu-access-control' ) . '</p>',
			)
		);

		$screen->add_help_tab(
			array(
				'id'      => 'durmac_help_glossary',
				'title'   => __( 'Plain-English Glossary', 'codecaste-role-and-menu-access-control' ),
				'content' => '<ul>'
					. '<li><strong>' . esc_html__( 'User type (role):', 'codecaste-role-and-menu-access-control' ) . '</strong> ' . esc_html__( 'A group of permissions, like Editor or Blog Writer.', 'codecaste-role-and-menu-access-control' ) . '</li>'
					. '<li><strong>' . esc_html__( 'Use WordPress default:', 'codecaste-role-and-menu-access-control' ) . '</strong> ' . esc_html__( 'Let WordPress decide using its built-in rules.', 'codecaste-role-and-menu-access-control' ) . '</li>'
					. '<li><strong>' . esc_html__( 'Block:', 'codecaste-role-and-menu-access-control' ) . '</strong> ' . esc_html__( 'Stop this user type from seeing or doing something.', 'codecaste-role-and-menu-access-control' ) . '</li>'
					. '<li><strong>' . esc_html__( 'Hide from WP-Admin menu / Block page URL:', 'codecaste-role-and-menu-access-control' ) . '</strong> ' . esc_html__( 'Check to hide a menu from the left sidebar or block direct links from opening.', 'codecaste-role-and-menu-access-control' ) . '</li>'
					. '</ul>',
			)
		);

		$screen->add_help_tab(
			array(
				'id'      => 'durmac_help_examples',
				'title'   => __( 'Common Examples', 'codecaste-role-and-menu-access-control' ),
				'content' => '<ul>'
					. '<li><a href="' . esc_url( $url( 'durmac-roles', array( 'role' => 'editor', 'tab' => 'plugins' ) ) ) . '">' . esc_html__( 'Hide Plugins from editors', 'codecaste-role-and-menu-access-control' ) . '</a></li>'
					. '<li><a href="' . esc_url( $url( 'durmac-roles', array( 'action' => 'add' ) ) ) . '">' . esc_html__( 'Let a writer publish without deleting', 'codecaste-role-and-menu-access-control' ) . '</a></li>'
					. '</ul>',
			)
		);
	}

	/**
	 * Render Roles management page (List, Add, Edit with 4 tabs, Users).
	 */
	public function render_roles() {
		$roles          = $this->role_manager->get_roles();
		$action         = isset( $_GET['action'] ) ? sanitize_key( wp_unslash( $_GET['action'] ) ) : '';
		$selected_slug  = isset( $_GET['role'] ) ? sanitize_key( wp_unslash( $_GET['role'] ) ) : '';
		$active_tab     = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'general';
		if ( ! in_array( $active_tab, array( 'general', 'content', 'menus', 'plugins' ), true ) ) {
			$active_tab = 'general';
		}
		$role_details   = $selected_slug ? $this->role_manager->get_role( $selected_slug ) : null;
		$post_types     = $this->discovery->post_types()->get();
		$taxonomies     = $this->discovery->taxonomies()->get();
		$menus          = $this->discovery->menus()->get();
		$plugins        = $this->discovery->plugins()->get();

		echo '<div class="wrap durmac-wrap" id="durmac-app">';
		include DURMAC_PATH . 'admin/views/roles/edit.php';
		echo '</div></div></div>';
	}

	/**
	 * Render Content Permissions page.
	 */
	public function render_content() {
		$roles      = $this->role_manager->get_roles();
		$selected   = isset( $_GET['role'] ) ? sanitize_key( wp_unslash( $_GET['role'] ) ) : '';
		$post_types = $this->discovery->post_types()->get();
		$taxonomies = $this->discovery->taxonomies()->get();

		echo '<div class="wrap durmac-wrap" id="durmac-app">';
		include DURMAC_PATH . 'admin/views/content/permissions.php';
		echo '</div></div></div>';
	}

	/**
	 * Render Admin Menu Access page.
	 */
	public function render_menus() {
		$roles    = $this->role_manager->get_roles();
		$selected = isset( $_GET['role'] ) ? sanitize_key( wp_unslash( $_GET['role'] ) ) : '';
		$menus    = $this->discovery->menus()->get();

		echo '<div class="wrap durmac-wrap" id="durmac-app">';
		include DURMAC_PATH . 'admin/views/menus/permissions.php';
		echo '</div></div></div>';
	}

	/**
	 * Render Plugin Access page.
	 */
	public function render_plugins() {
		$roles    = $this->role_manager->get_roles();
		$selected = isset( $_GET['role'] ) ? sanitize_key( wp_unslash( $_GET['role'] ) ) : '';
		$plugins  = $this->discovery->plugins()->get();

		echo '<div class="wrap durmac-wrap" id="durmac-app">';
		include DURMAC_PATH . 'admin/views/plugins/permissions.php';
		echo '</div></div></div>';
	}

	/**
	 * Render User Restrictions page.
	 */
	public function render_restrictions() {
		$restrictions_api = $this->user_restrictions;
		$edit_user        = false;
		$lookup_failed    = false;

		if ( ! empty( $_GET['user'] ) ) {
			$edit_user = get_userdata( absint( $_GET['user'] ) );
		} elseif ( ! empty( $_GET['lookup'] ) ) {
			$edit_user     = $this->find_user( sanitize_text_field( wp_unslash( $_GET['lookup'] ) ) );
			$lookup_failed = ! $edit_user;
		}

		echo '<div class="wrap durmac-wrap" id="durmac-app">';
		include DURMAC_PATH . 'admin/views/restrictions.php';
		echo '</div></div></div>';
	}

	/**
	 * Render Settings page.
	 */
	public function render_settings() {
		$settings       = $this->settings;
		$has_legacy_cap = $this->cap_manager->has_legacy_changes();

		echo '<div class="wrap durmac-wrap" id="durmac-app">';
		include DURMAC_PATH . 'admin/views/settings/general.php';
		echo '</div></div></div>';
	}
}
