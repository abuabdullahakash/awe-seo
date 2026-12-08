<?php
/**
 * Frontend <head> SEO Engine (Title, Meta Description, Robots, Canonical, OG, Twitter, Verification).
 * Zero CSS or JS enqueued on the frontend.
 *
 * @package AWE_SEO
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'AWE_SEO_Frontend' ) ) {

	class AWE_SEO_Frontend {

		public function __construct() {
			add_filter( 'document_title_separator', [ $this, 'filter_title_separator' ] );
			add_filter( 'pre_get_document_title', [ $this, 'filter_document_title' ], 20 );
			add_filter( 'wp_robots', [ $this, 'filter_wp_robots' ], 20 );
			add_action( 'wp_head', [ $this, 'maybe_remove_core_canonical' ], 1 );
			add_action( 'wp_head', [ $this, 'render_head_tags' ], 2 );
		}

		/**
		 * Filter document title separator.
		 *
		 * @param string $sep Core separator.
		 * @return string
		 */
		public function filter_title_separator( $sep ) {
			$settings = AWE_SEO::get_settings();
			return '' !== $settings['separator'] ? $settings['separator'] : $sep;
		}

		/**
		 * Override document title when custom SEO title is configured.
		 *
		 * @param string $title Existing title.
		 * @return string
		 */
		public function filter_document_title( $title ) {
			$custom = self::get_custom_title_override();
			return '' !== $custom ? $custom : $title;
		}

		/**
		 * Get custom SEO title override if set (empty means let WordPress build default title).
		 *
		 * @return string
		 */
		private static function get_custom_title_override() {
			$settings = AWE_SEO::get_settings();

			if ( is_front_page() ) {
				if ( 'page' === get_option( 'show_on_front' ) ) {
					$front_id   = (int) get_option( 'page_on_front' );
					$post_title = $front_id ? trim( (string) get_post_meta( $front_id, '_awe_seo_title', true ) ) : '';
					if ( '' !== $post_title ) {
						return $post_title;
					}
				}
				return trim( (string) $settings['home_title'] );
			}

			if ( is_home() && ! is_front_page() ) {
				$blog_id = (int) get_option( 'page_for_posts' );
				if ( $blog_id ) {
					$blog_title = trim( (string) get_post_meta( $blog_id, '_awe_seo_title', true ) );
					if ( '' !== $blog_title ) {
						return $blog_title;
					}
				}
			}

			if ( is_singular() ) {
				$post_id = get_queried_object_id();
				if ( $post_id ) {
					$post_title = trim( (string) get_post_meta( $post_id, '_awe_seo_title', true ) );
					if ( '' !== $post_title ) {
						return $post_title;
					}
				}
			}

			return '';
		}

		/**
		 * Resolve full effective title for OG, Twitter, and Schema reuse.
		 *
		 * @return string
		 */
		public static function get_current_title() {
			$override = self::get_custom_title_override();
			if ( '' !== $override ) {
				return $override;
			}
			if ( function_exists( 'wp_get_document_title' ) ) {
				return wp_get_document_title();
			}
			return get_bloginfo( 'name' );
		}

		/**
		 * Resolve effective meta description with clean auto-excerpt fallback.
		 *
		 * @return string
		 */
		public static function get_current_description() {
			$settings = AWE_SEO::get_settings();

			if ( is_front_page() ) {
				if ( 'page' === get_option( 'show_on_front' ) ) {
					$front_id = (int) get_option( 'page_on_front' );
					if ( $front_id ) {
						$front_desc = trim( (string) get_post_meta( $front_id, '_awe_seo_description', true ) );
						if ( '' !== $front_desc ) {
							return $front_desc;
						}
					}
				}
				if ( '' !== trim( (string) $settings['home_description'] ) ) {
					return trim( (string) $settings['home_description'] );
				}
				if ( 'page' === get_option( 'show_on_front' ) ) {
					$front_post = get_post( (int) get_option( 'page_on_front' ) );
					if ( $front_post ) {
						$auto = self::generate_auto_description( $front_post );
						if ( '' !== $auto ) {
							return $auto;
						}
					}
				}
				return trim( (string) get_bloginfo( 'description' ) );
			}

			if ( is_home() && ! is_front_page() ) {
				$blog_id = (int) get_option( 'page_for_posts' );
				if ( $blog_id ) {
					$blog_desc = trim( (string) get_post_meta( $blog_id, '_awe_seo_description', true ) );
					if ( '' !== $blog_desc ) {
						return $blog_desc;
					}
				}
			}

			if ( is_singular() ) {
				$post = get_queried_object();
				if ( $post instanceof WP_Post ) {
					$custom = trim( (string) get_post_meta( $post->ID, '_awe_seo_description', true ) );
					if ( '' !== $custom ) {
						return $custom;
					}
					return self::generate_auto_description( $post );
				}
			}

			if ( is_category() || is_tag() || is_tax() ) {
				$term_desc = wp_strip_all_tags( (string) term_description() );
				return self::trim_to_length( $term_desc, 155 );
			}

			if ( is_author() ) {
				$author = get_queried_object();
				if ( isset( $author->description ) ) {
					return self::trim_to_length( wp_strip_all_tags( (string) $author->description ), 155 );
				}
			}

			return '';
		}

		/**
		 * Generate clean 155-char description from post excerpt or stripped content.
		 *
		 * @param WP_Post $post Post object.
		 * @return string
		 */
		public static function generate_auto_description( $post ) {
			if ( ! is_object( $post ) ) {
				return '';
			}

			$raw = '';
			if ( ! empty( $post->post_excerpt ) ) {
				$raw = (string) $post->post_excerpt;
			} elseif ( ! empty( $post->post_content ) ) {
				$raw = (string) $post->post_content;
			}

			if ( '' === $raw ) {
				return '';
			}

			$stripped = strip_shortcodes( $raw );
			// Remove leftover bracket tags if any third-party shortcode was unregistered.
			$stripped = preg_replace( '/\[[^\]]+\]/', ' ', $stripped );
			$stripped = wp_strip_all_tags( $stripped, true );
			$stripped = html_entity_decode( $stripped, ENT_QUOTES, 'UTF-8' );
			$stripped = preg_replace( '/\s+/u', ' ', trim( $stripped ) );

			return self::trim_to_length( $stripped, 155 );
		}

		/**
		 * Trim text cleanly at word boundary without breaking UTF-8 characters.
		 *
		 * @param string $text   Input text.
		 * @param int    $length Max characters.
		 * @return string
		 */
		public static function trim_to_length( $text, $length = 155 ) {
			$text = preg_replace( '/\s+/u', ' ', trim( (string) $text ) );
			if ( '' === $text ) {
				return '';
			}

			$strlen_fn = function_exists( 'mb_strlen' ) ? 'mb_strlen' : 'strlen';
			$substr_fn = function_exists( 'mb_substr' ) ? 'mb_substr' : 'substr';

			if ( $strlen_fn( $text ) <= $length ) {
				return $text;
			}

			$cut = $substr_fn( $text, 0, max( 1, $length - 3 ) );
			$last_space = strrpos( $cut, ' ' );
			if ( false !== $last_space && $last_space > 40 ) {
				$cut = substr( $cut, 0, $last_space );
			}

			return rtrim( $cut, " \t\n\r\0\x0B.,;:" ) . '...';
		}

		/**
		 * Resolve canonical URL (empty on 404/search).
		 *
		 * @return string
		 */
		public static function get_current_canonical() {
			if ( is_404() || is_search() ) {
				return '';
			}

			if ( is_singular() ) {
				$post_id = get_queried_object_id();
				if ( $post_id ) {
					$custom = (string) get_post_meta( $post_id, '_awe_seo_canonical', true );
					if ( '' !== $custom ) {
						return $custom;
					}
					if ( function_exists( 'wp_get_canonical_url' ) ) {
						$wp_canonical = wp_get_canonical_url( $post_id );
						if ( $wp_canonical ) {
							return $wp_canonical;
						}
					}
					return (string) get_permalink( $post_id );
				}
			}

			if ( is_front_page() ) {
				$paged = max( 1, (int) get_query_var( 'paged' ) );
				if ( $paged > 1 && function_exists( 'get_pagenum_link' ) ) {
					return (string) get_pagenum_link( $paged );
				}
				return home_url( '/' );
			}

			if ( is_home() ) {
				$blog_id = (int) get_option( 'page_for_posts' );
				$base    = $blog_id ? (string) get_permalink( $blog_id ) : home_url( '/' );
				$paged   = max( 1, (int) get_query_var( 'paged' ) );
				return $paged > 1 && function_exists( 'get_pagenum_link' ) ? (string) get_pagenum_link( $paged ) : $base;
			}

			if ( is_category() || is_tag() || is_tax() ) {
				$term = get_queried_object();
				if ( $term && ! is_wp_error( $term ) ) {
					$paged = max( 1, (int) get_query_var( 'paged' ) );
					if ( $paged > 1 && function_exists( 'get_pagenum_link' ) ) {
						return (string) get_pagenum_link( $paged );
					}
					$link = get_term_link( $term );
					return is_wp_error( $link ) ? '' : (string) $link;
				}
			}

			if ( is_post_type_archive() ) {
				$paged = max( 1, (int) get_query_var( 'paged' ) );
				if ( $paged > 1 && function_exists( 'get_pagenum_link' ) ) {
					return (string) get_pagenum_link( $paged );
				}
				$post_type = get_query_var( 'post_type' );
				if ( is_array( $post_type ) ) {
					$post_type = reset( $post_type );
				}
				$link = get_post_type_archive_link( (string) $post_type );
				return $link ? (string) $link : '';
			}

			if ( is_author() ) {
				$author_id = (int) get_queried_object_id();
				if ( $author_id ) {
					$paged = max( 1, (int) get_query_var( 'paged' ) );
					return $paged > 1 && function_exists( 'get_pagenum_link' )
						? (string) get_pagenum_link( $paged )
						: (string) get_author_posts_url( $author_id );
				}
			}

			return '';
		}

		/**
		 * Resolve social share / Open Graph image data [ url, width, height, alt ].
		 *
		 * @return array
		 */
		public static function get_current_og_image() {
			$settings = AWE_SEO::get_settings();
			$url      = '';
			$width    = 0;
			$height   = 0;
			$alt      = '';

			if ( is_singular() ) {
				$post_id = get_queried_object_id();
				if ( $post_id ) {
					$custom_og = (string) get_post_meta( $post_id, '_awe_seo_og_image', true );
					if ( '' !== $custom_og ) {
						$url = $custom_og;
					} elseif ( has_post_thumbnail( $post_id ) ) {
						$thumb_id = get_post_thumbnail_id( $post_id );
						$src      = wp_get_attachment_image_src( $thumb_id, 'full' );
						if ( is_array( $src ) && ! empty( $src[0] ) ) {
							$url    = (string) $src[0];
							$width  = isset( $src[1] ) ? absint( $src[1] ) : 0;
							$height = isset( $src[2] ) ? absint( $src[2] ) : 0;
							$alt    = trim( (string) get_post_meta( $thumb_id, '_wp_attachment_image_alt', true ) );
						}
					}
				}
			}

			if ( '' === $url && '' !== $settings['default_og_image'] ) {
				$url = $settings['default_og_image'];
			}

			if ( '' === $url && '' !== $settings['schema_logo'] ) {
				$url = $settings['schema_logo'];
			}

			return [
				'url'    => $url,
				'width'  => $width,
				'height' => $height,
				'alt'    => $alt,
			];
		}

		/**
		 * Filter WordPress 5.7+ robots directives safely.
		 *
		 * @param array $robots Robots directives.
		 * @return array
		 */
		public function filter_wp_robots( $robots ) {
			if ( ! is_array( $robots ) ) {
				$robots = [];
			}

			$settings = AWE_SEO::get_settings();
			$noindex  = false;
			$nofollow = false;

			if ( is_404() ) {
				$noindex = true;
			} elseif ( is_search() && '1' === $settings['noindex_search'] ) {
				$noindex = true;
			} elseif ( is_date() && '1' === $settings['noindex_date'] ) {
				$noindex = true;
			} elseif ( is_author() && '1' === $settings['noindex_author'] ) {
				$noindex = true;
			} elseif ( is_singular() ) {
				$post_id = get_queried_object_id();
				if ( $post_id ) {
					$noindex  = '1' === get_post_meta( $post_id, '_awe_seo_noindex', true );
					$nofollow = '1' === get_post_meta( $post_id, '_awe_seo_nofollow', true );
				}
			}

			if ( $noindex ) {
				unset( $robots['index'] );
				$robots['noindex'] = true;
			} else {
				unset( $robots['noindex'] );
				$robots['index']             = true;
				$robots['max-image-preview'] = 'large';
				$robots['max-snippet']       = '-1';
				$robots['max-video-preview'] = '-1';
			}

			if ( $nofollow ) {
				unset( $robots['follow'] );
				$robots['nofollow'] = true;
			} elseif ( $noindex ) {
				$robots['follow'] = true;
			}

			return $robots;
		}

		/**
		 * Remove WordPress core rel_canonical when AWE SEO outputs a canonical URL.
		 *
		 * @return void
		 */
		public function maybe_remove_core_canonical() {
			if ( '' !== self::get_current_canonical() ) {
				remove_action( 'wp_head', 'rel_canonical' );
			}
		}

		/**
		 * Render escaped SEO meta tags in wp_head.
		 *
		 * @return void
		 */
		public function render_head_tags() {
			if ( is_feed() ) {
				return;
			}

			$settings    = AWE_SEO::get_settings();
			$title       = self::get_current_title();
			$description = self::get_current_description();
			$canonical   = self::get_current_canonical();
			$og_image    = self::get_current_og_image();
			$site_name   = get_bloginfo( 'name' );
			$locale      = get_locale();

			echo "\n<!-- AWE SEO v" . esc_html( AWE_SEO_VERSION ) . " -->\n";

			if ( '' !== $description ) {
				printf( '<meta name="description" content="%s" />' . "\n", esc_attr( $description ) );
			}

			if ( '' !== $canonical ) {
				printf( '<link rel="canonical" href="%s" />' . "\n", esc_url( $canonical ) );
			}

			if ( is_front_page() ) {
				if ( '' !== $settings['verify_google'] ) {
					printf( '<meta name="google-site-verification" content="%s" />' . "\n", esc_attr( $settings['verify_google'] ) );
				}
				if ( '' !== $settings['verify_bing'] ) {
					printf( '<meta name="msvalidate.01" content="%s" />' . "\n", esc_attr( $settings['verify_bing'] ) );
				}
			}

			if ( ! is_404() && ! is_search() ) {
				$og_type = is_singular( 'post' ) ? 'article' : 'website';
				$og_url  = '' !== $canonical ? $canonical : home_url( '/' );

				printf( '<meta property="og:locale" content="%s" />' . "\n", esc_attr( $locale ) );
				printf( '<meta property="og:type" content="%s" />' . "\n", esc_attr( $og_type ) );
				printf( '<meta property="og:title" content="%s" />' . "\n", esc_attr( $title ) );
				if ( '' !== $description ) {
					printf( '<meta property="og:description" content="%s" />' . "\n", esc_attr( $description ) );
				}
				printf( '<meta property="og:url" content="%s" />' . "\n", esc_url( $og_url ) );
				if ( '' !== $site_name ) {
					printf( '<meta property="og:site_name" content="%s" />' . "\n", esc_attr( $site_name ) );
				}

				if ( '' !== $og_image['url'] ) {
					printf( '<meta property="og:image" content="%s" />' . "\n", esc_url( $og_image['url'] ) );
					if ( $og_image['width'] > 0 && $og_image['height'] > 0 ) {
						printf( '<meta property="og:image:width" content="%d" />' . "\n", absint( $og_image['width'] ) );
						printf( '<meta property="og:image:height" content="%d" />' . "\n", absint( $og_image['height'] ) );
					}
					if ( '' !== $og_image['alt'] ) {
						printf( '<meta property="og:image:alt" content="%s" />' . "\n", esc_attr( $og_image['alt'] ) );
					}
				}

				if ( is_singular( 'post' ) ) {
					$post = get_queried_object();
					if ( $post instanceof WP_Post ) {
						printf( '<meta property="article:published_time" content="%s" />' . "\n", esc_attr( get_post_time( DATE_W3C, true, $post ) ) );
						printf( '<meta property="article:modified_time" content="%s" />' . "\n", esc_attr( get_post_modified_time( DATE_W3C, true, $post ) ) );
					}
				}

				$twitter_card = '' !== $og_image['url'] ? 'summary_large_image' : 'summary';
				printf( '<meta name="twitter:card" content="%s" />' . "\n", esc_attr( $twitter_card ) );
				printf( '<meta name="twitter:title" content="%s" />' . "\n", esc_attr( $title ) );
				if ( '' !== $description ) {
					printf( '<meta name="twitter:description" content="%s" />' . "\n", esc_attr( $description ) );
				}
				if ( '' !== $og_image['url'] ) {
					printf( '<meta name="twitter:image" content="%s" />' . "\n", esc_url( $og_image['url'] ) );
				}
			}

			echo "<!-- / AWE SEO -->\n";
		}
	}
}

new AWE_SEO_Frontend();
