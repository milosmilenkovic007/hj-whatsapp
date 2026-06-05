<?php
/**
 * Zoho CRM API integration for HJ WhatsApp Tracker.
 *
 * @package HJWhatsAppTracker
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Handles Zoho CRM API requests.
 */
class HJ_WhatsApp_Zoho {
	/**
	 * Settings option name.
	 *
	 * @var string
	 */
	const OPTION_NAME = 'hj_whatsapp_tracker_settings';

	/**
	 * Settings array.
	 *
	 * @var array<string, string>
	 */
	protected $settings = array();

	/**
	 * Constructor.
	 *
	 * @param array $settings Optional settings override.
	 */
	public function __construct( $settings = array() ) {
		$this->settings = ! empty( $settings ) ? $settings : hj_whatsapp_tracker_get_settings();
	}

	/**
	 * Create the Zoho record for the WhatsApp click.
	 *
	 * @param array $source_data Normalized source data.
	 * @return array|WP_Error
	 */
	public function send_tracking( $source_data ) {
		$settings = $this->get_settings();

		if ( empty( $settings['zoho_access_token'] ) && empty( $settings['zoho_refresh_token'] ) ) {
			return new WP_Error( 'hj_whatsapp_missing_zoho_credentials', 'Zoho credentials are not configured.' );
		}

		$module_name       = sanitize_text_field( $settings['zoho_module_name'] );
		$custom_field_name = sanitize_text_field( $settings['zoho_custom_field_api_name'] );
		$source_string     = hj_whatsapp_tracker_build_source_string( $source_data );

		$record = array(
			'Last_Name'   => 'WhatsApp Website Visitor',
			'Lead_Source' => 'Website WhatsApp',
			'Description' => hj_whatsapp_tracker_build_description( $source_data, 'open_chat' ),
		);

		if ( ! empty( $custom_field_name ) ) {
			$record[ $custom_field_name ] = $source_string;
		}

		return $this->create_record( $module_name, $record );
	}

	/**
	 * Return current settings.
	 *
	 * @return array<string, string>
	 */
	protected function get_settings() {
		if ( empty( $this->settings ) ) {
			$this->settings = hj_whatsapp_tracker_get_settings();
		}

		return $this->settings;
	}

	/**
	 * Persist an updated setting value.
	 *
	 * @param string $key Setting key.
	 * @param string $value Setting value.
	 * @return void
	 */
	protected function persist_setting( $key, $value ) {
		$settings         = $this->get_settings();
		$settings[ $key ] = $value;
		$this->settings   = $settings;

		update_option( self::OPTION_NAME, $settings );
	}

	/**
	 * Create a record in Zoho CRM.
	 *
	 * @param string $module_name Module name.
	 * @param array  $record Record payload.
	 * @return array|WP_Error
	 */
	protected function create_record( $module_name, $record ) {
		$settings   = $this->get_settings();
		$api_domain = untrailingslashit( esc_url_raw( $settings['zoho_api_domain'] ) );
		$module     = ! empty( $module_name ) ? $module_name : 'Leads';
		$endpoint   = $api_domain . '/crm/v2/' . rawurlencode( $module );

		return $this->post_json( $endpoint, array( 'data' => array( $record ) ) );
	}

	/**
	 * Send a JSON POST request to Zoho CRM.
	 *
	 * @param string $url Endpoint URL.
	 * @param array  $payload Request payload.
	 * @param bool   $allow_retry Whether token refresh retry is allowed.
	 * @return array|WP_Error
	 */
	protected function post_json( $url, $payload, $allow_retry = true ) {
		$token = $this->get_access_token();

		if ( is_wp_error( $token ) ) {
			return $token;
		}

		$response = wp_remote_post(
			$url,
			array(
				'timeout' => 20,
				'headers' => array(
					'Authorization' => 'Zoho-oauthtoken ' . $token,
					'Content-Type'  => 'application/json',
				),
				'body'    => wp_json_encode( $payload ),
			)
		);

		if ( is_wp_error( $response ) ) {
			hj_whatsapp_tracker_log(
				'Zoho request failed.',
				array(
					'error' => $response->get_error_message(),
					'url'   => $url,
				)
			);

			return $response;
		}

		$status_code = (int) wp_remote_retrieve_response_code( $response );
		$body        = wp_remote_retrieve_body( $response );
		$decoded     = json_decode( $body, true );

		if ( $allow_retry && $this->response_requires_token_refresh( $status_code, $decoded ) ) {
			$refreshed_token = $this->refresh_access_token();

			if ( is_wp_error( $refreshed_token ) ) {
				return $refreshed_token;
			}

			return $this->post_json( $url, $payload, false );
		}

		if ( $status_code < 200 || $status_code >= 300 ) {
			hj_whatsapp_tracker_log(
				'Zoho returned a non-success response.',
				array(
					'status_code' => $status_code,
					'body'        => $decoded,
				)
			);

			return new WP_Error( 'hj_whatsapp_zoho_api_error', 'Zoho CRM rejected the request.', $decoded );
		}

		if ( empty( $decoded['data'][0]['status'] ) || 'success' !== strtolower( $decoded['data'][0]['status'] ) ) {
			hj_whatsapp_tracker_log(
				'Zoho response did not include a success status.',
				array(
					'body' => $decoded,
				)
			);

			return new WP_Error( 'hj_whatsapp_zoho_unexpected_response', 'Zoho CRM returned an unexpected response.', $decoded );
		}

		return $decoded;
	}

	/**
	 * Return the access token or refresh it when missing.
	 *
	 * @return string|WP_Error
	 */
	protected function get_access_token() {
		$settings = $this->get_settings();

		if ( ! empty( $settings['zoho_access_token'] ) ) {
			return $settings['zoho_access_token'];
		}

		if ( empty( $settings['zoho_refresh_token'] ) ) {
			return new WP_Error( 'hj_whatsapp_missing_access_token', 'Missing Zoho access token and refresh token.' );
		}

		return $this->refresh_access_token();
	}

	/**
	 * Refresh the Zoho access token.
	 *
	 * @return string|WP_Error
	 */
	public function refresh_access_token() {
		$settings = $this->get_settings();

		if ( empty( $settings['zoho_refresh_token'] ) || empty( $settings['zoho_client_id'] ) || empty( $settings['zoho_client_secret'] ) ) {
			return new WP_Error( 'hj_whatsapp_missing_refresh_credentials', 'Missing Zoho refresh token credentials.' );
		}

		$token_endpoint = untrailingslashit( hj_whatsapp_tracker_get_zoho_accounts_url( $settings['zoho_api_domain'] ) ) . '/oauth/v2/token';

		$response = wp_remote_post(
			$token_endpoint,
			array(
				'timeout' => 20,
				'body'    => array(
					'refresh_token' => $settings['zoho_refresh_token'],
					'client_id'     => $settings['zoho_client_id'],
					'client_secret' => $settings['zoho_client_secret'],
					'grant_type'    => 'refresh_token',
				),
			)
		);

		if ( is_wp_error( $response ) ) {
			hj_whatsapp_tracker_log(
				'Zoho token refresh request failed.',
				array(
					'error' => $response->get_error_message(),
				)
			);

			return $response;
		}

		$body    = wp_remote_retrieve_body( $response );
		$decoded = json_decode( $body, true );

		if ( empty( $decoded['access_token'] ) ) {
			hj_whatsapp_tracker_log(
				'Zoho token refresh did not return an access token.',
				array(
					'body' => $decoded,
				)
			);

			return new WP_Error( 'hj_whatsapp_refresh_failed', 'Zoho did not return a refreshed access token.', $decoded );
		}

		$this->persist_setting( 'zoho_access_token', sanitize_textarea_field( $decoded['access_token'] ) );

		if ( ! empty( $decoded['refresh_token'] ) ) {
			$this->persist_setting( 'zoho_refresh_token', sanitize_textarea_field( $decoded['refresh_token'] ) );
		}

		return $this->settings['zoho_access_token'];
	}

	/**
	 * Exchange a Zoho OAuth authorization code for tokens.
	 *
	 * @param string $authorization_code OAuth authorization code.
	 * @param string $redirect_uri Redirect URI used during authorization.
	 * @return array|WP_Error
	 */
	public function exchange_auth_code( $authorization_code, $redirect_uri ) {
		$settings = $this->get_settings();

		if ( empty( $settings['zoho_client_id'] ) || empty( $settings['zoho_client_secret'] ) ) {
			return new WP_Error( 'hj_whatsapp_missing_oauth_credentials', 'Missing Zoho OAuth client credentials.' );
		}

		$token_endpoint = untrailingslashit( hj_whatsapp_tracker_get_zoho_accounts_url( $settings['zoho_api_domain'] ) ) . '/oauth/v2/token';

		$response = wp_remote_post(
			$token_endpoint,
			array(
				'timeout' => 20,
				'body'    => array(
					'grant_type'    => 'authorization_code',
					'code'          => $authorization_code,
					'client_id'     => $settings['zoho_client_id'],
					'client_secret' => $settings['zoho_client_secret'],
					'redirect_uri'  => $redirect_uri,
				),
			)
		);

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$body    = wp_remote_retrieve_body( $response );
		$decoded = json_decode( $body, true );

		if ( empty( $decoded['access_token'] ) ) {
			return new WP_Error( 'hj_whatsapp_auth_code_exchange_failed', 'Zoho did not return an access token.', $decoded );
		}

		$this->persist_setting( 'zoho_access_token', sanitize_textarea_field( $decoded['access_token'] ) );

		if ( ! empty( $decoded['refresh_token'] ) ) {
			$this->persist_setting( 'zoho_refresh_token', sanitize_textarea_field( $decoded['refresh_token'] ) );
		}

		return $decoded;
	}

	/**
	 * Return the current connection status for the Integration tab.
	 *
	 * @return array<string, string>
	 */
	public function get_connection_status() {
		$settings = $this->get_settings();

		if ( empty( $settings['zoho_api_domain'] ) ) {
			return array(
				'state'       => 'missing-domain',
				'label'       => 'Missing API domain',
				'description' => 'Set the Zoho CRM API domain before authenticating or testing the integration.',
			);
		}

		if ( empty( $settings['zoho_access_token'] ) && empty( $settings['zoho_refresh_token'] ) ) {
			return array(
				'state'       => 'not-connected',
				'label'       => 'Not connected',
				'description' => 'Authenticate with Zoho CRM or paste existing tokens to connect this plugin.',
			);
		}

		$endpoint = untrailingslashit( esc_url_raw( $settings['zoho_api_domain'] ) ) . '/crm/v2/org';
		$result   = $this->get_json( $endpoint );

		if ( is_wp_error( $result ) ) {
			return array(
				'state'       => 'error',
				'label'       => 'Connection failed',
				'description' => $result->get_error_message(),
			);
		}

		$org_name = '';
		if ( ! empty( $result['org'][0]['company_name'] ) ) {
			$org_name = sanitize_text_field( $result['org'][0]['company_name'] );
		}

		return array(
			'state'       => 'connected',
			'label'       => 'Connected',
			'description' => $org_name ? sprintf( 'Connected to Zoho CRM org: %s.', $org_name ) : 'Zoho CRM credentials are valid and the integration is connected.',
		);
	}

	/**
	 * Send a JSON GET request to Zoho CRM.
	 *
	 * @param string $url Endpoint URL.
	 * @param bool   $allow_retry Whether token refresh retry is allowed.
	 * @return array|WP_Error
	 */
	protected function get_json( $url, $allow_retry = true ) {
		$token = $this->get_access_token();

		if ( is_wp_error( $token ) ) {
			return $token;
		}

		$response = wp_remote_get(
			$url,
			array(
				'timeout' => 20,
				'headers' => array(
					'Authorization' => 'Zoho-oauthtoken ' . $token,
				),
			)
		);

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$status_code = (int) wp_remote_retrieve_response_code( $response );
		$body        = wp_remote_retrieve_body( $response );
		$decoded     = json_decode( $body, true );

		if ( $allow_retry && $this->response_requires_token_refresh( $status_code, $decoded ) ) {
			$refreshed_token = $this->refresh_access_token();

			if ( is_wp_error( $refreshed_token ) ) {
				return $refreshed_token;
			}

			return $this->get_json( $url, false );
		}

		if ( $status_code < 200 || $status_code >= 300 ) {
			return new WP_Error( 'hj_whatsapp_zoho_get_error', 'Zoho CRM rejected the connection test request.', $decoded );
		}

		return is_array( $decoded ) ? $decoded : array();
	}

	/**
	 * Check whether the response indicates an expired token.
	 *
	 * @param int   $status_code HTTP status code.
	 * @param array $decoded Decoded response body.
	 * @return bool
	 */
	protected function response_requires_token_refresh( $status_code, $decoded ) {
		if ( 401 === $status_code ) {
			return true;
		}

		if ( empty( $decoded['code'] ) ) {
			return false;
		}

		return 'INVALID_TOKEN' === strtoupper( (string) $decoded['code'] );
	}
}