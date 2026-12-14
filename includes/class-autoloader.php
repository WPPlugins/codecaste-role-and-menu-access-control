<?php
/**
 * Plugin Autoloader
 *
 * @package CodeCaste\RoleAccessManager
 */

namespace CodeCaste\RoleAccessManager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Autoloader class.
 */
class Autoloader {

	/**
	 * Register the autoloader.
	 */
	public static function register() {
		spl_autoload_register( array( __CLASS__, 'autoload' ) );
	}

	/**
	 * Autoload callback.
	 *
	 * @param string $class Fully qualified class name.
	 */
	public static function autoload( $class ) {
		$prefix = 'CodeCaste\\RoleAccessManager\\';
		if ( strpos( $class, $prefix ) !== 0 ) {
			return;
		}

		$relative = substr( $class, strlen( $prefix ) );

		// Direct classes in includes/ or admin/
		if ( 'Plugin' === $relative ) {
			$file = DURMAC_PATH . 'includes/class-plugin.php';
			if ( is_readable( $file ) ) {
				require_once $file;
			}
			return;
		}

		if ( 'LegacyMigration' === $relative ) {
			$file = DURMAC_PATH . 'includes/class-legacy-migration.php';
			if ( is_readable( $file ) ) {
				require_once $file;
			}
			return;
		}

		if ( 'Activator' === $relative || 'Deactivator' === $relative ) {
			$file = DURMAC_PATH . 'includes/class-' . strtolower( $relative ) . '.php';
			if ( is_readable( $file ) ) {
				require_once $file;
			}
			return;
		}

		if ( 'Admin\\Admin' === $relative ) {
			$file = DURMAC_PATH . 'admin/class-admin.php';
			if ( is_readable( $file ) ) {
				require_once $file;
			}
			return;
		}

		$map = array(
			'Core\\'     => 'includes/Core/',
			'Roles\\'    => 'includes/Roles/',
			'Content\\'  => 'includes/Content/',
			'Admin\\'    => 'includes/Admin/',
			'Plugins\\'  => 'includes/Plugins/',
			'Security\\' => 'includes/Security/',
			'Helpers\\'  => 'includes/Helpers/',
		);

		foreach ( $map as $namespace => $folder ) {
			if ( strpos( $relative, $namespace ) === 0 ) {
				$name = substr( $relative, strlen( $namespace ) );
				$file_name = 'class-' . self::class_to_filename( $name ) . '.php';
				$file = DURMAC_PATH . $folder . $file_name;
				if ( is_readable( $file ) ) {
					require_once $file;
				}
				return;
			}
		}
	}

	/**
	 * Converts CamelCase to kebab-case filename.
	 *
	 * @param string $class_name
	 * @return string
	 */
	private static function class_to_filename( $class_name ) {
		$kebab = strtolower( preg_replace( '/(?<!^)[A-Z]/', '-$0', $class_name ) );
		return str_replace( '_', '-', $kebab );
	}
}
