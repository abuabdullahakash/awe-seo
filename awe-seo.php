<?php
/**
 * Plugin Name:       AWE SEO
 * Description:       Zero-bloat technical SEO engine for WordPress — custom meta titles & descriptions, auto-excerpts, Open Graph & Twitter Cards, JSON-LD Schema, native XML Sitemap hygiene, and a 301 Redirect Manager.
 * Version:           1.0.0
 * Requires at least: 5.8
 * Tested up to:      7.2
 * Requires PHP:      7.4
 * Author:            Abu Abdullah Akash
 * Author URI:        https://www.linkedin.com/in/akash-wpexpert
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       awe-seo
 * Domain Path:       /languages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'AWE_SEO_VERSION', '1.0.0' );
define( 'AWE_SEO_FILE', __FILE__ );
define( 'AWE_SEO_DIR', plugin_dir_path( __FILE__ ) );
define( 'AWE_SEO_URL', plugin_dir_url( __FILE__ ) );
define( 'AWE_SEO_OPTION', 'awe_seo_settings' );
define( 'AWE_SEO_REDIRECTS_OPTION', 'awe_seo_redirects' );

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
			add_action( 'init', [ $this, 'load_textdomain' ] );
			add_action( 'plugins_loaded', [ $this, 'init' ], 20 );
			add_filter( 'plugin_action_links_' . plugin_basename( AWE_SEO_FILE ), [ $this, 'add_action_links' ] );
			add_action( 'update_option_' . AWE_SEO_OPTION, [ __CLASS__, 'flush_cache' ] );
			add_action( 'add_option_' . AWE_SEO_OPTION, [ __CLASS__, 'flush_cache' ] );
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
				add_option( AWE_SEO_REDIRECTS_OPTION, [], '', 'no' );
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
				'verify_google'        => '',
				'verify_bing'          => '',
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
		 * Load translations.
		 *
		 * @return void
		 */
		public function load_textdomain() {
			load_plugin_textdomain(
				'awe-seo',
				false,
				dirname( plugin_basename( AWE_SEO_FILE ) ) . '/languages'
			);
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
