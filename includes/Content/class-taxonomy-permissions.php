<?php
/**
 * Taxonomy Permissions Definition & Mapping
 *
 * @package CodeCaste\RoleAccessManager\Content
 */

namespace CodeCaste\RoleAccessManager\Content;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * TaxonomyPermissions class.
 */
class TaxonomyPermissions {

	/**
	 * Map a taxonomy action to a taxonomy's capability name.
	 *
	 * @param \WP_Taxonomy $taxonomy
	 * @param string       $action
	 * @return string Capability name
	 */
	public static function map_action_to_cap( $taxonomy, $action ) {
		if ( ! is_object( $taxonomy ) || ! isset( $taxonomy->cap ) ) {
			return '';
		}

		$cap = $taxonomy->cap;

		switch ( $action ) {
			case 'view':
			case 'create':
				return isset( $cap->manage_terms ) ? $cap->manage_terms : 'manage_categories';
			case 'edit':
				return isset( $cap->edit_terms ) ? $cap->edit_terms : 'manage_categories';
			case 'delete':
				return isset( $cap->delete_terms ) ? $cap->delete_terms : 'manage_categories';
			case 'assign':
				return isset( $cap->assign_terms ) ? $cap->assign_terms : 'edit_posts';
			default:
				return '';
		}
	}
}
