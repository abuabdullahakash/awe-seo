<?php
/**
 * WordPress Core XML Sitemap Hygiene (/wp-sitemap.xml) & Virtual robots.txt Control.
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
			add_filter( 'wp_sitemaps_post_types', [ __CLASS__, 'filter_post_types' ], 20 );
			add_filter( 'robots_txt', [ __CLASS__, 'filter_robots_txt' ], 20, 2 );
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
		 * Exclude user-selected CPTs and internal builder templates from /wp-sitemap.xml.
		 *
		 * @param array $post_types Map of post type slug => WP_Post_Type object.
		 * @return array
		 */
		public static function filter_post_types( $post_types ) {
			if ( ! is_array( $post_types ) ) {
				return $post_types;
			}

			$settings = AWE_SEO::get_settings();
			$excluded = isset( $settings['sitemap_exclude_types'] ) && is_array( $settings['sitemap_exclude_types'] )
				? $settings['sitemap_exclude_types']
				: [];

			$internal_templates = [
				'elementor_library',
				'e-floating-buttons',
				'jet-engine',
				'jet-smart-filters',
				'jet-theme-core',
				'jet-popup',
				'jet-menu',
				'ct_template',
				'bricks_template',
				'fl-builder-template',
			];

			foreach ( array_merge( $excluded, $internal_templates ) as $slug ) {
				$slug = sanitize_key( (string) $slug );
				if ( '' !== $slug && isset( $post_types[ $slug ] ) ) {
					unset( $post_types[ $slug ] );
				}
			}

			return $post_types;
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

		/**
		 * Append custom virtual robots.txt rules safely without modifying disk files.
		 *
		 * @param string $output Core robots.txt content.
		 * @param string $public Value of blog_public option ('1' or '0').
		 * @return string
		 */
		public static function filter_robots_txt( $output, $public ) {
			if ( '0' === (string) $public ) {
				return $output;
			}

			$settings = AWE_SEO::get_settings();
			$custom   = isset( $settings['custom_robots_txt'] ) ? trim( (string) $settings['custom_robots_txt'] ) : '';
			if ( '' === $custom ) {
				return $output;
			}

			$custom = str_replace( [ "\r\n", "\r" ], "\n", $custom );
			$output = rtrim( (string) $output, "\r\n" );

			return $output . "\n\n# AWE SEO Custom Rules\n" . $custom . "\n";
		}
	}
}

new AWE_SEO_Sitemap();
