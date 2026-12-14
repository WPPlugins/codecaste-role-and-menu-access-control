<?php
/**
 * Content Ownership and Object-Level Authorization
 *
 * @package CodeCaste\RoleAccessManager\Content
 */

namespace CodeCaste\RoleAccessManager\Content;

use CodeCaste\RoleAccessManager\Core\PermissionEngine;
use CodeCaste\RoleAccessManager\Security\AccessValidator;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * ContentOwnership class.
 */
class ContentOwnership {

	/**
	 * @var PermissionEngine
	 */
	private $engine;

	/**
	 * @var array|null
	 */
	private $cap_map = null;

	/**
	 * @var string
	 */
	private $cap_map_signature = '';

	/**
	 * Shared capability map for role summaries and ownership instances.
	 *
	 * @var array|null
	 */
	private static $shared_cap_map = null;

	/**
	 * @var string
	 */
	private static $shared_cap_map_signature = '';

	/**
	 * @var array
	 */
	private $granted = array();

	/**
	 * @var \CodeCaste\RoleAccessManager\Core\Settings
	 */
	private $settings;

	/**
	 * Constructor.
	 *
	 * @param PermissionEngine $engine
	 */
	public function __construct( PermissionEngine $engine ) {
		$this->engine   = $engine;
		$this->settings = new \CodeCaste\RoleAccessManager\Core\Settings();
	}

	/**
	 * Filter map_meta_cap for post types and taxonomy object authorization.
	 *
	 * @param array  $caps    Primitive capabilities required.
	 * @param string $cap     Capability being checked.
	 * @param int    $user_id User ID.
	 * @param array  $args    Additional arguments (e.g., object ID).
	 * @return array Filtered required capabilities.
	 */
	public function map_meta_cap( $caps, $cap, $user_id, $args ) {
		$user = get_userdata( $user_id );
		if ( ! $user || AccessValidator::is_administrator( $user ) ) {
			return $caps;
		}

		// Fast path: nothing configured for this user's roles.
		if ( ! $this->engine->has_rules( 'content', $user ) ) {
			return $caps;
		}

		$post_id   = isset( $args[0] ) ? absint( $args[0] ) : 0;
		$post      = $post_id ? get_post( $post_id ) : null;
		$post_type = $post ? $post->post_type : null;

		// 1. Check if checking an existing post object
		if ( $post && $post_type ) {
			$pt_obj = get_post_type_object( $post_type );
			if ( $pt_obj ) {
				$is_author = ( (int) $post->post_author === (int) $user_id );

				// Edit checks
				if ( in_array( $cap, array( 'edit_post', $pt_obj->cap->edit_post ), true ) ) {
					// Check general edit permission for this post type
					if ( false === $this->engine->resolve( 'content', $post_type, 'edit', null, $user ) ) {
						return array( 'do_not_allow' );
					}
					// If not author, check edit_others
					if ( ! $is_author && false === $this->engine->resolve( 'content', $post_type, 'edit_others', null, $user ) ) {
						return array( 'do_not_allow' );
					}
				}

				// Delete checks
				if ( in_array( $cap, array( 'delete_post', $pt_obj->cap->delete_post ), true ) ) {
					// Check general delete permission for this post type
					if ( false === $this->engine->resolve( 'content', $post_type, 'delete', null, $user ) ) {
						return array( 'do_not_allow' );
					}
					// If not author, check delete_others
					if ( ! $is_author && false === $this->engine->resolve( 'content', $post_type, 'delete_others', null, $user ) ) {
						return array( 'do_not_allow' );
					}
				}

				// Read checks
				if ( in_array( $cap, array( 'read_post', $pt_obj->cap->read_post ), true ) ) {
					if ( false === $this->engine->resolve( 'content', $post_type, 'view', null, $user ) ) {
						return array( 'do_not_allow' );
					}
					// Private post check
					if ( 'private' === $post->post_status && ! $is_author ) {
						if ( false === $this->engine->resolve( 'content', $post_type, 'private', null, $user ) ) {
							return array( 'do_not_allow' );
						}
					}
				}
			}
		}

		// 2. Term meta capabilities (edit_term, delete_term, assign_term) carry the term ID.
		$term_actions = array(
			'edit_term'   => 'edit',
			'delete_term' => 'delete',
			'assign_term' => 'assign',
		);
		if ( isset( $term_actions[ $cap ] ) && ! empty( $args[0] ) ) {
			$term = get_term( absint( $args[0] ) );
			if ( $term && ! is_wp_error( $term ) && false === $this->engine->resolve( 'content', $term->taxonomy, $term_actions[ $cap ], null, $user ) ) {
				return array( 'do_not_allow' );
			}
		}

		// 3. Primitive capability checks. A shared capability is denied only when
		// every post type / taxonomy action that uses it is denied, so a rule for
		// one post type can never block unrelated ones.
		if ( 'read' !== $cap ) {
			$map = $this->cap_map();
			if ( isset( $map[ $cap ] ) && $this->all_entries_match( $map[ $cap ], $user, 'deny' ) ) {
				return array( 'do_not_allow' );
			}
		}

		return $caps;
	}

	/**
	 * Lookup table: primitive capability => list of [ identifier, action ].
	 * Every post type / taxonomy action that resolves to the same capability is
	 * listed, so callers can tell when a capability is shared. Built once per
	 * request (rebuilt only if post types / taxonomies change).
	 *
	 * @return array
	 */
	public function cap_map() {
		$signature = self::cap_signature();

		if ( null !== $this->cap_map && $signature === $this->cap_map_signature ) {
			return $this->cap_map;
		}

		if ( null === self::$shared_cap_map || $signature !== self::$shared_cap_map_signature ) {
			// Only post types / taxonomies that can actually be configured count
			// toward a shared capability. Internal types (attachment, revision,
			// wp_block, ...) share caps like edit_posts with "post" but have no
			// rules, which would keep every shared capability permanently allowed
			// and let REST/XML-RPC creation bypass a denied Create rule.
			$post_types = ( new PostTypeDiscovery() )->get();
			$taxonomies = ( new TaxonomyDiscovery() )->get();
			self::$shared_cap_map           = self::build_cap_map( $post_types, $taxonomies );
			self::$shared_cap_map_signature = $signature;
		}
		$map                     = self::$shared_cap_map;
		$this->cap_map           = $map;
		$this->cap_map_signature = $signature;
		return $map;
	}

	/**
	 * Signature of the registered post types / taxonomies, computed once per
	 * request (they are all registered by init, long before cap checks run).
	 *
	 * @return string
	 */
	private static function cap_signature() {
		static $signature = null;
		if ( null === $signature ) {
			$post_types = ( new PostTypeDiscovery() )->get();
			$taxonomies = ( new TaxonomyDiscovery() )->get();
			$signature  = implode( ',', array_keys( $post_types ) ) . '|' . implode( ',', array_keys( $taxonomies ) );
		}
		return $signature;
	}

	/**
	 * Build the primitive capability => [ identifier, action ] lookup.
	 *
	 * @param array $post_types Post types.
	 * @param array $taxonomies Taxonomies.
	 * @return array
	 */
	private static function build_cap_map( array $post_types, array $taxonomies ) {
		$map = array();

		$post_actions = array( 'view', 'create', 'edit', 'delete', 'publish', 'edit_others', 'delete_others', 'private' );
		foreach ( $post_types as $slug => $post_type ) {
			foreach ( $post_actions as $action ) {
				foreach ( ContentPermissions::map_action_to_caps( $post_type, $action ) as $cap ) {
					$map[ $cap ][] = array( $slug, $action );
				}
			}
		}

		$tax_actions = array( 'view', 'create', 'edit', 'delete', 'assign' );
		foreach ( $taxonomies as $slug => $taxonomy ) {
			foreach ( $tax_actions as $action ) {
				$cap = TaxonomyPermissions::map_action_to_cap( $taxonomy, $action );
				if ( $cap ) {
					// Third element marks taxonomy "assign" entries: their
					// assign_terms capability aliases a post capability
					// (edit_posts for category/post_tag) but the rule itself is
					// enforced through the assign_term meta capability, so it
					// must not block the shared-primitive deny check.
					$map[ $cap ][] = array( $slug, $action, 'assign' === $action );
				}
			}
		}

		return $map;
	}

	/**
	 * Whether every post type / taxonomy action sharing a capability has the
	 * given explicit rule ('allow' or 'deny') for the user.
	 *
	 * @param array    $entries List of [ identifier, action ].
	 * @param \WP_User $user    User.
	 * @param string   $rule    'allow' or 'deny'.
	 * @return bool
	 */
	private function all_entries_match( $entries, $user, $rule ) {
		$checked = 0;
		foreach ( $entries as $entry ) {
			// Taxonomy "assign" rules are enforced via the assign_term meta
			// capability; they alias post primitives (edit_posts) and would
			// otherwise make those primitives impossible to deny.
			if ( 'deny' === $rule && ! empty( $entry[2] ) ) {
				continue;
			}
			$checked++;
			$resolved = $this->engine->resolve( 'content', $entry[0], $entry[1], null, $user );
			if ( 'deny' === $rule && false !== $resolved ) {
				return false;
			}
			if ( 'allow' === $rule && ( true !== $resolved || ! $this->has_explicit_allow( $user, $entry[0], $entry[1] ) ) ) {
				return false;
			}
		}
		return $checked > 0;
	}

	/**
	 * Whether one of the user's roles has an explicit Allow rule.
	 *
	 * @param \WP_User $user       User.
	 * @param string   $identifier Post type or taxonomy.
	 * @param string   $action     Action.
	 * @return bool
	 */
	private function has_explicit_allow( $user, $identifier, $action ) {
		$rules = $this->engine->get_rules();
		foreach ( (array) $user->roles as $role ) {
			if ( isset( $rules['content'][ $role ][ $identifier ][ $action ] ) && 'allow' === $rules['content'][ $role ][ $identifier ][ $action ] ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Per-post-type enforcement for actions that have no object-level meta
	 * capability: publishing is downgraded to pending review.
	 *
	 * @param array $data    Post data about to be saved.
	 * @param array $postarr Raw post array.
	 * @return array
	 */
	public function enforce_publish( $data, $postarr = array() ) {
		if ( empty( $data['post_type'] ) || ! in_array( $data['post_status'], array( 'publish', 'future' ), true ) ) {
			return $data;
		}
		$user = wp_get_current_user();
		if ( ! $user->exists() || AccessValidator::is_administrator( $user ) ) {
			return $data;
		}
		if ( false !== $this->engine->resolve( 'content', $data['post_type'], 'publish', null, $user ) ) {
			return $data;
		}
		// Keep the status of posts that are already published.
		$previous = ! empty( $postarr['ID'] ) ? get_post_status( absint( $postarr['ID'] ) ) : '';
		if ( ! in_array( $previous, array( 'publish', 'future' ), true ) ) {
			$data['post_status'] = 'pending';
		}
		return $data;
	}

	/**
	 * Block the "Add New" screen of a post type whose Create action is denied.
	 */
	public function enforce_create_screen() {
		$user = wp_get_current_user();
		if ( ! $user->exists() || AccessValidator::is_administrator( $user ) ) {
			return;
		}
		// Read-only screen routing; no data is changed here.
		$post_type = isset( $_GET['post_type'] ) ? sanitize_key( wp_unslash( $_GET['post_type'] ) ) : 'post'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( post_type_exists( $post_type ) && false === $this->engine->resolve( 'content', $post_type, 'create', null, $user ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to create items of this type.', 'codecaste-role-and-menu-access-control' ), '', array( 'response' => 403 ) );
		}
	}

	/**
	 * Block term screens of a taxonomy whose View action is denied.
	 */
	public function enforce_terms_screen() {
		$user = wp_get_current_user();
		if ( ! $user->exists() || AccessValidator::is_administrator( $user ) ) {
			return;
		}
		// Read-only screen routing; no data is changed here.
		$taxonomy = isset( $_GET['taxonomy'] ) ? sanitize_key( wp_unslash( $_GET['taxonomy'] ) ) : 'post_tag'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( taxonomy_exists( $taxonomy ) && false === $this->engine->resolve( 'content', $taxonomy, 'view', null, $user ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to manage these terms.', 'codecaste-role-and-menu-access-control' ), '', array( 'response' => 403 ) );
		}
	}

	/**
	 * Stop creation of a term in a taxonomy whose Edit action is denied.
	 *
	 * @param string|\WP_Error $term     Term name.
	 * @param string          $taxonomy Taxonomy.
	 * @return string|\WP_Error
	 */
	public function enforce_term_creation( $term, $taxonomy ) {
		$user = wp_get_current_user();
		if ( ! $user->exists() || AccessValidator::is_administrator( $user ) ) {
			return $term;
		}
		if ( false === $this->engine->resolve( 'content', $taxonomy, 'create', null, $user ) ) {
			return new \WP_Error( 'durmac_term_denied', __( 'You are not allowed to add items to this category or tag group.', 'codecaste-role-and-menu-access-control' ) );
		}
		return $term;
	}

	/**
	 * Grant capabilities for explicit "Allow" rules without touching the stored role.
	 * Deny is enforced in map_meta_cap(), so the database is never modified and
	 * deactivating the plugin leaves every role exactly as WordPress defines it.
	 *
	 * @param array    $allcaps All capabilities of the user.
	 * @param array    $caps    Required primitive capabilities.
	 * @param array    $args    Arguments.
	 * @param \WP_User $user    User object.
	 * @return array
	 */
	public function filter_user_has_cap( $allcaps, $caps, $args, $user ) {
		if ( ! $user || ! $user->exists() || AccessValidator::is_administrator( $user ) ) {
			return $allcaps;
		}

		$granted = $this->granted_caps( $user );
		foreach ( $granted as $cap ) {
			$allcaps[ $cap ] = true;
		}
		return $allcaps;
	}

	/**
	 * Capabilities granted to a user by explicit Allow rules (memoized per request).
	 *
	 * @param \WP_User $user
	 * @return string[]
	 */
	private function granted_caps( $user ) {
		$deny_precedence = (bool) $this->settings->get( 'deny_overrides_allow', true );
		$key             = $user->ID . ':' . implode( ',', (array) $user->roles ) . ':' . $this->engine->get_rules_version() . ':' . (int) $deny_precedence;
		if ( isset( $this->granted[ $key ] ) ) {
			return $this->granted[ $key ];
		}

		// A shared capability is granted only when every post type / taxonomy
		// action that uses it has an explicit Allow rule.
		$map  = $this->cap_map();
		$caps = array();
		foreach ( $map as $cap => $entries ) {
			if ( $this->all_entries_match( $entries, $user, 'allow' ) ) {
				$caps[] = $cap;
			}
		}

		$this->granted[ $key ] = array_values( array_unique( $caps ) );
		return $this->granted[ $key ];
	}
}
