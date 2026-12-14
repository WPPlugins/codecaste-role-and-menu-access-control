<?php
/**
 * Taxonomy Discovery
 *
 * @package CodeCaste\RoleAccessManager\Content
 */

namespace CodeCaste\RoleAccessManager\Content;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * TaxonomyDiscovery class.
 */
class TaxonomyDiscovery {

	/**
	 * Internal taxonomies to exclude from direct role configuration.
	 */
	const EXCLUDED_TAXONOMIES = array(
		'nav_menu',
		'link_category',
		'post_format',
		'wp_theme',
		'wp_template_part_area',
	);

	/**
	 * Get manageable taxonomies.
	 *
	 * @param bool $force_refresh
	 * @return array Array of \WP_Taxonomy objects keyed by taxonomy name.
	 */
	public function get( $force_refresh = false ) {
		$all_taxonomies = get_taxonomies( array(), 'objects' );
		$filtered = array();

		foreach ( $all_taxonomies as $slug => $taxonomy ) {
			if ( in_array( $slug, self::EXCLUDED_TAXONOMIES, true ) ) {
				continue;
			}

			if ( ! empty( $taxonomy->show_ui ) || ! empty( $taxonomy->public ) || in_array( $slug, array( 'category', 'post_tag' ), true ) ) {
				$filtered[ $slug ] = $taxonomy;
			}
		}

		return $filtered;
	}
}
