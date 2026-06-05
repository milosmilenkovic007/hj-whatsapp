<?php
/**
 * Frontend widget and AJAX handling for HJ WhatsApp Tracker.
 *
 * @package HJWhatsAppTracker
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Main plugin class.
 */
class HJ_WhatsApp_Tracker {
	/**
	 * Admin controller instance.
	 *
	 * @var HJ_WhatsApp_Admin|null
	 */
	protected $admin = null;

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function init() {
		if ( is_admin() ) {
			$this->admin = new HJ_WhatsApp_Admin();
			$this->admin->init();
		}

		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'wp_footer', array( $this, 'render_widget' ) );
		add_action( 'wp_ajax_hj_track_whatsapp_click', array( $this, 'handle_ajax_request' ) );
		add_action( 'wp_ajax_nopriv_hj_track_whatsapp_click', array( $this, 'handle_ajax_request' ) );
	}

	/**
	 * Enqueue frontend assets.
	 *
	 * @return void
	 */
	public function enqueue_assets() {
		if ( is_admin() ) {
			return;
		}

		$settings = hj_whatsapp_tracker_get_settings();
		$phone    = hj_whatsapp_tracker_sanitize_phone( $settings['phone_number'] );
		$message  = hj_whatsapp_tracker_replace_template_vars( $settings['message_template'] );
		$plugin_path = defined( 'HJ_WHATSAPP_TRACKER_PATH' ) ? HJ_WHATSAPP_TRACKER_PATH : trailingslashit( dirname( __DIR__ ) );
		$plugin_url = defined( 'HJ_WHATSAPP_TRACKER_URL' ) ? HJ_WHATSAPP_TRACKER_URL : plugin_dir_url( dirname( __DIR__ ) . '/hj-whatsapp-tracker.php' );
		$plugin_version = defined( 'HJ_WHATSAPP_TRACKER_VERSION' ) ? HJ_WHATSAPP_TRACKER_VERSION : '1.0.0';
		$nonce_action = defined( 'HJ_WHATSAPP_TRACKER_NONCE_ACTION' ) ? HJ_WHATSAPP_TRACKER_NONCE_ACTION : 'hj_whatsapp_tracker_track';

		if ( empty( $phone ) ) {
			return;
		}

		$style_path = $plugin_path . 'assets/css/widget.css';
		$script_path = $plugin_path . 'assets/js/widget.js';

		$style_version  = file_exists( $style_path ) ? (string) filemtime( $style_path ) : $plugin_version;
		$script_version = file_exists( $script_path ) ? (string) filemtime( $script_path ) : $plugin_version;

		wp_enqueue_style(
			'hj-whatsapp-tracker-widget',
			$plugin_url . 'assets/css/widget.css',
			array(),
			$style_version
		);

		wp_enqueue_script(
			'hj-whatsapp-tracker-widget',
			$plugin_url . 'assets/js/widget.js',
			array(),
			$script_version,
			true
		);

		wp_localize_script(
			'hj-whatsapp-tracker-widget',
			'hjWhatsappTrackerConfig',
			array(
				'ajaxUrl'              => admin_url( 'admin-ajax.php' ),
				'nonce'                => wp_create_nonce( $nonce_action ),
				'whatsappUrl'          => hj_whatsapp_tracker_build_whatsapp_url( $phone, $message ),
				'buttonDelay'          => (int) $settings['button_delay'],
				'optinRequired'        => hj_whatsapp_tracker_is_truthy( $settings['optin_required'] ),
				'autoOpenEnabled'      => hj_whatsapp_tracker_is_truthy( $settings['auto_open_enabled'] ),
				'autoOpenDelay'        => (int) $settings['auto_open_delay'],
				'autoOpenPages'        => max( 1, (int) $settings['auto_open_pages'] ),
				'autoOpenNotification' => hj_whatsapp_tracker_is_truthy( $settings['auto_open_notification'] ),
			)
		);
	}

	/**
	 * Render the frontend widget.
	 *
	 * @return void
	 */
	public function render_widget() {
		if ( is_admin() ) {
			return;
		}

		$settings = hj_whatsapp_tracker_get_settings();
		$phone    = hj_whatsapp_tracker_sanitize_phone( $settings['phone_number'] );
		$cta_text = trim( hj_whatsapp_tracker_replace_template_vars( $settings['call_to_action'] ) );

		if ( empty( $phone ) ) {
			return;
		}

		$cta_lines = preg_split( '/\r\n|\r|\n/', $cta_text );
		$cta_lines = array_values(
			array_filter(
				array_map( 'trim', is_array( $cta_lines ) ? $cta_lines : array() ),
				static function ( $line ) {
					return '' !== $line;
				}
			)
		);

		if ( empty( $cta_lines ) ) {
			$cta_lines = array(
				__( 'Welcome to Healing Journey 👋', 'hj-whatsapp-tracker' ),
				__( 'How can we help you today?', 'hj-whatsapp-tracker' ),
			);
		}

		$header_text  = 'custom' === $settings['header_mode'] && '' !== trim( (string) $settings['header_custom_text'] ) ? $settings['header_custom_text'] : __( 'WhatsApp', 'hj-whatsapp-tracker' );
		$button_text  = '' !== trim( (string) $settings['button_text'] ) ? $settings['button_text'] : __( 'Open chat', 'hj-whatsapp-tracker' );
		$optin_needed = hj_whatsapp_tracker_is_truthy( $settings['optin_required'] );
		$optin_text   = trim( (string) $settings['optin_text'] );
		$position     = 'left' === $settings['position'] ? 'left' : 'right';
		$widget_class = 'hj-whatsapp-tracker is-position-' . $position;
		$widget_style = 'left' === $position ? 'left:clamp(6px,3vw,20px);right:auto;' : 'right:clamp(6px,3vw,20px);left:auto;';

		if ( $optin_needed && '' === $optin_text ) {
			$optin_text = __( 'I agree to continue to WhatsApp.', 'hj-whatsapp-tracker' );
		}

		if ( (int) $settings['button_delay'] > 0 ) {
			$widget_class .= ' is-pending';
		}

		?>
		<div class="<?php echo esc_attr( $widget_class ); ?>" style="<?php echo esc_attr( $widget_style ); ?>" data-hj-whatsapp-widget>
			<button class="hj-whatsapp-tracker__toggle" type="button" aria-expanded="false" aria-controls="hj-whatsapp-tracker-popup" aria-label="<?php echo esc_attr__( 'Open WhatsApp chat', 'hj-whatsapp-tracker' ); ?>" data-hj-whatsapp-toggle>
				<span class="hj-whatsapp-tracker__icon" aria-hidden="true">
					<svg viewBox="0 0 32 32" focusable="false" role="presentation">
						<path d="M16 3.2C9.08 3.2 3.45 8.72 3.45 15.52c0 2.44.73 4.8 2.12 6.82L4 28.8l6.65-1.73a12.85 12.85 0 0 0 5.35 1.17c6.92 0 12.55-5.52 12.55-12.32S22.92 3.2 16 3.2Zm0 22.99c-1.7 0-3.36-.43-4.82-1.26l-.35-.2-3.95 1.02 1.05-3.82-.23-.39a10.57 10.57 0 0 1-1.6-5.62c0-5.67 4.52-10.29 10.09-10.29S26.1 10.25 26.1 15.92 21.57 26.19 16 26.19Zm5.53-7.65c-.3-.15-1.77-.87-2.04-.96-.27-.1-.47-.15-.67.15s-.77.96-.95 1.15c-.17.2-.35.22-.65.08-.3-.15-1.26-.45-2.4-1.44-.89-.77-1.49-1.72-1.66-2.02-.18-.3-.02-.47.13-.62.13-.13.3-.35.45-.52.15-.17.2-.3.3-.5.1-.2.05-.37-.02-.52-.08-.15-.67-1.6-.92-2.2-.24-.56-.48-.49-.67-.5h-.57c-.2 0-.52.08-.79.37-.27.3-1.04 1.02-1.04 2.5 0 1.47 1.07 2.9 1.22 3.1.15.2 2.1 3.34 5.18 4.55.73.29 1.3.47 1.74.61.73.23 1.39.2 1.92.12.58-.09 1.77-.72 2.01-1.42.25-.7.25-1.3.17-1.42-.07-.12-.27-.2-.57-.35Z" fill="currentColor" />
					</svg>
				</span>
				<span class="hj-whatsapp-tracker__sr-only"><?php echo esc_html__( 'Open WhatsApp chat', 'hj-whatsapp-tracker' ); ?></span>
			</button>

			<div id="hj-whatsapp-tracker-popup" class="hj-whatsapp-tracker__popup" hidden data-hj-whatsapp-popup>
				<div class="hj-whatsapp-tracker__header">
					<div class="hj-whatsapp-tracker__brand">
						<span class="hj-whatsapp-tracker__brand-icon" aria-hidden="true">
							<svg viewBox="0 0 32 32" focusable="false" role="presentation">
								<path d="M16 3.2C9.08 3.2 3.45 8.72 3.45 15.52c0 2.44.73 4.8 2.12 6.82L4 28.8l6.65-1.73a12.85 12.85 0 0 0 5.35 1.17c6.92 0 12.55-5.52 12.55-12.32S22.92 3.2 16 3.2Zm0 22.99c-1.7 0-3.36-.43-4.82-1.26l-.35-.2-3.95 1.02 1.05-3.82-.23-.39a10.57 10.57 0 0 1-1.6-5.62c0-5.67 4.52-10.29 10.09-10.29S26.1 10.25 26.1 15.92 21.57 26.19 16 26.19Zm5.53-7.65c-.3-.15-1.77-.87-2.04-.96-.27-.1-.47-.15-.67.15s-.77.96-.95 1.15c-.17.2-.35.22-.65.08-.3-.15-1.26-.45-2.4-1.44-.89-.77-1.49-1.72-1.66-2.02-.18-.3-.02-.47.13-.62.13-.13.3-.35.45-.52.15-.17.2-.3.3-.5.1-.2.05-.37-.02-.52-.08-.15-.67-1.6-.92-2.2-.24-.56-.48-.49-.67-.5h-.57c-.2 0-.52.08-.79.37-.27.3-1.04 1.02-1.04 2.5 0 1.47 1.07 2.9 1.22 3.1.15.2 2.1 3.34 5.18 4.55.73.29 1.3.47 1.74.61.73.23 1.39.2 1.92.12.58-.09 1.77-.72 2.01-1.42.25-.7.25-1.3.17-1.42-.07-.12-.27-.2-.57-.35Z" fill="currentColor" />
							</svg>
						</span>
						<strong><?php echo esc_html( $header_text ); ?></strong>
					</div>
					<button class="hj-whatsapp-tracker__close" type="button" aria-label="<?php echo esc_attr__( 'Close WhatsApp popup', 'hj-whatsapp-tracker' ); ?>" data-hj-whatsapp-close>
						<span class="hj-whatsapp-tracker__sr-only"><?php echo esc_html__( 'Close', 'hj-whatsapp-tracker' ); ?></span>
					</button>
				</div>

				<div class="hj-whatsapp-tracker__scroll">
					<div class="hj-whatsapp-tracker__content">
						<div class="hj-whatsapp-tracker__bubble">
							<p class="hj-whatsapp-tracker__welcome-message">
								<?php foreach ( $cta_lines as $cta_line ) : ?>
									<span class="hj-whatsapp-tracker__welcome-line"><?php echo esc_html( $cta_line ); ?></span>
								<?php endforeach; ?>
							</p>
						</div>

						<?php if ( '' !== $optin_text ) : ?>
							<?php if ( $optin_needed ) : ?>
								<label class="hj-whatsapp-tracker__optin" for="hj-whatsapp-tracker-optin">
									<input id="hj-whatsapp-tracker-optin" type="checkbox" data-hj-whatsapp-optin />
									<span><?php echo esc_html( $optin_text ); ?></span>
								</label>
							<?php else : ?>
								<p class="hj-whatsapp-tracker__optin-copy"><?php echo esc_html( $optin_text ); ?></p>
							<?php endif; ?>
						<?php endif; ?>

						<button class="hj-whatsapp-tracker__open-chat" type="button" data-hj-whatsapp-open <?php disabled( $optin_needed ); ?>>
							<span class="hj-whatsapp-tracker__open-chat-text"><?php echo esc_html( $button_text ); ?></span>
							<span class="hj-whatsapp-tracker__open-chat-icon" aria-hidden="true">
								<svg viewBox="0 0 400 400" focusable="false" role="presentation">
									<path d="M168.83 200.504H79.218L33.04 44.284a1 1 0 0 1 1.386-1.188L365.083 199.04a1 1 0 0 1 .003 1.808L34.432 357.903a1 1 0 0 1-1.388-1.187l29.42-99.427" />
									<path d="M318.087 318.087c-52.982 52.982-132.708 62.922-195.725 29.82l-80.449 10.18 10.358-80.112C18.956 214.905 28.836 134.99 81.913 81.913c65.218-65.217 170.956-65.217 236.174 0 42.661 42.661 57.416 102.661 44.265 157.316" />
								</svg>
							</span>
						</button>
					</div>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Handle frontend AJAX tracking requests.
	 *
	 * @return void
	 */
	public function handle_ajax_request() {
		$nonce_action = defined( 'HJ_WHATSAPP_TRACKER_NONCE_ACTION' ) ? HJ_WHATSAPP_TRACKER_NONCE_ACTION : 'hj_whatsapp_tracker_track';

		check_ajax_referer( $nonce_action, 'nonce' );

		$event_type = sanitize_key( hj_whatsapp_tracker_get_request_value( 'event_type' ) );
		if ( ! in_array( $event_type, array( 'icon_click', 'open_chat' ), true ) ) {
			$event_type = 'open_chat';
		}

		$source_data = hj_whatsapp_tracker_normalize_source_data(
			array(
				'website_domain' => hj_whatsapp_tracker_get_request_value( 'website_domain' ),
				'page_url'       => hj_whatsapp_tracker_get_request_value( 'page_url' ),
				'page_title'     => hj_whatsapp_tracker_get_request_value( 'page_title' ),
				'referrer'       => hj_whatsapp_tracker_get_request_value( 'referrer' ),
				'utm_params'     => hj_whatsapp_tracker_get_request_value( 'utm_params' ),
				'client_time'    => hj_whatsapp_tracker_get_request_value( 'client_time' ),
				'user_agent'     => hj_whatsapp_tracker_get_request_value( 'user_agent' ),
			)
		);

		if ( 'icon_click' === $event_type ) {
			hj_whatsapp_tracker_log( 'WhatsApp icon clicked.', $source_data );

			wp_send_json_success(
				array(
					'tracked' => true,
				)
			);
		}

		$settings     = hj_whatsapp_tracker_get_settings();
		$whatsapp_url = hj_whatsapp_tracker_build_whatsapp_url(
			$settings['phone_number'],
			hj_whatsapp_tracker_replace_template_vars(
				$settings['message_template'],
				array(
					'page_title' => $source_data['page_title'] ?? '',
					'page_url'   => $source_data['page_url'] ?? '',
				)
			)
		);
		$zoho_client  = new HJ_WhatsApp_Zoho( $settings );
		$result       = $zoho_client->send_tracking( $source_data );

		if ( is_wp_error( $result ) ) {
			hj_whatsapp_tracker_log(
				'Zoho tracking failed before opening WhatsApp.',
				array(
					'error'  => $result->get_error_message(),
					'source' => $source_data,
				)
			);

			wp_send_json_success(
				array(
					'tracked'     => false,
					'whatsappUrl' => $whatsapp_url,
				)
			);
		}

		wp_send_json_success(
			array(
				'tracked'     => true,
				'whatsappUrl' => $whatsapp_url,
			)
		);
	}
}