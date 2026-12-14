<?php
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals,WordPress.Security.NonceVerification.Recommended,WordPress.Security.NonceVerification.Missing
/**
 * User Restrictions view.
 *
 * Variables from Admin::render_restrictions(): $restrictions_api, $edit_user, $lookup_failed.
 *
 * @package CodeCaste\RoleAccessManager\Admin
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use CodeCaste\RoleAccessManager\Security\NonceManager;

require DURMAC_PATH . 'admin/partials/admin-header.php';
require DURMAC_PATH . 'admin/partials/admin-notices.php';

$durmac_available     = $restrictions_api->get_available_restrictions();
$durmac_user_counts   = count_users();
$durmac_users         = get_users(
	array(
		'number'  => 201, // One extra row detects truncation.
		'orderby' => 'display_name',
		'order'   => 'ASC',
		'exclude' => array( get_current_user_id() ),
	)
);
$durmac_users_total   = isset( $durmac_user_counts['total_users'] ) ? (int) $durmac_user_counts['total_users'] : 0;
$durmac_users_partial = count( $durmac_users ) > 200;
if ( $durmac_users_partial ) {
	$durmac_users = array_slice( $durmac_users, 0, 200 );
}
$durmac_icons      = array(
	'install_plugins'  => 'dashicons-plus-alt',
	'activate_plugins' => 'dashicons-admin-plugins',
	'delete_plugins'   => 'dashicons-trash',
	'update_plugins'   => 'dashicons-update',
	'edit_themes'      => 'dashicons-admin-appearance',
	'manage_users'     => 'dashicons-admin-users',
);
$durmac_role_names = wp_roles()->get_names();
?>

<?php if ( ! $edit_user ) : ?>
	<div class="durmac-card durmac-ur-find">
	<div class="durmac-ur-card-head">
		<span class="durmac-ur-icon"><span class="dashicons dashicons-search"></span></span>
		<div>
			<h3><?php esc_html_e( 'Find a user', 'codecaste-role-and-menu-access-control' ); ?></h3>
			<p class="description"><?php esc_html_e( 'Search by exact username or email address.', 'codecaste-role-and-menu-access-control' ); ?></p>
		</div>
	</div>
	<form method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>" class="durmac-ur-search">
		<input type="hidden" name="page" value="durmac-restrictions">
		<input type="text" name="lookup" list="durmac-restrictions-users" value="" placeholder="<?php esc_attr_e( 'Start typing a name, username, or email…', 'codecaste-role-and-menu-access-control' ); ?>" required autocomplete="off">
		<datalist id="durmac-restrictions-users">
			<?php foreach ( $durmac_users as $durmac_u ) : ?>
				<option value="<?php echo esc_attr( $durmac_u->user_login ); ?>"><?php echo esc_html( $durmac_u->display_name . ' (' . $durmac_u->user_email . ')' ); ?></option>
			<?php endforeach; ?>
		</datalist>
	</form>
	<?php if ( $lookup_failed ) : ?>
		<p class="durmac-ur-error"><span class="dashicons dashicons-warning"></span> <?php esc_html_e( 'No user was found with that username or email address.', 'codecaste-role-and-menu-access-control' ); ?></p>
	<?php endif; ?>
	</div>
<?php endif; ?>

<?php if ( $edit_user ) : ?>
	<?php
	$durmac_current  = $restrictions_api->get_user_restrictions( $edit_user->ID );
	$durmac_is_self  = ( get_current_user_id() === $edit_user->ID );
	$durmac_count_on = count( array_filter( $durmac_current ) );
	$durmac_base_caps = $edit_user->get_role_caps();
	$durmac_accessible_restrictions = array();
	foreach ( $durmac_available as $durmac_access_key => $durmac_access_item ) {
		foreach ( (array) $durmac_access_item['caps'] as $durmac_access_cap ) {
			if ( ! empty( $durmac_base_caps[ $durmac_access_cap ] ) ) {
				$durmac_accessible_restrictions[ $durmac_access_key ] = $durmac_access_item;
				break;
			}
		}
	}
	?>
	<div class="durmac-card durmac-ur-edit">
		<div class="durmac-ur-user">
			<?php echo get_avatar( $edit_user->ID, 56, '', '', array( 'class' => 'durmac-ur-avatar' ) ); ?>
			<div class="durmac-ur-user-info">
				<h3><?php esc_html_e( 'Access and restrictions', 'codecaste-role-and-menu-access-control' ); ?></h3>
				<p class="description durmac-ur-identity"><?php echo esc_html( $edit_user->user_login . ' · ' . $edit_user->user_email ); ?></p>
				<p class="description"><?php esc_html_e( 'Turn a switch on to block this user from that action. Only actions allowed by their role are listed. Changes save automatically.', 'codecaste-role-and-menu-access-control' ); ?></p>
				<div class="durmac-ur-roles">
					<?php foreach ( (array) $edit_user->roles as $durmac_r ) : ?>
						<span class="durmac-pill durmac-pill-core"><?php echo esc_html( isset( $durmac_role_names[ $durmac_r ] ) ? translate_user_role( $durmac_role_names[ $durmac_r ] ) : $durmac_r ); ?></span>
					<?php endforeach; ?>
				</div>
			</div>
			<span class="durmac-ur-count <?php echo $durmac_count_on ? 'has-restrictions' : ''; ?>">
				<?php
				/* translators: %d: number of active restrictions. */
				echo esc_html( sprintf( _n( '%d restriction active', '%d restrictions active', $durmac_count_on, 'codecaste-role-and-menu-access-control' ), $durmac_count_on ) );
				?>
			</span>
			<a href="<?php echo esc_url( \CodeCaste\RoleAccessManager\Helpers\durmac_admin_url( 'durmac-restrictions' ) ); ?>" class="button durmac-back-btn">
				<?php esc_html_e( 'Back', 'codecaste-role-and-menu-access-control' ); ?> <span class="dashicons dashicons-arrow-right-alt2"></span>
			</a>
		</div>

		<?php if ( $durmac_is_self ) : ?>
			<p class="durmac-ur-error"><span class="dashicons dashicons-lock"></span> <?php esc_html_e( 'You cannot restrict your own account.', 'codecaste-role-and-menu-access-control' ); ?></p>
		<?php else : ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>" class="durmac-ur-form" data-autosave="1" data-nonce="<?php echo esc_attr( wp_create_nonce( 'durmac_autosave_restrictions' ) ); ?>">
				<?php NonceManager::field( 'save_user_restrictions' ); ?>
				<input type="hidden" name="durmac_action" value="save_user_restrictions">
				<input type="hidden" name="user_id" value="<?php echo esc_attr( $edit_user->ID ); ?>">

				<div class="durmac-ur-grid">
					<?php foreach ( $durmac_accessible_restrictions as $durmac_key => $durmac_item ) : ?>
						<?php $durmac_on = ! empty( $durmac_current[ $durmac_key ] ); ?>
						<label class="durmac-ur-option <?php echo $durmac_on ? 'is-on' : ''; ?>">
							<span class="durmac-ur-option-icon"><span class="dashicons <?php echo esc_attr( isset( $durmac_icons[ $durmac_key ] ) ? $durmac_icons[ $durmac_key ] : 'dashicons-shield' ); ?>"></span></span>
							<span class="durmac-ur-option-text">
								<strong><?php echo esc_html( $durmac_item['label'] ); ?></strong>
								<span class="description">
									<?php
									if ( $durmac_on ) {
										esc_html_e( 'Access removed. Turn off to restore access.', 'codecaste-role-and-menu-access-control' );
									} else {
										esc_html_e( 'Access allowed. Turn on to remove access.', 'codecaste-role-and-menu-access-control' );
									}
									?>
								</span>
							</span>
							<span class="durmac-switch">
								<input type="checkbox" name="restrictions[<?php echo esc_attr( $durmac_key ); ?>]" value="1" <?php checked( $durmac_on ); ?>>
								<span class="durmac-switch-track" aria-hidden="true"></span>
								<span class="screen-reader-text"><?php echo esc_html( $durmac_on ? __( 'Turn restriction off and restore access', 'codecaste-role-and-menu-access-control' ) : __( 'Turn restriction on and remove access', 'codecaste-role-and-menu-access-control' ) ); ?></span>
							</span>
						</label>
					<?php endforeach; ?>
				</div>
				<?php if ( empty( $durmac_accessible_restrictions ) ) : ?>
					<p class="description"><?php esc_html_e( 'This user’s role has no access to the permissions managed by User Restrictions.', 'codecaste-role-and-menu-access-control' ); ?></p>
				<?php endif; ?>

				<div class="durmac-ur-actions">
					<span class="durmac-ur-status" role="status" aria-live="polite"></span>
					<noscript><button type="submit" class="button button-primary button-large"><?php esc_html_e( 'Save restrictions', 'codecaste-role-and-menu-access-control' ); ?></button></noscript>
				</div>
			</form>

			<?php if ( ! empty( $durmac_current ) ) : ?>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>" class="durmac-ur-clear">
					<?php NonceManager::field( 'clear_user_restrictions' ); ?>
					<input type="hidden" name="durmac_action" value="clear_user_restrictions">
					<input type="hidden" name="user_id" value="<?php echo esc_attr( $edit_user->ID ); ?>">
					<button type="submit" class="button button-link-delete"><span class="dashicons dashicons-dismiss"></span> <?php esc_html_e( 'Remove all restrictions', 'codecaste-role-and-menu-access-control' ); ?></button>
				</form>
			<?php endif; ?>
		<?php endif; ?>
	</div>
<?php endif; ?>

<?php if ( ! $edit_user ) : ?>
	<div class="durmac-card">
	<div class="durmac-ur-card-head">
		<span class="durmac-ur-icon"><span class="dashicons dashicons-lock"></span></span>
		<div>
			<h3><?php esc_html_e( 'All other users', 'codecaste-role-and-menu-access-control' ); ?></h3>
			<p class="description">
				<?php
				/* translators: %d: number of users. */
				echo esc_html( sprintf( _n( '%d user available for restriction.', '%d users available for restriction.', count( $durmac_users ), 'codecaste-role-and-menu-access-control' ), count( $durmac_users ) ) );
				if ( $durmac_users_partial ) {
					/* translators: %d: total number of users on the site. */
					echo ' ' . esc_html( sprintf( __( '(Showing the first 200 of %d users.)', 'codecaste-role-and-menu-access-control' ), $durmac_users_total ) );
				}
				?>
			</p>
		</div>
	</div>
		<?php if ( empty( $durmac_users ) ) : ?>
		<div class="durmac-ur-empty">
			<span class="dashicons dashicons-yes-alt"></span>
			<p><?php esc_html_e( 'No other users are available.', 'codecaste-role-and-menu-access-control' ); ?></p>
		</div>
	<?php else : ?>
		<table class="widefat striped durmac-table">
			<thead>
				<tr>
					<th scope="col"><?php esc_html_e( 'User', 'codecaste-role-and-menu-access-control' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Role', 'codecaste-role-and-menu-access-control' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Restrictions', 'codecaste-role-and-menu-access-control' ); ?></th>
					<th scope="col" class="durmac-ur-cell-action"><?php esc_html_e( 'Actions', 'codecaste-role-and-menu-access-control' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $durmac_users as $durmac_ru ) : ?>
					<?php
					$durmac_labels = array();
					foreach ( $restrictions_api->get_user_restrictions( $durmac_ru->ID ) as $durmac_k => $durmac_on_flag ) {
						if ( $durmac_on_flag && isset( $durmac_available[ $durmac_k ] ) ) {
							$durmac_labels[] = $durmac_available[ $durmac_k ]['label'];
						}
					}
					?>
					<tr>
						<td>
							<span class="durmac-ur-cell-user">
								<?php echo get_avatar( $durmac_ru->ID, 32, '', '', array( 'class' => 'durmac-ur-avatar-sm' ) ); ?>
								<span><strong><?php echo esc_html( $durmac_ru->display_name ); ?></strong><br><code><?php echo esc_html( $durmac_ru->user_login ); ?></code></span>
							</span>
						</td>
						<td>
							<?php foreach ( (array) $durmac_ru->roles as $durmac_user_role ) : ?>
								<span class="durmac-pill durmac-pill-core"><?php echo esc_html( isset( $durmac_role_names[ $durmac_user_role ] ) ? translate_user_role( $durmac_role_names[ $durmac_user_role ] ) : $durmac_user_role ); ?></span>
							<?php endforeach; ?>
							<?php if ( empty( $durmac_ru->roles ) ) : ?>
								<span class="description"><?php esc_html_e( 'No role', 'codecaste-role-and-menu-access-control' ); ?></span>
							<?php endif; ?>
						</td>
						<td>
							<?php if ( empty( $durmac_labels ) ) : ?>
								<span class="description"><?php esc_html_e( 'None', 'codecaste-role-and-menu-access-control' ); ?></span>
							<?php else : ?>
								<?php foreach ( $durmac_labels as $durmac_label ) : ?>
									<span class="durmac-ur-chip"><?php echo esc_html( $durmac_label ); ?></span>
								<?php endforeach; ?>
							<?php endif; ?>
						</td>
						<td class="durmac-ur-cell-action"><a class="button" href="<?php echo esc_url( \CodeCaste\RoleAccessManager\Helpers\durmac_admin_url( 'durmac-restrictions', array( 'user' => $durmac_ru->ID ) ) ); ?>"><?php esc_html_e( 'Edit', 'codecaste-role-and-menu-access-control' ); ?></a></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	<?php endif; ?>
</div>
<?php endif; ?>
