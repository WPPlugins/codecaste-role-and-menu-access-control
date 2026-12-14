<?php
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals,WordPress.Security.NonceVerification.Recommended,WordPress.Security.NonceVerification.Missing
/**
 * Roles List Table Partial
 *
 * @package CodeCaste\RoleAccessManager\Admin
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>

<div class="durmac-roles-list-container">
	<div class="durmac-list-toolbar">
		<a href="<?php echo esc_url( \CodeCaste\RoleAccessManager\Helpers\durmac_admin_url( 'durmac-roles', array( 'action' => 'add' ) ) ); ?>" class="button button-primary">
			<span class="dashicons dashicons-plus-alt"></span> <?php esc_html_e( 'Create New Role', 'codecaste-role-and-menu-access-control' ); ?>
		</a>
	</div>

	<table class="widefat striped durmac-roles-table" id="durmac-roles-table">
		<thead>
			<tr>
				<th scope="col"><?php esc_html_e( 'User Type (Role)', 'codecaste-role-and-menu-access-control' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Description', 'codecaste-role-and-menu-access-control' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Users', 'codecaste-role-and-menu-access-control' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Type', 'codecaste-role-and-menu-access-control' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Actions', 'codecaste-role-and-menu-access-control' ); ?></th>
			</tr>
		</thead>
		<tbody>
			<?php foreach ( $roles as $slug => $data ) : ?>
				<?php
				$is_custom   = $this->role_manager->is_custom( $slug );
				$description = $this->role_manager->get_description( $slug );
				$user_count  = $this->role_manager->user_manager()->count_users( $slug );
				$is_selected = ( $selected_slug === $slug );
				?>
				<tr class="<?php echo $is_selected ? 'durmac-row-selected' : ''; ?>">
					<td class="role-name column-role-name">
						<strong>
							<a href="<?php echo esc_url( \CodeCaste\RoleAccessManager\Helpers\durmac_admin_url( 'durmac-roles', array( 'role' => $slug ) ) ); ?>">
								<?php echo esc_html( translate_user_role( $data['name'] ) ); ?>
							</a>
						</strong>
						<?php if ( 'administrator' === $slug ) : ?>
							<span class="durmac-badge durmac-badge-primary"><?php esc_html_e( 'Full Access', 'codecaste-role-and-menu-access-control' ); ?></span>
						<?php endif; ?>
					</td>
					<td class="durmac-role-desc">
						<?php echo ! empty( $description ) ? esc_html( $description ) : '<span class="description">—</span>'; ?>
					</td>
					<td>
						<?php /* translators: %s: Formatted user count. */ ?><?php echo esc_html( sprintf( _n( '%s user', '%s users', $user_count, 'codecaste-role-and-menu-access-control' ), number_format_i18n( $user_count ) ) ); ?>
					</td>
					<td>
						<?php if ( $is_custom ) : ?>
							<span class="durmac-pill durmac-pill-custom"><?php esc_html_e( 'Created by you', 'codecaste-role-and-menu-access-control' ); ?></span>
						<?php else : ?>
							<span class="durmac-pill durmac-pill-core"><?php esc_html_e( 'Default', 'codecaste-role-and-menu-access-control' ); ?></span>
						<?php endif; ?>
					</td>
					<td class="durmac-row-actions">
						<?php if ( 'administrator' === $slug ) : ?>
							<a href="<?php echo esc_url( \CodeCaste\RoleAccessManager\Helpers\durmac_admin_url( 'durmac-roles', array( 'action' => 'add', 'clone' => $slug ) ) ); ?>" class="button button-small">
								<?php esc_html_e( 'Clone', 'codecaste-role-and-menu-access-control' ); ?>
							</a>
						<?php else : ?>
							<a href="<?php echo esc_url( \CodeCaste\RoleAccessManager\Helpers\durmac_admin_url( 'durmac-roles', array( 'role' => $slug ) ) ); ?>" class="button button-small">
								<?php esc_html_e( 'Edit', 'codecaste-role-and-menu-access-control' ); ?>
							</a>
							<a href="<?php echo esc_url( \CodeCaste\RoleAccessManager\Helpers\durmac_admin_url( 'durmac-roles', array( 'action' => 'add', 'clone' => $slug ) ) ); ?>" class="button button-small">
								<?php esc_html_e( 'Clone', 'codecaste-role-and-menu-access-control' ); ?>
							</a>
						<?php endif; ?>
						<?php if ( $is_custom && 'administrator' !== $slug ) : ?>
							<button type="button" class="button button-small button-link-delete durmac-open-delete-dialog" data-role-slug="<?php echo esc_attr( $slug ); ?>" data-role-name="<?php echo esc_attr( translate_user_role( $data['name'] ) ); ?>" data-user-count="<?php echo esc_attr( $user_count ); ?>">
								<?php esc_html_e( 'Delete', 'codecaste-role-and-menu-access-control' ); ?>
							</button>
						<?php endif; ?>
					</td>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>

	<!-- Delete Role Modal Dialog -->
	<div id="durmac-delete-role-modal" class="durmac-modal" style="display:none;" aria-hidden="true" role="dialog" aria-modal="true" aria-labelledby="durmac-delete-modal-title">
		<div class="durmac-modal-overlay"></div>
		<div class="durmac-modal-content">
			<form method="post" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>">
				<?php \CodeCaste\RoleAccessManager\Security\NonceManager::field( 'delete_role' ); ?>
				<input type="hidden" name="durmac_action" value="delete_role">
				<input type="hidden" name="role_slug" id="durmac-delete-role-slug" value="">

				<div class="durmac-modal-header">
					<h2 id="durmac-delete-modal-title"><?php esc_html_e( 'Delete User Type', 'codecaste-role-and-menu-access-control' ); ?></h2>
					<button type="button" class="durmac-modal-close" aria-label="<?php esc_attr_e( 'Close', 'codecaste-role-and-menu-access-control' ); ?>">&times;</button>
				</div>
				<div class="durmac-modal-body">
					<p>
						<?php esc_html_e( 'Are you sure you want to delete this custom role? This action cannot be undone.', 'codecaste-role-and-menu-access-control' ); ?>
					</p>
					<p>
						<strong><span id="durmac-delete-role-display-name"></span></strong> (<code><span id="durmac-delete-role-display-slug"></span></code>)
					</p>
					<div id="durmac-reassign-container" class="durmac-reassign-box">
						<label for="durmac-reassign-role"><strong><?php esc_html_e( 'Move users to:', 'codecaste-role-and-menu-access-control' ); ?></strong></label>
						<p class="description durmac-desc-gap">
							<span id="durmac-delete-user-notice"><?php esc_html_e( 'These users will be moved to the user type you choose. Pick one that has the right level of access.', 'codecaste-role-and-menu-access-control' ); ?></span>
						</p>
						<?php $durmac_default_role = get_option( 'default_role', 'subscriber' ); ?>
						<select name="reassign_role" id="durmac-reassign-role" class="regular-text">
							<?php foreach ( $roles as $other_slug => $other_data ) : ?>
								<?php if ( 'administrator' === $other_slug ) { continue; } ?>
								<option value="<?php echo esc_attr( $other_slug ); ?>" <?php selected( $durmac_default_role, $other_slug ); ?>>
									<?php echo esc_html( translate_user_role( $other_data['name'] ) ); ?> (<?php echo esc_html( $other_slug ); ?>)
								</option>
							<?php endforeach; ?>
						</select>
					</div>
				</div>
				<div class="durmac-modal-footer">
					<button type="button" class="button durmac-modal-cancel"><?php esc_html_e( 'Cancel', 'codecaste-role-and-menu-access-control' ); ?></button>
					<button type="submit" class="button button-primary button-link-delete durmac-modal-confirm-delete"><?php esc_html_e( 'Confirm Delete', 'codecaste-role-and-menu-access-control' ); ?></button>
				</div>
			</form>
		</div>
	</div>
</div>
