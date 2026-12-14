<?php
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals,WordPress.Security.NonceVerification.Recommended,WordPress.Security.NonceVerification.Missing
/**
 * Centralized Role Configuration View
 *
 * @package CodeCaste\RoleAccessManager\Admin
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require DURMAC_PATH . 'admin/partials/admin-header.php';
require DURMAC_PATH . 'admin/partials/admin-notices.php';

// Handle Add Role screen
if ( 'add' === $action ) {
	require DURMAC_PATH . 'admin/views/roles/add.php';
	return;
}

// If no role selected, display roles list
if ( empty( $selected_slug ) || ! $role_details ) {
	require DURMAC_PATH . 'admin/views/roles/list.php';
	return;
}

$is_custom_role = $this->role_manager->is_custom( $selected_slug );
$is_builtin     = $this->role_manager->is_builtin( $selected_slug );
$user_count     = $this->role_manager->user_manager()->count_users( $selected_slug );
$description    = $this->role_manager->get_description( $selected_slug );
?>
<script>
(function(){try{if(sessionStorage.getItem('durmac_adv_content')==='1'){document.documentElement.classList.add('durmac-adv-content');}if(sessionStorage.getItem('durmac_adv_menus')==='1'){document.documentElement.classList.add('durmac-adv-menus');}}catch(e){}})();
</script>

<div class="durmac-role-shell">
<div class="durmac-role-header">
		<div class="durmac-role-title-row">
			<h2>
				<?php echo esc_html( translate_user_role( $role_details->name ) ); ?>
			</h2>
			<?php if ( $is_custom_role ) : ?>
				<span class="durmac-pill durmac-pill-custom"><?php esc_html_e( 'Created by you', 'codecaste-role-and-menu-access-control' ); ?></span>
			<?php else : ?>
				<span class="durmac-pill durmac-pill-core"><?php esc_html_e( 'Default', 'codecaste-role-and-menu-access-control' ); ?></span>
			<?php endif; ?>

			<?php if ( 'administrator' === $selected_slug ) : ?>
				<span class="durmac-badge durmac-badge-primary"><?php esc_html_e( 'Full Administrator Access Protected', 'codecaste-role-and-menu-access-control' ); ?></span>
			<?php endif; ?>

			<a href="<?php echo esc_url( \CodeCaste\RoleAccessManager\Helpers\durmac_admin_url( 'durmac-roles' ) ); ?>" class="button durmac-back-btn">
				<span class="dashicons dashicons-arrow-left-alt2"></span> <?php esc_html_e( 'Back', 'codecaste-role-and-menu-access-control' ); ?>
			</a>
		</div>

		<!-- Role Configuration Tabs -->
		<div class="durmac-tab-nav" role="tablist">
			<button type="button" class="durmac-tab-btn <?php echo ( 'general' === $active_tab ) ? 'active' : ''; ?>" data-tab="general" role="tab">
				<span class="dashicons dashicons-admin-generic"></span> <?php esc_html_e( 'General', 'codecaste-role-and-menu-access-control' ); ?>
			</button>
			<button type="button" class="durmac-tab-btn <?php echo ( 'content' === $active_tab ) ? 'active' : ''; ?>" data-tab="content" role="tab">
				<span class="dashicons dashicons-admin-post"></span> <?php esc_html_e( 'Content Access', 'codecaste-role-and-menu-access-control' ); ?>
			</button>
			<button type="button" class="durmac-tab-btn <?php echo ( 'menus' === $active_tab ) ? 'active' : ''; ?>" data-tab="menus" role="tab">
				<span class="dashicons dashicons-menu"></span> <?php esc_html_e( 'Admin Access', 'codecaste-role-and-menu-access-control' ); ?>
			</button>
			<button type="button" class="durmac-tab-btn <?php echo ( 'plugins' === $active_tab ) ? 'active' : ''; ?>" data-tab="plugins" role="tab">
				<span class="dashicons dashicons-admin-plugins"></span> <?php esc_html_e( 'Plugin Access', 'codecaste-role-and-menu-access-control' ); ?>
			</button>
		</div>
	</div>

	<!-- Centralized Role Form -->
	<form method="post" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>" id="durmac-role-form" data-risky-confirm="<?php esc_attr_e( 'This may stop some people from using important parts of the site. Are you sure?', 'codecaste-role-and-menu-access-control' ); ?>">
		<?php \CodeCaste\RoleAccessManager\Security\NonceManager::field( 'update_role' ); ?>
		<input type="hidden" name="durmac_action" value="update_role">
		<input type="hidden" name="role_slug" value="<?php echo esc_attr( $selected_slug ); ?>">
		<input type="hidden" name="durmac_tab" id="durmac_active_tab_input" value="<?php echo esc_attr( $active_tab ); ?>">
		<input type="hidden" name="durmac_redirect_page" value="durmac-roles">

		<!-- TAB 1: GENERAL -->
		<div id="durmac-tab-general" class="durmac-tab-pane <?php echo ( 'general' === $active_tab ) ? 'active' : ''; ?>" role="tabpanel">
			<div class="durmac-card">
				<h3><?php esc_html_e( 'General Role Information', 'codecaste-role-and-menu-access-control' ); ?></h3>

				<table class="form-table">
					<tr>
						<th scope="row"><label for="role_name"><?php esc_html_e( 'Name', 'codecaste-role-and-menu-access-control' ); ?></label></th>
						<td>
							<input type="text" id="role_name" name="role_name" class="regular-text" value="<?php echo esc_attr( translate_user_role( $role_details->name ) ); ?>" <?php disabled( ! $is_custom_role ); ?>>
							<?php if ( ! $is_custom_role ) : ?>
								<p class="description"><?php esc_html_e( 'Default WordPress user type names cannot be renamed.', 'codecaste-role-and-menu-access-control' ); ?></p>
							<?php endif; ?>
						</td>
					</tr>

					<tr>
						<th scope="row"><label for="role_description"><?php esc_html_e( 'Role Description', 'codecaste-role-and-menu-access-control' ); ?></label></th>
						<td>
							<textarea id="role_description" name="role_description" class="large-text" rows="3"><?php echo esc_textarea( $description ); ?></textarea>
							<p class="description"><?php esc_html_e( 'Document the purpose and responsibilities of this role.', 'codecaste-role-and-menu-access-control' ); ?></p>
						</td>
					</tr>

					<tr>
						<th scope="row"><?php esc_html_e( 'Assigned Users', 'codecaste-role-and-menu-access-control' ); ?></th>
						<td>
							<p>
								<?php /* translators: %s: Formatted user count. */ ?><strong><?php echo esc_html( sprintf( _n( '%s user currently assigned', '%s users currently assigned', $user_count, 'codecaste-role-and-menu-access-control' ), number_format_i18n( $user_count ) ) ); ?></strong>
							</p>
							<?php if ( $user_count > 0 ) : ?>
								<ul class="durmac-assigned-users">
									<?php foreach ( $this->role_manager->user_manager()->get_users_for_role( $selected_slug, 50 ) as $durmac_assigned ) : ?>
										<li><?php echo esc_html( $durmac_assigned->user_email ); ?></li>
									<?php endforeach; ?>
								</ul>
								<?php if ( $user_count > 50 ) : ?>
									<p class="description"><?php /* translators: %s: number of users not listed. */ echo esc_html( sprintf( __( 'and %s more', 'codecaste-role-and-menu-access-control' ), number_format_i18n( $user_count - 50 ) ) ); ?></p>
								<?php endif; ?>
							<?php endif; ?>
						</td>
					</tr>

					<?php if ( $is_custom_role ) : ?>
					<tr>
						<th scope="row"><label for="copy_caps_from"><?php esc_html_e( 'Copy permissions from', 'codecaste-role-and-menu-access-control' ); ?></label></th>
						<td>
							<select id="copy_caps_from" name="copy_caps_from">
								<option value=""><?php esc_html_e( '— Keep current permissions —', 'codecaste-role-and-menu-access-control' ); ?></option>
								<?php foreach ( $roles as $r_slug => $r_data ) : ?>
									<?php
									if ( $r_slug === $selected_slug ) {
										continue;
									}
									if ( ! \CodeCaste\RoleAccessManager\Security\AccessValidator::is_administrator() && ! \CodeCaste\RoleAccessManager\Security\AccessValidator::can_manage_role( $r_slug ) ) {
										continue;
									}
									?>
									<option value="<?php echo esc_attr( $r_slug ); ?>">
										<?php echo esc_html( translate_user_role( $r_data['name'] ) ); ?>
									</option>
								<?php endforeach; ?>
							</select>
							<p class="description"><?php esc_html_e( 'Optional: replace this user type’s base WordPress permissions with a copy from another user type (such as Editor or Author).', 'codecaste-role-and-menu-access-control' ); ?></p>
						</td>
					</tr>
					<?php endif; ?>
				</table>
			</div>
		</div>

		<?php $durmac_locked = ( 'administrator' === $selected_slug ); ?>
		<!-- TAB 2: CONTENT ACCESS -->
		<div id="durmac-tab-content" class="durmac-tab-pane <?php echo ( 'content' === $active_tab ) ? 'active' : ''; ?> <?php echo $durmac_locked ? 'durmac-locked' : ''; ?>" role="tabpanel">
			<?php if ( $durmac_locked ) : ?>
				<div class="notice notice-info inline"><p><?php esc_html_e( 'The Administrator role always has full access, so its permissions are read-only here.', 'codecaste-role-and-menu-access-control' ); ?></p></div>
			<?php endif; ?>
			<div class="durmac-card">
				<div class="durmac-card-header-flex">
					<div>
						<h3><?php esc_html_e( 'Pages, Posts & Other Content', 'codecaste-role-and-menu-access-control' ); ?> <span class="durmac-info" tabindex="0" role="note" aria-label="<?php esc_attr_e( 'More information', 'codecaste-role-and-menu-access-control' ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span><span class="durmac-info-tip"><?php esc_html_e( 'Control what this role can do with website content, such as posts, pages, and media. Select a checkbox to prevent an action. Leave it unchecked to allow the action. Use the checkbox at the top of a column to apply the same setting to all content types. Use the checkbox at the start of a row to apply the same setting to all actions for that content type.', 'codecaste-role-and-menu-access-control' ); ?></span></span></h3>
						<p class="description">
							<?php esc_html_e( 'Choose what this user type (role) can do with your pages, posts and products. Tip: use the "Set all" drop-down in a column header to change a whole column at once.', 'codecaste-role-and-menu-access-control' ); ?>
						</p>
					</div>
				</div>

				<div class="durmac-advanced-panel-wrap" id="durmac-advanced-content">
				<table class="widefat striped durmac-permissions-table" id="durmac-content-table" data-bulk="1">
					<thead>
						<tr>
							<th scope="col"><?php esc_html_e( 'Content Type', 'codecaste-role-and-menu-access-control' ); ?></th>
							<th scope="col"><?php esc_html_e( 'View', 'codecaste-role-and-menu-access-control' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Create', 'codecaste-role-and-menu-access-control' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Edit Own', 'codecaste-role-and-menu-access-control' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Delete Own', 'codecaste-role-and-menu-access-control' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Publish', 'codecaste-role-and-menu-access-control' ); ?></th>
							<th scope="col"><?php esc_html_e( 'View other content', 'codecaste-role-and-menu-access-control' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Edit other people’s content', 'codecaste-role-and-menu-access-control' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Delete other people’s content', 'codecaste-role-and-menu-access-control' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $post_types as $pt_slug => $pt_obj ) : ?>
							<?php
							$pt_label = ! empty( $pt_obj->labels->name ) ? $pt_obj->labels->name : $pt_slug;
			$actions  = array( 'view', 'create', 'edit', 'delete', 'publish', 'private', 'edit_others', 'delete_others' );
							?>
							<tr>
								<td class="durmac-target-cell">
<div class="durmac-target-inner">
					<label class="durmac-plugin-row-toggle-label">
										<?php /* translators: %s: content type name. */ ?>
						<input type="checkbox" class="durmac-perm-row-toggle" aria-label="<?php echo esc_attr( sprintf( __( 'Select all permissions for %s', 'codecaste-role-and-menu-access-control' ), $pt_label ) ); ?>">
						<span class="screen-reader-text"><?php esc_html_e( 'Select all permissions in this row', 'codecaste-role-and-menu-access-control' ); ?></span>
					</label><span class="durmac-target-text">
									<strong><?php echo esc_html( $pt_label ); ?></strong>
								</span></div>
</td>
								<?php foreach ( $actions as $action ) : ?>
									<?php $val = \CodeCaste\RoleAccessManager\Helpers\durmac_rule_value( 'content', $selected_slug, $pt_slug, $action ); ?>
									<td>
										<select name="durmac_content[<?php echo esc_attr( $pt_slug ); ?>][<?php echo esc_attr( $action ); ?>]" class="durmac-perm-select <?php echo esc_attr( $val ); ?>">
											<option value=""><?php esc_html_e( 'Use WordPress default', 'codecaste-role-and-menu-access-control' ); ?></option>
											<option value="allow" <?php selected( $val, 'allow' ); ?>><?php esc_html_e( 'Allow', 'codecaste-role-and-menu-access-control' ); ?></option>
											<option value="deny" <?php selected( $val, 'deny' ); ?>><?php esc_html_e( 'Block', 'codecaste-role-and-menu-access-control' ); ?></option>
										</select>
									</td>
								<?php endforeach; ?>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>

				<hr class="durmac-divider">

				<h3><?php esc_html_e( 'Categories & Tags', 'codecaste-role-and-menu-access-control' ); ?> <span class="durmac-info" tabindex="0" role="note" aria-label="<?php esc_attr_e( 'More information', 'codecaste-role-and-menu-access-control' ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span><span class="durmac-info-tip"><?php esc_html_e( 'Controls who can view, add, edit, delete or assign categories and tags. Tick a box to block that action; leave it empty to allow it.', 'codecaste-role-and-menu-access-control' ); ?></span></span></h3>
				<p class="description">
					<?php esc_html_e( 'Choose who can view, add, edit, delete, and assign categories or tags to content.', 'codecaste-role-and-menu-access-control' ); ?>
				</p>

				<table class="widefat striped durmac-permissions-table" data-bulk="1">
					<thead>
						<tr>
							<th scope="col"><?php esc_html_e( 'Category / Tag Group', 'codecaste-role-and-menu-access-control' ); ?></th>
							<th scope="col"><?php esc_html_e( 'View', 'codecaste-role-and-menu-access-control' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Add', 'codecaste-role-and-menu-access-control' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Edit', 'codecaste-role-and-menu-access-control' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Delete', 'codecaste-role-and-menu-access-control' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Assign to Content', 'codecaste-role-and-menu-access-control' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $taxonomies as $tax_slug => $tax_obj ) : ?>
							<?php
							$tax_label   = ! empty( $tax_obj->labels->name ) ? $tax_obj->labels->name : $tax_slug;
							$tax_actions = array( 'view', 'create', 'edit', 'delete', 'assign' );
							?>
							<tr>
								<td class="durmac-target-cell">
									<strong><?php echo esc_html( $tax_label ); ?></strong>
								</td>
								<?php foreach ( $tax_actions as $tax_action ) : ?>
									<?php $tax_val = \CodeCaste\RoleAccessManager\Helpers\durmac_rule_value( 'content', $selected_slug, $tax_slug, $tax_action ); ?>
									<td>
										<select name="durmac_content[<?php echo esc_attr( $tax_slug ); ?>][<?php echo esc_attr( $tax_action ); ?>]" class="durmac-perm-select <?php echo esc_attr( $tax_val ); ?>">
											<option value=""><?php esc_html_e( 'Use WordPress default', 'codecaste-role-and-menu-access-control' ); ?></option>
											<option value="allow" <?php selected( $tax_val, 'allow' ); ?>><?php esc_html_e( 'Allow', 'codecaste-role-and-menu-access-control' ); ?></option>
											<option value="deny" <?php selected( $tax_val, 'deny' ); ?>><?php esc_html_e( 'Block', 'codecaste-role-and-menu-access-control' ); ?></option>
										</select>
									</td>
								<?php endforeach; ?>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
				</div>
			</div>
		</div>

		<!-- TAB 3: ADMIN MENU ACCESS -->
		<div id="durmac-tab-menus" class="durmac-tab-pane <?php echo ( 'menus' === $active_tab ) ? 'active' : ''; ?> <?php echo $durmac_locked ? 'durmac-locked' : ''; ?>" role="tabpanel">
			<div class="durmac-card">
				<div class="durmac-card-header-flex">
					<div>
						<h3><?php esc_html_e( 'Administration Menu Hierarchy & Access Control', 'codecaste-role-and-menu-access-control' ); ?> <span class="durmac-info" tabindex="0" role="note" aria-label="<?php esc_attr_e( 'More information', 'codecaste-role-and-menu-access-control' ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span><span class="durmac-info-tip"><span class="durmac-tip-line"><?php esc_html_e( 'Choose which WordPress admin menu items users with this role can see or access.', 'codecaste-role-and-menu-access-control' ); ?></span><span class="durmac-tip-item"><strong><?php esc_html_e( 'Hide from WP-Admin Menu:', 'codecaste-role-and-menu-access-control' ); ?></strong> <?php esc_html_e( 'Hides the item from the admin sidebar.', 'codecaste-role-and-menu-access-control' ); ?></span><span class="durmac-tip-item"><strong><?php esc_html_e( 'Block Page URL:', 'codecaste-role-and-menu-access-control' ); ?></strong> <?php esc_html_e( 'Prevents users from accessing the page, even through a direct link.', 'codecaste-role-and-menu-access-control' ); ?></span><span class="durmac-tip-item"><?php esc_html_e( 'Selecting a main menu also selects all its submenus.', 'codecaste-role-and-menu-access-control' ); ?></span></span></span></h3>
						<p class="description">
							<?php esc_html_e( 'Choose which items this user type sees in the left dashboard menu, and whether they can open those pages. Checked = Blocked, Unchecked = Allowed.', 'codecaste-role-and-menu-access-control' ); ?>
							<?php esc_html_e( 'These rules control dashboard screens. They do not control other plugins’ background actions.', 'codecaste-role-and-menu-access-control' ); ?>
						</p>
					</div>
					<div class="durmac-table-filter">
						<label for="durmac-search-menus-table" class="screen-reader-text"><?php esc_html_e( 'Filter menus', 'codecaste-role-and-menu-access-control' ); ?></label>
						<input type="search" id="durmac-search-menus-table" class="durmac-search-table regular-text" data-table="durmac-menus-table" placeholder="<?php esc_attr_e( 'Filter menus...', 'codecaste-role-and-menu-access-control' ); ?>">
					</div>
				</div>

				<div class="durmac-advanced-panel-wrap" id="durmac-advanced-menus">
				<table class="widefat striped durmac-permissions-table durmac-menu-table" id="durmac-menus-table">
					<thead>
						<tr>
							<th scope="col"><?php esc_html_e( 'Admin Section / Submenu', 'codecaste-role-and-menu-access-control' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Hide from WP-Admin menu', 'codecaste-role-and-menu-access-control' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Block page URL', 'codecaste-role-and-menu-access-control' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php
						$durmac_important_menus = array(
							'users.php'           => __( 'Users menu', 'codecaste-role-and-menu-access-control' ),
							'plugins.php'         => __( 'Plugins menu', 'codecaste-role-and-menu-access-control' ),
							'options-general.php' => __( 'Settings menu', 'codecaste-role-and-menu-access-control' ),
							'tools.php'           => __( 'Tools menu', 'codecaste-role-and-menu-access-control' ),
							'themes.php'          => __( 'Appearance menu', 'codecaste-role-and-menu-access-control' ),
						);
						?>
						<?php foreach ( $menus as $parent_slug => $menu_data ) : ?>
							<?php
							$p_vis = \CodeCaste\RoleAccessManager\Helpers\durmac_rule_value( 'menu', $selected_slug, $parent_slug, 'visibility' );
							$p_acc = \CodeCaste\RoleAccessManager\Helpers\durmac_rule_value( 'menu', $selected_slug, $parent_slug, 'access' );
							$is_imp = isset( $durmac_important_menus[ $parent_slug ] );
							?>
							<tr class="durmac-parent-menu-row"<?php echo $is_imp ? ' data-important="1" data-label="' . esc_attr( $durmac_important_menus[ $parent_slug ] ) . '" data-orig-access="' . esc_attr( $p_acc ) . '"' : ''; ?>>
								<td class="durmac-target-cell">
									<strong><?php echo esc_html( $menu_data['title'] ); ?></strong>
									<br><code><?php echo esc_html( $parent_slug ); ?></code>
								</td>
								<td>
									<select name="durmac_menu[<?php echo esc_attr( $parent_slug ); ?>][visibility]" class="durmac-perm-select <?php echo esc_attr( $p_vis ); ?>">
										<option value=""><?php esc_html_e( 'Use WordPress default', 'codecaste-role-and-menu-access-control' ); ?></option>
										<option value="allow" <?php selected( $p_vis, 'allow' ); ?>><?php esc_html_e( 'Show Menu', 'codecaste-role-and-menu-access-control' ); ?></option>
										<option value="deny" <?php selected( $p_vis, 'deny' ); ?>><?php esc_html_e( 'Hide Menu', 'codecaste-role-and-menu-access-control' ); ?></option>
									</select>
								</td>
								<td>
									<select name="durmac_menu[<?php echo esc_attr( $parent_slug ); ?>][access]" class="durmac-perm-select <?php echo esc_attr( $p_acc ); ?>">
										<option value=""><?php esc_html_e( 'Use WordPress default', 'codecaste-role-and-menu-access-control' ); ?></option>
										<option value="allow" <?php selected( $p_acc, 'allow' ); ?>><?php esc_html_e( 'Allow Access', 'codecaste-role-and-menu-access-control' ); ?></option>
										<option value="deny" <?php selected( $p_acc, 'deny' ); ?>><?php esc_html_e( 'Restrict Access', 'codecaste-role-and-menu-access-control' ); ?></option>
									</select>
								</td>
							</tr>

							<?php if ( ! empty( $menu_data['children'] ) ) : ?>
								<?php foreach ( $menu_data['children'] as $child_slug => $child_data ) : ?>
									<?php
									$c_vis = \CodeCaste\RoleAccessManager\Helpers\durmac_rule_value( 'menu', $selected_slug, $child_slug, 'visibility' );
									$c_acc = \CodeCaste\RoleAccessManager\Helpers\durmac_rule_value( 'menu', $selected_slug, $child_slug, 'access' );
									?>
									<tr class="durmac-child-menu-row">
										<td class="durmac-target-cell durmac-child-cell">
											<span class="durmac-tree-branch">&boxur;</span>
											<span><?php echo esc_html( $child_data['title'] ); ?></span>
											<br><code><?php echo esc_html( $child_slug ); ?></code>
										</td>
										<td>
											<select name="durmac_menu[<?php echo esc_attr( $child_slug ); ?>][visibility]" class="durmac-perm-select <?php echo esc_attr( $c_vis ); ?>">
												<option value=""><?php esc_html_e( 'Use WordPress default', 'codecaste-role-and-menu-access-control' ); ?></option>
												<option value="allow" <?php selected( $c_vis, 'allow' ); ?>><?php esc_html_e( 'Show Submenu', 'codecaste-role-and-menu-access-control' ); ?></option>
												<option value="deny" <?php selected( $c_vis, 'deny' ); ?>><?php esc_html_e( 'Hide Submenu', 'codecaste-role-and-menu-access-control' ); ?></option>
											</select>
										</td>
										<td>
											<select name="durmac_menu[<?php echo esc_attr( $child_slug ); ?>][access]" class="durmac-perm-select <?php echo esc_attr( $c_acc ); ?>">
												<option value=""><?php esc_html_e( 'Use WordPress default', 'codecaste-role-and-menu-access-control' ); ?></option>
												<option value="allow" <?php selected( $c_acc, 'allow' ); ?>><?php esc_html_e( 'Allow Access', 'codecaste-role-and-menu-access-control' ); ?></option>
												<option value="deny" <?php selected( $c_acc, 'deny' ); ?>><?php esc_html_e( 'Restrict Access', 'codecaste-role-and-menu-access-control' ); ?></option>
											</select>
										</td>
									</tr>
								<?php endforeach; ?>
							<?php endif; ?>
						<?php endforeach; ?>
					</tbody>
				</table>
				</div>
			</div>
		</div>

		<!-- TAB 4: PLUGIN ACCESS -->
		<div id="durmac-tab-plugins" class="durmac-tab-pane <?php echo ( 'plugins' === $active_tab ) ? 'active' : ''; ?> <?php echo $durmac_locked ? 'durmac-locked' : ''; ?>" role="tabpanel">
			<div class="durmac-card">
				<div class="durmac-card-header-flex">
					<div>
						<h3><?php esc_html_e( 'Installed Plugin Management & Access', 'codecaste-role-and-menu-access-control' ); ?> <span class="durmac-info" tabindex="0" role="note" aria-label="<?php esc_attr_e( 'More information', 'codecaste-role-and-menu-access-control' ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span><span class="durmac-info-tip"><span class="durmac-tip-line"><?php esc_html_e( 'Control which actions users with this role can perform on installed plugins.', 'codecaste-role-and-menu-access-control' ); ?></span><span class="durmac-tip-item"><strong><?php esc_html_e( 'View:', 'codecaste-role-and-menu-access-control' ); ?></strong> <?php esc_html_e( 'Prevents users from viewing plugins.', 'codecaste-role-and-menu-access-control' ); ?></span><span class="durmac-tip-item"><strong><?php esc_html_e( 'Activate:', 'codecaste-role-and-menu-access-control' ); ?></strong> <?php esc_html_e( 'Prevents users from activating plugins.', 'codecaste-role-and-menu-access-control' ); ?></span><span class="durmac-tip-item"><strong><?php esc_html_e( 'Deactivate:', 'codecaste-role-and-menu-access-control' ); ?></strong> <?php esc_html_e( 'Prevents users from deactivating plugins.', 'codecaste-role-and-menu-access-control' ); ?></span><span class="durmac-tip-item"><strong><?php esc_html_e( 'Update:', 'codecaste-role-and-menu-access-control' ); ?></strong> <?php esc_html_e( 'Prevents users from updating plugins.', 'codecaste-role-and-menu-access-control' ); ?></span><span class="durmac-tip-item"><strong><?php esc_html_e( 'Delete:', 'codecaste-role-and-menu-access-control' ); ?></strong> <?php esc_html_e( 'Prevents users from deleting plugins.', 'codecaste-role-and-menu-access-control' ); ?></span><span class="durmac-tip-line durmac-tip-end"><?php esc_html_e( 'Select a checkbox to block an action. Leave it unchecked to allow access.', 'codecaste-role-and-menu-access-control' ); ?></span></span></span></h3>
						<p class="description">
							<?php esc_html_e( 'Choose what this user type can do with each plugin. Checked = Blocked, Unchecked = Allowed.', 'codecaste-role-and-menu-access-control' ); ?>
							<?php
							printf(
								/* translators: 1: Opening link tag to User Restrictions, 2: Closing link tag. */
								esc_html__( 'To stop someone from adding new plugins, use %1$sUser Restrictions%2$s.', 'codecaste-role-and-menu-access-control' ),
								'<a href="' . esc_url( \CodeCaste\RoleAccessManager\Helpers\durmac_admin_url( 'durmac-restrictions' ) ) . '">',
								'</a>'
							);
							?>
						</p>
					</div>
					<div class="durmac-table-filter">
						<label for="durmac-search-plugins-table" class="screen-reader-text"><?php esc_html_e( 'Search plugins', 'codecaste-role-and-menu-access-control' ); ?></label>
						<input type="search" id="durmac-search-plugins-table" class="durmac-search-table regular-text" data-table="durmac-plugins-table" placeholder="<?php esc_attr_e( 'Search plugins...', 'codecaste-role-and-menu-access-control' ); ?>">
					</div>
				</div>
				<table class="widefat striped durmac-permissions-table" id="durmac-plugins-table" data-bulk="1">
					<thead>
						<tr>
							<th scope="col"><?php esc_html_e( 'Installed Plugin', 'codecaste-role-and-menu-access-control' ); ?></th>
							<th scope="col"><?php esc_html_e( 'View', 'codecaste-role-and-menu-access-control' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Activate', 'codecaste-role-and-menu-access-control' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Deactivate', 'codecaste-role-and-menu-access-control' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Update', 'codecaste-role-and-menu-access-control' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Delete', 'codecaste-role-and-menu-access-control' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $plugins as $p_file => $p_data ) : ?>
							<?php
							$p_actions = array( 'view', 'activate', 'deactivate', 'update', 'delete' );
							?>
							<tr>
								<td class="durmac-target-cell">
<div class="durmac-target-inner">
									<label class="durmac-plugin-row-toggle-label">
										<?php /* translators: %s: plugin name. */ ?>
										<input type="checkbox" class="durmac-plugin-row-toggle" aria-label="<?php echo esc_attr( sprintf( __( 'Select all permissions for %s', 'codecaste-role-and-menu-access-control' ), $p_data['name'] ) ); ?>">
										<span class="screen-reader-text"><?php esc_html_e( 'Select all permissions in this row', 'codecaste-role-and-menu-access-control' ); ?></span>
									</label><span class="durmac-target-text">
									<strong><?php echo esc_html( $p_data['name'] ); ?></strong>
									<?php if ( ! empty( $p_data['version'] ) ) : ?>
										<br><small class="description"><?php echo esc_html( 'v' . $p_data['version'] ); ?></small>
									<?php endif; ?>
								</span></div>
</td>
								<?php foreach ( $p_actions as $p_action ) : ?>
									<?php $p_val = \CodeCaste\RoleAccessManager\Helpers\durmac_rule_value( 'plugin', $selected_slug, $p_file, $p_action ); ?>
									<td>
										<select name="durmac_plugin[<?php echo esc_attr( $p_file ); ?>][<?php echo esc_attr( $p_action ); ?>]" class="durmac-perm-select <?php echo esc_attr( $p_val ); ?>">
											<option value=""><?php esc_html_e( 'Use WordPress default', 'codecaste-role-and-menu-access-control' ); ?></option>
											<option value="allow" <?php selected( $p_val, 'allow' ); ?>><?php esc_html_e( 'Allow', 'codecaste-role-and-menu-access-control' ); ?></option>
											<option value="deny" <?php selected( $p_val, 'deny' ); ?>><?php esc_html_e( 'Block', 'codecaste-role-and-menu-access-control' ); ?></option>
										</select>
									</td>
								<?php endforeach; ?>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		</div>

		<!-- SUBMIT BAR (Available for all configuration tabs except users) -->
		<div class="durmac-submit-bar" id="durmac-save-bar">
			<button type="submit" class="button button-primary button-large" id="durmac-save-btn">
				<span class="dashicons dashicons-saved"></span> <?php esc_html_e( 'Save Role Configuration', 'codecaste-role-and-menu-access-control' ); ?>
			</button>
			<a href="<?php echo esc_url( \CodeCaste\RoleAccessManager\Helpers\durmac_admin_url( 'durmac-roles' ) ); ?>" class="button button-large">
				<?php esc_html_e( 'Cancel', 'codecaste-role-and-menu-access-control' ); ?>
			</a>
		</div>
	</form>
	</div><!-- /.durmac-role-shell -->

	<!-- DANGER ZONE: DELETE ROLE (Only for custom roles) -->
	<?php if ( $is_custom_role ) : ?>
		<div class="durmac-card durmac-danger-zone">
			<h3><?php esc_html_e( 'Delete User Type', 'codecaste-role-and-menu-access-control' ); ?></h3>
			<p class="description">
				<?php esc_html_e( 'Deleting a user type permanently removes it from WordPress. If any users are assigned to it, you must move them to another user type first.', 'codecaste-role-and-menu-access-control' ); ?>
			</p>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>" onsubmit="return confirm('<?php echo esc_js( __( 'Are you completely sure you want to delete this custom role? This cannot be undone.', 'codecaste-role-and-menu-access-control' ) ); ?>');">
				<?php \CodeCaste\RoleAccessManager\Security\NonceManager::field( 'delete_role' ); ?>
				<input type="hidden" name="durmac_action" value="delete_role">
				<input type="hidden" name="role_slug" value="<?php echo esc_attr( $selected_slug ); ?>">

				<?php if ( $user_count > 0 ) : ?>
					<p>
						<label for="reassign_role">
							<strong><?php esc_html_e( 'Move affected users to:', 'codecaste-role-and-menu-access-control' ); ?> <span class="required">*</span></strong>
						</label>
						<br>
						<span class="description durmac-desc-gap">
							<?php esc_html_e( 'These users will be moved to the user type you choose. Pick one that has the right level of access.', 'codecaste-role-and-menu-access-control' ); ?>
						</span>
						<?php $durmac_default_role = get_option( 'default_role', 'subscriber' ); ?>
						<select id="reassign_role" name="reassign_role" required>
							<option value=""><?php esc_html_e( '— Select a User Type —', 'codecaste-role-and-menu-access-control' ); ?></option>
							<?php foreach ( $roles as $slug => $data ) : ?>
								<?php if ( $slug !== $selected_slug && 'administrator' !== $slug ) : ?>
									<option value="<?php echo esc_attr( $slug ); ?>" <?php selected( $durmac_default_role, $slug ); ?>>
										<?php echo esc_html( translate_user_role( $data['name'] ) . " ($slug)" ); ?>
									</option>
								<?php endif; ?>
							<?php endforeach; ?>
						</select>
					</p>
				<?php endif; ?>

				<button type="submit" class="button button-link-delete">
					<span class="dashicons dashicons-trash"></span> <?php esc_html_e( 'Permanently Delete This User Type', 'codecaste-role-and-menu-access-control' ); ?>
				</button>
			</form>
		</div>
	<?php endif; ?>
