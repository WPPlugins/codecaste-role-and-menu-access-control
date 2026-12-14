<?php
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals,WordPress.Security.NonceVerification.Recommended,WordPress.Security.NonceVerification.Missing
/**
 * Global Settings View
 *
 * @package CodeCaste\RoleAccessManager\Admin
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require DURMAC_PATH . 'admin/partials/admin-header.php';
require DURMAC_PATH . 'admin/partials/admin-notices.php';
?>

<!-- Advanced Separate Actions -->
<details class="durmac-card durmac-advanced-panel durmac-mt-16">
	<summary class="durmac-advanced-summary">
		<div>
			<span class="durmac-tier-badge durmac-tier-advanced"><?php esc_html_e( 'Advanced (only if you need it)', 'codecaste-role-and-menu-access-control' ); ?></span>
			<strong><?php esc_html_e( 'One-Click Maintenance & Compatibility', 'codecaste-role-and-menu-access-control' ); ?></strong>
			<span class="description"><?php esc_html_e( 'Lock existing plugins, refresh detected menus, or restore original WordPress permissions.', 'codecaste-role-and-menu-access-control' ); ?></span>
		</div>
		<span class="dashicons dashicons-arrow-down-alt2 durmac-advanced-chevron" aria-hidden="true"></span>
	</summary>

	<div class="durmac-advanced-body">
		<div class="durmac-advanced-block">
			<h4><?php esc_html_e( 'Protect Already-Installed Plugins', 'codecaste-role-and-menu-access-control' ); ?></h4>
			<p class="description">
				<?php esc_html_e( 'Use this when you first install the plugin and want to hide all existing plugins from non-administrators in one click.', 'codecaste-role-and-menu-access-control' ); ?>
			</p>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>" onsubmit="return confirm('<?php echo esc_js( __( 'Restrict all installed plugins for non-administrator roles that have no rule yet?', 'codecaste-role-and-menu-access-control' ) ); ?>');">
				<?php \CodeCaste\RoleAccessManager\Security\NonceManager::field( 'apply_plugin_policy' ); ?>
				<input type="hidden" name="durmac_action" value="apply_plugin_policy">
				<input type="hidden" name="return_page" value="durmac-settings">
				<button type="submit" class="button"><span class="dashicons dashicons-lock"></span> <?php esc_html_e( 'Restrict Existing Plugins for Non-Admins', 'codecaste-role-and-menu-access-control' ); ?></button>
			</form>
		</div>

		<?php if ( ! empty( $has_legacy_cap ) ) : ?>
		<div class="durmac-advanced-block">
			<h4><?php esc_html_e( 'Restore Original WordPress Permissions', 'codecaste-role-and-menu-access-control' ); ?></h4>
			<p class="description">
				<?php esc_html_e( 'Use this only if you upgraded from an older version that edited WordPress user types directly. Your current rules keep working.', 'codecaste-role-and-menu-access-control' ); ?>
			</p>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>" onsubmit="return confirm('<?php echo esc_js( __( 'Restore original WordPress permissions?', 'codecaste-role-and-menu-access-control' ) ); ?>');">
				<?php \CodeCaste\RoleAccessManager\Security\NonceManager::field( 'restore_capabilities' ); ?>
				<input type="hidden" name="durmac_action" value="restore_capabilities">
				<button type="submit" class="button"><span class="dashicons dashicons-undo"></span> <?php esc_html_e( 'Restore Original Permissions', 'codecaste-role-and-menu-access-control' ); ?></button>
			</form>
		</div>
		<?php endif; ?>

		<div class="durmac-advanced-block">
			<h4><?php esc_html_e( 'Refresh Detected Menus & Plugins', 'codecaste-role-and-menu-access-control' ); ?></h4>
			<p class="description">
				<?php esc_html_e( 'Use this if you just added a new plugin or menu and it has not appeared in the list yet.', 'codecaste-role-and-menu-access-control' ); ?>
			</p>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>">
				<?php \CodeCaste\RoleAccessManager\Security\NonceManager::field( 'refresh_discovery' ); ?>
				<input type="hidden" name="durmac_action" value="refresh_discovery">
				<button type="submit" class="button">
					<span class="dashicons dashicons-update"></span> <?php esc_html_e( 'Refresh Menu & Plugin Cache', 'codecaste-role-and-menu-access-control' ); ?>
				</button>
			</form>
		</div>

		<div class="durmac-advanced-block durmac-info-box">
			<h4><?php esc_html_e( 'How This Plugin Protects Your Site', 'codecaste-role-and-menu-access-control' ); ?></h4>
			<ul>
				<li>
					<strong><?php esc_html_e( 'Safe & Reversible:', 'codecaste-role-and-menu-access-control' ); ?></strong>
					<?php esc_html_e( 'Your rules are enforced only while this plugin is active and never permanently alter WordPress roles.', 'codecaste-role-and-menu-access-control' ); ?>
				</li>
				<li>
					<strong><?php esc_html_e( 'Menu + Direct Link Protection:', 'codecaste-role-and-menu-access-control' ); ?></strong>
					<?php esc_html_e( 'Blocked screens are hidden from the sidebar and also blocked if someone tries to open the URL directly.', 'codecaste-role-and-menu-access-control' ); ?>
				</li>
				<li>
					<strong><?php esc_html_e( 'Admin Lockout Protection:', 'codecaste-role-and-menu-access-control' ); ?></strong>
					<?php esc_html_e( 'The plugin ensures at least one active Administrator always remains so you never lock yourself out.', 'codecaste-role-and-menu-access-control' ); ?>
				</li>
			</ul>
		</div>
	</div>
</details>

