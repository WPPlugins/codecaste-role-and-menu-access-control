<?php
/**
 * Main Plugin Orchestrator
 *
 * @package CodeCaste\RoleAccessManager
 */

namespace CodeCaste\RoleAccessManager;

use CodeCaste\RoleAccessManager\Core\PermissionEngine;
use CodeCaste\RoleAccessManager\Roles\RoleManager;
use CodeCaste\RoleAccessManager\Roles\UserRestrictions;
use CodeCaste\RoleAccessManager\Security\AdminGuard;
use CodeCaste\RoleAccessManager\Admin\Admin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Plugin class.
 */
class Plugin {

	/**
	 * @var PermissionEngine
	 */
	private $engine;

	/**
	 * @var RoleManager
	 */
	private $role_manager;

	/**
	 * @var Admin
	 */
	private $admin;

	/**
	 * @var UserRestrictions
	 */
	private $user_restrictions;

	/**
	 * Run the plugin subsystems.
	 */
	public function run() {
		LegacyMigration::run();
		$this->engine       = new PermissionEngine();
		$this->role_manager = new RoleManager();
		$this->user_restrictions = new UserRestrictions();
		$this->admin             = new Admin( $this->engine, $this->role_manager, $this->user_restrictions );

		// Register core permission and authorization hooks
		$this->engine->register();
		$this->user_restrictions->register();
		( new AdminGuard() )->register();

		// Register administration screens
		if ( is_admin() ) {
			$this->admin->register();
		}
	}

}
