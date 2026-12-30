<?php
/**
 * Plugin Settings UI and Sanitization (Settings API).
 *
 * @package AWE_SEO
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'AWE_SEO_Settings' ) ) {

	class AWE_SEO_Settings {

		/**
		 * Allowed title separators.
		 *
		 * @var array
		 */
		const ALLOWED_SEPARATORS = [ '|', '-', '–', '—', '•', '/', '»' ];

		public function __construct() {
			add_action( 'admin_menu', [ $this, 'register_menu' ] );
			add_action( 'admin_init', [ $this, 'register_settings' ] );
			add_action( 'admin_enqueue_scripts', [ $this, 'enqueue_admin_assets' ] );
		}

		/**
		 * Add Settings -> AWE SEO menu item.
		 *
		 * @return void
		 */
		public function register_menu() {
			add_options_page(
				esc_html__( 'AWE SEO Settings', 'awe-seo' ),
				esc_html__( 'AWE SEO', 'awe-seo' ),
				'manage_options',
				'awe-seo',
				[ $this, 'render_page' ]
			);
		}

		/**
		 * Register settings option with WordPress Settings API.
		 *
		 * @return void
		 */
		public function register_settings() {
			register_setting(
				'awe_seo_settings_group',
				AWE_SEO_OPTION,
				[
					'type'              => 'array',
					'sanitize_callback' => [ __CLASS__, 'sanitize_settings' ],
					'default'           => AWE_SEO::get_defaults(),
				]
			);
		}

		/**
		 * Enqueue admin CSS/JS only on AWE SEO settings and post editor screens.
		 *
		 * @param string $hook_suffix Current admin page hook.
		 * @return void
		 */
		public function enqueue_admin_assets( $hook_suffix ) {
			$allowed_hooks = [ 'settings_page_awe-seo', 'post.php', 'post-new.php' ];
			if ( ! in_array( $hook_suffix, $allowed_hooks, true ) ) {
				return;
			}

			if ( 'settings_page_awe-seo' === $hook_suffix && ! current_user_can( 'manage_options' ) ) {
				return;
			}

			wp_enqueue_media();

			wp_enqueue_style(
				'awe-seo-admin',
				AWE_SEO_URL . 'assets/admin.css',
				[],
				AWE_SEO_VERSION
			);

			wp_enqueue_script(
				'awe-seo-admin',
				AWE_SEO_URL . 'assets/admin.js',
				[ 'jquery' ],
				AWE_SEO_VERSION,
				true
			);

			$localize = [
				'mediaTitle'  => esc_html__( 'Select Social Share / Logo Image', 'awe-seo' ),
				'mediaButton' => esc_html__( 'Use This Image', 'awe-seo' ),
			];

			if ( 'settings_page_awe-seo' === $hook_suffix ) {
				$localize['ajaxUrl']         = admin_url( 'admin-ajax.php' );
				$localize['aiNonce']         = wp_create_nonce( 'awe_seo_ai_nonce' );
				$localize['homeUrl']         = home_url( '/' );
				$localize['usersSitemapUrl'] = home_url( '/wp-sitemap-users-1.xml' );
			}

			wp_localize_script(
				'awe-seo-admin',
				'aweSeoAdmin',
				$localize
			);
		}

		/**
		 * Sanitize all settings strictly before saving.
		 *
		 * @param mixed $input Raw submitted settings array.
		 * @return array
		 */
		public static function sanitize_settings( $input ) {
			$defaults = AWE_SEO::get_defaults();
			if ( ! is_array( $input ) ) {
				return $defaults;
			}

			$clean = [];

			$sep = isset( $input['separator'] ) ? sanitize_text_field( wp_unslash( (string) $input['separator'] ) ) : '|';
			$clean['separator'] = in_array( $sep, self::ALLOWED_SEPARATORS, true ) ? $sep : '|';

			$clean['home_title']       = isset( $input['home_title'] ) ? sanitize_text_field( wp_unslash( (string) $input['home_title'] ) ) : '';
			$clean['home_description'] = isset( $input['home_description'] ) ? sanitize_textarea_field( wp_unslash( (string) $input['home_description'] ) ) : '';
			$clean['default_og_image'] = self::sanitize_http_url( isset( $input['default_og_image'] ) ? wp_unslash( (string) $input['default_og_image'] ) : '' );

			$schema_type          = isset( $input['schema_type'] ) ? sanitize_key( wp_unslash( (string) $input['schema_type'] ) ) : 'organization';
			$clean['schema_type'] = in_array( $schema_type, [ 'organization', 'person' ], true ) ? $schema_type : 'organization';
			$clean['schema_name'] = isset( $input['schema_name'] ) ? sanitize_text_field( wp_unslash( (string) $input['schema_name'] ) ) : '';
			$clean['schema_logo'] = self::sanitize_http_url( isset( $input['schema_logo'] ) ? wp_unslash( (string) $input['schema_logo'] ) : '' );

			$clean['social_profiles'] = self::sanitize_url_lines( isset( $input['social_profiles'] ) ? wp_unslash( (string) $input['social_profiles'] ) : '' );

			$booleans = [ 'noindex_search', 'noindex_date', 'noindex_author', 'redirect_attachments', 'auto_image_alt', 'smart_desc_fallback', 'delete_data_on_uninstall' ];
			foreach ( $booleans as $key ) {
				$clean[ $key ] = ! empty( $input[ $key ] ) ? '1' : '0';
			}

			$allowed_types = AWE_SEO::get_indexable_post_types();
			$raw_excluded  = isset( $input['sitemap_exclude_types'] ) && is_array( $input['sitemap_exclude_types'] )
				? $input['sitemap_exclude_types']
				: [];
			$clean_excl    = [];
			foreach ( $raw_excluded as $pt ) {
				$pt_slug = sanitize_key( wp_unslash( (string) $pt ) );
				if ( '' !== $pt_slug && in_array( $pt_slug, $allowed_types, true ) && ! in_array( $pt_slug, $clean_excl, true ) ) {
					$clean_excl[] = $pt_slug;
				}
			}
			$clean['sitemap_exclude_types'] = $clean_excl;

			$raw_robots                 = isset( $input['custom_robots_txt'] ) ? (string) wp_unslash( $input['custom_robots_txt'] ) : '';
			$raw_robots                 = str_replace( "\0", '', $raw_robots );
			$clean_robots               = sanitize_textarea_field( $raw_robots );
			$clean['custom_robots_txt'] = function_exists( 'mb_substr' ) ? mb_substr( $clean_robots, 0, 4000, 'UTF-8' ) : substr( $clean_robots, 0, 4000 );

			$clean['verify_google'] = self::sanitize_verification_token( isset( $input['verify_google'] ) ? wp_unslash( (string) $input['verify_google'] ) : '' );
			$clean['verify_bing']   = self::sanitize_verification_token( isset( $input['verify_bing'] ) ? wp_unslash( (string) $input['verify_bing'] ) : '' );

			return $clean;
		}

		/**
		 * Validate a single HTTP(S) URL cleanly.
		 *
		 * @param string $raw Raw URL.
		 * @return string
		 */
		public static function sanitize_http_url( $raw ) {
			$url = esc_url_raw( trim( (string) $raw ), [ 'http', 'https' ] );
			if ( '' === $url ) {
				return '';
			}
			return wp_http_validate_url( $url ) ? $url : '';
		}

		/**
		 * Sanitize newline-delimited social profile URLs.
		 *
		 * @param string $raw Newline separated URLs.
		 * @return string
		 */
		public static function sanitize_url_lines( $raw ) {
			$lines = preg_split( '/\r\n|\r|\n/', (string) $raw );
			if ( ! is_array( $lines ) ) {
				return '';
			}

			$valid = [];
			foreach ( $lines as $line ) {
				$url = self::sanitize_http_url( $line );
				if ( '' !== $url && ! in_array( $url, $valid, true ) ) {
					$valid[] = $url;
				}
			}

			return implode( "\n", $valid );
		}

		/**
		 * Extract and sanitize verification token (supports raw token or pasted <meta> tag).
		 *
		 * @param string $raw Raw input.
		 * @return string
		 */
		public static function sanitize_verification_token( $raw ) {
			$raw = trim( (string) $raw );
			if ( '' === $raw ) {
				return '';
			}

			if ( false !== stripos( $raw, '<meta' ) && preg_match( '/content\s*=\s*["\']([^"\']+)["\']/i', $raw, $m ) ) {
				$raw = $m[1];
			}

			$raw = wp_strip_all_tags( $raw );
			return preg_replace( '/[^a-zA-Z0-9._-]/', '', $raw );
		}

		/**
		 * Render tabbed AWE SEO Settings page.
		 *
		 * @return void
		 */
		public function render_page() {
			if ( ! current_user_can( 'manage_options' ) ) {
				wp_die( esc_html__( 'Unauthorized access.', 'awe-seo' ) );
			}

			$settings    = AWE_SEO::get_settings();
			$active_tab  = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'general';
			$valid_tabs  = [ 'general', 'schema', 'indexing', 'redirects', 'ai', 'import' ];
			if ( ! in_array( $active_tab, $valid_tabs, true ) ) {
				$active_tab = 'general';
			}

			$conflict    = AWE_SEO::detect_conflicting_seo_plugin();
			$redirects   = get_option( AWE_SEO_REDIRECTS_OPTION, [] );
			if ( ! is_array( $redirects ) ) {
				$redirects = [];
			}

			$sitemap_url   = home_url( '/wp-sitemap.xml' );
			$robots_url    = home_url( '/robots.txt' );
			$fallback_logo = AWE_SEO::get_site_fallback_image_url();
			$indexable_pts = AWE_SEO::get_indexable_post_types();
			$excluded_pts  = isset( $settings['sitemap_exclude_types'] ) && is_array( $settings['sitemap_exclude_types'] )
				? $settings['sitemap_exclude_types']
				: [];
			$import_sources = class_exists( 'AWE_SEO_Importer' ) ? AWE_SEO_Importer::scan_sources() : [];
			?>
			<div class="wrap awe-seo-wrap">
				<div class="awe-seo-header">
					<div class="awe-seo-header-left">
						<h1>
							<?php esc_html_e( 'AWE SEO', 'awe-seo' ); ?>
							<span class="awe-seo-badge">v<?php echo esc_html( AWE_SEO_VERSION ); ?></span>
							<span class="awe-seo-badge is-outline"><?php esc_html_e( '0 KB Frontend CSS/JS', 'awe-seo' ); ?></span>
						</h1>
						<p class="awe-seo-subtitle"><?php esc_html_e( 'Zero-bloat technical SEO, live DOM & DB health verification, AI Auto-SEO, XML sitemap control, and safe 1-click migration.', 'awe-seo' ); ?></p>
					</div>
					<div class="awe-seo-header-links">
						<a href="<?php echo esc_url( $sitemap_url ); ?>" target="_blank" rel="noopener noreferrer" class="button button-secondary"><?php esc_html_e( 'View XML Sitemap', 'awe-seo' ); ?></a>
						<a href="<?php echo esc_url( $robots_url ); ?>" target="_blank" rel="noopener noreferrer" class="button button-secondary"><?php esc_html_e( 'View robots.txt', 'awe-seo' ); ?></a>
					</div>
				</div>

				<?php if ( isset( $_GET['redirects_saved'] ) ) : ?>
					<div class="notice notice-success is-dismissible">
						<p><?php esc_html_e( '301/302 redirect rules saved.', 'awe-seo' ); ?></p>
					</div>
				<?php endif; ?>

				<?php if ( false !== $conflict ) : ?>
					<div class="notice notice-warning">
						<p>
							<?php
							printf(
								/* translators: 1: Conflicting plugin name. */
								esc_html__( 'Head/Schema/Sitemap output is currently paused because %s is active.', 'awe-seo' ),
								'<strong>' . esc_html( $conflict ) . '</strong>'
							);
							?>
						</p>
					</div>
				<?php endif; ?>

				<nav class="nav-tab-wrapper awe-seo-tabs" aria-label="<?php esc_attr_e( 'AWE SEO Sections', 'awe-seo' ); ?>">
					<a href="#general" data-awe-tab="general" class="nav-tab <?php echo 'general' === $active_tab ? 'nav-tab-active' : ''; ?>"><?php esc_html_e( 'General & Meta', 'awe-seo' ); ?></a>
					<a href="#schema" data-awe-tab="schema" class="nav-tab <?php echo 'schema' === $active_tab ? 'nav-tab-active' : ''; ?>"><?php esc_html_e( 'Schema & Social', 'awe-seo' ); ?></a>
					<a href="#indexing" data-awe-tab="indexing" class="nav-tab <?php echo 'indexing' === $active_tab ? 'nav-tab-active' : ''; ?>"><?php esc_html_e( 'Indexing & Sitemap', 'awe-seo' ); ?></a>
					<a href="#redirects" data-awe-tab="redirects" class="nav-tab <?php echo 'redirects' === $active_tab ? 'nav-tab-active' : ''; ?>"><?php esc_html_e( '301 Redirects', 'awe-seo' ); ?></a>
					<a href="#ai" data-awe-tab="ai" class="nav-tab <?php echo 'ai' === $active_tab ? 'nav-tab-active' : ''; ?>"><?php esc_html_e( 'AI Auto-SEO', 'awe-seo' ); ?></a>
					<a href="#import" data-awe-tab="import" class="nav-tab <?php echo 'import' === $active_tab ? 'nav-tab-active' : ''; ?>"><?php esc_html_e( 'Import / Migrate', 'awe-seo' ); ?></a>
				</nav>

				<!-- Form A: Settings API for General, Schema & Social, and Indexing & Sitemap -->
				<form method="post" action="<?php echo esc_url( admin_url( 'options.php' ) ); ?>" class="awe-seo-settings-form">
					<?php settings_fields( 'awe_seo_settings_group' ); ?>

					<div id="awe-tab-general" class="awe-seo-panel <?php echo 'general' === $active_tab ? 'is-active' : ''; ?>">
						<table class="form-table" role="presentation">
							<tr>
								<th scope="row"><label for="awe-sep"><?php esc_html_e( 'Title Separator', 'awe-seo' ); ?></label></th>
								<td>
									<div class="awe-sep-group" id="awe-sep">
										<?php foreach ( self::ALLOWED_SEPARATORS as $sep ) : ?>
											<label class="awe-sep-pill">
												<input type="radio" name="<?php echo esc_attr( AWE_SEO_OPTION ); ?>[separator]" value="<?php echo esc_attr( $sep ); ?>" <?php checked( $settings['separator'], $sep ); ?> />
												<span><?php echo esc_html( $sep ); ?></span>
											</label>
										<?php endforeach; ?>
									</div>
								</td>
							</tr>
							<tr>
								<th scope="row"><label for="awe-home-title"><?php esc_html_e( 'Homepage SEO Title', 'awe-seo' ); ?></label></th>
								<td>
									<input type="text" id="awe-home-title" class="large-text awe-count-input" data-limit="60" name="<?php echo esc_attr( AWE_SEO_OPTION ); ?>[home_title]" value="<?php echo esc_attr( $settings['home_title'] ); ?>" placeholder="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>" />
									<p class="description">
										<?php esc_html_e( 'Leave blank to use WordPress default site title.', 'awe-seo' ); ?>
										<span class="awe-char-count">0 / 60</span>
									</p>
								</td>
							</tr>
							<tr>
								<th scope="row"><label for="awe-home-desc"><?php esc_html_e( 'Homepage Meta Description', 'awe-seo' ); ?></label></th>
								<td>
									<textarea id="awe-home-desc" rows="3" class="large-text awe-count-input" data-limit="155" name="<?php echo esc_attr( AWE_SEO_OPTION ); ?>[home_description]" placeholder="<?php echo esc_attr( get_bloginfo( 'description' ) ); ?>"><?php echo esc_textarea( $settings['home_description'] ); ?></textarea>
									<p class="description">
										<?php esc_html_e( 'Recommended 120–155 characters for clean Google Search snippets.', 'awe-seo' ); ?>
										<span class="awe-char-count">0 / 155</span>
									</p>
								</td>
							</tr>
							<tr>
								<th scope="row"><label for="awe-default-og"><?php esc_html_e( 'Default Social Share Image (OG)', 'awe-seo' ); ?></label></th>
								<td>
									<div class="awe-media-row">
										<input type="url" id="awe-default-og" class="regular-text" name="<?php echo esc_attr( AWE_SEO_OPTION ); ?>[default_og_image]" value="<?php echo esc_attr( $settings['default_og_image'] ); ?>" placeholder="https://..." />
										<button type="button" class="button awe-media-upload" data-target="#awe-default-og"><?php esc_html_e( 'Select Image', 'awe-seo' ); ?></button>
									</div>
									<p class="description">
										<?php esc_html_e( 'Used as fallback Open Graph / Twitter image when a post has no custom OG image or Featured Image (1200x630px recommended).', 'awe-seo' ); ?>
										<?php if ( '' === trim( (string) $settings['default_og_image'] ) && '' !== $fallback_logo ) : ?>
											<br /><strong><?php esc_html_e( 'Active Auto-Fallback (Site Logo / Favicon):', 'awe-seo' ); ?></strong> <code><?php echo esc_html( $fallback_logo ); ?></code>
										<?php endif; ?>
									</p>
								</td>
							</tr>
							<tr>
								<th scope="row"><label for="awe-verify-google"><?php esc_html_e( 'Google Site Verification', 'awe-seo' ); ?></label></th>
								<td>
									<input type="text" id="awe-verify-google" class="regular-text code" name="<?php echo esc_attr( AWE_SEO_OPTION ); ?>[verify_google]" value="<?php echo esc_attr( $settings['verify_google'] ); ?>" placeholder="google-site-verification token or <meta> tag" />
								</td>
							</tr>
							<tr>
								<th scope="row"><label for="awe-verify-bing"><?php esc_html_e( 'Bing Webmaster Verification', 'awe-seo' ); ?></label></th>
								<td>
									<input type="text" id="awe-verify-bing" class="regular-text code" name="<?php echo esc_attr( AWE_SEO_OPTION ); ?>[verify_bing]" value="<?php echo esc_attr( $settings['verify_bing'] ); ?>" placeholder="msvalidate.01 token or <meta> tag" />
								</td>
							</tr>
						</table>
					</div>

					<div id="awe-tab-schema" class="awe-seo-panel <?php echo 'schema' === $active_tab ? 'is-active' : ''; ?>">
						<table class="form-table" role="presentation">
							<tr>
								<th scope="row"><label for="awe-schema-type"><?php esc_html_e( 'Site Representation', 'awe-seo' ); ?></label></th>
								<td>
									<select id="awe-schema-type" name="<?php echo esc_attr( AWE_SEO_OPTION ); ?>[schema_type]">
										<option value="organization" <?php selected( $settings['schema_type'], 'organization' ); ?>><?php esc_html_e( 'Organization / Business / Agency', 'awe-seo' ); ?></option>
										<option value="person" <?php selected( $settings['schema_type'], 'person' ); ?>><?php esc_html_e( 'Person / Personal Portfolio', 'awe-seo' ); ?></option>
									</select>
								</td>
							</tr>
							<tr>
								<th scope="row"><label for="awe-schema-name"><?php esc_html_e( 'Organization or Person Name', 'awe-seo' ); ?></label></th>
								<td>
									<input type="text" id="awe-schema-name" class="regular-text" name="<?php echo esc_attr( AWE_SEO_OPTION ); ?>[schema_name]" value="<?php echo esc_attr( $settings['schema_name'] ); ?>" placeholder="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>" />
								</td>
							</tr>
							<tr>
								<th scope="row"><label for="awe-schema-logo"><?php esc_html_e( 'Logo / Avatar URL', 'awe-seo' ); ?></label></th>
								<td>
									<div class="awe-media-row">
										<input type="url" id="awe-schema-logo" class="regular-text" name="<?php echo esc_attr( AWE_SEO_OPTION ); ?>[schema_logo]" value="<?php echo esc_attr( $settings['schema_logo'] ); ?>" placeholder="https://..." />
										<button type="button" class="button awe-media-upload" data-target="#awe-schema-logo"><?php esc_html_e( 'Select Image', 'awe-seo' ); ?></button>
									</div>
									<?php if ( '' === trim( (string) $settings['schema_logo'] ) && '' !== $fallback_logo ) : ?>
										<p class="description"><strong><?php esc_html_e( 'Active Auto-Fallback (Site Logo / Favicon):', 'awe-seo' ); ?></strong> <code><?php echo esc_html( $fallback_logo ); ?></code></p>
									<?php endif; ?>
								</td>
							</tr>
							<tr>
								<th scope="row"><label for="awe-social-profiles"><?php esc_html_e( 'Social Profiles (sameAs)', 'awe-seo' ); ?></label></th>
								<td>
									<textarea id="awe-social-profiles" rows="4" class="large-text code" name="<?php echo esc_attr( AWE_SEO_OPTION ); ?>[social_profiles]" placeholder="https://github.com/username&#10;https://www.linkedin.com/in/username"><?php echo esc_textarea( $settings['social_profiles'] ); ?></textarea>
									<p class="description"><?php esc_html_e( 'One full HTTPS URL per line. Emitted inside JSON-LD Organization/Person schema.', 'awe-seo' ); ?></p>
								</td>
							</tr>
						</table>
					</div>

					<div id="awe-tab-indexing" class="awe-seo-panel <?php echo 'indexing' === $active_tab ? 'is-active' : ''; ?>">
						<table class="form-table" role="presentation">
							<tr>
								<th scope="row"><?php esc_html_e( 'Archive Index Hygiene', 'awe-seo' ); ?></th>
								<td>
									<fieldset>
										<label>
											<input type="checkbox" name="<?php echo esc_attr( AWE_SEO_OPTION ); ?>[noindex_search]" value="1" <?php checked( $settings['noindex_search'], '1' ); ?> />
											<?php esc_html_e( 'Noindex internal search result pages (?s=...)', 'awe-seo' ); ?>
										</label><br />
										<label>
											<input type="checkbox" name="<?php echo esc_attr( AWE_SEO_OPTION ); ?>[noindex_date]" value="1" <?php checked( $settings['noindex_date'], '1' ); ?> />
											<?php esc_html_e( 'Noindex date archives (prevents duplicate thin archives)', 'awe-seo' ); ?>
										</label><br />
										<label>
											<input type="checkbox" name="<?php echo esc_attr( AWE_SEO_OPTION ); ?>[noindex_author]" value="1" <?php checked( $settings['noindex_author'], '1' ); ?> />
											<?php esc_html_e( 'Noindex author archives & hide /wp-sitemap-users-1.xml (recommended for single-author sites)', 'awe-seo' ); ?>
										</label>
									</fieldset>
								</td>
							</tr>
							<tr>
								<th scope="row"><?php esc_html_e( 'Attachment Pages', 'awe-seo' ); ?></th>
								<td>
									<label>
										<input type="checkbox" name="<?php echo esc_attr( AWE_SEO_OPTION ); ?>[redirect_attachments]" value="1" <?php checked( $settings['redirect_attachments'], '1' ); ?> />
										<?php esc_html_e( '301 redirect thin attachment URLs to parent post (or homepage)', 'awe-seo' ); ?>
									</label>
								</td>
							</tr>
							<tr>
								<th scope="row"><?php esc_html_e( 'Automatic Fallbacks', 'awe-seo' ); ?></th>
								<td>
									<fieldset>
										<label>
											<input type="checkbox" name="<?php echo esc_attr( AWE_SEO_OPTION ); ?>[auto_image_alt]" value="1" <?php checked( $settings['auto_image_alt'], '1' ); ?> />
											<?php esc_html_e( 'Auto Image Alt Fallback (sets clean alt from filename on upload & fills empty img alts, automatically skipping decorative images with role="presentation", role="none", or aria-hidden="true")', 'awe-seo' ); ?>
										</label><br />
										<label>
											<input type="checkbox" name="<?php echo esc_attr( AWE_SEO_OPTION ); ?>[smart_desc_fallback]" value="1" <?php checked( $settings['smart_desc_fallback'], '1' ); ?> />
											<?php esc_html_e( 'Smart Meta Description Fallback (uses safe custom/JetEngine meta & site tagline when post content is empty)', 'awe-seo' ); ?>
										</label>
									</fieldset>
								</td>
							</tr>
							<tr>
								<th scope="row"><?php esc_html_e( 'XML Sitemap Status', 'awe-seo' ); ?></th>
								<td>
									<p>
										<strong><?php esc_html_e( 'Active Core Sitemap:', 'awe-seo' ); ?></strong>
										<a href="<?php echo esc_url( $sitemap_url ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html( $sitemap_url ); ?></a>
									</p>
									<p class="description"><?php esc_html_e( 'AWE SEO automatically excludes any post marked "Noindex" and internal page-builder templates from the WordPress XML sitemap with zero background cron overhead.', 'awe-seo' ); ?></p>
								</td>
							</tr>
							<tr>
								<th scope="row"><?php esc_html_e( 'Exclude Post Types from Sitemap', 'awe-seo' ); ?></th>
								<td>
									<div class="awe-cpt-grid">
										<?php foreach ( $indexable_pts as $pt_slug ) : ?>
											<?php
											$pt_obj   = get_post_type_object( $pt_slug );
											$pt_label = ( $pt_obj && ! empty( $pt_obj->labels->name ) ) ? $pt_obj->labels->name : $pt_slug;
											?>
											<label class="awe-cpt-pill">
												<input type="checkbox" name="<?php echo esc_attr( AWE_SEO_OPTION ); ?>[sitemap_exclude_types][]" value="<?php echo esc_attr( $pt_slug ); ?>" <?php checked( in_array( $pt_slug, $excluded_pts, true ) ); ?> />
												<span><?php echo esc_html( $pt_label ); ?></span>
												<code><?php echo esc_html( $pt_slug ); ?></code>
											</label>
										<?php endforeach; ?>
									</div>
									<p class="description"><?php esc_html_e( 'Checked post types will be removed from /wp-sitemap.xml (useful for portfolio-only or redirect-only CPTs).', 'awe-seo' ); ?></p>
								</td>
							</tr>
							<tr>
								<th scope="row"><label for="awe-custom-robots"><?php esc_html_e( 'Virtual robots.txt Custom Rules', 'awe-seo' ); ?></label></th>
								<td>
									<textarea id="awe-custom-robots" rows="5" class="large-text code" name="<?php echo esc_attr( AWE_SEO_OPTION ); ?>[custom_robots_txt]" placeholder="User-agent: *&#10;Disallow: /private-area/"><?php echo esc_textarea( $settings['custom_robots_txt'] ); ?></textarea>
									<p class="description">
										<?php esc_html_e( 'Appended safely via the WordPress robots_txt filter (zero disk edits). Active when Search Engine Visibility allows indexing. Preview:', 'awe-seo' ); ?>
										<a href="<?php echo esc_url( $robots_url ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html( $robots_url ); ?></a>
									</p>
								</td>
							</tr>
							<tr>
								<th scope="row"><?php esc_html_e( 'Uninstall Data Retention', 'awe-seo' ); ?></th>
								<td>
									<label>
										<input type="checkbox" name="<?php echo esc_attr( AWE_SEO_OPTION ); ?>[delete_data_on_uninstall]" value="1" <?php checked( $settings['delete_data_on_uninstall'], '1' ); ?> />
										<?php esc_html_e( 'Delete all AWE SEO settings, post meta & redirects when plugin is deleted (leave UNCHECKED to keep your SEO data safe during reinstall/updates).', 'awe-seo' ); ?>
									</label>
								</td>
							</tr>
						</table>
					</div>

					<div class="awe-seo-submit-row <?php echo in_array( $active_tab, [ 'redirects', 'ai', 'import' ], true ) ? 'is-hidden' : ''; ?>">
						<?php submit_button( esc_html__( 'Save SEO Settings', 'awe-seo' ) ); ?>
					</div>
				</form>

				<!-- Form B: Independent 301 Redirect Manager (never nested inside Form A) -->
				<div id="awe-tab-redirects" class="awe-seo-panel <?php echo 'redirects' === $active_tab ? 'is-active' : ''; ?>">
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<input type="hidden" name="action" value="awe_seo_save_redirects" />
						<?php wp_nonce_field( 'awe_seo_save_redirects', 'awe_seo_redirects_nonce' ); ?>

						<p class="description">
							<?php esc_html_e( 'Redirect moved or deleted URLs cleanly with 301 (Permanent) or 302 (Temporary) status codes to prevent 404 errors and preserve link equity.', 'awe-seo' ); ?>
						</p>

						<table class="widefat striped awe-redirects-table" id="awe-redirects-table">
							<thead>
								<tr>
									<th><?php esc_html_e( 'Old Path (e.g. /old-page)', 'awe-seo' ); ?></th>
									<th><?php esc_html_e( 'Target URL or Path (e.g. /new-page or https://...)', 'awe-seo' ); ?></th>
									<th style="width: 120px;"><?php esc_html_e( 'Type', 'awe-seo' ); ?></th>
									<th style="width: 80px;"><?php esc_html_e( 'Remove', 'awe-seo' ); ?></th>
								</tr>
							</thead>
							<tbody>
								<?php if ( empty( $redirects ) ) : ?>
									<tr class="awe-redirect-row">
										<td><input type="text" name="awe_redirects[from][]" class="regular-text code" placeholder="/old-slug" /></td>
										<td><input type="text" name="awe_redirects[to][]" class="regular-text code" placeholder="/new-slug" /></td>
										<td>
											<select name="awe_redirects[code][]">
												<option value="301">301 (Permanent)</option>
												<option value="302">302 (Temporary)</option>
											</select>
										</td>
										<td><button type="button" class="button awe-remove-redirect">&times;</button></td>
									</tr>
								<?php else : ?>
									<?php foreach ( $redirects as $rule ) : ?>
										<tr class="awe-redirect-row">
											<td><input type="text" name="awe_redirects[from][]" class="regular-text code" value="<?php echo esc_attr( $rule['from'] ); ?>" /></td>
											<td><input type="text" name="awe_redirects[to][]" class="regular-text code" value="<?php echo esc_attr( $rule['to'] ); ?>" /></td>
											<td>
												<select name="awe_redirects[code][]">
													<option value="301" <?php selected( (int) $rule['code'], 301 ); ?>>301 (Permanent)</option>
													<option value="302" <?php selected( (int) $rule['code'], 302 ); ?>>302 (Temporary)</option>
												</select>
											</td>
											<td><button type="button" class="button awe-remove-redirect">&times;</button></td>
										</tr>
									<?php endforeach; ?>
								<?php endif; ?>
							</tbody>
						</table>

						<p class="awe-redirect-actions">
							<button type="button" class="button button-secondary" id="awe-add-redirect"><?php esc_html_e( '+ Add Redirect Rule', 'awe-seo' ); ?></button>
							<?php submit_button( esc_html__( 'Save Redirects', 'awe-seo' ), 'primary', 'submit', false ); ?>
						</p>
					</form>
				</div>

				<!-- Panel E: Zero-API-Key AI Auto-SEO Engine (responsive 2-column grid outside Form A) -->
				<div id="awe-tab-ai" class="awe-seo-panel <?php echo 'ai' === $active_tab ? 'is-active' : ''; ?>">
					<?php
					$initial_health = class_exists( 'AWE_SEO_AI_Assistant' )
						? AWE_SEO_AI_Assistant::compute_health_score()
						: [ 'score' => 0, 'grade' => __( 'Unavailable', 'awe-seo' ), 'checks' => [] ];
					$score_val   = (int) $initial_health['score'];
					$score_class = $score_val >= 90 ? 'is-excellent' : ( $score_val >= 70 ? 'is-good' : 'is-poor' );
					?>
					<div class="awe-ai-grid">
						<div class="awe-ai-left">
							<div class="awe-ai-card">
								<h2><?php esc_html_e( 'Zero-API-Key AI Auto-SEO', 'awe-seo' ); ?></h2>
								<p class="description">
									<?php esc_html_e( 'Scan your real WordPress content (Pages, Posts, CPTs, JetEngine text & Images; internal templates excluded) into a structured prompt, optimize all titles, descriptions & alt text in any free AI assistant, preview live on the right, and apply all changes in 1 click.', 'awe-seo' ); ?>
								</p>

								<div class="awe-ai-step">
									<h3><?php esc_html_e( 'Step 1: Scan Site & Copy AI Prompt', 'awe-seo' ); ?></h3>
									<div class="awe-ai-scope-row">
										<label class="awe-radio-pill"><input type="radio" name="awe_ai_scope" value="missing" checked="checked" /> <span><?php esc_html_e( 'Missing / Empty SEO Only (Recommended)', 'awe-seo' ); ?></span></label>
										<label class="awe-radio-pill"><input type="radio" name="awe_ai_scope" value="all" /> <span><?php esc_html_e( 'All Published Posts, CPTs & Images', 'awe-seo' ); ?></span></label>
									</div>
									<p class="awe-ai-btn-row">
										<button type="button" class="button button-primary" id="awe-ai-scan-btn"><?php esc_html_e( 'Scan Site & Generate AI Prompt', 'awe-seo' ); ?></button>
									</p>

									<div id="awe-ai-stats" class="awe-ai-stats is-hidden"></div>

									<div id="awe-ai-prompt-wrap" class="awe-ai-block is-hidden">
										<textarea id="awe-ai-prompt-box" rows="8" class="large-text code" readonly="readonly"></textarea>
										<p class="awe-ai-btn-row">
											<button type="button" class="button button-secondary" id="awe-ai-copy-btn"><?php esc_html_e( 'Copy Prompt', 'awe-seo' ); ?></button>
											<button type="button" class="button button-secondary" id="awe-ai-download-btn"><?php esc_html_e( 'Download Audit JSON', 'awe-seo' ); ?></button>
											<span id="awe-ai-copy-msg" class="awe-ai-inline-msg"></span>
										</p>
									</div>
								</div>

								<div class="awe-ai-step">
									<h3><?php esc_html_e( 'Step 2: Paste AI JSON Output, Preview & Apply All', 'awe-seo' ); ?></h3>
									<textarea id="awe-ai-json-input" rows="8" class="large-text code" placeholder='{"site_settings":{"home_title":"...","home_description":"...","schema_type":"person","schema_name":"...","social_profiles":["https://..."]},"posts":[{"id":123,"seo_title":"...","seo_description":"..."}],"images":[{"id":456,"alt_text":"...","decorative":false}]}'></textarea>
									<p class="awe-ai-btn-row">
										<button type="button" class="button button-secondary" id="awe-ai-preview-btn"><?php esc_html_e( 'Preview Changes', 'awe-seo' ); ?></button>
										<button type="button" class="button button-primary" id="awe-ai-apply-btn" disabled="disabled"><?php esc_html_e( 'Apply All Changes', 'awe-seo' ); ?></button>
									</p>
									<div id="awe-ai-status" class="awe-ai-status is-hidden"></div>
								</div>
							</div>

							<div class="awe-ai-card awe-dom-card">
								<div class="awe-health-head">
									<div>
										<h2><?php esc_html_e( 'Live Frontend DOM Audit', 'awe-seo' ); ?></h2>
										<p class="description"><?php esc_html_e( 'Runs directly from your browser against the live homepage and /wp-sitemap-users-1.xml (works even on strict/free hosts).', 'awe-seo' ); ?></p>
									</div>
									<div class="awe-health-actions">
										<span id="awe-dom-pill" class="awe-preview-count is-hidden"></span>
										<button type="button" class="button button-secondary" id="awe-dom-check-btn"><?php esc_html_e( 'Run Live DOM Check', 'awe-seo' ); ?></button>
									</div>
								</div>
								<div id="awe-dom-empty" class="awe-preview-empty">
									<?php esc_html_e( 'Click "Run Live DOM Check" to verify your live H1 tag count, crawlable links, accessible icon links, and author sitemap exposure.', 'awe-seo' ); ?>
								</div>
								<ul id="awe-dom-list" class="awe-health-list is-hidden"></ul>
							</div>

							<div class="awe-ai-card awe-deep-card">
								<div class="awe-health-head">
									<div>
										<h2><?php esc_html_e( 'Deep Site Audit: Orphans, Duplicates & WooCommerce', 'awe-seo' ); ?></h2>
										<p class="description"><?php esc_html_e( 'On-demand admin check (0 KB frontend load): scans up to 2,000 published posts for duplicate SEO titles, checks potential orphan pages across content, menus, and Elementor templates, and flags exact WooCommerce category-vs-product title overlaps.', 'awe-seo' ); ?></p>
									</div>
									<div class="awe-health-actions">
										<span id="awe-deep-pill" class="awe-preview-count is-hidden"></span>
										<button type="button" class="button button-secondary" id="awe-deep-audit-btn"><?php esc_html_e( 'Run Deep Site Audit', 'awe-seo' ); ?></button>
									</div>
								</div>
								<div id="awe-deep-empty" class="awe-preview-empty">
									<?php esc_html_e( 'Click "Run Deep Site Audit" to inspect duplicate titles (up to 2,000 posts), potential orphan pages (0 incoming internal links), and WooCommerce category-vs-product title overlap.', 'awe-seo' ); ?>
								</div>
								<div id="awe-deep-results" class="awe-deep-results is-hidden"></div>
							</div>

							<?php
							$batch_history = class_exists( 'AWE_SEO_AI_Assistant' )
								? AWE_SEO_AI_Assistant::get_batch_history_summaries()
								: [];
							?>
							<div class="awe-ai-card awe-history-card">
								<div class="awe-health-head">
									<div>
										<h2><?php esc_html_e( 'Batch Change Log & 1-Click Rollback', 'awe-seo' ); ?></h2>
										<p class="description"><?php esc_html_e( 'Saves a non-autoloaded snapshot before every bulk apply (last 5 batches) so you can safely undo any batch in 1 click.', 'awe-seo' ); ?></p>
									</div>
								</div>
								<div id="awe-history-empty" class="awe-preview-empty <?php echo ! empty( $batch_history ) ? 'is-hidden' : ''; ?>">
									<?php esc_html_e( 'No batch snapshots saved yet. Apply an AI Auto-SEO batch above to create your first rollback checkpoint.', 'awe-seo' ); ?>
								</div>
								<ul id="awe-history-list" class="awe-history-list <?php echo empty( $batch_history ) ? 'is-hidden' : ''; ?>">
									<?php foreach ( $batch_history as $entry ) : ?>
										<?php
										$sum        = $entry['summary'];
										$rolled     = ! empty( $entry['rolled_back'] );
										$meta_parts = [
											/* translators: %d: Number of global site settings updated in this batch. */
											sprintf( __( '%d setting(s)', 'awe-seo' ), (int) $sum['settings'] ),
											/* translators: %d: Number of posts/pages updated in this batch. */
											sprintf( __( '%d post(s)', 'awe-seo' ), (int) $sum['posts'] ),
											/* translators: %d: Number of image alt texts updated in this batch. */
											sprintf( __( '%d image(s)', 'awe-seo' ), (int) $sum['images'] ),
										];
										if ( ! empty( $sum['decorative'] ) ) {
											/* translators: %d: Number of images marked decorative in this batch. */
											$meta_parts[] = sprintf( __( '%d decorative', 'awe-seo' ), (int) $sum['decorative'] );
										}
										?>
										<li class="awe-history-item <?php echo $rolled ? 'is-rolled' : ''; ?>">
											<div class="awe-history-info">
												<strong><?php echo esc_html( $entry['created_at'] ); ?></strong>
												<span class="awe-history-meta"><?php echo esc_html( implode( ' · ', $meta_parts ) ); ?></span>
											</div>
											<div class="awe-history-action">
												<?php if ( $rolled ) : ?>
													<span class="awe-history-rolled"><?php esc_html_e( 'Rolled Back', 'awe-seo' ); ?></span>
												<?php else : ?>
													<button type="button" class="button button-small awe-rollback-btn" data-batch-id="<?php echo esc_attr( $entry['id'] ); ?>"><?php esc_html_e( 'Rollback Batch', 'awe-seo' ); ?></button>
												<?php endif; ?>
											</div>
										</li>
									<?php endforeach; ?>
								</ul>
								<div id="awe-history-status" class="awe-ai-status is-hidden"></div>
							</div>
						</div>

						<div class="awe-ai-right">
							<div class="awe-ai-card awe-health-card">
								<div class="awe-health-head">
									<div>
										<h2><?php esc_html_e( 'Live Technical SEO Score', 'awe-seo' ); ?></h2>
										<p class="description"><?php esc_html_e( 'Real database & configuration audit across 10 technical checks (0-100).', 'awe-seo' ); ?></p>
									</div>
									<div class="awe-health-actions">
										<span id="awe-health-score-pill" class="awe-health-score-pill <?php echo esc_attr( $score_class ); ?>">
											<?php echo esc_html( $score_val . '/100 · ' . $initial_health['grade'] ); ?>
										</span>
										<button type="button" class="button button-small" id="awe-health-refresh-btn"><?php esc_html_e( 'Refresh Score', 'awe-seo' ); ?></button>
									</div>
								</div>

								<div class="awe-health-bar">
									<div id="awe-health-bar-fill" class="awe-health-bar-fill <?php echo esc_attr( $score_class ); ?>" style="width: <?php echo esc_attr( $score_val ); ?>%;"></div>
								</div>

								<ul id="awe-health-list" class="awe-health-list">
									<?php foreach ( $initial_health['checks'] as $chk ) : ?>
										<?php
										$st = in_array( $chk['status'], [ 'pass', 'warn', 'fail' ], true ) ? $chk['status'] : 'warn';
										?>
										<li class="awe-health-item is-<?php echo esc_attr( $st ); ?>">
											<span class="awe-health-item-top">
												<strong><?php echo esc_html( $chk['label'] ); ?></strong>
												<span class="awe-health-pts"><?php echo esc_html( $chk['points'] . '/' . $chk['max'] ); ?></span>
											</span>
											<span class="awe-health-detail"><?php echo esc_html( $chk['detail'] ); ?></span>
										</li>
									<?php endforeach; ?>
								</ul>
							</div>

							<div class="awe-ai-card awe-preview-card">
								<div class="awe-preview-head">
									<h2><?php esc_html_e( 'Live Changes Preview', 'awe-seo' ); ?></h2>
									<span id="awe-preview-count" class="awe-preview-count is-hidden"></span>
								</div>
								<div id="awe-preview-empty" class="awe-preview-empty">
									<?php esc_html_e( 'Paste your AI-generated JSON on the left and click "Preview Changes" to compare Before vs. After (including Yoast/Rank Math/AIOSEO values), edit titles/descriptions/alts inline, and approve or skip individual rows before saving.', 'awe-seo' ); ?>
								</div>
								<div id="awe-ai-preview-wrap" class="awe-ai-preview-wrap is-hidden"></div>
							</div>
						</div>
					</div>
				</div>

				<!-- Panel F: Safe 1-Click SEO Importer / Migration -->
				<div id="awe-tab-import" class="awe-seo-panel <?php echo 'import' === $active_tab ? 'is-active' : ''; ?>">
					<div class="awe-ai-card awe-import-card">
						<div class="awe-health-head">
							<div>
								<h2><?php esc_html_e( '1-Click SEO Migration (Yoast, Rank Math & AIOSEO)', 'awe-seo' ); ?></h2>
								<p class="description"><?php esc_html_e( 'Safely copy SEO Titles, Meta Descriptions, Canonical URLs, and Noindex flags from your previous SEO plugin into AWE SEO. Non-destructive: your original plugin metadata is never deleted.', 'awe-seo' ); ?></p>
							</div>
							<div class="awe-health-actions">
								<button type="button" class="button button-secondary" id="awe-import-rescan-btn"><?php esc_html_e( 'Rescan Database', 'awe-seo' ); ?></button>
							</div>
						</div>

						<div class="awe-import-options">
							<label>
								<input type="checkbox" id="awe-import-overwrite" value="1" />
								<strong><?php esc_html_e( 'Overwrite existing AWE SEO values', 'awe-seo' ); ?></strong>
								<span class="description"><?php esc_html_e( '(Leave unchecked to only fill empty fields safely.)', 'awe-seo' ); ?></span>
							</label>
						</div>

						<div id="awe-import-grid" class="awe-import-grid">
							<?php foreach ( $import_sources as $src ) : ?>
								<?php $cnt = (int) $src['count']; ?>
								<div class="awe-import-item <?php echo $cnt > 0 ? 'has-data' : ''; ?>" data-source="<?php echo esc_attr( $src['slug'] ); ?>">
									<div class="awe-import-item-head">
										<h3><?php echo esc_html( $src['label'] ); ?></h3>
										<?php
										/* translators: %d: Number of posts containing importable metadata for this SEO plugin. */
										$import_count_label = sprintf( _n( '%d post found', '%d posts found', $cnt, 'awe-seo' ), $cnt );
										?>
										<span class="awe-import-count"><?php echo esc_html( $import_count_label ); ?></span>
									</div>
									<p class="description"><?php esc_html_e( 'Imports SEO Title, Meta Description, Canonical URL, and Noindex state (resolves common title template tags automatically).', 'awe-seo' ); ?></p>
									<?php
									/* translators: %s: Source SEO plugin name (e.g. Yoast SEO, Rank Math SEO). */
									$import_btn_label = sprintf( __( 'Import from %s', 'awe-seo' ), $src['label'] );
									?>
									<button type="button" class="button <?php echo $cnt > 0 ? 'button-primary' : 'button-secondary'; ?> awe-import-run-btn" data-source="<?php echo esc_attr( $src['slug'] ); ?>" <?php disabled( 0 === $cnt ); ?>>
										<?php echo esc_html( $import_btn_label ); ?>
									</button>
								</div>
							<?php endforeach; ?>
						</div>

						<div id="awe-import-status" class="awe-ai-status is-hidden"></div>
					</div>
				</div>
			</div>
			<?php
		}
	}
}

new AWE_SEO_Settings();
