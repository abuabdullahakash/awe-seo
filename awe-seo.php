<?php
/**
 * Plugin Name:       AWE SEO
 * Description:       Zero-bloat WordPress technical SEO plugin with meta tags, Open Graph, JSON-LD Schema, XML sitemap hygiene, redirects, and live SEO audits.
 * Version:           1.6.2
 * Requires at least: 5.8
 * Tested up to:      7.2
 * Requires PHP:      7.4
 * Author:            Abu Abdullah Akash
 * Author URI:        https://www.linkedin.com/in/akash-wpexpert
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       awe-seo
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'AWE_SEO_VERSION', '1.6.2' );
define( 'AWE_SEO_FILE', __FILE__ );
define( 'AWE_SEO_DIR', plugin_dir_path( __FILE__ ) );
define( 'AWE_SEO_URL', plugin_dir_url( __FILE__ ) );
define( 'AWE_SEO_OPTION', 'awe_seo_settings' );
define( 'AWE_SEO_REDIRECTS_OPTION', 'awe_seo_redirects' );
define( 'AWE_SEO_BATCH_HISTORY_OPTION', 'awe_seo_batch_history' );

if ( ! class_exists( 'AWE_SEO' ) ) {

	final class AWE_SEO {

		const MINIMUM_PHP_VERSION = '7.4';

		/**
		 * Request-scoped settings cache.
		 *
		 * @var array|null
		 */
		private static $settings_cache = null;

		/**
		 * Singleton instance.
		 *
		 * @var AWE_SEO|null
		 */
		private static $instance = null;

		public static function instance() {
			if ( null === self::$instance ) {
				self::$instance = new self();
			}
			return self::$instance;
		}

		private function __construct() {
			add_action( 'plugins_loaded', [ $this, 'init' ], 20 );
			add_filter( 'plugin_action_links_' . plugin_basename( AWE_SEO_FILE ), [ $this, 'add_action_links' ] );
			add_filter( 'plugin_row_meta', [ $this, 'open_plugin_links_in_new_tab' ], 10, 2 );
			add_action( 'update_option_' . AWE_SEO_OPTION, [ __CLASS__, 'flush_cache' ] );
			add_action( 'add_option_' . AWE_SEO_OPTION, [ __CLASS__, 'flush_cache' ] );
		}

		/**
		 * Open Author and Visit plugin site links in a new browser tab on plugins.php.
		 *
		 * @param array  $links Existing plugin row meta links.
		 * @param string $file  Current plugin basename.
		 * @return array
		 */
		public function open_plugin_links_in_new_tab( $links, $file ) {
			if ( plugin_basename( AWE_SEO_FILE ) !== $file || ! is_array( $links ) ) {
				return $links;
			}

			foreach ( $links as $index => $link ) {
				if ( is_string( $link ) && false !== strpos( $link, '<a ' ) && false === strpos( $link, 'target=' ) ) {
					$links[ $index ] = str_replace( '<a ', '<a target="_blank" rel="noopener noreferrer" ', $link );
				}
			}

			return $links;
		}

		/**
		 * Activation callback: seed non-destructive defaults.
		 *
		 * @return void
		 */
		public static function activate() {
			if ( false === get_option( AWE_SEO_OPTION, false ) ) {
				add_option( AWE_SEO_OPTION, self::get_defaults(), '', 'yes' );
			}
			if ( false === get_option( AWE_SEO_REDIRECTS_OPTION, false ) ) {
				add_option( AWE_SEO_REDIRECTS_OPTION, [], '', 'yes' );
			}
		}

		/**
		 * Default plugin options.
		 *
		 * @return array
		 */
		public static function get_defaults() {
			return [
				'separator'            => '|',
				'home_title'           => '',
				'home_description'     => '',
				'default_og_image'     => '',
				'schema_type'          => 'organization',
				'schema_name'          => '',
				'schema_logo'          => '',
				'social_profiles'      => '',
				'noindex_search'       => '1',
				'noindex_date'         => '1',
				'noindex_author'       => '0',
				'redirect_attachments' => '1',
				'auto_image_alt'           => '1',
				'smart_desc_fallback'      => '1',
				'delete_data_on_uninstall' => '0',
				'sitemap_exclude_types'    => [],
				'custom_robots_txt'        => '',
				'verify_google'            => '',
				'verify_bing'              => '',
			];
		}

		/**
		 * Get merged settings with request-scoped static caching.
		 *
		 * @return array
		 */
		public static function get_settings() {
			if ( is_array( self::$settings_cache ) ) {
				return self::$settings_cache;
			}

			$saved = get_option( AWE_SEO_OPTION, [] );
			if ( ! is_array( $saved ) ) {
				$saved = [];
			}

			self::$settings_cache = wp_parse_args( $saved, self::get_defaults() );
			return self::$settings_cache;
		}

		/**
		 * Reset cached settings.
		 *
		 * @return void
		 */
		public static function flush_cache() {
			self::$settings_cache = null;
		}

		/**
		 * Upgrade same-host http:// asset URLs to https:// when the site runs on HTTPS.
		 *
		 * @param string $url Input URL.
		 * @return string
		 */
		public static function normalize_scheme( $url ) {
			$url = trim( (string) $url );
			if ( '' === $url ) {
				return '';
			}

			$site_https = is_ssl() || 0 === strpos( (string) home_url( '/' ), 'https://' );
			if ( $site_https && 0 === stripos( $url, 'http://' ) ) {
				$url_host  = strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) );
				$home_host = strtolower( (string) wp_parse_url( home_url( '/' ), PHP_URL_HOST ) );
				if ( '' !== $url_host && $url_host === $home_host ) {
					$url = 'https://' . substr( $url, 7 );
				}
			}

			return $url;
		}

		/**
		 * Resolve WordPress Custom Logo or 512px Site Icon (Favicon) as a fallback image URL.
		 *
		 * @return string
		 */
		public static function get_site_fallback_image_url() {
			$url = '';

			if ( function_exists( 'get_theme_mod' ) && function_exists( 'wp_get_attachment_image_url' ) ) {
				$logo_id = absint( get_theme_mod( 'custom_logo', 0 ) );
				if ( $logo_id > 0 ) {
					$logo_url = wp_get_attachment_image_url( $logo_id, 'full' );
					if ( is_string( $logo_url ) && '' !== $logo_url ) {
						$url = $logo_url;
					}
				}
			}

			if ( '' === $url && function_exists( 'get_site_icon_url' ) ) {
				$icon_url = get_site_icon_url( 512 );
				if ( is_string( $icon_url ) && '' !== $icon_url ) {
					$url = $icon_url;
				}
			}

			$url = self::normalize_scheme( $url );
			return '' !== $url ? esc_url_raw( $url, [ 'http', 'https' ] ) : '';
		}

		/**
		 * Return public indexable post types, excluding internal builder templates.
		 *
		 * @return array
		 */
		public static function get_indexable_post_types() {
			$types = get_post_types( [ 'public' => true ], 'names' );
			if ( ! is_array( $types ) ) {
				return [];
			}

			$excluded = [
				'attachment',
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
				'wp_block',
				'wp_template',
				'wp_template_part',
				'wp_navigation',
			];

			foreach ( $excluded as $internal ) {
				unset( $types[ $internal ] );
			}

			return array_values( (array) apply_filters( 'awe_seo_indexable_post_types', $types ) );
		}

		/**
		 * Detect active third-party SEO plugins to avoid duplicate <head> tags.
		 *
		 * @return string|false Conflicting plugin name or false.
		 */
		public static function detect_conflicting_seo_plugin() {
			$conflicts = [
				'WPSEO_VERSION'               => 'Yoast SEO',
				'RANK_MATH_VERSION'           => 'Rank Math SEO',
				'AIOSEO_VERSION'              => 'All in One SEO',
				'SEOPRESS_VERSION'            => 'SEOPress',
				'SLIM_SEO_VER'                => 'Slim SEO',
				'THE_SEO_FRAMEWORK_VERSION'   => 'The SEO Framework',
			];

			foreach ( $conflicts as $constant => $label ) {
				if ( defined( $constant ) ) {
					return $label;
				}
			}

			return false;
		}

		/**
		 * Initialize plugin components safely.
		 *
		 * @return void
		 */
		public function init() {
			if ( version_compare( PHP_VERSION, self::MINIMUM_PHP_VERSION, '<' ) ) {
				add_action( 'admin_notices', [ $this, 'admin_notice_minimum_php' ] );
				return;
			}

			require_once AWE_SEO_DIR . 'includes/class-settings.php';
			require_once AWE_SEO_DIR . 'includes/class-redirects.php';

			if ( is_admin() ) {
				require_once AWE_SEO_DIR . 'includes/class-meta-box.php';
				require_once AWE_SEO_DIR . 'includes/class-ai-assistant.php';
				require_once AWE_SEO_DIR . 'includes/class-importer.php';
			}

			$conflict = self::detect_conflicting_seo_plugin();
			if ( false !== $conflict ) {
				add_action( 'admin_notices', [ $this, 'admin_notice_seo_conflict' ] );
				return;
			}

			require_once AWE_SEO_DIR . 'includes/class-frontend.php';
			require_once AWE_SEO_DIR . 'includes/class-schema.php';
			require_once AWE_SEO_DIR . 'includes/class-sitemap.php';
		}

		/**
		 * Extract readable text excerpt from public custom post meta (e.g. JetEngine fields) safely.
		 * Excludes private keys and any sensitive credential/token field names.
		 *
		 * @param int $post_id Post ID.
		 * @return string
		 */
		public static function extract_safe_meta_excerpt( $post_id ) {
			$all_meta = get_post_meta( (int) $post_id );
			if ( ! is_array( $all_meta ) || empty( $all_meta ) ) {
				return '';
			}

			$snippets = [];
			foreach ( $all_meta as $key => $values ) {
				if ( ! is_string( $key ) || '' === $key || 0 === strpos( $key, '_' ) ) {
					continue;
				}
				if ( preg_match( '/pass|secret|token|key|auth|nonce|salt|hash|cookie|session|credit|card|smtp|email|phone|license/i', $key ) ) {
					continue;
				}
				if ( ! is_array( $values ) ) {
					continue;
				}

				foreach ( $values as $val ) {
					if ( ! is_string( $val ) || '' === trim( $val ) || is_serialized( $val ) ) {
						continue;
					}
					$clean = wp_strip_all_tags( strip_shortcodes( $val ), true );
					$clean = preg_replace( '/\s+/u', ' ', trim( html_entity_decode( $clean, ENT_QUOTES, 'UTF-8' ) ) );
					if ( strlen( $clean ) < 20 || is_numeric( $clean ) || preg_match( '#^https?://\S+$#i', $clean ) ) {
						continue;
					}
					$snippets[] = $clean;
					if ( count( $snippets ) >= 4 ) {
						break 2;
					}
				}
			}

			if ( empty( $snippets ) ) {
				return '';
			}

			return self::trim_words_chars( implode( ' — ', $snippets ), 220 );
		}

		/**
		 * Trim text cleanly to max length at a word boundary.
		 *
		 * @param string $text   Input text.
		 * @param int    $length Max characters.
		 * @return string
		 */
		public static function trim_words_chars( $text, $length = 155 ) {
			$text = preg_replace( '/\s+/u', ' ', trim( (string) $text ) );
			if ( '' === $text ) {
				return '';
			}

			$strlen_fn = function_exists( 'mb_strlen' ) ? 'mb_strlen' : 'strlen';
			$substr_fn = function_exists( 'mb_substr' ) ? 'mb_substr' : 'substr';

			if ( $strlen_fn( $text ) <= $length ) {
				return $text;
			}

			$cut        = $substr_fn( $text, 0, max( 1, $length - 3 ) );
			$last_space = strrpos( $cut, ' ' );
			if ( false !== $last_space && $last_space > 40 ) {
				$cut = substr( $cut, 0, $last_space );
			}

			return rtrim( $cut, " \t\n\r\0\x0B.,;:" ) . '...';
		}

		/**
		 * Add Settings shortcut link on Plugins page.
		 *
		 * @param array $links Existing action links.
		 * @return array
		 */
		public function add_action_links( $links ) {
			$settings_link = sprintf(
				'<a href="%s">%s</a>',
				esc_url( admin_url( 'options-general.php?page=awe-seo' ) ),
				esc_html__( 'Settings', 'awe-seo' )
			);
			array_unshift( $links, $settings_link );
			return $links;
		}

		/**
		 * Minimum PHP version notice.
		 *
		 * @return void
		 */
		public function admin_notice_minimum_php() {
			$message = sprintf(
				/* translators: 1: Plugin name, 2: Minimum PHP version. */
				esc_html__( '%1$s requires PHP version %2$s or greater.', 'awe-seo' ),
				'<strong>' . esc_html__( 'AWE SEO', 'awe-seo' ) . '</strong>',
				esc_html( self::MINIMUM_PHP_VERSION )
			);
			printf( '<div class="notice notice-warning is-dismissible"><p>%s</p></div>', wp_kses_post( $message ) );
		}

		/**
		 * Notice when another SEO plugin is active.
		 *
		 * @return void
		 */
		public function admin_notice_seo_conflict() {
			if ( ! current_user_can( 'manage_options' ) ) {
				return;
			}

			$conflict = self::detect_conflicting_seo_plugin();
			if ( false === $conflict ) {
				return;
			}

			$message = sprintf(
				/* translators: 1: Conflicting plugin name. */
				esc_html__( 'AWE SEO detected %1$s active on this site. Frontend meta tags, Schema JSON-LD, and XML Sitemap filters have been automatically paused to prevent duplicate SEO tags. Your 301 Redirects remain active.', 'awe-seo' ),
				'<strong>' . esc_html( $conflict ) . '</strong>'
			);
			printf( '<div class="notice notice-warning is-dismissible"><p>%s</p></div>', wp_kses_post( $message ) );
		}
	}
}

register_activation_hook( __FILE__, [ 'AWE_SEO', 'activate' ] );
AWE_SEO::instance();
