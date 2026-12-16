<?php
/**
 * Uninstall: remove the plugin's options.
 *
 * Courier, tracking number and language saved on orders are kept: they are
 * part of the order history and other tools may use them.
 *
 * @package AsimSaleem\WooOrderStatusSms
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

/**
 * Delete the options of the current site.
 *
 * @return void
 */
function wosst_uninstall_site() {
	$options = array(
		'wosst_templates',
		'wosst_status_map',
		'wosst_default_language',
		'wosst_country_code',
		'wosst_support_phone',
		'wosst_cod_first',
		'wosst_log_notes',
	);
	foreach ( $options as $option ) {
		delete_option( $option );
	}
}

if ( is_multisite() ) {
	$wosst_site_ids = get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	);
	foreach ( $wosst_site_ids as $wosst_site_id ) {
		switch_to_blog( (int) $wosst_site_id );
		wosst_uninstall_site();
		restore_current_blog();
	}
} else {
	wosst_uninstall_site();
}
