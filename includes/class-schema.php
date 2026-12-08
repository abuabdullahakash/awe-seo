<?php
/**
 * Validated JSON-LD @graph Schema Engine.
 *
 * @package AWE_SEO
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'AWE_SEO_Schema' ) ) {

	class AWE_SEO_Schema {

		public function __construct() {
			add_action( 'wp_head', [ $this, 'render_schema' ], 5 );
		}

		/**
		 * Output safe JSON-LD script block inside wp_head.
		 *
		 * @return void
		 */
		public function render_schema() {
			if ( is_feed() || is_404() || is_search() ) {
				return;
			}

			$graph = self::build_graph();
			if ( empty( $graph ) ) {
				return;
			}

			$payload = [
				'@context' => 'https://schema.org',
				'@graph'   => array_values( $graph ),
			];

			$json = wp_json_encode( $payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
			if ( ! is_string( $json ) || '' === $json ) {
				return;
			}

			// Prevent closing script tag injection inside JSON string literals.
			$json = str_replace( '</', '<\/', $json );

			echo '<script type="application/ld+json" class="awe-seo-schema">' . $json . "</script>\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}

		/**
		 * Build full schema.org @graph array for current request.
		 *
		 * @return array
		 */
		public static function build_graph() {
			$settings  = AWE_SEO::get_settings();
			$home_url  = trailingslashit( home_url( '/' ) );
			$site_name = trim( (string) get_bloginfo( 'name' ) );
			$site_desc = trim( (string) get_bloginfo( 'description' ) );

			$identity_name = '' !== trim( (string) $settings['schema_name'] ) ? trim( (string) $settings['schema_name'] ) : $site_name;
			$identity_type = ( 'person' === $settings['schema_type'] ) ? 'Person' : 'Organization';
			$identity_id   = $home_url . '#identity';
			$website_id    = $home_url . '#website';

			$graph = [];

			// 1. Identity node (Organization or Person).
			$identity = [
				'@type' => $identity_type,
				'@id'   => $identity_id,
				'name'  => $identity_name,
				'url'   => $home_url,
			];

			$logo_url = '' !== trim( (string) $settings['schema_logo'] )
				? trim( (string) $settings['schema_logo'] )
				: AWE_SEO::get_site_fallback_image_url();
			$logo_url = AWE_SEO::normalize_scheme( $logo_url );

			if ( '' !== $logo_url ) {
				$logo_obj = [
					'@type' => 'ImageObject',
					'@id'   => $home_url . '#logo',
					'url'   => $logo_url,
				];
				if ( 'Organization' === $identity_type ) {
					$identity['logo'] = $logo_obj;
				} else {
					$identity['image'] = $logo_obj;
				}
			}

			$same_as = self::get_same_as_urls( $settings['social_profiles'] );
			if ( ! empty( $same_as ) ) {
				$identity['sameAs'] = $same_as;
			}

			$graph[] = $identity;

			// 2. WebSite node + SearchAction.
			$website = [
				'@type'           => 'WebSite',
				'@id'             => $website_id,
				'url'             => $home_url,
				'name'            => $site_name,
				'publisher'       => [ '@id' => $identity_id ],
				'potentialAction' => [
					'@type'       => 'SearchAction',
					'target'      => [
						'@type'       => 'EntryPoint',
						'urlTemplate' => $home_url . '?s={search_term_string}',
					],
					'query-input' => 'required name=search_term_string',
				],
			];
			if ( '' !== $site_desc ) {
				$website['description'] = $site_desc;
			}
			$graph[] = $website;

			// 3. WebPage & BreadcrumbList nodes.
			$canonical   = AWE_SEO_Frontend::get_current_canonical();
			$page_url    = '' !== $canonical ? $canonical : $home_url;
			$page_title  = AWE_SEO_Frontend::get_current_title();
			$page_desc   = AWE_SEO_Frontend::get_current_description();
			$og_image    = AWE_SEO_Frontend::get_current_og_image();
			$webpage_id  = $page_url . '#webpage';
			$crumbs      = self::build_breadcrumbs( $home_url, $page_url, $page_title );
			$crumb_id    = $page_url . '#breadcrumb';

			$webpage = [
				'@type'      => 'WebPage',
				'@id'        => $webpage_id,
				'url'        => $page_url,
				'name'       => $page_title,
				'isPartOf'   => [ '@id' => $website_id ],
				'inLanguage' => str_replace( '_', '-', (string) get_locale() ),
			];

			if ( '' !== $page_desc ) {
				$webpage['description'] = $page_desc;
			}

			if ( is_front_page() ) {
				$webpage['about'] = [ '@id' => $identity_id ];
			}

			if ( ! empty( $crumbs ) ) {
				$webpage['breadcrumb'] = [ '@id' => $crumb_id ];
			}

			if ( '' !== $og_image['url'] ) {
				$webpage['primaryImageOfPage'] = [
					'@type' => 'ImageObject',
					'url'   => $og_image['url'],
				];
			}

			if ( is_singular() ) {
				$post = get_queried_object();
				if ( $post instanceof WP_Post ) {
					$webpage['datePublished'] = get_post_time( DATE_W3C, true, $post );
					$webpage['dateModified']  = get_post_modified_time( DATE_W3C, true, $post );
				}
			}

			$graph[] = $webpage;

			// 4. Article / BlogPosting node for single blog posts.
			if ( is_singular( 'post' ) ) {
				$post = get_queried_object();
				if ( $post instanceof WP_Post ) {
					$author_name = get_the_author_meta( 'display_name', $post->post_author );
					$article     = [
						'@type'            => 'BlogPosting',
						'@id'              => $page_url . '#article',
						'isPartOf'         => [ '@id' => $webpage_id ],
						'mainEntityOfPage' => [ '@id' => $webpage_id ],
						'headline'         => trim( (string) get_the_title( $post ) ),
						'datePublished'    => get_post_time( DATE_W3C, true, $post ),
						'dateModified'     => get_post_modified_time( DATE_W3C, true, $post ),
						'publisher'        => [ '@id' => $identity_id ],
						'wordCount'        => str_word_count( wp_strip_all_tags( strip_shortcodes( (string) $post->post_content ) ) ),
					];

					if ( '' !== $page_desc ) {
						$article['description'] = $page_desc;
					}

					if ( '' !== $author_name ) {
						$article['author'] = [
							'@type' => 'Person',
							'name'  => $author_name,
							'url'   => get_author_posts_url( (int) $post->post_author ),
						];
					}

					if ( '' !== $og_image['url'] ) {
						$article['image'] = [
							'@type' => 'ImageObject',
							'url'   => $og_image['url'],
						];
					}

					$graph[] = $article;
				}
			}

			// 5. BreadcrumbList node.
			if ( ! empty( $crumbs ) ) {
				$graph[] = [
					'@type'           => 'BreadcrumbList',
					'@id'             => $crumb_id,
					'itemListElement' => $crumbs,
				];
			}

			return (array) apply_filters( 'awe_seo_schema_graph', $graph );
		}

		/**
		 * Extract valid HTTP(S) profile URLs from textarea setting.
		 *
		 * @param string $raw Newline-delimited URLs.
		 * @return array
		 */
		private static function get_same_as_urls( $raw ) {
			if ( '' === trim( (string) $raw ) ) {
				return [];
			}

			$lines = preg_split( '/\r\n|\r|\n/', (string) $raw );
			$urls  = [];
			if ( is_array( $lines ) ) {
				foreach ( $lines as $line ) {
					$url = AWE_SEO_Settings::sanitize_http_url( $line );
					if ( '' !== $url ) {
						$urls[] = $url;
					}
				}
			}
			return array_values( array_unique( $urls ) );
		}

		/**
		 * Build BreadcrumbList items cleanly.
		 *
		 * @param string $home_url   Site home URL.
		 * @param string $page_url   Current canonical URL.
		 * @param string $page_title Current page title.
		 * @return array
		 */
		private static function build_breadcrumbs( $home_url, $page_url, $page_title ) {
			$items = [
				[
					'@type'    => 'ListItem',
					'position' => 1,
					'name'     => esc_html__( 'Home', 'awe-seo' ),
					'item'     => $home_url,
				],
			];

			if ( is_front_page() ) {
				return $items;
			}

			$position = 2;

			if ( is_singular( 'post' ) ) {
				$post = get_queried_object();
				if ( $post instanceof WP_Post ) {
					$cats = get_the_category( $post->ID );
					if ( is_array( $cats ) && ! empty( $cats[0] ) && ! is_wp_error( $cats[0] ) ) {
						$cat_link = get_category_link( $cats[0]->term_id );
						if ( ! is_wp_error( $cat_link ) ) {
							$items[] = [
								'@type'    => 'ListItem',
								'position' => $position++,
								'name'     => $cats[0]->name,
								'item'     => $cat_link,
							];
						}
					}
				}
			} elseif ( is_singular() ) {
				$post = get_queried_object();
				if ( $post instanceof WP_Post && 'page' !== $post->post_type ) {
					$pto          = get_post_type_object( $post->post_type );
					$archive_link = get_post_type_archive_link( $post->post_type );
					if ( $pto && $archive_link ) {
						$items[] = [
							'@type'    => 'ListItem',
							'position' => $position++,
							'name'     => $pto->labels->name,
							'item'     => $archive_link,
						];
					}
				}
			}

			$items[] = [
				'@type'    => 'ListItem',
				'position' => $position,
				'name'     => $page_title,
				'item'     => $page_url,
			];

			return $items;
		}
	}
}

new AWE_SEO_Schema();
