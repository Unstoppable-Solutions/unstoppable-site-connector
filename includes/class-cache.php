<?php
/**
 * Empties the site's page caches after the dashboard has updated something, so visitors
 * don't keep getting pages built with the old plugin or theme. Only caching plugins and
 * hosts found on this site are touched, each through its own public "clear everything" call.
 *
 * Turn it off with: add_filter( 'uscn_clear_cache_after_updates', '__return_false' );
 */

defined( 'ABSPATH' ) || exit;

final class USCN_Cache {

	/**
	 * Clear every page cache found on this site.
	 *
	 * @return array Names of the caches that were cleared, e.g. [ 'WP Rocket', 'Elementor CSS' ].
	 */
	public static function clear_all() {
		if ( ! apply_filters( 'uscn_clear_cache_after_updates', true ) ) {
			return array();
		}
		$cleared = array();
		foreach ( self::caches() as $name => $clear ) {
			try {
				if ( false !== call_user_func( $clear ) ) {
					$cleared[] = $name;
				}
			} catch ( \Throwable $e ) {
				// A cache plugin failing to clear must never break the update result.
				continue;
			}
		}
		/**
		 * Fires after the connector cleared caches following a dashboard update,
		 * so a host or cache plugin not listed here can clear its own.
		 */
		do_action( 'uscn_after_clear_cache', $cleared );
		return $cleared;
	}

	/**
	 * The caches present on this site, name => callable that clears it (returns false when it couldn't run).
	 */
	private static function caches() {
		$c = array();
		if ( function_exists( 'rocket_clean_domain' ) ) {
			$c['WP Rocket'] = static function () {
				rocket_clean_domain();
				if ( function_exists( 'rocket_clean_minify' ) ) {
					rocket_clean_minify();
				}
			};
		}
		if ( defined( 'LSCWP_V' ) ) {
			$c['LiteSpeed Cache'] = static function () {
				do_action( 'litespeed_purge_all' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals -- LiteSpeed Cache's own hook.
			};
		}
		if ( function_exists( 'w3tc_flush_all' ) ) {
			$c['W3 Total Cache'] = static function () {
				w3tc_flush_all();
			};
		}
		if ( function_exists( 'wp_cache_clear_cache' ) ) {
			$c['WP Super Cache'] = static function () {
				wp_cache_clear_cache();
			};
		}
		if ( function_exists( 'wpfc_clear_all_cache' ) ) {
			$c['WP Fastest Cache'] = static function () {
				wpfc_clear_all_cache( true );
			};
		}
		if ( function_exists( 'sg_cachepress_purge_cache' ) ) {
			$c['SiteGround Speed Optimizer'] = static function () {
				sg_cachepress_purge_cache();
			};
		}
		if ( class_exists( 'Cache_Enabler' ) && method_exists( 'Cache_Enabler', 'clear_complete_cache' ) ) {
			$c['Cache Enabler'] = static function () {
				Cache_Enabler::clear_complete_cache();
			};
		}
		if ( defined( 'BREEZE_VERSION' ) ) {
			$c['Breeze'] = static function () {
				do_action( 'breeze_clear_all_cache' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals -- Breeze's own hook.
			};
		}
		if ( class_exists( 'WP_Hummingbird' ) ) {
			$c['Hummingbird'] = static function () {
				do_action( 'wphb_clear_page_cache' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals -- Hummingbird's own hook.
			};
		}
		if ( function_exists( 'wpo_cache_flush' ) ) {
			$c['WP-Optimize'] = static function () {
				wpo_cache_flush();
			};
		}
		if ( class_exists( 'comet_cache' ) && method_exists( 'comet_cache', 'clear' ) ) {
			$c['Comet Cache'] = static function () {
				comet_cache::clear();
			};
		}
		if ( class_exists( 'autoptimizeCache' ) && method_exists( 'autoptimizeCache', 'clearall' ) ) {
			$c['Autoptimize'] = static function () {
				autoptimizeCache::clearall();
			};
		}
		if ( class_exists( 'Nginx_Helper' ) || defined( 'NGINX_HELPER_BASENAME' ) ) {
			$c['Nginx Helper'] = static function () {
				do_action( 'rt_nginx_helper_purge_all' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals -- Nginx Helper's own hook.
			};
		}
		if ( class_exists( 'WpeCommon' ) ) {
			$c['WP Engine'] = static function () {
				if ( method_exists( 'WpeCommon', 'purge_memcached' ) ) {
					WpeCommon::purge_memcached();
				}
				if ( method_exists( 'WpeCommon', 'purge_varnish_cache' ) ) {
					WpeCommon::purge_varnish_cache();
				}
			};
		}
		if ( class_exists( '\Elementor\Plugin' ) ) {
			$c['Elementor CSS'] = static function () {
				$el = \Elementor\Plugin::$instance;
				if ( ! $el || ! isset( $el->files_manager ) || ! method_exists( $el->files_manager, 'clear_cache' ) ) {
					return false;
				}
				$el->files_manager->clear_cache(); // Elementor rebuilds its CSS files on the next visit.
			};
		}
		return $c;
	}
}
