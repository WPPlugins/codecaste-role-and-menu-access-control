<?php
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals,WordPress.Security.NonceVerification.Recommended,WordPress.Security.NonceVerification.Missing
/**
 * Plugin Access Dedicated Screen View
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
		<h2><?php esc_html_e( 'Plugin Access Management', 'codecaste-role-and-menu-access-control' ); ?></h2>
		<p class="description">
			<?php esc_html_e( 'Choose which plugins this role can see, open, or manage.', 'codecaste-role-and-menu-access-control' ); ?>
		</p>
	</div>

	<?php if ( empty( $selected ) || ! get_role( $selected ) ) : ?>
		<?php
		$durmac_picker_page = 'durmac-plugins';
		require DURMAC_PATH . 'admin/partials/role-picker.php';
		?>
	<?php else : ?>
		<div class="durmac-role-selector-bar">
			<form method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>">
				<input type="hidden" name="page" value="durmac-plugins">
				<label for="durmac_plugin_role_select"><strong><?php esc_html_e( 'Select Role to Configure:', 'codecaste-role-and-menu-access-control' ); ?></strong></label>
				<select id="durmac_plugin_role_select" name="role" onchange="this.form.submit();">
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
			<input type="hidden" name="durmac_redirect_page" value="durmac-plugins">

			<div class="durmac-card">
				<div class="durmac-card-header-flex">
					<div>
						<?php /* translators: %s: Role name. */ ?>
						<h3><?php echo esc_html( sprintf( __( 'Installed Plugin Permissions for "%s"', 'codecaste-role-and-menu-access-control' ), $durmac_role_name ) ); ?></h3>
						<p class="description">
							<?php esc_html_e( 'Checked = Blocked (this user type cannot do it). Unchecked = Allowed.', 'codecaste-role-and-menu-access-control' ); ?>
						</p>
					</div>
					<div class="durmac-table-filter">
						<label for="durmac-search-plugins-table" class="screen-reader-text"><?php esc_html_e( 'Search plugins', 'codecaste-role-and-menu-access-control' ); ?></label>
						<input type="search" id="durmac-search-plugins-table" class="durmac-search-table regular-text" data-table="durmac-plugins-table" placeholder="<?php esc_attr_e( 'Search plugins...', 'codecaste-role-and-menu-access-control' ); ?>">
					</div>
				</div>
				<div class="durmac-plugin-bulk-actions" role="group" aria-label="<?php esc_attr_e( 'Bulk plugin access actions', 'codecaste-role-and-menu-access-control' ); ?>">
					<strong><?php esc_html_e( 'Bulk actions:', 'codecaste-role-and-menu-access-control' ); ?></strong>
					<button type="button" class="button durmac-bulk-plugin-action" data-value="allow" aria-pressed="false"><?php esc_html_e( 'Allow all plugins', 'codecaste-role-and-menu-access-control' ); ?></button>
					<button type="button" class="button durmac-bulk-plugin-action" data-value="deny" aria-pressed="false"><?php esc_html_e( 'Block all plugins', 'codecaste-role-and-menu-access-control' ); ?></button>
				</div>

				<div class="durmac-table-scroll">
				<table class="widefat striped durmac-permissions-table" id="durmac-plugins-table">
					<thead>
						<tr>
							<th scope="col"><?php esc_html_e( 'Installed Plugin', 'codecaste-role-and-menu-access-control' ); ?></th>
							<?php
							$durmac_plugin_cols = array(
								'view'       => __( 'View', 'codecaste-role-and-menu-access-control' ),
								'access'     => __( 'Can open this page', 'codecaste-role-and-menu-access-control' ),
								'activate'   => __( 'Activate', 'codecaste-role-and-menu-access-control' ),
								'deactivate' => __( 'Deactivate', 'codecaste-role-and-menu-access-control' ),
								'update'     => __( 'Update', 'codecaste-role-and-menu-access-control' ),
								'delete'     => __( 'Delete', 'codecaste-role-and-menu-access-control' ),
							);
							foreach ( $durmac_plugin_cols as $durmac_col_key => $durmac_col_label ) :
								/* translators: %s: Permission column name. */
								$durmac_col_aria = sprintf( __( 'Toggle all %s', 'codecaste-role-and-menu-access-control' ), $durmac_col_label );
								?>
								<th scope="col" class="durmac-plugin-col-th">
									<label class="durmac-col-check-label">
										<input type="checkbox" class="durmac-plugin-col-toggle" data-action="<?php echo esc_attr( $durmac_col_key ); ?>" aria-label="<?php echo esc_attr( $durmac_col_aria ); ?>">
										<span><?php echo esc_html( $durmac_col_label ); ?></span>
									</label>
								</th>
							<?php endforeach; ?>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $plugins as $durmac_p_file => $durmac_p_data ) : ?>
							<?php
							$durmac_p_actions = array( 'view', 'access', 'activate', 'deactivate', 'update', 'delete' );
							?>
							<tr>
								<td class="durmac-target-cell">
									<strong><?php echo esc_html( $durmac_p_data['name'] ); ?></strong>
									<?php if ( ! empty( $durmac_p_data['version'] ) ) : ?>
										<br><small class="description"><?php echo esc_html( 'v' . $durmac_p_data['version'] ); ?></small>
									<?php endif; ?>
								</td>
								<?php foreach ( $durmac_p_actions as $durmac_p_action ) : ?>
									<?php $durmac_p_val = \CodeCaste\RoleAccessManager\Helpers\durmac_rule_value( 'plugin', $selected, $durmac_p_file, $durmac_p_action ); ?>
									<td>
										<input type="hidden" class="durmac-plugin-perm-value" name="durmac_plugin[<?php echo esc_attr( $durmac_p_file ); ?>][<?php echo esc_attr( $durmac_p_action ); ?>]" value="<?php echo esc_attr( $durmac_p_val ); ?>">
										<label class="durmac-plugin-perm-toggle">
											<input type="checkbox" class="durmac-plugin-perm-checkbox" data-action="<?php echo esc_attr( $durmac_p_action ); ?>" data-value="<?php echo esc_attr( $durmac_p_val ); ?>" <?php checked( $durmac_p_val, 'deny' ); ?> aria-label="<?php echo esc_attr( $durmac_p_action . ' — ' . $durmac_p_data['name'] ); ?>">
											<span class="screen-reader-text"><?php esc_html_e( 'Block plugin action', 'codecaste-role-and-menu-access-control' ); ?></span>
										</label>
									</td>
								<?php endforeach; ?>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
				</div>

				<p class="submit durmac-submit-bar">
					<button type="submit" class="button button-primary button-large">
						<span class="dashicons dashicons-saved"></span> <?php esc_html_e( 'Save Plugin Access', 'codecaste-role-and-menu-access-control' ); ?>
					</button>
				</p>
			</div>
		</form>
	<?php endif; ?>

