<?php
/**
 * Plugin Name: HJ WhatsApp Tracker
 * Description: Custom WhatsApp floating widget with Zoho CRM tracking before opening chat.
 * Version: 1.0.0
 * Author: Healing Journey
 * Requires at least: 5.8
 * Requires PHP: 7.4
 * Text Domain: hj-whatsapp-tracker
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'HJ_WHATSAPP_TRACKER_VERSION', '1.0.0' );
define( 'HJ_WHATSAPP_TRACKER_FILE', __FILE__ );
define( 'HJ_WHATSAPP_TRACKER_PATH', plugin_dir_path( __FILE__ ) );
define( 'HJ_WHATSAPP_TRACKER_URL', plugin_dir_url( __FILE__ ) );
define( 'HJ_WHATSAPP_TRACKER_OPTION', 'hj_whatsapp_tracker_settings' );
define( 'HJ_WHATSAPP_TRACKER_NONCE_ACTION', 'hj_whatsapp_tracker_track' );

require_once HJ_WHATSAPP_TRACKER_PATH . 'includes/helpers.php';
require_once HJ_WHATSAPP_TRACKER_PATH . 'includes/class-hj-whatsapp-admin.php';
require_once HJ_WHATSAPP_TRACKER_PATH . 'includes/class-hj-whatsapp-zoho.php';
require_once HJ_WHATSAPP_TRACKER_PATH . 'includes/class-hj-whatsapp-tracker.php';

/**
 * Seed default settings on activation.
 *
 * @return void
 */
function hj_whatsapp_tracker_activate() {
	if ( false === get_option( HJ_WHATSAPP_TRACKER_OPTION, false ) ) {
		add_option( HJ_WHATSAPP_TRACKER_OPTION, hj_whatsapp_tracker_get_default_settings(), '', 'no' );
	}
}
register_activation_hook( __FILE__, 'hj_whatsapp_tracker_activate' );

/**
 * Bootstrap the plugin.
 *
 * @return HJ_WhatsApp_Tracker|null
 */
function hj_whatsapp_tracker() {
	static $plugin = null;

	if ( null === $plugin ) {
		if ( ! class_exists( 'HJ_WhatsApp_Tracker' ) ) {
			return null;
		}

		$plugin_class = 'HJ_WhatsApp_Tracker';
		$plugin       = new $plugin_class();
		$plugin->init();
	}

	return $plugin;
}

hj_whatsapp_tracker();