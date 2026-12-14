<?php
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals,WordPress.Security.NonceVerification.Recommended,WordPress.Security.NonceVerification.Missing
/**
 * Confirmation Dialog Partial
 *
 * @package CodeCaste\RoleAccessManager\Admin
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div id="durmac-confirm-modal" class="durmac-modal" style="display:none;" aria-hidden="true" role="dialog" aria-modal="true" aria-labelledby="durmac-modal-title">
	<div class="durmac-modal-overlay"></div>
	<div class="durmac-modal-content">
		<div class="durmac-modal-header">
			<h2 id="durmac-modal-title"><?php esc_html_e( 'Confirm Action', 'codecaste-role-and-menu-access-control' ); ?></h2>
			<button type="button" class="durmac-modal-close" aria-label="<?php esc_attr_e( 'Close', 'codecaste-role-and-menu-access-control' ); ?>">&times;</button>
		</div>
		<div class="durmac-modal-body">
			<p id="durmac-modal-message"><?php esc_html_e( 'Are you sure you want to proceed?', 'codecaste-role-and-menu-access-control' ); ?></p>
		</div>
		<div class="durmac-modal-footer">
			<button type="button" id="durmac-modal-cancel" class="button durmac-modal-cancel"><?php esc_html_e( 'Cancel', 'codecaste-role-and-menu-access-control' ); ?></button>
			<button type="button" id="durmac-modal-confirm" class="button button-primary durmac-modal-confirm"><?php esc_html_e( 'Confirm', 'codecaste-role-and-menu-access-control' ); ?></button>
		</div>
	</div>
</div>
