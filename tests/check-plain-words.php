<?php
/**
 * Automated plain-words check for visible UI strings (Task 2.2).
 *
 * Scans admin/, includes/, and assets/js/admin.js for banned technical words
 * in translated/visible UI strings, and prints the total number of strings checked.
 *
 * @package CodeCaste\RoleAccessManager
 */

if ( ! defined( 'ABSPATH' ) ) {
	if ( 'cli' !== PHP_SAPI ) {
		exit;
	}
}

( static function () {
	$base_dir = dirname( __DIR__ );
	$dirs     = array(
		$base_dir . '/admin',
		$base_dir . '/includes',
	);

	$banned  = array( 'slug', 'role slug', 'inherit', 'inherited', 'taxonomy', 'taxonomies', 'capability', 'capabilities' );
	$errors  = array();
	$checked = 0;

	foreach ( $dirs as $dir ) {
		$it = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $dir ) );
		foreach ( $it as $file ) {
			if ( ! $file->isFile() || 'php' !== $file->getExtension() ) {
				continue;
			}
			$lines = file( $file->getPathname() );
			foreach ( $lines as $num => $line ) {
				if ( preg_match_all( '/(?:__|esc_html__|esc_attr__|esc_html_e|esc_attr_e|_n)\(\s*[\'"]([^\'"]+)[\'"]/', $line, $matches ) ) {
					foreach ( $matches[1] as $ui_str ) {
						$checked++;
						foreach ( $banned as $word ) {
							if ( preg_match( '/\b' . preg_quote( $word, '/' ) . '\b/i', $ui_str ) ) {
								$errors[] = sprintf( '%s:%d -> "%s" (banned word: %s)', str_replace( $base_dir . '/', '', $file->getPathname() ), $num + 1, $ui_str, $word );
							}
						}
					}
				}
			}
		}
	}

	// Scan visible UI strings in assets/js/admin.js (confirm/alert/text/html string literals).
	$js_file = $base_dir . '/assets/js/admin.js';
	if ( file_exists( $js_file ) ) {
		$js_lines = file( $js_file );
		foreach ( $js_lines as $num => $line ) {
			if ( preg_match_all( '/(?:confirm|text|html|alert)\(\s*[\'"]([^\'"]+)[\'"]/', $line, $matches ) ) {
				foreach ( $matches[1] as $ui_str ) {
					$checked++;
					foreach ( $banned as $word ) {
						if ( preg_match( '/\b' . preg_quote( $word, '/' ) . '\b/i', $ui_str ) ) {
							$errors[] = sprintf( 'assets/js/admin.js:%d -> "%s" (banned word: %s)', $num + 1, $ui_str, $word );
						}
					}
				}
			}
		}
	}

	if ( ! empty( $errors ) ) {
		echo "Checked " . (int) $checked . " UI strings. Found banned technical words:\n";
		foreach ( $errors as $err ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CLI-only test script output.
			echo "  - {$err}\n";
		}
		exit( 1 );
	}

	echo "OK: Checked " . (int) $checked . " UI strings across admin/, includes/, and assets/js/admin.js. No banned technical words found.\n";
	exit( 0 );
} )();
