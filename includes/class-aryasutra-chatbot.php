<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'AryaSutra_Chatbot' ) ) {

class AryaSutra_Chatbot {

	private $core;
	private $assets_enqueued = false;

	public function __construct( AryaSutra_Core $core ) {
		$this->core = $core;
	}

	public function init() {
		add_shortcode( 'aryasutra_chatbot', array( $this, 'render_shortcode' ) );
		add_action( 'wp_footer', array( $this, 'render_sitewide_popup' ) );
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	private function enqueue_assets() {
		if ( $this->assets_enqueued ) { return; }
		$this->assets_enqueued = true;

		$settings = $this->core->get_settings();
		$css_ver  = file_exists( ARYASUTRA_PLUGIN_DIR . 'assets/css/chatbot.css' ) ? (string) filemtime( ARYASUTRA_PLUGIN_DIR . 'assets/css/chatbot.css' ) : ARYASUTRA_VERSION;
		$js_ver   = file_exists( ARYASUTRA_PLUGIN_DIR . 'assets/js/chatbot.js' ) ? (string) filemtime( ARYASUTRA_PLUGIN_DIR . 'assets/js/chatbot.js' ) : ARYASUTRA_VERSION;

		wp_enqueue_style( 'aryasutra-chatbot', ARYASUTRA_PLUGIN_URL . 'assets/css/chatbot.css', array(), $css_ver );
		wp_enqueue_script( 'aryasutra-chatbot', ARYASUTRA_PLUGIN_URL . 'assets/js/chatbot.js', array(), $js_ver, true );
		wp_localize_script(
			'aryasutra-chatbot',
			'aryaSutraChat',
			array(
				'endpoint' => esc_url_raw( rest_url( 'aryasutra/v1/chat' ) ),
				'nonce'    => is_user_logged_in() ? wp_create_nonce( 'wp_rest' ) : '',
				'welcome'  => (string) $settings['chatbot_welcome'],
				'maxChars' => max( 100, min( 5000, absint( $settings['chatbot_max_chars'] ) ) ),
				'fallback' => (string) $settings['chatbot_fallback_error'],
				'i18n'     => array(
					'typing'    => __( 'Typing...', 'aryasutra-ai' ),
					'connError' => __( 'Connection error. Please try again.', 'aryasutra-ai' ),
				),
			)
		);
	}

	public function render_shortcode( $atts = array() ) {
		$settings = $this->core->get_settings();
		if ( empty( $settings['chatbot_enabled'] ) ) { return ''; }
		$atts = shortcode_atts( array( 'theme' => $settings['chatbot_theme'], 'mode' => 'inline', 'title' => $settings['chatbot_title'] ), $atts, 'aryasutra_chatbot' );
		ob_start();
		$this->render_widget_html( $atts['theme'], $atts['mode'], $atts['title'], $settings );
		return ob_get_clean();
	}

	public function render_sitewide_popup() {
		if ( apply_filters( 'aryasutra_suppress_free_popup', false ) ) { return; }
		$settings = $this->core->get_settings();
		if ( empty( $settings['chatbot_enabled'] ) || empty( $settings['chatbot_sitewide'] ) ) { return; }
		$this->render_widget_html( $settings['chatbot_theme'], 'popup', $settings['chatbot_title'], $settings );
	}

	private function render_widget_html( $theme, $mode, $title, $settings ) {
		$this->enqueue_assets();
		$theme        = 'default';
		$mode         = ( 'popup' === $mode ) ? 'popup' : 'inline';
		$welcome      = (string) $settings['chatbot_welcome'];
		$placeholder  = (string) $settings['chatbot_placeholder'];
		$gdpr         = (string) $settings['chatbot_gdpr_notice'];
		$max_chars    = max( 100, min( 5000, absint( $settings['chatbot_max_chars'] ) ) );
		$open_default = ( 'popup' === $mode && ! empty( $settings['chatbot_open_default'] ) );
		$mascot_url   = ! empty( $settings['chatbot_mascot_url'] ) ? $settings['chatbot_mascot_url'] : ARYASUTRA_PLUGIN_URL . 'assets/images/brand-mark.png';
		?>
		<div class="arya-chat-wrap arya-theme-<?php echo esc_attr( $theme ); ?> arya-mode-<?php echo esc_attr( $mode ); ?><?php echo $open_default ? ' is-open' : ''; ?>" data-mode="<?php echo esc_attr( $mode ); ?>" data-open-default="<?php echo $open_default ? '1' : '0'; ?>">
			<?php if ( 'popup' === $mode ) : ?>
				<button type="button" class="arya-chat-launcher" aria-label="<?php esc_attr_e( 'Open AI Chat', 'aryasutra-ai' ); ?>" aria-expanded="<?php echo $open_default ? 'true' : 'false'; ?>">
					<img class="arya-chat-mascot-img skip-lazy no-lazyload" data-no-lazy="1" loading="eager" decoding="sync" src="<?php echo esc_url( $mascot_url ); ?>" alt="<?php echo esc_attr( $title ); ?>" width="38" height="38">
				</button>
			<?php endif; ?>
			<div class="arya-chat-window" role="region" aria-label="<?php echo esc_attr( $title ); ?>">
				<div class="arya-chat-header">
					<div class="arya-chat-header-brand">
						<img class="arya-chat-header-mascot skip-lazy no-lazyload" data-no-lazy="1" loading="eager" src="<?php echo esc_url( $mascot_url ); ?>" alt="" width="28" height="28">
						<strong><?php echo esc_html( $title ); ?></strong>
					</div>
					<div class="arya-chat-header-actions">
						<button type="button" class="arya-chat-clear" title="<?php esc_attr_e( 'Clear conversation', 'aryasutra-ai' ); ?>" aria-label="<?php esc_attr_e( 'Clear conversation', 'aryasutra-ai' ); ?>">&#8635;</button>
						<?php if ( 'popup' === $mode ) : ?>
							<button type="button" class="arya-chat-close" title="<?php esc_attr_e( 'Close chat (Esc)', 'aryasutra-ai' ); ?>" aria-label="<?php esc_attr_e( 'Close chat', 'aryasutra-ai' ); ?>">&times;</button>
						<?php endif; ?>
					</div>
				</div>
				<div class="arya-chat-messages" role="log" aria-live="polite" aria-relevant="additions">
					<div class="arya-msg arya-msg-assistant"><?php echo esc_html( $welcome ); ?></div>
				</div>
				<form class="arya-chat-form">
					<input type="text" class="arya-chat-input" aria-label="<?php echo esc_attr( $placeholder ); ?>" maxlength="<?php echo esc_attr( $max_chars ); ?>" placeholder="<?php echo esc_attr( $placeholder ); ?>" required autocomplete="off">
					<button type="submit" class="arya-chat-send"><?php esc_html_e( 'Send', 'aryasutra-ai' ); ?></button>
				</form>
				<?php if ( ! empty( $gdpr ) ) : ?>
					<div class="arya-chat-gdpr"><?php echo esc_html( $gdpr ); ?></div>
				<?php endif; ?>
			</div>
		</div>
		<?php
	}

	public function register_routes() {
		register_rest_route( 'aryasutra/v1', '/chat', array( 'methods' => 'POST', 'callback' => array( $this, 'handle_chat_request' ), 'permission_callback' => '__return_true' ) );
	}

	private function check_rate_limit( $remote_ip, $settings ) {
		$limit  = max( 1, min( 500, absint( $settings['chatbot_rate_limit'] ) ) );
		$window = max( 1, min( 1440, absint( $settings['chatbot_rate_window'] ) ) ) * MINUTE_IN_SECONDS;
		$ip_key = 'aryasutra_rl_' . md5( (string) $remote_ip );
		$now    = time();
		$state  = get_transient( $ip_key );

		if ( ! is_array( $state ) || empty( $state['expires'] ) || (int) $state['expires'] <= $now ) {
			set_transient( $ip_key, array( 'count' => 1, 'expires' => $now + $window ), $window );
			return true;
		}
		if ( (int) $state['count'] >= $limit ) { return false; }
		set_transient( $ip_key, array( 'count' => (int) $state['count'] + 1, 'expires' => (int) $state['expires'] ), max( 1, (int) $state['expires'] - $now ) );
		return true;
	}

	public function handle_chat_request( WP_REST_Request $request ) {
		$settings = $this->core->get_settings();
		if ( empty( $settings['chatbot_enabled'] ) ) {
			return new WP_Error( 'aryasutra_disabled', __( 'Chatbot is disabled.', 'aryasutra-ai' ), array( 'status' => 403 ) );
		}
		if ( strlen( (string) $request->get_body() ) > 32768 ) {
			return new WP_Error( 'aryasutra_payload_large', __( 'Request payload is too large.', 'aryasutra-ai' ), array( 'status' => 413 ) );
		}
		$remote_ip = $this->core->get_client_ip();
		if ( ! current_user_can( 'manage_options' ) && ! $this->check_rate_limit( $remote_ip, $settings ) ) {
			return new WP_Error( 'aryasutra_rate_limited', __( 'Too many messages sent. Please wait a few minutes before trying again.', 'aryasutra-ai' ), array( 'status' => 429 ) );
		}

		$raw_messages = $request->get_param( 'messages' );
		if ( ! is_array( $raw_messages ) || empty( $raw_messages ) ) {
			return new WP_Error( 'aryasutra_empty', __( 'Message is required.', 'aryasutra-ai' ), array( 'status' => 400 ) );
		}
		$max_chars = max( 100, min( 5000, absint( $settings['chatbot_max_chars'] ) ) );
		$messages  = array();
		foreach ( array_slice( $raw_messages, -11 ) as $item ) {
			if ( ! is_array( $item ) || ! isset( $item['content'] ) ) { continue; }
			$clean_text = trim( sanitize_textarea_field( (string) $item['content'] ) );
			if ( '' === $clean_text ) { continue; }
			$clean_text = function_exists( 'mb_substr' ) ? mb_substr( $clean_text, 0, $max_chars ) : substr( $clean_text, 0, $max_chars );
			$messages[] = array( 'role' => ( isset( $item['role'] ) && 'assistant' === $item['role'] ) ? 'assistant' : 'user', 'content' => $clean_text );
		}
		while ( ! empty( $messages ) && 'user' !== $messages[0]['role'] ) {
			array_shift( $messages );
		}
		if ( empty( $messages ) ) {
			return new WP_Error( 'aryasutra_empty', __( 'Message is required.', 'aryasutra-ai' ), array( 'status' => 400 ) );
		}
		$last_entry = end( $messages );
		if ( 'user' !== $last_entry['role'] ) {
			return new WP_Error( 'aryasutra_invalid_turn', __( 'The final message must be from the user.', 'aryasutra-ai' ), array( 'status' => 400 ) );
		}
		$last_user     = $last_entry['content'];
		$system_prompt = (string) $settings['chatbot_system_prompt'];

		if ( ! empty( $settings['chatbot_content_aware'] ) ) {
			$context_posts = get_posts( array( 's' => sanitize_text_field( substr( $last_user, 0, 200 ) ), 'post_type' => array( 'post', 'page' ), 'post_status' => 'publish', 'has_password' => false, 'posts_per_page' => 4, 'no_found_rows' => true ) );
			if ( ! empty( $context_posts ) ) {
				$snippets = array();
				foreach ( $context_posts as $cp ) {
					$snippets[] = sprintf( '- %s (%s): %s', $cp->post_title, get_permalink( $cp->ID ), wp_trim_words( wp_strip_all_tags( strip_shortcodes( $cp->post_content ) ), 100, '...' ) );
				}
				$system_prompt .= "\n\nRelevant website content:\n" . implode( "\n", $snippets );
			}
		}

		$result = $this->core->chat( $messages, $system_prompt, '', 'chatbot' );
		if ( is_wp_error( $result ) ) {
			$friendly = ! empty( $settings['chatbot_fallback_error'] ) ? (string) $settings['chatbot_fallback_error'] : __( 'Support is temporarily busy. Please try again in a moment.', 'aryasutra-ai' );
			return rest_ensure_response( array( 'reply' => $friendly, 'fallback' => true ) );
		}
		return rest_ensure_response( array( 'reply' => $result['reply'], 'provider' => $result['provider'], 'model' => $result['model'] ) );
	}
}

}
