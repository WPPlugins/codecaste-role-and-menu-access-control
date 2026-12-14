<?php
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals,WordPress.Security.NonceVerification.Recommended,WordPress.Security.NonceVerification.Missing
/**
 * Content Permissions Dedicated Screen View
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
		<h2><?php esc_html_e( 'Content Permissions', 'codecaste-role-and-menu-access-control' ); ?></h2>
		<p class="description">
			<?php esc_html_e( 'Choose what this user type can do with your pages, posts and products.', 'codecaste-role-and-menu-access-control' ); ?>
		</p>
	</div>

	<?php if ( empty( $selected ) || ! get_role( $selected ) ) : ?>
		<?php
		$durmac_picker_page = 'durmac-content';
		require DURMAC_PATH . 'admin/partials/role-picker.php';
		?>
	<?php else : ?>
		<div class="durmac-role-selector-bar">
			<form method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>">
				<input type="hidden" name="page" value="durmac-content">
				<label for="durmac_content_role_select"><strong><?php esc_html_e( 'Select Role to Configure:', 'codecaste-role-and-menu-access-control' ); ?></strong></label>
				<select id="durmac_content_role_select" name="role" onchange="this.form.submit();">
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
		$durmac_selected_role = get_role( $selected );
		$durmac_role_name     = isset( $roles[ $selected ]['name'] ) ? translate_user_role( $roles[ $selected ]['name'] ) : $selected;
		?>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>" class="durmac-permissions-form">
			<?php \CodeCaste\RoleAccessManager\Security\NonceManager::field( 'update_role' ); ?>
			<input type="hidden" name="durmac_action" value="update_role">
			<input type="hidden" name="role_slug" value="<?php echo esc_attr( $selected ); ?>">
			<input type="hidden" name="role_name" value="<?php echo esc_attr( $durmac_role_name ); ?>">
			<input type="hidden" name="durmac_redirect_page" value="durmac-content">

			<div class="durmac-card">
				<div class="durmac-card-header-flex">
					<div>
						<?php /* translators: %s: Role name. */ ?>
						<h3><?php echo esc_html( sprintf( __( 'Pages, Posts & Other Content for "%s"', 'codecaste-role-and-menu-access-control' ), $durmac_role_name ) ); ?></h3>
						<p class="description">
							<?php esc_html_e( 'Pick a quick preset below or adjust individual actions. Changes here stay in sync with the role edit screen.', 'codecaste-role-and-menu-access-control' ); ?>
						</p>
					</div>
					<div class="durmac-table-filter">
						<label for="durmac-search-content-table" class="screen-reader-text"><?php esc_html_e( 'Filter content types', 'codecaste-role-and-menu-access-control' ); ?></label>
						<input type="search" id="durmac-search-content-table" class="durmac-search-table regular-text" data-table="durmac-content-table" placeholder="<?php esc_attr_e( 'Filter content types...', 'codecaste-role-and-menu-access-control' ); ?>">
					</div>
				</div>

				<div class="durmac-plugin-bulk-actions durmac-content-presets durmac-mb-14" role="group" aria-label="<?php esc_attr_e( 'Content permission presets', 'codecaste-role-and-menu-access-control' ); ?>">
					<strong><?php esc_html_e( 'Quick presets:', 'codecaste-role-and-menu-access-control' ); ?></strong>
					<button type="button" class="button durmac-content-preset-btn" data-preset="writer"><?php esc_html_e( 'Blog Writer (Write & Edit Own, No Delete)', 'codecaste-role-and-menu-access-control' ); ?></button>
					<button type="button" class="button durmac-content-preset-btn" data-preset="editor"><?php esc_html_e( 'Full Editor (All Allowed)', 'codecaste-role-and-menu-access-control' ); ?></button>
					<button type="button" class="button durmac-content-preset-btn" data-preset="readonly"><?php esc_html_e( 'View Only', 'codecaste-role-and-menu-access-control' ); ?></button>
					<button type="button" class="button durmac-content-preset-btn" data-preset="reset"><?php esc_html_e( 'Reset to WordPress Default', 'codecaste-role-and-menu-access-control' ); ?></button>
				</div>

				<div class="durmac-table-scroll">
				<table class="widefat striped durmac-permissions-table" id="durmac-content-table">
					<thead>
						<tr>
							<th scope="col"><?php esc_html_e( 'Content Type', 'codecaste-role-and-menu-access-control' ); ?></th>
							<th scope="col"><?php esc_html_e( 'View', 'codecaste-role-and-menu-access-control' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Create', 'codecaste-role-and-menu-access-control' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Edit Own', 'codecaste-role-and-menu-access-control' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Delete Own', 'codecaste-role-and-menu-access-control' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Publish', 'codecaste-role-and-menu-access-control' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Edit other people’s content', 'codecaste-role-and-menu-access-control' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Delete other people’s content', 'codecaste-role-and-menu-access-control' ); ?></th>
							<th scope="col"><?php esc_html_e( 'See private content', 'codecaste-role-and-menu-access-control' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $post_types as $durmac_pt_slug => $durmac_pt_obj ) : ?>
							<?php
							$durmac_pt_label = ! empty( $durmac_pt_obj->labels->name ) ? $durmac_pt_obj->labels->name : $durmac_pt_slug;
							$durmac_actions  = array( 'view', 'create', 'edit', 'delete', 'publish', 'edit_others', 'delete_others', 'private' );
							?>
							<tr>
								<td class="durmac-target-cell">
									<strong><?php echo esc_html( $durmac_pt_label ); ?></strong>
									<br><code><?php echo esc_html( $durmac_pt_slug ); ?></code>
								</td>
								<?php foreach ( $durmac_actions as $durmac_action ) : ?>
									<?php $durmac_val = \CodeCaste\RoleAccessManager\Helpers\durmac_rule_value( 'content', $selected, $durmac_pt_slug, $durmac_action ); ?>
									<td>
										<select name="durmac_content[<?php echo esc_attr( $durmac_pt_slug ); ?>][<?php echo esc_attr( $durmac_action ); ?>]" data-content-action="<?php echo esc_attr( $durmac_action ); ?>" class="durmac-perm-select <?php echo esc_attr( $durmac_val ); ?>">
											<option value=""><?php esc_html_e( 'Use WordPress default', 'codecaste-role-and-menu-access-control' ); ?></option>
											<option value="allow" <?php selected( $durmac_val, 'allow' ); ?>><?php esc_html_e( 'Allow', 'codecaste-role-and-menu-access-control' ); ?></option>
											<option value="deny" <?php selected( $durmac_val, 'deny' ); ?>><?php esc_html_e( 'Block', 'codecaste-role-and-menu-access-control' ); ?></option>
										</select>
									</td>
								<?php endforeach; ?>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
				</div>

				<hr class="durmac-divider">

				<?php /* translators: %s: Role name. */ ?>
				<h3><?php echo esc_html( sprintf( __( 'Categories & Tags for "%s"', 'codecaste-role-and-menu-access-control' ), $durmac_role_name ) ); ?></h3>
				<p class="description">
					<?php esc_html_e( 'Control who can view, create, edit, delete, or assign categories, tags, and other groupings.', 'codecaste-role-and-menu-access-control' ); ?>
				</p>

				<div class="durmac-table-scroll">
				<table class="widefat striped durmac-permissions-table">
					<thead>
						<tr>
							<th scope="col"><?php esc_html_e( 'Category / Tag Group', 'codecaste-role-and-menu-access-control' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Can see', 'codecaste-role-and-menu-access-control' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Can add', 'codecaste-role-and-menu-access-control' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Can change', 'codecaste-role-and-menu-access-control' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Can delete', 'codecaste-role-and-menu-access-control' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Can use on content', 'codecaste-role-and-menu-access-control' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $taxonomies as $durmac_tax_slug => $durmac_tax_obj ) : ?>
							<?php
							$durmac_tax_label   = ! empty( $durmac_tax_obj->labels->name ) ? $durmac_tax_obj->labels->name : $durmac_tax_slug;
							$durmac_tax_actions = array( 'view', 'create', 'edit', 'delete', 'assign' );
							?>
							<tr>
								<td class="durmac-target-cell">
									<strong><?php echo esc_html( $durmac_tax_label ); ?></strong>
									<br><code><?php echo esc_html( $durmac_tax_slug ); ?></code>
								</td>
								<?php foreach ( $durmac_tax_actions as $durmac_tax_action ) : ?>
									<?php $durmac_tax_val = \CodeCaste\RoleAccessManager\Helpers\durmac_rule_value( 'content', $selected, $durmac_tax_slug, $durmac_tax_action ); ?>
									<td>
										<select name="durmac_content[<?php echo esc_attr( $durmac_tax_slug ); ?>][<?php echo esc_attr( $durmac_tax_action ); ?>]" class="durmac-perm-select <?php echo esc_attr( $durmac_tax_val ); ?>">
											<option value=""><?php esc_html_e( 'Use WordPress default', 'codecaste-role-and-menu-access-control' ); ?></option>
											<option value="allow" <?php selected( $durmac_tax_val, 'allow' ); ?>><?php esc_html_e( 'Allow', 'codecaste-role-and-menu-access-control' ); ?></option>
											<option value="deny" <?php selected( $durmac_tax_val, 'deny' ); ?>><?php esc_html_e( 'Deny', 'codecaste-role-and-menu-access-control' ); ?></option>
										</select>
									</td>
								<?php endforeach; ?>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
				</div>

				<p class="submit durmac-submit-bar">
					<button type="submit" class="button button-primary button-large">
						<span class="dashicons dashicons-saved"></span> <?php esc_html_e( 'Save Content Permissions', 'codecaste-role-and-menu-access-control' ); ?>
					</button>
				</p>
			</div>
		</form>
	<?php endif; ?>

