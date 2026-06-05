<?php
/**
 * Cleanup routines for HJ WhatsApp Tracker.
 *
 * @package HJWhatsAppTracker
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

/**
 * Delete plugin options for the active site.
 *
 * @return void
 */
function hj_whatsapp_tracker_delete_options() {
	delete_option( 'hj_whatsapp_tracker_settings' );
}

if ( is_multisite() ) {
	$original_blog_id = get_current_blog_id();
	$site_ids         = get_sites(
		array(
			'fields' => 'ids',
		)
	);

	foreach ( $site_ids as $site_id ) {
		switch_to_blog( (int) $site_id );
		hj_whatsapp_tracker_delete_options();
	}

	switch_to_blog( $original_blog_id );
} else {
	hj_whatsapp_tracker_delete_options();
}