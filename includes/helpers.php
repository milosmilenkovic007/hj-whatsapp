<?php
/**
 * Helper functions for HJ WhatsApp Tracker.
 *
 * @package HJWhatsAppTracker
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Return the current default WhatsApp message template.
 *
 * @return string
 */
function hj_whatsapp_tracker_get_default_message_template() {
	return 'Web Source: Healing Journey';
}

/**
 * Return the legacy Joinchat-style default message template.
 *
 * @return string
 */
function hj_whatsapp_tracker_get_legacy_message_template() {
	return "Hi *{SITE}*! I need more info about {TITLE} {URL}\n\n_Sent with Joinchat_";
}

/**
 * Return plugin default settings.
 *
 * @return array<string, string>
 */
function hj_whatsapp_tracker_get_default_settings() {
	return array(
		'phone_number'                => '+90 555 087 91 12',
		'message_template'            => hj_whatsapp_tracker_get_default_message_template(),
		'icon_style'                  => 'whatsapp',
		'use_fixed_image'             => '0',
		'fixed_image_url'             => '',
		'tooltip_text'                => "\xF0\x9F\x92\xAC Need help?",
		'position'                    => 'right',
		'button_delay'                => '1',
		'mobile_only'                 => '0',
		'desktop_behavior'            => 'web',
		'call_to_action'              => "Welcome to Healing Journey \xF0\x9F\x91\x8B\nHow can we help you today?",
		'chat_rich'                   => '0',
		'button_text'                 => 'Open chat',
		'theme_color'                 => '#25d366',
		'theme_text_color'            => 'white',
		'theme_style'                 => 'light',
		'header_mode'                 => 'logo',
		'header_custom_text'          => 'Healing Journey',
		'optin_text'                  => '',
		'optin_required'              => '0',
		'auto_open_enabled'           => '0',
		'auto_open_delay'             => '10',
		'auto_open_pages'             => '2',
		'auto_open_notification'      => '0',
		'zoho_api_domain'            => 'https://www.zohoapis.eu',
		'zoho_access_token'          => '',
		'zoho_refresh_token'         => '',
		'zoho_client_id'             => '',
		'zoho_client_secret'         => '',
		'zoho_module_name'           => 'Leads',
		'zoho_custom_field_api_name' => 'Whatsapp_Message_Source',
	);
}

/**
 * Return merged plugin settings.
 *
 * @return array<string, string>
 */
function hj_whatsapp_tracker_get_settings() {
	$option_name = defined( 'HJ_WHATSAPP_TRACKER_OPTION' ) ? HJ_WHATSAPP_TRACKER_OPTION : 'hj_whatsapp_tracker_settings';
	$settings    = get_option( $option_name, array() );

	if ( ! is_array( $settings ) ) {
		$settings = array();
	}

	$settings = wp_parse_args( $settings, hj_whatsapp_tracker_get_default_settings() );

	if ( hj_whatsapp_tracker_get_legacy_message_template() === (string) $settings['message_template'] ) {
		$settings['message_template'] = hj_whatsapp_tracker_get_default_message_template();
	}

	return $settings;
}

/**
 * Log plugin errors only in debug mode.
 *
 * @param string $message Log message.
 * @param array  $context Optional context.
 * @return void
 */
function hj_whatsapp_tracker_log( $message, $context = array() ) {
	if ( ! defined( 'WP_DEBUG' ) || ! WP_DEBUG ) {
		return;
	}

	$log_message = '[HJ WhatsApp Tracker] ' . $message;

	if ( ! empty( $context ) ) {
		$encoded = wp_json_encode( $context );
		if ( false !== $encoded ) {
			$log_message .= ' ' . $encoded;
		}
	}

	error_log( $log_message );
}

/**
 * Sanitize a phone number for WhatsApp URL usage.
 *
 * @param string $phone Phone number.
 * @return string
 */
function hj_whatsapp_tracker_sanitize_phone( $phone ) {
	return preg_replace( '/[^0-9]/', '', (string) $phone );
}

/**
 * Check whether a stored flag-like setting is truthy.
 *
 * @param mixed $value Raw value.
 * @return bool
 */
function hj_whatsapp_tracker_is_truthy( $value ) {
	if ( is_bool( $value ) ) {
		return $value;
	}

	if ( is_numeric( $value ) ) {
		return (int) $value > 0;
	}

	return in_array( strtolower( trim( (string) $value ) ), array( '1', 'true', 'yes', 'on' ), true );
}

/**
 * Build the target WhatsApp URL.
 *
 * @param string $phone Phone number.
 * @param string $message Optional pre-filled message.
 * @param string $target Preferred target platform.
 * @return string
 */

function hj_whatsapp_tracker_build_whatsapp_url( $phone, $message = '', $target = 'web' ) {
	$phone = hj_whatsapp_tracker_sanitize_phone( $phone );
	$message = trim( (string) $message );
	if ( empty( $phone ) ) {
		return '';
	}

	$base_url = 'mobile' === $target ? 'https://api.whatsapp.com/send' : 'https://web.whatsapp.com/send';
	$query    = array(
		'phone' => $phone,
	);

	if ( '' !== $message ) {
		$query['text'] = $message;
	}

	return add_query_arg( $query, $base_url );
}

/**
 * Build the template variable map used in CTA and message templates.
 *
 * @param array $context Template context.
 * @return array<string, string>
 */
function hj_whatsapp_tracker_get_template_vars( $context = array() ) {
	$context    = is_array( $context ) ? $context : array();
	$site_name  = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
	$home_url   = home_url( '/' );
	$page_title = isset( $context['page_title'] ) ? sanitize_text_field( $context['page_title'] ) : wp_get_document_title();
	$page_url   = isset( $context['page_url'] ) ? esc_url_raw( $context['page_url'] ) : home_url( add_query_arg( array(), $GLOBALS['wp']->request ?? '' ) );

	if ( empty( $page_url ) && function_exists( 'home_url' ) ) {
		$page_url = home_url( add_query_arg( array(), '' ) );
	}

	$page_url = $page_url ? $page_url : $home_url;

	return array(
		'{SITE}'  => $site_name,
		'{TITLE}' => $page_title ? $page_title : $site_name,
		'{HOME}'  => $home_url,
		'{URL}'   => $page_url,
		'{HREF}'  => sprintf( '<a href="%1$s">%1$s</a>', esc_url( $page_url ) ),
	);
}

/**
 * Replace the supported template variables.
 *
 * @param string $template Template text.
 * @param array  $context Template context.
 * @return string
 */
function hj_whatsapp_tracker_replace_template_vars( $template, $context = array() ) {
	$template = (string) $template;
	if ( '' === $template ) {
		return '';
	}

	return strtr( $template, hj_whatsapp_tracker_get_template_vars( $context ) );
}

/**
 * Read a POST value safely.
 *
 * @param string $key Request key.
 * @return string
 */
function hj_whatsapp_tracker_get_request_value( $key ) {
	if ( ! isset( $_POST[ $key ] ) ) {
		return '';
	}

	return (string) wp_unslash( $_POST[ $key ] );
}

/**
 * Normalize source data collected on the frontend.
 *
 * @param array $source_data Raw source data.
 * @return array<string, string>
 */
function hj_whatsapp_tracker_normalize_source_data( $source_data ) {
	$page_url = '';
	if ( ! empty( $source_data['page_url'] ) ) {
		$page_url = esc_url_raw( $source_data['page_url'] );
		if ( empty( $page_url ) ) {
			$page_url = sanitize_text_field( $source_data['page_url'] );
		}
	}

	$referrer = '';
	if ( ! empty( $source_data['referrer'] ) ) {
		$referrer = esc_url_raw( $source_data['referrer'] );
		if ( empty( $referrer ) ) {
			$referrer = sanitize_text_field( $source_data['referrer'] );
		}
	}

	$website_domain = sanitize_text_field( $source_data['website_domain'] ?? '' );
	if ( empty( $website_domain ) && ! empty( $page_url ) ) {
		$parsed_page_url = wp_parse_url( $page_url );
		if ( ! empty( $parsed_page_url['host'] ) ) {
			$website_domain = sanitize_text_field( $parsed_page_url['host'] );
		}
	}

	$referrer_host = '';
	if ( ! empty( $referrer ) ) {
		$parsed_referrer = wp_parse_url( $referrer );
		if ( ! empty( $parsed_referrer['host'] ) ) {
			$referrer_host = sanitize_text_field( $parsed_referrer['host'] );
		} else {
			$referrer_host = sanitize_text_field( $referrer );
		}
	}

	$user_agent = sanitize_textarea_field( $source_data['user_agent'] ?? '' );
	if ( empty( $user_agent ) && ! empty( $_SERVER['HTTP_USER_AGENT'] ) ) {
		$user_agent = sanitize_textarea_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) );
	}

	$client_time = sanitize_text_field( $source_data['client_time'] ?? '' );
	$page_title  = sanitize_text_field( $source_data['page_title'] ?? '' );
	$utm_params  = sanitize_text_field( $source_data['utm_params'] ?? '' );

	return array(
		'website_domain' => $website_domain,
		'page_url'       => $page_url,
		'page_title'     => $page_title,
		'referrer'       => $referrer,
		'referrer_host'  => $referrer_host,
		'utm_params'     => $utm_params,
		'client_time'    => $client_time,
		'server_time'    => gmdate( DATE_ATOM ),
		'user_agent'     => $user_agent,
	);
}

/**
 * Build the source summary string stored in Zoho custom fields.
 *
 * @param array $source_data Normalized source data.
 * @return string
 */
function hj_whatsapp_tracker_build_source_string( $source_data ) {
	$parts = array(
		'Website: ' . ( $source_data['website_domain'] ?: 'unknown' ),
		'Page: ' . ( $source_data['page_url'] ?: 'unknown' ),
		'Title: ' . ( $source_data['page_title'] ?: 'Untitled' ),
		'Referrer: ' . ( $source_data['referrer_host'] ?: 'Direct' ),
		'UTM: ' . ( $source_data['utm_params'] ?: 'none' ),
	);

	return implode( ' | ', $parts );
}

/**
 * Build a more detailed Zoho description field.
 *
 * @param array  $source_data Normalized source data.
 * @param string $event_type Event type.
 * @return string
 */
function hj_whatsapp_tracker_build_description( $source_data, $event_type ) {
	$lines = array(
		'WhatsApp widget event: ' . $event_type,
		'Source summary: ' . hj_whatsapp_tracker_build_source_string( $source_data ),
		'Full page URL: ' . ( $source_data['page_url'] ?: 'unknown' ),
		'Page title: ' . ( $source_data['page_title'] ?: 'Untitled' ),
		'Referrer: ' . ( $source_data['referrer'] ?: 'Direct' ),
		'UTM parameters: ' . ( $source_data['utm_params'] ?: 'none' ),
		'Client time: ' . ( $source_data['client_time'] ?: 'unknown' ),
		'Server time: ' . ( $source_data['server_time'] ?: gmdate( DATE_ATOM ) ),
		'User agent: ' . ( $source_data['user_agent'] ?: 'unknown' ),
	);

	return implode( "\n", $lines );
}

/**
 * Derive the Zoho Accounts base URL from the API domain.
 *
 * @param string $api_domain Zoho API domain.
 * @return string
 */
function hj_whatsapp_tracker_get_zoho_accounts_url( $api_domain ) {
	$clean_domain = esc_url_raw( $api_domain );
	$parsed_url   = wp_parse_url( $clean_domain );

	if ( empty( $parsed_url['host'] ) ) {
		return 'https://accounts.zoho.eu';
	}

	$scheme = ! empty( $parsed_url['scheme'] ) ? $parsed_url['scheme'] : 'https';
	$host   = preg_replace( '/^www\./', '', $parsed_url['host'] );
	$host   = preg_replace( '/^zohoapis\./', 'accounts.zoho.', $host );

	return $scheme . '://' . $host;
}