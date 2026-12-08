<?php
/**
 * Per-Post/Page/CPT SEO Meta Box and Admin List Status Column.
 *
 * @package AWE_SEO
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'AWE_SEO_Meta_Box' ) ) {

	class AWE_SEO_Meta_Box {

		const META_TITLE     = '_awe_seo_title';
		const META_DESC      = '_awe_seo_description';
		const META_CANONICAL = '_awe_seo_canonical';
		const META_OG_IMAGE  = '_awe_seo_og_image';
		const META_NOINDEX   = '_awe_seo_noindex';
		const META_NOFOLLOW  = '_awe_seo_nofollow';

		public function __construct() {
			add_action( 'add_meta_boxes', [ $this, 'register_meta_boxes' ] );
			add_action( 'save_post', [ $this, 'save_meta_box' ] );
			add_action( 'admin_init', [ $this, 'register_columns' ] );
		}

		/**
		 * Return public post types supported by AWE SEO.
		 *
		 * @return array
		 */
		private function get_supported_post_types() {
			$types = get_post_types( [ 'public' => true ], 'names' );
			unset( $types['attachment'] );
			return array_values( $types );
		}

		/**
		 * Register meta box on all public post types.
		 *
		 * @return void
		 */
		public function register_meta_boxes() {
			foreach ( $this->get_supported_post_types() as $post_type ) {
				add_meta_box(
					'awe_seo_meta_box',
					esc_html__( 'AWE SEO — Search & Social Preview', 'awe-seo' ),
					[ $this, 'render_meta_box' ],
					$post_type,
					'normal',
					'high'
				);
			}
		}

		/**
		 * Render SEO Meta Box HTML with live SERP preview.
		 *
		 * @param WP_Post $post Current post object.
		 * @return void
		 */
		public function render_meta_box( $post ) {
			wp_nonce_field( 'awe_seo_save_meta', 'awe_seo_meta_nonce' );

			$title     = (string) get_post_meta( $post->ID, self::META_TITLE, true );
			$desc      = (string) get_post_meta( $post->ID, self::META_DESC, true );
			$canonical = (string) get_post_meta( $post->ID, self::META_CANONICAL, true );
			$og_image  = (string) get_post_meta( $post->ID, self::META_OG_IMAGE, true );
			$noindex   = (string) get_post_meta( $post->ID, self::META_NOINDEX, true );
			$nofollow  = (string) get_post_meta( $post->ID, self::META_NOFOLLOW, true );

			$settings  = AWE_SEO::get_settings();
			$sep       = $settings['separator'];
			$site_name = get_bloginfo( 'name' );
			$fallback_title = '' !== trim( $post->post_title )
				? $post->post_title . ' ' . $sep . ' ' . $site_name
				: $site_name;
			$fallback_desc  = self::excerpt_fallback( $post );
			$permalink      = get_permalink( $post->ID );
			if ( ! $permalink ) {
				$permalink = home_url( '/' );
			}
			?>
			<div class="awe-seo-metabox">
				<div class="awe-serp-card">
					<div class="awe-serp-label"><?php esc_html_e( 'Google Search Preview', 'awe-seo' ); ?></div>
					<div class="awe-serp-url"><?php echo esc_html( $permalink ); ?></div>
					<div class="awe-serp-title" id="awe-serp-preview-title" data-fallback="<?php echo esc_attr( $fallback_title ); ?>">
						<?php echo esc_html( '' !== $title ? $title : $fallback_title ); ?>
					</div>
					<div class="awe-serp-desc" id="awe-serp-preview-desc" data-fallback="<?php echo esc_attr( $fallback_desc ); ?>">
						<?php echo esc_html( '' !== $desc ? $desc : ( '' !== $fallback_desc ? $fallback_desc : __( 'Add a compelling meta description or post excerpt (120–155 chars).', 'awe-seo' ) ) ); ?>
					</div>
				</div>

				<div class="awe-field">
					<label for="awe_seo_title">
						<strong><?php esc_html_e( 'SEO Title', 'awe-seo' ); ?></strong>
						<span class="awe-char-count">0 / 60</span>
					</label>
					<input type="text" id="awe_seo_title" name="awe_seo_title" class="large-text awe-count-input" data-limit="60" data-preview="#awe-serp-preview-title" value="<?php echo esc_attr( $title ); ?>" placeholder="<?php echo esc_attr( $fallback_title ); ?>" />
				</div>

				<div class="awe-field">
					<label for="awe_seo_description">
						<strong><?php esc_html_e( 'Meta Description', 'awe-seo' ); ?></strong>
						<span class="awe-char-count">0 / 155</span>
					</label>
					<textarea id="awe_seo_description" name="awe_seo_description" rows="3" class="large-text awe-count-input" data-limit="155" data-preview="#awe-serp-preview-desc" placeholder="<?php echo esc_attr( $fallback_desc ); ?>"><?php echo esc_textarea( $desc ); ?></textarea>
				</div>

				<div class="awe-field-grid">
					<div class="awe-field">
						<label for="awe_seo_canonical"><strong><?php esc_html_e( 'Custom Canonical URL (Optional)', 'awe-seo' ); ?></strong></label>
						<input type="url" id="awe_seo_canonical" name="awe_seo_canonical" class="large-text" value="<?php echo esc_attr( $canonical ); ?>" placeholder="<?php echo esc_attr( $permalink ); ?>" />
					</div>
					<div class="awe-field">
						<label for="awe_seo_og_image"><strong><?php esc_html_e( 'Social Share Image (OG Image)', 'awe-seo' ); ?></strong></label>
						<div class="awe-media-row">
							<input type="url" id="awe_seo_og_image" name="awe_seo_og_image" class="large-text" value="<?php echo esc_attr( $og_image ); ?>" placeholder="https://..." />
							<button type="button" class="button awe-media-upload" data-target="#awe_seo_og_image"><?php esc_html_e( 'Select', 'awe-seo' ); ?></button>
						</div>
					</div>
				</div>

				<div class="awe-field awe-robots-row">
					<label>
						<input type="checkbox" name="awe_seo_noindex" value="1" <?php checked( $noindex, '1' ); ?> />
						<strong><?php esc_html_e( 'Noindex', 'awe-seo' ); ?></strong> — <?php esc_html_e( 'Exclude from search results and XML sitemap', 'awe-seo' ); ?>
					</label>
					<label>
						<input type="checkbox" name="awe_seo_nofollow" value="1" <?php checked( $nofollow, '1' ); ?> />
						<strong><?php esc_html_e( 'Nofollow', 'awe-seo' ); ?></strong> — <?php esc_html_e( 'Ask crawlers not to follow links on this page', 'awe-seo' ); ?>
					</label>
				</div>
			</div>
			<?php
		}

		/**
		 * Compute clean excerpt preview for meta box fallback.
		 *
		 * @param WP_Post $post Post object.
		 * @return string
		 */
		private static function excerpt_fallback( $post ) {
			if ( class_exists( 'AWE_SEO_Frontend' ) ) {
				return AWE_SEO_Frontend::generate_auto_description( $post );
			}
			$text = '' !== trim( (string) $post->post_excerpt ) ? $post->post_excerpt : wp_strip_all_tags( strip_shortcodes( (string) $post->post_content ) );
			$text = preg_replace( '/\s+/u', ' ', trim( $text ) );
			if ( function_exists( 'mb_substr' ) && mb_strlen( $text ) > 155 ) {
				return rtrim( mb_substr( $text, 0, 152 ) ) . '...';
			}
			return strlen( $text ) > 155 ? rtrim( substr( $text, 0, 152 ) ) . '...' : $text;
		}

		/**
		 * Verify nonce & capabilities and persist/clean meta fields.
		 *
		 * @param int $post_id Post ID.
		 * @return void
		 */
		public function save_meta_box( $post_id ) {
			if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
				return;
			}
			if ( wp_is_post_revision( $post_id ) ) {
				return;
			}
			if ( ! isset( $_POST['awe_seo_meta_nonce'] ) ) {
				return;
			}

			$nonce = sanitize_text_field( wp_unslash( $_POST['awe_seo_meta_nonce'] ) );
			if ( ! wp_verify_nonce( $nonce, 'awe_seo_save_meta' ) ) {
				return;
			}

			if ( ! current_user_can( 'edit_post', $post_id ) ) {
				return;
			}

			$title     = isset( $_POST['awe_seo_title'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['awe_seo_title'] ) ) : '';
			$desc      = isset( $_POST['awe_seo_description'] ) ? sanitize_textarea_field( wp_unslash( (string) $_POST['awe_seo_description'] ) ) : '';
			$canonical = isset( $_POST['awe_seo_canonical'] ) ? AWE_SEO_Settings::sanitize_http_url( wp_unslash( (string) $_POST['awe_seo_canonical'] ) ) : '';
			$og_image  = isset( $_POST['awe_seo_og_image'] ) ? AWE_SEO_Settings::sanitize_http_url( wp_unslash( (string) $_POST['awe_seo_og_image'] ) ) : '';
			$noindex   = ! empty( $_POST['awe_seo_noindex'] ) ? '1' : '';
			$nofollow  = ! empty( $_POST['awe_seo_nofollow'] ) ? '1' : '';

			$fields = [
				self::META_TITLE     => $title,
				self::META_DESC      => $desc,
				self::META_CANONICAL => $canonical,
				self::META_OG_IMAGE  => $og_image,
				self::META_NOINDEX   => $noindex,
				self::META_NOFOLLOW  => $nofollow,
			];

			foreach ( $fields as $meta_key => $value ) {
				if ( '' === $value ) {
					delete_post_meta( $post_id, $meta_key );
				} else {
					update_post_meta( $post_id, $meta_key, $value );
				}
			}
		}

		/**
		 * Register lightweight SEO Status column on public post lists.
		 *
		 * @return void
		 */
		public function register_columns() {
			foreach ( $this->get_supported_post_types() as $post_type ) {
				add_filter( "manage_{$post_type}_posts_columns", [ $this, 'add_column' ] );
				add_action( "manage_{$post_type}_posts_custom_column", [ $this, 'render_column' ], 10, 2 );
			}
		}

		/**
		 * Add SEO column header.
		 *
		 * @param array $columns Existing columns.
		 * @return array
		 */
		public function add_column( $columns ) {
			$columns['awe_seo_status'] = esc_html__( 'SEO', 'awe-seo' );
			return $columns;
		}

		/**
		 * Render compact SEO status indicator without extra frontend assets.
		 *
		 * @param string $column  Column slug.
		 * @param int    $post_id Post ID.
		 * @return void
		 */
		public function render_column( $column, $post_id ) {
			if ( 'awe_seo_status' !== $column ) {
				return;
			}

			$noindex = get_post_meta( $post_id, self::META_NOINDEX, true );
			$title   = (string) get_post_meta( $post_id, self::META_TITLE, true );
			$desc    = (string) get_post_meta( $post_id, self::META_DESC, true );

			if ( '1' === $noindex ) {
				echo '<span style="display:inline-block;padding:2px 6px;border-radius:3px;background:#fef2f2;color:#b91c1c;font-size:11px;font-weight:600;">' . esc_html__( 'Noindex', 'awe-seo' ) . '</span>';
				return;
			}

			if ( '' !== $title && '' !== $desc ) {
				echo '<span style="display:inline-block;padding:2px 6px;border-radius:3px;background:#ecfdf5;color:#047857;font-size:11px;font-weight:600;">' . esc_html__( 'Custom SEO', 'awe-seo' ) . '</span>';
			} else {
				echo '<span style="display:inline-block;padding:2px 6px;border-radius:3px;background:#f3f4f6;color:#374151;font-size:11px;font-weight:600;">' . esc_html__( 'Auto Index', 'awe-seo' ) . '</span>';
			}
		}
	}
}

new AWE_SEO_Meta_Box();
