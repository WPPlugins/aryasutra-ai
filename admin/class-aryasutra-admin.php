<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'AryaSutra_Admin' ) ) {

class AryaSutra_Admin {

	private $core;
	private $mcp;

	public function __construct( AryaSutra_Core $core, AryaSutra_MCP $mcp ) {
		$this->core = $core;
		$this->mcp  = $mcp;
	}

	public function init() {
		add_action( 'admin_menu', array( $this, 'register_menu' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'admin_post_aryasutra_save', array( $this, 'handle_save' ) );
		add_action( 'admin_post_aryasutra_undo', array( $this, 'handle_undo' ) );
		add_action( 'admin_post_aryasutra_clear_logs', array( $this, 'handle_clear_logs' ) );
	}

	public function register_menu() {
		$menu_title = apply_filters( 'aryasutra_brand_name', __( 'AryaSutra AI', 'aryasutra-ai' ) );
		add_menu_page( $menu_title, $menu_title, 'manage_options', 'aryasutra', array( $this, 'render_page' ), ARYASUTRA_PLUGIN_URL . 'assets/images/menu-icon.png', 59 );
	}

	public function enqueue_assets( $hook ) {
		if ( 'toplevel_page_aryasutra' !== $hook ) { return; }
		wp_enqueue_media();
		$adm_css_v = file_exists( ARYASUTRA_PLUGIN_DIR . 'assets/css/admin.css' ) ? (string) filemtime( ARYASUTRA_PLUGIN_DIR . 'assets/css/admin.css' ) : ARYASUTRA_VERSION;
		$bot_css_v = file_exists( ARYASUTRA_PLUGIN_DIR . 'assets/css/chatbot.css' ) ? (string) filemtime( ARYASUTRA_PLUGIN_DIR . 'assets/css/chatbot.css' ) : ARYASUTRA_VERSION;
		$adm_js_v  = file_exists( ARYASUTRA_PLUGIN_DIR . 'assets/js/admin.js' ) ? (string) filemtime( ARYASUTRA_PLUGIN_DIR . 'assets/js/admin.js' ) : ARYASUTRA_VERSION;

		wp_enqueue_style( 'aryasutra-admin', ARYASUTRA_PLUGIN_URL . 'assets/css/admin.css', array(), $adm_css_v );
		wp_enqueue_style( 'aryasutra-chatbot', ARYASUTRA_PLUGIN_URL . 'assets/css/chatbot.css', array(), $bot_css_v );
		wp_enqueue_script( 'aryasutra-admin', ARYASUTRA_PLUGIN_URL . 'assets/js/admin.js', array(), $adm_js_v, true );
		wp_localize_script(
			'aryasutra-admin',
			'aryaSutraAdmin',
			array(
				'adminChatUrl' => esc_url_raw( rest_url( 'aryasutra/v1/admin-chat' ) ),
				'genPostUrl'   => esc_url_raw( rest_url( 'aryasutra/v1/generate-post' ) ),
				'testConnUrl'  => esc_url_raw( rest_url( 'aryasutra/v1/test-connection' ) ),
				'nonce'        => wp_create_nonce( 'wp_rest' ),
				'siteUrl'      => esc_url_raw( home_url() ),
				'siteName'     => get_bloginfo( 'name' ),
				'adminEmail'   => sanitize_email( get_option( 'admin_email' ) ),
				'i18n'         => array(
					'copied'     => __( 'Copied!', 'aryasutra-ai' ),
					'testing'    => __( 'Testing...', 'aryasutra-ai' ),
					'connected'  => __( 'Connected', 'aryasutra-ai' ),
					'failed'     => __( 'Failed', 'aryasutra-ai' ),
					'netError'   => __( 'Network error.', 'aryasutra-ai' ),
					'generating' => __( 'Generating article...', 'aryasutra-ai' ),
					'editDraft'  => __( 'Edit Saved Draft', 'aryasutra-ai' ),
					'genFailed'  => __( 'Generation failed.', 'aryasutra-ai' ),
					'wsError'    => __( 'Unable to get a response.', 'aryasutra-ai' ),
					'mediaTitle' => __( 'Select AI Assistant Mascot / Logo', 'aryasutra-ai' ),
					'mediaBtn'   => __( 'Use as Mascot', 'aryasutra-ai' ),
					'checkKey'   => __( 'Check API key and model.', 'aryasutra-ai' ),
				),
			)
		);
	}

	public function handle_save() {
		if ( ! current_user_can( 'manage_options' ) ) { wp_die( esc_html__( 'Unauthorized request.', 'aryasutra-ai' ), 403 ); }
		check_admin_referer( 'aryasutra_save_action', 'aryasutra_nonce' );

		$current = $this->core->get_settings();
		$tab     = isset( $_POST['aryasutra_tab'] ) ? sanitize_key( wp_unslash( $_POST['aryasutra_tab'] ) ) : 'providers';
		$notice  = 'saved';

		if ( 'providers' === $tab ) {
			$providers = $this->core->get_providers();
			$req_prov  = isset( $_POST['default_provider'] ) ? sanitize_key( wp_unslash( $_POST['default_provider'] ) ) : 'openai';
			$current['default_provider'] = isset( $providers[ $req_prov ] ) ? $req_prov : 'openai';

			foreach ( array( 'openai_api_key', 'anthropic_api_key', 'google_api_key', 'nvidia_api_key', 'mistral_api_key', 'custom_api_key' ) as $kf ) {
				if ( ! empty( $_POST[ 'clear_' . $kf ] ) ) {
					$current[ $kf ] = '';
				} elseif ( isset( $_POST[ $kf ] ) ) {
					$san = sanitize_text_field( wp_unslash( $_POST[ $kf ] ) );
					if ( '' !== trim( $san ) ) { $current[ $kf ] = trim( $san ); }
				}
			}
			foreach ( array( 'openai_model', 'anthropic_model', 'google_model', 'nvidia_model', 'mistral_model', 'custom_model' ) as $mf ) {
				$current[ $mf ] = isset( $_POST[ $mf ] ) ? sanitize_text_field( wp_unslash( $_POST[ $mf ] ) ) : '';
			}
			$custom_ep = isset( $_POST['custom_endpoint'] ) ? trim( esc_url_raw( wp_unslash( $_POST['custom_endpoint'] ) ) ) : '';
			if ( '' !== $custom_ep ) {
				if ( is_wp_error( AryaSutra_Core::validate_endpoint_url( $custom_ep, 'custom' ) ) ) { $notice = 'unsafe_endpoint'; }
				else { $current['custom_endpoint'] = $custom_ep; }
			} else {
				$current['custom_endpoint'] = '';
			}
			$current['prefer_wp_ai_client']     = isset( $_POST['prefer_wp_ai_client'] ) ? 1 : 0;
			$current['preserve_data_uninstall'] = isset( $_POST['preserve_data_uninstall'] ) ? 1 : 0;
		} elseif ( 'chatbot' === $tab ) {
			$current['chatbot_enabled']      = isset( $_POST['chatbot_enabled'] ) ? 1 : 0;
			$current['chatbot_sitewide']     = isset( $_POST['chatbot_sitewide'] ) ? 1 : 0;
			$current['chatbot_open_default'] = isset( $_POST['chatbot_open_default'] ) ? 1 : 0;
			$current['chatbot_mascot_url']   = isset( $_POST['chatbot_mascot_url'] ) ? esc_url_raw( wp_unslash( $_POST['chatbot_mascot_url'] ) ) : '';

			if ( ! empty( $_FILES['chatbot_mascot_file']['name'] ) && ! empty( $_FILES['chatbot_mascot_file']['tmp_name'] ) ) {
				$allowed_mimes = array( 'png' => 'image/png', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'webp' => 'image/webp', 'gif' => 'image/gif' );
				$tmp_path  = sanitize_text_field( wp_unslash( $_FILES['chatbot_mascot_file']['tmp_name'] ) );
				$orig_name = sanitize_file_name( wp_unslash( $_FILES['chatbot_mascot_file']['name'] ) );
				$ft        = wp_check_filetype_and_ext( $tmp_path, $orig_name, $allowed_mimes );
				if ( ! empty( $ft['ext'] ) && ! empty( $ft['type'] ) && isset( $allowed_mimes[ $ft['ext'] ] ) ) {
					require_once ABSPATH . 'wp-admin/includes/file.php';
					require_once ABSPATH . 'wp-admin/includes/media.php';
					require_once ABSPATH . 'wp-admin/includes/image.php';
					$aid = media_handle_upload( 'chatbot_mascot_file', 0, array(), array( 'test_form' => false, 'mimes' => $allowed_mimes ) );
					if ( ! is_wp_error( $aid ) && wp_get_attachment_url( $aid ) ) { $current['chatbot_mascot_url'] = esc_url_raw( wp_get_attachment_url( $aid ) ); }
				} else {
					$notice = 'invalid_image';
				}
			}
			$current['chatbot_content_aware']  = isset( $_POST['chatbot_content_aware'] ) ? 1 : 0;
			$current['chatbot_theme']          = 'default';
			$current['chatbot_title']          = isset( $_POST['chatbot_title'] ) ? sanitize_text_field( wp_unslash( $_POST['chatbot_title'] ) ) : '';
			$current['chatbot_welcome']        = isset( $_POST['chatbot_welcome'] ) ? sanitize_text_field( wp_unslash( $_POST['chatbot_welcome'] ) ) : '';
			$current['chatbot_placeholder']    = isset( $_POST['chatbot_placeholder'] ) ? sanitize_text_field( wp_unslash( $_POST['chatbot_placeholder'] ) ) : '';
			$current['chatbot_system_prompt']  = isset( $_POST['chatbot_system_prompt'] ) ? sanitize_textarea_field( wp_unslash( $_POST['chatbot_system_prompt'] ) ) : '';
			$current['chatbot_fallback_error'] = isset( $_POST['chatbot_fallback_error'] ) ? sanitize_textarea_field( wp_unslash( $_POST['chatbot_fallback_error'] ) ) : '';
			$current['chatbot_rate_limit']     = isset( $_POST['chatbot_rate_limit'] ) ? max( 1, min( 500, absint( wp_unslash( $_POST['chatbot_rate_limit'] ) ) ) ) : 15;
			$current['chatbot_rate_window']    = isset( $_POST['chatbot_rate_window'] ) ? max( 1, min( 1440, absint( wp_unslash( $_POST['chatbot_rate_window'] ) ) ) ) : 10;
			$current['chatbot_max_chars']      = isset( $_POST['chatbot_max_chars'] ) ? max( 100, min( 5000, absint( wp_unslash( $_POST['chatbot_max_chars'] ) ) ) ) : 1000;
			$current['chatbot_gdpr_notice']    = isset( $_POST['chatbot_gdpr_notice'] ) ? sanitize_text_field( wp_unslash( $_POST['chatbot_gdpr_notice'] ) ) : '';
		} elseif ( 'mcp' === $tab ) {
			$current['mcp_enabled']       = isset( $_POST['mcp_enabled'] ) ? 1 : 0;
			$current['mcp_draft_only']    = isset( $_POST['mcp_draft_only'] ) ? 1 : 0;
			$current['mcp_editor_access'] = isset( $_POST['mcp_editor_access'] ) ? 1 : 0;
		}

		update_option( ARYASUTRA_OPTION_KEY, $current, false );
		wp_safe_redirect( add_query_arg( array( 'page' => 'aryasutra', 'tab' => $tab, 'updated' => '1', 'notice' => $notice ), admin_url( 'admin.php' ) ) );
		exit;
	}

	public function handle_undo() {
		if ( ! current_user_can( 'manage_options' ) ) { wp_die( esc_html__( 'Unauthorized request.', 'aryasutra-ai' ), 403 ); }
		check_admin_referer( 'aryasutra_undo_action', 'aryasutra_undo_nonce' );
		$entry_id = isset( $_POST['entry_id'] ) ? sanitize_text_field( wp_unslash( $_POST['entry_id'] ) ) : '';
		$status   = $this->mcp->undo_entry( $entry_id );
		wp_safe_redirect( add_query_arg( array( 'page' => 'aryasutra', 'tab' => 'mcp', 'undo_status' => sanitize_key( $status ) ), admin_url( 'admin.php' ) ) );
		exit;
	}

	public function handle_clear_logs() {
		if ( ! current_user_can( 'manage_options' ) ) { wp_die( esc_html__( 'Unauthorized request.', 'aryasutra-ai' ), 403 ); }
		check_admin_referer( 'aryasutra_clear_logs_action', 'aryasutra_clear_logs_nonce' );
		update_option( ARYASUTRA_LOGS_KEY, array(), false );
		wp_safe_redirect( add_query_arg( array( 'page' => 'aryasutra', 'tab' => 'insights', 'cleared' => '1' ), admin_url( 'admin.php' ) ) );
		exit;
	}

	private function render_key_input( $provider, $field_name, $placeholder, $settings ) {
		$status = $this->core->get_key_status( $provider, $settings );
		if ( 'constant' === $status ) {
			echo '<span class="aryasutra-badge badge-ok">' . esc_html__( 'Configured via wp-config.php', 'aryasutra-ai' ) . '</span>';
			return;
		}
		$ph = ( 'saved' === $status ) ? __( 'Key saved — enter a new key to replace', 'aryasutra-ai' ) : $placeholder;
		echo '<input type="password" name="' . esc_attr( $field_name ) . '" value="" class="regular-text" autocomplete="new-password" placeholder="' . esc_attr( $ph ) . '">';
		if ( 'saved' === $status ) {
			echo ' <span class="aryasutra-badge badge-ok">' . esc_html__( 'Saved', 'aryasutra-ai' ) . '</span>';
			echo ' <label class="aryasutra-clear-key"><input type="checkbox" name="clear_' . esc_attr( $field_name ) . '" value="1"> ' . esc_html__( 'Clear', 'aryasutra-ai' ) . '</label>';
		}
	}

	public function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) { wp_die( esc_html__( 'Unauthorized request.', 'aryasutra-ai' ), 403 ); }
		$settings    = $this->core->get_settings();
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only navigation.
		$tab         = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'dashboard';
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only status flag.
		$updated     = isset( $_GET['updated'] ) && '1' === sanitize_key( wp_unslash( $_GET['updated'] ) );
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only status flag.
		$notice      = isset( $_GET['notice'] ) ? sanitize_key( wp_unslash( $_GET['notice'] ) ) : '';
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only status flag.
		$undo_status = isset( $_GET['undo_status'] ) ? sanitize_key( wp_unslash( $_GET['undo_status'] ) ) : '';
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only status flag.
		$cleared     = isset( $_GET['cleared'] ) && '1' === sanitize_key( wp_unslash( $_GET['cleared'] ) );
		$history     = get_option( ARYASUTRA_HISTORY_KEY, array() );
		$logs        = get_option( ARYASUTRA_LOGS_KEY, array() );
		$mcp_url     = rest_url( 'aryasutra/v1/mcp' );
		$uses_native = ( 'wp_ai_client' === $settings['default_provider'] || ( ! empty( $settings['prefer_wp_ai_client'] ) && in_array( $settings['default_provider'], AryaSutra_Core::NATIVE_ELIGIBLE_PROVIDERS, true ) ) ) && AryaSutra_Core::is_wp_ai_client_available();
		$has_key     = ( 'none' !== $this->core->get_key_status( $settings['default_provider'], $settings ) ) || $uses_native;
		$brand_name  = apply_filters( 'aryasutra_brand_name', __( 'AryaSutra AI', 'aryasutra-ai' ) );
		$brand_logo  = apply_filters( 'aryasutra_brand_logo', ARYASUTRA_PLUGIN_URL . 'assets/images/brand-mark.png' );
		$brand_tag   = apply_filters( 'aryasutra_brand_badge', 'v' . ARYASUTRA_VERSION );

		$core_tabs = array(
			'dashboard' => array( 'label' => __( 'Dashboard', 'aryasutra-ai' ), 'badge' => 0 ),
			'providers' => array( 'label' => __( 'AI Providers', 'aryasutra-ai' ), 'badge' => 0 ),
			'chatbot'   => array( 'label' => __( 'Chatbot', 'aryasutra-ai' ), 'badge' => 0 ),
			'mcp'       => array( 'label' => __( 'MCP Server', 'aryasutra-ai' ), 'badge' => 0 ),
			'studio'    => array( 'label' => __( 'Content Studio', 'aryasutra-ai' ), 'badge' => 0 ),
			'workspace' => array( 'label' => __( 'Workspace', 'aryasutra-ai' ), 'badge' => 0 ),
			'insights'  => array( 'label' => __( 'Insights', 'aryasutra-ai' ), 'badge' => 0 ),
		);
		$pro_tabs = apply_filters( 'aryasutra_pro_nav_tabs', array() );
		?>
		<div class="wrap arya-studio-shell">
			<aside class="arya-studio-rail">
				<div class="arya-studio-brand">
					<img src="<?php echo esc_url( $brand_logo ); ?>" alt="" width="34" height="34">
					<div>
						<strong><?php echo esc_html( $brand_name ); ?></strong>
						<span><?php echo esc_html( $brand_tag ); ?></span>
					</div>
				</div>
				<nav class="arya-studio-nav" aria-label="<?php esc_attr_e( 'AryaSutra AI navigation', 'aryasutra-ai' ); ?>">
					<?php foreach ( $core_tabs as $tk => $tinfo ) : ?>
						<a href="<?php echo esc_url( admin_url( 'admin.php?page=aryasutra&tab=' . $tk ) ); ?>" class="<?php echo $tab === $tk ? 'is-active' : ''; ?>"<?php echo $tab === $tk ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $tinfo['label'] ); ?></a>
					<?php endforeach; ?>
					<?php if ( ! empty( $pro_tabs ) && is_array( $pro_tabs ) ) : ?>
						<div class="arya-studio-nav-group"><?php esc_html_e( 'Extensions', 'aryasutra-ai' ); ?></div>
						<?php foreach ( $pro_tabs as $pk => $pinfo ) : ?>
							<a href="<?php echo esc_url( admin_url( 'admin.php?page=aryasutra&tab=' . $pk ) ); ?>" class="<?php echo $tab === $pk ? 'is-active' : ''; ?>">
								<?php echo esc_html( $pinfo['label'] ); ?>
								<?php if ( ! empty( $pinfo['badge'] ) ) : ?><span class="arya-studio-pill-alert"><?php echo esc_html( $pinfo['badge'] ); ?></span><?php endif; ?>
							</a>
						<?php endforeach; ?>
					<?php endif; ?>
				</nav>
				<div class="arya-studio-foot">
					<a href="https://aryawp.in/docs/aryasutra/" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Documentation', 'aryasutra-ai' ); ?> &nearr;</a>
					<a href="https://aryawp.in/plugins/aryasutra/" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Plugin Page', 'aryasutra-ai' ); ?> &nearr;</a>
					<?php if ( empty( $pro_tabs ) ) : ?>
						<a href="https://aryawp.in/plugins/aryasutra-pro/" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'AryaSutra AI Pro', 'aryasutra-ai' ); ?> &nearr;</a>
					<?php endif; ?>
				</div>
			</aside>

			<main class="arya-studio-canvas">
				<?php if ( 'unsafe_endpoint' === $notice ) : ?>
					<div class="arya-studio-toast arya-studio-toast-warn" role="alert"><?php esc_html_e( 'Custom endpoint was rejected: public endpoints must use HTTPS and resolve to public IP addresses.', 'aryasutra-ai' ); ?></div>
				<?php elseif ( 'invalid_image' === $notice ) : ?>
					<div class="arya-studio-toast arya-studio-toast-warn" role="alert"><?php esc_html_e( 'Mascot upload rejected: please upload a valid PNG, JPEG, WebP, or GIF image.', 'aryasutra-ai' ); ?></div>
				<?php elseif ( $updated ) : ?>
					<div class="arya-studio-toast" role="status"><?php esc_html_e( 'Settings saved successfully.', 'aryasutra-ai' ); ?></div>
				<?php endif; ?>
				<?php if ( $cleared ) : ?><div class="arya-studio-toast" role="status"><?php esc_html_e( 'Usage logs cleared.', 'aryasutra-ai' ); ?></div><?php endif; ?>
				<?php if ( 'conflict' === $undo_status ) : ?><div class="arya-studio-toast arya-studio-toast-warn" role="alert"><?php esc_html_e( 'Undo skipped: this post was edited by a human after the MCP action.', 'aryasutra-ai' ); ?></div>
				<?php elseif ( 'forbidden' === $undo_status ) : ?><div class="arya-studio-toast arya-studio-toast-warn" role="alert"><?php esc_html_e( 'Undo denied: insufficient permissions for the target post.', 'aryasutra-ai' ); ?></div>
				<?php elseif ( 'failed' === $undo_status || 'not_found' === $undo_status ) : ?><div class="arya-studio-toast arya-studio-toast-warn" role="alert"><?php esc_html_e( 'Unable to undo this entry: the target object or history record is no longer available.', 'aryasutra-ai' ); ?></div>
				<?php elseif ( 'undone' === $undo_status ) : ?><div class="arya-studio-toast" role="status"><?php esc_html_e( 'Action undone successfully.', 'aryasutra-ai' ); ?></div><?php endif; ?>

				<?php if ( isset( $pro_tabs[ $tab ] ) ) : ?>
					<?php do_action( 'aryasutra_render_pro_tab', $tab, $settings ); ?>

				<?php elseif ( 'dashboard' === $tab ) : ?>
					<div class="arya-studio-head">
						<h1><?php echo esc_html( $brand_name ); ?> &mdash; <?php esc_html_e( 'Control Studio', 'aryasutra-ai' ); ?></h1>
						<p><?php esc_html_e( 'Connect your preferred AI provider using your own API key. Run a content-aware AI chatbot, generate draft articles, and connect AI agents directly via WordPress MCP.', 'aryasutra-ai' ); ?></p>
					</div>
					<?php do_action( 'aryasutra_dashboard_top_kpis' ); ?>

					<div class="aryasutra-card" style="margin-bottom:20px;">
						<h2><?php esc_html_e( 'Quick Start Checklist', 'aryasutra-ai' ); ?></h2>
						<div class="aryasutra-steps">
							<div class="aryasutra-step <?php echo $has_key ? 'is-done' : ''; ?>">
								<span class="aryasutra-step-dot"><?php echo $has_key ? '&#10003;' : '1'; ?></span>
								<div><strong><?php esc_html_e( 'Connect an AI Provider', 'aryasutra-ai' ); ?></strong><p><?php esc_html_e( 'Choose OpenAI, Google Gemini, Anthropic Claude, Mistral AI, NVIDIA NIM, or a Custom HTTPS endpoint and click Test Connection.', 'aryasutra-ai' ); ?></p></div>
								<a href="<?php echo esc_url( admin_url( 'admin.php?page=aryasutra&tab=providers' ) ); ?>" class="button button-small"><?php esc_html_e( 'AI Providers', 'aryasutra-ai' ); ?></a>
							</div>
							<div class="aryasutra-step <?php echo ! empty( $settings['chatbot_enabled'] ) ? 'is-done' : ''; ?>">
								<span class="aryasutra-step-dot"><?php echo ! empty( $settings['chatbot_enabled'] ) ? '&#10003;' : '2'; ?></span>
								<div><strong><?php esc_html_e( 'Configure Your Chatbot', 'aryasutra-ai' ); ?></strong><p><?php esc_html_e( 'Customize your prompt, preview live, and enable the floating popup or [aryasutra_chatbot] shortcode.', 'aryasutra-ai' ); ?></p></div>
								<a href="<?php echo esc_url( admin_url( 'admin.php?page=aryasutra&tab=chatbot' ) ); ?>" class="button button-small"><?php esc_html_e( 'Chatbot', 'aryasutra-ai' ); ?></a>
							</div>
							<div class="aryasutra-step <?php echo ! empty( $settings['mcp_enabled'] ) ? 'is-done' : ''; ?>">
								<span class="aryasutra-step-dot"><?php echo ! empty( $settings['mcp_enabled'] ) ? '&#10003;' : '3'; ?></span>
								<div><strong><?php esc_html_e( 'Review Direct MCP Server Settings', 'aryasutra-ai' ); ?></strong><p><?php esc_html_e( 'Copy your MCP endpoint URL and authenticate with a WordPress Application Password.', 'aryasutra-ai' ); ?></p></div>
								<a href="<?php echo esc_url( admin_url( 'admin.php?page=aryasutra&tab=mcp' ) ); ?>" class="button button-small"><?php esc_html_e( 'MCP Server', 'aryasutra-ai' ); ?></a>
							</div>
						</div>
					</div>

					<div class="aryasutra-grid-3">
						<div class="aryasutra-card">
							<h3><?php esc_html_e( 'Default AI Provider', 'aryasutra-ai' ); ?></h3>
							<p class="aryasutra-stat"><?php echo esc_html( strtoupper( $settings['default_provider'] ) ); ?></p>
							<p style="margin-bottom:12px;"><?php echo $uses_native ? '<span class="aryasutra-badge badge-ok">' . esc_html__( 'Core AI Client Ready', 'aryasutra-ai' ) . '</span>' : ( $has_key ? '<span class="aryasutra-badge badge-ok">' . esc_html__( 'API Key Ready', 'aryasutra-ai' ) . '</span>' : '<span class="aryasutra-badge badge-err">' . esc_html__( 'Provider Setup Needed', 'aryasutra-ai' ) . '</span>' ); ?></p>
							<a href="<?php echo esc_url( admin_url( 'admin.php?page=aryasutra&tab=providers' ) ); ?>" class="button"><?php esc_html_e( 'Configure & Test Keys', 'aryasutra-ai' ); ?></a>
						</div>
						<div class="aryasutra-card">
							<h3><?php esc_html_e( 'Chatbot Widget', 'aryasutra-ai' ); ?></h3>
							<p class="aryasutra-stat"><?php echo ! empty( $settings['chatbot_enabled'] ) ? esc_html__( 'Active', 'aryasutra-ai' ) : esc_html__( 'Off', 'aryasutra-ai' ); ?></p>
							<div class="aryasutra-copy-row"><code>[aryasutra_chatbot]</code><button type="button" class="button button-small aryasutra-copy-btn" data-copy="[aryasutra_chatbot]"><?php esc_html_e( 'Copy', 'aryasutra-ai' ); ?></button></div>
						</div>
						<div class="aryasutra-card">
							<h3><?php esc_html_e( 'Direct MCP Server', 'aryasutra-ai' ); ?></h3>
							<p class="aryasutra-stat"><?php echo esc_html( count( $this->mcp->get_tools() ) . ' ' . __( 'Tools', 'aryasutra-ai' ) ); ?></p>
							<a href="<?php echo esc_url( admin_url( 'admin.php?page=aryasutra&tab=mcp' ) ); ?>" class="button"><?php esc_html_e( 'Open MCP Settings', 'aryasutra-ai' ); ?></a>
						</div>
					</div>

				<?php elseif ( 'providers' === $tab ) : ?>
					<div class="arya-studio-head">
						<h1><?php esc_html_e( 'AI Service Connectors (Bring Your Own Key)', 'aryasutra-ai' ); ?></h1>
						<p><?php esc_html_e( 'Select any supported AI provider and enter your own API key (or define a wp-config.php constant). Requests are sent directly from your WordPress server to your chosen provider.', 'aryasutra-ai' ); ?></p>
					</div>

					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="aryasutra-card">
						<input type="hidden" name="action" value="aryasutra_save">
						<input type="hidden" name="aryasutra_tab" value="providers">
						<?php wp_nonce_field( 'aryasutra_save_action', 'aryasutra_nonce' ); ?>
						<table class="form-table">
							<tr>
								<th><label for="arya-default-provider"><?php esc_html_e( 'Default Provider', 'aryasutra-ai' ); ?></label></th>
								<td>
									<select name="default_provider" id="arya-default-provider">
										<?php foreach ( $this->core->get_providers() as $k => $p ) : ?>
											<option value="<?php echo esc_attr( $k ); ?>" <?php selected( $settings['default_provider'], $k ); ?>><?php echo esc_html( $p['label'] ); ?></option>
										<?php endforeach; ?>
									</select>
									<button type="button" id="arya-test-conn" class="button" style="margin-left:8px;"><?php esc_html_e( 'Test Connection', 'aryasutra-ai' ); ?></button>
									<span id="arya-test-result" role="status" aria-live="polite" style="margin-left:10px;font-weight:600;"></span>
								</td>
							</tr>
							<tr>
								<th><?php esc_html_e( 'WordPress AI Client (WP 7.0+)', 'aryasutra-ai' ); ?></th>
								<td>
									<?php if ( AryaSutra_Core::is_wp_ai_client_available() ) : ?>
										<span class="aryasutra-badge badge-ok"><?php esc_html_e( 'Active & Ready via Settings -> Connectors', 'aryasutra-ai' ); ?></span>
									<?php elseif ( function_exists( 'wp_ai_client_prompt' ) ) : ?>
										<span class="aryasutra-badge arya-tag-warn"><?php esc_html_e( 'Available (Configure a provider in Settings -> Connectors)', 'aryasutra-ai' ); ?></span>
									<?php else : ?>
										<span class="aryasutra-badge"><?php esc_html_e( 'Requires WordPress 7.0+ (Using BYOK Fallback)', 'aryasutra-ai' ); ?></span>
									<?php endif; ?>
									<br><label style="display:inline-block;margin-top:6px;"><input type="checkbox" name="prefer_wp_ai_client" value="1" <?php checked( ! empty( $settings['prefer_wp_ai_client'] ), true ); ?>> <?php esc_html_e( 'Prefer WordPress Core AI Client when configured (uses native Core even if a BYOK key is saved, unless a BYOK-only provider like NVIDIA NIM or Custom is selected).', 'aryasutra-ai' ); ?></label>
								</td>
							</tr>
							<tr><th><?php esc_html_e( 'OpenAI', 'aryasutra-ai' ); ?></th><td><?php $this->render_key_input( 'openai', 'openai_api_key', 'sk-...', $settings ); ?><br><input type="text" name="openai_model" value="<?php echo esc_attr( $settings['openai_model'] ); ?>" class="regular-text" style="margin-top:6px;"></td></tr>
							<tr><th><?php esc_html_e( 'Google Gemini', 'aryasutra-ai' ); ?></th><td><?php $this->render_key_input( 'google', 'google_api_key', 'AIza...', $settings ); ?><br><input type="text" name="google_model" value="<?php echo esc_attr( $settings['google_model'] ); ?>" class="regular-text" style="margin-top:6px;"></td></tr>
							<tr><th><?php esc_html_e( 'Anthropic (Claude)', 'aryasutra-ai' ); ?></th><td><?php $this->render_key_input( 'anthropic', 'anthropic_api_key', 'sk-ant-...', $settings ); ?><br><input type="text" name="anthropic_model" value="<?php echo esc_attr( $settings['anthropic_model'] ); ?>" class="regular-text" style="margin-top:6px;"></td></tr>
							<tr><th><?php esc_html_e( 'Mistral AI', 'aryasutra-ai' ); ?></th><td><?php $this->render_key_input( 'mistral', 'mistral_api_key', __( 'Mistral API Key', 'aryasutra-ai' ), $settings ); ?><br><input type="text" name="mistral_model" value="<?php echo esc_attr( $settings['mistral_model'] ); ?>" class="regular-text" style="margin-top:6px;"></td></tr>
							<tr><th><?php esc_html_e( 'NVIDIA NIM', 'aryasutra-ai' ); ?></th><td><?php $this->render_key_input( 'nvidia', 'nvidia_api_key', 'nvapi-...', $settings ); ?><br><input type="text" name="nvidia_model" value="<?php echo esc_attr( $settings['nvidia_model'] ); ?>" class="regular-text" style="margin-top:6px;" placeholder="meta/llama-3.3-70b-instruct"></td></tr>
							<tr><th><?php esc_html_e( 'Custom (OpenAI-Compatible)', 'aryasutra-ai' ); ?></th><td><input type="url" name="custom_endpoint" value="<?php echo esc_attr( $settings['custom_endpoint'] ); ?>" class="regular-text" placeholder="https://api.example.com/v1/chat/completions"><br><div style="margin-top:6px;"><?php $this->render_key_input( 'custom', 'custom_api_key', __( 'Optional API Key', 'aryasutra-ai' ), $settings ); ?></div><input type="text" name="custom_model" value="<?php echo esc_attr( $settings['custom_model'] ); ?>" class="regular-text" placeholder="<?php esc_attr_e( 'Model ID', 'aryasutra-ai' ); ?>" style="margin-top:6px;"><p class="description"><?php esc_html_e( 'Public custom endpoints must use HTTPS and resolve to public IPs (private/local IPs are blocked unless explicitly enabled via the aryasutra_allow_local_endpoint developer filter).', 'aryasutra-ai' ); ?></p></td></tr>
							<tr><th><?php esc_html_e( 'Uninstall Data Retention', 'aryasutra-ai' ); ?></th><td><label><input type="checkbox" name="preserve_data_uninstall" value="1" <?php checked( ! empty( $settings['preserve_data_uninstall'] ), true ); ?>> <?php esc_html_e( 'Keep AryaSutra settings and logs when uninstalling the plugin (unchecked = remove all AryaSutra options on uninstall).', 'aryasutra-ai' ); ?></label></td></tr>
						</table>
						<?php submit_button( __( 'Save Provider Settings', 'aryasutra-ai' ) ); ?>
					</form>

				<?php elseif ( 'chatbot' === $tab ) : ?>
					<div class="arya-studio-head">
						<h1><?php esc_html_e( 'Chatbot Settings', 'aryasutra-ai' ); ?></h1>
						<p><?php esc_html_e( 'Configure your built-in site chatbot and preview changes in real time.', 'aryasutra-ai' ); ?></p>
					</div>
					<div class="aryasutra-split">
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" enctype="multipart/form-data" class="aryasutra-card">
							<input type="hidden" name="action" value="aryasutra_save">
							<input type="hidden" name="aryasutra_tab" value="chatbot">
							<?php wp_nonce_field( 'aryasutra_save_action', 'aryasutra_nonce' ); ?>
							<div class="aryasutra-copy-row" style="margin-bottom:12px;">
								<span><?php esc_html_e( 'Shortcode:', 'aryasutra-ai' ); ?> <code>[aryasutra_chatbot]</code></span>
								<button type="button" class="button button-small aryasutra-copy-btn" data-copy="[aryasutra_chatbot]"><?php esc_html_e( 'Copy', 'aryasutra-ai' ); ?></button>
							</div>
							<table class="form-table">
								<?php
								$default_mascot = ARYASUTRA_PLUGIN_URL . 'assets/images/brand-mark.png';
								$cur_mascot     = ! empty( $settings['chatbot_mascot_url'] ) ? $settings['chatbot_mascot_url'] : $default_mascot;
								?>
								<tr><th><?php esc_html_e( 'Enable &amp; Popup', 'aryasutra-ai' ); ?></th><td>
									<label><input type="checkbox" name="chatbot_enabled" value="1" <?php checked( $settings['chatbot_enabled'], 1 ); ?>> <?php esc_html_e( 'Enable chatbot', 'aryasutra-ai' ); ?></label><br>
									<label><input type="checkbox" name="chatbot_sitewide" value="1" <?php checked( $settings['chatbot_sitewide'], 1 ); ?>> <?php esc_html_e( 'Show floating popup site-wide', 'aryasutra-ai' ); ?></label><br>
									<label><input type="checkbox" name="chatbot_open_default" value="1" <?php checked( ! empty( $settings['chatbot_open_default'] ), true ); ?>> <?php esc_html_e( 'Open AI Assistant expanded by default', 'aryasutra-ai' ); ?></label>
								</td></tr>
								<tr><th><?php esc_html_e( 'Assistant Mascot / Logo', 'aryasutra-ai' ); ?></th><td>
									<div style="display:flex;align-items:center;gap:12px;margin-bottom:8px;">
										<img id="arya-mascot-thumb" src="<?php echo esc_url( $cur_mascot ); ?>" data-default="<?php echo esc_url( $default_mascot ); ?>" alt="" style="width:48px;height:48px;border-radius:50%;object-fit:cover;border:1px solid #cbd5e1;background:#fff;padding:2px;">
										<div>
											<button type="button" id="arya-upload-mascot-btn" class="button button-secondary"><?php esc_html_e( 'Choose from Media Library', 'aryasutra-ai' ); ?></button>
											<label class="button" style="cursor:pointer;"><?php esc_html_e( 'Upload Image File', 'aryasutra-ai' ); ?><input type="file" name="chatbot_mascot_file" id="arya-chat-mascot-file" accept="image/png,image/jpeg,image/webp,image/gif" style="display:none;"></label>
											<button type="button" id="arya-reset-mascot-btn" class="button"><?php esc_html_e( 'Reset Default Logo', 'aryasutra-ai' ); ?></button>
										</div>
									</div>
									<input type="url" name="chatbot_mascot_url" id="arya-chat-mascot-input" value="<?php echo esc_attr( $settings['chatbot_mascot_url'] ); ?>" class="large-text" placeholder="<?php esc_attr_e( 'Leave blank to use default logo', 'aryasutra-ai' ); ?>">
								</td></tr>
								<tr><th><?php esc_html_e( 'Title &amp; Welcome', 'aryasutra-ai' ); ?></th><td>
									<input type="text" name="chatbot_title" id="arya-chat-title-input" value="<?php echo esc_attr( $settings['chatbot_title'] ); ?>" class="regular-text"><br>
									<input type="text" name="chatbot_welcome" id="arya-chat-welcome-input" value="<?php echo esc_attr( $settings['chatbot_welcome'] ); ?>" class="large-text" style="margin-top:6px;">
								</td></tr>
								<tr><th><label for="arya-chat-placeholder-input"><?php esc_html_e( 'Input Placeholder', 'aryasutra-ai' ); ?></label></th><td><input type="text" name="chatbot_placeholder" id="arya-chat-placeholder-input" value="<?php echo esc_attr( $settings['chatbot_placeholder'] ); ?>" class="regular-text"></td></tr>
								<tr><th><label for="arya-chat-prompt"><?php esc_html_e( 'System Instructions', 'aryasutra-ai' ); ?></label></th><td>
									<textarea name="chatbot_system_prompt" id="arya-chat-prompt" rows="7" class="large-text"><?php echo esc_textarea( $settings['chatbot_system_prompt'] ); ?></textarea><br>
									<button type="button" id="arya-load-support-prompt" class="button button-secondary" style="margin-top:8px;"><?php esc_html_e( 'Load Customer Care Prompt Template', 'aryasutra-ai' ); ?></button>
								</td></tr>
								<tr><th><?php esc_html_e( 'Friendly Error Fallback', 'aryasutra-ai' ); ?></th><td><textarea name="chatbot_fallback_error" rows="2" class="large-text"><?php echo esc_textarea( $settings['chatbot_fallback_error'] ); ?></textarea></td></tr>
								<tr><th><?php esc_html_e( 'Content-Aware Context', 'aryasutra-ai' ); ?></th><td><label><input type="checkbox" name="chatbot_content_aware" value="1" <?php checked( $settings['chatbot_content_aware'], 1 ); ?>> <?php esc_html_e( 'Search published public posts &amp; pages (excluding password-protected content) to ground answers', 'aryasutra-ai' ); ?></label></td></tr>
								<tr><th><?php esc_html_e( 'Rate Limit &amp; Max Chars', 'aryasutra-ai' ); ?></th><td>
									<input type="number" name="chatbot_rate_limit" value="<?php echo esc_attr( $settings['chatbot_rate_limit'] ); ?>" min="1" max="500" style="width:70px;"> <?php esc_html_e( 'messages per', 'aryasutra-ai' ); ?>
									<input type="number" name="chatbot_rate_window" value="<?php echo esc_attr( $settings['chatbot_rate_window'] ); ?>" min="1" max="1440" style="width:70px;"> <?php esc_html_e( 'minutes', 'aryasutra-ai' ); ?><br>
									<label style="display:inline-block;margin-top:6px;"><?php esc_html_e( 'Max message length:', 'aryasutra-ai' ); ?> <input type="number" name="chatbot_max_chars" value="<?php echo esc_attr( $settings['chatbot_max_chars'] ); ?>" min="100" max="5000" style="width:80px;"></label>
								</td></tr>
								<tr><th><label for="arya-chat-gdpr-input"><?php esc_html_e( 'Privacy / GDPR Notice', 'aryasutra-ai' ); ?></label></th><td><input type="text" name="chatbot_gdpr_notice" id="arya-chat-gdpr-input" value="<?php echo esc_attr( $settings['chatbot_gdpr_notice'] ); ?>" class="large-text"></td></tr>
							</table>
							<?php submit_button( __( 'Save Chatbot Settings', 'aryasutra-ai' ) ); ?>
						</form>

						<div class="aryasutra-card aryasutra-preview-panel">
							<h3><?php esc_html_e( 'Live Preview', 'aryasutra-ai' ); ?></h3>
							<div id="arya-chat-preview" class="arya-chat-wrap arya-theme-default arya-mode-inline">
								<div class="arya-chat-window">
									<div class="arya-chat-header">
										<div class="arya-chat-dots"><span></span><span></span><span></span></div>
										<strong id="arya-prev-title"><?php echo esc_html( $settings['chatbot_title'] ); ?></strong>
										<div class="arya-chat-header-actions"><span>&#8635;</span></div>
									</div>
									<div class="arya-chat-messages" style="height:220px;">
										<div class="arya-msg arya-msg-assistant" id="arya-prev-welcome"><?php echo esc_html( $settings['chatbot_welcome'] ); ?></div>
										<div class="arya-msg arya-msg-user"><?php esc_html_e( 'How do I get started?', 'aryasutra-ai' ); ?></div>
										<div class="arya-msg arya-msg-assistant"><?php esc_html_e( 'Add your API key in AI Providers and your assistant is ready.', 'aryasutra-ai' ); ?></div>
									</div>
									<div class="arya-chat-form">
										<input type="text" class="arya-chat-input" id="arya-prev-placeholder" disabled placeholder="<?php echo esc_attr( $settings['chatbot_placeholder'] ); ?>">
										<button type="button" class="arya-chat-send" disabled><?php esc_html_e( 'Send', 'aryasutra-ai' ); ?></button>
									</div>
									<div class="arya-chat-gdpr" id="arya-prev-gdpr"><?php echo esc_html( $settings['chatbot_gdpr_notice'] ); ?></div>
								</div>
							</div>
						</div>
					</div>

				<?php elseif ( 'mcp' === $tab ) : ?>
					<?php
					$mcp_tools = $this->mcp->get_tools();
					$tool_caps = $this->mcp->get_tool_capabilities();
					$seo_det   = AryaSutra_MCP::detect_active_seo_plugin();
					?>
					<div class="arya-studio-head">
						<h1><?php esc_html_e( 'Direct WordPress MCP Server', 'aryasutra-ai' ); ?></h1>
						<p><?php esc_html_e( 'JSON-RPC 2.0 over HTTP POST authenticated via native WordPress Application Passwords (Users -> Profile -> Application Passwords).', 'aryasutra-ai' ); ?></p>
					</div>
					<div class="aryasutra-card" style="margin-bottom:20px;">
						<div class="aryasutra-copy-row" style="margin-bottom:16px;">
							<input type="text" readonly aria-label="<?php esc_attr_e( 'MCP Server Endpoint URL', 'aryasutra-ai' ); ?>" value="<?php echo esc_url( $mcp_url ); ?>" class="large-text" onclick="this.select();">
							<button type="button" class="button aryasutra-copy-btn" data-copy="<?php echo esc_attr( $mcp_url ); ?>"><?php esc_html_e( 'Copy URL', 'aryasutra-ai' ); ?></button>
						</div>
						<p class="description" style="margin-bottom:14px;">
							<?php
							echo esc_html(
								sprintf(
									/* translators: %s: Active SEO plugin label or None */
									__( 'Detected active SEO plugin for update_seo_meta: %s', 'aryasutra-ai' ),
									$seo_det ? $seo_det['label'] : __( 'None (update_seo_meta returns an unsupported notice until a supported SEO plugin is active)', 'aryasutra-ai' )
								)
							);
							?>
						</p>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
							<input type="hidden" name="action" value="aryasutra_save">
							<input type="hidden" name="aryasutra_tab" value="mcp">
							<?php wp_nonce_field( 'aryasutra_save_action', 'aryasutra_nonce' ); ?>
							<p><label><input type="checkbox" name="mcp_enabled" value="1" <?php checked( $settings['mcp_enabled'], 1 ); ?>> <strong><?php esc_html_e( 'Enable MCP Server endpoint', 'aryasutra-ai' ); ?></strong></label></p>
							<p><label><input type="checkbox" name="mcp_draft_only" value="1" <?php checked( $settings['mcp_draft_only'], 1 ); ?>> <?php esc_html_e( 'Draft-Only Safety Mode (enforced server-side: create_post allows only draft status and rejects publish, private, or pending)', 'aryasutra-ai' ); ?></label></p>
							<p><label><input type="checkbox" name="mcp_editor_access" value="1" <?php checked( $settings['mcp_editor_access'], 1 ); ?>> <?php esc_html_e( 'Allow Editors to connect with their own WordPress account (subject to per-tool capabilities)', 'aryasutra-ai' ); ?></label></p>
							<?php submit_button( __( 'Save MCP Settings', 'aryasutra-ai' ) ); ?>
						</form>
					</div>

					<div class="aryasutra-card" style="margin-bottom:20px;">
						<h3><?php esc_html_e( '12 Curated MCP Tools & Required WordPress Capabilities', 'aryasutra-ai' ); ?></h3>
						<table class="widefat striped">
							<thead><tr><th><?php esc_html_e( 'Tool Name', 'aryasutra-ai' ); ?></th><th><?php esc_html_e( 'Mode', 'aryasutra-ai' ); ?></th><th><?php esc_html_e( 'Base Capability', 'aryasutra-ai' ); ?></th><th><?php esc_html_e( 'Description', 'aryasutra-ai' ); ?></th></tr></thead>
							<tbody>
								<?php foreach ( $mcp_tools as $tool ) : $tc = isset( $tool_caps[ $tool['name'] ] ) ? $tool_caps[ $tool['name'] ] : array( 'cap' => 'manage_options', 'mode' => 'read' ); ?>
									<tr><td><code><?php echo esc_html( $tool['name'] ); ?></code></td><td><span class="aryasutra-badge <?php echo 'write' === $tc['mode'] ? 'arya-tag-warn' : 'badge-ok'; ?>"><?php echo esc_html( strtoupper( $tc['mode'] ) ); ?></span></td><td><code><?php echo esc_html( $tc['cap'] ); ?></code></td><td><?php echo esc_html( $tool['description'] ); ?></td></tr>
								<?php endforeach; ?>
							</tbody>
						</table>
					</div>

					<div class="aryasutra-card">
						<h3><?php esc_html_e( 'MCP Action History & Conflict-Safe 1-Click Undo', 'aryasutra-ai' ); ?></h3>
						<?php if ( empty( $history ) ) : ?>
							<p><?php esc_html_e( 'No MCP write actions recorded yet.', 'aryasutra-ai' ); ?></p>
						<?php else : ?>
							<table class="widefat striped">
								<thead><tr><th><?php esc_html_e( 'Time', 'aryasutra-ai' ); ?></th><th><?php esc_html_e( 'User', 'aryasutra-ai' ); ?></th><th><?php esc_html_e( 'Action', 'aryasutra-ai' ); ?></th><th><?php esc_html_e( 'Post ID', 'aryasutra-ai' ); ?></th><th><?php esc_html_e( 'Undo', 'aryasutra-ai' ); ?></th></tr></thead>
								<tbody>
								<?php foreach ( $history as $entry ) : ?>
									<tr>
										<td><?php echo esc_html( $entry['time'] ); ?></td>
										<td><?php echo esc_html( $entry['user'] ); ?></td>
										<td><code><?php echo esc_html( $entry['action'] ); ?></code></td>
										<td>#<?php echo esc_html( $entry['post_id'] ); ?></td>
										<td>
											<?php if ( ! empty( $entry['undone'] ) ) : ?>
												<em><?php esc_html_e( 'Undone', 'aryasutra-ai' ); ?></em>
											<?php else : ?>
												<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline;">
													<input type="hidden" name="action" value="aryasutra_undo">
													<input type="hidden" name="entry_id" value="<?php echo esc_attr( $entry['id'] ); ?>">
													<?php wp_nonce_field( 'aryasutra_undo_action', 'aryasutra_undo_nonce' ); ?>
													<button type="submit" class="button button-small"><?php esc_html_e( 'Undo', 'aryasutra-ai' ); ?></button>
												</form>
											<?php endif; ?>
										</td>
									</tr>
								<?php endforeach; ?>
								</tbody>
							</table>
						<?php endif; ?>
					</div>

				<?php elseif ( 'studio' === $tab ) : ?>
					<div class="arya-studio-head">
						<h1><?php esc_html_e( 'Content Studio', 'aryasutra-ai' ); ?></h1>
						<p><?php esc_html_e( 'Generate a structured WordPress article from a brief, sanitized server-side via wp_kses_post(), and save directly as a Draft.', 'aryasutra-ai' ); ?></p>
					</div>
					<div class="aryasutra-card">
						<p><label for="arya-studio-provider"><strong><?php esc_html_e( 'Provider', 'aryasutra-ai' ); ?></strong></label><br>
							<select id="arya-studio-provider">
								<?php foreach ( $this->core->get_providers() as $k => $p ) : ?>
									<option value="<?php echo esc_attr( $k ); ?>" <?php selected( $settings['default_provider'], $k ); ?>><?php echo esc_html( $p['label'] ); ?></option>
								<?php endforeach; ?>
							</select>
						</p>
						<p><label for="arya-studio-topic"><strong><?php esc_html_e( 'Topic / Brief', 'aryasutra-ai' ); ?></strong></label><br><input type="text" id="arya-studio-topic" class="large-text" maxlength="300" placeholder="<?php esc_attr_e( 'e.g., 10 Ways to Speed Up WordPress', 'aryasutra-ai' ); ?>"></p>
						<p><label for="arya-studio-tone"><strong><?php esc_html_e( 'Tone', 'aryasutra-ai' ); ?></strong></label><br><input type="text" id="arya-studio-tone" class="regular-text" maxlength="120" value="<?php esc_attr_e( 'clear, practical, authoritative', 'aryasutra-ai' ); ?>"></p>
						<p><label><input type="checkbox" id="arya-studio-draft" checked> <?php esc_html_e( 'Save directly as WordPress Draft', 'aryasutra-ai' ); ?></label></p>
						<p><button type="button" id="arya-studio-run" class="button button-primary"><?php esc_html_e( 'Generate Article', 'aryasutra-ai' ); ?></button></p>
						<div id="arya-studio-output" class="aryasutra-output" aria-live="polite"></div>
					</div>

				<?php elseif ( 'workspace' === $tab ) : ?>
					<div class="arya-studio-head">
						<h1><?php esc_html_e( 'Admin AI Workspace', 'aryasutra-ai' ); ?></h1>
						<p><?php esc_html_e( 'Chat directly with any configured AI provider inside your WordPress admin.', 'aryasutra-ai' ); ?></p>
					</div>
					<div class="aryasutra-card">
						<p>
							<label for="arya-ws-provider"><strong><?php esc_html_e( 'Provider:', 'aryasutra-ai' ); ?></strong></label>
							<select id="arya-ws-provider">
								<?php foreach ( $this->core->get_providers() as $k => $p ) : ?>
									<option value="<?php echo esc_attr( $k ); ?>" <?php selected( $settings['default_provider'], $k ); ?>><?php echo esc_html( $p['label'] ); ?></option>
								<?php endforeach; ?>
							</select>
						</p>
						<div id="arya-ws-log" class="arya-ws-log" role="log" aria-live="polite"></div>
						<form id="arya-ws-form" class="arya-ws-form">
							<input type="text" id="arya-ws-input" aria-label="<?php esc_attr_e( 'Workspace prompt', 'aryasutra-ai' ); ?>" class="large-text" placeholder="<?php esc_attr_e( 'Ask AryaSutra AI anything...', 'aryasutra-ai' ); ?>" required>
							<button type="submit" class="button button-primary"><?php esc_html_e( 'Send', 'aryasutra-ai' ); ?></button>
						</form>
					</div>

				<?php else : ?>
					<div class="arya-studio-head-row">
						<div>
							<h1><?php esc_html_e( 'Usage & Error Insights (Last 100 Calls)', 'aryasutra-ai' ); ?></h1>
							<p><?php esc_html_e( 'Monitor recent AI requests, token counts, and sanitized provider status.', 'aryasutra-ai' ); ?></p>
						</div>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
							<input type="hidden" name="action" value="aryasutra_clear_logs">
							<?php wp_nonce_field( 'aryasutra_clear_logs_action', 'aryasutra_clear_logs_nonce' ); ?>
							<button type="submit" class="button"><?php esc_html_e( 'Clear Logs', 'aryasutra-ai' ); ?></button>
						</form>
					</div>
					<div class="aryasutra-card">
						<?php if ( empty( $logs ) ) : ?>
							<p><?php esc_html_e( 'No API calls recorded yet.', 'aryasutra-ai' ); ?></p>
						<?php else : ?>
							<table class="widefat striped">
								<thead><tr><th><?php esc_html_e( 'Time', 'aryasutra-ai' ); ?></th><th><?php esc_html_e( 'Scope', 'aryasutra-ai' ); ?></th><th><?php esc_html_e( 'Provider', 'aryasutra-ai' ); ?></th><th><?php esc_html_e( 'Model', 'aryasutra-ai' ); ?></th><th><?php esc_html_e( 'Status', 'aryasutra-ai' ); ?></th><th><?php esc_html_e( 'Tokens', 'aryasutra-ai' ); ?></th><th><?php esc_html_e( 'Details', 'aryasutra-ai' ); ?></th></tr></thead>
								<tbody>
								<?php foreach ( $logs as $log ) : ?>
									<tr>
										<td><?php echo esc_html( $log['time'] ); ?></td>
										<td><code><?php echo esc_html( $log['scope'] ); ?></code></td>
										<td><?php echo esc_html( $log['provider'] ); ?></td>
										<td><code><?php echo esc_html( $log['model'] ); ?></code></td>
										<td><span class="aryasutra-badge <?php echo 'ok' === $log['status'] ? 'badge-ok' : 'badge-err'; ?>"><?php echo esc_html( strtoupper( $log['status'] ) ); ?></span></td>
										<td><?php echo ( ! isset( $log['tokens'] ) || null === $log['tokens'] || '' === $log['tokens'] ) ? '&mdash;' : esc_html( $log['tokens'] ); ?></td>
										<td><?php echo esc_html( $log['detail'] ); ?></td>
									</tr>
								<?php endforeach; ?>
								</tbody>
							</table>
						<?php endif; ?>
					</div>
				<?php endif; ?>
			</main>
		</div>
		<?php
	}
}

}
