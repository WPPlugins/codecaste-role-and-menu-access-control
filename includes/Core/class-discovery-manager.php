<?php
/**
 * Unified Discovery Manager
 *
 * @package CodeCaste\RoleAccessManager\Core
 */

namespace CodeCaste\RoleAccessManager\Core;

use CodeCaste\RoleAccessManager\Content\PostTypeDiscovery;
use CodeCaste\RoleAccessManager\Content\TaxonomyDiscovery;
use CodeCaste\RoleAccessManager\Admin\MenuDiscovery;
use CodeCaste\RoleAccessManager\Plugins\PluginDiscovery;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * DiscoveryManager class.
 */
class DiscoveryManager {

	/**
	 * @var PostTypeDiscovery
	 */
	private $post_types;

	/**
	 * @var TaxonomyDiscovery
	 */
	private $taxonomies;

	/**
	 * @var MenuDiscovery
	 */
	private $menus;

	/**
	 * @var PluginDiscovery
	 */
	private $plugins;

	/**
	 * @var CacheManager
	 */
	private $cache;

	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->cache      = new CacheManager();
		$this->post_types = new PostTypeDiscovery();
		$this->taxonomies = new TaxonomyDiscovery();
		$this->menus      = new MenuDiscovery();
		$this->plugins    = new PluginDiscovery();
	}

	/**
	 * Register hooks for cache invalidation.
	 */
	public function register_hooks() {
		$this->cache->register_hooks();
	}

	/**
	 * Get PostTypeDiscovery.
	 *
	 * @return PostTypeDiscovery
	 */
	public function post_types() {
		return $this->post_types;
	}

	/**
	 * Get TaxonomyDiscovery.
	 *
	 * @return TaxonomyDiscovery
	 */
	public function taxonomies() {
		return $this->taxonomies;
	}

	/**
	 * Get MenuDiscovery.
	 *
	 * @return MenuDiscovery
	 */
	public function menus() {
		return $this->menus;
	}

	/**
	 * Get PluginDiscovery.
	 *
	 * @return PluginDiscovery
	 */
	public function plugins() {
		return $this->plugins;
	}

	/**
	 * Force-refresh all discovery caches.
	 */
	public function refresh_all() {
		$this->cache->flush_all();
	}
}
