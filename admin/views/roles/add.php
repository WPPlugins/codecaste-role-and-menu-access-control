<?php
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals,WordPress.Security.NonceVerification.Recommended,WordPress.Security.NonceVerification.Missing
/**
 * Create / Clone Role Form
 *
 * @package CodeCaste\RoleAccessManager\Admin
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$clone_slug = isset( $_GET['clone'] ) ? sanitize_key( wp_unslash( $_GET['clone'] ) ) : '';
?>

<div class="durmac-card durmac-form-card">
	<h3><?php echo $clone_slug ? esc_html__( 'Copy an Existing Role', 'codecaste-role-and-menu-access-control' ) : esc_html__( 'Create a New Role', 'codecaste-role-and-menu-access-control' ); ?></h3>
	<p class="description">
		<?php esc_html_e( 'Enter a name for your new user type. The internal ID fills in automatically.', 'codecaste-role-and-menu-access-control' ); ?>
	</p>

	<form method="post" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>">
		<?php \CodeCaste\RoleAccessManager\Security\NonceManager::field( 'create_role' ); ?>
		<input type="hidden" name="durmac_action" value="create_role">

		<table class="form-table">
			<tr>
				<th scope="row"><label for="role_name"><?php esc_html_e( 'Role Name', 'codecaste-role-and-menu-access-control' ); ?> <span class="required">*</span></label></th>
				<td>
					<input type="text" id="role_name" name="role_name" class="regular-text" required placeholder="<?php esc_attr_e( 'e.g. Blog Writer', 'codecaste-role-and-menu-access-control' ); ?>">
					<p class="description"><?php esc_html_e( 'The friendly name shown in WordPress (for example: Blog Writer or Intern).', 'codecaste-role-and-menu-access-control' ); ?></p>
				</td>
			</tr>

			<tr>
				<th scope="row"><label for="role_description"><?php esc_html_e( 'Description', 'codecaste-role-and-menu-access-control' ); ?></label></th>
				<td>
					<textarea id="role_description" name="role_description" class="large-text" rows="3" placeholder="<?php esc_attr_e( 'Optional description of what this user type can do.', 'codecaste-role-and-menu-access-control' ); ?>"></textarea>
					<details class="durmac-mt-10">
						<summary class="durmac-details-link"><?php esc_html_e( 'Advanced: Short ID (auto-filled)', 'codecaste-role-and-menu-access-control' ); ?></summary>
						<div class="durmac-mt-8">
							<input type="text" id="role_slug" name="role_slug" class="regular-text" required pattern="[a-z0-9_-]+" placeholder="<?php esc_attr_e( 'e.g. blog_writer', 'codecaste-role-and-menu-access-control' ); ?>">
							<p class="description"><?php esc_html_e( 'Short ID (internal name, can’t be changed later). Fills in automatically from the name above.', 'codecaste-role-and-menu-access-control' ); ?></p>
						</div>
					</details>
				</td>
			</tr>

			<tr>
				<th scope="row"><label for="clone_role"><?php esc_html_e( 'Copy permissions from', 'codecaste-role-and-menu-access-control' ); ?></label></th>
				<td>
					<select id="clone_role" name="clone_role">
						<option value=""><?php esc_html_e( 'None (Basic login only)', 'codecaste-role-and-menu-access-control' ); ?></option>
						<?php foreach ( $roles as $slug => $data ) : ?>
							<option value="<?php echo esc_attr( $slug ); ?>" <?php selected( $clone_slug, $slug ); ?>>
								<?php echo esc_html( translate_user_role( $data['name'] ) . " ($slug)" ); ?>
							</option>
						<?php endforeach; ?>
					</select>
					<p class="description"><?php esc_html_e( 'Copies all permissions from the selected user type. The original user type remains unchanged.', 'codecaste-role-and-menu-access-control' ); ?></p>
				</td>
			</tr>
		</table>

		<p class="submit">
			<button type="submit" class="button button-primary button-large durmac-btn-lime">
				<span class="dashicons dashicons-saved"></span> <?php esc_html_e( 'Create User Type', 'codecaste-role-and-menu-access-control' ); ?>
			</button>
			<a href="<?php echo esc_url( \CodeCaste\RoleAccessManager\Helpers\durmac_admin_url( 'durmac-roles' ) ); ?>" class="button">
				<?php esc_html_e( 'Cancel', 'codecaste-role-and-menu-access-control' ); ?>
			</a>
		</p>
	</form>
</div>
<script>
(function() {
	var nameEl = document.getElementById('role_name');
	var slugEl = document.getElementById('role_slug');
	var slugTouched = false;

	if (slugEl) {
		slugEl.addEventListener('input', function() {
			slugTouched = slugEl.value.trim().length > 0;
		});
	}
	if (nameEl && slugEl) {
		nameEl.addEventListener('input', function() {
			if (slugTouched) return;
			slugEl.value = nameEl.value.toLowerCase().trim().replace(/[^a-z0-9]+/g, '_').replace(/^_+|_+$/g, '').slice(0, 50);
		});
	}
})();
</script>
