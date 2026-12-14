<?php
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals,WordPress.Security.NonceVerification.Recommended,WordPress.Security.NonceVerification.Missing
/**
 * Admin Menu Access Dedicated Screen View
 *
 * @package CodeCaste\RoleAccessManager\Admin
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require DURMAC_PATH . 'admin/partials/admin-header.php';
require DURMAC_PATH . 'admin/partials/admin-notices.php';
?>

<div class="durmac-section-header">
		<h2><?php esc_html_e( 'Admin Menu Access', 'codecaste-role-and-menu-access-control' ); ?></h2>
		<p class="description">
			<?php esc_html_e( 'Choose which items this user type sees in the left dashboard menu, and whether they can open those pages.', 'codecaste-role-and-menu-access-control' ); ?>
		</p>
	</div>

	<?php if ( empty( $selected ) || ! get_role( $selected ) ) : ?>
		<?php
		$durmac_picker_page = 'durmac-menus';
		require DURMAC_PATH . 'admin/partials/role-picker.php';
		?>
	<?php else : ?>
		<div class="durmac-role-selector-bar">
			<form method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>">
				<input type="hidden" name="page" value="durmac-menus">
				<label for="durmac_menu_role_select"><strong><?php esc_html_e( 'Select Role to Configure:', 'codecaste-role-and-menu-access-control' ); ?></strong></label>
				<select id="durmac_menu_role_select" name="role" onchange="this.form.submit();">
					<?php foreach ( $roles as $durmac_slug => $durmac_data ) : ?>
						<option value="<?php echo esc_attr( $durmac_slug ); ?>" <?php selected( $selected, $durmac_slug ); ?>>
							<?php echo esc_html( translate_user_role( $durmac_data['name'] ) . " ($durmac_slug)" ); ?>
						</option>
					<?php endforeach; ?>
				</select>
				<noscript><button class="button"><?php esc_html_e( 'Select', 'codecaste-role-and-menu-access-control' ); ?></button></noscript>
			</form>
		</div>
		<?php
		$durmac_role_name = isset( $roles[ $selected ]['name'] ) ? translate_user_role( $roles[ $selected ]['name'] ) : $selected;
		?>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>" class="durmac-permissions-form">
			<?php \CodeCaste\RoleAccessManager\Security\NonceManager::field( 'update_role' ); ?>
			<input type="hidden" name="durmac_action" value="update_role">
			<input type="hidden" name="role_slug" value="<?php echo esc_attr( $selected ); ?>">
			<input type="hidden" name="role_name" value="<?php echo esc_attr( $durmac_role_name ); ?>">
			<input type="hidden" name="durmac_redirect_page" value="durmac-menus">

			<div class="durmac-card">
				<div class="durmac-card-header-flex">
					<div>
						<?php /* translators: %s: Role name. */ ?>
						<h3><?php echo esc_html( sprintf( __( 'Admin Menu Configuration for "%s"', 'codecaste-role-and-menu-access-control' ), $durmac_role_name ) ); ?></h3>
						<p class="description">
							<?php esc_html_e( 'Hide from WP-Admin menu removes the menu item. Block page URL prevents opening the page even via a direct link.', 'codecaste-role-and-menu-access-control' ); ?>
						</p>
					</div>
					<div class="durmac-table-filter">
						<label for="durmac-search-menus-table" class="screen-reader-text"><?php esc_html_e( 'Filter menus', 'codecaste-role-and-menu-access-control' ); ?></label>
						<input type="search" id="durmac-search-menus-table" class="durmac-search-table regular-text" data-table="durmac-menus-table" placeholder="<?php esc_attr_e( 'Filter menus...', 'codecaste-role-and-menu-access-control' ); ?>">
					</div>
				</div>

				<table class="widefat striped durmac-permissions-table durmac-menu-table" id="durmac-menus-table">
					<thead>
						<tr>
							<th scope="col"><?php esc_html_e( 'Sidebar Menu / Submenu', 'codecaste-role-and-menu-access-control' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Hide from WP-Admin menu', 'codecaste-role-and-menu-access-control' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Block page URL', 'codecaste-role-and-menu-access-control' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $menus as $durmac_parent_slug => $durmac_menu_data ) : ?>
							<?php
							$durmac_p_vis = \CodeCaste\RoleAccessManager\Helpers\durmac_rule_value( 'menu', $selected, $durmac_parent_slug, 'visibility' );
							$durmac_p_acc = \CodeCaste\RoleAccessManager\Helpers\durmac_rule_value( 'menu', $selected, $durmac_parent_slug, 'access' );
							?>
							<tr class="durmac-parent-menu-row">
								<td class="durmac-target-cell">
									<strong><?php echo esc_html( $durmac_menu_data['title'] ); ?></strong>
									<br><code><?php echo esc_html( $durmac_parent_slug ); ?></code>
								</td>
								<td>
									<select name="durmac_menu[<?php echo esc_attr( $durmac_parent_slug ); ?>][visibility]" class="durmac-perm-select <?php echo esc_attr( $durmac_p_vis ); ?>">
										<option value=""><?php esc_html_e( 'Use WordPress default', 'codecaste-role-and-menu-access-control' ); ?></option>
										<option value="allow" <?php selected( $durmac_p_vis, 'allow' ); ?>><?php esc_html_e( 'Show Menu', 'codecaste-role-and-menu-access-control' ); ?></option>
										<option value="deny" <?php selected( $durmac_p_vis, 'deny' ); ?>><?php esc_html_e( 'Hide Menu', 'codecaste-role-and-menu-access-control' ); ?></option>
									</select>
								</td>
								<td>
									<select name="durmac_menu[<?php echo esc_attr( $durmac_parent_slug ); ?>][access]" class="durmac-perm-select <?php echo esc_attr( $durmac_p_acc ); ?>">
										<option value=""><?php esc_html_e( 'Use WordPress default', 'codecaste-role-and-menu-access-control' ); ?></option>
										<option value="allow" <?php selected( $durmac_p_acc, 'allow' ); ?>><?php esc_html_e( 'Allow Access', 'codecaste-role-and-menu-access-control' ); ?></option>
										<option value="deny" <?php selected( $durmac_p_acc, 'deny' ); ?>><?php esc_html_e( 'Restrict Access', 'codecaste-role-and-menu-access-control' ); ?></option>
									</select>
								</td>
							</tr>

							<?php if ( ! empty( $durmac_menu_data['children'] ) ) : ?>
								<?php foreach ( $durmac_menu_data['children'] as $durmac_child_slug => $durmac_child_data ) : ?>
									<?php
									$durmac_c_vis = \CodeCaste\RoleAccessManager\Helpers\durmac_rule_value( 'menu', $selected, $durmac_child_slug, 'visibility' );
									$durmac_c_acc = \CodeCaste\RoleAccessManager\Helpers\durmac_rule_value( 'menu', $selected, $durmac_child_slug, 'access' );
									?>
									<tr class="durmac-child-menu-row">
										<td class="durmac-target-cell durmac-child-cell">
											<span class="durmac-tree-branch">&boxur;</span>
											<span><?php echo esc_html( $durmac_child_data['title'] ); ?></span>
											<br><code><?php echo esc_html( $durmac_child_slug ); ?></code>
										</td>
										<td>
											<select name="durmac_menu[<?php echo esc_attr( $durmac_child_slug ); ?>][visibility]" class="durmac-perm-select <?php echo esc_attr( $durmac_c_vis ); ?>">
												<option value=""><?php esc_html_e( 'Use WordPress default', 'codecaste-role-and-menu-access-control' ); ?></option>
												<option value="allow" <?php selected( $durmac_c_vis, 'allow' ); ?>><?php esc_html_e( 'Show Submenu', 'codecaste-role-and-menu-access-control' ); ?></option>
												<option value="deny" <?php selected( $durmac_c_vis, 'deny' ); ?>><?php esc_html_e( 'Hide Submenu', 'codecaste-role-and-menu-access-control' ); ?></option>
											</select>
										</td>
										<td>
											<select name="durmac_menu[<?php echo esc_attr( $durmac_child_slug ); ?>][access]" class="durmac-perm-select <?php echo esc_attr( $durmac_c_acc ); ?>">
												<option value=""><?php esc_html_e( 'Use WordPress default', 'codecaste-role-and-menu-access-control' ); ?></option>
												<option value="allow" <?php selected( $durmac_c_acc, 'allow' ); ?>><?php esc_html_e( 'Allow Access', 'codecaste-role-and-menu-access-control' ); ?></option>
												<option value="deny" <?php selected( $durmac_c_acc, 'deny' ); ?>><?php esc_html_e( 'Restrict Access', 'codecaste-role-and-menu-access-control' ); ?></option>
									</select>
								</td>
							</tr>
								<?php endforeach; ?>
							<?php endif; ?>
						<?php endforeach; ?>
					</tbody>
				</table>

				<p class="submit durmac-submit-bar">
					<button type="submit" class="button button-primary button-large">
						<span class="dashicons dashicons-saved"></span> <?php esc_html_e( 'Save Admin Menu Access', 'codecaste-role-and-menu-access-control' ); ?>
					</button>
				</p>
			</div>
		</form>
	<?php endif; ?>

