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
			$post_types = get_post_types( [ 'public' => true ], 'names' );
			unset( $post_types['attachment'] );

			$post_ids = get_posts(
				[
					'post_type'      => array_values( $post_types ),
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
				]
			);
		}
	}
}

new AWE_SEO_AI_Assistant();
