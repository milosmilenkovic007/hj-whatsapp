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
	 * Top-level menu slug.
	 *
	 * @var string
	 */
	const MENU_SLUG = 'hj-whatsapp-tracker';

	/**
	 * Settings group name.
	 *
	 * @var string
	 */
	const SETTINGS_GROUP = 'hj_whatsapp_tracker_settings_group';

	/**
	 * Settings errors group.
	 *
	 * @var string
	 */
	const SETTINGS_ERRORS = 'hj_whatsapp_tracker_messages';

	/**
	 * User meta key used to store the Zoho OAuth state.
	 *
	 * @var string
	 */
	const OAUTH_STATE_META = '_hj_whatsapp_zoho_oauth_state';

	/**
	 * Register admin hooks.
	 *
	 * @return void
	 */
	public function init() {
		add_action( 'admin_menu', array( $this, 'add_settings_page' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_init', array( $this, 'maybe_handle_zoho_callback' ) );
		add_action( 'admin_post_hj_whatsapp_zoho_start_auth', array( $this, 'handle_zoho_start_auth' ) );
	}

	/**
	 * Add a top-level HJ WhatsApp menu and Settings submenu.
	 *
	 * @return void
	 */
	public function add_settings_page() {
		add_menu_page(
			esc_html__( 'HJ WhatsApp', 'hj-whatsapp-tracker' ),
			esc_html__( 'HJ WhatsApp', 'hj-whatsapp-tracker' ),
			'manage_options',
			self::MENU_SLUG,
			array( $this, 'render_settings_page' ),
			'dashicons-format-chat',
			58
		);

		add_submenu_page(
			self::MENU_SLUG,
			esc_html__( 'Settings', 'hj-whatsapp-tracker' ),
			esc_html__( 'Settings', 'hj-whatsapp-tracker' ),
			'manage_options',
			self::MENU_SLUG,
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
			self::SETTINGS_GROUP,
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
			'message_template'            => sanitize_textarea_field( $input['message_template'] ?? $current_settings['message_template'] ),
			'icon_style'                  => $this->sanitize_choice( $input['icon_style'] ?? $current_settings['icon_style'], array( 'whatsapp', 'message' ), 'whatsapp' ),
			'use_fixed_image'             => $this->sanitize_checkbox( $input['use_fixed_image'] ?? $current_settings['use_fixed_image'] ),
			'fixed_image_url'             => esc_url_raw( $input['fixed_image_url'] ?? $current_settings['fixed_image_url'] ),
			'tooltip_text'                => sanitize_text_field( $input['tooltip_text'] ?? $current_settings['tooltip_text'] ),
			'position'                    => $this->sanitize_choice( $input['position'] ?? $current_settings['position'], array( 'left', 'right' ), 'right' ),
			'button_delay'                => (string) max( -1, (int) ( $input['button_delay'] ?? $current_settings['button_delay'] ) ),
			'mobile_only'                 => $this->sanitize_checkbox( $input['mobile_only'] ?? $current_settings['mobile_only'] ),
			'desktop_behavior'            => $this->sanitize_choice( $input['desktop_behavior'] ?? $current_settings['desktop_behavior'], array( 'qr', 'web' ), 'web' ),
			'call_to_action'              => sanitize_textarea_field( $input['call_to_action'] ?? $current_settings['call_to_action'] ),
			'chat_rich'                   => $this->sanitize_checkbox( $input['chat_rich'] ?? $current_settings['chat_rich'] ),
			'button_text'                 => sanitize_text_field( $input['button_text'] ?? $current_settings['button_text'] ),
			'theme_color'                 => sanitize_hex_color( $input['theme_color'] ?? $current_settings['theme_color'] ) ?: hj_whatsapp_tracker_get_default_settings()['theme_color'],
			'theme_text_color'            => $this->sanitize_choice( $input['theme_text_color'] ?? $current_settings['theme_text_color'], array( 'white', 'black' ), 'white' ),
			'theme_style'                 => $this->sanitize_choice( $input['theme_style'] ?? $current_settings['theme_style'], array( 'light', 'dark', 'auto' ), 'light' ),
			'header_mode'                 => $this->sanitize_choice( $input['header_mode'] ?? $current_settings['header_mode'], array( 'logo', 'custom' ), 'logo' ),
			'header_custom_text'          => sanitize_text_field( $input['header_custom_text'] ?? $current_settings['header_custom_text'] ),
			'optin_text'                  => sanitize_textarea_field( $input['optin_text'] ?? $current_settings['optin_text'] ),
			'optin_required'              => $this->sanitize_checkbox( $input['optin_required'] ?? $current_settings['optin_required'] ),
			'auto_open_enabled'           => $this->sanitize_checkbox( $input['auto_open_enabled'] ?? $current_settings['auto_open_enabled'] ),
			'auto_open_delay'             => (string) max( 0, (int) ( $input['auto_open_delay'] ?? $current_settings['auto_open_delay'] ) ),
			'auto_open_pages'             => (string) max( 1, (int) ( $input['auto_open_pages'] ?? $current_settings['auto_open_pages'] ) ),
			'auto_open_notification'      => $this->sanitize_checkbox( $input['auto_open_notification'] ?? $current_settings['auto_open_notification'] ),
			'zoho_api_domain'             => untrailingslashit( esc_url_raw( $input['zoho_api_domain'] ?? $current_settings['zoho_api_domain'] ) ),
			'zoho_access_token'           => trim( sanitize_textarea_field( $input['zoho_access_token'] ?? $current_settings['zoho_access_token'] ) ),
			'zoho_refresh_token'          => trim( sanitize_textarea_field( $input['zoho_refresh_token'] ?? $current_settings['zoho_refresh_token'] ) ),
			'zoho_client_id'              => trim( sanitize_textarea_field( $input['zoho_client_id'] ?? $current_settings['zoho_client_id'] ) ),
			'zoho_client_secret'          => trim( sanitize_textarea_field( $input['zoho_client_secret'] ?? $current_settings['zoho_client_secret'] ) ),
			'zoho_module_name'            => sanitize_text_field( $input['zoho_module_name'] ?? $current_settings['zoho_module_name'] ),
			'zoho_custom_field_api_name'  => preg_replace( '/[^A-Za-z0-9_]/', '', sanitize_text_field( $input['zoho_custom_field_api_name'] ?? $current_settings['zoho_custom_field_api_name'] ) ),
		);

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

		$settings    = hj_whatsapp_tracker_get_settings();
		$current_tab = $this->get_current_tab();
		$tabs        = $this->get_tabs();
		$zoho_status = 'integration' === $current_tab ? ( new HJ_WhatsApp_Zoho( $settings ) )->get_connection_status() : array();
		?>
		<div class="wrap">
			<h1><?php echo esc_html__( 'HJ WhatsApp', 'hj-whatsapp-tracker' ); ?></h1>
			<p><?php echo esc_html__( 'Manage the floating button settings and the Zoho CRM integration from one place.', 'hj-whatsapp-tracker' ); ?></p>

			<?php settings_errors( self::SETTINGS_ERRORS ); ?>

			<nav class="nav-tab-wrapper" aria-label="<?php echo esc_attr__( 'HJ WhatsApp tabs', 'hj-whatsapp-tracker' ); ?>">
				<?php foreach ( $tabs as $tab_key => $tab_label ) : ?>
					<a class="nav-tab <?php echo $tab_key === $current_tab ? 'nav-tab-active' : ''; ?>" href="<?php echo esc_url( $this->get_page_url( array( 'tab' => $tab_key ) ) ); ?>"><?php echo esc_html( $tab_label ); ?></a>
				<?php endforeach; ?>
			</nav>

			<?php if ( 'integration' === $current_tab ) : ?>
				<?php $this->render_integration_status_box( $settings, $zoho_status ); ?>
			<?php endif; ?>

			<form action="options.php" method="post">
				<?php settings_fields( self::SETTINGS_GROUP ); ?>

				<?php if ( 'general' === $current_tab ) : ?>
					<?php $this->render_general_tab( $settings ); ?>
				<?php else : ?>
					<?php $this->render_integration_tab( $settings ); ?>
				<?php endif; ?>

				<?php submit_button( __( 'Save settings', 'hj-whatsapp-tracker' ) ); ?>
			</form>
		</div>
		<?php
	}

	/**
	 * Start the Zoho OAuth flow.
	 *
	 * @return void
	 */
	public function handle_zoho_start_auth() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'hj-whatsapp-tracker' ) );
		}

		check_admin_referer( 'hj_whatsapp_zoho_start_auth' );

		$settings = hj_whatsapp_tracker_get_settings();
		if ( empty( $settings['zoho_api_domain'] ) || empty( $settings['zoho_client_id'] ) || empty( $settings['zoho_client_secret'] ) ) {
			$this->redirect_with_settings_message( 'error', __( 'Save the Zoho API domain, client ID, and client secret before authenticating with Zoho.', 'hj-whatsapp-tracker' ) );
		}

		$state = wp_generate_password( 32, false, false );
		update_user_meta( get_current_user_id(), self::OAUTH_STATE_META, $state );

		$auth_url = untrailingslashit( hj_whatsapp_tracker_get_zoho_accounts_url( $settings['zoho_api_domain'] ) ) . '/oauth/v2/auth?' . http_build_query(
			array(
				'scope'         => 'ZohoCRM.modules.ALL,ZohoCRM.org.READ',
				'client_id'     => $settings['zoho_client_id'],
				'response_type' => 'code',
				'access_type'   => 'offline',
				'prompt'        => 'consent',
				'redirect_uri'  => $this->get_redirect_uri(),
				'state'         => $state,
			),
			'',
			'&',
			PHP_QUERY_RFC3986
		);

		wp_redirect( $auth_url );
		exit;
	}

	/**
	 * Handle Zoho OAuth callback requests.
	 *
	 * @return void
	 */
	public function maybe_handle_zoho_callback() {
		if ( ! is_admin() || ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$page = sanitize_key( $_GET['page'] ?? '' );
		if ( self::MENU_SLUG !== $page ) {
			return;
		}

		if ( empty( $_GET['code'] ) && empty( $_GET['error'] ) ) {
			return;
		}

		$expected_state = (string) get_user_meta( get_current_user_id(), self::OAUTH_STATE_META, true );
		$received_state = sanitize_text_field( wp_unslash( $_GET['state'] ?? '' ) );
		delete_user_meta( get_current_user_id(), self::OAUTH_STATE_META );

		if ( '' === $expected_state || $expected_state !== $received_state ) {
			$this->redirect_with_settings_message( 'error', __( 'Zoho OAuth state validation failed. Please try again.', 'hj-whatsapp-tracker' ) );
		}

		if ( ! empty( $_GET['error'] ) ) {
			$this->redirect_with_settings_message( 'error', sprintf( __( 'Zoho authorization failed: %s', 'hj-whatsapp-tracker' ), sanitize_text_field( wp_unslash( $_GET['error'] ) ) ) );
		}

		$zoho   = new HJ_WhatsApp_Zoho( hj_whatsapp_tracker_get_settings() );
		$result = $zoho->exchange_auth_code( sanitize_text_field( wp_unslash( $_GET['code'] ) ), $this->get_redirect_uri() );

		if ( is_wp_error( $result ) ) {
			$this->redirect_with_settings_message( 'error', $result->get_error_message() );
		}

		$this->redirect_with_settings_message( 'updated', __( 'Zoho CRM authentication succeeded. The plugin stored the returned access and refresh tokens.', 'hj-whatsapp-tracker' ) );
	}

	/**
	 * Render the General tab.
	 *
	 * @param array<string, string> $settings Current settings.
	 * @return void
	 */
	protected function render_general_tab( $settings ) {
		?>
		<h2><?php echo esc_html__( 'Floating Button', 'hj-whatsapp-tracker' ); ?></h2>
		<p><?php echo esc_html__( 'Set the contact number and the appearance of the floating contact button.', 'hj-whatsapp-tracker' ); ?></p>
		<table class="form-table" role="presentation">
			<?php $this->render_text_input_row( 'phone_number', __( 'Telephone', 'hj-whatsapp-tracker' ), $settings['phone_number'], array( 'class' => 'regular-text', 'autocomplete' => 'off' ), __( 'WhatsApp contact number (the button will not be shown if it is empty).', 'hj-whatsapp-tracker' ) ); ?>
			<?php $this->render_textarea_row( 'message_template', __( 'Message', 'hj-whatsapp-tracker' ), $settings['message_template'], __( 'Available vars: {SITE} {TITLE} {HOME} {URL} {HREF}. Pre-filled text in the first message the user will send you.', 'hj-whatsapp-tracker' ) ); ?>
			<?php $this->render_select_row( 'icon_style', __( 'Icon', 'hj-whatsapp-tracker' ), $settings['icon_style'], array( 'whatsapp' => __( 'WhatsApp icon', 'hj-whatsapp-tracker' ), 'message' => __( 'Contact icon', 'hj-whatsapp-tracker' ) ), __( 'Choose the main icon or a contact icon with the theme colors.', 'hj-whatsapp-tracker' ) ); ?>
			<?php $this->render_checkbox_plus_input_row( 'use_fixed_image', __( 'Image', 'hj-whatsapp-tracker' ), $settings['use_fixed_image'], __( 'Use fixed image', 'hj-whatsapp-tracker' ), 'fixed_image_url', $settings['fixed_image_url'], __( 'Image URL', 'hj-whatsapp-tracker' ), __( 'Paste an image URL if you want to replace the icon.', 'hj-whatsapp-tracker' ) ); ?>
			<?php $this->render_text_input_row( 'tooltip_text', __( 'Tooltip', 'hj-whatsapp-tracker' ), $settings['tooltip_text'], array( 'class' => 'regular-text', 'autocomplete' => 'off' ), __( 'Short text shown next to the button.', 'hj-whatsapp-tracker' ) ); ?>
			<?php $this->render_select_row( 'position', __( 'Position on Screen', 'hj-whatsapp-tracker' ), $settings['position'], array( 'left' => __( 'Left', 'hj-whatsapp-tracker' ), 'right' => __( 'Right', 'hj-whatsapp-tracker' ) ) ); ?>
			<?php $this->render_number_row( 'button_delay', __( 'Button Delay', 'hj-whatsapp-tracker' ), $settings['button_delay'], array( 'min' => '-1', 'step' => '1' ), __( 'Time in seconds until the button is displayed. Use -1 to display it directly without animation.', 'hj-whatsapp-tracker' ) ); ?>
			<?php $this->render_checkbox_row( 'mobile_only', __( 'Mobile Only', 'hj-whatsapp-tracker' ), $settings['mobile_only'], __( 'Only display the button on mobile devices.', 'hj-whatsapp-tracker' ) ); ?>
			<?php $this->render_select_row( 'desktop_behavior', __( 'On Desktop', 'hj-whatsapp-tracker' ), $settings['desktop_behavior'], array( 'qr' => __( 'Display QR code to scan with phone', 'hj-whatsapp-tracker' ), 'web' => __( 'Open directly WhatsApp Web', 'hj-whatsapp-tracker' ) ) ); ?>
		</table>

		<h2><?php echo esc_html__( 'Chat Window', 'hj-whatsapp-tracker' ); ?></h2>
		<p><?php echo esc_html__( 'Configure the pop-up chat window shown before starting contact.', 'hj-whatsapp-tracker' ); ?></p>
		<table class="form-table" role="presentation">
			<?php $this->render_textarea_row( 'call_to_action', __( 'Call to Action', 'hj-whatsapp-tracker' ), $settings['call_to_action'], __( 'Available vars: {SITE} {TITLE} {HOME} {URL} {HREF}. Define an attractive text that encourages users to contact you.', 'hj-whatsapp-tracker' ) ); ?>
			<?php $this->render_checkbox_row( 'chat_rich', __( 'Rich Chat', 'hj-whatsapp-tracker' ), $settings['chat_rich'], __( 'Enable rich chat formatting for the call-to-action text.', 'hj-whatsapp-tracker' ) ); ?>
			<?php $this->render_text_input_row( 'button_text', __( 'Button Text', 'hj-whatsapp-tracker' ), $settings['button_text'], array( 'class' => 'regular-text', 'autocomplete' => 'off' ), __( 'Text to open chat on the Chat Window button.', 'hj-whatsapp-tracker' ) ); ?>
			<?php $this->render_text_input_row( 'theme_color', __( 'Theme Color', 'hj-whatsapp-tracker' ), $settings['theme_color'], array( 'class' => 'regular-text code', 'type' => 'color' ), __( 'Select the main theme color.', 'hj-whatsapp-tracker' ) ); ?>
			<?php $this->render_select_row( 'theme_text_color', __( 'Text Color', 'hj-whatsapp-tracker' ), $settings['theme_text_color'], array( 'white' => __( 'White text', 'hj-whatsapp-tracker' ), 'black' => __( 'Black text', 'hj-whatsapp-tracker' ) ) ); ?>
			<?php $this->render_select_row( 'theme_style', __( 'Theme Style', 'hj-whatsapp-tracker' ), $settings['theme_style'], array( 'light' => __( 'Light', 'hj-whatsapp-tracker' ), 'dark' => __( 'Dark', 'hj-whatsapp-tracker' ), 'auto' => __( 'Auto (detects device dark mode)', 'hj-whatsapp-tracker' ) ) ); ?>
			<?php $this->render_select_row( 'header_mode', __( 'Header', 'hj-whatsapp-tracker' ), $settings['header_mode'], array( 'logo' => __( 'WhatsApp Logo', 'hj-whatsapp-tracker' ), 'custom' => __( 'Custom text', 'hj-whatsapp-tracker' ) ) ); ?>
			<?php $this->render_text_input_row( 'header_custom_text', __( 'Custom Header Text', 'hj-whatsapp-tracker' ), $settings['header_custom_text'], array( 'class' => 'regular-text', 'autocomplete' => 'off' ), __( 'Used when Header is set to Custom text.', 'hj-whatsapp-tracker' ) ); ?>
			<?php $this->render_textarea_row( 'optin_text', __( 'Opt-in Text', 'hj-whatsapp-tracker' ), $settings['optin_text'], __( 'Include legal text, consent language, or other important information.', 'hj-whatsapp-tracker' ) ); ?>
			<?php $this->render_checkbox_row( 'optin_required', __( 'Opt-in Required', 'hj-whatsapp-tracker' ), $settings['optin_required'], __( 'User approval is required to enable the contact button.', 'hj-whatsapp-tracker' ) ); ?>
			<?php $this->render_checkbox_row( 'auto_open_enabled', __( 'Auto Open', 'hj-whatsapp-tracker' ), $settings['auto_open_enabled'], __( 'Automatically show the chat window when the user meets the conditions below.', 'hj-whatsapp-tracker' ) ); ?>
			<?php $this->render_number_row( 'auto_open_delay', __( 'Auto Open Delay', 'hj-whatsapp-tracker' ), $settings['auto_open_delay'], array( 'min' => '0', 'step' => '1' ), __( 'Seconds after page load before auto-open can run.', 'hj-whatsapp-tracker' ) ); ?>
			<?php $this->render_number_row( 'auto_open_pages', __( 'Minimum Page Views', 'hj-whatsapp-tracker' ), $settings['auto_open_pages'], array( 'min' => '1', 'step' => '1' ), __( 'User must have visited at least this many pages before auto-open runs.', 'hj-whatsapp-tracker' ) ); ?>
			<?php $this->render_checkbox_row( 'auto_open_notification', __( 'Notification Bubble Mode', 'hj-whatsapp-tracker' ), $settings['auto_open_notification'], __( 'Display a notification bubble instead of opening the chat window.', 'hj-whatsapp-tracker' ) ); ?>
		</table>
		<?php
	}

	/**
	 * Render the Integration tab.
	 *
	 * @param array<string, string> $settings Current settings.
	 * @return void
	 */
	protected function render_integration_tab( $settings ) {
		?>
		<table class="form-table" role="presentation">
			<?php $this->render_readonly_row( __( 'Redirect URI', 'hj-whatsapp-tracker' ), $this->get_redirect_uri(), __( 'Use this exact redirect URI in the Zoho OAuth client configuration.', 'hj-whatsapp-tracker' ) ); ?>
			<?php $this->render_text_input_row( 'zoho_api_domain', __( 'Zoho CRM API Domain', 'hj-whatsapp-tracker' ), $settings['zoho_api_domain'], array( 'class' => 'regular-text code', 'type' => 'url', 'autocomplete' => 'off' ), __( 'Default: https://www.zohoapis.eu', 'hj-whatsapp-tracker' ) ); ?>
			<?php $this->render_text_input_row( 'zoho_client_id', __( 'Zoho Client ID', 'hj-whatsapp-tracker' ), $settings['zoho_client_id'], array( 'class' => 'regular-text code', 'type' => 'password', 'autocomplete' => 'new-password' ), __( 'Required to generate tokens from the Authenticate with Zoho CRM button.', 'hj-whatsapp-tracker' ) ); ?>
			<?php $this->render_text_input_row( 'zoho_client_secret', __( 'Zoho Client Secret', 'hj-whatsapp-tracker' ), $settings['zoho_client_secret'], array( 'class' => 'regular-text code', 'type' => 'password', 'autocomplete' => 'new-password' ), __( 'Required to exchange Zoho authorization codes for tokens.', 'hj-whatsapp-tracker' ) ); ?>
			<?php $this->render_auth_action_row( $settings ); ?>
			<?php $this->render_text_input_row( 'zoho_access_token', __( 'Zoho OAuth Access Token', 'hj-whatsapp-tracker' ), $settings['zoho_access_token'], array( 'class' => 'regular-text code', 'type' => 'password', 'autocomplete' => 'new-password' ), __( 'Used immediately when valid. The plugin refreshes it automatically when Zoho returns an expired-token response.', 'hj-whatsapp-tracker' ) ); ?>
			<?php $this->render_text_input_row( 'zoho_refresh_token', __( 'Zoho Refresh Token', 'hj-whatsapp-tracker' ), $settings['zoho_refresh_token'], array( 'class' => 'regular-text code', 'type' => 'password', 'autocomplete' => 'new-password' ), __( 'Saved automatically after a successful OAuth connection and used to refresh the access token.', 'hj-whatsapp-tracker' ) ); ?>
			<?php $this->render_text_input_row( 'zoho_module_name', __( 'Zoho Module Name', 'hj-whatsapp-tracker' ), $settings['zoho_module_name'], array( 'class' => 'regular-text', 'autocomplete' => 'off' ), __( 'Default: Leads.', 'hj-whatsapp-tracker' ) ); ?>
			<?php $this->render_text_input_row( 'zoho_custom_field_api_name', __( 'Zoho Custom Field API Name', 'hj-whatsapp-tracker' ), $settings['zoho_custom_field_api_name'], array( 'class' => 'regular-text code', 'autocomplete' => 'off' ), __( 'Example: Whatsapp_Message_Source', 'hj-whatsapp-tracker' ) ); ?>
		</table>
		<?php
	}

	/**
	 * Render the status box and OAuth button for the integration tab.
	 *
	 * @param array<string, string> $settings Current settings.
	 * @param array<string, string> $status Status payload.
	 * @return void
	 */
	protected function render_integration_status_box( $settings, $status ) {
		$notice_class = 'notice-info';
		$has_saved_credentials = $this->has_saved_zoho_credentials( $settings );
		if ( 'connected' === ( $status['state'] ?? '' ) ) {
			$notice_class = 'notice-success';
		} elseif ( 'error' === ( $status['state'] ?? '' ) ) {
			$notice_class = 'notice-error';
		} elseif ( 'not-connected' === ( $status['state'] ?? '' ) || 'missing-domain' === ( $status['state'] ?? '' ) ) {
			$notice_class = 'notice-warning';
		}
		?>
		<div class="notice notice-inline <?php echo esc_attr( $notice_class ); ?>">
			<p><strong><?php echo esc_html__( 'Integration status:', 'hj-whatsapp-tracker' ); ?></strong> <?php echo esc_html( $status['label'] ?? __( 'Unknown', 'hj-whatsapp-tracker' ) ); ?></p>
			<?php if ( ! empty( $status['description'] ) ) : ?>
				<p><?php echo esc_html( $status['description'] ); ?></p>
			<?php endif; ?>
			<p class="description"><?php echo esc_html( $has_saved_credentials ? __( 'Use the Zoho Authentication action below to complete the OAuth connection.', 'hj-whatsapp-tracker' ) : __( 'Save the Zoho API domain, client ID, and client secret below to enable the authentication button.', 'hj-whatsapp-tracker' ) ); ?></p>
		</div>
		<?php
	}

	/**
	 * Render the authentication action row inside the Integration tab.
	 *
	 * @param array<string, string> $settings Current settings.
	 * @return void
	 */
	protected function render_auth_action_row( $settings ) {
		$has_saved_credentials = $this->has_saved_zoho_credentials( $settings );
		?>
		<tr>
			<th scope="row"><?php echo esc_html__( 'Zoho Authentication', 'hj-whatsapp-tracker' ); ?></th>
			<td>
				<?php if ( $has_saved_credentials ) : ?>
					<a class="button button-secondary" href="<?php echo esc_url( $this->get_zoho_auth_url() ); ?>"><?php echo esc_html__( 'Authenticate with Zoho CRM', 'hj-whatsapp-tracker' ); ?></a>
				<?php else : ?>
					<button type="button" class="button button-secondary" disabled aria-disabled="true"><?php echo esc_html__( 'Authenticate with Zoho CRM', 'hj-whatsapp-tracker' ); ?></button>
				<?php endif; ?>
				<p class="description">
					<?php echo esc_html( $has_saved_credentials ? __( 'Use this button to open Zoho consent and store the returned access and refresh tokens.', 'hj-whatsapp-tracker' ) : __( 'Save the Zoho API domain, client ID, and client secret first, then use this button to connect the plugin.', 'hj-whatsapp-tracker' ) ); ?>
				</p>
			</td>
		</tr>
		<?php
	}

	/**
	 * Render a text input row.
	 *
	 * @param string               $key Field key.
	 * @param string               $label Row label.
	 * @param string               $value Current value.
	 * @param array<string,string> $attributes Input attributes.
	 * @param string               $description Optional description.
	 * @return void
	 */
	protected function render_text_input_row( $key, $label, $value, $attributes = array(), $description = '' ) {
		$id   = 'hj-whatsapp-' . $key;
		$type = $attributes['type'] ?? 'text';
		unset( $attributes['type'] );
		?>
		<tr>
			<th scope="row"><label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $label ); ?></label></th>
			<td>
				<input id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[<?php echo esc_attr( $key ); ?>]" type="<?php echo esc_attr( $type ); ?>" value="<?php echo esc_attr( $value ); ?>" <?php $this->print_attributes( $attributes ); ?> />
				<?php if ( '' !== $description ) : ?>
					<p class="description"><?php echo esc_html( $description ); ?></p>
				<?php endif; ?>
			</td>
		</tr>
		<?php
	}

	/**
	 * Render a textarea row.
	 *
	 * @param string $key Field key.
	 * @param string $label Row label.
	 * @param string $value Current value.
	 * @param string $description Optional description.
	 * @return void
	 */
	protected function render_textarea_row( $key, $label, $value, $description = '' ) {
		$id = 'hj-whatsapp-' . $key;
		?>
		<tr>
			<th scope="row"><label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $label ); ?></label></th>
			<td>
				<textarea id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[<?php echo esc_attr( $key ); ?>]" class="large-text" rows="4"><?php echo esc_textarea( $value ); ?></textarea>
				<?php if ( '' !== $description ) : ?>
					<p class="description"><?php echo esc_html( $description ); ?></p>
				<?php endif; ?>
			</td>
		</tr>
		<?php
	}

	/**
	 * Render a select field row.
	 *
	 * @param string               $key Field key.
	 * @param string               $label Row label.
	 * @param string               $value Current value.
	 * @param array<string,string> $options Select options.
	 * @param string               $description Optional description.
	 * @return void
	 */
	protected function render_select_row( $key, $label, $value, $options, $description = '' ) {
		$id = 'hj-whatsapp-' . $key;
		?>
		<tr>
			<th scope="row"><label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $label ); ?></label></th>
			<td>
				<select id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[<?php echo esc_attr( $key ); ?>]">
					<?php foreach ( $options as $option_value => $option_label ) : ?>
						<option value="<?php echo esc_attr( $option_value ); ?>" <?php selected( $value, $option_value ); ?>><?php echo esc_html( $option_label ); ?></option>
					<?php endforeach; ?>
				</select>
				<?php if ( '' !== $description ) : ?>
					<p class="description"><?php echo esc_html( $description ); ?></p>
				<?php endif; ?>
			</td>
		</tr>
		<?php
	}

	/**
	 * Render a checkbox row.
	 *
	 * @param string $key Field key.
	 * @param string $label Row label.
	 * @param string $value Current value.
	 * @param string $description Checkbox label.
	 * @return void
	 */
	protected function render_checkbox_row( $key, $label, $value, $description = '' ) {
		$id = 'hj-whatsapp-' . $key;
		?>
		<tr>
			<th scope="row"><?php echo esc_html( $label ); ?></th>
			<td>
				<label for="<?php echo esc_attr( $id ); ?>">
					<input id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[<?php echo esc_attr( $key ); ?>]" type="checkbox" value="1" <?php checked( $value, '1' ); ?> />
					<?php echo esc_html( $description ); ?>
				</label>
			</td>
		</tr>
		<?php
	}

	/**
	 * Render a checkbox plus companion URL input row.
	 *
	 * @param string $checkbox_key Checkbox field key.
	 * @param string $label Row label.
	 * @param string $checkbox_value Current checkbox value.
	 * @param string $checkbox_label Checkbox label.
	 * @param string $text_key Input field key.
	 * @param string $text_value Current input value.
	 * @param string $text_label Input label.
	 * @param string $description Optional description.
	 * @return void
	 */
	protected function render_checkbox_plus_input_row( $checkbox_key, $label, $checkbox_value, $checkbox_label, $text_key, $text_value, $text_label, $description = '' ) {
		$checkbox_id = 'hj-whatsapp-' . $checkbox_key;
		$text_id     = 'hj-whatsapp-' . $text_key;
		?>
		<tr>
			<th scope="row"><?php echo esc_html( $label ); ?></th>
			<td>
				<label for="<?php echo esc_attr( $checkbox_id ); ?>">
					<input id="<?php echo esc_attr( $checkbox_id ); ?>" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[<?php echo esc_attr( $checkbox_key ); ?>]" type="checkbox" value="1" <?php checked( $checkbox_value, '1' ); ?> />
					<?php echo esc_html( $checkbox_label ); ?>
				</label>
				<p>
					<label for="<?php echo esc_attr( $text_id ); ?>" class="screen-reader-text"><?php echo esc_html( $text_label ); ?></label>
					<input id="<?php echo esc_attr( $text_id ); ?>" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[<?php echo esc_attr( $text_key ); ?>]" type="url" class="regular-text code" value="<?php echo esc_attr( $text_value ); ?>" placeholder="https://" />
				</p>
				<?php if ( '' !== $description ) : ?>
					<p class="description"><?php echo esc_html( $description ); ?></p>
				<?php endif; ?>
			</td>
		</tr>
		<?php
	}

	/**
	 * Render a number input row.
	 *
	 * @param string               $key Field key.
	 * @param string               $label Row label.
	 * @param string               $value Current value.
	 * @param array<string,string> $attributes Extra input attributes.
	 * @param string               $description Optional description.
	 * @return void
	 */
	protected function render_number_row( $key, $label, $value, $attributes = array(), $description = '' ) {
		$attributes['type']  = 'number';
		$attributes['class'] = $attributes['class'] ?? 'small-text';

		$this->render_text_input_row( $key, $label, $value, $attributes, $description );
	}

	/**
	 * Render a readonly value row.
	 *
	 * @param string $label Row label.
	 * @param string $value Value.
	 * @param string $description Optional description.
	 * @return void
	 */
	protected function render_readonly_row( $label, $value, $description = '' ) {
		?>
		<tr>
			<th scope="row"><?php echo esc_html( $label ); ?></th>
			<td>
				<code><?php echo esc_html( $value ); ?></code>
				<?php if ( '' !== $description ) : ?>
					<p class="description"><?php echo esc_html( $description ); ?></p>
				<?php endif; ?>
			</td>
		</tr>
		<?php
	}

	/**
	 * Print arbitrary HTML attributes.
	 *
	 * @param array<string,string> $attributes Attributes.
	 * @return void
	 */
	protected function print_attributes( $attributes ) {
		foreach ( $attributes as $attribute => $value ) {
			echo ' ' . esc_attr( $attribute ) . '="' . esc_attr( $value ) . '"';
		}
	}

	/**
	 * Return the settings tabs.
	 *
	 * @return array<string, string>
	 */
	protected function get_tabs() {
		return array(
			'general'     => __( 'General', 'hj-whatsapp-tracker' ),
			'integration' => __( 'Integration', 'hj-whatsapp-tracker' ),
		);
	}

	/**
	 * Return the active tab.
	 *
	 * @return string
	 */
	protected function get_current_tab() {
		$tab  = sanitize_key( $_GET['tab'] ?? 'general' );
		$tabs = $this->get_tabs();

		return isset( $tabs[ $tab ] ) ? $tab : 'general';
	}

	/**
	 * Build a settings page URL.
	 *
	 * @param array<string,string> $args Extra query args.
	 * @return string
	 */
	protected function get_page_url( $args = array() ) {
		return add_query_arg( array_merge( array( 'page' => self::MENU_SLUG ), $args ), admin_url( 'admin.php' ) );
	}

	/**
	 * Return the redirect URI used for Zoho OAuth.
	 *
	 * @return string
	 */
	protected function get_redirect_uri() {
		return $this->get_page_url( array( 'tab' => 'integration' ) );
	}

	/**
	 * Return the nonce-protected URL that starts the Zoho OAuth flow.
	 *
	 * @return string
	 */
	protected function get_zoho_auth_url() {
		return wp_nonce_url( admin_url( 'admin-post.php?action=hj_whatsapp_zoho_start_auth' ), 'hj_whatsapp_zoho_start_auth' );
	}

	/**
	 * Normalize checkbox values to a stored string.
	 *
	 * @param mixed $value Raw value.
	 * @return string
	 */
	protected function sanitize_checkbox( $value ) {
		return empty( $value ) ? '0' : '1';
	}

	/**
	 * Sanitize a select field choice.
	 *
	 * @param string $value Raw value.
	 * @param array  $allowed Allowed choices.
	 * @param string $default Default choice.
	 * @return string
	 */
	protected function sanitize_choice( $value, $allowed, $default ) {
		$value = sanitize_key( (string) $value );

		return in_array( $value, $allowed, true ) ? $value : $default;
	}

	/**
	 * Check whether the saved Zoho credentials are sufficient to start OAuth.
	 *
	 * @param array<string, string> $settings Current settings.
	 * @return bool
	 */
	protected function has_saved_zoho_credentials( $settings ) {
		return ! empty( $settings['zoho_api_domain'] ) && ! empty( $settings['zoho_client_id'] ) && ! empty( $settings['zoho_client_secret'] );
	}

	/**
	 * Redirect back to the integration tab with a stored settings message.
	 *
	 * @param string $type Message type.
	 * @param string $message Message text.
	 * @return void
	 */
	protected function redirect_with_settings_message( $type, $message ) {
		add_settings_error( self::SETTINGS_ERRORS, 'hj_whatsapp_tracker_notice', $message, $type );
		set_transient( 'settings_errors', get_settings_errors(), 30 );
		wp_safe_redirect( $this->get_page_url( array( 'tab' => 'integration' ) ) );
		exit;
	}
}