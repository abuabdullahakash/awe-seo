<?php
/**
 * Uninstall handler for AWE SEO.
 * Preserves all SEO settings, post meta, and 301 redirects by default so updates
 * or plugin delete/reinstall cycles never wipe site SEO work unless explicitly enabled.
 *
 * @package AWE_SEO
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

$awe_seo_settings = get_option( 'awe_seo_settings', [] );
if ( ! is_array( $awe_seo_settings ) || empty( $awe_seo_settings['delete_data_on_uninstall'] ) || '1' !== (string) $awe_seo_settings['delete_data_on_uninstall'] ) {
	return;
}

delete_option( 'awe_seo_settings' );
delete_option( 'awe_seo_redirects' );
delete_option( 'awe_seo_batch_history' );

$meta_keys = [
	'_awe_seo_title',
	'_awe_seo_description',
	'_awe_seo_canonical',
	'_awe_seo_og_image',
	'_awe_seo_noindex',
	'_awe_seo_nofollow',
	'_awe_seo_decorative',
];

foreach ( $meta_keys as $meta_key ) {
	delete_post_meta_by_key( $meta_key );
}
