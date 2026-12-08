<?php
/**
 * Zero-API-Key AI Auto-SEO Audit & Bulk Apply Engine.
 *
 * @package AWE_SEO
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'AWE_SEO_AI_Assistant' ) ) {

	class AWE_SEO_AI_Assistant {

		const MAX_JSON_BYTES = 524288; // 512 KB cap.
		const MAX_ITEMS      = 300;

		public function __construct() {
			add_action( 'wp_ajax_awe_seo_ai_scan', [ $this, 'ajax_scan' ] );
			add_action( 'wp_ajax_awe_seo_ai_apply', [ $this, 'ajax_apply' ] );
			add_action( 'wp_ajax_awe_seo_health_check', [ $this, 'ajax_health_check' ] );
		}

		/**
		 * Scan published posts/CPTs and images to build a compact AI audit prompt + JSON.
		 *
		 * @return void
		 */
		public function ajax_scan() {
			check_ajax_referer( 'awe_seo_ai_nonce', 'nonce' );

			if ( ! current_user_can( 'manage_options' ) ) {
				wp_send_json_error( [ 'message' => esc_html__( 'Unauthorized access.', 'awe-seo' ) ], 403 );
			}

			$scope = isset( $_POST['scope'] ) ? sanitize_key( wp_unslash( (string) $_POST['scope'] ) ) : 'missing';
			if ( ! in_array( $scope, [ 'missing', 'all' ], true ) ) {
				$scope = 'missing';
			}

			$settings   = AWE_SEO::get_settings();
			$post_types = AWE_SEO::get_indexable_post_types();

			$post_ids = empty( $post_types ) ? [] : get_posts(
				[
					'post_type'      => $post_types,
					'post_status'    => 'publish',
					'posts_per_page' => 200,
					'orderby'        => 'date',
					'order'          => 'DESC',
					'fields'         => 'ids',
					'no_found_rows'  => true,
				]
			);

			$total_posts   = count( $post_ids );
			$missing_posts = 0;
			$audit_posts   = [];

			foreach ( $post_ids as $post_id ) {
				$post = get_post( $post_id );
				if ( ! ( $post instanceof WP_Post ) ) {
					continue;
				}

				$cur_title = trim( (string) get_post_meta( $post_id, '_awe_seo_title', true ) );
				$cur_desc  = trim( (string) get_post_meta( $post_id, '_awe_seo_description', true ) );
				$is_miss   = ( '' === $cur_title || '' === $cur_desc );

				if ( $is_miss ) {
					$missing_posts++;
				}

				if ( 'missing' === $scope && ! $is_miss ) {
					continue;
				}

				$raw_ctx = '' !== trim( (string) $post->post_excerpt )
					? (string) $post->post_excerpt
					: wp_strip_all_tags( strip_shortcodes( (string) $post->post_content ) );
				$raw_ctx = preg_replace( '/\[[^\]]+\]/', ' ', $raw_ctx );
				$raw_ctx = AWE_SEO::trim_words_chars( html_entity_decode( $raw_ctx, ENT_QUOTES, 'UTF-8' ), 220 );

				if ( '' === $raw_ctx ) {
					$raw_ctx = AWE_SEO::extract_safe_meta_excerpt( $post_id );
				}

				$audit_posts[] = [
					'id'                      => (int) $post_id,
					'type'                    => (string) $post->post_type,
					'url'                     => (string) get_permalink( $post_id ),
					'title'                   => (string) $post->post_title,
					'context'                 => $raw_ctx,
					'current_seo_title'       => $cur_title,
					'current_seo_description' => $cur_desc,
				];
			}

			$image_ids = get_posts(
				[
					'post_type'      => 'attachment',
					'post_mime_type' => 'image',
					'post_status'    => 'inherit',
					'posts_per_page' => 200,
					'orderby'        => 'date',
					'order'          => 'DESC',
					'fields'         => 'ids',
					'no_found_rows'  => true,
				]
			);

			$total_images   = count( $image_ids );
			$missing_images = 0;
			$audit_images   = [];

			foreach ( $image_ids as $img_id ) {
				$img_post = get_post( $img_id );
				if ( ! ( $img_post instanceof WP_Post ) ) {
					continue;
				}

				$cur_alt = trim( (string) get_post_meta( $img_id, '_wp_attachment_image_alt', true ) );
				$is_miss = ( '' === $cur_alt );

				if ( $is_miss ) {
					$missing_images++;
				}

				if ( 'missing' === $scope && ! $is_miss ) {
					continue;
				}

				$attached_file = (string) get_post_meta( $img_id, '_wp_attached_file', true );
				$filename      = '' !== $attached_file ? wp_basename( $attached_file ) : (string) $img_post->post_title;
				$parent_title  = $img_post->post_parent > 0 ? (string) get_the_title( $img_post->post_parent ) : '';

				$audit_images[] = [
					'id'          => (int) $img_id,
					'filename'    => $filename,
					'attached_to' => $parent_title,
					'current_alt' => $cur_alt,
				];
			}

			$identity_name = '' !== trim( (string) $settings['schema_name'] )
				? trim( (string) $settings['schema_name'] )
				: trim( (string) get_bloginfo( 'name' ) );

			$audit = [
				'site'   => [
					'name'          => trim( (string) get_bloginfo( 'name' ) ),
					'tagline'       => trim( (string) get_bloginfo( 'description' ) ),
					'url'           => home_url( '/' ),
					'identity_name' => $identity_name,
				],
				'posts'  => $audit_posts,
				'images' => $audit_images,
			];

			$prompt = self::build_prompt( $audit );

			wp_send_json_success(
				[
					'stats'  => [
						'total_posts'    => $total_posts,
						'missing_posts'  => $missing_posts,
						'queued_posts'   => count( $audit_posts ),
						'total_images'   => $total_images,
						'missing_images' => $missing_images,
						'queued_images'  => count( $audit_images ),
					],
					'audit'  => $audit,
					'prompt' => $prompt,
				]
			);
		}

		/**
		 * Generate a deterministic, zero-API-key prompt for any AI chat assistant.
		 *
		 * @param array $audit Compact site audit payload.
		 * @return string
		 */
		public static function build_prompt( $audit ) {
			$json = wp_json_encode( $audit, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT );
			if ( ! is_string( $json ) ) {
				$json = '{}';
			}

			$lines = [
				'You are a Senior Technical & On-Page SEO Specialist.',
				'Using ONLY the WordPress site audit JSON below, write high-CTR, non-duplicate SEO metadata for every queued post/page/CPT and descriptive, accurate alt text for every queued image.',
				'',
				'STRICT RULES:',
				'1. Return ONLY a valid JSON object (no markdown commentary outside the JSON).',
				'2. Match this exact schema:',
				'   {"posts":[{"id":123,"seo_title":"...","seo_description":"..."}],"images":[{"id":456,"alt_text":"..."}]}',
				'3. For every item in "posts":',
				'   - Preserve the exact integer "id".',
				'   - "seo_title": 50-60 characters, unique across all pages (avoid keyword cannibalization), clear primary keyword + value proposition.',
				'   - "seo_description": 130-155 characters, natural compelling snippet tailored to that page context and URL.',
				'4. For every item in "images":',
				'   - Preserve the exact integer "id".',
				'   - "alt_text": 5-14 words describing the image clearly using its filename and "attached_to" post context. Do NOT start with "Image of" or "Picture of".',
				'5. Never invent facts, prices, or claims not supported by the audit JSON.',
				'',
				'SITE AUDIT JSON:',
				$json,
			];

			return implode( "\n", $lines );
		}

		/**
		 * Parse, validate, and sanitize AI JSON payload strictly.
		 *
		 * @param string $raw_json Raw pasted AI response.
		 * @return array|WP_Error
		 */
		public static function parse_ai_json( $raw_json ) {
			$raw_json = trim( (string) $raw_json );
			if ( '' === $raw_json ) {
				return new WP_Error( 'empty_payload', __( 'Please paste the JSON output from your AI assistant.', 'awe-seo' ) );
			}

			if ( strlen( $raw_json ) > self::MAX_JSON_BYTES ) {
				return new WP_Error( 'payload_too_large', __( 'JSON payload exceeds the 512 KB safety limit.', 'awe-seo' ) );
			}

			// Strip optional ```json ... ``` markdown fences.
			$clean = preg_replace( '/^\s*```(?:json)?\s*/i', '', $raw_json );
			$clean = preg_replace( '/\s*```\s*$/', '', (string) $clean );
			$clean = trim( (string) $clean );

			$decoded = json_decode( $clean, true );
			if ( JSON_ERROR_NONE !== json_last_error() || ! is_array( $decoded ) ) {
				return new WP_Error( 'invalid_json', __( 'Invalid JSON format. Copy only the JSON object returned by the AI.', 'awe-seo' ) );
			}

			$clean_posts  = [];
			$clean_images = [];

			if ( ! empty( $decoded['posts'] ) && is_array( $decoded['posts'] ) ) {
				foreach ( array_slice( $decoded['posts'], 0, self::MAX_ITEMS ) as $row ) {
					if ( ! is_array( $row ) || empty( $row['id'] ) ) {
						continue;
					}
					$id = absint( $row['id'] );
					if ( $id <= 0 ) {
						continue;
					}

					$title = isset( $row['seo_title'] ) ? sanitize_text_field( (string) $row['seo_title'] ) : '';
					$desc  = isset( $row['seo_description'] ) ? sanitize_textarea_field( (string) $row['seo_description'] ) : '';
					$title = self::cap_length( $title, 100 );
					$desc  = self::cap_length( $desc, 220 );

					if ( '' === $title && '' === $desc ) {
						continue;
					}

					$clean_posts[] = [
						'id'              => $id,
						'seo_title'       => $title,
						'seo_description' => $desc,
					];
				}
			}

			if ( ! empty( $decoded['images'] ) && is_array( $decoded['images'] ) ) {
				foreach ( array_slice( $decoded['images'], 0, self::MAX_ITEMS ) as $row ) {
					if ( ! is_array( $row ) || empty( $row['id'] ) ) {
						continue;
					}
					$id = absint( $row['id'] );
					if ( $id <= 0 ) {
						continue;
					}

					$alt = isset( $row['alt_text'] ) ? sanitize_text_field( (string) $row['alt_text'] ) : '';
					$alt = self::cap_length( $alt, 180 );

					if ( '' === $alt ) {
						continue;
					}

					$clean_images[] = [
						'id'       => $id,
						'alt_text' => $alt,
					];
				}
			}

			if ( empty( $clean_posts ) && empty( $clean_images ) ) {
				return new WP_Error( 'no_valid_items', __( 'No valid "posts" or "images" entries were found in the JSON.', 'awe-seo' ) );
			}

			return [
				'posts'  => $clean_posts,
				'images' => $clean_images,
			];
		}

		/**
		 * Cap a sanitized string safely without splitting multibyte UTF-8 glyphs.
		 *
		 * @param string $str Input string.
		 * @param int    $max Max length.
		 * @return string
		 */
		private static function cap_length( $str, $max ) {
			$str = trim( (string) $str );
			if ( function_exists( 'mb_substr' ) && function_exists( 'mb_strlen' ) ) {
				return mb_strlen( $str, 'UTF-8' ) > $max ? trim( mb_substr( $str, 0, $max, 'UTF-8' ) ) : $str;
			}
			return strlen( $str ) > $max ? trim( substr( $str, 0, $max ) ) : $str;
		}

		/**
		 * Validate nonce/capability and apply AI-generated SEO metadata in bulk.
		 *
		 * @return void
		 */
		public function ajax_apply() {
			check_ajax_referer( 'awe_seo_ai_nonce', 'nonce' );

			if ( ! current_user_can( 'manage_options' ) ) {
				wp_send_json_error( [ 'message' => esc_html__( 'Unauthorized access.', 'awe-seo' ) ], 403 );
			}

			$raw    = isset( $_POST['payload'] ) ? wp_unslash( (string) $_POST['payload'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			$parsed = self::parse_ai_json( $raw );

			if ( is_wp_error( $parsed ) ) {
				wp_send_json_error( [ 'message' => esc_html( $parsed->get_error_message() ) ], 400 );
			}

			$updated_posts  = 0;
			$updated_images = 0;
			$skipped        = 0;

			foreach ( $parsed['posts'] as $item ) {
				$post = get_post( $item['id'] );
				if ( ! ( $post instanceof WP_Post ) || 'attachment' === $post->post_type || ! current_user_can( 'edit_post', $item['id'] ) ) {
					$skipped++;
					continue;
				}

				$changed = false;
				if ( '' !== $item['seo_title'] ) {
					update_post_meta( $item['id'], '_awe_seo_title', $item['seo_title'] );
					$changed = true;
				}
				if ( '' !== $item['seo_description'] ) {
					update_post_meta( $item['id'], '_awe_seo_description', $item['seo_description'] );
					$changed = true;
				}

				if ( $changed ) {
					$updated_posts++;
				}
			}

			foreach ( $parsed['images'] as $item ) {
				if ( ! wp_attachment_is_image( $item['id'] ) || ! current_user_can( 'edit_post', $item['id'] ) ) {
					$skipped++;
					continue;
				}

				update_post_meta( $item['id'], '_wp_attachment_image_alt', $item['alt_text'] );
				$updated_images++;
			}

			wp_send_json_success(
				[
					'updated_posts'  => $updated_posts,
					'updated_images' => $updated_images,
					'skipped'        => $skipped,
					'health'         => self::compute_health_score(),
				]
			);
		}

		/**
		 * AJAX endpoint to recalculate live Technical SEO Health Score.
		 *
		 * @return void
		 */
		public function ajax_health_check() {
			check_ajax_referer( 'awe_seo_ai_nonce', 'nonce' );

			if ( ! current_user_can( 'manage_options' ) ) {
				wp_send_json_error( [ 'message' => esc_html__( 'Unauthorized access.', 'awe-seo' ) ], 403 );
			}

			wp_send_json_success( self::compute_health_score() );
		}

		/**
		 * Compute real, verifiable 100-point Technical SEO Health Score.
		 *
		 * @return array
		 */
		public static function compute_health_score() {
			$settings = AWE_SEO::get_settings();
			$checks   = [];

			// 1. HTTPS Enabled (10 pts).
			$is_https = is_ssl() || 0 === strpos( (string) home_url( '/' ), 'https://' );
			$checks[] = [
				'label'  => __( 'HTTPS Enabled', 'awe-seo' ),
				'status' => $is_https ? 'pass' : 'fail',
				'points' => $is_https ? 10 : 0,
				'max'    => 10,
				'detail' => $is_https ? __( 'Site serves over HTTPS.', 'awe-seo' ) : __( 'Switch WordPress & Site URLs to https://.', 'awe-seo' ),
			];

			// 2. Search Engine Visibility (10 pts).
			$blog_public = '1' === (string) get_option( 'blog_public', '1' );
			$checks[]    = [
				'label'  => __( 'Search Engine Visibility', 'awe-seo' ),
				'status' => $blog_public ? 'pass' : 'fail',
				'points' => $blog_public ? 10 : 0,
				'max'    => 10,
				'detail' => $blog_public ? __( 'Indexing allowed (blog_public = 1).', 'awe-seo' ) : __( 'Uncheck "Discourage search engines" in Reading Settings.', 'awe-seo' ),
			];

			// 3. No Conflicting SEO Plugin (10 pts).
			$conflict    = AWE_SEO::detect_conflicting_seo_plugin();
			$no_conflict = ( false === $conflict );
			$checks[]    = [
				'label'  => __( 'Conflict-Free SEO Head Output', 'awe-seo' ),
				'status' => $no_conflict ? 'pass' : 'warn',
				'points' => $no_conflict ? 10 : 0,
				'max'    => 10,
				'detail' => $no_conflict ? __( 'No competing SEO plugins active.', 'awe-seo' ) : sprintf( __( 'Paused due to %s.', 'awe-seo' ), $conflict ),
			];

			// 4. Homepage Meta Title & Description (10 pts).
			$front_id       = ( 'page' === get_option( 'show_on_front' ) ) ? absint( get_option( 'page_on_front' ) ) : 0;
			$front_title    = $front_id ? trim( (string) get_post_meta( $front_id, '_awe_seo_title', true ) ) : '';
			$front_desc     = $front_id ? trim( (string) get_post_meta( $front_id, '_awe_seo_description', true ) ) : '';
			$has_home_title = '' !== trim( (string) $settings['home_title'] ) || '' !== $front_title;
			$has_home_desc  = '' !== trim( (string) $settings['home_description'] ) || '' !== $front_desc;
			$home_pts       = ( $has_home_title ? 5 : 0 ) + ( $has_home_desc ? 5 : 0 );
			$checks[]       = [
				'label'  => __( 'Homepage SEO Title & Description', 'awe-seo' ),
				'status' => 10 === $home_pts ? 'pass' : ( $home_pts > 0 ? 'warn' : 'fail' ),
				'points' => $home_pts,
				'max'    => 10,
				'detail' => 10 === $home_pts ? __( 'Both title and description configured.', 'awe-seo' ) : __( 'Set Homepage Title & Description in General & Meta.', 'awe-seo' ),
			];

			// 5. HTTPS Default OG Image (10 pts).
			$og_https = 0 === strpos( (string) $settings['default_og_image'], 'https://' );
			$checks[] = [
				'label'  => __( 'HTTPS Default Social Image (OG)', 'awe-seo' ),
				'status' => $og_https ? 'pass' : ( '' !== trim( (string) $settings['default_og_image'] ) ? 'warn' : 'fail' ),
				'points' => $og_https ? 10 : 0,
				'max'    => 10,
				'detail' => $og_https ? __( 'Default HTTPS og:image configured.', 'awe-seo' ) : __( 'Set an https:// Default OG Image in General & Meta.', 'awe-seo' ),
			];

			// 6. JSON-LD Schema Identity & Social Profiles (10 pts).
			$has_identity = '' !== trim( (string) $settings['schema_name'] ) && 0 === strpos( (string) $settings['schema_logo'], 'https://' );
			$social_lines = preg_split( '/\r\n|\r|\n/', trim( (string) $settings['social_profiles'] ) );
			$has_social   = false;
			if ( is_array( $social_lines ) ) {
				foreach ( $social_lines as $sline ) {
					if ( '' !== AWE_SEO_Settings::sanitize_http_url( $sline ) ) {
						$has_social = true;
						break;
					}
				}
			}
			$schema_pts = ( $has_identity ? 5 : 0 ) + ( $has_social ? 5 : 0 );
			$checks[]   = [
				'label'  => __( 'JSON-LD Schema Identity & sameAs', 'awe-seo' ),
				'status' => 10 === $schema_pts ? 'pass' : ( $schema_pts > 0 ? 'warn' : 'fail' ),
				'points' => $schema_pts,
				'max'    => 10,
				'detail' => 10 === $schema_pts ? __( 'Name, HTTPS logo, and social links set.', 'awe-seo' ) : __( 'Complete Schema Name, HTTPS Logo & Social URLs.', 'awe-seo' ),
			];

			// 7. Posts & CPTs SEO Coverage (15 pts) + 8. Unique SEO Titles (10 pts).
			$post_types = AWE_SEO::get_indexable_post_types();
			$post_ids   = empty( $post_types ) ? [] : get_posts(
				[
					'post_type'      => $post_types,
					'post_status'    => 'publish',
					'posts_per_page' => 300,
					'fields'         => 'ids',
					'no_found_rows'  => true,
				]
			);

			$total_posts    = count( $post_ids );
			$covered_posts  = 0;
			$title_counts   = [];
			foreach ( $post_ids as $pid ) {
				$t = trim( (string) get_post_meta( $pid, '_awe_seo_title', true ) );
				$d = trim( (string) get_post_meta( $pid, '_awe_seo_description', true ) );
				if ( '' !== $t && '' !== $d ) {
					$covered_posts++;
				}
				if ( '' !== $t ) {
					$norm = strtolower( $t );
					$title_counts[ $norm ] = isset( $title_counts[ $norm ] ) ? ( $title_counts[ $norm ] + 1 ) : 1;
				}
			}

			$cov_pts = $total_posts > 0 ? (int) round( ( $covered_posts / $total_posts ) * 15 ) : 15;
			$checks[] = [
				'label'  => __( 'Posts & CPTs Custom SEO Coverage', 'awe-seo' ),
				'status' => $cov_pts >= 14 ? 'pass' : ( $cov_pts >= 8 ? 'warn' : 'fail' ),
				'points' => $cov_pts,
				'max'    => 15,
				'detail' => sprintf( __( '%1$d / %2$d indexable pages have title + description.', 'awe-seo' ), $covered_posts, $total_posts ),
			];

			$dupes = 0;
			foreach ( $title_counts as $cnt ) {
				if ( $cnt > 1 ) {
					$dupes += ( $cnt - 1 );
				}
			}
			$uniq_pts = max( 0, 10 - ( $dupes * 5 ) );
			$checks[] = [
				'label'  => __( 'Unique SEO Titles (No Duplicates)', 'awe-seo' ),
				'status' => 0 === $dupes ? 'pass' : 'fail',
				'points' => $uniq_pts,
				'max'    => 10,
				'detail' => 0 === $dupes ? __( 'Zero duplicate SEO titles detected.', 'awe-seo' ) : sprintf( __( '%d duplicate SEO title(s) detected.', 'awe-seo' ), $dupes ),
			];

			// 9. Image Alt Text Coverage (10 pts).
			$img_ids = get_posts(
				[
					'post_type'      => 'attachment',
					'post_mime_type' => 'image',
					'post_status'    => 'inherit',
					'posts_per_page' => 300,
					'fields'         => 'ids',
					'no_found_rows'  => true,
				]
			);

			$total_imgs = count( $img_ids );
			$alt_imgs   = 0;
			foreach ( $img_ids as $iid ) {
				if ( '' !== trim( (string) get_post_meta( $iid, '_wp_attachment_image_alt', true ) ) ) {
					$alt_imgs++;
				}
			}
			$alt_pts = $total_imgs > 0 ? (int) round( ( $alt_imgs / $total_imgs ) * 10 ) : 10;
			$checks[] = [
				'label'  => __( 'Media Library Alt Text Coverage', 'awe-seo' ),
				'status' => $alt_pts >= 9 ? 'pass' : ( $alt_pts >= 5 ? 'warn' : 'fail' ),
				'points' => $alt_pts,
				'max'    => 10,
				'detail' => sprintf( __( '%1$d / %2$d images have alt attributes.', 'awe-seo' ), $alt_imgs, $total_imgs ),
			];

			// 10. Sitemap & Hygiene Settings (5 pts).
			$hygiene_on = 0;
			foreach ( [ 'noindex_search', 'redirect_attachments', 'auto_image_alt' ] as $hk ) {
				if ( '1' === (string) $settings[ $hk ] ) {
					$hygiene_on++;
				}
			}
			$hyg_pts = ( 3 === $hygiene_on ) ? 5 : ( 2 === $hygiene_on ? 3 : ( 1 === $hygiene_on ? 1 : 0 ) );
			$checks[] = [
				'label'  => __( 'XML Sitemap & Archive Hygiene', 'awe-seo' ),
				'status' => 5 === $hyg_pts ? 'pass' : ( $hyg_pts >= 3 ? 'warn' : 'fail' ),
				'points' => $hyg_pts,
				'max'    => 5,
				'detail' => sprintf( __( '%d / 3 core hygiene protections active.', 'awe-seo' ), $hygiene_on ),
			];

			$score = 0;
			foreach ( $checks as $c ) {
				$score += (int) $c['points'];
			}
			$score = min( 100, max( 0, $score ) );
			$grade = $score >= 90 ? __( 'Excellent', 'awe-seo' ) : ( $score >= 70 ? __( 'Good', 'awe-seo' ) : __( 'Needs Attention', 'awe-seo' ) );

			return [
				'score'  => $score,
				'grade'  => $grade,
				'checks' => $checks,
			];
		}
	}
}

new AWE_SEO_AI_Assistant();
