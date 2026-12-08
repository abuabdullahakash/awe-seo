<?php
/**
 * Safe 301/302 Redirect Manager and Thin Attachment Page Redirects.
 *
 * @package AWE_SEO
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'AWE_SEO_Redirects' ) ) {

	class AWE_SEO_Redirects {

		public function __construct() {
			add_action( 'template_redirect', [ $this, 'maybe_redirect' ], 1 );
			add_action( 'admin_post_awe_seo_save_redirects', [ $this, 'handle_save' ] );
		}

		/**
		 * Normalize a request path consistently for matching and loop checks.
		 *
		 * @param string $raw Path or URL.
		 * @return string
		 */
		public static function normalize_path( $raw ) {
			$raw = preg_replace( '/[\x00-\x1F\x7F]/', '', trim( (string) $raw ) );
			if ( '' === $raw ) {
				return '';
			}

			$path = wp_parse_url( $raw, PHP_URL_PATH );
			if ( ! is_string( $path ) || '' === $path ) {
				$path = $raw;
			}

			$path = '/' . ltrim( $path, '/' );
			if ( '/' !== $path ) {
				$path = untrailingslashit( $path );
			}

			return strtolower( $path );
		}

		/**
		 * Sanitize redirect matrix rows from admin POST payload.
		 *
		 * @param array $raw Array with 'from', 'to', and 'code' lists.
		 * @return array Clean list of [from, to, code].
		 */
		public static function sanitize_rules( $raw ) {
			if ( ! is_array( $raw ) || empty( $raw['from'] ) || ! is_array( $raw['from'] ) ) {
				return [];
			}

			$from_list = array_values( $raw['from'] );
			$to_list   = isset( $raw['to'] ) && is_array( $raw['to'] ) ? array_values( $raw['to'] ) : [];
			$code_list = isset( $raw['code'] ) && is_array( $raw['code'] ) ? array_values( $raw['code'] ) : [];

			$seen  = [];
			$rules = [];

			foreach ( $from_list as $idx => $raw_from ) {
				$from = self::normalize_path( wp_unslash( (string) $raw_from ) );
				$to   = self::sanitize_target( isset( $to_list[ $idx ] ) ? wp_unslash( (string) $to_list[ $idx ] ) : '' );
				$code = isset( $code_list[ $idx ] ) ? absint( $code_list[ $idx ] ) : 301;
				$code = in_array( $code, [ 301, 302 ], true ) ? $code : 301;

				if ( '' === $from || '' === $to ) {
					continue;
				}

				// Never allow redirecting root homepage globally or creating a self-loop.
				if ( '/' === $from || self::is_self_loop( $from, $to ) ) {
					continue;
				}

				if ( isset( $seen[ $from ] ) ) {
					continue;
				}

				$seen[ $from ] = true;
				$rules[]       = [
					'from' => $from,
					'to'   => $to,
					'code' => $code,
				];
			}

			return $rules;
		}

		/**
		 * Validate redirect target (relative /path or safe HTTP(S) URL).
		 *
		 * @param string $raw Raw target string.
		 * @return string
		 */
		public static function sanitize_target( $raw ) {
			$raw = preg_replace( '/[\x00-\x1F\x7F]/', '', trim( (string) $raw ) );
			if ( '' === $raw ) {
				return '';
			}

			// Explicitly block non-HTTP schemes like javascript:, data:, vbscript:.
			if ( 0 === strpos( $raw, '/' ) ) {
				if ( 0 === strpos( $raw, '//' ) ) {
					return '';
				}
				return esc_url_raw( $raw );
			}

			$scheme = strtolower( (string) wp_parse_url( $raw, PHP_URL_SCHEME ) );
			if ( ! in_array( $scheme, [ 'http', 'https' ], true ) ) {
				return '';
			}

			$clean = esc_url_raw( $raw, [ 'http', 'https' ] );
			return wp_http_validate_url( $clean ) ? $clean : '';
		}

		/**
		 * Check if source path and target resolve to the exact same path on this site.
		 *
		 * @param string $from Normalized source path.
		 * @param string $to   Sanitized target.
		 * @return bool
		 */
		private static function is_self_loop( $from, $to ) {
			if ( 0 === strpos( $to, '/' ) ) {
				return self::normalize_path( $to ) === $from;
			}

			$home_host   = strtolower( (string) wp_parse_url( home_url( '/' ), PHP_URL_HOST ) );
			$target_host = strtolower( (string) wp_parse_url( $to, PHP_URL_HOST ) );

			if ( $home_host === $target_host ) {
				return self::normalize_path( $to ) === $from;
			}

			return false;
		}

		/**
		 * Handle secure redirect table submission from Settings -> AWE SEO -> 301 Redirects.
		 *
		 * @return void
		 */
		public function handle_save() {
			check_admin_referer( 'awe_seo_save_redirects', 'awe_seo_redirects_nonce' );

			if ( ! current_user_can( 'manage_options' ) ) {
				wp_die( esc_html__( 'Unauthorized access.', 'awe-seo' ), 403 );
			}

			$raw_rules = isset( $_POST['awe_redirects'] ) && is_array( $_POST['awe_redirects'] ) ? $_POST['awe_redirects'] : []; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			$clean     = self::sanitize_rules( $raw_rules );

			update_option( AWE_SEO_REDIRECTS_OPTION, $clean, 'no' );

			$redirect_url = add_query_arg(
				[
					'page'            => 'awe-seo',
					'tab'             => 'redirects',
					'redirects_saved' => '1',
				],
				admin_url( 'options-general.php' )
			);

			wp_safe_redirect( $redirect_url );
			exit;
		}

		/**
		 * Execute configured redirects and attachment redirects on frontend requests.
		 *
		 * @return void
		 */
		public function maybe_redirect() {
			if ( is_admin() || wp_doing_ajax() || wp_doing_cron() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
				return;
			}

			$rules = get_option( AWE_SEO_REDIRECTS_OPTION, [] );
			if ( is_array( $rules ) && ! empty( $rules ) && isset( $_SERVER['REQUEST_URI'] ) ) {
				$request_uri = sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) );
				$req_path    = self::normalize_path( $request_uri );

				if ( '' !== $req_path && '/' !== $req_path ) {
					foreach ( $rules as $rule ) {
						if ( empty( $rule['from'] ) || empty( $rule['to'] ) ) {
							continue;
						}

						if ( $rule['from'] !== $req_path ) {
							continue;
						}

						$target = self::sanitize_target( $rule['to'] );
						if ( '' === $target ) {
							continue;
						}

						$target_url = ( 0 === strpos( $target, '/' ) ) ? home_url( $target ) : $target;
						$status     = ( isset( $rule['code'] ) && 302 === (int) $rule['code'] ) ? 302 : 301;

						if ( self::normalize_path( $target_url ) === $req_path && strtolower( (string) wp_parse_url( $target_url, PHP_URL_HOST ) ) === strtolower( (string) wp_parse_url( home_url( '/' ), PHP_URL_HOST ) ) ) {
							continue;
						}

						wp_redirect( $target_url, $status, 'AWE SEO' ); // phpcs:ignore WordPress.Security.SafeRedirect.wp_redirect_wp_redirect -- Admin-validated external/internal target URLs.
						exit;
					}
				}
			}

			$settings = AWE_SEO::get_settings();
			if ( '1' === $settings['redirect_attachments'] && is_attachment() ) {
				global $post;
				$target = ( $post instanceof WP_Post && $post->post_parent > 0 && 'publish' === get_post_status( $post->post_parent ) )
					? get_permalink( $post->post_parent )
					: home_url( '/' );

				if ( $target ) {
					wp_safe_redirect( $target, 301, 'AWE SEO' );
					exit;
				}
			}
		}
	}
}

new AWE_SEO_Redirects();
