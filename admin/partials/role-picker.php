<?php
/**
 * Role picker used by the dedicated permission screens.
 *
 * @package CodeCaste\RoleAccessManager\Admin
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$durmac_role_picker_url = '\CodeCaste\RoleAccessManager\Helpers\durmac_admin_url';
?>

<div class="durmac-card durmac-role-picker">
	<div class="durmac-card-header-flex">
		<div>
			<h3><?php esc_html_e( 'Choose a user type', 'codecaste-role-and-menu-access-control' ); ?></h3>
			<p class="description"><?php esc_html_e( 'Select a user type to configure its settings in this section.', 'codecaste-role-and-menu-access-control' ); ?></p>
		</div>
		<a class="button" href="<?php echo esc_url( $durmac_role_picker_url( 'durmac-roles' ) ); ?>">
			<?php esc_html_e( 'Manage user types', 'codecaste-role-and-menu-access-control' ); ?>
		</a>
	</div>

	<div class="durmac-role-picker-grid">
		<?php foreach ( $roles as $durmac_picker_slug => $durmac_picker_role ) : ?>
			<?php
			$durmac_picker_name  = isset( $durmac_picker_role['name'] ) ? translate_user_role( $durmac_picker_role['name'] ) : $durmac_picker_slug;
			$durmac_picker_users = $this->role_manager->user_manager()->count_users( $durmac_picker_slug );
			$durmac_picker_type  = $this->role_manager->is_custom( $durmac_picker_slug ) ? 'custom' : 'core';
			?>
			<a class="durmac-role-picker-option" href="<?php echo esc_url( $durmac_role_picker_url( $durmac_picker_page, array( 'role' => $durmac_picker_slug ) ) ); ?>">
				<span class="durmac-role-picker-name">
					<strong><?php echo esc_html( $durmac_picker_name ); ?></strong>
					<code><?php echo esc_html( $durmac_picker_slug ); ?></code>
				</span>
				<span class="durmac-role-picker-meta">
					<span class="durmac-pill durmac-pill-<?php echo esc_attr( $durmac_picker_type ); ?>">
						<?php echo 'custom' === $durmac_picker_type ? esc_html__( 'Custom', 'codecaste-role-and-menu-access-control' ) : esc_html__( 'Default', 'codecaste-role-and-menu-access-control' ); ?>
					</span>
					<span class="durmac-role-picker-users">
						<?php
						/* translators: %s: Number of users assigned to this role. */
						echo esc_html( sprintf( _n( '%s user', '%s users', $durmac_picker_users, 'codecaste-role-and-menu-access-control' ), number_format_i18n( $durmac_picker_users ) ) );
						?>
					</span>
					<span class="dashicons dashicons-arrow-right-alt2" aria-hidden="true"></span>
				</span>
			</a>
		<?php endforeach; ?>
	</div>
</div>
