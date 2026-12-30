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

		const MAX_JSON_BYTES    = 524288; // 512 KB cap.
		const MAX_ITEMS         = 300;
		const MAX_BATCH_HISTORY = 5;

		public function __construct() {
			add_action( 'wp_ajax_awe_seo_ai_scan', [ $this, 'ajax_scan' ] );
			add_action( 'wp_ajax_awe_seo_ai_apply', [ $this, 'ajax_apply' ] );
			add_action( 'wp_ajax_awe_seo_health_check', [ $this, 'ajax_health_check' ] );
			add_action( 'wp_ajax_awe_seo_rollback_batch', [ $this, 'ajax_rollback_batch' ] );
			add_action( 'wp_ajax_awe_seo_ai_preview_diff', [ $this, 'ajax_preview_diff' ] );
			add_action( 'wp_ajax_awe_seo_deep_audit', [ $this, 'ajax_deep_audit' ] );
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

			$total_images      = count( $image_ids );
			$missing_images    = 0;
			$decorative_images = 0;
			$audit_images      = [];
			$wc_var_map        = self::get_woocommerce_variation_image_map();

			foreach ( $image_ids as $img_id ) {
				$img_post = get_post( $img_id );
				if ( ! ( $img_post instanceof WP_Post ) ) {
					continue;
				}

				$is_decorative = ( '1' === (string) get_post_meta( $img_id, '_awe_seo_decorative', true ) );
				$cur_alt       = trim( (string) get_post_meta( $img_id, '_wp_attachment_image_alt', true ) );

				if ( $is_decorative ) {
					$decorative_images++;
				}

				$is_miss = ( ! $is_decorative && '' === $cur_alt );

				if ( $is_miss ) {
					$missing_images++;
				}

				if ( 'missing' === $scope && ( $is_decorative || ! $is_miss ) ) {
					continue;
				}

				$attached_file = (string) get_post_meta( $img_id, '_wp_attached_file', true );
				$filename      = '' !== $attached_file ? wp_basename( $attached_file ) : (string) $img_post->post_title;
				$parent_title  = $img_post->post_parent > 0 ? (string) get_the_title( $img_post->post_parent ) : '';

				$img_entry = [
					'id'          => (int) $img_id,
					'filename'    => $filename,
					'attached_to' => $parent_title,
					'current_alt' => $cur_alt,
					'decorative'  => $is_decorative,
				];

				if ( isset( $wc_var_map[ $img_id ] ) && '' !== $wc_var_map[ $img_id ] ) {
					$img_entry['variant_context'] = $wc_var_map[ $img_id ];
				}

				$audit_images[] = $img_entry;
			}

			$identity_name = '' !== trim( (string) $settings['schema_name'] )
				? trim( (string) $settings['schema_name'] )
				: trim( (string) get_bloginfo( 'name' ) );

			$audit = [
				'site'   => [
					'name'                     => trim( (string) get_bloginfo( 'name' ) ),
					'tagline'                  => trim( (string) get_bloginfo( 'description' ) ),
					'url'                      => home_url( '/' ),
					'identity_name'            => $identity_name,
					'current_home_title'       => trim( (string) $settings['home_title'] ),
					'current_home_description' => trim( (string) $settings['home_description'] ),
					'current_schema_type'      => (string) $settings['schema_type'],
					'current_schema_name'      => trim( (string) $settings['schema_name'] ),
					'current_social_profiles'  => trim( (string) $settings['social_profiles'] ),
					'detected_social_links'    => self::detect_site_social_links(),
					'fallback_logo_url'        => AWE_SEO::get_site_fallback_image_url(),
				],
				'posts'  => $audit_posts,
				'images' => $audit_images,
			];

			$prompt = self::build_prompt( $audit );

			wp_send_json_success(
				[
					'stats'  => [
						'total_posts'       => $total_posts,
						'missing_posts'     => $missing_posts,
						'queued_posts'      => count( $audit_posts ),
						'total_images'      => $total_images,
						'missing_images'    => $missing_images,
						'decorative_images' => $decorative_images,
						'queued_images'     => count( $audit_images ),
					],
					'audit'  => $audit,
					'prompt' => $prompt,
				]
			);
		}

		/**
		 * Scan published pages and layout templates for verified social profile URLs.
		 *
		 * @return array
		 */
		public static function detect_site_social_links() {
			$ids = get_posts(
				[
					'post_type'      => [ 'page', 'elementor_library' ],
					'post_status'    => 'publish',
					'posts_per_page' => 20,
					'fields'         => 'ids',
					'no_found_rows'  => true,
				]
			);

			if ( empty( $ids ) ) {
				return [];
			}

			$found   = [];
			$pattern = '#https?://(?:www\.)?(?:github\.com|linkedin\.com|x\.com|twitter\.com|facebook\.com|instagram\.com|youtube\.com)/[^\s"\'<>\\\\()\[\]{}]+#i';

			foreach ( $ids as $pid ) {
				$post = get_post( $pid );
				if ( ! ( $post instanceof WP_Post ) ) {
					continue;
				}

				$chunks = [ (string) $post->post_content ];
				$el_data = get_post_meta( $pid, '_elementor_data', true );
				if ( is_string( $el_data ) && '' !== $el_data ) {
					$chunks[] = $el_data;
				}

				foreach ( $chunks as $chunk ) {
					$unescaped = str_replace( '\/', '/', $chunk );
					if ( preg_match_all( $pattern, $unescaped, $matches ) ) {
						foreach ( $matches[0] as $raw_url ) {
							$raw_url = rtrim( $raw_url, '.,;:' );
							$clean   = AWE_SEO_Settings::sanitize_http_url( $raw_url );
							if ( '' !== $clean && ! in_array( $clean, $found, true ) ) {
								$found[] = $clean;
								if ( count( $found ) >= 8 ) {
									return $found;
								}
							}
						}
					}
				}
			}

			return $found;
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
				'Using ONLY the WordPress site audit JSON below, write high-CTR, non-duplicate SEO metadata for global site settings, every queued post/page/CPT, and descriptive, accurate alt text for every queued image.',
				'',
				'STRICT RULES:',
				'1. Return ONLY a valid JSON object (no markdown commentary outside the JSON).',
				'2. Match this exact schema:',
				'   {"site_settings":{"home_title":"...","home_description":"...","schema_type":"person","schema_name":"...","social_profiles":["https://..."]},"posts":[{"id":123,"seo_title":"...","seo_description":"..."}],"images":[{"id":456,"alt_text":"..."}]}',
				'3. For "site_settings":',
				'   - "home_title": 50-60 characters optimizing site name + core specialization.',
				'   - "home_description": 130-155 characters summarizing the site value proposition.',
				'   - "schema_type": "person" for personal portfolios or "organization" for companies/agencies.',
				'   - "schema_name": exact brand or person name from audit JSON.',
				'   - "social_profiles": array of ONLY verified URLs found in "site.detected_social_links" or "site.current_social_profiles". Never invent social links.',
				'4. For every item in "posts":',
				'   - Preserve the exact integer "id".',
				'   - "seo_title": 50-60 characters, unique across all pages (avoid keyword cannibalization), clear primary keyword + value proposition.',
				'   - "seo_description": 130-155 characters, natural compelling snippet tailored to that page context and URL.',
				'5. For every item in "images":',
				'   - Preserve the exact integer "id".',
				'   - "alt_text": 5-14 words describing the image clearly using its filename and "attached_to" post context. Do NOT start with "Image of" or "Picture of".',
				'   - If "variant_context" is provided on a WooCommerce image, describe the actual product variant (color, size, material) instead of a generic filename.',
				'   - For purely decorative images (spacers, dividers, ornamental icons without informational content), return {"id":456,"alt_text":"","decorative":true} so AWE SEO intentionally keeps alt="".',
				'6. Never invent facts, prices, or claims not supported by the audit JSON.',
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

			$clean_settings = [];
			$clean_posts    = [];
			$clean_images   = [];

			if ( ! empty( $decoded['site_settings'] ) && is_array( $decoded['site_settings'] ) ) {
				$ss = $decoded['site_settings'];

				if ( isset( $ss['home_title'] ) && '' !== trim( (string) $ss['home_title'] ) ) {
					$ht = self::cap_length( sanitize_text_field( (string) $ss['home_title'] ), 100 );
					if ( '' !== $ht ) {
						$clean_settings['home_title'] = $ht;
					}
				}

				if ( isset( $ss['home_description'] ) && '' !== trim( (string) $ss['home_description'] ) ) {
					$hd = self::cap_length( sanitize_textarea_field( (string) $ss['home_description'] ), 220 );
					if ( '' !== $hd ) {
						$clean_settings['home_description'] = $hd;
					}
				}

				if ( isset( $ss['schema_type'] ) ) {
					$st = sanitize_key( (string) $ss['schema_type'] );
					if ( in_array( $st, [ 'organization', 'person' ], true ) ) {
						$clean_settings['schema_type'] = $st;
					}
				}

				if ( isset( $ss['schema_name'] ) && '' !== trim( (string) $ss['schema_name'] ) ) {
					$sn = self::cap_length( sanitize_text_field( (string) $ss['schema_name'] ), 100 );
					if ( '' !== $sn ) {
						$clean_settings['schema_name'] = $sn;
					}
				}

				if ( isset( $ss['social_profiles'] ) ) {
					$raw_list = is_array( $ss['social_profiles'] )
						? $ss['social_profiles']
						: preg_split( '/\r\n|\r|\n/', (string) $ss['social_profiles'] );
					$valid_social = [];
					if ( is_array( $raw_list ) ) {
						foreach ( $raw_list as $raw_u ) {
							$u = AWE_SEO_Settings::sanitize_http_url( (string) $raw_u );
							if ( '' !== $u && ! in_array( $u, $valid_social, true ) ) {
								$valid_social[] = $u;
							}
						}
					}
					if ( ! empty( $valid_social ) ) {
						$clean_settings['social_profiles'] = implode( "\n", $valid_social );
					}
				}
			}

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

					$decorative = ! empty( $row['decorative'] );
					if ( $decorative ) {
						$clean_images[] = [
							'id'         => $id,
							'alt_text'   => '',
							'decorative' => true,
						];
						continue;
					}

					$alt = isset( $row['alt_text'] ) ? sanitize_text_field( (string) $row['alt_text'] ) : '';
					$alt = self::cap_length( $alt, 180 );

					if ( '' === $alt ) {
						continue;
					}

					$clean_images[] = [
						'id'         => $id,
						'alt_text'   => $alt,
						'decorative' => false,
					];
				}
			}

			if ( empty( $clean_settings ) && empty( $clean_posts ) && empty( $clean_images ) ) {
				return new WP_Error( 'no_valid_items', __( 'No valid "site_settings", "posts", or "images" entries were found in the JSON.', 'awe-seo' ) );
			}

			return [
				'site_settings' => $clean_settings,
				'posts'         => $clean_posts,
				'images'        => $clean_images,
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
		 * Resolve the batch history option name safely.
		 *
		 * @return string
		 */
		private static function get_history_option_name() {
			return defined( 'AWE_SEO_BATCH_HISTORY_OPTION' ) ? AWE_SEO_BATCH_HISTORY_OPTION : 'awe_seo_batch_history';
		}

		/**
		 * Return lightweight batch history summaries without exposing full previous snapshots.
		 *
		 * @return array
		 */
		public static function get_batch_history_summaries() {
			$history = get_option( self::get_history_option_name(), [] );
			if ( ! is_array( $history ) ) {
				return [];
			}

			$summaries = [];
			foreach ( $history as $entry ) {
				if ( ! is_array( $entry ) || empty( $entry['id'] ) ) {
					continue;
				}
				$sum         = isset( $entry['summary'] ) && is_array( $entry['summary'] ) ? $entry['summary'] : [];
				$summaries[] = [
					'id'             => (string) $entry['id'],
					'created_at'     => isset( $entry['created_at'] ) ? (string) $entry['created_at'] : '',
					'rolled_back'    => ! empty( $entry['rolled_back'] ),
					'rolled_back_at' => isset( $entry['rolled_back_at'] ) ? (string) $entry['rolled_back_at'] : '',
					'summary'        => [
						'settings'   => isset( $sum['settings'] ) ? absint( $sum['settings'] ) : 0,
						'posts'      => isset( $sum['posts'] ) ? absint( $sum['posts'] ) : 0,
						'images'     => isset( $sum['images'] ) ? absint( $sum['images'] ) : 0,
						'decorative' => isset( $sum['decorative'] ) ? absint( $sum['decorative'] ) : 0,
					],
				];
			}

			return $summaries;
		}

		/**
		 * Apply a sanitized AI batch payload while recording a non-autoloaded rollback snapshot.
		 *
		 * @param array $parsed Sanitized payload from parse_ai_json().
		 * @return array
		 */
		public static function apply_batch( $parsed ) {
			$updated_settings   = 0;
			$updated_posts      = 0;
			$updated_images     = 0;
			$updated_decorative = 0;
			$skipped            = 0;

			$previous = [
				'site_settings' => null,
				'posts'         => [],
				'images'        => [],
			];

			if ( ! empty( $parsed['site_settings'] ) ) {
				$current                   = AWE_SEO::get_settings();
				$previous['site_settings'] = $current;
				$merged                    = $current;
				foreach ( $parsed['site_settings'] as $sk => $sv ) {
					if ( '' !== $sv ) {
						$merged[ $sk ] = $sv;
						$updated_settings++;
					}
				}

				$fallback_logo = AWE_SEO::get_site_fallback_image_url();
				if ( '' !== $fallback_logo ) {
					if ( '' === trim( (string) $merged['default_og_image'] ) ) {
						$merged['default_og_image'] = $fallback_logo;
						$updated_settings++;
					}
					if ( '' === trim( (string) $merged['schema_logo'] ) ) {
						$merged['schema_logo'] = $fallback_logo;
						$updated_settings++;
					}
				}

				update_option( AWE_SEO_OPTION, $merged );
				AWE_SEO::flush_cache();
			}

			foreach ( $parsed['posts'] as $item ) {
				$post = get_post( $item['id'] );
				if ( ! ( $post instanceof WP_Post ) || 'attachment' === $post->post_type || ! current_user_can( 'edit_post', $item['id'] ) ) {
					$skipped++;
					continue;
				}

				$previous['posts'][] = [
					'id'        => (int) $item['id'],
					'had_title' => metadata_exists( 'post', $item['id'], '_awe_seo_title' ),
					'title'     => (string) get_post_meta( $item['id'], '_awe_seo_title', true ),
					'had_desc'  => metadata_exists( 'post', $item['id'], '_awe_seo_description' ),
					'desc'      => (string) get_post_meta( $item['id'], '_awe_seo_description', true ),
				];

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

				$previous['images'][] = [
					'id'             => (int) $item['id'],
					'had_alt'        => metadata_exists( 'post', $item['id'], '_wp_attachment_image_alt' ),
					'alt'            => (string) get_post_meta( $item['id'], '_wp_attachment_image_alt', true ),
					'had_decorative' => metadata_exists( 'post', $item['id'], '_awe_seo_decorative' ),
					'decorative'     => (string) get_post_meta( $item['id'], '_awe_seo_decorative', true ),
				];

				if ( ! empty( $item['decorative'] ) ) {
					update_post_meta( $item['id'], '_awe_seo_decorative', '1' );
					update_post_meta( $item['id'], '_wp_attachment_image_alt', '' );
					$updated_decorative++;
				} else {
					delete_post_meta( $item['id'], '_awe_seo_decorative' );
					update_post_meta( $item['id'], '_wp_attachment_image_alt', $item['alt_text'] );
					$updated_images++;
				}
			}

			$batch_id = '';
			if ( $updated_settings + $updated_posts + $updated_images + $updated_decorative > 0 ) {
				$rand_num = wp_rand( 1000, 9999 );
				$batch_id = strtolower( 'batch_' . gmdate( 'Ymd_His' ) . '_' . $rand_num );

				$snapshot = [
					'id'             => $batch_id,
					'created_at'     => gmdate( 'Y-m-d H:i:s' ) . ' UTC',
					'rolled_back'    => false,
					'rolled_back_at' => '',
					'summary'        => [
						'settings'   => $updated_settings,
						'posts'      => $updated_posts,
						'images'     => $updated_images,
						'decorative' => $updated_decorative,
					],
					'previous'       => $previous,
				];

				$opt_name = self::get_history_option_name();
				$history  = get_option( $opt_name, [] );
				if ( ! is_array( $history ) ) {
					$history = [];
				}
				array_unshift( $history, $snapshot );
				$history = array_slice( $history, 0, self::MAX_BATCH_HISTORY );
				update_option( $opt_name, $history, 'no' );
			}

			return [
				'batch_id'           => $batch_id,
				'updated_settings'   => $updated_settings,
				'updated_posts'      => $updated_posts,
				'updated_images'     => $updated_images,
				'updated_decorative' => $updated_decorative,
				'skipped'            => $skipped,
				'health'             => self::compute_health_score(),
				'batch_history'      => self::get_batch_history_summaries(),
			];
		}

		/**
		 * Restore SEO settings, post meta, and image alt/decorative flags from a saved batch snapshot.
		 *
		 * @param string $batch_id Saved batch identifier.
		 * @return array|WP_Error
		 */
		public static function rollback_batch( $batch_id ) {
			$batch_id = sanitize_key( (string) $batch_id );
			if ( '' === $batch_id ) {
				return new WP_Error( 'invalid_batch_id', __( 'Invalid batch ID.', 'awe-seo' ) );
			}

			$opt_name = self::get_history_option_name();
			$history  = get_option( $opt_name, [] );
			if ( ! is_array( $history ) ) {
				return new WP_Error( 'batch_not_found', __( 'Batch snapshot not found.', 'awe-seo' ) );
			}

			$found_idx = null;
			foreach ( $history as $idx => $entry ) {
				if ( is_array( $entry ) && isset( $entry['id'] ) && sanitize_key( (string) $entry['id'] ) === $batch_id ) {
					$found_idx = $idx;
					break;
				}
			}

			if ( null === $found_idx ) {
				return new WP_Error( 'batch_not_found', __( 'Batch snapshot not found.', 'awe-seo' ) );
			}

			if ( ! empty( $history[ $found_idx ]['rolled_back'] ) ) {
				return new WP_Error( 'already_rolled_back', __( 'This batch has already been rolled back.', 'awe-seo' ) );
			}

			$prev              = isset( $history[ $found_idx ]['previous'] ) && is_array( $history[ $found_idx ]['previous'] ) ? $history[ $found_idx ]['previous'] : [];
			$restored_settings = 0;
			$restored_posts    = 0;
			$restored_images   = 0;
			$skipped           = 0;

			if ( isset( $prev['site_settings'] ) && is_array( $prev['site_settings'] ) ) {
				update_option( AWE_SEO_OPTION, $prev['site_settings'] );
				AWE_SEO::flush_cache();
				$restored_settings = 1;
			}

			if ( ! empty( $prev['posts'] ) && is_array( $prev['posts'] ) ) {
				foreach ( $prev['posts'] as $p ) {
					$pid = isset( $p['id'] ) ? absint( $p['id'] ) : 0;
					if ( $pid <= 0 || ! current_user_can( 'edit_post', $pid ) ) {
						$skipped++;
						continue;
					}

					if ( ! empty( $p['had_title'] ) ) {
						update_post_meta( $pid, '_awe_seo_title', (string) ( $p['title'] ?? '' ) );
					} else {
						delete_post_meta( $pid, '_awe_seo_title' );
					}

					if ( ! empty( $p['had_desc'] ) ) {
						update_post_meta( $pid, '_awe_seo_description', (string) ( $p['desc'] ?? '' ) );
					} else {
						delete_post_meta( $pid, '_awe_seo_description' );
					}

					$restored_posts++;
				}
			}

			if ( ! empty( $prev['images'] ) && is_array( $prev['images'] ) ) {
				foreach ( $prev['images'] as $img ) {
					$iid = isset( $img['id'] ) ? absint( $img['id'] ) : 0;
					if ( $iid <= 0 || ! current_user_can( 'edit_post', $iid ) ) {
						$skipped++;
						continue;
					}

					if ( ! empty( $img['had_alt'] ) ) {
						update_post_meta( $iid, '_wp_attachment_image_alt', (string) ( $img['alt'] ?? '' ) );
					} else {
						delete_post_meta( $iid, '_wp_attachment_image_alt' );
					}

					if ( ! empty( $img['had_decorative'] ) ) {
						update_post_meta( $iid, '_awe_seo_decorative', (string) ( $img['decorative'] ?? '' ) );
					} else {
						delete_post_meta( $iid, '_awe_seo_decorative' );
					}

					$restored_images++;
				}
			}

			$history[ $found_idx ]['rolled_back']    = true;
			$history[ $found_idx ]['rolled_back_at'] = gmdate( 'Y-m-d H:i:s' ) . ' UTC';
			update_option( $opt_name, $history, 'no' );

			return [
				'batch_id'          => $batch_id,
				'restored_settings' => $restored_settings,
				'restored_posts'    => $restored_posts,
				'restored_images'   => $restored_images,
				'skipped'           => $skipped,
				'health'            => self::compute_health_score(),
				'batch_history'     => self::get_batch_history_summaries(),
			];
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

			wp_send_json_success( self::apply_batch( $parsed ) );
		}

		/**
		 * AJAX endpoint to roll back a saved AI Auto-SEO batch snapshot.
		 *
		 * @return void
		 */
		public function ajax_rollback_batch() {
			check_ajax_referer( 'awe_seo_ai_nonce', 'nonce' );

			if ( ! current_user_can( 'manage_options' ) ) {
				wp_send_json_error( [ 'message' => esc_html__( 'Unauthorized access.', 'awe-seo' ) ], 403 );
			}

			$batch_id = isset( $_POST['batch_id'] ) ? sanitize_key( wp_unslash( (string) $_POST['batch_id'] ) ) : '';
			$result   = self::rollback_batch( $batch_id );

			if ( is_wp_error( $result ) ) {
				$code   = $result->get_error_code();
				$status = ( 'batch_not_found' === $code ) ? 404 : 400;
				wp_send_json_error( [ 'message' => esc_html( $result->get_error_message() ) ], $status );
			}

			wp_send_json_success( $result );
		}

		/**
		 * Map WooCommerce variation thumbnail IDs to compact parent title + variant attribute text.
		 *
		 * @param int $limit Max variations to scan.
		 * @return array
		 */
		public static function get_woocommerce_variation_image_map( $limit = 300 ) {
			if ( ! class_exists( 'WooCommerce' ) && ! ( function_exists( 'post_type_exists' ) && post_type_exists( 'product_variation' ) ) ) {
				return [];
			}

			$var_ids = get_posts(
				[
					'post_type'      => 'product_variation',
					'post_status'    => 'publish',
					'posts_per_page' => absint( $limit ),
					'fields'         => 'ids',
					'no_found_rows'  => true,
				]
			);

			if ( empty( $var_ids ) || ! is_array( $var_ids ) ) {
				return [];
			}

			$map = [];
			foreach ( $var_ids as $vid ) {
				$vid      = absint( $vid );
				$thumb_id = absint( get_post_meta( $vid, '_thumbnail_id', true ) );
				if ( $thumb_id <= 0 || isset( $map[ $thumb_id ] ) ) {
					continue;
				}

				$var_post     = get_post( $vid );
				$parent_id    = ( $var_post instanceof WP_Post ) ? absint( $var_post->post_parent ) : 0;
				$parent_title = $parent_id > 0 ? trim( (string) get_the_title( $parent_id ) ) : '';
				$all_meta     = get_post_meta( $vid );
				$attrs        = [];

				if ( is_array( $all_meta ) ) {
					foreach ( $all_meta as $mk => $mv ) {
						if ( 0 !== strpos( (string) $mk, 'attribute_' ) ) {
							continue;
						}
						$val = is_array( $mv ) ? (string) reset( $mv ) : (string) $mv;
						$val = trim( str_replace( [ '-', '_' ], ' ', $val ) );
						if ( '' === $val ) {
							continue;
						}
						$label   = preg_replace( '/^attribute_(?:pa_)?/i', '', (string) $mk );
						$label   = ucwords( str_replace( [ '-', '_' ], ' ', (string) $label ) );
						$attrs[] = $label . ': ' . ucwords( $val );
						if ( count( $attrs ) >= 4 ) {
							break;
						}
					}
				}

				if ( empty( $attrs ) && '' === $parent_title ) {
					continue;
				}

				$summary = '' !== $parent_title ? $parent_title : '';
				if ( ! empty( $attrs ) ) {
					$summary = '' !== $summary ? $summary . ' (' . implode( ', ', $attrs ) . ')' : implode( ', ', $attrs );
				}

				$map[ $thumb_id ] = self::cap_length( $summary, 140 );
			}

			return $map;
		}

		/**
		 * Detect duplicate _awe_seo_title values efficiently across up to 2,000+ published posts/products.
		 *
		 * @param array $post_types Indexable post type slugs.
		 * @param int   $limit      Max rows to inspect.
		 * @return array
		 */
		public static function find_duplicate_titles( $post_types, $limit = 2000 ) {
			$post_types = array_values( array_filter( array_map( 'sanitize_key', (array) $post_types ) ) );
			$limit      = max( 1, absint( $limit ) );

			if ( empty( $post_types ) ) {
				return [
					'scanned_titled'  => 0,
					'duplicate_count' => 0,
					'groups'          => [],
				];
			}

			$rows = [];
			global $wpdb;

			if ( is_object( $wpdb ) && method_exists( $wpdb, 'prepare' ) && method_exists( $wpdb, 'get_results' ) && ! empty( $wpdb->postmeta ) && ! empty( $wpdb->posts ) ) {
				$placeholders = implode( ',', array_fill( 0, count( $post_types ), '%s' ) );
				$args         = array_merge( $post_types, [ $limit ] );
				$db_rows      = $wpdb->get_results(
					$wpdb->prepare(
						"SELECT pm.post_id, pm.meta_value FROM {$wpdb->postmeta} pm INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id WHERE p.post_status = 'publish' AND p.post_type IN ({$placeholders}) AND pm.meta_key = '_awe_seo_title' AND pm.meta_value != '' ORDER BY pm.post_id DESC LIMIT %d",
						...$args
					),
					ARRAY_A
				);
				if ( is_array( $db_rows ) ) {
					$rows = $db_rows;
				}
			} else {
				$ids = get_posts(
					[
						'post_type'      => $post_types,
						'post_status'    => 'publish',
						'posts_per_page' => $limit,
						'fields'         => 'ids',
						'no_found_rows'  => true,
					]
				);
				if ( is_array( $ids ) ) {
					foreach ( $ids as $pid ) {
						$val = trim( (string) get_post_meta( $pid, '_awe_seo_title', true ) );
						if ( '' !== $val ) {
							$rows[] = [
								'post_id'    => (int) $pid,
								'meta_value' => $val,
							];
						}
					}
				}
			}

			$buckets        = [];
			$labels         = [];
			$scanned_titled = 0;

			foreach ( $rows as $row ) {
				$pid = isset( $row['post_id'] ) ? absint( $row['post_id'] ) : 0;
				$val = isset( $row['meta_value'] ) ? trim( (string) $row['meta_value'] ) : '';
				if ( $pid <= 0 || '' === $val ) {
					continue;
				}
				$scanned_titled++;
				$norm = function_exists( 'mb_strtolower' ) ? mb_strtolower( $val, 'UTF-8' ) : strtolower( $val );
				if ( ! isset( $buckets[ $norm ] ) ) {
					$buckets[ $norm ] = [];
					$labels[ $norm ]  = $val;
				}
				$buckets[ $norm ][] = $pid;
			}

			$duplicate_count = 0;
			$groups          = [];

			foreach ( $buckets as $norm => $pids ) {
				$cnt = count( $pids );
				if ( $cnt > 1 ) {
					$duplicate_count += ( $cnt - 1 );
					if ( count( $groups ) < 30 ) {
						$groups[] = [
							'title'    => $labels[ $norm ],
							'count'    => $cnt,
							'post_ids' => array_slice( $pids, 0, 12 ),
						];
					}
				}
			}

			return [
				'scanned_titled'  => $scanned_titled,
				'duplicate_count' => $duplicate_count,
				'groups'          => $groups,
			];
		}

		/**
		 * Build Before vs After diff map for previewing AI JSON changes against AWE SEO / Yoast / Rank Math / AIOSEO.
		 *
		 * @param array $parsed Sanitized payload from parse_ai_json().
		 * @return array
		 */
		public static function build_preview_diff( $parsed ) {
			$settings_diff = [];
			if ( ! empty( $parsed['site_settings'] ) && is_array( $parsed['site_settings'] ) ) {
				$current = AWE_SEO::get_settings();
				foreach ( array_keys( $parsed['site_settings'] ) as $sk ) {
					$settings_diff[ $sk ] = isset( $current[ $sk ] ) ? (string) $current[ $sk ] : '';
				}
			}

			$posts_diff = [];
			if ( ! empty( $parsed['posts'] ) && is_array( $parsed['posts'] ) ) {
				foreach ( $parsed['posts'] as $item ) {
					$pid  = isset( $item['id'] ) ? absint( $item['id'] ) : 0;
					$post = $pid > 0 ? get_post( $pid ) : null;
					if ( ! ( $post instanceof WP_Post ) || 'attachment' === $post->post_type || ! current_user_can( 'edit_post', $pid ) ) {
						continue;
					}

					$source    = 'None';
					$cur_title = '';
					$cur_desc  = '';

					$awe_t = trim( (string) get_post_meta( $pid, '_awe_seo_title', true ) );
					$awe_d = trim( (string) get_post_meta( $pid, '_awe_seo_description', true ) );

					if ( '' !== $awe_t || '' !== $awe_d ) {
						$source    = 'AWE SEO';
						$cur_title = $awe_t;
						$cur_desc  = $awe_d;
					} else {
						$sources = [
							[
								'label' => 'Yoast SEO',
								't'     => [ '_yoast_wpseo_title' ],
								'd'     => [ '_yoast_wpseo_metadesc' ],
							],
							[
								'label' => 'Rank Math',
								't'     => [ 'rank_math_title' ],
								'd'     => [ 'rank_math_description' ],
							],
							[
								'label' => 'AIOSEO',
								't'     => [ '_aioseo_title', '_aioseop_title' ],
								'd'     => [ '_aioseo_description', '_aioseop_description' ],
							],
						];

						foreach ( $sources as $src ) {
							$found_t = '';
							$found_d = '';
							foreach ( $src['t'] as $tk ) {
								$val = trim( (string) get_post_meta( $pid, $tk, true ) );
								if ( '' !== $val ) {
									$found_t = $val;
									break;
								}
							}
							foreach ( $src['d'] as $dk ) {
								$val = trim( (string) get_post_meta( $pid, $dk, true ) );
								if ( '' !== $val ) {
									$found_d = $val;
									break;
								}
							}

							if ( '' !== $found_t || '' !== $found_d ) {
								$source    = $src['label'];
								$cur_title = ( class_exists( 'AWE_SEO_Importer' ) && '' !== $found_t )
									? AWE_SEO_Importer::resolve_template_vars( $found_t, $post )
									: $found_t;
								$cur_desc  = ( class_exists( 'AWE_SEO_Importer' ) && '' !== $found_d )
									? AWE_SEO_Importer::resolve_template_vars( $found_d, $post )
									: $found_d;
								break;
							}
						}
					}

					$posts_diff[ (string) $pid ] = [
						'post_title'    => (string) $post->post_title,
						'source'        => $source,
						'current_title' => $cur_title,
						'current_desc'  => $cur_desc,
					];
				}
			}

			$images_diff = [];
			if ( ! empty( $parsed['images'] ) && is_array( $parsed['images'] ) ) {
				foreach ( $parsed['images'] as $item ) {
					$iid = isset( $item['id'] ) ? absint( $item['id'] ) : 0;
					if ( $iid <= 0 || ! wp_attachment_is_image( $iid ) || ! current_user_can( 'edit_post', $iid ) ) {
						continue;
					}
					$attached_file = (string) get_post_meta( $iid, '_wp_attached_file', true );
					$img_post      = get_post( $iid );
					$filename      = '' !== $attached_file ? wp_basename( $attached_file ) : ( $img_post instanceof WP_Post ? (string) $img_post->post_title : '' );

					$images_diff[ (string) $iid ] = [
						'filename'           => $filename,
						'current_alt'        => trim( (string) get_post_meta( $iid, '_wp_attachment_image_alt', true ) ),
						'current_decorative' => ( '1' === (string) get_post_meta( $iid, '_awe_seo_decorative', true ) ),
					];
				}
			}

			return [
				'site_settings' => $settings_diff,
				'posts'         => $posts_diff,
				'images'        => $images_diff,
			];
		}

		/**
		 * AJAX endpoint to fetch current Before values for Live Changes Preview diffing.
		 *
		 * @return void
		 */
		public function ajax_preview_diff() {
			check_ajax_referer( 'awe_seo_ai_nonce', 'nonce' );

			if ( ! current_user_can( 'manage_options' ) ) {
				wp_send_json_error( [ 'message' => esc_html__( 'Unauthorized access.', 'awe-seo' ) ], 403 );
			}

			$raw    = isset( $_POST['payload'] ) ? wp_unslash( (string) $_POST['payload'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			$parsed = self::parse_ai_json( $raw );

			if ( is_wp_error( $parsed ) ) {
				wp_send_json_error( [ 'message' => esc_html( $parsed->get_error_message() ) ], 400 );
			}

			wp_send_json_success( self::build_preview_diff( $parsed ) );
		}

		/**
		 * Normalize an internal URL or relative path into a comparable lowercase slug path.
		 *
		 * @param string $url       Raw href or Elementor URL.
		 * @param string $home_host Lowercase site host.
		 * @return string Empty string for external/empty/non-HTTP links.
		 */
		private static function normalize_internal_path( $url, $home_host ) {
			$url = trim( html_entity_decode( (string) $url, ENT_QUOTES, 'UTF-8' ) );
			if ( '' === $url || 0 === strpos( $url, '#' ) || 0 === stripos( $url, 'mailto:' ) || 0 === stripos( $url, 'tel:' ) || 0 === stripos( $url, 'javascript:' ) ) {
				return '';
			}

			$parsed = wp_parse_url( $url );
			if ( ! is_array( $parsed ) ) {
				return '';
			}

			if ( ! empty( $parsed['host'] ) ) {
				$url_host = strtolower( (string) $parsed['host'] );
				if ( '' !== $home_host && $url_host !== $home_host ) {
					return '';
				}
			}

			$path = isset( $parsed['path'] ) ? (string) $parsed['path'] : '';
			return trim( strtolower( $path ), '/' );
		}

		/**
		 * Extract internal link paths from HTML content and Elementor JSON data.
		 *
		 * @param string $chunk     Raw content or JSON string.
		 * @param string $home_host Lowercase site host.
		 * @param string $self_path Current post path to exclude self-links.
		 * @return array
		 */
		private static function extract_internal_paths_from_chunk( $chunk, $home_host, $self_path = '' ) {
			$chunk = (string) $chunk;
			if ( '' === $chunk ) {
				return [];
			}

			$unescaped = str_replace( '\/', '/', $chunk );
			$paths     = [];

			if ( preg_match_all( '/href\s*=\s*["\']([^"\']+)["\']/i', $unescaped, $m1 ) ) {
				foreach ( $m1[1] as $raw ) {
					$p = self::normalize_internal_path( $raw, $home_host );
					if ( '' !== $p && $p !== $self_path ) {
						$paths[ $p ] = true;
					}
				}
			}

			if ( preg_match_all( '/"url"\s*:\s*"([^"]+)"/i', $unescaped, $m2 ) ) {
				foreach ( $m2[1] as $raw ) {
					$p = self::normalize_internal_path( $raw, $home_host );
					if ( '' !== $p && $p !== $self_path ) {
						$paths[ $p ] = true;
					}
				}
			}

			return array_keys( $paths );
		}

		/**
		 * Find potential orphan pages (0 incoming internal links across content, Elementor templates, and menus).
		 *
		 * @param int $limit Max published posts to inspect.
		 * @return array
		 */
		public static function find_orphan_pages( $limit = 250 ) {
			$limit      = max( 1, absint( $limit ) );
			$post_types = AWE_SEO::get_indexable_post_types();
			if ( empty( $post_types ) ) {
				return [
					'scanned_posts' => 0,
					'capped'        => false,
					'orphan_count'  => 0,
					'orphans'       => [],
					'note'          => __( 'Checked post content, Elementor templates, and navigation menus. Verify dynamic listings or theme widgets before editing.', 'awe-seo' ),
				];
			}

			$raw_ids = get_posts(
				[
					'post_type'      => $post_types,
					'post_status'    => 'publish',
					'posts_per_page' => $limit + 1,
					'orderby'        => 'date',
					'order'          => 'DESC',
					'fields'         => 'ids',
					'no_found_rows'  => true,
				]
			);

			$raw_ids  = is_array( $raw_ids ) ? $raw_ids : [];
			$capped   = count( $raw_ids ) > $limit;
			$post_ids = array_slice( $raw_ids, 0, $limit );

			$home_host = strtolower( (string) wp_parse_url( home_url( '/' ), PHP_URL_HOST ) );
			$front_id  = ( 'page' === get_option( 'show_on_front' ) ) ? absint( get_option( 'page_on_front' ) ) : 0;
			$blog_id   = absint( get_option( 'page_for_posts', 0 ) );

			$candidates   = [];
			$linked_paths = [];
			$linked_ids   = [];

			foreach ( $post_ids as $pid ) {
				$pid  = absint( $pid );
				$post = get_post( $pid );
				if ( ! ( $post instanceof WP_Post ) ) {
					continue;
				}

				$url       = (string) get_permalink( $pid );
				$self_path = self::normalize_internal_path( $url, $home_host );

				// Collect outbound internal links from post content and Elementor JSON.
				$chunks = [ (string) $post->post_content ];
				$el     = get_post_meta( $pid, '_elementor_data', true );
				if ( is_string( $el ) && '' !== $el ) {
					$chunks[] = $el;
				}
				foreach ( $chunks as $ch ) {
					foreach ( self::extract_internal_paths_from_chunk( $ch, $home_host, $self_path ) as $lp ) {
						$linked_paths[ $lp ] = true;
					}
				}

				// Exclude homepage, blog archive, and noindex utility pages from orphan candidates.
				if ( $pid === $front_id || $pid === $blog_id || '1' === (string) get_post_meta( $pid, '_awe_seo_noindex', true ) ) {
					continue;
				}

				$candidates[ $pid ] = [
					'id'       => $pid,
					'title'    => (string) $post->post_title,
					'type'     => (string) $post->post_type,
					'url'      => $url,
					'path'     => $self_path,
					'edit_url' => function_exists( 'get_edit_post_link' ) ? (string) get_edit_post_link( $pid, 'raw' ) : '',
				];
			}

			// Include links from Elementor header/footer/global templates to prevent false positives.
			$tpl_ids = get_posts(
				[
					'post_type'      => 'elementor_library',
					'post_status'    => 'publish',
					'posts_per_page' => 50,
					'fields'         => 'ids',
					'no_found_rows'  => true,
				]
			);
			if ( is_array( $tpl_ids ) ) {
				foreach ( $tpl_ids as $tid ) {
					$tpl = get_post( absint( $tid ) );
					if ( ! ( $tpl instanceof WP_Post ) ) {
						continue;
					}
					$tpl_chunks = [ (string) $tpl->post_content ];
					$tpl_el     = get_post_meta( absint( $tid ), '_elementor_data', true );
					if ( is_string( $tpl_el ) && '' !== $tpl_el ) {
						$tpl_chunks[] = $tpl_el;
					}
					foreach ( $tpl_chunks as $ch ) {
						foreach ( self::extract_internal_paths_from_chunk( $ch, $home_host, '' ) as $lp ) {
							$linked_paths[ $lp ] = true;
						}
					}
				}
			}

			// Include WordPress navigation menus to prevent false positives.
			if ( function_exists( 'wp_get_nav_menus' ) && function_exists( 'wp_get_nav_menu_items' ) ) {
				$menus = wp_get_nav_menus();
				if ( is_array( $menus ) ) {
					foreach ( $menus as $menu ) {
						$items = wp_get_nav_menu_items( $menu );
						if ( ! is_array( $items ) ) {
							continue;
						}
						foreach ( $items as $m_item ) {
							if ( ! empty( $m_item->object_id ) && 'custom' !== ( $m_item->type ?? '' ) ) {
								$linked_ids[ absint( $m_item->object_id ) ] = true;
							}
							if ( ! empty( $m_item->url ) ) {
								$mp = self::normalize_internal_path( (string) $m_item->url, $home_host );
								if ( '' !== $mp ) {
									$linked_paths[ $mp ] = true;
								}
							}
						}
					}
				}
			}

			$orphans = [];
			foreach ( $candidates as $pid => $cand ) {
				if ( isset( $linked_ids[ $pid ] ) ) {
					continue;
				}
				if ( '' !== $cand['path'] && isset( $linked_paths[ $cand['path'] ] ) ) {
					continue;
				}
				$orphans[] = [
					'id'       => $cand['id'],
					'title'    => $cand['title'],
					'type'     => $cand['type'],
					'url'      => $cand['url'],
					'edit_url' => $cand['edit_url'],
				];
			}

			return [
				'scanned_posts' => count( $post_ids ),
				'capped'        => $capped,
				'orphan_count'  => count( $orphans ),
				'orphans'       => array_slice( $orphans, 0, 50 ),
				'note'          => __( 'Checked post content, Elementor templates, and navigation menus. Verify dynamic listings or theme widgets before editing.', 'awe-seo' ),
			];
		}

		/**
		 * Normalize a title/category label strictly for exact overlap detection (strips brand suffix).
		 *
		 * @param string $text Input title.
		 * @return string
		 */
		private static function normalize_overlap_key( $text ) {
			$text = trim( html_entity_decode( wp_strip_all_tags( (string) $text ), ENT_QUOTES, 'UTF-8' ) );
			if ( '' === $text ) {
				return '';
			}
			// Strip trailing brand separator segment (e.g. " | Brand", " - Brand").
			$parts = preg_split( '/\s*(?:\||—|–|\s-\s)\s*/u', $text );
			if ( is_array( $parts ) && ! empty( $parts[0] ) ) {
				$text = $parts[0];
			}
			$text = function_exists( 'mb_strtolower' ) ? mb_strtolower( $text, 'UTF-8' ) : strtolower( $text );
			$text = preg_replace( '/[^\p{L}\p{N}]+/u', ' ', $text );
			return trim( preg_replace( '/\s+/u', ' ', (string) $text ) );
		}

		/**
		 * Flag exact normalized WooCommerce product_cat vs product title overlaps (informational only).
		 *
		 * @param int $limit Max published products to check.
		 * @return array
		 */
		public static function find_wc_category_product_overlaps( $limit = 500 ) {
			if ( ! function_exists( 'taxonomy_exists' ) || ! taxonomy_exists( 'product_cat' ) || ! function_exists( 'post_type_exists' ) || ! post_type_exists( 'product' ) ) {
				return [
					'active'        => false,
					'overlap_count' => 0,
					'overlaps'      => [],
				];
			}

			$terms = function_exists( 'get_terms' ) ? get_terms(
				[
					'taxonomy'   => 'product_cat',
					'hide_empty' => true,
					'number'     => 200,
				]
			) : [];

			if ( is_wp_error( $terms ) || ! is_array( $terms ) || empty( $terms ) ) {
				return [
					'active'        => true,
					'overlap_count' => 0,
					'overlaps'      => [],
				];
			}

			$cat_map = [];
			foreach ( $terms as $term ) {
				if ( ! is_object( $term ) || empty( $term->name ) ) {
					continue;
				}
				$norm = self::normalize_overlap_key( (string) $term->name );
				if ( '' !== $norm && ! isset( $cat_map[ $norm ] ) ) {
					$cat_map[ $norm ] = [
						'id'   => isset( $term->term_id ) ? absint( $term->term_id ) : 0,
						'name' => (string) $term->name,
					];
				}
			}

			if ( empty( $cat_map ) ) {
				return [
					'active'        => true,
					'overlap_count' => 0,
					'overlaps'      => [],
				];
			}

			$prod_ids = get_posts(
				[
					'post_type'      => 'product',
					'post_status'    => 'publish',
					'posts_per_page' => max( 1, absint( $limit ) ),
					'fields'         => 'ids',
					'no_found_rows'  => true,
				]
			);

			$overlaps = [];
			if ( is_array( $prod_ids ) ) {
				foreach ( $prod_ids as $pid ) {
					$pid       = absint( $pid );
					$seo_title = trim( (string) get_post_meta( $pid, '_awe_seo_title', true ) );
					$post_obj  = get_post( $pid );
					$raw_name  = $post_obj instanceof WP_Post ? (string) $post_obj->post_title : '';

					$keys = array_unique(
						array_filter(
							[
								'' !== $seo_title ? self::normalize_overlap_key( $seo_title ) : '',
								'' !== $raw_name ? self::normalize_overlap_key( $raw_name ) : '',
							]
						)
					);

					foreach ( $keys as $k ) {
						if ( isset( $cat_map[ $k ] ) ) {
							$overlaps[] = [
								'category_id'   => $cat_map[ $k ]['id'],
								'category_name' => $cat_map[ $k ]['name'],
								'product_id'    => $pid,
								'product_title' => '' !== $seo_title ? $seo_title : $raw_name,
							];
							break;
						}
					}
				}
			}

			return [
				'active'        => true,
				'overlap_count' => count( $overlaps ),
				'overlaps'      => array_slice( $overlaps, 0, 30 ),
			];
		}

		/**
		 * Run all on-demand deep technical checks without touching the 0-100 score.
		 *
		 * @return array
		 */
		public static function run_deep_audit() {
			$post_types = AWE_SEO::get_indexable_post_types();

			return [
				'duplicates'  => self::find_duplicate_titles( $post_types, 2000 ),
				'orphans'     => self::find_orphan_pages( 250 ),
				'wc_overlaps' => self::find_wc_category_product_overlaps( 500 ),
			];
		}

		/**
		 * AJAX endpoint for on-demand Deep Site Audit (duplicates, orphans, WooCommerce overlaps).
		 *
		 * @return void
		 */
		public function ajax_deep_audit() {
			check_ajax_referer( 'awe_seo_ai_nonce', 'nonce' );

			if ( ! current_user_can( 'manage_options' ) ) {
				wp_send_json_error( [ 'message' => esc_html__( 'Unauthorized access.', 'awe-seo' ) ], 403 );
			}

			wp_send_json_success( self::run_deep_audit() );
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
		 * Measure UTF-8 string length accurately.
		 *
		 * @param string $str Input string.
		 * @return int
		 */
		private static function str_len( $str ) {
			$str = (string) $str;
			return function_exists( 'mb_strlen' ) ? mb_strlen( $str, 'UTF-8' ) : strlen( $str );
		}

		/**
		 * Compute strict, zero-freebie 100-point Technical SEO Health Score.
		 *
		 * @return array
		 */
		public static function compute_health_score() {
			$settings = AWE_SEO::get_settings();
			$checks   = [];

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

			$total_posts   = count( $post_ids );
			$optimal_posts = 0;
			$partial_posts = 0;
			$titled_posts  = 0;
			$title_counts  = [];

			foreach ( $post_ids as $pid ) {
				$t = trim( (string) get_post_meta( $pid, '_awe_seo_title', true ) );
				$d = trim( (string) get_post_meta( $pid, '_awe_seo_description', true ) );

				if ( '' !== $t ) {
					$titled_posts++;
					$norm                  = function_exists( 'mb_strtolower' ) ? mb_strtolower( $t, 'UTF-8' ) : strtolower( $t );
					$title_counts[ $norm ] = isset( $title_counts[ $norm ] ) ? ( $title_counts[ $norm ] + 1 ) : 1;
				}

				if ( '' !== $t && '' !== $d ) {
					$tl = self::str_len( $t );
					$dl = self::str_len( $d );
					if ( $tl >= 30 && $tl <= 65 && $dl >= 110 && $dl <= 165 ) {
						$optimal_posts++;
					} else {
						$partial_posts++;
					}
				}
			}

			// 1. Posts & CPTs Custom SEO Coverage + Length Quality (25 pts).
			$cov_pts = $total_posts > 0
				? (int) round( ( ( $optimal_posts + ( 0.5 * $partial_posts ) ) / $total_posts ) * 25 )
				: 25;
			if ( 0 === $partial_posts ) {
				/* translators: 1: Optimal pages count, 2: Total indexable pages count. */
				$cov_detail = sprintf( __( '%1$d / %2$d indexable pages have optimal custom SEO (30-65 title, 110-165 desc).', 'awe-seo' ), $optimal_posts, $total_posts );
			} else {
				/* translators: 1: Optimal pages count, 2: Total indexable pages count, 3: Pages outside target SERP length. */
				$cov_detail = sprintf( __( '%1$d / %2$d pages optimal; %3$d outside target SERP length.', 'awe-seo' ), $optimal_posts, $total_posts, $partial_posts );
			}
			$checks[] = [
				'label'  => __( 'Posts & CPTs Custom SEO Coverage', 'awe-seo' ),
				'status' => $cov_pts >= 23 ? 'pass' : ( $cov_pts >= 12 ? 'warn' : 'fail' ),
				'points' => $cov_pts,
				'max'    => 25,
				'detail' => $cov_detail,
			];

			// 2. Media Library Descriptive Alt Text Coverage (15 pts).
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

			$countable_imgs  = 0;
			$decorative_imgs = 0;
			$alt_imgs        = 0;
			foreach ( $img_ids as $iid ) {
				if ( '1' === (string) get_post_meta( $iid, '_awe_seo_decorative', true ) ) {
					$decorative_imgs++;
					continue;
				}
				$countable_imgs++;
				$alt = trim( (string) get_post_meta( $iid, '_wp_attachment_image_alt', true ) );
				if ( self::str_len( $alt ) >= 4 && 1 !== preg_match( '/^(?:img|image|dsc|photo|page|foto|screenshot)[-_ ]*\d+$/i', $alt ) ) {
					$alt_imgs++;
				}
			}
			$alt_pts    = $countable_imgs > 0 ? (int) round( ( $alt_imgs / $countable_imgs ) * 15 ) : 15;
			if ( $decorative_imgs > 0 ) {
				/* translators: 1: Images with descriptive alt text, 2: Informative image count, 3: Decorative skipped image count. */
				$alt_detail = sprintf( __( '%1$d / %2$d informative images have descriptive alt text (%3$d decorative skipped).', 'awe-seo' ), $alt_imgs, $countable_imgs, $decorative_imgs );
			} else {
				/* translators: 1: Images with descriptive alt text, 2: Total image count. */
				$alt_detail = sprintf( __( '%1$d / %2$d images have descriptive alt text.', 'awe-seo' ), $alt_imgs, $countable_imgs );
			}
			$checks[] = [
				'label'  => __( 'Media Library Alt Text Coverage', 'awe-seo' ),
				'status' => $alt_pts >= 14 ? 'pass' : ( $alt_pts >= 8 ? 'warn' : 'fail' ),
				'points' => $alt_pts,
				'max'    => 15,
				'detail' => $alt_detail,
			];

			// 3. Unique SEO Titles (uses fast $wpdb query across up to 2,000 published posts/products; 10 pts).
			$dup_report   = self::find_duplicate_titles( $post_types, 2000 );
			$dupes        = (int) $dup_report['duplicate_count'];
			$titled_total = (int) $dup_report['scanned_titled'];
			$denom_posts  = max( $total_posts, $titled_total );

			if ( $denom_posts > 0 && 0 === $titled_total ) {
				$uniq_pts    = 0;
				$uniq_detail = __( 'No custom SEO titles configured yet.', 'awe-seo' );
			} else {
				$base_uniq   = $denom_posts > 0 ? (int) round( ( $titled_total / $denom_posts ) * 10 ) : 10;
				$uniq_pts    = max( 0, $base_uniq - ( $dupes * 5 ) );
				if ( 0 === $dupes ) {
					/* translators: 1: Pages with unique custom SEO titles, 2: Total pages checked. */
					$uniq_detail = sprintf( __( '%1$d / %2$d pages have unique custom SEO titles.', 'awe-seo' ), $titled_total, $denom_posts );
				} else {
					/* translators: %d: Duplicate SEO title count. */
					$uniq_detail = sprintf( __( '%d duplicate SEO title(s) detected across published items.', 'awe-seo' ), $dupes );
				}
			}
			$checks[] = [
				'label'  => __( 'Unique SEO Titles (No Duplicates)', 'awe-seo' ),
				'status' => 10 === $uniq_pts ? 'pass' : ( $uniq_pts >= 5 ? 'warn' : 'fail' ),
				'points' => $uniq_pts,
				'max'    => 10,
				'detail' => $uniq_detail,
			];

			// 4. Homepage Meta Title & Description Length Quality (10 pts).
			$front_id    = ( 'page' === get_option( 'show_on_front' ) ) ? absint( get_option( 'page_on_front' ) ) : 0;
			$front_title = $front_id ? trim( (string) get_post_meta( $front_id, '_awe_seo_title', true ) ) : '';
			$front_desc  = $front_id ? trim( (string) get_post_meta( $front_id, '_awe_seo_description', true ) ) : '';
			$eff_htitle  = '' !== trim( (string) $settings['home_title'] ) ? trim( (string) $settings['home_title'] ) : $front_title;
			$eff_hdesc   = '' !== trim( (string) $settings['home_description'] ) ? trim( (string) $settings['home_description'] ) : $front_desc;

			$ht_len   = self::str_len( $eff_htitle );
			$hd_len   = self::str_len( $eff_hdesc );
			$ht_pts   = ( '' === $eff_htitle ) ? 0 : ( ( $ht_len >= 30 && $ht_len <= 65 ) ? 5 : 2 );
			$hd_pts   = ( '' === $eff_hdesc ) ? 0 : ( ( $hd_len >= 110 && $hd_len <= 165 ) ? 5 : 2 );
			$home_pts = $ht_pts + $hd_pts;
			if ( 10 === $home_pts ) {
				/* translators: 1: Homepage title length in characters, 2: Homepage description length in characters. */
				$home_detail = sprintf( __( 'Optimal lengths configured (%1$d title, %2$d desc chars).', 'awe-seo' ), $ht_len, $hd_len );
			} else {
				$home_detail = __( 'Configure Homepage Title (30-65) & Description (110-165).', 'awe-seo' );
			}
			$checks[] = [
				'label'  => __( 'Homepage SEO Title & Description', 'awe-seo' ),
				'status' => 10 === $home_pts ? 'pass' : ( $home_pts >= 5 ? 'warn' : 'fail' ),
				'points' => $home_pts,
				'max'    => 10,
				'detail' => $home_detail,
			];

			// 5. HTTPS Default Social Image (OG) — 10 explicit HTTPS, 5 Site Logo/Favicon fallback, 0 none.
			$fallback_logo = AWE_SEO::get_site_fallback_image_url();
			$explicit_og   = AWE_SEO::normalize_scheme( trim( (string) $settings['default_og_image'] ) );
			if ( 0 === strpos( $explicit_og, 'https://' ) ) {
				$og_pts    = 10;
				$og_status = 'pass';
				$og_detail = __( 'Dedicated HTTPS og:image configured.', 'awe-seo' );
			} elseif ( 0 === strpos( $fallback_logo, 'https://' ) ) {
				$og_pts    = 5;
				$og_status = 'warn';
				$og_detail = __( 'Using Site Logo/Favicon fallback — set a 1200x630 HTTPS OG image for 10/10.', 'awe-seo' );
			} else {
				$og_pts    = 0;
				$og_status = 'fail';
				$og_detail = __( 'Set an https:// Default OG Image in General & Meta.', 'awe-seo' );
			}
			$checks[] = [
				'label'  => __( 'HTTPS Default Social Image (OG)', 'awe-seo' ),
				'status' => $og_status,
				'points' => $og_pts,
				'max'    => 10,
				'detail' => $og_detail,
			];

			// 6. JSON-LD Schema Identity & Social Profiles (10 pts).
			$explicit_logo   = AWE_SEO::normalize_scheme( trim( (string) $settings['schema_logo'] ) );
			$has_explicit_id = '' !== trim( (string) $settings['schema_name'] ) && 0 === strpos( $explicit_logo, 'https://' );
			$has_fallback_id = 0 === strpos( $fallback_logo, 'https://' );
			$id_pts          = $has_explicit_id ? 5 : ( $has_fallback_id ? 3 : 0 );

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
			$soc_pts    = $has_social ? 5 : 0;
			$schema_pts = $id_pts + $soc_pts;
			$checks[]   = [
				'label'  => __( 'JSON-LD Schema Identity & sameAs', 'awe-seo' ),
				'status' => 10 === $schema_pts ? 'pass' : ( $schema_pts >= 5 ? 'warn' : 'fail' ),
				'points' => $schema_pts,
				'max'    => 10,
				'detail' => 10 === $schema_pts
					? __( 'Schema Name, HTTPS Logo, and sameAs links active.', 'awe-seo' )
					: __( 'Configure Schema Name, HTTPS Logo & Social URLs in Schema & Social.', 'awe-seo' ),
			];

			// 7. HTTPS Enabled (5 pts).
			$is_https = is_ssl() || 0 === strpos( (string) home_url( '/' ), 'https://' );
			$checks[] = [
				'label'  => __( 'HTTPS Enabled', 'awe-seo' ),
				'status' => $is_https ? 'pass' : 'fail',
				'points' => $is_https ? 5 : 0,
				'max'    => 5,
				'detail' => $is_https ? __( 'Site serves over HTTPS.', 'awe-seo' ) : __( 'Switch WordPress & Site URLs to https://.', 'awe-seo' ),
			];

			// 8. Search Engine Visibility (5 pts).
			$blog_public = '1' === (string) get_option( 'blog_public', '1' );
			$checks[]    = [
				'label'  => __( 'Search Engine Visibility', 'awe-seo' ),
				'status' => $blog_public ? 'pass' : 'fail',
				'points' => $blog_public ? 5 : 0,
				'max'    => 5,
				'detail' => $blog_public ? __( 'Indexing allowed (blog_public = 1).', 'awe-seo' ) : __( 'Uncheck "Discourage search engines" in Reading Settings.', 'awe-seo' ),
			];

			// 9. Conflict-Free SEO Head Output (5 pts).
			$conflict    = AWE_SEO::detect_conflicting_seo_plugin();
			$no_conflict = ( false === $conflict );
			if ( $no_conflict ) {
				$conflict_detail = __( 'No competing SEO plugins active.', 'awe-seo' );
			} else {
				/* translators: %s: Active conflicting SEO plugin name. */
				$conflict_detail = sprintf( __( 'Paused due to %s.', 'awe-seo' ), $conflict );
			}
			$checks[] = [
				'label'  => __( 'Conflict-Free SEO Head Output', 'awe-seo' ),
				'status' => $no_conflict ? 'pass' : 'fail',
				'points' => $no_conflict ? 5 : 0,
				'max'    => 5,
				'detail' => $conflict_detail,
			];

			// 10. XML Sitemap & Archive Hygiene (5 pts).
			$hygiene_on = 0;
			foreach ( [ 'noindex_search', 'redirect_attachments', 'auto_image_alt' ] as $hk ) {
				if ( '1' === (string) $settings[ $hk ] ) {
					$hygiene_on++;
				}
			}
			$hyg_pts  = ( 3 === $hygiene_on ) ? 5 : ( 2 === $hygiene_on ? 3 : ( 1 === $hygiene_on ? 1 : 0 ) );
			/* translators: %d: Number of active core hygiene protections out of 3. */
			$hyg_detail = sprintf( __( '%d / 3 core hygiene protections active.', 'awe-seo' ), $hygiene_on );
			$checks[]   = [
				'label'  => __( 'XML Sitemap & Archive Hygiene', 'awe-seo' ),
				'status' => 5 === $hyg_pts ? 'pass' : ( $hyg_pts >= 3 ? 'warn' : 'fail' ),
				'points' => $hyg_pts,
				'max'    => 5,
				'detail' => $hyg_detail,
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
