<?php
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals,WordPress.Security.NonceVerification.Recommended,WordPress.Security.NonceVerification.Missing
/**
 * Admin Header & Navigation Tabs
 *
 * @package CodeCaste\RoleAccessManager\Admin
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$durmac_current_page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : 'durmac-roles';

$durmac_nav_items = array(
	'durmac-roles'    => array(
		'label' => __( 'Roles', 'codecaste-role-and-menu-access-control' ),
		'icon'  => 'dashicons-groups',
	),
	'durmac-restrictions' => array(
		'label' => __( 'User Restrictions', 'codecaste-role-and-menu-access-control' ),
		'icon'  => 'dashicons-admin-users',
	),
);

$durmac_sub_items = array(
	'durmac-roles'   => array( 'label' => __( 'Roles', 'codecaste-role-and-menu-access-control' ) ),
	'durmac-content' => array( 'label' => __( 'Content Access', 'codecaste-role-and-menu-access-control' ) ),
	'durmac-menus'   => array( 'label' => __( 'Admin Menus', 'codecaste-role-and-menu-access-control' ) ),
	'durmac-plugins' => array( 'label' => __( 'Plugin Access', 'codecaste-role-and-menu-access-control' ) ),
);
$durmac_in_role_group = isset( $durmac_sub_items[ $durmac_current_page ] );
$durmac_roles_count   = count( wp_roles()->get_names() );
$durmac_td            = 'codecaste-role-and-menu-access-control';
$durmac_url           = '\CodeCaste\RoleAccessManager\Helpers\durmac_admin_url';
if ( isset( $durmac_nav_items[ $durmac_current_page ] ) ) {
	$durmac_page_label = $durmac_nav_items[ $durmac_current_page ]['label'];
} elseif ( $durmac_in_role_group ) {
	$durmac_page_label = __( 'Roles', 'codecaste-role-and-menu-access-control' );
} else {
	$durmac_page_label = __( 'Roles', 'codecaste-role-and-menu-access-control' );
}
?>
<hr class="wp-header-end">
<div class="durmac-shell">

	<!-- Sidebar -->
	<aside class="durmac-side">
		<div class="durmac-brand">
			<div class="durmac-brand-emblem" aria-hidden="true">
				<svg width="22" height="22" viewBox="0 0 24 24" fill="none">
					<path d="M12 2L4 5.5V11.5C4 16.8 7.4 21.6 12 23C16.6 21.6 20 16.8 20 11.5V5.5L12 2Z" fill="currentColor" fill-opacity=".18" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/>
					<path d="M9 12.2L11.1 14.3L15.2 9.8" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>
				</svg>
			</div>
			<div class="durmac-brand-text">
				<div class="durmac-brand-title"><?php esc_html_e( 'Role and Menu Access Control', 'codecaste-role-and-menu-access-control' ); ?></div>
			</div>
		</div>

		<nav class="durmac-nav" aria-label="<?php esc_attr_e( 'Main Plugin Navigation', 'codecaste-role-and-menu-access-control' ); ?>">
			<?php foreach ( $durmac_nav_items as $durmac_tab_slug => $durmac_tab_data ) : ?>
				<?php $durmac_is_active = ( $durmac_current_page === $durmac_tab_slug ) || ( 'durmac-roles' === $durmac_tab_slug && ( $durmac_in_role_group || 'durmac-overview' === $durmac_current_page ) ); ?>
				<a href="<?php echo esc_url( $durmac_url( $durmac_tab_slug ) ); ?>" class="durmac-nav-item<?php echo $durmac_is_active ? ' is-active' : ''; ?>"<?php echo $durmac_is_active ? ' aria-current="page"' : ''; ?>>
					<span class="dashicons <?php echo esc_attr( $durmac_tab_data['icon'] ); ?>" aria-hidden="true"></span>
					<span class="durmac-nav-label"><?php echo esc_html( $durmac_tab_data['label'] ); ?></span>
					<?php if ( 'durmac-roles' === $durmac_tab_slug ) : ?>
						<span class="durmac-nav-count"><?php echo esc_html( $durmac_roles_count ); ?></span>
					<?php endif; ?>
				</a>
			<?php endforeach; ?>
		</nav>

		<div class="durmac-side-foot">
			<div class="durmac-nav-refresh-wrap">
				<form method="post" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>" class="durmac-nav-refresh-form">
					<?php \CodeCaste\RoleAccessManager\Security\NonceManager::field( 'refresh_discovery' ); ?>
					<input type="hidden" name="durmac_action" value="refresh_discovery">
					<input type="hidden" name="return_page" value="<?php echo esc_attr( $durmac_current_page ); ?>">
					<button type="submit" class="durmac-nav-item durmac-nav-refresh-btn">
						<span class="dashicons dashicons-update" aria-hidden="true"></span>
						<span class="durmac-nav-label"><?php esc_html_e( 'Refresh Cache', 'codecaste-role-and-menu-access-control' ); ?></span>
					</button>
				</form>
				<span class="durmac-nav-info-wrap" tabindex="0" aria-label="<?php esc_attr_e( 'Why clear this cache?', 'codecaste-role-and-menu-access-control' ); ?>">
					<span class="durmac-nav-info-mark" aria-hidden="true">!</span>
					<span class="durmac-nav-info-tooltip" role="tooltip">
						<strong><?php esc_html_e( 'Why clear this cache?', 'codecaste-role-and-menu-access-control' ); ?></strong>
						<?php esc_html_e( 'This plugin saves a list of your site’s menus, plugins, and content types so pages load fast. Click Refresh Cache if you recently installed, updated, or removed a plugin or menu and it has not appeared or updated yet.', 'codecaste-role-and-menu-access-control' ); ?>
					</span>
				</span>
			</div>

			<?php
			$durmac_cc_count   = count( \CodeCaste\RoleAccessManager\Admin\MenuFolder::get_active_codecaste_plugins() );
			$durmac_cc_multi   = ( $durmac_cc_count > 1 );
			$durmac_cc_ungroup = $durmac_cc_multi && (bool) ( new \CodeCaste\RoleAccessManager\Core\Settings() )->get( 'ungroup_codecaste_menus', false );
			?>
			<div class="durmac-side-folder-box<?php echo $durmac_cc_multi ? '' : ' is-disabled'; ?>">
				<form method="post" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>" class="durmac-side-folder-form">
					<?php \CodeCaste\RoleAccessManager\Security\NonceManager::field( 'toggle_codecaste_folder' ); ?>
					<input type="hidden" name="durmac_action" value="toggle_codecaste_folder">
					<input type="hidden" name="return_page" value="<?php echo esc_attr( $durmac_current_page ); ?>">
					<input type="hidden" name="ungroup_codecaste_menus" value="0">
					<div class="durmac-side-folder-row">
						<span class="durmac-side-folder-title"><?php esc_html_e( 'Separate Menus', 'codecaste-role-and-menu-access-control' ); ?></span>
						<span class="durmac-nav-info-wrap" tabindex="0" aria-label="<?php esc_attr_e( 'What does this switch do?', 'codecaste-role-and-menu-access-control' ); ?>">
							<span class="durmac-nav-info-mark" aria-hidden="true">!</span>
							<span class="durmac-nav-info-tooltip" role="tooltip">
								<strong><?php esc_html_e( 'What does this switch do?', 'codecaste-role-and-menu-access-control' ); ?></strong>
								<?php esc_html_e( 'When OFF (default), all active CodeCaste plugins are grouped inside one CodeCaste folder menu. Turn ON to show each plugin separately in its normal sidebar location. Only works when 2 or more CodeCaste plugins are active.', 'codecaste-role-and-menu-access-control' ); ?>
							</span>
						</span>
						<label class="durmac-switch durmac-side-folder-switch">
							<input type="checkbox" name="ungroup_codecaste_menus" value="1" <?php checked( $durmac_cc_ungroup ); ?> <?php disabled( ! $durmac_cc_multi ); ?> onchange="this.form.submit();">
							<span class="durmac-switch-track" aria-hidden="true"></span>
							<span class="screen-reader-text"><?php esc_html_e( 'Show CodeCaste plugins separately', 'codecaste-role-and-menu-access-control' ); ?></span>
						</label>
					</div>
					<p class="durmac-side-folder-desc">
						<?php
						if ( $durmac_cc_multi ) {
							esc_html_e( 'OFF = CodeCaste folder. ON = normal menus.', 'codecaste-role-and-menu-access-control' );
						} else {
							esc_html_e( 'Needs 2+ active CodeCaste plugins.', 'codecaste-role-and-menu-access-control' );
						}
						?>
					</p>
				</form>
			</div>
		</div>

	</aside>

	<!-- Top bar -->
	<header class="durmac-topbar">
		<div class="durmac-topbar-title-wrap">
			<div class="durmac-topbar-title" role="heading" aria-level="2"><?php echo esc_html( $durmac_page_label ); ?></div>
			<?php if ( in_array( $durmac_current_page, array( 'durmac-roles', 'durmac-overview' ), true ) && empty( $_GET['role'] ) && empty( $_GET['action'] ) ) : ?>
				<p class="durmac-topbar-desc"><?php esc_html_e( 'A user role decides what a person can do on your site. Example: "Blog Writer" can write posts but cannot delete them.', 'codecaste-role-and-menu-access-control' ); ?></p>
			<?php endif; ?>
		</div>
		<div class="durmac-topbar-actions">
			<?php if ( 'durmac-overview' !== $durmac_current_page && 'durmac-roles' !== $durmac_current_page ) : ?>
				<a class="durmac-btn durmac-btn-lime" href="<?php echo esc_url( $durmac_url( 'durmac-roles', array( 'action' => 'add' ) ) ); ?>">
					<span class="dashicons dashicons-plus-alt2" aria-hidden="true"></span>
					<span class="durmac-btn-text"><?php esc_html_e( 'Create New Role', 'codecaste-role-and-menu-access-control' ); ?></span>
				</a>
			<?php endif; ?>
		</div>
	</header>

	<div class="durmac-shell-body">

<?php
// Shared confirmation dialog: available on every screen that uses this header.
require DURMAC_PATH . 'admin/partials/confirmation-dialog.php';
?>
