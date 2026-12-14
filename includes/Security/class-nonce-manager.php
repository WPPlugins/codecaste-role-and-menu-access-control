<?php
/**
 * Nonce Manager
 *
 * @package CodeCaste\RoleAccessManager\Security
 */

namespace CodeCaste\RoleAccessManager\Security;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
// phpcs:disable WordPress.Security.NonceVerification.Recommended

/**
 * NonceManager class.
 */
class NonceManager {

	/**
	 * Nonce action prefix.
	 */
	const PREFIX = 'durmac_';

	/**
	 * Output or return a nonce hidden input field.
	 *
	 * @param string $action
	 * @param bool   $echo
	 * @return string
	 */
	public static function field( $action, $echo = true ) {
		return wp_nonce_field( self::PREFIX . $action, '_durmac_nonce', true, $echo );
	}

	/**
	 * Verify request nonce.
	 *
	 * @param string $action
	 * @param string $query_arg
	 * @return bool
	 */
	public static function verify( $action, $query_arg = '_durmac_nonce' ) {
		$nonce = '';
		if ( isset( $_POST[ $query_arg ] ) ) {
			$nonce = sanitize_text_field( wp_unslash( $_POST[ $query_arg ] ) );
		} elseif ( isset( $_POST['_wpnonce'] ) ) {
			$nonce = sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) );
		}

		if ( ! $nonce || ! wp_verify_nonce( $nonce, self::PREFIX . $action ) ) {
			wp_die(
				esc_html__( 'Security check failed. Please refresh the page and try again.', 'codecaste-role-and-menu-access-control' ),
				esc_html__( 'Security Error', 'codecaste-role-and-menu-access-control' ),
				array( 'response' => 403, 'back_link' => true )
			);
		}

		return true;
	}
}
