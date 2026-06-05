<?php
/**
 * Admin settings page for HJ WhatsApp Tracker.
 *
 * @package HJWhatsAppTracker
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Admin settings handler.
 */
class HJ_WhatsApp_Admin {
	/**
	 * Settings option name.
	 *
	 * @var string
	 */
	const OPTION_NAME = 'hj_whatsapp_tracker_settings';

	/**
	 * Register admin hooks.
	 *
	 * @return void
	 */
	public function init() {
		add_action( 'admin_menu', array( $this, 'add_settings_page' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
	}

	/**
	 * Add settings page under Settings.
	 *
	 * @return void
	 */
	public function add_settings_page() {
		add_options_page(
			esc_html__( 'HJ WhatsApp Tracker', 'hj-whatsapp-tracker' ),
			esc_html__( 'HJ WhatsApp Tracker', 'hj-whatsapp-tracker' ),
			'manage_options',
			'hj-whatsapp-tracker',
			array( $this, 'render_settings_page' )
		);
	}

	/**
	 * Register plugin settings.
	 *
	 * @return void
	 */
	public function register_settings() {
		register_setting(
			'hj_whatsapp_tracker_settings_group',
			self::OPTION_NAME,
			array( $this, 'sanitize_settings' )
		);
	}

	/**
	 * Sanitize plugin settings.
	 *
	 * @param array $input Raw settings input.
	 * @return array<string, string>
	 */
	public function sanitize_settings( $input ) {
		$current_settings = hj_whatsapp_tracker_get_settings();
		$input            = is_array( $input ) ? $input : array();

		$sanitized = array(
			'phone_number'                => hj_whatsapp_tracker_sanitize_phone( $input['phone_number'] ?? $current_settings['phone_number'] ),
			'zoho_api_domain'            => untrailingslashit( esc_url_raw( $input['zoho_api_domain'] ?? $current_settings['zoho_api_domain'] ) ),
			'zoho_access_token'          => trim( sanitize_textarea_field( $input['zoho_access_token'] ?? $current_settings['zoho_access_token'] ) ),
			'zoho_refresh_token'         => trim( sanitize_textarea_field( $input['zoho_refresh_token'] ?? $current_settings['zoho_refresh_token'] ) ),
			'zoho_client_id'             => trim( sanitize_textarea_field( $input['zoho_client_id'] ?? $current_settings['zoho_client_id'] ) ),
			'zoho_client_secret'         => trim( sanitize_textarea_field( $input['zoho_client_secret'] ?? $current_settings['zoho_client_secret'] ) ),
			'zoho_module_name'           => sanitize_text_field( $input['zoho_module_name'] ?? $current_settings['zoho_module_name'] ),
			'zoho_custom_field_api_name' => preg_replace( '/[^A-Za-z0-9_]/', '', sanitize_text_field( $input['zoho_custom_field_api_name'] ?? $current_settings['zoho_custom_field_api_name'] ) ),
		);

		if ( empty( $sanitized['phone_number'] ) ) {
			$sanitized['phone_number'] = hj_whatsapp_tracker_get_default_settings()['phone_number'];
		}

		if ( empty( $sanitized['zoho_api_domain'] ) ) {
			$sanitized['zoho_api_domain'] = hj_whatsapp_tracker_get_default_settings()['zoho_api_domain'];
		}

		if ( empty( $sanitized['zoho_module_name'] ) ) {
			$sanitized['zoho_module_name'] = hj_whatsapp_tracker_get_default_settings()['zoho_module_name'];
		}

		if ( empty( $sanitized['zoho_custom_field_api_name'] ) ) {
			$sanitized['zoho_custom_field_api_name'] = hj_whatsapp_tracker_get_default_settings()['zoho_custom_field_api_name'];
		}

		return $sanitized;
	}

	/**
	 * Render the plugin settings page.
	 *
	 * @return void
	 */
	public function render_settings_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$settings = hj_whatsapp_tracker_get_settings();
		?>
		<div class="wrap">
			<h1><?php echo esc_html__( 'HJ WhatsApp Tracker', 'hj-whatsapp-tracker' ); ?></h1>
			<p><?php echo esc_html__( 'Configure the WhatsApp widget and the Zoho CRM credentials used by the tracking request.', 'hj-whatsapp-tracker' ); ?></p>

			<form action="options.php" method="post">
				<?php settings_fields( 'hj_whatsapp_tracker_settings_group' ); ?>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row">
							<label for="hj-phone-number"><?php echo esc_html__( 'WhatsApp phone number', 'hj-whatsapp-tracker' ); ?></label>
						</th>
						<td>
							<input id="hj-phone-number" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[phone_number]" type="text" class="regular-text" value="<?php echo esc_attr( $settings['phone_number'] ); ?>" autocomplete="off" />
							<p class="description"><?php echo esc_html__( 'Digits only. This number is used to build the WhatsApp Web URL.', 'hj-whatsapp-tracker' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<label for="hj-zoho-api-domain"><?php echo esc_html__( 'Zoho CRM API domain', 'hj-whatsapp-tracker' ); ?></label>
						</th>
						<td>
							<input id="hj-zoho-api-domain" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[zoho_api_domain]" type="url" class="regular-text code" value="<?php echo esc_attr( $settings['zoho_api_domain'] ); ?>" autocomplete="off" />
							<p class="description"><?php echo esc_html__( 'Default: https://www.zohoapis.eu', 'hj-whatsapp-tracker' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<label for="hj-zoho-access-token"><?php echo esc_html__( 'Zoho OAuth access token', 'hj-whatsapp-tracker' ); ?></label>
						</th>
						<td>
							<input id="hj-zoho-access-token" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[zoho_access_token]" type="password" class="regular-text code" value="<?php echo esc_attr( $settings['zoho_access_token'] ); ?>" autocomplete="new-password" />
							<p class="description"><?php echo esc_html__( 'Used immediately when valid. The plugin refreshes it automatically when Zoho returns an expired-token response.', 'hj-whatsapp-tracker' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<label for="hj-zoho-refresh-token"><?php echo esc_html__( 'Zoho refresh token', 'hj-whatsapp-tracker' ); ?></label>
						</th>
						<td>
							<input id="hj-zoho-refresh-token" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[zoho_refresh_token]" type="password" class="regular-text code" value="<?php echo esc_attr( $settings['zoho_refresh_token'] ); ?>" autocomplete="new-password" />
						</td>
					</tr>
					<tr>
						<th scope="row">
							<label for="hj-zoho-client-id"><?php echo esc_html__( 'Zoho client ID', 'hj-whatsapp-tracker' ); ?></label>
						</th>
						<td>
							<input id="hj-zoho-client-id" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[zoho_client_id]" type="password" class="regular-text code" value="<?php echo esc_attr( $settings['zoho_client_id'] ); ?>" autocomplete="new-password" />
						</td>
					</tr>
					<tr>
						<th scope="row">
							<label for="hj-zoho-client-secret"><?php echo esc_html__( 'Zoho client secret', 'hj-whatsapp-tracker' ); ?></label>
						</th>
						<td>
							<input id="hj-zoho-client-secret" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[zoho_client_secret]" type="password" class="regular-text code" value="<?php echo esc_attr( $settings['zoho_client_secret'] ); ?>" autocomplete="new-password" />
						</td>
					</tr>
					<tr>
						<th scope="row">
							<label for="hj-zoho-module-name"><?php echo esc_html__( 'Zoho module name', 'hj-whatsapp-tracker' ); ?></label>
						</th>
						<td>
							<input id="hj-zoho-module-name" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[zoho_module_name]" type="text" class="regular-text" value="<?php echo esc_attr( $settings['zoho_module_name'] ); ?>" autocomplete="off" />
							<p class="description"><?php echo esc_html__( 'Default: Leads. Other modules are supported only if they accept the same field names used in the request payload.', 'hj-whatsapp-tracker' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<label for="hj-zoho-custom-field"><?php echo esc_html__( 'Zoho custom field API name', 'hj-whatsapp-tracker' ); ?></label>
						</th>
						<td>
							<input id="hj-zoho-custom-field" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[zoho_custom_field_api_name]" type="text" class="regular-text code" value="<?php echo esc_attr( $settings['zoho_custom_field_api_name'] ); ?>" autocomplete="off" />
							<p class="description"><?php echo esc_html__( 'Example: Whatsapp_Message_Source', 'hj-whatsapp-tracker' ); ?></p>
						</td>
					</tr>
				</table>

				<?php submit_button(); ?>
			</form>
		</div>
		<?php
	}
}