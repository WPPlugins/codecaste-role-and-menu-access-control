<?php
/**
 * Plugin Management Server-Side Enforcement
 *
 * @package CodeCaste\RoleAccessManager\Plugins
 */

namespace CodeCaste\RoleAccessManager\Plugins;

use CodeCaste\RoleAccessManager\Core\PermissionEngine;
use CodeCaste\RoleAccessManager\Core\Settings;
use CodeCaste\RoleAccessManager\Security\AccessValidator;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
// phpcs:disable WordPress.Security.NonceVerification.Missing,WordPress.Security.NonceVerification.Recommended

/**
 * PluginManagement class.
 */
class PluginManagement {

	/**
	 * @var PermissionEngine
	 */
	private $engine;

	/**
	 * @var Settings
	 */
	private $settings;

	/**
	 * Constructor.
	 *
	 * @param PermissionEngine $engine
	 */
	public function __construct( PermissionEngine $engine ) {
		$this->engine   = $engine;
		$this->settings = new Settings();
	}

	/**
	 * Register hooks for plugin management enforcement.
	 */
	public function register_hooks() {
		add_filter( 'all_plugins', array( $this, 'filter_plugin_list' ), 20 );
		add_filter( 'plugin_action_links', array( $this, 'filter_action_links' ), 20, 4 );
		add_action( 'load-plugins.php', array( $this, 'guard_plugins_page' ), 1 );
		add_action( 'load-plugin-editor.php', array( $this, 'guard_plugin_editor' ), 1 );
		add_action( 'load-update.php', array( $this, 'guard_update_request' ), 1 );
		add_action( 'load-update-core.php', array( $this, 'guard_update_request' ), 1 );
		add_action( 'activated_plugin', array( $this, 'on_activated_plugin' ), 20, 2 );
		add_action( 'admin_notices', array( $this, 'render_auto_restricted_notice' ) );

		// Same rules must also hold for the AJAX and REST entry points, which
		// otherwise bypass the plugins.php screen guards completely.
		add_action( 'admin_init', array( $this, 'guard_ajax_request' ), 1 );
		add_filter( 'rest_pre_dispatch', array( $this, 'guard_rest_request' ), 10, 3 );
		add_filter( 'rest_post_dispatch', array( $this, 'filter_rest_plugin_list' ), 10, 3 );
	}

	/**
	 * Map a REST plugin slug ("akismet/akismet", "hello") to its plugin file.
	 *
	 * @param string $slug REST plugin identifier.
	 * @return string
	 */
	private function rest_slug_to_file( $slug ) {
		return rawurldecode( (string) $slug ) . '.php';
	}

	/**
	 * Block denied plugin actions sent through the REST API (/wp/v2/plugins).
	 *
	 * @param mixed            $result  Response to replace the dispatch, or null.
	 * @param \WP_REST_Server  $server  Server.
	 * @param \WP_REST_Request $request Request.
	 * @return mixed
	 */
	public function guard_rest_request( $result, $server, $request ) {
		if ( null !== $result || ! preg_match( '#^/wp/v2/plugins/(.+)$#', $request->get_route(), $m ) ) {
			return $result;
		}
		$user = wp_get_current_user();
		if ( ! $user || ! $user->exists() || AccessValidator::is_administrator( $user ) ) {
			return $result;
		}

		$file   = $this->rest_slug_to_file( $m[1] );
		$method = strtoupper( $request->get_method() );
		if ( 'DELETE' === $method ) {
			$action = 'delete';
		} elseif ( in_array( $method, array( 'POST', 'PUT', 'PATCH' ), true ) ) {
			$status = $request->get_param( 'status' );
			$action = 'active' === $status || 'network-active' === $status ? 'activate' : ( 'inactive' === $status ? 'deactivate' : '' );
		} else {
			$action = 'view';
		}

		if ( '' !== $action && ( false === $this->engine->resolve( 'plugin', $file, $action, null, $user ) || ( 'view' !== $action && false === $this->engine->resolve( 'plugin', $file, 'view', null, $user ) ) ) ) {
			return new \WP_Error(
				'rest_forbidden',
				__( 'You do not have permission to perform this action on this plugin.', 'codecaste-role-and-menu-access-control' ),
				array( 'status' => 403 )
			);
		}
		return $result;
	}

	/**
	 * Hide plugins a role may not view from the REST plugin collection.
	 *
	 * @param \WP_HTTP_Response $response Response.
	 * @param \WP_REST_Server   $server   Server.
	 * @param \WP_REST_Request  $request  Request.
	 * @return \WP_HTTP_Response
	 */
	public function filter_rest_plugin_list( $response, $server, $request ) {
		if ( '/wp/v2/plugins' !== $request->get_route() || 'GET' !== $request->get_method() ) {
			return $response;
		}
		$user = wp_get_current_user();
		$data = $response->get_data();
		if ( ! $user || ! $user->exists() || AccessValidator::is_administrator( $user ) || ! is_array( $data ) ) {
			return $response;
		}
		$data = array_values(
			array_filter(
				$data,
				function ( $item ) use ( $user ) {
					return ! isset( $item['plugin'] ) || false !== $this->engine->resolve( 'plugin', $this->rest_slug_to_file( $item['plugin'] ), 'view', null, $user );
				}
			)
		);
		$response->set_data( $data );
		return $response;
	}

	/**
	 * Enforce delete / update rules for core's plugin AJAX actions.
	 */
	public function guard_ajax_request() {
		if ( ! wp_doing_ajax() ) {
			return;
		}
		$user = wp_get_current_user();
		if ( ! $user || ! $user->exists() || AccessValidator::is_administrator( $user ) ) {
			return;
		}
		$ajax = isset( $_REQUEST['action'] ) ? sanitize_key( wp_unslash( $_REQUEST['action'] ) ) : '';

		if ( 'edit-theme-plugin-file' === $ajax ) {
			$plugin = isset( $_REQUEST['plugin'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['plugin'] ) ) : '';
			$file   = isset( $_REQUEST['file'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['file'] ) ) : '';
			$target = $plugin ? $plugin : $file;
			$matched = $this->match_plugin_for_path( $target );
			if ( $matched && ( false === $this->engine->resolve( 'plugin', $matched, 'view', null, $user ) || false === $this->engine->resolve( 'plugin', $matched, 'update', null, $user ) ) ) {
				wp_send_json_error(
					array(
						'message' => __( 'You do not have permission to edit files for this plugin.', 'codecaste-role-and-menu-access-control' ),
					),
					403
				);
			}
			return;
		}

		$map  = array(
			'delete-plugin'       => 'delete',
			'update-plugin'       => 'update',
			'toggle-auto-updates' => 'update',
		);
		if ( ! isset( $map[ $ajax ] ) || empty( $_REQUEST['plugin'] ) ) {
			return;
		}
		$file = sanitize_text_field( wp_unslash( $_REQUEST['plugin'] ) );
		// Some callers send a slug or path rather than the plugin main file.
		$matched = $this->match_plugin_for_path( $file );
		if ( $matched ) {
			$file = $matched;
		}
		if ( false === $this->engine->resolve( 'plugin', $file, $map[ $ajax ], null, $user ) ) {
			wp_send_json_error(
				array(
					'slug'         => isset( $_REQUEST['slug'] ) ? sanitize_key( wp_unslash( $_REQUEST['slug'] ) ) : '',
					'errorCode'    => 'durmac_forbidden',
					'errorMessage' => __( 'You do not have permission to perform this action on this plugin.', 'codecaste-role-and-menu-access-control' ),
				),
				403
			);
		}
	}

	/**
	 * Filter installed plugins list for non-administrators.
	 *
	 * @param array $plugins
	 * @return array
	 */
	public function filter_plugin_list( $plugins ) {
		$user = wp_get_current_user();
		if ( ! $user || AccessValidator::is_administrator( $user ) ) {
			return $plugins;
		}

		if ( ! is_array( $plugins ) ) {
			return $plugins;
		}

		foreach ( $plugins as $file => $data ) {
			if ( false === $this->engine->resolve( 'plugin', $file, 'view', null, $user ) ) {
				unset( $plugins[ $file ] );
			}
		}

		return $plugins;
	}

	/**
	 * Filter action links (Activate, Deactivate, Delete, Update).
	 *
	 * @param array  $actions
	 * @param string $plugin_file
	 * @param array  $plugin_data
	 * @param string $context
	 * @return array
	 */
	public function filter_action_links( $actions, $plugin_file, $plugin_data, $context ) {
		$user = wp_get_current_user();
		if ( ! $user || AccessValidator::is_administrator( $user ) ) {
			return $actions;
		}

		if ( ! is_array( $actions ) ) {
			return $actions;
		}

		$restricted_actions = array( 'activate', 'deactivate', 'delete', 'update' );

		foreach ( $restricted_actions as $action ) {
			// Exact key match: a substring match would also strip "deactivate"
			// when only "activate" is denied (and vice versa is impossible, but
			// the reverse over-block is still wrong).
			if ( isset( $actions[ $action ] ) && false === $this->engine->resolve( 'plugin', $plugin_file, $action, null, $user ) ) {
				unset( $actions[ $action ] );
			}
		}

		return $actions;
	}

	/**
	 * Guard plugins.php actions against unauthorized operations.
	 */
	public function guard_plugins_page() {
		$user = wp_get_current_user();
		if ( ! $user || AccessValidator::is_administrator( $user ) ) {
			return;
		}

		// Mirror WordPress core ($_REQUEST precedence: POST overrides GET).
		$req_action  = isset( $_REQUEST['action'] ) ? sanitize_key( wp_unslash( $_REQUEST['action'] ) ) : '';
		$req_action2 = isset( $_REQUEST['action2'] ) ? sanitize_key( wp_unslash( $_REQUEST['action2'] ) ) : '';
		$action      = '';
		if ( '' !== $req_action && '-1' !== $req_action ) {
			$action = $req_action;
		} elseif ( '' !== $req_action2 && '-1' !== $req_action2 ) {
			$action = $req_action2;
		}

		if ( empty( $action ) ) {
			return;
		}

		// Check the union of `plugin` and `checked[]` so mixing allowed + restricted plugins cannot bypass the guard.
		$plugins = array();
		if ( ! empty( $_REQUEST['plugin'] ) ) {
			$plugins = array_merge( $plugins, array_map( 'sanitize_text_field', (array) wp_unslash( $_REQUEST['plugin'] ) ) );
		}
		if ( ! empty( $_REQUEST['checked'] ) ) {
			$plugins = array_merge( $plugins, array_map( 'sanitize_text_field', (array) wp_unslash( $_REQUEST['checked'] ) ) );
		}
		$plugins = array_values( array_unique( array_filter( $plugins ) ) );

		// Map request action to permission action. Auto-update toggles change
		// whether a plugin updates itself, so they require the update rule.
		$perm_action = '';
		if ( in_array( $action, array( 'activate', 'activate-selected' ), true ) ) {
			$perm_action = 'activate';
		} elseif ( in_array( $action, array( 'deactivate', 'deactivate-selected' ), true ) ) {
			$perm_action = 'deactivate';
		} elseif ( in_array( $action, array( 'delete', 'delete-selected' ), true ) ) {
			$perm_action = 'delete';
		} elseif ( in_array( $action, array( 'upgrade-plugin', 'update-selected' ), true ) ) {
			$perm_action = 'update';
		} elseif ( in_array( $action, array( 'enable-auto-update', 'disable-auto-update', 'enable-auto-update-selected', 'disable-auto-update-selected' ), true ) ) {
			$perm_action = 'update';
		}

		if ( empty( $perm_action ) || empty( $plugins ) ) {
			return;
		}

		// Fail closed if _wpnonce is missing or invalid.
		$nonce   = isset( $_REQUEST['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['_wpnonce'] ) ) : '';
		$is_bulk = in_array( $action, array( 'activate-selected', 'deactivate-selected', 'delete-selected', 'update-selected', 'enable-auto-update-selected', 'disable-auto-update-selected' ), true );
		$nonce_action = $is_bulk ? 'bulk-plugins' : $action . '-plugin_' . $plugins[0];
		if ( empty( $nonce ) || ! wp_verify_nonce( $nonce, $nonce_action ) ) {
			wp_die( esc_html__( 'The security check failed.', 'codecaste-role-and-menu-access-control' ), 403 );
		}

		foreach ( $plugins as $file ) {
			$file = sanitize_text_field( $file );
			if ( false === $this->engine->resolve( 'plugin', $file, $perm_action, null, $user ) ) {
				wp_die(
					sprintf(
						/* translators: %s: Plugin action name, such as activate, deactivate, or delete. */
						esc_html__( 'You do not have permission to %s this plugin.', 'codecaste-role-and-menu-access-control' ),
						esc_html( $perm_action )
					),
					esc_html__( 'Permission Denied', 'codecaste-role-and-menu-access-control' ),
					array( 'response' => 403, 'back_link' => true )
				);
			}
		}
	}

	/**
	 * Guard plugin update requests.
	 */
	public function guard_update_request() {
		$user = wp_get_current_user();
		if ( ! $user || AccessValidator::is_administrator( $user ) ) {
			return;
		}

		// Bulk update (update-core.php?action=do-plugin-upgrade) posts checked[].
		if ( ! empty( $_REQUEST['checked'] ) && is_array( $_REQUEST['checked'] ) ) {
			foreach ( array_map( 'sanitize_text_field', (array) wp_unslash( $_REQUEST['checked'] ) ) as $checked_file ) {
				if ( false === $this->engine->resolve( 'plugin', $checked_file, 'update', null, $user ) ) {
					wp_die(
						esc_html__( 'You do not have permission to update this plugin.', 'codecaste-role-and-menu-access-control' ),
						esc_html__( 'Permission Denied', 'codecaste-role-and-menu-access-control' ),
						array( 'response' => 403, 'back_link' => true )
					);
				}
			}
		}

		// update.php?action=update-selected&plugins=a/a.php,b/b.php (core reads the comma separated "plugins" query var).
		if ( ! empty( $_REQUEST['plugins'] ) && is_string( $_REQUEST['plugins'] ) ) {
			foreach ( array_filter( array_map( 'trim', explode( ',', sanitize_text_field( wp_unslash( $_REQUEST['plugins'] ) ) ) ) ) as $listed_file ) {
				if ( false === $this->engine->resolve( 'plugin', $listed_file, 'update', null, $user ) ) {
					wp_die(
						esc_html__( 'You do not have permission to update this plugin.', 'codecaste-role-and-menu-access-control' ),
						esc_html__( 'Permission Denied', 'codecaste-role-and-menu-access-control' ),
						array( 'response' => 403, 'back_link' => true )
					);
				}
			}
		}

		// update.php?action=upload-plugin can overwrite an existing plugin's
		// files; when the target plugin is named in `plugin`, the update rule
		// below applies to it. Brand-new uploads have no rules yet and fall
		// through to WordPress's own capability check (plus new-plugin policy).
		$file = isset( $_REQUEST['plugin'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['plugin'] ) ) : '';
		if ( ! empty( $file ) ) {
			// Accept plugin slugs / relative paths as well as main-file basenames.
			$matched = $this->match_plugin_for_path( $file );
			if ( $matched ) {
				$file = $matched;
			}
			if ( false === $this->engine->resolve( 'plugin', $file, 'update', null, $user ) ) {
				wp_die(
					esc_html__( 'You do not have permission to update this plugin.', 'codecaste-role-and-menu-access-control' ),
					esc_html__( 'Permission Denied', 'codecaste-role-and-menu-access-control' ),
					array( 'response' => 403, 'back_link' => true )
				);
			}
		}
	}

	/**
	 * Guard plugin-editor.php against editing plugins that the user is denied access to.
	 */
	public function guard_plugin_editor() {
		$user = wp_get_current_user();
		if ( ! $user || AccessValidator::is_administrator( $user ) ) {
			return;
		}

		$plugin = isset( $_REQUEST['plugin'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['plugin'] ) ) : '';
		$file   = isset( $_REQUEST['file'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['file'] ) ) : '';
		$target = $plugin ? $plugin : $file;

		if ( '' === $target ) {
			return;
		}

		$matched = $this->match_plugin_for_path( $target );

		if ( $matched && ( false === $this->engine->resolve( 'plugin', $matched, 'view', null, $user ) || false === $this->engine->resolve( 'plugin', $matched, 'access', null, $user ) || false === $this->engine->resolve( 'plugin', $matched, 'update', null, $user ) ) ) {
			wp_die(
				esc_html__( 'You do not have permission to edit this plugin.', 'codecaste-role-and-menu-access-control' ),
				esc_html__( 'Permission Denied', 'codecaste-role-and-menu-access-control' ),
				array( 'response' => 403, 'back_link' => true )
			);
		}
	}

	/**
	 * Match a plugin slug or relative file path to its installed plugin main file.
	 *
	 * @param string $target Plugin file or relative path.
	 * @return string Matched plugin main file, or empty string.
	 */
	private function match_plugin_for_path( $target ) {
		if ( '' === $target ) {
			return '';
		}
		$all_plugins = ( new PluginDiscovery() )->get();
		foreach ( array_keys( $all_plugins ) as $p_file ) {
			$dir = dirname( $p_file );
			if ( $target === $p_file || ( '.' !== $dir && 0 === strpos( $target, $dir . '/' ) ) ) {
				return $p_file;
			}
		}
		return '';
	}

	/**
	 * Apply newly installed/activated plugin default policy.
	 *
	 * @param string $plugin_file
	 * @param bool   $network_wide
	 */
	public function on_activated_plugin( $plugin_file, $network_wide = false ) {
		delete_transient( PluginDiscovery::TRANSIENT_KEY );

		$policy = $this->settings->get( 'new_plugin_policy', 'restrict' );
		if ( 'allow' === $policy ) {
			return; // Don't restrict if policy is allow
		}

		$added = $this->restrict_plugins( array( sanitize_text_field( $plugin_file ) ) );
		if ( $added > 0 ) {
			set_transient( 'durmac_auto_restricted_plugin_notice_' . get_current_user_id(), sanitize_text_field( $plugin_file ), 60 );
		}
	}

	/**
	 * Inform administrators when a newly activated plugin was automatically hidden from non-admins.
	 */
	public function render_auto_restricted_notice() {
		if ( ! AccessValidator::can_manage() ) {
			return;
		}
		$key         = 'durmac_auto_restricted_plugin_notice_' . get_current_user_id();
		$plugin_file = get_transient( $key );
		if ( empty( $plugin_file ) ) {
			return;
		}
		delete_transient( $key );

		$plugin_name = $plugin_file;
		if ( ! function_exists( 'get_plugin_data' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		$full_path = WP_PLUGIN_DIR . '/' . $plugin_file;
		if ( file_exists( $full_path ) ) {
			$pdata = get_plugin_data( $full_path, false, false );
			if ( ! empty( $pdata['Name'] ) ) {
				$plugin_name = $pdata['Name'];
			}
		}

		$url = \CodeCaste\RoleAccessManager\Helpers\durmac_admin_url( 'durmac-plugins' );
		echo '<div class="notice notice-info is-dismissible"><p>';
		printf(
			/* translators: %s: Plugin name. */
			esc_html__( 'We hid "%s" from non-administrators to keep your site safe.', 'codecaste-role-and-menu-access-control' ),
			esc_html( $plugin_name )
		);
		echo ' <a href="' . esc_url( $url ) . '" class="button button-small" style="margin-left:8px;">' . esc_html__( 'Allow it', 'codecaste-role-and-menu-access-control' ) . '</a>';
		echo ' <button type="button" class="button button-small notice-dismiss-inline" onclick="this.closest(\'.notice\').remove();" style="margin-left:4px;">' . esc_html__( 'Keep hidden', 'codecaste-role-and-menu-access-control' ) . '</button>';
		echo '</p></div>';
	}

	/**
	 * Apply the "restrict" policy to plugins that are already installed.
	 * Only fills gaps: a role that already has a rule for the plugin is never changed.
	 *
	 * @param string[] $plugin_files
	 * @return int Number of rules added.
	 */
	public function restrict_plugins( array $plugin_files ) {
		$rules = $this->engine->get_rules();
		$roles = wp_roles()->roles;
		$added = 0;

		foreach ( $plugin_files as $plugin_file ) {
			if ( empty( $plugin_file ) || ( defined( 'DURMAC_BASENAME' ) && DURMAC_BASENAME === $plugin_file ) ) {
				continue;
			}
			foreach ( array_keys( $roles ) as $role_slug ) {
				if ( 'administrator' === $role_slug ) {
					continue;
				}
				foreach ( array( 'view', 'activate', 'deactivate', 'update', 'delete' ) as $act ) {
					if ( ! isset( $rules['plugins'][ $role_slug ][ $plugin_file ][ $act ] ) ) {
						$rules['plugins'][ $role_slug ][ $plugin_file ][ $act ] = 'deny';
						$added++;
					}
				}
			}
		}

		if ( $added ) {
			$this->engine->save_rules( $rules );
		}
		return $added;
	}
}
