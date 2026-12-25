<?php
/**
 * Safe Non-Destructive 1-Click SEO Importer (Yoast SEO, Rank Math, All in One SEO).
 * Admin-only module (0 KB frontend footprint).
 *
 * @package AWE_SEO
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'AWE_SEO_Importer' ) ) {

	class AWE_SEO_Importer {

		const BATCH_CAP = 500;

		public function __construct() {
			add_action( 'wp_ajax_awe_seo_import_scan', [ $this, 'ajax_scan' ] );
			add_action( 'wp_ajax_awe_seo_import_run', [ $this, 'ajax_run' ] );
		}

		/**
		 * Meta-key map for supported third-party SEO plugins.
		 *
		 * @return array
		 */
		public static function get_source_maps() {
			return [
				'yoast'     => [
					'label'       => 'Yoast SEO',
					'title'       => '_yoast_wpseo_title',
					'description' => '_yoast_wpseo_metadesc',
					'canonical'   => '_yoast_wpseo_canonical',
					'noindex'     => '_yoast_wpseo_meta-robots-noindex',
				],
				'rank_math' => [
					'label'       => 'Rank Math SEO',
					'title'       => 'rank_math_title',
					'description' => 'rank_math_description',
					'canonical'   => 'rank_math_canonical_url',
					'robots'      => 'rank_math_robots',
				],
				'aioseo'    => [
					'label'       => 'All in One SEO',
					'title'       => '_aioseo_title',
					'description' => '_aioseo_description',
					'canonical'   => '_aioseo_canonical_url',
					'noindex'     => '_aioseo_noindex',
					'alt_title'   => '_aioseop_title',
					'alt_desc'    => '_aioseop_description',
				],
			];
		}

		/**
		 * Scan database safely for importable SEO meta counts across supported plugins.
		 *
		 * @return array
		 */
		public static function scan_sources() {
			global $wpdb;

			$maps   = self::get_source_maps();
			$result = [];

			foreach ( $maps as $slug => $cfg ) {
				$keys = [];
				foreach ( [ 'title', 'description', 'canonical', 'noindex', 'robots', 'alt_title', 'alt_desc' ] as $k ) {
					if ( ! empty( $cfg[ $k ] ) ) {
						$keys[] = $cfg[ $k ];
					}
				}

				$placeholders = implode( ',', array_fill( 0, count( $keys ), '%s' ) );
				$sql          = $wpdb->prepare(
					"SELECT COUNT(DISTINCT pm.post_id) FROM {$wpdb->postmeta} pm INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id WHERE p.post_type != 'revision' AND p.post_status IN ('publish','draft','private','future') AND pm.meta_key IN ({$placeholders}) AND pm.meta_value != ''",
					...$keys
				);
				$count        = (int) $wpdb->get_var( $sql );

				$result[ $slug ] = [
					'slug'  => $slug,
					'label' => $cfg['label'],
					'count' => $count,
				];
			}

			return $result;
		}

		/**
		 * Resolve common Yoast / Rank Math / AIOSEO placeholder tokens into clean plain text.
		 *
		 * @param string  $raw  Raw template string.
		 * @param WP_Post $post Target post object.
		 * @return string
		 */
		public static function resolve_template_vars( $raw, $post ) {
			$text = trim( (string) $raw );
			if ( '' === $text ) {
				return '';
			}

			$settings = AWE_SEO::get_settings();
			$sep      = '' !== $settings['separator'] ? $settings['separator'] : '|';
			$site     = trim( (string) get_bloginfo( 'name' ) );
			$tagline  = trim( (string) get_bloginfo( 'description' ) );
			$title    = ( $post instanceof WP_Post ) ? trim( (string) $post->post_title ) : '';
			$excerpt  = ( $post instanceof WP_Post ) ? trim( wp_strip_all_tags( strip_shortcodes( (string) $post->post_excerpt ) ) ) : '';

			$replacements = [
				'%%title%%'         => $title,
				'%%sitename%%'      => $site,
				'%%sitedesc%%'      => $tagline,
				'%%sep%%'           => $sep,
				'%%excerpt%%'       => $excerpt,
				'%title%'           => $title,
				'%sitename%'        => $site,
				'%sitedesc%'        => $tagline,
				'%sep%'             => $sep,
				'%excerpt%'         => $excerpt,
				'#post_title'       => $title,
				'#site_title'       => $site,
				'#tagline'          => $tagline,
				'#separator_sa'     => $sep,
				'#post_excerpt'     => $excerpt,
			];

			$text = str_ireplace( array_keys( $replacements ), array_values( $replacements ), $text );
			$text = preg_replace( '/%%[a-z0-9_]+%%/i', '', $text );
			$text = preg_replace( '/%[a-z0-9_]+%/i', '', $text );
			$text = preg_replace( '/\s+/u', ' ', trim( (string) $text ) );
			$text = trim( $text, " \t\n\r\0\x0B|-–—•/»" );

			return trim( $text );
		}

		/**
		 * AJAX handler: return importable post counts for Yoast, Rank Math, and AIOSEO.
		 *
		 * @return void
		 */
		public function ajax_scan() {
			check_ajax_referer( 'awe_seo_ai_nonce', 'nonce' );

			if ( ! current_user_can( 'manage_options' ) ) {
				wp_send_json_error( [ 'message' => esc_html__( 'Unauthorized access.', 'awe-seo' ) ], 403 );
			}

			wp_send_json_success(
				[
					'sources' => self::scan_sources(),
				]
			);
		}

		/**
		 * AJAX handler: non-destructively import SEO metadata from a selected third-party plugin.
		 *
		 * @return void
		 */
		public function ajax_run() {
			check_ajax_referer( 'awe_seo_ai_nonce', 'nonce' );

			if ( ! current_user_can( 'manage_options' ) ) {
				wp_send_json_error( [ 'message' => esc_html__( 'Unauthorized access.', 'awe-seo' ) ], 403 );
			}

			$source    = isset( $_POST['source'] ) ? sanitize_key( wp_unslash( (string) $_POST['source'] ) ) : '';
			$overwrite = ! empty( $_POST['overwrite'] ) && '1' === (string) wp_unslash( $_POST['overwrite'] );
			$maps      = self::get_source_maps();

			if ( ! isset( $maps[ $source ] ) ) {
				wp_send_json_error( [ 'message' => esc_html__( 'Unsupported import source selected.', 'awe-seo' ) ], 400 );
			}

			global $wpdb;
			$cfg  = $maps[ $source ];
			$keys = [];
			foreach ( [ 'title', 'description', 'canonical', 'noindex', 'robots', 'alt_title', 'alt_desc' ] as $k ) {
				if ( ! empty( $cfg[ $k ] ) ) {
					$keys[] = $cfg[ $k ];
				}
			}

			$placeholders = implode( ',', array_fill( 0, count( $keys ), '%s' ) );
			$args         = array_merge( $keys, [ self::BATCH_CAP ] );
			$post_ids     = $wpdb->get_col(
				$wpdb->prepare(
					"SELECT DISTINCT pm.post_id FROM {$wpdb->postmeta} pm INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id WHERE p.post_type != 'revision' AND p.post_status IN ('publish','draft','private','future') AND pm.meta_key IN ({$placeholders}) AND pm.meta_value != '' ORDER BY pm.post_id DESC LIMIT %d",
					...$args
				)
			);

			$imported_posts  = 0;
			$imported_fields = 0;
			$skipped_posts   = 0;

			foreach ( (array) $post_ids as $raw_pid ) {
				$pid  = absint( $raw_pid );
				$post = $pid ? get_post( $pid ) : null;
				if ( ! ( $post instanceof WP_Post ) || ! current_user_can( 'edit_post', $pid ) ) {
					$skipped_posts++;
					continue;
				}

				$raw_title = (string) get_post_meta( $pid, $cfg['title'], true );
				if ( '' === trim( $raw_title ) && ! empty( $cfg['alt_title'] ) ) {
					$raw_title = (string) get_post_meta( $pid, $cfg['alt_title'], true );
				}

				$raw_desc = (string) get_post_meta( $pid, $cfg['description'], true );
				if ( '' === trim( $raw_desc ) && ! empty( $cfg['alt_desc'] ) ) {
					$raw_desc = (string) get_post_meta( $pid, $cfg['alt_desc'], true );
				}

				$raw_canon = ! empty( $cfg['canonical'] ) ? (string) get_post_meta( $pid, $cfg['canonical'], true ) : '';

				$is_noindex = false;
				if ( ! empty( $cfg['noindex'] ) ) {
					$ni_val     = get_post_meta( $pid, $cfg['noindex'], true );
					$is_noindex = in_array( (string) $ni_val, [ '1', 'true', 'on' ], true );
				} elseif ( ! empty( $cfg['robots'] ) ) {
					$rm_robots  = get_post_meta( $pid, $cfg['robots'], true );
					$is_noindex = is_array( $rm_robots ) && in_array( 'noindex', $rm_robots, true );
				}

				$clean_title = sanitize_text_field( self::resolve_template_vars( $raw_title, $post ) );
				$clean_desc  = sanitize_textarea_field( self::resolve_template_vars( $raw_desc, $post ) );
				$clean_canon = AWE_SEO_Settings::sanitize_http_url( $raw_canon );

				$post_changed = false;

				if ( '' !== $clean_title && ( $overwrite || '' === trim( (string) get_post_meta( $pid, '_awe_seo_title', true ) ) ) ) {
					update_post_meta( $pid, '_awe_seo_title', $clean_title );
					$imported_fields++;
					$post_changed = true;
				}

				if ( '' !== $clean_desc && ( $overwrite || '' === trim( (string) get_post_meta( $pid, '_awe_seo_description', true ) ) ) ) {
					update_post_meta( $pid, '_awe_seo_description', $clean_desc );
					$imported_fields++;
					$post_changed = true;
				}

				if ( '' !== $clean_canon && ( $overwrite || '' === trim( (string) get_post_meta( $pid, '_awe_seo_canonical', true ) ) ) ) {
					update_post_meta( $pid, '_awe_seo_canonical', $clean_canon );
					$imported_fields++;
					$post_changed = true;
				}

				if ( $is_noindex && ( $overwrite || '' === trim( (string) get_post_meta( $pid, '_awe_seo_noindex', true ) ) ) ) {
					update_post_meta( $pid, '_awe_seo_noindex', '1' );
					$imported_fields++;
					$post_changed = true;
				}

				if ( $post_changed ) {
					$imported_posts++;
				} else {
					$skipped_posts++;
				}
			}

			$health = class_exists( 'AWE_SEO_AI_Assistant' )
				? AWE_SEO_AI_Assistant::compute_health_score()
				: null;

			wp_send_json_success(
				[
					'source_label'    => $cfg['label'],
					'imported_posts'  => $imported_posts,
					'imported_fields' => $imported_fields,
					'skipped_posts'   => $skipped_posts,
					'health'          => $health,
				]
			);
		}
	}
}

new AWE_SEO_Importer();
