<?php
/**
 * WordPress Core XML Sitemap Hygiene (/wp-sitemap.xml).
 *
 * @package AWE_SEO
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'AWE_SEO_Sitemap' ) ) {

	class AWE_SEO_Sitemap {

		public function __construct() {
			add_filter( 'wp_sitemaps_posts_query_args', [ __CLASS__, 'filter_posts_query_args' ], 10, 2 );
			add_filter( 'wp_sitemaps_add_provider', [ __CLASS__, 'filter_providers' ], 10, 2 );
		}

		/**
		 * Exclude posts marked _awe_seo_noindex = '1' from core XML sitemaps.
		 *
		 * @param array  $args      WP_Query arguments.
		 * @param string $post_type Post type slug.
		 * @return array
		 */
		public static function filter_posts_query_args( $args, $post_type = '' ) {
			if ( ! is_array( $args ) ) {
				$args = [];
			}

			$exclusion = [
				'relation' => 'OR',
				[
					'key'     => '_awe_seo_noindex',
					'compare' => 'NOT EXISTS',
				],
				[
					'key'     => '_awe_seo_noindex',
					'value'   => '1',
					'compare' => '!=',
				],
			];

			if ( ! empty( $args['meta_query'] ) && is_array( $args['meta_query'] ) ) {
				$args['meta_query'] = [
					'relation' => 'AND',
					$args['meta_query'],
					$exclusion,
				];
			} else {
				$args['meta_query'] = [ $exclusion ];
			}

			return $args;
		}

		/**
		 * Disable users sitemap provider when author archives are marked noindex.
		 *
		 * @param mixed  $provider Sitemap provider object or false.
		 * @param string $name     Provider name.
		 * @return mixed
		 */
		public static function filter_providers( $provider, $name ) {
			if ( 'users' === $name ) {
				$settings = AWE_SEO::get_settings();
				if ( '1' === $settings['noindex_author'] ) {
					return false;
				}
			}
			return $provider;
		}
	}
}

new AWE_SEO_Sitemap();
